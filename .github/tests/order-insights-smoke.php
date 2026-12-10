<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require __DIR__.'/../../portal-orders.php';
require __DIR__.'/../../portal-order-insights.php';
function verify(bool $v,string $why):void{if(!$v)throw new RuntimeException($why);}
$dir=sys_get_temp_dir().'/fv-insights-'.bin2hex(random_bytes(6));mkdir($dir,0700);
$c=['version'=>1,'key'=>'ck_'.str_repeat('a',40),'secret'=>'cs_'.str_repeat('b',40),'tested_at'=>gmdate('c')];
$admin=['role'=>'admin','must_change'=>0];
try{
 fv_woo_write($dir,$c);
 $r=['id'=>123,'number'=>'FV-123','status'=>'completed','currency'=>'EUR','date_created_gmt'=>'2026-12-01T10:00:00','total'=>'89.95','billing'=>['first_name'=>'Fixture','last_name'=>'Customer','country'=>'NL','email'=>'not-stored@example.test'],'shipping'=>['country'=>'BE'],'meta_data'=>[
 ['key'=>'_wc_order_attribution_source_type','value'=>'organic'],['key'=>'_wc_order_attribution_utm_source','value'=>'google'],['key'=>'_wc_order_attribution_utm_medium','value'=>'organic'],['key'=>'_wc_order_attribution_utm_campaign','value'=>'Winter campaign'],['key'=>'_wc_order_attribution_referrer','value'=>'https://example.test/?secret=1'],['key'=>'_mollie_payment_id','value'=>'secret payment data']
 ],'line_items'=>[['name'=>'Fixture oil','quantity'=>2,'total'=>'80.00','image'=>['src'=>'https://finalvit.com/wp-content/uploads/2026/12/oil.jpg']]]];
 $o=fv_woo_normalize($r,true);
 verify($o['customer_display']==='Fixture Customer'&&$o['billing_country']==='NL'&&$o['country']==='BE','Preserve name and distinguish billing/shipping country');
 verify($o['attribution']===['type'=>'organic','source'=>'google','medium'=>'organic','campaign'=>'Winter campaign'],'Attribution allowlist');
 verify($o['items'][0]['thumbnail']==='https://finalvit.com/wp-content/uploads/2026/12/oil.jpg','Valid thumbnail');
 foreach(['http://finalvit.com/wp-content/uploads/x.jpg','https://evil.test/wp-content/uploads/x.jpg','https://finalvit.com/wp-content/uploads/../x.jpg','https://finalvit.com/wp-content/uploads/x.svg','https://finalvit.com/wp-content/uploads/x.jpg?secret=1'] as $bad)verify(fv_order_thumbnail($bad)===null,'Unsafe thumbnail rejected');
 $p=['orders'=>[fv_woo_normalize($r)],'page'=>1,'per_page'=>25,'total'=>1,'total_pages'=>1,'has_next'=>false,'fetched_at'=>gmdate('c')];
 $input=['page'=>1,'status'=>'all','search'=>''];
 verify(fv_order_cache_get($dir,$c,$input)===null,'Empty cache');
 fv_order_cache_put($dir,$c,$input,$p);
 verify(fv_order_cache_get($dir,$c,$input)===$p,'Cache retains order data and customer name');
 verify((fileperms(fv_order_private_path($dir,'pages'))&0777)===0600,'Private cache mode');
 verify(fv_order_cache_get($dir,$c,['page'=>2])===null,'Cache selection isolation');
 $different=$c;$different['secret']='cs_'.str_repeat('c',40);
 verify(fv_order_cache_get($dir,$different,$input)===null,'Credential generation isolation');
 $text=file_get_contents(fv_order_private_path($dir,'pages'));
 foreach(['not-stored@example.test','secret payment data','secret=1',$c['key'],$c['secret']] as $secret)verify(!str_contains($text,$secret),'Cache excludes unrelated sensitive data');
 $now=new DateTimeImmutable('2026-12-10T12:00:00+01:00');
 $bounds=fv_order_day_bounds($now);
 verify($bounds['start']==='2026-12-09T23:00:00Z'&&$bounds['end']==='2026-12-10T23:00:00Z','Amsterdam winter day boundaries');
 $spring=fv_order_day_bounds(new DateTimeImmutable('2026-03-29T12:00:00+02:00'));
 verify($spring['start']==='2026-03-28T23:00:00Z'&&$spring['end']==='2026-03-29T22:00:00Z','DST spring day boundary');
 $paid=['id'=>1,'status'=>'completed','currency'=>'EUR','total'=>'48.45','date_created_gmt'=>'2026-12-10T08:39:00','date_paid_gmt'=>'2026-12-10T08:40:00'];
 $today=fv_order_today($c,static function($c,$id,$q)use($paid){
  verify($q['dates_are_gmt']==='true'&&$q['after']==='2026-12-09T22:59:59','Correct source date query');
  $rows=[$paid,array_replace($paid,['id'=>2,'status'=>'processing','total'=>'10.10']),array_replace($paid,['id'=>3,'status'=>'pending','date_paid_gmt'=>null]),array_replace($paid,['id'=>4,'status'=>'refunded']),array_replace($paid,['id'=>5,'currency'=>'GBP','total'=>'2.50']),array_replace($paid,['id'=>6,'date_created_gmt'=>'2026-12-10T23:00:00'])];
  return ['data'=>$rows,'total'=>count($rows),'pages'=>1];
 },$now);
 verify($today['amounts']===[['currency'=>'EUR','amount'=>'58.55'],['currency'=>'GBP','amount'=>'2.50']]&&$today['count']===3,'Exact cents, exclude unpaid/refunded/outside day, separate currencies');
 try{fv_order_today($c,static fn()=>['data'=>[$paid],'total'=>2,'pages'=>1],$now);throw new LogicException('Incomplete sales accepted');}catch(FVOrderException){}
 $ids=fv_order_identity($c,['customer_id'=>7,'billing'=>['email'=>' TEST@example.test ']]);
 $guest=fv_order_identity($c,['customer_id'=>0,'billing'=>['email'=>'test@example.test']]);
 verify(count($ids)===2&&count($guest)===1&&$ids[1]===$guest[0],'Account and guest email match');
 $rows=[['id'=>1,'customer_id'=>0,'billing'=>['email'=>'test@example.test'],'date_created_gmt'=>'2026-11-01T10:00:00','date_paid_gmt'=>'2026-11-01T10:01:00','status'=>'completed'],['id'=>123,'customer_id'=>7,'billing'=>['email'=>'TEST@example.test'],'date_created_gmt'=>'2026-12-01T10:00:00','date_paid_gmt'=>'2026-12-01T10:01:00','status'=>'completed'],['id'=>124,'customer_id'=>0,'billing'=>['email'=>'other@example.test'],'date_created_gmt'=>'2026-12-01T10:00:00','date_paid_gmt'=>'2026-12-01T10:01:00','status'=>'completed'],['id'=>125,'customer_id'=>0,'billing'=>[],'date_created_gmt'=>'2026-12-01T10:00:00','status'=>'completed']];
 foreach($rows as &$row){$row['total']='89.95';$row['currency']='EUR';}unset($row);
 $h=fv_order_history_step($dir,$c,false,static fn()=>['data'=>$rows,'total'=>4,'pages'=>1]);
 verify($h['complete']&&$h['fresh']&&!$h['building']&&$h['processed']===4,'Complete verified history');
 $enriched=fv_order_enrich_history($dir,$c,$p);
 verify($enriched['orders'][0]['customer_type']==='returning'&&$enriched['history_missing']===0,'Returning guest recognized');
 $state=fv_order_private_read($dir,'history',$c);
 verify($state['active']['labels'][1]==='new'&&$state['active']['labels'][124]==='new'&&$state['active']['labels'][125]==='unknown'&&$state['build']===null,'New and unknown distinguished');
 // A registered but unpaid record is not an acquisition. Duplicated payment records
 // count once, and repeat buyers can be recognised across account/email transitions.
 $fixture=static function(int $id,string $paid,string $email,int $account,string $ref,string $status='completed',string $medium='organic')use($c):array{
    return fv_order_history_row($c,['id'=>$id,'customer_id'=>$account,'billing'=>['email'=>$email],'date_created_gmt'=>'2026-10-01T10:00:00','date_paid_gmt'=>$paid?:null,'status'=>$status,'payment_method'=>'fixture','transaction_id'=>$ref,'total'=>'20.00','currency'=>'EUR','meta_data'=>[['key'=>'_wc_order_attribution_utm_medium','value'=>$medium]]]);
 };
 $a=fv_order_history_analyse([
    1=>$fixture(1,'','new@example.test',99,'','pending'),
    2=>$fixture(2,'2026-10-20T10:00:00','old@example.test',0,'p1'),
    3=>$fixture(3,'2026-11-15T10:00:00','new@example.test',99,'p2','completed','cpc'),
    4=>$fixture(4,'2026-11-15T10:00:00','new@example.test',99,'p2','completed','cpc'),
    5=>$fixture(5,'2026-11-16T10:00:00','old@example.test',15,'p3'),
    6=>$fixture(6,'2026-11-17T10:00:00','changed@example.test',15,'p4'),
    7=>$fixture(7,'','uncertain@example.test',10,'','completed'),
    8=>$fixture(8,'2026-11-18T10:00:00','uncertain@example.test',10,'p5'),
    9=>$fixture(9,'2026-11-19T10:00:00','organic@example.test',0,'p6'),
    10=>$fixture(10,'2026-11-20T10:00:00','refund@example.test',0,'p7','refunded'),
 ]);
 verify($a['labels'][1]==='not_purchase'&&$a['labels'][3]==='new'&&$a['labels'][4]==='duplicate','Registration and duplicate payment do not create extra acquisition');
 verify($a['labels'][5]==='returning'&&$a['labels'][6]==='returning'&&$a['labels'][8]==='unknown'&&$a['labels'][10]==='not_purchase','Transitive guest/account identity, uncertain history, refunded exclusion');
 $active=['schema'=>FV_ORDER_HISTORY_SCHEMA,'through'=>'2026-12-10T11:00:00Z','fetched_at'=>'2026-12-10T11:00:00Z']+$a;
 $g=fv_order_growth($active,$now);
 verify($g['start']==='2026-11-12'&&$g['end']==='2026-12-09'&&$g['current']['new']===2&&$g['current']['returning']===2&&$g['current']['unknown']===1&&$g['current']['duplicates']===1&&$g['previous']['new']===1&&$g['growth_pct']===100.0,'Equal full-day growth windows and unique purchases');
 verify($g['current']['origin']['paid']===1&&$g['current']['origin']['organic']===1,'First-purchase attribution only');
 verify($g['current']['customers']===['new'=>2,'returning'=>1,'unknown'=>1,'total'=>4],'Unique customer mix differs from repeat purchase count');
 verify($a['lifetime']===['records'=>10,'customers'=>4,'returning_customers'=>1,'confirmed_purchases'=>6,'unidentified_purchases'=>0,'conflicting_groups'=>0],'Lifetime distinct buying customers and order record counts');
 verify($a['purchase_counts'][2]===3&&$a['purchase_counts'][5]===3&&$a['purchase_counts'][6]===3&&!isset($a['purchase_counts'][4]),'Lifetime purchase counts include linked guest/account, exclude duplicate');
 verify($enriched['orders'][0]['customer_purchase_count']===2,'List enrichment includes lifetime purchase count');
 $custom=fv_order_growth($active,$now,['period'=>'custom','from'=>'2026-11-15','to'=>'2026-11-17']);
 verify($custom['days']===3&&$custom['previous_start']==='2026-11-12'&&$custom['previous_end']==='2026-11-14','Custom range inclusive with equal comparison period');
 verify($custom['current']['customers']['new']===1&&$custom['current']['customers']['returning']===1&&$custom['current']['returning']===2,'Distinct repeat buyers and repeat orders for custom dates');
 $week=fv_order_growth($active,$now,['period'=>'7']);
 verify($week['days']===7&&$week['start']==='2026-12-03'&&$week['end']==='2026-12-09'&&$week['growth_pct']===null,'Seven full days without invented growth when prior is zero');
 $within=fv_order_growth($active,$now,['period'=>'custom','from'=>'2026-10-20','to'=>'2026-11-17']);
 verify($within['current']['customers']['new']===2&&$within['current']['customers']['returning']===0&&$within['current']['returning']===2,'First-time and repeat in same window counted once as new customer');
 foreach([['period'=>7],['period'=>'0'],['period'=>'custom','from'=>'2026-02-30','to'=>'2026-03-01'],['period'=>'custom','from'=>'2026-12-10','to'=>'2026-12-10'],['period'=>'custom','from'=>'2026-12-09','to'=>'2026-12-08']] as $bad){
  try{fv_order_period_selection($bad,$now);throw new LogicException('Invalid period accepted');}catch(InvalidArgumentException){}
 }
 $stale=array_replace($active,['through'=>'2026-12-08T11:00:00Z']);
 verify(fv_order_growth($stale,$now,['period'=>'custom','from'=>'2026-12-01','to'=>'2026-12-09'])===null,'Incomplete cached custom date range not silently truncated');
 $status=fv_order_history_status(['active'=>$active+['time'=>time(),'count'=>10]],['period'=>'custom','from'=>'2026-11-15','to'=>'2026-11-17']);
 verify(!isset($status['customers'],$status['purchase_counts'],$status['labels'])&&$status['lifetime']['customers']===4&&$status['growth']['days']===3,'Only aggregates exposed to analytics API');
 verify(fv_order_growth(['schema'=>1])===null,'Old metric schema invalidated');
 $same=array_replace($paid,['payment_method'=>'fixture','transaction_id'=>'same-paid']);
 $dayDedup=fv_order_today($c,static fn()=>['data'=>[$same,array_replace($same,['id'=>2])],'total'=>2,'pages'=>1],$now);
 verify($dayDedup['count']===1&&$dayDedup['amounts'][0]['amount']==='48.45','Day totals deduplicate payment records');
 $raw=file_get_contents(fv_order_private_path($dir,'history'));
 verify(!str_contains($raw,'example.test')&&str_contains($raw,$guest[0]),'Incremental cache retains only pseudonymous identity hashes');
 $prior=fv_order_prior_list($state['active'],'finalvit:woocommerce:123');
 verify($prior['available']&&$prior['total']===1&&$prior['orders'][0]['source_order_id']==='1','Prior guest order matched by email; no unrelated orders');
 verify(!isset($prior['orders'][0]['ids'],$prior['orders'][0]['payment']),'Prior endpoint excludes identity and payment hashes');
 verify(!fv_order_prior_list($state['active'],'finalvit:woocommerce:999')['available'],'New order not yet indexed is not an empty history');
 $calls=[];$changed=array_replace($rows[1],['date_modified_gmt'=>gmdate('Y-m-d\TH:i:s',time()-2),'status'=>'refunded']);
 $delta=fv_order_history_step($dir,$c,true,static function($c,$id,$q)use(&$calls,$changed){
    $calls[]=$q;
    if($q['_fields']==='id')return ['data'=>[['id'=>1]],'total'=>4,'pages'=>4];
    verify(isset($q['modified_after'],$q['modified_before'])&&!isset($q['before']),'Incremental query uses modification window');
    return ['data'=>[$changed],'total'=>1,'pages'=>1];
 });
 verify(count($calls)===2&&$delta['mode']==='delta'&&$delta['last_changes']===1&&$delta['cached_records']===4,'One changed record plus tiny count check, not full reload');
 $after=fv_order_enrich_history($dir,$c,$p);
 verify($after['orders'][0]['customer_type']==='not_purchase','Refund changes cached classification');
 $afterState=fv_order_private_read($dir,'history',$c);
 verify(count($afterState['active']['rows'])===4,'Unchanged records retained');
 $noCalls=fv_order_history_step($dir,$c,false,static function(){throw new LogicException('Fresh cache must not call WooCommerce');});
 verify($noCalls['fresh'],'Fresh index reused without remote call');
 $expired=$afterState;$expired['active']['time']=time()-3600;
 fv_order_private_write($dir,'history',$c,$expired);
 verify(fv_order_enrich_history($dir,$c,$p)['orders'][0]['customer_type']==='not_purchase','Stale local labels remain available');
 $migration=$afterState;$migration['active']['schema']=3;unset($migration['active']['rows']);
 verify(fv_order_history_status($migration)['complete']&&!fv_order_history_status($migration)['fresh'],'Schema 3 metrics remain visible during migration');
 // A subsequent change set adds a new record without reloading the original rows.
 $newOrder=array_replace($rows[1],['id'=>999,'date_created_gmt'=>gmdate('Y-m-d\TH:i:s',time()-60),'date_paid_gmt'=>gmdate('Y-m-d\TH:i:s',time()-59),'date_modified_gmt'=>gmdate('Y-m-d\TH:i:s',time()-2)]);
 $newSync=fv_order_history_step($dir,$c,true,static function($c,$id,$q)use($newOrder){
    if($q['_fields']==='id')return ['data'=>[['id'=>1]],'total'=>5,'pages'=>5];
    verify(isset($q['modified_after']),'New order uses delta');return ['data'=>[$newOrder],'total'=>1,'pages'=>1];
 });
 verify($newSync['cached_records']===5&&$newSync['last_changes']===1,'New order appended to local history');
 $newState=fv_order_private_read($dir,'history',$c);
 verify($newState['active']['labels'][999]==='returning'&&$newState['active']['purchase_counts'][999]===2,'New order classified using retained history');
 try{fv_order_history_step($dir,$c,true,static function(){throw new FVOrderException('offline');});throw new LogicException('Failure ignored');}catch(FVOrderException){}
 verify(fv_order_private_read($dir,'history',$c)['active']===$newState['active'],'Failed sync retains committed state');
 // If the source has fewer orders, request a full reconciliation on the next step.
 $reconcile=fv_order_history_step($dir,$c,true,static function($c,$id,$q){
    return $q['_fields']==='id'?['data'=>[['id'=>1]],'total'=>4,'pages'=>4]:['data'=>[],'total'=>0,'pages'=>0];
 });
 verify($reconcile['building']&&$reconcile['mode']==='full'&&$reconcile['cached_records']===5,'Count mismatch schedules reconciliation without losing local history');
 $reconciled=fv_order_history_step($dir,$c,false,static function($c,$id,$q)use($rows){
    verify(isset($q['before'])&&!isset($q['modified_after']),'Reconciliation uses complete bounded order list');return ['data'=>$rows,'total'=>4,'pages'=>1];
 });
 verify($reconciled['mode']==='full'&&$reconciled['cached_records']===4,'Full reconciliation removes absent orders');
 $missing=$p;$missing['orders'][0]['source_order_id']='999';
 verify(fv_order_enrich_history($dir,$c,$missing)['orders'][0]['customer_type']==='unknown','New unindexed order not guessed');
 fv_woo_disconnect($dir,$admin);
 verify(!file_exists(fv_order_private_path($dir,'pages'))&&!file_exists(fv_order_private_path($dir,'history')),'Disconnect purges cache');
 echo "Order insights: names, allowlisted attribution, safe thumbnails, private cache, day sales and guest-aware history OK\n";
}finally{foreach(glob($dir.'/*')?:[] as $f)@unlink($f);@rmdir($dir);}
