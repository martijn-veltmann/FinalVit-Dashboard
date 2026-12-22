<?php
declare(strict_types=1);
// Persistent Exact article decisions, separate from stock import. No product creation.
function fv_exact_schema(PDO $db):void{
    $db->exec("CREATE TABLE IF NOT EXISTS fv_inv_exact_articles (code VARCHAR(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin PRIMARY KEY, metadata LONGTEXT NOT NULL, observed_at DATETIME NOT NULL, approved_hash CHAR(64) CHARACTER SET ascii NULL, ignored TINYINT(1) NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS fv_inv_exact_history (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL, before_data LONGTEXT NOT NULL, after_data LONGTEXT NOT NULL, actor BIGINT UNSIGNED NOT NULL, changed_at DATETIME NOT NULL, INDEX(code,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function fv_exact_code(mixed $v):bool{
    return is_string($v)&&$v!==''&&trim($v)===$v&&strlen($v)<=180&&$v!=='#UNSUPPORTED_CELL'&&preg_match('//u',$v)===1&&!preg_match('/[\x00-\x1f\x7f]/',$v);
}
function fv_exact_meta(array $r):array{
    $out=[];
    foreach(['description'=>1000,'group_code'=>100,'group_name'=>300,'unit_label'=>80,'source_status'=>100] as $k=>$max){
        $v=$r[$k]??'';
        if(!is_string($v)||strlen($v)>$max||!preg_match('//u',$v)||preg_match('/[\x00-\x1f\x7f]/',$v)||$v==='#UNSUPPORTED_CELL')throw new InvalidArgumentException('exact_metadata');
        $out[$k]=trim($v);
    }
    return $out;
}
function fv_exact_hash(array $metadata):string{return hash('sha256',fv_cat_json($metadata));}
function fv_exact_piece(array $m):bool{return in_array(strtolower($m['unit_label']??''),['','stuk','stuks','pcs','pc','piece','pieces','st'],true);}
function fv_exact_records(PDO $db):array{
    $out=[];
    foreach($db->query('SELECT code,metadata,observed_at,approved_hash,ignored FROM fv_inv_exact_articles ORDER BY code') as $r){
        $out[$r['code']]=['code'=>$r['code'],'metadata'=>fv_cat_decode($r['metadata']),'observed_at'=>$r['observed_at'],'approved_hash'=>$r['approved_hash'],'ignored'=>(bool)$r['ignored'],'unit'=>null];
    }
    foreach($db->query('SELECT code,unit_id FROM fv_inv_exact_map ORDER BY code') as $r){
        if(!isset($out[$r['code']]))$out[$r['code']]=['code'=>$r['code'],'metadata'=>fv_exact_meta([]),'observed_at'=>null,'approved_hash'=>null,'ignored'=>false,'unit'=>null];
        $out[$r['code']]['unit']=$r['unit_id'];
    }
    ksort($out,SORT_STRING);return $out;
}
function fv_exact_revision(array $r):string{return hash('sha256',fv_cat_json($r));}
function fv_exact_targets(PDO $db):array{
    $products=fv_inv_products($db);$out=[];
    foreach(fv_inv_read($db) as $u){
        if(!isset($products[$u['product_id']]))continue;
        $p=$products[$u['product_id']];
        $out[$u['id']]=['id'=>$u['id'],'product_id'=>$u['product_id'],'name'=>$p['name'],'brand'=>$p['brand']??'','sku'=>$u['sku']??'','gtin'=>$u['gtin']??'','attributes'=>$u['attributes']??[],'quantity'=>$u['quantity']];
    }
    return $out;
}
function fv_exact_view(PDO $db):array{
    $rows=fv_exact_records($db);$targets=fv_exact_targets($db);
    $counts=['linked'=>0,'pending'=>0,'ignored'=>0,'review'=>0];
    $list=[];
    foreach($rows as $r){
        $changed=($r['unit']!==null&&$r['approved_hash']===null)||($r['approved_hash']!==null&&!hash_equals($r['approved_hash'],fv_exact_hash($r['metadata'])));
        $status=$changed||($r['unit']!==null&&!isset($targets[$r['unit']]))?'review':($r['ignored']?'ignored':($r['unit']!==null?'linked':'pending'));
        if($r['unit']!==null&&!fv_exact_piece($r['metadata']))$status='review';
        $counts[$status]++;$r['status']=$status;$list[]=$r;
    }
    return ['rows'=>$list,'targets'=>array_values($targets),'counts'=>$counts,'revision'=>fv_exact_revision($rows)];
}
function fv_exact_audit(PDO $db,array $actor,string $code,array $before,array $after):void{
    fv_cat_query($db,'INSERT INTO fv_inv_exact_history(code,before_data,after_data,actor,changed_at) VALUES(?,?,?,?,?)',[$code,fv_cat_json($before),fv_cat_json($after),(int)$actor['id'],fv_cat_now()]);
}
function fv_exact_register(PDO $db,array $actor,array $input):array{
    fv_cat_admin($actor);
    $asOf=fv_inv_as_of($input['as_of']??null);$rows=$input['rows']??null;
    if(!is_array($rows)||!array_is_list($rows)||!count($rows)||count($rows)>1500)throw new InvalidArgumentException('exact_rows');
    $meta=[];
    foreach($rows as $r){
        if(!is_array($r)||!fv_exact_code($r['code']??null)||isset($meta[$r['code']]))throw new InvalidArgumentException('exact_rows');
        $meta[$r['code']]=fv_exact_meta($r);
    }
    $db->beginTransaction();
    try{
        fv_inv_lock($db);$before=fv_exact_records($db);
        if(!is_string($input['revision']??null)||!hash_equals(fv_exact_revision($before),$input['revision']))throw new RuntimeException('inventory_conflict');
        foreach($meta as $code=>$m){
            $old=$before[$code]??null;
            if($old&&$old['observed_at']!==null&&$old['observed_at']>$asOf)continue;
            // Only observations change here, never existing decisions or stock.
            fv_cat_query($db,'INSERT INTO fv_inv_exact_articles(code,metadata,observed_at,approved_hash,ignored) VALUES(?,?,?,NULL,0) ON DUPLICATE KEY UPDATE metadata=VALUES(metadata),observed_at=VALUES(observed_at)',[(string)$code,fv_cat_json($m),$asOf]);
        }
        $db->commit();return fv_exact_view($db);
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fv_exact_save(PDO $db,array $actor,array $input):array{
    fv_cat_admin($actor);$changes=$input['changes']??null;
    if(!is_array($changes)||!array_is_list($changes)||!count($changes)||count($changes)>1500||($input['confirmed']??false)!==true)throw new InvalidArgumentException('exact_changes');
    $db->beginTransaction();
    try{
        fv_inv_lock($db);$before=fv_exact_records($db);$after=$before;$targets=fv_exact_targets($db);$touched=[];
        if(!is_string($input['revision']??null)||!hash_equals(fv_exact_revision($before),$input['revision']))throw new RuntimeException('inventory_conflict');
        foreach($changes as $r){
            if(!is_array($r)||!fv_exact_code($r['code']??null)||!isset($after[$r['code']])||isset($touched[$r['code']]))throw new InvalidArgumentException('exact_code');
            $code=$r['code'];$action=$r['decision']??null;$unit=$r['unit']??null;
            if(!in_array($action,['link','ignore','clear'],true)||($action==='link'&&(!fv_cat_id($unit)||!isset($targets[$unit])||!fv_exact_piece($after[$code]['metadata']))))throw new InvalidArgumentException('exact_decision');
            $touched[$code]=true;$after[$code]['ignored']=$action==='ignore';$after[$code]['unit']=$action==='link'?$unit:null;
            $after[$code]['approved_hash']=$action==='clear'?null:fv_exact_hash($after[$code]['metadata']);
        }
        $owners=[];
        foreach($after as $code=>$r)if($r['unit']!==null){if(isset($owners[$r['unit']]))throw new RuntimeException('inventory_mapping_duplicate');$owners[$r['unit']]=$code;}
        // Delete all affected pairs first, so explicitly reviewed swaps are atomic.
        foreach($touched as $code=>$_)fv_cat_query($db,'DELETE FROM fv_inv_exact_map WHERE code=?',[(string)$code]);
        foreach($touched as $code=>$_){
            $r=$after[$code];$old=$before[$code];
            fv_cat_query($db,'INSERT INTO fv_inv_exact_articles(code,metadata,observed_at,approved_hash,ignored) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE approved_hash=VALUES(approved_hash),ignored=VALUES(ignored)',[(string)$code,fv_cat_json($r['metadata']),$r['observed_at']??fv_cat_now(),$r['approved_hash'],$r['ignored']?1:0]);
            if($r['unit']!==null)fv_cat_query($db,'INSERT INTO fv_inv_exact_map(code,unit_id) VALUES(?,?)',[(string)$code,$r['unit']]);
            fv_exact_audit($db,$actor,(string)$code,$old,$r);
            // Old Exact-derived quantity stays untouched but loses verified provenance on relink/unlink.
            if($old['unit']!==null&&$old['unit']!==$r['unit']){
                $s=fv_cat_query($db,'SELECT source,as_of FROM fv_inv_source WHERE unit_id=?',[$old['unit']])->fetch(PDO::FETCH_ASSOC);
                if($s&&$s['source']==='exact'){
                    fv_cat_query($db,"UPDATE fv_inv_source SET source='review',revision=? WHERE unit_id=?",[bin2hex(random_bytes(32)),$old['unit']]);
                    fv_inv_event($db,$actor,$old['unit'],'mapping',['source'=>'exact','code'=>(string)$code],['source'=>'review','code'=>(string)$code]);
                }
            }
        }
        $db->commit();return fv_exact_view($db);
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
