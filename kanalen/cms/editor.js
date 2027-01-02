'use strict';
window.start60=async (row,initial,asset,call)=>{
 const $=s=>document.querySelector(s),all=s=>[...document.querySelectorAll(s)];
 const {esc,render,block}=window.FVBlocks;
 const store=$('meta[name=store]').content;
 const {paths:path,label:display}=row;
 const max=240;
 const {names}=HoloPalette;
 const glyphs={...HoloPalette.glyphs,
  wide:'M2 4h20v13H2zM12 17v4M8 21h8',phone:'M6 4Q6 2 8 2H16Q18 2 18 4V20Q18 22 16 22H8Q6 22 6 20zM11 19h2',
  text:'M4 8V5H20V8M12 5V20M8 20H16',image:'M3 4H21V20H3zM3 16L9 10L14 15L17 12L21 16M14 8a1 1 0 1 0 2 0a1 1 0 0 0-2 0',
  profile:'M16 8a4 4 0 1 1-8 0a4 4 0 1 1 8 0M5 21a7 6 0 0 1 14 0',
  quote:'M10 6q-6 2-6 9v3h6v-6H6M20 6q-6 2-6 9v3h6v-6h-4',button:'M3 6H21V17H3zM7 11h10M14 9l3 2-3 2',
  product:'M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10M8 5l9 4',
  page:'M5 3h10l4 4v14H5zM14 3v5h5M9 12h6M9 16h6',
  cart:'M2 4H5L8 16H19L22 7H6M9 20a1 1 0 1 1-2 0a1 1 0 1 1 2 0M20 20a1 1 0 1 1-2 0a1 1 0 1 1 2 0',
  checkout:'M2 5H22V19H2zM2 9H22M6 15H11',
  shipping:'M2 6H14V17H8M4 17H2V6M14 9H18L22 13V17H20M14 17H16M8 17a2 2 0 1 0-4 0a2 2 0 1 0 4 0M20 17a2 2 0 1 0-4 0a2 2 0 1 0 4 0',
  form:'M2 5H22V19H2zM2 6L12 14L22 6',
  reviews:'M12 2L15 9L22 10L17 15L18 22L12 18L6 22L7 15L2 10L9 9Z',
  plus:'M4 12h16M12 4v16',up:'M5 14l7-7 7 7',down:'M5 9l7 7 7-7',copy:'M5 16H3V3h13v2M8 8h13V21H8z',
  remove:'M3 6h18M6 6l1 15h10l1-15M9 6V3h6v3M10 10v7m4-7v7',
  preview:'M2 12Q12 -3 22 12Q12 27 2 12M15 12a3 3 0 1 1-6 0a3 3 0 1 1 6 0'
 };
 const icon=k=>'<svg width="18" height="18" aria-hidden="true" viewBox="0 0 24 24"><path d="'+glyphs[k]+'"/></svg>';
 const functions={
  gallery:['gallery','De winkel toont de productfoto’s en de gekozen variant.'],
  product:['product','De winkel vult de prijs, varianten en beschikbaarheid in en toont de bestelknop.'],
  facts:['table','De winkel haalt de samenstelling en de dosering van dit artikel uit het assortiment.'],
  catalog:['products','De winkel toont hier het bijbehorende assortiment met actuele prijzen.'],
  featured:['cards','De winkel vult de geselecteerde producten met foto’s en prijzen in.'],
  posts:['page','De winkel verzamelt hier de bijbehorende artikelen en links.'],
  form:['form','De winkel toont de invoervelden en verwerkt de formulierbediening.'],
  contact:['form','De winkel toont de contactgegevens en links naar de sociale media van de website.'],
  action:['button','De winkel verbindt deze knop met de bijbehorende pagina of het formulier.'],
  shipping:['shipping','De winkel vult de verzendtarieven per land in.'],
  checkout:['checkout','De kassa toont het besteloverzicht en de beschikbare verzend- en betaalopties.'],
  cart:['cart','De winkel toont hier de gekozen artikelen, aantallen en het berekende totaal.'],
  account:['profile','De getoonde accountopties hangen af van de aanmelding van de bezoeker.'],
  service:['native','De winkel toont de beschikbare serviceopties voor deze pagina.'],
  reviews:['reviews','Dit blok toont uitsluitend beoordelingen van dit product bij WebwinkelKeur. Je kunt het blok verplaatsen. Zonder bevestigde score blijft het verborgen.']
 };
 const info=b=>Object.hasOwn(functions,b.key)?functions[b.key]:['native','De winkel vult dit onderdeel automatisch in voor de bezoeker.'];
 const nativePreview=b=>'<div class="native56" lang="nl"><div>'+icon(info(b)[0])+'</div><div><small>Winkelfunctie</small><strong>'+esc(b.label)+'</strong><p>'+info(b)[1]+'</p></div></div>';
 const required=b=>b?.type==='title'||b?.type==='native';
 const btn=(k,label,cls='',off=false)=>'<button data-action="'+k+'" class="'+cls+'" '+(off?'disabled':'')+'>'+label+'</button>';
 const tool=(key,label,off=false)=>'<button title="'+label+'" aria-label="'+label+'" data-action="'+key+'" '+(off?'disabled':'')+'>'+icon(key)+'</button>';
 let state,library,pages,lang=initial,sel=null,dirty=false,preview=false,size='wide',busy=false,rich=null,drag=null;
 const page=()=>pages[lang],list=()=>page().blocks,selected=()=>list().find(b=>b.id===sel);
 function reviewLabel(){
   for(const node of document.querySelectorAll('#content [data-wwk-preview] p')){
     node.textContent=lang==='nl'?'Deze website heeft nog geen eigen koppeling.':'This website has no review connection yet.';
   }
 }
 const env=()=>({lang,asset,library,base:store,edit:true,title:page().title,nativePreview});
 const unique=()=>crypto.randomUUID().slice(0,16);
 const widthOf=rows=>Math.max(1,...rows.map(r=>r.length));
 const label=b=>b.type==='title'?page().title:b.type==='table'?b.rows[0].filter(Boolean).join(' · ')||'Tabel':b.title||b.heading||b.label||b.text||library.products[b.group]?.name[lang]||library.images[b.image]?.label[lang]||b.doc?.content?.[0]?.content?.[0]?.text||names[b.type];
 const dlg=$('#dialog');
 const notify=(t='',bad=false)=>{
   const el=$('#feedback');el.textContent=t;el.classList.toggle('bad',bad);
   clearTimeout(notify.timeout);
   if(!bad)notify.timeout=setTimeout(()=>{el.textContent=''},3700)
 };
 function refresh(){
  $('#state').textContent=busy?'Bezig…':dirty?'Niet opgeslagen':state.draft?'Concept bewaard':'Versie '+(state.revision+1);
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
   const payload={op,id:row.id};
   if(op!=='read')payload.version=state.version;
   if(op==='save')payload.pages=pages;
   const data=await call(payload);
   state=data.state;
   if(data.library)library=data.library;
   pages=structuredClone(state.draft??state.active);
   dirty=false;
   if(!sel||(!selected()&&sel!=='page'))sel=list()[0]?.id||'page';
   draw();
   notify(({read:'',save:'Concept bewaard. Het vrijgegeven voorbeeld is ongewijzigd.',publish:'Intern vrijgegeven. Open de vrijgegeven versie om te controleren.',discard:'Concept verwijderd.',undo:'Vorige versie hersteld. Herlaad het besloten voorbeeld.'})[op]);
  }catch(e){if(!state)throw e;notify(e.message||'Laad de editor opnieuw.',true)}
  finally{busy=false;$('#studio').inert=false;if(state)refresh()}
 }
 function filterBlocks(){
  const q=$('#search56').value.trim().toLocaleLowerCase('nl');
  const tiles=all('.part[draggable=true]');
  let count=0;
  for(const [i,tile] of tiles.entries()){
    const b=list()[i];
    tile.hidden=!!q&&![names[b.type],label(b),b.doc,b.items,b.rows,b.text,b.alt,b.caption,b.body].some(x=>x&&JSON.stringify(x).toLocaleLowerCase('nl').includes(q));
    if(!tile.hidden)count++;
  }
  $('#noBlocks56').hidden=count>0;
  $('#count56').textContent=(q?count+' / ':'')+tiles.length
 }
 function outline(){
  const query=$('#search56')?.value||'',top=$('.parts')?.scrollTop||0;
  $('#outline').innerHTML='<div class="box-title">Paginaopbouw <span id="count56">'+list().length+'</span></div>'+
   btn('insert',icon('plus')+'Blok toevoegen','add',list().length>=max)+
   '<button class="part" data-id="page" aria-pressed="'+(sel==='page')+'">'+icon('page')+'<span><b>Pagina & SEO</b><small>'+esc(page().title)+'</small></span></button>'+
   '<input type="search" id="search56" aria-label="Zoek in blokken" placeholder="Zoek in blokken" value="'+esc(query)+'"><div class="parts"><p id="noBlocks56" hidden>Geen blokken gevonden.</p>'+
   list().map(b=>'<button class="part" data-id="'+esc(b.id)+'" draggable="true" aria-pressed="'+(sel===b.id)+'">'+icon(b.type==='native'?info(b)[0]:b.type)+'<span><b>'+names[b.type]+'</b><small>'+esc(label(b))+'</small></span><i aria-hidden="true">⠿</i></button>').join('')+
   '</div><div class="bottom">'+btn('library','Mediabibliotheek')+'<a href="'+esc(HMCms.back)+'">← Verkoopkanalen</a><small>'+esc(HMCms.id)+'</small></div>';
  $('#search56').oninput=filterBlocks;
  filterBlocks();
  $('.parts').scrollTop=top;
 }
 const field=(k,title,val,limit,lines=0)=>'<label>'+title+(lines?'<textarea rows="'+lines+'" data-field="'+k+'" maxlength="'+limit+'">'+esc(val)+'</textarea>':'<input data-field="'+k+'" maxlength="'+limit+'" value="'+esc(val)+'">')+'</label>';
 const selectField=(k,title,val,choices)=>'<label>'+esc(title)+'<select data-field="'+k+'">'+Object.entries(choices).map(([v,t])=>'<option value="'+v+'" '+(val===v?'selected':'')+'>'+esc(t)+'</option>').join('')+'</select></label>';
 const entryName={cards:'Kaart',faq:'Vraag',gallery:'Afbeelding',products:'Artikel'};
 function inspector(){
  const b=selected(),p=page();
  let s='';
  if(!b){
   s='<div class="box-title">Pagina & SEO</div>'+field('title','Paginakop',p.title,140,2)+field('seoTitle','SEO-titel',p.seoTitle,120,2)+field('description','Metaomschrijving',p.description,320,5)+
   '<div class="hint">Vast adres · '+esc(path[lang])+'</div><p>Beide talen verwijzen naar elkaar. Zoekmachines hebben geen toegang tot dit voorbeeld.</p><div class="snippet"><small>'+esc(HMCms.id)+' · '+esc(path[lang])+'</small><b></b><span></span></div>';
   s+='<p class="partial55">Verplaats de paginatitel in de paginaopbouw. De SEO-titel en de omschrijving gebruik je voor zoekmachines.</p>'+btn('insert','Blok bovenaan toevoegen','full',list().length>=max);
  }else{
   const i=list().indexOf(b);
   s='<div class="box-title">'+names[b.type]+' <span>'+(i+1)+' / '+list().length+'</span></div>'+
    '<div class="moves">'+tool('up','Omhoog',i===0)+tool('down','Omlaag',i===list().length-1)+tool('copy','Dupliceren als los blok',required(b)||list().length>=max)+tool('remove','Verwijderen',required(b))+'</div>';
   if(b.type==='title')s+=field('title','Paginakop',p.title,140,2)+'<p class="partial55">Iedere pagina heeft één hoofdkop. Je kunt deze verplaatsen en ook bewerken via Pagina & SEO.</p>'+btn('seo','Pagina & SEO','full');
   if(b.type==='native')s+='<h3>'+esc(b.label)+'</h3><p>'+info(b)[1]+'</p><p class="partial55">Deze functie hoort bij de pagina. Je kunt het blok verplaatsen. Bekijk de werking in het besloten voorbeeld na vrijgave.</p>';
   if(b.type==='webwinkelkeur'){
     s+=field('title','Kop',b.title,100)+
      selectField('view','Weergave',b.view,{score:'Alleen winkelscore',cards:'Winkelscore en kaarten',list:'Winkelscore en lijst'})+
      '<div id="reviewCount"'+(b.view==='score'?' hidden':'')+'>'+
      selectField('limit','Maximaal aantal beoordelingen',String(b.limit),{1:'1',2:'2',3:'3',4:'4',5:'5',6:'6'})+'</div>'+
      '<p class="partial55">Pas de opmaak per taal aan. Deze website heeft nog geen eigen WebwinkelKeur-koppeling.</p>';
   }
   if(b.type==='table')s+='<p>'+b.rows.length+' × '+widthOf(b.rows)+' · '+(b.header?'Met koprij':'Zonder koprij')+'</p>'+btn('editTable',icon('table')+'Tabel bewerken','full primary')+'<p>Wijzig de inhoud van cellen of voeg rijen en kolommen toe. Een koprij helpt bezoekers de tabel te lezen.</p>';
   if('tone' in b)s+=selectField('tone','Kleurstelling',b.tone,{forest:'Donkergroen',sage:'Saliegroen',sand:'Zand',white:'Wit'});
   if('side' in b)s+=selectField('side','Afbeelding',b.side,{left:'Links',right:'Rechts'});
   if('space' in b)s+=selectField('space','Witruimte',b.space,{small:'Klein',medium:'Normaal',large:'Ruim'});
   if('heading' in b)s+=field('heading',b.type==='profile'?'Naam of kop':'Kop',b.heading,160,2);
   if('text' in b)s+=field('text',b.type==='quote'?'Citaat':'Tekst',b.text,2500,4);
   if('second' in b)s+=field('second','Tweede kop',b.second,160,2)+field('body','Tweede tekst',b.body,2500,4);
   if(b.doc)s+='<p>Klik in de tekst op de pagina. Selecteer een woord en kies de opmaak boven het blok.</p>'+btn('focus','Tekst bewerken','full');
   const imageFields=(v,button)=>'<div class="thumb"><img src="'+esc(asset(library.images[v.image].src))+'" alt=""></div>'+button+field('alt','Alternatieve tekst',v.alt,320,3)+('caption' in v?field('caption','Bijschrift',v.caption,320,2):'');
   if('image' in b)s+=imageFields(b,btn('media','Afbeelding kiezen','full'));
   if('href' in b)s+=field('label','Knoptekst',b.label,120)+field('href','Intern adres',b.href,512)+
     '<p>Gebruik het pad van de pagina, bijvoorbeeld '+(lang==='nl'?'/nl/contact/':'/contact/')+'.</p>';
   const name=v=>esc(library.products[v.group]?.name?.[lang]||'Kies een artikel');
   if('group' in b)s+='<p><b>'+name(b)+'</b></p>'+btn('selectProduct','Artikel kiezen','full');
   if(b.type==='products'||b.type==='product')s+='<p>Prijs en beschikbaarheid komen uit het assortiment bij het openen van de winkel.</p>';
   if(b.items){
    const type=b.type,maxItems=['cards','products'].includes(type)?4:8;
    s+=b.items.map((v,j)=>{
     const op=(k,txt,disabled=false)=>'<button data-entry="'+j+'" data-item="'+k+'" '+(disabled?'disabled':'')+'>'+txt+'</button>';
     let body='';
     if(type==='gallery')body=imageFields(v,op('image','Afbeelding kiezen'));
     else if(type==='products')body='<p>'+name(v)+'</p>'+op('product','Artikel wijzigen');
     else body=field('heading',type==='faq'?'Vraag':'Kop',v.heading,160,2)+field('text',type==='faq'?'Antwoord':'Tekst',v.text,2500,4)+(type==='cards'?field('label','Knoptekst (optioneel)',v.label,120)+field('href','Intern adres',v.href,512):'');
     return '<fieldset><legend>'+entryName[type]+' '+(j+1)+'</legend>'+body.replaceAll('data-field=','data-idx="'+j+'" data-field=')+'<div class="groupActions">'+op('up','↑',!j)+op('down','↓',j===b.items.length-1)+op('remove','Verwijder',b.items.length<2)+'</div></fieldset>'
    }).join('')+btn('addItem','+ '+entryName[type]+' toevoegen','full',b.items.length>=maxItems);
   }
   if(list().length>8)s+='<div class="to56"><label>Verplaats naar plek<input type="number" id="position56" min="1" max="'+list().length+'" value="'+(i+1)+'"></label>'+btn('position','Verplaats')+'</div>';
   s+='<div class="rule"></div>'+btn('insert',icon('plus')+'Blok hieronder','full',list().length>=max);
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
    const mount=section.querySelector('.fv60-copy');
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
  $('#pageName').textContent=display[lang];$('#pageName').title=display[lang];$('#address').textContent=HMCms.id+path[lang];
  $('#visit').href=store+path[lang];
  history.replaceState(null,'',HMCms.url({pagina:row.id,taal:lang}));
  for(const el of all('[data-lang]'))el.setAttribute('aria-pressed',el.dataset.lang===lang);
  for(const el of all('[data-size]')){el.innerHTML=icon(el.dataset.size);el.setAttribute('aria-pressed',el.dataset.size===size)}
  $('[data-action=preview]').innerHTML=preview?'← Bewerken':icon('preview')+'Voorbeeld';
  $('#content').innerHTML=render(page(),env());reviewLabel();
  outline();inspector();mount();refresh();
  if(scroll)reveal();
 }
 function reveal(){
  const el=sel==='page'?$('.fv60-page h1'):$('[data-bid="'+sel+'"]');
  if(el){const viewport=$('#canvas');viewport.scrollTop+=el.getBoundingClientRect().top-viewport.getBoundingClientRect().top-42}
  const part=$('.part[aria-pressed=true]');if(part)part.scrollIntoView({block:'nearest'});
 }
 function select(id,scroll=true,structural=false){
  if(preview)return;
  closeSide();
  if($('#search56').value&&!$('.part[data-id="'+id+'"]:not([hidden])')){$('#search56').value='';filterBlocks()}
  if(structural){
   sel=id;
   draw(scroll);
  }else if(id!==sel){
   // Keep the remaining article intact when changing the selected block.
   const prior=selected(),section=$('.fv60-block.current'),anchor=$('[data-bid="'+id+'"]');
   const y=anchor?.getBoundingClientRect().top;
   if(rich&&section){deactivate();section.innerHTML=block(prior,env())}
   section?.classList.remove('current');
   $('.part[aria-pressed=true]')?.setAttribute('aria-pressed','false');
   sel=id;
   $('.part[data-id="'+id+'"]')?.setAttribute('aria-pressed','true');
   inspector();mount();
   if(!scroll&&anchor)$('#canvas').scrollTop+=anchor.getBoundingClientRect().top-y;
  }
  if(scroll&&!structural)reveal();
  $('#properties').scrollTop=0;
  const active=$('.part[aria-pressed=true]');if(active&&!active.hidden)active.scrollIntoView({block:'nearest'});
  if(matchMedia('(max-width:970px)').matches&&(!selected()?.doc||id==='page'))document.body.dataset.side='settings';
 }
 function reorder(from,to){
  if(from<0||!Number.isInteger(to)||to<0||from>=list().length||to>=list().length||from===to)return;
  const [b]=list().splice(from,1);list().splice(to,0,b);changed();select(b.id,true,true)
 }
 function add(b){
  if(list().length>=max){notify('Je kunt maximaal '+max+' blokken gebruiken.',true);return}
  const i=sel==='page'?0:list().indexOf(selected())+1;
  b.id=unique();list().splice(i,0,b);changed();select(b.id,true,true);
  if(b.doc)rich?.focus()
 }
 let tableDirty=false;
 function tableEditor(original){
  const rows=original?structuredClone(original.rows):[['',''],['',''],['','']];
  let r=0,c=0;
  tableDirty=false;
  modal(original?'Tabel bewerken':'Tabel toevoegen',
   '<div class="tableTools56"><label><input id="head56" type="checkbox" '+(!original||original.header?'checked':'')+'> Eerste rij als koprij</label><small id="shape56"></small></div>'+
   '<div class="tableActions56">'+
   '<div><button data-table="addRow">+ Rij eronder</button><button data-table="delRow">Rij wissen</button></div>'+
   '<div><button data-table="addColumn">+ Kolom rechts</button><button data-table="delColumn">Kolom wissen</button></div></div>'+
   '<div class="tableView56"><table aria-label="Bewerkbare tabel"></table></div>'+
   '<footer><small id="cell56" aria-live="polite"></small><button data-action="close">Annuleren</button>'+
   '<button class="primary" data-table="apply">'+(original?'Toepassen':'Tabel toevoegen')+'</button></footer>',true);
  dlg.classList.add('table56');
  const head=$('#head56'),grid=dlg.querySelector('table');
  const command=s=>dlg.querySelector('[data-table="'+s+'"]');
  const activeCell=()=>grid.rows[r+1].cells[c+1].firstElementChild;
  const col=i=>String.fromCharCode(65+i);
  function point(i,j){
    grid.querySelector('[aria-current=true]')?.removeAttribute('aria-current');
    r=i;c=j;
    activeCell().setAttribute('aria-current','true');
    $('#cell56').textContent='Cel '+col(c)+(r+1);
  }
  function drawTable(focus=true){
    const w=widthOf(rows),h=rows.length;
    r=Math.min(r,h-1);c=Math.min(c,w-1);
    $('#shape56').textContent=h+(h===1?' rij':' rijen')+' · '+w+(w===1?' kolom':' kolommen');
    command('delRow').disabled=h===1;
    command('delColumn').disabled=w===1;
    command('addRow').disabled=h>=100;
    command('addColumn').disabled=w>=20;
    grid.classList.toggle('hasHead',head.checked);
    grid.innerHTML='<thead><tr><th></th>'+Array.from({length:w},(_,j)=>'<th scope="col">'+col(j)+'</th>').join('')+'</tr></thead>'+
     '<tbody>'+rows.map((row,i)=>'<tr><th scope="row">'+(i+1)+'</th>'+
     Array.from({length:w},(_,j)=>'<td><textarea rows="2" data-r="'+i+'" data-c="'+j+'" aria-label="Cel '+col(j)+(i+1)+'">'+esc(row[j])+'</textarea></td>').join('')+'</tr>').join('')+'</tbody>';
    point(r,c);
    if(focus)activeCell().focus()
  }
  grid.addEventListener('focusin',e=>{if(e.target.matches('textarea'))point(+e.target.dataset.r,+e.target.dataset.c)});
  grid.oninput=e=>{
    const i=+e.target.dataset.r,j=+e.target.dataset.c;
    if(i!==r||j!==c)point(i,j);
    while(rows[i].length<=j)rows[i].push('');
    rows[i][j]=e.target.value;tableDirty=true
  };
  grid.onkeydown=e=>{
    if(e.key!=='Enter'||e.shiftKey||e.isComposing)return;
    e.preventDefault();
    if(r+1<rows.length){point(r+1,c);activeCell().focus()}
  };
  head.onchange=()=>{grid.classList.toggle('hasHead',head.checked);tableDirty=true};
  for(const button of dlg.querySelectorAll('[data-table]'))button.onclick=()=>{
    const k=button.dataset.table;
    if(k==='apply'){
      const data={rows,header:head.checked};
      tableDirty=false;
      dlg.close();
      if(original){
        if(original.header!==head.checked||JSON.stringify(original.rows)!==JSON.stringify(rows)){
          Object.assign(original,data);updated()
        }
      }else add({type:'table',...data});
      return
    }
    const w=widthOf(rows);
    if(k==='addRow'&&rows.length<100)rows.splice(++r,0,Array(w).fill(''));
    else if(k==='addColumn'&&w<20){
      c++;
      for(const row of rows){
        while(row.length<c)row.push('');
        row.splice(c,0,'');
      }
    }else if(k==='delRow'&&rows.length>1){
      if(rows[r].some(Boolean)&&!window.confirm('Rij '+(r+1)+' met inhoud verwijderen?'))return;
      rows.splice(r,1)
    }else if(k==='delColumn'&&w>1){
      if(rows.some(row=>row[c])&&!window.confirm('Kolom '+col(c)+' met inhoud verwijderen?'))return;
      for(const row of rows){row.splice(c,1);if(!row.length)row.push('')}
    }else return;
    tableDirty=true;
    drawTable()
  };
  drawTable(!original);
 }
 function canClose(){
  if(!tableDirty||window.confirm('Wil je de wijzigingen in deze tabel laten vervallen?')){tableDirty=false;return true}
  return false
 }
 dlg.addEventListener('cancel',e=>{if(!canClose())e.preventDefault()});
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
 const emptyDoc=()=>({type:'doc',content:[{type:'paragraph'}]});
 function updated(idx){
  changed();draw();
  const panel=$('#properties'),groups=panel.querySelectorAll('fieldset');
  if(groups.length)panel.scrollTop+=groups[Math.min(idx??groups.length-1,groups.length-1)].getBoundingClientRect().top-panel.getBoundingClientRect().top-10;
 }
 function media(op){
  window.HoloMedia.open({images:library.images,lang,pick:op!=='library',asset,onChange:images=>{library.images=images},onPick:id=>{
    const v=library.images[id],f={image:id,alt:v.alt?.[lang]||v.label[lang]};
    if(op==='replace'){Object.assign(selected(),f);updated();return}
    if(op==='add'){selected().items.push({...f,caption:''});return updated()}
    if(op.startsWith('item:')){const i=+op.slice(5);Object.assign(selected().items[i],f);return updated(i)}
    if(op==='gallery')return add({type:'gallery',items:[{...f,caption:''}]});
    if(op==='hero')return add({type:op,...f,heading:'',text:'',tone:'forest',...defaultLink()});
    if(op==='profile'||op==='split')return add({type:op,...f,heading:'',doc:emptyDoc(),...(op==='split'?{side:'left'}:{})});
    return add({type:'image',...f,caption:''})
  }})
 }
 function addItem(){
   const b=selected();
   if(b.type==='products')return products('add');
   if(b.type==='gallery')return media('add');
   b.items.push(b.type==='cards'?card():{heading:'',text:''});updated()
 }

 function products(op){
  modal('Artikel uit Holomed','<input type="search" id="find" placeholder="Zoek op naam, SKU of nummer" aria-label="Artikel zoeken"><div id="results"></div>',true);
  const search=()=>{
   const q=$('#find').value.toLowerCase().trim();
   const matches=Object.entries(library.products).filter(([id,p])=>[id,p.sku,p.name.nl,p.name.en].join(' ').toLowerCase().includes(q));
   $('#results').innerHTML=matches.map(([id,p])=>'<button data-product="'+esc(id)+'" data-mode="'+op+'" '+(p.review?'disabled':'')+'>'+
    (p.pic?'<img loading="lazy" src="'+esc(asset(p.pic))+'" alt="">':icon('product'))+'<span><b>'+esc(p.name[lang])+'</b><small>'+esc(p.sku)+' · '+esc(id)+'</small></span><span>'+(p.review?'In controle':esc(new Intl.NumberFormat('nl-NL',{style:'currency',currency:'EUR'}).format(p.cents/100)))+'</span></button>').join('')||(Object.keys(library.products).length?'<p>Geen artikel gevonden.</p>':'<p>Voor deze website zijn nog geen artikelen vrijgegeven uit het centrale assortiment.</p>');
  };
  $('#find').oninput=search;search();$('#find').focus()
 }
 const defaultLink=()=>lang==='nl'?{href:'/nl/contact/',label:'Neem contact op'}:{href:'/contact/',label:'Contact us'};
 const card=()=>({heading:'',text:'',label:'',href:''});
 function insert(type){
  dlg.close();
  if(type==='table')return tableEditor();
  if(type==='webwinkelkeur')return add({type,title:lang==='nl'?'Klantbeoordelingen':'Customer reviews',view:'cards',limit:3});
  if(['image','profile','hero','split','gallery'].includes(type))return media(type);
  if(['product','products'].includes(type))return products(type);
  const title={heading:''},intro={heading:'',text:''};
  const data={text:{doc:emptyDoc()},button:defaultLink(),quote:{text:''},banner:{...intro,...defaultLink(),tone:'sage'},columns:{...intro,second:'',body:''},cards:{...title,items:[card(),card(),card()]},faq:{heading:lang==='nl'?'Veelgestelde vragen':'Frequently asked questions',items:[{...intro}]},note:{...intro,tone:'sand'},heading:title,divider:{space:'medium'}};
  if(Object.hasOwn(data,type))add({type,...data[type]})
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
  modal('Versies','<p>Website · versie '+(state.revision+1)+'</p><p>'+esc(delta())+'</p>'+
   (dirty?btn('reset','Lokale wijzigingen terugdraaien'):state.draft?btn('discard','Concept verwijderen'):state.undo?btn('undo','Vorige versie herstellen'):'')+
   '<h3>Geschiedenis</h3>'+(state.history.map(h=>'<div class="event">'+titles[h.action]+'<small>'+new Date(h.time*1000).toLocaleString('nl-NL')+' · versie '+(h.revision+1)+'</small></div>').join('')||'<p>Nog geen wijzigingen.</p>'))
 }
 function action(k){
  if(k==='close'){if(canClose())dlg.close();return}
  if(k==='yes'){dlg.close();return nextAction?.()}
  if(k==='save')return rpc('save');
  if(k==='publish')return confirm('Intern vrijgeven',delta()+'. De Nederlandse en Engelse pagina worden tegelijk bijgewerkt. Alleen beheerders zien dit voorbeeld.',()=>rpc('publish'));
  if(k==='discard')return confirm('Concept verwijderen','Het opgeslagen concept voor beide talen vervalt. De website blijft zoals deze is.',()=>rpc('discard'));
  if(k==='undo')return confirm('Vorige versie herstellen','Beide talen gaan terug naar de vorige intern vrijgegeven versie.',()=>rpc('undo'));
  if(k==='reset')return confirm('Lokale wijzigingen terugdraaien','De laatste opgeslagen tekst voor beide talen keert terug.',()=>{pages=structuredClone(state.draft??state.active);dirty=false;sel=list()[0]?.id||'page';draw(true)});
  if(k==='history')return versions();
  if(k==='settings'||k==='outline'){
    document.body.dataset.side===k?closeSide():document.body.dataset.side=k;return
  }
  if(k==='preview'){closeSide();preview=!preview;draw();$('#canvas').scrollTop=0;return}
  if(k==='insert')return HoloPalette.open(dlg,modal);
  if(k==='seo')return select('page',false);
  if(k==='editTable')return tableEditor(selected());
  if(k==='library')return media('library');
  if(k==='addItem')return addItem();
  if(k==='focus'){closeSide();rich?.focus();return}
  if(k==='media')return media('replace');
  if(k==='selectProduct')return products('replace');
  const i=list().indexOf(selected());
  if(k==='position')return reorder(i,$('#position56').valueAsNumber-1);
  if(k==='up'||k==='down')reorder(i,i+(k==='up'?-1:1));
  if(i<0||required(selected()))return;
  if(k==='copy')add(structuredClone(selected()));
  if(k==='remove')confirm('Blok verwijderen','Dit blok wordt uit de '+(lang==='nl'?'Nederlandse':'Engelse')+' versie verwijderd.',()=>{
   list().splice(i,1);changed();select(list()[Math.min(i,list().length-1)]?.id||'page',true,true)
  })
 }
 document.addEventListener('click',e=>{
   if(!state||busy||!e.target.closest('#studio,#dialog'))return;
   if(e.target.closest('#content a'))e.preventDefault();
   const hit=e.target.closest('button');
   if(hit){
     const d=hit.dataset;
     if(d.action)return action(d.action);
     if(d.entry!==undefined){
       const i=+d.entry,items=selected().items;
       if(d.item==='image')return media('item:'+i);
       if(d.item==='product')return products('item:'+i);
       if(d.item==='remove'&&items.length>1)items.splice(i,1);
       if(d.item==='up'&&i>0)[items[i-1],items[i]]=[items[i],items[i-1]];
       if(d.item==='down'&&i+1<items.length)[items[i],items[i+1]]=[items[i+1],items[i]];
       updated(i);return
     }
     if(d.lang){lang=d.lang;if(sel!=='page'&&!selected())sel=list()[0]?.id||'page';closeSide();$('#search56').value='';draw();$('#canvas').scrollTop=0;$('#properties').scrollTop=0;return}
     if(d.size){size=d.size;$('#paper').classList.toggle('phone',size==='phone');for(const b of all('[data-size]'))b.setAttribute('aria-pressed',b.dataset.size===size);return}
     if(d.id)return select(d.id);
     if(d.type)return insert(d.type);
     if(d.product){
      dlg.close();
      const p={group:d.product};
      if(d.mode==='replace'){selected().group=d.product;changed();draw();return}
      if(d.mode==='products')return add({type:'products',heading:'',items:[p]});
      if(d.mode==='add'){selected().items.push(p);return updated()}
      if(d.mode.startsWith('item:')){selected().items[+d.mode.slice(5)]=p;return updated(+d.mode.slice(5))}
      return add({type:'product',...p})
     }
   }
   if(e.target.closest('#canvas')){
     if(document.body.dataset.side){closeSide();return}
     const b=e.target.closest('[data-bid]');
     if(b&&(b.dataset.bid!==sel||(!selected()?.doc&&matchMedia('(max-width:970px)').matches)))select(b.dataset.bid,false);
   }
 });
 document.addEventListener('input',e=>{
  const k=e.target.dataset.field;if(!k||busy||!e.target.closest('#properties'))return;
  const b=selected();
  if(!b||b.type==='title'){
    page()[k]=e.target.value;
    $('.fv60-page h1').textContent=page().title;
    for(const n of all('.part[data-id=page] small,.part[data-id=page-title] small'))n.textContent=page().title;
    snippet()
  }
  else{
   const idx=e.target.dataset.idx;
   const target=idx===undefined?b:b.items[Number(idx)];
   target[k]=b.type==='webwinkelkeur'&&k==='limit'?Number(e.target.value):e.target.value;
   if(b.type==='webwinkelkeur'&&k==='view')$('#reviewCount').hidden=b.view==='score';
   const el=$('[data-bid="'+sel+'"]');
   if(!b.doc){el.innerHTML=block(b,env());if(b.type==='webwinkelkeur')reviewLabel()}
   else if(k==='heading')el.querySelector('h2').textContent=b.heading;
   else if(k==='alt')el.querySelector('img').alt=b.alt;
   else if(k==='side'){changed();draw();return}
  }
  if(b){const text=$('.part[data-id="'+b.id+'"] small');if(text)text.textContent=label(b)}
  changed()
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
 window.addEventListener('beforeunload',e=>{if(dirty||tableDirty){e.preventDefault();e.returnValue=''}});
 document.addEventListener('keydown',e=>{
  if(e.key==='Escape'&&!document.querySelector('dialog[open]'))closeSide();
  if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='s'){
   e.preventDefault();if(dirty&&!document.querySelector('dialog[open]'))rpc('save')
  }
 });
 await rpc('read');
};
