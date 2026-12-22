<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);
require_once __DIR__.'/../../portal-media.php';
function test_media(PDO $db,array $actor):void{
    fv_media_schema($db);
    $id='fixture-central';$variant='fixture-unit-a';
    $registry=['finalvit'=>['name'=>'FinalVit','type'=>'sales','locales'=>['en','nl']],'amazon-de'=>['name'=>'Amazon DE','type'=>'sales','locales'=>['de']]];
    $a='https://finalvit.com/wp-content/uploads/fixture-main.webp';$b='https://finalvit.com/wp-content/uploads/fixture-gallery.webp';$c='https://finalvit.com/wp-content/uploads/fixture-variant.webp';$g='https://finalvit.com/wp-content/uploads/fixture-google.webp';
    $asset=static fn(string $url)=>'s-'.hash('sha256',$url);
    $aid=$asset($a);$bid=$asset($b);$cid=$asset($c);$gid=$asset($g);
    $en=['name'=>'Fixture supplement','description'=>'Fixture description','slug'=>'fixture-english','images'=>[['id'=>100,'src'=>$a,'alt'=>'English image'],['id'=>101,'src'=>$b,'alt'=>'English gallery']],'business_meta'=>['google_feed_image'=>['104'],'_google_feed_image'=>['field_fixture'],'feed_title'=>['Original shopping title'],'_feed_title'=>['field_title'],'_yoast_wpseo_focuskw'=>['fixture keyword']]];
    $nl=['name'=>'Test supplement','slug'=>'test-nederlands','images'=>[['id'=>100,'src'=>$a,'alt'=>'Nederlandse afbeelding']],'business_meta'=>['_feed_title'=>['field_title'],'_google_feed_image'=>['field_fixture']]];
    foreach([901=>$en,902=>$nl] as $sourceId=>$payload)fv_cat_query($db,'UPDATE fv_catalog_records SET payload=? WHERE source_id=?',[fv_cat_json($payload),$sourceId]);
    fv_cat_query($db,"INSERT INTO fv_catalog_records(source_id,product_id,unit_id,locale,kind,payload,active,observed_at) VALUES(903,?,?,?,'variation',?,1,?)",[$id,$variant,'en',fv_cat_json(['id'=>903,'image'=>['id'=>103,'src'=>$c,'alt'=>'Variant image']]),fv_cat_now()]);
    $d=static fn()=>fv_cat_detail($db,$id);
    $view=static fn(string $u='',string $ch='',string $l='')=>fv_media_view($db,$d(),$registry,$u,$ch,$l);
    $v=$view();verify($v['effective']['main']===$aid&&$v['effective']['gallery']===[$bid]&&$v['effective']['google']===$aid,'Imported main and gallery, unresolved Google fallback candidate');
    verify(in_array('source_google_unresolved',$v['effective']['warnings'],true),'Unresolved Google attachment flagged');
    fv_cat_query($db,'INSERT INTO fv_media_source_attachments(source_id,url,alt_text,observed_at) VALUES(104,?,?,?)',[$g,'Unverified language text',fv_cat_now()]);
    $v=$view();verify($v['effective']['google']===$gid&&!in_array('source_google_unresolved',$v['effective']['warnings'],true),'Known attachment ID resolves separate Google image');
    verify($view($variant,'','nl')['effective']['main']===$cid,'Variant image falls back to canonical variant before product');
    verify($view('','amazon-de','')['alt_locale']==='de','Shared image context works for foreign-language channel');
    $save=static function(string $action,array $fields,string $u='',string $ch='',string $l='')use($db,$actor,$id,$registry,$view){
        return fv_media_save($db,$actor,['id'=>$id,'unit'=>$u,'channel'=>$ch,'locale'=>$l,'action'=>$action,'revision'=>$view($u,$ch,$l)['revision']]+$fields,$registry);
    };
    $initial=$view()['revision'];
    $res=$save('images_save',['rule'=>['main'=>$bid,'gallery'=>[$aid,$cid],'google'=>'website']]);
    verify($res['effective']['main']===$bid&&$res['effective']['gallery']===[$aid,$cid]&&$res['effective']['google']===$bid,'Central override and ordered gallery with Google fallback');
    verify($view($variant)['effective']['main']===$cid&&$view($variant)['effective']['google']===$cid,'Effective Google follows variant website image');
    verify(fv_media_list($db,fv_cat_content_list($db,fv_cat_list($db)))[0]['image']===$b,'Central main shown in product list');
    $v=$save('images_save',['rule'=>['main'=>$aid,'gallery'=>[],'google'=>$gid]],$variant,'finalvit','nl');
    verify($v['effective']['main']===$aid&&$v['effective']['gallery']===[]&&$v['effective']['google']===$gid,'Variant channel and language-specific overrides');
    verify($view($variant,'finalvit','en')['effective']['main']===$cid,'Override does not affect other locale');
    $conflict=false;try{fv_media_save($db,$actor,['id'=>$id,'unit'=>'','channel'=>'','locale'=>'','action'=>'images_save','revision'=>$initial,'rule'=>['main'=>null,'gallery'=>null,'google'=>null]],$registry);}catch(RuntimeException $e){$conflict=$e->getMessage()==='media_conflict';}
    verify($conflict,'Stale image edits rejected');
    $alt=$save('alt_save',['asset'=>$aid,'value'=>'Nederlandse productfoto'],'','','nl');
    $byId=array_column($alt['assets'],null,'id');verify($byId[$aid]['effective_alt']==='Nederlandse productfoto','Localized alt saved');
    $byId=array_column($view('','','en')['assets'],null,'id');verify($byId[$aid]['effective_alt']==='English image','English source alt unchanged');
    $byId=array_column($view('','','de')['assets'],null,'id');verify($byId[$aid]['effective_alt']==='','Do not invent or inherit foreign-language alt');
    $seo=$save('seo_save',['fields'=>['focus_keyword'=>'test product','slug'=>'test-product','shopping_title'=>'Test shopping','shopping_description'=>'Test description']],'','finalvit','nl');
    verify($seo['seo']['fields']['slug']==='test-product'&&$seo['seo']['fields']['shopping_title']==='Test shopping','Localized channel SEO and feed fields');
    verify($view('','','nl')['seo']['fields']['slug']==='test-nederlands','Central slug remains separate');
    verify($view('','','nl')['seo']['fields']['shopping_title']!=='field_title','ACF field references are not content');
    verify($view('','','en')['seo']['fields']['shopping_title']==='Original shopping title','Existing feed title preserved');
    $bad=false;try{$save('seo_save',['fields'=>['focus_keyword'=>null,'slug'=>'https://example.test/','shopping_title'=>null,'shopping_description'=>null]],'','','nl');}catch(InvalidArgumentException $e){$bad=true;}verify($bad,'URL slug cannot contain a destination URL');
    $encoded='UklGRjIAAABXRUJQVlA4ICYAAABwAQCdASoQABAAAIAOJYwCdAF1AAD+/uWlCMNGv8b/Vr5MhwAAAA==';
    $up=fv_media_upload($db,$actor,['id'=>$id,'data'=>$encoded,'filename'=>'fixture-product.webp']);
    verify(!$up['duplicate']&&fv_media_upload($db,$actor,['id'=>$id,'data'=>$encoded,'filename'=>'fixture-product.webp'])['duplicate'],'Valid WebP stored and deduplicated');
    verify((int)$db->query('SELECT COUNT(*) FROM fv_media_assets')->fetchColumn()===1,'Only one binary image stored');
    $bad=false;try{fv_media_upload($db,$actor,['id'=>$id,'data'=>base64_encode('<svg onload="alert(1)"/>'),'filename'=>'fixture-product.webp']);}catch(InvalidArgumentException $e){$bad=true;}verify($bad,'Non-WebP rejected');
    $bad=false;try{fv_media_upload($db,array_replace($actor,['role'=>'member']),['id'=>$id,'data'=>$encoded,'filename'=>'fixture-product.webp']);}catch(RuntimeException $e){$bad=true;}verify($bad,'Member cannot upload');
    verify(fv_cat_detail($db,$id)['records'][0]['payload']===$en,'Media and SEO did not alter source payload');
    verify((int)$db->query('SELECT COUNT(*) FROM fv_media_versions')->fetchColumn()===4,'Profile edits have append-only history');
    echo "Media database: source images, inheritance, variant gallery, alt, SEO, WebP, permissions and revisions OK\n";
}
