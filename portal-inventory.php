<?php
declare(strict_types=1);
// H03: local stock observations, channel ceilings and reviewed Exact CSV imports.
// Never publish stock or assume that physical stock is free-to-sell.
require_once __DIR__.'/portal-catalog-content.php';
require_once __DIR__.'/portal-exact-mapping.php';
require_once __DIR__.'/portal-free-stock.php';

function fv_inv_schema(PDO $db):void{
    foreach([
        "CREATE TABLE IF NOT EXISTS fv_inv_rules (unit_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, scope_id VARCHAR(90) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, ceiling INT UNSIGNED NULL, threshold INT UNSIGNED NULL, PRIMARY KEY(unit_id,scope_id)) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS fv_inv_source (unit_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, source VARCHAR(12) CHARACTER SET ascii NOT NULL, as_of DATETIME NOT NULL, revision CHAR(64) CHARACTER SET ascii NOT NULL) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS fv_inv_history (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, unit_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, kind VARCHAR(12) CHARACTER SET ascii NOT NULL, before_data LONGTEXT NOT NULL, after_data LONGTEXT NOT NULL, actor BIGINT UNSIGNED NOT NULL, changed_at DATETIME NOT NULL, INDEX(unit_id,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS fv_inv_exact_map (code VARCHAR(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin PRIMARY KEY, unit_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS fv_inv_imports (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, as_of DATETIME NOT NULL, imported_at DATETIME NOT NULL, actor BIGINT UNSIGNED NOT NULL, applied INT UNSIGNED NOT NULL, skipped INT UNSIGNED NOT NULL, fingerprint CHAR(64) CHARACTER SET ascii NOT NULL UNIQUE) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS fv_inv_guard (id TINYINT UNSIGNED PRIMARY KEY) ENGINE=InnoDB"
    ] as $sql)$db->exec($sql);
    fv_exact_schema($db);fv_inv_free_schema($db);
}
function fv_inv_nullable_int(mixed $v):bool{return $v===null||(is_int($v)&&$v>=0&&$v<=100000000);}
function fv_inv_groups(array $catalog):array{
    $result=['websites'=>[],'marketplaces'=>[],'wholesale'=>[],'other'=>[]];
    foreach($catalog as $key=>$rows){
        if($key==='feeds')continue;
        $g=match($key){'own'=>'websites','wholesale'=>'wholesale','other'=>'other',default=>'marketplaces'};
        foreach($rows as $c)if(($c['type']??'')==='sales')$result[$g][]=$c;
    }
    return $result;
}
function fv_inv_scope_registry(array $groups):array{
    $scopes=['central'=>null];
    foreach($groups as $g=>$rows){$scopes['group:'.$g]=null;foreach($rows as $r)$scopes['channel:'.$r['id']]='group:'.$g;}
    return $scopes;
}
function fv_inv_ceiling(?int $quantity,array $rules,string $scope,array $scopes):?int{
    if($quantity===null)return null;
    $limits=[$quantity];
    if(isset($rules[$scope]['ceiling']))$limits[]=$rules[$scope]['ceiling'];
    if(isset($scopes[$scope])&&isset($rules[$scopes[$scope]]['ceiling']))$limits[]=$rules[$scopes[$scope]]['ceiling'];
    return min($limits);
}
function fv_inv_review_revision(string $revision,?string $catalogRevision):string{
    // Lifecycle changes invalidate open reviews without rewriting stock, rules or their history.
    return $catalogRevision===null?$revision:hash('sha256',fv_cat_json([$revision,$catalogRevision]));
}
function fv_inv_source_view(array $row):array{
    $revision=$row['revision']??hash('sha256',fv_cat_json([$row['quantity'],$row['updated_at']]));
    return ['source'=>$row['source']??($row['updated_at']!==null?'legacy':'unknown'),'as_of'=>$row['as_of']??$row['updated_at'],'revision'=>fv_inv_review_revision($revision,$row['catalog_revision']??null)];
}
function fv_inv_read(PDO $db):array{
    $out=[];
    foreach($db->query('SELECT u.id,u.product_id,u.summary,s.quantity,s.updated_at,v.source,v.as_of,v.revision,l.revision AS catalog_revision FROM fv_catalog_units u LEFT JOIN fv_catalog_stock s ON s.unit_id=u.id LEFT JOIN fv_inv_source v ON v.unit_id=u.id LEFT JOIN fv_catalog_lifecycle l ON l.product_id=u.product_id WHERE u.active=1 AND EXISTS (SELECT 1 FROM fv_catalog_master m WHERE m.id=u.product_id AND '.fv_cat_usable_sql('m').') ORDER BY u.id') as $r){
        $m=fv_cat_decode($r['summary']);$m['id']=$r['id'];$m['product_id']=$r['product_id'];$m['quantity']=$r['quantity']===null?null:(int)$r['quantity'];
        $m['catalog_revision']=$r['catalog_revision'];$m['provenance']=fv_inv_source_view($r);$m['rules']=[];$out[$r['id']]=$m;
    }
    foreach($db->query('SELECT unit_id,scope_id,ceiling,threshold FROM fv_inv_rules') as $r){
        if(isset($out[$r['unit_id']]))$out[$r['unit_id']]['rules'][$r['scope_id']]=['ceiling'=>$r['ceiling']===null?null:(int)$r['ceiling'],'threshold'=>$r['threshold']===null?null:(int)$r['threshold']];
    }
    foreach($out as &$u)$u['rule_revision']=fv_inv_review_revision(fv_inv_rule_hash($u['rules']),$u['catalog_revision']);unset($u);
    return $out;
}
function fv_inv_rule_hash(array $rules):string{ksort($rules,SORT_STRING);return hash('sha256',fv_cat_json($rules));}
function fv_inv_products(PDO $db):array{
    $out=[];foreach(fv_cat_content_list($db,fv_cat_list($db)) as $p)$out[$p['id']]=$p;
    return $out;
}
function fv_inv_view(PDO $db,array $groups,?string $id=null):array{
    if($id!==null)fv_cat_assert_usable($db,$id);
    $units=fv_inv_read($db);$products=fv_inv_products($db);$scopes=fv_inv_scope_registry($groups);$free=fv_inv_free_read($db);
    foreach($units as $idKey=>&$unit)$unit['free']=$free[$idKey]??null;unset($unit);
    if($id!==null&&!isset($products[$id]))throw new InvalidArgumentException('inventory_product');
    $alerts=[];$byProduct=[];
    foreach($units as $u){
        if(!isset($products[$u['product_id']]))continue;
        $p=$products[$u['product_id']];
        if($id!==null&&$p['id']!==$id)continue;
        $byProduct[$p['id']][]=$u;
        $selected=array_fill_keys($p['channels'],true);
        foreach($u['rules'] as $scope=>$rule){
            if(!array_key_exists($scope,$scopes)||$rule['threshold']===null)continue;
            if(str_starts_with($scope,'channel:')&&!isset($selected[substr($scope,8)]))continue;
            if(str_starts_with($scope,'group:')&&!array_filter($groups[substr($scope,6)]??[],static fn($c)=>isset($selected[$c['id']])))continue;
            $value=fv_inv_ceiling($u['quantity'],$u['rules'],$scope,$scopes);
            if($value!==null&&$value<$rule['threshold'])$alerts[]=['product_id'=>$p['id'],'name'=>$p['name'],'unit_id'=>$u['id'],'sku'=>$u['sku']??'','scope'=>$scope,'quantity'=>$value,'threshold'=>$rule['threshold']];
        }
    }
    $latest=$db->query('SELECT i.as_of,i.imported_at,i.applied,i.skipped,u.name AS actor_name FROM fv_inv_imports i LEFT JOIN fv_users u ON u.id=i.actor ORDER BY i.as_of DESC,i.id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC)?:null;
    $freeLatest=$db->query('SELECT i.as_of,i.imported_at,i.applied,i.skipped,u.name AS actor_name FROM fv_inv_free_imports i LEFT JOIN fv_users u ON u.id=i.actor ORDER BY i.as_of DESC,i.id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC)?:null;
    $recent=max($latest['as_of']??'', $freeLatest['as_of']??'');
    $result=['groups'=>$groups,'alerts'=>$alerts,'last_import'=>$latest,'last_free_import'=>$freeLatest,'import_due'=>$recent===''||strtotime($recent.' UTC')<time()-7*86400];
    if($id!==null){
        $result['product']=$products[$id];$result['units']=$byProduct[$id]??[];
        foreach($result['units'] as &$unit){
            $rows=fv_cat_query($db,'SELECT kind,before_data,after_data,changed_at FROM fv_inv_history WHERE unit_id=? ORDER BY id DESC LIMIT 12',[$unit['id']])->fetchAll(PDO::FETCH_ASSOC);
            $unit['history']=array_map(static fn($r)=>['kind'=>$r['kind'],'before'=>fv_cat_decode($r['before_data']),'after'=>fv_cat_decode($r['after_data']),'at'=>$r['changed_at']],$rows);
        }unset($unit);
    }else{
        $result['units']=array_values(array_map(static fn($u)=>['id'=>$u['id'],'product_id'=>$u['product_id'],'sku'=>$u['sku']??'','quantity'=>$u['quantity'],'free'=>$u['free'],'provenance'=>$u['provenance'],'name'=>$products[$u['product_id']]['name']??$u['id']],$units));
    }
    return $result;
}
function fv_inv_lock(PDO $db):void{
    $db->exec('INSERT IGNORE INTO fv_inv_guard(id) VALUES(1)');
    fv_cat_query($db,'SELECT id FROM fv_inv_guard WHERE id=1 FOR UPDATE')->fetchColumn();
    // Master-before-unit order matches catalogue imports and lifecycle/content/media writes.
    // Include source-active trash here so restoring it also serializes with inventory work.
    $db->query('SELECT id FROM fv_catalog_master WHERE active=1 ORDER BY id FOR UPDATE')->fetchAll(PDO::FETCH_COLUMN);
    $db->query('SELECT id FROM fv_catalog_units WHERE active=1 ORDER BY id FOR UPDATE')->fetchAll(PDO::FETCH_COLUMN);
}
function fv_inv_event(PDO $db,array $u,string $unit,string $kind,array $before,array $after):void{
    fv_cat_query($db,'INSERT INTO fv_inv_history(unit_id,kind,before_data,after_data,actor,changed_at) VALUES(?,?,?,?,?,?)',[$unit,$kind,fv_cat_json($before),fv_cat_json($after),(int)$u['id'],fv_cat_now()]);
}
function fv_inv_write_qty(PDO $db,array $actor,array $current,?int $quantity,string $source,string $asOf):void{
    fv_cat_save_stock($db,$actor,$current['id'],$quantity);
    $revision=bin2hex(random_bytes(32));
    fv_cat_query($db,'INSERT INTO fv_inv_source(unit_id,source,as_of,revision) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE source=VALUES(source),as_of=VALUES(as_of),revision=VALUES(revision)',[$current['id'],$source,$asOf,$revision]);
    fv_inv_event($db,$actor,$current['id'],$source,['quantity'=>$current['quantity'],'provenance'=>$current['provenance']],['quantity'=>$quantity,'source'=>$source,'as_of'=>$asOf]);
}
function fv_inv_save(PDO $db,array $actor,array $input,array $groups):void{
    fv_cat_admin($actor);
    $id=$input['unit']??null;if(!fv_cat_id($id))throw new InvalidArgumentException('inventory_unit');
    $changeQty=array_key_exists('quantity',$input);$changeRules=array_key_exists('rules',$input);
    if(!$changeQty&&!$changeRules)throw new InvalidArgumentException('inventory_fields');
    if($changeQty&&!fv_inv_nullable_int($input['quantity']))throw new InvalidArgumentException('inventory_quantity');
    $scopes=fv_inv_scope_registry($groups);$rules=[];
    if($changeRules){
        if(!is_array($input['rules'])||count($input['rules'])>200)throw new InvalidArgumentException('inventory_rules');
        foreach($input['rules'] as $scope=>$r){
            if(!is_string($scope)||!array_key_exists($scope,$scopes)||!is_array($r)||!array_key_exists('ceiling',$r)||!array_key_exists('threshold',$r)||!fv_inv_nullable_int($r['ceiling'])||!fv_inv_nullable_int($r['threshold'])||($scope==='central'&&$r['ceiling']!==null))throw new InvalidArgumentException('inventory_rules');
            if($r['ceiling']!==null||$r['threshold']!==null)$rules[$scope]=['ceiling'=>$r['ceiling'],'threshold'=>$r['threshold']];
        }
    }
    $db->beginTransaction();
    try{
        fv_inv_lock($db);
        if(isset(fv_cat_trashed_units($db)[$id]))throw new RuntimeException('catalog_product_trashed');
        $current=fv_inv_read($db)[$id]??null;
        if(!$current)throw new InvalidArgumentException('inventory_unit');
        if($changeQty){
            if(!is_string($input['revision']??null)||!hash_equals($current['provenance']['revision'],$input['revision']))throw new RuntimeException('inventory_conflict');
            if($current['quantity']!==$input['quantity'])fv_inv_write_qty($db,$actor,$current,$input['quantity'],'manual',fv_cat_now());
        }
        if($changeRules){
            if(!is_string($input['rule_revision']??null)||!hash_equals($current['rule_revision'],$input['rule_revision']))throw new RuntimeException('inventory_conflict');
            // Preserve rules for retired destinations, so a registry change never deletes prior settings.
            foreach($current['rules'] as $scope=>$r)if(!array_key_exists($scope,$scopes))$rules[$scope]=$r;
            if(fv_inv_rule_hash($rules)!==fv_inv_rule_hash($current['rules'])){
                fv_cat_query($db,'DELETE FROM fv_inv_rules WHERE unit_id=?',[$id]);
                foreach($rules as $scope=>$r)fv_cat_query($db,'INSERT INTO fv_inv_rules(unit_id,scope_id,ceiling,threshold) VALUES(?,?,?,?)',[$id,$scope,$r['ceiling'],$r['threshold']]);
                fv_inv_event($db,$actor,$id,'rules',$current['rules'],$rules);
            }
        }
        $db->commit();
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fv_inv_as_of(mixed $v):string{
    if(!is_string($v)||!preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(?:\.\d{3})?Z$/D',$v))throw new InvalidArgumentException('inventory_date');
    $d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z',substr($v,0,19).'Z',new DateTimeZone('UTC'));
    if(!$d||$d->format('Y-m-d\TH:i:s')!==substr($v,0,19)||$d->getTimestamp()>time()+60||$d->getTimestamp()<time()-366*86400)throw new InvalidArgumentException('inventory_date');
    return $d->format('Y-m-d H:i:s');
}
function fv_inv_import_preview(PDO $db,array $input):array{
    $kind=$input['kind']??'physical';if(!in_array($kind,['physical','free'],true))throw new InvalidArgumentException('inventory_kind');
    $free=$kind==='free'?fv_inv_free_read($db):[];
    $asOf=fv_inv_as_of($input['as_of']??null);
    $rows=$input['rows']??null;
    if(!is_array($rows)||!array_is_list($rows)||count($rows)<1||count($rows)>1500)throw new InvalidArgumentException('inventory_rows');
    $units=fv_inv_read($db);$trashed=fv_cat_trashed_units($db);$sku=[];$map=[];$unitMap=[];$productNames=[];$decisions=fv_exact_records($db);
    foreach(fv_inv_products($db) as $p)$productNames[$p['id']]=$p['name'];
    foreach($units as $id=>$u)if(is_string($u['sku']??null)&&trim($u['sku'])!=='')$sku[trim($u['sku'])][]=$id;
    foreach($db->query('SELECT code,unit_id FROM fv_inv_exact_map') as $r){$map[$r['code']]=$r['unit_id'];$unitMap[$r['unit_id']]=$r['code'];}
    $codeCounts=[];$candidateCounts=[];$out=[];
    foreach($rows as $i=>$row){
        if(!is_array($row)||!is_string($row['code']??null)||!is_string($row['quantity']??null))throw new InvalidArgumentException('inventory_rows');
        $code=trim($row['code']);$qty=trim($row['quantity']);$choice=$row['unit']??null;$skip=$row['skip']??false;if(!is_bool($skip))throw new InvalidArgumentException('inventory_rows');
        if(strlen($code)>180||strlen($qty)>32||($choice!==null&&!fv_cat_id($choice)))throw new InvalidArgumentException('inventory_rows');
        $validCode=fv_exact_code($code);
        if($validCode)$codeCounts[$code]=($codeCounts[$code]??0)+1;
        $quantity=preg_match($kind==='free'?'/^-?\d{1,9}$/D':'/^\d{1,9}$/D',$qty)&&abs((int)$qty)<=100000000?(int)$qty:null;
        $candidates=$validCode?($sku[$code]??[]):[];
        $decision=$decisions[$code]??null;
        $metadata=fv_exact_meta($row);$hasMetadata=array_key_exists('unit_label',$row)||array_key_exists('description',$row);
        $id=$validCode?($map[$code]??null):null;
        $status='ready';
        if(($id!==null&&isset($trashed[$id]))||($choice!==null&&isset($trashed[$choice])))$status='product_trashed';
        elseif(!$validCode||$quantity===null)$status='invalid';
        elseif($decision&&$decision['ignored'])$status='ignored';
        elseif($kind==='free'?(!fv_exact_piece($metadata)||($decision&&!fv_exact_verified_piece($decision['metadata']))):(!fv_exact_piece($metadata)||($decision&&!fv_exact_piece($decision['metadata']))||($hasMetadata&&$metadata['unit_label']==='')))$status='unit_review';
        elseif($choice!==null&&$choice!==$id)$status='mapping_conflict';
        elseif($id===null)$status=count($candidates)>1?'ambiguous':'unmatched';
        elseif(!isset($units[$id])||(isset($unitMap[$id])&&$unitMap[$id]!==$code))$status='mapping_conflict';
        elseif($decision['approved_hash']===null||!hash_equals($decision['approved_hash'],fv_exact_hash($decision['metadata']))||($kind==='free'?(!$hasMetadata||$metadata['description']===''||$metadata['description']!==($decision['metadata']['description']??'')):($hasMetadata&&fv_exact_meta($decision['metadata'])!==$metadata)))$status='source_changed';
        $u=$id!==null?($units[$id]??null):null;
        if($id!==null)$candidateCounts[$id]=($candidateCounts[$id]??0)+1;
        $freeRow=$id!==null?($free[$id]??null):null;
        if($status==='ready'&&$u){
            if($kind==='free'){
                $last=$freeRow['as_of']??null;
                if($last!==null&&$last>$asOf)$status='newer_local';
                elseif($last===$asOf&&($freeRow['status']??'')==='observed')$status=$freeRow['quantity']===$quantity?'already_imported':'same_date_conflict';
            }else{
                $last=$u['provenance']['as_of'];
                if($last!==null&&$last>$asOf)$status='newer_local';
                elseif($last===$asOf&&$u['quantity']!==$quantity)$status='same_date_conflict';
                elseif($last===$asOf&&$u['quantity']===$quantity&&$u['provenance']['source']==='exact')$status='already_imported';
            }
        }
        if($status==='ready'&&$skip)$status='excluded';
        $out[]=['index'=>$i,'code'=>$code,'quantity'=>$quantity,'unit'=>$id,'sku'=>$u['sku']??null,'name'=>$u?($productNames[$u['product_id']]??$id):null,'variant'=>$u?implode(' / ',array_filter(array_column($u['attributes']??[],'option'))):null,'current'=>$kind==='free'?($freeRow['quantity']??null):($u['quantity']??null),'revision'=>$kind==='free'?($freeRow['revision']??null):($u['provenance']['revision']??null),'catalog_revision'=>$u['catalog_revision']??null,'mapping_revision'=>$decision?fv_exact_revision([$decision]):null,'description'=>$metadata['description'],'status'=>$status];
    }
    foreach($out as &$r)if($r['status']!=='product_trashed'&&(($codeCounts[$r['code']]??0)>1||($r['unit']!==null&&($candidateCounts[$r['unit']]??0)>1)))$r['status']='duplicate';unset($r);
    $fingerprint=hash('sha256',fv_cat_json([$kind,$asOf,$out]));
    $ready=count(array_filter($out,static fn($r)=>$r['status']==='ready'));
    return ['kind'=>$kind,'as_of'=>$asOf,'rows'=>$out,'ready'=>$ready,'blocked'=>count($out)-$ready,'fingerprint'=>$fingerprint];
}
function fv_inv_import_apply(PDO $db,array $actor,array $input):array{
    fv_cat_admin($actor);if(($input['confirmed']??false)!==true||!is_string($input['fingerprint']??null))throw new InvalidArgumentException('inventory_confirm');
    $db->beginTransaction();
    try{
        fv_inv_lock($db);$preview=fv_inv_import_preview($db,$input);
        if(!hash_equals($preview['fingerprint'],$input['fingerprint']))throw new RuntimeException('inventory_conflict');
        if(!$preview['ready'])throw new InvalidArgumentException('inventory_no_rows');
        // Explicitly confirmed eligible rows only. Missing, stale, duplicate and unmatched rows remain untouched.
        $units=fv_inv_read($db);$free=$preview['kind']==='free'?fv_inv_free_read($db):[];$decisions=fv_exact_records($db);
        foreach($preview['rows'] as $r){
            if($r['status']!=='ready')continue;
            if($preview['kind']==='free')fv_inv_free_write($db,$actor,$r,$decisions[$r['code']],$preview['as_of'],$free[$r['unit']]??null);
            else fv_inv_write_qty($db,$actor,$units[$r['unit']],$r['quantity'],'exact',$preview['as_of']);
            // Only previously approved pairs are eligible; imports do not create mappings.
        }
        $table=$preview['kind']==='free'?'fv_inv_free_imports':'fv_inv_imports';
        fv_cat_query($db,'INSERT INTO '.$table.'(as_of,imported_at,actor,applied,skipped,fingerprint) VALUES(?,?,?,?,?,?)',[$preview['as_of'],fv_cat_now(),(int)$actor['id'],$preview['ready'],$preview['blocked'],$preview['fingerprint']]);
        $db->commit();return ['kind'=>$preview['kind'],'applied'=>$preview['ready'],'skipped'=>$preview['blocked'],'as_of'=>$preview['as_of']];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
