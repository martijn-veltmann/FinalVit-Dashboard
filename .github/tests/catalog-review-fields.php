<?php
declare(strict_types=1);
// Only the synthetic, bilingual, simple product in the existing AS-01 fixture.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('GITHUB_ACTIONS')!=='true')exit(1);

function test_review_fields(PDO $db,array $rows,int $en,int $nl,callable $open,callable $import,
    callable $state,callable $read,callable $submit):void{
    $original=$rows;
    $raw=[];
    foreach([$en,$nl] as $source){
        // Use the real allowlist and meta conversion before staging these two sources.
        $raw[$source]=array_replace($rows[$source][1],[
            'status'=>'publish','mpn'=>'001-M','brands'=>[['id'=>1,'name'=>'Fixture brand']],
            'attributes'=>[['name'=>'Pack','options'=>['60 capsules','1 bottle']]],
            'price'=>'13.50','regular_price'=>'13.50','sale_price'=>'','on_sale'=>false,
            'date_on_sale_from_gmt'=>null,'date_on_sale_to_gmt'=>null,'date_modified_gmt'=>'2026-01-01T10:00:00',
            'manage_stock'=>true,'stock_quantity'=>45,'stock_status'=>'instock','backordered'=>false,
            'meta_data'=>[
                ['key'=>'aantal_capsules','value'=>'60'],['key'=>'_alg_ean','value'=>'0012345678905'],
                ['key'=>'ingredienten','value'=>'Synthetic composition'],
            ],
        ]);
    }
    $load=static function()use(&$rows,&$raw,$en,$nl,$import):void{
        foreach([$en,$nl] as $id)$rows[$id][1]=fv_cat_normalize($raw[$id],'product');
        $import($rows);
    };
    $load();
    $entry=static fn($id)=>fv_cat_query($db,'SELECT payload FROM fv_catalog_records WHERE source_id=?',[$id])->fetchColumn();
    $baseline=$open();
    $subject=test_review_subject($baseline);
    $prior=$read();
    $request=bin2hex(random_bytes(16));
    $saved=null;
    // A changed source must be persisted even when the approval remains applicable.
    $keep=static function(string $case,int $source,string $before)use($open,$state,$entry,&$rows,$baseline,$subject,
        $request,$submit,$read,$prior,&$saved):void{
        $payload=$entry($source);
        verify($payload!==$before&&$payload===fv_cat_json($rows[$source][1]),'Source actually changed: '.$case);
        $fresh=$open();
        verify($fresh===$baseline&&test_review_subject($fresh)===$subject,'Same assignment and revisions: '.$case);
        $snapshot=$state();
        $result=$submit($baseline,$request,'approve');
        if($saved===null){
            $saved=$read();
            $id=test_review_winner($prior,$saved,$subject,$baseline['access']['user'],$request,'approve');
            verify($result===['status'=>'stored','id'=>$id],'Open review survived the first price update');
        }else{
            $id=(int)$saved[array_key_last($saved)]['id'];
            verify($result===['status'=>'replayed','id'=>$id],'Existing decision survived: '.$case);
        }
        test_review_refusal('review_decided',static fn()=>$submit($fresh,bin2hex(random_bytes(16)),'approve'));
        verify($state()===$snapshot&&$read()===$saved,'No duplicate or side effects: '.$case);
    };
    $updates=['price'=>'12.95','regular_price'=>'14.95','sale_price'=>'12.95','on_sale'=>true,
        'date_on_sale_from_gmt'=>'2026-01-03T00:00:00','date_on_sale_to_gmt'=>'2026-01-04T00:00:00',
        'stock_quantity'=>0,'stock_status'=>'outofstock','backordered'=>true,'date_modified_gmt'=>'2026-01-03T12:15:00'];
    foreach($updates as $key=>$value){
        $id=in_array($key,['sale_price','on_sale','stock_quantity','backordered'],true)?$nl:$en;
        $before=$entry($id);
        $raw[$id][$key]=$value;
        $load();
        $keep($key,$id,$before);
    }
    $before=$entry($nl);
    $raw[$nl]['stock_quantity']=null;
    $load();
    $keep('unknown source quantity',$nl,$before);
    verify(array_key_exists('stock_quantity',fv_cat_decode($entry($nl)))&&fv_cat_decode($entry($nl))['stock_quantity']===null,
        'Unknown source stock stays unknown');
    $before=$entry($nl);
    unset($raw[$nl]['price']);
    $load();
    $keep('omitted price',$nl,$before);
    $before=$entry($nl);
    $raw[$nl]['price']='13.50';
    $load();
    $keep('price present again',$nl,$before);
    $before=$entry($en);
    $raw[$en]['attributes'][0]=array_reverse($raw[$en]['attributes'][0],true);
    $load();
    $keep('nested object order in source and unit',$en,$before);
    // The usual normalizer already imposes top-level order. Exercise a reordered staged record too.
    $before=$entry($nl);
    $rows[$nl][1]=array_reverse($rows[$nl][1],true);
    $import($rows);
    $keep('top-level field order',$nl,$before);
    $load();
    verify($open()===$baseline,'Restoring the original key order preserves both revisions');
    echo "AS-01 fields: 10 operational fields, null stock, price absent and back, two object order changes kept one decision and both revisions\n";

    // Every material change must invalidate the previous opening, even if a price also moved.
    $change=static function(string $case,array $affected)use($load,$open,$submit,$read,$saved,$state):void{
        $old=$open();
        $load();
        $fresh=$open();
        foreach($old['article'] as $index=>$source){
            $delta=in_array($source['locale'],$affected,true)?1:0;
            verify((int)$fresh['article'][$index]['source_revision']===(int)$source['source_revision']+$delta,
                'Expected revision per language: '.$case);
        }
        verify(test_review_subject($fresh)!==test_review_subject($old),'New decision subject: '.$case);
        $snapshot=$state();
        test_review_refusal('review_changed',static fn()=>$submit($old,bin2hex(random_bytes(16)),'approve'));
        verify($state()===$snapshot&&$read()===$saved,'No decision on stale version: '.$case);
    };
    $raw[$nl]['meta_data'][0]['value']='120';
    $raw[$nl]['price']='11.95';
    $change('Dutch pack count with price',['nl']);
    $raw[$nl]['meta_data'][0]['value']='60';
    $raw[$nl]['price']='10.95';
    $change('restored pack with a third price',['nl']);
    $restored=$open();
    $expected=$baseline;
    $expected['article'][1]['source_revision']=(int)$expected['article'][1]['source_revision']+2;
    verify($restored===$expected,'Only the pack changes advanced the Dutch revision');
    test_review_refusal('review_changed',static fn()=>$submit($baseline,$request,'approve'));
    echo "AS-01 fields: pack changed and restored alongside prices, Dutch revision +2, old decision retry refused\n";

    $raw[$en]['name']='Changed preferred label';
    $change('English name',['en']);
    $raw[$nl]['name']='Changed translated label';
    $change('Dutch name',['nl']);
    $raw[$en]['brands'][0]['name']='Second fixture brand';
    $change('brand',['en']);
    $raw[$nl]['mpn']='01-M';
    $change('manufacturer reference with leading zero',['nl']);
    foreach(['sku'=>'FIXTURE-NEW-PAIR','global_unique_id'=>'00000712345678'] as $field=>$value){
        $raw[$en][$field]=$raw[$nl][$field]=$value;
        $change($field,['en','nl']);
    }
    $raw[$nl]['meta_data'][1]['value']='012345678905';
    $change('alternate EAN with one less leading zero',['nl']);
    $raw[$nl]['meta_data'][2]['value']='Other synthetic composition';
    $change('composition',['nl']);
    $raw[$en]['attributes'][0]['options']=array_reverse($raw[$en]['attributes'][0]['options']);
    $change('array order',['en']);
    $raw[$en]['manage_stock']=false;
    $change('stock management setting',['en']);
    $raw[$nl]['attributes'][0]['price']='Printed pack price';
    $change('nested field also named price',['nl']);
    $raw[$en]['stock_status']='fixture_unclassified';
    $change('unrecognized source stock status',['en']);
    $raw[$en]['stock_status']='instock';
    $change('known stock status restored',['en']);
    $raw[$nl]['stock_quantity']=['unexpected'=>2];
    $raw[$nl]['price']='12.50';
    $change('unexpected quantity structure',['nl']);
    $raw[$nl]['stock_quantity']=null;
    $change('valid quantity structure restored',['nl']);
    $raw[$en]['meta_data'][]=['key'=>'fixture_unknown','value'=>'A'];
    $change('new unmapped key',['en']);
    echo "AS-01 fields: 16 identity, packaging, policy and uncertain changes each invalidated the previous opening\n";

    // Document an import boundary. Only the unknown key survives, not its value.
    $old=$open();
    $payload=$entry($en);
    $raw[$en]['meta_data'][3]['value']='B';
    $load();
    verify($rows[$en][1]['unmapped_meta_keys']===['fixture_unknown']
        &&$entry($en)===$payload&&$open()===$old,'Unknown metadata values are not available for comparison');
    $import($original);
    test_simple_readback($db,$en,$nl);
    verify($read()===$saved,'Decision history preserved throughout the field tests');
    echo "AS-01 fields: changed value of unmapped key invisible after normalization; original fixture restored\n";
}
