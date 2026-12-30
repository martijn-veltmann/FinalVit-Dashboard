<?php
declare(strict_types=1);
// Only the disposable CLI test server on loopback. Simulate the TLS boundary
// here, never in the application and never from forwarded request headers.
if(PHP_SAPI!=='cli-server'||getenv('CI')!=='true'||($_SERVER['REMOTE_ADDR']??'')!=='127.0.0.1'
    ||($_SERVER['HTTP_HOST']??'')!=='editor.invalid'){
    http_response_code(403);exit;
}
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
$allow=['login','account','auth-status','catalog-editor','catalog-editor-api','orders','inventory','catalog',
    'connections','settings-admin','preferences','notifications','sales-channels','media','snapshot','roadmap','finalvit-workspace'];
if(!is_string($path)||!preg_match('~^/([a-z-]+)\.php$~D',$path,$m)||!in_array($m[1],$allow,true)){
    http_response_code(404);exit;
}
$_SERVER['HTTPS']='on';
require __DIR__.'/../..'.$path;
