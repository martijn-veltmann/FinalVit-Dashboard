const {setup}=require('./fixture.cjs'), assert=require('node:assert/strict')
const mobile=process.argv.includes('mobile'),en=process.argv.includes('en'),private=process.argv.includes('private')
const width=mobile?390:1440,height=mobile?870:974
const name=(private?'private':'guest')+width+(en?'en':'nl')+(process.env.FV_ENGINE||'')
;(async()=>{
 const {p,open,failures,close,events}=await setup({width,height,simulate:private,initialRole:private?'admin':'guest',debug:true})
 const l=sel=>p.locator('#fv64 '+sel).first(),click=sel=>l(sel).click({timeout:3800})
 const a=(key,k,inD=false)=>click((inD?'dialog ':'')+'[data-a="'+key+'"]'+(k?'[data-k="'+k+'"]':'')+':visible')
 const snap=async n=>{await p.mouse.move(0,0);await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(140);await p.screenshot({path:name+'-'+n+'.png'})}
 const fit=async()=>assert((await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+2)), 'overflow '+p.url())
 let stage='open'
 const has=async(sel,s)=>{let v=(await l(sel).innerText({timeout:1400})).replace(/[^\d]/g,'');assert(v.includes(s),s+' not found in '+v)}
 p.on('pageerror',e=>console.log('error',e.stack.slice(0,365)))
 p.on('console',m=>{if(m.type()==='error')console.log(m.text().slice(-270))})
 p.on('request',r=>{if(r.method()==='POST'&&/php$/.test(r.url())&&/robin@|Voorbeeldstraat|SampleStreet|Example Street/i.test(r.postData()))failures.push('unexpected details')})
 try{
 await open(en?'/product/cod-liver-oil-butter-oil-capsules-green-pasture/':'/nl/product/levertraan-boterolie-capsules-green-pasture/')
 stage='bag'
 await p.locator('.fv-add button:visible').first().click()
 await l('dialog[open]').waitFor({timeout:2700});await snap('mini')
 await a('more',11838,true);await has('dialog .total','8900');await fit()
 await a('step',0,true);stage='cart'
 await l('.products').waitFor({timeout:2900})
 await a('less',11838);await a('browse');await l('#search').fill('11851');await a('add',11851,true);await a('close',null,true)
 await has('.total','8900');await fit();await snap('cart')
 await a('points');assert.equal(await p.locator('#fv64 [data-a=redeem]').count(),0)
 await a('close',null,true)
 stage='coupon'
 await a('coupon');await l('#code').fill('abc');await click('#couponForm button');assert((await l('#dialogError').textContent()).length>1)
 await l('#code').fill('COUPON60');await click('#couponForm button');await has('.total','8010')
 await a('forward')
 stage='checkout'
 await l('#addressForm').waitFor({timeout:4500});await fit();await has('.total','8010')
 assert.equal(await l('[name=ship-country]').inputValue(),'')
 assert(!events.some(e=>e.includes('quote ')))
 await a('sample');await l('.delivery').waitFor({timeout:3200});await fit();await snap('address');await has('.total','8010')
 assert(await l('[data-a=forward]:visible').isDisabled());await click('#guestOrder65');await a('forward');stage='pay'
 await l('.methods').waitFor({timeout:3200});await fit();await snap('pay')
 if(private){
  await p.locator('#fv64 input[value=internal]').check()
  await a('forward')
  stage='order'
  await p.locator('[data-act=paid]').first().waitFor({timeout:3500})
  await p.locator('[data-act=paid]').first().click()
  await p.locator('[data-act=print]').first().waitFor({timeout:3200})
  await snap('receipt')
 }else{
  assert(await l('[data-a=forward]:visible').isEnabled())
  assert(!events.some(e=>e.includes('private ')))
  await a('step',1);await l('[name=ship-country]').selectOption('BE');assert.equal(await p.locator('#fv64 .delivery').count(),0)
  await a('sample');await l('.delivery').waitFor({timeout:3200});await click('#guestOrder65');await a('forward');await l('input[value=bancontact]').waitFor({timeout:1800})
  await a('lang');await fit()
 }
 assert.deepEqual(failures,[])
 console.log('PASS',name,events.slice(-7))
 }catch(e){console.error(stage,e.message.slice(0,350),failures.slice(0,4),events.slice(-5));await snap('err');process.exitCode=1}
 finally{await close()}
})().catch(e=>{console.error(e.message.slice(0,390));process.exitCode=1})
