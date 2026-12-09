<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require __DIR__.'/../../portal-google.php';
require __DIR__.'/../../portal-channels.php';
require __DIR__.'/../../gsc-data.php';
function gc(bool $ok,string $m):void{if(!$ok)throw new RuntimeException($m);}
function denied(callable $f,string $m):void{try{$f();}catch(RuntimeException|InvalidArgumentException $e){return;}throw new LogicException($m);}
$dir=sys_get_temp_dir().'/holomed-google-test-'.bin2hex(random_bytes(6));mkdir($dir,0700);
try{
    $admin=['id'=>1,'role'=>'admin','must_change'=>0];
    $member=['id'=>2,'role'=>'member','must_change'=>0];
    $client='123-test.apps.googleusercontent.com';$secret='fixture-client-secret';
    $sessionHash=hash('sha256','fixture-session');
    $check=static fn(string $hash,int $id):bool=>$hash===$sessionHash&&$id===1;
    gc(fv_google_status(fv_google_read($dir))['state']==='disconnected','Initial disconnected state');
    denied(fn()=>fv_google_configure($dir,$member,$client,$secret),'Member configured OAuth');
    denied(fn()=>fv_google_configure($dir,$admin,'https://evil.example',$secret),'Invalid OAuth client accepted');
    fv_google_configure($dir,$admin,$client,$secret);
    gc((fileperms($dir.'/holomed-google-oauth.json')&0777)===0600,'Private credential file mode');
    denied(fn()=>fv_google_begin($dir,$member,$sessionHash),'Member started flow');
    $flow=fv_google_begin($dir,$admin,$sessionHash);parse_str(parse_url($flow['url'],PHP_URL_QUERY),$q);
    gc(parse_url($flow['url'],PHP_URL_HOST)==='accounts.google.com'&&$q['redirect_uri']===FV_GOOGLE_REDIRECT&&$q['access_type']==='offline'&&$q['code_challenge_method']==='S256','Fixed authorization URL with PKCE and offline access');
    gc(!str_contains($flow['url'],$secret),'Secret exposed in URL');
    $pending=fv_google_read($dir)['pending'];
    gc($q['code_challenge']===fv_google_b64(hash('sha256',$pending['verifier'],true)),'Correct PKCE challenge');
    gc(fv_google_pending_ok($pending,$q['state'],$flow['browser'],$check),'Valid callback binding');
    gc(!fv_google_pending_ok(array_replace($pending,['expires_at'=>time()-1]),$q['state'],$flow['browser'],$check),'Expired callback accepted');
    gc(!fv_google_pending_ok($pending,$q['state'],$flow['browser'],fn()=>false),'Revoked session accepted');
    gc(!fv_google_pending_ok($pending,str_repeat('f',64),$flow['browser'],$check),'Bad state accepted');
    gc(!fv_google_pending_ok($pending,$q['state'],str_repeat('f',64),$check),'Bad browser binding accepted');
    $tokenResponse=['access_token'=>'fixture-access','refresh_token'=>'fixture-refresh','expires_in'=>3600,'token_type'=>'Bearer','scope'=>implode(' ',FV_GOOGLE_SCOPES)];
    $http=static function(string $url,?string $token,?array $body,bool $form)use($tokenResponse,$pending,$secret){
        gc($url==='https://oauth2.googleapis.com/token'&&$token===null&&$form&&$body['grant_type']==='authorization_code'&&$body['code_verifier']===$pending['verifier']&&$body['client_secret']===$secret,'Token exchange parameters');return $tokenResponse;
    };
    denied(fn()=>fv_google_accept($dir,$q['state'],str_repeat('f',64),'fixture-code',false,$check,$http),'Unbound callback accepted');
    fv_google_accept($dir,$q['state'],$flow['browser'],'fixture-code',false,$check,$http);
    gc(fv_google_status(fv_google_read($dir))['state']==='authorized','Authorization stored');
    denied(fn()=>fv_google_accept($dir,$q['state'],$flow['browser'],'fixture-code',false,$check,$http),'Callback replay accepted');
    denied(fn()=>fv_google_tokens(array_replace($tokenResponse,['scope'=>FV_GOOGLE_SCOPES[0]])),'Partial consent accepted');
    denied(fn()=>fv_google_tokens(array_replace($tokenResponse,['scope'=>implode(' ',FV_GOOGLE_SCOPES).' https://www.googleapis.com/auth/analytics.edit'])),'Write scope accepted');
    denied(fn()=>fv_google_tokens(array_diff_key($tokenResponse,['refresh_token'=>true])),'Missing refresh accepted');
    $s=fv_google_read($dir);$s['tokens']['expires_at']=time()-1;fv_google_write($dir,$s);
    $refresh=static function(string $url,?string $token,?array $body,bool $form){
        gc($body['grant_type']==='refresh_token'&&$body['refresh_token']==='fixture-refresh','Refresh request');return ['access_token'=>'fixture-refreshed','expires_in'=>3600];
    };
    gc(fv_google_access($dir,$refresh)==='fixture-refreshed','Automatic refresh');
    gc(fv_google_read($dir)['tokens']['refresh_token']==='fixture-refresh','Retain existing refresh token');
    $gsc=static function(string $url,?string $token,?array $body,bool $form){
        gc($url==='https://www.googleapis.com/webmasters/v3/sites'&&$token==='fixture-refreshed'&&$body===null,'GSC read-only discovery');
        return ['siteEntry'=>[['siteUrl'=>'sc-domain:finalvit.com','permissionLevel'=>'siteOwner'],['siteUrl'=>'sc-domain:levertraan.nl','permissionLevel'=>'siteFullUser'],['siteUrl'=>'sc-domain:unknown.example','permissionLevel'=>'siteUnverifiedUser']]];
    };
    fv_google_discover($dir,$admin,'gsc',$gsc);
    gc(count(fv_google_read($dir)['inventory']['gsc']['items'])===2,'Exclude unverified sites');
    denied(fn()=>fv_google_map($dir,$member,'finalvit','gsc','sc-domain:finalvit.com'),'Member assigned property');
    denied(fn()=>fv_google_map($dir,$admin,'levertraan','gsc','sc-domain:finalvit.com'),'Cross-domain property accepted');
    denied(fn()=>fv_google_map($dir,$admin,'finalvit','gsc','sc-domain:unknown.example'),'Undiscovered property accepted');
    fv_google_map($dir,$admin,'finalvit','gsc','sc-domain:finalvit.com');
    gc(fv_gsc_property($dir)==='sc-domain:finalvit.com'&&fv_google_gsc_credentials($dir)['token']==='fixture-refreshed','Existing GSC uses assigned OAuth property');
    $ga=static fn(string $url,?string $token,?array $body,bool $form):array=>['accountSummaries'=>[['displayName'=>'Fixture','propertySummaries'=>[['property'=>'properties/123','displayName'=>'FinalVit test']]]]];
    fv_google_discover($dir,$admin,'ga4',$ga);
    fv_google_map($dir,$admin,'finalvit','ga4','properties/123');
    denied(fn()=>fv_google_map($dir,$admin,'levertraan','ga4','properties/123'),'Duplicate property accepted');
    fv_google_ga4_test($dir,$admin,'finalvit',static function(string $url,?string $token,?array $body,bool $form){
        gc($url==='https://analyticsdata.googleapis.com/v1beta/properties/123:runReport'&&$body['dateRanges'][0]['startDate']==='28daysAgo'&&!$form,'Read-only GA report');
        return ['rows'=>[['metricValues'=>[['value'=>'42'],['value'=>'60'],['value'=>'0']]]]];
    });
    gc((float)fv_google_status(fv_google_read($dir))['tests']['finalvit']['ga4']['metrics']['keyEvents']===0.0&&fv_google_status(fv_google_read($dir))['tests']['finalvit']['ga4']['metrics']['keyEvents']!==null,'True measured zero preserved');
    $gtm=static function(string $url,?string $token,?array $body,bool $form){
        return str_ends_with($url,'/accounts')?['account'=>[['path'=>'accounts/123','name'=>'Fixture']]]:['container'=>[['path'=>'accounts/123/containers/456','name'=>'Shop','publicId'=>'GTM-TEST']]];
    };
    fv_google_discover($dir,$admin,'gtm',$gtm);fv_google_map($dir,$admin,'finalvit','gtm','accounts/123/containers/456');
    $public=json_encode(fv_google_status(fv_google_read($dir)),JSON_THROW_ON_ERROR);
    foreach([$secret,'fixture-refresh','fixture-refreshed','session_hash','verifier','client_id'] as $s)gc(!str_contains($public,$s),'Secret in public status: '.$s);
    $s=fv_google_read($dir);$s['tokens']['expires_at']=time()-1;fv_google_write($dir,$s);
    denied(fn()=>fv_google_access($dir,static function(){throw new FVGoogleHttpException(400,'invalid_grant');}),'Revoked refresh token accepted');
    gc(fv_google_status(fv_google_read($dir))['state']==='reauth_required','Revocation requires reconnect');
    gc(fv_google_disconnect($dir,$admin,static fn()=>[])&&fv_google_status(fv_google_read($dir))['state']==='disconnected','Disconnect clears authorization');
    gc(fv_google_gsc_property($dir)===null&&fv_google_read($dir)['mapping']===[],'Disconnect clears mappings, legacy fallback retained');
    $flow=fv_google_begin($dir,$admin,$sessionHash);parse_str(parse_url($flow['url'],PHP_URL_QUERY),$q);
    denied(fn()=>fv_google_accept($dir,$q['state'],$flow['browser'],'',true,$check,static function(){throw new LogicException('Denied consent exchanged');}),'Denied consent accepted');
    gc(fv_google_read($dir)['pending']===null,'Denied callback consumed');
    echo "Google OAuth storage, role checks, callback binding/replay, token refresh, inventory, channel mapping and read-only reports OK\n";
}finally{foreach(glob($dir.'/*')?:[] as $f)if(is_file($f))unlink($f);rmdir($dir);}
