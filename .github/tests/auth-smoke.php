<?php
declare(strict_types=1);
// CI-only; cannot be used as a web entry point.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);
require __DIR__.'/../../portal-auth.php';
require __DIR__.'/../../portal-archive.php';
require __DIR__.'/../../portal-users.php';
require __DIR__.'/../../portal-preferences.php';
require __DIR__.'/../../portal-google.php';
function verify(bool $condition,string $message):void{if(!$condition)throw new RuntimeException($message);}
$root=realpath(__DIR__.'/../..');$dir=dirname($root).'/private-finalvit-dashboard';
if(file_exists($dir))throw new RuntimeException('Refuse to test with an existing private directory');
mkdir($dir,0700);$_SERVER['DOCUMENT_ROOT']=$root;$_SERVER['HTTPS']='on';$_SERVER['REMOTE_ADDR']='127.0.0.1';
try{
    verify(fv_auth_status()===401,'Anonymous access blocked before installation');
    $_SERVER['REMOTE_USER']='fixture-admin';
    verify(fv_auth_status()===200,'Existing Plesk access during migration');
    $cfg=['database'=>'finalvit_test','user'=>'finalvit_test','password'=>'fixture-db-password'];
    fv_install($cfg,'Fixture Admin','admin@example.test','fixture-password-123');
    verify(fv_installed(),'Configuration installed');
    verify(fv_auth_status()===401,'Basic auth cannot bypass new login');
    $db=fv_db();
    fv_pref_schema($db);
    $prefId=(int)$db->query('SELECT id FROM fv_users')->fetchColumn();
    verify(fv_pref_read($db,$prefId)===[],'New user preferences empty');
    fv_pref_patch($db,$prefId,['theme'=>'dark','favorites'=>['Dashboard','Bestellingen'],'workspace'=>'finalvit']);
    fv_pref_patch($db,$prefId,['lang'=>'en']);
    verify(fv_pref_read($db,$prefId)['theme']==='dark'&&fv_pref_read($db,$prefId)['lang']==='en','Partial preferences patches preserve other fields');
    $db->prepare("INSERT INTO fv_users(email,name,password_hash,role) VALUES(?,?,?,'member')")->execute(['pref-fixture@example.test','Preferences fixture',password_hash('fixture-password-123',PASSWORD_DEFAULT)]);
    $otherId=(int)$db->lastInsertId();
    verify(fv_pref_read($db,$otherId)===[],'Preferences isolated per user');
    fv_pref_patch($db,$otherId,['favorites'=>['Roadmap']]);
    verify(fv_pref_read($db,$prefId)['favorites']===['Dashboard','Bestellingen'],'Second user cannot overwrite first preferences');
    $db->prepare('DELETE FROM fv_users WHERE id=?')->execute([$otherId]);
    verify(fv_pref_read($db,$otherId)===[],'Deleted user preference cascade');
    verify((int)$db->query('SELECT COUNT(*) FROM fv_users')->fetchColumn()===1,'First admin installed once');
    $hash=$db->query('SELECT password_hash FROM fv_users')->fetchColumn();
    verify($hash!=='fixture-password-123'&&password_verify('fixture-password-123',$hash),'Password hashed');
    try{fv_install($cfg,'Intruder','other@example.test','another-password-123');throw new LogicException('Second install accepted');}catch(RuntimeException $e){}
    verify(!fv_login('admin@example.test','incorrect-password',false),'Wrong password rejected');
    verify(fv_login('admin@example.test','fixture-password-123',false),'Correct login');
    verify((int)$db->query('SELECT COUNT(*) FROM fv_sessions')->fetchColumn()===1,'Session created');
    // Simulate a known issued cookie without exposing the actual stored token.
    $token=bin2hex(random_bytes(32));$id=$db->query('SELECT id FROM fv_users')->fetchColumn();
    $db->prepare('INSERT INTO fv_sessions(token_hash,user_id,expires_at,created_at) VALUES(?,?,?,?)')->execute([hash('sha256',$token),$id,time()+300,time()]);
    $_COOKIE['__Host-fv_session']=$token;
    verify(fv_auth_status()===200&&fv_user()['role']==='admin','Valid session accepted');
    verify(fv_google_session_active($db,hash('sha256',$token),(int)$id),'Google callback bound to active administrator session');
    verify(!fv_google_session_active($db,str_repeat('f',64),(int)$id),'Unknown callback session denied');
    $db->exec('UPDATE fv_users SET must_change=1');
    verify(!fv_google_session_active($db,hash('sha256',$token),(int)$id),'Temporary-password session cannot authorize Google');
    verify(fv_auth_status()===401,'Temporary password must change before API access');
    $db->exec('UPDATE fv_users SET must_change=0');
    $db->exec('UPDATE fv_users SET active=0');
    verify(fv_auth_status()===401,'Disabled user immediately blocked');
    $db->exec('UPDATE fv_users SET active=1');
    $db->exec('UPDATE fv_sessions SET expires_at=1');
    verify(fv_auth_status()===401,'Expired session blocked');
    $db->prepare('UPDATE fv_sessions SET expires_at=? WHERE token_hash=?')->execute([time()+300,hash('sha256',$token)]);
    fv_logout();verify(fv_auth_status()===401,'Logout revokes token server-side');
    $csrf=bin2hex(random_bytes(32));$_COOKIE['__Host-fv_form']=$csrf;$_POST['csrf']=$csrf;$_SERVER['HTTP_HOST']='mijn.finalvit.com';$_SERVER['HTTP_ORIGIN']='https://mijn.finalvit.com';fv_form_check();
    $_SERVER['HTTP_ORIGIN']='https://evil.example';$blocked=false;try{fv_form_check();}catch(RuntimeException $e){$blocked=true;}verify($blocked,'Cross-origin POST blocked');
    // Daily data queue and historical storage against the real MariaDB schema.
    require_once __DIR__.'/../../portal-daily-data.php';
    fv_daily_schema($db);
    $beforeDue=new DateTimeImmutable('2026-12-14T03:59:00Z');
    $due=new DateTimeImmutable('2026-12-14T04:00:00Z');
    fv_daily_queue($db,'daily',$beforeDue);
    verify((int)$db->query('SELECT COUNT(*) FROM fv_daily_runs')->fetchColumn()===0,'No run before 05:00 Dutch time');
    fv_daily_queue($db,'daily',$due);fv_daily_queue($db,'daily',$due);
    fv_daily_queue($db,'manual',$due);fv_daily_queue($db,'manual',$due);
    verify((int)$db->query('SELECT COUNT(*) FROM fv_daily_runs')->fetchColumn()===2,'Daily and pending manual requests deduplicated');
    $dailyId=(int)$db->query("SELECT id FROM fv_daily_runs WHERE kind='daily'")->fetchColumn();
    $state=fv_daily_process($db,$dir,['id'=>1,'role'=>'admin','must_change'=>0],$dailyId,
        static fn($dir,$actor,$channel,$source)=>fv_daily_result($channel==='finalvit'?'success':'skipped','Fixture',
            $channel==='finalvit'?['report'=>['synced_at'=>gmdate('c'),'value'=>0]]:[],time()));
    verify($state==='complete','Successful configured sources and skipped channels');
    verify((int)$db->query('SELECT COUNT(*) FROM fv_daily_reports')->fetchColumn()===count(fv_builtin_channels())*count(FV_DAILY_SOURCES),'All source outcomes recorded per channel');
    verify((int)$db->query('SELECT COUNT(*) FROM fv_daily_reports WHERE fresh=1')->fetchColumn()===count(FV_DAILY_SOURCES),'Freshness stored independently');
    // Real MariaDB tests for administrator-only user management.
    $actor=$db->query("SELECT id,role,must_change FROM fv_users WHERE email='admin@example.test'")->fetch();
    $new=['name'=>'Fixture Second Admin','email'=>'second@example.test','temporary'=>'fixture-second-password','role'=>'admin'];
    $denied=false;try{fv_manage_portal_user($db,$actor,'add',$new);}catch(InvalidArgumentException $e){$denied=true;}verify($denied,'Admin creation requires explicit confirmation');
    $new['confirm_admin']='yes';
    $denied=false;try{fv_manage_portal_user($db,array_replace($actor,['role'=>'member']),'add',$new);}catch(RuntimeException $e){$denied=true;}verify($denied,'Member cannot create admin');
    $denied=false;try{fv_manage_portal_user($db,array_replace($actor,['must_change'=>1]),'add',$new);}catch(RuntimeException $e){$denied=true;}verify($denied,'Temporary-password admin cannot manage users');
    $denied=false;try{fv_manage_portal_user($db,$actor,'add',array_replace($new,['role'=>'superadmin']));}catch(InvalidArgumentException $e){$denied=true;}verify($denied,'Unknown role rejected');
    fv_manage_portal_user($db,$actor,'add',$new);
    $second=$db->query("SELECT * FROM fv_users WHERE email='second@example.test'")->fetch();
    verify($second['role']==='admin'&&(int)$second['must_change']===1&&password_verify($new['temporary'],$second['password_hash']),'Second admin added with hashed temporary password');
    $denied=false;try{fv_manage_portal_user($db,$actor,'add',$new);}catch(PDOException $e){$denied=true;}verify($denied,'Duplicate account rejected');
    $denied=false;try{fv_manage_portal_user($db,$actor,'disable',['id'=>(string)$second['id']]);}catch(InvalidArgumentException $e){$denied=true;}verify($denied,'Existing admins cannot be disabled via staff management');
    $denied=false;try{fv_manage_portal_user($db,$actor,'reset',['id'=>(string)$actor['id'],'temporary'=>'fixture-reset-password']);}catch(InvalidArgumentException $e){$denied=true;}verify($denied,'Cannot reset own account via staff management');
    fv_manage_portal_user($db,$actor,'add',['name'=>'Fixture Employee','email'=>'employee@example.test','temporary'=>'fixture-employee-password']);
    $employee=$db->query("SELECT * FROM fv_users WHERE email='employee@example.test'")->fetch();
    verify($employee['role']==='member'&&(int)$employee['must_change']===1,'Employee is default role');
    $employeeToken=bin2hex(random_bytes(32));
    $db->prepare('INSERT INTO fv_sessions(token_hash,user_id,expires_at,created_at) VALUES(?,?,?,?)')->execute([hash('sha256',$employeeToken),$employee['id'],time()+300,time()]);
    fv_manage_portal_user($db,$actor,'disable',['id'=>(string)$employee['id']]);
    $q=$db->prepare('SELECT active FROM fv_users WHERE id=?');$q->execute([$employee['id']]);verify((int)$q->fetchColumn()===0,'Member disabled');
    $q=$db->prepare('SELECT COUNT(*) FROM fv_sessions WHERE user_id=?');$q->execute([$employee['id']]);verify((int)$q->fetchColumn()===0,'Member sessions revoked');
    fv_manage_portal_user($db,$actor,'enable',['id'=>(string)$employee['id']]);
    fv_manage_portal_user($db,$actor,'reset',['id'=>(string)$employee['id'],'temporary'=>'fixture-reset-password']);
    $q=$db->prepare('SELECT active,must_change,password_hash FROM fv_users WHERE id=?');$q->execute([$employee['id']]);$reset=$q->fetch();
    verify((int)$reset['active']===1&&(int)$reset['must_change']===1&&password_verify('fixture-reset-password',$reset['password_hash']),'Employee re-enabled and reset');
    $r=fv_archive_store($db,['management_snapshot'=>['fixture'=>1]]);
    $s=fv_archive_store($db,['management_snapshot'=>['fixture'=>1]]);
    verify($r['new']===1&&$s['existing']===1,'Archive stores new versions, deduplicates unchanged data');
    verify((int)$db->query('SELECT COUNT(*) FROM fv_data_archive')->fetchColumn()===1,'One archive row');
    for($i=0;$i<9;$i++)fv_rate($db,'ratelimit@example.test');
    verify(!fv_rate($db,'ratelimit@example.test'),'Login attempts limited');
    $_SERVER['HTTPS']='off';$_SERVER['SERVER_PORT']='80';verify(fv_auth_status()===403,'HTTPS required');
    require __DIR__.'/catalog-content-integration.php';test_catalog_content($db,$actor);
    require __DIR__.'/inventory-integration.php';test_inventory($db,$actor);
    require __DIR__.'/notifications-integration.php';test_notifications($db,$actor);
    require __DIR__.'/media-integration.php';test_media($db,$actor);
    require __DIR__.'/catalog-lifecycle-integration.php';test_catalog_lifecycle($db,$actor);
    echo "MariaDB login, session, permissions and archive tests OK\n";
}finally{foreach(glob($dir.'/*')?:[] as $f)if(is_file($f))unlink($f);rmdir($dir);}
