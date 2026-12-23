<?php
declare(strict_types=1);
// Isolated MariaDB-only native concept acceptance slice. Never uses production data.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);
require_once __DIR__.'/../../portal-catalog-native.php';

function test_catalog_native_drafts(PDO $db,array $actor):void{
    fv_cat_schema($db);
    $membersBefore=(int)$db->query('SELECT COUNT(*) FROM fv_catalog_native_drafts')->fetchColumn();
    try{fv_cat_native_draft_create($db,array_replace($actor,['role'=>'member']),['name'=>'Denied fixture','form'=>'single','request_id'=>str_repeat('f',32)]);throw new LogicException('Unauthorized native draft accepted');}
    catch(RuntimeException $e){verify($e->getMessage()!=='Unauthorized native draft accepted','Member cannot create native draft');}
    verify((int)$db->query('SELECT COUNT(*) FROM fv_catalog_native_drafts')->fetchColumn()===$membersBefore,'Denied write made no draft');
    $single=fv_cat_native_draft_create($db,$actor,['name'=>'Fixture simple capsule','form'=>'single','request_id'=>str_repeat('a',32)]);
    verify(count($single['unit_ids'])===1&&$single['state']==='draft','One native unit for simple draft');
    verify(fv_cat_plans($db,$single['product_id'])===[],'Native draft has no automatic FinalVit channel');
    $r=fv_cat_detail($db,$single['product_id']);
    verify(count($r['records'])===0&&count($r['units'])===1,'Native draft has no Woo source records');
    verify($r['units'][0]['stock']===null,'Unknown native stock remains unknown');
    verify(fv_cat_import_owner($db,'master',$single['product_id'])==='native','Native master has explicit ownership');

    $gel=['name'=>'Fixture gel, not published','form'=>'variants','product_type'=>'liquid',
        'request_id'=>str_repeat('b',32),'axes'=>[['key'=>'taste','label'=>'Taste','options'=>[['key'=>'neutral','label'=>'Neutral'],['key'=>'cinnamon','label'=>'Cinnamon'],['key'=>'chocolate','label'=>'Chocolate']]]],
        'variations'=>[['taste'=>'neutral'],['taste'=>'cinnamon'],['taste'=>'chocolate']]];
    $variable=fv_cat_native_draft_create($db,$actor,$gel);
    verify(count($variable['unit_ids'])===3,'Only three declared variants, no accidental combinations');
    $retry=fv_cat_native_draft_create($db,$actor,$gel);
    verify($retry['product_id']===$variable['product_id']&&$retry['unit_ids']===$variable['unit_ids'],'Retry returns identical master and unit IDs');
    $badRetry=$gel;$badRetry['name']='Changed under the same request ID';
    try{fv_cat_native_draft_create($db,$actor,$badRetry);throw new LogicException('Conflicting reuse accepted');}
    catch(InvalidArgumentException $e){verify($e->getMessage()==='native_idempotency_conflict','Conflicting retry blocked');}

    foreach($variable['unit_ids'] as $unitId){
        verify(fv_cat_import_owner($db,'unit',$unitId)==='native','Each native unit has explicit ownership');
        verify((int)fv_cat_query($db,'SELECT COUNT(*) FROM fv_catalog_stock WHERE unit_id=?',[$unitId])->fetchColumn()===0,'No manufactured physical stock');
    }
    $stored=fv_cat_query($db,'SELECT spec,revision FROM fv_catalog_native_drafts WHERE product_id=?',[$variable['product_id']])->fetch(PDO::FETCH_ASSOC);
    verify(is_array($stored)&&hash_equals($stored['revision'],$variable['revision']),'Draft revision retained');
    verify(count(fv_cat_decode($stored['spec'])['selectors'])===3,'Typed variant selectors retained');
    $unexpected=$gel;$unexpected['sku']='MUST-NOT-DROP';
    try{fv_cat_native_spec($unexpected);throw new LogicException('Unsupported input silently accepted');}
    catch(InvalidArgumentException $e){verify($e->getMessage()==='native_unhandled_field','Unknown fields rejected instead of dropped');}
    $bad=$gel;$bad['variations'][]=['taste'=>'neutral'];
    try{fv_cat_native_spec($bad);throw new LogicException('Duplicate variant accepted');}
    catch(InvalidArgumentException $e){verify($e->getMessage()==='native_duplicate_variant','Duplicate variant blocked');}
    $bad=$gel;$bad['variations']=[['taste'=>'unknown']];
    try{fv_cat_native_spec($bad);throw new LogicException('Undeclared choice accepted');}
    catch(InvalidArgumentException $e){verify($e->getMessage()==='native_selector_option','Undeclared choice blocked');}
    $db->beginTransaction();
    try{
        fv_cat_retire_imported($db);
        verify(fv_cat_product_exists($db,$single['product_id']),'Native simple survives source retirement');
        verify(fv_cat_product_exists($db,$variable['product_id']),'Native variants survive source retirement');
    }finally{if($db->inTransaction())$db->rollBack();}
}
