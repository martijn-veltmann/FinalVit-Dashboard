<?php
declare(strict_types=1);
// Public read-only quote for the two existing test offers. No identity, orders or credit.
require_once __DIR__.'/security.php';
headers45();
try {
    $request=mustPost45();
    $code=$request['code']??null;
    if (($request['act']??'')!=='quote'
        || array_diff(array_keys($request),['act','lang','items','country','code'])
        || !in_array($request['lang']??'', ['en','nl'],true)
        || !in_array($code,['COUPON60','FRIEND60'],true)
        || !is_array($request['items']??null) || !isset($request['country'])) {
        reply(['error'=>'Verzoek geweigerd.'],403);
    }
    $GLOBALS['fvLocale']=$request['lang'];
    require_once __DIR__.'/orders.php';
    require_once __DIR__.'/runtime.php';
    reply(tx45(static function(string $dir) use ($request,$code):array {
        useShipping53($dir);
        $db=load45();
        expire45($db,time());
        $q=quote45($db,$request['items'],market51($request),$code==='FRIEND60',false,$code==='COUPON60');
        reject($q['friendDiscount']+$q['partnerDiscount']>0,'Controleer artikel en aantal.');
        $fields=['market','currency','subtotal','freight','tax','total','vatBreakdown'];
        return ['quote'=>array_intersect_key($q,array_flip($fields))];
    }));
} catch(Rejected $e) {
    reply(['error'=>$e->getMessage()],409);
} catch(Throwable $e) {
    reply(['error'=>'De winkel is tijdelijk niet beschikbaar.'],503);
}
