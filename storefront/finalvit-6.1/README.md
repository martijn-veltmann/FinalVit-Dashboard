# FinalVit 6.1

Deze versie van de [Engelse](https://new.finalvit.com/) en [Nederlandse winkel](https://new.finalvit.com/nl/) gebruikt de bestaande afgeschermde winkel en de publicaties uit [Holomed](https://mijn.finalvit.com/?kanalen=websites&website=new.finalvit.com). De bestaande routes onder `/v6-0/` blijven geldig. Het versienummer staat onderaan de pagina.

## Beheer en werking

- De navigatie gebruikt de gepubliceerde menu’s, de mededeling, de oorspronkelijke zoekfunctie, de taalkiezer, de accountlink en de winkelwagen. De gewone navigatie blijft beschikbaar als de verwachte structuur ontbreekt. De kassa houdt haar eigen navigatie.
- De startpagina gebruikt de bestaande blokken. De aankondiging over de naamswijziging is via de bovenbalk of het mobiele menu te lezen. Een eigen mededeling uit Holomed krijgt voorrang. De kop, foto, knop, voordelen, het verhaal en de beoordelingen blijven uit de gepubliceerde inhoud komen. De editor toont het blokvoorbeeld. Bekijk de uiteindelijke stijl in de winkel.
- De vijf productzones en drie plusjes horen bij de oorspronkelijke Green Pasture-foto. Hun posities zijn onderdeel van de vormgeving. Bij een andere foto of een niet-beschikbaar productpad komen er geen onjuiste verwijzingen op de foto. De twee smaakkeuzes volgen de artikelroutes. De productkaarten gebruiken de bestaande uitgelichte selectie en de prijs- en winkelwagenfuncties. Favorieten blijven in het huidige tabblad.
- De WebwinkelKeur-score in de kop wordt berekend op vijf sterren uit de bestaande winkelbeoordelingen. Bij ontbrekende gegevens blijft de verwijzing beschikbaar zonder verzonnen score. De winkelbeoordelingen zelf behouden hun bestaande weergave.
- Deze wijziging bevat geen PHP, winkelgegevens, privébestanden of sleutels. De wijzigingen in `test.js` en `layout.js` betreffen alleen de versie. De autorisatie, voorraad, betaalverwerking, meetkoppelingen, verzendregels en database blijven intact.

## Lokaal bouwen en herstellen

Voer `python3 build.py /pad/naar/kopie-6.0.2 /pad/naar/nieuwe-map` uit met Node.js op het zoekpad. Het script controleert de SHA-256-waarden van de vijf bronbestanden en de resultaten tegen `manifest.json`. Het schrijft uitsluitend naar een nieuwe map en voert geen publicatie uit. Voor een volgende wijziging hoort een eigen gecontroleerd manifest bij de nieuwe versie.

Het herstelpakket bevat de vijf oorspronkelijke bestanden uit de gecontroleerde kopie van 6.0.2. Controleer eerst of de doelbestanden nog met het manifest van 6.1 overeenkomen. Herstel uitsluitend deze vijf paden onder `new.finalvit.com/v6-0/`. Controleer daarna beide startadressen, de productpagina en de winkelwagen.

## Controles op 2 januari 2027

De Playwright-proeven in `qa/` gebruiken de lokale privétestomgeving. De testmap staat daar naast `live/` met de volledige winkelkopie. De bestaande mappen `fase44`, `fase60` en `navport60` met media, testbestanden en de PHP-sandbox staan één niveau boven de winkelkopie en de testmap. Gebruik Node.js met playwright-core en desgewenst `FV_CHROMIUM` voor het pad naar Chromium. Voer de scripts afzonderlijk uit, bijvoorbeeld met `node qa/matrix.cjs`. De browser werkt offline.

| Proef | Resultaat |
| --- | --- |
| matrix | Alle 74 combinaties van breedte en taal gecontroleerd van 320 tot 3200 pixels. |
| journey en variants | Productlinks, smaken, direct toevoegen, favorieten, taalwissel, herladen en samen naar de kassa met de vijf afgebeelde producten. |
| cms en media | Concept blijft afgeschermd. Publicatie en terugzetten van menu, media, inhoud, footer en SEO in beide talen. |
| regression en roadmap | Winkelwagen, aantallen, land en adres, herberekening, taalwissel en lokale betaalbevestiging. De chocoladesmaak blijft in de kassa behouden. |

Online zijn de beide startadressen, taalwissel, WebwinkelKeur-score, productmenu, smaakselectie en de bestaande winkelwagen gecontroleerd. De 30 gecontroleerde openbare bestanden zijn na plaatsing byte voor byte vergeleken. De twee tijdelijke uploads zijn verwijderd. Er is geen echte aankoop, meetproef of wijziging in het beheer uitgevoerd.
