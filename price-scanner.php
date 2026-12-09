<?php
declare(strict_types=1);
// No browser credentials, cookies, or private network access. Only public HTTPS GET.
function fv_scan_host(string $url): string {
    $h = strtolower((string)parse_url($url, PHP_URL_HOST));
    $h = preg_replace('/^www\./', '', $h);
    return preg_match('/^[a-z]{2}\.medpak\.shop$/D', $h) ? 'medpak.shop' : $h;
}
function fv_scan_url(string $url): string {
    if (strlen($url)>1500 || !filter_var($url,FILTER_VALIDATE_URL)) throw new RuntimeException('Ongeldige URL');
    $p=parse_url($url); $h=strtolower($p['host']??'');
    if (($p['scheme']??'')!=='https'||isset($p['user'])||isset($p['pass'])||isset($p['fragment'])||
        (isset($p['port'])&&$p['port']!==443)||!preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/D',$h)||
        preg_match('/(?:\.\.|\\\\|[\x00-\x20])/',rawurldecode($p['path']??'/'))) throw new RuntimeException('Alleen veilige openbare HTTPS-URL’s');
    $own=explode(':',strtolower($_SERVER['HTTP_HOST']??''))[0];
    if ($h===$own||str_ends_with($h,'.local')||str_ends_with($h,'.internal')) throw new RuntimeException('Interne URL geweigerd');
    return 'https://'.$h.($p['path']??'/').(isset($p['query'])?'?'.$p['query']:'');
}
function fv_scan_link(string $base,string $link): ?string {
    $link=html_entity_decode(trim($link),ENT_QUOTES|ENT_HTML5,'UTF-8');
    if ($link===''||str_starts_with($link,'#')) return null;
    if (str_starts_with($link,'//')) $link='https:'.$link;
    elseif (str_starts_with($link,'/')) $link='https://'.parse_url($base,PHP_URL_HOST).$link;
    elseif (!preg_match('~^https://~i',$link)){if(preg_match('~^[a-z][a-z0-9+.-]*:~i',$link))return null;$path=(string)parse_url($base,PHP_URL_PATH);$link='https://'.parse_url($base,PHP_URL_HOST).(str_starts_with($link,'?')?$path:substr($path,0,(int)strrpos($path,'/')+1)).$link;}
    $link=explode('#',$link)[0];
    try { $u=fv_scan_url($link); return fv_scan_host($u)===fv_scan_host($base)?$u:null; } catch(Throwable $e){return null;}
}
function fv_scan_fetch(string $url,int $maxRedirect=2): array {
    if (!function_exists('curl_init')) throw new RuntimeException('PHP cURL ontbreekt');
    $url=fv_scan_url($url); $initial=$url;
    for($i=0;$i<=$maxRedirect;$i++){
        $host=(string)parse_url($url,PHP_URL_HOST);
        $ips=@gethostbynamel($host);
        if (!$ips) throw new RuntimeException('DNS niet bereikbaar');
        foreach($ips as $ip){
            $flags=defined('FILTER_FLAG_GLOBAL_RANGE')?FILTER_FLAG_GLOBAL_RANGE:(FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE);
            if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|$flags)||preg_match('/^100\.(?:6[4-9]|[7-9]\d|1[01]\d|12[0-7])\./',$ip)) throw new RuntimeException('Niet-openbaar netwerkadres geweigerd');
        }
        $body='';$location=null;$tooLarge=false;$ch=curl_init($url);
        curl_setopt_array($ch,[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_RESOLVE=>[$host.':443:'.$ips[0]],
            CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,CURLOPT_PROXY=>'',CURLOPT_NOPROXY=>'*',CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>7,
            CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'FinalVit-PriceMonitor/1.0',
            CURLOPT_ENCODING=>'',CURLOPT_HTTPHEADER=>['Accept: text/html, application/json'],
            CURLOPT_HEADERFUNCTION=>static function($ch,$line)use(&$location){if(stripos($line,'Location:')===0)$location=trim(substr($line,9));return strlen($line);},
            CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body,&$tooLarge){if(strlen($body)+strlen($chunk)>8000000){$tooLarge=true;return 0;}$body.=$chunk;return strlen($chunk);}]);
        $ok=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);$errno=curl_errno($ch);$err=curl_error($ch);curl_close($ch);
        if($ok===false)throw new RuntimeException($tooLarge?'Pagina groter dan 8 MB':'cURL '.$errno.': '.substr($err,0,180));
        if(in_array($status,[301,302,303,307,308],true)&&$location!==null){
            $next=fv_scan_link($url,$location);
            if(!$next||fv_scan_host($next)!==fv_scan_host($initial))throw new RuntimeException('Doorverwijzing naar andere aanbieder geweigerd');
            $url=$next;continue;
        }
        if($status!==200)throw new RuntimeException('HTTP '.$status.($status===403?' · aanbieder weigert serververzoek':($status===429?' · limiet aanbieder bereikt':'')));
        return ['url'=>$url,'body'=>$body];
    }
    throw new RuntimeException('Te veel doorverwijzingen');
}
function fv_scan_gtin(mixed $v): string {
    if(!is_string($v)&&!is_int($v))return '';
    $n=preg_replace('/[\s-]/','',(string)$v);
    if(!preg_match('/^(?:\d{8}|\d{12,14})$/D',$n)||!preg_match('/[1-9]/',$n))return '';
    $sum=0;$len=strlen($n);
    for($i=$len-2,$j=0;$i>=0;$i--,$j++)$sum+=(int)$n[$i]*($j%2===0?3:1);
    return (10-$sum%10)%10===(int)$n[$len-1]?str_pad($n,14,'0',STR_PAD_LEFT):'';
}
function fv_scan_catalog(array $pm): array {
    $out=[];$all=array_merge($pm['catalog']??[],$pm['catalog_variations']??[]);
    foreach($all as $p){if(($p['type']??'')==='variable')continue;$g=fv_scan_gtin($p['gtin']??'');if($g!==''&&isset($p['id']))$out[$g][]=$p;}
    return $out;
}
function fv_scan_ld_nodes(array $x,array &$out,int $depth=0):void{
    if($depth>8)return;
    $type=$x['@type']??'';
    if($type==='Product'||(is_array($type)&&in_array('Product',$type,true)))$out[]=$x;
    foreach($x as $v)if(is_array($v))fv_scan_ld_nodes($v,$out,$depth+1);
}
function fv_scan_jsonld(string $html):array{
    $out=[];preg_match_all('~<script\b[^>]*type\s*=\s*["\x27]application/ld\+json["\x27][^>]*>(.*?)</script\s*>~is',$html,$m);
    foreach(array_slice($m[1],0,30) as $raw){$x=json_decode(trim($raw),true);if(is_array($x))fv_scan_ld_nodes($x,$out);}
    return $out;
}
function fv_scan_market(string $html,string $url,array $nodes):array{
    $host=strtolower((string)parse_url($url,PHP_URL_HOST));$market='';$currency='';
    if(preg_match('~Shopify\.country\s*=\s*["\x27]([A-Z]{2})["\x27]~',$html,$m))$market=$m[1];
    if(preg_match('~Shopify\.currency\s*=\s*\{[^}]*["\x27]active["\x27]\s*:\s*["\x27]([A-Z]{3})["\x27]~',$html,$m))$currency=$m[1];
    // Verified storefront aliases; never infer country merely from site language.
    if($market===''&&$host==='nl.medpak.shop')$market='NL';
    if($market===''&&in_array($host,['realroots.nl','www.realroots.nl','ergomax.nl','www.ergomax.nl'],true))$market='NL';
    if($currency===''){
        $curr=[];foreach($nodes as $n){$o=$n['offers']??[];$os=array_is_list($o)?$o:[$o];foreach($os as $v)if(is_array($v)&&preg_match('/^[A-Z]{3}$/D',(string)($v['priceCurrency']??'')))$curr[]=$v['priceCurrency'];}
        $curr=array_values(array_unique($curr));if(count($curr)===1)$currency=$curr[0];
    }
    if($currency===''&&preg_match('~(?:itemprop|property)\s*=\s*["\x27](?:priceCurrency|product:price:currency)["\x27][^>]*content\s*=\s*["\x27]([A-Z]{3})["\x27]~i',$html,$m))$currency=strtoupper($m[1]);
    return [$market,$currency];
}
function fv_scan_product_links(string $html,string $base):array{
    $out=[];preg_match_all('~\bhref\s*=\s*["\x27]([^"\x27]+)["\x27]~i',$html,$m);
    foreach($m[1] as $link){$u=fv_scan_link($base,$link);if(!$u)continue;$path=(string)parse_url($u,PHP_URL_PATH);
        if(preg_match('~/(?:products?|produkt|produits?)/[^/]+/?$~i',$path)){
            $u='https://'.parse_url($u,PHP_URL_HOST).rtrim($path,'/');$out[$u]=['url'=>$u,'market'=>''];if(count($out)>=200)break;
        }
    }
    return array_values($out);
}
function fv_scan_expected(array $pm,string $url):string{
    $strip=static fn($u)=>strtolower((string)parse_url($u,PHP_URL_HOST)).rtrim((string)parse_url($u,PHP_URL_PATH),'/');
    $key=$strip($url);$ids=[];
    foreach($pm['product_links']??[] as $o)if(isset($o['url'],$o['product_id'])&&$strip($o['url'])===$key)$ids[]=$o['product_id'];
    foreach($pm['brand_catalog_scans']??[] as $sc)foreach($sc['products']??[] as $o)if(isset($o['url'],$o['product_id_candidate'])&&$strip($o['url'])===$key)$ids[]=$o['product_id_candidate'];
    $ids=array_values(array_unique(array_filter($ids)));return count($ids)===1?(string)$ids[0]:'';
}
function fv_scan_extract(string $url,array $pm,string $requestedMarket=''):array{
    $f=fv_scan_fetch($url);$final=$f['url'];$html=$f['body'];$nodes=fv_scan_jsonld($html);
    [$market,$currency]=fv_scan_market($html,$final,$nodes);
    if($requestedMarket!==''&&$requestedMarket!==$market)$market='';
    $path=(string)parse_url($final,PHP_URL_PATH);$raw=[];
    if(preg_match('~/products/[^/]+/?$~',$path)){
        try{
        $feed=fv_scan_fetch('https://'.parse_url($final,PHP_URL_HOST).rtrim($path,'/').'.js');
        $j=json_decode($feed['body'],true);
        if(!is_array($j)||!is_array($j['variants']??null)||!is_string($j['handle']??null)||basename(rtrim($path,'/'))!==$j['handle'])throw new RuntimeException('Productfeed wijkt af van bronpagina');
        foreach(array_slice($j['variants'],0,100) as $v){
            if(!is_int($v['price']??null)||$v['price']<0)continue;
            $link='https://'.parse_url($final,PHP_URL_HOST).rtrim($path,'/').(count($j['variants'])>1?'?variant='.rawurlencode((string)($v['id']??'')):'');
            $raw[]=['title'=>substr((string)($j['title']??'').(($v['title']??'Default Title')!=='Default Title'?' — '.$v['title']:''),0,300),'barcode'=>(string)($v['barcode']??''),'price'=>$v['price']/100,'stock'=>($v['available']??false)?'instock':'outofstock','source_url'=>$link];
        }
        }catch(Throwable $e){if(!$nodes)throw $e;}
    }
    if(!$raw&&count($nodes)===1){
        $n=$nodes[0];
        $mainName=trim(html_entity_decode(strip_tags((string)($n['name']??'')),ENT_QUOTES|ENT_HTML5,'UTF-8'));
        $h1='';if(preg_match('~<h1\b[^>]*>(.*?)</h1\s*>~is',$html,$h))$h1=trim(html_entity_decode(strip_tags($h[1]),ENT_QUOTES|ENT_HTML5,'UTF-8'));
        $nodeUrl=isset($n['url'])&&is_string($n['url'])?fv_scan_link($final,$n['url']):null;
        $primary=($nodeUrl&&rtrim((string)parse_url($nodeUrl,PHP_URL_PATH),'/')===rtrim($path,'/'))||($h1!==''&&$mainName!==''&&strcasecmp(preg_replace('/\s+/',' ',$h1),preg_replace('/\s+/',' ',$mainName))===0);
        if(!$primary)$n=[];$offers=$n['offers']??[];$offers=array_is_list($offers)?$offers:[$offers];
        if(count($offers)===1&&is_numeric($offers[0]['price']??null)&&($offers[0]['@type']??'Offer')==='Offer'){
            $o=$offers[0];$raw[]=['title'=>substr((string)($n['name']??''),0,300),'barcode'=>(string)($n['gtin13']??$n['gtin12']??$n['gtin14']??$n['gtin']??''),'price'=>(float)$o['price'],'stock'=>str_ends_with((string)($o['availability']??''),'InStock')?'instock':(str_ends_with((string)($o['availability']??''),'OutOfStock')?'outofstock':'unknown'),'source_url'=>$final];
        }
    }
    if(!$raw){
        if(preg_match('~/products?/[^/]+/?$~i',$path))throw new RuntimeException('Productpagina gevonden, maar geen betrouwbare hoofdproductprijs uitgelezen');
        $links=fv_scan_product_links($html,$final);
        // Official public Shopify collection feed, only after a reachable collection page lacks product links.
        if(!$links&&preg_match('~/collections/[^/]+/?$~i',$path)){
            try{
                $feedUrl='https://'.parse_url($final,PHP_URL_HOST).rtrim($path,'/').'/products.json?limit=100';
                $feed=fv_scan_fetch($feedUrl,0);$j=json_decode($feed['body'],true,32,JSON_THROW_ON_ERROR);
                foreach(array_slice($j['products']??[],0,100) as $p){
                    $handle=$p['handle']??'';
                    if(!is_string($handle)||!preg_match('/^[a-z0-9][a-z0-9-]{0,250}$/D',$handle))continue;
                    $links[]=['url'=>'https://'.parse_url($final,PHP_URL_HOST).'/products/'.$handle,'market'=>''];
                }
            }catch(Throwable $e){throw new RuntimeException('Collectie bereikbaar, maar geen productlinks: '.substr($e->getMessage(),0,160));}
        }
        if(!$links)throw new RuntimeException('Geen uitleesbare productprijs of productlinks; handmatige controle nodig');
        return ['links'=>$links,'results'=>[]];
    }
    $catalog=fv_scan_catalog($pm);$expected=fv_scan_expected($pm,$url);$out=[];
    foreach($raw as $v){
        $g=fv_scan_gtin($v['barcode']);$matches=$catalog[$g]??[];$id=count($matches)===1?(string)$matches[0]['id']:'';
        $redirected=rtrim((string)parse_url($url,PHP_URL_PATH),'/')!==rtrim($path,'/');
        // A whole product page may contain several own variants. Do not reject sibling variants solely
        // because the original link is registered against one variant. Redirects still require identity.
        $conflict=($expected!==''&&$id!==$expected&&count($raw)===1)||($redirected&&($expected===''||$id!==$expected));
        $bundle=preg_match('/\b(?:bundle|multipack|duopack|2-pack|3-pack|set of|lot de)\b/i',$v['title']);
        $packConflict=false;
        if(count($matches)===1){
            $pack=(string)($matches[0]['pack']??'');
            if(preg_match('/(\d+(?:[.,]\d+)?)\s*(ml|capsules?|kapseln|g)\b/i',$pack,$a)&&preg_match('/(\d+(?:[.,]\d+)?)\s*(ml|capsules?|kapseln|g)\b/i',$v['title'],$b)){
                $unit=static fn($u)=>preg_match('/^cap|^kap/i',$u)?'caps':strtolower($u);
                $packConflict=$unit($a[2])===$unit($b[2])&&(float)str_replace(',','.',$a[1])!==(float)str_replace(',','.',$b[1]);
            }
        }
        $ok=$id!==''&&$market!==''&&$currency!==''&&!$conflict&&!$bundle&&!$packConflict&&$v['title']!=='';
        $v['market']=$market;$v['currency']=$currency;$v['product_id']=$id?:($expected?:null);
        $v['status']=$conflict?'rejected':($ok?'exact':'candidate');$v['price_kind']='single_variant';
        $v['note']=$conflict?'Bron verwijst naar ander of niet bevestigd product.':($ok?'Unieke geldige barcode, directe variantprijs en vastgestelde prijsmarkt.':'Barcode, variant, verpakking, valuta of prijsmarkt nog controleren.');
        $v['checked_at']=gmdate('c');$v['requested_url']=$url;
        if($v['status']==='candidate'&&$id===''&&$expected===''){
            $title=strtolower($v['title']);$relevant=false;
            foreach(array_merge($pm['catalog']??[],$pm['catalog_variations']??[]) as $p){
                $brand=strtolower(trim((string)($p['brand']??'')));
                if(strlen($brand)>=3&&str_contains($title,$brand)){$relevant=true;break;}
            }
            if(!$relevant){$v['status']='unmatched';$v['note']='Product nog niet herkenbaar als eigen assortiment; niet opgenomen in prijsvergelijking.';}
        }
        $out[]=$v;
    }
    return ['links'=>[],'results'=>$out];
}
function fv_scan_init(array &$job,array $pm):void{
    $seed=[];$host=fv_scan_host($job['url']);$market=$job['market']??'';
    $add=static function($url,$m='')use(&$seed,$host){try{$u=fv_scan_url((string)$url);if(fv_scan_host($u)===$host&&count($seed)<200)$seed[$u.'|'.$m]=['url'=>$u,'market'=>$m];}catch(Throwable $e){}};
    if(($job['scope']??'')==='store'){
        // Prefer live collections and concrete registered sources over crawling a whole shop.
        foreach($pm['brand_catalog_scans']??[] as $sc)if(isset($sc['collection_url'])&&fv_scan_host($sc['collection_url'])===$host&&($market===''||($sc['market']??'')===$market))$add($sc['collection_url'],$sc['market']??'');
        foreach($job['known_urls']??[] as $v)$add($v['url'],$v['market']??'');
        if(!$seed)$add($job['url'],$market);
    }else $add($job['url'],$market);
    // Older scan requests may label a collection as a product or store; always honor the explicit collection URL.
    if(preg_match('~/collections?/[^/]+/?$~i',(string)parse_url($job['url'],PHP_URL_PATH)))$add($job['url'],$market);
    // For an old untranslated Medpak product link, also follow known localized sources for the same own product.
    if($host==='medpak.shop'&&($job['scope']??'')==='product'){
        $expected=fv_scan_expected($pm,$job['url']);
        if($expected!=='')foreach($pm['brand_catalog_scans']??[] as $sc){
            if(fv_scan_host($sc['collection_url']??'')!==$host||!($sc['market']??'')||($market!==''&&$sc['market']!==$market))continue;
            foreach($sc['products']??[] as $p)if(($p['product_id_candidate']??'')===$expected)$add($p['url'],$sc['market']);
        }
    }
    $job['scan_work']=array_values($seed);$job['scan_cursor']=0;$job['status']='running';$job['started_at']=gmdate('c');
    $job['result']=['url'=>$job['url'],'market'=>$market,'scope'=>$job['scope'],'mode'=>'server_scan','checked_at'=>gmdate('c'),'status'=>'running','results'=>[],'errors'=>[]];
    $job['progress']=['checked'=>0,'total'=>count($seed)];
}
function fv_scan_step(array &$job,array $pm):void{
    if(($job['status']??'')==='awaiting_worker')fv_scan_init($job,$pm);
    $i=(int)($job['scan_cursor']??0);$work=$job['scan_work']??[];
    if(isset($work[$i])){
        $seed=$work[$i];
        try{$x=fv_scan_extract($seed['url'],$pm,$seed['market']??'');
            $known=[];foreach($work as $v)$known[$v['url'].'|'.($v['market']??'')]=true;
            foreach($x['links'] as $v){$v['market']=$seed['market']??'';$k=$v['url'].'|'.$v['market'];if(!isset($known[$k])&&count($work)<200){$work[]=$v;$known[$k]=true;}}
            foreach($x['results'] as $v){
                $k=$v['source_url'].'|'.$v['market'].'|'.$v['barcode'];$seen=false;
                foreach($job['result']['results'] as $idx=>$old)if($old['source_url'].'|'.$old['market'].'|'.$old['barcode']===$k){$job['result']['results'][$idx]=$v;$seen=true;break;}
                if(!$seen&&count($job['result']['results'])<300)$job['result']['results'][]=$v;
            }
        }catch(Throwable $e){$job['result']['errors'][]=['url'=>$seed['url'],'message'=>substr($e->getMessage(),0,250)];}
        $job['scan_work']=$work;$job['scan_cursor']=++$i;
    }
    $job['progress']=['checked'=>$i,'total'=>count($work)];
    if($i>=count($work)){
        $n=count(array_filter($job['result']['results'],static fn($v)=>in_array($v['status']??'',['exact','candidate'],true)));$errors=count($job['result']['errors']);
        $job['status']=$n?($errors?'partial':'completed'):'failed';$job['result']['status']=$job['status'];$job['result']['checked_at']=gmdate('c');$job['finished_at']=gmdate('c');
        unset($job['scan_work'],$job['scan_cursor']);
    }
}
