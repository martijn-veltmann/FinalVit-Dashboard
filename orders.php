<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-orders.php';
fv_headers();header('Content-Type: application/json; charset=utf-8');
function fv_orders_reply(int $status,array $body):never{http_response_code($status);echo json_encode($body,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
$method=$_SERVER['REQUEST_METHOD']??'';
if(!in_array($method,['GET','POST'],true)){header('Allow: GET, POST');fv_orders_reply(405,['error'=>'Methode niet toegestaan.']);}
if(!fv_https())fv_orders_reply(403,['error'=>'HTTPS vereist.']);
try{
    $u=fv_user();if(!$u||(int)$u['must_change'])fv_orders_reply(401,['error'=>'Log opnieuw in.']);
    $input=[];
    if($method==='POST'){
        $host=strtolower((string)($_SERVER['HTTP_HOST']??''));
        if(!preg_match('/^[a-z0-9.-]+(?::443)?$/D',$host)||strtolower((string)($_SERVER['HTTP_ORIGIN']??''))!=='https://'.$host||($_SERVER['HTTP_X_HOLOMED_REQUEST']??'')!=='orders-v1'||!preg_match('/^application\/json(?:\s*;|$)/i',(string)($_SERVER['CONTENT_TYPE']??'')))fv_orders_reply(403,['error'=>'Ongeldig verzoek.']);
        $body=(string)file_get_contents('php://input',false,null,0,4097);
        if(strlen($body)>4096)fv_orders_reply(413,['error'=>'Verzoek te groot.']);
        $input=json_decode($body,true,8,JSON_THROW_ON_ERROR);
        if(!is_array($input)||array_is_list($input))throw new InvalidArgumentException('Ongeldig orderverzoek.');
    }
    $c=fv_woo_read(fv_private_dir());$status=fv_woo_status($c);
    if($method==='GET')fv_orders_reply(200,['connection'=>$status]);
    $channel=$input['channel']??null;$action=$input['action']??null;
    if(!is_string($channel)||!in_array($channel,['all','finalvit'],true)||!in_array($action,['list','detail'],true))throw new InvalidArgumentException('Ongeldig verkoopkanaal of actie.');
    if($action==='list')fv_order_list_query($input);
    if(!$c)fv_orders_reply(200,['connection'=>$status,'coverage'=>['finalvit'],'result'=>null]);
    if($action==='detail'){
        if(!is_string($input['id']??null))throw new InvalidArgumentException('Ongeldige orderreferentie.');
        fv_orders_reply(200,['connection'=>$status,'order'=>fv_order_detail($c,$input['id'])]);
    }
    fv_orders_reply(200,['connection'=>$status,'coverage'=>['finalvit'],'result'=>fv_order_list($c,$input)]);
}catch(InvalidArgumentException|JsonException $e){fv_orders_reply(400,['error'=>'Ongeldige orderselectie.']);}
catch(FVOrderException $e){fv_orders_reply(502,['error'=>$e->getMessage()]);}
catch(Throwable $e){fv_orders_reply(503,['error'=>'Orderverbinding tijdelijk niet beschikbaar.']);}
