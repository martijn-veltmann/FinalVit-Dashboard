'use strict';
/* Shared, non-executable rendering of the editor document. No HTML from the
   site record or from the editor is inserted without structural validation. */
(()=>{
 const esc=v=>String(v??'').replace(/[<>"'&]/g,k=>({'<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;','&':'&amp;'}[k]));
 const href=(env,path)=>/^\/(?:(?:[a-zA-Z0-9-]|%[a-fA-F0-9]{2})+\/)*(?:\?[\w.%=&+-]+)?$/.test(path)?esc(env.base+path):'#';
 function node(n,env){
  const inner=()=>n.content?.map(c=>node(c,env)).join('')||'';
  if(n.type==='doc')return inner();
  if(n.type==='text'||n.type==='hardBreak'){
   let s=n.type==='hardBreak'?'<br>':esc(n.text);
   for(const mark of n.marks||[]){
    const tag={bold:'strong',italic:'em',underline:'u',strike:'s'}[mark.type];
    if(mark.type==='link')s='<a href="'+href(env,mark.attrs.href)+'">'+s+'</a>';
    else if(tag)s='<'+tag+'>'+s+'</'+tag+'>';
   }
   return s;
  }
  const tag={paragraph:'p',heading:n.attrs?.level===3?'h3':'h2',bulletList:'ul',orderedList:'ol',listItem:'li'}[n.type];
  if(!tag)return '';
  const start=tag==='ol'&&Number.isInteger(n.attrs?.start)?' start="'+n.attrs.start+'"':'';
  return '<'+tag+start+'>'+inner()+'</'+tag+'>'
 }
 function table(b,env){
   const columns=Math.max(1,...b.rows.map(row=>row.length));
   const rowMarkup=(row,head=false)=>{
    const tag=head?'th':'td';
    return '<tr>'+Array.from({length:columns},(_,c)=>'<'+tag+(head?' scope="col"':'')+'>'+esc(row[c])+'</'+tag+'>').join('')+'</tr>';
   };
   const head=b.header?'<thead>'+rowMarkup(b.rows[0],true)+'</thead>':'';
   return '<div class="fv59-grid" role="region" aria-label="'+(env.lang==='nl'?'Tabel':'Table')+'" tabindex="0"><table>'+head+
     '<tbody>'+b.rows.slice(b.header?1:0).map(row=>rowMarkup(row)).join('')+'</tbody></table></div>'
 }
 // Keep the profile link available even when the API is unavailable. The editor
 // receives neither customer content nor the ability to set a score.
 function reviewsBlock(b,env){
  const nl=env.lang==='nl';
  const view=['score','cards','list'].includes(b.view)?b.view:'score';
  const limit=Number.isInteger(b.limit)&&b.limit>0&&b.limit<=6?b.limit:3;
  const heading='<h2>'+esc(b.title)+'</h2>';
  if(env.edit){
   const mode=nl?{cards:'Kaarten',list:'Lijst',score:'Alleen winkelscore'}:{cards:'Cards',list:'List',score:'Shop rating only'};
   const qty=view==='score'?'':nl?' · maximaal '+limit+(limit===1?' beoordeling':' beoordelingen'):' · up to '+limit+(limit===1?' review':' reviews');
   return '<div class="fv59-wwk" data-wwk-preview><div class="wwk58-preview">WebwinkelKeur · '+mode[view]+qty+'</div>'+heading+
     '<p>'+(nl?'De testwinkel toont de beschikbare beoordelingen van WebwinkelKeur.':'The test shop displays available reviews from WebwinkelKeur.')+'</p></div>';
  }
  const url=nl?'https://www.webwinkelkeur.nl/webshop/FinalVit-com_1208183':'https://www.valuedshops.com/webshop/FinalVit-com_1208183';
  return '<div class="fv59-wwk" data-wwk data-view="'+view+'" data-limit="'+limit+'">'+
    '<div class="wwk58-head"><div class="wwk58-label">'+heading+
    '<a data-wwk-profile href="'+url+'" rel="noopener noreferrer" target="_blank">'+
    (nl?'Alle beoordelingen op WebwinkelKeur':'All reviews on ValuedShops')+' <span aria-hidden="true">↗</span></a></div>'+
    '<div class="wwk58-total"></div></div><div class="wwk58-items" role="list" hidden></div></div>';
 }
 function reviewCard(review,lang,locale){
  const {rating,date,comment,translations}=review||{};
  if(!Number.isInteger(rating)||rating<1||rating>5||typeof comment!=='string'||!comment.trim())return '';
  if(typeof date!=='string'||!/^\d{4}-\d{2}-\d{2}$/.test(date))return '';
  const stamp=new Date(date+'T00:00:00Z');
  if(!Number.isFinite(stamp.getTime())||stamp.toISOString().slice(0,10)!==date)return '';
  const nl=lang==='nl',candidate=translations?.[lang];
  const translated=typeof candidate==='string'&&candidate.trim()&&candidate.trim()!==comment.trim();
  const original=translated?'<details data-wwk-original><summary>'+(nl?'Vertaald · Toon origineel':'Translated · Show original')+
    '</summary><p dir="auto">'+esc(comment)+'</p></details>':'';
  const stars=Array.from({length:5},(_,i)=>'<svg aria-hidden="true" viewBox="0 0 24 24" width="17" height="17"><path fill="'+(i<rating?'currentColor':'none')+'" stroke="currentColor" stroke-linejoin="round" stroke-width="1.5" d="m12 2 3.1 6.4 7 1-5.1 5 1.2 7-6.2-3.3-6.2 3.3 1.2-7-5.1-5 7-1z"/></svg>').join('');
  const display=stamp.toLocaleDateString(locale,{day:'numeric',month:'short',year:'numeric',timeZone:'UTC'});
  return '<div data-wwk-review role="listitem"><div class="wwk58-meta"><span class="wwk58-stars" role="img" aria-label="'+rating+
    (nl?' van 5 sterren':' out of 5 stars')+'">'+stars+'</span><time datetime="'+date+'">'+esc(display)+'</time></div>'+
    '<div class="wwk58-text"><p dir="auto">'+esc(translated?candidate:comment)+'</p>'+original+'</div></div>';
 }
 function hydrate(root,data,lang){
  const hosts=root.matches?.('[data-wwk]')?[root]:root.querySelectorAll('[data-wwk]');
  const nl=lang==='nl',locale=nl?'nl-NL':'en-GB';
  const {score,count,reviews}=data||{};
  for(const host of hosts){
   const total=host.querySelector('.wwk58-total'),items=host.querySelector('.wwk58-items');
   if(!total||!items)continue;
   total.replaceChildren();items.replaceChildren();items.hidden=true;
   if(!Number.isFinite(score)||score<=0||score>10||!Number.isSafeInteger(count)||count<=0)continue;
   const average=(nl?score:score/2).toLocaleString(locale,{minimumFractionDigits:1,maximumFractionDigits:1});
   const label=nl?(count===1?'beoordeling':'beoordelingen'):(count===1?'review':'reviews');
   total.innerHTML='<span class="wwk58-average"><strong data-wwk-score>'+esc(average)+'</strong> / '+(nl?'10':'5')+'</span>'+
     '<span class="wwk58-counts"><b>'+(nl?'Winkelscore':'Shop rating')+'</b><span data-wwk-count>'+esc(count.toLocaleString(locale))+' '+label+'</span></span>';
   if(host.dataset.view==='score'||!Array.isArray(reviews))continue;
   const limit=Number(host.dataset.limit);
   if(!Number.isInteger(limit)||limit<1||limit>6)continue;
   const cards=[];
   for(const review of reviews){
    const html=reviewCard(review,nl?'nl':'en',locale);
    if(html)cards.push(html);
    if(cards.length>=limit)break;
   }
   if(cards.length){items.innerHTML=cards.join('');items.hidden=false}
  }
 }
 function hydrateProduct(root,host,data,lang){
  const {score,count,reviews}=data||{};
  if(!Number.isFinite(score)||score<1||score>5||!Number.isSafeInteger(count)||count<=0||!Array.isArray(reviews))return;
  const nl=lang==='nl',locale=nl?'nl-NL':'en-GB';
  const heading=nl?'Productbeoordelingen':'Product reviews';
  const amount=count.toLocaleString(locale)+' '+(nl?(count===1?'beoordeling':'beoordelingen'):(count===1?'review':'reviews'));
  const average=score.toLocaleString(locale,{minimumFractionDigits:1,maximumFractionDigits:1});
  const cards=reviews.slice(0,Math.min(6,count)).map(r=>reviewCard(r,lang,locale)).join('');
  host.innerHTML='<div class="fv59-wwk" data-wwk-product data-view="list"><div class="wwk58-head">'+
   '<div class="wwk58-label"><h2 tabindex="-1">'+heading+'</h2><span>'+(nl?'Via WebwinkelKeur':'Via WebwinkelKeur · ValuedShops')+'</span></div>'+
   '<div class="wwk58-total"><span class="wwk58-average"><strong data-product-score>'+esc(average)+'</strong> / 5</span>'+
   '<span class="wwk58-counts"><b data-product-count>'+esc(amount)+'</b></span></div></div>'+
   (cards?'<div class="wwk58-items" role="list">'+cards+'</div>':'')+'</div>';
  host.closest('section').hidden=false;
  const jump=document.createElement('button');
  jump.type='button';jump.className='fv59-rating-link';
  jump.innerHTML='<span aria-hidden="true">★</span> '+esc(average)+' / 5 <u>'+esc(amount)+'</u>';
  jump.setAttribute('aria-label',heading+' · '+average+' / 5 · '+amount);
  jump.addEventListener('click',()=>{
   const title=host.querySelector('h2');
   title.focus({preventScroll:true});title.scrollIntoView({block:'center'});
  });
  root.querySelector('h1')?.after(jump);
 }
 window.FVReviews59=Object.freeze({hydrate,hydrateProduct});
 function block(b,env){
  const {library,lang,asset}=env,nl=lang==='nl',photo=(src,alt)=>src?'<img loading="lazy" decoding="async" src="'+esc(asset(src))+'" alt="'+esc(alt)+'">':'';
  const picture=()=>photo(library.images[b.image]?.src,b.alt);
  const rich=()=>'<div class="fv59-copy">'+node(b.doc,env)+'</div>';
  const heading=v=>'<h2>'+esc(v)+'</h2>';
  const copy=v=>'<p class="fv59-plain">'+esc(v)+'</p>';
  const cta=item=>item.label?block({...item,type:'button'},env):'';
  const theme=' fv59-'+esc(b.tone);
  switch(b.type){
   case 'title':return '<h1>'+esc(env.title)+'</h1>';
   case 'webwinkelkeur':return reviewsBlock(b,env);
   case 'native':return env.edit&&env.nativePreview?env.nativePreview(b):'<div data-native="'+esc(b.key)+'"></div>';
   case 'table':return table(b,env);
   case 'heading':return heading(b.heading);
   case 'hero':return '<div class="fv59-hero'+theme+'"><div>'+heading(b.heading)+copy(b.text)+cta(b)+'</div>'+picture()+'</div>';
   case 'banner':return '<div class="fv59-banner'+theme+'"><div>'+heading(b.heading)+copy(b.text)+'</div>'+cta(b)+'</div>';
   case 'split':return '<div class="fv59-split fv59-'+esc(b.side)+'">'+picture()+'<div>'+heading(b.heading)+rich()+'</div></div>';
   case 'note':return '<div class="fv59-note'+theme+'">'+heading(b.heading)+copy(b.text)+'</div>';
   case 'columns':return '<div class="fv59-columns"><div>'+heading(b.heading)+copy(b.text)+'</div><div>'+heading(b.second)+copy(b.body)+'</div></div>';
   case 'cards':return heading(b.heading)+'<div class="fv59-cards">'+b.items.map(v=>'<div><h3>'+esc(v.heading)+'</h3>'+copy(v.text)+cta(v)+'</div>').join('')+'</div>';
   case 'gallery':return '<div class="fv59-gallery">'+b.items.map(v=>block({...v,type:'image'},env)).join('')+'</div>';
   case 'products':return heading(b.heading)+'<div class="fv59-products">'+b.items.map(v=>block({...v,type:'product'},env)).join('')+'</div>';
   case 'faq':return heading(b.heading)+b.items.map(v=>'<details class="fv59-question"><summary>'+esc(v.heading)+'</summary>'+copy(v.text)+'</details>').join('');
   case 'divider':return '<div class="fv59-divider fv59-'+esc(b.space)+'" role="separator"></div>';
   case 'image':return '<figure>'+picture()+(b.caption?'<figcaption>'+esc(b.caption)+'</figcaption>':'')+'</figure>';
   case 'profile':return '<div class="fv59-profile">'+picture()+'<div><h2>'+esc(b.heading)+'</h2>'+rich()+'</div></div>';
   case 'text':return rich();
   case 'quote':return '<blockquote>'+esc(b.text)+'</blockquote>';
   case 'button':return '<a class="fv59-cta" href="'+href(env,b.href)+'">'+esc(b.label)+' <span aria-hidden="true">→</span></a>';
   case 'product':{
    const p=library.products[b.group];
    if(!p||p.review||!Number.isSafeInteger(p.cents))return '';
    const price=new Intl.NumberFormat(nl?'nl-NL':'en-IE',{style:'currency',currency:'EUR'}).format(p.cents/100);
    const stock=env.flags?.[b.group]===true?(nl?'Op voorraad':'In stock'):env.flags?.[b.group]===false?(nl?'Tijdelijk uitverkocht':'Out of stock'):env.edit?'Beschikbaarheid via de winkel':'';
    return '<div class="fv59-product">'+photo(p.pic,p.name[lang])+'<div><h3>'+esc(p.name[lang])+'</h3><div class="fv59-price">'+esc(price)+' <small>'+esc(stock)+'</small></div><a class="fv59-cta" href="'+href(env,p.paths[lang])+'">'+(nl?'Bekijk product':'View product')+' <span aria-hidden="true">→</span></a></div></div>'
   }
   default:return ''
  }
 }
 function render(page,env){
  const context={...env,title:page.title};
  const blocks=page.blocks.map(b=>'<section class="fv59-block fv59-'+esc(b.type)+'-block" data-bid="'+esc(b.id)+'">'+block(b,context)+'</section>').join('');
  return '<article class="fv59-page" lang="'+esc(env.lang)+'">'+blocks+'</article>'
 }
 window.FVBlocks=Object.freeze({esc,block,render,node});
})();
