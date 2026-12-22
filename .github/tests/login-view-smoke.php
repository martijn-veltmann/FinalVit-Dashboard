<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require __DIR__.'/../../portal-auth.php';
require __DIR__.'/../../portal-view.php';
ob_start();
fv_page_start('Inloggen bij Holomed','Test & <controle>','','',false,true);
echo '<form method="post">'.fv_csrf_input().fv_password_input('password','Wachtwoord','current-password').'</form>';
fv_page_end();
$html=ob_get_clean();
foreach(['class="brand-wordmark">HOLOMED','Intelligent <br>Business <br>Management','login.css?v=0614','login-motion.css?v=0700rc18','class="login-motion"','class="brand-emblem"','class="brand-waves"','favicon-32.png?v=0611','name="csrf"','autocomplete="current-password"','data-password-toggle="password"','Test &amp; &lt;controle&gt;'] as $s){
    if(!str_contains($html,$s))throw new RuntimeException('Missing login markup: '.$s);
}
$index=(string)file_get_contents(__DIR__.'/../../index.html');
if(preg_match('~class="asidefoot">Holomed Management · (v[0-9]+\.[0-9]+\.[0-9]+(?:-rc\.[0-9]+)?)~',$index,$version)!==1||!str_contains($html,'Holomed Management · '.$version[1].'<'))throw new RuntimeException('Login release must match dashboard release');
foreach(['finalvit-brand.svg','Back to Nutrition','FinalVit Control Center'] as $s){
    if(str_contains($html,$s))throw new RuntimeException('Old branding: '.$s);
}
$css=file_get_contents(__DIR__.'/../../login.css');
foreach(['assets/fonts/InterVariable.woff2','@media (max-width: 780px)','prefers-reduced-motion','#182433'] as $s){
    if(!str_contains($css,$s))throw new RuntimeException('Missing login style: '.$s);
}
ob_start();fv_page_start('Inloggen bij Holomed','Test','Fixture error','',false,true);fv_page_end();$errorView=ob_get_clean();
if(!str_contains($errorView,'class="login-motion login-motion-static"'))throw new RuntimeException('Do not replay sign-in motion on errors');
ob_start();fv_page_start('Account','Test');fv_page_end();$account=ob_get_clean();
if(str_contains($account,'login-motion.css')||str_contains($account,'class="brand-waves"'))throw new RuntimeException('Account forms must remain unchanged');
echo "Holomed login view, motion scope and form markup OK\n";
