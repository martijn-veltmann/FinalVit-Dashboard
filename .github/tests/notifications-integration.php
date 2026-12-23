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
    // rc.32: same paid order observed by multiple scans, with independent sound receipts.
    $ts=time();$opt=gmdate('Y-m-d H:i:s',$ts-30);$nowReal=gmdate('Y-m-d H:i:s',$ts);
    $oldState=fv_notice_decode('{"configured":true,"subscriptions":{},"conditions":{},"read":{}}');
    verify($oldState['sound']==='silent'&&$oldState['volume']===60,'Older preferences migrate without enabling sound');
    $r=fv_notice_dispatch($db,$actor,['action'=>'save','types'=>['new_order'],'sound'=>'register','volume'=>75],null,$opt);
    verify($r['types']===['new_order']&&$r['sound']==='register'&&$r['volume']===75&&$r['sound_count']===0&&fv_notice_wants_orders($db,(int)$actor['id']),'Personal order subscription and sound preference');
    $calls=0;$paid=gmdate('Y-m-d\TH:i:s',$ts-10);$oldPaid=gmdate('Y-m-d\TH:i:s',$ts-90);
    $orders=[
        ['id'=>7001,'number'=>'TEST-7001','status'=>'processing','date_paid_gmt'=>$paid,'currency'=>'EUR','total'=>'24.50'],
        ['id'=>7002,'number'=>'TEST-7002','status'=>'completed','date_paid_gmt'=>$oldPaid,'currency'=>'EUR','total'=>'10.00'],
        ['id'=>7003,'status'=>'pending','date_paid_gmt'=>null],
        ['id'=>7004,'status'=>'failed','date_paid_gmt'=>$paid],
        ['id'=>7005,'status'=>'processing','date_paid_gmt'=>null],
    ];
    $http=static function($keys,$id,$q)use(&$calls,$orders){
        $calls++;verify($id===null&&$q['per_page']===100&&isset($q['modified_after'],$q['modified_before'])&&$q['dates_are_gmt']==='true','Read-only bounded modification-window query');
        verify($q['_fields']==='id,number,status,date_paid_gmt,currency,total','No customer information requested');
        return ['data'=>$orders,'total'=>count($orders),'pages'=>1];
    };
    $scan=fv_order_notice_scan($db,fv_private_dir(),$http,['fixture'=>true],$ts);
    verify($scan['status']==='ready'&&$scan['last_success']===$nowReal&&$calls===1,'First order scan complete');
    verify((int)$db->query('SELECT COUNT(*) FROM fv_order_notice_events')->fetchColumn()===2,'Only processing/completed orders with payment date');
    fv_order_notice_scan($db,fv_private_dir(),$http,['fixture'=>true],$ts+20);
    verify($calls===1,'Shared one-minute scan throttle');
    $r=fv_notice_dispatch($db,$actor,['action'=>'refresh','sound_ready'=>false],null,$nowReal);
    verify($r['unread']===1&&$r['sound_count']===0&&$r['items'][0]['reference']==='TEST-7001','New paid event only; no sound claim without browser audio');
    $r=fv_notice_dispatch($db,$actor,['action'=>'refresh','sound_ready'=>true],null,$nowReal);
    verify($r['sound_count']===1&&$r['sound']==='register','First unlocked browser claims cash-register sound');
    $r=fv_notice_dispatch($db,$actor,['action'=>'refresh','sound_ready'=>true],null,$nowReal);
    verify($r['sound_count']===0&&$r['unread']===1,'Second tab or refresh does not replay sound');
    $r=fv_notice_dispatch($db,$member,['action'=>'save','types'=>['new_order'],'sound'=>'bell','volume'=>40],null,$opt);
    verify($r['unread']===1&&$r['sound']==='bell'&&$r['sound_count']===0,'Second user has separate sound preferences');
    $r=fv_notice_dispatch($db,$member,['action'=>'refresh','sound_ready'=>true],null,$nowReal);
    verify($r['sound_count']===1,'Another subscribed user may hear their own sound');
    $r=fv_notice_dispatch($db,$member,['action'=>'read_all'],null,$nowReal);verify($r['unread']===0,'Order read status saved independently');
    $scan=fv_order_notice_scan($db,fv_private_dir(),$http,['fixture'=>true],$ts+60);
    verify($scan['status']==='ready'&&$calls===2&&(int)$db->query('SELECT COUNT(*) FROM fv_order_notice_events')->fetchColumn()===2,'Overlapping scans deduplicate order IDs');
    $complete=$scan['last_success'];
    $bad=static function(){return ['data'=>[],'total'=>2,'pages'=>1];};
    $scan=fv_order_notice_scan($db,fv_private_dir(),$bad,['fixture'=>true],$ts+120);
    verify($scan['status']==='incomplete'&&$scan['last_success']===$complete&&(int)$db->query('SELECT COUNT(*) FROM fv_order_notice_events')->fetchColumn()===2,'Incomplete scan preserves prior cutoff and events');
    $bad=static function(){throw new RuntimeException('fixture outage');};
    $scan=fv_order_notice_scan($db,fv_private_dir(),$bad,['fixture'=>true],$ts+180);
    verify($scan['status']==='error'&&$scan['last_success']===$complete,'Connection error preserves last successful cutoff');
    $r=fv_notice_dispatch($db,$actor,['action'=>'refresh','sound_ready'=>true],null,gmdate('Y-m-d H:i:s',$ts+180));
    verify($r['available']&&$r['order_scan']['status']==='error'&&$r['sound_count']===0&&$r['unread']===1,'Existing notices retained during source error');
    $denied=false;try{fv_notice_dispatch($db,$actor,['action'=>'save','types'=>['new_order'],'sound'=>'other']);}catch(InvalidArgumentException $e){$denied=true;}verify($denied,'Sound allowlist');
    $denied=false;try{fv_notice_dispatch($db,$actor,['action'=>'save','types'=>['new_order'],'volume'=>101]);}catch(InvalidArgumentException $e){$denied=true;}verify($denied,'Volume validation');
    fv_notice_dispatch($db,$member,['action'=>'save','types'=>[]]);verify(!fv_notice_wants_orders($db,$memberId),'Opt-out disables order scanning for this user');
    // Bounded multi-page collection must validate all pages before advancing cutoff.
    $pageCalls=0;$paged=static function($c,$id,$q)use(&$pageCalls,$paid){
        $pageCalls++;
        $rows=[];if($q['page']===1){for($i=1;$i<=100;$i++)$rows[]=['id'=>$i,'status'=>'pending'];}
        else $rows[]=['id'=>101,'status'=>'completed','date_paid_gmt'=>$paid,'number'=>'101'];
        return ['data'=>$rows,'total'=>101,'pages'=>2];
    };
    verify(count(fv_order_notice_collect([], $ts-300,$ts,$paged))===1&&$pageCalls===2,'All pages validated before event commit');

    $db->prepare('DELETE FROM fv_users WHERE id=?')->execute([$memberId]);
    verify(!isset(fv_notice_admin_summary($db,$actor)[$memberId]),'Deleted account notifications cascade');
    echo "Personal notifications: opt-in, real stock/import sources, isolated receipts, rearming, source failure and permissions OK\n";
}
