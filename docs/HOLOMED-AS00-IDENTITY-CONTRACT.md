# AS-00 · Werkcontract productidentiteit, bronnen en proefbewijzen

**23 december 2026 · H02 · werkdocument, geen vastgestelde implementatiebesluiten.** Basis: `main` commit `4b682ece2f206b2e8a8c192f49765378df488154`, bestaande [assortimentsroadmap](HOLOMED-ASSORTMENT-ROADMAP.md), [veldmatrix](HOLOMED-ASSORTMENT-FIELD-MATRIX.md) en [onderzoek](HOLOMED-ASSORTMENT-RESEARCH.md). Volgt issue #57. Geen live producten gelezen of gewijzigd voor dit document.

## 1. Afbakening en bewijsstatus

De bestaande rc.34-master/units, meertalige inhoud, media, Exact-koppelingen, voorraad en lifecycle zijn uitgangspunt. De huidige Woo-import kan bronrecords inactiveren en opnieuw opbouwen. **Native productcreatie is niet veilig zonder bewezen importisolatie (AS-01).** De huidige portal ondersteunt nog geen volledige eigen productcreatie, kanaalpublicatie of gezamenlijke marketplace-orderverwerking.

Dit document definieert toetsbare *voorgestelde* contracten om het eerste implementatie-PR af te bakenen; het legt geen ontbrekende bedrijfsfeiten vast en mag niet worden gelezen als B01-B04-eigenaarsgoedkeuring.

## 2. Minimaal identiteit- en broncontract (voorgesteld)

| Object | Sleutel en invariant | Toets |
|---|---|---|
| Productfamilie/master | Bestaande Holomed master-ID blijft stabiel; nieuwe native master krijgt een eigen interne ID, nooit afgeleid van SKU/GTIN/Woo-ID | Herimport, hernoemen en vertaling veranderen interne identiteit niet |
| Verkoopbare unit | Elke uitvoering heeft een stabiele eigen Holomed unit-ID en verwijst naar de master; eenvoudig product heeft ook een unit | Alleen echte verkoopbare combinaties, geen automatische cartesiaanse varianten |
| Externe referentie | Scope: organisatie + connector + account + entiteitstype + extern ID als string; plus interne doel-ID | Hetzelfde `123` in twee accounts blijft twee referenties |
| Bronobservatie | Snapshot/import-run-ID, connector, account, entiteitstype, externe ID, bronversie waar beschikbaar, tijd, status en expliciete volledigheid van *dezelfde* scope | Een mislukte of gedeeltelijke import markeert niets als verdwenen |
| Beheerde veldwaarde | Sleutel + scope (master/unit/taal/bestemming) + getypeerde waarde + staat + herkomst + revisie + beoordelingsstatus | Onbekend, nul, n.v.t., geërfd en overschreven hebben verschillend gedrag |
| Variantdefinitie | Stabiele attribuutsleutel, datatype, toegestane opties en daadwerkelijke unit/optierelaties | Smaak is geen vertaling of extra voorraadkopie |
| Listing | Unit + kanaal + connector/account + markt + externe listing/productrelatie + verzend-/acceptatiestatus | Productfeed-acceptatie bewijst geen online verkoopbaarheid |

IDs zijn intern stabiel, ondoorzichtig en niet herbruikbaar. Identifiers zoals SKU/GTIN worden als *strings* en met verificatiestatus bewaard. Een geslaagde GTIN-checkdigit controleert niet het merk, de inhoud of verpakking. Teksten en productinformatie die niet aantoonbaar zijn, blijven onbekend.

## 3. Gedragscontract vóór native schrijfroute

1. **Import met scope:** alleen bronobservaties binnen de aantoonbaar volledig verwerkte scope actualiseren; nooit alle native masters/unitrecords inactiveren. Bij time-out, ontbrekende pagina, onvolledige WPML-variant of onbekende volledigheid: geen afwezigheidsconclusie.
2. **Veldeigenaarschap:** Woo-, Exact- en Holomed-writes krijgen expliciete veldscope. Externe wijzigingen overschrijven geen beoordeelde centrale waarde zonder conflictmelding; geaccepteerde broncorrecties blijven mogelijk.
3. **Concurrency:** elke wijziging controleert de verwachte product-/veldrevisie en rechten onder dezelfde relevante lock. Bij conflict behoud beide waarden en toon de medewerker een herstelkeuze; nooit stilzwijgend 'last write wins'.
4. **Voorraad:** fysiek, vrij, kanaalplafond en reservering gescheiden bewaren. Een nog onbekende native voorraad is geen nul. AS-02-concept aanmaken veroorzaakt geen mutatie, order of shoppublicatie.
5. **Overerving:** gedeelde informatie eenmaal vastleggen, maar units mogen uitsluitend werkelijk afwijkende waarden overschrijven. Maak herkomst en terugkeer naar gedeelde waarde zichtbaar.
6. **Publicatie:** concept bewaren is onafhankelijk van publicatietoestemming. Publicatietaak bindt beoordeelde revisie, units, bestemmingen, veldscope, schema-/mappingversie en adapterconfiguratie; readback bepaalt online status.
7. **Terugval:** vóór migratie een compatibele rollbackroute testen die native data en álle na migratie geaccepteerde writes behoudt. Terugzetten van uitsluitend een oude databasebackup is onvoldoende.

## 4. Proefproducten: bronbewijs nog te verzamelen

| Proef | Bronbewijs dat nodig is | Beslissing die het mogelijk maakt |
|---|---|---|
| P01 eenvoudig bestaand FinalVit-artikel | Echt Woo-parent/unit-ID, SKU/GTIN indien aanwezig, WPML-relaties, relevante ACF-groep + *waarde/type*, verpakking, media, Exact-relatie; alleen veilige niet-persoonsgebonden gegevens | Minimaal native conceptschema, B01/B02/B03 |
| P02 Cod Liver Oil & Butter Oil Gel 188 ml, bevestigde smaken neutraal/kaneel/chocolade | Werkelijke Woo-parent en variant-ID's; attributen en waarde-ID's; labels/ingrediënten per smaak, EN/NL-relaties, foto-rollen, GTIN per verpakking, bronupdates | Variantassen, unitverschillen, taal/beeldscope, B03 |
| P03 bestaande bundel of bundelverwijzing | Werkelijke producttype/plugin, componentrelaties, hoeveelheden, prijs, voorraadmodel en ordergedrag; onderscheid cross-sell, virtueel pakket of fysiek pakket | B04; geen bundelvoorraad aannemen |

Geen van deze regels bevestigt dat de bronrecords al volledig zijn onderzocht. Eerst read-only bronproeven (met minimaal noodzakelijke, niet-gevoelige output); pas daarna detailbesluiten en AS-01-migratiecode.

## 4a. Read-only bronproef op 23 december 2026

Via de bestaande geverifieerde WPVibe-verbinding van FinalVit is de **read-only** WooCommerce Ability `woocommerce/products-query` uitgevoerd. Site-info bevestigde WordPress 7.2, PHP 8.5.14 en WPVibe 1.25.2. Actieve plugins omvatten ACF Pro, WPML, WooCommerce Multilingual en WooCommerce Product Bundles; de exacte WooCommerce-/WPML-/ACF-pluginversies moeten nog uit een versiegerichte broncontrole worden opgeslagen.

| Proef | Waargenomen bronrecord | Afbakening |
|---|---|---|
| P01 eenvoudig | Maca Capsules 350 mg, Woo-ID 19230, type `simple`, SKU `ORO-MACA-CAP-100`, product-GTIN `8594055381112` | Geen etiket-/ACF-/Exact- of eigenaarbewijs opgehaald |
| P02 variant-parent | Fermented Cod Liver Oil & Butter Oil Gel (Green Pasture), Woo-ID 10726, type `variable`, attribuut ID 13: `Taste`, toegestane opties `chocolate`, `cinnamon`, `neutral` | Parent heeft geen eigen SKU of GTIN; géén bewijs over complete EN/NL-groepering of ACF |
| P02 variant | Woo-ID 10739, Chocolate, SKU `GPR-FCOB-CHO-GEL-188ML`, GTIN `196852864348` | GTIN is bronwaarde, identificatie/etiket niet onafhankelijk bevestigd |
| P02 variant | Woo-ID 10740, Cinnamon, SKU `GPR-FCOB-CIN-GEL-188ML`, GTIN `196852085866` | Idem |
| P02 variant | Woo-ID 10741, Neutral, SKU `GPR-FCOB-UNF-GEL-188ML`, GTIN `196852293599` | Idem |
| P03 bestaande bundel | Collagen peptides - 454 g - Great Lakes Wellness - DUOPACK, Woo-ID 19516, type `bundle`, SKU `GLW-COL-HYD-POW-454GR-455` | REST bewijst twee verplichte bundled-itemregels (ID 21 en 23), beide verwijzen naar componentproduct Woo-ID 19328, elk aantal 1; beide `priced_individually=false`, `shipped_individually=false`; bundel `manage_stock=true`. Orderaantallen, boekingslogica, fysieke voorraad en terugval nog niet end-to-end bewezen |

P03 is dus een werkelijk samengesteld WooCommerce Product Bundles-product, niet slechts een promotionele cross-sell. Omdat de twee afzonderlijke bundle-itemrecords dezelfde product-ID hebben, mag Holomed componentidentiteit niet afleiden uit unieke product-IDs alleen; aantallen moeten per componentregel en vervolgens per product worden geaggregeerd. De bundel-stockinstelling bewijst op zichzelf geen correcte gedeelde voorraadberekening.

De WooCommerce-query met exacte Engelse gelnaam en `lang=nl` leverde geen match op. Dit is **geen** bewijs dat een Nederlandse vertaling ontbreekt; zoekgedrag, naamverschillen en expliciete WPML-relaties moeten nog worden gecontroleerd. De WPVibe-verbinding is als geauthenticeerd read-only geverifieerd; het bestaan ervan bewijst geen productie-schrijftoegang vanuit Holomed.

De proef bevestigt dat de drie smaakuitvoeringen afzonderlijke verkoopbare Woo-variantrecords zijn. Zij bevestigt niet zonder aanvullend leverancier-/etiketbewijs dat alle productfeiten per smaak gelijk zijn.

## 4b. WPML-identiteit en actuele pluginversies (read-only)

Een gerichte SELECT op `icl_translations`, **met `element_type` gecontroleerd**, bevestigde:

| Object | EN Woo-ID | NL Woo-ID | WPML TRID |
|---|---:|---:|---:|
| Gel-parent | 10726 | 18437 | 10726 |
| Gel Chocolate | 10739 | 18458 | 10739 |
| Gel Cinnamon | 10740 | 18459 | 10740 |
| Gel Neutral | 10741 | 18460 | 10741 |
| Maca eenvoudig | 19230 | 20021 | 122082 |
| Collagen DUOPACK | 19516 | 19517 | 122163 |

**Belangrijk:** WooCommerce-ID `19230` en `19516` komen óók voor als `element_type=comment` met andere `trid`-waarden. Een vertaalquery op `element_id` zonder `element_type` kan foutief mappen. Een exacte Engelse zoekterm met `lang=nl` had eerder geen resultaat, ondanks bestaande NL-relaties; zoeken is dus geen vertaalrelatiebewijs.

Werkelijke actieve versies op 23-12-2026: WooCommerce **11.4.1**, WPML Multilingual CMS **5.4.2**, WPML Multilingual & Multicurrency for WooCommerce **5.9.3**, ACF Pro **6.8.13.1**, ACF Multilingual **5.4.1**, WooCommerce Product Bundles **8.9.2**. Gelezen met WPVibe `plugin list --status=active`; geen plugins gewijzigd.

Deze lezing bevestigt huidige bronidentiteiten, maar nog geen veilige cross-language write-route, ACF-veldsemantiek of meertalige publicatie.

## 4c. ACF-/metadata-aanwezigheid uit proefset (read-only)

Op 23-12 is zonder inhoud te exporteren voor P01/P02/P03 de aanwezigheid en ruwe byte-lengte van geselecteerde metavelden onderzocht. Bij gel-parent 10726 zijn `gebruik` (231 bytes), `dieet_beperkingen` (277), `feed_title` (53), `key_ingredients` (1) en `faq_items_product` (2) aanwezig; bij NL-parent 18437 zijn respectievelijk 257, 277, 49, 1 en 2 bytes aangetroffen. Op zes gel-varianten staat `_wcml_duplicate_of_variation`; verdere sleutelwaarden en duplicaatsemantiek moeten samen met WPML worden gecontroleerd. De gel-varianten tonen in deze **beperkte veldset** geen `gebruik`/`dieet_beperkingen`-waarden, wat niet bewijst dat alle variantgegevens gelijk zijn.

Bij P01 Maca staat `gebruik` (112 bytes) en een **lege** `dieet_beperkingen`-waarde. Bij P03 DUOPACK staat `gebruik` (847 bytes) en ook een lege `dieet_beperkingen`-waarde. Beide lege velden mogen niet naar de productclaim 'geen allergenen/beperkingen' worden omgezet. `key_ingredients` met lengte 1 mag evenmin zonder type-/waardevalidatie als echte ingrediëntenlijst worden geïnterpreteerd. `_woosea_ean` is op de onderzochte ouders leeg, ook bij Maca met een WooCommerce product-GTIN; feed-veld en productidentificatie zijn aparte bronvelden.

**AS-00 vervolg:** ACF-veldtype, repeaterstructuur, echte betekenis, getoetste inhoudelijke eigenaar en relevante variant-uitzonderingen onderzoeken vóór consolidatie. Deze deelproef bevestigt uitsluitend veldpresentie en byte-lengtes.

## 4d. Gecontroleerde ACF-veldtypes en betekenisrisico

Aanvullende `acf-field`-definities uit `wp_posts` zijn gericht read-only gecontroleerd:

| Veld | ACF-type | Relevante betekenis en migratiegrens |
|---|---|---|
| `gebruik` | `wysiwyg` | Rijke gebruikstekst; niet zonder inhoudelijke review naar een gestructureerde dosering transformeren. |
| `dieet_beperkingen` | `checkbox`, **14 keuzes** | Label 'Allergenen of beperkingen', maar aantoonbare keuzes omvatten 'Glutenvrij', 'Graanvrij', 'Zuivelvrij', 'Sojavrij', 'Notenvrij', 'Keto-vriendelijk', 'Paleo-vriendelijk'. Dit mengt afwezigheidsclaims, dieetgeschiktheid en marketing-/productieclaims; **niet** omzetten naar een binaire lijst 'bevat allergenen'. Elke gekozen claim vraagt eigen broncontrole. |
| `key_ingredients` | `repeater` | Byte-lengte 1 op het parentproduct vertegenwoordigt geen bewezen ingrediëntenlijst. Subvelden en echte rijen afzonderlijk lezen; '0 rijen' is geen bevestiging van ingrediëntenloosheid. |
| `faq_items_product` | `repeater` | Vraag-/antwoordrijen met eigen taal- en publicatiescope; geen enkel tekstveld. |

Geen van de vier velddefinities is als verplicht geconfigureerd (`required=0`). Dat betekent niet dat ontbrekende productetiket- of marketplaceinformatie optioneel is. De actuele WPML-veldinstellingen zijn slechts deels bekeken; vertaal-/kopiegedrag nog per subveld vaststellen.

**Gevolg voor B02/B03:** behoud de originele ACF-gegevens ongewijzigd als bronlaag; normaliseer claims, ingrediënten en gebruik pas na expliciete betekenis- en bewijsregels. Kanaalmapping mag geen commercieel/medisch feit afleiden uit de aanwezigheid van een checkbox.

## 4e. Onderzochte subvelden: geen ingrediëntendatabase

De repeater `key_ingredients` bestaat uit drie aangetroffen subvelden: `ki_afbeelding` (**image**), `ki_titel` (**text**) en `ki_tekst` (**textarea**). Het is daarmee een *presentatieblok* voor geselecteerde ingrediënten, geen bewezen volledige samenstellingslijst. De toekomstige PIM-ingrediënten/etiketbron mag niet automatisch uit deze marketingrepeater worden gevuld.

De repeater `faq_items_product` bestaat uit `faq_question` (**text**) en `faq_answer` (**textarea**). Bewaar rijstructuur, volgorde en taal; kopieer geen Nederlandse FAQ als Duitse vertaling.

De volledige definitie van `dieet_beperkingen` bevestigt naast de eerder genoemde opties onder meer `Gekweekt zonder hormonen`, `Gekweekt zonder antibiotica`, `In de wei gekweekt`, `Grasgevoerd`, `Duurzaam geproduceerd`, `BPA-vrij` en `NON-GMO getest`. Dit zijn verschillende typen product-, herkomst-, productie- en materiaalclaims. **B02-grens:** sla de oorspronkelijke keuze als bronwaarneming op; alleen afzonderlijk gevalideerde claims met bewijs en marktregels krijgen een genormaliseerde, publiceerbare betekenis.

## 5. Open technische keuzes (met voorlopige voorkeur)

- **B01:** eenvoudige producten en echte varianten als eerste native *concept*-scope; bestaande bundels intact en alleen lezen zolang P03 niet is bewezen.
- **B02:** Holomed eigenaar van interne identiteit, beoordeelde centrale productfeiten en concept; Woo voorlopig bron van bestaande externe product-/vertalingsstructuur; Exact-waarnemingen/voorraad volgens bestaand afzonderlijk eigenaarschap. Per veld nog definitief toetsen.
- **B03:** eerste variant-as uit werkelijke P02-smaakwaarden; geen generiek tekstveld als ongetypeerd universeel attribuut. SKU, GTIN, unit en handelsverpakking afzonderlijk.
- **B04:** géén afgeleide doos/stuksconversie en geen automatische voorraad-/orderbundellogica zonder bewezen samenstelling.

Dit zijn implementatiehypothesen, geen stilzwijgende eigenaarsbesluiten. Voor niet-verifieerbare commerciële of juridische betekenissen is afzonderlijke bron- of eigenaarsbeoordeling nodig.

## 6. Eerste AS-01 implementatie-/acceptatieslice

1. Inventariseer bestaande importcode, schema en lock-/revisiepaden op actuele main; leg gericht per aangeraakte tabel/functie de bestaande invariant vast.
2. Voeg onafhankelijke native identiteits-/bron-scope toe met additieve migratie en herhaalbaar backfill-plan; geen publicatie-API.
3. Test T01 (volledige/onderbroken herimport), T02 (botsende externe IDs/GTIN-verpakkingsfout), T03 (gelijktijdige edits) en T12 (rollback met tussentijdse accepted writes) met geïsoleerde fixtures.
4. Verifieer behoud van bestaande Woo-ID, master/unit-ID, EN/NL-relaties, beelden, Exact-koppelingen, fysieke/vrije voorraad, prullenbak/lifecycle en historische revisies op vóór/na-snapshots.
5. Hergebruik de bestaande Inter/teal/donkere zijbalk en componenten; pas na geslaagde AS-01-kern het AS-02 editorprototype testen op desktop/tablet/mobiel.
6. Merge uitsluitend volgens AGENTS.md en groene toepasselijke controles; geen live schrijfacties, deployment of externe publicatie.

**Status 23-12:** voorbereid/gespecificeerd. Niet ontwikkeld, niet getest, niet gemerged naar main en niet gedeployed. Issue #56/B10 blijft geparkeerd. De zeven masterprioriteiten zijn ongewijzigd.
