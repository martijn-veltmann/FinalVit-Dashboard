<?php
declare(strict_types=1);
// Called only inside the disposable auth-smoke fixture with a valid staged source.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);

function test_catalog_concurrent(PDO $db,array $actor):void{
    verify($db===fv_db()&&!$db->inTransaction(),'Use the running CI database fixture');
    $peer=fv_db_open(json_decode((string)file_get_contents(fv_auth_file()),true,8,JSON_THROW_ON_ERROR));
    verify($db->query('SELECT CONNECTION_ID()')->fetchColumn()!==$peer->query('SELECT CONNECTION_ID()')->fetchColumn()
        &&$db->query('SELECT DATABASE()')->fetchColumn()===$peer->query('SELECT DATABASE()')->fetchColumn(),
        'Two distinct sessions on the same disposable database');
    $peer->exec('SET SESSION innodb_lock_wait_timeout=1');
    $draft=fv_cat_native_draft_create($db,$actor,['name'=>'Concurrency fixture','form'=>'single','request_id'=>str_repeat('7',32)]);
    $id=$draft['product_id'];$unit=$draft['unit_ids'][0];
    $before=fv_cat_native_draft_read($peer,$id);
    $size=['brand'=>null,'product_type'=>null,'net_content'=>['value'=>'1','unit'=>'l']];
    $edit=static fn()=>fv_cat_native_draft_update($peer,$actor,$id,'Conflicting amount',$before['revision'],$size);
    $wait=static function(callable $fn)use($db,$peer):void{
        try{$fn();throw new LogicException('Concurrent write bypassed the product lock');}
        catch(PDOException $e){
            verify((int)($e->errorInfo[1]??0)===1205,'Expected an InnoDB lock wait timeout');
            verify($db->inTransaction()&&!$peer->inTransaction(),'Only the waiting transaction was rolled back');
        }
    };
    // Reproduce the inventory lock order. B must neither relabel the article nor
    // retire a source while A is recording its first stock observation.
    $db->beginTransaction();
    try{
        fv_inv_lock($db);
        fv_cat_query($db,'INSERT INTO fv_catalog_stock(unit_id,quantity,updated_at,updated_by) VALUES(?,0,?,?)',[$unit,fv_cat_now(),(int)$actor['id']]);
        $wait($edit);
        $wait(static fn()=>fv_cat_commit($peer));
        verify(fv_cat_native_draft_read($peer,$id)===$before&&fv_cat_product_exists($peer,'woo-p-992011'),
            'Both interrupted writes preserve the last accepted state');
        $db->commit();
    }finally{if($db->inTransaction())$db->rollBack();}
    try{$edit();throw new LogicException('Stale editor changed a newly linked pack');}
    catch(RuntimeException $e){verify($e->getMessage()==='catalog_native_size_locked','Retry sees committed stock');}
    // A real editor and importer on separate sessions must also serialize.
    $db->beginTransaction();
    try{
        fv_cat_query($db,'SELECT id FROM fv_catalog_master WHERE id=? FOR UPDATE',[$id])->fetchColumn();
        $wait(static fn()=>fv_cat_commit($peer));
    }finally{if($db->inTransaction())$db->rollBack();}
    $accepted=fv_cat_native_draft_rename($db,$actor,$id,'Accepted name',$before['revision']);
    try{fv_cat_native_draft_rename($peer,$actor,$id,'Stale name',$before['revision']);throw new LogicException('Stale rename accepted');}
    catch(RuntimeException $e){verify($e->getMessage()==='catalog_native_conflict','Second editor must reload');}
    fv_cat_commit($peer);
    $after=fv_cat_native_draft_read($db,$id);
    verify($after['revision']===$accepted['revision']&&$after['spec']['name']==='Accepted name'&&
        fv_cat_detail($db,$id)['units'][0]['stock']===0&&
        (int)fv_cat_query($db,'SELECT COUNT(*) FROM fv_catalog_native_history WHERE product_id=?',[$id])->fetchColumn()===1,
        'Import retry retains the accepted revision, explicit zero and exactly one edit');
    echo "AS-01 two connections: blocked concurrent edits and imports, verified clean retries\n";
}
