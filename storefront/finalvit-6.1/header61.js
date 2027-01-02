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
  desktop.classList.add('fh-desktop');
  for(const a of desktop.querySelectorAll('li>a[aria-expanded]')){
    const caret=a.querySelector('.fv60-arrow');
    if(caret)caret.replaceWith(icon('down',15,1.8));
  }
  if(page.menu.desktop.length)center.prepend(desktop);
  else {desktop.hidden=true;center.prepend(desktop)}
  const searchTitle=t('Search','Zoeken'),panel=make('div','fh-search-panel'),inner=make('div','fh-find');
  const closeSearch=()=>{
    panel.hidden=true;findBtn.setAttribute('aria-expanded','false');suggest.hidden=true;
  };
  const findBtn=button('fh-search',searchTitle,()=>{
    if(!panel.hidden){closeSearch();return}
    panel.hidden=false;findBtn.setAttribute('aria-expanded','true');search.focus();
    if(search.value.trim())search.dispatchEvent(new Event('input',{bubbles:true}));
  });
  findBtn.setAttribute('aria-controls','fh-search-panel');findBtn.setAttribute('aria-expanded','false');
  findBtn.append(icon('search'),make('span','',searchTitle));findBtn.hidden=!h.showSearch;
  const closeBtn=button('fh-icon',t('Close search','Zoeken sluiten'),()=>{closeSearch();findBtn.focus()});
  closeBtn.append(icon('close'));
  panel.id='fh-search-panel';panel.hidden=true;inner.append(searchForm,closeBtn);panel.append(inner);
  search.setAttribute('aria-controls','suggest');
  const submit=make('button','fh-submit');submit.type='submit';submit.setAttribute('aria-label',searchTitle);submit.append(icon('search'));
  searchForm.replaceChildren(submit,search,suggest);
  const reflectResults=new MutationObserver(()=>search.setAttribute('aria-expanded',String(!suggest.hidden)));
  reflectResults.observe(suggest,{attributes:true,attributeFilter:['hidden']});
  mount.signal.addEventListener('abort',()=>reflectResults.disconnect());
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
  count.classList.add('fh-count');
  basket.replaceChildren(icon('cart',24,1.55),count);basket.classList.add('fh-icon');basket.title=h.cart;
  tools.append(basket);main.append(small,logo,center,tools);
  root.id='fv61-header';root.replaceChildren(top,main,panel);applyScore();
  const preview=document.querySelector('body>aside.fv-preview'),footer=document.querySelector('body>footer.elementor');
  if(preview&&footer){preview.classList.add('fh-preview');footer.append(preview)}
  const closeOutside=e=>{
    if(!e.target.closest?.('.fh-search-panel,.fh-search'))closeSearch();
    if(!quick.contains(e.target))quick.open=false;
    if(!language.contains(e.target))language.classList.remove('active');
  };
  document.addEventListener('pointerdown',closeOutside,opts);
  document.addEventListener('focusin',closeOutside,opts);
  document.addEventListener('keydown',e=>{
   if(e.key==='Escape'){
    if(!panel.hidden){closeSearch();findBtn.focus()}
    if(quick.open){quick.open=false;quick.firstChild.focus()}
   }
  },opts);
 };
})();
