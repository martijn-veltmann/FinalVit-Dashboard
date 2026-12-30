# AS-01 · Herstelproef T12

**30 december 2026 · H02 · [concept #60](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/60) · [werkoverdracht #57](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/57)**

De herstelproef brengt het testassortiment terug naar de laatste geaccepteerde wijziging vóór een mislukte migratie. De controle gebruikt twee tijdelijke MariaDB-servers zonder netwerk, synthetische gegevens en dezelfde versie van de applicatie. De bron is al verwijderd wanneer het herstel begint.

## Wat is aangetoond?

De [eerste ronde op 3893e38](https://github.com/martijn-veltmann/FinalVit-Dashboard/actions/runs/52749338890) toetste herstel uit één logbestand. De [uitgebreide databaseproef op ad62d15](https://github.com/martijn-veltmann/FinalVit-Dashboard/actions/runs/52749842933/job/163263769331) doorliep ook de volgende stappen.

1. Maak een consistente back-up bij stilstaande invoer. Bewaar de logpositie en de afzonderlijke kanaallijst. Controleer of de positie tijdens de kopie gelijk bleef.
2. Voeg een verkoopkanaal en een eenvoudig product toe. Koppel beide en plaats het product in de prullenbak. Wissel van logbestand. Laat twee testgebruikers een bestaand product aanpassen. Bewaar ook titel, foto, status, Exact-koppeling en voorraad. Lees een volledige gesimuleerde Woo-aanlevering in.
3. Leg de laatste goede logpositie, de actuele kanaallijst en de vergelijkingsgegevens vast. Voeg daarna een ongewenste kolom toe en deactiveer beide lokale producten. Laat de volgende migratiestap mislukken. Controleer dat de bron werkelijk afwijkt.
4. Herstel op een lege server. Alleen de herstelverbinding mag schrijven. De oorspronkelijke back-up moet exact bij het eerste ijkpunt passen. Na het eerste logdeel ontbreken onder meer de naamwijzigingen en de vrije voorraad. Na beide delen blijft alleen de oude kanaallijst als verschil over.
5. Herstel het bijbehorende kanaalbestand. Vergelijk opnieuw, vóór elke schema-initialisatie of nieuwe import. Controleer alle 33 tabellen, inclusief sleutels, volgende volgnummers, alle rijen, dubbele waarden, lege velden en afbeeldingsbytes. De vergelijking gebruikt per tabel een controlegetal van de definitie en gesorteerde, binair vastgelegde rijen.
6. Lees het resultaat via de applicatiefuncties. De testgebruiker van de database kan tijdens deze controle geen naam, voorraad, Exact-registratie of Woo-import opslaan. Controleer na de vier weigeringen opnieuw de hele toestand.
7. Hef de databaseblokkade uitsluitend op de testserver op. Laat conceptbewerking uitgeschakeld. Een nieuwe gesimuleerde Woo-import moet gewijzigde broninformatie tonen met behoud van de eigen productgegevens, koppelingen en prullenbak.

De [uitvoering](../.github/tests/catalog-recovery.sh), [vergelijking](../.github/tests/catalog-recovery.php) en [productproef](../.github/tests/catalog-full-import-integration.php) draaien binnen de GitHub-controle voor MariaDB. Tijdelijke kopieën, logbestanden en vergelijkingsgegevens worden opgeruimd. De proef accepteert geen bestaande database of aangeleverde back-up.

## Grenzen en vervolg

Dit resultaat geldt voor één gecontroleerde schrijver, twee opeenvolgende logbestanden, een apart bewaarde kanaallijst en één beschermde applicatieversie. De databaseblokkade beschermt geen losse bestanden. Ook de schakelaar voor concepten alleen stopt geen voorraad- of Exact-wijzigingen.

Vóór een werkelijke migratie moet de beheerder vaststellen welke herstelpunten, logbestanden en toegangsrechten beschikbaar zijn. Maak een herstelplan voor alle schrijvers, ook achtergrondtaken en wijzigingen aan kanaalbestanden. Test dat plan op een afgeschermde kopie met een aangewezen compatibele applicatieversie. Een ontbrekend logdeel, een afwijkend bestand of een onverklaard verschil houdt de hervatting tegen. Bewaar in dat geval de oorspronkelijke gegevens en onderzoek het verschil.

Een terugkeer naar de ongewijzigde oude importer, herstel van het hele portaal en productieherstel blijven onbewezen. Controle van de organisatie, het account en de herkomst van de toewijzingen loopt afzonderlijk via [#68](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/68). Ook de medewerkerproef blijft open. Geen vrijgave of uitrol.
