# FinalVit 6.4 · Winkelwagen en afrekenen

De winkelwagen, het zijpaneel en het afrekenen staan op [new.finalvit.com](https://new.finalvit.com/nl/) in het Nederlands en Engels. Deze uitgave voor #70 bouwt voort op [6.3.2](../finalvit-6.3.2/). De bestaande winkel, mijn.finalvit.com en de klantadministratie zijn ongewijzigd.

## Proberen

1. Voeg bij [Green Pasture](https://new.finalvit.com/nl/merk/green-pasture/) de capsules levertraan met boterolie en de capsules boterolie toe. Gebruik **Bekijk winkelwagen**.
2. Bij twee artikelen van € 44,50 geeft COUPON60 een subtotaal van € 80,10. FRIEND60 geeft € 84 bij dezelfde artikelen. Het gaat om twee afzonderlijke proefcodes. De gewone staffels blijven gelden.
3. Kies **Naar afrekenen** en **Vul voorbeeld in**. Alleen de productgroepen, aantallen, taal, land en eventueel de proefcode gaan naar de openbare prijscontrole. Bij het wijzigen van het adres vervalt de eerdere prijsopgave. De winkel rekent pas na invoer van het bezorgadres de verzendkosten uit.
4. De publieke winkel stopt voor betaling. Via de al bestaande besloten proef kunnen testers testorders uitvoeren. De huidige betaalverwerking, servercontrole, meettoestemming en orderhistorie blijven daarbij leidend.

## Grenzen en vervolg

De lokale proeflogin en de Holomed-proefsessie bewijzen geen klantidentiteit. Geen van beide geeft een vrij besteedbaar saldo. De nieuwe schermen tonen daarom geen saldo of mogelijkheid tot afboeken. De proefomgeving handhaaft de bestaande rekenregels voor partnerregistratie, vriendenbonnen en verdiende proefpunten. Het nieuwe openbare PHP-bestand accepteert alleen de twee proefcodes voor een berekening zonder opslag. Het maakt geen klant, uitbetaling, punten of order aan. De ontwerpcode FINALVIT5 en de fictieve portemonnee uit de zelfstandige demonstratie zijn niet gepubliceerd.

De echte AffiliateWP- en RewardsWP-accounts blijven bij de huidige winkel. Voor de volgende stap moet een ingelogde klant via een onveranderlijk lidnummer gekoppeld worden. Controleer saldi, open bonnen, vervaldata en partnerafspraken per account. Reserveer en boek punten op de server, test gelijktijdige pogingen, dubbele betaalberichten, mislukte betalingen en retouren. Controleer per partner de openstaande en betaalde posten en bewijs betaling afzonderlijk. Houd echte gegevens en sleutels buiten GitHub.

## Controles en herstel

- 54 lokale PHP-controles voor beide talen, prijs, btw, verzending, ongeldige invoer en geweigerde velden. De navigatiecontrole omvatte 574 adressen en vond geen ontbrekende interne links.
- Lokaal met Chromium en WebKit zijn de openbare route en de besloten interne proefbetaling gecontroleerd. De aanvullende Nederlandse en Engelse weergaven zijn getest op 14 schermbreedtes. De vijf producten van de homepage kwamen in beide talen met hun juiste variant bij de kassa aan.
- Na het plaatsen zijn de vijf bestaande browserbestanden vergeleken met de geteste versie. Op 390 en 1280 pixels zijn in beide talen het zijpaneel, de winkelwagen, de puntenmelding, de proefkortingen, het voorbeeldadres en de geblokkeerde openbare betaling gecontroleerd. Geen online order, uitbetaling of echte puntenmutatie uitgevoerd.
- Bouw met Node in de bestaande geïsoleerde acceptatieomgeving. Gebruik de volledige kopie van 6.3.2 in web, behoud de testonderdelen van de bestaande QA-omgeving en geef de controlekopie van de oorspronkelijke map met de winkelbestanden mee in FV632. Voer `node build64.cjs` uit. Vergelijk met [release.json](release.json). De nieuwe PHP-prijscontrole staat direct in web/v6-0. Test met `node qa/offers64.mjs`, `node qa/check64.cjs` (opties en, mobile, private), `node qa/extended64.cjs`, `node qa/variants64.cjs` en `node qa/routes.cjs`.
- Bij herstel eerst de actuele versie vergelijken. Zet uitsluitend de vijf bestanden uit old terug en verwijder daarna alleen de bij deze uitgave toegevoegde korting64.php als de controlewaarde gelijk is.
