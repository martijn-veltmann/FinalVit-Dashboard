<?php
declare(strict_types=1);
ini_set('display_errors','0');
require_once __DIR__.'/portal-auth.php';require_once __DIR__.'/portal-view.php';require_once __DIR__.'/portal-google.php';
fv_headers();header('Referrer-Policy: no-referrer');header('Content-Type: text/html; charset=utf-8');
if(!fv_https()||($_SERVER['REQUEST_METHOD']??'')!=='GET'){http_response_code(403);exit('Ongeldig verzoek.');}
$error='';$notice='';
$read=static fn(array $a,string $k):string=>is_string($a[$k]??null)?$a[$k]:'';
try{
    // The usual session cookie stays SameSite=Strict; the temporary Lax cookie plus
    // one-time state and original active administrator session bind the callback.
    fv_google_accept(fv_private_dir(),$read($_GET,'state'),$read($_COOKIE,'__Host-fv_google_flow'),$read($_GET,'code'),isset($_GET['error']),static fn(string $hash,int $id):bool=>fv_google_session_active(fv_db(),$hash,$id));
    $notice='Google heeft de drie leesrechten verleend. Haal nu de beschikbare properties op en wijs ze toe.';
}catch(FVGoogleHttpException|InvalidArgumentException $e){$error=$e->getMessage();}
catch(Throwable $e){$error='Google-verbinding niet voltooid. Start opnieuw vanuit Holomed; controleer de verleende rechten.';}
setcookie('__Host-fv_google_flow','',['expires'=>time()-3600,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
fv_page_start('Google verbinden','Centrale koppeling voor Holomed.',$error,$notice);
header('Referrer-Policy: no-referrer');
echo '<p><a class="secondary" href="google-connect.php">Verder naar Google-koppeling</a></p><p class="field-note">De toegang is pas operationeel nadat de juiste properties zijn toegewezen en getest.</p>';fv_page_end();
