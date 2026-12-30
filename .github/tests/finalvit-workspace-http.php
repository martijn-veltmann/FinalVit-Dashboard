<?php
declare(strict_types=1);
// Only inside the disposable Actions job. No network except the loopback test server.
// The simulated portal name is a header, never a DNS destination.
if (PHP_SAPI==='cli-server') {
    if (getenv('FV_LOOPBACK_TEST')!=='1' || ($_SERVER['REMOTE_ADDR']??'')!=='127.0.0.1'
        || ($_SERVER['HTTP_HOST']??'')!=='portal.holomed.nl'
        || !in_array($_SERVER['REQUEST_URI']??'', ['/auth-status.php','/finalvit-workspace.php'],true)) {
        http_response_code(404);exit;
    }
    $_SERVER['HTTPS']='on';
    require __DIR__.'/../..'.$_SERVER['REQUEST_URI'];
    exit;
}
if (PHP_SAPI!=='cli' || getenv('GITHUB_ACTIONS')!=='true' || getenv('CI')!=='true') exit(1);

function test_workspace_http(PDO $db,array $cfg,string $draftId,array $edit):void {
    $root=realpath(__DIR__.'/../..');
    $dir=dirname($root).'/private-finalvit-dashboard';
    if ($db->query('SELECT DATABASE()')->fetchColumn()!=='fv_workspace_test' ||
        is_link($dir) || file_exists($dir) || !mkdir($dir,0700)) throw new RuntimeException('CI fixture required');
    $port=random_int(24000,49000);
    $token=bin2hex(random_bytes(32));
    $server=null;
    try {
        $cfg['portal']='portal.holomed.nl';
        $config=$dir.'/finalvit-workspace.json';
        file_put_contents($dir.'/management-db.json',fv_cat_json([
            'database'=>'fv_workspace_test','user'=>'fv_workspace_test','password'=>'fixture-db-password'
        ]));
        file_put_contents($config,fv_cat_json($cfg));
        fv_cat_query($db,'INSERT INTO fv_sessions(token_hash,user_id,expires_at,created_at) VALUES(?,1,?,?)',
            [fv_session_key($token,'admin'),time()+120,time()]);
        $server=proc_open([PHP_BINARY,'-d','display_errors=0','-d','allow_url_fopen=0',
            '-d','disable_functions=curl_exec,curl_multi_exec,fsockopen,stream_socket_client,mail',
            '-S','127.0.0.1:'.$port,'-t',$root,__FILE__],
            [['file','/dev/null','r'],['file','/dev/null','a'],['file','/dev/null','a']],$pipes,$root,['FV_LOOPBACK_TEST'=>'1']);
        if (!is_resource($server)) throw new RuntimeException('Local server failed');
        for ($i=0;$i<60;$i++) {
            $socket=@fsockopen('127.0.0.1',$port,$errno,$errstr,0.2);
            if ($socket) { fclose($socket);break; }
            usleep(50000);
        }
        if (!$socket || !proc_get_status($server)['running']) throw new RuntimeException('Local server not ready');
        $csrf='';
        $request=static function(int $expected,string $step,?array $input=null,bool $auth=false)use($port,$token,&$csrf):array{
            $headers=['Host: portal.holomed.nl','Connection: close',
                'Cookie: __Host-fv_session='.$token.($csrf!==''?'; __Host-fv_form='.$csrf:'')];
            $opt=['method'=>$input===null?'GET':'POST','ignore_errors'=>true,'follow_location'=>0,'timeout'=>6];
            if ($input!==null) {
                $headers[]='Origin: https://portal.holomed.nl';
                $headers[]='Content-Type: application/json';
                $headers[]='X-Holomed-CSRF: '.$csrf;
                $opt['content']=fv_cat_json($input);
            }
            $opt['header']=implode("\r\n",$headers);
            $path=$auth?'auth-status.php':'finalvit-workspace.php';
            $body=file_get_contents('http://127.0.0.1:'.$port.'/'.$path,false,stream_context_create(['http'=>$opt]));
            $response=$http_response_header??[];
            $status=(int)explode(' ',$response[0]??'HTTP 0')[1];
            tested(is_string($body)&&$status===$expected,'HTTP '.$step.' ('.$status.')');
            foreach ($response as $line)
                if (preg_match('/^Set-Cookie: __Host-fv_form=([a-f0-9]{64});/i',$line,$m)) $csrf=$m[1];
            return json_decode($body,true,64,JSON_THROW_ON_ERROR);
        };
        $access=$request(200,'portal session',null,true);
        tested(($access['finalvitWorkspace']??false)===true,'explicit access on the future portal host');
        $result=$request(200,'read');
        $rows=array_column($result['products'],null,'id');
        tested($csrf!=='' && $csrf===$result['csrf'] && !isset($rows[$draftId]),'form cookie and internal draft separation');
        $edit['version']=$rows['test-a']['version'];
        $edit['source']=$rows['test-a']['source'];
        $saved=$request(200,'save',$edit);
        tested($saved['version']===$edit['version']+1,'persist exactly one new revision');
        $request(409,'repeated old revision',$edit);
        file_put_contents($config,fv_cat_json(['enabled'=>false]+$cfg));
        $request(403,'withdraw access within the same session');
        $request(403,'no write after withdrawal',$edit);
        $access=$request(200,'remaining portal session',null,true);
        tested(!isset($access['finalvitWorkspace']),'portal no longer advertises revoked workspace');
        fv_end_session($db,$token);
        $request(401,'session ended');
    } finally {
        if (is_resource($server)) {proc_terminate($server);proc_close($server);}
        fv_end_session($db,$token);
        foreach (['management-db.json','finalvit-workspace.json'] as $name)
            if (is_file($dir.'/'.$name)) unlink($dir.'/'.$name);
        rmdir($dir);
    }
}
