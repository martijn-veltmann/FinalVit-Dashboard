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

De [MariaDB-proef](../.github/tests/catalog-simple-link-integration.php) gebruikt synthetische gegevens via de bestaande catalogustest in `catalog-lifecycle-integration.php`. Ze toetst onder meer een verkeerde organisatie, ander account, nummeralias, verkeerd producttype, ontbrekende master en verwisselde of extra artikelen. Alleen de testopstelling verandert rijen in de tijdelijke CI-database en draait haar transactie terug. Controleer de uitslag op de actuele PR-commit.

De controle kan de betrouwbaarheid van de aangeleverde bewijsstukken en gebruikersrechten niet zelfstandig vaststellen. Het resultaat geldt voor één leesmoment. Het geeft geen toestemming om te schrijven en bewijst geen veilige migratie, herimport of herstel. De volgende stap vraagt geautoriseerde bron- en organisatietoewijzingen en toetsing onder dezelfde vergrendeling als de import. [#60](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/60) en #63 blijven afzonderlijk in beoordeling.
