<?php
declare(strict_types=1);
// Only synthetic data in the last disposable import test. No shop traffic or live decisions.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('GITHUB_ACTIONS')!=='true')exit(1);
require_once __DIR__.'/catalog-resume-check.php';
require_once __DIR__.'/catalog-resume-failures.php';
require_once __DIR__.'/catalog-resume-interrupt.php';

function test_resume_import(PDO $db,PDO $peer,array $valid,array $manifest,callable $state,callable $restore):void{
    foreach([$db,$peer] as $connection)verify(!$connection->inTransaction()
        &&$connection->query('SELECT DATABASE()')->fetchColumn()==='finalvit_test','Disposable resume database only');
    $dir=sys_get_temp_dir().'/holomed-resume-'.bin2hex(random_bytes(12));
    $scope=['organization'=>'fixture-org','connector'=>'woocommerce','account'=>'fixture-shop','revision'=>'v1'];
    $make=static fn(array $rows)=>new TestResumeBatch(array_values($rows),$manifest,$scope,'run-1');
    $valid[992020][1]['name']='Family A';
    $valid[994248][1]['name']='Last A';
    $changed=$valid;
    $changed[992020][1]['name']='Family B'; // Already read on product page 1.
    $changed[994248][1]['name']='Last B';  // Not yet read, on product page 26.
    $changed[992023][1]['meta_data'][0]['value']='47';
    $a=$make($valid);$b=$make($changed);
    $mix=$changed;$mix[992020]=$valid[992020];
    $hybrid=$make($mix); // Even this combination passes an ordinary field check.
    $control=$state();
    $original=test_resume_read($db,'active');
    $startStage=test_resume_read($db);
    $table=false;$trigger=false;
    if(!mkdir($dir,0700))throw new RuntimeException('Resume fixture directory');
    try{
        test_resume_failures($db,$peer,$dir,$a->pages,$state);
        // Control: new connection, same total and IDs, different source. No extra version check.
        test_resume_step($peer,$dir,$a->pages[0]);
        $pending=fv_cat_status($db);
        verify($pending['staged_products']===10&&fv_cat_start($db,$dir)===$pending,'Start reuses a pending import');
        foreach(array_slice($b->pages,1) as $page)test_resume_step($db,$dir,$page);
        verify(test_resume_step($db,$dir,[])['phase']==='commit'&&$state()===$control,'No partial catalogue published');
        verify(test_resume_step($db,$dir,[])['phase']==='complete','Existing importer accepted the control');
        $actual=test_resume_read($peer,'active');
        verify($actual===$hybrid->expected&&$actual!==$a->expected&&$actual!==$b->expected,
            'Demonstrate the risk: page one from A, last page and variant volume from B');
        echo "AS-01 resume: unguarded control combined A and B despite identical counts and IDs; all 256 rows compared\n";
        $restore();
        verify(test_resume_read($db,'active')===$original,'Remove the mixed control before the protected trial');

        // One fixture row bound at start. The commit counter is transactional, including in child processes.
        $db->exec('CREATE TABLE ci_resume_proof (id INT PRIMARY KEY,stamp CHAR(64) NULL,commits INT NOT NULL,
            reserved_request CHAR(32) NULL,inserted_rows INT NOT NULL DEFAULT 0,activated_rows INT NOT NULL DEFAULT 0) ENGINE=InnoDB');
        $table=true;
        $db->exec('INSERT INTO ci_resume_proof(id,stamp,commits) VALUES(1,NULL,0)');
        $db->exec("CREATE TRIGGER ci_resume_mark AFTER UPDATE ON fv_catalog_import FOR EACH ROW
            UPDATE ci_resume_proof SET
            reserved_request=IF(NEW.phase='products' AND NEW.page=1 AND NEW.expected IS NULL,NULL,reserved_request),
            stamp=IF(NEW.phase='products' AND NEW.page=1 AND NEW.expected IS NULL,@ci_resume_stamp,stamp),
            commits=commits+IF(NEW.phase='complete',1,0) WHERE id=1");
        $trigger=true;
        $counter=static fn()=>(int)$db->query('SELECT commits FROM ci_resume_proof WHERE id=1')->fetchColumn();
        $snapshot=static fn()=>[$state(),test_resume_read($db),$db->query('SELECT * FROM fv_catalog_import')->fetchAll(),
            $db->query('SELECT * FROM ci_resume_proof')->fetchAll()];
        $blocked=0;
        $reject=static function(string $why,callable $try)use($snapshot,&$blocked):void{
            $before=$snapshot();
            test_review_refusal($why,$try);
            verify($snapshot()===$before,'Refusal preserves active catalogue, stage, cursor and proof: '.$why);
            $blocked++;
        };
        $baseline=$state();
        $a->begin($peer,$dir);
        $a->advance($peer,$dir,0); // Deliberately discard the response and switch connections.
        $reject('wrong_position',static fn()=>$a->advance($db,$dir,0));
        $reject('active_import',static fn()=>$b->begin($db,$dir));
        $reject('different_batch',static fn()=>$b->advance($db,$dir,1));
        foreach([992020,994248,992023] as $id){
            $single=$valid;$single[$id]=$changed[$id];
            $candidate=$make($single);
            $reject('different_batch',static fn()=>$candidate->advance($db,$dir,1));
        }
        $whitespace=$valid;$whitespace[994248][1]['sku'].=' ';
        $same=$make($whitespace);
        verify($same->expected===$a->expected,'Raw-only change disappears in normalized rows');
        $reject('different_batch',static fn()=>$same->advance($db,$dir,1));
        foreach(['organization','connector','account','revision'] as $key){
            $other=$scope;$other[$key]='changed';
            $different=new TestResumeBatch(array_values($valid),$manifest,$other,'run-1');
            $reject('different_batch',static fn()=>$different->advance($db,$dir,1));
        }
        $rules=$manifest;$rules[994248]['group']='another-group';
        $different=new TestResumeBatch(array_values($valid),$rules,$scope,'run-1');
        $reject('different_batch',static fn()=>$different->advance($db,$dir,1));
        $reordered=$make(array_reverse($valid,true));
        $reject('different_batch',static fn()=>$reordered->advance($db,$dir,1));
        $newRun=new TestResumeBatch(array_values($valid),$manifest,$scope,'run-2');
        $reject('different_batch',static fn()=>$newRun->advance($db,$dir,1));

        // Simulate isolated damage without committing the test edits.
        $damage=static function(string $sql,string $why,int $step)use($db,$a,$dir,$reject):void{
            $db->beginTransaction();
            try{
                verify($db->exec($sql)===1,'Exactly one artificial edit');
                $reject($why,static fn()=>$a->advance($db,$dir,$step));
            }finally{if($db->inTransaction())$db->rollBack();}
        };
        $damage('UPDATE ci_resume_proof SET stamp=NULL WHERE id=1','missing_proof',1);
        $damage('UPDATE fv_catalog_import SET page=3 WHERE id=1','wrong_position',1);
        $damage('DELETE FROM fv_catalog_stage WHERE source_id=992020','different_stage',1);

        // Terminate a separate PHP worker in an actual transaction. Resume from the committed prefix.
        $again=$make($valid);
        $last=count($again->pages);
        for($step=1;$step<=$last+1;$step++){
            if(in_array($step,[1,26,$last+1],true)){
                $again->check($db,$step);
                $before=$snapshot();
                test_resume_interrupt($db,$dir,$again->pages[$step]??[],$step===$last+1?'commit':'page');
                verify($snapshot()===$before&&$state()===$baseline&&$counter()===0,'Worker rollback at boundary '.$step);
                verify(fv_cat_start($peer,$dir)===fv_cat_status($db)&&$snapshot()===$before,'Reopen without clearing progress');
            }
            if($step===$last+1)break;
            $again->advance($step%2?$db:$peer,$dir,$step);
        }
        $reject('different_batch',static fn()=>$b->advance($peer,$dir,$last+1));
        $damage("UPDATE fv_catalog_stage SET payload=JSON_SET(payload,'$.name','Changed') WHERE source_id=992020",
            'different_stage',$last+1);
        $damage('UPDATE fv_catalog_import SET parent_cursor=0 WHERE id=1','wrong_position',$last+1);
        $again->check($peer,$last+1);
        test_resume_interrupt($db,$dir,[],'after');
        $again->check($peer,$last+2);
        $done=$snapshot();
        verify($counter()===1&&test_resume_step($peer,$dir,[])['phase']==='complete'&&$snapshot()===$done,
            'Lost acknowledgement and replay after completion do not repeat the commit');
        $reject('already_complete',static fn()=>$again->advance($peer,$dir,$last+2));
        echo "AS-01 resume: product page, variant page and commit interruptions rolled back; recovered A exactly once after lost reply\n";

        // Start another run, interrupt it and reject B. Only an explicit fresh start after failure accepts B.
        $newRun->begin($peer,$dir);
        $newRun->advance($peer,$dir,0);
        $reject('different_batch',static fn()=>$a->advance($db,$dir,1));
        $reject('different_batch',static fn()=>$b->advance($db,$dir,1));
        $failed=fv_cat_step($db,$dir,[],static fn()=>throw new RuntimeException('woo_network'));
        verify($failed['phase']==='failed'&&$failed['error_code']==='woo_network'&&test_resume_read($db,'active')===$a->expected,
            'A remains active during a failed new import');
        $fresh=new TestResumeBatch(array_values($changed),$manifest,['revision'=>'v2']+$scope,'run-3');
        $fresh->begin($db,$dir);
        for($step=0;$step<=$last+1;$step++)$fresh->advance($peer,$dir,$step);
        verify($counter()===2&&test_resume_read($db,'active')===$b->expected,'Exactly one complete B and no stale rows');
        echo "AS-01 resume: $blocked rejected attempts preserved state; full B accepted once from page 1; both batches verified row for row\n";
        require_once __DIR__.'/catalog-resume-races.php';
        test_resume_races($db,$peer,$dir,[array_values($valid),$manifest,$scope,'control'],
            [array_values($changed),$manifest,['revision'=>'v2']+$scope,'protected'],$snapshot,$counter);
        require_once __DIR__.'/catalog-import-receipt.php';
        test_import_receipts($db,$peer,$dir,[array_values($valid),$manifest,$scope,'receipt-A'],
            [array_values($changed),$manifest,['revision'=>'v2']+$scope,'receipt-B'],$snapshot,$counter);
    }finally{
        if($trigger)$db->exec('DROP TRIGGER ci_resume_mark');
        if($table)$db->exec('DROP TABLE ci_resume_proof');
        if(is_file($dir.'/holomed-catalog-import.lock'))unlink($dir.'/holomed-catalog-import.lock');
        rmdir($dir);
        $restore();
    }
    $end=$state();
    foreach(['stock','native_drafts','native_history','native_unit_selectors','grant','sessions','lifecycle_history'] as $key)
        verify($end[$key]===$control[$key],'Resume preserved '.$key);
    verify(test_resume_read($db,'active')===$original&&test_resume_read($db)===$startStage
        &&fv_cat_status($db)['phase']==='complete','Restore original active rows and staging');
    echo "AS-01 resume: original stage and active data restored; stock, drafts, history, grants and sessions intact\n";
}
