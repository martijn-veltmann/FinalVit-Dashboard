// This flow is presentation-only. It has no order, payment or tracking endpoint.
const preview654=()=>io.checkout===true&&io.testing===false&&window.FVGuest63===true
const canSimulate=q=>preview654()&&!s.paid&&s.stage===2&&!!rated&&qty()>0&&canAdvance65(q)&&
 q.ready&&Number.isSafeInteger(q.total)&&q.total===rated.total&&rated.market===s.ship.country&&methods().includes(s.method)
let attempt654=null
function showSimulation654(){
 const q=calculate()
 if(!canSimulate(q)||modal.open||inFlight)return
 attempt654={revision,quote:rated,method:s.method}
 mode='simulation'
 prevEl=document.activeElement
 modal.className='sim654'
 modal.innerHTML=`<div class="panelHead"><h2 id="modalHeading">${t('Proefbetaling','Simulated payment')}</h2>
 ${btn('close',ic('close',22),'circle','',t('Sluiten','Close'))}</div>
 <div class="panelBody">
 <div class="amount654"><div><span>${methodName(s.method)}</span><strong>${cash(q.total)}</strong></div>
 ${s.method==='ideal'?`<img src="${nlBankBrand.image}" alt="" class="bank-mark">`:ic('card',34)}</div>
 <p class="fine">${t('Kies hoe je betaling verloopt. Er wordt geen geld afgeschreven.','Choose a payment outcome. No money will be taken.')}</p>
 ${btn('simSuccess',ic('check',19)+t('Betaling laten slagen','Simulate success'),'primary')}
 <div class="alternatives654">${btn('simFail',t('Betaling laten mislukken','Simulate failure'),'lineLink')}${btn('simCancel',t('Annuleren','Cancel'),'lineLink')}</div>
 </div>`
 modal.showModal()
 document.body.classList.add('locked')
}
function resetSim654(failed){
 attempt654=null
 hide()
 const status=$('#simNotice654')
 if(!status)return
 status.classList.toggle('failed',failed)
 status.textContent=failed?t('De proefbetaling is mislukt. Kies een andere betaalmethode of probeer opnieuw.','The simulated payment failed. Choose another method or try again.'):t('Proefbetaling geannuleerd. Je kunt het opnieuw proberen.','Simulated payment cancelled. You can try again.')
 status.scrollIntoView({block:'nearest'})
}
function number654(){
 const key='fv654.counter'
 const n=Number(get(key))
 const next=Number.isSafeInteger(n)&&n>=10001&&n<99999?n+1:10001
 save(key,String(next))
 return 'T-'+next
}
function remember654(){
 // Only anonymous line items and price information. Never store names, email, notes or address fields.
 try{
  history.replaceState({checkout51:'{}',preview654:s.paid},'',location.pathname+t('#bevestiging','#confirmation'))
 }catch{}
}
function restore654(){
 const r=initialReceipt654
 if(!r||!preview654()||qty()||typeof r!=='object'||!/^T-[1-9]\d{4}$/.test(r.id)||
    !Number.isSafeInteger(r.at)||r.at>Date.now()||Date.now()-r.at>86400000||
    !allCountries65.includes(r.country)||!['',...Object.keys(codes)].includes(r.code)||
    !Array.isArray(r.products)||!r.products.length||r.products.length>catalog.length)return false
 const amount=v=>Number.isSafeInteger(v)&&v>=0&&v<1000000000
 if(![r.full,r.tier,r.discount,r.freight,r.vat,r.total].every(amount)||
   r.full-r.tier-r.discount+r.freight!==r.total||!Array.isArray(r.taxes)||
   !r.taxes.every(x=>x&&amount(x.tax)&&amount(x.bp))||
   !r.products.every(x=>x&&/^\d+$/.test(x.k)&&Object.hasOwn(items,x.k)&&Number.isInteger(x.n)&&x.n>=1&&x.n<=99&&amount(x.amount)))return false
 const prior=s.ship
 s.ship={country:r.country}
 if(!methods().includes(r.method)){s.ship=prior;return false}
 s.paid=r;s.stage=3;s.code=r.code
 return true
}
async function result654(action){
 if(mode!=='simulation'||!modal.open||inFlight||!attempt654||!preview654())return
 if(action!=='simSuccess'){resetSim654(action==='simFail');return}
 const a=attempt654
 const valid=()=>host.isConnected&&a===attempt654&&modal.open&&a.revision===revision&&a.quote===rated&&a.method===s.method&&canSimulate(calculate())
 if(!valid()){hide();return}
 inFlight=true
 modal.setAttribute('aria-busy','true')
 for(const b of modal.querySelectorAll('button'))b.disabled=true
 const submit=modal.querySelector('[data-a=simSuccess]')
 submit.textContent=t('Betaling simuleren…','Simulating payment…')
 try{
  const [allowed]=await Promise.all([confirmGuest652(),new Promise(resolve=>setTimeout(resolve,matchMedia('(prefers-reduced-motion: reduce)').matches?0:450))])
  if(!allowed||!valid()){if(host.isConnected&&modal.open)hide();return}
  const {full,tier,discount,freight,vat,total,taxes,lines}=calculate()
  const receipt={id:number654(),at:Date.now(),country:s.ship.country,code:s.code,method:s.method,
   full,tier,discount,freight,vat,total,taxes,products:Object.keys(s.cart).map(k=>({k,n:s.cart[k],amount:lines[k].amount}))}
  // The host adapter clears only a matching basket and replaces the checkout URL.
  io.sync({})
  if(get(offerKey)===s.code)save(offerKey,'')
  hide()
  clear65()
  s.cart={};s.undo=null;s.contact={};s.ship={country:receipt.country};s.invoice={};s.note=''
  s.stage=3;s.paid=receipt;s.code=receipt.code
  paint()
  window.scrollTo(0,0)
  $('#receipt654 h1')?.focus({preventScroll:true})
 }catch{
  if(host.isConnected&&!s.paid)resetSim654(true)
 }finally{
  inFlight=false
  modal.removeAttribute('aria-busy')
 }
}
function confirmation654(){
 const r=s.paid
 const totalItems=r.products.reduce((count,row)=>count+row.n,0)
 const rows=r.products.map(({k,n,amount})=>`<article class="row short">
  <div class="photobox">${photo(k)}</div><div class="itemdesc"><strong class="itemname">${esc(name(k))}</strong>
  <div class="meta">${n} × ${meta(k)||t('artikel','item')}</div></div><div class="linecost">${cash(amount)}</div></article>`).join('')
 remember654()
 return `<main class="wrap" id="receipt654"><div class="layout">
 <section class="surface thanks654"><div class="seal654">${ic('check',36)}</div>
 <span class="over">${t('Proefbestelling','Test order')} <b data-order654>${esc(r.id)}</b></span>
 <h1 tabindex="-1">${t('Bedankt voor je bestelling!','Thank you for your order!')}</h1>
 <p>${t('Je proefbetaling is geslaagd. Er is niets afgeschreven. Je ontvangt geen pakket of e-mail.','Your simulated payment was successful. You have not been charged. No parcel or email will be sent.')}</p>
 <div class="info654">
 ${pair(t('Betaalmethode','Payment method'),methodName(r.method))}
 ${pair(t('Bezorgland','Delivery country'),esc(country(r.country)))}
 ${pair(t('Status','Status'),`<strong>${t('Gesimuleerd betaald','Simulated payment successful')}</strong>`)}
 </div>
 ${btn('simShop',t('Verder winkelen','Continue shopping')+ic('arrow',18),'primary')}
 </section>
 <aside><section class="surface order"><div class="between"><h2>${t('Je bestelling','Your order')}</h2></div>
 <div class="shortlist">${rows}</div>
 ${r.code?`<div class="coupon654">${ic('tag',17)} ${esc(r.code)}</div>`:''}
 ${breakdown(r,true,totalItems)}</section></aside>
 </div></main>`
}
