# FinalVit 6.5 · Afrekenen en vergelijking met de bestaande winkel

Op 2 januari 2027 op new.finalvit.com geplaatst. [Nederlands](https://new.finalvit.com/nl/afrekenen/?cart=%7B%2211838%22%3A2%7D) · [English](https://new.finalvit.com/checkout/?cart=%7B%2211838%22%3A2%7D). Deze links openen de kassa met twee stuks van een voorbeeldartikel. De bestaande winkel, mijn.finalvit.com, productieaccounts, betalingen en metingen bleven ongemoeid.

## Probeer met fictieve gegevens

- Bij `robin@example.invalid` verschijnt het vooraf ingevulde voorbeeldwachtwoord. Test aanmelden, afmelden en doorgaan als gast. Wachtwoord vergeten toont uitleg en verstuurt geen mail.
- Gebruik ‘Vul voorbeeld in’ voor `sam@example.invalid`. Het accountvakje verschijnt na de adresgegevens. Test met en zonder vinkje. Een voorbeeldregistratie kan vanuit de kassa worden verwijderd. De voorbeelden blijven in een aparte, tijdelijke sessie van maximaal 30 minuten. Aanmelden geeft geen klant- of beheerdersrechten en geen verzilverbaar saldo.
- De postcodevorm wordt lokaal gecontroleerd in 61 landen en gebieden. Nederland kan na keuze van de klant via PDOK straat en woonplaats opzoeken met alleen postcode en huisnummer. De toevoeging wordt lokaal verwerkt. Handmatige correctie blijft beschikbaar. Dit bevestigt geen bezorgbaarheid.
- De openbare kassa stopt vóór betaling. Bestaande private proefkoppelingen blijven apart. Ga pas over op echte accounts na veilige authenticatie, bescherming tegen het achterhalen van bestaande adressen, saldocontrole en migratietests.

## Onderzoek en prioriteiten voor #70

[Roadmap](../../docs/HOLOMED-ROADMAP.md) · [Pagina’s](audit/paginas.tsv) · [Functies](audit/functies.json) · [Paginering](audit/paginering.json) · [Bestemmingen](audit/landen.tsv) · [Rekenproef per artikel](audit/artikelen.tsv)

- De lijst bevat 427 adressen uit 11 inhoudelijke sitemaps van finalvit.com, 223 oudere adressen en 53 aanvullende adressen van de proefwinkel. Het auteursarchief is uitgesloten. De oude bron is de openbare inventaris van 30 december met de sitemaps en 100 opnieuw opgevraagde adressen van 2 januari, waaronder de 40 met gewijzigde sitemapdatum. Lege velden zijn onbekend. Geen echte transacties of privépagina’s van klanten getest.
- Op de nieuwe winkel zijn alle 703 adressen opgevraagd. Van de 56 fouten zijn 36 werkende oude paginapaden, 7 ontwerp- of testlinks en 13 zonder bruikbare oude bron. 49 adressen stuurden door en 598 gaven HTTP 200. De 427 sitemapadressen gaven alle HTTP 200. De 574 eigen routes zijn lokaal opnieuw bekeken in Chromium met de code van 6.5. De gemeten inhoud kwam overeen met de eerste controle. Bij de 24 extra smaaklinks is de variantkeuze gecontroleerd.
- De twee Alkala N-links voor indicatorstrips tonen poeder met zink. Herstel de SKU-koppeling in beide talen. Bekijk ook de 8 pagina’s met alleen een titel en de 2 ontbrekende aanmeldformulieren voor partners. Buiten de telling gaf /nl/contact/ op de bestaande site 301 en op de nieuwe 404. Controleer /nl/contact-nl/ als bestemming. De oude paginapaden hebben 35 kandidaatdoelen en één open geval. Er zijn geen redirects ingesteld.
- Op 341 van de 427 adressen waren onderscheidende tekstfragmenten beschikbaar. Op 310 pagina’s zijn alle gekozen fragmenten uit lijsten, alinea’s en tabellen gevonden, op 21 een deel en op 10 geen enkel fragment. Dat zegt niets over prijzen of de inhoudelijke juistheid. De 204 bestaande productadressen bevatten gestructureerde productinformatie. Die ontbreekt op de proefwinkel.
- Artikelen.tsv bevat per SKU en land de verzendkosten in eurocenten bij één stuk zonder kortingscode. Een nul staat voor gratis. De eerste blokkade is `tax` voor de btw-instelling, `weight` voor het gewicht of `limit` voor de tariefgrens. De openbare rekenregels en aanvullingen zijn op 2 januari gelezen. 1.976 bedragen, 1.522 blokkades. De 28 landen en gebieden zonder rekenzone vallen hierbuiten. Controleer alsnog actuele contractprijzen en btw.
- Bij functies is de prioriteit een advies. P0 vóór verkoop, P1 vóór de volledige overstap, P2 daarna. De bewijsbasis verschilt per rij. De beoordeling van de productiediensten vereist nog een besloten integratieproef.

## Bouw en controle

Deze bronmap bevat de wijzigingen ten opzichte van [6.4](../finalvit-6.4/) en de voor de opbouw gebruikte modules. Gebruik een lokale 6.4-werkkopie als basis met de oorspronkelijke 6.3.2-bestanden onder FV632. De testinventaris en de vertrouwelijke serverconfiguratie blijven buiten Git. De tests gebruiken dezelfde lokale PHP-WASM- en Playwright-omgeving als 6.4.

1. Bouw in de lokale werkkopie met `FV632=/pad/naar/6.3.2/web/v6-0 node build65.cjs`. De map web/v6-0 bevat ook de twee nieuwe PHP-bestanden. Vergelijk met release.json. Alleen de vijf vermelde bestanden horen bij de update. De twee winkelmodules onder winkel/ bleven gelijk.
2. Voer lokaal met Node de scripts in qa uit voor check-address65, check-adres65, identity65, offers64, flow65, check64, extended64 en routes65. De lokale fixtures gebruiken de afzonderlijke testbronnen fase60 en navport60. De kassa, beide klantkeuzes, kortingscodes, postcodes, uitval, schermbreedtes en 574 routes zijn gecontroleerd.
3. De aparte online controles public65.cjs en online65.cjs gebruiken uitsluitend de proefwinkel met voorbeeldgegevens. Controleer ook de uitvoer voor de openbare adresproef 1011 PN / 1. Deze gaf Amstel in Amsterdam. De accountproef is in beide talen geslaagd.
4. Voor herstel de drie 6.4-bestanden uit het lokale herstelpakket terugzetten en alleen de twee nieuwe PHP-eindpunten intrekken. Vergelijk de oude bestandscontrolesommen. Houd de echte winkel buiten de procedure.
