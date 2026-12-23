# AS-01 · Externe bronreferenties — geïsoleerd contract

**23 december 2026 · H02 · niet aangesloten runtime-bouwsteen.**

## Aanleiding

De bestaande FinalVit-bronprojectie gebruikt WooCommerce-integer-IDs. Een multifunctioneel Holomed-assortiment moet dezelfde externe ID in verschillende organisaties, connectoraccounts en objecttypen kunnen onderscheiden. Een SKU of EAN bewijst geen unieke identiteit en mag geen automatische samenvoeging starten.

## Gegevenscontract

`portal-catalog-source-refs.php` introduceert een additieve, nog **niet automatisch aangeroepen** MariaDB-tabel `fv_catalog_external_refs`. De samengestelde sleutel is:

`organization_id + connector + account_id + object_type + external_id`.

- `external_id` is een op geldige UTF-8 gecontroleerde, **byte-exacte** string in een `VARBINARY(191)`-sleutel. Hoofdletters, voorloopnullen en zelfs afsluitende spaties blijven onderscheiden, zonder afhankelijkheid van databasecollaties.
- `internal_kind` is `master` of `unit`; `internal_id` is een stabiele Holomed-identiteit.
- Bestaande koppelingen zijn idempotent opnieuw vast te leggen en behouden eerste waarneming. Een verzoek om dezelfde bronidentiteit stilzwijgend naar een ánder Holomed-artikel te verplaatsen geeft `source_ref_conflict`.
- De functie voert geen online bronactie uit, leest geen klantgegevens, koppelt niet op SKU/GTIN en maakt geen nieuwe interne producten aan.
- Organisatie-/rechtencontrole is expliciet de verantwoordelijkheid van een toekomstige geauthenticeerde aanroeper; **dit contract mag niet rechtstreeks als publieke API worden ontsloten**.
- De functies werken transactioneel en gebruiken een unieke databasesleutel ter bescherming tegen gelijktijdige dubbele links.

## Synthetische MariaDB-proeven

`.github/tests/catalog-source-refs-integration.php`, uitgevoerd via de bestaande `auth-smoke.php`, controleert gescheiden organisaties, Woo-/Amazon-connectoren, verschillende accounts, `product` versus `variation`, behoud van voorloopnullen/hoofdletters/afsluitende spaties, idempotentie, conflicten zonder overschrijving en afwijzen van ongeldige scopes.

## Niet afgeleid of vrijgegeven

Dit is **nog geen migratie van bestaande Woo-records** en biedt geen werkend marketplace-verbindingsscherm, geen source-snapshotbeheer, geen rechtenmodel per organisatie, geen Woo- of Amazon-write, geen automatische productsamenvoeging, geen terugvalbewijs en geen productie-gecontroleerde schaal. De bestaande `fv_catalog_records` blijven voorlopig leidend voor de huidige WooCommerce-import; fysieke omzetting naar een nieuwe structuur vereist een afzonderlijke geteste compatibiliteitsmigratie.

De onafhankelijke bouwsteen wordt pas geïntegreerd wanneer AS-01 eigenaarschap, historiek, multi-account-importscopes en rollbacktest aantoonbaar zijn afgesloten. #56/B10 blijft geparkeerd, zeven hoofdprioriteiten blijven ongewijzigd.
