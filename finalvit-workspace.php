<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-finalvit.php';
fv_headers();
header('Content-Type: application/json; charset=utf-8');
function fv_web_reply(int $status,array $body): never {
    http_response_code($status);echo fv_cat_json($body);exit;
}
try {
    if (!fv_https()) fv_web_reply(403,['error'=>'https']);
    $method=$_SERVER['REQUEST_METHOD']??'';
    if (!in_array($method,['GET','POST'],true)) {header('Allow: GET, POST');fv_web_reply(405,['error'=>'method']);}
    $user=fv_user();
    if (!$user || (int)$user['must_change']) fv_web_reply(401,['error'=>'login']);
    $host=strtolower((string)($_SERVER['HTTP_HOST']??''));
    $dir=fv_private_dir();
    $access=static fn(array $u)=>fv_web_access($u,$dir,$host);
    $rights=$access($user);
    fv_web_permit($rights,'view');
    if ($_GET) fv_web_reply(400,['error'=>'scope']);
    $db=fv_db();$groups=fv_inv_groups(fv_cat_channels($dir));
    if ($method==='GET') fv_web_reply(200,fv_web_read($db,$groups,$rights)+['csrf'=>fv_form_token()]);
    $csrf=$_COOKIE['__Host-fv_form']??null;
    if (strtolower((string)($_SERVER['HTTP_ORIGIN']??''))!=='https://'.$host ||
        !is_string($csrf) || !preg_match('/^[a-f0-9]{64}$/D',$csrf) ||
        !hash_equals($csrf,(string)($_SERVER['HTTP_X_HOLOMED_CSRF']??'')) ||
        !preg_match('~^application/json(?:\s*;|$)~i',(string)($_SERVER['CONTENT_TYPE']??''))) {
        fv_web_reply(403,['error'=>'forbidden']);
    }
    $raw=(string)file_get_contents('php://input',false,null,0,65537);
    if (strlen($raw)>65536) fv_web_reply(413,['error'=>'size']);
    $data=json_decode($raw,true,6,JSON_THROW_ON_ERROR);
    if (!is_array($data)||array_is_list($data)) throw new InvalidArgumentException('input');
    $recheck=static function(array $u) use ($db,$access):array {
        $token=fv_token();
        if (!$token || !fv_cat_query($db,'SELECT user_id FROM fv_sessions
            WHERE token_hash=? AND user_id=? AND expires_at>? FOR UPDATE',
            [fv_session_key($token,$u['role']),$u['id'],time()])->fetchColumn()) return [];
        return $access($u);
    };
    fv_web_reply(200,['version'=>fv_web_change($db,$user,$groups,$rights,$data,$recheck)]);
} catch (InvalidArgumentException|JsonException $e) { fv_web_reply(400,['error'=>'invalid']); }
catch (Throwable $e) {
    if ($e->getMessage()==='forbidden') fv_web_reply(403,['error'=>'forbidden']);
    if ($e->getMessage()==='conflict') fv_web_reply(409,['error'=>'conflict']);
    fv_web_reply(503,['error'=>'unavailable']);
}
