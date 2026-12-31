<?php
declare(strict_types=1);

require_once __DIR__ . '/security.php';
headers45();
try {
    if (!active45()) {
        http_response_code(403);
        exit;
    }
    $id = $_GET['id'] ?? '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || !is_string($id) ||
        !preg_match('/\Aupload-[0-9a-f]{24}\z/', $id)) {
        http_response_code(404);
        exit;
    }
    require_once __DIR__ . '/storefront.php';
    tx45(static function (string $dir) use ($id): void {
        $allowed = cmsForShop56($dir, [])['library']['images'];
        if (!isset($allowed->{$id})) {
            http_response_code(404);
            exit;
        }
        mediaBytes56($dir, $id);
    });
} catch (Throwable $e) {
    http_response_code(404);
    exit;
}
