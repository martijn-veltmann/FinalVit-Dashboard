# Prototype voor het centrale assortiment

Gebruik alleen de goedgekeurde lokale proefcatalogus en de bijbehorende media. De aantallen in het voorbeeld zijn fictief. Vanuit deze map bouwt `FASE60=/pad/naar/fase60 FASE44_DIST=/pad/naar/fase44/dist python3 build.py` zowel een los HTML-bestand als de afgeschermde versie voor Holomed. De bronmap van 6.0 bevat de mappen `release` en `portal`. De map `dist` bevat de submap `assets`.

Controleer met `node test.cjs` op vijf schermbreedtes met playwright-core en Chromium. Stel indien nodig de variabele CHROMIUM in op het uitvoerbare bestand. De test blokkeert HTTP-verzoeken en controleert onder meer gedeelde voorraad, retouren, varianten en prijsverschillen per markt.

Plaats alleen het gegenereerde `assortiment.php` in de map `kanalen` naast `sites.php` in een bestaand beveiligd Holomed-portaal. Houd de HTML, de brondata en de screenshots buiten de webserver en Git. Controleer bij plaatsing de beheerderssessie en weiger anonieme toegang.
