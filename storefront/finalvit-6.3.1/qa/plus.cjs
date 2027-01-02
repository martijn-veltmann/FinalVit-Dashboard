
 const {setup}=require('./fixture.cjs'), assert=require('node:assert/strict')
 ;(async()=>{const {p,open,go,close,failures}=await setup({width:1366,height:900,initialRole:'guest'})
 try{
 const rpc=async(op,opts={})=>{
 const r=await go('cms.php',{op,id:'home',...opts})
 assert.equal(r.status,200,op)
 return JSON.parse(r.body).state}
 const cms=await rpc('read'),pages=structuredClone(cms.active)
 for(const l of ['en','nl'])pages[l].blocks.push({type:'products',id:'cards-test',heading:'QA',items:['11838','10739','11851','11834'].map(group=>({group}))})
 const draft=await rpc('save',{version:cms.version,pages})
 const pub=await rpc('publish',{version:draft.version})
 const visit=async(route,w)=>{await p.setViewportSize({width:w,height:874});await open(route)}
 for(const l of ['nl','en']){
  const nl=l==='nl',route=nl?'/nl/':'/',brand=nl?'/nl/merk/green-pasture/':'/brand/green-pasture/'
  await visit(route,402)
  const grid=p.locator('[data-bid="cards-test"]')
  await grid.scrollIntoViewIfNeeded()
  await grid.locator('img').evaluateAll(imgs=>Promise.all(imgs.map(el=>{el.loading='eager';return el.decode()})))
  assert.equal(await grid.locator('img').count(),4)
  if(nl)await grid.screenshot({path:'test-cms-ready.png'})
  await grid.locator('.pc-action').nth(1).click()
  await p.waitForSelector('#pa_taste')
  assert.equal(await p.locator('#pa_taste').first().inputValue(),nl?'chocolade':'chocolate')
  await visit(brand,402)
  const flavour=p.locator('li.fvpc.product-type-variable .pc-action').first()
  assert.match(await flavour.getAttribute('aria-label'),nl?/Kies smaak/i:/Choose flavour/i)
  await flavour.click()
  await p.waitForSelector('#pa_taste')
  assert.equal(await p.locator('#sheet[open]').count(),0)
  await visit(brand,402)
  const product=p.locator('.fvpc:has([data-key="11838"])').first()
  await product.locator('.pc-fav').click()
  assert.equal(await product.locator('.pc-fav').getAttribute('aria-pressed'),'true')
  await product.locator('.pc-fav').click()
  assert.equal(await product.locator('.pc-fav').getAttribute('aria-pressed'),'false')
  await product.locator('.pc-action svg').click()
  await p.locator('dialog[open] [data-qty="11838"]').first().waitFor()
  console.log(l,'mobile, favourite, flavour, plus and basket OK')
  await visit(route,process.env.FV_ENGINE?402:1440)
  const first=p.locator('.shelf .pc-action').first()
  assert.equal(await first.getAttribute('data-key'),'11838')
  await first.click()
  await p.locator('dialog[open] [data-qty="11838"]').first().waitFor()
 }
 await rpc('undo',{version:pub.version})
 for(const [route,w] of [['/checkout/',1366],['/nl/afrekenen/',375]]){
  await visit(route,w)
  const toggle=p.locator('button[data-act=picker]').first()
  if(!await p.locator('.picker #results').count()&&await toggle.isVisible())await toggle.click()
  const b=p.locator('.pick-action button[data-act=add]:enabled').first()
  await b.waitFor()
  const ok=await b.evaluate(el=>getComputedStyle(el,'::before').content.includes('+')&&!!el.getAttribute('aria-label')&&el.offsetWidth===42&&document.documentElement.scrollWidth<=innerWidth+2)
  assert(ok,'item picker '+route)
  console.log('Picker plus OK',route)
 }
 assert.deepEqual(failures,[])
 }finally{await close()}})().then(()=>process.exit(0)).catch(e=>{console.error(e.message.slice(0,320),e.stack?.match(/plus\.cjs:\d+/)?.[0]);process.exit(1)})

