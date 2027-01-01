<?php
declare(strict_types=1);
// Only a regular 6.0 preview session. Never grant the separate test controls.
require __DIR__.'/security.php';
headers45();
try {
    if (($_SERVER['REQUEST_METHOD']??'')!=='POST' || ($_SERVER['HTTP_ORIGIN']??'')!=='https://mijn.finalvit.com' ||
        ($_SERVER['QUERY_STRING']??'')!=='' || ($_SERVER['CONTENT_TYPE']??'')!=='application/x-www-form-urlencoded' ||
        (int)($_SERVER['CONTENT_LENGTH']??0)!==71) throw new Rejected();
    $raw=file_get_contents('php://input',false,null,0,72);
    if (!is_string($raw)||!preg_match('/\Aticket=([a-f0-9]{64})\z/',$raw,$matched)) throw new Rejected();
    $until=time()+TTL45;
    $session=tx45(static function($dir)use($matched,$until){
        $path=$dir.'/visit60-'.hash('sha256',$matched[1]);
        if(!is_file($path)||is_link($path)||realpath($path)!==$path||(fileperms($path)&0077)) throw new Rejected();
        $expiry=file_get_contents($path,false,null,0,11);
        if(!unlink($path)||!is_string($expiry)||!preg_match('/\A[0-9]{10}\z/',$expiry)||
           (int)$expiry<=time()||(int)$expiry>time()+60) throw new Rejected();
        $payload=$until.'.'.bin2hex(random_bytes(24));
        $value=$payload.'.'.hash_hmac('sha256','session|'.$payload,master45(true));
        foreach(glob($dir.'/s-*')?:[]as $p)if(!is_link($p)&&filemtime($p)+TTL45<time())@unlink($p);
        seal45($dir.'/s-'.hash('sha256',$value),'active');
        return $value;
    });
    cookie45($session,$until);
    $nonce=base64_encode(random_bytes(18));
    header("Content-Security-Policy: default-src 'none'; script-src 'nonce-{$nonce}'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
} catch(Throwable $e) {
    http_response_code($e instanceof Rejected?403:503);
    echo '<!doctype html><html lang="nl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>FinalVit</title><p>De winkel kon niet openen. <a href="https://mijn.finalvit.com/proef-60/winkel.php">Probeer opnieuw via Holomed</a>.</p></html>';
    exit;
}
?><!doctype html><html lang="nl"><meta charset="utf-8"><title>FinalVit</title>
<script nonce="<?=$nonce?>">
(() => {
 let next='/v6-0/nl/';
 try{
   const saved=JSON.parse(sessionStorage.getItem('fv60-back')||'null');
   sessionStorage.removeItem('fv60-back');
   if(saved&&saved.until>Date.now()&&typeof saved.url==='string'&&saved.url.length<=8192){
     const u=new URL(saved.url,location.origin);
     if(u.origin===location.origin&&u.pathname.startsWith('/v6-0/')&&u.pathname.endsWith('/')&&
        !/[%](?:2f|5c)|\\|\/\//i.test(u.pathname)&&[...u.searchParams.keys()].every(k=>k==='order'||k==='cart')){
       next=u.pathname+u.search;
     }
   }
   sessionStorage.setItem('fv60-attempt',String(Date.now()));
 }catch{}
 location.replace(next);
})();
</script></html>
