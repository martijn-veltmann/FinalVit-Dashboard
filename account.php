<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';require_once __DIR__.'/portal-view.php';
if(!fv_https()){http_response_code(403);fv_headers();echo 'HTTPS vereist';exit;}
try{$u=fv_user();if(!$u)fv_redirect('login.php');$db=fv_db();}catch(Throwable $e){http_response_code(503);fv_headers();echo 'Inlogservice tijdelijk niet beschikbaar.';exit;}
$error='';$notice='';$must=(int)$u['must_change']===1;$admin=$u['role']==='admin';
if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
    try{
        fv_form_check();$action=fv_form_value('action');
        if($action==='logout'){fv_logout();fv_redirect('login.php');}
        if($action==='password'){
            $current=fv_form_value('current');$new=fv_form_value('new');if($new!==fv_form_value('confirm'))throw new InvalidArgumentException('De nieuwe wachtwoorden komen niet overeen.');
            if(!fv_rate($db,$u['email']))throw new InvalidArgumentException('Probeer het over 15 minuten opnieuw.');
            if(strlen($current)>72||str_contains($current,"\0"))throw new InvalidArgumentException('Huidig wachtwoord onjuist.');
            $hash=fv_password($new);
            $db->beginTransaction();try{
                $q=$db->prepare('SELECT password_hash FROM fv_users WHERE id=? AND active=1 FOR UPDATE');$q->execute([$u['id']]);
                if(!password_verify($current,(string)$q->fetchColumn()))throw new InvalidArgumentException('Huidig wachtwoord onjuist.');
                $db->prepare('UPDATE fv_users SET password_hash=?,must_change=0 WHERE id=?')->execute([$hash,$u['id']]);$db->prepare('DELETE FROM fv_sessions WHERE user_id=?')->execute([$u['id']]);$db->commit();
            }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
            setcookie('__Host-fv_session','',fv_cookie_options(time()-3600));fv_redirect('login.php');
        }
        if(!$admin||$must)throw new RuntimeException('Geen beheerdersrechten.');
        if($action==='archive'){
            require_once __DIR__.'/portal-archive.php';@set_time_limit(35);$r=fv_archive_store($db,fv_archive_payloads());
            $notice=$r['new'].' nieuwe archiefkopieën opgeslagen; '.$r['existing'].' ongewijzigd. Bestaande bestanden zijn behouden.';
        }elseif($action==='add'){
            $email=fv_email(fv_form_value('email'));$name=trim(fv_form_value('name'));if($name===''||strlen($name)>120)throw new InvalidArgumentException('Vul de naam in.');
            $hash=fv_password(fv_form_value('temporary'));
            $db->prepare("INSERT INTO fv_users(email,name,password_hash,role,must_change) VALUES(?,?,?,'member',1)")->execute([$email,$name,$hash]);$notice='Medewerker toegevoegd. Deel het tijdelijke wachtwoord veilig met de medewerker.';
        }elseif(in_array($action,['reset','disable','enable'],true)){
            $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT);if(!$id||$id===(int)$u['id'])throw new InvalidArgumentException('Ongeldig account.');
            $db->beginTransaction();try{
                $q=$db->prepare("SELECT id FROM fv_users WHERE id=? AND role='member' FOR UPDATE");$q->execute([$id]);if(!$q->fetch())throw new InvalidArgumentException('Medewerker niet gevonden.');
                if($action==='reset'){$db->prepare('UPDATE fv_users SET password_hash=?,must_change=1 WHERE id=?')->execute([fv_password(fv_form_value('temporary')),$id]);}
                else{$db->prepare('UPDATE fv_users SET active=? WHERE id=?')->execute([$action==='enable'?1:0,$id]);}
                $db->prepare('DELETE FROM fv_sessions WHERE user_id=?')->execute([$id]);$db->commit();$notice='Account bijgewerkt. Oude sessies zijn ingetrokken.';
            }catch(Throwable $e){$db->rollBack();throw $e;}
        }else throw new InvalidArgumentException('Onbekende actie.');
    }catch(InvalidArgumentException $e){$error=$e->getMessage();}catch(PDOException $e){$error='Account kon niet worden opgeslagen. Controleer of het e-mailadres al bestaat.';}catch(Throwable $e){$error='Actie niet uitgevoerd.';}
}
if(isset($_GET['continue'])&&!$must&&$error==='')fv_redirect('./');
fv_form_token();fv_page_start($must?'Kies een nieuw wachtwoord':'Mijn account',$must?'Wijzig het tijdelijke wachtwoord om het Control Center te openen.':'Ingelogd als '.$u['name'].' · '.$u['email'],$error,$notice);
echo '<form method="post" class="form-grid">'.fv_csrf_input().'<input type="hidden" name="action" value="password">'.fv_password_input('current','Huidig wachtwoord','current-password').fv_password_input('new','Nieuw wachtwoord').fv_password_input('confirm','Herhaal nieuw wachtwoord').'<button class="primary">Wachtwoord wijzigen</button></form>';
if($admin&&!$must){
    echo '<hr><h3>Database &amp; gegevensarchief</h3><p class="field-note">Bewaar een extra versie van de centrale snapshot, scanwachtrij, wensenlijst en beschikbare Google-rapporten in de managementdatabase. Dit wijzigt of verwijdert de bestaande bronnen niet.</p>';
    $summary=$db->query('SELECT source,COUNT(*) AS copies,MAX(recorded_at) AS latest FROM fv_data_archive GROUP BY source ORDER BY source')->fetchAll();
    foreach($summary as $row)echo '<p class="field-note">'.fv_html($row['source']).' · '.(int)$row['copies'].' versies · '.fv_html($row['latest']).'</p>';
    echo '<form method="post" class="form-grid">'.fv_csrf_input().'<input type="hidden" name="action" value="archive"><button class="secondary">Gegevens archiveren</button></form>';
    echo '<hr><h3>Medewerkers</h3><div class="team-list">';
    foreach($db->query('SELECT id,email,name,role,active FROM fv_users ORDER BY name,id') as $m){
        echo '<div class="team-user"><strong>'.fv_html($m['name']).'</strong><small>'.fv_html($m['email']).' · '.($m['role']==='admin'?'Beheerder':'Medewerker').' · '.((int)$m['active']?'Actief':'Geblokkeerd').'</small>';
        if($m['role']==='member'){
            $id=(int)$m['id'];echo '<form method="post">'.fv_csrf_input().'<input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="action" value="'.((int)$m['active']?'disable':'enable').'"><button>'.((int)$m['active']?'Blokkeren':'Activeren').'</button></form><details><summary>Nieuw tijdelijk wachtwoord</summary><form method="post" class="mini-form">'.fv_csrf_input().'<input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="action" value="reset"><label>Tijdelijk wachtwoord<input type="password" name="temporary" required minlength="12" maxlength="72" autocomplete="new-password"></label><button>Wachtwoord resetten</button></form></details>';
        }echo '</div>';
    }
    echo '</div><form method="post" class="form-grid">'.fv_csrf_input().'<input type="hidden" name="action" value="add"><label>Naam medewerker<input name="name" required maxlength="120"></label><label>E-mailadres<input name="email" type="email" required maxlength="254"></label>'.fv_password_input('temporary','Tijdelijk wachtwoord').'<button class="primary">Medewerker toevoegen</button></form>';
}
echo '<div class="login-footer">'.(!$must?'<a href="./">Terug naar dashboard</a> · ':'').'<form method="post" style="display:inline">'.fv_csrf_input().'<input type="hidden" name="action" value="logout"><button class="secondary">Uitloggen</button></form></div>';fv_page_end();
