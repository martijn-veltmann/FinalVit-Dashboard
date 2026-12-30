# AS-01 · Eenvoudig Woo-product en verkoopbaar artikel

**30 december 2026 · H02 · [voortgang #57](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/57)**

Deze proef toetst of één bestaande Woo-bronregel nog bij het eerder vastgelegde product en zijn enige verkoopbare artikel hoort. De controle staat uitsluitend in [de testmap](../.github/tests/catalog-simple-check.php). Ze gebruikt één leesquery op het bestaande schema van main. Er komt geen register, tabel of portaalroute bij.

## Welk bewijs is nodig?

De huidige brontabel heeft één numerieke sleutel en bevat geen organisatie of account. De proef levert daarom zelf drie afzonderlijke gegevenssets aan.

1. De vooraf vertrouwde organisatie, Woo-connector en account van de bestaande bron.
2. De eerder bevestigde toewijzing van die bron, inclusief objectsoort, extern nummer en beide interne ID’s.
3. De kandidaat die tegen deze gegevens en de opgeslagen rijen wordt gecontroleerd.

Het externe nummer moet exact overeenkomen met de positieve gehele Woo-ID in de bronregel en de opgeslagen inhoud. Voorloopnullen maken de omzetting naar deze numerieke brontabel onzeker en blokkeren de proef. Deze beperking geldt alleen voor de bestaande Woo-projectie. Externe ID’s in [#63](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/63) blijven tekenreeksen.

De query haalt alle artikelen van de master op, tot maximaal twee. Een tweede artikel, ook een historisch inactief artikel, vraagt beoordeling. Bij één artikel moeten de actuele bronregel, de master, de unit, hun samenvattingen en de eerdere toewijzing overeenkomen. De unit-ID wordt nooit uit de product-ID afgeleid.

## Test en grenzen

De [MariaDB-proef](../.github/tests/catalog-simple-link-integration.php) gebruikt synthetische gegevens via de bestaande catalogustest in `catalog-lifecycle-integration.php`. Ze toetst onder meer een verkeerde organisatie, ander account, nummeralias, verkeerd producttype, ontbrekende master en verwisselde of extra artikelen. De testopstelling legt eerst vijf eigen rijen vast zodat een tweede verbinding ze kan lezen. Na afloop verwijdert de proef precies deze vijf rijen.

### Gelijktijdige wijzigingen

De gewone leescontrole geeft een momentopname. De aanvullende proef gebruikt twee onafhankelijke verbindingen onder `REPEATABLE READ`. De tweede verbinding wijzigt de koppeling of voegt een inactief artikel aan hetzelfde product toe. Binnen de oorspronkelijke transactie kan een gewone lezing nog de oude situatie tonen. De nieuwe controle moet beide veranderingen direct onderkennen en de toewijzing afwijzen.

De aanroeper opent en beëindigt de transactie. De controle gebruikt eerst de bestaande vergrendeling van de hele productlijst en leest daarna de bronregel en bijbehorende artikelen opnieuw met `FOR UPDATE`. Zolang de controle de rijen vasthoudt, moeten vier concurrerende wijzigingen op de wachttijdgrens stuiten. Na vrijgave moet elk van die wijzigingen alsnog lukken.

De proef toont het gedrag op deze testdatabase en bij dit isolatieniveau. De brede vergrendeling kan andere gebruikers ophouden. Meet dat effect vóór eventuele integratie bij een groter assortiment. De werkelijke import en het portaal blijven ongewijzigd.

Verifieer vervolgens de herkomst van de toewijzingen en de echte accountrechten. Een controle van testgegevens bewijst geen bevoegdheid om te schrijven. [#60](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/60) en #63 blijven afzonderlijk in beoordeling.
