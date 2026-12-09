<?php
declare(strict_types=1);
// Search Console read-only connector. Credentials remain outside webroot.
require_once __DIR__.'/portal-google.php';
function fv_gsc_page(string $url):bool{
    $p=parse_url($url);
    return is_array($p)&&($p['scheme']??'')==='https'&&in_array(strtolower($p['host']??''),['finalvit.com','www.finalvit.com'],true)&&!isset($p['user'])&&!isset($p['pass'])&&!isset($p['fragment'])&&(!isset($p['port'])||$p['port']===443)&&strlen($url)<=2048;
}
function fv_gsc_countries():array{
    return ['ALB'=>'AL','AND'=>'AD','ARM'=>'AM','AUT'=>'AT','AZE'=>'AZ','BIH'=>'BA','BEL'=>'BE','BGR'=>'BG','BLR'=>'BY','CHE'=>'CH','CYP'=>'CY','CZE'=>'CZ','DEU'=>'DE','DNK'=>'DK','EST'=>'EE','ESP'=>'ES','FIN'=>'FI','FRA'=>'FR','GBR'=>'GB','GEO'=>'GE','GRC'=>'GR','HRV'=>'HR','HUN'=>'HU','IRL'=>'IE','ISL'=>'IS','ITA'=>'IT','KAZ'=>'KZ','LIE'=>'LI','LTU'=>'LT','LUX'=>'LU','LVA'=>'LV','MCO'=>'MC','MDA'=>'MD','MNE'=>'ME','MKD'=>'MK','MLT'=>'MT','NLD'=>'NL','NOR'=>'NO','POL'=>'PL','PRT'=>'PT','ROU'=>'RO','SRB'=>'RS','RUS'=>'RU','SWE'=>'SE','SVN'=>'SI','SVK'=>'SK','SMR'=>'SM','TUR'=>'TR','UKR'=>'UA','VAT'=>'VA','XKX'=>'XK','XKS'=>'XK'];
}
function fv_gsc_period(int $days,?DateTimeImmutable $now=null):array{
    if(!in_array($days,[28,90],true))throw new InvalidArgumentException('Kies 28 of 90 dagen');
    $now=$now??new DateTimeImmutable('now',new DateTimeZone('America/Los_Angeles'));
    $end=$now->modify('-3 days');return ['start'=>$end->modify('-'.($days-1).' days')->format('Y-m-d'),'end'=>$end->format('Y-m-d'),'days'=>$days];
}
function fv_gsc_request_body(array $period,?string $page=null,?string $country=null,?string $query=null,int $offset=0,bool $trend=false):array{
    $body=['startDate'=>$period['start'],'endDate'=>$period['end'],'dimensions'=>$trend?['date']:($page===null?['page','country']:['query','country']),'type'=>'web','aggregationType'=>'auto','dataState'=>'final','rowLimit'=>5000,'startRow'=>$offset];
    $filters=[];
    if($page!==null){if(!fv_gsc_page($page))throw new InvalidArgumentException('Alleen FinalVit-landingspagina’s');$filters[]=['dimension'=>'page','operator'=>'equals','expression'=>$page];}
    if($country!==null){$code=array_search($country,fv_gsc_countries(),true);if($code===false)throw new InvalidArgumentException('Onbekend land');$filters[]=['dimension'=>'country','operator'=>'equals','expression'=>strtolower($code)];}
    if($query!==null&&$query!==''){if(strlen($query)>250)throw new InvalidArgumentException('Zoekterm te lang');$filters[]=['dimension'=>'query','operator'=>'contains','expression'=>$query];}
    if($filters)$body['dimensionFilterGroups']=[['groupType'=>'and','filters'=>$filters]];
    return $body;
}
function fv_gsc_config(string $dir):?array{
    $f=$dir.'/google-search-console.json';
    if(is_link($f)||!is_file($f)||!is_readable($f)||filesize($f)>32768)return null;
    $x=json_decode((string)file_get_contents($f),true);
    if(!is_array($x)||($x['type']??'')!=='service_account'||!is_string($x['client_email']??null)||!preg_match('/^[A-Za-z0-9._-]+@[A-Za-z0-9.-]+\.gserviceaccount\.com$/D',$x['client_email'])||!is_string($x['private_key']??null))return null;
    return $x;
}
function fv_gsc_property(string $dir):string{
    if($mapped=fv_google_gsc_property($dir))return $mapped;
    $file=$dir.'/google-search-console-property.txt';
    $v=!is_link($file)&&is_file($file)&&is_readable($file)?trim((string)file_get_contents($file,false,null,0,200)):'sc-domain:finalvit.com';
    if(!in_array($v,['sc-domain:finalvit.com','https://finalvit.com/','https://www.finalvit.com/'],true))throw new RuntimeException('Ongeldige Search Console-property');
    return $v;
}
function fv_gsc_http(string $url,array $headers,string $body):array{
    if(!function_exists('curl_init'))throw new RuntimeException('PHP cURL ontbreekt');
    // Callers supply fixed Google API endpoints only; no redirects.
    $ch=curl_init($url);$out='';
    curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>$headers,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>18,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_ENCODING=>'',CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$out){if(strlen($out)+strlen($chunk)>6000000)return 0;$out.=$chunk;return strlen($chunk);}]);
    $ok=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);$errno=curl_errno($ch);curl_close($ch);
    if($ok===false)throw new RuntimeException('Google niet bereikbaar (cURL '.$errno.')');
    if($status!==200)throw new RuntimeException('Google HTTP '.$status.($status===401||$status===403?' · controleer API, property en leesrechten':($status===429?' · quota bereikt':'')));
    $data=json_decode($out,true,32,JSON_THROW_ON_ERROR);
    if(!is_array($data))throw new RuntimeException('Onverwacht Google-antwoord');return $data;
}
function fv_gsc_b64(string $s):string{return rtrim(strtr(base64_encode($s),'+/','-_'),'=');}
function fv_gsc_token(array $config):string{
    if(!function_exists('openssl_sign'))throw new RuntimeException('PHP OpenSSL ontbreekt');
    $now=time();$header=fv_gsc_b64(json_encode(['alg'=>'RS256','typ'=>'JWT'],JSON_THROW_ON_ERROR));
    $claims=fv_gsc_b64(json_encode(['iss'=>$config['client_email'],'scope'=>'https://www.googleapis.com/auth/webmasters.readonly','aud'=>'https://oauth2.googleapis.com/token','iat'=>$now,'exp'=>$now+300],JSON_THROW_ON_ERROR));
    $sig='';if(!openssl_sign($header.'.'.$claims,$sig,$config['private_key'],OPENSSL_ALGO_SHA256))throw new RuntimeException('Google-sleutel kan niet worden gebruikt');
    $data=fv_gsc_http('https://oauth2.googleapis.com/token',['Content-Type: application/x-www-form-urlencoded','Accept: application/json'],http_build_query(['grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer','assertion'=>$header.'.'.$claims.'.'.fv_gsc_b64($sig)],'','&',PHP_QUERY_RFC3986));
    $token=$data['access_token']??'';if(!is_string($token)||$token===''||preg_match('/[\r\n]/',$token))throw new RuntimeException('Geen geldig Google-toegangstoken');return $token;
}
function fv_gsc_normalize(array $raw,bool $detail):array{
    $countries=fv_gsc_countries();$out=[];
    foreach($raw as $r){
        $keys=$r['keys']??[];$name=$keys[0]??null;$country=$countries[strtoupper((string)($keys[1]??''))]??null;
        if(!is_string($name)||$name===''||!$country||(!$detail&&!fv_gsc_page($name)))continue;
        $valid=true;foreach(['clicks','impressions','ctr','position'] as $k)if(!is_numeric($r[$k]??null)||!is_finite((float)$r[$k])||(float)$r[$k]<0)$valid=false;
        if(!$valid||(float)$r['impressions']<=0||(float)$r['position']<1)continue;
        $out[]=[$detail?'query':'page'=>$name,'country'=>$country,'clicks'=>(int)$r['clicks'],'impressions'=>(int)$r['impressions'],'ctr'=>(float)$r['ctr'],'position'=>(float)$r['position']];
    }return $out;
}
function fv_gsc_fetch(string $dir,int $days,?string $page=null,?string $country=null,?string $query=null,bool $trend=false):array{
    $period=fv_gsc_period($days);$oauth=fv_google_gsc_credentials($dir);
    if($oauth!==null){$property=$oauth['property'];$token=$oauth['token'];unset($oauth);}
    else{$config=fv_gsc_config($dir);if(!$config)throw new RuntimeException('Google Search Console nog niet gekoppeld');$property=fv_gsc_property($dir);$token=fv_gsc_token($config);unset($config);}
    $endpoint='https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode($property).'/searchAnalytics/query';
    $rows=[];$seen=[];$rawCount=0;$limitReached=false;
    // At most two bounded API pages in one request. Search Console may omit additional rows.
    for($i=0;$i<2;$i++){
        $body=fv_gsc_request_body($period,$page,$country,$query,$i*5000,$trend);
        $data=fv_gsc_http($endpoint,['Content-Type: application/json','Accept: application/json','Authorization: Bearer '.$token],json_encode($body,JSON_THROW_ON_ERROR));
        $raw=$data['rows']??[];if(!is_array($raw))throw new RuntimeException('Ongeldige Google-rapportage');
        $rawCount+=count($raw);
        if($trend){
            foreach($raw as $r){
                $date=$r['keys'][0]??null;if(!is_string($date)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)||$date<$period['start']||$date>$period['end'])continue;
                $valid=true;foreach(['clicks','impressions','ctr','position'] as $k)if(!is_numeric($r[$k]??null)||!is_finite((float)$r[$k])||(float)$r[$k]<0)$valid=false;
                if(!$valid||(float)$r['impressions']<=0||(float)$r['position']<1)continue;
                $rows[]=['date'=>$date,'clicks'=>(int)$r['clicks'],'impressions'=>(int)$r['impressions'],'ctr'=>(float)$r['ctr'],'position'=>(float)$r['position']];
            }
            break;
        }
        foreach(fv_gsc_normalize($raw,$page!==null) as $r){$k=($r['page']??$r['query']).'|'.$r['country'];if(!isset($seen[$k])){$rows[]=$r;$seen[$k]=true;}}
        if(count($raw)<5000)break;if($i===1)$limitReached=true;
    }
    unset($token);
    return ['schema_version'=>1,'source'=>'Google Search Console','property'=>$property,'period'=>$period,'fetched_at'=>gmdate('c'),'page'=>$page,'country'=>$country,'query_filter'=>$query,'trend'=>$trend,'rows'=>$rows,'raw_count'=>$rawCount,'limit_reached'=>$limitReached,'coverage_note'=>'Google kan geanonimiseerde zoektermen en minder zichtbare rijen weglaten; geen meting is geen nulpositie.'];
}
function fv_gsc_cache(string $dir,int $days):?array{
    $f=$dir.'/gsc-pages-'.$days.'.json';
    if(is_link($f)||!is_file($f)||filesize($f)>6000000)return null;
    $d=json_decode((string)file_get_contents($f),true);
    return is_array($d)&&($d['schema_version']??null)===1&&is_array($d['rows']??null)&&($d['period']['days']??null)===$days&&($d['property']??null)===fv_gsc_property($dir)?$d:null;
}
function fv_gsc_save(string $dir,int $days,array $d):void{
    $f=$dir.'/gsc-pages-'.$days.'.json';if(is_link($f))throw new RuntimeException('Ongeldige privéopslag');
    $tmp=tempnam($dir,'.gsc-');if($tmp===false||dirname($tmp)!==$dir)throw new RuntimeException('Privéopslag niet beschikbaar');
    @chmod($tmp,0600);
    $body=json_encode($d,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    if(strlen($body)>6000000||file_put_contents($tmp,$body)===false||!rename($tmp,$f)){@unlink($tmp);throw new RuntimeException('Rapport opslaan mislukt');}
}
