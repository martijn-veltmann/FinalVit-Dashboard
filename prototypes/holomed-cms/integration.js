'use strict';
// A page is an ordered list. Only trusted, already initialised shop controls
// are moved into named positions. Editorial data never supplies HTML or selectors.
(()=>{
 const lookup=(cms,path)=>{
   const map=window.FVMap59, key=map?.aliases?.[path]||path;
   return cms?.routes?.[key]||map?.pages?.[key]
 };
 function metadata(page){
   document.title=page.seoTitle;
   const desc=document.head.querySelector('meta[name=description]')||document.head.appendChild(document.createElement('meta'));
   desc.name='description';desc.content=page.description;
 }
 const source={
   gallery:'.elementor-widget-woocommerce-product-images',
   product:'.elementor-widget-woocommerce-product-price,.elementor-widget-woocommerce-product-add-to-cart,.staffel-box,.fv45-availability',
   facts:'.fv59-facts-wrap,.fv59-b6',
   catalog:'.elementor-widget-wc-archive-products',
   featured:'.elementor-widget-loop-grid,.elementor-widget-woocommerce-products',
   posts:'.elementor-widget-posts',
   form:'.elementor-widget-form,.elementor-widget-google_maps,form.e-form-b,form.e-atomic-element,.fv-partner-widget',
   contact:'.elementor-widget-icon-list,.elementor-widget-social-icons',
   reviews:'valued-widget,.elementor-widget-text-editor:has([data-fv-action="reviews"]),[data-fv-action="reviews"]',
   action:'[data-fv-action="return-form"],[data-fv-action="choose-cod-liver-oil"],[data-fv-action="h-choosing-the-right-cod-liver-oil"]',
   shipping:'[data-delivery-preview]',
   checkout:'.grid',
   cart:'.j-surface,.wp-block-woocommerce-cart',
   account:'.j-surface,.elementor-widget-woocommerce-my-account',
 };
 function env(cms,lang){
   const base=window.FVMap59?.library;
   const library={images:{...base?.images,...cms?.library?.images},products:{...base?.products,...cms?.library?.products}};
   return {lang,library,asset:src=>src,base:'/v5-9',flags:cms?.flags};
 }
 function collect(root,key){
   if(key==='reviews')return [document.createElement('div')];
   if(key==='service')return [...root.children];
   if(!Object.hasOwn(source,key))return [];
   const hits=[...root.querySelectorAll(source[key])];
   return hits.filter(node=>!hits.some(other=>other!==node&&other.contains(node)));
 }
 // A failed review request must never delay rendering, payment or navigation.
 let currentRequest;
 async function reviews(root,lang){
   if(!root.querySelector('[data-wwk]'))return;
   if(!currentRequest){
     const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),11000);
     currentRequest=fetch('/v5-9/api.php',{method:'POST',credentials:'same-origin',cache:'no-store',redirect:'error',
       headers:{'X-FV59':'1','Content-Type':'application/json'},body:JSON.stringify({act:'reviews',lang}),signal:controller.signal})
       .then(r=>r.ok?r.json():null).then(d=>d?.source??null).catch(()=>null)
       .finally(()=>{clearTimeout(timer);currentRequest=null});
   }
   const data=await currentRequest;
   if(root.isConnected)window.FVReviews59.hydrate(root,data,lang);
 }
 function productReviews(article,id,lang){
   const host=article.querySelector('[data-native="reviews"]');
   if(!host||!/^product-\d+$/.test(id))return;
   const section=host.closest('section'),select=article.querySelector('#pa_taste');
   const note=document.createElement('small');
   note.setAttribute('role','status');
   if(select)select.closest('form')?.after(note);
   let active;
   async function load(){
     active?.abort();
     const controller=active=new AbortController();
     const taste=select?.value||'';
     article.querySelector('.fv59-rating-link')?.remove();
     section.hidden=true;host.replaceChildren();
     note.textContent='';
     if(select&&!taste){
       note.textContent=lang==='nl'?'Kies een smaak om de productbeoordelingen te bekijken.':'Select a flavour to see its product reviews.';
       return;
     }
     const timer=setTimeout(()=>controller.abort(),14500);
     try{
       const r=await fetch('/v5-9/api.php',{method:'POST',credentials:'same-origin',cache:'no-store',redirect:'error',
         headers:{'X-FV59':'1','Content-Type':'application/json'},body:JSON.stringify({act:'reviews',lang,product:id,...(taste?{taste}:{})}),signal:controller.signal});
       const data=r.ok?await r.json():null;
       if(controller!==active||!article.isConnected||controller.signal.aborted)return;
       window.FVReviews59.hydrateProduct(article,host,data?.source,lang);
       if(select&&data?.source?.count===0)note.textContent=lang==='nl'?'Voor deze smaak zijn er nog geen beoordelingen.':'This flavour has no reviews yet.';
       if(select&&host.querySelector('h2')){
         const name=select.selectedOptions[0].textContent.split(' · ')[0].trim();
         host.querySelector('h2').textContent+=' · '+name;
       }
     }catch{/* The page and all order controls remain usable without ratings. */}
     finally{clearTimeout(timer)}
   }
   select?.addEventListener('change',load);
   void load();
 }
 function amend(cms,route,lang,root,checkout=false){
   if(!route||!root)return;
   const {page,kind}=route;
   const markup=document.createElement('template');
   markup.innerHTML=FVBlocks.render(page,env(cms,lang));
   const article=markup.content.firstElementChild;
   const title=article.querySelector('h1');
   const parts=[...article.querySelectorAll('[data-native]')].map(host=>[host,collect(root,host.dataset.native)]);
   if(parts.some(([,nodes])=>!nodes.length)){
     // Do not discard a functioning checkout or account form on integration failure.
     root.dataset.layoutError='component';
     return
   }
   if(kind==='product')title.classList.add('product_title');
   if(route.id==='shop'&&new URLSearchParams(location.search).get('q')){
     const results=root.querySelector('h1');
     if(results)title.textContent=results.textContent;
   }
   for(const [host,nodes] of parts){
     const key=host.dataset.native;
     host.closest('section').dataset.feature=key;
     host.append(...nodes);
     host.querySelectorAll('h1').forEach(h=>{
       if(h.textContent.trim().toLowerCase()===title.textContent.trim().toLowerCase()||['service','cart','account'].includes(key))h.remove();
       else{const sub=document.createElement('h2');sub.textContent=h.textContent;h.replaceWith(sub)}
     });
     if(key==='action'){
       const jump=host.querySelector('[data-fv-action="h-choosing-the-right-cod-liver-oil"],[data-fv-action="choose-cod-liver-oil"]');
       if(jump){
         const target=[...article.querySelectorAll('h2,h3')].find(x=>/juiste levertraan|choosing the right cod liver oil/i.test(x.textContent));
         if(target){target.id='h-choosing-the-right-cod-liver-oil';jump.dataset.fvAction=target.id}
       }
     }
   }
   root.dataset.kind=kind;root.dataset.revision=String(route.revision);
   root.classList.add('fv59-content');
   if(kind==='product'){
     const list=[...article.children],g=list.findIndex(e=>e.dataset.feature==='gallery'),p=list.findIndex(e=>e.dataset.feature==='product');
     if(g>=0&&p>g&&p-g<7){
       const group=document.createElement('div');group.className='fv59-offer';
       const copy=document.createElement('div');copy.className='fv59-order-info';
       list[g].before(group);group.append(list[g],copy);copy.append(...list.slice(g+1,p+1));
     }
   }
   if(checkout){
     const note=root.querySelector(':scope > p');
     if(note)article.querySelector('[data-native="checkout"]').prepend(note)
   }
   root.replaceChildren(article);
   if(kind==='product'){
     article.querySelectorAll('.elementor-widget-woocommerce-product-rating,.woocommerce-product-rating,valued-widget').forEach(el=>el.remove());
     void productReviews(article,route.id,lang);
   }
   void reviews(article,lang);
   metadata(page);
 }
 window.FVEditorial=Object.freeze({lookup,metadata,amend,env});
})();
