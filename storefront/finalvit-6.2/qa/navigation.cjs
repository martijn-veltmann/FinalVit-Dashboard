'use strict';
const {setup,shop,staticFile}=require('./fixture.cjs');
const assert=require('node:assert/strict');
const fs=require('node:fs'),path=require('node:path');
const cases=process.argv[2]?[[process.argv[2],Number(process.argv[3]||1440)]]:[['en',1440],['nl',390],['nl',1440],['en',320]];
function catalog(){
 const bag={};require('node:vm').runInNewContext(fs.readFileSync(staticFile(new URL('/v6-0/winkel/FV.js',shop)),'utf8'),{window:bag});return bag.FV;
}
const source=catalog();
async function run([lang,width]){
 const nl=lang==='nl',mobile=width<=1020;
 const {p,open,close,events,failures}=await setup({width,height:mobile?820:930,debug:true});
 const loc=s=>p.locator(s).first(),click=async s=>loc(s).click(),esc=async()=>p.keyboard.press('Escape');
 const home=nl?'/nl/':'/',about=nl?'/nl/over-ons/':'/about-us/',legal=nl?'/nl/juridisch/algemene-voorwaarden/':'/legal/terms-and-conditions/';
 const checkout=(nl?'/nl/afrekenen/':'/checkout/')+'?cart='+encodeURIComponent('{"11838":1}');
 const routes=[home,about,source.groups['10726'][lang],nl?'/nl/producten/':'/shop/',nl?'/nl/winkelwagen/':'/cart/',nl?'/nl/mijn-account/':'/my-account/',checkout];
 const links=new Set();
 const errors=[];
 let stage='open';
 try{
  const fit=async()=>assert(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+2),'page width');
  for(const [i,r] of routes.entries()){
   stage='open '+r.split('?')[0];await open(r);
   p.setDefaultTimeout(4800);
   assert.equal(new URL(p.url()).pathname,r.split('?')[0]);
   assert.equal(await p.locator('#fv61-header').count(),1);
   assert.equal(await p.locator('#fv62-footer .fv60-release').count(),1);
   const foot=await p.locator('#fv62-footer').evaluate(n=>({
    label:n.querySelector('.fv60-release')?.textContent,
    size:parseFloat(getComputedStyle(n.querySelector('.fv60-release')).fontSize),
    hidden:n.querySelectorAll('.ff-body a:not([href])').length,
    external:[...n.querySelectorAll('.ff-body a[data-fv62-external]')].map(a=>[a.protocol,a.target,a.rel]),
    paths:[...n.querySelectorAll('a[href]')].map(a=>a.origin===location.origin?a.pathname:'').filter(Boolean)
   }));
   assert.match(foot.label,/6\.2/);assert(foot.size<=14);
   assert.equal(foot.hidden,0);
   assert(foot.external.length>=4);
   for(const [protocol,target,rel] of foot.external){assert.equal(protocol,'https:');assert.equal(target,'_blank');assert(rel.includes('noopener'))}
   for(const key of foot.paths){
    assert(!/^\/v\d+-\d+\//.test(key));
    assert(staticFile(new URL(key,shop)));
   }
   await fit();
   if(i===0||r===checkout){
    stage='menu '+i;
    if(mobile){
      await click('.fh-burger .elementor-menu-toggle');
      await loc('.fh-burger nav.fv-open a').waitFor();
      const first=loc('.fh-burger nav.fv-open a[aria-expanded]');
      if(await first.count())await first.click();
      await esc();
      await p.waitForFunction(()=>!document.querySelector('.fh-burger nav.fv-open'));
    }else{
      await click('.fh-desktop>ul>li>a');
      await loc('.fh-desktop .fv-open-root .sub-menu a').waitFor();await esc();
      await p.waitForFunction(()=>!document.querySelector('.fh-desktop .fv-open-root'));
    }
   }
   stage='open search '+i;
   await click('#fv61-header .fh-search');
   const input=loc('dialog.fh-search-panel[open] .e-search-input'),panel=loc('dialog.fh-search-panel[open]'),item=loc('dialog[open] #suggest a.fh-result');
   await item.waitFor({timeout:8000});
   await input.fill('');
   const all=await p.locator('dialog[open] #suggest a.fh-result').evaluateAll(ls=>ls.map(a=>[a.origin,a.pathname]));
   const actual=new Set(all.map(([host,key])=>{assert.equal(host,shop);return key}));
   for(const key of actual){
     assert(!key.startsWith('/v6-0/'));assert.equal(key.startsWith('/nl/'),nl);
     assert(staticFile(new URL(key,shop)));links.add(key);
   }
   assert.deepEqual([...actual].sort(),[...source.order[lang]].sort(),'search catalog');
   assert(await input.evaluate(n=>document.activeElement===n));
   assert(await panel.evaluate(n=>n.scrollWidth<=n.clientWidth+2),'no search overflow');
   if(i===0||r===checkout){
     stage='sort '+i;
     const order=loc('dialog[open] .fh-sort');
     for(const key of ['up','down','name','featured']){
      await order.selectOption(key);
      const urls=await p.locator('dialog[open] a.fh-result').evaluateAll(ls=>ls.map(n=>n.pathname));
      if(key==='up'||key==='down'){
       const prices=urls.map(k=>source.goods[k].price);
       assert.deepEqual(prices,prices.slice().sort((a,b)=>key==='up'?a-b:b-a));
      }
     }
     stage='no result '+i;await input.fill('qa-not-a-product-62');await loc('dialog[open] .fh-clear').click();await item.waitFor();
     assert.equal(await input.inputValue(),'');
     stage='SKU '+i;await input.fill('10739');await item.waitFor();
     assert.equal(await item.getAttribute('href'),source.goods[source.groups['10726'][lang]].variants.find(v=>v.group==='10739').path);
     await input.press('ArrowDown');assert(await item.evaluate(n=>document.activeElement===n));
     await item.press('ArrowUp');assert(await input.evaluate(n=>document.activeElement===n));
   }
   stage='PectaSol '+i;
   await input.fill('PectaSol');await item.waitFor();assert.match(await item.innerText(),/pectasol/i);
   const target=await item.getAttribute('href');
   if(i===1||r===checkout){
    await item.click();await p.waitForURL(shop+target);await loc('.fv-add button:visible').waitFor();
   }else{
    await esc();await panel.waitFor({state:'detached'});
   }
   if(i===0||i===2){
    stage='footer link '+i;
    const dest=i===0?about:await loc('#fv62-footer .ff-end a').getAttribute('href');
    const a=loc('#fv62-footer a[href="'+dest+'"]');await a.click();
    await p.waitForURL(shop+dest);
    assert(await loc('#shop-main').isVisible());
    await p.goBack();await p.waitForURL(shop+r);
   }
   await fit();
  }
  assert.deepEqual(failures,[]);
  console.log('OK',lang,width,routes.length,'pages, menu, search, price sort, SKU, results, keyboard, footer and checkout;',links.size,'product links.');
 }catch(e){
   console.error('FAIL',lang,width,stage,e.name,e.stack?.match(/navigation\.cjs:\d+/)?.[0],e.message.slice(0,115),failures.slice(0,3));
   await p.screenshot({path:path.join(__dirname,`navigation-${lang}-${width}.png`)});
   throw e
 }finally{await close()}
}
(async()=>{for(const cfg of cases)await run(cfg)})().then(()=>process.exit(0)).catch(()=>process.exit(1));
