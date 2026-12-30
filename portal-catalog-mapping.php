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
    $keys=['channel','account','market','product_type','locale','unit_id'];
    foreach($keys as $k){
        if(!is_string($context[$k]??null)||$context[$k]===''||strlen($context[$k])>128)throw new InvalidArgumentException('mapping_context');
    }
    $version=$profile['version']??null;$scope=$profile['scope']??null;$rules=$profile['rules']??null;
    if(array_diff(array_keys($profile),['version','scope','rules'])||!is_string($version)||!preg_match('/^[a-z0-9][a-z0-9_.-]{0,63}$/D',$version)||!is_array($scope)||!is_array($rules)||!array_is_list($rules)||count($rules)===0)throw new InvalidArgumentException('mapping_profile');
    if(array_diff(array_keys($scope),['channel','account','market','product_type','locale']))throw new InvalidArgumentException('mapping_scope_mismatch');
    foreach(['channel','account','market','product_type','locale'] as $k)if(($scope[$k]??null)!==$context[$k])throw new InvalidArgumentException('mapping_scope_mismatch');
    $profileHash=hash('sha256',json_encode(['version'=>$version,'scope'=>$scope,'rules'=>$rules],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
    $issues=[];$out=[];$provenance=[];$targets=[];
    foreach($rules as $rule){
        if(!is_array($rule)||array_diff(array_keys($rule),['source','target','datatype','output_type','required','required_if','passthrough','value_map','conversion'])||!fv_map_key($rule['source']??null)||!fv_map_key($rule['target']??null)||!is_string($rule['datatype']??null)||!is_string($rule['output_type']??null))throw new InvalidArgumentException('mapping_rule');
        $source=$rule['source'];$target=$rule['target'];
        if(isset($targets[$target]))throw new InvalidArgumentException('mapping_duplicate_target');
        $targets[$target]=true;
        if(!in_array($rule['datatype'],['string','integer','decimal','boolean','measurement'],true)||!in_array($rule['output_type'],['string','integer','decimal','boolean','measurement'],true))throw new InvalidArgumentException('mapping_datatype');
        $required=$rule['required']??false;
        if(!is_bool($required))throw new InvalidArgumentException('mapping_required');
        if(isset($rule['required_if'])){
            $condition=$rule['required_if'];
            if(!is_array($condition)||!fv_map_key($condition['source']??null)||!array_key_exists('equals',$condition))throw new InvalidArgumentException('mapping_condition');
            $when=$values[$condition['source']]??null;
            if(!is_array($when)||!in_array($when['state']??null,['confirmed','inherited','overridden'],true)||($when['review']??null)!=='approved'||!is_string($when['origin']??null)||trim($when['origin'])===''||!is_string($when['revision']??null)||!preg_match('/^[a-f0-9]{64}$/D',$when['revision'])){
                fv_map_issue($issues,$target,$condition['source'],'condition_unknown');
                continue;
            }
            $required=$when['value']===$condition['equals'];
        }
        $fact=$values[$source]??null;
        if(!is_array($fact)||!in_array($fact['state']??null,['confirmed','inherited','overridden'],true)){
            if($required)fv_map_issue($issues,$target,$source,($fact['state']??null)==='not_applicable'?'not_applicable':'missing_fact');
            continue;
        }
        if(!is_string($fact['origin']??null)||trim($fact['origin'])===''){
            fv_map_issue($issues,$target,$source,'missing_provenance');continue;
        }
        if(!is_string($fact['revision']??null)||!preg_match('/^[a-f0-9]{64}$/D',$fact['revision'])){
            fv_map_issue($issues,$target,$source,'missing_source_revision');continue;
        }
        if(($fact['review']??null)!=='approved'){
            fv_map_issue($issues,$target,$source,'not_reviewed');continue;
        }
        if(!array_key_exists('value',$fact)){
            fv_map_issue($issues,$target,$source,'missing_fact');continue;
        }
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
        $provenance[$target]=['source'=>$source,'origin'=>$fact['origin'],'source_state'=>$fact['state'],'source_revision'=>$fact['revision'],'profile_version'=>$version,'profile_hash'=>$profileHash];
    }
    return ['ready'=>$issues===[],'outbound'=>$out,'issues'=>$issues,'provenance'=>$provenance,'profile_version'=>$version,'profile_hash'=>$profileHash,'context'=>$context];
}
