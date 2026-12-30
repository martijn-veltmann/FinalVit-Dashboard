// Private browser harness. The shop receives only the storefront projection.
(() => {
  'use strict';
  const cases = {
    normal:['Normale voorraad','Normal stock'], last:['Laatste exemplaar','Last unit'],
    empty:['Uitverkocht','Sold out'], missing:['Voorraad onbekend','Stock unknown'],
    stale:['Voorraad verlopen','Stock expired'], limited:['Kleiner assortiment','Smaller range'],
    revoked:['Publicatie ingetrokken','Publication withdrawn'], offline:['Bron offline','Source offline']
  };
  const labels = {
    available:['beschikbaar','available'], 'sold-out':['Uitverkocht','Sold out'],
    unknown:['Voorraad onbekend','Stock unknown'], stale:['Voorraad verlopen','Stock expired']
  };
  const scenario = location.pathname.split('/')[1];
  const en = () => document.documentElement.lang.startsWith('en');
  const t = pair => pair[Number(en())];
  const el = (tag, text, cls) => {
    const node = document.createElement(tag);
    node.textContent = text;
    if (cls) node.className = cls;
    return node;
  };
  const blocked = () => {
    clearTimeout(timer);
    stopped = true;
    document.body.replaceChildren();
    bar();
    const card = el('main','','lab-error');
    card.append(el('h1',t(['Assortiment niet beschikbaar','Catalogue unavailable'])),
      el('p',t(['De publicatie kon niet worden bevestigd. Artikelen en voorraden zijn verborgen.',
        'We could not confirm the publication. Products and stock have been hidden.'])));
    const retry = el('button',t(['Opnieuw controleren','Try again']));
    retry.onclick = () => location.reload();
    card.append(retry);
    document.body.append(card);
  };
  let snapshot, database, timer, stopped = false, busy = false;
  const byGroup = new Map(), parents = new Set();
  function bar() {
    document.getElementById('lab-bar')?.remove();
    const panel = el('aside','','');
    panel.id = 'lab-bar';
    const title = el('strong','FinalVit × Holomed');
    const subtitle = el('small',t(['Fictieve voorraad · alleen lezen','Test stock · read only']));
    const intro = el('div','');
    intro.append(title,subtitle);
    const select = el('select','');
    select.setAttribute('aria-label',t(['Proefsituatie','Test case']));
    for (const [value,name] of Object.entries(cases)) select.add(new Option(t(name),value,false,value === scenario));
    select.onchange = () => location.assign('/' + select.value + '/' + location.hash);
    panel.append(intro,select);
    if (!stopped) {
      const overview = el('a',t(['Assortiment','Catalogue']));
      overview.href = en() ? '#/shop/' : '#/nl/producten/';
      const language = el('a',en() ? 'NL' : 'EN');
      const p = database.catalog.goods[location.hash.slice(1).split('?')[0]];
      const target = en() ? 'nl' : 'en';
      const variant = p?.variants.find(v => v.taste === document.getElementById('pa_taste')?.value);
      language.href = '#' + ((variant && database.lookup(variant.group,target)?.v.path) ||
        (p && database.catalog.groups[p.group][target]) || (en() ? '/nl/producten/' : '/shop/'));
      panel.append(overview,language);
    }
    document.body.prepend(panel);
  }
  function bind(store) {
    database = store;
    store.s.flags.shop = false;
    store.s.flags.tiers = false;
    for (const name of ['set','prepare','pay','reorder','refund']) store[name] = () => false;
    const c = store.catalog;
    for (const lang of ['nl','en']) {
      c.order[lang] = c.order[lang].filter(path => parents.has(c.goods[path].group));
      if (c.order[lang].length !== parents.size) throw new Error('incomplete');
    }
    for (const p of Object.values(c.goods)) {
      if (!parents.has(p.group)) { p.visibility = 'hidden'; continue; }
      store.s.edits[p.group] = {};
      p.variants = p.variants.filter(v => byGroup.has(v.group));
      const variants = p.variants.length ? p.variants : [p];
      for (const v of variants) {
        const row = byGroup.get(v.group);
        if (!row || row.parent !== p.group) throw new Error('binding');
        v.price = v.regular = row.priceMinor;
        v.max = row.quantity ?? 0;
        store.s.levels[v.group] = v.max;
        p.name = row.title[p.lang];
      }
      p.price = p.regular = Math.min(...variants.map(v => v.price));
    }
    // Read ONLY the upstream projection, including the already computed pack limit.
    store.capacity = key => stopped || Date.now() >= snapshot.expires ? 0 : byGroup.get(key)?.quantity ?? 0;
    return store;
  }
  function route(path) {
    const p = database.catalog.goods[path];
    if (!stopped && p && parents.has(p.group)) return path;
    const lang = path.startsWith('/nl/') ? 'nl' : 'en';
    const listing = lang === 'nl' ? '/nl/producten/' : '/shop/';
    if (path !== listing) history.replaceState(null,'','#' + listing);
    return listing;
  }
  function badge(p, selected) {
    const rows = p.variants.length ? p.variants.filter(v => !selected || selected === v.taste)
      .map(v => byGroup.get(v.group)) : [byGroup.get(p.group)];
    const container = el('div','','lab-stock');
    container.setAttribute('aria-live','polite');
    for (const row of rows) {
      const taste = p.variants.find(v => v.group === row.group)?.taste;
      const name = taste ? taste.charAt(0).toUpperCase() + taste.slice(1) + ' · ' : '';
      const qty = row.state === 'available' ? row.quantity + ' ' : '';
      const line = el('span',name + qty + t(labels[row.state]),row.state);
      line.dataset.group = row.group;
      container.append(line);
      if (row.sharedPack) container.append(el('small',t(['Deelt voorraad met het losse artikel.',
        'Shares stock with the single item.'])));
    }
    return container;
  }
  function decorate() {
    if (stopped || Date.now() >= snapshot.expires) return blocked();
    bar();
    document.querySelectorAll('.lab-stock,.fv-preview,.related,.up-sells,.upsells,.staffel-box')
      .forEach(x => x.remove());
    const c = database.catalog;
    for (const card of document.querySelectorAll('li.product')) {
      const link = card.querySelector('a[href^="#/"]');
      const p = c.goods[link?.hash.slice(1).split('?')[0]];
      if (!p || !parents.has(p.group)) { card.remove(); continue; }
      card.querySelector('.woocommerce-loop-product__buttons')?.remove();
      const status = badge(p);
      const heading = card.querySelector('.woocommerce-loop-product__title');
      if (heading) heading.before(status);
      else card.append(status);
    }
    const p = c.goods[location.hash.slice(1).split('?')[0]];
    if (p && parents.has(p.group)) {
      const select = document.getElementById('pa_taste');
      if (select) for (const option of [...select.options]) {
        if (option.value && !p.variants.some(v => v.taste === option.value)) option.remove();
        else if (option.value) {
          option.disabled = false;
          option.textContent = option.textContent.split(' · ')[0];
        }
      }
      const target = document.querySelector('.elementor-widget-woocommerce-product-add-to-cart') ||
        document.querySelector('h1.product_title');
      target?.after(badge(p,select?.value));
    }
  }
  async function check() {
    if (busy || stopped) return;
    busy = true;
    try {
      const res = await fetch('catalog.json',{ cache:'no-store', signal:AbortSignal.timeout(3500) });
      if (!res.ok) return blocked();
      const next = await res.json();
      if (!Number.isFinite(next.expires) || Date.now() >= next.expires) return blocked();
      if (snapshot && JSON.stringify(next.items) !== JSON.stringify(snapshot.items)) {
        blocked();
        location.reload();
        return;
      }
      if (!snapshot) {
        for (const row of next.items) { byGroup.set(row.group,row); parents.add(row.parent); }
        window.lab = { bind, route, decorate };
        const script = document.createElement('script');
        script.src = 'shop.js';
        script.onerror = blocked;
        document.head.append(script);
      }
      snapshot = next;
      clearTimeout(timer);
      timer = setTimeout(blocked,Math.max(0,next.expires - Date.now()));
    } catch { blocked(); }
    finally { busy = false; }
  }
  window.addEventListener('hashchange',e => {
    if (stopped) { e.stopImmediatePropagation(); location.reload(); }
  },true);
  window.addEventListener('pageshow',e => { if (e.persisted) location.reload(); });
  document.addEventListener('visibilitychange',() => {
    if (!document.hidden && snapshot && Date.now() >= snapshot.expires) blocked();
    else if (!document.hidden) check();
  });
  document.documentElement.lang = location.hash.startsWith('#/nl/') ? 'nl-NL' : 'en';
  check();
  setInterval(check,5000);
})();
