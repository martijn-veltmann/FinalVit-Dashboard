<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require __DIR__.'/../../portal-preferences.php';
$valid=['orderColumns'=>['country','status','total'],'favorites'=>['Dashboard','Europese Google-posities'],'workspace'=>'shop-1234567890abcdef','lang'=>'nl','theme'=>'dark','largeText'=>true,'reduceMotion'=>false,'sidebarCollapsed'=>true,'contrast'=>false,'layout'=>[['id'=>'chart','span'=>2,'hidden'=>false]]];
if(fv_pref_validate($valid)!==$valid)throw new RuntimeException('Valid preferences rejected');
foreach([['orderColumns'=>['country','country']],['orderColumns'=>['customer_display']],['orderColumns'=>'status'],['user_id'=>5],['role'=>'admin'],['favorites'=>['Dashboard','Dashboard']],['favorites'=>['unknown']],['workspace'=>'../private'],['theme'=>'blue'],['largeText'=>'true'],['layout'=>[['id'=>'chart','span'=>100,'hidden'=>false]]],['layout'=>[['id'=>'secret','span'=>1,'hidden'=>true]]]] as $bad){
  try{fv_pref_validate($bad);throw new LogicException('Invalid preference accepted');}catch(InvalidArgumentException $e){}
}
echo "Preference schema validates allowed UI fields only\n";
