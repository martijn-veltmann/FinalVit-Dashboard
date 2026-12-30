# AS-01 · Controle vóór de import

De [controle](../.github/assortment/catalog-preflight.php) onderzoekt een volledige aanlevering in het geheugen. Pas als alle regels voldoen, krijgt de importeur precies die regels, geïndexeerd op bron-ID. Bij één fout start er geen import. Ook een fout in de laatste variant laat de eerdere tussenopslag intact.

Dit is een uitvoerbare proef voor de opdrachtregel op concept-PR #60. Het portaal roept haar nog nergens aan. De [eerdere veldproef](HOLOMED-AS01-IMPORT-COVERAGE.md) toont waarom de controle vóór veldselectie, omzetting en samenvoeging van taalpartners hoort.

## Welke gegevens tellen mee?

Vooraf staat per bron-ID vast welk soort regel, taal, vertaalgroep, hoofdproduct en eventueel welke verpakking wordt verwacht. Elke smaak heeft haar eigen groep. Eén aanlevering omvat één afgesproken bron en account. Een artikelcode bepaalt nooit de groep. De onderstaande keuzes zijn proefregels voor deze selectie.

| Controle | Wanneer stopt de proef? |
|---|---|
| Volledigheid | Een bronregel ontbreekt, komt dubbel voor, is onverwacht of heeft een verkeerde vorm. Ook een afwijkend type, ongepubliceerde regel, ontbrekende productnaam, onjuiste ouder of afwijkende variantenlijst blokkeert de aanlevering. |
| SKU en GTIN | Elke verkoopbare taalregel moet beide codes als tekst bevatten. De GTIN heeft 8, 12, 13 of 14 cijfers en een geldig controlecijfer. Voorloopnullen blijven in de bron staan. Alleen bij vergelijking vullen we links aan tot 14 posities. |
| Identiteit | De codes binnen een vertaalgroep spreken elkaar tegen of dezelfde SKU of GTIN komt voor in verschillende groepen. Ingevulde codes van hoofdproducten tellen ook mee. Een ingevulde fabrikantcode moet als tekst zijn aangeleverd en overeenkomen met de andere ingevulde fabrikantcodes van de groep. |
| Alternatieve EAN | Alle waarden van `_alg_ean`, `sc_ean_code` en `_woosea_ean` worden vergeleken met de primaire GTIN en andere verkoopartikelen. Een alternatieve code mag een ontbrekende primaire code niet aanvullen. |
| Verpakking | Bij capsules is een positief geheel aantal vereist. Bij vloeistof is een positief volume in ml vereist op elke variant. De proef accepteert gehele getallen en exact leesbare getaltekst met maximaal negen cijfers vóór de punt en bij ml zes erna. Een afwijkende eenheid, ongeldige waarde of onderlinge afwijking blokkeert. |
| Bron en herhaling | Alle voorkomens tellen mee. Gelijke aantallen als tekst en geheel getal zijn verenigbaar. Een herhaling met een ontbrekende waarde, een afwijkend aantal of een onbruikbaar type vraagt om herstel. Verwijzingen naar velden, prijsbasis, hoeveelheidstekst, doseringen en gegevens van de ouder leveren geen verpakkingsbewijs. |
| Varianten | Voor twee taalversies van een variant moet minstens één verwijzing de twee regels verbinden. Een verwijzing naar zichzelf, een andere groep of een onbekende regel stopt de proef. Een verwijzing buiten de selectie kan in een grotere aanlevering wel bestaan. Voor meer dan twee talen volstaat de bestaande koppeling per paar niet. |
| Andere routes | Bekende afwijkende veldpaden, samengestelde SEO-identificaties en onopgeloste bundelgegevens vragen apart onderzoek. |

Een lege waarde bij een optioneel veld zoals een fabrikantcode kan toelaatbaar zijn. De controle onderscheidt een ontbrekend veld, een metaregel zonder `value`, `null`, lege tekst, witruimte en het oorspronkelijke gegevenstype. Daaruit is geen bewuste opdracht tot wissen af te leiden. De uitkomst bevat per bekende bronregel veldnamen, een lijst van waarnemingen per veld en bij afwijzing de reden. Een onbekende bron krijgt meldingsnummer 0. Het rapport bevat geen ruwe veldwaarden of willekeurige metadatasleutels.

## Hoe de proef is te herhalen

De taak `auth` van Dashboard checks start de [veldgevallen](../.github/tests/catalog-preflight-smoke.php) en de [importproef](../.github/tests/catalog-preflight-integration.php) via de bestaande [beoordelingsproef](../.github/tests/catalog-review-integration.php). De integratie vereist de tijdelijke database `finalvit_test` in GitHub Actions. Alle artikelen en koppelingen zijn fictief. De nagebootste Woo-pagina’s gebruiken geen winkelverbinding.

1. Toets 52 capsulegevallen en 46 gevallen rond varianten, taalpartners, volumes en de samenstelling van de aanlevering. Controleer per blokkade het betrokken veld. Controleer bij geldige capsules dat de aangeleverde waarden ongewijzigd worden doorgegeven.
2. Begin met 256 eerder klaargezette regels. Bied negen onjuiste volledige of onvolledige aanleveringen aan. Vergelijk na elke weigering de catalogus, tussenopslag, importpositie, voorraad, concepten, historie en testrechten met de uitgangssituatie.
3. Corrigeer alleen de dubbele GTIN van de laatste variant. Laat de bestaande import één keer 253 producten en drie varianten verwerken. Lees de gecorrigeerde GTIN, beide capsuleaantallen en alle drie volumes terug. Herstel de oorspronkelijke set en vergelijk de actieve bronregels inclusief koppelingen en de tussenopslag.

## Grenzen en vervolg

De proef controleert de aangeleverde gegevens tegen een afzonderlijk vastgelegde selectie. Alleen het proefpaar met capsules en de drie vloeistofvarianten hebben in de importproef een voorgeschreven verpakking. De overige verkoopartikelen doen mee aan de codecontrole. Het onderzoek bewijst geen eigendom van een code, fysieke inhoud of volledigheid van een winkel.

Een veld dat al bij het opvragen of het decoderen van de bron verdwijnt, is hiermee niet terug te halen. Test hierna een onderbroken, gewijzigde of herhaalde pagina tijdens het verzamelen. Verifieer dat de hele gecontroleerde versie intact blijft tot aan de overdracht en dat hervatten geen oude en nieuwe bronregels vermengt. Bevestig de herkomst van de selectieregels en de betekenis van lege velden vóór toepassing op een echte verbinding.
