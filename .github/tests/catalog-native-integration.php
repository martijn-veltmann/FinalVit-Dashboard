<?php
declare(strict_types=1);
// Isolated MariaDB-only native concept acceptance slice. Never uses production data.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);
require_once __DIR__.'/../../portal-catalog-native.php';

function test_catalog_native_drafts(PDO $db,array $actor):void{
    fv_cat_schema($db);
    verify(fv_cat_native_schema_ready($db),'New draft schema isolates requests by original creator');
    // Shadow the real fixture table for this connection only. Never migrate its rows.
    $db->exec('CREATE TEMPORARY TABLE fv_catalog_native_drafts (updated_by BIGINT UNSIGNED NOT NULL,request_id CHAR(32) NOT NULL,UNIQUE KEY native_request_actor (updated_by,request_id))');
    try{
        verify(!fv_cat_native_schema_ready($db),'Last-editor request index from the prototype cannot enable native writes');
    }finally{$db->exec('DROP TEMPORARY TABLE fv_catalog_native_drafts');}
    verify(fv_cat_native_schema_ready($db),'Original schema remains intact');
    $reject=static function(string $code,callable $fn)use($db):void{
        try{$fn();throw new LogicException('Expected refusal: '.$code);}
        catch(InvalidArgumentException|RuntimeException $e){
            verify($e->getMessage()===$code&&!$db->inTransaction(),'Expected '.$code.' and a closed transaction, got '.$e->getMessage());
        }
    };
    $previousFlag=getenv('HOLOMED_NATIVE_DRAFTS');
    putenv('HOLOMED_NATIVE_DRAFTS');
    verify(!fv_cat_native_enabled(),'Native writing defaults closed');
    putenv('HOLOMED_NATIVE_DRAFTS=1');
    verify(fv_cat_native_enabled(),'Explicit rollout flag can enable native writing');
    if($previousFlag===false)putenv('HOLOMED_NATIVE_DRAFTS');else putenv('HOLOMED_NATIVE_DRAFTS='.$previousFlag);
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
    try{
        putenv('HOLOMED_NATIVE_DRAFTS=0');
        verify(fv_cat_native_paused($db,$single['product_id']),'Both catalogue and media routes lock paused native drafts');
        verify(!fv_cat_native_paused($db,'woo-p-88001'),'Imported products keep their normal permissions');
        putenv('HOLOMED_NATIVE_DRAFTS=1');
        verify(!fv_cat_native_paused($db,$single['product_id']),'Complete ownership and enabled draft schema permit editorial operations');
        $db->beginTransaction();
        fv_cat_query($db,"DELETE FROM fv_catalog_identity_owners WHERE entity_type='master' AND entity_id=?",[$single['product_id']]);
        verify(fv_cat_native_paused($db,$single['product_id']),'An interrupted backfill never reopens writes');
    }finally{
        if($db->inTransaction())$db->rollBack();
        if($previousFlag===false)putenv('HOLOMED_NATIVE_DRAFTS');else putenv('HOLOMED_NATIVE_DRAFTS='.$previousFlag);
    }
    $unfilled=fv_cat_native_draft_read($db,$single['product_id'])['spec'];
    verify(!isset($unfilled['provenance']['brand'])&&!isset($unfilled['provenance']['net_content'])&&($unfilled['net_content']??null)===null,'No invented content or cleared state at creation');

    $gel=['name'=>'Fixture gel, not published','form'=>'variants','product_type'=>'liquid','brand'=>'  Fixture Brand  ','net_content'=>['value'=>'188','unit'=>'ml'],
        'request_id'=>str_repeat('b',32),'axes'=>[['key'=>'taste','label'=>'Taste','options'=>[['key'=>'neutral','label'=>'Neutral'],['key'=>'cinnamon','label'=>'Cinnamon'],['key'=>'chocolate','label'=>'Chocolate']]]],
        'variations'=>[['taste'=>'neutral'],['taste'=>'cinnamon'],['taste'=>'chocolate']]];
    $variable=fv_cat_native_draft_create($db,$actor,$gel);
    verify(count($variable['unit_ids'])===3,'Only three declared variants, no accidental combinations');
    $found=fv_cat_candidates($db,'Fixture gel');
    verify($found['total']>=1&&in_array($variable['product_id'],array_column($found['rows'],'id'),true),'Existing native candidate found by name');
    try{fv_cat_candidates($db,'x');throw new LogicException('Too-short product lookup accepted');}
    catch(InvalidArgumentException $e){verify($e->getMessage()==='catalog_lookup','Short lookup rejected');}
    $unicode=str_repeat('ë',480);
    $long=array_replace($gel,['name'=>$unicode,'brand'=>str_repeat('ü',160)]);
    $long['axes'][0]['options'][0]['label']=str_repeat('ä',160);
    verify(fv_cat_native_spec($long)['name']===$unicode,'Unicode names, brands and labels are limited in characters');
    $reject('native_name',static fn()=>fv_cat_native_spec(array_replace($long,['name'=>$unicode.'a'])));
    $reject('native_brand',static fn()=>fv_cat_native_spec(array_replace($long,['brand'=>str_repeat('ü',161)])));
    $bad=$long;$bad['axes'][0]['options'][0]['label'].='a';
    $reject('native_option',static fn()=>fv_cat_native_spec($bad));
    $reject('native_product_type',static fn()=>fv_cat_native_spec(array_replace($gel,['product_type'=>'undefined-type'])));
    $reject('catalog_lookup',static fn()=>fv_cat_candidates($db,$unicode.'a',true));
    $bad=$gel;$bad['axes'][0]['options'][1]['label']='  NEUTRAL  ';
    $reject('native_duplicate_option',static fn()=>fv_cat_native_spec($bad));
    foreach([['0','ml'],['0.000','g'],['-1','g'],['1.5','piece'],['1','box'],['1,5','l'],['1.0000001','mg'],['1000000000','kg'],[188,'ml']] as [$value,$unit]){
        $reject('native_net_content',static fn()=>fv_cat_native_spec(array_replace($gel,['net_content'=>['value'=>$value,'unit'=>$unit]])));
    }

    test_native_contents($db,$actor,$gel,$reject);
    $retry=fv_cat_native_draft_create($db,$actor,$gel);
    verify($retry['product_id']===$variable['product_id']&&$retry['unit_ids']===$variable['unit_ids'],'Retry returns identical master and unit IDs');
    $badRetry=$gel;$badRetry['name']='Changed under the same request ID';
    try{fv_cat_native_draft_create($db,$actor,$badRetry);throw new LogicException('Conflicting reuse accepted');}
    catch(InvalidArgumentException $e){verify($e->getMessage()==='native_idempotency_conflict','Conflicting retry blocked');}

    foreach($variable['unit_ids'] as $unitId){
        verify(fv_cat_import_owner($db,'unit',$unitId)==='native','Each native unit has explicit ownership');
        verify((int)fv_cat_query($db,'SELECT COUNT(*) FROM fv_catalog_stock WHERE unit_id=?',[$unitId])->fetchColumn()===0,'No manufactured physical stock');
    }

    $id=$variable['product_id'];$beforeRevision=$variable['revision'];
    $reviewer=array_replace($actor,['id'=>(int)$actor['id']+990001]);
    $otherRequest=['name'=>$unicode,'form'=>'single','request_id'=>$gel['request_id']];
    $other=fv_cat_native_draft_create($db,$reviewer,$otherRequest);
    verify($other['product_id']!==$id&&fv_cat_candidates($db,$unicode,true)['rows'][0]['id']===$other['product_id'],'Two creators can independently use the same token');
    verify(fv_cat_candidates($db,'ë',true)['rows'][0]['id']===$other['product_id'],'One-character name search allowed during creation');
    $renamed=fv_cat_native_draft_rename($db,$reviewer,$id,'Fixture gel revised',$beforeRevision);
    verify($renamed['revision']!==$beforeRevision,'Renaming changes draft revision');
    $read=fv_cat_native_draft_read($db,$variable['product_id']);
    verify($read['spec']['name']==='Fixture gel revised','Updated native name persisted');
    verify($read['spec']['brand']==='Fixture Brand'&&$read['product_type']==='liquid'&&$read['spec']['net_content']===$gel['net_content'],'Name-only edit preserves trimmed brand, type and content');
    verify(fv_cat_native_draft_create($db,$reviewer,$otherRequest)===$other,'Editing another draft never changes the request association of the editor');
    $afterRetry=fv_cat_native_draft_create($db,$actor,$gel);
    verify($afterRetry['product_id']===$variable['product_id']&&$afterRetry['revision']===$renamed['revision'],'Original request remains idempotent after accepted edit');
    try{fv_cat_native_draft_rename($db,$actor,$variable['product_id'],'Stale overwrite',$beforeRevision);throw new LogicException('Stale edit accepted');}
    catch(RuntimeException $e){verify($e->getMessage()==='catalog_native_conflict','Stale edit must be rejected');}
    verify(fv_cat_native_draft_read($db,$variable['product_id'])['spec']['name']==='Fixture gel revised','Conflict never overwrites accepted edit');
    verify((int)fv_cat_query($db,'SELECT COUNT(*) FROM fv_catalog_native_history WHERE product_id=?',[$variable['product_id']])->fetchColumn()===1,'Accepted draft change has one history record');
    $stored=fv_cat_query($db,'SELECT spec,revision FROM fv_catalog_native_drafts WHERE product_id=?',[$variable['product_id']])->fetch(PDO::FETCH_ASSOC);
    verify(is_array($stored)&&hash_equals($stored['revision'],$renamed['revision']),'Draft revision retained');
    verify(count(fv_cat_decode($stored['spec'])['selectors'])===3,'Typed variant selectors retained');

    $bindings=static fn()=>fv_cat_query($db,'SELECT * FROM fv_catalog_native_unit_selectors WHERE product_id=? ORDER BY ordinal',[$id])->fetchAll(PDO::FETCH_ASSOC);
    $originalBindings=$bindings();
    $history=static fn()=>fv_cat_query($db,'SELECT * FROM fv_catalog_native_history WHERE product_id=? ORDER BY id',[$id])->fetchAll(PDO::FETCH_ASSOC);
    $basics=['brand'=>'Changed brand','product_type'=>'gel','net_content'=>['value'=>'0.188','unit'=>'l']];
    $name=$read['spec']['name'];
    $edit=fv_cat_native_draft_update($db,$actor,$id,$name,$renamed['revision'],$basics);
    $current=fv_cat_native_draft_read($db,$id);
    $summary=fv_cat_detail($db,$id)['product'];
    verify($current['revision']===$edit['revision']&&$edit['revision']!==$renamed['revision']&&$current['product_type']==='gel','Changed basic fields increment the revision');
    verify($summary['brand']===$basics['brand']&&$summary['product_type']==='gel'&&$summary['name']===$name,'Summary and internal name reflect committed state');
    foreach($basics as $key=>$value){
        verify($current['spec'][$key]===$value&&$current['spec']['provenance'][$key]===['source'=>'manual','reviewed'=>false,'state'=>'provided'],'Unreviewed explicit value for '.$key);
    }
    $reject('catalog_native_conflict',static fn()=>fv_cat_native_draft_update($db,$reviewer,$id,'Stale name',$renamed['revision'],$basics));
    $reject('native_incomplete_update',static fn()=>fv_cat_native_draft_update($db,$actor,$id,'Incomplete edit',$edit['revision'],['brand'=>null]));
    $reject('native_unhandled_field',static fn()=>fv_cat_native_draft_update($db,$actor,$id,$name,$edit['revision'],$basics+['provenance'=>['reviewed'=>true]]));
    $reject('native_net_content',static fn()=>fv_cat_native_draft_update($db,$actor,$id,$name,$edit['revision'],array_replace($basics,['net_content'=>['value'=>'2']])));
    $noop=fv_cat_native_draft_update($db,$actor,$id,$name,$edit['revision'],$basics);
    verify($noop['revision']===$edit['revision']&&fv_cat_native_draft_read($db,$id)===$current&&count($history())===2,'Rejected and unchanged edits never overwrite accepted fields or add history');
    $empty=array_fill_keys(array_keys($basics),null);
    $cleared=fv_cat_native_draft_update($db,$reviewer,$id,$name,$edit['revision'],$empty);
    $after=fv_cat_native_draft_read($db,$id);
    $summary=fv_cat_detail($db,$id)['product'];
    verify($summary['brand']===''&&$summary['product_type']===null&&$after['product_type']===null,'Cleared values leave no stale brand or product type in summaries');
    foreach($empty as $key=>$value){
        verify(array_key_exists($key,$after['spec'])&&$after['spec'][$key]===null&&$after['spec']['provenance'][$key]===['source'=>'manual','reviewed'=>false,'state'=>'cleared'],'Explicit removal remains distinct from unknown for '.$key);
    }
    $events=$history();
    verify(count($events)===3&&$events[2]['old_revision']===$edit['revision']&&$events[2]['new_revision']===$cleared['revision']&&
        fv_cat_decode($events[2]['before_spec'])===$current['spec']&&fv_cat_decode($events[2]['after_spec'])===$after['spec'],'Clearing fields retains both versions in history');
    verify($after['spec']['name']===$name&&$after['spec']['selectors']===$gel['variations']&&$bindings()===$originalBindings,'Basic edits preserve the name and all variant identities');
    $revision=fv_cat_detail($db,$id)['product']['lifecycle_revision'];
    $trash=fv_cat_lifecycle_change($db,$actor,['id'=>$id,'action'=>'trash','revision'=>$revision,'confirmed'=>true]);
    $reject('catalog_product_trashed',static fn()=>fv_cat_native_draft_rename($db,$actor,$id,$name,$cleared['revision']));
    $reject('catalog_product_trashed',static fn()=>fv_cat_native_draft_update($db,$actor,$id,'Hidden edit',$cleared['revision'],$basics));
    $reject('catalog_product_trashed',static fn()=>fv_cat_native_draft_create($db,$actor,$gel));
    verify(fv_cat_candidates($db,$name,true)['rows'][0]['status']==='trashed'&&$history()===$events,'Even an unchanged retry cannot edit or restore a trashed draft');
    fv_cat_lifecycle_change($db,$reviewer,['id'=>$id,'action'=>'restore','revision'=>$trash['revision'],'confirmed'=>true]);
    $restored=fv_cat_native_draft_create($db,$actor,$gel);
    verify($restored['product_id']===$id&&$restored['unit_ids']===$variable['unit_ids']&&$restored['revision']===$cleared['revision']&&
        fv_cat_native_draft_read($db,$id)===$after&&$bindings()===$originalBindings&&$history()===$events,'Explicit restore preserves the latest draft, original token, unit bindings and history');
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

function test_native_contents(PDO $db,array $actor,array $gel,callable $reject):void{
    $legacy=fv_cat_native_spec($gel);
    verify(!array_key_exists('variant_contents',$legacy)&&fv_cat_native_spec($gel+['variant_contents'=>[]])===$legacy,
        'Inherited-only input preserves the original serialized request');
    $input=['request_id'=>str_repeat('9',32),'name'=>'Synthetic sizes','form'=>'variants','net_content'=>['value'=>'20','unit'=>'ml'],
        'axes'=>[
            ['key'=>'size','label'=>'Pack','options'=>[['key'=>'small','label'=>'Small'],['key'=>'large','label'=>'Large']]],
            ['key'=>'edition','label'=>'Edition','options'=>[['key'=>'a','label'=>'A'],['key'=>'b','label'=>'B']]]
        ],
        'variations'=>[['size'=>'small','edition'=>'a'],['size'=>'large','edition'=>'a'],['size'=>'small','edition'=>'b']]];
    $specific=['selector'=>$input['variations'][1],'mode'=>'provided','net_content'=>['value'=>'37.50','unit'=>'ml']];
    $unknown=['selector'=>$input['variations'][2],'mode'=>'unknown'];
    $input['variant_contents']=[$specific,$unknown];
    $created=fv_cat_native_draft_create($db,$actor,$input);
    $id=$created['product_id'];$ids=$created['unit_ids'];
    $repeat=$input;$repeat['variant_contents']=[$unknown,$specific];
    $repeat['variant_contents'][1]['selector']=array_reverse($specific['selector'],true);
    verify(fv_cat_native_draft_create($db,$actor,$repeat)===$created,'Selector and exception ordering do not create new articles');
    $changed=$input;$changed['variant_contents'][0]['net_content']['value']='38';
    $reject('native_idempotency_conflict',static fn()=>fv_cat_native_draft_create($db,$actor,$changed));
    $reject('native_variant_contents',static fn()=>fv_cat_native_spec(['form'=>'single','name'=>'Simple','variant_contents'=>[$specific]]));
    foreach([
        ['native_content_selector',[$specific,$specific]],
        ['native_content_selector',[['selector'=>['size'=>'large'],'mode'=>'unknown']]],
        ['native_content_selector',[['selector'=>['size'=>'large','edition'=>'b'],'mode'=>'unknown']]],
        ['native_content_mode',[$unknown+['net_content'=>null]]],
        ['native_content_mode',[['selector'=>$unknown['selector'],'mode'=>'provided']]],
        ['native_content_mode',[['selector'=>$unknown['selector'],'mode'=>'invalid']]],
        ['native_variant_contents',[$specific+['reviewed'=>true]]],
        ['native_net_content',[array_replace($specific,['net_content'=>['value'=>'0','unit'=>'ml']])]],
        ['native_net_content',[array_replace($specific,['net_content'=>['value'=>'1.5','unit'=>'piece']])]]
    ] as [$code,$rows])$reject($code,static fn()=>fv_cat_native_spec(array_replace($input,['variant_contents'=>$rows])));

    $check=static function(?array $inherited)use($db,$id,$ids,$specific):void{
        $detail=fv_cat_detail($db,$id);
        $units=array_column($detail['units'],null,'id');
        $detail['units']=[$units[$ids[2]],$units[$ids[0]],$units[$ids[1]]];
        $detail=fv_cat_native_detail($db,$id,$detail);
        $content=array_column($detail['units'],'content','id');
        verify($content[$ids[0]]===['mode'=>'inherited','net_content'=>$inherited]&&
            $content[$ids[1]]===['mode'=>'provided','net_content'=>$specific['net_content']]&&
            $content[$ids[2]]===['mode'=>'unknown','net_content'=>null],'Inheritance, exception and explicit unknown follow the right unit');
        verify($detail['native_draft']['spec']['provenance']['variant_contents']===['source'=>'manual','reviewed'=>false],'Variant claims remain unreviewed');
        verify(array_column($detail['units'],'stock')===[null,null,null]&&$detail['channels']===[],'Package size implies neither stock nor channel');
    };
    $check($input['net_content']);
    $basics=['brand'=>null,'product_type'=>null,'net_content'=>['value'=>'21','unit'=>'ml']];
    $update=fv_cat_native_draft_update($db,$actor,$id,$input['name'],$created['revision'],$basics);
    $check($basics['net_content']);
    $basics['net_content']=null;
    $clear=fv_cat_native_draft_update($db,$actor,$id,$input['name'],$update['revision'],$basics);
    $check(null);
    verify(fv_cat_native_draft_create($db,$actor,$input)['revision']===$clear['revision'],'Retry preserves newer shared changes');
    $history=fv_cat_query($db,'SELECT before_spec,after_spec FROM fv_catalog_native_history WHERE product_id=? ORDER BY id',[$id])->fetchAll(PDO::FETCH_ASSOC);
    verify(count($history)===2&&fv_cat_decode($history[0]['before_spec'])['variant_contents']===fv_cat_decode($history[1]['after_spec'])['variant_contents'],'History keeps both exceptions');
    $reject('native_content_binding',static function()use($db,$ids,$id){
        $db->beginTransaction();
        try{
            fv_cat_query($db,'UPDATE fv_catalog_native_unit_selectors SET selectors=? WHERE unit_id=?',['{"edition":"b","size":"small"}',$ids[0]]);
            fv_cat_native_detail($db,$id,fv_cat_detail($db,$id));
        }finally{$db->rollBack();}
    });
    $check(null);
    $correction=['unit_id'=>$ids[2],'mode'=>'provided','net_content'=>['value'=>'8','unit'=>'ml']];
    $inherit=['unit_id'=>$ids[1],'mode'=>'inherited'];
    $edit=static fn(array $changes,string $revision)=>fv_cat_native_draft_update($db,$actor,$id,$input['name'],$revision,$basics,$changes);
    fv_cat_query($db,"INSERT INTO fv_catalog_native_unit_selectors(unit_id,product_id,ordinal,selectors) VALUES('fixture-orphan',?,3,'{}')",[$id]);
    try{
        $reject('native_content_binding',static fn()=>fv_cat_native_detail($db,$id,fv_cat_detail($db,$id)));
        $reject('native_content_binding',static fn()=>$edit([$correction],$clear['revision']));
        verify(fv_cat_native_draft_read($db,$id)['revision']===$clear['revision']&&
            (int)fv_cat_query($db,'SELECT COUNT(*) FROM fv_catalog_native_history WHERE product_id=?',[$id])->fetchColumn()===2,
            'An orphan selector never changes the last accepted revision or history');
    }finally{
        fv_cat_query($db,"DELETE FROM fv_catalog_native_unit_selectors WHERE unit_id='fixture-orphan' AND product_id=?",[$id]);
    }
    foreach([[],[$correction,$correction],[$correction,['unit_id'=>'foreign-article','mode'=>'unknown']],[$inherit+['selector'=>[]]]] as $invalid)
        $reject('native_unit_changes',static fn()=>$edit($invalid,$clear['revision']));
    $reject('native_content_mode',static fn()=>$edit([$inherit+['net_content'=>null]],$clear['revision']));
    $reject('native_net_content',static fn()=>$edit([array_replace($correction,['net_content'=>['value'=>'0','unit'=>'ml']])],$clear['revision']));
    $check(null);
    $fixed=$edit([$correction],$clear['revision']);
    $reject('catalog_native_conflict',static fn()=>$edit([$inherit],$clear['revision']));
    verify($edit([$correction],$fixed['revision'])===$fixed,'Repeated correction does not change the revision');
    $current=static fn()=>array_column(fv_cat_native_detail($db,$id,fv_cat_detail($db,$id))['units'],'content','id');
    $values=$current();
    verify($values[$ids[2]]['net_content']===$correction['net_content']&&$values[$ids[1]]['net_content']===$specific['net_content'],'One corrected article preserves the other exception');
    $reset=$edit([$inherit,['unit_id'=>$ids[2],'mode'=>'inherited']],$fixed['revision']);
    foreach($current() as $c)verify($c===['mode'=>'inherited','net_content'=>null],'Explicit return to the product default');
    $restored=$edit([['unit_id'=>$ids[1],'mode'=>'provided','net_content'=>$specific['net_content']],['unit_id'=>$ids[2],'mode'=>'unknown']],$reset['revision']);
    $check(null);
    verify((int)fv_cat_query($db,'SELECT COUNT(*) FROM fv_catalog_native_history WHERE product_id=?',[$id])->fetchColumn()===5,'Only the three real article changes extend history');
    $retry=fv_cat_native_draft_create($db,$actor,$input);
    verify($retry['unit_ids']===$ids&&$retry['revision']===$restored['revision'],'Changing contents never reassigns or recreates units');
    // Even an explicit count of zero is a stock record. A stale browser cannot
    // relabel the pack, while a non-identity edit may still be saved.
    verify(!fv_cat_native_size_locked($db,$id),'An unlinked draft can change the default amount');
    fv_cat_query($db,'INSERT INTO fv_catalog_stock(unit_id,quantity,updated_at,updated_by) VALUES(?,0,?,?)',[$ids[0],fv_cat_now(),(int)$actor['id']]);
    $detail=fv_cat_native_detail($db,$id,fv_cat_detail($db,$id));
    verify($detail['native_draft']['size_locked']===true,'Stock record protects contents before editing');
    $bad=array_replace($basics,['net_content'=>['value'=>'19','unit'=>'ml']]);
    $reject('catalog_native_size_locked',static fn()=>fv_cat_native_draft_update($db,$actor,$id,'Conflicting edit',$restored['revision'],$bad));
    $reject('catalog_native_size_locked',static fn()=>$edit([$correction],$restored['revision']));
    $kept=fv_cat_native_draft_update($db,$actor,$id,'Edited title',$restored['revision'],$basics);
    verify($kept['revision']!==$restored['revision']&&fv_cat_native_draft_read($db,$id)['spec']['net_content']===null,'Name remains editable without changing the amount');
}
