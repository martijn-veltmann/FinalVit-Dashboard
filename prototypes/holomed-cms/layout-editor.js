'use strict';
window.startLayout57 = async ({area,lang,asset,call,store}) => {

  const {esc}=FVBlocks;
  const titles={header:'Header',menu:'Menu',footer:'Footer'};
  const tabs={
    header:{branding:'Logo en melding',tools:'Zoeken en account',top:'Bovenmenu'},
    menu:{desktop:'Desktop',mobile:'Mobiel'},
    footer:{bottom:'Logo en weergave',info:'Informatie',service:'Klantenservice',legal:'Juridisch',social:'Sociale media',newsletter:'Nieuwsbrief',credits:'Onderste regel'}
  };
  const names={nl:'Nederlands',en:'Engels'};
  const logos={header:'/assets/086c12ecca988bff50-logo-finalvit-26-small.svg',footer:'/assets/f7b0291b3a94b7a04c-logo-finalvit-26-large-white.svg'};
  const maxItems={top:8,desktop:8,mobile:16,info:16,service:16,legal:8,social:8};
  const glyph={
    header:'M3 4H21V20H3ZM3 10H21M6 7H10', menu:'M4 5H20M4 12H20M4 19H20',footer:'M3 4H21V20H3ZM3 14H21M6 17H10',
    desktop:'M2 4H22V17H2ZM8 21H16M12 17V21',mobile:'M6 2H18V22H6ZM11 19H13',search:'M20 20L16 16M10.5 3a7.5 7.5 0 1 0 .1 0',
    account:'M12 3a4 4 0 1 0 .1 0M5 21V18Q5 14 12 14T19 18V21',cart:'M2 4H6L8 16H19L22 7H7M10 19v1M18 19v1',
    up:'M6 15L12 9L18 15',down:'M6 9L12 15L18 9',remove:'M3 6H21M9 6V3H15V6M5 6L7 21H17L19 6M10 10V17M14 10V17',
    append:'M5 12H19M12 5V19',edit:'M15 5L19 9M3 21L8 20L21 7L17 3L4 16ZM13 21H21',arrow:'M10 7L15 12L10 17',
    photo:'M3 4H21V20H3ZM4 17L9 11L13 15L17 12L21 16M15 9H16',close:'M6 6L18 18M6 18L18 6'
  };
  const icon=k=>'<svg aria-hidden="true" viewBox="0 0 24 24"><path d="'+glyph[k]+'"/></svg>';
  const buttons=(opts,attr)=>Object.entries(opts).map(([id,t])=>'<button data-'+attr+'="'+id+'">'+(glyph[id]?icon(id):'')+esc(t)+'</button>').join('');
  const read=await call({section:'layout',op:'read'});
  const root=document.createElement('div');
  root.id='site57';
  root.innerHTML=`
    <header class="topbar">
      <a href="./" class="brand"><img src="mark.svg" alt="">HOLOMED</a>
      <a id="site-back" href="websites.php">← Alle pagina’s</a>
      <div class="actions">
        <span id="site-status" role="status"></span>
        <button data-op="history">Versies</button>
        <button data-op="save" disabled>Bewaar concept</button>
        <button data-op="publish" class="primary" disabled>Vrijgeven in 5.7</button>
      </div>
    </header>
    <div id="site-message" role="status"></div>
    <div class="s57-bar">
      <nav class="segment" aria-label="Onderdelen">${buttons(titles,'area')}</nav>
      <div class="segment" aria-label="Taal">
        <button data-lang="nl" title="Nederlands">NL</button>
        <button data-lang="en" title="Engels">EN</button>
      </div>
      <a id="site-store" rel="noopener noreferrer" target="_blank" title="Open de proefwinkel eerst via het privébestand">Naar testwinkel ↗</a>
    </div>
    <div class="s57-work">
      <aside class="s57-edit" aria-label="Winkelopmaak">
        <div class="s57-caption">FinalVit · testwinkel 5.7</div>
        <h1 id="site-title"></h1>
        <div class="s57-tabs" aria-label="Instellingen"></div>
        <div id="site-fields"></div>
      </aside>
      <main class="s57-workspace">
        <div class="s57-previewbar">
          <h2>Voorbeeld</h2>
          <div class="segment" aria-label="Scherm">
            <button data-width="desktop" title="Desktop" aria-label="Desktopvoorbeeld">${icon('desktop')}</button>
            <button data-width="mobile" title="Mobiel" aria-label="Mobiel voorbeeld">${icon('mobile')}</button>
          </div>
        </div>
        <div id="site-preview"></div>
        <p class="s57-note">Dit voorbeeld toont de indeling. Controleer de werking na vrijgave in de testwinkel. Bij het afrekenen blijft de navigatie compact.</p>
      </main>
    </div>
    <dialog id="site57-dialog" aria-labelledby="site-modal-title"></dialog>`;
  document.getElementById('overview').hidden=true;
  document.getElementById('studio').remove();
  document.body.append(root);
  document.title='Header, menu en footer · FinalVit · Holomed';
  const $=selector=>root.querySelector(selector);
  const fields=$('#site-fields'),preview=$('#site-preview'),dialog=$('#site57-dialog');
  const clone=v=>JSON.parse(JSON.stringify(v));
  let state=read, pages=clone(read.pages), tab=Object.keys(tabs[area])[0], width='desktop', busy=false;
  let expand=new Set(), activeGroup=-1;
  const page=()=>pages[lang], section=()=>page()[area], list=()=>section()[tab];
  const dirty=()=>JSON.stringify(pages)!==JSON.stringify(state.pages);
  const imageURL=key=>asset(state.library.images[page()[key].logo]?.src||logos[key]);
  const namesByPath=l=>new Map(Object.values(state.choices).map(c=>[c.paths[l],c.label[l]]));
  const index={nl:namesByPath('nl'),en:namesByPath('en')};
  const labelFor=p=>p==='@external'?'Externe link · uit in de proef':!p?'Menugroep':(index[lang].get(p)||p);
  const message=(text='',bad=false)=>{
    $('#site-message').textContent=text;
    $('#site-message').classList.toggle('bad',bad);
  };
  function status(){
    const unsaved=dirty();
    $('#site-status').textContent=busy?'Even geduld…':unsaved?'Niet bewaard':state.draft?'Concept bewaard':'Proefversie '+(state.revision+1);
    $('#site-status').classList.toggle('pending',unsaved);
    $('[data-op="history"]').disabled=busy;
    $('[data-op="save"]').disabled=busy||!unsaved;
    $('[data-op="publish"]').disabled=busy||unsaved||!state.draft;
  }
  function modal(title,content,yes,action){
    dialog.innerHTML='<div class="row"><h2 id="site-modal-title">'+esc(title)+'</h2><button aria-label="Sluiten" class="close">'+icon('close')+'</button></div>'+
      content+'<div class="confirm"><button id="site-cancel">'+(yes?'Annuleren':'Sluiten')+'</button>'+
      (yes?'<button id="site-confirm" class="primary">'+esc(yes)+'</button>':'')+'</div>';
    $('.close').onclick=$('#site-cancel').onclick=()=>dialog.close();
    if(yes)$('#site-confirm').onclick=()=>{if(action()!==false)dialog.close()};
    if(!dialog.open)dialog.showModal();
    dialog.scrollTop=0;
  }
  const ask=(title,text,action)=>modal(title,'<p>'+esc(text)+'</p>',title,action);
  async function send(op){
    if(busy)return;
    busy=true;status();message();
    $('.s57-edit').inert=$('.s57-bar').inert=$('.s57-workspace').inert=true;
    try{
      const payload={section:'layout',op,version:state.version};
      if(op==='save')payload.pages=pages;
      state=await call(payload);
      pages=clone(state.pages);
      message({
        save:'Concept bewaard voor beide talen. De testwinkel is nog ongewijzigd.',
        publish:'Vrijgegeven in 5.7. Herlaad de testwinkel om de wijzigingen te bekijken.',
        undo:'Vorige publicatie hersteld. Herlaad de testwinkel.',
        discard:'Concept verwijderd. De vrijgegeven indeling staat weer in de editor.'
      }[op]);
      draw(false);
    }catch(error){message(error.message||'Controleer je sessie en probeer het opnieuw.',true)}
    finally{
      busy=false;status();
      $('.s57-edit').inert=$('.s57-bar').inert=$('.s57-workspace').inert=false;
    }
  }
  function versions(){
    const blocked=dirty();
    modal('Versies','<p>Header, menu en footer · beide talen</p><p>Proefwinkel · versie '+(state.revision+1)+'</p>'+
      (blocked?'<p>Bewaar eerst je wijzigingen of laat de onbewaarde wijzigingen vervallen.</p><button id="site-reset">Wijzigingen laten vervallen</button>':
       state.draft?'<p>Er is een bewaard concept. Geef dit vrij of verwijder het voordat je de vorige versie herstelt.</p><button id="site-discard">Concept verwijderen</button>':
       state.canUndo?'<button id="site-undo">Vorige versie herstellen</button>':'<p>Er is nog geen eerdere versie beschikbaar.</p>'),'');
    if($('#site-reset'))$('#site-reset').onclick=()=>ask('Wijzigingen laten vervallen','De onbewaarde wijzigingen in beide talen gaan verloren.',()=>{
      pages=clone(state.pages);message();draw();
    });
    if($('#site-discard'))$('#site-discard').onclick=()=>ask('Concept verwijderen','Het bewaarde concept voor alle drie de onderdelen en beide talen gaat verloren. De proefwinkel blijft gelijk.',()=>send('discard'));
    if($('#site-undo'))$('#site-undo').onclick=()=>ask('Vorige versie herstellen','De header, het menu en de footer van de hele proefwinkel gaan in beide talen terug naar de vorige publicatie.',()=>send('undo'));
  }


  const shorten=(s,n)=>[...s].slice(0,n).join('');
  const nested=()=>area==='menu';
  function field(key,title,max=120){
    return `<label class="s57-field">${esc(title)}<input id="site-${key}" data-field="${key}" maxlength="${max}" autocomplete="off" lang="${lang}" value="${esc(section()[key])}" ${key!=='notice'&&key!=='intro'?'required':''}></label>`;
  }
  function toggle(key,title){
    return `<label class="s57-switch">${esc(title)}<input type="checkbox" data-field="${key}" id="site-${key}" ${section()[key]?'checked':''}></label>`;
  }
  function logoFields(){
    return `<div class="s57-logos">
       <div class="s57-logo ${area}"><img alt="${esc(section().alt)}" src="${esc(imageURL(area))}"></div>
       <button id="site-logo-pick">${icon('photo')} Logo kiezen</button>
       <button id="site-logo-reset" ${section().logo?'':'disabled'}>Origineel</button>
      </div>${field('alt','Alternatieve tekst bij logo')}`;
  }
  function pickLogo(){
    window.HoloMedia.open({images:state.library.images,lang,pick:true,asset,
      onChange:images=>{state.library.images=images},
      onPick:id=>{
        const entry=state.library.images[id];
        if(!entry)return;
        section().logo=id;
        section().alt=shorten(entry.alt[lang]||'FinalVit',120);
        changed(true);
      }
    });
  }
  function editor(){
    const a=section();
    switch(tab){
      case 'branding':
        return logoFields()+'<hr>'+field('notice','Melding bovenaan de winkel',140)+
          '<small>Laat dit veld leeg om de melding te verbergen.</small>'+
          '<div class="s57-dest"><span>Link bij de melding</span><button id="site-noticePath">'+esc(a.noticePath?labelFor(a.noticePath):'Pagina kiezen')+icon('arrow')+'</button></div>';
      case 'tools':return toggle('showSearch','Zoekveld tonen')+field('search','Tekst in het zoekveld')+'<hr>'+toggle('showAccount','Account tonen')+field('account','Account')+field('cart','Winkelwagen')+'<small>De winkelwagen en taalkeuze blijven beschikbaar.</small>';
      case 'bottom':return logoFields()+'<hr>'+toggle('showPayments','Betaalmethoden tonen')+toggle('showMember','Lidmaatschap tonen')+field('member','Tekst bij het lidmaatschap');
      case 'newsletter':return toggle('showNewsletter','Nieuwsbrief tonen')+field('newsletter','Kop')+field('intro','Toelichting (optioneel)',250)+field('email','E-mailveld')+field('subscribe','Knop')+'<small>In de proefwinkel worden geen inschrijvingen verstuurd.</small>';
      case 'credits':return field('copyright','Copyright',200)+field('rights','Rechten');
      default:
        return (tab==='info'?field('infoTitle','Kolomtitel'):tab==='service'?field('serviceTitle','Kolomtitel'):'')+
          (nested()?'<p class="s57-tip">Bewerk namen en bestemmingen. Met de plus naast een link voeg je een submenu toe. Desktop en mobiel hebben een eigen volgorde.</p>':
           tab==='social'?'<p class="s57-tip">Externe links zijn uitgeschakeld in de proefwinkel.</p>':'')+
          '<div class="s57-listbar"><button class="primary" data-do="append" data-link="" '+(list().length>=maxItems[tab]?'disabled':'')+'>'+icon('append')+' Link toevoegen</button>'+
          (nested()?'<button data-do="group" data-link="" '+(list().length>=maxItems[tab]?'disabled':'')+'>Groep toevoegen</button>':'')+
          '<small>'+list().length+' / '+maxItems[tab]+'</small></div>'+tree(list())+
          (tab==='mobile'?'<button id="site-copy">Desktopmenu overnemen</button>':'');
    }
  }
  function tree(items,prefix='',depth=1,parent=null){
    if(!items.length)return '<p class="s57-tip">Er staan hier nog geen links.</p>';
    return '<div class="s57-tree">'+items.map((item,i)=>{
      const key=prefix+i, folder=item.children.length>0, open=expand.has(key);
      const only=items.length===1 && (parent?!parent.path:['legal','desktop','mobile'].includes(tab));
      const button=(act,desc,iconName,off=false,extra='')=>'<button data-link="'+key+'" data-do="'+act+'" title="'+esc(desc)+'" aria-label="'+esc(desc+' '+item.label)+'" '+(off?'disabled':'')+' '+extra+'>'+icon(iconName)+'</button>';
      return '<div class="s57-node">'+
        (folder?button('toggle',open?'Inklappen':'Uitklappen',open?'down':'arrow',false,'aria-expanded="'+open+'"'):'')+
        '<button data-link="'+key+'" data-do="edit" aria-label="Bewerk '+esc(item.label)+'" title="'+esc(item.label)+'">'+
         '<b>'+esc(item.label)+'</b><small>'+esc(item.path==='@external'?'Externe link · uit in de proef':item.path||item.children.length+' sublinks')+'</small></button>'+
        '<div class="s57-moves">'+
        (nested()&&depth<3?button('append','Sublink toevoegen aan','append',item.children.length>=24):'')+
        button('up','Omhoog','up',i===0)+button('down','Omlaag','down',i===items.length-1)+
        button('remove',only?'Minimaal één link nodig voor':'Verwijder','remove',only)+'</div></div>'+
        (folder&&open?tree(item.children,key+'.',depth+1,item):'');
    }).join('')+'</div>';
  }
  const normalized=s=>s.normalize('NFD').replace(/\p{M}/gu,'').toLowerCase();
  function linkDialog({item=null,group=false,notice=false,submit}){
    let dest=notice?section().noticePath:item?item.path:null;
    const title=notice?'Link bij de melding':group?'Groep toevoegen':item?'Link bewerken':'Link toevoegen';
    const caption=group?'Groepsnaam':'Naam in de winkel';
    modal(title,
      (notice?'':`<label class="s57-field">${caption}<input id="site-label" lang="${lang}" maxlength="100" required value="${esc(item?.label||'')}" autocomplete="off"></label>`)+
      '<div class="s57-dest"><span>'+(group?'Eerste pagina in de groep':'Bestemming')+' · '+names[lang]+'</span><button id="site-picker"></button></div>'+
      '<div id="site-paths"><input id="site-filter" aria-label="Pagina’s doorzoeken" type="search" placeholder="Zoek op pagina, pad of artikelnummer"><div id="site-options"></div></div>'+
      '<p id="site-link-error" role="alert"></p>',notice?'Kiezen':item?'Toepassen':'Toevoegen',()=>{
        const label=$('#site-label')?.value.trim();
        if(!notice&&!label){
          $('#site-link-error').textContent='Geef de link of groep een naam.';
          $('#site-label').focus();return false;
        }
        if(dest===null){
          $('#site-link-error').textContent='Kies een bestemming.';
          $('#site-paths').hidden=false;$('#site-filter').focus();return false;
        }
        if(notice)submit(dest);
        else if(group)submit({label,path:'',children:[{label:shorten(labelFor(dest),100),path:dest,children:[]}]});
        else submit({label,path:dest,children:item?.children||[]});
      });
    const picker=$('#site-picker'),options=$('#site-options'),box=$('#site-paths'),input=$('#site-filter');
    const chosen=()=>{
      picker.innerHTML=esc(dest===null?'Pagina kiezen':notice&&!dest?'Geen link':labelFor(dest))+icon('down');
      picker.setAttribute('aria-expanded',String(!box.hidden));
    };
    const drawOptions=()=>{
      const q=normalized(input.value.trim());
      const option=(path,label,small='')=>'<button data-path="'+esc(path)+'" aria-pressed="'+(path===dest)+'"><b>'+esc(label)+'</b>'+(small?'<small>'+esc(small)+'</small>':'')+'</button>';
      options.innerHTML=(q?'':(notice?option('','Geen link'):(item?.children.length?option('','Alleen menugroep'):'')+(group?'':option('@external','Externe link','Uitgeschakeld in de proefwinkel'))))+
        Object.values(state.choices).filter(c=>c.paths[lang]&&normalized(c.id+' '+c.label[lang]+' '+c.paths[lang]).includes(q))
          .map(c=>option(c.paths[lang],c.label[lang],c.paths[lang])).join('');
      if(!options.firstChild)options.textContent='Geen pagina gevonden.';
      options.scrollTop=0;
    };
    box.hidden=!!item;
    chosen();drawOptions();
    input.oninput=drawOptions;
    options.onclick=e=>{
      const btn=e.target.closest('button[data-path]');if(!btn)return;
      const label=$('#site-label');
      if(label&&!group&&(!label.value.trim()||label.value===labelFor(dest))&&btn.dataset.path&&btn.dataset.path!=='@external'){
        label.value=shorten(labelFor(btn.dataset.path),100);
      }
      dest=btn.dataset.path;
      box.hidden=true;chosen();$('#site-link-error').textContent='';
      if(label&&!label.value.trim())label.focus();else $('#site-confirm').focus();
    };
    picker.onclick=()=>{box.hidden=!box.hidden;chosen();if(!box.hidden){input.value='';drawOptions();input.focus()}};
    (notice?input:$('#site-label')).focus();
  }
  function move(act,key){
    const chain=key===''?[]:key.split('.').map(Number);
    const i=chain.pop();
    const items=chain.reduce((arr,n)=>arr[n].children,list());
    const item=items[i], prefix=chain.length?chain.join('.')+'.':'';
    const behind=n=>fields.querySelector('[data-do="edit"][data-link="'+prefix+n+'"]')?.focus();
    if(act==='toggle'){
      if(expand.has(key))expand.delete(key);else expand.add(key);
      activeGroup=expand.has(key)?Number(key.split('.')[0]):-1;
      fields.innerHTML=editor();renderPreview();$('[data-do="toggle"][data-link="'+key+'"]').focus();return;
    }
    if(act==='edit'){
      linkDialog({item,submit:link=>{items[i]=link;changed(true)}});return;
    }
    if(act==='append'||act==='group'){
      const dest=item?item.children:items;
      linkDialog({group:act==='group',submit:link=>{
        dest.push(link);
        if(item){expand.add(key);activeGroup=Number(key.split('.')[0])}
        const path=(item?key+'.':'')+(dest.length-1);
        if(act==='group'){expand.add(path);activeGroup=dest.length-1}
        changed(true);
        requestAnimationFrame(()=>$('[data-do="edit"][data-link="'+path+'"]')?.focus());
      }});return;
    }
    if(act==='remove'){
      ask('Link verwijderen','Verwijder “'+item.label+'”'+(item.children.length?' en alle onderliggende links':'')+' uit deze taalversie?',()=>{
        items.splice(i,1);expand.clear();activeGroup=-1;
        for(let j=1;j<=chain.length;j++)expand.add(chain.slice(0,j).join('.'));
        changed(true);
      });return;
    }
    const target=i+(act==='up'?-1:1);
    if(!items[target])return;
    const wasOpen=expand.has(key);
    items.splice(target,0,...items.splice(i,1));
    expand.clear();
    for(let j=1;j<=chain.length;j++)expand.add(chain.slice(0,j).join('.'));
    if(wasOpen)expand.add(prefix+target);
    activeGroup=chain[0]??target;changed(true);behind(target);
  }


  function renderPreview(){
    const {header:h,menu:m,footer:f}=page();
    const mobile=width==='mobile';
    const logo=(key,tab)=>`<button data-jump="${key}.${tab}"><img src="${esc(imageURL(key))}" alt="${esc(page()[key].alt)}"></button>`;
    const links=(arr,group,key)=>arr.map(a=>`<button data-jump="${group}.${key}">${esc(a.label)}${a.path==='@external'?' ↗':''}</button>`).join('');
    const list=m[width];
    const opened=area==='menu'?(activeGroup===-1?list.findIndex(a=>a.children.length):activeGroup):-1;
    const sub=(arr,prefix)=>'<div class="s57-sub">'+arr.map((x,i)=>'<div><button data-preview-link="'+prefix+'.'+i+'">'+esc(x.label)+(x.children.length?icon('down'):'')+'</button>'+
      (x.children.length?sub(x.children,prefix+'.'+i):'')+'</div>').join('')+'</div>';
    const nav=list.map((it,i)=>`<div><button data-group="${i}" aria-expanded="${opened===i&&!!it.children.length}">${esc(it.label)}${it.children.length?icon('down'):''}</button>${mobile&&i===opened&&it.children.length?sub(it.children,String(i)):''}</div>`).join('');
    const menu=(!mobile||area==='menu')?'<div class="s57-nav">'+nav+
      (mobile?'<div><button data-locale-switch>'+ (lang==='nl'?'English':'Nederlands') +'</button></div>':'')+'</div>'+
      (!mobile&&list[opened]?.children.length?sub(list[opened].children,String(opened)):''):'';
    preview.classList.toggle('phone',mobile);
    preview.lang=lang;
    preview.innerHTML=`<div class="s57-address">new.finalvit.com/v5-7/${lang==='nl'?'nl/':''}</div>
      <div class="s57-header">
        ${h.notice?`<button class="s57-notice" data-jump="header.branding">${esc(h.notice)}${h.noticePath?' →':''}</button>`:''}
        ${mobile?'':`<div class="s57-top">${links(h.top,'header','top')}<b>${lang.toUpperCase()} ⌄</b></div>`}
        <div class="s57-mid">
          ${logo('header','branding')}
          ${h.showSearch?`<button data-jump="header.tools" class="s57-search">${icon('search')}${esc(h.search)}</button>`:''}
          ${h.showAccount?`<button data-jump="header.tools">${icon('account')}<span>${esc(h.account)}</span></button>`:''}
          <button data-jump="header.tools">${icon('cart')}<span>${esc(h.cart)}</span></button>
          ${mobile?`<button data-jump="menu.mobile" aria-label="Menu">${icon('menu')}</button>`:''}
        </div>
      </div>
      ${menu}
      <div class="s57-paper"><span></span><div></div><div></div></div>
      <div class="s57-footer">
        ${f.showNewsletter?`<button data-jump="footer.newsletter" class="s57-news"><b>${esc(f.newsletter)}<small>${esc(f.intro)}</small></b><span>${esc(f.email)}</span><strong>${esc(f.subscribe)}</strong></button>`:''}
        <div class="s57-cols">
          <div>${logo('footer','bottom')}</div>
          <div><button data-jump="footer.info"><b>${esc(f.infoTitle)}</b></button>${links(f.info,'footer','info')}</div>
          <div><button data-jump="footer.service"><b>${esc(f.serviceTitle)}</b></button>${links(f.service,'footer','service')}</div>
          <div><div class="s57-social">${links(f.social,'footer','social')}</div>
            ${f.showPayments?`<button data-jump="footer.bottom"><img src="${esc(asset('/assets/635ba767276ae500c1-payment-icons-finalvit.webp'))}" alt="Betaalmethoden"></button>`:''}
            ${f.showMember?`<button class="s57-member" data-jump="footer.bottom">${esc(f.member)}<img src="${esc(asset('/assets/90d399836c17920826-logo-values-shops-white.png'))}" alt="Valued Shops"></button>`:''}
          </div>
        </div>
        <div class="s57-legal"><button data-jump="footer.credits">${esc(f.copyright)}</button>${links(f.legal,'footer','legal')}<button data-jump="footer.credits">${esc(f.rights)}</button></div>
      </div>`;
  }
  function changed(redraw=false){
    message();status();
    if(redraw)fields.innerHTML=editor();
    renderPreview();
  }
  function draw(reset=true){
    if(reset){
      expand.clear();activeGroup=-1;
      $('.s57-edit').scrollTop=$('.s57-workspace').scrollTop=0;
    }
    $('#site-back').href='websites.php?taal='+lang;
    $('#site-store').href=store+(lang==='nl'?'/nl/':'/');
    $('#site-title').textContent=titles[area]+' · '+names[lang];
    $('.s57-tabs').innerHTML=buttons(tabs[area],'tab');
    for(const [key,value] of Object.entries({area,lang,width,tab})){
      for(const b of root.querySelectorAll('[data-'+key+']'))b.setAttribute('aria-pressed',String(b.dataset[key]===value));
    }
    fields.innerHTML=editor();
    renderPreview();status();
    history.replaceState(null,'','?site='+area+'&taal='+lang);
    if(reset&&area==='footer'){
      const box=$('.s57-workspace');
      if(box.scrollHeight>box.clientHeight+62)box.scrollTop=$('.s57-footer').offsetTop-preview.offsetTop;
    }
  }
  function jump(key,part){
    area=key;tab=part||Object.keys(tabs[area])[0];
    if(nested())width=tab;
    draw();
  }
  fields.addEventListener('input',e=>{
    const f=e.target;
    if(!f.dataset.field)return;
    const key=f.dataset.field;
    section()[key]=f.type==='checkbox'?f.checked:f.value;
    if(key==='notice'&&!f.value.trim())section().noticePath='';
    if(key==='notice'&&!section().noticePath)$('#site-noticePath').innerHTML='Pagina kiezen'+icon('arrow');
    changed();
  });
  root.addEventListener('click',e=>{
    const b=e.target.closest('button');
    if(!b||dialog.contains(b)||busy)return;
    const d=b.dataset;
    if(d.op==='save')send('save');
    if(d.op==='publish')ask('Vrijgeven in 5.7','De header, het menu en de footer worden in beide talen op alle pagina’s van de afgeschermde testwinkel bijgewerkt.',()=>send('publish'));
    if(d.op==='history')versions();
    if(d.lang){lang=d.lang;draw()}
    if(b.hasAttribute('data-locale-switch')){lang=lang==='nl'?'en':'nl';draw()}
    if(d.area)jump(d.area,d.area==='menu'?width:null);
    if(d.tab)jump(area,d.tab);
    if(d.width){
      width=d.width;
      if(nested())tab=width;
      draw();
    }
    if(d.jump){
      jump(...d.jump.split('.'));
      if(matchMedia('(max-width:760px)').matches)$('.s57-edit').scrollIntoView({block:'start'});
    }
    if(d.group!==undefined){
      const ix=Number(d.group);
      const closed=activeGroup===ix||activeGroup===-1&&page().menu[width].findIndex(x=>x.children.length)===ix;
      if(!nested())jump('menu',width);
      activeGroup=closed&&expand.has(d.group)?-2:ix;
      if(activeGroup===-2)expand.delete(d.group);else expand.add(d.group);
      fields.innerHTML=editor();renderPreview();
      if(list()[ix]&&!list()[ix].children.length)move('edit',d.group);
    }
    if(d.previewLink)move('edit',d.previewLink);
    if(d.do)move(d.do,d.link);
    if(b.id==='site-logo-pick')pickLogo();
    if(b.id==='site-logo-reset'){
      section().logo='';section().alt=area==='header'?'FinalVit':(lang==='nl'?'Logo FinalVit Wit':'Logo FinalVit White');
      changed(true);
    }
    if(b.id==='site-noticePath')linkDialog({notice:true,submit:path=>{section().noticePath=path;changed(true)}});
    if(b.id==='site-copy')ask('Desktopmenu overnemen','Dit vervangt het mobiele menu voor '+names[lang]+' door een kopie van het desktopmenu. Je moet het resultaat nog bewaren.',()=>{
      section().mobile=clone(section().desktop);message();draw();
    });
  });
  window.addEventListener('beforeunload',e=>{if(dirty()||busy){e.preventDefault();e.returnValue=''}});
  document.addEventListener('keydown',e=>{
    if((e.metaKey||e.ctrlKey)&&e.key.toLowerCase()==='s'){
      e.preventDefault();
      if(!busy&&dirty()&&!document.querySelector('dialog[open]'))send('save');
    }
  });
  draw();

};
