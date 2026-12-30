<?php
declare(strict_types=1);
use Holomed\FinalVit\TrialRelease as Release;
use Holomed\FinalVit\Supply;
require_once __DIR__.'/finalvit-workspace-lab.php';

function lab_contract(): int {
    $n=0;
    $ok=static function(bool $test,string $why)use(&$n) {
        if (!$test) throw new LogicException($why);
        $n++;
    };
    $deny=static function(callable $fn,string $code)use($ok) {
        try {$fn();} catch (DomainException $e) { $ok($e->getMessage()===$code,$code.' got '.$e->getMessage());return; }
        throw new LogicException('Expected rejection '.$code);
    };
    $now=1800000000;
    [$view,$items]=lab_model($now);
    $cut=lab_cut($view,$now);
    $dec=lab_decision($view,$items,$cut,$now,1);
    $release=Release::build($view,$items,$cut,$dec,$now);
    $ok(Release::digest($release)===Release::digest(Release::build($view,$items,$cut,$dec,$now)),'repeatable sealed input');
    foreach (['nl','en'] as $lang) {
        $rows=$release[$lang]['rows'];
        $ok(array_column(array_column($rows,'availability'),'quantity')===[7,3,4,0,2],'limits and reservations');
        $ok($rows[1]['components']===[['unitId'=>'single','quantity'=>2]],'single component factor');
        $ok(!preg_match('/demo-|one-open|one-packed|asOf|already-debited|physical-ledger/',json_encode($rows)),'private fields');
    }
    $recipes=Supply::recipes($items);$units=[];
    foreach ($view['products'] as $p) foreach($p['units'] as $u) $units[$u['id']]=['revision'=>$p['source']]+$u;
    $balances=Supply::balances($units,$recipes,$cut);
    $ok($balances['double']===3,'pack offer bounded by remaining pieces at the producer');
    $ok(Supply::balances($units,array_reverse($recipes,true),$cut)['double']===3,'independent of catalogue order');
    $last=$cut;$last['holds'][]=['line'=>'six','unit'=>'single','quantity'=>6,'posted'=>false];
    $one=Supply::balances($units,$recipes,$last);
    $ok($one['single']===1 && $one['double']===0,'last unit cannot fill a pack');
    $over=$last;$over['holds'][]=['line'=>'excess','unit'=>'double','quantity'=>1,'posted'=>false];
    $ok(Supply::balances($units,$recipes,$over)['single']===0,'overcommitted quantity never negative');
    $missing=$cut;unset($missing['proof']['single']);
    $ok(Supply::balances($units,$recipes,$missing)['double']===null,'unproven component blocks pack');
    $cart=[['line'=>'a','unit'=>'single','quantity'=>1],['line'=>'b','unit'=>'double','quantity'=>3]];
    $ok(Supply::fits($units,$recipes,$cut,$now,$cart),'one loose and three packs');
    $ok(!Supply::fits($units,$recipes,$cut,$cut['until'],$cart),'observation expired at boundary');
    $ok(!Supply::fits($units,$recipes,$cut,$cut['observed']-1,$cart),'future proof');
    $ok(!Supply::fits($units,$recipes,['complete'=>false]+$cut,$now,$cart),'no coverage');
    $old=$units;$old['single']['asOf']='2020-12-01 10:00:00';
    $older=$cut;$older['proof']['single']['asOf']=$old['single']['asOf'];
    $ok(!Supply::fits($old,$recipes,$older,$now,$cart),'old observation copied into new cut');
    $cart[0]['quantity']=2;
    $ok(!Supply::fits($units,$recipes,$cut,$now,$cart),'cannot overcommit shared stock');
    $cart[0]['quantity']=1;$cart[1]['quantity']=4;
    $ok(!Supply::fits($units,$recipes,$cut,$now,$cart),'cannot sell four packs');
    $bad=$cut;$bad['holds'][1]['quantity']=2;
    $deny(fn()=>Supply::balances($units,$recipes,$bad),'conflicting_hold');
    $ok(Supply::balances($units,$recipes,['complete'=>false]+$cut)===array_fill_keys(array_keys($recipes),null),'coverage gap');
    foreach (['unit','revision','basis','cut','physical','asOf'] as $field) {
        $bad=$cut;$bad['proof']['single'][$field]='wrong';
        $ok(Supply::balances($units,$recipes,$bad)['single']===null,'unproven '.$field);
    }
    $wrong=$units;$wrong['single']['physical']=null;$wrong['single']['free']=100;
    $ok(Supply::balances($wrong,$recipes,$cut)['single']===null,'free report alone is insufficient');
    $wrong=$units;$wrong['single']['groupLimit']=2;
    $ok(Supply::balances($wrong,$recipes,$cut)['single']===2,'group cap');
    $wrong['single']['channelLimit']=0;
    $ok(Supply::balances($wrong,$recipes,$cut)['single']===0,'zero cap');
    $wrong=$units;$wrong['double']['physical']=20;
    $deny(fn()=>Supply::balances($wrong,$recipes,$cut),'virtual_balance');
    $physical=$items;$physical[1]['components']=[];$physical[1]['stockUnit']='own-pack';
    $physical[1]['bundleType']='prepacked';$own=$units;$own['double']['physical']=3;$own['double']['asOf']=$units['single']['asOf'];
    $local=$cut;$local['proof']['double']['physical']=3;$local['proof']['double']['asOf']=$units['single']['asOf'];
    $separate=Supply::balances($own,Supply::recipes($physical),$local);
    $ok($separate['double']===2 && $separate['single']===9,'prepacked stock separate');
    $physical[1]['stockUnit']='stock-single';
    $deny(fn()=>Supply::recipes($physical),'stock');
    $bad=$items;$bad[1]['components'][1]['unitId']='double';
    $deny(fn()=>Supply::recipes($bad),'component');
    $bad=$items;$bad[0]['priceMinor']++;
    $deny(fn()=>Release::build($view,$bad,$cut,$dec,$now),'release');
    foreach (['channel','organizationId','accountId','market'] as $key) {
        $bad=$dec;$bad['scope'][$key]='outside';
        $deny(fn()=>Release::build($view,$items,$cut,$bad,$now),'scope');
    }
    foreach (['changed','withdrawn','none'] as $state) {
        $bad=$view;$bad['products'][0]['state']=$state;
        $deny(fn()=>Release::build($bad,$items,$cut,lab_decision($bad,$items,$cut,$now,2),$now),'selection');
    }
    $bad=$view;$bad['products'][2]['units'][0]['linked']=false;
    $deny(fn()=>Release::build($bad,$items,$cut,lab_decision($bad,$items,$cut,$now,2),$now),'identity');
    return $n;
}
