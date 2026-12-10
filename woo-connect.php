<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-view.php';
require_once __DIR__.'/portal-orders.php';
require_once __DIR__.'/portal-order-insights.php';
// Same-origin form submission must retain its Origin header for fv_form_check().
// External navigation is still protected by rel="noopener noreferrer".
fv_headers();
if(!fv_https()){http_response_code(403);exit('HTTPS vereist.');}
try{
    $u=fv_user();if(!$u)fv_redirect('login.php');if((int)$u['must_change'])fv_redirect('account.php');
    if($u['role']!=='admin'){http_response_code(403);exit('Alleen beheerders kunnen WooCommerce koppelen.');}
    $dir=fv_private_dir();
}catch(Throwable $e){http_response_code(503);exit('Inlogservice of privéopslag tijdelijk niet beschikbaar.');}
$method=$_SERVER['REQUEST_METHOD']??'';
if(!in_array($method,['GET','POST'],true)){http_response_code(405);exit;}
$error='';$notice='';
if($method==='POST'){
    try{
        try{fv_form_check();}catch(RuntimeException $e){throw new FVOrderException('Beveiligingscontrole van het formulier mislukt. Open deze pagina opnieuw en log zo nodig opnieuw in.');}
        $action=fv_form_value('action');
        if($action==='connect'){
            if(fv_form_value('read_only')!=='yes')throw new InvalidArgumentException('Bevestig dat de API-sleutel uitsluitend leesrechten heeft.');
            fv_woo_configure($dir,$u,fv_form_value('consumer_key'),fv_form_value('consumer_secret'));
            $notice='Verbinding getest en veilig opgeslagen. De bestellingen zijn nu bereikbaar via Holomed.';
        }elseif($action==='disconnect'){
            if(fv_form_value('confirm')!=='yes')throw new InvalidArgumentException('Bevestig het ontkoppelen.');
            fv_woo_disconnect($dir,$u);
            $notice='Lokale koppeling verwijderd. Trek de sleutel indien gewenst ook in bij WooCommerce.';
        }else throw new InvalidArgumentException('Onbekende actie.');
    }catch(InvalidArgumentException|FVOrderException $e){$error=$e->getMessage();}
    catch(Throwable $e){$error='Koppeling niet gewijzigd. Controleer het formulier en probeer opnieuw.';}
}
try{$status=fv_woo_status(fv_woo_read($dir));}catch(Throwable $e){http_response_code(503);exit('WooCommerce-configuratie tijdelijk niet beschikbaar.');}
fv_form_token();fv_page_start('WooCommerce-integratie','Instellingen · Koppelingen · FinalVit',$error,$notice);
echo '<p class="field-note"><a href="./?settings=connections">← Terug naar Koppelingen</a></p><div class="team-user"><strong>FinalVit · finalvit.com</strong><small>'.($status['configured']?'Leessleutel opgeslagen · getest op '.fv_html((string)$status['tested_at']):'Nog niet gekoppeld').'</small><small>Alleen lezen. Holomed wijzigt geen bestellingen.</small></div>';
if($status['configured'])echo '<p><a class="primary" href="./?report=orders" style="display:block;text-align:center;text-decoration:none">Open Bestellingen →</a></p>';
echo '<details'.(!$status['configured']?' open':'').'><summary>'.($status['configured']?'Leessleutel vervangen':'WooCommerce verbinden').'</summary><p class="field-note">Maak in <a href="https://finalvit.com/wp-admin/admin.php?page=wc-settings&amp;tab=advanced&amp;section=keys" target="_blank" rel="noopener noreferrer">WooCommerce → Instellingen → Geavanceerd → REST API</a> een sleutel met omschrijving Holomed – Bestellingen. Kies een bevoegde WordPress-gebruiker en uitsluitend de rechten Lezen (Read).</p><form method="post" class="form-grid">'.fv_csrf_input().'<input type="hidden" name="action" value="connect"><label>Consumer Key<input name="consumer_key" required maxlength="43" autocomplete="off" placeholder="ck_…"></label>'.fv_password_input('consumer_secret','Consumer Secret','new-password',43).'<label class="check"><input type="checkbox" name="read_only" value="yes" required> Ik heb de sleutel aangemaakt met uitsluitend leesrechten.</label><button class="primary">Verbinden en testen</button><p class="field-note">De sleutel wordt alleen op de server buiten de publieke map opgeslagen. Deel de sleutels niet in chat of e-mail. Een mislukte test overschrijft een bestaande sleutel niet.</p></form></details>';
if($status['configured'])echo '<hr><details><summary>Ontkoppelen</summary><form method="post" class="form-grid">'.fv_csrf_input().'<input type="hidden" name="action" value="disconnect"><label class="check"><input type="checkbox" name="confirm" value="yes" required> Verwijder alleen de lokale sleutel.</label><button class="secondary">Ontkoppelen</button></form></details>';
echo '<p class="field-note">De eerste versie leest alle beschikbare orders op aanvraag, ook historische orders. Een beperkte privé-cache bewaart recente orderoverzichten maximaal 24 uur voor hergebruik. De klanttype-index wordt opgebouwd uit de beschikbare bestelgeschiedenis. Er wordt nog geen volledige orderdatabase gekopieerd. In een volgende fase kan dezelfde orderstructuur op een eigen database worden aangesloten.</p>';fv_page_end();
