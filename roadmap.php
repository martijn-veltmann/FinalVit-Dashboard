<?php
declare(strict_types=1);
// Shared roadmap, independent of price queue; private state, authenticated users only.
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow, noarchive');
function respond(int $code,array $data): never {
    http_response_code($code);
    echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function save_roadmap(string $dir,string $file,array $state): void {
    $tmp=tempnam($dir,'.roadmap-');
    if($tmp===false||dirname($tmp)!==$dir)respond(503,['error'=>'Privéopslag niet beschikbaar']);
    @chmod($tmp,0600);
    $encoded=json_encode($state,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
    if($encoded===false||file_put_contents($tmp,$encoded."\n")===false||!rename($tmp,$file)){
        @unlink($tmp);respond(503,['error'=>'Wensenlijst kon niet worden opgeslagen']);
    }
}
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method, ['GET','POST'], true)) {
    header('Allow: GET, POST');
    respond(405, ['error'=>'Methode niet toegestaan']);
}
if (empty($_SERVER['REMOTE_USER']) || !is_string($_SERVER['REMOTE_USER'])) {
    respond(401, ['error'=>'Serverauthenticatie vereist']);
}
if (strtolower((string)($_SERVER['HTTPS'] ?? '')) !== 'on' && (string)($_SERVER['SERVER_PORT'] ?? '') !== '443') {
    respond(403, ['error'=>'HTTPS vereist']);
}
if ($method === 'POST') {
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $origin = strtolower((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
    if (!preg_match('/^[a-z0-9.-]+(?::443)?$/D', $host) ||
        $origin !== 'https://' . $host ||
        ($_SERVER['HTTP_X_FINALVIT_REQUEST'] ?? '') !== 'roadmap-v1' ||
        !preg_match('/^application\/json(?:\s*;|$)/i', (string)($_SERVER['CONTENT_TYPE'] ?? ''))) {
        respond(403, ['error'=>'Alleen een verzoek vanaf het eigen portaal is toegestaan']);
    }
}
$dir = realpath(dirname(__DIR__) . '/private-finalvit-dashboard');
$docroot = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? __DIR__));
if ($dir === false || $docroot === false || $dir === $docroot ||
    str_starts_with($dir, $docroot . DIRECTORY_SEPARATOR) || !is_writable($dir)) {
    respond(503, ['error'=>'Wensenlijst niet beschikbaar: privémap moet schrijfbaar zijn']);
}
$file=$dir.'/roadmap-wishes.json';
$lockFile=$dir.'/roadmap-wishes.lock';
if(is_link($file)||is_link($lockFile))respond(503,['error'=>'Ongeldige privéopslag']);
$lock=@fopen($lockFile,'c+');
if($lock===false||!flock($lock,LOCK_EX))respond(503,['error'=>'Wensenlijst tijdelijk niet beschikbaar']);
@chmod($lockFile,0600);
try{
    if(is_file($file)){
        if(filesize($file)>4000000)throw new RuntimeException('Wensenlijst te groot');
        $state=json_decode((string)file_get_contents($file),true,32,JSON_THROW_ON_ERROR);
    }else{
        require_once __DIR__.'/price-data.php';
        $base=fv_read_base_snapshot();
        $state=$base['roadmap_wishes']??null;
        if(!is_array($state))throw new RuntimeException('Startlijst nog niet beschikbaar');
    }
    if(!is_array($state)||($state['schema_version']??null)!==1||!is_int($state['revision']??null)||!is_int($state['next_id']??null)||!is_array($state['wishes']??null))throw new RuntimeException('Ongeldige wensenlijst');
    if(!is_file($file))save_roadmap($dir,$file,$state);
}catch(Throwable $e){respond(503,['error'=>'Wensenlijst laden mislukt: '.substr($e->getMessage(),0,180)]);}
if($method==='GET')respond(200,$state);
try{
    $input=json_decode((string)file_get_contents('php://input',false,null,0,65537),true,16,JSON_THROW_ON_ERROR);
    if(!is_array($input))throw new RuntimeException('Ongeldig verzoek');
}catch(Throwable $e){respond(400,['error'=>'Ongeldig verzoek']);}
if(($input['revision']??null)!==$state['revision'])respond(409,['error'=>'Een collega heeft de lijst aangepast. Vernieuw en probeer opnieuw.','state'=>$state]);
$action=$input['action']??'';
$now=gmdate('c');
if(in_array($action,['add','edit'],true)){
    $title=$input['title']??null;$description=$input['description']??null;
    if(!is_string($title)||!is_string($description))respond(400,['error'=>'Titel en omschrijving zijn verplicht']);
    $title=trim($title);$description=trim($description);
    if($title===''||$description===''||strlen($title)>300||strlen($description)>12000)respond(400,['error'=>'Vul een titel en omschrijving in (max. 300 en 12.000 bytes).']);
    if($action==='add'){
        if(count($state['wishes'])>=500)respond(409,['error'=>'Wensenlijst vol']);
        $state['wishes'][]=['id'=>$state['next_id']++,'title'=>$title,'description'=>$description,'status'=>'idea','created_at'=>$now,'updated_at'=>$now];
    }else{
        $found=false;foreach($state['wishes'] as &$w){if($w['id']!==($input['id']??null))continue;$w['title']=$title;$w['description']=$description;$w['updated_at']=$now;$found=true;break;}unset($w);
        if(!$found)respond(404,['error'=>'Wens niet gevonden']);
    }
}elseif($action==='reorder'){
    $ids=$input['ids']??null;
    if(!is_array($ids)||count($ids)!==count($state['wishes']))respond(400,['error'=>'Ongeldige volgorde']);
    $byId=[];foreach($state['wishes'] as $w)$byId[$w['id']]=$w;
    $ordered=[];foreach($ids as $id){if(!is_int($id)||!isset($byId[$id]))respond(400,['error'=>'Ongeldige of dubbele wens']);$ordered[]=$byId[$id];unset($byId[$id]);}
    if($byId)respond(400,['error'=>'Ontbrekende wens']);
    $state['wishes']=$ordered;
}elseif($action==='set_status'){
    $status=$input['status']??'';
    if(!in_array($status,['idea','ready_for_ai'],true))respond(400,['error'=>'Ongeldige status']);
    $found=false;foreach($state['wishes'] as &$w){if($w['id']!==($input['id']??null))continue;$w['status']=$status;$w['updated_at']=$now;$found=true;break;}unset($w);
    if(!$found)respond(404,['error'=>'Wens niet gevonden']);
}else respond(400,['error'=>'Onbekende actie']);
$state['revision']++;
save_roadmap($dir,$file,$state);
respond(200,$state);
