<?php
declare(strict_types=1);
require __DIR__.'/portal.php';
try {
    $cfg=require __DIR__.'/settings.php';
    portalAuth53($cfg['host'],true);
    if(($_SERVER['REQUEST_METHOD']??'')!=='GET') portalReply53(['error'=>'Ongeldige aanvraag.'],405);
    $csrf=htmlspecialchars(fv_form_token(),ENT_QUOTES,'UTF-8');
} catch (Throwable $e) {portalReply53(['error'=>'Aanmelden is tijdelijk niet mogelijk.'],503);}
?><!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="csrf" content="<?=$csrf?>">
<title>Verzending · Holomed</title><link rel="stylesheet" href="screen.css"><script defer src="screen.js?v=42"></script>
<link rel="stylesheet" href="../kanalen/cms-43.css?v=43">
</head>
<body>
<div id="layout">
<aside><div class="brand"><img src="mark.svg" alt="">HOLOMED</div>
<small>VERKOOPKANALEN</small><strong>Verzending</strong>
<nav aria-label="Verzending"></nav><a class="back" href="websites.php">Websitebeheer →</a><a href="../?kanalen=websites&amp;website=new.finalvit.com" class="back">← new.finalvit.com</a></aside>
<main><header><div><div class="crumb">Eigen websites &nbsp; / &nbsp; new.finalvit.com</div><h1>Verzending</h1></div><div id="version">FinalVit</div></header>
<div id="notice" role="status">Gegevens ophalen…</div>
<section id="page"></section>
<footer>Alleen voor de proefwinkel van FinalVit 6.0. De huidige winkel en de andere kanalen blijven ongewijzigd.</footer>
</main></div>
</body></html>
