<?php
declare(strict_types=1);
// Phase 1B, read-only diagnostics. No raw GA4 URLs, identities, GTM code or credentials in reports.
require_once __DIR__.'/portal-google-ads.php';
const FV_TRACKING_EVENTS=['view_item','add_to_cart','begin_checkout','add_shipping_info','add_payment_info','purchase','refund'];
const FV_TRACKING_CHANNELS=['Direct','Organic Search','Paid Search','Organic Shopping','Paid Shopping','Organic Social','Paid Social','Organic Video','Paid Video','Email','Affiliates','Referral','Display','Cross-network','Paid Other','SMS','Audio','Mobile Push Notifications','Unassigned','AI Assistants','(not set)','(other)'];
const FV_TRACKING_SOURCES=['google','bing','duckduckgo','yahoo','baidu','ecosia','facebook','facebook.com','m.facebook.com','l.facebook.com','lm.facebook.com','instagram','instagram.com','l.instagram.com','meta','t.co','twitter','x.com','linkedin','linkedin.com','youtube','youtube.com','tiktok','tiktok.com','chatgpt.com','chat.openai.com','perplexity.ai','gemini.google.com','copilot.microsoft.com','claude.ai','newsletter','funnelkit','affiliate','(direct)','(not set)','(other)'];
const FV_TRACKING_MEDIA=['organic','cpc','ppc','paid','paid_search','paid_social','paidsocial','cpm','cpv','display','referral','email','affiliate','shopping','free','social','social-network','social-media','(none)','(not set)','(other)'];
const FV_TRACKING_FIELDS=['value','currency','items','item_id','item_name','price','quantity','transaction_id','tax','shipping','coupon','ecommerce','ecommerce.value','ecommerce.currency','ecommerce.items','ecommerce.transaction_id','ecommerce.tax','ecommerce.shipping','ecommerce.purchase.actionField.id','ecommerce.purchase.actionField.revenue','ecommerce.purchase.products'];
function fv_tracking_period(?DateTimeImmutable $now=null,string $zone='Europe/Amsterdam'):array {
    $today=($now??new DateTimeImmutable('now'))->setTimezone(new DateTimeZone($zone))->setTime(0,0);
    return ['start'=>$today->modify('-28 days')->format('Y-m-d'),'end'=>$today->modify('-1 day')->format('Y-m-d')];
}
function fv_tracking_enum(mixed $v):?string {
    return is_string($v)&&preg_match('/\A[A-Za-z][A-Za-z0-9_]{0,79}\z/D',$v)?$v:null;
}
function fv_tracking_id(mixed $v):?string {
    return (is_string($v)||is_int($v))&&preg_match('/\A[0-9]{1,24}\z/D',(string)$v)?(string)$v:null;
}
function fv_tracking_currency(mixed $v):?string {
    return is_string($v)&&preg_match('/\A[A-Z]{3}\z/D',$v)?$v:null;
}
function fv_tracking_zone(mixed $v):?string {
    if(!is_string($v)||strlen($v)>80)return null;
    try{return (new DateTimeZone($v))->getName();}catch(Throwable){return null;}
}
function fv_tracking_number(mixed $v,bool $signed=false):?float {
    if(!is_numeric($v)||!is_finite((float)$v)||(!$signed&&(float)$v<0))return null;
    return (float)$v;
}
function fv_tracking_dimension(string $name,mixed $v):string {
    if(!is_string($v))return '(unknown)';
    if($name==='date'){
        if(!preg_match('/\A[0-9]{8}\z/D',$v))return '(unknown)';
        $day=substr($v,0,4).'-'.substr($v,4,2).'-'.substr($v,6,2);
        return checkdate((int)substr($v,4,2),(int)substr($v,6,2),(int)substr($v,0,4))?$day:'(unknown)';
    }
    if($name==='countryId')return preg_match('/\A[A-Z]{2}\z/D',$v)?$v:'(unknown)';
    if($name==='eventName')return in_array($v,FV_TRACKING_EVENTS,true)?$v:'(unknown)';
    if(in_array($name,['sessionDefaultChannelGroup','firstUserDefaultChannelGroup'],true))return in_array($v,FV_TRACKING_CHANNELS,true)?$v:'(other or unknown)';
    $v=strtolower($v);
    if($name==='sessionSource')return in_array($v,FV_TRACKING_SOURCES,true)?$v:'(other or unknown)';
    if($name==='sessionMedium')return in_array($v,FV_TRACKING_MEDIA,true)?$v:'(other or unknown)';
    return '(unknown)';
}
function fv_tracking_ga4_specs():array {
    $sales=['sessions','ecommercePurchases','grossPurchaseRevenue','purchaseRevenue'];
    return [
        'totals'=>[[],['activeUsers','newUsers','sessions','keyEvents','ecommercePurchases','grossPurchaseRevenue','purchaseRevenue','refundAmount']],
        'days'=>[['date'],$sales],
        'sessions_by_channel'=>[['sessionDefaultChannelGroup'],$sales],
        'sessions_by_source'=>[['sessionDefaultChannelGroup','sessionSource','sessionMedium'],$sales],
        'first_user_channel'=>[['firstUserDefaultChannelGroup'],['newUsers','totalUsers']],
        'countries'=>[['countryId'],$sales],
        'events'=>[['eventName'],['eventCount','totalUsers','eventValue']],
        'events_by_day'=>[['date','eventName'],['eventCount','eventValue']],
    ];
}
function fv_tracking_ga4_table(array $data,array $dims,array $metrics,array $period,int $limit=500):array {
    $rows=$data['rows']??[];
    if(!is_array($rows)||!array_is_list($rows)||count($rows)>$limit||array_column($data['dimensionHeaders']??[],'name')!==$dims||array_column($data['metricHeaders']??[],'name')!==$metrics)throw new RuntimeException('Unexpected GA4 schema');
    // Keep an explicit distinction between returned zero, an empty table and unavailable metrics.
    $rowCount=$data['rowCount']??(empty($rows)?0:null);
    if(!is_int($rowCount)||$rowCount<count($rows))throw new RuntimeException('Unexpected GA4 count');
    $meta=$data['metadata']??[];
    $zone=fv_tracking_zone($meta['timeZone']??null);
    $currency=fv_tracking_currency($meta['currencyCode']??null);
    $flags=[
        'thresholded'=>!empty($meta['subjectToThresholding']),
        'other_row'=>!empty($meta['dataLossFromOtherRow']),
        'sampled'=>!empty($meta['samplingMetadatas']),
        'restricted'=>!empty($meta['schemaRestrictionResponse']['activeMetricRestrictions']),
        'truncated'=>count($rows)<$rowCount||!empty($meta['dataTruncationReasons']),
        'empty'=>!$rows,
        'missing_metadata'=>$zone===null||($currency===null&&count(array_intersect($metrics,['grossPurchaseRevenue','purchaseRevenue','refundAmount','eventValue']))>0),
    ];
    $result=[];$missing=false;$collapsed=false;$seen=[];
    foreach($rows as $r){
        $d=$r['dimensionValues']??[];$m=$r['metricValues']??[];
        if(!is_array($d)||!is_array($m)||count($d)!==count($dims)||count($m)!==count($metrics))throw new RuntimeException('Unexpected GA4 row');
        $item=[];
        foreach($dims as $i=>$name){
            $raw=$d[$i]['value']??null;$clean=fv_tracking_dimension($name,$raw);
            if($name==='date'&&($clean<$period['start']||$clean>$period['end']))throw new RuntimeException('GA4 date outside period');
            if(in_array($clean,['(unknown)','(other or unknown)'],true))$collapsed=true;
            $item[$name]=$clean;
        }
        foreach($metrics as $i=>$name){
            $value=fv_tracking_number($m[$i]['value']??null,in_array($name,['purchaseRevenue','grossPurchaseRevenue','eventValue','refundAmount'],true));
            if($value!==null&&!in_array($name,['purchaseRevenue','grossPurchaseRevenue','eventValue','refundAmount'],true)&&floor($value)!==$value)$value=null;
            if($value===null)$missing=true;
            $item[$name]=$value;
        }
        // Never retain arbitrary source/medium strings or other untrusted text.
        // Do not sum unique-user measures or merge rows with redacted labels.
        $key=json_encode(array_intersect_key($item,array_flip($dims)),JSON_THROW_ON_ERROR);
        if(isset($seen[$key]))$collapsed=true;$seen[$key]=true;
        $result[]=$item;
    }
    $flags['missing_metrics']=$missing;
    if($dims===['date','eventName']){
        // A date/event pair is unique in this filtered report. Never merge an
        // unexpected label or duplicate row into an apparently valid day.
        if($collapsed)throw new RuntimeException('Unexpected GA4 daily event dimensions');
        $flags['time_zone_mismatch']=$zone!==null&&$zone!=='Europe/Amsterdam';
        usort($result,static fn($a,$b)=>($b['date']<=>$a['date'])?:($a['eventName']<=>$b['eventName']));
    }
    return ['state'=>in_array(true,$flags,true)?'partial':'success','currency'=>$currency,'time_zone'=>$zone,'row_count'=>$rowCount,'returned_rows'=>count($rows),'labels_reduced'=>$collapsed,'flags'=>$flags,'rows'=>$result];
}
function fv_tracking_ga4_report(string $token,string $property,callable $http,?DateTimeImmutable $now=null):array {
    if(!fv_google_service_valid('ga4',$property))throw new InvalidArgumentException('Invalid property');
    $period=fv_tracking_period($now);$tables=[];$started=microtime(true);
    foreach(fv_tracking_ga4_specs() as $name=>[$dims,$metrics]){
        // Bound time on failing endpoints, but isolate incompatible queries.
        if(microtime(true)-$started>45){$tables[$name]=['state'=>'error','reason'=>'time_limit','rows'=>[]];continue;}
        $body=['dateRanges'=>[['startDate'=>$period['start'],'endDate'=>$period['end']]],
            'metrics'=>array_map(static fn($v)=>['name'=>$v],$metrics),'limit'=>'500'];
        if($dims)$body['dimensions']=array_map(static fn($v)=>['name'=>$v],$dims);
        if(in_array('eventName',$dims,true))$body['dimensionFilter']=['filter'=>['fieldName'=>'eventName','inListFilter'=>['values'=>FV_TRACKING_EVENTS,'caseSensitive'=>true]]];
        try{
            $d=$http('https://analyticsdata.googleapis.com/v1beta/'.$property.':runReport',$token,$body,false);
            $tables[$name]=fv_tracking_ga4_table($d,$dims,$metrics,$period);
        }catch(Throwable $e){$tables[$name]=['state'=>'error','reason'=>$e instanceof FVGoogleHttpException?'google_http_'.$e->httpStatus:'invalid_or_unavailable','rows'=>[]];}
    }
    $states=array_column($tables,'state');
    $state=count(array_filter($states,static fn($s)=>$s==='error'))===count($states)?'error':(count(array_filter($states,static fn($s)=>$s==='success'))===count($states)?'success':'partial');
    return ['property'=>$property,'checked_at'=>gmdate('c'),'period'=>$period,'state'=>$state,'tables'=>$tables,
        'definition'=>'GA4 gemeten purchase-events en omzetwaarden; sessieherkomst en eerste gebruikersherkomst zijn afzonderlijke scopes, geen causale toeschrijving. Bron-/mediumlabels buiten de vaste lijst zijn bewust gereduceerd.'];
}
function fv_tracking_google_assignment(string $dir,array $actor,string $channel,string $service,?callable $http=null):?array {
    fv_google_admin($actor);
    return fv_google_locked($dir,static function(array $s)use($dir,$channel,$service,$http){
        $p=$s['mapping'][$channel][$service]??'';
        if($p==='')return null;
        if(!is_string($p)||!fv_google_service_valid($service,$p))throw new RuntimeException('Invalid mapping');
        return ['property'=>$p,'token'=>fv_google_access_locked($dir,$s,$http)];
    });
}
function fv_tracking_gtm_signals(mixed $params,array $variablesByName):array {
    $out=['events'=>[],'fields'=>[],'destinations'=>[],'variable_ids'=>[],'parameter_keys'=>[],'ecommerce_flag'=>null,'dynamic_event'=>false];
    $visit=static function(mixed $list,int $depth=0)use(&$visit,&$out,$variablesByName){
        if(!is_array($list)||$depth>8)return;
        foreach(array_slice($list,0,200) as $p){
            if(!is_array($p))continue;
            $key=$p['key']??null;$v=$p['value']??null;
            if(is_string($key)&&in_array($key,['eventName','eventParameters','eventSettingsTable','sendEcommerceData','dataLayerVersion','dataLayerVariableName','measurementId','tagId','conversionId','conversionLabel','transactionId','conversionValue','currencyCode','userData','serverContainerUrl'],true))$out['parameter_keys'][]=$key;
            if(is_string($v)){
                if(in_array($v,FV_TRACKING_EVENTS,true))$out['events'][]=$v;
                if(in_array($v,FV_TRACKING_FIELDS,true))$out['fields'][]=$v;
                if(in_array($key,['measurementId','tagId','conversionId'],true)&&preg_match('/\A(?:G|GT|AW|GTM)-[A-Z0-9]{1,30}\z/D',$v))$out['destinations'][]=$v;
                if(preg_match('/\A\{\{([^{}]{1,200})\}\}\z/D',$v,$m)){
                    if(isset($variablesByName[$m[1]]))$out['variable_ids'][]=$variablesByName[$m[1]];
                    if($key==='eventName')$out['dynamic_event']=true;
                }
                if($key==='sendEcommerceData'&&in_array($v,['true','false'],true))$out['ecommerce_flag']=$v==='true';
            }
            foreach(['list','map'] as $k)$visit($p[$k]??null,$depth+1);
        }
    };
    $visit($params);
    foreach(['events','fields','destinations','variable_ids','parameter_keys'] as $key)$out[$key]=array_values(array_unique($out[$key]));
    return $out;
}
function fv_tracking_gtm_ids(mixed $ids):array {
    if(!is_array($ids))return [];
    return array_values(array_unique(array_filter(array_map('fv_tracking_id',array_slice($ids,0,200)),static fn($v)=>$v!==null)));
}
function fv_tracking_gtm_report(string $token,string $property,callable $http):array {
    if(!fv_google_service_valid('gtm',$property))throw new InvalidArgumentException('Invalid container');
    $d=$http('https://tagmanager.googleapis.com/tagmanager/v2/'.$property.'/versions:live',$token,null,false);
    $version=fv_tracking_id($d['containerVersionId']??null);
    $path=$d['path']??null;
    if(!$version||$path!==$property.'/versions/'.$version||!empty($d['deleted']))throw new RuntimeException('Unexpected live version');
    $rawTags=$d['tag']??[];$rawTriggers=$d['trigger']??[];$rawVariables=$d['variable']??[];
    if(!is_array($rawTags)||!is_array($rawTriggers)||!is_array($rawVariables))throw new RuntimeException('Unexpected GTM inventory');
    $limit=250;$partial=max(count($rawTags),count($rawTriggers),count($rawVariables))>$limit;
    $byName=[];$variables=[];$triggers=[];$tags=[];
    foreach(array_slice($rawVariables,0,$limit) as $v)if(is_array($v)&&($id=fv_tracking_id($v['variableId']??null))&&is_string($v['name']??null))$byName[$v['name']]=$id;
    foreach(array_slice($rawVariables,0,$limit) as $v){
        if(!is_array($v)||!($id=fv_tracking_id($v['variableId']??null))){$partial=true;continue;}
        $variables[]=['id'=>$id,'type'=>fv_tracking_enum($v['type']??null),'signals'=>fv_tracking_gtm_signals($v['parameter']??[],$byName)];
    }
    foreach(array_slice($rawTriggers,0,$limit) as $t){
        if(!is_array($t)||!($id=fv_tracking_id($t['triggerId']??null))){$partial=true;continue;}
        $events=[];
        foreach(array_slice(is_array($t['customEventFilter']??null)?$t['customEventFilter']:[],0,100) as $f){
            if(!is_array($f)||($f['type']??null)!=='equals')continue;
            foreach($f['parameter']??[] as $p)if(is_array($p)&&($p['key']??null)==='arg1'&&in_array($p['value']??null,FV_TRACKING_EVENTS,true))$events[]=$p['value'];
        }
        $triggers[]=['id'=>$id,'type'=>fv_tracking_enum($t['type']??null),'literal_events'=>array_values(array_unique($events)),
            'condition_count'=>count(is_array($t['filter']??null)?$t['filter']:[])+count(is_array($t['customEventFilter']??null)?$t['customEventFilter']:[])+count(is_array($t['autoEventFilter']??null)?$t['autoEventFilter']:[])];
    }
    $eventTriggers=array_column($triggers,'literal_events','id');
    $candidates=array_fill_keys(FV_TRACKING_EVENTS,[]);
    foreach(array_slice($rawTags,0,$limit) as $t){
        if(!is_array($t)||!($id=fv_tracking_id($t['tagId']??null))){$partial=true;continue;}
        $signals=fv_tracking_gtm_signals($t['parameter']??[],$byName);
        $fires=fv_tracking_gtm_ids($t['firingTriggerId']??[]);
        $events=$signals['events'];
        foreach($fires as $trigger)foreach($eventTriggers[$trigger]??[] as $event)$events[]=$event;
        $events=array_values(array_unique($events));
        $paused=!empty($t['paused']);
        if(!$paused)foreach($events as $event)$candidates[$event][]=$id;
        $tags[]=['id'=>$id,'type'=>fv_tracking_enum($t['type']??null),'paused'=>$paused,'firing_trigger_ids'=>$fires,
            'blocking_trigger_ids'=>fv_tracking_gtm_ids($t['blockingTriggerId']??[]),
            'consent_status'=>fv_tracking_enum($t['consentSettings']['consentStatus']??null),
            'candidate_events'=>$events,'signals'=>$signals];
    }
    $public=$d['container']['publicId']??null;
    return ['property'=>$property,'checked_at'=>gmdate('c'),'state'=>$partial?'partial':'success','version'=>$version,
        'public_id'=>is_string($public)&&preg_match('/\AGTM-[A-Z0-9]{1,24}\z/D',$public)?$public:null,
        'counts'=>['tags'=>count($rawTags),'triggers'=>count($rawTriggers),'variables'=>count($rawVariables)],
        'tags'=>$tags,'triggers'=>$triggers,'variables'=>$variables,'literal_event_candidates'=>$candidates,
        'definition'=>'Gepubliceerde container, statische inventaris. Kandidaten zijn geen bewijs dat een tag vuurt of een event correct bevat; generieke triggers, regex, custom templates en server-side containers vereisen aanvullende controle. Namen, ruwe waarden, HTML en URL-configuratie worden niet geëxporteerd.'];
}
function fv_tracking_ads_rows(array $record,string $token,string $query,callable $http):array {
    $customer=fv_ads_customer_id($record['customer']);$headers=[];
    if(!empty($record['manager']))$headers[]='login-customer-id: '.fv_ads_customer_id($record['manager']);
    $d=$http('https://googleads.googleapis.com/'.FV_ADS_API_VERSION.'/customers/'.$customer.'/googleAds:search',$token,['query'=>$query],false,$headers);
    $rows=$d['results']??[];
    if(!is_array($rows)||!array_is_list($rows)||count($rows)>201)throw new RuntimeException('Unexpected Ads rows');
    return [array_slice($rows,0,200),count($rows)>200||!empty($d['nextPageToken'])];
}
function fv_tracking_ads_report(array $record,string $token,callable $http,int $runStarted,?DateTimeImmutable $now=null):array {
    $out=['property'=>fv_ads_customer_id($record['customer']),'checked_at'=>gmdate('c'),'actions_state'=>'error','categories_state'=>'error','actions'=>[],'categories'=>[],'period'=>null,'currency'=>null,'time_zone'=>null,'cost'=>null,'purchase_category_roas'=>null];
    try{
        [$rows,$partial]=fv_tracking_ads_rows($record,$token,"SELECT conversion_action.id, conversion_action.category, conversion_action.type, conversion_action.status, conversion_action.primary_for_goal, conversion_action.counting_type, conversion_action.click_through_lookback_window_days, conversion_action.value_settings.always_use_default_value, conversion_action.attribution_model_settings.attribution_model, conversion_action.google_analytics_4_settings.event_name FROM conversion_action WHERE conversion_action.status != 'REMOVED' LIMIT 201",$http);
        foreach($rows as $row){
            $a=$row['conversionAction']??null;
            if(!is_array($a)||!($id=fv_tracking_id($a['id']??null))){$partial=true;continue;}
            $event=$a['googleAnalytics4Settings']['eventName']??null;
            $out['actions'][]=['id'=>$id,'category'=>fv_tracking_enum($a['category']??null),'type'=>fv_tracking_enum($a['type']??null),'status'=>fv_tracking_enum($a['status']??null),
                'primary'=>is_bool($a['primaryForGoal']??null)?$a['primaryForGoal']:null,'counting_type'=>fv_tracking_enum($a['countingType']??null),
                'click_lookback_days'=>fv_tracking_number($a['clickThroughLookbackWindowDays']??null),
                'always_default_value'=>is_bool($a['valueSettings']['alwaysUseDefaultValue']??null)?$a['valueSettings']['alwaysUseDefaultValue']:null,
                'attribution_model'=>fv_tracking_enum($a['attributionModelSettings']['attributionModel']??null),
                'ga4_event'=>in_array($event,FV_TRACKING_EVENTS,true)?$event:null];
        }
        $out['actions_state']=$partial?'partial':'success';
    }catch(Throwable $e){$out['actions_state']='error';}
    try{
        // Reuse only an Ads spend report refreshed in this run, with its own calendar and currency.
        $base=$record['report']??null;
        $at=is_array($base)?strtotime((string)($base['synced_at']??'')):false;
        $zone=fv_tracking_zone($base['time_zone']??null);$currency=fv_tracking_currency($base['currency']??null);
        if(!$at||$at<$runStarted||!$zone||!$currency)throw new RuntimeException('No fresh spend report');
        $period=fv_tracking_period($now,$zone);
        if(($base['start']??null)!==$period['start']||($base['end']??null)!==$period['end'])throw new RuntimeException('Spend period differs');
        $out['period']=$period;$out['currency']=$currency;$out['time_zone']=$zone;$out['cost']=fv_tracking_number($base['cost']??null);
        $start=$period['start'];$end=$period['end'];
        [$rows,$partial]=fv_tracking_ads_rows($record,$token,"SELECT segments.conversion_action_category, metrics.conversions, metrics.conversions_value, metrics.all_conversions, metrics.all_conversions_value FROM customer WHERE segments.date BETWEEN '$start' AND '$end' LIMIT 201",$http);
        $seen=[];$purchase=null;$sum=0.0;$valueSum=0.0;
        foreach($rows as $row){
            $category=fv_tracking_enum($row['segments']['conversionActionCategory']??null);$m=$row['metrics']??null;
            if(!$category||!is_array($m)||isset($seen[$category])){$partial=true;continue;}
            $seen[$category]=true;
            $data=['category'=>$category,'conversions'=>fv_ads_number($m,'conversions'),'conversion_value'=>fv_ads_number($m,'conversionsValue'),'all_conversions'=>fv_ads_number($m,'allConversions'),'all_conversion_value'=>fv_ads_number($m,'allConversionsValue')];
            $out['categories'][]=$data;$sum+=$data['conversions'];$valueSum+=$data['conversion_value'];
            if($category==='PURCHASE')$purchase=$data;
        }
        // Compare category totals against the existing report; attribution can update between requests.
        $baseCount=fv_tracking_number($base['conversions']??null,true);$baseValue=fv_tracking_number($base['conversion_value']??null,true);
        $matches=$baseCount!==null&&$baseValue!==null&&abs($sum-$baseCount)<0.001&&abs($valueSum-$baseValue)<0.02;
        $out['category_totals_match']=$matches;
        if(!$matches)$partial=true;
        $out['categories_state']=$partial?'partial':'success';
        // Never present all-conversion value or WooCommerce revenue as purchase ROAS.
        if(!$partial&&$purchase!==null&&$out['cost']>0)$out['purchase_category_roas']=$purchase['conversion_value']/$out['cost'];
    }catch(Throwable $e){$out['categories_state']='error';}
    $out['state']=$out['actions_state']==='success'&&$out['categories_state']==='success'?'success':($out['actions_state']==='error'&&$out['categories_state']==='error'?'error':'partial');
    $out['checked_at']=gmdate('c');
    $out['definition']='Google Ads-categorie PURCHASE, toegeschreven conversiewaarde gedeeld door alle accountuitgaven. Geen bewijs van daadwerkelijke of incrementele WooCommerce-omzet; niet optellen bij GA4. Conversies zijn mogelijk fractioneel en op advertentie-interactiedatum. Configuratie is geen bewijs van correcte meting.';
    return $out;
}
function fv_tracking_ads_assignment(string $dir,array $actor,string $channel,?callable $http=null):?array {
    fv_google_admin($actor);
    return fv_google_locked($dir,static function(array $s)use($dir,$channel,$http){
        $record=$s['ads']['channels'][$channel]??null;
        if(!is_array($record)||empty($record['customer']))return null;
        if(!fv_ads_status($s,$channel)['can_test'])throw new RuntimeException('Ads authorization unavailable');
        return ['record'=>$record,'token'=>fv_google_access_locked($dir,$s,$http)];
    });
}

/** Conservative paid-order reference from the existing normalized Woo cache.
 * Not accounting revenue: total includes tax/shipping; partial refunds are not available.
 * A group with multiple records sharing a payment reference is excluded, not guessed.
 */
function fv_tracking_woo_reference(array $active,array $period,?array &$privateOrders=null):array {
    if(($active['schema']??null)!==FV_ORDER_HISTORY_SCHEMA||!is_array($active['rows']??null)||!is_string($active['fetched_at']??null)||!is_string($active['through']??null))throw new RuntimeException('Full order cache required');
    $zone=new DateTimeZone('Europe/Amsterdam');
    $day=static function(mixed $v)use($zone):?string{
        if(!is_string($v)||$v==='')return null;
        try{return (new DateTimeImmutable($v))->setTimezone($zone)->format('Y-m-d');}catch(Throwable){return null;}
    };
    if(($day($active['through'])??'')<=$period['end'])throw new RuntimeException('Incomplete order period');
    $inside=static fn(?string $d):bool=>$d!==null&&$d>=$period['start']&&$d<=$period['end'];
    $groups=[];$unverified=0;$refunded=0;$privateOrders=[];
    foreach($active['rows'] as $id=>$r){
        if(!is_array($r))throw new RuntimeException('Invalid normalized order');
        if(!empty($r['uncertain'])&&$inside($day($r['paid']??$r['created']??null)))$unverified++;
        if(!empty($r['refunded'])&&$inside($day($r['paid']??null)))$refunded++;
        if(!empty($r['qualifies'])||!empty($r['refunded'])||!empty($r['uncertain'])){
            $key=$r['payment']??null;
            if(!is_string($key)||$key==='')throw new RuntimeException('Missing normalized payment key');
            $groups[$key][$id]=$r;
        }
    }
    $byCurrency=[];$days=[];$origins=[];$count=0;$ambiguous=0;$invalid=0;
    $add=static function(array &$group,string $currency,float $amount):void{
        $group[$currency]??=['orders'=>0,'gross_order_total'=>0.0];
        $group[$currency]['orders']++;
        $group[$currency]['gross_order_total']+=$amount;
    };
    foreach($groups as $group){
        $eligible=array_filter($group,static fn($r)=>!empty($r['qualifies'])&&$inside($day($r['paid']??null)));
        if(!$eligible)continue;
        if(count($group)!==1){$ambiguous++;continue;}
        $id=array_key_first($eligible);$r=$eligible[$id];$date=$day($r['paid']);
        $currency=fv_tracking_currency($r['currency']??null);$amount=fv_tracking_number($r['amount']??null);
        if(!$currency||$amount===null||$amount<=0){$invalid++;continue;}
        $origin=in_array($r['origin']??null,['organic','paid','direct','other','unknown'],true)?$r['origin']:'unknown';
        $days[$date]??=[];$origins[$origin]??=[];
        $add($byCurrency,$currency,$amount);$add($days[$date],$currency,$amount);$add($origins[$origin],$currency,$amount);
        $privateOrders[$id]=['paid_day'=>$date]; // In-memory only; never included in the exported reference.
        $count++;
    }
    ksort($days);ksort($byCurrency);ksort($origins);
    return ['state'=>$ambiguous||$unverified||$invalid?'partial':'success','checked_at'=>gmdate('c'),'cache_fetched_at'=>$active['fetched_at'],'period'=>$period,'time_zone'=>'Europe/Amsterdam',
        'orders'=>$count,'by_currency'=>$byCurrency,'by_day'=>$days,'by_recorded_origin'=>$origins,'excluded_ambiguous_payment_groups'=>$ambiguous,'unverified_records'=>$unverified,'invalid_records'=>$invalid,'refunded_status_records'=>$refunded,
        'definition'=>'Conservatieve referentie: positieve betaalde orders met status processing/completed, enkelvoudige betaalgroepen, op betaaldatum. Orderbedrag inclusief btw/verzending, vóór eventuele deelretouren; geen boekhoudkundige netto-omzet. Volledig terugbetaalde status en ambigue groepen uitgesloten. Herkomst uit WooCommerce-attributiemetadata, geen bewezen kanaalbijdrage.'];
}

/** Exact order-ID comparison for FinalVit's current purchase producer.
 * Transaction IDs and cache keys stay in memory; no rows, identifiers or API error bodies are returned.
 * These are observed IDs, not proof of consent, delivery, financial accuracy or causality.
 */
function fv_tracking_order_id(mixed $id):?string {
    if(!is_string($id)&&!is_int($id))return null;
    $s=(string)$id;
    return preg_match('/\A[1-9][0-9]{0,18}\z/D',$s)?$s:null;
}
function fv_tracking_transaction_match(array $active,array $woo,array $ga,string $token,string $property,callable $http):array {
    $out=['state'=>'error','reason'=>'reference_not_available','checked_at'=>gmdate('c')];
    try{
        $period=$ga['period']??null;$totals=$ga['tables']['totals']??[];
        if(!is_array($period)||($woo['period']??null)!==$period||!in_array($woo['state']??null,['success','partial'],true)||($totals['state']??null)!=='success'||($totals['time_zone']??null)!=='Europe/Amsterdam'||($woo['time_zone']??null)!=='Europe/Amsterdam'||($active['fetched_at']??null)!==($woo['cache_fetched_at']??null))return $out;
        $privateOrders=[];
        $reference=fv_tracking_woo_reference($active,$period,$privateOrders);
        // Recompute the same conservative subset, including every exclusion. A partial
        // reference must never be promoted to complete or supplied with forged coverage.
        // JSON preserves value types but treats 100.0 and 100 equally after archive storage.
        foreach(['state','cache_fetched_at','period','time_zone','orders','by_currency','by_day','by_recorded_origin','excluded_ambiguous_payment_groups','unverified_records','invalid_records','refunded_status_records'] as $key){
            if(!array_key_exists($key,$woo)||json_encode($reference[$key],JSON_THROW_ON_ERROR)!==json_encode($woo[$key],JSON_THROW_ON_ERROR))return $out;
        }
        $wooPartial=$reference['state']==='partial';
        $wooExclusions=[
            'ambiguous_payment_groups'=>$reference['excluded_ambiguous_payment_groups'],
            'unverified_records'=>$reference['unverified_records'],
            'invalid_records'=>$reference['invalid_records'],
            'refunded_status_records'=>$reference['refunded_status_records'],
        ];
        // Exact keys only: no stripping prefixes, matching on amount or guessing order IDs.
        foreach($active['rows'] as $id=>$row)if(fv_tracking_order_id($id)===null)return $out;
        $out['period']=$period;
        $out['reason']='ga4_transaction_report_unavailable';
        if(!fv_google_service_valid('ga4',$property)||($ga['property']??null)!==$property)return $out;
        $expected=fv_tracking_number($totals['rows'][0]['ecommercePurchases']??null);
        if($expected===null||floor($expected)!==$expected)return $out;
        $limit=1000;
        $body=['dateRanges'=>[['startDate'=>$period['start'],'endDate'=>$period['end']]],
            'dimensions'=>[['name'=>'date'],['name'=>'transactionId']],
            'metrics'=>[['name'=>'ecommercePurchases']],
            'dimensionFilter'=>['filter'=>['fieldName'=>'eventName','stringFilter'=>['matchType'=>'EXACT','value'=>'purchase','caseSensitive'=>true]]],
            'limit'=>(string)$limit];
        $d=$http('https://analyticsdata.googleapis.com/v1beta/'.$property.':runReport',$token,$body,false);
        $rows=$d['rows']??[];$count=$d['rowCount']??(!$rows?0:null);
        if(!is_array($rows)||!array_is_list($rows)||count($rows)>$limit||!is_int($count)||$count<count($rows)||array_column($d['dimensionHeaders']??[],'name')!==['date','transactionId']||array_column($d['metricHeaders']??[],'name')!==['ecommercePurchases'])return $out;
        $meta=$d['metadata']??[];
        $flags=[
            'woo_reference_partial'=>$wooPartial,
            'thresholded'=>!empty($meta['subjectToThresholding']),
            'sampled'=>!empty($meta['samplingMetadatas']),
            'other_row'=>!empty($meta['dataLossFromOtherRow']),
            'restricted'=>!empty($meta['schemaRestrictionResponse']['activeMetricRestrictions']),
            'truncated'=>$count>count($rows)||!empty($meta['dataTruncationReasons']),
            'time_zone_mismatch'=>($meta['timeZone']??null)!=='Europe/Amsterdam',
            'invalid_rows'=>false,'totals_mismatch'=>false,
        ];
        $seen=[];$matched=[];$dateDifferences=[];$purchaseEvents=0;$unusableEvents=0;$outsideEvents=0;$unknownEvents=0;$distinctOutside=[];$distinctUnknown=[];
        foreach($rows as $row){
            $values=$row['dimensionValues']??[];$metrics=$row['metricValues']??[];
            if(!is_array($values)||!is_array($metrics)||count($values)!==2||count($metrics)!==1){$flags['invalid_rows']=true;continue;}
            $date=fv_tracking_dimension('date',$values[0]['value']??null);
            $n=fv_tracking_number($metrics[0]['value']??null);
            if($date==='(unknown)'||$date<$period['start']||$date>$period['end']||$n===null||floor($n)!==$n||$n>PHP_INT_MAX){$flags['invalid_rows']=true;continue;}
            if($n===0.0)continue;
            $purchaseEvents+=$n;
            $id=fv_tracking_order_id($values[1]['value']??null);
            if($id===null){$unusableEvents+=$n;continue;}
            $seen[$id]=($seen[$id]??0)+$n;
            if(isset($privateOrders[$id])){
                $matched[$id]=true;
                if($date!==$privateOrders[$id]['paid_day'])$dateDifferences[$id]=true;
            }elseif(isset($active['rows'][$id])){
                $outsideEvents+=$n;$distinctOutside[$id]=true;
            }else{
                $unknownEvents+=$n;$distinctUnknown[$id]=true;
            }
        }
        $flags['totals_mismatch']=abs($purchaseEvents-$expected)>0.001;
        $complete=!in_array(true,$flags,true);
        return ['state'=>$complete?'success':'partial','checked_at'=>gmdate('c'),'period'=>$period,'flags'=>$flags,
            'woo_reference_state'=>$reference['state'],'woo_reference_exclusions'=>$wooExclusions,
            'woo_reference_orders'=>count($privateOrders),'ga4_purchase_events_in_rows'=>$purchaseEvents,'ga4_expected_purchase_events'=>$expected,
            'ga4_distinct_numeric_ids'=>count($seen),'matched_woo_orders'=>count($matched),
            'woo_orders_not_seen_in_rows'=>count($privateOrders)-count($matched),
            'matched_orders_with_different_event_date'=>count($dateDifferences),
            'ga4_ids_with_multiple_purchase_events'=>count(array_filter($seen,static fn($v)=>$v>1)),
            'ga4_events_without_usable_order_id'=>$unusableEvents,
            'ga4_events_outside_woo_reference'=>$outsideEvents,'ga4_distinct_ids_outside_woo_reference'=>count($distinctOutside),
            'ga4_events_unknown_to_woo_cache'=>$unknownEvents,'ga4_distinct_ids_unknown_to_woo_cache'=>count($distinctUnknown),
            'definition'=>'Exacte vergelijking van numerieke Woo-order-ID met GA4 purchase transactionId binnen dezelfde 28 dagen. Woo-aantallen betreffen alleen de eenduidige referentie; uitgesloten betaalgroepen en onzekere/ongeldige records worden niet gematcht of geschat. Een gedeeltelijke Woo-referentie geeft altijd een gedeeltelijke vergelijking. Niet-gevonden IDs zijn niet automatisch gemiste aankopen: eventdatum, toestemming, modellering, refunds, alternatieve ID-formaten en dekking kunnen verschillen. Geen individuele IDs opgeslagen of geëxporteerd.'];
    }catch(Throwable $e){return $out;}
}
