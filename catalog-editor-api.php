<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-catalog-editor.php';
fv_headers();
header('Content-Type: application/json; charset=utf-8');
function fv_editor_reply(int $status,array $payload):never{
    http_response_code($status);
    echo fv_cat_json($payload);
    exit;
}
try{
    $actor=fv_editor_user();
    if(!$actor)fv_editor_reply(403,['error'=>'editor_denied']);
    $method=$_SERVER['REQUEST_METHOD']??'';
    if($method==='GET')fv_editor_reply(200,fv_editor_read(fv_db(),$actor,$_GET));
    if($method!=='POST')fv_editor_reply(405,['error'=>'method']);
    $host=strtolower((string)($_SERVER['HTTP_HOST']??''));
    if($_GET||!preg_match('/^[a-z0-9.-]+(?::443)?$/D',$host)
        ||strtolower((string)($_SERVER['HTTP_ORIGIN']??''))!=='https://'.$host
        ||($_SERVER['HTTP_X_HOLOMED_REQUEST']??'')!=='catalog-v1'
        ||!preg_match('/^application\/json(?:\s*;|$)/i',(string)($_SERVER['CONTENT_TYPE']??'')))
        fv_editor_reply(403,['error'=>'invalid_request']);
    $raw=file_get_contents('php://input',false,null,0,524289);
    if(!is_string($raw)||strlen($raw)>524288)fv_editor_reply(413,['error'=>'request_too_large']);
    $body=json_decode($raw,true,12,JSON_THROW_ON_ERROR);
    if(!is_array($body)||array_is_list($body))throw new InvalidArgumentException('editor_body');
    $saved=fv_editor_save(fv_db(),$actor,$body);
    fv_editor_reply($body['action']==='native_draft_create'?201:200,['native_draft'=>$saved]);
}catch(InvalidArgumentException|JsonException $e){
    if($e->getMessage()==='native_idempotency_conflict')fv_editor_reply(409,['error'=>'native_idempotency_conflict']);
    fv_editor_reply(400,['error'=>'invalid_selection']);
}catch(Throwable $e){
    if($e->getMessage()==='editor_denied')fv_editor_reply(403,['error'=>'editor_denied']);
    if(in_array($e->getMessage(),['catalog_native_conflict','catalog_native_size_locked','catalog_busy'],true))
        fv_editor_reply(409,['error'=>$e->getMessage()]);
    fv_editor_reply(503,['error'=>'catalog_unavailable']);
}
