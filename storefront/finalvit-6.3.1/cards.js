
 // Product presentation only. Keep the published elements, paths and shop handlers.
 const starPaths=Array.from({length:5},(_,i)=>`<path transform="translate(${20*i} 0)" d="m10 1 2.7 5.6 6.2.9-4.45 4.35 1.05 6.15-5.5-2.9-5.5 2.9 1.05-6.15L1.1 7.5l6.2-.9Z"/>`).join('');
 const stars=`<svg aria-hidden="true" viewBox="0 0 100 19" stroke="currentColor" stroke-linejoin="round" stroke-width="1.1">${starPaths}</svg>`;
 function rating(card,data,nl){
  const old=card.querySelector('.star-rating');
  const raw=old?.querySelector('strong.rating')?.textContent||
    data?.stars?.match(/<strong class="rating">([\d.,]+)</)?.[1];
  const n=Number(raw?.replace(',','.'));
  if(!Number.isFinite(n)||n<1||n>5)return;
  const text=n.toLocaleString(nl?'nl-NL':'en-GB',{maximumFractionDigits:2});
  const score=node('span','pc-score'),bar=node('span','pc-stars');
  score.setAttribute('role','img');
  score.setAttribute('aria-label',nl?`Beoordeling ${text} van 5`:`Rated ${text} out of 5`);
  bar.style.setProperty('--pc-rated',(n*20)+'%');
  bar.innerHTML=stars+stars;
  score.append(bar,node('span','',text+' / 5'));
  old?.remove();
  return score;
 }
 function brandFor(data,nl){
  const db=window.FV,twin=db?.groups?.[data?.group]?.[nl?'en':'nl'];
  const slug=data?.terms?.product_brand?.[0]||db?.goods?.[twin]?.terms?.product_brand?.[0];
  if(!slug)return '';
  return (db.names?.[(nl?'/nl/merk/':'/brand/')+slug+'/']||slug.replaceAll('-',' ')).replace(/ (?:products|producten)$/i,'');
 }
 function displayName(text,brand){
  if(!brand)return text;
  const clean=brand.replace(/[.*+?^${}()|[\]\\]/g,'\\$&');
  const base=brand.toLowerCase()==='green pasture'?text.replace(/^Green Pasture (?=[^-–])/i,''):text;
  const title=base.replace(new RegExp(`\\s*\\(${clean}\\)(?=$| · )|\\s+[–-]\\s+${clean}$`,'i'),'')
    .replace(new RegExp(`(\\([^()]+)\\s+- ${clean}\\)$`,'i'),'$1)').trim();
  return title||text;
 }
 function decorateCard(card,nl,saved){
  const t=(d,e)=>nl?d:e;
  const cms=card.matches('.fv60-product'),home=card.matches('li.card');
  const action=card.querySelector('.woocommerce-loop-product__buttons a,.quick,.wc-block-grid__product-add-to-cart a,.fv60-cta');
  const product=cms&&action?link('',action.href):card.querySelector('a.woocommerce-loop-product__link,a.product,a.wc-block-grid__product-link');
  const title=card.querySelector('.woocommerce-loop-product__title,.wc-block-grid__product-title,.copy,h3');
  const price=card.querySelector('.split>strong,.wc-block-grid__product-price,.fv60-price,.price');
  if(!title||!price||!product||product.origin!==location.origin)return;
  const data=window.FV?.goods?.[product.pathname.replace(/^\/v6-0\//,'/')];
  if(card.matches('.wc-block-grid__product')){
   const heading=card.closest('.wp-block-woocommerce-empty-cart-block')?.querySelector('h2.wp-block-heading:not(.wc-block-cart__empty-cart__title)');
   if(heading&&/^(Nieuw in de winkel|New in store)$/i.test(heading.textContent.trim()))heading.textContent=t('Nieuw in de winkel','New in store');
  }
  const name=title.textContent.trim();
  const brand=brandFor(data,nl)||card.querySelector('.tag')?.textContent.trim();
  const photo=node('span','pc-photo fc-photo'),body=node('div','pc-body');
  const img=card.querySelector('img,.fv-emptyimg');
  const unavailable=()=>photo.replaceChildren(node('span','pc-missing',t('Geen foto beschikbaar','Photo unavailable')));
  if(img?.matches('img')&&img.getAttribute('src')){
   img.addEventListener('error',unavailable,{once:true});
   photo.append(img);
   if(img.complete&&!img.naturalWidth)unavailable();
  }else unavailable();
  const promo=card.querySelector('.onsale,.wc-block-grid__product-onsale');
  if(promo)photo.append(node('span','pc-offer',t('Actie','Sale')));
  const score=rating(card,data,nl);
  title.textContent=displayName(name,brand);
  title.classList.add('pc-title');
  if(brand)body.append(node('span','pc-brand fc-brand',brand));
  body.append(title);
  if(score)body.append(score);
  product.classList.add('pc-link');
  product.replaceChildren(photo,body);
  const fav=card.querySelector('[data-fv61-save]')||node('button','fc-fav');
  if(data?.group&&window.FVWish61){
   fav.type='button';fav.dataset.fv61Save=String(data.group);
   fav.setAttribute('aria-pressed',String(saved.has(String(data.group))));
   fav.setAttribute('aria-label',t('Favoriet','Favourite')+' · '+name);
   fav.innerHTML=icon('heart');fav.classList.add('pc-fav');
  }
  const bottom=node('div','pc-bottom'+(home?' split':''));
  const state=card.querySelector('.split small,.fv60-price small');
  if(cms&&!state?.textContent.trim())state?.remove();
  price.classList.add('pc-price');bottom.append(price);
  const quick=action?.dataset.act==='quick';
  const options=!!action&&!quick&&!cms&&(home||action.classList.contains('product_type_variable'))&&
    (home||/^(Opties selecteren|Select options|Selecteer opties)$/i.test(action.textContent.trim()));
  const view=!!action&&!quick&&!options&&(cms||/^(Bekijk product|View product)$/i.test(action.textContent.trim()));
  const unavailableBlock=cms&&/^(Tijdelijk uitverkocht|Out of stock)$/i.test(state?.textContent?.trim()||'');
  if(action&&!unavailableBlock){
   if(quick||options||view){
    const flavour=options&&data?.variants?.length&&data.variants.every(v=>v.taste);
    const caption=flavour?t('Kies smaak','Choose flavour'):t('Kies opties','Select options');
    const label=(quick?t('Toevoegen aan winkelwagen','Add to cart'):view?t('Bekijk product','View product'):caption)+' · '+name;
    action.title=label;action.setAttribute('aria-label',label);
    action.classList.add('pc-action');
    action.innerHTML=icon('plus');
    card.classList.add('fc-compact');
   }else{
    action.classList.add('pc-state');
    action.setAttribute('aria-label',action.textContent.trim()+' · '+name);
    action.removeAttribute('role');
   }
   bottom.append(action);
  }
  if(state?.textContent.trim()){
   state.classList.add('pc-state');bottom.append(state);
  }
  card.classList.add('fvpc');
  const parent=card.parentElement;
  if(!home&&(!cms||parent.matches('.fv60-products')))parent.classList.add('pc-grid');
  if(!home&&!card.closest('.elementor-widget-wc-archive-products')){
   const wrapper=cms?card.closest('.fv60-block'):parent.parentElement;
   wrapper?.classList.add('pc-band');
  }
  card.replaceChildren(product,bottom);
  if(fav.hasAttribute('data-fv61-save'))card.append(fav);
 }
 function productCards(root,nl){
  const cards=root.querySelectorAll('li.product,.shelf>li.card,.wc-block-grid__product,.fv60-product');
  if(!cards.length)return;
  const saved=new Set();
  try{const items=JSON.parse(sessionStorage.getItem('fv61.favourites'));if(Array.isArray(items))items.forEach(k=>saved.add(String(k)))}catch{}
  for(const card of cards)if(!card.classList.contains('fvpc'))decorateCard(card,nl,saved);
 }

