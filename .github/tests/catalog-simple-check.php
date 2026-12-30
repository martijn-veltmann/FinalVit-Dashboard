<?php
declare(strict_types=1);
// AS-01: read-only migration preflight for one legacy Woo product, CI only.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);
require_once __DIR__.'/../../portal-catalog.php';

// Trusted source and prior assignment come from independent evidence, never from the proposal.
// The legacy records table itself cannot establish organization or account ownership.
function fv_check_simple_link(PDO $db,array $legacySource,array $prior,array $candidate):array{
    return fv_read_simple_link($db,$legacySource,$prior,$candidate,false);
}

// Keep the catalogue and its current links locked until the caller ends its transaction.
function fv_check_simple_link_locked(PDO $db,array $legacySource,array $prior,array $candidate):array{
    return fv_read_simple_link($db,$legacySource,$prior,$candidate,true);
}

function fv_read_simple_link(PDO $db,array $legacySource,array $prior,array $candidate,bool $lock):array{
    if($lock&&!$db->inTransaction())throw new LogicException('simple_transaction_required');
    $org=$legacySource['organization_id']??null;
    $account=$legacySource['account_id']??null;
    if(count($legacySource)!==3||($legacySource['connector']??null)!=='woocommerce'
        ||!is_string($org)||!preg_match('/^[a-z][a-z0-9_-]{0,79}$/D',$org)
        ||!is_string($account)||!preg_match('/^[A-Za-z0-9._:-]{1,160}$/D',$account))
        throw new RuntimeException('simple_source_scope');
    foreach($legacySource as $key=>$value){
        if(($prior[$key]??null)!==$value)throw new RuntimeException('simple_source_scope');
    }
    $external=$prior['external_id']??null;
    if(count($prior)!==7||($prior['object_type']??null)!=='product'
        ||!is_string($external)||!preg_match('/^[1-9][0-9]*$/D',$external)||(string)(int)$external!==$external
        ||!fv_cat_id($prior['product_id']??null)||!fv_cat_id($prior['unit_id']??null))
        throw new RuntimeException('simple_evidence');
    if(count($candidate)!==count($prior))throw new RuntimeException('simple_candidate');
    foreach($prior as $key=>$value){
        if(($candidate[$key]??null)!==$value)throw new RuntimeException('simple_candidate');
    }

    // Master-first order shared with lifecycle changes. A plain SELECT could still see an old snapshot.
    if($lock)fv_cat_lifecycle_lock($db);
    // One snapshot for the target and the active product and variation codes. Only expand the requested
    // source to its master and ALL its units, including inactive ones. Never infer a link from a code.
    $productId=$prior['product_id'];$unitId=$prior['unit_id'];
    // Include inactive rows in the lock so they cannot become active during the check.
    $query=fv_cat_query($db,"SELECT r.source_id,r.kind,r.active,r.product_id,r.unit_id,IF(m.id IS NULL,NULL,r.payload) AS payload,
            JSON_VALUE(r.payload,'$.sku') AS sku,JSON_VALUE(r.payload,'$.global_unique_id') AS global_unique_id,
            m.id AS master_id,m.summary AS master_summary,u.id AS actual_unit,u.product_id AS parent_id,
            u.active AS unit_active,u.summary AS unit_summary
        FROM fv_catalog_records r
        LEFT JOIN fv_catalog_master m ON r.source_id=CAST(? AS UNSIGNED) AND r.active=1 AND m.id=r.product_id AND m.active=1
        LEFT JOIN fv_catalog_units u ON u.product_id=m.id
        WHERE r.kind IN ('product','variation') OR r.source_id=CAST(? AS UNSIGNED)".($lock?' FOR UPDATE':''),[$external,$external]);
    $row=null;$codes=['linked'=>[],'other'=>[]];
    while(($record=$query->fetch(PDO::FETCH_ASSOC))!==false){
        if($record['actual_unit']!==null){
            if($row!==null)throw new RuntimeException('simple_cardinality');
            $row=$record;
        }
        if((int)$record['active']!==1)continue;
        // Only product translations on BOTH keys can share identifiers. A variation is never a simple product.
        $group=$record['kind']==='product'&&$record['product_id']===$productId&&$record['unit_id']===$unitId?'linked':'other';
        foreach(fv_cat_codes($record) as $kind=>$value){
            if($value!=='')$codes[$group][$kind.':'.fv_cat_code_key($kind,$value)]=true;
        }
    }
    if($row===null)throw new RuntimeException('simple_cardinality');
    $payload=fv_cat_decode($row['payload']);
    if((string)$row['source_id']!==$external||$row['kind']!=='product'||($payload['id']??null)!==(int)$external
        ||($payload['type']??null)!=='simple'||(array_key_exists('variations',$payload)&&$payload['variations']!==[])
        ||(array_key_exists('parent_id',$payload)&&$payload['parent_id']!==0))
        throw new RuntimeException('simple_subject');

    $master=fv_cat_decode($row['master_summary']);
    $unit=fv_cat_decode($row['unit_summary']);
    foreach([$master,$unit] as $summary){
        if(!is_array($summary['source_ids']??null)||!in_array((int)$external,$summary['source_ids'],true))
            throw new RuntimeException('simple_target');
    }
    if($row['product_id']!==$productId||$row['master_id']!==$productId||$row['parent_id']!==$productId
        ||$row['unit_id']!==$unitId||$row['actual_unit']!==$unitId||(int)$row['unit_active']!==1
        ||($master['type']??null)!=='simple'||($master['id']??null)!==$productId||($master['unit_count']??null)!==1
        ||($unit['id']??null)!==$unitId||($unit['product_id']??null)!==$productId)
        throw new RuntimeException('simple_target');
    if(array_intersect_key($codes['linked'],$codes['other']))throw new RuntimeException('simple_code_conflict');
    return ['product_id'=>$row['master_id'],'unit_id'=>$row['actual_unit']];
}
