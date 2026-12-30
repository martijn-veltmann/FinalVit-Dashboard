<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-media.php';
require_once __DIR__.'/portal-inventory.php';
require_once __DIR__.'/portal-catalog-native.php';
fv_headers();header('Content-Type: application/json; charset=utf-8');
function fv_cat_reply(int $status,array $body):never{http_response_code($status);echo fv_cat_json($body);exit;}
if(!fv_https())fv_cat_reply(403,['error'=>'https_required']);
$method=$_SERVER['REQUEST_METHOD']??'';
if(!in_array($method,['GET','POST'],true)){header('Allow: GET, POST');fv_cat_reply(405,['error'=>'method']);}
try{
    $u=fv_user();if(!$u||(int)$u['must_change'])fv_cat_reply(401,['error'=>'login_required']);
    $admin=$u['role']==='admin';$dir=fv_private_dir();$db=fv_db();fv_cat_schema($db);fv_cat_content_schema($db);fv_media_schema($db);fv_inv_schema($db);
    $nativeEnabled=$admin&&fv_cat_native_enabled()&&fv_cat_native_schema_ready($db);
    $groups=fv_cat_channels($dir);$registry=fv_cat_flat_channels($groups);
    if($method==='GET'){
        if(array_key_exists('lookup',$_GET)){
            if(!$admin)fv_cat_reply(403,['error'=>'admin_required']);
            if(!is_string($_GET['lookup']))throw new InvalidArgumentException('catalog_lookup');
            fv_cat_reply(200,['lookup'=>fv_cat_candidates($db,$_GET['lookup'],($_GET['name']??null)==='1')]);
        }
        $id=$_GET['id']??null;
        if($id!==null){
            if(!is_string($id))throw new InvalidArgumentException('catalog_product');
            $detail=fv_cat_detail($db,$id);
            if(isset($_GET['locale'])){
                if(!is_string($_GET['locale'])||!is_string($_GET['channel']??''))throw new InvalidArgumentException('catalog_locale');
                $ctx=fv_cat_text_context($detail,$_GET['locale'],$_GET['channel']??'',$registry);
                $ctx['ai_ready']=$admin&&fv_cat_ai_config()!==null;
                fv_cat_reply(200,['editor'=>$ctx]);
            }
            $detail=fv_cat_native_detail($db,$id,$detail);
            $detail=fv_cat_content_apply_title($detail);$detail['product']=fv_media_thumbnail($db,$detail['product']);
            $detail['content_overview']=fv_cat_content_overview($detail,$registry);
            if(!$admin)foreach($detail['records'] as &$record){unset($record['payload']['business_meta']['_woosea_cost_of_good_sold']);}unset($record);
            fv_cat_reply(200,['detail'=>fv_inv_free_detail($db,$detail)]);
        }
        fv_cat_reply(200,['status'=>fv_cat_status($db),'products'=>fv_inv_free_list($db,fv_media_list($db,fv_cat_content_list($db,fv_cat_list($db)))),'trash'=>$admin?fv_cat_content_list($db,fv_cat_trash_list($db)):[],'groups'=>$groups,'can_import'=>$admin&&fv_woo_read($dir)!==null,'can_edit'=>$admin,'can_native_create'=>$nativeEnabled]);
    }
    if(!$admin)fv_cat_reply(403,['error'=>'admin_required']);
    $host=strtolower((string)($_SERVER['HTTP_HOST']??''));
    if(!preg_match('/^[a-z0-9.-]+(?::443)?$/D',$host)||strtolower((string)($_SERVER['HTTP_ORIGIN']??''))!=='https://'.$host||($_SERVER['HTTP_X_HOLOMED_REQUEST']??'')!=='catalog-v1'||!preg_match('/^application\/json(?:\s*;|$)/i',(string)($_SERVER['CONTENT_TYPE']??'')))fv_cat_reply(403,['error'=>'invalid_request']);
    $raw=(string)file_get_contents('php://input',false,null,0,524289);
    if(strlen($raw)>524288)fv_cat_reply(413,['error'=>'request_too_large']);
    $input=json_decode($raw,true,12,JSON_THROW_ON_ERROR);
    if(!is_array($input)||array_is_list($input))throw new InvalidArgumentException('invalid_request');
    $action=$input['action']??'';
    // When native editing is paused, imported Woo products remain editable but native editorial data are read-only.
    $targetId=$input['id']??null;
    if(is_string($targetId)&&fv_cat_id($targetId)&&fv_cat_native_paused($db,$targetId))fv_cat_reply(409,['error'=>'catalog_native_disabled']);

    if($action==='native_draft_create'){
        if(!$nativeEnabled)fv_cat_reply(409,['error'=>'catalog_native_disabled']);
        // Local concept only; no source write, publication, price, inventory or channel selection.
        if(!is_array($input['product']??null)||array_is_list($input['product']))throw new InvalidArgumentException('native_payload');
        fv_cat_reply(201,['native_draft'=>fv_cat_native_draft_create($db,$u,$input['product'])]);
    }
    if(in_array($action,['native_draft_rename','native_draft_update'],true)){
        if(!$nativeEnabled)fv_cat_reply(409,['error'=>'catalog_native_disabled']);
        $allowed=['action','id','name','revision'];
        if($action==='native_draft_update')array_push($allowed,'basics','unit_contents');
        if(array_diff(array_keys($input),$allowed))throw new InvalidArgumentException('native_update_fields');
        if(!is_string($input['id']??null)||!is_string($input['name']??null)||!is_string($input['revision']??null))throw new InvalidArgumentException('native_update_fields');
        $basics=null;
        if($action==='native_draft_update'){
            if(!is_array($input['basics']??null))throw new InvalidArgumentException('native_update_fields');
            if(array_key_exists('unit_contents',$input)&&!is_array($input['unit_contents']))throw new InvalidArgumentException('native_unit_changes');
            $basics=$input['basics'];
        }
        fv_cat_reply(200,['native_draft'=>fv_cat_native_draft_update($db,$u,$input['id'],$input['name'],$input['revision'],$basics,$input['unit_contents']??null)]);
    }
    if(in_array($action,['availability','trash','restore'],true))fv_cat_reply(200,['lifecycle'=>fv_cat_lifecycle_change($db,$u,$input)]);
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
    if(in_array($action,['text_save','text_suggest'],true)){
        if(!is_string($input['id']??null)||!is_string($input['locale']??null)||!is_string($input['channel']??null))throw new InvalidArgumentException('catalog_text_fields');
        $id=$input['id'];$locale=$input['locale'];$channel=$input['channel'];
        if($action==='text_suggest')fv_cat_reply(200,['suggestion'=>fv_cat_ai_suggest($db,$u,$id,$locale,$channel,$input,$registry)]);
        fv_cat_text_save($db,$u,$id,$locale,$channel,$input,$registry);
        $detail=fv_cat_content_apply_title(fv_cat_detail($db,$id));
        $detail=fv_cat_native_detail($db,$id,$detail);
        $detail['product']=fv_media_thumbnail($db,$detail['product']);$detail['content_overview']=fv_cat_content_overview($detail,$registry);
        fv_cat_reply(200,['detail'=>fv_inv_free_detail($db,$detail)]);
    }
    if($action==='stock'){
        if(!is_string($input['unit']??null)||!array_key_exists('quantity',$input))throw new InvalidArgumentException('catalog_stock');
        // Stale rc.20 clients must reload; inventory writes now require revisions and audit history.
        fv_cat_reply(409,['error'=>'inventory_conflict']);
    }
    throw new InvalidArgumentException('invalid_action');
}catch(InvalidArgumentException|JsonException $e){
    if($e->getMessage()==='native_idempotency_conflict')fv_cat_reply(409,['error'=>'native_idempotency_conflict']);
    fv_cat_reply(400,['error'=>'invalid_selection']);
}
catch(Throwable $e){
    $code=$e->getMessage();
    if($code==='catalog_native_size_locked')fv_cat_reply(409,['error'=>$code]);
    if(in_array($code,['catalog_busy','catalog_native_conflict','catalog_text_conflict','catalog_lifecycle_conflict','catalog_source_missing','catalog_product_trashed','catalog_redirect_invalid','catalog_redirect_in_use','catalog_redirect_scope'],true))fv_cat_reply(409,['error'=>$code]);
    if($code==='catalog_ai_limit')fv_cat_reply(429,['error'=>$code]);
    if(in_array($code,['catalog_ai_not_configured','catalog_ai_source_long','catalog_ai_incomplete','catalog_ai_unavailable'],true))fv_cat_reply(503,['error'=>$code]);
    fv_cat_reply(503,['error'=>'catalog_unavailable']);
}
