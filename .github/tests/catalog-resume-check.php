<?php
declare(strict_types=1);
// Experiment for the disposable job only. The real importer has no such binding.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('GITHUB_ACTIONS')!=='true')exit(1);

// One staging table and one cursor in this disposable database, even with separate lock directories.
// Only participating test writers take this lock. The portal still uses its own file lock.
const TEST_RESUME_LOCK='finalvit_test:ci:catalog-resume';
function test_resume_shared(PDO $db,callable $fn):mixed{
    verify($db->query('SELECT DATABASE()')->fetchColumn()==='finalvit_test','Disposable resume lock only');
    $result=fv_cat_query($db,'SELECT GET_LOCK(?,0)',[TEST_RESUME_LOCK])->fetchColumn();
    if($result===0||$result==='0')throw new RuntimeException('catalog_busy');
    verify($result===1||$result==='1','Database lock acquired');
    try{return $fn();}
    finally{
        verify((int)fv_cat_query($db,'SELECT RELEASE_LOCK(?)',[TEST_RESUME_LOCK])->fetchColumn()===1,
            'Release fixture lock even after refusal');
    }
}

function test_resume_read(PDO $db,string $where='stage'):array{
    $sql=match($where){
        'stage'=>'SELECT source_id,kind,payload FROM fv_catalog_stage ORDER BY source_id',
        'active'=>'SELECT source_id,kind,payload FROM fv_catalog_records WHERE active=1 ORDER BY source_id'
    };
    $rows=[];
    foreach($db->query($sql) as $row)$rows[(int)$row['source_id']]=[$row['kind'],$row['payload']];
    return $rows;
}

function test_resume_step(PDO $db,string $dir,array $request):array{
    $calls=0;
    $fetch=static function(array $keys,?int $parent,int $page)use($request,&$calls):array{
        verify($keys===[]&&++$calls===1&&$request&&$request[0]===$parent&&$request[1]===$page,'Exact offline request');
        return $request[2];
    };
    $status=fv_cat_step($db,$dir,[],$fetch);
    verify($status['error_code']===null&&$calls===($request?1:0),'One page or a local transition only');
    return $status;
}

// The candidate is a complete, independently preflighted fixture, never a live refetch.
// Keep only a comparison value in MariaDB, with a new run ID for each explicit fresh start.
final class TestResumeBatch{
    public readonly array $pages;
    public readonly array $expected;
    private readonly string $stamp;
    private readonly int $productPages;
    public function __construct(array $input,array $manifest,array $source,string $run){
        $approved=null;
        $result=fv_catalog_preflight($input,$manifest,static function(array $rows)use(&$approved):void{$approved=$rows;});
        if($result['status']!=='ready'||$approved===null)throw new RuntimeException('preflight_refused');
        $this->stamp=hash('sha256',serialize([$run,$source,$manifest,$input]));
        [$pages,$expected]=test_coverage_pages($approved);
        $this->pages=$pages;
        $this->expected=$expected;
        $this->productPages=$pages[0][2]['pages'];
    }
    public function begin(PDO $db,string $dir):void{
        test_resume_shared($db,function()use($db,$dir):void{
            if(!in_array(fv_cat_status($db)['phase'],['complete','failed'],true))throw new RuntimeException('active_import');
            // The fixture trigger binds this exact candidate in the same transaction that resets staging.
            fv_cat_query($db,'SET @ci_resume_stamp=?',[$this->stamp]);
            try{fv_cat_start($db,$dir);}finally{$db->exec('SET @ci_resume_stamp=NULL');}
            $this->check($db,0);
        });
    }
    public function check(PDO $db,int $step):void{
        $stamp=$db->query('SELECT stamp FROM ci_resume_proof WHERE id=1')->fetchColumn();
        if($stamp===false||$stamp===null)throw new RuntimeException('missing_proof');
        if($stamp!==$this->stamp)throw new RuntimeException('different_batch');
        // After the final fetch a separate cursor scan precedes commit.
        $count=count($this->pages);
        $phase=match(true){
            $step<0||$step>$count+2=>throw new RuntimeException('wrong_position'),
            $step<$this->productPages=>'products',$step<=$count=>'variations',
            $step===$count+1=>'commit',default=>'complete'
        };
        $r=$db->query('SELECT * FROM fv_catalog_import WHERE id=1')->fetch(PDO::FETCH_ASSOC);
        $total=$step===0?null:$this->pages[0][2]['total'];
        $parent=$step>$this->productPages?$this->pages[min($count,$step)-1][0]:0;
        if(!$r||$r['phase']!==$phase||$r['error_code']!==null
            ||($r['expected']===null?null:(int)$r['expected'])!==$total
            ||(int)$r['page']!==min($step,$this->productPages)+1||(int)$r['parent_cursor']!==$parent
            ||($r['finished_at']!==null)!==($phase==='complete'))throw new RuntimeException('wrong_position');
        $prefix=[];
        foreach(array_slice($this->pages,0,$step) as [,, $response]){
            foreach($response['rows'] as $item)$prefix[$item['id']]=$this->expected[$item['id']];
        }
        ksort($prefix,SORT_NUMERIC);
        if(test_resume_read($db)!==$prefix)throw new RuntimeException('different_stage');
        if($phase==='complete'&&test_resume_read($db,'active')!==$this->expected)throw new RuntimeException('different_result');
    }
    public function advance(PDO $db,string $dir,int $step):void{
        test_resume_shared($db,function()use($db,$dir,$step):void{
            // Revalidate after acquiring the lock, including a delayed request that passed an earlier check.
            $this->check($db,$step);
            if($step===count($this->pages)+2)throw new RuntimeException('already_complete');
            if($db->query('SELECT reserved_request FROM ci_resume_proof WHERE id=1')->fetchColumn()!==null)
                throw new RuntimeException('reserved_step');
            test_resume_step($db,$dir,$this->pages[$step]??[]);
            $this->check($db,$step+1);
        });
    }
}
