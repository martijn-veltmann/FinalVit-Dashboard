<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-users.php';
require_once __DIR__.'/portal-notifications.php';
fv_headers();header('Content-Type: application/json; charset=utf-8');
function settings_reply(int $status,array $payload):never{
    http_response_code($status);echo json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);exit;
}
if(!fv_https())settings_reply(403,['error'=>'HTTPS vereist.']);
$method=$_SERVER['REQUEST_METHOD']??'';
if(!in_array($method,['GET','POST'],true)){header('Allow: GET, POST');settings_reply(405,['error'=>'Methode niet toegestaan.']);}
$section=$_GET['section']??'';
if(!in_array($section,['users','archive'],true))settings_reply(400,['error'=>'Onbekende instelling.']);
try{
    if(!fv_installed())settings_reply(403,['error'=>'Rond eerst de portaalinstallatie af.']);
    $u=fv_user();
    if(!$u||(int)$u['must_change'])settings_reply(401,['error'=>'Log opnieuw in.']);
    if($u['role']!=='admin')settings_reply(403,['error'=>'Geen beheerdersrechten.']);
    $db=fv_db();
    if($method==='GET'){
        $data=['csrf'=>fv_form_token()];
        if($section==='users'){$data['users']=$db->query('SELECT id,email,name,role,active,must_change FROM fv_users ORDER BY name,id')->fetchAll();fv_notice_schema($db);$data['notifications']=(object)fv_notice_admin_summary($db,$u);}
        else $data['archive']=$db->query('SELECT source,COUNT(*) AS copies,MAX(recorded_at) AS latest FROM fv_data_archive GROUP BY source ORDER BY source')->fetchAll();
        settings_reply(200,$data);
    }
    fv_form_check();
    $action=fv_form_value('action');
    if($section==='users')$message=fv_manage_portal_user($db,$u,$action,$_POST);
    else{
        if($action!=='archive')throw new InvalidArgumentException('Onbekende actie.');
        require_once __DIR__.'/portal-archive.php';@set_time_limit(35);
        $r=fv_archive_store($db,fv_archive_payloads());
        $message=$r['new'].' nieuwe archiefkopieën opgeslagen; '.$r['existing'].' ongewijzigd. Bestaande bestanden zijn behouden.';
    }
    settings_reply(200,['ok'=>true,'message'=>$message]);
}catch(InvalidArgumentException $e){settings_reply(400,['error'=>$e->getMessage()]);}
catch(PDOException $e){
    if(($e->errorInfo[0]??'')==='23000'&&(int)($e->errorInfo[1]??0)===1062)settings_reply(409,['error'=>'Dit e-mailadres bestaat al.']);
    settings_reply(503,['error'=>'De databaseactie kon niet worden uitgevoerd.']);
}catch(Throwable $e){settings_reply(403,['error'=>'Actie niet uitgevoerd. Controleer toegang en formulier.']);}
