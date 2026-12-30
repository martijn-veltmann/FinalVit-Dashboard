<?php
declare(strict_types=1);
// Only the child of catalog-restart.py. Never read a portal connection, remote source or saved export.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('GITHUB_ACTIONS')!=='true'||getenv('RUNNER_OS')!=='Linux'||$argc!==2)exit(1);
require_once __DIR__.'/../../portal-catalog.php';
require_once __DIR__.'/../assortment/catalog-preflight.php';
require_once __DIR__.'/catalog-coverage-fetch.php';
require_once __DIR__.'/catalog-resume-check.php';
require_once __DIR__.'/catalog-resume-interrupt.php';
require_once __DIR__.'/catalog-receipt-schema.php';
require_once __DIR__.'/catalog-receipt-recovery.php';
require_once __DIR__.'/catalog-review-races.php';

function verify(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}

function test_restart_signal(string $command):void{
    fwrite(STDOUT,$command."\n");
    fflush(STDOUT);
    verify(fgets(STDIN,32)==="ok\n",'Restart supervisor did not confirm '.$command);
}

// The last commit goes through a relay. Drop only the response to the real COMMIT.
final class TestRestartConnection extends PDO{
    public bool $loseReply=false;
    public function commit():bool{
        if($this->loseReply){
            verify($this->inTransaction(),'A real open transaction before losing the response');
            $this->loseReply=false;
            test_restart_signal('arm');
        }
        return parent::commit();
    }
}

function test_restart_connect(string $dir,bool $relay=false):TestRestartConnection{
    $socket=$dir.($relay?'/relay.sock':'/socket/mysqld.sock');
    clearstatcache(true);
    verify(realpath($socket)===$socket&&filetype($socket)==='socket','Private Unix socket required');
    $db=new TestRestartConnection("mysql:unix_socket=$socket;dbname=finalvit_test;charset=utf8mb4",
        'as01_fixture',getenv('MARIADB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>5]);
    $config=$db->query('SELECT @@server_id,@@skip_networking,@@innodb_flush_log_at_trx_commit')->fetch(PDO::FETCH_NUM);
    verify(array_map('intval',$config)===[1301,1,1],'Only the isolated restart server with durable commits');
    return $db;
}

function test_restart_disconnected(callable $action):void{
    try{$action();}
    catch(PDOException $e){
        verify(in_array((int)($e->errorInfo[1]??0),[2006,2013],true),'Expected a disconnected client');
        return;
    }
    throw new LogicException('A lost session cannot execute another statement');
}

function test_restart_snapshot(PDO $db):array{
    $rows=[];
    foreach(['fv_catalog_master'=>'id','fv_catalog_units'=>'id','fv_catalog_identity_owners'=>'entity_type,entity_id',
        'fv_catalog_records'=>'source_id','fv_catalog_stage'=>'source_id','fv_catalog_stock'=>'unit_id','fv_catalog_import'=>'id',
        'ci_resume_proof'=>'id','ci_import_access'=>'actor','ci_import_receipts'=>'request_id','ci_receipt_keys'=>'request_hash',
        'ci_receipt_time'=>'id'] as $table=>$order)$rows[$table]=$db->query("SELECT * FROM $table ORDER BY $order")->fetchAll();
    return $rows;
}

function test_restart_fixture(PDO $db,string $dir,array $scope):TestResumeBatch{
    verify(!$db->query('SHOW TABLES')->fetchColumn(),'Empty disposable restart database required');
    fv_cat_schema($db);
    $source=[
        997501=>['product',['id'=>997501,'name'=>'Fixture A','status'=>'publish','type'=>'variable',
            'permalink'=>'https://finalvit.com/product/synthetic-fixture/','variations'=>[997502],'meta_data'=>[]]],
        997502=>['variation',['id'=>997502,'status'=>'publish','parent_id'=>997501,'sku'=>'RESTART-1',
            'global_unique_id'=>'00000017','meta_data'=>[['key'=>'volume_ml','value'=>'30']]]]
    ];
    $rules=[
        997501=>['group'=>'parent','type'=>'variable','locale'=>'en','parent_id'=>null,'package'=>null],
        997502=>['group'=>'bottle','type'=>'variation','locale'=>'en','parent_id'=>997501,'package'=>'ml']
    ];
    test_coverage_fetch($db,$source);
    verify($db->exec("INSERT INTO fv_catalog_stock(unit_id,quantity,updated_at,updated_by)
        SELECT unit_id,7,'2026-01-01 00:00:00',1 FROM fv_catalog_records WHERE source_id=997502")===1,'Seed synthetic stock');
    $drop=[];
    test_resume_schema($db,$drop);
    test_receipt_schema($db,$drop,hash('sha256',serialize($scope)));
    $source[997501][1]['name']='Fixture B';
    $source[997502][1]['meta_data'][0]['value']='60';
    $batch=new TestResumeBatch(array_values($source),$rules,$scope+['revision'=>'v2'],'restart-B');
    $batch->begin($db,$dir);
    return $batch;
}

function test_restart_issue(PDO $db,TestResumeBatch $batch,array $scope,int $step):array{
    $ticket=test_receipt_issue($db,$batch,hash('sha256',serialize($scope)),'restart-B',$step,bin2hex(random_bytes(16)),true);
    $db->exec('UPDATE ci_receipt_time SET tick=tick+3 WHERE id=1');
    return $ticket;
}

function test_restart_takeover(PDO $db,string $dir,TestResumeBatch $batch,array $scope,array $ticket):void{
    test_recovery_hold($db,$batch,1,$scope,$ticket,1,
        static fn(int $owner)=>test_recovery_write($db,$dir,$batch,1,$scope,$ticket,$owner));
    $batch->check($db,$ticket['step']+1);
    verify(test_receipt_status($db,1,$scope,$ticket)['state']==='confirmed','Recovered only the interrupted page');
}

// Disconnect the PHP client, keeping its MariaDB session alive without forwarding any more bytes.
function test_restart_partition(PDO $peer,string $dir,TestResumeBatch $batch,array $scope,int $step):void{
    $ticket=test_restart_issue($peer,$batch,$scope,$step);
    $client=test_restart_connect($dir,true);
    $id=(int)$client->query('SELECT CONNECTION_ID()')->fetchColumn();
    $lock='ci:pending:'.$ticket['request'];
    $observed=false;
    $cut=static function()use($client,$peer,$batch,$scope,$ticket,$step,$id,$lock,&$observed):void{
        verify($client->inTransaction()===($step===1),'Cut at the selected boundary');
        test_restart_signal('cut');
        test_restart_disconnected(static fn()=>$client->query('SELECT 1'));
        $peer->exec('UPDATE ci_receipt_time SET tick=tick+30 WHERE id=1');
        $before=test_restart_snapshot($peer);
        $holder=static fn(string $name)=>(int)fv_cat_query($peer,'SELECT IS_USED_LOCK(?)',[$name])->fetchColumn();
        verify($holder($lock)===$id&&$holder(TEST_RESUME_LOCK)===($step===1?$id:0),
            'Disconnected client still has a live server session');
        $batch->check($peer,$step);
        verify(test_receipt_status($peer,1,$scope,$ticket)===['state'=>'pending'],'No premature confirmation');
        test_review_refusal($step===1?'catalog_busy':'owner_active',
            static fn()=>test_recovery_hold($peer,$batch,1,$scope,$ticket,1,static fn()=>throw new LogicException('Early takeover')));
        verify(test_restart_snapshot($peer)===$before,'Wait and refusal left all committed data intact');
        test_restart_signal('release');
        $until=hrtime(true)+5000000000;
        while(($holder($lock)||$holder(TEST_RESUME_LOCK))&&hrtime(true)<$until)usleep(10000);
        verify(!$holder($lock)&&!$holder(TEST_RESUME_LOCK)&&test_restart_snapshot($peer)===$before,
            'No abandoned locks or partial data after disconnect');
        $observed=true;
    };
    test_restart_disconnected(static function()use($client,$dir,$batch,$scope,$ticket,$step,$cut):void{
        test_recovery_hold($client,$batch,1,$scope,$ticket,0,
            static function(int $generation)use($client,$dir,$batch,$scope,$ticket,$step,$cut):void{
                if($step===0){$cut();return;}
                $client->setAttribute(PDO::ATTR_STATEMENT_CLASS,[ResumeInterruptStatement::class,[$cut]]);
                test_recovery_write($client,$dir,$batch,1,$scope,$ticket,$generation);
            });
    });
    verify($observed,'Both halves of the interrupted connection were verified');
    test_restart_takeover($peer,$dir,$batch,$scope,$ticket);
}

// Crash after the first real catalogue write. A second connection must still see the entire prior state.
function test_restart_uncommitted(PDO $peer,string $dir,TestResumeBatch $batch,array $scope,array $ticket):PDO{
    // Leave room to recreate the old connection number after the server resets its counter.
    for($i=0;$i<32;$i++)$writer=test_restart_connect($dir);
    $id=(int)$writer->query('SELECT CONNECTION_ID()')->fetchColumn();
    $lock='ci:pending:'.$ticket['request'];
    $before=null;
    $interrupted=false;
    $barrier=static function()use($writer,$peer,$id,$lock,&$before,&$interrupted):void{
        verify($writer->inTransaction()&&is_array($before)&&test_restart_snapshot($peer)===$before,
            'No uncommitted changes visible before server stop');
        foreach([$lock,TEST_RESUME_LOCK] as $name)
            verify((int)fv_cat_query($peer,'SELECT IS_USED_LOCK(?)',[$name])->fetchColumn()===$id,'Both locks held before crash');
        test_restart_signal('restart');
        test_restart_disconnected(static fn()=>$peer->query('SELECT 1'));
        test_restart_disconnected(static fn()=>$writer->query('SELECT 1'));
        $interrupted=true;
    };
    $writer->setAttribute(PDO::ATTR_STATEMENT_CLASS,[ResumeInterruptStatement::class,[$barrier]]);
    test_restart_disconnected(static function()use($writer,$peer,$dir,$batch,$scope,$ticket,&$before):void{
        test_recovery_hold($writer,$batch,1,$scope,$ticket,0,
            static function(int $generation)use($writer,$peer,$dir,$batch,$scope,$ticket,&$before):void{
                $before=test_restart_snapshot($peer);
                test_recovery_write($writer,$dir,$batch,1,$scope,$ticket,$generation);
            });
    });
    verify($interrupted,'Crash occurred inside the committing worker');
    $fresh=test_restart_connect($dir);
    verify(test_restart_snapshot($fresh)===$before&&test_receipt_status($fresh,1,$scope,$ticket)===['state'=>'pending'],
        'Same data directory, exact committed prefix and pending request after crash');
    $batch->check($fresh,$ticket['step']);
    foreach([$lock,TEST_RESUME_LOCK] as $name)
        verify((int)fv_cat_query($fresh,'SELECT IS_FREE_LOCK(?)',[$name])->fetchColumn()===1,'Server locks disappeared');
    test_review_refusal('too_early',static fn()=>test_recovery_hold($fresh,$batch,1,$scope,$ticket,1,static fn()=>null));

    // Reproduce the numeric ID collision. Even reacquiring the exact lock cannot recreate a session assignment.
    for($i=0;$i<128;$i++){
        $reuse=test_restart_connect($dir);
        $current=(int)$reuse->query('SELECT CONNECTION_ID()')->fetchColumn();
        if($current>=$id)break;
    }
    verify($current===$id&&$reuse->query('SELECT @ci_assignment')->fetchColumn()===null
        &&(int)fv_cat_query($reuse,'SELECT GET_LOCK(?,0)',[$lock])->fetchColumn()===1,'Reused owner number and lock');
    try{
        test_review_refusal('owner_absent',static fn()=>test_recovery_write($reuse,$dir,$batch,1,$scope,$ticket,1));
        verify(test_restart_snapshot($fresh)===$before,'No writes under a recycled connection number');
    }finally{fv_cat_query($reuse,'SELECT RELEASE_LOCK(?)',[$lock]);}
    echo "AS-01 restart: hard stop during publication, exact rollback, old sessions dead, reused connection ID and lock refused\n";
    return $fresh;
}

function test_restart_lost_reply(PDO $peer,string $dir,TestResumeBatch $batch,array $scope,array $ticket):PDO{
    $peer->exec('UPDATE ci_receipt_time SET tick=tick+3 WHERE id=1');
    $client=test_restart_connect($dir,true);
    $client->loseReply=true;
    test_restart_disconnected(static fn()=>test_restart_takeover($client,$dir,$batch,$scope,$ticket));
    verify(!$client->loseReply,'Lost the reply to COMMIT itself');
    $before=test_restart_snapshot($peer);
    $result=test_receipt_status($peer,1,$scope,$ticket);
    $proof=$before['ci_resume_proof'][0];
    $lock='ci:pending:'.$ticket['request'];
    verify($result['state']==='confirmed'&&$result['receipt']['result']==='complete'
        &&(int)$proof['commits']===1&&$proof['reserved_request']===null&&count($before['ci_receipt_keys'])===3
        &&(int)fv_cat_query($peer,'SELECT IS_USED_LOCK(?)',[$lock])->fetchColumn()>0,
        'Live server session, lost commit reply and one confirmed publication');
    $batch->check($peer,$ticket['step']+1);
    test_restart_signal('release');
    test_restart_signal('restart');
    test_restart_disconnected(static fn()=>$peer->query('SELECT 1'));
    $fresh=test_restart_connect($dir);
    verify(test_restart_snapshot($fresh)===$before&&test_receipt_status($fresh,1,$scope,$ticket)===$result,
        'Exact confirmation survives a second hard stop without replay');
    $batch->check($fresh,$ticket['step']+1);
    test_review_refusal('not_pending',static fn()=>test_recovery_hold($fresh,$batch,1,$scope,$ticket,2,static fn()=>null));
    test_review_refusal('consumed_request',static fn()=>test_receipt_unused($fresh,$ticket['request'],$ticket['stamp'],$ticket['step']));
    verify(test_restart_snapshot($fresh)===$before,'No replay or extra commit after restart');
    echo "AS-01 restart: COMMIT reply dropped, second hard stop, original confirmation recovered, exactly one publication\n";
    return $fresh;
}

$dir=$argv[1];
verify(preg_match('~^/tmp/holomed-as01-[a-z0-9_]{8}$~D',$dir)===1&&realpath($dir)===$dir
    &&(fileperms($dir)&0777)===0700,'Private restart fixture only');
$scope=['organization'=>'fixture-org','connector'=>'woocommerce','account'=>'fixture-shop'];
$db=test_restart_connect($dir);
$batch=test_restart_fixture($db,$dir,$scope);
$initial=test_restart_snapshot($db);
test_restart_partition($db,$dir,$batch,$scope,0);
test_restart_partition($db,$dir,$batch,$scope,1);
echo "AS-01 restart: two disconnected clients, live sessions blocked takeover before and during writes, both pages recovered\n";
$batch->advance($db,$dir,2); // Local end of variant scan.
$ticket=test_restart_issue($db,$batch,$scope,3);
$db=test_restart_uncommitted($db,$dir,$batch,$scope,$ticket);
$rolledBack=test_restart_snapshot($db);
verify($rolledBack['fv_catalog_records']===$initial['fv_catalog_records']
    &&$rolledBack['fv_catalog_stock']===$initial['fv_catalog_stock']&&(int)$rolledBack['ci_resume_proof'][0]['commits']===0,
    'Original catalogue and stock preserved before takeover');
$db=test_restart_lost_reply($db,$dir,$batch,$scope,$ticket);
$final=test_restart_snapshot($db);
verify($final['fv_catalog_records']!==$initial['fv_catalog_records']&&$final['fv_catalog_stock']===$initial['fv_catalog_stock']
    &&$final['fv_catalog_identity_owners']===$initial['fv_catalog_identity_owners']
    &&$final['ci_import_access']===$initial['ci_import_access'],'Changed catalogue, same stock, ownership and access');
echo "AS-01 restart: synthetic stock, identity owners and grants preserved\n";
