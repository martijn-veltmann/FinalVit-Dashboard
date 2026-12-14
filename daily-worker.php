<?php
declare(strict_types=1);
// This worker must be run by the hosting account's PHP CLI, never via HTTP.
if (PHP_SAPI!=='cli') {http_response_code(404);exit;}
ini_set('display_errors','0');
umask(0077);
$_SERVER['DOCUMENT_ROOT']=__DIR__;
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-daily-data.php';

$lock=null;$db=null;$run=0;
try {
    $dir=fv_private_dir();
    $path=$dir.'/holomed-daily-worker.lock';
    if (is_link($path)) throw new RuntimeException('Invalid lock');
    $lock=@fopen($path,'c+');
    if (!$lock) throw new RuntimeException('Worker lock unavailable');
    @chmod($path,0600);
    if (!flock($lock,LOCK_EX|LOCK_NB)) {fclose($lock);exit(0);}
    $db=fv_db();
    fv_daily_schema($db);
    $db->prepare('INSERT INTO fv_daily_worker (id,last_tick_at) VALUES (1,?) ON DUPLICATE KEY UPDATE last_tick_at=VALUES(last_tick_at)')->execute([gmdate('Y-m-d H:i:s')]);
    // A previous process that died cannot still hold this exclusive lock.
    $db->prepare("UPDATE fv_daily_runs SET state='interrupted',finished_at=?,pending_key=NULL WHERE state='running'")->execute([gmdate('Y-m-d H:i:s')]);
    fv_daily_queue($db,'daily');
    $row=$db->query("SELECT id FROM fv_daily_runs WHERE state='queued' ORDER BY id LIMIT 1")->fetch();
    if (!$row) {echo "No queued run.\n";exit(0);}
    $run=(int)$row['id'];
    $q=$db->prepare("UPDATE fv_daily_runs SET state='running',started_at=? WHERE id=? AND state='queued'");
    $q->execute([gmdate('Y-m-d H:i:s'),$run]);
    if ($q->rowCount()!==1) throw new RuntimeException('Run unavailable');
    // Use the existing connector admin permission contracts, never invent a user
    // or create a login/session. Stop if the installation has no active admin.
    $actor=$db->query("SELECT id,role,must_change FROM fv_users WHERE role='admin' AND active=1 AND must_change=0 ORDER BY id LIMIT 1")->fetch();
    if (!$actor) throw new RuntimeException('No active administrator');
    $state=fv_daily_process($db,$dir,$actor,$run);
    $db->prepare('UPDATE fv_daily_runs SET state=?,finished_at=?,pending_key=NULL WHERE id=?')
        ->execute([$state,gmdate('Y-m-d H:i:s'),$run]);
    echo 'Holomed daily run '.$run.': '.$state."\n";
    exit($state==='failed'?1:0);
} catch (Throwable $e) {
    if ($db instanceof PDO && $run>0) {
        try {$db->prepare("UPDATE fv_daily_runs SET state='failed',finished_at=?,pending_key=NULL WHERE id=? AND state='running'")->execute([gmdate('Y-m-d H:i:s'),$run]);} catch (Throwable) {}
    }
    // Never print credentials or exception messages/stack traces.
    fwrite(STDERR,"Holomed daily worker failed. Check installation and database access.\n");
    exit(1);
} finally {if (is_resource($lock)) fclose($lock);}
