const {chromium}=require('playwright-core'),assert=require('node:assert/strict')
const origin='https://new.finalvit.com'
;(async()=>{
 const b=await chromium.launch({executablePath:process.env.HOME+'/Library/Caches/ms-playwright/chromium_headless_shell-1187/chrome-mac/headless_shell',args:['--disable-background-networking']})
 try {
 for(const [lang,width] of [['nl',390],['en',1280],['nl',1280],['en',390]]){
  const nl=lang==='nl'
  const ctx=await b.newContext({viewport:{width,height:1100},isMobile:width<600,hasTouch:width<600,reducedMotion:'reduce',serviceWorkers:'block'})
  const f=[]
  await ctx.route('**/*',async r=>{
    const req=r.request(),u=new URL(req.url())
    if(u.origin===origin){
      if(req.method()==='GET')return r.continue()
      if(req.method()==='POST'&&u.pathname==='/v6-0/adres65.php'&&req.postData()==='{"postcode":"1011PN","number":"1"}')return r.continue()
      if(req.method()==='POST'&&u.pathname==='/v6-0/account65.php'&&req.postDataJSON().act==='recognise'&&req.postDataJSON().sample==='sam')return r.continue()
      if(req.method()==='POST'&&['/v6-0/etalage.php','/v6-0/korting64.php'].includes(u.pathname)&&!/(?:street|example\.invalid|email|address|postcode)/i.test(req.postData()||'')&&['store','reviews','basket','quote'].includes(req.postDataJSON().act))return r.continue()
    }
    f.push('blocked '+req.method()+(u.origin===origin?u.pathname:' external'))
    await r.abort()
  })
  const p=await ctx.newPage()
  p.setDefaultTimeout(15500)
  p.on('pageerror',e=>f.push(e.name))
  const brand=nl?'/nl/merk/green-pasture/':'/brand/green-pasture/'
  const home=nl?'/nl/':'/'
  await p.goto(origin+home,{waitUntil:'domcontentloaded'})
  const f1=sel=>p.locator(sel).first(),click=sel=>f1(sel).click()
  await f1('.shelf').waitFor()
  await click(width<600?'.fh-burger .elementor-menu-toggle':'.fh-desktop>ul>li>a')
  await f1(width<600?'.fh-burger nav.fv-open a':'.fh-desktop .fv-open-root .sub-menu a').waitFor()
  await p.keyboard.press('Escape')
  await click('#fv61-header .fh-search')
  const box=f1('dialog[open] .e-search-input'),item=f1('dialog[open] a.fh-result')
  await box.fill('PectaSol');await item.waitFor();assert.match(await item.innerText(),/pectasol/i)
  await p.waitForTimeout(360);if(process.env.FV_PROOF)await p.screenshot({path:process.env.FV_PROOF+'/'+lang+'-'+width+'-search.png'})
  await item.click();await f1('.fv-add button:visible').waitFor()
  await click('#fv62-footer a[href="'+(nl?'/nl/over-ons/':'/about-us/')+'"]')
  await p.waitForURL(origin+(nl?'/nl/over-ons/':'/about-us/'))
  console.log('menu, search, product, footer OK',lang,width)
  for(const [url,selector] of [[home,'.shelf'],[brand,'.pc-grid']]){
   const resp=await p.goto(origin+url,{waitUntil:'domcontentloaded'})
   assert.equal(resp.status(),200)
   await p.waitForSelector(selector+' .pc-action')
   await p.mouse.move(1,1);await p.waitForTimeout(300)
   const info=await p.evaluate(async sel=>{
    await document.fonts.ready
    const scope=document.querySelector(sel),q=s=>scope.querySelector(s),s=e=>getComputedStyle(e),all=[...scope.querySelectorAll('.fvpc')]
    const paper=sel==='.shelf'?scope.closest('.collection'):document.querySelector('#shop-main')
    const ok=all.every(el=>{
     const action=el.querySelector('.pc-action')
     return s(el).borderTopColor==='rgb(225, 226, 217)'&&s(el.querySelector('.pc-photo')).borderBottomColor==='rgba(0, 0, 0, 0)'&&s(el).boxShadow!=='none'&&(!action||(s(action).backgroundColor==='rgb(23, 58, 34)'&&action.getAttribute('aria-label')&&action.querySelector('svg path')?.getAttribute('d')==='M5 12h14M12 5v14'))
    })
    return {lang:document.documentElement.lang,release:document.querySelector('.fv60-release')?.innerText,bg:s(paper).backgroundColor,ok,details:!ok?all.map(e=>[s(e).borderTopColor,s(e.querySelector('.pc-photo')).borderBottomColor,s(e.querySelector('.pc-action')||e).backgroundColor]):undefined,count:all.length,fit:document.documentElement.scrollWidth<=innerWidth+2}
   },selector)
   console.log(width,url,JSON.stringify(info))
   assert(info.lang.startsWith(lang)&&info.release.includes('6.5.4')&&info.bg==='rgb(248, 247, 241)'&&info.ok&&info.fit&&info.count>0)
   if(url===brand){
    assert.equal(info.count,13)
    await p.locator('.pc-action[data-key="11838"]').first().click()
    const amount=p.locator('dialog[open] [data-qty="11838"]').first()
    await amount.waitFor()
    assert.equal(await amount.inputValue(),'1')
    const main=s=>p.locator('#fv64 '+s).first(),btn=async(a,inDialog=false)=>main((inDialog?'dialog ':'')+'[data-a="'+a+'"]:visible').click()
    const amountIs=async(sel,n)=>{let v=(await main(sel).innerText()).replace(/\D/g,'');assert.equal(v,''+n)}
    await amountIs('dialog .total',4450)
    await btn('more',true);await btn('step',true);await main('.products').waitFor()
    await amountIs('.total',8900);assert(!await p.locator('#fv64 select').count())
    await btn('points');assert.equal(await p.locator('#fv64 [data-a=redeem]').count(),0);await btn('close',true)
    const code=width===390?'COUPON60':'FRIEND60',total=width===390?8010:8400
    await btn('coupon');await main('#code').fill(code);await main('#couponForm button').click()
    await amountIs('.total',total)
    await btn('forward');await main('#addressForm').waitFor();await amountIs('.total',total)
    assert.equal(await main('[name=ship-country]').inputValue(),'')
    await btn('sample');await main('.delivery').waitFor();await amountIs('.total',total)
    assert(await main('[data-a=forward]:visible').isDisabled())
    assert.equal(await main('[data-a=forward]:visible').evaluate(b=>getComputedStyle(b).backgroundColor),'rgb(228, 230, 229)')
    await main('.guest651').click()
    assert(await main('[data-a=forward]:visible').isEnabled());await btn('forward');await main('.methods').waitFor()
    assert(await main('[data-a=forward]:visible').isEnabled())
    assert(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+2))
    await btn('prev');await btn('clear');await main('.delivery').waitFor();await amountIs('.total',8900)
    if(nl&&width===1280){
      await main('[name=ship-country]').selectOption('IL')
      await btn('sample');await main('[data-rate] .problem').waitFor()
      assert(await main('[data-a=forward]:visible').isDisabled())
      console.log('Israel blocked',await main('[data-rate] .problem').innerText())
      await main('[data-rate] .problem').evaluate(e=>e.scrollIntoView({block:'center',behavior:'instant'}))
      if(process.env.FV_PROOF)await p.screenshot({path:process.env.FV_PROOF+'/israel.png'})
    }
    console.log(lang,width,'OK',code,total,'public simulation enabled, normal NL quote OK')
   }
  }
  assert.deepEqual(f,[])
  await ctx.close()
 }
 }finally{await b.close()}
})().catch(err=>{console.error(err.message.slice(0,320),err.stack?.match(/public-check\.cjs:\d+/)?.[0]);process.exitCode=1})
