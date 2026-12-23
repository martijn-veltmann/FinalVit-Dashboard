<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-inventory.php';
require_once __DIR__.'/portal-guided-import.php';
fv_headers();header('Content-Type: application/json; charset=utf-8');
function fv_inv_reply(int $status,array $body):never{http_response_code($status);echo fv_cat_json($body);exit;}
if(!fv_https())fv_inv_reply(403,['error'=>'https_required']);
$method=$_SERVER['REQUEST_METHOD']??'';
if(!in_array($method,['GET','POST'],true)){header('Allow: GET, POST');fv_inv_reply(405,['error'=>'method']);}
try{
    $u=fv_user();if(!$u||(int)$u['must_change'])fv_inv_reply(401,['error'=>'login_required']);
    $admin=$u['role']==='admin';$db=fv_db();fv_cat_schema($db);fv_cat_content_schema($db);fv_inv_schema($db);
    $groups=fv_inv_groups(fv_cat_channels(fv_private_dir()));
    if($method==='GET'){
        if(($_GET['mapping']??'')==='1'){if(!$admin)fv_inv_reply(403,['error'=>'admin_required']);fv_inv_reply(200,['mapping'=>fv_exact_view($db)]);}
        $id=$_GET['id']??null;if($id!==null&&!fv_cat_id($id))throw new InvalidArgumentException('inventory_product');
        $view=fv_inv_view($db,$groups,$id);$view['can_edit']=$admin;fv_inv_reply(200,$view);
    }
    if(!$admin)fv_inv_reply(403,['error'=>'admin_required']);
    $host=strtolower((string)($_SERVER['HTTP_HOST']??''));
    if(!preg_match('/^[a-z0-9.-]+(?::443)?$/D',$host)||strtolower((string)($_SERVER['HTTP_ORIGIN']??''))!=='https://'.$host||($_SERVER['HTTP_X_HOLOMED_REQUEST']??'')!=='inventory-v1'||!preg_match('/^application\/json(?:\s*;|$)/i',(string)($_SERVER['CONTENT_TYPE']??'')))fv_inv_reply(403,['error'=>'invalid_request']);
    $raw=(string)file_get_contents('php://input',false,null,0,524289);if(strlen($raw)>524288)fv_inv_reply(413,['error'=>'request_too_large']);
    $input=json_decode($raw,true,12,JSON_THROW_ON_ERROR);
    if(!is_array($input)||array_is_list($input))throw new InvalidArgumentException('inventory_request');
    switch($input['action']??''){
        case 'mapping_register':fv_inv_reply(200,['mapping'=>fv_exact_register($db,$u,$input)]);
        case 'mapping_hints':fv_inv_reply(200,fv_exact_save_hints($db,$u,$input));
        case 'mapping_save':fv_inv_reply(200,['mapping'=>fv_exact_save($db,$u,$input)]);
        case 'save':fv_inv_save($db,$u,$input,$groups);fv_inv_reply(200,['ok'=>true]);
        case 'guided_preview':fv_inv_reply(200,fv_guided_preview($db,$input));
        case 'guided_confirm':fv_inv_reply(200,fv_guided_confirm($db,$u,$input));
        case 'preview':fv_inv_reply(200,['preview'=>fv_inv_import_preview($db,$input)]);
        case 'apply':fv_inv_reply(200,['result'=>fv_inv_import_apply($db,$u,$input)]);
        default:throw new InvalidArgumentException('inventory_action');
    }
}catch(InvalidArgumentException|JsonException $e){fv_inv_reply(400,['error'=>'invalid_selection']);}
catch(Throwable $e){if(in_array($e->getMessage(),['inventory_conflict','inventory_mapping_duplicate','catalog_product_trashed'],true))fv_inv_reply(409,['error'=>$e->getMessage()]);fv_inv_reply(503,['error'=>'inventory_unavailable']);}
