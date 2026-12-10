<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-preferences.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex,nofollow,noarchive');
function fv_pref_response(int $code,array $value):never{http_response_code($code);echo json_encode($value,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);exit;}
$method=$_SERVER['REQUEST_METHOD']??'';
if(!in_array($method,['GET','POST'],true)){header('Allow: GET, POST');fv_pref_response(405,['error'=>'Methode niet toegestaan']);}
if(!fv_https())fv_pref_response(403,['error'=>'HTTPS vereist']);
try{
    $u=fv_user();
    if(!$u||(int)$u['must_change'])fv_pref_response(401,['error'=>'Log opnieuw in']);
    if($method==='POST'){
        $host=strtolower((string)($_SERVER['HTTP_HOST']??''));
        if(!preg_match('/^[a-z0-9.-]+(?::443)?$/D',$host)||strtolower((string)($_SERVER['HTTP_ORIGIN']??''))!=='https://'.$host||($_SERVER['HTTP_X_HOLOMED_REQUEST']??'')!=='preferences-v1'||!preg_match('/^application\/json(?:\s*;|$)/i',(string)($_SERVER['CONTENT_TYPE']??'')))fv_pref_response(403,['error'=>'Ongeldig verzoek']);
        $body=(string)file_get_contents('php://input',false,null,0,8193);
        if(strlen($body)>8192)fv_pref_response(413,['error'=>'Verzoek te groot']);
        $patch=json_decode($body,true,16,JSON_THROW_ON_ERROR);
        if(!is_array($patch)||!$patch||array_is_list($patch))throw new InvalidArgumentException('Ongeldige voorkeuren');
        $patch=fv_pref_validate($patch);
    }
    $db=fv_db();fv_pref_schema($db);
    $v=$method==='POST'?fv_pref_patch($db,(int)$u['id'],$patch):fv_pref_read($db,(int)$u['id']);
    fv_pref_response(200,['preferences'=>(object)$v]);
}catch(InvalidArgumentException|JsonException $e){fv_pref_response(400,['error'=>'Ongeldige voorkeuren']);}
catch(Throwable $e){fv_pref_response(503,['error'=>'Persoonlijke voorkeuren tijdelijk niet beschikbaar']);}
