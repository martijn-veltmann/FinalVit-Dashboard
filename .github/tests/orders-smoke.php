<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require __DIR__.'/../../portal-orders.php';
require __DIR__.'/../../portal-auth.php';
function check(bool $v,string $why):void{if(!$v)throw new RuntimeException($why);}
// Guard against a form policy that produces Origin: null on a legitimate POST.
$form=file_get_contents(__DIR__.'/../../woo-connect.php');
check(!str_contains($form,"header('Referrer-Policy: no-referrer')"),'Woo form uses same-origin response policy');
check(str_contains($form,"fv_page_start('WooCommerce-integratie','Instellingen · Koppelingen · FinalVit',\$error,\$notice);"),'Shared view retains same-origin policy');
check(str_contains($form,'rel="noopener noreferrer"'),'External links retain referrer protection');
$_SERVER['HTTPS']='on';$_SERVER['HTTP_HOST']='mijn.finalvit.com';
$_COOKIE['__Host-fv_form']=str_repeat('a',64);$_POST['csrf']=$_COOKIE['__Host-fv_form'];
$_SERVER['HTTP_ORIGIN']='https://mijn.finalvit.com';fv_form_check();
foreach(['null','https://foreign.example'] as $origin){$_SERVER['HTTP_ORIGIN']=$origin;try{fv_form_check();throw new LogicException('Invalid form origin accepted');}catch(RuntimeException $e){}}
$_SERVER['HTTP_ORIGIN']='https://mijn.finalvit.com';$_POST['csrf']=str_repeat('b',64);
try{fv_form_check();throw new LogicException('Invalid CSRF token accepted');}catch(RuntimeException $e){}
$_POST=[];unset($_COOKIE['__Host-fv_form']);
$dir=sys_get_temp_dir().'/fv-orders-'.bin2hex(random_bytes(6));mkdir($dir,0700);
$admin=['role'=>'admin','must_change'=>0];$member=['role'=>'member','must_change'=>0];
$key='ck_'.str_repeat('a',40);$secret='cs_'.str_repeat('b',40);
$row=['id'=>123,'number'=>'FV-123','status'=>'processing','currency'=>'EUR','date_created_gmt'=>'2026-12-01T10:00:00','date_modified_gmt'=>'2026-12-01T11:00:00','total'=>'10.50','billing'=>['first_name'=>'Fixture','last_name'=>'Customer','country'=>'NL','email'=>'private@example.test','address_1'=>'Private street'],'shipping'=>['country'=>'BE','address_1'=>'Private shipping address'],'order_key'=>'private-order-key','customer_ip_address'=>'192.0.2.1','payment_method_title'=>'iDEAL','transaction_id'=>'private-transaction','line_items'=>[['id'=>1,'product_id'=>34,'variation_id'=>0,'name'=>'Fixture product','sku'=>'F01','quantity'=>2,'total'=>'8.00','total_tax'=>'1.68','meta_data'=>[['value'=>'private-meta']]]],'shipping_lines'=>[['method_title'=>'Parcel','total'=>'2.50']],'shipping_total'=>'2.50','discount_total'=>'0.00','total_tax'=>'1.68','refunds'=>[['id'=>1,'total'=>'-1.00','reason'=>'private reason']]];
try{
 check(fv_woo_read($dir)===null,'Empty configuration');
 $test=static function($c,$id,$q){check($id===null&&$q['_fields']==='id'&&$q['per_page']===1,'Test uses ID only');return ['data'=>[['id'=>123]],'total'=>1,'pages'=>1];};
 try{fv_woo_configure($dir,$member,$key,$secret,$test);throw new LogicException('Member configured connection');}catch(FVOrderException $e){}
 fv_woo_configure($dir,$admin,$key,$secret,$test);$c=fv_woo_read($dir);
 check($c['key']===$key&&$c['secret']===$secret,'Connection saved');check((fileperms(fv_woo_path($dir))&0777)===0600,'Private permission');
 $status=json_encode(fv_woo_status($c));check(!str_contains($status,$key)&&!str_contains($status,$secret),'No keys in status');
 try{fv_woo_configure($dir,$admin,'ck_'.str_repeat('c',40),$secret,static function(){throw new FVOrderException('Denied');});throw new LogicException('Failed test saved');}catch(FVOrderException $e){}
 check(fv_woo_read($dir)['key']===$key,'Preserved old config on failed test');
 $r=fv_order_list($c,['page'=>2,'status'=>'processing','search'=>'FV-123'],static function($c,$id,$q)use($row){check($id===null&&$q['page']===2&&$q['status']==='processing'&&$q['search']==='FV-123'&&!isset($q['after']),'Historical paginated source query');check(!str_contains($q['_fields'],'address')&&!str_contains($q['_fields'],'email'),'No address/email requested');return ['data'=>[$row],'total'=>75,'pages'=>3];});
 check($r['total']===75&&$r['page']===2&&$r['has_next'],'Correct source totals and pagination');
 $o=$r['orders'][0];check($o['id']==='finalvit:woocommerce:123'&&$o['status']==='processing'&&$o['total']==='10.50'&&$o['country']==='BE'&&$o['created_at']==='2026-12-01T10:00:00Z','Canonical identity, status, currency, dates');
 $d=fv_order_detail($c,$o['id'],static function($c,$id,$q)use($row){check($id===123,'Detail uses fixed ID');$fields=explode(',',$q['_fields']);foreach(['line_items','shipping_lines','refunds'] as $f)check(in_array($f,$fields,true),'WooCommerce collection requested as a parent field');check(!str_contains($q['_fields'],'line_items.'),'No unsupported nested collection request');$filtered=$row;foreach(['line_items','shipping_lines','refunds'] as $f)if(!in_array($f,$fields,true))unset($filtered[$f]);return ['data'=>$filtered];});
 check($d['items'][0]['quantity']===2&&$d['items'][0]['source_product_id']==='34'&&$d['refunds'][0]['total']==='-1.00','Product and refund detail');
 try{fv_order_detail($c,$o['id'],static fn()=>['data'=>['id'=>123]]);throw new LogicException('Missing collection silently accepted');}catch(FVOrderException $e){check(str_contains($e->getMessage(),'productregels'),'Missing collection reported clearly');}
 $empty=fv_order_detail($c,$o['id'],static fn()=>['data'=>array_replace($row,['line_items'=>[]])]);check($empty['items']===[],'Genuinely empty order remains empty');
 $serialized=json_encode([$r,$d]);foreach(['private@example.test','Private street','Private shipping address','private-order-key','private-meta','private-transaction','private reason','192.0.2.1'] as $s)check(!str_contains($serialized,$s),'Exclude sensitive unrelated fields');
 check(fv_woo_normalize(array_replace($row,['status'=>'custom-wait']))['status']==='other','Preserve custom source status');
 foreach([['page'=>0],['page'=>'1'],['status'=>'delete'],['search'=>str_repeat('a',161)]] as $bad){try{fv_order_list_query($bad);throw new LogicException('Invalid filter accepted');}catch(InvalidArgumentException $e){}}
 try{fv_order_detail($c,'holomed:woocommerce:123',static function(){throw new LogicException('Unexpected HTTP');});throw new LogicException('Wrong channel accepted');}catch(InvalidArgumentException $e){}
 try{fv_woo_disconnect($dir,$member);throw new LogicException('Member disconnected');}catch(FVOrderException $e){}
 fv_woo_disconnect($dir,$admin);check(fv_woo_read($dir)===null,'Admin disconnect');
 echo "Read-only order adapter: credential storage, role checks, validation, canonical model, data minimisation and pagination OK\n";
}finally{foreach(glob($dir.'/*')?:[] as $f)@unlink($f);@rmdir($dir);}
