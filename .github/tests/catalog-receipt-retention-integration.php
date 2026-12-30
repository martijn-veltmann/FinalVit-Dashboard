<?php
declare(strict_types=1);
// Synthetic A and B have finished. C repeats A's input under an independent run ID.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('GITHUB_ACTIONS')!=='true')exit(1);

function test_receipt_retention(PDO $db,PDO $peer,string $dir,array $fixture,array $scope,array $tickets,
    callable $issue,callable $history,callable $counter):void{
    [$page,$final,$recent]=$tickets;
    $start=$counter();
    $fixture[3]='receipt-C';
    $current=new TestResumeBatch(...$fixture);
    $last=count($current->pages)+1;
    $tick=static fn(int $tick)=>fv_cat_query($db,'UPDATE ci_receipt_time SET tick=? WHERE id=1',[$tick]);
    $check=static function(array $ticket,string $expected)use($peer,$scope):void{
        $result=test_receipt_status($peer,1,$scope,$ticket);
        if($expected==='confirmed')verify($result['state']===$expected&&$result['receipt']['run']===$ticket['run']
            &&$result['receipt']['step']===$ticket['step'],'Confirmed receipt for the exact run and step');
        else verify($result===['state'=>$expected]&&test_import_lookup($peer,1,$scope,$ticket)===null,
            'No receipt details or fallback for '.$expected);
    };
    $advance=static function(array $ticket)use($db,$dir,$current):void{
        fv_cat_query($db,'SET @ci_receipt=?',[$ticket['request']]);
        try{$current->advance($db,$dir,$ticket['step']);}finally{$db->exec('SET @ci_receipt=NULL');}
    };
    // Compare the entire fixture against the exact allowed change. No cursor, key or other table may move.
    $clean=static function(array $expected,int $limit=10,bool $preview=false)use($history,$db,$scope):void{
        $before=$history();
        $ids=test_receipt_cleanup($db,3,$scope,$limit,$preview);
        verify($ids===$expected,'Expected exactly the eligible receipt IDs in expiry order');
        if(!$preview)$before[1]=array_values(array_filter($before[1],static fn($r)=>!in_array($r['request_id'],$ids,true)));
        verify($history()===$before,'Cleanup only changed the selected historical details');
    };
    $current->begin($db,$dir);
    $first=$issue($current,$fixture[3],0);
    $check($first,'pending');
    $advance($first);
    $current->check($peer,1);
    // Expired but out of scope. Give it independently verifiable completion evidence.
    $foreign=bin2hex(random_bytes(16));
    $stamp=hash('sha256','foreign-fixture');
    fv_cat_query($db,"INSERT INTO ci_import_receipts
        (request_id,actor,source_key,run_id,step_no,stamp,old_phase,old_page,old_parent,result,finished_at,confirmed_tick,expires_tick)
        VALUES(?,2,?,'foreign',28,?,'commit',27,992020,'complete','2026-01-01 00:00:00',80,90)",
        [$foreign,hash('sha256','another-account'),$stamp]);
    fv_cat_query($db,'INSERT INTO ci_receipt_keys VALUES(?,?,28,1)',[hash('sha256',$foreign),$stamp]);
    $tick(109);
    $before=$history();
    $check([],'unknown');
    $check(['request'=>bin2hex(random_bytes(16))]+$page,'unknown');
    $check(['step'=>'1']+$page,'unknown');
    $check($page,'confirmed');
    $check($final,'confirmed');
    verify($history()===$before,'Missing or invalid confirmation never advances C');
    $clean([]);
    // Force a stale read view and prove that the lookup does not adopt it.
    $peer->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $peer->beginTransaction();
    try{
        $view=static fn()=>$peer->query('SELECT t.tick,a.active FROM ci_receipt_time t
            JOIN ci_import_access a ON a.actor=1 WHERE t.id=1')->fetch(PDO::FETCH_NUM);
        verify(array_map('intval',$view())===[109,1],'Snapshot before expiry');
        $tick(110);
        $db->exec('UPDATE ci_import_access SET active=0 WHERE actor=1');
        verify(array_map('intval',$view())===[109,1],'Old snapshot still shows old clock and access');
        $check($page,'unknown');
        $check($final,'unknown');
        verify($peer->inTransaction(),'Refusal leaves the caller transaction intact');
    }finally{$peer->rollBack();}
    $check($final,'unknown');
    test_review_refusal('issue_denied',static fn()=>$issue($current,$fixture[3],1));
    $db->exec('UPDATE ci_import_access SET active=1 WHERE actor=1');
    verify($history()===$before,'No registration after withdrawal');
    $check($page,'expired'); // An intermediate page never had a finished_at.
    $check($final,'confirmed');
    $clean([$page['request']],10,true);
    $tick(111);
    $check($page,'expired');
    $check($final,'expired');
    $check($recent,'confirmed');
    verify(test_receipt_status($peer,2,$scope,$final)===['state'=>'unknown'],'Expired receipt hidden from another actor');
    $clean([$page['request'],$final['request']],10,true);
    $finished=fv_cat_query($db,'SELECT finished_at FROM ci_import_receipts WHERE request_id=?',[$final['request']])->fetchColumn();
    fv_cat_query($db,'UPDATE ci_import_receipts SET finished_at=NULL WHERE request_id=?',[$final['request']]);
    $check($final,'unknown');
    $clean([$page['request']],10,true);
    fv_cat_query($db,'UPDATE ci_import_receipts SET finished_at=? WHERE request_id=?',[$finished,$final['request']]);
    echo "AS-01 retention: stale snapshot declined, revoked reader blocked, inconsistent final preserved\n";
    echo "AS-01 retention: missing and malformed requests unknown, page and final expired at independent boundaries, no fallback\n";

    $before=$history();
    test_review_refusal('cleanup_denied',static fn()=>test_receipt_cleanup($db,1,$scope,1));
    test_review_refusal('cleanup_denied',static fn()=>test_receipt_cleanup($db,3,['account'=>'other']+$scope,1));
    foreach([0,101] as $limit)test_review_refusal('invalid_cleanup',static fn()=>test_receipt_cleanup($db,3,$scope,$limit));
    $db->exec('UPDATE ci_import_access SET active=0 WHERE actor=3');
    test_review_refusal('cleanup_denied',static fn()=>test_receipt_cleanup($db,3,$scope,1));
    $db->exec('UPDATE ci_import_access SET active=1 WHERE actor=3');
    verify($history()===$before,'Read access, wrong source, revoked access and invalid sizes cannot purge history');

    $fail=static function()use($db,$peer,$scope,$page):void{
        $count=static fn(PDO $c)=>(int)fv_cat_query($c,'SELECT COUNT(*) FROM ci_import_receipts WHERE request_id=?',
            [$page['request']])->fetchColumn();
        verify($db->inTransaction()&&$count($db)===0&&$count($peer)===1,'Uncommitted removal stays private');
        test_review_refusal('catalog_busy',static fn()=>test_receipt_cleanup($peer,3,$scope,1));
        throw new RuntimeException('fixture_cleanup_stopped');
    };
    test_review_refusal('fixture_cleanup_stopped',static fn()=>test_receipt_cleanup($db,3,$scope,2,false,$fail));
    verify(!$db->inTransaction()&&$history()===$before,'Interrupted deletion rolled back including the first row');
    $clean([$page['request']],1);
    $check($page,'unknown');
    $check($final,'expired');
    $clean([$final['request']],1);
    $check($final,'unknown');
    $clean([]);
    $before=$history();
    test_review_refusal('consumed_request',static fn()=>$issue($current,$fixture[3],1,$page['request']));
    test_review_refusal('consumed_request',static fn()=>test_receipt_unused($peer,bin2hex(random_bytes(16)),$page['stamp'],1));
    verify($history()===$before&&$counter()===$start,'Deleted receipt does not free either the request ID or its old step');
    echo "AS-01 retention: preview, bounded batches, competing cleanup, interruption and retry checked; both replay keys retained\n";

    $pending=$issue($current,$fixture[3],1);
    $tick(115);
    $check($first,'expired');
    $check($pending,'pending');
    $check($recent,'expired');
    $clean([$recent['request']],10,true);
    $advance($pending);
    $before=$history();
    $phase=test_resume_racer($db,$dir,$fixture,2,'guarded',
        static function(int $worker)use($db,$peer,$history,$before,$scope):void{
            verify((int)fv_cat_query($db,'SELECT IS_USED_LOCK(?)',[TEST_RESUME_LOCK])->fetchColumn()===$worker,
                'Writer holds shared lock');
            test_review_refusal('catalog_busy',static fn()=>test_receipt_cleanup($peer,3,$scope,10));
            verify($history()===$before,'No cleanup during an open page write');
        });
    verify($phase==='products','C completed its page after the refused cleanup');
    $current->check($db,3);
    $clean([$recent['request']]);
    $clean([]);
    $check($recent,'unknown');
    $check($first,'expired');
    $check($pending,'confirmed');
    for($step=3;$step<$last;$step++)$current->advance($peer,$dir,$step);
    $end=$issue($current,$fixture[3],$last);
    $clean([]);
    $check($end,'pending');
    $advance($end);
    $current->check($peer,$last+1);
    $clean([$first['request']]); // Only now can the expired page of C be removed.
    $clean([]);
    $check($first,'unknown');
    $check($pending,'confirmed');
    $check($end,'confirmed');
    verify($counter()===$start+1&&(int)$db->query('SELECT COUNT(*) FROM ci_import_receipts')->fetchColumn()===3
        &&(int)fv_cat_query($db,'SELECT COUNT(*) FROM ci_import_receipts WHERE request_id=?',[$foreign])->fetchColumn()===1,
        'Only the foreign fixture and two valid outcomes remain, with one full C commit');
    echo "AS-01 retention: refused during real write, 4 expired details removed, 2 valid and 1 foreign retained, C committed once\n";
}
