<?php
declare(strict_types=1);
// Server-side read-only synchronization. No AI calls or external writes.
require_once __DIR__.'/portal-connections.php';
require_once __DIR__.'/portal-order-insights.php';
require_once __DIR__.'/portal-tracking-audit.php';

const FV_DAILY_MARKETING = ['ads','merchant','meta','facebook','instagram','meta_catalog','meta_pixel'];
const FV_DAILY_SOURCES = ['woo','gsc','ga4',...FV_DAILY_MARKETING,'ga4_detail','gtm','ads_audit'];
const FV_DAILY_ZONE = 'Europe/Amsterdam';
const FV_DAILY_HOUR = 5;

function fv_daily_schema(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS fv_daily_runs (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        run_key VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
        pending_key VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
        kind VARCHAR(12) NOT NULL, local_date DATE NOT NULL,
        state VARCHAR(16) NOT NULL DEFAULT 'queued',
        requested_at DATETIME NOT NULL, started_at DATETIME NULL, finished_at DATETIME NULL,
        INDEX (state,id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS fv_daily_reports (
        run_id BIGINT UNSIGNED NOT NULL,
        channel_id VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        source VARCHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        outcome VARCHAR(16) NOT NULL, observed_at DATETIME NOT NULL,
        report_at DATETIME NULL, fresh TINYINT(1) NOT NULL DEFAULT 0,
        message VARCHAR(250) NOT NULL DEFAULT '', payload LONGTEXT NOT NULL,
        PRIMARY KEY (run_id,channel_id,source),
        INDEX (channel_id,source,observed_at),
        FOREIGN KEY (run_id) REFERENCES fv_daily_runs(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS fv_daily_worker (
        id TINYINT UNSIGNED PRIMARY KEY, last_tick_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function fv_daily_local(?DateTimeImmutable $now=null): DateTimeImmutable
{
    return ($now??new DateTimeImmutable('now'))->setTimezone(new DateTimeZone(FV_DAILY_ZONE));
}

function fv_daily_due(?DateTimeImmutable $now=null): ?string
{
    $local=fv_daily_local($now);
    return (int)$local->format('G')>=FV_DAILY_HOUR?$local->format('Y-m-d'):null;
}

function fv_daily_queue(PDO $db,string $kind,?DateTimeImmutable $now=null): void
{
    $local=fv_daily_local($now);
    if (!in_array($kind,['daily','manual'],true)) throw new InvalidArgumentException('Ongeldige synchronisatie.');
    $date=$local->format('Y-m-d');
    if ($kind==='daily' && fv_daily_due($local)===null) return;
    $key=$kind==='daily'?'daily:'.$date:'manual:'.bin2hex(random_bytes(12));
    // Only one pending/running manual request, and only one automatic request per local day.
    $q=$db->prepare("INSERT INTO fv_daily_runs (run_key,pending_key,kind,local_date,requested_at)
        VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id");
    $q->execute([$key,$kind==='manual'?'manual':null,$kind,$date,$local->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s')]);
}

function fv_daily_run_state(array $outcomes): string
{
    $good=count(array_filter($outcomes,static fn($s)=>$s==='success'));
    $bad=count(array_filter($outcomes,static fn($s)=>in_array($s,['error','partial'],true)));
    if ($bad) return $good||in_array('partial',$outcomes,true)?'partial':'failed';
    return $good?'complete':'no_data';
}

function fv_daily_report_at(?array $report): ?string
{
    if (!$report) return null;
    $raw=$report['synced_at']??$report['fetched_at']??$report['checked_at']??null;
    if (!is_string($raw)||$raw==='') return null;
    $ts=strtotime($raw);
    return $ts===false?null:gmdate('c',$ts);
}

// Only the already-normalized connector reports; never private credential files.
function fv_daily_public_report(array $entry): array
{
    $payload=['state'=>$entry['state']??'error','property'=>$entry['property']??'',
        'last_success_at'=>$entry['last_success_at']??null,'report'=>is_array($entry['report']??null)?$entry['report']:null];
    if (!empty($entry['central'])) {
        $payload['accounts']=[];
        foreach ($entry['accounts']??[] as $account) {
            $payload['accounts'][]=array_intersect_key($account,array_flip(['id','name','language','state','checked_at','last_success_at','report']));
        }
    }
    return $payload;
}

function fv_daily_payload_at(array $payload): ?string
{
    if (isset($payload['accounts']) && $payload['accounts']) {
        $times=[];
        foreach ($payload['accounts'] as $account) {
            $time=fv_daily_report_at($account['report']??null);
            if ($time===null) return null;
            $times[]=$time;
        }
        // The group is only as current as its oldest individual report.
        return min($times);
    }
    return fv_daily_report_at($payload['report']??null);
}

function fv_daily_result(string $outcome,string $message,array $payload,int $started): array
{
    $at=fv_daily_payload_at($payload);
    $fresh=$outcome==='success'&&$at!==null&&strtotime($at)>=$started;
    if ($outcome==='success'&&!$fresh) {
        $outcome='partial';
        $message='Geen nieuwe momentopname bevestigd; eerder opgeslagen gegevens blijven herkenbaar.';
    }
    return ['outcome'=>$outcome,'message'=>$message,'payload'=>$payload,'report_at'=>$at,'fresh'=>$fresh];
}

function fv_daily_marketing(string $dir,array $actor,string $channel,string $source,int $started): array
{
    $before=fv_connections_read($dir,$channel)[$source]??[];
    if (empty($before['can_sync'])) {
        $outcome=($before['state']??'')==='error'?'error':(!empty($before['property'])?'error':'skipped');
        return fv_daily_result($outcome,$outcome==='error'?'Bron niet beschikbaar of autorisatie vereist.':'Nog geen synchroniseerbare koppeling.',fv_daily_public_report($before),$started);
    }
    $failed=[];
    try {
        $centralTypes=['meta'=>'ads','facebook'=>'facebook','instagram'=>'instagram','meta_catalog'=>'catalog','meta_pixel'=>'pixel'];
        if (!empty($before['central'])&&isset($centralTypes[$source])) {
            foreach ($before['accounts']??[] as $account) {
                try {
                    if (!fv_central_check($dir,$actor,$channel,$centralTypes[$source],$account['id'],true)) $failed[]=$account['id'];
                } catch (Throwable $e) {$failed[]=$account['id'];}
            }
        } else {
            $ok=match($source) {
                'ads'=>fv_ads_check($dir,$actor,$channel,true),
                'merchant'=>fv_merchant_check($dir,$actor,$channel,true),
                'meta'=>fv_meta_check($dir,$actor,$channel,true),
                'facebook','instagram'=>fv_social_check($dir,$actor,$channel,$source,true),
                default=>false,
            };
            if (!$ok) $failed[]=$source;
        }
    } catch (Throwable $e) {$failed[]=$source;}
    $after=fv_connections_read($dir,$channel)[$source]??$before;
    $payload=fv_daily_public_report($after);
    if ($failed) $payload['failed_accounts']=$failed;
    if (!$failed && ($after['state']??null)==='success') {
        return fv_daily_result('success','Rapport bijgewerkt.',$payload,$started);
    }
    $partial=!empty($before['central'])&&count($failed)<count($before['accounts']??[]);
    return fv_daily_result($partial?'partial':'error','Synchronisatie niet volledig geslaagd; controleer de verbinding.',$payload,$started);
}

function fv_daily_gsc_summary(array $report): array
{
    $clicks=0;$impressions=0;$weighted=0.0;$positions=0;$rows=[];
    foreach ($report['rows']??[] as $row) {
        $c=(int)($row['clicks']??0);$i=(int)($row['impressions']??0);
        $clicks+=$c;$impressions+=$i;
        if ($i>0&&is_numeric($row['position']??null)) {$weighted+=$i*(float)$row['position'];$positions+=$i;}
        // No query terms or complete URLs with query strings are archived here.
        $path=parse_url((string)($row['page']??''),PHP_URL_PATH);
        if (is_string($path)&&$path!=='') $rows[]=['page_path'=>substr($path,0,350),'country'=>$row['country']??'',
            'clicks'=>$c,'impressions'=>$i,'position'=>$row['position']??null];
    }
    usort($rows,static fn($a,$b)=>$b['clicks']<=>$a['clicks']?:$b['impressions']<=>$a['impressions']);
    return ['property'=>$report['property']??null,'period'=>$report['period']??null,'fetched_at'=>$report['fetched_at']??null,
        'clicks_in_returned_rows'=>$clicks,'impressions_in_returned_rows'=>$impressions,
        'ctr_in_returned_rows'=>$impressions>0?$clicks/$impressions:null,
        'weighted_position_in_returned_rows'=>$positions>0?$weighted/$positions:null,
        'top_page_country_rows'=>array_slice($rows,0,30),'raw_count'=>$report['raw_count']??null,
        'limit_reached'=>(bool)($report['limit_reached']??false),
        'coverage_note'=>'Alleen teruggegeven pagina-landrijen; geen gegarandeerd volledig sitetotaal.'];
}

function fv_daily_gsc(string $dir,string $channel,int $started): array
{
    if ($channel!=='finalvit') return fv_daily_result('skipped','Search Console-rapportage is momenteel alleen voor FinalVit ingericht.',[],$started);
    if (!fv_google_gsc_property($dir)&&!fv_gsc_config($dir)) return fv_daily_result('skipped','Nog niet gekoppeld.',[],$started);
    $path=$dir.'/gsc-refresh.lock';
    $lock=null;
    try {
        if (is_link($path)) throw new RuntimeException('Invalid lock');
        $lock=@fopen($path,'c+');
        if (!$lock||!flock($lock,LOCK_EX|LOCK_NB)) throw new RuntimeException('Busy');
        @chmod($path,0600);
        $last=(int)trim((string)stream_get_contents($lock));
        if (time()-$last<5) throw new RuntimeException('Busy');
        ftruncate($lock,0);rewind($lock);fwrite($lock,(string)time());fflush($lock);
        $report=fv_gsc_fetch($dir,28);
        fv_gsc_save($dir,28,$report);
        return fv_daily_result('success','Rapport bijgewerkt.',['report'=>fv_daily_gsc_summary($report)],$started);
    } catch (Throwable $e) {
        $cached=fv_gsc_cache($dir,28);
        return fv_daily_result('error','Search Console-rapport niet vernieuwd.',['report'=>$cached?fv_daily_gsc_summary($cached):null],$started);
    } finally {if (is_resource($lock)) fclose($lock);}
}

function fv_daily_ga4(string $dir,array $actor,string $channel,int $started): array
{
    $before=fv_connections_read($dir,$channel)['ga4']??[];
    if (empty($before['can_test'])) {
        return fv_daily_result(!empty($before['property'])?'error':'skipped','Geen beschikbare Analytics-property.',['report'=>null],$started);
    }
    try {
        fv_google_ga4_test($dir,$actor,$channel);
        $data=fv_google_read($dir);
        $report=$data['tests'][$channel]['ga4']??null;
        $check=$data['channel_checks'][$channel]['ga4']['state']??'error';
        if (!is_array($report)||$check!=='success') throw new RuntimeException('No report');
        $values=$report['metrics']??[];
        $partial=!$values||in_array(null,$values,true);
        return fv_daily_result($partial?'partial':'success',$partial?'Analytics leverde niet alle meetwaarden.':'Rapport bijgewerkt.',['report'=>$report],$started);
    } catch (Throwable $e) {
        $data=fv_google_read($dir);
        return fv_daily_result('error','Analytics-rapport niet vernieuwd.',['report'=>$data['tests'][$channel]['ga4']??null],$started);
    }
}

function fv_daily_woo_summary(array $history): array
{
    // Only aggregate counts and period totals, never order IDs or per-customer rows.
    return ['fetched_at'=>$history['fetched_at']??null,'complete'=>(bool)($history['complete']??false),
        'building'=>(bool)($history['building']??false),'processed'=>$history['processed']??null,
        'lifetime'=>$history['lifetime']??null,'growth'=>$history['growth']??null,
        'cached_records'=>$history['cached_records']??null,'last_changes'=>$history['last_changes']??null];
}

// Retry one failed read step per run, after its private lock has been released.
function fv_daily_woo_step(callable $read,int $started,bool &$retried):array
{
    try {return $read();}
    catch(FVOrderException $e){
        if($retried || time()-$started>=130 ||
            !in_array($e->getCode(),[-6,-7,-28,-52,-55,-56,408,502,503,504],true)) throw $e;
        $retried=true;
        sleep(2);
        return $read();
    }
}

function fv_daily_woo_reason(Throwable $e):string
{
    if(!$e instanceof FVOrderException)return 'internal';
    return match($e->getCode()){
        -28=>'timeout', -6=>'dns', -7,-52,-55,-56=>'connection',
        401,403=>'access',429=>'rate_limit',408,502,503,504=>'http_'.$e->getCode(),
        default=>$e->getCode()<0?'transport':($e->getCode()>=400?'http':'order_or_storage')
    };
}

function fv_daily_woo(string $dir,string $channel,int $started): array
{
    if ($channel!=='finalvit') return fv_daily_result('skipped','WooCommerce is momenteel alleen voor FinalVit ingericht.',[],$started);
    $c=fv_woo_read($dir);
    if (!$c) return fv_daily_result('skipped','Nog niet gekoppeld.',[],$started);
    $history=[];$retried=false;
    try {
        // Reuse incremental history and resume a larger rebuild on the next run.
        for ($i=0;$i<30;$i++) {
            $history=fv_daily_woo_step(static fn()=>fv_order_history_step($dir,$c,$i===0,null,['period'=>'28']),$started,$retried);
            if (empty($history['building'])||time()-$started>150) break;
        }
        $good=!empty($history['complete'])&&!empty($history['fresh'])&&empty($history['building']);
        $summary=fv_daily_woo_summary($history);
        $summary['retried']=$retried;
        $summary['sales']=fv_sales_cached($dir,$c);
        if($good){
            try{
                $active=fv_order_private_read($dir,'history',$c)['active']??[];
                if(($active['fetched_at']??null)!==($history['fetched_at']??null))throw new RuntimeException('Cache changed');
                $summary['purchase_reference']=fv_tracking_woo_reference($active,fv_tracking_period());
            }catch(Throwable $e){$summary['purchase_reference']=['state'=>'error','reason'=>'reference_not_available'];}
        }
        return fv_daily_result($good?'success':'partial',$good?'Klantstatistieken bijgewerkt.':'Historie nog in opbouw; vorige complete gegevens behouden.',['report'=>$summary],$started);
    } catch (Throwable $e) {
        $history=fv_order_history_status(fv_order_private_read($dir,'history',$c),['period'=>'28']);
        return fv_daily_result('error','Klantstatistieken niet vernieuwd. ['.fv_daily_woo_reason($e).']',['report'=>fv_daily_woo_summary($history)+['reason'=>fv_daily_woo_reason($e),'retried'=>$retried,'sales'=>fv_sales_cached($dir,$c)]],$started);
    }
}

function fv_daily_tracking(string $dir,array $actor,string $channel,string $source,int $started,?array $adsBase=null,?array $wooBase=null):array
{
    $service=match($source){'ga4_detail'=>'ga4','gtm'=>'gtm','ads_audit'=>'ads'};
    $before=fv_connections_read($dir,$channel)[$service]??[];
    if(empty($before['can_test'])){
        $error=($before['state']??'')==='error'||!empty($before['property']);
        return fv_daily_result($error?'error':'skipped',$error?'Controleer de bestaande koppeling en leesrechten.':'Nog geen gekoppelde bron.',['report'=>null],$started);
    }
    try{
        if($source==='ads_audit'){
            $credentials=fv_tracking_ads_assignment($dir,$actor,$channel);
            if(!$credentials)throw new RuntimeException('No Ads assignment');
            $record=$credentials['record'];
            // Only reuse spend captured by the same channel and same synchronization run.
            $base=$adsBase['payload']??[];
            if(($adsBase['outcome']??null)!=='success'||empty($adsBase['fresh'])||($base['property']??null)!==$record['customer']||!is_array($base['report']??null)||($record['report']['synced_at']??null)!==($base['report']['synced_at']??null)){
                unset($record['report']);
            }else{$record['report']=$base['report'];}
            $report=fv_tracking_ads_report($record,$credentials['token'],'fv_google_http',strtotime((string)($base['report']['synced_at']??''))?:$started);
        }else{
            $credentials=fv_tracking_google_assignment($dir,$actor,$channel,$service);
            if(!$credentials)throw new RuntimeException('No assignment');
            $report=$source==='gtm'
                ?fv_tracking_gtm_report($credentials['token'],$credentials['property'],'fv_google_http')
                :fv_tracking_ga4_report($credentials['token'],$credentials['property'],'fv_google_http');
            if($source==='ga4_detail'&&$channel==='finalvit'){
                $report['transaction_match']=['state'=>'error','reason'=>'reference_not_available','checked_at'=>gmdate('c')];
                // Match only the Woo cache that was refreshed by this same run.
                try{
                    $reference=$wooBase['payload']['report']['purchase_reference']??null;
                    $woo=fv_woo_read($dir);
                    if(($wooBase['outcome']??null)==='success'&&!empty($wooBase['fresh'])&&is_array($reference)&&$woo){
                        $active=fv_order_private_read($dir,'history',$woo)['active']??[];
                        $report['transaction_match']=fv_tracking_transaction_match($active,$reference,$report,$credentials['token'],$credentials['property'],'fv_google_http');
                    }
                }catch(Throwable $e){/* An unavailable match never discards the GA4 reports. */}
            }
        }
        $state=$report['state']??'error';
        return fv_daily_result($state,$state==='success'?'Diagnoserapport bijgewerkt; tracking nog niet end-to-end gevalideerd.':($state==='partial'?'Diagnose gedeeltelijk beschikbaar; controleer rapportdekking.':'Diagnoserapport niet beschikbaar.'),['report'=>$report],$started);
    }catch(Throwable $e){
        return fv_daily_result('error','Diagnose mislukt; controleer bestaande koppeling en leesrechten.',['report'=>null],$started);
    }
}

function fv_daily_collect(string $dir,array $actor,string $channel,string $source,?array $adsBase=null,?array $wooBase=null): array
{
    $started=time();
    try {
        return match($source) {
            'woo'=>fv_daily_woo($dir,$channel,$started),
            'gsc'=>fv_daily_gsc($dir,$channel,$started),
            'ga4'=>fv_daily_ga4($dir,$actor,$channel,$started),
            'ga4_detail','gtm','ads_audit'=>fv_daily_tracking($dir,$actor,$channel,$source,$started,$adsBase,$wooBase),
            default=>in_array($source,FV_DAILY_MARKETING,true)?fv_daily_marketing($dir,$actor,$channel,$source,$started):throw new InvalidArgumentException('Unknown source'),
        };
    } catch (Throwable $e) {
        // Generic error: never include upstream responses, credentials or request bodies.
        return fv_daily_result('error','Bron kon niet worden verwerkt. Controleer de koppeling.',[],$started);
    }
}

function fv_daily_store(PDO $db,int $run,string $channel,string $source,array $result): void
{
    $json=json_encode($result['payload'],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
    if (strlen($json)>2000000) throw new RuntimeException('Rapport te groot.');
    $at=$result['report_at'];
    $q=$db->prepare('INSERT INTO fv_daily_reports (run_id,channel_id,source,outcome,observed_at,report_at,fresh,message,payload) VALUES (?,?,?,?,?,?,?,?,?)');
    $q->execute([$run,$channel,$source,$result['outcome'],gmdate('Y-m-d H:i:s'),
        $at===null?null:gmdate('Y-m-d H:i:s',strtotime($at)),(int)$result['fresh'],$result['message'],$json]);
}

function fv_daily_process(PDO $db,string $dir,array $actor,int $run,?callable $collect=null): string
{
    $custom=$collect;
    $outcomes=[];
    foreach (fv_channels_load($dir) as $channel) {
        $adsBase=null;$wooBase=null;
        foreach (FV_DAILY_SOURCES as $source) {
            $result=$custom?$custom($dir,$actor,$channel['id'],$source):fv_daily_collect($dir,$actor,$channel['id'],$source,$adsBase,$wooBase);
            if($source==='ads')$adsBase=$result;
            if($source==='woo')$wooBase=$result;
            fv_daily_store($db,$run,$channel['id'],$source,$result);
            $outcomes[]=$result['outcome'];
        }
    }
    return fv_daily_run_state($outcomes);
}
