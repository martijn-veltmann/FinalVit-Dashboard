<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-daily-data.php';
require_once __DIR__.'/portal-daily-view.php';
fv_headers();
if(!fv_https()){http_response_code(403);exit('HTTPS vereist.');}
$method=$_SERVER['REQUEST_METHOD']??'';
if(!in_array($method,['GET','POST'],true)){header('Allow: GET, POST');http_response_code(405);exit;}
$format=$_GET['format']??'';
if(!in_array($format,['','json','fragment'],true)){http_response_code(400);exit('Ongeldig formaat.');}
$fragment=$format==='fragment';
try{
    $actor=fv_user();
    if(!$actor){if($fragment||$format==='json'){http_response_code(401);exit('Inloggen vereist.');}fv_redirect('login.php');}
    if((int)$actor['must_change']){if($fragment||$format==='json'){http_response_code(403);exit('Wijzig eerst het wachtwoord.');}fv_redirect('account.php');}
    if($actor['role']!=='admin'){http_response_code(403);exit('Alleen beheerders kunnen dagelijkse dataverzameling beheren.');}
    $db=fv_db();fv_daily_schema($db);
    $channelNames=array_column(fv_channels_load(fv_private_dir()),'name','id');
}catch(Throwable $e){http_response_code(503);exit('Dagelijkse dataopslag is tijdelijk niet beschikbaar.');}

$rawScope=$method==='POST'?($_POST['scope']??'all'):($_GET['scope']??'all');
$scope=is_string($rawScope)&&($rawScope==='all'||isset($channelNames[$rawScope]))?$rawScope:'all';
$rawView=$method==='POST'?($_POST['view']??'overview'):($_GET['view']??'overview');
$view=$rawView==='tracking'?'tracking':'overview';
$lang=is_string($_GET['lang']??null)&&in_array($_GET['lang'],['nl','en','de'],true)?$_GET['lang']:'nl';
$destination='./?settings='.($view==='tracking'?'tracking':'daily').'&scope='.rawurlencode($scope);

if($method==='POST'){
    try{
        fv_form_check();
        if(fv_form_value('action')!=='queue')throw new InvalidArgumentException('Ongeldige actie.');
        $pending=(bool)$db->query("SELECT COUNT(*) FROM fv_daily_runs WHERE state IN ('queued','running')")->fetchColumn();
        // Keep the existing worker schedule and unique manual pending key.
        if(!$pending)fv_daily_queue($db,'manual');
        if($fragment){header('Content-Type: application/json; charset=utf-8');echo '{"ok":true}';exit;}
        fv_redirect($destination);
    }catch(Throwable $e){
        http_response_code(400);
        if($fragment){header('Content-Type: application/json; charset=utf-8');echo '{"ok":false}';}
        else echo 'De aanvraag kon niet worden opgeslagen. Open dit scherm opnieuw en probeer het nog eens.';
        exit;
    }
}
try{
    $explicitRun=isset($_GET['run']);
    $runId=$explicitRun?filter_var($_GET['run'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]):null;
    if($explicitRun&&$runId===false)throw new InvalidArgumentException('Ongeldige run.');
    // Legacy direct links now open the real portal workspace. The old #tracking
    // fragment is handled by the portal on arrival; JSON URLs stay unchanged.
    if($format===''){
        // Retain the current user workspace if an older URL had no explicit scope.
        $url='./?settings='.($view==='tracking'?'tracking':'daily');
        if(isset($_GET['scope']))$url.='&scope='.rawurlencode($scope);
        if($explicitRun)$url.='&run='.$runId;
        fv_redirect($url);
    }
    $worker=$db->query('SELECT last_tick_at FROM fv_daily_worker WHERE id=1')->fetchColumn();
    $runs=$db->query('SELECT id,kind,local_date,state,requested_at,started_at,finished_at FROM fv_daily_runs ORDER BY id DESC LIMIT 10')->fetchAll();
    $selected=$runs[0]??null;
    if($explicitRun){
        $q=$db->prepare('SELECT id,kind,local_date,state,requested_at,started_at,finished_at FROM fv_daily_runs WHERE id=?');
        $q->execute([$runId]);$selected=$q->fetch();
        if(!$selected){http_response_code(404);exit('Synchronisatieronde niet gevonden.');}
    }
    if($format==='json'){
        if(!$selected){http_response_code(404);exit('Synchronisatieronde niet gevonden.');}
        $q=$db->prepare('SELECT channel_id,source,outcome,observed_at,report_at,fresh,message,payload FROM fv_daily_reports WHERE run_id=? ORDER BY channel_id,source');
        $q->execute([(int)$selected['id']]);$rows=[];
        foreach($q as $r){
            $r['payload']=json_decode($r['payload'],true,32,JSON_THROW_ON_ERROR);
            $r['fresh']=(bool)$r['fresh'];$rows[]=$r;
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="holomed-daily-'.(int)$selected['id'].'.json"');
        echo json_encode(['schema_version'=>1,'run'=>$selected,'timestamp_zone'=>'UTC','sources'=>$rows],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
    $reports=[];$groups=[];
    if($selected){
        $q=$db->prepare('SELECT channel_id,source,outcome,observed_at,report_at,fresh,message FROM fv_daily_reports WHERE run_id=? ORDER BY channel_id,source');
        $q->execute([(int)$selected['id']]);$reports=$q->fetchAll();
        $groups=fv_tracking_load($db,(int)$selected['id']);
    }
    $pending=(bool)$db->query("SELECT COUNT(*) FROM fv_daily_runs WHERE state IN ('queued','running')")->fetchColumn();
    $csrf=fv_form_token();
    // Buffer the fragment to avoid sending incomplete markup if a report is invalid.
    ob_start();
    try{
        fv_daily_ui_render($lang,$view,$scope,$channelNames,$runs,$selected,$reports,$groups,$worker,$pending,$csrf,$explicitRun);
        $html=ob_get_clean();
    }catch(Throwable $e){ob_end_clean();throw $e;}
    header('Content-Type: text/html; charset=utf-8');
    echo $html;
}catch(InvalidArgumentException $e){http_response_code(400);exit('Ongeldige selectie.');}
catch(Throwable $e){http_response_code(503);exit('Synchronisatielogboek tijdelijk niet beschikbaar.');}
