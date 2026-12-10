<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require __DIR__.'/../../portal-channels.php';
require __DIR__.'/../../portal-connections.php';
require __DIR__.'/../../price-discovery.php';

function check(bool $value, string $message): void
{
    if (!$value) throw new RuntimeException($message);
}
$dir = sys_get_temp_dir().'/holomed-connections-'.bin2hex(random_bytes(6));
mkdir($dir, 0700);
$admin = ['id'=>1,'role'=>'admin','must_change'=>0];
$old = '2026-03-01T10:00:00+00:00';
try {
    $out = fv_connections_read($dir, 'all');
    check($out['woo']['state']==='disconnected' && $out['oauth']['state']==='disconnected', 'Empty integrations are gray');
    check(!isset(fv_connections_read($dir,'levertraan')['woo']), 'Woo credentials are scoped to FinalVit');

    $woo=['version'=>1,'key'=>'ck_'.str_repeat('a',40),'secret'=>'cs_'.str_repeat('b',40),'tested_at'=>$old];
    fv_woo_write($dir,$woo);
    check(fv_connections_read($dir,'finalvit')['woo']['last_success_at']===$old,'Legacy connection check timestamp survives upgrade');
    fv_woo_test_connection($dir,$admin,static fn()=>throw new FVOrderException('Read rejected'));
    $result=fv_connections_read($dir,'finalvit')['woo'];
    check($result['state']==='error' && $result['last_success_at']===$old,'Woo failure preserves the latest success');
    fv_woo_test_connection($dir,$admin,static function($keys,$id,$query)use($woo){
        check($keys['key']===$woo['key'] && $id===null && $query['_fields']==='id','Use current credentials with an ID-only read');
        return ['data'=>[]];
    });
    check(fv_woo_read($dir)['secret']===$woo['secret'] && fv_connections_read($dir,'all')['woo']['state']==='success','Woo recovers without replacing existing credentials');

    $s=fv_google_empty();
    $s['config']=['id'=>'fixture.apps.googleusercontent.com','secret'=>'fixture_secret'];
    $s['tokens']=['access_token'=>'existing_token','refresh_token'=>'fixture_refresh','connected_at'=>$old,'expires_at'=>time()+1000,'scopes'=>FV_GOOGLE_SCOPES,'reauth_required'=>false];
    $s['mapping']=['finalvit'=>['gsc'=>'sc-domain:finalvit.com','ga4'=>'properties/123','gtm'=>'accounts/11/containers/22']];
    $s['inventory']=['gsc'=>['checked_at'=>$old,'items'=>[['id'=>'sc-domain:finalvit.com','name'=>'Fixture property']]]];
    fv_google_write($dir,$s);
    check(fv_connections_read($dir,'all')['gsc']['last_success_at']===$old,'Existing Google API success remains visible');
    check(fv_connections_read($dir,'finalvit')['gsc']['state']==='required','Property assignment does not imply access');
    fv_google_test_oauth($dir,$admin,static function($url,$token,$body){
        check($url==='https://oauth2.googleapis.com/token' && $body['grant_type']==='refresh_token','Central OAuth performs a real refresh request');
        return ['access_token'=>'renewed_token','expires_in'=>3600];
    });
    check(fv_connections_read($dir,'all')['oauth']['state']==='success','OAuth success stored');
    try {
        fv_google_discover($dir,$admin,'gsc',static fn()=>throw new FVGoogleHttpException(403));
        throw new LogicException('Expected permission error');
    } catch (FVGoogleHttpException $e) {}
    $result=fv_connections_read($dir,'all');
    check($result['gsc']['state']==='required' && $result['gsc']['last_success_at']===$old && $result['gsc']['count']===1,'Denied inventory check retains available properties and success timestamp');
    check($result['ga4']['state']==='required','An individual check does not update other services');
    fv_google_test_property($dir,$admin,'finalvit','gsc',static function($url,$token,$body){
        check(str_ends_with($url,'/sc-domain%3Afinalvit.com/searchAnalytics/query') && $body['rowLimit']===1,'Search Console checks the assigned property and its reporting API');
        return [];
    });
    fv_google_test_property($dir,$admin,'finalvit','gtm',static fn()=>['path'=>'accounts/11/containers/22']);
    fv_google_ga4_test($dir,$admin,'finalvit',static fn()=>['rows'=>[['metricValues'=>[['value'=>'12']]]]]);
    $result=fv_connections_read($dir,'finalvit');
    check($result['gsc']['state']==='success' && $result['ga4']['state']==='success' && $result['gtm']['state']==='success','Individual mapped APIs respond');
    check(fv_connections_read($dir,'levertraan')['ga4']['state']==='required','Checks do not cross channel boundaries');
    fv_google_map($dir,$admin,'finalvit','gsc','');
    check(fv_connections_read($dir,'finalvit')['gsc']['last_success_at']===null,'Removing a mapping clears its status');
    check(fv_google_read($dir)['tests']['finalvit']['ga4']['metrics']['activeUsers']===12.0 || fv_google_read($dir)['tests']['finalvit']['ga4']['metrics']['activeUsers']===12,'GA4 keeps existing report metrics');
    $public=json_encode(fv_connections_read($dir,'all')).json_encode($result);
    foreach (['fixture_secret','fixture_refresh','renewed_token',$woo['key'],$woo['secret']] as $secret) check(!str_contains($public,$secret),'Status omits secrets');

    $state=[];$key='fixture_exa_123456abc';
    fv_discovery_checked_search($state,['query'=>'fixture'],$key,static fn()=>[]);
    check(fv_discovery_connection($state,$key)['state']==='success','Exa records successful search');
    check(fv_discovery_connection($state,$key.'replacement')['state']==='required','Exa evidence does not carry over to a replacement key');
    try {
        fv_discovery_checked_search($state,['query'=>'fixture'],$key,static fn()=>throw new RuntimeException('Exa HTTP 429'));
        throw new LogicException('Expected quota error');
    } catch (RuntimeException $e) {}
    check(fv_discovery_connection($state,$key)['state']==='error' && fv_discovery_connection($state,$key)['last_success_at']!==null,'Failed Exa check retains last success');
    echo "Connection checks, credential continuity, scope and permission states OK\n";
} finally {
    foreach (glob($dir.'/*') ?: [] as $file) unlink($file);
    rmdir($dir);
}
