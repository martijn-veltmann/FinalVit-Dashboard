function brand(k){return pick(k).brand?`<span class="over">${esc(pick(k).brand)}</span>`:''}
function head(){
 let current=s.stage,steps=[t('Winkelwagen','Cart'),t('Gegevens','Details'),t('Betalen','Payment')]
 return `<header><div class="top"><div class="wrap">${btn(current===0||current===3?'shop':'prev',ic('back',16)+t(current===1?'Winkelwagen':current===2?'Terug':'Verder winkelen',current===1?'Your cart':current===2?'Back':'Continue shopping'),'link')}
 <span class="safe">${ic('shield',16)} ${t('Veilig afrekenen','Secure checkout')}</span>
 <div>${btn('help',t('Klantenservice','Customer service')+ic('down',13),'link')}<i></i>${btn('lang',ic('world',16)+s.lang.toUpperCase()+ic('down',13),'link','',t('Taal wijzigen','Change language'))}</div></div></div>
 <div class="mainbar"><div class="wrap">
 ${btn('home','<img class="logo" src="@@logo" alt="FinalVit">','logoButton','',t('Verder winkelen','Continue shopping'))}
 <nav aria-label="${t('Bestelstappen','Order steps')}">${steps.map((n,i)=>`${i?'<i></i>':''}<button type="button" class="step ${i<=current?'active':''}" ${i<current&&current<3?'data-a="step" data-k="'+i+'"':'disabled'} ${i===current?'aria-current="step"':''}><span>${i<current?ic('check',16):i+1}</span>${n}</button>`).join('')}</nav>
 <div class="tools">${current===3?'':`${btn('browse',ic('search',21),'tool search64','',t('Product zoeken','Search products'))}${btn('account',ic('person',22)+`<span>${t('Account','Account')}</span>`,'link','',t('Mijn account','My account'))}
 ${btn('favorites',ic('heart',22)+(s.fav.length?'<b>'+s.fav.length+'</b>':''),'tool heart','',t('Favorieten','Favourites'))}
 ${btn('mini',ic('bag',23)+'<b>'+(s.paid?0:qty())+'</b>','tool','',t('Winkelwagen openen','Open basket'))}`}</div>
 </div></div></header>`
}
const favBtn=k=>btn('fav',ic('heart',19),'tool fav'+(s.fav.includes(parent(k))?' liked':''),k,t('Favoriet','Favourite')+' · '+name(k),'aria-pressed="'+s.fav.includes(parent(k))+'"')
function row(k,compact=false,q=stored()){
 const p=pick(k),line=q.lines[k],n=s.cart[k],label=esc(name(k)),a=meta(k),hint=tierHint(k)
 const opens=s.paid?'none':'product'
 return `<article class="row ${compact?'short':''}">
 ${btn(opens,photo(k),'photobox',k,name(k))}
 <div class="itemdesc">${!compact?brand(k):''}${btn(opens,label,'itemname',k)}
 <div class="meta">${compact?n+' × '+cash(line.price)+' '+(a?'· ':''):''}${a}${!compact&&p.variant[s.lang]?btn('change',ic('edit',14),'editFlavour',k,t('Smaak wijzigen','Change flavour')):''}</div>
 ${!p.stock?`<small class="error">${t('Niet beschikbaar','Unavailable')}</small>`:p.review?'<small class="error">'+t('Etiket in controle','Label under review')+'</small>':''}
 ${!compact&&n>1?'<span class="meta">'+cash(line.price)+t(' per stuk',' each')+(line.pct?' · −'+line.pct+'%':'')+'</span>':''}
 ${hint&&!compact?btn('discounts',ic('tag',15)+hint,'tier link',k):''}</div>
 ${compact?'':`<div class="stepper">${btn('less',ic('minus',17),'',k,t('Eén minder','Decrease')+' · '+name(k))}<input data-qty="${k}" type="number" min="1" max="99" inputmode="numeric" value="${n}" aria-label="${t('Aantal','Quantity')} ${label}">${btn('more',ic('plus',18),'',k,t('Eén meer','Increase')+' · '+name(k),n>=99?'disabled':'')}</div>`}
 <div class="linecost">${line.pct&&!compact?'<del>'+cash(n*p.cents)+'</del>':''}${cash(line.amount)}</div>
 ${compact?'':`<div class="rowtools">${favBtn(k)}${btn('remove',ic('trash',18),'tool',k,t('Verwijder','Remove')+' · '+name(k))}</div>`}</article>`
}
function undo(){return s.undo?`<div class="undo" role="status">${t('Artikel verwijderd','Item removed')} ${btn('undo',t('Ongedaan maken','Undo'),'lineLink')}</div>`:''}
function cartRows(q){return `<div class="products surface">${Object.keys(s.cart).map(k=>row(k,false,q)).join('')}<div class="rowend">${btn('browse',ic('plus',19)+t('Artikel toevoegen','Add an item'),'link') }${btn('share',ic('share',17)+t('Delen','Share'),'link')}</div></div>`}
function card(k){
 return `<article class="suggestion surface">${favBtn(k)}${btn('product',photo(k),'preview',k,name(k))}<div class="prd">${brand(k)}${btn('product',esc(name(k)),'itemname',k)}<span class="meta">${meta(k)}</span>
 <div class="buy"><b>${cash(pick(k).cents)}</b>${btn('add',ic('plus',22),'round',k,t('Voeg toe','Add')+' · '+name(k))}</div></div></article>`
}
function moreProducts(){
 const suggestions=['122114','11833','11626','10744','11704','11853','11835','11681','11851','11838','11631','10739','11846'].filter(k=>!s.cart[k]&&pick(k)?.stock)
 if(!suggestions.length)return ''
 const count=Math.min(suggestions.length,4)
 return `<section class="recs"><div class="between"><h2>${t('Misschien ook iets voor jou','You might also like')}</h2><div class="arrows">${btn('rotate',ic('back',19),'circle',-1,t('Vorige artikelen','Previous products'))}${btn('rotate',ic('arrow',19),'circle',1,t('Volgende artikelen','Next products'))}</div></div><div class="suggestions">${Array.from({length:count},(_,i)=>card(suggestions[((first+i)%suggestions.length+suggestions.length)%suggestions.length])).join('')}</div></section>`
}
function savings(q){
 return `<div class="savings">
 ${btn('coupon',ic('tag',20)+`<span>${s.code?esc(s.code):t('Kortingscode','Discount code')}</span>`+(s.code?ic('edit',17):ic('plus',19)),'wideAction')}
 ${btn('points',ic('gift',24)+`<span><b>${t('Spaarpunten','Rewards')}</b><small>${t('Alleen na inloggen','Sign-in required')}</small></span><em>${t('Meer info','Details')}</em>`+ic('next',16),'reward wideAction')}
 </div>`
}
function breakdown(q,receipt=false,count=qty()){
 const charged=q.total!==null
 return `<div class="breakdown">
 ${pair(plural(count),cash(q.full))}
 ${q.tier?pair(t('Staffelkorting','Quantity discount'),'− '+cash(q.tier),'saving'):''}
 ${q.discount?pair((s.code==='COUPON60'?t('Partnerkorting','Partner discount'):s.code==='FRIEND60'?t('Vriendenbon','Friend voucher'):t('Kortingscode','Discount code'))+(receipt?'':btn('clear',ic('close',14),'clear','',t('Korting verwijderen','Remove discount'))),'− '+cash(q.discount),'saving'):''}
 ${charged?pair(t('Verzending','Delivery')+' · '+esc(country(s.ship.country)),q.freight===0?t('Gratis','Free'):cash(q.freight)):''}
 ${pair(charged?t('Totaal','Total'):t('Subtotaal','Subtotal'),cash(charged?q.total:q.net),'total')}
 ${charged?`<details class="vat"><summary>${t('Inclusief ','Includes ')+cash(q.vat)+t(' btw',' VAT')} ${ic('down',14)}</summary>${q.taxes.map(x=>pair(t('Btw ','VAT ')+fmt(x.bp/100)+'%',cash(x.tax))).join('')}</details>`:fail?`<div class="error" role="alert">${esc(fail)}</div>`:q.ready&&!q.reason?`<div class="shipping" role="status">${t('Bezorgkosten berekenen…','Calculating delivery…')}</div>`:q.reason?`<div class="error" role="alert">${addressError(q)}</div>`:`<div class="shipping">${ic('truck',21)}<span>${s.stage?t('Vul je bezorgadres in voor de verzendkosten en het totaal.','Enter your delivery address to see shipping and the total.'):t('We berekenen de verzendkosten bij het afrekenen, zodra je adres bekend is.','We calculate shipping at checkout once you enter your address.')}</span></div>`}
 </div>`
}
const cta=q=>btn('forward',ic('lock',18)+`<span>${[t('Naar afrekenen','Checkout'),fail?t('Probeer opnieuw','Try again'):t('Naar betalen','Continue to payment'),io.testing?(s.method==='mollie'?t('Naar Mollie','Go to Mollie'):t('Betaling oefenen','Practise payment')):t('Proefbetaling','Simulate payment')][s.stage]}</span>`+ic('arrow',20),'primary','','',q.reason||!qty()||(s.stage===1&&!canAdvance65(q))||(s.stage===2&&(io.testing?!rated:!canSimulate(q)))?'disabled':'')
function sidebar(q){
 const done=false,form=s.stage>0
 return `<aside><section class="surface order">
 <div class="between"><h2>${s.stage===0?t('Overzicht','Summary'):t('Je bestelling','Your order')}</h2>${form&&!done?btn('mini',t('Wijzig','Edit'),'lineLink'):''}</div>
 ${form?`<div class="shortlist">${Object.keys(s.cart).map(k=>row(k,true,q)).join('')}</div>`:''}
 ${!done?savings(q):''}
 <div data-price>${breakdown(q,done)}</div>
 ${done||s.stage===1?'':`<div class="desktopCTA">${cta(q)}</div>`}
 ${s.stage<2&&!io.testing?`<img class="payments" src="@@pay" alt="${nlBankBrand.name}, Bancontact, Visa, Mastercard, PayPal, Apple Pay, Google Pay">`:''}
 ${s.stage===2?'<small class="secure">'+ic('shield',16)+(io.testing?t('Proefbetaling · je betaalt niets.','Test payment · no charge.'):t('Je betaalt niets. Kies straks hoe de betaling verloopt.','No charge. Choose the payment outcome next.'))+'</small>':''}
 </section>
 ${!done?`<div class="earn" data-earn>${earning(q)}</div>`:''}</aside>`
}
const earning=()=>''
function mobileBar(q){return s.paid||!qty()?'':`<div class="mobileCTA"><div><small>${q.total==null?t('Subtotaal','Subtotal'):t('Totaal','Total')}</small><strong>${cash(q.total??q.net)}</strong></div>${cta(q)}</div>`}
