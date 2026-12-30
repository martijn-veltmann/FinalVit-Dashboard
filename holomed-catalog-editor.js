// Standalone product entry. No portal modules, account data or saved preferences.
(() => {
 "use strict";
 const byId=id=>document.getElementById(id);
 const grid=byId("grid"),access=byId("editor-access"),language=byId("editor-lang"),theme=byId("editor-theme");
 const query=new URLSearchParams(location.search);
 const t=(nl,en,de)=>language.value==="de"?de:language.value==="en"?en:nl;
 language.value=["nl","en","de"].includes(query.get("lang"))?query.get("lang"):"nl";
 let dark=query.has("theme")?query.get("theme")==="dark":matchMedia("(prefers-color-scheme: dark)").matches;
 function setTheme(){
  document.body.dataset.portalTheme=dark?"dark":"light";
  theme.textContent=dark?t("Licht","Light","Hell"):t("Donker","Dark","Dunkel");
 }
 function deny(){
  grid.replaceChildren();
  access.hidden=false;
  access.focus();
 }
 function render(){
  document.documentElement.lang=language.value;
  document.title=(byId("editor-title").textContent=t("Productinvoer","Product entry","Produkteingabe"))+" · Holomed";
  language.setAttribute("aria-label",t("Taal","Language","Sprache"));
  byId("editor-account").textContent=t("Mijn account","My account","Mein Konto");
  byId("editor-denied").textContent=t("Dit scherm is niet beschikbaar.","This page is unavailable.","Diese Seite ist nicht verfügbar.");
  byId("editor-help").textContent=t("Controleer je account of log opnieuw in.","Check your account or sign in again.","Prüfe dein Konto oder melde dich erneut an.");
  byId("editor-login").textContent=t("Inloggen","Sign in","Anmelden");
  setTheme();
  if(!grid||!access.hidden)return;
  window.HolomedCatalog.render(grid,{limited:true,admin:false,t,deny,request:(url,init)=>
   fetch(url,{...init,cache:"no-store",mode:"same-origin",redirect:"error"})});
 }
 theme.onclick=()=>{dark=!dark;setTheme()};
 language.onchange=render;
 // Do not restore an earlier user's product data from the back/forward cache.
 window.addEventListener("pagehide",e=>{if(e.persisted&&grid)grid.replaceChildren()});
 window.addEventListener("pageshow",e=>{if(e.persisted)location.reload()});
 render();
})();
