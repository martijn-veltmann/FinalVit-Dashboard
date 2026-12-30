# AS-01 en AS-02 · Artikelidentiteit en inhoud per uitvoering

**30 december 2026 · Concept en synthetische proeven**

De onderstaande wijzigingen staan op [#60](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/60) en vervangen de eerdere beperking tot één gedeelde inhoud. De schakelaar blijft standaard uit. De laatste testuitslag per commit staat in [#57](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/57).

## Eén eenvoudig product, één verkoopbaar artikel

De oude opbouw kon voor een nieuwe vertaling opnieuw een artikelnummer uit het productnummer afleiden. Bij een al bestaande, afwijkende interne sleutel leverde dat een tweede voorraadartikel op. De nieuwe opbouw verzamelt eerst de vastgelegde relaties. Alleen een eenduidige WPML-groep met de bekende partner in dezelfde aanlevering mag een nieuwe taal aan die relatie toevoegen. De volgorde van de bronregels mag niets uitmaken. Een bekende taal kan afzonderlijk terugkeren. Twee bij eerste waarneming strijdige artikelen blijven gescheiden voor beoordeling.

Vóór bijwerken controleert de import onder vergrendeling of bestaande doelen nog bestaan en bij elkaar horen. Een extra artikel bij een eenvoudig product telt ook mee als het inactief is. Bij een conflict draait de transactie terug. Herstel een verdwenen koppeling uitsluitend na afzonderlijk onderzoek. De [proeven op cf81946](https://github.com/martijn-veltmann/FinalVit-Dashboard/actions/runs/52746445376) vergelijken ook de bewaarde identiteiten, eigenaars, historie, voorraad en de uitkomst van opnieuw inlezen.

[De losse proef in #68](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/68) controleert daarnaast een organisatie en een bronaccount tegen onafhankelijk aangeleverd testbewijs. De bestaande brontabel heeft die informatie zelf niet. De [testuitslag](https://github.com/martijn-veltmann/FinalVit-Dashboard/actions/runs/52746023298) bewijst geen werkelijke toewijzing of gebruikersrechten. #63 blijft open voor beoordeling. De import kan nog geen tweede winkel verwerken.

## Inhoud per uitvoering

- Bij aanmaak identificeert de volledige combinatie van optiekeuzes de uitzondering. De server weigert dubbele of onvolledige combinaties en niet aangemaakte artikelen. Zonder uitzonderingen blijft de bestaande aanvraag ongewijzigd.
- De productkaart haalt de inhoud per intern artikel op. **Als product** volgt de standaardwaarde, **Eigen inhoud** bewaart een eigen hoeveelheid en eenheid, **Nog onbekend** onderdrukt overerving. Er is geen afleiding van voorraad, prijs of doosinhoud. Een wijziging van de standaard kan een expliciet onbekende waarde dus niet invullen.
- Een correctie bevat alleen gewijzigde artikelen en de verwachte productrevisie. De server zoekt de opgeslagen combinatie bij het artikel, controleert product en eigenaar en bewaart de oude en nieuwe specificatie samen met de bewerker. Terugzetten naar **Als product** heft een uitzondering op. Rangschikking van de regels is geen identifier.
- Voorlopige veiligheidskeuze voor de proef. Zodra een product een bestaande Woo-bronregel heeft of een van zijn artikelen een voorraadregistratie, voorraadhistorie of Exact-koppeling heeft, blijft de inhoud voor het hele product vaststaan. Ook geregistreerde nulvoorraad telt. Een na het openen ontstane koppeling wordt bij opslaan opnieuw gecontroleerd. Een correctie van een gekoppeld handelsartikel vraagt eerst een besluit over identiteit en historie.
- De tests gebruiken fictieve verpakkingsgroottes. De browser leest de artikelen in omgekeerde volgorde terug. De MariaDB-proef gebruikt onder andere twee kenmerken, een bewust ontbrekende combinatie, oude revisies, een onjuiste artikelkoppeling en herimport met gepauzeerde redactie. De browser simuleert twee bewerkers. De medewerkerproef blijft open.

## Twee databaseverbindingen

De aanvullende [MariaDB-proef](../.github/tests/catalog-concurrent-integration.php) gebruikt twee afzonderlijke verbindingen met dezelfde tijdelijke database. De ene houdt de bestaande voorraadvergrendeling vast en registreert nul. De andere probeert een verpakkingswijziging en een import. Beide pogingen moeten na een korte wachttijd veilig afbreken. Na vastleggen van de voorraad hoort de eerdere aanvraag geblokkeerd te blijven. Daarna test de proef een import tijdens een vastgehouden productvergrendeling, een verouderde naamwijziging en het herhalen van de import. De geaccepteerde naam, nulvoorraad en exact één geschiedenisregel moeten behouden zijn.

De proef bootst de vergrendeling en voorraadregel na. Dit is geen volledige Exact-import en geen belastingtest. Voor de browserproef geldt dat beide gebruikers worden gesimuleerd. Vervolg met een herstelproef vanuit een afzonderlijke kopie en verifieer ook de wijzigingen na het ijkpunt. Een oudere build zonder bescherming mag geen import uitvoeren.
