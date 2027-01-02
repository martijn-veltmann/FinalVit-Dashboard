
 const {setup}=require('./fixture.cjs'), assert=require('node:assert/strict')
 ;(async()=>{const {p,open,go,close,failures}=await setup({width:1366,height:900,initialRole:'guest'})
 try{
 const rpc=async(op,opts={})=>{
 const r=await go('cms.php',{op,id:'home',...opts})
 assert.equal(r.status,200,op+' '+r.body.slice(0,115))
 return JSON.parse(r.body).state}
 const cms=await rpc('read'),pages=structuredClone(cms.active)
 for(const l of ['en','nl']){
  pages[l].blocks.push({type:'products',id:'cards-test',heading:'QA',items:['11838','10739','11851','11834'].map(group=>({group}))},{type:'product',id:'solo-test',group:'11838'})
 }
 const draft=await rpc('save',{version:cms.version,pages})
 await open('/nl/')
 assert.equal(await p.locator('[data-bid="cards-test"]').count(),0)
 const pub=await rpc('publish',{version:draft.version})
 const widths=[320,360,390,402,540,601,760,768,1024,1100,1280,1366,1440,1920]
 const issues=[],counts={checked:0,quick:0,options:0}
 const check=async route=>{
 const r=await p.evaluate(async()=>{
  await document.fonts.ready
  const main=document.querySelector('#shop-main')
  const problems=[],list=[...main.querySelectorAll('li.product,.shelf>li.card,.wc-block-grid__product,.fv60-product')]
  const rect=n=>n.getBoundingClientRect()
  if(document.documentElement.scrollWidth>innerWidth+2)problems.push('overflow')
  let quick=0,options=0
  for(const n of list){
   const el=s=>n.querySelector(s),btn=el('.pc-action'),photo=el('.pc-photo'),title=el('.pc-title'),pic=el('img'),price=el('.pc-price'),link=el('.pc-link'),fav=el('.pc-fav')
   if(!n.matches('.fvpc')||!title||!price||!photo||!link){problems.push('unconverted');continue}
   const m=rect(n)
   if(!m.width)continue
   const css=getComputedStyle(n)
   if(main.matches('.fc63')&&getComputedStyle(main).backgroundColor!=='rgb(248, 247, 241)')problems.push('paper')
   if(css.boxShadow==='none'||getComputedStyle(photo).borderBottomColor!=='rgba(0, 0, 0, 0)')problems.push('separators')
   if(fav&&getComputedStyle(fav).borderTopColor!=='rgba(0, 0, 0, 0)')problems.push('heart ring')
   if(getComputedStyle(el('.pc-bottom')).borderTopColor!=='rgb(234, 234, 226)')problems.push('price line')
   if(css.backgroundColor!=='rgb(255, 255, 255)'||css.borderLeftColor!=='rgb(225, 226, 217)')problems.push('frame')
   if(!link.href||link.href.includes('/v6-0/')||!link.pathname.includes('/product/'))problems.push('URL '+link.pathname)
   if(m.width+2<n.scrollWidth)problems.push('card width '+n.scrollWidth+' '+m.width)
   if(pic&&rect(pic).bottom>rect(photo).bottom+1)problems.push('photo')
   if(btn){
    const svg=btn.querySelector('svg'),b=rect(btn),val=rect(price)
    if(btn.textContent.trim()||svg?.querySelector('path')?.getAttribute('d')!=='M5 12h14M12 5v14'||rect(svg).width<16||!btn.getAttribute('aria-label')||Math.abs(b.width-b.height)>1||b.width<34||getComputedStyle(btn).backgroundColor!=='rgb(23, 58, 34)')problems.push('plus')
    if(b.right>m.right+1||b.bottom>m.bottom+1||val.right>b.left+1&&val.bottom>b.top+1)problems.push('price position')
    if(btn.dataset.act==='quick'){quick++;if(!btn.dataset.key)problems.push('key')}else if(!btn.href)problems.push('choice link');else options++
   }else if(!el('.pc-state'))problems.push('no state')
   if(fav&&rect(fav).right>m.right+1)problems.push('heart')
   if(!el('.pc-title').innerText.trim()||!price.innerText.includes('€')) problems.push('missing info')
  }
  return {checked:list.length,quick,options,problems:[...new Set(problems)]}
 })
 for(const key of Object.keys(counts))counts[key]+=r[key]
 if(r.problems.length)issues.push([route,p.viewportSize().width,r.problems])
 }
 for(const l of ['nl','en']){
  const route=l==='nl'?'/nl/':'/'
  await open(route)
  assert.equal(await p.locator('[data-bid="cards-test"] .fvpc').count(),4)
  assert.equal(await p.locator('[data-bid="solo-test"] .fvpc').count(),1)
  for(const w of widths){await p.setViewportSize({width:w,height:910});await check(route)}
  if(l==='nl')await p.locator('[data-bid="cards-test"]').screenshot({path:'test-cms.png'})
 }
 await rpc('undo',{version:pub.version});await open('/')
 assert.equal(await p.locator('[data-bid="cards-test"]').count(),0)
 console.log('CMS OK',JSON.stringify(issues.slice(0,3)))
 const routes=await p.evaluate(()=>Object.keys(FV.pages).filter(r=>FV.pages[r].main?.includes('elementor-widget-wc-archive-products')))
 routes.push('/','/nl/','/cart/','/nl/winkelwagen/','/cod-liver-oil/','/cod-liver-oil/2/','/nl/levertraan/','/nl/levertraan/2/','/shop/?q=Omega','/nl/producten/?q=abcxyz','/nl/producten/?page=5','/shop/?page=4','/nl/producten/?sort=asc','/shop/?sort=rating&stock=1')
 const visit=async route=>{await p.evaluate(url=>{history.replaceState(null,'',url);window.dispatchEvent(new PopStateEvent('popstate'))},route);await check(route)}
 for(let width of (process.argv.includes('--brief')?[402]:[320,1440])){
  await p.setViewportSize({width,height:900})
  for(const route of process.argv.includes('--brief')?routes.slice(-14).concat(['/nl/merk/green-pasture/','/brand/green-pasture/']):routes)await visit(route)
  console.log(width,counts,'issues',issues.length,JSON.stringify(issues.slice(0,4)))
 }
 for(let w of widths){
  await p.setViewportSize({width:w,height:900})
  for(let r of ['/nl/merk/green-pasture/','/shop/?q=collagen','/nl/winkelwagen/','/cod-liver-oil/'])await visit(r)
 }
 console.log('total',counts,'issues',issues.length,JSON.stringify(issues.slice(-6)))
 assert.equal(issues.length,0);assert.deepEqual(failures,[])
 }finally{await close()}})().then(()=>process.exit(0)).catch(e=>{console.error(e.message,e.stack?.match(/cards\.cjs:\d+/)?.[0]);process.exit(1)})

