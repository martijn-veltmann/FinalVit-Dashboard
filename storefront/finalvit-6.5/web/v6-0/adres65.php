<?php
declare(strict_types=1);
// Optional public BAG hint, isolated from orders, login, credit and inventory.
require_once __DIR__.'/security.php';
headers45();

function fv65AddressInput(array $input): bool {
    return count($input) === 2
        && is_string($input['postcode'] ?? null)
        && preg_match('/\A[1-9][0-9]{3}[A-Z]{2}\z/', $input['postcode']) === 1
        && is_string($input['number'] ?? null)
        && preg_match('/\A[1-9][0-9]{0,4}\z/', $input['number']) === 1;
}

// Aggregate counters only, shared by this test store. Do not retain IPs or queries.
// A busy / inaccessible counter and PDOK outages both leave manual entry available.
function fv65AddressAllowed(int $now): bool {
    $file = private45().'/adres65.counter';
    if (is_link($file)) return false;
    $fp = @fopen($file, 'c+b');
    if (!$fp) return false;
    try {
        if (!flock($fp,LOCK_EX|LOCK_NB)) return false;
        $prev = json_decode((string)fread($fp,256),true);
        $next = [];
        foreach ([1 => 3, 60 => 35, 86400 => 1800] as $span => $limit) {
            $bucket = intdiv($now, $span);
            $n = ($prev[$span][0] ?? null) === $bucket ? (int)($prev[$span][1] ?? $limit) : 0;
            if ($n >= $limit) return false;
            $next[$span] = [$bucket,$n+1];
        }
        $bytes = json_encode($next, JSON_THROW_ON_ERROR);
        return ftruncate($fp,0) && rewind($fp) && fwrite($fp,$bytes) === strlen($bytes) && fflush($fp);
    } finally { fclose($fp); }
}

function fv65AddressUrl(string $postcode, string $number): string {
    return 'https://api.pdok.nl/bzk/locatieserver/search/v3_1/free?q='.$postcode.'%20'.$number
        .'&fq=type%3Aadres&fq=postcode%3A'.$postcode.'&fq=huisnummer%3A'.$number
        .'&rows=64&fl=bron%2Ctype%2Cstraatnaam%2Cwoonplaatsnaam%2Cpostcode%2Chuisnummer%2Chuisletter%2Chuisnummertoevoeging%2Chuis_nlt';
}

function fv65AddressRows(string $raw, string $postcode, string $number): array {
    $envelope = json_decode($raw,true,8);
    $response = $envelope['response'] ?? null;
    $docs = $response['docs'] ?? null;
    if (!is_array($docs) || !array_is_list($docs) || !$docs || count($docs)>64
        || ($response['numFound'] ?? null) !== count($docs)
        || ($response['numFoundExact'] ?? null) !== true || ($response['start'] ?? null) !== 0) return [];
    $rows = [];
    foreach ($docs as $doc) {
        if (!is_array($doc) || ($doc['bron'] ?? null) !== 'BAG' || ($doc['type'] ?? null) !== 'adres'
            || ($doc['postcode'] ?? null) !== $postcode || ($doc['huisnummer'] ?? null) !== (int)$number) return [];
        $letter = $doc['huisletter'] ?? '';
        $suffix = $doc['huisnummertoevoeging'] ?? '';
        if (!is_string($letter) || !preg_match('/\A[A-Za-z]?\z/', $letter)
            || !is_string($suffix) || !preg_match('/\A[A-Za-z0-9 -]{0,4}\z/', $suffix)) return [];
        // Never mistake an address with a missing suffix field for the main entrance.
        $combined = $doc['huis_nlt'] ?? null;
        if (!is_string($combined)
            || str_replace([' ', '-'],'',strtoupper($combined)) !== str_replace([' ', '-'],'',strtoupper($number.$letter.$suffix))) return [];
        $street = $doc['straatnaam'] ?? null;
        $city = $doc['woonplaatsnaam'] ?? null;
        foreach ([$street,$city] as $label) {
            if (!is_string($label) || !trim($label) || strlen($label)>240 || preg_match('/[<>\x00-\x1f\x7f]/', $label)) return [];
        }
        $rows[] = compact('letter','suffix','street','city');
    }
    return $rows;
}

function fv65AddressRequest(string $postcode, string $number): array {
    if (!function_exists('curl_init')) return [];
    $handle = curl_init(fv65AddressUrl($postcode, $number));
    if (!$handle) return [];
    $out = '';
    if (!curl_setopt_array($handle,[
        CURLOPT_FOLLOWLOCATION=>false, CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,
        CURLOPT_SSL_VERIFYPEER=>true, CURLOPT_SSL_VERIFYHOST=>2,
        CURLOPT_CONNECTTIMEOUT_MS=>700, CURLOPT_TIMEOUT_MS=>1800,
        CURLOPT_HTTPHEADER=>['Accept: application/json'],
        CURLOPT_USERAGENT=>'FinalVit-checkout/6.5 (https://new.finalvit.com/)',
        CURLOPT_WRITEFUNCTION=>static function($ch, string $data) use (&$out): int {
            if (strlen($out)+strlen($data)>65536) return 0;
            $out .= $data;
            return strlen($data);
        }
    ])) return [];
    $ok = curl_exec($handle);
    if (!$ok || curl_getinfo($handle,CURLINFO_HTTP_CODE)!==200
        || !str_starts_with(strtolower((string)curl_getinfo($handle,CURLINFO_CONTENT_TYPE)),'application/json')) return [];
    return fv65AddressRows($out, $postcode, $number);
}

try {
    $input = mustPost45();
    if (!fv65AddressInput($input)) reply(['rows'=>[]],400);
    if (!fv65AddressAllowed(time())) reply(['rows'=>[]],429);
    reply(['rows'=>fv65AddressRequest($input['postcode'],$input['number'])]);
} catch (Throwable $e) {
    reply(['rows'=>[]],503);
}
