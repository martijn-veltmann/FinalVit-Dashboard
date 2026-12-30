<?php
declare(strict_types=1);
// Management portal only. Fail closed when installed, retain authenticated Plesk access before installation.
function fv_https():bool{return strtolower((string)($_SERVER['HTTPS']??''))==='on'||(string)($_SERVER['SERVER_PORT']??'')==='443';}
function fv_legacy():bool{return !empty($_SERVER['REMOTE_USER'])&&is_string($_SERVER['REMOTE_USER']);}
function fv_private_dir():string{
    $dir=realpath(dirname(__DIR__).'/private-finalvit-dashboard');$root=realpath((string)($_SERVER['DOCUMENT_ROOT']??__DIR__));
    if($dir===false||$root===false||$dir===$root||str_starts_with($dir,$root.DIRECTORY_SEPARATOR)||!is_writable($dir))throw new RuntimeException('Privémap niet beschikbaar');
    return $dir;
}
function fv_auth_file():string{return fv_private_dir().'/management-db.json';}
function fv_installed():bool{$f=fv_auth_file();return is_link($f)||file_exists($f);}
function fv_db_open(array $c):PDO{
    if(!preg_match('/^[A-Za-z0-9_]{1,64}$/D',(string)($c['database']??''))||!preg_match('/^[A-Za-z0-9_]{1,80}$/D',(string)($c['user']??''))||!is_string($c['password']??null)||strlen($c['password'])>512||str_contains($c['password'],"\0"))throw new RuntimeException('Ongeldige databaseconfiguratie');
    $options=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>5];
    try{return new PDO('mysql:host=localhost;port=3306;dbname='.$c['database'].';charset=utf8mb4',$c['user'],$c['password'],$options);}catch(PDOException $e){if(!in_array((int)($e->errorInfo[1]??0),[2002,2003],true))throw $e;}
    return new PDO('mysql:host=127.0.0.1;port=3306;dbname='.$c['database'].';charset=utf8mb4',$c['user'],$c['password'],$options);
}
function fv_db():PDO{
    static $db=null;if($db instanceof PDO)return $db;
    $f=fv_auth_file();if(is_link($f)||!is_file($f)||!is_readable($f)||filesize($f)>8192)throw new RuntimeException('Databaseconfiguratie ontbreekt of is ongeldig');
    $c=json_decode((string)file_get_contents($f),true,8,JSON_THROW_ON_ERROR);
    if(!is_array($c))throw new RuntimeException('Ongeldige databaseconfiguratie');
    return $db=fv_db_open($c);
}
function fv_db_schema(PDO $db):void{
    $db->exec("CREATE TABLE IF NOT EXISTS fv_users (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, email VARCHAR(254) NOT NULL UNIQUE, name VARCHAR(120) NOT NULL, password_hash VARCHAR(255) NOT NULL, role ENUM('admin','member') NOT NULL DEFAULT 'member', active TINYINT(1) NOT NULL DEFAULT 1, must_change TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->exec("CREATE TABLE IF NOT EXISTS fv_sessions (token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, expires_at BIGINT UNSIGNED NOT NULL, created_at BIGINT UNSIGNED NOT NULL, INDEX (user_id), INDEX (expires_at), FOREIGN KEY (user_id) REFERENCES fv_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS fv_login_limits (bucket CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, window_start BIGINT UNSIGNED NOT NULL, attempts INT UNSIGNED NOT NULL, INDEX(window_start)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS fv_data_archive (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, source VARCHAR(80) NOT NULL, content_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, recorded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, payload LONGTEXT NOT NULL, UNIQUE KEY(source,content_hash), INDEX(source,recorded_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function fv_email(string $email):string{$email=strtolower(trim($email));if(strlen($email)>254||!filter_var($email,FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Vul een geldig e-mailadres in');return $email;}
function fv_password(string $password):string{
    if(strlen($password)<12||strlen($password)>72||str_contains($password,"\0"))throw new InvalidArgumentException('Gebruik een wachtwoord van 12–72 bytes');
    return password_hash($password,PASSWORD_DEFAULT);
}
function fv_atomic_config(array $c):void{
    $dir=fv_private_dir();$f=fv_auth_file();if(file_exists($f)||is_link($f))throw new RuntimeException('Installatie bestaat al');
    $tmp=tempnam($dir,'.fv-db-');if($tmp===false||dirname($tmp)!==$dir)throw new RuntimeException('Privéopslag niet beschikbaar');
    try{if(!chmod($tmp,0600)||file_put_contents($tmp,json_encode($c,JSON_THROW_ON_ERROR))===false||!rename($tmp,$f))throw new RuntimeException('Configuratie opslaan mislukt');}finally{if(is_file($tmp))@unlink($tmp);}
}
function fv_install(array $c,string $name,string $email,string $pass):void{
    if(!fv_https()||!fv_legacy())throw new RuntimeException('Installatie vereist bestaande directorybeveiliging');
    $dir=fv_private_dir();$lock=$dir.'/management-install.lock';if(is_link($lock))throw new RuntimeException('Ongeldige installatieopslag');
    $fp=fopen($lock,'c+');if(!$fp||!flock($fp,LOCK_EX))throw new RuntimeException('Installatie tijdelijk niet beschikbaar');@chmod($lock,0600);
    try{
        if(fv_installed())throw new RuntimeException('Installatie bestaat al');
        $email=fv_email($email);$name=trim($name);if($name===''||strlen($name)>120)throw new InvalidArgumentException('Vul een naam in');
        $hash=fv_password($pass);$db=fv_db_open($c);fv_db_schema($db);
        if((int)$db->query('SELECT COUNT(*) FROM fv_users')->fetchColumn()===0){
            $q=$db->prepare("INSERT INTO fv_users(email,name,password_hash,role) VALUES(?,?,?,'admin')");$q->execute([$email,$name,$hash]);
        }else{
            // Recovery after a failed config write: only existing administrator with correct password.
            $q=$db->prepare("SELECT password_hash FROM fv_users WHERE email=? AND role='admin' AND active=1");$q->execute([$email]);$old=$q->fetchColumn();
            if(!is_string($old)||!password_verify($pass,$old))throw new RuntimeException('Database bevat al accounts; gebruik de bestaande beheerder');
        }
        fv_atomic_config($c);
    }finally{flock($fp,LOCK_UN);fclose($fp);}
}
function fv_cookie_options(int $expires=0):array{return ['expires'=>$expires,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Strict'];}
function fv_token():?string{$v=$_COOKIE['__Host-fv_session']??null;return is_string($v)&&preg_match('/^[a-f0-9]{64}$/D',$v)?$v:null;}
// Keep restricted sessions outside the general portal, including after a role
// change or a rollback to code which only knows the original session keys.
function fv_session_key(string $token,string $role):string{
    return hash('sha256',($role==='catalog_editor'?'catalog_editor:':'').$token);
}
function fv_user():?array{
    if(!fv_https()||!fv_installed())return null;$t=fv_token();if(!$t)return null;
    $q=fv_db()->prepare("SELECT u.id,u.email,u.name,u.role,u.must_change FROM fv_sessions s JOIN fv_users u ON u.id=s.user_id WHERE s.token_hash=? AND s.expires_at>? AND u.active=1 AND u.role IN ('admin','member')");
    $q->execute([hash('sha256',$t),time()]);$u=$q->fetch();return $u?:null;
}
// Only login, personal password changes and logout may use this wider identity.
function fv_account_user():?array{
    $u=fv_user();
    if($u||!fv_https()||!($t=fv_token())||!fv_installed())return $u;
    $q=fv_db()->prepare("SELECT u.id,u.email,u.name,u.role,u.must_change FROM fv_sessions s JOIN fv_users u ON u.id=s.user_id WHERE s.token_hash=? AND s.expires_at>? AND u.active=1 AND u.role='catalog_editor'");
    $q->execute([fv_session_key($t,'catalog_editor'),time()]);
    return $q->fetch()?:null;
}
function fv_account_home(array $user):string{return $user['role']==='catalog_editor'?'catalog-editor.php':'./';}
function fv_end_session(PDO $db,string $token):void{
    $db->prepare('DELETE FROM fv_sessions WHERE token_hash IN (?,?)')->execute([hash('sha256',$token),fv_session_key($token,'catalog_editor')]);
}
function fv_auth_status():int{
    if(!fv_https())return 403;
    try{if(!fv_installed())return fv_legacy()?200:401;$u=fv_user();return $u&&!(int)$u['must_change']?200:401;}catch(Throwable $e){return 503;}
}
function fv_auth_require():void{
    $code=fv_auth_status();if($code===200)return;
    http_response_code($code);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
    echo json_encode(['error'=>$code===503?'Inlogservice tijdelijk niet beschikbaar':($code===403?'HTTPS vereist':'Log in bij FinalVit')],JSON_UNESCAPED_UNICODE);exit;
}
function fv_form_token():string{
    $t=$_COOKIE['__Host-fv_form']??'';
    if(!is_string($t)||!preg_match('/^[a-f0-9]{64}$/D',$t)){$t=bin2hex(random_bytes(32));setcookie('__Host-fv_form',$t,fv_cookie_options());$_COOKIE['__Host-fv_form']=$t;}return $t;
}
function fv_form_check():void{
    $t=$_COOKIE['__Host-fv_form']??null;$posted=$_POST['csrf']??null;
    $host=strtolower((string)($_SERVER['HTTP_HOST']??''));$origin=strtolower((string)($_SERVER['HTTP_ORIGIN']??''));
    if(!fv_https()||!preg_match('/^[a-z0-9.-]+(?::443)?$/D',$host)||($origin!==''&&$origin!=='https://'.$host)||!is_string($t)||!is_string($posted)||!preg_match('/^[a-f0-9]{64}$/D',$t)||!hash_equals($t,$posted))throw new RuntimeException('Ongeldig formulier. Open de pagina opnieuw.');
}
function fv_rate(PDO $db,string $email):bool{
    $now=time();$start=$now-$now%900;$ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');
    $db->beginTransaction();try{
        foreach([['ip:'.$ip,25],['email:'.$email,8]] as [$raw,$limit]){
            $bucket=hash('sha256',$raw);$q=$db->prepare('INSERT INTO fv_login_limits(bucket,window_start,attempts) VALUES(?,?,1) ON DUPLICATE KEY UPDATE attempts=IF(window_start=VALUES(window_start),attempts+1,1),window_start=VALUES(window_start)');$q->execute([$bucket,$start]);
            $q=$db->prepare('SELECT attempts FROM fv_login_limits WHERE bucket=?');$q->execute([$bucket]);if((int)$q->fetchColumn()>$limit){$db->commit();return false;}
        }$db->commit();return true;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fv_login(string $email,string $password,bool $remember):bool{
    $email=strtolower(trim($email));if(strlen($email)>254||strlen($password)>72||str_contains($password,"\0"))return false;
    $db=fv_db();if(!fv_rate($db,$email))return false;
    $db->beginTransaction();
    try{
        $q=$db->prepare('SELECT id,password_hash,role FROM fv_users WHERE email=? AND active=1 FOR UPDATE');$q->execute([$email]);$u=$q->fetch();
        $dummy='$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $valid=password_verify($password,$u['password_hash']??$dummy);
        if(!$u||!$valid){$db->rollBack();return false;}
        if(password_needs_rehash($u['password_hash'],PASSWORD_DEFAULT)){$q=$db->prepare('UPDATE fv_users SET password_hash=? WHERE id=?');$q->execute([password_hash($password,PASSWORD_DEFAULT),$u['id']]);}
        if($old=fv_token())fv_end_session($db,$old);
        if($u['role']==='catalog_editor')$remember=false;
        $token=bin2hex(random_bytes(32));$expiry=time()+($remember?30*86400:12*3600);
        $db->prepare('INSERT INTO fv_sessions(token_hash,user_id,expires_at,created_at) VALUES(?,?,?,?)')->execute([fv_session_key($token,$u['role']),$u['id'],$expiry,time()]);
        $db->commit();
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    setcookie('__Host-fv_session',$token,fv_cookie_options($remember?$expiry:0));
    // Opportunistic cleanup after successful authentication.
    try{$db->prepare('DELETE FROM fv_sessions WHERE expires_at<=?')->execute([time()]);$db->prepare('DELETE FROM fv_login_limits WHERE window_start<?')->execute([time()-86400]);}catch(Throwable $e){}
    return true;
}
function fv_logout():void{if($t=fv_token())fv_end_session(fv_db(),$t);setcookie('__Host-fv_session','',fv_cookie_options(time()-3600));}
function fv_html(string $v):string{return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function fv_form_value(string $key):string{return is_string($_POST[$key]??null)?$_POST[$key]:'';}
function fv_headers():void{
    header('Cache-Control: private, no-store, max-age=0');header('X-Content-Type-Options: nosniff');header('X-Robots-Tag: noindex, nofollow, noarchive');header('Referrer-Policy: same-origin');header('X-Frame-Options: DENY');header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; script-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
}
function fv_redirect(string $to):never{header('Location: '.$to,true,303);exit;}
