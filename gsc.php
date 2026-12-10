<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow, noarchive');
function respond(int $code,array $data):never{
    http_response_code($code);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);exit;
}
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method, ['GET','POST'], true)) {
    header('Allow: GET, POST');
    respond(405, ['error'=>'Methode niet toegestaan']);
}
require_once __DIR__.'/portal-auth.php';
fv_auth_require();
if (strtolower((string)($_SERVER['HTTPS'] ?? '')) !== 'on' && (string)($_SERVER['SERVER_PORT'] ?? '') !== '443') {
    respond(403, ['error'=>'HTTPS vereist']);
}
if ($method === 'POST') {
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $origin = strtolower((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
    if (!preg_match('/^[a-z0-9.-]+(?::443)?$/D', $host) ||
        $origin !== 'https://' . $host ||
        ($_SERVER['HTTP_X_FINALVIT_REQUEST'] ?? '') !== 'gsc-v1' ||
        !preg_match('/^application\/json(?:\s*;|$)/i', (string)($_SERVER['CONTENT_TYPE'] ?? ''))) {
        respond(403, ['error'=>'Alleen een verzoek vanaf het eigen portaal is toegestaan']);
    }
}
$dir = realpath(dirname(__DIR__) . '/private-finalvit-dashboard');
$docroot = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? __DIR__));
if ($dir === false || $docroot === false || $dir === $docroot ||
    str_starts_with($dir, $docroot . DIRECTORY_SEPARATOR) || !is_writable($dir)) {
    respond(503, ['error'=>'Search Console privéopslag niet beschikbaar']);
}
require_once __DIR__.'/gsc-data.php';
require_once __DIR__.'/gsc-catalog.php';
try{
    $days=28;$input=[];
    if($method==='GET'){$days=filter_var($_GET['days']??28,FILTER_VALIDATE_INT);}
    else{
        $input=json_decode((string)file_get_contents('php://input',false,null,0,8193),true,8,JSON_THROW_ON_ERROR);
        if(!is_array($input))throw new InvalidArgumentException('Ongeldig verzoek');
        $days=$input['days']??28;
    }
    if(!is_int($days)||!in_array($days,[28,90],true))throw new InvalidArgumentException('Kies 28 of 90 dagen');
    $configured=fv_google_gsc_property($dir)!==null||fv_gsc_config($dir)!==null;$cached=fv_gsc_cache($dir,$days);
    if($method==='GET')respond(200,['configured'=>$configured,'property'=>fv_gsc_property($dir),'report'=>$cached,'catalog'=>fv_gsc_product_catalog()]);
    if(!$configured)respond(409,['error'=>'Search Console nog niet gekoppeld']);
    $action=$input['action']??'';
    if(!in_array($action,['refresh','details','keyword','trend'],true))throw new InvalidArgumentException('Onbekende actie');
    $page=$input['page']??null;$country=$input['country']??null;$query=$input['query']??null;
    if(in_array($action,['details','trend'],true)&&(!is_string($page)||!fv_gsc_page($page)))throw new InvalidArgumentException('Ongeldige FinalVit-landingspagina');
    if($action==='keyword'&&(!is_string($query)||trim($query)===''||strlen($query)>250))throw new InvalidArgumentException('Vul een zoekterm in');
    if($country!==null&&(!is_string($country)||!in_array($country,fv_gsc_countries(),true)))throw new InvalidArgumentException('Ongeldig land');
    $lockfile=$dir.'/gsc-refresh.lock';if(is_link($lockfile))throw new RuntimeException('Ongeldige privéopslag');
    $lock=@fopen($lockfile,'c+');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))respond(409,['error'=>'Er wordt al een Google-rapport opgehaald']);
    @chmod($lockfile,0600);
    $last=(int)trim((string)stream_get_contents($lock));if(time()-$last<5)respond(429,['error'=>'Wacht enkele seconden tussen Google-opvragen']);
    ftruncate($lock,0);rewind($lock);fwrite($lock,(string)time());fflush($lock);
    @set_time_limit(65);
    $report=fv_gsc_fetch($dir,$days,in_array($action,['details','trend'],true)?$page:null,in_array($action,['details','trend'],true)?$country:null,$action==='keyword'?trim($query):($action==='trend'&&is_string($query)?trim($query):null),$action==='trend');
    if($action==='refresh')fv_gsc_save($dir,$days,$report);
    respond(200,['configured'=>true,'property'=>$report['property'],'report'=>$report]);
}catch(InvalidArgumentException|JsonException $e){respond(400,['error'=>'Ongeldig rapportverzoek']);}
catch(Throwable $e){respond(502,['error'=>substr($e->getMessage(),0,220)]);}
