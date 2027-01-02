# FinalVit 6.3.1 · Productkaarten

Deze wijziging bouwt voort op [6.3](../finalvit-6.3/) voor #70. De winkel heeft één witte kaart per artikel op een grijsgroene achtergrond. De merknaam staat boven de titel. Waar de bestaande winkelkaart een score meegeeft, staat die naast de sterren. Het getal is geen nieuwe opvraging bij WebwinkelKeur. Zonder score blijft de beoordelingsregel weg. Ontbrekende beelden krijgen een tekstmelding.

De ronde groene knop met wit plusje is op mobiel en desktop gelijk. De bestaande actie bepaalt of de winkel een artikel toevoegt of de productpagina met de eventuele smaakkeuze opent. De toegankelijke naam en de tekst bij aanwijzen beschrijven die actie per taal. De CMS-blokken behouden hun gepubliceerde productlink, inclusief de gekozen smaak. De artikelkeuze in de kassa behoudt de oorspronkelijke knop en beschikbaarheidscontrole. De compacte zoekresultaten en favorieten blijven leesbare rijen. De bestelregels, de productdetailknop en de betaling zijn ongewijzigd.

## Beheer en controle

De [Nederlandse collectie](https://new.finalvit.com/nl/merk/green-pasture/) en [Engelse collectie](https://new.finalvit.com/brand/green-pasture/) werken met de bestaande publicaties. Productselecties en blokken blijven onderdeel van [Holomed](https://mijn.finalvit.com/?kanalen=websites&website=new.finalvit.com). Het uiterlijk staat in het gedeelde winkelsjabloon. Er is geen nieuwe instelling per artikel of per taal nodig.

- Controle op 14 schermbreedtes van 320 tot 1920 pixels. De 1.980 lokale kaartcontroles tellen herhaalde weergaven van hetzelfde artikel mee. Dekking omvat homepage, catalogus, zoekresultaten, merken, levertraanpagina’s, lege winkelwagen en losse en gegroepeerde CMS-producten.
- Holomed lokaal getest met concept, publicatie en herstel. Getest in Chromium en WebKit met een gekozen chocoladesmaak, favorieten, direct toevoegen en de artikelkeuze bij afrekenen. De bestaande navigatie-, winkelwagen- en kassaproeven zijn geslaagd. Interne verwijzingen van 574 winkeladressen lokaal gecontroleerd.
- Online gecontroleerd op 390 en 1280 pixels bij beide talen. Direct toevoegen gaf één artikel van € 44,50. Na verwijderen was de winkelwagen leeg. De taalwissel en Engelse smaakkeuze werkten. De twee winkelbestanden komen byte voor byte overeen met de lokaal geteste versie en de tijdelijke upload is opgeruimd.

## Bouwen en herstellen

Werk in een aparte kopie van de lokale testomgeving van 6.3. Plaats de gecontroleerde bestanden layout.js en layout.css uit de vorige winkelversie in `before/`. Behoud de volledige winkel in `web/v6-0/` en de lokale PHP-testomgeving van 6.3 in `qa/`. Kopieer de bestanden uit deze map daar overheen, inclusief de twee aanvullende controles in `qa/`. Voer `python3 build.py`, `node qa/cards.cjs` en `node qa/plus.cjs` uit. Vergelijk met [de controlesommen](release.json).

Publiceer uitsluitend de twee bestanden uit de lijst onder `current` op new.finalvit.com. Voor herstel horen de twee bestanden uit de herstelkopie van 6.3 bij `old`. Controleer vóór terugzetten of de online bestanden nog overeenkomen met `current`. Laat latere wijzigingen intact. Er is geen wijziging aan het portaal, de bestaande webshop of aan bestellingen en voorraad.
