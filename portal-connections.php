<?php
declare(strict_types=1);
require_once __DIR__.'/portal-google-ads.php';
require_once __DIR__.'/portal-merchant.php';
require_once __DIR__.'/portal-meta-central.php';
require_once __DIR__.'/portal-orders.php';
require_once __DIR__.'/gsc-data.php';

function fv_connection_legacy_gsc(string $dir, array $google, ?array $config): array
{
    if (!$config) return fv_connection_status(null, null, 'disconnected');
    $property = fv_gsc_property($dir);
    $identity = hash('sha256', $property."\n".$config['client_email']."\n".$config['private_key']);
    $check = $google['checks']['legacy_gsc'] ?? null;
    return fv_connection_status(($check['identity'] ?? null) === $identity ? $check : null)
        + ['can_test' => true, 'property' => $property, 'can_sync' => true];
}

function fv_connection_test_legacy_gsc(string $dir, array $actor): void
{
    fv_google_admin($actor);
    fv_google_locked($dir, function (array $s) use ($dir) {
        $config = fv_gsc_config($dir);
        if (!$config || fv_google_gsc_property($dir)) throw new InvalidArgumentException('Het FinalVit-rapport gebruikt deze serviceaccount niet.');
        $property = fv_gsc_property($dir);
        $identity = hash('sha256', $property."\n".$config['client_email']."\n".$config['private_key']);
        $previous = $s['checks']['legacy_gsc'] ?? [];
        try {
            $token = fv_gsc_token($config);
            $day = gmdate('Y-m-d', time() - 7 * 86400);
            fv_gsc_http('https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode($property).'/searchAnalytics/query',
                ['Content-Type: application/json', 'Accept: application/json', 'Authorization: Bearer '.$token],
                json_encode(['startDate' => $day, 'endDate' => $day, 'rowLimit' => 1], JSON_THROW_ON_ERROR));
            $status = fv_connection_attempt([], 'success');
        } catch (RuntimeException $e) {
            $permission = preg_match('/^Google HTTP (401|403)\b/', $e->getMessage());
            $status = fv_connection_attempt(($previous['identity'] ?? null) === $identity ? $previous : [], $permission ? 'required' : 'error',
                $permission ? 'Controleer de rechten van het serviceaccount.' : 'Controleer de serviceaccountconfiguratie en probeer opnieuw.');
        }
        $s['checks']['legacy_gsc'] = $status + ['identity' => $identity];
        fv_google_write($dir, $s);
    });
}

function fv_connections_google(string $dir, string $scope): array
{
    $s = fv_google_read($dir);
    $token = $s['tokens'];
    $configured = (bool)$s['config'];
    $authorized = $configured && $token && !($token['reauth_required'] ?? false);
    $blocked = $authorized ? null : ($configured ? 'required' : 'disconnected');
    $prompt = $configured ? 'Geef opnieuw toestemming via Google OAuth.' : 'Configureer eerst Google OAuth.';
    $checks = $s['checks'];
    if ($scope === 'all') {
        $out = ['oauth' => fv_connection_status($checks['oauth'] ?? null, $token['verified_at'] ?? $token['connected_at'] ?? null, $blocked, $prompt)
            + ['can_test' => $authorized]];
        foreach (FV_GOOGLE_SERVICES as $id => $name) {
            $inventory = $s['inventory'][$id] ?? [];
            $out[$id] = fv_connection_status($checks[$id] ?? null, $inventory['checked_at'] ?? null, $blocked, $authorized ? '' : $prompt)
                + ['can_test' => $authorized, 'count' => isset($inventory['items']) ? count($inventory['items']) : null, 'partial' => $inventory['partial'] ?? false];
        }
        return $out + ['ads' => fv_ads_status($s, $scope), 'merchant' => fv_merchant_status($s, $scope)];
    }

    $out = [];
    foreach (FV_GOOGLE_SERVICES as $id => $name) {
        $property = $s['mapping'][$scope][$id] ?? '';
        if ($scope === 'finalvit' && $id === 'gsc' && (!$property || !$token) && ($config = fv_gsc_config($dir))) {
            $out[$id] = fv_connection_legacy_gsc($dir, $s, $config) + ['legacy' => true];
            continue;
        }
        $previousTest = $s['tests'][$scope][$id] ?? [];
        $lastSuccess = ($previousTest['property'] ?? null) === $property ? $previousTest['checked_at'] : null;
        $block = $blocked ?? ($property === '' ? 'required' : null);
        $detail = $blocked ? $prompt : ($property === '' ? 'Wijs een property of container toe aan dit verkoopkanaal.' : '');
        $out[$id] = fv_connection_status($s['channel_checks'][$scope][$id] ?? null, $lastSuccess, $block, $detail)
            + ['can_test' => $authorized && $property !== '', 'property' => $property, 'can_sync' => $authorized && $property !== '' && $scope === 'finalvit' && $id === 'gsc'];
    }
    return $out + ['ads' => fv_ads_status($s, $scope), 'merchant' => fv_merchant_status($s, $scope)];
}

function fv_connections_read(string $dir, string $scope): array
{
    $unavailable = fv_connection_status(null, null, 'error', 'Verbindingsstatus tijdelijk niet beschikbaar.');
    try {
        $out = fv_connections_google($dir, $scope);
    } catch (Throwable $e) {
        $ids = $scope === 'all' ? ['oauth', ...array_keys(FV_GOOGLE_SERVICES)] : array_keys(FV_GOOGLE_SERVICES);
        $out = array_fill_keys([...$ids, 'ads', 'merchant'], $unavailable);
    }
    try {
        $out['meta'] = fv_meta_status(fv_meta_read($dir), $scope);
    } catch (Throwable $e) {
        $out['meta'] = $unavailable;
    }
    foreach (FV_META_SOCIAL as $service => $source) {
        try {
            $out[$service] = fv_social_status(fv_meta_read($dir, $source['store']), $scope);
        } catch (Throwable $e) {
            $out[$service] = $unavailable;
        }
    }
    if ($scope !== 'all') {
        try {
            $central = fv_central_get($dir, $scope);
            if ($active = fv_central_active_ads($central)) $out['meta'] = $active;
            foreach (['facebook','instagram'] as $type) {
                if (!empty($central['assets'][$type])) $out[$type] = fv_central_status($central,$type);
            }
            $out['meta_catalog'] = fv_central_status($central,'catalog');
            $out['meta_pixel'] = fv_central_status($central,'pixel');
        } catch (Throwable $e) {
            $out['meta_catalog'] = $out['meta_pixel'] = $unavailable;
        }
    }
    if (in_array($scope, ['all', 'finalvit'], true)) {
        try {
            $woo = fv_woo_read($dir);
            $out['woo'] = fv_connection_status($woo['check'] ?? null, $woo['tested_at'] ?? null, $woo ? null : 'disconnected')
                + ['can_test' => $woo !== null, 'can_sync' => $woo !== null];
        } catch (Throwable $e) {
            $out['woo'] = $unavailable;
        }
    }
    return $out;
}
