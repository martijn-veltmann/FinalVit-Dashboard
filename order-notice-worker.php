<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
ini_set('display_errors','0');umask(0077);$_SERVER['DOCUMENT_ROOT']=__DIR__;
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-notifications.php';
try{
    $db=fv_db();fv_notice_schema($db);
    if(!fv_notice_wants_orders($db)){echo "No order-notification subscribers.\n";exit(0);}
    $r=fv_order_notice_scan($db,fv_private_dir());
    echo 'FinalVit order check: '.$r['status']."\n";
    exit(in_array($r['status'],['error','incomplete','not_connected'],true)?1:0);
}catch(Throwable $e){fwrite(STDERR,"Holomed order notification worker unavailable.\n");exit(1);}
