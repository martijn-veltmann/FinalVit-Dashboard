<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-catalog.php';
fv_headers();header('Content-Type: application/json; charset=utf-8');
function fv_cat_reply(int $status,array $body):never{http_response_code($status);echo fv_cat_json($body);exit;}
if(!fv_https())fv_cat_reply(403,['error'=>'https_required']);
$method=$_SERVER['REQUEST_METHOD']??'';
if(!in_array($method,['GET','POST'],true)){header('Allow: GET, POST');fv_cat_reply(405,['error'=>'method']);}
try{
    $u=fv_user();if(!$u||(int)$u['must_change'])fv_cat_reply(401,['error'=>'login_required']);
    $admin=$u['role']==='admin';$dir=fv_private_dir();$db=fv_db();fv_cat_schema($db);
    $groups=fv_cat_channels($dir);$registry=fv_cat_flat_channels($groups);
    if($method==='GET'){
        $id=$_GET['id']??null;
        if($id!==null){
            if(!is_string($id))throw new InvalidArgumentException('catalog_product');
            $detail=fv_cat_detail($db,$id);
            if(!$admin)foreach($detail['records'] as &$record){unset($record['payload']['business_meta']['_woosea_cost_of_good_sold']);}unset($record);
            fv_cat_reply(200,['detail'=>$detail]);
        }
        fv_cat_reply(200,['status'=>fv_cat_status($db),'products'=>fv_cat_list($db),'groups'=>$groups,'can_import'=>$admin&&fv_woo_read($dir)!==null,'can_edit'=>$admin]);
    }
    if(!$admin)fv_cat_reply(403,['error'=>'admin_required']);
    $host=strtolower((string)($_SERVER['HTTP_HOST']??''));
    if(!preg_match('/^[a-z0-9.-]+(?::443)?$/D',$host)||strtolower((string)($_SERVER['HTTP_ORIGIN']??''))!=='https://'.$host||($_SERVER['HTTP_X_HOLOMED_REQUEST']??'')!=='catalog-v1'||!preg_match('/^application\/json(?:\s*;|$)/i',(string)($_SERVER['CONTENT_TYPE']??'')))fv_cat_reply(403,['error'=>'invalid_request']);
    $raw=(string)file_get_contents('php://input',false,null,0,32769);
    if(strlen($raw)>32768)fv_cat_reply(413,['error'=>'request_too_large']);
    $input=json_decode($raw,true,12,JSON_THROW_ON_ERROR);
    if(!is_array($input)||array_is_list($input))throw new InvalidArgumentException('invalid_request');
    $action=$input['action']??'';
    if(in_array($action,['import_start','import_step'],true)){
        $c=fv_woo_read($dir);if(!$c)fv_cat_reply(409,['error'=>'woo_not_connected']);
        $status=$action==='import_start'?fv_cat_start($db,$dir):fv_cat_step($db,$dir,$c);
        fv_cat_reply(200,['status'=>$status]);
    }
    if($action==='plan'){
        if(!is_string($input['id']??null)||!is_array($input['channels']??null))throw new InvalidArgumentException('catalog_selection');
        // Explicit local selection only; no marketplace API or publication operation exists.
        fv_cat_save_plan($db,$u,$input['id'],$input['channels'],$registry);
        fv_cat_reply(200,['channels'=>fv_cat_plans($db,$input['id'])]);
    }
    if($action==='stock'){
        if(!is_string($input['unit']??null)||!array_key_exists('quantity',$input))throw new InvalidArgumentException('catalog_stock');
        fv_cat_save_stock($db,$u,$input['unit'],$input['quantity']);
        fv_cat_reply(200,['ok'=>true]);
    }
    throw new InvalidArgumentException('invalid_action');
}catch(InvalidArgumentException|JsonException $e){fv_cat_reply(400,['error'=>'invalid_selection']);}
catch(Throwable $e){if($e->getMessage()==='catalog_busy')fv_cat_reply(409,['error'=>'catalog_busy']);fv_cat_reply(503,['error'=>'catalog_unavailable']);}
