<?php
declare(strict_types=1);
// Offline AS-01 prototype. No portal route, credentials, storage or network calls.
if(PHP_SAPI!=='cli')exit(1);
require_once __DIR__.'/../../price-scanner.php'; // Only the existing pure GTIN check digit helper.

const FV_PREFLIGHT_CODES=['sku','global_unique_id','mpn'];
const FV_PREFLIGHT_ALTERNATES=['_alg_ean','sc_ean_code','_woosea_ean'];
const FV_PREFLIGHT_PACKS=['capsules'=>'aantal_capsules','ml'=>'volume_ml'];
const FV_PREFLIGHT_LINK='_wcml_duplicate_of_variation';
const FV_PREFLIGHT_CONTEXT=['dagdoseringen','hoeveelheid_weergave','hoeveelheid_per_eenheid','unit_pricing_measure',
    'unit_pricing_base_measure','_google_eenheidsprijs'];
const FV_PREFLIGHT_UNRESOLVED=['_sku','_global_unique_id','wpseo_global_identifier_values',
    'wpseo_variation_global_identifiers_values','voordeelbundel_product','voordeelbundel_product_id','voordeelbundel_items','product'];

function fv_preflight_type(mixed $value):string{
    if(is_string($value))return $value===''?'empty':(preg_match('/^\s+$/uD',$value)?'whitespace':'text');
    return match(gettype($value)){'NULL'=>'null','double'=>'float',default=>gettype($value)};
}

// The independent manifest names the expected source IDs and their assignment, not a match inferred from a code.
function fv_preflight_manifest(array $manifest):bool{
    if(!$manifest)return false;
    $groups=[];$languages=[];
    foreach($manifest as $id=>$rule){
        if(!is_int($id)||$id<1||!is_array($rule)||!is_string($rule['group']??null)||trim($rule['group'])===''
            ||!is_string($rule['locale']??null)||!preg_match('/^[a-z]{2}(?:-[a-z]{2})?$/D',$rule['locale'])
            ||!in_array($rule['type']??null,['simple','variable','variation'],true)
            ||!array_key_exists('package',$rule)||!array_key_exists('parent_id',$rule)
            ||!in_array($rule['package'],[null,'ml','capsules'],true))return false;
        $group=$rule['group'];$parent=$rule['parent_id'];
        if($rule['type']==='variation'){
            if(!is_int($parent)||($manifest[$parent]['type']??null)!=='variable'
                ||($manifest[$parent]['locale']??null)!==$rule['locale'])return false;
        }elseif($parent!==null||($rule['type']==='variable'&&$rule['package']!==null))return false;
        $definition=[$rule['type'],$rule['package'],$manifest[$parent]['group']??null];
        if(isset($languages[$group][$rule['locale']])||($groups[$group]??$definition)!==$definition)return false;
        $groups[$group]=$definition;
        $languages[$group][$rule['locale']]=true;
    }
    return true;
}

// Keep type and multiplicity for known fields. Never include a raw value or arbitrary key in the report.
function fv_preflight_values(array $p,array $rule,callable $issue,array &$seen):array{
    $values=[];$seen=[];
    $fields=array_merge(FV_PREFLIGHT_CODES,FV_PREFLIGHT_ALTERNATES,array_values(FV_PREFLIGHT_PACKS),
        FV_PREFLIGHT_CONTEXT,[FV_PREFLIGHT_LINK]);
    foreach(FV_PREFLIGHT_CODES as $key){
        if(array_key_exists($key,$p))$values[$key]=[$p[$key]];
    }
    foreach(array_merge(['acf','gtin','net_content','volume_ml','aantal_capsules'],FV_PREFLIGHT_ALTERNATES) as $key){
        if(!array_key_exists($key,$p))continue;
        $seen['top.'.$key]=[fv_preflight_type($p[$key])];
        $issue($key,'unselected_path');
    }
    if(array_key_exists('bundled_items',$p)&&$p['bundled_items']!==[])$issue('bundled_items','unverified_source');
    $seen['meta_data']=[array_key_exists('meta_data',$p)?fv_preflight_type($p['meta_data']):'missing'];
    $meta=$p['meta_data']??null;
    if(!is_array($meta)||!array_is_list($meta)){
        $issue('meta_data',array_key_exists('meta_data',$p)?'invalid_list':'missing');
        $meta=[];
    }
    foreach($meta as $row){
        if(!is_array($row)||!is_string($row['key']??null)||trim($row['key'])===''||strlen($row['key'])>180){
            $issue('meta_data','invalid_row');
            continue;
        }
        $key=$row['key'];
        if(in_array($key,FV_PREFLIGHT_UNRESOLVED,true)||in_array($key,FV_PREFLIGHT_CODES,true)){
            $seen['meta.'.$key][]=array_key_exists('value',$row)?fv_preflight_type($row['value']):'missing_value';
            $issue($key,'unverified_source');
            continue;
        }
        if(!in_array($key,$fields,true))continue;
        if(!array_key_exists('value',$row)){
            $seen[$key][]='missing_value';
            $issue($key,'missing_value');
            continue;
        }
        $seen[$key][]=fv_preflight_type($row['value']);
        $values[$key][]=$row['value'];
    }
    $facts=[];
    $required=$rule['type']==='variable'?[]:['sku','global_unique_id'];
    $pack=FV_PREFLIGHT_PACKS[$rule['package']]??null;
    if($pack!==null)$required[]=$pack;
    foreach($fields as $key){
        $list=$values[$key]??[];
        $seen[$key]??=$list?[fv_preflight_type($list[0])]:['missing'];
        $needed=in_array($key,$required,true);
        if($needed&&$seen[$key]===['missing'])$issue($key,'missing');
        $distinct=[];
        foreach($list as $value){
            $type=fv_preflight_type($value);
            if(in_array($type,['null','empty','whitespace'],true)){
                if($needed||count($list)>1)$issue($key,$type);
                continue;
            }
            if(is_string($value)&&preg_match('/[\p{Cc}\p{Cf}]/u',$value)!==0){
                $issue($key,'invalid_text');continue;
            }
            if($key===FV_PREFLIGHT_LINK){
                if($rule['type']!=='variation'||(!is_string($value)&&!is_int($value))
                    ||!preg_match('/^[1-9][0-9]*$/D',(string)$value)||(string)(int)$value!==(string)$value){
                    $issue($key,'invalid_reference');continue;
                }
                $canonical=(int)$value;
            }elseif($key==='global_unique_id'||in_array($key,FV_PREFLIGHT_ALTERNATES,true)){
                // fv_scan_gtin also accepts numbers and separators. This source requires a digit string.
                if(!is_string($value)){$issue($key,'expected_text');continue;}
                $text=trim($value);
                if(!preg_match('/^(?:[0-9]{8}|[0-9]{12,14})$/D',$text)||!($canonical=fv_scan_gtin($text))){
                    $issue($key,'invalid_gtin');continue;
                }
            }elseif($key==='sku'||$key==='mpn'){
                if(!is_string($value)){$issue($key,'expected_text');continue;}
                $canonical=$key==='sku'?strtolower(trim($value)):trim($value);
            }elseif(in_array($key,FV_PREFLIGHT_PACKS,true)){
                $pattern=$key==='aantal_capsules'?'/^[1-9][0-9]{0,8}$/D':'/^(?:0|[1-9][0-9]{0,8})(?:\.[0-9]{1,6})?$/D';
                if((!is_int($value)&&!is_string($value))||!preg_match($pattern,(string)$value)||!preg_match('/[1-9]/',(string)$value)){
                    $issue($key,'invalid_quantity');continue;
                }
                if($pack!==null&&$pack!==$key)$issue($key,'unexpected_unit');
                $canonical=(string)$value;
                if(str_contains($canonical,'.'))$canonical=rtrim(rtrim($canonical,'0'),'.');
            }else{
                // Context is not evidence for the contents of a retail package.
                if(!is_string($value)&&!is_int($value)){$issue($key,'unexpected_type');continue;}
                $canonical=trim((string)$value);
            }
            $distinct['v:'.$canonical]=$canonical;
        }
        if(count($distinct)>1)$issue($key,'conflicting_values');
        if($distinct)$facts[$key]=array_values($distinct);
    }
    return $facts;
}

// One complete decoded batch, before normalization, indexing by source ID or starting any import.
// The callback only receives the exact approved rows. A rejection never touches the staging area.
function fv_catalog_preflight(array $rows,array $manifest,?callable $accept=null):array{
    $issues=[];$observations=[];$batch=[];$evidence=[];$owners=[];$children=[];
    $report=static function(int $id,string $field,string $code)use(&$issues):void{
        $issues["$id:$field:$code"]=compact('id','field','code');
    };
    if(!fv_preflight_manifest($manifest)||!array_is_list($rows)){
        $report(0,'batch','invalid_scope');
        return ['status'=>'blocked','issues'=>array_values($issues),'observations'=>[]];
    }
    $translations=[];$linked=[];
    foreach($manifest as $id=>$rule)if($rule['parent_id']!==null){
        $children[$rule['parent_id']][]=$id;
        $translations[$rule['group']][]=$id;
    }
    foreach($rows as $record){
        if(!is_array($record)||!array_is_list($record)||count($record)!==2||!is_array($record[1])){
            $report(0,'record','invalid_row');continue;
        }
        [$kind,$p]=$record;
        $id=$p['id']??null;
        if(!is_int($id)||!isset($manifest[$id])){$report(0,'id','unexpected');continue;}
        if(isset($batch[$id])){$report($id,'id','duplicate');continue;}
        $batch[$id]=$record;
        $rule=$manifest[$id];$group=$rule['group'];$type=$rule['type'];
        $issue=static fn(string $field,string $code)=>$report($id,$field,$code);
        if(($p['status']??null)!=='publish')$issue('status','not_published');
        if($type==='variation'){
            if($kind!=='variation'||(array_key_exists('type',$p)&&$p['type']!=='variation'))$issue('type','mismatch');
            if(($p['parent_id']??null)!==$rule['parent_id'])$issue('parent_id','mismatch');
        }else{
            if($kind!=='product'||($p['type']??null)!==$type)$issue('type','mismatch');
            if(!is_string($p['name']??null)||preg_match('/[^\s\p{C}]/u',$p['name'])!==1)$issue('name','missing_name');
            if(array_key_exists('parent_id',$p)&&$p['parent_id']!==0)$issue('parent_id','mismatch');
            $actual=array_key_exists('variations',$p)?$p['variations']:[];
            $expected=$children[$id]??[];
            if(!is_array($actual)||!array_is_list($actual)||count(array_filter($actual,'is_int'))!==count($actual)
                ||($type==='variable'&&!$expected))$issue('variations','mismatch');
            else{
                sort($actual);sort($expected);
                if($actual!==$expected)$issue('variations','mismatch');
            }
        }
        $seen=[];
        $facts=fv_preflight_values($p,$rule,$issue,$seen);
        $observations[$id]=$seen;
        foreach($facts[FV_PREFLIGHT_LINK]??[] as $target){
            if(!isset($manifest[$target]))$issue(FV_PREFLIGHT_LINK,'outside_scope');
            elseif($target===$id||$manifest[$target]['group']!==$group)$issue(FV_PREFLIGHT_LINK,'mismatch');
            else $linked[$group]=true;
        }
        unset($facts[FV_PREFLIGHT_LINK]);
        // A shared identifier is legitimate within one independently known translation group.
        foreach($facts as $field=>$values){
            $isGtin=$field==='global_unique_id'||in_array($field,FV_PREFLIGHT_ALTERNATES,true);
            if(in_array($field,FV_PREFLIGHT_CONTEXT,true))continue;
            $target=$isGtin?'global_unique_id':$field;
            foreach($values as $canonical){
                $evidence[$group][$target]['v:'.$canonical][]=[$id,$field];
                if($isGtin||$field==='sku')
                    $owners[$target]['v:'.$canonical][$group][]=[$id,$field];
            }
        }
    }
    foreach($manifest as $id=>$rule)if(!isset($batch[$id]))$report($id,'id','missing');
    // The importer joins two variant translations using an explicit edge in either direction.
    // Matching codes alone do not link them, and groups with more than two cannot be resolved this way.
    foreach($translations as $group=>$ids){
        if(count($ids)===1||(count($ids)===2&&isset($linked[$group])))continue;
        foreach($ids as $id)$report($id,FV_PREFLIGHT_LINK,count($ids)>2?'unsupported_group':'missing_link');
    }
    foreach($evidence as $byField)foreach($byField as $variants){
        if(count($variants)>1)foreach($variants as $sources)foreach($sources as [$id,$key])
            $report($id,$key,'assignment_conflict');
    }
    foreach($owners as $byCode)foreach($byCode as $groups){
        if(count($groups)>1)foreach($groups as $sources)foreach($sources as [$id,$key])
            $report($id,$key,'other_assignment');
    }
    if(!$issues&&$accept!==null)$accept($batch);
    return ['status'=>$issues?'blocked':'ready','issues'=>array_values($issues),'observations'=>$observations];
}
