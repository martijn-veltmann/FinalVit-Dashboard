/* Holomed – per-channel administration. Does not publish to any external service. */
'use strict';
window.HMChannels42=(()=>{
 const paths={
  globe:'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0M3 12h18M12 3q-8 9 0 18M12 3q8 9 0 18',
  next:'m9 6 6 6-6 6',back:'m10 5-7 7 7 7M3 12h18',add:'M12 4v16M4 12h16',open:'M13 4h7v7m0-7L10 14M9 5H5a1 1 0 0 0-1 1v13a1 1 0 0 0 1 1h13a1 1 0 0 0 1-1v-5',
  page:'M6 3h8l5 5v13H5V3h1m8 0v6h5M9 13h6m-6 4h6',
  media:'M3 4h18v16H3zM3 15l4-4 4 4 3-3 7 7M16 8a1 1 0 1 0 .1 0',
  menu:'M4 6h16M4 12h12M4 18h16',header:'M3 4h18v16H3zM3 10h18M6 7h3',footer:'M3 4h18v16H3zM3 14h18M6 17h3',
  review:'m12 3 2.9 5.9 6.5 1-4.7 4.5 1.1 6.4-5.8-3-5.8 3 1.1-6.4-4.7-4.5 6.5-1z',
  ship:'M3 5h11v12H9m-4 0H3V5m11 4h4l3 4v4h-1m-4 0h-2M9 17a2 2 0 1 1-4 0 2 2 0 1 1 4 0m11 0a2 2 0 1 1-4 0 2 2 0 1 1 4 0',
  settings:'M3 7h4m4 0h10M3 17h10m4 0h4M7 5h4v4H7zm6 10h4v4h-4z',
  products:'M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10M8 5l9 4',feed:'M5 18a1 1 0 1 1 0 2 1 1 0 1 1 0-2m-1-7a9 9 0 0 1 9 9M4 4a16 16 0 0 1 16 16',
  shop:'M4 11v9h16v-9M5 4h14l2 6q-2 4-6 0-3 4-6 0-4 4-6 0zM10 20v-5h4v5',price:'M9 4a2 2 0 1 1-4 0 2 2 0 1 1 4 0M19 18a2 2 0 1 1-4 0 2 2 0 1 1 4 0M19 4 5 20',
  home:'M3 10l9-7 9 7M5 9v11h5v-6h4v6h5V9'
 };
 const icon=k=>'<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'+paths[k]+'"/></svg>';
 const e=x=>String(x??'').replace(/[<>"'&]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const fv='new.finalvit.com';
 const options=(set,v)=>set.map(([id,n])=>'<option value="'+e(id)+'"'+(id===v?' selected':'')+'>'+e(n)+'</option>').join('');
 async function show({grid,tab,item,t,labels,go,request,reload,active}){
  const root=document.createElement('section');
  root.id='hm-channels42';root.className='panel holomed-workspace';
  grid.replaceChildren(root);
  const title=Object.fromEntries(labels)[tab],sites=tab==='websites',feeds=tab==='feeds';
  const lang=t('nl','en','de'),here=()=>root.isConnected&&active();
  let data,entries,selected;
  const tabs='<nav class="c42-tabs" aria-label="'+e(t('Kanaalgroepen','Channel groups','Kanalgruppen'))+'">'+labels.map(([k,label])=>'<button type="button" data-channel-group42="'+k+'" aria-pressed="'+(k===tab)+'">'+e(label)+'</button>').join('')+'</nav>';
  const main='<div class="c42-body"></div>';
  root.innerHTML=tabs+main;
  const area=root.querySelector('.c42-body');
  const btn=(act,text,symbol='',style='')=>'<button type="button" data-do="'+act+'" class="c42-btn '+style+'">'+(symbol?icon(symbol):'')+e(text)+'</button>';
  const link=(href,label,style='')=>'<a class="c42-btn '+style+'" href="'+e(href)+'" target="_blank" rel="noopener noreferrer">'+e(label)+icon('open')+'</a>';
  const back=()=>btn('back',title,'back','quiet');
  const use=async body=>{
   const r=await request('kanalen/config.php',{method:body?'POST':'GET',credentials:'same-origin',cache:'no-store',redirect:'error',
     headers:{Accept:'application/json',...(body?{'Content-Type':'application/json','X-Holomed-CSRF':data.csrf}:{})},
     ...(body?{body:JSON.stringify(body)}:{})});
   const d=await r.json();
   if(!r.ok||!d.groups||!Array.isArray(d.websites)||!d.settings||!d.csrf)throw Error(d.error||t('Laden mislukt.','Unable to load.','Laden fehlgeschlagen.'));
   return d;
  };
  const websiteRows=d=>{
   const names=[['levertraan.nl','Levertraan'],['holomed.nl','Holomed'],[fv,fv],['stonemarrow.com','stonemarrow.com'],['perivia.eu','perivia.eu']];
   const ids=new Map(names);
   for(const a of d.websites)if(a.id&&a.name&&!ids.has(a.id))ids.set(a.id,a.name);
   return [...ids].map(([id,name])=>({id,name,domain:id}));
  };
  const key=id=>tab+':'+id;
  const defaults=t('Nog niet ingesteld','Not configured','Nicht eingerichtet');
  const states=[['draft',t('In voorbereiding','In preparation','In Vorbereitung')],['review',t('Te controleren','Ready for review','Zur Prüfung')],['paused',t('Gepauzeerd','Paused','Pausiert')]];
  function renderList(){
    const label=sites?t('Website toevoegen','Add website','Website hinzufügen'):t('Kanaalregister','Channel registry','Kanalregister');
    const subtitle=sites?t('Beheer de inhoud en instellingen per website.','Manage content and settings per site.','Inhalte und Einstellungen pro Website verwalten.'):t('Stel per bestemming je voorkeuren in. Opslaan maakt geen externe verbinding.','Choose settings per destination. Saving does not establish a connection.','Einstellungen pro Ziel festlegen. Speichern stellt keine externe Verbindung her.');
    let body='<div class="c42-head"><div><h2>'+e(title)+'</h2><p>'+subtitle+'</p></div>'+btn(sites?'new':'register',label,sites?'add':'settings',sites?'solid':'')+'</div>';
    body+='<div class="c42-list">'+entries.map(r=>{
      const later=r.id==='levertraan.nl',isF=r.id===fv,p=data.settings[key(r.id)];
      const line=later?t('Komt nog','Coming soon','Demnächst'):isF?t('Wordt finalvit.com','Will become finalvit.com','Wird finalvit.com'):sites?(r.name===r.domain?t('Eigen website','Own website','Eigene Website'):r.domain):
         [r.name!==r.domain?r.domain:'',r.locales?.map(l=>l.toUpperCase()).join(' · ')].filter(Boolean).join('   ')||title;
      const status=later?'':p?Object.fromEntries(states)[p.status]:isF?t('In ontwikkeling','In development','In Entwicklung'):sites?t('CMS beschikbaar','CMS available','CMS verfügbar'):defaults;
      const action=sites?t('Beheren','Manage','Verwalten'):t('Instellen','Configure','Einrichten');
      return '<button type="button" class="c42-row'+(isF?' current':'')+'" data-'+(sites?'website42':'channel42')+'="'+e(r.id)+'"'+(later?' disabled':'')+'><span class="c42-icon">'+icon(sites?'globe':feeds?'feed':'shop')+'</span><span class="c42-info"><strong>'+e(r.name)+'</strong><small>'+e(line)+'</small></span>'+
       (status?'<span class="c42-status">'+e(status)+'</span>':'')+(later?'':'<span class="c42-end">'+action+icon('next')+'</span>')+'</button>';
    }).join('')+'</div>';
    area.innerHTML=body+'<div class="c42-foot">'+(sites?btn('register',t('Kanaalregister','Channel registry','Kanalregister'),'settings','quiet')+link('./kanalen/assortiment.php',t('Prototype Assortiment','Catalogue prototype','Sortimentsprototyp'),'quiet'):'')+'</div>';
  }
  function detail(r){
    const isF=r.id===fv;
    const cmp=isF?'./proef-60/websites.php':'./kanalen/cms/index.php?website='+encodeURIComponent(r.id);
    const sub=x=>cmp+(isF?'?':'&')+x;
    const tile=([ic,text,href,action])=>{
     const tag=href?'a':'button';
     return '<'+tag+' class="c42-tile" '+(href?'href="'+e(href)+'"':'type="button" data-do="'+action+'"')+'>'+icon(ic)+'<span>'+e(text)+'</span>'+icon('next')+'</'+tag+'>';
    };
    const pieces=[
      ['page',t('Pagina’s en blokken','Pages and blocks','Seiten und Blöcke'),cmp],
      ['media',t('Mediabibliotheek','Media library','Mediathek'),sub('media=1')],
      ['home',t('Startpagina','Homepage','Startseite'),sub('pagina=home&taal='+(lang==='nl'?'nl':'en'))],
      ['header','Header',sub('site=header&taal=nl')],['menu',t('Menu','Menu','Menü'),sub('site=menu&taal=nl')],['footer','Footer',sub('site=footer&taal=nl')]
    ];
    const tools=[['settings',t('Kanaalinstellingen','Channel settings','Kanaleinstellungen'),null,'settings']];
    if(isF)tools.push(['review',t('Beoordelingen · WebwinkelKeur','Reviews · WebwinkelKeur','Bewertungen · WebwinkelKeur'),sub('webwinkelkeur=1')],
      ['ship',t('Verzendzones en tarieven','Shipping zones and rates','Versandzonen und Preise'),'./proef-60/?tab=zones'],
      ['products',t('Verzendgewichten','Shipping weights','Versandgewichte'),'./proef-60/'],
      ['price',t('Btw per land','VAT per country','MwSt. pro Land'),'./proef-60/?tab=tax'],
      ['page',t('Verzendinstellingen publiceren','Publish shipping settings','Versandeinstellungen veröffentlichen'),'./proef-60/?tab=publish']);
    area.innerHTML=back()+'<div class="c42-head"><div><h2>'+e(r.name)+'</h2><p>'+e(isF?t('Wordt finalvit.com · Alleen de afgeschermde winkel wordt bijgewerkt.','Future finalvit.com · Only the private shop is updated.','Wird finalvit.com · Nur der geschützte Shop wird aktualisiert.'):t('Eigen CMS met afgeschermde inhoud.','Separate CMS with private content.','Eigenes CMS mit geschützten Inhalten.'))+'</p></div>'+
      (isF?'<div class="c42-actions">'+link('https://new.finalvit.com/',t('Winkel EN','Shop EN','Shop EN'))+link('https://new.finalvit.com/nl/',t('Open winkel · NL','Open shop · NL','Shop öffnen · NL'),'solid')+'</div>':'')+'</div>'+
      '<h3>'+t('Websitebeheer','Website management','Websiteverwaltung')+'</h3><div class="c42-tiles">'+pieces.map(tile).join('')+'</div>'+
      '<h3>'+t('Instellingen','Settings','Einstellungen')+'</h3><div class="c42-tiles">'+tools.map(tile).join('')+'</div>';
  }
  const input=(name,label,attributes,value='')=>'<label>'+e(label)+'<input name="'+name+'" '+attributes+' value="'+e(value)+'"></label>';
  const select=(name,label,set,value)=>'<label>'+e(label)+'<select name="'+name+'">'+options(set,value)+'</select></label>';
  const actions=(s)=>'<div class="c42-actions"><button class="c42-btn solid" type="submit">'+s+'</button>'+btn('cancel',t('Annuleren','Cancel','Abbrechen'))+'</div><p role="status" aria-live="polite"></p>';
  function create(){
    area.innerHTML=back()+'<div class="c42-head"><div><h2>'+t('Nieuwe website','New website','Neue Website')+'</h2><p>'+t('Je maakt een kanaal met een eigen CMS. De website blijft besloten.','Create a channel with its own CMS. The website stays private.','Ein Kanal mit eigenem CMS wird angelegt. Die Website bleibt privat.')+'</p></div></div><form data-form="create">'+
      '<div class="c42-fields">'+input('name',t('Naam','Name','Name'),'required maxlength="60"')+input('domain',t('Domein','Domain','Domain'),'required placeholder="voorbeeld.nl" maxlength="253" autocapitalize="off" spellcheck="false"')+'</div>'+
      actions(t('Website aanmaken','Create website','Website anlegen'))+'</form>';
    area.querySelector('input').focus();
  }
  function settings(r){
    const p=data.settings[key(r.id)]||{},amazon=tab.startsWith('amazon');
    const langSet=['nl','en','de','fr','it','es','pl','sv','tr','ar','ja','cs','sk','hu','ro','da','fi','pt'];
    const cur=['EUR','GBP','USD','CAD','AUD','CHF','PLN','SEK','CZK','DKK','NOK','TRY','AED','SAR','EGP','INR','SGD','JPY','HUF','RON'];
    const unset=['',t('Kies…','Select…','Auswählen…')], own=['own',t('Eigen magazijn','Own warehouse','Eigenes Lager')];
    const country=amazon?r.id.split('-')[1]?.toUpperCase():'';
    const names=new Intl.DisplayNames([lang],{type:'language'});
    let fields=select('status',t('Status in Holomed','Status in Holomed','Status in Holomed'),states,p.status||'draft')+
      input('country',t('Landcode','Country code','Ländercode'),'pattern="[A-Za-z]{2}" maxlength="2" placeholder="NL" autocapitalize="characters"',p.country??(country==='UK'?'GB':country))+
      select('language',t('Voorkeurstaal','Preferred language','Bevorzugte Sprache'),[unset,...langSet.map(k=>[k,names.of(k)])],p.language??(r.locales?.[0]||''))+
      select('currency',t('Valuta','Currency','Währung'),[unset,...cur.map(k=>[k,k])],p.currency||'');
    if(feeds){
      fields+=select('format',t('Feedformaat','Feed format','Feedformat'),[unset,...['XML','CSV','TSV','API'].map(k=>[k.toLowerCase(),k])],p.format)+
       select('availability',t('Productselectie','Product selection','Produktauswahl'),[unset,['all',t('Alle artikelen','All items','Alle Artikel')],['available',t('Alleen leverbaar','Only available items','Nur verfügbare Artikel')]],p.availability);
    }else{
      const modes=amazon?[unset,own,['fba','Fulfilment by Amazon'],['both',t('Beide','Both','Beide')]]:[unset,own,['partner',t('Logistiek partner','Logistics partner','Logistikpartner')]];
      fields+=select('fulfilment',t('Verzending door','Fulfilment','Versand durch'),modes,p.fulfilment)+
       input('handling',t('Verwerkingstijd in dagen','Handling time in days','Bearbeitungszeit in Tagen'),'type="number" min="0" max="90" step="1"',p.handling)+
       input('buffer',t('Voorraadbuffer in stuks','Stock buffer in units','Bestandspuffer in Stück'),'type="number" min="0" max="99999" step="1"',p.buffer);
    }
    const note=t('Deze voorkeuren worden bewaard in Holomed. Externe koppelingen, verkoop en voorraad blijven ongewijzigd.','Saved in Holomed. Connections, sales and inventory stay unchanged.','Speicherung in Holomed. Verbindungen, Verkauf und Bestand bleiben unverändert.');
    area.innerHTML=(sites?btn('cancel',r.name,'back','quiet'):back())+'<div class="c42-head"><div><h2>'+e(r.name)+'</h2><p>'+note+'</p></div></div><form data-form="save"><div class="c42-fields">'+fields+'</div>'+actions(t('Instellingen opslaan','Save settings','Einstellungen speichern'))+'</form>';
  }
  root.addEventListener('click',ev=>{
   const b=ev.target.closest('button');
   if(!b||b.disabled)return;
   if(b.dataset.channelGroup42)return go(b.dataset.channelGroup42);
   if(b.dataset.website42)return go(tab,b.dataset.website42);
   if(b.dataset.channel42)return go(tab,b.dataset.channel42);
   switch(b.dataset.do){
    case 'back':return go(tab);
    case 'new':return create();
    case 'register':return go(tab,'register');
    case 'settings':return settings(selected);
    case 'cancel':return selected&&sites?detail(selected):renderList();
    case 'reload':return go(tab,item);
   }
  });
  root.addEventListener('submit',async ev=>{
    ev.preventDefault();const f=ev.target,op=f.dataset.form;
    if(!here()||!op||f.ariaBusy==='true')return;
    const out=f.querySelector('[role=status]'),submit=f.querySelector('[type=submit]');
    const v=Object.fromEntries(new FormData(f));
    f.ariaBusy='true';submit.disabled=true;
    try{
       if(op==='create'){
          const domain=v.domain.trim().toLowerCase();
          data=await use({op,name:v.name.trim(),domain});
          if(!here())return;
          await reload();if(here())go('websites',domain);
       }else{
          v.country=v.country.trim().toUpperCase();f.elements.country.value=v.country;
          if(!feeds)for(const k of ['handling','buffer'])v[k]=v[k]===''?null:Number(v[k]);
          data=await use({op,group:tab,id:selected.id,version:data.version,settings:v});
          out.textContent=t('Opgeslagen in Holomed.','Saved in Holomed.','In Holomed gespeichert.');
       }
    }catch(err){out.textContent=err.message;out.classList.add('failed');out.append(document.createTextNode(' '));out.insertAdjacentHTML('beforeend',btn('reload',t('Opnieuw laden','Reload','Neu laden')))}
    finally{f.ariaBusy='false';submit.disabled=false}
  });
  area.innerHTML='<p role="status">'+t('Kanalen ophalen…','Loading channels…','Kanäle laden…')+'</p>';
  try{
    data=await use(null);if(!here())return;
    entries=sites?websiteRows(data):data.groups[tab]||[];
    selected=entries.find(x=>x.id===item&&x.id!=='levertraan.nl');
    if(selected)sites?detail(selected):settings(selected);else renderList();
  }catch(err){if(here()){area.replaceChildren();const p=document.createElement('p');p.textContent=err.message;area.append(p);area.insertAdjacentHTML('beforeend',btn('reload',t('Opnieuw laden','Retry','Erneut versuchen')))}}
 }
 return {show};
})();
