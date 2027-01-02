const {setup}=require('./fixture.cjs');
(async()=>{
 const {p,open,close}=await setup({width:1920,height:1440});
 try{
   await open('/nl/');
   console.log(await p.evaluate(()=>{
     const result=[];
     for(let e=document.querySelector('.fv61-home .mountains');e;e=e.parentElement){
       const cs=getComputedStyle(e),rules=[];
       for(const sheet of document.styleSheets){
         for(const rule of sheet.cssRules){
          if(!rule.selectorText||!e.matches(rule.selectorText))continue;
          if(!rule.style.maxWidth&&!rule.style.width)continue;
          rules.push([rule.selectorText.slice(0,90),rule.style.width,rule.style.maxWidth])
         }
       }
       result.push([e.tagName,e.className,e.id,cs.width,cs.maxWidth,cs.height,e.naturalWidth,e.naturalHeight,JSON.stringify(rules.slice(-5))]);
     }
     return result;
   }));
 }finally{await close()}
})().then(()=>process.exit(0)).catch(()=>process.exit(1));
