# AS-01 · Hervatten van een onderbroken import

**Advies voor de proefomgeving.** Ga alleen verder als dezelfde complete aanlevering beschikbaar is en de opgeslagen positie én alle eerder klaargezette gegevens ermee overeenkomen. Stop bij twijfel. Behoud de actieve catalogus. Controleer een gewijzigde aanlevering opnieuw en begin die vanaf pagina één.

De [bestaande import](../portal-catalog.php) bewaart de fase, volgende productpagina, het verwachte aantal producten en het laatst verwerkte hoofdproduct. Een nieuwe start tijdens een lopende import geeft de bestaande positie terug. Het portaal bindt deze positie nog niet aan één aanlevering. Ook de [veldcontrole](HOLOMED-AS01-PREFLIGHT.md) bewijst op zichzelf geen gemeenschappelijk meetmoment voor alle pagina’s.

## Eerst de bestaande import meten

De [integratieproef](../.github/tests/catalog-resume-integration.php) werkt met de echte importfuncties in de tijdelijke MariaDB van de taak `auth`. De pagina’s komen uit het geheugen. Alle 253 producten, drie varianten en bronverbindingen zijn fictief.

| Onderbreking | Wat de proef controleert |
|---|---|
| Verbinding valt weg, aantal verandert, vorige pagina komt terug, dubbel nummer aan het einde van een pagina of onvolledige variantpagina | Na elk van deze [vijf fouten](../.github/tests/catalog-resume-failures.php) is de fase `failed`. De positie en alle eerder verwerkte regels blijven bewaard. Een vervolgstap doet niets. Een uitdrukkelijke nieuwe start leegt alleen de tussenopslag en zet de positie terug. |
| Proces stopt tijdens het opslaan | Een [afzonderlijk PHP-proces](../.github/tests/catalog-resume-interrupt.php) stopt na een geslaagde schrijfactie binnen een open transactie. Dit gebeurt op productpagina twee, op de variantpagina en tijdens de definitieve verwerking. De andere verbinding vergelijkt de toestand vóór en na elke onderbreking. |
| Bevestiging gaat verloren | Het proces eindigt direct na de definitieve opslag. De herhaling moet de voltooide toestand behouden. Een teller in dezelfde transactie controleert dat de gegevens precies één keer zijn overgenomen. |
| Bron wijzigt terwijl aantallen en nummers gelijk blijven | Pagina één komt uit versie A. Een tweede verbinding start opnieuw en levert de overige pagina’s uit B. De proef vergelijkt alle actieve bronregels met A, B én de combinatie. De bestaande import accepteert de combinatie met de oude familienaam, de nieuwe laatste productnaam en het nieuwe variantvolume. Ook deze combinatie doorstaat de losse veldcontrole. |

De laatste uitkomst is een vastgelegde tekortkoming. Een groene test betekent dat de proef het vermengen heeft aangetoond. Na een aanpassing van de import moet deze nulmeting worden vervangen door een test die vermenging weigert. De proef herstelt de oorspronkelijke gegevens voordat de aanvullende controle begint.

## Afzonderlijke proef met versiecontrole

De [proefcontrole](../.github/tests/catalog-resume-check.php) koppelt bij de start een kenmerk aan de import in dezelfde transactie als het leegmaken van de tussenopslag. Het kenmerk omvat de ronde, organisatie, koppeling, account, bronversie, verwachte artikelindeling en volledige aangeleverde gegevens vóór normalisatie. Alleen het kenmerk en een teller staan in de extra proeftabel. Een wijziging van volgorde, gegevenstype of spaties kan daardoor ook aanleiding zijn om opnieuw te beginnen.

Vóór elke vervolgstap vergelijkt de proef dit kenmerk, de verwachte stap, de databasepositie en alle klaargezette gegevens. De vervolgpagina komt uitsluitend uit dezelfde gecontroleerde set. De proef weigert ook een ontbrekend kenmerk, een verouderd verzoek, een weggevallen regel en een aangepaste naam in de tussenopslag vlak vóór afronding. Een weigering laat de situatie ongemoeid. Een gecontroleerde nieuwe start na een mislukte ronde moet vervolgens uitsluitend versie B opleveren.

Na afloop worden alle oorspronkelijke actieve regels, koppelingen en de tussenopslag teruggelezen. Voorraad, eigen concepten, bewerkingshistorie, rechten en sessies worden vergeleken. De proeftabel en de tijdelijke bestanden worden verwijderd.

## Open vóór toepassing

Dit is alleen testcode in concept-PR #60. De proef gebruikt achtereenvolgens verschillende databaseverbindingen. Ze veronderstelt dat één proces tegelijk een stap uitvoert en dat de volledige oorspronkelijke aanlevering opnieuw beschikbaar is. Er is geen winkel benaderd. De proef bewijst geen consistente verzameling van wijzigende winkelpagina’s en geen herstel na uitval van de databaseserver.

Test hierna twee gelijktijdige hervatverzoeken en een wijziging tussen de controle en het opslaan. Toets de versie en positie onder dezelfde vergrendeling als de schrijfactie. Onderzoek daarnaast welk onafhankelijk bewijs van een onveranderlijke bronversie werkelijk beschikbaar is. Als dat ontbreekt, mag een opgeslagen paginanummer alleen geen reden zijn om door te gaan.
