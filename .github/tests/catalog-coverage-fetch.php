<?php
declare(strict_types=1);
// CI-only Woo responses. Run the normal start, paging, staging and commit path without HTTP.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);

function test_coverage_pages(array $rows):array{
    $fields=array_flip(fv_cat_fields());
    $products=[];$variants=[];$expected=[];
    ksort($rows,SORT_NUMERIC);
    foreach($rows as $id=>[$kind,$payload]){
        verify(($payload['id']??null)===$id&&in_array($kind,['product','variation'],true),'Fixture source and kind');
        $item=array_intersect_key($payload+['status'=>'publish'],$fields);
        $parent=$kind==='variation'?$item['parent_id']:null;
        if($parent===null)$products[]=$item;
        else $variants[$parent][]=$item;
        $expected[$id]=[$kind,fv_cat_json(fv_cat_normalize($item,$kind,$parent))];
    }
    // Product pages come first, then one page per parent in cursor order.
    $pages=array_chunk($products,FV_CAT_PAGE);
    $requests=[];
    foreach($pages as $i=>$batch)$requests[]=[null,$i+1,['rows'=>$batch,'total'=>count($products),'pages'=>count($pages)]];
    ksort($variants,SORT_NUMERIC);
    foreach($variants as $parent=>$batch){
        verify(count($batch)<=100,'One variation page per parent');
        $requests[]=[$parent,1,['rows'=>$batch,'total'=>count($batch),'pages'=>1]];
    }
    return [$requests,$expected];
}

function test_coverage_fetch(PDO $peer,array $rows,?string $refusal=null):void{
    verify(!$peer->inTransaction()&&$peer->query('SELECT DATABASE()')->fetchColumn()==='finalvit_test',
        'Use the disposable coverage database');
    verify(in_array($refusal,[null,'simple_translation_conflict'],true),'Expected coverage outcome');
    verify(in_array(fv_cat_status($peer)['phase'],['not_started','complete','failed'],true),'No pending import');
    [$requests,$expected]=test_coverage_pages($rows);
    $cursor=0;
    $fetch=static function(array $credentials,?int $parent,int $page)use($requests,&$cursor):array{
        verify($credentials===[]&&isset($requests[$cursor]),'Unexpected Woo request');
        [$target,$number,$response]=$requests[$cursor++];
        verify($parent===$target&&$page===$number,'Unexpected Woo parent or page');
        return $response;
    };
    $dir=sys_get_temp_dir().'/holomed-coverage-'.bin2hex(random_bytes(12));
    if(!mkdir($dir,0700))throw new RuntimeException('Coverage lock directory');
    try{
        $status=fv_cat_start($peer,$dir);
        verify($status['expected']===null&&$status['error_code']===null&&$status['staged_products']===0
            &&$status['staged_variations']===0,'Fresh import even after a rejected batch');
        foreach($requests as $i=>[$parent]){
            verify($status['phase']===($parent===null?'products':'variations'),'Expected coverage phase');
            $status=fv_cat_step($peer,$dir,[],$fetch);
            verify($cursor===$i+1&&$status['error_code']===null,'Exactly one successful fetch per step');
        }
        verify($status['phase']==='variations','Final variation cursor scan');
        $status=fv_cat_step($peer,$dir,[],$fetch);
        $productCount=count(array_filter($rows,static fn(array $row)=>$row[0]==='product'));
        verify($status['phase']==='commit'&&$status['expected']===$productCount,'Complete source before commit');
        $staged=[];
        foreach($peer->query('SELECT source_id,kind,payload FROM fv_catalog_stage ORDER BY source_id') as $row)
            $staged[(int)$row['source_id']]=[$row['kind'],$row['payload']];
        verify($staged===$expected,'Every requested product and variation staged with its normalized payload');
        $status=fv_cat_step($peer,$dir,[],$fetch);
        verify(!$peer->inTransaction()&&$status['phase']===($refusal===null?'complete':'failed')
            &&$status['error_code']===$refusal,'Unexpected coverage commit result');
    }finally{
        if(is_file($dir.'/holomed-catalog-import.lock'))unlink($dir.'/holomed-catalog-import.lock');
        rmdir($dir);
    }
}
