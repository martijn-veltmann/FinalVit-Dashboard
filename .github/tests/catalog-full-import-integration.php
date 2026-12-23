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
    $fixture=static function(int $id,string $name):array{return ['id'=>$id,'name'=>$name,'type'=>'simple','permalink'=>'https://finalvit.com/product/synthetic-fixture/','sku'=>'FIXTURE-'.(string)$id,'global_unique_id'=>'00000000'.str_pad((string)$id,6,'0',STR_PAD_LEFT),'catalog_visibility'=>'visible','images'=>[],'attributes'=>[],'meta_data'=>[],'brands'=>[]];};
    fv_cat_query($db,'DELETE FROM fv_catalog_stage');
    fv_cat_query($db,'INSERT INTO fv_catalog_stage(source_id,kind,payload) VALUES(?,?,?)',[992011,'product',fv_cat_json($fixture(992011,'Synthetic Woo initial'))]);
    fv_cat_commit($db);
    verify(fv_cat_product_exists($db,$nativeProduct),'Native product survives full Woo import');
    verify(fv_cat_product_exists($db,'woo-p-992011'),'First Woo product appeared');
    $foundSku=fv_cat_candidates($db,'FIXTURE-992011');
    verify($foundSku['total']>=1&&$foundSku['rows'][0]['id']==='woo-p-992011'&&$foundSku['rows'][0]['matched_by']==='sku','Exact SKU points to existing source product');
    $foundGtin=fv_cat_candidates($db,'00000000992011');
    verify($foundGtin['total']>=1&&$foundGtin['rows'][0]['id']==='woo-p-992011'&&$foundGtin['rows'][0]['gtin']==='00000000992011','GTIN remains a string with leading zeros');

    verify((int)fv_cat_query($db,'SELECT active FROM fv_catalog_records WHERE source_id=?',[992011])->fetchColumn()===1,'Woo source observed');
    // An accepted native edit after the first checkpoint must survive later source refresh and compatible fallback.
    $accepted=fv_cat_native_draft_rename($db,$actor,$nativeProduct,'Synthetic own accepted edit',$nativeVersion);
    $nativeVersion=$accepted['revision'];
    $nativeSummary=(string)fv_cat_query($db,'SELECT summary FROM fv_catalog_master WHERE id=?',[$nativeProduct])->fetchColumn();
    $now=fv_cat_now();
    fv_cat_query($db,'INSERT INTO fv_catalog_stock(unit_id,quantity,updated_at,updated_by) VALUES(?,?,?,?)',[$nativeUnit,7,$now,(int)$actor['id']]);
    fv_cat_query($db,'INSERT INTO fv_catalog_stock(unit_id,quantity,updated_at,updated_by) VALUES(?,?,?,?)',['woo-p-992011:unit',5,$now,(int)$actor['id']]);
    // A malformed/incomplete snapshot with an orphaned variant is not evidence that an existing product vanished.
    fv_cat_query($db,'DELETE FROM fv_catalog_stage');
    fv_cat_query($db,'INSERT INTO fv_catalog_stage(source_id,kind,payload) VALUES(?,?,?)',[992099,'variation',fv_cat_json(['id'=>992099,'parent_id'=>992098,'attributes'=>[]])]);
    try{fv_cat_commit($db);throw new LogicException('Incomplete snapshot committed');}
    catch(RuntimeException $e){verify(in_array($e->getMessage(),['source_snapshot_empty','missing_variant_parent'],true),'Incomplete variant snapshot rejected');}
    verify(fv_cat_product_exists($db,'woo-p-992011'),'Rejected import cannot retire prior source product');
    verify(fv_cat_product_exists($db,$nativeProduct),'Rejected import cannot retire native product');
    verify((int)fv_cat_query($db,'SELECT active FROM fv_catalog_records WHERE source_id=?',[992011])->fetchColumn()===1,'Source observation remains active after rejected snapshot');
    // Simulate an interrupted ownership backfill after a native-to-Woo association.
    // The durable native draft/selector must win over the generic source association.
    fv_cat_query($db,"INSERT INTO fv_catalog_records(source_id,product_id,unit_id,locale,kind,payload,active,observed_at) VALUES(994444,?,?,?,'product','{}',1,?)",[$nativeProduct,$nativeUnit,'en',$now]);
    fv_cat_query($db,"DELETE FROM fv_catalog_identity_owners WHERE entity_type='master' AND entity_id=?",[$nativeProduct]);
    fv_cat_query($db,"DELETE FROM fv_catalog_identity_owners WHERE entity_type='unit' AND entity_id=?",[$nativeUnit]);
    verify(fv_cat_import_owner($db,'master',$nativeProduct)===null,'Fixture missing master ownership before recovery');
    verify(fv_cat_import_owner($db,'unit',$nativeUnit)===null,'Fixture missing unit ownership before recovery');
    // Incomplete staging is just a candidate: before the commit, the last complete usable snapshot survives.
    fv_cat_query($db,'DELETE FROM fv_catalog_stage');
    fv_cat_query($db,'INSERT INTO fv_catalog_stage(source_id,kind,payload) VALUES(?,?,?)',[992012,'product',fv_cat_json($fixture(992012,'Synthetic Woo replacement'))]);
    verify(fv_cat_product_exists($db,'woo-p-992011'),'Old source stays visible until verified commit');
    verify(fv_cat_product_exists($db,$nativeProduct),'Native still visible during incomplete staging');
    fv_cat_commit($db);
    verify(!fv_cat_product_exists($db,'woo-p-992011'),'Absent Woo master retired only after completed commit');
    $historical=fv_cat_candidates($db,'FIXTURE-992011');
    verify($historical['rows'][0]['status']==='source_missing','Retired source remains discoverable before native duplicate creation');
    verify(fv_cat_product_exists($db,'woo-p-992012'),'New Woo master active');
    verify(fv_cat_product_exists($db,$nativeProduct),'Native draft still active after second complete import');
    verify(fv_cat_import_owner($db,'master',$nativeProduct)==='native','Durable native master ownership recovered before Woo source ownership');
    verify(fv_cat_import_owner($db,'unit',$nativeUnit)==='native','Durable native unit ownership recovered before Woo source ownership');
    verify((string)fv_cat_query($db,'SELECT summary FROM fv_catalog_master WHERE id=?',[$nativeProduct])->fetchColumn()===$nativeSummary,'Native summary unchanged');
    verify(fv_cat_native_draft_read($db,$nativeProduct)['revision']===$nativeVersion,'Native revision unchanged');
    verify((int)fv_cat_query($db,'SELECT active FROM fv_catalog_records WHERE source_id=?',[992011])->fetchColumn()===0,'Former source history kept inactive');
    verify((int)fv_cat_query($db,'SELECT quantity FROM fv_catalog_stock WHERE unit_id=?',[$nativeUnit])->fetchColumn()===7,'Accepted native inventory not deleted by source');
    verify((int)fv_cat_query($db,'SELECT quantity FROM fv_catalog_stock WHERE unit_id=?',['woo-p-992011:unit'])->fetchColumn()===5,'Historical Woo stock row retained');
    fv_cat_commit($db);
    verify((int)fv_cat_query($db,'SELECT COUNT(*) FROM fv_catalog_records WHERE source_id IN (992011,992012)')->fetchColumn()===2,'Reimport kept unique source identities');
    verify((int)fv_cat_query($db,'SELECT COUNT(*) FROM fv_catalog_master WHERE id=?',[$nativeProduct])->fetchColumn()===1,'No duplicated native master on replay');
    // Never retire the previous complete catalogue based on an empty candidate.
    $db->exec('DELETE FROM fv_catalog_stage');
    try{fv_cat_commit($db);throw new LogicException('Empty snapshot accepted');}
    catch(RuntimeException $e){verify($e->getMessage()==='source_snapshot_empty','Empty candidate rejected');}
    verify(fv_cat_product_exists($db,'woo-p-992012'),'Empty candidate preserved the last Woo source');

    // Simulate a mature catalogue with 22 active products and a truncated one-product response.
    for($i=0;$i<22;$i++){
        $id=993000+$i;
        fv_cat_query($db,"INSERT INTO fv_catalog_stage(source_id,kind,payload) VALUES(?,'product',?)",[$id,fv_cat_json($fixture($id,'Synthetic full source '.$i))]);
    }
    fv_cat_commit($db);
    verify(fv_cat_product_exists($db,'woo-p-993000'),'Full 22-product snapshot accepted');
    $db->exec('DELETE FROM fv_catalog_stage');
    fv_cat_query($db,"INSERT INTO fv_catalog_stage(source_id,kind,payload) VALUES(?,'product',?)",[993001,fv_cat_json($fixture(993001,'Synthetic partial source'))]);
    try{fv_cat_commit($db);throw new LogicException('Unexpected shrink accepted');}
    catch(RuntimeException $e){verify($e->getMessage()==='source_snapshot_shrink','Partial source rejected rather than mass-retired');}
    verify(fv_cat_product_exists($db,'woo-p-993000'),'Previous complete Woo product survives shrinking source');
    verify(fv_cat_product_exists($db,$nativeProduct),'Native product survives both blocked imports');
    verify(fv_cat_native_draft_read($db,$nativeProduct)['revision']===$nativeVersion,'Accepted native edit survives rejected snapshots');
    $db->exec('DELETE FROM fv_catalog_stage');
    // Count mismatch remains a hard stop, even if a candidate has a valid product.
    for($i=0;$i<22;$i++){
        $id=993000+$i;
        fv_cat_query($db,"INSERT INTO fv_catalog_stage(source_id,kind,payload) VALUES(?,'product',?)",[$id,fv_cat_json($fixture($id,'Synthetic full source '.$i))]);
    }
    fv_cat_query($db,"INSERT INTO fv_catalog_import(id,phase,page,expected,parent_cursor,started_at,finished_at,error_code) VALUES(1,'commit',1,23,0,?,NULL,NULL) ON DUPLICATE KEY UPDATE phase='commit',expected=23",[$now]);
    try{fv_cat_commit($db);throw new LogicException('Expected-count mismatch committed');}
    catch(RuntimeException $e){verify($e->getMessage()==='source_snapshot_mismatch','Mismatched import count rejected');}
    verify(fv_cat_product_exists($db,'woo-p-993000'),'Mismatched count leaves last known-good source active');
    fv_cat_query($db,"UPDATE fv_catalog_import SET phase='complete',expected=22 WHERE id=1");
    $db->exec('DELETE FROM fv_catalog_stage');

}
