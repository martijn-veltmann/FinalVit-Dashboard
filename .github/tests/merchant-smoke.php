<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require __DIR__.'/../../portal-connections.php';

function merchant_assert(bool $ok, string $message): void
{
    if (!$ok) throw new LogicException($message);
}
function merchant_reject(callable $run): void
{
    try { $run(); } catch (RuntimeException | InvalidArgumentException $e) { return; }
    throw new LogicException('Expected action to be rejected');
}

$dir=sys_get_temp_dir().'/holomed-merchant-'.bin2hex(random_bytes(6));
mkdir($dir,0700);
$admin=['id'=>1,'role'=>'admin','must_change'=>0];
$member=['id'=>2,'role'=>'member','must_change'=>0];
$session=str_repeat('a',64);
$verify=static fn($hash,$id)=>$hash===$session && $id===1;
$legacy=['access_token'=>'existing_access','refresh_token'=>'existing_refresh','expires_in'=>3600,
    'scope'=>implode(' ',[...FV_GOOGLE_SCOPES,FV_GOOGLE_ADS_SCOPE])];
try {
    $s=fv_google_empty();
    $s['config']=['id'=>'merchant-fixture.apps.googleusercontent.com','secret'=>'client_fixture_secret'];
    $s['tokens']=fv_google_tokens($legacy,null,[...FV_GOOGLE_SCOPES,FV_GOOGLE_ADS_SCOPE]);
    $s['ads']['channels']['finalvit']=['customer'=>'1234567890','manager'=>'','report'=>['synced_at'=>'2026-03-01T10:00:00+00:00','cost'=>25]];
    $s['mapping']['finalvit']=['gsc'=>'sc-domain:finalvit.com','ga4'=>'properties/123','gtm'=>'accounts/11/containers/22'];
    fv_google_write($dir,$s);
    $priorAds=$s['ads'];
    $priorMaps=$s['mapping'];
    merchant_reject(fn()=>fv_merchant_configure($dir,$member,'finalvit','12345'));
    merchant_reject(fn()=>fv_merchant_configure($dir,$admin,'other','12345'));
    merchant_reject(fn()=>fv_merchant_configure($dir,$admin,'finalvit','accounts/12345'));
    fv_merchant_configure($dir,$admin,'finalvit','12345');
    fv_merchant_configure($dir,$admin,'levertraan','67890');
    merchant_assert(!fv_connections_read($dir,'finalvit')['merchant']['can_test'],'Older OAuth grant must request Merchant consent');
    $begin=static function()use($dir,$admin,$session):array {
        $flow=fv_google_begin($dir,$admin,$session,false,true);
        parse_str(parse_url($flow['url'],PHP_URL_QUERY),$query);
        merchant_assert($query['client_id']==='merchant-fixture.apps.googleusercontent.com','Reuse the central OAuth client');
        merchant_assert(explode(' ',$query['scope'])===[...FV_GOOGLE_SCOPES,FV_GOOGLE_ADS_SCOPE,FV_GOOGLE_MERCHANT_SCOPE],'Request new scope plus existing consent');
        return [$query['state'],$flow['browser']];
    };
    [$state,$cookie]=$begin();
    merchant_reject(fn()=>fv_google_accept($dir,$state,$cookie,'fixture',false,$verify,static fn()=>$legacy));
    merchant_assert(fv_google_read($dir)['tokens']['refresh_token']==='existing_refresh','Incomplete consent preserves existing credentials');
    [$state,$cookie]=$begin();
    $expanded=array_replace($legacy,['scope'=>$legacy['scope'].' '.FV_GOOGLE_MERCHANT_SCOPE,'refresh_token'=>'merchant_refresh']);
    fv_google_accept($dir,$state,$cookie,'fixture',false,$verify,static fn()=>$expanded);
    $s=fv_google_read($dir);
    merchant_assert($s['ads']===$priorAds && $s['mapping']===$priorMaps,'Retain Ads report and established Google properties');
    merchant_assert(fv_google_has_ads($s['tokens']) && fv_google_has_merchant($s['tokens']),'Ads and Merchant scopes remain authorized together');
    $s['tokens']['expires_at']=time()-1;
    fv_google_write($dir,$s);
    fv_google_access($dir,static fn()=>['access_token'=>'merchant_access','expires_in'=>3600]);
    merchant_assert(fv_google_has_merchant(fv_google_read($dir)['tokens']),'Refresh retains the granted Merchant scope');

    merchant_reject(fn()=>fv_merchant_register($dir,$member,'finalvit'));
    fv_merchant_register($dir,$admin,'finalvit',static function ($url,$token,$body,$form) {
        merchant_assert($url===FV_MERCHANT_API.'/accounts/v1/accounts/12345/developerRegistration:registerGcp','Registration is scoped to the configured account');
        merchant_assert($token==='merchant_access' && $body instanceof stdClass && (array)$body===[] && !$form,'Registration only links the OAuth project');
        return ['name'=>'accounts/12345/developerRegistration','gcpIds'=>['fixture-cloud-project']];
    });
    merchant_assert(fv_connections_read($dir,'finalvit')['merchant']['state']==='required','Registration alone does not turn the card green');
    $reads=[];
    $http=static function($url,$token,$body,$form)use(&$reads): array {
        merchant_assert(str_starts_with($url,FV_MERCHANT_API.'/') && $token==='merchant_access' && $body===null && !$form,'Test and synchronization use only fixed Merchant GET URLs');
        $reads[]=$url;
        if ($url===FV_MERCHANT_API.'/accounts/v1/accounts/12345') return ['name'=>'accounts/12345'];
        if (str_starts_with($url,FV_MERCHANT_API.'/issueresolution/v1/accounts/12345/aggregateProductStatuses?')) {
            if (str_contains($url,'pageToken=')) return ['aggregateProductStatuses'=>[['country'=>'BE','reportingContext'=>'FREE_LISTINGS','stats'=>['activeCount'=>'20']]]];
            return ['aggregateProductStatuses'=>[['country'=>'NL','reportingContext'=>'SHOPPING_ADS','stats'=>['activeCount'=>'20','pendingCount'=>'1','disapprovedCount'=>'2'],'itemLevelIssues'=>[
                ['code'=>'price_mismatch','severity'=>'DISAPPROVED','attribute'=>'price','description'=>'Prijs komt niet overeen','productCount'=>'2'],
            ]]],'nextPageToken'=>'p2'];
        }
        merchant_assert(str_starts_with($url,FV_MERCHANT_API.'/datasources/v1/accounts/12345/dataSources?'),'Read the configured account data sources');
        return ['dataSources'=>[['dataSourceId'=>'42','displayName'=>'FinalVit Feed','input'=>'FILE']],'nextPageToken'=>'more-feeds'];
    };
    merchant_reject(fn()=>fv_merchant_check($dir,$member,'finalvit',true,$http));
    merchant_reject(fn()=>fv_merchant_check($dir,$admin,'all',true,$http));
    merchant_assert(fv_merchant_check($dir,$admin,'finalvit',false,$http),'Connection check can read product statistics and data sources');
    merchant_assert(count($reads)===3 && fv_connections_read($dir,'finalvit')['merchant']['report']===null,'Connection probe does not replace a report');
    merchant_assert(fv_merchant_check($dir,$admin,'finalvit',true,$http),'Synchronization succeeds');
    $merchant=fv_connections_read($dir,'finalvit')['merchant'];
    $report=$merchant['report'];
    merchant_assert(count($reads)===7 && $report['markets'][0]['disapproved']===2 && $report['markets'][1]['country']==='BE','Paging yields separate market and context counts');
    merchant_assert($report['issues'][0]['affected_products']===2 && $report['data_sources'][0]['name']==='FinalVit Feed' && $report['sources_partial'],'Capture problems and flag truncated source coverage');
    merchant_assert(fv_connections_read($dir,'levertraan')['merchant']['report']===null,'Reports stay in their assigned sales channel');
    merchant_assert(!fv_merchant_check($dir,$admin,'finalvit',true,static fn()=>throw new FVGoogleHttpException(403,'PERMISSION_DENIED')),'Failed sync is reported');
    $failed=fv_connections_read($dir,'finalvit')['merchant'];
    merchant_assert($failed['state']==='required' && $failed['last_success_at']===$merchant['last_success_at'] && $failed['report']===$report,'A failed sync retains the last report and success time');
    foreach (['client_fixture_secret','merchant_access','merchant_refresh'] as $secret) {
        merchant_assert(!str_contains(json_encode($failed),$secret),'Status never exposes Google credentials');
    }
    fv_merchant_configure($dir,$admin,'finalvit','54321');
    merchant_assert(fv_connections_read($dir,'finalvit')['merchant']['report']===null,'A new account does not inherit the previous report');
    echo "Merchant consent, project registration, scoped read-only synchronization and failure retention OK\n";
} finally {
    foreach (glob($dir.'/*') ?: [] as $file) unlink($file);
    rmdir($dir);
}
