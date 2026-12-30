<?php
declare(strict_types=1);
// Only the synthetic MariaDB fixture provides these decisions. No portal endpoint.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);

function test_review_subject(array $review):string{
    // One scoped assignment and its reviewed version, shared across sessions, people and answers.
    $grant=$review['access']['grant'];
    return hash('sha256',fv_cat_json([$grant['organization_id'],$grant['connector'],$grant['account_id'],
        $grant['capability'],$review['article']]));
}

function test_review_confirm(PDO $db,int $en,int $nl,array $opened,string $request,string $verdict,
    ?callable $afterInsert=null):array{
    verify(preg_match('/^[a-f0-9]{32}$/D',$request)===1&&in_array($verdict,['approve','reject'],true),
        'Expected a fixture request and decision');
    // Revalidate the actor, grant, current pair and independent assignment even on a retry.
    return test_review_step($db,$en,$nl,$opened,
        static function(PDO $db,array $current)use($request,$verdict,$afterInsert):array{
            $subject=test_review_subject($current);
            $user=$current['access']['user'];
            $binding=hash('sha256',fv_cat_json([$current['access'],$subject,$verdict]));
            // Current reads after the master lock. An ordinary repeatable read could miss a winner.
            $prior=fv_cat_query($db,'SELECT id,binding FROM ci_review_decisions WHERE request_id=? FOR UPDATE',[$request])->fetch();
            if($prior){
                if($prior['binding']!==$binding)throw new RuntimeException('review_request_conflict');
                return ['status'=>'replayed','id'=>(int)$prior['id']];
            }
            if(fv_cat_query($db,'SELECT id FROM ci_review_decisions WHERE subject_key=? FOR UPDATE',[$subject])->fetchColumn())
                throw new RuntimeException('review_decided');

            $article=$current['article'][0];
            fv_cat_query($db,'INSERT INTO ci_review_decisions(subject_key,request_id,binding,user_id,product_id,unit_id,verdict)
                VALUES(?,?,?,?,?,?,?)',[$subject,$request,$binding,$user,$article['product_id'],$article['unit_id'],$verdict]);
            $id=(int)$db->lastInsertId();
            if($afterInsert!==null)$afterInsert();
            return ['status'=>'stored','id'=>$id];
        });
}
