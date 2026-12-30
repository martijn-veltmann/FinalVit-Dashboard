<?php
declare(strict_types=1);
// Lab inputs are authored separately from the Node reader. Only the local browser
// replay supplies its own existing presentation fields, never inventory quantities.
use Holomed\FinalVit\TrialRelease as Release;
use Holomed\FinalVit\Supply;
require_once __DIR__.'/../../prototypes/finalvit/holomed/TrialRelease.php';

function lab_model(int $at,array $presentation=[]): array {
    $specs=[
        ['single','product-a',10,'simple'],['double','product-b',null,'virtual'],
        ['flavour-a','product-c',6,'simple'],['flavour-b','product-c',0,'simple'],
        ['flavour-c','product-c',2,'simple']
    ];
    $items=[];$products=[];
    foreach ($specs as $i=>[$id,$parent,$qty,$kind]) {
        $ui=$presentation[$i]??[];
        $titles=$ui['title']??['nl'=>'Proef / één – '.$parent,'en'=>'Trial / one – '.$parent];
        $products[$parent]??=['id'=>$parent,'state'=>'draft','version'=>1,'planned'=>true,
            'problems'=>[],'titles'=>$titles,'source'=>'demo-'.$parent,'units'=>[],'selected'=>[]];
        $products[$parent]['units'][]=['id'=>$id,'physical'=>$qty,'linked'=>true,
            'groupLimit'=>$i===2?5:null,'channelLimit'=>[9,8,4,null,null][$i],
            'asOf'=>$qty===null?null:gmdate('Y-m-d H:i:s',$at-30)];
        $products[$parent]['selected'][]=$id;
        $pairPiece=['unitId'=>'single','quantity'=>1];
        $items[]=['unitId'=>$id,'productId'=>$parent,'package'=>$i===1?'pair':'piece',
            'stockUnit'=>$i===1?null:'stock-'.$id,'bundleType'=>$kind,
            'components'=>$i===1?[$pairPiece,$pairPiece]:[],
            'variantAttributes'=>$i<2?[]:['flavour'=>$id],
            'media'=>$ui['media']??['nl'=>'test.webp','en'=>'test.webp'],
            'priceMinor'=>$ui['priceMinor']??100,'refs'=>$ui['refs']??['nl'=>'nl-'.$i,'en'=>'en-'.$i]];
    }
    return [['target'=>'new.finalvit.com','rights'=>['view'],'products'=>array_values($products)],$items];
}

function lab_cut(array $view,int $at): array {
    $line=['line'=>'one-open','unit'=>'single','quantity'=>1,'posted'=>false];
    $cut=['id'=>'cut-1','scope'=>Release::SCOPE,'complete'=>true,'observed'=>$at-30,'until'=>$at+90,
        'holds'=>[$line,$line,
            ['line'=>'one-packed','unit'=>'double','quantity'=>1,'posted'=>false],
            ['line'=>'already-debited','unit'=>'single','quantity'=>3,'posted'=>true]
        ],'proof'=>[]];
    foreach ($view['products'] as $p) foreach ($p['units'] as $u) {
        $id=$u['id'];
        $cut['proof'][$id]=['unit'=>$id,'revision'=>$p['source'],'basis'=>'physical-ledger',
            'cut'=>$cut['id'],'physical'=>$u['physical'],'asOf'=>$u['asOf']];
    }
    return $cut;
}

// A separate lab reviewer pins the input. This checksum is not production authorization.
function lab_decision(array $view,array $bindings,array $cut,int $at,int $revision): array {
    return ['at'=>$at,'status'=>'released','revision'=>$revision,'scope'=>Release::SCOPE,
        'seal'=>Release::digest([$view,$bindings,$cut,Release::SCOPE,$revision,$at])];
}

function lab_replay(int $at,array $presentation=[]): array {
    [$view,$items]=lab_model($at,$presentation);
    $sets=[];
    foreach (['normal','last','empty','missing','stale','limited','revoked'] as $name) {
        $cut=lab_cut($view,$at);$bindings=$items;
        if ($name==='limited') $bindings=[$items[0],$items[2],$items[3]];
        if ($name==='limited') $cut['holds']=[]; // Separate cut with no active pack offers.
        if ($name==='last'||$name==='empty') $cut['holds'][]=[
            'line'=>'last-units','unit'=>'single','quantity'=>$name==='last'?6:7,'posted'=>false
        ];
        if ($name==='missing') unset($cut['proof']['single']);
        if ($name==='stale') $cut['until']=$at-1;
        foreach ([1,2,3] as $revision) {
            $decision=lab_decision($view,$bindings,$cut,$at,$revision);
            if ($name==='revoked') $decision['status']='withdrawn';
            $sets[$name][$revision]=Release::build($view,$bindings,$cut,$decision,$at);
        }
    }
    return $sets;
}
