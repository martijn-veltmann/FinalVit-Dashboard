<?php
declare(strict_types=1);

require_once __DIR__ . '/portal.php';
try {
    $cfg = require __DIR__ . '/settings.php';
    portalAuth53($cfg['host']);
    $id = $_GET['id'] ?? '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || !is_string($id) ||
        !preg_match('/\Aupload-[0-9a-f]{24}\z/', $id)) {
        http_response_code(404);
        exit;
    }
    $dir = dirname(__DIR__, 2) . '/' . $cfg['directory'];
    if (!is_dir($dir) || realpath($dir) !== $dir || (fileperms($dir) & 0077) || is_link($dir . '/guard')) {
        throw new RuntimeException('Invalid directory');
    }
    require_once __DIR__ . '/MediaStore.php';
    $lock = fopen($dir . '/guard', 'c+b');
    if (!$lock || !flock($lock, LOCK_SH)) throw new RuntimeException('Storage unavailable');
    mediaBytes56($dir, $id);
} catch (Throwable $e) {
    http_response_code(404);
    exit;
}
