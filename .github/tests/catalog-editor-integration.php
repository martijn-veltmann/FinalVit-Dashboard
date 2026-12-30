<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('GITHUB_ACTIONS')!=='true')exit(1);
require_once __DIR__.'/../../portal-catalog-editor.php';
require_once __DIR__.'/catalog-editor-permissions.php';

function test_catalog_editor(PDO $db,array $admin):void{
    verify($db===fv_db()&&!$db->inTransaction()&&$db->query('SELECT DATABASE()')->fetchColumn()==='finalvit_test',
        'Use the disposable auth fixture only');
    // No application code migrates, assigns or elevates an existing user.
    $db->exec("ALTER TABLE fv_users MODIFY role ENUM('admin','member','catalog_editor') NOT NULL DEFAULT 'member'");
    $db->exec("CREATE TABLE fv_catalog_editor_grants (
        user_id BIGINT UNSIGNED PRIMARY KEY,
        organization_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        expires_at BIGINT UNSIGNED NOT NULL,
        FOREIGN KEY(user_id) REFERENCES fv_users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    $oldCookies=$_COOKIE;$oldHttps=$_SERVER['HTTPS']??'off';
    $native=getenv('HOLOMED_NATIVE_DRAFTS');$editor=getenv('HOLOMED_CATALOG_EDITOR');
    $_SERVER['HTTPS']='on';
    $actors=[];
    // The full-import test prepared these synthetic rows. Only the first has
    // explicit evidence that it is both visible and published.
    $db->exec("UPDATE fv_catalog_records SET payload=JSON_SET(payload,'$.status','publish') WHERE source_id=993000");
    $db->exec("UPDATE fv_catalog_records SET payload=JSON_SET(payload,'$.status','private') WHERE source_id=993001");
    $db->exec("UPDATE fv_catalog_records SET payload=JSON_SET(payload,'$.status','publish','$.catalog_visibility','hidden') WHERE source_id=993002");
    $pass=bin2hex(random_bytes(24));
    for($i=0;$i<2;$i++){
        $email='editor'.$i.'@fixture.invalid';
        fv_cat_query($db,"INSERT INTO fv_users(name,email,password_hash,role) VALUES('Synthetic editor',?,?,'catalog_editor')",
            [$email,fv_password($pass)]);
        $uid=(int)$db->lastInsertId();
        $actors[]=['id'=>$uid,'role'=>'catalog_editor','must_change'=>0];
        fv_cat_query($db,"INSERT INTO fv_catalog_editor_grants VALUES(?,'holomed',?)",[$uid,time()+1800]);
    }
    try{
        $token=bin2hex(random_bytes(32));
        $_COOKIE=['__Host-fv_session'=>$token];
        fv_cat_query($db,'INSERT INTO fv_sessions VALUES(?,?,?,?)',
            [fv_session_key($token,'catalog_editor'),$actors[0]['id'],time()+1800,time()]);
        putenv('HOLOMED_CATALOG_EDITOR=0');putenv('HOLOMED_NATIVE_DRAFTS=1');
        verify(fv_user()===null&&fv_editor_user()===null&&fv_auth_status()===401,'Role cannot fall back to general portal');
        putenv('HOLOMED_CATALOG_EDITOR=1');
        test_editor_permissions($db,$actors[0],$actors[1],$admin);
        test_editor_http($db,$actors,$pass);
    }finally{
        $_COOKIE=$oldCookies;$_SERVER['HTTPS']=$oldHttps;
        foreach(['HOLOMED_NATIVE_DRAFTS'=>$native,'HOLOMED_CATALOG_EDITOR'=>$editor] as $k=>$v)
            putenv($v===false?$k:$k.'='.$v);
    }
}

function test_editor_http(PDO $db,array $actors,string $pass):void{
    $root=realpath(__DIR__.'/../..');
    $port=random_int(24000,49000);
    $server=proc_open([PHP_BINARY,'-d','display_errors=0','-d','allow_url_fopen=0',
        '-d','disable_functions=curl_exec,curl_multi_exec,fsockopen,stream_socket_client,mail',
        '-S','127.0.0.1:'.$port,'-t',$root,__DIR__.'/catalog-editor-router.php'],
        [['file','/dev/null','r'],['file','/dev/null','a'],['file','/dev/null','a']],$pipes,$root,
        ['CI'=>'true','HOLOMED_NATIVE_DRAFTS'=>'1','HOLOMED_CATALOG_EDITOR'=>'1']);
    verify(is_resource($server),'Local editor test server started');
    try{
        for($i=0;$i<60;$i++){
            $sock=@fsockopen('127.0.0.1',$port,$errno,$errstr,0.2);
            if($sock){fclose($sock);break;}
            usleep(50000);
        }
        verify($sock!==false&&proc_get_status($server)['running'],'Isolated loopback fixture ready');
        $cookies=[];
        $http=static function(string $path,int $expected,?array $input=null,string $mode='json')use(&$cookies,$port):string{
            $headers=['Host: editor.invalid','Connection: close'];
            foreach($cookies as $name=>$value)$parts[]=$name.'='.$value;
            if(isset($parts))$headers[]='Cookie: '.implode('; ',$parts);
            $opt=['method'=>$input===null?'GET':'POST','follow_location'=>0,'ignore_errors'=>true,'timeout'=>8];
            if($input!==null){
                $headers[]='Origin: https://'.($mode==='wrong-origin'?'elsewhere.invalid':'editor.invalid');
                if($mode==='form'){
                    $headers[]='Content-Type: application/x-www-form-urlencoded';
                    $opt['content']=http_build_query($input);
                }else{
                    $headers[]='Content-Type: application/json';
                    if($mode!=='missing-header')$headers[]='X-Holomed-Request: catalog-v1';
                    $opt['content']=fv_cat_json($input);
                }
            }
            $opt['header']=implode("\r\n",$headers);
            $body=file_get_contents('http://127.0.0.1:'.$port.'/'.$path,false,stream_context_create(['http'=>$opt]));
            $response=$http_response_header??[];
            $status=(int)explode(' ',$response[0]??'HTTP 0')[1];
            verify(is_string($body)&&$status===$expected,$path.' expected '.$expected.', got '.$status);
            foreach($response as $line){
                if(preg_match('/^Set-Cookie: (__Host-fv_[a-z]+)=([^;]*)/i',$line,$m))$cookies[$m[1]]=$m[2];
                if(str_starts_with($line,'Location: '))$body=substr($line,10);
            }
            return $body;
        };
        $api='catalog-editor-api.php';
        $http($api,403);
        $http('login.php',200);
        $landing=$http('login.php',303,['email'=>'editor0@fixture.invalid','password'=>$pass,
            'csrf'=>$cookies['__Host-fv_form'],'remember'=>'1'],'form');
        verify($landing==='account.php?continue=1'&&$http($landing,303)==='catalog-editor.php','Restricted login goes to product entry');
        $key=fv_session_key($cookies['__Host-fv_session'],'catalog_editor');
        verify((int)fv_cat_query($db,'SELECT expires_at-created_at FROM fv_sessions WHERE token_hash=?',[$key])->fetchColumn()<=43200,
            'Restricted session ignores remember-me');
        verify(str_contains($http('catalog-editor.php',200),'id="grid"'),'Employee page rendered');
        $account=$http('account.php',200);
        verify(str_contains($account,'catalog-editor.php')&&!str_contains($account,'value="archive"'),'Personal account only');
        foreach(['auth-status.php','orders.php','catalog.php','catalog.php?lookup=test','inventory.php?mapping=1',
            'connections.php','settings-admin.php?section=users','settings-admin.php?section=archive','preferences.php',
            'sales-channels.php','media.php?asset=fixture','snapshot.php','roadmap.php'] as $path)$http($path,401);
        $http('finalvit-workspace.php',401);
        $http('finalvit-workspace.php',401,['action'=>'edit']);
        $http('notifications.php',405);
        foreach(['catalog.php','orders.php','inventory.php','media.php','notifications.php','settings-admin.php?section=users'] as $path)
            $http($path,401,['action'=>'save']);
        $list=fv_cat_decode($http($api,200));
        verify($list['can_native_create']&&!$list['can_edit']&&!$list['can_import']&&!$list['groups']&&!$list['trash'],'No privileged affordances');
        $imported='woo-p-993000';
        foreach([993001,993002,993003] as $hidden){
            $http($api.'?id=woo-p-'.$hidden,403);
            verify(fv_cat_decode($http($api.'?lookup=FIXTURE-'.$hidden,200))['lookup']['total']===0,
                'Private, hidden and unknown status articles stay out of search and totals');
        }
        $detail=fv_cat_decode($http($api.'?id='.$imported,200))['detail'];
        verify(!isset($detail['native_draft'])&&$detail['records']===[]&&$detail['channels']===[]&&
            !array_diff(array_keys($detail['product']),['id','name','brand','flags','unit_count'])&&
            !array_diff(array_keys($detail['units'][0]),['id','attributes','content','sku','gtin']),'Imported detail excludes source, channels, media, price and inventory data');
        foreach(['FIXTURE-993000','00000000993000'] as $query){
            $found=fv_cat_decode($http($api.'?lookup='.$query,200))['lookup'];
            verify($found['total']===1&&$found['rows'][0]['id']===$imported,'Active imported article lookup');
        }
        $http($api.'?id='.$imported.'&locale=nl',400);
        $http($api.'?account=override',400);
        $new=['action'=>'native_draft_create','product'=>['name'=>'Private trial item','form'=>'single','request_id'=>bin2hex(random_bytes(16))]];
        $http($api,403,$new,'wrong-origin');
        $http($api,403,$new,'missing-header');
        $http($api,400,$new+['role'=>'admin']);
        $http($api,400,['action'=>$new['action'],'product'=>$new['product']+['price'=>1]]);
        $saved=fv_cat_decode($http($api,201,$new))['native_draft'];$id=$saved['product_id'];
        verify(fv_cat_decode($http($api,201,$new))['native_draft']===$saved,'Same creation returns same article');
        $own=fv_cat_decode($http($api.'?id='.$id,200))['detail'];
        verify($own['native_draft']['can_edit']&&!isset($own['native_draft']['created_by']),'Own draft only');
        $edit=['action'=>'native_draft_update','id'=>$id,'name'=>'Restricted HTTP sample','revision'=>$saved['revision'],
            'basics'=>['brand'=>null,'product_type'=>'gel','net_content'=>['value'=>'30','unit'=>'ml']]];
        $changed=fv_cat_decode($http($api,200,$edit))['native_draft'];
        verify($changed['revision']!==$saved['revision'],'New revision persisted');
        $http($api,409,$edit);
        $edit['revision']=$changed['revision'];
        $http($api,400,$edit+['created_by'=>$actors[0]['id']]);
        $http($api,403,array_replace($edit,['id'=>$imported]));
        foreach(['import_start','import_step','plan','text_save','text_suggest','stock','availability','trash','restore',
            'native_draft_rename','mapping_save','apply','publish'] as $action)$http($api,403,['action'=>$action,'id'=>$id]);
        $second=bin2hex(random_bytes(32));
        fv_cat_query($db,'INSERT INTO fv_sessions VALUES(?,?,?,?)',[fv_session_key($second,'catalog_editor'),$actors[1]['id'],time()+600,time()]);
        $original=$cookies;
        $cookies['__Host-fv_session']=$second;
        verify(!str_contains($http($api,200),$id)&&fv_cat_decode($http($api.'?lookup=Restricted',200))['lookup']['total']===0,
            'Second editor cannot list or discover first editor draft');
        verify($http($api.'?id='.$id,403)===$http($api.'?id=absent',403),'Hidden and absent have the same response');
        $http($api,403,$edit);
        $cookies=$original;
        $current=fv_cat_decode($http($api.'?id='.$id,200))['detail']['native_draft'];
        verify($current['revision']===$changed['revision']&&$current['spec']['net_content']['value']==='30','Rejected requests leave accepted revision intact');
        $revoke=static fn(int $t)=>fv_cat_query($db,'UPDATE fv_catalog_editor_grants SET expires_at=? WHERE user_id=?',[$t,$actors[0]['id']]);
        $revoke(1);
        $http($api,403);$http($api,403,$edit);$http('catalog-editor.php',403);$http('orders.php',401);
        $revoke(time()+300);
        $http('account.php',303,['action'=>'logout','csrf'=>$cookies['__Host-fv_form']],'form');
        $cookies=$original;
        $http($api,403);$http('orders.php',401);
        echo "T13 isolated HTTP login, lookup, draft round trip, forbidden routes, revocation and logout verified\n";
        require_once __DIR__.'/catalog-editor-browser.php';
        test_editor_browser($db,$port);
    }finally{
        proc_terminate($server);proc_close($server);
    }
}
