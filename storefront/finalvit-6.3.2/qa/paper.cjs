'use strict';
const {setup}=require('./fixture.cjs'), assert=require('node:assert/strict')
;(async()=>{
 const {p,open,failures,close}=await setup({width:1440,height:1130,initialRole:'guest'})
 try{
 for(const lang of ['nl','en']){
  const nl=lang==='nl'
  for(const width of [390,1440]){
   await p.setViewportSize({width,height:width===390?1000:1130})
   for(const [type,route] of Object.entries(nl?{
    home:'/nl/',brand:'/nl/merk/green-pasture/',about:'/nl/over-ons/',cart:'/nl/winkelwagen/',product:'/nl/product/levertraan-boterolie-capsules-green-pasture/'
   }:{
    home:'/',brand:'/brand/green-pasture/',about:'/about-us/',cart:'/cart/',product:'/product/cod-liver-oil-butter-oil-capsules-green-pasture/'
   })){
    await open(route)
    const result=await p.evaluate(async type=>{
      const s=(a)=>getComputedStyle(document.querySelector(a))
      const q=(a)=>document.querySelector(a)
      const problems=[]
      if(document.documentElement.scrollWidth>innerWidth+2)problems.push('overflow')
      if(!q('.fv60-release')?.textContent.includes('6.3.2'))problems.push('version')
      const paper='rgb(248, 247, 241)'
      if(s('#shop-main').backgroundColor!==paper)problems.push('main '+s('#shop-main').backgroundColor)
      if(type==='brand'||type==='home'){
       const scope=type==='brand'?'.pc-grid':'.shelf'
       if(type==='brand'&&document.querySelectorAll('.fvpc').length!==13)problems.push('count')
       if(type==='brand'&&s('#sorting').borderTopColor!=='rgb(214, 216, 203)')problems.push('select')
       if(type==='home'&&s('.collection.limit').backgroundColor!==paper)problems.push('collection')
       if(s(scope+' .fvpc').borderTopColor!=='rgb(225, 226, 217)')problems.push('border')
       if(s(scope+' .fvpc').borderRadius!==(innerWidth<=540?'14px':'18px'))problems.push('corner')
       if(s(scope+' .pc-brand').color!=='rgb(88, 112, 83)'||s(scope+' .pc-title').color!=='rgb(29, 57, 36)')problems.push('type')
       if(s(scope+' .pc-action').backgroundColor!=='rgb(23, 58, 34)'||!q(scope+' .pc-action svg path'))problems.push('plus')
       await Promise.all([...document.querySelectorAll(scope+' .pc-photo img')].slice(0,4).map(n=>{n.loading='eager';return n.decode()}))
      }
      return problems
    },type)
    if(result.length)console.log(route,width,result)
    assert.deepEqual(result,[])
    if(lang==='nl'&&!process.env.FV_ENGINE&&type==='brand')await p.screenshot({path:width===390?'mob.png':'brand.png'})
    if(lang==='en'&&!process.env.FV_ENGINE&&type==='home'&&width===1440){
     await p.locator('.shelf').first().scrollIntoViewIfNeeded()
     await p.screenshot({path:'home.png'})
    }
   }
   console.log(lang,width,'OK')
  }
 }
 assert.deepEqual(failures,[])
 }finally{await close()}
})().then(()=>process.exit()).catch(e=>{console.error(e.message.slice(0,250),e.stack?.match(/paper\.cjs:\d+/)?.[0]);process.exit(1)})
