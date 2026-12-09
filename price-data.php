<?php
declare(strict_types=1);
// Fixed GitHub read connection, reused by authenticated scanner and snapshot.
function fv_data_fail(int $code, string $message): never { throw new RuntimeException($message, $code); }
function fv_read_base_snapshot(): array {
$secretPath = dirname(__DIR__) . '/private-finalvit-dashboard/github-token.txt';
$resolved = realpath($secretPath);
$privateDir = realpath(dirname(__DIR__) . '/private-finalvit-dashboard');
if ($resolved === false || $privateDir === false || dirname($resolved) !== $privateDir || !is_file($resolved) || !is_readable($resolved)) {
    fv_data_fail(503, 'Dashboard data connection not configured');
}
$docroot = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? __DIR__));
if ($docroot === false || $privateDir === $docroot || str_starts_with($privateDir, $docroot . DIRECTORY_SEPARATOR) || str_starts_with($resolved, $docroot . DIRECTORY_SEPARATOR)) {
    fv_data_fail(503, 'Private configuration path invalid');
}
$token = trim((string) @file_get_contents($resolved, false, null, 0, 512));
if (!preg_match('/^github_pat_[A-Za-z0-9_]{20,300}$/D', $token)) {
    fv_data_fail(503, 'Dashboard read credential invalid');
}
if (!function_exists('curl_init')) {
    fv_data_fail(503, 'PHP cURL extension unavailable');
}
$ch = curl_init('https://api.github.com/repos/martijn-veltmann/FinalVit/contents/dashboard/snapshot.json?ref=main');
if ($ch === false) fv_data_fail(502, 'Data source unavailable');
$body = '';
curl_setopt_array($ch, [
    CURLOPT_HTTPHEADER => [
        'Accept: application/vnd.github.raw+json',
        'Authorization: Bearer ' . $token,
        'User-Agent: FinalVit-Control-Center',
        'X-GitHub-Api-Version: 2022-11-28',
    ],
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 12,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
    CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body): int {
        if (strlen($body) + strlen($chunk) > 2000000) return 0;
        $body .= $chunk;
        return strlen($chunk);
    },
]);
$ok = curl_exec($ch);
$status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);
unset($token);
if ($ok !== true || $status !== 200) fv_data_fail(502, 'Private data source unavailable');
try {
    $data = json_decode($body, true, 64, JSON_THROW_ON_ERROR);
    if (!is_array($data) || ($data['schema_version'] ?? null) !== 1 || !is_array($data['tasks'] ?? null) || !is_array($data['commerce']['monthly'] ?? null)) {
        fv_data_fail(502, 'Dashboard snapshot format invalid');
    }
    return $data;
} catch (Throwable $e) { fv_data_fail(502, 'Dashboard snapshot format invalid'); }
}
