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

Na elke poging vergelijkt de proef onder meer de artikelgegevens, voorraad, historie, sessies en machtiging met de toestand na de wijziging door de tweede verbinding. Alleen een geldige bevestiging mag precies één nieuwe testregel achterlaten. De beperkte medewerkersrol krijgt geen winkelrechten.

Een geïmporteerde bronregel heeft nog geen eigen blijvende revisie. De proef wijzigt een Nederlandse naam en zet die via een tweede import terug. Een vergelijking van alleen de begin- en eindinhoud kan de tussenstap missen. De proef bevestigt in dit geval niets. Het importtijdstip geeft ook bij ongewijzigde inhoud een nieuwe tijd en is daarom ongeschikt als inhoudsrevisie.

## Grens voor toepassing

Gebruik de brede vergrendeling niet tijdens menselijke beoordeling. Onderzoek vóór aansluiting hoe de actuele koppeling kort en atomair kan worden herbevestigd bij opslaan. Behoud daarbij de controle op gewijzigde, nieuwe en opnieuw geactiveerde bronregels. De losse proef koppelt geen product aan een winkel en verleent geen bevoegdheid.

Voor echte gegevens blijven de oorspronkelijke Woo-toewijzing, de afzonderlijke Exact-beslissing en de toenmalige bevoegdheid per organisatie, winkelaccount, handeling en tijdstip apart te onderbouwen. Een huidige gebruikersrol of geslaagde ordercontrole volstaat daarvoor niet. Houd die gegevens buiten GitHub. Zie [werkpakket H02](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/57).
