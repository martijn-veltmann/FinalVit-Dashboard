<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require __DIR__.'/../../portal-catalog.php';
function cat_check(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
function fixture_product(int $id,string $type='simple',string $sku='FIX-S',string $gtin='0012345678905',string $lang='en',array $variants=[]):array{
 return ['id'=>$id,'name'=>'Fixture '.$id,'type'=>$type,'status'=>'publish','permalink'=>'https://finalvit.com/'.($lang==='nl'?'nl/':'').'product/fixture-'.$id.'/','sku'=>$sku,'global_unique_id'=>$gtin,'variations'=>$variants,'stock_quantity'=>12,'price'=>'20.00','images'=>[['src'=>'https://finalvit.com/wp-content/uploads/fixture.jpg']],'brands'=>[['name'=>'Fixture brand']],'meta_data'=>[['key'=>'gebruik','value'=>'Fixture instructions'],['key'=>'_wpaib063_vector','value'=>'not catalog data'],['key'=>'faq_items_product_0_faq_question','value'=>'Fixture FAQ']]];
}
function fixture_variant(int $id,int $parent,int $other,string $lang):array{
 $r=fixture_product($id,'variation','FIX-V','00012345678905',$lang);$r['parent_id']=$parent;$r['meta_data'][]=['key'=>'_wcml_duplicate_of_variation','value'=>(string)$other];return $r;
}
function cat_row(array $r,string $kind='product',?int $parent=null):array{return ['kind'=>$kind,'payload'=>fv_cat_normalize($r,$kind,$parent)];}
$rows=[cat_row(fixture_product(10)),cat_row(fixture_product(11,'simple','FIX-S','0012345678905','nl')),cat_row(fixture_product(12,'simple','FIX-S','0012345678905','nl')),cat_row(fixture_product(20,'variable','','','en',[30])),cat_row(fixture_product(21,'variable','','','nl',[31])),cat_row(fixture_variant(30,20,31,'en'),'variation',20),cat_row(fixture_variant(31,21,30,'nl'),'variation',21)];
$known=[['id'=>10,'translation_group'=>100,'language'=>'en','type'=>'simple'],['id'=>11,'translation_group'=>100,'language'=>'nl','type'=>'simple'],['id'=>12,'translation_group'=>101,'language'=>'nl','type'=>'simple'],['id'=>20,'translation_group'=>200,'language'=>'en','type'=>'variable'],['id'=>21,'translation_group'=>200,'language'=>'nl','type'=>'variable']];
$built=fv_cat_build($rows,$known);
cat_check(count($built['masters'])===3,'Group true translations, not duplicate product codes');
cat_check(count($built['units'])===3,'Group verified variant translations only');
cat_check(count($built['records'])===7,'Preserve every source ID');
cat_check($built['records'][10]['product_id']===$built['records'][11]['product_id'],'Translation grouping');
cat_check($built['records'][11]['product_id']!==$built['records'][12]['product_id'],'Duplicate not merged');
cat_check(in_array('duplicate_sku',$built['masters']['wpml-100']['flags'],true),'SKU conflict');
cat_check(in_array('duplicate_gtin',$built['masters']['wpml-101']['flags'],true),'GTIN conflict');
cat_check($built['records'][30]['unit_id']===$built['records'][31]['unit_id'],'Variant mapping');
cat_check($built['units']['wpml-100:unit']['gtin']==='0012345678905','Preserve leading zeroes');
cat_check(isset($rows[0]['payload']['business_meta']['gebruik'],$rows[0]['payload']['business_meta']['faq_items_product_0_faq_question']),'Preserve business fields');
cat_check(!isset($rows[0]['payload']['business_meta']['_wpaib063_vector']),'Exclude plugin vectors');
cat_check(in_array('_wpaib063_vector',$rows[0]['payload']['unmapped_meta_keys'],true),'Record excluded field names');
cat_check(!isset($built['masters']['wpml-100']['stock']),'Do not manufacture physical stock from translations');
$prior=[10=>['product_id'=>'woo-p-10','unit_id'=>'woo-p-10:unit']];
$rebuild=fv_cat_build([cat_row(fixture_product(10))],$known,$prior);
cat_check(isset($rebuild['masters']['woo-p-10']),'Retain established Holomed identity');
// The first translation in source-ID order need not be the one seen before.
$pair=['product_id'=>'stable-master','unit_id'=>'stable-unit'];
foreach([10,11] as $seen){
    foreach([[$rows[0],$rows[1]],[$rows[1],$rows[0]],[$rows[$seen===10?0:1]]] as $incoming){
        $translated=fv_cat_build($incoming,$known,[$seen=>$pair]);
        cat_check(array_keys($translated['masters'])===['stable-master']&&array_keys($translated['units'])===['stable-unit'],'New or returning translation preserves one established pair');
        foreach($translated['records'] as $record)cat_check($record['product_id']===$pair['product_id']&&$record['unit_id']===$pair['unit_id'],'Translated source targets both stable IDs');
    }
}
$sameMaster=fv_cat_build([$rows[0],$rows[1]],$known,[10=>['product_id'=>'wpml-100','unit_id'=>'stable-unit']]);
cat_check(array_keys($sameMaster['units'])===['stable-unit'],'An existing simple unit is never derived again from the master ID');
$rejectSimple=static function(array $previous,string $reason,array $incoming,array $extraKnown=[])use($known):void{
    try{fv_cat_build($incoming,array_merge($known,$extraKnown),$previous);throw new LogicException('Ambiguous simple identity accepted');}
    catch(RuntimeException $e){cat_check($e->getMessage()===$reason,'Expected '.$reason.', received '.$e->getMessage());}
};
$rejectSimple([10=>$pair],'simple_master_conflict',[$rows[1]]);
$rejectSimple([11=>$pair],'simple_master_conflict',[$rows[0]]);
$rejectSimple([10=>$pair,11=>array_replace($pair,['unit_id'=>'other-unit'])],'simple_unit_conflict',[$rows[0]]);
$rejectSimple([10=>$pair,11=>array_replace($pair,['product_id'=>'other-master'])],'simple_master_conflict',[$rows[1]]);
$rejectSimple([10=>$pair,12=>$pair],'simple_master_conflict',[$rows[0]]);
$different=$rows[0];$different['payload']['sku']='CONTRADICTORY';
$rejectSimple([11=>$pair],'simple_master_conflict',[$different]);
$rejectSimple([11=>$pair],'simple_translation_conflict',[$different,$rows[1]]);
$rejectSimple([10=>$pair],'simple_translation_conflict',[$different,$rows[1]]);
$split=fv_cat_build([$different,$rows[1]],$known);
cat_check(count($split['masters'])===2&&count($split['units'])===2,'Keep contradictory first observations separate');
foreach($split['masters'] as $master)cat_check(in_array('translation_identity_conflict',$master['flags'],true),'Flag both conflicting observations for review');
$again=fv_cat_build([$different,$rows[1]],$known,$split['records']);
cat_check($again['records']===$split['records'],'Keep two separately established pairs on replay');
$rejectSimple($split['records'],'simple_master_conflict',[$rows[0],cat_row(fixture_product(13))],[['id'=>13,'translation_group'=>100,'language'=>'nl','type'=>'simple']]);
$unrelated=fv_cat_build([$rows[0],$rows[1],$rows[2],cat_row(fixture_product(15,'bundle'))],$known,[10=>$pair]);
cat_check(isset($unrelated['units']['wpml-101:unit'],$unrelated['units']['woo-p-15:unit'])&&count($unrelated['units'])===3,'Equal identifiers alone never link a separate product or bundle');
try{fv_cat_normalize(fixture_variant(30,20,31,'en'),'variation',99);throw new LogicException('Expected invalid parent');}catch(RuntimeException $e){cat_check($e->getMessage()==='invalid_variant_parent','Reject variant of another parent');}
$dir=sys_get_temp_dir();
$groups=fv_cat_channels($dir);$flat=fv_cat_flat_channels($groups);
cat_check(count($groups['amazon_eu'])===10&&count($groups['amazon_other'])===8,'Amazon grouped selection');
cat_check($flat['finalvit']['locales']===['en','nl']&&$flat['amazon-de']['locales']===['de'],'Language needs');
cat_check($flat['google-shopping']['type']==='feed','Feeds distinct from sales channels');
echo "Catalogue normalization, conflicts, stable identity, business metadata and channel groups OK\n";

require __DIR__.'/catalog-mapping-smoke.php';
