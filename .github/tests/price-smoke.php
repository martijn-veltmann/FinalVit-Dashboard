<?php
declare(strict_types=1);
require __DIR__.'/../../price-scanner.php';
require __DIR__.'/../../price-discovery.php';
require __DIR__.'/../../price-scan-data.php';
function check($ok,$msg){if(!$ok){fwrite(STDERR,$msg."\n");exit(1);}}
$pm=['catalog'=>[['id'=>'wc-1','gtin'=>'196852321667','title'=>'Public demo product','brand'=>'Green Pasture','type'=>'simple']],'catalog_variations'=>[],'observations'=>[]];
check(fv_scan_gtin('196852321667')==='00196852321667','GTIN normalization');
check(fv_scan_gtin('196852321668')==='','GTIN checksum');
check(fv_scan_host('https://nl.medpak.shop/products/example')==='medpak.shop','Localized host');
check(fv_scan_link('https://shop.example/collections/example','/products/test')==='https://shop.example/products/test','Relative link');
check(fv_scan_link('https://shop.example/products/test','https://other.example/products/test')===null,'Cross-host redirect');
$u=fv_discovery_usage(['exa_usage'=>['month'=>'2026-12','attempted'=>1999]],'2026-12');
check($u['remaining']===1,'Monthly cap');
check(fv_discovery_usage(['exa_usage'=>['month'=>'2026-11','attempted'=>2000]],'2026-12')['remaining']===2000,'Monthly reset');
check(fv_discovery_usage(['exa_usage'=>['month'=>'2026-12','attempted'=>2001]],'2026-12')['remaining']===0,'No extra budget');
$payload=fv_discovery_payload(['query'=>'Green Pasture Nederland -site:finalvit.com','country'=>'NL']);
check($payload['type']==='lite'&&$payload['numResults']===10&&!isset($payload['contents'])&&$payload['userLocation']==='NL','Bounded Exa payload');
$plan=fv_discovery_plan($pm);
check(count($plan)>80,'European brand and product plan');
check(count(array_unique(array_column($plan,'market')))>40,'Country coverage plan');
check($plan[0]['brand']==='Green Pasture','Brand ordering');
$state=['requests'=>[['id'=>'test','status'=>'completed','result'=>['mode'=>'server_scan','results'=>[['source_url'=>'https://shop.example/products/test','market'=>'NL','currency'=>'EUR','product_id'=>'wc-1','title'=>'Public demo product','barcode'=>'196852321667','price'=>53.59,'stock'=>'outofstock','status'=>'exact','checked_at'=>'2026-12-09T08:00:00Z']]],'import_approval'=>['status'=>'imported_local','indices'=>[0]]]]];
$data=fv_scan_merge(['competitors'=>['price_monitor'=>$pm]],$state);
check(($data['competitors']['price_monitor']['observations'][0]['match_status']??null)==='exact','Approved import');
echo "Offline smoke tests OK\n";

require __DIR__.'/../../gsc-data.php';
$period=fv_gsc_period(28,new DateTimeImmutable('2026-12-09',new DateTimeZone('America/Los_Angeles')));
check($period['start']==='2026-11-09'&&$period['end']==='2026-12-06','GSC finalized reporting period');
check(fv_gsc_page('https://finalvit.com/nl/product/test/')&&!fv_gsc_page('https://finalvit.com.evil.example/test')&&!fv_gsc_page('https://user@finalvit.com/test'),'GSC property URL boundary');
$body=fv_gsc_request_body($period,'https://finalvit.com/nl/product/test/','NL',null,0,true);
check($body['dimensions']===['date']&&$body['dataState']==='final'&&$body['dimensionFilterGroups'][0]['filters'][1]['expression']==='nld','GSC exact page and country trend');
$raw=[['keys'=>['https://finalvit.com/nl/product/test/','nld'],'clicks'=>2,'impressions'=>10,'ctr'=>0.2,'position'=>3.5],['keys'=>['https://finalvit.com/nl/product/test/','usa'],'clicks'=>3,'impressions'=>15,'ctr'=>0.2,'position'=>2],['keys'=>['https://evil.example/','nld'],'clicks'=>1,'impressions'=>1,'ctr'=>1,'position'=>1]];
$norm=fv_gsc_normalize($raw,false);
check(count($norm)===1&&$norm[0]['country']==='NL'&&$norm[0]['position']===3.5,'GSC country normalization, own pages only');
check(fv_gsc_normalize([['keys'=>['test query','deu'],'clicks'=>0,'impressions'=>2,'ctr'=>0,'position'=>7.0]],true)[0]['query']==='test query','GSC keyword zero clicks preserved');
echo "GSC offline tests OK\n";
