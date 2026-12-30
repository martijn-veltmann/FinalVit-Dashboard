# AGENTS.md — Holomed project instructions

## Read first on every task
Read [docs/HOLOMED-ROADMAP.md](docs/HOLOMED-ROADMAP.md) before planning or changing this repository. It is the canonical strategic roadmap and contains current scope, phase gates, work-package IDs, acceptance criteria, deployment evidence and next actions. Read README.md and relevant source/tests for implementation details. Verify current main, active PRs and reported live status; do not assume a proposed or merged change is deployed.

For assortment/product work, also read [the assortment roadmap](docs/HOLOMED-ASSORTMENT-ROADMAP.md), its [research evidence](docs/HOLOMED-ASSORTMENT-RESEARCH.md) and [field matrix](docs/HOLOMED-ASSORTMENT-FIELD-MATRIX.md). Keep proposals, open decisions and future acceptance tests distinct from approved scope and verified implementation. These documents elaborate H02; they do not change the standing priorities or grant live-write permission.

## Non-negotiable business boundaries
- Holomed is the parent organisation and wholesale/B2B business. The portal manages its own processes and central assortment, inventory, customers, orders, finance and channels.
- FinalVit.com is the existing international B2C WooCommerce shop. Aizy's 7 December advice is about FinalVit marketing/SEO/tracking, not the whole Holomed organisation.
- Levertraan.nl is the first independent, AI-developed own webshop; Shopify was abandoned. No Shopify reactivation, assumed WooCommerce migration or unapproved stack choice. Keep storefront separately deployable, integrate with Holomed through explicit contracts.
- Use existing channel IDs holomed, finalvit, levertraan; scope all data and tasks. No fabricated combined totals, revenue, metrics or live connections. Unknown is not zero.
- Mideva stays separate; Buddiq handles customer contact. Holomed's older Exact installation requires discovery, not an assumed Exact Online connector.

## Current priority
Use the Work handover at the top of the roadmap and its latest log for current deployment and verification status. Keep the parallel workstreams visible. A successful report collection is not proof of correct tracking. Read [docs/FINALVIT-TRACKING-AUDIT.md](docs/FINALVIT-TRACKING-AUDIT.md) before changing any tracking code. Preserve the existing MU plugin and Stape settings until the actual browser/server mapping is understood and a controlled, consent-respecting replacement is approved. Follow the binding seven priorities in [the roadmap](docs/HOLOMED-ROADMAP.md#bindende-prioriteiten-vanaf-23-december-2026). On "ga door", identify the highest unfinished priority and take its next actionable step. Finish FinalVit images and Shopping first, then address specific Phase 1B tracking defects. If blocked, record why, continue safe parallel work and resume the higher priority when possible. Only an explicit owner decision changes the standing order. Keep reusable business logic in Holomed. In parallel investigate old-domain migrations read-only and prepare B2B/Levertraan workstreams. Do not activate a production AI agent or automate advertising based on unvalidated metrics. Use the roadmap work-package IDs.

## Cloudflare Code Mode

- For Cloudflare operations use only the official Cloudflare Code Mode MCP server (https://mcp.cloudflare.com/mcp) and its search and execute tools. If unavailable, report the missing connection. Do not silently substitute CLI or direct API requests.
- Search only for needed definitions. Batch related operations in a single concise JavaScript execute call where possible. Keep reads separate from unapproved writes. Return only relevant results and concise error causes. Never output secrets.
- Before any live Cloudflare change (including DNS, Workers and domains), briefly identify the target, proposed change and impact and wait for explicit approval of that scope. Do not repeat an approval already obtained for the same specific change. Verify the result after execution.

## Delivery rules
- Every deployable software release must increment the visible portal version consistently in index.html (sidebar and footer) and portal-view.php (server-rendered pages), record the release in README.md, and verify the version consistency test. Documentation-only changes need not increment it.
- Owner decision, 2026-12-15: the AI may merge its own approved-scope PRs into main after all applicable CI jobs pass, the head SHA and mergeability are verified, and there are no unresolved risks or conflicts. Use the expected head SHA when merging. Do not merge unrelated PRs, bypass failed/pending checks, or treat merge permission as approval for sensitive live changes. Cloud86 production deployment remains a separate owner action unless explicitly arranged otherwise.
- Business and operational report pages must be native wide workspaces in the existing portal shell (not login/setup templates): compact overview cards, multi-column desktop layout, responsive tablet/mobile, collapsed details, theme-aware tables with local scrolling, and real source data only. Keep the approved navigation and per-channel scope. Authentication and account pages may retain their dedicated layout.
- Preserve existing functions, data, authentication, deployment workflow and Dutch/English/German responsive UI. Actiecentrum remains central for AI conversations, decisions and work; no separate AI-chat main menu.
- Reuse proven connections and code. Check actual availability and rights; a ChatGPT connector is not automatically available to a hosting worker. Read-only first; ask for explicit permission before live changes to tracking, redirects, checkout, health content, campaigns/budgets, financial obligations, inventory and other sensitive operations.
- Never commit secrets, raw customer data, live exports or personal information. Private storage outside webroot; protect checkout and order handling, use tests, backup/rollback and least privilege. Do not unnecessarily deploy project docs to the public document root.
- Work on scoped branches/PRs; report what is actually tested vs still pending live verification. Keep roadmap status and next action current when work is completed or the owner approves a direction change. Do not overwrite or silently reinterpret agreed decisions; escalate actual conflicts.
- Documentation is context and direction, not blanket permission to execute all tasks. Follow the user's current instruction. Prefer concise, concrete Dutch and one step at a time for manual operations.

When resuming: read the roadmap, identify the next approved work package, check what already exists and continue without restarting completed work.
