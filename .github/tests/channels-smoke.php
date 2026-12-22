<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require __DIR__.'/../../portal-channels.php';
function verify_channel(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);}
$dir=sys_get_temp_dir().'/holomed-channels-'.bin2hex(random_bytes(6));mkdir($dir,0700);
try{
    $base=fv_channels_load($dir);verify_channel(count($base)===3&&$base[1]['id']==='finalvit','Built-in channels');
    $admin=['id'=>1,'role'=>'admin','must_change'=>0];
    $fields=['name'=>'Fixture Shop','domain'=>'fixture.example','type'=>'own_shop'];
    foreach([['id'=>2,'role'=>'member','must_change'=>0],['id'=>1,'role'=>'admin','must_change'=>1]] as $actor){
        $denied=false;try{fv_channels_add($dir,$actor,$fields);}catch(RuntimeException $e){$denied=true;}verify_channel($denied,'Unauthorized write denied');
    }
    foreach([['domain'=>'https://fixture.example/'],['domain'=>'finalvit.com'],['name'=>'Holomed'],['type'=>'unknown'],['name'=>"Bad\nName"]] as $change){
        $denied=false;try{fv_channels_add($dir,$admin,array_replace($fields,$change));}catch(InvalidArgumentException $e){$denied=true;}verify_channel($denied,'Invalid or duplicate channel rejected');
    }
    $rows=fv_channels_add($dir,$admin,$fields);verify_channel(count($rows)===4&&$rows[3]['domain']==='fixture.example','Added channel');
    verify_channel(fv_channels_load($dir)===$rows,'Shared channel registry reload');
    $denied=false;try{fv_channels_add($dir,$admin,$fields);}catch(InvalidArgumentException $e){$denied=true;}verify_channel($denied,'Duplicate extra channel rejected');
    verify_channel(fv_channels_load($dir)===$rows,'No data loss');
    $market=fv_channels_add($dir,$admin,['name'=>'Fixture Marketplace','domain'=>'market.example','type'=>'marketplace']);
    verify_channel(count($market)===5&&$market[4]['type']==='marketplace'&&fv_channels_load($dir)===$market,'Marketplace is an explicit channel type; existing IDs unchanged');
    verify_channel((fileperms($dir.'/holomed-sales-channels.json')&0777)===0600,'Private registry permissions');
    echo "Channel registry smoke checks OK\n";
}finally{foreach(glob($dir.'/*')?:[] as $f)unlink($f);rmdir($dir);}
