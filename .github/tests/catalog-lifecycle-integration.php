<?php
declare(strict_types=1);
// Disposable, synthetic MariaDB fixtures only. Run last: the real source import
// intentionally changes which fixture products are present in the source.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);
require_once __DIR__.'/../../portal-guided-import.php';
require_once __DIR__.'/../../portal-media.php';

function test_catalog_lifecycle(PDO $db,array $actor):void{
    fv_cat_schema($db);fv_cat_content_schema($db);fv_inv_schema($db);fv_media_schema($db);
    require_once __DIR__.'/catalog-simple-link-integration.php';
    test_catalog_simple_link($db);
    $id='woo-p-88001';$a='woo-v-88011';$b='woo-v-88012';
    $target='woo-p-88002';$wrongLanguage='woo-p-88003';$wrongChannel='woo-p-88004';
    $registry=[
        'finalvit'=>['name'=>'Fixture website','type'=>'sales','locales'=>['en','nl']],
        'amazon-de'=>['name'=>'Fixture marketplace','type'=>'sales','locales'=>['en','nl']],
        'levertraan'=>['name'=>'Fixture alternative website','type'=>'sales','locales'=>['en','nl']]
    ];
    $groups=['websites'=>[['id'=>'finalvit','name'=>'Fixture website','type'=>'sales']],
        'marketplaces'=>[['id'=>'amazon-de','name'=>'Fixture marketplace','type'=>'sales']],'wholesale'=>[],'other'=>[]];
    $source=[];
    foreach([88001=>['variable','Lifecycle fixture','en'],88002=>['simple','Redirect fixture','en'],
        88003=>['simple','Other language fixture','nl'],88004=>['simple','Other channel fixture','en']] as $sourceId=>[$type,$name,$locale]){
        $source[$sourceId]=['kind'=>'product','payload'=>fv_cat_normalize([
            'id'=>$sourceId,'status'=>'publish','type'=>$type,'name'=>$name,'variations'=>$sourceId===88001?[88011,88012]:[],'slug'=>'lifecycle-fixture-'.$sourceId,
            'permalink'=>'https://finalvit.com/'.($locale==='nl'?'nl/':'').'product/lifecycle-fixture-'.$sourceId.'/',
            'sku'=>'LIFECYCLE-P-'.$sourceId,'description'=>'Synthetic lifecycle source description',
            'short_description'=>'Synthetic fixture','brands'=>[['name'=>'Test fixture']],
            'images'=>[['id'=>88021,'src'=>'https://finalvit.com/wp-content/uploads/lifecycle-fixture.webp','alt'=>'Fixture source image']],
            'manage_stock'=>true,'stock_quantity'=>42,'stock_status'=>'instock',
            'meta_data'=>[['key'=>'gebruik','value'=>'Synthetic fixture usage']]
        ],'product')];
    }
    foreach([88011=>['LIFECYCLE-A','Small'],88012=>['LIFECYCLE-B','Large']] as $sourceId=>[$sku,$size]){
        $source[$sourceId]=['kind'=>'variation','payload'=>fv_cat_normalize([
            'id'=>$sourceId,'status'=>'publish','parent_id'=>88001,'sku'=>$sku,
            'attributes'=>[['name'=>'Size','option'=>$size]],'manage_stock'=>true,'stock_quantity'=>21,
            'image'=>['id'=>88022,'src'=>'https://finalvit.com/wp-content/uploads/lifecycle-variant-fixture.webp','alt'=>'Variant fixture']
        ],'variation',88001)];
    }
    $import=static function(array $rows)use($db):void{
        $db->exec('DELETE FROM fv_catalog_stage');
        foreach($rows as $sourceId=>$row)fv_cat_query($db,'INSERT INTO fv_catalog_stage(source_id,kind,payload) VALUES(?,?,?)',[$sourceId,$row['kind'],fv_cat_json($row['payload'])]);
        fv_cat_commit($db);
    };
    $import($source);
    foreach([$id,$target,$wrongLanguage] as $productId)fv_cat_save_plan($db,$actor,$productId,['finalvit','amazon-de'],$registry);
    fv_cat_save_plan($db,$actor,$wrongChannel,['finalvit'],$registry);
    $life=static function(string $productId)use($db):array{
        $master=fv_cat_query($db,'SELECT * FROM fv_catalog_master WHERE id=?',[$productId])->fetch(PDO::FETCH_ASSOC);
        verify(is_array($master),'Lifecycle fixture master exists');
        return fv_cat_lifecycle_data($db,$master);
    };
    $change=static fn(string $productId,string $action,array $fields=[])=>fv_cat_lifecycle_change($db,$actor,
        ['id'=>$productId,'action'=>$action,'revision'=>$life($productId)['revision'],'confirmed'=>true]+$fields);
    $history=static fn()=> $db->query('SELECT * FROM fv_catalog_lifecycle_history ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    $reject=static function(callable $fn,string $message,string $label,string $class=RuntimeException::class)use($db,$history):void{
        $before=$db->query('SELECT * FROM fv_catalog_lifecycle ORDER BY product_id')->fetchAll(PDO::FETCH_ASSOC);$events=$history();$caught=null;
        try{$fn();}catch(Throwable $e){$caught=$e;}
        verify($caught instanceof $class&&$caught->getMessage()===$message,$label.' (expected '.$message.', got '.($caught?$caught->getMessage():'success').')');
        verify(!$db->inTransaction(),$label.' closes transaction');
        verify($before===$db->query('SELECT * FROM fv_catalog_lifecycle ORDER BY product_id')->fetchAll(PDO::FETCH_ASSOC)&&$events===$history(),$label.' leaves lifecycle and history untouched');
    };
    $initial=$life($id);
    verify($initial['state']==='active'&&$initial['inactive_mode']===null&&$initial['redirect_product_id']===null&&preg_match('/^[a-f0-9]{64}$/D',$initial['revision'])===1,'Source product defaults to active with a revision');
    $detail=fv_cat_detail($db,$id);
    verify(array_column($detail['units'],'id')===[$a,$b]&&count($detail['records'])===3,'One variable product contains its whole source and both variants');
    verify($detail['product']['lifecycle_revision']===$initial['revision']&&$detail['product']['lifecycle']===$initial,'Detail exposes lifecycle and revision alias');
    verify(array_column(fv_cat_list($db),null,'id')[$target]['stock']===null,'Unknown stock is not created by lifecycle defaults');

    foreach([$a=>0,$b=>27] as $unit=>$quantity){
        $current=fv_inv_read($db)[$unit];
        fv_inv_save($db,$actor,['unit'=>$unit,'quantity'=>$quantity,'revision'=>$current['provenance']['revision'],
            'rules'=>['central'=>['ceiling'=>null,'threshold'=>3]],'rule_revision'=>$current['rule_revision']],$groups);
    }
    $oldDate=gmdate('Y-m-d H:i:s',time()-7200);
    foreach([$a,$b] as $unit){
        fv_cat_query($db,'UPDATE fv_catalog_stock SET updated_at=? WHERE unit_id=?',[$oldDate,$unit]);
        fv_cat_query($db,'UPDATE fv_inv_source SET as_of=? WHERE unit_id=?',[$oldDate,$unit]);
    }
    $when=gmdate('Y-m-d\TH:i:s\Z',time()-3600);
    $registered=fv_exact_register($db,$actor,['revision'=>fv_exact_view($db)['revision'],'as_of'=>$when,'rows'=>[
        ['code'=>'LIFECYCLE-A','description'=>'Lifecycle small fixture','unit_label'=>'stuk'],
        ['code'=>'LIFECYCLE-B','description'=>'Lifecycle large fixture','unit_label'=>'stuk'],
        ['code'=>'LIFECYCLE-NEW','description'=>'Unassigned lifecycle fixture','unit_label'=>'stuk']
    ]]);
    fv_exact_save($db,$actor,['revision'=>$registered['revision'],'confirmed'=>true,'changes'=>[
        ['code'=>'LIFECYCLE-A','decision'=>'link','unit'=>$a],['code'=>'LIFECYCLE-B','decision'=>'link','unit'=>$b]
    ]]);
    $free=['kind'=>'free','as_of'=>$when,'rows'=>[
        ['code'=>'LIFECYCLE-A','description'=>'Lifecycle small fixture','quantity'=>'0'],
        ['code'=>'LIFECYCLE-B','description'=>'Lifecycle large fixture','quantity'=>'19']
    ]];
    fv_inv_import_apply($db,$actor,$free+['confirmed'=>true,'fingerprint'=>fv_inv_import_preview($db,$free)['fingerprint']]);
    $ctx=fv_cat_text_context(fv_cat_detail($db,$id),'en','',$registry);
    $fields=array_replace(fv_cat_text_blank(),['title'=>'Preserved lifecycle title','description'=>'Preserved local draft','seo_description'=>'Preserved SEO']);
    $textInput=['fields'=>$fields,'state'=>'draft','revision'=>$ctx['revision'],'basis_hash'=>$ctx['basis_hash']];
    fv_cat_text_save($db,$actor,$id,'en','',$textInput,$registry);
    $upload=fv_media_upload($db,$actor,['id'=>$id,'filename'=>'lifecycle-fixture.webp','data'=>'UklGRjIAAABXRUJQVlA4ICYAAABwAQCdASoQABAAAIAOJYwCdAF1AAD+/uWlCMNGv8b/Vr5MhwAAAA==']);
    $media=fv_media_view($db,fv_cat_detail($db,$id),$registry,'','','en');
    fv_media_save($db,$actor,['id'=>$id,'unit'=>'','channel'=>'','locale'=>'en','action'=>'images_save','revision'=>$media['revision'],
        'rule'=>['main'=>$upload['id'],'gallery'=>[],'google'=>'website']],$registry);
    $preserved=static function()use($db,$id,$a,$b):array{
        $out=[];
        foreach(['fv_catalog_plans','fv_catalog_texts','fv_catalog_text_versions','fv_media_profiles','fv_media_versions','fv_media_assets'] as $table)
            $out[$table]=fv_cat_query($db,'SELECT * FROM '.$table.' WHERE product_id=? ORDER BY 1',[$id])->fetchAll(PDO::FETCH_ASSOC);
        foreach(['fv_catalog_stock','fv_inv_source','fv_inv_rules','fv_inv_free','fv_inv_history','fv_inv_exact_map'] as $table)
            $out[$table]=fv_cat_query($db,'SELECT * FROM '.$table.' WHERE unit_id IN (?,?) ORDER BY 1,2',[$a,$b])->fetchAll(PDO::FETCH_ASSOC);
        $out['exact_articles']=fv_cat_query($db,'SELECT * FROM fv_inv_exact_articles WHERE code IN (?,?) ORDER BY code',['LIFECYCLE-A','LIFECYCLE-B'])->fetchAll(PDO::FETCH_ASSOC);
        return $out;
    };
    $baseline=$preserved();$sourceBefore=fv_cat_query($db,'SELECT source_id,product_id,unit_id,kind,payload FROM fv_catalog_records WHERE product_id=? ORDER BY source_id',[$id])->fetchAll(PDO::FETCH_ASSOC);
    $unitBefore=fv_cat_query($db,'SELECT * FROM fv_catalog_units WHERE product_id=? ORDER BY id',[$id])->fetchAll(PDO::FETCH_ASSOC);
    $baseInput=['id'=>$id,'action'=>'trash','revision'=>$life($id)['revision'],'confirmed'=>true];
    foreach(['member','change-required'] as $role){
        $user=$role==='member'?array_replace($actor,['role'=>'member']):array_replace($actor,['must_change'=>1]);
        $reject(static fn()=>fv_cat_lifecycle_change($db,$user,$baseInput),'catalog_admin','Unprivileged lifecycle mutation');
    }
    foreach([['confirmed'=>false],['confirmed'=>'true'],['revision'=>'stale'],['action'=>'delete']] as $bad)
        $reject(static fn()=>fv_cat_lifecycle_change($db,$actor,array_replace($baseInput,$bad)),'catalog_lifecycle','Invalid lifecycle request',InvalidArgumentException::class);
    foreach([
        ['state'=>'unknown'],['state'=>'inactive'],['state'=>'inactive','inactive_mode'=>'redirect'],
        ['state'=>'inactive','inactive_mode'=>'temporary','redirect_product_id'=>$target],
        ['state'=>'active','inactive_mode'=>'temporary']
    ] as $bad)$reject(static fn()=> $change($id,'availability',$bad),'catalog_lifecycle','Invalid availability configuration',InvalidArgumentException::class);
    foreach([$id,'missing-lifecycle-target'] as $badTarget)
        $reject(static fn()=> $change($id,'availability',['state'=>'inactive','inactive_mode'=>'redirect','redirect_product_id'=>$badTarget]),'catalog_redirect_invalid','Reject self or missing redirect');
    foreach([$wrongLanguage,$wrongChannel] as $badTarget)
        $reject(static fn()=> $change($id,'availability',['state'=>'inactive','inactive_mode'=>'redirect','redirect_product_id'=>$badTarget]),'catalog_redirect_scope','Redirect requires matching languages and channels');

    $temporary=$change($id,'availability',['state'=>'inactive','inactive_mode'=>'temporary']);
    verify($temporary['state']==='inactive'&&$temporary['inactive_mode']==='temporary'&&$temporary['redirect_product_id']===null,'Temporary unavailability is explicit');
    verify(isset(array_column(fv_cat_list($db),null,'id')[$id])&&count(fv_cat_detail($db,$id)['units'])===2,'Inactive product stays visible and editable');
    verify(isset(fv_exact_targets($db)[$a])&&fv_inv_read($db)[$a]['quantity']===0&&fv_inv_free_read($db)[$b]['quantity']===19,'Inactive retains mapping eligibility and real stock including zero');
    verify($preserved()===$baseline,'Availability never alters quantities, provenance, history, mappings, text or media');
    $import($source);
    verify($life($id)['state']==='inactive'&&$life($id)['inactive_mode']==='temporary','Source reimport preserves temporary status');
    $change($target,'availability',['state'=>'inactive','inactive_mode'=>'temporary']);
    $reject(static fn()=> $change($id,'availability',['state'=>'inactive','inactive_mode'=>'redirect','redirect_product_id'=>$target]),'catalog_redirect_invalid','Inactive product cannot be redirect target');
    $change($target,'availability',['state'=>'active']);
    $redirect=$change($id,'availability',['state'=>'inactive','inactive_mode'=>'redirect','redirect_product_id'=>$target]);
    verify($redirect['redirect_product_id']===$target&&$redirect['inactive_mode']==='redirect','Redirect choice persisted');
    $eventsPrefix=$history();
    $reject(static fn()=> $change($target,'availability',['state'=>'inactive','inactive_mode'=>'temporary']),'catalog_redirect_in_use','Referenced target cannot be made inactive');
    $reject(static fn()=> $change($target,'trash'),'catalog_redirect_in_use','Referenced target cannot be trashed');
    $reject(static fn()=>fv_cat_save_plan($db,$actor,$target,['finalvit'],$registry),'catalog_redirect_scope','Target channel removal cannot invalidate a redirect');
    $reject(static fn()=>fv_cat_save_plan($db,$actor,$id,['finalvit','amazon-de','levertraan'],$registry),'catalog_redirect_scope','Source channel expansion cannot invalidate a redirect');
    verify(fv_cat_plans($db,$target)===['amazon-de','finalvit']&&fv_cat_plans($db,$id)===['amazon-de','finalvit'],'Rejected channel edits roll back');
    $import($source);
    verify($life($id)['inactive_mode']==='redirect'&&$life($id)['redirect_product_id']===$target,'Source reimport preserves redirect configuration');
    $targetMissing=$source;unset($targetMissing[88002]);$import($targetMissing);
    $needsReview=$life($id);
    verify($needsReview['state']==='inactive'&&$needsReview['inactive_mode']==='redirect'&&$needsReview['redirect_product_id']===$target
        &&$needsReview['redirect_status']==='review'&&$needsReview['redirect_issue']==='catalog_redirect_invalid','Source disappearance marks the saved redirect for review without silently changing it');
    verify($preserved()===$baseline,'Missing redirect source does not change stock or local product data');
    $import($source);
    verify($life($id)['redirect_status']==='valid'&&$life($id)['redirect_issue']===null,'Reappearing compatible target makes the preserved redirect valid again');

    $future=gmdate('Y-m-d\TH:i:s\Z',time()-1800);
    $physical=['kind'=>'physical','as_of'=>$future,'rows'=>[['code'=>'LIFECYCLE-A','quantity'=>'12'],['code'=>'LIFECYCLE-B','quantity'=>'30']]];
    $freeNext=array_replace($free,['as_of'=>$future,'rows'=>[
        ['code'=>'LIFECYCLE-A','description'=>'Lifecycle small fixture','quantity'=>'12'],
        ['code'=>'LIFECYCLE-B','description'=>'Lifecycle large fixture','quantity'=>'30']
    ]]);
    $oldPhysical=fv_inv_import_preview($db,$physical);$oldFree=fv_inv_import_preview($db,$freeNext);$oldGuide=fv_guided_preview($db,$freeNext);
    verify($oldPhysical['ready']===2&&$oldFree['ready']===2,'Both stock types have an eligible preview before trash');
    $beforeTrash=$life($id);$trashed=$change($id,'trash');
    verify($trashed['state']==='trashed'&&$trashed['restore_state']==='inactive'&&$trashed['inactive_mode']==='redirect'&&$trashed['redirect_product_id']===$target,'Trash preserves complete previous availability configuration');
    verify(!isset(array_column(fv_cat_list($db),null,'id')[$id]),'Trashed product absent from normal list');
    $trash=array_column(fv_cat_trash_list($db),null,'id');
    verify(isset($trash[$id])&&$trash[$id]['source_active']===true&&$trash[$id]['lifecycle_revision']===$trashed['revision'],'Trash exposes restore revision and source presence');
    $reject(static fn()=>fv_cat_detail($db,$id),'catalog_product_trashed','No editable detail for trash');
    $reject(static fn()=>fv_inv_view($db,$groups,$id),'catalog_product_trashed','No inventory detail for trash');
    $reject(static fn()=>fv_cat_text_save($db,$actor,$id,'en','',$textInput,$registry),'catalog_product_trashed','No text edits for trash');
    $reject(static fn()=>fv_media_upload($db,$actor,['id'=>$id,'filename'=>'lifecycle-fixture.webp','data'=>'UklGRjIAAABXRUJQVlA4ICYAAABwAQCdASoQABAAAIAOJYwCdAF1AAD+/uWlCMNGv8b/Vr5MhwAAAA==']),'catalog_product_trashed','No media upload for trash');
    verify(!isset(fv_inv_read($db)[$a])&&!isset(fv_inv_free_read($db)[$a])&&!isset(fv_exact_targets($db)[$a]),'Trashed variants excluded from active stock and mapping targets');
    verify(!isset(array_column(fv_exact_view($db)['rows'],null,'code')['LIFECYCLE-A'])&&fv_exact_records($db)['LIFECYCLE-A']['unit']===$a,'Hidden mapping remains reserved in storage');
    foreach([
        ['code'=>'LIFECYCLE-A','decision'=>'clear'],
        ['code'=>'LIFECYCLE-A','decision'=>'link','unit'=>$target.':unit'],
        ['code'=>'LIFECYCLE-NEW','decision'=>'link','unit'=>$a]
    ] as $edit)$reject(static fn()=>fv_exact_save($db,$actor,['confirmed'=>true,'revision'=>fv_exact_view($db)['revision'],'changes'=>[$edit]]),'catalog_product_trashed','Trash mapping cannot be cleared or reassigned');
    fv_exact_register($db,$actor,['revision'=>fv_exact_view($db)['revision'],'as_of'=>$future,'rows'=>[['code'=>'LIFECYCLE-A','description'=>'Changed while in trash','unit_label'=>'stuk']]]);
    verify($preserved()===$baseline,'Registration ignores reserved trash code without modifying existing data');
    foreach([[$physical,$oldPhysical],[$freeNext,$oldFree]] as [$input,$preview]){
        verify(array_column(fv_inv_import_preview($db,$input)['rows'],'status')===['product_trashed','product_trashed'],'Trashed rows explicitly blocked in stock preview');
        $reject(static fn()=>fv_inv_import_apply($db,$actor,$input+['confirmed'=>true,'fingerprint'=>$preview['fingerprint']]),'inventory_conflict','Old import preview rejected after trash');
    }
    $guide=fv_guided_preview($db,$freeNext);
    verify(!in_array($a,array_column($guide['guide']['targets'],'id'),true)&&!in_array($a,array_column($guide['guide']['rows'],'unit'),true),'Guided import excludes trashed variants');
    $reject(static fn()=>fv_guided_confirm($db,$actor,$freeNext+['code'=>'LIFECYCLE-A','unit'=>$a,'confirmed'=>true,'review_revision'=>$oldGuide['guide']['revision']]),'catalog_product_trashed','Old guided confirmation rejected');
    verify($preserved()===$baseline,'Blocked writes preserve all business data and history');
    verify($sourceBefore===fv_cat_query($db,'SELECT source_id,product_id,unit_id,kind,payload FROM fv_catalog_records WHERE product_id=? ORDER BY source_id',[$id])->fetchAll(PDO::FETCH_ASSOC)
        &&$unitBefore===fv_cat_query($db,'SELECT * FROM fv_catalog_units WHERE product_id=? ORDER BY id',[$id])->fetchAll(PDO::FETCH_ASSOC),'Trash keeps the whole product source and all variant identities');

    $change($target,'availability',['state'=>'inactive','inactive_mode'=>'temporary']);
    $reject(static fn()=> $change($id,'restore'),'catalog_redirect_invalid','Restore refuses an unavailable redirect target');
    $change($target,'availability',['state'=>'active']);
    $restored=$change($id,'restore');
    verify($restored['state']==='inactive'&&$restored['inactive_mode']==='redirect'&&$restored['redirect_product_id']===$target&&$restored['restore_state']===null,'Restore recovers previous inactive redirect choice');
    verify(array_column(fv_cat_detail($db,$id)['units'],'id')===[$a,$b]&&fv_exact_records($db)['LIFECYCLE-A']['unit']===$a,'Restore revives identical product, variants and mapping');
    verify($preserved()===$baseline&&fv_inv_free_read($db)[$a]['quantity']===0,'Restore revives previous values without writing stock');
    foreach([[$physical,$oldPhysical],[$freeNext,$oldFree]] as [$input,$preview])
        $reject(static fn()=>fv_inv_import_apply($db,$actor,$input+['confirmed'=>true,'fingerprint'=>$preview['fingerprint']]),'inventory_conflict','Trash-restore ABA invalidates earlier stock preview');
    $reject(static fn()=>fv_guided_confirm($db,$actor,$freeNext+['code'=>'LIFECYCLE-A','unit'=>$a,'confirmed'=>true,'review_revision'=>$oldGuide['guide']['revision']]),'inventory_conflict','Trash-restore ABA rejects old guided confirmation');
    $reject(static fn()=>fv_cat_lifecycle_change($db,$actor,['id'=>$id,'action'=>'trash','revision'=>$beforeTrash['revision'],'confirmed'=>true]),'catalog_lifecycle_conflict','Trash-restore ABA rejects old lifecycle revision');
    verify(fv_inv_import_preview($db,$physical)['ready']===2&&fv_inv_import_preview($db,$freeNext)['ready']===2,'Fresh previews work after restore');
    $aba=$life($wrongChannel)['revision'];
    $change($wrongChannel,'availability',['state'=>'inactive','inactive_mode'=>'temporary']);$change($wrongChannel,'availability',['state'=>'active']);
    $reject(static fn()=>fv_cat_lifecycle_change($db,$actor,['id'=>$wrongChannel,'action'=>'trash','revision'=>$aba,'confirmed'=>true]),'catalog_lifecycle_conflict','Active-inactive-active ABA rejects stale dialog');

    $change($id,'trash');$missing=$source;unset($missing[88001],$missing[88011],$missing[88012]);$import($missing);
    verify($life($id)['state']==='trashed'&&array_column(fv_cat_trash_list($db),null,'id')[$id]['source_active']===false,'Missing source stays in trash with restore disabled');
    $reject(static fn()=> $change($id,'restore'),'catalog_source_missing','Cannot restore a source-missing product');
    $import($source);
    verify($life($id)['state']==='trashed','Source reappearance does not automatically restore trash');
    $change($id,'restore');
    verify(array_column(fv_cat_detail($db,$id)['units'],'id')===[$a,$b]&&$life($id)['inactive_mode']==='redirect'&&$preserved()===$baseline,'Reimport and explicit restore preserve identity, inactive choice and every local value');
    verify($life($target)['state']==='active'&&array_column(fv_cat_list($db),null,'id')[$target]['stock']===null,'Lifecycle does not invent a stock value for another product');
    $events=$history();verify(array_slice($events,0,count($eventsPrefix))===$eventsPrefix,'Lifecycle history is append-only across restore and reimports');
    foreach($events as $event){
        $before=fv_cat_decode($event['before_data']);$after=fv_cat_decode($event['after_data']);
        verify((int)$event['actor']===(int)$actor['id']&&in_array($event['action'],['availability','trash','restore'],true)
            &&preg_match('/^[a-f0-9]{64}$/D',$after['revision'])===1&&$before['revision']!==$after['revision'],'History records actor, action and distinct before/after revision');
    }
    echo "Catalogue lifecycle: availability, redirect scope, guarded trash/restore, source reimport, preserved variants/data, reserved mapping and stale preview/ABA tests OK\n";
}
