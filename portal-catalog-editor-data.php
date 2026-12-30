<?php
declare(strict_types=1);
// Single-organisation trial. The caller verifies the session and grant inside
// the same transaction. Never expose a general catalogue detail to this role.
function fv_editor_data_actor(PDO $db,array $actor):int{
    $user=(int)($actor['id']??0);
    if(!$db->inTransaction()||$user<1||($actor['role']??null)!=='catalog_editor'||(int)($actor['must_change']??1)!==0)
        throw new RuntimeException('editor_denied');
    return $user;
}

// Scope for listing, lookup, detail, update and idempotent retry. The master
// lock serializes changes to lifecycle, channel assignments, imports and stock.
function fv_editor_own(PDO $db,array $actor,?string $id=null,bool $lock=false):array{
    $args=[fv_editor_data_actor($db,$actor)];
    if($lock&&(!$id||!fv_cat_query($db,'SELECT id FROM fv_catalog_master WHERE id=? AND active=1 FOR UPDATE',[$id])->fetchColumn()))
        throw new RuntimeException('editor_denied');
    $sql="SELECT m.id,d.spec,d.form FROM fv_catalog_master m
        JOIN fv_catalog_identity_owners o ON o.entity_type='master' AND o.entity_id=m.id AND o.origin='native'
        JOIN fv_catalog_native_drafts d ON d.product_id=m.id
        JOIN fv_catalog_plans p ON p.product_id=m.id AND p.channels='[]'
        LEFT JOIN fv_catalog_lifecycle l ON l.product_id=m.id
        WHERE m.active=1 AND (l.product_id IS NULL OR l.state='active') AND d.created_by=?";
    if($id!==null){$sql.=' AND m.id=?';$args[]=$id;}
    $suffix=$lock?' FOR UPDATE':'';
    $out=[];
    foreach(fv_cat_query($db,$sql.$suffix,$args) as $row){
        $key=$row['id'];
        if(fv_cat_native_size_locked($db,$key))continue;
        $units=[];
        foreach(fv_cat_query($db,"SELECT u.id,u.summary,u.active,r.source_id FROM fv_catalog_units u
            LEFT JOIN fv_catalog_records r ON r.unit_id=u.id WHERE u.product_id=? ORDER BY u.id".$suffix,[$key]) as $u){
            $unit=fv_cat_decode($u['summary']);
            if(!(int)$u['active']||$u['source_id']!==null||($unit['id']??null)!==$u['id'])continue 2;
            $units[]=$unit;
        }
        $spec=fv_cat_decode($row['spec']);
        if(!$units||$row['form']!==($spec['form']??null)||!is_array($spec['selectors']??null))continue;
        try{fv_cat_native_bindings($db,$key,$spec,$units);}
        catch(RuntimeException $e){if($e->getMessage()==='native_content_binding')continue;throw $e;}
        $out[$key]=['product'=>['id'=>$key,'name'=>$spec['name'],'brand'=>$spec['brand']??'','unit_count'=>count($units),'flags'=>['native_draft']],
            'units'=>$units];
    }
    return $out;
}

function fv_editor_lock_own(PDO $db,array $actor,string $id):void{
    if(!isset(fv_editor_own($db,$actor,$id,true)[$id]))throw new RuntimeException('editor_denied');
}

// Reconcile both sides of each visible Woo association. A historical unit,
// a missing owner or a translated parent alone cannot supply a visible SKU.
function fv_editor_visible(PDO $db,array $actor,?string $id=null):array{
    $out=fv_editor_own($db,$actor,$id);
    $sql="SELECT m.id,m.summary,u.id AS unit_id,u.summary AS unit_summary
        FROM fv_catalog_master m
        JOIN fv_catalog_identity_owners o ON o.entity_type='master' AND o.entity_id=m.id AND o.origin='woo'
        JOIN fv_catalog_units u ON u.product_id=m.id AND u.active=1
        JOIN fv_catalog_identity_owners a ON a.entity_type='unit' AND a.entity_id=u.id AND a.origin='woo'
        JOIN fv_catalog_records r ON r.product_id=m.id AND r.unit_id=u.id AND r.active=1
        JOIN fv_catalog_records p ON p.product_id=m.id AND p.kind='product' AND p.active=1
          AND ((r.kind='product' AND p.source_id=r.source_id)
            OR (r.kind='variation' AND p.unit_id IS NULL AND CAST(p.source_id AS CHAR)=JSON_VALUE(r.payload,'$.parent_id')))
        LEFT JOIN fv_catalog_lifecycle l ON l.product_id=m.id
        WHERE m.active=1 AND (l.product_id IS NULL OR l.state='active')
          AND JSON_VALUE(p.payload,'$.status')='publish' AND JSON_VALUE(r.payload,'$.status')='publish'
          AND JSON_VALUE(p.payload,'$.catalog_visibility') IN ('visible','catalog','search')
          AND NOT EXISTS (SELECT 1 FROM fv_catalog_records alt WHERE alt.product_id=m.id AND alt.active=1
            AND (COALESCE(JSON_VALUE(alt.payload,'$.status'),'')<>'publish'
              OR (alt.kind='product' AND COALESCE(JSON_VALUE(alt.payload,'$.catalog_visibility'),'') NOT IN ('visible','catalog','search'))))
          AND CAST(r.source_id AS CHAR)=JSON_VALUE(r.payload,'$.id') AND CAST(p.source_id AS CHAR)=JSON_VALUE(p.payload,'$.id')
          AND JSON_VALUE(p.payload,'$.type')=JSON_VALUE(m.summary,'$.type')
          AND NOT EXISTS (SELECT 1 FROM fv_catalog_native_drafts d WHERE d.product_id=m.id)
          AND NOT EXISTS (SELECT 1 FROM fv_catalog_native_unit_selectors b WHERE b.unit_id=u.id)";
    if($id!==null)$sql.=' AND m.id=?';
    foreach(fv_cat_query($db,$sql.' ORDER BY m.id,u.id',$id===null?[]:[$id]) as $row){
        $key=$row['id'];$m=fv_cat_decode($row['summary']);$u=fv_cat_decode($row['unit_summary']);
        if(($m['id']??null)!==$key||($u['id']??null)!==$row['unit_id']||($u['product_id']??null)!==$key)continue;
        $out[$key]['product']=['id'=>$key,'name'=>$m['name'],'brand'=>$m['brand']??'','unit_count'=>0,'flags'=>[]];
        $out[$key]['units'][$row['unit_id']]=$u;
    }
    foreach($out as $key=>$entry)$out[$key]['product']['unit_count']=count($entry['units']);
    ksort($out,SORT_STRING);
    return $out;
}

function fv_editor_list(PDO $db,array $actor):array{
    return array_column(fv_editor_visible($db,$actor),'product');
}

function fv_editor_detail(PDO $db,array $actor,string $id):array{
    if(!fv_cat_id($id))throw new RuntimeException('editor_denied');
    $entry=fv_editor_visible($db,$actor,$id)[$id]??null;
    if(!$entry)throw new RuntimeException('editor_denied');
    $out=['product'=>$entry['product'],'channels'=>[],'records'=>[],'units'=>[]];
    if($entry['product']['flags']){
        $entry=fv_cat_native_detail($db,$id,$entry);
        $draft=$entry['native_draft']??null;
        if(!$draft||$draft['size_locked'])throw new RuntimeException('editor_denied');
        $s=$draft['spec'];
        $spec=['name'=>$s['name'],'form'=>$s['form'],'brand'=>$s['brand']??null,'product_type'=>$s['product_type']??null,'net_content'=>$s['net_content']??null];
        if(isset($s['variant_contents']))$spec['variant_contents']=$s['variant_contents'];
        $out['native_draft']=['form'=>$draft['form'],'revision'=>$draft['revision'],'size_locked'=>false,'can_edit'=>true,'spec'=>$spec];
    }
    foreach($entry['units'] as $unit){
        $attributes=[];
        foreach($unit['attributes']??[] as $attribute)if(is_string($attribute['option']??null))$attributes[]=['option'=>$attribute['option']];
        $out['units'][]=['id'=>$unit['id'],'attributes'=>$attributes,'content'=>isset($out['native_draft'])?$unit['content']:['mode'=>'unknown','net_content'=>null],
            'sku'=>$unit['sku']??'','gtin'=>$unit['gtin']??''];
    }
    return $out;
}

function fv_editor_lookup(PDO $db,array $actor,string $term,bool $byName=false):array{
    $term=trim($term);
    if(preg_match('/^.{'.($byName?1:2).',480}$/usD',$term)!==1)throw new InvalidArgumentException('catalog_lookup');
    $fold=static fn(string $v):string=>function_exists('mb_strtolower')?mb_strtolower($v,'UTF-8'):strtolower($v);
    $query=$fold($term);$matches=[];
    foreach(fv_editor_visible($db,$actor) as $entry){
        $p=$entry['product'];$name=$fold($p['name']);
        $score=$name===$query?100:(str_starts_with($name,$query)?65:(str_contains($name,$query)?35:0));
        $match=['matched_by'=>'name'];
        foreach($entry['units'] as $unit){
            $sku=$unit['sku']??'';$gtin=$unit['gtin']??'';
            $rank=$gtin===$term?140:($fold($sku)===$query?130:(str_contains($fold($sku),$query)?55:0));
            if($rank<=$score)continue;
            $score=$rank;
            $match=['matched_by'=>$rank===140?'gtin':'sku','sku'=>$sku,'gtin'=>$gtin,
                'variant'=>implode(' · ',array_column($unit['attributes']??[],'option'))];
        }
        if($score)$matches[]=['id'=>$p['id'],'name'=>$p['name'],'status'=>'available','score'=>$score]+$match;
    }
    usort($matches,static fn($a,$b)=>[$b['score'],$a['name'],$a['id']]<=>[$a['score'],$b['name'],$b['id']]);
    $rows=array_slice($matches,0,10);
    foreach($rows as &$row)unset($row['score']);unset($row);
    return ['total'=>count($matches),'rows'=>$rows];
}
