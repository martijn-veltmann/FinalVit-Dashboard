<?php
declare(strict_types=1);
require_once __DIR__.'/portal-connection-status.php';
// Server-side read-only Google OAuth. No tokens or secrets in public responses or archives.
const FV_GOOGLE_REDIRECT='https://mijn.finalvit.com/google-callback.php';
const FV_GOOGLE_SCOPES=['https://www.googleapis.com/auth/webmasters.readonly','https://www.googleapis.com/auth/analytics.readonly','https://www.googleapis.com/auth/tagmanager.readonly'];
const FV_GOOGLE_ADS_SCOPE='https://www.googleapis.com/auth/adwords';
const FV_GOOGLE_MERCHANT_SCOPE='https://www.googleapis.com/auth/content';
const FV_GOOGLE_SERVICES=['gsc'=>'Search Console','ga4'=>'Analytics 4','gtm'=>'Tag Manager'];
function fv_google_empty():array{return ['version'=>1,'config'=>null,'tokens'=>null,'pending'=>null,'inventory'=>[],'mapping'=>[],'tests'=>[],'checks'=>[],'channel_checks'=>[],'ads'=>[],'merchant'=>[]];}
function fv_google_read(string $dir):array{
    $f=$dir.'/holomed-google-oauth.json';
    if(is_link($f))throw new RuntimeException('Ongeldige Google-privéopslag.');
    if(!file_exists($f))return fv_google_empty();
    if(!is_file($f)||!is_readable($f)||filesize($f)>2000000)throw new RuntimeException('Google-privéopslag niet leesbaar.');
    $d=json_decode((string)file_get_contents($f),true,20,JSON_THROW_ON_ERROR);
    if(!is_array($d)||($d['version']??null)!==1||!array_key_exists('config',$d)||!array_key_exists('tokens',$d))throw new RuntimeException('Ongeldige Google-configuratie.');
    return array_replace(fv_google_empty(),$d);
}
function fv_google_write(string $dir,array $d):void{
    $f=$dir.'/holomed-google-oauth.json';if(is_link($f))throw new RuntimeException('Ongeldige Google-privéopslag.');
    $tmp=tempnam($dir,'.google-');if($tmp===false||dirname($tmp)!==$dir)throw new RuntimeException('Privéopslag niet beschikbaar.');
    try{
        $json=json_encode($d,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        if(strlen($json)>2000000||!chmod($tmp,0600)||file_put_contents($tmp,$json."\n")===false||!rename($tmp,$f))throw new RuntimeException('Google-configuratie opslaan mislukt.');
    }finally{if(is_file($tmp))@unlink($tmp);}
}
function fv_google_locked(string $dir,callable $fn):mixed{
    $p=$dir.'/holomed-google-oauth.lock';if(is_link($p))throw new RuntimeException('Ongeldige Google-privéopslag.');
    $f=@fopen($p,'c+');if(!$f)throw new RuntimeException('Google-privéopslag niet beschikbaar.');
    try{
        if(!flock($f,LOCK_EX|LOCK_NB))throw new RuntimeException('Er loopt al een Google-actie. Probeer opnieuw.');
        @chmod($p,0600);return $fn(fv_google_read($dir));
    }finally{flock($f,LOCK_UN);fclose($f);}
}
function fv_google_admin(array $u):void{
    if(($u['role']??'')!=='admin'||(int)($u['must_change']??1)!==0||(int)($u['id']??0)<1)throw new RuntimeException('Geen beheerdersrechten.');
}
function fv_google_configure(string $dir,array $actor,string $id,string $secret):void{
    fv_google_admin($actor);$id=trim($id);$secret=trim($secret);
    if(strlen($id)>255||!preg_match('/\A[A-Za-z0-9._-]+\.apps\.googleusercontent\.com\z/D',$id)||!preg_match('/\A[\x21-\x7e]{8,512}\z/D',$secret))throw new InvalidArgumentException('Vul de OAuth Client ID en Client Secret uit Google Cloud in.');
    fv_google_locked($dir,function(array $s)use($dir,$id,$secret){
        if($s['tokens']!==null)throw new InvalidArgumentException('Ontkoppel Google eerst voordat je de client wijzigt.');
        $ads=$s['ads'];$merchant=$s['merchant'];$s=fv_google_empty();$s['ads']=$ads;$s['merchant']=$merchant;$s['config']=['id'=>$id,'secret'=>$secret];fv_google_write($dir,$s);
    });
}
function fv_google_b64(string $s):string{return rtrim(strtr(base64_encode($s),'+/','-_'),'=');}
function fv_google_begin(string $dir,array $actor,string $sessionHash,bool $ads=false,bool $merchant=false):array{
    fv_google_admin($actor);
    if(!preg_match('/\A[a-f0-9]{64}\z/D',$sessionHash))throw new RuntimeException('Ongeldige sessie.');
    return fv_google_locked($dir,function(array $s)use($dir,$actor,$sessionHash,$ads,$merchant){
        if(!$s['config'])throw new InvalidArgumentException('Sla eerst de OAuth-client op.');
        $granted=fv_google_expected_scopes($s['tokens']);
        $scopes=$granted;
        if($ads&&!in_array(FV_GOOGLE_ADS_SCOPE,$scopes,true))$scopes[]=FV_GOOGLE_ADS_SCOPE;
        if($merchant&&!in_array(FV_GOOGLE_MERCHANT_SCOPE,$scopes,true))$scopes[]=FV_GOOGLE_MERCHANT_SCOPE;
        if($s['tokens']&&!($s['tokens']['reauth_required']??false)&&$scopes===$granted)throw new InvalidArgumentException('Google is al verbonden. Ontkoppel eerst om van account te wisselen.');
        $state=bin2hex(random_bytes(32));$browser=bin2hex(random_bytes(32));$verifier=fv_google_b64(random_bytes(48));
        $s['pending']=['state_hash'=>hash('sha256',$state),'browser_hash'=>hash('sha256',$browser),'verifier'=>$verifier,'session_hash'=>$sessionHash,'user_id'=>(int)$actor['id'],'expires_at'=>time()+600,'scopes'=>$scopes];
        fv_google_write($dir,$s);
        $url='https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query(['client_id'=>$s['config']['id'],'redirect_uri'=>FV_GOOGLE_REDIRECT,'response_type'=>'code','scope'=>implode(' ',$scopes),'access_type'=>'offline','prompt'=>'consent select_account','state'=>$state,'code_challenge'=>fv_google_b64(hash('sha256',$verifier,true)),'code_challenge_method'=>'S256'], '', '&', PHP_QUERY_RFC3986);
        return ['url'=>$url,'browser'=>$browser];
    });
}
function fv_google_pending_ok(?array $p,string $state,string $browser,callable $sessionCheck):bool{
    return is_array($p)&&($p['expires_at']??0)>=time()&&preg_match('/\A[a-f0-9]{64}\z/D',$state)&&preg_match('/\A[a-f0-9]{64}\z/D',$browser)
        &&hash_equals((string)($p['state_hash']??''),hash('sha256',$state))&&hash_equals((string)($p['browser_hash']??''),hash('sha256',$browser))
        &&$sessionCheck((string)$p['session_hash'],(int)$p['user_id']);
}
function fv_google_session_active(PDO $db,string $hash,int $id):bool{
    if(!preg_match('/\A[a-f0-9]{64}\z/D',$hash)||$id<1)return false;
    $q=$db->prepare("SELECT 1 FROM fv_sessions s JOIN fv_users u ON u.id=s.user_id WHERE s.token_hash=? AND s.user_id=? AND s.expires_at>? AND u.active=1 AND u.role='admin' AND u.must_change=0");
    $q->execute([$hash,$id,time()]);return (bool)$q->fetchColumn();
}
class FVGoogleHttpException extends RuntimeException{
    public function __construct(public readonly int $httpStatus,public readonly string $googleCode=''){parent::__construct('Google HTTP '.$httpStatus.($googleCode!==''?' · '.$googleCode:'').(in_array($httpStatus,[401,403],true)?' · controleer API-activering en accountrechten.':($httpStatus===429?' · quota bereikt.':'')));}
}
function fv_google_http(string $url,?string $token=null,array|stdClass|null $body=null,bool $form=false,array $headers=[]):array{
    $p=parse_url($url);
    if(!is_array($p)||($p['scheme']??'')!=='https'||!in_array($p['host']??'',['oauth2.googleapis.com','www.googleapis.com','analyticsadmin.googleapis.com','analyticsdata.googleapis.com','tagmanager.googleapis.com','googleads.googleapis.com','merchantapi.googleapis.com'],true)||isset($p['user'])||isset($p['pass'])||isset($p['port']))throw new RuntimeException('Onbekend Google-endpoint.');
    if($token!==null&&!preg_match('/\A[\x21-\x7e]{1,8192}\z/D',$token))throw new RuntimeException('Ongeldig Google-token.');
    if(!function_exists('curl_init'))throw new RuntimeException('PHP cURL ontbreekt.');
    $h=['Accept: application/json',...$headers];if($token!==null)$h[]='Authorization: Bearer '.$token;
    $out='';$c=curl_init($url);
    $opts=[CURLOPT_HTTPHEADER=>$h,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>10,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_ENCODING=>'',CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$out){if(strlen($out)+strlen($chunk)>3000000)return 0;$out.=$chunk;return strlen($chunk);}];
    if($body!==null){$h[]=$form?'Content-Type: application/x-www-form-urlencoded':'Content-Type: application/json';$opts[CURLOPT_HTTPHEADER]=$h;$opts[CURLOPT_POST]=true;$opts[CURLOPT_POSTFIELDS]=$form?http_build_query($body,'','&',PHP_QUERY_RFC3986):json_encode($body,JSON_THROW_ON_ERROR);}
    curl_setopt_array($c,$opts);$ok=curl_exec($c);$status=(int)curl_getinfo($c,CURLINFO_RESPONSE_CODE);curl_close($c);
    if($ok===false)throw new RuntimeException('Google tijdelijk niet bereikbaar.');
    $d=$out===''?[]:json_decode($out,true,32);
    if($status!==200){
        $code=is_string($d['error']??null)?$d['error']:($d['error']['status']??'');
        foreach($d['error']['details']??[] as $detail){
            if($p['host']==='googleads.googleapis.com'){
                $specific=$detail['errors'][0]['errorCode']??[];
                if(is_array($specific)&&$specific){$code=reset($specific);break;}
            }
            if($p['host']==='merchantapi.googleapis.com'&&is_string($detail['reason']??null)){
                $code=$detail['reason'];break;
            }
        }
        if(!is_string($code)||!preg_match('/\A[A-Za-z_]{1,60}\z/D',$code))$code='';
        throw new FVGoogleHttpException($status,$code);
    }
    if(!is_array($d))throw new RuntimeException('Onverwacht Google-antwoord.');
    return $d;
}
function fv_google_has_ads(?array $token):bool{
    return in_array(FV_GOOGLE_ADS_SCOPE,$token['scopes']??[],true);
}
function fv_google_has_merchant(?array $token):bool{
    return in_array(FV_GOOGLE_MERCHANT_SCOPE,$token['scopes']??[],true);
}
function fv_google_expected_scopes(?array $token):array{
    $scopes=FV_GOOGLE_SCOPES;
    if(fv_google_has_ads($token))$scopes[]=FV_GOOGLE_ADS_SCOPE;
    if(fv_google_has_merchant($token))$scopes[]=FV_GOOGLE_MERCHANT_SCOPE;
    return $scopes;
}
function fv_google_tokens(array $d,?array $old=null,?array $requested=null):array{
    $access=$d['access_token']??null;$refresh=$d['refresh_token']??($old['refresh_token']??null);$expiry=filter_var($d['expires_in']??null,FILTER_VALIDATE_INT);
    foreach([$access,$refresh] as $v)if(!is_string($v)||!preg_match('/\A[\x21-\x7e]{1,8192}\z/D',$v))throw new RuntimeException('Google heeft geen volledige offline toegang verleend. Verbind opnieuw.');
    if(!$expiry||$expiry<1||$expiry>86400||strcasecmp((string)($d['token_type']??'Bearer'),'Bearer')!==0)throw new RuntimeException('Ongeldige Google-tokenrespons.');
    $scope=$d['scope']??null;$scopes=is_string($scope)?array_values(array_unique(preg_split('/\s+/',trim($scope),-1,PREG_SPLIT_NO_EMPTY))):($old['scopes']??[]);
    $expected=$requested??fv_google_expected_scopes($old);
    sort($scopes);sort($expected);
    if($scopes!==$expected)throw new RuntimeException('Google heeft de gevraagde machtigingen niet volledig verleend. Verbind opnieuw en sta alle gevraagde diensten toe.');
    return ['access_token'=>$access,'refresh_token'=>$refresh,'expires_at'=>time()+$expiry,'scopes'=>$scopes,'connected_at'=>$old['connected_at']??gmdate('c'),'reauth_required'=>false,'verified_at'=>gmdate('c')];
}
function fv_google_accept(string $dir,string $state,string $browser,string $code,bool $denied,callable $sessionCheck,?callable $http=null):void{$http??='fv_google_http';
    fv_google_locked($dir,function(array $s)use($dir,$state,$browser,$code,$denied,$sessionCheck,$http){
        $p=$s['pending'];
        if(!fv_google_pending_ok($p,$state,$browser,$sessionCheck)||!is_array($s['config']))throw new RuntimeException('Verbindingsverzoek verlopen of ongeldig. Start opnieuw vanuit Holomed.');
        $s['pending']=null;fv_google_write($dir,$s); // consume once before token exchange
        if($denied)throw new InvalidArgumentException('Google-toestemming niet verleend.');
        if(!preg_match('/\A[\x21-\x7e]{1,4096}\z/D',$code))throw new InvalidArgumentException('Google heeft geen geldige autorisatiecode teruggestuurd.');
        $d=$http('https://oauth2.googleapis.com/token',null,['client_id'=>$s['config']['id'],'client_secret'=>$s['config']['secret'],'code'=>$code,'code_verifier'=>$p['verifier'],'redirect_uri'=>FV_GOOGLE_REDIRECT,'grant_type'=>'authorization_code'],true);
        $requested=$p['scopes']??FV_GOOGLE_SCOPES;
        // An authorization-code exchange must supply a refresh token for the new grant.
        // Keep the previous credentials and mappings if consent is denied or incomplete.
        $replacement=fv_google_tokens($d,null,$requested);
        $s['tokens']=$replacement;
        unset($s['checks']['oauth']);
        foreach($s['ads']['channels']??[] as $id=>$row)unset($s['ads']['channels'][$id]['check']);
        foreach($s['merchant'] as $id=>$row)unset($s['merchant'][$id]['check']);
        fv_google_write($dir,$s);
    });
}
function fv_google_access_locked(string $dir,array &$s,?callable $http=null,bool $force=false):string{$http??='fv_google_http';
    $t=$s['tokens'];if(!$t||!$s['config']||($t['reauth_required']??false))throw new RuntimeException('Verbind Google opnieuw vanuit Instellingen.');
    if(!$force&&(int)$t['expires_at']>time()+90)return $t['access_token'];
    try{
        $r=$http('https://oauth2.googleapis.com/token',null,['client_id'=>$s['config']['id'],'client_secret'=>$s['config']['secret'],'refresh_token'=>$t['refresh_token'],'grant_type'=>'refresh_token'],true);
        $s['tokens']=fv_google_tokens($r,$t);fv_google_write($dir,$s);return $s['tokens']['access_token'];
    }catch(FVGoogleHttpException $e){
        if(in_array($e->googleCode,['invalid_grant','invalid_client','unauthorized_client'],true)){$s['tokens']['reauth_required']=true;fv_google_write($dir,$s);throw new RuntimeException('Google-toegang is verlopen of ingetrokken. Verbind opnieuw.');}
        throw $e;
    }
}
function fv_google_access(string $dir,?callable $http=null):string{$http??='fv_google_http';return fv_google_locked($dir,function(array $s)use($dir,$http){return fv_google_access_locked($dir,$s,$http);});}
function fv_google_disconnect(string $dir,array $actor,?callable $http=null):bool{$http??='fv_google_http';
    fv_google_admin($actor);
    return fv_google_locked($dir,function(array $s)use($dir,$http){
        $ok=true;$token=$s['tokens']['refresh_token']??null;
        if($token){try{$http('https://oauth2.googleapis.com/revoke',null,['token'=>$token],true);}catch(Throwable $e){$ok=false;}}
        $s['tokens']=null;$s['pending']=null;$s['inventory']=[];$s['mapping']=[];$s['tests']=[];$s['checks']=[];$s['channel_checks']=[];foreach($s['ads']['channels']??[] as $id=>$row)unset($s['ads']['channels'][$id]['check']);
        foreach($s['merchant'] as $id=>$row)unset($s['merchant'][$id]['check']);fv_google_write($dir,$s);return $ok;
    });
}
function fv_google_service_valid(string $service,string $id):bool{
    return match($service){
        'gsc'=>strlen($id)<=300&&(bool)preg_match('~\A(?:sc-domain:[a-z0-9.-]+|https?://[a-z0-9.-]+(?:/[^ \x00-\x1f]*)?)\z~iD',$id),
        'ga4'=>(bool)preg_match('~\Aproperties/[0-9]{1,24}\z~D',$id),
        'gtm'=>(bool)preg_match('~\Aaccounts/[0-9]{1,24}/containers/[0-9]{1,24}\z~D',$id),
        default=>false
    };
}
function fv_google_pages(string $url,string $key,string $token,callable $http,int $limit=3):array{
    $all=[];$next='';$seen=[];
    for($i=0;$i<$limit;$i++){
        $d=$http($url.($next!==''?(str_contains($url,'?')?'&':'?').'pageToken='.rawurlencode($next):''),$token,null,false);
        $items=$d[$key]??[];if(!is_array($items))throw new RuntimeException('Ongeldige Google-lijst.');
        foreach($items as $r)if(is_array($r))$all[]=$r;
        $next=$d['nextPageToken']??'';if(!is_string($next)||strlen($next)>4096)throw new RuntimeException('Ongeldige Google-paginering.');
        if($next==='')return [$all,false];
        if(isset($seen[$next]))throw new RuntimeException('Google-paginering herhaalt zich.');
        $seen[$next]=true;
    }return [$all,$next!==''];
}
function fv_google_inventory(string $service,string $token,?callable $http=null):array{$http??='fv_google_http';
    $rows=[];$partial=false;
    $add=static function(string $id,string $name)use(&$rows,$service){if(fv_google_service_valid($service,$id))$rows[$id]=['id'=>$id,'name'=>substr($name,0,500)];};
    if($service==='gsc'){
        $d=$http('https://www.googleapis.com/webmasters/v3/sites',$token,null,false);
        if(!is_array($d['siteEntry']??[]))throw new RuntimeException('Ongeldige Search Console-lijst.');
        foreach($d['siteEntry']??[] as $r)if(is_array($r)&&is_string($r['siteUrl']??null)&&in_array($r['permissionLevel']??'',['siteOwner','siteFullUser','siteRestrictedUser'],true))$add($r['siteUrl'],$r['siteUrl']);
    }elseif($service==='ga4'){
        [$accounts,$partial]=fv_google_pages('https://analyticsadmin.googleapis.com/v1beta/accountSummaries?pageSize=200','accountSummaries',$token,$http);
        foreach($accounts as $a)foreach($a['propertySummaries']??[] as $p)if(is_array($p)&&is_string($p['property']??null))$add($p['property'],(string)($a['displayName']??'').' / '.(string)($p['displayName']??$p['property']));
    }elseif($service==='gtm'){
        [$accounts,$partial]=fv_google_pages('https://tagmanager.googleapis.com/tagmanager/v2/accounts','account',$token,$http,2);
        if(count($accounts)>5)$partial=true;
        foreach(array_slice($accounts,0,5) as $a){
            $path=$a['path']??'';if(!is_string($path)||!preg_match('~\Aaccounts/[0-9]{1,24}\z~D',$path))continue;
            [$containers,$more]=fv_google_pages('https://tagmanager.googleapis.com/tagmanager/v2/'.$path.'/containers','container',$token,$http,1);
            $partial=$partial||$more;
            foreach($containers as $c)if(is_string($c['path']??null))$add($c['path'],(string)($a['name']??'').' / '.(string)($c['name']??'').' · '.(string)($c['publicId']??''));
        }
    }else throw new InvalidArgumentException('Onbekende Google-dienst.');
    if(count($rows)>500){$rows=array_slice($rows,0,500,true);$partial=true;}
    return ['items'=>array_values($rows),'partial'=>$partial,'checked_at'=>gmdate('c')];
}
function fv_google_checked(string $dir,array &$s,array &$checks,string $key,?string $prior,callable $probe):void{
    try{
        $probe();
        $checks[$key]=fv_connection_attempt([],'success');
    }catch(RuntimeException $e){
        $needsPermission=($s['tokens']['reauth_required']??false)||($e instanceof FVGoogleHttpException&&in_array($e->httpStatus,[401,403],true));
        $checks[$key]=fv_connection_attempt($checks[$key]??['last_success_at'=>$prior],$needsPermission?'required':'error',
            $needsPermission?'Controleer de API-activering en accountrechten of verbind Google opnieuw.':'Google-controle mislukt. Probeer opnieuw.');
        fv_google_write($dir,$s);
        throw $e;
    }
    fv_google_write($dir,$s);
}
function fv_google_test_oauth(string $dir,array $actor,?callable $http=null):void{
    fv_google_admin($actor);
    fv_google_locked($dir,function(array $s)use($dir,$http){
        if(!$s['tokens']||($s['tokens']['reauth_required']??false))throw new InvalidArgumentException('Verbind eerst Google.');
        fv_google_checked($dir,$s,$s['checks'],'oauth',$s['tokens']['verified_at']??$s['tokens']['connected_at'],function()use($dir,&$s,$http){
            fv_google_access_locked($dir,$s,$http,true);
        });
    });
}
function fv_google_discover(string $dir,array $actor,string $service,?callable $http=null):void{$http??='fv_google_http';
    fv_google_admin($actor);if(!isset(FV_GOOGLE_SERVICES[$service]))throw new InvalidArgumentException('Onbekende Google-dienst.');
    fv_google_locked($dir,function(array $s)use($dir,$service,$http){
        if(!$s['tokens']||($s['tokens']['reauth_required']??false))throw new InvalidArgumentException('Verbind eerst Google.');
        fv_google_checked($dir,$s,$s['checks'],$service,$s['inventory'][$service]['checked_at']??null,function()use($dir,&$s,$service,$http){
            $token=fv_google_access_locked($dir,$s,$http);$s['inventory'][$service]=fv_google_inventory($service,$token,$http);
        });
    });
}
function fv_google_domain_match(string $property,string $domain):bool{
    if($domain==='')return true;
    if(str_starts_with($property,'sc-domain:'))return strtolower(substr($property,10))===strtolower($domain);
    $p=parse_url($property);return is_array($p)&&in_array(strtolower($p['host']??''),[strtolower($domain),'www.'.strtolower($domain)],true);
}
function fv_google_map(string $dir,array $actor,string $channel,string $service,string $id):void{
    fv_google_admin($actor);if(!isset(FV_GOOGLE_SERVICES[$service]))throw new InvalidArgumentException('Onbekende Google-dienst.');
    fv_google_locked($dir,function(array $s)use($dir,$channel,$service,$id){
        if(!$s['tokens']||($s['tokens']['reauth_required']??false))throw new InvalidArgumentException('Verbind Google eerst.');
        $ch=null;foreach(fv_channels_load($dir) as $c)if($c['id']===$channel)$ch=$c;
        if(!$ch)throw new InvalidArgumentException('Onbekend verkoopkanaal.');
        if($id===''){unset($s['mapping'][$channel][$service],$s['tests'][$channel][$service],$s['channel_checks'][$channel][$service]);fv_google_write($dir,$s);return;}
        if(!fv_google_service_valid($service,$id))throw new InvalidArgumentException('Ongeldige Google-property.');
        $found=false;foreach($s['inventory'][$service]['items']??[] as $row)if($row['id']===$id)$found=true;
        if(!$found)throw new InvalidArgumentException('Haal de beschikbare Google-properties eerst op.');
        if($service==='gsc'&&(!fv_google_domain_match($id,$ch['domain'])||($channel==='finalvit'&&!in_array($id,['sc-domain:finalvit.com','https://finalvit.com/','https://www.finalvit.com/'],true))))throw new InvalidArgumentException('Deze Search Console-property hoort niet bij het domein van dit verkoopkanaal.');
        foreach($s['mapping'] as $other=>$m)if($other!==$channel&&($m[$service]??null)===$id)throw new InvalidArgumentException('Deze property is al aan een ander verkoopkanaal toegewezen.');
        if(($s['mapping'][$channel][$service]??null)!==$id)unset($s['tests'][$channel][$service],$s['channel_checks'][$channel][$service]);
        $s['mapping'][$channel][$service]=$id;fv_google_write($dir,$s);
    });
}
function fv_google_gsc_property(string $dir):?string{
    $s=fv_google_read($dir);$p=$s['mapping']['finalvit']['gsc']??null;
    return $s['tokens']&&is_string($p)&&in_array($p,['sc-domain:finalvit.com','https://finalvit.com/','https://www.finalvit.com/'],true)?$p:null;
}
function fv_google_gsc_credentials(string $dir,?callable $http=null):?array{$http??='fv_google_http';
    return fv_google_locked($dir,function(array $s)use($dir,$http){
        $p=$s['mapping']['finalvit']['gsc']??null;
        if(!$s['tokens']||!is_string($p)||!in_array($p,['sc-domain:finalvit.com','https://finalvit.com/','https://www.finalvit.com/'],true))return null;
        return ['property'=>$p,'token'=>fv_google_access_locked($dir,$s,$http)];
    });
}
function fv_google_ga4_report(string $token,string $property,callable $http):array{
    $d=$http('https://analyticsdata.googleapis.com/v1beta/'.$property.':runReport',$token,['dateRanges'=>[['startDate'=>'28daysAgo','endDate'=>'yesterday']],'metrics'=>[['name'=>'activeUsers'],['name'=>'sessions'],['name'=>'keyEvents']]],false);
    $values=$d['rows'][0]['metricValues']??[];$out=[];
    foreach(['activeUsers','sessions','keyEvents'] as $i=>$name){$v=$values[$i]['value']??null;$out[$name]=is_numeric($v)&&is_finite((float)$v)&&(float)$v>=0?(float)$v:null;}
    return ['property'=>$property,'checked_at'=>gmdate('c'),'period'=>'28daysAgo–yesterday','metrics'=>$out,'thresholded'=>(bool)($d['metadata']['subjectToThresholding']??false)];
}
function fv_google_ga4_test(string $dir,array $actor,string $channel,?callable $http=null):void{
    fv_google_test_property($dir,$actor,$channel,'ga4',$http);
}
function fv_google_test_property(string $dir,array $actor,string $channel,string $service,?callable $http=null):void{
    fv_google_admin($actor);$http??='fv_google_http';
    fv_google_locked($dir,function(array $s)use($dir,$channel,$service,$http){
        $p=$s['mapping'][$channel][$service]??'';
        if(!is_string($p)||!fv_google_service_valid($service,$p))throw new InvalidArgumentException('Wijs eerst een Google-property toe.');
        if(!$s['tokens']||($s['tokens']['reauth_required']??false))throw new InvalidArgumentException('Verbind eerst Google.');
        $s['channel_checks'][$channel]??=[];
        fv_google_checked($dir,$s,$s['channel_checks'][$channel],$service,$s['tests'][$channel][$service]['checked_at']??null,function()use($dir,&$s,$p,$channel,$service,$http){
            $token=fv_google_access_locked($dir,$s,$http);
            if($service==='ga4'){
                $s['tests'][$channel][$service]=fv_google_ga4_report($token,$p,$http);
            }elseif($service==='gsc'){
                $date=gmdate('Y-m-d',time()-7*86400);
                $http('https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode($p).'/searchAnalytics/query',$token,['startDate'=>$date,'endDate'=>$date,'rowLimit'=>1],false);
            }else{
                $d=$http('https://tagmanager.googleapis.com/tagmanager/v2/'.$p,$token,null,false);
                if(($d['path']??null)!==$p)throw new RuntimeException('Onverwacht Tag Manager-antwoord.');
            }
        });
    });
}
function fv_google_status(array $s):array{
    $t=$s['tokens'];$services=[];
    foreach(FV_GOOGLE_SERVICES as $id=>$name)$services[$id]=['checked_at'=>$s['inventory'][$id]['checked_at']??null,'count'=>count($s['inventory'][$id]['items']??[]),'partial'=>(bool)($s['inventory'][$id]['partial']??false)];
    return ['configured'=>is_array($s['config']),'state'=>!$t?'disconnected':(($t['reauth_required']??false)?'reauth_required':'authorized'),'connected_at'=>$t['connected_at']??null,'services'=>$services,'mapping'=>$s['mapping'],'tests'=>$s['tests']];
}
