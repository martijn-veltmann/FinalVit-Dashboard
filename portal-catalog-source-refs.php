<?php
declare(strict_types=1);
/**
 * H02 AS-01: isolated external-reference registry contract.
 * No frontend route, no external network calls, no implicit product merges.
 * The caller must authorize the source account and organization on every read/write.
 */
function fv_source_ref_schema(PDO $db):void{
    // MariaDB DDL implicitly commits. Never run schema setup inside an import.
    if($db->inTransaction())throw new LogicException('source_ref_schema_transaction');
    // No default organization and no backfill. Units inherit the verified master scope.
    $db->exec("CREATE TABLE IF NOT EXISTS fv_catalog_master_organizations (
        product_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
        organization_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        FOREIGN KEY (product_id) REFERENCES fv_catalog_master(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS fv_catalog_external_refs (
        organization_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        connector VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        account_id VARCHAR(160) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        object_type VARCHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        external_id VARBINARY(191) NOT NULL,
        internal_kind VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        internal_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        first_seen_at DATETIME NOT NULL,
        last_seen_at DATETIME NOT NULL,
        PRIMARY KEY (organization_id,connector,account_id,object_type,external_id),
        INDEX internal_lookup (organization_id,internal_kind,internal_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function fv_source_ref_normalize(array $ref):array{
    $expected=['organization_id','connector','account_id','object_type','external_id'];
    if(array_diff(array_keys($ref),$expected)||count($ref)!==count($expected))throw new InvalidArgumentException('source_ref_scope');
    foreach(['organization_id','connector','account_id','object_type'] as $name){
        if(!is_string($ref[$name]??null))throw new InvalidArgumentException('source_ref_scope');
    }
    if(!preg_match('/^[a-z][a-z0-9_-]{0,79}$/D',$ref['organization_id'])
        ||!preg_match('/^[a-z][a-z0-9_-]{0,39}$/D',$ref['connector'])
        ||!preg_match('/^[A-Za-z0-9._:-]{1,160}$/D',$ref['account_id'])
        ||!preg_match('/^(product|variation|listing|offer|inventory)$/D',$ref['object_type']))
        throw new InvalidArgumentException('source_ref_scope');
    $external=$ref['external_id']??null;
    // Keep source identifiers byte-for-byte, including case and leading zeros.
    if(!is_string($external)||$external===''||strlen($external)>191||preg_match('//u',$external)!==1||preg_match('/[\x00-\x1f\x7f]/',$external)||preg_match('/^\s+$/uD',$external))throw new InvalidArgumentException('source_ref_external_id');
    return $ref;
}
function fv_source_ref_internal(string $kind,string $id):void{
    if(!in_array($kind,['master','unit'],true)||!preg_match('/^[a-z0-9:-]{1,80}$/D',$id))throw new InvalidArgumentException('source_ref_internal');
}
function fv_source_ref_lock_target(PDO $db,string $org,string $kind,string $id):void{
    $sql=$kind==='master'
        ? 'SELECT 1 FROM fv_catalog_master_organizations o WHERE o.product_id=? AND o.organization_id=? FOR UPDATE'
        : 'SELECT 1 FROM fv_catalog_units u JOIN fv_catalog_master_organizations o ON o.product_id=u.product_id
           WHERE u.id=? AND o.organization_id=? FOR UPDATE';
    $target=$db->prepare($sql);
    $target->execute([$id,$org]);
    if(!$target->fetchColumn())throw new RuntimeException('source_ref_target');
}
/**
 * Idempotent bind. The same source identity may never silently move to another
 * Holomed master/unit. Product merging requires a separate reviewed workflow.
 */
function fv_source_ref_bind(PDO $db,array $reference,string $kind,string $id):array{
    $r=fv_source_ref_normalize($reference);fv_source_ref_internal($kind,$id);
    $keys=[$r['organization_id'],$r['connector'],$r['account_id'],$r['object_type'],$r['external_id']];
    $own=!$db->inTransaction();
    if($own)$db->beginTransaction();
    else{
        $savepoint='fv_ref_'.bin2hex(random_bytes(8));
        $db->exec("SAVEPOINT $savepoint");
    }
    try{
        fv_source_ref_lock_target($db,$r['organization_id'],$kind,$id);
        $now=gmdate('Y-m-d H:i:s');
        $insert=$db->prepare("INSERT INTO fv_catalog_external_refs
            (organization_id,connector,account_id,object_type,external_id,internal_kind,internal_id,first_seen_at,last_seen_at)
            VALUES(?,?,?,?,?,?,?,?,?)");
        try{
            $insert->execute([...$keys,$kind,$id,$now,$now]);
            $created=true;
        }catch(PDOException $e){
            // Only a duplicate primary key is eligible for an idempotency check.
            if(($e->errorInfo[1]??null)!==1062)throw $e;
            $created=false;
        }
        $fetch=$db->prepare("SELECT internal_kind,internal_id,first_seen_at FROM fv_catalog_external_refs
            WHERE organization_id=? AND connector=? AND account_id=? AND object_type=? AND external_id=? FOR UPDATE");
        $fetch->execute($keys);
        $existing=$fetch->fetch(PDO::FETCH_ASSOC);
        if(!is_array($existing))throw new RuntimeException('source_ref_missing');
        if($existing['internal_kind']!==$kind||$existing['internal_id']!==$id)throw new RuntimeException('source_ref_conflict');
        if(!$created){
            $update=$db->prepare("UPDATE fv_catalog_external_refs SET last_seen_at=GREATEST(last_seen_at,?)
                WHERE organization_id=? AND connector=? AND account_id=? AND object_type=? AND external_id=?");
            $update->execute([$now,...$keys]);
        }
        if($own)$db->commit();
        else $db->exec("RELEASE SAVEPOINT $savepoint");
        return ['created'=>$created,'internal_kind'=>$kind,'internal_id'=>$id,'first_seen_at'=>$existing['first_seen_at']];
    }catch(Throwable $e){
        if($db->inTransaction()){
            if($own)$db->rollBack();
            else{
                $db->exec("ROLLBACK TO SAVEPOINT $savepoint");
                $db->exec("RELEASE SAVEPOINT $savepoint");
            }
        }
        throw $e;
    }
}
function fv_source_ref_find(PDO $db,array $reference):?array{
    $r=fv_source_ref_normalize($reference);
    // A deleted unit or changed owner is an inconsistency, never a new unbound reference.
    $stmt=$db->prepare("SELECT r.internal_kind,r.internal_id,r.first_seen_at,r.last_seen_at,o.organization_id AS target_org
        FROM fv_catalog_external_refs r
        LEFT JOIN fv_catalog_units u ON r.internal_kind='unit' AND u.id=r.internal_id
        LEFT JOIN fv_catalog_master_organizations o ON o.product_id=CASE
            WHEN r.internal_kind='master' THEN r.internal_id WHEN r.internal_kind='unit' THEN u.product_id END
        WHERE r.organization_id=? AND r.connector=? AND r.account_id=? AND r.object_type=? AND r.external_id=?");
    $stmt->execute([$r['organization_id'],$r['connector'],$r['account_id'],$r['object_type'],$r['external_id']]);
    $row=$stmt->fetch(PDO::FETCH_ASSOC);
    if(!is_array($row))return null;
    if($row['target_org']!==$r['organization_id'])throw new RuntimeException('source_ref_target');
    unset($row['target_org']);
    return $row;
}
