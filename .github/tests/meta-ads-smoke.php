<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit(1);
require __DIR__.'/../../portal-connections.php';

function meta_assert(bool $ok, string $message): void
{
    if (!$ok) throw new LogicException($message);
}
function meta_reject(callable $run): void
{
    try { $run(); } catch (RuntimeException | InvalidArgumentException $e) {return;}
    throw new LogicException('Expected action to be rejected');
}

$dir=sys_get_temp_dir().'/holomed-meta-'.bin2hex(random_bytes(6));
mkdir($dir,0700);
$admin=['id'=>1,'role'=>'admin','must_change'=>0];
$member=['id'=>2,'role'=>'member','must_change'=>0];
$token='fixture_Meta_access_token_abc123';
try {
    meta_assert(fv_connections_read($dir,'finalvit')['meta']['state']==='disconnected','Unconfigured Meta integration is gray');
    meta_reject(fn()=>fv_meta_configure($dir,$member,'finalvit','1234567890',$token));
    meta_reject(fn()=>fv_meta_configure($dir,$admin,'other','1234567890',$token));
    meta_reject(fn()=>fv_meta_configure($dir,$admin,'finalvit','abc/id',$token));
    meta_reject(fn()=>fv_meta_configure($dir,$admin,'finalvit','1234567890',$token."\r\nAuthorization: Other"));
    meta_reject(fn()=>fv_meta_configure($dir,$admin,'finalvit','1234567890',''));
    fv_meta_configure($dir,$admin,'finalvit','act_1234567890',$token);
    $configured=fv_connections_read($dir,'finalvit')['meta'];
    meta_assert($configured['can_test'] && $configured['state']==='required' && $configured['property']==='1234567890','Only a real check turns the configured channel green');
    meta_assert((fileperms($dir.'/holomed-meta-ads.json')&0777)===0600,'Credential file is private');
    meta_assert(!fv_connections_read($dir,'all')['meta']['can_test'] && !fv_connections_read($dir,'levertraan')['meta']['can_test'],'Account access stays scoped to one sales channel');
    $requests=[];
    $http=static function($account,$resource,$query,$credential) use (&$requests,$token):array {
        meta_assert($account==='1234567890' && $credential===$token,'Calls use the selected Meta account and token');
        $requests[]=$resource;
        if ($resource==='') return ['account_id'=>'1234567890','currency'=>'EUR','timezone_name'=>'America/Los_Angeles'];
        meta_assert($resource==='/insights' && $query['level']==='account' && $query['use_unified_attribution_setting']==='true','Use account insights with account attribution');
        $range=json_decode($query['time_range'],true,8,JSON_THROW_ON_ERROR);
        return ['data'=>[[
            'date_start'=>$range['since'],'date_stop'=>$range['until'],'spend'=>'28.50','impressions'=>'1210','clicks'=>'80',
            'actions'=>[['action_type'=>'omni_purchase','value'=>'2'],['action_type'=>'purchase','value'=>'2'],['action_type'=>'link_click','value'=>'60']],
            'action_values'=>[['action_type'=>'omni_purchase','value'=>'91.20'],['action_type'=>'purchase','value'=>'91.20']],
        ]]];
    };
    meta_reject(fn()=>fv_meta_check($dir,$member,'finalvit',true,$http));
    meta_reject(fn()=>fv_meta_check($dir,$admin,'all',true,$http));
    meta_assert(fv_meta_check($dir,$admin,'finalvit',false,$http),'Check reads Meta metadata and actual insights');
    meta_assert($requests===['','/insights'] && fv_connections_read($dir,'finalvit')['meta']['report']===null,'Connection test does not update the report');
    meta_assert(fv_meta_check($dir,$admin,'finalvit',true,$http),'Synchronization succeeds');
    $state=fv_connections_read($dir,'finalvit')['meta'];
    $report=$state['report'];
    meta_assert($state['state']==='success' && $report['cost']==28.5 && $report['impressions']===1210 && $report['clicks']===80 && $report['purchases']==2
        && $report['purchase_value']==91.2 && abs($report['roas']-3.2)<0.00001,'Report preserves account metrics without doubling overlapping purchase action types');
    meta_assert(!str_contains(json_encode($state),$token),'Public status omits secret token');
    $empty=fv_meta_report(fv_meta_read($dir)['finalvit'],['currency'=>'EUR','timezone_name'=>'America/Los_Angeles'],static fn()=>['data'=>[]],new DateTimeImmutable('2026-12-10T01:00:00Z'));
    meta_assert($empty['start']==='2026-11-11' && $empty['end']==='2026-12-08' && $empty['impressions']===0 && $empty['roas']===null,'Zero activity is reported over full account-local days');
    $missing=fv_meta_purchase([['action_type'=>'purchase','value'=>'1']],[]);
    meta_assert($missing===[1.0,null,'purchase'],'Missing value for tracked purchases stays unavailable');
    meta_assert(!fv_meta_check($dir,$admin,'finalvit',true,static fn()=>throw new FVMetaApiException(400,190)),'Expired token fails live synchronization');
    $failed=fv_connections_read($dir,'finalvit')['meta'];
    meta_assert($failed['state']==='required' && $failed['last_success_at']===$state['last_success_at'] && $failed['report']===$report,'Expired credentials keep last successful data');
    fv_meta_configure($dir,$admin,'finalvit','1234567890','new_Meta_access_token_abc123');
    meta_assert(fv_connections_read($dir,'finalvit')['meta']['report']===$report,'Replacing token for the same account preserves the report');
    fv_meta_configure($dir,$admin,'finalvit','1234567891','new_Meta_access_token_abc123');
    meta_assert(fv_connections_read($dir,'finalvit')['meta']['report']===null,'Changing account discards the previous account report');
    fv_meta_disconnect($dir,$admin,'finalvit');
    meta_assert(fv_connections_read($dir,'finalvit')['meta']['state']==='disconnected','Disconnect clears saved access');
    echo "Meta account scoping, private token storage, live-read contract and report retention OK\n";
} finally {
    foreach (glob($dir.'/*')?:[] as $file) unlink($file);
    rmdir($dir);
}
