<?php
declare(strict_types=1);
// Synthetic input only. The callback records exactly what would reach the importer.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);

function test_catalog_preflight():void{
    $id=996001;
    $manifest=[$id=>['group'=>'fixture-capsules','locale'=>'en','type'=>'simple','parent_id'=>null,'package'=>'capsules']];
    $count='aantal_capsules';
    $base=['id'=>$id,'status'=>'publish','type'=>'simple','name'=>'Fixture capsules','sku'=>'0007-S',
        'global_unique_id'=>'00012345678905','meta_data'=>[['key'=>$count,'value'=>'60']]];
    $ready=0;$blocked=0;
    $check=static function(array $item,string $field,array $types,bool $pass=false)use($id,$manifest,&$ready,&$blocked):void{
        $item['meta_data'][]=['key'=>'fixture_unmapped','value'=>['hidden'=>'fixture_private_value']];
        $received=[];
        $report=fv_catalog_preflight([['product',$item]],$manifest,
            static function(array $batch)use(&$received):void{$received[]=$batch;});
        $case=($ready+$blocked+1).' '.$field.' '.implode(',',$types);
        verify($report['observations'][$id][$field]===$types,'Original field observations: '.$case);
        $json=json_encode($report,JSON_THROW_ON_ERROR);
        verify(!str_contains($json,'fixture_unmapped')&&!str_contains($json,'fixture_private_value'),'Unknown metadata excluded: '.$case);
        if($pass){
            verify($report['status']==='ready'&&$report['issues']===[]&&$received===[[$id=>['product',$item]]],
                'Exactly one unmodified handoff: '.$case);
            $ready++;
        }else{
            $issues=array_filter($report['issues'],static fn($i)=>$i['id']===$id&&$i['field']===$field&&is_string($i['code'])&&$i['code']!=='');
            verify($report['status']==='blocked'&&$received===[]&&$issues!==[],'Specific refusal before handoff: '.$case);
            $blocked++;
        }
    };
    foreach(['00012345678905','0012345678905','012345678905','00000017'] as $valid)
        $check(['global_unique_id'=>$valid]+$base,'global_unique_id',['text'],true);
    foreach(['00012345678906','00012345678','00000000','0'] as $invalid)
        $check(['global_unique_id'=>$invalid]+$base,'global_unique_id',['text']);
    foreach(['sku','global_unique_id'] as $field){
        $missing=$base;unset($missing[$field]);
        $check($missing,$field,['missing']);
    }
    foreach([[null,'null'],['','empty'],[" \t",'whitespace'],[false,'boolean'],[0,'integer'],[60.5,'float'],[['60'],'array']] as [$value,$type]){
        foreach(['sku','global_unique_id'] as $field)$check([$field=>$value]+$base,$field,[$type]);
        $check(['meta_data'=>[['key'=>$count,'value'=>$value]]]+$base,$count,[$type]);
    }
    $check(['meta_data'=>[]]+$base,$count,['missing']);
    $check(['meta_data'=>[['key'=>'_aantal_capsules','value'=>'field_fixture'],['key'=>'unit_pricing_base_measure','value'=>'60']]]+$base,$count,['missing']);
    $check(['meta_data'=>[['key'=>$count]]]+$base,$count,['missing_value']);
    $check(['meta_data'=>[['key'=>$count,'value'=>'0']]]+$base,$count,['text']);
    $check(['meta_data'=>[['key'=>$count,'value'=>60]]]+$base,$count,['integer'],true);
    foreach([[60,'integer',true],['90','text',false],[null,'null',false]] as [$second,$type,$pass]){
        $item=$base;$item['meta_data'][]=['key'=>$count,'value'=>$second];
        $check($item,$count,['text',$type],$pass);
    }
    $check($base,'mpn',['missing'],true);
    foreach([['0003-M','text',true],['','empty',true],[null,'null',true],[3,'integer',false]] as [$value,$type,$pass])
        $check(['mpn'=>$value]+$base,'mpn',[$type],$pass);
    foreach(['_alg_ean','sc_ean_code','_woosea_ean'] as $field){
        foreach(['0012345678905','00012345678912'] as $ean){
            $item=$base;$item['meta_data'][]=['key'=>$field,'value'=>$ean];
            $check($item,$field,['text'],$ean==='0012345678905');
        }
    }
    foreach([['','empty'],[null,'null']] as [$value,$type]){
        $item=$base;$item['meta_data'][]=['key'=>'_woosea_ean','value'=>$value];
        $check($item,'_woosea_ean',[$type],true);
    }
    verify($ready===15&&$blocked===37,'All 52 preflight cases covered');
    echo "AS-01 preflight: 52 capsule cases, $ready unchanged handoffs, $blocked blocked before import, unknown metadata excluded\n";
    test_preflight_variants();
}

function test_preflight_variants():void{
    $rules=[];$rows=[];
    $link='_wcml_duplicate_of_variation';
    foreach([1=>'en',2=>'nl'] as $parent=>$locale){
        $rules[$parent]=['group'=>'parent','type'=>'variable','locale'=>$locale,'parent_id'=>null,'package'=>null];
        $rules[10+$parent]=['group'=>'bottle','type'=>'variation','locale'=>$locale,'parent_id'=>$parent,'package'=>'ml'];
        $rows[]=['product',['id'=>$parent,'status'=>'publish','name'=>'Fixture','type'=>'variable',
            'variations'=>[10+$parent],'meta_data'=>[['key'=>'volume_ml','value'=>100]]]];
        $rows[]=['variation',['id'=>10+$parent,'status'=>'publish','parent_id'=>$parent,'sku'=>'0003-A',
            'global_unique_id'=>'00000017','mpn'=>'01-F','meta_data'=>[
                ['key'=>'volume_ml','value'=>$parent===1?'0.50':'0.5'],['key'=>$link,'value'=>(string)(13-$parent)]]]];
    }
    $extra=['group'=>'other','type'=>'simple','locale'=>'nl','parent_id'=>null,'package'=>'ml'];
    $rules[3]=$extra;
    $rows[]=['product',['id'=>3,'status'=>'publish','type'=>'simple','name'=>'Other','sku'=>'0004-B',
        'global_unique_id'=>'00012345678905','meta_data'=>[['key'=>'volume_ml','value'=>25]]]];
    $good=fv_catalog_preflight(array_reverse($rows),$rules);
    verify($good['status']==='ready'&&$good['issues']===[],'Unordered bilingual volume, exact decimals and translation links');
    $oneWay=$rows;
    array_pop($oneWay[1][1]['meta_data']);
    verify(fv_catalog_preflight($oneWay,$rules)['status']==='ready','One confirmed link joins both translations');
    $blocked=0;
    $reject=static function(array $batch,array $scope,int $id,string $field,string $code)use(&$blocked):void{
        $report=fv_catalog_preflight($batch,$scope,static fn()=>throw new LogicException('Rejected batch passed through'));
        verify($report['status']==='blocked'&&in_array(compact('id','field','code'),$report['issues'],true),
            'Expected detailed refusal for '.$field.' '.$code);
        $blocked++;
    };
    $reject($rows,[],0,'batch','invalid_scope');
    $reject([],$rules,1,'id','missing');
    $reject([...$rows,null],$rules,0,'record','invalid_row');
    $reject([...$rows,['product',['id'=>99]]],$rules,0,'id','unexpected');
    $scope=$rules;$scope[12]['parent_id']=1;
    $reject($rows,$scope,0,'batch','invalid_scope');
    $scope=$rules;$scope[2]['locale']='en';
    $reject($rows,$scope,0,'batch','invalid_scope');
    $bad=$rows;$bad[0][1]['variations']=[11,11];
    $reject($bad,$rules,1,'variations','mismatch');
    $bad=$oneWay;array_pop($bad[3][1]['meta_data']);
    $reject($bad,$rules,11,$link,'missing_link');
    $scope=$rules;
    $scope[4]=['locale'=>'de']+$rules[1];
    $scope[14]=['locale'=>'de','parent_id'=>4]+$rules[11];
    $bad=$rows;
    $bad[]=['product',['id'=>4,'variations'=>[14]]+$rows[0][1]];
    $bad[]=['variation',['id'=>14,'parent_id'=>4]+$rows[1][1]];
    $reject($bad,$scope,14,$link,'unsupported_group');
    $bad=$rows;$bad[0][1]['meta_data'][]=['key'=>'_alg_ean','value'=>'00012345678905'];
    $reject($bad,$rules,1,'_alg_ean','other_assignment');
    $bad=$rows;$bad[0][1]['name']="\u{00a0}\u{200b}";
    $reject($bad,$rules,1,'name','missing_name');
    $bad=$rows;unset($bad[3][1]['meta_data']);
    $reject($bad,$rules,12,'meta_data','missing');
    $meta=$rows[3][1]['meta_data'];
    foreach([
        ['status','draft','status','not_published'],
        ['parent_id',1,'parent_id','mismatch'],
        ['sku','0004-b','sku','other_assignment'],
        ['sku',"0003-A\0",'sku','invalid_text'],
        ['mpn','02-F','mpn','assignment_conflict'],
        ['global_unique_id','00012345678905','global_unique_id','other_assignment'],
        ['global_unique_id',"00000017\n",'global_unique_id','invalid_text'],
        ['meta_data',null,'meta_data','invalid_list'],
        ['meta_data',['key'=>'volume_ml','value'=>10],'meta_data','invalid_list'],
        ['meta_data',[null],'meta_data','invalid_row'],
        ['meta_data',[$meta[1]],'volume_ml','missing'],
        ['meta_data',[...$meta,['key'=>'volume_ml','value'=>'0.51']],'volume_ml','conflicting_values'],
        ['meta_data',[...$meta,['key'=>'aantal_capsules','value'=>10]],'aantal_capsules','unexpected_unit'],
        ['meta_data',[...$meta,['key'=>'_alg_ean','value'=>'012345678905']],'_alg_ean','other_assignment'],
        ['meta_data',[...$meta,['key'=>'wpseo_global_identifier_values','value'=>[]]],'wpseo_global_identifier_values','unverified_source'],
        ['meta_data',[...$meta,['key'=>'voordeelbundel_items','value'=>1]],'voordeelbundel_items','unverified_source'],
        ['meta_data',[...$meta,['key'=>'_sku','value'=>null]],'_sku','unverified_source'],
        ['acf',[],'acf','unselected_path'],
        ['volume_ml','0.50','volume_ml','unselected_path'],
        ['bundled_items',[['quantity'=>1]],'bundled_items','unverified_source']
    ] as [$key,$value,$field,$reason]){
        $bad=$rows;$bad[3][1][$key]=$value;
        $reject($bad,$rules,12,$field,$reason);
    }
    foreach([0,'0.00','-1','1,5','1e2','3 ml','1.1234567',0.5] as $qty){
        $bad=$rows;$bad[3][1]['meta_data'][0]['value']=$qty;
        $reject($bad,$rules,12,'volume_ml','invalid_quantity');
    }
    foreach([[12,'mismatch'],[3,'mismatch'],[99,'outside_scope'],['11a','invalid_reference']] as [$ref,$code]){
        $bad=$rows;$bad[3][1]['meta_data'][1]['value']=$ref;
        $reject($bad,$rules,12,$link,$code);
    }
    echo "AS-01 preflight: 2 bilingual volume cases accepted, $blocked invalid batches blocked with exact reasons\n";
}
