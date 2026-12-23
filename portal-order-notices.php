<?php
declare(strict_types=1);
require_once __DIR__.'/portal-orders.php';
// One shared, read-only FinalVit scan. Store only order reference, payment timestamp,
// currency and amount, never customer names, addresses, email or payment identifiers.
function fv_order_notice_schema(PDO $db):void{
    $db->exec("CREATE TABLE IF NOT EXISTS fv_order_notice_scan (id TINYINT UNSIGNED PRIMARY KEY, last_attempt DATETIME NULL, last_success DATETIME NULL, status VARCHAR(24) CHARACTER SET ascii NOT NULL) ENGINE=InnoDB");
    $db->exec("CREATE TABLE IF NOT EXISTS fv_order_notice_events (order_id BIGINT UNSIGNED PRIMARY KEY, reference VARCHAR(80) NOT NULL, paid_at DATETIME NOT NULL, detected_at DATETIME NOT NULL, currency CHAR(3) CHARACTER SET ascii NULL, total VARCHAR(32) CHARACTER SET ascii NULL, KEY recent_paid(paid_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function fv_order_notice_status(PDO $db):array{
    $r=$db->query('SELECT last_attempt,last_success,status FROM fv_order_notice_scan WHERE id=1')->fetch(PDO::FETCH_ASSOC);
    return $r?:['last_attempt'=>null,'last_success'=>null,'status'=>'waiting'];
}
function fv_order_notice_collect(array $c,int $after,int $before,callable $http):array{
    $seen=[];$events=[];$expected=null;$pages=null;
    for($page=1;$page<=5;$page++){
        $r=$http($c,null,['context'=>'view','page'=>$page,'per_page'=>100,'status'=>'any','order'=>'asc','orderby'=>'id','dates_are_gmt'=>'true','modified_after'=>gmdate('Y-m-d\TH:i:s',$after),'modified_before'=>gmdate('Y-m-d\TH:i:s',$before),'_fields'=>'id,number,status,date_paid_gmt,currency,total']);
        if(!is_array($r['data']??null)||!array_is_list($r['data'])||count($r['data'])>100||!is_int($r['total']??null)||!is_int($r['pages']??null)||$r['total']<0||$r['pages']<0||$r['pages']!==((int)ceil($r['total']/100)))throw new RuntimeException('order_notice_incomplete');
        if($page===1){$expected=$r['total'];$pages=$r['pages'];if($pages>5)throw new RuntimeException('order_notice_incomplete');}
        if($r['total']!==$expected||$r['pages']!==$pages)throw new RuntimeException('order_notice_incomplete');
        foreach($r['data'] as $o){
            if(!is_array($o)||!is_int($o['id']??null)||$o['id']<1||isset($seen[$o['id']]))throw new RuntimeException('order_notice_incomplete');
            $seen[$o['id']]=true;
            // A cash register announces a real, paid order; not a checkout draft or failed payment.
            if(!in_array($o['status']??null,['processing','completed'],true))continue;
            $paid=fv_order_date($o['date_paid_gmt']??null);
            if(!$paid)continue;
            $ts=strtotime($paid);
            if($ts===false||$ts>$before||$ts<$before-30*86400)continue;
            $events[]=['id'=>$o['id'],'reference'=>fv_order_text($o['number']??$o['id'],80)?:((string)$o['id']),'paid_at'=>gmdate('Y-m-d H:i:s',$ts),'currency'=>is_string($o['currency']??null)&&preg_match('/^[A-Z]{3}$/D',$o['currency'])?$o['currency']:null,'total'=>fv_order_amount($o['total']??null)];
        }
        if($page>=max(1,$pages))break;
    }
    if(count($seen)!==$expected)throw new RuntimeException('order_notice_incomplete');
    return $events;
}
function fv_order_notice_scan(PDO $db,string $dir,?callable $http=null,?array $credentials=null,?int $clock=null):array{
    $now=$clock??time();$stamp=gmdate('Y-m-d H:i:s',$now);
    $last=fv_order_notice_status($db);
    if($last['last_attempt']!==null&&strtotime($last['last_attempt'].' UTC')>$now-60)return $last;
    $path=$dir.'/holomed-order-notices.lock';
    if(is_link($path))throw new RuntimeException('order_notice_lock');
    $lock=@fopen($path,'c+');if(!$lock)throw new RuntimeException('order_notice_lock');
    try{
        if(!chmod($path,0600))throw new RuntimeException('order_notice_lock');
        if(!flock($lock,LOCK_EX|LOCK_NB))return fv_order_notice_status($db);
        $last=fv_order_notice_status($db);
        if($last['last_attempt']!==null&&strtotime($last['last_attempt'].' UTC')>$now-60)return $last;
        $db->prepare("INSERT INTO fv_order_notice_scan(id,last_attempt,status) VALUES(1,?,'checking') ON DUPLICATE KEY UPDATE last_attempt=VALUES(last_attempt),status=VALUES(status)")->execute([$stamp]);
        try{
            $c=$credentials??fv_woo_read($dir);
            if(!$c){$db->exec("UPDATE fv_order_notice_scan SET status='not_connected' WHERE id=1");return fv_order_notice_status($db);}
            // Overlap catches modifications close to page/date boundaries. A gap is
            // resumed from the last successful scan; old history is not replayed.
            $success=$last['last_success']!==null?strtotime($last['last_success'].' UTC'):false;
            $from=max($now-30*86400,($success===false?$now:$success)-300);
            $events=fv_order_notice_collect($c,$from,$now,$http??'fv_woo_http');
            $db->beginTransaction();
            $q=$db->prepare("INSERT INTO fv_order_notice_events(order_id,reference,paid_at,detected_at,currency,total) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE order_id=VALUES(order_id)");
            foreach($events as $e)$q->execute([$e['id'],$e['reference'],$e['paid_at'],$stamp,$e['currency'],$e['total']]);
            $db->prepare('DELETE FROM fv_order_notice_events WHERE paid_at<?')->execute([gmdate('Y-m-d H:i:s',$now-30*86400)]);
            $db->prepare("UPDATE fv_order_notice_scan SET last_success=?,status='ready' WHERE id=1")->execute([$stamp]);
            $db->commit();
        }catch(Throwable $e){
            if($db->inTransaction())$db->rollBack();
            $db->prepare('UPDATE fv_order_notice_scan SET status=? WHERE id=1')->execute([$e->getMessage()==='order_notice_incomplete'?'incomplete':'error']);
        }
        return fv_order_notice_status($db);
    }finally{fclose($lock);}
}
function fv_order_notice_events(PDO $db,string $after):array{
    $q=$db->prepare('SELECT order_id,reference,paid_at,detected_at,currency,total FROM fv_order_notice_events WHERE paid_at>? ORDER BY paid_at DESC,order_id DESC LIMIT 50');
    $q->execute([max($after,gmdate('Y-m-d H:i:s',time()-30*86400))]);$out=[];
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r)$out[]=['id'=>hash('sha256','new_order:finalvit:'.$r['order_id']),'type'=>'new_order','at'=>$r['paid_at'],'detected_at'=>$r['detected_at'],'reference'=>$r['reference'],'channel'=>'finalvit','currency'=>$r['currency'],'total'=>$r['total']];
    return $out;
}
