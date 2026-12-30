<?php
declare(strict_types=1);
// A proposed evidence check for the synthetic capsule pair only. Never assign a code or quantity.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('GITHUB_ACTIONS')!=='true')exit(1);
require_once __DIR__.'/catalog-import-field-coverage.php';
require_once __DIR__.'/catalog-coverage-fetch.php';

function test_capsule_evidence(PDO $db,array $article):array{
    $alerts=[];$counts=[];$parts=[];$otherCodes=[];
    $lock=$db->inTransaction()?' FOR UPDATE':'';
    $others=fv_cat_query($db,"SELECT JSON_VALUE(payload,'$.global_unique_id') FROM fv_catalog_records
        WHERE active=1 AND unit_id IS NOT NULL AND unit_id<>?".$lock,[$article[0]['unit_id']]);
    foreach($others->fetchAll(PDO::FETCH_COLUMN) as $code)
        if(is_string($code)&&$code!=='')$otherCodes[fv_cat_code_key('gtin',$code)]=true;
    foreach($article as $source){
        $lang=$source['locale'];
        // Inspect original types. The canonical review JSON can represent an integer as a decimal.
        $p=fv_cat_decode(fv_cat_query($db,'SELECT payload FROM fv_catalog_records
            WHERE source_id=? AND product_id=? AND unit_id=? AND active=1'.$lock,
            [$source['source_id'],$source['product_id'],$source['unit_id']])->fetchColumn());
        $meta=$p['business_meta'];
        $gtin=$p['global_unique_id'];
        if($p['sku']==='')$alerts[]=$lang.':missing_sku';
        if($gtin==='')$alerts[]=$lang.':missing_gtin';
        if($p['mpn']!=='')$parts[]=$p['mpn'];
        foreach(['_alg_ean','sc_ean_code','_woosea_ean'] as $name){
            foreach($meta[$name]??[] as $code){
                if($code===''||$code===null)continue;
                if(!is_string($code)||!preg_match('/^[0-9]{8,14}$/D',$code)
                    ||($gtin!==''&&fv_cat_code_key('gtin',$code)!==fv_cat_code_key('gtin',$gtin)))
                    $alerts[]=$lang.':check_'.ltrim($name,'_');
                if(is_string($code)&&isset($otherCodes[fv_cat_code_key('gtin',$code)]))
                    $alerts[]=$lang.':other_unit_gtin';
            }
        }
        // Never substitute the ACF field reference, dosage, unit price or a label for a pack count.
        $values=$meta['aantal_capsules']??[];
        if(!$values)$alerts[]=$lang.':missing_count';
        $unique=[];
        foreach($values as $value){
            if((!is_string($value)&&!is_int($value))||!preg_match('/^[1-9][0-9]*$/D',(string)$value)){
                $alerts[]=$lang.':invalid_count';
                continue;
            }
            $unique[(string)$value]=true;
        }
        if(count($unique)>1)$alerts[]=$lang.':multiple_counts';
        elseif(count($unique)===1)$counts[]=array_key_first($unique);
    }
    if(count(array_unique($parts))>1)$alerts[]='mpn_disagreement';
    if(count(array_unique($counts))>1)$alerts[]='pack_disagreement';
    return array_values(array_unique($alerts));
}

// The ordinary structural checks must pass before these separate diagnostics can run.
// Re-read both records under lock and stop on incomplete or contradictory evidence.
function test_coverage_gate(PDO $db,int $en,int $nl,callable $open,callable $state,array $expected):array{
    $before=$state();
    $opened=$open();
    verify(test_capsule_evidence($db,$opened['article'])===$expected,'Expected independent signals in both languages');
    try{
        $result=test_review_step($db,$en,$nl,$opened,static function(PDO $db,array $review)use($expected):array{
            $issues=test_capsule_evidence($db,$review['article']);
            verify($db->inTransaction()&&$issues===$expected,'Same findings under the confirmation lock');
            if($issues)throw new RuntimeException('check_source_evidence');
            return ['checked'=>true];
        });
        verify(!$expected&&$result===['checked'=>true],'Only the matching control passes the fixture check');
    }catch(RuntimeException $e){
        if(!$expected||$e->getMessage()!=='check_source_evidence')throw $e;
    }
    verify(!$db->inTransaction()&&$state()===$before,'The diagnostic cannot change the imported evidence');
    return $opened;
}

function test_coverage_related(PDO $db,array $rows):void{
    $family=fv_cat_detail($db,'woo-p-995100');
    $byId=array_column($family['records'],'payload','source_id');
    verify(count($family['units'])===2&&fv_cat_meta($byId[995100],'volume_ml')==='188'
        &&fv_cat_meta($byId[995101],'volume_ml')==='200'&&fv_cat_meta($byId[995102],'volume_ml')===null,
        'Parent volume, variant override and unknown variant remain distinct');
    $units=array_column($family['units'],null,'id');
    verify($units['woo-v-995101']['gtin']===$rows[995101][1]['global_unique_id']
        &&$units['woo-v-995102']['gtin']===''&&!isset($units['woo-v-995101']['volume_ml']),
        'Primary variant identifier only; volume remains in the source');
    $bundle=fv_cat_detail($db,'woo-p-995200')['records'][0]['payload'];
    verify($bundle['bundled_items']===$rows[995200][1]['bundled_items']
        &&$bundle['unmapped_meta_keys']===['voordeelbundel_product_id'],
        'Two distinct component rows for one product survive; the extra reference loses its value');
    echo "AS-01 coverage: parent, variant override and missing volume distinct; two native Woo bundle rows retained\n";
}

function test_coverage_import(PDO $db,PDO $peer,array $rows,int $en,int $nl,callable $open,callable $restore,callable $state):void{
    test_catalog_import_field_coverage();
    $original=$rows;$start=$state();
    $master='fixture-legacy-master';
    $code='00012345678905';$other='00000000000017';
    $source=static fn()=>fv_cat_detail($db,$master);
    $lookup=static fn($term)=>array_column(fv_cat_candidates($db,$term)['rows'],'id');
    $check=static fn($issues)=>test_coverage_gate($db,$en,$nl,$open,$state,$issues);
    $fetch=static fn($batch,$error=null)=>test_coverage_fetch($peer,$batch,$error);
    foreach([$en,$nl] as $id){
        $rows[$id][1]=array_replace($rows[$id][1],[
            'sku'=>'TEST-CAPS-60','global_unique_id'=>$code,'mpn'=>'000042-X',
            'attributes'=>[['name'=>'Package','options'=>['60 capsules']]],
            'meta_data'=>[
                ['key'=>'aantal_capsules','value'=>'60'],['key'=>'_aantal_capsules','value'=>'field_fixture'],
                ['key'=>'dagdoseringen','value'=>'30'],['key'=>'unit_pricing_base_measure','value'=>'100 ct'],
                ['key'=>'_alg_ean','value'=>$code],['key'=>'_woosea_ean','value'=>''],
            ],
        ]);
    }
    $rows[995100]=['product',array_replace(test_catalog_woo_fixture(995100,'Volume fixture'),[
        'type'=>'variable','variations'=>[995101,995102],'sku'=>'','global_unique_id'=>'',
        'meta_data'=>[['key'=>'volume_ml','value'=>'188']],
    ])];
    foreach([995101,995102] as $id)$rows[$id]=['variation',[
        'id'=>$id,'parent_id'=>995100,'sku'=>'TEST-OPTION-'.$id,'global_unique_id'=>$id===995101?$other:'',
        'attributes'=>[['name'=>'Option','option'=>(string)$id]],
        'meta_data'=>$id===995101?[['key'=>'volume_ml','value'=>'200']]:[],
    ]];
    $rows[995200]=['product',array_replace(test_catalog_woo_fixture(995200,'Bundle fixture'),[
        'type'=>'bundle','bundled_items'=>[
            ['id'=>31,'product_id'=>994000,'quantity_min'=>1],['id'=>32,'product_id'=>994000,'quantity_min'=>1],
        ],'meta_data'=>[['key'=>'voordeelbundel_product_id','value'=>'994000']],
    ])];
    $fetch($rows);
    test_coverage_related($db,$rows);
    $good=$check([]);
    $detail=$source();
    verify($detail['units'][0]['gtin']===$code&&in_array($master,$lookup($code),true)
        &&!in_array($master,$lookup(substr($code,1)),true)
        &&fv_cat_code_key('gtin',$code)===fv_cat_code_key('gtin',substr($code,1)),
        'GTIN lookup is literal, collision comparison pads to fourteen digits');

    // With only selected fields available, changes to other paths cannot advance the source revision.
    $hidden=$rows;
    $hidden[$nl][1]['acf']=['aantal_capsules'=>'120'];
    $hidden[995200][1]['meta_data'][0]['value']='994001';
    $bundle=fv_cat_detail($db,'woo-p-995200')['records'][0]['payload'];
    $fetch($hidden);
    verify($check([])===$good&&fv_cat_detail($db,'woo-p-995200')['records'][0]['payload']===$bundle,
        'Excluded ACF object and changed unmapped reference are invisible in imported payloads');

    $split=$rows;
    unset($split[$en][1]['global_unique_id'],$split[$nl][1]['sku'],$split[$nl][1]['meta_data'][0]);
    $split[$nl][1]['meta_data']=array_values($split[$nl][1]['meta_data']);
    $fetch($split);
    $issues=['en:missing_gtin','nl:missing_sku','nl:missing_count'];
    $incomplete=$check($issues);
    $detail=$source();
    verify($detail['units'][0]['sku']==='TEST-CAPS-60'&&$detail['units'][0]['gtin']===$code
        &&!in_array('missing_unit_identifier',$detail['product']['flags'],true),
        'A complete unit summary can combine incomplete languages');
    foreach([12345678905,12345678906] as $numeric){
        $split[$en][1]['global_unique_id']=$numeric;
        $fetch($split);
        verify($check($issues)===$incomplete,'A numeric GTIN is indistinguishable from a missing GTIN after import');
    }
    echo "AS-01 coverage: split codes masked by unit summary; missing and two numeric GTINs identical after import, diagnostic stopped all three\n";

    $empty=$rows;
    foreach([$en,$nl] as $id)unset($empty[$id][1]['global_unique_id']);
    $fetch($empty);
    $check(['en:missing_gtin','nl:missing_gtin']);
    verify(in_array('missing_unit_identifier',$source()['product']['flags'],true)
        &&!in_array($master,$lookup($code),true),'Alternative EAN alone is not indexed as a primary GTIN');

    $different=$rows;
    $different[$nl][1]['meta_data'][0]['value']='90';
    $fetch($different);
    $check(['pack_disagreement']);
    $different=$rows;
    $different[$nl][1]['mpn']='000043-X';
    $fetch($different);
    $check(['mpn_disagreement']);
    $different=$rows;
    $different[$nl][1]['meta_data'][]=['key'=>'sc_ean_code','value'=>'00000000000024'];
    $fetch($different);
    $check(['nl:check_sc_ean_code']);

    $repeated=$rows;
    $repeated[$en][1]['meta_data'][]=['key'=>'aantal_capsules','value'=>60];
    $fetch($repeated);
    $check([]); // Repetition without contradictory values.
    $repeated[$en][1]['meta_data'][]=['key'=>'aantal_capsules','value'=>'90'];
    $fetch($repeated);
    $check(['en:multiple_counts']);
    $repeated[$en][1]['meta_data'][]=['key'=>'_alg_ean','value'=>$other];
    $fetch($repeated);
    $check(['en:check_alg_ean','en:other_unit_gtin','en:multiple_counts']);
    $detail=$source();
    $english=array_column($detail['records'],'payload','locale')['en'];
    verify(fv_cat_meta($english,'aantal_capsules')==='60'&&$english['business_meta']['aantal_capsules']===['60',60,'90']
        &&$english['business_meta']['_alg_ean']===[$code,$other]
        &&!in_array('duplicate_gtin',$detail['product']['flags'],true)
        &&$lookup($other)===['woo-p-995100'],'All values retained; first-value and primary-code checks miss conflicts');
    echo "AS-01 coverage: absent primary, conflicting MPN and counts, duplicate counts and secondary EAN collision detected separately\n";

    $invalid=$rows;
    $invalid[$nl][1]['meta_data'][0]['value']=null;
    $fetch($invalid);
    $check(['nl:invalid_count']);
    foreach(['sku','global_unique_id'] as $key){
        $bad=$rows;
        $bad[$nl][1][$key]=$key==='sku'?'CLASHING-SKU':$other;
        $before=$state();
        $fetch($bad,'simple_translation_conflict');
        verify(!$peer->inTransaction()&&$state()===$before,'A conflicting primary code must not replace the last complete snapshot');
    }
    $restore($original);
    test_simple_readback($db,$en,$nl);
    $end=$state();
    foreach(['stock','native_drafts','native_history','native_unit_selectors','grant','sessions','lifecycle_history'] as $key)
        verify($end[$key]===$start[$key],'Coverage fixture preserved '.$key);
    $active=static fn($s)=>array_values(array_filter($s['records'],static fn($r)=>(int)$r['active']===1));
    $withoutTime=static function($records){
        foreach($records as &$record)unset($record['observed_at']);
        return $records;
    };
    verify($withoutTime($active($end))===$withoutTime($active($start)),'Restore all active source IDs, assignments and payloads');
    echo "AS-01 coverage: conflicting primary SKU and GTIN imports rolled back; original active sources, stock and history intact\n";
}
