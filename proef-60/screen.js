'use strict';
(()=>{
const $=s=>document.querySelector(s),esc=s=>String(s??'').replace(/[<>&"']/g,c=>({'<':'&lt;','>':'&gt;','&':'&amp;','"':'&quot;',"'":'&#39;'}[c]));
const money=n=>n==null?'—':new Intl.NumberFormat('nl-NL',{style:'currency',currency:'EUR'}).format(n/100);
const grams=n=>n==null?'Onbekend':n.toLocaleString('nl-NL')+' g';
const regions=new Intl.DisplayNames(['nl'],{type:'region'}),land=c=>regions.of(c);
const short=d=>new Date(d*1000).toLocaleString('nl-NL',{dateStyle:'short',timeStyle:'short'});
const titles={units:'Verzendgewichten',zones:'Verzendzones',tax:'Btw per land',publish:'Publicaties'};
const icons={units:'M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10M8 5l9 4',zones:'M2 5h12v12H7m-4 0H2V5m12 4h4l4 5v3h-2m-4 0h-2M7 17a2 2 0 1 1-4 0 2 2 0 0 1 4 0m13 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0',tax:'M5 19L19 5M9 7a2 2 0 1 1-4 0 2 2 0 0 1 4 0M19 17a2 2 0 1 1-4 0 2 2 0 0 1 4 0',publish:'M4 10a8 8 0 1 1 1 7M4 5v5h5m3-3v5l3 2'};
const source={unknown:'Onbekend',scale:'Zelf gewogen',manufacturer:'Specificatie leverancier',import:'Import · NL en EN'};
const actions={tariff:'Verzendtarief aangepast',weight:'Gewicht aangepast',publish:'Vrijgegeven in 6.0',undo:'Vorige versie hersteld',discard:'Concept verwijderd'};
const stateLabel={onderbouwd:'Onderbouwd',voorlopig:'Voorlopig',open:'Open'};
let s,rates,products,audit,labels,countries,tab='units',country='NL',q='',filter='todo',busy=false;
const viewed=()=>s.draft??s.active;
const unit=(g,snapshot=viewed())=>snapshot.units[g]??{grams:products[g].base,source:products[g].base==null?'unknown':'import'};
const tariff=(c,snapshot=viewed())=>({...rates[c],...snapshot.channels.finalvit?.[c]});
const fee=(c,w,sum=0)=>{
 const r=tariff(c);
 if(r.tax===null||(r.rule==='grams'&&w==null))return null;
 const band=r.bands.find(([max])=>max===null||w<=max);
 return !band?null:r.freeFrom!=null&&sum>=r.freeFrom?0:band[1]
};
const issue=g=>unit(g).grams==null;
const status=g=>unit(g).source==='import'?'Uit import':issue(g)?'Te wegen':'Ingevoerd';
const change=(v,w)=>JSON.stringify(v)!==JSON.stringify(w);
const changes=()=>[
 ...Object.keys(products).filter(g=>change(unit(g,s.active),unit(g))).map(g=>[products[g].title,grams(unit(g,s.active).grams),grams(unit(g).grams)]),
 ...countries.filter(c=>change(tariff(c,s.active),tariff(c))).map(c=>[land(c),describe(tariff(c,s.active)),describe(tariff(c))])];
const describe=r=>r.bands.map(([m,f],i)=>((m!=null?'t/m '+grams(m):i?'daarboven':'vast')+' · '+money(f))).join(' / ')+(r.freeFrom!=null?' · gratis vanaf '+money(r.freeFrom):'');
const countryList=()=>countries.map(c=>'<option value="'+c+'" '+(country===c?'selected':'')+'>'+land(c)+' ('+c+')</option>').join('');
const badge=(text,kind='')=>'<span class="badge '+kind+'">'+esc(text)+'</span>';
const small=text=>'<small>'+esc(text)+'</small>';
const btn=(a,t,primary=false)=>'<button data-op="'+a+'" class="'+(primary?'primary':'')+'">'+t+'</button>';
const cell=(k,t)=>'<td data-label="'+k+'">'+t+'</td>';
const row=(h,a,v)=>'<tr>'+h.map((n,i)=>cell(n,v[i])).join('')+'<td><button data-edit="'+a+'">'+(tab==='tax'?'Bekijk bron':tab==='zones'&&rates[a].tax==null?'Bekijk':'Wijzig')+' <span aria-hidden="true">→</span></button></td></tr>';
const link=(url,text)=>/^https:\/\//.test(url)?'<a target="_blank" rel="noopener noreferrer" href="'+esc(url)+'">'+text+' ↗</a>':'';
function notice(t,bad=false){
 const el=$('dialog[open] .message')||$('#notice');el.textContent=t;el.classList.toggle('bad',bad);
}
async function call(op,data={}){
 if(busy)return;busy=true;
 try{
  const result=await fetch('manage.php',{method:'POST',credentials:'same-origin',cache:'no-store',redirect:'error',
   headers:{'Content-Type':'application/json','X-Holomed-CSRF':$('meta[name=csrf]').content},
   body:JSON.stringify({op,version:s?.version,...data})});
  const body=await result.json();if(!result.ok)throw Error(body.error);
  s=body.state;
  if(op==='read'){
   ({rates,records:{products,audit,labels}}=body);
   countries=Object.keys(rates).sort((a,b)=>land(a).localeCompare(land(b),'nl'));
  }
  $('dialog')?.close();render();
  notice(op==='read'?'':s.draft?'Concept bewaard. Bekijk de wijzigingen bij Publicaties.':actions[op]+'.');
 }catch(e){notice(e.message||'Laad de gegevens opnieuw.',true)}finally{busy=false}
}
function render(){
 const count=Object.keys(products).filter(issue).length;
 $('nav').innerHTML=Object.entries(titles).map(([k,v])=>'<button data-tab="'+k+'" '+(k===tab?'aria-current="page"':'')+'><svg viewBox="0 0 24 24" aria-hidden="true"><path d="'+icons[k]+'"/></svg>'+v+(k==='publish'&&s.draft?' •':'')+'</button>').join('');
 $('#version').innerHTML=badge('Verzending · versie '+(s.revision+1),'teal')+(s.draft?'<button data-tab="publish">Concept bekijken →</button>':'');
 const intro={
 units:'Eén gewicht per verpakte verkoopeenheid voor alle kanalen. Weeg varianten en duopakken apart.',
 zones:'FinalVit · Eigen website · EUR. De bezorgprijs geldt voor beide talen. Gratis verzending geldt na korting.',
 tax:'FinalVit · 31 december 2026. Bekijk per artikel de motivering en de bron. De proeftarieven zijn nog niet fiscaal vrijgegeven.',
 publish:'Controleer wat er in de proefwinkel verandert. Alleen na vrijgave ziet de winkel de nieuwe waarden.'};
 const choices=tab==='units'?{todo:'Te wegen ('+count+')',all:'Alle artikelen',import:'Uit import',edited:'Ingevoerd'}:tab==='tax'?{all:'Alle beoordelingen',...stateLabel}:{all:'Alle landen',fixed:'Vast bedrag',grams:'Op gewicht',held:'Geblokkeerd'};
 const h='<div class="top"><div><h2>'+titles[tab]+'</h2><p>'+intro[tab]+'</p></div><button data-op="read" title="Bewaar eerst je invoer">↻ Vernieuwen</button></div>';
 const tools='<div class="tools">'+(tab==='tax'?'<label>Bezorgland<select id="market">'+countryList()+'</select></label>':'')+
 '<label class="grow">Zoeken<input id="search" type="search" value="'+esc(q)+'" placeholder="'+(tab==='zones'?'Land of landcode':'Artikel, SKU of nummer')+'"></label><label>Filter<select id="filter">'+Object.entries(choices).map(([k,v])=>'<option value="'+k+'" '+(k===filter?'selected':'')+'>'+v+'</option>').join('')+'</select></label></div>';
 $('#page').innerHTML=h+(tab==='publish'?publication():'<div class="panel">'+tools+'<div id="rows"></div></div>')+'<dialog aria-labelledby="heading"></dialog>';
 if(tab!=='publish')rows();
}
function rows(){
 const headers=tab==='units'?['Artikel','Gewicht','Controle']:tab==='tax'?['Artikel','Proeftarief','Beoordeling']:['Land','Standaardbezorging','Gratis vanaf'];
 let html='',n=0;
 const matches=t=>t.toLocaleLowerCase('nl').includes(q.trim().toLocaleLowerCase('nl'));
 if(tab==='zones'){
  for(const c of countries){
   const r=tariff(c);
   if(!matches(land(c)+' '+c)||filter!=='all'&&(r.tax===null?'held':r.rule)!==filter)continue;
   html+=row(headers,c,['<b>'+land(c)+'</b>'+small(c+' · '+(r.rule==='fixed'?'Vast':'Gewicht')),
   r.tax===null?badge('Geblokkeerd','amber'):r.bands.map(([to,amount],i)=>money(amount)+(r.rule==='grams'?small(to!=null?'t/m '+grams(to):'boven '+grams(r.bands[i-1][0])):'')).join(''),
   money(r.freeFrom)]);n++;
  }
 }else{
  for(const g of Object.keys(products).sort((a,b)=>products[a].title.localeCompare(products[b].title,'nl'))){
   const p=products[g],u=unit(g),[level]=audit[country][g],bp=rates[country].byGroup[g];
   if(!matches(p.title+' '+p.sku+' '+g)||filter!=='all'&&(tab==='tax'?level:issue(g)?'todo':u.source==='import'?'import':'edited')!==filter)continue;
   const name='<b>'+esc(p.title)+'</b>'+small((p.sku||'Geen SKU')+' · '+g);
   html+=row(headers,g,tab==='units'?[name,grams(u.grams),badge(status(g),issue(g)?'amber':u.source==='import'?'':'teal')+small(u.source==='unknown'&&p.base==null?p.state:source[u.source])]:
   [name,(bp===null?'—':(bp/100).toLocaleString('nl-NL')+'%')+small(labels[p.category]),badge(stateLabel[level],level==='open'?'amber':level==='onderbouwd'?'teal':'')]);n++;
  }
 }
 $('#rows').innerHTML='<div class="count">'+n+(tab==='zones'?' landen':' artikelen')+(s.draft?' · inclusief concept':'')+'</div><table><thead><tr>'+[...headers,''].map(h=>'<th>'+h+'</th>').join('')+'</tr></thead><tbody>'+html+'</tbody></table>'+(n?'':'<p class="empty">Geen resultaten. Kies een ander filter.</p>');
}
function publication(){
 const c=changes();
 return '<div class="panel details"><h3>'+(s.draft?'Concept voor FinalVit':'Geen openstaand concept')+'</h3>'+
 c.map(([name,was,now])=>'<p><b>'+esc(name)+'</b>'+small(was+' → '+now)+'</p>').join('')+
 (s.draft?btn('publish','Vrijgeven in 6.0',true)+btn('discard','Concept verwijderen'):s.undo?btn('undo','Vorige versie herstellen'):'<p>Bewaar eerst een gewicht of verzendtarief als concept.</p>')+
 '</div><div class="panel details"><h3>Laatste wijzigingen</h3>'+(s.history.map(a=>'<p>'+actions[a.action]+(a.subject?' · '+esc(products[a.subject]?.title||a.subject):'')+small(short(a.time)+' · versie '+(a.revision+1))+'</p>').join('')||'<p>Er zijn nog geen wijzigingen.</p>')+'</div>';
}
function modal(title,content,button){
 const d=$('dialog');
 d.innerHTML='<form><div class="top"><h2 id="heading">'+esc(title)+'</h2><button type="button" aria-label="Sluiten" data-close>×</button></div>'+content+'<p class="message bad" role="status"></p>'+(button?'<button class="primary">'+button+'</button>':'')+'</form>';d.showModal();
}
const cents=value=>{
 const v=value.trim();
 if(!/^\d{1,6}([.,]\d{1,2})?$/.test(v))throw Error('Gebruik euro’s met maximaal twee decimalen.');
 return Math.round(Number(v.replace(',','.'))*100);
};
const price=(value,id,label)=>'<label>'+label+' (€)<input id="'+id+'" inputmode="decimal" value="'+(value==null?'':(value/100).toFixed(2).replace('.',','))+'"></label>';
function edit(k){
 const p=products[k];
 if(tab==='tax'){
  const [level,note,url]=audit[country][k],bp=rates[country].byGroup[k];
  modal(p.title,'<p>'+esc(p.form)+' · '+esc(p.sku||k)+'</p><h3>'+land(country)+' · '+(bp==null?'Geen tarief':(bp/100).toLocaleString('nl-NL')+'%')+' · '+stateLabel[level]+'</h3><p>'+esc(note)+'</p>'+link(url,'Bron voor de beoordeling')+'<h3>Productindeling in Nederland</h3><p>'+esc(p.note)+'</p>'+link(p.url,'Nederlandse bron')+
   '<p>'+(bp==null?'Afrekenen voor deze combinatie is geblokkeerd.':level==='open'?'Alleen een rekenvoorbeeld. Controleer het etiket vóór verkoop.':'De berekening is alleen bedoeld voor de proefwinkel.')+'</p>');
 }else if(tab==='units'){
  const u=unit(k);
  modal(p.title,'<p>'+esc(p.sku||'Geen SKU')+' · '+k+'<br>'+esc(p.state)+(p.raw?' · import '+esc(p.raw)+' kg':'')+'</p>'+
    '<label>Bron<select id="source">'+['scale','manufacturer','unknown'].map(a=>'<option value="'+a+'" '+(a===u.source&&a!=='unknown'?'selected':'')+'>'+source[a]+'</option>').join('')+'</select></label>'+
    '<label>Verpakt gewicht (g)<input id="grams" type="number" step="1" min="1" max="10000" required value="'+(u.grams??'')+'"></label>'+
    '<p>Weeg één volledige verkoopeenheid inclusief de eigen verpakking. Gebruik de inhoud op het etiket alleen ter controle.</p>'+
    '<label>Gevolg voor één artikel in FinalVit<select id="sample">'+countryList()+'</select></label><p class="quote"></p>', 'Bewaar concept');
  const preview=()=>{
   const unknown=$('#source').value==='unknown';$('#grams').disabled=unknown;
   const g=unknown?null:Number($('#grams').value)||null,c=$('#sample').value,f=fee(c,g);
   $('.quote').textContent=rates[c].byGroup[k]==null?'Btw nog te controleren':f===null?'Geen verzendtarief voor dit gewicht':'Verzending vóór eventuele vrijstelling · '+money(f);
  };
  $('#sample').value='DK';$('dialog form').oninput=preview;preview();
  $('dialog form').onsubmit=e=>{e.preventDefault();const src=$('#source').value;call('weight',{unit:k,grams:src==='unknown'?null:Number($('#grams').value),source:src})};
 }else{
  const r=tariff(k);
  if(r.tax===null){modal(land(k),'<p>Er is nog geen toepasbaar tarief. Controleer eerst de invoerregels en btw voor deze bestemming.</p>');return}
  const fixed=r.rule==='fixed';
  modal(land(k)+' · FinalVit','<p>Standaardbezorging · inclusief btw · beide talen</p>'+
    r.bands.map(([m,f],i)=>'<div class="band">'+(fixed?'':i===r.bands.length-1?'<p>'+(m==null?'Resterend gewicht':'Tot en met '+grams(m))+'</p>':'<label>Tot en met (g)<input type="number" min="1" max="100000" required id="max'+i+'" value="'+m+'"></label>')+price(f,'cost'+i,'Verzending')+'</div>').join('')+
    (fixed?price(r.freeFrom,'free','Gratis vanaf na korting')+'<p>Laat dit veld leeg als er geen drempel geldt.</p>':'<p>De volgende staffel begint één gram boven de vorige. De uiterste vervoersgrens blijft gelijk.</p>')+
    (['DE','LT','LU'].includes(k)?'<p>Controleer dit proeftarief nog met het vervoerderscontract.</p>':''),'Bewaar concept');
  $('dialog form').onsubmit=e=>{
   e.preventDefault();
   try{
    const bands=r.bands.map(([m],i)=>[$('#max'+i)?Number($('#max'+i).value):m,cents($('#cost'+i).value)]);
    const freeFrom=fixed&&$('#free').value.trim()?cents($('#free').value):null;
    call('tariff',{country:k,channel:'finalvit',bands,freeFrom});
   }catch(e){notice(e.message,true)}
  };
 }
}
document.addEventListener('click',e=>{
 const b=e.target.closest('button');
 if(!b||busy)return;
 const {tab:t,edit:k,op}=b.dataset;
 if(t){q='';tab=t;filter=t==='units'&&Object.keys(products).some(issue)?'todo':'all';notice('');render()}
 if(b.hasAttribute('data-close'))$('dialog').close();
 if(k)edit(k);
 if(op==='read')call(op);
 else if(op){
  const confirm={publish:'Vrijgeven in 6.0',discard:'Concept verwijderen',undo:'Vorige versie herstellen'}[op];
  modal(confirm,'<p>'+(op==='discard'?'De conceptwijzigingen vervallen.':'De nieuwe instellingen gelden voor nieuwe prijsberekeningen in de proefwinkel. Bestaande orders blijven gelijk.')+'</p>',confirm);
  $('dialog form').onsubmit=e=>{e.preventDefault();call(op)};
 }
});
document.addEventListener('input',e=>{
 if(e.target.id==='search'){q=e.target.value;rows()}
 if(e.target.id==='market'){country=e.target.value;rows()}
 if(e.target.id==='filter'){filter=e.target.value;rows()}
});
const firstTab=new URLSearchParams(location.search).get('tab');
if(firstTab && Object.hasOwn(titles,firstTab)){tab=firstTab;if(tab!=='units')filter='all'}
call('read');
})();
