/* FinalVit. Read-only rate simulation for the EUR/kg snapshot in bron.json.
 * One quote represents one package of shippable goods. No checkout or I/O.
 * Nonempty quote.issues blocks a recommendation, even if a legacy amount
 * is available for comparison. inspect() also reports structural warnings.
 */
(function (root, factory) {
  'use strict';
  const api = factory();
  if (typeof module === 'object' && module.exports) module.exports = api;
  if (root) root.HoloRates = api;
})(typeof window !== 'undefined' ? window : null, function () {
  'use strict';
  const FLEX = 'flexible_shipping_single';
  const blank = v => v == null || (typeof v === 'string' && !v.trim());
  const integer = n => Number.isSafeInteger(n) && n >= 0 && n <= 9e12;
  const unique = values => [...new Set(values)];
  const yes = v => v === true || v === 'yes' || v === 1 || v === '1';
  const active = m => m && yes(m.enabled);
  const rest = z => z.id === 0 || z.id === '0';
  const upper = s => String(s ?? '').trim().toUpperCase();
  const post = s => upper(s).replace(/[\s-]/g, '');
  const fail = code => { throw new Error(code); };
  function whole(v) {
    if (typeof v === 'string' && /^\d+$/.test(v.trim())) v = Number(v);
    if (!integer(v)) fail('invalid');
    return v;
  }
  // Parse the stored decimal text, including its precision. Never multiply
  // a parsed floating-point euro price by 100.
  function decimal(v, digits, edge) {
    const m = /^(\d+)(?:[.,](\d+))?$/.exec(String(v).trim());
    if (!m) fail('invalid');
    const part = m[2] || '';
    let n = whole(m[1] + part.padEnd(digits, '0').slice(0, digits));
    if (/[1-9]/.test(part.slice(digits))) {
      if (!edge) fail('unsupported');
      if (edge === 'min') n++;
    }
    return {n, precision: part.length};
  }
  const money = v => decimal(v, 2).n;
  function vatBasisPoints(vat) {
    if (vat == null) return null;
    if (typeof vat !== 'number' || vat < 0 || vat > 100 || !/^\d+(?:\.\d{1,2})?$/.test(String(vat))) fail('invalid');
    return decimal(vat, 2).n;
  }
  // Quotient and remainder avoid an unsafe cents × 10,000 intermediate.
  // numerator <= denominator <= 20,000, so even the remainder product fits.
  function ratio(value, numerator, denominator) {
    const units = Math.floor(value / denominator) * numerator;
    return units + Math.floor(((value % denominator) * numerator + Math.floor(denominator / 2)) / denominator);
  }
  function range(low, high) {
    if (high < low) fail('invalid');
    return [low, high];
  }
  function filters(settings) {
    return ['grams', 'total'].map(name => {
      const lo = settings['min_' + name], hi = settings['max_' + name];
      if (blank(lo) && blank(hi)) return null;
      return range(blank(lo) ? 0 : whole(lo), blank(hi) ? Infinity : whole(hi));
    });
  }
  function inside(value, bounds, missing) {
    if (!bounds) return true;
    if (value == null) fail(missing);
    return value >= bounds[0] && value <= bounds[1];
  }
  function postcodeMatches(code, address, country) {
    code = post(code);
    const interval = /^(\d+)\.{3}(\d+)$/.exec(code);
    if (interval) {
      const bounds = range(whole(interval[1]), whole(interval[2]));
      // Explicit Holomed convention for Dutch four-digit postal districts.
      // Keep letters for exact matches and prefixes, and in other countries.
      if (country === 'NL' && interval[1].length === 4 && interval[2].length === 4 &&
          /^\d{4}[A-Z]{2}$/.test(address)) address = address.slice(0, 4);
      return /^\d+$/.test(address) && inside(whole(address), bounds);
    }
    if (/^[A-Z0-9]*\*$/.test(code)) return address.startsWith(code.slice(0, -1));
    if (!/^[A-Z0-9]+$/.test(code)) fail('unsupported');
    return address === code;
  }
  function select(zones, input) {
    const country = upper(input.country), address = post(input.postcode);
    if (!/^[A-Z]{2}$/.test(country)) fail('invalid_country');
    const channel = input.channel ?? 'finalvit';
    let fallback;
    for (const z of zones) {
      if ((z.channel ?? 'finalvit') !== channel || z.enabled === false) continue;
      if (rest(z)) { fallback = z; continue; }
      const places = z.locations || [];
      const countries = places.filter(l => l.type === 'country');
      const codes = places.filter(l => l.type === 'postcode');
      if (countries.length && !countries.some(l => upper(l.code) === country)) continue;
      if (places.length !== countries.length + codes.length) fail('unsupported');
      if (!places.length) continue;
      if (codes.length) {
        if (!address) fail('postcode_required');
        if (!codes.some(l => postcodeMatches(l.code, address, country))) continue;
      }
      return z; // A matching zone owns this address, even without a rate.
    }
    return fallback;
  }

  // Flexible Shipping 6.13.13: RoundingPrecision, CostsCalculator, Weight,
  // ShippingContentsImplementation. The largest precision among all weight
  // conditions sets one PHP round() step for the summed package weight.
  function compile(s) {
    if ((s.method_calculation_method || 'sum') !== 'sum' ||
        !['package', 'cart'].includes(s.cart_calculation || 'package')) fail('unsupported');
    if (!Array.isArray(s.rules) || !s.rules.length) fail('invalid');
    let precision = 0, weighted = false, priced = false;
    const rows = s.rules.map((rule, index) => {
      if ((rule.additional_costs && (!Array.isArray(rule.additional_costs) || rule.additional_costs.length)) ||
          !['', 'stop', 'cancel'].includes(rule.special_action || '')) fail('unsupported');
      if (!Array.isArray(rule.conditions) || !rule.conditions.length) fail('invalid');
      const row = {index, cost: money(rule.cost_per_order), action: rule.special_action};
      for (const c of rule.conditions) {
        const name = c.condition_id;
        if (name === 'always') continue;
        if (name !== 'weight' && name !== 'price') fail('unsupported');
        const kg = name === 'weight';
        const lo = blank(c.min) ? {n: 0, precision: 0} : decimal(c.min, kg ? 3 : 2, 'min');
        const hi = blank(c.max) ? {n: Infinity, precision: 0} : decimal(c.max, kg ? 3 : 2, 'max');
        if (kg) { weighted = true; precision = Math.max(precision, lo.precision, hi.precision); }
        else priced = true;
        const old = row[name] || [0, Infinity];
        row[name] = range(Math.max(lo.n, old[0]), Math.min(hi.n, old[1]));
      }
      return row;
    });
    const step = 10 ** Math.max(0, 3 - precision);
    const free = blank(s.method_free_shipping) ? null : money(s.method_free_shipping);
    return {rows, step, weighted, priced, free};
  }
  function flexible(s, input) {
    const {rows, step, free} = compile(s);
    const weight = input.grams == null ? null : Math.floor((input.grams + Math.floor(step / 2)) / step) * step;
    const matches = [];
    let base = 0;
    for (const r of rows) {
      if (!inside(weight, r.weight, 'weight_unknown') || !inside(input.gross, r.price, 'total_unknown')) continue;
      if (r.action === 'cancel') return null;
      matches.push(r.index);
      base = whole(base + r.cost);
      if (r.action === 'stop') break;
    }
    if (!matches.length) return null;
    if (free !== null && free > 0 && inside(input.gross, [free, Infinity], 'total_unknown')) base = 0;
    // Preserve the sum and row numbers so a reviewer can see the legacy
    // charge. An overlapping table is never used for automatic advice.
    return {base, matches, issues: matches.length > 1 ? ['overlap'] : []};
  }

  function freeShipping(s, input) {
    const req = s.requires || '';
    const coupon = input.coupon === true;
    if (req === '' || req === 'none') return true;
    if (req === 'coupon') return coupon;
    if (!['min_amount', 'both', 'either'].includes(req)) fail('unsupported');
    const threshold = blank(s.min_amount) ? 0 : money(s.min_amount);
    if (req === 'both' && !coupon) return false;
    if (req === 'either' && coupon) return true;
    const amount = yes(s.ignore_discounts) ? input.before : input.gross;
    return threshold === 0 || inside(amount, [threshold, Infinity], 'total_unknown');
  }
  function calculate(m, input, bp) {
    const s = m.settings || {};
    const [weight, total] = filters(s);
    if (!inside(input.grams, weight, 'weight_unknown') || !inside(input.gross, total, 'total_unknown')) return null;
    let rate;
    if (m.method_id === 'free_shipping') {
      if (!freeShipping(s, input)) return null;
      rate = {base: 0, matches: [], issues: []};
    } else if (m.method_id === 'local_pickup') {
      rate = {base: blank(s.cost) ? 0 : money(s.cost), matches: [], issues: []};
    } else if (m.method_id === 'flat_rate') {
      rate = {base: money(s.cost), matches: [], issues: []};
    } else if (m.method_id === FLEX) {
      rate = flexible(s, input);
      if (!rate) return null;
    } else fail('unsupported');
    const {base, matches, issues} = rate;
    let cents = base, net = base;
    if (base && s.tax_status !== 'none') {
      if (s.tax_status && s.tax_status !== 'taxable') fail('unsupported');
      const inclusive = yes(s.prices_include_tax);
      if (bp == null) {
        if (inclusive) net = null;
        else cents = null;
        issues.push('vat_unknown');
      } else if (inclusive) {
        net = ratio(base, 10000, 10000 + bp);
      } else {
        cents = base + ratio(base, bp, 10000);
        if (!Number.isSafeInteger(cents)) fail('invalid');
      }
    }
    return {instance_id: m.instance_id, title: m.title, cents, net, base, matches, issues};
  }
  const errorCode = e => ['weight_unknown', 'total_unknown', 'unsupported', 'invalid_country', 'postcode_required'].includes(e.message) ? e.message : 'invalid';
  function quote(zones, input = {}) {
    let zoneId = null, options = [], issues = [];
    try {
      if (!Array.isArray(zones) || !input || typeof input !== 'object') fail('invalid');
      const z = select(zones, input);
      if (!z) return {zoneId, options, issues: ['no_zone']};
      zoneId = z.id;
      if (rest(z) && input.allowRest !== true) return {zoneId, options, issues: ['rest_blocked']};
      const bp = vatBasisPoints(input.vat);
      if (['grams','gross','before'].some(k => input[k] != null && !integer(input[k])) ||
          ['coupon','pickup'].some(k => input[k] != null && typeof input[k] !== 'boolean')) fail('invalid');
      for (const method of (z.methods || []).filter(active)) {
        // Collection and delivery are mutually exclusive. A zero-cost
        // pickup must never silently replace a delivery quote.
        if ((method.method_id === 'local_pickup') !== (input.pickup === true)) continue;
        try {
          const option = calculate(method, input, bp);
          if (option) options.push(option);
        } catch (e) { issues.push(errorCode(e)); }
      }
      // Snapshot: woocommerce_shipping_hide_rates_when_free = yes.
      const free = options.filter(o => o.base === 0 && !o.issues.length);
      if (free.length && input.hideWhenFree !== false) options = free;
      issues.push(...options.flatMap(o => o.issues));
      if (!options.length && !issues.length) issues.push('no_method');
    } catch (e) { issues.push(errorCode(e)); }
    return {zoneId, options, issues: unique(issues)};
  }

  function inspect(z) {
    const issues = [];
    try {
      if (rest(z)) issues.push('rest');
      const methods = (z.methods || []).filter(active);
      if (!methods.length) issues.push('no_method');
      for (const m of methods) {
        try {
          const s = m.settings || {};
          filters(s);
          if (m.method_id === 'local_pickup') { if (!blank(s.cost)) money(s.cost); continue; }
          if (m.method_id === 'flat_rate') { money(s.cost); continue; }
          if (m.method_id === 'free_shipping') { freeShipping(s, {before: 0, gross: 0}); continue; }
          if (m.method_id !== FLEX) fail('unsupported');
          const {rows, step, weighted, priced} = compile(s);
          if (weighted && step === 1000) issues.push('whole_kg');
          const spans = rows.map(r => [r.weight || [0, Infinity], r.price || [0, Infinity]]);
          for (let i = 0; i < spans.length; i++) {
            if (rows[i].action === 'stop' || rows[i].action === 'cancel') continue;
            for (let j = i + 1; j < spans.length; j++) {
              if (spans[i].every(([lo, hi], k) => lo <= spans[j][k][1] && hi >= spans[j][k][0])) issues.push('overlap');
            }
          }
          if (weighted && !priced) {
            let end = -step;
            for (const [lo, hi] of spans.map(r => r[0]).sort((a,b) => a[0]-b[0])) {
              if (lo > end + step) issues.push('gap');
              end = Math.max(end, hi);
            }
            if (Number.isFinite(end)) issues.push('weight_limit');
          }
        } catch (e) { issues.push(errorCode(e)); }
      }
    } catch (e) { issues.push(errorCode(e)); }
    return unique(issues);
  }
  return Object.freeze({quote, inspect});
});
