<?php
declare(strict_types=1);
require_once __DIR__.'/portal-connection-status.php';
// Bounded public search API; search hits are candidate sources, never verified prices.
function fv_discovery_key(string $dir):string{
    $file=$dir.'/exa-search-key.txt';
    if(is_link($file)||!is_file($file)||!is_readable($file))return '';
    $key=trim((string)file_get_contents($file,false,null,0,512));
    return preg_match('/^[A-Za-z0-9_-]{16,200}$/D',$key)?$key:'';
}
function fv_discovery_plan(array $pm):array{
    $countries=['NL'=>'Nederland','BE'=>'België','DE'=>'Deutschland','FR'=>'France','GB'=>'United Kingdom','IE'=>'Ireland','AT'=>'Österreich','CH'=>'Schweiz','LU'=>'Luxembourg','ES'=>'España','PT'=>'Portugal','IT'=>'Italia','DK'=>'Danmark','SE'=>'Sverige','NO'=>'Norge','FI'=>'Suomi','IS'=>'Iceland','PL'=>'Polska','CZ'=>'Česko','SK'=>'Slovensko','HU'=>'Magyarország','RO'=>'România','BG'=>'България','HR'=>'Hrvatska','SI'=>'Slovenija','GR'=>'Ελλάδα','CY'=>'Cyprus','MT'=>'Malta','EE'=>'Eesti','LV'=>'Latvija','LT'=>'Lietuva','AL'=>'Albania','BA'=>'Bosnia','ME'=>'Montenegro','MK'=>'North Macedonia','RS'=>'Srbija','MD'=>'Moldova','UA'=>'Україна','TR'=>'Türkiye','LI'=>'Liechtenstein','MC'=>'Monaco','AD'=>'Andorra','SM'=>'San Marino','XK'=>'Kosovo','VA'=>'Vatican','BY'=>'Belarus','RU'=>'Россия','AM'=>'Armenia','AZ'=>'Azerbaijan','GE'=>'Georgia','KZ'=>'Kazakhstan'];
    $local=['NL'=>'kopen','BE'=>'kopen','DE'=>'kaufen','AT'=>'kaufen','CH'=>'kaufen','FR'=>'acheter','ES'=>'comprar','PT'=>'comprar','IT'=>'acquistare','PL'=>'kup','CZ'=>'koupit','SK'=>'kúpiť','DK'=>'køb','SE'=>'köp','NO'=>'kjøp','FI'=>'osta','HU'=>'vásárlás','RO'=>'cumpără','HR'=>'kupiti','GR'=>'αγορά','TR'=>'satın al'];
    $supported=explode(' ','AT BE CH DE DK ES FI FR GB IE IT NL NO PL PT SE');
    $brands=[];$products=[];
    foreach(array_merge($pm['catalog']??[],$pm['catalog_variations']??[]) as $p){
        if(($p['type']??'')==='variable'||($p['catalog_visibility']??'visible')==='hidden')continue;
        $brand=trim((string)($p['brand']??''));$title=trim((string)($p['title']??''));
        if($brand!=='')$brands[$brand]=true;
        $g=fv_scan_gtin($p['gtin']??'');
        if($g!=='')$products[$g]=['term'=>ltrim($g,'0'),'brand'=>$brand,'id'=>$p['id']??''];
        elseif($title!=='')$products['id:'.($p['id']??$title)]=['term'=>substr($title,0,180),'brand'=>$brand,'id'=>$p['id']??''];
    }
    $names=array_keys($brands);usort($names,static fn($a,$b)=>($a==='Green Pasture'?-1:($b==='Green Pasture'?1:strcasecmp($a,$b))));
    $plan=[];
    foreach($names as $brand)foreach($countries as $m=>$name)$plan[]=['query'=>'"'.$brand.'" '.($local[$m]??'shop').' '.$name.' -site:finalvit.com','market'=>$m,'country'=>in_array($m,$supported,true)?$m:'ALL','brand'=>$brand,'product_id'=>''];
    foreach($products as $p)foreach($countries as $m=>$name)$plan[]=['query'=>'"'.$p['term'].'" '.($local[$m]??'shop').' '.$name.' -site:finalvit.com','market'=>$m,'country'=>in_array($m,$supported,true)?$m:'ALL','brand'=>$p['brand'],'product_id'=>$p['id']];
    return $plan;
}
// Exa Lite, fixed result count and no premium content/synthesis. The cap counts
// attempted calls, including failures, and is shared by all dashboard users.
function fv_discovery_usage(array $state,?string $month=null):array{
    $month=$month??gmdate('Y-m');
    $used=($state['exa_usage']['month']??'')===$month?max(0,(int)($state['exa_usage']['attempted']??0)):0;
    return ['month'=>$month,'attempted'=>$used,'limit'=>2000,'remaining'=>max(0,2000-$used)];
}
function fv_discovery_payload(array $q):array{
    $query=preg_replace('/\s+-site:finalvit\.com$/','',(string)$q['query']);
    $out=['query'=>$query.' online retailer product for sale','type'=>'lite','numResults'=>10,'excludeDomains'=>['finalvit.com','greenpasture.org']];
    if(preg_match('/^[A-Z]{2}$/D',(string)($q['country']??'')))$out['userLocation']=$q['country'];
    return $out;
}
function fv_discovery_search(array $q,string $key):array{
    if(!function_exists('curl_init'))throw new RuntimeException('PHP cURL ontbreekt');
    $url='https://api.exa.ai/search';
    $ch=curl_init($url);$body='';
    curl_setopt_array($ch,[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_ENCODING=>'',CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode(fv_discovery_payload($q),JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>['Accept: application/json','Content-Type: application/json','x-api-key: '.$key],CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>2000000)return 0;$body.=$chunk;return strlen($chunk);}]);
    $ok=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);
    if($ok===false||$status!==200)throw new RuntimeException('Exa HTTP '.$status.($status===402||$status===429?' · tegoed of limiet bereikt':($status===401||$status===403?' · controleer API-sleutel of account':'')));
    try{$data=json_decode($body,true,32,JSON_THROW_ON_ERROR);}catch(JsonException $e){throw new RuntimeException('Onverwacht antwoord van Exa',0,$e);}
    if(!is_array($data['results']??null))throw new RuntimeException('Onverwacht antwoord van Exa');
    return $data['results'];
}
function fv_discovery_connection(array $state,string $key):array{
    $check=$state['exa_check']??[];
    return fv_connection_status(($check['key_id']??null)===hash('sha256',$key)?$check:null,null,$key===''?'disconnected':null);
}
function fv_discovery_checked_search(array &$state,array $query,string $key,?callable $search=null):array{
    $search??='fv_discovery_search';
    $previous=fv_discovery_connection($state,$key);
    try{
        $results=$search($query,$key);
        $check=fv_connection_attempt([],'success');
    }catch(RuntimeException $e){
        $needsKey=str_starts_with($e->getMessage(),'Exa HTTP 401')||str_starts_with($e->getMessage(),'Exa HTTP 403');
        $check=fv_connection_attempt($previous,$needsKey?'required':'error',$e->getMessage());
        $error=$e;
    }
    $state['exa_check']=$check+['key_id'=>hash('sha256',$key)];
    if(isset($error))throw $error;
    return $results;
}
function fv_discovery_step(array &$state,array $pm,string $dir):void{
    $d=&$state['discovery'];$key=fv_discovery_key($dir);
    if($key==='')throw new RuntimeException('Exa API-sleutel ontbreekt');
    $plan=fv_discovery_plan($pm);$i=(int)($d['cursor']??0);
    if(!isset($plan[$i])||($d['checked']??0)>=($d['limit']??20)){$d['status']='completed';return;}
    $q=$plan[$i];$hits=fv_discovery_checked_search($state,$q,$key);unset($key);
    $known=[];foreach($state['requests'] as $j)$known[($j['url']??'').'|'.($j['market']??'')]=true;
    foreach($pm['product_links']??[] as $o)$known[($o['url']??'').'|'.($o['market']??'')]=true;
    foreach($pm['observations']??[] as $o)$known[($o['source_url']??'').'|'.($o['market']??'')]=true;
    foreach($pm['catalog_discovery_queue']??[] as $o)$known[($o['url']??'').'|'.($o['market']??'')]=true;
    $new=0;
    foreach($hits as $hit){
        if($new>=3||count($state['requests'])>=1000)break;
        try{$url=fv_scan_url(explode('#',(string)($hit['url']??''))[0]);}catch(Throwable $e){continue;}
        $host=fv_scan_host($url);$path=(string)parse_url($url,PHP_URL_PATH);
        if($host==='finalvit.com'||$host==='greenpasture.org'||preg_match('/(^|\.)(google|youtube|facebook|instagram|reddit|wikipedia|pinterest|tiktok)\./i',$host)||$path===''||$path==='/')continue;
        if(!preg_match('~(?:product|produkt|produit|prodot|producto|collections?|categorie|category|shop|/p/|/rybi-tuk/)~i',$path))continue;
        $dedup=$url.'|'.$q['market'];if(isset($known[$dedup]))continue;$known[$dedup]=true;
        // Search country is a hypothesis; scan must independently establish price market.
        $state['requests'][]=['id'=>bin2hex(random_bytes(12)),'url'=>$url,'market'=>$q['market'],'scope'=>preg_match('~collections?|categor~i',$path)?'collection':'product','cadence'=>'once','product'=>$q['brand'],'status'=>'awaiting_worker','submitted_at'=>gmdate('c'),'origin'=>'european_discovery','search_provider'=>'exa','discovery_query'=>$q['query']];
        $new++;
    }
    $d['cursor']=$i+1;$d['checked']++;$d['found']+=$new;$d['last_query']=$q['query'];$d['last_market']=$q['market'];$d['total_plan']=count($plan);$d['updated_at']=gmdate('c');
    if($d['checked']>=$d['limit']||$d['cursor']>=count($plan))$d['status']='completed';
}
