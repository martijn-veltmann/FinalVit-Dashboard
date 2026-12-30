# AS-01 · Veiligheidswijziging bij WooCommerce-herimport

**23 december 2026 · H02 · concept-PR, niet vrijgeven zonder MariaDB- en migratietests.**

## Hervatten op 30 december 2026

Dit is de ontwikkeltak van [#60](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/60) bij [#57](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/57). De eerdere paragrafen hieronder beschrijven de opeenvolgende bouwstappen. Deze stand vervangt de eerdere beperkingen over uitsluitend hernoemen, de zoekproef en de bewerkingspauze. De portalversie op main is rc.35. Cloud86 en vrijgave blijven afzonderlijke stappen.

### Bewaarde gegevens en wijzigingsrechten

- Nieuwe concepten krijgen een eigen product-ID en per gekozen uitvoering een eigen artikel-ID. Geen afleiding uit een webshopcode, taal of productnaam. Een concept kan zonder EAN, gekoppeld kanaal, hoeveelheid of publicatie worden opgeslagen.
- Een aanvraag hoort bij de oorspronkelijke maker. De unieke sleutel gebruikt `created_by` en `request_id`. De laatste bewerker mag veranderen. Herhaling van de oorspronkelijke aanvraag geeft de bestaande identiteit met de actuele revisie terug. Dezelfde sleutel met andere gegevens blokkeert de tweede aanmaak.
- Een oude **proefdatabase** met de sleutel op `updated_by` blijft gesloten voor nieuwe redactie. De webaanvraag voert geen ALTER uit. Bewaar zo'n database, vergelijk de oorspronkelijke aanvragen met onafhankelijke bronbewijzen en herstel per product de maker in een geïsoleerde kopie. Bij ontbrekend bewijs of botsende sleutels blijft de migratie geblokkeerd. De laatste bewerker bewijst niet wie het concept heeft gemaakt. De rc.35-hoofdversie bevat deze proeftabel nog niet.
- De productkaart bewaart interne naam, optioneel merk, voorlopig producttype en gedeelde netto-inhoud. Een bewerking vereist de verwachte revisie en een bruikbaar product onder dezelfde vergrendeling als de prullenbak. De oude en nieuwe specificatie, bewerker en tijd blijven herleidbaar. Een herhaling met ongewijzigde waarden schrijft geen extra historie.
- Voor merk, type en inhoud betekent een afwezige waarde onbekend. Een expliciete verwijdering van een ingevuld veld blijft herkenbaar als `cleared`. Handmatige gegevens zijn onbeoordeeld. De server bepaalt herkomst en beoordeling. Een positief decimaal getal blijft exact als tekenreeks bewaard. Stuks zijn gehele aantallen. De proef kent geen gewichts-, doos- of voorraadafleiding.
- De invoer ondersteunt één onderscheidend kenmerk en twee tot honderd benoemde uitvoeringen. De onderliggende specificatie kan meerdere assen en expliciete combinaties bevatten. Een bewerking van gedeelde gegevens wijzigt geen historische variantidentiteit. Bewerk nog geen afzonderlijke codes, afwijkende inhoud per unit of bundelcomponenten via deze proef.

### Import en herstel

Bij de eindcontrole moeten de opgegeven variant-ID's en hun parent exact overeenkomen met de aangeleverde objecten. Ontbrekende varianten, dubbel opgegeven ID's, een andere bronsoort, een andere parent of een nieuwe uitvoering onder een al gekoppeld Holomed-concept stoppen de import. Een lege lijst bij een variabel product vraagt eerst onderzoek. Een geldig nieuw Woo-product mag gewoon binnenkomen. De huidige import blijft beperkt tot de bestaande FinalVit-bron. Afzonderlijke accounts mogen nog niet dezelfde brontabel gebruiken.

`HOLOMED_NATIVE_DRAFTS` blijft standaard uit. Zowel catalogus- als mediaroutes controleren de pauze en de eigenaar. Bij een onderbroken eigenaarsmigratie blijven concepten beschermd. Alleen-lezen toegang en de beschermde Woo-herimport blijven beschikbaar. Voorraad, Exact en andere schrijvers hebben eigen bevoegdheden en vereisen afzonderlijke controles vóór vrijgave.

De T12-proef laat na een ijkpunt twee testbeheerders wijzigingen bewaren. Daarna wordt conceptbewerking in **dezelfde build** uitgezet en doorloopt de volledige import een gesimuleerde Woo-aanlevering. De proef vergelijkt identiteit, revisies, kanaalkeuze, status, Exact-koppeling, fysieke en vrije voorraad, tekst, variantfoto en historie. De veranderde Woo-waarneming moet tegelijk aantoonbaar binnenkomen. Downgrade naar ongewijzigde rc.35 is onveilig. Een andere compatibele build, gelijktijdige verbindingen en herstel uit een echte back-up met behoud van latere wijzigingen zijn nog niet bewezen.

### Bediening en acceptatie

De naam wordt automatisch gecontroleerd bij opslaan. Zoeken op SKU of EAN blijft optioneel. De zoekproef neemt ook goedgekeurde centrale namen mee. Bij een gevonden product kan de medewerker het bekijken en teruggaan zonder invoer te verliezen. De browser houdt de invoer in deze pagina vast, ook na een fout. Na een onzekere verzending herhaalt hij uitsluitend het oorspronkelijke verzoek. Na bevestigde opslag en een mislukte verversing haalt hij alleen de bewaarde gegevens op. De huidige controle is geen servergarantie tegen twee verschillende aanvragen voor hetzelfde fysieke artikel.

[Run 52742447299](https://github.com/martijn-veltmann/FinalVit-Dashboard/actions/runs/52742447299) op `355ce35` doorliep validate, MariaDB/auth en browser. De vervolgproef controleert zoeken, een mogelijke dubbeling, toetsenbordfocus, aanmaken en teruglezen in NL/EN/DE, licht en donker, op 320, 390, 820 en 1440 px. De langere NL-proef op 390 en 1440 px controleert ook netwerkherstel, twee bewerkers, varianten, prullenbak, herstel en de gepauzeerde kaart. De [vervolgproef op fe18c1c](https://github.com/martijn-veltmann/FinalVit-Dashboard/actions/runs/52743788544) slaagde. De visuele controle van een langer concept met drie smaken op 390 px liet echter zien dat de terugknop na het bewaren achter de vaste bovenbalk kon vallen. Een aanvullende browsertest kon dit herhalen. De aangepaste proef meet ook of de actieve knop en foutmelding tussen de vaste balken verschijnen. De laatste CI-uitslag hoort bij de exacte commit in de PR.

**Volgende medewerkerproef** — gebruik uitsluitend een geïsoleerde testomgeving met vooraf gecontroleerde gegevens. Laat een collega zelfstandig een eenvoudig concept bewaren, een bekende kandidaat beoordelen, de echte smaakuitvoeringen invoeren, een naam aanpassen en het concept heropenen. Controleer per uitvoering de identiteit, inhoud en kanaalkeuze. Noteer benodigde hulp, fouten en tijd. Een verkeerde variant, onbedoelde publicatie of verlies van invoer stopt de proef. Deze medewerkerproef en een volledige WCAG 2.2 AA-beoordeling zijn nog niet uitgevoerd.

## Historische uitgangssituatie bij de eerste wijziging

In `fv_cat_commit()` deactiveerde de bestaande import alle records in `fv_catalog_master`, `fv_catalog_units` en `fv_catalog_records` vóór het opbouwen van de nieuwe volledige Woo-resultaten. Dit is correct voor een brongebonden Woo-projectie, maar zou een onafhankelijk Holomed-concept zonder Woo-record deactiveren.

## Deze beperkte codewijziging

- Een additieve `fv_catalog_identity_owners`-tabel markeert eigenaren van masters/units expliciet als `woo` of `native`. Bestaande source-recordrelaties krijgen bij import binnen dezelfde transactie een `woo`-markering, zonder een bestaande `native`-markering te vervangen.
- Master- en unit-deactivatie wordt beperkt tot expliciet door Woo beheerde identiteiten. Native records blijven bewaard, ook wanneer ze later een Woo-bronrelatie hebben.
- Deactiveren van `fv_catalog_records` zelf blijft bestaan: een volledige, gecommitteerde bronaanlevering vervangt de bronaanwezigheid.
- Een expliciet `native`-product **met of zonder** Woo-bronrecord blijft actief. De import-upsert slaat centrale native master- en unit-samenvattingen over; bronrecords worden afzonderlijk bijgewerkt.
- Er wordt **nog geen** native product aangemaakt, geen nieuw schema uitgegeven en niets gepubliceerd.

## Bewijs en grenzen

**Niet bewezen:** werkelijke migratie, native creatie en linkflow via UI, gelijktijdige edits, onafhankelijk contract voor meerdere aansluitingen, en compatibele rollback. De toegevoegde MariaDB-proef controleert bronretirement, legacy ownership, native linkbehoud, bron-upsert en het bewaren van native samenvattingen. De testuitslag voor de actuele PR-head blijft apart te verifiëren. De expliciete lokale `native`-eigenaar beschermt de gekoppelde samenvatting tijdens de import. Een formele, gebruikersbeoordeelde native/Woo-linkflow, gescopeerde connectoridentiteiten en historische bronversies ontbreken nog. Bestaande bronrelaties blijven ook in deze versie in `fv_catalog_records` Woo-specifiek en zijn nog niet multi-account genormaliseerd.

**Vereiste testmatrix vóór merge/release:**
1. Bestaande volledige Woo-import: dezelfde actieve en afwezige masters/units/records als eerder.
2. Native-only master en twee units zonder Woo-record: onveranderd actief, met ongewijzigde inhoud.
3. Afgebroken Woo-import: transacties en eerder bewaarde data intact.
4. Woo-bronobject vervalt in een volledig en bewezen snapshot: alleen brongebonden status wijzigen, historisch record bewaren.
5. Native master krijgt een Woo-link: import mag centrale identiteit en goedgekeurde wijzigingen nooit wissen.
6. Rollback met een geaccepteerde wijziging ná het oorspronkelijke migratiecheckpoint.

De eerste vier zijn voor deze beperkte wijziging; 5 en 6 blijven harde **AS-01 releasegates**. Zonder hun oplossing mag niemand deze patch als volledig werkend native productbeheer presenteren.

**Releasebeleid:** deze branch is nog geen afzonderlijke portalrelease en krijgt pas bij bundeling met de definitieve AS-01-functionaliteit en geslaagde tests een passend, in alle bestanden consistent versienummer conform AGENTS.md. Live data, Cloud86 en issue #56/B10 blijven onaangeroerd.

## Aanvullende ontwikkelproef · native conceptkern

Dezelfde concept-PR bevat inmiddels een **niet-gepubliceerde** `portal-catalog-native.php`-kern met getypeerde, expliciet geselecteerde variantopties, native product-/unitidentiteiten, onbekende voorraad en lege kanaalselectie. De aanvraag wordt per beheerder met een 32-tekens token gededupliceerd: exact herhalen retourneert dezelfde identiteiten, een afwijkend tweede verzoek met dezelfde token wordt geweigerd. Verborgen/ongeldige extra productvelden worden niet stilzwijgend genegeerd.

De bestaande `catalog.php`-authenticatie en Origin/headercontroles blijven van toepassing op een nieuwe `native_draft_create`-actie. De voorgestelde interface in `holomed-catalog.js` gebruikt een begrijpelijke eenvoudige of variabele conceptflow in NL/EN/DE; huidige interfaceproef is **nog geen volwaardige editor of medewerkeracceptatie**. Geen publicatie, import naar Woo, prijs-/voorraadaanpassing of marktplaatskoppeling.

**Nieuwe checks:** de bestaande MariaDB-auth-test draait ook de native-only bronisolatie-, linkbehoud-, getypeerde variant- en request-id-retryproeven; de responsive Chrome-workflow controleert een eenvoudig en een variabel concept met uitsluitend fixtures. Werkelijke testuitkomsten zijn uitsluitend de groene status van de *laatste* PR-head, niet van eerdere commits.

**Nog noodzakelijk vóór release:** eigen herstelbare conceptbewerking met revisie-/conflictcontrole, organisatie-/connector-scope, meertalig feitenmodel, volledige import-/rollback- en historische compatibiliteitstests, een echte keuze voor veldverantwoordelijkheden, medewerkerbediening op desktop/tablet/mobiel, readback en versiebeheer. Een demo-flow bewijst geen gereed assortiment.


## Conceptwijzigingen en revisiebewijs

De native kern bewaart het **oorspronkelijke verzoekhash** onafhankelijk van de bewerkbare revisie. Dat betekent dat opnieuw verzenden van dezelfde oorspronkelijke `request_id` ook na een latere naamwijziging dezelfde product-/unitidentiteiten teruggeeft, zonder de geaccepteerde wijziging terug te draaien. Bij hetzelfde aanvraag-ID met een andere initiële payload volgt een conflict.

De eerste beheeractie `native_draft_rename` beperkt zich bewust tot de gedeelde **interne conceptnaam**. De variantassen, opties, unit-IDs, externe IDs en operationele gegevens worden daarbij niet gewijzigd. De server verlangt de exacte verwachte conceptrevisie, vergrendelt de relevante draft/masterregels en bewaart de oude en nieuwe specificatie met bewerker in `fv_catalog_native_history`. Een verouderde revisie geeft HTTP 409, geen stille overschrijving.

De productdetail-API levert voor native records een afzonderlijke conceptrevisie; de invoerinterface kan deze naam onder hetzelfde product bewerken. Dit is niet het eindontwerp: volgende stappen zijn herstelbare bewerking van bewezen kenmerken, gecontroleerd toevoegen/verwijderen van echte varianten met historische identiteit, organisatierechten, revisiecontrole voor alle wijzigingen en medewerkersacceptatie.

**Geen release- of productiebewijs:** deze code is voorlopig uitsluitend een concept-PR. De actuele browser-/MariaDB-CI moet op de definitieve head worden beoordeeld.

## Afgeschermde uitrol en compatibele terugval

De nieuwe `catalog.php`-native schrijfroutes staan **standaard uit**. Alleen de expliciete serveromgevingvariabele `HOLOMED_NATIVE_DRAFTS=1` opent deze routes voor geautoriseerde beheerders; anders levert de API `catalog_native_disabled` en toont het assortiment geen knop voor nieuwe native concepten. Bij een pauze blijven bestaande native identiteiten, conceptgegevens, varianten en historie leesbaar; de catalogus-API weigert ook overige op een native product gerichte redactiewijzigingen. WooCommerce-bronimports blijven werken met de veilige expliciete eigenaarslaag.

Dit is een **voorbereide veiligheidsrem, geen productie-uitrol**. Toegang en omgeving mogen pas na stagingbewijs en expliciete toestemming worden geconfigureerd. Een terugkeer naar de **ongewijzigde rc.34-applicatie** is na native creatie nog altijd **niet veilig**, omdat de oude importer native records kan deactiveren. Terugval moet naar een vooraf geteste compatibele build die deze import-/eigenaarbeveiliging behoudt, met alle ná het migratiecheckpoint geaccepteerde writes behouden. De nieuwe volledige-snapshot-MariaDB-proef controleert synthetische Woo-retirement, native-overleving, na-checkpoint geaccepteerde naamswijziging en voorraadbehoud, maar is geen complete productiehersteloefening.

De huidige schakelaar dekt deze `catalog.php`-redactieroutes; andere modules met hun eigen schrijfpaden vragen nog aparte controle vóór vrijgave. Niet claimen dat alle native mutaties wereldwijd worden gepauzeerd.

## Nieuwe-productcontrole op duplicaten

Voor de native conceptinvoer is een **alleen-lezen kandidaatzoekroute** toegevoegd: `GET catalog.php?lookup=...` (beheerdersrechten vereist). De zoekfunctie neemt naam, SKU en GTIN mee en toont maximaal tien mogelijke treffers plus totaal aantal. Historische producten en prullenbakrecords worden herkenbaar getoond; ze worden niet automatisch samengevoegd of uit de prullenbak teruggezet. Een SKU-/GTIN-match is een kandidaat, geen bewijs dat artikel of verpakking werkelijk hetzelfde is.

De nieuwe interface kan de zoekresultaten vóór conceptinvoer tonen. Zijn er kandidaten, dan is een expliciete bevestiging nodig om tóch een nieuw concept op te slaan. De huidige proef ondersteunt nog geen automatische barcodecamera of server-afgedwongen ontduping; het is een gerichte UX-controle, geen garantie dat dubbele catalogusrecords onmogelijk zijn.

**Nieuwe testgrenzen:** synthetische Woo-proef op exact SKU/GTIN met voorloopnullen, historisch bronrecord na volledige herimport, native naamzoekfunctie en browserproef waarin eerst gevonden kandidaten worden beoordeeld.

## Stopregel voor onverwachte bronkrimp (24 december 2026)

De bestaande complete Woo-broncommit is nu verder afgeschermd. Een leeg kandidaat-snapshot wordt geweigerd met `source_snapshot_empty`. Als minstens twintig producten in de laatst actieve Woo-bronset bestaan, en de nieuwe volledige kandidaat minder dan de helft bevat, wordt de import geweigerd met `source_snapshot_shrink`. Wanneer de importcontroller expliciet in fase `commit` zit, wordt bovendien het beoogde productaantal tegen het daadwerkelijk gestagede aantal gecontroleerd (`source_snapshot_mismatch`). Deze controles vinden plaats vóór het deactiveren van bestaande bronrecords en zijn bedoeld om onverwachte massale verdwijningen bij bron- of connectorproblemen te voorkomen.

De limiet is bewust fail-closed en **geen** inhoudelijk oordeel dat WooCommerce-producten nooit massaal mogen worden verwijderd. Legitieme grote assortimentsverminderingen vereisen eerst een afzonderlijk ontworpen, goedgekeurde en geverifieerde workflow. De synthetische MariaDB-proef controleert een lege kandidaat en een terugval van 22 naar 1 product, naast behoud van een eerder geaccepteerde native bewerking. Deze implementatie en tests blijven op concept-PR #60; **geen staging- of productiebewijs**.

## Extra migratieproef: ontbrekende eigenaarsmarkering

Bij een native product dat later een Woo-bronrelatie krijgt kan een onafgemaakte migratie de expliciete `native`-eigenaarsrij verliezen. De import herstelt nu eerst de native master- en unit-eigenaarsstatus vanuit de duurzame `fv_catalog_native_drafts` en `fv_catalog_native_unit_selectors` en verwerkt pas daarna overige Woo-bronrecords. Daarmee mag een generieke Woo-upsert deze native identiteit niet stilzwijgend overnemen.

De nieuwe MariaDB-regressieproef verwijdert bij een synthetisch native product beide eigenaarsmarkeringen nadat een Woo-bronlink is vastgelegd. Vervolgens test hij of een volledige nieuwe Woo-import de eigenaar, geaccepteerde productnaam, revisie en voorraad behoudt. Dit is bescherming bij een specifiek migratiegat, **geen** volledige bewezen herstelprocedure voor alle producttabellen of productieback-ups. De actuele commit moet nog door de CI zijn bevestigd.
