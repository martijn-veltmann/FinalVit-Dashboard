'use strict';
/* Shared, non-executable rendering of the editor document. No HTML from the
   site record or from the editor is inserted without structural validation. */
(()=>{
 const esc=v=>String(v??'').replace(/[<>"'&]/g,k=>({'<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;','&':'&amp;'}[k]));
 const href=(env,path)=>/^\/(?:[a-z0-9-]+\/)*(?:\?[\w.%=&+-]+)?$/.test(path)?esc(env.base+path):'#';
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
 function block(b,env){
  const {library,lang,asset}=env,nl=lang==='nl',photo=(src,alt)=>src?'<img loading="lazy" decoding="async" src="'+esc(asset(src))+'" alt="'+esc(alt)+'">':'';
  const picture=()=>photo(library.images[b.image]?.src,b.alt);
  const rich=()=>'<div class="fv54-copy">'+node(b.doc,env)+'</div>';
  switch(b.type){
   case 'image':return '<figure>'+picture()+(b.caption?'<figcaption>'+esc(b.caption)+'</figcaption>':'')+'</figure>';
   case 'profile':return '<div class="fv54-profile">'+picture()+'<div><h2>'+esc(b.heading)+'</h2>'+rich()+'</div></div>';
   case 'text':return rich();
   case 'quote':return '<blockquote>'+esc(b.text)+'</blockquote>';
   case 'button':return '<a class="fv54-cta" href="'+href(env,b.href)+'">'+esc(b.label)+' <span aria-hidden="true">→</span></a>';
   case 'product':{
    const p=library.products[b.group];
    if(!p||p.review||!Number.isSafeInteger(p.cents))return '';
    const price=new Intl.NumberFormat(nl?'nl-NL':'en-IE',{style:'currency',currency:'EUR'}).format(p.cents/100);
    const stock=env.flags?.[b.group]===true?(nl?'Op voorraad':'In stock'):env.flags?.[b.group]===false?(nl?'Tijdelijk uitverkocht':'Out of stock'):env.edit?'Beschikbaarheid via de winkel':'';
    return '<div class="fv54-product">'+photo(p.pic,p.name[lang])+'<div><h3>'+esc(p.name[lang])+'</h3><div class="fv54-price">'+esc(price)+' <small>'+esc(stock)+'</small></div><a class="fv54-cta" href="'+href(env,p.paths[lang])+'">'+(nl?'Bekijk product':'View product')+' <span aria-hidden="true">→</span></a></div></div>'
   }
   default:return ''
  }
 }
 function render(page,env){
  const blocks=page.blocks.map(b=>'<section class="fv54-block fv54-'+b.type+'-block" data-bid="'+esc(b.id)+'">'+block(b,env)+'</section>').join('');
  return '<article class="fv54-page" lang="'+esc(env.lang)+'"><h1>'+esc(page.title)+'</h1>'+blocks+'</article>'
 }
 window.FVBlocks=Object.freeze({esc,block,render});
})();
