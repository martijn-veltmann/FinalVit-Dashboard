
// Common header on the dedicated checkout, without booting the storefront engine.
;(()=>{
 const $=(s,d=document)=>d.querySelector(s),$$=(s,d=document)=>Array.from(d.querySelectorAll(s));
 const icon=()=>'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
 /*NAV*/
 const readSaved=(l)=>{
  try{
   const a=JSON.parse(sessionStorage.getItem('fv61.favourites')||'[]');
   if(Array.isArray(a))return a.map(k=>FV.goods[FV.groups[k]?.[l]]).filter(p=>p&&(!p.visibility||p.visibility==='published'));
  }catch{}
  return [];
 };
 let active;
 window.FVPay62=(cms,l,basket,nav)=>{
   const nl=l==='nl',home=nl?'/nl/':'/',header=$('body>header'),end=$('body>footer');
   active?.abort();
   document.body.classList.add('fv-checkout62');
   if(!cms?.layout?.[l]){
    header.hidden=true;end.hidden=true;
    return;
   }
   active=new AbortController();
   const opts={signal:active.signal};
   document.body.style.overflow='';
   const holder=document.createElement('template');
   holder.innerHTML=FV.headers[home].replaceAll('href="/v6-0/','href="/');
   const h=holder.content.querySelector('header');
   const account=nl?'/nl/mijn-account/':'/my-account/';
   for(const a of $$('[data-id="f49f8aa"] a,[data-id="d38e19c"] a',h))a.href=account;
   const search=$('.e-search-input',h);search.readOnly=false;search.maxLength=80;
   search.closest('form').appendChild(document.createElement('section')).id='suggest';
   $('[data-id="fc71563"] a',h).href=home;
   if(nav.closest('header'))header.after(nav);
   header.replaceWith(h);
   window.FVLayout60.shop(cms,l);
   bindNavigation();
   const intro=window.FVEditorial?.lookup(cms,home)?.page;
   const lines=(intro?.blocks||[]).filter(b=>b.id==='image-1'&&b.type==='image'||b.id==='text-2'&&b.type==='text');
   function info(title){
    const panel=document.createElement('dialog'),btn=document.createElement('button'),heading=document.createElement('h2');
    panel.className='fv62-list';btn.type='button';btn.textContent=nl?'Sluiten':'Close';btn.onclick=()=>panel.close();heading.textContent=title;
    panel.append(btn,heading);h.append(panel);panel.onclose=()=>panel.remove();panel.showModal();return panel;
   }
   window.FVIntro61={available:()=>lines.length>0,open:()=>{
    const panel=info(nl?'Over FinalVit':'About FinalVit');
    const div=document.createElement('div');
    div.innerHTML=FVBlocks.render({...intro,blocks:lines},FVEditorial.env(cms,l));
    panel.append(div);
   }};
   window.FVWish61={count:()=>readSaved(l).length,open:()=>{
    const panel=info(nl?'Favorieten':'Favourites'),picks=readSaved(l);
    if(!picks.length)panel.append(nl?'Tik op een hartje om een product te bewaren.':'Tap the heart on a product to save it here.');
    for(const p of picks){
      const a=document.createElement('a');a.textContent=p.name;a.href=p.path;panel.append(a);
    }
   }};
   window.FVHead61(cms,l);
   const target=$('.fv-cart',h),toggle=$('.fh-burger .elementor-menu-toggle',h),mobile=$('.fh-burger nav',h);
   target.setAttribute('role','button');target.tabIndex=0;
   $('.fkcart-item-count',target).textContent=String(Object.values(basket).reduce((a,v)=>a+v,0));
   target.onclick=()=>location.assign(nl?'/nl/winkelwagen/':'/cart/');
   const language=$('.lang-switch',h),picker=$('.lang-active',h);
   picker.tabIndex=0;picker.setAttribute('role','button');picker.onclick=e=>{e.preventDefault();language.classList.toggle('active')};
   const translation=nl?'/checkout/':'/nl/afrekenen/';
   for(const a of $$('.lang-dropdown a,.fv-lang a',h)){
    const toNL=a.textContent.trim().toLowerCase().includes('nederlands');
    a.tabIndex=0;a.href=toNL?'/nl/afrekenen/':'/checkout/';
    a.onclick=e=>{e.preventDefault();language.classList.remove('active');if(toNL!==nl)$('#nav [data-act="lang"]')?.click()};
   }
   const menu=open=>{
    toggle.classList.toggle('elementor-active',open);toggle.setAttribute('aria-expanded',String(open));
    mobile.classList.toggle('fv-open',open);mobile.setAttribute('aria-hidden',String(!open));
    document.body.style.overflow=open?'hidden':'';
    for(const a of $$('a',mobile))a.tabIndex=open?0:-1;
   };
   toggle.onclick=()=>menu(!mobile.classList.contains('fv-open'));
   mobile.addEventListener('click',e=>{
    const a=e.target.closest('a[aria-expanded]');if(!a)return;
    e.preventDefault();a.setAttribute('aria-expanded',String(a.getAttribute('aria-expanded')!=='true'));
   });
   window.addEventListener('resize',()=>{if(innerWidth>1020&&mobile.classList.contains('fv-open'))menu(false)},opts);
   h.addEventListener('keydown',e=>{
    if(e.key==='Escape'){language.classList.remove('active');menu(false)}
    if([' ','Enter'].includes(e.key)&&e.target.matches('.lang-active,.fv-cart,[role="button"]:not(button),.elementor-menu-toggle:not(button)')&&!e.defaultPrevented){
      e.preventDefault();e.target.click()
    }
   });
   nav.className='fv62-paytools wrap';
   const switcher=$('[data-act=lang]',nav);
   if(switcher)switcher.hidden=true;
   end.hidden=false;
   window.FVFoot62(cms,l);
 };
})();
