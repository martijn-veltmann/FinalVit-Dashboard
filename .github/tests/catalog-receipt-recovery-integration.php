<?php
declare(strict_types=1);
// No real source, clock, account or external connection. Every stop uses the disposable CLI worker.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('GITHUB_ACTIONS')!=='true')exit(1);
require_once __DIR__.'/catalog-receipt-recovery.php';

function test_receipt_recovery(PDO $db,PDO $peer,string $dir,array $fixture,array $scope,callable $history,
    callable $counter):void{
    $start=$counter();
    $source=hash('sha256',serialize($scope));
    $wait=static fn(int $ticks=3)=>fv_cat_query($db,'UPDATE ci_receipt_time SET tick=tick+? WHERE id=1',[$ticks]);
    $issue=static fn(TestResumeBatch $batch,string $run,int $step)=>
        test_receipt_issue($db,$batch,$source,$run,$step,bin2hex(random_bytes(16)),true);
    $refuse=static function(string $why,callable $attempt)use($history):void{
        $before=$history();
        test_review_refusal($why,$attempt);
        verify($history()===$before,'Refusal left the catalogue, proof, requests, grants and keys intact: '.$why);
    };
    $deny=static function(string $why,TestResumeBatch $batch,array $ticket,int $gen,int $actor=1,?array $other=null)
        use($refuse,$peer,$scope):void{
        $refuse($why,static fn()=>test_recovery_hold($peer,$batch,$actor,$other??$scope,$ticket,$gen,
            static fn()=>throw new LogicException('Unexpected takeover')));
    };
    $read=static fn(array $ticket)=>test_receipt_status($peer,1,$scope,$ticket);
    $keys=static fn(array $ticket)=>(int)fv_cat_query($db,'SELECT COUNT(*) FROM ci_receipt_keys
        WHERE request_hash=? OR (stamp=? AND step_no=?)',[hash('sha256',$ticket['request']),$ticket['stamp'],$ticket['step']])
        ->fetchColumn();

    // Revoke while an actual INSERT is uncommitted. The failed importer must not be resumed.
    $fixture[3]='receipt-revoked';
    $failed=new TestResumeBatch(...$fixture);
    $failed->begin($db,$dir);
    $old=$issue($failed,$fixture[3],0);
    $wait();
    $active=test_resume_read($db,'active');
    $result=test_resume_racer($db,$dir,$fixture,0,'revoked',static function(int $worker)use($db):void{
        verify((int)fv_cat_query($db,'SELECT IS_USED_LOCK(?)',[TEST_RESUME_LOCK])->fetchColumn()===$worker,
            'Writer executing the real page');
        $db->exec('UPDATE ci_import_access SET active=0 WHERE actor=1');
    },[$old,0]);
    verify($result==='revoked'&&fv_cat_status($db)['phase']==='failed'&&$read($old)===['state'=>'unknown']
        &&$keys($old)===0&&test_resume_read($db)===[]&&test_resume_read($db,'active')===$active,
        'No partial data or success after revocation inside the transaction');
    $db->exec('UPDATE ci_import_access SET active=1 WHERE actor=1');
    $wait();
    $deny('wrong_position',$failed,$old,1);
    $failed->begin($db,$dir); // Even a reused label, payload and position cannot recreate the old reservation.
    $deny('unverified_request',$failed,$old,1);
    $stop=fv_cat_step($db,$dir,[],static fn()=>throw new RuntimeException('woo_network'));
    verify($stop['phase']==='failed'&&$stop['error_code']==='woo_network','End the duplicate-label control');
    $fixture[3]='receipt-D';
    $batch=new TestResumeBatch(...$fixture);
    $batch->begin($db,$dir);
    $deny('different_batch',$failed,$old,1);
    $deny('unverified_request',$batch,$old,1);
    echo "AS-01 recovery: revoked inside page transaction, no evidence of success; failed run and reused label refused\n";

    // Every contender uses the original request. Registration alone grants no permission to write.
    $work=static fn(array $ticket,int $gen)=>test_recovery_hold($peer,$batch,1,$scope,$ticket,$gen,
        static fn(int $owner)=>test_recovery_write($peer,$dir,$batch,1,$scope,$ticket,$owner));
    $race=static function(array $ticket,int $gen,string $mode)use($db,$peer,$dir,$fixture,$batch,$wait,$deny,$read,$keys):void{
        $writing=in_array($mode,['rollback','guarded'],true);
        $result=test_resume_racer($db,$dir,$fixture,$ticket['step'],$mode,
            static function(int $worker)use($db,$peer,$dir,$ticket,$gen,$writing,$mode,$batch,$wait,$deny,$read,$keys):void{
                $name='ci:pending:'.$ticket['request'];
                verify((int)fv_cat_query($db,'SELECT IS_USED_LOCK(?)',[$name])->fetchColumn()===$worker
                    &&(int)fv_cat_query($db,'SELECT IS_USED_LOCK(?)',[TEST_RESUME_LOCK])->fetchColumn()===($writing?$worker:0),
                    'Request owner and catalogue write barrier match this worker');
                $batch->check($peer,$ticket['step']);
                verify($read($ticket)===['state'=>'pending']&&$keys($ticket)===0,'No uncommitted success is visible');
                if(!$writing)test_review_refusal('reserved_step',static fn()=>$batch->advance($peer,$dir,$ticket['step']));
                if($mode!=='abandon'){
                    $wait(); // Even at the takeover boundary a live writer retains its lock.
                    $deny($writing?'catalog_busy':'owner_active',$batch,$ticket,$gen+1);
                }
            },[$ticket,$gen]);
        verify($result===($mode==='guarded'?'products':$mode),'Expected the controlled worker outcome');
        verify((int)fv_cat_query($db,'SELECT IS_FREE_LOCK(?)',['ci:pending:'.$ticket['request']])->fetchColumn()===1
            &&(int)fv_cat_query($db,'SELECT IS_FREE_LOCK(?)',[TEST_RESUME_LOCK])->fetchColumn()===1,
            'Both locks released after worker exit');
    };

    $first=$issue($batch,$fixture[3],0);
    $wait(2);
    $deny('too_early',$batch,$first,0);
    $wait(1);
    $race($first,0,'abandon'); // The process stops after durable assignment and before the first write.
    $wait(2);
    $deny('too_early',$batch,$first,1);
    $wait(1);
    $deny('stale_owner',$batch,$first,0);
    $deny('not_pending',$batch,$first,1,2);
    $deny('not_pending',$batch,$first,1,1,['account'=>'other']+$scope);
    $deny('not_pending',$batch,['request'=>bin2hex(random_bytes(16))]+$first,1);
    $peer->beginTransaction();
    try{$deny('unsafe_session',$batch,$first,1);}finally{$peer->rollBack();}
    $peer->exec('SET SESSION autocommit=0');
    try{$deny('unsafe_session',$batch,$first,1);}finally{$peer->exec('SET SESSION autocommit=1');}
    $other=$fixture;
    $other[2]['revision']='changed';
    $deny('different_batch',new TestResumeBatch(...$other),$first,1);
    $race($first,1,'guarded');
    $batch->check($db,1);
    verify($keys($first)===1&&$read($first)['receipt']['next_page']===2,'Exactly one first page');
    $deny('not_pending',$batch,$first,2);
    echo "AS-01 recovery: stopped before write, early and competing takeover refused, one first page confirmed\n";

    // Stop partway through a page. An existing row with the wrong payload must block recovery.
    $page=$issue($batch,$fixture[3],1);
    $wait();
    $before=$history()[0];
    $race($page,0,'rollback');
    verify($history()[0]===$before&&$read($page)===['state'=>'pending']&&$keys($page)===0,
        'Page rollback left the original prefix, cursor and pending ticket intact');
    $payload=$db->query('SELECT payload FROM fv_catalog_stage WHERE source_id=992020')->fetchColumn();
    $db->exec("UPDATE fv_catalog_stage SET payload=JSON_SET(payload,'$.name','Changed') WHERE source_id=992020");
    $deny('different_stage',$batch,$page,1);
    fv_cat_query($db,'UPDATE fv_catalog_stage SET payload=? WHERE source_id=992020',[$payload]);
    fv_cat_query($db,'UPDATE ci_import_receipts SET old_page=3 WHERE request_id=?',[$page['request']]);
    $deny('unverified_request',$batch,$page,1);
    fv_cat_query($db,'UPDATE ci_import_receipts SET old_page=2 WHERE request_id=?',[$page['request']]);
    $used=hash('sha256','different synthetic request');
    fv_cat_query($db,'INSERT INTO ci_receipt_keys VALUES(?,?,1,0)',[$used,$page['stamp']]);
    $deny('consumed_request',$batch,$page,1);
    fv_cat_query($db,'DELETE FROM ci_receipt_keys WHERE request_hash=?',[$used]);

    // A worker hands back its lock. Its old assignment cannot write on the same connection later.
    $oldOwner=test_recovery_hold($db,$batch,1,$scope,$page,1,static fn(int $owner)=>$owner);
    $late=static fn()=>test_recovery_write($db,$dir,$batch,1,$scope,$page,$oldOwner);
    $refuse('owner_absent',$late);
    $wait();
    test_recovery_hold($peer,$batch,1,$scope,$page,$oldOwner,
        static function(int $owner)use($db,$peer,$dir,$batch,$scope,$page,$wait,$refuse,$late):void{
            $refuse('stale_owner',$late);
            $refuse('owner_absent',static fn()=>test_recovery_write($db,$dir,$batch,1,$scope,$page,$owner));
            $db->exec('UPDATE ci_import_access SET active=0 WHERE actor=1');
            $refuse('not_pending',static fn()=>test_recovery_write($peer,$dir,$batch,1,$scope,$page,$owner));
            $db->exec('UPDATE ci_import_access SET active=1 WHERE actor=1');
            $wait();
            $refuse('owner_active',static fn()=>test_recovery_hold($db,$batch,1,$scope,$page,$owner,static fn()=>null));
            test_recovery_write($peer,$dir,$batch,1,$scope,$page,$owner);
        });
    $refuse('not_pending',$late);
    $batch->check($db,2);
    verify($keys($page)===1&&$read($page)['receipt']['next_page']===3,'One second page despite multiple owners');
    echo "AS-01 recovery: page rollback, changed prefix and spent step checked; stale owner and wrong connection refused\n";

    $last=count($batch->pages)+1;
    for($step=2;$step<$last;$step++)$batch->advance($db,$dir,$step);
    $end=$issue($batch,$fixture[3],$last);
    $wait();
    $before=$history()[0];
    $race($end,0,'rollback');
    verify($history()[0]===$before&&$read($end)===['state'=>'pending']&&$keys($end)===0&&$counter()===$start,
        'Interrupted publication rolled back without a success marker');
    $race($end,1,'lost'); // The successor exits after the commit and before sending the result.
    $batch->check($db,$last+1);
    $before=$history();
    $expected=['state'=>'confirmed','receipt'=>['run'=>$fixture[3],'step'=>$last,'result'=>'complete',
        'next_page'=>null,'finished_at'=>fv_cat_status($db)['finished_at']]];
    verify($read($end)===$expected&&$read($end)===$expected&&$keys($end)===1&&$counter()===$start+1
        &&$history()===$before,'Only read the existing final result, no duplicate execution');
    $refuse('not_pending',static fn()=>$work($end,2));
    $wait(10);
    verify($read($end)===['state'=>'expired'],'Expired outcome stays closed');
    $refuse('not_pending',static fn()=>$work($end,2));
    verify($counter()===$start+1&&$keys($end)===1&&$keys($old)===0,'One completion, no resurrection of failed work');
    echo "AS-01 recovery: commit rollback, lost reply, one completion, no retry after confirmation or expiry\n";
}
