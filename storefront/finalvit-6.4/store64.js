let view64
function mount64(){
 if(!window.FVCart64)return
 view64?.destroy()
 view64=null
 const full=current===cart(),lang=nl?'nl':'en'
 const link=a=>{
  if(a==='lang')return go(translate(nl?'en':'nl')||t('/cart/','/nl/winkelwagen/'))
  go(({home,shop:shop(),account:account(),support:t('/nl/klantenservice/','/customer-support/')})[a])
 }
 const sync=next=>{
  const change=Array.from(new Set([...Object.keys(db.s.cart),...Object.keys(next)])).filter(k=>db.s.cart[k]!==next[k])
  if(!change.every(k=>db.lookup(k)&&Number.isSafeInteger(next[k]??0)&&(next[k]??0)>=0&&(next[k]??0)<=db.capacity(k)))throw Error('basket')
  for(const k of change)db.set(k,next[k]||0)
  checkoutState.undo=null
  counters()
  if(product)updateBuy()
 }
 view64=window.FVCart64({
   lang,mini:!full,testing:window.FVGuest63===false,
   stock:k=>db.available(k),cart:()=>db.s.cart,sync,
   link,favourite:id=>window.FVWish61.save(id),cartPage:()=>go(cart()),
   checkoutPage:()=>handoff45(),
   decorate:root=>{if(full)published64(root,document.getElementById('shop-main'),'cart')}
 })
 if(full){
   const consent=document.getElementById('fv60-panel')
   if(consent)document.body.append(consent)
  }
}
