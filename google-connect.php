<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';require_once __DIR__.'/portal-view.php';require_once __DIR__.'/portal-google-ads.php';require_once __DIR__.'/portal-merchant.php';
fv_headers();
if(!fv_https()){http_response_code(403);exit('HTTPS vereist.');}
try{
    $u=fv_user();if(!$u)fv_redirect('login.php');if((int)$u['must_change'])fv_redirect('account.php');
    if($u['role']!=='admin'){http_response_code(403);exit('Alleen beheerders kunnen Google koppelen.');}
    $dir=fv_private_dir();
}catch(Throwable $e){http_response_code(503);exit('Inlogservice of privéopslag tijdelijk niet beschikbaar.');}
$method=$_SERVER['REQUEST_METHOD']??'';
if(!in_array($method,['GET','POST'],true)){http_response_code(405);exit;}
$error='';$notice='';$googleUrl='';
if($method==='POST'){
    try{
        fv_form_check();$action=fv_form_value('action');
        if($action==='config'){
            fv_google_configure($dir,$u,fv_form_value('client_id'),fv_form_value('client_secret'));
            $notice='OAuth-client veilig opgeslagen. Klik op Verbinden met Google.';
        }elseif($action==='ads-channel'){
            if(!is_string($_POST['customer']??null)||!is_string($_POST['manager']??null))throw new InvalidArgumentException('Ongeldige Google Ads-toewijzing.');
            fv_ads_configure_channel($dir,$u,fv_form_value('channel'),fv_form_value('customer'),fv_form_value('manager'));
            $notice='Google Ads-toewijzing opgeslagen.';
        }elseif($action==='merchant-channel'){
            if(!is_string($_POST['merchant_account']??null))throw new InvalidArgumentException('Ongeldige Merchant Center-toewijzing.');
            fv_merchant_configure($dir,$u,fv_form_value('channel'),fv_form_value('merchant_account'));
            $notice='Merchant Center-toewijzing opgeslagen.';
        }elseif($action==='merchant-register'){
            fv_merchant_register($dir,$u,fv_form_value('channel'));
            $notice='Google bevestigt de koppeling van het Cloud-project. Test nu de verbinding bij het verkoopkanaal.';
        }elseif(in_array($action,['connect','ads-consent','merchant-consent'],true)){
            $session=fv_token();if(!$session)throw new RuntimeException('Sessie verlopen.');
            $r=fv_google_begin($dir,$u,hash('sha256',$session),$action==='ads-consent',$action==='merchant-consent');
            setcookie('__Host-fv_google_flow',$r['browser'],['expires'=>time()+600,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
            $googleUrl=$r['url'];$notice='Klik op Doorgaan naar Google om toestemming te geven.';
        }elseif($action==='disconnect'){
            if(fv_form_value('confirm')!=='yes')throw new InvalidArgumentException('Bevestig het ontkoppelen.');
            $ok=fv_google_disconnect($dir,$u);
            $notice=$ok?'Google ontkoppeld; lokale tokens en toewijzingen gewist.':'Lokale tokens en toewijzingen gewist. Google bevestigde het intrekken niet; trek de toegang ook in bij je Google-account.';
        }elseif($action==='discover'){
            @set_time_limit(90);fv_google_discover($dir,$u,fv_form_value('service'));$notice='Beschikbare Google-properties opgehaald.';
        }elseif($action==='map'){
            fv_google_map($dir,$u,fv_form_value('channel'),fv_form_value('service'),fv_form_value('property'));$notice='Toewijzing opgeslagen.';
        }elseif($action==='ga4-test'){
            fv_google_ga4_test($dir,$u,fv_form_value('channel'));$notice='Analytics Data API heeft geantwoord. Zie het testrapport bij het verkoopkanaal.';
        }else throw new InvalidArgumentException('Onbekende actie.');
    }catch(FVGoogleHttpException|InvalidArgumentException $e){$error=$e->getMessage();}
    catch(RuntimeException $e){$error=$e instanceof PDOException?'Google-actie niet uitgevoerd.':$e->getMessage();}
    catch(Throwable $e){$error='Google-actie niet uitgevoerd. Controleer configuratie en probeer opnieuw.';}
}
try{$s=fv_google_read($dir);$channels=fv_channels_load($dir);$status=fv_google_status($s);}catch(Throwable $e){http_response_code(503);exit('Google-configuratie niet beschikbaar.');}
$e='fv_html';$form=static fn(string $action):string=>'<form method="post" class="form-grid">'.fv_csrf_input().'<input type="hidden" name="action" value="'.fv_html($action).'">';
$connected=$status['state']==='authorized';
$selectedChannel=$_GET['channel']??'';
$returnScope=in_array($selectedChannel,array_column($channels,'id'),true)?'&amp;scope='.rawurlencode($selectedChannel):'';
fv_form_token();fv_page_start('Google-integratie','Instellingen · Koppelingen · Organisatiebreed',$error,$notice);
echo '<p class="field-note"><a href="./?settings=connections'.$returnScope.'">← Terug naar Koppelingen</a> · <a href="#google-ads">Google Ads configureren</a> · <a href="#google-merchant">Merchant Center configureren</a></p><div class="team-user"><strong>Google OAuth 2.0</strong><small>'.($connected?'Toestemming opgeslagen · '.fv_html((string)$status['connected_at']):($status['state']==='reauth_required'?'Opnieuw verbinden vereist':($status['configured']?'Client ingesteld; nog niet verbonden':'Niet ingesteld'))).'</small><small>Search Console, Analytics 4 en Tag Manager · alleen lezen</small><small>De status toont opgeslagen toestemming; API-toegang wordt bij ophalen getest.</small></div>';
if(!$s['tokens']){
    echo '<details'.(!$s['config']?' open':'').'><summary>OAuth-client '.($s['config']?'wijzigen':'instellen').'</summary>'.$form('config').'<label>Client ID<input name="client_id" required maxlength="255" autocomplete="off" placeholder="…apps.googleusercontent.com" value="'.$e((string)($s['config']['id']??'')).'"></label>'.fv_password_input('client_secret','Client Secret','new-password',512).'<p class="field-note">Gebruik de OAuth-client Holomed Management uit Google Cloud. Het geheim wordt uitsluitend op de server buiten de publieke map opgeslagen; nooit teruggetoond.</p><p class="field-note">Redirect URI: <code>'.$e(FV_GOOGLE_REDIRECT).'</code></p><button class="primary">Client opslaan</button></form></details>';
}
if($googleUrl!=='')echo '<p><a class="primary" style="display:block;text-align:center;text-decoration:none" rel="noreferrer" href="'.$e($googleUrl).'">Doorgaan naar Google →</a></p>';
elseif($s['config']&&!$connected)echo $form('connect').'<button class="primary">Verbinden met Google</button><p class="field-note">Kies jullie bestaande Workspace-account met toegang tot de FinalVit-properties. Geef toegang tot de gevraagde diensten.</p></form>';
if($connected){
    echo '<hr><h3>1. Beschikbare Google-properties ophalen</h3>';
    foreach(FV_GOOGLE_SERVICES as $key=>$name){
        $i=$s['inventory'][$key]??null;
        echo '<div class="team-user" id="google-service-'.$e($key).'"><strong>'.$e($name).'</strong><small>'.($i?$e((string)count($i['items'])).' beschikbaar · '.$e($i['checked_at']).(!empty($i['partial'])?' · eerste deel van lijst':''):'Nog niet opgehaald').'</small>'.$form('discover').'<input type="hidden" name="service" value="'.$e($key).'"><button class="secondary">Ophalen / testen</button></form></div>';
    }
    echo '<hr><h3>2. Toewijzing per verkoopkanaal</h3><p class="field-note">Selecteer de juiste property zelf. Eenzelfde property wordt niet automatisch aan meerdere kanalen toegewezen. Alleen de bestaande FinalVit Search Console-rapportage gebruikt deze toewijzing nu al.</p>';
    foreach($channels as $ch){
        $id=$ch['id'];echo '<details class="team-user" id="google-channel-'.$e($id).'"'.($id==='finalvit'||($_GET['channel']??'')===$id?' open':'').'><summary><strong>'.$e($ch['name']).'</strong> · '.$e($ch['domain']?:'Groothandel').'</summary>';
        foreach(FV_GOOGLE_SERVICES as $key=>$name){
            $assigned=$s['mapping'][$id][$key]??'';$items=$s['inventory'][$key]['items']??[];
            echo $form('map').'<input type="hidden" name="channel" value="'.$e($id).'"><input type="hidden" name="service" value="'.$e($key).'"><label>'.$e($name).'<select name="property"><option value="">Niet toegewezen</option>';
            $found=false;foreach($items as $row){$sel=$assigned===$row['id'];$found=$found||$sel;echo '<option value="'.$e($row['id']).'"'.($sel?' selected':'').'>'.$e($row['name']).' · '.$e($row['id']).'</option>';}
            if($assigned!==''&&!$found)echo '<option value="'.$e($assigned).'" selected disabled>'.$e($assigned).' · niet in laatst opgehaalde lijst</option>';
            echo '</select></label><button class="secondary">Toewijzing opslaan</button></form>';
        }
        if(!empty($s['mapping'][$id]['ga4'])){
            echo $form('ga4-test').'<input type="hidden" name="channel" value="'.$e($id).'"><button class="secondary">Test Analytics-rapport (28 dagen)</button></form>';
            $test=$s['tests'][$id]['ga4']??null;
            if($test&&$test['property']===$s['mapping'][$id]['ga4']){
                echo '<p class="field-note">Analytics Data API · '.$e($test['checked_at']).' · afgelopen 28 dagen t/m gisteren'.($test['thresholded']?' · Google meldt drempelwaarden':'').'</p>';
                foreach(['activeUsers'=>'Actieve gebruikers','sessions'=>'Sessies','keyEvents'=>'Belangrijke gebeurtenissen'] as $k=>$label){$v=$test['metrics'][$k]??null;echo '<small>'.$e($label).': '.($v===null?'—':$e(number_format($v,$k==='keyEvents'?2:0,',','.'))).'</small>';}
            }
        }
        if($id==='finalvit'&&!empty($s['mapping'][$id]['gsc']))echo '<p class="field-note">Search Console: <a href="./?report=gsc">Open Europese Google-posities</a> en klik op Actualiseer Google-data.</p>';
        echo '</details>';
    }
}
echo '<hr><h3 id="google-ads">Google Ads</h3><p class="field-note">Holomed gebruikt dezelfde Google OAuth-client. Voeg Ads-toestemming toe met hetzelfde Google-account. Holomed leest via de API advertentiegegevens uit.</p>';
if($s['config']&&!fv_google_has_ads($s['tokens'])&&$googleUrl===''){
    echo $form('ads-consent').'<button class="primary">Toestemming voor Google Ads toevoegen</button></form>';
}
echo '<p class="field-note">Voor productiegegevens gebruikt Holomed de Google Ads API-toegang van het Google Cloud-project van de centrale OAuth-client. Controleer in dat project of Explorer-toegang of hoger is goedgekeurd.</p>';
foreach($channels as $ch){
    $id=$ch['id'];$ads=$s['ads']['channels'][$id]??[];
    echo '<details class="team-user" id="ads-channel-'.$e($id).'"'.(($_GET['channel']??'')===$id?' open':'').'><summary>Google Ads · '.$e($ch['name']).'</summary>'.$form('ads-channel')
        .'<input type="hidden" name="channel" value="'.$e($id).'"><label>Klant-ID<input name="customer" inputmode="numeric" maxlength="12" placeholder="123-456-7890" value="'.$e($ads['customer']??'').'"></label>'
        .'<label>Manager-ID (optioneel)<input name="manager" inputmode="numeric" maxlength="12" placeholder="123-456-7890" value="'.$e($ads['manager']??'').'"></label>'
        .'<p class="field-note">Gebruik het actieve advertentieaccount als klant-ID. Vul het bovenliggende MCC-account in als toegang via een manager loopt. Laat beide velden leeg om de toewijzing te verwijderen.</p><button class="secondary">Google Ads-toewijzing opslaan</button></form></details>';
}
echo '<hr><h3 id="google-merchant">Google Merchant Center</h3><p class="field-note">Activeer de <a href="https://console.cloud.google.com/apis/library/merchantapi.googleapis.com" rel="noopener noreferrer" target="_blank">Merchant API</a> in het Google Cloud-project van de centrale OAuth-client. Voeg daarna Merchant Center-toestemming toe met hetzelfde Google-account.</p>';
if($s['config']&&!fv_google_has_merchant($s['tokens'])&&$googleUrl===''){
    echo $form('merchant-consent').'<button class="primary">Toestemming voor Merchant Center toevoegen</button></form>';
}
foreach($channels as $ch){
    $id=$ch['id'];$merchant=$s['merchant'][$id]??[];
    echo '<details class="team-user" id="merchant-channel-'.$e($id).'"'.($selectedChannel===$id?' open':'').'><summary>Merchant Center · '.$e($ch['name']).'</summary>'.$form('merchant-channel')
        .'<input type="hidden" name="channel" value="'.$e($id).'"><label>Merchant Center-ID<input name="merchant_account" inputmode="numeric" maxlength="19" value="'.$e($merchant['account']??'').'"></label>'
        .'<p class="field-note">Gebruik het Merchant Center-ID van het zelfstandige account of subaccount van dit verkoopkanaal. Laat het veld leeg om de toewijzing te verwijderen.</p><button class="secondary">Merchant Center-toewijzing opslaan</button></form>';
    if(fv_merchant_status($s,$id)['can_test']){
        echo $form('merchant-register').'<input type="hidden" name="channel" value="'.$e($id).'"><p class="field-note">Als Google om projectregistratie vraagt, koppel je hier eenmalig dit Cloud-project aan het opgeslagen Merchant Center-account. Hiervoor moet het Google-account beheerder zijn in Merchant Center.</p><button class="secondary">Cloud-project registreren</button></form>';
    }
    echo '</details>';
}
if($s['tokens'])echo '<hr><details><summary>Google ontkoppelen</summary>'.$form('disconnect').'<label class="check"><input type="checkbox" name="confirm" value="yes" required> Verwijder de centrale toestemming en de Search Console-, Analytics- en Tag Manager-toewijzingen.</label><button class="secondary">Ontkoppelen</button></form></details>';
echo '<p><a href="./?settings=connections">Terug naar dashboard</a></p>';fv_page_end();
