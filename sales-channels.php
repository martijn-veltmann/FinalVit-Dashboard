<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-channels.php';
fv_headers();header('Content-Type: application/json; charset=utf-8');
function channel_reply(int $status,array $data):never{
    http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);exit;
}
if(!fv_https())channel_reply(403,['error'=>'HTTPS vereist.']);
$method=$_SERVER['REQUEST_METHOD']??'';
if(!in_array($method,['GET','POST'],true)){header('Allow: GET, POST');channel_reply(405,['error'=>'Methode niet toegestaan.']);}
try{
    if(!fv_installed())channel_reply(403,['error'=>'Rond eerst de portaalinstallatie af.']);
    $u=fv_user();
    if(!$u||(int)$u['must_change'])channel_reply(401,['error'=>'Log opnieuw in.']);
    $dir=fv_private_dir();
    if($method==='GET'){
        $data=['channels'=>fv_channels_load($dir)];
        if($u['role']==='admin')$data['csrf']=fv_form_token();
        channel_reply(200,$data);
    }
    if($u['role']!=='admin')channel_reply(403,['error'=>'Geen beheerdersrechten.']);
    fv_form_check();
    if(fv_form_value('action')!=='add')throw new InvalidArgumentException('Onbekende actie.');
    $channels=fv_channels_add($dir,$u,$_POST);
    channel_reply(200,['ok'=>true,'channels'=>$channels,'csrf'=>fv_form_token()]);
}catch(InvalidArgumentException $e){channel_reply(400,['error'=>$e->getMessage()]);}
catch(Throwable $e){channel_reply(503,['error'=>'Verkoopkanalen zijn tijdelijk niet beschikbaar of het verzoek is ongeldig.']);}
