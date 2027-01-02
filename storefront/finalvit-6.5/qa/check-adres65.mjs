// Local PHP-WASM only, without network access or real customer details.
import {readFileSync} from 'node:fs';
import {pathToFileURL} from 'node:url';
import assert from 'node:assert/strict';
const lib = process.env.PHP_WASM_LIB || process.env.HOME + '/Library/Application Support/Holomed Assortimentsproef/node_modules/@php-wasm/';
const {PHP, loadPHPRuntime}=await import(pathToFileURL(lib+'universal/index.js'));
const {getPHPLoaderModule}=await import(pathToFileURL(lib+'node/index.js'));
const rt=new PHP(await loadPHPRuntime(await getPHPLoaderModule('8.3')));
const sources=process.env.FV_ADDR_DIR || new URL('../web/v6-0/',import.meta.url).pathname;
const security=process.env.FV_SECURITY || new URL('../web/v6-0/security.php',import.meta.url).pathname;
const src=readFileSync(sources+'/adres65.php','utf8');
const host='new.finalvit.com';
const docroot='/tmp/'+host;
const folder=docroot+'/v6-0/';
rt.mkdir(docroot);rt.mkdir(folder.slice(0,-1));
rt.writeFile(folder+'security.php',readFileSync(security));
rt.writeFile(folder+'errors.php',readFileSync(security.replace(/security\.php$/,'errors.php')));
rt.writeFile(folder+'adres65.php',src);
rt.writeFile(folder+'units.php',src.split('\ntry {\n    $input = mustPost45();')[0]);
const params={postcode:'1011PN',number:'1'};
const row={bron:'BAG',type:'adres',woonplaatsnaam:'Teststad',huis_nlt:'1',postcode:params.postcode,huisnummer:1,straatnaam:'Teststraat', extra:'never sent'};
const data=(docs,attrs={})=>({response:{start:0,numFound:docs.length,numFoundExact:true,docs,...attrs}});
const encode=obj=>"json_decode(base64_decode('"+Buffer.from(JSON.stringify(obj)).toString('base64')+"'),true)";
async function run(payload=params,custom={},unit=''){
 const server={DOCUMENT_ROOT:docroot,HTTP_HOST:host,HTTPS:'on',HTTP_ORIGIN:'https://'+host,REQUEST_METHOD:'POST',
    CONTENT_TYPE:'application/json',HTTP_X_FV60:'1',CONTENT_LENGTH:String(JSON.stringify(payload).length),...custom};
 const file=unit?'units.php':'adres65.php';
 const r=await rt.run({method:server.REQUEST_METHOD,body:Buffer.from(JSON.stringify(payload)),
   code:"<?php $_SERVER=array_merge($_SERVER,"+encode(server)+"); require '"+folder+file+"';"+unit});
 if(r.errors)throw Error(r.errors);
 return {status:r.httpStatusCode,body:r.text};
}
const calc=async code=>JSON.parse((await run(params,{},'echo json_encode('+code+');')).body);
const rows=async data=>calc("fv65AddressRows(json_encode("+encode(data)+"),'1011PN','1')");
const match={letter:'',suffix:'',street:'Teststraat',city:'Teststad'};
assert.deepEqual(await rows(data([row])),[match]);
assert.deepEqual(await rows(data([row,{...row,huis_nlt:'1A-2',huisletter:'A',huisnummertoevoeging:'2'}])),[match,{...match,letter:'A',suffix:'2'}]);
for(const mismatch of [{bron:'not BAG'}, {type:'weg'}, {postcode:'1000AA'}, {huisnummer:2}, {straatnaam:'<script>'}, {huis_nlt:'1-2'}, {woonplaatsnaam:''}]){
 assert.deepEqual(await rows(data([{...row,...mismatch}])),[]);
}
for(const unexpected of [null,{},[],data([]),data([row],{numFound:2}),data([row],{numFoundExact:false}),data([row],{start:1}),data(Array(65).fill(row))]) {
 assert.deepEqual(await rows(unexpected),[]);
}
const url=await calc("fv65AddressUrl('1011PN','1')");
assert.equal(new URL(url).origin,'https://api.pdok.nl');
assert.deepEqual(new URL(url).searchParams.getAll('fq'),['type:adres','postcode:1011PN','huisnummer:1']);
for(const custom of [{HTTP_ORIGIN:'https://finalvit.com'},{HTTP_X_FV60:'0'},{HTTP_HOST:'finalvit.com'},{HTTPS:'off'},{CONTENT_TYPE:'text/plain'},{CONTENT_LENGTH:'9000'},{REQUEST_METHOD:'GET'}]) {
 assert.equal((await run(params,custom)).status,403);
}
for(const req of [{postcode:'1011PN',number:1},{...params,street:'Unexpected'},{...params,email:'test@example.invalid'}, {...params,postcode:'1011pn'},{...params,number:'11A'},{...params,number:'1&extra'},{...params,postcode:'1011PN\n'}]){
 assert.equal((await run(req)).status,400);
}
assert.deepEqual(await calc('[fv65AddressAllowed(120),fv65AddressAllowed(120),fv65AddressAllowed(120),fv65AddressAllowed(120),fv65AddressAllowed(121)]'),[true,true,true,false,true]);
assert.deepEqual(await calc("array_map(fn($i)=>fv65AddressAllowed(122+$i),range(0,31))"),[...Array(31).fill(true),false]);
assert.equal(await calc('fv65AddressAllowed(180)'),true);
console.log('PASS PHP 8.3 via WASM, origin and payload checks, exact BAG records, response filtering, duplicate/truncated pages and counters.');
rt.exit?.();
