# Holomed - onderzoek assortiment en productbeheer

**Onderzocht: 23 december 2026. Status: onderzoeksbasis en open onderzoek, geen implementatiebesluit.**

Dit dossier onderbouwt de [assortimentsroadmap](HOLOMED-ASSORTMENT-ROADMAP.md). De [veldmatrix](HOLOMED-ASSORTMENT-FIELD-MATRIX.md) vertaalt de bevindingen naar FinalVit. GitHub is de centrale versie. Publieke documentatie is gecontroleerd op de onderzoeksdatum; rechten, producttoelating en verwerking in onze eigen accounts blijven afzonderlijk te bewijzen.

## 1. Onderzoeksmethode en bewijskracht

| Onderzoek | Wel vastgesteld | Grens |
|---|---|---|
| Repository op main `acb13aebad70be38e440f9ef611140a1cd20d42b` | Bestaande catalogus, import, content, media, voorraad en lifecycle in rc.34 | Codelezing bewijst geen productie-uitrol of toekomstige functies. |
| FinalVit via bestaande WPVibe-verbinding, alleen-lezen | Actieve relevante plugins en 46 ACF-velddefinities uit meerdere groepen, inclusief subvelden en taxonomievelden | Geen 46 universele productvelden. Labels/namen bewijzen nog geen datatype, actuele vulling, formulierlogica of veilige schrijfroute. |
| Aanvullende inventaris van metavelden | Begrensde lijst van 250 sleutels met gebruiksaantallen | Geen volledige inventaris van alle metadata; geen conclusie dat niet teruggegeven sleutels ontbreken. |
| Primaire documentatie | Patronen bij Akeneo, Pimcore, commercetools, Channable, ChannelEngine; contractspecificaties bij Woo, WPML, ACF, Amazon, bol en GS1 | Geen werkende Holomed-aansluiting, geaccepteerd product of bewezen kostenbesparing. |
| Leverancierscases | Ploonk bij Akeneo en Bugaboo bij ChannelEngine als voorbeelden van bestaande praktijk | Door leveranciers gepubliceerde verhalen, geen onafhankelijke vergelijking of meetbaar resultaat voor Holomed. |

Geen klantgegevens, sleutels, volledige live exports of privéproductdossiers worden bij deze documentatie opgeslagen. Het schemaregister bevat technische veldnamen, geen inhoudelijke productgoedkeuring. De bestaande releasechecks staan in de roadmap; de toekomstige acceptatieproeven zijn nog niet uitgevoerd.

## 2. Wat gevestigde systemen leren

| Bron | Gedocumenteerd patroon | Ontwerpvoorstel voor Holomed |
|---|---|---|
| Akeneo [S01-S03] | Een family groepeert kenmerken; volledigheid kan per kanaal/taal verschillen. Productmodellen delen gegevens met hun varianten. | Scheid veldsjabloon, productgroep en categorie. Laat conceptopslag losstaan van publicatiegeschiktheid. |
| Pimcore [S04] | Een beheerde classificatiestructuur kan kenmerken en groepen uitbreidbaar organiseren. | Beperkte vaste kern plus getypeerde kenmerken; geen telkens groeiende verzameling ongestructureerde tekstvelden. |
| commercetools [S05] | Producten, varianten, selecties en kanaalgerichte tailoring zijn onderscheiden; staged en current ondersteunen voorbereiding naast gepubliceerd materiaal. | Eén centrale identiteit, zichtbare bestemmingsafwijkingen en een nieuwe conceptversie naast de laatst gepubliceerde versie. |
| ChannelEngine [S06-S07] | Categorie- en inhoudsmappings en productgerichte foutfeedback. Een eigen validatie kan minder controleren dan de marketplace zelf. | Een groen lokaal resultaat is geen bewijs van externe acceptatie. Fouten horen bij het betreffende veld, artikel en kanaal. |
| Channable [S08-S09] | Inrichting via regels, categorieën, velden en foutopvolging. Het beheren van een kanaal heeft ook gevolgen voor welke artikelen worden aangeboden. | Mapping één keer beheren door bevoegde beheerders; medewerkers voeren productgegevens in. Expliciet afbakenen welke bestaande listings Holomed mag beheren of intrekken. |

**Conclusie als voorstel:** Holomed kan een gerichte centrale productlaag en eigen adapters krijgen. Dit onderzoek rechtvaardigt niet de eerdere algemene uitspraak dat een dienst als Channable zeker overbodig is. De waarde van zo'n dienst zit ook in onderhoud, veranderende schemas, foutafhandeling en operationele ondersteuning. Vergelijk daarvoor een echte afgebakende route, inclusief orders, voorraad, beheeruren, kosten en uitstapmogelijkheid. Het centrale productmodel moet bruikbaar blijven bij zowel een directe als een uitbestede aansluiting.

## 3. Wat de huidige code kan dragen, en wat eerst moet veranderen

| Bestand / functie | Bevinding op rc.34 | Gevolg voor roadmap |
|---|---|---|
| [portal-catalog.php](../portal-catalog.php), `fv_cat_commit()` / `fv_cat_build()` | Volledige import deactiveert bestaande masters, units en bronrecords en bouwt de Woo-projectie opnieuw. De kernsamenvatting wordt vanuit de bron opgebouwd. | AS-01: bronaanwezigheid en centraal bestaan scheiden vóór native creatie. Controleer centrale edits bij herimport. |
| Hetzelfde bestand, `fv_cat_http()` / `fv_cat_usable_sql()` | Woo-opvraging gebruikt gepubliceerde producten; bruikbare catalogus vereist een actieve master. | Een native concept mag niet afhangen van een gepubliceerde Woo-record. Bronverdwijning is geen centrale verwijderopdracht. |
| Hetzelfde bestand, schema van `fv_catalog_records` | Externe `source_id` is een globale numerieke primaire sleutel binnen deze bronopzet. | Externe referenties moeten een aansluiting/account en entiteitsoort krijgen; bestaande interne identiteit behouden. |
| [portal-catalog-content.php](../portal-catalog-content.php) | Centrale taalinhoud en kanaalafwijkingen met goedkeuring/historie zijn herbruikbaar. Vaste tekstvelden hebben nog geen volledige unitdimensie. | Hergebruik revisies en beoordeling; breid variantinhoud doelgericht uit. |
| [portal-media.php](../portal-media.php) | Product-/unitbeelden en kanaal-/taalafwijkingen zijn aanwezig. Externe IDs komen uit de huidige broncontext. | Geen nieuw los beeldsysteem; controleer scoped identificaties en echte publicatieroute. |
| [portal-inventory.php](../portal-inventory.php), [portal-free-stock.php](../portal-free-stock.php) | Lokale voorraadmutaties, locks/revisies, kanaallimieten en afzonderlijke vrije-voorraadwaarneming. | Kanaallimiet is geen gedeelde reservering; bronmoment en reeds verwerkte orders bepalen veilige berekening. |
| [portal-exact-mapping.php](../portal-exact-mapping.php) | Bevestigde Exact-mappings en stukseenheden; import en voorraad hebben eigen controles. | Geen doosconversie uit een omschrijving raden. Oude Exact-installatie en procesdekking onderzoeken. |
| [catalog.php](../catalog.php), [lifecycle-contract](HOLOMED-ASSORTMENT-LIFECYCLE.md) | Beheer en lokale status/prullenbak; geen complete native aanmaak- en kanaalpublicatieroute. | Bestaande functies behouden. Status in Holomed niet als live shopstatus presenteren. |

**Aanvullende risico's:** de laatste bronpayload en het waarnemingsmoment vormen geen volledige historie van bronversies. Kanaalselecties zijn nog geen accountgebonden listings met eisenversie, uitvoertaak en bevestigde externe status. Bundelvelden bewaren betekent niet dat componentvoorraad, retouren of pakketassemblage werken.

**Terugval vraagt eigen bewijs:** een additieve databasemigratie voorkomt niet dat de oude rc.34-importer native producten weer onbruikbaar maakt. Een compatibele terugvalversie of begrensde import-/schrijfpauze plus behoud van tussentijdse wijzigingen moet onderdeel van AS-01 zijn.

## 4. FinalVit: WooCommerce, WPML en ACF

WooCommerce documenteert product- en variantresources [S10]. WPML voegt taal en vertaalrelaties toe. De actuele documentatie beschrijft dat oorspronkelijke varianten vóór de vertaalde variabele parent worden gemaakt; WPML maakt daarbij de vertaalde varianten. De vereiste versies en dit gedrag moeten op onze staginginstallatie worden gecontroleerd [S11]. Zelf elke taalvariant onafhankelijk creëren kan dus de verkeerde aanpak zijn.

ACF ondersteunt lezen en schrijven via REST, maar veldgroepen zijn standaard niet zichtbaar in die API. Opt-in en authenticatie zijn afzonderlijke voorwaarden [S12]. De huidige alleen-lezen inventaris via WPVibe bewijst geen toegankelijke schrijfroute vanaf de Holomed-hosting. Alle groepen openbaar zetten is geen noodzakelijke of goedgekeurde oplossing.

**Proef vóór AS-04:** bepaal de eigenaarplugin per gegeven; leg huidig lees-/schrijfgedrag en toegangsrechten vast; test op staging één eenvoudig en één variabel product inclusief bestaande EN/NL-relaties, relevante extra velden, attributen, beelden en herhaalpoging. Controleer ook custom hooks, taxonomievertaling, voorraadkoppeling en feed-/SEO-effecten. DE is een voorziene taal; niet veronderstellen dat alle bestaande producten die vertaling al hebben. Gebruik ondersteunde pluginlogica; geen directe databasewijzigingen als generieke publicatieadapter.

## 5. Amazon: vier verschillende vormen van gereedheid

1. **Account en app:** het eerder door de eigenaar bevestigde Professional-account is een uitgangspunt, geen nieuw gecontroleerd accountbewijs. Private ontwikkelaarsregistratie wordt beoordeeld [S13]. Product Type Definitions vereisen verkopersautorisatie en de Product Listing-rol in profiel en app [S14].
2. **Schema:** eisen hangen onder meer af van producttype, marketplace, verkoper en parent/child-rol. De presentatie-`locale` van een schema is niet automatisch de taal waarin productinhoud wordt aangeleverd [S14-S15].
3. **Producttoelating:** een bestaand ASIN aanbieden en een nieuw catalogusproduct aanmaken zijn andere werkpaden [S16]. Account-/categorie-/merk-/productspecifieke beperkingen en vereiste bewijsstukken moeten apart worden gecontroleerd.
4. **Extern resultaat:** een technisch geaccepteerde inzending kan later inhoudelijke fouten opleveren. Issues en werkelijk gepubliceerde gegevens moeten worden teruggelezen [S17].

**Voorstel voor AS-03/AS-06:** bewaar schema/context/versie en controlemoment; vernieuw eisen en hercontroleer getroffen concepten; gebruik meldingen met periodieke controle als vangnet. Toon de afzonderlijke toegang-, inhoud- en verwerkingsstatussen. Bepaal de pilot pas na een alleen-lezen account- en producttypecontrole. Amazon-toegang mag het bouwen van zelfstandig Holomed-conceptbeheer niet blokkeren.

Open: welke markten en supplementcategorieën worden als eerste gekozen, welke rechten zijn verleend, welke product-/fabrikantdocumenten vraagt het daadwerkelijke account, en wie beoordeelt deze? Publieke of Amerikaanse documentatie bewijst geen EU-productspecifieke toestemming.

## 6. Bol: inhoud, aanbod en varianten afzonderlijk

De Product Content-documentatie beschrijft een datamodel met classificaties, kenmerken, waarden en afhankelijkheden. Verplichting is dus niet één vaste lijst voor het hele assortiment [S18]. Offers v11 beheert het commerciële aanbod; een verwerkt verzoek en een verkoopbaar aanbod zijn afzonderlijk te controleren [S19].

**Versiedeadline:** bol bevestigt op 30 oktober 2026 dat **Offers v10 op 1 februari 2027 wordt beëindigd**. Een nieuwe offerconnector daarom op v11 voorbereiden. Dit is geen bewijs dat Holomed v10 gebruikt en geen algemene einddatum voor Product Content v10 [S20-S21]. Leg API-versies per onderdeel vast.

De familiedocumentatie noemt onder andere gelijke classificatie/merk, passende onderscheidende kenmerken, maximaal 70 artikelen en vertraagde verwerking. Zij beschrijft beperkte feedback en ontkoppeling via Seller Dashboard. De uitleg over bewaring van de aangeleverde familiesleutel is intern tegenstrijdig: niet opgeslagen tegenover 28 dagen [S22]. Dit blijft een concrete onderzoeksvraag, geen door ons op te lossen aanname.

**Gevolg:** eigen variantrelaties duurzaam bewaren; classificatie en familie-indeling met echte producten bewijzen; geen universele parent/child-export of gegarandeerd automatische herstelactie beloven. Afbakenen welke bestaande offers Holomed beheert. Verificatie van verkoopbaarheid en productgroepering krijgt apart bewijs.

## 7. Identiteit, verpakking en productbewijs

GS1 maakt onderscheid tussen identificatie van een handelsartikel en gegevens over een partij. Varianten en verpakking moeten volgens de toepasselijke identificatieregels worden beoordeeld [S23-S24]. Holomed krijgt een eigen stabiele sleutel; een gewijzigde GTIN of externe ID mag historische orders en voorraadrelaties niet breken. Een correcte controlecijferberekening bewijst nog niet dat de code bij het bedoelde product hoort.

Voor supplementen blijven inhoudelijke productbeoordeling en markteisen naast technische schemavalidatie bestaan. De Europese Commissie beschrijft dat lidstaten productmeldingen kunnen verlangen [S25]. Het claimregister noemt voorwaarden/beperkingen en ook categorieën claims die nog buiten het register staan [S26]. Daarom geen automatisch juridisch groen vinkje op basis van één zoekresultaat, vertaling of afwezigheid in een lijst.

**Onderzoekstaak:** per gekozen product/markt bronetiket, samenstelling, gebruik, claims en toepasselijke documenten laten beoordelen door een aangewezen inhoudelijk verantwoordelijke. Resultaat, bewijsbron, geldigheid en relevante taal bewaren. Alleen de betreffende publicatie wacht op dit bewijs; veilige conceptvoorbereiding kan doorgaan.

## 8. Wat we bewust nog niet concluderen

SEO-uitvoering blijft geparkeerd in issue #56. Google onderscheidt permanente en tijdelijke redirects en behandelt verdwenen pagina's via hun HTTP-status [S27-S28]. De voorgestelde gebruikerskeuze beschrijft daarom de situatie van het product; de latere adapter kiest en verifieert de bijbehorende URL-afhandeling. Een marketplaceaanbod stopzetten is geen eigen webshopredirect.

- Geen volledige genormaliseerde veldinventaris: de 46 ACF-definities moeten nog worden verbonden aan werkelijke producten, typen, substructuren, talen en formulieren.
- Geen bewezen native migratie, plugin-write of marketplace-aanmaak. Hiervoor bestaan nu voorgestelde proeven en voorwaarden.
- Geen aangetoonde centrale voorraadreservering of real-time Exact-koppeling. Een wekelijkse momentopname is geen actuele orderadministratie.
- Geen goedgekeurde kanaalvolgorde, alle-landenuitrol, nieuwe abonnementen of definitieve zelfbouwkeuze.
- Geen betrouwbare kosten-/doorlooptijdramingen voordat productscope, accounttoegang, infrastructuur en onderhoudslast concreet zijn.

Vervolgvragen, verantwoordelijken en blokkerende fase horen in AS-00 en het besluitenregister. Deelroutes mogen afzonderlijk afronden: het native fundament wacht op zijn eigen bron-/modelbesluiten, niet op alle toekomstige kanalen.

## 9. Bronnenregister

Alle bronnen hieronder zijn op **23 december 2026** geraadpleegd. Links verwijzen naar primaire documentatie of duidelijk gelabelde leverancierscases. Bij uitvoering opnieuw actualiteit controleren; geen bron is een accountgebonden acceptatiebewijs.

| ID | Bron |
|---|---|
| S01 | [Akeneo - families en variant families](https://help.akeneo.com/en_US/serenity-build-your-catalog/30-serenity-manage-your-families-and-variant-families) |
| S02 | [Akeneo - attributes](https://help.akeneo.com/serenity-build-your-catalog/serenity-manage-your-attributes) |
| S03 | [Akeneo - products with variants](https://help.akeneo.com/serenity-your-first-steps-with-akeneo/serenity-what-about-products-with-variants) |
| S04 | [Pimcore - Classification Store](https://docs.pimcore.com/platform/Pimcore/Objects/Object_Classes/Data_Types/Classification_Store/) |
| S05 | [commercetools - Product Catalog APIs](https://docs.commercetools.com/api/product-catalog-apis-overview) |
| S06 | [ChannelEngine - content mappings](https://support.channelengine.com/hc/en-us/articles/4409502386461-ChannelEngine-content-mappings) |
| S07 | [ChannelEngine - validation and feedback](https://support.channelengine.com/hc/en-us/articles/4409502604061-ChannelEngine-listed-products-validation-and-feedback) |
| S08 | [Channable - bol channel setup](https://helpcenter.channable.com/list-advertise/bol/list-items-on-bol/how-to-set-up-a-bol-channel) |
| S09 | [Channable - Amazon errors](https://helpcenter.channable.com/list-advertise/amazon/list-items-on-amazon/how-to-solve-common-amazon-errors) |
| S10 | [WooCommerce - product REST resources](https://github.com/woocommerce/woocommerce-rest-api-docs/blob/trunk/source/includes/wp-api-v3/_products.md) |
| S11 | [WPML - WooCommerce REST API](https://wpml.org/documentation/support/wcml-rest-api/) |
| S12 | [ACF - WordPress REST API integration](https://www.advancedcustomfields.com/resources/wp-rest-api-integration/) |
| S13 | [Amazon - private developer registration](https://developer-docs.amazon/sp-api/docs/register-as-a-private-developer) |
| S14 | [Amazon - retrieve a Product Type Definition](https://developer-docs.amazon/sp-api/docs/retrieve-a-product-type-definition) |
| S15 | [Amazon - getDefinitionsProductType](https://developer-docs.amazon/sp-api/reference/getdefinitionsproducttype) |
| S16 | [Amazon - listing management workflows](https://developer-docs.amazon/sp-api/docs/building-listings-management-workflows-guide) |
| S17 | [Amazon - listing issues](https://developer-docs.amazon/sp-api/docs/manage-listings-issues) |
| S18 | [Bol - Product Content API](https://api.bol.com/retailer/public/Retailer-API/v10/functional/retailer-api/product-content-api.html) |
| S19 | [Bol - Offers v11](https://api.bol.com/retailer/public/Retailer-API/v11/functional/offer-api/offer-api.html) |
| S20 | [Bol - Offers v10 einddatum, herinnering 30 oktober 2026](https://developers.bol.com/en/news/reminder-offers-api-v10-will-be-discontinued-on-february-1-2027/) |
| S21 | [Bol - Offers v11 beschikbaar, 19 januari 2026](https://developers.bol.com/en/news/offer-api-v11-live/) |
| S22 | [Bol - product families](https://api.bol.com/retailer/public/Retailer-API/v10/functional/retailer-api/product-families.html) |
| S23 | [GS1 - informatie bij identificatiesleutels](https://support.gs1.org/support/solutions/articles/43000734469-what-kind-of-information-is-linked-to-the-gs1-identification-key-) |
| S24 | [GS1 - System Architecture](https://ref.gs1.org/architecture/system-architecture/) |
| S25 | [Europese Commissie - food supplements](https://food.ec.europa.eu/food-safety/labelling-and-nutrition/food-supplements_en) |
| S26 | [Europese Commissie - EU register of health claims](https://food.ec.europa.eu/food-safety/labelling-and-nutrition/nutrition-and-health-claims/eu-register-health-claims_en) |
| S27 | [Google Search Central - redirects](https://developers.google.com/search/docs/crawling-indexing/301-redirects) |
| S28 | [Google - HTTP-status en crawlen](https://developers.google.com/search/docs/crawling-indexing/http-network-errors) |
| C01 | [Akeneo - Ploonk, leverancierscase](https://www.akeneo.com/customer-story/ploonk/) |
| C02 | [ChannelEngine - Bugaboo, leverancierscase](https://www.channelengine.com/nl/blog/bugaboo-success-story) |

## 10. Onderhoud van dit dossier

Leg bij nieuwe bevindingen vast: datum, bron/versie, waargenomen feit, bewijsbeperking, gevolg voor besluit of fase en eerstvolgende proef. Behoud eerdere besluiten met hun context; een gewijzigde eis heropent het betrokken punt. Wijzigingen in dit dossier zijn geen automatische toestemming voor productpublicatie of voor het aansluiten van betaalde diensten.

## 11. Ontwerptoets voor nieuw product · 30 december 2026

[Akeneo over varianten](https://help.akeneo.com/serenity-your-first-steps-with-akeneo/serenity-what-about-products-with-variants) en [commercetools over producttypen en varianten](https://docs.commercetools.com/api/product-catalog-apis-overview) ondersteunen de keuze om gemeenschappelijke gegevens één keer te vragen en echte uitvoeringen afzonderlijk te behandelen. De eerste Holomed-proef laat de medewerker zelf de bestaande keuzes invullen. Een automatisch gegenereerd raster zou niet-bestaande combinaties kunnen toevoegen.

De [foutmeldingen van het GOV.UK Design System](https://design-system.service.gov.uk/components/error-message/), [WCAG 2.2 over herkenbare invoerfouten](https://www.w3.org/WAI/WCAG22/Understanding/error-identification) en [statusmeldingen](https://www.w3.org/WAI/WCAG22/Understanding/status-messages.html) zijn gebruikt om de interactie te toetsen. Een mogelijke dubbeling staat bij de zoekresultaten en is met het toetsenbord bereikbaar. Na bevestigde opslag en een mislukte verversing kan de medewerker het opgeslagen product opnieuw laden. De reeds geaccepteerde wijziging wordt daarbij niet opnieuw verstuurd.

De visuele proef liet zien dat de zoekhulp op een smal scherm niet paste. Het zoekveld heeft nu een vast label dat ook zichtbaar blijft tijdens het typen. De browserproef controleert invoerbehoud, toetsenbordfocus, resultaten en bereikbaarheid van de opslagknop. Handmatige bediening met schermlezer, zoomen, contrastmeting en medewerkerproeven blijven open.
