<?php
declare(strict_types=1);
// Only the last part of the disposable AS-01 fixture. No live decisions or shop writes.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('GITHUB_ACTIONS')!=='true')exit(1);
require_once __DIR__.'/catalog-review-decision.php';
require_once __DIR__.'/catalog-review-contender.php';

function test_review_refusal(string $reason,callable $attempt):void{
    try{$attempt();throw new LogicException('Expected '.$reason);}
    catch(RuntimeException $e){if($e->getMessage()!==$reason)throw $e;}
}

// Observe committed decisions independently. Check the original actor, exact request,
// assignment and verdict as well as the entire prior history, not just row counts.
function test_review_winner(array $before,array $after,string $subject,int $uid,string $request,string $verdict):int{
    $winner=array_pop($after);
    verify($after===$before&&$winner&&(int)$winner['id']>0&&$winner['subject_key']===$subject
        &&(int)$winner['user_id']===$uid&&$winner['request_id']===$request&&$winner['verdict']===$verdict
        &&$winner['product_id']==='fixture-legacy-master'&&$winner['unit_id']==='fixture-legacy-article',
        'One committed decision with its original owner and earlier history intact');
    return (int)$winner['id'];
}

function test_review_races(PDO $db,PDO $peer,array $rows,int $en,int $nl,int $uid,callable $open,
    callable $decide,callable $import,callable $snapshot):void{
    foreach([$db,$peer] as $connection)verify(!$connection->inTransaction()
        &&$connection->query('SELECT DATABASE()')->fetchColumn()==='finalvit_test','Disposable race fixture only');
    // Control experiment. The previous transaction marker alone does not deduplicate retries.
    $count=static fn()=>(int)$db->query('SELECT COUNT(*) FROM ci_review_receipts')->fetchColumn();
    $baseline=$count();
    $opened=$open();
    $decide($opened);$decide($opened);
    verify($count()===$baseline+2,'Two independent markers without a decision key');
    echo "AS-01 review: two confirmations produced two unprotected control markers\n";

    $cookie=fv_token();$other=null;
    // Unlike the control markers this table is shared by both processes.
    $db->exec("CREATE TABLE ci_review_decisions (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        subject_key CHAR(64) NOT NULL UNIQUE,request_id CHAR(32) NOT NULL UNIQUE,binding CHAR(64) NOT NULL,
        user_id BIGINT UNSIGNED NOT NULL,product_id VARCHAR(80) NOT NULL,unit_id VARCHAR(80) NOT NULL,
        verdict ENUM('approve','reject') NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=ascii COLLATE=ascii_bin");
    try{
        $read=static fn()=>$peer->query('SELECT * FROM ci_review_decisions ORDER BY id')->fetchAll();
        $newRequest=static fn()=>bin2hex(random_bytes(16));
        $submit=static fn($review,$request,$answer)=>test_review_confirm($db,$en,$nl,$review,$request,$answer);
        $before=$snapshot();
        $lost=$newRequest();
        $submit($opened,$lost,'approve'); // Deliberately discard the response after the commit.
        $saved=$read();
        $id=test_review_winner([],$saved,test_review_subject($opened),$uid,$lost,'approve');
        verify($submit($opened,$lost,'approve')===['status'=>'replayed','id'=>$id],'Recover the same decision after response loss');
        test_review_refusal('review_request_conflict',static fn()=>$submit($opened,$lost,'reject'));
        test_review_refusal('review_decided',static fn()=>$submit($opened,$newRequest(),'approve'));
        verify($read()===$saved&&$snapshot()===$before,'Retries cannot change a decision or the catalogue');

        fv_cat_query($peer,'UPDATE ci_review_grants SET revoked=1,revision=revision+1 WHERE user_id=?',[$uid]);
        test_review_refusal('review_denied',static fn()=>$submit($opened,$lost,'approve'));
        fv_cat_query($peer,'UPDATE ci_review_grants SET revoked=0,revision=revision+1 WHERE user_id=?',[$uid]);
        test_review_refusal('review_denied',static fn()=>$submit($opened,$lost,'approve'));
        $renewed=$open();
        test_review_refusal('review_request_conflict',static fn()=>$submit($renewed,$lost,'approve'));
        test_review_refusal('review_decided',static fn()=>$submit($renewed,$newRequest(),'approve'));
        verify($read()===$saved,'No receipt disclosed or rewritten across a grant change');
        echo "AS-01 review: lost response replayed once with same ID; new attempt, changed answer and changed grant refused\n";

        fv_cat_query($db,"INSERT INTO fv_users(email,name,password_hash,role) VALUES('second-review@fixture.invalid','Second fixture',?,'admin')",
            [fv_password(bin2hex(random_bytes(24)))]);
        $other=(int)$db->lastInsertId();
        $tokens=[$uid=>$cookie,$other=>bin2hex(random_bytes(32))];
        fv_cat_query($db,'INSERT INTO fv_sessions(token_hash,user_id,expires_at,created_at) VALUES(?,?,UNIX_TIMESTAMP()+1800,UNIX_TIMESTAMP())',
            [fv_session_key($tokens[$other],'admin'),$other]);
        fv_cat_query($db,'INSERT INTO ci_review_grants SELECT ?,organization_id,connector,account_id,capability,
            valid_from,expires_at,revoked,revision FROM ci_review_grants WHERE user_id=?',[$other,$uid]);
        $_COOKIE['__Host-fv_session']=$tokens[$other];
        test_review_refusal('review_denied',static fn()=>$submit($renewed,$lost,'approve'));
        test_review_refusal('review_request_conflict',static fn()=>$submit($open(),$lost,'approve'));
        $state=static fn()=>[$snapshot(),
            fv_cat_query($db,'SELECT active,role,must_change FROM fv_users WHERE id=?',[$other])->fetch(),
            fv_cat_query($db,'SELECT * FROM fv_sessions WHERE user_id=?',[$other])->fetchAll(),$count()];
        $original=$rows;
        $previousApproval=null;
        // A separate real reimport per scenario gives the next pair a new shared review version.
        foreach([
            'same answer'=>[$uid,$other,'approve','approve',false,'review_decided'],
            'opposite answers'=>[$other,$uid,'reject','approve',false,'review_decided'],
            'first rolls back'=>[$uid,$other,'reject','approve',true,'stored'],
            'double click'=>[$uid,$uid,'approve','approve',false,'replayed'],
            'changed double click'=>[$uid,$uid,'approve','reject',false,'review_request_conflict'],
        ] as $case=>[$a,$b,$answerA,$answerB,$rollback,$expected]){
            $rows[$nl][1]['name']='Fixture version for '.$case;
            $import($rows);
            $_COOKIE['__Host-fv_session']=$tokens[$a];
            $current=$open();
            $subject=test_review_subject($current);
            verify($current['access']['user']===$a,'Independent first reviewer');
            if($case==='same answer'){
                test_review_refusal('review_changed',static fn()=>$submit($renewed,$lost,'approve'));
                verify($read()===$saved,'No stale retry or second reviewer can alter the first decision');
            }
            if($case==='first rolls back'){
                [$previous,$oldRequest]=$previousApproval;
                verify($current['access']===$previous['access']&&$subject!==test_review_subject($previous),
                    'Only the reviewed version changed for this retry');
                test_review_refusal('review_request_conflict',static fn()=>$submit($current,$oldRequest,'approve'));
                echo "AS-01 review: retry with another reviewer or source revision refused\n";
            }
            $same=$a===$b;
            $requestA=$newRequest();
            $requestB=$same?$requestA:$newRequest();
            $before=$state();$prior=$read();
            $firstResult=null;
            $first=static function(callable $barrier)use($db,$en,$nl,$current,$requestA,$answerA,$rollback,&$firstResult):void{
                $hold=static function()use($barrier,$rollback):void{
                    $barrier();
                    if($rollback)throw new RuntimeException('fixture_abort_before_commit');
                };
                try{$firstResult=test_review_confirm($db,$en,$nl,$current,$requestA,$answerA,$hold);}
                catch(RuntimeException $e){if(!$rollback||$e->getMessage()!=='fixture_abort_before_commit')throw $e;}
                verify(!$db->inTransaction(),'First writer released its locks');
            };
            $second=test_review_overlap($peer,$en,$nl,$tokens[$b],$requestB,$answerB,$b,$subject,$same,$first);
            $committed=$read();
            $id=test_review_winner($prior,$committed,$subject,$rollback?$b:$a,$rollback?$requestB:$requestA,$rollback?$answerB:$answerA);
            $stored=['status'=>'stored','id'=>$id];
            verify($firstResult===($rollback?null:$stored),'Correct first writer outcome: '.$case);
            if($case==='same answer')$previousApproval=[$current,$requestA];
            $expectedSecond=['status'=>$expected];
            if($expected==='stored'||$expected==='replayed')$expectedSecond['id']=$id;
            verify($second===$expectedSecond,'Correct waiting writer outcome: '.$case);
            if($rollback)test_review_refusal('review_decided',static fn()=>$submit($current,$requestA,$answerA));
            verify($read()===$committed&&$state()===$before&&!$db->inTransaction()&&!$peer->inTransaction(),
                'No change to the decisions, inventory, grants or sessions after resolution: '.$case);
            echo "AS-01 review: confirmed lock wait, $case, one decision, second outcome $expected\n";
        }
        $import($original);
        $_COOKIE['__Host-fv_session']=$cookie;
        $restored=$open();
        $expected=$renewed;
        $revision=$restored['article'][1]['source_revision'];
        verify($revision>$expected['article'][1]['source_revision'],'The Dutch source advanced');
        $expected['article'][1]['source_revision']=$revision;
        verify($restored===$expected&&test_review_subject($restored)!==test_review_subject($renewed),
            'Identical restored contents are distinguished by the new Dutch revision alone');
        $before=$state();$prior=$read();$request=$newRequest();
        $result=$submit($restored,$request,'approve');
        $id=test_review_winner($prior,$read(),test_review_subject($restored),$uid,$request,'approve');
        verify($result===['status'=>'stored','id'=>$id]&&$state()===$before,'The new version preserves earlier decisions');
        echo "AS-01 review: new revision with identical contents kept separate, prior history intact\n";

        require_once __DIR__.'/catalog-review-fields.php';
        test_review_fields($db,$original,$en,$nl,$open,$import,$state,$read,$submit);
    }finally{
        $_COOKIE['__Host-fv_session']=$cookie;
        foreach([$db,$peer] as $connection)if($connection->inTransaction())$connection->rollBack();
        if($other!==null){
            fv_cat_query($db,'DELETE FROM ci_review_grants WHERE user_id=?',[$other]);
            fv_cat_query($db,'DELETE FROM fv_users WHERE id=?',[$other]);
        }
        $db->exec('DROP TABLE ci_review_decisions');
    }
}
