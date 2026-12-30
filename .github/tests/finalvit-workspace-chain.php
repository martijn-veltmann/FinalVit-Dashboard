<?php
declare(strict_types=1);
// Extends the disposable MariaDB job. Run only after the base workspace assertions.
use Holomed\FinalVit\TrialRelease as Release;
require_once __DIR__.'/finalvit-workspace-supply.php';

function lab_chain(PDO $db,array $actor,array $groups,array $rights,callable $access):void {
    if (PHP_SAPI!=='cli'||getenv('GITHUB_ACTIONS')!=='true'||getenv('CI')!=='true'
        ||$db->query('SELECT DATABASE()')->fetchColumn()!=='fv_workspace_test') throw new RuntimeException('fixture only');
    $at=time();
    [$sample,$bindings]=lab_model($at);
    $now=gmdate('Y-m-d H:i:s',$at-30);$masters=[];$units=[];$source=5000;
    $read=static fn()=>fv_web_read($db,$groups,$rights);
    $byId=static fn()=>array_column($read()['products'],null,'id');
    $save=static fn($input)=>fv_web_change($db,$actor,$groups,$rights,$input,$access);
    foreach ($sample['products'] as $p) {
        $id=$p['id'];
        $masters[$id]=['id'=>$id,'name'=>$p['titles']['nl'],'source_locale'=>'nl','flags'=>[],
            'type'=>count($p['units'])>1?'variable':'simple','brand'=>'Fixture'];
        foreach ($p['units'] as $unit) {
            $uid=$unit['id'];
            $units[$uid]=['id'=>$uid,'product_id'=>$id,'sku'=>'sample-'.$uid,'attributes'=>[],'languages'=>['nl','en']];
        }
    }
    fv_cat_upsert_imported($db,$masters,$units,$now);
    foreach ($sample['products'] as $p) {
        $id=$p['id'];
        fv_cat_query($db,'INSERT INTO fv_catalog_plans(product_id,channels,updated_by,updated_at) VALUES(?,?,1,?)',
            [$id,fv_cat_json(['finalvit']),$now]);
        foreach ($p['titles'] as $locale=>$title) {
            $simple=count($p['units'])===1;
            fv_cat_query($db,"INSERT INTO fv_catalog_records VALUES(?,?,?,?,'product',?,1,?)",
                [++$source,$id,$simple?$p['units'][0]['id']:null,$locale,fv_cat_json(['name'=>$title]),$now]);
            if (!$simple) foreach ($p['units'] as $u) {
                fv_cat_query($db,"INSERT INTO fv_catalog_records VALUES(?,?,?,?,'variation','{}',1,?)",
                    [++$source,$id,$u['id'],$locale,$now]);
            }
        }
        foreach ($p['units'] as $u) {
            if ($u['physical']!==null) fv_cat_query($db,'INSERT INTO fv_catalog_stock VALUES(?,?,?,1)',[$u['id'],$u['physical'],$now]);
            foreach (['group:websites'=>'groupLimit','channel:finalvit'=>'channelLimit'] as $key=>$field)
                if ($u[$field]!==null) fv_cat_query($db,'INSERT INTO fv_inv_rules(unit_id,scope_id,ceiling,threshold) VALUES(?,?,?,NULL)',
                    [$u['id'],$key,$u[$field]]);
        }
        $save(['id'=>$id,'action'=>'edit','version'=>0,'position'=>10,'units'=>$p['selected'],'source'=>$byId()[$id]['source']]);
    }
    $view=$read();$cut=lab_cut($view,$at);
    $decision=lab_decision($view,$bindings,$cut,$at,1);
    $frozen=Release::build($view,$bindings,$cut,$decision,$at);
    tested($frozen['nl']['manifest']['rowCount']===5 && $frozen['en']['manifest']['rowCount']===5,'five approved rehearsal bindings per language');
    $before=$byId()['product-a'];
    fv_cat_upsert_imported($db,$masters,$units,$now);
    tested($byId()['product-a']['state']==='draft','equivalent import retains selection');
    fv_cat_query($db,"UPDATE fv_catalog_records SET payload=? WHERE product_id='product-c' AND unit_id='flavour-c' AND locale='nl'",
        [fv_cat_json(['version'=>'new'])]);
    tested($byId()['product-c']['state']==='changed','changed translation payload invalidates selection even with unchanged title');
    $units['single']['sku']='reimported';
    fv_cat_upsert_imported($db,$masters,$units,$now);
    tested($byId()['product-a']['state']==='changed','changed import requires review');
    refuses(static fn()=>Release::build($read(),$bindings,$cut,$decision,$at),'release','old approval cannot release new input');
    $save(['id'=>'product-a','version'=>1,'action'=>'withdraw','source'=>$byId()['product-a']['source']]);
    $view2=$read();
    refuses(static fn()=>Release::build($view2,$bindings,$cut,lab_decision($view2,$bindings,$cut,$at,2),$at),
        'selection','withdrawn choice cannot be released');
    $withdrawn=Release::build($view2,[],[],['status'=>'withdrawn']+$decision,$at);
    tested(Release::build($view,$bindings,$cut,$decision,$at)==$frozen,'frozen revision survives reimport unchanged');
    tested($before['units'][0]['physical']===10 && $byId()['product-a']['units'][0]['physical']===10,'publication and reimport leave physical stock intact');
    $out=getenv('RUNNER_TEMP');
    if (!is_string($out)||!is_dir($out)) throw new RuntimeException('temporary output required');
    $file=fopen($out.'/fv-lab-pair.json','xb');
    if (!$file) throw new RuntimeException('temporary output failed');
    fwrite($file,fv_cat_json(['at'=>$at,'frozen'=>$frozen,'withdrawn'=>$withdrawn]));
    fclose($file);
}
