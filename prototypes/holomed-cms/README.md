# Holomed · Pagina-editor voor proef 5.4

De editor beheert één tweetalig paginapaar in de afgeschermde testwinkel. Het portaal toont `/proef-54/websites.php`. De winkel toont `/v5-4/nl/over-ons/` en `/v5-4/about-us/`. Elke pagina bevat een H1, SEO-titel, beschrijving en 1–36 blokken met tekst, citaat, knop, afbeelding, profiel of product.

## Lokaal bouwen en testen

Gebruik PHP CLI 8.3, Node.js 22 en npm. Voer vanuit deze map de volgende opdrachten uit. De tijdelijke werkmap houdt de bundel en afhankelijkheden buiten de bronmap.

```sh
php Cms.test.php
src="$PWD"
out="$(mktemp -d)"
cp package.json package-lock.json "$out/"
(cd "$out" && npm ci --ignore-scripts --no-audit --no-fund && node "$src/compile.cjs")
```

De PHP-test gebruikt synthetische gegevens en een eigen tijdelijke map. Verwacht 84 geslaagde controles. `compile.cjs` bundelt Tiptap uit `rich.js` met esbuild en maakt `rich-bundle.js` en `NOTICES.txt` in de werkmap. Lever beide mee aan het portaal.

De volledige proefomgeving valt buiten Git. De aparte bouwscripts, winkelcode, mediabestanden, catalogus, toegangsconfiguratie en gegenereerde releases zijn nodig voor een integratieproef. Bewaar ook `node_modules`, de bundel, licentie-uitvoer en de bewaarde CMS-inhoud buiten Git. Publiceer nooit de bronmap of testbestanden.

## Aansluiting van de proefmappen

1. **Gedeelde basis.** Genereer een vertrouwde `content.php` die een array met `pages.nl`, `pages.en`, `library.images`, `library.products` en `library.paths` (bestaande winkelroutes als sleutels met waarde `true`) teruggeeft. Gebruik stabiele beeld-ID’s en productgroepen met taalpaden. Controleer naam, prijs in centen en beoordelingsstatus tegen de testcatalogus. Lever identieke exemplaren van dit bestand, `CmsStore.php` en `blocks.js` en `blocks.css` aan beide mappen.
2. **Portaal.** Voeg `websites.php`, `cms.php`, `editor.js`, `editor.css`, `rich.css` en de twee bouwresultaten toe aan de afgeschermde assortimentsproef met huisstijl en `portal.php`. Maak voor 5.4 een eigen kopie van de portaaladapter uit `../holomed-shipping`. Stel in `portalPost53` beide groottetoetsen in op 131072 bytes, de leesgrens op 131073 en de JSON-diepte op 32. Behoud de controle op HTTPS, host, documentroot en bestaande beheerderssessie via `portal-auth.php`. Vereis voor iedere JSON-POST dezelfde oorsprong, geen querystring en een overeenkomende CSRF-cookie en `X-Holomed-CSRF`.
3. **Opslag.** Genereer alleen voor het portaal `settings.php` met `host` (portaalhost), `store` (winkelhost en versiepad zonder protocol of afsluitende slash), `proof` (SHA-256 van de bijbehorende `zones.php`) en `directory` (naam van de gedeelde privémap). Beide webroots moeten dezelfde bovenliggende map hebben. Reserveer aparte opslag per proefversie. Plaats de privémap naast de webroots, zonder symlinks, met modus 0700 en dezelfde PHP-eigenaar. Beide toepassingen nemen een exclusief `flock` op `guard` tijdens toegang. Het portaal schrijft `cms.json` via een tijdelijk bestand en een atomaire hernoeming.
4. **Winkel.** Voeg `storefront.php` toe. Roep na winkelauthenticatie binnen het bestaande slot bij `act=store` de functie `cmsForShop54($dir, $catalog)` aan. Geef het resultaat door als `cms`, naast de beschikbaarheidsvlaggen per groep. Laad de blokrenderer vóór de winkelcode en gebruik `FVBlocks.render(page, env)` met `lang`, `library`, `asset`, `base` en `flags` op de twee routes. Neem titel en beschrijving over in de paginametadata. Houd de proef op `noindex` en buiten gedeelde caches.

## Concept, vrijgave en controle

`POST cms.php` met `{"op":"read"}` levert `state` en `library`. Gebruik voor iedere wijziging de laatst ontvangen `version`. Bij HTTP 409 blijft de opgeslagen toestand intact. Bewaar lokale tekst en controleer de fout vóór een nieuwe poging.

- `save` bewaart `pages` met beide talen als één concept. `discard` verwijdert het concept.
- `publish` controleert beide talen en publiceert samen. De server accepteert gestructureerde Tiptap-inhoud, interne paden en bekende verwijzingen. Vereiste tekst en alternatieve beeldtekst moeten ingevuld zijn. Producten in beoordeling blokkeren publicatie.
- `undo` herstelt één vorige publicatie of de basis, uitsluitend zonder open concept. Iedere wijziging verhoogt `version`. Alleen vrijgave en herstel verhogen `revision`. De laatste 30 acties vormen een logboek.

De winkel ontvangt na herladen de actieve pagina’s of de basis en alleen de gebruikte bibliotheekitems. Controleer in de geïsoleerde proef dat een concept onzichtbaar blijft, een verouderde versie wordt geweigerd, beide talen tegelijk veranderen en herstel werkt. Test op mobiel en desktop ook taalwisseling, beelden, interne links, titel, beschrijving, canonical en hreflang. Voer in de afzonderlijke proefomgeving `node check/api-cms.mjs` met PHP-WASM en `node check/page54.cjs` met Playwright uit. Beide gebruiken standaard lokale proefgegevens.
