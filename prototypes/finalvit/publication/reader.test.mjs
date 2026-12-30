import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createReader, digest } from './reader.mjs';
import { scope, fixtures, publication, endpoint } from './fixture.mjs';
import { headers, laboratory, listen, transport } from './http.mjs';

const mapping = fixtures();
const now = Date.parse('2026-12-30T12:00:00.000Z');
const make = (name = 'normal', rev = 1) => publication(mapping, name, now, rev);
const sign = x => { x.manifest.digest = digest(x.rows); x.manifest.rowCount = x.rows.length; };
const edit = (data, cb) => Object.values(data).forEach(x => { cb(x); sign(x); });
const quantities = r => r.items.map(x => x.quantity);

function run(data = make(), intercept = v => v, links = mapping) {
  const state = { data, time:now, hits:0 };
  state.read = createReader({ scope, mapping:links, clock:() => state.time, get:async (path,s) => {
    state.hits++;
    return intercept(structuredClone(endpoint(state.data,path,s)),path,s,state);
  } });
  return state;
}

test('two translations, one balance per article, virtual pack uses the same stock',async () => {
  const t = run();
  const result = await t.read();
  assert.deepEqual(quantities(result),[7,3,4,0,2]);
  assert.equal(result.items[3].state,'sold-out');
  assert.equal(result.items[1].sharedPack,true);
  assert.notEqual(result.items[2].title.en,result.items[2].title.nl);
  assert.equal(t.hits,10);
  assert.deepEqual(await t.read(),result);
  assert.doesNotMatch(JSON.stringify(result),/stockUnit|lab-proof|reference|token|accountId|unitId|lab-org|observedAt/);
});

for (const [scenario,qty,state] of [
  ['last',[1,0],'available'], ['empty',[0,0],'sold-out'],
  ['missing',[null,null],'unknown'], ['stale',[null,null],'stale']
]) test(scenario + ' propagates to pack',async () => {
  const r = await run(make(scenario)).read();
  assert.deepEqual(quantities(r).slice(0,2),qty);
  assert.equal(r.items[0].state,state);
  if (!qty[0]) assert.equal(r.items[1].state,state);
});

test('release can remove a product and flavour, or retract all articles',async () => {
  const t = run();
  await t.read();
  t.data = make('limited',2);
  assert.deepEqual(quantities(await t.read()),[7,4,0]);
  t.data = make('normal',3);
  edit(t.data,x => { x.rows = []; });
  assert.equal((await t.read()).items.length,0);
});

for (const [field,bad] of Object.entries({
  schemaVersion:2, channel:'levertraan', accountId:'foreign', organizationId:'other',
  market:'BE', locale:'de', status:'draft', revision:'1', publishedAt:'2099-01-01T00:00:00.000Z',
  expiresAt:new Date(now).toISOString(), rowCount:4, digest:'0'.repeat(64), publicationId:''
})) test('reject manifest ' + field,async () => {
  const t = run();
  t.data.nl.manifest[field] = bad;
  await assert.rejects(t.read());
});

for (const [name,mutate] of [
  ['unknown unit',x => x.rows[2].unitId = 'other'],
  ['wrong master',x => x.rows[0].productId = 'other'],
  ['wrong stock unit',x => x.rows[2].stockUnit = x.rows[3].stockUnit],
  ['missing reference',x => delete x.rows[1].reference],
  ['missing component',x => x.rows.shift()],
  ['duplicate unit',x => x.rows.push(x.rows[0])],
  ['broken component ratio',x => x.rows[1].components[0].quantity = 0],
  ['missing flavour binding',x => delete x.rows[2].variantAttributes.flavour],
  ['media mismatch',x => x.rows[0].media = ['other.webp']],
  ['decimal cents',x => x.rows[0].priceMinor = 1.25],
  ['wrong currency',x => x.rows[2].currency = 'USD'],
  ['inconsistent parent',x => x.rows[2].localizedContent.title = 'other']
]) test('reject ' + name,async () => {
  const d = structuredClone(make());
  edit(d,mutate);
  await assert.rejects(run(d).read());
});

test('bindings themselves must also be unique',() => {
  const links = structuredClone(mapping);
  links[3].refs.nl = links[2].refs.nl;
  assert.throws(() => run(make(),undefined,links),/reference/);
});

test('duplicate components and recursion fail even with matching test bindings',async () => {
  for (const component of ['single','double']) {
    const links = structuredClone(mapping);
    links[1].components.push({unitId:component,quantity:1});
    await assert.rejects(run(publication(links,'normal',now,1),undefined,links).read(),/component/);
  }
});

test('prepacked items retain their independent stock',async () => {
  const links = structuredClone(mapping);
  Object.assign(links[1],{ bundleType:'prepacked',stockUnit:'own-pack',components:[] });
  const result = await run(publication(links,'empty',now,1),undefined,links).read();
  assert.deepEqual(quantities(result).slice(0,2),[0,8]);
});

test('pack can be further constrained by its own limit and a second component',async () => {
  const links = structuredClone(mapping);
  links[1].components.push({unitId:'flavour-a',quantity:2});
  const data = publication(links,'normal',now,1);
  assert.equal((await run(data,undefined,links).read()).items[1].quantity,2);
  edit(data,x => { x.rows[1].availability.quantity = 1; });
  assert.equal((await run(data,undefined,links).read()).items[1].quantity,1);
});

for (const [field,bad] of [
  ['quantity',-1],['quantity',0.5],['quantity','7'],['quantity',null],['basis','raw'],['source',''],
  ['observedAt',new Date(now+1).toISOString()],['validUntil','invalid']
]) test('invalid evidence ' + field + '=' + bad,async () => {
  const d = make();
  edit(d,x => {
    const row = x.rows[0];
    if (field.endsWith('At') || field === 'validUntil') row[field] = bad;
    else row.availability[field] = bad;
  });
  const result = await run(d).read();
  assert.deepEqual(quantities(result).slice(0,2),[null,null]);
  assert.equal(result.items[0].state,'unknown');
});

test('exact boundaries for evidence and publication expiry',async () => {
  const t = run();
  const visible = await t.read();
  t.time = visible.expires;
  assert.equal((await t.read()).items[0].state,'stale');
  t.time = now + 120000;
  await assert.rejects(t.read(),/expired/);
});

test('translated stock cannot disagree',async () => {
  const d = make();
  d.en.rows[0].availability.quantity++;
  sign(d.en);
  await assert.rejects(run(d).read(),/translation/);
});

test('translations must select the same release',async () => {
  const d = make();
  d.en = make('normal',2).en;
  await assert.rejects(run(d).read(),/version/);
});

for (const [name,mutate] of [
  ['scope',p => p.accountId = 'foreign'],
  ['revision',p => p.revision++],
  ['cursor',p => p.nextCursor = p.cursor],
  ['skipped page',p => p.nextCursor = null],
  ['digest',p => p.items[0].priceMinor++],
  ['wrong cursor',p => p.cursor = 'other']
]) test('reject bad second page ' + name,async () => {
  const t = run(make(),(v,path,s) => {
    if (s.locale === 'en' && path.includes('?cursor=') && v.nextCursor) mutate(v);
    return v;
  });
  await assert.rejects(t.read());
});

test('source changes between last page and confirmation',async () => {
  const t = run(make(),(v,path,s,state) => {
    if (path.endsWith('current') && state.hits > 2) return make('last',2)[s.locale].manifest;
    return v;
  });
  await assert.rejects(t.read(),/changed/);
});

test('concurrent reads share one validation, withdrawal persists until a newer release',async () => {
  const t = run();
  const [a,b] = await Promise.all([t.read(),t.read()]);
  assert.deepEqual(a,b);
  assert.equal(t.hits,10);
  t.data = make('revoked');
  await assert.rejects(t.read(),/release/);
  t.data = make();
  await assert.rejects(t.read(),/withdrawn/);
  t.data = make('last',2);
  assert.equal((await t.read()).revision,2);
  t.data = make('normal',2);
  await assert.rejects(t.read(),/replay/);
  t.data = make();
  await assert.rejects(t.read(),/withdrawn/);
});

test('older release after a valid later one is a replay even without withdrawal',async () => {
  const t = run(make('normal',3));
  await t.read();
  t.data = make('last',2);
  await assert.rejects(t.read(),/replay/);
});

test('actual HTTP reads, no access without service identity, no write, no fallback on failure',async () => {
  let data = publication(mapping,'normal',Date.now()-50,1);
  const {provider,readers} = await laboratory(mapping,() => data);
  try {
    const path = provider.url + '/v1/publications/current';
    assert.equal((await fetch(path)).status,401);
    assert.equal((await fetch(path,{headers:headers('invalid',{...scope,locale:'nl'})})).status,401);
    assert.equal((await fetch(path,{method:'POST'})).status,405);
    assert.equal((await fetch(path,{headers:{origin:'https://example.invalid'}})).status,403);
    const read = readers.get('normal');
    assert.deepEqual(quantities(await read()),[7,3,4,0,2]);
    data = publication(mapping,'last',Date.now()-10,2);
    assert.deepEqual(quantities(await read()),[1,0,4,0,2]);
    await assert.rejects(readers.get('offline')(),/unavailable/);
  } finally { await provider.close(); }
  await assert.rejects(readers.get('normal')());
});

test('no external destination, redirect, non-JSON, oversized body or timeout',async () => {
  assert.throws(() => transport('https://example.invalid','invalid'));
  const server = await listen((req,res) => {
    if (req.url.endsWith('/slow')) return;
    if (req.url.endsWith('/redirect')) return res.writeHead(302,{Location:'/never'}).end();
    if (req.url.endsWith('/text')) return res.end('text');
    res.writeHead(200,{'Content-Type':'application/json'}).end(' '.repeat(1024*1024+1));
  });
  try {
    for (const suffix of ['redirect','text','large','slow']) {
      const get = transport(server.url,'invalid',suffix === 'slow' ? 50 : 1000);
      await assert.rejects(get('/v1/publications/' + suffix,{...scope,locale:'nl'}));
    }
  } finally { await server.close(); }
});
