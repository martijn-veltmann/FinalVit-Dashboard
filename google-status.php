<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';require_once __DIR__.'/portal-google.php';
fv_headers();header('Content-Type: application/json; charset=utf-8');
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){http_response_code(405);exit;}
try{
    $u=fv_user();if(!$u||(int)$u['must_change']){http_response_code(401);exit;}
    echo json_encode(fv_google_status(fv_google_read(fv_private_dir())),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){http_response_code(503);echo '{"error":"Google-status tijdelijk niet beschikbaar"}';}
