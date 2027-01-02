'use strict';
// In-memory CMS: switch to another existing photograph and page, then revert.
const {setup}=require('./fixture.cjs');
const assert=require('node:assert/strict');
(async()=>{
 const {p,open,go,close,failures}=await setup({width:1440});
 const edits={en:{heading:'An introduction to our family business and our team',text:'Learn more about FinalVit, our approach and our family business.',alt:'QA61 family',label:'Meet our team',href:'/about-us/'},nl:{heading:'Maak kennis met het familiebedrijf achter FinalVit',text:'Lees het verhaal over ons familiebedrijf en onze werkwijze.',alt:'QA61 gezin',label:'Ontmoet ons team',href:'/nl/over-ons/'}};
 const rpc=async(op,body={})=>{
   const res=await go('cms.php',{op,id:'home',...body});
   assert.equal(res.status,200,op);return JSON.parse(res.body).state;
 };
 const home=l=>open(l==='nl'?'/nl/':'/');
 const hero=p=>p.blocks.find(b=>b.id==='hero-3');
 const image=p=>p.blocks.find(b=>b.id==='image-11');
 const check=async(l,pub)=>{
   const root=p.locator('article.fv61-home'),target=root.locator('.hero'),pic=target.locator('img.mountains');
   await pic.evaluate(n=>n.decode());
   assert.equal(await target.locator('a.bottle').count(),pub?0:5);
   assert.equal(await target.locator('a.pin').count(),pub?0:3);
   assert.equal(await root.locator('.hero.alternate').count(),pub?1:0);
   if(pub){
     const x=edits[l];
     assert.equal(await pic.getAttribute('src'),await root.locator('[data-bid="image-11"] img').getAttribute('src'));
     assert.equal(await pic.getAttribute('alt'),x.alt);
     assert.equal(await target.locator('.hero-title').textContent(),x.heading);
     assert.equal(await target.locator('.subtitle').textContent(),x.text);
     assert.equal(await target.locator('.primary').getAttribute('href'),'/v6-0'+x.href);
     assert.equal((await target.locator('.primary').textContent()).trim(),x.label);
     assert.equal(await target.locator('.eyebrow').count(),0);
     assert.equal(await root.locator('[data-bid="wwk-home"]').count(),0);
     assert.equal(await root.locator('[data-bid="text-6"]').count(),0);
     assert.equal(await root.locator('.benefits li').count(),3);
     assert.equal(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+2),true,'overflow');
     for(const sel of ['.hero-title','.subtitle','.primary']){
       assert.equal(await target.locator(sel).evaluate(n=>{
          const rect=n.getBoundingClientRect(),box=n.closest('.hero').getBoundingClientRect();
          return rect.top>=box.top-1&&rect.bottom<=box.bottom+1&&rect.left>=box.left-1&&rect.right<=box.right+1;
       }),true,'clipped '+sel);
     }
     await target.locator('.primary').click();await p.locator('#shop-main h1').first().waitFor();
     assert.equal(new URL(p.url()).pathname,'/v6-0'+x.href);assert.equal(await p.locator('article.fv61-home').count(),0);
   }
 };
 let stage='start';
 try{
   const state=await rpc('read'),pages=structuredClone(state.active);
   for(const l of Object.keys(edits)){
     const page=pages[l];
     Object.assign(hero(page),edits[l],{image:image(page).image});
     page.blocks=page.blocks.filter(b=>!['wwk-home','text-6'].includes(b.id));
   }
   stage='draft';const saved=await rpc('save',{version:state.version,pages});
   await home('en');await check('en',false);
   stage='publish';const published=await rpc('publish',{version:saved.version});
   for(const [w,l] of [[1440,'en'],[390,'nl'],[1440,'nl'],[320,'en'],[768,'nl']]){
     stage=l+' '+w;await p.setViewportSize({width:w,height:820});await home(l);await check(l,true);
   }
   stage='undo';await rpc('undo',{version:published.version});
   for(const l of Object.keys(edits)){await home(l);await check(l,false)}
   assert.deepEqual(failures,[]);
   console.log('OK published replacement image, alt, heading, subtitle and CTA, removed reviews and benefit, hidden hotspots, restored originals EN/NL.');
 }catch(e){console.error('FAIL',stage,e.name,e.stack?.match(/media\.cjs:\d+/)?.[0], e.code==='ERR_ASSERTION'?e.message.split('\n')[0].slice(0,95):'',failures);throw e}
 finally{await close()}
})().then(()=>process.exit(0)).catch(()=>process.exit(1));
