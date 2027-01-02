'use strict';
(()=>{
 // Reuse the published, translated and already bound controls. Checkout has its own layout.
 const glyphs={
   search:'<circle cx="10.6" cy="10.6" r="7.5"/><path d="m16 16 5.3 5.3"/>',
   down:'<path d="m5 9 7 7 7-7"/>',
   user:'<circle cx="12" cy="7" r="4.25"/><path d="M3.7 21c0-4.9 3.5-7.3 8.3-7.3s8.3 2.4 8.3 7.3"/>',
   cart:'<path d="M4.5 7.5h15L21 21H3L4.5 7.5ZM8.1 9V6a3.9 3.9 0 0 1 7.8 0v3"/>',
   heart:'<path d="M12 21 3.7 12.6C-1 7.8 5.1-.6 12 6.1c6.9-6.7 13 1.7 8.3 6.5Z"/>',
   next:'<path d="M3 12h17m-7-7 7 7-7 7"/>',close:'<path d="m5 5 14 14m0-14L5 19"/>',
   globe:'<circle cx="12" cy="12" r="10"/><ellipse cx="12" cy="12" rx="4.2" ry="10"/><path d="M2 12h20"/>',
   menu:'<path d="M2 6h20M2 12h16M2 18h20"/>',
   star:'<path stroke="none" fill="currentColor" d="m12 1 3.4 6.9 7.6 1.2-5.5 5.3 1.3 7.6L12 18.4 5.2 22l1.3-7.6L1 9.1l7.6-1.2Z"/>'
 };
 const make=(tag,cls,label)=>{
  const el=document.createElement(tag);if(cls)el.className=cls;
  if(label)el.textContent=label;return el;
 };
 const icon=(name,size=22,w=1.6)=>{
  const el=document.createElementNS('http://www.w3.org/2000/svg','svg');
  for(const [k,v] of Object.entries({width:size,height:size,viewBox:'0 0 24 24',fill:'none',stroke:'currentColor','stroke-width':w,'stroke-linecap':'round','stroke-linejoin':'round','aria-hidden':'true'}))el.setAttribute(k,v);
  el.innerHTML=glyphs[name];return el;
 };
 const button=(cls,label,action)=>{
  const b=make('button',cls);b.type='button';b.setAttribute('aria-label',label);
  b.addEventListener('click',action);return b;
 };
 const find=(box,selector)=>box.querySelector(selector);
 let score=null,mount;
 function applyScore(){
  const link=document.querySelector('#fv61-header .fh-rating');
  if(!link)return;
  link.replaceChildren();
  if(score!==null){
   const stars=make('span','fh-stars');stars.setAttribute('aria-hidden','true');
   for(let i=0;i<5;i++){
    const star=icon('star',14);
    star.style.clipPath=`inset(0 ${100-Math.max(0,Math.min(1,score-i))*100}% 0 0)`;
    stars.append(star);
   }
   link.append(stars,make('strong','',score.toLocaleString(link.lang,{minimumFractionDigits:1,maximumFractionDigits:1})+' / 5'));
  }
  link.append(make('span','','WebwinkelKeur'));
 }
 window.addEventListener('fv61:rating',event=>{
  const d=event.detail;
  score=d&&Number.isFinite(d.score)&&d.score>0&&d.score<=10&&Number.isSafeInteger(d.count)&&d.count>0?d.score/2:null;
  applyScore();
 });
 // Enhance the existing links in place. The original controller still owns their open state.
 const publicPath=p=>typeof p==='string'&&p.startsWith('/')&&!p.startsWith('//')&&!/[\\\r\n]/.test(p);
 const catalogueLink=lang=>'/v6-0'+(lang==='nl'?'/nl/producten/':'/shop/');
 window.FVMega62=(desktop,lang)=>{
  if(!desktop)return;
  desktop.classList.add('fh-desktop');
  const path=catalogueLink(lang),all=desktop.querySelector('a[href="'+path+'"]');
  for(const menu of desktop.querySelectorAll(':scope>ul>li>ul')){
   if(menu.querySelector(':scope>.fh-group'))continue;
   const control=menu.previousElementSibling;
   if(!control)continue;
   const intro=make('li','fh-group'),title=make('span','fh-group-title',control.textContent.trim());
   const origin=menu.querySelector(':scope>li:not(.menu-item-has-children)>a[href="'+path+'"]');
   const a=origin||all?.cloneNode(true)||make('a','',lang==='nl'?'Alle producten':'All products');
   if(origin)origin.parentElement.remove();
   a.href=path;a.className='fh-all';a.append(icon('next',17));
   intro.append(title,a);menu.prepend(intro);
  }
  for(const a of desktop.querySelectorAll('li>a[aria-expanded]')){
    const caret=a.querySelector('.fv60-arrow');
    if(caret)caret.replaceWith(icon('down',15,1.8));
  }
 };
 // Same search drawer on all pages. No remote search or duplicate cart state.
 window.FVFinder62=({root,trigger,lang,placeholder,signal,catalog,searchForm,search,suggest,status})=>{
  const nl=lang==='nl',t=(en,dutch)=>nl?dutch:en;
  const panel=make('dialog','fh-search-panel'),head=make('div','fh-head');
  const title=make('h2','',t('Search','Zoeken'));title.id='fh-finder-title';
  const form=searchForm||make('form'),input=search||make('input'),list=suggest||make('section');
  const filter=make('label','fh-filter'),options=make('div','fh-options'),total=make('span','fh-total'),sort=make('select','fh-sort');
  const amount=new Intl.NumberFormat(nl?'nl-NL':'en-IE',{style:'currency',currency:'EUR'}),names=new Intl.Collator(lang,{numeric:true,sensitivity:'base'});
  const norm=s=>String(s||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9]+/g,' ').trim();
  const close=()=>{if(panel.open)panel.close();trigger.setAttribute('aria-expanded','false')};
  const x=button('fh-icon',t('Close search','Zoeken sluiten'),close);x.append(icon('close',20));
  head.append(title,x);panel.id='fh-search-panel';panel.setAttribute('aria-labelledby',title.id);
  panel.addEventListener('close',()=>trigger.setAttribute('aria-expanded','false'));
  panel.addEventListener('click',e=>{
   if(e.target!==panel)return;
   const r=panel.getBoundingClientRect();
   if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)close();
  });
  form.className='e-search-form';form.setAttribute('role','search');form.removeAttribute('action');
  input.type='search';input.className='e-search-input';input.autocomplete='off';input.maxLength=80;input.readOnly=false;
  const hint=t('Search by product, brand or item number','Zoek op product, merk of artikelnummer');
  input.placeholder=placeholder&&placeholder!==t('Find a product or advice','Vind een product of advies')?placeholder:hint;
  input.setAttribute('aria-label',input.placeholder);input.setAttribute('aria-controls','suggest');
  input.removeAttribute('aria-expanded');input.removeAttribute('role');
  list.id='suggest';list.className='fh-results';list.hidden=false;
  filter.append(icon('search',21),input);
  sort.setAttribute('aria-label',t('Sort','Sorteren'));
  for(const [key,en,nlText] of [['featured','Featured','Uitgelicht'],['name','Name A–Z','Naam A–Z'],['up','Lowest price','Laagste prijs'],['down','Highest price','Hoogste prijs']]){
   const o=make('option','',t(en,nlText));o.value=key;sort.append(o);
  }
  total.setAttribute('role','status');total.setAttribute('aria-live','polite');
  options.append(total,sort);form.replaceChildren(filter,options,list);panel.append(head,form);
  root.append(panel);
  const normalizeProduct=(p,c)=>{
    const alt=c.goods[c.groups?.[p.group]?.[nl?'en':'nl']];
    const slug=p.terms?.product_brand?.[0]||'';
    const brand=slug==='finalvit'?'FinalVit':slug==='great-lakes-wellness'?'Great Lakes Wellness':
      c.names?.[(nl?'/nl/merk/':'/brand/')+slug+'/']||slug.split('-').map(x=>x.charAt(0).toUpperCase()+x.slice(1)).join(' ');
    const variants=(p.variants||[]).filter(v=>publicPath(v.path));
    const text=norm([p,alt].filter(Boolean).flatMap(o=>[
     o.name,o.sku,o.id,o.group,o.taste,...(o.variants||[]).flatMap(v=>[v.sku,v.taste,v.id,v.group]),...Object.values(o.terms||{}).flat()
    ]).concat(brand).join(' '));
    return {p,brand,text,variants};
  };
  let index;
  const row=({p,brand,variants},term)=>{
    const exact=term&&variants.find(v=>[v.sku,v.id,v.group].some(k=>k&&norm(k)===term));
    const a=make('a','fh-result'),photo=make('span','fh-photo'),info=make('span','fh-info');
    a.href='/v6-0'+(exact||p).path;
    const url=p.cardImage||p.images?.[0];
    if(publicPath(url)){
      const img=make('img');img.alt='';img.loading='lazy';img.decoding='async';img.src=url;photo.append(img);
    }else photo.append(make('small','',t('Photo unavailable','Geen foto beschikbaar')));
    if(brand)info.append(make('span','fh-brand',brand));
    const name=p.name.replace(/ \(Green Pasture\)$/i,'').replace(/ – BioFrid$/i,'');
    info.append(make('span','fh-name',name));
    const details=[amount.format((exact||p).price/100)];
    if(exact&&exact.taste)details.push(exact.taste.charAt(0).toUpperCase()+exact.taste.slice(1));
    else if(variants.length>1)details.push(variants.length+t(' flavours',' smaken'));
    const flag=status?.(p);if(flag)details.push(flag);
    info.append(make('small','',details.join(' · ')));
    a.append(photo,info,icon('next',17));return a;
  };
  const display=()=>{
   if(!index)return;
   const q=norm(input.value),words=q.split(/\s+/),matches=index.filter(({text})=>words.every(w=>text.includes(w)));
   if(sort.value==='name')matches.sort((a,b)=>names.compare(a.p.name,b.p.name));
   if(sort.value==='up'||sort.value==='down')matches.sort((a,b)=>(a.p.price-b.p.price)*(sort.value==='up'?1:-1));
   total.textContent=matches.length+' '+(matches.length===1?'product':t('products','producten'));
   options.hidden=false;list.hidden=false;list.replaceChildren(...matches.map(entry=>row(entry,q)));
   if(!matches.length){
    const reset=button('fh-clear',t('Clear search','Zoekopdracht wissen'),e=>{e.stopPropagation();input.value='';display();input.focus()});
    reset.textContent=reset.getAttribute('aria-label');
    list.append(make('p','',t('No results. Try a product or brand name.','Geen resultaten. Probeer een productnaam of merk.')),reset);
   }
   panel.scrollTop=0;
  };
  const open=async()=>{
    if(panel.open||trigger.hidden||trigger.disabled||!panel.isConnected)return;
    const first=!index;
    panel.showModal();trigger.setAttribute('aria-expanded','true');list.hidden=false;
    panel.scrollTop=0;input.focus({preventScroll:true});
    if(!first){display();return}
    options.hidden=true;list.replaceChildren(make('p','',t('Loading products…','Producten laden…')));
    try{
     const c=await (typeof catalog==='function'?catalog():catalog||window.FV);
     if(!panel.isConnected||signal?.aborted)return;
     const valid=c.order[lang].map(key=>c.goods[key]).filter(p=>p&&publicPath(p.path)&&(!p.visibility||p.visibility==='published'));
     if(!valid.length)throw Error();
     index=valid.map(p=>normalizeProduct(p,c));display();
    }catch{
     index=null;const a=make('a','fh-all',t('All products','Alle producten'));a.href=catalogueLink(lang);a.append(icon('next',17));
     list.replaceChildren(make('p','',t('Search is temporarily unavailable.','Zoeken is tijdelijk niet beschikbaar.')),a);
    }
  };
  trigger.setAttribute('aria-controls',panel.id);trigger.setAttribute('aria-haspopup','dialog');trigger.setAttribute('aria-expanded','false');
  trigger.addEventListener('click',e=>{e.preventDefault();e.stopPropagation();open()});
  panel.addEventListener('keydown',e=>{
   if(e.key==='Escape'){e.preventDefault();e.stopPropagation();close();return}
   if(e.key==='ArrowDown'&&e.target===input){e.preventDefault();list.querySelector('a')?.focus();return}
   if(!['ArrowDown','ArrowUp'].includes(e.key)||!list.contains(e.target))return;
   e.preventDefault();(e.key==='ArrowDown'?e.target.nextElementSibling:e.target.previousElementSibling||input)?.focus();
  });
  input.addEventListener('input',e=>{e.stopPropagation();display()});
  sort.addEventListener('change',e=>{e.stopPropagation();display()});
  form.addEventListener('submit',e=>{e.preventDefault();e.stopPropagation();list.querySelector('a')?.click()});
  document.addEventListener('keydown',e=>{
   if(e.defaultPrevented||e.isComposing||e.altKey||e.ctrlKey||e.metaKey||e.key!=='/'||e.target.closest?.('input,textarea,select,[contenteditable=true]')||document.querySelector('dialog[open],nav.fv-open'))return;
   if(trigger.hidden||trigger.disabled)return;
   e.preventDefault();open();
  },{signal});
  signal?.addEventListener('abort',close);
  return {open,close,panel};
 };
 window.FVHead61=(cms,lang)=>{
  const root=document.querySelector('body>header.elementor'),page=cms?.layout?.[lang];
  if(!root||root.id==='fv61-header'||!page)return;
  const nl=lang==='nl',t=(en,dutch)=>nl?dutch:en,h=page.header;
  const get=selector=>find(root,selector);
  const logo=get('[data-id="fc71563"] a'),searchForm=get('.e-search-form'),search=get('.e-search-input'),suggest=get('#suggest');
  const account=get('[data-id="d38e19c"] a[href]')||get('[data-id="f49f8aa"] a[href]');
  const mobile=get('[data-id="41ff108"] nav[data-navigation="mobile"]'),burger=get('[data-id="41ff108"] .elementor-menu-toggle');
  const desktop=get('[data-id="694e9d8"] nav.elementor-nav-menu--main'),language=get('.lang-switch');
  const basket=get('.fv-cart'),count=get('.fv-cart .fkcart-item-count'),notice=get('.fv60-announcement');
  const links=Array.from(root.querySelectorAll('nav[data-navigation=top]>ul>li>a'));
  if(!logo||!searchForm||!search||!suggest||!desktop||!mobile||!burger||!basket||!count||!language?.querySelector('.lang-active'))return;
  mount?.abort();mount=new AbortController();score=null;
  const opts={signal:mount.signal};
  const top=make('div','fh-top'),bar=make('div','fh-bound fh-bar'),utility=make('div','fh-support');
  const main=make('div','fh-bound fh-main'),center=make('div','fh-center elementor-element-694e9d8');
  const tools=make('div','fh-tools'),small=make('div','fh-burger elementor-element-41ff108');
  const rating=make('a','fh-rating');rating.lang=lang;
  rating.href=t('/v6-0/customer-reviews/','/v6-0/nl/klantbeoordelingen/');
  rating.addEventListener('click',e=>{
   const target=document.getElementById('fv61-reviews');
   if(!target||e.altKey||e.ctrlKey||e.metaKey||e.shiftKey)return;
   e.preventDefault();e.stopPropagation();target.scrollIntoView({block:'center'});
  });
  bar.append(rating);
  if(notice){
   notice.classList.add('fh-notice');bar.append(notice);
  }else if(window.FVIntro61?.available(lang)){
   const text=t('Vitavie.nl and Codliveroilshop.eu are now FinalVit','Vitavie.nl en Codliveroilshop.eu heten nu FinalVit');
   const intro=button('fh-intro',text,()=>window.FVIntro61.open());intro.append(text,icon('next',15));bar.append(intro);
  }
  const quick=make('details','fh-quick');
  if(links.length){
   // The about link is promoted at desktop sizes, but remains in the list too.
   const service=links.find(a=>a.pathname===t('/v6-0/customer-support/','/v6-0/nl/klantenservice/'));
   const about=links.find(a=>a.pathname===t('/v6-0/about-us/','/v6-0/nl/over-ons/'));
   const summary=make('summary','',service?.textContent?.trim()||t('Quick links','Snelle links'));
   summary.append(icon('down',12));const quickList=make('div','fh-drop');quickList.append(...links);
   quick.append(summary,quickList);utility.append(quick);
   if(about&&!desktop.querySelector(`a[href="${about.getAttribute('href')}"]`)){
    const story=about.cloneNode(true);story.className='fh-story';center.append(story);
    if(story.textContent===t('About us','Over ons'))story.textContent=t('Our story','Ons verhaal');
   }
  }
  const active=find(language,'.lang-active');
  active.replaceChildren(icon('globe',16,1.35),lang.toUpperCase(),icon('down',13,1.8));
  active.setAttribute('aria-label',t('Language','Taal'));active.setAttribute('aria-expanded','false');
  const updateLanguage=new MutationObserver(()=>active.setAttribute('aria-expanded',String(language.classList.contains('active'))));
  updateLanguage.observe(language,{attributes:true,attributeFilter:['class']});
  mount.signal.addEventListener('abort',()=>updateLanguage.disconnect());
  utility.append(language);bar.append(utility);top.append(bar);
  logo.classList.add('fh-logo');
  burger.replaceChildren(icon('menu',24),icon('close',23));burger.setAttribute('aria-label','Menu');
  burger.setAttribute('aria-expanded','false');burger.setAttribute('aria-controls','fh-mobile');
  mobile.id='fh-mobile';mobile.setAttribute('aria-hidden','true');small.append(burger,mobile);
  window.FVMega62(desktop,lang);
  if(page.menu.desktop.length)center.prepend(desktop);
  else {desktop.hidden=true;center.prepend(desktop)}
  const searchTitle=t('Search','Zoeken'),findBtn=make('button','fh-search');
  findBtn.type='button';findBtn.setAttribute('aria-label',searchTitle);
  findBtn.append(icon('search'),make('span','',searchTitle));findBtn.hidden=!h.showSearch;
  findBtn.addEventListener('click',()=>{if(burger.classList.contains('elementor-active'))burger.click()});
  tools.append(findBtn);
  const mobileList=find(mobile,':scope>ul');
  const addMobile=control=>{if(mobileList){const li=make('li','menu-item');li.append(control);mobileList.append(li)}};
  if(account&&h.showAccount){
   const copy=account.cloneNode(false);copy.textContent=h.account;copy.removeAttribute('tabindex');copy.className='elementor-item';addMobile(copy);
   account.className='fh-icon fh-account';account.removeAttribute('tabindex');account.title=h.account;account.replaceChildren(icon('user',24,1.55));tools.append(account);
  }
  if(window.FVWish61){
   const saved=t('Favourites','Favorieten');
   const open=()=>{if(burger.classList.contains('elementor-active'))burger.click();window.FVWish61.open()};
   const wish=button('fh-icon fh-liked',saved,open),badge=make('span','fh-count');
   const n=window.FVWish61.count();badge.hidden=!n;badge.textContent=String(n||0);badge.dataset.fv61Likes='';
   wish.append(icon('heart',24,1.55),badge);tools.append(wish);
   const item=button('fh-wish-mobile',saved,open);item.append(saved,icon('heart',19));addMobile(item);
  }
  if(!notice&&window.FVIntro61?.available(lang)){
   const text=t('From Vitavie to FinalVit','Van Vitavie naar FinalVit');
   const more=button('fh-wish-mobile',text,()=>{
    if(burger.classList.contains('elementor-active'))burger.click();
    window.FVIntro61.open();
   });
   more.append(text,icon('next',18));addMobile(more);
  }
  if(links.length){
   for(const a of links){
    if(a.hasAttribute('href')&&!Array.from(mobile.querySelectorAll('a')).some(x=>x.getAttribute('href')===a.getAttribute('href')))addMobile(a.cloneNode(true));
   }
  }
  if(mobileList){
    const head=make('div','fh-head'),close=button('fh-icon',t('Close menu','Menu sluiten'),()=>{
      burger.click();burger.focus({preventScroll:true});
    });
    close.append(icon('close',20));head.append(make('span','fh-menu-title','Menu'),close);mobile.prepend(head);
    const first=make('li','menu-item'),path=catalogueLink(lang),all=mobileList.querySelector('a[href="'+path+'"]');
    const shortcut=all?.cloneNode(true)||make('a','',t('All products','Alle producten'));
    shortcut.href=path;shortcut.className='elementor-item';shortcut.append(icon('next',17));
    first.append(shortcut);mobileList.prepend(first);
    const shade=button('fh-shade',t('Close menu','Menu sluiten'),()=>burger.click());
    shade.tabIndex=-1;small.append(shade);
    mobile.addEventListener('keydown',e=>{
      if(e.key==='Escape'){e.preventDefault();e.stopPropagation();close.click();return}
      if(e.key!=='Tab')return;
      const controls=[...mobile.querySelectorAll('button,a')].filter(el=>el.getClientRects().length);
      if(e.shiftKey&&e.target===controls[0]){e.preventDefault();controls.at(-1)?.focus()}
      else if(!e.shiftKey&&e.target===controls.at(-1)){e.preventDefault();controls[0]?.focus()}
    });
    const onMobile=new MutationObserver(()=>{
      if(mobile.classList.contains('fv-open'))close.focus({preventScroll:true});
    });
    onMobile.observe(mobile,{attributes:true,attributeFilter:['aria-hidden']});
    mount.signal.addEventListener('abort',()=>onMobile.disconnect());
  }
  count.classList.add('fh-count');
  basket.replaceChildren(icon('cart',24,1.55),count);basket.classList.add('fh-icon');basket.title=h.cart;
  tools.append(basket);main.append(small,logo,center,tools);
  root.id='fv61-header';root.replaceChildren(top,main);applyScore();
  window.FVFinder62({root,trigger:findBtn,lang,placeholder:h.search,signal:mount.signal,searchForm,search,suggest,
    catalog:()=>typeof FV==='undefined'?window.FV:FV,
    status:p=>typeof stock==='function'&&!stock(p)?stockLabel45(availability(p)):''
  });
  const preview=document.querySelector('body>aside.fv-preview'),footer=document.querySelector('body>footer.elementor');
  if(preview&&footer){preview.classList.add('fh-preview');footer.append(preview)}
  const closeOutside=e=>{
    if(!quick.contains(e.target))quick.open=false;
    if(!language.contains(e.target))language.classList.remove('active');
  };
  document.addEventListener('pointerdown',closeOutside,opts);
  document.addEventListener('focusin',closeOutside,opts);
  document.addEventListener('keydown',e=>{
   if(e.key==='Escape'){
    if(quick.open){quick.open=false;quick.firstChild.focus()}
   }
  },opts);
 };
})();
