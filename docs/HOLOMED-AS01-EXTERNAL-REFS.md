# AS-01 · Externe bronreferenties

**H02 · 30 december 2026 · [PR #63](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/63) · geïsoleerde proef**

De huidige FinalVit-import gebruikt numerieke WooCommerce-ID’s. Twee winkels kunnen hetzelfde nummer aan verschillende artikelen toekennen. Daarom bewaart `portal-catalog-source-refs.php` in `fv_catalog_external_refs` één koppeling per combinatie van organisatie, connector, account, objecttype en externe ID. Het portaal en de import roepen deze functies nog nergens aan.

## Identiteit en organisatie

- De externe ID is een geldige UTF-8-tekenreeks van maximaal 191 bytes. `VARBINARY(191)` bewaart hoofdletters, voorloopnullen en afsluitende spaties exact. Lege ID’s, uitsluitend witruimte en ASCII-stuurtekens worden geweigerd.
- Iedere verwijzing wijst naar één bestaande master of verkoopbare unit. De aanvullende tabel `fv_catalog_master_organizations` koppelt in deze proef één bestaande master aan één expliciet vastgelegde organisatie. Een verwijzing naar `fv_catalog_master.id` bewaakt het bestaan van de master. Een unit volgt de organisatie van haar master via `fv_catalog_units.product_id`.
- De tabellen starten leeg. Er is geen standaardorganisatie of automatische toewijzing op basis van WooCommerce, SKU, EAN of bronhouder. Alleen de synthetische proef vult de organisatietabel. De inrichting en goedkeuring van werkelijke toewijzingen blijven open.
- Bij koppelen vergrendelt de functie de doelrelatie. Een ontbrekend doel, een onbekende organisatie of een doel van een andere organisatie geeft `source_ref_target`. Bij opzoeken geeft een werkelijk ontbrekende koppeling `null`. Een bestaande koppeling waarvan de unit is verdwenen of de organisatie is veranderd geeft een fout, zodat de aanroeper geen vervangend product maakt.
- Een toekomstige aanroeper moet de rechten van de gebruiker voor organisatie en bronaccount vooraf controleren, ook bij lezen. Deze functies vormen geen publieke API. Een geldige identiteit zegt niets over verkoopbaarheid, voorraad of publicatietoestemming.

## Transacties en herhaling

Roep `fv_cat_schema()` en daarna `fv_source_ref_schema()` aan buiten de importtransactie. De laatste weigert een actieve transactie vanwege het risico op een impliciete commit door MariaDB. Gebruik de bestaande PDO-configuratie met uitzonderingen bij databasefouten.

`fv_source_ref_bind()` start zelfstandig een transactie of gebruikt binnen een bestaande transactie een eigen savepoint. De aanroeper behoudt de beslissing over de volledige import. Bij een conflict moet de import stoppen en de aanroeper het geheel terugdraaien. Controleer na een databasefout of de transactie nog actief is. Een deadlock kan de hele transactie beëindigen.

Alleen een dubbele sleutel leidt tot een controle op herhaling. Dezelfde identiteit behoudt de eerste waarneming en de laatste waarneming kan niet teruglopen. Een afwijkend doel of doeltype geeft `source_ref_conflict` zonder de bestaande verwijzing te overschrijven.

## Bewijs en grenzen

De MariaDB-proef in `.github/tests/catalog-source-refs-integration.php` draait via `auth-smoke.php`. Ze toetst gescheiden organisaties, accounts, connectoren en objecttypen, exacte ID’s, ongeldige invoer, ontbrekende doelen, organisatiewijziging, conflict, herhaling en terugdraaien binnen een grotere transactie. Controleer de testuitslag op de actuele PR-commit. Dit betreft synthetische gegevens en één databaseverbinding.

De bescherming van native concepten bij Woo-herimport is apart in [PR #60](https://github.com/martijn-veltmann/FinalVit-Dashboard/pull/60) in ontwikkeling. Vóór integratie moet voor eenvoudige Woo-producten de relatie tussen één externe ID en zowel de master als haar unit expliciet zijn vastgelegd. De huidige `fv_catalog_records` blijven intact. Er is nog geen migratie, volledige import per bronaccount, proef met gelijktijdige verbindingen, gecontroleerde eigenaarsoverdracht of herstelbewijs met tussentijdse wijzigingen. Geen externe writes, release of Cloud86-uitrol. De zeven projectprioriteiten en de parkeerstatus van #56/B10 blijven gelden.
