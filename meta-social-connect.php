<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-view.php';
require_once __DIR__.'/portal-meta-social.php';

fv_headers();
if (!fv_https()) {http_response_code(403);exit('HTTPS vereist.');}
$method=$_SERVER['REQUEST_METHOD']??'';
if (!in_array($method,['GET','POST'],true)) {header('Allow: GET, POST');http_response_code(405);exit;}
try {
    $actor=fv_user();
    if (!$actor) fv_redirect('login.php');
    if ((int)$actor['must_change']) fv_redirect('account.php');
    if ($actor['role']!=='admin') {http_response_code(403);exit('Alleen beheerders kunnen Insights configureren.');}
    $dir=fv_private_dir();
    $channels=fv_channels_load($dir);
    $channel=$_GET['channel']??'finalvit';
    $service=is_string($_GET['source']??null)?$_GET['source']:'';
    $source=FV_META_SOCIAL[$service]??null;
    if (!$source) {http_response_code(400);exit('Onbekende koppeling.');}
    if (!in_array($channel,array_column($channels,'id'),true)) {http_response_code(400);exit('Onbekend verkoopkanaal.');}
} catch (Throwable $e) {
    http_response_code(503);exit('Inlogservice of privéopslag tijdelijk niet beschikbaar.');
}

$error=$notice='';
if ($method==='POST') {
    try {
        fv_form_check();
        $action=fv_form_value('action');
        if ($action==='save') {
            fv_social_configure($dir,$actor,$channel,$service,fv_form_value('account'),fv_form_value('token'));
            $notice='Insights-instellingen opgeslagen. Ga terug naar Koppelingen om de verbinding te testen.';
        } elseif ($action==='disconnect' && fv_form_value('confirm')==='yes') {
            fv_social_configure($dir,$actor,$channel,$service,null);
            $notice='Insights is voor dit kanaal ontkoppeld.';
        } else {
            throw new InvalidArgumentException('Onbekende of onbevestigde actie.');
        }
    } catch (InvalidArgumentException $e) {
        $error=$e->getMessage();
    } catch (Throwable $e) {
        $error='De wijziging kon niet worden opgeslagen. Controleer het formulier en probeer opnieuw.';
    }
}

try {$record=fv_meta_read($dir,$source['store'])[$channel]??[];} catch (Throwable $e) {http_response_code(503);exit('Insights-opslag is niet beschikbaar.');}
$channelName=$channels[array_search($channel,array_column($channels,'id'),true)]['name'];
fv_form_token();
fv_page_start($source['name'],'Instellingen · Koppelingen · '.$channelName,$error,$notice);
echo '<p class="field-note"><a href="./?settings=connections&amp;scope='.rawurlencode($channel).'">← Terug naar Koppelingen</a></p>';
$guide=$service==='facebook'
    ? 'Gebruik een Facebook-paginatoegangstoken met <code>read_insights</code> en <code>pages_read_engagement</code> voor een gebruiker die de pagina mag analyseren.'
    : 'Gebruik een toegangstoken voor een professioneel account via Instagram Login met <code>instagram_business_basic</code> en <code>instagram_business_manage_insights</code>. Vul het account-ID in dat bij deze Instagram API-configuratie hoort.';
echo '<form method="post" class="form-grid">'.fv_csrf_input().'<input type="hidden" name="action" value="save">'
    .'<label>'.fv_html($source['id_label']).'<input name="account" required maxlength="21" inputmode="numeric" value="'.fv_html($record['account']??'').'"></label>'
    .'<label>Meta-toegangstoken<input name="token" type="password" maxlength="8192" autocomplete="off"'.(isset($record['token'])?'':' required').'></label>'
    .'<p class="field-note">'.$guide.' '
    .(isset($record['token'])?'Laat het tokenveld leeg als je het opgeslagen token voor hetzelfde account wilt blijven gebruiken.':'Plak het token rechtstreeks in dit veld.').'</p><button class="primary">Opslaan</button></form>';
if ($record) {
    echo '<hr><details><summary>Insights ontkoppelen</summary><form method="post" class="form-grid">'.fv_csrf_input()
        .'<input type="hidden" name="action" value="disconnect"><label class="check"><input type="checkbox" name="confirm" value="yes" required> Verwijder het opgeslagen toegangstoken en rapport voor dit kanaal uit Holomed.</label><button class="secondary">Ontkoppelen</button></form></details>';
}
fv_page_end();
