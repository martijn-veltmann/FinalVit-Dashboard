<?php
declare(strict_types=1);
// Disposable CI fixture only. The worker opens its own local database and never receives credentials.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('GITHUB_ACTIONS')!=='true')exit(1);

const TEST_RESUME_EXIT=['page'=>81,'commit'=>82,'after'=>83];

function test_resume_scope(PDO $db,string $dir,array $request,string $point):void{
    if(!isset(TEST_RESUME_EXIT[$point])||dirname($dir)!==sys_get_temp_dir()
        ||!preg_match('/^holomed-resume-[a-f0-9]{24}$/D',basename($dir))
        ||is_link($dir)||!is_dir($dir)||(fileperms($dir)&0777)!==0700
        ||$db->inTransaction()||$db->query('SELECT DATABASE()')->fetchColumn()!=='finalvit_test')
        throw new RuntimeException('Invalid resume fixture');
    $phase=$db->query('SELECT phase FROM fv_catalog_import WHERE id=1')->fetchColumn();
    if($point==='page'){
        if(array_is_list($request)&&count($request)===3&&is_int($request[1])&&is_array($request[2])
            &&isset($request[2]['rows'],$request[2]['total'],$request[2]['pages'])&&count($request[2])===3
            &&$phase===($request[0]===null?'products':'variations'))return;
    }elseif($request===[]&&$phase==='commit')return;
    throw new RuntimeException('Unexpected resume cursor or request');
}

// Shared by the interruption and overlap trials. Signal only after a real write.
final class ResumeInterruptStatement extends PDOStatement{
    protected function __construct(private Closure $onWrite){}
    public function execute(?array $params=null):bool{
        $ok=parent::execute($params);
        if($ok&&str_starts_with($this->queryString,'INSERT INTO fv_catalog_')&&$this->rowCount()>0)
            ($this->onWrite)($this->queryString);
        return $ok;
    }
}

if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    if($argc!==1)exit(1);
    try{
        $_SERVER['DOCUMENT_ROOT']=realpath(__DIR__.'/../..');
        require_once __DIR__.'/../../portal-auth.php';
        require_once __DIR__.'/../../portal-catalog.php';
        [$dir,$request,$point,$receipt]=json_decode(stream_get_contents(STDIN,1000001),true,64,JSON_THROW_ON_ERROR);
        $db=fv_db();
        test_resume_scope($db,$dir,$request,$point);
        if($receipt!==null){
            if(!is_string($receipt)||!preg_match('/^[a-f0-9]{32}$/D',$receipt))exit(6);
            fv_cat_query($db,'SET @ci_receipt=?',[$receipt]);
        }
        $db->exec('SET SESSION innodb_lock_wait_timeout=8');
        $written=false;
        $hook=static function(string $sql)use($point,&$written):void{
            $table=$point==='page'?'fv_catalog_stage':'fv_catalog_records';
            if(!str_starts_with($sql,'INSERT INTO '.$table.'('))return;
            if(!fv_db()->inTransaction())exit(2);
            $written=true;
            // Stop before fv_cat_step can run its error handler or advance the cursor.
            if($point!=='after')exit(TEST_RESUME_EXIT[$point]);
        };
        $db->setAttribute(PDO::ATTR_STATEMENT_CLASS,[ResumeInterruptStatement::class,[$hook]]);
        $called=false;
        $fetch=static function(array $keys,?int $parent,int $page)use($request,&$called):array{
            if($keys!==[]||$called||$request===[]||$parent!==$request[0]||$page!==$request[1])exit(3);
            $called=true;
            return $request[2];
        };
        $status=fv_cat_step($db,$dir,[],$fetch);
        // Simulate a lost response only after a real commit in this worker.
        if($point==='after'&&$written&&!$called&&!$db->inTransaction()
            &&$status['phase']==='complete'&&$status['error_code']===null)exit(TEST_RESUME_EXIT['after']);
    }catch(Throwable){exit(4);}
    exit(5);
}

function test_resume_interrupt(PDO $db,string $dir,array $request,string $point,?string $receipt=null):void{
    test_resume_scope($db,$dir,$request,$point);
    // The optional fixture request ID identifies a write. It never grants access.
    $payload=json_encode([$dir,$request,$point,$receipt],JSON_THROW_ON_ERROR|JSON_PRESERVE_ZERO_FRACTION);
    verify(strlen($payload)<=1000000,'Bounded resume fixture');
    $child=proc_open([PHP_BINARY,'-d','display_errors=0','-d','log_errors=0',__FILE__],
        [['pipe','r'],['file','/dev/null','a'],['file','/dev/null','a']],$pipes,null,
        ['CI'=>'true','GITHUB_ACTIONS'=>'true']);
    verify(is_resource($child),'Started resume worker');
    try{
        for($offset=0;$offset<strlen($payload);$offset+=$sent){
            $sent=fwrite($pipes[0],substr($payload,$offset));
            if(!$sent)throw new RuntimeException('Resume pipe write failed');
        }
        fclose($pipes[0]);
        $exit=proc_close($child);
        verify($exit===TEST_RESUME_EXIT[$point],'Expected resume interruption at '.$point.' (exit '.$exit.')');
    }finally{
        if(is_resource($pipes[0]))fclose($pipes[0]);
        if(is_resource($child)){proc_terminate($child);proc_close($child);}
    }
}
