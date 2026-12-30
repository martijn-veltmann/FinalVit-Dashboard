<?php
declare(strict_types=1);
// Only called after the bilingual reimport in the disposable auth job.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);
require_once __DIR__.'/catalog-review-check.php';

function test_catalog_review(PDO $db,PDO $peer,array $actor,array $rows,int $en,int $nl,string $otherDraft,
    callable $stage,callable $state):void{
    foreach([$db,$peer] as $connection)verify(!$connection->inTransaction()
        &&$connection->query('SELECT DATABASE()')->fetchColumn()==='finalvit_test','Disposable review fixture only');
    $cookies=$_COOKIE;$https=$_SERVER['HTTPS']??null;
    $uid=null;$receipts=false;$versions=false;$trigger=false;
    // The grant must be visible to the second connection. Do not reuse editor grants.
    $db->exec('CREATE TABLE ci_review_grants (user_id BIGINT UNSIGNED PRIMARY KEY,organization_id VARCHAR(80) NOT NULL,
        connector VARCHAR(32) NOT NULL,account_id VARCHAR(80) NOT NULL,capability VARCHAR(32) NOT NULL,
        valid_from BIGINT NOT NULL,expires_at BIGINT NOT NULL,revoked TINYINT NOT NULL,revision INT NOT NULL) ENGINE=InnoDB');
    try{
        // Model a per-source revision in this database only. It moves in the import
        // transaction and ignores the importer's intermediate active=0 and timestamps.
        $db->exec('CREATE TABLE ci_review_versions (source_id BIGINT UNSIGNED PRIMARY KEY,revision BIGINT UNSIGNED NOT NULL,
            active TINYINT NOT NULL,locale VARCHAR(12) NOT NULL,payload LONGTEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $versions=true;
        $comparison=test_review_source_sql();
        fv_cat_query($db,"INSERT INTO ci_review_versions SELECT r.source_id,1,r.active,r.locale,$comparison
            FROM fv_catalog_records r WHERE r.source_id IN (?,?)",[$en,$nl]);
        $db->exec("CREATE TRIGGER ci_review_payload AFTER UPDATE ON fv_catalog_import FOR EACH ROW
            UPDATE ci_review_versions v JOIN fv_catalog_records r ON r.source_id=v.source_id
            SET v.revision=v.revision+1,v.active=r.active,v.locale=r.locale,v.payload=$comparison
            WHERE OLD.phase='commit' AND NEW.phase='complete'
              AND (v.active<>r.active OR BINARY v.locale<>BINARY r.locale OR NOT (BINARY v.payload <=> BINARY $comparison))");
        $trigger=true;
        $db->exec('CREATE TEMPORARY TABLE ci_review_receipts (id INT AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED,product_id VARCHAR(80),unit_id VARCHAR(80)) ENGINE=InnoDB');
        $receipts=true;
        fv_cat_query($db,"INSERT INTO fv_users(email,name,password_hash,role) VALUES('review@fixture.invalid','Review fixture',?,'admin')",
            [fv_password(bin2hex(random_bytes(24)))]);
        $uid=(int)$db->lastInsertId();
        $_SERVER['HTTPS']='on';
        $login=static function()use($db,$uid):void{
            $token=bin2hex(random_bytes(32));
            fv_cat_query($db,'INSERT INTO fv_sessions(token_hash,user_id,expires_at,created_at) VALUES(?,?,UNIX_TIMESTAMP()+1800,UNIX_TIMESTAMP())',
                [fv_session_key($token,'admin'),$uid]);
            $_COOKIE['__Host-fv_session']=$token;
        };
        $login();
        fv_cat_query($db,"INSERT INTO ci_review_grants VALUES(?,'fixture-org','woocommerce','fixture-shop','review_link',
            UNIX_TIMESTAMP()-60,UNIX_TIMESTAMP()+1800,0,1)",[$uid]);

        $open=static function()use($db,$en,$nl):array{
            $review=test_review_step($db,$en,$nl);
            verify(!$db->inTransaction(),'Release review before waiting for a decision');
            return $review;
        };
        $snapshot=static function()use($db,$state,$uid):array{
            $result=$state();
            foreach(['lifecycle','lifecycle_history'] as $name)
                $result[$name]=$db->query("SELECT * FROM fv_catalog_$name ORDER BY 1")->fetchAll();
            $result['grant']=$db->query('SELECT * FROM ci_review_grants ORDER BY user_id')->fetchAll();
            $result['versions']=$db->query('SELECT * FROM ci_review_versions ORDER BY source_id')->fetchAll();
            $result['user']=fv_cat_query($db,'SELECT active,role,must_change FROM fv_users WHERE id=?',[$uid])->fetch();
            $result['sessions']=fv_cat_query($db,'SELECT * FROM fv_sessions WHERE user_id=? ORDER BY token_hash',[$uid])->fetchAll();
            return $result;
        };
        $decide=static function(array $opened,?string $refusal=null)use($db,$en,$nl,$uid,$snapshot):void{
            // Compare against the state AFTER the peer committed its changes.
            $before=$snapshot();
            $markers=static fn()=>$db->query('SELECT * FROM ci_review_receipts ORDER BY id')->fetchAll();
            $expected=$markers();
            try{
                test_review_step($db,$en,$nl,$opened,static function(PDO $db,array $current):array{
                    fv_cat_query($db,'INSERT INTO ci_review_receipts(user_id,product_id,unit_id) VALUES(?,?,?)',
                        [$current['access']['user'],$current['article'][0]['product_id'],$current['article'][0]['unit_id']]);
                    return $current;
                });
                if($refusal!==null)throw new LogicException('Expected refusal '.$refusal);
            }catch(RuntimeException $e){
                if($refusal===null||$e->getMessage()!==$refusal)throw $e;
            }
            verify(!$db->inTransaction()&&$snapshot()===$before,'Preserve peer changes, inventory, rights and history');
            $actual=$markers();
            if($refusal===null){
                $added=array_pop($actual);
                verify($added&&(int)$added['user_id']===$uid&&$added['product_id']==='fixture-legacy-master'
                    &&$added['unit_id']==='fixture-legacy-article','One marker for the expected reviewer and assignment');
            }
            verify($actual===$expected,'Only a valid decision leaves one marker');
        };
        $import=static function(array $batch)use($peer,$stage):void{$stage($batch);fv_cat_commit($peer);};
        test_review_changes($db,$peer,$actor,$rows,$en,$nl,$open,$decide,$import);
        test_review_permissions($db,$peer,$uid,$otherDraft,$open,$decide,$login);
        if(getenv('GITHUB_ACTIONS')==='true'){
            require_once __DIR__.'/catalog-review-races.php';
            test_review_races($db,$peer,$rows,$en,$nl,$uid,$open,$decide,$import,$snapshot);
            require_once __DIR__.'/catalog-coverage-evidence.php';
            test_coverage_import($db,$peer,$rows,$en,$nl,$open,$import,$snapshot);
            require_once __DIR__.'/../assortment/catalog-preflight.php';
            require_once __DIR__.'/catalog-preflight-smoke.php';
            require_once __DIR__.'/catalog-preflight-integration.php';
            test_catalog_preflight();
            test_preflight_import($db,$peer,$rows,$en,$nl,$import,$snapshot);
        }
    }finally{
        $_COOKIE=$cookies;
        if($https===null)unset($_SERVER['HTTPS']);else $_SERVER['HTTPS']=$https;
        foreach([$db,$peer] as $connection)if($connection->inTransaction())$connection->rollBack();
        if($uid!==null)fv_cat_query($db,'DELETE FROM fv_users WHERE id=?',[$uid]);
        if($receipts)$db->exec('DROP TEMPORARY TABLE ci_review_receipts');
        if($trigger)$db->exec('DROP TRIGGER ci_review_payload');
        if($versions)$db->exec('DROP TABLE ci_review_versions');
        $db->exec('DROP TABLE ci_review_grants');
    }
}

function test_review_changes(PDO $db,PDO $peer,array $actor,array $rows,int $en,int $nl,
    callable $open,callable $decide,callable $import):void{
    $original=$rows;
    // Force a real timestamp difference even if both imports run in the same second.
    $db->exec("UPDATE fv_catalog_master SET updated_at='2001-01-01' WHERE id='fixture-legacy-master'");
    fv_cat_query($db,"UPDATE fv_catalog_records SET observed_at='2001-01-01' WHERE source_id IN (?,?)",[$en,$nl]);
    $opened=$open();
    $import($rows);
    verify((int)fv_cat_query($db,"SELECT COUNT(*) FROM fv_catalog_records r JOIN fv_catalog_master m ON m.id=r.product_id
        WHERE r.source_id IN (?,?) AND r.observed_at>'2001-01-01' AND m.updated_at>'2001-01-01'",[$en,$nl])->fetchColumn()===2,
        'Identical imports refreshed timestamps on both sources and their master');
    $decide($opened);
    $opened=$open();
    $rows[994000][1]['name']='Updated unrelated fixture';
    $import($rows);
    $decide($opened);

    foreach(['nl','en','pack','gtin'] as $case){
        $opened=$open();
        switch($case){
            case 'nl':$rows[$nl][1]['name']='Changed translation';break;
            case 'en':$rows[$en][1]['name']='Changed preferred name';break;
            case 'pack':$rows[$en][1]['attributes']=[['name'=>'Pack','options'=>['120 pieces']]];break;
            case 'gtin':$rows[$en][1]['global_unique_id']=$rows[$nl][1]['global_unique_id']='00000123456789';break;
        }
        $import($rows);
        $fresh=$open(); // The existing assignment and code checks still pass in both languages.
        verify($fresh['article']!==$opened['article'],'A real source change was committed: '.$case);
        if($case==='nl')verify($fresh['article'][0]===$opened['article'][0],'Only the second language changed');
        if($case==='pack')verify($fresh['article'][0]['unit']!==$opened['article'][0]['unit'],'Unit summary changed');
        $decide($opened,'review_changed');
        $decide($fresh);
    }
    echo "AS-01 review: unchanged and unrelated imports accepted; NL, EN, pack and unique GTIN refused until reopened\n";

    // Measure exactly what a content-only comparison misses.
    $opened=$open();
    $changed=$rows;$changed[$nl][1]['name']='Transient translation';
    $import($changed);
    verify($open()['article']!==$opened['article'],'Intermediate change visible');
    $import($rows);
    $restored=$open();
    $expected=$opened['article'];
    $expected[1]['source_revision']=(int)$expected[1]['source_revision']+2;
    verify($restored['article']===$expected,'Only the synthetic NL revision distinguishes the restored fields');
    $decide($opened,'review_changed');
    $decide($restored);
    // An aborted update must leave both the contents and the revision untouched.
    $opened=$open();
    $peer->beginTransaction();
    try{
        $peer->exec("UPDATE fv_catalog_import SET phase='commit' WHERE id=1");
        fv_cat_query($peer,'UPDATE fv_catalog_records SET payload=? WHERE source_id=?',[fv_cat_json($changed[$nl][1]),$nl]);
        $peer->exec("UPDATE fv_catalog_import SET phase='complete' WHERE id=1");
        $pending=fv_cat_query($peer,'SELECT revision FROM ci_review_versions WHERE source_id=?',[$nl])->fetchColumn();
        verify((int)$pending===$expected[1]['source_revision']+1,'Uncommitted source revision visible to its writer');
    }finally{$peer->rollBack();}
    $decide($opened);
    echo "AS-01 review: restored NL contents identical; synthetic revision advanced twice, stale review refused; rollback preserved revision\n";

    $opened=$open();
    $missing=$rows;
    unset($missing[$nl]);
    $missing[994399]=['product',test_catalog_woo_fixture(994399,'Replacement to keep the import count constant')];
    $import($missing);
    verify((int)fv_cat_query($db,'SELECT COUNT(*) FROM fv_catalog_records WHERE source_id=? AND active=0',[$nl])->fetchColumn()===1,
        'Dutch source retired, original association retained');
    $decide($opened,'review_changed');
    $import($rows);
    $fresh=$open();
    $expected=$opened['article'];
    $expected[1]['source_revision']=(int)$expected[1]['source_revision']+2;
    verify($fresh['article']===$expected,'Restoring an identical source advances only its revision');
    $decide($opened,'review_changed');
    $decide($fresh);
    echo "AS-01 review: missing and reactivated language refused until a fresh review\n";

    $id='fixture-legacy-master';
    $availability=static function(string $state)use($peer,$actor,$id):void{
        $master=fv_cat_query($peer,'SELECT * FROM fv_catalog_master WHERE id=?',[$id])->fetch();
        $revision=fv_cat_lifecycle_data($peer,$master)['revision'];
        fv_cat_lifecycle_change($peer,$actor,['id'=>$id,'action'=>'availability','state'=>$state,'revision'=>$revision,
            'confirmed'=>true,'inactive_mode'=>$state==='inactive'?'temporary':null]);
    };
    $opened=$open();
    $availability('inactive');
    $decide($opened,'review_changed');
    try{$open();throw new LogicException('Inactive product open for review');}
    catch(RuntimeException $e){if($e->getMessage()!=='review_changed')throw $e;}
    $availability('active');
    $opened=$open();
    $availability('inactive');
    $availability('active');
    $fresh=$open();
    verify($opened['article'][0]['state']===$fresh['article'][0]['state']
        &&$opened['article'][0]['revision']!==$fresh['article'][0]['revision'],'Lifecycle changed and restored');
    $decide($opened,'review_changed');
    $decide($fresh);
    echo "AS-01 review: inactive and reactivated product refused on old review; fresh revision accepted\n";

    $opened=$open();
    $import($original);
    $peer->exec('UPDATE ci_review_grants SET revoked=1,revision=revision+1');
    $decide($opened,'review_denied');
    $peer->exec('UPDATE ci_review_grants SET revoked=0,revision=revision+1');
    test_simple_readback($db,$en,$nl);
}

function test_review_permissions(PDO $db,PDO $peer,int $uid,string $otherDraft,callable $open,callable $decide,callable $login):void{
    foreach(['active=0'=>'review_denied',"role='member'"=>'catalog_admin','must_change=1'=>'catalog_admin'] as $change=>$reason){
        $opened=$open();
        fv_cat_query($peer,"UPDATE fv_users SET $change WHERE id=?",[$uid]);
        $decide($opened,$reason);
        fv_cat_query($peer,"UPDATE fv_users SET active=1,role='admin',must_change=0 WHERE id=?",[$uid]);
    }
    $opened=$open();
    fv_cat_query($peer,'UPDATE fv_sessions SET expires_at=UNIX_TIMESTAMP() WHERE user_id=?',[$uid]);
    $decide($opened,'review_denied');
    $login();
    $opened=$open();
    fv_end_session($peer,fv_token());
    $decide($opened,'review_denied');
    $login();
    $key=fv_session_key(fv_token(),'admin');
    fv_cat_query($peer,'UPDATE fv_sessions SET expires_at=? WHERE token_hash=? AND user_id=?',
        [$opened['access']['session_end'],$key,$uid]);
    $fresh=$open();
    $expected=$opened;
    $expected['access']['session']=$key;
    verify($key!==$opened['access']['session']&&$fresh===$expected,'Only the session key changed');
    $decide($opened,'review_denied'); // Same account, different valid session.
    test_review_access_locks($db,$peer,$fresh['access']);
    $decide($fresh);
    echo "AS-01 review: account disabled, demotion, password reset required, expiry, logout and session replacement refused\n";

    foreach(["organization_id='other-org'","connector='other'","account_id='other-shop'","capability='read'",
        'valid_from=UNIX_TIMESTAMP()+600','expires_at=UNIX_TIMESTAMP()','revoked=1'] as $change){
        $opened=$open();
        $peer->exec("UPDATE ci_review_grants SET $change");
        $decide($opened,'review_denied');
        // A new review must also be impossible while the right is out of scope.
        try{$open();throw new LogicException('Revoked or out-of-scope preview allowed');}
        catch(RuntimeException $e){if($e->getMessage()!=='review_denied')throw $e;}
        $peer->exec("UPDATE ci_review_grants SET organization_id='fixture-org',connector='woocommerce',account_id='fixture-shop',
            capability='review_link',valid_from=UNIX_TIMESTAMP()-60,expires_at=UNIX_TIMESTAMP()+1800,revoked=0,revision=revision+1");
    }
    $opened=$open();
    $peer->exec('UPDATE ci_review_grants SET revoked=1,revision=revision+1');
    $peer->exec('UPDATE ci_review_grants SET revoked=0,revision=revision+1');
    $decide($opened,'review_denied');
    $decide($open());
    echo "AS-01 review: organization, connector, shop, action, validity, revocation and regrant checked; access takes precedence\n";

    if(getenv('GITHUB_ACTIONS')!=='true')return;
    foreach(['ci_review_grants','fv_sessions'] as $table){
        $set=static fn(int $deadline)=>fv_cat_query($peer,"UPDATE $table SET expires_at=? WHERE user_id=? AND expires_at>UNIX_TIMESTAMP()",[$deadline,$uid]);
        $prepare=static function(int $deadline)use($set,$open,&$opened):void{
            verify($set($deadline)->rowCount()===1,'One current deadline');
            $opened=$open();
        };
        $during=static function()use(&$opened,$decide):void{$decide($opened,'review_expired_at_commit');};
        test_expiry_while_master_locked($db,$otherDraft,$prepare,$during);
        if($table==='fv_sessions')$login();
        else $peer->exec('UPDATE ci_review_grants SET expires_at=UNIX_TIMESTAMP()+1800,revision=revision+1');
        $decide($open());
    }
    echo "AS-01 review: grant and session expired separately during confirmed lock waits; both markers rolled back, fresh retries accepted\n";
}

function test_review_access_locks(PDO $db,PDO $peer,array $access):void{
    $updates=[
        'user'=>['UPDATE fv_users SET active=0 WHERE id=?',$access['user']],
        'session'=>['UPDATE fv_sessions SET expires_at=0 WHERE token_hash=?',$access['session']],
        'shop grant'=>['UPDATE ci_review_grants SET revoked=1 WHERE user_id=?',$access['user']],
    ];
    $db->beginTransaction();
    try{
        verify(test_review_access($db,fv_user(),$access['session'],true)===$access,'Current access locked');
        foreach($updates as $name=>[$sql,$value]){
            $peer->beginTransaction();
            try{
                fv_cat_query($peer,$sql,[$value]);
                throw new LogicException('Missing confirmation lock on '.$name);
            }catch(PDOException $e){
                if((int)($e->errorInfo[1]??0)!==1205)throw $e;
            }finally{if($peer->inTransaction())$peer->rollBack();}
        }
    }finally{if($db->inTransaction())$db->rollBack();}
    $peer->beginTransaction();
    try{
        foreach($updates as $name=>[$sql,$value])
            verify(fv_cat_query($peer,$sql,[$value])->rowCount()===1,'Released confirmation lock on '.$name);
    }finally{if($peer->inTransaction())$peer->rollBack();}
    echo "AS-01 review: user, session and shop grant updates blocked separately and released together\n";
}
