// No customer identity, password, note or real address is persisted by the checkout.
// The test service only recognises two public fixture IDs. A sample is not a payment session.
const account65={phase:'empty',key:'',profile:null,serial:0,timer:null,choice:'',working:false}
const who65=()=>({ 'robin@example.invalid':'robin','sam@example.invalid':'sam' })[s.contact.email?.trim().toLowerCase()]||''
const q65=group=>name=>$('[name="'+group+'-'+name+'"]')
const message65=(selector,text)=>{const node=$(selector);if(node)node.textContent=text}
const active65=()=>account65.phase==='new'||(account65.phase==='member'&&!!account65.profile&&account65.profile.sample===who65())
const mayJoin65=()=>account65.phase==='new'
const ready65=()=>active65()&&addressReady(s.ship)&&s.ship.first?.trim()&&s.ship.last?.trim()&&(!s.bill||(s.invoice.first?.trim()&&s.invoice.last?.trim()&&s.invoice.country&&s.invoice.city?.trim()&&s.invoice.number?.trim()&&s.invoice.street?.trim()&&zipValid(s.invoice)))
const pass65=joining=>`<div class="pw65"><label class="field"><span>${joining?t('Wachtwoord voor je account','Account password'):t('Wachtwoord','Password')}</span>
<input id="demoPass65" type="password" aria-description="${t('Voorbeeldwachtwoord, al ingevuld','Sample password, already filled in')}" value="Voorbeeld!" autocomplete="off" readonly aria-describedby="hint65"></label>
${btn('eye65',ic('eye65',19),'tool','',t('Toon of verberg het voorbeeldwachtwoord','Show or hide sample password'),'aria-pressed="false"')}</div>`
paths.eye65='M2 12c5-9 15-9 20 0-5 9-15 9-20 0ZM15 12a3 3 0 1 1-6 0 3 3 0 1 1 6 0'
paths.mail651='M3 5h18v14H3z M3 6l9 7 9-7'
function entry65(){
 return `<div class="contact65">
 <div class="between"><label for="fv-email65">${t('E-mailadres','Email address')}</label>${btn('sample',ic('edit',15)+t('Vul voorbeeld in','Fill example'),'link accent')}</div>
 <div class="entry65">${ic("mail651",19)}<input id="fv-email65" name="contact-email" data-area="contact" data-name="email" placeholder="${t('Je e-mailadres','Your email address')}" type="email" dir="ltr" maxlength="160" autocomplete="off" autocapitalize="off" required list="demo65" aria-describedby="hint65" value="${esc(s.contact.email)}">
 <span id="icon65"></span></div>
 <datalist id="demo65"><option value="robin@example.invalid"></option><option value="sam@example.invalid"></option></datalist>
 <small id="hint65" class="fine">${t('Gebruik alleen voorbeeldgegevens.','Use sample details only.')}</small>
 <div id="state65" aria-live="polite"></div></div>`
}
function member65(){
 const a=account65,p=a.profile
 if(!p)return ''
 return `<section class="member65"><div class="between"><strong>${t('Ingelogd als ','Signed in as ')}${p.sample==='robin'?'Robin':'Sam'}</strong>${btn('leave65',t('Uitloggen','Sign out'),'lineLink')}</div>
 <details><summary>${ic('person',18)} ${t('Mijn FinalVit','My FinalVit')} ${ic('down',15)}</summary>
 <p>${p.hasExampleOrder?t('Voorbeeldbestelling #21002 · Afgeleverd · Track & trace FV-VOORBEELD','Sample order #21002 · Delivered · Tracking FV-EXAMPLE'):t('Hier verschijnen straks je bestellingen en track-en-tracecodes.','Orders and tracking codes will appear here.')}</p>
 <p>${fmt(p.points)} ${t('proefpunten. Je echte saldo blijft ongewijzigd.','sample points. Your actual balance stays unchanged.')}</p>
 ${btn('delete65',t('Voorbeeldaccount verwijderen','Delete sample account'),'lineLink')}
 <div id="confirm65" hidden><p>${t('Wil je dit voorbeeldaccount verwijderen? Je winkelwagen blijft bewaard.','Delete this sample account? Your cart will be kept.')}</p>
 ${btn('keep65',t('Behouden','Keep'),'lineLink')} ${btn('drop65',t('Verwijderen','Delete'),'lineLink')}</div></details></section>`
}
function sync65(){
 const a=account65, known=a.phase==='known'
 if(!$('#state65'))return
 $('#icon65').innerHTML=a.phase==='checking'?'<i class="spin65"></i>':active65()||known?ic('check',18):''
 $('#state65').innerHTML=known?`<div class="return65">${pass65(false)}
 ${btn('forgot65',t('Wachtwoord vergeten?','Forgot your password?'),'lineLink lost65','','','aria-expanded="false" aria-controls="reset65"')}
 <p id="reset65" hidden>${t('Het voorbeeldwachtwoord is al ingevuld. Er wordt geen herstelmail verstuurd.','The sample password is already filled in. No recovery email will be sent.')}</p>
 <div class="choices65">${btn('login65',t('Inloggen','Sign in')+ic('arrow',18),'primary')}</div></div>`:
 a.phase==='member'?member65():a.phase==='unavailable'?`<div class="retry65"><p role="alert">${t('We kunnen je e-mailadres nu niet controleren.','We can’t check your email address right now.')}</p>${btn('retry65',t('Opnieuw proberen','Try again'),'lineLink')}</div>`:''
 host.classList.toggle('signIn652',known||a.phase==='unavailable')
 $('#address65').hidden=!active65()
 $('#address65').disabled=!active65()
 const reward=$('.savings .reward small')
 if(reward)reward.textContent=a.profile?fmt(a.profile.points)+t(' proefpunten',' sample points'):t('Alleen na inloggen','Sign-in required')
 syncInvite65()
}
const needChoice65=()=>mayJoin65()&&!['account','guest'].includes(account65.choice)
const canAdvance65=q=>!!ready65()&&!needChoice65()&&!account65.working&&!q.invalid&&!q.reason&&(q.total!==null||!!fail)
function syncInvite65(){
 const el=$('#invite65')
 if(!el)return
 el.hidden=!(mayJoin65()&&ready65())
 if(el.hidden){el.replaceChildren();return}
 const a=account65
 if(!el.childElementCount)el.innerHTML=`<fieldset class="orderChoice65">
 <legend>${t('Hoe wil je bestellen?','How would you like to check out?')}</legend>
 <div class="segments652">
 <label class="choice651 account651">
  <input type="radio" name="orderMode65" id="join65" value="account" required autocomplete="off" aria-controls="joinPw65" aria-labelledby="createTitle65" aria-describedby="perks65">
  <span><b id="createTitle65">${t('Ik wil een account','Create an account')}</b>
  <small id="perks65">${t('Bekijk je bestellingen, volg je pakket en spaar punten voor korting.','View your orders, track your parcel and earn points for discounts.')}</small></span>${ic('gift',24)}
 </label>
 <label class="choice651 guest651">
  <input type="radio" name="orderMode65" id="guestOrder65" value="guest" required autocomplete="off" aria-labelledby="guestTitle65" aria-describedby="guestNote65">
  <span><b id="guestTitle65">${t('Ik bestel als gast','Check out as a guest')}</b>
  <small id="guestNote65">${t('Je krijgt je bestelgegevens per e-mail en spaart geen punten.','Get your order details by email without earning points.')}</small></span>${ic('mail651',22)}
 </label>
 </div></fieldset><div id="joinPw65" hidden>${pass65(true)}<small>${ic('shield',16)}${t('Je kunt je account altijd zelf verwijderen via Mijn FinalVit.','You can delete your account at any time in My FinalVit.')}</small></div>`
 $('#join65').checked=a.choice==='account'
 $('#guestOrder65').checked=a.choice==='guest'
 $('#joinPw65').hidden=a.choice!=='account'
}
// A failed account check never implies a new customer.
async function status652(key){
 if(!key)return 'new'
 try{
  const result=await request65('recognise',key)
  if(result?.known===true)return 'known'
  if(result?.known===false)return 'new'
 }catch{}
 return 'unavailable'
}
function block652(phase){
 const key=who65()
 clear65()
 account65.key=key;account65.phase=phase
 s.stage=1
 paint()
}
// A different tab may have registered the same sample since the address step.
async function confirmGuest652(){
 const a=account65
 if(!active65())return false
 if(a.phase==='member'||a.choice!=='guest')return true
 if(!who65())return true
 if(a.key!==who65()||a.working)return false
 const serial=++a.serial
 a.working=true
 if($('#invite65'))$('#invite65').inert=true
 refreshPrices()
 const phase=await status652(a.key)
 if(!host.isConnected||serial!==a.serial)return false
 a.working=false
 if(phase!=='new'){
  block652(phase)
  $('#fv-email65')?.scrollIntoView({block:'center'})
  return false
 }
 if($('#invite65'))$('#invite65').inert=false
 refreshPrices()
 return a.phase==='new'&&a.choice==='guest'
}
async function request65(act,sample){
 const control=new AbortController(),timeout=setTimeout(()=>control.abort(),4200)
 try{
 const body={act,sample}
 if(act==='signIn'||act==='join')body.demo='Voorbeeld!'
 const r=await fetch('/v6-0/account65.php',{method:'POST',headers:{'X-FV60':'1','Content-Type':'application/json'},credentials:'same-origin',cache:'no-store',redirect:'error',signal:control.signal,body:JSON.stringify(body)})
 if(!r.ok)throw Error('sample unavailable')
 return await r.json()
 }finally{clearTimeout(timeout)}
}
function clear65(){
 const a=account65
 clearTimeout(a.timer);a.serial++;a.profile=null;a.phase='empty';a.working=false;a.choice='';a.key=''
 for(const area of ['ship','invoice'])stopLookup65(area)
 s.ship={};s.invoice={};s.method='';s.bill=false;s.extras=false;s.note='';s.contact.tel='';s.redeem=0
 invalidate()
}
function recognise65(){
 const a=account65,el=$('#fv-email65')
 if(!el)return
 if(a.profile)request65('leave',a.profile.sample).catch(()=>{})
 const rebuild=active65()
 clear65()
 if(rebuild)$('#address65').innerHTML=delivery65(calculate())
 const key=who65(),serial=a.serial
 if(!el.value.trim()||!el.checkValidity()||!/^.+@[^@.]+\..+/.test(el.value.trim())){sync65();return}
 a.phase='checking';a.key=key;sync65()
 a.timer=setTimeout(async()=>{
  const next=await status652(key)
  if(serial!==a.serial||!host.isConnected||key!==who65())return
  a.phase=next;sync65();refreshPrices()
 },330)
}
async function auth65(act){
 const a=account65,key=who65()
 if(!key||a.working||key!==a.key)return false
 const serial=++a.serial
 a.working=true
 if($('#invite65'))$('#invite65').inert=true
 refreshPrices()
 message65('#error65','')
 try{
  const result=await request65(act,key)
  if(!host.isConnected||serial!==a.serial||key!==who65())return false
  if(act==='leave'||act==='drop'){
   clear65();s.contact.email='';s.stage=1;paint()
   message65('#error65',act==='drop'?t('Je voorbeeldaccount is verwijderd.','Your sample account has been deleted.'):t('Je bent uitgelogd.','You are signed out.'))
   return true
  }
  if(!result.signed||result.sample!==key||!Number.isSafeInteger(result.points))throw Error()
  a.profile=result;a.phase='member';a.choice=''
  if(act==='signIn'&&result.hasExampleOrder){
   s.ship={first:'Robin',last:'Proef',street:t('Voorbeeldstraat','Example Street'),number:'12',city:'Utrecht',zip:'3500 AA',country:'NL'}
   $('#address65').innerHTML=delivery65(calculate())
   invalidate()
  }
  sync65();refreshPrices()
  return true
 }catch{
  if(serial===a.serial)message65('#error65',t('Dat lukte niet. Probeer het opnieuw.','That didn’t work. Please try again.'))
  return false
 }finally{
  if(serial===a.serial){
   a.working=false
   if($('#invite65'))$('#invite65').inert=false
   refreshPrices()
  }
 }
}
function accountAction65(key,el){
 const a=account65
 if(a.working)return
 switch(key){
  case 'login65':if(a.phase==='known')void auth65('signIn');break
  case 'retry65':if(a.phase==='unavailable'){recognise65();refreshPrices()}break
  case 'forgot65':$('#reset65').hidden=!$('#reset65').hidden;el.setAttribute('aria-expanded',String(!$('#reset65').hidden));break
  case 'eye65':{const pass=el.parentElement.querySelector('input');pass.type=pass.type==='password'?'text':'password';el.setAttribute('aria-pressed',String(pass.type==='text'));break}
  case 'leave65':void auth65('leave');break
  case 'delete65':case 'keep65':$('#confirm65').hidden=key==='keep65';break
  case 'drop65':void auth65('drop');break
 }
}
