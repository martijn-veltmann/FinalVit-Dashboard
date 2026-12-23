<?php
declare(strict_types=1);
// Product media and SEO drafts. Imported source records remain immutable; nothing is published.
require_once __DIR__.'/portal-catalog-content.php';

function fv_media_schema(PDO $db):void{
    $db->exec("CREATE TABLE IF NOT EXISTS fv_media_source_attachments (source_id BIGINT UNSIGNED PRIMARY KEY, url VARCHAR(1000) CHARACTER SET ascii NOT NULL, alt_text TEXT NOT NULL, observed_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS fv_media_profiles (product_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, profile LONGTEXT NOT NULL, revision CHAR(64) CHARACTER SET ascii NOT NULL, updated_at DATETIME NOT NULL, updated_by BIGINT UNSIGNED NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS fv_media_versions (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, product_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, profile LONGTEXT NOT NULL, revision CHAR(64) CHARACTER SET ascii NOT NULL, updated_at DATETIME NOT NULL, updated_by BIGINT UNSIGNED NOT NULL, INDEX(product_id,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS fv_media_assets (product_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, id CHAR(66) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, filename VARCHAR(180) CHARACTER SET ascii NOT NULL, width INT UNSIGNED NOT NULL, height INT UNSIGNED NOT NULL, bytes INT UNSIGNED NOT NULL, content MEDIUMBLOB NOT NULL, created_at DATETIME NOT NULL, created_by BIGINT UNSIGNED NOT NULL, PRIMARY KEY(product_id,id)) ENGINE=InnoDB");
}
function fv_media_empty():array{return ['images'=>[],'alts'=>[],'seo'=>[]];}
function fv_media_profile(PDO $db,string $id):array{
    $r=fv_cat_query($db,'SELECT profile,revision FROM fv_media_profiles WHERE product_id=?',[$id])->fetch();
    return $r?['profile'=>fv_cat_decode($r['profile']),'revision'=>$r['revision']]:['profile'=>fv_media_empty(),'revision'=>null];
}
function fv_media_id(mixed $v):bool{return is_string($v)&&preg_match('/^[su]-[a-f0-9]{64}$/D',$v)===1;}
function fv_media_key(string $unit,string $channel,string $locale):string{return $unit.'|'.$channel.'|'.$locale;}
function fv_media_scope(array $d,array $registry,mixed $unit,mixed $channel,mixed $locale):array{
    if(!is_string($unit)||!is_string($channel)||!is_string($locale)||($unit!==''&&!in_array($unit,array_column($d['units'],'id'),true))||($channel!==''&&(!isset($registry[$channel])||($registry[$channel]['type']??'sales')!=='sales'||!in_array($channel,$d['channels'],true)))||($locale!==''&&!fv_cat_locale($locale)))throw new InvalidArgumentException('media_scope');
    if($channel!==''&&$locale!==''&&!empty($registry[$channel]['locales'])&&!in_array($locale,$registry[$channel]['locales'],true))throw new InvalidArgumentException('media_scope');
    return [$unit,$channel,$locale];
}
function fv_media_scopes(string $channel,string $locale):array{
    return array_values(array_unique(array_map(static fn($v)=>$v[0].'|'.$v[1],[[$channel,$locale],[$channel,''],['',$locale],['','']])));
}
function fv_media_source_asset(array &$assets,array &$attachments,mixed $raw,string $locale):?string{
    $url=fv_order_thumbnail(is_array($raw)?($raw['src']??$raw['url']??null):$raw);
    if($url===null)return null;
    $key='s-'.hash('sha256',$url);
    if(!isset($assets[$key]))$assets[$key]=['id'=>$key,'url'=>$url,'filename'=>rawurldecode(basename((string)parse_url($url,PHP_URL_PATH))),'source'=>'finalvit','width'=>null,'height'=>null,'bytes'=>null,'alt'=>[]];
    if(is_array($raw)){
        if(isset($raw['id'])&&(is_int($raw['id'])||is_string($raw['id']))&&preg_match('/^[0-9]+$/D',(string)$raw['id']))$attachments[(string)$raw['id']][$key]=true;
        if(fv_cat_locale($locale)&&is_string($raw['alt']??null)&&!isset($assets[$key]['alt'][$locale]))$assets[$key]['alt'][$locale]=fv_cat_text_plain($raw['alt']);
    }
    return $key;
}
function fv_media_refs(mixed $value,array &$assets,array &$attachments,string $locale,int $depth=0):array{
    if($depth>3)return [[],true];
    $id=fv_media_source_asset($assets,$attachments,$value,$locale);
    if($id!==null)return [[$id],false];
    if($value===null||$value===''||$value===false||$value===0||$value==='0'||$value===[])return [[],false];
    if(is_int($value)||is_string($value)&&ctype_digit($value)){
        $matches=array_keys($attachments[(string)$value]??[]);
        return count($matches)===1?[[$matches[0]],false]:[[],true];
    }
    if(is_array($value)){
        if(isset($value['id']))return fv_media_refs($value['id'],$assets,$attachments,$locale,$depth+1);
        if(isset($value['ID']))return fv_media_refs($value['ID'],$assets,$attachments,$locale,$depth+1);
        if(isset($value['url'])||isset($value['src']))return [[],true];
        if(!array_is_list($value))return [[],true];
        $out=[];$unresolved=false;
        foreach(array_slice($value,0,100) as $v){[$ids,$bad]=fv_media_refs($v,$assets,$attachments,$locale,$depth+1);$out=array_merge($out,$ids);$unresolved=$unresolved||$bad;}
        return [array_values(array_unique($out)),$unresolved||count($value)>100];
    }
    return [[],true];
}
function fv_media_attachment_ids(mixed $v,int $depth=0):array{
    if($depth>3)return [];
    if((is_string($v)||is_int($v))&&preg_match('/^[1-9][0-9]{0,11}$/D',(string)$v))return [(int)$v];
    if(!is_array($v))return [];
    if(isset($v['id'])||isset($v['ID']))return fv_media_attachment_ids($v['id']??$v['ID'],$depth+1);
    $out=[];if(array_is_list($v))foreach(array_slice($v,0,100) as $item)$out=array_merge($out,fv_media_attachment_ids($item,$depth+1));
    return array_values(array_unique($out));
}
function fv_media_record_ids(array $payload):array{
    $out=[];
    foreach(['gallery_images','gallery_image_ids'] as $k)$out=array_merge($out,fv_media_attachment_ids($payload[$k]??null));
    $out=array_merge($out,fv_media_attachment_ids(fv_cat_meta($payload,'google_feed_image')));
    return array_values(array_unique($out));
}
function fv_media_detail_ids(array $detail):array{
    $ids=[];foreach($detail['records'] as $r)if($r['active'])$ids=array_merge($ids,fv_media_record_ids($r['payload']));
    return array_values(array_unique($ids));
}
function fv_media_cached(PDO $db,array $detail):array{
    $ids=fv_media_detail_ids($detail);if(!$ids)return [];
    $ids=array_slice($ids,0,500);$out=[];
    foreach(fv_cat_query($db,'SELECT source_id,url,alt_text FROM fv_media_source_attachments WHERE source_id IN ('.implode(',',array_fill(0,count($ids),'?')).')',$ids) as $r)$out[(int)$r['source_id']]=['id'=>(int)$r['source_id'],'src'=>$r['url']];
    return $out;
}
function fv_media_source_for(PDO $db,array $detail):array{return fv_media_source($detail,fv_media_cached($db,$detail));}
function fv_media_refresh_source(PDO $db,array $actor,array $detail):array{
    fv_cat_admin($actor);
    $id=$detail['product']['id']??null;if(!fv_cat_id($id))throw new InvalidArgumentException('media_product');
    fv_cat_assert_usable($db,$id);
    $ids=array_slice(fv_media_detail_ids($detail),0,100);
    if(!$ids)return ['requested'=>0,'resolved'=>0];
    // Fixed public WordPress route and product-derived attachment IDs only. No credentials, redirects or arbitrary URL input.
    $url='https://finalvit.com/wp-json/wp/v2/media?'.http_build_query(['include'=>implode(',',$ids),'per_page'=>count($ids),'_fields'=>'id,source_url,alt_text'],'','&',PHP_QUERY_RFC3986);
    $body='';$c=curl_init($url);
    curl_setopt_array($c,[CURLOPT_HTTPGET=>true,CURLOPT_HTTPHEADER=>['Accept: application/json'],CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>1000000)return 0;$body.=$chunk;return strlen($chunk);}]);
    $ok=curl_exec($c);$status=(int)curl_getinfo($c,CURLINFO_RESPONSE_CODE);curl_close($c);
    if($ok===false||$status!==200)throw new RuntimeException('media_source_unavailable');
    $rows=json_decode($body,true,16,JSON_THROW_ON_ERROR);
    if(!is_array($rows)||!array_is_list($rows))throw new RuntimeException('media_source_unavailable');
    $resolved=0;$db->beginTransaction();
    try{
        // Do not keep a catalogue lock during HTTP; recheck after it before cache writes.
        if(!fv_cat_query($db,'SELECT id FROM fv_catalog_master WHERE id=? AND active=1 FOR UPDATE',[$id])->fetchColumn())throw new InvalidArgumentException('media_product');
        fv_cat_assert_usable($db,$id);
        foreach($rows as $r){
            if(!is_array($r)||!is_int($r['id']??null)||!in_array($r['id'],$ids,true))continue;
            $safe=fv_order_thumbnail($r['source_url']??null);if($safe===null)continue;
            $alt=fv_cat_text_plain($r['alt_text']??'');if(strlen($alt)>1500)$alt='';
            fv_cat_query($db,'INSERT INTO fv_media_source_attachments(source_id,url,alt_text,observed_at) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE url=VALUES(url),alt_text=VALUES(alt_text),observed_at=VALUES(observed_at)',[$r['id'],$safe,$alt,fv_cat_now()]);$resolved++;
        }
        $db->commit();return ['requested'=>count($ids),'resolved'=>$resolved];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}

function fv_media_source(array $detail,array $cached=[]):array{
    $assets=[];$attachments=[];$records=[];
    foreach($detail['records'] as $r){
        if(!$r['active'])continue;$p=$r['payload'];$locale=$r['locale'];
        foreach(['images','gallery_images'] as $key){
            $values=$p[$key]??[];
            if(is_array($values))foreach(array_slice($values,0,100) as $v)fv_media_source_asset($assets,$attachments,$v,$locale);
        }
        fv_media_source_asset($assets,$attachments,$p['image']??null,$locale);
        fv_media_source_asset($assets,$attachments,fv_cat_meta($p,'google_feed_image'),$locale);
        foreach(fv_media_record_ids($p) as $attachmentId)if(isset($cached[$attachmentId]))fv_media_source_asset($assets,$attachments,$cached[$attachmentId],$locale);
        $records[]=$r;
    }
    $byUnit=[];$warnings=[];
    foreach($records as $r){
        $p=$r['payload'];$loc=$r['locale'];$unit=$r['kind']==='variation'?($r['unit_id']??''):'';
        if($r['kind']==='variation'&&$unit==='')continue;
        [$images,$bad]=fv_media_refs($p['images']??[],$assets,$attachments,$loc);
        [$one,$badOne]=fv_media_refs($p['image']??null,$assets,$attachments,$loc);
        [$extra,$badExtra]=fv_media_refs($p['gallery_images']??[],$assets,$attachments,$loc);
        [$ids,$badIds]=fv_media_refs($p['gallery_image_ids']??[],$assets,$attachments,$loc);
        $main=$images[0]??$one[0]??null;
        $gallery=array_values(array_diff(array_unique(array_merge(array_slice($images,1),$extra,$ids)),[$main]));
        $googleRaw=fv_cat_meta($p,'google_feed_image');
        [$google,$badGoogle]=fv_media_refs($googleRaw,$assets,$attachments,$loc);
        // Keep ambiguous source records visible; never combine two unrelated galleries.
        if(isset($byUnit[$unit][$loc])){$warnings[]='duplicate_source_language';continue;}
        $byUnit[$unit][$loc]=['main'=>$main,'gallery'=>$gallery,'google'=>$google[0]??null,'google_unresolved'=>$badGoogle||count($google)>1,'payload'=>$p];
        if($bad||$badOne||$badExtra||$badIds)$warnings[]='source_gallery_unresolved';
    }
    return ['assets'=>$assets,'records'=>$byUnit,'attachment_ids'=>array_keys($attachments),'warnings'=>array_values(array_unique($warnings))];
}
function fv_media_uploads(PDO $db,string $id):array{
    $out=[];
    foreach(fv_cat_query($db,'SELECT id,filename,width,height,bytes FROM fv_media_assets WHERE product_id=? ORDER BY created_at,id',[$id]) as $r){
        $r['url']='media.php?product='.rawurlencode($id).'&asset='.rawurlencode($r['id']);$r['source']='holomed';$r['alt']=[];$out[$r['id']]=$r;
    }
    return $out;
}
function fv_media_record(array $source,string $unit,string $locale,string $canonical):array{
    $rows=$source['records'][$unit]??[];
    return ($rows[$locale]??$rows[$canonical]??reset($rows))?:[];
}
function fv_media_resolve(array $source,array $profile,array $assets,string $unit,string $channel,string $locale,string $canonical):array{
    $warnings=$source['warnings'];
    $local=$locale===''?$canonical:$locale;
    $levels=$unit!==''?[$unit,'']:[''];
    $out=['main'=>null,'gallery'=>[],'google'=>null,'main_origin'=>'missing','gallery_origin'=>'missing','google_origin'=>'website'];
    foreach(['main','gallery','google'] as $field){
        $found=false;
        foreach($field==='google'&&$unit!==''?[$unit]:$levels as $u){
            foreach(fv_media_scopes($channel,$locale) as $key){
                $rule=$profile['images'][$u.'|'.$key]??[];
                if(!array_key_exists($field,$rule)||$rule[$field]===null)continue;
                $v=$rule[$field];
                if($field==='main'&&$v==='none'){$out['main_origin']='removed';$found=true;break 2;}
                if($field==='main'&&$v==='product'&&$u!=='')continue 2;
                if($field==='google'&&$v==='website'){$out['google_origin']='website';$found=true;break 2;}
                if($field==='gallery'){
                    $valid=array_values(array_filter($v,static fn($id)=>isset($assets[$id])));
                    if(count($valid)!==count($v))$warnings[]='saved_asset_missing';
                    $out[$field]=$valid;$out[$field.'_origin']=($unit!==''&&$u==='')?'product':'override';$found=true;break 2;
                }
                if(!isset($assets[$v])){$warnings[]='saved_asset_missing';continue;}
                $out[$field]=$v;$out[$field.'_origin']=($unit!==''&&$u==='')?'product':'override';$found=true;break 2;
            }
            $records=$source['records'][$u]??[];
            foreach(array_values(array_unique([$local,$canonical,...array_keys($records)])) as $lang){
                $r=$records[$lang]??[];
                if($field==='google'&&($r['google_unresolved']??false))$warnings[]='source_google_unresolved';
                $v=$r[$field]??null;
                if($field==='google'&&is_string($v)&&$v===($r['main']??null)){$out['google_origin']='website';$found=true;break 2;}
                if($field==='gallery'&&is_array($v)&&count($v)>0){$out[$field]=$v;$out[$field.'_origin']=($unit!==''&&$u==='')?'product':'imported';$found=true;break 2;}
                if($field!=='gallery'&&is_string($v)&&isset($assets[$v])){$out[$field]=$v;$out[$field.'_origin']=($unit!==''&&$u==='')?'product':'imported';$found=true;break 2;}
            }
        }
        if($field==='google'&&(!$found||$out['google']===null))$out['google']=$out['main'];
    }
    $out['gallery']=array_values(array_diff($out['gallery'],[$out['main']]));
    $out['warnings']=array_values(array_unique($warnings));
    return $out;
}
function fv_media_seo_limits():array{return ['focus_keyword'=>600,'slug'=>300,'shopping_title'=>600,'shopping_description'=>16000];}
function fv_media_meta_plain(array $payload,array $keys):string{
    foreach($keys as $k){$v=fv_cat_text_plain(fv_cat_meta($payload,$k));if($v!=='')return $v;}
    return '';
}
function fv_media_seo(array $detail,array $source,array $profile,string $unit,string $channel,string $locale,array $registry):array{
    $locale=$locale?:$detail['product']['source_locale'];
    if(!fv_cat_locale($locale))return ['fields'=>array_fill_keys(array_keys(fv_media_seo_limits()),''),'meta'=>['seo_title'=>'','seo_description'=>''],'status'=>'missing'];
    $ctx=fv_cat_text_context($detail,$locale,$channel,$registry);
    // Imported metadata is language-specific; do not silently reuse another language.
    $p=$source['records'][''][$locale]['payload']??[];
    $v=$unit!==''?($source['records'][$unit][$locale]['payload']??[]):[];
    $fallback=static function(array $keys)use($v,$p):string{return fv_media_meta_plain($v,$keys)?:fv_media_meta_plain($p,$keys);};
    $base=['focus_keyword'=>fv_media_meta_plain($p,['_yoast_wpseo_focuskw']),'slug'=>fv_cat_text_plain($p['slug']??''),'shopping_title'=>$fallback(['feed_title','_woosea_title']),'shopping_description'=>$fallback(['feed_description','_woosea_description'])];
    if($base['shopping_title']==='')$base['shopping_title']=$ctx['fields']['title'];
    if($base['shopping_description']==='')$base['shopping_description']=$ctx['fields']['short_description']?:$ctx['fields']['description'];
    foreach(array_keys($base) as $k){
        $levels=$unit!==''&&str_starts_with($k,'shopping_')?[$unit,'']:[''];
        foreach($levels as $u){
            foreach(array_values(array_unique([$channel,''])) as $c){
                $value=$profile['seo'][fv_media_key($u,$c,$locale)][$k]??null;
                if($value!==null){$base[$k]=$value;break 2;}
            }
        }
    }
    return ['fields'=>$base,'meta'=>array_intersect_key($ctx['fields'],array_flip(['seo_title','seo_description'])),'status'=>$ctx['status'],'stale'=>$ctx['stale'],'needs_central'=>$ctx['needs_central']];
}
function fv_media_alt(array $asset,array $profile,string $channel,string $locale):string{
    if(!fv_cat_locale($locale))return '';
    foreach(array_values(array_unique([$channel,''])) as $c){$v=$profile['alts'][$asset['id'].'|'.$c.'|'.$locale]??null;if($v!==null)return $v;}
    return $asset['alt'][$locale]??'';
}
function fv_media_view(PDO $db,array $detail,array $registry,string $unit='',string $channel='',string $locale=''):array{
    fv_media_scope($detail,$registry,$unit,$channel,$locale);
    $id=$detail['product']['id'];$saved=fv_media_profile($db,$id);$profile=$saved['profile'];
    $source=fv_media_source_for($db,$detail);$assets=$source['assets']+fv_media_uploads($db,$id);
    $key=fv_media_key($unit,$channel,$locale);$seoLocale=$locale?:$detail['product']['source_locale'];
    $required=$channel!==''?($registry[$channel]['locales']??[]):[];if($required&&!in_array($seoLocale,$required,true))$seoLocale=$required[0];
    $actual=fv_media_resolve($source,$profile,$assets,$unit,$channel,$locale,$detail['product']['source_locale']);
    $variants=[];if($unit===''&&($detail['product']['type']??'')==='variable')foreach($detail['units'] as $u){$uid=$u['id'];$variants[]=['unit'=>$uid,'effective'=>fv_media_resolve($source,$profile,$assets,$uid,$channel,$locale,$detail['product']['source_locale']),'rule'=>$profile['images'][fv_media_key($uid,$channel,$locale)]??['main'=>null,'gallery'=>null,'google'=>null]];}
    $seo=fv_media_seo($detail,$source,$profile,$unit,$channel,$seoLocale,$registry);
    foreach($assets as &$a){$a['effective_alt']=fv_media_alt($a,$profile,$channel,$seoLocale);$a['own_alt']=$profile['alts'][$a['id'].'|'.$channel.'|'.$seoLocale]??null;}unset($a);
    $overview=fv_cat_content_overview($detail,$registry);
    $channels=[];foreach($detail['channels'] as $c)if(isset($registry[$c])&&($registry[$c]['type']??'sales')==='sales')$channels[]=$registry[$c];
    return ['assets'=>array_values($assets),'unresolved_attachment_count'=>count(array_diff(fv_media_detail_ids($detail),$source['attachment_ids'])),'variant_views'=>$variants,'effective'=>$actual,'rule'=>$profile['images'][$key]??['main'=>null,'gallery'=>null,'google'=>null],'seo'=>$seo,'seo_rule'=>$profile['seo'][fv_media_key($unit,$channel,$seoLocale)]??array_fill_keys(array_keys(fv_media_seo_limits()),null),'revision'=>$saved['revision'],'source_locale'=>$detail['product']['source_locale'],'alt_locale'=>$seoLocale,'locales'=>$overview['available_locales'],'channels'=>$channels,'units'=>$detail['units'],'product'=>$detail['product'],'scope'=>['unit'=>$unit,'channel'=>$channel,'locale'=>$locale]];
}
function fv_media_string(mixed $v,int $limit):bool{return $v===null||is_string($v)&&strlen($v)<=$limit&&preg_match('//u',$v)===1&&!str_contains($v,"\0");}
function fv_media_save(PDO $db,array $actor,array $input,array $registry):array{
    fv_cat_admin($actor);
    $id=$input['id']??null;if(!fv_cat_id($id))throw new InvalidArgumentException('media_product');
    $db->beginTransaction();
    try{
        if(!fv_cat_query($db,'SELECT id FROM fv_catalog_master WHERE id=? AND active=1 FOR UPDATE',[$id])->fetchColumn())throw new InvalidArgumentException('media_product');
        fv_cat_assert_usable($db,$id);
        $detail=fv_cat_detail($db,$id);[$unit,$channel,$locale]=fv_media_scope($detail,$registry,$input['unit']??null,$input['channel']??null,$input['locale']??null);
        $saved=fv_media_profile($db,$id);
        if(!array_key_exists('revision',$input)||$saved['revision']!==$input['revision'])throw new RuntimeException('media_conflict');
        $profile=$saved['profile'];$assets=fv_media_source_for($db,$detail)['assets']+fv_media_uploads($db,$id);
        $action=$input['action']??null;$key=fv_media_key($unit,$channel,$locale);
        $exists=static fn($v)=>fv_media_id($v)&&isset($assets[$v]);
        if($action==='images_save'){
            $r=$input['rule']??null;if(!is_array($r)||count($r)!==3||!array_key_exists('main',$r)||!array_key_exists('gallery',$r)||!array_key_exists('google',$r))throw new InvalidArgumentException('media_rule');
            if($r['main']!==null&&$r['main']!=='none'&&!($unit!==''&&$r['main']==='product')&&!$exists($r['main'])||$r['google']!==null&&$r['google']!=='website'&&!$exists($r['google']))throw new InvalidArgumentException('media_asset');
            if($r['gallery']!==null&&(!is_array($r['gallery'])||!array_is_list($r['gallery'])||count($r['gallery'])>30||count(array_filter($r['gallery'],$exists))!==count($r['gallery'])||count(array_unique($r['gallery']))!==count($r['gallery'])))throw new InvalidArgumentException('media_gallery');
            if($r['main']===null&&$r['gallery']===null&&$r['google']===null)unset($profile['images'][$key]);else $profile['images'][$key]=$r;
        }elseif($action==='alt_save'){
            $asset=$input['asset']??null;$value=$input['value']??null;
            if($locale===''||!$exists($asset)||!array_key_exists('value',$input)||!fv_media_string($value,1500))throw new InvalidArgumentException('media_alt');
            $k=$asset.'|'.$channel.'|'.$locale;if($value===null)unset($profile['alts'][$k]);else $profile['alts'][$k]=trim($value);
        }elseif($action==='seo_save'){
            $f=$input['fields']??null;
            if($locale===''||!is_array($f)||count($f)!==count(fv_media_seo_limits()))throw new InvalidArgumentException('media_seo');
            $r=[];
            foreach(fv_media_seo_limits() as $k=>$max){
                if(!array_key_exists($k,$f)||!fv_media_string($f[$k],$max)||($unit!==''&&!str_starts_with($k,'shopping_')&&$f[$k]!==null))throw new InvalidArgumentException('media_seo');
                $value=$f[$k]===null?null:trim($f[$k]);
                if($k==='slug'&&$value!==null&&!preg_match('/^[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*$/uD',$value))throw new InvalidArgumentException('media_slug');
                if($value!==null)$r[$k]=$value;
            }
            if($r)$profile['seo'][$key]=$r;else unset($profile['seo'][$key]);
        }else throw new InvalidArgumentException('media_action');
        $json=fv_cat_json($profile);if(strlen($json)>500000)throw new InvalidArgumentException('media_limit');
        $revision=bin2hex(random_bytes(32));$args=[$id,$json,$revision,fv_cat_now(),(int)$actor['id']];
        fv_cat_query($db,'INSERT INTO fv_media_profiles(product_id,profile,revision,updated_at,updated_by) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE profile=VALUES(profile),revision=VALUES(revision),updated_at=VALUES(updated_at),updated_by=VALUES(updated_by)',$args);
        fv_cat_query($db,'INSERT INTO fv_media_versions(product_id,profile,revision,updated_at,updated_by) VALUES(?,?,?,?,?)',$args);
        $db->commit();return fv_media_view($db,$detail,$registry,$unit,$channel,$locale);
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fv_media_upload(PDO $db,array $actor,array $input):array{
    fv_cat_admin($actor);$id=$input['id']??null;$encoded=$input['data']??null;$name=$input['filename']??null;
    if(!fv_cat_id($id)||!is_string($encoded)||strlen($encoded)>5592408||!is_string($name)||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*\.webp$/D',$name)||strlen($name)>150)throw new InvalidArgumentException('media_upload');
    $data=base64_decode($encoded,true);
    if($data===false||strlen($data)<30||strlen($data)>4194304||substr($data,0,4)!=='RIFF'||substr($data,8,4)!=='WEBP'||unpack('V',substr($data,4,4))[1]!==strlen($data)-8)throw new InvalidArgumentException('media_upload');
    $size=@getimagesizefromstring($data);
    if(!$size||$size[2]!==IMAGETYPE_WEBP||$size[0]<1||$size[1]<1||$size[0]>3000||$size[1]>3000||$size[0]*$size[1]>9000000)throw new InvalidArgumentException('media_upload');
    $asset='u-'.hash('sha256',$data);
    $db->beginTransaction();
    try{
        if(!fv_cat_query($db,'SELECT id FROM fv_catalog_master WHERE id=? AND active=1 FOR UPDATE',[$id])->fetchColumn())throw new InvalidArgumentException('media_product');
        fv_cat_assert_usable($db,$id);
        if(fv_cat_query($db,'SELECT 1 FROM fv_media_assets WHERE product_id=? AND id=?',[$id,$asset])->fetchColumn()){$db->commit();return ['id'=>$asset,'duplicate'=>true];}
        $limits=fv_cat_query($db,'SELECT COUNT(*) n,COALESCE(SUM(bytes),0) bytes FROM fv_media_assets WHERE product_id=?',[$id])->fetch();
        if((int)$limits['n']>=80||(int)$limits['bytes']+strlen($data)>83886080)throw new InvalidArgumentException('media_limit');
        fv_cat_query($db,'INSERT INTO fv_media_assets(product_id,id,filename,width,height,bytes,content,created_at,created_by) VALUES(?,?,?,?,?,?,?,?,?)',[$id,$asset,$name,$size[0],$size[1],strlen($data),$data,fv_cat_now(),(int)$actor['id']]);
        $db->commit();return ['id'=>$asset,'duplicate'=>false];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fv_media_thumbnail(PDO $db,array $p,?array $saved=null):array{
    $saved=$saved??fv_media_profile($db,$p['id']);
    $key=fv_media_key('','','');
    if(!isset($saved['profile']['images'][$key]['main']))return $p;
    $source=fv_media_source_for($db,fv_cat_detail($db,$p['id']));$assets=$source['assets']+fv_media_uploads($db,$p['id']);
    $id=$saved['profile']['images'][$key]['main'];
    if($id==='none')$p['image']=null;elseif(isset($assets[$id]))$p['image']=$assets[$id]['url'];
    return $p;
}

function fv_media_list(PDO $db,array $products):array{
    $profiles=[];foreach($db->query('SELECT product_id,profile,revision FROM fv_media_profiles') as $r)$profiles[$r['product_id']]=['profile'=>fv_cat_decode($r['profile']),'revision'=>$r['revision']];
    $out=[];foreach($products as $p){
        try{if(isset($profiles[$p['id']]))$p=fv_media_thumbnail($db,$p,$profiles[$p['id']]);}
        catch(RuntimeException $e){if($e->getMessage()==='catalog_product_trashed')continue;throw $e;}
        $out[]=$p;
    }
    // A concurrent trash action must not make every other product disappear behind an error.
    return $out;
}
