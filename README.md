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
