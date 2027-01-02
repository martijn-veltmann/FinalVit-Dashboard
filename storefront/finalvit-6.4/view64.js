const input=(group,k,title,props='')=>`<label class="field ${k}"><span>${title}</span><input autocomplete="off" maxlength="100" name="${group}-${k}" data-area="${group}" data-name="${k}" value="${esc(s[group][k])}" ${props}></label>`
function fields(group){
 const g=s[group],f=(k,n,e,req=true)=>input(group,k,t(n,e),req?'required pattern=".*\\S.*"':'')
 const options=[...D.countries].sort((a,b)=>country(a).localeCompare(country(b),s.lang))
 return `<div class="fields">
 ${f('first','Voornaam','First name')}${f('last','Achternaam','Last name')}
 ${group==='invoice'||s.extras?f('company','Bedrijfsnaam (optioneel)','Company (optional)',false):''}
 <label class="field all"><span>${t('Land','Country')}</span><select name="${group}-country" data-area="${group}" data-name="country" required><option value="">${t('Kies een land','Select a country')}</option>${options.map(k=>`<option value="${k}" ${g.country===k?'selected':''}>${esc(country(k))}</option>`).join('')}</select></label>
 ${f('zip','Postcode','Postcode')}${f('city','Plaats','City')}${f('street','Straat','Street')}${f('number','Huisnummer','House number')}
 ${group==='invoice'||s.extras?f('extra','Toevoeging (optioneel)','Address line 2 (optional)',false):''}
 </div><p class="error" data-validation="${group}" role="alert">${zipMessage(g)}</p>`
}
const zipMessage=g=>g.zip?.trim()&&g.country&&!zipValid(g)?g.country==='NL'?t('Gebruik een postcode zoals 1234 AB.','Enter a postcode like 1234 AB.'):t('Gebruik vier cijfers voor een Belgische postcode.','Use four digits for a Belgian postcode.'):''
const check=(k,label)=>`<label class="tick"><input type="checkbox" name="${k}" data-check="${k}" ${s[k]?'checked':''}><span>${label}</span></label>`
const displayAddr=a=>[esc([a.first,a.last].join(' ')),esc(a.company),esc([a.street,a.number,a.extra].filter(Boolean).join(' ')),esc([a.zip,a.city].join(' ')),esc(country(a.country))].filter(Boolean).join('<br>')
function detailsPage(q){
 return `<form id="addressForm" novalidate autocomplete="off">
 <section class="surface formbox"><div class="between"><h2>${t('Contactgegevens','Contact details')}</h2>${btn('sample',ic('edit',15)+t('Vul voorbeeld in','Fill example'),'link accent')}</div>
 <div class="fields">${input('contact','email',t('E-mailadres','Email address'),'type="email" required placeholder="naam@example.com"') }${input('contact','tel',t('Telefoon (optioneel)','Phone (optional)'),'type="tel"')}</div>
 <small class="fine">${t('Gebruik voorbeeldgegevens. Je adres blijft op dit scherm.','Use sample details. Your address stays on this screen.')}</small>
 <div class="divide"></div><h2>${t('Bezorgadres','Delivery address')}</h2>
 ${fields('ship')}
 ${btn('extra',ic(s.extras?'minus':'plus',17)+t('Bedrijfsnaam of toevoeging','Company or apartment'),'link accent')}
 ${check('bill',t('Mijn factuuradres wijkt af','Use a different billing address'))}
 ${s.bill?`<h3>${t('Factuuradres','Billing address')}</h3>${fields('invoice')}`:''}
 <div data-rate aria-live="polite">${shippingCard(q)}</div>
 <details class="notes" ${s.note?'open':''}><summary>${t('Opmerking bij je bestelling','Add an order note')} ${ic('down',17)}</summary><textarea maxlength="280" data-note rows="2">${esc(s.note)}</textarea></details>
 <p class="error" id="formError" role="alert"></p></section></form>`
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
 return `<footer><div class="hills"></div><div class="footarea"><div class="wrap"><div>FinalVit <small>· 6.4</small></div><div>${btn('help',t('Hulp bij bestellen','Help with ordering'))}${io.checkout&&io.testing?btn('orders',t('Bestellingen','Orders'))+btn('logout',t('Uitloggen','Sign out')):''}${btn('support',t('Klantenservice','Customer service'))}</div></div></div></footer>`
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
 $('#formError').textContent=fail;queueQuote()
}



