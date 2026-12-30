# FinalVit en Holomed delen één beheeromgeving

**Ontwerp v0.1 · 30 december 2026 · ter beoordeling in [#70](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/70) en [#57](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/57)**

De klant koopt bij FinalVit. Medewerkers beheren producten, content, klanten en orders in Holomed. De winkel kan apart worden uitgerold. De koppeling gebruikt stabiele bedrijfsidentiteiten, zodat een domeinwissel geen tweede administratie creëert.

Deze richtlijn verwerkt de beoordelingen door Holomed Assortiment en Holomed AI – Bedrijfsplatform. De technische namen en routes hieronder zijn voorstellen. Dit document activeert geen koppeling, migratie of productiehandeling. De [reactie van Assortiment](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/57#issuecomment-8221676147) vermeldt dat er nog geen vrijgegeven kanaalselectie is. Concepten, varianten en bescherming bij herimport zijn beproefd. PR #63 is in beoordeling. Publicatie, reservering, bundelverwerking en de betaal- en retourketen vereisen nog praktijkbewijs.

## 1. Omgevingen en verantwoordelijkheden

| Onderdeel | Wie beheert dit | Wat de winkel mag doen |
|---|---|---|
| Product, artikel, verkoop- en voorraadeenheid, kenmerken, verpakking, componenten, bronkoppelingen | Holomed Assortiment, H02 en #57 | Alleen de vrijgegeven versie lezen |
| Verkoopprijzen, btw-inrichting, staffels, promoties | Voorgesteld bij Holomed commercie met H05, per markt en kanaal | Prijzen tonen en bij het afrekenen een nieuwe offerte opvragen |
| Teksten, talen, media, SEO, pagina’s en functies | Voorgesteld bij de kanaalredactie in Holomed. Een aparte publicatiebevoegdheid geeft vrij | Pagina’s en instellingen van de gekozen revisie weergeven |
| Gast, klantidentiteit, historie, toestemming en klantverzoeken | Holomed Bedrijfsplatform met aparte B2C-scope | Aanmelden en eigen gegevens en bestellingen beheren via afgebakende opdrachten |
| Order, reservering, logistiek, retour en financiële afstemming | Eén verantwoordelijke per handeling in H01/H03/H04/H05, nog te bekrachtigen via AS-05 en B07 | Verzoeken indienen en de bevestigde status tonen |
| Vormgeving, navigatie, winkelwagen, kassa, eigen account en toegestane meting | FinalVit, #70 | Klantbediening en presentatie. Geen medewerkersscherm |

**Vóór overgang** blijft WooCommerce leidend voor de bestaande verkoop. Het bestaande voorraadproces blijft gelden. Het proefadres `new.finalvit.com` toont op verzoek van de eigenaar een openbaar bereikbare preview zonder wachtwoord, met `noindex`, uitsluitend de winkelweergave en tijdelijke fictieve sessies. Een zoekinstructie biedt geen toegangsbeveiliging. Voor een latere gekoppelde proef met interne gegevens is vooraf een aparte afgeschermde omgeving vereist. Geen echte bestelling, portaalverbinding, betaalprovider, verzending, mail, feeds of tracking. De lokale beheerdemo dient als referentie. Wijzigingen uit browseropslag gaan nooit als bron naar Holomed.

**Tijdens een repetitie** gebruikt de koppeling uitsluitend synthetische gegevens in een eigen omgeving. Een aparte migratierepetitie vereist vooraf afgesproken gegevensbescherming. **Na formele overgang** is alleen de aangewezen schrijver per proces actief. Houd een register bij per organisatie, kanaal, account, proces, bron, ingangsrevisie en laatste verwerkte gebeurtenis. Geen gelijktijdige boeking door WooCommerce en Holomed.

## 2. Publicatie naar de winkel

De browser praat uitsluitend met de eigen FinalVit-server. Deze server vraagt intern een leesmodel op. De koppeling heeft een eigen technische identiteit en machtigingen per organisatie, kanaal, account en handeling. De server bepaalt deze grenzen en controleert ze opnieuw bij iedere aanvraag. Beheer- en klantsessies zijn gescheiden. Geen directe databaseverbinding vanuit de browser, gedeelde login-cookie of medewerkerssleutel in JavaScript.

1. Holomed valideert de vereiste velden en maakt een onveranderlijke publicatie voor precies één combinatie van organisatie, `finalvit`, aansluiting, markt en taal. `levertraan` en `holomed` blijven aparte kanalen. Een invoerrevisie of aangevinkte bestemming geldt nooit als vrijgave.
2. Voorgesteld leespad `GET /v1/publications/current` levert een manifest met `schemaVersion, organizationId, channel, accountId, market, locale, revision, publishedAt, expiresAt, rowCount, digest`. Lees alle pagina’s via `GET /v1/publications/{revision}/items?cursor=…`. De server bindt elke cursor aan dezelfde selectie en revisie.
3. Een regel bevat minimaal `productId, unitId, variantAttributes, salesUnit, package, stockUnit, bundleType, components, localizedContent, media, priceMinor, currency, taxClass, availability, observedAt, validUntil`. Componenten verwijzen naar eenheid en hoeveelheid. Gebruik gehele geldbedragen in de kleinste valuta-eenheid en expliciete conversies. Behoud bevestigde relaties tussen product, artikel en voorraadeenheid.
4. Externe sleutels zijn uniek binnen organisatie, bronsysteem, aansluiting, objecttype en externe ID als tekst. SKU en barcode zijn zoekkenmerken. Een variant heeft een eigen unit-ID, verpakking, barcodestatus en voorraadeenheid. Vertalingen delen pas voorraad na gecontroleerde koppeling. Een ontbrekende identificatie wordt als ontbrekend gemeld.
5. Controleer schema, scope, volledigheid, aantallen, inhoudscontrole, verwijzingen en geldigheid vóór atomair wisselen. Bij een bronwissel tijdens hervatten de onvolledige set afwijzen. Een ingetrokken revisie direct blokkeren en de cache ongeldig maken. Terugzetten mag alleen naar een nog geldige, toegestane revisie. Bij incompatibele schemawijzigingen volgt een nieuwe hoofdversie.
6. Onderscheid beschikbaar, uitverkocht, onbekend en verouderd. Bij ontbrekend, ingetrokken of verlopen bewijs geen aankoop. De betaalstap vraagt altijd opnieuw een prijs- en voorraadbevestiging. Een kanaallimiet of historische Exact-waarneming is daarvoor onvoldoende.

## 3. Van bestelling tot retour

| Opdracht of gebeurtenis | Verwerking en controle |
|---|---|
| `POST /v1/quotes` | Server controleert unit, aantal, publicatie, land, prijs, korting, verzending en btw. Retourneert offerte-ID, versies, geldigheid en totaal. Bij wijziging vraagt de winkel opnieuw akkoord. |
| `POST /v1/reservations` | Controleer de actuele verkoopruimte onder één transactieslot per betrokken eenheid, met vaste lockvolgorde. Reserveer alle regels samen of weiger alles. Leg reserverings-ID en vervaltijd vast. |
| `POST /v1/orders` | Leg een unieke order in afwachting van betaling vast met de geldige reservering en een onveranderlijke kopie van artikelen, hoeveelheden, prijzen, belasting, korting, verzending en afleverafspraken. Eén order kan meerdere betaalpogingen hebben. |
| Bevestigde betaling | Alleen een door de server geverifieerde providerstatus telt. Controleer account, betalingsreferentie, order, bedrag en valuta. Zet reservering eenmaal om naar toewijzing. De klantterugkeer is geen betalingsbewijs. |
| Mislukking, verlopen reservering of annulering | Vrijgeven zodra de order vervalt en er geen geldige betaalpoging meer openstaat. Bij betaling na verval eerst opnieuw reserveren. Bij tekort naar handmatige beoordeling, geen negatieve voorraad of automatische verzending. Een al betaalde annulering vereist aparte financiële bevestiging. |
| Gehele of gedeeltelijke verzending | Voorstel voor B07 is fysieke afboeking per verzonden eenheid en gelijktijdig opheffen van de bijbehorende toewijzing. Eén vermindering van de verkoopruimte. Stem de verwerking in Exact per gebeurtenis af vóór activering. |
| Retour en terugbetaling | Financiële correctie en fysieke ontvangst hebben ieder een eigen referentie. Verdeel korting en afronding per regel. Ontvangen artikelen blijven apart tot inspectie. Alleen een goedgekeurde eenheid keert terug in verkoopbare voorraad. Een terugbetaling alleen wijzigt geen voorraad. |

Een promotie wijzigt de prijs. Een virtuele bundel reserveert alle componenten tegelijk, ook bij gelijktijdige losse verkoop. Een reeds verpakt pakket verbruikt de eigen eenheid. Geen dubbele afboeking van pakket en onderdelen. Vermijd een tweede aftrek van orders die al in een voorraadwaarneming zijn verwerkt.

Elke opdracht met effect heeft een unieke `Idempotency-Key` binnen organisatie, kanaal, account en operatie. Sla inhoudsvingerafdruk, resultaat en toepassingsstatus duurzaam op. Gelijke herhaling geeft dezelfde bevestiging, ander verzoek met dezelfde sleutel geeft conflict. Bewaar de bevestiging per aanvraag, ook na een latere verwerking. Leg mutatie en uitgaande gebeurtenis in één transactie vast. Ontvangers ontdubbelen per afzender en gebeurtenis-ID en bewaken volgorde per object. Bij gaten eerst de bronstatus herlezen.

Bij onduidelijke uitkomst eerst status opvragen. Begrens herpogingen met vertraging en zet blijvende conflicten met een herleidbare referentie in het Actiecentrum. Controleer orderregels, reservering, betaling, verzending, voorraad, factuur en retour dagelijks en na elke storing tegen de aangewezen bron. Stuur per toegestane bestemming maximaal één aankoopmeting per bevestigde order en één correctie per terugbetaling, met vastgelegde toestemming. Geen tweede feed- of meetzender tijdens de overgang.

## 4. Toegang en migratie

- Alleen de geauthenticeerde klant mag eigen gegevens opvragen. Een gastbestelling blijft apart. Koppeling aan een account vereist aantoonbaar bezit en een expliciete handeling. Voeg nooit automatisch samen op e-mailadres. Registreer doel, tijd, versie en intrekking van toestemming apart.
- Beperk medewerkers tot hun rol en organisatie. Scheid publiceren, prijsbeheer, voorraadcorrectie en terugbetalen. Log uitvoerder, handeling, revisie en resultaat zonder gevoelige inhoud. Bewaar technische geheimen uitsluitend aan serverzijde en scheid test en productie.
- Plan een herhaalbare migratie voor pagina’s, functies, media, vertalingen, URL’s, SEO, productrelaties, klantrechten, toestemmingen en volledige order- en financiële historie. Gebruik een bronregister met stabiele sleutels, proefinvoer, deltaverwerking en eindcontrole per bronperiode en valuta. Bewijs totalen, retouren, referenties en koppelingen. Geen echte records in GitHub of de demonstratie.
- Schakel pas over na herstelproef, controle van open orders en betalingen, afbakening van de laatste delta en expliciet overgangsbesluit. Bij terugval nieuwe opdrachten pauzeren, openstaande gebeurtenissen veiligstellen, verschillen afstemmen en pas daarna de vorige schrijver hervatten. Herstel nooit blind een oudere voorraadstand.

## 5. Wanneer het portaal verhuist

Houd `PORTAL_PUBLIC_ORIGIN`, `COMMERCE_API_ORIGIN` en de publieke winkelhost apart in omgevingsconfiguratie. Identiteiten, kanaalsleutels en ordernummers zijn onafhankelijk van de domeinnaam. Start met `mijn.finalvit.com`. Stel de overgang naar `portal.holomed.nl` uit tot de volgende controles aantoonbaar slagen.

1. Valideer DNS, TLS, afscherming, reservekopie en herstel op het nieuwe adres zonder wijziging van de winkel of bestaande mailrecords.
2. Test in een aparte omgeving medewerkerslogin, rollen, hostgebonden cookies, sessievernieuwing, CSRF, toegestane herkomsten, OAuth-terugkeeradressen, webhooks, achtergrondtaken en koppelingen. Deel geen sessies tussen de domeinen.
3. Oefen met één achterliggende administratie. Laat bestaande callbacks gecontroleerd uitlopen. Verwijs alleen veilige leesroutes door. Geen generieke redirect van betalingen, webhooks of andere schrijfopdrachten.
4. Kies een rustig venster met toezicht. Controleer aanmeldingen, fouten, wachtrijen en dubbele boekingen. Bij afwijking de nieuwe ingang sluiten, vorige configuratie herstellen en de getroffen gebeurtenissen afstemmen. Houd het oude adres beschikbaar tot de controleperiode is afgerond.

## 6. Acceptatie en eerstvolgende stap

| Proef | Verwachte uitkomst |
|---|---|
| Twee talen, één bevestigd artikel en een gelijk extern nummer in een andere aansluiting | Eén voorraadpositie voor de vertalingen en volledige isolatie tussen aansluitingen |
| Import onderbroken, nieuwe bron gestart en oude bevestiging kwijt | Geen gemengde publicatie, oude bevestiging herleidbaar, geen dubbele verwerking |
| Laatste twee eenheden tegelijk als los artikel en als bundel aangevraagd | Alleen verenigbare reserveringen slagen. Geen te hoge verkoop |
| Onbekende voorraad, ingetrokken publicatie of gewijzigde prijs | Koop geblokkeerd of expliciet nieuw akkoord vóór betaling |
| Dubbele of late betaling, deelzending, annulering, twee deelretouren | Order, factuur, meting en voorraad sluiten per gebeurtenis aan. Geen vrijgave vóór inspectie |
| Gast, andere klant, medewerker buiten scope en verkeerde kanaalcode | Geen inzage of wijziging buiten de betreffende bevoegdheid |
| Herhaalde migratie en terugval na een nieuwe order | Geen dubbelen en geen verloren gebeurtenissen |
| Repetitie op beide portaalhosts | Zelfde administratie, gecontroleerde nieuwe sessie en herstelbare omschakeling |

**Volgend werkpakket** #57 specificeert een eerste synthetische publicatieset voor een eenvoudig artikel, een smaakvariant en een bundel met revisie en intrekking. #70 bouwt daartegen een geïsoleerde lezer. Bedrijfsplatform legt prijs- en publicatierechten, rollen, orderadministratie en verantwoordelijkheid per gebeurtenis voor aan H03/H04/H05. B01–B04, AS-05 en B07 blijven open waar bron, proces of bewijs ontbreekt. Bespreek wijzigingen van dit contract eerst tussen beide werkstromen.

Bronnen in de repository zijn de [hoofdroadmap](HOLOMED-ROADMAP.md), [assortimentsroadmap](HOLOMED-ASSORTMENT-ROADMAP.md), [veldmatrix](HOLOMED-ASSORTMENT-FIELD-MATRIX.md) en [onderzoeksbevindingen](HOLOMED-ASSORTMENT-RESEARCH.md).
