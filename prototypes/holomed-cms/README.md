# Holomed · Eigen websites · FinalVit 5.5

De beheerder opent [Alle pagina’s](https://mijn.finalvit.com/proef-55/websites.php) met de bestaande Holomed-login. De inhoud hoort uitsluitend bij de aparte testwinkel onder `/v5-5/`. De release bevat 232 paginaparen, 464 taalversies en 25 alternatieve paden. Een alternatief pad deelt de redactie van zijn hoofdpagina. De proefwinkel en het portaal hebben ieder hun eigen toegang.

## Gebruik

Zoek op titel, pad of artikelnummer en kies de Nederlandse of Engelse titel. **Pagina & SEO** bevat de paginakop, zoektitel en beschrijving. **Blok toevoegen** toont visuele voorbeelden met zoeken en filters.

- Met **Uitlichten** kies je een openingsbanner, informatiekader, oproep met knop of losse knop.
- **Tekst** bevat een tussenkop, visuele teksteditor, citaat en uitklapbare vragen.
- Onder **Beeld** staan een afbeelding met bijschrift, fotogalerij en profiel.
- **Indeling** biedt beeld met tekst, kaarten, twee kolommen en een scheidingslijn met instelbare ruimte.
- Onder **Winkel** staan een product en een productrij. Prijs en beschikbaarheid komen uit de testcatalogus.

De twee versies van Over ons zijn volledig opgebouwd uit blokken. Op de overige pagina’s kan de beheerder de redactionele velden en herkende tekstfragmenten bewerken en nieuwe blokken invoegen. Herkende bronblokken behouden hun positie ten opzichte van elkaar. Zo blijven navigatie, formulieren, prijsberekening en afrekenfuncties in hun sjabloon. Het voorbeeld toont de redactionele inhoud. Beoordeel de combinatie met de winkel na vrijgave en herladen. De kassa heeft een eigen renderer.

Een concept bevat de inhoud van beide talen voor één pagina. Na **Bewaar concept** blijft de proefwinkel ongewijzigd. **Vrijgeven in 5.5** valideert beide talen en publiceert het paar samen. **Versies** biedt één herstelstap als er geen openstaand concept is. Een gelijktijdige wijziging krijgt HTTP 409. Behoud eigen tekst en vergelijk de nieuwste versie voor je opnieuw opslaat. Het logboek bewaart de laatste 30 acties. De aanduiding Basis keert terug wanneer herstel de oorspronkelijke inhoud terugzet.

De [mediabibliotheek](https://mijn.finalvit.com/proef-55/websites.php?media=1) bevat 114 bestaande afbeeldingen bij installatie. Labels en alternatieve teksten zijn per taal aan te passen. Een blok bewaart zijn eigen alt-tekst. Een bibliotheekwijziging herschrijft bestaande publicaties dus niet. De proef ondersteunt JPG, PNG en WebP tot 2 MiB per bestand, maximaal 4.096 pixels per zijde en 6 megapixels. Eigen uploads delen een limiet van 24 MiB. De server decodeert en hercodeert de beelden met GD. Alleen actieve verwijzingen openen een geüploade afbeelding binnen de ingelogde proefwinkel.

## Lokale controle

Gebruik PHP 8.3 met GD, Node.js en npm. Kies een kleine eigen foto voor de tweede test.

```sh
php Cms.test.php
php media.test.php /pad/naar/eigen-foto.webp
src="$PWD"
out="$(mktemp -d)"
cp package.json package-lock.json "$out/"
(cd "$out" && npm ci --ignore-scripts --no-audit --no-fund && node "$src/compile.cjs")
```

De CMS-test controleert 178 gevallen. De mediatest gebruikt een tijdelijke privémappenstructuur. Voer hem ook uit met een JPG en een PNG. De bouwstap bundelt Tiptap uit `rich.js` en levert `rich-bundle.js` en `NOTICES.txt`. Lever de licenties mee.

## Koppeling in de aparte proef

1. De besloten bouwomgeving maakt `content.php` met `items` per stabiele pagina-ID, `alias` van alternatief naar hoofdpad en `library` met `images`, `products` en `paths`. Elk item heeft een type, labels, taalpaden en pagina’s met titel, SEO-titel, omschrijving en blokken. De winkelbouwer markeert alleen vooraf beoordeelde tekstlocaties met `data-fvslot`. De toepassing genereert `FVMap55.aliases` en `FVMap55.titles`. De browser ontvangt geen vrije HTML of selectors uit het beheer.
2. Beide proefmappen gebruiken identieke versies van `CmsStore.php`, `MediaStore.php`, `content.php`, `blocks.js` en `blocks.css`. De server vergelijkt de bestanden en de tariefreferentie. Maak in de afzonderlijke portaaladapter uit `../holomed-shipping` het tweede argument van `portalPost53` instelbaar. De standaardlimiet is 131072 bytes en alleen de media-aanroep gebruikt 2900000. Controleer zowel de opgegeven lengte als de gelezen bytes, met één extra byte om overschrijding te detecteren. Gebruik JSON-diepte 32. Behoud HTTPS, hostcontrole, beheerderssessie, oorsprong en CSRF-controle.
3. Het portaal gebruikt `websites.php`, `cms.php`, `media.php`, de bestandsnaam `picture.php` voor `admin-picture.php`, de editor-, pagina-, media- en blokbestanden, `palette.js`, de bundel en de portaalhuisstijl. `settings.php` bevat de host, het winkelpad, de tariefreferentie en de private mapnaam. Gebruik een eigen map per proef naast de webroots, dezelfde PHP-eigenaar, modus 0700, geen symlinks en een gedeeld exclusief slot op `guard`. De schrijfacties voor elke pagina gebruiken een tijdelijk bestand en een atomaire hernoeming.
4. De winkel gebruikt `shop-picture.php` als `picture.php`. Roep binnen de geauthenticeerde winkeltransactie `cmsForShop55($dir, $catalog)` aan en lever het resultaat als `cms` naast de beschikbaarheidsvlaggen. Laad de blokrenderer en `integration.js` voor de winkelcode. Hergebruik het bronsjabloon bij ongewijzigde pagina’s. De projectie bevat de twee pagina’s Over ons, afwijkende actieve taalversies en de gebruikte mediaverwijzingen. Houd de proef op noindex en buiten gedeelde caches.
5. `POST cms.php` met `{"op":"list"}` levert het overzicht. `read` vereist een pagina-ID. Gebruik voor `save`, `publish`, `discard` en `undo` de ID en laatst ontvangen `version`. Alleen vrijgave en herstel verhogen `revision`. Voor een concept bevat `pages` beide talen. Per taal zijn maximaal 72 blokken toegestaan, bij Over ons 36. Controleer ook de totale verzoekgrootte.

De privébouw, toegangsconfiguratie, foto's, winkeldata, beheerinhoud en testlogboeken blijven buiten Git. Deze map bevat de bron voor het CMS. Zet de bronmap, tests en documentatie nooit integraal in een webroot. Voor de volledige proef zijn de afzonderlijke winkel- en portaalbouw en de besloten testconfiguratie nodig.
