<?php
declare(strict_types=1);
require_once __DIR__.'/portal-google.php';
require_once __DIR__.'/portal-channels.php';

const FV_MERCHANT_API = 'https://merchantapi.googleapis.com';

function fv_merchant_account_id(string $value): string
{
    $value = trim($value);
    if (!preg_match('/\A[1-9][0-9]{0,18}\z/', $value)) {
        throw new InvalidArgumentException('Gebruik het numerieke Merchant Center-ID van het verkoopkanaal.');
    }
    return $value;
}

function fv_merchant_configure(string $dir, array $actor, string $channel, string $account): void
{
    fv_google_admin($actor);
    if (!in_array($channel, array_column(fv_channels_load($dir), 'id'), true)) {
        throw new InvalidArgumentException('Onbekend verkoopkanaal.');
    }
    $account = trim($account) === '' ? '' : fv_merchant_account_id($account);
    fv_google_locked($dir, static function (array $s) use ($dir, $channel, $account): void {
        if (($s['merchant'][$channel]['account'] ?? '') === $account) return;
        if ($account === '') unset($s['merchant'][$channel]);
        else $s['merchant'][$channel] = ['account' => $account];
        fv_google_write($dir, $s);
    });
}

function fv_merchant_status(array $s, string $channel): array
{
    $record = $s['merchant'][$channel] ?? [];
    $token = $s['tokens'];
    $reason = match (true) {
        !$s['config'] || !$token || ($token['reauth_required'] ?? false) => 'Verbind eerst het centrale Google-account.',
        !fv_google_has_merchant($token) => 'Geef de centrale Google-koppeling extra toestemming voor Merchant Center.',
        $channel === 'all' => 'Selecteer een verkoopkanaal om Merchant Center te testen of te synchroniseren.',
        empty($record['account']) => 'Vul het Merchant Center-ID van dit verkoopkanaal in.',
        default => '',
    };
    $ready = $reason === '';
    $check = $record['check'] ?? null;
    if (!$check && isset($record['report']['synced_at'])) {
        $check = ['state' => 'required', 'last_success_at' => $record['report']['synced_at']];
    }
    return fv_connection_status($check, null, $ready ? null : 'required', $reason)
        + ['can_test'=>$ready,'can_sync'=>$ready,'property'=>$record['account']??'','report'=>$record['report']??null];
}

function fv_merchant_register(string $dir, array $actor, string $channel, ?callable $http = null): void
{
    fv_google_admin($actor);
    $http ??= 'fv_google_http';
    fv_google_locked($dir, static function (array $s) use ($dir, $channel, $http): void {
        if (!fv_merchant_status($s, $channel)['can_test']) throw new InvalidArgumentException('Sla het Merchant Center-ID op en geef toestemming voordat je het project registreert.');
        $account = fv_merchant_account_id($s['merchant'][$channel]['account']);
        $token = fv_google_access_locked($dir, $s, $http);
        // Link the OAuth client's project. No developer email, users or contacts are added.
        $result = $http(FV_MERCHANT_API.'/accounts/v1/accounts/'.$account.'/developerRegistration:registerGcp', $token, new stdClass(), false);
        if (($result['name'] ?? '') !== 'accounts/'.$account.'/developerRegistration' || empty($result['gcpIds'])) {
            throw new RuntimeException('Google heeft de projectregistratie niet bevestigd.');
        }
    });
}

function fv_merchant_count(mixed $value): int
{
    if (!is_int($value) && (!is_string($value) || !ctype_digit($value))) throw new RuntimeException('Ongeldige Merchant-producttelling.');
    if ($value < 0 || (float)$value >= PHP_INT_MAX) throw new RuntimeException('Merchant-producttelling valt buiten het bereik.');
    return (int)$value;
}

function fv_merchant_text(mixed $value, int $limit): string
{
    if (!is_string($value) && !is_int($value)) return '';
    return preg_match('/\A.{0,'.$limit.'}/us', trim((string)$value), $match) ? $match[0] : '';
}

function fv_merchant_report(string $account, string $token, callable $http, bool $probe = false): array
{
    $params = http_build_query([
        'pageSize'=>$probe ? 1 : 25,
        'fields'=>'nextPageToken,aggregateProductStatuses(reportingContext,country,stats,itemLevelIssues(code,severity,attribute,description,productCount))',
    ], '', '&', PHP_QUERY_RFC3986);
    $root = '/accounts/'.$account;
    [$statuses,$marketsPartial] = fv_google_pages(FV_MERCHANT_API.'/issueresolution/v1'.$root.'/aggregateProductStatuses?'.$params, 'aggregateProductStatuses', $token, $http, $probe ? 1 : 4);
    [$sources,$sourcesPartial] = fv_google_pages(FV_MERCHANT_API.'/datasources/v1'.$root.'/dataSources?pageSize='.($probe ? 1 : 50).'&fields=nextPageToken,dataSources(dataSourceId,displayName,input)', 'dataSources', $token, $http, 1);

    $markets = $issues = $feeds = [];
    foreach ($statuses as $row) {
        $country = $row['country'] ?? '';
        $context = $row['reportingContext'] ?? '';
        if (!is_string($country) || !preg_match('/\A(?:[A-Z]{2}|[0-9]{3})\z/', $country)
            || !is_string($context) || !preg_match('/\A[A-Z_]{1,60}\z/', $context) || !is_array($row['stats']??[])) {
            throw new RuntimeException('Onverwacht antwoord met Merchant-productstatussen.');
        }
        $stats = $row['stats'] ?? [];
        $markets[] = ['country'=>$country,'context'=>$context,
            'active'=>fv_merchant_count($stats['activeCount']??0),'pending'=>fv_merchant_count($stats['pendingCount']??0),
            'disapproved'=>fv_merchant_count($stats['disapprovedCount']??0),'expiring'=>fv_merchant_count($stats['expiringCount']??0)];
        foreach ($row['itemLevelIssues'] ?? [] as $issue) {
            if (!is_array($issue)) throw new RuntimeException('Ongeldige Merchant-productmelding.');
            $issues[] = ['country'=>$country,'context'=>$context,'code'=>fv_merchant_text($issue['code']??'',100),
                'severity'=>fv_merchant_text($issue['severity']??'',40),'attribute'=>fv_merchant_text($issue['attribute']??'',80),
                'description'=>fv_merchant_text($issue['description']??'',180),'affected_products'=>fv_merchant_count($issue['productCount']??0)];
        }
    }
    usort($issues, static fn(array $a,array $b):int=>($b['severity']==='DISAPPROVED')<=>($a['severity']==='DISAPPROVED') ?: $b['affected_products']<=>$a['affected_products']);
    foreach ($sources as $row) {
        $feeds[] = ['id'=>fv_merchant_text($row['dataSourceId']??'',24),'name'=>fv_merchant_text($row['displayName']??'',120),
            'input'=>fv_merchant_text($row['input']??'',40)];
    }
    return ['synced_at'=>gmdate('c'),'markets'=>$markets,'issues'=>array_slice($issues,0,25),'data_sources'=>$feeds,
        'markets_partial'=>$marketsPartial,'issues_partial'=>$marketsPartial||count($issues)>25,'sources_partial'=>$sourcesPartial];
}

function fv_merchant_check(string $dir, array $actor, string $channel, bool $sync = false, ?callable $http = null): bool
{
    fv_google_admin($actor);
    $http ??= 'fv_google_http';
    return fv_google_locked($dir, static function (array $s) use ($dir, $channel, $sync, $http): bool {
        if (!fv_merchant_status($s, $channel)['can_test']) throw new InvalidArgumentException('Configureer eerst Merchant Center voor dit verkoopkanaal.');
        $record = $s['merchant'][$channel];
        $account = fv_merchant_account_id($record['account']);
        $previous = $record['check'] ?? ['last_success_at'=>$record['report']['synced_at']??null];
        try {
            $token = fv_google_access_locked($dir, $s, $http);
            $result = $http(FV_MERCHANT_API.'/accounts/v1/accounts/'.$account, $token, null, false);
            if (($result['name'] ?? '') !== 'accounts/'.$account) throw new RuntimeException('Google bevestigde het opgegeven Merchant Center-account niet.');
            $report = fv_merchant_report($account, $token, $http, !$sync);
            if ($sync) $record['report'] = $report;
            $record['check'] = fv_connection_attempt($previous, 'success');
        } catch (RuntimeException $e) {
            $access = ($s['tokens']['reauth_required']??false) || ($e instanceof FVGoogleHttpException && in_array($e->httpStatus,[401,403,404],true));
            $message = $e instanceof FVGoogleHttpException ? $e->getMessage() : 'Merchant Center-controle mislukt. Probeer opnieuw.';
            if ($access) $message .= ' Controleer het account-ID, de Google-toestemming, Merchant API-activering en de Cloud-projectregistratie.';
            $record['check'] = fv_connection_attempt($previous, $access?'required':'error', $message);
        }
        $s['merchant'][$channel] = $record;
        fv_google_write($dir, $s);
        return $record['check']['state'] === 'success';
    });
}
