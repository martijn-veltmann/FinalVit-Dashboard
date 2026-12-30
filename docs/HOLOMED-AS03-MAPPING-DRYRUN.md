# AS-03 · Proef met kanaalvereisten

**H02 · 30 december 2026 · Losse technische proef zonder kanaalverbinding.** Zie de [assortimentsroadmap](HOLOMED-ASSORTMENT-ROADMAP.md), [veldmatrix](HOLOMED-ASSORTMENT-FIELD-MATRIX.md) en het [AS-00-contract](HOLOMED-AS00-IDENTITY-CONTRACT.md).

## Doel

De functie `fv_map_dryrun(context, values, profile)` in `portal-catalog-mapping.php` toetst beoordeelde gegevens van één artikel aan één bestemmingsprofiel. Ze geeft kandidaatvelden, aandachtspunten en de gebruikte bronnen terug. `ready` betekent dat deze proef geen blokkade vond. De functie wijzigt geen productfeiten, slaat niets op en benadert geen externe dienst.

## Bron en bestemming

- De bestemming in `context` bestaat uit `organization_id`, `connector`, `account_id`, `channel`, `market`, `product_type`, `locale` en `unit_id`. Het profiel herhaalt in `scope` exact dezelfde bestemming zonder `unit_id`. Zo kunnen meerdere artikelen hetzelfde profiel gebruiken. De account-ID is hoofdlettergevoelig en maximaal 160 ASCII-tekens lang, overeenkomstig AS-01.
- Het profiel wijst in `source_scope` één centrale bron aan met organisatie, connector en account. Bron en doel kunnen verschillende aansluitingen gebruiken binnen dezelfde organisatie. Zo kan een centraal beoordeeld feit naar een webshop gaan. Voor bestaande proefaanroepen vervangt `account_id` de oude sleutel `account`. Een ontbrekende, tegenstrijdige of extra sleutel in de context of scope wordt geweigerd.
- Elk aangeleverd feit bevat zijn eigen `source_scope` met die drie brongegevens en de specifieke `unit_id`. Gedeelde waarden moeten vooraf aantoonbaar voor dat artikel zijn bepaald. De oorspronkelijke herkomst staat in `origin`. Een bron van een ander artikel of account geeft `source_scope_mismatch`. Het betrokken veld blijft buiten de uitvoer.
- De profielhash omvat versie, bron, bestemming en regels. Per kandidaatveld legt `provenance` ook herkomst, status en bronrevisie vast. Een wijziging van bron, bestemming of regel verandert de hash, ook bij een gelijk versielabel.

## Vereisten en controle

Een regel heeft een bronveld, doelveld, bron- en doeltype en een expliciete bewerking. Een leeg profiel, dubbele doelvelden en onbekende opties op regelniveau worden geweigerd. Alleen beoordeelde waarden in de toestand `confirmed`, `inherited` of `overridden` met herkomst en een geldige revisie van 64 hexadecimale tekens komen in aanmerking. Onbekend, gewist en niet van toepassing blijven onderscheiden van een bekende nul of `false`. Optiewaarden vragen een expliciete vertaling. Eenheidsomzettingen vereisen de juiste eenheden, een geverifieerde verhouding en voldoende precisie.

Gebruik `required` voor een vaste verplichting of `required_if` voor een voorwaarde. De proef weigert beide tegelijk. Een voorwaarde bevat alleen `source` en `equals`. De vergelijking ondersteunt booleans, gehele getallen en niet-lege tekst zonder omliggende witruimte. Beide waarden moeten hetzelfde type hebben.

Een ontbrekende waarde, verkeerde bron, onbekende beoordeling of typefout bij een voorwaarde geeft `condition_unknown` en blokkeert het betrokken doelveld. De tekst `"true"` geldt dus nooit als de booleaanse waarde `true`. Bij geldige vergelijkingen bewaart `condition_provenance` ook de bron en revisie van het beslissende feit wanneer het doelveld optioneel blijkt.

## Bewijs en grenzen

De synthetische proef in `.github/tests/catalog-mapping-smoke.php` draait via `catalog-smoke.php`. Ze toetst onder meer organisatie, bron- en doelaccount, connector, markt, artikel, accountlengte, profielwijziging, ongeldige voorwaarden, ontbrekende waarden, nul, `false`, opties en eenheidsomzetting. De uitslag hoort bij de actuele commit in GitHub CI.

Het profiel vergelijkt aangeleverde identificaties. Alleen een toekomstige geautoriseerde aanroeper kan bevestigen dat het artikel en de bron werkelijk bij de organisatie horen. Rechten, echte kanaalschema’s, beoordeling van productfeiten, profielopslag, externe acceptatie en publicatie blijven open. Na AS-01/02 volgt een proef met gevalideerde feiten, versiebeheer en herbeoordeling bij wijziging. Deze stap start geen verkoop, advertentie of betaalde dienst.
