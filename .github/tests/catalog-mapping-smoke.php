<?php
declare(strict_types=1);
// Synthetic fixtures only. No live product IDs, connections, prices or API writes.
require_once __DIR__.'/../../portal-catalog-mapping.php';
function map_assert(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
function map_fact(mixed $value,string $state='confirmed',string $review='approved'):array{return ['state'=>$state,'value'=>$value,'origin'=>'synthetic:test-fixture','revision'=>str_repeat('a',64),'review'=>$review];}
function map_fixture_profile(array $context):array{
 return ['version'=>'test.1','scope'=>array_intersect_key($context,array_flip(['channel','account','market','product_type','locale'])),
 'rules'=>[
  ['source'=>'name','target'=>'title','datatype'=>'string','output_type'=>'string','required'=>true,'passthrough'=>true],
  ['source'=>'identifier','target'=>'external_identifier','datatype'=>'string','output_type'=>'string','required'=>true,'passthrough'=>true],
  ['source'=>'taste','target'=>'flavor','datatype'=>'string','output_type'=>'string','required'=>true,'value_map'=>['neutral'=>'neutral','chocolate'=>'chocolate']],
  ['source'=>'content','target'=>'pack_size','datatype'=>'measurement','output_type'=>'measurement','required'=>true,'conversion'=>['from'=>'ml','to'=>'l','numerator'=>1,'denominator'=>1000,'precision'=>3,'verified'=>true]],
  ['source'=>'eligible','target'=>'eligible','datatype'=>'boolean','output_type'=>'boolean','required'=>true,'passthrough'=>true],
  ['source'=>'count','target'=>'count','datatype'=>'integer','output_type'=>'integer','required'=>true,'passthrough'=>true],
 ]];
}
$ctx=['channel'=>'synthetic','account'=>'sandbox','market'=>'NL','product_type'=>'gel','locale'=>'nl','unit_id'=>'test-unit'];
$values=['name'=>map_fact('Sample product'),'identifier'=>map_fact('00012345678905'),'taste'=>map_fact('neutral'),'content'=>map_fact(['amount'=>188,'unit'=>'ml']),'eligible'=>map_fact(false),'count'=>map_fact(0)];
$profile=map_fixture_profile($ctx);
$done=fv_map_dryrun($ctx,$values,$profile);
map_assert($done['ready']&&$done['issues']===[],'Confirmed fixture can map for exact destination');
map_assert($done['outbound']['external_identifier']==='00012345678905','GTIN represented as text, leading zero retained');
map_assert($done['outbound']['eligible']===false&&$done['outbound']['count']===0,'False and zero are known values, not missing');
map_assert($done['outbound']['pack_size']===['amount'=>'0.188','unit'=>'l'],'Verified 188 ml conversion');
map_assert($done['provenance']['flavor']['profile_version']==='test.1','Outgoing value has rule-version provenance');
$missing=$values;$missing['identifier']=['state'=>'unknown','value'=>null];
$blocked=fv_map_dryrun($ctx,$missing,$profile);
map_assert(!$blocked['ready']&&in_array('missing_fact',array_column($blocked['issues'],'code'),true),'Missing identifier only blocks this context');
map_assert(fv_map_dryrun($ctx,$values,$profile)['ready'],'Other destination with validated input stays ready');
$other=$ctx;$other['market']='DE';$otherProfile=map_fixture_profile($other);$otherProfile['rules'][]=['source'=>'german_title','target'=>'locale_title','datatype'=>'string','output_type'=>'string','required'=>true,'passthrough'=>true];
map_assert(!fv_map_dryrun($other,$values,$otherProfile)['ready'],'One market can be blocked by a missing language field');
map_assert(fv_map_dryrun($ctx,$values,$profile)['ready'],'Other destination remains ready after a separate market failure');
$emptyProfile=$profile;$emptyProfile['rules']=[];
try{fv_map_dryrun($ctx,$values,$emptyProfile);throw new LogicException('Empty mapping profile accepted');}catch(InvalidArgumentException $e){map_assert($e->getMessage()==='mapping_profile','Empty profile never claims readiness');}
$bad=$values;$bad['taste']=map_fact('vanilla');
map_assert(in_array('unmapped_value',array_column(fv_map_dryrun($ctx,$bad,$profile)['issues'],'code'),true),'Unknown option cannot be passed through');
$bad=$values;$bad['name']=map_fact('Unreviewed','confirmed','pending');
map_assert(in_array('not_reviewed',array_column(fv_map_dryrun($ctx,$bad,$profile)['issues'],'code'),true),'AI or employee proposal not confirmed');
$bad=$values;unset($bad['name']['revision']);
map_assert(in_array('missing_source_revision',array_column(fv_map_dryrun($ctx,$bad,$profile)['issues'],'code'),true),'Missing source revision blocks mapping');
$changed=$profile;$changed['rules'][2]['value_map']['neutral']='unflavored';
map_assert(fv_map_dryrun($ctx,$values,$changed)['profile_hash']!==$done['profile_hash'],'Rule change invalidates prior profile hash even with same version label');
$bad=$values;$bad['name']['origin']='';
map_assert(in_array('missing_provenance',array_column(fv_map_dryrun($ctx,$bad,$profile)['issues'],'code'),true),'No source means no valid outbound text');
$bad=$values;$bad['identifier']=['state'=>'not_applicable','value'=>null,'origin'=>'synthetic:test-fixture','revision'=>str_repeat('a',64),'review'=>'approved'];
map_assert(in_array('not_applicable',array_column(fv_map_dryrun($ctx,$bad,$profile)['issues'],'code'),true),'Not applicable cannot bypass a required marketplace field');
$badProfile=$profile;$badProfile['rules'][3]['conversion']['verified']=false;
map_assert(in_array('mapping_unverified_conversion',array_column(fv_map_dryrun($ctx,$values,$badProfile)['issues'],'code'),true),'Unverified conversion blocks shipment');
$badProfile=$profile;$badProfile['rules'][3]['conversion']['precision']=1;
map_assert(in_array('mapping_precision_loss',array_column(fv_map_dryrun($ctx,$values,$badProfile)['issues'],'code'),true),'Precision loss must be visible');
$badProfile=$profile;$badProfile['rules'][1]['output_type']='boolean';
map_assert(in_array('invalid_output_type',array_column(fv_map_dryrun($ctx,$values,$badProfile)['issues'],'code'),true),'Invalid destination type must be blocked');
$badProfile=$profile;$badProfile['rules'][1]['target']='title';
try{fv_map_dryrun($ctx,$values,$badProfile);throw new LogicException('Duplicate outbound target accepted');}catch(InvalidArgumentException $e){map_assert($e->getMessage()==='mapping_duplicate_target','Duplicate target rejected');}
$extraProfile=$profile;$extraProfile['required_unimplemented_feature']='must_fail';
try{fv_map_dryrun($ctx,$values,$extraProfile);throw new LogicException('Unknown profile setting accepted');}catch(InvalidArgumentException $e){map_assert($e->getMessage()==='mapping_profile','Unknown profile setting blocks processing');}
$extraScope=$profile;$extraScope['scope']['unit_id']='different';
try{fv_map_dryrun($ctx,$values,$extraScope);throw new LogicException('Unknown profile scope accepted');}catch(InvalidArgumentException $e){map_assert($e->getMessage()==='mapping_scope_mismatch','Scope cannot silently gain ignored keys');}
$wrongCtx=$ctx;$wrongCtx['channel']='other-marketplace';
try{fv_map_dryrun($wrongCtx,$values,$profile);throw new LogicException('Cross-account profile accepted');}catch(InvalidArgumentException $e){map_assert($e->getMessage()==='mapping_scope_mismatch','Channel/account/market scoped');}
$conditional=$profile;$conditional['rules'][]=['source'=>'family','target'=>'variation_family','datatype'=>'string','output_type'=>'string','required_if'=>['source'=>'has_variants','equals'=>true],'passthrough'=>true];
map_assert(in_array('condition_unknown',array_column(fv_map_dryrun($ctx,$values,$conditional)['issues'],'code'),true),'Unknown condition not silently false');
$badCondition=$values;$badCondition['has_variants']=map_fact(false,'confirmed','pending');
map_assert(in_array('condition_unknown',array_column(fv_map_dryrun($ctx,$badCondition,$conditional)['issues'],'code'),true),'Unreviewed condition cannot waive required field');
$badCondition=$values;$badCondition['has_variants']=map_fact(false);unset($badCondition['has_variants']['revision']);
map_assert(in_array('condition_unknown',array_column(fv_map_dryrun($ctx,$badCondition,$conditional)['issues'],'code'),true),'Condition lacking revision cannot waive required field');
$unknownRule=$profile;$unknownRule['rules'][0]['unverified_extra_requirement']='discard_me';
try{fv_map_dryrun($ctx,$values,$unknownRule);throw new LogicException('Unknown mapping requirement accepted');}catch(InvalidArgumentException $e){map_assert($e->getMessage()==='mapping_rule','Unknown rule configuration must not be discarded');}
$values['has_variants']=map_fact(false);
map_assert(fv_map_dryrun($ctx,$values,$conditional)['ready'],'Known false condition makes family optional');
$values['has_variants']=map_fact(true);
map_assert(in_array('missing_fact',array_column(fv_map_dryrun($ctx,$values,$conditional)['issues'],'code'),true),'Known true condition requires family');
echo "AS-03 dry-run mapping, missing states, source provenance, options, units, scope and conditional requirements OK\n";
