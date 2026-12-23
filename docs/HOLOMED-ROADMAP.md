# Holomed Intelligent Business Management — leidend ontwikkelplan

**Vastgelegd: 14 december 2026.** Status: richting door Martijn bevestigd; technische uitwerking en prioritering hieronder zijn het werkplan. Dit document is de centrale route voor ontwikkelaars en AI-sessies. Lees het vóór elke wijziging en actualiseer de status bij oplevering. Het is geen toestemming om alle genoemde acties uit te voeren.

## Start hier in ChatGPT Work

### Vaste startprompt voor een nieuwe sessie

> Werk verder aan Holomed Intelligent Business Management in GitHub-repository martijn-veltmann/FinalVit-Dashboard. Lees op de actuele main eerst AGENTS.md en docs/HOLOMED-ROADMAP.md, inclusief de laatste logregels. Controleer open PR’s, bestaande implementatie en het laatste productiebewijs. Lees bij tracking ook docs/FINALVIT-TRACKING-AUDIT.md. Volg mijn huidige opdracht. Meld kort wat live is, wat nog bewijs vraagt en welke stap je nu oppakt. Ga bij ‘ga door’ verder binnen de afgesproken opdracht. Houd bij een blokkade de andere goedgekeurde werkstromen in beeld. Vraag alleen om ontbrekende beslissingen of noodzakelijke toegang. Schrijf kort Nederlands. Werk na elke mijlpaal de actuele stand en het log bij met datum, werkpakket, bewijs, open punt en eerstvolgende actie. Neem geen klantgegevens of geheimen op.

### Projectbeschrijving

Holomed beheert de groothandel en ontwikkelt één meertalig bedrijfsportaal voor assortiment, klanten, bestellingen, voorraad, logistiek, finance en marketing. FinalVit blijft de internationale WooCommerce-winkel. Levertraan.nl wordt de eerste eigen, zelfstandig uitrolbare webshop. Holomed beheert gedeelde productgegevens met ruimte voor eigen prijzen, teksten en zichtbaarheid per kanaal.

Verzamel gegevens automatisch bij de bron. Gebruik dezelfde definities en peildatum in alle schermen. Toon per kanaal de herkomst, actualiteit en ontbrekende gegevens. Behoud bij uitval de laatste bekende waarden met een waarschuwing. Het Actiecentrum koppelt analyses aan taken, besluiten en meetbare resultaten. AI-uitvoering volgt pas na validatie en passende toestemming.

### Actuele stand op 21 december 2026

Deze samenvatting vervangt oudere statusmeldingen voor dezelfde onderdelen. De logregels blijven de historische onderbouwing.

- **1A · Dagelijkse gegevens.** FinalVit automatisch 19 en 20 december 13/13. Op 21 december mislukte Woo om 05.00 uur. Handmatig hersteld om 10.15 uur op rc.15. Detailstatus hieronder.
- **1B · D04/T03.** [PR #30](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/30) gemerged, alle CI-jobs geslaagd, rc.15 live bevestigd door eigenaar. Historische lijnen 2023–2025 en actuele 2026-reeks elk 12/12 zichtbaar. Dagronde 05:00 als success zichtbaar; onafhankelijke Woo-databasecontrole van gisteren en vandaag op dezelfde peildatum sluit aan. Jaarbedrag blijft bekend deel; volledige reconciliatie, Mollie en persoonlijke opslagmelding open.
- **1B · T01–T04 blijft prioriteit.** Laatst vastgelegd zijn GTM web v23 en server v5, met vier webconcepten en drie serverconcepten. Controleer eerst of dit nog klopt. Consent, ontdubbeling en aansluiting WooCommerce, GA4 en Ads blijven open. Laat concepten geparkeerd tot gecontroleerde tests en akkoord. Zie [trackingaudit](FINALVIT-TRACKING-AUDIT.md).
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
| H02 P1 | Centrale productmaster | EAN/varianten/merk, leveranciers, B2B- en kanaalprijzen/zichtbaarheid, vertaalde content; stabiele ID-mapping, duplicaten gecontroleerd; geen prijswijziging in live shop. |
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

### 2026-12-21 · Productiecontrole D04 en Shopping op staging

#1531 handmatig 10.20 Nederlandse tijd 13/13, GA4-landen bevestigd. Eigenaar meldt pull en deploy. Controle na herladen in twee vensters op mijn.finalvit.com toont nog rc.15 in zijbalk en serverfooter. Worker recent actief. Vergelijk Cloud86 Git-commit met ec81d6e en controleer doelmap. rc.16 en automatische herkansing nog niet live aangetoond.

Staging Google Shopping 19103 EN en 19525 NL. Oorspronkelijke XML per taal 39 unieke ID’s, Butter Oil numeriek, smaken hergebruiken ouderfoto. AdTribes meldt ontbrekend land ondanks NL bij beide get-feed resultaten. Geen landwijziging. Alleen google_feed_image gewijzigd, alle twintig velden teruggelezen. Voorlopige selectie voor cod liver oil op basis van mediagegevens, nog visueel controleren.

| SKU | Product-ID’s | Geselecteerde media-ID | Vorige waarden in dezelfde volgorde |
|---|---|---:|---|
| GPR-CBO-CAP-120 | 11851, 18280 | 20940 | leeg, 18285 |
| GPR-FSLO-UNF-CAP-120 | 11853, 18225 | 20942 | 4513, 18226 |
| GPR-FCOB-CIN-GEL-188ML | 10740, 18459 | 16368 | afwezig, afwezig |
| GPR-FCOB-CHO-GEL-188ML | 10739, 18458 | 16369 | afwezig, afwezig |
| GPR-FCOB-UNF-GEL-188ML | 10741, 18460 | 16378 | afwezig, afwezig |
| GPR-FCLO-ORA-LIQ-176ML | 11835, 18650 | 18789 | afwezig, afwezig |
| GPR-FCLO-CIN-LIQ-176ML | 11833, 18648 | 18794 | afwezig, afwezig |
| GPR-FCLO-ORA-CAP-120 | 17946, 18057 | 10613 | afwezig, afwezig |
| GPR-FCLO-UNF-LIQ-176ML | 11834, 18649 | 11832 | afwezig, afwezig |
| GPR-FCLO-UNF-CAP-120 | 17945, 18056 | 18777 | afwezig, afwezig |

Eindcontrole op staging. Voor de acht varianten geeft AdTribes een numerieke waarde letterlijk door. Deze zestien Shopping-velden bevatten daarom de volledige staging-URL van de vermelde bijlage. De twee eenvoudige producten gebruiken de media-ID. Bij livegang de URL uit de productieomgeving bepalen, geen staging-URL overnemen. Beide feeds opnieuw gegenereerd. XML-parser bevestigt per taal 39 unieke product-ID’s en 39 unieke HTTPS-afbeeldingslinks. De 38 aanwezige GTIN’s per taal hebben geldige controlecijfers. DUOPACK staat zonder GTIN met identifier_exists=no. Prijzen, beschikbaarheid, merken, categorieën, labels en eenheden gelijk na normalisatie van spaties. Alle tien geselecteerde bronbestanden geladen, visuele controle en Google-acceptatie nog open. Bij terugdraaien vorige waarden herstellen, ontbrekende velden weer wegnemen en uitsluitend deze feeds regenereren.

Op staging liepen ook andere Action Scheduler-taken waaronder AffiliateWP en RewardsWP. Geen nieuwe uitbetalingen of SMTP-logregels aangetroffen bij de controle. Uitgaande koppelingen en mailisolatie afzonderlijk controleren. Geen live winkelwijziging. Portaal bleef bij hercontrole rc.15.

### Vervolgcontrole 21 december 2026 · productie en Shopping

Na de nieuwe deployment toont mijn.finalvit.com zowel in de navigatie als in de voettekst v0.7.0-rc.16. Dashboard en Actiecentrum laden. Laatste succesvolle Woo-run om 10.20 was handmatig en dateert van vóór deze verificatie. Automatisch herstel nog niet in productie waargenomen.

Visuele controle van de tien gekoppelde beelden op staging. Negen passen bij hun variant, inclusief de drie gels van 188 ml, sinaasappel en kaneel van 176 ml en de vier capsulevarianten. **Blokkeer overname van foto 11832** voor GPR-FCLO-UNF-LIQ-176ML (11834 en 18649). De doos toont 180 ml ondanks de bestandsnaam met 176 ml. Onder de bekeken alternatieven geen geschikte losse, duidelijk leesbare 176 ml-foto. Controleer fysieke voorraad en gebruik een passende originele foto. Geen etiket of inhoud aanpassen op basis van de bestandsnaam. De stagingkoppeling staat nog op 11832. JPG-bronnen 18777, 18789 en 18794 meenemen in WebP- en naamcontrole.

AdTribes op staging controleert in includes/Classes/Abilities.php regel 1677 met empty($feed->country). De klasse in includes/Factories/Product_Feed.php leest country via __get (regel 377) zonder __isset. Dat verklaart de foutmelding bij gevulde NL-waarden. Controleer na een pluginupdate opnieuw. Geen leverancierscode of doelland gewijzigd. Merchant Center nog niet getest.

Mollie, Sendcloud, FunnelKit Automations en WP Mail SMTP inactief. AffiliateWP en RewardsWP actief. Algemene blokkade van uitgaande mail en externe taken niet aangetoond. Geen wachtrij gestart bij deze vervolgcontrole. Vóór nieuwe generaties uitgaand verkeer verifiëren.

### 21 december 2026 · vervanging neutrale levertraan op staging voltooid

De eigenaar leverde media 20943 aan (2026/12/green-pasture-cod-liver-oil.webp, 1254 × 1254). Fles en doos tonen beide 176 ml. Deze bijlage vervangt 11832 in de tabel hierboven voor 11834 en 18649. Alleen google_feed_image per variant aangepast en teruggelezen. Voor volledig herstel blijft de oorspronkelijke waarde afwezig. De tussenversie met 180 ml niet publiceren. Vier ontbrekende Engelse alt-teksten toegevoegd en teruggelezen (18777, 20940, 20942, 20943). Bij herstel alleen de toegevoegde velden verwijderen indien nog ongewijzigd.

Geen lopende of binnen drie minuten verschuldigde taken bij de voorcontrole. Alleen 19103 en 19525 met async=false aangevraagd. Geen algemene wachtrij gestart. Algemene mailisolatie blijft onbevestigd. Na status ready om 11.06.17 en 11.06.26 volgens AdTribes zijn beide XML-bestanden opnieuw uitgelezen. Per taal 39 unieke SKU’s en 39 unieke HTTPS-beeldlinks, inclusief 20943 bij GPR-FCLO-UNF-LIQ-176ML en zonder oude foto. De teller 224 in list-feeds geeft niet het werkelijke aantal XML-items weer. Prijs, beschikbaarheid, GTIN, merk, eenheidsmaat en Google-categorie gelijk per SKU na normalisatie van spaties.

Alle 17 GPR-SKU’s hebben gelijke beeldlinks tussen talen (12 WebP, 5 JPG). Tien geselecteerde varianten visueel beoordeeld. Totaal EN 26 WebP, 7 JPG, 6 PNG en NL 27 WebP, 6 JPG, 6 PNG. Vergelijk vóór harmonisatie de verschillende beeldlinks van BIO-ALK-STRIP, BIO-ALK-S-POW-250GR, MED-LAU-MON-PEL-227GR en BIO-CAL-CRM-100ML. WebP-conversie blijft open. Geen live wijzigingen of inzending bij Google.

### 21 december 2026 · vier beeldparen en WebP-poging op staging

Visuele vergelijking EN en NL. Alkala S 250 g, Lauricidin 227 g en Calendula 75 ml tonen per paar hetzelfde product en dezelfde compositie. De code BIO-CAL-CRM-100ML wijkt af van de tube, maar titel en eenheidsmaat zijn in beide XML-bestanden correct 75 ml. Geen SKU wijzigen. Alkala N toont verschillende verpakkingen met hetzelfde bereik pH 5,2–7,4. EN 2910 is 450 × 450 JPG, NL 18493 is 1080 × 1080 WebP. Voor gelijkstelling eerst bepalen welke verpakking wordt verzonden.

Openstaande JPG-bronnen 18777, 18789, 18794, 20780 en 19030 (NL 19031 deelt hetzelfde bestand). EWWW gaf een ongeldige reactie bij Enkel WebP voor 18777. De optie ewww_image_optimizer_webp is teruggezet en leeg teruggelezen. Alternatieve eenmalige Code Snippets-opdracht 84 meldde uitvoering maar geen nieuwe bijlagen of status aangetroffen. Laatste media-ID 20943. Snippet inactief, scope single-use. Controleer op losse bestanden vóór een nieuwe poging. Geen feedlinks aangepast. Alleen geverifieerde WebP-kopieën gebruiken en daarna beide XML-bestanden opnieuw toetsen.

### 22 december 2026 – Green Pasture WebP op staging bevestigd

Snippet 85 eenmalig uitgevoerd en inactief. WebP-bestanden en beide gebruikte 1024-varianten gecontroleerd. De tien google_feed_image-waarden zijn teruggelezen. AdTribes-taken 238406–238409 voltooid. EN 19103 en NL 19525 opnieuw uit XML gecontroleerd, elk 39 unieke producten en 39 unieke hoofdlinks. Per taal 17/17 GPR-hoofdafbeeldingen WebP (was 12/17). Alleen de vijf beoogde image_link-velden per taal verschillen bij vergelijking van productvelden met genormaliseerde witruimte. Originele bestanden behouden. Geen livewijziging of indiening bij Google.

Voor herstel de oude waarden per staging-product terugzetten en beide feeds opnieuw genereren.

| Product-ID | SKU | Oude waarde | Nieuw media-ID |
|---|---|---|---|
| 11631 | GPR-FSLO-ORA-LIQ-176ML | 20780 | 20951 |
| 11704 | GPR-HYD-BALM-59ML | 19030 | 20952 |
| 11833 | GPR-FCLO-CIN-LIQ-176ML | https://staging.finalvit.com/wp-content/uploads/2025/11/cod-liver-176ml-cinnamon-1.jpg | 20950 |
| 11835 | GPR-FCLO-ORA-LIQ-176ML | https://staging.finalvit.com/wp-content/uploads/2025/11/cod-liver-176ml-orange.jpg | 20949 |
| 17945 | GPR-FCLO-UNF-CAP-120 | https://staging.finalvit.com/wp-content/uploads/2026/04/flco_neutral.jpg | 20947 |
| 18056 | GPR-FCLO-UNF-CAP-120 | https://staging.finalvit.com/wp-content/uploads/2026/04/flco_neutral.jpg | 20947 |
| 18317 | GPR-HYD-BALM-59ML | 19031 | 20952 |
| 18463 | GPR-FSLO-ORA-LIQ-176ML | 20780 | 20951 |
| 18648 | GPR-FCLO-CIN-LIQ-176ML | https://staging.finalvit.com/wp-content/uploads/2025/11/cod-liver-176ml-cinnamon-1.jpg | 20950 |
| 18650 | GPR-FCLO-ORA-LIQ-176ML | https://staging.finalvit.com/wp-content/uploads/2025/11/cod-liver-176ml-orange.jpg | 20949 |

De drie URL-koppelingen per taal gebruiken de volledige nieuwe WebP-URL. De overige twee gebruiken het media-ID. Bij de controle verwerkte de stagingwachtrij ook bestaande WooCommerce-, AffiliateWP-, RewardsWP- en taxonomietaken automatisch. Controleer de vier eerder gemelde afwijkingen afzonderlijk op beeldinhoud voor vrijgave.

### 22 december 2026 · FinalVit T01–T04 en D04

Portaal rc.16 gecontroleerd. Automatische ronde #1696 om 05.00 uur werkte 12 van 13 bronnen bij, inclusief Woo, Merchant Center en de trackingrapporten. Facebook Insights bleef op 21 december 10.20 uur. Oorzaak en automatische herkansing niet aangetoond. Merchant Center-status bewijst geen acceptatie van staging.

24 november t/m 21 december, 74 betaalde Woo-orders tegenover 63 GA4-aankoopevents. 62 exacte ID-matches, 12 zonder match in het rapport, één ID met meerdere purchases en één afwijkende eventdatum. GA4 view_item heeft positieve somwaarde in dit gemengde tijdvak. Isoleer 16 december en later voor productvelden en aankoopcontrole. Ads PURCHASE apart beoordelen, geen causale ROAS. Controleer consent en deduplicatie zonder events opnieuw te sturen.

Woo rechtstreeks opnieuw uitgelezen over 16–21 december op lokale betaaldatum, positieve processing/completed. Acht van negen met lokale marker. Onderzoek de CPC-gelabelde uitzondering van 18 december eerst in GA4 op ID en datum. Geen bewijs voor gemiste Ads-conversie. Dagelijkse controle loopt t/m 29 december. Geen productieaanpassingen.

Shopping opnieuw visueel beoordeeld. Drie gelijke beeldparen wachten op goedkeuring voor harmonisatie op staging. Alkala N blijft apart totdat de geleverde verpakking vaststaat.

### 22 december 2026 · Drie Shopping-beeldparen bevestigd op staging

Snippet 86 eenmaal aangevraagd. Zes google_feed_image-velden teruggelezen. Voor herstel per product de volgende oude media-ID’s gebruiken en de feeds opnieuw genereren.

- Alkala S 11680 van 17723 naar 18402, 18399 bleef 18402.
- Calendula 11820 van 19070 naar 19067, 18142 bleef 19067.
- Lauricidin 11799 van 19047 en 18147 van 19046 naar WebP 20954.

XML 19103 en 19525 opnieuw geparseerd. Beide 39 unieke SKU’s en 39 unieke hoofdlinks. EN 32 WebP, NL 33. Alleen BIO-ALK-STRIP verschilt nog per taal. Alleen de vier beoogde hoofdlinks veranderden bij vergelijking van productvelden met genormaliseerde witruimte. Stagingwachtrij toonde ook automatische Meta-feedtaken. Geen handmatige Meta-opdracht, livewijziging of indiening bij Google. Controleer de geleverde Alkala N-verpakking voor verdere harmonisatie.

### 22 december 2026 · Besluit Alkala N

De eigenaar wil BIO-ALK-STRIP in beide talen definitief verwijderen. De beeldkeuze vervalt. Eerst op staging de permanente 301 per taal testen en vervolgens alleen de twee stripproducten verwijderen. Controleer daarna beide feeds op 38 SKU’s met behoud van het poeder. Oude bestellingen en media behouden. Productie afzonderlijk behandelen.

- EN 11666 /product/alkala-n-indicator-strips/ → 11849 /product/alkala-n-powder-with-zinc/
- NL 18491 /nl/product/alkala-n-indicatorstrips/ → 18286 /nl/product/alkala-n-poeder-met-zink/

ID’s en paden op staging bevestigd in WooCommerce en Shopping. Redirect aangevraagd, uitvoering en verwijdering nog open.

### 22 december 2026 · Teststrips op staging verwijderd en feeds gecontroleerd

Snippet 87 is ingesteld op 301. Voor en na de definitieve verwijdering van 18491 en 11666 leverden beide oude URL’s de juiste poederpagina in hun eigen taal op. De HTTP-status van de tussenstap is niet afzonderlijk gemeten. Beide poederproducten blijven gepubliceerd.

Na regeneratie van 19103 en 19525 is alleen BIO-ALK-STRIP verdwenen. XML per taal 38 unieke SKU’s en 38 unieke hoofdafbeeldingen, waarvan 32 WebP. Alle 38 beeldlinks komen per SKU overeen tussen talen. Overige productvelden gelijk aan de vorige versie per taal na normalisatie van witruimte. Geen livewijziging of indiening bij Google.

### 22 december 2026 · Alle 38 Shopping-hoofdlinks op staging in WebP

Snippet 88, zes kopieën en twaalf google_feed_image-waarden teruggelezen. AdTribes 19103 en 19525 opnieuw gegenereerd. XML per taal 38 unieke SKU’s, 38 unieke WebP-hoofdlinks, alle 38 per SKU gelijk tussen talen. Alle zes nieuwe bestandsnamen kloppen inclusief verkleinde uitvoer. Geen andere veldverschillen ten opzichte van de vorige XML per taal na normalisatie van witruimte. Herstel via onderstaande oude media-ID’s per product en daarna feeds opnieuw genereren.

| SKU | Product-ID → oude media-ID | Nieuwe media-ID |
|---|---|---|
| ECO-PEC-C-POW-454GR | 10719 → 4324, 18230 → 19506 | 20957 |
| ECO-PEC-CLR-CAP-180 | 11679 → 13544, 18170 → 18172 | 20958 |
| BIO-LIP-VIS-CAP-120 | 11750 → 4533, 18272 → 18273 | 20959 |
| BIO-PCH-LIQ-100ML | 11777 → 4625, 18067 → 18069 | 20960 |
| BIO-PRO-CRM-75ML | 11802 → 4239, 18153 → 18154 | 20961 |
| ORG-KAL-CAP-120 | 11806 → 4232, 18203 → 18204 | 20962 |

Bestaande aandachtspunten zijn de schrijfwijze 100ml versus 100 ml bij vier producten en de duoverpakking zonder GTIN met identifier_exists=no. Geen livewijziging of indiening bij Google. Merchant Center-acceptatie nog open.

### 22 december 2026 · Inhoudelijke Shopping-controle op staging

XML 19103 en 19525 opnieuw gelezen. Beide hebben 38 unieke SKU’s, 38 unieke productlinks en dezelfde 38 WebP-hoofdlinks. Alle 76 checkout-ID’s komen overeen met gepubliceerde Woo-producten of varianten op SKU, WPML-taal, opgeslagen prijs en voorraadstatus. Per taal 37 unieke GTIN’s met geldige controlecijfers. Acht smaakvarianten verdeeld over drie groepen met afzonderlijke smaaklinks. Geen checkout uitgevoerd.

Voor vrijgave in beide talen corrigeren en opnieuw toetsen:

- Propolis en Arnica (11802, 18153, 11824, 18189) bevatten 75 ml. Alleen de prijsbasis naar 100 ml wijzigen, bij € 9,75 dus € 13,00 per 100 ml.
- Great Lakes 19516 en 19517 hebben in Woo elk twee verplichte identieke componenten (19328 respectievelijk 19348). Nu is_bundle=yes en identifier_exists=no. Voor winkelmultipack multipack=2, GTIN van enkel artikel 322654002125, bundelmarkering en ontkenning verwijderen, totaal 908 g behouden. Titel 2 × 454 g, verkoopoproep uit beschrijving.
- GPR-FSLO-ORA-LIQ-176ML heeft Engelse titel en beschrijving in NL. Controleer smaak vóór vermelding. Ook NL-capsuletitel verduidelijken. Verwijder winkelnaam uit de twee titels met FinalVit. Controleer product_type met dubbel gecodeerde ampersand in 11 regels per taal en schrijfwijze 100 ml bij vier producten.
- Categorie 525 heroverwegen bij kokosolie en kokosghee. Mondspoeling specifieker indelen onder 3040. Beide feeds land NL, internationale dekking afzonderlijk toetsen.

Google-bronnen [prijsbasis](https://support.google.com/merchants/answer/6324490), [multipack](https://support.google.com/merchants/answer/6324488), [productcodes](https://support.google.com/merchants/answer/160161). Alleen controle. Geen wijzigingen aan webshop of feeds. Google-acceptatie en overeenstemming met live landingspagina’s blijven open.

### 22 december 2026 · Besluit over bundels en Shopping

De eigenaar kiest voor tijdelijke uitsluiting van GLW-COL-HYD-POW-454GR-455 in Google Shopping. Het eerdere multipackvoorstel vervalt. Woo-producten en losse verpakking behouden. Holomed moet bundels later centraal samenstellen en per verkoopkanaal genereren. Geen automatische publicatie.

Voorbereid voor staging 19103 en 19525 via adt_product_feed_xml_product. Acceptatie na goedkeuring en regeneratie vereist 37 identieke SKU’s, 37 WebP-links, behoud van prijs en voorraad, Propolis en Arnica 75 ml per 100 ml, uniforme basiseenheden, roggenleverolie vertaald, winkelnaam uit twee titels en XML-tekens één keer gecodeerd. Sinaasappelsmaak bevestigd via ingrediënten op staging. Mondspoeling 3040, kokosolie en de kokosolie-boteroliemix als bakolie 2126. Terugdraaien door het specifieke filter te deactiveren en beide feeds opnieuw te genereren. Nog niet uitgevoerd.

### 22 december 2026 · Eindcontrole Shopping-filter 89 op staging

Na activering en hergeneratie van 19103 en 19525 is uitsluitend GLW-COL-HYD-POW-454GR-455 uit de XML verdwenen. Beide DUOPACK-producten en beide losse verpakkingen blijven gepubliceerd in WooCommerce. Per taal 37 unieke SKU’s, 37 unieke WebP-hoofdlinks en 37 unieke GTIN’s met geldige controlecijfers. Gelijk per SKU tussen talen voor GTIN, prijs, voorraadstatus, inhoud, prijsbasis, afbeelding, categorie en merk. Geen prijs- of voorraadwijzigingen ten opzichte van vóór de ingreep.

Arnica en Propolis elk 75 ml voor € 9,75 met basis 100 ml. Vier EN-schrijfwijzen geharmoniseerd. Gecontroleerd in XML per taal 10 gecorrigeerde producttypen en 3 categorieën, plus EN één titel en NL vier titels en twee beschrijvingen. Filter 89 is beperkt tot staging en deze twee feeds. Geen productieaanpassing of verzending naar Merchant Center. Bij terugdraaien filter deactiveren en beide feeds regenereren.

### 22 december 2026 · Voorbereiding productie Shopping

[Concept voor beeldoverdracht en veldwijzigingen](FINALVIT-SHOPPING-CONCEPT.json) · 22 december 2026 · Alleen documentatie, geen uitvoerbare configuratie. De XML is met een onafhankelijke XML-parser gelezen. Proefvergelijking na normalisatie van de host en uitsluiting van twee SKU’s per taal geeft 37/37 overeenkomende vermeldingen per taal. De terugtest van 116 EN- en 134 NL-veldwijzigingen herstelde alle oorspronkelijke veldwaarden in het geheugen. Geen herstel op WordPress getest.

23 december · Beide livefeeds vernieuwd. PectaSol-C poeder 454 g uitverkocht op live. Simulatie met behoud van livevoorraad en ongewijzigde labels geslaagd. Om 09.16 uur Amsterdam stonden beide stagingacties op pending voor 11.42.56 uur. Beide XML-bestanden ongewijzigd met 37 artikelen. Eenmalige nacontrole ingepland voor 12.45 uur. Merchant Center verwerkte om 00.00 CET voor beide livebronnen 39 regels, 0 nieuw, alle kenmerken herkend en geen bestandsproblemen. 77 vermeldingen en 1 gearchiveerd, 8 niet getoond. Beide Google-regels voor ECO-PEC-C-POW-454GR tonen nog op voorraad. WooCommerce en de livefeeds van 00.16 melden uitverkocht. 

23 december 2026 · Na expliciet akkoord beide Merchant Center-bronnen GS-feed-en-FinalVit en GS-feed-NL-FinalVit van 00.00 naar dagelijks 03.00 Europe/Amsterdam gezet. Beide schema’s na herladen bevestigd. Geen handmatige ophaling of webshopwijziging. Eerste verwerking nog onbevestigd. Controle gepland 24 december 06.15, inclusief voorraad PectaSol-C 454 g in beide talen. Bij terugval van alleen deze planningswijziging na akkoord beide tijden terug naar 00.00. Behoud 03.00 bij een afzonderlijke feedrollback.

[Overgang, verschillen per SKU, Merchant Center-controle en terugvalplan](FINALVIT-SHOPPING-OVERGANG.md). Alleen uitlezen en lokale simulatie. Geen livewijziging. 39 → 37 per taal. Acht numerieke beeldvelden live. 14 van 37 doelbestanden ontbreken op het verwachte live mediapad. Pleo Chelate 591 × 443 vervangen. Google Ads gecontroleerd op 22 december. Beide zichtbare Shopping-campagnes gepauzeerd en zonder labelselectie. Hercontrole bij vrijgave. Pleo Chelate-referentie 1000 × 1000 gevonden, gebruiksrecht open. Merchant Center rechtstreeks gecontroleerd 22 december. 77 vermeldingen plus gearchiveerde NL-kokosolie. Acht afkeuringen gekoppeld aan vier producten. Roggenleverolie apart beoordelen, alleen de vloeibare variant heeft twee taalgebonden beleidsmeldingen. Overige 35 SKU’s per taal afzonderlijk gecontroleerd op beeldpaden. Alle 16 staging-smaaklinks, variant-ID’s, prijzen en voorraadstatussen kloppen met de feed. Geen productieakkoord of Google-inzending.
