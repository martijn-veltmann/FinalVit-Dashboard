<?php
declare(strict_types=1);
// Only two isolated checkout examples. This session never grants store or portal authority.
require_once __DIR__.'/security.php';
headers45();
try {
    $request=mustPost45();
    $op=$request['act']??'';
    $who=$request['sample']??'';
    if (!in_array($op,['recognise','signIn','join','drop','leave','profile'],true) ||
        !in_array($who,['robin','sam'],true) ||
        array_diff(array_keys($request),['act','sample','demo']) ||
        (isset($request['demo']) && !is_string($request['demo']))) {
        reply(['error'=>'Unsupported sample'],400);
    }
    ini_set('session.use_only_cookies','1');
    ini_set('session.use_strict_mode','1');
    session_name('FV65sample');
    session_cache_limiter('');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/v6-0/account65.php','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
    if(!session_start()) throw new RuntimeException();
    if(($_SESSION['until']??0)<time()) {
        $_SESSION=['until'=>time()+1800,'examples'=>['robin'=>true]];
    }
    $exists=isset($_SESSION['examples'][$who]);
    $signed=($_SESSION['current']??null)===$who;
    if ($op==='recognise') reply(['known'=>$exists]);
    if ($op==='leave') {
        unset($_SESSION['current']);
        reply(['signed'=>false]);
    }
    if ($op==='join'||$op==='signIn') {
        // Public sample phrase, never customer credentials, addresses, orders or WC data.
        if (($op==='join')===$exists||($request['demo']??'')!=='Voorbeeld!') reply(['error'=>'Example only'],403);
        if (!session_regenerate_id(true)) throw new RuntimeException();
        $_SESSION['examples'][$who]=true;
        $_SESSION['current']=$who;
        $signed=true;
    }
    if(!$signed) reply(['error'=>'Example sign-in required'],403);
    if($op==='drop') {
        unset($_SESSION['examples'][$who],$_SESSION['current']);
        session_regenerate_id(true);
        reply(['signed'=>false]);
    }
    reply(['signed'=>true,'sample'=>$who,'points'=>$who==='robin'?1250:100,'hasExampleOrder'=>$who==='robin']);
} catch(Throwable $e) {
    reply(['error'=>'Examples temporarily unavailable'],503);
}
