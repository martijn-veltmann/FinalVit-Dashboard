<?php
declare(strict_types=1);
// Only portal administrators can see drafts. The active FinalVit CMS has separate storage.
require_once dirname(__DIR__).'/proef-60/portal.php';
require_once dirname(__DIR__).'/portal-auth.php';
require_once dirname(__DIR__).'/portal-channels.php';

function hm42_admin():array {
    if (strtolower($_SERVER['HTTP_HOST']??'')!=='mijn.finalvit.com' ||
        realpath($_SERVER['DOCUMENT_ROOT']??'')!==dirname(__DIR__) || !fv_https()) {
        portalReply53(['error'=>'Geen toegang.'],403);
    }
    fv_headers();
    header('Referrer-Policy: no-referrer');
    $u=fv_user();
    if(!$u||($u['role']??'')!=='admin'||(int)($u['must_change']??1)!==0||(int)($u['id']??0)<1){
        portalReply53(['error'=>'Log in als beheerder van Holomed.'],403);
    }
    return $u;
}

function hm42_own():array {
    $own=['holomed.nl'=>'Holomed','stonemarrow.com'=>'stonemarrow.com','perivia.eu'=>'perivia.eu'];
    foreach(fv_channels_load(fv_private_dir()) as $row){
        if(!str_starts_with($row['id'],'shop-') || $row['type']!=='own_shop')continue;
        $domain=$row['domain'];
        if(!in_array($domain,hm42_reserved(),true))$own[$domain]=$row['name'];
    }
    return $own;
}

function hm42_reserved():array {
    return ['finalvit.com','www.finalvit.com','new.finalvit.com','staging.finalvit.com','mijn.finalvit.com',
        'portal.holomed.nl','levertraan.nl','www.levertraan.nl','holomed.nl','stonemarrow.com','perivia.eu'];
}

function hm42_site(string $id):array {
    try {
        hm42_admin();
        $own=hm42_own();
        if(!isset($own[$id]))portalReply53(['error'=>'Onbekende website.'],403);
        $dir=fv_private_dir().'/cms-'.hash('sha256','website|'.$id);
        if(!is_dir($dir)){
            if(@mkdir($dir,0700)){
                if(!chmod($dir,0700))throw new RuntimeException();
            }elseif(!is_dir($dir))throw new RuntimeException();
        }
        if(is_link($dir)||realpath($dir)!==$dir||(fileperms($dir)&0077)||is_link($dir.'/guard'))throw new RuntimeException();
        return ['dir'=>$dir,'name'=>$own[$id],'domain'=>$id,'id'=>$id];
    }catch(Throwable $e){portalReply53(['error'=>'Websitebeheer niet beschikbaar.'],503);}
}
