<?php
declare(strict_types=1);
// AS-03: pure, read-only destination mapping proof. No marketplace requests or database writes.
// Input values are verified facts, not raw ACF marketing fields or AI suggestions.
function fv_map_key(mixed $v):bool{
    return is_string($v)&&preg_match('/^[a-z][a-z0-9_]{0,79}$/D',$v)===1;
}
function fv_map_issue(array &$issues,string $target,string $source,string $code):void{
    $issues[]=['target'=>$target,'source'=>$source,'code'=>$code];
}
// Same identifiers and byte limits as AS-01. No database or connector dependency.
function fv_map_connection(array $scope):bool{
    return is_string($scope['organization_id']??null)&&preg_match('/^[a-z][a-z0-9_-]{0,79}$/D',$scope['organization_id'])
        &&is_string($scope['connector']??null)&&preg_match('/^[a-z][a-z0-9_-]{0,39}$/D',$scope['connector'])
        &&is_string($scope['account_id']??null)&&preg_match('/^[A-Za-z0-9._:-]{1,160}$/D',$scope['account_id']);
}
function fv_map_matches_scope(mixed $actual,array $expected):bool{
    if(!is_array($actual)||count($actual)!==count($expected))return false;
    foreach($expected as $key=>$value)if(($actual[$key]??null)!==$value)return false;
    return true;
}
function fv_map_fact_present(mixed $fact):bool{
    return is_array($fact)&&in_array($fact['state']??null,['confirmed','inherited','overridden'],true);
}
function fv_map_fact_problem(mixed $fact,array $sourceScope):?string{
    if(!fv_map_fact_present($fact))return 'missing_fact';
    if(!fv_map_matches_scope($fact['source_scope']??null,$sourceScope))return 'source_scope_mismatch';
    if(!is_string($fact['origin']??null)||trim($fact['origin'])==='')return 'missing_provenance';
    if(!is_string($fact['revision']??null)||!preg_match('/^[a-f0-9]{64}$/D',$fact['revision']))return 'missing_source_revision';
    if(($fact['review']??null)!=='approved')return 'not_reviewed';
    return array_key_exists('value',$fact)?null:'missing_fact';
}
function fv_map_provenance(string $source,array $fact,string $version,string $hash):array{
    return ['source'=>$source,'source_scope'=>$fact['source_scope'],'origin'=>$fact['origin'],'source_state'=>$fact['state'],
        'source_revision'=>$fact['revision'],'profile_version'=>$version,'profile_hash'=>$hash];
}
function fv_map_condition_value(mixed $value):bool{
    return is_bool($value)||is_int($value)||(is_string($value)&&preg_match('/^[^\s\p{C}](?:[^\p{C}]*[^\s\p{C}])?$/uD',$value)===1);
}
function fv_map_valid_type(mixed $value,string $type):bool{
    return match($type){
        'string'=>is_string($value)&&trim($value)!=='',
        'integer'=>is_int($value),
        'decimal'=>is_int($value)||is_float($value)&&is_finite($value),
        'boolean'=>is_bool($value),
        'measurement'=>is_array($value)&&array_key_exists('amount',$value)&&array_key_exists('unit',$value),
        default=>false
    };
}
function fv_map_measure(mixed $value,array $rule):array{
    if(!is_array($value)||!isset($value['amount'],$value['unit'])||!is_numeric($value['amount'])||!is_string($value['unit']))throw new InvalidArgumentException('mapping_measurement');
    $amount=(float)$value['amount'];
    if(!is_finite($amount)||$amount<0||$amount>1e12)throw new InvalidArgumentException('mapping_measurement');
    $sourceUnit=$value['unit'];$conversion=$rule['conversion']??null;
    if(!is_array($conversion)||($conversion['from']??null)!==$sourceUnit||!is_string($conversion['to']??null)||($conversion['verified']??false)!==true)throw new InvalidArgumentException('mapping_unverified_conversion');
    $num=$conversion['numerator']??null;$den=$conversion['denominator']??null;$precision=$conversion['precision']??null;
    if(!is_int($num)||$num<1||$num>1000000||!is_int($den)||$den<1||$den>1000000||!is_int($precision)||$precision<0||$precision>6)throw new InvalidArgumentException('mapping_conversion_ratio');
    $exact=$amount*$num/$den;
    if(!is_finite($exact)||abs($exact-round($exact,$precision))>1e-8)throw new InvalidArgumentException('mapping_precision_loss');
    return ['amount'=>(string)round($exact,$precision),'unit'=>$conversion['to']];
}
function fv_map_dryrun(array $context,array $values,array $profile):array{
    $keys=['organization_id','connector','account_id','channel','market','product_type','locale','unit_id'];
    if(array_diff(array_keys($context),$keys)||!fv_map_connection($context)
        ||!is_string($context['unit_id']??null)||!preg_match('/^[a-z0-9:-]{1,80}$/D',$context['unit_id']))throw new InvalidArgumentException('mapping_context');
    foreach(['channel','market','product_type','locale'] as $k){
        if(!is_string($context[$k]??null)||strlen($context[$k])>128||!preg_match('/^[^\s\p{C}]+$/uD',$context[$k]))throw new InvalidArgumentException('mapping_context');
    }
    $version=$profile['version']??null;$scope=$profile['scope']??null;$sourceConnection=$profile['source_scope']??null;$rules=$profile['rules']??null;
    if(array_diff(array_keys($profile),['version','scope','source_scope','rules'])||!is_string($version)||!preg_match('/^[a-z0-9][a-z0-9_.-]{0,63}$/D',$version)||!is_array($scope)||!is_array($rules)||!array_is_list($rules)||count($rules)===0)throw new InvalidArgumentException('mapping_profile');
    $destination=$context;unset($destination['unit_id']);
    if(!fv_map_matches_scope($scope,$destination))throw new InvalidArgumentException('mapping_scope_mismatch');
    // The central source and destination may use different accounts inside one organization.
    if(!is_array($sourceConnection)||count($sourceConnection)!==3||!fv_map_connection($sourceConnection)
        ||$sourceConnection['organization_id']!==$context['organization_id'])throw new InvalidArgumentException('mapping_source_scope');
    $sourceScope=$sourceConnection+['unit_id'=>$context['unit_id']];
    $profileHash=hash('sha256',json_encode(['version'=>$version,'scope'=>$scope,'source_scope'=>$sourceConnection,'rules'=>$rules],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
    $issues=[];$out=[];$provenance=[];$conditions=[];$targets=[];
    foreach($rules as $rule){
        if(!is_array($rule)||array_diff(array_keys($rule),['source','target','datatype','output_type','required','required_if','passthrough','value_map','conversion'])||!fv_map_key($rule['source']??null)||!fv_map_key($rule['target']??null)||!is_string($rule['datatype']??null)||!is_string($rule['output_type']??null))throw new InvalidArgumentException('mapping_rule');
        $source=$rule['source'];$target=$rule['target'];
        if(isset($targets[$target]))throw new InvalidArgumentException('mapping_duplicate_target');
        $targets[$target]=true;
        if(!in_array($rule['datatype'],['string','integer','decimal','boolean','measurement'],true)||!in_array($rule['output_type'],['string','integer','decimal','boolean','measurement'],true))throw new InvalidArgumentException('mapping_datatype');
        $required=array_key_exists('required',$rule)?$rule['required']:false;
        if(!is_bool($required))throw new InvalidArgumentException('mapping_required');
        if(array_key_exists('required_if',$rule)){
            $condition=$rule['required_if'];
            if(array_key_exists('required',$rule)||!is_array($condition)||count($condition)!==2
                ||!fv_map_key($condition['source']??null)||!fv_map_condition_value($condition['equals']??null))throw new InvalidArgumentException('mapping_condition');
            $when=$values[$condition['source']]??null;
            if(fv_map_fact_problem($when,$sourceScope)!==null||!fv_map_condition_value($when['value'])
                ||gettype($when['value'])!==gettype($condition['equals'])){
                fv_map_issue($issues,$target,$condition['source'],'condition_unknown');
                continue;
            }
            $required=$when['value']===$condition['equals'];
            $conditions[$target]=fv_map_provenance($condition['source'],$when,$version,$profileHash)+['required'=>$required];
        }
        $fact=$values[$source]??null;
        if(!fv_map_fact_present($fact)){
            if($required)fv_map_issue($issues,$target,$source,is_array($fact)&&($fact['state']??null)==='not_applicable'?'not_applicable':'missing_fact');
            continue;
        }
        $problem=fv_map_fact_problem($fact,$sourceScope);
        if($problem!==null){fv_map_issue($issues,$target,$source,$problem);continue;}
        $v=$fact['value'];
        $type=$rule['datatype'];$valid=fv_map_valid_type($v,$type);
        if(!$valid){fv_map_issue($issues,$target,$source,'invalid_type');continue;}
        if(array_key_exists('value_map',$rule)){
            $mapped=$rule['value_map'];
            if(!is_array($mapped)||!in_array($type,['string','integer','boolean'],true))throw new InvalidArgumentException('mapping_value_map');
            $key=is_bool($v)?($v?'true':'false'):(string)$v;
            if(!array_key_exists($key,$mapped)||!is_scalar($mapped[$key])){
                fv_map_issue($issues,$target,$source,'unmapped_value');continue;
            }
            $v=$mapped[$key];
        }elseif($type==='measurement'){
            try{$v=fv_map_measure($v,$rule);}catch(InvalidArgumentException $e){fv_map_issue($issues,$target,$source,$e->getMessage());continue;}
        }elseif(($rule['passthrough']??false)!==true){
            fv_map_issue($issues,$target,$source,'unmapped_value');continue;
        }
        if(!fv_map_valid_type($v,$rule['output_type'])){fv_map_issue($issues,$target,$source,'invalid_output_type');continue;}
        $out[$target]=$v;
        $provenance[$target]=fv_map_provenance($source,$fact,$version,$profileHash);
    }
    return ['ready'=>$issues===[],'outbound'=>$out,'issues'=>$issues,'provenance'=>$provenance,'condition_provenance'=>$conditions,'profile_version'=>$version,'profile_hash'=>$profileHash,'context'=>$context];
}
