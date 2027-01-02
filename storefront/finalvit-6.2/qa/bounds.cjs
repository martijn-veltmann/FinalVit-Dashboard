'use strict';
const {setup}=require('./fixture.cjs');
(async()=>{
 const {p,open,close,failures}=await setup({width:1440,height:1440});
 try{
   for(const l of ['en','nl']){
     await open(l==='nl'?'/nl/':'/');
     for(const width of [1440,1600,1920,2560,3200]){
       await p.setViewportSize({width,height:1440});
       const result=await p.evaluate(async()=>{
         await document.fonts.ready;await new Promise(r=>requestAnimationFrame(()=>requestAnimationFrame(r)));
         const q=s=>document.querySelector('.fv61-home .hero '+s),box=n=>n.getBoundingClientRect();
         const res={};
         for(const s of ['.hero-text','.hero-title','.hero-title em','.primary','.pin:first-child','.pin:last-child','.mountains','.scene']){
           const n=q(s);if(!n)continue;
           const b=box(n),at=document.elementFromPoint(b.x+b.width*.5,b.y+b.height*.5);
           const range=document.createRange();range.selectNodeContents(n);
           res[s]=[Math.round(b.left),Math.round(b.right),Math.round(range.getBoundingClientRect().right),s.startsWith('.pin')?at?.tagName+' '+at?.className:''];
         }
         return res;
       });
       console.log(l,width,JSON.stringify(result));
     }
   }
 }finally{await close()}
})().then(()=>process.exit(0)).catch(()=>process.exit(1));
