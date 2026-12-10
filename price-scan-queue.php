<?php
declare(strict_types=1);
// Authenticated local queue. A scan step reads one bounded public product source.
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow, noarchive');
function respond(int $code, array $data): never {
    unset($data['exa_check']);
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function save_scan_queue(string $dir, string $file, array $state): void {
$tmp = tempnam($dir, '.price-scan-');
if ($tmp === false || dirname($tmp) !== $dir) respond(503, ['error'=>'Privéopslag niet beschikbaar']);
@chmod($tmp, 0600);
$encoded = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
if ($encoded === false || file_put_contents($tmp, $encoded . "\n") === false || !rename($tmp, $file)) {
    @unlink($tmp);
    respond(503, ['error'=>'Scanverzoek kon niet worden opgeslagen']);
}
}
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method, ['GET','POST'], true)) {
    header('Allow: GET, POST');
    respond(405, ['error'=>'Methode niet toegestaan']);
}
require_once __DIR__.'/portal-auth.php';
fv_auth_require();
if (strtolower((string)($_SERVER['HTTPS'] ?? '')) !== 'on' && (string)($_SERVER['SERVER_PORT'] ?? '') !== '443') {
    respond(403, ['error'=>'HTTPS vereist']);
}
if ($method === 'POST') {
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $origin = strtolower((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
    if (!preg_match('/^[a-z0-9.-]+(?::443)?$/D', $host) ||
        $origin !== 'https://' . $host ||
        ($_SERVER['HTTP_X_FINALVIT_REQUEST'] ?? '') !== 'scan-queue-v1' ||
        !preg_match('/^application\/json(?:\s*;|$)/i', (string)($_SERVER['CONTENT_TYPE'] ?? ''))) {
        respond(403, ['error'=>'Alleen een verzoek vanaf het eigen portaal is toegestaan']);
    }
}
$dir = realpath(dirname(__DIR__) . '/private-finalvit-dashboard');
$docroot = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? __DIR__));
if ($dir === false || $docroot === false || $dir === $docroot ||
    str_starts_with($dir, $docroot . DIRECTORY_SEPARATOR) || !is_writable($dir)) {
    respond(503, ['error'=>'Centrale scanwachtrij niet geconfigureerd: privémap moet schrijfbaar zijn']);
}
$file = $dir . '/price-scan-requests.json';
$lockFile = $dir . '/price-scan-requests.lock';
if (is_link($file) || is_link($lockFile)) respond(503, ['error'=>'Ongeldige wachtrijopslag']);
$lock = @fopen($lockFile, 'c+');
if ($lock === false || !flock($lock, $method === 'POST' ? LOCK_EX : LOCK_SH)) {
    respond(503, ['error'=>'Scanwachtrij tijdelijk niet beschikbaar']);
}
@chmod($lockFile, 0600);
$state = ['schema_version'=>1, 'requests'=>[]];
if (is_file($file)) {
    if (filesize($file) > 4000000) respond(503, ['error'=>'Scanwachtrij te groot']);
    try {
        $state = json_decode((string)file_get_contents($file), true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($state) || ($state['schema_version'] ?? null) !== 1 || !is_array($state['requests'] ?? null)) {
            throw new RuntimeException('Invalid queue');
        }
    } catch (Throwable $e) { respond(503, ['error'=>'Scanwachtrij vereist herstel']); }
}
require_once __DIR__.'/price-scanner.php';
require_once __DIR__.'/price-discovery.php';
if ($method === 'GET' && ($_GET['view']??'')==='connection') {
    $key=fv_discovery_key($dir);
    respond(200,['connection'=>fv_discovery_connection($state,$key)+['can_test'=>$key!=='']]);
}
if ($method === 'GET') { $state['search_configured']=fv_discovery_key($dir)!==''; $state['search_usage']=fv_discovery_usage($state); if(($state['discovery']['status']??'')==='running'&&($state['discovery']['provider']??'')!=='exa'){$state['discovery']['status']='paused';$state['discovery']['error']='Oude zoekronde gepauzeerd; start opnieuw met Exa.';} respond(200, $state); }
try {
    $input = json_decode((string)file_get_contents('php://input', false, null, 0, 131073), true, 8, JSON_THROW_ON_ERROR);
    if (!is_array($input)) throw new RuntimeException('Invalid request');
} catch (Throwable $e) { respond(400, ['error'=>'Ongeldig scanverzoek']); }
require_once __DIR__.'/price-data.php';
require_once __DIR__.'/price-scanner.php';
require_once __DIR__.'/price-scan-data.php';
$state['search_configured']=fv_discovery_key($dir)!=='';
if (($input['action'] ?? '') === 'configure_search') {
    if(fv_installed()&&(fv_user()['role']??'')!=='admin')respond(403,['error'=>'Alleen de beheerder kan API-sleutels instellen']);
    $key=$input['key']??'';
    if(!is_string($key)||!preg_match('/^[A-Za-z0-9_-]{16,200}$/D',$key))respond(400,['error'=>'Ongeldige API-sleutel']);
    if(($state['discovery']['status']??'')==='running'&&($state['discovery']['provider']??'')==='exa')respond(409,['error'=>'Stop eerst de actieve zoekronde']);
    $dest=$dir.'/exa-search-key.txt';
    if(is_link($dest))respond(503,['error'=>'Ongeldige privéopslag']);
    $tmp=tempnam($dir,'.search-key-');
    if($tmp===false||dirname($tmp)!==$dir)respond(503,['error'=>'Privéopslag niet beschikbaar']);
    @chmod($tmp,0600);
    if(file_put_contents($tmp,$key."\n")===false||!rename($tmp,$dest)){@unlink($tmp);respond(503,['error'=>'Sleutel opslaan mislukt']);}
    unset($key,$input['key']);
    $state['search_configured']=true;
    respond(200,['requests'=>$state['requests'],'search_configured'=>true,'search_usage'=>fv_discovery_usage($state),'discovery'=>$state['discovery']??null,'message'=>'Exa-sleutel opgeslagen. De verbinding wordt bij de eerste zoekopdracht getest.']);
}
if (($input['action'] ?? '') === 'test_search') {
    if((fv_user()['role']??'')!=='admin')respond(403,['error'=>'Alleen beheerders kunnen Exa testen.']);
    $key=fv_discovery_key($dir);
    if($key==='')respond(409,['error'=>'Configureer eerst de Exa API-sleutel.']);
    $usage=fv_discovery_usage($state);
    if(!$usage['remaining'])respond(429,['error'=>'Maandlimiet van 2.000 Exa-zoekopdrachten bereikt.']);
    $state['exa_usage']=['month'=>$usage['month'],'attempted'=>$usage['attempted']+1];
    save_scan_queue($dir,$file,$state);
    try{fv_discovery_checked_search($state,['query'=>'product catalog','country'=>'ALL'],$key);}catch(RuntimeException $e){}
    save_scan_queue($dir,$file,$state);
    respond(200,['connection'=>fv_discovery_connection($state,$key)+['can_test'=>true]]);
}
if (($input['action'] ?? '') === 'discovery_start') {
    if(!$state['search_configured'])respond(409,['error'=>'Configureer eerst de Exa API-sleutel']);
    if(($state['discovery']['status']??'')==='running'&&($state['discovery']['provider']??'')==='exa')respond(200,['requests'=>$state['requests'],'search_configured'=>true,'search_usage'=>fv_discovery_usage($state),'discovery'=>$state['discovery'],'message'=>'Zoekronde is al actief.']);
    $usage=fv_discovery_usage($state);if(!$usage['remaining'])respond(409,['error'=>'Maandlimiet van 2.000 Exa-zoekopdrachten bereikt']);
    $limit=$input['limit']??20;if(!is_int($limit)||!in_array($limit,[20,50,100],true))respond(400,['error'=>'Kies 20, 50 of 100 zoekopdrachten']);
    try{
        $data=fv_read_base_snapshot();$pm=$data['competitors']['price_monitor']??[];$plan=fv_discovery_plan($pm);
        if(!$plan)respond(409,['error'=>'Geen producten of merken in de catalogus']);
        $hash=hash('sha256',json_encode($plan,JSON_THROW_ON_ERROR));$prev=$state['discovery']??[];
        $cursor=($prev['plan_hash']??'')===$hash?(int)($prev['cursor']??0):0;
        if($cursor>=count($plan))$cursor=0;
        $state['discovery']=['status'=>'running','provider'=>'exa','cursor'=>$cursor,'plan_hash'=>$hash,'total_plan'=>count($plan),'checked'=>0,'found'=>0,'limit'=>min($limit,$usage['remaining'],count($plan)-$cursor),'started_at'=>gmdate('c')];
        save_scan_queue($dir,$file,$state);respond(200,['requests'=>$state['requests'],'search_configured'=>true,'search_usage'=>fv_discovery_usage($state),'discovery'=>$state['discovery'],'message'=>'Europese zoekronde gestart (maximaal '.$state['discovery']['limit'].' zoekopdrachten).']);
    }catch(Throwable $e){respond(503,['error'=>'Zoekronde: '.substr($e->getMessage(),0,200)]);}
}
if (($input['action'] ?? '') === 'discovery_stop') {
    if(($state['discovery']['status']??'')==='running'){$state['discovery']['status']='paused';save_scan_queue($dir,$file,$state);}
    respond(200,['requests'=>$state['requests'],'search_configured'=>$state['search_configured'],'discovery'=>$state['discovery']??null,'message'=>'Zoekronde gestopt. Gevonden bronnen blijven behouden.']);
}
if (($input['action'] ?? '') === 'scanner_test') {
    // Diagnostic uses fixed previously registered public sources, never an arbitrary test target.
    @set_time_limit(55);
    $tests=[];try{$data=fv_read_base_snapshot();$pm=$data['competitors']['price_monitor']??[];}catch(Throwable $e){respond(503,['error'=>'Brongegevens: '.substr($e->getMessage(),0,200)]);}
    $url='https://nl.medpak.shop/products/green-pasture-gefermenteerde-kabeljauwleverolie-176-ml';
    try{
        $x=fv_scan_extract($url,$pm,'NL');
        $rows=array_values(array_filter($x['results'],static fn($v)=>($v['market']??'')==='NL'&&($v['currency']??'')==='EUR'&&($v['status']??'')==='exact'));
        $tests[]=['name'=>'Medpak NL productprijs','ok'=>count($rows)>0,'results'=>$rows,'message'=>count($rows)?'Product, barcode en prijs uitgelezen.':'Geen bevestigde Nederlandse variantprijs gevonden.'];
    }catch(Throwable $e){$tests[]=['name'=>'Medpak NL productprijs','ok'=>false,'message'=>substr($e->getMessage(),0,300)];}
    respond(200,['requests'=>$state['requests'],'tests'=>$tests]);
}
if (($input['action'] ?? '') === 'run_step') {
    // POST is already authenticated and origin-checked. Serialize steps with the queue lock.
    if(($state['discovery']['status']??'')==='running'&&($state['discovery']['provider']??'')!=='exa'){
        $state['discovery']['status']='paused';$state['discovery']['error']='Oude zoekronde gepauzeerd; start opnieuw met Exa.';
        save_scan_queue($dir,$file,$state);
    }
    if(($state['discovery']['status']??'')==='running'){
        try{
            @set_time_limit(55);
            $data=fv_read_base_snapshot();$pm=$data['competitors']['price_monitor']??[];
            $hash=hash('sha256',json_encode(fv_discovery_plan($pm),JSON_THROW_ON_ERROR));
            if($hash!==($state['discovery']['plan_hash']??''))throw new RuntimeException('Catalogus gewijzigd; start een nieuwe zoekronde');
            if(!$state['search_configured'])throw new RuntimeException('Exa-sleutel ontbreekt');
            $usage=fv_discovery_usage($state);
            if(!$usage['remaining'])throw new RuntimeException('Maandlimiet van 2.000 Exa-zoekopdrachten bereikt');
            // Persist reservation before the external call; errors/timeouts still count.
            $state['exa_usage']=['month'=>$usage['month'],'attempted'=>$usage['attempted']+1];
            save_scan_queue($dir,$file,$state);
            fv_discovery_step($state,$pm,$dir);
        }catch(Throwable $e){$state['discovery']['status']='failed';$state['discovery']['error']=substr($e->getMessage(),0,250);}
        save_scan_queue($dir,$file,$state);
        respond(200,['requests'=>$state['requests'],'search_configured'=>$state['search_configured'],'search_usage'=>fv_discovery_usage($state),'discovery'=>$state['discovery'],'worked'=>true,'finished'=>false]);
    }
    $idx=null;
    foreach($state['requests'] as $i=>$job)if(($job['status']??'')==='running'){$idx=$i;break;}
    if($idx===null)foreach($state['requests'] as $i=>$job)if(($job['status']??'')==='awaiting_worker'){$idx=$i;break;}
    if($idx===null)respond(200,['requests'=>$state['requests'],'worked'=>false]);
    if((float)($state['last_step_at']??0)>microtime(true)-1)respond(200,['requests'=>$state['requests'],'worked'=>false]);
    try{
        @set_time_limit(55);
        $data=fv_read_base_snapshot();
        $pm=$data['competitors']['price_monitor']??[];
        fv_scan_step($state['requests'][$idx],$pm);
        $state['last_step_at']=microtime(true);
        save_scan_queue($dir,$file,$state);
        respond(200,['requests'=>$state['requests'],'worked'=>true,'finished'=>in_array($state['requests'][$idx]['status'],['completed','partial','failed'],true)]);
    }catch(Throwable $e){respond(503,['error'=>'Scanner: '.substr($e->getMessage(),0,200)]);}
}
if (($input['action'] ?? '') === 'refresh_all') {
    try {
        $data=fv_read_base_snapshot();
        $pm=$data['competitors']['price_monitor']??[];
        $groups=[];
        $add=static function($url,$market='')use(&$groups){
            try{$u=fv_scan_url((string)$url);$host=fv_scan_host($u);if($host==='finalvit.com')return;
                if(count($groups[$host]??[])<200)$groups[$host][$u.'|'.$market]=['url'=>$u,'market'=>$market];
            }catch(Throwable $e){}
        };
        foreach($pm['observations']??[] as $o)$add($o['source_url']??'',$o['market']??'');
        foreach($pm['product_links']??[] as $o)$add($o['url']??'',$o['market']??'');
        foreach($pm['brand_catalog_scans']??[] as $sc){
            $add($sc['collection_url']??'',$sc['market']??'');
            foreach($sc['products']??[] as $o)$add($o['url']??'',$o['market']??$sc['market']??'');
        }
        foreach($pm['catalog_discovery_queue']??[] as $o)if(($o['scope']??'')!=='comparison')$add($o['url']??'',$o['market']??'');
        foreach($state['requests'] as $j)if(isset($j['url']))$add($j['url'],$j['market']??'');
        $added=0;$skipped=0;
        foreach($groups as $host=>$seeds){
            $active=false;foreach($state['requests'] as $j)if(fv_scan_host($j['url']??'')===$host&&($j['scope']??'')==='store'&&in_array($j['status']??'',['running','awaiting_worker'],true)){$active=true;break;}
            if($active||count($state['requests'])>=1000){$skipped++;continue;}
            $state['requests'][]=['id'=>bin2hex(random_bytes(12)),'url'=>'https://'.$host.'/','market'=>'','scope'=>'store','cadence'=>'once','product'=>'','status'=>'awaiting_worker','submitted_at'=>gmdate('c'),'known_urls'=>array_values($seeds)];
            $added++;
        }
        save_scan_queue($dir,$file,$state);
        respond(200,['requests'=>$state['requests'],'message'=>$added.' aanbieders ingepland; '.$skipped.' al actief of wachtrij vol.']);
    }catch(Throwable $e){respond(503,['error'=>'Actualisatie: '.substr($e->getMessage(),0,200)]);}
}
if (($input['action'] ?? '') === 'retry_scan') {
    $id=$input['request_id']??'';
    foreach($state['requests'] as $j)if(($j['id']??'')===$id){
        if(!in_array($j['status']??'',['failed','partial','completed'],true))respond(409,['error'=>'Scan is nog actief']);
        foreach($state['requests'] as $active)if(($active['url']??'')===$j['url']&&($active['market']??'')===($j['market']??'')&&($active['scope']??'')===($j['scope']??'')&&in_array($active['status']??'',['running','awaiting_worker'],true))respond(200,['requests'=>$state['requests'],'message'=>'Er loopt al een nieuwe scan.']);
        if(count($state['requests'])>=1000)respond(409,['error'=>'Wachtrij vol']);
        $next=array_intersect_key($j,array_flip(['url','market','scope','cadence','product','known_urls']));
        $next['id']=bin2hex(random_bytes(12));$next['status']='awaiting_worker';$next['submitted_at']=gmdate('c');$next['retry_of']=$id;
        $state['requests'][]=$next;save_scan_queue($dir,$file,$state);
        respond(200,['requests'=>$state['requests'],'message'=>'Nieuwe scan gestart zodra de scanner aan de beurt is.']);
    }
    respond(404,['error'=>'Scan niet gevonden']);
}
// Approval persists only server-held results, then the live snapshot merges them.
if (($input['action'] ?? '') === 'approve_import') {
    $id = $input['request_id'] ?? '';
    $indices = $input['indices'] ?? null;
    if (!is_string($id) || !preg_match('/^[a-f0-9]{24}$/D', $id) ||
        !is_array($indices) || count($indices) < 1 || count($indices) > 200) {
        respond(400, ['error'=>'Ongeldige selectie']);
    }
    foreach ($state['requests'] as &$job) {
        if (($job['id'] ?? '') !== $id) continue;
        if (!in_array($job['status'] ?? '', ['completed','partial'], true)) respond(409, ['error'=>'Scan nog niet afgerond']);
        $results = $job['result']['results'] ?? [];
        $market = $job['result']['market'] ?? $job['market'] ?? '';
        if (!is_array($results) || ($job['result']['mode']??'')!=='server_scan') respond(409, ['error'=>'Geen gevalideerd serverresultaat']);
        foreach ($indices as $i) {
            if (!is_int($i) || !isset($results[$i]) || !is_array($results[$i])) respond(400, ['error'=>'Resultaat niet gevonden']);
            $v = $results[$i];
            if (!preg_match('/^[A-Z]{2}$/D',(string)($v['market']??'')) || ($v['status'] ?? '') !== 'exact' || !is_string($v['product_id'] ?? null) ||
                !preg_match('/^wc-\d+$/D', $v['product_id']) ||
                !is_numeric($v['price'] ?? null) || (float)$v['price'] < 0 ||
                !is_string($v['currency'] ?? null) || !preg_match('/^[A-Z]{3}$/D', $v['currency']) ||
                !is_string($v['source_url'] ?? null) || !str_starts_with($v['source_url'], 'https://') ||
                ($v['price_kind'] ?? '') === 'collection_from') respond(409, ['error'=>'Alleen gecontroleerde variantprijzen kunnen worden voorgesteld voor import']);
        }
        $old = is_array($job['import_approval']['indices'] ?? null) ? $job['import_approval']['indices'] : [];
        $job['import_approval'] = ['indices'=>array_values(array_unique(array_merge($old,$indices))), 'status'=>'imported_local', 'approved_at'=>gmdate('c')];
        unset($job);
        save_scan_queue($dir, $file, $state);
        respond(200, ['requests'=>$state['requests'], 'message'=>'Opgeslagen in de gedeelde prijsgegevens. Vernieuw Europese prijzen.']);
    }
    unset($job);
    respond(404, ['error'=>'Scanverzoek niet gevonden']);
}
if (isset($input['action']) && $input['action'] !== 'request_scan') respond(400, ['error'=>'Onbekende actie']);
foreach (['url','market','scope','cadence','product'] as $field) {
    if (isset($input[$field]) && !is_string($input[$field])) respond(400, ['error'=>'Ongeldig veld']);
}
$url = trim($input['url'] ?? '');
$parts = parse_url($url);
if (strlen($url) > 1500 || filter_var($url, FILTER_VALIDATE_URL) === false ||
    !is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https' ||
    isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment']) ||
    (isset($parts['port']) && $parts['port'] !== 443) ||
    !preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/iD', $parts['host'] ?? '')) {
    respond(400, ['error'=>'Gebruik een openbare HTTPS-product-, merk- of winkelpagina zonder inloggegevens']);
}
$market = strtoupper(trim($input['market'] ?? ''));
$scope = $input['scope'] ?? 'collection';
$cadence = $input['cadence'] ?? 'daily';
$product = trim($input['product'] ?? '');
if (($market !== '' && !preg_match('/^[A-Z]{2}$/D', $market)) ||
    !in_array($scope, ['product','collection','store'], true) ||
    !in_array($cadence, ['once','daily','weekly'], true) || strlen($product) > 500) {
    respond(400, ['error'=>'Ongeldige markt, scanomvang of frequentie']);
}
$normalized = 'https://' . strtolower($parts['host']) . ($parts['path'] ?? '/') .
    (isset($parts['query']) ? '?' . $parts['query'] : '');
// Optional seed list for a provider-wide request. Stored only, never fetched here.
$seedInput = $input['known_urls'] ?? [];
if (!is_array($seedInput) || count($seedInput) > 200) respond(400, ['error'=>'Te veel bronlinks']);
$seeds = [];
$baseHost = fv_scan_host($normalized);
foreach ($seedInput as $seed) {
    if (!is_array($seed) || !is_string($seed['url'] ?? null) || !is_string($seed['market'] ?? '')) respond(400, ['error'=>'Ongeldige bronlink']);
    $u = trim($seed['url']);
    $p = parse_url($u);
    $m = strtoupper(trim($seed['market'] ?? ''));
    if (strlen($u) > 1500 || filter_var($u, FILTER_VALIDATE_URL) === false || !is_array($p) ||
        strtolower($p['scheme'] ?? '') !== 'https' || isset($p['user']) || isset($p['pass']) || isset($p['fragment']) ||
        (isset($p['port']) && $p['port'] !== 443) ||
        fv_scan_host($u) !== $baseHost ||
        ($m !== '' && !preg_match('/^[A-Z]{2}$/D', $m))) respond(400, ['error'=>'Bronlink hoort niet bij deze aanbieder of is ongeldig']);
    $seeds[$u . '|' . $m] = ['url'=>$u,'market'=>$m];
}
$seeds = array_values($seeds);
foreach ($state['requests'] as $existing) {
    if (($existing['url'] ?? '') === $normalized && ($existing['market'] ?? '') === $market &&
        ($existing['scope'] ?? '') === $scope && !in_array($existing['status'] ?? '', ['completed','cancelled','failed','partial'], true)) {
        respond(200, ['request'=>$existing, 'duplicate'=>true, 'requests'=>$state['requests']]);
    }
}
if (count($state['requests']) >= 1000) respond(409, ['error'=>'Scanwachtrij vol; eerst verwerken']);
$request = [
    'id'=>bin2hex(random_bytes(12)), 'url'=>$normalized, 'market'=>$market,
    'scope'=>$scope, 'cadence'=>$cadence, 'product'=>$product,
    'status'=>'awaiting_worker', 'submitted_at'=>gmdate('c'), 'known_urls'=>$seeds
];
$state['requests'][] = $request;
save_scan_queue($dir, $file, $state);
respond(201, ['request'=>$request, 'duplicate'=>false, 'requests'=>$state['requests']]);
