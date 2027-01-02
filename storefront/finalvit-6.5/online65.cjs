const {chromium}=require('playwright-core'),assert=require('node:assert/strict')
const origin='https://new.finalvit.com'
;(async()=>{
 const b=process.env.FV_ENGINE==="webkit"?await require("playwright-core").webkit.launch({headless:true,executablePath:process.env.FV_WEBKIT}):await chromium.launch({executablePath:process.env.HOME+'/Library/Caches/ms-playwright/chromium_headless_shell-1187/chrome-mac/headless_shell',args:['--disable-background-networking']})
 try{
 for(const lang of ['nl','en']){
 const ctx=await b.newContext({viewport:{width:lang==='nl'?390:1280,height:950},serviceWorkers:'block'})
 const p=await ctx.newPage(), network=[],errors=[]
 await ctx.route('**/*',async r=>{
  const req=r.request(),u=new URL(req.url())
  if(u.origin===origin){
   if(req.method()==='GET')return r.continue()
   if(req.method()==='POST'){
    const act=req.postDataJSON().act
    if(['/v6-0/etalage.php','/v6-0/korting64.php'].includes(u.pathname)&&['store','reviews','basket','quote'].includes(act)&&!/(?:street|example\.invalid|email|address|postcode)/i.test(req.postData()||''))return r.continue()
    if(u.pathname==='/v6-0/account65.php'&&['sam','robin'].includes(req.postDataJSON().sample)&&['recognise','signIn','join','drop','leave'].includes(act))return r.continue()
    if(u.pathname==='/v6-0/adres65.php'&&req.postData()==='{"postcode":"1011PN","number":"1"}')return r.continue()
   }
  }
  errors.push('blocked');return r.abort()
 })
 p.setDefaultTimeout(13000)
 p.on('response',r=>{if(/(adres65|account65)\.php/.test(r.url()))network.push([r.request().postDataJSON().act||'pdok',r.status()])})
 p.on('pageerror',e=>errors.push(e.name))
 const l=s=>p.locator('#fv64 '+s).first(),btn=a=>l('[data-a='+a+']:visible').click(),wait=s=>l(s).waitFor(),mail=v=>l('#fv-email65').fill(v+'@example.invalid')
 try{
 await p.goto(origin+(lang==='nl'?'/nl/afrekenen/':'/checkout/')+'?cart=%7B%2211838%22%3A2%7D',{waitUntil:'domcontentloaded'})
 await wait('#addressForm');await mail('robin');await wait('#demoPass65')
 assert.equal(await p.locator('#fv64 [data-a=guest65],#fv64 .guest651,#fv64 [data-a=forward]:visible').count(),0)
 await p.evaluate(()=>document.fonts.ready);await p.mouse.move(0,0);await p.waitForTimeout(210)
 await p.screenshot({path:'online-'+(process.env.FV_ENGINE||'chromium')+'-'+lang+'-login.png'})
 await btn('login65');await wait('.member65')
 await wait('.delivery');await btn('leave65');await l('#address65').waitFor({state:'hidden'})
 await mail('sam');await wait('#address65')
 {
  await btn('sample');await wait('#join65')
  await l('[name=ship-number]').fill('');await l('[name=ship-zip]').fill('1011 PN');await l('[name=ship-number]').fill('1');await wait('[name=ship-city][data-verified]')
  assert.equal(await p.locator('#fv64 .addressTick651:visible').count(),4)
  const success=await l('[name=ship-street]').inputValue()==='Amstel'&&await l('[name=ship-city]').inputValue()==='Amsterdam'
  assert(success);console.log('PDOK city hall',success);await wait('.delivery');assert(await l('[data-a=forward]:visible').isDisabled())
  await p.evaluate(()=>document.fonts.ready)
  await l('[name=ship-zip]').blur()
  await l('[name=ship-zip]').evaluate(n=>n.scrollIntoView({block:'start'}));await p.evaluate(()=>window.scrollBy(0,-48))
  await p.screenshot({path:'online-'+(process.env.FV_ENGINE||'chromium')+'-'+lang+'-address.png'})
  const a=await l('.account651').boundingBox(),g=await l('.guest651').boundingBox()
  assert(a&&g&&a.y===g.y&&a.height===g.height&&Math.abs(a.x+a.width-g.x)<1)
  await l('.guest651').evaluate(n=>n.scrollIntoView({block:'center'}));await p.screenshot({path:'online-'+(process.env.FV_ENGINE||'chromium')+'-'+lang+'-choice.png'})
 }
 await btn('sample');await wait('#join65');await wait('.delivery');await wait('[name=ship-city][data-verified]')
 assert(await l('[data-a=forward]:visible').isDisabled())
 assert.equal(await p.locator('#fv64 input[name=orderMode65]:checked').count(),0)
 await l('.guest651').click();assert(await l('[data-a=forward]:visible').isEnabled());assert(!await l('#demoPass65').isVisible())
 await l('#join65').check();await wait('#demoPass65');assert(!await l('#guestOrder65').isChecked());await btn('forward');await wait('.methods')
 assert(await l('[data-a=forward]:visible').isDisabled())
 await btn('prev');await l('.member65 summary').click();await btn('delete65');await btn('drop65');await l('.member65').waitFor({state:'hidden'})
 await mail('sam');await wait('#address65')
 assert(!errors.length)
 console.log(lang,'OK',network)
 }catch(e){console.error(lang,network,errors,e.message.slice(0,200),e.stack?.match(/online65.cjs:\d+/)?.[0]);process.exitCode=1}
 await ctx.close()
 }
 }finally{await b.close()}
})()
