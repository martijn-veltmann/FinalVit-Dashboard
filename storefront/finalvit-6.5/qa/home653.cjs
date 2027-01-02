'use strict'
const {setup}=require('./fixture.cjs'), assert=require('node:assert/strict')
async function check(p,open,nl,shot=async()=>{}){
 const home=nl?'/nl/':'/',bag=p.locator('#fv64 dialog[open]').first()
 const checked=[], paths=[]
 await open(home)
 const abs=()=>p.locator('a[href^="https://new.finalvit.com"]').count()
 assert.equal(await abs(),0)
 const plus=p.locator('.shelf a.pc-action')
 const links=await plus.evaluateAll(es=>es.map(e=>e.getAttribute('href')))
 assert(links.length>=2)
 for(let i=0;i<links.length;i++){
   const a=plus.nth(i),path=links[i]
   assert.equal(await a.locator('xpath=ancestor::li[1]').locator('a.product').first().getAttribute('href'),path)
   assert(path.startsWith(nl?'/nl/product/':'/product/'))
   await a.evaluate(e=>e.scrollIntoView({block:'center',inline:'center',behavior:'instant'}))
   await shot('plus'+i)
   await a.click()
   assert.equal(new URL(p.url()).pathname,path)
   assert.equal(await p.locator('#note:visible').count(),0)
   const select=p.locator('#pa_taste')
   await select.waitFor()
   const values=await select.locator('option:not(:disabled)').evaluateAll(es=>es.map(e=>e.value).filter(Boolean))
   assert(values.length)
   for(const v of values){
    await select.selectOption(v)
    const button=p.locator('.fv-add button:visible').first()
    if(v===values[0]){await select.evaluate(e=>e.scrollIntoView({block:'center',behavior:'instant'}));await shot('taste'+i)}
    await button.click();await bag.waitFor()
    assert.equal(await bag.locator('[data-qty]').count(),checked.length+1)
    assert.equal(await p.locator('#note:visible').count(),0)
    checked.push(v);if(checked.length===5)await shot("five")
    await p.keyboard.press('Escape');await bag.waitFor({state:'hidden'})
   }
   await p.locator('#fv61-header .fh-logo').click()
   await plus.first().waitFor()
 }
 assert(checked.length>=5)
 await p.locator('#fv61-header .fv-cart').click()
 await bag.locator('[data-a=goCheckout]').click()
 await p.locator('#fv64 #addressForm').waitFor()
 assert.equal(new URL(p.url()).pathname,nl?'/nl/afrekenen/':'/checkout/')
 for(const route of nl?['/nl/klantenservice/','/nl/contact-nl/']:['/customer-support/','/contact/']){
   await open(route)
   assert.equal(await abs(),0)
   const icons=p.locator('.elementor-icon-box-wrapper a.elementor-icon[href]:visible')
   const targets=await icons.evaluateAll(es=>es.map(e=>e.closest('a').getAttribute('href')))
   for(const path of new Set(targets.filter(x=>/\/(bestellen|levering|ordering|delivery)\/$/.test(x)))){
     await p.locator('.elementor-icon-box-wrapper a[href="'+path+'"]:visible').first().click()
     assert.equal(new URL(p.url()).pathname,path)
     assert.equal(await p.locator('#note:visible').count(),0)
     paths.push(path)
     await p.goBack();await p.locator('.elementor-icon-box-wrapper').first().waitFor()
   }
 }
 await shot('support')
 console.log(nl?'NL':'EN',links,checked,paths)
}
module.exports={check}
if(require.main===module)(async()=>{
 for(const nl of [false,true]){
   const {p,open,failures,close}=await setup({width:process.env.FV_ENGINE==='webkit'?390:1390,height:895,initialRole:'guest'})
   try{p.setDefaultTimeout(5000);await check(p,open,nl);assert.deepEqual(failures,[])}
   finally{await close()}
 }
})().then(()=>process.exit(0)).catch(e=>{console.error(e.message.slice(0,420),e.stack?.match(/home653.cjs:\d+/)?.[0]);process.exit(1)})
