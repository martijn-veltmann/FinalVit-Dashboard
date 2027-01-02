'use strict'
// Offline guest checkout only. No simulated order API is granted to the fixture.
const {setup}=require('./fixture.cjs')
const assert=require('node:assert/strict')
async function check(nl,width){
 const {p,open,failures,close,shop,events}=await setup({width,height:900,initialRole:'guest',simulate:false})
 const one=s=>p.locator('#fv64 '+s).first()
 const btn=a=>one('[data-a='+a+']:visible').click()
 const visible=s=>one(s).waitFor()
 const hidden=s=>one(s).waitFor({state:'hidden'})
 const total=async cents=>p.waitForFunction(value=>[...document.querySelectorAll('#fv64 .total')].some(e=>e.getClientRects().length&&Number(e.innerText.replace(/\D/g,''))===value),cents)
 const safe=async()=>{
  assert.equal(new URL(p.url()).origin,shop)
  assert.equal(p.context().pages().length,1)
  assert.deepEqual(unexpected,[])
  assert.deepEqual(failures,[])
 }
 const guest=async()=>{
  await btn('sample')
  await visible('input[name=ship-city][data-verified]')
  await visible('.delivery')
  await visible('.guest651')
  assert(await one('[data-a=forward]:visible').isDisabled())
  await one('.guest651').click()
  await visible('[data-a=forward]:visible:enabled')
 }
 const simulate=async()=>{
  await visible('.methods')
  await visible('[data-a=forward]:visible:enabled')
  await btn('forward')
  for(const name of ['simFail','simCancel','simSuccess'])await visible('dialog[open] [data-a='+name+']')
  assert.equal(await p.locator('#fv64 dialog[open]').count(),1)
  await hidden('#receipt654')
 }
 const unexpected=[]
 let recognised=false,phase='setup'
 try{
  p.setDefaultTimeout(7500)
  p.on('request',req=>{
   const url=new URL(req.url())
   if(url.origin!==shop)return unexpected.push('external')
   if(req.method()==='GET')return
   let data
   try{data=req.postDataJSON()}catch{return unexpected.push('non-JSON request')}
   if(req.method()!=='POST'||!data||/sam@example|robin@example|Amstel|Amsterdam|@example.invalid/i.test(req.postData()||''))return unexpected.push('unexpected payload')
   if(url.pathname==='/v6-0/adres65.php'&&data.number==='1'&&data.postcode==='1011PN')return
   if(url.pathname==='/v6-0/account65.php'&&data.act==='recognise')return
   if(['/v6-0/korting64.php','/v6-0/etalage.php'].includes(url.pathname)&&['store','reviews','basket','quote','state'].includes(data.act))return
   unexpected.push(url.pathname)
  })
  await p.route('**/adres65.php',r=>r.fulfill({json:{rows:[{street:'Amstel',city:'Amsterdam',letter:'',suffix:''}]}}))
  await p.route('**/account65.php',r=>recognised&&r.request().postDataJSON().act==='recognise'
   ?r.fulfill({json:{known:true}}):r.fallback())
  await open((nl?'/nl/afrekenen/':'/checkout/')+'?cart='+encodeURIComponent('{"11838":1}'))
  await visible('#addressForm')
  phase='guest status changed after address entry'
  await guest()
  await total(4945)
  recognised=true
  await btn('forward')
  await visible('#demoPass65')
  await hidden('.guest651')
  await hidden('.methods')
  await hidden('#receipt654')
  recognised=false
  await one('#fv-email65').fill('')
  await guest()
  phase='destination invalidates quote'
  await one('[name=ship-country]').selectOption('IL')
  await btn('sample')
  await visible('[data-rate] .problem')
  assert(await one('[data-a=forward]:visible').isDisabled())
  await hidden('dialog[open]')
  await one('[name=ship-country]').selectOption('NL')
  await guest()
  await total(4945)
  await btn('forward')
  phase='cancel and reprice'
  await simulate()
  await btn('simCancel')
  await hidden('dialog[open]')
  await visible('.methods')
  await hidden('#receipt654')
  await total(4945)
  await btn('coupon')
  await one('#code').fill('COUPON60')
  await one('#couponForm button').click()
  await visible('#addressForm')
  await total(4500)
  if(!await one('#guestOrder65').isChecked())await one('.guest651').click()
  await btn('forward')
  phase='failed payment remains retryable'
  await simulate()
  await btn('simFail')
  await hidden('dialog[open]')
  await visible('.methods')
  await hidden('#receipt654')
  await total(4500)
  await safe()
  phase='success and duplicate confirmation'
  await simulate()
  const before=events.filter(e=>e.startsWith('sample recognise ')).length
  // Dispatch both clicks to the original button, even if the first hides it.
  await one('dialog[open] [data-a=simSuccess]').evaluate(b=>{b.click();b.click()})
  await visible('#receipt654 [data-a=simShop]')
  await hidden('dialog[open]')
  await hidden('.methods')
  await hidden('[data-a=forward]')
  assert.equal(await p.locator('#fv64 #receipt654').count(),1)
  assert.equal((await one('#receipt654 .total').innerText()).replace(/\D/g,''),'4500')
  assert(events.filter(e=>e.startsWith('sample recognise ')).length-before<=1,'duplicate completion request')
  assert.equal(await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth+2),false)
  assert(!await p.evaluate(()=>/sam@example|Amstel|Amsterdam|1011\s?PN/i.test(JSON.stringify([location.href,history.state,{...sessionStorage},{...localStorage}]))),'customer data persisted')
  await safe()
  console.log('PASS',nl?'NL':'EN',width,'guest status, unavailable destination, cancel, repricing, failure, retry, duplicate confirmation, receipt')
 }catch(e){console.error(phase,e.message.slice(0,320),e.stack?.match(/check654\w*\.cjs:\d+/)?.[0],unexpected,failures.slice(0,3));throw e}
 finally{await close()}
}
;(async()=>{
 for(const nl of [true,false])await check(nl,process.env.FV_ENGINE==='webkit'?390:1370)
})().then(()=>process.exit(0)).catch(()=>process.exit(1))
