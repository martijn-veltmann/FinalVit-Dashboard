'use strict';
const {setup,shop,portal}=require('./fixture.cjs');
const assert=require('node:assert/strict');
async function run(role,lang){
 const {p,close,events,failures}=await setup({initialRole:role,width:lang==='nl'?390:1440,debug:true});
 const nav=[];
 p.on('framenavigated',frame=>{if(frame===p.mainFrame())nav.push(new URL(p.url()).pathname)});
 try{
   const path=lang==='nl'?'/nl/over-ons/':'/about-us/';
   await p.goto(shop+path,{waitUntil:'commit'});
   if(role==='admin'){
     await p.locator('#shop-main').waitFor();
     assert.equal(p.url(),shop+path);
     assert.equal(events.filter(x=>x.startsWith('shop POST 200')).length,1);
     assert(nav.includes('/winkel.php'));assert(nav.includes('/finalvit-winkel.php'));
   }else{
     await p.locator('#login-link:visible').waitFor();
     assert.equal(new URL(p.url()).origin,portal);
     assert.equal(new URL(p.url()).pathname,'/finalvit-winkel.php');
     assert.equal(await p.locator('#shop-main,#ship-fields').count(),0);
     assert(events.includes('portal POST 403'));
     assert(!events.some(x=>x.startsWith('shop POST')));
   }
   assert.deepEqual(failures,[]);
   assert(!nav.some(u=>/\/(?:v\d+-\d+|proef-\d+)\//.test(u)),'visible versioned authentication route');
   console.log('OK',lang,role,nav);
 }catch(e){console.error('FAIL',lang,role,e.name,e.stack?.match(/access\.cjs:\d+/)?.[0],nav,events,failures.slice(0,4));throw e}
 finally{await close()}
}
(async()=>{for(const cfg of [['guest','nl'],['viewer','en'],['admin','nl'],['admin','en']])await run(...cfg)})().then(()=>process.exit(0)).catch(()=>process.exit(1));
