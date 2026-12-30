<?php
declare(strict_types=1);
// Only included by the disposable CI MariaDB fixture.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);
require_once __DIR__.'/../../portal-catalog-content.php';
function test_catalog_content(PDO $db,array $actor):void{
    fv_cat_schema($db);fv_cat_content_schema($db);
    $id='fixture-central';
    $master=['id'=>$id,'name'=>'Fixture supplement','brand'=>'Fixture','type'=>'variable','source_locale'=>'en','languages'=>['en','nl'],'source_ids'=>[901,902],'unit_count'=>2,'flags'=>[]];
    fv_cat_query($db,'INSERT INTO fv_catalog_master(id,summary,active,updated_at) VALUES(?,?,1,?)',[$id,fv_cat_json($master),fv_cat_now()]);
    foreach(['fixture-unit-a','fixture-unit-b'] as $unit)fv_cat_query($db,'INSERT INTO fv_catalog_units(id,product_id,summary,active) VALUES(?,?,?,1)',[$unit,$id,fv_cat_json(['id'=>$unit,'sku'=>$unit,'attributes'=>[]])]);
    $en=['name'=>'Fixture supplement','description'=>'<p>First line</p><p>Second line</p>','short_description'=>'Short source','business_meta'=>['gebruik'=>['One capsule daily'],'volledige_ingredientenlijst'=>['Fixture ingredient'],'allergenen'=>['Fixture allergen']]];
    $nl=['name'=>'Test supplement','description'=>'<p>Brontest</p>'];
    foreach([901=>['en',$en],902=>['nl',$nl]] as $sourceId=>[$locale,$payload])fv_cat_query($db,"INSERT INTO fv_catalog_records(source_id,product_id,unit_id,locale,kind,payload,active,observed_at) VALUES(?,?,NULL,?,'product',?,1,?)",[$sourceId,$id,$locale,fv_cat_json($payload),fv_cat_now()]);
    $registry=['finalvit'=>['name'=>'FinalVit','locales'=>['en','nl']],'amazon-de'=>['name'=>'amazon.de','locales'=>['de']]];
    fv_cat_save_plan($db,$actor,$id,['finalvit','amazon-de'],$registry);
    $detail=static fn()=>fv_cat_detail($db,$id);
    $context=static fn(string $l,string $c='')=>fv_cat_text_context($detail(),$l,$c,$registry);
    $save=static function(string $l,string $c,array $fields,string $state='draft')use($db,$actor,$id,$registry,$context){
        $ctx=$context($l,$c);fv_cat_text_save($db,$actor,$id,$l,$c,['fields'=>$fields,'state'=>$state,'reviewed'=>$state==='approved','revision'=>$ctx['revision'],'basis_hash'=>$ctx['basis_hash']],$registry);
    };
    verify(fv_cat_list($db)[0]['stock']===null,'Unknown stock is not zero');
    fv_cat_save_stock($db,$actor,'fixture-unit-a',0);
    verify(fv_cat_list($db)[0]['stock']===null,'Partially known stock is not a total');
    fv_cat_save_stock($db,$actor,'fixture-unit-b',17);
    verify(fv_cat_list($db)[0]['stock']===17&&$detail()['units'][0]['stock']===0,'Variant quantities summed only when all known');
    $denied=false;try{fv_cat_save_stock($db,$actor,'fixture-unit-b',-1);}catch(InvalidArgumentException $e){$denied=true;}verify($denied,'Negative stock denied');
    $denied=false;try{fv_cat_save_stock($db,array_replace($actor,['role'=>'member']),'fixture-unit-b',99);}catch(RuntimeException $e){$denied=true;}verify($denied,'Member cannot change stock');
    verify($context('en')['fields']['description']==="First line\nSecond line"&&$context('en')['fields']['usage']==='One capsule daily','Imported source normalized, raw retained');
    verify($context('nl')['status']==='imported'&&$context('de')['status']==='missing','Import and missing translation distinguished');
    verify($context('de','amazon-de')['needs_central']===true,'Create central translation before channel override');
    $overview=fv_cat_content_overview($detail(),$registry);
    verify(count($overview['scopes'])===3&&in_array('de',array_column($overview['scopes'][0]['rows'],'locale'),true),'Channel language needs derived');
    $de=$context('de')['fields'];$de['title']='Test Nahrungsergänzung';$de['description']='Deutscher Entwurf';
    $save('de','',$de,'approved');
    verify($context('de')['status']==='approved'&&!$context('de')['stale'],'Reviewed central language saved');
    verify($context('de','amazon-de')['status']==='inherited'&&$context('de','amazon-de')['fields']===$de,'Channel inherits central translation');
    $override=$de;$override['title']='Test für Amazon';$save('de','amazon-de',$override);
    verify($context('de')['fields']===$de&&$context('de','amazon-de')['fields']===$override,'Override does not mutate central text');
    $previous=$context('de');$changed=$context('en')['fields'];$changed['title']='Fixture revised';$save('en','',$changed,'approved');
    verify($context('de')['stale']&&$context('de','amazon-de')['stale'],'Source changes flag dependent versions');
    verify($context('nl')['stale']&&$context('nl','finalvit')['stale'],'Central source edit flags imported and inherited translations too');
    verify(fv_cat_content_list($db,fv_cat_list($db))[0]['name']==='Fixture revised','Approved central name visible');
    verify(fv_cat_detail($db,$id)['records'][0]['payload']===$en,'Source payload unchanged');
    $conflict=false;try{fv_cat_text_save($db,$actor,$id,'de','',['fields'=>$de,'state'=>'draft','revision'=>$previous['revision'],'basis_hash'=>$previous['basis_hash']],$registry);}catch(RuntimeException $e){$conflict=$e->getMessage()==='catalog_text_conflict';}
    verify($conflict,'Stale save rejected');
    $fresh=$context('de');$invalid=false;try{fv_cat_text_save($db,$actor,$id,'de','',['fields'=>$de,'state'=>'approved','reviewed'=>false,'revision'=>$fresh['revision'],'basis_hash'=>$fresh['basis_hash']],$registry);}catch(InvalidArgumentException $e){$invalid=true;}verify($invalid,'Explicit review required');
    $save('de','',$de,'approved');
    verify(!$context('de')['stale']&&$context('de','amazon-de')['stale'],'Central review clears central stale only; channel review remains');
    verify((int)$db->query('SELECT COUNT(*) FROM fv_catalog_text_versions')->fetchColumn()===4,'Every saved text version retained');
    foreach([$master['name'],$changed['title'],$de['title']] as $query){
        $found=fv_cat_candidates($db,$query,true);
        verify($found['total']===1&&$found['rows'][0]['id']===$id&&$found['rows'][0]['name']===$changed['title'],'Source name and approved central titles find the same product under its reviewed name');
    }
    verify(fv_cat_candidates($db,$override['title'],true)['total']===0,'A draft channel title is not a central catalogue name');
    $ctx=$context('de');$config=['key'=>'fixture-not-a-real-key-0000','model'=>'fixture-model','day'=>1,'month'=>2];
    $payload=fv_cat_ai_payload($config,$ctx,'','Keep it neutral');
    verify($payload['store']===false&&!str_contains(fv_cat_json($payload),$config['key']),'AI payload excludes secret and disables response storage');
    $candidate=$ctx['basis_fields'];$candidate['title']='Testübersetzung';
    $response=['status'=>'completed','output'=>[['type'=>'message','status'=>'completed','content'=>[['type'=>'output_text','text'=>fv_cat_json($candidate)]]]]];
    verify(fv_cat_ai_parse($response,$ctx)===$candidate,'Structured suggestion parsed without writes');
    $bad=$candidate;$bad['usage']='';$response['output'][0]['content'][0]['text']=fv_cat_json($bad);
    $rejected=false;try{fv_cat_ai_parse($response,$ctx);}catch(RuntimeException $e){$rejected=true;}verify($rejected,'AI missing a source field is rejected');
    fv_cat_ai_reserve($db,$config,$id);$limited=false;try{fv_cat_ai_reserve($db,$config,$id);}catch(RuntimeException $e){$limited=$e->getMessage()==='catalog_ai_limit';}
    verify($limited,'Daily AI attempts limit enforced before network');
    verify((int)$db->query('SELECT COUNT(*) FROM fv_catalog_ai_attempts')->fetchColumn()===1,'Only reserved request counted');
    verify($context('de')['fields']===$de,'AI proposal does not overwrite existing text');
    echo "Catalogue database: quick stock, text revisions, stale review, inheritance and AI request limits OK\n";
}
