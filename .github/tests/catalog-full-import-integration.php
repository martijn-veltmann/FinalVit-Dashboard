<?php
declare(strict_types=1);
// Synthetic full Woo snapshot proof, CI-only. No real Woo, order, stock or customer API calls.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);
require_once __DIR__.'/../../portal-catalog-native.php';
function test_catalog_full_import(PDO $db,array $actor):void{
    fv_cat_schema($db);
    $native=fv_cat_native_draft_create($db,$actor,['name'=>'Synthetic own draft','form'=>'single','request_id'=>str_repeat('e',32)]);
    $nativeProduct=$native['product_id'];$nativeUnit=$native['unit_ids'][0];
    $nativeSummary=(string)fv_cat_query($db,'SELECT summary FROM fv_catalog_master WHERE id=?',[$nativeProduct])->fetchColumn();
    $nativeVersion=$native['revision'];
    $fixture=static function(int $id,string $name):array{return ['id'=>$id,'name'=>$name,'type'=>'simple','permalink'=>'https://finalvit.com/product/synthetic-fixture/','sku'=>'FIXTURE-'.(string)$id,'global_unique_id'=>'','catalog_visibility'=>'visible','images'=>[],'attributes'=>[],'meta_data'=>[],'brands'=>[]];};
    fv_cat_query($db,'DELETE FROM fv_catalog_stage');
    fv_cat_query($db,'INSERT INTO fv_catalog_stage(source_id,kind,payload) VALUES(?,?,?)',[992011,'product',fv_cat_json($fixture(992011,'Synthetic Woo initial'))]);
    fv_cat_commit($db);
    verify(fv_cat_product_exists($db,$nativeProduct),'Native product survives full Woo import');
    verify(fv_cat_product_exists($db,'woo-p-992011'),'First Woo product appeared');
    verify((int)fv_cat_query($db,'SELECT active FROM fv_catalog_records WHERE source_id=?',[992011])->fetchColumn()===1,'Woo source observed');
    // An accepted native edit after the first checkpoint must survive later source refresh and compatible fallback.
    $accepted=fv_cat_native_draft_rename($db,$actor,$nativeProduct,'Synthetic own accepted edit',$nativeVersion);
    $nativeVersion=$accepted['revision'];
    $nativeSummary=(string)fv_cat_query($db,'SELECT summary FROM fv_catalog_master WHERE id=?',[$nativeProduct])->fetchColumn();
    $now=fv_cat_now();
    fv_cat_query($db,'INSERT INTO fv_catalog_stock(unit_id,quantity,updated_at,updated_by) VALUES(?,?,?,?)',[$nativeUnit,7,$now,(int)$actor['id']]);
    fv_cat_query($db,'INSERT INTO fv_catalog_stock(unit_id,quantity,updated_at,updated_by) VALUES(?,?,?,?)',['woo-p-992011:unit',5,$now,(int)$actor['id']]);
    // Incomplete staging is just a candidate: before the commit, the last complete usable snapshot survives.
    fv_cat_query($db,'DELETE FROM fv_catalog_stage');
    fv_cat_query($db,'INSERT INTO fv_catalog_stage(source_id,kind,payload) VALUES(?,?,?)',[992012,'product',fv_cat_json($fixture(992012,'Synthetic Woo replacement'))]);
    verify(fv_cat_product_exists($db,'woo-p-992011'),'Old source stays visible until verified commit');
    verify(fv_cat_product_exists($db,$nativeProduct),'Native still visible during incomplete staging');
    fv_cat_commit($db);
    verify(!fv_cat_product_exists($db,'woo-p-992011'),'Absent Woo master retired only after completed commit');
    verify(fv_cat_product_exists($db,'woo-p-992012'),'New Woo master active');
    verify(fv_cat_product_exists($db,$nativeProduct),'Native draft still active after second complete import');
    verify((string)fv_cat_query($db,'SELECT summary FROM fv_catalog_master WHERE id=?',[$nativeProduct])->fetchColumn()===$nativeSummary,'Native summary unchanged');
    verify(fv_cat_native_draft_read($db,$nativeProduct)['revision']===$nativeVersion,'Native revision unchanged');
    verify((int)fv_cat_query($db,'SELECT active FROM fv_catalog_records WHERE source_id=?',[992011])->fetchColumn()===0,'Former source history kept inactive');
    verify((int)fv_cat_query($db,'SELECT quantity FROM fv_catalog_stock WHERE unit_id=?',[$nativeUnit])->fetchColumn()===7,'Accepted native inventory not deleted by source');
    verify((int)fv_cat_query($db,'SELECT quantity FROM fv_catalog_stock WHERE unit_id=?',['woo-p-992011:unit'])->fetchColumn()===5,'Historical Woo stock row retained');
    fv_cat_commit($db);
    verify((int)fv_cat_query($db,'SELECT COUNT(*) FROM fv_catalog_records WHERE source_id IN (992011,992012)')->fetchColumn()===2,'Reimport kept unique source identities');
    verify((int)fv_cat_query($db,'SELECT COUNT(*) FROM fv_catalog_master WHERE id=?',[$nativeProduct])->fetchColumn()===1,'No duplicated native master on replay');
}
