<?php
declare(strict_types=1);
ini_set('display_errors','0');require_once __DIR__.'/portal-auth.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');header('X-Robots-Tag: noindex,nofollow');
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){http_response_code(405);exit;}
if(!fv_https()){http_response_code(403);echo '{"error":"HTTPS vereist"}';exit;}
try{
    if(!fv_installed()){if(!fv_legacy()){http_response_code(401);echo '{"authenticated":false}';exit;}echo '{"authenticated":true,"installed":false,"role":"legacy"}';exit;}
    $u=fv_user();if(!$u||(int)$u['must_change']){http_response_code(401);echo '{"authenticated":false,"installed":true}';exit;}
    echo json_encode(['authenticated'=>true,'installed'=>true,'name'=>$u['name'],'role'=>$u['role']],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
}catch(Throwable $e){http_response_code(503);echo '{"error":"Inlogservice tijdelijk niet beschikbaar"}';}
