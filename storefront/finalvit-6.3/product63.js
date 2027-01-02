/* Product detail skin. Reuse the published blocks and live DOM controls. */
;(()=>{
 'use strict';
 const make=(tag,cls,label)=>{
  const el=document.createElement(tag);el.className=cls;
  if(label!=null)el.textContent=label;
  return el;
 };
 function quantity(form,nl){
  const qty=form.querySelector('input.qty[type=number]'),group=qty?.parentElement;
  if(!group?.classList.contains('quantity')||group.querySelector('button'))return;
  for(const down of [true,false]){
   // The existing purchase controller targets the first button in the form.
   const b=make('input','fp-step');
   b.type='button';b.value=down?'−':'+';
   b.setAttribute('aria-label',down?(nl?'Aantal verlagen':'Decrease quantity'):(nl?'Aantal verhogen':'Increase quantity'));
   b.addEventListener('click',()=>{
    if(qty.readOnly||qty.disabled)return;
    const before=qty.value;
    if(down)qty.stepDown();else qty.stepUp();
    if(before!==qty.value)for(const kind of ['input','change'])qty.dispatchEvent(new Event(kind,{bubbles:true}));
   });
   if(down)qty.before(b);else qty.after(b);
  }
  group.classList.add('fp-qty');
 }
 function contents(article,nl){
  const blocks=[...article.children],start=blocks.findIndex(b=>b.matches('.fv60-text-block')&&b.querySelector('h2'));
  if(start<0||blocks[start].compareDocumentPosition(article.querySelector('.fv60-offer'))&Node.DOCUMENT_POSITION_FOLLOWING)return;
  const list=blocks.slice(start);
  const titles=list.flatMap(b=>Array.from(b.querySelectorAll('.fv60-copy h2'))).filter(h=>h.textContent.trim());
  if(titles.length<2)return;
  const details=make('div','fp-details'),body=make('div','fp-body');
  const index=make('nav','fp-index'),label=nl?'Productinformatie':'Product information';
  index.setAttribute('aria-label',label);
  index.append(make('strong','fp-kicker',label));
  for(const h of titles.slice(0,7)){
   const jump=make('button','fp-jump',h.textContent.trim());
   jump.type='button';
   jump.addEventListener('click',()=>{
    if(!h.hasAttribute('tabindex'))h.tabIndex=-1;
    h.focus({preventScroll:true});h.scrollIntoView({block:'start'});
   });
   index.append(jump);
  }
  list[0].before(details);body.append(...list);details.append(index,body);
 }
 window.FVProduct63=(root,lang)=>{
  if(root?.dataset.kind!=='product')return;
  const a=root.querySelector(':scope > .fv60-page');
  if(!a||a.classList.contains('fp63'))return;
  a.classList.add('fp63');
  const nl=lang==='nl',offer=a.querySelector(':scope > .fv60-offer');
  const title=a.querySelector(':scope > .fv60-title-block');
  const info=offer?.querySelector('.fv60-order-info'),buy=info?.querySelector('[data-feature=product]');
  if(!title||!buy)return;
  const children=[...a.children],t=children.indexOf(title),g=children.indexOf(offer);
  if(g<=t)return;
  const facts=children.slice(t+1,g);
  const banner=t===1&&children[0].querySelector('img[src*="-new-name."]')?children[0]:null;
  const trail=make('nav','fp-trail');
  trail.setAttribute('aria-label',nl?'Kruimelpad':'Breadcrumb');
  for(const [text,href] of [['Home',nl?'/nl/':'/'],[nl?'Alle producten':'All products',nl?'/nl/producten/':'/shop/']]){
   const l=make('a','',text);l.href=href;trail.append(l);
  }
  const brand=facts.find(x=>x.querySelector('a[href*="/merk/"],a[href*="/brand/"]'));
  a.prepend(trail);
  const pictures=offer.querySelector('[data-native=gallery]');
  if(pictures?.querySelector('.fv-unavailable')&&!pictures.querySelector('img')){
   const notice=make('p','fp-missing',nl?'Productfoto nog niet beschikbaar':'Product photo not yet available');
   pictures.append(notice);
  }
  if(banner){banner.classList.add('fp-announcement');a.append(banner)}
  if(facts.every(x=>x.matches('.fv60-text-block')&&x.textContent.length<115)){
   const lead=make('div','fp-lead'),meta=make('div','fp-facts');
   if(brand){brand.classList.add('fp-kicker');lead.append(brand)}
   lead.append(title);meta.append(...facts.filter(x=>x!==brand));if(meta.childElementCount)lead.append(meta);
   offer.prepend(lead);
  }
  const first=info.firstElementChild;
  if(first!==buy&&first.matches('.fv60-text-block')&&first.textContent.length<380&&!first.querySelector('ul,ol'))first.after(buy);
  else info.prepend(buy);
  for(const ul of info.querySelectorAll('.fv60-copy ul'))if([...ul.children].every(li=>/^[✓✔]/.test(li.textContent.trim())))ul.classList.add('fp-checks');
  const after=offer.nextElementSibling;
  const perks=after?.matches('[data-feature="reviews"]')?after.nextElementSibling:after;
  const list=perks?.querySelector(':scope > .fv60-copy > ul:only-child');
  if(list?.children.length===4&&list.textContent.length<320&&/verzend|verzond|shipp|delivery|dispatch/i.test(list.textContent))perks.classList.add('fp-perks');
  const form=buy.querySelector('form.fv-add');if(form)quantity(form,nl);
  contents(a,nl);
 };
})();
