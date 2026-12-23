<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../../portal-auth.php';
require_once __DIR__.'/../../portal-daily-data.php';
require_once __DIR__.'/../../portal-daily-view.php';
// Synthetic fixture only, used by the real browser and PHP tests; no production data.
function fv_daily_fixture(string $view='overview',string $scope='finalvit',string $lang='nl',?int $run=null,bool $pending=false,bool $latestNew=false,bool $partialWoo=false):void{
    $channelNames=['holomed'=>'Holomed','finalvit'=>'FinalVit','levertraan'=>'Levertraan'];
    $runRow=static fn(int $id,string $state,string $at):array=>['id'=>$id,'kind'=>$id===103?'manual':'daily','local_date'=>'2026-12-15','state'=>$state,'requested_at'=>$at,'started_at'=>$state==='queued'?null:$at,'finished_at'=>$state==='complete'?$at:null];
    $runs=[$runRow(101,'complete','2026-12-15 04:00:00'),$runRow(98,'complete','2026-12-14 04:00:00')];
    if($latestNew)array_unshift($runs,$runRow(103,$pending?'running':'complete','2026-12-15 08:30:00'));
    $selected=$runs[0];
    foreach($runs as $r)if($run===$r['id'])$selected=$r;
    $old=$selected['id']===98;$active=$selected['state']==='running';
    $reports=[];$groups=[];
    $sources=$old?array_slice(FV_DAILY_SOURCES,0,10):FV_DAILY_SOURCES;
    foreach($channelNames as $channel=>$name){
        foreach($active?array_slice($sources,0,3):$sources as $source){
            $outcome=$channel==='finalvit'?($source==='ads_audit'?'partial':'success'):'skipped';
            $reports[]=['channel_id'=>$channel,'source'=>$source,'outcome'=>$outcome,'fresh'=>$outcome==='success'?1:0,'report_at'=>$outcome==='skipped'?null:$selected['requested_at'],'message'=>$channel==='finalvit'?'Fixture <controle>':'Nog niet ingericht'];
        }
        if($active)break;
    }
    if(!$old&&!$active){
        $period=['start'=>'2026-11-17','end'=>'2026-12-14'];
        $table=['state'=>'success','currency'=>'EUR','time_zone'=>'Europe/Amsterdam','row_count'=>2,'returned_rows'=>2,'flags'=>[],'labels_reduced'=>false];
        $groups['finalvit']=[
            'woo'=>['outcome'=>'success','fresh'=>true,'report'=>['state'=>'success','orders'=>84,'period'=>$period,'time_zone'=>'Europe/Amsterdam','by_currency'=>['EUR'=>['orders'=>84,'gross_order_total'=>1234.56]],'by_recorded_origin'=>[]]],
            'ga4_detail'=>['outcome'=>'success','fresh'=>true,'report'=>['period'=>$period,'tables'=>[
                'totals'=>array_replace($table,['row_count'=>1,'returned_rows'=>1,'rows'=>[['ecommercePurchases'=>75,'purchaseRevenue'=>1000]]]),
                'sessions_by_channel'=>$table+['rows'=>[['sessionDefaultChannelGroup'=>'Organic Search','sessions'=>100,'ecommercePurchases'=>51],['sessionDefaultChannelGroup'=>'Paid Search','sessions'=>25,'ecommercePurchases'=>3]]],
            ]]],
            'gtm'=>['outcome'=>'success','fresh'=>true,'report'=>['public_id'=>'GTM-FIXTURE','version'=>'7','counts'=>['tags'=>6,'triggers'=>8,'variables'=>9]]],
            'ads_audit'=>['outcome'=>'partial','fresh'=>false,'report'=>['period'=>$period,'currency'=>'EUR','cost'=>100,'purchase_category_roas'=>null,'category_totals_match'=>false,'categories'=>[['category'=>'PURCHASE','conversions'=>3,'conversion_value'=>125]]]],
        ];
        if($partialWoo){
            // Explicit optional test case; the existing complete fixture stays unchanged.
            $groups['finalvit']['woo']['report']['state']='partial';
            $groups['finalvit']['ga4_detail']['report']['transaction_match']=[
                'state'=>'partial','period'=>$period,'flags'=>['woo_reference_partial'=>true],
                'woo_reference_state'=>'partial','woo_reference_exclusions'=>['ambiguous_payment_groups'=>1,'unverified_records'=>1,'invalid_records'=>0,'refunded_status_records'=>1],
                'woo_reference_orders'=>84,'matched_woo_orders'=>74,'woo_orders_not_seen_in_rows'=>10,
                'matched_orders_with_different_event_date'=>1,'ga4_ids_with_multiple_purchase_events'=>0,
                'ga4_events_without_usable_order_id'=>0,'ga4_events_outside_woo_reference'=>1,'ga4_events_unknown_to_woo_cache'=>0,
            ];
        }
    }
    fv_daily_ui_render($lang,$view,$scope,$channelNames,$runs,$selected,$reports,$groups,gmdate('Y-m-d H:i:s'),$pending,str_repeat('a',64),$run!==null);
}
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    fv_daily_fixture($argv[1]??'overview',$argv[2]??'finalvit',$argv[3]??'nl',isset($argv[4])&&$argv[4]!==''?(int)$argv[4]:null,($argv[5]??'0')==='1',($argv[6]??'0')==='1',($argv[7]??'0')==='1');
}
