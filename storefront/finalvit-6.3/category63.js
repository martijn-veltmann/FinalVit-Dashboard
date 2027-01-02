
;(()=>{
 'use strict';
 const icons={
  heart:'M20.7 5.3a5.4 5.4 0 0 0-7.6 0L12 6.4l-1.1-1.1a5.4 5.4 0 0 0-7.6 7.6l8.7 8.5 8.7-8.5a5.4 5.4 0 0 0 0-7.6Z',
  plus:'M5 12h14M12 5v14', arrow:'M4 12h16m-7-7 7 7-7 7',down:'m6 9 6 6 6-6',right:'m9 6 6 6-6 6'
 };
 const icon=k=>`<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${icons[k]}"/></svg>`;
 function node(tag,cls='',text=''){const e=document.createElement(tag);e.className=cls;e.textContent=text;return e}
 function link(text,url){const a=node('a','',text);a.href=url;return a}
 function intro(title,t){
  const first=title.nextElementSibling;
  if(!first?.matches('.fv60-text-block'))return;
  const more=[];
  for(let n=first.nextElementSibling;n?.matches('.fv60-text-block');n=n.nextElementSibling)more.push(n);
  if(!more.length)return;
  // Keep the original editorial nodes and their links intact.
  const expander=node('details','fc-more'),summary=node('summary','',t('Lees verder','Read more'));
  summary.insertAdjacentHTML('beforeend',icon('down'));
  first.after(expander);expander.append(summary,...more);
  expander.addEventListener('toggle',()=>{summary.firstChild.data=expander.open?t('Minder tonen','Read less'):t('Lees verder','Read more')});
  if(location.hash&&more.some(el=>el.contains(document.getElementById(location.hash.slice(1)))))expander.open=true;
 }
 function enhanceCard(card,saved,t) {
  const product=card.querySelector('.woocommerce-loop-product__link'),title=product?.querySelector('h2'),price=product?.querySelector('.price');
  if(!title||!price)return;
  const image=product.querySelector('img,.fv-emptyimg');
  if(image){const frame=node('span','fc-photo');image.before(frame);frame.append(image)}
  const data=window.FV?.goods?.[product.pathname.replace(/^\/v6-0\//,'/')];
  const twin=window.FV?.groups?.[data?.group]?.[t('en','nl')];
  const brand=data?.terms?.product_brand?.[0]||window.FV?.goods?.[twin]?.terms?.product_brand?.[0];
  if(brand)title.before(node('span','fc-brand',brand.replaceAll('-',' ')));
  if(data?.group&&window.FVWish61){
   const fav=node('button','fc-fav');
   fav.type='button';fav.dataset.fv61Save=String(data.group);
   fav.setAttribute('aria-pressed',String(saved.has(String(data.group))));
   fav.setAttribute('aria-label',t('Favoriet','Favourite')+' · '+title.textContent);
   fav.innerHTML=icon('heart');card.append(fav);
  }
  const action=card.querySelector('.woocommerce-loop-product__buttons a');
  if(!action)return;
  const quick=action.dataset.act==='quick';
  // The legacy stock class may differ from the current availability handler.
  const options=action.classList.contains('product_type_variable')&&/^(Opties selecteren|Select options)$/i.test(action.textContent.trim());
  if(!quick&&!options)return;
  const label=action.textContent.trim()+' · '+title.textContent;
  action.title=label;action.setAttribute('aria-label',label);
  const caption=node('span','fc-caption');
  caption.append(...Array.from(action.childNodes));
  action.append(caption);action.insertAdjacentHTML('beforeend',icon(quick?'plus':'arrow'));
  card.classList.add('fc-compact');
 }
 window.FVCategory63=(root,lang,path)=>{
  const area=root?.querySelector('.elementor-widget-wc-archive-products');
  if(!area||root.classList.contains('fc63'))return;
  const nl=lang.startsWith('nl'),t=(d,e)=>nl?d:e;
  const all=t('/nl/producten/','/shop/'),allLabel=t('Alle producten','All products');
  root.classList.add('fc63');
  const title=root.querySelector('.fv60-title-block,.elementor-widget-theme-archive-title');
  if(title){
   const nav=node('nav','fc-links');nav.setAttribute('aria-label',t('Kruimelpad','Breadcrumb'));
   nav.append(link('Home',nl?'/nl/':'/'));
   if(path!==all||new URLSearchParams(location.search).get('q')){
    nav.insertAdjacentHTML('beforeend',icon('right'));nav.append(link(allLabel,all));
   }
   nav.insertAdjacentHTML('beforeend',icon('right'));
   nav.append(node('span','',title.querySelector('h1')?.textContent||allLabel));
   nav.lastChild.setAttribute('aria-current','page');
   title.prepend(nav);intro(title,t);
  }
  const empty=area.querySelector('.elementor-products-nothing-found');
  if(empty)empty.append(link(allLabel,all));
  const order=area.querySelector('.woocommerce-ordering'),cards=area.querySelectorAll('li.product');
  if(order&&!area.querySelector('.fv-sorting')){
   const bar=node('div','fv-sorting');
   order.before(bar);
   if(!area.querySelector('.woocommerce-pagination,.woocommerce-result-count')){
    bar.append(node('span','',cards.length+' '+(cards.length===1?'product':t('producten','products'))));
   }
   const label=node('label',''),input=node('input');input.type='checkbox';input.id='available';
   label.append(input,' '+t('Op voorraad','In stock'));bar.append(label,order);
   order.querySelector('select')?.setAttribute('aria-label',t('Sorteren','Sort by'));
  }
  const saved=new Set();
  try{const items=JSON.parse(sessionStorage.getItem('fv61.favourites'));if(Array.isArray(items))items.forEach(k=>saved.add(String(k)))}catch{}
  for(const card of cards)enhanceCard(card,saved,t);
 };
})();
