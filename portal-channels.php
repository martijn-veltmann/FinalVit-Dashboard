<?php
declare(strict_types=1);
// A shared, additive registry of sales channels; no credentials or financial records.
function fv_builtin_channels():array{
    return [
        ['id'=>'holomed','name'=>'Holomed','domain'=>'','type'=>'wholesale'],
        ['id'=>'finalvit','name'=>'FinalVit','domain'=>'finalvit.com','type'=>'woocommerce'],
        ['id'=>'levertraan','name'=>'Levertraan','domain'=>'levertraan.nl','type'=>'own_shop']
    ];
}
function fv_channel_record(string $name,string $domain,string $type):array{
    $name=trim($name);$domain=strtolower(trim($domain));
    if($name===''||strlen($name)>60||!preg_match('//u',$name)||preg_match('/[\x00-\x1f\x7f]/',$name))throw new InvalidArgumentException('Vul een geldige naam in (maximaal 60 bytes).');
    if(!preg_match('/\A(?=.{1,253}\z)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}\z/D',$domain))throw new InvalidArgumentException('Vul alleen de domeinnaam in, zonder https:// of pad.');
    if(!in_array($type,['woocommerce','own_shop','marketplace','other'],true))throw new InvalidArgumentException('Ongeldig type verkoopkanaal.');
    return ['id'=>'shop-'.substr(hash('sha256',$domain),0,16),'name'=>$name,'domain'=>$domain,'type'=>$type];
}
function fv_channels_load(string $dir):array{
    $channels=fv_builtin_channels();$path=$dir.'/holomed-sales-channels.json';
    if(is_link($path))throw new RuntimeException('Ongeldige kanaalopslag.');
    if(!file_exists($path))return $channels;
    if(!is_file($path)||!is_readable($path)||filesize($path)>65536)throw new RuntimeException('Kanaalopslag niet leesbaar.');
    $data=json_decode((string)file_get_contents($path),true,12,JSON_THROW_ON_ERROR);
    if(!is_array($data)||($data['schema_version']??null)!==1||!is_array($data['channels']??null)||count($data['channels'])>30)throw new RuntimeException('Ongeldige kanaallijst.');
    foreach($data['channels'] as $row){
        if(!is_array($row)||!is_string($row['name']??null)||!is_string($row['domain']??null)||!is_string($row['type']??null))throw new RuntimeException('Ongeldig verkoopkanaal.');
        $r=fv_channel_record($row['name'],$row['domain'],$row['type']);
        if(($row['id']??null)!==$r['id'])throw new RuntimeException('Ongeldige kanaalidentiteit.');
        foreach($channels as $c)if($c['id']===$r['id']||$c['domain']===$r['domain']||strcasecmp($c['name'],$r['name'])===0)throw new RuntimeException('Dubbel verkoopkanaal.');
        $channels[]=$r;
    }
    return $channels;
}
function fv_channels_add(string $dir,array $actor,array $fields):array{
    if(($actor['role']??'')!=='admin'||(int)($actor['must_change']??1)!==0||(int)($actor['id']??0)<1)throw new RuntimeException('Geen beheerdersrechten.');
    $get=static fn(string $k):string=>is_string($fields[$k]??null)?$fields[$k]:'';
    $row=fv_channel_record($get('name'),$get('domain'),$get('type'));
    if(in_array(strtolower($row['name']),['all','alle','totaal','totaaloverzicht','organisatiebreed','organization','overview'],true))throw new InvalidArgumentException('Deze naam is gereserveerd.');
    $file=$dir.'/holomed-sales-channels.json';$lockFile=$dir.'/holomed-sales-channels.lock';
    if(is_link($file)||is_link($lockFile))throw new RuntimeException('Ongeldige kanaalopslag.');
    $lock=fopen($lockFile,'c+');if(!$lock)throw new RuntimeException('Kanaalopslag niet beschikbaar.');
    try{
        if(!flock($lock,LOCK_EX))throw new RuntimeException('Kanaalopslag bezet.');
        @chmod($lockFile,0600);
        $channels=fv_channels_load($dir);
        if(count($channels)>=33)throw new InvalidArgumentException('Maximum aantal verkoopkanalen bereikt.');
        foreach($channels as $c)if($c['id']===$row['id']||$c['domain']===$row['domain']||strcasecmp($c['name'],$row['name'])===0)throw new InvalidArgumentException('Naam of domein bestaat al.');
        $channels[]=$row;
        $tmp=tempnam($dir,'.channels-');if($tmp===false||dirname($tmp)!==$dir)throw new RuntimeException('Privéopslag niet beschikbaar.');
        try{
            $payload=json_encode(['schema_version'=>1,'channels'=>array_slice($channels,3)],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
            if(!chmod($tmp,0600)||file_put_contents($tmp,$payload."\n")===false||!rename($tmp,$file))throw new RuntimeException('Kanaal opslaan mislukt.');
        }finally{if(is_file($tmp))@unlink($tmp);}
        return $channels;
    }finally{flock($lock,LOCK_UN);fclose($lock);}
}
