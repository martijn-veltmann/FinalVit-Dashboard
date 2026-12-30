# Holomed - roadmap assortiment en productbeheer

**Documentdatum: 23 december 2026. Werkstroom: H02, met afhankelijkheden van H01, H03, H04 en L02/L03.**

## 1. Doel, status en leeswijzer

Holomed wordt de centrale plek om producten, verkoopbare artikelen, varianten, productinformatie en kanaalkeuzes te beheren. FinalVit blijft de bestaande WooCommerce-webshop. Levertraan.nl wordt een afzonderlijk uitrolbare eigen webshop. Bol en Amazon zijn mogelijke bestemmingen met eigen categorieën, eisen, accounts en verwerking.

Het doel is dat een medewerker een product eenmaal zorgvuldig vastlegt en vervolgens alleen de ontbrekende informatie voor de gekozen bestemmingen aanvult. Het systeem bewaart bewijs, controleert verschillen en maakt zichtbaar wat werkelijk is gepubliceerd.

**Opdracht nu:** de eigenaar vraagt om grondige vastlegging, aanvullend onderzoek waar nodig en een duidelijke roadmap. Dit document is een onderzoeks- en bouwplan; het is geen opdracht om alle fasen meteen te implementeren en geen toestemming voor live publicaties, voorraadwijzigingen, aankopen of nieuwe abonnementen. De zeven prioriteiten in de [master-roadmap](HOLOMED-ROADMAP.md) blijven gelden. Een gerichte vervolgopdracht kan een onderdeel activeren.

Lees samen met:

- [Onderzoek, bronnen en onzekerheden](HOLOMED-ASSORTMENT-RESEARCH.md).
- [Veldmatrix en representatieve productproeven](HOLOMED-ASSORTMENT-FIELD-MATRIX.md).
- [Voortgang per fase, issue #57](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/57).
- [Bestaande status- en prullenbakafspraken](HOLOMED-ASSORTMENT-LIFECYCLE.md).
- [Geparkeerde SEO-afhandeling voor rc.35, issue #56](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/56).

### Wat is al besloten en wat nog niet?

| Soort | Stand |
|---|---|
| Bestaande projectbesluiten | Holomed beheert het centrale assortiment; FinalVit blijft WooCommerce; Levertraan wordt een eigen shop; NL/EN/DE, compacte bediening en behoud van gegevens; Cloud86-uitrol door eigenaar. |
| Bevestigde opdracht | Onderzoek en deze roadmap vastleggen. SEO-keuze bij verwijderen parkeren voor rc.35. |
| Gecontroleerde feiten | Codebasis en beperkingen van rc.34, bestaande FinalVit-velddefinities en de primaire documentatie in het onderzoeksdossier. |
| Voorgestelde architectuur | Centrale productfeiten, gescheiden bronwaarnemingen, getypeerde kenmerken, zelfstandige conceptproducten en afzonderlijke kanaaladapters. Eerst toetsen aan de proefproducten en expliciet besluiten. |
| Open besluiten | Eigenaarschap per veld, eerste bouwvormen/producttypen/publicatiekanalen, bundel- en verpakkingsgedrag, voorraad-/orderverantwoordelijkheid, directe koppelingen versus uitbestede distributie. Zie paragraaf 11. |

Een vermelding in deze roadmap betekent niet dat een functie bestaat. Per werkpakket onderscheiden we: **onderzocht, besloten, ontwikkeld, getest, samengevoegd, gedeployed en in productie geverifieerd**. De laatste vijf statussen blijven leeg tot er aantoonbaar bewijs is.

### Ontwikkelstand · 30 december 2026

De gerichte opdracht activeert onderzoek, ontwerp, ontwikkeling en tests voor de assortimentsroute. B01–B04 blijven voorstellen voor de bedrijfsvoering. Geen live toestemming. De [veldmatrix](HOLOMED-ASSORTMENT-FIELD-MATRIX.md) beschrijft de proefgrenzen. De werkwijze volgt het [AS-00-contract](HOLOMED-AS00-IDENTITY-CONTRACT.md).

| Werk | Tak en beoordeling | Getoetst en nog open |
|---|---|---|
| AS-01 en AS-02 | [#60](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/60) · `feature/as01-import-source-isolation-2312` | [Gedeelde basisgegevens, import en bedieningsproef](HOLOMED-AS01-IMPORT-GUARD.md). Nog geen vrijgave, volledige migratie of medewerkeracceptatie. |
| AS-01 bronkoppelingen | [#63](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/63) · `feature/as01-external-reference-contract-2312` | [Tests geslaagd](https://github.com/martijn-veltmann/FinalVit-Dashboard/actions/runs/52741423986). Losse proef voor de organisatie van het doelartikel en herstel van transacties. Op verzoek openlaten voor beoordeling. |
| AS-03 | [#66](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/66) · `codex/as03-scoped-validation-3012` | [Tests geslaagd](https://github.com/martijn-veltmann/FinalVit-Dashboard/actions/runs/52742155827). Bron, bestemming, uitvoering en voorwaarden apart gecontroleerd. De proef heeft geen werkelijke kanaalschema's of adapters. |

De eerste prioriteit D04/Shopping, de overige werkstromen en de parkeerstatus van #56 blijven ongewijzigd. De proeven wijzigen de zichtbare portalversie niet. Nieuwe versievermelding, README en versiecontrole horen bij een vrij te geven release.

### Actualisering technische uitvoeringsstand · 23 december 2026

- De AS-00-bronproeven en veldtypes staan op main via [#59](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/59); zie [AS-00 identiteits- en broncontract](HOLOMED-AS00-IDENTITY-CONTRACT.md). B01-B04 zijn **niet** definitief goedgekeurd.
- Een *losse, niet aangesloten* AS-03-mapping-dryrun met synthetische testen staat op main via [#61](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/61); zie [AS-03 bewijsgrenzen](HOLOMED-AS03-MAPPING-DRYRUN.md). Dit bewijst geen bestaande marketplace-integratie, geen echte producttoelating en geen publicatie.
- AS-01/02-native basis, importbescherming en eerste invoerflow staan **uitsluitend op concept-PR [#60](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/60)**, met standaard uitgeschakelde nieuwe schrijfroute. Volledige migratie/terugval, organisatorische scope, bron- en veldcontract, echte medewerkeracceptatie en consistent releaseschema blijven vrijgavevoorwaarden.
- Geen nieuwe portalrelease of onafhankelijke productiecheck door deze ontwikkeling. B10/#56 SEO nog steeds geparkeerd; zeven masterprioriteiten onveranderd.

## 2. Nulmeting: wat bestaat daadwerkelijk?

Gecontroleerde hoofdversie: **rc.34**, samengevoegd via [PR #55](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/55) in commit **acb13aebad70be38e440f9ef611140a1cd20d42b**. Validate, auth en browser slaagden op PR-head **e3c002cb4cf2501c8feaa9f29f67d86eed882fdc**, [run 51375908817](https://github.com/martijn-veltmann/FinalVit-Dashboard/actions/runs/51375908817). Dit bewijst de bestaande release, niet de toekomstige functies hieronder. Laatste onafhankelijke productiecontrole in dit werkdossier: rc.32; rc.33/rc.34-deployment niet onafhankelijk bevestigd.

| Bestaand en herbruikbaar | Nog niet gerealiseerd |
|---|---|
| Productmaster en verkoopbare units uit WooCommerce; bestaande identiteit en vertaalrelaties | Een product en varianten zelfstandig in Holomed aanmaken zonder Woo-bron |
| Centrale en kanaalgebonden taalteksten, concepten, goedkeuring en historie | Een volledig getypeerd kenmerkenmodel met variantwaarden en categorieafhankelijke regels |
| Beelden, alttekst en SEO met kanaal-/taalafwijkingen | Een complete publicatieadapter naar FinalVit, bol of Amazon |
| Kanaalselectie, fysieke/vrije voorraad, Exact-mappings en gecontroleerde bestandsimport | Gegarandeerde gedeelde reserveringen en ordersynchronisatie tussen verkoopkanalen |
| Actief/inactief, herstelbare prullenbak, compacte voorraad en sortering | Live statuswijzigingen, redirects of 404/410-uitvoering op de webshop |

**Kritieke codebevinding:** de huidige volledige Woo-import zet alle masters, units en bronrecords eerst bron-inactief en activeert daarna de opnieuw opgebouwde Woo-resultaten. De bron bepaalt ook de kernsamenvatting. Een nieuwe lokale master zonder aangepaste import kan daardoor uit de bruikbare catalogus verdwijnen. Native productcreatie mag pas na AS-01. Zie het onderzoeksdossier voor functies en bewijs.

## 3. Begrippen die we afzonderlijk moeten beheren

| Begrip | Betekenis en grens |
|---|---|
| Bouwvorm | Eén uitvoering, meerdere uitvoeringen of een samengesteld pakket. Bepaalt de relaties en bediening; staat los van het veldsjabloon. |
| Producttype | Interne set kenmerken en regels, bijvoorbeeld voor capsules of vloeibare producten. Geen winkelmenu en geen marketplacecategorie. Concrete typen nog vaststellen. |
| Categorie | Indeling voor navigatie of kanaalclassificatie. Hetzelfde centrale artikel kan per bestemming anders worden ingedeeld. |
| Productfamilie/model | Interne groep gerelateerde uitvoeringen met gedeelde informatie; doorgaans geen zelfstandig voorraadartikel. Een bol-familie is een afzonderlijke kanaalrelatie. Medewerkers hoeven deze technische verschillen niet te leren. |
| Verkoopbaar artikel/unit | De concrete uitvoering die wordt besteld en op voorraad staat. Heeft een stabiele Holomed-identiteit; SKU en GTIN zijn identificaties, geen database-identiteit. Ook een eenvoudig product krijgt een concrete unit. |
| Variant | Een bestaande uitvoering binnen een familie, onderscheiden door gekozen kenmerken. Alleen werkelijke combinaties aanmaken. |
| Vertaling | Andere tekst over dezelfde identiteit. Een vertaling creëert geen tweede fysieke voorraad. Een werkelijk andere marktverpakking kan wel een ander handelsartikel zijn; dit toetsen. |
| Verpakkingseenheid | Losse verpakking, doos of andere handelseenheid met expliciete aantallen/conversies. Nooit uit een titel of lege Excel-eenheid raden. |
| Bundel | Samenstelling van artikelen. Onderscheid een virtueel pakket op componentvoorraad van een vooraf samengesteld pakket met eigen voorraad. Een promotionele productlink is nog geen bundelvoorraad. |
| Partij/lot | Exemplaren van een artikel met partijgegevens zoals houdbaarheid. Geen nieuwe commerciële variant uitsluitend omdat een andere partij binnenkomt. |
| Bestemming | Kanaal plus aansluiting/account en relevante markt-/taalcontext. Amazon Nederland en Duitsland kunnen andere eisen hebben zonder het centrale artikel te dupliceren. |
| Aanbod/listing | De externe vertegenwoordiging van een artikel, inclusief verkoopvoorwaarden en extern resultaat. Kan aansluiten bij een reeds bestaand marketplaceproduct. |

De interne indeling hoeft niet gelijk te zijn aan de groepering die Amazon of bol toestaat. Kanaalbeperkingen mogen onze centrale identiteit niet vervormen. Een categorieverschil vereist een gecontroleerde mapping, geen nieuwe voorraadkopie.

## 4. Voorgesteld gegevensmodel en eigenaarschap

### 4.1 Gegevenslagen

| Laag | Wat erin hoort | Controle |
|---|---|---|
| Bronwaarneming | Wat Woo, leverancier of Exact op een bepaald moment aanlevert | Bron, tijd, bronversie/waarnemings-ID en scope bewaren. Bronwijziging is geen automatische goedkeuring. |
| Centrale productfeiten | Merk, identiteit, ingrediënten, inhoud, verpakking, onderbouwde gebruiksinformatie | Getypeerde waarden, eenheden, bronbewijs en beoordelaar. Onbekend is niet nul en niet 'geen allergenen'. |
| Artikel-/variantverschillen | Smaak, inhoud, verpakking, identifiers, relevante ingrediënten en beelden per unit | Alleen gedeelde waarden erven; echte verschillen expliciet. De tekstlaag moet waar nodig ook units ondersteunen. |
| Taalinhoud | Namen, beschrijvingen en andere taalafhankelijke tekst | Brontaal en versie, vertaalstatus en beoordeling. Interface-taal staat los van inhoudstaal en verkoopland. |
| Kanaalinhoud | Afwijkende titel, bullets, beeldselectie, categorie en toegestane presentatie | Zichtbaar of een waarde wordt geërfd, afgeleid of bewust overschreven. Geen afwijkende productfeiten alleen om validatie groen te krijgen. |
| Aanbod | Prijs, valuta, btw-context, conditie, levering, geselecteerde units, kanaalstatus | Eigenaar en toepassingsscope apart van producttekst. Geen willekeurige dubbele voorraad. |
| Operationele gegevens | Voorraad, reserveringen, bestellingen, partijen, retouren | H04/H03 bepalen bron en verwerkingsregels. Niet als vrij bewerkbaar producttekstveld opnemen. |

### 4.2 Werkafspraken die eerst expliciet worden getoetst

- Behoud bestaande product-/unit-ID's, Exact-relaties en historie. Nieuwe externe verwijzingen worden uniek binnen organisatie, aansluiting/account, entiteitsoort en externe ID als string; eenzelfde nummer uit twee shops mag niet botsen.
- Leg per veld vast wie mag schrijven, welke bron leidend is en hoe een bronwijziging na een centrale edit wordt behandeld. Geen stilzwijgende 'laatste schrijver wint' tussen Woo en Holomed.
- Een native product bestaat onafhankelijk van een externe bron. Ontbreken in een volledige import is een bronwaarneming, geen automatische opdracht om het centrale product te verwijderen.
- Gebruik een beperkte vaste kern plus beheerde kenmerkdefinities met datatype, eenheid, opties en toepassingsregels. Een onbeheerde verzameling tekstvelden en een apart nieuw veld voor iedere marketplace zijn geen afgerond ontwerp.
- Geërfde waarden blijven herleidbaar. Leeg, onbekend, niet van toepassing, expliciet gewist en een werkelijke nul moeten waar relevant onderscheiden blijven. Leg de gevolgen voor export en herstel vast.
- Engelse bronteksten uit de huidige FinalVit-opzet behouden totdat een ander taalbeleid is besloten. Productfeiten zonder taal hoeven niet per taal te worden gekopieerd. Ontbrekende verplichte vertalingen vragen controle; geen onzichtbare verkeerde-taalfallback.
- Productgegevens, merkmedia, leveranciersdocumenten en bewijs hebben toegangsrechten en bewaartermijnen. Geen ruwe exports, sleutels of persoonsgegevens in GitHub; documentatie bevat schema's en verwijzingen, geen geheime inhoud.

## 5. Bedieningscontract voor medewerkers

Bij **Nieuw product** kan de medewerker eerst een bestaand artikel vinden via naam, SKU of EAN en, waar beschikbaar, een barcode scannen. Een mogelijke match toont herkenbare product-, variant- en verpakkingsgegevens ter bevestiging. Zonder EAN blijft een nieuw concept mogelijk. Daarna kiest de medewerker in gewone taal één uitvoering, meerdere uitvoeringen of een samengesteld pakket, binnen de ondersteunde scope. Naam, merk, passend producttype en verdere informatie volgen gericht. Een vergelijkbaar product mag als sjabloon dienen; identifiers, externe verwijzingen en publicatiegoedkeuring mogen niet ongemerkt worden meegekopieerd.

De productkaart toont rustige secties: basis, artikelen/varianten, productinformatie, beelden/documenten, verkoopkanalen en historie. Dit is een functioneel voorstel, nog geen goedgekeurd visueel ontwerp. Varianttabellen blijven compact en aanvullende uitleg opent op verzoek. Mobiel en tablet krijgen dezelfde kerntaken.

Gedeelde gegevens worden eenmaal ingevoerd. Alleen de velden en keuzes voor de huidige taak en gekozen bestemmingen verschijnen. Technische herkomst en uitvoeringsdetails zijn op verzoek beschikbaar; een blokkade en de eerstvolgende herstelactie blijven direct zichtbaar. **Opslaan als concept** en **Publiceren** zijn verschillende handelingen. Vóór publicatie controleert de medewerker herkenbare artikelen, varianten en bestemmingen.

**Bij een ontbrekend gegeven toont Holomed:** welk gegeven, voor welk artikel en welke bestemming, waarom het nodig is, welke bron al bekend is en een directe actie om het aan te vullen. Een gedeelde correctie lost alle toepasselijke meldingen op. Medewerkers beheren geen technische veldmapping bij ieder product.

We onderscheiden minimaal drie zichtbare aspecten:

1. **Bewerking:** concept of beoordeelde versie; een live product kan tegelijk nieuwe conceptwijzigingen hebben.
2. **Geschiktheid per bestemming:** nog aanvullen, controle nodig of gereed voor de gekozen aanlevering.
3. **Werkelijke uitvoering:** niet verzonden, in verwerking, bevestigd, gedeeltelijk mislukt of actie nodig. 'Online' vraagt bewijs van het kanaal en is iets anders dan technisch ontvangen of voorraad beschikbaar.

Verbinding actief, product geselecteerd, gegevens volledig, inhoud goedgekeurd, verzending geslaagd en verkoopbaar zijn afzonderlijke feiten. Een enkel algemeen groen vinkje mag deze verschillen niet verbergen. Dit vereist geen verzameling badges op iedere tabelrij: het overzicht toont de relevante status en eerstvolgende actie; verdere details openen bij klikken.

## 6. Roadmap en afhankelijkheden

Alle AS-pakketten hieronder zijn **gepland/open**, behalve de genoemde gedeeltelijke onderzoeksbasis. Een fase wordt pas afgerond wanneer de vereiste bewijsstukken beschikbaar zijn. AS-04 is alleen het eerste gecontroleerde publicatiepad; AS-06 is pas een werkelijk operationele marketplacekoppeling.

| Fase | Werkpakket en resultaat | Afhankelijkheid | Voorwaarde om af te ronden |
|---|---|---|---|
| AS-00 | Bronnen, veldmatrix, rechten, processen en proefproducten onderzoeken | H01/H02, actuele rc.34-basis; per deelroute afronden | Kern: eigenaarschap en eerste scope besloten. Per kanaal: echte schemas/rechten vastgelegd; geen onbewezen 'alles kan via API'. |
| AS-01 | Zelfstandige identiteit, minimaal getypeerd model, brongebonden import en veilige migratie | Kerndeel AS-00 | Native concept overleeft volledige Woo-herimport; bestaande data/identiteit blijven aantoonbaar gelijk; compatibele terugval bewezen. |
| AS-02 | Producten en echte varianten als concept aanmaken en beheren | AS-01 | Medewerker kan de proefgevallen zelfstandig uitvoeren; ontbrekende publicatievelden blokkeren conceptopslag niet. |
| AS-03 | Kenmerken uitbreiden en volledigheid per bestemming | Relevante AS-00-route en AS-02; per bestemming afronden | Werkelijke schema's, voorwaarden en taal-/accountcontext toegepast; wijziging van categorie of eisen heropent benodigde controle. |
| AS-04 | Eerste gecontroleerde publicatie naar FinalVit op staging | AS-02, FinalVit-route AS-03, bewezen Woo/WPML/ACF-contract | Aanmaak/update/readback van eenvoudige en variabele producten correct; concept/live gescheiden; fouten en herhalen veilig. |
| AS-05 | Voorraad-/ordereigenaarschap en operationele koppeling bewijzen | H01/H03/H04, kan parallel aan AS-02/AS-04 | Geen dubbele reservering of afboeking; actuele dekking en reconciliatie; gedrag bij storing/achterstand bepaald. |
| AS-06 | Bol en Amazon per gekozen account/markt/producttype aansluiten | AS-03, publicatiepatroon AS-04, AS-05 vóór nieuwe gelijktijdige live verkoop | Eén afgebakende route aantoonbaar van productvoorbereiding tot listing, order en voorraad; geen algemene 'alle marktplaatsen klaar'-claim. |
| AS-07 | Levenscyclus en SEO-uitvoering, inclusief wens rc.35 | Bewezen publicatiepad voor betrokken URL's met AS-04-controles; per kanaal andere acties | Tijdelijk onbeschikbaar, vervanging, verdwijnen en herstel werken op echte URL's; orders/historie blijven bestaan. |
| AS-08 | Levertraan.nl en overige kanalen via hetzelfde contract | L01/L02/L03, relevante AS-04/AS-05-bewijzen | Afzonderlijk uitrolbare webshop gebruikt centrale identiteit en eigen kanaaldata; praktijkacceptatie onder L05. |
| AS-09 | Gecontroleerde AI-hulp en dagelijkse opvolging | Betrouwbare gegevens en meetbare processen uit eerdere fasen | Voorstellen hebben bron, controle en resultaat; terugkerende fouten worden één opvolgbare Actiecentrum-taak. |

**Planning:** de voorgestelde volgorde en afhankelijkheden staan hierboven; uitvoering wordt per werkpakket geactiveerd. Doorlooptijd, kosten en exacte releases volgen na de relevante AS-00-route en eerste koppelproef. Deze roadmap belooft niet dat alle fasen in rc.35 passen. Issue #56 blijft de geparkeerde rc.35-wens; wanneer een afhankelijkheid ontbreekt, dat melden en opnieuw plannen met de eigenaar. Niet stilzwijgend als voltooid of uit scope markeren.

**Voorkom onnodige blokkades:** AS-00 en AS-03 worden per deelroute afgerond. Het centrale identiteit-/productmodel kan na zijn kernbesluiten doorgaan. Ontbrekende Amazon-/bol-toegang of aanvullende Exact-processen blokkeren alleen de daarvan afhankelijke onderdelen. De minimale conceptschema's, datatypes, variantassen/optiewaarden en overervingsregels staan vóór AS-02 vast; AS-03 voegt verdere kenmerken en bestemmingseisen toe.

### AS-00 - Onderzoek en concrete beslisstukken

Opleveren: een volledige veldmatrix voor de gekozen scope; betekenis van de bestaande ACF-/bundelvelden; rollen en broneigenaarschap; producttypen, variantkenmerken en verpakkingen; echte kanaalcategorieën; beschikbare accounts/rechten; huidige Exact-processen; een proefset en een vergelijking zelf bouwen versus uitbesteden. De bestaande matrix is een begininventarisatie, geen afgeronde normalisatie.

Voor ieder open vraagstuk: vraag, waarom deze het ontwerp beïnvloedt, bron/proef, verantwoordelijke, gewenste uitkomst en de fase die erop wacht. Een publieke API-handleiding is geen bewijs dat onze hosting, sleutels, accountrol of productcategorie toegang heeft.

**Eerste concrete volgende stap:** werk de gel 188 ml met smaken, één eenvoudig product en een bestaande bundel uit in de veldmatrix. Bewijs of het bundelveld een verkoopbaar pakket of slechts een promotionele relatie is. Verifieer vervolgens de werkelijke Woo/WPML/ACF-versies en de gekozen bol-/Amazon-producttypen zonder live te publiceren.

### AS-01 - Migratie en onafhankelijke identiteit

Maak een aanvullende centrale laag naast de huidige bronprojectie en vul die gecontroleerd vanuit bestaande identiteiten. Laat imports alleen hun eigen bronaanwezigheid en waarnemingen verversen. Pas status-/prullenbakherstel aan zodat een bewust native product niet wordt behandeld als een verdwenen Woo-bron.

Markeer een bronrecord alleen als ontbrekend na een volledig en succesvol verwerkte momentopname voor exact dezelfde bronscope. Een afgebroken import, gewijzigde selectie of ontbrekende regel in een incrementele aanlevering bewijst geen verdwijnen. Een mislukte pagina-/variantaanlevering behoudt de laatste complete bruikbare bronstand. Leg het minimale conceptschema en de getypeerde variantstructuur in deze fase vast.

Bewijs bestaat uit een herhaalbare vóór/na-vergelijking van identiteiten, relatiebestanden, hoeveelheden en bronherkomst, teksten, beelden en levenscyclus. Alleen dezelfde aantallen records tellen is onvoldoende. Test onderbreken/hervatten, herimport, dezelfde externe ID bij twee aansluitingen en gelijktijdige edits.

**Terugval:** een additieve databasewijziging maakt terugkeer naar ongewijzigde rc.34 niet vanzelf veilig. De oude importer kan native producten alsnog bron-inactief maken. Gebruik een vooraf geteste compatibele build, of pauzeer de betrokken imports/schrijfacties onder een expliciet herstelplan. Bewaar ook geaccepteerde wijzigingen ná het migratiecheckpoint; een oude backup zonder naverwerking is geen volledig herstelplan. Bepaal vooraf of een korte schrijfpauze nodig is.

### AS-02 - Nieuw product en varianten

Ondersteun eerst de expliciet gekozen bouwvormen en producttypen. Voorgestelde eerste bouwvormen: eenvoudige producten en echte varianten; bestaande bijzondere vormen blijven leesbaar en intact totdat hun beheer bewezen is. Geen stille omzetting van bundels naar eenvoudige producten.

Een concept kan zonder EAN of marketplacegegevens bestaan wanneer dat voor voorbereiding nodig is; publiceren beoordeelt de echte eisen. SKU-/GTIN-conflicten worden gemeld, niet automatisch samengevoegd. Nieuwe fysieke of vrije voorraad start onbekend tot een geldige bron/mutatie bestaat. Varianten erven passende centrale waarden en houden hun eigen verschillen. Verwijderen en terugzetten bewaren dezelfde identiteit en historische relaties.

Een wijziging die een ander handelsartikel oplevert mag bestaande voorraad, Exact-koppelingen, externe listings en historische orderregels niet stilzwijgend herlabelen. Voor omzetting eenvoudig/variabel, verplaatsing van units en gewijzigde verpakkingsconversie is eerst een expliciete identiteit-/migratieregel nodig. Deze ontwerpgrens is geen opdracht om alle omzettingen direct te ondersteunen.

### AS-03 - Eisen, mapping en goedkeuring

Scheid interne producttypen, navigatiecategorieën van eigen shops en externe marketplaceclassificaties. Bewaar per bestemming de eisenversie, ophaaldatum en account-/categoriecontext. Valideer types, eenheden, keuzelijsten, limieten en conditionele regels; alleen controleren of een veld gevuld is volstaat niet.

Scheid feiten, technische volledigheid, inhoudelijke goedkeuring, account-/categoriegeschiktheid en externe acceptatie. AI kan voorstellen en onderbouwd transformeren; geen identifiers, ingrediënten, certificaten of claims verzinnen. Een gewijzigde bron, variant, vertaling, categorie of eisenversie maakt de betrokken beoordeling opnieuw te controleren. Een afwijking voor één bestemming hoeft een andere geldige bestemming niet te blokkeren.

### AS-04 - FinalVit als eerste publicatieproef

Begin op staging met een beperkte set artikelen en velden. Verifieer de werkelijke Woo/WPML/ACF-schrijfroute en het gedrag van vertalingen, globale attributen en varianten. Gebruik de logica van de eigenaarplugin; geen ruwe SQL-writes om pluginvalidatie te omzeilen. Toon voorvertoning van doelrecords/velden, taal, prijs-/voorraadscope en verschil ten opzichte van de gelezen externe versie.

Voer goedgekeurde wijzigingen uit met een opgeslagen revisie en herleidbare taak. Bij timeout na mogelijk geslaagde aanmaak eerst teruglezen/reconciliëren; niet blind opnieuw creëren. Gedeeltelijk geslaagde taal-/variantpublicatie blijft zichtbaar en herstelbaar. Livegang volgt pas na afzonderlijke toestemming en controle van de gekozen producten. Contentpublicatie naar bestaande producten hoeft niet op een complete nieuwe voorraadengine te wachten als voorraad-/orderverantwoordelijkheid ongewijzigd blijft.

De bevestiging bindt de interne revisie, doelrecords, veldscope en externe uitgangsversie. Een relevante externe wijziging sinds de voorvertoning vraagt herbeoordeling. Wanneer de doel-API geen atomair voorwaardelijk schrijven biedt, leggen we het resterende conflictrisico en toegestane eigenaarschap expliciet vast. Proef: een Woo-beheerder wijzigt hetzelfde veld tussen preview en uitvoering; geen ongemerkte overschrijving.

Bewijs ook doelgeschikte media-aanlevering: het kanaal ontvangt of kan het juiste product-/variantbeeld ophalen zonder Holomed-login. Interne bewijsdocumenten blijven beschermd. Externe mediamappings en aanleveringsresultaten worden herleidbaar opgeslagen; een lokale upload bewijst geen bruikbaar marketplacebeeld.

### AS-05 - Voorraad en orders vóór uitbreiding van live verkoop

Kies aantoonbaar één schrijver per voorraadgegeven en benoem fysieke voorraad, vrije voorraad, reserveringen en kanaalplafonds afzonderlijk. De huidige kanaalplafonds zijn geen gedeeld reserveringssysteem. Een Exact-momentopname van vrije voorraad kan bestellingen al bevatten; trek dezelfde orders niet opnieuw af in Holomed. Bewaar brontijd en verwerkte orderdekking en reconcileer.

Test bestellen, betaalfout, annuleren, dubbele/vertraagde berichten, deelverzending, retour en storing. Stel vast wanneer wordt gereserveerd, vrijgegeven en definitief afgeboekt. Bij verouderde of ontbrekende brondata moet het beleid expliciet zijn. Een wekelijkse Excelbron is geen actuele kanaalsynchronisatie. Handmatige correcties blijven traceerbaar; externe systemen kunnen niet tegelijk ongecontroleerd dezelfde voorraad overschrijven.

Bundels, dozen en partijen krijgen afzonderlijke proefgevallen. Virtuele bundels gebruiken componenten zonder dubbeltelling; vooraf samengestelde pakketten vereisen een traceerbare voorraadomzetting. Historische partijen mogen onbekend blijven. Partijgestuurde fulfilment start pas na bewijs voor blokkades, houdbaarheid en retourbestemming. De volledige uitvoering hiervan hoeft native conceptbeheer niet te blokkeren.

### AS-06 - Marketplaces als afgebakende uitbreidingen

Controleer eerst of het artikel al bestaat. Een bevestigd bestaand product kan een eigen aanbod krijgen; een nieuw catalogusproduct vraagt aanvullende inhoud. Zoek op betrouwbare identifiers en verifieer variant/verpakking. Marketplace-inhoud kan gedeeld of door een merkhouder beheerd zijn; aanleveren betekent niet dat onze tekst de zichtbare inhoud wordt.

Voor bol: Product Content en Offers hebben verschillende versies en verwerkingspaden. Nieuwe Offers-ontwikkeling op v11 baseren; de op 23 december 2026 gecontroleerde v10-deadline is 1 februari 2027, geen bewijs dat Holomed v10 gebruikt. Productfamilies hebben extra beperkingen en onvolledige feedback. Voor Amazon: professionele selleraccount, appregistratie, rollen, toestemming per marketplace en product-/merktoelating afzonderlijk controleren. Schema's verwerken ook accountcontext en conditionele eisen.

Maak eerst één eenvoudige listing en één variantgeval per gekozen bestemming controleerbaar. Productbeschikbaarheid, prijs/voorraadupdates en order-/verzend-/retourberichten vormen aparte contracten. Sla relevante terugmeldingen zelf op voor historie; vertrouw niet op onbeperkte bewaring bij het kanaal. Publicatiecapaciteit of een sandbox is geen bewijs van echte producttoelating.

### AS-07 - Productstatus, prullenbak en SEO

Dit kan als afzonderlijk pakket voor bestaande producten worden geactiveerd wanneer het beperkte publicatiepad is bewezen. De controles voor voorvertoning, rechten, externe wijzigingen, uitvoering en herstel uit AS-04 blijven nodig; volledige native productcreatie of alle marketplacekoppelingen zijn geen voorwaarde.

Behoud [issue #56](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/56) als afzonderlijke wens. Op eigen webshops: terugkerend product behoudt een inhoudelijke pagina met tijdelijke onbeschikbaarheid; definitieve vervanging krijgt een relevante permanente redirect; definitief verdwijnen zonder vervanger een correcte 410/404. Controleer per taal de echte URL, interne links, sitemap, feed en herstel.

Een marketplaceaanbod pauzeren/verwijderen is geen HTTP-redirect van een eigen URL. Kanaalacties verschillen. Voorraad, lopende orders, reserveringen en historische orderregels blijven behouden. Een definitieve 301-keuze en terugzetten uit een interne prullenbak vereisen een expliciet herstelbesluit; niet aannemen dat caches en externe verwerking automatisch terugdraaien.

### AS-08/AS-09 - Hergebruik en automatisering

Levertraan consumeert centrale product-/artikelidentiteiten en kanaalgegevens via een afgesproken contract. De storefront blijft onafhankelijk uitrolbaar en krijgt eigen publicatie-/SEO-/orderacceptatie. De PIM-laag kiest niet stilzwijgend de toekomstige shopstack.

AI ondersteunt documentextractie, classificatie, tekstvoorstellen, vertaling en signalering. Bewaar bron en beoordelingsstatus; meet correcties en benodigde medewerkerstijd. Productinhoud, voorraad of commerciële acties worden niet automatisch live gewijzigd op basis van onzekere gegevens. Dagelijkse opvolging gaat via het Actiecentrum met één taak per herleidbare bevinding, eigenaar en resultaat.

## 7. Acceptatieproeven die een fase mogen stoppen

| ID | Proef | Verwacht bewijs |
|---|---|---|
| T01 | Native product met varianten + volledige en onderbroken Woo-herimport | Zelfde identiteiten; alle centrale bewerkingen, stockherkomst en relaties blijven bestaan. Onvolledige aanlevering bewijst geen bronverdwijning. |
| T02 | Twee shops met dezelfde externe ID; ongeldige EAN en geldige EAN van een ander artikel/verpakking | Correct gescheiden mappings; geen verkeerde koppeling, overschrijving of publicatie; conceptwerk blijft behouden. |
| T03 | Import, twee editors, externe Woo-edit en statuswijziging gelijktijdig | Geen verloren wijziging; verouderde bevestiging geweigerd met begrijpelijk herstel. |
| T04 | Concept mist EAN of kanaalveld | Opslaan kan binnen conceptschema; alleen betrokken bestemming geblokkeerd; melding opent het ontbrekende veld. |
| T05 | Categorie/eisen/centrale ingrediënten veranderen | Alleen betrokken goedkeuringen worden opnieuw te controleren; bron en reden zichtbaar. |
| T06 | Publicatie-timeout en gedeeltelijk resultaat | Geen dubbele aanmaak; readback en veilige herhaling; geen foutief 'online'. |
| T07 | Gekozen inhoudstalen, variantbeelden en WPML-koppelingen | Geen extra fysieke voorraad of verkeerde taal-/variantkoppeling; ontbrekende vereiste taal blokkeert alleen betrokken route. Beelden extern bereikbaar/ontvangen, bewijsdocumenten beschermd. Nog niet aangesloten talen expliciet behandelen, niet automatisch activeren. |
| T08 | Dubbele order, betaalfout, annulering, retour | Eenmalige juiste reservering/mutatie en verklaarde aansluiting op bron. |
| T09 | Virtuele bundel en losse component tegelijk verkocht | Geen dubbele verkoopbare beschikbaarheid; samenstelling/revisie verklaart historie. |
| T10 | Doos versus stuks; vrije versus fysieke voorraad | Bevestigde eenheid/conversie; onbekend blijft onbekend; geen dubbele aftrek uit Exact. |
| T11 | Stoppen met product terwijl order openstaat | Nieuwe verkoop en historische fulfilment correct gescheiden; URL/aanbodactie per kanaal. |
| T12 | Herstel na mislukte migratie | Compatibele applicatie, alle geaccepteerde wijzigingen behouden en reconciliatie aantoonbaar. |
| T13 | Dagelijkse gebruikers voeren gekozen matrixproeven zelfstandig uit op desktop/tablet/mobiel en met toetsenbord | Uitsluitend scherminstructies; taak eindigt correct. Verkeerde identiteit, variant, verpakking, prijs of bestemming is afkeur. Hulp/fouten/herstel vastleggen en hertesten; tijd eerst meten als nulmeting. |
| T14 | Gebruiker zonder publicatierecht, verlopen verbinding of verkeerde organisatiescope | Schrijven geweigerd; concept/gegevens blijven behouden; geen geheimen in log/UI. |

Dit zijn toekomstige testcriteria. Documentatiecontrole of rc.34-CI wordt nooit als geslaagde uitvoering van deze proeven gerapporteerd. Iedere proef blokkeert alleen de toepasselijke fase/route. De matrix benoemt de fasen per productproef; bundel- en orderuitvoering blokkeren eenvoudige conceptinvoer niet. T13 gebruikt de vooraf gekozen echte proefgevallen en benoemde medewerkers; voor conceptbeheer is het eindresultaat een correct concept, voor een publicatieproef een geverifieerd stagingresultaat.

## 8. Zelf bouwen, dienst gebruiken of combineren

**Channable is geen technische voorwaarde, maar 'geen Channable nodig' is geen bewezen kostenconclusie.** Vergelijk voor de gekozen accounts en producttypen:

| Route | Voordeel | Te bewijzen of te dragen |
|---|---|---|
| Eigen productbeheer + directe adapters | Controle, hergebruik, beperkte externe afhankelijkheid | Schema-/API-onderhoud, foutafhandeling, monitoring, publicatie, voorraad/orders en operationele verantwoordelijkheid zelf dragen. |
| Centrale Holomed-data + externe distributie | Onderhouden kanaalverbindingen kunnen werk overnemen | Dekking, kosten, contract, datatoegang, conflictregels en exit/export aantonen. |
| Externe PIM plus distributie | Brede bestaande mogelijkheden | Extra migratie, systemen, beheer en kosten; rechtvaardigen ten opzichte van de bestaande Holomed-basis. |

Voorgestelde richting: Holomed blijft eigenaar van het productmodel; distributie via vervangbare adapters. AS-00/AS-06 leveren een kleine werkende proef en onderhoudsinschatting op. Pas daarna per uitbreiding beslissen. Geen nieuw abonnement, onbewezen besparing of onbeperkte belofte van 'alle marketplaces'.

## 9. Onderzoek dat nog verplicht is

| Onderzoek | Concrete uitkomst | Blokkeert |
|---|---|---|
| Definitie en gebruik van alle relevante FinalVit-velden | Veldmatrix met typen, herhaling, units, taal, eigenaar, werkelijk gebruik en veilige schrijfroute | AS-01/AS-02-modelbesluit |
| Woo/WPML/ACF-versies en bestaande maatwerklogica | Read/write-contract op staging; effecten op vertalingen, attributen, SEO, bundels en voorraad | AS-04 |
| Exact-versie, exports, eenheden en orderdekking | Bronkaart, bevestigde conversies, actualiteits-/reconciliatiebeleid | AS-05 en voorraadpublicatie |
| Amazon-account/app/rollen en gekozen producttypen | Werkelijk opgehaalde schema's, accounttoelating, categorie-/merkbeperkingen en handmatige stappen | Amazon-deel AS-03/AS-06 |
| Bol-account, classificaties, families en v11 | Bevestigde API-scope en product-/offerproef; uitleg van ontbrekende feedback en familiereset | Bol-deel AS-03/AS-06 |
| Productinformatie per beoogde markt | Bronetiketten, toepasselijke taal/document-/claimbeoordeling door verantwoordelijke; geen Amerikaanse regels als EU-bewijs | Publicatie van betrokken producten |
| Verpakking, bundels, batches en logistiek | Werkelijke processen en exacte fasegrens; behoud van bestaande bijzondere producten | Betrokken typen/AS-05 |
| Beheerlast en dienstalternatieven | Vergelijking voor de concrete scope, kosten en foutopvolging inclusief exit | Besluit schaalvergroting |

## 10. Beheer, bewijs en voortgang

Per pakket wordt vastgelegd: scope en uitgesloten delen, opdrachtgever, functioneel eigenaar, uitvoerder, gegevens-/inhoudsbeoordelaar, verbinding/rechten, afhankelijkheden, beslisdatum, testbewijs, risico/terugval, actuele status en één eerstvolgende actie. Namen van functionele eigenaren zijn nog te bevestigen; de AI wordt niet stilzwijgend eigenaar van commerciële gegevens of juridische productbeoordeling.

Een kanaaladapter krijgt een onderhoudsoverzicht met API-/schemaversie, laatste controle, bekende deadlines, foutcodes, rate limits, terugmeldingsmethode en verantwoordelijke. Eisenwijzigingen geven een impactlijst; ze activeren geen ongecontroleerde publicatie. Logs bewaren voldoende taak-/revisie-/bronbewijs zonder sleutels of onnodige persoonsgegevens.

Begin met een nulmeting en vaste meetdefinities: medewerkerstijd voor een product, herstelwerk, dubbele invoer, eerste-aanleveringacceptatie, onbehandelde kanaalfouten, leeftijd van brongegevens, voorraadverschillen en publicaties zonder bevestigd resultaat. Stel verbeterdoelen daarna vast op basis van de gemeten uitgangssituatie. Geen verzonnen doelen of '100% automatisering' als acceptatiecriterium.

Bij iedere oplevering worden deze roadmap, de matrix en het relevante issue bijgewerkt. Een openbare documentatiewijziging kan onderzoek opnieuw openen; een leverancierscase bewijst geen resultaat bij Holomed.

## 11. Besluitenregister

| ID | Besluit dat nodig is | Voorstel / bewijs vóór besluit | Status |
|---|---|---|---|
| B01 | Eerste native bouwvormen | Eenvoudig + echte varianten; bijzondere vormen behouden tot eigen proef | OPEN |
| B02 | Veldeigenaarschap en migratiegrens | Holomed centraal voor gekozen velden; expliciet houden wat voorlopig Woo/Exact blijft | OPEN |
| B03 | Producttypen, variantkenmerken en identifiers | Minimaal getypeerd schema vóór AS-02; proefset, SKU-/GTIN-beleid, regels bij latere identiteitswijziging en conflicten | OPEN |
| B04 | Verpakkingen en bundels | Promotionele relatie, virtuele bundel en fysiek pakket onderscheiden; conversies bevestigen | OPEN |
| B05 | Eerste publicatiepad | FinalVit staging met gekozen talen/velden en accountrechten | VOORSTEL |
| B06 | Eerste marketplace/markt/productcategorie | Werkelijke accounts, geschiktheid en onderhoudsproef; volgorde niet vooruit invullen | OPEN |
| B07 | Voorraad, orders en reserveringen | H01/H03/H04 bron-/dekkingproef, fout- en retourbeleid | OPEN |
| B08 | Directe adapters of externe dienst | Concrete proef en vergelijking van totale beheerlast, kosten en exit | OPEN |
| B09 | Rollen en operationele opvolging | Productfeiten, publicatie en kanaalfouten hebben benoemde eigenaren | OPEN |
| B10 | SEO-uitvoering rc.35 | Wens geparkeerd in #56; afhankelijkheden en livegoedkeuring blijven gelden | GEPARKEERD |

### Voortgang AS-04 en AS-05 · 30 december 2026

[De proef van fase 2](HOLOMED-REGIE-FASE2.md) toetst de centrale voorraadcontrole, herimport, kanaalplafonds, reserveringen en gedeelde componenten met tijdelijke gegevens. De testbeslissing geldt uitsluitend voor de twee taalweergaven in de proef. B07 blijft open. De rekenproef kent geen operationele voorraad toe en legt geen orders vast.

## 12. Vastlegging van deze sessie

- **23 december 2026:** eigenaar vraagt na sparren en breed online onderzoek om dit zorgvuldig vast te leggen en aanvullend onderzoek te plannen. Bestaande implementatie en primaire bronnen zijn opnieuw gecontroleerd; veldmatrix, risico's, fasen, bewijscriteria en open besluiten beschreven.
- **Documentatieopdracht:** geen applicatiecode, versienummer, productieproduct, voorraad of externe listing gewijzigd. De status van deze documentatiewijziging en de definitieve hoofdcommit staan in de bijbehorende pull request.
- **Eerstvolgende inhoudelijke stap:** AS-00, veld- en procescontract met de representatieve proefproducten. Daarna een besluit over B01-B04 en het migratiecontract; native creatie niet vooruit bouwen.
