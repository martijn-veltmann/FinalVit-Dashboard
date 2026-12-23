# AS-01 · Veiligheidswijziging bij WooCommerce-herimport

**23 december 2026 · H02 · concept-PR, niet vrijgeven zonder MariaDB- en migratietests.**

## Bestaand probleem

In `fv_cat_commit()` deactiveerde de bestaande import alle records in `fv_catalog_master`, `fv_catalog_units` en `fv_catalog_records` vóór het opbouwen van de nieuwe volledige Woo-resultaten. Dit is correct voor een brongebonden Woo-projectie, maar zou een onafhankelijk Holomed-concept zonder Woo-record deactiveren.

## Deze beperkte codewijziging

- Master- en unit-deactivatie wordt beperkt tot identiteiten die *al* een Woo-bronrecord in `fv_catalog_records` hebben.
- Deactiveren van `fv_catalog_records` zelf blijft bestaan: een volledige, gecommitteerde bronaanlevering vervangt de bronaanwezigheid.
- Een native product **zonder** Woo-bronrecord blijft bij een Woo-herimport actief.
- Er wordt **nog geen** native product aangemaakt, geen nieuw schema uitgegeven en niets gepubliceerd.

## Bewijs en grenzen

**Niet bewezen:** werkelijke migratie, onafhankelijke native creatie, samengevoegde native/Woo-identiteit, gelijktijdige edits en compatibele rollback. Een native product dat later bewust met een Woo-record gekoppeld wordt, is door deze voorlopige bronrecord-filter alleen niet duurzaam beschermd; daarvoor blijft een expliciet gescopeerde eigenaars-/bronlaag noodzakelijk.

**Vereiste testmatrix vóór merge/release:**
1. Bestaande volledige Woo-import: dezelfde actieve en afwezige masters/units/records als eerder.
2. Native-only master en twee units zonder Woo-record: onveranderd actief, met ongewijzigde inhoud.
3. Afgebroken Woo-import: transacties en eerder bewaarde data intact.
4. Woo-bronobject vervalt in een volledig en bewezen snapshot: alleen brongebonden status wijzigen, historisch record bewaren.
5. Native master krijgt een Woo-link: import mag centrale identiteit en goedgekeurde wijzigingen nooit wissen.
6. Rollback met een geaccepteerde wijziging ná het oorspronkelijke migratiecheckpoint.

De eerste vier zijn voor deze beperkte wijziging; 5 en 6 blijven harde **AS-01 releasegates**. Zonder hun oplossing mag niemand deze patch als volledig werkend native productbeheer presenteren.

**Releasebeleid:** deze branch is nog geen afzonderlijke portalrelease en krijgt pas bij bundeling met de definitieve AS-01-functionaliteit en geslaagde tests een passend, in alle bestanden consistent versienummer conform AGENTS.md. Live data, Cloud86 en issue #56/B10 blijven onaangeroerd.
