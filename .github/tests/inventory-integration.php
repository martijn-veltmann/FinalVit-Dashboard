<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);
require_once __DIR__.'/../../portal-inventory.php';
require_once __DIR__.'/../../portal-guided-import.php';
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
    $registered=fv_exact_register($db,$actor,['revision'=>fv_exact_view($db)['revision'],'as_of'=>$when,'rows'=>[
        ['code'=>$a,'description'=>'Fixture A','unit_label'=>'stuk'],
        ['code'=>$b,'description'=>'Fixture B','unit_label'=>'stuk'],
        ['code'=>'legacy-test','description'=>'Obsolete fixture','unit_label'=>'stuk'],
        ['code'=>'gallon-test','description'=>'Liquid fixture','unit_label'=>'GALLO']
    ]]);
    verify($registered['counts']['pending']===4&&fv_inv_read($db)[$b]['quantity']===17,'Registration alone changes no stock');
    verify(fv_inv_import_preview($db,$data)['ready']===0,'Unique SKU is a suggestion, not approval');
    $mapped=fv_exact_save($db,$actor,['revision'=>$registered['revision'],'confirmed'=>true,'changes'=>[
        ['code'=>$a,'decision'=>'link','unit'=>$a],['code'=>$b,'decision'=>'link','unit'=>$b],['code'=>'legacy-test','decision'=>'ignore']
    ]]);
    verify($mapped['counts']['linked']===2&&$mapped['counts']['ignored']===1,'Persistent mappings and ignore decisions');
    $blocked=false;try{fv_exact_save($db,$actor,['revision'=>$mapped['revision'],'confirmed'=>true,'changes'=>[['code'=>'gallon-test','decision'=>'link','unit'=>$b]]]);}catch(InvalidArgumentException $e){$blocked=true;}verify($blocked,'Non-piece units cannot be linked');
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
    verify((int)$db->query('SELECT COUNT(*) FROM fv_inv_exact_map')->fetchColumn()===2,'Persistent mapping');
    verify(fv_inv_import_preview($db,$data)['rows'][1]['status']==='already_imported','Duplicate export idempotent');
    $changed=false;try{fv_inv_import_apply($db,$actor,$data+['confirmed'=>true,'fingerprint'=>$preview['fingerprint']]);}catch(RuntimeException $e){$changed=$e->getMessage()==='inventory_conflict';}
    verify($changed,'Preview fingerprint invalidated after apply');
    verify(fv_inv_view($db,$groups)['import_due']===false,'Recent Exact import visible');
    $changedMeta=fv_exact_register($db,$actor,['revision'=>fv_exact_view($db)['revision'],'as_of'=>gmdate('Y-m-d\TH:i:s\Z',time()-1800),'rows'=>[['code'=>$b,'description'=>'Changed fixture','unit_label'=>'stuk']]]);
    verify($changedMeta['counts']['review']===1&&fv_inv_import_preview($db,$data)['rows'][1]['status']==='source_changed','Changed metadata requires review');
    $fixed=fv_exact_save($db,$actor,['revision'=>$changedMeta['revision'],'confirmed'=>true,'changes'=>[['code'=>$b,'decision'=>'clear']]]);
    verify($fixed['counts']['pending']===1&&fv_inv_read($db)[$b]['quantity']===23&&fv_inv_read($db)[$b]['provenance']['source']==='review','Correction flags old quantity without moving it');
    $ignored=fv_inv_import_preview($db,['as_of'=>$when,'rows'=>[['code'=>'legacy-test','quantity'=>'4']]]);verify($ignored['rows'][0]['status']==='ignored','Ignored rows stay ignored');
    $reg=fv_exact_register($db,$actor,['revision'=>fv_exact_view($db)['revision'],'as_of'=>gmdate('Y-m-d\TH:i:s\Z',time()-1000),'kind'=>'free','rows'=>[['code'=>$a,'description'=>'Fixture A'],['code'=>'reduced-new','description'=>'Reduced new item']]]);
    $rows=array_column($reg['rows'],null,'code');verify($rows[$a]['status']==='linked'&&$rows[$a]['metadata']['unit_label']==='stuk','Reduced layout preserves approved full metadata');
    verify($rows['reduced-new']['metadata']['unit_label']===''&&$rows[$b]['in_latest']===false,'Latest selection and missing unit');
    $hint=fv_exact_save_hints($db,$actor,['revision'=>$reg['revision'],'rows'=>[['code'=>'reduced-new','description'=>'Reduced new item','kind'=>'strong','source_ids'=>['902'],'note'=>'Review fixture'],['code'=>$a,'description'=>'Stale description','kind'=>'outside','source_ids'=>[]]]]);
    verify($hint['saved']===1&&$hint['skipped']===1&&array_column($hint['mapping']['rows'],null,'code')['reduced-new']['hint']['kind']==='strong','Dossier metadata match only');
    $denied=false;try{fv_exact_save($db,$actor,['revision'=>$reg['revision'],'confirmed'=>true,'changes'=>[['code'=>'reduced-new','decision'=>'link','unit'=>$b]]]);}catch(InvalidArgumentException $e){$denied=true;}verify($denied,'Missing unit requires confirmation');
    $mapped=fv_exact_save($db,$actor,['revision'=>$reg['revision'],'confirmed'=>true,'changes'=>[['code'=>'reduced-new','decision'=>'link','unit'=>$b,'pieces_confirmed'=>true]]]);
    verify(array_column($mapped['rows'],null,'code')['reduced-new']['metadata']['unit_confirmed']===true,'Explicit piece confirmation persisted');
    $free=['kind'=>'free','as_of'=>gmdate('Y-m-d\TH:i:s\Z',time()-600),'rows'=>[['code'=>$a,'description'=>'Fixture A','quantity'=>'7'],['code'=>'reduced-new','description'=>'Reduced new item','quantity'=>'-2']]];
    $preview=fv_inv_import_preview($db,$free);verify($preview['ready']===2&&$preview['kind']==='free','Free stock independently eligible, signed values preserved');
    $bad=$free;$bad['rows'][0]['unit_label']='GALLO';verify(fv_inv_import_preview($db,$bad)['rows'][0]['status']==='unit_review','Explicit non-piece free source blocked');
    $bad=$free;$bad['rows'][0]['description']='Another item';verify(fv_inv_import_preview($db,$bad)['rows'][0]['status']==='source_changed','Changed free description blocked');
    $selected=$free;$selected['rows'][1]['skip']=true;
    $selection=fv_inv_import_preview($db,$selected);verify($selection['ready']===1&&$selection['rows'][1]['status']==='excluded'&&$selection['fingerprint']!==$preview['fingerprint'],'Changing selection generates fresh preview');
    $rejected=false;try{fv_inv_import_apply($db,$actor,$selected+['confirmed'=>true,'fingerprint'=>$preview['fingerprint']]);}catch(RuntimeException $e){$rejected=true;}verify($rejected&&fv_inv_free_read($db)===[],'Stale selection cannot be applied');
    $res=fv_inv_import_apply($db,$actor,$free+['confirmed'=>true,'fingerprint'=>$preview['fingerprint']]);verify($res['applied']===2,'Separate free import applied');
    $obs=fv_inv_free_read($db);verify($obs[$a]['quantity']===7&&$obs[$b]['quantity']===-2,'Free values stored separately');
    $physical=fv_inv_read($db);verify($physical[$a]['quantity']===16&&$physical[$b]['quantity']===23&&$physical[$a]['rules']===$u['rules'],'Physical and channel rules unchanged');
    verify(fv_inv_free_aggregate([$a,$b],$obs)['free_stock']===5,'Same-snapshot total only');
    $partial=fv_inv_free_aggregate([$a,$b],[$a=>$obs[$a]]);
    verify($partial['free_stock']===null&&$partial['free_known']===1&&$partial['free_total']===2,'Partial free stock must not invent a total');
    $mixed=$obs;$mixed[$b]['as_of']='2000-01-01 00:00:00';$partial=fv_inv_free_aggregate([$a,$b],$mixed);
    verify($partial['free_stock']===null&&$partial['free_known']===2,'Mixed-date free stock must not invent a total');
    verify(fv_inv_import_preview($db,$free)['rows'][0]['status']==='already_imported','Free import idempotence');
    $freeOld=$free;$freeOld['as_of']=$when;verify(fv_inv_import_preview($db,$freeOld)['rows'][0]['status']==='newer_local','Older free snapshot rejected');
    $correct=fv_exact_save($db,$actor,['revision'=>$mapped['revision'],'confirmed'=>true,'changes'=>[['code'=>'reduced-new','decision'=>'clear']]]);
    verify(fv_inv_free_read($db)[$b]['quantity']===null&&fv_inv_free_read($db)[$b]['status']==='review','Remapping invalidates free observation');
    verify(fv_inv_view($db,$groups)['last_free_import']!==null,'Separate import history visible');
    // The first guided import compares before registering anything.
    $stamp=gmdate('Y-m-d H:i:s',time()-300);
    foreach([1901=>[$a,'en',12],1902=>[$a,'nl',12],1903=>[$b,'en',7],1904=>[$b,'nl',8]] as $sourceId=>[$uid,$lang,$q]){
        $payload=['id'=>$sourceId,'name'=>'Fixture supplement','manage_stock'=>true,'stock_quantity'=>$q,'stock_status'=>'instock'];
        fv_cat_query($db,"INSERT INTO fv_catalog_records(source_id,product_id,unit_id,locale,kind,payload,active,observed_at) VALUES(?,?,?,?,'variation',?,1,?)",[$sourceId,$id,$uid,$lang,fv_cat_json($payload),$stamp]);
    }
    $guided=['kind'=>'free','as_of'=>gmdate('Y-m-d\TH:i:s\Z',time()-200),'rows'=>[['code'=>'guided-a','description'=>'New A code','quantity'=>'8'],['code'=>'guided-b','description'=>'New B code','quantity'=>'6'],['code'=>'guided-gallon','description'=>'Liquid','unit_label'=>'GALLO','quantity'=>'9']]];
    $before=fv_exact_records($db);$beforeStock=fv_inv_read($db);$beforeFree=fv_inv_free_read($db);
    $v=fv_guided_preview($db,$guided);$g=$v['guide'];$targets=array_column($g['targets'],null,'id');
    verify($targets[$a]['website_stock']===12&&$targets[$a]['website_as_of']===$stamp,'Website count is source snapshot, not sum of translations');
    verify($targets[$b]['website_stock']===null&&$targets[$b]['website_status']==='conflict','Conflicting website observations remain unknown');
    verify(fv_exact_records($db)===$before&&fv_inv_read($db)===$beforeStock&&fv_inv_free_read($db)===$beforeFree&&$v['preview']['ready']===0,'Guided comparison is read-only');
    $cmd=$guided+['review_revision'=>$g['revision'],'confirmed'=>true,'code'=>'guided-b','unit'=>$b];
    $denied=false;try{fv_guided_confirm($db,array_replace($actor,['role'=>'member']),$cmd+['pieces_confirmed'=>true]);}catch(RuntimeException $e){$denied=true;}verify($denied,'Guided confirmation admin only');
    $denied=false;try{fv_guided_confirm($db,$actor,$cmd);}catch(InvalidArgumentException $e){$denied=true;}verify($denied&&fv_exact_records($db)===$before,'Missing unit does not get implicitly confirmed');
    $nonpiece=array_replace($cmd,['code'=>'guided-gallon','pieces_confirmed'=>true]);$denied=false;try{fv_guided_confirm($db,$actor,$nonpiece);}catch(InvalidArgumentException $e){$denied=true;}verify($denied,'Explicit incompatible source unit blocked');
    $ok=fv_guided_confirm($db,$actor,$cmd+['pieces_confirmed'=>true]);verify($ok['ok']===true,'Inline confirmation succeeds');
    $saved=fv_exact_records($db);verify($saved['guided-b']['unit']===$b&&$saved['guided-b']['metadata']['unit_label']==='stuk'&&!isset($saved['guided-a']),'Only selected file row registered and linked');
    verify(fv_inv_read($db)===$beforeStock&&fv_inv_free_read($db)===$beforeFree,'Inline confirmation does not write stock');
    $stale=false;try{fv_guided_confirm($db,$actor,$cmd+['pieces_confirmed'=>true]);}catch(RuntimeException $e){$stale=$e->getMessage()==='inventory_conflict';}verify($stale,'Stale guided review rejected');
    $v=fv_guided_preview($db,$guided);verify($v['preview']['ready']===1,'One confirmed link is now ready');
    $replace=$guided+['review_revision'=>$v['guide']['revision'],'confirmed'=>true,'code'=>'guided-a','unit'=>$a,'replace_code'=>$a];
    $denied=false;try{fv_guided_confirm($db,$actor,$replace);}catch(InvalidArgumentException $e){$denied=true;}verify($denied&&fv_exact_records($db)[$a]['unit']===$a&&!isset(fv_exact_records($db)['guided-a']),'Failed correction preserves old link');
    fv_guided_confirm($db,$actor,$replace+['pieces_confirmed'=>true]);$saved=fv_exact_records($db);
    verify($saved[$a]['unit']===null&&$saved['guided-a']['unit']===$a,'Existing mapping replaced atomically');
    verify(fv_inv_read($db)[$a]['quantity']===16&&fv_inv_read($db)[$b]['quantity']===23,'Correction does not move physical stock');
    $v=fv_guided_preview($db,$guided);verify($v['preview']['ready']===2,'Final import remains a separate explicit action');
    fv_cat_query($db,'DELETE FROM fv_catalog_records WHERE source_id IN (1901,1902,1903,1904)',[]);
    echo "Inventory database: stock, reviewed Exact import, guided inline confirmation and independent free stock OK\n";
}
