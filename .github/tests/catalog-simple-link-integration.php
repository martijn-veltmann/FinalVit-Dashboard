<?php
declare(strict_types=1);
// Only the fixture mutates rows in the CI database. All changes roll back before the next test.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);
require_once __DIR__.'/catalog-simple-check.php';

function test_catalog_simple_link(PDO $db):void{
    $source=['organization_id'=>'test-org','connector'=>'woocommerce','account_id'=>'fixture-shop'];
    $prior=['organization_id'=>'test-org','connector'=>'woocommerce','account_id'=>'fixture-shop',
        'object_type'=>'product','external_id'=>'991071','product_id'=>'fixture-model','unit_id'=>'piece-z'];
    $payload=fv_cat_normalize(['id'=>991071,'name'=>'Synthetic simple','type'=>'simple','status'=>'publish','variations'=>[]],'product');
    $built=fv_cat_build([['kind'=>'product','payload'=>$payload]],[],[991071=>['product_id'=>'fixture-model','unit_id'=>'piece-z']]);
    $record=$built['records'][991071];
    $candidate=['organization_id'=>'test-org','connector'=>'woocommerce','account_id'=>'fixture-shop',
        'object_type'=>$record['kind'],'external_id'=>(string)$payload['id'],'product_id'=>$record['product_id'],'unit_id'=>$record['unit_id']];
    $reject=static function(array $scope,array $evidence,array $proposal,string $code)use($db):void{
        try{fv_check_simple_link($db,$scope,$evidence,$proposal);}
        catch(RuntimeException $e){verify($e->getMessage()===$code,'Expected '.$code.', received '.$e->getMessage());return;}
        throw new LogicException('Expected rejection '.$code);
    };

    $db->beginTransaction();
    try{
        fv_cat_query($db,'INSERT INTO fv_catalog_master(id,summary,active,updated_at) VALUES(?,?,1,?)',
            ['fixture-model',fv_cat_json($built['masters']['fixture-model']),fv_cat_now()]);
        fv_cat_query($db,'INSERT INTO fv_catalog_units(id,product_id,summary,active) VALUES(?,?,?,1)',
            ['piece-z','fixture-model',fv_cat_json($built['units']['piece-z'])]);
        $db->exec("INSERT INTO fv_catalog_master(id,summary,active,updated_at) VALUES('fixture-other','{}',1,UTC_TIMESTAMP())");
        $db->exec("INSERT INTO fv_catalog_units(id,product_id,summary,active) VALUES('piece-other','fixture-other','{}',1)");
        fv_cat_query($db,"INSERT INTO fv_catalog_records(source_id,product_id,unit_id,locale,kind,payload,active,observed_at)
            VALUES(991071,?,?,'und','product',?,1,?)",[$record['product_id'],$record['unit_id'],fv_cat_json($payload),fv_cat_now()]);
        $expected=['product_id'=>'fixture-model','unit_id'=>'piece-z'];
        verify(fv_check_simple_link($db,$source,$prior,$candidate)===$expected,'Independent master and actual unit IDs verified');

        foreach(['organization_id'=>'other-org','connector'=>'other','account_id'=>'fixture-SHOP','object_type'=>'variation',
            'external_id'=>'991072','product_id'=>'fixture-other','unit_id'=>'fixture-model:unit'] as $key=>$value){
            $wrong=array_replace($candidate,[$key=>$value]);
            $reject($source,$prior,$wrong,'simple_candidate');
            if(isset($source[$key]))$reject($source,$wrong,$wrong,'simple_source_scope');
        }
        foreach(['0991071','991071.0','991071 ',991071,'99999999999999999999'] as $alias){
            $wrong=array_replace($prior,['external_id'=>$alias]);
            $reject($source,$wrong,$wrong,'simple_evidence');
        }
        $reject($source,$prior,array_diff_key($candidate,['unit_id'=>true]),'simple_candidate');
        $reject($source,$prior,$candidate+['account'=>'unexpected'],'simple_candidate');
        $reject($source,array_diff_key($prior,['unit_id'=>true]),$candidate,'simple_evidence');
        $reject(array_diff_key($source,['organization_id'=>true]),$prior,$candidate,'simple_source_scope');

        // Each case corrupts one link in isolation, then restores the original fixture.
        foreach([
            ["UPDATE fv_catalog_records SET kind='variation' WHERE source_id=991071",'simple_subject'],
            ["UPDATE fv_catalog_records SET active=0 WHERE source_id=991071",'simple_cardinality'],
            ["UPDATE fv_catalog_records SET payload=JSON_SET(payload,'$.id',991072) WHERE source_id=991071",'simple_subject'],
            ["UPDATE fv_catalog_records SET payload=JSON_SET(payload,'$.type','bundle') WHERE source_id=991071",'simple_subject'],
            ["UPDATE fv_catalog_records SET payload=JSON_SET(payload,'$.parent_id',991072) WHERE source_id=991071",'simple_subject'],
            ["UPDATE fv_catalog_records SET payload=JSON_SET(payload,'$.variations',JSON_ARRAY(991072)) WHERE source_id=991071",'simple_subject'],
            ["UPDATE fv_catalog_records SET unit_id=NULL WHERE source_id=991071",'simple_target'],
            ["UPDATE fv_catalog_records SET unit_id='piece-other' WHERE source_id=991071",'simple_target'],
            ["UPDATE fv_catalog_records SET product_id='fixture-other',unit_id='piece-other' WHERE source_id=991071",'simple_target'],
            ["UPDATE fv_catalog_units SET product_id='fixture-other' WHERE id='piece-z'",'simple_cardinality'],
            ["UPDATE fv_catalog_units SET id='piece-replaced' WHERE id='piece-z'",'simple_target'],
            ["UPDATE fv_catalog_units SET summary=JSON_SET(summary,'$.source_ids',JSON_ARRAY(991072)) WHERE id='piece-z'",'simple_target'],
            ["DELETE FROM fv_catalog_units WHERE id='piece-z'",'simple_cardinality'],
            ["DELETE FROM fv_catalog_master WHERE id='fixture-model'",'simple_cardinality'],
            ["UPDATE fv_catalog_units SET active=0 WHERE id='piece-z'",'simple_target'],
            ["INSERT INTO fv_catalog_units(id,product_id,summary,active) VALUES('piece-extra','fixture-model','{}',0)",'simple_cardinality'],
            ["INSERT INTO fv_catalog_units(id,product_id,summary,active) VALUES('piece-extra','fixture-model','{}',1)",'simple_cardinality']
        ] as [$sql,$code]){
            $db->exec('SAVEPOINT simple_fixture');
            verify($db->exec($sql)===1,'Changed one fixture row');
            $reject($source,$prior,$candidate,$code);
            $db->exec('ROLLBACK TO SAVEPOINT simple_fixture');
        }
        verify(fv_check_simple_link($db,$source,$prior,$candidate)===$expected,'Repeated preflight preserves the original association');
        verify($db->inTransaction(),'Preflight left the caller transaction open');
    }finally{if($db->inTransaction())$db->rollBack();}
    echo "AS-01 simple Woo source, existing master and sole unit checked in isolation\n";
}
