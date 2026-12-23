<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-inventory.php';
require_once __DIR__.'/portal-notifications.php';
fv_headers();header('Content-Type: application/json; charset=utf-8');
function fv_notice_reply(int $status,array $body):never{http_response_code($status);echo json_encode($body,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
if(!fv_https())fv_notice_reply(403,['error'=>'https_required']);
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){header('Allow: POST');fv_notice_reply(405,['error'=>'method']);}
try{
    $u=fv_user();if(!$u||(int)$u['must_change'])fv_notice_reply(401,['error'=>'login_required']);
    $host=strtolower((string)($_SERVER['HTTP_HOST']??''));
    if(!preg_match('/^[a-z0-9.-]+(?::443)?$/D',$host)||strtolower((string)($_SERVER['HTTP_ORIGIN']??''))!=='https://'.$host||($_SERVER['HTTP_X_HOLOMED_REQUEST']??'')!=='notifications-v1'||!preg_match('/^application\/json(?:\s*;|$)/i',(string)($_SERVER['CONTENT_TYPE']??'')))fv_notice_reply(403,['error'=>'invalid_request']);
    $raw=(string)file_get_contents('php://input',false,null,0,8193);if(strlen($raw)>8192)fv_notice_reply(413,['error'=>'request_too_large']);
    $input=json_decode($raw,true,8,JSON_THROW_ON_ERROR);if(!is_array($input)||array_is_list($input))throw new InvalidArgumentException('notification_input');
    $db=fv_db();fv_cat_schema($db);fv_notice_schema($db);
    // The visible portal can drive the same throttled scanner as the optional CLI task.
    if(($input['action']??'')==='refresh'&&fv_notice_wants_orders($db,(int)$u['id'])){try{fv_order_notice_scan($db,fv_private_dir());}catch(Throwable){}}
    fv_notice_reply(200,fv_notice_dispatch($db,$u,$input));
}catch(InvalidArgumentException|JsonException $e){fv_notice_reply(400,['error'=>'notification_input']);}
catch(Throwable $e){fv_notice_reply(503,['error'=>'notification_unavailable']);}
