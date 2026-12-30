# Centrale regie Holomed en FinalVit

**Technische overdracht van 30 december 2026 · Europe/Amsterdam · gepauzeerd op verzoek van de eigenaar**

## 1. Start hier

Eén toekomstige regiechat coördineert het Holomed-bedrijfsplatform, het centrale assortiment en de nieuwe FinalVit-winkel. De laatste opdracht is de lopende stap afsluiten en daarna wachten. Deze overdracht verleent geen uitvoeringsmandaat. Er is geen volgende fase gestart, geen PR samengevoegd en in deze afsluitende stap niets op een host gewijzigd.

**Einddoel.** Medewerkers beheren artikelen, voorraad, prijzen, content, media, winkelinstellingen, klanten en orders in één Holomed-portaal. Klanten bedienen de afzonderlijk uitrolbare FinalVit-winkel. Het huidige portaal is `mijn.finalvit.com`, de beoogde naam is `portal.holomed.nl`. De proefwinkel heet `new.finalvit.com`. De bestaande WooCommerce-winkel op `finalvit.com` blijft de verkoop verwerken totdat de eigenaar een overgang afzonderlijk accepteert.

**Wat de eigenaar nu kan verwachten.** De nieuwe portaalfunctie bestaat in concept-PR [#73](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/73). De functie staat standaard uit. In het gehoste portaal is deze stap niet geactiveerd. De nieuwe winkel leest nog geen Holomed-gegevens. Er zijn dus geen echte voorraadstanden of conceptkeuzes naar de winkel verzonden.

### Starttekst voor de regiechat

> Je bent de enige regiechat voor Holomed en FinalVit. Lees eerst deze overdracht, AGENTS.md en de leidende roadmap. Controleer daarna uitsluitend lezend de huidige hoofdcommit, PR-koppen, tests, beslissingen, lokale wijzigingen en de laatst aantoonbaar uitgerolde versies. Behandel eerder advies en dit document als context. Scheid werk in GitHub, lokale bewijzen en wat daadwerkelijk op de hosts draait. Leg verschillen en beslissingen voor aan de eigenaar. Behoud de pauze totdat de eigenaar een concrete nieuwe opdracht geeft. Start geen parallel traject, publicatie, migratie, DNS-wijziging of samenvoeging. Houd de bestaande webshop ongemoeid.

## 2. Bronnen, prioriteiten en taakverdeling

- Repository [FinalVit-Dashboard](https://github.com/martijn-veltmann/FinalVit-Dashboard). Basis van deze overdracht is main [`f06b51aa`](https://github.com/martijn-veltmann/FinalVit-Dashboard/commit/f06b51aa11bce3e1f72d345b384086c6923b3658), portaalversie rc.36. Raadpleeg [AGENTS.md](https://github.com/martijn-veltmann/FinalVit-Dashboard/blob/f06b51aa11bce3e1f72d345b384086c6923b3658/AGENTS.md), de [leidende roadmap](https://github.com/martijn-veltmann/FinalVit-Dashboard/blob/f06b51aa11bce3e1f72d345b384086c6923b3658/docs/HOLOMED-ROADMAP.md) en [README](https://github.com/martijn-veltmann/FinalVit-Dashboard/blob/f06b51aa11bce3e1f72d345b384086c6923b3658/README.md). De roadmap meldt een eerder ingelogd waargenomen rc.34 en een onbekende werkerversie. De draaiende versies zijn tijdens de afsluiting niet opnieuw benaderd.
- [#70](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/70) legt de opdracht voor de winkel vast. De gerichte opdracht van 30 december verruimde het werk van alleen proefwinkel naar een afgeschermde portaalwijziging. De zelfstandige beheerproef van versie 4 is een historische referentie. Zij wordt geen tweede administratie.
- [#57](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/57) bezit H02 en AS-00 t/m AS-09. Volg de [assortimentsroadmap](https://github.com/martijn-veltmann/FinalVit-Dashboard/blob/f06b51aa11bce3e1f72d345b384086c6923b3658/docs/HOLOMED-ASSORTMENT-ROADMAP.md), [onderzoeksbasis](https://github.com/martijn-veltmann/FinalVit-Dashboard/blob/f06b51aa11bce3e1f72d345b384086c6923b3658/docs/HOLOMED-ASSORTMENT-RESEARCH.md) en [veldmatrix](https://github.com/martijn-veltmann/FinalVit-Dashboard/blob/f06b51aa11bce3e1f72d345b384086c6923b3658/docs/HOLOMED-ASSORTMENT-FIELD-MATRIX.md). De chat Holomed Assortiment bevestigde bestaande leesfuncties en centraal bewerken. Zij vraagt een onafhankelijk bepaalde verwachte uitkomst voor voorraad na reserveringen. Er is geen vrijgegeven winkel-API aangetoond.
- Holomed AI – Bedrijfsplatform adviseerde native navigatie, afzonderlijke rechten, intrekking over herstarts en geen zelfstandige voorraadmutaties. Deze overdrachtschat blijft op hold. De webshopchat beantwoordt na afsluiting geen vervolgwerk zonder nieuw mandaat. De status van ander lopend werk moet de regiechat opnieuw vaststellen. Er zijn geen andere chats stilgelegd.
- [#51](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/51) blijft leidend voor Shopping en tracking. [Broncontrole](https://github.com/martijn-veltmann/FinalVit-Dashboard/blob/f06b51aa11bce3e1f72d345b384086c6923b3658/docs/FINALVIT-BRONCONTROLE-2026-12-30.md) en [vervolg](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/51#issuecomment-8221338172) beschrijven acht beeldafkeuringen en de nog open keuze over liveherstel. Een geladen rapport of aangetroffen marker bewijst geen ontvangst of juiste ontdubbeling van aankopen. Behoud de bestaande tracking, consent, MU-plugin en Stape. Laat het geparkeerde werk in [#56](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/56) ongemoeid.
- De vaste hoofdvolgorde blijft D04, T01–T05, SEO en groei, centraal assortiment en voorraad, analyse in Actiecentrum, Levertraan.nl en beoordeling van de overgang van FinalVit. Het besluit in #70 staat een eerdere ontwikkelstart voor FinalVit toe. Het verandert geen productiebevoegdheden. Holomed B2B, FinalVit B2C en Levertraan.nl blijven afzonderlijke kanalen. Geen heractivering van Shopify. Mideva blijft apart, Buddiq verzorgt klantcontact. Het type Exact-koppeling is nog te bewijzen.

## 3. Wat staat waar

| PR | Branch | Gecontroleerde code | Betekenis |
|---|---|---|---|
| [#71](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/71) | `codex/finalvit-koppeling-70-3012` | [`57fc1f72`](https://github.com/martijn-veltmann/FinalVit-Dashboard/commit/57fc1f720f5fff6f8a6e2a1f56fae95088c1cd45) | Technisch ontwerp, geen uitvoerbare koppeling |
| [#72](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/72) | `codex/finalvit-prototype-3012` | [`66b9ab9e`](https://github.com/martijn-veltmann/FinalVit-Dashboard/commit/66b9ab9ee30ac9657221668ff8db5a88a9c0b277) | Afzonderlijke winkelproef met nagebootste bron |
| [#73](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/73) | `codex/finalvit-centraal-beheer-70` | [`c7b3d06a`](https://github.com/martijn-veltmann/FinalVit-Dashboard/commit/c7b3d06a3a8a421eb008a86277b7a0e6397560e0) | Portaalcode en controles voor conceptselectie |

Alle drie zijn open concepten op main. #73 bevat alleen de portaalstap en deze overdracht. Geen van de drie branches veronderstelt dat de andere al is opgenomen. Controleer de actuele kop van #73 voor eventuele latere documentcommits. Voor de exacte teststatus van de laatste kop geldt de afsluitende reactie op #73.

### Eerdere resultaten en grenzen

| Onderdeel | Status en bewijs |
|---|---|
| Inventarisatie | Besloten HTML-rapport met doorzoekbare registers voor assortiment, taal, feeds, routes, beelden, vormgeving, accounts, bestellingen, meting en open bronnen. Geen klant- of orderexport in GitHub. |
| Lokale winkel 2–4 | HTML, CSS en JavaScript met gekoppelde taalroutes, navigatie, mand, proefkassa, account en een historische lokale beheerdemo. Er zijn geen echte betalingen of klantaccounts. De vergelijking van v2 omvatte 370 routes op twee breedtes, 740 beelden. Deze meting bewijst geen volledige gelijkheid van latere versies of een echte kassa. Voor 17 Nederlandse prijzen is een verschil tussen het geregistreerde minimum en de getoonde prijs vastgelegd. |
| Publieke preview 4.1 | Eerder geplaatst in de eigen Plesk-map van new.finalvit.com. Geen intern beheerscherm, geen echte kassa, geen portaalverbinding. Eigenaar koos openbare toegang met noindex. Zoekinstructies zijn geen toegangsbeveiliging. Geen vertrouwelijke inhoud op deze host. De bestaande CSP sluit browserverbindingen uit. |
| Galerij | De eerdere correctie beperkte de achtergrond van fotoknoppen bij aanwijzen en focus tot transparant, behield de navigatiepunten en voegde een groene focusrand toe. De lokale galerijcontrole omvatte 200 productroutes op 1440 en 390 pixels. De vooraf opgehaalde stylesheet had SHA-256 `e6804ed9d627fb235f8f3e16b303ebb780d4c72120109328670b8546bcf23b1f`. Na die eerdere publicatie kwam de geleverde stylesheet exact overeen met `e09a3216f74d78692adbca433da92584aeab0a90e1484a1905e03fef622b8ba9`, inclusief noindex in de antwoordheaders. Dit was vóór de huidige stopopdracht. |
| #71 | [Ontwerp](https://github.com/martijn-veltmann/FinalVit-Dashboard/blob/57fc1f720f5fff6f8a6e2a1f56fae95088c1cd45/docs/FINALVIT-NEW-HOLOMED-KOPPELING.md) voor kanaalpublicatie, identiteit, orderketen en hostwissel. [run 52787416308](https://github.com/martijn-veltmann/FinalVit-Dashboard/actions/runs/52787416308) slaagde. De routes zijn voorstellen. |
| #72 | [Proefbeschrijving](https://github.com/martijn-veltmann/FinalVit-Dashboard/blob/66b9ab9ee30ac9657221668ff8db5a88a9c0b277/docs/FINALVIT-NEW-PUBLICATIEPROEF.md) en [broncode](https://github.com/martijn-veltmann/FinalVit-Dashboard/tree/66b9ab9ee30ac9657221668ff8db5a88a9c0b277/prototypes/finalvit/publication). Node.js 24, twee lokale diensten, synthetische bron, alleen lezen. 57 lees- en HTTP-controles, 8 herstelcontroles en 13 browserdeelproeven plus hun overkoepelende controle leverden lokaal 79 geslaagde controles op. De afzonderlijke portaal-CI [run 52792288390](https://github.com/martijn-veltmann/FinalVit-Dashboard/actions/runs/52792288390) slaagde. |
| #73 | Interne Holomed-werkplek voor selectie en centrale voorraadcontrole. Test- en integratiegrenzen staan hieronder. De proef uit #72 leest deze concepten niet. |

De versie-4.1-correctie is reproduceerbaar met de volgende twee regels aan het einde van `shop.css`.

```css
body .fv-gallery button[type=button]:not(.fv-dots button){background:transparent}
body .fv-gallery button[type=button]:focus-visible{outline:2px solid #24371c;outline-offset:-3px}
```

## 4. Technische kaart van #73

**Navigatie.** Business → Assortiment → Webshops · FinalVit → Assortiment en voorraad. De tab staat direct in de bestaande catalogus om diens artikelkaart, kanaalplanning en voorraadvenster te hergebruiken. De voorgestelde afzonderlijke navigatietak Webshops is nog geen afzonderlijk hoofdmenu. De beheerder ziet het doeladres, kan zoeken en filteren, artikelen of smaken kiezen, volgorde instellen, een concept opslaan of intrekken en recente versies bekijken.

| Bestand | Verantwoordelijkheid |
|---|---|
| `auth-status.php`, `portal-finalvit-access.php` | Alleen een geïnstalleerd portaal met een ingelogde beheerder, geldig wachtwoordbeleid, toegestane portaalhost en expliciete gebruikerstoewijzing krijgt de optie. Zonder geldige privéconfiguratie blijft de module verborgen. |
| `index.html`, `holomed-catalog.js`, `holomed-finalvit.js`, `holomed-finalvit.css` | Bestaande portaalnavigatie en themakleuren, NL/EN/DE-labels, statusfilters, keuzelijst per artikel, lokale tabelscroll en terugkeer vanuit het centrale product. `HolomedInventory.open` opent de bestaande centrale voorraadfunctie met de eigen beheerrechten. De kanaalmodule verstuurt geen voorraadopdracht. |
| `finalvit-workspace.php` | Zelfde herkomst, HTTPS en bestaande sessie. GET leest de selectie. POST accepteert uitsluitend JSON, een geldige Origin en het formulierbewijs via de X-Holomed-CSRF-header. Maximaal 65.536 bytes. Geen parameters voor organisatie of kanaal. Fouten 400, 401, 403, 405, 409, 413 en 503 vragen controle, geen blinde herhaling. |
| `portal-finalvit.php` | Gebruikt de bestaande catalogus, voorraad, kanaalregels en Exact-waarnemingen. Maakt per product een bronversie en controleert die onder een transactieslot bij opslaan. Gebruiker, rol, sessie en rechten worden opnieuw getoetst. De schrijfacties zijn uitsluitend `edit` en `withdraw`. |
| `fv_web_decisions` | Aparte InnoDB-tabel met sleutel bereik, product-ID en versienummer. Toevoegen van een versie bewaart eerdere versies, actor en UTC-tijd. Alleen artikelselectie, positie, status en vingerafdruk van de bron. Geen tweede voorraadtabel. De weergave toont tijd en status van de laatste tien versies per product. |
| `README.md`, `portal-view.php`, `docs/HOLOMED-ROADMAP.md` | Voorlopige versie rc.38, status en stopbesluit. Dit branchnummer bewijst geen portaaluitrol. |

**Rechten en installatiegrens.** De bestaande portaalinstallatie is één Holomed-organisatie. De beoogde aansluiting is vast begrensd tot `holomed/finalvit/new.finalvit.com`. De privéconfiguratie `finalvit-workspace.json` hoort buiten de webroot in de bestaande privémap. Velden zijn `enabled`, `scope`, `portal` en `users` met per toegestane beheerder een lijst uit `view`, `edit` en `withdraw`. Slechts één gekozen beheerhost is geldig. Er is geen recht voor goedkeuren of publiceren geïmplementeerd. De portaalbrede rechten van een beheerder op de bestaande catalogus en voorraad blijven ongewijzigd. Dit is geen oplossing voor meerdere organisaties in één database.

De testinstallatie maakt de nieuwe tabel met `fv_web_install` in een lege CI-database. Geen automatische schemawijziging bij het openen van de portaalpagina. Er is geen configuratie, migratie of activering op de echte server uitgevoerd. Voor een eventuele latere uitrol zijn een beoordeelde migratie, herstelproef, controle van de werkelijke portaalversie en apart akkoord nodig. Bij terugval moet de functie uit blijven en de historie bewaard blijven. Geen tabel of voorraad verwijderen.

**Gegevens.** `fv_catalog_master.id` identificeert het product. `fv_catalog_units.id` en `product_id` identificeren artikel en ouder. `fv_catalog_records` geeft een bron-ID per taal. Een ontbrekende of dubbele taalrelatie is een aandachtspunt. De kanaalkeuze in `fv_catalog_plans` en de impliciete FinalVit-standaard zijn geen publicatiebesluit. Een keuze buiten FinalVit wordt uitgesloten. Een impliciete keuze krijgt een melding. Het concept mag onvolkomenheden bevatten en mag nooit als vrijgegeven set worden gelezen. Inactieve artikelen kunnen niet opnieuw worden gekozen. Bronverwijdering en prullenbak verbergen de artikelen zonder hun historie te wissen.

**Voorraad.** `fv_inv_read` levert de fysieke stand en herkomst. `fv_inv_free_read` geeft een aparte Exact-waarneming met peildatum en status. `fv_inv_ceiling` begrenst de fysieke stand met website- en kanaallimiet. Nul, onbekend en controle vereist zijn verschillende uitkomsten. Reserveringen en werkelijk verkoopbaar blijven onbekend. Er is geen bewezen kanaalbewijs met uiterste geldigheid. De tijdstippen in het portaal zijn UTC. Historische standen mogen nooit automatisch naar de winkel gaan.

**Versies.** Een wijziging van de actuele bron of een conflicterend versienummer geeft herbeoordeling of HTTP 409. Een ingetrokken concept herstelt zichzelf niet. Een feitelijke publicatie heeft later een eigen status, bereik, revisie en intrekking nodig. #72 toont hoe een oude winkelrespons geweigerd wordt na intrekking in één taal. De twee technische registers staan buiten de winkel. Gelijktijdige terugplaatsing van beide registers en de bron naar dezelfde oude versie wordt door de lokale proef niet ontdekt. Een onafhankelijk gezag voor intrekkingen blijft nodig.

## 5. Testbewijs van de huidige ontwikkelstap

Na de stopopdracht bevestigde de eigenaar dat de uitrol na bouw en tests uitsluitend voor beoordeling wordt klaargezet. De ontwikkelcode is vastgelegd op [`c7b3d06a`](https://github.com/martijn-veltmann/FinalVit-Dashboard/commit/c7b3d06a3a8a421eb008a86277b7a0e6397560e0). De veertien bestanden van die commit zijn via GitHub teruggelezen en inhoudelijk vergeleken met de lokale werkbestanden. Alle veertien waren gelijk. De afsluitende documentatie is een volgende commit op dezelfde branch.

| Controle | Resultaat op de codecommit | Wat dit wel en niet bewijst |
|---|---|---|
| [run 52797034000](https://github.com/martijn-veltmann/FinalVit-Dashboard/actions/runs/52797034000) · [`.github/tests/finalvit-workspace.php`](https://github.com/martijn-veltmann/FinalVit-Dashboard/blob/c7b3d06a3a8a421eb008a86277b7a0e6397560e0/.github/tests/finalvit-workspace.php) | 31 controles geslaagd in een lege MariaDB 11.4 op GitHub Actions | Administratieve rechten, verkeerde organisatie, host en kanaal, ongeldige positie en dubbele artikel-ID’s, twee talen, artikelen, limieten, nul en onbekend, conceptversies, herbeoordeling, intrekking en behoud van voorraad en voorraadhistorie. De conflictproef gebruikt een oudere versie. Geen belastingproef met meerdere schrijvers. |
| Dezelfde run · [`.github/tests/finalvit-workspace.cjs`](https://github.com/martijn-veltmann/FinalVit-Dashboard/blob/c7b3d06a3a8a421eb008a86277b7a0e6397560e0/.github/tests/finalvit-workspace.cjs) | 4 browsergevallen geslaagd, ook lokaal herhaald | Werkelijke portaal-HTML en scripts met nagebootste JSON. Beheerder op 1440 en 390 pixels, medewerker op 768 pixels en uitgeschakelde functie op 1440 pixels. De laatste twee gevallen doen geen verzoek aan de nieuwe API. Getest zijn onder meer zoeken, kiezen, opslaan, terugkeren via de artikelkaart, het openen van centraal voorraadbeheer, intrekken en een 409-conflict. |
| [run 52797033995](https://github.com/martijn-veltmann/FinalVit-Dashboard/actions/runs/52797033995) | validate, auth en browser geslaagd | Bestaande portaalregressies. Ook `node .github/tests/channel-navigation-smoke.cjs` en JavaScript-syntaxis zijn lokaal gecontroleerd. De nieuwe browsercontrole toetst de drie zichtbare versievermeldingen. |
| Open bewijs | Niet uitgevoerd | Geen ingelogde eindproef tegen een echte portalhost, geen echte accounts, geen migratie van bestaande data, geen externe bestelling of betaling en geen test met fysieke telefoons. De PHP-functies en browser zijn afzonderlijk getest. Cookies, Origin en het nieuwe PHP-eindpunt moeten nog als één HTTP-keten worden getest. Volledige EN/DE- en themacontrole van de nieuwe tab staat open. |

De specifieke tests staan in [`.github/workflows/finalvit-workspace.yml`](https://github.com/martijn-veltmann/FinalVit-Dashboard/blob/c7b3d06a3a8a421eb008a86277b7a0e6397560e0/.github/workflows/finalvit-workspace.yml). De bestaande dashboardworkflow is ongewijzigd. De specifieke workflow voert de PHP-test alleen uit in een lege tijdelijke CI-database. PHP en MariaDB waren niet als lokale programma’s beschikbaar. De test gebruikt geen portaalconfiguratie of productiesleutels. De browser gebruikt Playwright Core 1.51.1 in CI en vervangt netwerkantwoorden door testgegevens. Handmatig herhalen is alleen zinvol in een geïsoleerde checkout met de juiste testomgeving. Richt de test nooit op een bedrijfsdatabase. Pas de versiecontrole bewust aan bij een volgende release.

## 6. Overlap en risico’s bij integratie

Momentopname van open voorstellen rond 18.00 uur in Amsterdam. De overlap is vastgesteld door de gewijzigde paden van de PR’s te vergelijken en relevante bronregels te lezen. Er is geen gecombineerde branch gemaakt of getest. Een groene PR tegen main bewijst geen onderlinge compatibiliteit.

| Traject | Raakvlak | Benodigde beoordeling bij een nieuwe opdracht |
|---|---|---|
| [#60](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/60) · AS-01/02 | Tijdens deze controle veranderde de kop van [`c53e196f`](https://github.com/martijn-veltmann/FinalVit-Dashboard/commit/c53e196ff76f6ef60165559e922b5c4fa9e3a9c4) naar [`91347182`](https://github.com/martijn-veltmann/FinalVit-Dashboard/commit/913471826492fb757482fa03f02e8cddcc38aed3). `holomed-catalog.js` en `docs/HOLOMED-ROADMAP.md` overlappen. Ook het dossier, de toegangslogica en de herimport veranderen. | Behoud de beperkte medewerkerroute en toegangscontrole uit het assortimentwerk. Toets dat de nieuwe tab nooit in de beperkte editor verschijnt. Controleer conceptartikelen zonder geïmporteerde NL/EN-bronrecords, de bronversie en gevolgen van herimport. Bekijk de actuele CI opnieuw. |
| [#63](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/63), [#66](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/66), [#68](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/68) | Externe referenties, voorwaardelijke kanaalcontrole en één product met gekoppeld artikel. Geen gelijk bestand met #73 in de vergelijking. | Betrek deze afspraken bij productidentiteit, kanaalvoorwaarden en bronbewijs. Een gelijke SKU is geen toestemming om te koppelen. |
| [#69](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/69) · D04 | [`5e75ece0`](https://github.com/martijn-veltmann/FinalVit-Dashboard/commit/5e75ece0b70c4bd28f71cbef213e64fec358857f) stelt rc.37 voor. Overlap in `index.html`, `portal-view.php`, `README.md` en de roadmap. Zowel #69 als #73 wijzigt de versieregels van rc.36. | Bepaal één uiteindelijke versie op basis van de dan geldende hoofdbranch. Behoud D04, synchroniseer beide versies in index.html en de PHP-footer en toets opnieuw met de volledige suite. Er is hier geen releasevolgorde vastgesteld. |
| [#71](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/71) en [#72](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/72) | Geen gedeelde gewijzigde bestanden. De simulator kent een vrijgavebesluit en voorziet in synthetisch bewijs dat het portaal nog niet heeft. | Verbind geen conceptregel rechtstreeks aan de lezer. Ontwerpcontract en uitvoerbare winkelproef blijven afzonderlijke bewijsniveaus. |
| [#32](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/32), [#34](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/34), [#44](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/44) | #32 en #34 raken de roadmap. GitHub gaf voor #34 tijdens de controle een samenvoegconflict met main aan. #44 bevat beleidsoverwegingen rond automatische acties. | Laat eerdere handmatige en technische besluiten intact. Een voorstel in documentatie is geen autorisatie voor een liveactie. |

De gedeelde lokale checkout van FinalVit-Dashboard stond op `feature/as01-import-source-isolation-2312` met wijzigingen van de andere werkstroom. #73 is gemaakt met een afzonderlijke kopie van de vastgepinde main-versie. De gedeelde checkout is niet gewijzigd, opgeschoond of omgezet. Geen lokale wijzigingen van anderen opnemen in een nieuwe branch. Hercontroleer bij hervatting ook de actuele werkstatus van #57.

## 7. Uitrolvoorstel voor beoordeling, niet uitgevoerd

De [bestandsvergelijking](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/73/files) is de beoordelingsset. Het is geen kant-en-klare vervanging van de draaiende website. De gecontroleerde runtimebestanden in de branch hebben deze SHA-256-waarden.

```text
cee467f08a32d092b5e044a03fd5e103af414bc0c55ae6f2161cd0983439c776  portal-finalvit-access.php
670d271556459efacdbee3707c25abdf250a4b64a151bc857382be7f5e8b7147  portal-finalvit.php
18c165b3582befdfefe55f5082406314f9475f50052039a008c27e2baf7bc301  finalvit-workspace.php
3e088153e71aff04be84d745650e5b1a459c746e383d015e19b6d372f90e99ef  holomed-finalvit.js
1ca13b902bc4860ccd93ec3a18b90700d785ba4b309f583928116fcbc6c3ce1f  holomed-finalvit.css
ede8ccac4ab3b7c179824eacd366b9a37f05f5cfcfee63dbbec40fbd5caef822  auth-status.php
b65a58dca088c109e9a16ca04627695df80facf42a9042f665ccfdf5b9960371  holomed-catalog.js
dee76e25c8c4b96d92b14b5c06a616a1da6c5e43407467549b8781c1695ea42c  portal-view.php
307ff2bdfd006e7313c6cd6b6e39f318ff7af4902e17d258d35552771ad6a147  index.html
```

1. **Vooraf vaststellen.** Controleer na nieuwe opdracht de daadwerkelijke host, build, PHP-versie, de actieve portaalcode, databaseversie, migratiehistorie, private map, eigenaarschap en herstelmogelijkheid. Controleer het verschil tussen de gemelde rc.34 en de basis rc.36. Een losse kopie van de negen bestanden op rc.34 is niet getest. Lever documentatie, fixtures, CI-bestanden en lokale testgegevens nooit mee aan de publieke webroot.
2. **Beoordeling.** Vergelijk de voorwaarden van #60, #69 en #73 opnieuw op actuele commits. Toets de volledige combinatie op een afzonderlijke besloten omgeving met synthetische gegevens. Controleer geldige, verlopen en ingetrokken sessies, foutieve herkomst, CSRF, uitschakeling, gelijktijdige wijzigingen, herimport, terugzetten en dubbele verzending na een verloren bevestiging.
3. **Databasetoets.** Beoordeel de DDL in `fv_web_install`, bestaande tabellen van catalogus en voorraad, het recht op selecteren en toevoegen, de afzonderlijke roltoewijzing en een herstelbare back-up. Er is alleen een creatiefunctie voor de nieuwe tabel, geen goedgekeurd productiemigratiescript. Meet de kosten van het lezen van de hele catalogus en de historie bij de werkelijke omvang. De huidige proef beperkt de getoonde historie tot tien gebeurtenissen per product, niet de volledige onderliggende query.
4. **Toegang.** De functie blijft uit bij ontbrekende configuratie. De ontwerpgrens is uitsluitend de geconfigureerde portalhost, beheerrol, persoonlijke rechten en vaste proefwinkel. Het beheer van de centrale voorraad behoudt de bestaande portaalrechten. Beoordeel die apart. Een toekomstige proefpublicatie heeft eigen goedkeurings- en publicatierechten nodig. Geen voorbeeldaccount of sleutel activeren.
5. **Aanvaardingsgrens.** Een afzonderlijk eigenaarsbesluit is nodig vóór uitrol. Controleer de normale inlog en de afwezigheid van de tab voor onbevoegden. Controleer dat de voorraad en de winkel bij een conceptwijziging ongemoeid blijven. Controleer het logboek en het blokkeren bij een gewijzigde bron. Terugval moet de functie afsluiten, de vorige gecontroleerde portaalversie en instellingen herstellen en de besluitgeschiedenis behouden. De winkel, DNS, tracking en voorraad vallen niet onder dit uitrolvoorstel.

## 8. Open werk voor de regiechat

Dit is een afhankelijkhedenlijst. Geen van deze taken wordt door deze overdracht gestart.

| Open onderwerp | Vereist besluit of bewijs | Afhankelijkheid |
|---|---|---|
| Centrale publicatieset | Eigen testset vanuit #57 met onafhankelijk verwachte uitkomst voor los artikel, smaken, voorverpakking, virtuele bundel, twee talen, verwijdering en intrekking. Afspraak over identificatie, revisie, paginering, serialisatie, geldigheid en bronwissel. | H02, AS-01 t/m AS-05, #63, #66, #68, #71, #72 |
| Werkelijke beschikbaarheid | Stel de bron, peildatum, reeds verwerkte orders, reserveringen, kanaalgrenzen, retourinspectie en reconciliatie vast. Toets de laatste eenheden tegelijk als los artikel en bundel. | H01, H03, AS-05 en B07 |
| Inhoud en prijzen | Eigenaarschap van marktprijzen, btw, valuta, staffels, promoties en media. Controleer vertaalstatus, beeldrechten, dossier en toegestane claims per kanaal. Een concept of goedgekeurde tekst is geen toestemming tot vrijgave. | H02, H05, kanaalredactie, B01–B04 |
| Volledig beheer | Pagina’s, functies, navigatie, instellingen en publiceren vanuit Holomed blijven open. Gebruikersrechten en terugval per proces zijn nodig. Geen tweede beheeromgeving maken. | Bedrijfsplatform, #70, #71 |
| Klant, mand en order | B2C-sessies gescheiden van medewerkers. Opnieuw offreren, reserveren, idempotente order, betaalbewijs, verzending, retour en administratie. Geen echte betaling of mail in een proef. | H01, H03, H04, H05, B07 |
| Besloten winkelproef | Aparte afgeschermde omgeving, serveridentiteit, rechten, beveiligd transport en onafhankelijk intrekkingsbewijs. Herhaal de contractproeven met een onafhankelijk gebouwde producent. | #57, #70, #71, #72 en platform |
| Domeinen en migratie | Behoud de administratie-ID’s, controleer sessies, callbacks, cookies, TLS, authenticatie, SEO-routes, meettoestemming, acceptatie en terugval op beide hosts. Eén actieve schrijver per proces. | Afzonderlijk eigenaarsbesluit na repetitie en bewijs |

## 9. Lokale bewijsstukken en grenzen van GitHub

Onder de besloten werkmap van de oorspronkelijke FinalVit-chat zijn de volgende bestanden herkenbaar aan hun relatieve naam. De lokale kopie van deze overdracht hoort in de map met de inventarisatie. GitHub bevat de projectcode, tests, beslissingen, bronverwijzingen en controlewaarden. De oorspronkelijke winkelbeelden, bedrijfsrapporten, koppeltabel, hosttoegang, klantinformatie en lokale testregisters zijn bewust niet naar GitHub gekopieerd.

| Relatief pad | Betekenis |
|---|---|
| `FinalVit-inventarisatie-2026-12-30.html` | Inventarisatie en registers. SHA-256 `34abd29bab85d771fbecb161aed5845bcdcafd77f8727bd5f5e11694552ca78c`. |
| `Resultaat/FinalVit/docs/` | Bronnenregister, prijsafwijkingen, historische visuele vergelijking, klantreis en beheerdemo. |
| `Resultaat/FinalVit-lokaal.zip` | Lokale historische versie met beheerdemo. SHA-256 `daa4e4c8eefe88124ccafc9b1e28b8ad16b005aff959c3ae531c6b49c02567f2`. |
| `Resultaat/FinalVit-new-4.1.zip` | Statische preview zonder beheerdemo, met galerijcorrectie. SHA-256 `9509c3928cb61dfffcc6685c97d39513f08bb23a44e156294539b0285217a08d`. De hash betreft het lokale archief. |
| `Resultaat/FinalVit/Koppeling/LEESMIJ.md` en `lokaal/testverslag.txt` | Gebruik en bewijs van de geïsoleerde lezer. De eerdere lokale poorten 48732 en 48736 zijn geen hostingadressen. Een open lokale tab zegt niets over een echte verbinding. |
| `fase7/portaal/` en `fase7/beelden/` | Afzonderlijke ontwikkelkopie van #73 en twee browserbeelden met proefgegevens. De GitHub-branch is leidend voor review. |

**Afsluiting.** Bewaar deze ene overdracht als ingang. De afsluitende controle op #73, de verwijzingen bij [#70](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/70) en [#57](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/57) en de actuele PR- en CI-status zijn samen het hervatpunt. De volgende actie is wachten op een nieuw besluit van de eigenaar.
