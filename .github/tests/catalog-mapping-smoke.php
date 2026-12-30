<?php
declare(strict_types=1);
// Synthetic fixtures only. No live product IDs, connections, prices or API writes.
require_once __DIR__.'/../../portal-catalog-mapping.php';
function map_assert(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
function map_fixture_source():array{return ['organization_id'=>'test-org','connector'=>'pim','account_id'=>'central'];}
function map_fact(mixed $value,string $state='confirmed',string $review='approved'):array{
    return ['state'=>$state,'value'=>$value,'origin'=>'synthetic:test-fixture','revision'=>str_repeat('a',64),'review'=>$review,
        'source_scope'=>map_fixture_source()+['unit_id'=>'test-unit']];
}
function map_reject(array $context,array $values,array $profile,string $code):void{
    try{fv_map_dryrun($context,$values,$profile);}
    catch(InvalidArgumentException $e){map_assert($e->getMessage()===$code,'Expected '.$code.', received '.$e->getMessage());return;}
    throw new LogicException('Expected rejection '.$code);
}
function map_fixture_profile(array $context):array{
 return ['version'=>'test.1','scope'=>array_diff_key($context,['unit_id'=>true]),'source_scope'=>map_fixture_source(),
 'rules'=>[
  ['source'=>'name','target'=>'title','datatype'=>'string','output_type'=>'string','required'=>true,'passthrough'=>true],
  ['source'=>'identifier','target'=>'external_identifier','datatype'=>'string','output_type'=>'string','required'=>true,'passthrough'=>true],
  ['source'=>'taste','target'=>'flavor','datatype'=>'string','output_type'=>'string','required'=>true,'value_map'=>['neutral'=>'neutral','chocolate'=>'chocolate']],
  ['source'=>'content','target'=>'pack_size','datatype'=>'measurement','output_type'=>'measurement','required'=>true,'conversion'=>['from'=>'ml','to'=>'l','numerator'=>1,'denominator'=>1000,'precision'=>3,'verified'=>true]],
  ['source'=>'eligible','target'=>'eligible','datatype'=>'boolean','output_type'=>'boolean','required'=>true,'passthrough'=>true],
  ['source'=>'count','target'=>'count','datatype'=>'integer','output_type'=>'integer','required'=>true,'passthrough'=>true],
 ]];
}
$ctx=['organization_id'=>'test-org','channel'=>'synthetic','connector'=>'shop','account_id'=>'sandbox','market'=>'NL','product_type'=>'gel','locale'=>'nl','unit_id'=>'test-unit'];
$values=['name'=>map_fact('Sample product'),'identifier'=>map_fact('00012345678905'),'taste'=>map_fact('neutral'),'content'=>map_fact(['amount'=>188,'unit'=>'ml']),'eligible'=>map_fact(false),'count'=>map_fact(0)];
$profile=map_fixture_profile($ctx);
$done=fv_map_dryrun($ctx,$values,$profile);
map_assert($done['ready']&&$done['issues']===[],'Confirmed fixture can map for exact destination');
map_assert($done['outbound']['external_identifier']==='00012345678905','GTIN represented as text, leading zero retained');
map_assert($done['outbound']['eligible']===false&&$done['outbound']['count']===0,'False and zero are known values, not missing');
map_assert($done['outbound']['pack_size']===['amount'=>'0.188','unit'=>'l'],'Verified 188 ml conversion');
map_assert($done['provenance']['flavor']['profile_version']==='test.1','Outgoing value has rule-version provenance');
map_assert($done['provenance']['flavor']['source_scope']===$values['taste']['source_scope']&&$done['context']===$ctx,'Central source and destination remain distinct');
foreach(['organization_id'=>'other-org','connector'=>'other-connector','account_id'=>'SANDBOX'] as $key=>$different){
    $wrong=$ctx;$wrong[$key]=$different;
    map_reject($wrong,$values,$profile,'mapping_scope_mismatch');
    unset($wrong[$key]);
    map_reject($wrong,$values,$profile,'mapping_context');
    $wrong=$profile;unset($wrong['scope'][$key]);
    map_reject($ctx,$values,$wrong,'mapping_scope_mismatch');
    $wrong=$profile;unset($wrong['source_scope'][$key]);
    map_reject($ctx,$values,$wrong,'mapping_source_scope');
}
map_reject($ctx+['account'=>'ambiguous'],$values,$profile,'mapping_context');
map_reject(array_replace($ctx,['account_id'=>str_repeat('x',161)]),$values,$profile,'mapping_context');
$wrong=$profile;$wrong['source_scope']['organization_id']='other-org';
map_reject($ctx,$values,$wrong,'mapping_source_scope');
$long=array_replace($ctx,['account_id'=>str_repeat('x',160)]);
$longRun=fv_map_dryrun($long,$values,map_fixture_profile($long));
map_assert($longRun['ready']&&$longRun['profile_hash']!==$done['profile_hash'],'Full AS-01 account length and destination affect profile');
$otherSource=$profile;$otherSource['source_scope']['account_id']='second';
$otherRun=fv_map_dryrun($ctx,$values,$otherSource);
map_assert(!$otherRun['ready']&&$otherRun['outbound']===[]&&$otherRun['profile_hash']!==$done['profile_hash'],'Source connection changes profile and requires matching facts');
foreach(['organization_id'=>'other-org','connector'=>'other','account_id'=>'CENTRAL','unit_id'=>'other-unit','unexpected'=>'unseen'] as $key=>$different){
    $wrong=$values;$wrong['taste']['source_scope'][$key]=$different;
    $check=fv_map_dryrun($ctx,$wrong,$profile);
    map_assert(!$check['ready']&&!isset($check['outbound']['flavor'])&&in_array('source_scope_mismatch',array_column($check['issues'],'code'),true),'Reject wrong fact scope '.$key);
}
$wrong=$values;unset($wrong['name']['source_scope']);
map_assert(!fv_map_dryrun($ctx,$wrong,$profile)['ready'],'A source label alone cannot establish scope');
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
$conditionIndex=array_key_last($conditional['rules']);
foreach([null,['source'=>'has_variants'],['source'=>'has_variants','equals'=>null],['source'=>'has_variants','equals'=>[]],
    ['source'=>'has_variants','equals'=>'  '],['source'=>'has_variants','equals'=>true,'unless'=>'ignored']] as $invalid){
    $bad=$conditional;$bad['rules'][$conditionIndex]['required_if']=$invalid;
    map_reject($ctx,$values,$bad,'mapping_condition');
}
$bad=$conditional;$bad['rules'][$conditionIndex]['required']=true;
map_reject($ctx,$values,$bad,'mapping_condition');
$bad=$profile;$bad['rules'][0]['required']=null;
map_reject($ctx,$values,$bad,'mapping_required');
$missingValue=map_fact(true);unset($missingValue['value']);
$wrongScope=map_fact(false);$wrongScope['source_scope']['account_id']='different';
foreach([$missingValue,$wrongScope,map_fact(null),map_fact('true'),map_fact(0),map_fact([])] as $invalid){
    $bad=$values+['has_variants'=>$invalid,'family'=>map_fact('Candidate')];
    $check=fv_map_dryrun($ctx,$bad,$conditional);
    map_assert(!$check['ready']&&!isset($check['outbound']['variation_family'])&&in_array('condition_unknown',array_column($check['issues'],'code'),true),'Malformed condition cannot remove a requirement or emit a candidate');
}
$zero=$conditional;$zero['rules'][$conditionIndex]['required_if']=['source'=>'count','equals'=>0];
map_assert(in_array('missing_fact',array_column(fv_map_dryrun($ctx,$values,$zero)['issues'],'code'),true),'Known integer zero can trigger a requirement');
$taste=$conditional;$taste['rules'][$conditionIndex]['required_if']=['source'=>'taste','equals'=>'neutral'];
map_assert(in_array('missing_fact',array_column(fv_map_dryrun($ctx,$values,$taste)['issues'],'code'),true),'Verified option can trigger a requirement');
$untrimmed=$values;$untrimmed['taste']=map_fact('neutral ');
map_assert(in_array('condition_unknown',array_column(fv_map_dryrun($ctx,$untrimmed,$taste)['issues'],'code'),true),'Trailing spaces never silently waive the option condition');
map_assert(in_array('condition_unknown',array_column(fv_map_dryrun($ctx,$values,$conditional)['issues'],'code'),true),'Unknown condition not silently false');
$badCondition=$values;$badCondition['has_variants']=map_fact(false,'confirmed','pending');
map_assert(in_array('condition_unknown',array_column(fv_map_dryrun($ctx,$badCondition,$conditional)['issues'],'code'),true),'Unreviewed condition cannot waive required field');
$badCondition=$values;$badCondition['has_variants']=map_fact(false);unset($badCondition['has_variants']['revision']);
map_assert(in_array('condition_unknown',array_column(fv_map_dryrun($ctx,$badCondition,$conditional)['issues'],'code'),true),'Condition lacking revision cannot waive required field');
$unknownRule=$profile;$unknownRule['rules'][0]['unverified_extra_requirement']='discard_me';
try{fv_map_dryrun($ctx,$values,$unknownRule);throw new LogicException('Unknown mapping requirement accepted');}catch(InvalidArgumentException $e){map_assert($e->getMessage()==='mapping_rule','Unknown rule configuration must not be discarded');}
$values['has_variants']=map_fact(false);
$optional=fv_map_dryrun($ctx,$values,$conditional);
map_assert($optional['ready']&&$optional['condition_provenance']['variation_family']['required']===false,'Known false condition makes family optional');
map_assert($optional['condition_provenance']['variation_family']['source_scope']===$values['has_variants']['source_scope'],'A waived requirement retains the evidence for its decision');
$values['has_variants']=map_fact(true);
map_assert(in_array('missing_fact',array_column(fv_map_dryrun($ctx,$values,$conditional)['issues'],'code'),true),'Known true condition requires family');
echo "AS-03 dry-run mapping, missing states, source provenance, options, units, scope and conditional requirements OK\n";
