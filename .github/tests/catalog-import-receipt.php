<?php
declare(strict_types=1);
// Disposable import history only. No portal action, real identities, payloads or credentials.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('GITHUB_ACTIONS')!=='true')exit(1);
require_once __DIR__.'/catalog-receipt-schema.php';
require_once __DIR__.'/catalog-receipt-retention.php';

// A historical lookup is read-only. Never call start/step or fall back to the current cursor.
// The actor and source scope represent server-side context in this synthetic experiment.
function test_import_lookup(PDO $db,int $actor,array $scope,array $ticket):?array{
    return test_receipt_status($db,$actor,$scope,$ticket)['receipt']??null;
}

function test_import_receipts(PDO $db,PDO $peer,string $dir,array $first,array $second,callable $snapshot,callable $counter):void{
    foreach([$db,$peer] as $c)verify(!$c->inTransaction()&&$c->query('SELECT DATABASE()')->fetchColumn()==='finalvit_test',
        'Only the disposable import database');
    $a=new TestResumeBatch(...$first);$b=new TestResumeBatch(...$second);
    $last=count($a->pages)+1;
    $scope=array_intersect_key($first[2],array_flip(['organization','connector','account']));
    $source=hash('sha256',serialize($scope));
    $start=$counter();
    $drop=[];
    try{
        test_receipt_schema($db,$drop,$source);
        $issue=static fn(TestResumeBatch $batch,string $run,int $step,?string $request=null)=>
            test_receipt_issue($db,$batch,$source,$run,$step,$request??bin2hex(random_bytes(16)));
        $read=static fn(array $ticket)=>test_import_lookup($peer,1,$scope,$ticket);
        $history=static fn()=>[$snapshot(),$db->query('SELECT * FROM ci_import_receipts ORDER BY request_id')->fetchAll(),
            $db->query('SELECT * FROM ci_import_access ORDER BY actor')->fetchAll(),
            $db->query('SELECT * FROM ci_receipt_keys ORDER BY request_hash')->fetchAll()];
        $a->begin($db,$dir);
        $a->advance($db,$dir,0);
        $page=$issue($a,$first[3],1);
        fv_cat_query($db,'SET @ci_receipt=?',[$page['request']]);
        try{$a->advance($db,$dir,1);}finally{$db->exec('SET @ci_receipt=NULL');}
        for($step=2;$step<$last;$step++)$a->advance($db,$dir,$step);
        $db->exec('UPDATE ci_receipt_time SET tick=101 WHERE id=1');
        $final=$issue($a,$first[3],$last);
        $before=$history();
        test_resume_interrupt($db,$dir,[],'commit',$final['request']);
        verify($history()===$before&&$read($final)===null&&$counter()===$start,'No receipt for rollback');
        test_resume_interrupt($db,$dir,[],'after',$final['request']); // Worker exits without returning its successful result.
        $a->check($peer,$last+1);
        $time=fv_cat_status($peer)['finished_at'];
        verify($time!==null&&$counter()===$start+1,'A completed once without acknowledgement');
        $expectedPage=['run'=>$first[3],'step'=>1,'result'=>'products','next_page'=>3,'finished_at'=>null];
        $expectedFinal=['run'=>$first[3],'step'=>$last,'result'=>'complete','next_page'=>null,'finished_at'=>$time];
        $checks=0;
        $recover=static function()use($peer,$history,$read,$page,$final,$expectedPage,$expectedFinal,&$checks):void{
            $before=$history();
            verify($read($final)===$expectedFinal&&$read($page)===$expectedPage&&$read($final)===$expectedFinal,
                'Retrieve only the exact old outcomes, independently of the current run');
            verify($history()===$before,'Lookup cannot change the active data, cursor, stage, receipts or grants');
            $checks++;
        };

        $b->begin($db,$dir);
        verify(fv_cat_status($peer)['phase']==='products'&&fv_cat_status($peer)['finished_at']===null,
            'The existing status now reports only B');
        $recover();
        // Control only. A blind retry of the old, unbound import_step now writes B page one.
        test_resume_step($db,$dir,$b->pages[0]);
        $b->check($peer,1);
        verify(fv_cat_status($peer)['staged_products']===10,'Blind retry advances the unrelated import');
        echo "AS-01 receipt: current status replaced; blind retry staged B page 1; rollback had no receipt, lost A result recovered\n";
        $recover();
        $result=test_resume_racer($db,$dir,$second,1,'guarded',static function(int $worker)use($db,$recover):void{
            verify((int)fv_cat_query($db,'SELECT IS_USED_LOCK(?)',[TEST_RESUME_LOCK])->fetchColumn()===$worker,
                'B is writing on its own connection');
            $recover();
        });
        verify($result==='products','Reader did not interrupt the writer');
        $b->check($db,2);
        for($step=2;$step<$last;$step++){
            if($step===count($b->pages)-1)$recover();
            $b->advance($db,$dir,$step);
        }
        $db->exec('UPDATE ci_receipt_time SET tick=105 WHERE id=1');
        $pending=$issue($b,$second[3],$last);
        $recover();
        verify($read($pending)===null&&$counter()===$start+1&&test_resume_read($peer,'active')===$a->expected,
            'A confirmation cannot complete B at the same step number');

        $before=$history();
        foreach(['request'=>bin2hex(random_bytes(16)),'run'=>$pending['run'],'step'=>1,'stamp'=>$pending['stamp']] as $key=>$value)
            verify($read([$key=>$value]+$final)===null,'No lookup on mismatched '.$key);
        foreach($scope as $key=>$value)verify(test_import_lookup($peer,1,[$key=>'other']+$scope,$final)===null,
            'No cross-source access: '.$key);
        verify(test_import_lookup($peer,2,$scope,$final)===null&&$history()===$before,'A different authorized actor cannot read A');
        $db->exec('UPDATE ci_import_access SET active=0 WHERE actor=1');
        verify($read($final)===null&&$read($page)===null,'Revoked access denies even an old success');
        $db->exec('UPDATE ci_import_access SET active=1 WHERE actor=1');
        verify($history()===$before,'Access test restored and no writes on refusal');
        fv_cat_query($db,'SET @ci_receipt=?',[$pending['request']]);
        try{$b->advance($db,$dir,$last);}finally{$db->exec('SET @ci_receipt=NULL');}
        $b->check($peer,$last+1);
        $recover();
        $expectedB=array_replace($expectedFinal,['run'=>$second[3],'finished_at'=>fv_cat_status($peer)['finished_at']]);
        verify($read($pending)===$expectedB&&$counter()===$start+2&&$checks===6
            &&(int)$db->query('SELECT COUNT(*) FROM ci_import_receipts WHERE result IS NOT NULL')->fetchColumn()===3,
            'Exactly two completions and three distinct historical step receipts');
        echo "AS-01 receipt: $checks read-only checks including open B transaction, 9 refusals, 3 separate receipts, A and B committed once each\n";
        require_once __DIR__.'/catalog-receipt-retention-integration.php';
        test_receipt_retention($db,$peer,$dir,$first,$scope,[$page,$final,$pending],$issue,$history,$counter);
        require_once __DIR__.'/catalog-receipt-recovery-integration.php';
        test_receipt_recovery($db,$peer,$dir,$first,$scope,$history,$counter);
    }finally{
        $db->exec('SET @ci_receipt=NULL,@ci_owner=NULL');
        foreach(array_reverse($drop) as $sql)$db->exec($sql);
    }
}
