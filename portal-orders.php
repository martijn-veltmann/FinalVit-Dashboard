<?php
declare(strict_types=1);
require_once __DIR__.'/portal-connection-status.php';
// Provider-neutral read-only order model. The optional private cache stores only normalized fields.
// WooCommerce adapter is deliberately bound to the known FinalVit endpoint, not arbitrary URLs.
const FV_WOO_BASE='https://finalvit.com/wp-json/wc/v3/orders';
const FV_ORDER_PAGE_SIZE=25;
const FV_ORDER_STATUSES=['awaiting_payment'=>'pending','processing'=>'processing','on_hold'=>'on-hold','completed'=>'completed','cancelled'=>'cancelled','refunded'=>'refunded','failed'=>'failed'];
const FV_ORDER_LIST_FIELDS='id,number,status,currency,date_created_gmt,date_modified_gmt,total,billing.first_name,billing.last_name,billing.country,shipping.country,meta_data,customer_id';
// WooCommerce's order controller only prepares these collection fields when their parent is requested.
// Request complete collections and whitelist their normalized fields before replying to the portal.
const FV_ORDER_DETAIL_FIELDS=FV_ORDER_LIST_FIELDS.',payment_method_title,shipping_lines,line_items,discount_total,shipping_total,total_tax,refunds';
final class FVOrderException extends RuntimeException {}
function fv_woo_admin(array $actor):void{
    if(($actor['role']??'')!=='admin'||(int)($actor['must_change']??1)!==0)throw new FVOrderException('Alleen beheerders kunnen deze koppeling beheren.');
}
function fv_woo_keys(string $key,string $secret):array{
    $key=trim($key);$secret=trim($secret);
    if(!preg_match('/^ck_[a-f0-9]{40}$/D',$key)||!preg_match('/^cs_[a-f0-9]{40}$/D',$secret))throw new InvalidArgumentException('Gebruik de Consumer Key en Consumer Secret van WooCommerce.');
    return ['key'=>$key,'secret'=>$secret];
}
function fv_woo_path(string $dir):string{return $dir.'/holomed-woocommerce-finalvit.json';}
function fv_woo_read(string $dir):?array{
    $f=fv_woo_path($dir);
    if(is_link($f))throw new FVOrderException('WooCommerce-configuratie niet beschikbaar.');
    if(!file_exists($f))return null;
    if(!is_file($f)||!is_readable($f)||filesize($f)>4096)throw new FVOrderException('WooCommerce-configuratie niet beschikbaar.');
    $c=json_decode((string)file_get_contents($f),true,8,JSON_THROW_ON_ERROR);
    if(!is_array($c)||($c['version']??null)!==1||!is_string($c['key']??null)||!is_string($c['secret']??null)||!is_string($c['tested_at']??null))throw new FVOrderException('WooCommerce-configuratie niet beschikbaar.');
    fv_woo_keys($c['key'],$c['secret']);return $c;
}
function fv_woo_status(?array $c):array{
    return ['channel_id'=>'finalvit','source'=>'woocommerce','configured'=>$c!==null,'tested_at'=>$c['tested_at']??null];
}
function fv_woo_lock(string $dir,callable $fn):mixed{
    $lock=$dir.'/holomed-woocommerce-finalvit.lock';
    if(is_link($lock))throw new FVOrderException('Privéopslag niet beschikbaar.');
    $fp=fopen($lock,'c+');if(!$fp)throw new FVOrderException('Privéopslag niet beschikbaar.');
    try{
        if(!chmod($lock,0600)||!flock($fp,LOCK_EX))throw new FVOrderException('Privéopslag niet beschikbaar.');
        return $fn();
    }finally{flock($fp,LOCK_UN);fclose($fp);}
}
function fv_woo_write_locked(string $dir,array $c):void{
    $file=fv_woo_path($dir);if(is_link($file))throw new FVOrderException('Privéopslag niet beschikbaar.');
    $tmp=tempnam($dir,'.fv-woo-');if(!$tmp||dirname($tmp)!==$dir)throw new FVOrderException('Privéopslag niet beschikbaar.');
    try{
        if(!chmod($tmp,0600)||file_put_contents($tmp,json_encode($c,JSON_THROW_ON_ERROR))===false||!rename($tmp,$file))throw new FVOrderException('Koppeling opslaan mislukt.');
    }finally{if(is_file($tmp))@unlink($tmp);}
}
function fv_woo_write(string $dir,array $c):void{
    fv_woo_lock($dir,static fn()=>fv_woo_write_locked($dir,$c));
}
// Fixed host, fixed GET routes, TLS verification, no redirects and no credentials in URLs.
function fv_woo_http(array $credentials,?int $id,array $query):array{
    $keys=fv_woo_keys($credentials['key'],$credentials['secret']);
    if($id!==null&&$id<1)throw new InvalidArgumentException('Ongeldig ordernummer.');
    if(!function_exists('curl_init'))throw new FVOrderException('PHP cURL ontbreekt.');
    $url=FV_WOO_BASE.($id===null?'':'/'.$id).'?'.http_build_query($query,'','&',PHP_QUERY_RFC3986);
    $out='';$headers=[];$c=curl_init($url);
    curl_setopt_array($c,[CURLOPT_HTTPGET=>true,CURLOPT_HTTPAUTH=>CURLAUTH_BASIC,CURLOPT_USERPWD=>$keys['key'].':'.$keys['secret'],CURLOPT_HTTPHEADER=>['Accept: application/json'],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_ENCODING=>'',CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$out){if(strlen($out)+strlen($chunk)>3000000)return 0;$out.=$chunk;return strlen($chunk);},CURLOPT_HEADERFUNCTION=>static function($ch,$line)use(&$headers){if(preg_match('/^HTTP\/[0-9.]+\s+\d{3}/i',$line))$headers=[];if(preg_match('/^(x-wp-total|x-wp-totalpages):\s*(\d{1,10})\s*$/i',$line,$m))$headers[strtolower($m[1])]=(int)$m[2];return strlen($line);}]);
    $ok=curl_exec($c);$status=(int)curl_getinfo($c,CURLINFO_RESPONSE_CODE);$errno=curl_errno($c);curl_close($c);
    if($ok===false)throw new FVOrderException('WooCommerce is tijdelijk niet bereikbaar. Probeer opnieuw.',-$errno);
    if(in_array($status,[401,403],true))throw new FVOrderException('WooCommerce weigert toegang (HTTP '.$status.'). Controleer de Consumer Key, Consumer Secret en leesrechten. Bij een geldige sleutel kan de server de Authorization-header blokkeren.',$status);
    if($status===404)throw new FVOrderException('De bestelling of WooCommerce REST API is niet beschikbaar.');
    if($status===400)throw new FVOrderException('WooCommerce accepteert deze selectie niet. Ga terug naar de eerste pagina en probeer opnieuw.');
    if($status>=300&&$status<400)throw new FVOrderException('WooCommerce verwijst door (HTTP '.$status.'). De veilige koppeling volgt geen redirects; controleer de REST API-route.');
    if($status!==200)throw new FVOrderException('WooCommerce geeft geen bruikbaar antwoord (HTTP '.$status.'). Probeer opnieuw.',$status);
    try{$data=json_decode($out,true,32,JSON_THROW_ON_ERROR);}catch(JsonException $e){throw new FVOrderException('WooCommerce geeft geen geldig JSON-antwoord.');}
    if(!is_array($data))throw new FVOrderException('WooCommerce geeft geen bruikbaar antwoord.');
    return ['data'=>$data,'total'=>$headers['x-wp-total']??null,'pages'=>$headers['x-wp-totalpages']??null];
}
function fv_woo_probe(array $credentials,callable $http):void{
    // Test only IDs, never download personal details just to test credentials.
    $r=$http($credentials,null,['context'=>'view','per_page'=>1,'page'=>1,'status'=>'any','_fields'=>'id']);
    if(!is_array($r['data']??null)||!array_is_list($r['data'])||count($r['data'])>1||($r['data']&&(!is_int($r['data'][0]['id']??null)||$r['data'][0]['id']<1)))throw new FVOrderException('WooCommerce geeft geen geldige orderlijst.');
}
function fv_woo_configure(string $dir,array $actor,string $key,string $secret,?callable $http=null):void{
    fv_woo_admin($actor);$c=fv_woo_keys($key,$secret);
    fv_woo_probe($c,$http??'fv_woo_http');
    fv_woo_write($dir,['version'=>1,...$c,'tested_at'=>gmdate('c')]);
    if(function_exists('fv_order_purge_cache'))fv_order_purge_cache($dir);
}
function fv_woo_test_connection(string $dir,array $actor,?callable $http=null):void{
    fv_woo_admin($actor);
    fv_woo_lock($dir,static function()use($dir,$http){
        $c=fv_woo_read($dir);
        if(!$c)throw new InvalidArgumentException('Koppel eerst WooCommerce.');
        try{
            fv_woo_probe($c,$http??'fv_woo_http');
            $c['tested_at']=gmdate('c');
            $c['check']=fv_connection_attempt([],'success');
        }catch(FVOrderException $e){
            $c['check']=fv_connection_attempt(['last_success_at'=>$c['tested_at']],'error',$e->getMessage());
        }
        fv_woo_write_locked($dir,$c);
    });
}
function fv_woo_disconnect(string $dir,array $actor):void{
    fv_woo_admin($actor);
    fv_woo_lock($dir,static function()use($dir){$f=fv_woo_path($dir);if(is_link($f)||(file_exists($f)&&!unlink($f)))throw new FVOrderException('Ontkoppelen mislukt.');});
    if(function_exists('fv_order_purge_cache'))fv_order_purge_cache($dir);
}
// Canonical fields shared by future order sources. Decimal money strings retain source precision.
function fv_order_text(mixed $v,int $max=250):string{
    if(!is_string($v)&&!is_int($v))return '';
    $s=trim(strip_tags((string)$v));return function_exists('mb_substr')?mb_substr($s,0,$max,'UTF-8'):substr($s,0,$max);
}
function fv_order_amount(mixed $v):?string{return is_string($v)&&preg_match('/^-?\d{1,16}(?:\.\d{1,8})?$/D',$v)?$v:null;}
function fv_order_date(mixed $v):?string{
    if(!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}$/D',$v))return null;
    $d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s',$v,new DateTimeZone('UTC'));
    return $d&&$d->format('Y-m-d\TH:i:s')===$v?$v.'Z':null;
}
function fv_order_attribution(array $r):array{
    $fields=['source_type'=>'','utm_source'=>'','utm_medium'=>'','utm_campaign'=>''];
    foreach(is_array($r['meta_data']??null)?$r['meta_data']:[] as $m){
        if(!is_array($m)||!is_string($m['key']??null)||!is_string($m['value']??null))continue;
        $key=preg_replace('/^_?wc_order_attribution_/','',$m['key']);
        if($key===$m['key']||!array_key_exists($key,$fields))continue;
        $v=fv_order_text($m['value'],100);
        if($v!==''&&preg_match('/^[\p{L}\p{N} ._()+\-]{1,100}$/u',$v))$fields[$key]=$v;
    }
    return ['type'=>$fields['source_type']?:null,'source'=>$fields['utm_source']?:null,'medium'=>$fields['utm_medium']?:null,'campaign'=>$fields['utm_campaign']?:null];
}
function fv_order_thumbnail(mixed $v):?string{
    if(!is_string($v)||strlen($v)>1000||preg_match('/[\x00-\x20\x7f]/',$v))return null;
    $p=parse_url($v);
    if(!is_array($p)||($p['scheme']??'')!=='https'||($p['host']??'')!=='finalvit.com'||isset($p['user'])||isset($p['pass'])||isset($p['port'])||isset($p['query'])||isset($p['fragment']))return null;
    $path=$p['path']??'';
    return preg_match('~^/wp-content/uploads/[A-Za-z0-9_/%.\-]+\.(?:jpe?g|png|webp|avif|gif)$~iD',$path)&&!str_contains(rawurldecode($path),'..')?$v:null;
}
function fv_woo_normalize(array $r,bool $detail=false):array{
    if(!is_int($r['id']??null)||$r['id']<1)throw new FVOrderException('WooCommerce geeft een ongeldige order.');
    $sourceStatus=fv_order_text($r['status']??'',50);
    $status=array_search($sourceStatus,FV_ORDER_STATUSES,true);
    $currency=is_string($r['currency']??null)&&preg_match('/^[A-Z]{3}$/D',$r['currency'])?$r['currency']:null;
    $billing=is_array($r['billing']??null)?$r['billing']:[];
    $shipping=is_array($r['shipping']??null)?$r['shipping']:[];
    $country='';
    foreach([$shipping['country']??null,$billing['country']??null] as $cc){if(is_string($cc)&&preg_match('/^[A-Z]{2}$/D',$cc)){$country=$cc;break;}}
    $o=['id'=>'finalvit:woocommerce:'.$r['id'],'channel_id'=>'finalvit','source'=>'woocommerce','source_order_id'=>(string)$r['id'],'reference'=>fv_order_text($r['number']??$r['id'],80)?:((string)$r['id']),'status'=>$status===false?'other':$status,'source_status'=>$sourceStatus,'created_at'=>fv_order_date($r['date_created_gmt']??null),'updated_at'=>fv_order_date($r['date_modified_gmt']??null),'currency'=>$currency,'total'=>fv_order_amount($r['total']??null),'customer_display'=>trim(fv_order_text($billing['first_name']??'',100).' '.fv_order_text($billing['last_name']??'',100)),'country'=>$country,'billing_country'=>is_string($billing['country']??null)&&preg_match('/^[A-Z]{2}$/D',$billing['country'])?$billing['country']:null,'attribution'=>fv_order_attribution($r),'checkout_type'=>is_int($r['customer_id']??null)?($r['customer_id']>0?'account':'guest'):'unknown'];
    if(!$detail)return $o;
    $o['payment_method']=fv_order_text($r['payment_method_title']??'');
    $o['shipping_methods']=[];
    foreach(is_array($r['shipping_lines']??null)?$r['shipping_lines']:[] as $l)if(is_array($l))$o['shipping_methods'][]=fv_order_text($l['method_title']??'');
    foreach(['shipping_total','discount_total','total_tax'] as $k)$o[$k]=fv_order_amount($r[$k]??null);
    $o['items']=[];
    foreach(is_array($r['line_items']??null)?$r['line_items']:[] as $l){
        if(!is_array($l))continue;
        $o['items'][]=['name'=>fv_order_text($l['name']??'',500),'sku'=>fv_order_text($l['sku']??'',100),'source_product_id'=>is_int($l['product_id']??null)?(string)$l['product_id']:null,'source_variant_id'=>is_int($l['variation_id']??null)&&$l['variation_id']>0?(string)$l['variation_id']:null,'quantity'=>is_int($l['quantity']??null)?$l['quantity']:null,'total'=>fv_order_amount($l['total']??null),'tax'=>fv_order_amount($l['total_tax']??null),'thumbnail'=>fv_order_thumbnail($l['image']['src']??null)];
    }
    $o['refunds']=[];
    foreach(is_array($r['refunds']??null)?$r['refunds']:[] as $l)if(is_array($l))$o['refunds'][]=['total'=>fv_order_amount($l['total']??null)];
    return $o;
}
function fv_order_list_query(array $input):array{
    $page=$input['page']??1;$status=$input['status']??'all';$search=$input['search']??'';
    if(!is_int($page)||$page<1||$page>100000||!is_string($status)||($status!=='all'&&!array_key_exists($status,FV_ORDER_STATUSES))||!is_string($search)||strlen($search)>160||preg_match('/[\x00-\x1f\x7f]/',$search))throw new InvalidArgumentException('Ongeldige orderselectie.');
    $q=['context'=>'view','page'=>$page,'per_page'=>FV_ORDER_PAGE_SIZE,'status'=>$status==='all'?'any':FV_ORDER_STATUSES[$status],'order'=>'desc','orderby'=>'date','_fields'=>FV_ORDER_LIST_FIELDS];
    if(trim($search)!=='')$q['search']=trim($search);
    return $q;
}
function fv_order_list(array $credentials,array $input,?callable $http=null):array{
    $q=fv_order_list_query($input);$http??='fv_woo_http';$r=$http($credentials,null,$q);
    if(!is_array($r['data']??null)||!array_is_list($r['data'])||count($r['data'])>FV_ORDER_PAGE_SIZE)throw new FVOrderException('WooCommerce geeft geen geldige orderlijst.');
    $orders=[];$seen=[];
    foreach($r['data'] as $row){
        if(!is_array($row))throw new FVOrderException('Ongeldige order in WooCommerce-antwoord.');
        $o=fv_woo_normalize($row);if(isset($seen[$o['id']]))throw new FVOrderException('WooCommerce geeft dubbele orders. Vernieuw de lijst.');
        $seen[$o['id']]=true;$orders[]=$o;
    }
    $total=is_int($r['total']??null)&&$r['total']>=0?$r['total']:null;
    $pages=is_int($r['pages']??null)&&$r['pages']>=0?$r['pages']:null;
    return ['orders'=>$orders,'page'=>$q['page'],'per_page'=>FV_ORDER_PAGE_SIZE,'total'=>$total,'total_pages'=>$pages,'has_next'=>$pages!==null?$q['page']<$pages:count($orders)===FV_ORDER_PAGE_SIZE,'fetched_at'=>gmdate('c')];
}
function fv_order_detail(array $credentials,string $id,?callable $http=null):array{
    if(!preg_match('/^finalvit:woocommerce:([1-9][0-9]{0,15})$/D',$id,$m))throw new InvalidArgumentException('Ongeldige orderreferentie.');
    $sourceId=(int)$m[1];$http??='fv_woo_http';
    $r=$http($credentials,$sourceId,['context'=>'view','_fields'=>FV_ORDER_DETAIL_FIELDS]);
    if(!is_array($r['data']??null)||($r['data']['id']??null)!==$sourceId)throw new FVOrderException('WooCommerce geeft een andere bestelling terug.');
    if(!isset($r['data']['line_items'])||!is_array($r['data']['line_items'])||!array_is_list($r['data']['line_items']))throw new FVOrderException('WooCommerce heeft de productregels van deze bestelling niet meegeleverd. Probeer opnieuw.');
    return fv_woo_normalize($r['data'],true);
}
