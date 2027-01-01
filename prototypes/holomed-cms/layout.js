'use strict';
// Consume the authenticated publication, never the draft or untrusted markup.
(()=>{
 const base='/v6-0';
 const release='FinalVit · 6.0.2';
 const get=(el,s)=>el.querySelector(s);
 const all=(el,s)=>Array.from(el.querySelectorAll(s));
 const widget=(el,id)=>get(el,'[data-id="'+id+'"]');
 const create=(tag,cl='',label='')=>{
  const el=document.createElement(tag);if(cl)el.className=cl;
  if(label)el.textContent=label;
  return el
 };
 const words=(el,text)=>{if(el)el.textContent=text};
 const visible=(el,v)=>{if(el)el.classList.toggle('fv60-off',!v)};
 const internal=p=>typeof p==='string'&&p.startsWith('/')&&!p.startsWith('//')&&!/[\\?#]/.test(p);
 const link=(item,cl='',pay=false)=>{
  const a=create('a',cl,item.label);
  if(internal(item.path)){
   a.setAttribute('href',base+item.path);
   if(a.pathname===location.pathname)a.setAttribute('aria-current','page')
  }else if(pay){
   a.setAttribute('aria-disabled','true')
  }else{
   a.dataset.fvAction=item.path==='@external'?'external':'';
   a.tabIndex=0;
   a.setAttribute('role','button')
  }
  return a
 };
 function logo(img,settings,cms){
  if(!img)return;
  if(!img.dataset.original57)img.dataset.original57=img.getAttribute('src');
  const media=cms?.library?.images?.[settings.logo];
  img.alt=settings.alt;
  img.removeAttribute('srcset');
  img.src=media?.src||img.dataset.original57;
  img.classList.toggle('fv60-logo',!!media)
 }
 function notice(h,root){
  root.querySelector(':scope>.fv60-announcement')?.remove();
  if(!h?.notice)return;
  const bar=create('div','fv60-announcement');
  if(h.noticePath)bar.append(link({path:h.noticePath,label:h.notice}));
  else bar.textContent=h.notice;
  root.prepend(bar)
 }
 function list(items,area,level=1){
  return items.map(item=>{
   const kids=item.children.length>0;
   const li=create('li','menu-item'+(kids?' menu-item-has-children':''));
   const a=link(kids?{...item,path:''}:item,level===1?'elementor-item':'elementor-sub-item');
   li.append(a);
   if(!kids)return li;
   a.setAttribute('aria-expanded','false');
   if(area==='desktop'){
    a.setAttribute('aria-haspopup','true');
    const arrow=create('span','fv60-arrow');arrow.setAttribute('aria-hidden','true');
    a.append(arrow)
   }
   const sub=create('ul','sub-menu elementor-nav-menu--dropdown');
   if(item.path){
    const overview=create('li','menu-item fv-overview');
    overview.append(link(item,'elementor-sub-item'));
    sub.append(overview)
   }
   sub.append(...list(item.children,area,level+1));li.append(sub);
   if(area==='desktop'&&level>1){
    a.addEventListener('click',e=>{
     e.preventDefault();e.stopPropagation();
     const expanded=a.getAttribute('aria-expanded')==='true';
     a.setAttribute('aria-expanded',String(!expanded))
    })
   }
   return li
  })
 }
 function navigation(el,items,area,lang){
  for(const nav of all(el,'nav')){
   const ul=get(nav,':scope>ul');if(!ul)continue;
   nav.dataset.navigation=area;
   nav.setAttribute('aria-label',area==='top'?(lang==='nl'?'Snelle links':'Quick links'):(lang==='nl'?'Hoofdmenu':'Main menu'));
   ul.replaceChildren(...list(items,area));
   if(area==='mobile'){
    const li=create('li','menu-item fv-lang');
    li.append(link({label:lang==='nl'?'English':'Nederlands',path:lang==='nl'?'/':'/nl/'},'elementor-item'));
    ul.append(li)
   }
  }
  visible(el,items.length>0)
 }
 function header(root,cms,lang,h,m){
  notice(h,root);
  logo(get(widget(root,'fc71563'),'img'),h,cms);
  const input=get(root,'.e-search-input');
  input.placeholder=h.search;input.setAttribute('aria-label',h.search);
  visible(widget(root,'93d5ad7'),h.showSearch);
  for(const id of ['f49f8aa','d38e19c']){
   const account=widget(root,id);visible(account,h.showAccount);
   for(const a of all(account,'a')){
    a.setAttribute('aria-label',h.account);
    if(!a.querySelector('svg'))words(a,h.account)
   }
  }
  words(get(root,'.fv-cart-label'),h.cart);
  get(root,'.fv-cart')?.setAttribute('aria-label',h.cart);
  document.getElementById('fkcart-floating-toggler')?.setAttribute('aria-label',h.cart);
  navigation(widget(root,'f9c12e3'),h.top,'top',lang);
  navigation(widget(root,'694e9d8'),m.desktop,'desktop',lang);
  navigation(widget(root,'41ff108'),m.mobile,'mobile',lang)
 }
 function footLinks(el,items){
  const ul=get(el,'ul');
  ul.replaceChildren(...items.map(item=>{
   const li=create('li','elementor-icon-list-item'),a=link(item);
   a.replaceChildren(create('span','elementor-icon-list-text',item.label));li.append(a);return li
  }))
 }
 function footer(root,cms,f){
  const part=id=>widget(root,id);
  logo(get(part('805758c'),'img'),f,cms);
  visible(part('bff2739'),f.showNewsletter);
  visible(part('4da7623'),f.showNewsletter);
  words(get(part('a8fb5d9'),'h2'),f.newsletter);
  words(get(part('a29644c'),'p'),f.intro);
  const form=part('39b4697');
  get(form,'input').placeholder=f.email;
  words(get(form,'label'),f.email);
  words(get(form,'.elementor-button-text'),f.subscribe);
  words(get(part('c1adab2'),'h2'),f.infoTitle);
  words(get(part('f5fe986'),'h2'),f.serviceTitle);
  footLinks(part('0f77101'),f.info);
  footLinks(part('6c180de'),f.service);
  const social=get(part('13c8c8f'),'.elementor-social-icons-wrapper');
  const existing=new Map(all(social,'a').map(a=>[a.textContent.trim().toLowerCase(),a]));
  social.replaceChildren(...f.social.map(item=>{
   const row=create('span','elementor-grid-item'),old=existing.get(item.label.toLowerCase());
   const a=link(item,old?.className||'fv60-social');
   if(old){a.replaceChildren(...old.cloneNode(true).childNodes);words(get(a,'.elementor-screen-only'),item.label)}
   a.setAttribute('aria-label',item.label);a.title=item.label;
   row.setAttribute('role','listitem');row.append(a);return row
  }));
  visible(part('163d0a8'),f.social.length>0);
  visible(part('09423e0'),f.showMember);
  words(get(part('6aeaa6c'),'p'),f.member);
  visible(get(root,'img[src*="payment-icons"]'),f.showPayments);
  words(get(part('890ddc6'),'p'),f.copyright);
  words(get(part('064fb3d'),'p'),f.rights);
  const first=part('f45dfe0'),last=part('f6cf4f4');
  get(first,'p').replaceChildren(link(f.legal[0]));
  visible(last,f.legal.length>1);
  get(last,'p').replaceChildren(...f.legal.slice(1).map(item=>link(item,'fv60-legal')))
 }
 function shop(cms,lang){
  const head=document.querySelector('body>header.elementor'),foot=document.querySelector('body>footer.elementor');
  if(foot&&!get(foot,':scope>.fv60-release')){
   const mark=create('small','fv60-release',release);
   mark.style.cssText='display:block;background:#000;color:#ccc;padding:0 12px 12px;text-align:center;font:500 12px/1.5 system-ui;letter-spacing:.03em';
   foot.append(mark)
  }
  const page=cms?.layout?.[lang];if(!page)return;
  if(head)header(head,cms,lang,page.header,page.menu);
  if(foot)footer(foot,cms,page.footer)
 }
 function compact(items){
  const box=create('ul');
  for(const item of items){
   const li=create('li');
   if(item.children.length){
    const d=create('details');
    d.append(create('summary','',item.label));
    if(item.path)d.append(link(item,'',true));
    d.append(compact(item.children));li.append(d)
   }else li.append(link(item,'',true));
   box.append(li)
  }
  return box
 }
 // Checkout retains its own session, order and language controls.
 function checkout(cms,lang){
  const top=document.querySelector('body>header'),end=document.querySelector('body>footer');
  if(!top||!end)return;
  words(get(end,':scope>span:first-child'),release);
  const page=cms?.layout?.[lang];
  const brand=get(top,'.bar>a img');
  top.querySelector('.fv60-pay-nav')?.remove();
  end.querySelector('.fv60-pay-foot')?.remove();
  notice(page?.header,top);
  if(!page){logo(brand,{logo:'',alt:'FinalVit'},null);return}
  const {header:h,menu:m,footer:f}=page;
  logo(brand,h,cms);
  const drawer=create('details','fv60-pay-nav wrap');
  drawer.append(create('summary','','Menu'));
  const cols=create('div','fv60-pay-links');
  for(const k of ['desktop','mobile']){
   const group=compact(m[k]);group.className='fv60-pay-'+k;cols.append(group)
  }
  if(h.top.length){
   // Service links are already present in the compact menu on many pages.
   const links=compact(h.top);
   Array.from(links.children).forEach((el,i)=>{
    const dest=h.top[i].path;
    if(internal(dest)&&m.mobile.some(x=>x.path===dest))el.className='fv60-pay-extra'
   });
   cols.append(links)
  }
  drawer.append(cols);top.append(drawer);
  const info=create('div','fv60-pay-foot');
  const sign=create('div','fv60-pay-brand');
  const image=create('img');
  image.src='/assets/f7b0291b3a94b7a04c-logo-finalvit-26-large-white.svg';logo(image,f,cms);sign.append(image);
  if(f.showMember)sign.append(create('span','',f.member+' ValuedShops'));
  if(f.showPayments){
   const symbols=create('img');symbols.src='/assets/635ba767276ae500c1-payment-icons-finalvit.webp';
   symbols.alt=lang==='nl'?'Betaalmethoden':'Payment methods';sign.append(symbols)
  }
  info.append(sign);
  for(const [title,items] of [[f.infoTitle,f.info],[f.serviceTitle,f.service]]){
   const column=create('div');column.append(create('strong','',title),compact(items));info.append(column)
  }
  const legal=create('div','fv60-pay-legal');
  legal.append(create('span','',f.copyright),...f.legal.map(item=>link(item,'',true)),create('span','',f.rights));
  info.append(legal);
  end.append(info)
 }
 window.FVLayout60=Object.freeze({shop,checkout});
})();
