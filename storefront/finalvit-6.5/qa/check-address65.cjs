'use strict';
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const script = process.env.FV_ADDR_JS || path.join(__dirname, '../address65.js');
let post, count = 0;
const address = new Function('fetch', fs.readFileSync(script,'utf8')+'\nreturn fvAddress;')((...args) => {count++;return post(...args)});
async function test(){
  assert.ok(address.countries.length >= 61);
  for (const code of address.countries) {
    const {example, required} = address.check(code,'');
    assert.equal(required, code!=='IE');
    assert.equal(address.check(code,'').valid,!required);
    assert.deepEqual(address.check(code.toLowerCase(),example.toLowerCase()), {valid:true,normalized:example,example,required},code);
    assert.equal(address.check(code,'!').valid,false);
    assert.equal(address.check(code,example+'99').valid,false,code);
  }
  for(const [code,raw,formatted] of [
    ['NL','1011pn','1011 PN'],['NL',' 1234\u00a0ab ','1234 AB'],['NL','nl-1234 ab','1234 AB'],
    ['ZA','0002','0002'],['US','098761234','09876-1234'],['US','00501-1234','00501-1234'],['IL','0123456','0123456'],['IL','9414219','9414219'],['GB','sw1a1aa','SW1A 1AA'],
    ['GB','M1 1AE','M1 1AE'],['GB','ec1a1bb','EC1A 1BB'],['GB','GIR0AA','GIR 0AA'],
    ['GG','GY11aa','GY1 1AA'],['GB','BT15GS','BT1 5GS'],['IE','D6W1234','D6W 1234'],
    ['IE','',''],['IT','00100','00100'],['LU','L-1111','1111'],['DE','01067','01067'],
    ['BE','1000','1000'],['PT','1000001','1000-001'],['PL','00-001','00-001'],['CZ','11000','110 00'],
    ['MT','vlt1117','VLT 1117'],['AD','500','AD500'],['LV','LV-1050','1050'],['FR','75001','75001']
  ]) {
    const result=address.check(code,raw);
    assert.ok(result.valid,code+raw);
    assert.equal(result.normalized,formatted);
  }
  for(const [code,raw] of [['IL','12345'],['IL','12345678'],['NL','0134AA'],['NL','12345B'],['NL','1234A!'],
      ['GB','A1234'],['DE','DE-9'],['IE','1234567'],['PL','100-01'],['PT','123-4567'],['BE','0000'],
      ['ZZ','1000'],['NL','<script>'],['NL','1234\nAB']])assert.equal(address.check(code,raw).valid,false,code+raw);
  const a = address.lookupNL;
  for (const spec of [['0000XX','1'],['1000AA','0'],['1000AA','-1'],['1000AA','1&extra=1'],['1000AA','2','^'],['1000AA','2','-']]) {
    assert.equal(await a(...spec),null);
  }
  const canceled=new AbortController(); canceled.abort();
  assert.equal(await a('1011PN',1,'',canceled.signal),null);
  assert.equal(count,0);
  const base={letter:'',suffix:'',street:'Teststraat',city:'Teststad'};
  const variant={...base,letter:'A',suffix:'2',street:'Voorbeeldstraat'};
  let has=[];
  post=async (url, opts)=>{
    has.push([url,opts]);return {ok:true,json:async()=>({rows:[base,variant]})};
  };
  assert.deepEqual(await a('1011 pn',1),{street:'Teststraat',city:'Teststad'});
  for(const suffix of ['A-2','a 2','a2']){
    assert.deepEqual(await a('1011PN','1',suffix),{street:'Voorbeeldstraat',city:'Teststad'});
  }
  for(const [url,opts] of has){
    assert.equal(url,'/v6-0/adres65.php');
    assert.equal(opts.credentials,'omit');
    assert.equal(opts.redirect,'error');
    assert.equal(opts.referrerPolicy,'strict-origin');
    assert.equal(opts.method,'POST');
    assert.deepEqual(JSON.parse(opts.body),{postcode:'1011PN',number:'1'});
  }
  assert.equal(await a('1011PN',1,'2'),null);
  const rows=list=>post=async()=>({ok:true,json:async()=>({rows:list})});
  rows([{...base,suffix:'A2'},variant]); assert.equal(await a('1011PN','1','A2'),null);
  rows([variant]); assert.equal(await a('1011PN','1'),null);
  for(const list of [[base,base],[{...base,street:'<i>'}],[null],[{city:'Teststad'}],[],null]){
    rows(list);assert.equal(await a('1011PN',1),null);
  }
  post=async()=>({ok:false});assert.equal(await a('1011PN',1),null);
  post=async()=>{throw new Error('offline')};assert.equal(await a('1011PN',1),null);
  const race=new AbortController();
  post=async()=>({ok:true,json:async()=>{race.abort();return {rows:[base]}}});
  assert.equal(await a('1011PN',1,'',race.signal),null);
  post=async(_,opts)=>new Promise((resolve,reject)=>opts.signal.addEventListener('abort',()=>reject(new Error('timeout'))));
  assert.equal(await a('1011PN',1),null);
  console.log('PASS '+address.countries.length+' country checks, postal formatting, local suffix disambiguation, no credentials, cancellation, timeout, malformed data.');
}
test().catch(error=>{console.error(error);process.exitCode=1;});
