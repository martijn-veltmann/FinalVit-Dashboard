# FinalVit Dashboard

Private application repository. Initial setup only. No business data or credentials. Deployment remains manual until access protection has been verified.

## v0.6.7 — secure portal login migration

1. Deploy all files together. Keep the existing Plesk password-protected directory active.
2. Visit `/setup.php` while authenticated through Plesk. Default database and user: `finalvit_management`, localhost:3306. Enter the private database password and create the first personal administrator account.
3. Sign in via `/login.php`. Test dashboard, scanner, Roadmap and Google data endpoints. From Mijn account, add staff accounts (temporary password must change) and optionally archive existing management data into MariaDB.
4. Check a logged-out direct request to snapshot.php, price-scan-queue.php, roadmap.php and gsc.php is denied. After installation, the previous REMOTE_USER alone must not grant access. Check that PHP files execute and the private directory is outside every served document root. Only after these checks may Plesk directory protection be removed; recheck all four endpoints without cookies immediately afterward. If any check fails, restore directory protection.
5. Re-add the home-screen icon from Safari after removing the old shortcut. The web manifest and PNG icons are included; confidential data is never cached by a service worker.

Private installation configuration: `private-finalvit-dashboard/management-db.json`. Never commit credentials. New tables: fv_users, fv_sessions, fv_login_limits, fv_data_archive. Existing snapshot, scan queue, Roadmap and Google cache remain the live authoritative sources; archive copies are additive, not a destructive migration. Login stays valid for up to 12 hours or 30 days when explicitly remembered. Administrator manages employee resets; no email-based self-service reset is included. Keep a database backup and administrator recovery procedure with the hosting provider. If the first administrator loses access, use authorized server/database recovery, not an anonymous reset endpoint.
