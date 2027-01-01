# Holomed · verzendzones per verkoopkanaal

## Proef 5.3 voor het centrale assortiment

Naast de eerdere lokale ontwerpproef bevat deze map de gedeelde rekenregels en de geïsoleerde proefweergave voor de beheerder. De online proef vergt een afzonderlijk samengestelde map onder de bestaande Holomed-aanmelding. Deze bronmap is geen zelfstandig installatiepakket. De portaalversie, portaalnavigatie en productiedatabase blijven intact.

- `Assortment.php` koppelt grammen en bron aan een verkoopeenheid in één organisatie. Gewicht is onafhankelijk van kanaal of taal. Een samengesteld pakket krijgt een eigen meting. In de prijsproef worden de tarieven van FinalVit per land gewijzigd. Grenzen zijn inclusief, de laatste vervoersgrens ligt vast. De ondergrens van de volgende band is steeds één gram hoger. Een tariefwijziging kan de btw-indeling of de leverbaarheid van een geblokkeerd land niet wijzigen.
- De portaladapter verifieert de bestaande beheerderssessie, herkomst, formulierbeveiliging, configuratie en de bijbehorende versie van de winkel. De server leest de referentiegegevens. Een concept kan worden gewijzigd, verworpen of vrijgegeven. Publicatie en herstel verhogen het revisienummer. Het slot is gedeeld met de ordercontrole. Een oude aanvraag kan daardoor geen bestelling plaatsen tegen een gewijzigde publicatie. Het orderbedrag en de btw-uitsplitsing blijven onderdeel van de bestaande proeforder.
- Test met `php prototypes/holomed-shipping/Assortment.test.php` onder PHP 8.3. De 97 controles gebruiken uitsluitend synthetische gegevens. Het testscenario combineert drie kanalen, meerdere verkoopeenheden, overlappende wijzigingen en herstel. De werkelijke koppeling is uitsluitend voor de testwinkel.
- Referentiegegevens, gegenereerde instellingen, bestelinformatie en toegangsgegevens horen buiten Git. Bewaar het gedeelde proefbestand buiten de webmappen. De adapter vereist de bestaande portaalfuncties voor identificatie. Beperk schrijven tot de proefomgeving. In productie zijn centrale identificatie van verkoopartikelen, afzonderlijke rechten, herleidbaarheid per beheerder, een publicatiecontract per verkoopaccount en transport naar een andere host nog nodig. Neem gegevens uit deze proef nooit automatisch over in de productiecatalogus.

## Lokale ontwerpproef voor geavanceerde regels

Deze lokale ontwerpversie hoort bij #57 en #70. Er is geen portaalroute, online API, schrijfrecht of automatische uitrol. De meegeleverde tarieven zijn verzonnen. De afzonderlijke proef voor de eigenaar gebruikt een geanonimiseerde selectie van instellingen buiten Git en buiten het webpad.

## Lokaal proberen

Voer vanaf de hoofdmap met Node.js 22 de volgende opdrachten uit.

```sh
node prototypes/holomed-shipping/synthetic.test.cjs
node prototypes/holomed-shipping/build.cjs
```

Open het aangemaakte HTML-bestand lokaal. Het bevat het Holomed-beeldmerk en de lokale Inter met licentie. Het heeft geen externe scripts of netwerkverkeer. Bij **Bewaar concept** ontstaat een zelfstandige kopie met alle lokale wijzigingen. Het originele bestand blijft staan. Behandel een export als intern document. Neem geen namen, adressen, sleutels of echte ordergegevens op. Publiceer of commit nooit de uitvoer.

1. Probeer aan beide kanten van een grens, met een kortingsbon en een korting die de order onder het minimum brengt.
2. Kies Denemarken en 2.000 gram. De twee fictieve staffels overlappen. Probeer een ondergrens van 2,001 kg voor de tweede en vergelijk ook 1.500, 2.001 en 2.499 gram. Beoordeel de grenzen per methode.
3. Maak een aparte postcodezone boven de landelijke regel en voeg alleen afhalen toe. Bezorging mag in deze zone niet stilzwijgend naar de lagere regel doorschuiven.
4. Wissel van kanaal, maak een eigen kopie, wijzig een prijs en ga terug. Controleer dat de eerste prijs gelijk bleef. Heropen het opgeslagen concept, inclusief eventuele speciale tekens in de naam.

## Berekening en grenzen

- De eerste passende actieve zone per verkoopkanaal geldt, ook als daar geen methode beschikbaar is. Land plus postcode vormen een combinatie. Een leeg postcodeveld geeft geen offerte als de uitkomst daarvan afhangt. Het proefmodel ondersteunt exacte postcodes, voorvoegsels met ster en gehele numerieke intervallen. Bij een Nederlands interval met twee viercijferige grenzen tellen voor een volledige Nederlandse postcode de eerste vier cijfers. Dit is een expliciete keuze voor het concept. Bij een exacte postcode blijven de letters bepalend.
- Eén pakket, EUR, gehele centen en grammen. Elke methode heeft een bedrag, btw-keuze en optionele grenzen voor orderbedrag en gewicht. Gratis levering kan gelden bij een grens vóór of na korting, een bon of een combinatie. Afhalen vereist een expliciete keuze. Bij kosteloze levering verbergt deze proef andere bezorgtarieven.
- De rekenfunctie kan optellende staffels en een vaste prijs verwerken. Zij bewaart de precisie van de grenzen en meldt de bijdragende regels. Een eventuele som bij overlap is alleen bedoeld voor diagnose. Onbekende btw, een onduidelijke bestemming of onvoldoende gegevens geven geen vrijgave. Het bedrag van een restzone is alleen op verzoek zichtbaar in een rekenvoorbeeld.
- De proef gebruikt één btw-percentage per berekening. Er is geen ondersteuning voor gemengde btw, meerdere pakketten, buitenlandse valuta, douane, een transactieslot, persistente rechten of een externe tariefdienst. Het is geen prijsbron voor de kassa.
- Voor eigen lokale invoer accepteert het bouwscript als eerste argument een map met drie gecontroleerde bestanden. Gebruik de structuur van de velden snapshot, groups en taxes uit sample.cjs voor respectievelijk bron.json, groups.json en vat.json. Het tweede argument is de map met vertrouwde portaalassets, het derde een nieuw lokaal uitvoerpad. Bewaar verdeling en selectie van kanalen bij de centrale catalogus, onafhankelijk van de gekozen taal.

## Volgende stap in het portaal

Neem de functies pas in **Business → Assortiment → Verkoopkanalen → Verzending** op na afstemming van toegangsrechten en publicatie. Voor elk concept gelden organisatie, kanaal, verkoopaccount, markt, valuta en geldigheidsperiode. Scheid lezen, wijzigen, goedkeuren en publiceren. Controleer versies bij opslaan. Bewaar per bestelling een onveranderlijke uitsplitsing met zone, methode, tariefversie, btw en herkomst. Bij herberekening vóór betaling vraagt een gewijzigde prijs opnieuw akkoord.

Reserveer ruimte voor verkoop door een platform, eigen afhandeling of fulfilmentpartner, verzendklassen, uitgesloten artikelen, regio's, eilandtoeslagen, gewicht, afmetingen, afhaalpunten, levertijd, feestdagen en retourkosten. Laat productfeeds uitsluitend de vrijgegeven klanttarieven per doelmarkt lezen. Toets de offerte tegen de winkelwagen, het afrekenen, de betaling, feed, order, factuur, credit en retour. Contractkosten en toeslagen voor de verkoper blijven intern.

Referentie voor de volgorde en voorwaarden staat bij [WooCommerce verzendzones](https://woocommerce.com/document/setting-up-shipping-zones/) en [gratis verzending](https://woocommerce.com/document/free-shipping/). De afronding is gereconstrueerd voor [Flexible Shipping 6.13.13](https://plugins.trac.wordpress.org/browser/flexible-shipping/tags/6.13.13/src/WPDesk/FS/TableRate/Rule/Condition/Weight.php). Een gecontroleerde vergelijking met de daadwerkelijke checkout blijft vereist.
