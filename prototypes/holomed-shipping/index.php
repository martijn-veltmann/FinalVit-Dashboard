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
<title>Assortiment · Holomed</title><link rel="stylesheet" href="screen.css"><script defer src="screen.js"></script>
</head>
<body>
<div id="layout">
<aside><div class="brand"><img src="mark.svg" alt="">HOLOMED</div>
<small>BUSINESS</small><strong>Assortiment</strong>
<nav aria-label="Assortiment"></nav><a href="../" class="back">← Terug naar Holomed</a></aside>
<main><header><div><div class="crumb">Holomed &nbsp; / &nbsp; Business</div><h1>Assortiment</h1></div><div id="version">Proef 5.3</div></header>
<div id="notice" role="status">Gegevens ophalen…</div>
<section id="page"></section>
<footer>Alleen voor de proefwinkel van FinalVit 5.3. De huidige winkel en de andere kanalen blijven ongewijzigd.</footer>
</main></div>
</body></html>
