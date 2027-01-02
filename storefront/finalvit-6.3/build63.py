from pathlib import Path
import shutil,json,hashlib
source=Path('baseline/v6-0')
target=Path('web/v6-0')
if not (source/'api.php').is_file():
 raise SystemExit('De private basisversie 6.2 ontbreekt in baseline/.')
if Path('web').exists():
 raise SystemExit('Gebruik een schone werkmap zonder web/.')
shutil.copytree(Path('baseline'),Path('web'))
def src(f):return (source/f).read_text()
def emit(f,v):
 p=target/f
 p.write_text(v)
def between(s,left,right,part):
 a=s.index(left)
 b=s.index(right,a)
 return s[:a]+part+s[b:]
def once(s,old,new):
 assert s.count(old)==1, (old[:48],s.count(old))
 return s.replace(old,new)
api=src('api.php')
read=api[api.index(" if($a==='reviews')"):api.index(" if($a==='logout')")]
assert 'WebwinkelKeur::read' in read and 'order' not in read
emit('etalage.php',once(Path('etalage.php').read_text(),'/*REVIEWS63*/',read))
s=src('boot.js')
s=between(s,' const here=','function sessionReady','')
s=once(s,"fetch(root+'api.php'","fetch(root+(act==='store'?'etalage.php':'api.php')")
s=once(s,"if(code)await rpc('login',{code});","if(code)try{await rpc('login',{code})}catch{}")
s=once(s,"const {flags,settings,cms}=await rpc('store');","const {flags,settings,cms,testing}=await rpc('store');\n    window.FVGuest63=!testing;")
s=between(s,"    if(e.code===401","   }\n };","    retry();\n")
emit('boot.js',s)
s=src('integration.js').replace("fetch('/v6-0/api.php'","fetch('/v6-0/etalage.php'")
emit('integration.js',s)
s=src('trail.js')
for key in ['function grant(yes){','async function pump(){','function event(name,items,delta){','function mount(group,cart=null){']:
 s=once(s,key,key+"\n   if(window.FVGuest63!==false)return;")
s=s.replace("get active(){return !!f.journey}","get active(){return window.FVGuest63===false&&!!f.journey}").replace("get route(){return f.attribution}","get route(){return window.FVGuest63===false?f.attribution:'direct'}")
emit('trail.js',s)
s=src('test.js')
s=once(s,"async function rpc(act,data={}){","""async function public63(act,data={}){
 const res=await fetch('/v6-0/etalage.php',{method:'POST',headers:{'Content-Type':'application/json','X-FV60':'1'},
   body:JSON.stringify({act,lang:lang(),...data}),cache:'no-store',credentials:'same-origin',redirect:'error'});
 const obj=await res.json();
 if(!res.ok)throw new Error(obj.error||t('Probeer het later opnieuw.','Please try again later.'));
 if(obj.settings)FVDelivery.apply(obj.settings);
 return obj;
}
async function rpc(act,data={}){
 if(window.FVGuest63===true){
  if(act==='quote')return public63('quote',{country:data.country,items:data.items});
  throw new Error(t('Deze functie is niet beschikbaar.','This feature is unavailable.'));
 }""")
s=once(s,"nav.innerHTML=(s?","nav.innerHTML=(s&&!window.FVGuest63?")
s=once(s,"function orderBox(){","""function orderBox(){
 if(window.FVGuest63)return '<aside class="stack"><div class="panel"><h2>'+t('Jouw bestelling','Your order')+'</h2>'+summary(quote)+
  '<div class="border"><p>'+t('Dit is een voorbeeld. Je kunt de verzendkosten en het totaal controleren. Betalen is nog niet mogelijk.','This is a preview. You can check delivery costs and the total. Payment is not available yet.')+'</p>'+
  '<a href="'+shop()+'">'+t('Verder winkelen','Continue shopping')+'</a></div></div></aside>';""")
s=once(s,"  s=await rpc('state',{id:entryOrder});sessionReady();screen='start';\n  const delivery=await rpc('store');","""  const delivery=await public63('basket');
  window.FVGuest63=!delivery.testing;
  if(window.FVGuest63){
   entryOrder=null;focus=null;auditCode=null;
   s={catalog:delivery.catalog,orders:[],generation:0,focus:null,mollie:false,analytics:false};
   keys=Object.keys(s.catalog).filter(k=>/^g[0-9]{1,14}$/.test(k)&&'g'+s.catalog[k]?.group===k);
  }else{
   s=await rpc('state',{id:entryOrder});sessionReady();
  }
  screen='start';""")
s=once(s,"FVEditorial.lookup(editorial56,path().slice(5))","FVEditorial.lookup(editorial56,path())")
s=once(s,"if(!s&&!signingIn62)login();throw e","if(!s&&!signingIn62){root.textContent=t('De kassa kon niet worden geladen. Ververs de pagina.','The checkout could not load. Refresh the page.')}throw e")
s=once(s,'async function refresh(silent=false){',"""async function refresh(silent=false){
 if(window.FVGuest63) {
  const snapshot=await public63('basket');
  editorial56={...snapshot.cms,flags:snapshot.flags};
  s.catalog=snapshot.catalog;
  return checkout();
 }""")
s=between(s,"    FVTrial.clear();await rpc('logout');","  }\n  if(action==='history')","    FVTrial.clear();await rpc('logout');location.replace(shop());return;\n")
emit('test.js',s)
def components(ext):
 return '\n'.join(Path(f'{n}63.{ext}').read_text()+('\n' if n=='category' and ext=='js' else '') for n in ('category','product'))
emit('layout.css',src('layout.css')+'\n'+components('css'))
emit('layout.js',src('layout.js').replace('FinalVit · 6.2','FinalVit · 6.3')+'\n'+components('js'))
emit('winkel/shop.js',once(src('winkel/shop.js'),' try{window.FVFoot62(source56,',""" const main63=document.getElementById('shop-main');
 if(main63){
  const language63=nl?'nl':'en';
  try{window.FVCategory63?.(main63,language63,current)}catch(e){console.error('FinalVit category',e.name)}
  try{window.FVProduct63?.(main63,language63,current)}catch(e){console.error('FinalVit product',e.name)}
 }
 try{window.FVFoot62(source56,"""))
# Keep the preview of the next tier distinct from the current basket.
emit('winkel/shop.js',once((target/'winkel/shop.js').read_text(),
 "t('Samen in winkelwagen · ','In cart together · ')",
 "t('Na toevoegen van '+q+' extra · ','After adding '+q+' more · ')"))

expected=json.loads(Path('release.json').read_text())
for name,digest in expected.items():
 if hashlib.sha256((Path('web')/name).read_bytes()).hexdigest()!=digest:
  raise ValueError('Controleer de bronversie voor '+name)
print('Acht bestanden van FinalVit 6.3 gecontroleerd.')
