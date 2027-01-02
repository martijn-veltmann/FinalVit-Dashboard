const assert=require('node:assert/strict'),{setup}=require('./fixture.cjs');
(async()=>{
 const {p,open,close,events,failures}=await setup({width:402,height:874,initialRole:'guest',debug:true});
 try {
 for(const [url,key] of [
 ['/','main .fv61-home, .fv61-home'],['/nl/','.fv61-home'],['/nl/merk/green-pasture/','.fc63'],['/shop/','.fc63'],['/nl/product/levertraan-boterolie-gel-green-pasture/?attribute_pa_taste=chocolade','.fp63'],['/product/cod-liver-oil-butter-oil-gel-green-pasture/','.fp63'],['/nl/afrekenen/?cart=%7B%2211838%22%3A1%7D','#ship-fields'],['/checkout/?cart=%7B%2211838%22%3A1%7D','#ship-fields']]){
   await open(url);
   assert.equal(new URL(p.url()).hostname,'new.finalvit.com');
   await p.locator(key).first().waitFor({state:'visible',timeout:4500});
   assert.equal(await p.locator('#fvlogin:visible,#restart60:visible').count(),0);
   const layout=await p.evaluate(()=>[innerWidth,document.documentElement.scrollWidth,String(document.body.innerText).includes('Holomed'),document.querySelector('.fv60-release')?.innerText]);
   assert.equal(layout[2],false);assert(layout[1]<=layout[0]+2);assert(layout[3].includes('6.3'));
   console.log(url.split('?')[0],layout);
 }
 assert(events.every(e=>e.startsWith('public ')));
 assert.deepEqual(failures,[]);
 }finally{await close()}
})().then(()=>process.exit(0)).catch(e=>{console.error(e.message.slice(0,320),e.stack?.match(/mobile\.cjs:\d+/)?.[0]);process.exit(1)})
