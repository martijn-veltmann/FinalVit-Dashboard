<?php
declare(strict_types=1);
// AS-01 experiment only. The review stays in this process, never in client input.
// Only the disposable fixture supplies a shop grant and a transactional write marker.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);

// Only the assignment review uses this comparison. Keep the actual imported values.
// The same expression feeds both the import-time revision and the two live reads.
function test_review_source_sql():string{
    $types=[
        'price'=>['STRING'],'regular_price'=>['STRING'],'sale_price'=>['STRING'],
        'date_on_sale_from_gmt'=>['STRING','NULL'],'date_on_sale_to_gmt'=>['STRING','NULL'],
        'on_sale'=>['BOOLEAN'],'stock_quantity'=>['INTEGER','NULL'],'stock_status'=>['STRING'],
        'backordered'=>['BOOLEAN'],'date_modified_gmt'=>['STRING'],
    ];
    $paths=[];$unexpected=[];
    foreach($types as $field=>$allowed){
        // Fixed top-level keys only. A similarly named nested field is still evidence.
        $path="'$.".$field."'";
        $paths[]=$path;
        $unexpected[]="JSON_TYPE(JSON_EXTRACT(r.payload,$path)) NOT IN ('".implode("','",$allowed)."')";
    }
    $unexpected[]="BINARY JSON_VALUE(r.payload,'$.stock_status') NOT IN ('instock','outofstock','onbackorder')";
    // Missing keys return SQL NULL. Unknown statuses or shapes retain the whole object.
    return 'JSON_NORMALIZE(CASE WHEN '.implode(' OR ',$unexpected).' THEN r.payload ELSE JSON_REMOVE(r.payload,'
        .implode(',',$paths).') END)';
}

function test_review_access(PDO $db,array $actor,string $key,bool $lock):array{
    $suffix=$lock?' FOR UPDATE':'';
    $uid=(int)$actor['id'];
    $user=fv_cat_query($db,'SELECT id,role,active,must_change FROM fv_users WHERE id=?'.$suffix,[$uid])->fetch();
    $session=fv_cat_query($db,'SELECT user_id,expires_at FROM fv_sessions WHERE token_hash=?'.$suffix,[$key])->fetch();
    $grant=fv_cat_query($db,'SELECT * FROM ci_review_grants WHERE user_id=?'.$suffix,[$uid])->fetch();
    $now=(int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
    if(!$user||(int)$user['active']!==1||!$session||(int)$session['user_id']!==$uid
        ||!$grant||$grant['organization_id']!=='fixture-org'||$grant['connector']!=='woocommerce'
        ||$grant['account_id']!=='fixture-shop'||$grant['capability']!=='review_link'
        ||(int)$grant['revoked']!==0||(int)$grant['valid_from']>$now
        ||min($session['expires_at'],$grant['expires_at'])<=$now)throw new RuntimeException('review_denied');
    fv_cat_admin($user);
    return ['user'=>$uid,'session'=>$key,'session_end'=>(int)$session['expires_at'],'grant'=>$grant];
}

function test_review_article(PDO $db,int $en,int $nl,bool $lock):array{
    // Match the importer's lock order before any plain read of catalogue data.
    if($lock)fv_cat_lifecycle_lock($db);
    $article=fv_cat_query($db,'SELECT r.source_id,r.kind,r.locale,r.product_id,r.unit_id,r.active,'.test_review_source_sql().' AS payload,
            JSON_NORMALIZE(m.summary) AS product,m.active AS product_active,JSON_NORMALIZE(u.summary) AS unit,u.active AS unit_active,
            l.state,l.revision,v.revision AS source_revision
        FROM fv_catalog_records r
        JOIN ci_review_versions v ON v.source_id=r.source_id
        JOIN fv_catalog_master m ON m.id=r.product_id
        JOIN fv_catalog_units u ON u.id=r.unit_id AND u.product_id=m.id
        LEFT JOIN fv_catalog_lifecycle l ON l.product_id=m.id
        WHERE r.source_id IN (?,?) AND r.active=1 ORDER BY r.source_id'.($lock?' FOR UPDATE':''),[$en,$nl])->fetchAll();
    if(count($article)!==2||($article[0]['state']??'active')!=='active')throw new RuntimeException('review_changed');
    foreach($article as $row){
        if(!isset($row['payload'],$row['product'],$row['unit']))throw new RuntimeException('review_changed');
    }
    // Keep the independent assignment and collision checks, including other active sources.
    test_simple_readback($db,$en,$nl,$lock);
    return $article;
}

function test_review_step(PDO $db,int $en,int $nl,?array $opened=null,?callable $record=null):array{
    verify($db===fv_db()&&!$db->inTransaction(),'Each review step requires its own transaction');
    verify(($opened===null)===($record===null),'Only confirmations need a test writer');
    $actor=fv_user();
    if(!$actor)throw new RuntimeException('review_denied');
    fv_cat_admin($actor);
    $key=fv_session_key(fv_token(),$actor['role']);
    $confirm=$opened!==null;
    $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ'.($confirm?'':', READ ONLY'));
    $db->beginTransaction();
    try{
        $access=test_review_access($db,$actor,$key,$confirm);
        if($confirm&&$access!==$opened['access'])throw new RuntimeException('review_denied');
        $article=test_review_article($db,$en,$nl,$confirm);
        $result=['access'=>$access,'article'=>$article];
        if($confirm){
            if($article!==$opened['article'])throw new RuntimeException('review_changed');
            $result=$record($db,$result);
            // The session or grant can expire while waiting, even when the rows are locked.
            $now=(int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
            if($now>=min($access['session_end'],$access['grant']['expires_at']))
                throw new RuntimeException('review_expired_at_commit');
        }
        $db->commit();
        return $result;
    }finally{if($db->inTransaction())$db->rollBack();}
}
