<?php
declare(strict_types=1);
// Alternate, isolated host for the shipping rehearsal. Reuses the existing portal session.
ini_set('display_errors','0');
ini_set('zend.exception_ignore_args','1');
umask(0077);
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
function portalReply53(array $body, int $status=200):never {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($status);
    echo json_encode($body,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
    exit;
}
function portalAuth53(string $host,bool $page=false):array {
    if (strtolower($_SERVER['HTTP_HOST']??'')!==$host || realpath($_SERVER['DOCUMENT_ROOT']??'')!==dirname(__DIR__)) {
        portalReply53(['error'=>'Geen toegang.'],403);
    }
    require_once dirname(__DIR__).'/portal-auth.php';
    fv_headers();
    header('Referrer-Policy: no-referrer');
    if (!fv_https()) portalReply53(['error'=>'HTTPS vereist.'],403);
    $u=fv_user();
    if (!$u || (int)($u['must_change']??1)!==0 || ($u['role']??'')!=='admin' || (int)($u['id']??0)<1) {
        if (!$page) portalReply53(['error'=>'Meld je aan als beheerder.'],403);
        http_response_code(403);
        echo '<!doctype html><html lang="nl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Holomed · Inloggen</title><link rel="stylesheet" href="screen.css"><main class="gate"><img src="mark.svg" alt="Holomed"><p>HOLOMED &nbsp; / &nbsp; PROEF 5.3</p><h1>Assortiment</h1><p>Log in als beheerder van Holomed. Kom daarna terug naar dit tabblad en kies Assortiment openen.</p><a class="primary" href="../login.php" target="_blank" rel="noopener noreferrer">Inloggen bij Holomed ↗</a><a href="./">Assortiment openen</a></main></html>';
        exit;
    }
    return $u;
}
function portalPost53(string $host):array {
    $token=$_COOKIE['__Host-fv_form']??'';
    if (($_SERVER['REQUEST_METHOD']??'')!=='POST' || ($_SERVER['HTTP_ORIGIN']??'')!=='https://'.$host ||
        !is_string($token) || !preg_match('/^[a-f0-9]{64}$/D',$token) ||
        !hash_equals($token,$_SERVER['HTTP_X_HOLOMED_CSRF']??'') ||
        strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]))!=='application/json' ||
        ($_SERVER['QUERY_STRING']??'')!=='' || (int)($_SERVER['CONTENT_LENGTH']??0)>8192) {
        portalReply53(['error'=>'Controleer je sessie.'],403);
    }
    $raw=file_get_contents('php://input',false,null,0,8193);
    if (!$raw || strlen($raw)>8192 || !is_array($v=json_decode($raw,true,8)) || array_is_list($v)) {
        portalReply53(['error'=>'Ongeldige invoer.'],400);
    }
    return $v;
}
