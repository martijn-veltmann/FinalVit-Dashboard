<?php
declare(strict_types=1);
// Server-side entry when PHP is configured as the directory index.
// The static HTML has its own authentication gate; all data APIs enforce the same guard.
ini_set('display_errors','0');require_once __DIR__.'/portal-auth.php';
header('Cache-Control: private, no-store, max-age=0');header('X-Content-Type-Options: nosniff');header('X-Robots-Tag: noindex,nofollow,noarchive');header('X-Frame-Options: DENY');header('Referrer-Policy: same-origin');
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){http_response_code(405);exit;}
$code=fv_auth_status();if($code===401)fv_redirect('login.php');if($code!==200){http_response_code($code);header('Content-Type: text/html; charset=utf-8');echo '<!doctype html><html lang="nl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Holomed</title><body style="font:16px system-ui;padding:32px"><h1>Holomed Intelligent Business Management</h1><p>Veilige toegang tijdelijk niet beschikbaar.</p><a href="./">Opnieuw openen</a></body></html>';exit;}
header('Content-Type: text/html; charset=utf-8');readfile(__DIR__.'/index.html');
