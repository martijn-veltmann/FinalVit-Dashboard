<?php
declare(strict_types=1);
require __DIR__.'/portal.php';
use Holomed\Shipping\Assortment;
try {
    $cfg=require __DIR__.'/settings.php';
    $user=portalAuth53($cfg['host']);
    $post=portalPost53($cfg['host']);
    require_once __DIR__.'/Assortment.php';
    $parent=dirname(__DIR__,2);
    $proof=$parent.'/'.$cfg['store'].'/zones.php';
    if (!is_file($proof) || is_link($proof) || realpath($proof)!==$proof || !hash_equals($cfg['proof'],hash_file('sha256',$proof))) {
        throw new RuntimeException('Proefwinkel niet beschikbaar.');
    }
    $dir=$parent.'/'.$cfg['directory'];
    if (!is_dir($dir) && !@mkdir($dir,0700) && !is_dir($dir)) throw new RuntimeException('Folder');
    if (is_link($dir)||realpath($dir)!==$dir||(fileperms($dir)&0077)) throw new RuntimeException('Isolation');
    $file=$dir.'/shipping.json';
    if (is_link($file)||is_link($dir.'/guard')) throw new RuntimeException('Invalid path');
    $lock=fopen($dir.'/guard','c+b');
    if (!$lock || !flock($lock,LOCK_EX)) throw new RuntimeException('Lock');
    try {
        $state=is_file($file)?json_decode(file_get_contents($file),true,20,JSON_THROW_ON_ERROR):Assortment::initial();
        $ref=require __DIR__.'/zones.php';
        $read=($post['op']??'')==='read';
        if (!$read) {
            $state=Assortment::change($state,$post,$ref['goods'],['finalvit'=>$ref['rates']]);
            $data=json_encode($state,JSON_THROW_ON_ERROR);
            $tmp=$file.'.'.bin2hex(random_bytes(12));
            if(file_put_contents($tmp,$data)!==strlen($data)||!rename($tmp,$file)){
                @unlink($tmp);
                throw new RuntimeException('Store');
            }
        }
        $state['undo']=$state['previous']!==null;
        unset($state['previous']);
    } finally {flock($lock,LOCK_UN);fclose($lock);}
    $result=['state'=>$state];
    if($read) $result+=['records'=>require __DIR__.'/review.php','rates'=>$ref['rates']];
    portalReply53($result);
} catch(DomainException $e){portalReply53(['error'=>$e->getMessage()],409);}
catch(Throwable $e){portalReply53(['error'=>'Beheer of testwinkel tijdelijk niet bereikbaar.'],503);}
