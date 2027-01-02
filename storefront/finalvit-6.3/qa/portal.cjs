'use strict';
const {setup,shop,portal,staticFile}=require('./fixture.cjs');
const assert=require('node:assert/strict');
(async()=>{
 const {p,close,events,failures}=await setup({width:1366,height:930,debug:true});
 const location=portal+'/proef-60/websites.php';
 let stage='open';
 try{
   await p.goto(location,{waitUntil:'domcontentloaded'});
   await p.locator('.page55 a.address55').first().waitFor();
   const pages=await p.locator('.page55 a.address55').evaluateAll(as=>as.map(a=>[a.lang,a.querySelector('small')?.textContent,a.href]));
   assert(pages.length>=460);
   const broken=[];
   for(const [lang,pth] of pages){
     if(!pth||!pth.startsWith('/')||/\/v\d+-\d+\//.test(pth))broken.push(pth);
     try{staticFile(new URL(pth,shop))}catch{broken.push(pth)}
   }
   if(broken.length)console.log('missing pages',broken.length,broken.slice(0,4));
   assert.deepEqual(broken,[]);
   assert.equal(await p.locator('.site57-links a.primary').getAttribute('href'),shop+'/nl/');
   console.log('CMS clean shop paths',pages.length);
   for(const [lang,pth,url] of pages.filter(([l,s])=>['/','/nl/','/about-us/','/nl/over-ons/','/checkout/','/nl/afrekenen/'].includes(s))){
    stage='page '+pth;await p.goto(url);await p.locator('#visit[href]').waitFor();
    assert.equal(await p.locator('#visit').getAttribute('href'),shop+pth);
    assert.equal(await p.locator('#address').textContent(),'new.finalvit.com'+pth);
   }
   for(const cat of ['header','menu','footer']){
    for(const lang of ['nl','en']){
     stage='layout '+cat+' '+lang;await p.goto(location+'?site='+cat+'&taal='+lang);await p.locator('#site-store[href]').waitFor();
     assert.equal(await p.locator('#site-store').textContent(),'Bekijk website ↗');
     assert.equal(await p.locator('#site57 button[data-op="publish"]').textContent(),'Publiceren op new.finalvit.com');
     assert.doesNotMatch(await p.locator('#site57').innerText(),/privébestand|6\.0|compact bij het afrekenen/);
     assert.equal(await p.locator('script[src*="editor.js?asset="]').count(),2);
     assert.equal(await p.locator('#site-store').getAttribute('href'),shop+(lang==='nl'?'/nl/':'/'));
    }
   }
   assert.deepEqual(failures,[]);
   console.log('OK Holomed CMS page, header, menu, footer links in both languages');
 }catch(e){console.error('FAIL',stage,e.name,e.stack?.match(/portal\.cjs:\d+/)?.[0],events.slice(-4),failures.slice(0,3));throw e}
 finally{await close()}
})().then(()=>process.exit(0)).catch(()=>process.exit(1));
