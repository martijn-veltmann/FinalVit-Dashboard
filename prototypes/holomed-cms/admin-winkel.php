<?php
declare(strict_types=1);
// Only the authenticated FinalVit preview. This never passes the portal cookie to the shop.
require __DIR__.'/portal.php';
try {
    $cfg=require __DIR__.'/settings.php';
    if ($cfg['host']!=='mijn.finalvit.com' || $cfg['store']!=='new.finalvit.com/v6-0' ||
        ($_SERVER['HTTP_HOST']??'')!==$cfg['host'] || realpath($_SERVER['DOCUMENT_ROOT']??'')!==dirname(__DIR__) ||
        ($_SERVER['QUERY_STRING']??'')!=='' || !in_array($_SERVER['REQUEST_METHOD']??'',['GET','POST'],true)) {
        portalReply53(['error'=>'Geen toegang.'],403);
    }
    require_once dirname(__DIR__).'/portal-auth.php';
    if (!fv_https()) portalReply53(['error'=>'HTTPS vereist.'],403);
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        portalAuth53($cfg['host']);
        $body=portalPost53($cfg['host'],96);
        if ($body!==['open'=>'finalvit']) portalReply53(['error'=>'Ongeldig verzoek.'],400);
        $parent=dirname(__DIR__,2);
        $proof=$parent.'/'.$cfg['store'].'/zones.php';
        $dir=$parent.'/'.$cfg['directory'];
        if (!is_file($proof) || realpath($proof)!==$proof || !hash_equals($cfg['proof'],hash_file('sha256',$proof)) ||
            !preg_match('/\Aprivate-fv60-[a-f0-9]{14}\z/',$cfg['directory']) || !is_dir($dir) ||
            realpath($dir)!==$dir || (fileperms($dir)&0077)) throw new RuntimeException();
        foreach (glob($dir.'/visit60-*')?:[] as $old) {
            if (!is_link($old) && is_file($old) && filemtime($old)+90<time()) @unlink($old);
        }
        $ticket=bin2hex(random_bytes(32));
        $path=$dir.'/visit60-'.hash('sha256',$ticket);
        $stream=fopen($path,'xb');
        if (!$stream || !chmod($path,0600)) throw new RuntimeException();
        $until=(string)(time()+60);
        if (fwrite($stream,$until)!==strlen($until) || !fclose($stream)) throw new RuntimeException();
        portalReply53(['ticket'=>$ticket]);
    }
    fv_headers();
    $csrf=fv_form_token();
    $nonce=base64_encode(random_bytes(18));
    header("Content-Security-Policy: default-src 'none'; script-src 'nonce-{$nonce}'; style-src 'nonce-{$nonce}'; img-src 'self'; connect-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action https://new.finalvit.com/v6-0/winkel.php");
    header('Referrer-Policy: origin');
} catch (Throwable $e) {portalReply53(['error'=>'Probeer het later opnieuw.'],503);}
?><!doctype html>
<html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>FinalVit openen · Holomed</title>
<style nonce="<?=$nonce?>">
*{box-sizing:border-box}body{margin:0;background:#f6f7f1;color:#173c2c;font:16px/1.5 system-ui,sans-serif}
main{width:min(92vw,450px);margin:14vh auto 0;padding:clamp(22px,6vw,36px);background:white;border:1px solid #dfe4d9;border-radius:20px}
small{font-size:13px;font-weight:650;letter-spacing:.08em}h1{font-size:1.55rem;letter-spacing:-.03em;line-height:1.25}
p{color:#405949}a,button{display:inline-block;font:inherit;font-weight:600;cursor:pointer;background:#21462f;color:white;text-decoration:none;padding:12px 18px;border:0;border-radius:10px}
button{color:#21462f;background:#eef3eb;margin-top:8px}a:focus-visible,button:focus-visible{outline:3px solid #ed922c;outline-offset:3px}[hidden]{display:none}
</style></head>
<body><main><small>FINALVIT</small><h1 id="heading">Winkel openen…</h1>
<p role="status" id="status">Holomed controleert je aanmelding.</p>
<a id="login-link" hidden href="../login.php" rel="noopener noreferrer" target="_blank">Inloggen bij Holomed ↗</a>
<button id="retry" hidden>Opnieuw proberen</button>
<noscript>Schakel JavaScript in om de winkel te openen.</noscript></main>
<script nonce="<?=$nonce?>">
(() => {
 const en=location.hash==='#en', t=(nl,english)=>en?english:nl;
 document.documentElement.lang=en?'en':'nl';
 const link=document.querySelector('#login-link'),retry=document.querySelector('#retry'),
       info=document.querySelector('#status'),title=document.querySelector('#heading');
 link.textContent=t('Inloggen bij Holomed ↗','Sign in to Holomed ↗');
 retry.textContent=t('Opnieuw proberen','Try again');
 let busy=false,waiting=false;
 async function check(){
    if(busy)return;
    busy=true;waiting=false;retry.hidden=true;link.hidden=true;
    title.textContent=t('Winkel openen…','Opening FinalVit…');
    info.textContent=t('Holomed controleert je aanmelding.','Checking your Holomed session.');
    try{
       const reply=await fetch('winkel.php',{method:'POST',credentials:'same-origin',cache:'no-store',redirect:'error',
          headers:{'Content-Type':'application/json','X-Holomed-CSRF':<?=json_encode($csrf,JSON_HEX_TAG)?>},body:JSON.stringify({open:'finalvit'})});
       if(reply.status===403){
           title.textContent=t('Open FinalVit via Holomed','Open FinalVit with Holomed');
           info.textContent=t('Log in als beheerder en ga terug naar dit tabblad. De winkel opent dan automatisch.','Sign in as an administrator and return to this tab. The shop will then open automatically.');
           link.hidden=false;waiting=true;busy=false;return;
       }
       if(!reply.ok)throw Error();
       const {ticket}=await reply.json();
       if(typeof ticket!=='string'||!/^[a-f0-9]{64}$/.test(ticket))throw Error();
       const f=document.createElement('form'),v=document.createElement('input');
       f.action='https://new.finalvit.com/v6-0/winkel.php';f.method='post';v.type='hidden';v.name='ticket';v.value=ticket;f.append(v);document.body.append(f);f.submit();
    }catch{
       title.textContent=t('Winkel tijdelijk niet bereikbaar','Shop temporarily unavailable');
       info.textContent=t('Probeer het over een moment opnieuw.','Please try again in a moment.');
       retry.hidden=false;busy=false;
    }
 }
 retry.onclick=()=>location.reload();
 const resume=()=>{if(waiting&&!document.hidden)check()};
 window.addEventListener('focus',resume);document.addEventListener('visibilitychange',resume);
 window.addEventListener('pageshow',e=>{if(e.persisted)location.reload()});
 check();
})();
</script></body></html>
