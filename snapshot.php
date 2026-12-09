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
require_once __DIR__.'/price-data.php';
require_once __DIR__.'/price-scanner.php';
require_once __DIR__.'/price-scan-data.php';
try {
    $data=fv_read_base_snapshot();
    $dir=realpath(dirname(__DIR__).'/private-finalvit-dashboard');
    if($dir!==false)$data=fv_scan_merge($data,fv_scan_state($dir));
    echo json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
} catch(Throwable $e) {
    $code=$e->getCode();fail_snapshot(in_array($code,[502,503],true)?$code:502,'Dashboard data source unavailable');
}
