<?php
declare(strict_types=1);
// Two CLI processes on the disposable MariaDB fixture. No HTTP, cookies or credentials in the protocol.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('GITHUB_ACTIONS')!=='true')exit(1);

const TEST_RACER_ROLLBACK=84;
const TEST_RACER_STOPS=['rollback'=>TEST_RACER_ROLLBACK,'abandon'=>85,'lost'=>86,'revoked'=>87];
const TEST_RACER_PHASES=['products','variations','commit','complete'];
const TEST_RACER_REFUSALS=['wrong_position','different_stage','different_batch','catalog_busy'];

function test_racer_connection(PDO $db,string $dir,string $mode):int{
    verify(in_array($mode,['writing','guarded','rollback','delayed','checked','abandon','lost','revoked'],true)
        &&dirname($dir)===sys_get_temp_dir()&&preg_match('/^holomed-resume-[a-f0-9]{24}$/D',basename($dir))
        &&is_dir($dir)&&!is_link($dir)&&(fileperms($dir)&0777)===0700
        &&!$db->inTransaction()&&$db->query('SELECT DATABASE()')->fetchColumn()==='finalvit_test',
        'Disposable resume race only');
    return (int)$db->query('SELECT CONNECTION_ID()')->fetchColumn();
}

// Each side sends one line and waits for its peer. Only the initial synthetic fixture can be large.
function test_racer_pipe($pipe,#[SensitiveParameter] ?array $send=null,int $limit=512,int $timeout=10):array{
    $line=$send===null?'':json_encode($send,JSON_THROW_ON_ERROR|JSON_PRESERVE_ZERO_FRACTION,64)."\n";
    verify(strlen($line)<=$limit&&stream_set_blocking($pipe,false),'Bounded resume pipe');
    $until=hrtime(true)+$timeout*1000000000;
    $offset=0;
    do{
        $read=$send===null?[$pipe]:[];$write=$send===null?[]:[$pipe];$except=null;
        $left=intdiv($until-hrtime(true),1000);
        if($left<=0||stream_select($read,$write,$except,intdiv($left,1000000),$left%1000000)!==1)
            throw new RuntimeException('Resume worker timed out');
        if($send!==null){
            $sent=fwrite($pipe,substr($line,$offset,8192));
            if(!$sent)throw new RuntimeException('Resume pipe closed during write');
            $offset+=$sent;
            if($offset===strlen($line))return [];
        }else{
            $chunk=fread($pipe,min(8192,$limit-strlen($line)));
            if($chunk===false||$chunk==='')throw new RuntimeException('Resume pipe closed during read');
            $line.=$chunk;
            if(str_ends_with($line,"\n"))return json_decode($line,true,64,JSON_THROW_ON_ERROR);
            if(strlen($line)===$limit)throw new RuntimeException('Oversized resume message');
        }
    }while(true);
}

if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    if($argc!==1)exit(1);
    function verify(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
    try{
        $_SERVER['DOCUMENT_ROOT']=realpath(__DIR__.'/../..');
        require_once __DIR__.'/../../portal-auth.php';
        require_once __DIR__.'/../../portal-catalog.php';
        require_once __DIR__.'/../assortment/catalog-preflight.php';
        require_once __DIR__.'/catalog-coverage-fetch.php';
        require_once __DIR__.'/catalog-resume-check.php';
        require_once __DIR__.'/catalog-resume-interrupt.php';
        [$dir,$fixture,$step,$mode,$recovery]=test_racer_pipe(STDIN,null,1000000);
        $db=fv_db();
        $id=test_racer_connection($db,$dir,$mode);
        $db->exec('SET SESSION innodb_lock_wait_timeout=8');
        $batch=new TestResumeBatch(...$fixture);
        $batch->check($db,$step);
        $writing=in_array($mode,['writing','guarded','rollback','revoked'],true);
        $paused=false;
        $pause=static function()use(&$paused,$id,$writing,$mode):void{
            if($paused)return;
            if(fv_db()->inTransaction()!==$writing)exit(2);
            $paused=true;
            // A broken handshake must abort the worker, not enter the importer's error handler.
            try{
                test_racer_pipe(STDOUT,['paused',$id,getmypid()]);
                if(test_racer_pipe(STDIN,null,512,20)!==['go'])exit(3);
            }catch(Throwable){exit(3);}
            if($mode==='rollback')exit(fv_db()->inTransaction()?TEST_RACER_ROLLBACK:4);
        };
        if($writing){
            // The interceptor calls the hook only after a successful INSERT affecting a row.
            verify($db->setAttribute(PDO::ATTR_STATEMENT_CLASS,[ResumeInterruptStatement::class,[$pause]]),
                'Install write barrier');
        }elseif($recovery===null)$pause();
        try{
            if($recovery!==null){
                require_once __DIR__.'/catalog-receipt-recovery.php';
                [$ticket,$expected]=$recovery;
                verify($ticket['step']===$step&&in_array($mode,['abandon','rollback','guarded','lost','revoked'],true),
                    'Recover one reserved step');
                $scope=array_intersect_key($fixture[2],array_flip(['organization','connector','account']));
                $status=test_recovery_hold($db,$batch,1,$scope,$ticket,$expected,
                    static function(int $generation)use($db,$dir,$batch,$scope,$ticket,$mode,$writing,$pause):array{
                        if(!$writing)$pause();
                        if($mode==='abandon')exit(TEST_RACER_STOPS[$mode]);
                        $status=test_recovery_write($db,$dir,$batch,1,$scope,$ticket,$generation);
                        if($mode==='lost'&&$status['phase']==='complete'&&!$db->inTransaction())exit(TEST_RACER_STOPS[$mode]);
                        return $status;
                    });
            }elseif($mode==='writing'||$mode==='delayed'){
                $status=test_resume_step($db,$dir,$batch->pages[$step]??[]);
            }else{
                $batch->advance($db,$dir,$step);
                $status=fv_cat_status($db);
            }
            $result=$status['phase'];
            verify(in_array($result,TEST_RACER_PHASES,true),'Expected successful race phase');
        }catch(RuntimeException $e){
            if($mode==='revoked'&&$paused&&!$db->inTransaction()&&$e->getMessage()==='One page or a local transition only'
                &&fv_cat_status($db)['phase']==='failed'&&fv_cat_status($db)['error_code']==='catalog_storage')
                exit(TEST_RACER_STOPS[$mode]);
            if($e::class!==RuntimeException::class||!in_array($e->getMessage(),TEST_RACER_REFUSALS,true))throw $e;
            $result=$e->getMessage();
        }
        verify($paused&&!$db->inTransaction()&&!isset(TEST_RACER_STOPS[$mode]),'Worker finished after release');
        test_racer_pipe(STDOUT,['result',$result]);
    }catch(Throwable){exit(5);}
    exit(0);
}

function test_resume_racer(PDO $db,string $dir,#[SensitiveParameter] array $fixture,int $step,string $mode,
    callable $whilePaused,#[SensitiveParameter] ?array $recovery=null):string{
    $parent=test_racer_connection($db,$dir,$mode);
    verify($parent>0&&array_is_list($fixture)&&count($fixture)===4,'Synthetic resume input');
    $child=proc_open([PHP_BINARY,'-d','display_errors=0','-d','log_errors=0',__FILE__],
        [['pipe','r'],['pipe','w'],['file','/dev/null','a']],$pipes,null,['CI'=>'true','GITHUB_ACTIONS'=>'true']);
    verify(is_resource($child),'Started resume racer');
    try{
        test_racer_pipe($pipes[0],[$dir,$fixture,$step,$mode,$recovery],1000000);
        $ready=test_racer_pipe($pipes[1]);
        $process=proc_get_status($child);
        $id=$ready[1]??null;
        verify($process['running']&&$process['pid']>0&&$process['pid']!==getmypid()
            &&is_int($id)&&$id>0&&$id!==$parent&&$ready===['paused',$id,$process['pid']],
            'Independent process and connection at barrier');
        $whilePaused($id);
        test_racer_pipe($pipes[0],['go']);
        if(!isset(TEST_RACER_STOPS[$mode])){
            $reply=test_racer_pipe($pipes[1],null,512,15);
            $result=$reply[1]??null;
            verify($reply===['result',$result]&&in_array($result,[...TEST_RACER_PHASES,...TEST_RACER_REFUSALS],true),
                'Expected a phase or refusal');
        }
        // Read exitcode on the first stopped status, including on PHP versions before 8.3.
        $until=hrtime(true)+3000000000;
        do{
            $process=proc_get_status($child);
            if(!$process['running'])break;
            usleep(10000);
        }while(hrtime(true)<$until);
        verify(!$process['running']&&!$process['signaled']
            &&$process['exitcode']===(TEST_RACER_STOPS[$mode]??0),'Expected resume worker exit');
        return isset(TEST_RACER_STOPS[$mode])?$mode:$result;
    }finally{
        foreach($pipes as $pipe)if(is_resource($pipe))fclose($pipe);
        if(proc_get_status($child)['running'])proc_terminate($child,9);
        proc_close($child);
    }
}
