# FinalVit 6.3.2 · Rustiger contrast

Deze versie voor #70 bouwt voort op [6.3.1](../finalvit-6.3.1/). De pagina heeft een warme achtergrond (#f8f7f1). Een dunne rand (#e1e2d9) en een zachte schaduw groeperen het product op wit. De lijn onder de foto en de cirkel om het hartje zijn weg. De ronde groene plus en de bestaande keuze tussen direct toevoegen en een variant kiezen blijven behouden. De productblokken van Holomed krijgen dezelfde stijl. In de zoekresultaten, favorieten en artikelkeuze zijn de randen lichter.

Alleen de gedeelde opmaak en het versienummer in de footer van new.finalvit.com zijn gewijzigd. Er zijn geen wijzigingen aan de beheeromgeving, brondata, bestelverwerking of de bestaande webshop.

## Controle

- Lokaal verwijzen alle 574 winkeladressen naar beide gedeelde bestanden. De controle van de interne links gaf geen fouten. De proef omvatte 1.980 weergaven van kaarten, met herhalingen, op 14 schermbreedtes van 320 tot 1920 pixels.
- In Chromium en WebKit zijn in beide talen de achtergrond, kaarten, favorieten, smaakkeuze, directe toevoeging en de artikelkeuze in de kassa getest. Concept, publicatie en herstel van Holomed-blokken zijn uitsluitend in de lokale testomgeving gecontroleerd.
- Online gecontroleerd op 390 en 1280 pixels in beide talen op de homepage en de Green Pasture-pagina. De vijf kaarten van de homepage en dertien merkkaarten hebben het goedgekeurde contrast. De plus voegde één artikel toe met een subtotaal van € 44,50. Verwijderen werkte ook. Er is geen bestelling geplaatst.
- Na publicatie zijn de twee bestanden byte voor byte vergeleken met de geteste versie. De tijdelijke upload is verwijderd.

## Bouwen en herstellen

Werk in een aparte kopie van de testomgeving van 6.3.1. Kopieer de gecontroleerde layout.css en layout.js uit die versie naar `before/`. Behoud de volledige winkel in `web/`, de oorspronkelijke winkelbestanden in `live/` voor de controle van de routes en de bestaande lokale PHP-testomgeving in `qa/`. Kopieer de bestanden uit deze map eroverheen. Voer `python3 build.py` uit en vergelijk de gegenereerde winkelbestanden met de controlesommen in [release.json](release.json).

Gebruik `node qa/cards.cjs`, `node qa/plus.cjs`, `node qa/paper.cjs` en `node qa/routes.cjs` in de lokale omgeving. De afzonderlijke controle `node public-check.cjs` gebruikt een lege browser met uitsluitend toegang tot de openbare testwinkel op new.finalvit.com.

Publiceer alleen de twee bestanden onder `current` op new.finalvit.com. Controleer vóór terugzetten of de twee online bestanden nog overeenkomen met `current`. Alleen dan is de herstelkopie met de controlesommen onder `old` van toepassing.
