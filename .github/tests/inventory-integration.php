<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);
require_once __DIR__.'/../../portal-inventory.php';
function test_inventory(PDO $db,array $actor):void{
    fv_inv_schema($db);
    $groups=['websites'=>[['id'=>'finalvit','name'=>'FinalVit','type'=>'sales']],'marketplaces'=>[['id'=>'amazon-de','name'=>'Amazon DE','type'=>'sales']],'wholesale'=>[],'other'=>[]];
    $scopes=fv_inv_scope_registry($groups);
    $id='fixture-central';$a='fixture-unit-a';$b='fixture-unit-b';
    // Existing rc.20 values are deliberately not called Exact stock.
    $units=fv_inv_read($db);
    verify($units[$a]['quantity']===0&&$units[$a]['provenance']['source']==='legacy','Preserve old quantity and mark it legacy');
    verify(fv_inv_ceiling(null,[],'channel:finalvit',$scopes)===null,'Unknown remains unknown');
    $rules=['central'=>['ceiling'=>null,'threshold'=>20],'group:websites'=>['ceiling'=>12,'threshold'=>15],'channel:finalvit'=>['ceiling'=>7,'threshold'=>10]];
    $input=['unit'=>$a,'quantity'=>16,'revision'=>$units[$a]['provenance']['revision'],'rules'=>$rules,'rule_revision'=>$units[$a]['rule_revision']];
    fv_inv_save($db,$actor,$input,$groups);
    $u=fv_inv_read($db)[$a];
    verify($u['quantity']===16&&$u['provenance']['source']==='manual','Manual provenance');
    verify(fv_inv_ceiling(16,$u['rules'],'channel:finalvit',$scopes)===7&&fv_inv_ceiling(16,$u['rules'],'channel:amazon-de',$scopes)===16,'Inherited central and channel ceilings');
    verify(fv_inv_ceiling(4,$u['rules'],'channel:finalvit',$scopes)===4,'Ceiling cannot exceed central stock');
    verify(count(fv_inv_view($db,$groups,$id)['alerts'])===3,'Central, group and selected channel alerts');
    verify(count(fv_inv_view($db,$groups,$id)['units'][0]['history'])===2,'Quantity and rule history');
    $stale=false;try{fv_inv_save($db,$actor,$input,$groups);}catch(RuntimeException $e){$stale=$e->getMessage()==='inventory_conflict';}
    verify($stale,'Stale quantity update rejected');
    $denied=false;try{fv_inv_save($db,array_replace($actor,['role'=>'member']),$input,$groups);}catch(RuntimeException $e){$denied=true;}verify($denied,'Member cannot write stock');
    // Simulate older legacy quantities and a later explicit Exact snapshot.
    fv_cat_query($db,'UPDATE fv_catalog_stock SET updated_at=? WHERE unit_id=?',[gmdate('Y-m-d H:i:s',time()-7200),$b]);
    $when=gmdate('Y-m-d\TH:i:s\Z',time()-3600);
    $data=['as_of'=>$when,'rows'=>[['code'=>$a,'quantity'=>'99'],['code'=>$b,'quantity'=>'23'],['code'=>'unmapped-001','quantity'=>'8'],['code'=>'invalid','quantity'=>'-1']]];
    $preview=fv_inv_import_preview($db,$data);
    verify(array_column($preview['rows'],'status')===['newer_local','ready','unmatched','invalid'],'Protect newer manual values; review exact matches');
    $excluded=$data;$excluded['rows'][1]['skip']=true;
    verify(fv_inv_import_preview($db,$excluded)['ready']===0,'Explicitly excluded row not applied');
    $duplicate=$data;$duplicate['rows'][]=['code'=>$b,'quantity'=>'24'];
    verify(fv_inv_import_preview($db,$duplicate)['rows'][1]['status']==='duplicate','Duplicate rows never applied');
    $res=fv_inv_import_apply($db,$actor,$data+['confirmed'=>true,'fingerprint'=>$preview['fingerprint']]);
    verify($res['applied']===1&&$res['skipped']===3,'Apply only reviewed eligible rows');
    $fresh=fv_inv_read($db);
    verify($fresh[$a]['quantity']===16&&$fresh[$b]['quantity']===23&&$fresh[$b]['provenance']['source']==='exact','Exact snapshot imported without overwriting newer local');
    verify($fresh[$a]['rules']===$u['rules'],'Import preserves channel limits');
    verify((int)$db->query('SELECT COUNT(*) FROM fv_inv_exact_map')->fetchColumn()===1,'Persistent mapping');
    verify(fv_inv_import_preview($db,$data)['rows'][1]['status']==='already_imported','Duplicate export idempotent');
    $changed=false;try{fv_inv_import_apply($db,$actor,$data+['confirmed'=>true,'fingerprint'=>$preview['fingerprint']]);}catch(RuntimeException $e){$changed=$e->getMessage()==='inventory_conflict';}
    verify($changed,'Preview fingerprint invalidated after apply');
    verify(fv_inv_view($db,$groups)['import_due']===false,'Recent Exact import visible');
    echo "Inventory database: legacy source, inheritance, alerts, history, conflict and reviewed Exact import OK\n";
}
