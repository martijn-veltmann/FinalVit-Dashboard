<?php
declare(strict_types=1);
require_once __DIR__.'/portal-meta-ads.php';

const FV_META_SOCIAL = [
    'facebook' => ['name'=>'Facebook Insights', 'id_label'=>'Facebook-pagina-ID', 'store'=>'facebook'],
    'instagram' => ['name'=>'Instagram Insights', 'id_label'=>'Instagram-account-ID', 'store'=>'instagram'],
];

function fv_social_id(string $value): string
{
    $value=trim($value);
    if (!preg_match('/\A[1-9][0-9]{0,20}\z/',$value)) {
        throw new InvalidArgumentException('Vul het numerieke pagina- of account-ID uit Meta in.');
    }
    return $value;
}

function fv_social_status(array $channels, string $scope): array
{
    $record=$channels[$scope]??[];
    $ready=$scope!=='all' && isset($record['account'],$record['token']);
    $check=$record['check']??null;
    if (!$check && isset($record['report']['synced_at'])) {
        $check=['state'=>'required','last_success_at'=>$record['report']['synced_at']];
    }
    return fv_connection_status($check,null,$ready ? null : 'disconnected',$scope==='all'
        ? 'Selecteer een verkoopkanaal om dit account te verbinden.' : 'Vul het ID en een toegangstoken voor Insights in.')
        + ['can_test'=>$ready,'can_sync'=>$ready,'property'=>$record['account']??'','report'=>$record['report']??null];
}

function fv_social_configure(string $dir, array $actor, string $channel, string $service, ?string $account, string $token=''): void
{
    fv_meta_admin($actor);
    if (!in_array($channel,array_column(fv_channels_load($dir),'id'),true)) throw new InvalidArgumentException('Onbekend verkoopkanaal.');
    $store=FV_META_SOCIAL[$service]['store']??throw new InvalidArgumentException('Onbekende koppeling.');
    $account=$account===null ? null : fv_social_id($account);
    $token=trim($token)==='' ? '' : fv_meta_token($token);
    fv_meta_locked($dir,static function(array $channels) use($dir,$channel,$store,$account,$token):void {
        if ($account===null) {
            unset($channels[$channel]);
            fv_meta_write($dir,$channels,$store);
            return;
        }
        $old=$channels[$channel]??[];
        $sameAccount=($old['account']??null)===$account;
        if ($token==='' && !$sameAccount) throw new InvalidArgumentException('Vul een toegangstoken in voor dit account.');
        $token=$token==='' ? $old['token'] : $token;
        if ($sameAccount && $token===$old['token']) return;
        $channels[$channel]=['account'=>$account,'token'=>$token];
        if ($sameAccount) {
            $channels[$channel]+=array_intersect_key($old,array_flip(['report','followers_baseline']));
        }
        fv_meta_write($dir,$channels,$store);
    },$store);
}

function fv_social_http(string $service, string $account, string $resource, array $query, string $token): array
{
    $base=match($service) {
        'facebook'=>FV_META_GRAPH,
        'instagram'=>'https://graph.instagram.com/v27.0/',
        default=>throw new InvalidArgumentException('Onbekende koppeling.'),
    };
    if (!in_array($resource,['','/insights'],true)) throw new InvalidArgumentException('Onbekende Insights-bron.');
    return fv_meta_graph_request($base.fv_social_id($account).$resource,$query,$token);
}

function fv_social_metric(mixed $value): ?int
{
    return $value===null ? null : (int)fv_meta_measure($value,true);
}

function fv_social_facebook_metrics(array $items, DateTimeImmutable $until): array
{
    $metrics=['views'=>null,'reach'=>null,'interactions'=>null];
    $names=['page_media_view'=>'views','page_total_media_view_unique'=>'reach','page_post_engagements'=>'interactions'];
    $rows=[];
    foreach ($items as $item) {
        $name=$item['name']??null;
        $key=is_string($name) ? ($names[$name]??null) : null;
        if (!$key || ($item['period']??null)!=='days_28' || !is_array($item['values']??null)) continue;
        foreach ($item['values'] as $point) {
            $timestamp=is_string($point['end_time']??null) ? strtotime($point['end_time']) : false;
            if ($timestamp!==false && $timestamp<=$until->getTimestamp() && $timestamp>=$until->modify('-3 days')->getTimestamp()) {
                $rows[$timestamp][$key]=fv_social_metric($point['value']??null);
            }
        }
    }
    krsort($rows,SORT_NUMERIC);
    $date=array_key_first($rows);
    return $date===null ? [$until,$metrics] : [$until->setTimestamp($date),$rows[$date]+$metrics];
}

function fv_social_report(string $service, array $record, callable $http, ?DateTimeImmutable $now=null): array
{
    $instagram=$service==='instagram';
    $zone=$instagram ? 'UTC' : 'America/Los_Angeles';
    $until=($now??new DateTimeImmutable('now'))->setTimezone(new DateTimeZone($zone))->setTime(0,0);
    $since=$until->modify('-28 days');
    $get=static fn(string $resource,array $query):array=>$http($service,$record['account'],$resource,$query,$record['token']);
    $account=$get('', ['fields'=>$instagram ? 'id,user_id,username,followers_count' : 'id,name,followers_count']);
    $ids=[(string)($account['id']??'')];
    if ($instagram) $ids[]=(string)($account['user_id']??'');
    if (!in_array($record['account'],$ids,true)) throw new RuntimeException('Meta bevestigt het ingestelde account niet.');
    $followers=fv_social_metric($account['followers_count']??null);
    if ($instagram) {
        $response=$get('/insights',[
            'metric'=>'views,reach,total_interactions','metric_type'=>'total_value','period'=>'day',
            'since'=>$since->getTimestamp(),'until'=>$until->getTimestamp(),
        ]);
        if (!is_array($response['data']??null)) throw new RuntimeException('Ongeldig Instagram Insights-antwoord.');
        $metrics=['views'=>null,'reach'=>null,'interactions'=>null];
        $names=['views'=>'views','reach'=>'reach','total_interactions'=>'interactions'];
        foreach ($response['data'] as $item) {
            $name=$item['name']??null;
            $key=is_string($name) ? ($names[$name]??null) : null;
            if ($key) $metrics[$key]=fv_social_metric($item['total_value']['value']??null);
        }
    } else {
        $query=['metric'=>'page_media_view,page_total_media_view_unique','period'=>'days_28',
            'since'=>$until->modify('-4 days')->getTimestamp(),'until'=>$until->getTimestamp()+1];
        $response=$get('/insights',$query);
        if (!is_array($response['data']??null)) throw new RuntimeException('Ongeldig Facebook Insights-antwoord.');
        [$until,$metrics]=fv_social_facebook_metrics($response['data'],$until);
        $since=$until->modify('-28 days');
        try {
            $response=$get('/insights',['metric'=>'page_post_engagements']+$query);
            if (!is_array($response['data']??null)) throw new RuntimeException('Ongeldig Facebook Insights-antwoord.');
            [$interactionsUntil,$interactionMetrics]=fv_social_facebook_metrics($response['data'],$until);
            if ($interactionsUntil==$until) $metrics['interactions']=$interactionMetrics['interactions'];
        } catch (FVMetaApiException $error) {
            if ($error->httpStatus!==400 || $error->apiCode!==100) throw $error;
        }
    }
    return [
        'start'=>$since->format('Y-m-d'),'end'=>$until->modify('-1 day')->format('Y-m-d'),'time_zone'=>$zone,'synced_at'=>gmdate('c'),
        ...$metrics,'followers'=>$followers,'followers_change'=>null,'followers_since'=>null,
    ];
}

function fv_social_check(string $dir, array $actor, string $scope, string $service, bool $sync=false, ?callable $http=null): bool
{
    fv_meta_admin($actor);
    if (!in_array($scope,array_column(fv_channels_load($dir),'id'),true)) throw new InvalidArgumentException('Onbekend verkoopkanaal.');
    $store=FV_META_SOCIAL[$service]['store']??throw new InvalidArgumentException('Onbekende koppeling.');
    $http??='fv_social_http';
    return fv_meta_locked($dir,static function(array $channels) use($dir,$scope,$service,$store,$sync,$http):bool {
        if (!fv_social_status($channels,$scope)['can_test']) throw new InvalidArgumentException('Configureer eerst Insights voor dit verkoopkanaal.');
        $record=$channels[$scope];
        $saved=$record['report']??[];
        $previous=$record['check']??['last_success_at'=>$saved['synced_at']??null];
        try {
            $report=fv_social_report($service,$record,$http);
            if ($sync) {
                if ($report['followers']!==null) {
                    $baseline=$record['followers_baseline']??null;
                    if (!$baseline || substr($report['synced_at'],0,10)!==substr($saved['synced_at']??'',0,10)) {
                        $baseline=isset($saved['followers']) ? ['count'=>$saved['followers'],'at'=>$saved['synced_at']] : $baseline;
                    }
                    if ($baseline) {
                        $report['followers_change']=$report['followers']-$baseline['count'];
                        $report['followers_since']=$baseline['at'];
                    }
                    $record['followers_baseline']=$baseline;
                }
                $record['report']=$report;
            }
            $record['check']=fv_connection_attempt($previous,'success');
        } catch (Exception $error) {
            $access=$error instanceof FVMetaApiException && $error->needsAccess();
            $message=$error instanceof FVMetaApiException ? $error->getMessage() : 'Insights-controle mislukt. Probeer opnieuw.';
            if ($access) $message.=' Controleer het token en de leesrechten voor dit account.';
            $record['check']=fv_connection_attempt($previous,$access?'required':'error',$message);
        }
        $channels[$scope]=$record;
        fv_meta_write($dir,$channels,$store);
        return $record['check']['state']==='success';
    },$store);
}
