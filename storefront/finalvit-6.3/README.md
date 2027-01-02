# FinalVit 6.3

## Winkel en beheer

De winkel opent op [new.finalvit.com](https://new.finalvit.com/) en [new.finalvit.com/nl/](https://new.finalvit.com/nl/). Deze omgeving is openbaar en vraagt zoekmachines de inhoud buiten hun index te houden. Wie nog een oud tabblad met het aanmeldscherm van Holomed ziet, opent rechtstreeks het winkeladres.

[Holomed](https://mijn.finalvit.com/?kanalen=websites&website=new.finalvit.com) blijft de bron voor publicaties. De nieuwe opmaak gebruikt de bestaande inhoud en bediening van categorieën, merken, zoekresultaten en producten. Voor de zachte en medium beukenhouten tandenborstels en de Tea Tree-tandpasta van Georganics ontbreken de originele productfoto’s. Controleer beide talen na aanvulling.

De openbare weergave bevat alleen gepubliceerde CMS-blokken en bijbehorende media, verkoopinformatie, beschikbaarheid zonder aantallen en openbare beoordelingen via de bestaande WebwinkelKeur-koppeling. De kassa gebruikt uitsluitend artikelkeuzes, hoeveelheden en het bezorgland voor de prijsberekening. Het adres blijft in de browser. Er worden geen bestellingen, betaalverzoeken of meetgebeurtenissen voor gasten aangemaakt. [De afzonderlijke toegang voor bevoegde testers](https://mijn.finalvit.com/finalvit-winkel.php#nl) blijft via de bestaande aanmelding lopen. De beheerderslogin, orderverwerking, API voor testbetalingen en huidige WooCommerce-winkel zijn ongewijzigd.

## Controle

- Alle 574 winkeladressen lokaal gecontroleerd op navigatie, footer, inhoud, taal en ontbrekende interne doelen. Controle van 202 productpagina’s en 149 categorie-, merk- en zoekvarianten op smalle en brede schermen.
- 28 navigatie- en zoekproeven, acht rechtstreekse bezoeken inclusief oude bladwijzers en vier besteltrajecten per toegangstype. De vier betalingen waren lokale simulaties.
- WebKit en Chromium op 402 × 874 pixels met beide talen, van homepage tot kassa. Online gecontroleerd zonder ingelogde sessie, inclusief chocoladesmaak, taalwissel en één artikel van € 44,50.
- Holomed lokaal gecontroleerd op 464 beheeradressen en de volledige cyclus van concept, publicatie en herstel van winkeloverzicht, merk en product. Ook de homepage, header, menu, footer en mediaverwerking zijn lokaal getest.
- Online gecontroleerd dat de zeven statische bestanden overeenkomen en dat de nieuwe serverfunctie zonder aanmelding de winkel en voorbeeldberekening levert. De publicatie bevat geen nieuwe betaal- of trackingkoppeling.

## Reproduceren en terugzetten

Gebruik een schone werkmap buiten Git met de gecontroleerde versie 6.2 in `baseline/` en Python 3.10 of hoger. Roep `python3 build63.py` aan om `web/` op te bouwen. De controlesommen in `release.json` gelden voor de acht gewijzigde bestanden. De map `web/` bevat ook private invoer van de vorige release en hoort buiten Git te blijven.

Gebruik de lokale testomgeving van 6.2 met de besloten PHP-testmodule. Voeg in de in-memory winkel `etalage.php` toe aan de documenten van de winkel vóór het inladen van de wijzigingen. De module heeft dezelfde referentiemappen nodig als 6.2. Voer `node qa/public.mjs` en daarna de scripts met extensie `.cjs` in `qa/` uit, uitgezonderd de ondersteunende module `fixture.cjs`. De WebKit-proef gebruikt `FV_ENGINE=webkit` en een bij de geïnstalleerde Playwright-versie passend uitvoerbaar bestand in `FV_WEBKIT`.

De drie lokale herstelpakketten horen in omgekeerde volgorde bij de tekstcorrectie, opmaak en toegang. Vergelijk eerst de controlesommen en behoud eventuele latere wijzigingen. Bij volledig herstel ook het toegevoegde openbare weergavebestand afzonderlijk uit de webmap halen. Controleer de oorspronkelijke aanmeldroute en de twee hoofdpagina’s. De portaalbestanden, historische winkelpagina’s en gegevensbestanden zijn bij deze uitrol niet vervangen.
