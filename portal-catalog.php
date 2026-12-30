<?php
declare(strict_types=1);
// H02: central catalogue, independent of external shop writes. All data stay in the management DB.
require_once __DIR__.'/portal-orders.php';
require_once __DIR__.'/portal-channels.php';
require_once __DIR__.'/gsc-catalog.php';

function fv_cat_schema(PDO $db):void{
    $ddl=[
        "CREATE TABLE IF NOT EXISTS fv_catalog_master (id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, summary LONGTEXT NOT NULL, active TINYINT NOT NULL DEFAULT 1, updated_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS fv_catalog_units (id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, product_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, summary LONGTEXT NOT NULL, active TINYINT NOT NULL DEFAULT 1, INDEX(product_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS fv_catalog_records (source_id BIGINT UNSIGNED PRIMARY KEY, product_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, unit_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NULL, locale VARCHAR(12) CHARACTER SET ascii NOT NULL, kind VARCHAR(12) CHARACTER SET ascii NOT NULL, payload LONGTEXT NOT NULL, active TINYINT NOT NULL DEFAULT 1, observed_at DATETIME NOT NULL, INDEX(product_id,active), INDEX(unit_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS fv_catalog_identity_owners (entity_type VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, entity_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, origin VARCHAR(12) CHARACTER SET ascii NOT NULL, PRIMARY KEY(entity_type,entity_id), INDEX(origin)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS fv_catalog_native_drafts (product_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, form VARCHAR(12) CHARACTER SET ascii NOT NULL, product_type VARCHAR(80) CHARACTER SET ascii NULL, request_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, request_hash CHAR(64) CHARACTER SET ascii NOT NULL, spec LONGTEXT NOT NULL, revision CHAR(64) CHARACTER SET ascii NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, created_by BIGINT UNSIGNED NOT NULL, updated_by BIGINT UNSIGNED NOT NULL, UNIQUE KEY native_request_actor (created_by,request_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS fv_catalog_native_history (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, product_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, old_revision CHAR(64) CHARACTER SET ascii NOT NULL, new_revision CHAR(64) CHARACTER SET ascii NOT NULL, before_spec LONGTEXT NOT NULL, after_spec LONGTEXT NOT NULL, changed_at DATETIME NOT NULL, changed_by BIGINT UNSIGNED NOT NULL, INDEX(product_id,changed_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS fv_catalog_native_unit_selectors (unit_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, product_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, ordinal SMALLINT UNSIGNED NOT NULL, selectors LONGTEXT NOT NULL, INDEX(product_id,ordinal)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS fv_catalog_plans (product_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, channels LONGTEXT NOT NULL, updated_at DATETIME NOT NULL, updated_by BIGINT UNSIGNED NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS fv_catalog_lifecycle (product_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, state VARCHAR(12) CHARACTER SET ascii NOT NULL, inactive_mode VARCHAR(12) CHARACTER SET ascii NULL, redirect_product_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NULL, restore_state VARCHAR(12) CHARACTER SET ascii NULL, revision CHAR(64) CHARACTER SET ascii NOT NULL, changed_at DATETIME NOT NULL, changed_by BIGINT UNSIGNED NOT NULL, INDEX(state), INDEX(redirect_product_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS fv_catalog_lifecycle_history (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, product_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, action VARCHAR(16) CHARACTER SET ascii NOT NULL, before_data LONGTEXT NOT NULL, after_data LONGTEXT NOT NULL, actor BIGINT UNSIGNED NOT NULL, changed_at DATETIME NOT NULL, INDEX(product_id,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS fv_catalog_stock (unit_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, quantity INT UNSIGNED NULL, updated_at DATETIME NOT NULL, updated_by BIGINT UNSIGNED NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS fv_catalog_texts (product_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, channel_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, locale VARCHAR(12) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, fields LONGTEXT NOT NULL, state VARCHAR(20) CHARACTER SET ascii NOT NULL, source_hash CHAR(64) CHARACTER SET ascii NOT NULL, updated_at DATETIME NOT NULL, updated_by BIGINT UNSIGNED NOT NULL, PRIMARY KEY(product_id,channel_id,locale)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS fv_catalog_import (id TINYINT UNSIGNED PRIMARY KEY, phase VARCHAR(20) CHARACTER SET ascii NOT NULL, page INT UNSIGNED NOT NULL, expected INT UNSIGNED NULL, parent_cursor BIGINT UNSIGNED NOT NULL DEFAULT 0, started_at DATETIME NOT NULL, finished_at DATETIME NULL, error_code VARCHAR(60) CHARACTER SET ascii NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS fv_catalog_stage (source_id BIGINT UNSIGNED PRIMARY KEY, kind VARCHAR(12) CHARACTER SET ascii NOT NULL, payload LONGTEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    ];
    foreach($ddl as $sql)$db->exec($sql);
}
function fv_cat_json(mixed $v):string{return json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_UNESCAPED_SLASHES);}
function fv_cat_decode(string $v):array{$a=json_decode($v,true,40,JSON_THROW_ON_ERROR);if(!is_array($a))throw new RuntimeException('catalog_data');return $a;}
function fv_cat_now():string{return gmdate('Y-m-d H:i:s');}
function fv_cat_query(PDO $db,string $sql,array $args=[]):PDOStatement{$q=$db->prepare($sql);$q->execute($args);return $q;}
function fv_cat_id(mixed $v):bool{return is_string($v)&&preg_match('/^[a-z0-9:-]{1,80}$/D',$v)===1;}
function fv_cat_locale(mixed $v):bool{return is_string($v)&&preg_match('/^[a-z]{2}(?:-[a-z]{2})?$/D',$v)===1;}
function fv_cat_admin(array $u):void{if(($u['role']??'')!=='admin'||(int)($u['must_change']??1)!==0||(int)($u['id']??0)<1)throw new RuntimeException('catalog_admin');}
// Source presence (master.active) and the user's assortment choices are independent.
// Inactive products remain editable and retain their actual stock. Only trash is hidden.
function fv_cat_usable_sql(string $alias='m'):string{
    if(!preg_match('/^[a-z][a-z0-9_]*$/D',$alias))throw new InvalidArgumentException('catalog_alias');
    return "$alias.active=1 AND NOT EXISTS (SELECT 1 FROM fv_catalog_lifecycle cl WHERE cl.product_id=$alias.id AND cl.state='trashed')";
}
function fv_cat_assert_usable(PDO $db,string $id):void{
    if(!fv_cat_id($id))throw new InvalidArgumentException('catalog_product');
    $r=fv_cat_query($db,'SELECT m.active,l.state FROM fv_catalog_master m LEFT JOIN fv_catalog_lifecycle l ON l.product_id=m.id WHERE m.id=?',[$id])->fetch(PDO::FETCH_ASSOC);
    if(($r['state']??null)==='trashed')throw new RuntimeException('catalog_product_trashed');
    if(!$r||(int)$r['active']!==1)throw new InvalidArgumentException('catalog_product');
}
function fv_cat_trashed_units(PDO $db):array{
    return $db->query("SELECT u.id,u.product_id FROM fv_catalog_units u JOIN fv_catalog_lifecycle l ON l.product_id=u.product_id AND l.state='trashed'")->fetchAll(PDO::FETCH_KEY_PAIR);
}
function fv_cat_lifecycle_data(PDO $db,array $master,?array $saved=null):array{
    if($saved===null&&array_key_exists('life_revision',$master)){
        $saved=[];foreach(['state','inactive_mode','redirect_product_id','restore_state','revision','changed_at'] as $field)$saved[$field]=$master['life_'.$field];
    }
    if($saved===null)$saved=fv_cat_query($db,'SELECT * FROM fv_catalog_lifecycle WHERE product_id=?',[$master['id']])->fetch(PDO::FETCH_ASSOC)?:[];
    $revision=hash('sha256',fv_cat_json([$master['id'],(int)$master['active'],$master['summary'],$master['updated_at'],$saved['revision']??'initial']));
    $out=['state'=>$saved['state']??'active','inactive_mode'=>$saved['inactive_mode']??null,'redirect_product_id'=>$saved['redirect_product_id']??null,'restore_state'=>$saved['restore_state']??null,'revision'=>$revision,'changed_at'=>$saved['changed_at']??null,'publication_state'=>'local_only','redirect_status'=>null,'redirect_issue'=>null];
    if($out['state']==='inactive'&&$out['inactive_mode']==='redirect'){
        try{fv_cat_redirect_validate($db,$master,(string)$out['redirect_product_id']);$out['redirect_status']='valid';}
        catch(RuntimeException $e){if(!in_array($e->getMessage(),['catalog_redirect_invalid','catalog_redirect_scope'],true))throw $e;$out['redirect_status']='review';$out['redirect_issue']=$e->getMessage();}
    }
    return $out;
}
function fv_cat_lifecycle_fields():string{return 'l.state AS life_state,l.inactive_mode AS life_inactive_mode,l.redirect_product_id AS life_redirect_product_id,l.restore_state AS life_restore_state,l.revision AS life_revision,l.changed_at AS life_changed_at';}
function fv_cat_lifecycle_lock(PDO $db):void{
    // Shared ordering with import/inventory. Lock the target as well as inbound references,
    // so concurrent redirects, plan changes and trash cannot create a dangling choice.
    $db->query('SELECT id FROM fv_catalog_master ORDER BY id FOR UPDATE')->fetchAll(PDO::FETCH_COLUMN);
}
function fv_cat_redirect_validate(PDO $db,array $source,string $targetId,?array $sourceChannels=null,?array $targetChannels=null):void{
    if(!fv_cat_id($targetId)||$source['id']===$targetId)throw new RuntimeException('catalog_redirect_invalid');
    $target=fv_cat_query($db,'SELECT * FROM fv_catalog_master WHERE id=?',[$targetId])->fetch(PDO::FETCH_ASSOC);
    $targetState=fv_cat_query($db,'SELECT state FROM fv_catalog_lifecycle WHERE product_id=?',[$targetId])->fetchColumn();
    if(!$target||(int)$target['active']!==1||($targetState!==false&&$targetState!=='active'))throw new RuntimeException('catalog_redirect_invalid');
    $from=fv_cat_decode($source['summary']);$to=fv_cat_decode($target['summary']);
    $sourceChannels??=fv_cat_plans($db,$source['id']);$targetChannels??=fv_cat_plans($db,$targetId);
    if(array_diff($sourceChannels,$targetChannels)||array_diff($from['languages']??[],$to['languages']??[]))throw new RuntimeException('catalog_redirect_scope');
}
function fv_cat_redirect_references(PDO $db,string $id):array{
    return fv_cat_query($db,"SELECT m.* FROM fv_catalog_master m JOIN fv_catalog_lifecycle l ON l.product_id=m.id WHERE m.active=1 AND l.state='inactive' AND l.inactive_mode='redirect' AND l.redirect_product_id=? ORDER BY m.id",[$id])->fetchAll(PDO::FETCH_ASSOC);
}
function fv_cat_lifecycle_change(PDO $db,array $actor,array $input):array{
    fv_cat_admin($actor);
    $id=$input['id']??null;$action=$input['action']??null;$revision=$input['revision']??null;
    if(!fv_cat_id($id)||!in_array($action,['availability','trash','restore'],true)||($input['confirmed']??null)!==true||!is_string($revision)||!preg_match('/^[a-f0-9]{64}$/D',$revision))throw new InvalidArgumentException('catalog_lifecycle');
    $db->beginTransaction();
    try{
        fv_cat_lifecycle_lock($db);
        $master=fv_cat_query($db,'SELECT * FROM fv_catalog_master WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
        if(!$master)throw new InvalidArgumentException('catalog_product');
        $saved=fv_cat_query($db,'SELECT * FROM fv_catalog_lifecycle WHERE product_id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC)?:[];
        $before=fv_cat_lifecycle_data($db,$master,$saved);
        if(!hash_equals($before['revision'],$revision))throw new RuntimeException('catalog_lifecycle_conflict');
        if((int)$master['active']!==1)throw new RuntimeException('catalog_source_missing');
        $next=$before;
        if($action==='trash'){
            if($before['state']==='trashed')throw new RuntimeException('catalog_lifecycle_conflict');
            $next['state']='trashed';$next['restore_state']=$before['state'];
        }elseif($action==='restore'){
            if($before['state']!=='trashed')throw new RuntimeException('catalog_lifecycle_conflict');
            $next['state']=$before['restore_state']==='inactive'?'inactive':'active';$next['restore_state']=null;
        }else{
            if($before['state']==='trashed')throw new RuntimeException('catalog_product_trashed');
            $state=$input['state']??null;$mode=$input['inactive_mode']??null;$target=$input['redirect_product_id']??null;
            if(!in_array($state,['active','inactive'],true))throw new InvalidArgumentException('catalog_lifecycle');
            if($state==='inactive'){
                if(!in_array($mode,['temporary','redirect'],true)||($mode==='redirect'&&!fv_cat_id($target))||($mode==='temporary'&&$target!==null&&$target!==''))throw new InvalidArgumentException('catalog_lifecycle');
            }elseif(($mode!==null&&$mode!=='')||($target!==null&&$target!==''))throw new InvalidArgumentException('catalog_lifecycle');
            $next['state']=$state;$next['inactive_mode']=$state==='inactive'?$mode:null;$next['redirect_product_id']=$state==='inactive'&&$mode==='redirect'?$target:null;$next['restore_state']=null;
        }
        if($next['state']!=='active'&&fv_cat_redirect_references($db,$id))throw new RuntimeException('catalog_redirect_in_use');
        if($next['state']==='inactive'&&$next['inactive_mode']==='redirect')fv_cat_redirect_validate($db,$master,(string)$next['redirect_product_id']);
        $fields=['state','inactive_mode','redirect_product_id','restore_state'];$changed=false;
        foreach($fields as $field)if($next[$field]!==$before[$field])$changed=true;
        if(!$changed){$db->commit();return $before;}
        $now=fv_cat_now();$token=bin2hex(random_bytes(32));
        fv_cat_query($db,'INSERT INTO fv_catalog_lifecycle(product_id,state,inactive_mode,redirect_product_id,restore_state,revision,changed_at,changed_by) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE state=VALUES(state),inactive_mode=VALUES(inactive_mode),redirect_product_id=VALUES(redirect_product_id),restore_state=VALUES(restore_state),revision=VALUES(revision),changed_at=VALUES(changed_at),changed_by=VALUES(changed_by)',[$id,$next['state'],$next['inactive_mode'],$next['redirect_product_id'],$next['restore_state'],$token,$now,(int)$actor['id']]);
        $after=fv_cat_lifecycle_data($db,$master,['state'=>$next['state'],'inactive_mode'=>$next['inactive_mode'],'redirect_product_id'=>$next['redirect_product_id'],'restore_state'=>$next['restore_state'],'revision'=>$token,'changed_at'=>$now]);
        fv_cat_query($db,'INSERT INTO fv_catalog_lifecycle_history(product_id,action,before_data,after_data,actor,changed_at) VALUES(?,?,?,?,?,?)',[$id,$action,fv_cat_json($before),fv_cat_json($after),(int)$actor['id'],$now]);
        $db->commit();return $after;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
// Keep original business data and extensions, not plugin internals, vectors, credentials, protected downloads or unrelated user data.
function fv_cat_fields():array{
    return explode(',','id,name,slug,permalink,date_created_gmt,date_modified_gmt,type,status,featured,catalog_visibility,description,short_description,sku,global_unique_id,mpn,price,regular_price,sale_price,date_on_sale_from_gmt,date_on_sale_to_gmt,on_sale,purchasable,virtual,downloadable,download_limit,download_expiry,external_url,button_text,tax_status,tax_class,manage_stock,stock_quantity,stock_status,backorders,backorders_allowed,backordered,low_stock_amount,sold_individually,weight,dimensions,shipping_required,shipping_taxable,shipping_class,shipping_class_id,reviews_allowed,upsell_ids,cross_sell_ids,parent_id,categories,brands,tags,images,attributes,default_attributes,variations,grouped_products,menu_order,purchase_note,customs_commodity_code,customs_country_of_origin,customs_description,bundled_by,bundle_stock_status,bundle_availability,bundle_stock_quantity,bundle_virtual,bundle_layout,bundle_add_to_cart_form_location,bundle_editable_in_cart,bundle_sold_individually_context,bundle_item_grouping,bundle_min_size,bundle_max_size,bundle_price,bundled_items,bundle_sell_ids,bundle_sells_title,bundle_sells_discount,gallery_images,yoast_head_json,image,gallery_image_ids,meta_data');
}
function fv_cat_meta_business(string $k):bool{
    if(in_array($k,['_alg_ean','_wcml_duplicate_of_variation','attr_label_translations','referenced_media_ids','copied_media_ids','wpseo_global_identifier_values','wpseo_variation_global_identifiers_values','_iconic_woothumbs','disable_woothumbs','_google_eenheidsprijs'],true))return true;
    if(preg_match('/^_yoast_wpseo_(title|metadesc|focuskw|focuskeywords|keywordsynonyms|primary_product_brand|primary_product_cat|canonical|meta-robots.*)$/D',$k))return true;
    if(preg_match('/^_woosea_[a-z0-9_]+$/D',$k))return true;
    return preg_match('/^_?(?:gebruik|dieet_beperkingen|allergenen|disclaimer|ingredienten|ingrediententabel|volledige_ingredientenlijst|key_ingredients(?:_[0-9]+_(?:ki_afbeelding|ki_tekst|ki_titel))?|product_kenmerken(?:_[0-9]+_pk_item)?|faq_items_product(?:_[0-9]+_faq_(?:question|answer))?|trust_(?:blok|tekst|title|items(?:_[0-9]+_ti[-_](?:icon|label|note))?)|staffelkorting_(?:actief|[0-9]+(?:_[0-9]+|_plus)?)|aantal_capsules|volume_ml|dagdoseringen|hoeveelheid_weergave|hoeveelheid_per_eenheid|unit_pricing_(?:base_)?measure|feed_title|feed_description|google_feed_(?:image|brand)|sc_(?:hs_code|country_of_origin|ean_code)|attribute_[a-z0-9_]+)$/D',$k)===1;
}
function fv_cat_normalize(array $r,string $kind,?int $parent=null):array{
    if(!is_int($r['id']??null)||$r['id']<1||($r['status']??null)!=='publish')throw new RuntimeException('invalid_source_record');
    if($kind==='variation'&&((int)($r['parent_id']??0)!==$parent||!$parent))throw new RuntimeException('invalid_variant_parent');
    if($kind==='product'&&(!is_string($r['name']??null)||!is_string($r['type']??null)||$r['type']==='variation'))throw new RuntimeException('invalid_product');
    $p=[];
    foreach(fv_cat_fields() as $key){
        if(!array_key_exists($key,$r)||$key==='meta_data')continue;
        if($key==='yoast_head_json'){
            $a=$r[$key];
            $p[$key]=is_array($a)?array_intersect_key($a,array_flip(['title','description','robots','canonical','og_title','og_description','og_image','twitter_card','twitter_title','twitter_description'])):[];
        }else $p[$key]=$r[$key];
    }
    // GTIN is a string; never convert it to an integer, even if the supplier omitted leading zeroes.
    foreach(['sku','global_unique_id','mpn'] as $k)$p[$k]=is_string($r[$k]??null)?trim($r[$k]):'';
    $p['business_meta']=[];$unmapped=[];
    foreach(is_array($r['meta_data']??null)?$r['meta_data']:[] as $m){
        if(!is_array($m)||!is_string($m['key']??null)||strlen($m['key'])>180||!array_key_exists('value',$m))continue;
        $k=$m['key'];
        if(fv_cat_meta_business($k))$p['business_meta'][$k][]=$m['value'];
        else $unmapped[$k]=true;
    }
    $p['unmapped_meta_keys']=array_keys($unmapped);
    if(strlen(fv_cat_json($p))>1000000)throw new RuntimeException('record_too_large');
    return $p;
}
function fv_cat_meta(array $r,string $k):mixed{return $r['business_meta'][$k][0]??null;}
function fv_cat_codes(array $r):array{return ['sku'=>trim((string)($r['sku']??'')),'gtin'=>trim((string)($r['global_unique_id']??''))];}
function fv_cat_code_key(string $kind,string $v):string{
    $v=trim($v);
    if($kind==='gtin'&&preg_match('/^\d{8,14}$/D',$v))return str_pad($v,14,'0',STR_PAD_LEFT);
    return strtolower($v);
}
function fv_cat_codes_disagree(array $a,array $b):bool{
    foreach(fv_cat_codes($a) as $k=>$v){$other=fv_cat_codes($b)[$k];if($v!==''&&$other!==''&&fv_cat_code_key($k,$v)!==fv_cat_code_key($k,$other))return true;}
    return false;
}
function fv_cat_url_locale(array $p):string{
    $u=parse_url((string)($p['permalink']??''));
    if(!is_array($u)||($u['scheme']??'')!=='https'||($u['host']??'')!=='finalvit.com')return 'und';
    $path=$u['path']??'';
    if(str_starts_with($path,'/nl/product/'))return 'nl';
    if(str_starts_with($path,'/product/'))return 'en';
    return 'und';
}
function fv_cat_thumbnail(array $p):?string{
    $v=$p['images'][0]['src']??$p['image']['src']??null;
    return fv_order_thumbnail($v);
}
function fv_cat_brands(array $p):array{
    $names=[];foreach(is_array($p['brands']??null)?$p['brands']:[] as $b)if(is_array($b)&&is_string($b['name']??null)&&trim($b['name'])!=='')$names[]=$b['name'];
    return array_values(array_unique($names));
}
function fv_cat_preferred(array $records):array{
    usort($records,static fn($a,$b)=>[($a['locale']==='en'?0:($a['locale']==='nl'?1:2)),$a['payload']['id']]<=>[($b['locale']==='en'?0:($b['locale']==='nl'?1:2)),$b['payload']['id']]);
    return $records[0];
}
function fv_cat_flag(array &$flags,string $id,string $flag):void{$flags[$id][$flag]=true;}
/**
 * Group only verified WPML relationships from the existing dated product map or explicit variation links.
 * Unknown source IDs and conflicting IDs are never silently merged by SKU/EAN.
 * Existing source mappings win on later imports to retain Holomed identity and user edits.
 */
function fv_cat_build(array $rows,array $known,array $previous=[]):array{
    $map=[];foreach($known as $k)if(is_array($k)&&is_int($k['id']??null)&&is_int($k['translation_group']??null))$map[$k['id']]=$k;
    $products=[];$variants=[];$groups=[];$records=[];$flags=[];$units=[];
    foreach($rows as $row){
        $p=$row['payload'];$id=$p['id'];
        if(isset($products[$id])||isset($variants[$id]))throw new RuntimeException('duplicate_source_id');
        if(isset($previous[$id]['kind'])&&$previous[$id]['kind']!==$row['kind'])throw new RuntimeException('source_identity_conflict');
        if($row['kind']==='product')$products[$id]=$p;
        elseif($row['kind']==='variation')$variants[$id]=$p;
        else throw new RuntimeException('invalid_source_kind');
    }
    ksort($products);ksort($variants);
    // A translated simple product is still one sellable item. Collect established
    // pairs before processing either language, including a temporarily absent one.
    // A new translation needs an existing partner in the current snapshot too.
    $simpleGroups=[];$simpleUnits=[];$masterGroups=[];$unitParents=[];
    foreach($previous as $sourceId=>$prior){
        if(($prior['kind']??'product')!=='product')continue;
        $knownProduct=$map[$sourceId]??null;
        $type=$prior['source_type']??$prior['payload']['type']??$knownProduct['type']??$products[$sourceId]['type']??null;
        if($type!=='simple')continue;
        $master=fv_cat_id($prior['product_id']??null)?$prior['product_id']:'';
        $unit=fv_cat_id($prior['unit_id']??null)?$prior['unit_id']:'';
        $simpleUnits[$master][$unit]=true;
        $unitParents[$unit][$master]=true;
        if(($knownProduct['type']??null)==='simple'){
            $group=$knownProduct['translation_group'];
            $masterGroups[$master][$group]=true;
            $simpleGroups[$group][$master]??=false;
            if(($products[$sourceId]['type']??null)==='simple'&&in_array($knownProduct['language']??null,['en','nl'],true))$simpleGroups[$group][$master]=true;
        }
    }
    foreach($products as $id=>$p){
        $k=$map[$id]??null;$knownType=$k&&($k['type']??null)===($p['type']??null);
        $locale=$knownType&&in_array($k['language']??null,['en','nl'],true)?$k['language']:fv_cat_url_locale($p);
        $key=$knownType?'wpml-'.$k['translation_group']:'woo-p-'.$id;
        $simple=($p['type']??null)==='simple';
        $established=$simple&&$knownType?($simpleGroups[$k['translation_group']]??[]):[];
        if($established&&!isset($previous[$id])){
            $key=(string)array_key_first($established);
            if(count($established)!==1||$key===''||!$established[$key]||!in_array($k['language']??null,['en','nl'],true))throw new RuntimeException('simple_master_conflict');
        }
        if(isset($previous[$id])&&fv_cat_id($previous[$id]['product_id']??null)){
            $old=$previous[$id]['product_id'];if($old!==$key)fv_cat_flag($flags,$old,'identity_mapping_changed');$key=$old;
        }
        if($simple||!isset($previous[$id])){
            // Split a contradictory first observation for review. Never split an established pair.
            foreach($groups[$key]??[] as $other){
                if($other['locale']===$locale||fv_cat_codes_disagree($p,$other['payload'])||($other['payload']['type']??null)!==($p['type']??null)){
                    if($simple&&isset($simpleUnits[$key]))throw new RuntimeException('simple_translation_conflict');
                    fv_cat_flag($flags,$key,'translation_identity_conflict');$key='woo-p-'.$id;fv_cat_flag($flags,$key,'translation_identity_conflict');break;
                }
            }
        }
        if(!$knownType)fv_cat_flag($flags,$key,'unverified_wpml_identity');
        if($locale==='und')fv_cat_flag($flags,$key,'unknown_language');
        $unit=($p['type']??'')==='variable'?null:$key.':unit';
        if(isset($previous[$id]['unit_id'])&&fv_cat_id($previous[$id]['unit_id']))$unit=$previous[$id]['unit_id'];
        if($simple&&isset($simpleUnits[$key])){
            if(count($masterGroups[$key]??[])>1||(!isset($previous[$id])&&!isset($established[$key])))throw new RuntimeException('simple_master_conflict');
            if(count($simpleUnits[$key])!==1||isset($simpleUnits[$key]['']))throw new RuntimeException('simple_unit_conflict');
            $unit=(string)array_key_first($simpleUnits[$key]);
            if(count($unitParents[$unit])!==1)throw new RuntimeException('simple_master_conflict');
        }
        $rec=['product_id'=>$key,'unit_id'=>$unit,'locale'=>$locale,'kind'=>'product','payload'=>$p];
        $records[$id]=$rec;$groups[$key][]=$rec;
        if($unit!==null)$units[$unit][]=$rec;
    }
    // Explicit WPML variation links, accepted only within a confirmed parent group and with compatible codes.
    $links=[];
    foreach($variants as $id=>$p){
        $parent=(int)($p['parent_id']??0);if(!isset($records[$parent]))throw new RuntimeException('missing_variant_parent');
        $link=fv_cat_meta($p,'_wcml_duplicate_of_variation');
        $other=(is_string($link)&&ctype_digit($link))||(is_int($link)&&$link>0)?(int)$link:0;
        if($other>0&&$other!==$id&&isset($variants[$other])){
            $q=$variants[$other];$qParent=(int)$q['parent_id'];
            if(isset($records[$qParent])&&$records[$qParent]['product_id']===$records[$parent]['product_id']&&$records[$qParent]['locale']!==$records[$parent]['locale']&&!fv_cat_codes_disagree($p,$q)){
                $links[$id][$other]=true;$links[$other][$id]=true;
            }else fv_cat_flag($flags,$records[$parent]['product_id'],'variant_identity_conflict');
        }
    }
    foreach($variants as $id=>$p){
        $parent=$records[(int)$p['parent_id']];$key=$parent['product_id'];$locale=$parent['locale'];$others=array_keys($links[$id]??[]);
        $unit='woo-v-'.$id;
        if(count($others)===1&&count($links[$others[0]]??[])===1)$unit='woo-v-'.min($id,$others[0]);
        elseif(count($groups[$key])>1)fv_cat_flag($flags,$key,'unverified_variant_translation');
        if(isset($previous[$id])&&fv_cat_id($previous[$id]['unit_id']??null)){
            if($previous[$id]['product_id']!==$key||$previous[$id]['unit_id']!==$unit)fv_cat_flag($flags,$key,'identity_mapping_changed');
            $unit=$previous[$id]['unit_id'];
            if($previous[$id]['product_id']!==$key)throw new RuntimeException('existing_parent_mapping_conflict');
        }elseif(count($others)===1&&count($links[$others[0]])===1&&isset($previous[$others[0]])&&$previous[$others[0]]['product_id']===$key&&fv_cat_id($previous[$others[0]]['unit_id']??null))$unit=$previous[$others[0]]['unit_id'];
        $rec=['product_id'=>$key,'unit_id'=>$unit,'locale'=>$locale,'kind'=>'variation','payload'=>$p];
        $records[$id]=$rec;$units[$unit][]=$rec;
    }
    $unitRows=[];$codeIndex=[];$unitCount=[];
    foreach($units as $id=>$members){
        $p=fv_cat_preferred($members);$key=$p['product_id'];$codes=fv_cat_codes($p['payload']);
        $locales=[];$seenLocale=[];
        foreach($members as $m){
            if($m['product_id']!==$key)throw new RuntimeException('unit_parent_conflict');
            if(isset($seenLocale[$m['locale']]))fv_cat_flag($flags,$key,'unit_language_conflict');
            $seenLocale[$m['locale']]=true;$locales[]=$m['locale'];
            if(fv_cat_codes_disagree($p['payload'],$m['payload']))fv_cat_flag($flags,$key,'unit_code_conflict');
            foreach(fv_cat_codes($m['payload']) as $kind=>$v){
                if($v==='')continue;
                if($codes[$kind]==='')$codes[$kind]=$v;
                $codeIndex[$kind.':'.fv_cat_code_key($kind,$v)][$id]=$key;
            }
        }
        if($codes['sku']===''||$codes['gtin']==='')fv_cat_flag($flags,$key,'missing_unit_identifier');
        $unitRows[$id]=['id'=>$id,'product_id'=>$key,...$codes,'attributes'=>$p['payload']['attributes']??[],'source_ids'=>array_map(static fn($m)=>$m['payload']['id'],$members),'languages'=>array_values(array_unique($locales))];
        $unitCount[$key]=($unitCount[$key]??0)+1;
    }
    foreach($codeIndex as $index=>$ids)if(count($ids)>1)foreach($ids as $key)fv_cat_flag($flags,$key,str_starts_with($index,'sku:')?'duplicate_sku':'duplicate_gtin');
    $masters=[];
    foreach($groups as $key=>$members){
        $r=fv_cat_preferred($members);$p=$r['payload'];$langs=[];$brands=[];
        foreach($members as $m){$langs[]=$m['locale'];$brands=array_merge($brands,fv_cat_brands($m['payload']));}
        $masters[$key]=['id'=>$key,'name'=>(string)$p['name'],'brand'=>implode(' · ',array_values(array_unique($brands))),'type'=>$p['type'],'image'=>fv_cat_thumbnail($p),'languages'=>array_values(array_unique($langs)),'source_ids'=>array_map(static fn($m)=>$m['payload']['id'],$members),'source_locale'=>$r['locale'],'source_visibility'=>$p['catalog_visibility']??null,'unit_count'=>$unitCount[$key]??0,'flags'=>array_keys($flags[$key]??[])];
    }
    return ['masters'=>$masters,'units'=>$unitRows,'records'=>$records];
}
const FV_CAT_PAGE=10;
function fv_cat_http(array $credentials,?int $parent,int $page):array{
    $keys=fv_woo_keys($credentials['key'],$credentials['secret']);
    if($page<1||$page>1000||($parent!==null&&$parent<1))throw new RuntimeException('invalid_import_cursor');
    $url='https://finalvit.com/wp-json/wc/v3/products'.($parent===null?'':'/'.$parent.'/variations');
    $query=['context'=>'view','lang'=>'all','status'=>'publish','orderby'=>'id','order'=>'asc','page'=>$page,'per_page'=>$parent===null?FV_CAT_PAGE:100,'_fields'=>implode(',',fv_cat_fields())];
    $url.='?'.http_build_query($query,'','&',PHP_QUERY_RFC3986);
    $out='';$headers=[];$c=curl_init($url);
    curl_setopt_array($c,[CURLOPT_HTTPGET=>true,CURLOPT_HTTPAUTH=>CURLAUTH_BASIC,CURLOPT_USERPWD=>$keys['key'].':'.$keys['secret'],CURLOPT_HTTPHEADER=>['Accept: application/json'],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_ENCODING=>'',CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$out){if(strlen($out)+strlen($chunk)>15000000)return 0;$out.=$chunk;return strlen($chunk);},CURLOPT_HEADERFUNCTION=>static function($ch,$line)use(&$headers){if(preg_match('/^HTTP\/[0-9.]+\s+\d{3}/i',$line))$headers=[];if(preg_match('/^(x-wp-total|x-wp-totalpages):\s*(\d{1,8})\s*$/i',$line,$m))$headers[strtolower($m[1])]=(int)$m[2];return strlen($line);}]);
    $ok=curl_exec($c);$status=(int)curl_getinfo($c,CURLINFO_RESPONSE_CODE);curl_close($c);
    if($ok===false)throw new RuntimeException('woo_network');
    if($status!==200)throw new RuntimeException('woo_http_'.$status);
    $a=json_decode($out,true,40,JSON_THROW_ON_ERROR);
    if(!is_array($a)||!array_is_list($a)||!isset($headers['x-wp-total'],$headers['x-wp-totalpages']))throw new RuntimeException('woo_incomplete_response');
    return ['rows'=>$a,'total'=>$headers['x-wp-total'],'pages'=>$headers['x-wp-totalpages']];
}
function fv_cat_lock(string $dir,callable $fn):mixed{
    $path=$dir.'/holomed-catalog-import.lock';if(is_link($path))throw new RuntimeException('catalog_lock');
    $h=fopen($path,'c+');if(!$h)throw new RuntimeException('catalog_lock');
    try{if(!chmod($path,0600)||!flock($h,LOCK_EX|LOCK_NB))throw new RuntimeException('catalog_busy');return $fn();}
    finally{fclose($h);}
}
function fv_cat_status(PDO $db):array{
    $r=$db->query('SELECT * FROM fv_catalog_import WHERE id=1')->fetch(PDO::FETCH_ASSOC);
    $counts=$db->query("SELECT kind,COUNT(*) n FROM fv_catalog_stage GROUP BY kind")->fetchAll(PDO::FETCH_KEY_PAIR);
    return ['phase'=>$r['phase']??'not_started','expected'=>isset($r['expected'])?(int)$r['expected']:null,'staged_products'=>(int)($counts['product']??0),'staged_variations'=>(int)($counts['variation']??0),'started_at'=>$r['started_at']??null,'finished_at'=>$r['finished_at']??null,'error_code'=>$r['error_code']??null,'active_products'=>(int)$db->query('SELECT COUNT(*) FROM fv_catalog_master m WHERE '.fv_cat_usable_sql())->fetchColumn()];
}
function fv_cat_start(PDO $db,string $dir):array{
    return fv_cat_lock($dir,static function()use($db){
        $existing=fv_cat_status($db);if(in_array($existing['phase'],['products','variations','commit'],true))return $existing;
        $db->beginTransaction();try{
            $db->exec('DELETE FROM fv_catalog_stage');
            fv_cat_query($db,"INSERT INTO fv_catalog_import(id,phase,page,expected,parent_cursor,started_at,finished_at,error_code) VALUES(1,'products',1,NULL,0,?,NULL,NULL) ON DUPLICATE KEY UPDATE phase='products',page=1,expected=NULL,parent_cursor=0,started_at=VALUES(started_at),finished_at=NULL,error_code=NULL",[fv_cat_now()]);
            $db->commit();
        }catch(Throwable $e){$db->rollBack();throw $e;}
        return fv_cat_status($db);
    });
}
// Only Woo-source-backed identities are retired; a native-only draft survives Woo refreshes.
// Must be called under the import commit transaction, never as a standalone live operation.
function fv_cat_retire_imported(PDO $db):void{
    // Existing source relationships are migrated once, without changing an explicit native owner.
    // These writes run in the same commit transaction as the import.
    // Repair a missing ownership marker from the durable native draft/selector records first.
    // This prevents a legacy/backfill gap from silently reclassifying a linked native product as Woo.
    $db->exec("INSERT INTO fv_catalog_identity_owners(entity_type,entity_id,origin) SELECT 'master',d.product_id,'native' FROM fv_catalog_native_drafts d WHERE 1=1 ON DUPLICATE KEY UPDATE origin='native'");
    $db->exec("INSERT INTO fv_catalog_identity_owners(entity_type,entity_id,origin) SELECT 'unit',u.unit_id,'native' FROM fv_catalog_native_unit_selectors u JOIN fv_catalog_native_drafts d ON d.product_id=u.product_id WHERE 1=1 ON DUPLICATE KEY UPDATE origin='native'");

    $db->exec("INSERT IGNORE INTO fv_catalog_identity_owners(entity_type,entity_id,origin) SELECT 'master',product_id,'woo' FROM fv_catalog_records GROUP BY product_id");
    $db->exec("INSERT IGNORE INTO fv_catalog_identity_owners(entity_type,entity_id,origin) SELECT 'unit',unit_id,'woo' FROM fv_catalog_records WHERE unit_id IS NOT NULL GROUP BY unit_id");
    $db->exec("UPDATE fv_catalog_master m JOIN fv_catalog_identity_owners o ON o.entity_type='master' AND o.entity_id=m.id AND o.origin='woo' SET m.active=0 WHERE m.active=1");
    $db->exec("UPDATE fv_catalog_units u JOIN fv_catalog_identity_owners o ON o.entity_type='unit' AND o.entity_id=u.id AND o.origin='woo' SET u.active=0 WHERE u.active=1");
    $db->exec('UPDATE fv_catalog_records SET active=0 WHERE active=1');
}
function fv_cat_import_owner(PDO $db,string $entityType,string $id):?string{
    $owner=fv_cat_query($db,'SELECT origin FROM fv_catalog_identity_owners WHERE entity_type=? AND entity_id=?',[$entityType,$id])->fetchColumn();
    return is_string($owner)?$owner:null;
}
// Keep source-derived data separate from explicitly native-owned summary values.
function fv_cat_upsert_imported(PDO $db,array $masters,array $units,string $now):void{
        foreach($masters as $key=>$m){
            if(fv_cat_import_owner($db,'master',$key)==='native')continue; // Native facts never overwritten by a source refresh.
            fv_cat_query($db,'INSERT INTO fv_catalog_master(id,summary,active,updated_at) VALUES(?,?,1,?) ON DUPLICATE KEY UPDATE summary=VALUES(summary),active=1,updated_at=VALUES(updated_at)',[$key,fv_cat_json($m),$now]);
            fv_cat_query($db,"INSERT IGNORE INTO fv_catalog_identity_owners(entity_type,entity_id,origin) VALUES('master',?,'woo')",[$key]);
        }
        foreach($units as $key=>$m){
            if(fv_cat_import_owner($db,'unit',$key)==='native')continue;
            fv_cat_query($db,'INSERT INTO fv_catalog_units(id,product_id,summary,active) VALUES(?,?,?,1) ON DUPLICATE KEY UPDATE summary=VALUES(summary),active=1',[$key,$m['product_id'],fv_cat_json($m)]);
            fv_cat_query($db,"INSERT IGNORE INTO fv_catalog_identity_owners(entity_type,entity_id,origin) VALUES('unit',?,'woo')",[$key]);
        }
 }
// Check the staged data again at commit, including after a resumed import. Product
// counts alone cannot prove that every declared variation belongs to the right parent.
function fv_cat_assert_staged_variations(array $rows):void{
    $expected=[];$actual=[];
    foreach($rows as $row){
        $p=$row['payload'];$id=$p['id'];
        if($row['kind']==='variation'){
            if(!is_int($p['parent_id']??null)||$p['parent_id']<1)throw new RuntimeException('invalid_variant_parent');
            $actual[$id]=$p['parent_id'];
            continue;
        }
        if($row['kind']!=='product'||!is_string($p['type']??null)||$p['type']===''||$p['type']==='variation')throw new RuntimeException('invalid_product');
        $children=$p['variations']??[];
        if(!is_array($children)||!array_is_list($children)||($p['type']==='variable'&&$children===[])||
           ($p['type']==='simple'&&$children!==[]))throw new RuntimeException('invalid_variant_list');
        foreach($children as $child){
            if(!is_int($child)||$child<1||isset($expected[$child]))throw new RuntimeException('invalid_variant_list');
            $expected[$child]=$id;
        }
    }
    ksort($expected);ksort($actual);
    if($actual!==$expected)throw new RuntimeException('incomplete_variation_list');
}
// Fail closed when a candidate full-source snapshot is empty or unexpectedly much smaller.
// A substantial catalogue reduction needs an explicit, independently reviewed import workflow;
// the ordinary unattended importer must never mass-retire records on a partial response.
function fv_cat_assert_snapshot_safe(PDO $db,array $rows):void{
    $incoming=0;
    foreach($rows as $row)if(($row['kind']??null)==='product')$incoming++;
    if($incoming<1)throw new RuntimeException('source_snapshot_empty');
    $baseline=(int)$db->query("SELECT COUNT(DISTINCT source_id) FROM fv_catalog_records WHERE kind='product' AND active=1")->fetchColumn();
    if($baseline>=20&&$incoming*2<$baseline)throw new RuntimeException('source_snapshot_shrink');
    $import=$db->query('SELECT phase,expected FROM fv_catalog_import WHERE id=1')->fetch(PDO::FETCH_ASSOC);
    if(is_array($import)&&($import['phase']??null)==='commit'&&(int)$import['expected']!==$incoming)throw new RuntimeException('source_snapshot_mismatch');
    fv_cat_assert_staged_variations($rows);
}
// Run after owner recovery, inside the import transaction. A Woo observation
// may refresh a known association, never introduce a new native link or unit.
function fv_cat_assert_import_links(PDO $db,array $records,array $previous):void{
    $native=array_fill_keys($db->query("SELECT entity_id FROM fv_catalog_identity_owners WHERE entity_type='master' AND origin='native'")->fetchAll(PDO::FETCH_COLUMN),true);
    // Include inactive targets. Reappearing sources may reactivate an existing
    // pair, but must never rebuild a missing target around old stock or mappings.
    $masters=$db->query("SELECT id,JSON_VALUE(summary,'$.type') FROM fv_catalog_master ORDER BY id FOR UPDATE")->fetchAll(PDO::FETCH_KEY_PAIR);
    $knownMasters=[];$knownUnits=[];
    foreach($previous as $prior){
        $knownMasters[$prior['product_id']]=true;
        if($prior['unit_id']!==null)$knownUnits[$prior['unit_id']][$prior['product_id']]=true;
    }
    $units=[];$unitCount=[];
    foreach($db->query("SELECT u.id,u.product_id,o.origin FROM fv_catalog_units u LEFT JOIN fv_catalog_identity_owners o ON o.entity_type='unit' AND o.entity_id=u.id ORDER BY u.id FOR UPDATE") as $u){
        $units[$u['id']]=$u;
        $unitCount[$u['product_id']]=($unitCount[$u['product_id']]??0)+1;
    }
    foreach($records as $sourceId=>$r){
        $old=$previous[$sourceId]??null;
        $master=$r['product_id'];$unit=$r['unit_id'];$p=$r['payload'];
        if($old!==null){
            if($old['kind']!==$r['kind']||$old['product_id']!==$master||$old['unit_id']!==$unit)throw new RuntimeException('source_identity_conflict');
            if($r['kind']==='product'&&(($p['type']==='variable')!==($unit===null)||($old['source_type']!==null&&$old['source_type']!==$p['type'])))throw new RuntimeException('source_type_conflict');
            if($r['kind']==='variation'&&$old['source_parent']!==null&&(int)$old['source_parent']!==$p['parent_id'])throw new RuntimeException('existing_parent_mapping_conflict');
        }
        $masterExists=array_key_exists($master,$masters);
        if((isset($knownMasters[$master])&&!$masterExists)||($unit!==null&&isset($knownUnits[$unit])&&!isset($units[$unit])))throw new RuntimeException('source_target_missing');
        if($unit!==null&&isset($units[$unit])&&$units[$unit]['product_id']!==$master)throw new RuntimeException('unit_parent_conflict');
        if($r['kind']==='product'&&$p['type']==='simple'&&($masterExists||isset($units[$unit])||isset($unitCount[$master]))){
            if(!isset($knownMasters[$master])||!$masterExists||$masters[$master]!=='simple')throw new RuntimeException('simple_master_conflict');
            if(!isset($knownUnits[$unit][$master],$units[$unit])||count($knownUnits[$unit])!==1||($unitCount[$master]??0)!==1)throw new RuntimeException('simple_unit_conflict');
        }
        $nativeMaster=isset($native[$master]);
        $nativeUnit=$unit!==null&&($units[$unit]['origin']??null)==='native';
        if(($nativeMaster&&$old===null)||($unit!==null&&$nativeMaster!==$nativeUnit))throw new RuntimeException('native_source_link_conflict');
    }
}
function fv_cat_commit(PDO $db):void{
    $rows=[];
    foreach($db->query('SELECT source_id,kind,payload FROM fv_catalog_stage ORDER BY source_id') as $r){
        $payload=fv_cat_decode($r['payload']);
        if(!is_int($payload['id']??null)||$payload['id']<1||$payload['id']!==(int)$r['source_id'])throw new RuntimeException('source_id_mismatch');
        $rows[]=['kind'=>$r['kind'],'payload'=>$payload];
    }
    fv_cat_assert_snapshot_safe($db,$rows);
    // Never delete source mappings, approved text, channel selections or physical stock on a reimport.
    $db->beginTransaction();try{
        // Same master-first order as the draft editor, lifecycle and stock operations.
        fv_cat_lifecycle_lock($db);
        $previous=[];
        foreach($db->query("SELECT source_id,product_id,unit_id,kind,JSON_VALUE(payload,'$.type') AS source_type,JSON_VALUE(payload,'$.parent_id') AS source_parent FROM fv_catalog_records FOR UPDATE") as $r)$previous[(int)$r['source_id']]=$r;
        $built=fv_cat_build($rows,fv_gsc_product_catalog()['products'],$previous);$now=fv_cat_now();
        fv_cat_retire_imported($db);
        fv_cat_assert_import_links($db,$built['records'],$previous);
        fv_cat_upsert_imported($db,$built['masters'],$built['units'],$now);
        foreach($built['records'] as $id=>$r)fv_cat_query($db,'INSERT INTO fv_catalog_records(source_id,product_id,unit_id,locale,kind,payload,active,observed_at) VALUES(?,?,?,?,?,?,1,?) ON DUPLICATE KEY UPDATE locale=VALUES(locale),payload=VALUES(payload),active=1,observed_at=VALUES(observed_at)',[$id,$r['product_id'],$r['unit_id'],$r['locale'],$r['kind'],fv_cat_json($r['payload']),$now]);
        fv_cat_query($db,"UPDATE fv_catalog_import SET phase='complete',finished_at=?,error_code=NULL WHERE id=1",[$now]);$db->commit();
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fv_cat_step(PDO $db,string $dir,array $credentials,?callable $http=null):array{
    $fetch=$http??'fv_cat_http';
    return fv_cat_lock($dir,static function()use($db,$credentials,$fetch){
        $r=$db->query('SELECT * FROM fv_catalog_import WHERE id=1')->fetch(PDO::FETCH_ASSOC);
        if(!$r||!in_array($r['phase'],['products','variations','commit'],true))return fv_cat_status($db);
        try{
            if($r['phase']==='commit'){fv_cat_commit($db);return fv_cat_status($db);}
            if($r['phase']==='products'){
                $page=(int)$r['page'];$result=$fetch($credentials,null,$page);$total=$result['total']??-1;$pages=$result['pages']??-1;$raw=$result['rows']??null;
                if(!is_int($total)||$total<1||$total>10000||!is_int($pages)||$pages!==(int)ceil($total/FV_CAT_PAGE)||!is_array($raw)||count($raw)!==min(FV_CAT_PAGE,$total-($page-1)*FV_CAT_PAGE)||($r['expected']!==null&&(int)$r['expected']!==$total))throw new RuntimeException('source_count_changed');
                $items=[];foreach($raw as $p)$items[]=fv_cat_normalize($p,'product');
                $db->beginTransaction();try{
                    foreach($items as $p)fv_cat_query($db,"INSERT INTO fv_catalog_stage(source_id,kind,payload) VALUES(?,'product',?)",[$p['id'],fv_cat_json($p)]);
                    fv_cat_query($db,"UPDATE fv_catalog_import SET expected=?,page=?,phase=? WHERE id=1",[$total,$page+1,$page===$pages?'variations':'products']);
                    $db->commit();
                }catch(Throwable $e){$db->rollBack();throw $e;}
            }else{
                $parents=fv_cat_query($db,"SELECT source_id,payload FROM fv_catalog_stage WHERE kind='product' AND source_id>? ORDER BY source_id",[(int)$r['parent_cursor']]);
                $parent=null;$last=(int)$r['parent_cursor'];$expected=[];
                while($row=$parents->fetch(PDO::FETCH_ASSOC)){
                    $last=(int)$row['source_id'];$p=fv_cat_decode($row['payload']);
                    if(!empty($p['variations'])){
                        if(!is_array($p['variations']))throw new RuntimeException('invalid_variant_list');
                        $expected=$p['variations'];foreach($expected as $id)if(!is_int($id)||$id<1)throw new RuntimeException('invalid_variant_list');
                        $parent=$last;break;
                    }
                }
                $parents->closeCursor();
                if($parent===null){
                    $count=(int)$db->query("SELECT COUNT(*) FROM fv_catalog_stage WHERE kind='product'")->fetchColumn();
                    if($count!==(int)$r['expected'])throw new RuntimeException('source_count_changed');
                    $db->exec("UPDATE fv_catalog_import SET phase='commit' WHERE id=1");
                }else{
                    $result=$fetch($credentials,$parent,1);$raw=$result['rows']??null;
                    if(!is_array($raw)||($result['pages']??null)!==1||($result['total']??null)!==count($expected))throw new RuntimeException('incomplete_variation_list');
                    $items=[];$actual=[];foreach($raw as $p){$p=fv_cat_normalize($p,'variation',$parent);$actual[]=$p['id'];$items[]=$p;}
                    sort($expected,SORT_NUMERIC);sort($actual,SORT_NUMERIC);if($expected!==$actual||count(array_unique($actual))!==count($actual))throw new RuntimeException('incomplete_variation_list');
                    $db->beginTransaction();try{
                        foreach($items as $p)fv_cat_query($db,"INSERT INTO fv_catalog_stage(source_id,kind,payload) VALUES(?,'variation',?)",[$p['id'],fv_cat_json($p)]);
                        fv_cat_query($db,'UPDATE fv_catalog_import SET parent_cursor=? WHERE id=1',[$last]);$db->commit();
                    }catch(Throwable $e){$db->rollBack();throw $e;}
                }
            }
        }catch(Throwable $e){
            // Do not surface remote response bodies or SQL details.
            $code=$e instanceof PDOException?'catalog_storage':$e->getMessage();
            if(!preg_match('/^[a-z0-9_]{1,60}$/D',$code))$code='import_failed';
            fv_cat_query($db,"UPDATE fv_catalog_import SET phase='failed',finished_at=?,error_code=? WHERE id=1",[fv_cat_now(),$code]);
        }
        return fv_cat_status($db);
    });
}
// Candidate destinations: not a connection registry, not proof of selling rights or market eligibility.
function fv_cat_channels(string $dir):array{
    $groups=['own'=>[],'wholesale'=>[],'amazon_eu'=>[],'amazon_other'=>[],'marketplaces'=>[],'registered_marketplaces'=>[],'other'=>[],'feeds'=>[]];
    foreach(fv_channels_load($dir) as $c){
        $locales=match($c['id']){'holomed'=>['nl','en'],'finalvit'=>['en','nl'],'levertraan'=>['nl'],default=>[]};
        $group=match($c['type']){'wholesale'=>'wholesale','marketplace'=>'registered_marketplaces','woocommerce','own_shop'=>'own',default=>'other'};
        $groups[$group][]=['id'=>$c['id'],'name'=>$c['id']==='holomed'?'Holomed Groothandel':$c['name'],'domain'=>$c['domain'],'locales'=>$locales,'type'=>'sales'];
    }
    $amazon=['amazon_eu'=>[['nl','amazon.nl',['nl']],['de','amazon.de',['de']],['be','amazon.com.be',['nl','fr']],['fr','amazon.fr',['fr']],['it','amazon.it',['it']],['es','amazon.es',['es']],['uk','amazon.co.uk',['en']],['ie','amazon.ie',['en']],['se','amazon.se',['sv']],['pl','amazon.pl',['pl']]],'amazon_other'=>[['tr','amazon.com.tr',['tr']],['ae','amazon.ae',['ar','en']],['sa','amazon.sa',['ar']],['eg','amazon.eg',['ar']],['in','amazon.in',['en','hi']],['sg','amazon.sg',['en']],['jp','amazon.co.jp',['ja']],['au','amazon.com.au',['en']]]];
    foreach($amazon as $g=>$items)foreach($items as [$code,$domain,$locales])$groups[$g][]=['id'=>'amazon-'.$code,'name'=>$domain,'domain'=>$domain,'locales'=>$locales,'type'=>'sales'];
    foreach([['bol','bol.com',['nl','fr']],['kaufland-de','Kaufland DE',['de']],['kaufland-cz','Kaufland CZ',['cs']],['kaufland-sk','Kaufland SK',['sk']],['kaufland-pl','Kaufland PL',['pl']],['kaufland-at','Kaufland AT',['de']],['allegro-pl','Allegro PL',['pl']],['allegro-cz','Allegro CZ',['cs']],['allegro-sk','Allegro SK',['sk']],['allegro-hu','Allegro HU',['hu']],['ebay','eBay',[]],['otto','OTTO',['de']],['cdiscount','Cdiscount',['fr']],['emag','eMAG',[]],['onbuy','OnBuy',['en']],['galaxus','Galaxus',[]]] as [$id,$name,$locales])$groups['marketplaces'][]=['id'=>$id,'name'=>$name,'domain'=>'','locales'=>$locales,'type'=>'sales'];
    foreach([['google-shopping','Google Shopping'],['meta-feed','Meta'],['microsoft-shopping','Microsoft Shopping'],['idealo','Idealo'],['beslist','Beslist']] as [$id,$name])$groups['feeds'][]=['id'=>$id,'name'=>$name,'domain'=>'','locales'=>[],'type'=>'feed'];
    return array_filter($groups,static fn(array $g):bool=>count($g)>0);
}
function fv_cat_flat_channels(array $groups):array{$out=[];foreach($groups as $g)foreach($g as $c)$out[$c['id']]=$c;return $out;}
function fv_cat_product_exists(PDO $db,string $id):bool{return fv_cat_id($id)&&(bool)fv_cat_query($db,'SELECT 1 FROM fv_catalog_master m WHERE m.id=? AND '.fv_cat_usable_sql(),[$id])->fetchColumn();}
function fv_cat_plans(PDO $db,string $id):array{
    $r=fv_cat_query($db,'SELECT channels FROM fv_catalog_plans WHERE product_id=?',[$id])->fetchColumn();
    return is_string($r)?fv_cat_decode($r):['finalvit'];
}
function fv_cat_save_plan(PDO $db,array $u,string $id,array $channels,array $registry):void{
    fv_cat_admin($u);if(!fv_cat_id($id)||!array_is_list($channels)||count($channels)>200)throw new InvalidArgumentException('catalog_selection');
    foreach($channels as $c)if(!is_string($c)||!isset($registry[$c]))throw new InvalidArgumentException('catalog_channel');
    $channels=array_values(array_unique($channels));sort($channels,SORT_STRING);
    $db->beginTransaction();try{
        fv_cat_lifecycle_lock($db);fv_cat_assert_usable($db,$id);
        $master=fv_cat_query($db,'SELECT * FROM fv_catalog_master WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC);$life=fv_cat_lifecycle_data($db,$master);
        if($life['state']==='inactive'&&$life['inactive_mode']==='redirect')fv_cat_redirect_validate($db,$master,$life['redirect_product_id'],$channels);
        foreach(fv_cat_redirect_references($db,$id) as $source)fv_cat_redirect_validate($db,$source,$id,null,$channels);
        fv_cat_query($db,'INSERT INTO fv_catalog_plans(product_id,channels,updated_at,updated_by) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE channels=VALUES(channels),updated_at=VALUES(updated_at),updated_by=VALUES(updated_by)',[$id,fv_cat_json($channels),fv_cat_now(),(int)$u['id']]);
        $db->commit();
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fv_cat_save_stock(PDO $db,array $u,string $unit,mixed $quantity):void{
    fv_cat_admin($u);if(!fv_cat_id($unit)||!fv_cat_query($db,'SELECT 1 FROM fv_catalog_units u JOIN fv_catalog_master m ON m.id=u.product_id WHERE u.id=? AND u.active=1 AND '.fv_cat_usable_sql(),[$unit])->fetchColumn()||($quantity!==null&&(!is_int($quantity)||$quantity<0||$quantity>100000000)))throw new InvalidArgumentException('catalog_stock');
    fv_cat_query($db,'INSERT INTO fv_catalog_stock(unit_id,quantity,updated_at,updated_by) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE quantity=VALUES(quantity),updated_at=VALUES(updated_at),updated_by=VALUES(updated_by)',[$unit,$quantity,fv_cat_now(),(int)$u['id']]);
}
// Read-only candidate search across current and historical masters/units.
// Name, SKU and GTIN are match hints, never authorization to merge identities.
function fv_cat_candidates(PDO $db,string $raw,bool $byName=false):array{
    $needle=trim($raw);
    if(preg_match('/^.{'.($byName?1:2).',480}$/usD',$needle)!==1)throw new InvalidArgumentException('catalog_lookup');
    $fold=static fn(string $v):string=>function_exists('mb_strtolower')?mb_strtolower($v,'UTF-8'):strtolower($v);
    $query=$fold($needle);$masters=[];$matches=[];
    // Search both the internal/source name and the approved central titles.
    // Never present a channel override or an unreviewed translation as the catalogue name.
    $approved=[];
    foreach($db->query("SELECT product_id,locale,fields FROM fv_catalog_texts WHERE channel_id='' AND state='approved'") as $text){
        $title=fv_cat_decode($text['fields'])['title']??null;
        if(is_string($title)&&trim($title)!=='')$approved[$text['product_id']][$text['locale']]=$title;
    }
    foreach($db->query('SELECT m.id,m.summary,m.active,l.state lifecycle_state FROM fv_catalog_master m LEFT JOIN fv_catalog_lifecycle l ON l.product_id=m.id') as $row){
        $p=fv_cat_decode($row['summary']);$source=(string)($p['name']??'');$id=$row['id'];
        $names=$approved[$id]??[];$name=$names[$p['source_locale']??'']??$source;
        $masters[$id]=['id'=>$id,'name'=>$name,'status'=>($row['lifecycle_state']??'')==='trashed'?'trashed':((int)$row['active']===1?'available':'source_missing')];
        foreach([$source,...array_values($names)] as $candidate){
            $normalized=$fold($candidate);
            $score=$normalized===$query?100:(str_starts_with($normalized,$query)?65:(str_contains($normalized,$query)?35:0));
            if($score>($matches[$id][0]??0))$matches[$id]=[$score,'name','','',''];
        }
    }
    foreach($db->query('SELECT product_id,summary FROM fv_catalog_units') as $row){
        $id=$row['product_id'];if(!isset($masters[$id]))continue;
        $unit=fv_cat_decode($row['summary']);
        $sku=(string)($unit['sku']??'');$gtin=(string)($unit['gtin']??'');
        $score=0;$kind='';
        if($gtin!==''&&$gtin===$needle){$score=140;$kind='gtin';}
        elseif($sku!==''&&$fold($sku)===$query){$score=130;$kind='sku';}
        elseif($sku!==''&&str_contains($fold($sku),$query)){$score=55;$kind='sku';}
        $label=implode(' · ',array_values(array_filter(array_map(static fn($a)=>is_array($a)?(string)($a['option']??''):'',(array)($unit['attributes']??[])))));
        if($score>($matches[$id][0]??0))$matches[$id]=[$score,$kind,$sku,$gtin,$label];
    }
    $out=[];
    foreach($matches as $id=>$v)$out[]=[...$masters[$id],'matched_by'=>$v[1],'sku'=>$v[2],'gtin'=>$v[3],'variant'=>$v[4],'score'=>$v[0]];
    usort($out,static fn($a,$b)=>[$b['score'],$a['name'],$a['id']]<=>[$a['score'],$b['name'],$b['id']]);
    // Strip internal ranking score, return only the top candidates with a truthful total.
    $total=count($out);$out=array_slice($out,0,10);
    foreach($out as &$entry)unset($entry['score']);unset($entry);
    return ['total'=>$total,'rows'=>$out];
}
function fv_cat_list(PDO $db):array{
    $plans=[];foreach($db->query('SELECT product_id,channels FROM fv_catalog_plans') as $r)$plans[$r['product_id']]=fv_cat_decode($r['channels']);
    $stock=[];foreach($db->query('SELECT u.product_id,COUNT(*) n,COUNT(s.quantity) known,SUM(s.quantity) qty FROM fv_catalog_units u LEFT JOIN fv_catalog_stock s ON s.unit_id=u.id WHERE u.active=1 GROUP BY u.product_id') as $r)$stock[$r['product_id']]=((int)$r['known']===(int)$r['n'])?(int)$r['qty']:null;
    $out=[];foreach($db->query('SELECT m.*,'.fv_cat_lifecycle_fields().' FROM fv_catalog_master m LEFT JOIN fv_catalog_lifecycle l ON l.product_id=m.id WHERE '.fv_cat_usable_sql().' ORDER BY m.id') as $r){
        $m=fv_cat_decode($r['summary']);$m['channels']=$plans[$r['id']]??['finalvit'];$m['stock']=$stock[$r['id']]??null;$m['observed_at']=$r['updated_at'];
        $m['lifecycle']=fv_cat_lifecycle_data($db,$r);$m['lifecycle_revision']=$m['lifecycle']['revision'];$out[]=$m;
    }
    return $out;
}
function fv_cat_trash_list(PDO $db):array{
    $out=[];
    foreach($db->query("SELECT m.*,".fv_cat_lifecycle_fields()." FROM fv_catalog_master m JOIN fv_catalog_lifecycle l ON l.product_id=m.id AND l.state='trashed' ORDER BY l.changed_at DESC,m.id") as $r){
        $m=fv_cat_decode($r['summary']);$m['lifecycle']=fv_cat_lifecycle_data($db,$r);$m['lifecycle_revision']=$m['lifecycle']['revision'];$m['trashed_at']=$m['lifecycle']['changed_at'];$m['source_active']=(bool)$r['active'];$out[]=$m;
    }
    // Keep source thumbnails. Active media/stock enrichment would reopen a trashed detail.
    return $out;
}
function fv_cat_detail(PDO $db,string $id):array{
    fv_cat_assert_usable($db,$id);
    $r=fv_cat_query($db,'SELECT m.*,'.fv_cat_lifecycle_fields().' FROM fv_catalog_master m LEFT JOIN fv_catalog_lifecycle l ON l.product_id=m.id WHERE m.id=? AND '.fv_cat_usable_sql(),[$id])->fetch(PDO::FETCH_ASSOC);
    if(!$r)throw new InvalidArgumentException('catalog_product');
    $product=fv_cat_decode($r['summary']);$product['lifecycle']=fv_cat_lifecycle_data($db,$r);$product['lifecycle_revision']=$product['lifecycle']['revision'];
    $units=[];foreach(fv_cat_query($db,'SELECT u.id,u.summary,s.quantity,s.updated_at FROM fv_catalog_units u LEFT JOIN fv_catalog_stock s ON s.unit_id=u.id WHERE u.product_id=? AND u.active=1 ORDER BY u.id',[$id]) as $u){
        $m=fv_cat_decode($u['summary']);$m['stock']=$u['quantity']===null?null:(int)$u['quantity'];$m['stock_updated_at']=$u['updated_at'];$units[]=$m;
    }
    $records=[];foreach(fv_cat_query($db,'SELECT source_id,unit_id,locale,kind,payload,active,observed_at FROM fv_catalog_records WHERE product_id=? ORDER BY kind,source_id',[$id]) as $p){$p['payload']=fv_cat_decode($p['payload']);$p['source_id']=(int)$p['source_id'];$p['active']=(bool)$p['active'];$records[]=$p;}
    $texts=[];foreach(fv_cat_query($db,'SELECT channel_id,locale,fields,state,source_hash,updated_at FROM fv_catalog_texts WHERE product_id=?',[$id]) as $t){$t['fields']=fv_cat_decode($t['fields']);$texts[]=$t;}
    return ['product'=>$product,'units'=>$units,'records'=>$records,'channels'=>fv_cat_plans($db,$id),'texts'=>$texts];
}
