<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require __DIR__.'/../../portal-auth.php';
require __DIR__.'/../../portal-view.php';
fv_form_token();
fv_page_start('Inloggen bij Holomed','Log in met je persoonlijke account om verder te gaan naar je werkomgeving.','','',false,true);
echo '<form method="post" class="form-grid">'.fv_csrf_input().'<label>E-mailadres<input type="email" name="email" autocomplete="username" required></label>'.fv_password_input('password','Wachtwoord','current-password').'<button class="primary">Inloggen</button></form>';
fv_page_end();
