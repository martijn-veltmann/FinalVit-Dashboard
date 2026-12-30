<?php
declare(strict_types=1);
// Presentation only. All data is read from the selected stored synchronization run.
require_once __DIR__.'/portal-tracking-view.php';
function fv_daily_ui_l(string $lang,string $nl,string $en,string $de):string{return match($lang){'en'=>$en,'de'=>$de,default=>$nl};}
function fv_daily_ui_e(string $v):string{return fv_html($v);}
function fv_daily_ui_time(mixed $value):string{
    if(!is_string($value)||$value==='')return '—';
    try{return (new DateTimeImmutable($value,new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Europe/Amsterdam'))->format('d-m-Y H:i');}catch(Throwable){return '—';}
}
function fv_daily_ui_status(string $lang,string $state):string{
    $labels=[
        'queued'=>['In wachtrij','Queued','Warteschlange'],'running'=>['Bezig','Running','Läuft'],
        'complete'=>['Voltooid','Completed','Abgeschlossen'],'partial'=>['Gedeeltelijk','Partial','Teilweise'],
        'failed'=>['Mislukt','Failed','Fehlgeschlagen'],'interrupted'=>['Onderbroken','Interrupted','Unterbrochen'],
        'no_data'=>['Geen bronnen','No sources','Keine Quellen'],'success'=>['Bijgewerkt','Updated','Aktualisiert'],
        'error'=>['Niet bijgewerkt','Not updated','Nicht aktualisiert'],'skipped'=>['Niet ingericht','Not configured','Nicht eingerichtet'],
        'missing'=>['Nog niet opgehaald','Not collected yet','Noch nicht abgerufen'],
    ];
    $label=$labels[$state]??['Onbekend','Unknown','Unbekannt'];
    $tone=match($state){'complete','success'=>'good','partial'=>'warn','failed','error','interrupted'=>'bad','queued','running'=>'busy',default=>'neutral'};
    return '<span class="daily-chip daily-'.$tone.'"><span aria-hidden="true"></span>'.fv_daily_ui_e(fv_daily_ui_l($lang,...$label)).'</span>';
}
function fv_daily_ui_names(string $lang):array{
    return ['woo'=>'WooCommerce','gsc'=>'Search Console','ga4'=>'Google Analytics (GA4)','ads'=>'Google Ads','merchant'=>'Merchant Center','meta'=>'Meta Ads','facebook'=>'Facebook Insights','instagram'=>'Instagram Insights','meta_catalog'=>fv_daily_ui_l($lang,'Meta Catalogus','Meta Catalog','Meta-Katalog'),'meta_pixel'=>'Meta Pixel','ga4_detail'=>fv_daily_ui_l($lang,'GA4 · uitgebreide rapporten','GA4 · detailed reports','GA4 · Detailberichte'),'gtm'=>'Google Tag Manager','ads_audit'=>fv_daily_ui_l($lang,'Google Ads · conversiecontrole','Google Ads · conversion audit','Google Ads · Conversion-Prüfung')];
}
function fv_daily_ui_counts(array $reports):array{
    return array_replace(['success'=>0,'partial'=>0,'error'=>0,'skipped'=>0],array_count_values(array_column($reports,'outcome')));
}
function fv_daily_ui_scope(array $rows,string $scope):array{
    return array_values(array_filter($rows,static fn($r)=>$scope==='all'||($r['channel_id']??null)===$scope));
}
function fv_daily_ui_card(string $label,string $value,string $hint='',string $tone=''):void{
    echo '<article class="daily-kpi'.($tone!==''?' daily-kpi-'.$tone:'').'"><span class="daily-label">'.fv_daily_ui_e($label).'</span><strong>'.fv_daily_ui_e($value).'</strong><small>'.fv_daily_ui_e($hint).'</small></article>';
}
function fv_daily_ui_run_list(string $lang,array $runs,?array $selected,string $view,string $scope):void{
    $t=static fn($nl,$en,$de)=>fv_daily_ui_l($lang,$nl,$en,$de);
    echo '<div class="daily-run-list">';
    if(!$runs)echo '<p class="daily-muted">'.fv_daily_ui_e($t('Nog geen rondes.','No runs yet.','Noch keine Läufe.')).'</p>';
    foreach($runs as $r){
        $id=(int)$r['id'];$active=$id===(int)($selected['id']??0);
        $url='./?settings='.($view==='tracking'?'tracking':'daily').'&amp;scope='.rawurlencode($scope).'&amp;run='.$id;
        echo '<a class="daily-run'.($active?' selected':'').'" href="'.$url.'" data-daily-run="'.$id.'"'.($active?' aria-current="true"':'').'><span><strong>#'.$id.'</strong> <small>'.fv_daily_ui_e($r['kind']==='daily'?$t('Automatisch','Automatic','Automatisch'):$t('Handmatig','Manual','Manuell')).'</small><small>'.fv_daily_ui_e(fv_daily_ui_time($r['started_at']??$r['requested_at']??null)).'</small></span>'.fv_daily_ui_status($lang,(string)$r['state']).'</a>';
    }
    echo '</div>';
}
function fv_daily_ui_sync_form(string $lang,string $view,string $scope,string $csrf,bool $pending):void{
    $t=static fn($nl,$en,$de)=>fv_daily_ui_l($lang,$nl,$en,$de);
    echo '<form method="post" action="daily-data.php" data-daily-queue class="daily-queue-form"><input type="hidden" name="action" value="queue"><input type="hidden" name="csrf" value="'.fv_daily_ui_e($csrf).'"><input type="hidden" name="view" value="'.fv_daily_ui_e($view).'"><input type="hidden" name="scope" value="'.fv_daily_ui_e($scope).'"><button type="submit" class="primary"'.($pending?' disabled':'').'>'.fv_daily_ui_e($pending?$t('Synchronisatie aangevraagd','Synchronization requested','Synchronisierung angefordert'):$t('Alles actualiseren','Refresh all','Alles aktualisieren')).'</button></form>';
}
function fv_daily_ui_sources(string $lang,array $rows):void{
    $t=static fn($nl,$en,$de)=>fv_daily_ui_l($lang,$nl,$en,$de);
    $names=fv_daily_ui_names($lang);$bySource=array_column($rows,null,'source');
    if(!$rows){echo '<p class="daily-muted">'.fv_daily_ui_e($t('Voor dit kanaal zijn nog geen bronresultaten in deze ronde.','No source results for this channel in this run.','Keine Quellergebnisse für diesen Kanal in diesem Lauf.')).'</p>';return;}
    foreach($names as $id=>$name){
        $r=$bySource[$id]??null;
        $state=(string)($r['outcome']??'missing');
        echo '<details class="daily-source" data-daily-detail="'.fv_daily_ui_e($id).'"><summary><span class="daily-source-name">'.fv_daily_ui_e($name).'</span>'.fv_daily_ui_status($lang,$state).'<small>'.fv_daily_ui_e(fv_daily_ui_time($r['report_at']??null)).'</small></summary><div class="daily-detail">';
        if($r){
            echo '<p>'.fv_daily_ui_e((string)($r['message']??'')).'</p><p class="daily-muted">'.fv_daily_ui_e($t('Rapporttijd','Report time','Berichtszeit')).': '.fv_daily_ui_e(fv_daily_ui_time($r['report_at']??null)).' · '.fv_daily_ui_e(!empty($r['fresh'])?$t('Nieuwe volledige momentopname bevestigd','New complete snapshot confirmed','Neue vollständige Momentaufnahme bestätigt'):$t('Geen nieuwe volledige momentopname bevestigd','No new complete snapshot confirmed','Keine neue vollständige Momentaufnahme bestätigt')).'</p>';
        }else echo '<p class="daily-muted">'.fv_daily_ui_e($t('Deze bron is niet vastgelegd in de geselecteerde ronde.','This source was not recorded in the selected run.','Diese Quelle wurde in diesem Lauf nicht erfasst.')).'</p>';
        echo '</div></details>';
    }
}
function fv_daily_ui_diagnosis_count(array $data):int{
    return count(array_filter($data,static fn($entry)=>is_array($entry['report']??null)));
}
function fv_daily_ui_transaction_match(string $lang,?array $report):void{
    $t=static fn($nl,$en,$de)=>fv_daily_ui_l($lang,$nl,$en,$de);
    $state=$report['state']??'missing';
    echo '<details class="daily-report-detail" data-daily-detail="transaction-match"><summary><strong>'.fv_daily_ui_e($t('Transactiecontrole Woo ↔ GA4','Woo ↔ GA4 transaction check','Woo ↔ GA4 Transaktionsabgleich')).'</strong>'.fv_daily_ui_status($lang,$state).'</summary><div class="daily-detail">';
    if(!in_array($state,['success','partial'],true)){
        echo '<p class="daily-muted">'.fv_daily_ui_e($t('Nog geen vergelijkbare transactiegegevens in deze ronde. Er worden geen ontbrekende orders geschat.','No comparable transaction data in this run. Missing orders are not estimated.','Noch keine vergleichbaren Transaktionsdaten in diesem Lauf. Fehlende Bestellungen werden nicht geschätzt.')).'</p>';
    }else{
        $wooPartial=($report['woo_reference_state']??null)==='partial'||!empty($report['flags']['woo_reference_partial']);
        if($wooPartial)echo '<p class="daily-note daily-warn">'.fv_daily_ui_e($t('De Woo-referentie is gedeeltelijk. De Woo-aantallen hieronder gaan alleen over de eenduidige deelverzameling. Uitgesloten of onzekere orders worden niet als ontbrekende GA4-aankopen meegeteld.','The Woo reference is partial. The Woo counts below cover only the unambiguous subset. Excluded or uncertain orders are not counted as missing GA4 purchases.','Die Woo-Referenz ist unvollständig. Die folgenden Woo-Zahlen beziehen sich nur auf die eindeutige Teilmenge. Ausgeschlossene oder unsichere Bestellungen werden nicht als fehlende GA4-Käufe gezählt.')).'</p>';
        $labels=[
            'woo_reference_orders'=>$wooPartial?$t('Vergelijkbare Woo-orders (deelverzameling)','Comparable Woo orders (subset)','Vergleichbare Woo-Bestellungen (Teilmenge)'):$t('Betaalde Woo-orderreferentie','Paid Woo order reference','Woo-Referenz bezahlter Bestellungen'),
            'matched_woo_orders'=>$t('Exacte ID-overeenkomsten','Exact ID matches','Exakte ID-Übereinstimmungen'),
            'woo_orders_not_seen_in_rows'=>$t('Woo-orders niet gevonden in teruggegeven rijen','Woo orders not found in returned rows','Woo-Bestellungen nicht in zurückgegebenen Zeilen gefunden'),
            'matched_orders_with_different_event_date'=>$t('Overeenkomsten met afwijkende eventdatum','Matches with differing event date','Übereinstimmungen mit abweichendem Ereignisdatum'),
            'ga4_ids_with_multiple_purchase_events'=>$t('IDs met meerdere gemeten purchases','IDs with multiple measured purchases','IDs mit mehreren gemessenen Käufen'),
            'ga4_events_without_usable_order_id'=>$t('GA4-events zonder bruikbare order-ID','GA4 events without usable order ID','GA4-Events ohne verwendbare Bestell-ID'),
            'ga4_events_outside_woo_reference'=>$t('GA4-events bij orders buiten de referentie','GA4 events for orders outside reference','GA4-Events für Bestellungen außerhalb der Referenz'),
            'ga4_events_unknown_to_woo_cache'=>$t('GA4-events met onbekende order-ID','GA4 events with unknown order ID','GA4-Events mit unbekannter Bestell-ID'),
        ];
        foreach($labels as $key=>$label)echo '<div class="daily-check"><span>'.fv_daily_ui_e($label).'</span><strong>'.fv_tracking_view_value($report[$key]??null).'</strong></div>';
        if($wooPartial){
            $exclusions=[
                'ambiguous_payment_groups'=>$t('Uitgesloten betaalgroepen','Excluded payment groups','Ausgeschlossene Zahlungsgruppen'),
                'unverified_records'=>$t('Onzekere Woo-records','Unverified Woo records','Ungeprüfte Woo-Datensätze'),
                'invalid_records'=>$t('Ongeldige Woo-records','Invalid Woo records','Ungültige Woo-Datensätze'),
                'refunded_status_records'=>$t('Woo-records met terugbetaalde status','Woo records with refunded status','Woo-Datensätze mit Erstattungsstatus'),
            ];
            foreach($exclusions as $key=>$label)echo '<div class="daily-check"><span>'.fv_daily_ui_e($label).'</span><strong>'.fv_tracking_view_value($report['woo_reference_exclusions'][$key]??null).'</strong></div>';
            echo '<p class="daily-muted">'.fv_daily_ui_e($t('Deze aantallen hebben verschillende eenheden en kunnen overlappen; tel ze niet op.','These counts use different units and may overlap; do not add them together.','Diese Zahlen verwenden unterschiedliche Einheiten und können sich überschneiden; nicht addieren.')).'</p>';
        }
        if($state==='partial')echo '<p class="daily-note daily-warn">'.fv_daily_ui_e($t('Onvolledige vergelijking: de telling kan afwijken door rapportdekking, timing of onbruikbare rijen.','Incomplete comparison: counts may differ due to report coverage, timing or unusable rows.','Unvollständiger Vergleich: Abweichungen durch Berichtsabdeckung, Zeitbezug oder unbrauchbare Zeilen möglich.')).'</p>';
        echo '<p class="daily-muted">'.fv_daily_ui_e($t('Een niet gevonden ID bewijst geen gemiste aankoop. Alleen exacte numerieke IDs worden in het geheugen vergeleken; geen order-IDs in rapport of export.','An unmatched ID does not prove a missing purchase. Only exact numeric IDs are compared in memory; no order IDs in reports or exports.','Eine nicht gefundene ID beweist keinen fehlenden Kauf. Nur exakte numerische IDs werden im Speicher verglichen; keine Bestell-IDs in Berichten oder Exporten.')).'</p>';
    }
    echo '</div></details>';
}
function fv_daily_ui_view_item_check(string $lang,array $gtm,array $ga):void{
    $t=static fn($nl,$en,$de)=>fv_daily_ui_l($lang,$nl,$en,$de);
    $ids=[];
    foreach($gtm['tags']??[] as $tag){
        $signals=$tag['signals']??[];
        if(($tag['type']??null)==='gaawe'&&empty($tag['paused'])&&in_array('view_item',$signals['events']??[],true)&&($signals['ecommerce_flag']??null)===false&&empty(array_intersect($signals['parameter_keys']??[],['eventParameters','eventSettingsTable']))&&empty($signals['fields'])){
            $id=fv_tracking_id($tag['id']??null);if($id!==null)$ids[]=$id;
        }
    }
    if(!$ids)return;
    echo '<p class="daily-note daily-warn">'.fv_daily_ui_e($t('GTM-controle: GA4 view_item-tag(s)','GTM check: GA4 view_item tag(s)','GTM-Prüfung: GA4-view_item-Tag(s)')).' '.fv_daily_ui_e(implode(', ',$ids)).' — '.fv_daily_ui_e($t('automatische e-commercegegevens uitgeschakeld; geen expliciete parametermapping zichtbaar. Controleer items, value en currency.','automatic ecommerce data disabled; no explicit parameter mapping visible. Review items, value and currency.','automatische E-Commerce-Daten deaktiviert; keine explizite Parameterzuordnung sichtbar. Items, Value und Currency prüfen.')).'</p>';
    foreach($ga['tables']['events']['rows']??[] as $row){
        if(($row['eventName']??null)==='view_item'&&is_numeric($row['eventCount']??null)&&$row['eventCount']>0&&is_numeric($row['eventValue']??null)&&(float)$row['eventValue']===0.0){
            echo '<p class="daily-muted">'.fv_tracking_view_value($row['eventCount']).' '.fv_daily_ui_e($t('view_item-events met totale gemeten eventwaarde nul; controleer de daadwerkelijke tagpayload. Dit is geen omzet.','view_item events with total measured event value zero; validate the actual tag payload. This is not revenue.','view_item-Events mit gemessenem Gesamtwert null; tatsächliche Tag-Payload prüfen. Dies ist kein Umsatz.')).'</p>';break;
        }
    }
}
function fv_daily_ui_event_days(string $lang,array $ga):void{
    $t=static fn($nl,$en,$de)=>fv_daily_ui_l($lang,$nl,$en,$de);
    $table=$ga['tables']['events_by_day']??null;
    if(!is_array($table))return; // Older runs only have 28-day event totals.
    $state=$table['state']??'error';
    $rows=$table['rows']??[];
    echo '<details class="daily-report-detail" data-daily-detail="tracking-ga4-event-days"><summary><strong>GA4 · '.fv_daily_ui_e($t('E-commerce-events per dag','Daily ecommerce events','E-Commerce-Ereignisse pro Tag')).'</strong>'.fv_daily_ui_status($lang,$state).'</summary><div class="daily-detail">';
    if(!in_array($state,['success','partial'],true)||!$rows){
        echo '<p class="daily-muted">'.fv_daily_ui_e($t('Geen daggegevens beschikbaar. Het aantal events is onbekend.','No daily data available. The event count is unknown.','Keine Tagesdaten verfügbar. Die Anzahl der Ereignisse ist unbekannt.')).'</p>';
    }else{
        echo '<p class="daily-muted">'.fv_tracking_view_value($ga['period']['start']??null).' – '.fv_tracking_view_value($ga['period']['end']??null).' · '.fv_tracking_view_value($table['time_zone']??null).' · '.fv_daily_ui_e($t('Rapportvaluta','Report currency','Berichtswährung')).' '.fv_tracking_view_value($table['currency']??null).'</p>';
        $flags=$table['flags']??[];
        if($state==='partial'){
            $warnings=[];
            if(!empty($flags['time_zone_mismatch']))$warnings[]=$t('De dagen volgen een andere tijdzone dan Europe/Amsterdam.','Days use a different time zone from Europe/Amsterdam.','Die Tage folgen einer anderen Zeitzone als Europe/Amsterdam.');
            if(!empty($flags['missing_metadata'])||!empty($flags['missing_metrics']))$warnings[]=$t('Meetwaarden of rapportgegevens ontbreken.','Metrics or report details are missing.','Messwerte oder Berichtsangaben fehlen.');
            if(!empty($flags['thresholded'])||!empty($flags['restricted'])||!empty($flags['sampled'])||!empty($flags['other_row'])||!empty($flags['truncated']))$warnings[]=$t('GA4 geeft mogelijk een beperkt aantal events weer.','GA4 may show only part of the events.','GA4 zeigt möglicherweise nur einen Teil der Ereignisse.');
            if($warnings)echo '<p class="daily-note daily-warn">'.fv_daily_ui_e(implode(' ',$warnings)).'</p>';
        }
        echo '<p class="daily-muted">'.fv_daily_ui_e($t('Alleen gemelde dagen en events staan in de tabel. Een streepje betekent onbekend. Recente cijfers kunnen nog wijzigen. De eventwaarde is geen omzet.','Only reported days and events are listed. A dash means unknown. Recent figures may change. Event value is not revenue.','Nur gemeldete Tage und Ereignisse werden angezeigt. Ein Strich bedeutet unbekannt. Aktuelle Zahlen können sich noch ändern. Der Ereigniswert ist kein Umsatz.')).'</p>';
        fv_tracking_view_table(['date'=>$t('Dag','Day','Tag'),'eventName'=>$t('Event','Event','Ereignis'),'eventCount'=>$t('Aantal','Count','Anzahl'),'eventValue'=>$t('Som eventwaarde','Total event value','Summe der Ereigniswerte')],$rows);
    }
    echo '</div></details>';
}
function fv_daily_ui_tracking(string $lang,array $groups,string $scope,array $channelNames):void{
    $t=static fn($nl,$en,$de)=>fv_daily_ui_l($lang,$nl,$en,$de);
    if($scope==='all'){
        echo '<section class="daily-card daily-wide"><h2>'.fv_daily_ui_e($t('Kies een verkoopkanaal','Choose a sales channel','Vertriebskanal wählen')).'</h2><p class="daily-muted">'.fv_daily_ui_e($t('Tracking wordt per kanaal beoordeeld; conversies worden niet bij elkaar opgeteld.','Tracking is assessed separately by channel; conversions are not added together.','Tracking wird je Kanal bewertet; Conversions werden nicht addiert.')).'</p><div class="daily-channel-list">';
        foreach($channelNames as $id=>$name)echo '<button type="button" class="daily-channel" data-daily-scope="'.fv_daily_ui_e((string)$id).'"><strong>'.fv_daily_ui_e((string)$name).'</strong><small>'.fv_daily_ui_e((string)fv_daily_ui_diagnosis_count($groups[$id]??[])).' '.fv_daily_ui_e($t('rapporten beschikbaar','reports available','Berichte verfügbar')).'</small></button>';
        echo '</div></section>';return;
    }
    $data=$groups[$scope]??[];
    $woo=$data['woo']['report']??null;$ga=$data['ga4_detail']['report']??null;$ads=$data['ads_audit']['report']??null;$gtm=$data['gtm']['report']??null;
    $totals=$ga['tables']['totals']??[];$totalRow=$totals['rows'][0]??[];$purchases=$totalRow['ecommercePurchases']??null;
    $period=$ga['period']??$woo['period']??$ads['period']??[];
    $periodText=is_string($period['start']??null)&&is_string($period['end']??null)?$period['start'].' – '.$period['end']:'—';
    $n=static fn($v)=>$v===null?'—':(is_numeric($v)?number_format((float)$v,floor((float)$v)==(float)$v?0:2,',','.'):'—');
    echo '<div class="daily-kpis daily-wide daily-tracking-kpis">';
    fv_daily_ui_card($t('Woo betaalde-orderreferentie','Woo paid order reference','Woo-Referenz bezahlter Bestellungen'),$n($woo['orders']??null),$t('Geen netto-omzet','Not net revenue','Kein Nettoumsatz'));
    fv_daily_ui_card('GA4 · purchase-events',$n($purchases),$t('Gemeten events','Measured events','Gemessene Events'));
    $purchaseRow=null;foreach($ads['categories']??[] as $r)if(($r['category']??'')==='PURCHASE')$purchaseRow=$r;
    fv_daily_ui_card('Ads · PURCHASE',$n($purchaseRow['conversions']??null),$t('Platformtoeschrijving','Platform attribution','Plattformzuordnung'));
    fv_daily_ui_card('Ads · PURCHASE ROAS',$n($ads['purchase_category_roas']??null),$t('Nog niet gevalideerd','Not validated','Noch nicht validiert'));
    echo '</div><section class="daily-card daily-half"><h2>'.fv_daily_ui_e($t('Belangrijkste controles','Key checks','Wichtigste Prüfungen')).'</h2><p class="daily-muted">'.fv_daily_ui_e($t('Periode','Period','Zeitraum')).': '.fv_daily_ui_e($periodText).'</p>';
    $sources=['woo'=>'WooCommerce','ga4_detail'=>'Google Analytics','gtm'=>'Google Tag Manager','ads_audit'=>'Google Ads'];
    foreach($sources as $key=>$name){
        $entry=$data[$key]??null;$report=$entry['report']??null;
        echo '<div class="daily-check"><span>'.fv_daily_ui_e($name).'</span>'.fv_daily_ui_status($lang,(string)($entry['outcome']??'missing')).'</div>';
    }
    foreach(['Stape / DataLayer','Meta Pixel / CAPI','Consent / deduplicatie'] as $name)echo '<div class="daily-check"><span>'.fv_daily_ui_e($name).'</span><span class="daily-chip daily-neutral"><span></span>'.fv_daily_ui_e($t('Nog te valideren','Validation pending','Noch zu validieren')).'</span></div>';
    echo '</section><section class="daily-card daily-half"><h2>'.fv_daily_ui_e($t('Datakwaliteit & vervolgstappen','Data quality & next steps','Datenqualität & nächste Schritte')).'</h2>';
    if(!$data)echo '<p>'.fv_daily_ui_e($t('Nog geen uitgebreide trackingdiagnose beschikbaar in deze ronde.','No detailed tracking diagnosis in this run yet.','Noch keine detaillierte Tracking-Diagnose in diesem Lauf.')).'</p>';
    else{
        echo '<p class="daily-note">'.fv_daily_ui_e($t('Opgehaalde rapporten zijn geen bewijs dat tracking correct werkt. ROAS blijft platformtoeschrijving, geen bewezen extra omzet.','Retrieved reports do not prove correct tracking. ROAS is platform attribution, not proven incremental revenue.','Abgerufene Berichte belegen kein korrektes Tracking. ROAS ist Plattformzuordnung, kein nachgewiesener Mehrumsatz.')).'</p>';
        if(is_array($woo)&&is_numeric($woo['orders']??null)&&is_numeric($purchases)&&($woo['period']??null)===($ga['period']??null)&&($totals['time_zone']??null)===($woo['time_zone']??null)&&($woo['state']??null)==='success'&&($totals['state']??null)==='success'&&!empty($data['woo']['fresh'])&&!empty($data['ga4_detail']['fresh'])){
            echo '<div class="daily-check"><span>'.fv_daily_ui_e($t('Tellingverschil GA4 − Woo','GA4 minus Woo count','Zähldifferenz GA4 minus Woo')).'</span><strong>'.fv_daily_ui_e($n($purchases-$woo['orders'])).'</strong></div>';
        }else echo '<p class="daily-muted">'.fv_daily_ui_e($t('Nog geen voldoende vergelijkbare aankoopreferenties voor een tellingverschil.','No sufficiently comparable purchase references for a count difference yet.','Noch keine ausreichend vergleichbaren Kaufreferenzen für eine Zähldifferenz.')).'</p>';
        if(is_array($ads)&&array_key_exists('category_totals_match',$ads)&&$ads['category_totals_match']===false)echo '<p class="daily-note daily-warn">'.fv_daily_ui_e($t('Ads-categorietotalen sluiten niet aan op het algemene Ads-rapport.','Ads category totals differ from the overall Ads report.','Ads-Kategoriesummen stimmen nicht mit dem Gesamtbericht überein.')).'</p>';
        if($scope==='finalvit')fv_daily_ui_transaction_match($lang,is_array($ga['transaction_match']??null)?$ga['transaction_match']:null);
        $flags=array_keys(array_filter($totals['flags']??[]));if($flags)echo '<p class="daily-muted">'.fv_daily_ui_e($t('GA4-dekkingswaarschuwingen','GA4 coverage warnings','GA4-Abdeckungswarnungen')).': '.fv_daily_ui_e(implode(', ',$flags)).'</p>';
    }
    echo '<ol class="daily-next"><li>'.fv_daily_ui_e($t('Gepubliceerde GTM-configuratie en GA4-events controleren.','Review published GTM configuration and GA4 events.','Veröffentlichte GTM-Konfiguration und GA4-Events prüfen.')).'</li><li>'.fv_daily_ui_e($t('Aankoopwaarden, toestemming en dubbele events end-to-end testen.','Test purchase values, consent and duplicate events end to end.','Kaufwerte, Einwilligung und doppelte Events durchgängig testen.')).'</li><li>'.fv_daily_ui_e($t('Betaalde orders, refunds en conversies reconciliëren.','Reconcile paid orders, refunds and conversions.','Bezahlte Bestellungen, Erstattungen und Conversions abgleichen.')).'</li></ol></section>';
    echo '<section class="daily-card daily-half"><h2>'.fv_daily_ui_e($t('Verkeersherkomst · GA4','Traffic acquisition · GA4','Traffic-Herkunft · GA4')).'</h2><p class="daily-muted">'.fv_daily_ui_e($t('Gemeten purchase-events per sessiekanaal, geen bewezen kanaalbijdrage.','Measured purchase events by session channel, not proven channel contribution.','Gemessene Kaufereignisse je Sitzungskanal, kein nachgewiesener Kanalbeitrag.')).'</p>';
    $table=$ga['tables']['sessions_by_channel']??[];$rows=$table['rows']??[];
    $valid=array_values(array_filter($rows,static fn($r)=>is_array($r)&&is_numeric($r['ecommercePurchases']??null)&&$r['ecommercePurchases']>=0));
    usort($valid,static fn($a,$b)=>$b['ecommercePurchases']<=>$a['ecommercePurchases']);
    $max=$valid?max(array_column($valid,'ecommercePurchases')):0;
    if(!$valid)echo '<p class="daily-muted">'.fv_daily_ui_e($t('Geen kanaalmetingen beschikbaar.','No channel measurements available.','Keine Kanalmessungen verfügbar.')).'</p>';
    else foreach(array_slice($valid,0,8) as $row){
        $value=(float)$row['ecommercePurchases'];$pct=$max>0?min(100,max(0,100*$value/$max)):0;
        echo '<div class="daily-bar-row"><span>'.fv_daily_ui_e((string)($row['sessionDefaultChannelGroup']??'—')).'</span><span class="daily-bar" aria-hidden="true"><i style="width:'.number_format($pct,2,'.','').'%"></i></span><strong>'.fv_daily_ui_e($n($value)).'</strong></div>';
    }
    if(($table['state']??null)==='partial'||!empty($table['labels_reduced']))echo '<p class="daily-muted">'.fv_daily_ui_e($t('Onvolledig of gereduceerde labels; bekijk de brondetails.','Partial or reduced labels; review source details.','Unvollständig oder reduzierte Labels; Quelldetails prüfen.')).'</p>';
    if(count($valid)>8)echo '<p class="daily-muted">'.fv_daily_ui_e($t('Top 8; volledige tabel bij Google Analytics.','Top 8; full table in Google Analytics details.','Top 8; vollständige Tabelle in Google-Analytics-Details.')).'</p>';
    echo '</section><section class="daily-card daily-half"><h2>'.fv_daily_ui_e($t('Gepubliceerde GTM-container','Published GTM container','Veröffentlichter GTM-Container')).'</h2>';
    if(!$gtm)echo '<p class="daily-muted">'.fv_daily_ui_e($t('Nog geen GTM-inventaris beschikbaar.','No GTM inventory yet.','Noch kein GTM-Inventar verfügbar.')).'</p>';
    else{
        echo '<p class="daily-muted">'.fv_tracking_view_value($gtm['public_id']??null).' · '.fv_daily_ui_e($t('Versie','Version','Version')).' '.fv_tracking_view_value($gtm['version']??null).'</p><div class="daily-mini-stats">';
        foreach(['tags'=>'Tags','triggers'=>'Triggers','variables'=>$t('Variabelen','Variables','Variablen')] as $k=>$label)echo '<div><strong>'.fv_tracking_view_value($gtm['counts'][$k]??null).'</strong><small>'.fv_daily_ui_e($label).'</small></div>';
        echo '</div><p class="daily-muted">'.fv_daily_ui_e($t('Statische inventaris, geen bewijs van werkende events.','Static inventory, not proof of working events.','Statisches Inventar, kein Nachweis funktionierender Events.')).'</p>';
        fv_daily_ui_view_item_check($lang,$gtm,is_array($ga)?$ga:[]);
    }
    echo '</section><section class="daily-card daily-wide" id="daily-tracking-details"><h2>'.fv_daily_ui_e($t('Bronnen & details','Sources & details','Quellen & Details')).'</h2><p class="daily-muted">'.fv_daily_ui_e($t('Klap alleen het rapport uit dat je wilt bekijken.','Expand only the report you want to inspect. Detailed reports are currently in Dutch.','Nur den gewünschten Bericht öffnen. Detailberichte sind derzeit auf Niederländisch.')).'</p>';
    if(is_array($ga))fv_daily_ui_event_days($lang,$ga);
    foreach($sources as $key=>$label){
        $entry=$data[$key]??null;$report=$entry['report']??null;
        echo '<details class="daily-report-detail" data-daily-detail="tracking-'.fv_daily_ui_e($key).'"><summary><strong>'.fv_daily_ui_e($label).'</strong>'.fv_daily_ui_status($lang,(string)($entry['outcome']??'missing')).'</summary><div class="daily-detail">';
        if(!is_array($report))echo '<p class="daily-muted">'.fv_daily_ui_e($t('Rapport niet beschikbaar in deze ronde.','Report not available in this run.','Bericht in diesem Lauf nicht verfügbar.')).'</p>';
        elseif($key==='woo')fv_tracking_view_woo($report);
        elseif($key==='ga4_detail')fv_tracking_view_ga4($report);
        elseif($key==='gtm')fv_tracking_view_gtm($report);
        else fv_tracking_view_ads($report);
        echo '</div></details>';
    }
    echo '</section>';
}
function fv_daily_ui_render(string $lang,string $view,string $scope,array $channelNames,array $runs,?array $selected,array $reports,array $groups,mixed $worker,bool $pending,string $csrf,bool $explicitRun=false):void{
    $t=static fn($nl,$en,$de)=>fv_daily_ui_l($lang,$nl,$en,$de);
    $rows=fv_daily_ui_scope($reports,$scope);$counts=fv_daily_ui_counts($rows);
    $id=(int)($selected['id']??0);$state=(string)($selected['state']??'missing');
    $channel=$scope==='all'?$t('Alle verkoopkanalen','All sales channels','Alle Vertriebskanäle'):($channelNames[$scope]??$scope);
    $active=in_array($state,['queued','running'],true);
    $workerTime=is_string($worker)?strtotime($worker.' UTC'):false;
    $workerRecent=$workerTime!==false&&$workerTime>=time()-1800;
    echo '<div class="daily-workspace" data-daily-workspace data-pending="'.($pending?'1':'0').'" data-selected-run="'.$id.'" data-selected-state="'.fv_daily_ui_e($state).'">';
    echo '<div class="daily-toolbar"><div class="daily-toolbar-tabs">';
    foreach(['overview'=>$t('Dagelijkse data','Daily data','Tägliche Daten'),'tracking'=>$t('Tracking & Analytics','Tracking & Analytics','Tracking & Analyse')] as $key=>$label){
        echo '<button type="button" data-daily-view="'.$key.'"'.($view===$key?' aria-pressed="true"':' aria-pressed="false"').'>'.fv_daily_ui_e($label).'</button>';
    }
    echo '</div><div class="daily-toolbar-actions">';
    if($explicitRun)echo '<button type="button" data-daily-latest>'.fv_daily_ui_e($t('Nieuwste ronde','Latest run','Neuester Lauf')).'</button>';
    echo '<button type="button" data-daily-refresh>'.fv_daily_ui_e($t('Vernieuwen','Refresh','Aktualisieren')).'</button>';
    if($id&&$reports)echo '<a class="daily-link-button" href="daily-data.php?run='.$id.'&amp;format=json" download>'.fv_daily_ui_e($t('Analysebestand JSON (alle kanalen)','JSON report (all channels)','JSON-Bericht (alle Kanäle)')).'</a>';
    echo '</div></div><div class="daily-work-grid">';
    echo '<div class="daily-kpis daily-wide">';
    fv_daily_ui_card($t('Geselecteerde ronde','Selected run','Ausgewählter Lauf'),$id?'#'.$id:'—',fv_daily_ui_time($selected['started_at']??$selected['requested_at']??null));
    echo '<article class="daily-kpi"><span class="daily-label">'.fv_daily_ui_e($t('Status ronde','Run status','Laufstatus')).'</span>'.fv_daily_ui_status($lang,$state).'<small>'.fv_daily_ui_e($t('Alle kanalen','All channels','Alle Kanäle')).'</small></article>';
    fv_daily_ui_card($t('Bijgewerkt','Updated','Aktualisiert'),$id&&$rows?(string)$counts['success']:'—',$channel,'good');
    fv_daily_ui_card($t('Gedeeltelijk','Partial','Teilweise'),$id&&$rows?(string)$counts['partial']:'—',$channel,'warn');
    fv_daily_ui_card($t('Fouten','Errors','Fehler'),$id&&$rows?(string)$counts['error']:'—',$channel,'bad');
    fv_daily_ui_card($t('Overgeslagen','Skipped','Übersprungen'),$id&&$rows?(string)$counts['skipped']:'—',$channel);
    echo '</div><section class="daily-card daily-half"><div class="daily-card-head"><h2>'.fv_daily_ui_e($t('Synchronisatie uitvoeren','Run synchronization','Synchronisierung ausführen')).'</h2><span class="daily-chip '.($workerRecent?'daily-good':'daily-neutral').'"><span></span>'.fv_daily_ui_e($workerRecent?$t('Worker recent actief','Worker recently active','Worker kürzlich aktiv'):$t('Worker controleren','Check worker','Worker prüfen')).'</span></div>';
    echo '<p class="daily-muted">'.fv_daily_ui_e($t('Dagelijks vanaf 05:00 Nederlandse tijd. Laatste worker-start:','Daily from 05:00 Netherlands time. Last worker start:','Täglich ab 05:00 niederländischer Zeit. Letzter Worker-Start:')).' '.fv_daily_ui_e(fv_daily_ui_time($worker)).'</p>';
    fv_daily_ui_sync_form($lang,$view,$scope,$csrf,$pending);
    if($pending)echo '<p class="daily-note" role="status">'.fv_daily_ui_e($t('Er staat een ronde in de wachtrij of er wordt een ronde uitgevoerd. Dit scherm ververst automatisch.','A run is queued or running. This view refreshes automatically.','Ein Lauf wartet oder wird ausgeführt. Diese Ansicht aktualisiert sich automatisch.')).'</p>';
    if($active){
        $expected=count($channelNames)*count(FV_DAILY_SOURCES);$done=count($reports);
        if($expected>0){$pct=min(100,max(0,100*$done/$expected));echo '<div class="daily-progress" role="progressbar" aria-valuemin="0" aria-valuemax="'.$expected.'" aria-valuenow="'.min($expected,$done).'" aria-label="'.fv_daily_ui_e($t('Bronresultaten','Source results','Quellergebnisse')).'"><i style="width:'.number_format($pct,2,'.','').'%"></i></div><p class="daily-muted">'.$done.' / '.$expected.' '.fv_daily_ui_e($t('bronresultaten opgeslagen','source results stored','Quellergebnisse gespeichert')).'</p>';}
    }
    echo '</section><section class="daily-card daily-half"><div class="daily-card-head"><h2>'.fv_daily_ui_e($t('Recente rondes','Recent runs','Letzte Läufe')).'</h2><small>'.fv_daily_ui_e($t('Kies een ronde','Select a run','Lauf auswählen')).'</small></div>';
    fv_daily_ui_run_list($lang,$runs,$selected,$view,$scope);
    echo '</section>';
    if($view==='tracking')fv_daily_ui_tracking($lang,$groups,$scope,$channelNames);
    else{
        echo '<section class="daily-card daily-seven"><h2>'.fv_daily_ui_e($t('Bronstatus per kanaal','Source status by channel','Quellenstatus je Kanal')).'</h2><p class="daily-muted">'.fv_daily_ui_e($channel).' · '.fv_daily_ui_e($t('Synchronisatiestatus, geen trackingvalidatie.','Synchronization status, not tracking validation.','Synchronisierungsstatus, keine Tracking-Validierung.')).'</p>';
        if($scope==='all'){
            foreach($channelNames as $key=>$name){
                $channelRows=fv_daily_ui_scope($reports,(string)$key);$c=fv_daily_ui_counts($channelRows);
                echo '<details class="daily-channel-group" data-daily-detail="channel-'.fv_daily_ui_e((string)$key).'"><summary><strong>'.fv_daily_ui_e((string)$name).'</strong><small>'.count($channelRows).' '.fv_daily_ui_e($t('bronresultaten','source results','Quellergebnisse')).' · '.(int)$c['success'].' '.fv_daily_ui_e($t('bijgewerkt','updated','aktualisiert')).'</small></summary>';
                fv_daily_ui_sources($lang,$channelRows);echo '</details>';
            }
        }else fv_daily_ui_sources($lang,$rows);
        echo '</section><div class="daily-stack daily-five"><section class="daily-card"><h2>Tracking &amp; Analytics</h2>';
        $available=$scope==='all'?array_sum(array_map('fv_daily_ui_diagnosis_count',$groups)):fv_daily_ui_diagnosis_count($groups[$scope]??[]);
        echo '<p class="daily-muted">'.fv_daily_ui_e($available>0?$available.' '.$t('uitgebreide diagnoserapporten beschikbaar in deze ronde.','detailed diagnostic reports available in this run.','detaillierte Diagnoseberichte in diesem Lauf verfügbar.'):$t('Nog geen uitgebreide trackingdiagnose in deze ronde. Start een nieuwe actualisatie als deze ronde van vóór de update is.','No detailed tracking diagnosis in this run. Start a refresh if this run predates the update.','Noch keine detaillierte Tracking-Diagnose. Aktualisieren, wenn der Lauf vor dem Update liegt.')).'</p><button type="button" data-daily-view="tracking">'.fv_daily_ui_e($t('Diagnose openen','Open diagnosis','Diagnose öffnen')).' →</button></section><section class="daily-card"><h2>'.fv_daily_ui_e($t('Verkoopkanalen','Sales channels','Vertriebskanäle')).'</h2><div class="daily-channel-list">';
        foreach($channelNames as $key=>$name){
            $rs=fv_daily_ui_scope($reports,(string)$key);$cs=fv_daily_ui_counts($rs);
            echo '<button type="button" class="daily-channel" data-daily-scope="'.fv_daily_ui_e((string)$key).'"'.($scope===$key?' aria-pressed="true"':'').'><strong>'.fv_daily_ui_e((string)$name).'</strong><small>'.fv_daily_ui_e($rs?($cs['success'].' '.$t('bijgewerkt','updated','aktualisiert').' · '.$cs['skipped'].' '.$t('overgeslagen','skipped','übersprungen')):$t('Geen resultaten in deze ronde','No results in this run','Keine Ergebnisse in diesem Lauf')).'</small></button>';
        }
        echo '</div></section></div>';
    }
    echo '</div><p class="daily-muted daily-footnote">'.fv_daily_ui_e($t('Alle cijfers komen uit de geselecteerde ronde. Geen AI-agent actief. Dagelijkse omzetactualisatie in de hoofdrapportages is een afzonderlijk werkpakket.','All figures are from the selected run. No AI agent is active. Daily revenue refresh in main reports is a separate work package.','Alle Zahlen stammen aus dem ausgewählten Lauf. Kein KI-Agent aktiv. Tägliche Umsatzaktualisierung in Hauptberichten ist ein eigenes Arbeitspaket.')).'</p></div>';
}
