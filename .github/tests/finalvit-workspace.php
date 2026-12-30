<?php
declare(strict_types=1);
// Only the isolated GitHub Actions service. Never open a portal configuration or a real account.
if (PHP_SAPI!=='cli'||getenv('GITHUB_ACTIONS')!=='true') exit(1);
require __DIR__.'/../../portal-auth.php';
require __DIR__.'/../../portal-finalvit.php';
require_once __DIR__.'/../../portal-catalog-native.php';
function tested(bool $ok,string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo "PASS $label\n";
}
function refuses(callable $fn,string $code,string $label): void {
    try { $fn(); } catch (Throwable $e) { if ($e->getMessage()!==$code) throw $e; tested(true,$label);return; }
    throw new RuntimeException($label);
}
$db=new PDO('mysql:host=127.0.0.1;port=3306;dbname=fv_workspace_test;charset=utf8mb4','fv_workspace_test','fixture-db-password',
    [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
tested(!$db->query('SHOW TABLES')->fetchColumn(),'empty CI database');
fv_db_schema($db);fv_cat_schema($db);fv_cat_content_schema($db);fv_inv_schema($db);fv_web_install($db);
$db->exec("INSERT INTO fv_users(email,name,password_hash,role) VALUES('fixture@example.invalid','Fixture','disabled','admin')");
$actor=['id'=>1,'role'=>'admin','must_change'=>0];
$dir=sys_get_temp_dir().'/fv-web-'.bin2hex(random_bytes(6));mkdir($dir,0700);
$file=$dir.'/finalvit-workspace.json';$host='mijn.finalvit.com';
$rights=['view','edit','withdraw'];
$cfg=['scope'=>FV_WEB_SCOPE,'portal'=>$host,'enabled'=>true,'users'=>[1=>$rights]];
tested(fv_web_access($actor,$dir,$host)===[],'off by default');
file_put_contents($file,fv_cat_json($cfg));
$access=static fn(array $user)=>fv_web_access($user,$dir,$host);
tested($access($actor)===$rights,'explicit admin');
tested(!$access(['role'=>'catalog_editor']+$actor),'restricted editor is not a workspace administrator');
tested(!$access(['id'=>2]+$actor) && !$access(['role'=>'member']+$actor) && !$access(['must_change'=>1]+$actor),'different user, role or password change');
tested(!fv_web_access($actor,$dir,'new.finalvit.com')&&!fv_web_access($actor,$dir,'portal.holomed.nl'),'wrong host');
foreach (['other/finalvit/new.finalvit.com','holomed/levertraan/new.finalvit.com','holomed/finalvit/finalvit.com'] as $scope) {
    file_put_contents($file,fv_cat_json(['scope'=>$scope]+$cfg));
    tested(!$access($actor),'wrong scope '.$scope);
}
file_put_contents($file,fv_cat_json($cfg));
$groups=fv_inv_groups(fv_cat_channels($dir));
$now=fv_cat_now();
foreach (['test-a','test-b','test-c'] as $id) {
    $master=['id'=>$id,'name'=>'Test '.$id,'source_locale'=>'nl','flags'=>[],'type'=>'variable','brand'=>'Fixture'];
    fv_cat_query($db,'INSERT INTO fv_catalog_master(id,summary,active,updated_at) VALUES(?,?,1,?)',[$id,fv_cat_json($master),$now]);
    if ($id!=='test-c') fv_cat_query($db,'INSERT INTO fv_catalog_plans(product_id,channels,updated_by,updated_at) VALUES(?,?,1,?)',
        [$id,fv_cat_json([$id==='test-a'?'finalvit':'levertraan']),$now]);
}
$n=100;
foreach (['nl','en'] as $lang) {
    fv_cat_query($db,"INSERT INTO fv_catalog_records VALUES(?,'test-a',NULL,?,'product',?,1,?)",
        [++$n,$lang,fv_cat_json(['name'=>'Item '.$lang]),$now]);
}
foreach (['one'=>12,'two'=>0,'three'=>null] as $uid=>$qty) {
    fv_cat_query($db,"INSERT INTO fv_catalog_units VALUES(?,'test-a',?,1)",[$uid,fv_cat_json(['sku'=>'sku-'.$uid,'attributes'=>[['option'=>$uid]]])]);
    if ($qty!==null) fv_cat_query($db,'INSERT INTO fv_catalog_stock VALUES(?,?,?,1)',[$uid,$qty,$now]);
    foreach (['nl','en'] as $lang) {
        if ($uid==='three' && $lang==='nl') continue;
        fv_cat_query($db,"INSERT INTO fv_catalog_records VALUES(?,'test-a',?,?,'variation','{}',1,?)",[ ++$n,$uid,$lang,$now ]);
    }
}
$db->exec("INSERT INTO fv_inv_rules(unit_id,scope_id,ceiling,threshold) VALUES('one','group:websites',8,NULL),('one','channel:finalvit',5,3)");
$read=static fn()=>array_column(fv_web_read($db,$groups,$rights)['products'],null,'id');
// Cross-PR contract with AS-01. Exercise the real draft writer and the real inventory reader.
$internal=fv_cat_native_draft_create($db,$actor,['name'=>'Internal draft','form'=>'single','request_id'=>str_repeat('b',32)]);
$internalId=$internal['product_id'];
tested(!isset($read()[$internalId]),'new Holomed draft stays internal');
fv_cat_query($db,'DELETE FROM fv_catalog_plans WHERE product_id=?',[$internalId]);
tested(!isset($read()[$internalId]),'missing plan does not expose a Holomed draft');
fv_cat_query($db,'INSERT INTO fv_catalog_plans(product_id,channels,updated_by,updated_at) VALUES(?,?,1,?)',
    [$internalId,fv_cat_json(['finalvit']),$now]);
tested(!isset($read()[$internalId]),'channel assignment alone does not release a Holomed draft');
$rows=$read();$row=$rows['test-a'];
tested(count($rows)===2 && !isset($rows['test-b']) && !$rows['test-c']['planned'],'channel isolation and implicit plan');
$units=array_column($row['units'],null,'id');
tested($units['one']['physical']===12 && $units['one']['ceiling']===5 && $units['one']['threshold']===3,'existing limits');
tested($units['one']['free']===null && $units['one']['reserved']===null && $units['one']['available']===null,'no invented availability');
tested($units['two']['physical']===0 && $units['three']['physical']===null,'zero distinct from unknown');
tested(!$units['three']['linked'] && $units['one']['linked'] && $row['titles']['nl']==='Item nl','translation identity');
$in=['action'=>'edit','id'=>'test-a','version'=>0,'source'=>$row['source'],'units'=>['one','two'],'position'=>2];
$save=static fn($input)=>fv_web_change($db,$actor,$groups,$rights,$input,$access);
refuses(static fn()=>fv_web_read($db,$groups,[]),'forbidden','view permission');
refuses(static fn()=>fv_web_change($db,$actor,$groups,['view'],$in,$access),'forbidden','view only');
refuses(static fn()=>fv_web_change($db,$actor,$groups,$rights,$in,static fn()=>[]),'forbidden','role lost during save');
refuses(static fn()=>$save(['action'=>'publish']+$in),'action','no publication');
refuses(static fn()=>$save(['quantity'=>7]+$in),'fields','no stock command');
refuses(static fn()=>$save(['channel'=>'other']+$in),'fields','no other scope');
refuses(static fn()=>$save(['id'=>'test-b']+$in),'conflict','no other product');
refuses(static fn()=>$save(['id'=>$internalId,'units'=>$internal['unit_ids']]+$in),'conflict','no channel decision on internal draft');
refuses(static fn()=>$save(['units'=>['absent']]+$in),'unit','foreign unit');
refuses(static fn()=>$save(['units'=>['one','one']]+$in),'unit','duplicate unit');
refuses(static fn()=>$save(['position'=>0]+$in),'selection','invalid position');
tested($save($in)===1 && $read()['test-a']['state']==='draft','save first draft');
refuses(static fn()=>$save($in),'conflict','conflicting editor');
$next=['version'=>1]+$in;
$db->exec("UPDATE fv_catalog_stock SET quantity=9 WHERE unit_id='one'");
tested($read()['test-a']['state']==='changed','new stock invalidates old decision');
refuses(static fn()=>$save($next),'conflict','stale stock');
$withdraw=['action'=>'withdraw','id'=>'test-a','version'=>1,'source'=>$read()['test-a']['source']];
tested($save($withdraw)===2 && $read()['test-a']['state']==='withdrawn','withdraw');
tested(count($read()['test-a']['history'])===2,'immutable earlier versions');
require_once __DIR__.'/finalvit-workspace-http.php';
test_workspace_http($db,$cfg,$internalId,$in);
tested(count($read()['test-a']['history'])===3,'HTTP retries and revocation preserve the ledger');
tested((int)$db->query("SELECT quantity FROM fv_catalog_stock WHERE unit_id='one'")->fetchColumn()===9 &&
    !(int)$db->query('SELECT COUNT(*) FROM fv_inv_history')->fetchColumn(),'channel actions leave stock and history intact');
$db->exec("UPDATE fv_catalog_master SET active=0 WHERE id='test-a'");
tested(!isset($read()['test-a']),'removed master vanishes');
require_once __DIR__.'/finalvit-workspace-chain.php';
echo 'H03 supply checks: '.lab_contract()." OK\n";
lab_chain($db,$actor,$groups,$rights,$access);
unlink($file);rmdir($dir);
