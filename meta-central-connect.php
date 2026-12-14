<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-view.php';
require_once __DIR__.'/portal-meta-central.php';

fv_headers();
if (!fv_https()) {http_response_code(403);exit('HTTPS vereist.');}
$method=$_SERVER['REQUEST_METHOD']??'';
if (!in_array($method,['GET','POST'],true)) {header('Allow: GET, POST');http_response_code(405);exit;}
try {
    $actor=fv_user();
    if (!$actor) fv_redirect('login.php');
    if ((int)$actor['must_change']) fv_redirect('account.php');
    if ($actor['role']!=='admin') {http_response_code(403);exit('Alleen beheerders kunnen Meta Central configureren.');}
    $dir=fv_private_dir();
    $channels=fv_channels_load($dir);
    $channel=$_GET['channel']??'finalvit';
    if (!is_string($channel)||!in_array($channel,array_column($channels,'id'),true)) {http_response_code(400);exit('Onbekend verkoopkanaal.');}
} catch (Throwable $e) {http_response_code(503);exit('Inlogservice of privéopslag tijdelijk niet beschikbaar.');}

$error=$notice='';
if ($method==='POST') {
    try {
        // Keep the existing CSRF/origin protection. A browser submitting this
        // form must send its actual same-origin address, not Origin: null.
        try { fv_form_check(); }
        catch (RuntimeException $e) {
            throw new InvalidArgumentException('De formulierbeveiliging heeft het verzoek geweigerd. Open Meta Central opnieuw en probeer het nog eens.');
        }
        $action=fv_form_value('action');
        $type=fv_form_value('type');
        $id=fv_form_value('asset');
        @set_time_limit(90);
        if ($action==='save') {
            fv_central_configure($dir,$actor,$channel,fv_form_value('business'),fv_form_value('token'));
            $notice='Centrale Meta-instellingen opgeslagen. Haal nu de bedrijfsmiddelen op.';
        } elseif ($action==='discover') {
            $result=fv_central_discover($dir,$actor,$channel,$type);
            $notice=fv_central_type($type).': '.count($result['items']).' gevonden. Selecteer de juiste bedrijfsmiddelen.';
            if ($result['partial']) $notice.=' De lijst is gedeeltelijk.';
        } elseif ($action==='assign') {
            fv_central_assign($dir,$actor,$channel,$type,$id,fv_form_value('language'));
            $notice='Bedrijfsmiddel toegewezen. Test de verbinding.';
        } elseif ($action==='activate_ads' && fv_form_value('confirm')==='yes') {
            fv_central_activate_ads($dir,$actor,$channel,$id);
            $notice='Het centrale advertentieaccount is nu actief in Holomed. De oude koppeling blijft bewaard.';
        } elseif ($action==='legacy_ads' && fv_form_value('confirm')==='yes') {
            fv_central_activate_ads($dir,$actor,$channel,null);
            $notice='De oude Meta Ads-koppeling is weer actief.';
        } elseif ($action==='remove' && fv_form_value('confirm')==='yes') {
            fv_central_unassign($dir,$actor,$channel,$type,$id);
            $notice='Toewijzing verwijderd uit Holomed; het bedrijfsmiddel in Meta is ongewijzigd.';
        } elseif (in_array($action,['test','sync'],true)) {
            $ok=fv_central_check($dir,$actor,$channel,$type,$id,$action==='sync');
            if ($ok) $notice=$action==='sync'?'Rapport bijgewerkt.':'API-controle geslaagd.';
            else $error='API-controle niet geslaagd. Zie de status bij dit bedrijfsmiddel.';
        } else throw new InvalidArgumentException('Onbekende of onbevestigde actie.');
    } catch (FVMetaApiException $e) {$error=$e->getMessage().' Controleer het token en de rechten op het bedrijfsmiddel.';}
    catch (InvalidArgumentException $e) {$error=$e->getMessage();}
    catch (Throwable $e) {
        // Never log a token, the request body or an exception trace.
        $reference=bin2hex(random_bytes(5));
        $safeAction=isset($action)&&in_array($action,['save','discover','assign','activate_ads','legacy_ads','remove','test','sync'],true)?$action:'unknown';
        error_log('Holomed Meta Central '.$reference.' action='.$safeAction.' exception='.get_class($e));
        $error='De actie kon niet worden afgerond. Foutreferentie: '.$reference.'.';
    }
}
try {$record=fv_central_get($dir,$channel);} catch (Throwable $e) {http_response_code(503);exit('Meta-opslag is niet beschikbaar.');}

$channelName=$channels[array_search($channel,array_column($channels,'id'),true)]['name'];
fv_form_token();
// The standard same-origin referrer policy prevents external referrer leakage
// without hiding Origin on our own POST form (required by fv_form_check).
fv_page_start('Meta Central','Instellingen · Koppelingen · '.$channelName,$error,$notice);
echo '<p class="field-note"><a href="./?settings=connections&amp;scope='.rawurlencode($channel).'">← Terug naar Koppelingen</a></p>';
echo '<p class="field-note">Eén systeemgebruikerstoken per verkoopkanaal. De bestaande Meta Ads-koppeling blijft bewaard; pas na succesvolle synchronisatie kun je bewust overstappen. Er worden geen wijzigingen in Meta uitgevoerd.</p>';
echo '<form method="post" class="form-grid">'.fv_csrf_input().'<input type="hidden" name="action" value="save">'
    .'<label>Meta-bedrijfsportfolio-ID<input name="business" required maxlength="21" inputmode="numeric" value="'.fv_html($record['business']??'').'"></label>'
    .'<label>Centraal Meta-toegangstoken<input name="token" type="password" maxlength="8192" autocomplete="off"'.(isset($record['token'])?'':' required').'></label>'
    .'<p class="field-note">Het bedrijfsportfolio-ID staat in Meta Bedrijfsinstellingen → Bedrijfsinformatie. Dit is niet het systeemgebruiker-ID of configuratie-ID. Plak het token alleen hier. Laat het veld leeg om het opgeslagen token te behouden. Bij een ander portfolio worden de centrale toewijzingen gewist.</p>'
    .'<button class="primary">Opslaan</button></form>';
$startForm=static fn(string $action,string $type,string $id=''):string=>'<form method="post" class="form-grid">'.fv_csrf_input()
    .'<input type="hidden" name="action" value="'.fv_html($action).'"><input type="hidden" name="type" value="'.fv_html($type).'">'
    .($id!==''?'<input type="hidden" name="asset" value="'.fv_html($id).'">':'');
$langNames=['nl'=>'Nederlands','en'=>'English','de'=>'Deutsch','other'=>'Overige','all'=>'Alle talen'];
$langField=static function(string $type,string $selected='all')use($langNames):string {
    if (!in_array($type,['facebook','instagram'],true)) return '<input type="hidden" name="language" value="all">';
    $html='<label>Taal<select name="language" required>';
    foreach ($langNames as $id=>$name) $html.='<option value="'.$id.'"'.($selected===$id?' selected':'').'>'.fv_html($name).'</option>';
    return $html.'</select></label>';
};
$states=['success'=>'🟢 API-controle geslaagd','required'=>'🟠 Actie vereist','error'=>'🔴 Verbindingsfout','disconnected'=>'⚪ Niet gekoppeld'];
$labels=['views'=>'Weergaven','reach'=>'Bereik (per account)','interactions'=>'Interacties','followers'=>'Volgers','followers_change'=>'Volgersverandering',
    'start'=>'Van','end'=>'Tot','synced_at'=>'Gesynchroniseerd','cost'=>'Advertentiekosten','impressions'=>'Impressies','clicks'=>'Klikken',
    'purchases'=>'Aankopen','purchase_value'=>'Aankoopwaarde','roas'=>'ROAS','currency'=>'Valuta','product_count'=>'Producten','feed_count'=>'Feeds','last_fired_at'=>'Laatste ontvangen signaal'];
if (isset($record['token'])) foreach (FV_META_CENTRAL_TYPES as $type=>$name) {
    $inventory=$record['inventory'][$type]??[];
    $accounts=fv_central_public($record,$type);
    echo '<hr><section id="meta-'.fv_html($type).'"><h3>'.fv_html($name).'</h3>';
    if ($type==='ads') echo '<p class="field-note">Test en synchroniseer het centrale advertentieaccount. Pas na je bevestiging wordt dit de actieve bron; de oude koppeling blijft beschikbaar.</p>';
    if ($type==='pixel') echo '<p class="field-note">De API-controle bevestigt toegang tot de pixel, niet dat conversies correct worden gemeten. Er worden geen testevents verstuurd.</p>';
    echo $startForm('discover',$type).'<button class="secondary">Bedrijfsmiddelen ophalen</button></form>';
    if (isset($inventory['items'])) {
        echo '<p class="field-note">'.count($inventory['items']).' gevonden'.(!empty($inventory['partial'])?' (gedeeltelijke lijst)':'').'.</p>';
        foreach ($inventory['items'] as $candidate) {
            $id=$candidate['id'];
            $current=$record['assets'][$type][$id]??null;
            echo $startForm('assign',$type,$id).'<p><strong>'.fv_html($candidate['name']).'</strong><br><span class="field-note">ID '.fv_html($id).'</span></p>'
                .$langField($type,$current['language']??'all').'<button class="secondary">'.($current?'Taal / toewijzing opslaan':'Toewijzen').'</button></form>';
        }
    }
    echo '<details><summary>Handmatig een ID toevoegen of aanpassen</summary>'.$startForm('assign',$type)
        .'<label>Bedrijfsmiddel-ID<input name="asset" required maxlength="25"></label>'.$langField($type)
        .'<button class="secondary">Toewijzen</button></form></details>';
    if (!$accounts) echo '<p class="field-note">Nog geen bedrijfsmiddelen toegewezen.</p>';
    foreach ($accounts as $account) {
        $id=$account['id'];$state=$account['state'];$report=$account['report'];
        echo '<details open><summary><strong>'.fv_html($account['name']).'</strong> · '.fv_html($langNames[$account['language']]??$account['language']).'</summary>'
            .'<p>'.fv_html($states[$state]??$state).' · ID '.fv_html($id).'</p>';
        if ($account['message']) echo '<p class="field-note">'.fv_html($account['message']).'</p>';
        if ($account['last_success_at']) echo '<p class="field-note">Laatste succesvolle controle: '.fv_html($account['last_success_at']).'</p>';
        if ($report) {
            echo '<dl>';
            foreach ($labels as $key=>$label) if (array_key_exists($key,$report)) {
                echo '<dt>'.fv_html($label).'</dt><dd>'.fv_html($report[$key]===null?'Niet beschikbaar':(string)$report[$key]).'</dd>';
            }
            echo '</dl>';
        }
        if ($type==='ads' && ($record['active_ads']??null)===$id) {
            echo '<p><strong>Actieve bron voor Meta Ads</strong></p>'.$startForm('legacy_ads',$type,$id)
                .'<label class="check"><input type="checkbox" name="confirm" value="yes" required> Gebruik de oude koppeling weer.</label><button class="secondary">Terug naar oude koppeling</button></form>';
        } elseif ($type==='ads' && $state==='success' && $report) {
            echo $startForm('activate_ads',$type,$id)
                .'<label class="check"><input type="checkbox" name="confirm" value="yes" required> Gebruik dit advertentieaccount als actieve bron voor Meta Ads.</label><button class="secondary">Centrale koppeling activeren</button></form>';
        }
        echo $startForm('test',$type,$id).'<button class="secondary">Verbinding testen</button></form>'
            .$startForm('sync',$type,$id).'<button class="secondary">Synchroniseren</button></form>'
            .'<details><summary>Verwijderen uit Holomed</summary>'.$startForm('remove',$type,$id)
            .'<label class="check"><input type="checkbox" name="confirm" value="yes" required> Verwijder deze toewijzing en het opgeslagen rapport.</label>'
            .'<button class="secondary">Verwijderen</button></form></details></details>';
    }
    echo '</section>';
}
fv_page_end();
