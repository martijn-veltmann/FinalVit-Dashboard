<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-view.php';
if(!fv_https()){http_response_code(403);fv_headers();echo 'HTTPS vereist.';exit;}
$error='';$email='';$notice=isset($_GET['installed'])?'Installatie voltooid. Log in met je nieuwe persoonlijke account.':'';
try{
    if(!fv_installed()){
        if(fv_legacy())fv_redirect('setup.php');
        http_response_code(503);fv_headers();echo 'Het portaal is nog niet geïnstalleerd. Neem contact op met de beheerder.';exit;
    }
    $user=fv_account_user();
    if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
        fv_form_check();$email=fv_form_value('email');
        if(fv_login($email,fv_form_value('password'),isset($_POST['remember'])))fv_redirect('account.php?continue=1');
        $error='Inloggen niet gelukt. Controleer je gegevens of probeer het na 15 minuten opnieuw.';
    }elseif($user)fv_redirect((int)$user['must_change']?'account.php':fv_account_home($user));
}catch(Throwable $e){$error='Inlogservice tijdelijk niet beschikbaar. Neem contact op met de beheerder.';}
fv_form_token();fv_page_start('Inloggen bij Holomed','Log in met je persoonlijke account om verder te gaan naar je werkomgeving.',$error,$notice,false,true);
echo '<form method="post" class="form-grid">'.fv_csrf_input().'<label>E-mailadres<input type="email" name="email" autocomplete="username" placeholder="naam@bedrijf.nl" required maxlength="254" value="'.fv_html($email).'"></label>'.fv_password_input('password','Wachtwoord','current-password').'<div class="form-row"><label class="check"><input type="checkbox" name="remember" value="1">Ingelogd blijven</label><a href="login.php?help=1">Wachtwoord vergeten?</a></div><button class="primary">Inloggen &rarr;</button></form>';
if(isset($_GET['help']))echo '<p class="field-note">Vraag de beheerder om een tijdelijk nieuw wachtwoord. Na het inloggen stel je zelf een nieuw wachtwoord in.</p>';
echo '<p class="login-footer">Nog geen toegang? Neem contact op met de beheerder.</p>';
fv_page_end();
