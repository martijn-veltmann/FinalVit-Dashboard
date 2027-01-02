const input=(group,k,title,props='')=>`<label class="field ${k}"><span>${title}</span><input autocomplete="off" maxlength="100" name="${group}-${k}" data-area="${group}" data-name="${k}" value="${esc(s[group][k])}" ${props}></label>`

const allCountries65=[...new Set([...D.countries,...fvAddress.countries])]
const zipInfo=g=>fvAddress.check(g.country,g.zip||'')
const zipMessage=g=>g.zip?.trim()&&g.country&&!zipValid(g)?t('Gebruik een postcode zoals ','Enter a postcode like ')+zipInfo(g).example+'.':''
function fields(group){
 const g=s[group], f=(key,n,e,req=true)=>input(group,key,t(n,e),'dir="auto" '+(req?'required pattern=".*\\S.*"':''))
 const options=[...allCountries65].sort((a,b)=>country(a).localeCompare(country(b),s.lang))
 return `<div class="fields addressFields65">
 ${f('first','Voornaam','First name')}${f('last','Achternaam','Last name')}
 ${group==='invoice'||s.extras?f('company','Bedrijfsnaam (optioneel)','Company (optional)',false):''}
 <label class="field all"><span>${t('Land','Country')}</span><select name="${group}-country" data-area="${group}" data-name="country" required><option value="">${t('Kies een land','Select a country')}</option>${options.map(k=>`<option value="${k}" ${g.country===k?'selected':''}>${esc(country(k))}</option>`).join('')}</select></label>
 <div data-unavailable="${group}" class="all note65" role="status" ${!g.country||group!=='ship'||D.countries.includes(g.country)?'hidden':''}>${t('Voor dit land is nog geen verzendtarief ingericht.','There is no delivery rate set up for this country yet.')}</div>
 ${input(group,'zip',t('Postcode','Postcode'),(g.country==='IE'?'':'required ')+'dir="ltr" autocapitalize="characters" placeholder="'+esc(zipInfo(g).example)+'"')}
 ${f('number','Huisnummer','House number')}
 ${f('extra','Toevoeging (optioneel)','Apartment or suffix (optional)',false)}
 <div class="all lookup65" data-lookup="${group}" ${g.country==='NL'?'':'hidden'}>
 <label class="tick"><input type="checkbox" data-lookup-enable="${group}" ${g.auto?'checked':''}><span>${t('Vul straat en plaats aan via PDOK','Find street and city using PDOK')}<small>${t('Alleen postcode en huisnummer gaan naar PDOK.','Only the postcode and house number go to PDOK.')}</small></span></label>
 <small data-found="${group}" role="status"></small></div>
 ${f('street','Straat','Street')}${f('city','Plaats','City')}
 </div><p class="error" data-validation="${group}" role="alert">${zipMessage(g)}</p>`
}
const look65={}
function stopLookup65(group){
 const old=look65[group]
 if(old){clearTimeout(old.timer);old.ctrl.abort();delete look65[group]}
 message65('[data-found="'+group+'"]','')
}
function lookup65(group,reason){
 stopLookup65(group)
 const g=s[group],get=q65(group),scope='[data-found="'+group+'"]'
 if(reason==='country'){
  g.auto=false;g.found=null
  get('zip').placeholder=zipInfo(g).example
  get('zip').required=g.country!=='IE'
  $('[data-lookup="'+group+'"]').hidden=g.country!=='NL'
  $('[data-lookup-enable="'+group+'"]').checked=false
  $('[data-unavailable="'+group+'"]').hidden=group!=='ship'||!g.country||D.countries.includes(g.country)
 }
 if(reason==='street'||reason==='city'){g.found=null;return}
 if(g.found&&['zip','number','extra'].includes(reason)){
   for(const k of ['city','street'])if(g[k]===g.found[k])g[k]=get(k).value=''
   g.found=null
 }
 if(!g.auto||g.country!=='NL'||!zipValid(g)||!g.number?.trim())return
 if(g.street?.trim()||g.city?.trim())return
 const item={ctrl:new AbortController()}
 look65[group]=item
 item.timer=setTimeout(async()=>{
   message65(scope,t('Adres zoeken…','Finding address…'))
   const match=await fvAddress.lookupNL(g.zip,g.number,g.extra||'',item.ctrl.signal)
   if(look65[group]!==item||!host.isConnected||s.stage!==1||s[group]!==g||!get('street')||g.street?.trim()||g.city?.trim())return
   if(!match){message65(scope,t('Vul zelf je straat en plaats in.','Please enter your street and city.'));return}
   g.found=match
   for(const name of ['street','city']){
    g[name]=get(name).value=match[name];get(name).removeAttribute('aria-invalid')
    get(name).closest('label').querySelector('.field-error')?.remove()
   }
   message65(scope,t('Controleer je straat en plaats.','Check your street and city.'))
   if(group==='ship')invalidate()
   refreshPrices();syncInvite65()
 },450)
}
const check=(k,label)=>`<label class="tick"><input type="checkbox" name="${k}" data-check="${k}" ${s[k]?'checked':''}><span>${label}</span></label>`
const displayAddr=a=>[esc([a.first,a.last].join(' ')),esc(a.company),esc([a.street,a.number,a.extra].filter(Boolean).join(' ')),esc([a.zip,a.city].join(' ')),esc(country(a.country))].filter(Boolean).join('<br>')

function detailsPage(q){
 return `<form id="addressForm" novalidate autocomplete="off"><section class="surface formbox flow65">
 ${entry65()}<p id="error65" class="error" role="alert"></p>
 <fieldset id="address65" hidden disabled>${delivery65(q)}</fieldset>
 <p class="error" id="formError" role="alert"></p></section></form>`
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
 return `${addressRecap()}<section class="surface formbox"><h2>${t('Hoe wil je betalen?','How would you like to pay?')}</h2>
 <div class="methods">${options.map(m=>`<label class="method"><input type="radio" name="method" value="${m}" ${s.method===m?'checked':''}><span>${m==='mollie'?t('Mollie-testbetaling','Mollie test payment'):m==='internal'?t('Betaling oefenen','Practise payment'):methodName(m)}</span>${m==='transfer'||io.testing?ic('bank',23):m==='card'?'<strong>VISA &nbsp; / &nbsp; Mastercard</strong>':`<strong class="${m}">${methodName(m)}</strong>`}</label>`).join('')}</div>
 ${io.testing?`<small class="fine">${t('Je betaalt niets en er wordt niets verzonden. De reservering duurt 15 minuten.','No charge or delivery. Items are reserved for 15 minutes.')}</small>
 ${s.method==='internal'||io.analytics?check('consent',s.method==='internal'?t('Meetproef in de testomgeving toestaan, zonder Google Analytics','Allow test analytics without sending data to Google Analytics'):t('Deel winkelstappen tot en met retour, proefnummer, taal, artikelcodes, aantallen en bedragen met Google Analytics (optioneel)','Share shopping steps through refunds, test order number, language, product codes, quantities and amounts with Google Analytics (optional)')):''}`:
 `<p class="fine">${t('Je bekijkt de betaalmogelijkheden. Deze testwinkel accepteert geen betalingen.','These are the payment options for this preview. Payments are disabled.')}</p>`}
 </section>`
}
function foot(){
 return `<footer><div class="hills"></div><div class="footarea"><div class="wrap"><div>FinalVit <small>· 6.5</small></div><div>${btn('help',t('Hulp bij bestellen','Help with ordering'))}${io.checkout&&io.testing?btn('orders',t('Bestellingen','Orders'))+btn('logout',t('Uitloggen','Sign out')):''}${btn('support',t('Klantenservice','Customer service'))}</div></div></div></footer>`
}
function paint(){
 if(mini)return
 const q=stored(),page=s.stage
 const title=[t('Winkelwagen','Your cart'),t('Jouw gegevens','Your details'),t('Betalen','Payment'),s.paid?.refund?t('Retourbevestiging','Refund confirmation'):t('Bevestiging','Confirmation')][page]
 document.documentElement.lang=s.lang
 document.title=title+' · FinalVit'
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




