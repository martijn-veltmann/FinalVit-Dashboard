const fs=require('fs'),assert=require('node:assert')
const read=p=>fs.readFileSync(p,'utf8')
const prev=p=>read((process.env.FV632||'../fv632/web/v6-0')+'/'+p)
const write=(name,body)=>{if(name.endsWith('.js'))new Function(body);fs.writeFileSync('web/v6-0/'+name,body)}
function replace(s,a,b){
 if(!s.includes(a))throw Error('missing '+a.slice(0,55))
 return s.replace(a,()=>b)
}
const data=JSON.parse(prev('winkel/FV.js').split(';window.FVMap60=')[0].slice(10))
const cat=require('./productLabels.json').map(p=>{
 const q=data.goods[data.groups[p.parent].nl];const v=q.variants.find(x=>x.group===p.group)||q
 assert.equal(v.price,p.cents)
 const photo=[...v.images,q.cardImage,...q.images].find(x=>x?.startsWith('/assets/')||x?.startsWith('/v6-0/winkel/'))||''
 assert(!photo||photo.startsWith('/assets/')||photo.startsWith('/v6-0/winkel/'))
 return {...p,pic:photo}
})
console.log(cat.length,cat.filter(x=>x.pic).length)
const combined=['address65','helpers64','checkout65','summary64','view64','panel64','simulation654','control64'].map(p=>read(p+'.js')).join('\n')
const comp=read('module.js').replace('__CAT__',()=>JSON.stringify(cat)).replace('__PARTS__',()=>combined)
 .replaceAll('@@nlBankMark','data:image/svg+xml;base64,'+fs.readFileSync('ideal-wero.svg').toString('base64'))
 .replaceAll('@@logo','/assets/086c12ecca988bff50-logo-finalvit-26-small.svg')
 .replaceAll('@@pay','/assets/635ba767276ae500c1-payment-icons-finalvit.webp')
 .replace('function attach(){','s.refreshOffer=()=>{invalidate();go(1)}\n function attach(){')
assert(!/1250|robin@example\.invalid.*points|FINALVIT5|testPayout|data-a="redeem"|Voorbeeldsaldo/.test(combined))
const layout=prev('layout.js').replaceAll('FinalVit · 6.3.2','FinalVit · 6.5.4')+'\n'+comp+'\n'+read('cms64.js')
write('layout.js',layout)
write('layout.css',prev('layout.css')+'\n'+read('scoped64.css')+'\n'+read('extra64.css')+'\n'+read('flow65.css')+'\n'+read('choice651.css')+'\n'+read('lookup651.css')+'\n'+read('simulation654.css'))
let store=prev('winkel/shop.js')
store=replace(store,'window.FVWish61={open:wishlist,','window.FVWish61={save,open:wishlist,')
store=replace(store,'function render(){',read('store64.js')+'\nfunction render(){\n view64?.destroy();view64=null;')
store=replace(store," if(consent)document.querySelector('body>footer')?.before(consent);"," if(consent)document.querySelector('body>footer')?.before(consent);\n try{mount64()}catch(e){console.error('Basket unavailable',e)}")
// Keep raw shop paths. Reading .href resolves them to absolute URLs, which localRoute46 deliberately rejects.
store=replace(store,'if(p.variants.length)quick.href=a.href;', 'if(p.variants.length)quick.href=prefix46+p.path;')
store=replace(store,'if(icon)icon.href=a.href','if(icon)icon.href=prefix46+dest')
write('winkel/shop.js',store)
write('winkel/journey.js',replace(prev('winkel/journey.js'),'function bag(){',`function bag(){
 if(typeof view64!=='undefined'&&view64){closePop();window.FVTrial?.bag(db.s.cart);view64.open();return}`))
let pay=prev('test.js')
const submit=pay.slice(pay.indexOf("   const optedIn=consent&&method==='mollie'"),pay.indexOf('   }finally{fields.disabled=false}'))
assert(submit.includes("rpc('create'"))
pay=replace(pay,submit,'   await submit64()\n')
pay=replace(pay,'function chrome(){',read('pay64.js').replace('__SUBMIT__',()=>submit)+"\nfunction chrome(){\n view64?.destroy();view64=null;")
pay=replace(pay,'}\nasync function checkout(validated',"\n try{mount64()}catch(e){console.error('Checkout unavailable',e)}\n}\nasync function checkout(validated")
pay=replace(pay,'function zipOk(){',"function zipOk(){\n if(destination==='IE'&&!addr.zip.trim())return true;")
write('test.js',pay)
