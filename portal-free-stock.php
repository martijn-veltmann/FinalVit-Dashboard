<?php
declare(strict_types=1);
// Free stock is a separate Exact observation, never physical stock or a reservation calculation.
function fv_inv_free_schema(PDO $db):void{
    $db->exec("CREATE TABLE IF NOT EXISTS fv_inv_free (unit_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, code VARCHAR(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL, quantity INT NOT NULL, as_of DATETIME NOT NULL, approved_hash CHAR(64) CHARACTER SET ascii NOT NULL, revision CHAR(64) CHARACTER SET ascii NOT NULL) ENGINE=InnoDB");
    $db->exec("CREATE TABLE IF NOT EXISTS fv_inv_free_imports (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, as_of DATETIME NOT NULL, imported_at DATETIME NOT NULL, actor BIGINT UNSIGNED NOT NULL, applied INT UNSIGNED NOT NULL, skipped INT UNSIGNED NOT NULL, fingerprint CHAR(64) CHARACTER SET ascii NOT NULL UNIQUE) ENGINE=InnoDB");
}
function fv_inv_free_read(PDO $db):array{
    $out=[];
    foreach($db->query('SELECT f.*,m.unit_id AS mapped_unit,a.approved_hash AS current_hash,a.metadata,a.ignored FROM fv_inv_free f JOIN fv_catalog_units u ON u.id=f.unit_id AND u.active=1 LEFT JOIN fv_inv_exact_map m ON m.code=f.code LEFT JOIN fv_inv_exact_articles a ON a.code=f.code WHERE EXISTS (SELECT 1 FROM fv_catalog_master p WHERE p.id=u.product_id AND '.fv_cat_usable_sql('p').')') as $r){
        $valid=$r['mapped_unit']===$r['unit_id']&&$r['current_hash']===$r['approved_hash']&&!(bool)$r['ignored']&&is_string($r['metadata'])&&hash_equals($r['approved_hash'],fv_exact_hash(fv_cat_decode($r['metadata'])));
        $out[$r['unit_id']]=['quantity'=>$valid?(int)$r['quantity']:null,'last_quantity'=>(int)$r['quantity'],'as_of'=>$r['as_of'],'revision'=>$r['revision'],'code'=>$r['code'],'status'=>$valid?'observed':'review'];
    }
    return $out;
}
function fv_inv_free_write(PDO $db,array $actor,array $r,array $decision,string $asOf,?array $old):void{
    $revision=bin2hex(random_bytes(32));
    fv_cat_query($db,'INSERT INTO fv_inv_free(unit_id,code,quantity,as_of,approved_hash,revision) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE code=VALUES(code),quantity=VALUES(quantity),as_of=VALUES(as_of),approved_hash=VALUES(approved_hash),revision=VALUES(revision)',[$r['unit'],$r['code'],$r['quantity'],$asOf,$decision['approved_hash'],$revision]);
    fv_inv_event($db,$actor,$r['unit'],'exact_free',$old??[],['quantity'=>$r['quantity'],'code'=>$r['code'],'as_of'=>$asOf]);
}
function fv_inv_free_aggregate(array $units,array $free):array{
    $qty=0;$date=null;$known=0;$same=true;$total=count($units);
    foreach($units as $id){$r=$free[$id]??null;if(!$r||$r['quantity']===null)continue;$known++;$qty+=$r['quantity'];if($date!==null&&$date!==$r['as_of'])$same=false;$date=$r['as_of'];}
    $complete=$total>0&&$known===$total&&$same;
    return ['free_stock'=>$complete?$qty:null,'free_as_of'=>$complete?$date:null,'free_known'=>$known,'free_total'=>$total];
}
function fv_inv_free_list(PDO $db,array $products):array{
    $free=fv_inv_free_read($db);$groups=[];
    foreach($db->query('SELECT u.id,u.product_id FROM fv_catalog_units u WHERE u.active=1 AND EXISTS (SELECT 1 FROM fv_catalog_master m WHERE m.id=u.product_id AND '.fv_cat_usable_sql('m').')') as $r)$groups[$r['product_id']][]=$r['id'];
    foreach($products as &$p)$p=array_replace($p,fv_inv_free_aggregate($groups[$p['id']]??[],$free));unset($p);
    return $products;
}
function fv_inv_free_detail(PDO $db,array $d):array{
    $free=fv_inv_free_read($db);
    foreach($d['units'] as &$u){$r=$free[$u['id']]??null;$u['free_stock']=$r['quantity']??null;$u['free_as_of']=$r['as_of']??null;$u['free_review']=($r['status']??'')==='review';}unset($u);
    $d['product']=array_replace($d['product'],fv_inv_free_aggregate(array_column($d['units'],'id'),$free));
    return $d;
}
