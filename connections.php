<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-channels.php';
require_once __DIR__.'/portal-connections.php';

function fv_connections_reply(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

fv_headers();
header('Content-Type: application/json; charset=utf-8');
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method, ['GET','POST'], true)) {
    header('Allow: GET, POST');
    fv_connections_reply(405, ['error' => 'Methode niet toegestaan.']);
}
if (!fv_https()) fv_connections_reply(403, ['error' => 'HTTPS vereist.']);

try {
    $actor = fv_user();
    if (!$actor || (int)$actor['must_change']) fv_connections_reply(401, ['error' => 'Log opnieuw in.']);
    $dir = fv_private_dir();
    $scope = $_GET['scope'] ?? 'all';
    $scopes = ['all', ...array_column(fv_channels_load($dir), 'id')];
    if (!in_array($scope, $scopes, true)) throw new InvalidArgumentException('Onbekend verkoopkanaal.');

    $marketingChecks = ['ads'=>'fv_ads_check', 'merchant'=>'fv_merchant_check', 'meta'=>'fv_meta_check'];
    foreach (array_keys(FV_META_SOCIAL) as $service) {
        $marketingChecks[$service] = static fn(string $dir, array $actor, string $scope, bool $sync=false): bool =>
            fv_social_check($dir, $actor, $scope, $service, $sync);
    }
    if ($method === 'POST') {
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        if ($actor['role'] !== 'admin' || !preg_match('/^[a-z0-9.-]+(?::443)?$/D', $host)
            || strtolower((string)($_SERVER['HTTP_ORIGIN'] ?? '')) !== 'https://'.$host
            || ($_SERVER['HTTP_X_HOLOMED_REQUEST'] ?? '') !== 'connections-v1'
            || !preg_match('/^application\/json(?:\s*;|$)/i', (string)($_SERVER['CONTENT_TYPE'] ?? ''))) {
            fv_connections_reply(403, ['error' => 'Alleen beheerders kunnen een verbinding vanuit Holomed testen.']);
        }

        $body = (string)file_get_contents('php://input', false, null, 0, 257);
        if (strlen($body) > 256) fv_connections_reply(413, ['error' => 'Verzoek te groot.']);
        $input = json_decode($body, true, 4, JSON_THROW_ON_ERROR);
        $id = $input['id'] ?? '';
        $operation = $input['operation'] ?? 'test';
        $centralTypes = ['meta'=>'ads','facebook'=>'facebook','instagram'=>'instagram','meta_catalog'=>'catalog','meta_pixel'=>'pixel'];
        if (is_string($id) && isset($centralTypes[$id]) && $scope !== 'all') {
            $central = fv_central_get($dir,$scope);
            $type = $centralTypes[$id];
            if ($id==='meta' ? fv_central_active_ads($central)!==null : (in_array($id,['meta_catalog','meta_pixel'],true) || !empty($central['assets'][$type]))) {
                $asset = $input['asset'] ?? null;
                if (!is_string($asset) || !in_array($operation,['test','sync'],true)) throw new InvalidArgumentException('Kies een Meta-bedrijfsmiddel.');
                if ($id==='meta' && $asset!==($central['active_ads']??null)) throw new InvalidArgumentException('Kies het actieve advertentieaccount.');
                @set_time_limit(90);
                $success = fv_central_check($dir,$actor,$scope,$type,$asset,$operation==='sync');
                fv_connections_reply(200,['synced'=>$success,'connections'=>fv_connections_read($dir,$scope)]);
            }
        }
        if ($operation === 'sync' && is_string($id) && isset($marketingChecks[$id]) && $scope !== 'all') {
            @set_time_limit(90);
            $success = $marketingChecks[$id]($dir, $actor, $scope, true);
            fv_connections_reply(200, ['synced' => $success, 'connections' => fv_connections_read($dir, $scope)]);
        }
        if ($operation !== 'test') throw new InvalidArgumentException('Onbekende actie.');
        $before = fv_connections_read($dir, $scope);
        if (!is_string($id) || empty($before[$id]['can_test'])) throw new InvalidArgumentException('Configureer eerst deze koppeling.');
        @set_time_limit(90);
        try {
            if (isset($marketingChecks[$id])) $marketingChecks[$id]($dir, $actor, $scope);
            elseif ($id === 'woo') fv_woo_test_connection($dir, $actor);
            elseif ($id === 'oauth') fv_google_test_oauth($dir, $actor);
            elseif ($scope === 'all') fv_google_discover($dir, $actor, $id);
            elseif (!empty($before[$id]['legacy'])) fv_connection_test_legacy_gsc($dir, $actor);
            else fv_google_test_property($dir, $actor, $scope, $id);
        } catch (RuntimeException $e) {
            $after = fv_connections_read($dir, $scope);
            if ($after[$id] === $before[$id]) fv_connections_reply(503, ['error' => 'De controle kon niet worden afgerond. Probeer opnieuw.']);
            fv_connections_reply(200, ['connections' => $after]);
        }
    }

    $connections = fv_connections_read($dir, $scope);
    if ($method === 'GET' && ($_GET['format'] ?? '') === 'marketing-export') {
        if ($scope === 'all') throw new InvalidArgumentException('Kies een verkoopkanaal.');
        header('Content-Disposition: attachment; filename="holomed-marketing-'.$scope.'.json"');
        $sources = [];
        foreach ([...array_keys($marketingChecks),'meta_catalog','meta_pixel'] as $source) {
            $entry = $connections[$source] ?? [];
            $sources[$source] = [
                'state'=>$entry['state']??'error',
                'last_success_at'=>$entry['last_success_at']??null,
                'report'=>$entry['report']??null,
                ...(!empty($entry['central']) ? ['accounts'=>$entry['accounts']??[]] : []),
            ];
        }
        fv_connections_reply(200, ['schema_version'=>1,'channel_id'=>$scope,'exported_at'=>gmdate('c'),'sources'=>$sources]);
    }
    if ($scope === 'all') {
        try {
            if ((int)fv_db()->query('SELECT 1')->fetchColumn() !== 1) throw new RuntimeException();
            $connections['database'] = fv_connection_status(fv_connection_attempt([], 'success'));
        } catch (Throwable $e) {
            $connections['database'] = fv_connection_status(null, null, 'error', 'MariaDB reageert niet.');
        }
    }
    fv_connections_reply(200, ['connections' => $connections]);
} catch (InvalidArgumentException | JsonException $e) {
    fv_connections_reply(400, ['error' => 'Ongeldige selectie of configuratie.']);
} catch (Throwable $e) {
    fv_connections_reply(503, ['error' => 'Verbindingsstatus tijdelijk niet beschikbaar.']);
}
