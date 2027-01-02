// Track lookup state separately from checkout details. Only the server proxy sees
// the normalised postcode and house number. Suffix matching stays in the browser.
const addresses651=new WeakMap(),look65={}
const allCountries65=[...new Set([...D.countries,...fvAddress.countries])]
const zipInfo=g=>fvAddress.check(g.country,g.zip||'')
const zipMessage=g=>g.zip?.trim()&&g.country&&!zipValid(g)&&!(g.country==='NL'&&addresses651.get(g)?.editingZip)?t('Gebruik een postcode zoals ','Enter a postcode like ')+zipInfo(g).example+'.':''
const addressKey651=g=>JSON.stringify([g.country,zipInfo(g).normalized,g.number?.trim(),g.extra?.trim().toUpperCase()||''])
function status651(g){
 if(!addresses651.has(g)){
  // An existing delivery profile or “Fill example” can already have an address.
  // Discard those values if the visitor replaces its postcode, number or suffix.
  const source=g.country==='NL'&&g.street&&g.city?{street:g.street,city:g.city}:null
  addresses651.set(g,{key:addressKey651(g),source,phase:'idle'})
 }
 return addresses651.get(g)
}
const tickFields651=['zip','number','street','city']
function input(group,k,title,props=''){
 const tick=tickFields651.includes(k),verified=tick&&status651(s[group]).phase==='found'
 const field=`<input autocomplete="off" maxlength="100" name="${group}-${k}" data-area="${group}" data-name="${k}" value="${esc(s[group][k])}" ${props}${verified?' data-verified':''}>`
 return `<label class="field ${k}"><span>${title}</span>${tick?`<span class="addressInput651">${field}<span class="addressTick651" aria-hidden="true">${ic('check',15)}</span></span>`:field}</label>`
}
function hint651(g){
 switch(status651(g).phase){
  case 'found':return t('Adres gevonden. Je kunt het aanpassen.','Address found. You can edit it.')
  case 'pending':return t('We zoeken je adres op…','Looking up your address…')
  case 'manual':return g.street?.trim()&&g.city?.trim()?t('Je hebt je adres zelf ingevuld.','You entered your address manually.'):t('Vul zelf je straat en plaats in.','Please enter your street and city.')
  default:return t('Met je postcode en huisnummer vullen we je straat en plaats in.','We use your postcode and house number to fill in your street and city.')
 }
}
function fields(group){
 const g=s[group], f=(key,n,e,req=true)=>input(group,key,t(n,e),'dir="auto" '+(req?'required pattern=".*\\S.*"':''))
 const options=[...allCountries65].sort((a,b)=>country(a).localeCompare(country(b),s.lang))
 return `<div class="fields addressFields65">
 ${f('first','Voornaam','First name')}${f('last','Achternaam','Last name')}
 ${group==='invoice'||s.extras?f('company','Bedrijfsnaam (optioneel)','Company (optional)',false):''}
 <label class="field all"><span>${t('Land','Country')}</span><select name="${group}-country" data-area="${group}" data-name="country" required><option value="">${t('Kies een land','Select a country')}</option>${options.map(k=>`<option value="${k}" ${g.country===k?'selected':''}>${esc(country(k))}</option>`).join('')}</select></label>
 <div data-unavailable="${group}" class="all note65" role="status" ${!g.country||group!=='ship'||D.countries.includes(g.country)?'hidden':''}>${t('Voor dit land is nog geen verzendtarief ingericht.','There is no delivery rate set up for this country yet.')}</div>
 ${input(group,'zip',t('Postcode','Postcode'),(g.country==='IE'?'':'required ')+'dir="ltr" autocapitalize="characters" placeholder="'+esc(zipInfo(g).example)+'"')}
 ${input(group,'number',t('Huisnummer','House number'),'dir="auto" required pattern=".*\\S.*"'+(g.country==='NL'?' inputmode="numeric"':''))}
 ${f('extra','Toevoeging (optioneel)','Apartment or suffix (optional)',false)}
 <small class="all addressHelp651" data-lookup="${group}" data-found="${group}" role="status" ${g.country==='NL'?'':'hidden'}>${hint651(g)}</small>
 ${f('street','Straat','Street')}${f('city','Plaats','City')}
 </div><p class="error" data-validation="${group}" role="alert">${zipMessage(g)}</p>`
}
function statusView651(group,phase){
 const g=s[group],get=q65(group)
 status651(g).phase=phase
 for(const name of tickFields651)get(name)?.toggleAttribute('data-verified',phase==='found')
 const note=$('[data-found="'+group+'"]')
 if(note&&note.textContent!==hint651(g))note.textContent=hint651(g)
}
function stopLookup65(group){
 const old=look65[group]
 if(old){
  clearTimeout(old.timer);clearTimeout(old.progress);old.ctrl.abort();delete look65[group]
  if(status651(old.g).phase==='pending')status651(old.g).phase='manual'
 }
}
host.addEventListener('focusout',e=>{
 const n=e.target
 if(n.dataset?.name!=='zip')return
 const g=s[n.dataset.area]
 status651(g).editingZip=false
 message65('[data-validation="'+n.dataset.area+'"]',zipMessage(g))
})
function lookup65(group,reason){
 const g=s[group],get=q65(group),state=status651(g),key=addressKey651(g)
 if(reason==='zip')state.editingZip=true
 if(reason==='country'){
  state.editingZip=false
  get('zip').placeholder=zipInfo(g).example
  get('zip').required=g.country!=='IE'
  get('number').inputMode=g.country==='NL'?'numeric':'text'
  $('[data-lookup="'+group+'"]').hidden=g.country!=='NL'
  $('[data-unavailable="'+group+'"]').hidden=group!=='ship'||!g.country||D.countries.includes(g.country)
 }
 if(reason==='street'||reason==='city'){
  stopLookup65(group)
  statusView651(group,'manual')
  return
 }
 const sample=reason==='sample'
 if(state.key===key&&!sample)return
 stopLookup65(group)
 state.key=key
 if(state.source&&!sample){
  for(const name of ['street','city'])if(g[name]===state.source[name])g[name]=get(name).value=''
  state.source=null
 }
 statusView651(group,'idle')
 if(g.country!=='NL'||!zipValid(g)||!g.number?.trim())return
 if(!sample&&g.street?.trim()&&g.city?.trim()){statusView651(group,'manual');return}
 const item={g,ctrl:new AbortController()}
 look65[group]=item
 const current=()=>look65[group]===item&&host.isConnected&&s.stage===1&&s[group]===g&&key===addressKey651(g)&&get('street')&&get('city')
 item.timer=setTimeout(async()=>{
   if(!current())return
   item.progress=setTimeout(()=>{if(current())statusView651(group,'pending')},400)
   const match=await fvAddress.lookupNL(g.zip,g.number,g.extra||'',item.ctrl.signal)
   clearTimeout(item.progress)
   if(!current())return
   delete look65[group]
   // Never replace a manual correction, even if a browser has filled it without firing input.
   const names=['street','city']
   if(!match||names.some(k=>get(k).value.trim()&&get(k).value!==match[k])){
    statusView651(group,'manual');return
   }
   const changed=names.some(k=>g[k]!==match[k])
   state.source=match
   for(const name of names){
    g[name]=get(name).value=match[name];get(name).removeAttribute('aria-invalid')
    get(name).closest('label').querySelector('.field-error')?.remove()
   }
   statusView651(group,'found')
   if(changed&&group==='ship')invalidate()
   if(changed)refreshPrices()
 },350)
}
const check=(k,label)=>`<label class="tick"><input type="checkbox" name="${k}" data-check="${k}" ${s[k]?'checked':''}><span>${label}</span></label>`
const displayAddr=a=>[esc([a.first,a.last].join(' ')),esc(a.company),esc([a.street,a.number,a.extra].filter(Boolean).join(' ')),esc([a.zip,a.city].join(' ')),esc(country(a.country))].filter(Boolean).join('<br>')

function detailsPage(q){
 return `<form id="addressForm" novalidate autocomplete="off"><section class="surface formbox flow65">
 ${entry65()}<p id="error65" class="error" role="alert"></p>
 <fieldset id="address65" hidden disabled>${delivery65(q)}</fieldset>
 <p class="error" id="formError" role="alert"></p><div class="desktopCTA">${cta(q)}</div></section></form>`
}
function delivery65(q){
 return `<div class="divide"></div><div class="between"><h2>${t('Bezorgadres','Delivery address')}</h2></div>
 ${fields('ship')}
 ${input('contact','tel',t('Telefoon (optioneel)','Phone (optional)'),'type="tel"')}
 ${btn('extra',ic(s.extras?'minus':'plus',17)+t('Bedrijfsnaam','Company'),'link accent')}
 ${check('bill',t('Mijn factuuradres wijkt af','Use a different billing address'))}
 ${s.bill?`<h3>${t('Factuuradres','Billing address')}</h3>${fields('invoice')}`:''}
 <div data-rate aria-live="polite">${shippingCard(q)}</div>
 <details class="notes" ${s.note?'open':''}><summary>${t('Opmerking bij je bestelling','Add an order note')} ${ic('down',17)}</summary><textarea maxlength="280" data-note rows="2">${esc(s.note)}</textarea></details>
 <div id="invite65" hidden></div>`
}
function shippingCard(q){
 if(!q.ready||q.total===null&&!q.reason)return ''
 if(q.reason)return `<div class="error problem">${addressError(q)} ${btn('mini',t('Wijzig artikelen','Edit items'),'lineLink')}</div>`
 return `<div class="delivery">${ic('truck',24)}<div><b>${t('Thuisbezorging','Home delivery')}</b><small>${esc(country(s.ship.country))}</small></div><b>${q.freight===0?t('Gratis','Free'):cash(q.freight)}</b></div>`
}
function addressRecap(done=false){
 return `<section class="formbox surface"><div class="between"><h2>${t('Bezorging','Delivery')}</h2>${done?'':btn('step',t('Wijzig','Edit'),'lineLink',1)}</div>
 <div class="recap"><div>${ic('pin',20)}<div>${displayAddr(s.ship)}</div></div><div>${ic('person',20)}<div>${[s.contact.email,s.contact.tel].filter(Boolean).map(esc).join('<br>')}</div></div>
 ${s.bill?'<div>'+ic('card',20)+'<div>'+t('Factuuradres','Billing address')+'<br>'+displayAddr(s.invoice)+'</div></div>':''}</div>
 ${s.note?`<p style="overflow-wrap:anywhere">${esc(s.note)}</p>`:''}</section>`
}
function paymentPage(q){
 const options=io.testing?[...(io.mollie?['mollie']:[]),'internal']:methods()
 return `${addressRecap()}${mayJoin65()&&account65.choice==='account'?'<p class="fine">'+t('Je hebt gekozen voor een account. Deze proef slaat geen echte gegevens op.','You chose to create an account. This preview does not store real details.')+'</p>':''}<section class="surface formbox"><h2>${t('Hoe wil je betalen?','How would you like to pay?')}</h2>
 ${preview654()?'<div id="simNotice654" role="status"></div>':''}<div class="methods">${options.map(m=>`<label class="method"><input type="radio" name="method" value="${m}" ${s.method===m?'checked':''}><span>${m==='mollie'?t('Mollie-testbetaling','Mollie test payment'):m==='internal'?t('Betaling oefenen','Practise payment'):methodName(m)}</span>${m==='transfer'||io.testing?ic('bank',23):m==='ideal'?`<img class="bank-mark" width="84" height="32" alt="" src="${nlBankBrand.image}">`:m==='card'?'<strong>VISA &nbsp; / &nbsp; Mastercard</strong>':`<strong class="${m}">${methodName(m)}</strong>`}</label>`).join('')}</div>
 ${io.testing?`<small class="fine">${t('Je betaalt niets en er wordt niets verzonden. De reservering duurt 15 minuten.','No charge or delivery. Items are reserved for 15 minutes.')}</small>
 ${s.method==='internal'||io.analytics?check('consent',s.method==='internal'?t('Meetproef in de testomgeving toestaan, zonder Google Analytics','Allow test analytics without sending data to Google Analytics'):t('Deel winkelstappen tot en met retour, proefnummer, taal, artikelcodes, aantallen en bedragen met Google Analytics (optioneel)','Share shopping steps through refunds, test order number, language, product codes, quantities and amounts with Google Analytics (optional)')):''}`:
 `<p class="fine">${t('Je kunt de betaling simuleren. Je betaalt niets en er wordt niets verzonden.','You can simulate a payment. Nothing will be charged or shipped.')}</p>`}
 </section>`
}
function foot(){
 return `<footer><div class="hills"></div><div class="footarea"><div class="wrap"><div>FinalVit <small>· 6.5.4</small></div><div>${btn('help',t('Hulp bij bestellen','Help with ordering'))}${io.checkout&&io.testing?btn('orders',t('Bestellingen','Orders'))+btn('logout',t('Uitloggen','Sign out')):''}${btn('support',t('Klantenservice','Customer service'))}</div></div></div></footer>`
}
function paint(){
 if(mini)return
 const q=stored(),page=s.stage
 const title=[t('Winkelwagen','Your cart'),t('Jouw gegevens','Your details'),t('Betalen','Payment'),s.paid?.refund?t('Retourbevestiging','Refund confirmation'):t('Bevestiging','Confirmation')][page]
 document.documentElement.lang=s.lang
 document.title=title+' · FinalVit'
 if(page===3&&s.paid&&preview654()){
  root.innerHTML=head()+confirmation654()+foot()
  return
 }
 root.innerHTML=head()+`<main class="wrap">
 <div class="heading"><h1>${title}</h1>${!page&&qty()?'<span>'+plural()+'</span>':''}
 ${page===1||page===2?btn('prev',ic('back',16)+(page===1?t('Winkelwagen','Cart'):t('Gegevens','Details')),'lineLink'):''}</div>
 ${undo()}
 ${qty()?`<div class="layout"><div class="left">${page===0?cartRows(q):page===1?detailsPage(q):page===2?paymentPage(q):''}</div>${sidebar(q)}</div>`:empty()}
 ${!page?moreProducts():''}
 </main>`+foot()+mobileBar(q)
 if(page===1)sync65()
 io.decorate?.(root,s)
 queueQuote()
}
function empty(){return `<div class="surface empty">${ic('bag',42)}<h2>${t('Je winkelwagen is leeg','Your cart is empty')}</h2>${btn('shop',t('Verder winkelen','Continue shopping')+ic('arrow'),'primary')}${btn('share',t('Winkelwagen importeren','Import cart'),'lineLink')}</div>`}
function refreshPrices(){
 const q=calculate()
 if(!$('#addressForm')||!$('[data-price]'))return
 $('[data-price]').innerHTML=breakdown(q)
 $('[data-earn]').innerHTML=earning(q)
 $('[data-rate]').innerHTML=shippingCard(q)
 $('.desktopCTA').innerHTML=cta(q)
 $('.mobileCTA').outerHTML=mobileBar(q)
 for(const k of ['ship','invoice']){
  const n=$('[data-validation="'+k+'"]')
  if(n)n.textContent=zipMessage(s[k])
 }
 $('#formError').textContent=fail;syncInvite65();queueQuote()
}
