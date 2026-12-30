<?php
declare(strict_types=1);
// AS-01/AS-02 experimental native concept kernel: never publishes or changes external sources.
require_once __DIR__.'/portal-catalog.php';
require_once __DIR__.'/portal-catalog-editor-data.php';

function fv_cat_native_enabled():bool{return getenv('HOLOMED_NATIVE_DRAFTS')==='1';}
// Draft-only definitions. A unit here measures the contents of ONE retail item,
// never an inventory conversion, shipping weight or a verified marketplace fact.
function fv_cat_native_basics(array $input):array{
    if(array_diff(array_keys($input),['product_type','brand','net_content']))throw new InvalidArgumentException('native_unhandled_field');
    $type=$input['product_type']??null;
    if($type!==null&&!in_array($type,['liquid','gel','powder','capsules','other'],true))throw new InvalidArgumentException('native_product_type');
    $brand=$input['brand']??null;
    if($brand!==null&&(!is_string($brand)||trim($brand)===''||!preg_match('/^.{1,160}$/uD',$brand)))throw new InvalidArgumentException('native_brand');
    $size=$input['net_content']??null;
    if($size!==null){
        if(!is_array($size)||array_diff(array_keys($size),['value','unit'])||!is_string($size['value']??null)||
           !in_array($size['unit']??null,['ml','l','mg','g','kg','piece'],true)||
           !preg_match('/^(?:0|[1-9][0-9]{0,8})(?:[.][0-9]{1,6})?$/D',$size['value'])||
           !preg_match('/[1-9]/',$size['value'])||($size['unit']==='piece'&&str_contains($size['value'],'.')))
            throw new InvalidArgumentException('native_net_content');
        $size=['value'=>$size['value'],'unit'=>$size['unit']];
    }
    return ['product_type'=>$type,'brand'=>$brand===null?null:trim($brand),'net_content'=>$size];
}

// Known states belong to the server. Missing optional fields stay unknown. A
// deliberate removal on edit is auditable and never implies an external deletion.
function fv_cat_native_apply_basics(array $spec,array $input):array{
    foreach(fv_cat_native_basics($input) as $key=>$value){
        if(($spec[$key]??null)===$value)continue;
        $spec[$key]=$value;
        $spec['provenance'][$key]=['source'=>'manual','reviewed'=>false,'state'=>$value===null?'cleared':'provided'];
    }
    return $spec;
}

function fv_cat_native_schema_ready(PDO $db):bool{
    // An earlier, never released #60 prototype identified requests by last editor.
    // Do not guess its creators or modify a populated schema on a web request.
    $index=$db->query("SHOW INDEX FROM fv_catalog_native_drafts WHERE Key_name='native_request_actor'")->fetchAll(PDO::FETCH_ASSOC);
    $columns=[];
    foreach($index as $part)if((int)$part['Non_unique']===0)$columns[(int)$part['Seq_in_index']]=$part['Column_name'];
    ksort($columns);
    return array_values($columns)===['created_by','request_id'];
}

// Apply the same pause to catalogue and media endpoints. A partially migrated
// draft remains protected while the import recovers its missing owner marker.
function fv_cat_native_paused(PDO $db,string $id):bool{
    $owner=fv_cat_import_owner($db,'master',$id);
    $draft=(bool)fv_cat_query($db,'SELECT 1 FROM fv_catalog_native_drafts WHERE product_id=?',[$id])->fetchColumn();
    if(!$draft&&$owner!=='native')return false;
    return !$draft||$owner!=='native'||!fv_cat_native_enabled()||!fv_cat_native_schema_ready($db);
}

// Exceptions address one explicitly created combination. The array position,
// translated label and the eventual (random) unit ID are never request keys.
function fv_cat_native_contents(array $spec,mixed $rows):array{
    if($spec['form']!=='variants'||!is_array($rows)||!array_is_list($rows)||count($rows)>count($spec['selectors']))
        throw new InvalidArgumentException('native_variant_contents');
    $valid=[];
    foreach($spec['selectors'] as $selector)$valid[fv_cat_json($selector)]=true;
    $items=[];
    foreach($rows as $item){
        if(!is_array($item)||!is_array($item['selector']??null)||array_diff(array_keys($item),['selector','mode','net_content']))
            throw new InvalidArgumentException('native_variant_contents');
        $selector=$item['selector'];ksort($selector,SORT_STRING);
        $key=fv_cat_json($selector);
        if(!isset($valid[$key])||isset($items[$key]))throw new InvalidArgumentException('native_content_selector');
        $mode=$item['mode']??null;
        if($mode==='unknown'&&!array_key_exists('net_content',$item)){
            $items[$key]=['selector'=>$selector,'mode'=>'unknown'];
        }elseif($mode==='provided'&&isset($item['net_content'])){
            $content=fv_cat_native_basics(['net_content'=>$item['net_content']])['net_content'];
            $items[$key]=['selector'=>$selector,'mode'=>'provided','net_content'=>$content];
        }else throw new InvalidArgumentException('native_content_mode');
    }
    ksort($items,SORT_STRING);
    return $items;
}

function fv_cat_native_spec(array $input):array{
    foreach(array_keys($input) as $key)if(!in_array($key,['name','form','product_type','brand','net_content','axes','variations','variant_contents','request_id'],true))throw new InvalidArgumentException('native_unhandled_field');
    $name=$input['name']??null;$form=$input['form']??null;
    if(!is_string($name)||trim($name)===''||preg_match('/^.{1,480}$/uD',$name)!==1)throw new InvalidArgumentException('native_name');
    if(!in_array($form,['single','variants'],true))throw new InvalidArgumentException('native_form');
    $axes=$input['axes']??[];$variations=$input['variations']??[];
    if(!is_array($axes)||!array_is_list($axes)||count($axes)>3||!is_array($variations)||!array_is_list($variations)||count($variations)>200)throw new InvalidArgumentException('native_variants');
    if($form==='single'&&($axes!==[]||$variations!==[]))throw new InvalidArgumentException('native_single_variants');
    if($form==='variants'&&($axes===[]||$variations===[]))throw new InvalidArgumentException('native_missing_variants');
    $axisMap=[];$normalizedAxes=[];
    foreach($axes as $axis){
        if(!is_array($axis)||array_diff(array_keys($axis),['key','label','options']))throw new InvalidArgumentException('native_axis_fields');
        if(!is_array($axis)||!is_string($axis['key']??null)||!preg_match('/^[a-z][a-z0-9_]{0,39}$/D',$axis['key'])||isset($axisMap[$axis['key']]))throw new InvalidArgumentException('native_axis');
        $label=$axis['label']??null;$options=$axis['options']??null;
        if(!is_string($label)||trim($label)===''||preg_match('/^.{1,160}$/uD',$label)!==1||!is_array($options)||!array_is_list($options)||count($options)<1||count($options)>100)throw new InvalidArgumentException('native_axis_options');
        $optMap=[];$normalizedOptions=[];$labels=[];
        foreach($options as $option){
            if(!is_array($option)||array_diff(array_keys($option),['key','label']))throw new InvalidArgumentException('native_option_fields');
            if(!is_array($option)||!is_string($option['key']??null)||!preg_match('/^[a-z][a-z0-9_-]{0,39}$/D',$option['key'])||isset($optMap[$option['key']])||!is_string($option['label']??null)||trim($option['label'])===''||preg_match('/^.{1,160}$/uD',$option['label'])!==1)throw new InvalidArgumentException('native_option');
            $value=trim($option['label']);
            $folded=function_exists('mb_strtolower')?mb_strtolower($value,'UTF-8'):strtolower($value);
            if(isset($labels[$folded]))throw new InvalidArgumentException('native_duplicate_option');
            $labels[$folded]=true;
            $optMap[$option['key']]=$value;$normalizedOptions[]=['key'=>$option['key'],'label'=>trim($option['label'])];
        }
        $axisMap[$axis['key']]=['label'=>trim($label),'options'=>$optMap];
        $normalizedAxes[]=['key'=>$axis['key'],'label'=>trim($label),'options'=>$normalizedOptions];
    }
    $selectors=[];$seen=[];
    foreach($variations as $v){
        if(!is_array($v)||array_diff(array_keys($v),array_keys($axisMap)))throw new InvalidArgumentException('native_selector_fields');
        if(!is_array($v)||count($v)!==count($axisMap))throw new InvalidArgumentException('native_selector');
        $sel=[];
        foreach($axisMap as $axisKey=>$axis){
            $value=$v[$axisKey]??null;
            if(!is_string($value)||!array_key_exists($value,$axis['options']))throw new InvalidArgumentException('native_selector_option');
            $sel[$axisKey]=$value;
        }
        ksort($sel,SORT_STRING);
        $sig=fv_cat_json($sel);
        if(isset($seen[$sig]))throw new InvalidArgumentException('native_duplicate_variant');
        $seen[$sig]=true;$selectors[]=$sel;
    }
    if($form==='single')$selectors=[[]];
    $spec=['name'=>trim($name),'form'=>$form,'product_type'=>null,'axes'=>$normalizedAxes,'axis_map'=>$axisMap,'selectors'=>$selectors];
    $spec=fv_cat_native_apply_basics($spec,array_intersect_key($input,array_flip(['product_type','brand','net_content'])));
    // Keep existing request hashes byte-identical when every unit inherits.
    if(array_key_exists('variant_contents',$input)){
        $items=fv_cat_native_contents($spec,$input['variant_contents']);
        if($items){
            $spec['variant_contents']=array_values($items);
            $spec['provenance']['variant_contents']=['source'=>'manual','reviewed'=>false];
        }
    }
    return $spec;
}

function fv_cat_native_existing(PDO $db,array $actor,string $requestId,array $spec):?array{
    $args=[(int)$actor['id'],$requestId];
    $editor=($actor['role']??null)==='catalog_editor';
    if($editor){
        // The authorized creator is already locked. Resolve the token without
        // returning a draft revision until its current scope has been checked.
        $id=fv_cat_query($db,'SELECT product_id FROM fv_catalog_native_drafts WHERE created_by=? AND request_id=?',$args)->fetchColumn();
        if($id===false)return null;
        fv_editor_lock_own($db,$actor,$id);
    }
    $row=fv_cat_query($db,'SELECT product_id,request_hash,revision FROM fv_catalog_native_drafts WHERE created_by=? AND request_id=?'.($editor?' FOR UPDATE':''),$args)->fetch(PDO::FETCH_ASSOC);
    if(!$row)return null;
    if($editor&&$row['product_id']!==$id)throw new RuntimeException('editor_denied');
    if(!$editor)fv_cat_assert_usable($db,$row['product_id']);
    if(!hash_equals($row['request_hash'],hash('sha256',fv_cat_json($spec))))throw new InvalidArgumentException('native_idempotency_conflict');
    $units=fv_cat_query($db,'SELECT unit_id FROM fv_catalog_native_unit_selectors WHERE product_id=? ORDER BY ordinal',[$row['product_id']])->fetchAll(PDO::FETCH_COLUMN);
    return ['product_id'=>$row['product_id'],'unit_ids'=>$units,'revision'=>$row['revision'],'state'=>'draft'];
}

function fv_cat_native_commit(PDO $db,?int $deadline):void{
    if($deadline!==null)fv_editor_check_deadline($db,$deadline);
    $db->commit();
}

function fv_cat_native_draft_create(PDO $db,array $actor,array $input):array{
    $editor=fv_cat_native_editor($actor);
    $requestId=$input['request_id']??null;
    if(!is_string($requestId)||!preg_match('/^[a-f0-9]{32}$/D',$requestId))throw new InvalidArgumentException('native_request_id');
    $spec=fv_cat_native_spec($input);$now=fv_cat_now();
    $masterId='native-'.bin2hex(random_bytes(16));
    $revision=hash('sha256',fv_cat_json($spec).':'.bin2hex(random_bytes(16)));
    $master=['id'=>$masterId,'name'=>$spec['name'],'brand'=>$spec['brand']??'','type'=>$spec['form']==='single'?'simple':'variable','product_type'=>$spec['product_type'],'image'=>null,'languages'=>[],'source_ids'=>[],'source_locale'=>'und','source_visibility'=>null,'unit_count'=>count($spec['selectors']),'flags'=>['native_draft']];
    // Resolve a retry without locking the draft before its master. The creator
    // lock serializes submissions. Later reads must see the latest links.
    if($editor)$db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $db->beginTransaction();
    try{
        $deadline=$editor?fv_editor_require_write($db,$actor):null;
        $previous=fv_cat_native_existing($db,$actor,$requestId,$spec);
        if($previous!==null){fv_cat_native_commit($db,$deadline);return $previous;}
        fv_cat_query($db,'INSERT INTO fv_catalog_master(id,summary,active,updated_at) VALUES(?,?,1,?)',[$masterId,fv_cat_json($master),$now]);
        fv_cat_query($db,"INSERT INTO fv_catalog_identity_owners(entity_type,entity_id,origin) VALUES('master',?,'native')",[$masterId]);
        fv_cat_query($db,'INSERT INTO fv_catalog_native_drafts(product_id,form,product_type,request_id,request_hash,spec,revision,created_at,updated_at,created_by,updated_by) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[$masterId,$spec['form'],$spec['product_type'],$requestId,hash('sha256',fv_cat_json($spec)),fv_cat_json($spec),$revision,$now,$now,(int)$actor['id'],(int)$actor['id']]);
        $unitIds=[];
        foreach($spec['selectors'] as $ordinal=>$sel){
            $unitId='nativeu-'.bin2hex(random_bytes(16));$unitIds[]=$unitId;$attrs=[];
            foreach($sel as $axisKey=>$optionKey){$a=$spec['axis_map'][$axisKey];$attrs[]=['name'=>$a['label'],'option'=>$a['options'][$optionKey],'axis_key'=>$axisKey,'option_key'=>$optionKey];}
            $unit=['id'=>$unitId,'product_id'=>$masterId,'sku'=>'','gtin'=>'','attributes'=>$attrs,'source_ids'=>[],'languages'=>[]];
            fv_cat_query($db,'INSERT INTO fv_catalog_units(id,product_id,summary,active) VALUES(?,?,?,1)',[$unitId,$masterId,fv_cat_json($unit)]);
            fv_cat_query($db,"INSERT INTO fv_catalog_identity_owners(entity_type,entity_id,origin) VALUES('unit',?,'native')",[$unitId]);
            fv_cat_query($db,'INSERT INTO fv_catalog_native_unit_selectors(unit_id,product_id,ordinal,selectors) VALUES(?,?,?,?)',[$unitId,$masterId,$ordinal,fv_cat_json($sel)]);
        }
        fv_cat_query($db,'INSERT INTO fv_catalog_plans(product_id,channels,updated_at,updated_by) VALUES(?,?,?,?)',[$masterId,'[]',$now,(int)$actor['id']]);
        fv_cat_native_commit($db,$deadline);
        return ['product_id'=>$masterId,'unit_ids'=>$unitIds,'revision'=>$revision,'state'=>'draft'];
    }catch(Throwable $e){
        if($db->inTransaction())$db->rollBack();
        // A concurrent retry can lose the unique request-id race; reuse the committed result.
        if($e instanceof PDOException&&($e->errorInfo[1]??null)===1062){
            if($editor){
                $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
                $db->beginTransaction();
                try{
                    $deadline=fv_editor_require_write($db,$actor);
                    $previous=fv_cat_native_existing($db,$actor,$requestId,$spec);
                    fv_cat_native_commit($db,$deadline);
                }catch(Throwable $retry){if($db->inTransaction())$db->rollBack();throw $retry;}
            }else $previous=fv_cat_native_existing($db,$actor,$requestId,$spec);
            if($previous!==null)return $previous;
        }
        throw $e;
    }
}

// Other catalogue operations retain their existing administrator requirement.
function fv_cat_native_editor(array $actor):bool{
    if(($actor['role']??null)!=='catalog_editor'){fv_cat_admin($actor);return false;}
    if(!function_exists('fv_editor_require_write'))throw new RuntimeException('editor_denied');
    return true;
}

function fv_cat_native_draft_read(PDO $db,string $id):?array{
    $r=fv_cat_query($db,'SELECT d.form,d.product_type,d.spec,d.revision,d.updated_at,d.updated_by FROM fv_catalog_native_drafts d JOIN fv_catalog_identity_owners o ON o.entity_type=? AND o.entity_id=d.product_id AND o.origin=? WHERE d.product_id=?',['master','native',$id])->fetch(PDO::FETCH_ASSOC);
    if(!$r)return null;
    return ['form'=>$r['form'],'product_type'=>$r['product_type'],'spec'=>fv_cat_decode($r['spec']),'revision'=>$r['revision'],'updated_at'=>$r['updated_at']];
}

// This editor has no workflow for changing the physical identity of an article.
// Check again under the same master lock as the importer and inventory writes.
function fv_cat_native_size_locked(PDO $db,string $id):bool{
    if(fv_cat_query($db,'SELECT 1 FROM fv_catalog_records WHERE product_id=? LIMIT 1',[$id])->fetchColumn())return true;
    return (bool)fv_cat_query($db,"SELECT 1 FROM fv_catalog_units u
        LEFT JOIN fv_catalog_stock s ON s.unit_id=u.id
        LEFT JOIN fv_inv_exact_map e ON e.unit_id=u.id
        LEFT JOIN fv_inv_source i ON i.unit_id=u.id
        LEFT JOIN fv_inv_free f ON f.unit_id=u.id
        WHERE u.product_id=? AND (s.unit_id IS NOT NULL OR e.unit_id IS NOT NULL
          OR i.unit_id IS NOT NULL OR f.unit_id IS NOT NULL
          OR EXISTS (SELECT 1 FROM fv_inv_history h WHERE h.unit_id=u.id))
        LIMIT 1",[$id])->fetchColumn();
}

// Read the actual unit bindings. A missing or contradictory binding must never
// make an exception silently appear on another article, or look inherited.
function fv_cat_native_bindings(PDO $db,string $id,array $spec,array $units):array{
    $bindings=[];
    foreach(fv_cat_query($db,"SELECT b.unit_id,b.selectors,u.id AS actual_id,o.origin FROM fv_catalog_native_unit_selectors b
        LEFT JOIN fv_catalog_units u ON u.id=b.unit_id AND u.product_id=b.product_id AND u.active=1
        LEFT JOIN fv_catalog_identity_owners o ON o.entity_type='unit' AND o.entity_id=u.id
        WHERE b.product_id=?",[$id]) as $r){
        if($r['unit_id']!==$r['actual_id']||$r['origin']!=='native')throw new RuntimeException('native_content_binding');
        $bindings[$r['unit_id']]=fv_cat_decode($r['selectors']);
    }
    $pending=[];
    foreach($spec['selectors'] as $selector)$pending[fv_cat_json($selector)]=true;
    foreach($units as $unit){
        $selector=$bindings[$unit['id']]??null;
        $key=fv_cat_json($selector);
        if(($unit['product_id']??null)!==$id||!isset($pending[$key])||!is_array($unit['attributes']??null)||
           count($unit['attributes'])!==count($selector)||
           array_column($unit['attributes'],'option_key','axis_key')!==$selector)
            throw new RuntimeException('native_content_binding');
        unset($pending[$key]);
    }
    if($pending||count($bindings)!==count($units))throw new RuntimeException('native_content_binding');
    return $bindings;
}

function fv_cat_native_detail(PDO $db,string $id,array $detail):array{
    $draft=fv_cat_native_draft_read($db,$id);
    if($draft===null)return $detail;
    $detail['native_draft']=$draft;
    $detail['native_draft']['size_locked']=fv_cat_native_size_locked($db,$id);
    $spec=$draft['spec'];
    $items=$draft['form']==='variants'?fv_cat_native_contents($spec,$spec['variant_contents']??[]):[];
    $bindings=fv_cat_native_bindings($db,$id,$spec,$detail['units']);
    foreach($detail['units'] as $i=>$unit){
        $key=fv_cat_json($bindings[$unit['id']]);
        $item=$items[$key]??null;
        $detail['units'][$i]['content']=[
            'mode'=>$item['mode']??'inherited',
            'net_content'=>$item===null?($spec['net_content']??null):($item['net_content']??null),
        ];
    }
    return $detail;
}

// Partial edit by stable article ID. Resolve the selector on the server and
// retain all unmentioned exceptions, including an explicit unknown.
function fv_cat_native_edit_contents(PDO $db,string $id,array $spec,array $changes):array{
    if($spec['form']!=='variants'||!array_is_list($changes)||!$changes||count($changes)>count($spec['selectors']))
        throw new InvalidArgumentException('native_unit_changes');
    $units=[];
    foreach(fv_cat_query($db,'SELECT id,summary FROM fv_catalog_units WHERE product_id=? AND active=1 ORDER BY id FOR UPDATE',[$id]) as $r){
        $unit=fv_cat_decode($r['summary']);
        if(($unit['id']??null)!==$r['id'])throw new RuntimeException('native_content_binding');
        $units[]=$unit;
    }
    $bindings=fv_cat_native_bindings($db,$id,$spec,$units);
    $items=fv_cat_native_contents($spec,$spec['variant_contents']??[]);
    foreach($changes as $edit){
        if(!is_array($edit)||array_diff(array_keys($edit),['unit_id','mode','net_content'])||
           !fv_cat_id($edit['unit_id']??null)||!isset($bindings[$edit['unit_id']]))
            throw new InvalidArgumentException('native_unit_changes');
        $selector=$bindings[$edit['unit_id']];
        unset($bindings[$edit['unit_id']],$edit['unit_id']);
        $key=fv_cat_json($selector);
        if(($edit['mode']??null)==='inherited'){
            if(array_key_exists('net_content',$edit))throw new InvalidArgumentException('native_content_mode');
            unset($items[$key]);
        }else $items[$key]=['selector'=>$selector]+$edit;
    }
    $after=array_values(fv_cat_native_contents($spec,array_values($items)));
    if($after===($spec['variant_contents']??[]))return $spec;
    if($after)$spec['variant_contents']=$after;
    else unset($spec['variant_contents']);
    $spec['provenance']['variant_contents']=['source'=>'manual','reviewed'=>false];
    if(!$after)$spec['provenance']['variant_contents']['state']='cleared';
    return $spec;
}

// Preserve the original rename API. A name-only change cannot clear other fields.
function fv_cat_native_draft_rename(PDO $db,array $actor,string $id,string $name,string $expectedRevision):array{
    return fv_cat_native_draft_update($db,$actor,$id,$name,$expectedRevision,null);
}

function fv_cat_native_draft_update(PDO $db,array $actor,string $id,string $name,string $expectedRevision,?array $basics,?array $unitChanges=null):array{
    $editor=fv_cat_native_editor($actor);
    if(!fv_cat_id($id)||!is_string($name)||trim($name)===''||preg_match('/^.{1,480}$/uD',$name)!==1||!preg_match('/^[a-f0-9]{64}$/D',$expectedRevision))throw new InvalidArgumentException('native_update_fields');
    $name=trim($name);$now=fv_cat_now();
    $db->beginTransaction();
    try{
        $deadline=$editor?fv_editor_require_write($db,$actor):null;
        if($editor)fv_editor_lock_own($db,$actor,$id);
        // Use the same master lock as trash/restore before reading the draft, even for a no-op.
        $master=fv_cat_query($db,'SELECT summary FROM fv_catalog_master WHERE id=? AND active=1 FOR UPDATE',[$id])->fetchColumn();
        if(!is_string($master))throw new InvalidArgumentException('native_product_missing');
        if(!$editor)fv_cat_assert_usable($db,$id);
        $row=fv_cat_query($db,'SELECT d.spec,d.revision FROM fv_catalog_native_drafts d JOIN fv_catalog_identity_owners o ON o.entity_type=? AND o.entity_id=d.product_id AND o.origin=? WHERE d.product_id=? FOR UPDATE',['master','native',$id])->fetch(PDO::FETCH_ASSOC);
        if(!$row)throw new InvalidArgumentException('native_product_missing');
        if(!hash_equals($row['revision'],$expectedRevision))throw new RuntimeException('catalog_native_conflict');
        $spec=fv_cat_decode($row['spec']);
        $size=$spec['net_content']??null;
        if($basics!==null){
            if(array_diff(['product_type','brand','net_content'],array_keys($basics)))throw new InvalidArgumentException('native_incomplete_update');
            $spec=fv_cat_native_apply_basics($spec,$basics);
        }
        if(($unitChanges!==null||$size!==($spec['net_content']??null))&&fv_cat_native_size_locked($db,$id))
            throw new RuntimeException('catalog_native_size_locked');
        if($unitChanges!==null)$spec=fv_cat_native_edit_contents($db,$id,$spec,$unitChanges);
        $before=$row['spec'];$spec['name']=$name;$after=fv_cat_json($spec);
        if($after===$before){fv_cat_native_commit($db,$deadline);return ['product_id'=>$id,'revision'=>$row['revision'],'state'=>'draft'];}
        $summary=fv_cat_decode($master);$summary['name']=$name;
        $summary['brand']=$spec['brand']??'';$summary['product_type']=$spec['product_type'];
        $revision=hash('sha256',$after.':'.bin2hex(random_bytes(16)));
        fv_cat_query($db,'UPDATE fv_catalog_master SET summary=?,updated_at=? WHERE id=?', [fv_cat_json($summary),$now,$id]);
        fv_cat_query($db,'UPDATE fv_catalog_native_drafts SET spec=?,product_type=?,revision=?,updated_at=?,updated_by=? WHERE product_id=?',[$after,$spec['product_type'],$revision,$now,(int)$actor['id'],$id]);
        fv_cat_query($db,'INSERT INTO fv_catalog_native_history(product_id,old_revision,new_revision,before_spec,after_spec,changed_at,changed_by) VALUES(?,?,?,?,?,?,?)',[$id,$row['revision'],$revision,$before,$after,$now,(int)$actor['id']]);
        fv_cat_native_commit($db,$deadline);
        return ['product_id'=>$id,'revision'=>$revision,'state'=>'draft'];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
