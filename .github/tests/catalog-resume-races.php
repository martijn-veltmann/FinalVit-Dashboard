<?php
declare(strict_types=1);
// Two PHP processes, one disposable catalogue. Pause on actual writes, never on a guessed delay.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('GITHUB_ACTIONS')!=='true')exit(1);
require_once __DIR__.'/catalog-resume-racer.php';

function test_resume_races(PDO $db,PDO $peer,string $dir,array $control,array $protected,callable $snapshot,callable $commits):void{
    foreach([$db,$peer] as $c)verify(!$c->inTransaction()&&$c->query('SELECT DATABASE()')->fetchColumn()==='finalvit_test',
        'Only the disposable import database');
    $other=sys_get_temp_dir().'/holomed-resume-'.bin2hex(random_bytes(12));
    if(!mkdir($other,0700))throw new RuntimeException('Independent lock directory');
    $trigger=false;$reactivation=false;
    try{
        $db->exec('CREATE TRIGGER ci_resume_insert AFTER INSERT ON fv_catalog_stage FOR EACH ROW
            UPDATE ci_resume_proof SET inserted_rows=inserted_rows+1 WHERE id=1');
        $trigger=true;
        // Every source in this fixture already exists. Count reactivation independently of phase and timestamps.
        $db->exec('CREATE TRIGGER ci_resume_active AFTER UPDATE ON fv_catalog_records FOR EACH ROW
            UPDATE ci_resume_proof SET activated_rows=activated_rows+1 WHERE id=1 AND OLD.active=0 AND NEW.active=1');
        $reactivation=true;
        $activations=static fn()=>(int)$db->query('SELECT activated_rows FROM ci_resume_proof WHERE id=1')->fetchColumn();
        $inserts=static fn()=>(int)$db->query('SELECT inserted_rows FROM ci_resume_proof WHERE id=1')->fetchColumn();
        $owner=static fn()=>(int)fv_cat_query($db,'SELECT IS_USED_LOCK(?)',[TEST_RESUME_LOCK])->fetchColumn();
        $start=$commits();
        $busy=0;$shared=0;
        $overlap=static function(array $fixture,TestResumeBatch $batch,int $step,string $mode,string $expected)
            use($db,$peer,$dir,$other,$snapshot,$owner,&$busy,&$shared):void{
            $batch->check($db,$step);
            $before=$snapshot();
            $paused=static function(int $worker)use($db,$peer,$dir,$other,$mode,$step,$batch,$snapshot,$before,$owner,&$busy,&$shared):void{
                verify($worker!==(int)$peer->query('SELECT CONNECTION_ID()')->fetchColumn()
                    &&$snapshot()===$before,'An uncommitted write is invisible to the other connections');
                $fetches=0;
                $fetch=static function()use(&$fetches):array{$fetches++;throw new RuntimeException('unexpected_fetch');};
                test_review_refusal('catalog_busy',static fn()=>fv_cat_step($db,$dir,[],$fetch));
                test_review_refusal('catalog_busy',static fn()=>fv_cat_start($peer,$dir));
                verify($fetches===0&&$snapshot()===$before,'Both local attempts refused before fetching or writing');
                $busy++;
                if($mode==='writing'){
                    verify($owner()===0&&fv_cat_start($peer,$other)===fv_cat_status($db),
                        'A different local directory does not share the file lock');
                }else{
                    verify($owner()===$worker,'The writer holds the database lock throughout the real write');
                    test_review_refusal('catalog_busy',static fn()=>$batch->advance($db,$other,$step));
                    test_review_refusal('catalog_busy',static fn()=>$batch->begin($peer,$other));
                    $shared++;
                }
                verify($snapshot()===$before,'Competing requests could not change visible progress');
            };
            $result=test_resume_racer($db,$dir,$fixture,$step,$mode,$paused);
            verify($result===$expected,'Expected '.$expected.' at step '.$step.', got '.$result);
            if($mode==='rollback'){
                // Wait for server-side connection teardown, not an arbitrary sleep.
                verify((int)fv_cat_query($peer,'SELECT GET_LOCK(?,5)',[TEST_RESUME_LOCK])->fetchColumn()===1
                    &&(int)fv_cat_query($peer,'SELECT RELEASE_LOCK(?)',[TEST_RESUME_LOCK])->fetchColumn()===1,
                    'The surviving session can acquire the abandoned lock');
                verify($snapshot()===$before,'Interrupted transaction has no visible writes or counter increments');
            }
            verify($owner()===0,'No abandoned session lock');
            $batch->check($db,$step+($mode==='rollback'?0:1));
        };

        // Plain import_step has no expected position. The second caller can advance a different step.
        $a=new TestResumeBatch(...$control);
        $a->begin($db,$dir);
        $a->advance($db,$dir,0);
        $overlap($control,$a,1,'writing','products');
        $asked=[];
        $status=fv_cat_step($peer,$dir,[],static function(array $keys,?int $parent,int $page)use($a,&$asked):array{
            $asked[]=[$keys,$parent,$page];
            return $a->pages[2][2];
        });
        verify($asked===[[[],null,3]]&&$status['staged_products']===30,'A late unbound retry requested page three');
        $a->check($db,3);
        $scan=count($a->pages);
        $commit=$scan+1;
        for($step=3;$step<$scan-1;$step++)$a->advance($db,$dir,$step);
        $overlap($control,$a,$scan-1,'writing','variations');
        $result=test_resume_racer($db,$dir,$control,$scan,'delayed',static function()use($db,$dir,$commits,$start):void{
            verify(test_resume_step($db,$dir,[])['phase']==='commit'&&$commits()===$start,'First scan only prepares commit');
        });
        verify($result==='complete'&&$commits()===$start+1&&$inserts()===256&&$activations()===256,
            'Delayed scan actually committed A');
        $a->check($db,$commit+1);
        echo "AS-01 overlap: shared file lock refused active rivals; a late retry fetched page 3 and a delayed final scan committed A\n";

        // Positive control only. Bypass the step dispatcher once to prove that even identical writes are observable.
        fv_cat_commit($peer);
        $a->check($db,$commit+1);
        $doneA=$commits();
        verify($doneA===$start+2&&$activations()===512&&$inserts()===256,'Detect an intentional duplicate final write');
        echo "AS-01 overlap: intentional duplicate storage detected, 2 completions and 512 reactivations for 256 identical rows\n";

        // A recheck under the shared lock must reject stale work even at the same numeric position.
        $late=static function(array $fixture,int $step,string $reason,callable $change)use($db,$dir,$snapshot,$owner):void{
            $after=null;
            $result=test_resume_racer($db,$dir,$fixture,$step,'checked',static function()use($change,$snapshot,&$after):void{
                $change();
                $after=$snapshot();
            });
            verify($result===$reason&&$after!==null&&$snapshot()===$after&&$owner()===0,
                'Late request refused with no writes: '.$reason.', got '.$result);
        };
        $old=$protected;$old[3]='superseded';
        $prior=new TestResumeBatch(...$old);
        $prior->begin($peer,$dir);
        $prior->advance($peer,$dir,0);
        $b=new TestResumeBatch(...$protected);
        $late($old,1,'different_batch',static function()use($peer,$dir,$b):void{
            $failed=fv_cat_step($peer,$dir,[],static fn()=>throw new RuntimeException('woo_network'));
            verify($failed['phase']==='failed'&&$failed['error_code']==='woo_network','Explicitly terminate superseded run');
            $b->begin($peer,$dir);
            $b->advance($peer,$dir,0);
        });
        $base=$inserts()-FV_CAT_PAGE;
        verify($base===256+FV_CAT_PAGE,'Only the first page of the superseded run was written');
        $overlap($protected,$b,1,'guarded','products');
        $late($protected,2,'wrong_position',static fn()=>$b->advance($peer,$other,2));
        for($step=3;$step<$scan-1;$step++)$b->advance($peer,$dir,$step);
        $overlap($protected,$b,$scan-1,'rollback','rollback');
        $b->advance($peer,$other,$scan-1);
        $late($protected,$scan,'wrong_position',static fn()=>$b->advance($peer,$other,$scan));
        verify($commits()===$doneA&&$activations()===512&&$inserts()===$base+256&&test_resume_read($db,'active')===$a->expected,
            'No premature commit and exactly one staged copy of B');
        echo "AS-01 overlap: rechecked run, page and final scan; interrupted variant transaction rolled back and peer resumed\n";

        // Isolated fixture edit between preview and lock. Leave the live catalogue untouched.
        $edit=static function(string $payload)use($peer):void{
            test_resume_shared($peer,static function()use($peer,$payload):void{
                verify(fv_cat_query($peer,'UPDATE fv_catalog_stage SET payload=? WHERE source_id=992020',[$payload])->rowCount()===1,
                    'Exactly one temporary change');
            });
        };
        try{
            $late($protected,$commit,'different_stage',static fn()=>$edit($a->expected[992020][1]));
            verify($commits()===$doneA&&test_resume_read($db,'active')===$a->expected,'Changed stage not published');
        }finally{$edit($b->expected[992020][1]);}
        $overlap($protected,$b,$commit,'rollback','rollback');
        $overlap($protected,$b,$commit,'guarded','complete');
        $done=$snapshot();
        test_review_refusal('wrong_position',static fn()=>$b->advance($peer,$other,$commit));
        verify(test_resume_step($db,$dir,[])['phase']==='complete'&&$snapshot()===$done&&$owner()===0
            &&$inserts()===$base+256&&$commits()===$doneA+1&&$activations()===512+256,
            'One commit and no duplicate writes after replay');
        $b->check($db,$commit+1);
        verify($busy===6&&$shared===4,'All forced overlaps exercised');
        echo "AS-01 overlap: $busy file-lock overlaps, $shared across lock directories; changed stage refused, interrupted commit recovered, B staged 256 rows and committed once\n";
    }finally{
        if($reactivation)$db->exec('DROP TRIGGER ci_resume_active');
        if($trigger)$db->exec('DROP TRIGGER ci_resume_insert');
        if(is_file($other.'/holomed-catalog-import.lock'))unlink($other.'/holomed-catalog-import.lock');
        rmdir($other);
    }
}
