<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require __DIR__.'/../../gsc-catalog.php';
require __DIR__.'/../../gsc-data.php';
$d=fv_gsc_product_catalog();$ids=[];$urls=[];$langs=[];$groups=[];
if($d['schema_version']!==1||$d['source']!=='WooCommerce + WPML')throw new RuntimeException('Invalid catalog source');
foreach($d['products'] as $p){
    if(isset($ids[$p['id']])||isset($urls[$p['url']])||!fv_gsc_page($p['url'])||!in_array($p['language'],['en','nl'],true))throw new RuntimeException('Invalid or duplicate product');
    if(($p['language']==='nl')!==str_starts_with($p['url'],'https://finalvit.com/nl/'))throw new RuntimeException('Language path mismatch');
    $ids[$p['id']]=true;$urls[$p['url']]=true;$langs[$p['language']]=($langs[$p['language']]??0)+1;
    if($p['translation_group']===10684)$groups[$p['language']]=$p;
}
if($langs!==['en'=>102,'nl'=>106]&&$langs!==['nl'=>106,'en'=>102])throw new RuntimeException('Incomplete catalog capture');
if(count($groups)!==2||!in_array('Green Pasture',$groups['en']['brands'],true)||!in_array('Green Pasture',$groups['nl']['brands'],true)||$groups['en']['url']===$groups['nl']['url'])throw new RuntimeException('Expected WPML product pair');
echo "Verified bilingual catalog: 208 unique published product URLs\n";
