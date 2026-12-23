<?php
declare(strict_types=1);
// A read-only view of the current workbook against the cached FinalVit catalogue.
// No registration or stock change occurs simply by choosing a file.
function fv_guided_targets(PDO $db,array $targets):array{
    $records=[];$parents=[];$free=fv_inv_free_read($db);
    foreach($db->query('SELECT r.source_id,r.product_id,r.unit_id,r.locale,r.kind,r.payload,r.observed_at FROM fv_catalog_records r WHERE r.active=1 AND EXISTS (SELECT 1 FROM fv_catalog_master m WHERE m.id=r.product_id AND '.fv_cat_usable_sql('m').") ORDER BY CASE r.locale WHEN 'en' THEN 0 WHEN 'nl' THEN 1 ELSE 2 END,r.source_id") as $r){
        $r['payload']=fv_cat_decode($r['payload']);
        if($r['kind']==='product'&&!isset($parents[$r['product_id']]))$parents[$r['product_id']]=$r;
        if($r['unit_id']!==null)$records[$r['unit_id']][]=$r;
    }
    $out=[];
    foreach($targets as $x){
        $id=$x['id'];$parent=$parents[$x['product_id']]??null;$members=$records[$id]??[];
        // The catalogue is imported from FinalVit. Never infer a variation quantity from its parent.
        $first=$members[0]??null;$source=$first['payload']??[];
        $parentPayload=$parent['payload']??[];
        $name=$parentPayload['name']??$source['name']??$x['name'];
        $x['name']=is_string($name)&&$name!==''?$name:$x['name'];
        $x['image']=fv_cat_thumbnail($source)??fv_cat_thumbnail($parentPayload);
        $values=[];$statuses=[];$dates=[];$unknown=false;
        foreach($members as $r){
            $p=$r['payload'];$q=$p['stock_quantity']??null;
            if(($p['manage_stock']??false)===true&&is_int($q))$values[]=$q;else $unknown=true;
            $s=$p['stock_status']??null;if(in_array($s,['instock','outofstock','onbackorder'],true))$statuses[]=$s;
            $dates[]=$r['observed_at'];
        }
        $values=array_values(array_unique($values));$statuses=array_values(array_unique($statuses));
        $x['website_stock']=count($values)===1&&!$unknown?$values[0]:null;
        $x['website_status']=count($values)>1||count($statuses)>1?'conflict':($statuses[0]??null);
        $x['website_as_of']=$dates?min($dates):($parent['observed_at']??null);
        $x['free_stock']=$free[$id]['quantity']??null;$x['free_as_of']=$free[$id]['as_of']??null;
        $x['physical_stock']=$x['quantity'];$x['has_website_source']=(bool)($parent||$members);
        $out[]=$x;
    }
    return $out;
}
function fv_guided_preview(PDO $db,array $input):array{
    $preview=fv_inv_import_preview($db,$input);
    $mapping=fv_exact_view($db);
    $saved=array_column($mapping['rows'],null,'code');$targets=fv_guided_targets($db,$mapping['targets']);
    $rows=[];$current=[];$hints=[];
    foreach($db->query('SELECT code,hint FROM fv_inv_exact_hints') as $h)$hints[$h['code']]=fv_cat_decode($h['hint']);
    foreach($preview['rows'] as $r){
        $code=$r['code'];
        if(!fv_exact_code($code)||in_array($r['status'],['invalid','duplicate','product_trashed'],true))continue;
        $prior=$saved[$code]??null;
        $raw=$input['rows'][$r['index']];
        $meta=fv_exact_meta($raw);
        // Only recognized exports carry sufficient product identity.
        if($meta['description']==='')continue;
        $incompatible=!fv_exact_piece($meta);$meta=fv_exact_observed_meta($preview['kind'],$meta,$prior);
        $row=$prior??['code'=>$code,'metadata'=>$meta,'observed_at'=>null,'approved_hash'=>null,'ignored'=>false,'unit'=>null,'status'=>'pending'];
        $row['metadata']=$meta;$row['in_file']=true;$row['incompatible']=$incompatible;$row['stale']=($row['observed_at']??'')>$preview['as_of'];
        unset($row['hint']);
        if(isset($hints[$code])&&($hints[$code]['description']??null)===$meta['description'])$row['hint']=$hints[$code];
        if($row['ignored'])$row['status']='ignored';
        elseif($row['unit']!==null)$row['status']=$row['approved_hash']!==null&&hash_equals($row['approved_hash'],fv_exact_hash($meta))&&fv_exact_verified_piece($meta)&&!$row['stale']?'linked':'review';
        else $row['status']='pending';
        $current[$code]=$row;$rows[]=$row;
    }
    // Old mappings continue to reserve their units even if the Excel file omits their codes.
    foreach($saved as $code=>$row)if(!isset($current[$code])){$row['in_file']=false;$rows[]=$row;}
    $revision=hash('sha256',fv_cat_json([$preview['fingerprint'],$mapping['revision'],$targets,$rows]));
    return ['preview'=>$preview,'guide'=>['rows'=>$rows,'targets'=>$targets,'revision'=>$revision,'mapping_revision'=>$mapping['revision']]];
}
function fv_guided_confirm(PDO $db,array $actor,array $input):array{
    fv_cat_admin($actor);
    $code=$input['code']??null;$unit=$input['unit']??null;
    if(($input['confirmed']??false)!==true||!fv_exact_code($code)||!fv_cat_id($unit)||!is_string($input['review_revision']??null))throw new InvalidArgumentException('exact_decision');
    $db->beginTransaction();
    try{
        fv_inv_lock($db);
        if(isset(fv_cat_trashed_units($db)[$unit]))throw new RuntimeException('catalog_product_trashed');
        $view=fv_guided_preview($db,$input);$guide=$view['guide'];
        foreach($view['preview']['rows'] as $r)if($r['code']===$code&&$r['status']==='product_trashed')throw new RuntimeException('catalog_product_trashed');
        if(!hash_equals($guide['revision'],$input['review_revision']))throw new RuntimeException('inventory_conflict');
        $rows=array_column($guide['rows'],null,'code');$targets=array_column($guide['targets'],null,'id');
        $row=$rows[$code]??null;
        if(!$row||empty($row['in_file'])||!empty($row['stale'])||$row['ignored']||!empty($row['incompatible'])||!isset($targets[$unit])||($row['unit']!==null&&$row['unit']!==$unit)||!fv_exact_piece($row['metadata']))throw new InvalidArgumentException('exact_decision');
        if(!fv_exact_verified_piece($row['metadata'])&&($input['pieces_confirmed']??false)!==true)throw new InvalidArgumentException('exact_unit_confirmation');
        $previous=null;
        foreach($rows as $r)if($r['unit']===$unit&&$r['code']!==$code){$previous=$r['code'];break;}
        if(($input['replace_code']??null)!==$previous)throw new RuntimeException('inventory_conflict');
        $raw=null;foreach($input['rows'] as $r)if($r['code']===$code){$raw=$r;break;}
        if($raw===null)throw new InvalidArgumentException('exact_code');
        // Explicit row approval registers only that row, then links it in the same transaction.
        // Other unconfirmed workbook metadata, mapping decisions and stock values remain untouched.
        $registered=fv_exact_register($db,$actor,['revision'=>$guide['mapping_revision'],'as_of'=>$input['as_of'],'kind'=>$view['preview']['kind'],'rows'=>[$raw]],false,false);
        $changes=[];
        if($previous!==null)$changes[]=['code'=>$previous,'decision'=>'clear','unit'=>null];
        $changes[]=['code'=>$code,'decision'=>'link','unit'=>$unit,'pieces_confirmed'=>($input['pieces_confirmed']??false)===true];
        fv_exact_save($db,$actor,['revision'=>$registered['revision'],'confirmed'=>true,'changes'=>$changes],false);
        // Keep the latest-file scope useful in the optional mapping management screen.
        // Only the confirmed row's source metadata and mapping were saved.
        $asOf=$view['preview']['as_of'];
        $last=$db->query('SELECT as_of FROM fv_inv_exact_selection WHERE id=1')->fetchColumn();
        if($last===false||$last<=$asOf){
            $codes=array_values(array_map(static fn($r)=>(string)$r['code'],array_filter($rows,static fn($r)=>!empty($r['in_file']))));
            fv_cat_query($db,'INSERT INTO fv_inv_exact_selection(id,codes,as_of,kind) VALUES(1,?,?,?) ON DUPLICATE KEY UPDATE codes=VALUES(codes),as_of=VALUES(as_of),kind=VALUES(kind)',[fv_cat_json($codes),$asOf,$view['preview']['kind']]);
        }
        $db->commit();return ['ok'=>true,'code'=>$code,'unit'=>$unit];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
