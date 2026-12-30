# Assortiment en voorraad in de FinalVit-proefwinkel

30 december 2026 · werkstroom #70 · aansluiting op #57 en ontwerp #71 · concept voor gezamenlijke toetsing

## Wat werkt

Een lokale winkelserver leest twee taalversies van een synthetische Holomed-publicatie over HTTP. De winkelserver controleert de volledige set voordat hij artikelen toont. De browser ontvangt één weergave van de voorraad per artikel, met Nederlandse en Engelse tekst. De bron kan tijdens de proef worden vervangen of ingetrokken. Een gewijzigde lijst vervangt de eerdere weergave. Bij een mislukte controle verdwijnt de lijst.

De code in `prototypes/finalvit/publication/` werkt los van het portaal. Voor deze proef is Node.js gebruikt. De uiteindelijke servertechniek staat nog open. Dit is geen portaalrelease. De bestaande winkel, de publieke preview, de portaalhosts, DNS en de centrale catalogus zijn niet verbonden met deze testservices.

| Situatie | Verwacht in de winkel |
|---|---|
| 7 losse artikelen, bundel van 2, bovengrens 8 bundels | 7 los of maximaal 3 bundels uit dezelfde voorraad |
| 1 los exemplaar | Het losse artikel is beschikbaar. De bundel is uitverkocht |
| 0 beschikbaar | Uitverkocht |
| Geen geldig bewijs of alleen een intern aantal | Voorraad onbekend, ook voor de bundel |
| Bewijs op of na de vervaltijd | Voorraad verlopen |
| Drie smaken met 4, 0 en 2 exemplaren | Per smaak een eigen artikel en voorraad. De taalkeuze verandert de aantallen niet |
| Kleiner assortiment | De verwijderde smaak en bundel verdwijnen ook uit selectie en detailroutes |
| Ingetrokken versie, verbindingsfout of onvolledige set | Geen lijst, knop voor een nieuwe controle |

## Herhaalbare controles

Gebruik Node.js 24 vanuit de hoofdmap van de repository.

```sh
cd prototypes/finalvit/publication
node --test reader.test.mjs checkpoint.test.mjs
```

De 57 leesproeven en 8 controles op intrekking gebruiken de standaardbibliotheek van Node.js 24.24, inclusief node:sqlite, en lokale netwerkpoorten. De tests controleren ook foutieve autorisatie, kanaal, account, markt, taal, ontbrekende pagina’s, oude revisies, dubbele componenten, voorraad van een voorverpakte set, afgebroken verbindingen en gelijktijdige leesverzoeken. Er zijn geen externe sleutels nodig.

Voor de optionele winkelproef is de lokale 4.1-winkel nodig. De code controleert de identiteit van de HTML, de winkelcode en de lokale artikelbron. Naast de map met `index.html` staat in de bovenliggende map een besloten `bindings.json`. Dit bevat vijf paren `[oudergroep, artikelgroep]` als tekst, in volgorde van los artikel, duopak en drie smaakvarianten. Deze testkoppelingen, prijzen, afbeeldingen en winkelbestanden blijven buiten GitHub. Ze geven geen toestemming voor een zakelijke koppeling. De browserproef gebruikt Playwright en Chromium.

```sh
# Eenmalig in een lege proefomgeving. Gebruik afzonderlijke paden buiten de winkelmap.
node checkpoint.mjs --init "$FV_STATE" "$FV_WITNESS"
# Ook bij elke volgende start dezelfde twee paden gebruiken
node preview.mjs "$FV_STORE" 48736 "$FV_STATE" "$FV_WITNESS"
# In een tweede terminal met dezelfde map en FV_STORE
node --test browser.test.mjs
```

Bij ontbrekende `FV_STORE` wordt de browserproef overgeslagen. In de lokale uitvoering zijn dertien deelproeven uitgevoerd, plus de overkoepelende controle. Samen met de leesproeven en intrekkingstests telt de testrunner 79 geslaagde controles. Ze omvatten Chromium op 1440 en 390 pixels, taal- en smaakwisseling, voorraadfilter, uitval, intrekking bij geopende pagina, servertoegang en geblokkeerde verkoop. Dit test nagebootste schermformaten. De code onderbreekt de proef bij een afwijkende 4.1-winkelversie.

## Voorstel voor de grens met Holomed

De twee betrokken werkstromen zijn op 30 december geraadpleegd. Assortiment bevestigt dat een vrijgegeven publicatieset voor de winkel nog ontbreekt. Bedrijfsplatform vraagt om serverzijdige autorisatie, versiecontrole en beschikbare voorraad na reserveringen. De velden hieronder zijn de concrete invulling in deze proef en vragen nog gezamenlijke bevestiging.

| Holomed | Interpretatie in deze proef |
|---|---|
| `fv_catalog_master.id` | `productId` als tekst |
| `fv_catalog_units.id` en `product_id` | `unitId` en bevestigde bovenliggende product-ID |
| `fv_catalog_records` | Bevestigde bronreferentie per taal, artikel en aansluiting. Geen koppeling op naam, SKU of GTIN |
| `fv_catalog_plans.channels` en actiefstatus | Onvoldoende voor publicatie. Er is een apart vrijgavebesluit per revisie nodig |
| `fv_catalog_stock.quantity` en `updated_at` | Interne stand. De proef verlangt expliciet kanaalbewijs met bron en geldigheid na reserveringen |

1. De server gebruikt een dienstidentiteit en controleert organisatie, kanaal `finalvit`, aansluiting, markt en taal. De testdienst accepteert alleen GET op 127.0.0.1. De tijdelijke sleutel per scenario blijft in het serverproces.
2. `GET /v1/publications/current` levert `schemaVersion=1`, de vijf selectievelden, `publicationId`, `revision`, `status=released`, `publishedAt`, `expiresAt`, `rowCount` en `digest`. In deze proef delen beide talen één oplopende revisie en publicatietijd. Elke taal heeft een eigen publicatie-ID. Het advies over generatie- en publicatietijd vereist nog afstemming als die twee momenten in het portaal uiteenlopen.
3. `GET /v1/publications/{revision}/items` levert pagina’s. Volgende pagina’s krijgen `?cursor=…`. Controleer per pagina dezelfde selectie, revisie, publicatie-ID en cursor. Controleer het totale aantal en de SHA-256 van de UTF-8-weergave van `JSON.stringify(rows)` in bronvolgorde. Dit is een integriteitscontrole binnen de proef. Spreek voor een tweede implementatietaal de serialisatie en vertrouwensgrens expliciet af.
4. De lezer controleert opnieuw beide manifesten na de laatste pagina. Bij verschil, ongeldige koppeling of afwijkende voorraad per taal faalt de hele lezing. Een identieke herlezing heeft geen bijwerking. De winkel bewaart het hoogste geaccepteerde revisienummer, de vingerafdruk van beide manifesten en de hoogste ingetrokken revisie duurzaam buiten de winkelmap.
5. De proef verwacht `availability.basis=available-after-reservations`, bron, geheel aantal, `observedAt` en `validUntil`. Tijden zijn UTC met milliseconden. Het kanaalplafond van de bundel en de beschikbare aantallen per component bepalen samen de bovengrens. Een voorverpakte set heeft een eigen voorraadpositie. Geneste virtuele bundels worden geweigerd. Alle bedragen zijn gehele eurocenten.
6. De browser controleert iedere vijf seconden en verbergt het assortiment bij een fout of bij de geldigheidsgrens. Een intrekking wordt uiterlijk bij de eerstvolgende geslaagde controle zichtbaar, bij een aanvraagfout sluit de weergave. Er is geen reservering, kassa, eigen voorraadboek of verkoop. De standaard winkelgegevens vervangen een ontbrekende publicatie nooit.

## Intrekking en herstel

De lokale winkel gebruikt twee SQLite-bestanden met dezelfde technische status, gescheiden van de winkelbestanden en de cache. De sleutel omvat schemaversie, organisatie, kanaal, aansluiting, markt, het taalpaar en de proefsituatie. De aantallen en artikelinhoud worden niet opgeslagen. Beide bestanden worden binnen één transactie vergeleken en bijgewerkt. Een intrekking geldt voor beide talen en blokkeert ook de bundel. Alleen een hogere, volledig vrijgegeven en opnieuw gecontroleerde versie mag dan worden getoond. Een identieke herlezing van een geldige revisie wijzigt niets.

De tests herstellen een oude publicatie na intrekking, heropenen het register en herstarten beide diensten. De browser toont in beide talen geen artikelen tot een hogere geldige versie verschijnt. Ook een afzonderlijk Node-proces weigert de ingetrokken revisie. Bij beschadiging, ontbreken, verwisseling of eenzijdig terugzetten van een registerkopie stopt de proef. Start bij een fout geen leeg register en herstel alleen na verificatie bij de bevoegde bron.

**Resterende grens.** Twee lokale bestanden beschermen tegen het terugzetten van de winkel, een oude respons of één registerkopie. Gelijktijdig terugdraaien van beide registers én de bron naar dezelfde oude toestand kan de proef niet zelfstandig herkennen. Voor echte gegevens is een onafhankelijke, actuele intrekkingscontrole nodig buiten hetzelfde herstelbereik. Een onbereikbare bron of onbetrouwbare status moet de weergave blijven blokkeren. De proef gebruikt periodieke controles en biedt geen onmiddellijke melding vanuit het portaal.

## Vervolg

- #57 levert een onafhankelijk testvoorbeeld met bevestigde koppelingen, vrijgave en intrekking, bron, reserveringsgrens en geldigheid. Spreek de precieze betekenis van iedere verkoopeenheid en bundel af.
- Bedrijfsplatform bevestigt de publicatiebevoegdheid, de autorisatie van de dienst, de tijdsgrenzen en het herstel na een herstart. Een echte toegang vraagt een besloten omgeving, beveiligd transport en afzonderlijke goedkeuring.
- #70 herhaalt dezelfde controles tegen de onafhankelijke bron. Een afgeschermde proef met echte gegevens blijft een aparte beslissing. AS-05 en B07 moeten nog bewijzen hoe gelijktijdige reserveringen, bestellingen, annuleringen en retouren worden verwerkt.

Terugval bestaat uit stoppen van de twee lokale diensten. Er zijn geen wijzigingen in een bedrijfsdatabase om terug te draaien.
