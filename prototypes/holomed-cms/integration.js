'use strict';
/* Only compiled templates carry slot markers. Editorial data never supplies
   selectors or HTML. The DOM is rebuilt by the shop on navigation. */
(()=>{
 const lookup=(cms,path)=>cms?.routes?.[window.FVMap55?.aliases?.[path]||path];
 const metadata=p=>{
    document.title=p.seoTitle;
    const desc=document.head.querySelector('meta[name=description]')||document.head.appendChild(document.createElement('meta'));
    desc.name='description';desc.content=p.description
 };
 const env=(cms,lang)=>({lang,library:cms.library,asset:src=>src,base:'/v5-5',flags:cms.flags});
 function amend(cms,route,lang,container=document,checkout=false){
   if(!route)return;
   const page=route.page,ctx=env(cms,lang),{block,esc,node}=FVBlocks;
   metadata(page);
   if(route.id==='about')return;
   const main=container.querySelector('main:not([hidden]),[data-elementor-type="wp-page"],[data-elementor-type="product"],.j-surface,.fv-content')||container.querySelector('header+div:not(.dialog)');
   const base=window.FVMap55?.titles?.[route.id]?.[lang];
   const title=container.querySelector('[data-fvslot="title"]')||container.querySelector('h1:not(dialog h1)');
   let fallbackTitle='';
   if(page.title!==base||checkout){
     if(title)title.textContent=page.title;
     else fallbackTitle='<h1>'+esc(page.title)+'</h1>';
   }
   const area=(content)=>'<article class="fv55-page fv55-added" lang="'+lang+'" data-cms-revision="'+route.revision+'">'+content+'</article>';
   const extra=b=>'<section class="fv55-block fv55-'+b.type+'-block" data-bid="'+esc(b.id)+'">'+block(b,ctx)+'</section>';
   let previous=null,lead=fallbackTitle,buffer='';
   for(const b of page.blocks){
     if(b.type!=='source'){buffer+=extra(b);continue}
     const target=container.querySelector('[data-fvslot="'+b.id+'"]');
     if(!target){if(!b.unchanged)buffer+=extra(b);continue}
     if(buffer){
       if(previous)previous.insertAdjacentHTML('afterend',area(buffer));
       else target.insertAdjacentHTML('beforebegin',area(buffer));
       buffer=''
     }
     previous=target;
     if(b.unchanged)continue;
     const c=b.doc.content;
     if(c.length===1&&c[0].type==='paragraph'&&target.localName==='p'){
       target.innerHTML=c[0].content?.map(part=>node(part,ctx)).join('')||'';
     }else if(c.length===1&&c[0].type==='heading'&&target.localName==='h'+c[0].attrs.level){
       target.innerHTML=c[0].content?.map(part=>node(part,ctx)).join('')||'';
     }else{
       const wrap=document.createElement('div');wrap.className='fv55-edited';
       wrap.innerHTML=node(b.doc,ctx);target.replaceWith(wrap);previous=wrap
     }
   }
   if(previous&&buffer)previous.insertAdjacentHTML('afterend',area(buffer));
   else lead+=buffer;
   if(lead){
     if(title&&!title.closest('form,header,nav,dialog,footer'))title.insertAdjacentHTML('afterend',area(lead));
     else if(main)main.insertAdjacentHTML('afterbegin',area(lead));
     else if(container===document){
       const header=document.querySelector('body>header')||document.querySelector('body>.fv-preview');
       if(header)header.insertAdjacentHTML('afterend',area(lead));
       else document.body.insertAdjacentHTML('afterbegin',area(lead))
     }else container.insertAdjacentHTML('afterbegin',area(lead))
   }
 }
 window.FVEditorial=Object.freeze({lookup,amend,metadata,env});
})();
