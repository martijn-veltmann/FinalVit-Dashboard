# Holomed Intelligent Business Management — leidend ontwikkelplan

## 2 januari 2027 · FinalVit en Holomed · klantmigratie, Mijn account en Mollie TEST

**Voorstel voor #70, ter beoordeling.** De volgende stap is uitsluitend de inventarisatie met klikbare prototypes. De opdracht geeft nu geen startsein om gegevens te kopiëren, systemen op te schonen, de testwinkel om te zetten of live te gaan. De bestaande winkel blijft de bron tot het afgesproken overstapmoment.

**Uitgangspunt.** De [orderlijst](https://github.com/martijn-veltmann/FinalVit-Dashboard/blob/d1950f98fb2e0cecce10dcfb230b25a4bee1273b/index.html#L639-L708) en de [orderbron](https://github.com/martijn-veltmann/FinalVit-Dashboard/blob/d1950f98fb2e0cecce10dcfb230b25a4bee1273b/orders.php#L49-L63) zijn bruikbaar. De gedeeltelijke historie volstaat niet als volledige export. Controleer het [klantenscherm](https://github.com/martijn-veltmann/FinalVit-Dashboard/blob/d1950f98fb2e0cecce10dcfb230b25a4bee1273b/index.html#L770) en de daadwerkelijk geplaatste portaalversie naast de broncode. De [openbare 6.5.4-kassa](../storefront/finalvit-6.5/README.md) heeft een bevestiging in de browser. De besloten betaalproef en rekenvoorbeelden zijn nog geen geïntegreerde bestellingen, klanten, puntensaldi of partneruitbetalingen.

### 1. Eerst de inventarisatie en de klikbare prototypes

- Controleer de huidige menu’s, rollen en schermen op mijn.finalvit.com. Behoud de bruikbare bediening van Business → Klanten en Bestellingen. Koppel de schermen aan organisatie Holomed en kanaal FinalVit. Houd test en productie ook in filters en totalen uit elkaar.
- Breng per bron de beschikbare versies, gegevenstypen, rechten, relaties, historische perioden en exportmogelijkheden in kaart. Neem gastorders, terugbetalingen, documenten en eventuele uitbreidingen mee. Benoem ontbrekende gegevens. Gebruik hiervoor nog geen klantkopie.
- Toon eerst een klikbaar klantdossier, zoeken op naam, e-mail en ordernummer, orderdetails met factuur en zending, een beperkt klantbeeld voor de klantenservice, puntenoverzicht en affiliateadministratie. Maak ook een prototype van Mijn account, inclusief registratie, in de eigen FinalVit-stijl. Gebruik lege of afgeschermde weergaven buiten de winkel. Geen nieuwe demorecords.
- **Beslismoment** — Beoordeel eerst de prototypes en de ontbrekende functies. Pas na akkoord volgt de bouw. Presenteer vóór de eerste kopie wat wordt overgenomen, welke gegevens afgeschermd blijven en hoe de testomgeving wordt afgesloten.

### 2. Toegang en scheiding van gegevens

- Leg doel, grondslag, noodzakelijke velden, toegangsrechten, bewaartermijn en opruimdatum vast. Controleer of een herkenbare kopie per gegevenssoort nodig is. Scherm overige kenmerken af. Beoordeel de risico’s en zo nodig de noodzaak van een gegevensbeschermingseffectbeoordeling. Zie [AVG, met name artikelen 5, 6, 25, 32 en 35](https://eur-lex.europa.eu/eli/reg/2016/679/oj/nld).
- Gebruik een aparte, versleutelde database en afgeschermde opslag onder Holomed voor de historische kopie. Bewaar nieuwe testmutaties afzonderlijk. Geen gegevensbestanden, toegangssleutels of persoonsgegevens in de openbare webmap, GitHub, rapporten of technische logs. Maak een herstelkopie en test het herstel.
- Laat alleen bevoegde medewerkers de eigen beheeromgeving gebruiken. Beperk meekijken tot het gekozen klantdossier, met reden, duur, zichtbare aanduiding en registratie van de inzage. Geen wachtwoord, sessieovername, wijziging of bestelling namens de klant. Beperk gevoelige gegevens tot de noodzakelijke rol.
- De openbare winkel geeft geen toegang tot de gekopieerde accounts of herkenning van bestaande adressen. Beperk de gekoppelde testomgeving aan de serverkant tot één vooraf aangewezen, geverifieerd testaccount. Een ingetikt e-mailadres volstaat niet. Test registratie als afzonderlijke route zonder een tweede klant te maken.
- Verwijder na inventarisatie uit de actieve winkel, kassa, Mijn account en het beheer alle voorbeelden in beide talen. Dit omvat ‘Vul voorbeeld in’ / ‘Fill example’, vooraf ingevulde voorbeeldgegevens en wachtwoorden, fictieve accounts, demobestellingen, vaste proefcodes en proefpunten, fictieve orderhistorie, instructies om voorbeelden te gebruiken, simulatiemeldingen en alle knoppen om een betaling te laten slagen of mislukken. Ruim ook de bijbehorende voorbeeldlogica, oude proefsessies en lokale bevestigingen op. Controleer op mobiel en desktop met een nieuwe en een eerder gebruikte browser. Behoud gewone adresaanvulling, echte kortingscodes, inloggen, verdiende punten, de accountkeuze voor nieuwe klanten en de normale bevestigingspagina. Toon de teststatus afzonderlijk in het beheer. Behoud historische bronorders, ook oudere tests van de eigenaar, met een gecontroleerde markering. Baseer verwijdering nooit alleen op het e-mailadres.
- **Voorwaarde voor import** — Test ongeoorloofde toegang, bescherming van downloads en caches, de scheiding van andere kanalen en het blokkeren van echte mail, WebwinkelKeur, labels, voorraadboekingen, boekhouding, uitbetalingen, advertenties en productiemetingen. Controleer ook oude testadressen en directe API-aanroepen.

### 3. Herhaalbare migratie naar de eigen Holomed-omgeving

Lees de huidige winkel uitsluitend uit. Registreer per bron een peilmoment en een uniek bronnummer per gegevenstype en kanaal. Koppel op betrouwbare sleutels. Voeg accounts of gastorders met hetzelfde e-mailadres niet blind samen. Zet onzekere koppelingen apart voor beoordeling.

| Bron | Overnemen en vergelijken |
| --- | --- |
| Klanten en gasten | Klantnummers, toegestane contactgegevens, adressen, taal, registratiedatum, toestemmingen en intrekkingen. Controleer het aangewezen account en de bijbehorende historische orders afzonderlijk. Geen wachtwoordkopieën, sessies of betaalgegevens waarmee iemand kan afrekenen. |
| WooCommerce | Bestelnummers, datums, orderregels, varianten, statussen, valuta, btw, verzending, kortingen, betalingen, retouren, terugbetalingen, factuurreferenties, documenten en zendingen voor zover aanwezig. Behoud de oorspronkelijke orderbedragen. |
| AffiliateWP | Partners, relaties met gebruikers, links, codes, relevante bezoeken en verwijzingen, tarieven, uitzonderingen, commissies per status en uitbetalingshistorie. Voorkom opnieuw uitbetalen van eerder verwerkte commissies. |
| RewardsWP | Leden, uitnodigingen, verwijzingen, toegekende beloningen, vouchers, openstaande rechten, bestedingen en verval. Controleer welke toepassing punten beheert. Neem het complete mutatieverloop en saldo uit de werkelijke bron over. Bereken oude rechten niet opnieuw met de regels van vandaag. |

**Controleverslag** — Vergelijk alle tellingen, oorspronkelijke bedragen per valuta, btw, retouren, open en betaalde commissies en saldi per klant en partner. Controleer de oudste en nieuwste orders, gastorders, afwijkingen, ontbrekende koppelingen en documenten. Herhaal dezelfde import zonder nieuwe records of dubbele mutaties. Houd herkenbare persoonsgegevens buiten het gedeelde controleverslag. Verklaar en herstel verschillen vóór vrijgave voor de praktijkproef.

### 4. Mijn account en de klantenservice

- Gebruik de bestaande navigatie, kleuren, lettertypen, knoppen en rustige formulieranimaties van FinalVit op mobiel en desktop, in beide talen. Behoud de bestaande accountlinks of maak een gecontroleerde verwijzing. Zorg dat registratie, inloggen, herstellen, uitloggen en de kassa dezelfde identiteit en sessie gebruiken. Werk de veilige activering van bestaande accounts uit zonder mails naar klanten tijdens de proef.
- Toon bestelling en bestelstatus, herbestellen, factuur, track & trace, adressen, gegevensbeheer en accountverwijdering met passende afhandeling van te behouden ordergegevens. Toon saldo, verdiende, gebruikte, gecorrigeerde en vervallende punten met datum en bijbehorende order. Alleen een ingelogde klant kan eigen punten verzilveren. Neem partnerregistratie, verwijzingen en het partneroverzicht voor bevoegde gebruikers mee.
- **Praktijkproef** — Zoek een klant, open een oudere order en vergelijk factuur, zending en beloning met het klantbeeld. Controleer dat een andere klant niets kan zien. Zet tijdens deze proef de toegang vanuit de nieuwe applicatie tot WordPress en WooCommerce uit. De bestaande winkel blijft gewoon werken.

### 5. Alle nieuwe testorders via Mollie TEST

- Gebruik uitsluitend de [Mollie Test API](https://docs.mollie.com/reference/testing) via de server. Controleer profiel, testmodus, retouradres en meldingen. Blokkeer de bestelling bij ontbrekende testconfiguratie. Geen lokale succesknop of uitwijk naar live. Gebruik geen historische betaalreferenties voor een nieuwe betaling of retour.
- Test met de geverifieerde eigenaar op desktop en mobiel in beide talen. Doorloop registratie of toegang, winkelwagen, adres, verzending, btw, code, punten, partnerverwijzing, iDEAL | Wero en andere beschikbare betaalmethoden. Gebruik een kort herkenbaar testnummer. Volg het orderverloop in Holomed en Mijn account.
- Controleer de status bij Mollie op de server, inclusief orderkoppeling, bedrag, valuta en testmodus. Test openstaand, geslaagd, mislukt, annulering, verlopen, terugkeer vóór de melding, dubbele of late meldingen, opnieuw proberen en volledige en gedeeltelijke terugbetaling. Eén aankoop leidt tot één betaalde order. Verwerk reservering, proefvoorraad, beloning en commissie elk eenmaal en corrigeer ze bij een retour.
- **Bewijs** — Toon dezelfde bevestiging en bedragen in winkel, account en beheer. Controleer factuur, pakbon, zending en mailvoorbeeld intern. Geen daadwerkelijke verzending, uitbetaling, productieboeking of klantbericht. Leg gebreken en wensen vast, herstel ze en herhaal de controles.

### 6. Laatste synchronisatie en afzonderlijk besluit over livegang

- Oefen een bijwerking vanaf het peilmoment, inclusief gewijzigde en verwijderde gegevens, retouren, statuswijzigingen, nieuwe registraties, punten, gebruikte codes en partnerbetalingen. Voorkom herintroductie van gewiste gegevens. Herhaal de controles per bron en bestudeer de openstaande betalingen en uitgestelde meldingen.
- Bouw de definitieve omgeving op uit de gecontroleerde bronhistorie en latere wijzigingen. Sluit alle nieuwe testorders, testidentiteiten, logs, proefsaldi, testcommissies en voorraadeffecten uit. Wijzig of verwijder geen bronhistorie op basis van alleen een testadres.
- Plan een kort overdrachtsmoment met één schrijvende winkel, laatste synchronisatie, vergelijking van totalen en een geoefend terugvalplan dat nieuw binnengekomen orders behoudt. Beslis apart over echte accounts, berichten, betalingen, meetdiensten en domeinwisseling. **Geen livegang zonder sluitend verslag en expliciet akkoord.**

## 2 januari 2027 · FinalVit 6.5.4 · proefbetaling en bevestiging

[Implementatie en tests](../storefront/finalvit-6.5/) · [Nederlandse winkel](https://new.finalvit.com/nl/) · [Engelse winkel](https://new.finalvit.com/) · #70

- De openbare proefkassa op new.finalvit.com biedt na het kiezen van een betaalmethode de mogelijkheid om de betaling te laten slagen, te laten mislukken of te annuleren. De beperking uit 6.5.3 is daarmee opgeheven voor de simulatie.
- In beide talen op desktop en mobiele breedte getest vanaf de homepage tot de bevestiging, inclusief COUPON60, iDEAL | Wero, opnieuw proberen, herladen, taalwissel en verder winkelen met een lege mand. Ook de directe routes voor gast, nieuw en bestaand voorbeeldaccount zijn in beide talen geslaagd.
- Alleen een proefnummer in de browser. Er ontstaat geen echte order, betaalopdracht, e-mail, voorraadmutatie of aankoopmeting. De integratieproeven met betaalprovider, orderverwerking, voorraad, e-mail, beloningen, partners en metingen blijven afzonderlijke stappen vóór vrijgave.

## 2 januari 2027 · FinalVit 6.5.3 · openbare controle tot aan betaling

[Implementatie en controles](../storefront/finalvit-6.5/) · [Nederlandse winkel](https://new.finalvit.com/nl/) · [Engelse winkel](https://new.finalvit.com/) · #70

- De twee groene plusjes bij producten met smaken openen weer de productpagina. Getest vanaf de homepage met vijf smaken in beide talen op desktop en mobiele breedte.
- Voor Nederland toont de kassa één keuze iDEAL | Wero met het officiële beeldmerk. Controleer de eindfase van de uitrol in 2027 bij Mollie en wacht voor de overstap naar alleen Wero op bevestiging voor het eigen winkelprofiel. Geen automatische omschakeling op datum.
- Kassa met COUPON60, voorbeeldlogin, adrescontrole, gastkeuze en € 45,00 totaal gecontroleerd. De openbare simulatie stopt vóór afrekenen. Betaling, orderverwerking, commissies en meetgegevens zijn hiermee niet getest.
- Open voor vrijgave blijven onder meer de integratie van de afzonderlijke accountproeven en de bezorgroute naar Israël. De kassa blokkeerde het geteste artikel. Controleer de ontbrekende btw-vrijgave en het verzendtarief vóór activering.

## 2 januari 2027 · FinalVit 6.5.2 · kassa en winkelvergelijking

[Versie 6.5.2 en controles](../storefront/finalvit-6.5/) · [70 functies](../storefront/finalvit-6.5/audit/functies.json) · [Oude paginalinks](../storefront/finalvit-6.5/audit/paginering.json) · #70

De eerder geparkeerde accountkeuze staat nu als proef op [de Nederlandse kassa](https://new.finalvit.com/nl/afrekenen/?cart=%7B%2211838%22%3A2%7D) en [de Engelse kassa](https://new.finalvit.com/checkout/?cart=%7B%2211838%22%3A2%7D). Alleen de twee voorbeeldaccounts zijn actief. Herkende klanten moeten inloggen. Nieuwe klanten kiezen na het adres via twee aaneengesloten opties. Links staat ‘Ik wil een account’ in groen en rechts ‘Ik bestel als gast’ in grijs. Tot die keuze blijft de knop grijs. De postcodevorm wordt lokaal gecontroleerd voor 61 landen en gebieden, inclusief Israël. Bij een Nederlands bezorg- of factuuradres vult de kassa straat en plaats automatisch in via PDOK. Vier groene vinkjes geven een eenduidige overeenkomst aan. Handmatig invoeren blijft mogelijk. De echte winkel, het klantenbestand en de betaalomgeving zijn ongewijzigd.

**Advies · nog niet overstappen.** Alle 427 adressen uit de inhoudelijke sitemaps openen op de proefwinkel. Het verslag onderscheidt bereikbaarheid, inhoud, voorbeeldfuncties en ontbrekend bewijs. De eerstvolgende stappen zijn in volgorde van risico opgesteld.

1. Herstel de twee Alkala N-links die teststrips verwisselen met poeder. Controleer per SKU de beide talen, foto's, prijs en etiketten. Houd de twee Enerex-producten in controle.
2. Behandel 36 ontbrekende vervolgpagina’s, de contactlink, acht pagina’s met alleen een titel, het aanmeldformulier voor partners en de 31 afwijkende tekstproeven. Tellingen kunnen overlappen. Controleer de 35 mogelijke vervangers vóór een permanente omleiding.
3. Bevestig 14 verzendgewichten, landtarieven, btw en vervoerders. Van 3.498 artikel-landcombinaties geven er 1.522 geen prijs bij één stuk. Voor het VK en Israël blokkeert de berekening bij alle 106 keuzes. Leg ontbrekende zones en de werkelijke leverlanden vast in Holomed.
4. Test van betaling tot retour met orderverwerking, voorraad, e-mails, track & trace, facturen en pakbonnen. Oefen klant- en ordermigratie, accountbeveiliging, RewardsWP en AffiliateWP met controle van de saldi.
5. Herstel gestructureerde productinformatie en controleer snelheid, redirects, indexeerbare inhoud en sitemap op de uiteindelijke winkel. Houd de proef op noindex. Test toestemming, Stape, GA4, Shopping en ontdubbeling bij aankopen en retouren. Oefen de overgang en het herstel vóór een afzonderlijk besluit over livegang.

## 2 januari 2027 · FinalVit 6.4 · eerdere planning

De [winkelwagen](https://new.finalvit.com/nl/winkelwagen/) en [checkout](https://new.finalvit.com/nl/afrekenen/) zijn op de testwinkel in het Nederlands en Engels bijgewerkt. De adrescontrole, twee proefcodes, proefpunten en partnerregistratie sluiten aan op de bestaande testomgeving. De accountfunctie stond in deze versie op pauze. Echte punten kunnen pas na geverifieerde klanttoegang en saldocontrole worden verzilverd. [Controles en herstel](https://github.com/martijn-veltmann/FinalVit-Dashboard/tree/codex/finalvit-checkout-64/storefront/finalvit-6.4) · #70.

### Goedgekeurd ontwerp · account bij afrekenen

Het prototype met automatische herkenning van het e-mailadres is goedgekeurd. De voorbeeldversie is in 6.5 opgenomen. Het aansluiten van echte accounts blijft een aparte stap. Er is geen klant- of ordermigratie gestart.

1. **Eén scherm.** Laat de checkout op desktop en mobiel in het Nederlands en Engels automatisch reageren zodra het e-mailadres compleet is. Houd het veld op zijn plaats, zonder klantkeuzeknoppen, bevestigingsmail als tussenstap, pop-up of herladen. Verwerk alleen de laatste controle. Wis bij een ander adres direct de vorige klantcontext, inclusief puntenkorting. Behoud winkelwagen en geldige kortingscode.
2. **Bekend adres.** Toon direct het wachtwoordveld, met klein “Wachtwoord vergeten?” eronder. Bied alleen inloggen en wachtwoordherstel aan. Laat bij een mislukte controle opnieuw proberen. Toon bewaard adres, bestellingen en puntensaldo pas na geslaagde authenticatie. Controleer de koppeling met het juiste lidnummer en het saldo op de server vóór verzilvering. Laat bij uitloggen geen klantgegevens of puntenkorting achter. Behoud de bestaande controles voor RewardsWP en AffiliateWP.
3. **Nieuw adres.** Toon het bezorgformulier. Toon na de adresgegevens twee opties zonder standaardkeuze. De groene optie “Ik wil een account” bevat de tekst “Bekijk je bestellingen, volg je pakket en spaar punten voor korting.” Alleen na deze keuze verschijnen het wachtwoordveld en de uitleg dat de klant het account altijd zelf kan verwijderen via Mijn FinalVit. De grijze optie “Ik bestel als gast” legt uit dat de bestelgegevens per e-mail komen en dat de gast geen punten spaart.
4. **Vóór ingebruikname.** Beoordeel het risico dat het wachtwoordveld verraadt of een e-mailadres bekend is. Toets bescherming tegen geautomatiseerd opvragen, herstel, aanmelding, uitloggen, accountverwijdering en behoud van het winkelmandje in beide talen. Controleer ook een snelle adreswissel, een trage reactie en een storing. De demonstratie bewijst geen identiteit.

### Adrescontrole in heel Europa en Israël · uitgangspunten

FinalVit levert in heel Europa, ook buiten de EU, en in Israël. Neem het VK en Israël expliciet mee in de vergelijking met de nieuwe winkel. Controleer per land de verzendzone, het tarief, de beschikbare vervoerder en de weergave op het verzendlabel. Het gekozen bezorgland bepaalt de velden en postcoderegels, onafhankelijk van de taal. Leg per land vast welke controle beschikbaar is en of dat land voor dit kanaal is vrijgegeven. Deze planning verandert geen leverlanden, btw of tarieven.

- Controleer de schrijfwijze lokaal volgens de [landelijke adresregels van de Wereldpostunie](https://www.upu.int/en/Postal-Solutions/Programmes-Services/Addressing-Solutions). Ondersteun onder meer toevoegingen, busnummers, letters, accenten en afwijkende postcodeformaten. Onderscheid suggesties, adresvalidatie en bezorgbaarheid.
- Onderzoek voor Nederland de [gratis BAG API van het Kadaster](https://www.kadaster.nl/zakelijk/producten/adressen-en-gebouwen/bag-api-individuele-bevragingen) voor postcode, huisnummer en toevoeging. Vul straat en woonplaats alleen in bij een eenduidig resultaat.
- Ondersteun voor Israël (IL) de [zevencijferige postcode](https://www.upu.int/UPU/media/upu/PostalEntitiesFiles/addressingUnit/isrEn.pdf) met behoud van voorloopnullen. Test huisnummer, appartement en adresregels in Hebreeuws en Latijns schrift. Controleer ook de leesrichting en de eisen van de vervoerder.
- Vergelijk per ander land lokale bronnen en internationale diensten op dekking, kwaliteit, responstijd, kosten en gegevensgebruik. In beide gepubliceerde FunnelKit-kassa’s staat de optie [Google-adresaanvulling](https://funnelkit.com/docs/checkout-pages/optimizations/how-to-enable-google-address-autocomplete/) aan. Werkende suggesties zijn niet bevestigd. Beoordeel [adresvalidatie per land](https://developers.google.com/maps/documentation/address-validation/coverage) apart. Israël staat niet op die dekkingslijst. Voor een internationale dienst is nog geen leverancier gekozen.
- Houd handmatige invoer en correctie mogelijk. Laat een storing of een ontbrekende suggestie de checkout niet blokkeren. Behoud de verzendregels van Holomed. Test per land met fictieve adressen en verstuur geen e-mailadres of bestelgegevens naar een adresdienst.

## 2 januari 2027 · FinalVit 6.3.2

Het goedgekeurde ontwerp met een warm gebroken witte achtergrond, lichte randen en groene plusjes staat in de [Nederlandse](https://new.finalvit.com/nl/merk/green-pasture/) en [Engelse winkel](https://new.finalvit.com/brand/green-pasture/). De winkel gebruikt één gedeelde stijl voor de productkaarten, ook op mobiel en in de productblokken van Holomed. Online zijn toevoegen en verwijderen in beide talen gecontroleerd. [Broncode, tests en herstelprocedure](../storefront/finalvit-6.3.2/) horen bij #70.

## 2 januari 2027 · FinalVit 6.3.1

De [Nederlandse](https://new.finalvit.com/nl/merk/green-pasture/) en [Engelse productkaarten](https://new.finalvit.com/brand/green-pasture/) hebben extra contrast en ronde groene plusknoppen. De bestaande productgegevens, beschikbaarheid, smaken en Holomed-blokken blijven leidend. De wijziging is beperkt tot de twee opmaakbestanden van new.finalvit.com. [Broncode, testresultaten en herstelprocedure](../storefront/finalvit-6.3.1/) horen bij #70.

Controleer de leesbaarheid ook op het tweede HD-scherm. De ontbrekende Georganics-foto’s uit 6.3 blijven open.

## 2 januari 2027 · FinalVit 6.3

De [Engelse winkel](https://new.finalvit.com/) en [Nederlandse winkel](https://new.finalvit.com/nl/) openen zonder beheerderslogin. Categorieën, merken en productpagina’s gebruiken de stijl van de homepage. De inhoud wordt gepubliceerd vanuit [Holomed](https://mijn.finalvit.com/?kanalen=websites&website=new.finalvit.com). De publieke kassa rekent de bezorgkosten uit na adresinvoer. Proefbetalingen vereisen een geldige testsessie. De huidige webshop blijft ongewijzigd.

Controleer de [collectie](https://new.finalvit.com/nl/merk/green-pasture/) en kies de chocoladesmaak. Wissel van taal en controleer smaak en aantal in de winkelwagen. Voor drie Georganics-producten ontbreken de originele foto’s. [Broncode en controles](../storefront/finalvit-6.3/) horen bij #70 en #76.

## 2 januari 2027 · FinalVit 6.2

De [Engelse winkel](https://new.finalvit.com/) en [Nederlandse winkel](https://new.finalvit.com/nl/) hebben vaste adressen. De navigatie, zoekfunctie en footer staan ook op productpagina’s, bij de klantenservice en in de kassa. In [Holomed](https://mijn.finalvit.com/?kanalen=websites&website=new.finalvit.com) beheer je de inhoud per taal via Verkoopkanalen → Eigen websites → new.finalvit.com. [Broncode en controles](../storefront/finalvit-6.2/) horen bij #70 en #76.

Zoek op 10739, open de gel met chocoladesmaak en wissel bij het afrekenen van taal. Controleer ook de footerlinks. De bestaande webshop en de externe meet- en betaalomgevingen zijn ongewijzigd.

## 2 januari 2027 · FinalVit 6.1

De nieuwe homepage en navigatie staan op [new.finalvit.com](https://new.finalvit.com/) en [new.finalvit.com/nl/](https://new.finalvit.com/nl/). De bestaande winkelwagen, kassa en Holomed-publicaties blijven actief. De vijf producten in de foto verwijzen naar de bijbehorende productpagina’s. [Broncode, testresultaten en herstelprocedure](../storefront/finalvit-6.1/) horen bij #70 en bouwen voort op de afgeschermde winkel van #76.

De test voor de beheerder begint bij het middelste plusje op de productfoto. Voeg de chocoladesmaak toe, kies Afrekenen en wissel van taal. Het aantal en de smaak moeten behouden blijven. De huidige WooCommerce-winkel, de overstap en de externe meetproeven vallen buiten deze wijziging.

## 2 januari 2027 · Vormgeving rc.43

De goedgekeurde vormgeving geldt voor het bestaande Holomed-portaal, inclusief Verkoopkanalen, de pagina-editor en verzendinstellingen. Behoud de echte modules en de bestaande databronnen. Deze release wijzigt geen winkel, voorraad, prijs, bestelling of publicatie. Het aparte voorraadprototype blijft ter beoordeling. Samenvoegen van het assortiment blijft een afzonderlijke beslissing.

Op 2 januari is rc.43 geplaatst in de webmap van mijn.finalvit.com. De openbare HTML en vier stijlbestanden zijn met de lokale versies vergeleken. De inlogpagina toont rc.43. Anonieme verzoeken aan de afgeschermde beheerpagina’s bleven geweigerd. Ingelogd zijn de bestellijst, de weergaveopties, het bestaande assortiment, Verkoopkanalen, beide pagina-editors en de verzendzones geopend. Er zijn geen echte bewerkingen of proeforders uitgevoerd. De vorige vijf vervangen bestanden zijn lokaal beschikbaar voor herstel.

De lokale browsercontrole omvat de 31 schermen van de hoofdnavigatie op vier schermbreedtes. De functionele regressietest gebruikt testgegevens en een expliciete UTC-tijdzone voor het vergelijken van voorraadmomenten. De zestien geteste winkelvoorbeelden bleven visueel gelijk.

## 2 januari 2027 · H02, #57 en #70 · Verkoopkanalen en websitebeheer

De prioriteit is nu het centrale beheer per verkoopkanaal. Via [Verkoopkanalen](https://mijn.finalvit.com/?kanalen=websites) gaat de beheerder naar Levertraan (komt nog), Holomed, new.finalvit.com (later finalvit.com), stonemarrow.com en perivia.eu. De nieuwe ingangen vervangen de twee voorlopige knoppen onder Business. Verkoopkanalen is een eigen hoofdgroep. De gewone catalogus en de koppelingen blijven behouden.

De CMS-werkruimte voor nieuwe websites gebruikt dezelfde blokken, rijke tekst, media en vormgeving. Elk domein krijgt eigen inhoud en historie. De instellingen van Amazon, andere marktplaatsen en productfeeds zijn interne voorkeuren. Geen wijziging in bestellingen, voorraad, prijzen, externe publicaties of de bestaande webshop.

**Eerst beoordelen**. Het [klikbare prototype](https://mijn.finalvit.com/kanalen/assortiment.php) toont voor H02 de centrale artikelen, verpakkingen, kanaalkeuzes, berekening van beschikbare voorraad en reserveringen. Eén duopak gebruikt twee losse potten. Voorraadmutaties bestaan uitsluitend in het geopende tabblad. De eigenaar beoordeelt het prototype vóór samenvoeging van het echte assortiment en de kanaalregels. Deze opdracht verleent geen toestemming voor een voorraadmigratie.

## 1 januari 2027 · bestaand portaal en vaste ingangen voor FinalVit

Onderhoudstak op rc.34 voor uitsluitend het Business-menu en versieaanduiding rc.41. Zie ook de vervolghistorie van de winkelproeven in concept-PR #76. De ingangen verwijzen naar de beheerproef 6.0 op dezelfde host. De bestaande productstatus en voorraadfuncties, de database en het portaalbeleid blijven intact. Er is geen wijziging aan WooCommerce. De winkel heeft eigen vaste startadressen voor Engels en Nederlands en behoudt de toegangscontrole.

Volgende stap is een centrale productwijziging als concept voor het proefkanaal beheren, in de proefwinkel inclusief kassa controleren en kunnen herstellen. Een menukoppeling levert nog geen publicatie van centrale prijs en voorraad. Zorg bij een volgende versie voor behoud van de eigen inhoud en vrijgaven.

**Vastgelegd: 14 december 2026.** Status: richting door Martijn bevestigd; technische uitwerking en prioritering hieronder zijn het werkplan. Dit document is de centrale route voor ontwikkelaars en AI-sessies. Lees het vóór elke wijziging en actualiseer de status bij oplevering. Het is geen toestemming om alle genoemde acties uit te voeren.

## Start hier in ChatGPT Work

### Bindende prioriteiten vanaf 23 december 2026

Martijn heeft de zeven prioriteiten uit punt 5 bevestigd. Deze volgorde bepaalt de keuze bij ‘ga door’ en bij concurrerend werk. Zij vervangt eerdere afwijkende planningsvolgordes. Bestaande eisen voor veiligheid, toestemming, testen en productie blijven gelden. Een gerichte opdracht geldt voor die taak. Wijzig de structurele volgorde alleen na een expliciet besluit van Martijn en noteer datum, reden en gevolgen hier.

| Volgorde | Werk | Wanneer is de stap voldoende onderbouwd? |
|---|---|---|
| 1 | FinalVit-afbeeldingen en Google Shopping live afronden (D04, #51) | Controleer 11 producten en varianten in NL en EN, alle 22 koppelingen en publieke beelden. Controleer per taal de gegenereerde feed, actuele prijzen en voorraad, verwerking en afkeuringen in Merchant Center. Leg uitzonderingen per artikel vast. Verdere beeldoptimalisatie volgt later in Holomed. |
| 2 | Concrete trackingproblemen oplossen (T01–T05) | Vergelijk betaalde WooCommerce-orders met GA4 per transactie, waarde en periode. Controleer toestemming, dubbelen, betaalterugkeer, Stape en Ads-toeschrijving. Test herstel over meerdere meetperioden. Leg onverklaarde verschillen vast. Volledige GA4-dekking is geen voorwaarde voor veilige verbeteringen. |
| 3 | SEO-herstel en commerciële groei (S01–S05) | Controleer oude domeinen en redirects, meet vindbaarheid per land en taal en toets verbeteringen aan verkeer, conversie en betaalde omzet. Geen budgetverhoging op basis van onbevestigde cijfers. |
| 4 | Centraal assortiment en voorraad in Holomed (H) | Eén productidentiteit met varianten, betrouwbare voorraadbron en gecontroleerde prijzen, teksten en zichtbaarheid per verkoopkanaal. Verifieer synchronisatie en uitzonderingen. |
| 5 | Automatische marketinganalyse in het Actiecentrum (D, T05, A03) | Dagelijkse controle van bronactualiteit en afwijkingen. Maak per bevinding één opvolgbare actie met bewijs, advies, eigenaar en resultaat. Respecteer persoonlijke meldingsvoorkeuren en goedkeuringsgrenzen. |
| 6 | Levertraan.nl als eerste eigen webshop realiseren (L) | Start met Green Pasture. Toets de zelfstandig uitrolbare shop met Holomed-koppeling, voorraad, checkout, betaling, orders en metingen. Bewijs werking in de praktijk. |
| 7 | Mogelijke overstap van FinalVit evalueren | Pas na praktijkbewijs bij Levertraan.nl prestaties, beheerlast, kosten, conversie, meertaligheid, SEO-risico en terugval vergelijken. FinalVit blijft op WordPress/WooCommerce tot een afzonderlijk migratiebesluit. |

**Werkwijze per sessie**

- Controleer eerst main, open PR’s, laatste log en productiebewijs. Benoem het hoogste open punt, de eerstvolgende uitvoerbare stap en het bewijs dat nog ontbreekt. Controleer bij punt 1 eerst de bestaande herstelactie voor vijf producten. Voer een eerdere opdracht nooit blind opnieuw uit.
- Werk bij een blokkade door aan het eerstvolgende veilige onderdeel en hervat het hogere punt zodra dat kan. Holomed en de voorbereiding van Levertraan.nl mogen parallel doorgaan. Een incident met direct risico voor klanten, betalingen of gegevens gaat voor.
- Bouw herbruikbare bedrijfslogica in Holomed. Beperk WordPress-maatwerk tot wat de huidige winkel nodig heeft. Houd de bestaande WooCommerce-winkel tijdens alle fasen operationeel.
- Sluit af met werkpakket, bewijs, openstaande blokkades en volgende stap. Houd ontwikkeld, getest, samengevoegd, uitgerold en live geverifieerd apart. Markeer een prioriteit pas afgerond met passend bewijs.


### Lopende gerichte opdracht · H02/H03 · 23 december 2026

Actuele codebasis **rc.34**, samengevoegd via [PR #55](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/55), hoofdcommit `acb13aebad70be38e440f9ef611140a1cd20d42b`. Validate/auth/browser geslaagd op PR-head `e3c002cb4cf2501c8feaa9f29f67d86eed882fdc`, [run 51375908817](https://github.com/martijn-veltmann/FinalVit-Dashboard/actions/runs/51375908817). De [wekelijkse import](HOLOMED-STOCK-IMPORT-UX.md), echte kassaopname, lokale productstatus/prullenbak en compacte sorteerbare voorraad zijn codegereed. Laatste onafhankelijke productiecontrole: rc.32, alleen-lezen in aangesloten Chrome; rc.33/rc.34-deployment niet onafhankelijk bevestigd.

De [status- en prullenbakafspraken](HOLOMED-ASSORTMENT-LIFECYCLE.md) blijven gelden: Holomed publiceert assortimentstatus of redirects nog niet naar FinalVit. De SEO-keuze bij verwijderen is **afzonderlijk geparkeerd voor rc.35 in [issue #56](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/56)**; geen uitvoering of livegoedkeuring uit de vermelding afleiden.

**Huidige gerichte opdracht: zorgvuldig documenteren en aanvullend onderzoeken hoe nieuw productbeheer, varianten en verschillende kanaaleisen moeten werken.** Zie de [assortimentsroadmap AS-00 t/m AS-09](HOLOMED-ASSORTMENT-ROADMAP.md), [onderbouwing en primaire bronnen](HOLOMED-ASSORTMENT-RESEARCH.md), [veldmatrix en proefproducten](HOLOMED-ASSORTMENT-FIELD-MATRIX.md) en [voortgangsissue #57](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/57). Voorstellen zijn geen genomen besluiten; alle uitvoeringsfasen staan open. Eerstvolgende inhoudelijke stap: AS-00 met één eenvoudig product, gel 188 ml met werkelijke smaken en één bestaande bundel, gevolgd door besluiten over scope, veldeigenaarschap en variantidentiteit. Native productcreatie wacht op brongebonden import en een minimaal getypeerd model; marketplaceaccounttoegang blokkeert alleen de betreffende route. Geen applicatiecode, versienummer of productiegegevens gewijzigd door deze documentatieopdracht. De zeven prioriteiten en eigenaar-deployment blijven gelden.

H02 · Productinformatiecontrole (23 december 2026) — [controleverslag](FINALVIT-PRODUCTCONTROLE.md). rc.30 onderscheidt tekstgoedkeuring van kanaalvrijgave. Geen automatische publicatie. Eerst de gel 188 ml, daarna alle overige Green Pasture NL/EN per EU-variant. Staging retourtermijn en beelden gecontroleerd in opslag. Open: etiketbewijs, visuele controle en afzonderlijke livegoedkeuring.

### H02 voortgang assortimentsuitvoering · 23 december 2026

**AS-00 deels onderbouwd:** read-only echte WooCommerce-proefproducten (één eenvoudig artikel, gel 188 ml met drie smaken en bestaande DUOPACK), WPML-vertalingen en ACF-types; documentatie via [PR #59](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/59), main `8e9e580`. [Detailcontract](HOLOMED-AS00-IDENTITY-CONTRACT.md). Verantwoordelijkheden B01-B04 en volledige bronsemantiek blijven open; AS-00 niet volledig afgerond.

**AS-03 losse technische mappingproef:** versiegebonden, per bestemming gescheiden validatie, herkomst/revisie/eisen/eenheden; synthetische tests geslaagd; gemerged via [PR #61](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/61), main `9f42a1a`. [Bewijsgrenzen](HOLOMED-AS03-MAPPING-DRYRUN.md). Dit is **geen** echte kanaalverbinding, live schemaverversing, inhoudelijke toelating of publicatie.

**AS-01/02 in concept:** [PR #60](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/60) bevat native conceptproduct-/variantidentiteit, importbescherming, idempotentie, eerste NL/EN/DE invoer, revisiebewerking, kandidaatcontrole op naam/SKU/EAN en synthetische database-/browserproeven. Standaard **uitgeschakeld** voor native writes; niet samengevoegd of vrijgegeven. [AS-01 veiligheidsgrenzen](https://github.com/martijn-veltmann/FinalVit-Dashboard/blob/feature/as01-import-source-isolation-2312/docs/HOLOMED-AS01-IMPORT-GUARD.md). Open: veilige compatibele terugval, echte migratie, veld-/organisatie-/connector-scope, medewerkeracceptatie en releaseversie. **Laatste code in main blijft rc.34**; onafhankelijke productiecheck blijft rc.32 tot nieuw bewijs. Geen Cloud86-actie of externe write uitgevoerd.

De bindende zeven prioriteiten blijven onveranderd en #56/B10 SEO blijft geparkeerd. Teststatus en actuele head van #60 altijd apart verifiëren vóór vervolgwerk.

### Vaste startprompt voor een nieuwe sessie

> Werk verder aan Holomed Intelligent Business Management in GitHub-repository martijn-veltmann/FinalVit-Dashboard. Lees op de actuele main eerst AGENTS.md en docs/HOLOMED-ROADMAP.md, inclusief de laatste logregels. Controleer open PR’s, bestaande implementatie en het laatste productiebewijs. Lees bij tracking ook docs/FINALVIT-TRACKING-AUDIT.md. Volg mijn huidige opdracht. Meld kort wat live is, wat nog bewijs vraagt en welke stap je nu oppakt. Ga bij ‘ga door’ verder binnen de afgesproken opdracht. Houd bij een blokkade de andere goedgekeurde werkstromen in beeld. Vraag alleen om ontbrekende beslissingen of noodzakelijke toegang. Schrijf kort Nederlands. Werk na elke mijlpaal de actuele stand en het log bij met datum, werkpakket, bewijs, open punt en eerstvolgende actie. Neem geen klantgegevens of geheimen op.

### Projectbeschrijving

Holomed beheert de groothandel en ontwikkelt één meertalig bedrijfsportaal voor assortiment, klanten, bestellingen, voorraad, logistiek, finance en marketing. FinalVit blijft de internationale WooCommerce-winkel. Levertraan.nl wordt de eerste eigen, zelfstandig uitrolbare webshop. Holomed beheert gedeelde productgegevens met ruimte voor eigen prijzen, teksten en zichtbaarheid per kanaal.

Verzamel gegevens automatisch bij de bron. Gebruik dezelfde definities en peildatum in alle schermen. Toon per kanaal de herkomst, actualiteit en ontbrekende gegevens. Behoud bij uitval de laatste bekende waarden met een waarschuwing. Het Actiecentrum koppelt analyses aan taken, besluiten en meetbare resultaten. AI-uitvoering volgt pas na validatie en passende toestemming.

### Actuele stand op 21 december 2026

Deze samenvatting vervangt oudere statusmeldingen voor dezelfde onderdelen. De logregels blijven de historische onderbouwing.

- **1A · Dagelijkse gegevens.** FinalVit automatisch 19 en 20 december 13/13. Op 21 december mislukte Woo om 05.00 uur. Handmatig hersteld om 10.15 uur op rc.15. Detailstatus hieronder.
- **1B · D04/T03.** [PR #30](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/30) gemerged, alle CI-jobs geslaagd, rc.15 live bevestigd door eigenaar. Historische lijnen 2023–2025 en actuele 2026-reeks elk 12/12 zichtbaar. Dagronde 05:00 als success zichtbaar; onafhankelijke Woo-databasecontrole van gisteren en vandaag op dezelfde peildatum sluit aan. Jaarbedrag blijft bekend deel; volledige reconciliatie, Mollie en persoonlijke opslagmelding open.
- **1B · T01–T04 valt onder prioriteit 2.** Laatst vastgelegd zijn GTM web v23 en server v5, met vier webconcepten en drie serverconcepten. Controleer eerst of dit nog klopt. Consent, ontdubbeling en aansluiting WooCommerce, GA4 en Ads blijven open. Laat concepten geparkeerd tot gecontroleerde tests en akkoord. Zie [trackingaudit](FINALVIT-TRACKING-AUDIT.md).
- **1C, 2, 3.** SEO deels voorbereid. Bereid AI-analyse en Actiecentrum voor. Productieautomatisering en advertentiesturing op onbewezen cijfers blijven uit.

### Eerstvolgende controle en parallelle planning

Controleer na uitrol van rc.16 de eerstvolgende automatische Woo-ronde. Noteer runnummer, tijd, status en peildatum. Vergelijk voor één afgesloten dag en dezelfde valuta de betaalde Woo-orders en geregistreerde retouren met de centrale cijfers. Controleer dashboard, grafieken, jaarringen, Cijfers & Statistieken, Bestellingen en Finance op hun eigen tijdschaal met dezelfde bron en periodegrenzen. Houd historische doelen apart. Een handmatige verversing bewijst de planning niet. Leg afwijkingen vast en laat de controle open zolang bewijs ontbreekt.

| Volgorde | Werkpakket | Eerstvolgend resultaat |
| --- | --- | --- |
| 1 | T01–T04, D04/T03 | Trackingvalidatie zodra toegankelijk; resterende omzetdekking en cross-screen controle. |
| Geparkeerd | H02 met H01 | Inventariseer bestaande Woo- en Exact-velden alleen-lezen. Beschrijf per veld de eigenaar, product- en variant-ID’s, EAN-conflicten en kanaalafwijkingen. |
| 3 | A03 | Eén taak per bevinding met prioriteit, eigenaar, besluit, voortgang en resultaat. |
| 4 | S01–S04 | Onderzoek oude redirects, concurrentie, Europese vindbaarheid en content per taal. |
| 5 | A01/A02 | Ontwerp analisten en dagelijkse briefing met bron, onzekerheid en vervolgactie. |
| Geparkeerd | H01/H03/H04 | Breng de bestaande Exact-installatie, zakelijke klanten, voorraad en logistiek in kaart. |
| Geparkeerd | L01–L04 | Beschrijf de koppeling van de eigen webshop met Holomed en de grenzen tussen beide systemen. |

Dit is de voorgestelde werkvolgorde naast tracking. H02 kan tijdens het wachten inhoudelijk worden voorbereid. Een versienummer, bouwopdracht of live wijziging volgt niet automatisch uit deze lijst.

## 1. Doel en afbakening

Holomed is de moederorganisatie én groothandel, niet een andere naam voor FinalVit. Het portaal is het centrale Intelligent Business Management-systeem voor Holomed, haar verkoopkanalen en toekomstige uitbreidingen. Het moet betrouwbare besluitvorming, commerciële groei en structurele vermindering van handmatig werk opleveren. Bouw niet om het bouwen; gebruik bestaande systemen en bewezen koppelingen.

| Scope / vaste kanaal-ID | Rol en technische richting |
| --- | --- |
| holomed | Moederorganisatie, B2B/groothandel, centrale productmaster, leveranciers en inkoop, voorraad/logistiek, zakelijke klanten, orders, finance en management. B2B-processen en integratie volgen; geen bestaande B2B-koppeling veronderstellen. |
| finalvit | Bestaande internationale B2C-webshop finalvit.com, voorlopig WordPress/WooCommerce, WPML, FunnelKit, Mollie, Sendcloud, AffiliateWP en bestaande tooling waar aanwezig. FinalVit – Back to Nutrition. Optimaliseer bestaande winkel; geen nieuwe migratie zonder expliciet besluit. |
| levertraan | Levertraan.nl, eerste eigen B2C-webshop. Shopify-traject is stopgezet; bouwen met AI als eigen webshop, geïntegreerd met Holomed. Niet opnieuw activeren als Shopify-project en niet automatisch omzetten naar WooCommerce. Techstack en bouwrepository afzonderlijk vaststellen; geen onbevestigde keuze voor een framework. |
| toekomstige kanalen | Uitbreidbare kanaalregistratie; verschillende shopconcepten mogelijk, geen fictieve omzet of rapportages. |

**Aizy-scope:** advies en gesprek van 7 december 2026 zijn primair betrekking hebbend op finalvit.com (SEO/GEO, technische fundering, conversiemeting, content, marketing en directe consumentenverkoop). Gebruik de methodiek als inspiratie, niet als integraal plan voor Holomed of opdracht om Aizy na te bouwen/contracteren. Holomed B2B en Levertraan.nl hebben eigen werkstromen, doelstellingen, data en implementatie. Geen automatische toepassing van FinalVit-SEO-doelen op andere kanalen.

Holomed levert centraal het assortiment aan FinalVit, Levertraan.nl en toekomstige shops. Een centrale productidentiteit met EAN, varianten en merk, per kanaal eigen selectie, zichtbaarheid, prijs, taal en content. Geleidelijke koppeling van voorraad en bestellingen; geen gedwongen migratie van bestaande live winkels of administratie. Holomed gebruikt een oudere, niet-cloud Exact-installatie: inventariseer versie, licentie, import/export of geschikte API, eigenaarschap en reconciliatie vóór ontwikkeling. Nooit aannemen dat Exact Online van toepassing is.

Buddiq is het aparte platform voor centraal klantcontact; koppel waar nuttig klant-/ordercontext met minimale gegevens, niet een tweede inbox bouwen. WestonPrice.nl is een aanvullend kennisplatform; relatie met FinalVit transparant en educatie/commerciële communicatie zorgvuldig onderscheiden. Perivia en Stone & Marrow zijn eigen merken/ontwikkeltrajecten met andere kanalen en daadwerkelijke productbeschikbaarheid. Mideva blijft een afzonderlijke onderneming; geen medische data of toegangsrechten delen. Geen uitbreiding naar andere projecten zonder besluit.

## 2. Ontwerp- en architectuurafspraken

- Handhaaf de bestaande kanaal-ID's en expliciete scopes. Elke bron, metric, actie, order, productrelatie en rapport krijgt een heldere scope en bron. Organisatiebreed is niet hetzelfde als FinalVit; geconsolideerde weergaven alleen bij vergelijkbare definities, valuta, btw, periode en dekking. Voorkom dubbel tellen van interne B2B-/B2C-stromen. Onbekend is niet nul.
- Business: Bestellingen, Cijfers & Statistieken, Finance, Assortiment, Klanten, Voorraad & Logistiek. Parenttabs Holomed / FinalVit / Levertraan / eventuele extra kanalen; waar logisch totaaloverzicht als start. Marketing & Markt idem. Beheer koppelingen en rechten in Instellingen.
- Actiecentrum is centrale werkvoorraad, besluitvorming, AI-gesprek, analyses, verbeteracties en verwijzingen naar Roadmap/wensen; geen afzonderlijk hoofdmenu voor AI-chat. Contextuele 'Hoe?'-links geven uitleg in eenvoudige taal en verwijzen waar nodig naar het Actiecentrum.
- Bestaande Holomed-huisstijl: donkere linkerzijbalk; lichte/donkere content, compacte overzichten, mobiele en tabletbediening, NL/EN/DE interface (legacy-rapporten stapsgewijs vertalen). Statuslampje onderscheidt ingesteld, geauthenticeerd, succesvolle verse rapportage en gevalideerde tracking; duidelijke instructies per koppeling. Geen groene lamp bij onbewezen datakwaliteit.
- Scheid bronsystemen en portaal. Bron van waarheid per gegeven expliciet kiezen; initieel WooCommerce voor FinalVit-verkoop, later eigen shop voor Levertraan en gecontroleerde B2B/administratiebron voor Holomed. Eerst uitlezen, daarna gecontroleerd schrijven. Idempotente synchronisatie, incremental cache, timestamps, status, fouten, herkomst, schema-versies, veilige retry en herstelpad. Geen harde afhankelijkheid van WooCommerce voor de toekomstige eigen shop.
- Toegang per gebruiker/rol en minimaal benodigde rechten; secrets uitsluitend in beschermde serveropslag buiten webroot, nooit in GitHub, browser of exports. Geen privédata/ruwe klantrapporten in de repository. Auth, HTTPS, CSRF, audittrail, back-ups, staging, rollback; checkout en orderafhandeling beschermen. Verifieer dat documentatie niet onbedoeld via de productiewebroot wordt gepubliceerd; deploy documentatie niet onnodig. Bestaande portalgegevens en gebruikers niet overschrijven.

## 3. Huidige stand (14 december 2026)

Statuswoorden: GEVERIFIEERD = feitelijk getest; GEDEELTELIJK = specifieke bouwlaag werkt; OPEN = nog te doen; GEBLOKKEERD = externe afhankelijkheid; BESLUIT = toestemming nodig. Bij een release bewijs, datum, scope, beperkingen en volgende actie vastleggen; een groene connector is niet hetzelfde als een gevalideerde metric.

- GEVERIFIEERD: PR #13 gemerged, dagelijkse datafundering op bestaande MariaDB. Cloud86/Plesk PHP CLI-taak `daily-worker.php` elke vijf minuten ingesteld; automatische ronde #2 op 14-12-2026 voltooid in 16 seconden. 10 FinalVit-bronnen succesvol en vers; 20 bronnen Holomed/Levertraan overgeslagen wegens ontbrekende inrichting. Geen fouten in die ronde. Worker plant eenmaal per Nederlandse kalenderdag vanaf 05:00; handmatige 'Alles actualiseren' via dezelfde wachtrij. Zie README voor operationele details.
- GEDEELTELIJK: WooCommerce klant-/orderhistorie (geaggregeerd), GSC pagina-landregels, GA4 (alleen users/sessies/key events), Ads, Merchant, Meta Ads, Facebook, Instagram, Meta-catalogus en pixel. Historische momentopnamen; overlappende 28-daagse periodes niet optellen. Geen volledige dagomzet, transactiereconciliatie of causale kanaaltoeschrijving. Engels Instagram-account ontbreekt in het rapport. Google Tag Manager en Exa hebben een verbinding in de portal; geen onderdeel van dagelijkse tien bronnen. Semrush, prijsmonitoring en volledige omzet nog toevoegen. Bewaarbeleid vastleggen.
- GEDEELTELIJK: bestaande kanaalregister, besteloverzicht FinalVit, groei nieuwe/terugkerende klanten, concurrenten-/prijzenregister, GSC-posities en Actiecentrum/Roadmap. Niet opnieuw ontwikkelen wat al werkt; check code en live bewijs per taak.
- OPEN: betrouwbare GA4/Ads/Meta-tracking, domeinmigratie, dagelijks commerciële rapporten, volledige Semrush-integratie, Holomed B2B, Exact, centrale productmaster/voorraad/financiën, eigen Levertraan-webshop, productie-AI-agent en autonome acties.
- BESLUIT: GA4 en datakwaliteit eerst; geen AI-agent activeren die marketingrendement of budgetadvies als betrouwbaar presenteert voordat de meetbasis voldoende bewezen is. Geen automatische publicatie, campagneaanpassing of domeinwijziging.
- Bewijs: gebruikersbevestigde Cloud86-run en JSON-export ronde #2 (14 december); niet kopiëren naar GitHub. Historische masterprompt en Aizy-transcript (7 december) zijn achtergrond, geen opnieuw uit te voeren opdracht.

## 4. Fasen en concrete werkpakketten

Prioriteit P0 = eerstvolgend of blokkerend, P1 = daarna/parallel als veilig, P2 = vervolg. De drie scopes ontwikkelen naast elkaar waar nuttig. Geen onnodige blokkade van veilige B2B- of webshopvoorbereiding door FinalVit-marketingonderzoek. Uitvoering en overgang per fase toetsen aan acceptatiecriteria, niet aan een willekeurige deadline.

### Fase 1A — Dataverzameling en geschiedenis (GEDEELTELIJK)

- D01 (P0, alle scopes): behoud cron, bron- en runlog, historische rapporten, handmatig actualiseren. Integreer synchronisatielogboek in de normale Holomed-navigatie/huisstijl. Bewaak job-heartbeat, werkelijke rapporttijd, datadekking, foutstatus, kosten en opslagretentie. Acceptatie: herhaalde dagelijkse rondes aantoonbaar; gedeeltelijke uitval zichtbaar; geen parallelle duplicaten of overschreven historie; geen credentials in exports.
- D02 (P1, FinalVit): breid GA4, WooCommerce, Google Ads en andere bronnen eerst uit volgens fase 1B. Voeg daarna Semrush, GTM-configuratiecontrole, bestaande Europese prijzen/Exa, technische gezondheid en ontbrekende Meta-assets toe op passende intervallen. Semrush/MCP in ChatGPT is niet automatisch bruikbaar door de server-worker; valideer daadwerkelijke API-toegang en quota. Acceptatie: per bron echte data, datumbereik, eenheid, definitie, herkomst, fout- en fresh-status, read-only waar mogelijk; geen dummywaarden.
- D03 (P1, alle scopes): data per dag waar beschikbaar naast rollende snapshots; correcte lokale kalender en UTC-opslag, valuta en btw; betrouwbare vergelijking met vorige vergelijkbare periode, jaar-op-jaar en voortschrijdend. Geen optelling van overlappende rapporten. Kanaalregistratie ook voor toekomstige eigen shops.

### Fase 1B — Datakwaliteit, tracking en commerciële waarheid (P0 / eerst)

- T01 (P0, FinalVit): diagnose van WooCommerce → dataLayer → GTM → Stape/GA4 → Ads, inclusief Meta-browser/server-events. Historische diagnose: view_item en add_to_cart vuurden, add_to_cart-waarde nul en item_name/price ontbraken; vermoedelijk dataLayer vóór GTM/Stape. Niet als huidige fout aannemen: verifieer op de echte omgeving, met toestemming voor testbestelling/configuratiewijzigingen. Controleer view_item, add_to_cart, begin_checkout, purchase, unieke transaction_id, items/prijs/valuta, waarde, kortingen/btw/verzending, deduplicatie en Consent Mode. Controleer Google Ads-conversieacties (purchase vs andere key events, primair/secundair) en Meta event_id; geen echte aankoop/klantdata naar GitHub. Acceptatie: gecontroleerde end-to-end-test, herleidbare consistente aankoop, geen ongewenste dubbele events, gedocumenteerde afwijkingen. Als niet binnen enkele werkdagen oplosbaar: afgebakende opdracht aan trackingengineer in plaats van eindeloos experimenteren.
- T02 (P0, FinalVit): uitbreiden GA4 Data API-rapportage naar dag, traffic acquisition (session source/medium/campaign/channel), user acquisition (first user), e-commerce aankopen/omzet, transactie-ID waar toegestaan, checkoutfunnel, land/landingpage en taal. Gebruik compatibele queries en geef ontbrekende/thresholded data expliciet weer. Scheid sessies, personen, events en aankopen; Google organisch, paid search/shopping, gratis Shopping voor zover aantoonbaar, direct, organisch/betaald social, nieuwsbrief, affiliate, AI-referrals en overig/onbekend. Niet alle aankopen aan het advertentieplatform toerekenen.
- T03 (P0, FinalVit): WooCommerce-reconciliatie voor werkelijk betaalde/gerealiseerde orders, refunds, kortingen, valuta, status, btw en verzendcomponent; uitsluiten van test/dubbel/ongeldig waar onderbouwd. Scheid financiële omzet, bruto orderbedrag en orderwaarde; leg definities vast. Klantidentiteit inclusief gast-herhaalaankopen; nieuwe en terugkerende klanten, herkomst van alle aankopen voor zover beschikbaar. Maak transactiereconciliatie in privéopslag met minimale identifiers, geen onnodige PII. Acceptatie: totalen voor vergelijkbare periode, verklaarde verschillen GA4/Ads/Meta vs Woo, onverklaarde afwijking zichtbaar; niet gedwongen gelijk maken bij consent/attributie, timing en refunds.
- T04 (P0, FinalVit): onafhankelijk rendementsoverzicht: aparte platform-ROAS (toegeschreven purchase value / eigen spend), GA4-attributie, werkelijke Woo-omzet en marge; platformwaarden niet optellen en niet als incrementele omzet presenteren. Geen ROAS bij geen uitgaven of onbekende waarde. Laat acquisitiekosten, orderwaarde, bijdrage, herhaalaankopen en LTV zien zodra definities/ingekocht/marges beschikbaar. Markeer attribution model/window, valuta, periode, bron, dekking en onzekerheid. Geen causale claims zonder experiment. Acceptatie: gebruikers kunnen herleiden waarom een waarde klopt of nog niet betrouwbaar is. Historische export bevestigt alleen 3 Ads-conversies, niet alle Woo-aankopen; raw cijfers blijven buiten repo.
- T05 (P1): trackinggezondheid en dagelijkse afwijkingen met onderbouwde drempels; acceptatie op meerdere gecontroleerde perioden en aantoonbare verwerking. Niet wachten met veilig uitleesonderzoek aan SEO.

### Fase 1C — Technische en SEO-fundering (P0/P1, parallel)

- S01 (P0, FinalVit): domeinmigratie VitaVie en Codliveroilshop → FinalVit verifiëren. Aizy rapporteerde oude URL's naar homepage in plaats van relevante pagina, verloren backlinkwaarde en oude indexering. Dat is een hypothese uit SE Ranking, niet onafhankelijk vastgesteld. Achterhaal exacte historische domeinen/URL's uit toegankelijke redirects, historische sitemaps/backlinks, Search Console en Semrush; niet raden. Register oude URL → status/hops → huidige eind-URL → relevante nieuwe URL, taal, backlink-/verwijzende-domeinen, prioriteit, voorstel, beslissing, testresultaat. Controleer 301/404, chains/loops, canonicals, sitemaps, indexering, hreflang, meertaligheid; geen blanket homepage redirects of ongecontroleerde verwijzing naar toekomstige Levertraan-site. URL-mapping en live wijziging alleen na akkoord, back-up en rollback. Meet herstel met dezelfde bron/markt/definitie; toolautoriteit is niet Google-rankingfactor.
- S02 (P1, FinalVit): technische audit van WordPress/prestaties/checkout, server, database, cache (Redis, OPcache, page caching waar aanwezig), plugins, mobiel/Core Web Vitals, indexatie, structured data en interne links. WPVibe waar bevoegd; geen willekeurige plugin- of cachewijzigingen. Clarity of alternatief eerst privacy/consent en rechten toetsen. Acceptatie: actuele nulmeting, geprioriteerde oorzaken, tests en na-meting; checkout blijft werken.
- S03 (P1, FinalVit): betrouwbare SEO-nulmeting met Semrush en GSC per land/taal en productgroep. Bestaande concurrentenmonitoring en Europese prijzen behouden en uitbreiden; EAN-gebaseerde matches, valuta/inhoud/verpakking/btw/levering vergelijkbaar, echte URL's, tijdstip, dekking en scanstatus. Monitor eerst nicheconcurrenten Real Roots, Ergomax, Puur Mieke en Planthera; zij kunnen ook Holomed B2B-klanten zijn. Houd B2B-relatie en eigen D2C-strategie apart.
- S04 (P1, FinalVit): bestaande levertraan-hub met 12 beoogde artikelen en circa 97 verzamelde Green Pasture-artikelen inventariseren (niet aannemen gepubliceerd of rechten geregeld). Status per URL/taal, zoekintentie, positie, verkeer, interne links, overlap, claims, bronrechten. Topical map begint met levertraan/Green Pasture/boterolie; daarna traditionele voeding en gerichte nutriënten. Eén passende doelpagina per intentie; geen bulkblogs of brede generieke magnesium/collageenstrategie zonder bewijs.
- S05 (P1): GEO-nulmeting met vaste prompts, model, versie, markt, taal, datum en herhaling; onderscheid bronvermelding, merkvermelding en aanbiedervermelding. Resultaten zijn steekproef, geen totaal marktaandeel of garantie. Backlinks/digitale PR op relevantie en transparantie, geen risicovolle linkpraktijken.

### Fase 2 — Centrale intelligentie (na voldoende betrouwbare data per onderwerp)

- A01: veilige AI-laag op gedateerde, gevalideerde rapporten; bronverwijzing en datakwaliteit bij iedere conclusie. API-credentials en modelkeuze privé; gebruikskosten, limieten, timeouts, max budget per dag/maand, logging zonder geheimen, opt-in. Geen onbeperkte agentloops. AI leest alleen benodigde geaggregeerde data; geen persoonsgegevens naar model zonder expliciete grondslag. Als data onvoldoende: signaleer en adviseer verificatie, geen schijnzekerheid.
- A02: dagelijkse compacte Morning Briefing in dashboard: gisteren, vergelijkbare periodes, orders, omzet, AOV, nieuwe/terugkerende klanten, spend, betrouwbaar rendement, technische/trackinggezondheid, belangrijke SEO-/prijs-/contentafwijkingen en beslissingen. Per scope. AI mag historische snapshots niet als nieuwe data interpreteren. Wekelijks SEO, concurrenten, content, campagnes en werkvoorraad; maandelijks marge, LTV, GEO, internationale groei, backlinks, actieplan, urenbesparing. Frequenties aanpassen aan quota/bronlatentie.
- A03: Actiecentrum met unieke taken, eigenaar, kanaal, bron, prioriteit, afhankelijkheid, acceptatiecriterium, risiconiveau, mensuren, status, volgende stap, bewijs, besluit en uitkomst. Herhaalde bevindingen dedupliceren, opvolging niet alleen advies genereren. Scorecards transparante meetlat, gewichten, dekking, datum, gemeten versus voorgesteld doel; geen verzonnen 1–100-scores. 'Hoe?' naar concrete uitleg/actie.
- A04: functies binnen één managementorganisatie: data-analist, technische specialist, SEO/GEO, content, SEA, commercie, operationele coördinator; geen losse applicaties per functie. Monitor resultaat en aantal overgenomen werkuren. Gebruik ChatGPT Work/WPVibe/MCP/Dots alleen waar daadwerkelijk beschikbaar en bevoegd, niet veronderstellen dat server-worker of AI onbeperkte tooltoegang heeft.
- A05: financiële scenario's voor FinalVit (o.a. Aizy versus eigen aanpak/uitbesteden) op echte incrementele bijdrage, AOV ex btw, kostprijs, variabele kosten, marge, CAC, herhaalaankopen, uren en licenties; schattingen expliciet labelen. Geen omzet als winst. Aizy-voorstel is geen aangegane verplichting.

### Fase 3 — Gecontroleerde uitvoering

- E01 (FinalVit): één gecontroleerde authentieke story → kennisartikel, doelpagina, FAQ, interne links, vertalingen, nieuwsbrief, video, socials en advertenties. Brand facts/productkennis, Green Pasture-herkomst en Back to Nutrition; eerst rechten, feiten/etiketten en toegestane claims controleren. Geen generieke bulkteksten, angstmarketing of fictieve arts-auteurs. Artsen alleen noemen bij feitelijke betrokkenheid. WPVibe/WordPress-concepten en WPML, menselijke goedkeuring, publicatie, effectmeting, verbetering. Streef 8–12 kwalitatieve contentstukken/maand alleen als relevant; geen verplicht quotum.
- E02: gecontroleerde technische en SEO-wijzigingen, redirectvoorstellen, feeds/merchantissues, social en nieuwsbrieven, advertentievoorstellen; daadwerkelijke writes alleen per goedgekeurde actie. Geen autonome grote campagneoptimalisatie zolang tracking onbetrouwbaar. B2B-afspraken, privacy en gezonde relatie tussen Holomed en resellers respecteren.
- E03: per taak bewijs, before/after, uitvoerder, kosten, rollback en resultaat. Autonomie uitbreiden alleen op expliciete toestemming en bewezen procesbetrouwbaarheid.

## 5. Afzonderlijke werkstroom H — Holomed (B2B en moederorganisatie)

Het is geen uitbreiding van de Aizy-opdracht. Parallel aan FinalVit-werk mag veilige inventarisatie plaatsvinden.

| ID | Werkpakket | Acceptatie / afhankelijkheid |
| --- | --- | --- |
| H01 P1 | B2B-processen en Exact inventariseren | Werkelijke order-, klant-, factuur-, voorraad- en inkoopprocessen; versie/licenties en bron per veld bevestigd, koppelmogelijkheden getest. |
| H02 P1 | Centrale productmaster | [Uitwerking AS-00 t/m AS-09](HOLOMED-ASSORTMENT-ROADMAP.md): zelfstandige identiteit/concepten, varianten, getypeerde kenmerken, leveranciers, kanaalcontent/-aanbod en gecontroleerde publicatie. [Veldmatrix](HOLOMED-ASSORTMENT-FIELD-MATRIX.md), onderzoek en bewijs per fase; geen impliciete live prijs-/voorraadwijziging. |
| H03 P1 | B2B-klanten en orders | Zakelijke relatie, prijsafspraak, orderstatus, aflever-/betaalgegevens, toegang per rol; read-only import eerst, reconciliatie met bron, privacy. |
| H04 P1 | Voorraad en logistiek | Centraal voorraadbeeld, reserveringen, mutaties en verzendstatus; bepalen welk systeem bron van waarheid is; geen dubbele afboeking; testconflict/rollback. |
| H05 P2 | Finance, betalingen en boekhouding | Eerst financiële definities, Exact en Mollie/andere betalingsbronnen valideren; factuur-/betaalstatus, btw, retouren, debiteuren, kosten, marges; geen automatische boeking zonder akkoord. |
| H06 P2 | Geconsolideerd management en uitvoering | B2B en B2C per kanaal, reconciliatie, elimineren interne dubbeltelling waar nodig; echte totalen alleen bij complete dekking, workflows na toestemming. |

## 6. Afzonderlijke werkstroom L — Levertraan.nl, eigen webshop

**Besluit: Shopify verlaten, eigen webshop via AI ontwikkelen.** FinalVit blijft intussen gewoon werken. De centrale portal is niet automatisch de codebase van de nieuwe storefront. Maak de shop als afzonderlijke deploybare omgeving, met afgesproken API-contract voor Holomed. Kies stack, hosting en repository pas na verificatie/besluit; niet alvast technische aannames hardcoderen.

| ID | Werkpakket | Acceptatie / afhankelijkheid |
| --- | --- | --- |
| L01 P1 | Scope, domein, platform, architectuur en repository | Inventariseer bestaande testwerk, huidige domeinstatus, productfocus, NL/EN en internationale behoefte, gewenste MVP; geen Shopify-herstart. Scheid portal, shop, databases en credentials. |
| L02 P1 | Assortiment en storefront | Centrale productmaster/ID-mapping en kanaalspecifieke prijzen, voorraad, content, checkout/klantreis; eigen interface en SEO, testomgeving. |
| L03 P1 | Commerce-integratie | Orders, voorraad, betalingen, verzending, retouren, facturen en klantcontact (Buddiq) via bewezen contracten; idempotente verwerking, auth, retries, audit, privacy. |
| L04 P1 | Eigen meting en SEO | Kanaalspecifieke GA4/GSC/GTM en purchase-tracking, canonicals/hreflang, topical-map-afstemming met FinalVit. Geen blind kopiëren van dezelfde pagina's of historische redirectwaarde splitsen. |
| L05 P2 | Acceptatie en go-live | Werkende testbestelling, betaling, voorraad, fulfilment, beveiliging, snelheid, juridische/consent-check, tracking, SEO en rollback. Alleen na akkoord. |
| L06 P2 | Dagelijkse aansturing | Werkelijke Levertraan-data in dezelfde centrale worker en Actiecentrum, eigen doelen, later passende marketing/automatisering. |

## 7. Bevoegdheden en definitie van klaar

Zelfstandig binnen verleende read-only-toegang: verzamelen, diagnosticeren, analyseren, voorstellen, rapporteren, concepten voorbereiden, werkvoorraad en voortgang bijhouden. Akkoord nodig voor productiepublicatie van gezondheidscontent, productinformatie, belangrijke pagina's, redirects, tracking, checkout, plugin/thema, advertentiebudget en ingrijpende campagnes, financiële verplichtingen, live B2B-/voorraadmutaties, nieuwe verwerking klantgegevens. Gebruik staging/backup/rollback en minimale rechten. Nooit stilzwijgend over een blokkade heen.

Per werkpakket: scope/ID, concrete opdracht, prioriteit, eigenaar/uitvoerder, tool en rechten, afhankelijkheden, acceptatiecriterium, risico, geschatte menselijke tijd, status, bewijs, eerstvolgende stap. Onderzoek, voorbereiding, uitvoering en controle gescheiden. Werkende code is geen bewijs van productiegedrag; testresultaten en werkelijke live verificatie apart. Vermeld ontbrekende toegang en kosten vooraf. Stop bij onveilige of onbetrouwbare data.

Primaire KPI's: commerciële groei, gerealiseerde bijdrage, CAC, LTV, nieuwe/terugkerende klanten, internationale groei, eigen directe Green Pasture-verkoop (marktaandeel alleen bij betrouwbare marktnoemer), data-/procesbetrouwbaarheid, werkelijk bespaarde uren. B2B: orderdoorlooptijd, leverbetrouwbaarheid, voorraadcorrectheid, debiteuren en marge zodra definities/data beschikbaar. Levertraan: MVP- en operationele acceptatie, daarna eigen funnel/omzet/marge. Rankings, AI-vermeldingen, contentvolume en backlinks ondersteunend.

## 8. Eerstvolgende acties en wijzigingslog

1. **T01–T04**: vervolg de [concrete FinalVit-trackingdiagnose en het herstelplan](FINALVIT-TRACKING-AUDIT.md). Rc.11 en de dertien bronnen zijn live bevestigd; read-only onderzoek heeft de eigen MU-plugin en Stape-processingwebhook in kaart gebracht. Eerst daadwerkelijke GTM-/Stape-mapping en rapporten beoordelen, daarna veilige patch, toestemming en end-to-end-tests; geen nieuwe AI-agent-PR of blinde vervanging.
2. **S01**: parallel historische domeinen/URL's en redirects inventariseren, niet wijzigen.
3. **H01 en L01**: afzonderlijke inventarisatie van B2B/Exact en eigen Levertraan-shop, zonder productie-ingrepen.
4. **D01/D02**: huidige dagelijkse synchronisatie behouden en gericht completeren. **D04/T03 (P1, FinalVit)**: dagelijkse omzetactualisatie op het hoofddashboard en Business → Omzet & orders als afzonderlijk werkpakket. Gebruik bestaande WooCommerce-ordercache en dagelijkse worker, met betrouwbare definities voor betaaldatum, bruto/netto, btw, verzending, retouren, valuta en onvolledige brondata. Dag-, maand- en jaarwaarden moeten automatisch vernieuwen, met peildatum, historie en foutstatus; geen optelling van overlappende 28-daagse momentopnames, geen marketingomzet als financiële omzet, geen overschrijving van oudere cijfers zonder gecontroleerde overgang. Status: GEPLAND, nog niet geïmplementeerd. Pas AI activeren voor onderwerpen met voldoende gevalideerde data.
5. Bij iedere volgende sessie: lees AGENTS.md en dit plan, controleer main en open PR's, beoordeel werkelijke live status, hervat het eerstvolgende goedgekeurde werkpakket. Pas bij nieuwe expliciete besluiten dit plan aan. Werkstatus in Actiecentrum/Roadmap en in GitHub op elkaar afstemmen; dit plan is strategisch leidend, de live werkvoorraad blijft operationeel.

Wijzigingslog:
- 2026-12-14: oorspronkelijke masterprompt en Aizy-advies vertaald naar Holomed-brede roadmap; scope expliciet bevestigd (Aizy = FinalVit, Holomed moederorganisatie/B2B, Levertraan eigen AI-shop na verlaten Shopify). Dataverzameling eerste laag live; meetkwaliteit vóór productie-AI. Geen productiewijzigingen in deze documentatieronde.

- 2026-12-15: eerste T01/T02/T03/T04-uitleesbouwlaag voorbereid op aparte PR. Bestaande OAuth en dagelijkse worker hergebruikt: GA4-detailrapporten met verkeersherkomst, e-commerce-events en dekking; gepubliceerde GTM-inventaris; Ads-conversieactie- en categorierapport; conservatieve Woo-betaalde-orderreferentie op verse cache. Analyse zichtbaar in beheerder-logboek en JSON. Geen externe writes of productie-AI. Status GEDEELTELIJK: code en synthetische tests; nog niet live gevalideerd. Volgende stap na gecontroleerde merge/deployment: nieuwe dagelijkse ronde, rapporten en concrete afwijkingen beoordelen. Runtime browser/consent/Stape-serverdiagnose, individuele transactiereconciliatie en netto-omzet/marge/refunds blijven open. S01/H01/L01 blijven afzonderlijke werkstromen.

- 2026-12-15: gebruiker bevestigt brede, compacte ontwerpen voor Dagelijkse data en Tracking & Analytics. Beide werkruimtes worden geïntegreerd in de bestaande navigatie, licht/donker, responsive; accordeons en echte bronstatussen, niet de illustratieve voorbeeldwaarden. Dagelijkse actualisatie van omzetcijfers op het hoofddashboard expliciet geparkeerd als D04/T03; dit is niet onderdeel van deze UI-release. Toekomstige operationele pagina's volgen dezelfde werkruimte-opmaak.

- 2026-12-15: rc.11 live bevestigd door gebruiker, ronde #159 met dertien succesvol opgehaalde FinalVit-bronnen. Via WPVibe read-only concrete oorzaken/risico's in eigen MU-plugin gtm-finalvit.php vastgesteld: click-only add_to_cart, purchase-marker vóór bewezen levering, ordertotaal als eventwaarde, naast Stape processing-webhook. Zie [FINALVIT-TRACKING-AUDIT.md](FINALVIT-TRACKING-AUDIT.md) voor feiten, beperkingen en herstelvolgorde. Eerst de echte GTM-/servermapping controleren; geen live wijzigingen. D04/T03 blijft gepland.

- 2026-12-15: gebruiker leverde rapporten van ronde #159 en marketingexport (niet in GitHub opgeslagen). T01–T04 vervolg: GTM webversie 22 heeft een actieve GA4 view_item-tag zonder zichtbare e-commerce-parametermapping en het GA4-eventrapport toont eventwaarde nul. De Ads-audit onderscheidt primaire webconversie en secundaire GA4-import; geen bewijs van dubbele unieke orders of verkeerd bieddoel zonder actie- en campagnedetail. Dagvergelijking toont afwijkingen in beide richtingen. Rc.12 PR: exacte numerieke transactie-ID-vergelijking in geheugen van worker, alleen aantallen exporteren, statische GTM-waarschuwing; geen configuratiewrites. Eerst CI/deployment en echte uitkomst beoordelen. Daarna gericht GTM view_item en browser/server purchase/consent repareren na afzonderlijk akkoord. D04/T03 blijft gepland.

- 2026-12-15: eerste T01-broncorrectie live. GTM-webcontainer GTM-NSN5NXMR versie 23 gepubliceerd na expliciet akkoord eigenaar en Preview-bewijs (view_item met productinformatie en waarde naar data.finalvit.com/g/collect). Uitsluitend tag 18, drie bestaande DLV-mappings toegevoegd; rollback versie 22. GA4-ontvangst/serververwerking nog te verifiëren. Dagelijkse vervolgcontrole gedurende 14 dagen ingesteld in ChatGPT, naast bestaande Holomed-worker. Geen nieuwe dashboardrelease, geen wijzigingen aan aankoopmeting/Ads/consent. Vervolg: Stape-servermapping, winkelwagen en aankoop daadwerkelijk herstellen waar nodig, met zo weinig mogelijk handwerk en zonder verder diagnosebouwen tenzij noodzakelijk. Zie [FINALVIT-TRACKING-AUDIT.md](FINALVIT-TRACKING-AUDIT.md).

- 2026-12-15: T01/T02 servercontainer read-only geaudit via TinyFish; GTM-W73WDH29 live v5, schone werkruimte, één GA4-client, GA4- en Meta-CAPI-tags op All Events, geen passende webhookclient/expliciete mappings/transformaties. Via WPVibe bevestigd dat processing-webhook naar root data.finalvit.com post (helper voegt geen pad toe). Directe webhookaflevering nog niet bewezen. Volgende bronstap: server Preview voor bestaande route, consent/deduplicatie controleren, geïsoleerde en beveiligde Data Client met passende pad/mapping voorbereiden zonder bestaande algemene tags mee te laten vuren; pas na geteste idempotentie en expliciet akkoord live activeren. Geen tweede Ads-conversie toevoegen zolang bestaande browserroute niet is gevalideerd. Zie [FINALVIT-TRACKING-AUDIT.md](FINALVIT-TRACKING-AUDIT.md). Geen nieuwe dashboardrelease, geen productiewijzigingen.

- 2026-12-15: Stape-login via bestaande browserverbinding succesvol. Hosting Running, custom domain Ready en healthchecks geslaagd; Preview start opnieuw zonder configuratiewijziging (oorzaak eerdere fout onbekend). T01 productweergave end-to-end via bestaande server v5 gecontroleerd: GA4-client ontvangt juiste productvelden, uitgaande GA4 204 en Meta 200. Rapportontvangst/nacontrole en consent/dedup blijven open; geen eid in bekeken inkomend verzoek, consentstatus niet ingesteld in bestaande testsessie. Volgende: gecontroleerde consent en Meta event_id testen, daarna geïsoleerde Woo-webhookclient voorbereiden. Geen live wijzigingen of dashboardrelease. Zie [FINALVIT-TRACKING-AUDIT.md](FINALVIT-TRACKING-AUDIT.md).

- 2026-12-16: T01/T02 consent/dedup vervolg. Web v23, werkruimte 24: aankoopontdubbeling daadwerkelijk als concept opgeslagen (exact twee tagwijzigingen; Meta Purchase Event ID en GA4 purchase event_id dezelfde bestaande Woo-transactie-ID). Niet gepubliceerd of runtime getest. Stape Preview startfout opnieuw, consent denied/granted niet aantoonbaar. Complianz Premium actief; werkelijke CMP→Google/server consent-bridge en expliciete Meta-guard eerst controleren/herstellen. Stape Unique Event ID sjabloon niet gevonden via browserpoging (officiële repository wel beschikbaar; juiste variabelengalerij/import controleren). Volgende: test consent en veilige servermapping, daarna product-event-ID en validatie van aankoopconcept, pas na akkoord live. Geen nieuwe dashboardrelease. Details in [FINALVIT-TRACKING-AUDIT.md](FINALVIT-TRACKING-AUDIT.md).

- 2026-12-16: T01/T02 vervolg: web GTM v23 / workspace 24 exact vier conceptitems (purchase event_id x2, officieel Complianz-template, consent-init-tag); browser Meta additional checks poging niet opgeslagen. Server v5 / workspace 6 exact drie conceptitems (x-ga-gcs Event Data, marketing storage trigger, Meta CAPI trigger aangepast), GA4 ongemoeid. Geen publicatie of runtime-consentbewijs. WordPress theme-edit beveiliging gerespecteerd. Voorstel: één native Complianz-loader en Stape als bestemming behouden; standaard Google scriptloader i.p.v. first-party proxy, expliciet eigenaarakkoord en gecontroleerde test/rollback noodzakelijk. Zie [FINALVIT-TRACKING-AUDIT.md](FINALVIT-TRACKING-AUDIT.md). Geen nieuwe dashboardrelease.


- 2026-12-16: eigenaar geeft akkoord D04/T03 als parallelle bouwstroom naast geparkeerde trackingconcepten. Rc.13 bouwlaag: WooCommerce betaalde orderbedragen op betaaldatum, geregistreerde retouren, valuta en originele btw/verzend-/kortingscomponenten; schema-5 cache, dagelijkse archivering en nieuwe native overzichtssectie Dashboard/Business. Bestaande historische reeksen niet overschrijven. Status GEDEELTELIJK (code en CI, nog geen live bewijs); na gecontroleerde deployment schemaopbouw en vergelijking met werkelijke Woo-orders/retouren verifiëren. Boekhoudkundige netto-omzet, refundkasstroom, Mollie, marge en volledige reconciliatie blijven open. Geen GTM/Stape/WP-writes. Volgend parallel werkpakket na verificatie: H02 centrale productmaster voorbereiden met H01 broninventarisatie.


- 2026-12-16: D04/T03 verduidelijkt door eigenaar: automatische dagelijkse actualisatie moet in bestaande commerciële schermen doorwerken, niet alleen in extra overzicht. Rc.14 sluit dashboard-KPI, maand-/jaargrafieken, jaarringen, kanaaloverzicht, Finance en Bestellingen-dagomzet op één Woo-cache aan; oude reeks/doelen blijven als expliciete historische bron, geen vermenging. Bestaande cron/worker behouden; gedeelde cache wordt in zichtbare portal opnieuw gelezen. Status GEDEELTELIJK tot deployment en aantoonbare automatische ronde met dezelfde werkelijke waarden over schermen. Geen nieuwe trackingwijziging.

- 2026-12-16 · D04/T03 · Eigenaar bevestigt rc.14 live na PR #27. Automatische ronde en vergelijking over schermen nog open. Startprompt en parallelle werkvolgorde hierboven vastgelegd.

### 2026-12-16 · H02/H01 · FinalVit · gedeeltelijk

Alleen-lezen WP-CLI op productie, gepubliceerde records. Tel per posttype unieke post-ID’s met niet-lege metadata. Vergelijk SKU en GTIN afzonderlijk over verschillende WPML-trid’s, zodat normale vertalingen geen conflict opleveren. De GSC-momentopname van 10 december is geen artikelregister.

| Veld | Producten (208) | Varianten (16) | Bron en voorgesteld beheer |
|---|---:|---:|---|
| ID / post_parent | 208 | 16 | Woo beheert kanaal-ID en variantrelatie. Bewaar beide ID’s per kanaal. |
| _sku | 198 | 16 | Woo nu, Holomed na vergelijking met Exact |
| _global_unique_id | 192 | 16 | Woo nu, Holomed per verpakking na validatie. Bewaar voorloopnullen. |
| _price | 208 | 16 | FinalVit per verkoopbare eenheid, ouderprijs niet overnemen |
| _stock | 202 | 16 | Woo-waarneming, fysiek voorraadbeheer nog onbekend |
| _stock_status | 208 | 16 | FinalVit beschikbaarheid, geen aantal |

WPML beheert taal en vertaalgroep. 98 productgroepen met GTIN hebben 94 verschillende waarden. Alle acht variantgroepen hebben samen acht verschillende GTIN’s en acht SKU’s. Eén product heeft _alg_ean. Controleer dit apart. Ontbrekende codes op ouders eerst toetsen aan producttype.

| Artikel | EN-ID | NL in dezelfde groep | NL in andere groep | Beide NL-prijzen |
|---|---:|---:|---:|---:|
| Houtskool flosdraad | 11706 | 18310 | 18291 | 6,25 |
| Spearmint flosdraad | 11721 | 18296 | 18308 | 6,25 |
| Pepermunt tandpasta | 11708 | 18299 | 18534 | 14,95 |
| Tea Tree tandpasta | 11725 | 18576 | 18529 | 14,95 |

Vier conflicten op zowel SKU als GTIN. Alle acht NL-records zonder product_visibility-term bij deze controle. Publieke vindbaarheid niet bewezen. Blokkeer automatische samenvoeging bij deze conflicten als ontwerpregel. Controleer orderverwijzingen, voorraadbeheer, canonieke URL en verkeer per ID vóór een besluit. Geen winkelwijziging. Exact-versie, artikelnummer, eenheid, voorraadlocatie en eigenaar nog via alleen-lezen veldbeschrijving vaststellen. Andere kanalen niet gemeten. D04/T03 blijft open voor de geplande ronde van 17 december.

#### H02 · Vervolgcontrole 16 december 2026

Per NL-ID staan hieronder het aantal unieke orderverwijzingen en de Woo-voorraad. Alleen _product_id op orderregels, alle gevonden orders in verwerking of afgerond volgens wc_order_stats. Geen uitspraak over netto verkochte aantallen. Alle twaalf records hebben voorraadbeheer aan en status instock.

| Artikel | NL met EN-koppeling · ID / orders / voorraad | NL los · ID / orders / voorraad | EN-voorraad |
|---|---|---|---:|
| Houtskool | 18310 / 1 / 17 | 18291 / 0 / 18 | 17 |
| Spearmint | 18296 / 2 / 7 | 18308 / 1 / 8 | 7 |
| Pepermunt | 18299 / 1 / 16 | 18534 / 0 / 17 | 16 |
| Tea Tree | 18576 / 1 / 11 | 18529 / 1 / 11 | 11 |

Alle acht NL-URL’s leverden afzonderlijk HTML met eigen post-ID en eigen canonical. Alleen de vier gekoppelde pagina’s verwijzen via hreflang naar EN. Yoast-index voor 18310 wees naar EN, de live canonical naar NL. Geen bewijs van indexering of bezoekersaantallen. De vier losse groepen bevatten alleen een NL-product.

Voorstel voor Holomed: per verkoopbare eenheid één stabiele interne sleutel. Leg per kanaal de combinatie van product-ID en eventuele variant-ID vast als verwijzing, met taal en rol. Gebruik de gekoppelde NL-ID’s als kandidaten voor de primaire pagina. Behoud losse ID’s als historische verwijzingen na bevestiging. Tel voorraad nooit over vertalingen of duplicaten op. Behoud de originele orderregels en tel elke orderregel slechts eenmaal. Controleer fysieke voorraad, voorraadmutaties, Search Console per URL en interne links voor een besluit. Geen redirects, voorraadcorrecties of wijzigingen in Woo uitgevoerd.

- 2026-12-17 · D04/T03 · FinalVit only: production read-only reconciliation identified repeated payment-reference groups being excluded entirely. Identical financial copies should count once; conflicting groups remain flagged. Historical complete snapshot years should be visible beside current Woo series, explicitly different definition. No raw live figures committed. Mollie reconciliation deferred. Shopping staging work parked pending feed/visual verification; no live shop edits. Holomed wholesale/Exact and Levertraan parked at owner request. rc.15 proposed; CI and deployment/live checks pending.

- 2026-12-17 · D04/T03 · PR #30 gemerged; validate/auth/browser CI geslaagd. Eigenaar toont rc.15 live, historische lijnen volledig zichtbaar, automatische WooCommerce-run 05:00 success. Woo read-only dagcontrole 16 en 17 december sluit aan op dashboard bij gelijke peildatum. Persoonlijke opslagmelding, bekende-deel-status en volledige reconciliatie nog open. T01–T04 hervat; directe browserverbinding niet beschikbaar. Geen live wijzigingen of raw productiegegevens in repo.

### 2026-12-21 · FinalVit D04/T03 en A03

Productie rc.15. Automatisch #1014 en #1242 om 05.00 uur alle 13 bronnen bijgewerkt. #1466 om 05.00 uur 12/13, Woo-fout zonder historische foutcode. Peildatum bleef 20 december 05.00 uur. Handmatige #1529 om 10.15 uur Woo hersteld. Dashboard vandaag en gisteren sluit aan op Woo per betaaldatum. GA4-landen ontbraken in deze ronde, reguliere GA4 en e-commerce wel opgehaald. #1531 aangevraagd voor hercontrole. Geen bewijs voor een specifieke oorzaak van de oorspronkelijke fout. Geen trackinginstellingen gewijzigd.

rc.16 in ontwikkeling. Eén extra leespoging per Woo-ronde bij geselecteerde tijdelijke fouten, vaste foutcategorie in het logboek en één dynamische melding in Actiecentrum voor FinalVit en Alle. Geen persistente taak of automatische commerciële actie. Controleer CI, merge, Cloud86-uitrol door eigenaar en daarna automatische ronde met peildatum, dagbedragen, foutstatus en verdwijnen van de melding. Volledige jaarreconciliatie en Mollie blijven open.


### 2026-12-22 · H02 · Centrale catalogus, rc.17 (bouwvoorstel)

Eigenaar keurt gefaseerd bouwen en zichtbaar volgen per release goed; H02 hervat naast bestaande trackingwerkstroom. Exact blijft geparkeerd. Alleen-lezen broncontrole op FinalVit: 208 gepubliceerde productrecords (102 EN, 106 NL) en 16 variantrecords (8 EN, 8 NL). Alle 208 parent-ID/taal/vertaalgroepcombinaties komen overeen met de bestaande GSC-catalogus; 106 bronvertaalgroepen. Vier eerder gemelde SKU/GTIN-conflicten blijven apart voor controle, zonder automatische samenvoeging. ACF-velden voor gebruik, ingrediënten/allergenen, FAQ, verpakkingseenheden, staffelkorting, feedcontent en SEO behouden waar beschikbaar; uitgesloten technische metavelden worden als veldnamen geïnventariseerd, niet als broninhoud. Geen Woo-write.

Rc.17: additive private management-DB catalogus, read-only batchimport, rustig native Assortiment-scherm, echte bronrecords, snelle kanaalselectie inclusief Amazon-landen en kandidaatmarkten, vertaalbehoefte zichtbaar, geen publicatie. Fysieke voorraad niet afleiden van Woo. Status: bouwvoorstel; CI, merge, deployment, daadwerkelijke import en reconciliatie nog open. Eerstvolgende na release: import uitvoeren, aantallen/varianten/afbeeldingen/metadata vergelijken, conflicten reviewen. Rc.18 beoogd: centrale bewerkbare productvelden en vertaalconcepten, bestaande WPML-versies intact; expliciete bron- en taalversies, AI-connector met budget/goedkeuring, kanaalafwijkingen en verouderingsstatus. Daarna lokale voorraad en reservering, prijs- en bulkbewerking, gecontroleerde bol/Amazon-connectors. Geen externe publicatie, merktoelating of voorraadkoppeling veronderstellen.


### 2026-12-22 · H02 / Design System · rc.18 Glass & Motion

Rc.17 PR #35 gemerged (commit 8bce753171c9be920d43674104206a52e0535995; validate/auth/browser CI geslaagd, run 51036547825). Eigenaar meldt import gestart; voltooiing/aantallen nog niet onafhankelijk bevestigd. Eigenaar keurt afzonderlijke visuele tussenrelease goed: geanimeerde login met eigen logo en kleurvlakken, glassy donker hoofdmenu met vloeiende groei/krimp, rustige rapportage- en productwerkruimte. Rc.18 wijzigt geen catalogus, voorraad, WooCommerce, authenticatiecontract of dagelijkse worker. Uitrol pas na afronden van de huidige import en geslaagde CI. De eerder beoogde rc.18 productredactie/vertalingen schuift naar de eerstvolgende functionele release (beoogd rc.19), met dezelfde scope; latere versienummers worden dienovereenkomstig aangepast. Exact blijft geparkeerd. Live controle en importreconciliatie open.


### 2026-12-22 · Design System / H02 · rc.19 Holomed first

Rc.18 PR #36 gemerged (d3058e0509efcd6b2b95057d4e35ee988fada8e9; validate/auth/browser geslaagd, run 51048176095); eigenaar heeft vormgeving live gezien en keurt verdere verfijning en kanaalhiërarchie goed. Holomed is de organisatie en standaarddashboard (intern all), niet het groothandelskanaal. Daaronder eigen websites, marktplaatsen, groothandel/B2B en eventueel overig. Bestaande kanaal-ID holomed blijft groothandel; geen bestaande scope- of datamigratie. Default bij nieuwe portalvisit en Home; bewuste kanaalkeuze en deeplinks behouden. Kanaaloverzicht op organisatiedashboard; nog niet aangesloten marktplaatsen expliciet voorbereiding. Gebruik aangeleverde logo-holomed.svg (paden behouden, viewBox bijgesneden; compact embleem), transparant inklaplipje, geen zoekknop links, geen verticale submenugeleiders, één accent bij actief item, glas-hover en soepele korte submenuanimatie. Catalogusgroepering aangepast zonder import- of opslaglogica te wijzigen. Geregistreerde marktplaatsen en kandidaatbestemmingen blijven apart tot de connector de stabiele mapping bepaalt. Voorheen beoogde rc.19 productredactie/AI-vertalingen wordt rc.20. CI en deployment/live test nog open; geen importvoltooiing verondersteld. Exact blijft geparkeerd.


### 2026-12-22 · H02/H03 · rc.20 voorbereiding: snelle voorraadcorrectie

Rc.19 PR #37 gemerged (d75835e79d6c6f325575c91d42916eafaedc3050; validate/auth/browser geslaagd, run 51053081322). Eigenaar vraagt expliciet snelle eenvoudige voorraadcorrectie in rc.20, naast bestaande scope productredactie en AI-vertalingen. Klein potlood naast voorraadgetal in productlijst én artikel/variantdetails; directe compacte bewerking, bevestigen met vinkje/Enter, annuleren zonder opslag. Bij varianten uitsluitend eigen artikelhoeveelheden wijzigen; totaal afgeleid wanneer alle aantallen bekend zijn. Leeg = onbekend, 0 = geen voorraad. Bestaand admin-only lokaal voorraadendpoint, geen wijzigingen aan Woo/Exact/marketplaces en geen automatische voorraadpublicatie. Voorraadmutaties, reserveringen, uitgebreid logboek en rollen volgen later. Rc.20 ontwikkelvoorstel blijft open voor productredactie/vertalingen en volledige tests; geen productievoorraad aangepast of release uitgerold.


### 2026-12-22 · H02 · rc.20 centrale content en vertaalbeheer

PR #38 voorraadconcept eerste CI geslaagd (51056498650, 53a7ad92bcf9955330f81bf9399eb22c992101da). Uitgebreid met producttitel, korte/lange beschrijving, ingrediënten, gebruik, allergenen, dieet, disclaimer, SEO-velden per taal; originele Woo-records inclusief complexe velden en afbeeldingsreferenties blijven apart. Centrale taalversies plus kanaalafwijkingen voor geselecteerde kanalen, afgeleide taalbehoeften, bronhash/verouderingssignaal, concept/expliciete menselijke goedkeuring, versiehistorie en conflictcontrole. Geen live publicatie, HTML-opmaakbewerking of afbeeldingupload. Opt-in OpenAI Responses-voorstel op aanvraag; server-side sleutel/model en dag-/maand-aanvraaglimieten vereist, geen automatische AI-aanroepen of vervanging van goedgekeurde tekst. Geen aangetoonde actieve portal-AI-configuratie; mocktests en configuratie/live-verificatie open. Automatische vertaalwachtrij, beeldbeheer, gestructureerde FAQ/ingrediëntentabellen, volledige voorraadreservering en externe synchronisatie volgende stappen. Exact blijft geparkeerd.


### 2026-12-22 · H03/H02 · rc.21 Holomed centraal, voorraadregels en Exact-bestandsimport

Rc.20 PR #38 gemerged (9357d2fffe84e561673e7ec74f5c602bc20a0aff; validate/auth/browser geslaagd, run 51058553097). Live uitrol en echte import nog niet onafhankelijk bevestigd. Eigenaar keurt verwijderen globale werkruimte, per-scherm kanaalcontext en centrale voorraad met ∞-overerving, lokale maxima en waarschuwingen goed. Rc.21: grotere voorraadeditor en hover, aparte Voorraad & Logistiek met dezelfde productdata, per-artikel regels en bron/peildatum/historie, berekende alerts in Actiecentrum, Excel/CSV-voorraadimport met expliciete kolommen, peildatum, unieke artikelkoppeling en verschillenbevestiging. Groepsmaximum voorlopig bovengrens per kanaal; geen gezamenlijke reservering of vrij-verkoopbare voorraad afleiden zonder gevalideerde orderreserveringen. Bestaande waarden niet als gevalideerde Exact-voorraad behandelen. Wekelijks importeren is vooralsnog handmatig, geen achtergrondtaak of directe Exact-connectie. Geen automatisch extern publiceren. Eerste echte Exact-export, eenheden/magazijnkeuze, dekking en reconciliatie blijven open. CI/deployment/live-verificatie open. Volgende stap: echte export controleren, daarna orderreserveringen en marketplaceconnectoren. Productdata en tracking ongemoeid.


### 2026-12-22 · H03/H02 · rc.22 Exact mapping and retained media/SEO scope

Rc.21 PR #39 gemerged (e57598ef0431348e03fccca7e2bdcf561163be06; validate/auth/browser geslaagd, run 51070692088). Eigenaar leverde een echte Voorraadposities-export aan. Rapport heeft preambule, peildatum, kolomkoppen, financiële voettekst, uitsluitend positieve actieve regels en een afwijkende voorraadeenheid. Geen EAN; codes verschillen van webshop-SKU's. Niet alle Exact-artikelen horen in het online assortiment; groothandel-only is niet automatisch oud. Eerst blijvende artikelmapping (product/variant-ID, suggesties, handmatige bevestiging, negeren, corrigeren, historie) apart van voorraadimport. Geen nieuwe producten of voorraadschrijfactie bij mapping. Wekelijks bestand door Willem via bestaande beheerrechten (live verifiëren), herkende kolommen/peildatum, verschillen en expliciete bevestiging. Niet-gematchte, gewijzigde of ontbrekende regels niet automatisch wijzigen; ontbrekend is niet nul. Live export en persoonsgegevens niet in Git. Eerste echte mapping en voorraadimport nog open. Oorspronkelijke rc.22-scope ongewijzigd: hoofdbeeld website, extra slider/galerij in volgorde, variantbeelden en optionele variantgalerij, kanaal- en taalafwijkingen, Google-beeld optioneel met fallback op effectief websitebeeld per variant/product, alt-teksten, WebP, bestandsnamen, SEO en Shopping-velden per taal/website. Mapping is eerste afzonderlijk testbare mijlpaal van rc.22; beeld/SEO volgt in een volgende rc.22-increment. Geen externe publicatie, geen automatische vertaalwachtrij. CI en productie-uitrol apart.


### 2026-12-22 · H03/H02 · rc.22 Exact gereed, rc.23 beelden & SEO

Rc.22 PR #40 gemerged (aa84d56ba63e6e23cb6adc0b2a0d7ad6a58c38ce; validate/auth/browser geslaagd, run 51077464095). Productie-uitrol, Willems daadwerkelijke beheerrechten en de eerste mapping/import nog niet bevestigd. Volgende software-increment rc.23 voert resterende rc.22-scope uit: Afbeeldingen en SEO & Shopping producttabbladen; centrale hoofdafbeelding, extra galerij/slider in volgorde, variantbeelden en variantgalerijen, keuze per geselecteerd kanaal en taal, expliciete Google-afwijking of fallback naar effectief websitebeeld. Alleen-lezen WPVibe controle: bestaande Google-velden zijn WP-bijlage-ID's; underscore ACF-velden bevatten veldreferenties en zijn geen inhoud. Onopgeloste bron-ID's zichtbaar, expliciete vaste-host bronlookup; toegang vanuit Cloud86 nog niet bewezen. Nieuwe JPEG/PNG/WebP-uploads lokaal optimaliseren naar WebP met voorgestelde naam, geauthenticeerde DB-opslag; geen automatische batchconversie van bestaande bronbestanden. Alt per taal/kanaal, SEO-titel/meta in bestaand tekstbeheer, aanvullende zoekwoorden/slug/Shopping per taal/kanaal en variant Shopping. Concepten, versiehistorie, geen externe publicatie. Uitgebreide AI-vertaling extra velden, bulkoptimalisatie en productievalidatie blijven open. CI/deployment apart.


### 2026-12-22 · H02/H03 · rc.24 Assortiment UX

Rc.23 PR #41 gemerged (43ccbcfb50342dbe3e7d74beaf98234b5ce50dd6, checks 51080328453 geslaagd). Eigenaar toont rc.23 live: Voorraad & Logistiek/Assortiment dubbel, mappingknop te klein, ontbrekende Exact-import, grote afgesneden previews en verborgen varianten. Richting: één Assortiment-werkruimte, voorraadkolom/bronstatus, herkenbare Exact-mapping en import boven lijst; oud inventory-deeplink en alerts behouden via Assortiment. Eerste echte mapping en voorraadimport nog niet uitgevoerd door ons; onbekend blijft onbekend. Beeldbeheer: compacte vierkante fotovakken met directe selectie, upload/drop, verwijderen uit positie (geen bestand wissen), sortering, variantbeelden en sliders direct zichtbaar, kanaal/taal behouden. Variantverwijdering volgt hoofdproduct, centraal verwijderen maskeert bronkeuze, Google volgt effectief variantwebsitebeeld tenzij variantkeuze; identiek geïmporteerd Google/hoofdbeeld geldt als gekoppeld. Bronlookup alleen voor ontbrekende bijlage-ID's, eenmaal per sessie/product. Live FinalVit-read-only controle product 10726: hoofdbeeld en variantbeelden aanwezig, productgalerij leeg; geen ontbrekende galerie-inhoud verzinnen. Productdata/voorraad/feeds niet extern wijzigen. Test, merge en Cloud86-uitrol apart; productmapping, beelddekking en echte import nog verifiëren.


### 2026-12-22 · H03 · rc.25 snelle Exact-mapping

Rc.24 PR #42 gemerged (974403662864e71b79b9c6ec9784831ebfd34f59; validate/auth/browser geslaagd, run 51086480095); eigenaar reageert positief op de nieuwe interface. Verzoek: voorstel vooraf geselecteerd, oranje bij voorstel, groen pas na opgeslagen vinkje, rood bij geen passende match, opnieuw koppelen mogelijk. Lokale conservatieve vergelijking artikelcode/naam/variant/maat met uitsluiting van bezette doelen, ongeschikte eenheden en onduidelijke dubbele suggesties. Grijs voor negeren. Één expliciete bevestiging per regel via bestaand admin- en revisiebeveiligd mapping-endpoint; geen tweede opslaanknop. Bewuste keuze blijft mogelijk. Geen automatische voorraadwijziging, betaalde AI of externe writes; eerste echte mapping/import en productiedekking nog verifiëren. Cloud86-uitrol apart.


### 2026-12-23 · H03 · rc.26 nieuwe Exact-export en voorbereid dossier

Rc.25 PR #43 gemerged (128fb271e2f3c4d89d82dd316b7c35a92da7449e; checks 51089210716 geslaagd). Nieuwe bron: 124 regels, drie kolommen met huidige vrije voorraad. Vergelijking actuele FinalVit: 71 sterke voorstellen, 20 te controleren, 33 buiten online selectie (niet bewezen overbodig voor B2B). 91-regelse selectie en volledig controledossier geleverd, niet in Git. 123/124 broncodes hebben eenheid stuk in eerdere export; ontbrekende eenheid expliciet bevestigen, bekende afwijkende eenheid blokkeren. Dossier via beheerinterface inlezen, voorstellen gekoppeld op code/omschrijving en huidige bron-ID/SKU/EAN; geen automatische mapping/uitsluiting. Afzonderlijke vrije-voorraadmomentopname en historie; fysieke voorraad/limieten/reserveringen ongewijzigd; niets extern gepubliceerd. Willem kan na eerste bevestigingen de wekelijkse export verwerken. Productie-uitrol, daadwerkelijke mapping en eerste import nog open; geen live voorraadwijziging door code-release.

Laatste ingelezen artikelbestand standaard zichtbaar; historische records en beslissingen bewaard. Expliciete omkeerbare batch-uitsluiting voor niet-gekoppelde dossierregels buiten online selectie, alleen na B2B-controle door gebruiker.

### 2026-12-23 · H03 · rc.27 WooCommerce als basis
Besluit: oorspronkelijke drie-koloms Exact-export wekelijks gebruiken. Standaard één regel per actieve WooCommerce-eenheid, ook zonder match. Historische Exact-regels alleen via beheer. Geen verwijdering van historie of B2B-gegevens. Controle op ontbrekende codes, bewaarde koppelingen en aparte vrije voorraad. Na CI en merge: Cloud86-uitrol door eigenaar, originele export registreren, dossier controleren, koppelingen bevestigen en wekelijkse preview vergelijken. Import en productiecontrole staan open.

Afstemming vervolgchat: directe herkoppeling in de Woo-regel via één atomaire, revisiegecontroleerde mapping_save met oude ontkoppeling en nieuwe koppeling samen. Bij fout blijft oude koppeling intact. Geen wijziging van fysieke voorraad of externe systemen; eerdere vrije-voorraadwaarneming vervalt bij daadwerkelijke herkoppeling conform rc.26. Niet-gekoppelde Exact-regels worden in de wekelijkse preview meegeteld maar niet standaard getoond. Test ook Woo-standaardweergave en mislukte/herhaalde bevestiging. Eerste echte mapping/import nog open.


### 2026-12-23 · H03 · rc.28 importvoorbeeld eerst

Rc.27 PR #46 gemerged (55d5231a512381eb618c8fbd80968619d49c9521, checks 51315700067 geslaagd). Eigenaar toont herkende Holomed.xlsx maar onduidelijke technische velden en grijze importknop. Nieuwe workflow: Excel selecteren, automatisch server-voorbeeld met actuele en voorgestelde waarden, verschillen/statusaantallen, regels aan/uit met directe herberekening, één expliciete OK met aantal. Geavanceerde instellingen ingeklapt; ontbrekende peildatum duidelijk vragen. Bij nul gereed duidelijk uitleggen en mapping openen met hetzelfde bestand, terug naar vernieuwd voorbeeld zonder opnieuw uploaden. Geen automatische artikelregistratie, bevestiging of voorraadwijziging. Bestaande servercontroles en onderscheid vrije/fysieke voorraad behouden. CI en productie-uitrol apart; echte eerste mapping/import nog open.


### 2026-12-23 · H03 · rc.29 begeleide import vanuit website

Rc.28 PR #47 gemerged (5866782b486511e84700e41eb809f5fbd594eaae; checks 51318191837 geslaagd); eigenaar toont rc.28 live met Holomed.xlsx 124 regels en 0 gereed, vindt uitleg/losse mapping te technisch. Nieuwe normale import begint bij herkenbare FinalVit-artikelen/varianten met foto, laatst opgehaalde websitevoorraad en peildatum, Holomed (zelfde voorraadsoort) en Excel naast elkaar. Directe oranje voorstellen in dezelfde regel, Klopt of ander artikel kiezen; ontbrekende eenheid expliciet stuks bevestigen; rood geen match, groen opgeslagen en geschikt. Brondata uit lokale catalogus, geen live websitevoorraadclaim of opgetelde taalvarianten. Read-only vergelijking vóór registratie, gekozen koppeling in één transactie, andere bronregels niet wijzigen, optioneel bestaand controledossier in hetzelfde scherm. Alleen definitief bevestigde gereedregels importeren, bestaande mappingbeheer behouden. Werkelijke eerste import en visuele productiecontrole nog open; Cloud86-uitrol eigenaar.

Laatste bestandselectie pas vastleggen na expliciete rijbevestiging. Bij concept-herkoppeling de oude voorraadregel niet ongemerkt importeren; eindknop alleen bij zichtbare en gereedstaande regels.


### 2026-12-23 · rc.31 · Persoonlijke notificaties

Rc.29 PR #48 gemerged (8485d3772ba16fe178ca86967e42cb3bf320dabf; checks 51339174527 geslaagd). Willem is volgens eigenaar bezig met artikelkoppelingen. Verzoek: per gebruiker kunnen kiezen welke meldingen gewenst zijn. Eerste versie: bel rechtsboven, eigen opt-in per type, gelezenstatus per gebruiker, overzicht keuzes in Gebruikers (beheerder). Bestaande voorraadgrenzen, afgeronde Exact-import en te oude/ontbrekende voorraadpeildatum als echte bronnen. Geen meldingen zonder opt-in, geen e-mail/push, geen wijzigingen aan mapping of voorraad, geen nieuwe hoofdmenu-ingang. Controleren bij geopend zichtbaar portaal, pauze tijdens andere dialoog; geen continue achtergrondagent. Nieuwe bestellingen, koppelingstoringen en AI/Actiecentrum-signalen volgen na broncontrole. Uitrol pas nadat Willem zijn actieve koppelsessie heeft afgerond.

Afstemming parallelle productinformatie-werkstroom: rc.30 is inmiddels gemerged via #49 (d00189c34f798f934b31d2023f7fdba0f9916b60). Notificaties bouwen daarop voort als rc.31, met behoud van kanaalvrijgavecontrole. Geen live-uitrol uitgevoerd.


### 2026-12-23 · rc.32 · Exact-hoofdgetal en bestelgeluid

Rc.31 gemerged (#50, 7b51a3ff0bc1cd5849d01e5304bbc3f31c830ac8). Eigenaar akkoord met prominent Exact vrije voorraadgetal en vraagt persoonlijke bestelnotificatie met kassageluid en minuutcontrole. Alleen geldige vrije voorraad als hoofdgetal; fysiek apart, onvolledige varianttotalen niet optellen, bestaande kanaallimieten en voorraadregels ongewijzigd. Nieuwe betaalde FinalVit-bestellingen (processing/completed + betaalmoment), persoonlijke opt-in, stil/kassa/bel/subtiel, volume, testgeluid, eenmalige geluidsclaim per gebruiker. Eén gedeelde read-only Woo scan per minuut, minimale velden, overlap en deduplicatie, onvolledige scan schuift peildatum niet op. Browsercontrole bij open portaal, afzonderlijke CLI-minuuttaak voorbereid voor gesloten portaal; hostingtaak en echte geluidstest nog uitvoeren. Geen externe writes, geen AI of wijzigingen in voorraad/mapping. Andere kanalen later.

### 2026-12-23 · Besluit werkvolgorde

De [zeven prioriteiten](#bindende-prioriteiten-vanaf-23-december-2026) sturen alle vervolgsessies. AGENTS.md verwijst naar dezelfde afspraak. Geen wijziging aan software of productie.


### 2026-12-23 · H03 / notificaties · rc.33 dagelijkse import en kassageluid

**Aanleiding en onderzoek.** Eigenaar ervaart Exact-artikelmapping, controledossier en dropdowns als onbegrijpelijk voor collega's; verwacht een echte oude kassa. Actuele main en bestaande backend/CI gelezen; rc.32 live alleen-lezen gezien in aangesloten Chrome. De vrije Exact-voorraad is aanwezig; het dagelijkse werk komt via twee gelijkwaardige knoppen in het beheerscherm terecht. [Onderzoek](HOLOMED-STOCK-IMPORT-UX.md) onderbouwt één ingang, hergebruik van bestandscontext, beperkte eerste keuzes en controle vóór toepassen.

**Ontwikkeld.** Eén primaire Voorraad bijwerken; bewaarde koppelingen in secundair beheer. Geen dossier of dubbele registratiestap tijdens normale import. Herkende bronkolommen/datum automatisch, bestand behouden tijdens keuze/herstel. Nu in Holomed / Uit Excel, websitevoorraad optioneel, zoekbare artikelkeuze zonder lange selectielijst; uitzonderingen, niet aanwezige artikelen en overige Excel-regels gescheiden. Bekende dubbele/ongeldige regels blijven controlepunten. Zelfde aantal met nieuwe datum wordt geactualiseerd; al verwerkt plus uitgevinkte wijzigingen geeft geen onterechte gereedmelding. Eerlijke bevestiging dat artikelkeuzes al bewaard zijn vóór de uiteindelijke voorraadimport. Bestaande backendtransacties, fingerprints, historie, rechten en vrije/fysieke scheiding behouden.

**Geluid.** Lokaal gehoste CC0-opname van oude kassa vervangt alleen de bestaande register-keuze. Geen externe audioaanvraag tijdens gebruik, geen abonnement, persoonlijke stilte/volume en claims behouden. Laden blokkeert meldingen niet; alleen afspeelbare audio claimt geluid. Annuleren tijdens previewladen voorkomt later onverwacht geluid. Bron/licentie vastgelegd in assets/audio/README.md.

**Verificatie tijdens bouw.** Onafhankelijke codebeoordeling van import en audio; gesignaleerde datum-, dubbele-regel-, complete-melding- en async-audioproblemen gecorrigeerd. Lokale PHP-syntax en 17 bestaande offline PHP-smokes geslaagd; audio volledig door FFmpeg gedecodeerd; JavaScript-syntax en gerichte async-audiocontracten gecontroleerd. Een echte lokale browserstart is door de executor geblokkeerd (socket-permission); verplichte GitHub browser- en MariaDB-checks blijven de releasepoort. Responsieve browserfixtures omvatten import, bronactualiteit, herkenning, uitsluiten, vervangen en audio. Testgegevens zijn fictieve testfixtures, geen live bedrijfsgegevens.

**Releasepoort en bewijs.** [PR #54](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/54) bevat de actuele head, volledige CI-resultaten en samenvoegstatus. Eerste run 51364449110: validate en MariaDB/auth geslaagd; de browser doorliep de nieuwe desktoproute en voorraadregressies tot een Playwright-invoerfout bij een datum met expliciete nul-seconden. De test gebruikt nu de equivalente minuutnotatie en behoudt de verwachte ISO-tijd. Desktop-screenshots van het echte testscherm visueel gecontroleerd; aanvullende tekst-, datumtaal- en aanraakdoelverfijningen opgenomen. Samenvoegen uitsluitend met groene checks op de uiteindelijke PR-head.

**Open na codeoplevering.** Cloud86-uitrol door eigenaar en daarna een collega die het oorspronkelijke Excel-bestand via één route kan verwerken. Werkelijke voorraadimport en beoordeling van het hoorbare geluid volgen in productie met de eigenaar/operator. Geen live gegevens door ons aangepast. De staande zeven prioriteiten blijven gelden.


### 2026-12-23 · H02/H03 · rc.34 productstatus, prullenbak en voorraadkolom

**Aanleiding.** De eigenaar mist verwijderen en voegt actief/inactief met twee redenen toe, plus voorraadtoelichting pas na klikken en sorteerbare voorraad. De actuele main is `e0c16422fd1516b0eba5a5172d466e1480cb5304` (rc.33). Open PR’s #44, #34 en #32 vallen buiten deze opdracht en blijven ongemoeid.

**Ontwikkeld.** Productstatusdialoog in NL/EN/DE, zoeken naar een actief redirectdoel, volledige productscope met varianten/talen, Verwijderen naar eigen Prullenbak-tab en Terugzetten. De keuzes overleven Woo-herimport. Inactief verandert geen voorraadwaarden; trash bewaart alle data maar sluit actieve bewerkingen, voorraadimporttargets en actuele voorraadmeldingen uit. Ruwe Exact-koppelingen blijven gereserveerd. Herstel bij ontbrekende bron en ongeldige redirectdoelen wordt geweigerd. Lokale status/redirect worden eerlijk als alleen in Holomed opgeslagen getoond; daadwerkelijke externe publicatie is nog niet gebouwd. Bronwijzigingen die een redirectkeuze ongeldig maken krijgen een controle-indicatie bij de keuze.

**Tabel.** Onder voorraad geen tekst/lampje/potlood. Klik op getal opent bron, peildatum, varianten en bestaande voorraadbediening; medewerkers zien alleen-lezen toelichting. Kolomkop sorteert hoog-laag of laag-hoog met richting en toetsenbordbediening. Sortering gebruikt hetzelfde getal als de cel, werkt vóór pagineren en zet onbekende waarden onderaan. Echte nul blijft een bekende waarde.

**Bewaring en controles.** Additieve lifecycle- en historietabellen, losse bronaanwezigheid, expliciete bevestiging, adminrechten en bestaande Origin/headercontrole. Masterlocks sluiten aan op de voorraad-/importvolgorde; lokale lifecycle-revisions maken oude status-, stock-, mapping- en importbevestigingen ongeldig, ook na verwijderen en terugzetten. Historische waarden zelf blijven intact. Onafhankelijke review vond een risico bij herstel na een mislukte lijstverversing; de UI mag een onvolledige prullenbakrij niet als volwaardig assortimentproduct invoegen.

**Verificatie tijdens bouw.** Lokale PHP-syntax van 64 bestanden en 17 bestaande offline smokes, inclusief versieconsistentie, geslaagd. Gerichte MariaDB- en browserfixtures uitgebreid voor behoud van data, herimport, redirectdoel/scope, herstel, oude bevestigingen, compacte klikdetails en sortering. De verplichte CI-jobs op de uiteindelijke PR-head moeten vóór samenvoegen slagen. Geen lokale browserstart of lokale MariaDB-run geclaimd; die gedragstests draaien in GitHub CI.

**CI-bewijs.** [PR #55](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/55) bevat de actuele head en uiteindelijke samenvoegstatus. Eerste run `51374795563` op `5d5b69b6df87848cb02a80644b648d89520f1dd2`: validate en volledige MariaDB/auth inclusief nieuwe lifecycle-integratie geslaagd. De browsertest stopte op een regressie in de testfixture: die bouwde de producttitel vóór text_save op, terwijl de echte API na opslaan de goedgekeurde titel toepast. De fixture is gecorrigeerd met behoud van de bestaande titelassertie. De volledige browser-/audio- en overige gates worden op de nieuwe head opnieuw uitgevoerd; samenvoegen alleen na groen op die head.

**Open.** Cloud86-uitrol door eigenaar en daarna bewuste productacceptatie. De werkelijk werkende FinalVit-voorraadstatus/redirect vraagt de nog ontbrekende gecontroleerde publicatiestap; niet als reeds gerealiseerde webshopwerking presenteren. Geen productiegegevens gewijzigd in deze sessie. PR, checks en hoofdcommit vormen het releasebewijs; ontwikkeld, getest, samengevoegd en live geverifieerd blijven apart.

### 2026-12-23 · rc.34 eindbewijs en geparkeerde SEO-wens

PR #55 is samengevoegd op main in `acb13aebad70be38e440f9ef611140a1cd20d42b`. De uiteindelijke validate/auth/browser-jobs slaagden op `e3c002cb4cf2501c8feaa9f29f67d86eed882fdc`, [run 51375908817](https://github.com/martijn-veltmann/FinalVit-Dashboard/actions/runs/51375908817). Dit vult het eerdere bouwlog aan; productie-uitrol blijft niet onafhankelijk bevestigd. De eigenaar parkeert SEO-afhandeling bij verwijderen voor rc.35, [issue #56](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/56). Geen nieuwe redirect- of productwrite uitgevoerd.

### 2026-12-23 · H02 · Onderzoeksbasis en roadmap productbeheer

**Opdracht en resultaat.** Na sparren over nieuwe producten, varianten, FinalVit-extra velden en marketplace-eisen vraagt de eigenaar om grondige vastlegging en aanvullend onderzoek. [Roadmap](HOLOMED-ASSORTMENT-ROADMAP.md), [onderzoek](HOLOMED-ASSORTMENT-RESEARCH.md) en [veldmatrix](HOLOMED-ASSORTMENT-FIELD-MATRIX.md) beschrijven AS-00 t/m AS-09, open besluiten B01-B10, 14 acceptatiescenario's en 12 representatieve productproeven. Voortgang blijft bij [issue #57](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/57); AS-07 verwijst naar de afzonderlijk geparkeerde rc.35-wens #56.

**Bewijs en beperkingen.** Actuele codebasis gelezen; FinalVit alleen-lezen onderzocht op relevante plugins en 46 ACF-definities, inclusief sub-/taxonomievelden. Een aanvullende metadata-inventaris was begrensd op 250 sleutels en is geen volledige veldanalyse. Primaire documentatie van PIM-/distributiesystemen, Woo/WPML/ACF, Amazon, bol, GS1 en Europese Commissie geraadpleegd. Geen accountgebonden markttoelating, nieuwe write-route, migratie of native productcreatie bewezen. Onafhankelijke documentreviews scherpten faseafhankelijkheden, variantidentiteit, import/terugval, externe wijzigingen, mediabereikbaarheid en collega-acceptatie aan.

**Kritieke voorwaarden.** De bestaande volledige Woo-import kan een native master bron-inactief maken; brongebonden identiteit en een compatibel terugvalpad gaan vóór nieuwe productcreatie. Minimaal getypeerde variantassen vóór AS-02; AS-00/AS-03 per route afronden zodat ontbrekende marketplaceaccounttoegang het centrale conceptbeheer niet blokkeert. Technisch ontvangen is geen bewezen verkoopbaarheid. Een Exact-momentopname en kanaalplafonds bewijzen geen gedeelde reserveringen. Zelfbouw versus een distributiedienst blijft een expliciet open kosten-/beheerbesluit.

**Status en vervolg.** Alleen documentatie, geen portalversie of deployment nodig. Onderzoeksbasis vastgelegd; de uitvoeringsfasen staan open. De documentatie-PR vermeldt reviews, checks en uiteindelijke merge-status. Volgende inhoudelijke stap AS-00: P01-P03 uitwerken met echte productgegevens en besluiten B01-B04 voorbereiden. Geen andere projectprioriteit of live toestemmingsgrens gewijzigd.
