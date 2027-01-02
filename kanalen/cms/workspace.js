'use strict';
window.HMCms=(()=>{
 const {esc,render}=FVBlocks;
 const id=document.querySelector('meta[name=website]').content;
 const csrf=document.querySelector('meta[name=csrf]').content;
 const back='../../?kanalen=websites&website='+encodeURIComponent(id);
 const url=(extra={})=>'index.php?'+new URLSearchParams({...extra,website:id});
 const asset=src=>{
   const match=/^\/v6-0\/picture\.php\?id=(upload-[0-9a-f]{24})$/.exec(src||'');
   if (!match) throw Error('Onbekende afbeelding in dit kanaal.');
   return 'picture.php?'+new URLSearchParams({website:id,id:match[1]});
 };
 const call=async request=>{
    const r=await fetch('api.php',{method:'POST',credentials:'same-origin',cache:'no-store',redirect:'error',
      headers:{'Content-Type':'application/json','X-Holomed-CSRF':csrf},body:JSON.stringify({website:id,request})});
    const result=await r.json().catch(()=>{throw Error(r.status===413?'Gebruik een kleiner bestand.':'Open de pagina opnieuw.')});
    if(!r.ok)throw Error(result.error||'Open de editor opnieuw.');
    return result;
 };
 function prepareCreate(lang){
   const dialog=document.querySelector('#createPage'),form=dialog.querySelector('form');
   const submit=form.querySelector('button[type=submit]'),err=form.querySelector('#pageError');
   const slug=t=>t.trim().toLowerCase().normalize('NFD').replace(/\p{M}/gu,'').replace(/[^a-z0-9]+/g,'-').slice(0,100).replace(/^-+|-+$/g,'');
   const edited={};
   for(const l of ['nl','en']){
     const field=form.elements.namedItem(l),path=form.elements.namedItem(l+'Slug');
     field.oninput=()=>{if(!edited[l])path.value=slug(field.value)};
     path.oninput=()=>{edited[l]=!!path.value};
   }
   document.querySelector('#newPage').onclick=()=>{err.textContent='';dialog.showModal();form.elements.namedItem('nl').focus()};
   document.querySelector('#cancelPage').onclick=()=>dialog.close();
   form.onsubmit=async e=>{
     e.preventDefault();if(submit.disabled)return;
     const values=Object.fromEntries(new FormData(form));
     submit.disabled=true;err.textContent='';
     try{
       const result=await call({op:'create',...values});
       location.assign(url({pagina:result.id,taal:lang}));
     }catch(fail){err.textContent=fail.message;submit.disabled=false}
   };
   document.querySelector('#sitePreview').href=url({voorbeeld:lang==='nl'?'/nl/':'/'});
 }
 function preview(data){
   const {page,layout,paths,lang,library}=data;
   const {header:h,menu:m,footer:f}=layout;
   const next=lang==='nl'?'en':'nl';
   const out=document.createElement('main');
   out.id='hmPreview';
   const local=path=>esc(url({voorbeeld:path}));
   const a=(path,label)=>path&&library.paths[path]?'<a href="'+local(path)+'">'+esc(label)+'</a>':'<span>'+esc(label)+'</span>';
   const main=lang==='nl'?'/nl/':'/';
   const logo=b=>b.logo?'<a href="'+local(main)+'"><img alt="'+esc(b.alt)+'" src="'+esc(asset(library.images[b.logo].src))+'"></a>':a(main,b.alt);
   const links=items=>items.map(x=>!x.children.length?a(x.path,x.label):
      '<details><summary>'+esc(x.label)+'</summary>'+ (x.path?a(x.path,x.label):'')+links(x.children)+'</details>').join('');
   document.title=page.seoTitle+' · Besloten voorbeeld';
   const edit=esc(url({pagina:data.id,taal:lang}));
   const pageHtml=render(page,{lang,library,asset,edit:true,base:'index.php?website='+encodeURIComponent(id)+'&voorbeeld='});
   out.innerHTML='<div class="privateBar"><b>'+esc(id)+' · Besloten voorbeeld · v'+(data.revision+1)+'</b>'+
     '<a href="'+esc(url({taal:lang}))+'">Alle pagina’s</a><a href="'+edit+'">Pagina bewerken →</a></div>'+
     '<div lang="'+lang+'"><header>'+(h.notice?'<div class="announce">'+a(h.noticePath,h.notice)+'</div>':'')+
     '<div class="logoRow">'+logo(h)+'<nav>'+links(h.top)+a(paths[next],next==='nl'?'Nederlands':'English')+'</nav></div>'+
     '<nav class="fullNav">'+links(m.desktop)+'</nav><details class="phoneNav"><summary>Menu</summary>'+links(m.mobile)+'</details></header>'+
     '<div class="hmPage">'+pageHtml+'</div>'+
     '<footer><div class="cols"><div>'+logo(f)+'</div><div><b>'+esc(f.infoTitle)+'</b>'+links(f.info)+'</div>'+
     '<div><b>'+esc(f.serviceTitle)+'</b>'+links(f.service)+'</div><div>'+links(f.social)+'</div></div>'+
     (f.showNewsletter?'<p><b>'+esc(f.newsletter)+'</b> '+esc(f.intro)+'</p>':'')+
     '<div class="legal">'+esc(f.copyright)+links(f.legal)+esc(f.rights)+'</div></footer></div>';
   for(const anchor of out.querySelectorAll('.hmPage a')){
     const t=new URL(anchor.href),path=t.searchParams.get('voorbeeld');
     if(t.origin!==location.origin||!library.paths[path])anchor.removeAttribute('href');
     else anchor.href=url({voorbeeld:path});
   }
   for(const placeholder of out.querySelectorAll('[data-wwk-preview] p')){
     placeholder.textContent=lang==='nl'?'Deze website heeft nog geen eigen koppeling.':'This website has no review connection yet.';
   }
   document.body.replaceChildren(out);
 }
 return Object.freeze({id,back,url,asset,call,preview,prepareCreate});
})();
