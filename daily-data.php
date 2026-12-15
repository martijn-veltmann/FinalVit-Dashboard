<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-view.php';
require_once __DIR__.'/portal-daily-data.php';
require_once __DIR__.'/portal-tracking-view.php';
fv_headers();
if (!fv_https()) {http_response_code(403);exit('HTTPS vereist.');}
$method=$_SERVER['REQUEST_METHOD']??'';
if (!in_array($method,['GET','POST'],true)) {header('Allow: GET, POST');http_response_code(405);exit;}
try {
    $actor=fv_user();
    if (!$actor) fv_redirect('login.php');
    if ((int)$actor['must_change']) fv_redirect('account.php');
    if ($actor['role']!=='admin') {http_response_code(403);exit('Alleen beheerders kunnen dagelijkse dataverzameling beheren.');}
    $db=fv_db();
    fv_daily_schema($db);
} catch (Throwable $e) {http_response_code(503);exit('Dagelijkse dataopslag is tijdelijk niet beschikbaar.');}

$error='';
if ($method==='POST') {
    try {
        fv_form_check();
        if (fv_form_value('action')!=='queue') throw new InvalidArgumentException('Ongeldige actie.');
        fv_daily_queue($db,'manual');
        fv_redirect('daily-data.php?queued=1');
    } catch (Throwable $e) {$error='De aanvraag kon niet worden opgeslagen. Open dit scherm opnieuw en probeer het nog eens.';}
}
$notice=($_GET['queued']??'')==='1'?'Een handmatige actualisatie staat in de wachtrij. De servertaak verwerkt deze zodra die draait.':'';
try {
    $worker=$db->query('SELECT last_tick_at FROM fv_daily_worker WHERE id=1')->fetchColumn();
    $runs=$db->query('SELECT id,kind,local_date,state,requested_at,started_at,finished_at FROM fv_daily_runs ORDER BY id DESC LIMIT 10')->fetchAll();
    $selected=$runs[0]??null;
    if (isset($_GET['run'])) {
        $id=filter_var($_GET['run'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if ($id===false) throw new InvalidArgumentException('Ongeldige run.');
        $q=$db->prepare('SELECT id,kind,local_date,state,requested_at,started_at,finished_at FROM fv_daily_runs WHERE id=?');
        $q->execute([$id]);$selected=$q->fetch();
        if (!$selected) {http_response_code(404);exit('Synchronisatieronde niet gevonden.');}
    }
    $reports=[];
    if ($selected) {
        $q=$db->prepare('SELECT channel_id,source,outcome,observed_at,report_at,fresh,message FROM fv_daily_reports WHERE run_id=? ORDER BY channel_id,source');
        $q->execute([(int)$selected['id']]);$reports=$q->fetchAll();
    }
    if (($_GET['format']??'')==='json'&&$selected) {
        $q=$db->prepare('SELECT channel_id,source,outcome,observed_at,report_at,fresh,message,payload FROM fv_daily_reports WHERE run_id=? ORDER BY channel_id,source');
        $q->execute([(int)$selected['id']]);$rows=[];
        foreach ($q as $r) {
            $r['payload']=json_decode($r['payload'],true,32,JSON_THROW_ON_ERROR);
            $r['fresh']=(bool)$r['fresh'];
            $rows[]=$r;
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="holomed-daily-'.(int)$selected['id'].'.json"');
        echo json_encode(['schema_version'=>1,'run'=>$selected,'timestamp_zone'=>'UTC','sources'=>$rows],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
} catch (InvalidArgumentException $e) {http_response_code(400);exit('Ongeldige selectie.');}
catch (Throwable $e) {http_response_code(503);exit('Synchronisatielogboek tijdelijk niet beschikbaar.');}

$format=static function(mixed $value):string {
    if (!is_string($value)||$value==='') return '—';
    return (new DateTimeImmutable($value,new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(FV_DAILY_ZONE))->format('d-m-Y H:i');
};
$stateNames=['queued'=>'In wachtrij','running'=>'Bezig','complete'=>'Voltooid','partial'=>'Gedeeltelijk voltooid','failed'=>'Mislukt','interrupted'=>'Onderbroken','no_data'=>'Geen bronnen beschikbaar','success'=>'Bijgewerkt','error'=>'Niet bijgewerkt','skipped'=>'Niet ingericht'];
$sourceNames=['woo'=>'WooCommerce klantstatistieken','gsc'=>'Search Console','ga4'=>'Google Analytics','ads'=>'Google Ads','merchant'=>'Merchant Center','meta'=>'Meta Ads','facebook'=>'Facebook Insights','instagram'=>'Instagram Insights','meta_catalog'=>'Meta Catalogus','meta_pixel'=>'Meta Pixel','ga4_detail'=>'Analytics uitgebreide rapporten','gtm'=>'GTM gepubliceerde container','ads_audit'=>'Ads conversiecontrole'];
$channelNames=array_column(fv_channels_load(fv_private_dir()),'name','id');
$pending=(bool)$db->query("SELECT COUNT(*) FROM fv_daily_runs WHERE state IN ('queued','running')")->fetchColumn();
fv_page_start('Dagelijkse data','Instellingen · AI & Automatisering',$error,$notice);
echo '<p class="field-note"><a href="./?settings=connections&amp;scope=finalvit">← Terug naar Koppelingen</a></p>';
echo '<h3>Dagelijkse dataverzameling</h3><p>Vanaf 05:00 uur Nederlandse tijd, één automatische ronde per dag. Handmatige aanvragen worden door dezelfde servertaak verwerkt.</p>';
$last=is_string($worker)?strtotime($worker.' UTC'):false;
if (!$last) echo '<p class="alert" role="status">Servertaak nog niet aangetoond. Activeer de PHP CLI-taak op de hosting.</p>';
elseif ($last<time()-1800) echo '<p class="alert" role="status">Laatste worker-start: '.fv_html($format($worker)).'. Controleer de servertaak als er geen ronde actief is.</p>';
else echo '<p class="alert ok" role="status">Laatste worker-start: '.fv_html($format($worker)).'.</p>';
echo '<form method="post" class="form-grid">'.fv_csrf_input().'<input type="hidden" name="action" value="queue">'
    .'<button class="primary"'.($pending?' disabled':'').'>Alles actualiseren</button></form>';
if ($pending) echo '<p class="field-note">Er staat al een ronde klaar of er wordt een ronde uitgevoerd. Vernieuw deze pagina om de voortgang te zien.</p>';
echo '<h3>Synchronisatielogboek</h3>';
if (!$runs) echo '<p class="field-note">Nog geen synchronisatierondes uitgevoerd.</p>';
foreach ($runs as $run) {
    $id=(int)$run['id'];
    echo '<p><a href="daily-data.php?run='.$id.'">#'.$id.' · '.fv_html($run['local_date']).' · '.fv_html($run['kind']==='daily'?'Automatisch':'Handmatig').'</a><br>'
        .fv_html($stateNames[$run['state']]??$run['state']).' · '.fv_html($format($run['requested_at'])).'</p>';
}
if ($selected) {
    $id=(int)$selected['id'];
    echo '<hr><h3>Ronde #'.$id.' · '.fv_html($stateNames[$selected['state']]??$selected['state']).'</h3>';
    echo '<p class="field-note">Start: '.fv_html($format($selected['started_at'])).' · Einde: '.fv_html($format($selected['finished_at'])).'</p>';
    $counts=array_count_values(array_column($reports,'outcome'));
    echo '<p>'.(int)($counts['success']??0).' bijgewerkt · '.(int)($counts['partial']??0).' gedeeltelijk · '.(int)($counts['error']??0).' fouten · '.(int)($counts['skipped']??0).' overgeslagen</p>';
    if ($reports) echo '<p><a href="daily-data.php?run='.$id.'&amp;format=json">Analysebestand van deze ronde (JSON)</a> · <a href="#tracking">Tracking &amp; Analytics</a></p>';
    $current='';
    foreach ($reports as $r) {
        if ($r['channel_id']!==$current) {
            $current=$r['channel_id'];echo '<hr><h4>'.fv_html($channelNames[$current]??$current).'</h4>';
        }
        $status=$stateNames[$r['outcome']]??$r['outcome'];
        echo '<details'.($r['outcome']==='error'||$r['outcome']==='partial'?' open':'').'><summary>'.fv_html($sourceNames[$r['source']]??$r['source']).' · '.fv_html($status).'</summary>'
            .'<p class="field-note">'.fv_html($r['message']).'<br>Rapporttijd: '.fv_html($format($r['report_at']))
            .' · '.((int)$r['fresh']===1?'Nieuwe momentopname bevestigd':'Geen nieuwe volledige momentopname bevestigd').'</p></details>';
    }
    try{fv_tracking_view($db,$id,$channelNames);}catch(Throwable $e){echo '<p class="alert">Trackingdiagnose tijdelijk niet beschikbaar.</p>';}
}
echo '<p class="field-note">De rapporten verzamelen gegevens en configuratie-informatie, maar valideren niet automatisch de live tracking. Er is nog geen AI-agent actief. Semrush en prijsmonitoring volgen afzonderlijk.</p>';
fv_page_end();
