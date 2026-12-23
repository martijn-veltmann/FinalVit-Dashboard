# H03 — Begrijpelijke voorraadimport

**Datum:** 23 december 2026. **Status:** onderzoek afgerond en uitgewerkt in rc.33; automatische releasecontroles en praktijkacceptatie worden afzonderlijk vastgelegd. Deze specificatie beschrijft de uitwerking van het verzoek om een voorraadimport die collega's zelfstandig kunnen gebruiken. Release-, test- en productiestatus staan in de [centrale roadmap](HOLOMED-ROADMAP.md).

## Aanleiding en diagnose

De eigenaar meldt dat de Excel-import onbegrijpelijk blijft door termen als `Exact-artikelmapping`, `Exact-artikelbestand inlezen` en `Voorbereide matches uit controledossier`, herhaalde bestandskeuzes en veel keuzelijsten. De aangeleverde screenshot toont het technische koppelscherm.

In rc.32 bestaan twee concurrerende ingangen: het beheer van artikelkoppelingen en de voorraadimport. De import heeft sinds rc.29 al een gedeeltelijk begeleide route met herkenbare producten, een vergelijking en directe bevestiging van voorstellen. De technische beheerroute blijft daarnaast prominent bereikbaar. Daardoor moet de medewerker zelf begrijpen welke route voor zijn taak nodig is. De tijdens deze sessie uitgevoerde alleen-lezen browsercontrole bevestigt dat rc.32 live staat en dat eerder geïmporteerde vrije voorraad aanwezig is. Dit is geen bewijs dat een volgende import zonder hulp lukt.

De taak van de medewerker is: **de voorraad uit deze Excel controleren en overnemen**. Het scherm moet die taak begeleiden. Alleen termen veranderen of meer uitleg toevoegen lost de concurrerende routes niet op. Hergebruik de bestaande parser, opgeslagen koppelingen, vergelijking en servercontroles.

## Onderzoeksbasis

Primaire bronnen, geraadpleegd op 23 december 2026. De Holomed-keuzes hieronder zijn een toepassing van deze richtlijnen, geen reeds bewezen gebruikersresultaat.

| Bron | Relevant principe | Gevolg voor Holomed |
| --- | --- | --- |
| [GOV.UK — File upload](https://design-system.service.gov.uk/components/file-upload/) | Laat een gekozen bestand binnen dezelfde taak hergebruiken; ondersteun een gewone bestandsknop en eventueel slepen. | Eén originele Excel kiezen; hetzelfde bestand behouden bij controleren en corrigeren. |
| [GOV.UK — Check answers](https://design-system.service.gov.uk/patterns/check-answers/) | Laat relevante gegevens vóór toepassen controleren, bied directe correctie en benoem de uitgevoerde actie op de knop. | Een begrijpelijke vergelijking en één definitieve knop met het werkelijke aantal te wijzigen artikelen. |
| [Nielsen Norman Group — Progressive disclosure](https://www.nngroup.com/articles/progressive-disclosure/) | Toon de belangrijkste opties eerst en bied zeldzame of geavanceerde functies op verzoek aan. | Blad-, kolom-, formaat- en historische beheervelden verdwijnen uit de normale wekelijkse route. |
| [Nielsen Norman Group — Recognition and recall](https://www.nngroup.com/articles/recognition-and-recall/) | Zichtbare context helpt herkennen; de gebruiker moet geen eerdere instructies of codes hoeven onthouden. | Foto, productnaam, inhoud en variant bij de aantallen; hulp waar een keuze nodig is. |
| [Shopify — Inventory CSV](https://help.shopify.com/en/manual/inventory-and-locations/setup/inventory-csv) | Controleer een importsamenvatting; onderscheid productvarianten en bescherm aantallen tegen verouderde gegevens. | Bestaande variant-, datum-, revisie- en dubbelcontrole behouden achter een eenvoudiger interface. |

Shopify is uitsluitend een gedocumenteerd importvoorbeeld. Het projectbesluit om geen Shopify-winkel voor Levertraan.nl te bouwen blijft ongewijzigd.

## Ontwerpkeuzes voor de uitwerking

### 1. Eén normale ingang: Voorraad bijwerken

Assortiment krijgt één duidelijke primaire actie **Voorraad bijwerken**. Deze opent de bestaande begeleide import als normale route. Het openingsscherm vraagt alleen de originele Excel uit Exact. Een korte zin legt uit dat eerder gekoppelde artikelen worden herkend en dat er eerst een vergelijking volgt.

Geen verplicht tweede dossier, aparte registratie of voorafgaande beheerhandeling. Bestaande aanvullende hulpmiddelen kunnen ondergeschikt onder **Meer voorraadopties → Bewaarde artikelkoppelingen** beschikbaar blijven. De normale route verwijst daar niet standaard naartoe.

### 2. Het bestand direct vergelijken

Na herkenning zijn bestandsnaam, voorraaddatum en voorraadsoort zichtbaar. Vraag een ontbrekende of onduidelijke datum gericht; vul geen verzonnen peildatum in. Technische velden komen alleen tevoorschijn als de herkenning ze werkelijk nodig heeft.

De vergelijking toont herkenbare artikelen met foto, naam, verpakking/variant, **Nu in Holomed** en **Uit Excel**. Onbekend blijft zichtbaar als onbekend. Vergelijk dezelfde voorraadsoort: Exact vrije voorraad blijft apart van fysieke voorraad. Websitevoorraad is aanvullende broninformatie met eigen peildatum en mag niet als hetzelfde voorraadbegrip worden voorgesteld.

Toon werkelijke aantallen bij **Bijwerken**, **Even controleren**, **Niet bijwerken** en **Alles**. Opgeslagen koppelingen, bronregels en voorraadwijzigingen zijn verschillende tellingen. Een teller voor koppelingen mag niet de indruk wekken dat deze artikelen nu worden bijgewerkt.

### 3. Alleen uitzonderingen laten beoordelen

Herbruikbare, bevestigde koppelingen vragen geen nieuwe keuze zolang de relevante bronkenmerken gelijk blijven. Een nieuwe of gewijzigde koppeling vraagt een concrete beoordeling in dezelfde route. Toon een herkenbaar voorstel met **Klopt** en **Ander artikel kiezen**; open een zoekmogelijkheid pas na die tweede actie.

Een ontbrekende eenheid vraagt bij de betreffende keuze of het om losse stuks gaat. Een bekende afwijkende eenheid, onduidelijke variant, dubbele code of bezet doel blijft geblokkeerd. Geen automatische goedkeuring op basis van naamgelijkenis.

Niet iedere Exact-regel zonder online artikel is een fout. Exact kan ook groothandelsartikelen bevatten. Toon zulke regels als **Niet meegenomen**, met reden en inzagemogelijkheid; verwijder of negeer ze niet stilzwijgend. Een ontbrekend artikel in de Excel betekent nooit nulvoorraad.

### 4. Expliciet toepassen en afronden

De definitieve actie heet **Voorraad van [aantal] artikelen bijwerken**, met een echt en actueel aantal. Benoem de overgeslagen uitzonderingen. Alleen geschikte, bevestigde regels kunnen worden toegepast. Als gedeeltelijk bijwerken mogelijk is, moet de medewerker vooraf zien wat wel en niet meegaat.

Bij nul wijzigingen volgt een concrete melding, bijvoorbeeld dat deze voorraad al in Holomed staat. Bij een blokkade legt het scherm uit welke keuze nog nodig is; geen onverklaarde grijze knop.

Na succes zijn de werkelijk bijgewerkte en overgeslagen artikelen zichtbaar en wordt Assortiment met dezelfde opgeslagen voorraadgegevens vernieuwd. De voorraadimport blijft afzonderlijk van eventuele publicatie naar webshops of marktplaatsen.

## Behouden functionele grenzen

- Geen voorraadwijziging door alleen een bestand te kiezen, vergelijken of het venster te sluiten.
- Bevestiging van een artikelkoppeling kan volgens de bestaande werking afzonderlijk worden opgeslagen. Maak dat zichtbaar; suggereer niet dat annuleren ook eerdere opgeslagen koppelingen terugdraait.
- Behoud bestaande rechten, expliciete bevestiging, revisiecontrole, verouderingscontrole, importvingerafdruk, transacties en historie.
- Bewaar bestaande koppelingen en eerdere importgegevens. Geen gegevensmigratie of bulkopschoning als bijwerking van de interfaceverbetering.
- Houd productvarianten, organisaties, kanalen en vrije/fysieke voorraad gescheiden. Geen totalen over taalduplicaten of onvolledige variantgegevens.
- Interface en fouten ondersteunen Nederlands, Engels en Duits; desktop, tablet, mobiel en toetsenbordbediening blijven bruikbaar.

## Acceptatiecriteria

| Scenario | Vereist resultaat |
| --- | --- |
| Wekelijkse import met bekende artikelen | Originele Excel eenmaal kiezen; vergelijking en expliciete update zonder apart dossier- of koppelscherm. |
| Bestaande koppelingen | Blijven behouden en worden zonder opnieuw kiezen gebruikt wanneer ze geldig zijn. |
| Nieuwe of gewijzigde bronregel | Gerichte uitleg en expliciete keuze in dezelfde route; geen automatische koppeling. |
| Verkeerde smaak, inhoud of verpakking | Variantdetails zijn zichtbaar; een onduidelijke match wordt niet goedgekeurd. |
| Groothandelsregels buiten online assortiment | Verklaarde groep niet-meegenomen regels; geen automatische verwijdering of nulvoorraad. |
| Artikel ontbreekt in Excel | Bestaande voorraad blijft behouden. |
| Oud bestand, dubbele code of tussentijdse wijziging | Bestaande serverbeveiliging weigert de ongeldige wijziging en de interface benoemt de oorzaak. |
| Geen geschikte wijzigingen | Begrijpelijke eindtoestand of concrete vervolgstap, geen onverklaarde inactieve knop. |
| Teruggaan en corrigeren | Bestand en relevante keuzes blijven binnen dezelfde taak beschikbaar; geen tweede upload. |
| Annuleren | Geen voorraadwijziging; eventuele reeds opgeslagen koppelingen worden eerlijk benoemd. |
| Toepassen geslaagd | Werkelijke aantallen en peildatum zichtbaar; Assortiment toont de opgeslagen waarden. |
| Mobiel en toetsenbord | Artikel, variant, vergelijking en vervolghandeling blijven bereikbaar en begrijpelijk. |
| Gebruik door collega | Eén collega doorloopt de volgende wekelijkse import zonder mondelinge instructie; geobserveerde problemen worden vastgelegd. |

## Status en volgende stap

Het bronnenonderzoek en de diagnose zijn uitgewerkt in de rc.33-interface. De bestaande backend is behouden. Gericht codeonderzoek heeft ook de afhandeling van uitgevinkte wijzigingen, zichtbare voorraaddatum en dubbele bekende artikelcodes aangescherpt. Automatische regressies omvatten de vergelijking, expliciete keuze en toepassing; de daadwerkelijke test- en mergestatus staat in de roadmap/PR. Gebruiksgemak voor een collega is pas bewezen na observatie van een echte wekelijkse import. Cloud86-deployment blijft de handeling van de eigenaar volgens AGENTS.md.
