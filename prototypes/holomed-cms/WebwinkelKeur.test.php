<?php
declare(strict_types=1);

namespace Holomed\Cms;

use DomainException;
use RuntimeException;

if (isset($_SERVER['HTTP_HOST'])) {
    http_response_code(404);
    exit;
}

// Namespaced cURL stubs. Even on hosts with cURL installed, no test touches the network.
foreach (['CURLOPT_HTTPGET', 'CURLOPT_HTTPHEADER', 'CURLOPT_SSL_VERIFYHOST', 'CURLOPT_SSL_VERIFYPEER',
          'CURLOPT_FOLLOWLOCATION', 'CURLOPT_CONNECTTIMEOUT_MS', 'CURLOPT_TIMEOUT_MS', 'CURLOPT_WRITEFUNCTION',
          'CURLINFO_RESPONSE_CODE'] as $name) {
    define(__NAMESPACE__ . '\\' . $name, $name);
}
require_once __DIR__ . '/WebwinkelKeur.php';
$now = 1800000000;
$calls = [];
function time(): int
{
    global $now;
    return $now;
}
function curl_init(string $url): object
{
    global $calls;
    $handle = (object)['url' => $url];
    $calls[] = $handle;
    return $handle;
}
function curl_setopt_array(object $handle, array $opts): bool
{
    $handle->opts = $opts;
    return true;
}
function curl_exec(object $handle): bool
{
    global $summary, $ratings, $fail;
    $response = str_contains($handle->url, 'ratings_summary.json') ? $summary : $ratings;
    $body = match ($fail) {
        'network' => null,
        'bad' => '<html>Not JSON</html>',
        'oversize' => str_repeat(' ', 524289) . json_encode($response),
        default => json_encode($response),
    };
    if ($body === null) {
        return false;
    }
    foreach (str_split($body, 8192) as $part) {
        if ($handle->opts[CURLOPT_WRITEFUNCTION]($handle, $part) !== strlen($part)) {
            return false;
        }
    }
    return true;
}
function curl_getinfo(object $handle, string $which): int
{
    global $fail;
    return $fail === 'redirect' ? 302 : 200;
}
function curl_close(object $handle): void
{
}

$checks = 0;
$check = static function (bool $valid, string $description) use (&$checks): void {
    if (!$valid) {
        throw new RuntimeException($description);
    }
    ++$checks;
};
$dir = sys_get_temp_dir() . '/wwk-' . bin2hex(random_bytes(6));
if (!mkdir($dir, 0700)) {
    throw new RuntimeException('Geen tijdelijke map');
}
$dir = realpath($dir);
$cache = $dir . '/webwinkelkeur-58.json';
$key = 'SYNTHETIC_58_EXAMPLE';
$fail = null;
$summary = ['status' => 'success', 'data' => ['scale' => 10, 'amount' => 100, 'rating_average' => 8.67,
    'own_amount' => 91, 'own_rating_average' => 9.2]];
$entry = ['date' => '2024-02-29', 'name' => 'private-field', 'order_number' => 'private-field',
    'reaction' => 'private-field', 'rating' => 4, 'comment' => 'Eerste test',
    'translations' => ['nl' => 'Eerste test', 'en' => 'First test', 'fr' => 'private-field']];
$ratings = ['status' => 'success', 'ratings' => [
    ['comment' => null] + $entry, ['comment' => '  '] + $entry, ['quarantine' => true] + $entry,
    ['rating' => '1.2'] + $entry, ['rating' => 0] + $entry, ['rating' => 6] + $entry,
    ['date' => '2025-02-29'] + $entry, ['date' => 'yesterday'] + $entry, $entry,
    ['comment' => 'Second test', 'rating' => '1', 'translations' => ['nl' => 'Tweede test']] + $entry,
]];
for ($i = 3; $i <= 8; ++$i) {
    $ratings['ratings'][] = ['comment' => 'Test ' . $i, 'translations' => []] + $entry;
}
$reject = static function (string $code) use ($dir, $check): void {
    try {
        WebwinkelKeur::connect($dir, $code);
        throw new RuntimeException('Onterechte verbinding');
    } catch (DomainException $e) {
        $check(!str_contains($e->getMessage(), $code) && !$e->getPrevious(), 'Veilige foutmelding');
    }
};
$blank = ['connected' => false, 'updated' => null, 'score' => null, 'count' => null, 'available' => 0];
try {
    $check(WebwinkelKeur::status($dir) === $blank, 'Geen koppeling');
    $check(WebwinkelKeur::read($dir) === null, 'Zonder koppeling');
    $reject('short');
    $reject($key . '&code=disallowed');
    $check(!$calls, 'Geen transport vóór validatie');
    $active = WebwinkelKeur::connect($dir, ' ' . $key . ' ');
    $check($active === ['connected' => true, 'updated' => $now, 'score' => 8.67,
        'count' => 100, 'available' => 6], 'Gekoppeld aan openbare totaalscore');
    $check(count($calls) === 2, 'Twee verzoeken');
    foreach (['ratings_summary', 'ratings'] as $i => $endpoint) {
        $call = $calls[$i];
        $check(str_starts_with($call->url, "https://dashboard.webwinkelkeur.nl/api/1.0/{$endpoint}.json?"),
            'Alleen vaste HTTPS-bron');
        parse_str(parse_url($call->url, PHP_URL_QUERY), $params);
        $check($params === ['id' => '1208183', 'public_code' => $key]
            + ($i === 0 ? ['scale' => '10'] : ['limit' => '24', 'offset' => '0']), 'Alleen openbare sleutel');
        $check($call->opts[CURLOPT_SSL_VERIFYHOST] === 2 && $call->opts[CURLOPT_SSL_VERIFYPEER] === true,
            'Certificaatcontrole');
        $check($call->opts[CURLOPT_HTTPGET] && !$call->opts[CURLOPT_FOLLOWLOCATION], 'Alleen GET zonder omleiding');
        $check($call->opts[CURLOPT_TIMEOUT_MS] <= 4000 && $call->opts[CURLOPT_CONNECTTIMEOUT_MS] <= 1800, 'Tijdslimiet');
    }
    $check(WebwinkelKeur::status($dir) === $active, 'Status na bewaren');
    $data = WebwinkelKeur::read($dir);
    $check(array_keys($data) === ['score', 'count', 'reviews'], 'Projectie');
    $check($data['reviews'][0] === ['rating' => 4, 'comment' => 'Eerste test', 'date' => '2024-02-29',
        'translations' => ['en' => 'First test']], 'Alleen bruikbare vertalingen');
    $check($data['reviews'][1]['translations'] === ['nl' => 'Tweede test'], 'Vertaling naar Nederlands');
    $check($data['reviews'][1]['rating'] === 1, 'Ook lage waarderingen');
    $check($data['reviews'][2]['translations'] === [], 'Origineel zonder vertaling');
    $check(array_column($data['reviews'], 'comment') === ['Eerste test', 'Second test', 'Test 3', 'Test 4',
        'Test 5', 'Test 6'], 'Eerste zes bruikbare antwoorden in bronvolgorde');
    $check(!str_contains(file_get_contents($cache), 'private-field'), 'Geen profiel- of ordergegevens opgeslagen');
    $check(!str_contains(json_encode([$data, $active]), $key), 'Geen sleutel in antwoorden');
    $check((fileperms($cache) & 0777) === 0600, 'Privébestand');
    $now += 899;
    $check(WebwinkelKeur::read($dir) === $data && count($calls) === 2, 'Kwartier cache');
    $now++;
    $check(WebwinkelKeur::status($dir)['score'] === null && count($calls) === 2, 'Status ververst niet');
    $fail = 'network';
    $check(WebwinkelKeur::read($dir) === null && count($calls) === 3, 'Uitval na kwartier');
    $check(!str_contains(file_get_contents($cache), 'Eerste test'), 'Verlopen inhoud gewist bij mislukte verversing');
    $now += 899;
    $check(WebwinkelKeur::read($dir) === null && count($calls) === 3, 'Geen herhaalde oproepen na fout');
    $fail = null;
    $now++;
    $summary['data']['rating_average'] = '8.5';
    $data = WebwinkelKeur::read($dir);
    $check($data['score'] === 8.5 && count($calls) === 5 && WebwinkelKeur::status($dir)['updated'] === $now,
        'Hervat na wachttijd');
    foreach (['oversize', 'redirect', 'bad', 'network'] as $failure) {
        $fail = $failure;
        $reject($key . '_OTHER');
        $check(WebwinkelKeur::read($dir) === $data && !str_contains(file_get_contents($cache), '_OTHER'),
            'Mislukte wijziging behoudt eerdere koppeling');
    }
    $fail = null;
    $original = $summary;
    foreach (['scale' => 5, 'amount' => -2, 'rating_average' => 11] as $field => $bad) {
        $summary['data'][$field] = $bad;
        $reject($key);
        $summary = $original;
    }
    $ratings['status'] = 'error';
    $reject($key);
    $ratings = ['status' => 'success', 'ratings' => []];
    $summary['data'] = ['rating_average' => 0, 'amount' => 0];
    $empty = WebwinkelKeur::connect($dir, $key);
    $check($empty['score'] === 0.0 && $empty['count'] === 0 && $empty['available'] === 0, 'Echte nul');
    $check(WebwinkelKeur::read($dir)['reviews'] === [], 'Geen teksten');
    $snapshot = file_get_contents($cache);
    $calls = [];
    file_put_contents($cache, '{');
    $check(WebwinkelKeur::status($dir) === $blank && WebwinkelKeur::read($dir) === null, 'Beschadigde inhoud');
    file_put_contents($cache, str_replace('1208183', '1208184', $snapshot));
    $check(WebwinkelKeur::status($dir) === $blank && WebwinkelKeur::read($dir) === null, 'Ander profiel');
    file_put_contents($cache, $snapshot);
    chmod($dir, 0755);
    clearstatcache();
    $check(WebwinkelKeur::status($dir) === $blank && WebwinkelKeur::read($dir) === null, 'Andere maprechten');
    $check(!$calls, 'Bij ongeldige staat geen verzoeken');
} finally {
    chmod($dir, 0700);
    foreach (glob($dir . '/*') as $path) {
        unlink($path);
    }
    rmdir($dir);
}
echo 'WebwinkelKeur · ' . $checks . " controles geslaagd.\n";
