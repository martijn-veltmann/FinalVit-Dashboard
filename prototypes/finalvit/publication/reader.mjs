// Isolated #70 reader. A publication is a display snapshot, never a reservation.
import { createHash } from 'node:crypto';
import { isDeepStrictEqual as same } from 'node:util';

export const languages = ['nl', 'en'];
export const digest = rows => createHash('sha256').update(JSON.stringify(rows)).digest('hex');
const id = value => typeof value === 'string' && /^[a-zA-Z0-9][a-zA-Z0-9_.-]{0,95}$/.test(value);
const amount = n => Number.isSafeInteger(n) && n >= 0 && n <= 1_000_000;
const time = s => typeof s === 'string' && /^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d\.\d{3}Z$/.test(s)
  && Number.isFinite(Date.parse(s)) && new Date(s).toISOString() === s ? Date.parse(s) : NaN;
const valid = (ok, code) => { if (!ok) throw new Error(code); };
const envelope = (m, scope) => Object.entries(scope).every(([k,v]) => m[k] === v);

function manifest(m, scope, now) {
  valid(m.schemaVersion === 1 && envelope(m, scope), 'scope');
  valid(m.status === 'released' && id(m.publicationId) && Number.isSafeInteger(m.revision)
    && m.revision > 0, 'release');
  valid(time(m.publishedAt) <= now && now < time(m.expiresAt), 'expired');
  valid(Number.isInteger(m.rowCount) && m.rowCount >= 0 && m.rowCount <= 5000
    && typeof m.digest === 'string' && /^[a-f0-9]{64}$/.test(m.digest), 'manifest');
}

async function pages(get, m, scope) {
  const rows = [], seen = new Set();
  let cursor = null;
  do {
    valid(!seen.has(cursor) && seen.size < 100, 'cursor');
    seen.add(cursor);
    const page = await get('/v1/publications/' + m.revision + '/items' +
      (cursor === null ? '' : '?cursor=' + encodeURIComponent(cursor)), scope);
    valid(envelope(page, scope) && page.publicationId === m.publicationId
      && page.schemaVersion === 1 && page.revision === m.revision && page.cursor === cursor
      && Array.isArray(page.items) && page.items.length <= 500, 'page');
    cursor = page.nextCursor;
    valid(cursor === null || (id(cursor) && page.items.length), 'cursor');
    rows.push(...page.items);
    valid(rows.length <= m.rowCount, 'count');
  } while (cursor !== null);
  valid(rows.length === m.rowCount && digest(rows) === m.digest, 'integrity');
  return rows;
}

function indexRows(rows, locale, mapping) {
  const byUnit = new Map(), stocks = new Set(), groups = new Set(), names = new Map();
  for (const r of rows) {
    const link = mapping.get(r.unitId);
    valid(link && link.productId === r.productId && link.stockUnit === r.stockUnit
      && link.bundleType === r.bundleType && same(link.components, r.components)
      && same(link.variantAttributes, r.variantAttributes) && link.refs[locale] === r.reference
      && id(r.reference) && id(link.group) && id(link.parent) && id(r.unitId) && id(r.productId)
      && !groups.has(link.group) && !byUnit.has(r.unitId), 'binding');
    valid(r.salesUnit === 'piece' && r.package === link.package && r.currency === 'EUR'
      && amount(r.priceMinor) && id(r.taxClass) && r.localizedContent?.locale === locale
      && typeof r.localizedContent.title === 'string' && r.localizedContent.title.trim()
      && r.localizedContent.title.length <= 200 && Array.isArray(r.media)
      && r.media.length === 1 && r.media[0] === link.media[locale], 'fields');
    valid(!names.has(link.parent) || names.get(link.parent) === r.localizedContent.title, 'title');
    names.set(link.parent, r.localizedContent.title);
    if (r.bundleType === 'virtual') {
      valid(r.stockUnit === null && r.components.length > 0, 'bundle');
    } else {
      valid(['simple','prepacked'].includes(r.bundleType) && !r.components.length
        && id(r.stockUnit) && !stocks.has(r.stockUnit), 'stock-unit');
      stocks.add(r.stockUnit);
    }
    byUnit.set(r.unitId, r);
    groups.add(link.group);
  }
  return byUnit;
}

// Only explicit channel availability after reservations counts. No local stock ledger.
function evidence(r, now, released) {
  const observed = time(r.observedAt), until = time(r.validUntil);
  if (r.availability?.basis !== 'available-after-reservations' || !id(r.availability.source)
    || !amount(r.availability.quantity) || !(observed <= released && observed < until)) {
    return { state: 'unknown', quantity: null };
  }
  if (until <= now) return { state: 'stale', quantity: null };
  const quantity = r.availability.quantity;
  return { state: quantity ? 'available' : 'sold-out', quantity, until };
}

function resolveStock(row, rows, now, publishedAt) {
  const own = evidence(row, now, publishedAt);
  if (row.bundleType !== 'virtual') return own;
  const seen = new Set(), limits = [own];
  for (const { unitId, quantity } of row.components) {
    const part = rows.get(unitId);
    valid(part && part.bundleType !== 'virtual' && !seen.has(unitId)
      && amount(quantity) && quantity > 0, 'component');
    seen.add(unitId);
    const limit = evidence(part, now, publishedAt);
    if (limit.quantity !== null) limit.quantity = Math.floor(limit.quantity / quantity);
    limits.push(limit);
  }
  const blocked = limits.find(x => x.quantity === null);
  if (blocked) return blocked;
  const quantity = Math.min(...limits.map(x => x.quantity));
  return { state: quantity ? 'available' : 'sold-out', quantity, until: Math.min(...limits.map(x => x.until)) };
}

function common(row) {
  const { localizedContent, media, reference, ...shared } = row;
  return shared;
}

export function createReader({ scope, mapping, get, checkpoint, clock = Date.now }) {
  valid(scope.channel === 'finalvit' && [scope.organizationId, scope.accountId, scope.market].every(id), 'scope');
  const links = new Map(mapping.map(x => [x.unitId, x]));
  valid(links.size === mapping.length, 'duplicate');
  for (const lang of languages) {
    valid(new Set(mapping.map(x => x.refs[lang])).size === mapping.length, 'reference');
  }
  let accepted, inFlight, retiredThrough = 0;
  async function refresh() {
    const scopes = languages.map(locale => ({ ...scope, locale }));
    const current = async s => {
      const m = await get('/v1/publications/current', s);
      if (m.schemaVersion === 1 && envelope(m,s) && m.status === 'withdrawn' && Number.isSafeInteger(m.revision)) {
        retiredThrough = Math.max(retiredThrough,m.revision);
        if (m.revision > 0) checkpoint?.retire(m.revision);
      }
      manifest(m, s, clock());
      return m;
    };
    const manifests = async () => {
      // Process withdrawals from either language even when its peer is unavailable.
      const results = await Promise.allSettled(scopes.map(current));
      const failed = results.find(r => r.status === 'rejected');
      if (failed) throw failed.reason;
      return results.map(r => r.value);
    };
    const pair = await manifests();
    const [a,b] = pair;
    valid(a.publicationId !== b.publicationId && a.revision === b.revision && a.publishedAt === b.publishedAt && a.rowCount === b.rowCount, 'version');
    valid(a.revision > retiredThrough, 'withdrawn');
    valid(!accepted || a.revision > accepted[0].revision || same(pair, accepted), 'replay');
    const data = await Promise.all(scopes.map((s,i) => pages(get, pair[i], s)));
    const [nl,en] = data.map((rows,i) => indexRows(rows, languages[i], links));
    valid(same(pair, await manifests()), 'changed');
    const now = clock();
    pair.forEach((m,i) => manifest(m, scopes[i], now));
    const items = [];
    let expires = Math.min(...pair.map(m => time(m.expiresAt)));
    for (const [unitId, row] of nl) {
      const other = en.get(unitId);
      valid(other && same(common(row), common(other)), 'translation');
      const link = links.get(unitId);
      const stock = resolveStock(row, nl, now, time(a.publishedAt));
      if (stock.until) expires = Math.min(expires, stock.until);
      items.push({
        group: link.group, parent: link.parent, priceMinor: row.priceMinor,
        title: { nl: row.localizedContent.title, en: other.localizedContent.title },
        quantity: stock.quantity, state: stock.state, sharedPack: row.bundleType === 'virtual'
      });
    }
    // Keep only the high-water mark. Failed reads never fall back to older data.
    checkpoint?.accept(a.revision,digest(pair));
    valid(clock() < expires, 'expired');
    accepted = pair;
    return { revision: a.revision, expires, items };
  }
  return () => inFlight ??= refresh().finally(() => { inFlight = undefined; });
}
