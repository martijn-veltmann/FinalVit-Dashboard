import test from 'node:test';
import assert from 'node:assert/strict';
import { mkdtempSync, rmSync, writeFileSync, copyFileSync, renameSync } from 'node:fs';
import { join } from 'node:path';
import { tmpdir } from 'node:os';
import { checkpoints, initialize } from './checkpoint.mjs';
import { laboratory } from './http.mjs';
import { publication, fixtures } from './fixture.mjs';

function example(t) {
  const dir = mkdtempSync(join(tmpdir(),'fv-checkpoint-'));
  t.after(() => rmSync(dir,{recursive:true,force:true}));
  return join(dir,'lab.sqlite');
}

test('restart refuses missing, corrupt and overwritten checkpoint',t => {
  const path = example(t);
  assert.throws(() => checkpoints(path,path+'.witness'),/missing/);
  initialize(path,path+'.witness');
  assert.throws(() => initialize(path,path+'.witness'),/EEXIST/);
  writeFileSync(path,'invalid');
  assert.throws(() => checkpoints(path,path+'.witness'));
});

test('restart blocks withdrawal, old releases and altered contents after reopening the journal',async t => {
  const path = example(t);
  initialize(path,path+'.witness');
  const links = fixtures(), start = Date.now() - 1500;
  async function cycle(scenario,rev) {
    const journal = checkpoints(path,path+'.witness');
    const lab = await laboratory(links,() => publication(links,scenario,start,rev),journal);
    try { return await lab.readers.get('normal')(); }
    finally { await lab.provider.close(); journal.close(); }
  }
  assert.equal((await cycle('normal',2)).revision,2);
  assert.equal((await cycle('normal',2)).revision,2);
  await assert.rejects(cycle('last',2),/checkpoint-blocked/);
  await assert.rejects(cycle('normal',1),/checkpoint-blocked/);
  await assert.rejects(cycle('revoked',2),/release/);
  await assert.rejects(cycle('normal',2),/checkpoint-blocked/);
  assert.equal((await cycle('last',3)).items[0].quantity,1);
});

test('two independent database handles cannot override a withdrawal or another stream',t => {
  const path = example(t);
  initialize(path,path+'.witness');
  const a = checkpoints(path,path+'.witness'), b = checkpoints(path,path+'.witness');
  const hash = 'a'.repeat(64);
  try {
    a.forScenario('normal').accept(3,hash);
    b.forScenario('normal').retire(3);
    assert.throws(() => a.forScenario('normal').accept(3,hash),/checkpoint-blocked/);
    a.forScenario('last').accept(3,hash);
    assert.throws(() => a.forScenario('other').accept(3,hash),/checkpoint-invalid/);
  } finally { a.close(); b.close(); }
});

for (const part of ['primary','witness']) test('restoring only the older ' + part + ' blocks startup',t => {
  const path = example(t), witness = path + '.witness', old = path + '.backup';
  initialize(path,witness);
  const target = part === 'primary' ? path : witness;
  const before = checkpoints(path,witness);
  before.forScenario('normal').accept(8,'e'.repeat(64));
  before.close();
  copyFileSync(target,old);
  const after = checkpoints(path,witness);
  after.forScenario('normal').retire(8);
  after.close();
  copyFileSync(old,target);
  assert.throws(() => checkpoints(path,witness),/checkpoint-invalid/);
});

test('lost or replaced witness cannot silently recreate state', t => {
  const path = example(t), witness = path + '.witness';
  initialize(path,witness);
  assert.throws(() => checkpoints(path,path),/alias/);
  const journal = checkpoints(path,witness);
  const stream = journal.forScenario('normal');
  stream.accept(3,'1'.repeat(64));
  renameSync(witness,witness+'.gone');
  assert.throws(() => stream.accept(4,'2'.repeat(64)));
  assert.throws(() => checkpoints(path,witness),/missing/);
  copyFileSync(witness+'.gone',witness);
  assert.throws(() => stream.accept(4,'2'.repeat(64)),/replaced/);
  journal.close();
});

test('an English withdrawal retires both translations and the pack after restoring a cached response',async t => {
  const path = example(t), witness = path + '.witness';
  initialize(path,witness);
  const links = fixtures(), start = Date.now()-50;
  const cached = publication(links,'normal',start,12);
  async function read(data) {
    const journal = checkpoints(path,witness);
    const lab = await laboratory(links,() => data,journal);
    try { return await lab.readers.get('normal')(); }
    finally { await lab.provider.close(); journal.close(); }
  }
  assert.equal((await read(cached)).items[1].quantity,3);
  const retired = structuredClone(cached);
  retired.en.manifest.status = 'withdrawn';
  await assert.rejects(read(retired),/release/);
  await assert.rejects(read(cached),/checkpoint-blocked/);
  const fresh = await read(publication(links,'stale',start,13));
  for (const article of fresh.items.slice(0,2)) {
    assert.ok(article.title.en && article.title.nl);
    assert.deepEqual([article.state,article.quantity],['stale',null]);
  }
});

test('a different Node process must also reject the withdrawn revision',async t => {
  const { spawnSync } = await import('node:child_process');
  const path = example(t), witness = path + '.witness';
  initialize(path,witness);
  const journal = checkpoints(path,witness);
  journal.forScenario('normal').retire(5);
  journal.close();
  const child = spawnSync(process.execPath,['--input-type=module','-e',
    "import { checkpoints } from '" + new URL('./checkpoint.mjs',import.meta.url).href + "';" +
    "const journal = checkpoints(process.argv[1],process.argv[2]);" +
    "try { journal.forScenario('normal').accept(5,'a'.repeat(64)); process.exitCode = 1; }" +
    "catch(e) { if(e.message !== 'checkpoint-blocked') throw e; } finally { journal.close(); }",
    path,witness
  ],{encoding:'utf8'});
  assert.equal(child.status,0,child.stderr);
});
