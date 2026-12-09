<?php
declare(strict_types=1);
// Only explicitly allowed data files, never credentials. Existing storage stays authoritative.
function fv_archive_payloads():array{
    $dir=fv_private_dir();require_once __DIR__.'/price-data.php';require_once __DIR__.'/price-scanner.php';require_once __DIR__.'/price-scan-data.php';
    $data=fv_read_base_snapshot();$data=fv_scan_merge($data,fv_scan_state($dir));
    $payloads=['management_snapshot'=>$data];
    $files=['price_scan_queue'=>'price-scan-requests.json','roadmap_wishes'=>'roadmap-wishes.json','gsc_pages_28'=>'gsc-pages-28.json','gsc_pages_90'=>'gsc-pages-90.json'];
    foreach($files as $source=>$name){$f=$dir.'/'.$name;if(is_link($f))throw new RuntimeException('Ongeldige bronopslag');if(!is_file($f))continue;if(filesize($f)>6000000)throw new RuntimeException('Bronbestand te groot voor deze archiefronde');$body=file_get_contents($f);if($body===false)throw new RuntimeException('Bronbestand niet leesbaar');$d=json_decode($body,true,64,JSON_THROW_ON_ERROR);if(!is_array($d))throw new RuntimeException('Ongeldig bronbestand');$payloads[$source]=$d;}
    return $payloads;
}
function fv_archive_store(PDO $db,array $payloads):array{
    $new=0;$existing=0;$db->beginTransaction();try{
        $q=$db->prepare('INSERT INTO fv_data_archive(source,content_hash,payload) VALUES(?,?,?) ON DUPLICATE KEY UPDATE content_hash=VALUES(content_hash)');
        foreach($payloads as $source=>$payload){
            if(!in_array($source,['management_snapshot','price_scan_queue','roadmap_wishes','gsc_pages_28','gsc_pages_90'],true))throw new RuntimeException('Ongeldige archiefbron');
            $json=json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            if(strlen($json)>8000000)throw new RuntimeException('Bronrapport te groot');
            $q->execute([$source,hash('sha256',$json),$json]);if($q->rowCount()===1)$new++;else $existing++;
        }$db->commit();return ['new'=>$new,'existing'=>$existing,'sources'=>count($payloads)];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
