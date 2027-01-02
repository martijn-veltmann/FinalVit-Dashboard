const {setup}=require('./fixture.cjs'), assert=require('node:assert/strict')
;(async()=>{
 const {p,open,failures,close,events}=await setup({width:320,height:780,initialRole:'guest',debug:true})
 const l=sel=>p.locator('#fv64 '+sel).first(),click=sel=>l(sel).click({timeout:3800})
 const a=(key,k,inD=false)=>click((inD?'dialog ':'')+'[data-a="'+key+'"]'+(k?'[data-k="'+k+'"]':'')+':visible')
 const snap=async n=>p.screenshot({path:'extra'+n+'.png'})
 const widths=[320,360,375,390,430,560,680,768,860,861,980,1100,1440,1920]
 const fit=async()=>{for(const width of widths){await p.setViewportSize({width,height:820});let data=await p.evaluate(()=>[document.documentElement.scrollWidth-innerWidth,document.querySelectorAll('#fv64 h1').length,!!document.querySelector('#fv62-footer')?.getClientRects().length]);assert(data[0]<=2&&data[1]===1&&data[2],width+' '+data)}await p.setViewportSize({width:320,height:780})}
 const money=async cents=>{let v=(await l('.total').innerText()).replace(/[^\d]/g,'');assert.equal(v,''+cents)}
 p.on('pageerror',e=>console.log(e.stack.slice(0,200)))
 try{
 await open('/nl/merk/green-pasture/')
 await p.locator('.pc-action[data-key="11838"]').first().click()
 await a('more',11838,true);await a('more',11838,true);await a('step',0,true);await money(12951);await fit()
 await a('remove',11838);await a('undo');await money(12951)
 await a('fav',11838);await a('favorites');await l('dialog [data-k="11838"]').waitFor();await a('close',null,true)
 await a('coupon');await l('#code').fill('friend60');await click('#couponForm button');await money(12451)
 await a('lang');await l('#store .products').waitFor();await money(12451)
 assert.equal(new URL(p.url()).pathname,'/cart/')
 await a('share');assert.match(await l('#export').inputValue(),/\/share-cart\/\?items=11838x3/);await a('close',null,true)
 await a('forward');await l('#addressForm').waitFor();await a('sample');await l('.delivery').waitFor();await money(12451);await fit()
 await a('clear');await l('.delivery').waitFor();await money(12951)
 await a('lang');await fit();await click('#guestOrder65');await a('forward');await l('.methods').waitFor();await fit()
 await a('step',1);await l('[name=ship-zip]').fill('invalid');assert(!await p.locator('#fv64 .delivery').count());await l('[name=ship-zip]').blur();assert(await l('[data-a=forward]:visible').isDisabled());assert(await l('[data-validation=ship]').isVisible())
 await a('sample');await l('.delivery').waitFor();await a('mini');await a('remove',11838,true);await a('undo',null,true);await a('close',null,true);await l('.delivery').waitFor();await money(12951)
 await a('points');assert.equal(await p.locator('#fv64 [data-a=redeem]').count(),0);await a('close',null,true)
 assert.deepEqual(failures,[])
 console.log('PASS 14 widths 4 layouts, brand, plus, remove, undo, fav, share, friend, cart language, checkout language, zip, code removal, points',events.slice(-7))
 }catch(e){console.error(e.message.slice(0,300),e.stack?.match(/extended64.cjs:\d+/)?.[0],failures.slice(0,4));await snap('err');process.exitCode=1}
 finally{await close()}
})().catch(e=>{console.error(e.message.slice(0,390));process.exitCode=1})
