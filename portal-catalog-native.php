<?php
declare(strict_types=1);
// AS-01/AS-02 experimental native concept kernel: never publishes or changes external sources.
require_once __DIR__.'/portal-catalog.php';

function fv_cat_native_spec(array $input):array{
    foreach(array_keys($input) as $key)if(!in_array($key,['name','form','product_type','axes','variations','request_id'],true))throw new InvalidArgumentException('native_unhandled_field');
    $name=$input['name']??null;$form=$input['form']??null;$type=$input['product_type']??null;
    if(!is_string($name)||trim($name)===''||strlen($name)>480||preg_match('//u',$name)!==1)throw new InvalidArgumentException('native_name');
    if(!in_array($form,['single','variants'],true))throw new InvalidArgumentException('native_form');
    if($type!==null&&(!is_string($type)||!preg_match('/^[a-z][a-z0-9_-]{0,79}$/D',$type)))throw new InvalidArgumentException('native_product_type');
    $axes=$input['axes']??[];$variations=$input['variations']??[];
    if(!is_array($axes)||!array_is_list($axes)||count($axes)>3||!is_array($variations)||!array_is_list($variations)||count($variations)>200)throw new InvalidArgumentException('native_variants');
    if($form==='single'&&($axes!==[]||$variations!==[]))throw new InvalidArgumentException('native_single_variants');
    if($form==='variants'&&($axes===[]||$variations===[]))throw new InvalidArgumentException('native_missing_variants');
    $axisMap=[];$normalizedAxes=[];
    foreach($axes as $axis){
        if(!is_array($axis)||array_diff(array_keys($axis),['key','label','options']))throw new InvalidArgumentException('native_axis_fields');
        if(!is_array($axis)||!is_string($axis['key']??null)||!preg_match('/^[a-z][a-z0-9_]{0,39}$/D',$axis['key'])||isset($axisMap[$axis['key']]))throw new InvalidArgumentException('native_axis');
        $label=$axis['label']??null;$options=$axis['options']??null;
        if(!is_string($label)||trim($label)===''||strlen($label)>160||preg_match('//u',$label)!==1||!is_array($options)||!array_is_list($options)||count($options)<1||count($options)>100)throw new InvalidArgumentException('native_axis_options');
        $optMap=[];$normalizedOptions=[];
        foreach($options as $option){
            if(!is_array($option)||array_diff(array_keys($option),['key','label']))throw new InvalidArgumentException('native_option_fields');
            if(!is_array($option)||!is_string($option['key']??null)||!preg_match('/^[a-z][a-z0-9_-]{0,39}$/D',$option['key'])||isset($optMap[$option['key']])||!is_string($option['label']??null)||trim($option['label'])===''||strlen($option['label'])>160||preg_match('//u',$option['label'])!==1)throw new InvalidArgumentException('native_option');
            $optMap[$option['key']]=$option['label'];$normalizedOptions[]=['key'=>$option['key'],'label'=>trim($option['label'])];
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
    return ['name'=>trim($name),'form'=>$form,'product_type'=>$type,'axes'=>$normalizedAxes,'axis_map'=>$axisMap,'selectors'=>$selectors];
}

function fv_cat_native_existing(PDO $db,array $actor,string $requestId,array $spec):?array{
    $row=fv_cat_query($db,'SELECT product_id,spec,revision FROM fv_catalog_native_drafts WHERE updated_by=? AND request_id=?',[(int)$actor['id'],$requestId])->fetch(PDO::FETCH_ASSOC);
    if(!$row)return null;
    if(!hash_equals(hash('sha256',$row['spec']),hash('sha256',fv_cat_json($spec))))throw new InvalidArgumentException('native_idempotency_conflict');
    $units=fv_cat_query($db,'SELECT unit_id FROM fv_catalog_native_unit_selectors WHERE product_id=? ORDER BY ordinal',[$row['product_id']])->fetchAll(PDO::FETCH_COLUMN);
    return ['product_id'=>$row['product_id'],'unit_ids'=>$units,'revision'=>$row['revision'],'state'=>'draft'];
}

function fv_cat_native_draft_create(PDO $db,array $actor,array $input):array{
    fv_cat_admin($actor);
    $requestId=$input['request_id']??null;
    if(!is_string($requestId)||!preg_match('/^[a-f0-9]{32}$/D',$requestId))throw new InvalidArgumentException('native_request_id');
    $spec=fv_cat_native_spec($input);$now=fv_cat_now();
    $masterId='native-'.bin2hex(random_bytes(16));
    $revision=hash('sha256',fv_cat_json($spec).':'.bin2hex(random_bytes(16)));
    $master=['id'=>$masterId,'name'=>$spec['name'],'brand'=>'','type'=>$spec['form']==='single'?'simple':'variable','product_type'=>$spec['product_type'],'image'=>null,'languages'=>[],'source_ids'=>[],'source_locale'=>'und','source_visibility'=>null,'unit_count'=>count($spec['selectors']),'flags'=>['native_draft']];
    $db->beginTransaction();
    try{
        $previous=fv_cat_native_existing($db,$actor,$requestId,$spec);
        if($previous!==null){$db->commit();return $previous;}
        fv_cat_query($db,'INSERT INTO fv_catalog_master(id,summary,active,updated_at) VALUES(?,?,1,?)',[$masterId,fv_cat_json($master),$now]);
        fv_cat_query($db,"INSERT INTO fv_catalog_identity_owners(entity_type,entity_id,origin) VALUES('master',?,'native')",[$masterId]);
        fv_cat_query($db,'INSERT INTO fv_catalog_native_drafts(product_id,form,product_type,request_id,spec,revision,created_at,updated_at,updated_by) VALUES(?,?,?,?,?,?,?,?,?)',[$masterId,$spec['form'],$spec['product_type'],$requestId,fv_cat_json($spec),$revision,$now,$now,(int)$actor['id']]);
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
        $db->commit();
        return ['product_id'=>$masterId,'unit_ids'=>$unitIds,'revision'=>$revision,'state'=>'draft'];
    }catch(Throwable $e){
        if($db->inTransaction())$db->rollBack();
        // A concurrent retry can lose the unique request-id race; reuse the committed result.
        if($e instanceof PDOException){
            $previous=fv_cat_native_existing($db,$actor,$requestId,$spec);
            if($previous!==null)return $previous;
        }
        throw $e;
    }
}
