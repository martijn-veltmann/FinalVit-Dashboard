<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require __DIR__.'/../../portal-connections.php';

function ads_assert(bool $pass, string $message): void
{
    if (!$pass) throw new LogicException($message);
}
function ads_reject(callable $run): void
{
    try { $run(); } catch (RuntimeException | InvalidArgumentException $e) { return; }
    throw new LogicException('Expected operation to be denied');
}

$dir = sys_get_temp_dir().'/holomed-ads-'.bin2hex(random_bytes(6));
mkdir($dir, 0700);
$admin = ['id'=>1,'role'=>'admin','must_change'=>0];
$member = ['id'=>2,'role'=>'member','must_change'=>0];
$session = str_repeat('a',64);
$verify = static fn($hash,$id) => $hash===$session && $id===1;
$legacy = [
    'access_token'=>'existing_access','refresh_token'=>'existing_refresh','expires_in'=>3600,
    'scope'=>implode(' ',FV_GOOGLE_SCOPES),
];
try {
    $s = fv_google_empty();
    $s['config'] = ['id'=>'fixture.apps.googleusercontent.com','secret'=>'client_fixture_secret'];
    $s['tokens'] = fv_google_tokens($legacy);
    $s['mapping'] = ['finalvit'=>['gsc'=>'sc-domain:finalvit.com','ga4'=>'properties/123','gtm'=>'accounts/11/containers/22']];
    $s['inventory'] = ['gsc'=>['checked_at'=>'2026-03-01T10:00:00+00:00','items'=>[]]];
    fv_google_write($dir, $s);
    $mapping = $s['mapping'];
    $inventory = $s['inventory'];

    ads_reject(fn()=>fv_ads_configure_channel($dir,$member,'finalvit','123-456-7890',''));
    ads_reject(fn()=>fv_ads_configure_channel($dir,$admin,'other','123-456-7890',''));
    ads_reject(fn()=>fv_ads_configure_channel($dir,$admin,'finalvit','123---4567890',''));
    ads_reject(fn()=>fv_ads_configure_channel($dir,$admin,'finalvit','1234567890','123-456-7890'));
    fv_ads_configure_channel($dir,$admin,'finalvit','123-456-7890','987-654-3210');
    fv_ads_configure_channel($dir,$admin,'levertraan','111-222-3333','');
    ads_assert(!fv_connections_read($dir,'finalvit')['ads']['can_test'],'An existing OAuth session does not imply Ads consent');
    ads_assert(fv_connections_read($dir,'all')['gsc']['state']==='success','Legacy GSC retains verified status');
    ads_assert(fv_google_access($dir)==='existing_access','Existing OAuth credentials remain usable');

    $begin = static function() use ($dir,$admin,$session): array {
        $flow = fv_google_begin($dir,$admin,$session,true);
        parse_str(parse_url($flow['url'], PHP_URL_QUERY), $params);
        ads_assert($params['client_id']==='fixture.apps.googleusercontent.com','Use the same OAuth client');
        ads_assert(explode(' ',$params['scope'])===[...FV_GOOGLE_SCOPES,FV_GOOGLE_ADS_SCOPE],'Request the existing services and Ads together');
        return [$params['state'],$flow['browser']];
    };
    [$state,$cookie]=$begin();
    ads_reject(fn()=>fv_google_accept($dir,$state,$cookie,'fixture',false,$verify,static fn()=>$legacy));
    ads_assert(fv_google_read($dir)['tokens']['refresh_token']==='existing_refresh','Incomplete consent preserves existing credentials');
    [$state,$cookie]=$begin();
    ads_reject(fn()=>fv_google_accept($dir,$state,$cookie,'',true,$verify));
    ads_assert(fv_google_read($dir)['mapping']===$mapping,'Denied consent preserves assignments');
    [$state,$cookie]=$begin();
    $extended = array_replace($legacy, ['scope'=>$legacy['scope'].' '.FV_GOOGLE_ADS_SCOPE,'refresh_token'=>'ads_refresh']);
    fv_google_accept($dir,$state,$cookie,'fixture',false,$verify,static fn()=>$extended);
    $s = fv_google_read($dir);
    ads_assert($s['mapping']===$mapping && $s['inventory']===$inventory && fv_google_has_ads($s['tokens']),'Ads consent preserves prior links and inventories');
    $pending = fv_connections_read($dir,'finalvit')['ads'];
    ads_assert($pending['state']==='required' && $pending['can_test'] && $pending['can_sync'],'Explorer project can test and sync without a developer token');
    $s['ads']['developer_token']='legacy_developer_fixture_token';
    $s['tokens']['expires_at']=time()-1;
    fv_google_write($dir,$s);
    fv_google_access($dir,static function($url,$token,$body){
        ads_assert($body['refresh_token']==='ads_refresh','Refresh continues using the expanded consent');
        return ['access_token'=>'ads_access','expires_in'=>3600];
    });
    ads_assert(fv_google_has_ads(fv_google_read($dir)['tokens']),'Refresh response without scope retains granted Ads access');

    $calls = [];
    $http = static function ($url,$token,$body,$form,$headers) use (&$calls): array {
        ads_assert($url==='https://googleads.googleapis.com/'.FV_ADS_API_VERSION.'/customers/1234567890/googleAds:search','Use only the customer-scoped search endpoint');
        ads_assert($token==='ads_access'&&!$form&&$headers===['login-customer-id: 9876543210'],'Correct credentials and MCC headers');
        $calls[] = $body['query'];
        $customer = ['id'=>'1234567890','currencyCode'=>'EUR','timeZone'=>'America/Los_Angeles','status'=>'ENABLED'];
        if (!str_contains($body['query'],'metrics.')) return ['results'=>[['customer'=>$customer]]];
        return ['results'=>[['customer'=>$customer,'metrics'=>[
            'costMicros'=>'25000000','impressions'=>'1234','clicks'=>'80','conversions'=>2.5,'conversionsValue'=>100.5,
        ]]]];
    };
    ads_reject(fn()=>fv_ads_check($dir,$member,'finalvit',true,$http));
    ads_reject(fn()=>fv_ads_check($dir,$admin,'all',true,$http));
    ads_assert(fv_ads_check($dir,$admin,'finalvit',false,$http),'Ads connection check succeeds');
    ads_assert(count($calls)===1 && fv_connections_read($dir,'finalvit')['ads']['report']===null,'Connection check reads metadata only');
    ads_assert(fv_ads_check($dir,$admin,'finalvit',true,$http),'Ads synchronization succeeds');
    $state = fv_connections_read($dir,'finalvit')['ads'];$report=$state['report'];
    ads_assert($state['state']==='success' && $report['cost']==25 && $report['impressions']===1234 && $report['clicks']===80 && $report['conversions']===2.5 && $report['conversion_value']===100.5 && $report['roas']===4.02,'Read and calculate all six metrics');
    ads_assert(fv_connections_read($dir,'levertraan')['ads']['report']===null,'Reports remain scoped to their sales channel');

    $s=fv_google_read($dir);
    $customer = ['id'=>'1234567890','currencyCode'=>'USD','timeZone'=>'America/Los_Angeles'];
    $empty = fv_ads_report($s['ads']['channels']['finalvit'],'ads_access',$customer,static fn()=>[],new DateTimeImmutable('2026-12-10T01:00:00Z'));
    ads_assert($empty['start']==='2026-11-11' && $empty['end']==='2026-12-08' && $empty['cost']==0 && $empty['roas']===null,'Use 28 complete account-local days and undefined ROAS on zero spend');

    $failure = static fn()=>throw new FVGoogleHttpException(403,'USER_PERMISSION_DENIED');
    ads_assert(!fv_ads_check($dir,$admin,'finalvit',true,$failure),'Failed refresh reported');
    $failed=fv_connections_read($dir,'finalvit')['ads'];
    ads_assert($failed['state']==='required' && $failed['last_success_at']===$state['last_success_at'] && $failed['report']===$report,'Permission failure keeps the last report and success time');
    ads_assert(!fv_ads_check($dir,$admin,'finalvit',false,static fn()=>throw new RuntimeException('Timeout')),'Timeout recorded');
    ads_assert(fv_connections_read($dir,'finalvit')['ads']['state']==='error','Transport errors are red');
    $noProjectAccess=static fn()=>throw new FVGoogleHttpException(403,'CLOUD_PROJECT_NOT_APPROVED_FOR_PRODUCTION');
    ads_assert(!fv_ads_check($dir,$admin,'finalvit',true,$noProjectAccess),'Cloud project denial is reported');
    $denied=fv_connections_read($dir,'finalvit')['ads'];
    ads_assert($denied['state']==='required' && str_contains($denied['message'],'Explorer-toegang') && $denied['report']===$report,'Cloud project denial points to Explorer access and preserves the report');
    $public = json_encode(fv_connections_read($dir,'finalvit'));
    foreach (['legacy_developer_fixture_token','client_fixture_secret','ads_refresh','ads_access'] as $secret) ads_assert(!str_contains($public,$secret),'Public status omits credentials');
    fv_ads_configure_channel($dir,$admin,'finalvit','0001112222','');
    ads_assert(fv_connections_read($dir,'finalvit')['ads']['report']===null,'Changing customer clears account-specific report');
    echo "Google Ads consent upgrade, read-only API contract, report, scope and failed-sync retention OK\n";
} finally {
    foreach (glob($dir.'/*') ?: [] as $file) unlink($file);
    rmdir($dir);
}
