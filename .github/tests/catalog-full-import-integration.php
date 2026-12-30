<?php
declare(strict_types=1);
// Synthetic full Woo snapshot proof, CI-only. No real Woo, order, stock or customer API calls.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);
require_once __DIR__.'/../../portal-catalog-native.php';
require_once __DIR__.'/../../portal-inventory.php';
require_once __DIR__.'/../../portal-media.php';
require_once __DIR__.'/catalog-concurrent-integration.php';

const TEST_T12_REGISTRY=['finalvit'=>['name'=>'Fixture website','type'=>'sales','locales'=>['en','nl']]];
const TEST_T12_IMAGE='UklGRjIAAABXRUJQVlA4ICYAAABwAQCdASoQABAAAIAOJYwCdAF1AAD+/uWlCMNGv8b/Vr5MhwAAAA==';
const TEST_T12_OBSERVATION='Changed Woo observation during pause';

function test_catalog_t12_fields():array{
    return array_replace(fv_cat_text_blank(),['title'=>'T12 ingevoerde titel','description'=>'T12 bewaard concept']);
}

function test_catalog_woo_fixture(int $id,string $name):array{return ['id'=>$id,'name'=>$name,'type'=>'simple','permalink'=>'https://finalvit.com/product/synthetic-fixture/','sku'=>'FIXTURE-'.(string)$id,'global_unique_id'=>'00000000'.str_pad((string)$id,6,'0',STR_PAD_LEFT),'catalog_visibility'=>'visible','images'=>[],'attributes'=>[],'meta_data'=>[],'brands'=>[]];}

function test_catalog_stage_rows(PDO $db,array $rows):void{
    $db->exec('DELETE FROM fv_catalog_stage');
    foreach($rows as $id=>[$kind,$payload])fv_cat_query($db,'INSERT INTO fv_catalog_stage(source_id,kind,payload) VALUES(?,?,?)',[$id,$kind,fv_cat_json($payload)]);
}

function test_catalog_t12_seed(PDO $db,array $actor):array{
    fv_cat_schema($db);fv_cat_content_schema($db);fv_media_schema($db);fv_inv_schema($db);
    $now=fv_cat_now();
    // A native family with three reviewed source links and an unrelated, ordinary Woo product.
    // The associations are fixtures, not a workflow for creating or approving new links.
    $family=fv_cat_native_draft_create($db,$actor,[
        'name'=>'Synthetic central family','form'=>'variants','request_id'=>str_repeat('4',32),
        'net_content'=>['value'=>'30','unit'=>'ml'],
        'variant_contents'=>[
            ['selector'=>['taste'=>'cinnamon'],'mode'=>'provided','net_content'=>['value'=>'60','unit'=>'ml']],
            ['selector'=>['taste'=>'chocolate'],'mode'=>'unknown']
        ],
        'axes'=>[['key'=>'taste','label'=>'Taste','options'=>[
            ['key'=>'neutral','label'=>'Neutral'],['key'=>'cinnamon','label'=>'Cinnamon'],['key'=>'chocolate','label'=>'Chocolate']
        ]]],
        'variations'=>[['taste'=>'neutral'],['taste'=>'cinnamon'],['taste'=>'chocolate']]
    ]);
    $parent=test_catalog_woo_fixture(992020,'Synthetic Woo family');
    $parent['type']='variable';$parent['variations']=[992021,992022,992023];
    $rows=[992012=>['product',test_catalog_woo_fixture(992012,'Ordinary Woo refresh')],992020=>['product',$parent]];
    $link=static function(int $id,?string $unit,string $kind,array $payload)use($db,$family,$now):void{
        fv_cat_query($db,'INSERT INTO fv_catalog_records(source_id,product_id,unit_id,locale,kind,payload,active,observed_at) VALUES(?,?,?,?,?,?,1,?)',
            [$id,$family['product_id'],$unit,'en',$kind,fv_cat_json($payload),$now]);
    };
    $link(992020,null,'product',$parent);
    foreach($parent['variations'] as $i=>$sourceId){
        $variation=['id'=>$sourceId,'parent_id'=>992020,'sku'=>'SYNTHETIC-'.$sourceId];
        $rows[$sourceId]=['variation',$variation];
        $link($sourceId,$family['unit_ids'][$i],'variation',$variation);
    }
    test_catalog_stage_rows($db,$rows);
    fv_cat_query($db,"INSERT INTO fv_catalog_import(id,phase,page,expected,parent_cursor,started_at) VALUES(1,'commit',2,2,992020,?)
        ON DUPLICATE KEY UPDATE phase='commit',expected=2",[$now]);
    fv_cat_commit($db);
    verify(fv_cat_status($db)['phase']==='complete','T12 checkpoint includes a completed source snapshot');
    $detail=fv_cat_detail($db,$family['product_id']);
    $expectedUnits=$family['unit_ids'];sort($expectedUnits);
    verify(array_column($detail['units'],'id')===$expectedUnits&&$detail['product']['name']==='Synthetic central family','Source refresh leaves native family and all three unit IDs intact');
    verify(fv_cat_detail($db,'woo-p-992012')['product']['name']==='Ordinary Woo refresh','Ordinary source-owned product still refreshes');
    return [$family,$rows];
}

// AS-01/T12: a compatible pause in the current build, not a downgrade or backup restore.
// Both the authentication suite and the recovery test use this sequence of accepted writes.
function test_catalog_paused_reimport(PDO $db,array $actor,array $family,array $rows):void{
    $previousFlag=getenv('HOLOMED_NATIVE_DRAFTS');
    $id=$family['product_id'];$unit=$family['unit_ids'][0];
    $reviewer=array_replace($actor,['id'=>(int)$actor['id']+990000]); // second synthetic service-layer actor
    $registry=TEST_T12_REGISTRY;
    try{
        putenv('HOLOMED_NATIVE_DRAFTS=1');
        $checkpoint=fv_cat_native_draft_read($db,$id);
        verify(fv_cat_native_enabled()&&$checkpoint['revision']===$family['revision'],'T12 starts at the linked family checkpoint');
        verify(fv_cat_native_size_locked($db,$id),'An existing source link protects contents before any stock entry');
        try{
            fv_cat_native_draft_update($db,$actor,$id,'Unexpected relabel',$checkpoint['revision'],null,[['unit_id'=>$unit,'mode'=>'unknown']]);
            throw new LogicException('Existing link allowed a contents change');
        }catch(RuntimeException $e){verify($e->getMessage()==='catalog_native_size_locked','Link blocks a stale contents edit');}
        $first=fv_cat_native_draft_rename($db,$actor,$id,'T12 first edit',$checkpoint['revision']);
        $second=fv_cat_native_draft_rename($db,$reviewer,$id,'T12 accepted name',$first['revision']);
        fv_cat_save_plan($db,$actor,$id,['finalvit'],$registry);
        $when=gmdate('Y-m-d\TH:i:s\Z',time()-300);
        $article=['code'=>'T12-EXACT','description'=>'Synthetic T12 unit','unit_label'=>'stuk'];
        $registered=fv_exact_register($db,$actor,['revision'=>fv_exact_view($db)['revision'],'as_of'=>$when,'rows'=>[$article]]);
        fv_exact_save($db,$reviewer,['revision'=>$registered['revision'],'confirmed'=>true,'changes'=>[
            ['code'=>$article['code'],'decision'=>'link','unit'=>$unit]
        ]]);
        $receipts=[];
        foreach(['physical'=>'9','free'=>'0'] as $kind=>$qty){
            $input=['kind'=>$kind,'as_of'=>$when,'rows'=>[$article+['quantity'=>$qty]]];
            $preview=fv_inv_import_preview($db,$input);
            verify($preview['ready']===1,'T12 reviewed mapping accepts '.$kind.' observation');
            fv_inv_import_apply($db,$actor,$input+['confirmed'=>true,'fingerprint'=>$preview['fingerprint']]);
            $receipts[$kind==='free'?'fv_inv_free_imports':'fv_inv_imports']=$preview['fingerprint'];
        }
        $ctx=fv_cat_text_context(fv_cat_detail($db,$id),'nl','',$registry);
        $fields=test_catalog_t12_fields();
        fv_cat_text_save($db,$reviewer,$id,'nl','',['fields'=>$fields,'state'=>'draft','revision'=>$ctx['revision'],'basis_hash'=>$ctx['basis_hash']],$registry);
        $image=fv_media_upload($db,$actor,['id'=>$id,'filename'=>'t12-fixture.webp','data'=>TEST_T12_IMAGE]);
        fv_media_save($db,$reviewer,['id'=>$id,'unit'=>$unit,'channel'=>'finalvit','locale'=>'nl','action'=>'images_save',
            'revision'=>fv_media_profile($db,$id)['revision'],'rule'=>['main'=>$image['id'],'gallery'=>[],'google'=>'website']],$registry);
        fv_cat_lifecycle_change($db,$reviewer,['id'=>$id,'action'=>'availability','confirmed'=>true,
            'revision'=>fv_cat_detail($db,$id)['product']['lifecycle_revision'],'state'=>'inactive','inactive_mode'=>'temporary']);

        $accepted=test_catalog_t12_local($db,$family);
        verify(array_map('intval',array_column($accepted['catalog_native_history'],'changed_by'))===[(int)$actor['id'],$reviewer['id']],'T12 both accepted edits audited in sequence');
        verify($accepted['catalog_native_drafts'][0]['revision']===$second['revision'],'T12 accepted revision recorded');
        verify($accepted['media_assets'][0]['id']===$image['id'],'T12 original uploaded asset retained');
        foreach($receipts as $table=>$fingerprint)verify(in_array($fingerprint,array_column($accepted[$table],'fingerprint'),true),'T12 accepted import receipt for '.$table);
        putenv('HOLOMED_NATIVE_DRAFTS=0');
        fv_cat_schema($db);
        test_catalog_t12_reimport($db,$family,$rows,$accepted,TEST_T12_OBSERVATION);
        echo "AS-01 T12: current build paused, accepted local changes preserved through simulated full Woo reimport\n";
    }finally{
        if($previousFlag===false)putenv('HOLOMED_NATIVE_DRAFTS');else putenv('HOLOMED_NATIVE_DRAFTS='.$previousFlag);
    }
}

// Compare persisted rows, including binary image bytes, audit records and revision tokens.
// Source observations may refresh, their associations must stay identical.
function test_catalog_t12_local(PDO $db,array $family):array{
    $id=$family['product_id'];$unit=$family['unit_ids'][0];
    $out=['master'=>fv_cat_query($db,'SELECT * FROM fv_catalog_master WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC),
        'owners'=>fv_cat_query($db,'SELECT * FROM fv_catalog_identity_owners WHERE entity_id=? OR entity_id IN (SELECT id FROM fv_catalog_units WHERE product_id=?) ORDER BY entity_type,entity_id',[$id,$id])->fetchAll(PDO::FETCH_ASSOC),
        'links'=>fv_cat_query($db,'SELECT source_id,product_id,unit_id,kind,locale,active FROM fv_catalog_records WHERE product_id=? ORDER BY source_id',[$id])->fetchAll(PDO::FETCH_ASSOC)];
    foreach(['catalog_units','catalog_native_drafts','catalog_native_unit_selectors','catalog_native_history','catalog_plans',
             'catalog_texts','catalog_text_versions','media_profiles','media_versions','media_assets','catalog_lifecycle','catalog_lifecycle_history'] as $table){
        $out[$table]=fv_cat_query($db,"SELECT * FROM fv_$table WHERE product_id=? ORDER BY 1,2",[$id])->fetchAll(PDO::FETCH_ASSOC);
    }
    foreach(['catalog_stock','inv_source','inv_free','inv_history','inv_exact_map'] as $table){
        $out[$table]=fv_cat_query($db,"SELECT * FROM fv_$table WHERE unit_id=? ORDER BY 1",[$unit])->fetchAll(PDO::FETCH_ASSOC);
    }
    foreach(['inv_exact_articles','inv_exact_history'] as $table){
        $out[$table]=fv_cat_query($db,"SELECT * FROM fv_$table WHERE code=? ORDER BY 1",['T12-EXACT'])->fetchAll(PDO::FETCH_ASSOC);
    }
    foreach(['fv_inv_imports','fv_inv_free_imports'] as $table)$out[$table]=$db->query("SELECT * FROM $table ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    foreach($out as $table=>$values)verify(!empty($values),'T12 fixture actually populated '.$table);
    verify(array_column($out['owners'],'origin')===array_fill(0,4,'native'),'T12 master and three native unit owners present');
    $history=$out['catalog_native_history'];$draft=$out['catalog_native_drafts'][0];
    verify(count($history)===2&&$history[0]['old_revision']===$family['revision']&&$history[0]['new_revision']===$history[1]['old_revision']&&
        $history[1]['new_revision']===$draft['revision']&&$history[0]['changed_by']!==$history[1]['changed_by'],'T12 two distinct edits form a complete revision chain');
    verify($out['media_assets'][0]['content']===base64_decode(TEST_T12_IMAGE,true),'T12 original image bytes are intact');
    return $out;
}

function test_catalog_t12_check(PDO $db,array $family,array $accepted,string $observation):void{
    $id=$family['product_id'];$unit=$family['unit_ids'][0];
    $registry=TEST_T12_REGISTRY;
    $detail=fv_cat_detail($db,$id);
    $records=array_column($detail['records'],null,'source_id');
    verify($records[992020]['active']&&$records[992020]['payload']['name']===$observation,'T12 expected Woo observation committed');
    foreach($family['unit_ids'] as $i=>$articleId)verify($records[992021+$i]['unit_id']===$articleId&&$records[992021+$i]['active'],'T12 variation still points to its original article');
    $native=fv_cat_native_detail($db,$id,$detail);
    $contents=array_column($native['units'],'content','id');
    verify($contents[$unit]===['mode'=>'inherited','net_content'=>['value'=>'30','unit'=>'ml']]&&
        $contents[$family['unit_ids'][1]]===['mode'=>'provided','net_content'=>['value'=>'60','unit'=>'ml']]&&
        $contents[$family['unit_ids'][2]]===['mode'=>'unknown','net_content'=>null],'T12 per-article contents still resolve after paused reimport');
    verify($native['native_draft']['revision']===$accepted['catalog_native_drafts'][0]['revision']&&$native['native_draft']['size_locked']&&
        $native['native_draft']['spec']['name']==='T12 accepted name'&&$detail['product']['name']==='T12 accepted name','T12 latest draft remains readable and linked contents are locked');
    verify($detail['product']['lifecycle']['state']==='inactive'&&$detail['product']['lifecycle']['inactive_mode']==='temporary'&&$detail['channels']===['finalvit'],'T12 inactive choice and channel plan retained');
    verify(fv_cat_text_context($detail,'nl','',$registry)['fields']===test_catalog_t12_fields()&&fv_media_view($db,$detail,$registry,$unit,'finalvit','nl')['effective']['main']===$accepted['media_assets'][0]['id'],'T12 local text and variant image still resolve');
    $stock=fv_inv_read($db);$free=fv_inv_free_read($db);
    verify(fv_exact_records($db)['T12-EXACT']['unit']===$unit&&$stock[$unit]['provenance']['source']==='exact'&&$stock[$unit]['quantity']===9&&$free[$unit]['quantity']===0,'T12 linked physical and free stock remain distinct');
    foreach(array_slice($family['unit_ids'],1) as $untouched){
        verify(isset($stock[$untouched])&&$stock[$untouched]['quantity']===null&&!isset($free[$untouched]),'T12 untouched stock remains unknown');
    }
}

function test_catalog_t12_reimport(PDO $db,array $family,array $rows,array $accepted,string $observation):void{
    verify(!fv_cat_native_enabled(),'T12 compatible build has native editing paused');
    $rows[992020][1]['name']=$observation;
    $fetch=static function(array $credentials,?int $parent,int $page)use($rows):array{
        verify($credentials===[]&&$page===1&&($parent===null||$parent===992020),'T12 fixture only, no connector credentials');
        $batch=[];
        foreach($rows as [$kind,$payload]){
            if($parent===null?$kind==='product':($kind==='variation'&&$payload['parent_id']===$parent))$batch[]=$payload+['status'=>'publish'];
        }
        return ['rows'=>$batch,'total'=>count($batch),'pages'=>1];
    };
    // Separate CI invocations must not share a lock or use a portal installation.
    $dir=sys_get_temp_dir().'/holomed-t12-'.bin2hex(random_bytes(12));
    if(!mkdir($dir,0700))throw new RuntimeException('T12 temporary lock directory');
    try{
        $status=fv_cat_start($db,$dir);
        foreach(['products','variations','variations','commit'] as $phase){
            verify($status['phase']===$phase,'T12 expected '.$phase.' before next import step');
            $status=fv_cat_step($db,$dir,[],$fetch);
        }
        verify($status['phase']==='complete'&&$status['staged_products']===2&&$status['staged_variations']===3,'T12 completed a full simulated Woo import');
    }finally{
        if(is_file($dir.'/holomed-catalog-import.lock'))unlink($dir.'/holomed-catalog-import.lock');
        rmdir($dir);
    }
    verify(test_catalog_t12_local($db,$family)===$accepted,'T12 paused import preserves all accepted local rows');
    test_catalog_t12_check($db,$family,$accepted,$observation);
}

// Inspect the restored database before the first write. Do not initialize any schema here.
function test_catalog_t12_readback(PDO $db,array $family,array $rows):void{
    verify(!fv_cat_native_enabled()&&fv_cat_native_schema_ready($db),'T12 restored schema is compatible and editing is paused');
    verify(fv_cat_status($db)['phase']==='complete','T12 last accepted source import restored');
    $accepted=test_catalog_t12_local($db,$family);
    test_catalog_t12_check($db,$family,$accepted,TEST_T12_OBSERVATION);
    test_catalog_t12_reimport($db,$family,$rows,$accepted,'Changed Woo observation after restore');
}

function test_catalog_full_import(PDO $db,array $actor):void{
    fv_cat_schema($db);
    $native=fv_cat_native_draft_create($db,$actor,['name'=>'Synthetic own draft','form'=>'single','request_id'=>str_repeat('e',32)]);
    $nativeProduct=$native['product_id'];$nativeUnit=$native['unit_ids'][0];
    $nativeSummary=(string)fv_cat_query($db,'SELECT summary FROM fv_catalog_master WHERE id=?',[$nativeProduct])->fetchColumn();
    $nativeVersion=$native['revision'];

    fv_cat_query($db,'DELETE FROM fv_catalog_stage');
    fv_cat_query($db,'INSERT INTO fv_catalog_stage(source_id,kind,payload) VALUES(?,?,?)',[992011,'product',fv_cat_json(test_catalog_woo_fixture(992011,'Synthetic Woo initial'))]);
    fv_cat_commit($db);
    verify(fv_cat_product_exists($db,$nativeProduct),'Native product survives full Woo import');
    verify(fv_cat_product_exists($db,'woo-p-992011'),'First Woo product appeared');
    test_catalog_concurrent($db,$actor);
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
    fv_cat_query($db,'INSERT INTO fv_catalog_stage(source_id,kind,payload) VALUES(?,?,?)',[992012,'product',fv_cat_json(test_catalog_woo_fixture(992012,'Synthetic Woo replacement'))]);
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

    [$family,$rows]=test_catalog_t12_seed($db,$actor);
    $expectedUnits=$family['unit_ids'];sort($expectedUnits);
    $stage=static fn(array $candidate)=>test_catalog_stage_rows($db,$candidate);
    $state=static function()use($db):array{
        $out=[];
        foreach(['master'=>'id','units'=>'id','records'=>'source_id','identity_owners'=>'entity_type,entity_id','stock'=>'unit_id',
                 'native_drafts'=>'product_id','native_unit_selectors'=>'unit_id','native_history'=>'id'] as $table=>$order){
            $out[$table]=$db->query("SELECT * FROM fv_catalog_$table ORDER BY $order")->fetchAll(PDO::FETCH_ASSOC);
        }
        return $out;
    };
    $reject=static function(array $candidate,string $code)use($db,$stage,$state):void{
        $before=$state();
        $stage($candidate);
        try{fv_cat_commit($db);throw new LogicException('Unsafe candidate accepted: '.$code);}
        catch(RuntimeException $e){verify($e->getMessage()===$code,'Expected '.$code.', got '.$e->getMessage());}
        verify(!$db->inTransaction()&&$state()===$before,'Failed candidate preserves identities, owners, source observations, revisions, history and stock: '.$code);
    };
    $bad=$rows;unset($bad[992023]);$reject($bad,'incomplete_variation_list');
    $bad=$rows;$bad[992021][1]['parent_id']=992012;$reject($bad,'incomplete_variation_list');
    $bad=$rows;$bad[992020][1]['variations'][]=992022;$reject($bad,'invalid_variant_list');
    $bad=$rows;unset($bad[992020][1]['variations'],$bad[992021],$bad[992022],$bad[992023]);$reject($bad,'invalid_variant_list');
    $bad=$rows;$bad[992012][1]['id']=992091;$reject($bad,'source_id_mismatch');
    $bad=$rows;$bad[992012][1]['type']='bundle';$reject($bad,'source_type_conflict');
    $bad=$rows;$bad[992020][1]=test_catalog_woo_fixture(992020,'Cannot silently convert to simple');
    unset($bad[992021],$bad[992022],$bad[992023]);$reject($bad,'source_identity_conflict');
    $bad=$rows;$bad[992020][1]['variations']=[992021,992022];
    $bad[992023]=['product',test_catalog_woo_fixture(992023,'Cannot reuse a variation as a product')];$reject($bad,'source_identity_conflict');
    $bad=$rows;$bad[992020][1]['variations'][]=992024;
    $bad[992024]=['variation',['id'=>992024,'parent_id'=>992020]];
    $reject($bad,'native_source_link_conflict');

    // Simulate broken historical targets in the disposable fixture, leaving the
    // original source link and stock in place. Only the test repairs the target.
    $simple='woo-p-992012';$article=$simple.':unit';
    $masterRow=fv_cat_query($db,'SELECT id,summary,active,updated_at FROM fv_catalog_master WHERE id=?',[$simple])->fetch(PDO::FETCH_NUM);
    $unitRow=fv_cat_query($db,'SELECT id,product_id,summary,active FROM fv_catalog_units WHERE id=?',[$article])->fetch(PDO::FETCH_NUM);
    fv_cat_query($db,'INSERT INTO fv_catalog_stock(unit_id,quantity,updated_at,updated_by) VALUES(?,?,?,?)',[$article,6,$now,(int)$actor['id']]);
    $intact=$state();
    fv_cat_query($db,'DELETE FROM fv_catalog_units WHERE id=?',[$article]);
    $reject($rows,'source_target_missing');
    fv_cat_query($db,'INSERT INTO fv_catalog_units(id,product_id,summary,active) VALUES(?,?,?,?)',$unitRow);
    fv_cat_query($db,'DELETE FROM fv_catalog_master WHERE id=?',[$simple]);
    $reject($rows,'source_target_missing');
    fv_cat_query($db,'INSERT INTO fv_catalog_master(id,summary,active,updated_at) VALUES(?,?,?,?)',$masterRow);
    fv_cat_query($db,'UPDATE fv_catalog_master SET summary=? WHERE id=?',[fv_cat_json(['type'=>'variable']),$simple]);
    $reject($rows,'simple_master_conflict');
    fv_cat_query($db,'UPDATE fv_catalog_master SET summary=? WHERE id=?',[$masterRow[1],$simple]);
    fv_cat_query($db,'UPDATE fv_catalog_units SET product_id=? WHERE id=?',['woo-p-992011',$article]);
    $reject($rows,'unit_parent_conflict');
    fv_cat_query($db,'UPDATE fv_catalog_units SET product_id=? WHERE id=?',[$simple,$article]);
    fv_cat_query($db,'INSERT INTO fv_catalog_units(id,product_id,summary,active) VALUES(?,?,?,0)',['ambiguous-fixture-unit',$simple,'{}']);
    $reject($rows,'simple_unit_conflict');
    fv_cat_query($db,'DELETE FROM fv_catalog_units WHERE id=?',['ambiguous-fixture-unit']);
    verify($state()===$intact,'Fixture repairs restore the exact pre-failure state');
    $rows[992012][1]['name']='Reconciled simple source';
    $stage($rows);fv_cat_commit($db);
    $recovered=fv_cat_detail($db,$simple);
    verify($recovered['product']['name']==='Reconciled simple source'&&array_column($recovered['units'],'id')===[$article]&&
        $recovered['units'][0]['stock']===6&&$recovered['records'][0]['unit_id']===$article,'Reconciled import refreshes the original sellable unit without losing stock');
    $stage($rows);fv_cat_commit($db);
    verify(array_column(fv_cat_detail($db,$family['product_id'])['units'],'id')===$expectedUnits,'Valid retry keeps exactly the linked units');
    test_catalog_paused_reimport($db,$actor,$family,$rows);

    // Only the two WPML keys come from the checked-in map. All payloads and
    // historical targets are synthetic. The new translation sorts before its partner.
    $legacyMaster='fixture-legacy-master';$legacyUnit='fixture-legacy-article';
    $groups=[];
    foreach(fv_gsc_product_catalog()['products'] as $entry){
        if(($entry['type']??null)==='simple'&&is_int($entry['translation_group']??null)&&is_int($entry['id']??null)){
            $groups[$entry['translation_group']][$entry['language']]=$entry['id'];
        }
    }
    $pair=null;
    foreach($groups as $group)if(isset($group['en'],$group['nl'])&&$group['en']<$group['nl']){$pair=$group;break;}
    verify($pair!==null,'An existing bilingual simple group is available for this synthetic import');
    $enId=$pair['en'];$nlId=$pair['nl'];
    $nl=test_catalog_woo_fixture($nlId,'Synthetic Dutch partner');
    $en=array_replace($nl,['id'=>$enId,'name'=>'Synthetic English translation']);
    fv_cat_upsert_imported($db,[$legacyMaster=>['id'=>$legacyMaster,'type'=>'simple','name'=>'Fixture historical master']],
        [$legacyUnit=>['id'=>$legacyUnit,'product_id'=>$legacyMaster]],$now);
    fv_cat_query($db,"INSERT INTO fv_catalog_records(source_id,product_id,unit_id,locale,kind,payload,active,observed_at) VALUES(?,?,?,'nl','product',?,1,?)",
        [$nlId,$legacyMaster,$legacyUnit,fv_cat_json($nl),$now]);
    fv_cat_query($db,'INSERT INTO fv_catalog_stock(unit_id,quantity,updated_at,updated_by) VALUES(?,?,?,?)',[$legacyUnit,8,$now,(int)$actor['id']]);
    $newOnly=$rows+[$enId=>['product',$en]];
    $reject($newOnly,'simple_master_conflict');
    $both=$newOnly+[$nlId=>['product',$nl]];
    $bad=$both;$bad[$enId][1]['global_unique_id']='90000000000001';
    $reject($bad,'simple_translation_conflict');
    $stage($both);
    require_once __DIR__.'/catalog-simple-reimport.php';
    for($attempt=1;$attempt<=2;$attempt++){
        fv_cat_commit($db);
        test_simple_readback($db,$enId,$nlId);
        $translated=fv_cat_detail($db,$legacyMaster);
        verify(array_column($translated['records'],'source_id')===[$enId,$nlId]&&array_column($translated['records'],'unit_id')===[$legacyUnit,$legacyUnit]&&
            array_column($translated['records'],'active')===[true,true],'Both translations retain one established pair on attempt '.$attempt);
        verify(array_column($translated['units'],'id')===[$legacyUnit]&&$translated['units'][0]['stock']===8&&
            (int)fv_cat_query($db,'SELECT COUNT(*) FROM fv_catalog_units WHERE product_id=?',[$legacyMaster])->fetchColumn()===1,
            'No additional active or inactive stock identity after translation import '.$attempt);
    }
    $db->exec('DELETE FROM fv_catalog_stage');

    // Simulate a mature catalogue with 22 active products and a truncated one-product response.
    for($i=0;$i<22;$i++){
        $id=993000+$i;
        fv_cat_query($db,"INSERT INTO fv_catalog_stage(source_id,kind,payload) VALUES(?,'product',?)",[$id,fv_cat_json(test_catalog_woo_fixture($id,'Synthetic full source '.$i))]);
    }
    fv_cat_commit($db);
    verify(fv_cat_product_exists($db,'woo-p-993000'),'Full 22-product snapshot accepted');
    $db->exec('DELETE FROM fv_catalog_stage');
    fv_cat_query($db,"INSERT INTO fv_catalog_stage(source_id,kind,payload) VALUES(?,'product',?)",[993001,fv_cat_json(test_catalog_woo_fixture(993001,'Synthetic partial source'))]);
    try{fv_cat_commit($db);throw new LogicException('Unexpected shrink accepted');}
    catch(RuntimeException $e){verify($e->getMessage()==='source_snapshot_shrink','Partial source rejected rather than mass-retired');}
    verify(fv_cat_product_exists($db,'woo-p-993000'),'Previous complete Woo product survives shrinking source');
    verify(fv_cat_product_exists($db,$nativeProduct),'Native product survives both blocked imports');
    verify(fv_cat_native_draft_read($db,$nativeProduct)['revision']===$nativeVersion,'Accepted native edit survives rejected snapshots');
    $db->exec('DELETE FROM fv_catalog_stage');
    // Count mismatch remains a hard stop, even if a candidate has a valid product.
    for($i=0;$i<22;$i++){
        $id=993000+$i;
        fv_cat_query($db,"INSERT INTO fv_catalog_stage(source_id,kind,payload) VALUES(?,'product',?)",[$id,fv_cat_json(test_catalog_woo_fixture($id,'Synthetic full source '.$i))]);
    }
    fv_cat_query($db,"INSERT INTO fv_catalog_import(id,phase,page,expected,parent_cursor,started_at,finished_at,error_code) VALUES(1,'commit',1,23,0,?,NULL,NULL) ON DUPLICATE KEY UPDATE phase='commit',expected=23",[$now]);
    try{fv_cat_commit($db);throw new LogicException('Expected-count mismatch committed');}
    catch(RuntimeException $e){verify($e->getMessage()==='source_snapshot_mismatch','Mismatched import count rejected');}
    verify(fv_cat_product_exists($db,'woo-p-993000'),'Mismatched count leaves last known-good source active');
    fv_cat_query($db,"UPDATE fv_catalog_import SET phase='complete',expected=22 WHERE id=1");
    $db->exec('DELETE FROM fv_catalog_stage');

    // The Actions auth job provides Docker and the MariaDB image. Never pass its database to T12.
    if(getenv('GITHUB_ACTIONS')==='true'){
        passthru('python3 '.escapeshellarg(__DIR__.'/catalog-restart.py'),$exit);
        verify($exit===0,'AS-01 isolated MariaDB restart failed');
        passthru('bash '.escapeshellarg(__DIR__.'/catalog-recovery.sh'),$exit);
        verify($exit===0,'T12 isolated MariaDB recovery failed');
        require_once __DIR__.'/catalog-editor-integration.php';
        test_catalog_editor($db,$actor);
    }
    test_simple_reimport($db,$actor,$both,$enId,$nlId,$nativeProduct,$state);
}
