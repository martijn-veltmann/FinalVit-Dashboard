<?php
declare(strict_types=1);
// Synthetic full snapshot only. The admission check must run before even resetting the stage.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('GITHUB_ACTIONS')!=='true')exit(1);

function test_preflight_import(PDO $db,PDO $peer,array $rows,int $en,int $nl,callable $restore,callable $state):void{
    foreach([$db,$peer] as $connection)verify(!$connection->inTransaction()
        &&$connection->query('SELECT DATABASE()')->fetchColumn()==='finalvit_test','Disposable preflight fixture only');
    $gtin=static function(int $id):string{
        $prefix='2'.str_pad((string)$id,12,'0',STR_PAD_LEFT);
        for($i=0;$i<10;$i++)if(fv_scan_gtin($prefix.$i)!=='')return $prefix.$i;
        throw new LogicException('Synthetic GTIN check digit');
    };
    // Independent fixture inventory. The candidate must not choose its own scope or language partners.
    $manifest=[];$valid=[];
    $volumes=[992021=>'30',992022=>'60',992023=>'45'];
    foreach([$en,$nl,992012,992020,...range(994000,994248),...array_keys($volumes)] as $id){
        $pair=$id===$en||$id===$nl;
        $variant=isset($volumes[$id]);
        $unit=$pair?$en:$id;
        $manifest[$id]=['group'=>'fixture-'.$unit,'locale'=>$id===$nl?'nl':'en',
            'type'=>$variant?'variation':($id===992020?'variable':'simple'),'parent_id'=>$variant?992020:null,
            'package'=>$pair?'capsules':($variant?'ml':null)];
        [$kind,$item]=$rows[$id];
        $item['status']='publish';
        $item['meta_data']=[];
        if($id===992020)unset($item['sku'],$item['global_unique_id']);
        else{
            $item['sku']='PREFLIGHT-'.$unit;
            $item['global_unique_id']=$gtin($unit);
        }
        if($pair){
            $item['name']='Preflight capsules '.$manifest[$id]['locale'];
            $item['meta_data'][]=['key'=>'aantal_capsules','value'=>'60'];
        }
        if($variant)$item['meta_data'][]=['key'=>'volume_ml','value'=>$volumes[$id]];
        $valid[$id]=[$kind,$item];
    }
    verify(count($valid)===256&&count($rows)===256,'Complete bilingual fixture');
    $snapshot=static fn()=>[$state(),$db->query('SELECT * FROM fv_catalog_stage ORDER BY source_id')->fetchAll(),
        $db->query('SELECT * FROM fv_catalog_import ORDER BY id')->fetchAll()];
    $before=$snapshot();
    verify(count($before[1])===256,'A populated stage must survive each refusal');
    $blocked=0;$calls=0;
    $accept=static function(array $batch)use($peer,$valid,&$calls):void{
        verify(++$calls===1&&$batch===$valid,'Only the exact approved batch may enter staging once');
        test_coverage_fetch($peer,$batch);
    };
    $reject=static function(array $candidate,array $issues)use($db,$peer,$manifest,$accept,$snapshot,$before,&$calls,&$blocked):void{
        $result=fv_catalog_preflight($candidate,$manifest,$accept);
        verify($result['status']==='blocked'&&$calls===0,'Refusal before import');
        foreach($issues as $id=>$field)verify(array_filter($result['issues'],
            static fn($issue)=>$issue['id']===$id&&$issue['field']===$field)!==[],'Expected source and field: '.$field);
        verify(!$db->inTransaction()&&!$peer->inTransaction()&&$snapshot()===$before,
            'Refusal preserves the complete catalogue, stage and import cursor');
        $blocked++;
    };
    $all=array_values($valid);
    $last=array_key_last($all);
    $bad=$all;array_pop($bad);
    $reject($bad,[992023=>'id']);
    $bad=$all;$bad[4][1]['id']=995999;
    $reject($bad,[994000=>'id']);
    $bad=$all;$bad[]=$all[0];
    $reject($bad,[$en=>'id']);
    $bad=$all;$bad[0][1]['global_unique_id']=(int)$bad[0][1]['global_unique_id'];
    $reject($bad,[$en=>'global_unique_id']);
    $bad=$all;unset($bad[0][1]['global_unique_id'],$bad[1][1]['sku']);
    $reject($bad,[$en=>'global_unique_id',$nl=>'sku']);
    $bad=$all;$bad[1][1]['meta_data'][0]['value']='90';
    $reject($bad,[$nl=>'aantal_capsules']);
    $bad=$all;$bad[$last][1]['meta_data']=[];
    $reject($bad,[992023=>'volume_ml']);
    $bad=$all;$bad[3][1]['meta_data'][]=['key'=>'_alg_ean','value'=>$all[$last][1]['global_unique_id']];
    $reject($bad,[992020=>'_alg_ean',992023=>'global_unique_id']);
    $bad=$all;$bad[$last][1]['global_unique_id']=$bad[0][1]['global_unique_id'];
    $reject($bad,[992023=>'global_unique_id']);

    // Correct only the late collision, then let the ordinary paged importer handle the same batch.
    $bad[$last][1]['global_unique_id']=$all[$last][1]['global_unique_id'];
    try{
        $result=fv_catalog_preflight($bad,$manifest,$accept);
        verify($result['status']==='ready'&&$result['issues']===[]&&$calls===1,'Only one corrected import accepted');
        $payload=static fn(int $id)=>fv_cat_decode(fv_cat_query($db,
            'SELECT payload FROM fv_catalog_records WHERE source_id=? AND active=1',[$id])->fetchColumn());
        verify($payload($en)['name']==='Preflight capsules en'
            &&$payload(992023)['global_unique_id']===$all[$last][1]['global_unique_id'],'Committed product and corrected last variant');
        foreach([$en,$nl] as $id)verify(fv_cat_meta($payload($id),'aantal_capsules')==='60','Both capsule counts committed');
        foreach($volumes as $id=>$volume)verify(fv_cat_meta($payload($id),'volume_ml')===$volume,'Each volume committed');
        test_simple_readback($db,$en,$nl);
        $after=$state();
        foreach(['stock','native_drafts','native_history','native_unit_selectors','lifecycle_history'] as $key)
            verify($after[$key]===$before[0][$key],'Preflight import preserved '.$key);
    }finally{if($calls===1)$restore($rows);}
    test_simple_readback($db,$en,$nl);
    $restored=$snapshot();
    verify($restored[1]===$before[1]&&fv_cat_status($db)['phase']==='complete','Restore original stage and complete import');
    $active=static function(array $state):array{
        $rows=[];
        foreach($state['records'] as $row)if((int)$row['active']===1){
            unset($row['observed_at']);
            $rows[]=$row;
        }
        return $rows;
    };
    verify($active($restored[0])===$active($before[0]),'All original active source rows and assignments restored');
    echo "AS-01 preflight: $blocked batches blocked before staging, $calls corrected import, 253 products, 3 variations, 5 metadata rows\n";
    require_once __DIR__.'/catalog-resume-integration.php';
    test_resume_import($db,$peer,$valid,$manifest,$state,static fn()=>$restore($rows));
    test_simple_readback($db,$en,$nl);
    verify($active($state())===$active($before[0]),'All assignments restored after the resume trial');
}
