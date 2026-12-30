<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require __DIR__.'/../../portal-orders.php';
require __DIR__.'/../../portal-order-insights.php';
function sales_check(bool $v,string $why):void{if(!$v)throw new RuntimeException($why);}
$c=['key'=>'ck_fixture','secret'=>'cs_fixture'];
$fixture=static function(int $id,string $paid,array $over=[])use($c):array{
 return fv_order_history_row($c,array_replace(['id'=>$id,'number'=>(string)$id,'status'=>'completed','currency'=>'EUR','total'=>'100.00','date_created_gmt'=>'2025-11-01T10:00:00','date_paid_gmt'=>$paid,'total_tax'=>'10.00','shipping_total'=>'5.00','discount_total'=>'2.00','refunds'=>[],'transaction_id'=>'fixture-'.$id,'payment_method'=>'fixture','billing'=>['email'=>'private@example.test']],$over));
};
$now=new DateTimeImmutable('2026-12-16T10:00:00+01:00');
$rows=[
 1=>$fixture(1,'2026-12-15T23:01:00',['refunds'=>[['id'=>20,'total'=>'-10.00','reason'=>'private refund reason']]]),
 2=>$fixture(2,'2026-12-16T07:00:00',['currency'=>'GBP','total'=>'30.00']),
 3=>$fixture(3,'2026-12-15T20:00:00',['status'=>'refunded','refunds'=>[['id'=>21,'total'=>'-100.00']]]),
 4=>$fixture(4,'2026-11-30T22:00:00',['total'=>'50.00']),
 5=>$fixture(5,'2026-12-16T06:00:00',['status'=>'pending','date_paid_gmt'=>null]),
];
$active=['schema'=>FV_ORDER_HISTORY_SCHEMA,'rows'=>$rows,'count'=>count($rows),'fetched_at'=>'2026-12-16T08:30:00+00:00','through'=>'2026-12-16T08:29:00Z'];
$s=fv_sales_report($active,$now);
sales_check($s['state']==='available'&&$s['as_of_day']==='2026-12-16','Fresh complete cache');
$t=$s['periods']['today'];sales_check($t['orders']===2&&$t['by_currency']['EUR']['after_refunds']==='90.00'&&$t['by_currency']['GBP']['after_refunds']==='30.00','Amsterdam paid date, separate currencies and partial refund');
sales_check($t['by_currency']['EUR']['tax_before_refunds']==='10.00'&&$t['by_currency']['EUR']['ex_tax_before_refunds']==='90.00','Original VAT separate');
$y=$s['periods']['yesterday']['by_currency']['EUR'];sales_check($y['gross']==='100.00'&&$y['refunds']==='100.00'&&$y['after_refunds']==='0.00'&&$y['fully_refunded_orders']===1,'Fully refunded order not lost');
sales_check($s['periods']['year']['by_currency']['EUR']['after_refunds']==='140.00'&&$s['periods']['month']['by_currency']['EUR']['after_refunds']==='90.00','Period sums use same base, no overlapping snapshots');
sales_check($s['calendar_months']['2026-12']['by_currency']['EUR']['after_refunds']==='90.00'&&$s['calendar_months']['2026-12']['open_month'],'Shared current-month period');
sales_check($s['calendar_months']['2026-11']['by_currency']['EUR']['after_refunds']==='50.00'&&!$s['calendar_months']['2026-11']['open_month'],'Prior closed month from identical cache');
sales_check($s['ytd_closed_days']['2026']['end']==='2026-12-15'&&$s['ytd_closed_days']['2026']['by_currency']['EUR']['after_refunds']==='50.00','YTD excludes current partial day');
sales_check($s['ytd_closed_days']['2025']['end']==='2025-12-15'&&!isset($s['calendar_months']['2027-01']),'Like-for-like year periods and no future months');
$json=json_encode($s,JSON_THROW_ON_ERROR);
foreach(['private@example.test','private refund reason','fixture-1','payment','transaction_id'] as $v)if($v!=='payment')sales_check(!str_contains($json,$v),'Private source values excluded');
$bad=$active;$bad['rows'][6]=$fixture(6,'2026-12-16T07:00:00',['refunds'=>null]);$bad['count']++;
$s2=fv_sales_report($bad,$now);sales_check($s2['periods']['today']['state']==='partial'&&$s2['periods']['today']['unverified_records']===1,'Missing refund data is not zero');
$dupe=$active;$dupe['rows'][6]=$fixture(6,'2026-12-16T07:00:00',['transaction_id'=>'fixture-1']);$dupe['count']++;
$s3=fv_sales_report($dupe,$now);sales_check($s3['periods']['today']['state']==='partial'&&!isset($s3['periods']['today']['by_currency']['EUR']),'Ambiguous payment groups excluded, not double counted');
$copies=$active;$copies['rows'][6]=$fixture(6,'2026-12-15T23:01:00',['transaction_id'=>'fixture-1','refunds'=>[['id'=>22,'total'=>'-10.00']]]);$copies['count']++;
$s4=fv_sales_report($copies,$now);sales_check($s4['periods']['today']['orders']===2&&$s4['periods']['today']['by_currency']['EUR']['after_refunds']==='90.00','Identical financial payment copies counted once');
$copies['rows'][6]['finance']['refunds']=2000;
$s5=fv_sales_report($copies,$now);sales_check($s5['periods']['today']['state']==='partial'&&!isset($s5['periods']['today']['by_currency']['EUR']),'Conflicting refunds remain excluded');
$old=$active;$old['schema']=4; sales_check(fv_sales_report($old,$now)['state']==='unavailable','Old schema not treated as financial cache');
sales_check(fv_sales_report($active,$now->modify('+2 days'))['state']==='stale','Stale data visibly marked');
sales_check(fv_sales_cents('2.1000')===210&&fv_sales_cents('2.101')===null&&fv_sales_cents('-0.01')===-1,'No silent rounding');
sales_check(fv_sales_local_day('2026-03-29T22:00:00Z',new DateTimeZone('Europe/Amsterdam'))==='2026-03-30','DST day boundary');
echo "Paid sales: payment dates, refund reconciliation, coverage, currency separation and privacy OK\n";

// In-memory synthetic run history. The deployed portal still uses its existing MariaDB tables.
if(in_array('sqlite',PDO::getAvailableDrivers(),true)){
    $db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE fv_daily_runs(id INTEGER PRIMARY KEY,kind TEXT,state TEXT,finished_at TEXT)");
    $db->exec("CREATE TABLE fv_daily_reports(run_id INTEGER,channel_id TEXT,source TEXT,outcome TEXT,observed_at TEXT)");
    sales_check(fv_sales_worker_status($db)===[],'No fabricated status before the first run');
    $db->exec("INSERT INTO fv_daily_runs VALUES (1,'daily','partial','2026-01-02 04:01:00'),(2,'manual','complete','2026-01-02 09:01:00')");
    $db->exec("INSERT INTO fv_daily_reports VALUES (1,'finalvit','woo','error','2026-01-02 04:00:00'),(2,'finalvit','woo','success','2026-01-02 09:00:00')");
    $status=fv_sales_worker_status($db);
    sales_check($status['last_daily']['outcome']==='error'&&$status['last_daily']['observed_at']==='2026-01-02T04:00:00Z','Daily failure survives a manual refresh');
    sales_check($status['last_worker']['kind']==='manual'&&$status['last_worker']['outcome']==='success','Latest actual report still available');
    $db->exec("INSERT INTO fv_daily_runs VALUES (3,'daily','interrupted','2026-01-03 04:10:00'),(4,'daily','running',NULL)");
    $db->exec("INSERT INTO fv_daily_reports VALUES (3,'holomed','woo','success','2026-01-03 04:00:00'),(3,'finalvit','ga4','success','2026-01-03 04:05:00')");
    $status=fv_sales_worker_status($db);
    sales_check($status['last_daily']['run_id']===3&&$status['last_daily']['outcome']==='missing'&&$status['last_daily']['observed_at']===null&&$status['last_worker']['run_id']===2,'No unrelated or running source masks missing Woo report');
    $db->exec("UPDATE fv_daily_runs SET state='partial',finished_at='2026-01-04 04:02:00' WHERE id=4");
    $db->exec("INSERT INTO fv_daily_reports VALUES (4,'finalvit','woo','success','2026-01-04 04:00:00')");
    $status=fv_sales_worker_status($db);
    sales_check($status['last_daily']===$status['last_worker']&&$status['last_daily']['outcome']==='success','Woo recovers independently of other sources');
    echo "Paid sales worker status fixtures OK\n";
}else echo "Paid sales SQL fixtures skipped (PDO SQLite unavailable)\n";
