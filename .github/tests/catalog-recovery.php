<?php
declare(strict_types=1);
// Called only by catalog-recovery.sh. Always use its private socket, never the portal connection.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('GITHUB_ACTIONS')!=='true'||$argc!==3)exit(1);
require_once __DIR__.'/catalog-full-import-integration.php';

function verify(bool $condition,string $message):void{
    if(!$condition)throw new RuntimeException($message);
}

// Binary-safe multiset comparison. Preserve field types, NULL, exact bytes and duplicates.
// Include the full schema (keys, constraints and next AUTO_INCREMENT) before any app repair.
function recovery_manifest(PDO $db,string $dir):array{
    verify(!$db->inTransaction(),'T12 checkpoint requires committed changes');
    $tables=$db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    sort($tables,SORT_STRING);
    $out=[];
    foreach($tables as $table){
        verify((bool)preg_match('/^fv_(catalog|inv|media)_[a-z_]+$/D',$table),'T12 unexpected table');
        $ddl=$db->query("SHOW CREATE TABLE $table")->fetchColumn(1);
        $rows=array_map('serialize',$db->query("SELECT * FROM $table")->fetchAll(PDO::FETCH_NUM));
        sort($rows,SORT_STRING);
        $out[$table]=hash('sha256',serialize([$ddl,$rows]));
    }
    $registry=$dir.'/holomed-sales-channels.json';
    verify(is_file($registry)&&!is_link($registry),'T12 channel registry absent');
    $out['channels']=hash_file('sha256',$registry);
    return $out;
}

function recovery_compare(array $expected,array $observed):void{
    $diff=array_keys(array_diff_assoc($expected,$observed)+array_diff_assoc($observed,$expected));
    verify(!$diff,'T12 mismatch in '.implode(', ',$diff));
}

function recovery_check_new_product(PDO $db,string $dir):void{
    $channel=fv_channel_record('T12 next','after.example','own_shop');
    $registry=fv_cat_flat_channels(fv_cat_channels($dir));
    verify(($registry[$channel['id']]['domain']??null)===$channel['domain'],'T12 channel created after backup resolves');
    $master=fv_cat_query($db,'SELECT product_id FROM fv_catalog_native_drafts WHERE created_by=1 AND request_id=?',[str_repeat('5',32)])->fetchColumn();
    verify(is_string($master)&&fv_cat_plans($db,$master)===[$channel['id']],'T12 new product has its original channel');
    verify(array_values(fv_cat_trashed_units($db))===[$master]&&!fv_cat_product_exists($db,$master),'T12 new product stays in trash');
}

[, $work,$phase]=$argv;
verify(preg_match('~^/tmp/holomed-t12\.[a-zA-Z0-9]{8}$~D',$work)===1&&realpath($work)===$work,'T12 requires its own CI directory');
$source=in_array($phase,['seed','accept','fail-migration'],true);
$dir=$work.($source?'/source':'/target');
$socket=$dir.'/socket/mysqld.sock';
verify(filetype($socket)==='socket'&&realpath($socket)===$socket,'T12 requires the local fixture socket');
$db=new PDO("mysql:unix_socket=$socket;dbname=holomed_recovery;charset=utf8mb4",'t12_fixture',getenv('MARIADB_PASSWORD'),[
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false
]);
verify((int)$db->query('SELECT @@server_id')->fetchColumn()===($source?1201:1202),'T12 server identity');
$actor=['id'=>1,'role'=>'admin','must_change'=>0];
$save=static function(string $key,array $data)use($work):void{
    $json=json_encode($data,JSON_THROW_ON_ERROR);
    verify(file_put_contents("$work/$key.json",$json)===strlen($json),'T12 cannot record evidence');
};
$read=static fn(string $key):array=>json_decode(file_get_contents("$work/$key.json"),true,32,JSON_THROW_ON_ERROR);
switch($phase){
    case 'empty':
    case 'seed':
        verify(!$db->query('SHOW TABLES')->fetchColumn()&&!file_exists($dir.'/holomed-sales-channels.json'),'T12 empty instance required');
        if($phase==='empty')break;
        putenv('HOLOMED_NATIVE_DRAFTS=1');
        fv_channels_add($dir,$actor,['name'=>'T12 first','domain'=>'before.example','type'=>'own_shop']);
        $save('fixture',test_catalog_t12_seed($db,$actor));
        $save('base',recovery_manifest($db,$dir));
        break;
    case 'accept':
        putenv('HOLOMED_NATIVE_DRAFTS=1');
        $channels=fv_channels_add($dir,$actor,['name'=>'T12 next','domain'=>'after.example','type'=>'own_shop']);
        $new=fv_cat_native_draft_create($db,$actor,['name'=>'T12 after backup','form'=>'single','request_id'=>str_repeat('5',32)]);
        $id=$new['product_id'];
        fv_cat_save_plan($db,$actor,$id,[end($channels)['id']],fv_cat_flat_channels(fv_cat_channels($dir)));
        fv_cat_lifecycle_change($db,$actor,['id'=>$id,'action'=>'trash','confirmed'=>true,
            'revision'=>fv_cat_detail($db,$id)['product']['lifecycle_revision']]);
        test_catalog_paused_reimport($db,$actor,...$read('fixture'));
        recovery_check_new_product($db,$dir);
        $save('end',recovery_manifest($db,$dir));
        break;
    case 'fail-migration':
        // A completed DDL and a bad write survive the next failing migration step.
        $db->exec('ALTER TABLE fv_catalog_master ADD COLUMN t12_partial INT NULL');
        verify($db->exec("UPDATE fv_catalog_master SET active=0 WHERE id LIKE 'native-%'")===2,'T12 damage was not applied');
        try{
            $db->exec('ALTER TABLE fv_catalog_master ADD COLUMN t12_partial INT NULL');
            throw new LogicException('T12 migration unexpectedly succeeded');
        }catch(PDOException $e){verify(($e->errorInfo[1]??null)===1060,'T12 expected duplicate-column failure');}
        verify(recovery_manifest($db,$dir)['fv_catalog_master']!==$read('end')['fv_catalog_master'],'T12 damaged source must differ');
        break;
    case 'checkpoint':
        $actual=recovery_manifest($db,$dir);
        recovery_compare($read('base'),$actual);
        $accepted=$read('end');
        foreach(['fv_catalog_native_history','fv_inv_imports','fv_media_assets','channels'] as $entry){
            verify($actual[$entry]!==$accepted[$entry],'T12 backup already contains later changes');
        }
        echo "T12 checkpoint verified, backup alone lacks the accepted edits\n";
        break;
    case 'stale-registry':
        $actual=recovery_manifest($db,$dir);
        $expected=$read('end');
        verify($actual['channels']!==$expected['channels'],'T12 stale channel file must be detected');
        $expected['channels']=$read('base')['channels'];
        recovery_compare($expected,$actual);
        echo "T12 database replay verified, stale channel registry detected\n";
        break;
    case 'restored':
        $actual=recovery_manifest($db,$dir);
        recovery_compare($read('end'),$actual);
        [$family,$rows]=$read('fixture');
        verify(fv_cat_native_paused($db,$family['product_id']),'T12 editing must remain paused');
        recovery_check_new_product($db,$dir);
        test_catalog_t12_readback($db,$family,$rows);
        recovery_check_new_product($db,$dir);
        echo 'T12 restored '.(count($actual)-1)." tables and channel registry, excluded failed migration, verified readback and Woo replay\n";
        break;
    default:throw new LogicException('Unknown T12 phase');
}
