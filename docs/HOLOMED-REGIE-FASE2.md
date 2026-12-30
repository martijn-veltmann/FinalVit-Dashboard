# Fase 2 · centraal assortiment en voorraad

30 december 2026 · H02/H03, AS-04 en AS-05 · [#57](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/57) en [#70](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/70)

## Status en gebruik

De eigenaar heeft fase 2 aan de centrale regie toegewezen. [Concept-PR #75](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/75) bouwt voort op [de geteste versie van fase 1](https://github.com/martijn-veltmann/FinalVit-Dashboard/commit/2e2d701d025ba998fab54c7c1363d8fe4103d787). De fase 1-branch is ongewijzigd. Beide voorstellen blijven afzonderlijk te beoordelen. Voorlopig controleren de workflows ook wijzigingen tegen de fase 1-branch.

Medewerkers met de juiste beheerrechten vinden in de testversie onder **Business → Assortiment → Webshops · FinalVit** de keuze tussen Assortiment en Voorraadcontrole. Het bestaande beheer blijft standaard uitgeschakeld. Een gebruiker van de beperkte productinvoer krijgt deze functie niet.

- Zoek op artikel, merk of SKU. Filter op onbekende of fysieke nulvoorraad, de meldgrens, een lager plafond, een te controleren Exact-waarneming of een ontbrekende taalkoppeling. De filters tellen verkoopeenheden. Eén artikel kan in meerdere filters staan.
- De actuele fysieke registratie, de afzonderlijke Exact-waarneming en het plafond voor dit kanaal houden hun eigen betekenis. Het kanaalplafond kan lager zijn dan de fysieke voorraad. Een ontbrekende waarneming blijft onbekend. Een gerapporteerde nul blijft nul.
- Vanuit de controleregel opent de gebruiker het bestaande artikel of het bestaande voorraadvenster. Bij terugkeer uit het artikel leest het scherm de centrale gegevens opnieuw en behoudt het de gekozen voorraadfilter. Er is geen tweede voorraadtabel.
- Bij een wijziging in een gekoppeld bronrecord wordt de keuze opnieuw te beoordelen. Het bronkenmerk omvat nu ook de gekoppelde NL- en EN-records. Daardoor moeten oudere rc.39-concepten bij een eventuele overstap opnieuw worden gecontroleerd. De oorspronkelijke beslissingen blijven intact.

## Wat de koppeling bewijst

De werkelijke portaalcode voor lezen, artikelinvoer en conceptkeuzes draait in de afgeschermde MariaDB-proef. Een aparte PHP-proefproducent maakt van een vastgelegde selectie en apart voorraadbewijs een Nederlandstalige en Engelstalige set. De bestaande winkellezer haalt die sets gepagineerd op via een lokale HTTP-dienst. Die dienst gebruikt tijdelijke servicegegevens en accepteert alleen loopback. De browser ontvangt alleen de getoetste winkelweergave.

De openbare HTML, JavaScript en CSS van new.finalvit.com zijn zonder redirects of uitvoering van winkelscripts opgevraagd. Alle acht bestanden kwamen exact overeen met de bewaarde 4.1-versie. De browserproef draait op een plaatselijke kopie van deze bestanden met de bijbehorende lokale afbeeldingen. De bestaande proefadapter voegt de lokale weergave toe en blokkeert de kooproute. Productteksten, mediapaden en weergaveprijzen komen in deze lokale proef uit de winkelkopie. De voorraad, proefvrijgave en reserveringen zijn synthetisch.

De databaseproef gebruikt afzonderlijke testartikelen in GitHub. De twee proeven hebben dezelfde PHP-rekenregels, proefproducent, HTTP-opzet en winkellezer. De databaseproef gebruikt eigen verwachte aantallen en taalgegevens. De browserproef controleert de weergave van de winkelbestanden. Er draait geen permanente verbinding tussen de hosts.

## Herhaalbare controles

| Geval | Verwachte uitkomst |
|---|---|
| Tien fysieke stuks, één losse reservering en één duopak | Zeven losse stuks over. Dezelfde reserveringsregel telt één keer. Een eerder afgeboekte regel telt niet opnieuw mee. |
| Eén los en drie virtuele duopakken | Precies zeven stuks nodig. Twee losse stuks en drie duopakken passen niet. |
| Eigen voorraad van drie voorverpakte sets | Eén gereserveerde set laat twee sets over. De reservering kost geen losse stuks. |
| Drie smaken, in beide talen | Vier, nul en twee stuks. De nul blijft uitverkocht. |
| Geen bewijs, oude waarneming, of ontbrekende dekking | Geen betrouwbare verkoopbare hoeveelheid. De winkel toont onbekend of verlopen. |
| Gewijzigde taalbron of SKU na herimport | Opnieuw beoordelen. De eerdere vrijgave kan de gewijzigde gegevens niet publiceren. |
| Intrekking in één taal en herstart | Beide taalweergaven stoppen. Een oude versie mag de ingetrokken selectie niet opnieuw tonen. |

De [workflow](../.github/workflows/finalvit-workspace.yml) combineert de bestaande portaalcontroles met de [voorraadproef](../.github/tests/finalvit-workspace-supply.php), de [databaseproef](../.github/tests/finalvit-workspace-chain.php) en [HTTP-controle](../prototypes/finalvit/holomed/chain.test.mjs). De databaseproef mag uitsluitend in de tijdelijke CI-database draaien. [Controleer de actuele resultaten op de kop van #75](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/75/checks).

De besloten browserproef vereist een lokale 4.1-kopie, de bijbehorende koppeltabel buiten de winkelmap, PHP 8.3, Node 22.19 of hoger met SQLite, Playwright en Chromium. Voer de volgende opdrachten uit vanuit de repository in een afgeschermde omgeving. FV_STORE wijst naar de uitgepakte proefwinkel. Het tijdelijke bestand bevat winkelpresentatie en blijft buiten GitHub. Testdata zijn kort geldig. Maak ze direct voor de test aan.

```sh
set -eu
umask 077
export FV_PHP_REPLAY="$(mktemp)"
trap 'rm -f "$FV_PHP_REPLAY"' EXIT
node --input-type=module -e 'import {presentation} from "./prototypes/finalvit/publication/preview.mjs";process.stdout.write(JSON.stringify(await presentation(process.env.FV_STORE)))' \
  | php .github/tests/finalvit-workspace-replay.php > "$FV_PHP_REPLAY"
node --test prototypes/finalvit/publication/*.test.mjs
```

## Wat nog openstaat

De koppeling is uitsluitend een technische proef. Een interne selectie is geen verkoopbesluit. De controlewaarde bindt de testinvoer aan een versie en levert geen productieautorisatie. De virtuele samenstelling, koppeltabel en de dekking van alle reserveringen zijn proefinvoer. Er bestaat geen operationele orderverwerking, geen publicatie vanuit het beheer en geen openbare voorraad-API.

Vóór aansluiting op werkelijke gegevens moeten AS-05 en B07 aantonen welke voorraadbron leidend is, op welk meetmoment orders al verwerkt zijn, hoe deelafboekingen, annuleringen en retouren meetellen en wat gebeurt bij gelijktijdige aanspraak op de laatste artikelen. Daarna volgen de productiebevoegdheden, geldigheidsduur, onafhankelijke intrekkingscontrole en afzonderlijke goedkeuring voor een omgeving. De 180 seconden in deze proef zijn uitsluitend een testgrens. De huidige WooCommerce-winkel, beide portaalhosts en de gehoste proefwinkel zijn niet gewijzigd.
