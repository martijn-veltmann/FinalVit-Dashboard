<?php
declare(strict_types=1);
require __DIR__.'/portal.php';
try {
    $cfg=require __DIR__.'/settings.php';
    portalAuth53($cfg['host'],true);
    if(($_SERVER['REQUEST_METHOD']??'')!=='GET') portalReply53(['error'=>'Ongeldige aanvraag.'],405);
    $csrf=htmlspecialchars(fv_form_token(),ENT_QUOTES,'UTF-8');
    $store='https://'.$cfg['store'];
    if (!preg_match('~^https://[a-z0-9.-]+/v[0-9]+-[0-9]+$~D',$store)) throw new RuntimeException();
    $origin='https://'.parse_url($store,PHP_URL_HOST);
    header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self' 'unsafe-inline'; font-src 'self'; img-src 'self' {$origin}/assets/ {$store}/winkel/; connect-src 'self'; base-uri 'none'; object-src 'none'; frame-ancestors 'none'; form-action 'none'");
} catch (Throwable $e) {portalReply53(['error'=>'Aanmelden is tijdelijk niet mogelijk.'],503);}
?><!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="csrf" content="<?=$csrf?>">
<meta name="store" content="<?=$store?>">
<title>FinalVit · Pagina’s bewerken · Holomed</title>
<link rel="stylesheet" href="blocks.css"><link rel="stylesheet" href="editor.css"><link rel="stylesheet" href="rich.css">
<script defer src="blocks.js"></script><script defer src="rich-bundle.js"></script><script defer src="editor.js"></script>
</head>
<body>
<div class="studio" id="studio">
<header class="topbar">
 <a href="./" class="brand" title="Terug naar Assortiment"><img src="mark.svg" alt="">HOLOMED</a>
 <div class="trail">Eigen websites <span>/</span> <b>FinalVit</b> <span>/</span> Pagina’s</div>
 <div class="actions"><span id="state" role="status">Ophalen…</span><button data-action="history">Versies</button>
 <button data-action="save" disabled>Bewaar concept</button><button data-action="publish" class="primary" disabled>Vrijgeven in 5.4</button></div>
</header>
<div id="feedback" aria-live="polite"></div>
<div class="toptools">
 <div class="lefttools">
  <button data-action="outline" aria-label="Blokken tonen" class="compact">Blokken</button>
  <div class="segment" id="locale"><button data-lang="nl" lang="nl">NL</button><button data-lang="en" lang="en">EN</button></div>
  <b id="pageName">Over ons</b>
 </div>
 <div class="center">
  <div class="segment"><button data-size="wide" title="Desktop" aria-label="Desktop"></button><button data-size="phone" title="Mobiel" aria-label="Mobiel"></button></div>
  <button data-action="preview">Voorbeeld</button>
 </div>
 <div class="righttools"><button data-action="settings" class="compact">Instellingen</button>
 <a id="visit" title="Open de vrijgegeven pagina in de testwinkel. Meld je eerst aan met het privébestand." rel="noopener noreferrer" target="_blank">Naar testwinkel ↗</a></div>
</div>
<div class="work">
 <aside id="outline" aria-label="Paginablokken"></aside>
 <main id="canvas">
   <div id="paper"><div id="address"></div><div id="content"></div></div>
 </main>
 <aside id="properties" aria-label="Eigenschappen"></aside>
</div>
</div>
<dialog id="dialog" aria-labelledby="modalHeading"></dialog>
<noscript>Schakel JavaScript in voor de visuele editor.</noscript>
</body></html>
