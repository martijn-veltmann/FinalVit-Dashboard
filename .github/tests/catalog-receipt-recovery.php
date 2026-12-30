<?php
declare(strict_types=1);
// Only the synthetic import job. All participating writers share the same MariaDB server.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('GITHUB_ACTIONS')!=='true')exit(1);
require_once __DIR__.'/catalog-receipt-retention.php';

// Call inside the shared catalogue lock. A timeout is never proof of a rollback.
function test_recovery_pending(PDO $db,TestResumeBatch $batch,int $actor,array $scope,array $ticket,int $generation):array{
    if($db->inTransaction()||(int)$db->query('SELECT @@session.autocommit')->fetchColumn()!==1)
        throw new RuntimeException('unsafe_session');
    if(test_receipt_status($db,$actor,$scope,$ticket)!==['state'=>'pending'])
        throw new RuntimeException('not_pending');
    test_receipt_unused($db,$ticket['request'],$ticket['stamp'],$ticket['step']);
    $batch->check($db,$ticket['step']);
    $row=fv_cat_query($db,"SELECT r.generation,r.owner_id,r.recover_after,t.tick,CONNECTION_ID() AS session_id,
        IF(r.owner_session=@ci_assignment,1,0) AS same_session
        FROM ci_import_receipts r JOIN ci_resume_proof p ON p.id=1 AND p.stamp=r.stamp
        JOIN ci_receipt_time t ON t.id=p.id JOIN fv_catalog_import i ON i.id=p.id
        WHERE r.request_id=? AND p.reserved_request=r.request_id
        AND r.old_phase=i.phase AND r.old_page=i.page AND r.old_parent=i.parent_cursor
        AND i.phase IN ('products','variations','commit') AND r.next_page IS NULL AND r.finished_at IS NULL
        AND r.recover_after IS NOT NULL AND r.generation IS NOT NULL
        AND ((r.generation=0 AND r.owner_id IS NULL AND r.owner_session IS NULL)
          OR (r.generation>0 AND r.owner_id IS NOT NULL AND r.owner_session IS NOT NULL))",
        [$ticket['request']])->fetch(PDO::FETCH_ASSOC);
    if(!$row)throw new RuntimeException('unverified_request');
    if((int)$row['generation']!==$generation)throw new RuntimeException('stale_owner');
    return $row;
}

// One connection holds the request lock from takeover until it finishes or disconnects.
// Release the catalogue lock between assignment and work so a delayed worker must revalidate.
function test_recovery_hold(PDO $db,TestResumeBatch $batch,int $actor,array $scope,array $ticket,int $expected,
    callable $work):mixed{
    $lock=null;
    try{
        test_resume_shared($db,static function()use($db,$batch,$actor,$scope,$ticket,$expected,&$lock):void{
            $row=test_recovery_pending($db,$batch,$actor,$scope,$ticket,$expected);
            if((int)$row['tick']<(int)$row['recover_after'])throw new RuntimeException('too_early');
            $name='ci:pending:'.$ticket['request'];
            // GET_LOCK alone permits recursive acquisition by the same connection.
            if((int)fv_cat_query($db,'SELECT IS_FREE_LOCK(?)',[$name])->fetchColumn()!==1
                ||(int)fv_cat_query($db,'SELECT GET_LOCK(?,0)',[$name])->fetchColumn()!==1)
                throw new RuntimeException('owner_active');
            $lock=$name;
            // Connection numbers and lock names can recur after restart. Bind this assignment to the current session.
            $db->exec('SET @ci_assignment=UUID()');
            $claim=fv_cat_query($db,'UPDATE ci_import_receipts r JOIN ci_receipt_time t ON t.id=1
                JOIN ci_import_access a ON a.actor=r.actor AND a.source_key=r.source_key AND a.active=1
                SET r.generation=r.generation+1,r.owner_id=CONNECTION_ID(),r.owner_session=@ci_assignment,r.recover_after=t.tick+3
                WHERE r.request_id=? AND r.generation=? AND r.result IS NULL AND r.recover_after<=t.tick
                AND r.actor=? AND r.source_key=? AND r.run_id=? AND r.step_no=? AND r.stamp=?',
                [$ticket['request'],$expected,$actor,hash('sha256',serialize($scope)),$ticket['run'],$ticket['step'],$ticket['stamp']]);
            if($claim->rowCount()!==1)throw new RuntimeException('claim_refused');
        });
        return $work($expected+1);
    }finally{
        if($lock!==null){
            try{$db->exec('SET @ci_assignment=NULL');}
            finally{verify((int)fv_cat_query($db,'SELECT RELEASE_LOCK(?)',[$lock])->fetchColumn()===1,
                'Release only the current request lock');}
        }
    }
}

function test_recovery_write(PDO $db,string $dir,TestResumeBatch $batch,int $actor,array $scope,array $ticket,
    int $generation):array{
    return test_resume_shared($db,static function()use($db,$dir,$batch,$actor,$scope,$ticket,$generation):array{
        $row=test_recovery_pending($db,$batch,$actor,$scope,$ticket,$generation);
        $holder=fv_cat_query($db,'SELECT IS_USED_LOCK(?)',['ci:pending:'.$ticket['request']])->fetchColumn();
        if((int)$row['same_session']!==1||(int)$row['owner_id']!==(int)$row['session_id']||(int)$holder!==(int)$row['session_id'])
            throw new RuntimeException('owner_absent');
        $step=$ticket['step'];
        fv_cat_query($db,'SET @ci_owner=?,@ci_receipt=?',[$generation,$ticket['request']]);
        try{$status=test_resume_step($db,$dir,$batch->pages[$step]??[]);}
        finally{$db->exec('SET @ci_owner=NULL,@ci_receipt=NULL');}
        $batch->check($db,$step+1);
        verify(test_receipt_status($db,$actor,$scope,$ticket)['state']==='confirmed','Recovery saved the exact outcome');
        return $status;
    });
}
