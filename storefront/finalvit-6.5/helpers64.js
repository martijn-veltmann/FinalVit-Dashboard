const items=Object.fromEntries(catalog.map(p=>[p.group,p])),pick=k=>items[String(k)]
const esc=v=>String(v??'').replace(/[<>"'&]/g,c=>({'<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;','&':'&amp;'}[c]))

const t=(n,e)=>s.lang==='nl'?n:e,fmt=n=>new Intl.NumberFormat(t('nl-NL','en-GB')).format(n),cash=n=>new Intl.NumberFormat(t('nl-NL','en-IE'),{currency:'EUR',style:'currency'}).format(n/100),country=k=>k?new Intl.DisplayNames([s.lang],{type:'region'}).of(k):'',name=k=>pick(k).title[s.lang],qty=()=>Object.values(s.cart).reduce((a,b)=>a+b,0),plural=(n=qty())=>n+' '+(n===1?t('artikel','item'):t('artikelen','items'))
const paths={
arrow:'M3 12h17m-6-6 6 6-6 6',back:'M21 12H4m6-6-6 6 6 6',next:'m9 6 6 6-6 6',down:'m6 9 6 6 6-6',plus:'M5 12h14M12 5v14',minus:'M5 12h14',close:'M5 5l14 14m0-14L5 19',check:'m4 12 5 5L20 6',
heart:'M20 5.9c-2.45-2.5-6.1-1.6-8 1-2-2.6-5.55-3.5-8-1-2.5 2.5-1.45 6.15.5 8L12 21l7.5-7.1c1.95-1.85 3-5.5.5-8Z',
bag:'M4.6 7.5h14.8l1.5 13.4H3.1L4.6 7.5ZM8.1 9V6.4a3.9 3.9 0 0 1 7.8 0V9',
person:'M16.4 7a4.4 4.4 0 1 1-8.8 0 4.4 4.4 0 0 1 8.8 0ZM3.4 21c0-4.4 3.5-7 8.6-7s8.6 2.6 8.6 7',
lock:'M6 10h12q2 0 2 2v8q0 2-2 2H6q-2 0-2-2v-8q0-2 2-2ZM7 10V7a5 5 0 0 1 10 0v3M12 15v2',
world:'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0ZM2 12h20M12 2c5 4 5 16 0 20-5-4-5-16 0-20Z',
trash:'M3 6h18M9 6V3h6v3m-10 0 1.2 14q.1 1.4 1.5 1.4h8.6q1.4 0 1.5-1.4L19 6M10 10l.3 7M14 10l-.3 7',
share:'M8 11l8-5m-8 7 8 5m5-13a2.8 2.8 0 1 1-5.6 0 2.8 2.8 0 0 1 5.6 0ZM8 12a2.8 2.8 0 1 1-5.6 0A2.8 2.8 0 0 1 8 12Zm13 7a2.8 2.8 0 1 1-5.6 0 2.8 2.8 0 0 1 5.6 0Z',
gift:'M4 10v11h16V10M2 7h20v4H2ZM12 7v14M12 7C11-1 1 1 6 6q.9 1 6 1Zm0 0c1-8 11-6 6-1q-.9 1-6 1Z',
tag:'M3 3h8l10.2 10.1q1 1 0 2L15.1 21q-1 1-2 0L3 11ZM9 7.5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Z',
truck:'M2 17V5h13v12H9m-7 0h2m11-9h4l3 5v4h-1.7m-5.3 0h.5M9 17a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Zm11.5 0a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Z',
pin:'M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0ZM15 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
edit:'M15 5l4 4M4 16 17.5 2.5l4 4L8 20l-5 1 1-5Z',search:'M18 10.5a7.5 7.5 0 1 1-15 0 7.5 7.5 0 0 1 15 0ZM16 16l5.5 5.5',
shield:'M12 2C9 4.1 6 4.8 3.8 5v6.6c0 4.2 3.4 8.4 8.2 10.4 4.8-2 8.2-6.2 8.2-10.4V5C18 4.8 15 4.1 12 2ZM8 12l2.7 2.7 5.4-5.5',
leaf:'M21 3C16 7 5 2 4 13c-.3 5 4 7.8 8 6 7-2 9-10 9-16ZM2 22c3-5 8-9 13-12',card:'M4 5h16q2 0 2 2v10q0 2-2 2H4q-2 0-2-2V7q0-2 2-2ZM2 10h20M6 15h3',
print:'M6 8V3h12v5M6 17H2V8h20v9h-4M6 14h12v7H6ZM17 11h1',
copy:'M9 9h12v12H9zM5 15H3V3h12v2',redo:'M3 9a9.3 9.3 0 1 1 1 8M3 3v6h6',
bank:'M2 9h20L12 3 2 9Zm3 3v6m4-6v6m6-6v6m4-6v6M2 21h20',box:'M2.8 7 12 2l9.2 5v10L12 22l-9.2-5ZM3 7l9 5 9-5M12 12v10m-5-17L16 10',
help:'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0ZM9.1 9a3 3 0 1 1 4.5 2.6c-1 .6-1.6 1-1.6 2.5m0 3h.01',
star:'M12 2c.4 6 3.8 9.5 10 10-6 .4-9.5 3.8-10 10-.4-6.4-4.2-9.5-10-10 6-.4 9.6-4 10-10Z'
}
const ic=(k,n=20)=>`<svg width="${n}" height="${n}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${paths[k]}"/></svg>`
const btn=(a,html,cl='',k='',aria='',extra='')=>`<button type="button" class="${cl}" ${a==='none'?'disabled':''} data-a="${a}" data-k="${esc(k)}" ${aria?'aria-label="'+esc(aria)+'"':''} ${extra}>${html}</button>`
const pair=(n,v,c='')=>`<div class="pair ${c}"><span>${n}</span><span>${v}</span></div>`
const photo=k=>pick(k).pic?`<img src="${esc(pick(k).pic)}" alt="${esc(name(k))}">`:`<span class="noimg">${ic('leaf',26)}${t('Geen foto','No photo')}</span>`
const meta=k=>[pick(k).variant[s.lang],pick(k).volume[s.lang]].filter(Boolean).map(esc).join(' · ')

const zipValid=g=>!!g.country&&zipInfo(g).valid
const addressReady=a=>!!(allCountries65.includes(a.country)&&zipValid(a)&&a.street?.trim()&&a.number?.trim()&&a.city?.trim())

function addressError(q){
 return {stock:t('Verwijder artikelen die niet beschikbaar zijn.','Remove unavailable items to continue.'),tax:t('Voor deze artikelen is levering in dit land nog niet beschikbaar. Kies een ander land of wijzig je winkelwagen.','Delivery to this country is unavailable for these items. Choose another country or edit your cart.'),weight:t('Voor een artikel ontbreekt het verzendgewicht. Pas je winkelwagen aan of kies een ander land.','A shipping weight is missing. Edit your cart or choose another country.'),limit:t('Het pakket is te zwaar voor dit land. Verlaag het aantal.','The parcel exceeds the weight limit. Reduce the quantity.'),country:t('Voor dit land ontbreekt een verzendtarief.','There is no delivery rate for this country yet.')}[q.reason]||''
}

function methods(){
 return [...({NL:['ideal'],BE:['bancontact'],IT:['bancomat']}[s.ship.country]||[]),'card','paypal','apple','transfer']
}
// NL co-branding. Move to standalone Wero only after the provider confirms this merchant's migration.
// This is customer-facing artwork, never a new payment method or a date-based change to the API.
const nlBankBrand=Object.freeze({name:'iDEAL | Wero',image:'@@nlBankMark'})
const methodName=k=>({ideal:nlBankBrand.name,bancontact:'Bancontact',bancomat:'BANCOMAT Pay',card:t('Creditcard','Credit or debit card'),paypal:'PayPal',apple:'Apple Pay',transfer:t('Bankoverschrijving','Bank transfer')})[k]

const stored=calculate
const message=msg=>{clearTimeout(time);notice.textContent=msg;notice.classList.add('on');time=setTimeout(()=>notice.classList.remove('on'),3000)}
const tierHint=k=>{
 let n=s.cart[k]||0,r=pick(k),level=[3,6,24,50].findIndex((a,i)=>a>n&&r.tiers[i]>(D.basket({[k]:n||1}).lines[k].pct||0))
 return level<0?'':t('Vanaf ','From ')+[3,6,24,50][level]+t(' stuks ',' items ')+r.tiers[level]+t('% korting','% off')
}
