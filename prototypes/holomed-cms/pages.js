'use strict';
(()=>{
 const {esc}=FVBlocks;
 const el=s=>document.querySelector(s), $all=s=>[...document.querySelectorAll(s)];
 const root=el('#overview'), store=el('meta[name=store]').content, params=new URLSearchParams(location.search);
 const asset=src=>src.startsWith('/v6-0/picture.php?')?src.slice(6):new URL(src,store).href;
 const kinds={home:'Startpagina',page:'Pagina',about:'Over ons',blog:'Blog',collection:'Overzicht',product:'Product',system:'Functie',checkout:'Kassa'};
 const call=async payload=>{
   const r=await fetch('cms.php',{method:'POST',credentials:'same-origin',cache:'no-store',redirect:'error',
     headers:{'Content-Type':'application/json','X-Holomed-CSRF':el('meta[name=csrf]').content},body:JSON.stringify(payload)});
   const data=await r.json();if(!r.ok)throw Error(data.error||'Open de editor opnieuw.');return data
 };
 const lang=params.get('taal')==='en'?'en':'nl';
 const id=params.get('pagina');
 const launch=async()=>{
  const area=params.get('site');
  el('#site57-link').href='websites.php?site=header&taal='+lang;
  if(['header','menu','footer'].includes(area)){
    await window.startLayout60({area,lang,asset,call,store});
    return;
  }
  const {items,alias}=await call({op:'list'}), arr=Array.isArray(items)?items:Object.values(items);
  if(id){
    const row=arr.find(x=>x.id===id);
    if(!row)throw Error('Deze pagina staat niet in de proefwinkel.');
    root.hidden=true;el('#studio').hidden=false;
    await window.start60(row,lang,asset,call);
    return
  }
  const weights=['home','about','page','blog','collection','product','system','checkout'];
  const score=a=>a.id==='contact'?1.5:weights.indexOf(a.kind);
  arr.sort((a,b)=>score(a)-score(b)||a.label.nl.localeCompare(b.label.nl,'nl',{sensitivity:'base'}));
  const rows=el('#pageList'),find=el('#query55'),kind=el('#kind55'),state=el('#filter55');
  const links=Object.entries(alias||{});
  const routeCount=arr.reduce((s,p)=>s+Object.keys(p.paths).length,0);
  el('#metrics55').textContent=arr.length+' pagina’s · '+routeCount+' taalversies · '+links.length+' alternatieve adressen';
  for(const name of weights.filter(n=>arr.some(row=>row.kind===n)))kind.add(new Option(kinds[name],name));
  const extra=it=>links.filter(([,path])=>Object.values(it.paths).includes(path)).map(([key])=>key);
  const search=s=>s.toLowerCase().normalize('NFD').replace(/\p{M}/gu,'');
  const edit=(it,l)=>'?pagina='+encodeURIComponent(it.id)+'&taal='+l;
  const draw=()=>{
   const q=search(find.value.trim()),filter=state.value;
   const items=arr.filter(it=>(!kind.value||it.kind===kind.value)&&(!filter||(filter==='draft'?it.draft:filter==='alias'?extra(it).length:filter==='published'?it.custom:!it.draft&&!it.custom))&&
      (!q||search([it.id,...Object.values(it.label),...Object.values(it.paths),...extra(it)].join(' ')).includes(q)));
   el('#total55').textContent=items.length+' van '+arr.length;
   rows.innerHTML=items.map(it=>'<div class="page55"><span class="kind55">'+esc(kinds[it.kind]||it.kind)+'</span>'+
     ['nl','en'].map(l=>it.paths[l]?'<a class="address55" lang="'+l+'" href="'+edit(it,l)+'"><b>'+esc(it.label[l])+'</b><small>'+esc(it.paths[l])+'</small></a>':'<span>Geen vertaling</span>').join('')+
     '<div class="status55 '+(it.draft?'draft':it.custom?'changed':'')+'">'+(it.draft?'Concept':it.custom?'Versie '+(it.revision+1):'Basis')+'</div>'+
     '<a class="open55" href="'+edit(it,lang)+'" aria-label="Bewerk '+esc(it.label[lang])+'">Bewerken <span>→</span></a>'+
     (extra(it).length?'<details><summary>'+extra(it).length+' alternatieve '+(extra(it).length===1?'route':'routes')+'</summary><small>'+extra(it).map(esc).join(' · ')+'</small></details>':'')+'</div>').join('')||
     '<div class="no55">Geen pagina gevonden. Probeer een ander zoekwoord of wis de filters.</div>';
  };
  find.addEventListener('input',draw);for(const field of [kind,state])field.addEventListener('change',draw);
  el('#clear55').onclick=()=>{find.value=kind.value=state.value='';draw();find.focus()};
  el('#draft55').textContent='Concepten ('+arr.filter(it=>it.draft).length+')';
  let mediaOpen=false;
  el('#library55').onclick=async()=>{
    if(mediaOpen)return;
    const b=el('#library55');b.disabled=true;mediaOpen=true;
    try{
     const {library}=await call({op:'read',id:'about'});
     window.HoloMedia.open({images:library.images,lang,pick:false,asset,onChange:()=>{},onPick:()=>{}});
    }catch{el('#listAlert55').textContent='De mediabibliotheek kon niet worden geopend. Controleer je sessie.'}
    finally{mediaOpen=false;b.disabled=false}
  };
  draw();
  const connect=el('#connection58'),key=el('#key58'),save=el('#link58'),info=el('#state58'),settings=el('#settings58');
  const check=el('#index60'),note60=el('#indexNote60'),result=el('#indexResult60');
  const number=n=>Number(n).toLocaleString('nl-NL');
  const showIndex=report=>{
   note60.textContent=(report.complete?'Alle beoordelingen gecontroleerd':'Gedeeltelijke controle')+
    ' · '+number(report.scanned)+' van '+number(report.total)+' productbeoordelingen.';
   const metric=document.createElement('strong');
   metric.textContent=number(report.inShop)+' gekoppeld aan de proefwinkel';
   note60.append(metric);
   const groups=[
    ['product','Gekoppeld aan producten',report.matched,'De link opent de productpagina in de editor.'],
    ['variant','Gekoppeld aan smaken',report.variants,'De proefwinkel toont deze beoordelingen zodra je de betreffende smaak kiest. De link opent het hoofdproduct.'],
    ['historical','Hersteld via artikelcode',report.historical,'De oude product-ID hoort bij dit artikel. Deze beoordelingen tellen mee in de proefwinkel.'],
    ['outside','Buiten het huidige assortiment',report.outside,'Deze artikelen staan niet meer in de catalogus. Hun beoordelingen blijven bewaard bij WebwinkelKeur en tellen niet mee in de proefwinkel.'],
    ['unmatched','Niet eenduidig gekoppeld',report.unmatched,'Deze ID’s zijn onbekend of niet eenduidig. De proefwinkel toont deze beoordelingen niet. Alleen korte numerieke ID’s worden getoond.']
   ];
   for(const [kind,title,count,hint] of groups){
    const details=document.createElement('details'),summary=document.createElement('summary');
    details.dataset.kind=kind;
    summary.textContent=title+' ('+number(count)+')';
    details.append(summary);
    if(count){
     const intro=document.createElement('p'),list=document.createElement('ul');
     intro.textContent=hint;
     for(const row of report.rows.filter(r=>r.kind===kind)){
      const item=document.createElement('li'),ref=document.createElement('span'),amount=document.createElement('b');
      if(row.page){
       const link=document.createElement('a');
       link.href=edit({id:row.page},row.language);
       link.textContent=row.name+' ('+row.language.toUpperCase()+')';
       ref.append(link);
      }else if(row.name)ref.textContent=row.name;
      const code=document.createElement('small');
      const prefix=kind==='variant'?'Variant-ID ':row.sku?'Oude product-ID ':'Product-ID ';
      code.textContent=row.id===null?'ID afgeschermd':prefix+row.id+(row.sku?' · SKU '+row.sku:'');
      ref.append(code);
      amount.textContent=number(row.count);
      item.append(ref,amount);list.append(item);
     }
     details.append(intro,list);
    }
    details.open=count>0&&(['historical','outside','unmatched'].includes(kind)||(kind==='product'&&!report.historical&&!report.outside));
    result.append(details);
   }
  };
  check.onclick=async()=>{
   if(check.disabled||save.disabled)return;
   check.disabled=save.disabled=true;
   result.replaceChildren();
   note60.textContent='Productbeoordelingen vergelijken met het assortiment…';
   try{showIndex(await call({section:'webwinkelkeur',op:'productIndex'}))}
   catch(e){note60.textContent=e.message}
   finally{save.disabled=check.disabled=false}
  };
  const inspect=async payload=>{
   if(save.disabled)return;
   check.disabled=true;note60.textContent='';result.replaceChildren();
   save.disabled=true;key.value='';info.textContent='Verbinding controleren…';
   try{
    const r=await call({section:'webwinkelkeur',...payload});
    info.replaceChildren();
    settings.open=!r.connected;
    const label=document.createElement('b');
    label.textContent=r.connected?'Gekoppeld aan FinalVit.com':'Nog geen koppeling';
    info.append(label);
    if(r.connected){
     check.disabled=false;
     const note=document.createElement('div');
     note.textContent=r.updated&&r.count>0?Number(r.score).toLocaleString('nl-NL',{minimumFractionDigits:1,maximumFractionDigits:1})+
      ' / 10 · '+Number(r.count).toLocaleString('nl-NL')+' beoordelingen · '+new Date(1000*r.updated).toLocaleString('nl-NL',{dateStyle:'short',timeStyle:'short'}):'Geen actuele score beschikbaar. De winkel toont dan de profiellink.';
     info.append(note);
    }
   }catch(e){info.textContent=e.message;settings.open=true}
   finally{save.disabled=false}
  };
  el('#reviews58').onclick=()=>{connect.showModal();inspect({op:'status'})};
  el('#close58').onclick=()=>connect.close();
  connect.addEventListener('close',()=>{key.value='';settings.open=false});
  save.onclick=()=>{if(key.value.trim())inspect({op:'connect',publicCode:key.value.trim()});else key.focus()};
  if(params.get('webwinkelkeur')==='1')el('#reviews58').click();
  if(params.get('media')==='1')el('#library55').click()
 };
 launch().catch(e=>{el('#studio').hidden=true;root.hidden=false;el('#listAlert55').textContent=e.message||'Laad de pagina opnieuw.'});
})();
