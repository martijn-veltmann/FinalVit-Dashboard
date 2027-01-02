'use strict';
// Boundary sizes including all media queries. Test actual hit targets after resizing.
const {setup}=require('./fixture.cjs');
const assert=require('node:assert/strict');
const widths=[320,360,369,370,371,375,390,412,480,575,640,699,700,701,740,768,800,801,920,1020,1021,1024,1130,1131,1200,1250,1251,1280,1366,1440,1600,1800,1899,1900,1920,2560,3200];
(async()=>{
 const {p,open,close,failures}=await setup({width:1440,height:1440});
 try{
   const errors=[];
   for(const l of ['en','nl']){
     await open(l==='nl'?'/nl/':'/');
     await p.locator('article.fv61-home .hero .mountains').evaluate(n=>n.decode());
     for(const width of widths){
       await p.setViewportSize({width,height:1440});
       const result=await p.evaluate(async()=>{
         await document.fonts.ready;await new Promise(r=>requestAnimationFrame(()=>requestAnimationFrame(r)));
         const issues=[];
         const box=n=>n.getBoundingClientRect();
         if(document.documentElement.scrollWidth>innerWidth+2)issues.push('horizontal overflow');
         const hero=box(document.querySelector('.fv61-home .hero'));
         const image=document.querySelector('.fv61-home .hero .scene img');
         const offset=Math.abs(box(image).width*image.naturalHeight/image.naturalWidth-box(image).height);
         if(offset>2)issues.push('photo aspect ratio changed by '+Math.round(offset)+'px');
         if(hero.width<innerWidth-1)issues.push('hero width '+Math.round(hero.width));
         let cropped='';
         for(const [i,n] of [...document.querySelectorAll('.fv61-home .hero a.bottle')].entries()){
            const b=box(n);
            if(b.left<hero.left-2||b.top<hero.top-2||b.right>hero.right+2||b.bottom>hero.bottom+2)cropped+=(i+1)+' ';
         }
         if(cropped)issues.push('bottle area cropped '+cropped);
         for(const selector of ['.hero a.pin','.hero a.bottle','.hero .primary','#fv61-header .fh-logo','#fv61-header .fh-search','#fv61-header .fv-cart','#fv61-header .lang-active']){
           const links=document.querySelectorAll(selector);
           if(!links.length)issues.push('empty '+selector);
           links.forEach((n,i)=>{
             const b=box(n),at=document.elementFromPoint(b.x+b.width*.5,b.y+b.height*.5);
             if(!n.contains(at))issues.push('blocked '+selector+' #'+(i+1)+' by '+(at?.closest('a,button')||at)?.getAttribute('class')?.slice(0,35));
           });
         }
         for(const selector of ['.hero a.pin','.hero .primary','.hero .hero-title','.hero .subtitle']){
           for(const n of document.querySelectorAll(selector)){
             const b=box(n);
             if(b.left<hero.left-1||b.top<hero.top-1||b.right>hero.right+1||b.bottom>hero.bottom+1)issues.push('clipped '+selector);
           }
         }
         return issues;
       });
       if(result.length)errors.push([l,width,...result]);
     }
   }
   if(errors.length){console.error(errors.slice(0,14));console.error('failures',errors.length,'of',2*widths.length)}
   assert.deepEqual(failures,[]);assert.equal(errors.length,0);
   console.log('OK',widths.length*2,'width/language pairs 320–3200, header tools, hero targets and no clipping.');
 }catch(e){console.error(e.name,e.stack?.match(/matrix\.cjs:\d+/)?.[0],failures);throw e}
 finally{await close()}
})().then(()=>process.exit(0)).catch(()=>process.exit(1));
