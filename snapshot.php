<?php
declare(strict_types=1);
// Fixed read-only bridge. Never put credentials or the private snapshot in this repository.
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow, noarchive');
function fail_snapshot(int $code, string $message): never {
    http_response_code($code);
    echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    fail_snapshot(405, 'Method not allowed');
}
// REMOTE_USER must be provided by the web server after Plesk authentication.
// Do not accept client-supplied Authorization headers as proof of authentication.
if (empty($_SERVER['REMOTE_USER']) || !is_string($_SERVER['REMOTE_USER'])) {
    fail_snapshot(401, 'Server-authenticated user required');
}
if (strtolower((string)($_SERVER['HTTPS'] ?? '')) !== 'on' && (string)($_SERVER['SERVER_PORT'] ?? '') !== '443') {
    fail_snapshot(403, 'HTTPS required');
}
$secretPath = dirname(__DIR__) . '/private-finalvit-dashboard/github-token.txt';
$resolved = realpath($secretPath);
$privateDir = realpath(dirname(__DIR__) . '/private-finalvit-dashboard');
if ($resolved === false || $privateDir === false || dirname($resolved) !== $privateDir || !is_file($resolved) || !is_readable($resolved)) {
    fail_snapshot(503, 'Dashboard data connection not configured');
}
$docroot = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? __DIR__));
if ($docroot === false || str_starts_with($resolved, $docroot . DIRECTORY_SEPARATOR)) {
    fail_snapshot(503, 'Private configuration path invalid');
}
$token = trim((string) @file_get_contents($resolved, false, null, 0, 512));
if (!preg_match('/^github_pat_[A-Za-z0-9_]{20,300}$/D', $token)) {
    fail_snapshot(503, 'Dashboard read credential invalid');
}
if (!function_exists('curl_init')) {
    fail_snapshot(503, 'PHP cURL extension unavailable');
}
$ch = curl_init('https://api.github.com/repos/martijn-veltmann/FinalVit/contents/dashboard/snapshot.json?ref=main');
if ($ch === false) fail_snapshot(502, 'Data source unavailable');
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
if ($ok !== true || $status !== 200) fail_snapshot(502, 'Private data source unavailable');
try {
    $data = json_decode($body, true, 64, JSON_THROW_ON_ERROR);
    if (!is_array($data) || ($data['schema_version'] ?? null) !== 1 || !is_array($data['tasks'] ?? null) || !is_array($data['commerce']['monthly'] ?? null)) {
        fail_snapshot(502, 'Dashboard snapshot format invalid');
    }
    echo json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    fail_snapshot(502, 'Dashboard snapshot format invalid');
}
