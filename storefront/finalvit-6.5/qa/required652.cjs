'use strict'
const {setup}=require('./fixture.cjs'), assert=require('node:assert/strict')
const mobile=process.env.FV_ENGINE==='webkit',width=mobile?390:1370
;(async()=>{
 const {p,open,failures,close}=await setup({width,height:mobile?864:1010,initialRole:'guest'})
 p.setDefaultTimeout(5800)
 const one=sel=>p.locator('#fv64 '+sel).first()
 const btn=key=>one('[data-a='+key+']:visible').click()
 const mail=value=>one('#fv-email65').fill(value)
 const blocked=async()=>{
  assert(await one('#address65').isHidden())
  for(const sel of ['[data-a=guest65]','#join65','#guestOrder65','.methods']){
   assert(await one(sel).isHidden(),sel+' must be hidden')
  }
  assert.equal(await p.locator('#fv64 [data-a=forward]:visible:enabled').count(),0)
 }
 const known=async()=>{
  await one('#demoPass65').waitFor()
  await one('[data-a=login65]').waitFor()
  assert.equal(await p.locator('#fv64 [data-a=guest65]').count(),0)
  await blocked()
 }
 const unavailable=async()=>{
  await one('[data-a=retry65]').waitFor()
  await blocked()
  await one('#addressForm').evaluate(form=>form.requestSubmit())
  await blocked()
 }
 let fault='',stage='open'
 try{
  // All other traffic falls through to the offline fixture, including account sessions.
  await p.route('**/account65.php',async route=>{
   const data=route.request().postDataJSON()
   if(data.act!=='recognise'||!fault)return route.fallback()
   if(fault==='bad-data')return route.fulfill({json:{known:null}})
   return route.fulfill({status:503,json:{error:'Unavailable'}})
  })
  await open('/nl/afrekenen/?cart=%7B%2211838%22%3A2%7D')
  await one('#addressForm').waitFor()
  stage='recognition unavailable'
  fault='offline'
  await mail('Robin@EXAMPLE.invalid')
  await unavailable()
  stage='retry and sign in'
  fault=''
  await btn('retry65')
  await known()
  await btn('forgot65')
  await one('#reset65').waitFor()
  await blocked()
  await btn('login65')
  await one('.member65').waitFor()
  await one('.delivery').waitFor()
  await btn('leave65')
  await one('.member65').waitFor({state:'hidden'})
  await blocked()
  stage='invalid sample response'
  fault='bad-data'
  await btn('sample')
  await unavailable()
  fault=''
  await btn('retry65')
  await one('#address65').waitFor()
  stage='guest choice must not carry over'
  await btn('sample')
  await one('.delivery').waitFor()
  await one('#guestOrder65').check()
  await one('[data-a=forward]:visible:enabled').waitFor()
  await mail('robin@example.invalid')
  await known()
  await btn('lang')
  await known()
  assert.deepEqual(failures,[])
  console.log('PASS',width,'mandatory sign-in, offline and malformed recognition, retry, logout, guest reset, language switch')
 }catch(e){
  console.error(stage,e.message.slice(0,320),e.stack?.match(/required652.cjs:\d+/)?.[0],failures.slice(0,3))
  process.exitCode=1
 }finally{await close()}
})().catch(e=>{console.error(e.message.slice(0,320));process.exitCode=1})
