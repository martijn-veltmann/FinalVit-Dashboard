# H02/H03 · Assortimentsstatus en prullenbak

**Vervolgcontext:** dit document beschrijft de bestaande lokale rc.34-werking. De [bredere assortimentsroadmap](HOLOMED-ASSORTMENT-ROADMAP.md) werkt zelfstandig productbeheer en kanaalpublicatie als voorstel uit. SEO-afhandeling bij verwijderen blijft afzonderlijk geparkeerd voor rc.35 in [issue #56](https://github.com/martijn-veltmann/FinalVit-Dashboard/issues/56); daadwerkelijke webshopuitvoering is nog niet gerealiseerd.

## Opdracht · 23 december 2026

De eigenaar mist productverwijdering en vraagt daarna actief/inactief met twee keuzes: tijdelijk niet op voorraad of doorverwijzen naar een ander product. Aanvullend: geen toelichting onder het voorraadgetal, details pas na klikken, en sorteren van meeste naar minste voorraad of andersom. Dit is een gerichte uitbreiding op rc.33; de staande zeven prioriteiten blijven gelden.

## Bedieningscontract

| Actie | Gedrag in Holomed |
|---|---|
| Actief | Product blijft normaal beschikbaar in het assortiment. |
| Inactief · Tijdelijk niet op voorraad | Expliciete assortimentskeuze; product blijft bewerkbaar. Werkelijke voorraadwaarden, koppelingen en historie blijven intact. |
| Inactief · Doorverwijzen | Keuze van een bestaand actief product, geen vrije URL-invoer. Zelfverwijzing, inactief doel en ontbrekende kanaal-/taaldekking worden geweigerd. |
| Verwijderen | Bevestiging noemt product en volledige reikwijdte: varianten en taalversies. Verplaatst naar prullenbak zonder brondata, teksten, afbeeldingen of hoeveelheden te wissen. |
| Terugzetten | Herstelt dezelfde identiteit en eerdere actieve/inactieve instelling. Als de bron niet meer aanwezig is, blijft herstel geblokkeerd. |
| Voorraadgetal | Compact getal of streepje; bron en toelichting na klikken. Nul is bekend, ontbrekend is onbekend. |
| Voorraadkop | Hoog naar laag, daarna laag naar hoog; richting zichtbaar en toegankelijk benoemd. Sorteert de volledige gefilterde lijst vóór pagineren. Onbekende waarden altijd onderaan. |

Beheerders mogen muteren. Medewerkers zien status en voorraadtoelichting, zonder status-, verwijder- of herstelfunctie. Fouten laten de zichtbare productgegevens staan; annuleren verstuurt geen wijziging. De prullenbak heeft eigen zoeken en herstelfunctie zonder de normale import-/voorraadwerkbalk.

## Webshopgrens

De huidige cataloguskoppeling haalt WooCommerce-brongegevens op. Er bestaat nog geen assortimentpublicatie van Holomed naar FinalVit. `publication_state=local_only` betekent dat een status of doorverwijzing alleen in Holomed is vastgelegd. De dialoog en bevestiging melden dit in gewone taal. Geen productstatus, voorraad, redirect, feed of live webshop wordt door deze release gewijzigd.

Voor daadwerkelijke publicatie is nog een afzonderlijke connectorstap nodig: per kanaal en taal de exacte bron-/doelpagina bepalen, een gecontroleerde wijzigingsvoorvertoning, betrouwbare bevestiging van uitvoering, herstelmogelijkheid en bewijs op de webshop. Tijdelijke onbeschikbaarheid moet de productpagina en werkelijke voorraadadministratie respecteren. Een permanente productvervanging vraagt een gecontroleerde redirect en behoud van relevante taal/variantcontext. Geen willekeurige externe URL of homepagefallback. Live wijzigingen vallen onder de bestaande toestemmingsgrens.

## Bewaring en gelijktijdige bewerking

`fv_catalog_master.active` blijft uitsluitend bronaanwezigheid betekenen. De additive tabel `fv_catalog_lifecycle` bewaart de onafhankelijke keuze `active`, `inactive` of `trashed`, reden, optioneel doel, herstelstatus, revisie, tijd en actor. `fv_catalog_lifecycle_history` legt iedere daadwerkelijke wijziging vast. Na herstel blijft de rij met een nieuwe revisie bestaan, zodat een oude bevestiging niet opnieuw geldig wordt.

Status-, prullenbak- en kanaalwijzigingen vergrendelen masters op ID-volgorde. Voorraadmutaties nemen hun bestaande guard, vervolgens bron-actieve masters en daarna units. Dit sluit aan bij import-/tekst-/medialocks. Alle mutaties toetsen opnieuw na het locken. Herimport raakt de lifecyclekeuze niet.

Inactieve producten blijven in voorraad- en Exactbeheer aanwezig. Alleen de prullenbak sluit producten en alle units uit de actieve lijst, detail-/media-/tekstbewerking, voorraadtargets en actuele voorraadmeldingen. Ruwe Exact-koppelingen blijven gereserveerd; een code van een verwijderd product kan niet ongemerkt aan een ander product worden gekoppeld. Een Excel-preview vermeldt dit afzonderlijk. Geen hoeveelheden naar nul schrijven en geen ontbrekende gegevens invullen.

Een redirectdoel blijft actief zolang een bron-actief, inactief product ernaar verwijst. Ook kanaalwijzigingen toetsen de benodigde dekking. Herstel van een eerder inactief product met redirect toetst de doelkeuze opnieuw. Bronwijzigingen kunnen een lokale keuze later opnieuw laten controleren; deze release voert geen redirect uit op basis van een eerder gezien bronbestand.

## Acceptatie en bewijs

Gerichte MariaDB-tests gebruiken geïsoleerde testproducten en controleren statusovergangen, volledige productscope, hoeveelheden/historie, stabiele identiteit bij herimport, gereserveerde mappings, oude bevestigingen, herstel met ontbrekende bron en redirectvalidatie. Bestaande rechten, Origin/headercontrole en transacties blijven gelden.

Browserfixtures controleren annuleren en foutafhandeling, statuskeuzes, zoeken naar redirectdoelen, prullenbak/herstel, compacte voorraad en klikdetails, sorteren met echte nul-/onbekende testwaarden, NL/EN/DE en mobiel/desktop. Geen fictieve testgegevens in productie. CI-resultaten, PR en uiteindelijke hoofdcommit worden in de roadmap/PR vastgelegd. Ontwikkeld, getest, samengevoegd, uitgerold en live geverifieerd blijven afzonderlijke statussen.

De eigenaar voert Cloud86 Pull now / Deploy now uit. Productieacceptatie volgt met een bewust gekozen product; deze ontwikkelsessie verwijdert of deactiveert geen echte producten.
