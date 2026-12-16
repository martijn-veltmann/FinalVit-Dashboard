<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-orders.php';
require_once __DIR__.'/portal-order-insights.php';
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
    $dir=fv_private_dir();$c=fv_woo_read($dir);$status=fv_woo_status($c);
    if($method==='GET'){
        if(($_GET['report']??null)==='sales'){
            $sales=$c?fv_sales_cached($dir,$c):['state'=>'unavailable','channel'=>'finalvit','reason'=>'not_connected'];
            // Latest worker outcome is separately labelled; it does not overwrite the cached figures.
            try{
                $q=fv_db()->query("SELECT outcome,observed_at FROM fv_daily_reports WHERE channel_id='finalvit' AND source='woo' ORDER BY run_id DESC LIMIT 1");
                $last=$q->fetch(PDO::FETCH_ASSOC);
                if(is_array($last))$sales['last_worker']=['outcome'=>$last['outcome'],'observed_at'=>str_replace(' ','T',$last['observed_at']).'Z'];
            }catch(Throwable){}
            fv_orders_reply(200,['connection'=>$status,'sales'=>$sales]);
        }
        fv_orders_reply(200,['connection'=>$status]);
    }
    $channel=$input['channel']??null;$action=$input['action']??null;
    if(!is_string($channel)||!in_array($channel,['all','finalvit'],true)||!in_array($action,['list','cache','detail','today','history','growth','prior'],true))throw new InvalidArgumentException('Ongeldig verkoopkanaal of actie.');
    if(in_array($action,['list','cache'],true))fv_order_list_query($input);
    if(in_array($action,['list','cache','history','growth'],true))fv_order_period_selection($input);
    if(!$c)fv_orders_reply(200,['connection'=>$status,'coverage'=>['finalvit'],'result'=>null]);
    if($action==='history')fv_orders_reply(200,['connection'=>$status,'history'=>fv_order_history_step($dir,$c,($input['force']??false)===true,null,$input)]);
    if($action==='growth')fv_orders_reply(200,['connection'=>$status,'history'=>fv_order_history_status(fv_order_private_read($dir,'history',$c),$input)]);
    if($action==='today'){
        $today=fv_order_today($c);
        try{fv_order_today_store($dir,$c,$today);}catch(Throwable){}
        fv_orders_reply(200,['connection'=>$status,'today'=>$today]);
    }
    if($action==='cache'){
        $cached=fv_order_cache_get($dir,$c,$input);
        fv_orders_reply(200,['connection'=>$status,'coverage'=>['finalvit'],'result'=>$cached?fv_order_enrich_history($dir,$c,$cached):null,'cached'=>true,'today'=>fv_order_today_cached($dir,$c),'history'=>fv_order_history_status(fv_order_private_read($dir,'history',$c),$input)]);
    }
    if($action==='prior'){
        if(!is_string($input['id']??null)||!is_int($input['page']??1))throw new InvalidArgumentException('Ongeldige orderreferentie.');
        $history=fv_order_private_read($dir,'history',$c);
        fv_orders_reply(200,['connection'=>$status,'prior'=>fv_order_prior_list($history['active']??[],$input['id'],$input['page']??1)]);
    }
    if($action==='detail'){
        if(!is_string($input['id']??null))throw new InvalidArgumentException('Ongeldige orderreferentie.');
        fv_orders_reply(200,['connection'=>$status,'order'=>fv_order_detail($c,$input['id'])]);
    }
    $result=fv_order_list($c,$input);$cacheSaved=true;
    try{fv_order_cache_put($dir,$c,$input,$result);}catch(Throwable){$cacheSaved=false;}
    fv_orders_reply(200,['connection'=>$status,'coverage'=>['finalvit'],'result'=>fv_order_enrich_history($dir,$c,$result),'cache_saved'=>$cacheSaved,'history'=>fv_order_history_status(fv_order_private_read($dir,'history',$c),$input)]);
}catch(InvalidArgumentException|JsonException $e){fv_orders_reply(400,['error'=>'Ongeldige orderselectie.']);}
catch(FVOrderException $e){fv_orders_reply(502,['error'=>$e->getMessage()]);}
catch(Throwable $e){fv_orders_reply(503,['error'=>'Orderverbinding tijdelijk niet beschikbaar.']);}
