'use strict';
// In-memory Holomed PHP CMS only, no external site or customer data.
const {setup}=require('./fixture.cjs');
const assert=require('node:assert/strict');
const baseline=process.argv.includes('--baseline');
(async()=>{
 const {p,open,go,close,events,failures}=await setup({width:1440});
 let stage='start';
 const rpc=async(area,op,body={})=>{
   const args=area==='home'?{id:'home'}:{section:'layout'};
   const response=await go('cms.php',{op,...args,...body});
   assert.equal(response.status,200,area+' '+op);
   const payload=JSON.parse(response.body);return area==='home'?payload.state:payload;
 };
 const home=lang=>open(lang==='nl'?'/nl/':'/');
 const mark=(kind,lang)=>'Check61 '+kind+' '+lang.toUpperCase();
 const set=(p,k,l)=>p[k]=mark(k,l);
 const probe=async(l,pub)=>{
   const main=await p.locator('#shop-main').textContent(),nav=await p.locator('header.elementor').textContent(),foot=await p.locator('footer.elementor').textContent();
   for(const k of ['heading','text','label','promise','story','feature'])assert.equal(main.includes(mark(k,l)),pub,k+' '+l);
   for(const k of ['notice','desktop','mobile'])assert.equal(nav.includes(mark(k,l)),pub,k+' '+l);
   for(const k of ['rights','infoTitle','serviceTitle'])assert.equal(foot.includes(mark(k,l)),pub,k+' '+l);
   assert.equal((await p.title()).includes(mark('seo',l)),pub,'SEO');
   assert.equal((await p.locator('header .e-search-input').first().getAttribute('placeholder')).includes(mark('search',l)),pub,'search');
   assert.equal(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+2),true,'overflow');
   if(!baseline){assert.equal(await p.locator('.fv61-home').count(),1);assert.equal(await p.locator('#fv61-header').count(),1);}
 };
 try{
  stage='read';
  const page=await rpc('home','read'),layout=await rpc('layout','read'),pages=structuredClone(page.active),panels=structuredClone(layout.pages);
  for(const l of ['en','nl']){
    const b=pages[l].blocks,hero=b.find(x=>x.type==='hero');
    for(const k of ['heading','text','label'])set(hero,k,l);
    pages[l].seoTitle=mark('seo',l);
    const leaf=n=>n.type==='text'?n:(n.content||[]).map(leaf).find(Boolean);
    for(const [id,k] of [['text-4','promise'],['text-9','feature'],['text-13','story']]){
     const first=leaf(b.find(x=>x.id===id).doc);first.text=mark(k,l)+' '+first.text;
    }
    const {header,menu,footer}=panels[l];
    for(const k of ['notice','search'])set(header,k,l);
    for(const k of ['desktop','mobile'])menu[k][0].label=mark(k,l);
    for(const k of ['rights','infoTitle','serviceTitle'])set(footer,k,l);
  }
  stage='save';
  const pd=await rpc('home','save',{version:page.version,pages});
  const ld=await rpc('layout','save',{version:layout.version,pages:panels});
  stage='draft not public';
  await home('en');await probe('en',false);
  stage='publish';
  const pp=await rpc('home','publish',{version:pd.version}),lp=await rpc('layout','publish',{version:ld.version});
  for(const [w,l] of [[1440,'en'],[390,'nl'],[1440,'nl'],[320,'en']]){
   stage='published '+l+' '+w;await p.setViewportSize({width:w,height:890});await home(l);await probe(l,true);
  }
  stage='undo';
  await rpc('layout','undo',{version:lp.version});await rpc('home','undo',{version:pp.version});
  for(const l of ['en','nl']){await home(l);await probe(l,false)}
  assert.deepEqual(failures,[]);
  console.log('OK in-memory CMS draft stays private, publish, check homepage, benefits, featured, story, header, menu, footer and SEO, undo both languages and sizes.');
 }catch(e){console.error('FAIL',stage,e.name,e.stack?.match(/cms\.cjs:\d+/)?.[0], e.code==='ERR_ASSERTION'?e.message.split('\n')[0].slice(0,95):'',failures);throw e}
 finally{await close()}
})().then(()=>process.exit(0)).catch(()=>process.exit(1));
