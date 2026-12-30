<?php
declare(strict_types=1);
// Two CLI processes, each with its own fv_db() and cookie. No session data in argv or logs.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);

function test_review_send($pipe,#[SensitiveParameter] array $message):void{
    $line=json_encode($message,JSON_THROW_ON_ERROR)."\n";
    if(strlen($line)>512||fwrite($pipe,$line)!==strlen($line))throw new RuntimeException('Review pipe write failed');
}

function test_review_receive($pipe,int $timeout):array{
    $read=[$pipe];$write=$except=null;
    stream_set_blocking($pipe,false);
    if(stream_select($read,$write,$except,$timeout)!==1)throw new RuntimeException('Review pipe timeout');
    $line=fgets($pipe,513);
    if(!$line||!str_ends_with($line,"\n"))throw new RuntimeException('Review process stopped or incomplete reply');
    $reply=json_decode($line,true,4,JSON_THROW_ON_ERROR);
    if(in_array($reply['failed']??null,['setup','preview','signal','confirmation','result'],true))
        throw new RuntimeException('Second reviewer failed during '.$reply['failed']);
    return $reply;
}

if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    if(getenv('GITHUB_ACTIONS')!=='true'||$argc!==1)exit(1);
    function verify(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
    $stage='setup';
    try{
        $_SERVER['DOCUMENT_ROOT']=realpath(__DIR__.'/../..');
        $_SERVER['HTTPS']='on';
        require_once __DIR__.'/../../portal-auth.php';
        require_once __DIR__.'/catalog-simple-reimport.php';
        require_once __DIR__.'/catalog-review-check.php';
        require_once __DIR__.'/catalog-review-decision.php';
        [$en,$nl,$token,$request,$verdict]=test_review_receive(STDIN,5);
        $_COOKIE=['__Host-fv_session'=>$token];
        $db=fv_db();
        verify($db->query('SELECT DATABASE()')->fetchColumn()==='finalvit_test','Disposable database only');
        $db->exec('SET SESSION innodb_lock_wait_timeout=8');
        $stage='preview';
        $opened=test_review_step($db,$en,$nl);
        verify(!$db->inTransaction(),'Release the second preview');
        $stage='signal';
        test_review_send(STDOUT,['ready',(int)$db->query('SELECT CONNECTION_ID()')->fetchColumn(),
            $opened['access']['user'],test_review_subject($opened)]);
        verify(test_review_receive(STDIN,6)===['go'],'Wait for the first insert');
        $stage='confirmation';
        try{
            $result=test_review_confirm($db,$en,$nl,$opened,$request,$verdict);
            $stage='result';
            verify(in_array($result['status'],['stored','replayed'],true)&&is_int($result['id'])&&$result['id']>0,
                'Expected a decision identifier');
            $reply=['status'=>$result['status'],'id'=>$result['id']];
        }catch(RuntimeException $e){
            if($e::class!==RuntimeException::class||!in_array($e->getMessage(),['review_decided','review_request_conflict'],true))throw $e;
            $reply=['status'=>$e->getMessage()];
        }
        $stage='result';
        verify(!$db->inTransaction(),'Second confirmation completed');
        test_review_send(STDOUT,$reply);
    }catch(Throwable){
        fwrite(STDOUT,json_encode(['failed'=>$stage])."\n");
        exit(1);
    }
    exit(0);
}

function test_review_overlap(PDO $peer,int $en,int $nl,#[SensitiveParameter] string $token,string $request,
    string $verdict,int $childUid,string $subject,bool $sameSession,callable $first):array{
    verify(getenv('GITHUB_ACTIONS')==='true'&&preg_match('/^[a-f0-9]{64}$/D',$subject)===1
        &&($token===fv_token())===$sameSession,'Expected CI review and session');
    $db=fv_db();
    foreach([$db,$peer] as $connection)verify(!$connection->inTransaction()
        &&$connection->query('SELECT DATABASE()')->fetchColumn()==='finalvit_test','Disposable review database only');
    $ids=array_map(static fn($c)=>(int)$c->query('SELECT CONNECTION_ID()')->fetchColumn(),[$db,$peer]);
    $child=proc_open([PHP_BINARY,'-d','display_errors=0','-d','log_errors=0',__FILE__],
        [['pipe','r'],['pipe','w'],['file','/dev/null','a']],$pipes,null,
        ['CI'=>'true','GITHUB_ACTIONS'=>'true']);
    verify(is_resource($child),'Started second reviewer');
    try{
        test_review_send($pipes[0],[$en,$nl,$token,$request,$verdict]);
        $ready=test_review_receive($pipes[1],6);
        $id=$ready[1]??null;
        verify(is_int($id)&&$id>0&&count(array_unique([...$ids,$id]))===3
            &&$ready===['ready',$id,$childUid,$subject],'Independent reviewer opened the same revision');
        $seen=false;
        $afterInsert=static function()use($db,$peer,$pipes,$subject,$id,$sameSession,&$seen):void{
            $count=static fn($c)=>(int)fv_cat_query($c,'SELECT COUNT(*) FROM ci_review_decisions WHERE subject_key=?',[$subject])->fetchColumn();
            verify(!$seen&&$db->inTransaction()&&$count($db)===1,'First decision pending commit');
            test_review_send($pipes[0],['go']);
            $query=$sameSession?'SELECT % FROM fv_users WHERE id=% FOR UPDATE':'SELECT id FROM fv_catalog_master ORDER BY id FOR UPDATE';
            $waiting=$peer->prepare('SELECT 1 FROM information_schema.PROCESSLIST WHERE ID=? AND INFO LIKE ? AND TIME_MS>=30');
            $until=hrtime(true)+4000000000;
            do{
                usleep(20000);
                $read=[$pipes[1]];$write=$except=null;
                if(stream_select($read,$write,$except,0)===1){
                    test_review_receive($pipes[1],1); // Surface a fixed failure stage if available.
                    throw new RuntimeException('Second reviewer finished before release');
                }
                $waiting->execute([$id,$query]);
                if($waiting->fetchColumn()){
                    verify(!$peer->inTransaction()&&$count($peer)===0,'Pending decision must be invisible');
                    $seen=true;
                    return;
                }
            }while(hrtime(true)<$until);
            throw new RuntimeException('Missing second reviewer lock wait');
        };
        $first($afterInsert);
        verify($seen&&!$db->inTransaction(),'First confirmation released its locks');
        $reply=test_review_receive($pipes[1],10);
        verify(proc_close($child)===0,'Second reviewer exited cleanly');
        return $reply;
    }finally{
        foreach($pipes as $pipe)if(is_resource($pipe))fclose($pipe);
        if(is_resource($child)){proc_terminate($child);proc_close($child);}
    }
}
