<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);
require_once __DIR__.'/../../portal-notifications.php';
function test_notifications(PDO $db,array $actor):void{
    fv_notice_schema($db);
    $db->prepare("INSERT INTO fv_users(email,name,password_hash,role,must_change) VALUES(?,?,?,'member',0)")->execute(['notice-fixture@example.test','Notification fixture',password_hash('fixture-notification-password',PASSWORD_DEFAULT)]);
    $memberId=(int)$db->lastInsertId();$member=['id'=>$memberId,'role'=>'member','must_change'=>0];
    $now='2026-12-23 09:00:00';$after='2026-12-23 10:00:00';$count=0;
    $condition=['signature'=>hash('sha256','fixture-unit-a|central|20'),'count'=>1,'names'=>['Fixture supplement']];
    $conditions=['low_stock'=>$condition,'exact_due'=>['signature'=>hash('sha256',''),'as_of'=>null]];
    $events=[['id'=>hash('sha256','old-import'),'type'=>'exact_import','at'=>'2026-12-23 08:00:00','kind'=>'free','count'=>3,'skipped'=>0,'as_of'=>'2026-12-23 07:00:00']];
    $source=static function(PDO $db,array $subs)use(&$count,&$conditions,&$events):array{$count++;return ['conditions'=>$conditions,'events'=>$events];};
    $run=static fn(array $u,array $input,string $time='2026-12-23 09:00:00')=>fv_notice_dispatch($db,$u,$input,$source,$time);
    $r=$run($actor,['action'=>'refresh']);verify(!$r['configured']&&$r['types']===[]&&$r['unread']===0&&$count===0,'New user opt-in only, no source reads');
    $r=$run($actor,['action'=>'save','types'=>['low_stock','exact_import']]);
    verify($r['configured']&&$r['unread']===1&&count($r['items'])===1,'Only chosen type; old imports do not notify');
    $first=$r['items'][0]['id'];
    $r=$run($actor,['action'=>'read','id'=>$first]);verify($r['unread']===0&&$r['items'][0]['read'],'Read receipt saved');
    $r=$run($actor,['action'=>'refresh'],$after);verify($r['unread']===0&&$r['items'][0]['id']===$first,'Same condition does not repeat');
    $r=$run($member,['action'=>'refresh']);verify(!$r['configured']&&$r['unread']===0,'Other user starts without notification choices');
    $r=$run($member,['action'=>'save','types'=>['low_stock']]);
    verify($r['unread']===1&&$r['items'][0]['id']!==$first,'Other user has own receipt and event episode');
    $denied=false;try{$run($member,['action'=>'read','id'=>$first]);}catch(InvalidArgumentException $e){$denied=true;}verify($denied,'Cannot acknowledge another user condition');
    $events[]=['id'=>hash('sha256','new-import'),'type'=>'exact_import','at'=>$after,'kind'=>'physical','count'=>9,'skipped'=>2,'as_of'=>$now];
    $r=$run($actor,['action'=>'refresh'],$after);verify($r['unread']===1&&count($r['items'])===2,'New actual import visible to subscriber');
    $r=$run($member,['action'=>'refresh'],$after);verify(count($r['items'])===1&&$r['items'][0]['type']==='low_stock','Unsubscribed event not received');
    unset($conditions['low_stock']);$r=$run($actor,['action'=>'refresh'],$after);verify(count($r['items'])===1,'Resolved warning disappears');
    $conditions['low_stock']=$condition;$r=$run($actor,['action'=>'refresh'],$after);verify($r['unread']===2&&$r['items'][0]['id']!==$first,'Resolved condition can reappear as new');
    $r=$run($actor,['action'=>'read_all'],$after);verify($r['unread']===0,'Mark all read');
    $r=fv_notice_dispatch($db,$actor,['action'=>'refresh'],static function(){throw new RuntimeException('fixture outage');},$after);
    verify(!$r['available'],'Source failure not reported as healthy empty inbox');
    $r=$run($actor,['action'=>'refresh'],$after);verify($r['unread']===0,'Read state survives source outage');
    $denied=false;try{$run($member,['action'=>'save','types'=>['exact_due'],'user_id'=>$actor['id']]);}catch(InvalidArgumentException $e){$denied=true;}verify($denied,'No caller-supplied user id');
    $denied=false;try{$run($member,['action'=>'save','types'=>['orders']]);}catch(InvalidArgumentException $e){$denied=true;}verify($denied,'Unsupported sources cannot be activated');
    $denied=false;try{fv_notice_admin_summary($db,$member);}catch(RuntimeException $e){$denied=true;}verify($denied,'Admin overview access protected');
    $summary=fv_notice_admin_summary($db,$actor);verify($summary[$memberId]['types']===['low_stock']&&array_keys($summary[$memberId])===['configured','types'],'Admin sees preferences only');
    $r=$run($member,['action'=>'save','types'=>[]]);verify($r['configured']&&$r['unread']===0,'Explicit opt-out');
    // Real fixture tables populated by the existing inventory integration test.
    $actual=fv_notice_sources($db,['low_stock'=>'2000-01-01 00:00:00','exact_import'=>'2000-01-01 00:00:00']);
    verify(isset($actual['conditions']['low_stock'])&&$actual['conditions']['low_stock']['count']>=1,'Actual minimum-stock rules used');
    verify(in_array('free',array_column($actual['events'],'kind'),true)&&in_array('physical',array_column($actual['events'],'kind'),true),'Committed physical and free import histories used');
    $db->prepare('DELETE FROM fv_users WHERE id=?')->execute([$memberId]);
    verify(!isset(fv_notice_admin_summary($db,$actor)[$memberId]),'Deleted account notifications cascade');
    echo "Personal notifications: opt-in, real stock/import sources, isolated receipts, rearming, source failure and permissions OK\n";
}
