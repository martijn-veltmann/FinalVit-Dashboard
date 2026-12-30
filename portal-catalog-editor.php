<?php
declare(strict_types=1);
// AS-02/T13. The pilot has a single, isolated Holomed catalogue. No profile
// management, database upgrades or fallback to general portal access here.
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-catalog-native.php';

function fv_editor_enabled(PDO $db):bool{
    return getenv('HOLOMED_CATALOG_EDITOR')==='1' && fv_cat_native_enabled()
        && $db->query('SELECT DATABASE()')->fetchColumn()==='finalvit_test'
        && fv_cat_native_schema_ready($db);
}

function fv_editor_user():?array{
    if(!fv_https()||!($token=fv_token())||!fv_installed())return null;
    $db=fv_db();
    if(!fv_editor_enabled($db))return null;
    $q=$db->prepare("SELECT u.id,u.role,u.must_change
        FROM fv_sessions s JOIN fv_users u ON u.id=s.user_id
        JOIN fv_catalog_editor_grants g ON g.user_id=u.id
        WHERE s.token_hash=? AND s.expires_at>UNIX_TIMESTAMP() AND u.active=1
          AND u.must_change=0 AND u.role='catalog_editor'
          AND g.organization_id='holomed' AND g.expires_at>UNIX_TIMESTAMP()");
    $q->execute([fv_session_key($token,'catalog_editor')]);
    return $q->fetch()?:null;
}

// The actor is always derived from the session. Recheck after waiting for the
// user, session and grant locks. None of these reads create a prior snapshot.
function fv_editor_require_write(PDO $db,array $actor):int{
    $id=(int)($actor['id']??0);
    if(!$db->inTransaction()||$id<1||($actor['role']??'')!=='catalog_editor'||(int)($actor['must_change']??1)!==0
        ||!fv_https()||!($token=fv_token())||!fv_installed()||$db!==fv_db()||!fv_editor_enabled($db))
        throw new RuntimeException('editor_denied');
    $u=fv_cat_query($db,"SELECT id FROM fv_users WHERE id=? AND active=1 AND must_change=0 AND role='catalog_editor' FOR UPDATE",[$id])->fetchColumn();
    $session=fv_cat_query($db,'SELECT expires_at FROM fv_sessions WHERE token_hash=? AND user_id=? FOR UPDATE',
        [fv_session_key($token,'catalog_editor'),$id])->fetchColumn();
    $grant=fv_cat_query($db,"SELECT expires_at FROM fv_catalog_editor_grants WHERE user_id=? AND organization_id='holomed' FOR UPDATE",[$id])->fetchColumn();
    if(!$u)throw new RuntimeException('editor_denied');
    $deadline=min((int)$grant,(int)$session);
    fv_editor_check_deadline($db,$deadline);
    return $deadline;
}

// A row lock prevents revocation, but the clock keeps running. Use a fresh
// statement immediately before commit so elapsed time also cancels a late save.
function fv_editor_check_deadline(PDO $db,int $deadline):void{
    if($deadline<=(int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn())throw new RuntimeException('editor_denied');
}

function fv_editor_read(PDO $db,array $actor,array $params):array{
    $db->beginTransaction();
    try{
        $deadline=fv_editor_require_write($db,$actor);
        if(!$params){
            $result=['status'=>['phase'=>'complete'],'products'=>fv_editor_list($db,$actor),
                'groups'=>[],'trash'=>[],'can_import'=>false,'can_edit'=>false,'can_native_create'=>true];
        }elseif(count($params)===1&&is_string($params['id']??null)&&fv_cat_id($params['id'])){
            $result=['detail'=>fv_editor_detail($db,$actor,$params['id'])];
        }elseif(is_string($params['lookup']??null)&&!array_diff(array_keys($params),['lookup','name'])
            &&(!array_key_exists('name',$params)||$params['name']==='1')){
            $result=['lookup'=>fv_editor_lookup($db,$actor,$params['lookup'],isset($params['name']))];
        }else throw new InvalidArgumentException('editor_query');
        fv_editor_check_deadline($db,$deadline);
        $db->commit();
        return $result;
    }finally{if($db->inTransaction())$db->rollBack();}
}

// Closed operation and field lists. Ownership and the state of the article
// are verified inside the native transaction, including on retries.
function fv_editor_save(PDO $db,array $actor,array $body):array{
    if(($body['action']??null)==='native_draft_create'){
        if(count($body)!==2||!is_array($body['product']??null)||array_is_list($body['product']))
            throw new InvalidArgumentException('editor_create');
        return fv_cat_native_draft_create($db,$actor,$body['product']);
    }
    if(($body['action']??null)!=='native_draft_update')throw new RuntimeException('editor_denied');
    if(array_diff(array_keys($body),['action','id','name','revision','basics','unit_contents'])
        ||!is_string($body['id']??null)||!is_string($body['name']??null)||!is_string($body['revision']??null)
        ||!is_array($body['basics']??null)||(array_key_exists('unit_contents',$body)&&!is_array($body['unit_contents'])))
        throw new InvalidArgumentException('editor_update');
    return fv_cat_native_draft_update($db,$actor,$body['id'],$body['name'],$body['revision'],$body['basics'],$body['unit_contents']??null);
}
