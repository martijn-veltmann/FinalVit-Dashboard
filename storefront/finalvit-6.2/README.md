# FinalVit 6.2

De winkel opent in het [Engels](https://new.finalvit.com/) en [Nederlands](https://new.finalvit.com/nl/). Het versienummer staat onderaan. Holomed levert de gepubliceerde menu’s, inhoud en footer. Dezelfde kop en zoekfunctie werken in de winkel en bij het afrekenen. De kassa gebruikt hiervoor een beperkte productindex uit de bestaande winkelkopie.

De 489 oorspronkelijke pagina-adressen en 85 aanvullende unieke adressen blijven bereikbaar. Oude bladwijzers openen het schone winkeladres. De interne map `v6-0` blijft in gebruik voor bestanden en serververzoeken. De toegang loopt via de bestaande Holomed-sessie. Bij een geldige sessie verschijnt geen openingsscherm. Een ontbrekende aanmelding of technische fout kan nog steeds om actie vragen.

## Lokale controle

1. Kopieer deze bronmap naar een afzonderlijke werkmap buiten Git. Gebruik Python 3.10 of hoger, Node.js 20 of hoger en `playwright-core`.
2. Zet de gecontroleerde privéversie van de winkel 6.1 onder `live/` en de bijbehorende beheerbestanden onder `original-portal/proef-60/`. Het beheer gebruikt `editor.js`, `layout-editor.js`, `websites.php` en `winkel.php`.
3. Voer `python3 make62.py` uit vanuit de werkmap. Dit bouwt `web/`, `portal/` en `route-map.json`. Gebruik voor een volgende controle een nieuwe, schone werkmap.
4. Draai `node qa/routes.cjs --static`. Zie de [aanvullende tests](qa/README.md) voor de lokale browsertests met de besloten PHP-proefomgeving.

De scripts publiceren niets. De uitvoer is voor de lokale integratietest en bevat delen van de private basisversie. Houd de invoer, uitvoer, testmodule met gesimuleerde aanmelding en testverslagen buiten Git. Er worden geen klantgegevens, bestellingen of toegangsgegevens meegeleverd.

## Controle op 2 januari 2027

| Controle | Resultaat |
| --- | --- |
| Online zonder inloggen | 574 pagina’s reageerden met HTTP 200, noindex en de verwachte bestandsinhoud. Ook 15 scripts en stijlbestanden kwamen overeen. |
| Ingelogd in Chrome | De oude Nederlandse bladwijzer werd het vaste adres. Artikel 10739 leverde via zoeken in het Nederlands en Engels de juiste smaak op. De link naar privacybeleid opende de juiste pagina. De kassa wisselde van taal. |
| Lokale browserproeven | Alle 574 routes, 28 combinaties van navigatie en zoeken, 8 nieuwe sessies en 74 combinaties van breedte en taal slaagden. Vier gesimuleerde betalingen controleerden ook de winkelwagen en herberekening. |
| Holomed | Lokaal zijn de 464 adressen uit het paginaoverzicht en de beheerkoppelingen in beide talen gecontroleerd. De twee editors krijgen een bestandskenmerk om verouderde labels door caching te voorkomen. Beide scripts zijn op de server gecontroleerd met en zonder dat kenmerk. |

De nieuwsbrief blijft uitgeschakeld. De bekende externe footerlinks zijn op adres gecontroleerd. Alleen de eerder vastgelegde profielnamen verwijzen naar de bijbehorende externe accounts. De keuze voor een echte betaling, publicatie op finalvit.com en nieuwe externe meetproeven valt buiten deze uitrol.

## Herstel

De lokale herstelarchieven bevatten de eerdere versie van de twee startpagina’s, veertien gewijzigde winkelbestanden en vier beheerbestanden. Herstel alleen na vergelijking met het bewaarde manifest. Controleer daarna de twee startpagina’s en de bestaande sessie. De 572 extra pagina’s en twee nieuwe toegangspunten zijn afzonderlijk toegevoegd. Archiveer bij volledig herstel alleen die nieuwe bestanden als ze sindsdien ongewijzigd zijn. Behoud latere content, bestaande mappen, serverinstellingen en transacties.
