const {setup}=require('./fixture.cjs'),fs=require('fs'),assert=require('node:assert/strict');(async()=>{
const {p,open,failures,close}=await setup({width:1366,height:920,debug:true,maxVisits:220});try{
for(const [lang,w] of [['nl',390],['en',1440],['nl',320],['en',1024]]){
await p.setViewportSize({width:w,height:820});
await open(lang==='nl'?'/nl/product/levertraan-boterolie-gel-green-pasture/':'/product/cod-liver-oil-butter-oil-gel-green-pasture/');
await p.evaluate(()=>document.fonts.ready);
const b=p.locator('.fv-add button').first();assert(await b.evaluate(el=>el.classList.contains('single_add_to_cart_button')));
await p.locator('#pa_taste').selectOption({label:lang==='nl'?'Chocolade':'Chocolate'});
await p.locator('.fv-gallery .next').click();await p.locator('.fv-gallery .prev').click();
for(let i=0;i<2;++i)await p.locator('.fp-step').last().click();
assert.equal(await p.locator('.fv-add .qty').first().inputValue(),'3');
await p.locator('.fp-step').first().click();assert.equal(await p.locator('.fv-add .qty').first().inputValue(),'2');
assert.equal(await p.locator('.fp-step').first().inputValue(),'−');
await p.locator('.fp-jump').first().click();assert(await p.evaluate(()=>document.activeElement?.tagName==='H2'));
await b.scrollIntoViewIfNeeded();await p.screenshot({path:`proof63${w}.png`});await b.click();
await p.locator('dialog[open] .j-bag').waitFor();
console.log(lang,w,await p.locator('dialog[open] .j-bag [data-qty]').first().inputValue(),await p.evaluate(()=>document.documentElement.scrollWidth));
}
console.log(failures.slice(0,5));
}finally{await close()}})().then(()=>process.exit()).catch(e=>{console.error(e);process.exit(1)})
