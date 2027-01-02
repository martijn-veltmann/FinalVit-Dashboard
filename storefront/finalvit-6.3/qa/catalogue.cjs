
const {setup}=require('./fixture.cjs'), assert=require('node:assert/strict');
(async()=>{
 const {p,open,go,close,events,failures}=await setup({width:1366,initialRole:'guest',debug:true});
 try {
 const list=JSON.parse((await go('cms.php',{op:'list'})).body).items;
 for(const id of ['shop','brand-green-pasture','product-10726']){
   const item=list.find(x=>x.id===id);
   const rpc=async(op,v={})=>{const r=await go('cms.php',{id,op,...v});assert.equal(r.status,200,id+' '+op);return JSON.parse(r.body).state};
   const active=await rpc('read'), pages=structuredClone(active.active);
   for(const l of ['nl','en']){
     pages[l].title='FV63 '+l.toUpperCase();
     pages[l].seoTitle='FV63 SEO '+l.toUpperCase();
   }
   const check=async visible=>{
    for(const l of ['nl','en']){
     await p.setViewportSize({width:l==='en'?390:1366,height:840});
     await open(item.paths[l]);
     assert.equal((await p.locator('#shop-main h1').first().innerText()).includes(pages[l].title),visible,id+' title');
     assert.equal((await p.title()).includes(pages[l].seoTitle),visible,id+' SEO');
     assert(await p.locator(item.kind==='product'?'.fp63 .fv-add':'.fc63 li.product').first().isVisible());
    }
   };
   const draft=await rpc('save',{version:active.version,pages});
   await check(false);
   const pub=await rpc('publish',{version:draft.version});await check(true);
   await rpc('undo',{version:pub.version});await check(false);
   console.log(id,'NL and EN draft, publication and undo OK');
 }
 assert.deepEqual(failures,[]);
 assert(events.every(e=>e.startsWith('public ')));
 }finally{await close()}
})().then(()=>process.exit(0)).catch(e=>{console.error(e.message.slice(0,200),e.stack?.match(/catalogue\.cjs:\d+/)?.[0]);process.exit(1)})
