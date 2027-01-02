<?php
declare(strict_types=1);
// Only the published FinalVit storefront. No order, session or CMS write actions.
require_once __DIR__.'/security.php';
headers45();
try {
    if (($_SERVER['REQUEST_METHOD'] ?? '')==='GET') {
        $id=$_GET['id']??'';
        if (count($_GET)!==1 || !is_string($id) || !preg_match('/\Aupload-[0-9a-f]{24}\z/', $id)) {
            http_response_code(404);
            exit;
        }
        require_once __DIR__.'/storefront.php';
        tx45(static function (string $dir) use ($id):void {
            $published=cmsForShop60($dir,[])['library']['images'];
            if (!isset($published->{$id})) { http_response_code(404); exit; }
            mediaBytes60($dir,$id);
        });
        exit;
    }
    $post=mustPost45();
    $a=$post['act']??null;
    $fields=match($a){
        'store','basket'=>['act','lang'],
        'quote'=>['act','lang','items','country'],
        'reviews'=>['act','lang','product','taste'],
        default=>[]
    };
    if (!$fields || array_diff(array_keys($post),$fields) || !in_array($post['lang']??'', ['en','nl'],true)) {
        reply(['error'=>'Verzoek geweigerd.'],403);
    }
    $GLOBALS['fvLocale']=$post['lang'];
    // Reuse the storefront's validated review projection and bounded cache.
    /*REVIEWS63*/
    require_once __DIR__.'/orders.php';
    require_once __DIR__.'/runtime.php';
    require_once __DIR__.'/storefront.php';
    $body=tx45(static function(string $dir) use ($a,$post):array {
        $settings=useShipping53($dir);
        $db=load45();
        expire45($db,time()); // compute availability in memory, never save a change
        if ($a==='quote') {
            if(!is_array($post['items']??null)||!isset($post['country']))reply(['error'=>'Controleer de aanvraag.'],400);
            $q=quote45($db,$post['items'],market51($post));
            $lines=[];
            foreach($q['lines'] as $line)$lines[]=array_intersect_key($line,array_flip(['key','n','price','amount','pct']));
            return ['quote'=>['lines'=>$lines]+array_intersect_key($q,array_flip(['market','currency','subtotal','freight','tax','total','vatBreakdown']))];
        }
        $catalog=statuses45($db);
        $flags=array_column($catalog,'stock','group');
        $cms=cmsForShop60($dir,$catalog);
        foreach($cms['routes'] as &$route)unset($route['revision']);
        unset($route);
        foreach($cms['library']['images'] as &$image) {
            $image['src']=str_replace('/v6-0/picture.php?id=','/v6-0/etalage.php?id=',$image['src']);
        }
        unset($image);
        $zones=[];
        foreach($settings['zones'] as $country=>$patch) {
            $zones[$country]=array_intersect_key($patch,array_flip(['freeFrom','bands','rule']));
        }
        $out=[
            'cms'=>$cms,'flags'=>(object)$flags,
            'settings'=>['grams'=>(object)array_intersect_key((array)$settings['grams'],$flags),'zones'=>(object)$zones],
            'testing'=>active45()
        ];
        if($a==='basket') {
            $out['catalog']=[];
            foreach($catalog as $key=>$row) {
                $out['catalog'][$key]=array_intersect_key($row,array_flip(['group','cents','name','pic','detail','tiers','vatNL','review','stock']));
            }
        }
        return $out;
    });
    reply($body);
} catch(Rejected $e) {
    reply(['error'=>$e->getMessage()],409);
} catch(Throwable $e) {
    reply(['error'=>'De winkel is tijdelijk niet beschikbaar.'],503);
}
