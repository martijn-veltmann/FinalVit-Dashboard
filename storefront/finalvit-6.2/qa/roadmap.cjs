const {setup}=require('./fixture.cjs'), assert=require('node:assert/strict');
(async()=>{
 const {p,open,close,failures}=await setup({width:1366,height:870});
 try{
  await open('/nl/');
  await p.locator('.hero a.pin').nth(1).click();
  assert.equal(await p.inputValue('#pa_taste'),'chocolade');
  await p.locator('.fv-add button:visible').first().click();
  const bag=p.locator('dialog[open] .j-bag');
  await bag.locator('.j-primary').click();await p.locator('#ship-fields').waitFor();
  for(const l of ['nl','en']){
   if(l==='en'){await p.locator('#fv61-header .lang-active').click();await p.locator('#fv61-header .lang-dropdown a:not(.active)').first().click();await p.waitForFunction(()=>document.documentElement.lang.startsWith('en')&&document.querySelector('#ship-fields'))}
   await p.locator('[data-qty]').first().waitFor();
   const txt=(await p.locator('body').innerText()).split('\n').filter(t=>/choco|liver oil|Levertraan/i.test(t));
   console.log(l,txt.slice(0,2));assert(txt.some(t=>t.includes(l==='nl'?'Chocolade':'Chocolate')));
   assert.equal(await p.locator('[data-qty]').first().inputValue(),'1');
   assert.equal(await p.inputValue('#destination'),'');
  }
  assert.deepEqual(failures,[]);
 }finally{await close()}
})().then(()=>process.exit(0)).catch(e=>{console.log(e.name,e.stack?.match(/roadmap\.cjs:\d+/)?.[0]);process.exit(1)});
