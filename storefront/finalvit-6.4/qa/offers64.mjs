// Offline PHP-WASM, no account, cookies, external APIs or persistent orders.
import assert from 'node:assert/strict';
import {go} from './sandbox.mjs';

const endpoint = 'v6-0/korting64.php';
const items = {g11838: 1, g11851: 1};
let requests = 0;
async function check(payload, status, label) {
  const res = await go(endpoint, payload);
  requests++;
  assert.equal(res.status, status, label + ' HTTP ' + res.status);
  assert.equal(res.headers['set-cookie'], undefined, label + ' created a session');
  const result = JSON.parse(res.body);
  if (status !== 200) {
    assert.deepEqual(Object.keys(result), ['error'], label);
    assert.equal(typeof result.error, 'string', label);
    assert.ok(result.error.length > 0, label);
  }
  return result;
}

async function expectOffer(payload, subtotal, freight = 0) {
  const total = subtotal + freight;
  const tax = Math.round(total * 9 / 109);
  const result = await check(payload, 200, payload.lang + ' ' + payload.code);
  assert.deepEqual(result, {quote: {
    market: 'NL', currency: 'EUR', subtotal, freight, tax, total,
    vatBreakdown: [{rate: 9, goods: subtotal, freight, net: total - tax, tax}]
  }});
}

for (const lang of ['nl', 'en']) {
  // Language and delivery market are independent. Money amounts are cents.
  const partner = {act:'quote', lang, country:'NL', items, code:'COUPON60'};
  const friend = {...partner, code:'FRIEND60'};
  await expectOffer(partner, 8010);
  await expectOffer(friend, 8400);
  await expectOffer({...partner, items:{g11838:1}}, 4005, 495);
  await expectOffer({...partner, items:{g11838:3}}, 11656);
  await check({...friend, items:{g11838:1}}, 409, 'below minimum');

  for (const [field, value] of Object.entries({
    points:1000, redeem:500, balance:1250, member:true, customerId:1,
    account:true, attribution:'member_partner_coupon', total:1, subtotal:1,
    discount:1000, freight:0, tax:0, revision:1, coupon:'FRIEND60'
  })) {
    await check({...partner,[field]:value},403,'unexpected field ' + field);
  }
  for (const code of ['FINALVIT5', 'UNKNOWN', '', null, ['COUPON60','FRIEND60']]) {
    await check({...partner,code},403,'unrecognized code');
  }
  await check({...partner,act:'create'},403,'read-only endpoint');
  await check({...partner,items:{g11838:{qty:1,price:1}}},409,'invalid line input');
  await expectOffer(partner,8010);
  console.log(lang + ' partner, friend, shipping, quantity discount, field allowlist OK');
}
console.log('PASS ' + requests + ' local guest requests');
