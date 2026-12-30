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

$trackingNow=new DateTimeImmutable('2026-12-15T10:00:00+01:00');
$period=fv_tracking_period($trackingNow);
daily_assert($period===['start'=>'2026-11-17','end'=>'2026-12-14'],'Tracking period contains 28 full Dutch dates');
$mockGa4=static function(string $url,string $token,array $body,bool $form):array{
    daily_assert($url==='https://analyticsdata.googleapis.com/v1beta/properties/1234:runReport'&&!$form,'Read-only assigned Analytics endpoint');
    $dims=array_column($body['dimensions']??[],'name');$metrics=array_column($body['metrics'],'name');
    $values=['date'=>'20261214','sessionDefaultChannelGroup'=>'Organic Search','sessionSource'=>'private@example.invalid','sessionMedium'=>'organic','firstUserDefaultChannelGroup'=>'Direct','countryId'=>'NL','eventName'=>'purchase'];
    if(in_array('eventName',$dims,true))daily_assert($body['dimensionFilter']['filter']===['fieldName'=>'eventName','inListFilter'=>['values'=>FV_TRACKING_EVENTS,'caseSensitive'=>true]],'Only relevant ecommerce events requested');
    return ['dimensionHeaders'=>array_map(static fn($v)=>['name'=>$v],$dims),'metricHeaders'=>array_map(static fn($v)=>['name'=>$v],$metrics),'rowCount'=>1,'metadata'=>['currencyCode'=>'EUR','timeZone'=>'Europe/Amsterdam'],'rows'=>[
        ['dimensionValues'=>array_map(static fn($v)=>['value'=>$values[$v]],$dims),'metricValues'=>array_map(static fn($v)=>['value'=>$v==='purchaseRevenue'?'-5':($v==='eventValue'?'0':'2')],$metrics)]
    ]];
};
$ga=fv_tracking_ga4_report('test-token','properties/1234',$mockGa4,$trackingNow);
daily_assert($ga['state']==='success'&&count($ga['tables'])===8,'Independent GA4 tables');
daily_assert($ga['tables']['totals']['rows'][0]['ecommercePurchases']===2.0&&$ga['tables']['totals']['rows'][0]['purchaseRevenue']===-5.0,'Purchase count and signed refunded revenue distinct');
daily_assert($ga['tables']['events']['rows'][0]['eventValue']===0.0,'Zero event value retained');
daily_assert($ga['tables']['sessions_by_source']['labels_reduced']&&!str_contains(json_encode($ga,JSON_THROW_ON_ERROR),'private@example.invalid'),'Unknown UTM label never retained');
$partialGa=fv_tracking_ga4_report('test-token','properties/1234',static function($url,$token,$body,$form)use($mockGa4){
    if(in_array('countryId',array_column($body['dimensions']??[],'name'),true))throw new RuntimeException('Mock upstream secret');
    $d=$mockGa4($url,$token,$body,$form);
    if(in_array('eventName',array_column($body['dimensions']??[],'name'),true))$d['metadata']['subjectToThresholding']=true;
    return $d;
},$trackingNow);
daily_assert($partialGa['state']==='partial'&&$partialGa['tables']['countries']['state']==='error'&&$partialGa['tables']['events']['state']==='partial'&&$partialGa['tables']['totals']['state']==='success','Failure and thresholding isolated');
daily_assert(!str_contains(json_encode($partialGa,JSON_THROW_ON_ERROR),'Mock upstream secret'),'Upstream exception not exported');
daily_assert($partialGa['tables']['events_by_day']['flags']['thresholded']&&$partialGa['tables']['events_by_day']['state']==='partial','Daily event coverage respects GA4 thresholds');

// Synthetic GA4 responses. A missing day or metric is not a reported zero.
$eventDayRow=static fn($day,$event,$count,$value)=>['dimensionValues'=>[['value'=>$day],['value'=>$event]],'metricValues'=>[['value'=>$count],['value'=>$value]]];
$dayCalls=[];
$dailyGa=fv_tracking_ga4_report('test-token','properties/1234',static function($url,$token,$body,$form)use($mockGa4,$eventDayRow,&$dayCalls){
    $d=$mockGa4($url,$token,$body,$form);
    if(array_column($body['dimensions']??[],'name')===['date','eventName']){
        $dayCalls[]=$body;
        $d['rows']=[
            $eventDayRow('20261211','view_item','7','0'),
            $eventDayRow('20261214','view_item','3','12.50'),
            $eventDayRow('20261214','begin_checkout','2',null),
        ];
        $d['rowCount']=3;
    }
    return $d;
},$trackingNow);
daily_assert(count($dayCalls)===1&&array_column($dayCalls[0]['metrics'],'name')===['eventCount','eventValue']&&$dayCalls[0]['dateRanges']===[['startDate'=>$period['start'],'endDate'=>$period['end']]]&&$dayCalls[0]['limit']==='500','One bounded day × event query in the same GA4 period');
$dailyTable=$dailyGa['tables']['events_by_day'];
daily_assert($dailyGa['state']==='partial'&&$dailyTable['flags']['missing_metrics']&&$dailyGa['tables']['events']['state']==='success','Missing daily metric does not discard the period report');
daily_assert($dailyTable['rows']===[
    ['date'=>'2026-12-14','eventName'=>'begin_checkout','eventCount'=>2.0,'eventValue'=>null],
    ['date'=>'2026-12-14','eventName'=>'view_item','eventCount'=>3.0,'eventValue'=>12.5],
    ['date'=>'2026-12-11','eventName'=>'view_item','eventCount'=>7.0,'eventValue'=>0.0],
],'Newest days first, no invented rows or substitution of zero for unknown');
foreach(['duplicate','unexpected','outside','empty','limited'] as $case){
    $checkGa=fv_tracking_ga4_report('test-token','properties/1234',static function($url,$token,$body,$form)use($mockGa4,$case){
        $d=$mockGa4($url,$token,$body,$form);
        if(array_column($body['dimensions']??[],'name')!==['date','eventName'])return $d;
        if($case==='duplicate'){$d['rows'][]=$d['rows'][0];$d['rowCount']=2;}
        if($case==='unexpected')$d['rows'][0]['dimensionValues'][1]['value']='private-event@example.invalid';
        if($case==='outside')$d['rows'][0]['dimensionValues'][0]['value']='20261215';
        if($case==='empty'){$d['rows']=[];$d['rowCount']=0;}
        if($case==='limited'){$d['rowCount']=2;$d['metadata']['timeZone']='UTC';}
        return $d;
    },$trackingNow);
    $checked=$checkGa['tables']['events_by_day'];
    daily_assert($checkGa['state']==='partial'&&$checkGa['tables']['events']['state']==='success'&&!str_contains(json_encode($checkGa,JSON_THROW_ON_ERROR),'private-event'),'Isolated daily event failure, no raw event labels');
    if($case==='limited')daily_assert($checked['state']==='partial'&&$checked['flags']['truncated']&&$checked['flags']['time_zone_mismatch'],'Incomplete daily report and different time zone flagged separately');
    elseif($case==='empty')daily_assert($checked['state']==='partial'&&$checked['flags']['empty']&&$checked['rows']===[],'Empty daily table remains unknown');
    else daily_assert($checked['state']==='error'&&$checked['rows']===[],'Malformed daily event dimensions rejected');
}
$badMeta=$mockGa4('https://analyticsdata.googleapis.com/v1beta/properties/1234:runReport','test-token',['metrics'=>[['name'=>'sessions']]],false);
$badMeta['rowCount']=2;
daily_assert(fv_tracking_ga4_table($badMeta,[],['sessions'],$period)['state']==='partial','Truncated rows cannot certify complete coverage');
$badMeta['rows']=[];$badMeta['rowCount']=0;
daily_assert(fv_tracking_ga4_table($badMeta,[],['sessions'],$period)['rows']===[],'Empty report not invented zero');

$gtm=fv_tracking_gtm_report('test-token','accounts/123/containers/456',static function($url,$token,$body,$form){
    daily_assert($url==='https://tagmanager.googleapis.com/tagmanager/v2/accounts/123/containers/456/versions:live'&&$body===null&&!$form,'Read published GTM version only');
    return ['path'=>'accounts/123/containers/456/versions/7','containerVersionId'=>'7','container'=>['publicId'=>'GTM-TEST12'],
        'variable'=>[['variableId'=>'9','name'=>'Private variable name','type'=>'v','parameter'=>[['key'=>'dataLayerVariableName','value'=>'ecommerce.transaction_id']]]],
        'trigger'=>[['triggerId'=>'8','name'=>'private trigger','type'=>'customEvent','customEventFilter'=>[['type'=>'equals','parameter'=>[['key'=>'arg1','value'=>'purchase']]]]]],
        'tag'=>[
            ['tagId'=>'1','name'=>'Private tag name','type'=>'gaawe','firingTriggerId'=>['8'],'parameter'=>[['key'=>'eventName','value'=>'purchase'],['key'=>'measurementId','value'=>'G-TEST123'],['key'=>'transactionId','value'=>'{{Private variable name}}']]],
            ['tagId'=>'2','type'=>'html','paused'=>true,'firingTriggerId'=>['8'],'parameter'=>[['key'=>'html','value'=>'private api-secret raw-html']]],
        ]];
});
daily_assert($gtm['state']==='success'&&$gtm['version']==='7'&&$gtm['literal_event_candidates']['purchase']===['1'],'Published GTM candidates exclude paused tags');
daily_assert($gtm['tags'][0]['signals']['variable_ids']===['9']&&$gtm['variables'][0]['signals']['fields']===['ecommerce.transaction_id'],'GTM variable references and ecommerce fields');
daily_assert(!str_contains(strtolower(json_encode($gtm,JSON_THROW_ON_ERROR)),'private'),'GTM raw names and custom HTML never exported');

$adsBase=['customer'=>'1234567890','manager'=>'','report'=>['start'=>$period['start'],'end'=>$period['end'],'currency'=>'EUR','time_zone'=>'Europe/Amsterdam','synced_at'=>'2026-12-15T04:00:00Z','cost'=>100,'conversions'=>3,'conversion_value'=>200]];
$mockAds=static function($url,$token,$body,$form,$headers){
    daily_assert(str_contains($url,'/customers/1234567890/googleAds:search')&&!$form,'Read-only Ads search');
    if(str_contains($body['query'],'FROM conversion_action'))return ['results'=>[
        ['conversionAction'=>['id'=>'1','category'=>'PURCHASE','status'=>'ENABLED','type'=>'WEBPAGE','primaryForGoal'=>true,'countingType'=>'MANY_PER_CLICK','googleAnalytics4Settings'=>['eventName'=>'purchase'],'name'=>'private name']],
        ['conversionAction'=>['id'=>'2','category'=>'ADD_TO_CART','status'=>'ENABLED','primaryForGoal'=>false,'countingType'=>'ONE_PER_CLICK']],
    ]];
    return ['results'=>[
        ['segments'=>['conversionActionCategory'=>'PURCHASE'],'metrics'=>['conversions'=>1,'conversionsValue'=>150,'allConversions'=>1,'allConversionsValue'=>150]],
        ['segments'=>['conversionActionCategory'=>'ADD_TO_CART'],'metrics'=>['conversions'=>2,'conversionsValue'=>50,'allConversions'=>2,'allConversionsValue'=>50]],
    ]];
};
$ads=fv_tracking_ads_report($adsBase,'test-token',$mockAds,strtotime('2026-12-15T03:59:00Z'),$trackingNow);
daily_assert($ads['state']==='success'&&$ads['purchase_category_roas']===1.5&&$ads['category_totals_match']===true,'Only purchase category value used for attributed ROAS');
daily_assert($ads['actions'][0]['primary']===true&&$ads['actions'][1]['primary']===false&&!str_contains(json_encode($ads,JSON_THROW_ON_ERROR),'private name'),'Conversion settings preserved without arbitrary names');
$adsBase['report']['conversion_value']=201;
$ads=fv_tracking_ads_report($adsBase,'test-token',$mockAds,strtotime('2026-12-15T03:59:00Z'),$trackingNow);
daily_assert($ads['state']==='partial'&&$ads['purchase_category_roas']===null,'Mismatched conversion categories suppress derived ROAS');
$ads=fv_tracking_ads_report($adsBase,'test-token',$mockAds,strtotime('2026-12-15T04:01:00Z'),$trackingNow);
daily_assert($ads['actions_state']==='success'&&$ads['categories_state']==='error'&&$ads['purchase_category_roas']===null,'Stale spend not reused');

$wooRow=['paid'=>'2026-12-14T12:00:00Z','created'=>'2026-12-14T11:00:00Z','qualifies'=>true,'uncertain'=>false,'refunded'=>false,'origin'=>'organic','amount'=>'100.50','currency'=>'EUR','payment'=>'private-payment-1','ids'=>['private-identity']];
$wooActive=['schema'=>FV_ORDER_HISTORY_SCHEMA,'through'=>'2026-12-15T04:00:00Z','fetched_at'=>'2026-12-15T04:00:00Z','rows'=>[
    $wooRow,
    array_replace($wooRow,['payment'=>'private-payment-2','currency'=>'GBP','origin'=>'paid','amount'=>'20']),
    array_replace($wooRow,['payment'=>'private-duplicate']),
    array_replace($wooRow,['payment'=>'private-duplicate']),
    array_replace($wooRow,['payment'=>'private-refund','qualifies'=>false,'refunded'=>true]),
    array_replace($wooRow,['payment'=>'private-unverified','qualifies'=>false,'uncertain'=>true]),
]];
$reference=fv_tracking_woo_reference($wooActive,$period);
daily_assert($reference['orders']===2&&$reference['by_currency']['EUR']['gross_order_total']===100.5&&$reference['by_currency']['GBP']['gross_order_total']===20.0,'Woo amounts grouped by currency, no ambiguity included');
daily_assert($reference['by_recorded_origin']['organic']['EUR']['orders']===1&&$reference['by_recorded_origin']['paid']['GBP']['orders']===1,'All qualifying paid groups retain Woo-recorded origin');
daily_assert($reference['state']==='partial'&&$reference['excluded_ambiguous_payment_groups']===1&&$reference['unverified_records']===1&&$reference['refunded_status_records']===1,'Woo uncertainty/refund exclusions visible');
daily_assert(!str_contains(json_encode($reference,JSON_THROW_ON_ERROR),'private'),'No Woo identity or payment key exported');

require_once __DIR__.'/../../portal-auth.php';
require_once __DIR__.'/../../portal-tracking-view.php';
daily_assert(fv_tracking_view_value('<script>alert(1)</script>')==='&lt;script&gt;alert(1)&lt;/script&gt;','View escapes untrusted labels');
ob_start();fv_tracking_view_ga4($partialGa);$html=ob_get_clean();
daily_assert(str_contains($html,'E-commerce-events')&&str_contains($html,'Dekkingswaarschuwingen')&&!str_contains($html,'private@example.invalid'),'Partial GA4 tables rendered safely');
echo "Tracking report scopes, privacy, uncertainty, read-only calls, Woo reference and Ads purchase category checks OK\n";

$releaseIndex=(string)file_get_contents(__DIR__.'/../../index.html');
$releaseView=(string)file_get_contents(__DIR__.'/../../portal-view.php');
$releaseReadme=(string)file_get_contents(__DIR__.'/../../README.md');
$versionPattern='v[0-9]+\.[0-9]+\.[0-9]+(?:-rc\.[0-9]+)?';
daily_assert(preg_match('~class="asidefoot">Holomed Management · ('.$versionPattern.')~',$releaseIndex,$sidebarVersion)===1,'Visible portal release in sidebar');
daily_assert(preg_match('~<footer>Holomed Intelligent Business Management · ('.$versionPattern.')~',$releaseIndex,$footerVersion)===1,'Visible portal release in footer');
daily_assert(preg_match('~Holomed Management · ('.$versionPattern.')~',$releaseView,$pageVersion)===1,'Visible portal release in server pages');
daily_assert($sidebarVersion[1]===$footerVersion[1]&&$sidebarVersion[1]===$pageVersion[1]&&str_contains($releaseReadme,$sidebarVersion[1]),'Visible portal release consistent and documented');
echo "Visible portal release consistency OK\n";

require_once __DIR__.'/daily-workspace-fixture.php';
foreach(['nl'=>'E-commerce-events per dag','en'=>'Daily ecommerce events','de'=>'E-Commerce-Ereignisse pro Tag'] as $lang=>$title){
    ob_start();fv_daily_ui_tracking($lang,['finalvit'=>['ga4_detail'=>['report'=>$dailyGa,'outcome'=>'partial']]],'finalvit',['finalvit'=>'FinalVit']);$eventHtml=ob_get_clean();
    daily_assert(str_contains($eventHtml,'data-daily-detail="tracking-ga4-event-days"><summary>')&&str_contains($eventHtml,$title)&&str_contains($eventHtml,'Europe/Amsterdam')&&str_contains($eventHtml,'EUR'),'Translated collapsed event days available independently of GTM');
    daily_assert(str_contains($eventHtml,'<td>begin_checkout</td><td>2</td><td>—</td>')&&str_contains($eventHtml,'<td>view_item</td><td>7</td><td>0</td>')&&!str_contains($eventHtml,'2026-12-12'),'Known zero and missing event value remain distinct in the workspace');
}
ob_start();fv_daily_ui_event_days('nl',['tables'=>['events_by_day'=>['state'=>'partial','rows'=>[]]]]);$emptyEventHtml=ob_get_clean();
daily_assert(str_contains($emptyEventHtml,'Geen daggegevens')&&!str_contains($emptyEventHtml,'<table'),'An empty response never implies zero events');
ob_start();fv_daily_fixture();$dailyHtml=ob_get_clean();
daily_assert(str_contains($dailyHtml,'data-daily-workspace')&&!str_contains($dailyHtml,'login-card'),'Report is a portal fragment, never a login layout');
daily_assert(str_contains($dailyHtml,'Fixture &lt;controle&gt;')&&!str_contains($dailyHtml,'Fixture <controle>'),'Source messages escaped');
daily_assert(substr_count($dailyHtml,'class="daily-source"')===count(FV_DAILY_SOURCES),'Selected channel shows only its sources');
daily_assert(str_contains($dailyHtml,'format=json')&&str_contains($dailyHtml,'alle kanalen'),'Export retains all-channel scope label');
ob_start();fv_daily_fixture('tracking');$trackHtml=ob_get_clean();
daily_assert(!str_contains($trackHtml,'tracking-ga4-event-days'),'Old archives have no fabricated event days');
daily_assert(str_contains($trackHtml,'Tellingverschil GA4 − Woo')&&str_contains($trackHtml,'Organic Search')&&str_contains($trackHtml,'Ads-categorietotalen sluiten niet aan'),'Actual comparisons and channel data rendered');
daily_assert(!str_contains($trackHtml,'Gevalideerd')&&!str_contains($trackHtml,'12.847'),'No fabricated validation or mockup figures');
daily_assert(!preg_match('/class="daily-report-detail"[^>]*\bopen(?:\s|>)/',$trackHtml),'Tracking detail sections collapsed initially');
ob_start();fv_daily_fixture('tracking','levertraan');$otherHtml=ob_get_clean();
daily_assert(!str_contains($otherHtml,'GTM-FIXTURE')&&!str_contains($otherHtml,'Organic Search'),'No FinalVit diagnostics leaked into another scope');
ob_start();fv_daily_fixture('overview','finalvit','nl',98);$oldHtml=ob_get_clean();
daily_assert(str_contains($oldHtml,'Nog niet opgehaald')&&str_contains($oldHtml,'Nog geen uitgebreide trackingdiagnose'),'Historical runs do not invent new reports');
ob_start();fv_daily_fixture('overview','finalvit','nl',null,true,true);$pendingHtml=ob_get_clean();
daily_assert(str_contains($pendingHtml,'data-pending="1"')&&str_contains($pendingHtml,'role="progressbar"')&&str_contains($pendingHtml,'type="submit" class="primary" disabled'),'Pending run disables duplicate action and shows real result progress');
ob_start();fv_daily_fixture('overview','all','de');$deHtml=ob_get_clean();
daily_assert(str_contains($deHtml,'Tägliche Daten')&&str_contains($deHtml,'Alle Vertriebskanäle'),'Translated shell and all-channel overview');
echo "Daily workspace real renderer, channel isolation, historical runs, queue state and translated layout OK\n";

$matchActive=['schema'=>FV_ORDER_HISTORY_SCHEMA,'through'=>'2026-12-15T04:00:00Z','fetched_at'=>'2026-12-15T04:00:00Z','rows'=>[
    900001=>array_replace($wooRow,['payment'=>'private-test-payment-1']),
    900002=>array_replace($wooRow,['payment'=>'private-test-payment-2']),
    900003=>array_replace($wooRow,['payment'=>'private-test-payment-3']),
    900004=>array_replace($wooRow,['payment'=>'private-test-payment-4','paid'=>'2026-11-16T12:00:00Z']),
]];
$matchReference=fv_tracking_woo_reference($matchActive,$period);
$matchGa=['property'=>'properties/1234','period'=>$period,'tables'=>['totals'=>['state'=>'success','time_zone'=>'Europe/Amsterdam','rows'=>[['ecommercePurchases'=>6]]]]];
$mockMatch=static function($url,$token,$body,$form){
    daily_assert($url==='https://analyticsdata.googleapis.com/v1beta/properties/1234:runReport'&&!$form,'Private transaction query uses assigned GA4 property');
    daily_assert(array_column($body['dimensions'],'name')===['date','transactionId']&&$body['dimensionFilter']['filter']['stringFilter']['value']==='purchase','Only purchase IDs and event dates requested');
    $values=[['20261214','900001'],['20261213','900001'],['20261214','900002'],['20261214','900004'],['20261214','900099'],['20261214','private@example.invalid']];
    return ['dimensionHeaders'=>[['name'=>'date'],['name'=>'transactionId']],'metricHeaders'=>[['name'=>'ecommercePurchases']],'rowCount'=>count($values),'metadata'=>['timeZone'=>'Europe/Amsterdam'],'rows'=>array_map(static fn($v)=>['dimensionValues'=>array_map(static fn($s)=>['value'=>$s],$v),'metricValues'=>[['value'=>'1']]],$values)];
};
$match=fv_tracking_transaction_match($matchActive,$matchReference,$matchGa,'test-token','properties/1234',$mockMatch);
daily_assert($match['state']==='success'&&$match['woo_reference_orders']===3&&$match['matched_woo_orders']===2&&$match['woo_orders_not_seen_in_rows']===1,'Exact IDs matched to paid order reference');
daily_assert($match['matched_orders_with_different_event_date']===1&&$match['ga4_ids_with_multiple_purchase_events']===1,'Timing differences and multiple events distinguishable');
daily_assert($match['ga4_events_outside_woo_reference']===1.0&&$match['ga4_events_unknown_to_woo_cache']===1.0&&$match['ga4_events_without_usable_order_id']===1.0,'Outside-period, unknown and unusable IDs separate');
$encodedMatch=json_encode($match,JSON_THROW_ON_ERROR);
foreach(['900001','900002','900003','900004','900099','private@example.invalid','private-test-payment'] as $raw)daily_assert(!str_contains($encodedMatch,$raw),'Raw order IDs and upstream labels must not enter the report');
$truncatedMatch=fv_tracking_transaction_match($matchActive,$matchReference,$matchGa,'test-token','properties/1234',static function($url,$token,$body,$form)use($mockMatch){
    $d=$mockMatch($url,$token,$body,$form);array_pop($d['rows']);return $d;
});
daily_assert($truncatedMatch['state']==='partial'&&$truncatedMatch['flags']['truncated']&&$truncatedMatch['flags']['totals_mismatch'],'Incomplete reports never certify complete identity comparison');
$staleMatch=fv_tracking_transaction_match(array_replace($matchActive,['fetched_at'=>'2026-12-15T04:01:00Z']),$matchReference,$matchGa,'test-token','properties/1234',static function(){throw new RuntimeException('Unexpected call');});
daily_assert($staleMatch['state']==='error'&&!isset($staleMatch['matched_woo_orders']),'Different Woo snapshots cannot be compared');
$wrongZone=fv_tracking_transaction_match($matchActive,$matchReference,$matchGa,'test-token','properties/1234',static function($url,$token,$body,$form)use($mockMatch){$d=$mockMatch($url,$token,$body,$form);$d['metadata']['timeZone']='UTC';return $d;});
daily_assert($wrongZone['state']==='partial'&&$wrongZone['flags']['time_zone_mismatch'],'Different report time zones flagged');
$emptyRef=fv_tracking_woo_reference(array_replace($matchActive,['rows'=>[]]),$period);
$emptyMatch=fv_tracking_transaction_match(array_replace($matchActive,['rows'=>[]]),$emptyRef,['property'=>'properties/1234','period'=>$period,'tables'=>['totals'=>['state'=>'success','time_zone'=>'Europe/Amsterdam','rows'=>[['ecommercePurchases'=>0]]]]],'test-token','properties/1234',static function(){return ['dimensionHeaders'=>[['name'=>'date'],['name'=>'transactionId']],'metricHeaders'=>[['name'=>'ecommercePurchases']],'rowCount'=>0,'metadata'=>['timeZone'=>'Europe/Amsterdam'],'rows'=>[]];});
daily_assert($emptyMatch['state']==='success'&&$emptyMatch['matched_woo_orders']===0,'Confirmed empty matching period retains real zero');
ob_start();fv_daily_ui_transaction_match('nl',$match);$matchHtml=ob_get_clean();
daily_assert(str_contains($matchHtml,'Exacte ID-overeenkomsten')&&!str_contains($matchHtml,'900001')&&str_contains($matchHtml,'geen gemiste aankoop'),'Matching UI contains only aggregate results and caveat');

// Explicit synthetic fixtures: partial Woo coverage must not discard known exact matches.
$duplicateActive=array_replace($matchActive,['rows'=>[
    900001=>array_replace($wooRow,['payment'=>'private-test-payment-1']),
    900005=>array_replace($wooRow,['payment'=>'private-test-payment-copy']),
    900006=>array_replace($wooRow,['payment'=>'private-test-payment-copy']),
]]);
$duplicateReference=fv_tracking_woo_reference($duplicateActive,$period);
$duplicateGa=$matchGa;$duplicateGa['tables']['totals']['rows'][0]['ecommercePurchases']=3;
$mockDuplicateMatch=static function($url,$token,$body,$form)use($mockMatch){
    $d=$mockMatch($url,$token,$body,$form);
    $d['rows']=array_map(static fn($id)=>['dimensionValues'=>[['value'=>'20261214'],['value'=>$id]],'metricValues'=>[['value'=>'1']]],['900001','900005','900006']);
    $d['rowCount']=3;
    return $d;
};
$duplicateMatch=fv_tracking_transaction_match($duplicateActive,$duplicateReference,$duplicateGa,'test-token','properties/1234',$mockDuplicateMatch);
daily_assert($duplicateMatch['state']==='partial'&&$duplicateMatch['flags']['woo_reference_partial']&&$duplicateMatch['woo_reference_state']==='partial','Partial Woo reference can never certify a complete comparison');
daily_assert($duplicateMatch['woo_reference_orders']===1&&$duplicateMatch['matched_woo_orders']===1&&$duplicateMatch['woo_orders_not_seen_in_rows']===0,'Known exact match retained within unambiguous subset');
daily_assert($duplicateMatch['woo_reference_exclusions']===['ambiguous_payment_groups'=>1,'unverified_records'=>0,'invalid_records'=>0,'refunded_status_records'=>0]&&$duplicateMatch['ga4_events_outside_woo_reference']===2.0,'Both payment copies excluded without choosing an alias ID');
$conflictActive=$duplicateActive;$conflictActive['rows'][900006]['amount']='200.00';
$conflictMatch=fv_tracking_transaction_match($conflictActive,fv_tracking_woo_reference($conflictActive,$period),$duplicateGa,'test-token','properties/1234',$mockDuplicateMatch);
daily_assert($conflictMatch['state']==='partial'&&$conflictMatch['matched_woo_orders']===1&&$conflictMatch['ga4_events_outside_woo_reference']===2.0,'Conflicting payment copies remain excluded with no guessed match');

$uncertainActive=$duplicateActive;
$uncertainActive['rows'][900007]=array_replace($wooRow,['payment'=>'private-test-unverified','qualifies'=>false,'uncertain'=>true]);
$uncertainActive['rows'][900008]=array_replace($wooRow,['payment'=>'private-test-invalid','currency'=>'not-a-currency']);
$uncertainActive['rows'][900009]=array_replace($wooRow,['payment'=>'private-test-refunded','qualifies'=>false,'refunded'=>true]);
$uncertainReference=fv_tracking_woo_reference($uncertainActive,$period);
$uncertainMatch=fv_tracking_transaction_match($uncertainActive,$uncertainReference,$duplicateGa,'test-token','properties/1234',$mockDuplicateMatch);
daily_assert($uncertainMatch['state']==='partial'&&$uncertainMatch['woo_reference_orders']===1&&$uncertainMatch['matched_woo_orders']===1,'Unverified or invalid records do not discard remaining comparable orders');
daily_assert($uncertainMatch['woo_reference_exclusions']===['ambiguous_payment_groups'=>1,'unverified_records'=>1,'invalid_records'=>1,'refunded_status_records'=>1],'Each recomputed exclusion remains separate, including refunded status');

// Archived JSON can normalize 100.0 to 100. Numeric strings must still be rejected.
$wholeActive=$duplicateActive;$wholeActive['rows'][900001]['amount']='100.00';
$archivedReference=json_decode(json_encode(fv_tracking_woo_reference($wholeActive,$period),JSON_THROW_ON_ERROR),true,512,JSON_THROW_ON_ERROR);
$archivedMatch=fv_tracking_transaction_match($wholeActive,$archivedReference,$duplicateGa,'test-token','properties/1234',$mockDuplicateMatch);
daily_assert($archivedMatch['state']==='partial'&&$archivedMatch['matched_woo_orders']===1,'Valid archived whole monetary amounts remain comparable');
$forgeries=[
    ['state'=>'success'],['orders'=>2],['orders'=>'1'],['by_currency'=>['EUR'=>['orders'=>1,'gross_order_total'=>200.50]]],
    ['by_day'=>[]],['by_recorded_origin'=>[]],['excluded_ambiguous_payment_groups'=>0],
    ['unverified_records'=>1],['invalid_records'=>1],['refunded_status_records'=>1],
];
$forgedReferences=array_map(static fn($change)=>array_replace($duplicateReference,$change),$forgeries);
$missingCoverage=$duplicateReference;unset($missingCoverage['excluded_ambiguous_payment_groups']);$forgedReferences[]=$missingCoverage;
$forgedReferences[]=[];
foreach($forgedReferences as $forged){
    $calls=0;
    $rejected=fv_tracking_transaction_match($duplicateActive,$forged,$duplicateGa,'test-token','properties/1234',static function($url,$token,$body,$form)use(&$calls,$mockDuplicateMatch){++$calls;return $mockDuplicateMatch($url,$token,$body,$form);});
    daily_assert($calls===0&&$rejected['state']==='error'&&$rejected['reason']==='reference_not_available'&&!isset($rejected['matched_woo_orders']),'Inconsistent or missing reference rejected before querying GA4');
}
$changedActive=$duplicateActive;$changedActive['fetched_at']='2026-12-15T04:01:00Z';
$calls=0;
$changedMatch=fv_tracking_transaction_match($changedActive,$duplicateReference,$duplicateGa,'test-token','properties/1234',static function($url,$token,$body,$form)use(&$calls,$mockDuplicateMatch){++$calls;return $mockDuplicateMatch($url,$token,$body,$form);});
daily_assert($calls===0&&$changedMatch['state']==='error','Partial coverage does not weaken snapshot consistency');
$partialTruncated=fv_tracking_transaction_match($duplicateActive,$duplicateReference,$duplicateGa,'test-token','properties/1234',static function($url,$token,$body,$form)use($mockDuplicateMatch){$d=$mockDuplicateMatch($url,$token,$body,$form);array_pop($d['rows']);$d['metadata']['timeZone']='UTC';return $d;});
daily_assert($partialTruncated['state']==='partial'&&$partialTruncated['flags']['woo_reference_partial']&&$partialTruncated['flags']['truncated']&&$partialTruncated['flags']['totals_mismatch']&&$partialTruncated['flags']['time_zone_mismatch'],'Woo and GA4 coverage limitations are retained independently');
$excludedOnly=$duplicateActive;unset($excludedOnly['rows'][900001]);
$zeroGa=$duplicateGa;$zeroGa['tables']['totals']['rows'][0]['ecommercePurchases']=0;
$excludedOnlyMatch=fv_tracking_transaction_match($excludedOnly,fv_tracking_woo_reference($excludedOnly,$period),$zeroGa,'test-token','properties/1234',static function($url,$token,$body,$form)use($mockDuplicateMatch){$d=$mockDuplicateMatch($url,$token,$body,$form);$d['rows']=[];$d['rowCount']=0;return $d;});
daily_assert($excludedOnlyMatch['state']==='partial'&&$excludedOnlyMatch['woo_reference_orders']===0&&$excludedOnlyMatch['woo_reference_exclusions']['ambiguous_payment_groups']===1,'Empty comparable subset never implies complete zero-order coverage');
$encodedPartial=json_encode($uncertainMatch,JSON_THROW_ON_ERROR);
foreach(['900001','900005','900006','900007','900008','900009','private-test','private-identity','not-a-currency','test-token'] as $raw)daily_assert(!str_contains($encodedPartial,$raw),'Partial comparison exports no identifiers or raw source values');
foreach(['nl'=>['eenduidige deelverzameling','Uitgesloten betaalgroepen'],'en'=>['unambiguous subset','Excluded payment groups'],'de'=>['eindeutige Teilmenge','Ausgeschlossene Zahlungsgruppen']] as $lang=>$phrases){
    ob_start();fv_daily_ui_transaction_match($lang,$uncertainMatch);$partialHtml=ob_get_clean();
    daily_assert(str_contains($partialHtml,$phrases[0])&&str_contains($partialHtml,$phrases[1])&&!str_contains($partialHtml,'900001'),'Partial Woo subset and exclusion counts explained in each supported language');
}
echo "Partial Woo subset matching, independent coverage, reference consistency and multilingual explanations OK\n";

$viewTag=['id'=>'777','type'=>'gaawe','paused'=>false,'signals'=>['events'=>['view_item'],'ecommerce_flag'=>false,'parameter_keys'=>['eventName','sendEcommerceData'],'fields'=>[]]];
$viewGa=['tables'=>['events'=>['rows'=>[['eventName'=>'view_item','eventCount'=>18,'eventValue'=>0]]]]];
ob_start();fv_daily_ui_view_item_check('nl',['tags'=>[$viewTag]],$viewGa);$warningHtml=ob_get_clean();
daily_assert(str_contains($warningHtml,'777')&&str_contains($warningHtml,'geen expliciete parametermapping zichtbaar')&&str_contains($warningHtml,'18 view_item-events'),'GTM mapping warning supported by tag and GA4 event evidence');
$viewTag['signals']['ecommerce_flag']=true;
ob_start();fv_daily_ui_view_item_check('nl',['tags'=>[$viewTag]],$viewGa);$warningHtml=ob_get_clean();
daily_assert($warningHtml==='','No warning when ecommerce mapping is enabled');
echo "Private transaction matching, coverage checks and supported GTM view_item warning OK\n";

$retried=false;
$calls=0;
$read=static function()use(&$calls):array{
    if(++$calls===1)throw new FVOrderException('private',-28);
    return ['ok'=>true];
};
daily_assert(fv_daily_woo_step($read,time(),$retried)===['ok'=>true]&&$retried&&$calls===2,'Timeout recovery');
foreach([[503,true,0],[403,false,0],[429,false,0],[0,false,0],[-28,false,150]] as [$code,$used,$age]){
    $count=0;
    try{
        fv_daily_woo_step(static function()use(&$count,$code):array{++$count;throw new FVOrderException('private',$code);},time()-$age,$used);
        throw new LogicException('Failure lost');
    }catch(FVOrderException $e){
        daily_assert($count===1&&!str_contains(fv_daily_woo_reason($e),'private'),'Bounded retry and sanitized reason');
    }
}
daily_assert(fv_daily_woo_reason(new RuntimeException('private'))==='internal','Unknown errors stay private');
echo "Woo recovery and retry limits OK\n";
