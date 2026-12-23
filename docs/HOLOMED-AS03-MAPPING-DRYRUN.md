# AS-03 · Proefkern voor bestemmingmapping (niet gepubliceerd)

**23 december 2026 · H02 · codeproef / apart werkpakket, geen kanaalverbinding.** Afgeleid van [assortimentsroadmap](HOLOMED-ASSORTMENT-ROADMAP.md), [veldmatrix](HOLOMED-ASSORTMENT-FIELD-MATRIX.md) en [AS-00-contract](HOLOMED-AS00-IDENTITY-CONTRACT.md).

## Doel

Holomed beheert de centrale product-/artikelwaarheid. Een afzonderlijk mappingprofiel vertaalt uitsluitend **een beoordeelde revisie voor één bestemming** naar mogelijke uitgaande velden. Een bestemming = kanaal, connectoraccount, markt, producttype, inhoudstaal en specifieke unit. Mapping overschrijft geen centraal feit en doet geen externe write.

## Pure technische proef

Bestand: `portal-catalog-mapping.php`. Functie `fv_map_dryrun(context, values, profile)` geeft `ready`, kandidaatvelden `outbound`, afzonderlijke `issues`, veldherkomst, versie en context terug. Geen database, netwerk of persoonsgegevens.

- Profielscope exact op **kanaal/account/markt/producttype/taal**; de unit-ID staat afzonderlijk in de run-context. Geen hergebruik van een profiel voor een andere account zonder expliciet gelijkwaardige regels.
- Iedere mappingregel heeft bronveld, doelveld, bron- én doeltype, verplichte of conditionele status, en expliciete doorgeef-/keuzewaarde-/eenheidsomzettingsregel. Geen stille standaard.
- Bronwaarde vereist een getypeerde, beoordeelde toestand, herkomst én exacte 64-tekens bronrevisie. `unknown`, `not_applicable`, `cleared`, onbeoordeelde voorstellen en ontbreken van herkomst worden niet als productfeit uitgezonden.
- Een werkelijk bevestigde **nul of false** blijft geldig. Ontbrekende verplichte feiten blokkeren alleen de betrokken context.
- Waardeopties worden uitsluitend via een expliciete tabel gemapt. Niet-ondersteunde opties blokkeren de betreffende doelwaarde.
- Eenheidsomzetting vereist `verified=true`, exacte bron-/doeleenheid, positieve gehele teller/noemer en bewaakte precisie. Ontbrekende omzetting of precisieverlies blokkeert; geen conversie vanuit producttitels.
- Versie, berekende SHA-256 van het gehele mappingprofiel, bronrevisie en gebruikte bron worden per uitgaande veldwaarde herleidbaar gemaakt. Als een regel verandert zonder dat de getypte versieaanduiding wordt aangepast, verandert de profielhash alsnog; eerdere publicatiebeoordeling mag dan niet worden hergebruikt.
- Een leeg profiel, dubbele doelvelden of een profiel voor de verkeerde account/markt wordt geweigerd.

## Bewijs en grenzen

De bijbehorende test `.github/tests/catalog-mapping-smoke.php` werkt uitsluitend met **synthetische fixtures** en toetst verplichte gegevens, nul/false, ontbrekende bron, onbekende optie, bronbeoordeling, geïsoleerde marktuitkomst, conditionele vereisten, typebotsing en gecontroleerde conversie. De test zit onder de bestaande `catalog-smoke.php`-CI.

**Niet bewezen:** actuele bol/Amazon/FinalVit-veldenschema's, accountrechten, producttoelating, automatische schemaverversing, databaseprofielbeheer, persistente versies, externe acceptatie, mediaupload, aanbod/voorraad/orders of daadwerkelijke publicatie. Profielen in tests zijn uitdrukkelijk géén echte kanaalcertificatie. Ontwikkel/merge- en productie-/medewerkeracceptatie blijven apart.

**Eerstvolgende AS-03-slice:** na een bewezen onafhankelijke native productbasis (AS-01/AS-02), gecontroleerde feiten opnemen met bron-/reviewstatus; profielversies per bestemming opslaan; opnieuw valideren bij categorie-/bron-/schemawijziging; resultaten begrijpelijk bij het product tonen. Pas daarna echte kanaalschema's ophalen via passende rechten. Geen kosten of externe writes uit deze PR.
