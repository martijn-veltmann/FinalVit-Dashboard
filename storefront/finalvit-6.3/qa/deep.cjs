'use strict';
const {setup,shop}=require('./fixture.cjs');
const assert=require('node:assert/strict');
const cases=[
 ['/nl/product/levertraan-boterolie-gel-green-pasture/?attribute_pa_taste=chocolade#reviews','chocolade'],
 ['/v6-0/product/cod-liver-oil-butter-oil-gel-green-pasture/?attribute_pa_taste=chocolate#reviews','chocolate'],
 ['/shop/?q=PectaSol','search'],
 ['/v6-0/nl/producten/?q=PectaSol','search'],
 ['/nl/afrekenen/?cart=%7B%2211838%22%3A1%7D','checkout'],
 ['/v6-0/checkout/?cart=%7B%2211838%22%3A1%7D','checkout'],
 ['/v6-0/nl/','home'],['/','home']
];
(async()=>{
 const {p,open,go,close,events,failures}=await setup({width:1366,height:930,debug:true,maxVisits:120});
 const intros=new Set(),errs=[];
 p.on('console',m=>{if(m.text().startsWith('INTRO:'))intros.add(m.text().slice(6,140))});
 await p.addInitScript(()=>{
  let seen=false;
  const inspect=()=>{
    if(seen||document.querySelector('#shop-main,#ship-fields'))return;
    // Ignore text nodes while rendering is blocked on the initial stylesheet.
    if(document.readyState==='loading'&&Array.from(document.querySelectorAll('head link[rel=stylesheet]')).some(x=>!x.sheet))return;
    const match=(document.body?.innerText||'').match(/(?:FinalVit openen|Opening FinalVit|Opening checkout|Winkel openen…|De winkel wordt geladen|Je aanmelding wordt gecontroleerd|Checking your session|Preparing your shop|Private preview|Privéproef|Test shop|Testwinkel)/i);
    if(match){seen=true;console.log('INTRO:'+location.hostname+':'+performance.getEntriesByType('navigation')[0]?.name.split('?')[0]+' '+match[0])}
  };
  document.addEventListener('DOMContentLoaded',inspect);
  window.addEventListener('load',inspect);
  const tick=()=>{inspect();if(!document.querySelector('#shop-main,#ship-fields'))requestAnimationFrame(tick)};
  requestAnimationFrame(tick);
 });
 try{
   for(const [route,taste] of cases){
    const target=new URL(route.replace(/^\/v6-0\//,'/'),shop);
    let at='cold';const step=events.length;
    try{
     await go('v6-0/api.php',{act:'logout'});
     await open(route);
     assert.equal(await p.evaluate(()=>window.FVGuest63),true);
     assert(!events.some(e=>/^(portal|private|shop POST)/.test(e)));
     const test=async()=>{
      const u=new URL(p.url());
      assert.equal(u.origin,shop);
      assert.equal(u.pathname,target.pathname,'clean direct URL');
      assert(!/\/v\d+-\d+\//.test(u.href),'version-free page');
      if(taste==='checkout'){
       assert.equal(await p.locator('[data-qty]').first().inputValue(),'1');
       assert.equal(await p.inputValue('#destination'),'');
      }else{
       assert.equal(u.search,target.search,'query preserved');
       assert.equal(u.hash,target.hash,'fragment preserved');
       if(taste==='home')assert(await p.locator('.fv61-home').isVisible());
       else if(taste==='search')assert(await p.locator('#shop-main').innerText().then(s=>/pectasol/i.test(s)));
       else assert.equal(await p.inputValue('#pa_taste'),taste);
      }
      const meta=await p.evaluate(()=>[...document.querySelectorAll('link[rel=canonical],link[rel=alternate]')].map(a=>a.href));
      assert(meta.length>0&&meta.every(v=>v.startsWith(shop+'/')&&!/\/v\d+-\d+\//.test(v)),'clean canonical and alternate');
     };
     await test();
     const before=events.filter(v=>v==='portal POST 200').length;
     at='reload';
     await p.reload({waitUntil:'commit'});
     await p.waitForFunction(()=>document.querySelector('#ship-fields')||document.querySelector('#shop-main'));
     await test();
     assert.equal(events.filter(v=>v==='portal POST 200').length,before,'no repeated redirect');
     if(['chocolade','chocolate'].includes(taste)){
      at='language';await p.locator('#fv61-header .lang-active').click();
      await p.locator('#fv61-header .lang-dropdown a:not(.active)').first().click();
      const other=taste==='chocolate'?'chocolade':'chocolate';
      assert.equal(await p.inputValue('#pa_taste'),other);
      assert.equal(new URL(p.url()).searchParams.get('attribute_pa_taste'),other);
     }
     console.log('OK',route,'cold reload and language where applicable');
    }catch(e){const u=new URL(p.url());errs.push([route,at,u.pathname,u.searchParams.get('attribute_pa_taste'),u.hash==='#reviews',e.name,e.stack?.match(/deep\.cjs:\d+/)?.[0],events.slice(step).slice(-8)]);console.log('FAIL',errs.at(-1))}
   }
   console.log('visible waiting texts',[...intros],'errors',errs.length,'failures',failures.slice(0,3));
   assert.deepEqual(failures,[]);
   assert.equal(errs.length,0);
   assert.equal(intros.size,0,'transient intro during navigation');
 }finally{await close()}
})().then(()=>process.exit(0)).catch(e=>{console.error(e.name,e.stack?.match(/deep\.cjs:\d+/)?.[0]);process.exit(1)});
