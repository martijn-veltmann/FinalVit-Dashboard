<?php
declare(strict_types=1);
// Personal, opt-in portal notifications. No outbound delivery, external calls or business writes.
require_once __DIR__.'/portal-order-notices.php';
const FV_NOTICE_TYPES=['low_stock','exact_import','exact_due','new_order'];
const FV_NOTICE_SOUNDS=['silent','register','bell','soft'];
function fv_notice_schema(PDO $db):void{
    fv_order_notice_schema($db);
    $db->exec("CREATE TABLE IF NOT EXISTS fv_user_notifications (user_id BIGINT UNSIGNED PRIMARY KEY, state LONGTEXT NOT NULL, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES fv_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function fv_notice_empty():array{return ['configured'=>false,'subscriptions'=>[],'conditions'=>[],'read'=>[],'sound'=>'silent','volume'=>60,'sounded'=>[]];}
function fv_notice_decode(mixed $raw):array{
    if($raw===false||$raw===null)return fv_notice_empty();
    $s=json_decode((string)$raw,true,12,JSON_THROW_ON_ERROR);
    if(!is_array($s)||!is_bool($s['configured']??null)||!is_array($s['subscriptions']??null)||!is_array($s['conditions']??null)||!is_array($s['read']??null))throw new RuntimeException('notification_state');
    $s+=['sound'=>'silent','volume'=>60,'sounded'=>[]];
    if(!in_array($s['sound'],FV_NOTICE_SOUNDS,true)||!is_int($s['volume'])||$s['volume']<0||$s['volume']>100||!is_array($s['sounded']))throw new RuntimeException('notification_state');
    return $s;
}
function fv_notice_choices(mixed $v):array{
    if(!is_array($v)||!array_is_list($v)||count($v)>count(FV_NOTICE_TYPES))throw new InvalidArgumentException('notification_types');
    foreach($v as $k)if(!is_string($k)||!in_array($k,FV_NOTICE_TYPES,true))throw new InvalidArgumentException('notification_types');
    if(count(array_unique($v))!==count($v))throw new InvalidArgumentException('notification_types');
    return $v;
}
function fv_notice_sources(PDO $db,array $subs):array{
    $out=['conditions'=>[],'events'=>[]];
    if(!$subs)return $out;
    // The existing stock view supplies the thresholds; never create a second threshold registry.
    if(isset($subs['low_stock'])||isset($subs['exact_due'])){
        $v=fv_inv_view($db,fv_inv_groups(fv_cat_channels(fv_private_dir())));
        if(isset($subs['low_stock'])&&$v['alerts']){
            $ids=[];$products=[];$labels=[];
            foreach($v['alerts'] as $a){
                $ids[]=$a['unit_id'].'|'.$a['scope'].'|'.$a['threshold'];
                $products[$a['unit_id']]=true;
                $label=$a['name'].(!empty($a['sku'])?' · '.$a['sku']:'');
                $labels[$label]=true;
            }
            sort($ids,SORT_STRING);$names=array_keys($labels);sort($names,SORT_NATURAL|SORT_FLAG_CASE);
            $out['conditions']['low_stock']=['signature'=>hash('sha256',implode("\n",$ids)),'count'=>count($products),'names'=>array_slice($names,0,4)];
        }
        if(isset($subs['exact_due'])&&$v['import_due']){
            $latest=max($v['last_import']['as_of']??'', $v['last_free_import']['as_of']??'');
            $out['conditions']['exact_due']=['signature'=>hash('sha256',$latest),'as_of'=>$latest?:null];
        }
    }
    if(isset($subs['exact_import'])){
        // Only actual successful, committed imports after opt-in. No historical notification flood.
        $after=max($subs['exact_import'],gmdate('Y-m-d H:i:s',time()-30*86400));
        foreach(['physical'=>'fv_inv_imports','free'=>'fv_inv_free_imports'] as $kind=>$table){
            $q=$db->prepare('SELECT id,as_of,imported_at,applied,skipped FROM '.$table.' WHERE imported_at>=? AND applied>0 ORDER BY imported_at DESC,id DESC LIMIT 25');
            $q->execute([$after]);
            foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r)$out['events'][]=['id'=>hash('sha256','exact_import:'.$kind.':'.$r['id']),'type'=>'exact_import','at'=>$r['imported_at'],'kind'=>$kind,'count'=>(int)$r['applied'],'skipped'=>(int)$r['skipped'],'as_of'=>$r['as_of']];
        }
    }
    if(isset($subs['new_order'])){
        $out['events']=array_merge($out['events'],fv_order_notice_events($db,$subs['new_order']));
        $out['order_scan']=fv_order_notice_status($db);
    }
    return $out;
}
// Conditions re-arm when resolved or when their affected article/scope set changes.
// Receipt state is private to the signed-in user and remains bounded by the current view.
function fv_notice_reconcile(array &$state,array $sources,string $now):array{
    $items=[];$conditions=[];
    foreach($sources['conditions'] as $type=>$data){
        if(!isset($state['subscriptions'][$type]))continue;
        $old=$state['conditions'][$type]??null;
        $same=$old&&hash_equals($old['signature'],$data['signature']);
        $c=$same?$old:['signature'=>$data['signature'],'id'=>bin2hex(random_bytes(32)),'at'=>$now];
        $conditions[$type]=$c;
        unset($data['signature']);$items[]=array_merge(['id'=>$c['id'],'type'=>$type,'at'=>$c['at']],$data);
    }
    $state['conditions']=$conditions;
    foreach($sources['events'] as $r)if(isset($state['subscriptions'][$r['type']])&&$r['at']>=$state['subscriptions'][$r['type']])$items[]=$r;
    $ids=array_fill_keys(array_column($items,'id'),true);$state['read']=array_intersect_key($state['read'],$ids);$state['sounded']=array_intersect_key($state['sounded'],$ids);
    foreach($items as &$r)$r['read']=isset($state['read'][$r['id']]);unset($r);
    usort($items,static fn($a,$b)=>strcmp($b['at'],$a['at'])?:strcmp($b['id'],$a['id']));
    return $items;
}
function fv_notice_dispatch(PDO $db,array $actor,array $input,?callable $source=null,?string $clock=null):array{
    $id=(int)($actor['id']??0);
    if($id<1||!in_array($actor['role']??'',['member','admin'],true)||(int)($actor['must_change']??1)!==0)throw new RuntimeException('notification_auth');
    $action=$input['action']??'';
    $allowed=match($action){'save'=>['action','types','sound','volume'],'read'=>['action','id'],'refresh'=>['action','sound_ready'],'read_all'=>['action'],default=>throw new InvalidArgumentException('notification_action')};
    if(array_diff(array_keys($input),$allowed))throw new InvalidArgumentException('notification_input');
    if($action==='save'){
        $choices=fv_notice_choices($input['types']??null);
        if(array_key_exists('sound',$input)&&(!is_string($input['sound'])||!in_array($input['sound'],FV_NOTICE_SOUNDS,true)))throw new InvalidArgumentException('notification_sound');
        if(array_key_exists('volume',$input)&&(!is_int($input['volume'])||$input['volume']<0||$input['volume']>100))throw new InvalidArgumentException('notification_volume');
    }
    if(array_key_exists('sound_ready',$input)&&!is_bool($input['sound_ready']))throw new InvalidArgumentException('notification_sound');
    if($action==='read'&&(!is_string($input['id']??null)||!preg_match('/^[a-f0-9]{64}$/D',$input['id'])))throw new InvalidArgumentException('notification_id');
    $now=$clock??gmdate('Y-m-d H:i:s');
    $db->beginTransaction();
    try{
        $q=$db->prepare('SELECT state FROM fv_user_notifications WHERE user_id=? FOR UPDATE');$q->execute([$id]);$raw=$q->fetchColumn();
        $s=fv_notice_decode($raw);$before=$s;
        if($action==='save'){
            $next=[];foreach($choices as $k)$next[$k]=$s['subscriptions'][$k]??$now;
            $s['configured']=true;$s['subscriptions']=$next;$s['conditions']=array_intersect_key($s['conditions'],$next);
            if(isset($input['sound']))$s['sound']=$input['sound'];if(isset($input['volume']))$s['volume']=$input['volume'];
        }
        $items=[];$available=true;$scan=null;$soundCount=0;
        if($s['subscriptions']){
            try{$data=$source?$source($db,$s['subscriptions']):fv_notice_sources($db,$s['subscriptions']);$next=$s;$items=fv_notice_reconcile($next,$data,$now);$s=$next;$scan=$data['order_scan']??null;}
            catch(Throwable $e){$available=false;}
        }else{$s['conditions']=[];$s['read']=[];$s['sounded']=[];}
        if($available&&in_array($action,['read','read_all'],true)){
            $found=false;foreach($items as &$r)if($action==='read_all'||$r['id']===$input['id']){$s['read'][$r['id']]=true;$r['read']=true;$found=true;}unset($r);
            if($action==='read'&&!$found)throw new InvalidArgumentException('notification_id');
        }
        // Claim sound once per user/order, across concurrent tabs/devices. No old
        // backlog chimes, and no claim unless the browser has unlocked audio.
        if($available&&$action==='refresh'&&($input['sound_ready']??false)===true&&$s['sound']!=='silent'&&$s['volume']>0){
            $recent=gmdate('Y-m-d H:i:s',strtotime($now.' UTC')-300);
            foreach($items as $r)if($r['type']==='new_order'&&!$r['read']&&$r['at']>=$recent&&!isset($s['sounded'][$r['id']])){$s['sounded'][$r['id']]=true;$soundCount++;}
        }
        if($s!==$before){
            $j=json_encode($s,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            $q=$db->prepare('INSERT INTO fv_user_notifications(user_id,state) VALUES(?,?) ON DUPLICATE KEY UPDATE state=VALUES(state)');$q->execute([$id,$j]);
        }
        $db->commit();
        return ['configured'=>$s['configured'],'types'=>array_keys($s['subscriptions']),'available'=>$available,'items'=>$items,'sound'=>$s['sound'],'volume'=>$s['volume'],'sound_count'=>$soundCount,'order_scan'=>$scan,'unread'=>count(array_filter($items,static fn($r)=>!$r['read']))];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fv_notice_admin_summary(PDO $db,array $actor):array{
    if(($actor['role']??'')!=='admin'||(int)($actor['must_change']??1)!==0)throw new RuntimeException('notification_auth');
    $out=[];foreach($db->query('SELECT user_id,state FROM fv_user_notifications') as $r){
        $s=fv_notice_decode($r['state']);$out[(int)$r['user_id']]=['configured'=>$s['configured'],'types'=>array_keys($s['subscriptions'])];
    }
    return $out;
}

function fv_notice_wants_orders(PDO $db,?int $id=null):bool{
    $sql="SELECT n.state FROM fv_user_notifications n JOIN fv_users u ON u.id=n.user_id WHERE u.active=1 AND u.must_change=0 AND u.role IN ('admin','member')";
    if($id!==null)$sql.=' AND u.id=?';
    $q=$db->prepare($sql);$q->execute($id===null?[]:[$id]);
    foreach($q->fetchAll(PDO::FETCH_COLUMN) as $raw){$s=fv_notice_decode($raw);if(isset($s['subscriptions']['new_order']))return true;}
    return false;
}
