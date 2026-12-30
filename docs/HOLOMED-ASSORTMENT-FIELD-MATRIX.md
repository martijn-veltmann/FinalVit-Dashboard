# Holomed - veldmatrix en productproeven

**Datum: 23 december 2026. Status: gecontroleerde begininventarisatie; betekenis, eigenaarschap en migratie nog te besluiten.**

Hoort bij de [assortimentsroadmap](HOLOMED-ASSORTMENT-ROADMAP.md) en het [onderzoeksdossier](HOLOMED-ASSORTMENT-RESEARCH.md). Deze matrix is een werkdocument voor AS-00. Zij is geen complete marketplacehandleiding en geen goedgekeurd databasemodel.

## 1. Wat is werkelijk bekeken?

- De huidige rc.34-codebasis op main, inclusief catalogus-, content-, media-, voorraad- en Exact-logica.
- FinalVit via bestaande WPVibe-toegang: actieve relevante plugins en een alleen-lezen selectie van **46 ACF-velddefinities**, met label, veldnaam en groep. De lijst omvat subvelden en taxonomievelden. Zij bewijst niet dat alle velden op ieder product staan of gevuld zijn.
- Een aanvullende metadataselectie was begrensd op **250 sleutels**. Deze is geen volledige analyse van alle productmetadata.
- Werkelijke productwaarden, ACF-types, toepassingsregels, substructuur, vertaalinstellingen, betrokken templates en veilige writes zijn nog per proefproduct te onderzoeken. Geen klantgegevens of ruwe live export in dit document.

**Leesregel:** 'aangetroffen' betekent dat de definitie bestaat. 'Voorstel' beschrijft hoe we die mogelijk gaan beheren. Een verwachte datatype-/kanaalrelatie is nog geen automatisch uitvoerbare mapping.

## 2. Het contract dat ieder beheerd veld nodig heeft

Per veld leggen we vóór uitvoering vast: stabiele sleutel, begrijpelijk label, betekenis, datatype, eenheid, geldige waarden, product-/unit-/taal-/bestemmingsscope, overerving, bron, eigenaar, lees-/schrijfrecht, herkomst/controledatum, wijzigingshistorie en verwijzing naar het externe doelveld. Verplichtheid hoort bij een concrete handeling of bestemming en een controleerbare eisenversie.

Onderscheid waar toepasselijk:

| Toestand | Betekenis |
|---|---|
| Nog onbekend | Geen bevestigde waarde beschikbaar; niet exporteren als nul, leeg bewijs of 'geen'. |
| Bekende nul/nee | Expliciet vastgesteld; kan inhoudelijk iets anders betekenen dan ontbrekend. |
| Niet van toepassing | Onderbouwde keuze voor dit product/type; geen manier om verplichte velden te omzeilen. |
| Geërfd | Waarde komt van gedeeld niveau; bron en eventuele wijziging zichtbaar. |
| Eigen afwijking | Bewuste, toegestane unit-/taal-/kanaalwaarde; geen wijziging van centrale productfeiten om een kanaalcontrole te passeren. |
| Bewust gewist | Expliciete handeling met beschreven exportgevolg; geen verwarring met nog niet ingevuld. |

Voor conceptopslag is een klein intern minimum nodig. Daarvoor worden bouwvorm, interne naam en identiteit ontworpen; een ontbrekende EAN of marketplacewaarde hoeft opslag niet te blokkeren. Voor publiceren gelden de eisen van de betreffende bestemming. De medewerker ziet gewone taal; technische sleutels blijven in beheerdetails.

## 3. Centrale kern en operationele gegevens - voorgestelde indeling

| Onderwerp | Niveau / voorgesteld type | Bron en eigenaarschap | Controle vóór betrokken vrijgave |
|---|---|---|---|
| Interne identiteit | Product en verkoopbare unit; stabiele sleutel | Bestaande Holomed-IDs behouden; native IDs krijgen eigen bestaan | Niet afhankelijk van Woo-ID, SKU, titel, taal of GTIN. |
| Externe verwijzingen | Organisatie/aansluiting/account, entiteitsoort, externe ID als string | Huidige Woo- en Exact-mappings migreren met bewijs | Gelijk nummer bij twee bronnen botst niet; geen numerieke truncatie. |
| Bouwvorm | Eenvoudig, meerdere uitvoeringen of bundel | Te besluiten B01; geen automatische omzetting | Gekozen vorm past bij echte verkoop/voorraad; bijzondere bestaande types behouden. |
| Intern producttype | Veldsjabloon, bijvoorbeeld capsules/vloeibaar | Te besluiten op proefset | Afzonderlijk van webshopnavigatie en kanaalcategorie. |
| Merk, leverancier, fabrikant | Verwijzingen en waar nodig bronbewijs | Gedeelde basis; eigenaar nog aanwijzen | Merk is niet automatisch leverancier of fabrikant; bestaande taxonomie bewaren. |
| SKU / GTIN | Unit/verpakking, strings | Werkelijk toegewezen codes; beleid B03 | Formaat én passend product/merk/verpakking controleren; geen automatische samenvoeging. |
| Variantassen | Stabiele kenmerken en optiewaarden | Bijvoorbeeld werkelijke smaken; minimale structuur vóór AS-02 | Alleen bestaande combinaties; wijziging mag historische handelsidentiteit niet herlabelen. |
| Inhoud / verpakking | Getal plus eenheid; expliciete handelseenheid en conversie | Etiket/leverancier/Exact met bevestiging | Geen ml naar capsule omrekenen zonder bewijs; doosinhoud niet raden. |
| Samenstelling / allergenen / gebruik | Gestructureerde feiten plus beoordeelde tekst per taal | Product-/variantbron; inhoudelijk eigenaar | Smaakafwijkingen meenemen; marketingbeschrijving is geen volledig etiketbewijs. |
| Titel / omschrijving / SEO | Taal en waar passend bestemming | Huidige tekstlaag hergebruiken; versie en beoordeling | EN/NL behouden; toekomstige DE-behoefte expliciet; geen stille taalfallback. |
| Beelden / documenten | Product/unit, rol, taal, kanaal, rechten | Huidige medialaag; bron en versie | Hoofdbeeld/etiket/detail onderscheiden; openbare kanaalmedia en besloten bewijs scheiden. |
| Prijs / korting / btw-context | Organisatie/kanaal/markt/unit | Commercieel eigenaarschap te besluiten | Valuta, incl./excl. btw, staffel en geldigheid expliciet; geen prijsbesluit door AI. |
| Fysieke / vrije voorraad | Unit, bron en tijdstip; mutatie of waarneming | H04; huidige Holomed/Exact-betekenis behouden | Voorraadbron, peildatum, orderdekking en veroudering; onbekend blijft onbekend. |
| Orders / reserveringen | Orderregel en unit; herleidbare gebeurtenissen | H03/H04, uitvoerder nog te besluiten | Dubbele/vertraagde meldingen, annulering, retour en deelverzending juist éénmaal verwerken. |
| Partij / houdbaarheid | Onder unit, partijgebonden | Logistieke bron; fase en proces eerst vaststellen | Geen nieuwe variant uitsluitend door nieuwe partij; geen gefingeerde historische partijen. |
| Selectie / lifecycle / publicatie | Centrale productstatus op productniveau; kanaalselectie/publicatie op toepasselijk bestemmings-/artikelniveau | Bestaande lokale status voor het hele product met varianten/talen behouden; publisher nieuw | Tijdelijke onbeschikbaarheid, centrale inactiviteit, kanaalstop en onlinebevestiging apart; nieuwe statusscope niet stilzwijgend besluiten. |

## 4. Aangetroffen FinalVit-velden

De technische sleutels hieronder dekken de 46 aangetroffen ACF-definities. Groepering maakt de lijst leesbaar; er wordt geen nieuwe formulierstructuur of verplichtheid opgelegd. De scope en betekenis in de derde kolom zijn voorstellen die AS-00 moet toetsen.

### 4.1 Productinformatie, presentatie en FAQ

| Bestaande groep / sleutel(s) | Aangetroffen label of bedoeling | Voorstel en nog te toetsen |
|---|---|---|
| Extra product info: `gebruik` | Gebruik | Beoordeelde gebruikstekst per taal, met unitafwijking waar nodig; vaststellen welk deel feitelijk en welk deel presentatie is. |
| Extra product info: `dieet_beperkingen` | Allergenen of beperkingen | Huidig veld mengt mogelijk allergenen, dieet en waarschuwingen. Betekenis eerst uitzoeken; niet automatisch 'geen allergenen' afleiden uit leegte. |
| Extra product info: `key_ingredients` | Key ingredients | Presentatiegroep met bronrelatie; geen vervanging van volledige ingrediëntenlijst. |
| Key ingredients: `ki_afbeelding`, `ki_titel`, `ki_tekst` | Afbeelding, titel, korte tekst | Herhaalstructuur/type/volgorde en taalgedrag toetsen; afbeeldingreferentie hergebruiken. |
| Extra product info: `product_kenmerken` | Product kenmerken | Beoordeelde opsomming voor productpresentatie; niet gelijkstellen aan gestructureerde variantassen. |
| Product kenmerken: `pk_item` | Opsomming productkenmerken | Tekst-/herhaalgedrag en eventuele claims controleren. |
| Extra product info: `ingrediententabel` | Ingrediëntentabel | Onderzoeken of dit HTML, gestructureerde waarden of andersoortige inhoud is. Eenheid, grondslag en variantverschil bewaren. |
| Extra product info: `volledige_ingredientenlijst` | Volledige ingrediëntenlijst | Bronetiket, taal en unit koppelen; niet uit highlights of AI aanvullen. |
| Extra product info: `trust_blok`, `trust_title`, `trust_tekst`, `trust_items` | Trustblok, titel, tekst, items | Waarschijnlijk presentatie/onderbouwing; velden en gebruikte template controleren. Beweringen vereisen passend bewijs. |
| Trust items: `ti-icon`, `ti_label`, `ti_note` | Afbeelding, label, notitie | Presentatiegroep met mediareferentie; geen automatisch keurmerk of certificaat afleiden. |
| Extra product info: `faq_items_product` | FAQ per product | Gestructureerde vragen/antwoorden met volgorde en taal; bruikbaar voor eigen shop, kanaalgeschiktheid apart. |
| FAQ per product: `faq_question`, `faq_answer` | FAQ vraag, antwoord | Bestaande tekst en eventuele opmaak behouden; inhoudelijke controle en toegestane exportvorm vastleggen. |

### 4.2 Bundelverwijzingen en commerciële staffels

| Bestaande groep / sleutel(s) | Aangetroffen label | Voorstel en nog te toetsen |
|---|---|---|
| Voordeelbundel: `voordeelbundel_product` | Voordeelbundel product | Eerst vaststellen of dit een promotionele link, productrelatie of onderdeel van echte bundellogica is. |
| Voordeelbundels (onder product): `voordeelbundel_product_id`, `voordeelbundel_items` | Bundelproduct, bundelproducten | Werkelijk Woo-type en betrokken plugin naast ACF onderzoeken. Geen componentaantallen of voorraadgedrag uit de naam afleiden. |
| Bundelproducten: `product` | Product | Referentietype en bronscope controleren; voorkomt verwarring met een nieuw te creëren unit. |
| Staffelkorting: `staffelkorting_actief` | Staffelkorting actief | Kanaalgebonden commerciële instelling; huidige gebruiker en rekenfunctie vaststellen. |
| Staffelkorting: `staffelkorting_3_5`, `staffelkorting_6_23`, `staffelkorting_24_49`, `staffelkorting_50_plus` | Kortingsschijven 3-5, 6-23, 24-49, 50+ verpakkingen | Vaststellen procent/bedrag/prijs, btw-context, optellen van varianten, taalduplicatie en toepassing op B2B/B2C. Geen prijsregels migreren op basis van labels alleen. |

### 4.3 Hoeveelheden en Google-feedpresentatie

| Bestaande groep / sleutel(s) | Aangetroffen label | Voorstel en nog te toetsen |
|---|---|---|
| Google eenheden: `hoeveelheid_weergave` | Hoeveelheid | Presentatietekst onderscheiden van rekenbare inhoud. |
| Google eenheden: `hoeveelheid_per_eenheid`, `unit_pricing_base_measure` | Google prijs eenheid, Google basis eenheid | Doelstructuur, eenheid en huidige feedtransformatie lezen; afleiding uit bevestigde feiten, geen vrije onzichtbare conversie. |
| Google eenheden: `aantal_capsules`, `volume_ml` | Aantal capsules, volume (ml) | Mogelijke centrale unitfeiten met numerieke waarde; werkelijke types, vulling en variantniveau eerst controleren. |
| Google eenheden: `dagdoseringen` | Aantal dagdoseringen | Mogelijk afgeleid gegeven; doseringsgrondslag/bron en afronding vastleggen, niet door AI schatten. |
| Google Shopping Feed: `feed_title`, `feed_description` | Google feedtitel en -beschrijving | Bestemmings- en taalinhoud bovenop centrale tekst; actieve feedplugin en fallbackgedrag onderzoeken. |
| Google Shopping Feed: `google_feed_brand` | Google feedmerk | Bij voorkeur gecontroleerde verwijzing naar het feitelijke merk; bestaande afwijkingen eerst beoordelen. |
| Google Shopping Feed: `google_feed_image` | Google feedafbeelding | Optionele kanaalbeeldkeuze; gekozen product/variant en externe bereikbaarheid bewijzen. |

### 4.4 Merk- en taxonomievelden: niet alle productkaarten vullen

| Bestaande groep / sleutel(s) | Aangetroffen label | Voorstel en nog te toetsen |
|---|---|---|
| Merkafbeelding: `merklogo` | MerkLogo | Herbruikbare merkmedia; feitelijke taxonomielocatie en rechten controleren. |
| Health Goals term content: `image-healthgoal` | Health Goal Image | Taxonomie-/landingspaginapresentatie, geen generiek verplicht productbeeld. |
| Health Goals term content: `intro_aanbeveling`, `intro`, `title_advise`, `intro_advise`, `health-goal-advice` | Aanbevelings- en adviesteksten | Afzonderlijke contententiteit met taal en inhoudelijke beoordeling. Koppeling aan producten niet verwarren met een goedgekeurde gezondheidsclaim. |

**Behoud:** interne ACF-referenties, metavelden en plugininstellingen worden niet als productfeit aan medewerkers gepresenteerd. Verwijderen, normaliseren of openbaar ontsluiten van onbekende velden is geen onderdeel van deze inventarisatie. Dat vraagt aantoonbaar gebruiksonderzoek en een migratiebesluit.

## 5. Per bestemming vast te stellen contract

Dit is een controlelijst voor onderzoek, geen definitieve lijst verplichte velden. De bronverwijzingen zijn opgenomen in het onderzoeksdossier.

| Bestemming | Eerst vaststellen | Bewijs van een bruikbare route |
|---|---|---|
| FinalVit/WooCommerce | Bouwvorm, product/variant/taalrelaties, versie en eigenaarplugin per veld; feitelijke scopes van prijs, voorraad, SEO, beelden en extra content | Staging aanmaak/update/readback met juiste vertalingen en varianten; relevante scherm-/feedweergave gecontroleerd. |
| Levertraan.nl | Gedeelde identiteit, eigen kanaalselectie en content, afgesproken API-contract; nog geen stack stilzwijgend kiezen | Shop kan geselecteerde actuele data gebruiken zonder eigen kopie als tweede productwaarheid. |
| Bol | Account, classificatie, vereiste/conditionele kenmerken, taal/land, bestaande productmatch, familie, aanbod, leveringsmodel | Concrete contentcontrole plus bevestigde aanbieding/verkoopbaarheid; familie apart controleren. Offers v11 als nieuwe route; Product Content-versie afzonderlijk volgen. |
| Amazon | Verkoper, marketplace, producttype, parent/child, bestaande ASIN of nieuw product, schema, productrechten en documenten | Authenticated schema/read-proef; betrokken product toegelaten; aanlevering en latere issues/readback afzonderlijk bewezen. |
| Google Shopping | Bestaande feedbron, taal/land, identiteit, prijs/voorraadbron, eenheidsprijs en beelden | Geen dubbele concurrerende feedwriter; bestaande tracking-/Shopping-werkstroom blijven volgen. |
| Holomed groothandel | Verkoopeenheid, minimumafname, staffels, prijs-/btw-context, klantafspraken en fulfilment | B2B-proef met bevestigde doos-/stukbetekenis; centraal product en operationele ordergegevens sluiten aan. |

Per route wordt een requirementsrecord voorgesteld met: bestemming/account, categorie/producttype, markt, inhoudstaal, variantrol, schemaversie, ophaaldatum, relevante voorwaarden, lokale beoordeling en externe uitkomst. Een veranderde eis heropent alleen de geraakte beoordeling. Beperkte kanaaltoegang houdt andere routes niet onnodig tegen.

## 6. Representatieve productproeven

Onderstaande voorbeelden bepalen welke complexiteit het ontwerp moet aankunnen. Productnaam of verpakking uit eerdere gebruikersinformatie is een startpunt voor selectie, geen opnieuw gecontroleerde SKU, EAN, samenstelling of actuele voorraad. Gebruik later werkelijke bronrecords; vul geen ontbrekende gegevens fictief aan.

| ID | Proef | Vereist resultaat | Betrokken fase |
|---|---|---|---|
| P01 | Eén bestaand eenvoudig capsuleproduct; daarna vergelijkbaar native concept | Basis eenmaal vastleggen, juiste unit, concept met ontbrekende kanaaldata opslaan; eigen IDs en gegevens blijven na heropenen/herimport. | AS-00/01/02 |
| P02 | Green Pasture gel 188 ml, genoemde smaken neutraal/kaneel/chocolade | Werkelijke uitvoeringen/identifiers controleren. Gedeelde inhoud eenmaal; samenstelling, beeld en andere verschillen per variant. Geen verzonnen combinaties. | AS-00/02/03/04 |
| P03 | Eén bestaande voordeelbundel of bundelverwijzing | Vaststellen promotie versus verkoopbaar pakket; zo nodig virtueel versus vooraf samengesteld. Componenten en aantallen pas gebruiken na bronbewijs. | AS-00; uitvoering alleen in gekozen bundelscope |
| P04 | Eén groothandelsverpakking/doos | Vastgesteld of de doos een afzonderlijk handelsartikel of een bestel-/logistieke eenheid is; passende identiteit, bevestigd aantal, conversie en prijsgrondslag; geen doos als één losse capsule/flacon behandelen. | AS-00/05 |
| P05 | Ongeldige EAN én geldige EAN van een ander artikel | Formaatcontrole en productidentiteit beide werken. Geen stilzwijgende koppeling of vervanging van bestaande gegevens. | AS-01/02/03 |
| P06 | Product gereed voor FinalVit, incompleet voor één marketplace | Concept behouden en gereedheid per bestemming; melding opent juiste veld en noemt reden/bron. Geen blokkade van een andere geldige route. | AS-03 |
| P07 | Bestaande EN/NL; gekozen bestemming vereist nog ontbrekende taal | Oorspronkelijke vertaalrelaties intact; vertaalconcept onderscheiden van goedgekeurd; geen extra taal automatisch activeren. | AS-03/04 |
| P08 | Voorraad nul, voorraad onbekend en verouderde Exact-waarneming | Onderscheid blijft zichtbaar en leidt tot afgesproken verkoopgedrag; reeds verwerkte orders niet opnieuw aftrekken. | AS-05 |
| P09 | Twee bronnen met hetzelfde externe nummer; native product zonder Woo-bron | Geen botsing of verlies; native identiteit, Exact-links, media en lifecycle blijven bestaan bij import en herstel. | AS-01 |
| P10 | Update van kanaaleisen of extern product ná lokale goedkeuring | Betrokken beoordeling opnieuw openen; geen ongecontroleerde overwrite/publicatie met verouderde context. | AS-03/04/06 |
| P11 | Timeout na mogelijk geslaagde aanmaak, deels mislukte taal/variant en dubbel bericht | Eerst reconciliëren, geen dubbele producten; deeltaak herleidbaar, herstelbaar en teruggelezen. | AS-04/06 |
| P12 | Los artikel en virtuele bundel putten uit dezelfde voorraad | Alleen wanneer bundels in scope komen: componenten eenmaal verwerken, gelijktijdige verkoop en retouren kloppen. | Betrokken bundelroute/AS-05 |

De 14 technische en functionele acceptatiescenario's T01-T14 staan in de roadmap. Dit zijn toekomstige proeven, geen reeds geslaagde tests. Iedere proef blokkeert alleen de fase/route waarop zij van toepassing is.

## 7. Medewerkeracceptatie

Voorstel: twee collega’s voeren de gekozen kerntaken zelfstandig uit met de aanwijzingen op het scherm. Observeer waar zij hulp nodig hebben, welk veld verkeerd begrepen wordt en of zij product, variant, verpakking en kanaal correct kiezen. Meet de eerste keer doorlooptijd en herstelwerk; stel daarna een realistische verbeteringseis vast. Geen vooraf verzonnen tijdwinst.

Te controleren: een concept bewaren, hervatten, duplicaat herkennen, variant wijzigen, ontbrekende kanaalgegevens aanvullen, voorvertoning begrijpen en een fout herstellen. Annuleren/herladen/netwerkuitval mag geen gegevensverlies of dubbele aanmaak opleveren. Desktop, tablet, smal mobiel en toetsenbord krijgen de kerntaken. De overzichtstabel blijft compact; details, bron, toelichting en technische informatie openen op verzoek.

**Afkeurpunt:** een collega kan pas verder nadat een ontwikkelaar uitleg geeft over mappings, externe veldcodes of bronrecords, of denkt dat een product online staat terwijl alleen lokale controle is geslaagd. Herontwerp dan de betrokken stap vóór vrijgave.

## 8. Eerstvolgende invulling van AS-00

Werk P01-P03 uit met echte bronrecords. Voeg per veld de nog ontbrekende type-/scope-/taal-/broninformatie toe; benoem eigenaar en conflictregel; beschrijf mogelijke verliespunten bij import of export. Neem daarbij de minimaal benodigde variantstructuur vóór native creatie mee. Leg bevindingen en besluiten vast zonder ruwe privédata in GitHub te zetten.

Lever daarna een compact besluitstuk op voor B01-B04: eerste bouwvormen, veldeigenaarschap, producttype/variantidentiteit en verpakking/bundels. Voor AS-04 volgt afzonderlijk de FinalVit-stagingproef. Marketplaceaccounts en voorraadprocessen kunnen parallel worden onderzocht zonder de zelfstandige conceptlaag onnodig tegen te houden.

## 9. Gegevens in de eerste conceptproef · 30 december 2026

De onderstaande velden beschrijven [#60](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/60) en vormen een voorstel voor B01–B04. Bij elk veld blijft de herkomst een handmatige invoer totdat een bevoegde beoordeling is vastgelegd. De taal van de bediening verandert geen fysieke artikelen.

| Gegeven | Invoer en niveau | Bij herimport en wijzigen |
|---|---|---|
| Interne naam | Verplichte naam van het concept, maximaal 480 tekens | Zoek ook op de eerder goedgekeurde centrale titels. Wijzig de naam met revisiecontrole. |
| Merk | Optionele tekst voor alle uitvoeringen, maximaal 160 tekens | Bewaar de oorspronkelijke spelling. Geen automatische feitelijke koppeling aan leverancier of merkhouder. |
| Producttype | Optionele keuze uit vloeistof, gel, poeder, capsules en anders | Voorlopige typen in de proef. Geen afleiding van marktclassificatie, gebruik of gezondheidseigenschappen. |
| Netto-inhoud | Positief decimaal getal met ml, l, mg, g, kg of een geheel aantal stuks | Alleen gedeeld bij gelijke grootte. Afwijkende maten vragen een eigen specificatie per artikel. Geen koppeling aan de Exact-voorraadeenheid. |
| Kenmerk en uitvoeringen | Per product een benoemd verschil en expliciete optiekeuzes per artikel | Zelfde keuze niet tweemaal vastleggen. Bijwerken van de basisgegevens laat bestaande artikel-ID's ongemoeid. |
| Ontbrekende gegevens | Concept mag zonder merk, type, inhoud, SKU, GTIN, kanaal of bekende voorraad bestaan | Bewust gewist blijft bij de drie optionele basisvelden te onderscheiden van onbekend. Geen export of publicatie via deze proef. |

**Gerichte broncontrole** — bij P02 zijn drie smaakkeuzes op het gelproduct teruggevonden. Andere gecontroleerde Green Pasture-producten gebruiken andere sets. Daarom stelt de invoer nooit uit zichzelf alle smaken of combinaties samen. Bij P03 zijn opnieuw twee verplichte regels voor hetzelfde componentartikel gevonden, elk met minimum en maximum één. Bewaar de twee afzonderlijke regels. Een componentregel is onvoldoende bewijs voor het fysieke verpakkings- of voorraadproces. Geen nieuwe bronexports, codes of beeldbestanden opgenomen.

**Buiten deze proef** — bevestigde handelseenheden en groothandelsverpakkingen (P04), onderbouwde GTIN-toewijzing (P05), echte markteisen per account (P06) en afwijkende inhoud per uitvoering. Zie het [eerste brononderzoek](HOLOMED-AS00-IDENTITY-CONTRACT.md) en de [proef met herstel](HOLOMED-AS01-IMPORT-GUARD.md).
