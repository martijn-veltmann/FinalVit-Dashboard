<?php
declare(strict_types=1);
// A bounded private read-through cache. Never expose raw Woo metadata, customer email or identity hashes.
require_once __DIR__.'/portal-sales.php';
const FV_ORDER_CACHE_TTL=86400;
const FV_ORDER_CACHE_MAX=18;
const FV_ORDER_HISTORY_LIMIT=20000;
const FV_ORDER_HISTORY_SCHEMA=5;
const FV_ORDER_HISTORY_SYNC_INTERVAL=300;
const FV_ORDER_HISTORY_OVERLAP=300;
const FV_ORDER_HISTORY_RECONCILE_INTERVAL=2592000;
const FV_ORDER_PRIOR_PAGE_SIZE=15;
function fv_order_generation(array $c):string{return hash_hmac('sha256','holomed-order-cache-v1:'.$c['key'],$c['secret']);}
function fv_order_private_path(string $dir,string $kind):string{
    if(!in_array($kind,['pages','history'],true))throw new InvalidArgumentException('Ongeldige cache.');
    return $dir.'/holomed-order-'.$kind.'.json';
}
function fv_order_private_read(string $dir,string $kind,array $c):array{
    $f=fv_order_private_path($dir,$kind);
    if(is_link($f)||!is_file($f)||!is_readable($f)||filesize($f)>16000000)return [];
    try{$x=json_decode((string)file_get_contents($f),true,32,JSON_THROW_ON_ERROR);}catch(Throwable){return [];}
    return is_array($x)&&($x['generation']??null)===fv_order_generation($c)?$x:[];
}
function fv_order_private_write(string $dir,string $kind,array $c,array $value):void{
    $f=fv_order_private_path($dir,$kind);
    if(is_link($f))throw new FVOrderException('Ordercache niet beschikbaar.');
    $tmp=tempnam($dir,'.fv-orders-');
    if(!$tmp||dirname($tmp)!==$dir)throw new FVOrderException('Ordercache niet beschikbaar.');
    try{
        $data=json_encode(['generation'=>fv_order_generation($c)]+$value,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);
        if(strlen($data)>16000000||!chmod($tmp,0600)||file_put_contents($tmp,$data)===false||!rename($tmp,$f))throw new FVOrderException('Ordercache niet opgeslagen.');
    }finally{if(is_file($tmp))@unlink($tmp);}
}
function fv_order_purge_cache(string $dir):void{
    fv_woo_lock($dir,static function()use($dir){
        foreach(['pages','history'] as $kind){$f=fv_order_private_path($dir,$kind);if(is_file($f)&&!is_link($f))@unlink($f);}
    });
}
function fv_order_cache_key(array $c,array $input):string{
    return hash_hmac('sha256',json_encode(fv_order_list_query($input),JSON_THROW_ON_ERROR),fv_order_generation($c));
}
function fv_order_cache_get(string $dir,array $c,array $input):?array{
    $x=fv_order_private_read($dir,'pages',$c);
    $p=$x['pages'][fv_order_cache_key($c,$input)]??null;
    return is_array($p)&&($p['time']??0)>=time()-FV_ORDER_CACHE_TTL&&is_array($p['result']??null)?$p['result']:null;
}
function fv_order_cache_put(string $dir,array $c,array $input,array $result):void{
    fv_woo_lock($dir,static function()use($dir,$c,$input,$result){
        $current=fv_woo_read($dir);if(!$current||fv_order_generation($current)!==fv_order_generation($c))return;
        $x=fv_order_private_read($dir,'pages',$c);$pages=is_array($x['pages']??null)?$x['pages']:[];
        $pages=array_filter($pages,static fn($p)=>is_array($p)&&($p['time']??0)>=time()-FV_ORDER_CACHE_TTL);
        $pages[fv_order_cache_key($c,$input)]=['time'=>time(),'result'=>$result];
        uasort($pages,static fn($a,$b)=>$b['time']<=>$a['time']);
        fv_order_private_write($dir,'pages',$c,['pages'=>array_slice($pages,0,FV_ORDER_CACHE_MAX,true),'today'=>$x['today']??null]);
    });
}
function fv_order_day_bounds(?DateTimeImmutable $now=null):array{
    $tz=new DateTimeZone('Europe/Amsterdam');$utc=new DateTimeZone('UTC');
    $now=($now??new DateTimeImmutable('now',$tz))->setTimezone($tz);
    $start=$now->setTime(0,0,0);$end=$start->modify('+1 day');
    return ['date'=>$start->format('Y-m-d'),'start'=>$start->setTimezone($utc)->format('Y-m-d\TH:i:s\Z'),'end'=>$end->setTimezone($utc)->format('Y-m-d\TH:i:s\Z'),'after'=>$start->modify('-1 second')->setTimezone($utc)->format('Y-m-d\TH:i:s'),'before'=>$end->setTimezone($utc)->format('Y-m-d\TH:i:s')];
}
function fv_order_today(array $c,?callable $http=null,?DateTimeImmutable $now=null):array{
    $http??='fv_woo_http';$b=fv_order_day_bounds($now);$sum=[];$count=0;$seen=[];$payments=[];$expected=null;
    for($page=1;$page<=10;$page++){
        $r=$http($c,null,['context'=>'view','page'=>$page,'per_page'=>100,'status'=>'any','order'=>'asc','orderby'=>'id','after'=>$b['after'],'before'=>$b['before'],'dates_are_gmt'=>'true','_fields'=>'id,status,currency,total,date_created_gmt,date_paid_gmt,transaction_id,payment_method']);
        if(!is_array($r['data']??null)||!array_is_list($r['data'])||count($r['data'])>100)throw new FVOrderException('Dagomzet niet beschikbaar.');
        if(is_int($r['total']??null)){if($expected!==null&&$expected!==$r['total'])throw new FVOrderException('De dagselectie is gewijzigd. Vernieuw opnieuw.');$expected=$r['total'];}
        foreach($r['data'] as $o){
            $id=$o['id']??null;$date=fv_order_date($o['date_created_gmt']??null);
            if(!is_int($id)||isset($seen[$id])||$date===null)throw new FVOrderException('Dagomzet bevat onvolledige ordergegevens.');
            $seen[$id]=true;
            if($date<$b['start']||$date>=$b['end'])continue;
            if(!in_array($o['status']??null,['processing','completed'],true)||!fv_order_date($o['date_paid_gmt']??null))continue;
            $currency=$o['currency']??null;$amount=fv_order_amount($o['total']??null);
            if(!is_string($currency)||!preg_match('/^[A-Z]{3}$/D',$currency)||$amount===null||!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D',$amount))throw new FVOrderException('Dagomzet bevat een onbruikbaar bedrag.');
            $parts=explode('.',$amount,2);$cents=(int)$parts[0]*100+(int)str_pad($parts[1]??'',2,'0');
            if($cents===0)continue;
            $payment=fv_order_payment_key($c,$o);$fingerprint=[$currency,$cents,fv_order_date($o['date_paid_gmt']??null)];
            if(isset($payments[$payment])){
                if($payments[$payment]!==$fingerprint)throw new FVOrderException('Dagomzet bevat conflicterende betaalrecords. Controleer de historie.');
                continue;
            }
            $payments[$payment]=$fingerprint;$sum[$currency]=($sum[$currency]??0)+$cents;$count++;
        }
        if((is_int($r['pages']??null)&&$page>=$r['pages'])||count($r['data'])<100){
            if($expected!==null&&count($seen)!==$expected)throw new FVOrderException('Dagomzetselectie is onvolledig.');
            $amounts=[];foreach($sum as $currency=>$v)$amounts[]=['currency'=>$currency,'amount'=>intdiv($v,100).'.'.str_pad((string)($v%100),2,'0',STR_PAD_LEFT)];
            if(!$amounts)$amounts[]=['currency'=>'EUR','amount'=>'0.00'];
            return ['schema'=>2,'date'=>$b['date'],'amounts'=>$amounts,'count'=>$count,'fetched_at'=>gmdate('c')];
        }
    }
    throw new FVOrderException('Dagomzetselectie is te groot voor een volledige meting.');
}
function fv_order_today_cached(string $dir,array $c):?array{
    $x=fv_order_private_read($dir,'pages',$c);$v=$x['today']??null;
    return is_array($v)&&($v['schema']??null)===2&&($v['date']??null)===fv_order_day_bounds()['date']?$v:null;
}
function fv_order_today_store(string $dir,array $c,array $v):void{
    fv_woo_lock($dir,static function()use($dir,$c,$v){
        $current=fv_woo_read($dir);if(!$current||fv_order_generation($current)!==fv_order_generation($c))return;
        $x=fv_order_private_read($dir,'pages',$c);
        fv_order_private_write($dir,'pages',$c,['pages'=>$x['pages']??[],'today'=>$v]);
    });
}
function fv_order_identity(array $c,array $o):array{
    $ids=[];$key=fv_order_generation($c);
    if(is_int($o['customer_id']??null)&&$o['customer_id']>0)$ids[]=hash_hmac('sha256','account:'.$o['customer_id'],$key);
    $email=$o['billing']['email']??null;
    if(is_string($email)&&strlen($email)<=254&&filter_var(trim($email),FILTER_VALIDATE_EMAIL))$ids[]=hash_hmac('sha256','email:'.strtolower(trim($email)),$key);
    return $ids;
}
function fv_order_payment_key(array $c,array $o):string{
    $ref=$o['transaction_id']??null;$method=$o['payment_method']??null;
    if(is_string($ref)&&trim($ref)!==''&&strlen($ref)<=512&&is_string($method)&&trim($method)!==''){
        return 'p:'.hash_hmac('sha256',strtolower(trim($method))."\0".trim($ref),fv_order_generation($c));
    }
    return 'o:'.(string)($o['id']??0);
}
function fv_order_origin_group(array $a):string{
    $t=strtolower(trim((string)($a['type']??'')));$m=strtolower(trim((string)($a['medium']??'')));$s=strtolower(trim((string)($a['source']??'')));
    if(in_array($m,['cpc','ppc','cpm','cpv','paid','paidsearch','paid_search','paid_social','paidsocial','display','retargeting'],true))return 'paid';
    if($m==='organic'||$t==='organic')return 'organic';
    if($t==='typein'||$t==='direct'||$s==='(direct)')return 'direct';
    if(in_array($t,['','unknown','(not set)'],true)&&in_array($s,['','(not set)','unknown'],true)&&in_array($m,['','(none)','(not set)'],true))return 'unknown';
    return 'other';
}
function fv_order_history_row(array $c,array $o):array{
    $paid=fv_order_date($o['date_paid_gmt']??null);
    $status=$o['status']??'';
    $amount=fv_order_amount($o['total']??null);
    $currency=is_string($o['currency']??null)&&preg_match('/^[A-Z]{3}$/D',$o['currency'])?$o['currency']:null;
    // A positive completed/processing order with a recorded payment is a successful purchase.
    // Unknown payment evidence must never make an account a new or returning buyer.
    $eligible=in_array($status,['processing','completed'],true);
    $qualifies=$eligible&&$paid!==null&&$amount!==null&&(float)$amount>0&&$currency!==null;
    $uncertain=($eligible&&($paid===null||$amount===null||$currency===null))||($paid!==null&&!in_array($status,['processing','completed','refunded','cancelled','failed'],true));
    return ['ids'=>fv_order_identity($c,$o),'modified'=>fv_order_date($o['date_modified_gmt']??null),'reference'=>fv_order_text($o['number']??$o['id']??'',80),'source_status'=>fv_order_text($status,50),'created'=>fv_order_date($o['date_created_gmt']??null),'paid'=>$paid,'qualifies'=>$qualifies,'uncertain'=>$uncertain,'refunded'=>$status==='refunded','finance'=>fv_sales_components($o),'payment'=>fv_order_payment_key($c,$o),'amount'=>$amount,'currency'=>$currency,'origin'=>fv_order_origin_group(fv_order_attribution($o)),'checkout'=>is_int($o['customer_id']??null)?($o['customer_id']>0?'account':'guest'):'unknown'];
}
function fv_order_empty_day():array{return ['new'=>0,'returning'=>0,'unknown'=>0,'duplicates'=>0,'unverified'=>0,'origin'=>['organic'=>0,'paid'=>0,'direct'=>0,'other'=>0,'unknown'=>0]];}
function fv_order_history_analyse(array $rows):array{
    // Join account and billing-email identities across paid orders, including guest-to-account transitions.
    // No names, raw email addresses or payment references are retained.
    $parent=[];
    $root=static function(string $id)use(&$parent):string{
        if(!isset($parent[$id]))$parent[$id]=$id;
        $r=$id;while($parent[$r]!==$r)$r=$parent[$r];
        while($parent[$id]!==$id){$next=$parent[$id];$parent[$id]=$r;$id=$next;}
        return $r;
    };
    foreach($rows as $o)if($o['qualifies']||$o['uncertain']){
        $ids=$o['ids'];if(!$ids)continue;$first=$root($ids[0]);
        foreach($ids as $id){$r=$root($id);if($r!==$first)$parent[$r]=$first;}
    }
    $groups=[];$labels=[];$checkout=[];$uncertainRoots=[];$days=[];$tz=new DateTimeZone('Europe/Amsterdam');
    $day=static fn(?string $date):?string=>$date?(new DateTimeImmutable($date))->setTimezone($tz)->format('Y-m-d'):null;
    foreach($rows as $id=>$o){
        $checkout[(string)$id]=$o['checkout'];
        $labels[(string)$id]=$o['uncertain']?'unknown':'not_purchase';
        if($o['uncertain']){
            foreach($o['ids'] as $identity){$r=$root($identity);$date=$o['paid']??$o['created'];if(!array_key_exists($r,$uncertainRoots)||$date===null||($uncertainRoots[$r]!==null&&$date<$uncertainRoots[$r]))$uncertainRoots[$r]=$date;}
            if(($d=$day($o['paid']??$o['created']))!==null){$days[$d]??=fv_order_empty_day();$days[$d]['unverified']++;}
        }
        if($o['qualifies']||$o['refunded'])$groups[$o['payment']][(string)$id]=$o;
    }
    $purchases=[];
    foreach($groups as $payment=>$group){
        $eligible=array_filter($group,static fn($o)=>$o['qualifies']);
        if(!$eligible)continue;
        uksort($eligible,static function($a,$b)use($eligible){return strcmp($eligible[$a]['paid'],$eligible[$b]['paid'])?:((int)$a<=>(int)$b);});
        $id=array_key_first($eligible);$o=$eligible[$id];$roots=[];$origins=[];$conflict=count($group)!==count($eligible);
        foreach($eligible as $k=>$v){
            if($v['ids'])$roots[$root($v['ids'][0])]=true;
            if($v['origin']!=='unknown')$origins[$v['origin']]=true;
            if($v['paid']!==$o['paid']||$v['currency']!==$o['currency']||(float)$v['amount']!==(float)$o['amount'])$conflict=true;
            if((string)$k!==(string)$id){$labels[(string)$k]='duplicate';$d=$day($v['paid']);$days[$d]??=fv_order_empty_day();$days[$d]['duplicates']++;}
        }
        $r=count($roots)===1?array_key_first($roots):null;
        $purchases[]=['id'=>$id,'paid'=>$o['paid'],'root'=>$r,'origin'=>count($origins)===1?array_key_first($origins):'unknown','conflict'=>$conflict||count($roots)>1];
    }
    usort($purchases,static fn($a,$b)=>strcmp($a['paid'],$b['paid'])?:((int)$a['id']<=>(int)$b['id']));
    $seen=[];$customerDays=[];$orderRoots=[];$confirmed=0;$conflicts=0;$unidentified=0;
    foreach($purchases as $p){
        $id=(string)$p['id'];$r=$p['root'];$label='unknown';
        if($p['conflict']){
            if($r!==null&&(!array_key_exists($r,$uncertainRoots)||($uncertainRoots[$r]!==null&&$p['paid']<$uncertainRoots[$r])))$uncertainRoots[$r]=$p['paid'];
        }elseif($r!==null){
            $prior=isset($seen[$r]);
            $uncertain=array_key_exists($r,$uncertainRoots)&&($uncertainRoots[$r]===null||$uncertainRoots[$r]<=$p['paid']);
            $label=$prior?'returning':($uncertain?'unknown':'new');
            $seen[$r]=true;
        }
        $labels[$id]=$label;$d=$day($p['paid']);$days[$d]??=fv_order_empty_day();$days[$d][$label]++;
        if($label==='new')$days[$d]['origin'][$p['origin']]++;
        // Keep only anonymous per-customer day counts. Do not retain identity hashes
        // or expose per-person history to the analytics endpoint.
        if($p['conflict']){$conflicts++;continue;}
        $confirmed++;
        if($r===null){$unidentified++;continue;}
        if(!isset($customerDays[$r]))$customerDays[$r]=['first'=>$d,'first_known'=>$label==='new','days'=>[],'count'=>0];
        $customerDays[$r]['days'][$d]=($customerDays[$r]['days'][$d]??0)+1;
        $customerDays[$r]['count']++;
        $orderRoots[$id]=$r;
    }
    $purchaseCounts=[];foreach($orderRoots as $id=>$r)$purchaseCounts[$id]=$customerDays[$r]['count'];
    $repeatCustomers=0;foreach($customerDays as $v)if($v['count']>1)$repeatCustomers++;
    ksort($days);
    return ['labels'=>$labels,'checkout'=>$checkout,'days'=>$days,'purchase_counts'=>$purchaseCounts,
        'customers'=>array_values($customerDays),
        'lifetime'=>['records'=>count($rows),'customers'=>count($customerDays),'returning_customers'=>$repeatCustomers,'confirmed_purchases'=>$confirmed,'unidentified_purchases'=>$unidentified,'conflicting_groups'=>$conflicts]];

}
function fv_order_period_date(mixed $v):DateTimeImmutable{
    if(!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v))throw new InvalidArgumentException('Ongeldige datum.');
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v,new DateTimeZone('Europe/Amsterdam'));
    if(!$d||$d->format('Y-m-d')!==$v||$v<'2000-01-01')throw new InvalidArgumentException('Ongeldige datum.');
    return $d;
}
function fv_order_period_selection(array $input=[],?DateTimeImmutable $now=null):array{
    $period=$input['period']??'28';
    if(!is_string($period)||!in_array($period,['7','28','90','365','custom'],true))throw new InvalidArgumentException('Ongeldige periode.');
    if($period!=='custom')return ['period'=>$period];
    $from=fv_order_period_date($input['from']??null);$to=fv_order_period_date($input['to']??null);
    $today=($now??new DateTimeImmutable('now'))->setTimezone(new DateTimeZone('Europe/Amsterdam'))->setTime(0,0);
    if($from>$to||$to>=$today||$from->diff($to)->days>3659)throw new InvalidArgumentException('Kies maximaal 3660 volledige dagen, eindigend uiterlijk gisteren.');
    return ['period'=>'custom','from'=>$from->format('Y-m-d'),'to'=>$to->format('Y-m-d')];
}
function fv_order_period_customers(array $customers,string $start,string $end):array{
    $counts=['new'=>0,'returning'=>0,'unknown'=>0,'total'=>0];
    foreach($customers as $customer){
        $active=false;foreach($customer['days'] as $date=>$n)if($date>=$start&&$date<$end&&$n>0){$active=true;break;}
        if(!$active)continue;
        // A person is counted just once per period. A new customer who buys again
        // during the period is still new for that period's customer mix.
        $kind=$customer['first']<$start?'returning':($customer['first_known']?'new':'unknown');
        $counts[$kind]++;$counts['total']++;
    }
    return $counts;
}
function fv_order_growth(array $active,?DateTimeImmutable $now=null,array $input=[]):?array{
    if(!in_array($active['schema']??null,[3,4,FV_ORDER_HISTORY_SCHEMA],true)||!is_array($active['days']??null)||!is_array($active['customers']??null)||!is_array($active['lifetime']??null)||!is_string($active['through']??null))return null;
    $selection=fv_order_period_selection($input,$now);
    $tz=new DateTimeZone('Europe/Amsterdam');$end=($now??new DateTimeImmutable('now',$tz))->setTimezone($tz)->setTime(0,0);
    $through=(new DateTimeImmutable($active['through']))->setTimezone($tz)->setTime(0,0);
    if($through<$end)$end=$through;
    if($selection['period']==='custom'){
        $mid=fv_order_period_date($selection['from']);
        $customEnd=fv_order_period_date($selection['to'])->modify('+1 day');
        if($customEnd>$end)return null; // No silently truncated custom periods.
        $end=$customEnd;$length=(int)$mid->diff($end)->days;
    }else{
        $length=(int)$selection['period'];$mid=$end->modify('-'.$length.' days');
    }
    $begin=$mid->modify('-'.$length.' days');
    $a=fv_order_empty_day();$b=fv_order_empty_day();
    $startDate=$mid->format('Y-m-d');$endDate=$end->format('Y-m-d');$beginDate=$begin->format('Y-m-d');
    foreach($active['days'] as $date=>$v){
        if($date<$beginDate||$date>=$endDate)continue;
        if($date>=$startDate)$target=&$a;else $target=&$b;
        foreach(['new','returning','unknown','duplicates','unverified'] as $k)$target[$k]+=(int)($v[$k]??0);
        foreach($target['origin'] as $k=>$n)$target['origin'][$k]+=(int)($v['origin'][$k]??0);
        unset($target);
    }
    $a['customers']=fv_order_period_customers($active['customers'],$startDate,$endDate);
    $b['customers']=fv_order_period_customers($active['customers'],$beginDate,$startDate);
    return ['days'=>$length,'start'=>$startDate,'end'=>$end->modify('-1 day')->format('Y-m-d'),'previous_start'=>$beginDate,'previous_end'=>$mid->modify('-1 day')->format('Y-m-d'),'current'=>$a,'previous'=>$b,'growth_pct'=>$b['new']>0?round(100*($a['new']-$b['new'])/$b['new'],1):null,'fetched_at'=>$active['fetched_at']??null];
}
// Keep schema 3 and 4 customer aggregates usable during the one-time financial schema 5 migration.
// The incremental index retains only normalized pseudonymous order observations.
function fv_order_history_compatible(mixed $active):bool{
    return is_array($active)&&in_array($active['schema']??null,[3,4,FV_ORDER_HISTORY_SCHEMA],true)&&is_array($active['labels']??null);
}
function fv_order_history_can_delta(mixed $active):bool{
    return fv_order_history_compatible($active)&&($active['schema']??null)===FV_ORDER_HISTORY_SCHEMA&&is_array($active['rows']??null)&&is_string($active['through']??null)&&fv_order_date(rtrim($active['through'],'Z'))!==null;
}
function fv_order_history_fresh(mixed $active):bool{
    return fv_order_history_can_delta($active)&&($active['time']??0)>=time()-FV_ORDER_HISTORY_SYNC_INTERVAL&&($active['last_full_at']??0)>=time()-FV_ORDER_HISTORY_RECONCILE_INTERVAL;
}
function fv_order_history_status(array $x,array $input=[]):array{
    $selection=fv_order_period_selection($input);
    $active=$x['active']??null;$build=$x['build']??null;
    $valid=fv_order_history_compatible($active);
    $building=is_array($build)&&($build['schema']??null)===FV_ORDER_HISTORY_SCHEMA;
    return ['complete'=>$valid,'fetched_at'=>$valid?($active['fetched_at']??null):null,'building'=>$building,'processed'=>$building?count($build['rows']??[]):($valid?($active['count']??0):0),'total'=>$building?($build['expected']??null):($valid?($active['count']??null):null),'fresh'=>fv_order_history_fresh($active),'selection'=>$selection,'lifetime'=>$valid?($active['lifetime']??null):null,'growth'=>$valid?fv_order_growth($active,null,$selection):null,
        'mode'=>$building?($build['mode']??'full'):($valid?($active['last_mode']??null):null),'last_changes'=>$valid?($active['last_changes']??null):null,'last_full_at'=>$valid?($active['last_full_at']??null):null,'cached_records'=>$valid?($active['count']??null):null];
}
function fv_order_history_build(?array $active,bool $full=false,?string $before=null):array{
    $now=time();$before??=gmdate('Y-m-d\TH:i:s',$now-1);
    $delta=!$full&&fv_order_history_can_delta($active)&&($active['last_full_at']??0)>=$now-FV_ORDER_HISTORY_RECONCILE_INTERVAL;
    $after=$delta?gmdate('Y-m-d\TH:i:s',strtotime($active['through'])-FV_ORDER_HISTORY_OVERLAP):null;
    if($delta&&$after>=$before)$delta=false;
    return ['schema'=>FV_ORDER_HISTORY_SCHEMA,'started'=>$now,'mode'=>$delta?'delta':'full','before'=>$before,'after'=>$delta?$after:null,'page'=>1,'expected'=>null,'rows'=>[]];
}
function fv_order_history_step(string $dir,array $c,bool $force=false,?callable $http=null,array $selection=[]):array{
    $http??='fv_woo_http';$selection=fv_order_period_selection($selection);
    return fv_woo_lock($dir,static function()use($dir,$c,$force,$http,$selection){
        $current=fv_woo_read($dir);if(!$current||fv_order_generation($current)!==fv_order_generation($c))throw new FVOrderException('Koppeling gewijzigd. Vernieuw de pagina.');
        $x=fv_order_private_read($dir,'history',$c);
        $active=fv_order_history_compatible($x['active']??null)?$x['active']:null;
        $build=is_array($x['build']??null)&&($x['build']['schema']??null)===FV_ORDER_HISTORY_SCHEMA?$x['build']:null;
        if($build&&($build['started']??0)<time()-86400)$build=null;
        if(!$build&&fv_order_history_fresh($active)&&!$force)return fv_order_history_status(['active'=>$active],$selection);
        if(!$build)$build=fv_order_history_build($active);
        $delta=$build['mode']==='delta';
        $query=['context'=>'view','page'=>$build['page'],'per_page'=>100,'status'=>'any','order'=>'asc','orderby'=>'id','dates_are_gmt'=>'true','_fields'=>'id,number,customer_id,billing.email,date_created_gmt,date_modified_gmt,date_paid_gmt,status,transaction_id,payment_method,total,currency,meta_data,total_tax,shipping_total,discount_total,refunds'];
        if($delta){$query['modified_after']=$build['after'];$query['modified_before']=$build['before'];}
        else $query['before']=$build['before'];
        $r=$http($c,null,$query);
        if(!is_array($r['data']??null)||!array_is_list($r['data'])||count($r['data'])>100||!is_int($r['total']??null)||$r['total']<0||$r['total']>FV_ORDER_HISTORY_LIMIT)throw new FVOrderException('Klantgeschiedenis niet volledig beschikbaar.');
        if($build['expected']!==null&&$build['expected']!==$r['total']){
            fv_order_private_write($dir,'history',$c,['active'=>$active,'build'=>null]);
            throw new FVOrderException('Bestelgeschiedenis is gewijzigd tijdens het ophalen. Probeer opnieuw; de opgeslagen historie blijft behouden.');
        }
        $build['expected']=$r['total'];
        foreach($r['data'] as $o){
            $id=$o['id']??null;
            if(!is_int($id)||$id<1||isset($build['rows'][(string)$id])){
                fv_order_private_write($dir,'history',$c,['active'=>$active,'build'=>null]);
                throw new FVOrderException('Klantgeschiedenis bevat dubbele of ongeldige orders. Probeer opnieuw.');
            }
            $row=fv_order_history_row($c,$o);
            if($delta&&($row['modified']===null||$row['modified']<$build['after'].'Z'||$row['modified']>$build['before'].'Z')){
                fv_order_private_write($dir,'history',$c,['active'=>$active,'build'=>null]);
                throw new FVOrderException('WooCommerce gaf een wijziging buiten de gevraagde periode. De opgeslagen historie blijft behouden.');
            }
            $build['rows'][(string)$id]=$row;
        }
        $done=count($build['rows'])===$build['expected'];
        if(count($build['rows'])>$build['expected']||(!$done&&count($r['data'])<100)){
            fv_order_private_write($dir,'history',$c,['active'=>$active,'build'=>null]);
            throw new FVOrderException('Klantgeschiedenis niet volledig opgehaald. Probeer opnieuw.');
        }
        if($done){
            $rows=$delta?$active['rows']:[];
            $changed=0;
            foreach($build['rows'] as $id=>$row){
                if(!isset($rows[$id])||$rows[$id]!==$row){$rows[$id]=$row;$changed++;}
            }
            if(count($rows)>FV_ORDER_HISTORY_LIMIT)throw new FVOrderException('De lokale historie bereikt de opslaglimiet.');
            if($delta){
                // A tiny count probe catches most deletions or missing rows. A full
                // monthly reconciliation also catches equal-count replacements.
                $probe=$http($c,null,['context'=>'view','page'=>1,'per_page'=>1,'status'=>'any','before'=>$build['before'],'dates_are_gmt'=>'true','_fields'=>'id']);
                if(!is_int($probe['total']??null)||$probe['total']<0||$probe['total']>FV_ORDER_HISTORY_LIMIT||!is_array($probe['data']??null)||!array_is_list($probe['data'])||count($probe['data'])!==min(1,$probe['total']))throw new FVOrderException('Aantal bestelrecords kon niet worden gecontroleerd. De opgeslagen historie blijft behouden.');
                if($probe['total']!==count($rows)){
                    $build=fv_order_history_build($active,true,$build['before']);
                    $value=['active'=>$active,'build'=>$build];fv_order_private_write($dir,'history',$c,$value);
                    return fv_order_history_status($value,$selection);
                }
            }
            $analysis=fv_order_history_analyse($rows);
            $active=['schema'=>FV_ORDER_HISTORY_SCHEMA,'time'=>time(),'fetched_at'=>gmdate('c'),'through'=>$build['before'].'Z','count'=>count($rows),'last_mode'=>$build['mode'],'last_changes'=>$changed,'last_full_at'=>$delta?$active['last_full_at']:time(),'rows'=>$rows]+$analysis;$build=null;
        }else $build['page']++;
        $value=['active'=>$active,'build'=>$build];fv_order_private_write($dir,'history',$c,$value);
        return fv_order_history_status($value,$selection);
    });
}
function fv_order_enrich_history(string $dir,array $c,array $result):array{
    $x=fv_order_private_read($dir,'history',$c);$active=$x['active']??null;
    $known=fv_order_history_compatible($active);$missing=0;
    foreach($result['orders'] as &$o){
        $o['customer_type']=$known?($active['labels'][$o['source_order_id']]??'unknown'):'unknown';
        $o['customer_purchase_count']=$known?($active['purchase_counts'][$o['source_order_id']]??null):null;
        $o['checkout_type']=$known?($active['checkout'][$o['source_order_id']]??($o['checkout_type']??'unknown')):($o['checkout_type']??'unknown');
        if($known&&!isset($active['labels'][$o['source_order_id']]))$missing++;
    }
    unset($o);$result['history_missing']=$missing;$result['history_stale']=!fv_order_history_fresh($active);
    return $result;
}
function fv_order_prior_list(array $active,string $id,int $page=1):array{
    if(!preg_match('/^finalvit:woocommerce:([1-9][0-9]{0,15})$/D',$id,$m)||$page<1||$page>2000)throw new InvalidArgumentException('Ongeldige orderreferentie of pagina.');
    $empty=['available'=>false,'orders'=>[],'total'=>null,'page'=>$page,'has_next'=>false,'fetched_at'=>$active['fetched_at']??null,'fresh'=>fv_order_history_fresh($active)];
    if(!fv_order_history_can_delta($active))return $empty+['reason'=>'history_pending'];
    $rows=$active['rows'];$target=$rows[$m[1]]??null;
    if(!$target)return $empty+['reason'=>'order_pending'];
    if(!$target['ids']||!$target['created'])return $empty+['reason'=>'identity_unknown'];
    // Use the same verified account/e-mail links as acquisition analytics.
    // Non-purchase records may match an existing identity but do not bridge identities.
    $parent=[];
    $root=static function(string $key)use(&$parent):string{
        if(!isset($parent[$key]))$parent[$key]=$key;
        $r=$key;while($parent[$r]!==$r)$r=$parent[$r];
        while($parent[$key]!==$key){$next=$parent[$key];$parent[$key]=$r;$key=$next;}return $r;
    };
    foreach($rows as $o)if(($o['qualifies']||$o['uncertain'])&&$o['ids']){
        $first=$root($o['ids'][0]);
        foreach($o['ids'] as $identity){$r=$root($identity);if($r!==$first)$parent[$r]=$first;}
    }
    $targetRoots=array_unique(array_map($root,$target['ids']));
    // Do not infer identity by a shared name or merge unrelated identities
    // using an unverified order. Direct exact identifier matches are sufficient.
    $found=[];
    foreach($rows as $otherId=>$o){
        if((string)$otherId===$m[1]||!$o['created']||!$o['ids'])continue;
        if($o['created']>$target['created']||($o['created']===$target['created']&&(int)$otherId>=(int)$m[1]))continue;
        $roots=array_unique(array_map($root,$o['ids']));
        if(!array_intersect($targetRoots,$roots))continue;
        $sourceStatus=$o['source_status']??'';$status=array_search($sourceStatus,FV_ORDER_STATUSES,true);
        $found[]=['id'=>'finalvit:woocommerce:'.$otherId,'source_order_id'=>(string)$otherId,'channel_id'=>'finalvit','source'=>'woocommerce','reference'=>$o['reference']?:((string)$otherId),'created_at'=>$o['created'],'currency'=>$o['currency'],'total'=>$o['amount'],'status'=>$status===false?'other':$status,'source_status'=>$sourceStatus,'checkout_type'=>$o['checkout'],'customer_type'=>$active['labels'][$otherId]??'unknown'];
    }
    usort($found,static fn($a,$b)=>strcmp($b['created_at'],$a['created_at'])?:((int)$b['source_order_id']<=>(int)$a['source_order_id']));
    $total=count($found);
    return array_replace($empty,['available'=>true,'orders'=>array_slice($found,($page-1)*FV_ORDER_PRIOR_PAGE_SIZE,FV_ORDER_PRIOR_PAGE_SIZE),'total'=>$total,'has_next'=>$page*FV_ORDER_PRIOR_PAGE_SIZE<$total]);
}
