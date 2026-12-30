<?php
declare(strict_types=1);
// D04: paid-order cohorts from the complete, private Woo order cache.
// No transaction/identity/refund IDs, raw metadata or personal fields leave this module.
function fv_sales_cents(mixed $v):?int {
    if(!is_string($v)||!preg_match('/^(-?)(\d{1,8})(?:\.(\d{1,2})0*)?$/D',$v,$m))return null;
    $n=(int)$m[2]*100+(int)str_pad($m[3]??'',2,'0');
    return $m[1]==='-'?-$n:$n;
}
function fv_sales_components(array $order):array {
    $out=[];
    foreach(['total_tax'=>'tax','shipping_total'=>'shipping','discount_total'=>'discount'] as $source=>$key){
        $n=fv_sales_cents($order[$source]??null);
        $out[$key]=$n!==null&&$n>=0?$n:null;
    }
    $out['refunds']=null;
    $refunds=$order['refunds']??null;
    if(!is_array($refunds)||!array_is_list($refunds)||count($refunds)>1000)return $out;
    $sum=0;$seen=[];
    foreach($refunds as $r){
        $id=$r['id']??null;$n=fv_sales_cents($r['total']??null);
        // WC orders REST API returns negative refund totals, inclusive of tax.
        if(!is_int($id)||$id<1||isset($seen[$id])||$n===null||$n>0)return $out;
        $seen[$id]=true;$sum-=$n;
    }
    $out['refunds']=$sum;
    return $out;
}
function fv_sales_amount(int $cents):string {
    return ($cents<0?'-':'').intdiv(abs($cents),100).'.'.str_pad((string)(abs($cents)%100),2,'0',STR_PAD_LEFT);
}
function fv_sales_local_day(mixed $date,DateTimeZone $zone):?string {
    if(!is_string($date)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D',$date))return null;
    $d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z',$date,new DateTimeZone('UTC'));
    return $d&&$d->format('Y-m-d\TH:i:s\Z')===$date?$d->setTimezone($zone)->format('Y-m-d'):null;
}
function fv_sales_empty_currency():array {
    return ['orders'=>0,'fully_refunded_orders'=>0,'gross'=>0,'refunds'=>0,'tax'=>0,'shipping'=>0,'discount'=>0,
        'tax_missing'=>0,'shipping_missing'=>0,'discount_missing'=>0];
}
function fv_sales_report(array $active,?DateTimeImmutable $now=null):array {
    $zone=new DateTimeZone('Europe/Amsterdam');$now=($now??new DateTimeImmutable('now'))->setTimezone($zone);
    $unavailable=['state'=>'unavailable','channel'=>'finalvit','source'=>'woocommerce','time_zone'=>$zone->getName()];
    if(($active['schema']??null)!==FV_ORDER_HISTORY_SCHEMA||!is_array($active['rows']??null)
        ||!is_int($active['count']??null)||$active['count']!==count($active['rows'])
        ||!is_string($active['fetched_at']??null))return $unavailable+['reason'=>'history_pending'];
    $through=$active['through']??null;$asOfDay=fv_sales_local_day($through,$zone);
    if($asOfDay===null||strtotime($through)>$now->getTimestamp())return $unavailable+['reason'=>'invalid_cutoff'];
    $cutoff=(new DateTimeImmutable($through))->setTimezone($zone);
    $groups=[];$days=[];$issues=[];$undated=0;$coverageFrom=null;
    foreach($active['rows'] as $row){
        if(!is_array($row)){$undated++;continue;}
        $created=fv_sales_local_day($row['created']??null,$zone);
        if($created!==null&&($coverageFrom===null||$created<$coverageFrom))$coverageFrom=$created;
        $paid=fv_sales_local_day($row['paid']??null,$zone);
        $status=$row['source_status']??null;
        $candidate=in_array($status,['processing','completed','refunded'],true);
        // Paid records in other statuses are ambiguous, not automatically revenue.
        if(!$candidate&&$paid===null&&empty($row['uncertain']))continue;
        if($paid===null||$paid>$asOfDay||strcmp((string)$row['paid'],(string)$through)>0){$undated++;continue;}
        $key=$row['payment']??null;
        if(!is_string($key)||$key===''){$issues[$paid]=($issues[$paid]??0)+1;continue;}
        $groups[$key][]=$row;
    }
    foreach($groups as $group){
        // Identical financial copies of one payment count once; conflicting groups remain excluded.
        if(count($group)!==1){
            $fingerprint=static function(array $r):?array {
                $ids=$r['ids']??[];
                if(!is_array($ids)||!$ids||!is_int($r['finance']['refunds']??null))return null;
                sort($ids,SORT_STRING);
                return [$ids,$r['paid']??null,$r['source_status']??null,$r['currency']??null,
                    fv_sales_cents($r['amount']??null),$r['finance']??null];
            };
            $first=$fingerprint($group[0]);$same=$first!==null;
            foreach($group as $row)if($fingerprint($row)!==$first)$same=false;
            if(!$same){
                foreach($group as $row){$d=fv_sales_local_day($row['paid'],$zone);$issues[$d]=($issues[$d]??0)+1;}
                continue;
            }
        }
        $r=$group[0];$d=fv_sales_local_day($r['paid'],$zone);
        $gross=fv_sales_cents($r['amount']??null);$cur=$r['currency']??null;
        $c=$r['finance']??[];$refunds=$c['refunds']??null;
        if(!in_array($r['source_status']??null,['processing','completed','refunded'],true)
            ||$gross===null||$gross<0||!is_string($cur)||!preg_match('/^[A-Z]{3}$/D',$cur)
            ||!is_int($refunds)||$refunds<0||$refunds>$gross
            ||(($r['source_status']??null)==='refunded'&&$refunds!==$gross)){
            $issues[$d]=($issues[$d]??0)+1;continue;
        }
        if($gross===0)continue; // Free orders are not paid sales.
        $days[$d][$cur]??=fv_sales_empty_currency();$v=&$days[$d][$cur];
        $v['orders']++;$v['fully_refunded_orders']+=(int)($gross===$refunds);
        $v['gross']+=$gross;$v['refunds']+=$refunds;
        foreach(['tax','shipping','discount'] as $k){
            $n=$c[$k]??null;
            if(!is_int($n)||$n<0||($k==='tax'&&$n>$gross)||($k==='shipping'&&$n>$gross))$v[$k.'_missing']++;
            else $v[$k]+=$n;
        }
        unset($v);
    }
    $period=static function(string $start,string $end)use($days,$issues,$undated,$coverageFrom,$asOfDay):array {
        $totals=[];$bad=$undated;
        foreach($issues as $d=>$n)if($d>=$start&&$d<=$end)$bad+=$n;
        foreach($days as $d=>$currencies){
            if($d<$start||$d>$end)continue;
            foreach($currencies as $cur=>$v){
                $totals[$cur]??=fv_sales_empty_currency();
                foreach($v as $k=>$n)$totals[$cur][$k]+=$n;
            }
        }
        ksort($totals);$out=[];$orders=0;
        foreach($totals as $cur=>$v){
            $orders+=$v['orders'];
            $out[$cur]=['orders'=>$v['orders'],'fully_refunded_orders'=>$v['fully_refunded_orders'],
                'gross'=>fv_sales_amount($v['gross']),'refunds'=>fv_sales_amount($v['refunds']),
                'after_refunds'=>fv_sales_amount($v['gross']-$v['refunds']),
                'tax_before_refunds'=>$v['tax_missing']?null:fv_sales_amount($v['tax']),
                'ex_tax_before_refunds'=>$v['tax_missing']?null:fv_sales_amount($v['gross']-$v['tax']),
                'shipping_ex_tax_before_refunds'=>$v['shipping_missing']?null:fv_sales_amount($v['shipping']),
                'discount_ex_tax_before_refunds'=>$v['discount_missing']?null:fv_sales_amount($v['discount'])];
        }
        $covered=$coverageFrom!==null&&$coverageFrom<=$start&&$end<=$asOfDay;
        return ['start'=>$start,'end'=>$end,'state'=>$covered&&$bad===0?'complete':'partial',
            'unverified_records'=>$bad,'orders'=>$orders,'by_currency'=>$out];
    };
    $yesterday=$cutoff->modify('-1 day')->format('Y-m-d');
    $periods=['today'=>$period($asOfDay,$asOfDay),'yesterday'=>$period($yesterday,$yesterday),
        'month'=>$period($cutoff->format('Y-m-01'),$asOfDay),'year'=>$period($cutoff->format('Y-01-01'),$asOfDay)];
    $monthly=[];$daily=[];
    $month=$cutoff->modify('first day of this month')->setTime(0,0);
    for($i=11;$i>=0;$i--){
        $m=$month->modify("-$i months");
        $monthly[]=$period($m->format('Y-m-d'),min($m->format('Y-m-t'),$asOfDay));
    }
    for($i=13;$i>=0;$i--){$d=$cutoff->modify("-$i days")->format('Y-m-d');$daily[]=$period($d,$d);}
    $calendar=[];$ytd=[];$latestYear=(int)$cutoff->format('Y');
    // Equal completed calendar days; do not compare a partial current day to full prior days.
    $lastFull=$cutoff->setTime(0,0)->modify('-1 day');
    for($yr=$latestYear-5;$yr<=$latestYear;$yr++){
        for($mo=1;$mo<=12;$mo++){
            $m=$cutoff->setDate($yr,$mo,1)->setTime(0,0);
            $start=$m->format('Y-m-d');
            if($start>$asOfDay)break;
            $calendar[$m->format('Y-m')]=$period($start,min($m->format('Y-m-t'),$asOfDay))+['open_month'=>$m->format('Y-m')===$cutoff->format('Y-m')];
        }
        if((int)$lastFull->format('Y')!==$latestYear)continue;
        $last=$cutoff->setDate($yr,(int)$lastFull->format('n'),1)->setTime(0,0);
        $day=min((int)$lastFull->format('j'),(int)$last->format('t'));
        $end=$last->setDate($yr,(int)$lastFull->format('n'),$day)->format('Y-m-d');
        $ytd[(string)$yr]=$period(sprintf('%04d-01-01',$yr),$end);
    }
    $age=max(0,$now->getTimestamp()-strtotime($through));
    $state=$age>26*3600?'stale':($periods['year']['state']==='complete'?'available':'partial');
    return ['state'=>$state,'channel'=>'finalvit','source'=>'woocommerce','time_zone'=>$zone->getName(),
        'fetched_at'=>$active['fetched_at'],'through'=>$through,'as_of_day'=>$asOfDay,
        'current_day'=>$now->format('Y-m-d'),'coverage_from'=>$coverageFrom,'age_seconds'=>$age,
        'periods'=>$periods,'monthly'=>$monthly,'daily'=>$daily,'calendar_months'=>$calendar,'ytd_closed_days'=>$ytd,
        'definition'=>'Beschikbare WooCommerce-historie op betaaldatum; originele betaalde orderbedragen incl. btw/verzending, minus geregistreerde volledige en gedeeltelijke retouren op de oorspronkelijke betaaldatum. Btw, verzending en korting vóór retouren. Geen kasstroom, boekhoudkundige netto-omzet of bewezen uitbetaling. Valuta niet opgeteld.'];
}
function fv_sales_cached(string $dir,array $c):array {
    $history=fv_order_private_read($dir,'history',$c);
    return fv_sales_report($history['active']??[])+['building'=>is_array($history['build']??null)];
}

// Keep the latest Woo observation separate from the last finished automatic attempt.
// A manual refresh cannot validate the schedule. An interrupted run may have no Woo row.
function fv_sales_worker_status(PDO $db):array {
    $q=$db->query("SELECT r.id,r.kind,r.state,r.finished_at,w.outcome,w.observed_at
        FROM fv_daily_runs r LEFT JOIN fv_daily_reports w
          ON w.run_id=r.id AND w.channel_id='finalvit' AND w.source='woo'
        WHERE r.id=(SELECT MAX(run_id) FROM fv_daily_reports WHERE channel_id='finalvit' AND source='woo')
           OR r.id=(SELECT MAX(id) FROM fv_daily_runs WHERE kind='daily' AND state NOT IN ('queued','running'))
        ORDER BY r.id DESC");
    $status=[];
    $utc=static fn(?string $date):?string=>$date===null?null:str_replace(' ','T',$date).'Z';
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row){
        $entry=['run_id'=>(int)$row['id'],'kind'=>$row['kind'],'outcome'=>$row['outcome']??'missing',
            'observed_at'=>$utc($row['observed_at']),'finished_at'=>$utc($row['finished_at'])];
        if($row['outcome']!==null)$status['last_worker']??=$entry;
        if($row['kind']==='daily'&&!in_array($row['state'],['queued','running'],true))$status['last_daily']??=$entry;
    }
    return $status;
}
