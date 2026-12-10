<?php
declare(strict_types=1);
// A bounded private read-through cache. Never expose raw Woo metadata, customer email or identity hashes.
const FV_ORDER_CACHE_TTL=86400;
const FV_ORDER_CACHE_MAX=18;
const FV_ORDER_HISTORY_LIMIT=20000;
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
    $http??='fv_woo_http';$b=fv_order_day_bounds($now);$sum=[];$count=0;$seen=[];$expected=null;
    for($page=1;$page<=10;$page++){
        $r=$http($c,null,['context'=>'view','page'=>$page,'per_page'=>100,'status'=>'any','order'=>'asc','orderby'=>'id','after'=>$b['after'],'before'=>$b['before'],'dates_are_gmt'=>'true','_fields'=>'id,status,currency,total,date_created_gmt,date_paid_gmt']);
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
            $sum[$currency]=($sum[$currency]??0)+$cents;$count++;
        }
        if((is_int($r['pages']??null)&&$page>=$r['pages'])||count($r['data'])<100){
            if($expected!==null&&count($seen)!==$expected)throw new FVOrderException('Dagomzetselectie is onvolledig.');
            $amounts=[];foreach($sum as $currency=>$v)$amounts[]=['currency'=>$currency,'amount'=>intdiv($v,100).'.'.str_pad((string)($v%100),2,'0',STR_PAD_LEFT)];
            if(!$amounts)$amounts[]=['currency'=>'EUR','amount'=>'0.00'];
            return ['date'=>$b['date'],'amounts'=>$amounts,'count'=>$count,'fetched_at'=>gmdate('c')];
        }
    }
    throw new FVOrderException('Dagomzetselectie is te groot voor een volledige meting.');
}
function fv_order_today_cached(string $dir,array $c):?array{
    $x=fv_order_private_read($dir,'pages',$c);$v=$x['today']??null;
    return is_array($v)&&($v['date']??null)===fv_order_day_bounds()['date']?$v:null;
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
function fv_order_history_status(array $x):array{
    $active=$x['active']??null;$build=$x['build']??null;
    return ['complete'=>is_array($active),'fetched_at'=>$active['fetched_at']??null,'building'=>is_array($build),'processed'=>is_array($build)?count($build['rows']??[]):($active['count']??0),'total'=>$build['expected']??($active['count']??null),'fresh'=>is_array($active)&&($active['time']??0)>=time()-FV_ORDER_CACHE_TTL];
}
function fv_order_history_labels(array $rows):array{
    // Match an account or the same billing email, including guests. A previous order
    // must have a qualifying purchase status or payment timestamp; compare order creation times.
    $earliest=[];$uncertain=[];
    foreach($rows as $o)if($o['qualifies'])foreach($o['ids'] as $id){if($o['date']===null){$uncertain[$id]=true;continue;}if(!isset($earliest[$id])||$o['date']<$earliest[$id])$earliest[$id]=$o['date'];}
    $labels=[];
    foreach($rows as $id=>$o){
        $label='unknown';
        if($o['ids']&&$o['date']!==null){
            $label='new';
            foreach($o['ids'] as $identity)if(isset($earliest[$identity])&&$earliest[$identity]<$o['date']){$label='returning';break;}
            if($label==='new')foreach($o['ids'] as $identity)if(isset($uncertain[$identity])){$label='unknown';break;}
        }
        $labels[(string)$id]=$label;
    }
    return $labels;
}
function fv_order_history_step(string $dir,array $c,bool $force=false,?callable $http=null):array{
    $http??='fv_woo_http';
    return fv_woo_lock($dir,static function()use($dir,$c,$force,$http){
        $current=fv_woo_read($dir);if(!$current||fv_order_generation($current)!==fv_order_generation($c))throw new FVOrderException('Koppeling gewijzigd. Vernieuw de pagina.');
        $x=fv_order_private_read($dir,'history',$c);
        $active=is_array($x['active']??null)?$x['active']:null;
        $build=is_array($x['build']??null)?$x['build']:null;
        if($build&&($build['started']??0)<time()-3600)$build=null;
        if(!$build&&$active&&($active['time']??0)>=time()-FV_ORDER_CACHE_TTL&&!$force)return fv_order_history_status(['active'=>$active]);
        if(!$build)$build=['started'=>time(),'before'=>gmdate('Y-m-d\TH:i:s',time()-1),'page'=>1,'expected'=>null,'rows'=>[]];
        $r=$http($c,null,['context'=>'view','page'=>$build['page'],'per_page'=>100,'status'=>'any','order'=>'asc','orderby'=>'id','before'=>$build['before'],'dates_are_gmt'=>'true','_fields'=>'id,customer_id,billing.email,date_created_gmt,date_paid_gmt,status']);
        if(!is_array($r['data']??null)||!array_is_list($r['data'])||count($r['data'])>100||!is_int($r['total']??null)||$r['total']<0||$r['total']>FV_ORDER_HISTORY_LIMIT)throw new FVOrderException('Klantgeschiedenis niet volledig beschikbaar.');
        if($build['expected']!==null&&$build['expected']!==$r['total']){
            fv_order_private_write($dir,'history',$c,['active'=>$active,'build'=>null]);
            throw new FVOrderException('Bestelgeschiedenis is gewijzigd tijdens het ophalen. Start opnieuw.');
        }
        $build['expected']=$r['total'];
        foreach($r['data'] as $o){
            $id=$o['id']??null;
            if(!is_int($id)||$id<1||isset($build['rows'][(string)$id])){
                fv_order_private_write($dir,'history',$c,['active'=>$active,'build'=>null]);
                throw new FVOrderException('Klantgeschiedenis bevat dubbele of ongeldige orders. Start opnieuw.');
            }
            $date=fv_order_date($o['date_created_gmt']??null);
            $build['rows'][(string)$id]=['ids'=>fv_order_identity($c,$o),'date'=>$date,'qualifies'=>fv_order_date($o['date_paid_gmt']??null)!==null||in_array($o['status']??null,['processing','completed'],true)];
        }
        $done=count($build['rows'])===$build['expected'];
        if(count($build['rows'])>$build['expected']||(!$done&&count($r['data'])<100)){
            fv_order_private_write($dir,'history',$c,['active'=>$active,'build'=>null]);
            throw new FVOrderException('Klantgeschiedenis niet volledig opgehaald. Start opnieuw.');
        }
        if($done){
            $active=['time'=>time(),'fetched_at'=>gmdate('c'),'count'=>count($build['rows']),'labels'=>fv_order_history_labels($build['rows'])];$build=null;
        }else $build['page']++;
        $value=['active'=>$active,'build'=>$build];fv_order_private_write($dir,'history',$c,$value);
        return fv_order_history_status($value);
    });
}
function fv_order_enrich_history(string $dir,array $c,array $result):array{
    $x=fv_order_private_read($dir,'history',$c);
    $active=$x['active']??null;
    $fresh=is_array($active)&&($active['time']??0)>=time()-FV_ORDER_CACHE_TTL;
    $missing=0;
    foreach($result['orders'] as &$o){$o['customer_type']=$fresh?($active['labels'][$o['source_order_id']]??'unknown'):'unknown';if($fresh&&!isset($active['labels'][$o['source_order_id']]))$missing++;}
    unset($o);$result['history_missing']=$missing;
    return $result;
}
