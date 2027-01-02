let view64
function mount64(){
 if(!window.FVCart64||!s||auditCode||screen!=='start')return
 view64?.destroy()
 function sync(next){
  const before=cart
  const proposed=basketFromGroups(next)
  if(consent&&method==='mollie'){
    for(const k of new Set([...Object.keys(cart),...Object.keys(proposed)])){
     if(cart[k]!==proposed[k])FVTrial.change(k,cart[k]||0,proposed[k]||0)
    }
  }
  cart=proposed;syncBasket(before,cart)
  history.replaceState({checkout51:JSON.stringify(grouped(cart))},'',path())
 }
 function link(a){
  if(a==='orders'||a==='logout'){
   const action=nav.querySelector('[data-act="'+(a==='orders'?'history':'logout')+'"]')
   if(action)action.click()
   return
  }
  location.assign(({home:shop(),shop:t('/nl/producten/','/shop/'),account:t('/nl/mijn-account/','/my-account/'),support:t('/nl/klantenservice/','/customer-support/')})[a])
 }
 function analyticsChange(mode,yes){
   if(window.FVGuest63)return
   if(method!==mode)token=nonce()
   method=mode;consent=!!yes
   FVTrial.grant(method==='mollie'&&consent&&s.analytics)
   if(quote&&consent&&FVTrial.active)FVTrial.event('begin_checkout',cart)
 }
 async function requestQuote(items,market,code){
   const list=basketFromGroups(items),id=token,route=FVTrial.route
   let data
   if(window.FVGuest63&&code){
    const res=await fetch('/v6-0/korting64.php',{method:'POST',credentials:'same-origin',cache:'no-store',redirect:'error',headers:{'X-FV60':'1','Content-Type':'application/json'},body:JSON.stringify({act:'quote',lang:lang(),country:market,items:list,code})})
    if(!res.ok)throw Error('offer')
    data=await res.json()
   }else data=await rpc('quote',{country:market,items:list,attribution:route})
   if(id!==token||screen!=='start'||!s||route!==FVTrial.route)throw Error('expired')
   selectDestination(market);quote=data.quote
   if(quote&&consent&&method==='mollie'&&FVTrial.active)FVTrial.event('begin_checkout',cart)
   return quote
 }
 async function place(rated,ship,selected,allowed){
   if(window.FVGuest63||!s||busy||screen!=='start'||submitted||!rated||rated!==quote||!['internal','mollie'].includes(selected)||(selected==='mollie'&&!s.mollie))throw Error(t('Controleer je bestelling.','Check your order.'))
   if(method!==selected||consent!==allowed)analyticsChange(selected,allowed)
   addr={street:ship.street,zip:ship.zip,number:ship.number,city:ship.city}
   if(!hasAddress()||quote.market!==destination||!Number.isInteger(quote.total))throw Error(t('Controleer je bezorgadres.','Check the delivery address.'))
   busy=true
   try{await submit64()}
   finally{busy=false}
 }
 view64=window.FVCart64({
  lang:lang(),checkout:true,testing:!window.FVGuest63,stock:k=>s.catalog['g'+k]?.stock,cart:()=>grouped(cart),
  mollie:!!s.mollie,consent,analytics:!!s.analytics,sync,quote:requestQuote,dirty:()=>{token=nonce();quote=null},
  cartPage:()=>location.assign(t('/nl/winkelwagen/','/cart/')),link,place,analyticsChange,
  langChange:value=>{
   nl=value==='nl'
   document.documentElement.lang=value
   history.replaceState({checkout51:JSON.stringify(grouped(cart))},'',path())
   const info=editorial56&&FVEditorial.lookup(editorial56,path())
   if(info){
    window.FVFoot62(editorial56,value)
    const fresh=document.createElement('main')
    fresh.innerHTML='<div class="grid"></div>'
    FVEditorial.amend(editorial56,info,lang(),fresh,true)
    if(fresh.querySelector('[data-native="checkout"]'))root.replaceChildren(...fresh.children)
    FVEditorial.metadata(info.page)
   }
  },
  decorate:(node,state)=>{
   published64(node,root,'checkout')
   if(window.FVGuest63||state.stage!==2)return
   const section=node.querySelector('.methods')?.parentElement
   if(section){
    const extra=document.createElement('details')
    extra.className='notes'
    extra.innerHTML='<summary>'+t('Partner en spaarprogramma testen','Test affiliate and rewards')+'</summary>'+programme().replace('id="programme"','id="route64"').replace('for="programme"','for="route64"')
    section.append(extra)
    extra.querySelector('#route64')?.addEventListener('change',e=>{
      const v=e.target.value
      if(!Object.hasOwn(routes50,v))return
      FVTrial.choose(v);token=nonce();quote=null
      try{sessionStorage.removeItem('fv64.source')}catch{}
      state.code=v==='friend'?'FRIEND60':v.endsWith('_coupon')?'COUPON60':''
      state.refreshOffer()
    })
   }
  }
 })
}
async function submit64(){
__SUBMIT__
}
