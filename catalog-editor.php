<?php
declare(strict_types=1);
ini_set('display_errors', '0');
require_once __DIR__.'/portal-auth.php';
require_once __DIR__.'/portal-catalog-editor.php';
fv_headers();
try {
    $actor = fv_https() ? fv_editor_user() : null;
    if (!$actor) http_response_code(403);
} catch (Throwable $e) {
    $actor = null;
    http_response_code(503);
}
?>
<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Productinvoer · Holomed</title>
<link rel="stylesheet" href="holomed-catalog-editor.css">
<?php if ($actor): ?>
<link rel="stylesheet" href="holomed-catalog.css">
<script defer src="holomed-catalog.js"></script>
<?php endif; ?>
<script defer src="holomed-catalog-editor.js"></script>
</head>
<body>
<header>
  <h1>Holomed <span id="editor-title">Productinvoer</span></h1>
  <div class="editor-tools">
    <select id="editor-lang" aria-label="Taal">
      <option lang="nl" value="nl">Nederlands</option>
      <option lang="en" value="en">English</option>
      <option lang="de" value="de">Deutsch</option>
    </select>
    <button id="editor-theme" type="button">Donker</button>
    <a id="editor-account" href="account.php">Mijn account</a>
  </div>
</header>
<main>
  <section id="editor-access" role="alert" tabindex="-1"<?= $actor ? ' hidden' : '' ?>>
    <h2 id="editor-denied">Dit scherm is niet beschikbaar.</h2>
    <p id="editor-help">Controleer je account of log opnieuw in.</p>
    <a id="editor-login" href="login.php">Inloggen</a>
  </section>
<?php if ($actor): ?>
  <div id="grid"></div>
  <noscript>Schakel JavaScript in voor productinvoer.</noscript>
<?php endif; ?>
</main>
</body>
</html>
