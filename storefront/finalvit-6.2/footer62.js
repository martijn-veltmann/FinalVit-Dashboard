;(()=>{
 'use strict';
 // The CMS intentionally publishes tokens for external links. Only restore
 // reviewed public destinations from the existing footer and ignore unknown tokens.
 const outside={
  facebook:'https://www.facebook.com/FinalVitNow/',
  instagram:'https://www.instagram.com/FinalVitNow/',
  tiktok:'https://www.tiktok.com/@finalvitn',
  youtube:'https://www.youtube.com/@finalvitnow',
  member:'https://www.valuedshops.com/webshop/FinalVit-com_1208183'
 };
 const create=(tag,cls='',text='')=>{
  const n=document.createElement(tag);if(cls)n.className=cls;if(text)n.textContent=text;return n;
 };
 const normal=label=>String(label||'').trim().toLowerCase();
 const base='/v6-0';
 const external=(a,url)=>{
  a.href=url;a.rel='noopener noreferrer';a.target='_blank';a.dataset.fv62External='';
  a.removeAttribute('role');a.removeAttribute('data-fv-action');
 };
 function menuLink(item,nl,group){
  const a=create('a','',item.label),label=normal(item.label),path=item.path;
  if(typeof path==='string'&&path.startsWith('/')&&!path.startsWith('//')&&!/[\\?#]/.test(path)){
   a.href=base+path;
  }else if(path==='@external'){
   if(group==='social'&&['facebook','instagram','tiktok','youtube'].includes(label))external(a,outside[label]);
   else if(['lid van valuedshops','member of valuedshops'].includes(label))external(a,outside.member);
   else if(['hoe wij klantbeoordelingen verzamelen','how we collect customer reviews'].includes(label))a.href=base+(nl?'/nl/klantbeoordelingen/':'/customer-reviews/');
  }
  if(!a.hasAttribute('href'))a.setAttribute('aria-disabled','true');
  else if(a.origin===location.origin&&a.pathname===location.pathname)a.setAttribute('aria-current','page');
  return a;
 }
 function group(heading,items,nl){
  const box=create('section','ff-column');
  box.append(create('h2','',heading));
  const links=create('ul');
  for(const item of items){
   const li=create('li');li.append(menuLink(item,nl,'links'));links.append(li);
  }
  box.append(links);return box;
 }
 function social(f,host,nl){
  const row=create('div','ff-social');
  let source=host;
  if(!host.querySelector('[data-id="13c8c8f"]')&&window.FV?.footers?.['/']){
   // The compact checkout has no original Elementor controls. Reuse its store's icons only.
   const template=create('template');template.innerHTML=window.FV.footers['/'];source=template.content;
  }
  const found=new Map(Array.from(source.querySelectorAll('[data-id="13c8c8f"] a'),a=>[normal(a.getAttribute('aria-label')||a.textContent),a]));
  for(const item of f.social){
   const a=menuLink(item,nl,'social'),glyph=found.get(normal(item.label))?.querySelector('svg');
   if(glyph){
    a.replaceChildren(glyph.cloneNode(true));a.className='ff-icon';
    a.setAttribute('aria-label',item.label);a.title=item.label;
   }
   row.append(a);
  }
  return row;
 }
 function brand(f,cms,nl){
  const a=create('a','ff-logo'),img=create('img');
  a.href=base+(nl?'/nl/':'/');
  a.setAttribute('aria-label',nl?'FinalVit, naar de homepage':'FinalVit, go to homepage');
  img.alt=f.alt;img.loading='lazy';
  img.src=cms.library?.images?.[f.logo]?.src||'/assets/f7b0291b3a94b7a04c-logo-finalvit-26-large-white.svg';
  a.append(img);return a;
 }
 function newsletter(f,host,nl){
  const form=host.querySelector('[data-id="39b4697"] form');
  if(!f.showNewsletter||!form)return null;
  const box=create('div','ff-news'),row=create('div','ff-bound ff-news-row');
  const copy=create('div');copy.append(create('h2','',f.newsletter),create('p','',f.intro));
  const label=form.querySelector('label'),input=form.querySelector('input[type=email]');
  if(label&&input){label.htmlFor=input.id='ff-news-mail';input.setAttribute('aria-label',f.email)}
  // Retain original bound form controls and never opt visitors in from a preview.
  if(input?.readOnly){
   const msg=nl?'Inschrijven is tijdelijk niet beschikbaar.':'Sign-up is temporarily unavailable.';
   input.title=msg;input.setAttribute('aria-disabled','true');
   const note=create('small','ff-unavailable',msg);
   note.id='ff-news-status';form.append(note);
   input.setAttribute('aria-describedby',note.id);
   const button=form.querySelector('button');
   if(button){button.title=msg;button.setAttribute('aria-disabled','true');button.setAttribute('aria-describedby',note.id)}
  }
  row.append(copy,form);box.append(row);return box;
 }
 window.FVFoot62=(cms,lang)=>{
  const host=document.querySelector('body>footer'),f=cms?.layout?.[lang]?.footer;
  if(!host)return;
  if(!f){if(host.id==='fv62-footer')host.removeAttribute('id');return}
  if(host.querySelector(':scope>.ff-body'))return;
  const shop=host.classList.contains('elementor'),nl=lang==='nl';
  const notice=shop?'':Array.from(host.childNodes).filter(n=>n.nodeType===3).map(n=>n.textContent).join(' ').trim();
  const old=host.querySelector('.fv60-release')||host.querySelector(':scope>span:first-child');
  const release=create('small','fv60-release',old?.textContent?.trim()||'FinalVit · 6.2');
  const body=create('div','ff-body'),row=create('div','ff-bound ff-row'),id=create('div','ff-brand');
  id.append(brand(f,cms,nl));
  if(f.social.length)id.append(social(f,host,nl));
  row.append(id,group(f.infoTitle,f.info,nl),group(f.serviceTitle,f.service,nl));
  const side=create('div','ff-side');
  if(f.showMember){
   const link=create('a','ff-member'),mark=create('img');external(link,outside.member);
   mark.alt='ValuedShops';mark.loading='lazy';mark.src='/assets/90d399836c17920826-logo-values-shops-white.png';
   link.append(create('span','',f.member),mark);side.append(link);
  }
  if(f.showPayments){
   const pay=create('img','ff-pay');pay.alt=nl?'Betaalmethoden':'Payment methods';pay.loading='lazy';
   pay.src='/assets/635ba767276ae500c1-payment-icons-finalvit.webp';side.append(pay)
  }
  const quick=create('div','ff-quick');
  if(shop){
   for(const a of document.querySelectorAll('aside.fv-preview [data-bar-checkout],aside.fv-preview .fv46-language'))quick.append(a);
  }
  if(quick.children.length)side.append(quick);
  if(side.children.length)row.append(side);else row.classList.add('ff-short');
  const low=create('div','ff-bound ff-end');
  low.append(create('span','ff-owner',f.copyright),...f.legal.map(item=>menuLink(item,nl,'legal')),create('span','',f.rights),release);
  body.append(row);
  if(notice)body.append(create('p','ff-bound ff-note',notice));
  body.append(low);
  const stack=document.createDocumentFragment(),sign=shop?newsletter(f,host,nl):null;
  if(sign)stack.append(sign);
  stack.append(create('div','ff-hill'),body);
  host.id='fv62-footer';host.replaceChildren(stack);
  document.querySelector('body>aside.fv-preview')?.remove();
 };
})();
