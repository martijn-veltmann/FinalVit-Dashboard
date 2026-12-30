import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { endpoint, fixtures, scope } from '../publication/fixture.mjs';
import { laboratory } from '../publication/http.mjs';
import { createReader, digest } from '../publication/reader.mjs';

// This input is an explicit test artifact produced by PHP, never a network resource.
const file = process.env.FV_LAB_PAIR;
test('H02 through the PHP producer, paginated HTTP and the shop reader', {skip:!file}, async t=>{
  const {at, frozen, withdrawn} = JSON.parse(readFileSync(file, 'utf8'));
  const mapping = fixtures();
  for (const locale of ['nl','en']) {
    assert.equal(digest(frozen[locale].rows), frozen[locale].manifest.digest);
    assert.deepEqual(frozen[locale].rows.map(r=>r.availability.quantity),[7,3,4,0,2]);
    assert.deepEqual(withdrawn[locale].rows,[]);
    assert.equal(withdrawn[locale].manifest.status,'withdrawn');
  }
  let pair = frozen;
  const {provider, readers} = await laboratory(mapping,()=>pair);
  t.after(()=>provider.close());
  const read = readers.get('normal');
  const first = await read();
  assert.equal(first.revision,1);
  assert.deepEqual(first.items.map(i=>i.quantity),[7,3,4,0,2]);
  assert.deepEqual(first.items.map(i=>i.sharedPack),[false,true,false,false,false]);
  assert.equal(first.items[0].title.nl,'Proef / één – product-a');
  assert.equal(first.items[0].title.en,'Trial / one – product-a');
  assert.doesNotMatch(JSON.stringify(first),/lab-proof|stockUnit|token|actor|physical|revision_hash|accountId/);
  pair={nl:frozen.nl,en:withdrawn.en};
  await assert.rejects(read(),/release/);
  pair=frozen;
  await assert.rejects(read(),/withdrawn/);
  const late=createReader({mapping,scope,clock:()=>1000*(at+91),get:(path,s)=>endpoint(pair,path,s)});
  assert.ok((await late()).items.every(item=>item.state==='stale'&&item.quantity===null));
});
