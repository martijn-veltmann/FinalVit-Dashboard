<?php
declare(strict_types=1);
// Server-held scan observations are durable in the authenticated private queue.
// GitHub remains a read-only baseline; no write token is required.
function fv_scan_state(string $dir):array{
    $file=$dir.'/price-scan-requests.json';
    if(is_link($file)||!is_file($file)||filesize($file)>4000000)return ['requests'=>[]];
    try{$x=json_decode((string)file_get_contents($file),true,64,JSON_THROW_ON_ERROR);return is_array($x)&&is_array($x['requests']??null)?$x:['requests'=>[]];}catch(Throwable $e){return ['requests'=>[]];}
}
function fv_scan_merge(array $data,array $state):array{
    $pm=&$data['competitors']['price_monitor'];
    if(!is_array($pm))return $data;
    $catalog=fv_scan_catalog($pm);
    $obs=$pm['observations']??[];$keys=[];$exact=[];
    $key=static fn($o)=>($o['product_id']??'').'|'.($o['source_url']??'').'|'.($o['market']??'');
    foreach($obs as $o){
        $k=$key($o);$keys[$k.'|'.($o['observed_at']??'').'|'.($o['match_status']??'')]=true;
        if(($o['match_status']??'')==='exact'&&(!isset($exact[$k])||strcmp((string)($o['observed_at']??''),(string)($exact[$k]['observed_at']??''))>=0))$exact[$k]=$o;
    }
    $jobs=$state['requests']??[];
    usort($jobs,static fn($a,$b)=>strcmp((string)($a['finished_at']??''),(string)($b['finished_at']??'')));
    foreach($jobs as $job){
        if(!in_array($job['status']??'',['completed','partial'],true)||($job['result']['mode']??'')!=='server_scan')continue;
        $approved=($job['import_approval']['status']??'')==='imported_local'?($job['import_approval']['indices']??[]):[];
        foreach($job['result']['results']??[] as $i=>$v){
            if(!is_array($v)||!is_numeric($v['price']??null)||!is_string($v['source_url']??null)||!is_string($v['checked_at']??null))continue;
            try{$url=fv_scan_url($v['source_url']);}catch(Throwable $e){continue;}
            $domain=preg_replace('/^www\./','',strtolower((string)parse_url($url,PHP_URL_HOST)));
            $market=preg_match('/^[A-Z]{2}$/D',(string)($v['market']??''))?$v['market']:'';
            $currency=preg_match('/^[A-Z]{3}$/D',(string)($v['currency']??''))?$v['currency']:'';
            if(($v['status']??'')==='unmatched')continue;
            if(($v['status']??'')==='rejected'){
                $requested=$v['requested_url']??'';
                if($market!==''&&is_string($requested)&&$requested!==''){
                    $check=['url'=>$requested,'market'=>$market,'status'=>'wrong_product','checked_at'=>$v['checked_at'],'final_url'=>$url,'note'=>$v['note']??'Productidentiteit wijkt af'];
                    $pm['source_checks'][]=$check;
                }
                continue;
            }
            $g=fv_scan_gtin($v['barcode']??'');$matches=$catalog[$g]??[];$id=(string)($v['product_id']??'');
            $verified=($v['status']??'')==='exact'&&count($matches)===1&&($matches[0]['id']??'')===$id&&$market!==''&&$currency!=='';
            $o=['product_id'=>$id,'source_url'=>$url,'domain'=>$domain,'market'=>$market,'currency'=>$currency,'price'=>(float)$v['price'],'stock'=>$v['stock']??'unknown','observed_at'=>$v['checked_at'],'external_gtin'=>$v['barcode']??'','external_title'=>$v['title']??'','price_kind'=>'single_variant','match_status'=>'candidate','match_basis'=>$v['note']??'','price_basis'=>'Direct server scan; public product/variant price; checkout not verified','scan_request_id'=>$job['id']];
            $k=$key($o);$prior=$exact[$k]??null;
            $unchanged=$prior&&(float)$prior['price']===(float)$o['price']&&($prior['currency']??'')===$currency&&($prior['stock']??'unknown')===$o['stock'];
            if($verified&&($unchanged||in_array($i,$approved,true))){
                $o['match_status']='exact';
                if(!$prior||strcmp($o['observed_at'],(string)$prior['observed_at'])>=0)$exact[$k]=$o;
            }elseif($verified){$o['match_basis'].=' · Wacht op goedkeuring voor opname in de prijslijst.';}
            $dedup=$k.'|'.$o['observed_at'].'|'.$o['match_status'];
            if(!isset($keys[$dedup])){$obs[]=$o;$keys[$dedup]=true;}
        }
    }
    $pm['observations']=$obs;
    $pm['local_scan_storage']='private server queue; merged into live snapshot; GitHub baseline unchanged';
    return $data;
}
