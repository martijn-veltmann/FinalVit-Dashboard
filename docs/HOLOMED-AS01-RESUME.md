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

## Twee processen hervatten dezelfde import

De [gelijktijdige proef](../.github/tests/catalog-resume-races.php) start een [apart PHP-proces](../.github/tests/catalog-resume-racer.php) en controleert beide procesnummers en de onafhankelijke MariaDB-verbindingen. Het eerste proces wacht na een geslaagde schrijfactie in een open transactie. Pas na dat signaal vraagt het andere proces dezelfde stap aan. Bij de vertragingsproef wacht het eerste proces juist tussen het lezen van de positie en het uitvoeren van de stap.

| Situatie | Bestaand gedrag en proefresultaat |
|---|---|
| Directe overlap met hetzelfde vergrendelingsbestand | In zes overlappende schrijfpogingen weigerde de bestaande import zowel de concurrerende start als de vervolgstap met `catalog_busy`. De tweede poging haalde geen pagina op. Een andere lokale map deelt dit bestand niet. |
| Herhaling nadat de eerste schrijver klaar is | Een herhaling van de opdracht voor pagina twee vroeg inmiddels pagina drie op. Een tweede verzoek voor de laatste variantcontrole kon zelfs de hele catalogus definitief opslaan toen de eerste controle net klaar was. De import ontving geen verwachte stap van de aanvrager. |
| Twee lokale mappen met dezelfde database | In de aanvullende proef delen de schrijvers een MariaDB-vergrendeling voor de ene tussenopslag. De controle van de ronde, gegevens en positie vindt opnieuw plaats onder die vergrendeling. Vier directe overlappingen via verschillende mappen werden geweigerd. |
| Verouderde of veranderde opdracht | De proef hield een oude ronde op dezelfde pagina, een vertraagd paginaverzoek, een dubbele eindcontrole en een gewijzigde regel vlak vóór definitieve opslag tegen. De tweede poging liet de actuele toestand intact. |
| Eerste schrijver valt weg | Het proces eindigde tijdens het schrijven van de varianten en tijdens de definitieve opslag. Het andere proces kon de vrijgekomen vergrendeling krijgen. Een teller in de transactie bevestigde voor de beschermde ronde 256 ingevoegde bronregels en precies één definitieve verwerking. Ook een herhaling na afloop liet die aantallen intact. |

De nulmeting gebruikt de bestaande importstappen. De aanvullende vergrendeling staat alleen in de proefcode. Deze beschermt uitsluitend schrijvers die dezelfde afspraak gebruiken.

**Controle van de telling.** De proef telt ingevoegde regels in de tussenopslag, definitieve verwerkingen en opnieuw geactiveerde bronregels binnen de transacties. Teruggedraaide pogingen tellen daardoor niet mee. Na de nulmeting roept de proef de opslagfunctie één keer rechtstreeks aan met dezelfde gegevens. Zo meet ze of een dubbele opslag zichtbaar zou zijn bij een gelijk eindresultaat. De tellers moeten twee verwerkingen en 512 heractiveringen bij 256 regels tonen. Deze extra aanroep is bewust afgedwongen. In de beschermde ronde moeten de tellers met één verwerking en 256 heractiveringen toenemen.

## Verloren bevestiging tijdens een volgende import

De huidige voortgang hoort bij de lopende import. Zodra ronde B begint, verdwijnt de eindtijd van A uit die voortgang. De [proef met historische bevestigingen](../.github/tests/catalog-import-receipt.php) laat zien dat het opnieuw aanroepen van de gewone vervolgstap dan de eerste pagina van B kan verwerken. Gebruik voor het opvragen van een eerdere uitkomst alleen een leesfunctie.

De proef registreert vóór een opdracht een aanvraagnummer, aanvrager, bron, ronde, stap en vergelijking met de gecontroleerde aanlevering. Een open aanvraag bewijst nog geen succes. De database legt het resultaat vast binnen dezelfde transactie als de bijbehorende importstap. Bij uitval vóór afronding ontbreekt de bevestiging. Een tweede proces dat direct na succesvolle opslag stopt, laat de bevestiging wel achter.

Een onafhankelijke verbinding zoekt de bevestigingen van pagina twee en de afronding van A op. Dat gebeurt bij het begin van B, na de eerste pagina, tijdens een open schrijftransactie, vóór de varianten, vlak vóór de definitieve opslag en na afloop. De proef vergelijkt telkens alle importgegevens, de tussenopslag, positie, historie, rechten en tellers vóór en na het lezen. De twee afrondingen moeten ook bij hetzelfde stapnummer en dezelfde aantallen afzonderlijk herkenbaar blijven.

De leesopdracht controleert de huidige bevoegdheid van de oorspronkelijke aanvrager. Een verkeerde organisatie, koppeling, account, aanvrager, ronde, stap, aanvraag of versie geeft geen informatie over een eerdere verwerking. Na intrekking van de toestemming geldt hetzelfde. De proeftabellen bevatten geen artikelinhoud, inloggegevens of klantinformatie.

## Ontbrekende en verlopen bevestigingen

De [lees- en opruimproef](../.github/tests/catalog-receipt-retention.php) gebruikt een gedeelde proefklok. Een bevestiging is tien kunstmatige tijdstappen geldig vanaf de geslaagde verwerking. Dat is een testinstelling. Voor een tussenpagina begint de telling ook als de hele import nog geen eindtijd heeft.

| Uitkomst | Wat de aanvrager kan vaststellen |
|---|---|
| Bevestigd | De geregistreerde stap is verwerkt. Alleen de oorspronkelijke aanvrager met actuele toegang krijgt de bijbehorende uitkomst. |
| In behandeling | Er bestaat een aanvraag zonder bevestigde uitkomst. Succes is niet aangetoond. |
| Verlopen | Vanaf het vervalmoment krijgt de bevoegde aanvrager geen details meer. |
| Onbekend | Bewijs ontbreekt, is opgeruimd of is niet betrouwbaar. Bij ontbrekende toegang volgt dezelfde beperkte uitkomst. |

Opvragen is altijd alleen-lezen. Geen van deze uitkomsten start of herhaalt een importstap. Een bestaande leestransactie kan een verouderde klok en oude rechten tonen. De proef weigert die context en opent voor een nieuwe opvraging een eigen leestransactie.

De [databaseproef](../.github/tests/catalog-receipt-retention-integration.php) gebruikt na A en B een nieuwe ronde C met dezelfde invoer als A. De opruimfunctie vereist een afzonderlijke bevoegdheid voor dezelfde bron. Ze controleert na vergrendeling opnieuw welke resultaten verlopen zijn en bij een aantoonbaar afgeronde ronde horen. De proef vergelijkt een voorvertoning met de feitelijke verwijdering per begrensde groep. Een open aanvraag, lopende ronde, afwijkende bron of onbetrouwbare bevestiging blijft buiten de selectie.

Een onderbreking na de eerste verwijdering moet de hele groep terugdraaien. Bij gelijktijdig schrijven of opruimen wijkt de tweede poging. Na vrijgave moet opnieuw opruimen alleen de resterende, in aanmerking komende details verwijderen. De proef vergelijkt de volledige toestand na elke opruimactie en leest de actieve catalogus van C terug.

De proef bewaart afzonderlijk een afgeleid kenmerk van het aanvraagnummer, het kenmerk van de ronde, het stapnummer en de aanduiding of de stap de ronde afsloot. Hierdoor maakt het verwijderen van de details een verbruikt nummer of een eerdere stap niet opnieuw beschikbaar. De tijdelijke testdatabase verdwijnt na de proef.

## Open aanvraag na procesuitval

De [herstelproef](../.github/tests/catalog-receipt-recovery-integration.php) gebruikt afzonderlijke PHP-processen met eigen verbindingen naar dezelfde tijdelijke MariaDB. De [herstelcontrole](../.github/tests/catalog-receipt-recovery.php) onderscheidt het recht om één aanvraag af te handelen van de vergrendeling tijdens het schrijven van de catalogus.

| Situatie | Vereist gedrag in de proef |
|---|---|
| Aanvraag geregistreerd of net overgenomen | Wacht drie fictieve tijdstappen. Die grens dient alleen om de proef herhaalbaar te maken. |
| Eerste proces houdt de aanvraag vast of schrijft nog | Weiger een tweede schrijver, ook na de wachtgrens. |
| Proces gestopt vóór het schrijven of midden in een transactie | Controleer de oorspronkelijke aanvraag en het volledige opgeslagen deel. Neem uitsluitend dezelfde open stap over als beide vergrendelingen vrij zijn. |
| Oud proces keert terug | Controleer het volgnummer van de overname, de verbinding en de vergrendeling opnieuw. Een eerdere toewijzing geeft geen schrijfrecht. |
| Rechten ingetrokken tijdens een pagina | Draai de pagina terug. De bestaande import markeert de ronde als mislukt. Ook na herstel van de rechten blijft automatische hervatting geblokkeerd. |
| Opslag geslaagd en antwoord verloren | Lees alleen de bestaande bevestiging. Ook na verval blijven de aanvraag en de stap verbruikt. |

De proef controleert bij overname en opnieuw vlak voor het schrijven de aanvrager, bron, ronde, bronversie, positie, tussenopslag en het bewijs van eerdere verwerking. Een oude leestransactie en een verbinding zonder automatische vastlegging worden geweigerd. De overname krijgt een nieuw volgnummer op dezelfde aanvraag. De uitkomst en de gebruikte sleutel worden samen met de importstap vastgelegd.

De registratie reserveert de stap binnen de huidige ronde. Een gewone vervolgstap via de gecontroleerde proefroute moet dan wijken. Bij een nieuwe start vervalt de reservering, zelfs bij hergebruik van dezelfde rondenaam, invoer en positie. De proef simuleert ook een beschadigde tussenopslag, een gewijzigd paginanummer en een al gebruikte stap. Onduidelijk bewijs of een mislukte ronde vraagt afzonderlijk onderzoek.

## Verbindingsverlies en herstart

De [afgeschermde proef](../.github/tests/catalog-restart.php) gebruikt de bestaande importfuncties en dezelfde [proeftabellen](../.github/tests/catalog-receipt-schema.php) als de eerdere proeven. De [supervisor](../.github/tests/catalog-restart.py) maakt uitsluitend in de testjob een extra MariaDB 11.4 aan zonder netwerk. Alleen de twee uiteinden van een lokale verbinding kunnen afzonderlijk worden gesloten. De controle gebruikt een tweede verbinding om de vastgelegde toestand en de nog actieve vergrendelingen waar te nemen.

| Onderbreking | Waarneming in de [databaseproef](https://github.com/martijn-veltmann/FinalVit-Dashboard/actions/runs/52796198513/job/163421819616) |
|---|---|
| Vóór de eerste pagina en binnen de varianttransactie | De cliënt verloor de verbinding. De databasesessie bleef de aanvraag vasthouden. Ook na dertig fictieve tijdstappen weigerde de opvolger overname. Beide stappen konden na het sluiten van de oude sessie worden hersteld. |
| Eerste harde stop tijdens de definitieve verwerking | Na herstart met hetzelfde datavolume waren de oude verbindingen en sloten verdwenen. De eerdere catalogus, tussenopslag, positie, rechten, reservering en gebruikte sleutels waren intact. De onderbroken verwerking had geen eindbevestiging. |
| Hergebruik van een verbindingsnummer | Een nieuwe verbinding kreeg daadwerkelijk hetzelfde nummer en verwierf dezelfde vergrendeling. De oude toewijzing bleef ongeldig. Een sessiekenmerk dat alleen bij de overname wordt gezet, is nu ook vereist bij het schrijven. |
| Verlies van het antwoord op de definitieve opslag en een tweede harde stop | De server had de transactie al vastgelegd. Na herstart bleef dezelfde bevestiging leesbaar. De teller bleef op één definitieve verwerking staan. De fictieve voorraad, het eigenaarschap en de toegang bleven gelijk. |

De proef bewijst afzonderlijk wat een open sessie blokkeert en wat na een herstart bewaard blijft. De twee harde stops vonden plaats in de extra testcontainer. De oorspronkelijke CI-database en de afzonderlijke [herstelproef met back-up en twee logdelen](HOLOMED-AS01-RECOVERY.md) staan hier los van.

## Open vóór toepassing

Dit is alleen testcode in concept-PR #60. De volledige oorspronkelijke aanlevering is beschikbaar in de proef. Er is geen winkel benaderd. Een consistente verzameling van wijzigende winkelpagina’s, verlies van opslag, herstel naar een oudere stand en overschakeling naar een tweede primaire database vallen buiten dit bewijs.

De bevestigingen en toegangsregels bestaan alleen in de tijdelijke testdatabase. Alle schrijvers moeten dezelfde controles en vergrendelingen gebruiken. Het portaal doet dat nog niet. Er is geen automatische beëindiging van een achtergebleven sessie. Werkelijke wachttijden, bewaartermijnen, bevoegdheden en onafhankelijk bewijs van één onveranderlijke bronversie blijven open. Zie de [centrale technische overdracht](HOLOMED-FINALVIT-REGIEOVERDRACHT.md).
