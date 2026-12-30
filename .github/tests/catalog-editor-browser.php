<?php
declare(strict_types=1);
// Only started by the disposable MariaDB integration job.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('GITHUB_ACTIONS')!=='true')exit(1);

function test_editor_saved(PDO $db,array $accounts,array $result):array{
    $state=[];
    foreach($accounts as $suffix=>$uid){
        $ids=$result[$suffix];
        $rows=fv_cat_query($db,'SELECT product_id,updated_by FROM fv_catalog_native_drafts WHERE created_by=?',[$uid])->fetchAll(PDO::FETCH_KEY_PAIR);
        verify(count($rows)===2&&$ids['singleId']!==$ids['familyId'],'Exactly two drafts per browser');
        foreach(['singleId','familyId'] as $key){
            $id=$ids[$key];$family=$key==='familyId';
            verify((int)($rows[$id]??0)===$uid,'Creator and last editor match the browser user');
            $item=fv_cat_native_detail($db,$id,fv_cat_detail($db,$id));
            $draft=$item['native_draft'];$spec=$draft['spec'];
            $name=($family?'Duin Gel ':'Duin Capsules ').$suffix;
            verify($item['product']['name']===$name&&$spec['name']===$name&&($spec['brand']??null)===null
                &&$draft['form']===($family?'variants':'single')&&$draft['product_type']===($family?'gel':'capsules')
                &&$spec['net_content']===($family?['value'=>'190','unit'=>'ml']:['value'=>'100','unit'=>'piece']),
                'Stored name, type, form, brand and quantity match the task');
            verify(!$draft['size_locked']&&fv_cat_plans($db,$id)===[],'No source, inventory, Exact or channel assignments');
            verify(count($item['units'])===($family?3:1),'Stored article count');
            if($family){
                $expected=['Neutraal'=>['inherited','190'],'Kaneel'=>['provided','180'],'Chocolade'=>['provided','175']];
                foreach($item['units'] as $unit){
                    $attribute=$unit['attributes'][0];$label=$attribute['option'];
                    verify($attribute['name']==='Smaak'&&isset($expected[$label]),'Unique flavour on its own article');
                    [$mode,$value]=$expected[$label];unset($expected[$label]);
                    verify($unit['content']===['mode'=>$mode,'net_content'=>['value'=>$value,'unit'=>'ml']],
                        'Each flavour retains its own quantity or follows the standard');
                }
            }
            $history=fv_cat_query($db,'SELECT * FROM fv_catalog_native_history WHERE product_id=? ORDER BY new_revision',[$id])->fetchAll(PDO::FETCH_ASSOC);
            verify(count($history)===($family?2:0),'Each correction is recorded once');
            foreach($history as $change)verify((int)$change['changed_by']===$uid,'Correct editor in history');
            $state[$id]=[$draft,$item['units'],$history];
        }
    }
    return $state;
}

function test_editor_browser(PDO $db,int $port):void{
    verify($db===fv_db()&&!$db->inTransaction()&&fv_editor_enabled($db),'Only run against the disposable editor database');
    $dir=sys_get_temp_dir().'/holomed-t13-'.bin2hex(random_bytes(10));
    verify(mkdir($dir,0700),'Private runner directory');
    $env=['PATH'=>getenv('PATH'),'HOME'=>$dir,'TMPDIR'=>$dir];
    // Match the separate browser job. No install scripts or application credentials.
    $install=proc_open(['timeout','90s','npm','install','--prefix',$dir,'--no-save','--ignore-scripts',
        '--no-audit','--no-fund','playwright-core@1.51.1'],[STDIN,STDOUT,STDERR],$pipes,$dir,$env);
    verify(is_resource($install)&&proc_close($install)===0,'Isolated browser driver installed');
    $env+=['CI'=>'true','GITHUB_ACTIONS'=>'true','NODE_PATH'=>$dir.'/node_modules'];
    $accounts=[];$users=[];
    $source=fv_cat_detail($db,'woo-p-993000');
    $sessions=static fn(int $id)=>(int)fv_cat_query($db,'SELECT COUNT(*) FROM fv_sessions WHERE user_id=?',[$id])->fetchColumn();
    try{
        foreach(['A','B'] as $suffix){
            $email='browser-'.strtolower($suffix).'@fixture.invalid';
            $pass=bin2hex(random_bytes(24));
            fv_cat_query($db,"INSERT INTO fv_users(name,email,password_hash,role) VALUES('Browser fixture',?,?,'catalog_editor')",
                [$email,fv_password($pass)]);
            $accounts[$suffix]=(int)$db->lastInsertId();
            fv_cat_query($db,"INSERT INTO fv_catalog_editor_grants VALUES(?,'holomed',?)",[$accounts[$suffix],time()+600]);
            $users[$suffix]=['email'=>$email,'pass'=>$pass];
        }
        // Only a private pipe carries the two one-time logins. No traces or screenshots.
        $child=proc_open(['timeout','150s','node',__DIR__.'/catalog-editor-browser.cjs'],
            [['pipe','r'],['pipe','w'],STDERR],$pipes,$dir,$env);
        verify(is_resource($child),'Browser task started');
        try{
            fwrite($pipes[0],fv_cat_json(['port'=>$port,'users'=>$users])."\n");
            $receive=static function(string $step)use($pipes):array{
                $line=fgets($pipes[1],2048);
                verify($line!==false,'T13 browser stopped before '.$step);
                $data=fv_cat_decode($line);
                verify(($data['step']??null)===$step,'Expected browser checkpoint '.$step);
                return $data;
            };
            $result=$receive('saved');
            verify($sessions($accounts['A'])===1&&$sessions($accounts['B'])===1,'Two distinct active sessions');
            $before=test_editor_saved($db,$accounts,$result);
            echo "T13 Chrome to PHP to MariaDB: two sign-ins, four drafts, eight articles and four corrections verified\n";
            fwrite($pipes[0],"ok\n");
            $receive('revoke');
            verify(fv_cat_query($db,'DELETE FROM fv_catalog_editor_grants WHERE user_id=?',[$accounts['A']])->rowCount()===1,
                'Revoke A while the edit form is open');
            fwrite($pipes[0],"ok\n");
            $receive('done');
            verify($sessions($accounts['B'])===0,'Logout ended the second session');
            verify($before===test_editor_saved($db,$accounts,$result)&&$source===fv_cat_detail($db,'woo-p-993000'),
                'Denied attempts leave all drafts, revisions, history and original article intact');
        }finally{
            fclose($pipes[0]);fclose($pipes[1]);$exit=proc_close($child);
        }
        verify($exit===0,'Browser test exited cleanly');
    }finally{
        foreach($accounts as $uid){
            fv_cat_query($db,'DELETE FROM fv_catalog_editor_grants WHERE user_id=?',[$uid]);
            fv_cat_query($db,'DELETE FROM fv_sessions WHERE user_id=?',[$uid]);
            fv_cat_query($db,"UPDATE fv_users SET active=0 WHERE id=? AND role='catalog_editor'",[$uid]);
            verify($sessions($uid)===0&&!fv_cat_query($db,'SELECT 1 FROM fv_catalog_editor_grants WHERE user_id=?',[$uid])->fetchColumn()
                &&!fv_cat_query($db,'SELECT 1 FROM fv_users WHERE id=? AND active=1',[$uid])->fetchColumn(),'Browser users deactivated');
        }
    }
    echo "T13 cross-account isolation, mid-edit revocation, rejection without writes, logout and cleanup verified\n";
}
