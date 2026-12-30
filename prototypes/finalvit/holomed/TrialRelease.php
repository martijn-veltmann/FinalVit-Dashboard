<?php
declare(strict_types=1);

namespace Holomed\FinalVit;
require_once __DIR__.'/../../../portal-finalvit-supply.php';

/** Test producer for protocol v1. No route, database credentials or production scope.
 * Only a separate, pinned test decision may turn selections into two public views. */
final class TrialRelease
{
    public const SCOPE=['organizationId'=>'lab-org','channel'=>'finalvit','accountId'=>'lab-account','market'=>'NL'];
    private const FLAGS=JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_LINE_TERMINATORS;

    public static function digest(mixed $value): string
    {
        return hash('sha256',json_encode($value,self::FLAGS));
    }

    private static function date(int $s): string
    {
        return gmdate('Y-m-d\TH:i:s.000\Z',$s);
    }

    public static function build(array $view,array $bindings,array $cut,array $release,int $now): array
    {
        $rev=$release['revision']??null;
        $status=$release['status']??null;
        Supply::check(($view['target']??null)==='new.finalvit.com'
            && in_array('view',$view['rights']??[],true) && ($release['scope']??null)===self::SCOPE
            && is_int($rev) && $rev>0 && $rev<=9007199254740991
            && in_array($status,['withdrawn','released'],true),'scope');
        Supply::check(($release['at']??null)===$now && $now>0,'release_time');
        $rows=['nl'=>[],'en'=>[]];
        if ($status==='released') {
            Supply::check(($cut['scope']??null)===self::SCOPE && Supply::key($cut['id']??null)
                && ($release['seal']??null)===self::digest([$view,$bindings,$cut,self::SCOPE,$rev,$now]),'release');
            $observed=$cut['observed']??null; $until=$cut['until']??null;
            Supply::check(is_int($observed)&&is_int($until)&&$observed<=$now&&$observed<$until
                && $until-$observed<=180,'time');
            Supply::check(array_is_list($bindings) && count($bindings)<=5000,'catalogue');
            $recipes=Supply::recipes($bindings);
            $products=[]; $units=[]; $refs=[];
            foreach ($view['products'] as $p) {
                Supply::check(!isset($products[$p['id']]),'duplicate_product');
                $products[$p['id']]=$p;
            }
            foreach ($bindings as $b) {
                $id=$b['unitId']; $pid=$b['productId']??null;
                $p=$products[$pid]??null;
                Supply::check(Supply::key($pid) && $p && $p['planned']===true && $p['state']==='draft'
                    && $p['version']>0 && $p['problems']===[] && in_array($id,$p['selected'],true),'selection');
                $matched=array_values(array_filter($p['units'],static fn($u)=>$u['id']===$id));
                Supply::check(count($matched)===1 && $matched[0]['linked']===true && is_string($p['source'])
                    && $p['source']!=='','identity');
                $units[$id]=['revision'=>$p['source']]+$matched[0];
            }
            $balances=Supply::balances($units,$recipes,$cut);
            foreach ($bindings as $b) {
                $id=$b['unitId']; $pid=$b['productId'];
                Supply::check(Supply::count($b['priceMinor']??null) && Supply::key($b['package']??null)
                    && is_array($b['variantAttributes']??null),'offer');
                foreach ($b['variantAttributes'] as $k=>$v) Supply::check($k==='flavour' && Supply::key($v),'attribute');
                foreach (['nl','en'] as $lang) {
                    $ref=$b['refs'][$lang]??null;
                    $image=$b['media'][$lang]??null;
                    $title=$products[$pid]['titles'][$lang]??null;
                    Supply::check(Supply::key($ref) && !isset($refs[$lang][$ref]) && is_string($title)
                        && trim($title)!=='' && is_string($image) && $image!=='','localization');
                    $refs[$lang][$ref]=true;
                    // Project an allowlist. No portal row, source hash, ledger, SKU or employee data.
                    $rows[$lang][]=[
                        'unitId'=>$id,'productId'=>$pid,'priceMinor'=>$b['priceMinor'],'package'=>$b['package'],
                        'stockUnit'=>$b['stockUnit'],'variantAttributes'=>(object)$b['variantAttributes'],
                        'bundleType'=>$b['bundleType'],'components'=>$recipes[$id],
                        'reference'=>$ref,'localizedContent'=>['locale'=>$lang,'title'=>$title],
                        'media'=>[$image],'salesUnit'=>'piece','currency'=>'EUR','taxClass'=>'lab-tax',
                        'observedAt'=>self::date($observed),'validUntil'=>self::date($until),
                        'availability'=>$balances[$id]===null?null:[
                            'basis'=>'available-after-reservations','source'=>'lab-proof','quantity'=>$balances[$id]
                        ]
                    ];
                }
            }
        }
        $out=[];
        foreach ($rows as $lang=>$items) {
            $out[$lang]=['rows'=>$items,'manifest'=>self::SCOPE+[
                'locale'=>$lang,'schemaVersion'=>1,'publicationId'=>'holomed-'.$lang.'-'.$rev,
                'revision'=>$rev,'publishedAt'=>self::date($now),'expiresAt'=>self::date($now+120),
                'status'=>$status,'rowCount'=>count($items),'digest'=>self::digest($items)
            ]];
        }
        return $out;
    }
}
