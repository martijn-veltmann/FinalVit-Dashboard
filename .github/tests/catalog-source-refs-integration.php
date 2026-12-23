<?php
declare(strict_types=1);
// MariaDB-only source identity contract test; exclusively synthetic references.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);
require_once __DIR__.'/../../portal-catalog-source-refs.php';

function test_catalog_source_refs(PDO $db):void{
    fv_source_ref_schema($db);
    $make=static fn(string $org,string $connector,string $account,string $type,string $external):array=>[
        'organization_id'=>$org,'connector'=>$connector,'account_id'=>$account,
        'object_type'=>$type,'external_id'=>$external
    ];
    $a=$make('holomed','woocommerce','finalvit','product','0000123');
    $b=$make('holomed','amazon','seller-eu','product','0000123');
    $c=$make('other-org','woocommerce','finalvit','product','0000123');
    $d=$make('holomed','woocommerce','levertraan','product','0000123');
    $e=$make('holomed','woocommerce','finalvit','variation','0000123');
    $first=fv_source_ref_bind($db,$a,'master','native-source-test-1');
    verify($first['created']===true,'Source link inserted once');
    $again=fv_source_ref_bind($db,$a,'master','native-source-test-1');
    verify($again['created']===false&&$again['internal_id']===$first['internal_id'],'Idempotent link keeps identity');
    verify(fv_source_ref_find($db,$a)['internal_id']==='native-source-test-1','Lookup returns original link');
    foreach([[$b,'native-source-test-2'],[$c,'native-source-test-3'],[$d,'native-source-test-4']] as [$ref,$id]){
        verify(fv_source_ref_bind($db,$ref,'master',$id)['created']===true,'Scoped identifier may be reused across connectors/organisations/accounts');
    }
    verify(fv_source_ref_bind($db,$e,'unit','nativeu-source-test-5')['created']===true,'Product and variation identities are independent');
    try{fv_source_ref_bind($db,$a,'master','native-source-test-wrong');throw new LogicException('Silent external relink accepted');}
    catch(RuntimeException $ex){verify($ex->getMessage()==='source_ref_conflict','Conflicting external link must block without overwrite');}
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
        array_replace($a,['account_id'=>'']),
        array_replace($a,['object_type'=>'customer']),
        array_replace($a,['external_id'=>"\n"]),
        array_replace($a,['unknown_field'=>'ignore_me'])
    ] as $invalid){
        try{fv_source_ref_normalize($invalid);throw new LogicException('Invalid scope accepted');}
        catch(InvalidArgumentException $ex){verify(str_starts_with($ex->getMessage(),'source_ref_'),'Bad scoped reference rejected');}
    }
    verify((int)$db->query('SELECT COUNT(*) FROM fv_catalog_external_refs')->fetchColumn()===7,'Exact fixture links, no duplicated insertion');
}
