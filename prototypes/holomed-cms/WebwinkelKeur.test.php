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
    global $summary, $ratings, $fail, $productSummary, $productPages;
    $response = str_contains($handle->url, 'ratings_summary.json') ? $summary : $ratings;
    if (str_contains($handle->url, '/product_reviews_summary.json?')) {
        $response = $productSummary;
    } elseif (str_contains($handle->url, '/product_reviews.json?')) {
        parse_str(parse_url($handle->url, PHP_URL_QUERY), $params);
        $response = $productPages[$params['offset']] ?? ['status' => 'error'];
    }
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
$cache = $dir . '/webwinkelkeur-60.json';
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
    // Entirely synthetic products. Public responses may omit status and reviewer details.
    $fail = null;
    $productSummary = ['status' => 'success', 'data' =>
        ['product_id' => '0012', 'amount' => 3, 'rating_average' => '4.3', 'other' => 'private-field']];
    $row = ['id' => 1, 'product_id' => '0012', 'created' => '2025-11-02 12:41:06',
        'rating' => 5, 'review' => 'Testproduct', 'deleted' => false, 'order_number' => 'private-field',
        'reviewer' => ['name' => 'private-field'], 'media' => ['private-field'],
        'translations' => ['en' => 'Test product', 'de' => 'private-field']];
    $rows = [$row, ['id' => 2, 'rating' => 3, 'created' => '2025-11-03 14:49:29',
        'review' => 'Gematigd', 'translations' => null] + $row, ['id' => 3, 'review' => null] + $row];
    $productPages = [0 => ['total' => 3, 'product_reviews' => $rows]];
    $check(WebwinkelKeur::product($dir, '0012') === null && WebwinkelKeur::productIndex($dir) === null,
        'Productgegevens vereisen een afgeschermde map');
    chmod($dir, 0700);
    clearstatcache();
    foreach (['', '../01', '00/12', '0012?code=foo', '0012&code=bar', str_repeat('x', 129)] as $id) {
        $check(WebwinkelKeur::product($dir, $id) === null, 'Ongeldige productsleutel');
    }
    $check(!$calls, 'Geen onveilige productaanvragen');
    $product = WebwinkelKeur::product($dir, '0012');
    $check(count($calls) === 2, 'Twee productaanvragen');
    foreach (['product_reviews_summary', 'product_reviews'] as $i => $endpoint) {
        $call = $calls[$i];
        $check(str_starts_with($call->url, "https://dashboard.webwinkelkeur.nl/api/1.0/{$endpoint}.json?"),
            'Productadres');
        parse_str(parse_url($call->url, PHP_URL_QUERY), $params);
        $check($params['id'] === '1208183' && $params['public_code'] === $key && $params['product_id'] === '0012'
            && !isset($params['code']) && $call->opts[CURLOPT_HTTPGET] && !$call->opts[CURLOPT_FOLLOWLOCATION],
            'Openbare productaanvraag');
        if ($i === 1) {
            $check($params['only_valid'] === 'true' && $params['limit'] === '24' && !isset($params['with_media']),
                'Geldige teksten zonder media');
        }
    }
    $check($product === ['score' => 4.3, 'count' => 3, 'reviews' => [
        ['rating' => 3, 'comment' => 'Gematigd', 'date' => '2025-11-03', 'translations' => []],
        ['rating' => 5, 'comment' => 'Testproduct', 'date' => '2025-11-02', 'translations' => ['en' => 'Test product']],
    ]], 'Taalkeuze, vijfpuntsschaal, alleen productgegevens en datumvolgorde');
    $check(WebwinkelKeur::status($dir) === $empty, 'Winkel blijft apart');
    $check(WebwinkelKeur::product($dir, '12') === null, 'Geen vermenging bij voorloopnullen');
    $check(WebwinkelKeur::product($dir, '0012') === $product && count($calls) === 3, 'Eigen productcache');
    $productSummary['data'] = ['product_id' => 'sku-018', 'amount' => '0', 'rating_average' => 0];
    $check(WebwinkelKeur::product($dir, 'sku-018') === ['score' => 0.0, 'count' => 0, 'reviews' => []]
        && count($calls) === 4, 'Nul zonder tekstaanvraag');
    $productSummary = ['status' => 'error', 'message' => 'Product not found.'];
    $check(WebwinkelKeur::product($dir, '404') === null, 'Onbekend product is geen nul');
    $check(WebwinkelKeur::product($dir, '404') === null && count($calls) === 5, 'Geen herhaalde onbekende aanvraag');
    $productSummary = ['status' => 'success', 'data' => ['amount' => 3, 'rating_average' => 4.3]];
    foreach (['other', 'deleted', 'duplicate', 'quarantine', 'status', 'bad-score', 'bad-count'] as $test) {
        $productSummary['data']['product_id'] = $test;
        $productSummary['data']['rating_average'] = $test === 'bad-score' ? 8.6 : 4.3;
        $productSummary['data']['amount'] = $test === 'bad-count' ? -1 : 3;
        $page = ['total' => 3, 'product_reviews' => $rows];
        foreach ($rows as $j => $_) {
            $page['product_reviews'][$j]['product_id'] = $test;
        }
        switch ($test) {
            case 'other': $page['product_reviews'][0]['product_id'] = '0012'; break;
            case 'deleted': $page['product_reviews'][0]['deleted'] = true; break;
            case 'duplicate': $page['product_reviews'][2]['id'] = 1; break;
            case 'quarantine': $page['product_reviews'][0]['quarantine'] = 1; break;
            case 'status': $page['status'] = 'error'; break;
        }
        $productPages[0] = $page;
        $check(WebwinkelKeur::product($dir, $test) === null, 'Weiger product ' . $test);
    }
    $productPages[0] = ['total' => 8, 'product_reviews' => []];
    for ($i = 1; $i <= 8; ++$i) {
        $productPages[0]['product_reviews'][] = ['product_id' => '008', 'id' => $i] + $row;
    }
    $productSummary['data'] = ['product_id' => '008', 'amount' => 8, 'rating_average' => 5];
    $check(count(WebwinkelKeur::product($dir, '008')['reviews']) === 6, 'Maximaal zes productteksten');
    $productPages = [0 => ['total' => 11, 'product_reviews' => array_merge($rows, array_map(
        static fn($r) => ['id' => $r['id'] + 10] + $r, $productPages[0]['product_reviews']))]];
    $both = WebwinkelKeur::productPair($dir, ['nl' => '0012', 'en' => '008']);
    $check($both['count'] === 11 && abs($both['score'] - (3 * 4.3 + 8 * 5) / 11) < 0.0001 &&
        count($both['reviews']) === 6, 'Gewogen beoordeling en tekstlimiet voor twee unieke ids');
    $check(WebwinkelKeur::productPair($dir, ['nl' => '0012', 'en' => '0012'])['count'] === 3,
        'Een gedeeld nummer telt eenmaal');
    $check(WebwinkelKeur::productPair($dir, ['nl' => '0012', 'en' => '12'])['count'] === 3,
        'Onbekend nummer levert geen extra beoordeling op');
    $check(WebwinkelKeur::productPair($dir, ['nl' => '0012']) === null, 'Alleen een volledig paar');
    $capsules = ['page' => 'product-10684', 'historical' => ['10687'], 'sku' => 'GPR-FCLO-ORA-CAP-120',
        'variants' => ['nl' => '18057', 'en' => '17946'], 'reviewIds' => ['nl' => '18049', 'en' => '10684']];
    $powder = ['page' => 'product-10719', 'historical' => ['4946'], 'sku' => 'ECO-PEC-C-POW-454GR',
        'variants' => [], 'reviewIds' => ['nl' => '18230', 'en' => '10719']];
    $check(WebwinkelKeur::historicalIds('g17946', $capsules, true) === ['10687'], 'Orange capsules');
    $check(WebwinkelKeur::historicalIds('g10719', $powder, false) === ['4946'], 'Pectin 454 g');
    $check(!WebwinkelKeur::historicalIds('g17946', $capsules, false), 'Never mix flavours into the parent');
    $check(!WebwinkelKeur::historicalIds('g17945', $capsules, true), 'Neutral is a different product');
    foreach ([['sku' => ''], ['historical' => ['1243']], ['historical' => ['1228']], ['page' => 'product-10684'],
        ['historical' => ['4946', '4946']], ['reviewIds' => ['en' => '10719', 'nl' => '17946']]] as $bad) {
        $check(!WebwinkelKeur::historicalIds('g10719', $bad + $powder, false), 'Reject mismatched history');
    }
    $now += 899;
    $check(WebwinkelKeur::product($dir, '0012') === $product, 'Product nog actueel');
    $fail = 'network';
    $now++;
    $before = count($calls);
    $check(WebwinkelKeur::product($dir, '0012') === null && WebwinkelKeur::product($dir, '0012') === null
        && count($calls) === $before + 1, 'Geen verlopen product bij storing, één poging');
    $fail = null;
    $productPages = [0 => ['total' => '3', 'product_reviews' => array_slice($rows, 0, 2)],
        2 => ['total' => 3, 'product_reviews' => [['product_id' => 'SKU-B'] + $rows[2]]]];
    $index = ['counts' => ['0012' => 2, 'SKU-B' => 1], 'total' => 3, 'scanned' => 3, 'complete' => true];
    $before = count($calls);
    $check(WebwinkelKeur::productIndex($dir) === $index && WebwinkelKeur::productIndex($dir) === $index
        && count($calls) === $before + 2, 'Afzonderlijke index met cache');
    parse_str(parse_url(end($calls)->url, PHP_URL_QUERY), $params);
    $check($params['offset'] === '2' && $params['limit'] === '100' && !isset($params['product_id']),
        'Index leest pagina’s op basis van werkelijke resultaten');
    foreach (['duplicate', 'changed', 'empty', 'error'] as $test) {
        $now += 900;
        $productPages[2] = match ($test) {
            'duplicate' => ['total' => 3, 'product_reviews' => [$row]],
            'changed' => ['total' => 4, 'product_reviews' => [$rows[2]]],
            'empty' => ['total' => 3, 'product_reviews' => []],
            'error' => ['status' => 'error'],
        };
        $check(WebwinkelKeur::productIndex($dir) === null, 'Geen onbetrouwbare index ' . $test);
    }
    $now += 900;
    $before = count($calls);
    $productPages = [];
    for ($i = 0; $i < 800; $i += 100) {
        $reviews = [];
        for ($j = 1; $j <= 100; ++$j) {
            $reviews[] = ['product_id' => '09', 'id' => $i + $j] + $row;
        }
        $productPages[$i] = ['total' => 801, 'product_reviews' => $reviews];
    }
    $check(WebwinkelKeur::productIndex($dir) === ['counts' => ['09' => 800], 'total' => 801, 'scanned' => 800,
        'complete' => false] && count($calls) === $before + 8, 'Acht pagina’s, gedeeltelijk resultaat herkenbaar');
    WebwinkelKeur::connect($dir, $key);
    $productPages = [0 => ['total' => 0, 'product_reviews' => []]];
    $check(WebwinkelKeur::productIndex($dir) === ['counts' => [], 'total' => 0, 'scanned' => 0, 'complete' => true],
        'Nieuwe verbinding ververst de index');
    $files = glob($dir . '/wwk-60-*.json');
    $check(count($files) > 5, 'Gescheiden productbestanden');
    foreach ($files as $file) {
        $contents = file_get_contents($file);
        $check((fileperms($file) & 0777) === 0600 && !str_contains($contents, 'private-field')
            && !str_contains($contents, $key) && !str_contains($contents, '"reviewer"'), 'Veilige opslag');
    }
} finally {
    chmod($dir, 0700);
    foreach (glob($dir . '/*') as $path) {
        unlink($path);
    }
    rmdir($dir);
}
echo 'WebwinkelKeur · ' . $checks . " controles geslaagd.\n";
