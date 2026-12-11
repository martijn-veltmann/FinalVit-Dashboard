<?php
declare(strict_types=1);
require_once __DIR__.'/portal-connection-status.php';
require_once __DIR__.'/portal-channels.php';

const FV_META_GRAPH = 'https://graph.facebook.com/v27.0/';

final class FVMetaApiException extends RuntimeException
{
    public function __construct(public readonly int $httpStatus, public readonly int $apiCode)
    {
        parent::__construct('Meta API-controle mislukt (HTTP '.$httpStatus.($apiCode > 0 ? ', code '.$apiCode : '').').');
    }

    public function needsAccess(): bool
    {
        return in_array($this->httpStatus,[401,403,404],true) || in_array($this->apiCode,[10,102,190,200],true);
    }
}

function fv_meta_admin(array $actor): void
{
    if (($actor['role'] ?? '') !== 'admin' || (int)($actor['must_change'] ?? 1) !== 0 || (int)($actor['id'] ?? 0) < 1) {
        throw new RuntimeException('Alleen beheerders kunnen Meta Ads beheren.');
    }
}

function fv_meta_account(string $value): string
{
    $value = trim($value);
    if (!preg_match('/\A(?:act_)?([1-9][0-9]{0,20})\z/', $value, $match)) {
        throw new InvalidArgumentException('Vul het advertentieaccount-ID uit Meta Advertentiebeheer in.');
    }
    return $match[1];
}

function fv_meta_token(string $value): string
{
    $value=trim($value);
    if (!preg_match('/\A[A-Za-z0-9._|=-]{20,8192}\z/', $value)) {
        throw new InvalidArgumentException('Vul een geldig Meta-toegangstoken met ads_read in.');
    }
    return $value;
}

function fv_meta_read(string $dir, string $store='ads'): array
{
    $file=$dir.'/holomed-meta-'.$store.'.json';
    if (is_link($file)) throw new RuntimeException('Ongeldige Meta-privéopslag.');
    if (!file_exists($file)) return [];
    if (!is_file($file) || !is_readable($file) || filesize($file)>500000) throw new RuntimeException('Meta-opslag is niet beschikbaar.');
    $data=json_decode((string)file_get_contents($file),true,12,JSON_THROW_ON_ERROR);
    if (!is_array($data) || ($data['version']??null)!==1 || !is_array($data['channels']??null)) {
        throw new RuntimeException('Ongeldige Meta-opslag.');
    }
    return $data['channels'];
}

function fv_meta_locked(string $dir, callable $work, string $store='ads'): mixed
{
    $path=$dir.'/holomed-meta-'.$store.'.lock';
    if (is_link($path)) throw new RuntimeException('Ongeldige Meta-privéopslag.');
    $file=@fopen($path,'c+');
    if (!$file) throw new RuntimeException('Meta-opslag is niet beschikbaar.');
    try {
        if (!flock($file,LOCK_EX|LOCK_NB)) throw new RuntimeException('Er loopt al een actie voor deze Meta-koppeling. Probeer opnieuw.');
        @chmod($path,0600);
        return $work(fv_meta_read($dir,$store));
    } finally {
        fclose($file);
    }
}

function fv_meta_write(string $dir, array $channels, string $store='ads'): void
{
    $file=$dir.'/holomed-meta-'.$store.'.json';
    $tmp=tempnam($dir,'.meta-');
    if ($tmp===false || dirname($tmp)!==$dir) throw new RuntimeException('Meta-opslag is niet beschikbaar.');
    try {
        $json=json_encode(['version'=>1,'channels'=>$channels],JSON_THROW_ON_ERROR);
        if (strlen($json)>500000 || !chmod($tmp,0600) || file_put_contents($tmp,$json."\n")===false || !rename($tmp,$file)) {
            throw new RuntimeException('Meta Ads-instellingen opslaan mislukt.');
        }
    } finally {
        if (is_file($tmp)) @unlink($tmp);
    }
}

function fv_meta_configure(string $dir, array $actor, string $channel, string $account, string $token): void
{
    fv_meta_admin($actor);
    if (!in_array($channel,array_column(fv_channels_load($dir),'id'),true)) throw new InvalidArgumentException('Onbekend verkoopkanaal.');
    $account=fv_meta_account($account);
    $token=trim($token)==='' ? '' : fv_meta_token($token);
    fv_meta_locked($dir, static function (array $channels) use ($dir,$channel,$account,$token) {
        $current=$channels[$channel]??[];
        if ($token==='' && ($current['account']??'')!==$account) {
            throw new InvalidArgumentException('Vul een toegangstoken in als je het account voor dit kanaal voor het eerst instelt of vervangt.');
        }
        $token=$token==='' ? $current['token'] : $token;
        if ($account===($current['account']??'') && $token===($current['token']??'')) return;
        $record=['account'=>$account,'token'=>$token];
        if ($account===($current['account']??'') && isset($current['report'])) $record['report']=$current['report'];
        $channels[$channel]=$record;
        fv_meta_write($dir,$channels);
    });
}

function fv_meta_disconnect(string $dir, array $actor, string $channel): void
{
    fv_meta_admin($actor);
    if (!in_array($channel,array_column(fv_channels_load($dir),'id'),true)) throw new InvalidArgumentException('Onbekend verkoopkanaal.');
    fv_meta_locked($dir,static function(array $channels) use($dir,$channel) {
        if (!isset($channels[$channel])) return;
        unset($channels[$channel]);
        fv_meta_write($dir,$channels);
    });
}

function fv_meta_status(array $channels, string $scope): array
{
    $record=$channels[$scope]??[];
    $ready=$scope!=='all' && isset($record['account'],$record['token']);
    $check=$record['check']??null;
    if (!$check && isset($record['report']['synced_at'])) {
        $check=['state'=>'required','last_success_at'=>$record['report']['synced_at']];
    }
    $message=$scope==='all' ? 'Selecteer een verkoopkanaal om een Meta Ads-account te verbinden.' : 'Vul het advertentieaccount-ID en een token met ads_read in.';
    return fv_connection_status($check,null,$ready ? null : 'disconnected',$message)
        + ['can_test'=>$ready,'can_sync'=>$ready,'property'=>$record['account']??'','report'=>$record['report']??null];
}

function fv_meta_http(string $account, string $resource, array $query, string $token): array
{
    if (!in_array($resource,['','/insights'],true)) throw new InvalidArgumentException('Onbekende Meta Ads-bron.');
    return fv_meta_graph_request(FV_META_GRAPH.'act_'.fv_meta_account($account).$resource,$query,$token);
}

function fv_meta_graph_request(string $url, array $query, string $token): array
{
    if (!function_exists('curl_init')) throw new RuntimeException('PHP cURL ontbreekt.');
    $handle=curl_init($url.'?'.http_build_query($query,'','&',PHP_QUERY_RFC3986));
    $body='';
    curl_setopt_array($handle,[
        CURLOPT_HTTPHEADER=>['Accept: application/json','Authorization: Bearer '.fv_meta_token($token)],
        CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>12,
        CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_ENCODING=>'',
        CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk) use (&$body):int {
            if (strlen($body)+strlen($chunk)>1000000) return 0;
            $body.=$chunk;
            return strlen($chunk);
        },
    ]);
    $ok=curl_exec($handle);
    $status=(int)curl_getinfo($handle,CURLINFO_RESPONSE_CODE);
    curl_close($handle);
    if ($ok===false) throw new RuntimeException('Meta Ads is tijdelijk niet bereikbaar.');
    $data=json_decode($body,true,16,JSON_THROW_ON_ERROR);
    if ($status!==200 || isset($data['error'])) throw new FVMetaApiException($status,(int)($data['error']['code']??0));
    if (!is_array($data)) throw new RuntimeException('Onverwacht Meta Ads-antwoord.');
    return $data;
}

function fv_meta_measure(mixed $value, bool $integer=false): float|int
{
    if (!is_numeric($value) || !is_finite((float)$value) || (float)$value<0
        || ($integer && (!ctype_digit((string)$value) || (float)$value>=PHP_INT_MAX))) {
        throw new RuntimeException('Meta Ads geeft een ongeldige meetwaarde.');
    }
    return $integer ? (int)$value : (float)$value;
}

function fv_meta_purchase(array $rows, array $values): array
{
    $counts=array_column($rows,'value','action_type');
    $amounts=array_column($values,'value','action_type');
    foreach (['omni_purchase','purchase','offsite_conversion.fb_pixel_purchase'] as $type) {
        if (!array_key_exists($type,$counts)) continue;
        return [fv_meta_measure($counts[$type]),isset($amounts[$type]) ? fv_meta_measure($amounts[$type]) : null,$type];
    }
    return [0.0,0.0,null];
}

function fv_meta_report(array $record, array $account, callable $http, ?DateTimeImmutable $now=null): array
{
    $currency=$account['currency']??'';
    $zone=$account['timezone_name']??'';
    if (!is_string($currency) || !preg_match('/\A[A-Z]{3}\z/',$currency) || !is_string($zone) || $zone==='') {
        throw new RuntimeException('Meta Ads geeft geen rapportvaluta of tijdzone.');
    }
    $today=($now??new DateTimeImmutable('now'))->setTimezone(new DateTimeZone($zone));
    $start=$today->modify('-28 days')->format('Y-m-d');
    $end=$today->modify('-1 day')->format('Y-m-d');
    $payload=$http($record['account'],'/insights',[
        'level'=>'account','fields'=>'spend,impressions,clicks,actions,action_values,date_start,date_stop',
        'time_range'=>json_encode(['since'=>$start,'until'=>$end],JSON_THROW_ON_ERROR),
        'use_unified_attribution_setting'=>'true',
    ],$record['token']);
    $rows=$payload['data']??null;
    if (!is_array($rows) || !array_is_list($rows) || count($rows)>1 || !empty($payload['paging']['next'])) {
        throw new RuntimeException('Onverwacht Meta Ads-rapport.');
    }
    $row=$rows[0]??[];
    if (!is_array($row) || ($rows && (($row['date_start']??null)!==$start || ($row['date_stop']??null)!==$end))) {
        throw new RuntimeException('Meta Ads bevestigt de gekozen rapportperiode niet.');
    }
    $actions=$row['actions']??[];
    $values=$row['action_values']??[];
    if (!is_array($actions) || !is_array($values)) throw new RuntimeException('Ongeldige Meta Ads-aankoopgegevens.');
    [$purchases,$value,$metric]=fv_meta_purchase($actions,$values);
    $spend=fv_meta_measure($row['spend']??0);
    return [
        'start'=>$start,'end'=>$end,'currency'=>$currency,'time_zone'=>$zone,'synced_at'=>gmdate('c'),
        'cost'=>$spend,'impressions'=>fv_meta_measure($row['impressions']??0,true),'clicks'=>fv_meta_measure($row['clicks']??0,true),
        'purchases'=>$purchases,'purchase_value'=>$value,'purchase_metric'=>$metric,'roas'=>$spend>0 && $value!==null ? $value/$spend : null,
    ];
}

function fv_meta_check(string $dir, array $actor, string $scope, bool $sync=false, ?callable $http=null): bool
{
    fv_meta_admin($actor);
    if (!in_array($scope,array_column(fv_channels_load($dir),'id'),true)) throw new InvalidArgumentException('Onbekend verkoopkanaal.');
    $http??='fv_meta_http';
    return fv_meta_locked($dir,static function(array $channels) use($dir,$scope,$sync,$http):bool {
        if (!fv_meta_status($channels,$scope)['can_test']) throw new InvalidArgumentException('Configureer eerst Meta Ads voor dit verkoopkanaal.');
        $record=$channels[$scope];
        $previous=$record['check']??['last_success_at'=>$record['report']['synced_at']??null];
        try {
            $account=$http($record['account'],'',['fields'=>'account_id,currency,timezone_name'],$record['token']);
            if ((string)($account['account_id']??'')!==$record['account']) throw new RuntimeException('Meta bevestigt het ingestelde advertentieaccount niet.');
            $report=fv_meta_report($record,$account,$http);
            if ($sync) $record['report']=$report;
            $record['check']=fv_connection_attempt($previous,'success');
        } catch (Exception $e) {
            $access=$e instanceof FVMetaApiException && $e->needsAccess();
            $message=$e instanceof FVMetaApiException ? $e->getMessage() : 'Meta Ads-controle mislukt. Probeer opnieuw.';
            if ($access) $message.=' Controleer het token, ads_read en de rechten op het advertentieaccount.';
            $record['check']=fv_connection_attempt($previous,$access?'required':'error',$message);
        }
        $channels[$scope]=$record;
        fv_meta_write($dir,$channels);
        return $record['check']['state']==='success';
    });
}
