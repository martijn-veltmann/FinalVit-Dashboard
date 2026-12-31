# Holomed · Eigen websites · FinalVit 5.8

De beheerder opent [Alle pagina’s](https://mijn.finalvit.com/proef-58/websites.php) met de bestaande Holomed-login. De inhoud hoort uitsluitend bij de aparte testwinkel onder `/v5-8/`. De release bevat 232 paginaparen, 464 taalversies en 25 alternatieve paden. Een alternatief pad deelt de redactie van zijn hoofdpagina. De proefwinkel en het portaal hebben ieder hun eigen toegang.

## WebwinkelKeur

Kies in de [startpagina](https://mijn.finalvit.com/proef-58/websites.php?pagina=home&taal=nl) of [Klantbeoordelingen](https://mijn.finalvit.com/proef-58/websites.php?pagina=customer-reviews&taal=nl) het blok **WebwinkelKeur**. Kies bij andere pagina’s **Blok toevoegen → Winkel → WebwinkelKeur**. Pas per taal de kop en de weergave aan. De startpagina toont standaard drie kaarten en de informatiepagina zes ervaringen in een lijst. **Alleen winkelscore** verbergt de ervaringen. In het beheer staat een plaatsaanduiding. De werkelijke ervaringen verschijnen na vrijgave in de testwinkel.

Beheer de [koppeling](https://mijn.finalvit.com/proef-58/websites.php?webwinkelkeur=1) via de beheerderslogin. Gebruik alleen de [openbare leessleutel](https://docs.webwinkelkeur.nl/api/authentication/) van het bestaande FinalVit-profiel. Het beheer stuurt via `cms.php` de sectie `webwinkelkeur` met `op` gelijk aan `status` of `connect`. Alleen bij het koppelen is `publicCode` nodig. De server valideert de code bij het vaste webshop-ID en bewaart de configuratie apart buiten de webroots. De beheerstatus bevat geen sleutel of recensieteksten. Neem de configuratie niet op in een release of testlog.

De winkel roept via `integration.js` uitsluitend op pagina’s met zo’n blok de ingelogde winkelroute `POST api.php` met `act=reviews` en `lang=nl` of `en` aan. Gebruik vanuit de winkeladapter `WebwinkelKeur::read` met de private proefmap, buiten de ordertransactie. Geef het resultaat als `source` terug. De service gebruikt HTTPS en twee vaste GET-aanroepen voor het [profielgemiddelde en aantal](https://docs.webwinkelkeur.nl/api/ratings/retrieve_summary/) en de [recente ervaringen](https://docs.webwinkelkeur.nl/api/ratings/retrieve/). De score omvat de bronnen die op het profiel meetellen. De schaal volgt het [Nederlandse profiel](https://www.webwinkelkeur.nl/webshop/FinalVit-com_1208183) en het [Engelse profiel](https://www.valuedshops.com/webshop/FinalVit-com_1208183). De winkel toont per beoordeling één tot vijf sterren.

Van de 24 meest recente resultaten worden maximaal zes geldige teksten in bronvolgorde gebruikt. Alleen de waardering, datum, tekst en beschikbare Nederlandse of Engelse vertaling gaan mee. Namen en ordergegevens blijven buiten de gegevens die het blok opvraagt. Het blok markeert een vertaling en kan de originele tekst tonen. Het afzonderlijke bestandsslot en de bewaartermijn van vijftien minuten houden de aanvraag gescheiden van voorraad en afrekenen. Bij ontbrekende of verlopen gegevens en een onbereikbare dienst blijven de kop en de profiellink over. De proef vraagt geen productreviews op en verstuurt geen uitnodigingen.

## Header, menu en footer

Kies de taal en het onderdeel in het beheer. De selectie voor de hele website staat los van elk paginaconcept.

- [Header](https://mijn.finalvit.com/proef-58/websites.php?site=header&taal=nl) bevat het logo, de alternatieve tekst, de melding met optionele verwijzing, zoeken, account, winkelwagen en het bovenmenu.
- [Menu](https://mijn.finalvit.com/proef-58/websites.php?site=menu&taal=nl) biedt aparte lijsten voor desktop en mobiel met maximaal drie niveaus. Kies een bestaande pagina in de juiste taal. Je kunt links een andere naam geven en verplaatsen. **Desktopmenu overnemen** vervangt na bevestiging het mobiele menu van de gekozen taal.
- [Footer](https://mijn.finalvit.com/proef-58/websites.php?site=footer&taal=nl) bevat het logo, de kolommen, juridische links, sociale media, nieuwsbrief en onderste regel. Externe voorbeeldlinks en de nieuwsbrief versturen in deze proef niets.

Controleer beide talen en beide menulijsten voor je **Bewaar concept** en **Vrijgeven in 5.8** kiest. Eén vrijgave geldt voor header, menu en footer samen in beide talen. Herlaad de winkel. Via **Versies** kun je één publicatie terug als er geen concept openstaat. In de kassa verschijnt een compacte weergave zonder nieuwsbrief en sociale media. Taalkeuze en betaalfuncties blijven afzonderlijk geregeld.

## Pagina’s en blokken

Zoek op titel, pad of artikelnummer en kies de Nederlandse of Engelse titel. **Pagina & SEO** bevat de paginakop, zoektitel en beschrijving. **Blok toevoegen** toont visuele voorbeelden met zoeken en filters.

- Met **Uitlichten** kies je een openingsbanner, informatiekader, oproep met knop of losse knop.
- **Tekst** bevat een tussenkop, visuele teksteditor, citaat en uitklapbare vragen.
- Onder **Beeld** staan een afbeelding met bijschrift, fotogalerij en profiel.
- **Indeling** biedt beeld met tekst, kaarten, twee kolommen, een tabel met koprij en een scheidingslijn met instelbare ruimte.
- Onder **Winkel** staan WebwinkelKeur, een product en een productrij. Prijs en beschikbaarheid komen uit de testcatalogus.

Alle 464 taalversies werken met één blokkenlijst per taal. De basis bevat 9.364 blokken, waaronder 81 tabellen. De 19 typen in **Blok toevoegen** zijn vrij te plaatsen, te dupliceren en te verwijderen. De titel blijft één keer aanwezig en is aanpasbaar. Verplaats een blok door slepen of via **Omhoog** en **Omlaag**. Controleer het resultaat ook in de [testwinkel](https://new.finalvit.com/v5-8/) met het persoonlijke startbestand.

Op bijvoorbeeld de [productpagina](https://mijn.finalvit.com/proef-58/websites.php?pagina=product-10684&taal=nl) kun je de galerie en het bestelblok afzonderlijk verplaatsen. De 870 winkelfuncties zijn gekoppeld aan hun oorspronkelijke pagina en taal. Het beheer toont hiervoor een herkenbare plaatsaanduiding. De winkel zelf regelt onder meer de prijs, productkeuze, beschikbaarheid, formulieren, winkelwagen en kassa. De server weigert ontbrekende, gewijzigde of gedupliceerde systeemblokken. Navigatie en voettekst gelden voor de hele website en staan buiten deze paginalijsten.

De proef start vanuit de basis van 5.7. Eigen concepten, vrijgaven en uploads in het eerdere beheer blijven daar. Juridisch, Cookiebeleid, Disclaimer en de oude affiliate-registratie hebben in beide talen alleen een titel. De andere registratiepagina is een aparte route. Controleer inhoud en bestemming vóór ingebruikname.

Een concept bevat de inhoud van beide talen voor één pagina. Na **Bewaar concept** blijft de proefwinkel ongewijzigd. **Vrijgeven in 5.8** valideert beide talen en publiceert het paar samen. **Versies** biedt één herstelstap als er geen openstaand concept is. Een gelijktijdige wijziging krijgt HTTP 409. Behoud eigen tekst en vergelijk de nieuwste versie voor je opnieuw opslaat. Het logboek bewaart de laatste 30 acties. De aanduiding Basis keert terug wanneer herstel de oorspronkelijke inhoud terugzet.

De [mediabibliotheek](https://mijn.finalvit.com/proef-58/websites.php?media=1) bevat 237 bestaande afbeeldingen bij installatie. Labels en alternatieve teksten zijn per taal aan te passen. Een blok bewaart zijn eigen alt-tekst. Een bibliotheekwijziging herschrijft bestaande publicaties dus niet. De proef ondersteunt JPG, PNG en WebP tot 2 MiB per bestand, maximaal 4.096 pixels per zijde en 6 megapixels. Eigen uploads delen een limiet van 24 MiB. De server decodeert en hercodeert de beelden met GD. Alleen actieve verwijzingen openen een geüploade afbeelding binnen de ingelogde proefwinkel.

## Lokale controle

Gebruik PHP 8.3 met GD, Node.js en npm. Kies een kleine eigen foto voor de tweede test.

```sh
php Cms.test.php
php Layout.test.php
php WebwinkelKeur.test.php
php media.test.php /pad/naar/eigen-foto.webp
src="$PWD"
out="$(mktemp -d)"
cp package.json package-lock.json "$out/"
(cd "$out" && npm ci --ignore-scripts --no-audit --no-fund && node "$src/compile.cjs")
```

De pagina- en navigatietests controleren respectievelijk 243 en 36 gevallen. De mediatest gebruikt een tijdelijke privémappenstructuur. Voer hem ook uit met een JPG en een PNG. De bouwstap bundelt Tiptap uit `rich.js` en levert `rich-bundle.js` en `NOTICES.txt`. Lever de licenties mee.

## Koppeling in de aparte proef

1. De besloten bouwomgeving maakt `content.php` met `items` per stabiele pagina-ID, `alias` van alternatief naar hoofdpad en `library` met `images`, `products` en `paths`. Elk item heeft een type, labels, taalpaden en pagina’s met titel, SEO-titel, omschrijving en blokken. De winkelbouwer levert `FVMap58.pages`, `FVMap58.aliases` en een beperkte `FVMap58.library` voor de volledige basis. De kassa krijgt haar eigen deelverzameling. Het blok `title` gebruikt de paginatitel, `native` verwijst via een gecontroleerde sleutel naar een bestaande winkelfunctie. Het beheer levert geen uitvoerbare HTML of selectors.
2. Beide proefmappen gebruiken identieke versies van `WebwinkelKeur.php`, `CmsStore.php`, `LayoutStore.php`, `MediaStore.php`, `content.php`, `blocks.js` en `blocks.css`. De server vergelijkt de bestanden en de tariefreferentie. Maak in de afzonderlijke portaaladapter uit `../holomed-shipping` het tweede argument van `portalPost53` instelbaar. De standaardlimiet is 131072 bytes. Het CMS gebruikt 528384 bytes en de media-aanroep 2900000. Controleer zowel de opgegeven lengte als de gelezen bytes, met één extra byte om overschrijding te detecteren. Gebruik JSON-diepte 32. Behoud HTTPS, hostcontrole, beheerderssessie, oorsprong en CSRF-controle.
3. Het portaal gebruikt `websites.php`, `cms.php`, `media.php`, de bestandsnaam `picture.php` voor `admin-picture.php`, de editor-, pagina-, media- en blokbestanden, `palette.js`, de bundel en de portaalhuisstijl. `settings.php` bevat de host, het winkelpad, de tariefreferentie en de private mapnaam. Gebruik een eigen map per proef naast de webroots, dezelfde PHP-eigenaar, modus 0700, geen symlinks en een gedeeld exclusief slot op `guard`. De schrijfacties voor elke pagina gebruiken een tijdelijk bestand en een atomaire hernoeming.
4. De winkel gebruikt `shop-picture.php` als `picture.php`. Roep binnen de geauthenticeerde winkeltransactie `cmsForShop58($dir, $catalog)` aan en lever het resultaat als `cms` naast de beschikbaarheidsvlaggen. Laad de blokrenderer en `integration.js` voor de winkelcode. Gebruik `components.css` voor de winkel en `checkout.css` voor de kassa. Roep `FVEditorial.lookup` aan met het huidige pad en de winkelprojectie. Na initialisatie van de winkelfuncties bouwt `FVEditorial.amend` de volledige pagina op en verplaatst de bestaande bediening naar haar blokken. Geef de kassamodus expliciet door bij afrekenen. De projectie bevat de twee pagina’s Over ons, afwijkende actieve taalversies en de gebruikte mediaverwijzingen. Houd de proef op noindex en buiten gedeelde caches.
5. `POST cms.php` met `{"op":"list"}` levert het overzicht. `read` vereist een pagina-ID. Gebruik voor `save`, `publish`, `discard` en `undo` de ID en laatst ontvangen `version`. Alleen vrijgave en herstel verhogen `revision`. Voor een concept bevat `pages` beide talen. Per taal zijn 1 tot 240 blokken toegestaan. De twee gevalideerde taalversies samen mogen maximaal 524288 bytes beslaan.
6. Vul in `content.php` ook `layout` met de twee oorspronkelijke taalversies. Laad `layout-editor.js` en `layout-editor.css` in het portaal. Voor het beheer van de hele website gebruikt `POST cms.php` de sectie `layout` en een van de bewerkingen `read`, `save`, `publish`, `discard` en `undo`. Stuur bij schrijven de laatst gelezen `version` en bij opslaan ook `pages` met de sleutels `nl` en `en`. De server controleert onder meer bestemming, taal, mediarol en diepte. Alleen de actieve versie verschijnt in `cms.layout`.
7. Laad `layout.js` en `layout.css` in de winkel en de kassa. Gebruik `FVLayout58.shop` vóór het koppelen van de navigatie en `FVLayout58.checkout` in de kassa met de winkelprojectie en taal. Koppel de afbeeldingen van actieve logo’s via dezelfde geautoriseerde beeldroute als de paginamedia.

De privébouw, toegangsconfiguratie, foto's, winkeldata, beheerinhoud en testlogboeken blijven buiten Git. Deze map bevat de bron voor het CMS. Zet de bronmap, tests en documentatie nooit integraal in een webroot. Voor de volledige proef zijn de afzonderlijke winkel- en portaalbouw en de besloten testconfiguratie nodig.
