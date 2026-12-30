<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-media.php';
require_once __DIR__.'/portal-catalog-native.php';
fv_headers();header('Content-Type: application/json; charset=utf-8');
function fv_media_reply(int $status,array $body):never{http_response_code($status);echo fv_cat_json($body);exit;}
if(!fv_https())fv_media_reply(403,['error'=>'https_required']);
$method=$_SERVER['REQUEST_METHOD']??'';
if(!in_array($method,['GET','POST'],true)){header('Allow: GET, POST');fv_media_reply(405,['error'=>'method']);}
try{
    $actor=fv_user();if(!$actor||(int)$actor['must_change'])fv_media_reply(401,['error'=>'login_required']);
    $admin=$actor['role']==='admin';$db=fv_db();fv_cat_schema($db);fv_cat_content_schema($db);fv_media_schema($db);
    $registry=fv_cat_flat_channels(fv_cat_channels(fv_private_dir()));
    if($method==='GET'){
        if(isset($_GET['asset'])){
            $id=$_GET['product']??null;$asset=$_GET['asset'];
            if(!fv_cat_id($id)||!fv_media_id($asset)||!str_starts_with($asset,'u-'))fv_media_reply(404,['error'=>'not_found']);
            $r=fv_cat_query($db,'SELECT a.filename,a.bytes,a.content FROM fv_media_assets a JOIN fv_catalog_master m ON m.id=a.product_id WHERE a.product_id=? AND a.id=? AND '.fv_cat_usable_sql('m'),[$id,$asset])->fetch();
            if(!$r)fv_media_reply(404,['error'=>'not_found']);
            header('Content-Type: image/webp');header('Content-Disposition: inline; filename="'.$r['filename'].'"');header('Content-Length: '.(int)$r['bytes']);echo $r['content'];exit;
        }
        $id=$_GET['id']??null;if(!fv_cat_id($id))throw new InvalidArgumentException('media_product');
        $unit=$_GET['unit']??'';$channel=$_GET['channel']??'';$locale=$_GET['locale']??'';
        if(!is_string($unit)||!is_string($channel)||!is_string($locale))throw new InvalidArgumentException('media_scope');
        fv_media_reply(200,['view'=>fv_media_view($db,fv_cat_detail($db,$id),$registry,$unit,$channel,$locale),'can_edit'=>$admin&&!fv_cat_native_paused($db,$id)]);
    }
    if(!$admin)fv_media_reply(403,['error'=>'admin_required']);
    $host=strtolower((string)($_SERVER['HTTP_HOST']??''));
    if(!preg_match('/^[a-z0-9.-]+(?::443)?$/D',$host)||strtolower((string)($_SERVER['HTTP_ORIGIN']??''))!=='https://'.$host||($_SERVER['HTTP_X_HOLOMED_REQUEST']??'')!=='media-v1'||!preg_match('/^application\/json(?:\s*;|$)/i',(string)($_SERVER['CONTENT_TYPE']??'')))fv_media_reply(403,['error'=>'invalid_request']);
    $raw=(string)file_get_contents('php://input',false,null,0,5700001);
    if(strlen($raw)>5700000)fv_media_reply(413,['error'=>'request_too_large']);
    $input=json_decode($raw,true,20,JSON_THROW_ON_ERROR);
    if(!is_array($input)||array_is_list($input))throw new InvalidArgumentException('media_input');
    if(fv_cat_id($input['id']??null)&&fv_cat_native_paused($db,$input['id']))fv_media_reply(409,['error'=>'catalog_native_disabled']);
    if(($input['action']??'')==='refresh_source'){
        if(!fv_cat_id($input['id']??null))throw new InvalidArgumentException('media_product');
        fv_media_reply(200,['source'=>fv_media_refresh_source($db,$actor,fv_cat_detail($db,$input['id']))]);
    }
    if(($input['action']??'')==='upload')fv_media_reply(200,['asset'=>fv_media_upload($db,$actor,$input)]);
    fv_media_reply(200,['view'=>fv_media_save($db,$actor,$input,$registry),'can_edit'=>true]);
}catch(InvalidArgumentException|JsonException $e){fv_media_reply(400,['error'=>'invalid_selection']);}
catch(Throwable $e){if(in_array($e->getMessage(),['media_conflict','catalog_product_trashed'],true))fv_media_reply(409,['error'=>$e->getMessage()]);if($e->getMessage()==='media_source_unavailable')fv_media_reply(503,['error'=>'media_source_unavailable']);fv_media_reply(503,['error'=>'media_unavailable']);}
