<?php
declare(strict_types=1);
require_once __DIR__.'/sites.php';

// Configuration only. No order, stock, price, publication or connection writes.
function hm42_state(string $file):array {
    if(is_link($file))throw new RuntimeException();
    if(!file_exists($file))return ['version'=>0,'settings'=>[]];
    if(!is_file($file)||filesize($file)>262144)throw new RuntimeException();
    $state=json_decode(file_get_contents($file),true,10,JSON_THROW_ON_ERROR);
    if(!is_int($state['version']??null)||!is_array($state['settings']??null))throw new RuntimeException();
    return $state;
}
function hm42_choice(array $in,string $key,array $allowed):string {
    if(!in_array($in[$key]??null,$allowed,true))throw new InvalidArgumentException('Controleer de kanaalkeuzes.');
    return $in[$key];
}
function hm42_preferences(array $in,string $group):array {
    $out=[
        'status'=>hm42_choice($in,'status',['draft','review','paused']),
        'language'=>hm42_choice($in,'language',['','nl','en','de','fr','it','es','pl','sv','tr','ar','ja','cs','sk','hu','ro','da','fi','pt']),
        'currency'=>hm42_choice($in,'currency',['','EUR','GBP','USD','CAD','AUD','CHF','PLN','SEK','CZK','DKK','NOK','TRY','AED','SAR','EGP','INR','SGD','JPY','HUF','RON']),
    ];
    if(!is_string($in['country']??null)||!preg_match('/\A(?:[A-Z]{2})?\z/',$in['country']))throw new InvalidArgumentException('Gebruik een landcode van twee letters.');
    $out['country']=$in['country'];
    if($group==='feeds'){
        $out['format']=hm42_choice($in,'format',['','xml','csv','tsv','api']);
        $out['availability']=hm42_choice($in,'availability',['','all','available']);
    }else{
        $out['fulfilment']=hm42_choice($in,'fulfilment',in_array($group,['amazon_eu','amazon_other'],true)?['','own','fba','both']:['','own','partner']);
        foreach(['buffer'=>99999,'handling'=>90] as $k=>$max){
            $v=$in[$k]??null;
            if($v!==null&&(!is_int($v)||$v<0||$v>$max))throw new InvalidArgumentException('Controleer de aantallen en termijn.');
            $out[$k]=$v;
        }
    }
    if(array_diff_key($in,$out))throw new InvalidArgumentException('Onbekende instelling.');
    return $out;
}
try{
    $user=hm42_admin();
    require_once dirname(__DIR__).'/portal-catalog.php';
    $method=$_SERVER['REQUEST_METHOD']??'';
    if(!in_array($method,['GET','POST'],true))portalReply53(['error'=>'Ongeldige aanvraag.'],405);
    $root=fv_private_dir();
    $post=$method==='POST'?portalPost53('mijn.finalvit.com',8192):null;
    $all=fv_cat_channels($root);
    $groups=[];
    foreach(['amazon_eu','amazon_other','marketplaces','feeds'] as $g)$groups[$g]=$all[$g]??[];
    $groups['marketplaces']=array_merge($groups['marketplaces'],$all['registered_marketplaces']??[],$all['other']??[]);
    $websites=hm42_own();
    if($post!==null&&($post['op']??'')==='create'){
        $domain=strtolower(trim(is_string($post['domain']??null)?$post['domain']:''));
        $name=trim(is_string($post['name']??null)?$post['name']:'');
        if(in_array($domain,hm42_reserved(),true)||isset($websites[$domain]))throw new InvalidArgumentException('Dit domein bestaat al of is gereserveerd.');
        if(preg_match('/[<>]/',$name)||count($post)!==3)throw new InvalidArgumentException('Controleer de naam van de website.');
        fv_channels_add($root,$user,['domain'=>$domain,'name'=>$name,'type'=>'own_shop']);
        $websites=hm42_own();
    }
    $file=$root.'/holomed-channel-settings-v1.json';
    if(($post['op']??'')==='save'){
        $group=$post['group']??null;$id=$post['id']??null;
        $valid=is_string($group)&&is_string($id)&&($group==='websites'?
            ($id==='new.finalvit.com'||isset($websites[$id])):
            in_array($id,array_column($groups[$group]??[],'id'),true));
        if(!$valid||!is_array($post['settings']??null)||!is_int($post['version']??null)||count($post)!==5)throw new InvalidArgumentException('Controleer het gekozen kanaal.');
        $data=hm42_preferences($post['settings'],$group);
        if(is_link($file.'.lock'))throw new RuntimeException();
        $guard=fopen($file.'.lock','c+b');
        if(!$guard||!flock($guard,LOCK_EX))throw new RuntimeException();
        try{
            $state=hm42_state($file);
            if($state['version']!==$post['version'])throw new DomainException();
            $state['settings'][$group.':'.$id]=$data;
            $state['version']++;
            $tmp=tempnam($root,'.channel-');
            if(!$tmp||dirname($tmp)!==$root)throw new RuntimeException();
            try{
                $bytes=json_encode($state,JSON_THROW_ON_ERROR);
                if(!chmod($tmp,0600)||file_put_contents($tmp,$bytes)!==strlen($bytes)||!rename($tmp,$file))throw new RuntimeException();
            }finally{if(is_file($tmp))@unlink($tmp);}
        }finally{flock($guard,LOCK_UN);fclose($guard);}
    }else{
        if($post!==null&&($post['op']??null)!=='create')throw new InvalidArgumentException('Onbekende opdracht.');
        $state=hm42_state($file);
    }
    $sites=[];
    foreach($websites as $domain=>$name)$sites[]=['id'=>$domain,'name'=>$name,'domain'=>$domain];
    portalReply53(['version'=>$state['version'],'settings'=>(object)$state['settings'],'groups'=>$groups,'websites'=>$sites,'csrf'=>fv_form_token()]);
}catch(InvalidArgumentException $e){portalReply53(['error'=>$e->getMessage()],400);}
catch(DomainException $e){portalReply53(['error'=>'Gewijzigd in een ander venster. Laad de instellingen opnieuw.'],409);}
catch(Throwable $e){portalReply53(['error'=>'Kanaalinstellingen zijn tijdelijk niet beschikbaar.'],503);}

