<?php
declare(strict_types=1);
// Admin-only view helper; call only from the authenticated daily-data page.
function fv_tracking_view_value(mixed $v):string{
    if($v===null)return '—';
    if(is_bool($v))return $v?'Ja':'Nee';
    if(is_int($v)||is_float($v))return number_format($v,floor((float)$v)==(float)$v?0:2,',','.');
    if(is_string($v))return fv_html($v);
    if(is_array($v))return implode(', ',array_map('fv_tracking_view_value',array_filter($v,static fn($x)=>is_scalar($x)||$x===null)));
    return '—';
}
function fv_tracking_view_status(string $state):string{
    return ['success'=>'Opgehaald','partial'=>'Onvolledig','error'=>'Niet beschikbaar','skipped'=>'Niet ingericht'][$state]??'Niet beschikbaar';
}
function fv_tracking_view_table(array $columns,array $rows):void{
    if(!$rows){echo '<p class="field-note">Geen rijen beschikbaar; dit is niet automatisch nul.</p>';return;}
    echo '<div style="overflow-x:auto;max-width:100%;margin:12px 0"><table style="border-collapse:collapse;font-size:12px;width:100%;text-align:left"><thead><tr>';
    foreach($columns as $label)echo '<th style="padding:7px;border-bottom:1px solid #b9c9d4;white-space:nowrap">'.fv_html($label).'</th>';
    echo '</tr></thead><tbody>';
    foreach($rows as $r){
        echo '<tr>';
        foreach($columns as $key=>$label)echo '<td style="padding:7px;border-bottom:1px solid #e1e9ee;vertical-align:top;overflow-wrap:anywhere">'.fv_tracking_view_value($r[$key]??null).'</td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}
function fv_tracking_view_ga4(array $report):void{
    echo '<h4>Google Analytics · verkeersherkomst en e-commerce</h4>';
    echo '<p class="field-note">Periode: '.fv_tracking_view_value($report['period']['start']??null).' t/m '.fv_tracking_view_value($report['period']['end']??null).'. GA4 meet gebeurtenissen; dit is geen financiële administratie.</p>';
    $labels=['totals'=>'Totaaloverzicht','days'=>'Per dag','sessions_by_channel'=>'Sessies per kanaal','sessions_by_source'=>'Sessies per bron/medium','first_user_channel'=>'Eerste gebruikersherkomst','countries'=>'Landen van bezoekers','events'=>'E-commerce-events'];
    $all=['date'=>'Dag','sessionDefaultChannelGroup'=>'Sessiekanaal','sessionSource'=>'Bron','sessionMedium'=>'Medium','firstUserDefaultChannelGroup'=>'Eerste kanaal','countryId'=>'Land','eventName'=>'Event','activeUsers'=>'Actieve gebruikers','newUsers'=>'Nieuwe gebruikers','totalUsers'=>'Gebruikers','sessions'=>'Sessies','keyEvents'=>'Key events','ecommercePurchases'=>'Purchase-events','grossPurchaseRevenue'=>'Bruto aankoopwaarde GA4','purchaseRevenue'=>'Aankoopwaarde na refunds GA4','refundAmount'=>'Refundwaarde GA4','eventCount'=>'Aantal events','eventValue'=>'Som eventwaarde'];
    foreach($labels as $key=>$label){
        $table=$report['tables'][$key]??[];
        echo '<details'.(in_array($key,['totals','sessions_by_channel','events'],true)?' open':'').'><summary>'.fv_html($label.' · '.fv_tracking_view_status($table['state']??'error')).'</summary>';
        $flags=array_keys(array_filter($table['flags']??[]));
        echo '<p class="field-note">Valuta: '.fv_tracking_view_value($table['currency']??null).' · Tijdzone: '.fv_tracking_view_value($table['time_zone']??null).' · Rijen: '.fv_tracking_view_value($table['returned_rows']??null).' / '.fv_tracking_view_value($table['row_count']??null).'</p>';
        if($flags)echo '<p class="field-note">Dekkingswaarschuwingen: '.fv_tracking_view_value($flags).'</p>';
        if(!empty($table['labels_reduced']))echo '<p class="field-note">Onbekende bronlabels zijn gereduceerd; dezelfde zichtbare labels kunnen meerdere oorspronkelijke rijen omvatten. Unieke gebruikers niet optellen.</p>';
        $rows=$table['rows']??[];
        $columns=$rows?array_intersect_key($all,$rows[0]):[];
        if($key==='totals'&&$rows){
            // A narrow definition/value view works on phones without horizontal scrolling.
            foreach($columns as $col=>$name)echo '<p>'.fv_html($name).': <strong>'.fv_tracking_view_value($rows[0][$col]??null).'</strong></p>';
        }else fv_tracking_view_table($columns,$rows);
        if($key==='events')echo '<p class="field-note">Een niet-teruggegeven event is niet bewezen afwezig. Aantallen zijn geen unieke winkelwagens. Een eventwaarde van nul bij wel gemeten gebeurtenissen is een diagnose-signaal, geen bewijs van een specifieke oorzaak.</p>';
        echo '</details>';
    }
}
function fv_tracking_view_gtm(array $report):void{
    echo '<h4>Tag Manager · gepubliceerde container</h4><p>Container '.fv_tracking_view_value($report['public_id']??null).' · versie '.fv_tracking_view_value($report['version']??null).'</p>';
    $counts=$report['counts']??[];
    echo '<p>'.fv_tracking_view_value($counts['tags']??null).' tags · '.fv_tracking_view_value($counts['triggers']??null).' triggers · '.fv_tracking_view_value($counts['variables']??null).' variabelen</p>';
    echo '<p class="field-note">Statische configuratie. Geen bewijs van werkende events, correcte consent, of dubbele/ontbrekende purchases. Namen en ruwe configuratiewaarden zijn bewust weggelaten.</p>';
    $rows=[];
    foreach($report['literal_event_candidates']??[] as $event=>$ids)$rows[]=['event'=>$event,'ids'=>$ids?:['Geen letterlijke kandidaat gevonden']];
    fv_tracking_view_table(['event'=>'Event','ids'=>'Niet-gepauzeerde kandidaat-tag-ID’s'],$rows);
    echo '<details><summary>Tags en koppelingen</summary>';
    $tags=[];
    foreach($report['tags']??[] as $tag)$tags[]=$tag+['fields'=>$tag['signals']['fields']??[],'destinations'=>$tag['signals']['destinations']??[],'variable_ids'=>$tag['signals']['variable_ids']??[],'ecommerce_flag'=>$tag['signals']['ecommerce_flag']??null,'dynamic_event'=>$tag['signals']['dynamic_event']??null];
    fv_tracking_view_table(['id'=>'ID','type'=>'Type','paused'=>'Gepauzeerd','firing_trigger_ids'=>'Triggers','blocking_trigger_ids'=>'Blokkerend','candidate_events'=>'Event-kandidaten','fields'=>'Herkenbare velden','destinations'=>'Google ID’s','variable_ids'=>'Variabelen','ecommerce_flag'=>'E-commerce flag','dynamic_event'=>'Dynamisch event','consent_status'=>'Consent'],$tags);
    echo '</details><details><summary>Triggers en variabelen</summary>';
    fv_tracking_view_table(['id'=>'Trigger-ID','type'=>'Type','literal_events'=>'Letterlijke events','condition_count'=>'Voorwaarden'],$report['triggers']??[]);
    $variables=[];
    foreach($report['variables']??[] as $v)$variables[]=$v+['fields'=>$v['signals']['fields']??[],'variable_ids'=>$v['signals']['variable_ids']??[]];
    fv_tracking_view_table(['id'=>'Variabele-ID','type'=>'Type','fields'=>'Herkenbare velden','variable_ids'=>'Variabele-referenties'],$variables);
    echo '</details>';
}
function fv_tracking_view_ads(array $report):void{
    echo '<h4>Google Ads · conversiecontrole</h4><p class="field-note">Actie-inventaris: '.fv_html(fv_tracking_view_status($report['actions_state']??'error')).' · categorie-rapport: '.fv_html(fv_tracking_view_status($report['categories_state']??'error')).'</p>';
    echo '<p>Periode: '.fv_tracking_view_value($report['period']['start']??null).' t/m '.fv_tracking_view_value($report['period']['end']??null).' · '.fv_tracking_view_value($report['currency']??null).'<br>Advertentiekosten: '.fv_tracking_view_value($report['cost']??null).'<br>ROAS uitsluitend categorie PURCHASE: <strong>'.fv_tracking_view_value($report['purchase_category_roas']??null).'</strong></p>';
    echo '<p class="field-note">Dit is Google Ads-toeschrijving, geen bewezen extra omzet. Categorie PURCHASE alleen is nog geen validatie van de aankoopactie. Conversies kunnen fractioneel zijn. Alles-conversies zijn geen extra aankopen boven op de gewone conversies.</p>';
    if(array_key_exists('category_totals_match',$report))echo '<p class="field-note">Categorietotalen sluiten aan op algemeen Ads-rapport: '.fv_tracking_view_value($report['category_totals_match']).'</p>';
    fv_tracking_view_table(['category'=>'Categorie','conversions'=>'Conversies','conversion_value'=>'Conversiewaarde','all_conversions'=>'Alle conversies','all_conversion_value'=>'Alle conversiewaarde'],$report['categories']??[]);
    echo '<details><summary>Conversieacties en instellingen</summary>';
    fv_tracking_view_table(['id'=>'Actie-ID','category'=>'Categorie','type'=>'Type','status'=>'Status','primary'=>'Primair','counting_type'=>'Telmethode','click_lookback_days'=>'Klikvenster dagen','always_default_value'=>'Vaste waarde','attribution_model'=>'Attributie','ga4_event'=>'GA4-event'],$report['actions']??[]);
    echo '</details>';
}
function fv_tracking_view_woo(array $reference):void{
    echo '<h4>WooCommerce · betaalde-orderreferentie</h4>';
    if(($reference['state']??null)==='error'){echo '<p class="field-note">De orderreferentie is nog niet beschikbaar.</p>';return;}
    echo '<p><strong>'.fv_tracking_view_value($reference['orders']??null).'</strong> onbetwiste enkelvoudige betaalgroepen · '.fv_html(fv_tracking_view_status($reference['state']??'error')).'<br>Periode: '.fv_tracking_view_value($reference['period']['start']??null).' t/m '.fv_tracking_view_value($reference['period']['end']??null).'</p>';
    echo '<p class="field-note">Bruto orderbedrag inclusief btw/verzending, vóór eventuele deelretouren. Geen netto-omzet. Volledig terugbetaalde orders en ambigue betaalgroepen niet inbegrepen. Herkomst komt uit WooCommerce, niet uit Ads.</p>';
    echo '<p class="field-note">Ambigue betaalgroepen: '.fv_tracking_view_value($reference['excluded_ambiguous_payment_groups']??null).' · ongeverifieerde records: '.fv_tracking_view_value($reference['unverified_records']??null).' · volledig terugbetaalde status: '.fv_tracking_view_value($reference['refunded_status_records']??null).'</p>';
    $rows=[];foreach($reference['by_currency']??[] as $currency=>$r)$rows[]=$r+['currency'=>$currency];
    fv_tracking_view_table(['currency'=>'Valuta','orders'=>'Orders','gross_order_total'=>'Bruto orderbedrag'],$rows);
    $rows=[];foreach($reference['by_recorded_origin']??[] as $origin=>$currencies)foreach($currencies as $currency=>$r)$rows[]=$r+['origin'=>$origin,'currency'=>$currency];
    fv_tracking_view_table(['origin'=>'Woo-herkomst','currency'=>'Valuta','orders'=>'Orders','gross_order_total'=>'Bruto orderbedrag'],$rows);
}
function fv_tracking_view(PDO $db,int $run,array $channelNames):void{
    $q=$db->prepare("SELECT channel_id,source,outcome,fresh,payload FROM fv_daily_reports WHERE run_id=? AND source IN ('woo','ga4_detail','gtm','ads_audit') ORDER BY channel_id,source");
    $q->execute([$run]);$groups=[];
    foreach($q as $r){
        $p=json_decode($r['payload'],true,32);
        if(!is_array($p))continue;
        if($r['source']==='woo'){
            if(!is_array($p['report']['purchase_reference']??null))continue;
            $report=$p['report']['purchase_reference'];
        }else{
            if($r['outcome']==='skipped')continue;
            $report=is_array($p['report']??null)?$p['report']:null;
        }
        $groups[$r['channel_id']][$r['source']]=['report'=>$report,'outcome'=>$r['outcome'],'fresh'=>(bool)$r['fresh']];
    }
    echo '<hr><section id="tracking"><h3>Tracking &amp; Analytics · diagnose ronde #'.$run.'</h3>';
    echo '<p class="field-note">Geen live trackingwijzigingen. Een opgehaald rapport bewijst niet dat de metingen correct werken. Alleen gegevens van deze ronde worden naast elkaar getoond.</p>';
    if(!$groups)echo '<p>Nog geen uitgebreide trackingdiagnose beschikbaar in deze ronde. Kies een nieuwe ronde na de update.</p>';
    $sources=['woo'=>'WooCommerce','ga4_detail'=>'Google Analytics','gtm'=>'Tag Manager','ads_audit'=>'Google Ads'];
    foreach($groups as $channel=>$data){
        echo '<h4>'.fv_html($channelNames[$channel]??$channel).'</h4>';
        $woo=$data['woo']['report']??null;$ga=$data['ga4_detail']['report']??null;$totals=$ga['tables']['totals']??[];
        $purchases=$totals['rows'][0]['ecommercePurchases']??null;
        if(is_array($woo)&&isset($woo['orders'])&&is_numeric($purchases)){
            echo '<p><strong>'.fv_tracking_view_value($woo['orders']).'</strong> Woo-orderreferentie tegenover <strong>'.fv_tracking_view_value($purchases).'</strong> GA4 purchase-events.</p>';
            if(($woo['period']??null)===($ga['period']??null)&&($totals['time_zone']??null)===($woo['time_zone']??null)&&($woo['state']??null)==='success'&&($totals['state']??null)==='success'&&!empty($data['woo']['fresh'])){
                echo '<p class="field-note">Tellingverschil GA4 minus Woo-referentie: '.fv_tracking_view_value($purchases-$woo['orders']).'. Geen automatische dekking of correctie; definities, consent, timing en refunds kunnen verschillen.</p>';
            }else echo '<p class="field-note">Periode, datadekking, tijdzone of Woo-status onvoldoende vergelijkbaar; geen verschilratio berekend.</p>';
        }
        foreach($sources as $source=>$label){
            if(!isset($data[$source]))continue;
            $entry=$data[$source];$report=$entry['report'];
            echo '<details><summary>'.fv_html($label.' · '.fv_tracking_view_status($entry['outcome'])).'</summary>';
            if(!$report)echo '<p class="field-note">Rapport niet beschikbaar. Controleer de verbindingsstatus in het logboek.</p>';
            elseif($source==='woo')fv_tracking_view_woo($report);
            elseif($source==='ga4_detail')fv_tracking_view_ga4($report);
            elseif($source==='gtm')fv_tracking_view_gtm($report);
            else fv_tracking_view_ads($report);
            echo '</details>';
        }
    }
    echo '</section>';
}
