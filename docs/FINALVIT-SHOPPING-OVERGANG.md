# FinalVit Google Shopping – overstap en herstel

22 december 2026 · Alleen voorbereiding. Geen vrijgave voor productie. Werk per taal en op SKU, nooit op gekopieerde post-ID’s. De live webshop blijft leidend voor prijs, voorraad, productlinks en bestellingen.

23 december 2026 · Na expliciet akkoord beide Merchant Center-bronnen GS-feed-en-FinalVit en GS-feed-NL-FinalVit van 00.00 naar dagelijks 03.00 Europe/Amsterdam gezet. Beide schema’s na herladen bevestigd. Geen handmatige ophaling of webshopwijziging. Eerste verwerking nog onbevestigd. Controle gepland 24 december 06.15, inclusief voorraad PectaSol-C 454 g in beide talen. Bij terugval van alleen deze planningswijziging na akkoord beide tijden terug naar 00.00. Behoud 03.00 bij een afzonderlijke feedrollback.

### 23 december 2026 · Controle na de nachtelijke generatie

AdTribes live NL 00.16.37 en EN 00.16.45, elk 39 unieke XML-artikelen. Staging nog 37 per taal uit de generatie van 22 december. De twee automatische acties staan gepland voor 23 december 10.42.56 UTC (11.42.56 Amsterdam). Controle na afloop blijft open. De AdTribes-tellers 224 en 222 komen niet overeen met de XML-aantallen. Tel de unieke g:id-waarden.

Enige afwijking buiten de afgesproken verschillen is ECO-PEC-C-POW-454GR in beide talen. Zowel WooCommerce-productmeta als de opzoektabel en de twee livefeeds melden uitverkocht. Staging meldt beschikbaar. Neem bij proefvergelijking de actuele productiestatus over en blokkeer bij afwijking tussen WooCommerce en de nieuwe uitvoer. Nooit de beschikbaarheid van staging kopiëren.

Met custom_label_0 vastgehouden en de twee uitsluitingen toegepast zijn 79 EN- en 97 NL-veldwijzigingen lokaal gesimuleerd. Resultaat 37 per taal, behoud van prijs, voorraadstatus, GTIN, beide links en label, inclusief uitverkochte PectaSol-C. Dit controleert de veldwaarden, geen mediabereikbaarheid of verwerking door Google. Geen productiehandeling.

## Gecontroleerde uitgangssituatie

| Kenmerk | EN | NL |
|---|---:|---:|
| AdTribes, dagelijks, land NL | 19103 | 19525 |
| Laatste generatie op 22 december volgens AdTribes | 00:18:04 | 00:16:12 |
| Producten live → staging | 39 → 37 | 39 → 37 |
| Beeldlinks die veranderen | 21 | 19 |
| Numerieke beeldvelden live | 4 | 4 |
| Prijsbasis die verandert op de blijvende artikelen | 12 | 7 |
| Inhoudsveld dat verandert | 17 | 14 |
| Google-categorie die verandert | 17 | 37 |

Beide XML-paden zijn na domeinvervanging gelijk. Geen wijziging van de bron-URL nodig indien Merchant Center dezelfde URL gebruikt. Alle 74 blijvende regels hebben gelijke prijzen, voorraadstatus, productlinks, checkoutlinks en GTIN na normalisatie van de host. Lokale simulatie op de bestaande XML-velden met uitsluitend de twee uitsluitingen en de gewijzigde velden geeft 37/37 en geen overige verschillen. Dit test geen productie-uitvoering of bereikbaarheid.

## Merchant-nulmeting 22 december 2026 om 05.00 uur

Holomed rc.21, Marketing & Markt → Google Ads & Shopping → FinalVit. API-controle geslaagd. GS-feed-en-FinalVit en GS-feed-NL-FinalVit zijn beide FILE. Per NL-bestemming (Shopping-advertenties en gratis vermeldingen afzonderlijk) 69 actief, 8 afgekeurd, 0 in behandeling en 0 verlopen binnenkort. Op 17 december was dit 68 actief en 9 afgekeurd. Geen effect van staging toeschrijven aan deze verandering.

Per bestemming 8 meldingen over IP-adres in image_link, 2 Animal cruelty, 20 ontbrekende eenheidsmaten en 1 ontbrekend certificeringsattribuut. Alleen bij advertenties staan ook 3 te kleine afbeeldingen vermeld. Meldingen kunnen overlappen. De eerdere claimmelding staat niet meer in dit overzicht. Afhandeling blijft onbevestigd.

### Rechtstreekse Merchant-controle op 22 december 2026

**Nog geen vrijgave.** Alle 77 unieke combinaties van taal en aanbod-ID gecontroleerd. Beide URL-bronnen tonen 22 december 00.00 CET, Nederland, labels EN en NL. Engels telt 39, Nederlands 38 plus één gearchiveerd artikel. Het archief bevestigt GPR-COC-OIL-LIQ-3790ML (NL, kokosolie 3,79 l). Laat de archivering intact. De reden is onbekend. Beide uitgesloten artikelen staan nu in beide talen in Google. Na uitsluiting van teststrips en duopack verwachten we bij verder gelijkblijvende status 74 XML-regels en 73 niet-gearchiveerde vermeldingen (37 EN, 36 NL). Dit is geen voorspelling van het aantal goedkeuringen.

Alle acht afgekeurde regels melden een IP-adres in image_link. Het gaat in EN en NL om MED-LAU-MON-PEL-227GR, GPR-CBO-CAP-120, GPR-FSLO-UNF-CAP-120 en GPR-FSLO-ORA-LIQ-176ML. Alleen de laatste SKU heeft in beide talen ook de melding Dierenmishandeling. Controleer die afzonderlijk met product- en herkomstbewijs. Geen herbeoordeling ingediend. Controleer na verwerking per ID of het beeldprobleem verdwijnt.

### Eindcontrole 22 december, uitsluitend gelezen

Beide URL’s in Merchant Center komen exact overeen met de twee live AdTribes-bestanden. Beide schema’s staan op dagelijks 00.00 uur. De laatste verwerking toont CET. AdTribes toont NL 00.16.12 en EN 00.18.04. Controleer de brontijdzone en vergelijk de gegenereerde versie met de werkelijk opgehaalde versie. Bij dezelfde tijdzone kan Google de vorige dagversie ophalen. Kies na akkoord een ophaalmoment na beide succesvolle generaties met voldoende marge. Behoud de oorspronkelijke tijd voor terugval. Geen schema gewijzigd of ophaling gestart.

De opnieuw gelezen staging-XML van 13.56–13.57 bevat 37 unieke ID’s per taal. Alle 74 regels hebben merk, titel, beschrijving, GTIN, inhoud en prijsbasis. GTIN-controlecijfers kloppen. Prijs, beschikbaarheid, GTIN, product- en checkoutlink komen na hostnormalisatie overeen met de blijvende live regels. Beide talen gebruiken per ID dezelfde WebP. Van de 37 paden zijn 37 in stagingmetadata en 23 in livemetadata teruggevonden. Pleo Chelate meet 591 × 443. Deze meting bewijst geen HTTP-bereikbaarheid. Test vóór vrijgave de uiteindelijke URL’s met een openbare GET, correcte MIME en decodeerbare afmetingen. Koppel de drie Google-beeldwaarschuwingen pas na controle van hun ID’s.

### Onderzoek roggenleverolie

Google toont voor de vloeibare sinaasappelvariant twee algemene criteria, geweld tegen dieren en producten van bedreigde of uitgestorven soorten. Het detailvenster specificeert geen soort of concrete overtreding. [Google-beleid](https://support.google.com/merchants/answer/6149990?hl=en-GB). [Green Pasture](https://greenpasture.org/product/fermented-skate-liver-oil-liquid/) vermeldt Alaskan Leader, Beringzee bij de Aleoeten en lijnvangst. Geen wetenschappelijke soortnaam of batchkoppeling gevonden. Vraag voor de verkochte partijen om de soortnamen, vangstgebied, visserijdocumentatie en koppeling aan lotnummers. Controleer daarna de soortstatus en de twee taalversies. Behandel de beeldfout apart. Geen bezwaar ingediend.

Concept voor de leverancier, nog niet verzonden

> Could you confirm the scientific names of all skate species used in the 176 ml orange Fermented Skate Liver Oil supplied to FinalVit? Please include the relevant lot numbers, catch area, fishing method and available traceability or conservation documentation linking those lots to the species and fishery.

## Afzonderlijke behandeling roggenleverolie en voorbereiding overige producten

Besluit 22 december. Splits de controle in 35 overige SKU’s en 2 roggenleverolie-SKU’s per taal. Dit is geen opdracht om deze producten te verwijderen, te verbergen of opnieuw te laten beoordelen. Behoud de volledige 37-regelige proefuitvoer. Houd beide roggenleverolie-SKU’s apart bij beoordeling en rapportage. Alleen de vloeibare variant heeft de aanvullende beleidsmelding. Een technisch herstelde afbeelding geldt niet als beleidsvrijgave. Wijzig bij een aanhoudende melding geen ID, naam of bestemming om de beoordeling te omzeilen.

- Overige 35 per taal omvatten 23 bestaande en 12 nog over te dragen beeldpaden. Onder die 12 valt Pleo Chelate waarvoor een groter origineel nodig is. Controleer Lauricidin en Butter Oil capsules apart op de vier numerieke beeldvelden EN/NL. De overige vier numerieke velden horen bij beide roggenleverolieproducten. Hiervoor zijn twee afzonderlijke beeldpaden nodig.
- Stagingcontrole op 22 december. Alle 16 smaaklinks uit de XML rechtstreeks geopend zonder winkelwagenactie. Het HTML-formulier selecteert telkens de gevraagde smaak. De WooCommerce-variant heeft dezelfde SKU, prijs, voorraadstatus en variant-ID als de feed en de checkoutlink. Alle varianten staan actief en bestelbaar. Per taal 2 capsulevarianten en 3 vloeibare levertraanvarianten à € 40,50 en 3 gelvarianten à € 44,50. Geen browserinteractie met de winkelwagen of bestelling getest.
- WordPress gebruikt op beide sites Europe/Amsterdam. Het weergaveformaat van de AdTribes-tijd is nog niet zelfstandig bevestigd. Controleer vóór aanpassing of Google daadwerkelijk een oudere versie verwerkt. Vergelijk daarvoor de XML-versie en verwerking per taal.
- Bij een afwijking alleen binnen de beleidscontrole blijven de technische tests van de overige artikelen bruikbaar. Geen gedeeltelijke publicatie zonder akkoord over de volledige feeduitvoer.

## Advertentiefilters en vervangend beeld

Controle 22 december 2026 in Google Ads, FinalVit. De vijf zichtbare campagnes bevatten twee gepauzeerde Shopping-campagnes. NL- Shopping-Core-NL-FinalVit gebruikt feedlabel NL en NL - Shopping - EN - FinalVit gebruikt EN. Beide hebben geen campagneproductfilter. De twee zichtbare productgroepen gebruiken Alle producten zonder onderverdeling. Geen afhankelijkheid van custom_label_0 aangetroffen binnen deze selectie. De rapportageperiode was 1 augustus t/m 21 oktober. Controleer de actuele selectie bij vrijgave opnieuw. Behoud de blokkering van labelwijzigingen tot die controle. Geen campagne gewijzigd.

Pleo Chelate 100 ml, EAN 4040341785019. De [fabrikant](https://www.biofrid.de/de/onlineshop/kosmetik-und-mundspuelungen/pleo-chelate-mundspuelung.html) levert online maximaal 591 × 443. [Agrarking](https://agrarking.de/pleo-chelate-mundspulung-100ml-reinigende-spulung-zur-mundhygiene) toont dezelfde EAN met een gecontroleerde PNG van 1000 × 1000, paarse doos en fles. Alleen als referentie gebruiken. Geen gebruikstoestemming vastgesteld. Vraag een vrijgegeven origineel aan Biofrid of maak een eigen foto van de actuele verpakking. Geen externe afbeelding gekoppeld. [Google](https://support.google.com/merchants/answer/6324350) noemt 500 × 500 als minimum vanaf 31 januari 2027.

## Vrijgavevoorwaarden

1. Controleer in Merchant Center onder Gegevensbronnen per taal de echte URL, taal, feedlabel, doellanden, ophaaltijd, laatste verwerking en problemen. Vergelijk met de twee AdTribes-bronnen. Laat Google nooit staging ophalen. Bewaar een gedateerde nulmeting per bestemming en product-ID buiten Git. Geen nieuwe bron toevoegen.
2. Historische Holomed-export van 17 december 05.00 Nederlandse tijd, beide bestandsbronnen GS-feed-en-FinalVit en GS-feed-NL-FinalVit. Per bestemming Shopping Ads en gratis vermeldingen afzonderlijk 68 actief, 9 afgekeurd. Acht beeld-URL-meldingen, twee meldingen over bedreigde diersoorten en één over misleidende gezondheidsclaims. Mogelijke overlap. Identificeer concrete producten in het actuele account, controleer productinhoud en onderbouwing vóór vrijgave. Herbeoordeling alleen na echte correctie. Waarschuwingen waren 20 bij inhoud, 3 bij beeldresolutie en 1 bij certificering. De synchronisatie van 22 december bevestigt geen actuele aantallen.
3. Controleer Ads-vermeldingsgroepen en uitsluitingen op custom_label_0. Live bevat dit overal dezelfde ACF-veldcode, staging de merknaam. Stel de labelwijziging uit als bestaande targeting daardoor onbedoeld verandert. Geen advertentieaanpassingen zonder akkoord.
4. Maak vlak voor de overstap een beveiligde kopie van beide XML-bestanden, instellingen, planning, filters, betrokken productwaarden per taal inclusief afwezige velden, en actieve snippets. Noteer tijd en controlegetallen. Herhaal vergelijking bij cataloguswijzigingen. Verifieer een recente herstelbare back-up. Geen kloon terugzetten.
5. Na afzonderlijk akkoord alleen ontbrekende media overbrengen. Controleer eerst mogelijke duplicaten op inhoud. Controleer alle 37 uiteindelijke URL’s en miniaturen zonder sessie op HTTP 200, beeldinhoud, WebP, juiste variant en afmetingen. Pleo Chelate 591 × 443 heeft een grotere echte productfoto nodig voor Googles minimum van 500 × 500 vanaf 31 januari 2027. De bestaande live JPG is even klein. Geen staging-ID’s of staging-URL’s overnemen.

## Uitvoering uitsluitend na akkoord

- Maak eerst afgeschermde proefuitvoer op productie buiten de opgehaalde bestanden. Beperk de bewerking tot de twee gecontroleerde Google-feeds. Geen Meta, geen algemene cache- of wachtrijactie. Gebruik de volledige stagingvergelijking, snippet 89 alleen dekt eerdere veldwijzigingen niet en heeft een staging-hostcontrole.
- Sluit GLW-COL-HYD-POW-454GR-455 en BIO-ALK-STRIP uit. Behoud losse GLW-COL-HYD-POW-454GR. De live teststrips niet verwijderen als onderdeel van de feedovergang. Voor afzonderlijke uitfasering eerst 301 per taal naar het poeder testen en interne links bijwerken.
- Pas in de uitvoer alleen de gecontroleerde velden aan. Gebruik productiegegevens voor dynamische waarden. Bij afwijkingen sinds de nulmeting eerst beoordelen. Controleer de acht smaaklinks en de bijbehorende landingspagina’s zonder winkelwagenacties. Controleer 75 ml voor € 9,75 en basis 100 ml voor Propolis en Arnica indien de prijs nog gelijk is.
- Na controle ruim buiten de ophaalperiode eerst EN en daarna NL op bestaande URL vrijgeven. Bij een fout stoppen. Per taal 37 unieke SKU’s, 37 geldige GTIN-controlecijfers, 37 WebP-links, geen numerieke beelden, geen staginghost, geen onverwachte prijs-, voorraad- of taalfouten. Controleer na automatische hergeneratie opnieuw.
- Controleer na de eerstvolgende Google-verwerking en opnieuw na 24 en 48 uur de bronstatus, beide bestemmingen, nieuwe afkeuringen en de twee uitsluitingen. Tel bestemmingen niet bij elkaar op. Een succesvolle download is geen productgoedkeuring.

## Terugvalplan

Bij onleesbare XML, verkeerde producten, verkeerde prijzen, onbereikbare beelden, onverwachte targeting of nieuwe afkeuringen door de wijziging stopt de uitrol. Bevries alleen de betrokken feedgeneratie. Schakel de nieuwe productiefilter uit, herstel de vastgelegde instellingen en alleen door deze release gewijzigde waarden als ze sindsdien niet elders zijn aangepast. Genereer met actuele prijs en voorraad opnieuw op dezelfde URL. Gebruik de vorige XML alleen als tijdelijke noodkopie na controle van actuele prijzen en voorraad. De oude XML bevat acht ongeldige beeldvelden en kan de twee uitgesloten artikelen opnieuw tonen. Controleer die expliciet. Herstel de planning en verifieer de volgende import. Laat nieuwe media staan tot alle verwijzingen zijn gecontroleerd. Nooit de volledige database terugzetten. Registreer oorzaak en herstelbewijs per taal.

### Controle overdrachtsbestanden 23 december

De 11 Engelse mediavermeldingen op staging hebben een WebP-registratie en dezelfde bestandsgrootte als het manifest. WordPress rapporteert geen ontbrekende formaten. Zes producten gebruiken het origineel per SKU, vijf een afgeleide. Voor beide talen samen gaat het om 16 unieke paden en volgens metadata 2.030.182 bytes inclusief de vijf afgeleiden. Controleer bestandsinhoud en SHA-256 op staging vóór kopiëren. Vergelijk na kopiëren en controleer publiek ophalen apart. Geen bestanden overgedragen.

| SKU | Staging-ID | Origineel | Feedbeeld | Gebruik |
|---|---:|---:|---:|---|
| ORG-KAL-CAP-120 | 20962 | 1080 × 1447 | 764 × 1024 | afgeleid |
| BIO-PRO-CRM-75ML | 20961 | 1200 × 1200 | 1024 × 1024 | afgeleid |
| BIO-LIP-VIS-CAP-120 | 20959 | 1200 × 1200 | 1024 × 1024 | afgeleid |
| ECO-PEC-CLR-CAP-180 | 20958 | 1080 × 1080 | 1024 × 1024 | afgeleid |
| ECO-PEC-C-POW-454GR | 20957 | 600 × 600 | 600 × 600 | origineel |
| MED-LAU-MON-PEL-227GR | 20954 | 754 × 750 | 754 × 750 | origineel |
| GPR-HYD-BALM-59ML | 20952 | 1783 × 1237 | 1024 × 710 | afgeleid |
| GPR-FCLO-CIN-LIQ-176ML | 20950 | 2000 × 2000 | 2000 × 2000 | origineel |
| GPR-FCLO-ORA-LIQ-176ML | 20949 | 1600 × 2000 | 1600 × 2000 | origineel |
| GPR-FCLO-UNF-CAP-120 | 20947 | 1643 × 1447 | 1643 × 1447 | origineel |
| GPR-FCLO-UNF-LIQ-176ML | 20943 | 1254 × 1254 | 1254 × 1254 | origineel |

Gebruik deze ID’s alleen op staging. Laat bestaande productie-ID’s ongemoeid. Controleer bij afgeleide beelden dat de doel-URL uit het manifest bestaat na het genereren van formaten.

## Beeldoverdracht

[Concept voor beeldoverdracht en veldwijzigingen](FINALVIT-SHOPPING-CONCEPT.json) · 22 december 2026 · Alleen documentatie, geen uitvoerbare configuratie. De XML is met een onafhankelijke XML-parser gelezen. Proefvergelijking na normalisatie van de host en uitsluiting van twee SKU’s per taal geeft 37/37 overeenkomende vermeldingen per taal. De terugtest van 116 EN- en 134 NL-veldwijzigingen herstelde alle oorspronkelijke veldwaarden in het geheugen. Geen herstel op WordPress getest.

De veldparen bevatten de oude en voorgestelde waarde in die volgorde, na XML-decodering. Lees per feed-ID en SKU. Breek bij onverwachte bronwaarden of gewijzigde selectie af en vergelijk opnieuw. Gebruik actuele productieprijzen en voorraad. De volledige vergelijking bevat ook custom_label_0. Houd die 74 wijzigingen tegen tot de advertentiefilters zijn gecontroleerd. Behandel deze bewuste afwijking apart in de proefuitvoer.

De velden source en target zijn relatief aan de uploadmap. dimensions en bytes komen uit WordPress-metadata van het bronbestand. Controleer bij overdracht de werkelijke bestanden, vergelijk de SHA-256 van origineel en kopie en controleer doelafmetingen en visuele inhoud van afgeleiden apart. Overschrijf geen bestaande bestanden.

- verify — 23 bestaande bronpaden controleren.
- transfer — 11 originelen, samen 1.860.048 bytes volgens metadata. Na akkoord in een aparte stap overbrengen zonder feedkoppelingen aan te passen.
- replace — Pleo Chelate blokkeren tot er een geschikt origineel is.
- separate — twee roggenleveroliebeelden apart houden.

Geen automatische toepassing van dit bestand. Houd de bestaande feeds beschikbaar tot alle technische controles en het productieakkoord rond zijn.

Onderstaande paden ontbraken in de live WordPress-mediaregistratie. De overige 23 bronpaden hebben dezelfde dimensies in de metadata. De afgeleide bestanden zijn nog niet op productie getest.

- 2026/12/green-pasture-skate-liver.webp
- 2026/12/green-pasture-cod-liver-oil.webp
- 2026/04/green-pasture-fermented-cod-liver-oil-unflavoured-120-capsules.webp
- 2025/11/green-pasture-fermented-cod-liver-oil-orange-176-ml.webp
- 2025/11/green-pasture-fermented-cod-liver-oil-cinnamon-176-ml.webp
- 2026/11/green-pasture-fermented-skate-liver-oil-orange-176-ml.webp
- 2025/08/green-pasture-hydro-balm-59-ml.webp
- 2025/08/lauricidin-monolaurin-227-g.webp
- 2025/08/econugenics-pectasol-powder-454-g.webp
- 2025/08/econugenics-pectaclear-180-capsules.webp
- 2025/08/lipiscor-omega-3-fish-oil-120-capsules.webp
- 2025/08/biofrid-pleo-chelate-mouthwash-100-ml.webp
- 2025/08/biofrid-propolis-cream-75-ml.webp
- 2025/08/kalawalla-120-capsules.webp

## Verschillen per SKU

Alleen afwijkende velden na hostnormalisatie. De beelddoelen zijn relatief aan de live uploads-map en moeten na import opnieuw worden gecontroleerd.

| SKU | EN | NL | Beelddoel |
|---|---|---|---|
| GLW-COL-HYD-POW-454GR | product_type, custom_label_0, google_product_category | product_type, custom_label_0, identifier_exists, google_product_category, brand | 2026/05/collageen-454gram-01.webp |
| GPR-FCLO-ORA-CAP-120 | custom_label_0, image_link | custom_label_0, google_product_category, image_link | 2025/11/levertraan-120capsules-green-pasture-orange.webp |
| GPR-FCLO-UNF-CAP-120 | custom_label_0, image_link | custom_label_0, google_product_category, image_link | 2026/04/green-pasture-fermented-cod-liver-oil-unflavoured-120-capsules.webp |
| GPR-CBO-UNF-LIQ-188ML | custom_label_0 | custom_label_0, google_product_category | 2025/11/butter-oil-188ml-1024x1024.webp |
| ECO-PEC-C-CAP-270 | product_type, custom_label_0, google_product_category | product_type, custom_label_0, google_product_category, title | 2025/11/pectasol-270-caps-1024x1024.webp |
| GPR-FCLO-ORA-LIQ-176ML | custom_label_0, image_link, unit_pricing_base_measure | custom_label_0, google_product_category, image_link | 2025/11/green-pasture-fermented-cod-liver-oil-orange-176-ml.webp |
| GPR-FCLO-UNF-LIQ-176ML | custom_label_0, image_link, unit_pricing_base_measure | custom_label_0, google_product_category, image_link | 2026/12/green-pasture-cod-liver-oil.webp |
| GPR-FCLO-CIN-LIQ-176ML | custom_label_0, image_link, unit_pricing_base_measure | custom_label_0, google_product_category, image_link | 2025/11/green-pasture-fermented-cod-liver-oil-cinnamon-176-ml.webp |
| GPR-FCOB-UNF-GEL-188ML | custom_label_0, image_link | custom_label_0, google_product_category, image_link | 2025/10/green-pasture-levertraan-boterolie-neutraal-v2.webp |
| GPR-FCOB-CIN-GEL-188ML | custom_label_0, image_link | custom_label_0, google_product_category, image_link | 2025/10/green-pasture-levertraan-boterolie-kaneel.webp |
| GPR-FCOB-CHO-GEL-188ML | custom_label_0, image_link | custom_label_0, google_product_category, image_link | 2025/10/green-pasture-levertraan-boterolie-chocolade.webp |
| BIO-PCH-LIQ-100ML | custom_label_0, google_product_category, image_link, unit_pricing_base_measure, unit_pricing_measure | custom_label_0, google_product_category, image_link | 2025/08/biofrid-pleo-chelate-mouthwash-100-ml.webp |
| GPR-BAR-LEM | custom_label_0, google_product_category | custom_label_0, google_product_category | 2025/08/beauty-bar-lemon-green-pasture-1024x1024.webp |
| BIO-LIP-VIS-CAP-120 | product_type, custom_label_0, image_link, brand | product_type, custom_label_0, google_product_category, brand, image_link, title | 2025/08/lipiscor-omega-3-fish-oil-120-capsules-1024x1024.webp |
| GPR-COC-OIL-LIQ-3790ML | product_type, custom_label_0, google_product_category, unit_pricing_base_measure | product_type, custom_label_0, google_product_category | 2025/08/organic-virgin-coconut-oil-1-1024x1024.webp |
| GPR-FSLO-ORA-LIQ-176ML | custom_label_0, image_link, unit_pricing_base_measure, unit_pricing_measure, title | custom_label_0, google_product_category, image_link, title, description | 2026/11/green-pasture-fermented-skate-liver-oil-orange-176-ml-1024x1024.webp |
| HBC-COE-Q10-CAP-500 | custom_label_0, google_product_category | custom_label_0, google_product_category | 2025/08/hbc-q10-idebenone-500-1024x1024.webp |
| MIT-JEL-CAP-30 | product_type, custom_label_0, google_product_category, unit_pricing_measure | product_type, custom_label_0, google_product_category, unit_pricing_measure | 2025/08/jellyfish-collageen-mito-life-1024x1024.webp |
| GPR-MUS-BAL-LIQ-59ML | custom_label_0, google_product_category, unit_pricing_measure | custom_label_0, google_product_category, unit_pricing_measure | 2025/08/Muscle-Balm-1024x736.webp |
| GPR-HYD-BALM-59ML | custom_label_0, google_product_category, image_link | custom_label_0, google_product_category, image_link | 2025/08/green-pasture-hydro-balm-59-ml-1024x710.webp |
| BIO-ZIN-CAP-100 | custom_label_0, unit_pricing_measure | custom_label_0, google_product_category, unit_pricing_measure | 2025/08/biofrid-zink-biotin-40-caps-1024x1024.webp |
| BIO-ALK-S-POW-250GR | custom_label_0, image_link, unit_pricing_base_measure, unit_pricing_measure | custom_label_0, google_product_category, unit_pricing_measure, unit_pricing_base_measure | 2025/08/alkala-s-1024x1024.webp |
| ECO-PEC-C-POW-454GR | product_type, custom_label_0, google_product_category, image_link, unit_pricing_base_measure | product_type, custom_label_0, google_product_category, image_link, unit_pricing_base_measure | 2025/08/econugenics-pectasol-powder-454-g.webp |
| ECO-PEC-CLR-CAP-180 | product_type, custom_label_0, google_product_category, image_link, unit_pricing_measure | product_type, custom_label_0, google_product_category, image_link, unit_pricing_measure, unit_pricing_base_measure | 2025/08/econugenics-pectaclear-180-capsules-1024x1024.webp |
| BIO-MAP-CAP-100 | custom_label_0, unit_pricing_measure | custom_label_0, google_product_category, unit_pricing_measure | 2025/08/mapurit-100caps-1024x1024.webp |
| BIO-PRO-CRM-75ML | custom_label_0, google_product_category, image_link, unit_pricing_base_measure, unit_pricing_measure | custom_label_0, google_product_category, image_link, unit_pricing_base_measure | 2025/08/biofrid-propolis-cream-75-ml-1024x1024.webp |
| MED-LAU-MON-PEL-227GR | custom_label_0, google_product_category, image_link | custom_label_0, google_product_category, image_link | 2025/08/lauricidin-monolaurin-227-g.webp |
| ESS-TEA-LIQ-300ML | product_type, custom_label_0, unit_pricing_measure | product_type, custom_label_0, google_product_category, unit_pricing_measure | 2025/08/essiac-tea-1024x1024.webp |
| BIO-ARN-CRM-75ML | custom_label_0, google_product_category, unit_pricing_base_measure, unit_pricing_measure | custom_label_0, google_product_category, unit_pricing_base_measure | 2025/08/biofrid-anica-creme-1024x1024.webp |
| BIO-CAL-CRM-100ML | custom_label_0, google_product_category, image_link, unit_pricing_base_measure, unit_pricing_measure | custom_label_0, google_product_category, unit_pricing_measure | 2025/08/calendula-creme-1024x1024.webp |
| ORG-KAL-CAP-120 | product_type, custom_label_0, image_link, unit_pricing_measure | product_type, custom_label_0, google_product_category, brand, image_link, unit_pricing_measure | 2025/08/kalawalla-120-capsules-764x1024.webp |
| GPR-FSLO-UNF-CAP-120 | custom_label_0, image_link, unit_pricing_measure | custom_label_0, google_product_category, image_link, title, description, unit_pricing_measure | 2026/12/green-pasture-skate-liver-1024x1024.webp |
| GPR-CBO-CAP-120 | custom_label_0, image_link, unit_pricing_measure | custom_label_0, google_product_category, image_link, unit_pricing_measure, unit_pricing_base_measure | 2026/12/green-pasture-butter-oil-capsules-1024x1024.webp |
| BIO-ALK-N-POW-ZNK-150GR | custom_label_0, unit_pricing_base_measure, unit_pricing_measure | custom_label_0, google_product_category, unit_pricing_measure, unit_pricing_base_measure | 2025/08/alkala-n-poeder-met-zink-1024x1024.webp |
| GPR-FCOB-CAP-120 | custom_label_0 | custom_label_0, google_product_category, unit_pricing_measure | 2025/08/fermented-cod-liver-oil-and-butter-oil-capsules-1024x1024.webp |
| HBC-COE-Q10-CAP-200 | custom_label_0, google_product_category, unit_pricing_measure | custom_label_0, google_product_category, unit_pricing_measure | 2025/08/co-enzym-q10-main-200mg-1024x1024.webp |
| GRP_COC-GHE-798ML | product_type, custom_label_0, google_product_category | product_type, custom_label_0, google_product_category | 2025/08/virgin-coconut-ghee-green-pasture-1024x1024.webp |

[Google gegevensbronnen](https://support.google.com/merchants/answer/13982673) · [Afbeeldingsvereisten](https://support.google.com/merchants/answer/6324350)
