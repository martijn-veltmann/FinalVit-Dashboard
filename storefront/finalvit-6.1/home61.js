
// FinalVit 6.1. The published page, layout and catalog remain authoritative.
// This module runs in the shop only, after the original controls have been bound.
const design61=(()=>{
  const make=(tag,cls='',text='')=>{const el=document.createElement(tag);el.className=cls;if(text)el.textContent=text;return el};
  const get=(root,sel)=>root?.querySelector(sel);
  const el=(id,root)=>get(root,`[data-bid="${id}"]`);
  const original='/assets/92658152bdae2c1652-header-finalvit-nov-compressed-1.webp';
  const sid='fv61.favourites',ids=new Set();
  try{const a=JSON.parse(sessionStorage.getItem(sid));if(Array.isArray(a))a.forEach(k=>{if(typeof k==='string'&&/^\d+$/.test(k))ids.add(k)})}catch{}
  const icons={search:'<circle cx="10.6" cy="10.6" r="7.5"/><path d="m16 16 5.3 5.3"/>',chev:'<path d="m5 9 7 7 7-7"/>',user:'<circle cx="12" cy="7" r="4.25"/><path d="M3.7 21c0-4.9 3.5-7.3 8.3-7.3s8.3 2.4 8.3 7.3"/>',cart:'<path d="M4.5 7.5h15L21 21H3L4.5 7.5ZM8.1 9V6a3.9 3.9 0 0 1 7.8 0v3"/>',heart:'<path d="M12 21 3.7 12.6C-1 7.8 5.1-.6 12 6.1c6.9-6.7 13 1.7 8.3 6.5Z"/>',next:'<path d="M3 12h17m-7-7 7 7-7 7"/>',prev:'<path d="M21 12H4m7-7-7 7 7 7"/>',plus:'<path d="M4 12h16M12 4v16"/>',minus:'<path d="M4 12h16"/>',x:'<path d="m5 5 14 14m0-14L5 19"/>',globe:'<circle cx="12" cy="12" r="10"/><ellipse cx="12" cy="12" rx="4.2" ry="10"/><path d="M2 12h20"/>',menu:'<path d="M2 6h20M2 12h16M2 18h20"/>',star:'<path stroke="none" fill="currentColor" d="m12 1 3.4 6.9 7.6 1.2-5.5 5.3 1.3 7.6-6.8-3.6L5.2 22l1.3-7.6L1 9.1l7.6-1.2Z"/>',
 leaf:'<path d="M4 18C.6 8.8 7 4 21.3 2.4c-.5 8.7-2 17.8-12.1 17.5-1.5-.1-3-.6-4-1.2M2 22C5 17 10.1 11.6 16.3 8.1"/><path d="m10.5 12.5.4-4.3m-2.7 6.4 5.1.1"/>',
 shield:'<path d="M12 1.5c2.6 2 5.1 3.6 9 4.1-.3 8.3-1.7 12.6-9 16.8C4.7 18.2 3.3 13.9 3 5.6c3.9-.5 6.4-2.1 9-4.1Z"/><path d="m7.9 11.8 2.8 2.8 5.8-6"/>',
 grow:'<path d="M12 21v-6c-.4-2.8-2.2-5.8-6-7.8M12 15c.4-3 3.7-7.9 6.4-9.2M10.5 11.4C5.7 12 2.4 9 1.8 3.7c5.4.3 9.5 1.5 9.2 7.2M13.6 11C12 5.7 16 2.7 22.2 2c-.3 6-2.9 10.3-8.6 9ZM6.5 22q5.5-3 11 0"/>',
 truck:'<path d="M6 17H2V5h12v12H9.4m4.6-9h4.9l3.6 5v4H21m-5 0h-2m4.7-8.8v4.4h3.5"/><circle cx="7.5" cy="17.8" r="2.3"/><circle cx="18.5" cy="17.8" r="2.3"/>'};
  const ico=(k,n=20,w=1.65)=>`<svg width="${n}" height="${n}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="${w}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${icons[k]}</svg>`;
  const local=(path)=>path?.startsWith('/')&&!path.startsWith('//')&& !/[\r\n\\]/.test(path);
  const item=(k,l=nl?'nl':'en')=>{
    const route=FV.groups?.[k]?.[l],p=local(route)&&FV.goods[route];
    return p&&(!p.visibility||p.visibility==='published')?p:null;
  };
  const pageFor=(l)=>FVEditorial.lookup(window.FVCms60,l==='nl'?'/nl/':'/')?.page;
  const intro=(l)=>pageFor(l)?.blocks?.filter(b=>b.id==='image-1'&&b.type==='image'||b.id==='text-2'&&b.type==='text')||[];
  const validIds=()=>[...ids].filter(k=>!!item(k));
  function refresh(){
    document.querySelectorAll('[data-fv61-likes]').forEach(n=>{const size=validIds().length;n.textContent=String(size);n.hidden=!size});
    document.querySelectorAll('[data-fv61-save]').forEach(b=>b.setAttribute('aria-pressed',String(ids.has(b.dataset.fv61Save))));
  }
  function save(k){
    if(!item(k))return;
    if(ids.has(k))ids.delete(k);else ids.add(k);
    try{sessionStorage.setItem(sid,JSON.stringify([...ids]))}catch{}
    refresh();
    if(mode==='fv61-wishlist'&&$('#sheet')?.open)wishlist();
    else toast(ids.has(k)?t('Bewaard in favorieten','Saved to favourites'):t('Verwijderd uit favorieten','Removed from favourites'));
  }
  function wish(p){
    return `<button type="button" class="save icon" data-fv61-save="${safe(p.group)}" aria-pressed="${ids.has(String(p.group))}" aria-label="${safe(t('Favoriet','Favourite')+' · '+p.name)}">${ico('heart',20,1.55)}</button>`;
  }
  function wishlist(){
    const items=validIds().map(k=>item(k));
    const list=items.map(p=>`<div class="fv61-wishrow"><a href="${safe(prefix46+p.path)}">${pic(p.cardImage||p.images[0],p.name)}<span>${safe(p.name)}<br>${price(p)}</span></a>${wish(p)}</div>`).join('');
    popup(`<h2>${t('Favorieten','Favourites')}</h2>${list||'<p>'+t('Tik op een hartje om een product te bewaren.','Tap the heart on a product to save it here.')+'</p>'}<p>${t('Bewaard in dit tabblad.','Saved in this tab.')}</p>`+link(shop(),allText(),'fv-btn fv-fill'),'fv61-wishlist');
  }
  window.FVWish61={open:wishlist,count:()=>validIds().length};
  window.FVIntro61={
    available:(l)=>intro(l).length>0,
    open(){
      const lang=nl?'nl':'en',blocks=intro(lang);
      if(!blocks.length)return;
      const body=FVBlocks.render({...pageFor(lang),blocks},FVEditorial.env(window.FVCms60,lang));
      popup(`<h2>${t('Over FinalVit','About FinalVit')}</h2>${body}`,'fv61-intro');
    }
  };
  document.addEventListener('click',e=>{
    if(e.target.closest('[data-act="clear"]')){
      ids.clear();try{sessionStorage.removeItem(sid)}catch{}
      refresh();
    }
    const button=e.target.closest('[data-fv61-save]');
    if(button){e.preventDefault();save(button.dataset.fv61Save)}
  });
  const button=(label,symbol,cls,fn)=>{
    const b=make('button',cls);b.type='button';b.setAttribute('aria-label',label);b.innerHTML=ico(symbol,19);b.onclick=fn;return b;
  };
  function productLink(k,variation,cls){
    const p=item(k);if(!p)return;
    const dest=variation?p.variants.find(v=>v.group===variation):p;
    if(!dest||!local(dest.path))return;
    const a=make('a',cls);a.href=prefix46+dest.path;// The catalog display name can still carry the Dutch suffix on the English variant.
    const name=dest.name||p.name;
    a.setAttribute('aria-label',!nl&&dest.taste==='chocolate'?name.replace(/ - Chocolade$/,' - Chocolate'):name);
    return a;
  }
  function shoppable(scene){
    const areas=make('div','bottles'),spots=make('div','spots');
    for(const [id,x,w,y,h,xx,yy] of [
      ['11838',44,12,30,46,44,55],['11853',56,8.5,26,43],['10744',64.5,10,39,36],
      ['10726',74.5,10.5,40,38,80,37],['11829',85,10,22,51,95.3,61]
    ]){
      const o=id==='10726'?'10739':id==='11829'?'11834':'';
      const a=productLink(id,o,'bottle');if(!a)continue;
      a.style.cssText=`left:${x}%;top:${y}%;width:${w}%;height:${h}%`;
      if(xx){
        const pin=productLink(id,o,'pin');pin.style.cssText=`left:${xx}%;top:${yy}%`;pin.innerHTML=ico('plus',18,1.8);
        const label=make('span','',a.getAttribute('aria-label').replace(/\s*\(Green Pasture\)/i,''));
        pin.append(label);spots.append(pin);
        a.tabIndex=-1;a.setAttribute('aria-hidden','true');
      }
      areas.append(a);
    }
    scene.append(areas,spots);
  }
  function hero(section,b){
    const img=get(section,'.fv60-hero>img'),cta=get(section,'.fv60-cta');
    if(!img||!b||!b.heading)return;
    const same=b.image==='page-020199d4c05e3cb1'&&img.getAttribute('src')===original;
    const box=make('div','hero'+(same?'':' alternate')),scene=make('div','scene');
    const copy=make('div','hero-text'),title=make('h2','hero-title');
    const parts=b.heading.trim().split(/\s+/);
    if(parts.length===2&&b.heading.length<=27){
      title.append(document.createTextNode(parts[0]+' '),make('em','',parts[1]));
    }else{title.textContent=b.heading;box.classList.add('long-title')}
    if(parts.some(s=>s.length>12))box.classList.add('long-title');
    if(b.heading.length>32||(b.text||'').length>65||(b.label||'').length>38)box.classList.add('expanded');
    if(same&&/\/(?:brand|merk)\/green-pasture\/$/.test(b.href))copy.append(make('p','eyebrow','Green Pasture'));
    copy.append(title);
    if(b.text)copy.append(make('p','subtitle',b.text));
    if(cta){cta.className='primary';cta.textContent=b.label;cta.insertAdjacentHTML('beforeend',ico('next',18));copy.append(cta)}
    img.className='mountains';img.loading='eager';img.fetchPriority='high';
    scene.append(img);if(same)shoppable(scene);
    const cover=make('div','limit cover');cover.append(copy);box.append(scene,cover);
    section.classList.add('fv61-skin','fv61-hero');
    section.replaceChildren(box);
  }
  function benefits(first){
    const rows=[];
    for(let n=first; n?.matches('.fv60-text-block[data-bid]')&&/^text-[4-7]$/.test(n.dataset.bid);n=n.nextElementSibling)rows.push(n);
    if(!rows.length)return;
    const box=make('div','fv61-skin benefits'),list=make('ul','limit');
    first.before(box);box.append(list);
    for(const r of rows){
      const i=+r.dataset.bid.split('-')[1]-4;
      const li=make('li');li.innerHTML=ico(['leaf','shield','grow','truck'][i],40,1.1);
      r.querySelectorAll('br').forEach(br=>br.replaceWith(' '));
      const text=r.textContent.trim().replace(/\s+/g,' ');
      if(['European+ levering','European+ delivery'].includes(text)&&!r.querySelector('a,em,strong'))get(r,'.fv60-copy').textContent=t('Levering in Europa','Delivery across Europe');
      li.append(r);list.append(li);
    }
    list.style.setProperty('--count',String(rows.length));
  }
  const brandName=p=>{
    const slug=p.terms?.product_brand?.[0]||'';
    const name=({'green-pasture':'Green Pasture','hbc-protocols':'HBC Protocols',biofrid:'BioFrid',econugenics:'EcoNugenics'})[slug];
    return name||slug.replaceAll('-',' ');
  };
  function renderCard(p){
    const li=make('li','card');
    const name=p.name.replace(/ \(Green Pasture\)/i,'').replace(/ – BioFrid$/i,'').replace(' (UA-200 - HBC Protocols)',' (UA-200)');
    const a=make('a','product');a.href=prefix46+p.path;
    const photo=make('span','photo'),image=make('img');image.loading='lazy';image.alt=p.imageAlt||p.name;
    const src=p.cardImage||p.images[0];if(src){image.src=src;photo.append(image)}
    a.append(photo,make('span','tag',brandName(p)),make('span','copy',name));
    const split=make('div','split'),cost=make('strong');cost.innerHTML=price(p);
    split.append(cost);
    const ready=stock(p)&&db.s.flags.shop;
    if(!ready)split.append(make('small','',stockLabel45(availability(p))));
    else{
      const quick=make(p.variants.length?'a':'button','icon quick round');
      if(p.variants.length)quick.href=a.href;
      else{quick.type='button';quick.dataset.act='quick';quick.dataset.key=p.group}
      const label=(p.variants.length?t('Kies een smaak','Choose a flavour'):addText())+' · '+p.name;
      quick.innerHTML=ico('plus',18);quick.setAttribute('aria-label',label);quick.title=label;split.append(quick);
    }
    li.append(a);li.insertAdjacentHTML('beforeend',wish(p));li.append(split);return li;
  }
  let watch;
  function featured(section){
    const target=get(section,'[data-native=featured]');
    const picks=[...new Set(Array.from(target.querySelectorAll('.e-loop-item a[href]'),a=>localRoute46(a).split('?')[0]).map(path=>FV.goods[path]).filter(p=>p&&(!p.visibility||p.visibility==='published')))];
    if(!picks.length)return;
    const part=section.previousElementSibling;
    const title=make('div','section-title'),actions=make('div','section-actions');
    const strip=make('ul','shelf');
    if(part?.dataset.bid==='text-9'&&part.matches('.fv60-text-block'))title.append(part);
    else title.append(make('h2','',t('Producten','Products')));
    const more=make('a','textlink');more.href=prefix46+shop();more.append(make('span','long',t('Alle producten','View all products')),make('span','short',t('Bekijk alle','View all')));more.insertAdjacentHTML('beforeend',ico('next',18));
    const slide=dir=>strip.scrollBy({left:dir*(strip.clientWidth*.76),behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});
    const prev=button(t('Vorige producten','Previous products'),'prev','icon round',()=>slide(-1));
    const next=button(t('Volgende producten','Next products'),'next','icon round',()=>slide(1));
    function bounds(){
      prev.disabled=strip.scrollLeft<4;next.disabled=strip.scrollWidth-strip.clientWidth-strip.scrollLeft<4;
      prev.hidden=next.hidden=strip.scrollWidth<=strip.clientWidth+4;
    }
    actions.append(more,prev,next);title.append(actions);strip.append(...picks.map(renderCard));
    section.classList.add('fv61-skin','collection','limit');target.replaceChildren(title,strip);
    strip.addEventListener('scroll',bounds,{passive:true});
    if('ResizeObserver' in window){watch=new ResizeObserver(bounds);watch.observe(strip)}
    bounds();
  }
  function story(first,lang,cms){
    if(!first.matches('.fv60-image-block')||first.nextElementSibling?.dataset.bid!=='page-title')return;
    const title=first.nextElementSibling;
    const parts=[title];for(let n=title.nextElementSibling;n&&/^text-1[345]$/.test(n.dataset.bid);n=n.nextElementSibling)parts.push(n);
    const about=make('div','fv61-skin about'),body=make('div','limit story'),photo=make('div','family'),content=make('div','story-copy');
    const target=cms?.layout?.[lang]?.header?.top?.find(x=>x.path===(lang==='nl'?'/nl/over-ons/':'/about-us/'));
    first.before(about);about.append(body);body.append(photo,content);photo.append(first);
    content.append(make('p','eyebrow',t('Ons verhaal','Our story')),...parts);
    if(target){
      const more=make('a','textlink',target.label);more.href=prefix46+target.path;more.insertAdjacentHTML('beforeend',ico('next',18));content.append(more);
    }
  }
  function homePage(article,route,lang,cms){
    article.classList.add('fv61-home');
    const blocks=route.page.blocks;
    const head=el('hero-3',article);
    if(head)hero(head,blocks.find(b=>b.id==='hero-3'&&b.type==='hero'));
    const img=el('image-1',article),msg=el('text-2',article);
    if(document.querySelector('#fv61-header .fh-intro')&&img&&msg&&img.nextElementSibling===msg&&msg.nextElementSibling===head&&!cms?.layout?.[lang]?.header?.notice){
      img.hidden=msg.hidden=true;
    }
    const group=Array.from(article.children).filter(x=>/^text-[4-7]$/.test(x.dataset.bid));
    for(const n of group)if(n.parentNode===article)benefits(n);
    const reviews=el('wwk-home',article);
    const move=reviews?.nextElementSibling?.dataset.bid==='text-9'&&blocks.map(b=>b.id).join(',')==='image-1,text-2,hero-3,text-4,text-5,text-6,text-7,wwk-home,text-9,fn-featured,image-11,page-title,text-13,text-14,text-15';
    const picks=el('fn-featured',article);if(picks?.querySelector('[data-native=featured]'))featured(picks);
    const family=el('image-11',article);if(family)story(family,lang,cms);
    const rev=reviews||article.querySelector('.fv60-webwinkelkeur-block');
    if(rev){rev.id='fv61-reviews';if(move)article.append(rev)}
  }
  let lastScore;
  window.addEventListener('fv61:rating',e=>{lastScore=e.detail});
  let scrolled;
  function float(){
    const value=scrollY>148;
    if(scrolled!==value){document.body.classList.toggle('fv61-scrolled',value);scrolled=value}
  }
  window.addEventListener('scroll',float,{passive:true});
  return (cms,route,lang)=>{
    watch?.disconnect();
    const root=$('#shop-main'),article=get(root,':scope>.fv60-page');
    if(typeof window.FVHead61==='function'){
      try{window.FVHead61(cms,lang);if(lastScore&&pageFor(lang)?.blocks?.some(b=>b.type==='webwinkelkeur'))window.dispatchEvent(new CustomEvent('fv61:rating',{detail:lastScore}))}
      catch(e){console.error('FinalVit header',e.name)}
    }
    scrolled=undefined;float();
    if(route?.kind==='home'&&route.id==='home'&&article&&!root.dataset.layoutError)homePage(article,route,lang,cms);
    refresh();
  };
})();
