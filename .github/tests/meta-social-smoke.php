<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit(1);
require __DIR__.'/../../portal-connections.php';

function social_assert(bool $ok, string $message): void
{
    if (!$ok) throw new LogicException($message);
}

$dir=sys_get_temp_dir().'/holomed-social-'.bin2hex(random_bytes(6));
mkdir($dir,0700);
$admin=['id'=>1,'role'=>'admin','must_change'=>0];
$token='fixture_facebook_page_token';
$igToken='fixture_instagram_login_token';
$adsToken='fixture_separate_ads_token';
try {
    fv_meta_configure($dir,$admin,'finalvit','300',$adsToken);
    fv_social_configure($dir,$admin,'finalvit','facebook','123',$token);
    fv_social_configure($dir,$admin,'finalvit','instagram','456',$igToken);
    $states=fv_connections_read($dir,'finalvit');
    social_assert($states['facebook']['state']==='required' && $states['instagram']['state']==='required','Configured providers require an API check');
    social_assert(!fv_connections_read($dir,'all')['facebook']['can_test'] && !fv_connections_read($dir,'levertraan')['instagram']['can_test'],'Channels are isolated');
    social_assert((fileperms($dir.'/holomed-meta-facebook.json')&0777)===0600,'Tokens are stored privately');
    social_assert(!str_contains(json_encode($states,JSON_THROW_ON_ERROR),$token),'Status excludes credentials');
    $now=new DateTimeImmutable('2026-12-10T01:00:00Z');
    $fb=static function($service,$id,$path,$query,$credential) use($token):array {
        social_assert($service==='facebook' && $id==='123' && $credential===$token,'Facebook uses only its own account and token');
        if ($path==='') return ['id'=>'123','followers_count'=>200];
        social_assert($path==='/insights' && $query['period']==='days_28','Facebook requests an actual 28-day reach value');
        if ($query['metric']==='page_post_engagements') throw new FVMetaApiException(400,100);
        $end=gmdate('c',$query['until']-1-86400);
        return ['data'=>[
            ['name'=>'page_media_view','period'=>'days_28','values'=>[['end_time'=>$end,'value'=>400]]],
            ['name'=>'page_total_media_view_unique','period'=>'days_28','values'=>[['end_time'=>$end,'value'=>280]]],
        ]];
    };
    $report=fv_social_report('facebook',fv_meta_read($dir,'facebook')['finalvit'],$fb,$now);
    social_assert($report['start']==='2026-11-10' && $report['end']==='2026-12-07'
        && $report['interactions']===null && $report['views']===400 && $report['reach']===280,'Facebook uses the actual available period and preserves missing data');
    $ig=static function($service,$id,$path,$query,$credential) use($igToken):array {
        social_assert($service==='instagram' && $id==='456' && $credential===$igToken,'Instagram uses its own token and account');
        if ($path==='') return ['id'=>'987','user_id'=>'456','followers_count'=>30];
        social_assert($path==='/insights' && $query['metric_type']==='total_value' && $query['period']==='day'
            && $query['until']-$query['since']===28*86400,'Instagram asks for unique period totals over 28 complete UTC days');
        return ['data'=>[
            ['name'=>'views','total_value'=>['value'=>0]],
            ['name'=>'reach','total_value'=>['value'=>0]],
        ]];
    };
    social_assert(fv_social_check($dir,$admin,'finalvit','instagram',false,$ig),'Test validates real insights payload');
    social_assert(fv_connections_read($dir,'finalvit')['instagram']['report']===null,'Test does not overwrite report');
    social_assert(fv_social_check($dir,$admin,'finalvit','instagram',true,$ig),'Instagram synchronizes');
    $saved=fv_connections_read($dir,'finalvit')['instagram']['report'];
    social_assert($saved['views']===0 && $saved['reach']===0 && $saved['interactions']===null
        && $saved['followers']===30 && $saved['followers_change']===null,'Zero activity is distinct from missing data');
    $records=fv_meta_read($dir,'instagram');
    $records['finalvit']['report']['synced_at']='2026-01-01T10:00:00Z';
    fv_meta_write($dir,$records,'instagram');
    $grown=static function(...$args) use ($ig):array {
        $result=$ig(...$args);
        return $args[2]==='' ? array_replace($result,['followers_count'=>34]) : $result;
    };
    social_assert(fv_social_check($dir,$admin,'finalvit','instagram',true,$grown),'A later report can compare follower snapshots');
    $saved=fv_connections_read($dir,'finalvit')['instagram']['report'];
    social_assert($saved['followers_change']===4 && $saved['followers_since']==='2026-01-01T10:00:00Z','Follower change uses an actual dated snapshot');
    social_assert(!fv_social_check($dir,$admin,'finalvit','instagram',true,static fn()=>throw new FVMetaApiException(400,190)),'Expired token cannot synchronize');
    $failed=fv_connections_read($dir,'finalvit')['instagram'];
    social_assert($failed['state']==='required' && $failed['last_success_at'] && $failed['report']===$saved,'Failure keeps report and last success');
    fv_social_configure($dir,$admin,'finalvit','instagram','456','fixture_replacement_instagram_token');
    social_assert(fv_connections_read($dir,'finalvit')['instagram']['report']===$saved,'Replacing a token keeps statistics for the same account');
    fv_social_configure($dir,$admin,'finalvit','instagram','457','fixture_replacement_instagram_token');
    social_assert(fv_connections_read($dir,'finalvit')['instagram']['report']===null,'Switching Instagram accounts clears old statistics');
    fv_social_configure($dir,$admin,'finalvit','instagram',null);
    social_assert(fv_meta_read($dir,'facebook')['finalvit']['token']===$token && fv_meta_read($dir)['finalvit']['token']===$adsToken,'Disconnecting Instagram does not change Facebook or Meta Ads');
    echo "Facebook and Instagram Insights API contracts, scope, missing metrics and report retention OK\n";
} finally {
    foreach (glob($dir.'/*')?:[] as $file) unlink($file);
    rmdir($dir);
}
