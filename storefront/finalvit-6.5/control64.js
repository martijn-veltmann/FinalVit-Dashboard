function go(stage,top=true){
 clearTimeout(time);notice.classList.remove('on');hide();s.undo=null;s.stage=stage
 if(stage===2&&!s.method)s.method=io.testing?(io.mollie?'mollie':'internal'):methods()[0]
 if(!s.paid&&s.stage===2&&calculate().total==null)s.stage=1
 paint()
 if(top)window.scrollTo(0,0)
}
function validate(){
 const f=$('#addressForm')
 if(!f)return false
 if(!active65())return false
 for(const g of (s.bill?['ship','invoice']:['ship']))if(zipValid(s[g])){
   s[g].zip=zipInfo(s[g]).normalized
   q65(g)('zip').value=s[g].zip
 }
 let error=''
 for(const node of f.querySelectorAll('input[data-area],select')){
  const g=s[node.dataset.area],key=node.dataset.name
  if(!node.checkValidity()||(key==='zip'&&!zipValid(g))){
   error=key==='zip'&&zipMessage(g)||t('Controleer ','Check ')+(node.closest('label')?.querySelector('span')?.textContent.toLowerCase()||t('je e-mailadres','your email address'))+'.'
   node.setAttribute('aria-invalid','true')
   node.focus({preventScroll:true})
   node.scrollIntoView({block:'center'})
   const el=document.createElement('span');el.setAttribute('role','alert');el.className='error field-error';el.textContent=error
   node.closest('label')?.querySelector('.field-error')?.remove()
   node.after(el)
   break
  }
 }
 return !error&&!!qty()&&!calculate().reason
}
function afterEdit(reopen='',msg=''){
 const invalid=calculate().invalid
 s.failed=''
 if(invalid||!qty()){s.redeem=0;s.code=''}
 if(!qty()&&!io.checkout)s.stage=0
 invalidate();setCode(s.code);io.sync(s.cart)
 if(s.stage===2)s.stage=1
 if(!reopen)hide()
 paint()
 if(reopen)show(reopen,'',true)
 if(invalid)msg=t('Korting verwijderd. ','Discount removed. ')+invalid
 if(msg)message(msg)
}
function change(k,n,reopen='',msg=''){
 if(!pick(k)||!Number.isInteger(n)||n<0||n>99||(n>0&&!pick(k).stock)){
  if($('#dialogError'))$('#dialogError').textContent=t('Kies een aantal van 1 tot 99.','Choose a quantity from 1 to 99.')
  else message(t('Kies een aantal van 1 tot 99.','Choose a quantity from 1 to 99.'))
  return
 }
 s.undo=null
 if(n===0){s.undo={cart:{...s.cart},code:s.code,redeem:s.redeem};delete s.cart[k]}else s.cart[k]=n
 afterEdit(reopen,msg)
}
function applyCode(){
 const c=$('#code').value.trim().toUpperCase()
 if(!Object.hasOwn(codes,c)){$('#dialogError').textContent=t('Deze code is niet geldig. Kies een voorbeeldcode.','Invalid code. Try a sample code.');return}
 const old=[s.code,s.redeem]
 s.code=c;s.redeem=0
 const q=calculate()
 if(q.invalid){
  ;[s.code,s.redeem]=old
  $('#dialogError').textContent=q.invalid
  return
 }
 couponText=''
 afterEdit('',t('Korting toegepast','Discount applied')+' · −'+cash(q.discount))
}
function importItems(){
 const next={...s.cart},seen=new Set(),value=$('#import').value.trim().replace(/^.*[?&]items=/,'')
 for(let row of value.split(',')){
  let [k,v]=row.split('x'),n=+v
  if(!/^\d{1,12}x[1-9]\d?$/.test(row)||!pick(k)?.stock||seen.has(k)||(next[k]||0)+n>99){
   $('#dialogError').textContent=t('Controleer de lijst en aantallen. De winkelwagen is niet gewijzigd.','Check the list and quantities. Your cart is unchanged.');return
  }
  seen.add(k);next[k]=(next[k]||0)+n
 }
 s.cart=next;s.undo=null;afterEdit('',t('Artikelen toegevoegd','Items added'))
}
function sample(){
 const c=s.ship.country||'NL', bill=s.bill
 if(account65.profile)request65('leave',account65.profile.sample).catch(()=>{})
 clear65()
 s.bill=bill
 const examples={NL:['Amsterdam','1011 PN'],BE:['Brussel','1000'],DE:['Berlin','10115'],FR:['Paris','75001'],IT:['Roma','00100'],GB:['London','SW1A 1AA']}
 const [city,zip]=examples[c]||[t('Voorbeeldstad','Sample City'),fvAddress.check(c,'').example||'10000']
 s.ship={first:'Sam',last:'Proef',street:c==='NL'?'Amstel':t('Voorbeeldstraat','Example Street'),number:c==='NL'?'1':'12',city,zip,country:c}
 s.contact={email:'sam@example.invalid',tel:''}
 account65.key='sam';account65.phase='checking'
 const n=account65.serial
 status652('sam').then(phase=>{
  if(account65.serial!==n||!host.isConnected)return
  if(phase!=='new'){block652(phase);return}
  account65.phase='new';sync65();refreshPrices()
  if(c==='NL'&&$('#address65'))lookup65('ship','sample')
 })
 if(s.bill)s.invoice={...s.ship}
 invalidate();paint()
}
function act(a,k,el){
 if(inFlight||account65.working)return
 if(s.paid&&a==='simShop'){io.link('shop');return}
 if(s.paid&&!['shop','home','help','support','lang','close'].includes(a))return
 if(['simSuccess','simCancel','simFail'].includes(a)){void result654(a);return}
 if(a?.endsWith('65')){accountAction65(a,el);return}
 if(a==='account'&&s.stage===1&&account65.profile){const details=$('.member65 details');details.open=true;details.scrollIntoView({block:'nearest'});return}
 const miniMode=mode==='mini'?'mini':''
 switch(a){
 case 'close':if(returnTo){const m=returnTo;returnTo='';show(m);return}hide();break
 case 'home':case 'shop':case 'account':case 'support':case 'orders':case 'logout':hide();io.link(a);break
 case 'continue':hide();if(!mini)io.link('shop');break
 case 'lang':
   if(!io.checkout){io.link('lang');return}
   s.lang=t('en','nl');io.langChange(s.lang);paint();break
 case 'prev':case 'step':
   if((a==='prev'?s.stage-1:+k)===0){hide();io.cartPage();return}
   go(1);return
 case 'goCheckout':hide();if(!io.checkout)io.checkoutPage();else if(s.stage===1)window.scrollTo(0,0);break
 case 'forward':void forward();break
 case 'browse':query='';show('browse');break
 case 'mini':case 'help':case 'share':case 'points':case 'favorites':show(a);break
 case 'rotate':first+=Number(k);$('.recs').outerHTML=moreProducts();break
 case 'fav':{
   const id=parent(k)
   if(io.favourite)io.favourite(id)
   else save(favouriteKey,JSON.stringify(s.fav.includes(id)?s.fav.filter(x=>x!==id):[...s.fav,id]))
   s.fav=getFav()
   paint()
   if(mode)show(mode,args,true)
   else message(s.fav.includes(id)?t('Bewaard bij je favorieten','Saved to favourites'):t('Uit je favorieten verwijderd','Removed from favourites'))
   break}
 case 'more':case 'less':case 'remove':change(k,a==='remove'?0:s.cart[k]+(a==='more'?1:-1),miniMode);break
 case 'undo':if(s.undo){Object.assign(s,s.undo);s.undo=null;afterEdit(miniMode)}break
 case 'refresh':void refreshStock();break
 case 'product':case 'change':case 'discounts':
  if(mode)returnTo=mode
  token=k;show(a,k);break
 case 'variant':show(mode,k);break
 case 'replace':
  if(!pick(k)?.stock)return
  if(k===token){hide();break}
  if((s.cart[k]||0)+s.cart[token]>99){$('#dialogError').textContent=t('Maximaal 99 per artikel.','Maximum 99 per item.');break}
  s.cart[k]=(s.cart[k]||0)+s.cart[token];delete s.cart[token];s.undo=null
  afterEdit(returnTo==='mini'?'mini':'',t('Smaak gewijzigd','Flavour updated'));returnTo='';break
 case 'bulk':change(args,Number(k),returnTo==='mini'?'mini':'',t('Staffelkorting toegepast','Quantity discount applied'));returnTo='';break
 case 'add':{
  const openMini=!s.stage||!!mode
  returnTo=''
  change(k,(s.cart[k]||0)+1,openMini?'mini':'',openMini?'':t('Toegevoegd','Added'))
  break}
 case 'coupon':couponText=s.code;show('coupon');break
 case 'codeSelect':$('#code').value=k;$('#dialogError').textContent='';$('#code').focus();break
 case 'clear':s.code='';s.redeem=0;couponText='';afterEdit('',t('Korting verwijderd','Discount removed'));break
 case 'sample':sample();break
 case 'extra':s.extras=!s.extras;paint();break
 case 'copy':{
  const field=$('#export');field.select()
  let ok=false
  try{ok=document.execCommand('copy')}catch{}
  el.textContent=ok?t('Gekopieerd','Copied'):t('Selectie kopiëren met ⌘C of Ctrl+C','Press ⌘C or Ctrl+C to copy')
  break}
 }
}
async function refreshStock(){
 try{
  const result=await fetch('/v6-0/etalage.php',{method:'POST',credentials:'same-origin',cache:'no-store',redirect:'error',headers:{'X-FV60':'1','Content-Type':'application/json'},body:JSON.stringify({act:'store',lang:s.lang})})
  if(!result.ok)throw Error()
  const data=await result.json()
  if(!host.isConnected||mode!=='browse')return
  if(!io.checkout){location.reload();return}
  for(const p of catalog)p.stock=data.flags[p.group]===true
  D.apply(data.settings);invalidate();s.stage=1;paint();show('browse','',true)
  $('#results [data-a=refresh]').textContent=t('Bijgewerkt','Updated')
 }catch{message(t('Verversen is niet gelukt.','Refresh failed.'))}
}
host.addEventListener('click',e=>{
 e.stopPropagation()
 if(inFlight)return
 if(e.target===modal){
  const r=modal.getBoundingClientRect()
  if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)hide()
  return
 }
 const el=e.target.closest('button[data-a]')
 if(el&&!el.disabled)act(el.dataset.a,el.dataset.k,el)
})
host.addEventListener('submit',e=>{
 e.stopPropagation()
 e.preventDefault()
 if(e.target.id==='couponForm')applyCode()
 if(e.target.id==='importForm')importItems()
 if(e.target.id==='addressForm')void forward()
})
host.addEventListener('input',e=>{
 e.stopPropagation()
 const n=e.target
 if(n.id==='search'){query=n.value;$('#results').innerHTML=results();return}
 if(n.hasAttribute('data-note'))s.note=n.value
 if(n.dataset.area){
  const g=s[n.dataset.area],key=n.dataset.name
  if(key==='country'&&g.country&&n.value!==g.country){for(let k of ['city','zip','street','number','extra']){g[k]='';let elem=$('[name="'+n.dataset.area+'-'+k+'"]');if(elem)elem.value=''}s.method=''}
  g[key]=n.value;n.removeAttribute('aria-invalid');n.closest('label')?.querySelector('.field-error')?.remove()
  if(key==='email'){message65('#error65','');recognise65()}
  if(n.dataset.area==='ship'&&['country','street','zip','number','city','extra'].includes(key))invalidate()
  if(['ship','invoice'].includes(n.dataset.area)&&['country','street','zip','number','city','extra'].includes(key))lookup65(n.dataset.area,key)
  refreshPrices()
 }
})
host.addEventListener('change',e=>{
 e.stopPropagation()
 const n=e.target
 if(n.name==='orderMode65'){
  if(!account65.working&&mayJoin65()&&ready65()&&n.checked&&['account','guest'].includes(n.value)){
   account65.choice=n.value
   message65('#error65','')
   syncInvite65()
   refreshPrices()
  }
 }else if(n.dataset.name==='zip'&&zipValid(s[n.dataset.area])){
  n.value=s[n.dataset.area].zip=zipInfo(s[n.dataset.area]).normalized
 }else if(n.dataset.qty){
  const v=Number(n.value),k=n.dataset.qty
  if(n.value.trim()&&Number.isInteger(v)&&v>=1&&v<=99)change(k,v,mode==='mini'?'mini':'')
  else{n.value=s.cart[k];message(t('Kies een aantal van 1 tot 99.','Choose a quantity from 1 to 99.'))}
 }else if(n.dataset.check){
  s[n.dataset.check]=n.checked
  if(n.dataset.check==='bill'&&s.bill&&!s.invoice.country)s.invoice.country=s.ship.country||''
  if(n.dataset.check==='bill'){stopLookup65('invoice');paint()}
  if(n.dataset.check==='consent')io.analyticsChange(s.method,s.consent)
 }else if(n.name==='method'){s.method=n.value;s.consent=false;io.analyticsChange(s.method,false);paint()}
})
host.addEventListener('keydown',e=>{if(e.key==='Enter'&&e.target.dataset?.qty){e.preventDefault();e.target.blur()}})
modal.addEventListener('cancel',e=>{e.preventDefault();if(!inFlight)hide()})
