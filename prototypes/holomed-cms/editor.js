'use strict';
(()=>{
 const $=s=>document.querySelector(s),all=s=>[...document.querySelectorAll(s)];
 const {esc,render,block}=window.FVBlocks;
 const store=$('meta[name=store]').content,origin=new URL(store).origin;
 const path={nl:'/nl/over-ons/',en:'/about-us/'},display={nl:'Over ons',en:'About us'};
 const names={text:'Tekst',image:'Afbeelding',profile:'Profiel',quote:'Citaat',button:'Knop',product:'Product'};
 const help={text:'Kop, alinea of lijst',image:'Uit de beeldbank',profile:'Portret en verhaal',quote:'Uitgelichte tekst',button:'Link naar een pagina',product:'Uit het assortiment'};
 const glyphs={
  wide:'M2 4h20v13H2zM12 17v4M8 21h8',phone:'M6 4Q6 2 8 2H16Q18 2 18 4V20Q18 22 16 22H8Q6 22 6 20zM11 19h2',
  text:'M4 8V5H20V8M12 5V20M8 20H16',image:'M3 4H21V20H3zM3 16L9 10L14 15L17 12L21 16M14 8a1 1 0 1 0 2 0a1 1 0 0 0-2 0',
  profile:'M16 8a4 4 0 1 1-8 0a4 4 0 1 1 8 0M5 21a7 6 0 0 1 14 0',
  quote:'M10 6q-6 2-6 9v3h6v-6H6M20 6q-6 2-6 9v3h6v-6h-4',button:'M3 6H21V17H3zM7 11h10M14 9l3 2-3 2',
  product:'M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10M8 5l9 4',
  page:'M5 3h10l4 4v14H5zM14 3v5h5M9 12h6M9 16h6',
  plus:'M4 12h16M12 4v16',up:'M5 14l7-7 7 7',down:'M5 9l7 7 7-7',copy:'M5 16H3V3h13v2M8 8h13V21H8z',
  remove:'M3 6h18M6 6l1 15h10l1-15M9 6V3h6v3M10 10v7m4-7v7',
  preview:'M2 12Q12 -3 22 12Q12 27 2 12M15 12a3 3 0 1 1-6 0a3 3 0 1 1 6 0'
 };
 const icon=k=>'<svg width="18" height="18" aria-hidden="true" viewBox="0 0 24 24"><path d="'+glyphs[k]+'"/></svg>';
 const btn=(k,label,cls='',off=false)=>'<button data-action="'+k+'" class="'+cls+'" '+(off?'disabled':'')+'>'+label+'</button>';
 const tool=(key,label,off=false)=>'<button title="'+label+'" aria-label="'+label+'" data-action="'+key+'" '+(off?'disabled':'')+'>'+icon(key)+'</button>';
 let state,library,pages,lang='nl',sel=null,dirty=false,preview=false,size='wide',busy=false,rich=null,drag=null;
 const page=()=>pages[lang],list=()=>page().blocks,selected=()=>list().find(b=>b.id===sel),asset=src=>origin+src;
 const env=()=>({lang,asset,library,base:store,edit:true});
 const unique=()=>crypto.randomUUID().slice(0,16);
 const label=b=>b.heading||b.label||b.text||library.products[b.group]?.name[lang]||library.images[b.image]?.label[lang]||b.doc?.content?.[0]?.content?.[0]?.text||names[b.type];
 const dlg=$('#dialog');
 const notify=(t='',bad=false)=>{
   const el=$('#feedback');el.textContent=t;el.classList.toggle('bad',bad);
   clearTimeout(notify.timeout);
   if(!bad)notify.timeout=setTimeout(()=>{el.textContent=''},3700)
 };
 function refresh(){
  $('#state').textContent=busy?'Bezig…':dirty?'Niet opgeslagen':state.draft?'Concept bewaard':'Proefversie '+(state.revision+1);
  $('#state').className=dirty?'pending':state.draft?'saved':'';
  $('[data-action=save]').disabled=!dirty||busy;
  $('[data-action=publish]').disabled=dirty||!state.draft||busy;
 }
 function changed(){dirty=true;refresh();notify()}
 async function rpc(op){
  if(busy)return;
  busy=true;$('#studio').inert=true;
  if(state)refresh();
  try{
   const payload={op};
   if(op!=='read')payload.version=state.version;
   if(op==='save')payload.pages=pages;
   const res=await fetch('cms.php',{method:'POST',credentials:'same-origin',cache:'no-store',redirect:'error',
    headers:{'Content-Type':'application/json','X-Holomed-CSRF':$('meta[name=csrf]').content},body:JSON.stringify(payload)});
   const data=await res.json();
   if(!res.ok)throw Error(data.error||'Open de editor opnieuw.');
   state=data.state;
   if(data.library)library=data.library;
   pages=structuredClone(state.draft??state.active);
   dirty=false;
   if(!sel||(!selected()&&sel!=='page'))sel=list()[0].id;
   draw();
   notify(({read:'',save:'Concept bewaard. De testwinkel is nog ongewijzigd.',publish:'Vrijgegeven in 5.4. Herlaad de pagina in de testwinkel.',discard:'Concept verwijderd.',undo:'Vorige publicatie hersteld. Herlaad de testwinkel.'})[op]);
  }catch(e){notify(e.message||'Laad de editor opnieuw.',true)}
  finally{busy=false;$('#studio').inert=false;if(state)refresh()}
 }
 function outline(){
  $('#outline').innerHTML='<div class="box-title">Paginaopbouw <span>'+list().length+'</span></div>'+
   btn('insert',icon('plus')+'Blok toevoegen','add')+
   '<div class="parts"><button class="part" data-id="page" aria-pressed="'+(sel==='page')+'">'+icon('page')+'<span><b>Pagina & SEO</b><small>'+esc(page().title)+'</small></span></button>'+
   list().map(b=>'<button class="part" data-id="'+b.id+'" draggable="true" aria-pressed="'+(sel===b.id)+'">'+icon(b.type)+'<span><b>'+names[b.type]+'</b><small>'+esc(label(b))+'</small></span><i aria-hidden="true">⠿</i></button>').join('')+
   '</div><div class="bottom"><a href="./">← Assortiment & verzending</a><small>Alleen FinalVit · proef 5.4</small></div>';
 }
 const field=(k,title,val,limit,lines=0)=>'<label>'+title+(lines?'<textarea rows="'+lines+'" data-field="'+k+'" maxlength="'+limit+'">'+esc(val)+'</textarea>':'<input data-field="'+k+'" maxlength="'+limit+'" value="'+esc(val)+'">')+'</label>';
 function inspector(){
  const b=selected(),p=page();
  let s='';
  if(!b){
   s='<div class="box-title">Pagina & SEO</div>'+field('title','Paginakop (H1)',p.title,140,2)+field('seoTitle','SEO-titel',p.seoTitle,120,2)+field('description','Metaomschrijving',p.description,320,5)+
   '<div class="hint">Vast adres · '+esc(path[lang])+'</div><p>Beide talen verwijzen naar elkaar. De testwinkel blijft uitgesloten van indexering.</p><div class="snippet"><small>FinalVit · '+esc(path[lang])+'</small><b></b><span></span></div>';
  }else{
   const i=list().indexOf(b);
   s='<div class="box-title">'+names[b.type]+' <span>'+(i+1)+' / '+list().length+'</span></div>'+
    '<div class="moves">'+tool('up','Omhoog',i===0)+tool('down','Omlaag',i===list().length-1)+tool('copy','Dupliceren',list().length>=36)+tool('remove','Verwijderen',list().length===1)+'</div>';
   if(b.type==='text')s+='<p>Klik in de tekst op de pagina. Selecteer een woord en kies de opmaak boven het blok.</p>'+btn('focus','Tekst bewerken','full');
   if(b.type==='profile')s+=field('heading','Naam of kop',b.heading,120,2)+btn('focus','Tekst bewerken','full');
   if('image' in b){
    s+='<div class="thumb"><img src="'+esc(asset(library.images[b.image].src))+'" alt=""></div>'+btn('media','Afbeelding kiezen','full')+field('alt','Alternatieve tekst',b.alt,220,3);
    if('caption' in b)s+=field('caption','Bijschrift',b.caption,240,2);
   }
   if(b.type==='button')s+=field('label','Knoptekst',b.label,80)+field('href','Intern adres',b.href,240)+
     '<p>Gebruik het pad van de pagina, bijvoorbeeld '+(lang==='nl'?'/nl/producten/':'/shop/')+'.</p>';
   if(b.type==='quote')s+=field('text','Citaat',b.text,500,6);
   if(b.type==='product'){
    const a=library.products[b.group];
    s+='<p><b>'+esc(a.name[lang])+'</b></p><small>'+esc(a.sku||b.group)+'</small>'+btn('selectProduct','Artikel kiezen','full')+
     '<p>Prijs en beschikbaarheid komen uit het assortiment bij het openen van de winkel.</p>';
   }
   s+='<div class="rule"></div>'+btn('insert',icon('plus')+'Blok hieronder','full');
  }
  $('#properties').innerHTML=s+'<div class="hint">'+(lang==='nl'?'Nederlands':'Engels')+' · '+esc(path[lang])+'</div>';
  snippet()
 }
 function snippet(){
  if(!$('.snippet'))return;
  $('.snippet b').textContent=page().seoTitle;
  $('.snippet span').textContent=page().description;
 }
 function deactivate(){if(rich){rich.destroy();rich=null}}
 function mount(){
  const b=selected();
  if(preview||!b)return;
  const section=$('[data-bid="'+b.id+'"]');
  section.classList.add('current');
  if(b.doc){
    const mount=section.querySelector('.fv54-copy');
    mount.replaceChildren();
    rich=HoloRich.create(mount,b.doc,doc=>{
     b.doc=doc;changed();const n=$('.part[data-id="'+sel+'"] small');if(n)n.textContent=label(b)
    });
  }
 }
 function closeSide(){document.body.removeAttribute('data-side')}
 function draw(scroll=false){
  deactivate();
  $('#studio').classList.toggle('preview',preview);
  $('#paper').classList.toggle('phone',size==='phone');
  $('#pageName').textContent=display[lang];$('#address').textContent='new.finalvit.com'+path[lang];
  $('#visit').href=store+path[lang];
  for(const el of all('[data-lang]'))el.setAttribute('aria-pressed',el.dataset.lang===lang);
  for(const el of all('[data-size]')){el.innerHTML=icon(el.dataset.size);el.setAttribute('aria-pressed',el.dataset.size===size)}
  $('[data-action=preview]').innerHTML=preview?'← Bewerken':icon('preview')+'Voorbeeld';
  $('#content').innerHTML=render(page(),env());
  outline();inspector();mount();refresh();
  if(scroll){
    const el=sel==='page'?$('.fv54-page h1'):$('[data-bid="'+sel+'"]');
    if(el){const viewport=$('#canvas');viewport.scrollTop+=el.getBoundingClientRect().top-viewport.getBoundingClientRect().top-42}
    const part=$('.part[aria-pressed=true]');if(part)part.scrollIntoView({block:'nearest'});
  }
 }
 function select(id,scroll=true){
  if(preview)return;
  sel=id;closeSide();draw(scroll);
  if(matchMedia('(max-width:970px)').matches&&(!selected()?.doc||id==='page'))document.body.dataset.side='settings';
 }
 function reorder(from,to){
  if(from<0||to<0||from>=list().length||to>=list().length||from===to)return;
  const [b]=list().splice(from,1);list().splice(to,0,b);changed();select(b.id)
 }
 function add(b){
  if(list().length>=36){notify('Je kunt maximaal 36 blokken gebruiken.',true);return}
  const i=sel==='page'?0:list().indexOf(selected())+1;
  b.id=unique();list().splice(i,0,b);changed();select(b.id);
  if(b.doc)rich?.focus()
 }
 let nextAction=null;
 function modal(title,body,wide=false){
  if(dlg.open)dlg.close();
  dlg.className=wide?'wide':'';
  dlg.innerHTML='<div class="row"><h2 id="modalHeading">'+esc(title)+'</h2>'+btn('close','×','close')+'</div>'+body;
  dlg.showModal()
 }
 function confirm(title,body,action){
  nextAction=action;
  modal(title,'<p>'+esc(body)+'</p><div class="confirm">'+btn('close','Annuleren')+btn('yes',esc(title),'primary')+'</div>')
 }
 function media(op){
  modal('Kies een afbeelding','<div class="media">'+Object.entries(library.images).map(([id,v])=>'<button data-img="'+esc(id)+'" data-mode="'+op+'"><img src="'+esc(asset(v.src))+'" alt=""><span>'+esc(v.label[lang])+'</span></button>').join('')+'</div>',true)
 }
 function products(op){
  modal('Artikel uit Holomed','<input type="search" id="find" placeholder="Zoek op naam, SKU of nummer" aria-label="Artikel zoeken"><div id="results"></div>',true);
  const search=()=>{
   const q=$('#find').value.toLowerCase().trim();
   const matches=Object.entries(library.products).filter(([id,p])=>[id,p.sku,p.name.nl,p.name.en].join(' ').toLowerCase().includes(q));
   $('#results').innerHTML=matches.map(([id,p])=>'<button data-product="'+esc(id)+'" data-mode="'+op+'" '+(p.review?'disabled':'')+'>'+
    (p.pic?'<img loading="lazy" src="'+esc(asset(p.pic))+'" alt="">':icon('product'))+'<span><b>'+esc(p.name[lang])+'</b><small>'+esc(p.sku)+' · '+esc(id)+'</small></span><span>'+(p.review?'In controle':esc(new Intl.NumberFormat('nl-NL',{style:'currency',currency:'EUR'}).format(p.cents/100)))+'</span></button>').join('')||'<p>Geen artikel gevonden.</p>';
  };
  $('#find').oninput=search;search();$('#find').focus()
 }
 function insert(type){
  dlg.close();
  const nl=lang==='nl',doc={type:'doc',content:[{type:'paragraph'}]};
  if(type==='image'||type==='profile')return media(type);
  if(type==='product')return products('product');
  const data={text:{doc},button:{href:nl?'/nl/producten/':'/shop/',label:nl?'Bekijk alle producten':'View all products'},quote:{text:''}};
  add({type,...data[type]})
 }
 const delta=()=>{
  const result=[];
  for(const l of ['nl','en']){
   const now=pages[l],was=state.active[l];
   if(JSON.stringify(now)===JSON.stringify(was))continue;
   const prior=new Map(was.blocks.map(b=>[b.id,b])),ids=new Set(now.blocks.map(b=>b.id));
   let meta=['title','seoTitle','description'].filter(k=>now[k]!==was[k]).length;
   const added=now.blocks.filter(b=>!prior.has(b.id)).length,removed=was.blocks.filter(b=>!ids.has(b.id)).length;
   const edited=now.blocks.filter(b=>prior.has(b.id)&&JSON.stringify(prior.get(b.id))!==JSON.stringify(b)).length;
   const sorted=now.blocks.filter(b=>prior.has(b.id)).map(b=>b.id).join()!==was.blocks.filter(b=>ids.has(b.id)).map(b=>b.id).join();
   result.push(l.toUpperCase()+' · '+[meta?'paginagegevens gewijzigd':'',added?added+' toegevoegd':'',removed?removed+' verwijderd':'',edited?edited+' bewerkt':'',sorted?'volgorde gewijzigd':''].filter(Boolean).join(', '))
  }
  return result.join(' / ')||'Geen inhoudelijk verschil'
 };
 function versions(){
  const titles={save:'Concept bewaard',publish:'Vrijgegeven',discard:'Concept verwijderd',undo:'Hersteld'};
  modal('Versies','<p>Testwinkel · versie '+(state.revision+1)+'</p><p>'+esc(delta())+'</p>'+
   (dirty?btn('reset','Lokale wijzigingen terugdraaien'):state.draft?btn('discard','Concept verwijderen'):state.undo?btn('undo','Vorige versie herstellen'):'')+
   '<h3>Geschiedenis</h3>'+(state.history.map(h=>'<div class="event">'+titles[h.action]+'<small>'+new Date(h.time*1000).toLocaleString('nl-NL')+' · versie '+(h.revision+1)+'</small></div>').join('')||'<p>Nog geen wijzigingen.</p>'))
 }
 function action(k){
  if(k==='close')return dlg.close();
  if(k==='yes'){dlg.close();return nextAction?.()}
  if(k==='save')return rpc('save');
  if(k==='publish')return confirm('Vrijgeven in 5.4',delta()+'. De Nederlandse en Engelse pagina worden tegelijk bijgewerkt. Dit geldt alleen voor de proefwinkel.',()=>rpc('publish'));
  if(k==='discard')return confirm('Concept verwijderen','Het opgeslagen concept voor beide talen vervalt. De proefwinkel blijft zoals deze is.',()=>rpc('discard'));
  if(k==='undo')return confirm('Vorige versie herstellen','Beide talen gaan terug naar de vorige publicatie in de proefwinkel.',()=>rpc('undo'));
  if(k==='reset')return confirm('Lokale wijzigingen terugdraaien','De laatste opgeslagen tekst voor beide talen keert terug.',()=>{pages=structuredClone(state.draft??state.active);dirty=false;sel=list()[0].id;draw(true)});
  if(k==='history')return versions();
  if(k==='settings'||k==='outline'){
    document.body.dataset.side===k?closeSide():document.body.dataset.side=k;return
  }
  if(k==='preview'){closeSide();preview=!preview;draw();$('#canvas').scrollTop=0;return}
  if(k==='insert')return modal('Blok toevoegen','<div class="types">'+Object.entries(names).map(([k,t])=>'<button data-type="'+k+'">'+icon(k)+'<span><b>'+t+'</b><small>'+help[k]+'</small></span></button>').join('')+'</div>',true);
  if(k==='focus'){closeSide();rich?.focus();return}
  if(k==='media')return media('replace');
  if(k==='selectProduct')return products('replace');
  const i=list().indexOf(selected());
  if(k==='up'||k==='down')reorder(i,i+(k==='up'?-1:1));
  if(k==='copy')add(structuredClone(selected()));
  if(k==='remove')confirm('Blok verwijderen','Dit blok wordt uit de '+(lang==='nl'?'Nederlandse':'Engelse')+' versie verwijderd.',()=>{
   list().splice(i,1);changed();select(list()[Math.min(i,list().length-1)].id)
  })
 }
 document.addEventListener('click',e=>{
   if(!state||busy)return;
   if(e.target.closest('#content a'))e.preventDefault();
   const hit=e.target.closest('button');
   if(hit){
     const d=hit.dataset;
     if(d.action)return action(d.action);
     if(d.lang){lang=d.lang;closeSide();draw();$('#canvas').scrollTop=0;return}
     if(d.size){size=d.size;$('#paper').classList.toggle('phone',size==='phone');for(const b of all('[data-size]'))b.setAttribute('aria-pressed',b.dataset.size===size);return}
     if(d.id)return select(d.id);
     if(d.type)return insert(d.type);
     if(d.img){
      dlg.close();
      const f={image:d.img,alt:library.images[d.img].label[lang]};
      if(d.mode==='replace'){Object.assign(selected(),f);changed();draw();return}
      return add(d.mode==='image'?{type:'image',...f,caption:''}:{type:'profile',...f,heading:'',doc:{type:'doc',content:[{type:'paragraph'}]}})
     }
     if(d.product){
      dlg.close();if(d.mode!=='replace')return add({type:'product',group:d.product});
      selected().group=d.product;changed();draw();return
     }
   }
   if(e.target.closest('#canvas')){
     if(document.body.dataset.side){closeSide();return}
     const b=e.target.closest('[data-bid]');
     if(b&&b.dataset.bid!==sel)select(b.dataset.bid,false);
     if(e.target.closest('.fv54-page h1'))select('page',false)
   }
 });
 document.addEventListener('input',e=>{
  const k=e.target.dataset.field;if(!k||busy)return;
  const b=selected();
  if(!b){page()[k]=e.target.value;$('.fv54-page h1').textContent=page().title;snippet()}
  else{
   b[k]=e.target.value;
   const el=$('[data-bid="'+sel+'"]');
   if(!b.doc)el.innerHTML=block(b,env());
   else if(k==='heading')el.querySelector('h2').textContent=b.heading;
   else if(k==='alt')el.querySelector('img').alt=b.alt;
  }
  outline();changed()
 });
 document.addEventListener('dragstart',e=>{
   drag=e.target.closest('[draggable=true]')?.dataset.id||null;
   if(drag){e.dataTransfer.effectAllowed='move';e.dataTransfer.setData('text/plain',drag)}
 });
 document.addEventListener('dragover',e=>{
  const target=e.target.closest('[draggable=true]');if(!drag||!target)return;
  e.preventDefault();for(const el of all('.over'))el.classList.remove('over');target.classList.add('over')
 });
 document.addEventListener('drop',e=>{
  const target=e.target.closest('[draggable=true]');
  if(drag&&target){e.preventDefault();reorder(list().findIndex(b=>b.id===drag),list().findIndex(b=>b.id===target.dataset.id))}
 });
 document.addEventListener('dragend',()=>{drag=null;for(const el of all('.over'))el.classList.remove('over')});
 window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue=''}});
 document.addEventListener('keydown',e=>{
  if(e.key==='Escape'&&!dlg.open)closeSide();
  if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='s'){
   e.preventDefault();if(dirty&&!dlg.open)rpc('save')
  }
 });
 rpc('read');
})();
