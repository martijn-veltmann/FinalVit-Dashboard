const {chromium}=require('playwright-core'),assert=require('node:assert/strict')
const origin='https://new.finalvit.com'
;(async()=>{
 const b=process.env.FV_ENGINE==="webkit"?await require("playwright-core").webkit.launch({headless:true,executablePath:process.env.FV_WEBKIT}):await chromium.launch({executablePath:process.env.HOME+'/Library/Caches/ms-playwright/chromium_headless_shell-1187/chrome-mac/headless_shell',args:['--disable-background-networking']})
 try{

 const fs=require('node:fs'),path=require('node:path')
 const dir=process.env.FV_PROOF||'bewijs'
 fs.mkdirSync(dir,{recursive:true})
 const webkit=process.env.FV_ENGINE==='webkit',screen=webkit?'mobiel':'desktop'
 const results=[]
 for(const lang of ['nl','en'])for(const kind of process.env.FV_KIND?[process.env.FV_KIND]:['varianten','checkout']){
 const stem=path.join(dir,lang+'-'+screen+'-'),viewport={width:webkit?390:1420,height:webkit?844:920}
 const ctx=await b.newContext({viewport,isMobile:webkit,hasTouch:webkit,serviceWorkers:'block',...(process.env.FV_RECORD==='1'&&lang==='nl'&&!webkit?{recordVideo:{dir,size:viewport}}:{})})
 const p=await ctx.newPage(), network=[],errors=[]
 await ctx.route('**/*',async r=>{
  const req=r.request(),u=new URL(req.url())
  if(u.origin===origin){
   if(req.method()==='GET')return r.continue()
   if(req.method()==='POST'){
    const act=req.postDataJSON().act
    if(['/v6-0/etalage.php','/v6-0/korting64.php'].includes(u.pathname)&&['store','reviews','basket','quote'].includes(act)&&!/(?:street|example\.invalid|email|address|postcode)/i.test(req.postData()||''))return r.continue()
    if(u.pathname==='/v6-0/account65.php'&&['sam','robin'].includes(req.postDataJSON().sample)&&['recognise','signIn','leave'].includes(act))return r.continue()
    if(u.pathname==='/v6-0/adres65.php'&&req.postData()==='{"postcode":"1011PN","number":"1"}')return r.continue()
   }
  }
  errors.push('blocked');return r.abort()
 })
 p.setDefaultTimeout(13000)
 p.on('response',r=>{if(/(adres65|account65)\.php/.test(r.url()))network.push([r.request().postDataJSON().act||'pdok',r.status()])})
 p.on('pageerror',e=>errors.push(e.name))

 const files=[],logs=[]
 p.on('response',resp=>{const u=new URL(resp.url());if(u.origin!==origin||resp.status()>=400)errors.push([u.pathname.slice(0,100),resp.status()]);if(resp.request().method()==='POST')logs.push([u.pathname,resp.request().postDataJSON().act||'address',resp.status()])})
 const open=async route=>{
  const resp=await p.goto(origin+route,{waitUntil:'domcontentloaded'})
  assert.equal(resp.status(),200)
  await p.waitForSelector('#fv62-footer .fv60-release',{state:'attached'})
  assert((await p.locator('#fv62-footer .fv60-release').first().textContent()).includes('6.5.3'))
 }
 const shot=async n=>{
  await p.evaluate(()=>document.fonts.ready)
  await p.mouse.move(1,1)
  await p.waitForTimeout(p.video()?1180:420)
  if(/^(taste|plus|basket|five|home|wero)/.test(n)){
   await p.waitForFunction(()=>Array.from(document.images).filter(i=>{const b=i.getBoundingClientRect();return b.width>60&&b.height>50&&b.top<innerHeight&&b.bottom>0&&b.left<innerWidth&&b.right>0&&getComputedStyle(i).visibility!=='hidden'}).every(i=>i.complete&&i.naturalWidth>0),undefined,{timeout:8500})
  }
  const u=new URL(p.url())
  assert.equal(u.origin,origin)
  assert(!u.pathname.includes('/v6-0/'))
  assert(!await p.locator('#note:visible').count())
  await p.screenshot({path:stem+n+'.png'})
  files.push([n,u.pathname])
 }
 try{
  if(kind==='varianten')await require('./qa/home653.cjs').check(p,open,lang==='nl',shot)
  else{
   await require('./qa/payment653.cjs').payment(p,open,lang==='nl',shot)
   assert(network.some(([a,s])=>a==='pdok'&&s===200))
   assert(network.some(([a,s])=>a==='signIn'&&s===200))
   assert(logs.some(([,a,s])=>a==='quote'&&s===200))
  }
  assert.deepEqual(errors,[])
  const item={lang,screen,kind,viewport,at:new Date().toISOString(),files,network,logs,errors}
  results.push(item)
  fs.writeFileSync(stem+kind+'.json',JSON.stringify(item,null,2))
  console.log('verified',lang,screen,kind,files.length,network)
 }catch(e){
  console.error(lang,screen,kind,files.at(-1),errors.slice(0,3),e.message.slice(0,260),e.stack?.match(/\w+653.cjs:\d+/g));process.exitCode=1
  await p.screenshot({path:'stop-'+screen+kind+'.png'}).catch(()=>{})
 }finally{
  const v=p.video()
  await ctx.close()
  if(v)fs.renameSync(await v.path(),stem+kind+'.webm')
 }
 }
 }finally{await b.close()}
})().catch(err=>{console.error(err.message.slice(0,400),err.stack?.match(/\w+653.cjs:\d+/g));process.exitCode=1})
