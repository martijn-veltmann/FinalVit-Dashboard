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

## Grens voor toepassing

Gebruik de brede vergrendeling niet tijdens menselijke beoordeling. Onderzoek vóór aansluiting hoe de actuele koppeling kort en atomair kan worden herbevestigd bij opslaan. Behoud daarbij de controle op gewijzigde, nieuwe en opnieuw geactiveerde bronregels. De losse proef koppelt geen product aan een winkel en verleent geen bevoegdheid.

Voor echte gegevens blijven de oorspronkelijke Woo-toewijzing, de afzonderlijke Exact-beslissing en de toenmalige bevoegdheid per organisatie, winkelaccount, handeling en tijdstip apart te onderbouwen. Een huidige gebruikersrol of geslaagde ordercontrole volstaat daarvoor niet. Houd die gegevens buiten GitHub. Zie [werkpakket H02](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/57).
