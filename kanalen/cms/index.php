<?php
declare(strict_types=1);
require_once __DIR__.'/workspace.php';
try {
    if (($_SERVER['REQUEST_METHOD']??'')!=='GET') portalReply53(['error'=>'Ongeldige aanvraag.'],405);
    $site = hm42_workspace($_GET['website'] ?? null);
    $csrf = htmlspecialchars(fv_form_token(), ENT_QUOTES, 'UTF-8');
    $name = htmlspecialchars($site['name'], ENT_QUOTES, 'UTF-8');
    $id = rawurlencode($site['id']);
    $back = '../../?kanalen=websites&amp;website='.$id;
    header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self' 'unsafe-inline'; font-src 'self'; img-src 'self'; connect-src 'self'; base-uri 'none'; object-src 'none'; frame-ancestors 'none'; form-action 'none'");
} catch (Throwable $e) {portalReply53(['error'=>'Aanmelden is tijdelijk niet mogelijk.'],503);}
?><!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="csrf" content="<?=$csrf?>">
<meta name="store" content="index.php?website=<?=$id?>&amp;voorbeeld="><meta name="website" content="<?=$id?>">
<title><?=$name?> · Pagina’s bewerken · Holomed</title>
<link rel="stylesheet" href="../../proef-60/blocks.css"><link rel="stylesheet" href="../../proef-60/editor.css"><link rel="stylesheet" href="../../proef-60/rich.css">
<script defer src="../../proef-60/blocks.js"></script><script defer src="../../proef-60/rich-bundle.js"></script><link rel="stylesheet" href="../../proef-60/pages.css"><link rel="stylesheet" href="../../proef-60/media.css">
<script defer src="workspace.js"></script><link rel="stylesheet" href="workspace.css"><script defer src="media.js"></script><script defer src="../../proef-60/palette.js"></script>
<link rel="stylesheet" href="../../proef-60/layout-editor.css">
<script defer src="editor.js"></script><script defer src="layout-editor.js"></script><script defer src="pages.js"></script>
<link rel="stylesheet" href="../cms-43.css?v=43">
</head>
<body>
<div id="overview">
 <header><a href="<?=$back?>" class="brand"><img src="../../proef-60/mark.svg" alt="">HOLOMED</a><div class="trail">Eigen websites <span>/</span> <b><?=$name?></b></div><a href="<?=$back?>">← Verkoopkanalen</a></header>
 <main>
  <div class="bar55">
   <div><div class="label55"><?=$id?> · Alleen in beheer</div><h1>Pagina’s</h1><p id="metrics55">Pagina’s ophalen…</p></div>
   <div class="site57-links">
    <a href="index.php?website=<?=$id?>&amp;voorbeeld=/nl/" target="_blank" rel="noopener noreferrer" id="sitePreview">Voorbeeld ↗</a>
    <a href="index.php?website=<?=$id?>&amp;site=header&amp;taal=nl" id="site57-link"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M3 9h18M3 15h18M7 6.5h2"/></svg>Header, menu en footer</a>
    <button id="library55"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="m3 17 6-7 6 7 3-4 3 4"/><circle cx="16" cy="8" r="1"/></svg>Mediabibliotheek</button>
    <button id="newPage" class="primary">＋ Nieuwe pagina</button>
   </div>
  </div>
  <div role="alert" id="listAlert55"></div>
  <div class="tools55">
   <input type="search" placeholder="Zoek op titel of webadres" aria-label="Pagina’s zoeken" id="query55">
   <select aria-label="Soort pagina" id="kind55"><option value="">Alle soorten</option></select>
   <select aria-label="Status" id="filter55"><option value="">Alle statussen</option><option id="draft55" value="draft">Concepten</option><option value="published">Vrijgegeven</option><option value="base">Basis</option></select>
   <button id="clear55">Wis filters</button><span id="total55" aria-live="polite"></span>
  </div>
  <div class="page55 head55"><span>Soort</span><span>Nederlands</span><span>English</span><span>Status</span><span></span></div>
  <div id="pageList"></div>
  <p class="foot55">Klik op de titel om die taal te bewerken. Met ‘Intern vrijgeven’ werk je beide talen bij in het besloten voorbeeld. De openbare website blijft ongewijzigd.</p>
 </main>
</div>
<div class="studio" id="studio" hidden>
<header class="topbar">
 <a href="<?=$back?>" class="brand" title="Terug naar Verkoopkanalen"><img src="../../proef-60/mark.svg" alt="">HOLOMED</a>
 <a id="pages55" href="index.php?website=<?=$id?>">← Alle pagina’s</a>
 <div class="actions"><span id="state" role="status">Ophalen…</span><button data-action="history">Versies</button>
 <button data-action="save" disabled>Bewaar concept</button><button data-action="publish" class="primary" disabled>Intern vrijgeven</button></div>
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
 <a id="visit" title="Open het vrijgegeven voorbeeld." rel="noopener noreferrer" target="_blank">Vrijgegeven versie ↗</a></div>
</div>
<div class="work">
 <aside id="outline" aria-label="Paginablokken"></aside>
 <main id="canvas">
   <div id="paper"><div id="address"></div><div id="content"></div></div>
 </main>
 <aside id="properties" aria-label="Eigenschappen"></aside>
</div>
</div>
<dialog id="createPage" aria-labelledby="createTitle">
 <form id="newPageForm">
  <div class="row"><h2 id="createTitle">Nieuwe pagina</h2><button type="button" id="cancelPage" aria-label="Sluiten">×</button></div>
  <p>Vul beide titels in. Je kunt het voorgestelde adres nu nog aanpassen.</p>
  <?php foreach (['nl'=>'Nederlands','en'=>'English'] as $lang=>$label): ?>
  <fieldset>
   <legend><?=$label?></legend>
   <label>Paginatitel<input type="text" name="<?=$lang?>" required maxlength="100" autocomplete="off"></label>
   <label>Webadres<span class="slug"><span><?=$lang==='nl'?'/nl/':'/'?></span><input type="text" name="<?=$lang?>Slug" required pattern="[a-z0-9]+(?:-[a-z0-9]+)*" maxlength="100" autocapitalize="off" autocomplete="off"><span>/</span></span></label>
  </fieldset>
  <?php endforeach; ?>
  <p id="pageError" role="alert"></p>
  <button type="submit" class="primary">Aanmaken en bewerken →</button>
 </form>
</dialog>
<dialog id="dialog" aria-labelledby="modalHeading"></dialog>
<noscript>Schakel JavaScript in voor de visuele editor.</noscript>
</body></html>
