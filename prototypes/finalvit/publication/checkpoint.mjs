// Synthetic lab only. Store both files outside the storefront and in separate restore locations.
import { DatabaseSync } from 'node:sqlite';
import { closeSync, existsSync, openSync, statSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { isDeepStrictEqual as same } from 'node:util';
import { digest } from './reader.mjs';
import { scope, scenarios } from './fixture.mjs';

const stream = name => digest([1,scope.organizationId,scope.channel,scope.accountId,scope.market,'nl+en',name]);
const identity = path => { const s = statSync(path); return [s.dev,s.ino]; };

function connect(path,witness) {
  if (!path || !witness || !existsSync(path) || !existsSync(witness)) throw new Error('checkpoint-missing');
  if (same(identity(path),identity(witness))) throw new Error('checkpoint-alias');
  const db = new DatabaseSync(path);
  try {
    db.prepare('ATTACH DATABASE ? AS witness').run(witness);
    db.exec('PRAGMA busy_timeout=1000');
    for (const schema of ['main','witness']) {
      // SQLite rollback journals can commit changes across the two attached files together.
      if (db.prepare('PRAGMA ' + schema + '.journal_mode=DELETE').get().journal_mode !== 'delete') {
        throw new Error('checkpoint-mode');
      }
      db.exec('PRAGMA ' + schema + '.synchronous=FULL');
    }
    return db;
  } catch (e) { db.close(); throw e; }
}

export function initialize(path,witness) {
  // Explicit first installation only. No implicit reset, repair or overwrite on startup.
  if (!path || !witness) throw new Error('checkpoint-paths');
  for (const file of [path,witness]) closeSync(openSync(file,'wx',0o600));
  const db = connect(path,witness);
  try {
    db.exec('BEGIN IMMEDIATE');
    for (const schema of ['main','witness']) {
      db.exec('CREATE TABLE ' + schema + '.checkpoints (' +
        'stream TEXT PRIMARY KEY, accepted INTEGER NOT NULL CHECK(accepted>=0), ' +
        'fingerprint TEXT NOT NULL, retired INTEGER NOT NULL CHECK(retired>=0)) STRICT');
      const insert = db.prepare('INSERT INTO ' + schema + ".checkpoints VALUES(?,0,'',0)");
      for (const name of scenarios) insert.run(stream(name));
    }
    db.exec('COMMIT');
  } finally { db.close(); }
}

export function checkpoints(path,witness) {
  const db = connect(path,witness);
  try {
    const ids = [path,witness].map(identity);
    const tables = ['main','witness'].map(schema => {
      const table = schema + '.checkpoints';
      return {
        read:db.prepare('SELECT accepted,fingerprint,retired FROM ' + table + ' WHERE stream=?'),
        put:db.prepare('UPDATE ' + table + ' SET accepted=?,fingerprint=?,retired=? WHERE stream=?')
      };
    });
    function update(key,change) {
      if (!same(ids,[path,witness].map(identity))) throw new Error('checkpoint-replaced');
      db.exec('BEGIN IMMEDIATE');
      try {
        const [row,copy] = tables.map(q => q.read.get(key));
        if (!row || !same(row,copy) || !Number.isSafeInteger(row.accepted) || !Number.isSafeInteger(row.retired)
          || (row.accepted ? !/^[0-9a-f]{64}$/.test(row.fingerprint) : row.fingerprint !== '')) {
          throw new Error('checkpoint-invalid');
        }
        change(row);
        if (!same(row,copy)) for (const q of tables) {
          if (q.put.run(row.accepted,row.fingerprint,row.retired,key).changes !== 1) throw new Error('checkpoint-write');
        }
        db.exec('COMMIT');
      } catch (error) {
        if (db.isTransaction) db.exec('ROLLBACK');
        throw error;
      }
    }
    for (const name of scenarios) update(stream(name),() => {});
    return {
      close:() => db.close(),
      forScenario(name) {
        const key = stream(name);
        return {
          retire(revision) {
            update(key,row => { row.retired = Math.max(row.retired,revision); });
          },
          accept(revision,fingerprint) {
            update(key,row => {
              if (revision <= row.retired || revision < row.accepted
                || (revision === row.accepted && fingerprint !== row.fingerprint)) {
                throw new Error('checkpoint-blocked');
              }
              row.accepted = revision;
              row.fingerprint = fingerprint;
            });
          }
        };
      }
    };
  } catch (error) { db.close(); throw error; }
}

if (process.argv[1] === fileURLToPath(import.meta.url) && process.argv[2] === '--init') {
  initialize(process.argv[3], process.argv[4]);
}
