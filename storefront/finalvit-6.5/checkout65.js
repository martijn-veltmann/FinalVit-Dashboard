// No customer identity, password, note or real address is persisted by the checkout.
// The test service only recognises two public fixture IDs. A sample is not a payment session.
const account65={phase:'empty',key:'',profile:null,serial:0,timer:null,join:false,working:false}
const who65=()=>({ 'robin@example.invalid':'robin','sam@example.invalid':'sam' })[s.contact.email?.trim().toLowerCase()]||''
const q65=group=>name=>$('[name="'+group+'-'+name+'"]')
const message65=(selector,text)=>{const node=$(selector);if(node)node.textContent=text}
const active65=()=>['guest','new','member','manual'].includes(account65.phase)
const mayJoin65=()=>account65.phase==='new'&&!!who65()
const ready65=()=>active65()&&addressReady(s.ship)&&s.ship.first?.trim()&&s.ship.last?.trim()&&(!s.bill||(s.invoice.first?.trim()&&s.invoice.last?.trim()&&s.invoice.country&&s.invoice.city?.trim()&&s.invoice.number?.trim()&&s.invoice.street?.trim()&&zipValid(s.invoice)))
const pass65=joining=>`<div class="pw65"><label class="field"><span>${joining?t('Kies een wachtwoord','Choose a password'):t('Wachtwoord','Password')}</span>
<input id="demoPass65" type="password" value="Voorbeeld!" autocomplete="off" readonly aria-describedby="hint65"></label>
${btn('eye65',ic('eye65',19),'tool','',t('Toon of verberg het voorbeeldwachtwoord','Show or hide sample password'),'aria-pressed="false"')}</div>`
paths.eye65='M2 12c5-9 15-9 20 0-5 9-15 9-20 0ZM15 12a3 3 0 1 1-6 0 3 3 0 1 1 6 0'
function entry65(){
 return `<div class="contact65">
 <div class="between"><label for="fv-email65">${t('E-mailadres','Email address')}</label>${btn('sample',ic('edit',15)+t('Vul voorbeeld in','Fill example'),'link accent')}</div>
 <div class="entry65"><input id="fv-email65" name="contact-email" data-area="contact" data-name="email" placeholder="${t('Je e-mailadres','Your email address')}" type="email" dir="ltr" maxlength="160" autocomplete="off" autocapitalize="off" required list="demo65" aria-describedby="hint65" value="${esc(s.contact.email)}">
 <span id="icon65"></span></div>
 <datalist id="demo65"><option value="robin@example.invalid"></option><option value="sam@example.invalid"></option></datalist>
 <small id="hint65" class="fine">${t('Test met robin@example.invalid of sam@example.invalid. Gebruik geen echte gegevens.','Try robin@example.invalid or sam@example.invalid. Use sample details only.')}</small>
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
 <div class="choices65">${btn('login65',t('Inloggen','Sign in')+ic('arrow',18),'primary')}${btn('guest65',t('Verder als gast','Continue as guest'),'lineLink')}</div></div>`:
 a.phase==='member'?member65():a.phase==='guest'?btn('back65',t('Toch inloggen','Sign in instead'),'lineLink'):a.phase==='manual'?`<small>${t('Je kunt verder als gast. Alleen de twee voorbeeldadressen hebben een testaccount.','Continue as a guest. Accounts are limited to the two sample addresses.')}</small>`:''
 $('#address65').hidden=!active65()
 $('#address65').disabled=!active65()
 const reward=$('.savings .reward small')
 if(reward)reward.textContent=a.profile?fmt(a.profile.points)+t(' proefpunten',' sample points'):t('Alleen na inloggen','Sign-in required')
 syncInvite65()
}
function syncInvite65(){
 const el=$('#invite65')
 if(!el)return
 el.hidden=!(mayJoin65()&&ready65())
 if(el.hidden&&account65.join){account65.join=false;el.innerHTML=''}
 if(el.hidden||el.childElementCount)return
 el.innerHTML=`<div class="enrol65"><label><input id="join65" type="checkbox" autocomplete="off" ${account65.join?'checked':''}>
 <span><b>${t('Ik wil een FinalVit-account','Create a FinalVit account for me')}</b><small>${t('Bekijk je bestellingen, volg je pakket en spaar punten voor korting.','See your orders, track your parcel and earn points for discounts.')}</small></span></label>
 <div id="joinPw65" ${account65.join?'':'hidden'}>${pass65(true)}<small>${t('Je kunt je account altijd zelf verwijderen via Mijn FinalVit.','You can delete your account anytime in My FinalVit.')}</small></div></div>
 <small class="fine" id="guestNote65" ${account65.join?'hidden':''}>${t('Als gast vind je je bestelgegevens in je e-mail.','As a guest, you’ll find your order details in your email.')}</small>`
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
 clearTimeout(a.timer);a.serial++;a.profile=null;a.phase='empty';a.working=false;a.join=false;a.key=''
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
  let next='manual',problem=false
  if(key){
    try{const r=await request65('recognise',key);if(typeof r.known!=='boolean')throw Error();next=r.known?'known':'new'}
    catch{problem=true}
  }
  if(serial!==a.serial||!host.isConnected||key!==who65())return
  a.phase=next;sync65();refreshPrices()
  if(problem)message65('#error65',t('Inloggen lukt nu niet. Je kunt verder als gast.','Sign-in is unavailable. You can continue as a guest.'))
 },330)
}
async function auth65(act){
 const a=account65,key=who65(),serial=++a.serial
 if(!key||a.working||key!==a.key)return false
 a.working=true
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
  a.profile=result;a.phase='member';a.join=false
  if(act==='signIn'&&result.hasExampleOrder){
   s.ship={first:'Robin',last:'Proef',street:t('Voorbeeldstraat','Example Street'),number:'12',city:'Utrecht',zip:'3500 AA',country:'NL'}
   $('#address65').innerHTML=delivery65(calculate())
   invalidate()
  }
  sync65();refreshPrices()
  return true
 }catch{
  if(serial===a.serial)message65('#error65',t('Dat lukte niet. Probeer opnieuw of ga verder als gast.','Please try again or continue as a guest.'))
  return false
 }finally{if(serial===a.serial)a.working=false}
}
function accountAction65(key,el){
 const a=account65
 if(a.working)return
 switch(key){
  case 'login65':if(a.phase==='known')void auth65('signIn');break
  case 'guest65':a.phase='guest';sync65();refreshPrices();break
  case 'back65':clear65();a.phase='known';a.key=who65();$('#address65').innerHTML=delivery65(calculate());sync65();refreshPrices();break
  case 'forgot65':$('#reset65').hidden=!$('#reset65').hidden;el.setAttribute('aria-expanded',String(!$('#reset65').hidden));break
  case 'eye65':{const pass=el.parentElement.querySelector('input');pass.type=pass.type==='password'?'text':'password';el.setAttribute('aria-pressed',String(pass.type==='text'));break}
  case 'leave65':void auth65('leave');break
  case 'delete65':case 'keep65':$('#confirm65').hidden=key==='keep65';break
  case 'drop65':void auth65('drop');break
 }
}

