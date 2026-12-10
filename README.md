# Holomed Intelligent Business Management (FinalVit Dashboard)

Private application repository. Initial setup only. No business data or credentials. Deployment remains manual until access protection has been verified.

## v0.6.7 — secure portal login migration

1. Deploy all files together. Keep the existing Plesk password-protected directory active.
2. Visit `/setup.php` while authenticated through Plesk. Default database and user: `finalvit_management`, localhost:3306. Enter the private database password and create the first personal administrator account.
3. Sign in via `/login.php`. Test dashboard, scanner, Roadmap and Google data endpoints. From Mijn account, add staff accounts (temporary password must change) and optionally archive existing management data into MariaDB.
4. Check a logged-out direct request to snapshot.php, price-scan-queue.php, roadmap.php and gsc.php is denied. After installation, the previous REMOTE_USER alone must not grant access. Check that PHP files execute and the private directory is outside every served document root. Only after these checks may Plesk directory protection be removed; recheck all four endpoints without cookies immediately afterward. If any check fails, restore directory protection.
5. Re-add the home-screen icon from Safari after removing the old shortcut. The web manifest and PNG icons are included; confidential data is never cached by a service worker.

Private installation configuration: `private-finalvit-dashboard/management-db.json`. Never commit credentials. New tables: fv_users, fv_sessions, fv_login_limits, fv_data_archive. Existing snapshot, scan queue, Roadmap and Google cache remain the live authoritative sources; archive copies are additive, not a destructive migration. Login stays valid for up to 12 hours or 30 days when explicitly remembered. Administrator manages employee resets; no email-based self-service reset is included. Keep a database backup and administrator recovery procedure with the hosting provider. If the first administrator loses access, use authorized server/database recovery, not an anonymous reset endpoint.

## v0.6.8 — Holomed navigation

- Retains all v0.6.7 authentication, existing data sources, snapshots, price scans, roadmap and widget settings. No database or connector migration.
- Business: Bestellingen, Cijfers & Statistieken (all previous Business views), Finance, Assortiment, Klanten, Voorraad & Logistiek. The order workspace has All orders, Holomed wholesale, FinalVit and Levertraan tabs. New workspaces are clearly marked as not connected; no invented order count.
- Marketing & Markt, Actiecentrum and Instellingen retain existing pages. Future AI conversations belong in Actiecentrum; their structure is not implemented in this release.
- Temporary Holomed text wordmark until the official logo is supplied. Existing login and app icons retained. New navigation/workspace labels support NL/EN/DE; existing detailed reports and authentication pages are still Dutch. Local browser theme and accessibility preferences are initial controls, not a complete dark-mode/accessibility audit.
- Pending FinalVit integrations (GA4, Search Console, Google Ads, Merchant Center, Meta) remain on the existing roadmap. No credentials or live deployment changes.

## v0.6.9 — Settings tabs and administrator accounts

- Settings: Connections (existing sources unchanged), Users, Database & archive. Administrator-only tabs use server-authenticated, CSRF-protected requests; no account or credential is stored in this repository. Existing account/password functionality remains available.
- To add a second administrator: sign in as an existing administrator; Settings → Users → enter name and email; select Administrator, enter a strong temporary password and explicitly confirm full administrator access. Share the password securely. The new administrator must change it at first login. Existing administrator accounts cannot be disabled or reset through the employee-management actions. Duplicate emails are rejected.
- Employee enable/disable/reset behavior and session revocation preserved. Database archiving remains additive. No database schema migration.
- New navigation and form labels support NL/EN/DE; backend feedback and older pages remain Dutch. Deployment remains manual through Cloud86 Pull Now / Deploy Now.

## v0.6.10 — Holomed visual refresh

- Approved navy/teal dashboard style without an emblem. Locally hosted Inter Variable (upstream rsms/inter, source blob 5a8d3e72ad7ffb62af3b146e1b1f54ab5813a212, SIL OFL 1.1; license in assets/fonts/OFL-Inter.txt). No third-party font requests.
- Refreshed sidebar, icons, controls, score cards, AI briefing and chart colors, including dark workspace and mobile styling. Business submenu is also visible on the desktop dashboard. Existing dashboard layout settings, values, navigation destinations and functions are retained.
- Existing login/account branding and app icons remain until the final Holomed logo is supplied. No database or API changes.

## v0.6.11 — Holomed app icons

- Replaced the old FinalVit PNG app icons with the supplied Holomed AI Dashboard artwork (180, 192, 512 px), and a 32 px browser favicon using the supplied triangle emblem. PNGs optimized for size.
- Browser, login/account pages and web app manifest reference versioned icon URLs; app name is Holomed. Existing PWA identity, start URL and scope unchanged. No backend, database, or dashboard layout changes. Existing shortcuts may need to be removed and re-added from Safari or the browser to refresh cached icons.

## v0.6.12 — Holomed sign-in and account appearance

- Shared login, initial setup and account/password screens use the Holomed wordmark (no emblem), navy/teal palette and locally hosted Inter. Responsive split layout; form controls and existing account flows retained. Browser and app icons from v0.6.11 are unchanged.
- Login and installation text now refer to Holomed. No changes to authentication, session, password, database, or connector logic. Existing users and passwords remain valid. Added offline rendering and form markup checks. Live browser appearance still requires a check after manual deployment.

## v0.6.13 — Shared sales-channel navigation

- Orders, statistics, Finance, Customers and every Marketing page have common channel selectors, backed by a shared registry. The existing FinalVit snapshot and specialised reports are only displayed as FinalVit data; statistics start with a channel coverage overview and a known-month reported amount, not a fictional consolidated total. Existing dashboard remains intact and explicitly labelled FinalVit reports.
- Settings: General, Sales channels, Connections, Users, AI & Automation, Database & archive. Connections are scoped to organisation or shop. Existing source statuses are under FinalVit, including outstanding Google and Meta connections. New credentials and AI configuration are not implemented. General preferences remain in the top bar. Admin-only settings remain protected.
- Administrators may add a new shop (name/domain/type); its tab appears throughout the portal. The registry uses atomic, locked private JSON storage in the existing private directory, not the public webroot or browser storage. Built-in channels retained; no deletion or edit of channels yet, no schema migration, no actual shop creation or connection from this form.
- Action Centre stays central. Its overview can filter tasks with an explicit channel_id; unassigned legacy tasks remain under All actions. KPI links reset to the complete action list. Roadmap remains central and is unchanged. Current source data have not been retagged or transferred.
- Existing login, passwords, sales data, integration APIs, source files and price scanner retained. Live orders/customer/finance connections and real consolidation remain future work. New labels support NL/EN/DE; older detailed reports are still Dutch.

- Mobile follow-up: five-item fixed navigation, compact expandable toolbar, responsive score cards and chart geometry, locally scrollable wide tables, and safe-area spacing. Device/browser visual validation remains to be done after deployment. No change to financial calculations.
- Direct links from FinalVit reports select FinalVit scope. Added navigation, report scope, permission, and responsive chart geometry tests. Future Exact integration requires identification of installed version and licensed interfaces; no Exact connection is made in this release.

## v0.6.14 — Central Google OAuth connector

- Settings → Connections → Organisation-wide → Manage Google connection (admin only). Enter the existing internal Workspace web OAuth client ID and secret directly in Holomed; redirect URI is exactly https://mijn.finalvit.com/google-callback.php. Never paste secrets into chat or GitHub. Connect with an account that already has property permissions. The three scopes are webmasters.readonly, analytics.readonly, tagmanager.readonly. No Google Ads, Merchant Center or write scopes.
- Private atomic 0600 file holomed-google-oauth.json in the existing private-finalvit-dashboard directory; no credentials in snapshots, archive, browser storage or status response. Protect and restrict backups of the private directory. OAuth state, PKCE, short-lived callback cookie, one-time consumption and original administrator session verification; the existing Strict session cookie is unchanged. Refresh tokens are used on demand, not on a scheduled background job. Revoke/disconnect is admin-only and clears local mappings; if remote revocation fails, revoke in Google account settings.
- Fetch and test each service's account/property inventory separately, then explicitly assign properties per shop. Lists are bounded and disclose partial results. The same property cannot be assigned twice. GA4 has a 28-day read-only Data API test per assigned property. Existing FinalVit Search Console report uses the assigned OAuth property; its old service-account fallback and cache are preserved. Other shops' complete reports and automatic snapshot ingestion are not implemented. Account discovery is not proof of valid tracking. Credentials/Google APIs and live OAuth callback must be tested on Cloud86 after deployment. Google Admin and Data APIs, Search Console API and Tag Manager API must be enabled in the existing project.

## v0.6.15 — Search Console report repair

- Fixed a JavaScript variable shadowing the shared metric rendering function in the European Google positions report. Added regression checks executing the real report renderer, mocked GET/POST responses, sorting, details, errors and scope guard. Added a direct report link from Google connector settings. Existing Google credentials, OAuth scopes, token storage, mappings and data are unchanged. Live API results must still be verified through the authenticated deployed portal.

## v0.6.16 — Search Console page language filter

- Separate landing-page language filter (all, English, Dutch, unknown), independent from search country. Rows display language and keep each URL and its actual measurements separate. Search Console does not provide query language. Unmapped pages use a clearly labelled URL-language inference.
- Read-only WooCommerce/WPML catalog snapshot captured 2026-12-10: 208 unique published products (102 EN / 106 NL), verified IDs, actual permalinks, titles, brands, visibility and translation group. Current catalog supersedes the older single-language snapshot for GSC product listings, excluding hidden catalog products. Old/unmapped measured URLs remain visible under all brands or unlinked URLs. No changes to WordPress, Google credentials, scopes, or raw GSC metrics. Catalog metadata is a dated snapshot, not yet automatically refreshed. The authenticated GSC GET endpoint delivers it; missing metadata falls back to existing snapshot. Automatic multilingual catalog synchronization remains an open item.

## v0.7.0-rc.1 — Holomed Design System 1.0, integration release candidate

- Implements the approved design review 02 shell: persistent workspace selector, single navigation tree (all existing routes), compact tablet rail and mobile navigation/drawer, page-search dialog, breadcrumb, favourite control, neutral surfaces and consistent spacing. Existing permissions and report endpoints remain in place. Navigation and core UI are multilingual; existing report copy remains mostly Dutch.
- Per-account UI preferences stored in the management database in one additive table `fv_user_preferences`: ordered favourites, dashboard layout, theme, language, contrast, larger text, reduced motion, sidebar collapse and last channel. Session ownership is derived on the server, not from a submitted user ID; strict same-origin JSON writes with validated fields. Browser-only layout can be imported deliberately, to avoid copying another account's settings. Failed preference writes are shown with retry.
- Dashboard summary uses only existing FinalVit snapshot data, with coverage labels; no invented consolidated revenue or live order counts. All previous widgets and their editing remain. Other channels without verified data are clearly labelled.
- Google positions retains raw report/country/page/language measurements, full desktop country matrix and all existing query/refresh operations; compact filter toolbar, KPI strip with CTR, tablet/mobile list, country-specific product detail panel. Orders still need the separate live order connector; no prototype data is copied into production. Other detailed reports receive the shared shell and visual rules; further screen-by-screen review and refinement remain necessary before the final 0.7.0 release.

## v0.7.0-rc.2 — independent read-only order workspace

- Business → Bestellingen: source-neutral canonical order records, paginated historical list, status and source search, responsive mobile/tablet list and separate product detail. Currently one source, FinalVit WooCommerce. All-channel view explicitly reports FinalVit-only coverage; no invented totals for other shops. Order totals are original totals, not net revenue after refunds. No order changes, no payment or fulfilment actions.
- Administrator setup: Instellingen → Koppelingen → Organisatiebreed (or FinalVit) → WooCommerce koppelen; create a dedicated **Read** REST API key for Holomed in FinalVit WooCommerce and enter both credentials directly in the authenticated portal. Configuration is saved only after a read test requesting IDs alone, in a private atomic 0600 file `holomed-woocommerce-finalvit.json` outside the webroot. A failed test preserves any working configuration. Admin-only local disconnect; revoke the actual key in WooCommerce if desired. HTTPS Basic Auth, fixed finalvit.com endpoint, GET requests only, no redirects or query-string credentials. No secrets in status, repository or browser storage.
- Authenticated orders API returns only the fields used for order operations, including name and country, not full addresses, email, phone, IP, order keys, payment identifiers, or raw metadata. All current active portal accounts may read orders. No PII is persisted locally or in the snapshot. The source API performs paging/search; no cutoff date, normal order scope as exposed by WooCommerce (not a deleted-order archive). Custom statuses remain visible as source labels. Live connection needs a real read key and deployment test; no credentials have been created or changed on WooCommerce.
- Migration strategy: retain the canonical channel/source/order identity and adapter boundary. Next phase adds the native Holomed order database and resumable historical + incremental synchronization with reconciliation, then native shop intake and stock/fulfilment/payment integrations. This release intentionally does not copy or migrate the order database or switch the source of truth.

## v0.7.0-rc.3 — WooCommerce form security compatibility

- Fixes a conflict between `Referrer-Policy: no-referrer` and the existing CSRF/Origin verification for native HTML form submissions. The WooCommerce form now uses the shared `same-origin` policy; external links keep their noreferrer protection. CSRF token, same-origin check, admin authorization, HTTPS, read-only adapter and private credential storage are unchanged. Added PHP rejection/acceptance tests and Chrome native form Origin regression. More specific form/authentication/redirect errors without exposing credentials. Live WooCommerce authorization still requires the user's existing read key and a post-deployment retry.

## v0.7.0-rc.4 — Order workspace insights and cache

- Retains customer names; country flag directly after order reference uses billing country where available. Optional columns stored per account; channel hidden by default. Quickview expands ordered products with allowlisted HTTPS FinalVit product thumbnails. Full details and authenticated WooCommerce order-admin link remain available, including existing invoice/packing-slip controls in WooCommerce. No write permission is requested, and no new documents or invoice numbers are created.
- Private server-side read-through cache (18 recently requested list selections, reusable for 24 hours, pruned on writes; not yet a full permanent order archive). Cached names and normalized fields are accessible only to authenticated portal users; files outside web root, 0600, atomic writes, no raw email/metadata in cached responses, cache generation bound to current connector credentials. Cache remains visible during live refresh or failure. Connection replacement/disconnection invalidates and purges the cache. First access to an uncached selection still requires WooCommerce. No browser persistent PII storage.
- Today uses Europe/Amsterdam order-creation date, paid processing/completed orders, original gross order totals incl tax/shipping before partial refunds, currencies displayed separately, not net accounting revenue. Count means qualifying paid orders. Date boundaries are UTC/DST aware. Unknown or incomplete measurements are not zero.
- WooCommerce attribution: source type, source, medium and short campaign label only, unknown stays unknown; not a cross-channel attribution model. Customer type derives from earlier qualifying purchases sharing account or billing email, including guests; historical records fetched in bounded pages while the order view is open. Raw email and account IDs are not persisted; temporary HMAC identities used only while building; completed index holds order IDs and labels. Missing/unfinished or expired history is labelled unknown. A new order absent from current index triggers history refresh on manual refresh. No identity matching by name. This is a read-only analytics cache, not the future native order database.

## v0.7.0-rc.5 — Order accordion and WooCommerce collection fields

- Whole order row expands/collapses the quickview, including the reference, country, customer, status and amount. Subtle 90 ms hover, open-row shading, keyboard accessible primary button and separate full-detail action inside the accordion. Equivalent touch behavior on mobile/tablet. Order numbers and names remain visible.
- Fixes missing products: WooCommerce requires the parent collection fields `line_items`, `shipping_lines`, and `refunds` in the order detail field selection. Individual nested field names alone cause the order controller to omit these collections. The adapter now explicitly requests parents, still whitelists normalized outputs and rejects a missing line_items collection rather than pretending the order is empty. Verified the corrected field query against the real FinalVit order shown in the bug report via a read-only request; one item and its product image were returned. No live order records or customer data added to code or tests. No changes to credentials or WooCommerce data.
