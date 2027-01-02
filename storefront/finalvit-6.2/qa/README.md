# FinalVit 6.2 lokaal controleren

Voer deze opdrachten na het bouwen uit in de map `qa/` met Node.js 20 of hoger en `playwright-core`. De statische controle kan zonder de PHP-testomgeving. Voor de browsertests is de besloten testmodule `qa/sandbox.mjs` vereist. Via `FV_QA_SANDBOX` kun je het pad naar een andere lokale kopie van dezelfde module meegeven.

```sh
node routes.cjs --static
node routes.cjs
node navigation.cjs
node deep.cjs
node access.cjs
node portal.cjs
node home.cjs 1440 en
node home.cjs 390 nl
node matrix.cjs
node journey.cjs
node variants.cjs
node cms.cjs
node media.cjs
node regression.cjs
node roadmap.cjs
```

De browser draait offline. Elke aanvraag wordt lokaal afgehandeld of tegengehouden. De oorspronkelijke winkeldomeinen blijven in de browser staan om de routes en het gedrag tussen winkel en portaal te controleren. Er is geen externe betaalactie, verzending of meting. Inloggegevens zijn overbodig.

De winkel gebruikt de publicatie in `../web`, het portaal gebruikt `../portal`. De map `../live` dient als referentie voor de oorspronkelijke routes. De bestaande, plaatselijke kopieën van de afbeeldingen, portaalcode en backend van 6.0 blijven nodig. `fixture.cjs` en `sandbox.mjs` laden de bijgewerkte bestanden en beide PHP-ingangen in een afgeschermde browser en PHP 8.3 via WebAssembly. De serverstatus bestaat alleen in het geheugen. Voor een afwijkende locatie van Chromium kan `FV_CHROMIUM` naar het uitvoerbare bestand verwijzen.

| Bestand | Controle |
| --- | --- |
| `routes.cjs` | Controleert de 489 oorspronkelijke en 85 aanvullende unieke adressen. Met `--static` controleert het alleen de aanwezige HTML, verwijzingen naar taalvarianten en canonieke pagina's en de uitsluiting uit zoekmachines. Zonder vlag controleert het ook de navigatie in de browser, de zichtbare inhoud, de zoekknop, de footer en de interne doelen in kop, inhoud en footer. De kassa krijgt telkens een eigen document. De overige routes worden via het normale browsergeschiedenis-event geladen. Het resultaat staat in `all-links.json`. |
| `navigation.cjs` | Doorloopt zeven paginatypen in vier taal- en schermcombinaties, met menu, zoekvenster, sortering, artikelnummer, wissen, toetsenbord, resultaten en footer. |
| `deep.cjs` | Controleert acht rechtstreekse bezoeken vanuit een lege sessie, inclusief oude bladwijzers, winkelwagen bij afrekenen, zoekterm, smaak, URL-fragment, opnieuw laden en onbedoelde introteksten. |
| `access.cjs` | Controleert de gesimuleerde beheerderssessie en de weigering van bezoekers zonder beheerdersrechten. |
| `portal.cjs` | Controleert de gepubliceerde winkeladressen bij beide talen van de 232 CMS-vermeldingen en de koppelingen vanuit de beheerinterface. |
| `home.cjs` | Opent de gekozen taal en schrijft een schermafbeelding in deze map. |
| `matrix.cjs` | Controleert in 74 combinaties of de navigatie en afbeelding klikbaar zijn en of de inhoud past. |
| `journey.cjs` | Controleert de productroutes, smaak, primaire knop, favorieten, snel toevoegen, taalwissel, herladen en de kassa. Een losse combinatie kan met `node journey.cjs nl 390`. |
| `variants.cjs` | Plaatst alle vijf afgebeelde artikelen samen in het mandje en controleert de exacte varianten bij het afrekenen. |
| `cms.cjs` | Controleert concept, publiceren en herstellen van homepage, navigatie, footer en SEO in beide talen. |
| `media.cjs` | Publiceert tijdelijk een andere bestaande foto, tekst en knop in het geheugen. Controleert de verwijderde blokken en het herstel. |
| `regression.cjs` | Doorloopt de productpagina, winkelwagen, adrescontrole, herberekening, taalwissel in de kassa en gesimuleerde betalingsbevestiging. |
| `roadmap.cjs` | Controleert de taalwissel na het toevoegen van de chocoladesmaak. |
| `bounds.cjs` en `ancestor.cjs` | Geven extra informatie over afmetingen en de toegepaste CSS. |

De verwachte tarieven en artikelen in deze proeven horen bij de plaatselijke 6.0-versie. De proeven bevestigen de werking van de lokale integratie. Externe links worden alleen op hun adres gecontroleerd. Beschikbaarheid van de online publicatie, actuele producten en de werkelijke betaalprovider vragen afzonderlijke verificatie.
