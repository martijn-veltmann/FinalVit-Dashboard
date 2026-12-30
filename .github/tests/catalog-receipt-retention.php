<?php
declare(strict_types=1);
// Only the synthetic AS-01 history. A negative lookup never calls the importer.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('GITHUB_ACTIONS')!=='true')exit(1);

function test_receipt_status(PDO $db,int $actor,array $scope,array $ticket):array{
    $unknown=['state'=>'unknown'];
    // A caller's earlier repeatable-read snapshot may predate expiry or revocation.
    if($db->inTransaction())return $unknown;
    foreach(['request'=>'/^[a-f0-9]{32}$/D','stamp'=>'/^[a-f0-9]{64}$/D','run'=>'/^[a-zA-Z0-9-]{1,40}$/D'] as $field=>$pattern)
        if(!is_string($ticket[$field]??null)||!preg_match($pattern,$ticket[$field]))return $unknown;
    if(!is_int($ticket['step']??null)||$ticket['step']<0)return $unknown;
    $db->exec('START TRANSACTION READ ONLY');
    try{
        $r=fv_cat_query($db,'SELECT r.run_id,r.step_no,r.result,r.next_page,r.finished_at,r.confirmed_tick,r.expires_tick,
            t.tick,k.closed
        FROM ci_import_receipts r JOIN ci_import_access a ON a.actor=r.actor AND a.source_key=r.source_key
        JOIN ci_receipt_time t ON t.id=1
        LEFT JOIN ci_receipt_keys k ON k.stamp=r.stamp AND k.step_no=r.step_no AND k.request_hash=SHA2(r.request_id,256)
        WHERE a.active=1 AND a.actor=? AND a.source_key=? AND r.request_id=? AND r.run_id=?
        AND r.step_no=? AND r.stamp=?',
        [$actor,hash('sha256',serialize($scope)),$ticket['request'],$ticket['run'],$ticket['step'],$ticket['stamp']])
            ->fetch(PDO::FETCH_ASSOC);
    }finally{$db->exec('ROLLBACK');}
    if(!$r)return $unknown;
    if($r['result']===null)return $r['closed']===null&&$r['confirmed_tick']===null&&$r['expires_tick']===null
        ?['state'=>'pending']:$unknown;
    $complete=$r['result']==='complete';
    if(!in_array($r['result'],['products','variations','commit','complete'],true)
        ||$r['closed']===null||(int)$r['closed']!==(int)$complete||($r['finished_at']!==null)!==$complete
        ||$r['confirmed_tick']===null||$r['expires_tick']===null||(int)$r['confirmed_tick']>(int)$r['tick']
        ||(int)$r['expires_tick']<=(int)$r['confirmed_tick'])return $unknown;
    if((int)$r['tick']>=(int)$r['expires_tick'])return ['state'=>'expired'];
    return ['state'=>'confirmed','receipt'=>['run'=>$r['run_id'],'step'=>(int)$r['step_no'],'result'=>$r['result'],
        'next_page'=>$r['next_page']===null?null:(int)$r['next_page'],'finished_at'=>$r['finished_at']]];
}

// Keep the used request and step distinct from the details that expire.
function test_receipt_unused(PDO $db,string $request,string $stamp,int $step):void{
    if(fv_cat_query($db,'SELECT 1 FROM ci_receipt_keys WHERE request_hash=? OR (stamp=? AND step_no=?) LIMIT 1',
        [hash('sha256',$request),$stamp,$step])->fetchColumn())throw new RuntimeException('consumed_request');
}

function test_receipt_issue(PDO $db,TestResumeBatch $batch,string $source,string $run,int $step,string $request,
    bool $recoverable=false):array{
    return test_resume_shared($db,static function()use($db,$batch,$source,$run,$step,$request,$recoverable):array{
        $batch->check($db,$step);
        $stamp=$db->query('SELECT stamp FROM ci_resume_proof WHERE id=1')->fetchColumn();
        test_receipt_unused($db,$request,$stamp,$step);
        $saved=fv_cat_query($db,'INSERT INTO ci_import_receipts
            (request_id,actor,source_key,run_id,step_no,stamp,old_phase,old_page,old_parent,generation,recover_after)
            SELECT ?,a.actor,a.source_key,?,?,?,i.phase,i.page,i.parent_cursor,IF(?,0,NULL),IF(?,t.tick+3,NULL)
            FROM fv_catalog_import i JOIN ci_receipt_time t ON t.id=i.id
            JOIN ci_import_access a ON a.actor=1 AND a.source_key=? AND a.active=1 WHERE i.id=1',
            [$request,$run,$step,$stamp,(int)$recoverable,(int)$recoverable,$source]);
        if($saved->rowCount()!==1)throw new RuntimeException('issue_denied');
        return compact('request','run','step','stamp');
    });
}

// One bounded transaction per call. Recheck access, clock, active run and completion evidence every time.
function test_receipt_cleanup(PDO $db,int $actor,array $scope,int $limit,bool $preview=false,?callable $afterDelete=null):array{
    if($limit<1||$limit>100||$db->inTransaction())throw new RuntimeException('invalid_cleanup');
    return test_resume_shared($db,static function()use($db,$actor,$scope,$limit,$preview,$afterDelete):array{
        $source=hash('sha256',serialize($scope));
        $db->beginTransaction();
        try{
            if(!fv_cat_query($db,'SELECT 1 FROM ci_import_access
                WHERE actor=? AND source_key=? AND active=1 AND can_clean=1 FOR UPDATE',[$actor,$source])->fetchColumn())
                throw new RuntimeException('cleanup_denied');
            $run=$db->query('SELECT p.stamp,i.phase,t.tick FROM ci_resume_proof p
                JOIN fv_catalog_import i ON i.id=p.id JOIN ci_receipt_time t ON t.id=p.id WHERE p.id=1 FOR UPDATE')->fetch();
            if(!$run||!is_string($run['stamp'])||!preg_match('/^[a-f0-9]{64}$/D',$run['stamp'])
                ||!in_array($run['phase'],['products','variations','commit','complete'],true))
                throw new RuntimeException('cleanup_unverified');
            $eligible=fv_cat_query($db,"SELECT r.request_id FROM ci_import_receipts r
                JOIN ci_receipt_keys k ON k.stamp=r.stamp AND k.step_no=r.step_no AND k.request_hash=SHA2(r.request_id,256)
                WHERE r.source_key=? AND r.expires_tick>r.confirmed_tick AND r.expires_tick<=?
                AND ((r.result='complete' AND k.closed=1 AND r.finished_at IS NOT NULL)
                    OR (r.result IN ('products','variations','commit') AND k.closed=0 AND r.finished_at IS NULL))
                AND (r.stamp<>? OR ?='complete')
                AND EXISTS (SELECT 1 FROM ci_receipt_keys done WHERE done.stamp=r.stamp AND done.closed=1)
                ORDER BY r.expires_tick,r.request_id LIMIT $limit FOR UPDATE",
                [$source,(int)$run['tick'],$run['stamp'],$run['phase']])->fetchAll(PDO::FETCH_COLUMN);
            if(!$preview){
                foreach($eligible as $id){
                    $deleted=fv_cat_query($db,'DELETE FROM ci_import_receipts WHERE request_id=? AND source_key=?',[$id,$source]);
                    verify($deleted->rowCount()===1,'Only a locked receipt can be removed');
                    if($afterDelete!==null)$afterDelete();
                }
            }
            $db->commit();
            return $eligible;
        }catch(Throwable $e){
            if($db->inTransaction())$db->rollBack();
            throw $e;
        }
    });
}
