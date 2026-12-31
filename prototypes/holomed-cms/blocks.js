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
   return '<div class="fv57-grid" role="region" aria-label="'+(env.lang==='nl'?'Tabel':'Table')+'" tabindex="0"><table>'+head+
     '<tbody>'+b.rows.slice(b.header?1:0).map(row=>rowMarkup(row)).join('')+'</tbody></table></div>'
 }
 function block(b,env){
  const {library,lang,asset}=env,nl=lang==='nl',photo=(src,alt)=>src?'<img loading="lazy" decoding="async" src="'+esc(asset(src))+'" alt="'+esc(alt)+'">':'';
  const picture=()=>photo(library.images[b.image]?.src,b.alt);
  const rich=()=>'<div class="fv57-copy">'+node(b.doc,env)+'</div>';
  const heading=v=>'<h2>'+esc(v)+'</h2>';
  const copy=v=>'<p class="fv57-plain">'+esc(v)+'</p>';
  const cta=item=>item.label?block({...item,type:'button'},env):'';
  const theme=' fv57-'+esc(b.tone);
  switch(b.type){
   case 'title':return '<h1>'+esc(env.title)+'</h1>';
   case 'native':return env.edit&&env.nativePreview?env.nativePreview(b):'<div data-native="'+esc(b.key)+'"></div>';
   case 'table':return table(b,env);
   case 'heading':return heading(b.heading);
   case 'hero':return '<div class="fv57-hero'+theme+'"><div>'+heading(b.heading)+copy(b.text)+cta(b)+'</div>'+picture()+'</div>';
   case 'banner':return '<div class="fv57-banner'+theme+'"><div>'+heading(b.heading)+copy(b.text)+'</div>'+cta(b)+'</div>';
   case 'split':return '<div class="fv57-split fv57-'+esc(b.side)+'">'+picture()+'<div>'+heading(b.heading)+rich()+'</div></div>';
   case 'note':return '<div class="fv57-note'+theme+'">'+heading(b.heading)+copy(b.text)+'</div>';
   case 'columns':return '<div class="fv57-columns"><div>'+heading(b.heading)+copy(b.text)+'</div><div>'+heading(b.second)+copy(b.body)+'</div></div>';
   case 'cards':return heading(b.heading)+'<div class="fv57-cards">'+b.items.map(v=>'<div><h3>'+esc(v.heading)+'</h3>'+copy(v.text)+cta(v)+'</div>').join('')+'</div>';
   case 'gallery':return '<div class="fv57-gallery">'+b.items.map(v=>block({...v,type:'image'},env)).join('')+'</div>';
   case 'products':return heading(b.heading)+'<div class="fv57-products">'+b.items.map(v=>block({...v,type:'product'},env)).join('')+'</div>';
   case 'faq':return heading(b.heading)+b.items.map(v=>'<details class="fv57-question"><summary>'+esc(v.heading)+'</summary>'+copy(v.text)+'</details>').join('');
   case 'divider':return '<div class="fv57-divider fv57-'+esc(b.space)+'" role="separator"></div>';
   case 'image':return '<figure>'+picture()+(b.caption?'<figcaption>'+esc(b.caption)+'</figcaption>':'')+'</figure>';
   case 'profile':return '<div class="fv57-profile">'+picture()+'<div><h2>'+esc(b.heading)+'</h2>'+rich()+'</div></div>';
   case 'text':return rich();
   case 'quote':return '<blockquote>'+esc(b.text)+'</blockquote>';
   case 'button':return '<a class="fv57-cta" href="'+href(env,b.href)+'">'+esc(b.label)+' <span aria-hidden="true">→</span></a>';
   case 'product':{
    const p=library.products[b.group];
    if(!p||p.review||!Number.isSafeInteger(p.cents))return '';
    const price=new Intl.NumberFormat(nl?'nl-NL':'en-IE',{style:'currency',currency:'EUR'}).format(p.cents/100);
    const stock=env.flags?.[b.group]===true?(nl?'Op voorraad':'In stock'):env.flags?.[b.group]===false?(nl?'Tijdelijk uitverkocht':'Out of stock'):env.edit?'Beschikbaarheid via de winkel':'';
    return '<div class="fv57-product">'+photo(p.pic,p.name[lang])+'<div><h3>'+esc(p.name[lang])+'</h3><div class="fv57-price">'+esc(price)+' <small>'+esc(stock)+'</small></div><a class="fv57-cta" href="'+href(env,p.paths[lang])+'">'+(nl?'Bekijk product':'View product')+' <span aria-hidden="true">→</span></a></div></div>'
   }
   default:return ''
  }
 }
 function render(page,env){
  const context={...env,title:page.title};
  const blocks=page.blocks.map(b=>'<section class="fv57-block fv57-'+esc(b.type)+'-block" data-bid="'+esc(b.id)+'">'+block(b,context)+'</section>').join('');
  return '<article class="fv57-page" lang="'+esc(env.lang)+'">'+blocks+'</article>'
 }
 window.FVBlocks=Object.freeze({esc,block,render,node});
})();
