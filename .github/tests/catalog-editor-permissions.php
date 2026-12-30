<?php
declare(strict_types=1);
// Isolated MariaDB tests. T13 and AS-01 share the native master lock holder.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);

// Independent lock holder. No credentials or session tokens in the command line.
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    if(getenv('GITHUB_ACTIONS')!=='true'||($argv[1]??'')!=='--hold-master'||!preg_match('/^native-[a-f0-9]{32}$/D',$argv[2]??''))exit(1);
    require_once __DIR__.'/../../portal-auth.php';
    $_SERVER['DOCUMENT_ROOT']=realpath(__DIR__.'/../..');
    $db=fv_db();
    if($db->query('SELECT DATABASE()')->fetchColumn()!=='finalvit_test')exit(1);
    $db->exec('SET SESSION innodb_lock_wait_timeout=3');
    $db->beginTransaction();
    try{
        $lock=$db->prepare('SELECT id FROM fv_catalog_master WHERE id=? FOR UPDATE');
        $lock->execute([$argv[2]]);
        if($lock->fetchColumn()!==$argv[2])throw new RuntimeException('Missing fixture master');
        fwrite(STDOUT,'L');
        // The same database user can see its own statements without PROCESS privileges.
        $waiting=$db->prepare("SELECT UNIX_TIMESTAMP() FROM information_schema.PROCESSLIST
            WHERE ID=? AND INFO LIKE '%fv_catalog_master%FOR UPDATE%' AND TIME_MS>=10");
        $seen=false;$released=false;
        for($i=0;$i<300;$i++){
            usleep(20000);
            $waiting->execute([(int)$argv[3]]);
            $now=$waiting->fetchColumn();
            if($now===false)continue;
            if((int)$now<(int)$argv[4])$seen=true;
            else{$released=$seen;break;}
        }
    }finally{$db->rollBack();}
    exit($released?0:1);
}

function test_expiry_while_master_locked(PDO $db,string $id,callable $prepare,callable $during):void{
    verify(getenv('GITHUB_ACTIONS')==='true','Run lock fixture only in GitHub Actions');
    verify(!$db->inTransaction()&&$db->query('SELECT DATABASE()')->fetchColumn()==='finalvit_test'
        &&preg_match('/^native-[a-f0-9]{32}$/D',$id)===1,'Use a native master in the disposable database');
    [$connection,$deadline,$timeout]=$db->query('SELECT CONNECTION_ID(),UNIX_TIMESTAMP()+4,@@innodb_lock_wait_timeout')->fetch(PDO::FETCH_NUM);
    $child=null;
    try{
        $db->exec('SET SESSION innodb_lock_wait_timeout=9');
        $prepare((int)$deadline);
        $child=proc_open([PHP_BINARY,__FILE__,'--hold-master',$id,(string)$connection,(string)$deadline],
            [['file','/dev/null','r'],['pipe','w'],['file','/dev/null','a']],$pipes,null,['CI'=>'true','GITHUB_ACTIONS'=>'true']);
        verify(is_resource($child),'Started independent master lock holder');
        $read=[$pipes[1]];$write=$except=null;
        verify(stream_select($read,$write,$except,5)===1&&fread($pipes[1],1)==='L','Fixture master locked');
        $during();
        verify(proc_close($child)===0,'Caller waited on the locked master both before and after expiry');
    }finally{
        if(is_resource($child)){proc_terminate($child);proc_close($child);}
        if($db->inTransaction())$db->rollBack();
        $db->exec('SET SESSION innodb_lock_wait_timeout='.(int)$timeout);
    }
}

function test_editor_expiry_during_wait(PDO $db,int $uid,int $expiry,string $id,callable $attempt,callable $reject):void{
    $set=static fn($t)=>fv_cat_query($db,'UPDATE fv_catalog_editor_grants SET expires_at=? WHERE user_id=?',[$t,$uid]);
    $changed=false;
    try{
        test_expiry_while_master_locked($db,$id,
            static function(int $deadline)use($set,&$changed):void{$set($deadline);$changed=true;},
            static fn()=>$reject('Grant expired while waiting for master lock',$attempt));
        echo "T13 expired permission during a confirmed product lock wait rolled back the late edit\n";
    }finally{if($changed)$set($expiry);}
}

function test_editor_permissions(PDO $db,array $actor,array $other,array $admin):void{
    $uid=(int)$actor['id'];$cookie=fv_token();
    verify($db===fv_db()&&!$db->inTransaction()&&$db->query('SELECT DATABASE()')->fetchColumn()==='finalvit_test'
        &&$cookie!==null&&$actor['role']==='catalog_editor'
        &&$other['role']==='catalog_editor'&&$admin['role']==='admin'
        &&count(array_unique([$uid,$other['id'],$admin['id']]))===3,'Three distinct CI actors');
    $key=fv_session_key($cookie,'catalog_editor');
    $session=fv_cat_query($db,'SELECT expires_at,created_at FROM fv_sessions WHERE user_id=? AND token_hash=?',[$uid,$key])->fetch(PDO::FETCH_ASSOC);
    $expiry=fv_cat_query($db,"SELECT expires_at FROM fv_catalog_editor_grants WHERE user_id=? AND organization_id='holomed'",[$uid])->fetchColumn();
    verify($session&&(int)$expiry>time()&&(int)(fv_editor_user()['id']??0)===$uid&&fv_user()===null,'Editor session only');
    $state=static function()use($db):array{
        $rows=[];
        foreach(['master','units','identity_owners','native_drafts','native_unit_selectors','native_history',
            'plans','records','stock','lifecycle','lifecycle_history','editor_grants'] as $table){
            $rows[$table]=$db->query("SELECT * FROM fv_catalog_$table ORDER BY 1,2")->fetchAll(PDO::FETCH_NUM);
        }
        return $rows;
    };
    $reject=static function(string $case,callable $attempt,string $code='editor_denied')use($db,$state):void{
        $before=$state();
        try{$attempt();throw new LogicException('Unexpected editor success: '.$case);}
        catch(RuntimeException|InvalidArgumentException $e){
            verify($e->getMessage()===$code&&($code!=='editor_denied'||$e instanceof RuntimeException),$case.' expected '.$code);
        }
        verify(!$db->inTransaction()&&$state()===$before,$case.' preserves committed rows and history');
    };

    $tag='T13 fixture '.bin2hex(random_bytes(6));
    $input=['name'=>$tag.' single','form'=>'single','request_id'=>bin2hex(random_bytes(16))];
    $retry=static fn()=>fv_cat_native_draft_create($db,$actor,$input);
    $single=$retry();$id=$single['product_id'];$unit=$single['unit_ids'][0];
    $before=$state();
    verify($retry()===$single&&$state()===$before&&count($single['unit_ids'])===1&&fv_cat_plans($db,$id)===[],'Idempotent local draft');
    $reject('Different payload with same token',static fn()=>fv_cat_native_draft_create($db,$actor,
        array_replace($input,['name'=>$tag.' changed'])),'native_idempotency_conflict');

    // The same request token belongs to independent creators. Use a real second session.
    $token=bin2hex(random_bytes(32));$otherKey=fv_session_key($token,'catalog_editor');
    fv_cat_query($db,'INSERT INTO fv_sessions(token_hash,user_id,expires_at,created_at) VALUES(?,?,?,?)',[$otherKey,$other['id'],time()+300,time()]);
    try{
        $_COOKIE['__Host-fv_session']=$token;
        $second=fv_editor_user();
        verify((int)($second['id']??0)===(int)$other['id'],'Second editor is authenticated');
        $foreign=fv_cat_native_draft_create($db,$second,array_replace($input,['name'=>$tag.' other']));
        $reject('First actor with second session',$retry);
    }finally{
        $_COOKIE['__Host-fv_session']=$cookie;
        fv_cat_query($db,'DELETE FROM fv_sessions WHERE user_id=? AND token_hash=?',[$other['id'],$otherKey]);
    }
    $managed=fv_cat_native_draft_create($db,$admin,array_replace($input,['name'=>$tag.' admin']));
    verify(count(array_unique([$id,$foreign['product_id'],$managed['product_id']]))===3,'Request identity follows original creator');
    $edit=static fn(array $draft,string $suffix=' edit')=>fv_cat_native_draft_update($db,$actor,$draft['product_id'],$tag.$suffix,$draft['revision'],null);
    $reject('Other editor draft',static fn()=>$edit($foreign));
    $reject('Administrator draft',static fn()=>$edit($managed));
    $review=fv_cat_native_draft_update($db,$admin,$id,$tag.' reviewed',$single['revision'],null);
    $authors=fv_cat_query($db,'SELECT created_by,updated_by FROM fv_catalog_native_drafts WHERE product_id=?',[$id])->fetch(PDO::FETCH_NUM);
    verify(array_map('intval',$authors)===[$uid,(int)$admin['id']],'Original creator differs from last editor');
    $reject('Owner submits stale revision',static fn()=>$edit($single),'catalog_native_conflict');
    $accepted=$edit($review);
    $history=fv_cat_query($db,'SELECT changed_by FROM fv_catalog_native_history WHERE product_id=? ORDER BY id',[$id])->fetchAll(PDO::FETCH_COLUMN);
    verify(array_map('intval',$history)===[(int)$admin['id'],$uid]&&$retry()===array_replace($single,['revision'=>$accepted['revision']]),
        'Administrator edit retains the creator, revision and retry identity');

    $family=fv_cat_native_draft_create($db,$actor,['name'=>$tag.' variants','form'=>'variants','request_id'=>bin2hex(random_bytes(16)),
        'axes'=>[['key'=>'size','label'=>'Size','options'=>[['key'=>'a','label'=>'Small'],['key'=>'b','label'=>'Large']]]],
        'variations'=>[['size'=>'a'],['size'=>'b']]]);
    $change=static fn(string $target)=>fv_cat_native_draft_update($db,$actor,$family['product_id'],$tag.' sized',$family['revision'],
        ['product_type'=>null,'brand'=>null,'net_content'=>null],[['unit_id'=>$target,'mode'=>'provided','net_content'=>['value'=>'35','unit'=>'ml']]]);
    $reject('Unit belongs to a different product',static fn()=>$change($foreign['unit_ids'][0]),'native_unit_changes');
    $change($family['unit_ids'][1]);
    $detail=fv_cat_native_detail($db,$family['product_id'],fv_cat_detail($db,$family['product_id']));
    $contents=array_column($detail['units'],'content','id');
    verify(count($contents)===2&&$contents[$family['unit_ids'][0]]['mode']==='inherited'
        &&$contents[$family['unit_ids'][1]]===['mode'=>'provided','net_content'=>['value'=>'35','unit'=>'ml']],'Only the chosen unit changed');

    $blocked=static function(string $case)use($reject,$edit,$accepted,$retry):void{
        $reject($case.' edit',static fn()=>$edit($accepted,' blocked'));
        $reject($case.' retry',$retry);
    };
    // A previous denial must not be the reason the next, independent example fails.
    $restored=static fn()=>verify((int)(fv_editor_user()['id']??0)===$uid&&$retry()['revision']===$accepted['revision'],
        'Original editor access and draft revision restored');
    test_editor_expiry_during_wait($db,$uid,(int)$expiry,$id,static fn()=>$edit($accepted,' late'),$reject);
    $restored();
    $life=static fn(string $action,string $revision,array $fields=[])=>fv_cat_lifecycle_change($db,$admin,
        ['id'=>$id,'action'=>$action,'confirmed'=>true,'revision'=>$revision]+$fields);
    $inactive=$life('availability',fv_cat_detail($db,$id)['product']['lifecycle_revision'],['state'=>'inactive','inactive_mode'=>'temporary']);
    try{$blocked('Inactive');}finally{$active=$life('availability',$inactive['revision'],['state'=>'active']);}
    $restored();
    $trash=$life('trash',$active['revision']);
    try{$blocked('Trashed');}finally{$life('restore',$trash['revision']);}
    $restored();
    $registry=['finalvit'=>['type'=>'sales']];
    fv_cat_save_plan($db,$admin,$id,['finalvit'],$registry);
    try{$blocked('Assigned channel');}finally{fv_cat_save_plan($db,$admin,$id,[],$registry);}
    $restored();
    fv_cat_query($db,"INSERT INTO fv_catalog_records(source_id,product_id,unit_id,locale,kind,payload,active,observed_at)
        VALUES(997313,?,?,'en','product',?,1,?)",[$id,$unit,fv_cat_json(['id'=>997313,'type'=>'simple']),fv_cat_now()]);
    try{$blocked('Woo source');}finally{fv_cat_query($db,'DELETE FROM fv_catalog_records WHERE product_id=? AND source_id=997313',[$id]);}
    $restored();
    fv_cat_query($db,'INSERT INTO fv_catalog_stock(unit_id,quantity,updated_at,updated_by) VALUES(?,0,?,?)',[$unit,fv_cat_now(),$admin['id']]);
    try{$blocked('Recorded zero stock');}finally{fv_cat_query($db,'DELETE FROM fv_catalog_stock WHERE unit_id=?',[$unit]);}
    $restored();

    // Keep using the previously authenticated actor, even after the underlying permission changes.
    $revoked=static function(string $case)use($db,$actor,$tag,$reject,$blocked):void{
        verify(fv_editor_user()===null&&fv_user()===null&&fv_auth_status()===401,$case.' grants neither editor nor general portal access');
        $blocked($case);
        $reject($case.' create',static fn()=>fv_cat_native_draft_create($db,$actor,
            ['name'=>$tag.' denied','form'=>'single','request_id'=>bin2hex(random_bytes(16))]));
    };
    foreach(['HOLOMED_NATIVE_DRAFTS','HOLOMED_CATALOG_EDITOR'] as $flag){
        $original=getenv($flag);
        verify($original==='1','Both CI flags enabled');
        try{putenv($flag.'=0');$revoked($flag);}finally{putenv($flag.'='.$original);}
        $restored();
    }
    foreach([
        ['fv_users','role','member','catalog_editor'],['fv_users','active',0,1],['fv_users','must_change',1,0],
        ['fv_catalog_editor_grants','organization_id','fixture','holomed'],['fv_catalog_editor_grants','expires_at',1,$expiry]
    ] as [$table,$column,$bad,$good]){
        $where=$table==='fv_users'?'id':'user_id';
        $set=static fn($value)=>fv_cat_query($db,"UPDATE $table SET $column=? WHERE $where=?",[$value,$uid])->rowCount();
        verify($set($bad)===1,'Changed one fixture '.$column);
        try{$revoked($column);}finally{verify($set($good)===1,'Restored '.$column);}
        $restored();
    }
    verify(fv_cat_query($db,'UPDATE fv_sessions SET expires_at=1 WHERE user_id=? AND token_hash=?',[$uid,$key])->rowCount()===1,'Expire only the fixture session');
    try{$revoked('Session expired');}finally{
        fv_cat_query($db,'UPDATE fv_sessions SET expires_at=? WHERE user_id=? AND token_hash=?',[$session['expires_at'],$uid,$key]);
    }
    $restored();
    verify(fv_cat_query($db,'DELETE FROM fv_sessions WHERE user_id=? AND token_hash=?',[$uid,$key])->rowCount()===1,'Revoke only the fixture session');
    try{$revoked('Session removed');}finally{
        fv_cat_query($db,'INSERT INTO fv_sessions(token_hash,user_id,expires_at,created_at) VALUES(?,?,?,?)',[$key,$uid,$session['expires_at'],$session['created_at']]);
    }
    $restored();

    $peer=fv_db_open(json_decode((string)file_get_contents(fv_auth_file()),true,8,JSON_THROW_ON_ERROR));
    verify($peer->query('SELECT CONNECTION_ID()')->fetchColumn()!==$db->query('SELECT CONNECTION_ID()')->fetchColumn()
        &&$peer->query('SELECT DATABASE()')->fetchColumn()===$db->query('SELECT DATABASE()')->fetchColumn(),'Independent CI sessions');
    $peer->exec('SET SESSION innodb_lock_wait_timeout=1');
    $revoke=static fn()=>fv_cat_query($peer,"DELETE FROM fv_catalog_editor_grants WHERE user_id=? AND organization_id='holomed'",[$uid])->rowCount();
    $removed=0;
    try{
        $db->beginTransaction();
        try{
            fv_editor_require_write($db,$actor);
            try{$removed=$revoke();throw new LogicException('Grant changed while write permission was locked');}
            catch(PDOException $e){verify((int)($e->errorInfo[1]??0)===1205&&$db->inTransaction(),'Grant lock blocked the second session');}
        }finally{if($db->inTransaction())$db->rollBack();}
        $removed=$revoke();
        verify($removed===1,'Same permission change succeeds after release');
        $revoked('Grant deleted by second session');
    }finally{
        if($removed)fv_cat_query($peer,"INSERT INTO fv_catalog_editor_grants(user_id,organization_id,expires_at) VALUES(?,'holomed',?)",[$uid,$expiry]);
    }
    $restored();
    echo "T13 editor ownership, scope, session, expiry and concurrent revocation verified\n";
}
