'use strict';
// Add the five exact photo products to one local basket, preserving the two flavours.
const {setup}=require('./fixture.cjs');
const assert=require('node:assert/strict');
const keys=['11838','11853','10744','10739','11834'];
(async()=>{
 const {p,open,close,failures}=await setup({width:1920,height:1080});
 let stage='start';
 try{
   for(const [l,width] of [['en',1920],['nl',390]]){
     await p.setViewportSize({width,height:width>700?1080:844});
     await open(l==='en'?'/':'/nl/');
     p.setDefaultTimeout(4800);
     const cart={}, bag=p.locator('#fv64 dialog[open]');
     for(const [index,key] of keys.entries()){
       stage=l+' bottle '+key;
       await p.locator('.fv61-home .hero a.bottle').nth(index).click();
       if(index>=3)assert.equal(await p.inputValue('#pa_taste'),[['chocolate','chocolade'],['neutral','neutraal']][index-3][Number(l==='nl')]);
       stage+=' add';
       await p.locator('.fv-add button:visible').first().click();
       cart[key]=1;await bag.waitFor();
       assert.deepEqual(await bag.locator('[data-qty]').evaluateAll(ls=>Object.fromEntries(ls.map(n=>[n.dataset.qty,+n.value]))),cart);
       await p.keyboard.press('Escape');
       await p.locator('#fv61-header .fh-logo').click();
     }
     stage='checkout '+l;
     await p.locator('#fv61-header .fv-cart').click();
     await bag.locator('[data-a=goCheckout]').click();await p.locator('#fv64 #addressForm').waitFor();
     assert.deepEqual(await p.locator('#root [data-qty]').evaluateAll(ls=>Object.fromEntries(ls.map(n=>[n.dataset.qty.slice(1),+n.value]))),cart);
     assert.equal(await p.inputValue('#fv64 [name=ship-country]'),'');
     assert.deepEqual(failures,[]);
     console.log('OK',l,width,'five pictured items in one basket from hero to checkout, chocolate and neutral selected.');
     await p.evaluate(()=>{sessionStorage.clear();localStorage.clear()});
   }
 }catch(e){console.error('FAIL',stage,e.name,e.stack?.match(/variants\.cjs:\d+/)?.[0], e.code==='ERR_ASSERTION'?e.message.split('\n')[0].slice(0,95):'',failures);throw e}
 finally{await close()}
})().then(()=>process.exit(0)).catch(()=>process.exit(1));

