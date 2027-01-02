const titles=()=>({mini:t('Winkelwagen','Cart'),favorites:t('Favorieten','Favourites'),browse:t('Artikel toevoegen','Add an item'),coupon:t('Kortingscode','Discount code'),points:t('Spaarpunten','Rewards'),product:t('Product bekijken','Product details'),change:t('Smaak wijzigen','Change flavour'),discounts:t('Staffelkorting','Quantity discounts'),share:t('Winkelwagen delen','Share cart'),account:t('Mijn FinalVit','My FinalVit'),help:t('Klantenservice','Customer service')})
const alertBox='<p id="dialogError" class="error" role="alert"></p>'
const codeLabel=code=>({COUPON60:t('Partnercode · 10% korting','Partner code · 10% off'),FRIEND60:t('Vriendenbon · € 5 vanaf € 50','Friend voucher · €5 on €50 or more')})[code]
function coupons(q){
 return `<form id="couponForm"><label for="code">${t('Vul je kortingscode in','Enter your code')}</label><div class="fieldrow"><input id="code" maxlength="50" autocomplete="off" autocapitalize="characters" value="${esc(couponText)}" placeholder="${t('Kortingscode','Discount code')}"><button class="primary">${t('Toepassen','Apply')}</button></div>${alertBox}</form>
 ${s.code?`<div class="problem">${t('Nu toegepast','Currently applied')} · ${s.code||t('Puntenbon','Points voucher')} (−${cash(q.discount)})<br>${t('Een nieuwe geldige code vervangt deze korting.','A valid new code replaces this discount.')} ${btn('clear',t('Verwijder','Remove'),'lineLink')}</div>`:''}
 <h3>${t('Probeer een voorbeeldcode','Try a sample code')}</h3>
 ${Object.keys(codes).map(k=>btn('codeSelect',`<div><b>${k}</b><small>${codeLabel(k)}</small></div>${ic('plus',18)}`,'option',k)).join('')}
 <p class="fine">${t('Gebruik één proefcode per bestelling. Actieartikelen zijn uitgesloten. De vriendenbon is alleen voor nieuwe klanten met een winkelwagen zonder actieartikelen.','Use one test code per order. Sale items are excluded. Friend vouchers require a new customer and no sale items in the cart.')}</p>`
}
const norm=v=>v.normalize('NFD').replace(/\p{M}/gu,'').toLowerCase().trim()
function results(){
 const words=norm(query).split(/\s+/),favs=mode==='favorites'
 const matches=catalog.filter(i=>favs?s.fav.includes(i.parent):words.every(w=>norm([i.name.nl,i.name.en,i.group,i.sku,i.brand].join(' ')).includes(w))).sort((a,b)=>a.title[s.lang].localeCompare(b.title[s.lang],s.lang))
 return `<div class="between"><small>${plural(matches.length)}</small>${favs?'':btn('refresh',ic('redo',14)+t('Verversen','Refresh'),'link')}</div>`+(matches.map(i=>{
 let k=i.group
 return `<article class="result">${btn('product',photo(k),'',k,name(k))}<div>${brand(k)}${btn('product',esc(name(k)),'itemname',k)}<small>${meta(k)} ${i.review?t('· Etiket in controle','· Label under review'):s.cart[k]?('· '+s.cart[k]+t(' in je mand',' in cart')):''}</small><b>${cash(i.cents)}</b></div>${favs?favBtn(k):''}${btn('add',ic('plus',21),'round',k,t('Voeg toe','Add')+' · '+name(k),!i.stock||s.cart[k]>=99?'disabled':'')}</article>`
 }).join('')||`<p>${favs?t('Tik op een hartje om een artikel te bewaren.','Tap a heart to save an item.'):t('Geen resultaten. Probeer een andere zoekterm.','No results. Try a different search.')}</p>`)
}
function productPanel(k){
 const p=pick(k),variants=catalog.filter(i=>i.parent===p.parent),x=mode==='change',q=calculate()
 const price=q.lines[k]?.price??p.cents
 return `<div class="detail">${mode!=='discounts'?photo(k):''}<div>${brand(k)}<h3>${esc(name(k))}</h3><span class="meta">${esc(p.volume[s.lang])}</span><b>${cash(price)} ${t('per stuk','each')}</b><small>${p.review?t('Etiket in controle · alleen als voorbeeld','Label under review · preview only'):p.stock?t('Op voorraad','In stock'):t('Niet beschikbaar','Unavailable')}</small></div></div>
 ${variants.length>1&&mode!=='discounts'?`<h3>${t('Smaak','Flavour')}</h3><div class="chips">${variants.map(i=>btn('variant',esc(i.variant[s.lang]),i.group===k?'chosen':'',i.group)).join('')}</div>`:''}
 ${p.tiers.some(Boolean)?`<div class="tiers">${[3,6,24,50].map((n,i)=>p.tiers[i]&&p.tiers[i]!==p.tiers[i-1]?btn('bulk',`<span>${t('Vanaf ','From ')+n+t(' stuks',' units')} · −${p.tiers[i]}%</span><b>${cash(D.basket({[k]:n}).lines[k].price)} ${t('p.st.','each')}</b>`,'option',n,'',!p.stock||x||s.cart[k]>=n?'disabled':''):'').join('')}</div>`:''}
 ${alertBox}${btn(x?'replace':'add',x?t('Smaak bewaren','Save flavour'):ic('plus')+t('In winkelwagen','Add to cart'),'primary',k,'',!p.stock||(!x&&s.cart[k]>=99)?'disabled':'')}`
}
function sharing(){
 const text=Object.entries(s.cart).map(([k,n])=>k+'x'+n).join(',')
 return `<p>${t('Deze lijst bevat alleen artikelnummers en aantallen. De ontvanger kan de lijst hier weer invoeren.','This list includes only product numbers and quantities. The recipient can import the list here.')}</p>
 ${text?`<label class="field">${t('Jouw lijst','Your list')}<input id="export" value="${esc(location.origin+t('/nl/winkelwagen-delen/','/share-cart/')+'?items='+text)}" readonly></label>${btn('copy',ic('copy',16)+t('Lijst kopiëren','Copy list'),'outline')}`:''}
 <form id="importForm"><label class="field">${t('Een lijst toevoegen','Add a shared list')}<input id="import" autocomplete="off" maxlength="1800" value="${esc(importText)}" placeholder="11838x1,11851x1"></label>${alertBox}<button class="primary">${t('Toevoegen aan winkelwagen','Add to cart')}</button></form>`
}
function modalBody(q){
 switch(mode){
 case 'coupon':return coupons(q)
 case 'points':return '<p>'+t('Je kunt alleen punten verzilveren als je bent ingelogd en je saldo is bevestigd. Je spaaraccount is nog niet gekoppeld aan deze testwinkel.','To redeem points, sign in and have your balance verified. This preview is not connected to your rewards account yet.')+'</p>'+btn('close',t('Verder','Continue'),'primary')
 case 'product':case 'discounts':case 'change':return productPanel(args)
 case 'share':return sharing()
 
 case 'favorites':case 'browse':return (mode==='browse'?`<label class="search">${ic('search',21)}<input type="search" id="search" autocomplete="off" placeholder="${t('Naam, merk of artikelnummer','Name, brand or product number')}" aria-label="${t('Product zoeken','Search products')}" value="${esc(query)}"></label>`:'')+`<div id="results">${results()}</div>`
 case 'mini':return `${undo()}${qty()?`<div class="bagrows">${Object.keys(s.cart).map(k=>row(k,false,q)).join('')}</div>
 ${btn('browse',ic('plus',17)+t('Artikel toevoegen','Add an item'),'link accent')}
 <div class="miniFoot">${breakdown(q)}${btn('goCheckout',t(s.stage?'Verder met afrekenen':'Afrekenen','Checkout')+ic('arrow',18),'primary','','',q.reason==='stock'?'disabled':'')}
 ${btn('step',t('Bekijk winkelwagen','View cart'),'lineLink',0)}${btn('continue',t('Verder winkelen','Continue shopping'),'lineLink')}</div>`:empty()}`
 case 'help':return '<p>'+t('De verzendkosten en btw verschijnen na het invullen van je bezorgadres. Voor deze test kun je één kortingscode gebruiken naast je staffelkorting. Er wordt niets verzonden.','Delivery and VAT appear once you enter your address. You can apply one test coupon alongside quantity discounts. Nothing will be shipped.')+'</p>'+btn('support',t('Klantenservice','Customer service'),'primary')
 }
}
function show(next,k='',keep=false){
 const scroll=keep?modal.scrollTop:0
 if(next==='mini')returnTo=''
 mode=next;args=k
 const side=['browse','favorites','mini'].includes(mode)
 if(!modal.open)prevEl=document.activeElement
 modal.className=side?'side':''
 modal.innerHTML=`<div class="panelHead"><h2 id="modalHeading">${titles()[mode]}${mode==='mini'?' ('+qty()+')':''}</h2>${btn('close',ic('close',22),'circle','',t('Sluiten','Close'))}</div><div class="panelBody">${modalBody(stored())}</div>`
 if(!modal.open)modal.showModal()
 document.body.classList.add('locked')
 modal.scrollTop=scroll
 if(!keep&&mode==='coupon')$('#code').focus()
 if(!keep&&mode==='browse'&&innerWidth>700)$('#search').focus()
}
function hide(){
 attempt654=null
 mode='';args='';returnTo='';document.body.classList.remove('locked')
 if(modal.open)modal.close()
 modal.innerHTML=''
 if(prevEl?.isConnected)prevEl.focus({preventScroll:true})
}
