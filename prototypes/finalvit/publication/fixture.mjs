// Explicit, disposable test data. No database or portal integration in this provider.
import { digest, languages } from './reader.mjs';

export const scope = {
  organizationId:'lab-org', channel:'finalvit', accountId:'lab-account', market:'NL'
};
export const scenarios = ['normal','last','empty','missing','stale','limited','revoked','offline'];
const specs = [
  ['single','product-a', 'piece', 7],
  ['double','product-b', 'pair', 8],
  ['flavour-a','product-c', 'piece', 4],
  ['flavour-b','product-c', 'piece', 0],
  ['flavour-c','product-c', 'piece', 2]
];

export function fixtures(presentation) {
  return specs.map(([unitId,productId,pack], i) => {
    const group = 'group-' + i;
    const mock = {
      parent: i < 2 ? group : 'family', group,
      refs:{ nl: 'nl-' + i, en: 'en-' + i },
      title:{ nl: 'Proefartikel ' + productId, en: 'Test item ' + productId },
      media:{ nl:'test.webp', en:'test.webp' }, priceMinor:100
    };
    return {
      productId, unitId, ...mock, ...presentation?.[i],
      package:pack, stockUnit:i === 1 ? null : 'stock-' + unitId,
      variantAttributes: i < 2 ? {} : { flavour:unitId },
      bundleType: i === 1 ? 'virtual' : 'simple',
      components: i === 1 ? [{ unitId:'single', quantity:2 }] : []
    };
  });
}

// Each scenario is a separate, read-only stream. Rotate the test observations each minute.
export function publication(mapping, scenario = 'normal', now = Date.now(), revision = Math.floor(now / 60000)) {
  const iso = millis => new Date(millis).toISOString();
  const result = {};
  for (const locale of languages) {
    const rows = mapping.map((link, i) => {
      const { group, parent, refs, title, media, ...shared } = link;
      const expired = scenario === 'stale' && !i;
      return {
        ...shared, reference:refs[locale], localizedContent:{ locale, title:title[locale] },
        media:[media[locale]], salesUnit:'piece', currency:'EUR', taxClass:'lab-tax',
        observedAt:iso(now - 30000), validUntil:iso(now + (expired ? -1 : 90000)),
        availability:scenario === 'missing' && !i ? null : {
          basis:'available-after-reservations', source:'lab-proof',
          quantity:!i && scenario === 'last' ? 1 : !i && scenario === 'empty' ? 0 : specs[i][3]
        }
      };
    }).filter((_,i) => scenario !== 'limited' || (i !== 1 && i !== 4));
    result[locale] = {
      rows,
      manifest:{
        ...scope, locale, schemaVersion:1, publicationId:'lab-' + locale + '-' + revision,
        revision, publishedAt:iso(now), expiresAt:iso(now + 120000),
        status:scenario === 'revoked' ? 'withdrawn' : 'released',
        rowCount:rows.length, digest:digest(rows)
      }
    };
  }
  return result;
}

export function endpoint(data, path, requestScope) {
  const current = data?.[requestScope.locale];
  if (!current || Object.entries(scope).some(([k,v]) => requestScope[k] !== v)) return;
  const { manifest:m, rows } = current;
  if (path === '/v1/publications/current') return m;
  const base = '/v1/publications/' + m.revision + '/items';
  const cursorAt = offset => m.publicationId + '-' + offset;
  for (let offset = 0; offset < Math.max(rows.length, 1); offset += 2) {
    const cursor = offset ? cursorAt(offset) : null;
    if (path !== base + (cursor ? '?cursor=' + cursor : '')) continue;
    return {
      ...scope, locale:m.locale, schemaVersion:1, revision:m.revision,
      publicationId:m.publicationId, cursor, items:rows.slice(offset, offset + 2),
      nextCursor:offset + 2 < rows.length ? cursorAt(offset + 2) : null
    };
  }
}
