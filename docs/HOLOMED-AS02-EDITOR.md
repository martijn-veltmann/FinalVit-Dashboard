# AS-02 · Beperkte assortimentsinvoer

**Ontwikkelproef voor T13 · 30 december 2026 · [#60](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/60) · [voortgang #57](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/57)**

De proef geeft twee fictieve medewerkers elk een eigen werkomgeving in één afgeschermde Holomed-catalogus. Medewerkers kunnen een dubbel artikel herkennen en een eigen concept uitwerken. De bestaande portaalrollen blijven apart. Er is geen route om de proefrol via gebruikersbeheer toe te kennen.

## Wat de medewerker kan doen

| Onderdeel | Toegestaan in de proef | Grens |
|---|---|---|
| Bestaande artikelen | Gepubliceerde, zichtbare Woo-artikelen opzoeken op naam, SKU of GTIN. Merk en uitvoeringen bekijken. | Alleen actieve, herkenbare product- en artikelrelaties. Geen toegang tot ruwe brongegevens, prijzen, voorraad, media of publicatiekeuzes. |
| Nieuw concept | Eén artikel of een product met uitvoeringen invoeren. Naam, merk, producttype en inhoud bewaren. | Iedere aanmaak begint zonder verkoopkanaal. Geen voorraadboeking, koppeling, prijs of publicatie. |
| Eigen concept | Heropenen, basisgegevens en de inhoud van een specifieke uitvoering aanpassen. Een onbekende inhoud blijft onbekend. | De oorspronkelijke maker telt. Een correctie door een beheerder draagt het eigenaarschap niet over. Bij een nieuwe revisie moet de medewerker opnieuw vergelijken. |
| Andermans concept | Geen toegang. | Ook onzichtbaar bij zoeken, aantallen en controle op dubbelingen. Een dubbele naam bij een ander kan dus onopgemerkt blijven. Een beheerder beoordeelt de identiteit vóór vrijgave. |
| Overige werkzaamheden | Alleen eigen wachtwoord wijzigen en uitloggen. | Geen algemeen portaal, orders, klanten, rapporten, meldingen, voorraad, Exact, import, kanaalbeheer, publiceren, verwijderen of beheer van accounts. |

Een eigen concept verdwijnt uit de selectie zodra het inactief is, in de prullenbak staat, een kanaal heeft of een bron-, voorraad- of Exact-relatie krijgt. Een vastgelegde voorraad van nul telt mee. Ontbrekend bewijs van eigendom of een tegenstrijdige artikelindeling blokkeert eveneens de bewerking. Na herstel van alle voorwaarden kan het eigen concept opnieuw beschikbaar komen.

## Toegang op de server

- De testopstelling voegt uitsluitend in de tijdelijke database de rol `catalog_editor` en een tijdgebonden toestemming voor `holomed` toe. De applicatie voert die migratie niet uit. De proef vereist de testdatabase, beide schakelaars `HOLOMED_NATIVE_DRAFTS` en `HOLOMED_CATALOG_EDITOR`, een passende conceptstructuur, een actieve persoonlijke sessie en een geldige toestemming. De pagina en de gegevensroute gebruiken dezelfde controle.
- Een [beperkte sessie](../portal-auth.php) heeft een eigen opslagsleutel en geeft geen algemene portaalsessie. Ingelogd blijven verlengt haar niet. Wachtwoordwijziging en uitloggen verlopen via het bestaande persoonlijke account. Een gewone medewerker of beheerder krijgt geen toegang tot de beperkte gegevensroute.
- De [invoerpagina](../catalog-editor.php) gebruikt alleen de [beperkte gegevensroute](../catalog-editor-api.php). De server stelt de identiteit vast. De [controle van de bevoegdheid](../portal-catalog-editor.php) wordt binnen de transactie herhaald en vergrendelt gebruiker, sessie en toestemming. Een gelijktijdige intrekking wacht op het einde van een al toegelaten transactie. Nieuwe handelingen na intrekking worden geweigerd.
- De [selectie van producten en artikelen](../portal-catalog-editor-data.php) geldt vóór telling en rangschikking. De [conceptopslag](../portal-catalog-native.php) toetst de relatie ook bij herhaalde aanmaak, bij een ongewijzigde inzending en bij een correctie. De algemene beheerdersroutes blijven gescheiden.
- Bij herhaalde aanmaak gebruikt de medewerkersroute `READ COMMITTED` en vergrendelt zij het product vóór het concept. Vlak voor de afronding controleert de server opnieuw de eindtijd van sessie en toestemming. Verloopt een van beide tijdens het wachten, dan draait de database de bewerking terug.

## Controle en vervolg

De [rechtenproef](../.github/tests/catalog-editor-permissions.php) gebruikt twee medewerkers, een beheerder en twee databaseverbindingen. De proef vergelijkt de opgeslagen rijen en historie na een weigering. De [aanmeld- en routeproef](../.github/tests/catalog-editor-integration.php) draait binnen de bestaande tijdelijke MariaDB-taak op de CI-runner. De lokale HTTP-server simuleert HTTPS alleen in de [testadapter](../.github/tests/catalog-editor-router.php). De proef toetst geen echte hosting, certificaten of externe koppelingen. Er worden geen klantgegevens, bestaande gebruikers of winkelaccounts geladen.

### Gecombineerde scherm- en serverproef

De [proef in Chrome](../.github/tests/catalog-editor-browser.cjs) draait binnen dezelfde MariaDB-taak. Een [tijdelijke HTTPS-verbinding](../.github/tests/catalog-editor-loopback.cjs) op de testmachine stuurt de echte formulieren en gegevensverzoeken door naar PHP. De browser accepteert hiervoor uitsluitend het tijdelijke testcertificaat als uitzondering. De proef gebruikt twee zelfstandige browsersessies. Alle aanmeldgegevens worden voor deze uitvoering gemaakt. De test bewaart geen opnamen of formulierinhoud als bijlage.

1. A meldt zich aan op een breed scherm en gebruikt toetsen voor de [invoertaken](../.github/tests/catalog-editor-tasks.cjs). B volgt dezelfde route in mobiele weergave. Beiden vinden via artikelcode en barcode hetzelfde bestaande artikel. Via de code van één smaak vinden ze ook een product met drie uitvoeringen. De proef controleert de artikelcode en barcode per smaak. Beide bronproducten zijn alleen te bekijken.
2. Beiden bewaren een enkelvoudig product en een product met drie smaken. Na twee correcties hoort één smaak de nieuwe standaard te volgen, één de eigen inhoud te behouden en één van onbekend naar een eigen inhoud te gaan. De proef heropent de concepten en [controleert de database](../.github/tests/catalog-editor-browser.php) op maker, inhoud per artikel, historie en ontbrekende koppelingen. Bij een herhaling van de volledige fictieve import moeten alle concepten, artikelen en correcties behouden blijven.
3. Na de herimport opent de proef de gel opnieuw op 320, 390, 820 en 1440 pixels in het Nederlands, Engels en Duits met licht en donker thema. Daarna zoeken beide gebruikers naar het concept van de ander. Ook de directe gegevensroute moet toegang weigeren. De proef trekt de toestemming van A in terwijl het formulier openstaat. Bij opslaan moet het scherm worden leeggemaakt en moet de melding de focus krijgen. De gegevens en historie moeten gelijk blijven.
4. B heropent het eigen concept op tabletbreedte en logt uit. Na afloop worden beide testaccounts uitgeschakeld, sessies en toestemmingen verwijderd. De testdatabase verdwijnt met de tijdelijke testmachine.

### Praktijkproef met twee medewerkers

Vóór een proef met mensen zijn een aantoonbaar afgeschermde omgeving, goedgekeurde deelnemers en een gecontroleerde P01/P02-set nodig. Beslis apart over de reikwijdte van inzage, overdracht aan een collega, de geldigheidsduur en wie toegang mag toekennen of intrekken. Toets vooraf de terugvalprocedure, inclusief blokkeren van proefaccounts en beëindigen van sessies. Een oude versie kent deze rol niet. Gebruik geen bestaande algemene accounts voor een rolwissel.

De medewerkersproef volgt de [veldmatrix](HOLOMED-ASSORTMENT-FIELD-MATRIX.md) en de [assortimentsroadmap](HOLOMED-ASSORTMENT-ROADMAP.md). Leg de nulmeting, hulp, fouten, herstel en het eindresultaat per persoon en taak vast. T13 blijft open tot twee dagelijkse gebruikers de taken zelfstandig hebben uitgevoerd. Het [herstelbewijs T12](HOLOMED-AS01-RECOVERY.md) betreft de assortimentsgegevens en de kanaallijst. De proefrol en de tijdelijke toestemmingen vallen buiten dat herstelbewijs.
