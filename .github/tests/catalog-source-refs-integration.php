<?php
declare(strict_types=1);
// MariaDB-only source identity contract test; exclusively synthetic references.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);
require_once __DIR__.'/../../portal-catalog-source-refs.php';

function test_catalog_source_refs(PDO $db):void{
    fv_cat_schema($db);
    fv_source_ref_schema($db);
    $master=$db->prepare("INSERT INTO fv_catalog_master(id,summary,active,updated_at) VALUES(?,'{}',1,UTC_TIMESTAMP())");
    $owner=$db->prepare('INSERT INTO fv_catalog_master_organizations(product_id,organization_id) VALUES(?,?)');
    foreach([1=>'holomed',2=>'holomed',3=>'other-org',4=>'holomed',5=>null] as $n=>$org){
        $id='native-source-test-'.$n;
        $master->execute([$id]);
        if($org!==null)$owner->execute([$id,$org]);
    }
    $unit=$db->prepare("INSERT INTO fv_catalog_units(id,product_id,summary,active) VALUES(?,?,'{}',1)");
    foreach([5=>1,6=>1,7=>1,8=>3,9=>5] as $n=>$parent){
        $unit->execute(['nativeu-source-test-'.$n,'native-source-test-'.$parent]);
    }
    $reject=static function(callable $fn,string $code):void{
        try{$fn();}catch(RuntimeException $e){verify($e->getMessage()===$code,'Expected '.$code.', got '.$e->getMessage());return;}
        throw new LogicException('Expected rejection: '.$code);
    };
    $make=static fn(string $org,string $connector,string $account,string $type,string $external):array=>[
        'organization_id'=>$org,'connector'=>$connector,'account_id'=>$account,
        'object_type'=>$type,'external_id'=>$external
    ];
    $a=$make('holomed','woocommerce','finalvit','product','0000123');
    $b=$make('holomed','amazon','seller-eu','product','0000123');
    $c=$make('other-org','woocommerce','finalvit','product','0000123');
    $d=$make('holomed','woocommerce','levertraan','product','0000123');
    $e=$make('holomed','woocommerce','finalvit','variation','0000123');
    foreach([['master','missing'],['unit','missing'],['master','native-source-test-3'],['master','native-source-test-5'],
        ['unit','nativeu-source-test-8'],['unit','nativeu-source-test-9'],['unit','native-source-test-1']] as [$kind,$id]){
        $reject(fn()=>fv_source_ref_bind($db,$a,$kind,$id),'source_ref_target');
        verify(!$db->inTransaction()&&fv_source_ref_find($db,$a)===null,'Unknown or foreign identity cannot claim an external reference');
    }
    verify((int)$db->query('SELECT COUNT(*) FROM fv_catalog_master_organizations')->fetchColumn()===4,'No assumed ownership or automatic backfill');
    $first=fv_source_ref_bind($db,$a,'master','native-source-test-1');
    verify($first['created']===true,'Source link inserted once');
    $db->exec("UPDATE fv_catalog_external_refs SET last_seen_at='2099-01-01 00:00:00' WHERE internal_id='native-source-test-1'");
    $again=fv_source_ref_bind($db,$a,'master','native-source-test-1');
    verify($again['created']===false&&$again['internal_id']===$first['internal_id'],'Idempotent link keeps identity');
    verify($again['first_seen_at']===$first['first_seen_at']&&fv_source_ref_find($db,$a)['last_seen_at']==='2099-01-01 00:00:00','Repeat preserves first sighting and cannot move last sighting backwards');
    verify(fv_source_ref_find($db,$a)['internal_id']==='native-source-test-1','Lookup returns original link');
    verify(fv_source_ref_find($db,array_replace($a,['external_id'=>'123']))===null,'Leading zeros are significant');
    foreach([[$b,'native-source-test-2'],[$c,'native-source-test-3'],[$d,'native-source-test-4']] as [$ref,$id]){
        verify(fv_source_ref_bind($db,$ref,'master',$id)['created']===true,'Scoped identifier may be reused across connectors/organisations/accounts');
    }
    verify(fv_source_ref_bind($db,$e,'unit','nativeu-source-test-5')['created']===true,'Product and variation identities are independent');
    $reject(fn()=>fv_source_ref_bind($db,$a,'master','native-source-test-2'),'source_ref_conflict');
    $reject(fn()=>fv_source_ref_bind($db,$a,'unit','nativeu-source-test-5'),'source_ref_conflict');
    verify(fv_source_ref_find($db,$a)['internal_id']==='native-source-test-1','Conflict never overwrites original identity');
    $leading=$make('holomed','amazon','seller-eu','offer','0000AbC');
    fv_source_ref_bind($db,$leading,'unit','nativeu-source-test-6');
    verify(fv_source_ref_find($db,$leading)!==null,'Leading zeros and case preserved in source ID');
    $upper=$make('holomed','amazon','seller-eu','offer','0000ABC');
    verify(fv_source_ref_find($db,$upper)===null,'Case-sensitive external identifiers not coalesced');
    $spaced=$make('holomed','amazon','seller-eu','offer','0000AbC ');
    verify(fv_source_ref_find($db,$spaced)===null,'Trailing-space byte is not merged into existing source ID');
    fv_source_ref_bind($db,$spaced,'unit','nativeu-source-test-7');
    verify(fv_source_ref_find($db,$spaced)['internal_id']==='nativeu-source-test-7','Exact trailing-space source ID retained as distinct reference');

    foreach([
        array_replace($a,['external_id'=>'']),
        array_replace($a,['external_id'=>'  ']),
        array_replace($a,['external_id'=>123]),
        array_replace($a,['external_id'=>"\xff"]),
        array_replace($a,['external_id'=>str_repeat('é',96)]),
        array_replace($a,['account_id'=>'']),
        array_replace($a,['object_type'=>'customer']),
        array_replace($a,['external_id'=>"\n"]),
        array_replace($a,['unknown_field'=>'ignore_me'])
    ] as $invalid){
        try{fv_source_ref_normalize($invalid);throw new LogicException('Invalid scope accepted');}
        catch(InvalidArgumentException $ex){verify(str_starts_with($ex->getMessage(),'source_ref_'),'Bad scoped reference rejected');}
    }
    $temporary=array_replace($a,['external_id'=>str_repeat('é',95).'1']);
    $db->beginTransaction();
    try{
        try{fv_source_ref_schema($db);throw new LogicException('Schema accepted inside transaction');}
        catch(LogicException $ex){verify($ex->getMessage()==='source_ref_schema_transaction','Schema cannot implicitly commit caller writes');}
        verify(fv_source_ref_bind($db,$temporary,'master','native-source-test-1')['created'],'191-byte reference bound inside import');
        verify($db->inTransaction(),'Bind cannot commit the import');
        $reject(fn()=>fv_source_ref_bind($db,$temporary,'master','native-source-test-4'),'source_ref_conflict');
        $reject(fn()=>fv_source_ref_bind($db,$temporary,'master','native-source-test-3'),'source_ref_target');
        verify($db->inTransaction()&&fv_source_ref_find($db,$temporary)['internal_id']==='native-source-test-1','Failed bind preserves earlier caller writes');
        $db->exec("DELETE FROM fv_catalog_units WHERE id='nativeu-source-test-6'");
        $reject(fn()=>fv_source_ref_find($db,$leading),'source_ref_target');
        $db->exec("UPDATE fv_catalog_master_organizations SET organization_id='other-org' WHERE product_id='native-source-test-1'");
        $reject(fn()=>fv_source_ref_find($db,$a),'source_ref_target');
        $reject(fn()=>fv_source_ref_find($db,$e),'source_ref_target');
    }finally{if($db->inTransaction())$db->rollBack();}
    verify(fv_source_ref_find($db,$temporary)===null&&fv_source_ref_find($db,$e)['internal_id']==='nativeu-source-test-5','Caller rollback reverts only new work and restores scope');
    verify((int)$db->query('SELECT COUNT(*) FROM fv_catalog_external_refs')->fetchColumn()===7,'Exact fixture links, no duplicated insertion');
    // Keep these synthetic targets out of subsequent catalog/import tests.
    $db->exec("DELETE FROM fv_catalog_external_refs WHERE internal_id LIKE 'native-source-test-%' OR internal_id LIKE 'nativeu-source-test-%'");
    $db->exec("DELETE FROM fv_catalog_master_organizations WHERE product_id LIKE 'native-source-test-%'");
    $db->exec("DELETE FROM fv_catalog_units WHERE id LIKE 'nativeu-source-test-%'");
    $db->exec("DELETE FROM fv_catalog_master WHERE id LIKE 'native-source-test-%'");
}
