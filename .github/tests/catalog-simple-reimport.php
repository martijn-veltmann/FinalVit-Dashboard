<?php
declare(strict_types=1);
// AS-01. Only run as part of the disposable auth fixture. No portal route or account API.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);
require_once __DIR__.'/catalog-simple-check.php';

// These fixed test decisions are independent of the current rows and any inventory link.
// Test both language records even if the first one already revealed a conflict.
function test_simple_readback(PDO $db,int $en,int $nl,bool $locked=false,bool $conflict=false):void{
    $source=['organization_id'=>'fixture-org','connector'=>'woocommerce','account_id'=>'fixture-shop'];
    $expected=['product_id'=>'fixture-legacy-master','unit_id'=>'fixture-legacy-article'];
    $check=$locked?'fv_check_simple_link_locked':'fv_check_simple_link';
    foreach([$en=>'en',$nl=>'nl'] as $id=>$language){
        $prior=$source+['object_type'=>'product','external_id'=>(string)$id]+$expected;
        $actual=fv_cat_query($db,'SELECT source_id,kind,locale,product_id,unit_id,active FROM fv_catalog_records WHERE source_id=?',[$id])
            ->fetch(PDO::FETCH_ASSOC);
        verify($actual&&$actual['locale']===$language&&(int)$actual['active']===1,'Expected active language on reimport');
        $proposal=$source+['object_type'=>$actual['kind'],'external_id'=>(string)$actual['source_id'],
            'product_id'=>$actual['product_id'],'unit_id'=>$actual['unit_id']];
        try{$result=$check($db,$source,$prior,$proposal);}
        catch(RuntimeException $e){
            if(!$conflict||$e->getMessage()!=='simple_code_conflict')throw $e;
            continue;
        }
        verify(!$conflict&&$result===$expected,'Expected independent decision for both languages');
    }
    $stock=fv_cat_query($db,'SELECT quantity FROM fv_catalog_stock WHERE unit_id=?',[$expected['unit_id']])->fetchColumn();
    verify((int)$stock===8,'Translation and review do not move or reset stock');
}

// Run last. A larger snapshot would invalidate the earlier tests for truncated imports.
function test_simple_reimport(PDO $db,array $actor,array $rows,int $en,int $nl,string $otherDraft,callable $state):void{
    verify($db===fv_db()&&!$db->inTransaction()&&$db->query('SELECT DATABASE()')->fetchColumn()==='finalvit_test',
        'Use only the disposable integration database');
    $peer=fv_db_open(json_decode((string)file_get_contents(fv_auth_file()),true,8,JSON_THROW_ON_ERROR));
    verify($peer->query('SELECT DATABASE()')->fetchColumn()==='finalvit_test'
        &&$db->query('SELECT CONNECTION_ID()')->fetchColumn()!==$peer->query('SELECT CONNECTION_ID()')->fetchColumn(),
        'Independent database connections required');
    $peer->exec('SET SESSION innodb_lock_wait_timeout=1');
    verify(count($rows)===7&&isset($rows[$en],$rows[$nl],$rows[992021]),'Start with bilingual and variation fixtures');
    for($i=0;$i<249;$i++){
        $id=994000+$i;
        $rows[$id]=['product',test_catalog_woo_fixture($id,'Synthetic background product '.$i)];
    }
    $stage=static function(array $batch)use($db):void{
        test_catalog_stage_rows($db,$batch);
        $db->exec("UPDATE fv_catalog_import SET phase='commit',expected=253 WHERE id=1");
    };
    $stage($rows);
    fv_cat_commit($db);
    verify((int)$db->query('SELECT COUNT(*) FROM fv_catalog_records WHERE active=1')->fetchColumn()===256,
        '253 product records plus three variations');
    // Keep no transaction open while a person reviews the result. The preview is one
    // consistent snapshot for both languages, never an authorization to write later.
    foreach(['sku'=>'duplicate_sku','global_unique_id'=>'duplicate_gtin'] as $field=>$flag){
        $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
        $db->beginTransaction();
        try{
            test_simple_readback($db,$en,$nl);
            $db->commit();
        }finally{if($db->inTransaction())$db->rollBack();}
        verify(!$db->inTransaction(),'Release the preview before the review interval');

        // In that interval a different writer accepts an edit and imports a changed
        // variation. Neither can wait on a lock retained by the preview.
        $old=fv_cat_native_draft_read($peer,$otherDraft);
        $name='Accepted while reviewing '.$field;
        $edit=fv_cat_native_draft_rename($peer,$actor,$otherDraft,$name,$old['revision']);
        $collision=$rows;
        $collision[992021][1][$field]=$rows[$en][1][$field];
        $stage($collision);
        fv_cat_commit($peer);
        $current=fv_cat_native_draft_read($db,$otherDraft);
        verify($current['revision']===$edit['revision']&&$current['revision']!==$old['revision']
            &&$current['spec']['name']===$name,'Edit committed during review survives the competing import');
        $summary=fv_cat_decode($db->query("SELECT summary FROM fv_catalog_master WHERE id='fixture-legacy-master'")->fetchColumn());
        verify(in_array($flag,$summary['flags'],true),'Importer exposes collision with another variation: '.$flag);
        $before=$state();
        // The confirmation check must see the intervening conflict even though the
        // two reviewed source rows are unchanged. Never reuse the preview result.
        $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $db->beginTransaction();
        try{
            test_simple_readback($db,$en,$nl,true,true);
            verify($db->inTransaction(),'A refusal does not end the caller transaction');
        }finally{if($db->inTransaction())$db->rollBack();}
        test_simple_readback($db,$en,$nl,false,true);
        verify($state()===$before,'The review writes nothing on conflict');
        $stage($rows);
        fv_cat_commit($db);
        test_simple_readback($db,$en,$nl);
    }
    echo "AS-01 review: preview released, peer edits and imports committed, both stale confirmations refused\n";
    echo "AS-01 reimport: both languages refuse a variation SKU or GTIN conflict and recover on corrected input\n";

    // A changed source name makes it possible to distinguish a real retry from a no-op.
    $rows[$en][1]['name']='Reimport after review';
    $stage($rows);
    $prior=fv_cat_native_draft_read($peer,$otherDraft);
    verify($prior!==null,'An unrelated editable draft exists');
    $history=static fn()=>(int)fv_cat_query($db,'SELECT COUNT(*) FROM fv_catalog_native_history WHERE product_id=?',[$otherDraft])->fetchColumn();
    $historyBefore=$history();
    $edit=static fn()=>fv_cat_native_draft_rename($peer,$actor,$otherDraft,'Independent accepted rename',$prior['revision']);
    $import=static fn()=>fv_cat_commit($peer);
    $before=$state();
    $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $db->beginTransaction();
    try{
        $start=hrtime(true);
        test_simple_readback($db,$en,$nl,true);
        $readMs=(hrtime(true)-$start)/1e6;
        verify(fv_cat_native_draft_read($peer,$otherDraft)===$prior,'An ordinary read remains possible');
        $times=[];
        foreach(['rename'=>$edit,'import'=>$import] as $op=>$write){
            $start=hrtime(true);
            try{$write();throw new LogicException('Catalogue lock bypassed by '.$op);}
            catch(PDOException $e){
                verify((int)($e->errorInfo[1]??0)===1205,'Expected InnoDB lock wait on '.$op);
                $times[$op]=(hrtime(true)-$start)/1e6;
                verify($db->inTransaction()&&!$peer->inTransaction(),'Waiting writer rolled back independently');
            }
        }
    }finally{if($db->inTransaction())$db->rollBack();}
    verify($state()===$before&&fv_cat_status($db)['phase']==='commit','Both timeouts leave all committed state and pending import intact');
    $accepted=$edit();
    $import();
    $after=fv_cat_native_draft_read($db,$otherDraft);
    verify($after['spec']['name']==='Independent accepted rename'&&$after['revision']===$accepted['revision']
        &&$after['revision']!==$prior['revision']&&$history()===$historyBefore+1,'One accepted edit survives the import retry');
    $payload=fv_cat_query($db,'SELECT payload FROM fv_catalog_records WHERE source_id=?',[$en])->fetchColumn();
    verify(fv_cat_decode($payload)['name']==='Reimport after review'&&fv_cat_status($db)['phase']==='complete',
        'The identical staged import succeeds after release');
    test_simple_readback($db,$en,$nl);
    printf("AS-01 reimport: 256 active source rows, locked pair check %.1f ms; peer read OK, rename wait %.1f ms, import wait %.1f ms (1 s timeout); both retries OK\n",
        $readMs,$times['rename'],$times['import']);
    require_once __DIR__.'/catalog-review-integration.php';
    test_catalog_review($db,$peer,$actor,$rows,$en,$nl,$otherDraft,$stage,$state);
}
