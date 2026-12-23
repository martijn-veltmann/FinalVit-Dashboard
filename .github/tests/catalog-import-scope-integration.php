<?php
declare(strict_types=1);
// MariaDB-only AS-01 source isolation test. Called from auth-smoke on the isolated CI DB.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true')exit(1);
require_once __DIR__.'/../../portal-catalog.php';

function test_catalog_import_scope(PDO $db):void{
    fv_cat_schema($db);
    $db->beginTransaction();
    try{
        $now=fv_cat_now();
        $masters=[
            ['woo-p-99001',fv_cat_json(['id'=>'woo-p-99001','name'=>'Fixture imported source']),1],
            ['native-99002',fv_cat_json(['id'=>'native-99002','name'=>'Fixture native-only']),1],
            ['native-99003',fv_cat_json(['id'=>'native-99003','name'=>'Fixture native linked']),1]
        ];
        foreach($masters as [$id,$summary,$active])fv_cat_query($db,'INSERT INTO fv_catalog_master(id,summary,active,updated_at) VALUES(?,?,?,?)',[$id,$summary,$active,$now]);
        foreach([['woo-p-99001:unit','woo-p-99001'],['native-99002:unit','native-99002'],['native-99003:unit','native-99003']] as [$unit,$master]){
            fv_cat_query($db,'INSERT INTO fv_catalog_units(id,product_id,summary,active) VALUES(?,?,?,1)',[$unit,$master,fv_cat_json(['id'=>$unit,'product_id'=>$master])]);
        }
        fv_cat_query($db,"INSERT INTO fv_catalog_records(source_id,product_id,unit_id,locale,kind,payload,active,observed_at) VALUES(99001,'woo-p-99001','woo-p-99001:unit','en','product','{}',1,?)",[$now]);
        fv_cat_query($db,"INSERT INTO fv_catalog_records(source_id,product_id,unit_id,locale,kind,payload,active,observed_at) VALUES(99003,'native-99003','native-99003:unit','en','product','{}',1,?)",[$now]);
        foreach([['master','native-99002'],['unit','native-99002:unit'],['master','native-99003'],['unit','native-99003:unit']] as [$kind,$id]){
            fv_cat_query($db,'INSERT INTO fv_catalog_identity_owners(entity_type,entity_id,origin) VALUES(?,?,?)',[$kind,$id,'native']);
        }
        fv_cat_retire_imported($db);
        $get=static function(string $table,string $id)use($db):int{
            $col=$table==='fv_catalog_records'?'source_id':'id';
            return (int)fv_cat_query($db,"SELECT active FROM $table WHERE $col=?",[$id])->fetchColumn();
        };
        verify($get('fv_catalog_master','woo-p-99001')===0,'Woo-owned master deactivated');
        verify($get('fv_catalog_units','woo-p-99001:unit')===0,'Woo-owned unit deactivated');
        verify($get('fv_catalog_records','99001')===0,'Woo source record deactivated');
        verify($get('fv_catalog_master','native-99002')===1,'Native-only master survived Woo import');
        verify($get('fv_catalog_units','native-99002:unit')===1,'Native-only unit survived Woo import');
        verify($get('fv_catalog_master','native-99003')===1,'Native linked master survived Woo import');
        verify($get('fv_catalog_units','native-99003:unit')===1,'Native linked unit survived Woo import');
        verify(fv_cat_import_owner($db,'master','native-99003')==='native','Native owner not overwritten by source association');
        verify(fv_cat_import_owner($db,'master','woo-p-99001')==='woo','Legacy Woo owner backfilled');
        // Source upsert must restore Woo records but not overwrite a linked native product's accepted facts.
        fv_cat_upsert_imported($db,[
            'woo-p-99001'=>['id'=>'woo-p-99001','name'=>'Imported revised'],
            'native-99003'=>['id'=>'native-99003','name'=>'Imported must not replace native']
        ],[
            'woo-p-99001:unit'=>['id'=>'woo-p-99001:unit','product_id'=>'woo-p-99001','sku'=>'FIX-WOO'],
            'native-99003:unit'=>['id'=>'native-99003:unit','product_id'=>'native-99003','sku'=>'BAD-OVERWRITE']
        ],$now);
        verify($get('fv_catalog_master','woo-p-99001')===1,'Woo master restored by incoming full snapshot');
        verify($get('fv_catalog_units','woo-p-99001:unit')===1,'Woo unit restored by incoming snapshot');
        $nativeMaster=fv_cat_decode((string)fv_cat_query($db,'SELECT summary FROM fv_catalog_master WHERE id=?',['native-99003'])->fetchColumn());
        $nativeUnit=fv_cat_decode((string)fv_cat_query($db,'SELECT summary FROM fv_catalog_units WHERE id=?',['native-99003:unit'])->fetchColumn());
        verify($nativeMaster['name']==='Fixture native linked','Native master facts not overwritten');
        verify(!array_key_exists('sku',$nativeUnit),'Native unit identifiers not overwritten');

    }finally{
        if($db->inTransaction())$db->rollBack();
    }
}
