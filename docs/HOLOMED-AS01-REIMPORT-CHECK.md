# AS-01 · Artikelcontrole rond een herimport

Deze proef combineert de bestaande import van [#60](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/60) met de [controle van één eenvoudige koppeling uit #68](https://github.com/martijn-veltmann/FinalVit-Dashboard/blob/d3d3a76904176f85e026db7262bd40a9d640083c/.github/tests/catalog-simple-check.php). De [lokale kopie](../.github/tests/catalog-simple-check.php) van de controle is identiek aan die versie. Houd die gelijk bij samenvoeging. De aanroep staat uitsluitend in de [integratieproef](../.github/tests/catalog-simple-reimport.php). De portaalroutes, databaseopbouw en importregels blijven ongewijzigd.

## Wat de proef onderscheidt

Een bronwaarneming kan technisch geldig zijn terwijl de koppeling nog onderzoek vraagt. De importer mag een dubbele artikelcode signaleren. De afzonderlijke beoordeling van een voorgenomen toewijzing moet de actuele gegevens opnieuw lezen. Een eerdere positieve beoordeling blijft dus niet vanzelf geldig.

De onafhankelijke referentie bestaat hier uit fictieve interne sleutels voor product en artikel en één fictieve winkel binnen één organisatie. Twee taalregels gebruiken hetzelfde paar. Alleen de taalrelatie komt uit de bestaande vertaaltabel. Een voorraadwaarde is een controle op behoud en geen bewijs van een eerder besluit.

## Reproduceerbaar in de tijdelijke database

De bestaande testtaak voor MariaDB draait `php .github/tests/auth-smoke.php`. Gebruik uitsluitend de wegwerpdatabase van de testtaak. De vergelijking draait eerst na twee opeenvolgende imports van de tweetalige proef. Na de andere integratieproeven volgt een grotere momentopname van 253 productregels en drie varianten. Daarbij wordt ook het terugkeren van een eerder inactieve taalrelatie getest.

1. Controleer voor beide talen afzonderlijk het bestaande product, het enige artikel en de voorraad.
2. Lees beide talen samen in een alleen-lezen transactie en sluit die voor de beoordeling. Laat in de tussentijd een tweede verbinding een ander concept wijzigen en een herimport voltooien. Geef daarbij één andere variant eerst dezelfde SKU en in een aparte import dezelfde GTIN. Eis behoud van de wijziging en de waarschuwing op het product. Controleer bij bevestiging in een nieuwe transactie met vergrendeling dat de koppeling in beide talen wordt geweigerd. Ook de gewone leescontrole moet het conflict zien. Controleer na herstel van de bron opnieuw.
3. Houd de brede vergrendeling bewust vast in één transactie. Lees in een tweede verbinding een ander concept en probeer dat concept te hernoemen en een gewijzigde bron te importeren. Alleen de verwachte InnoDB-wachtfout mag de proef vervolgen. Controleer na vrijgave de volledige vastgelegde toestand en de nog wachtende import.
4. Herhaal beide acties na vrijgave. Controleer de nieuwe bronwaarde, de geaccepteerde conceptrevisie, precies één extra historieregel, de onveranderde artikelkoppeling en de voorraad.

De taak rapporteert de duur van de vergrendelde controle apart van de wachttijden van de twee schrijvers. De test houdt de transactie opzettelijk open en stelt de wachtgrens in op één seconde. Deze tijden voorspellen geen normale wachttijd in het portaal.

## Artikel of rechten gewijzigd tijdens het beoordelen

De [beoordelingsproef](../.github/tests/catalog-review-integration.php) gebruikt de echte import-, status- en sessiefuncties met fictieve gegevens. Het [voorstel voor bevestiging](../.github/tests/catalog-review-check.php) bestaat alleen in de testmap. Het houdt de geopende beoordeling in het testproces. De winkelmachtiging is een proefmodel. De tijdelijke bevestiging komt in een aparte testtabel en verandert geen artikelkoppeling.

| Tussen openen en bevestigen | Verwachte uitkomst in de proef |
|---|---|
| Identieke herimport met nieuw tijdstip of wijziging van een ander product | Bevestigen kan, mits de koppeling en codes nog kloppen. |
| Andere Nederlandse of Engelse naam, verpakkingskenmerk of nieuwe unieke GTIN | De bestaande codecontrole slaagt. De vergelijking met beide taalregels, het product en het artikel weigert de oude beoordeling. Na heropenen kan bevestigen weer. |
| Product tijdelijk inactief, daarna weer actief | Inactief kan geen beoordeling starten. De gewijzigde statusrevisie maakt de oude beoordeling ook na herstel ongeldig. |
| Account uitgeschakeld, beheerrol verloren, wachtwoordwijziging verplicht, sessie afgelopen, uitgelogd of opnieuw ingelogd | De oude beoordeling is ongeldig. |
| Andere organisatie, koppeling, winkel of handeling, machtiging nog niet geldig, verlopen, ingetrokken of opnieuw verleend | Controleer de huidige bevoegdheid en de versie van de oorspronkelijke machtiging. Bij tegelijk gewijzigde gegevens en ingetrokken toegang gaat de toegangscontrole voor. |
| Sessie of machtiging verloopt tijdens het wachten op een productvergrendeling | Twee afzonderlijke proeven tonen de wachtende databaseopdracht vóór en na de eindtijd aan. Een laatste tijdcontrole draait de voorlopige bevestiging terug. |

Na elke poging vergelijkt de proef onder meer de artikelgegevens, voorraad, historie, sessies en machtiging met de toestand na de wijziging door de tweede verbinding. Alleen een geldige bevestiging mag precies één nieuwe testregel achterlaten. De beperkte medewerkersrol krijgt geen winkelrechten. Bij opnieuw inloggen houdt de proef de eindtijd gelijk om de sessiewissel afzonderlijk te toetsen.

Een tweede verbinding probeert tijdens de korte vergrendeling afzonderlijk de gebruiker te blokkeren, de sessie te beëindigen en de machtiging in te trekken. Elk verzoek moet op de vergrendeling wachten en de ingestelde wachtgrens bereiken. Na vrijgave moet elk verzoek precies één rij kunnen wijzigen. De proef draait deze drie mutaties terug.

### Wanneer een wijziging alweer is teruggedraaid

De huidige import bewaart geen blijvende revisie per bronregel. Na een andere Nederlandse naam en een tweede import met de oorspronkelijke naam is de inhoud weer gelijk. Ook het tijdstip biedt geen uitsluitsel, want een identieke herimport vernieuwt dat eveneens.

In de wegwerpdatabase houdt een proeftrigger daarom voor elk van de twee bestaande taalregels een aparte teller bij. Die vergelijkt binnen de importtransactie de eerdere en nieuwe eindstand van inhoud, taal en aanwezigheid. Zo telt het tijdelijk inactief maken van alle regels aan het begin van de import niet mee. Na wijziging en herstel moet uitsluitend de Nederlandse teller twee hoger zijn. Hetzelfde geldt als de Nederlandse regel een hele import ontbreekt en daarna ongewijzigd terugkeert. In beide gevallen moet de oude beoordeling worden geweigerd. Als de database een wijziging terugdraait, moet ook de teller teruggaan en de beoordeling geldig blijven.

De teller volgt alleen de twee bekende bronregels bij een volledige herimport. De proef verwijdert de trigger en testtabellen na afloop. De portaalsoftware heeft deze voorziening nog niet.

## Welke wijzigingen vragen een nieuwe beoordeling?

De vraag bij AS-01 is of de twee Woo-taalregels nog steeds bij **hetzelfde product en dezelfde verkoopverpakking** horen. De [veldproef](../.github/tests/catalog-review-fields.php) toetst een voorstel voor één eenvoudig artikel. De beoordeling gaat niet over de juistheid van prijzen, beschikbare voorraad, etikettekst of publicatie.

| Wijziging | Voorstel voor een geopende beoordeling |
|---|---|
| Alleen de actuele, reguliere of actieprijs, de actieperiode of de aanduiding dat een aanbieding loopt | Laat de beoordeling geldig. Bewaar de nieuwe prijsgegevens voor de afzonderlijke commerciële controles. |
| Alleen de waargenomen Woo-voorraad, voorraadstatus of indicatie van een nabestelling | Laat de beoordeling geldig. Onbekend blijft onbekend. Deze waarneming verandert de fysieke Holomed-voorraad niet. |
| Alleen het Woo-wijzigingstijdstip of een andere volgorde van velden in een JSON-object | Laat de beoordeling geldig. De volgorde van items in een lijst blijft meetellen. |
| Andere naam in één taal, merk, SKU, GTIN, MPN of alternatieve EAN | Bekijk opnieuw welk artikel is bedoeld. Bewaar codes als tekst inclusief voorloopnullen. |
| Gewijzigde verpakking, inhoud, kenmerken of samenstelling | Controleer de verkoopverpakking en het bronbewijs opnieuw. Een gelijktijdige prijswijziging mag dit niet verbergen. |
| Andere instellingen voor voorraadbeheer, nieuwe onbekende sleutel, afwijkend gegevenstype of andere bewaarde gegevens | Laat uit voorzorg opnieuw beoordelen totdat de betekenis is vastgesteld. |
| Inactief artikel, ontbrekende taalregel, dubbele code of ongeldige toewijzing | Blokkeer bevestiging tot het probleem is opgelost en de voorwaarden opnieuw zijn gecontroleerd. |

De [WooCommerce-productvelden](https://developer.woocommerce.com/docs/apis/rest-api/v3/products/) onderscheiden artikelcodes, verkoopprijzen, voorraadstanden en instellingen voor voorraadbeheer. Een **webshopprijs** is iets anders dan een prijs die deel uitmaakt van het verpakkingsontwerp. De GS1-standaard behandelt [gewijzigde netto-inhoud](https://ref.gs1.org/standards/gtin-management/#page=12) en [een direct op de verpakking gedrukte prijs](https://ref.gs1.org/standards/gtin-management/#page=18) als afzonderlijke redenen om de GTIN te wijzigen. Het voorstel voor Holomed leidt geen nieuwe code af en vereist apart bewijs van de verpakking.

### Wat de vergelijking doet

De eerdere proef op `918fa31` vergeleek de volledige opgeslagen broninhoud byte voor byte. In deze proef gebruiken de teller, beide lezingen en de beslissleutel dezelfde [vergelijking](../.github/tests/catalog-review-check.php). Op het hoogste niveau van de bronregel vallen precies tien velden buiten de vergelijking wanneer ze het verwachte gegevenstype hebben.

- Prijs en actie betreffen `price`, `regular_price`, `sale_price`, `on_sale`, `date_on_sale_from_gmt` en `date_on_sale_to_gmt`.
- Voorraadwaarneming betreft `stock_quantity`, `stock_status` en `backordered`.
- Het wijzigingstijdstip is `date_modified_gmt`.

Bij een afwijkend type of een voorraadstatus buiten `instock`, `outofstock` en `onbackorder` vergelijkt de proef de volledige bronregel. Geneste velden met dezelfde naam en instellingen zoals `manage_stock` blijven meetellen. De proef gebruikt [JSON_REMOVE](https://mariadb.com/docs/server/reference/sql-functions/special-functions/json-functions/json_remove) alleen voor de vergelijking en [JSON_NORMALIZE](https://mariadb.com/docs/server/reference/sql-functions/special-functions/json-functions/json_normalize) ook voor de product- en artikelsamenvatting. De vergelijking valideert geen prijsbedragen of datums.

**Grens van de bron.** De [Woo-normalisatie](../portal-catalog.php) bewaart van onbekende metagegevens alleen de sleutel en laat niet-geselecteerde hoofdvelden weg. De proef kan een nieuwe onbekende sleutel herkennen. Als alleen de waarde achter een al bekende, niet ingelezen sleutel wijzigt, kan zij dat niet vaststellen. Inventariseer vóór toepassing welke velden een betekenis voor identificatie of verpakking hebben en welk bewijs hiervoor beschikbaar is. De fysieke controle blijft nodig.

## Twee beoordelaars en herhaalde bevestigingen

De [gelijktijdige proef](../.github/tests/catalog-review-races.php) begint met een nulmeting. De voorlopige testregel uit de vorige proef wordt bij twee identieke bevestigingen tweemaal geschreven. Voor de volgende proeven gebruikt de [besluitcontrole](../.github/tests/catalog-review-decision.php) daarom twee afzonderlijke unieke sleutels in een gedeelde InnoDB-testtabel.

- Eén sleutel hoort bij de organisatie, connector, winkel, handeling en beoordeelde versie van de toewijzing. Beide taalregels, het product en het artikel tellen mee. De beoordelaar en het antwoord tellen hiervoor niet mee.
- Eén aanvraagnummer hoort bij een bevestiging. Alleen dezelfde aanvraag met dezelfde gebruiker, sessie, machtiging, artikelversie en uitkomst mag het oorspronkelijke besluitnummer terugkrijgen. De toegang en de brongegevens worden daarvoor opnieuw gecontroleerd.

Twee PHP-processen lezen dezelfde versie en sluiten elk hun leestransactie. Het eerste schrijft een voorlopig besluit. Het [tweede proces](../.github/tests/catalog-review-contender.php) begint te bevestigen terwijl de eerste transactie nog openstaat. Een derde verbinding controleert in MariaDB of de tweede echt wacht op de vergrendelde rij en het voorlopige besluit nog onzichtbaar is. Pas daarna mag het eerste proces de transactie afronden of terugdraaien. Elke proef begint met een eigen bronrevisie via een volledige herimport.

| Gelijktijdige aanvragen | Verwacht resultaat van de proef |
|---|---|
| Twee beoordelaars bevestigen hetzelfde | Eén besluit van de eerste beoordelaar. De tweede ziet dat er al een besluit is. |
| De andere beoordelaar gaat deze keer voor en wijst af, de tweede keurt goed | De afwijzing en de oorspronkelijke beoordelaar blijven staan. |
| De eerste transactie breekt af na het schrijven | Alleen het besluit van de tweede beoordelaar blijft staan. Opnieuw proberen door de eerste overschrijft dit niet. |
| Dubbele klik in dezelfde sessie | Beide aanvragen krijgen hetzelfde besluitnummer terug. |
| Dezelfde aanvraag met een ander antwoord | De tweede poging wordt geweigerd. |

Een aparte proef negeert bewust het antwoord na een geslaagde bevestiging en dient dezelfde aanvraag opnieuw in. Controleer het teruggelezen nummer, de eerdere besluiten, de bijbehorende beoordelaar en de toewijzing. Weiger hergebruik bij een andere beoordelaar, een ingetrokken of opnieuw verleende machtiging of een nieuwe artikelversie. De proef vergelijkt ook de voorraad, artikelhistorie, sessies en machtigingen vóór en na de gelijktijdige pogingen.

Dit is een test van servergedrag met fictieve accounts en een gesimuleerd verloren antwoord. De proef legt geen regels vast voor het heropenen of vervangen van een definitief besluit in het portaal. Na afloop worden de extra testgebruiker, sessie, winkelmachtiging en de gedeelde besluittabel verwijderd.

## Grens voor toepassing

Gebruik de brede vergrendeling niet tijdens menselijke beoordeling. Onderzoek vóór aansluiting hoe de actuele koppeling kort en atomair kan worden herbevestigd bij opslaan. Behoud daarbij de controle op gewijzigde, nieuwe en opnieuw geactiveerde bronregels. De losse proef koppelt geen product aan een winkel en verleent geen bevoegdheid.

Voor echte gegevens blijven de oorspronkelijke Woo-toewijzing, de afzonderlijke Exact-beslissing en de toenmalige bevoegdheid per organisatie, winkelaccount, handeling en tijdstip apart te onderbouwen. Een huidige gebruikersrol of geslaagde ordercontrole volstaat daarvoor niet. Houd die gegevens buiten GitHub. Zie [werkpakket H02](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/57).
