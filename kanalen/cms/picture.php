<?php
declare(strict_types=1);
require_once __DIR__.'/workspace.php';
try {
    $site = hm42_workspace($_GET['website'] ?? null);
    $id = $_GET['id'] ?? null;
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || !is_string($id) ||
        !preg_match('/\Aupload-[a-f0-9]{24}\z/',$id)) throw new RuntimeException();
    hm42_cmslock($site['dir'],static fn()=>mediaBytes60($site['dir'],$id));
} catch (Throwable $e) {
    http_response_code(404);
}
