const {chromium}=require('playwright-core'),assert=require('node:assert/strict')
const origin='https://new.finalvit.com'
;(async()=>{
 const b=process.env.FV_ENGINE==="webkit"?await require("playwright-core").webkit.launch({headless:true,executablePath:process.env.FV_WEBKIT}):await chromium.launch({executablePath:process.env.HOME+'/Library/Caches/ms-playwright/chromium_headless_shell-1187/chrome-mac/headless_shell',args:['--disable-background-networking']})
 try{
 for(const lang of ['nl','en'])for(const role of ['guest','member','join']){
 const ctx=await b.newContext({viewport:{width:lang==='nl'?390:1280,height:950},serviceWorkers:'block'})
 const p=await ctx.newPage(), network=[],errors=[]
 await ctx.route('**/*',async r=>{
  const req=r.request(),u=new URL(req.url())
  if(u.origin===origin){
   if(req.method()==='GET')return r.continue()
   if(req.method()==='POST'){
    const act=req.postDataJSON().act
    if(['/v6-0/etalage.php','/v6-0/korting64.php'].includes(u.pathname)&&['store','reviews','basket','quote'].includes(act)&&!/(?:street|example\.invalid|email|address|postcode)/i.test(req.postData()||''))return r.continue()
    if(u.pathname==='/v6-0/account65.php'&&['sam','robin'].includes(req.postDataJSON().sample)&&['recognise','signIn','join'].includes(act))return r.continue()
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
 await p.goto(origin+(lang==='nl'?'/nl/afrekenen/':'/checkout/')+'?cart=%7B%2211838%22%3A1%7D',{waitUntil:'domcontentloaded'})
 await wait('#addressForm')
 if(role==='member'){
   await mail('robin');await wait('#demoPass65');await btn('login65');await wait('.member65')
 }else{
   await btn('sample');await wait('#join65');await wait('[name=ship-city][data-verified]')
   await l(role==='guest'?'.guest651':'.account651').click()
   if(role==='join')await wait('#joinPw65')
 }
 await wait('.delivery')
 await wait('[data-a=forward]:visible:enabled')
 await btn('forward');await wait('.methods')
 if(role==='member')await l('input[value=card]').check()
 await wait('[data-a=forward]:visible:enabled')
 const total=()=>l('.total:visible').innerText().then(s=>Number(s.replace(/\D/g,'')))
 const expected=await total()
 assert.equal(expected,4945)
 await btn('forward');await wait('dialog[open] [data-a=simSuccess]');await btn('simSuccess')
 await wait('#receipt654')
 assert.equal(await l('[data-order654]').innerText(),'T-10001')
 assert.equal(await total(),expected)
 assert.equal(new URL(p.url()).hash,lang==='nl'?'#bevestiging':'#confirmation')
 assert.equal(ctx.pages().length,1)
 assert(network.every(row=>row[1]===200))
 assert.deepEqual(errors,[])
 console.log(lang,role,'verified',expected,network.map(a=>a[0]).join(','))
 }catch(e){console.error(lang,role,network,errors,e.message.slice(0,200),e.stack?.match(/accounts654.cjs:\d+/)?.[0]);process.exitCode=1;await p.screenshot({path:'stop-'+role+lang+'.png'})}
 await ctx.close()
 }
 }finally{await b.close()}
})()
