<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-view.php';
if(!fv_https()||!fv_legacy()){http_response_code(403);fv_headers();echo 'Installatie alleen beschikbaar via de bestaande beveiligde Plesk-directory.';exit;}
try{if(fv_installed())fv_redirect('login.php');}catch(Throwable $e){http_response_code(503);fv_headers();echo 'Privémap niet beschikbaar. Laat de Plesk-beveiliging actief.';exit;}
$error='';$name='';$email='';$database='finalvit_management';$dbuser='finalvit_management';
if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
    try{
        fv_form_check();
        $name=fv_form_value('name');$email=fv_form_value('email');$database=trim(fv_form_value('database'));$dbuser=trim(fv_form_value('dbuser'));
        $password=fv_form_value('password');if($password!==fv_form_value('password_confirm'))throw new InvalidArgumentException('De persoonlijke wachtwoorden komen niet overeen.');
        fv_install(['database'=>$database,'user'=>$dbuser,'password'=>fv_form_value('dbpassword')],$name,$email,$password);
        fv_redirect('login.php?installed=1');
    }catch(InvalidArgumentException $e){$error=$e->getMessage();}
    catch(PDOException $e){$error='Databaseverbinding of installatie mislukt. Controleer databasegegevens, localhost en rechten. Geen gegevens gewist.';}
    catch(Throwable $e){$error='Installatie niet voltooid. Controleer de bestaande privémap en database. Laat directorybeveiliging aan.';}
}
fv_form_token();fv_page_start('Holomed Management installeren','Eenmalig de eigen database en het eerste beheerdersaccount instellen.',$error);
echo '<form method="post" class="form-grid">'.fv_csrf_input().'<div class="setup-columns"><label>Databasenaam<input name="database" required maxlength="64" value="'.fv_html($database).'"></label><label>Databasegebruiker<input name="dbuser" required maxlength="80" value="'.fv_html($dbuser).'"></label></div><p class="field-note">MariaDB · localhost:3306 · alleen lokale verbinding.</p>'.fv_password_input('dbpassword','Databasewachtwoord','off',512).'<hr><label>Naam beheerder<input name="name" autocomplete="name" required maxlength="120" value="'.fv_html($name).'"></label><label>E-mailadres beheerder<input name="email" type="email" autocomplete="username" required maxlength="254" value="'.fv_html($email).'"></label>'.fv_password_input('password','Persoonlijk wachtwoord').fv_password_input('password_confirm','Herhaal persoonlijk wachtwoord').'<p class="field-note">Gebruik een uniek wachtwoord van minimaal 12 tekens. Je databasewachtwoord blijft buiten GitHub en de webroot. Bestaande prijs- en roadmapgegevens blijven op hun huidige locatie.</p><button class="primary">Verbinding testen & installeren</button></form>';
fv_page_end();
