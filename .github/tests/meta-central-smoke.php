<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit(1);
require __DIR__.'/../../portal-connections.php';

function central_assert(bool $ok,string $message): void
{
    if (!$ok) throw new LogicException($message);
}
// The standard page policy keeps Origin on same-origin form submissions.
require_once __DIR__.'/../../portal-auth.php';
$source=file_get_contents(__DIR__.'/../../meta-central-connect.php');
central_assert(str_contains($source,"fv_page_start('Meta Central','Instellingen · Koppelingen · '.\$channelName,\$error,\$notice);"),'Meta Central must use the standard same-origin referrer policy');
$csrf=str_repeat('a',64);
$_SERVER['HTTPS']='on';
$_SERVER['HTTP_HOST']='portal.example.test';
$_COOKIE['__Host-fv_form']=$csrf;
$_POST['csrf']=$csrf;
$_SERVER['HTTP_ORIGIN']='https://portal.example.test';
fv_form_check();
foreach (['null','https://other.example.test'] as $origin) {
    $_SERVER['HTTP_ORIGIN']=$origin;
    $blocked=false;
    try {fv_form_check();} catch (RuntimeException $e) {$blocked=true;}
    central_assert($blocked,'Invalid origin must still be rejected');
}
$_SERVER['HTTP_ORIGIN']='https://portal.example.test';
$_POST['csrf']=str_repeat('b',64);
$blocked=false;
try {fv_form_check();} catch (RuntimeException $e) {$blocked=true;}
central_assert($blocked,'Invalid CSRF token must still be rejected');
unset($_POST['csrf'],$_COOKIE['__Host-fv_form'],$_SERVER['HTTP_ORIGIN']);
$dir=sys_get_temp_dir().'/holomed-central-'.bin2hex(random_bytes(6));
mkdir($dir,0700);
$admin=['id'=>1,'role'=>'admin','must_change'=>0];
$token='fixture_central_system_token_123';
$oldAds='fixture_legacy_ads_token_123';
$pageToken='fixture_derived_page_token_123';
try {
    fv_meta_configure($dir,$admin,'finalvit','300',$oldAds);
    fv_central_configure($dir,$admin,'finalvit','999',$token);
    central_assert((fileperms($dir.'/holomed-meta-central.json')&0777)===0600,'Private central storage');
    try {
        fv_central_configure($dir,['id'=>2,'role'=>'member','must_change'=>0],'finalvit','999',$token);
        throw new LogicException('Member unexpectedly allowed');
    } catch (RuntimeException $e) {central_assert($e->getMessage()!=='Member unexpectedly allowed','Admin required');}
    $list=static function($path,$query,$credential)use($token):array {
        central_assert($credential===$token,'Discovery uses central token');
        return match($path) {
            'me/accounts'=>isset($query['after'])
                ? ['data'=>[['id'=>'222','name'=>'English']]]
                : ['data'=>[['id'=>'111','name'=>'Nederlands']],'paging'=>['next'=>'https://example.invalid/do-not-follow','cursors'=>['after'=>'cursor']]],
            '999/owned_instagram_accounts'=>['data'=>[['id'=>'333','username'=>'nl'],['id'=>'444','username'=>'en']]],
            'me/adaccounts'=>['data'=>[['id'=>'act_300','name'=>'FinalVit Ads']]],
            '999/owned_product_catalogs'=>['data'=>[['id'=>'555','name'=>'Catalogus']]],
            '999/owned_pixels'=>['data'=>[['id'=>'666','name'=>'Pixel']]],
            default=>throw new LogicException('Unexpected discovery path '.$path),
        };
    };
    foreach (FV_META_CENTRAL_TYPES as $type=>$name) fv_central_discover($dir,$admin,'finalvit',$type,$list);
    central_assert(count(fv_central_get($dir,'finalvit')['inventory']['facebook']['items'])===2,'Cursor pagination');
    foreach ([['facebook','111','nl'],['facebook','222','en'],['instagram','333','nl'],['instagram','444','en'],['ads','300','all'],['catalog','555','all'],['pixel','666','all']] as [$type,$id,$lang]) {
        fv_central_assign($dir,$admin,'finalvit',$type,$id,$lang);
    }
    $http=static function($path,$query,$credential)use($token,$pageToken):array {
        if ($path==='me/accounts') {
            central_assert($credential===$token,'Page token derived from system user');
            return ['data'=>[['id'=>'111','access_token'=>$pageToken],['id'=>'222','access_token'=>$pageToken]]];
        }
        if (in_array($path,['111','222','111/insights','222/insights'],true)) {
            central_assert($credential===$pageToken,'Page API uses derived credential');
            if (!str_contains($path,'/')) return ['id'=>$path,'followers_count'=>10];
            if ($query['metric']==='page_post_engagements') return ['data'=>[]];
            return ['data'=>[['name'=>'page_media_view','period'=>'days_28','values'=>[['end_time'=>gmdate('c',$query['until']-1),'value'=>15]]]]];
        }
        central_assert($credential===$token,'Other assets use central token');
        if (in_array($path,['333','444'],true)) {
            central_assert($query['fields']==='id,username,followers_count','Facebook-hosted IG profile fields');
            return ['id'=>$path,'followers_count'=>20];
        }
        if (in_array($path,['333/insights','444/insights'],true)) {
            return ['data'=>[['name'=>'reach','total_value'=>['value'=>22]],['name'=>'views','total_value'=>['value'=>30]]]];
        }
        if ($path==='act_300') return ['account_id'=>'300','currency'=>'EUR','timezone_name'=>'Europe/Amsterdam'];
        if ($path==='act_300/insights') {
            $range=json_decode($query['time_range'],true,4,JSON_THROW_ON_ERROR);
            return ['data'=>[['date_start'=>$range['since'],'date_stop'=>$range['until'],'spend'=>'12','impressions'=>'20','clicks'=>'2']]];
        }
        if ($path==='555') return ['id'=>'555','name'=>'Catalogus','product_count'=>5,'feed_count'=>2];
        if ($path==='666') {
            if ($query['fields']==='id,last_fired_time') throw new FVMetaApiException(400,100);
            return ['id'=>'666','name'=>'Pixel'];
        }
        throw new LogicException('Unexpected report path '.$path);
    };
    central_assert(fv_central_check($dir,$admin,'finalvit','facebook','111',true,$http),'NL Facebook sync');
    central_assert(fv_central_status(fv_central_get($dir,'finalvit'),'facebook')['state']==='required','Untested EN keeps group non-green');
    central_assert(fv_central_check($dir,$admin,'finalvit','facebook','222',true,$http),'EN Facebook sync');
    foreach ([['instagram','333'],['instagram','444'],['catalog','555'],['pixel','666'],['ads','300']] as [$type,$id]) {
        central_assert(fv_central_check($dir,$admin,'finalvit',$type,$id,true,$http),'Sync '.$type);
    }
    $status=fv_connections_read($dir,'finalvit');
    central_assert($status['facebook']['state']==='success'&&count($status['facebook']['accounts'])===2,'Facebook accounts distinct');
    central_assert($status['instagram']['accounts'][1]['language']==='en','English account retained');
    central_assert($status['meta_catalog']['accounts'][0]['report']['product_count']===5,'Catalog counts');
    central_assert($status['meta_pixel']['accounts'][0]['report']['last_fired_at']===null,'Unknown signal is not fabricated');
    central_assert(empty($status['meta']['central']),'Existing ads remains active');
    fv_central_activate_ads($dir,$admin,'finalvit','300');
    $status=fv_connections_read($dir,'finalvit');
    central_assert($status['meta']['central']&&(float)$status['meta']['report']['cost']===12.0,'Explicit opt-in to verified ads');
    central_assert(fv_meta_read($dir)['finalvit']['token']===$oldAds,'Legacy token preserved');
    central_assert(!str_contains(json_encode($status,JSON_THROW_ON_ERROR),$token)&&!str_contains(json_encode($status,JSON_THROW_ON_ERROR),$pageToken),'No credentials in statuses');
    central_assert(fv_connections_read($dir,'levertraan')['meta_catalog']['state']==='disconnected','Channel isolation');
    central_assert(!fv_central_check($dir,$admin,'finalvit','instagram','444',true,static fn()=>throw new FVMetaApiException(400,190)),'Token failure is recorded');
    $failed=fv_connections_read($dir,'finalvit')['instagram'];
    central_assert($failed['state']==='required'&&$failed['accounts'][1]['report']['reach']===22,'Report retained on failure');
    fv_central_activate_ads($dir,$admin,'finalvit',null);
    central_assert(empty(fv_connections_read($dir,'finalvit')['meta']['central']),'Legacy source restored');
    fv_central_configure($dir,$admin,'finalvit','999','fixture_replacement_central_token_123');
    central_assert(fv_connections_read($dir,'finalvit')['facebook']['state']==='required','New token requires fresh checks');
    echo "Central Meta assets, isolated storage, page tokens, reports and explicit Ads migration OK\n";
} finally {
    foreach (glob($dir.'/*')?:[] as $file) unlink($file);
    rmdir($dir);
}
