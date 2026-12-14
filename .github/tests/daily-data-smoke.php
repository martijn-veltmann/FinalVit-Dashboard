<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit(1);
require __DIR__.'/../../portal-daily-data.php';

function daily_assert(bool $ok,string $message):void {if (!$ok) throw new LogicException($message);}
daily_assert(fv_daily_due(new DateTimeImmutable('2026-12-14T03:59:59Z'))===null,'Winter before 05:00');
daily_assert(fv_daily_due(new DateTimeImmutable('2026-12-14T04:00:00Z'))==='2026-12-14','Winter daily due');
daily_assert(fv_daily_due(new DateTimeImmutable('2026-07-14T03:00:00Z'))==='2026-07-14','Summer daily due');
daily_assert(fv_daily_run_state(['success','skipped'])==='complete','Skipped unconfigured sources do not fail a run');
daily_assert(fv_daily_run_state(['success','error'])==='partial','Failed source does not hide successful reports');
daily_assert(fv_daily_run_state(['error','skipped'])==='failed','All attempted sources failed');
daily_assert(fv_daily_run_state(['skipped'])==='no_data','No configured sources');
$start=strtotime('2026-12-14T04:00:00Z');
$old=['synced_at'=>'2026-12-13T04:00:00Z','views'=>0];
$new=['synced_at'=>'2026-12-14T04:00:00Z','views'=>0];
$entry=['central'=>true,'state'=>'success','token'=>'never-export','accounts'=>[
    ['id'=>'111','language'=>'nl','report'=>$new,'token'=>'never-export'],
    ['id'=>'222','language'=>'en','report'=>$old,'access_token'=>'never-export'],
]];
$p=fv_daily_public_report($entry);
daily_assert(!str_contains(json_encode($p,JSON_THROW_ON_ERROR),'never-export'),'Credential fields are not archived');
daily_assert(fv_daily_payload_at($p)==='2026-12-13T04:00:00+00:00','Group report timestamp is oldest');
daily_assert(fv_daily_result('success','OK',$p,$start)['outcome']==='partial','Green connection with old report is not fresh');
$p['accounts'][1]['report']=$new;
daily_assert(fv_daily_result('success','OK',$p,$start)['fresh'],'New reports can be all zero and still fresh');
$p['accounts'][1]['report']=null;
daily_assert(fv_daily_payload_at($p)===null,'Missing report is not zero or fresh');
daily_assert(!fv_daily_result('error','API error',['report'=>$new],$start)['fresh'],'Failed attempt cannot certify freshness');
$woo=fv_daily_woo_summary(['lifetime'=>['customers'=>10],'growth'=>['days'=>28],'rows'=>[['email'=>'private@example.test']],'customers'=>['private']]);
daily_assert(!isset($woo['rows'],$woo['customers'])&&!str_contains(json_encode($woo,JSON_THROW_ON_ERROR),'private'),'WooCommerce snapshot stores aggregates only');
$gsc=fv_daily_gsc_summary(['fetched_at'=>'2026-12-14T04:00:00Z','rows'=>[
    ['page'=>'https://finalvit.com/product/x/?secret=private','country'=>'NL','clicks'=>2,'impressions'=>10,'position'=>3],
    ['page'=>'https://finalvit.com/product/y/','country'=>'DE','clicks'=>1,'impressions'=>30,'position'=>7],
]]);
daily_assert($gsc['clicks_in_returned_rows']===3&&$gsc['impressions_in_returned_rows']===40&&$gsc['weighted_position_in_returned_rows']===6.0,'Search Console weighted measures');
daily_assert(!str_contains(json_encode($gsc,JSON_THROW_ON_ERROR),'secret'),'Search Console snapshot excludes URL query parameters');
echo "Daily data schedule, report freshness, account isolation and aggregate privacy OK\n";
