<?php
declare(strict_types=1);
require_once __DIR__.'/portal-google.php';
require_once __DIR__.'/portal-channels.php';

const FV_ADS_API_VERSION = 'v26';
const FV_ADS_REPORT_DAYS = 28;

function fv_ads_customer_id(string $value): string
{
    $value = trim($value);
    if (!preg_match('/\A(?:[0-9]{10}|[0-9]{3}-[0-9]{3}-[0-9]{4})\z/', $value)) {
        throw new InvalidArgumentException('Gebruik een Google Ads-klant-ID van tien cijfers.');
    }
    return str_replace('-', '', $value);
}

function fv_ads_configure_token(string $dir, array $actor, string $token): void
{
    fv_google_admin($actor);
    $token = trim($token);
    if (!preg_match('/\A[A-Za-z0-9_-]{10,128}\z/', $token)) {
        throw new InvalidArgumentException('Vul de ontwikkelaarstoken uit het Google Ads API Center in.');
    }
    fv_google_locked($dir, static function (array $s) use ($dir, $token): void {
        if (($s['ads']['developer_token'] ?? '') === $token) return;
        $s['ads']['developer_token'] = $token;
        foreach ($s['ads']['channels'] ?? [] as $id => $row) {
            unset($s['ads']['channels'][$id]['check']);
        }
        fv_google_write($dir, $s);
    });
}

function fv_ads_configure_channel(string $dir, array $actor, string $channel, string $customer, string $manager): void
{
    fv_google_admin($actor);
    if (!in_array($channel, array_column(fv_channels_load($dir), 'id'), true)) {
        throw new InvalidArgumentException('Onbekend verkoopkanaal.');
    }
    $customer = trim($customer) === '' ? '' : fv_ads_customer_id($customer);
    $manager = trim($manager) === '' ? '' : fv_ads_customer_id($manager);
    if ($manager !== '' && ($customer === '' || $manager === $customer)) {
        throw new InvalidArgumentException('Gebruik alleen een afzonderlijk bovenliggend manager-ID.');
    }
    fv_google_locked($dir, static function (array $s) use ($dir, $channel, $customer, $manager): void {
        $current = $s['ads']['channels'][$channel] ?? [];
        if (($current['customer'] ?? '') === $customer && ($current['manager'] ?? '') === $manager) return;
        if ($customer === '') unset($s['ads']['channels'][$channel]);
        else $s['ads']['channels'][$channel] = ['customer' => $customer, 'manager' => $manager];
        fv_google_write($dir, $s);
    });
}

function fv_ads_status(array $s, string $channel): array
{
    $settings = $s['ads'];
    $record = $settings['channels'][$channel] ?? [];
    $token = $s['tokens'];
    $reason = '';
    if (!$s['config'] || !$token || ($token['reauth_required'] ?? false)) {
        $reason = 'Verbind eerst het centrale Google-account.';
    } elseif (!fv_google_has_ads($token)) {
        $reason = 'Geef de centrale Google-koppeling extra toestemming voor Google Ads.';
    } elseif (empty($settings['developer_token'])) {
        $reason = 'Sla de ontwikkelaarstoken uit het Google Ads API Center op.';
    } elseif ($channel === 'all') {
        $reason = 'Selecteer een verkoopkanaal om een Ads-account te testen of te synchroniseren.';
    } elseif (empty($record['customer'])) {
        $reason = 'Vul het Google Ads-klant-ID voor dit verkoopkanaal in.';
    }
    $ready = $reason === '';
    $check = $record['check'] ?? null;
    if (!$check && isset($record['report']['synced_at'])) {
        $check = ['state' => 'required', 'last_success_at' => $record['report']['synced_at']];
    }
    return fv_connection_status($check, null, $ready ? null : 'required', $reason)
        + ['can_test' => $ready, 'can_sync' => $ready, 'property' => $record['customer'] ?? '', 'report' => $record['report'] ?? null];
}

function fv_ads_search(array $settings, array $channel, string $token, string $query, callable $http): array
{
    $customer = fv_ads_customer_id($channel['customer']);
    $developer = $settings['developer_token'];
    if (!preg_match('/\A[A-Za-z0-9_-]{10,128}\z/', $developer)) throw new RuntimeException('Ongeldige ontwikkelaarstoken.');
    $headers = ['developer-token: '.$developer];
    if (!empty($channel['manager'])) $headers[] = 'login-customer-id: '.fv_ads_customer_id($channel['manager']);
    $url = 'https://googleads.googleapis.com/'.FV_ADS_API_VERSION.'/customers/'.$customer.'/googleAds:search';
    $response = $http($url, $token, ['query' => $query], false, $headers);
    $rows = $response['results'] ?? [];
    if (!is_array($rows) || !array_is_list($rows) || count($rows) > 1 || !empty($response['nextPageToken'])
        || ($rows && (!is_array($rows[0]) || !isset($rows[0]['customer'])))) {
        throw new RuntimeException('Onverwacht Google Ads-antwoord.');
    }
    return $rows[0] ?? [];
}

function fv_ads_number(array $metrics, string $key, bool $integer = false): float|int
{
    $value = $metrics[$key] ?? 0; // Google may omit zero-valued protobuf fields.
    if (!is_numeric($value) || !is_finite((float)$value) || ($integer && ((float)$value < 0 || !preg_match('/\A[0-9]+\z/', (string)$value) || (float)$value >= PHP_INT_MAX))) {
        throw new RuntimeException('Google Ads geeft een ongeldige meetwaarde.');
    }
    return $integer ? (int)$value : (float)$value;
}

function fv_ads_report(array $settings, array $channel, string $token, array $customer, callable $http, ?DateTimeImmutable $now = null): array
{
    $currency = $customer['currencyCode'] ?? '';
    $zone = $customer['timeZone'] ?? '';
    if (!is_string($currency) || !preg_match('/\A[A-Z]{3}\z/', $currency) || !is_string($zone) || $zone === '') {
        throw new RuntimeException('Google Ads geeft geen rapportvaluta of tijdzone.');
    }
    $tz = new DateTimeZone($zone);
    $today = ($now ?? new DateTimeImmutable('now'))->setTimezone($tz);
    $start = $today->modify('-'.FV_ADS_REPORT_DAYS.' days')->format('Y-m-d');
    $end = $today->modify('-1 day')->format('Y-m-d');
    $row = fv_ads_search($settings, $channel, $token,
        "SELECT customer.id, metrics.cost_micros, metrics.impressions, metrics.clicks, metrics.conversions, metrics.conversions_value FROM customer WHERE segments.date BETWEEN '$start' AND '$end'", $http);
    $metrics = $row['metrics'] ?? [];
    if (!is_array($metrics) || ($row && (string)($row['customer']['id'] ?? '') !== $channel['customer'])) {
        throw new RuntimeException('Google Ads geeft geen bruikbaar rapport voor dit klant-ID.');
    }
    $cost = fv_ads_number($metrics, 'costMicros', true) / 1000000;
    $value = fv_ads_number($metrics, 'conversionsValue');
    return [
        'start' => $start, 'end' => $end, 'currency' => $currency, 'time_zone' => $zone, 'synced_at' => gmdate('c'),
        'cost' => $cost, 'impressions' => fv_ads_number($metrics, 'impressions', true), 'clicks' => fv_ads_number($metrics, 'clicks', true),
        'conversions' => fv_ads_number($metrics, 'conversions'), 'conversion_value' => $value,
        'roas' => $cost > 0 ? $value / $cost : null,
    ];
}

function fv_ads_check(string $dir, array $actor, string $channel, bool $sync = false, ?callable $http = null): bool
{
    fv_google_admin($actor);
    $http ??= 'fv_google_http';
    return fv_google_locked($dir, static function (array $s) use ($dir, $channel, $sync, $http): bool {
        if (!fv_ads_status($s, $channel)['can_test']) throw new InvalidArgumentException('Configureer eerst Google Ads voor dit verkoopkanaal.');
        $settings = $s['ads'];
        $record = $settings['channels'][$channel];
        $active = $record['check'] ?? ['last_success_at' => $record['report']['synced_at'] ?? null];
        $success = false;
        try {
            $token = fv_google_access_locked($dir, $s, $http);
            $row = fv_ads_search($settings, $record, $token, 'SELECT customer.id, customer.currency_code, customer.time_zone, customer.manager, customer.status FROM customer LIMIT 1', $http);
            $customer = $row['customer'] ?? [];
            if ((string)($customer['id'] ?? '') !== $record['customer'] || ($customer['manager'] ?? false) || ($customer['status'] ?? '') !== 'ENABLED') {
                $active = fv_connection_attempt($active, 'required', 'Kies een actief advertentieaccount als klant-ID. Vul een MCC-account alleen in als manager-ID.');
            } else {
                if ($sync) $record['report'] = fv_ads_report($settings, $record, $token, $customer, $http);
                $active = fv_connection_attempt($active, 'success');
                $success = true;
            }
        } catch (Exception $e) {
            $permission = ($s['tokens']['reauth_required'] ?? false) || ($e instanceof FVGoogleHttpException && in_array($e->httpStatus, [401, 403], true));
            $message = $e instanceof FVGoogleHttpException ? $e->getMessage() : 'Google Ads-controle mislukt. Probeer opnieuw.';
            if ($permission) $message .= ' Controleer Ads-toestemming, accounttoegang, klant-ID, manager-ID en ontwikkelaarstoken.';
            $active = fv_connection_attempt($active, $permission ? 'required' : 'error', $message);
        }
        $record['check'] = $active;
        $s['ads']['channels'][$channel] = $record;
        fv_google_write($dir, $s);
        return $success;
    });
}
