# FinalVit · broncontrole 30 december 2026

Alleen-lezen controle in de tijdzone Europe/Amsterdam. Prioriteit 1 blijft open. Bronnen zijn de productieomgeving via WPVibe, WooCommerce en WPML, bestaande AdTribes-bestanden, Merchant Center, GA4, Tag Manager en Google Ads. Geen ruwe exports, identificatoren van bestellingen, klantgegevens of financiële detailwaarden in GitHub.

## D04 · Shopping en beelden

| Controle | Engels | Nederlands |
|---|---|---|
| AdTribes | 19103, dagelijks, ready | 19525, dagelijks, ready |
| Laatste batchactiviteit en historievermelding op 30 december, CET | 01.20.11 en 01.21.04 | 01.20.10 en 01.21.04 |
| Volledige XML met geldige structuur | 39 unieke ID’s, 36 op voorraad, 3 uitverkocht | 39 unieke ID’s, 36 op voorraad, 3 uitverkocht |
| [Automatische ophaling en bronstatus](https://merchants.google.com/mc/products/sources?a=5728254796) | [EN](https://merchants.google.com/mc/products/sources/detail?a=5728254796&afmDataSourceId=10668472810&tab=processing), 30 december 03.00 CET | [NL](https://merchants.google.com/mc/products/sources/detail?a=5728254796&afmDataSourceId=10669376170&tab=processing), 30 december 03.00 CET |
| Verwerking | 39 bijgewerkt, 0 nieuw, alle namen herkend, geen bestandsproblemen | 39 bijgewerkt, 0 nieuw, alle namen herkend, geen bestandsproblemen |
| Productstatus, alle online methoden samen | 35 goedgekeurd, 4 afgekeurd | 34 goedgekeurd, 4 afgekeurd, 1 gearchiveerd |

Beide bestandspaden komen overeen met de ingestelde URL’s. Dagelijks om 03.00 uur, doelland Nederland, labels EN en NL. Zelfde aantallen als in de overdracht van 24 december. Geen afkapping of ontbrekende ID. Alle 78 prijzen en beschikbaarheden sluiten op SKU en taal aan bij gepubliceerde Woo-records. Beide talen delen per SKU een WPML-groep. 38 GTIN’s per taal komen overeen met Woo inclusief voorloopnullen. De DUOPACK heeft in beide talen geen GTIN en meldt een bundel zonder identificatie. Beoordeel dit apart. De [productlijst](https://merchants.google.com/mc/items?a=5728254796) toont 69 goedgekeurd, 8 afgekeurd, 0 beperkt, 0 in beoordeling. Uitsplitsing per taal volgt uit de bronlijsten en de acht individuele diagnostiekregels. Geen afzonderlijk bewijs voor iedere advertentievertoning.

### De acht afkeuringen zijn herleidbaar

De [Merchant-diagnostiek](https://merchants.google.com/mc/products/diagnostics?a=5728254796) meldt voor elk van deze acht vermeldingen “URL bevat IP-adres [image_link]”. In de XML staat telkens precies de numerieke waarde van het aparte Woo-veld `google_feed_image`. Voor geen van deze acht nummers bestaat nog een bijlage in de geraadpleegde WordPress-posttabel. De ingestelde mapping leest dit veld. Een geldig winkelbeeld alleen verhelpt dit dus niet.

| SKU | EN | NL | Vervolg vóór herstel |
|---|---:|---:|---|
| GPR-FSLO-ORA-LIQ-176ML | 17294 | 18467 | Controleer beeld 20780 en afzonderlijk de [beleidsmelding](https://support.google.com/merchants/answer/17234031?hl=nl#animal) “Dierenmishandeling” voor EN en NL. Verifieer soort, herkomst en onderbouwing. Geen conclusie over daadwerkelijke overtreding. |
| MED-LAU-MON-PEL-227GR | 14865 | 18150 | Beoordeel het gekoppelde Woo-beeld 20966 tegenover het oudere publieke standaardbeeld. |
| GPR-FSLO-UNF-CAP-120 | 17301 | 18229 | Controleer de huidige afbeeldingen 4513 en 18226 inhoudelijk. |
| GPR-CBO-CAP-120 | 17259 | 18285 | Geen ruwe thumbnail op beide records. Verifieer eerst het juiste actuele beeld en de verpakking. |

Voor uitvoering per taal een [geldige openbare beeld-URL](https://support.google.com/merchants/answer/6324350?hl=nl), juiste verpakking, bereikbaarheid en terugval vastleggen. Eerst geïsoleerd toetsen, dan afzonderlijk akkoord vragen. Geen handmatige Google-ophaling, hergeneratie, bezwaar, herhaling van snippet 84 of verwijdering van voortgang.

### Twee controleproducten

- **PectaSol 454 g** · ECO-PEC-C-POW-454GR, 10719 / 18230, WPML 10719, GTIN 0892985000102. Woo-lookup en metadata in beide talen 0, geen nabestellingen. XML en beide Google-kaarten uitverkocht, € 100 en goedgekeurd. De productkaart meldde EN 9 uur en NL 33 uur geleden. Woo REST levert WebP 20965, maar WooThumbs-standaardbeeld, og:image, XML en Google tonen pectasol1.png. De afzonderlijke feedbijlagen 4324 en 19506 wijzen aantoonbaar naar de PNG. De oorzaak van de afwijkende paginagalerij is nog niet vastgesteld.
- **Biologische virgin kokosolie 3,79 l** · GPR-COC-OIL-LIQ-3790ML, 11640 / 18276, WPML 11640, GTIN 0705105297606. Woo-lookup en metadata 9 in beide talen, dezelfde voorraad niet optellen. Beide bestanden en kaarten op voorraad, € 59,95 en dezelfde WebP-feedafbeelding. EN goedgekeurd, kaart 33 uur geleden. NL nog gearchiveerd, kaart 3 dagen geleden met aanduiding Bewerkt. De oorzaak en intentie zijn niet zichtbaar. [Archief](https://support.google.com/merchants/answer/160541?hl=nl) en voorraad zijn aparte zaken. Niets herstellen zonder besluit.
- Alle 22 [bestaande beeldkoppelingen](FINALVIT-PRODUCTCONTROLE.md) opnieuw via Woo REST gecontroleerd. Twaalf leveren de beoogde WebP-bestandsnaam. NL 18649 gebruikt daarbij nu 20988. Kalawalla, Propolis, Lipiscor, PectaClear en Hydro Balm leveren in beide talen het oudere bestand. De begrensde publieke HTML toont ook bij Lauricidin een ander standaardbeeld dan de API. Aanwezigheid van varianten in HTML bewijst geen correcte interactieve selectie. Volledige visuele acceptatie en decodeerbaarheid blijven open.

### Overige feedkwaliteit

- Beide mappings voor `custom_label_0` gebruiken `custom_attributes__google_feed_brand`. Alle 78 regels bevatten `field_69e354d0dc9df`, de gecontroleerde ACF-velddefinitie voor Google feed brand. Toetsing via [AdTribes](https://adtribes.io/knowledge-base/how-to-use-acf-fields-and-custom-product-meta-in-your-product-feed/). Kies met de eigenaar de gewenste [commerciële indeling](https://support.google.com/merchants/answer/6324473?hl=nl) nadat bestaande Ads-filters zijn nagegaan. Geen automatische vervanging door merk.
- Na één XML-parse resteert in 11 productregels per taal in het categorieveld letterlijk `&amp;`. Bevestig de door Google gebruikte categorietekst voordat de codering wordt aangepast.
- De netto-inhoud ontbreekt in 13 EN- en 7 NL-regels met eenheidsprijsvelden of zonder die velden. Bij 13 EN en 3 NL blijft wel een basis staan. Andere afwijkingen omvatten `gr`, 75 ml als basis en 120 ct tegenover 1 ct voor GPR-FCOB-CAP-120. PectaSol heeft tweemaal 454 g. Google ondersteunt 454 g niet als basis. Onderzoek 454 g / 100 g en voor kokosolie 3.79 l / 1 l na etiketcontrole. De huidige kokosoliebasis van 100 ml is op zichzelf geen bewezen fout. Zie [Google inhoud](https://support.google.com/merchants/answer/6324455?hl=nl), [basis](https://support.google.com/merchants/answer/6324490?hl=nl), [Nederlandse regels en uitzonderingen](https://zoek.officielebekendmakingen.nl/stb-2003-229.html) en [EU-richtlijn](https://eur-lex.europa.eu/legal-content/NL/TXT/PDF/?uri=CELEX%3A01998L0006-20220528). Geen algemeen juridisch akkoord of claimbeoordeling.
- Google meldt 91 extra vondsten tegenover historisch 71. De gedownloade lijst bevat 89 regels, 59 verschillende ID’s, 80 unieke links. Verschil van twee nog onverklaard. Geen directe overlap met de XML op ID zonder hoofdletterverschil of exacte productlink. Bij 85 regels sluiten taal, SKU en URL-slug aan. Vier daarvan raken de bekende dubbele NL-SKU’s en zijn alleen met de slug te onderscheiden. De vier overige URL’s wijzen op gepubliceerde artikelen zonder Woo-SKU. De 38 in EUR vergelijkbare SKU-regels sluiten aan op de prijs. Geen valuta omrekenen of vondsten toevoegen. Beoordeel taal, land en actuele leverbaarheid per vermelding.

## T01–T04 · meting na versie 23

- [GTM](https://tagmanager.google.com/) opnieuw gecontroleerd. Web GTM-NSN5NXMR live v23 van 15 december, werkruimte 24 met vier wijzigingen (Complianz-template en tag plus twee aankoopacties). Server GTM-W73WDH29 live v5 van 24 augustus, werkruimte 6 met drie wijzigingen (consentvariabele, trigger en Meta CAPI). Namen en aantallen bevestigd. Geen publicatie, Preview, consenttest of bewijs dat de concepten veilig zijn.
- De actuele MU-plugin bouwt artikelweergave en winkelwagen op, registreert een klik vóór succesvol toevoegen en schrijft de lokale aankoopmarker bij het genereren van het script. De processing-webhook staat aan met de root van data.finalvit.com. Geen actueel bewijs van ontvangst van order_paid. Stape vroeg om aanmelding. Test ingebouwde toestemming, intrekking, Meta-ontdubbeling, betaalterugkeer en serveraflevering afzonderlijk in een geïsoleerde omgeving.
- [GA4](https://analytics.google.com/) heeft van 16 tot en met 29 december op elke dag view_item met positieve som van de value-parameter. Het aantal bekeken artikelen wijkt af van het aantal events. Voor vloeibare levertraan staan productweergaven op de ouder en winkelwagen/aankoop ook op variant-ID’s. Geen volledige event- of valutadekking afleiden uit deze rapporten.
- Woo HPOS en GA4 privé vergeleken op exact numeriek order-ID, lokale betaaldatum en GA4-rapportdatum. Alle gerapporteerde GA4-ID’s waren geldig en uniek en hadden een Woo-match met gelijke datum en bruto waarde. Een deel van de betaalde Woo-orders ontbreekt ondanks de lokale marker. Geen verklaring toeschrijven aan consent of de betaalroute zonder nader bewijs. Controleer rapporttijdzone, latere verwerking en de waardebasis voor belasting en verzending. Geen replay.
- [Ads](https://ads.google.com/) toont een primaire websiteaankoop en een secundaire GA4-import. Beide wachten op conversies terwijl er in de gekozen periode wel klikken waren. Dit is geen bewijs van een defect in de advertentietag. Controleer attributievenster, conversietijd, campagnedoelen en de bestaande websitebestemming. Geen optimalisatie of budgetbesluit.

## D01/D04 · techniek en overdracht

Basis main `5fc3ce4`, rc.35 via [#65](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/65), [groene main-run](https://github.com/martijn-veltmann/FinalVit-Dashboard/actions/runs/51414325012). De live inlogfooter toont rc.34. Er was geen aangemelde Holomed-beheerder beschikbaar om worker, rapporten en cache opnieuw te bewijzen. AS-01/02 en AS-03 blijven bij #60, #63, #66 en #68. Geen wijzigingen aan centrale productlogica, migraties of een gedeeld browser-testbestand. #56 blijft geparkeerd.

De worker plant eenmaal per Amsterdamse dag vanaf 05.00 uur, met 13 bronsoorten per kanaal. De financiële schermen gebruiken `orders.php?report=sales` en dezelfde private Woo-cache. Betaaldatum, bruto inclusief btw en verzending, geregistreerde refunds op oorspronkelijke betaaldag, valuta apart. De grafiek gebruikt EUR, de jaarringen afgesloten dagen. De [trackingreferentie](FINALVIT-TRACKING-AUDIT.md) sluit alle meervoudige betaalgroepen uit. Financieel kunnen identieke betalingskopieën eenmaal meetellen.

Vervolg na #67 en afzonderlijke Cloud86-uitrol door de eigenaar. Controleer de reguliere ronde, bronstatus en peildatum, vergelijk één afgesloten dag op Dashboard, Business, Bestellingen en Finance. Test afzonderlijk dat een handmatige run geen mislukte automatische ronde maskeert en dat gedeeltelijke dekking zonder bruikbare orders nergens een bekende nul oplevert. Privécontrole van ID’s en financiële details blijft buiten de repository. De zeven prioriteiten blijven leidend.
