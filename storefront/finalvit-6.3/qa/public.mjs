import {go} from './sandbox.mjs';
import assert from 'node:assert/strict';
const visit=(act,data={})=>go('v6-0/etalage.php',{act,lang:'nl',...data});
for (const act of ['state','login','create','measure','ship','receive','return','refund','logout','delete','restock','publish','save','simulateInvite']) assert.equal((await visit(act)).status,403);
for(const lang of ['nl','en']){
 const out=await visit('basket',{lang});assert.equal(out.status,200);
 const x=JSON.parse(out.body);assert.deepEqual(Object.keys(x).sort(),['catalog','cms','flags','settings','testing']);
 assert.equal(x.testing,false);assert.equal(Object.keys(x.flags).length,106);assert(Object.values(x.flags).every(v=>v===null||typeof v==='boolean'));
 assert(!/(?:"(?:orders|stockCount|available|credentials|token|draft|auditCode|csrf|secret|emailAddress|generation|revision|tracking|dispatch)"\s*:)/.test(out.body));
 const receipt=JSON.parse((await visit('quote',{country:'NL',items:{g11838:1}})).body).quote;
 assert.equal(receipt.total,4945);assert(!('use' in receipt||'items' in receipt));
 assert.equal((await visit('store',{id:'x'})).status,403);
 assert.equal((await visit('quote',{items:{g11838:1},country:'NL',street:'Fictief'})).status,403);
 for(const act of ['store','state','quote','create'])assert.equal((await go('v6-0/api.php',{act,lang})).status,401);
}
console.log('Guest view, quantities, isolated quote, blocked state & write actions, no session created OK');
process.exit(0)
