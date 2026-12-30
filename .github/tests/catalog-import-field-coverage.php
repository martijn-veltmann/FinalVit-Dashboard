<?php
declare(strict_types=1);
// Called by the auth-smoke fixture. No HTTP, database or production records.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||!function_exists('verify'))exit(1);

function test_catalog_import_field_coverage():void{
    $codes=['sku'=>'0007-S','global_unique_id'=>'00000000000017','mpn'=>'0003-M'];
    $fields=fv_cat_fields();
    verify(array_diff(['id','parent_id','name','type','status','attributes','bundled_items','meta_data',...array_keys($codes)],$fields)===[],
        'Woo field selection includes identifiers, structure and metadata');
    $extra=['acf'=>['aantal_capsules'=>'120'],'volume_ml'=>'125','gtin'=>'00000000000024'];
    verify(array_intersect(array_keys($extra),$fields)===[],'Three hypothetical top-level fields are outside the request');

    // Six quantity definitions in the field matrix, then additional supported metadata.
    // The synthetic values do not imply that Woo supplies any particular key or format.
    $meta=[
        'aantal_capsules'=>'60','volume_ml'=>'100','dagdoseringen'=>30,'hoeveelheid_weergave'=>'60 pieces',
        'hoeveelheid_per_eenheid'=>'2','unit_pricing_base_measure'=>'100 ml',
        'unit_pricing_measure'=>'50 ml','_google_eenheidsprijs'=>'0.25',
        '_woosea_ean'=>'00000011','_alg_ean'=>'00000022','sc_ean_code'=>'00000033',
        'wpseo_global_identifier_values'=>['gtin'=>'00000044'],
        'wpseo_variation_global_identifiers_values'=>['gtin'=>'00000055'],
    ];
    $bundleKeys=['voordeelbundel_product','voordeelbundel_product_id','voordeelbundel_items','product'];
    foreach(['product','variation'] as $kind){
        $parent=$kind==='variation'?991001:null;
        $raw=$parent===null?['id'=>991001,'type'=>'simple','name'=>'Fixture']:['id'=>991002,'parent_id'=>$parent];
        $raw['status']='publish';
        foreach($codes as $key=>$value)$raw[$key]=" \t".$value." \n";
        $normalize=static function(array $source)use($kind,$parent):array{
            $stored=fv_cat_decode(fv_cat_json(fv_cat_normalize($source,$kind,$parent)));
            // A missing primary field is appended later. Compare values, not insertion order.
            ksort($stored,SORT_STRING);
            return $stored;
        };
        $base=$normalize($raw);
        foreach($codes as $key=>$value){
            verify($base[$key]===$value,"$kind $key trims text and preserves leading zeros");
            $missing=$raw;
            unset($missing[$key]);
            $empty=$normalize($missing);
            verify($empty===array_replace($base,[$key=>'']),"$kind missing $key becomes empty text");
            foreach([null,17,[$value],''] as $invalid){
                verify($normalize(array_replace($raw,[$key=>$invalid]))===$empty,"$kind $key loses non-text and empty distinctions");
            }
        }
        verify($normalize($raw+$extra)===$base,"$kind unselected top-level values leave no evidence");
        $source=$raw;
        foreach($meta as $key=>$value)$source['meta_data'][]=['key'=>$key,'value'=>$value];
        $known=$normalize($source);
        verify($known===array_replace($base,['business_meta'=>array_map(static fn($v)=>[$v],$meta)]),
            "$kind retains all 13 metadata values with their keys, types and structure");

        $reference=['key'=>'_aantal_capsules','value'=>'field_fixture'];
        $ref=$normalize($raw+['meta_data'=>[$reference,['key'=>'aantal_capsules']]]);
        verify($ref===$normalize($raw+['meta_data'=>[$reference]])&&$ref['business_meta']===['_aantal_capsules'=>['field_fixture']],
            "$kind a field reference and a row without value supply no capsule count");
        $repeated=$normalize($raw+['meta_data'=>[$reference,['key'=>'aantal_capsules','value'=>null],
            ['key'=>'aantal_capsules','value'=>'60'],['key'=>'aantal_capsules','value'=>'90']]]);
        verify($repeated['business_meta']['aantal_capsules']===[null,'60','90']&&fv_cat_meta($repeated,'aantal_capsules')===null,
            "$kind explicit null and repeated values survive in order, first-value lookup only sees null");

        // Known ACF definitions, hypothetical delivery as metadata. Woo bundled_items is a different field.
        foreach([1,2] as $revision){
            $rows=[];
            foreach($bundleKeys as $key)$rows[]=['key'=>$key,'value'=>$revision];
            verify($normalize($raw+['meta_data'=>$rows])===array_replace($base,['unmapped_meta_keys'=>$bundleKeys]),
                "$kind only the four ACF bundle key names survive both values");
        }
    }
    echo "AS-01 coverage: product and variation, 3 trimmed codes each, missing/null/number/array/empty collapse to empty text\n";
    echo "AS-01 coverage: 6 quantity and 7 additional metadata values retained, reference separate, null and repeats preserved, missing value skipped\n";
    echo "AS-01 coverage: 4 ACF bundle names only, 3 hypothetical top-level fields omitted\n";
}
