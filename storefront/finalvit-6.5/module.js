// FinalVit 6.4 shared basket. Identity and payment authority stay outside the view.
;(()=>{
'use strict'
const initialReceipt654=!location.search&&['#bevestiging','#confirmation'].includes(location.hash)?history.state?.preview654:null
const source=__CAT__
const favouriteKey='fv61.favourites',offerKey='fv64.offer',previousKey='fv64.source'
const get=k=>{try{return sessionStorage.getItem(k)}catch{return null}}
const save=(k,v)=>{try{if(v)sessionStorage.setItem(k,v);else sessionStorage.removeItem(k)}catch{}}
function mount(io){
 const mini=!!io.mini
 const host=document.createElement('div')
 host.id='fv64'
 host.className=mini?'miniOnly':''
 host.innerHTML='<div id="store"></div><dialog id="panel" aria-labelledby="modalHeading"></dialog><div class="feedback" aria-live="polite" id="note64"></div>'
 const catalog=source.map(p=>({...p,stock:io.stock(p.group)===true}))
 const $=sel=>host.querySelector(sel),root=$('#store'),modal=$('#panel'),notice=$('#note64'),D=window.FVDelivery
 const codes={COUPON60:'partner',FRIEND60:'friend'}
 function getFav(){try{return JSON.parse(get(favouriteKey)).filter(k=>catalog.some(x=>x.parent===k))}catch{return []}}
 function getCode(){
  if(!io.testing)return Object.hasOwn(codes,get(offerKey))?get(offerKey):''
  return FVTrial.route==='friend'?'FRIEND60':FVTrial.route.endsWith('_coupon')?'COUPON60':''
 }
 function setCode(code){
  if(!io.testing){save(offerKey,code);return}
  const current=FVTrial.route
  const allowed=['direct','partner','partner_custom','member_partner','member_partner_custom']
  if(allowed.includes(current))save(previousKey,current)
  const before=allowed.includes(get(previousKey))?get(previousKey):'direct'
  const route=code==='FRIEND60'?'friend':code==='COUPON60'?(before.startsWith('partner')?'partner_coupon':'member_partner_coupon'):before
  if(!code)save(previousKey,'')
  if(route!==current)FVTrial.choose(route)
 }
 let s={lang:io.lang,cart:{...io.cart()},stage:io.checkout?1:0,code:getCode(),fav:getFav(),ship:{},contact:{},invoice:{},note:'',method:'',consent:!!io.consent}
 let mode='',args='',time,prevEl,query='',couponText='',token='',returnTo='',importText='',first=0
 let rated=null,revision=0,rateTimer,pending=null,fail='',inFlight=false
 const parent=k=>pick(k).parent
 function calculate(){
   const friend=s.code==='FRIEND60',partner=s.code==='COUPON60'
   const {lines,subtotal,discount}=D.basket(s.cart,friend,partner)
   const keys=Object.keys(lines),full=keys.reduce((sum,k)=>sum+s.cart[k]*pick(k).cents,0)
   const invalid=!discount&&s.code?(friend?t('Vanaf € 50 zonder actieartikelen.','From €50 without sale items.'):t('Alleen geldig voor artikelen zonder actieprijs.','Valid on full-price items only.')):''
   const ready=!!keys.length&&s.stage>=1&&active65()&&addressReady(s.ship)
   let reason=keys.some(k=>!pick(k).stock)?'stock':ready?D.quote(s.ship.country,s.cart,friend,partner).reason:''
   const base={lines,full,net:subtotal-discount,discount,tier:full-subtotal,invalid,ready,reason,freight:null,total:null,taxes:[]}
   if(!ready||reason||invalid||!rated)return base
   return {...base,total:rated.total,freight:rated.freight,vat:rated.tax,taxes:rated.vatBreakdown.map(x=>({bp:x.rate*100,tax:x.tax}))}
 }
 function invalidate(){
   ++revision;clearTimeout(rateTimer);rated=null;pending=null;fail=''
   io.dirty?.()
 }
 async function quoteNow(){
   clearTimeout(rateTimer)
   const state=calculate()
   if(!state.ready||state.reason||state.invalid)return false
   if(rated)return true
   if(pending)return pending
   const at=revision
   const code=s.code,market=s.ship.country,basket={...s.cart}
   fail=''
   pending=(async()=>{
    try{
     const result=await io.quote(basket,market,code)
     if(at!==revision||!host.isConnected)return false
     const {total,tax,freight,subtotal,currency,vatBreakdown}=result
     if(result.market!==market||currency!=='EUR'||subtotal!==state.net||total!==subtotal+freight||![total,tax,freight].every(n=>Number.isSafeInteger(n)&&n>=0)||!Array.isArray(vatBreakdown))throw Error()
     rated=result
     return true
    }catch(e){
     if(at===revision)fail=t('Het totaal kon niet worden bevestigd. Controleer de aantallen en het bezorgland of probeer opnieuw.','We could not confirm the total. Check quantities and delivery country or try again.')
     return false
    }finally{
     if(at===revision&&host.isConnected){
      pending=null
      if(s.stage===1)refreshPrices()
     }
    }
   })()
   return pending
 }
 function queueQuote(){
   clearTimeout(rateTimer)
   if(s.stage===1&&calculate().ready&&!rated&&!fail)rateTimer=setTimeout(quoteNow,280)
 }
 async function forward(){
   if(inFlight||!qty()||calculate().reason)return
   if(s.stage===0){hide();io.checkoutPage();return}
   if(s.stage===1){
    if(account65.working)return
    if(account65.phase==='known'){accountAction65('login65');return}
    if(account65.phase==='unavailable'){$('[data-a=retry65]')?.focus();return}
    if(!active65()){
      const input=$('#fv-email65')
      if(input){input.focus();message65('#error65',account65.phase==='checking'?t('Even geduld…','One moment…'):t('Controleer je e-mailadres.','Check your email address.'))}
      return
    }
    if(!validate())return
    if(needChoice65()){
      $('#join65')?.focus()
      return
    }
    const id=revision
    if(await quoteNow()&&id===revision&&s.stage===1&&validate()&&canAdvance65(calculate())){
      // Only the two fixtures can start a sample session. Other entries stay in this page.
      if(account65.choice==='account'&&mayJoin65()&&who65()&&!(await auth65('join')))return
      if(!(await confirmGuest652()))return
      if(id===revision&&s.stage===1&&canAdvance65(calculate()))go(2)
    }
    else if(fail)$('#formError')?.scrollIntoView({block:'center'})
    return
   }
   if(preview654()){showSimulation654();return}
   if(!io.testing||!rated||s.stage!==2||!active65()||needChoice65())return
   inFlight=true;host.inert=true
   try{
    if(await confirmGuest652()&&s.stage===2&&rated)await io.place(rated,{...s.ship},s.method,s.consent)
   }
   catch(e){if(host.isConnected){message(e.message||t('Controleer je bestelling bij Bestellingen.','Check your order under Orders.'))}}
   finally{host.inert=false;inFlight=false}
 }
 __PARTS__
 function attach(){
   document.getElementById('fv64')?.remove()
   const footer=document.querySelector('body>#fv62-footer')
   if(!mini&&footer)footer.before(host)
   else document.body.append(host)
   if(!mini)document.body.classList.add('flow64')
   if(!restore654()&&calculate().invalid){s.code='';setCode('')}
   paint()
 }
 function open(){
   s.cart={...io.cart()};s.code=getCode();s.fav=getFav();s.undo=null
   if(calculate().invalid){s.code='';setCode('')}
   show('mini')
 }
 function destroy(){
   clearTimeout(rateTimer);clearTimeout(time);++revision
   if(modal.open)hide()
   clearTimeout(account65.timer);account65.serial++
   stopLookup65('ship');stopLookup65('invoice')
   host.remove()
   document.body.classList.remove('flow64')
 }
 try{attach()}catch(e){destroy();throw e}
 return {open,destroy}
}
window.FVCart64=mount
})();
