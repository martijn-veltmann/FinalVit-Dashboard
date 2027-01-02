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
<script defer src="blocks.js"></script><script defer src="rich-bundle.js"></script><link rel="stylesheet" href="pages.css"><link rel="stylesheet" href="media.css">
<script defer src="media.js"></script><script defer src="palette.js"></script>
<link rel="stylesheet" href="layout-editor.css">
<script defer src="editor.js"></script><script defer src="layout-editor.js"></script><script defer src="pages.js"></script>
<link rel="stylesheet" href="../kanalen/cms-43.css?v=43">
</head>
<body>
<div id="overview">
 <header><a href="../?kanalen=websites&amp;website=new.finalvit.com" class="brand"><img src="mark.svg" alt="">HOLOMED</a><div class="trail">Eigen websites <span>/</span> <b>new.finalvit.com</b></div><a href="../?kanalen=websites&amp;website=new.finalvit.com">← Verkoopkanalen</a></header>
 <main>
  <div class="bar55">
   <div><div class="label55">new.finalvit.com</div><h1>Pagina’s</h1><p id="metrics55">Pagina’s ophalen…</p></div>
   <div class="site57-links">
    <a href="https://new.finalvit.com/nl/" target="_blank" rel="noopener noreferrer" class="primary" style="border-radius:8px;padding:13px 15px;font-size:14px;font-weight:650">Open winkel ↗</a>
    <a href="websites.php?site=header&amp;taal=nl" id="site57-link"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M3 9h18M3 15h18M7 6.5h2"/></svg>Header, menu en footer</a>
    <button id="reviews58"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="m12 2.6 2.9 6.1 6.7.9-4.9 4.7 1.2 6.6-6.0-3.1-6.0 3.1 1.2-6.6-4.9-4.7 6.7-.9z"/></svg>WebwinkelKeur</button>
    <button id="library55" class="primary"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="m3 17 6-7 6 7 3-4 3 4"/><circle cx="16" cy="8" r="1"/></svg>Mediabibliotheek</button>
   </div>
  </div>
  <div role="alert" id="listAlert55"></div>
  <div class="tools55">
   <input type="search" placeholder="Zoek op titel of webadres" aria-label="Pagina’s zoeken" id="query55">
   <select aria-label="Soort pagina" id="kind55"><option value="">Alle soorten</option></select>
   <select aria-label="Status" id="filter55"><option value="">Alle statussen</option><option id="draft55" value="draft">Concepten</option><option value="published">Vrijgegeven</option><option value="base">Basis</option><option value="alias">Alternatieve adressen</option></select>
   <button id="clear55">Wis filters</button><span id="total55" aria-live="polite"></span>
  </div>
  <div class="page55 head55"><span>Soort</span><span>Nederlands</span><span>English</span><span>Status</span><span></span></div>
  <div id="pageList"></div>
  <p class="foot55">Klik op een titel om die taal te bewerken. Je geeft de twee taalversies samen vrij in de afgeschermde proefwinkel.</p>
 </main>
</div>
<div class="studio" id="studio" hidden>
<header class="topbar">
 <a href="../?kanalen=websites&amp;website=new.finalvit.com" class="brand" title="Terug naar Verkoopkanalen"><img src="mark.svg" alt="">HOLOMED</a>
 <a id="pages55" href="websites.php">← Alle pagina’s</a>
 <div class="actions"><span id="state" role="status">Ophalen…</span><button data-action="history">Versies</button>
 <button data-action="save" disabled>Bewaar concept</button><button data-action="publish" class="primary" disabled>Vrijgeven in 6.0</button></div>
</header>
<div id="feedback" aria-live="polite"></div>
<div class="toptools">
 <div class="lefttools">
  <button data-action="outline" aria-label="Blokken tonen" class="compact">Blokken</button>
  <div class="segment" id="locale"><button data-lang="nl" lang="nl">NL</button><button data-lang="en" lang="en">EN</button></div>
  <b id="pageName"></b>
 </div>
 <div class="center">
  <div class="segment"><button data-size="wide" title="Desktop" aria-label="Desktop"></button><button data-size="phone" title="Mobiel" aria-label="Mobiel"></button></div>
  <button data-action="preview">Voorbeeld</button>
 </div>
 <div class="righttools"><button data-action="settings" class="compact">Instellingen</button>
 <a id="visit" title="Open de vrijgegeven pagina in de testwinkel." rel="noopener noreferrer" target="_blank">Naar testwinkel ↗</a></div>
</div>
<div class="work">
 <aside id="outline" aria-label="Paginablokken"></aside>
 <main id="canvas">
   <div id="paper"><div id="address"></div><div id="content"></div></div>
 </main>
 <aside id="properties" aria-label="Eigenschappen"></aside>
</div>
</div>
<dialog id="connection58" aria-labelledby="source58">
 <div class="row"><h2 id="source58">WebwinkelKeur</h2><button id="close58">Sluiten</button></div>
 <p>FinalVit.com · Winkel- en productbeoordelingen · Alleen lezen</p>
 <div id="state58" role="status">Verbinding controleren…</div>
 <p>Wijzig de opmaak op de <a href="websites.php?pagina=home&amp;taal=nl">startpagina</a> of bij <a href="websites.php?pagina=customer-reviews&amp;taal=nl">klantbeoordelingen</a>. Op andere pagina’s kies je <b>Blok toevoegen → Winkel → WebwinkelKeur</b>.</p>
 <section class="check60" aria-label="Productbeoordelingen">
  <button type="button" id="index60" aria-controls="indexResult60" disabled>Productbeoordelingen controleren</button>
  <div id="indexNote60" role="status"></div>
  <div id="indexResult60" role="group" aria-label="Beoordelingen per koppeling"></div>
 </section>
 <details id="settings58">
  <summary>Openbare leessleutel instellen</summary>
  <p>Gebruik uitsluitend de openbare API-sleutel uit het dashboard van FinalVit.com. De proefwinkel haalt scores en beoordelingen op. Er worden geen uitnodigingen verstuurd.</p>
  <label for="key58">Openbare API-sleutel</label>
  <input id="key58" type="text" autocomplete="off" spellcheck="false" maxlength="160" autocapitalize="off">
  <button id="link58" class="primary">Controleren en koppelen</button>
 </details>
</dialog>
<dialog id="dialog" aria-labelledby="modalHeading"></dialog>
<noscript>Schakel JavaScript in voor de visuele editor.</noscript>
</body></html>
