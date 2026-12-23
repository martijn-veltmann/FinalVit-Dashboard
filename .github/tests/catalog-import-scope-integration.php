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
            ['native-99002',fv_cat_json(['id'=>'native-99002','name'=>'Fixture native-only']),1]
        ];
        foreach($masters as [$id,$summary,$active])fv_cat_query($db,'INSERT INTO fv_catalog_master(id,summary,active,updated_at) VALUES(?,?,?,?)',[$id,$summary,$active,$now]);
        foreach([['woo-p-99001:unit','woo-p-99001'],['native-99002:unit','native-99002']] as [$unit,$master]){
            fv_cat_query($db,'INSERT INTO fv_catalog_units(id,product_id,summary,active) VALUES(?,?,?,1)',[$unit,$master,fv_cat_json(['id'=>$unit,'product_id'=>$master])]);
        }
        fv_cat_query($db,"INSERT INTO fv_catalog_records(source_id,product_id,unit_id,locale,kind,payload,active,observed_at) VALUES(99001,'woo-p-99001','woo-p-99001:unit','en','product','{}',1,?)",[$now]);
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
    }finally{
        if($db->inTransaction())$db->rollBack();
    }
}
