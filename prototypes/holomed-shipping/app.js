'use strict';
const $=id=>document.getElementById(id);
const template='<!doctype html>\n'+document.documentElement.outerHTML;
const {snapshot,groups,taxes,draft}=JSON.parse($('data').textContent);
const {inspect,quote}=window.HoloRates;
const money=n=>n==null?'Onbekend':new Intl.NumberFormat('nl-NL',{style:'currency',currency:'EUR'}).format(n/100);
const esc=v=>String(v??'').replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;').replaceAll("'","&#39;");
const opt=(v,t,selected=false)=>'<option value="'+esc(v)+'"'+(selected?' selected':'')+'>'+esc(t)+'</option>';
const areas=new Intl.DisplayNames('nl',{type:'region'});
const label=c=>areas.of(c)||c;
const countries=z=>z.locations.filter(x=>x.type==='country').map(x=>x.code);
const pc=z=>z.locations.filter(x=>x.type==='postcode').map(x=>x.code);
const name=z=>z.id===0?'Overige bestemmingen':z.name;
const groupTitles={own:'Eigen websites',wholesale:'Groothandel / B2B',amazon_eu:'Amazon Europa',amazon_other:'Amazon buiten Europa',marketplaces:'Overige marktplaatsen',feeds:'Marketing en productfeeds'};
const sales=Object.values(groups).flat().filter(x=>x.type==='sales');
const types={flat_rate:'Vast tarief',free_shipping:'Gratis verzending',flexible_shipping_single:'Gewicht',local_pickup:'Afhalen'};
const messages={rest:'Restzone',rest_blocked:'Geen expliciete landzone. De restzone is geblokkeerd.',overlap:'Dubbele staffel',no_zone:'Geen passende verzendzone voor dit kanaal.',no_method:'Geen passende methode. Controleer het gewicht, de bestemming en de voorwaarden.',unsupported:'Deze regel vereist handmatige controle.',gap:'Gat tussen staffels',weight_limit:'Gewichtslimiet',invalid:'Ongeldige instelling',invalid_country:'Kies een geldige landcode.',postcode_required:'Vul de postcode in voor de juiste zone.',weight_unknown:'Vul het pakketgewicht in.',total_unknown:'Vul de bestelwaarde in.',vat_unknown:'De btw ontbreekt voor deze bestemming.',whole_kg:'Afronding op hele kilo’s',external:'Dit kanaal gebruikt de tarieven van een externe partij. Er is geen tariefkoppeling.',off:'Uitgeschakeld',shadow:'Eerdere zone',nl:'Tariefcheck'};
const pages={zones:['Verzendzones','Kies een zone om tarieven, gewicht en gratis verzending aan te passen.'],review:['Controlepunten','Vergelijk de bron met het concept voordat je tarieven vastlegt.'],channels:['Kanaaloverzicht','Elk verkoopkanaal heeft eigen afspraken over verzending.'],history:['Wijzigingen','Alleen bewerkingen in dit lokale concept.']};
const icons={box:'M3 7l9-5 9 5v10l-9 5-9-5V7m0 0 9 5 9-5M12 12v10M8 5l9 5',globe:'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0M2 12h20M12 2c-6 4-6 16 0 20 6-4 6-16 0-20',truck:'M2 17V5h13v12H8m-6 0h2m11-9h4l3 5v4h-1m-6 0h2m-9 1a2 2 0 1 1-4 0 2 2 0 0 1 4 0m13 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0',warn:'M12 3 2 21H22L12 3M12 10v4m0 3v.2',store:'M4 10v11h16V10M2 10l2-7h16l2 7q-2.5 4-5 0-2.5 4-5 0-2.5 4-5 0-2.5 4-5 0M9 21v-6h6v6',history:'M2 5v5h5m-4 0a9 9 0 1 1 2 9M12 7v5l4 2',search:'M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0m-2 6 6 6',download:'M12 3v12m-5-5 5 5 5-5m-14 6v5h18v-5',plus:'M12 4v16M4 12h16'};
document.querySelectorAll('i[data-icon]').forEach(i=>i.innerHTML='<svg fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="'+icons[i.dataset.icon]+'"/></svg>');
let models=draft?.models||{finalvit:{zones:structuredClone(snapshot.zones),manager:'self',log:[]}};
let channel=draft?.channel||'finalvit', page='zones', focus=null, editing, at, timer;
const historyById={};
const state=()=>models[channel]??={zones:[],manager:channel.startsWith('amazon-')||groups.marketplaces.some(x=>x.id===channel)?'external':'self',log:[]};
const zones=()=>state().zones;
const logBefore=()=>{(historyById[channel]??=[]).push(structuredClone(state()));if(historyById[channel].length>40)historyById[channel].shift();};
function record(action){
  state().log.unshift({when:new Date().toLocaleString('nl-NL'),action});
  refresh();say(action);
}
function say(t){clearTimeout(timer);$('toast').hidden=false;$('toast').textContent=t;timer=setTimeout(()=>$('toast').hidden=true,3300)}
function button(action,title,id='',style='compact'){return '<button type="button" class="'+style+'" data-do="'+action+'" data-id="'+esc(id)+'">'+esc(title)+'</button>'}
function box(title,descr,links=''){return '<div class="box"><b>'+esc(title)+'</b><p>'+esc(descr)+'</p><div class="toolbar">'+links+'</div></div>'}
function jump(to){page=to;$('query').value='';$('filter').value='';refresh();window.scrollTo(0,0)}
function switchChannel(id){
  channel=id;$('channel').value=id;
  $('country').value='NL';$('post').value='';$('coupon').checked=false;$('pickup').checked=false;$('rest').checked=false;$('expense').value='';
  resetVat();jump('zones');
}
function issues(z,i){
  if(z.enabled===false)return ['off'];
  const codes=inspect(z);
  if(channel==='finalvit'&&snapshot.nlReview&&countries(z).includes('NL'))codes.unshift('nl');
  if(countries(z).some(c=>taxes[c]==null))codes.unshift('vat_unknown');
  if(z.id&&zones().slice(0,i).some(b=>b.enabled!==false&&!pc(b).length&&countries(z).some(c=>countries(b).includes(c))))codes.unshift('shadow');
  return codes;
}
const countBy=(zs,reason)=>zs.filter((z,i)=>issues(z,i).includes(reason)).length;
function refresh(){
  $('pageTitle').textContent=pages[page][0];$('subtitle').textContent=pages[page][1];
  document.querySelectorAll('[data-page]').forEach(b=>b.classList.toggle('active',b.dataset.page===page));
  const zs=zones(),external=state().manager==='external';
  $('manager').value=state().manager;
  $('new').disabled=external;
  $('source').innerHTML='<b>Concept · alleen lokaal</b>'+(channel==='finalvit'?(snapshot.synthetic?'Voorbeelddata · ':'Bron WooCommerce · ')+snapshot.date.split('-').reverse().join('-'):external?'Geen externe tarieven opgehaald':zs.length?'Eigen concept · geen koppeling':'Nog geen verzendzones');
  const stats=[[zs.length,'Zones'],[new Set(zs.flatMap(countries)).size,'Landen'],[zs.flatMap(z=>z.methods).length,'Methoden'],[countBy(zs,'overlap'),'Overlap']];
  $('stats').innerHTML=stats.map(([n,s],i)=>'<div><b class="'+(i===3&&n?'warn':'')+'">'+n+'</b>'+s+'</div>').join('');
  $('stats').hidden=page==='channels'||page==='history';
  const keep=$('country').value||'NL';
  const landList=[...allowed].sort((a,b)=>label(a).localeCompare(label(b),'nl'));
  const local=new Set(zs.filter(z=>z.enabled!==false).flatMap(countries));
  const options=sorted=>sorted.map(c=>opt(c,label(c)+' · '+c,c===keep)).join('');
  $('country').innerHTML=(local.size?'<optgroup label="Eigen zones">'+options(landList.filter(c=>local.has(c)))+'</optgroup>':'')+'<optgroup label="Overige landen">'+options(landList.filter(c=>!local.has(c)))+'</optgroup>';
  $('restbox').hidden=!zs.some(z=>z.id===0);
  calculate();draw();
}
function draw(){
  const zs=zones(), filter=$('filter').value, q=$('query').value.toLowerCase().trim();
  $('actions').hidden=page!=='zones'||!zs.length;
  let html='';
  if(page==='channels'){
    for(const [id,list] of Object.entries(groups)){
      const feed=id==='feeds';
      html+='<div class="box"><b>'+esc(groupTitles[id])+' · '+list.length+'</b><p>'+(feed?'Lezen later gepubliceerde tarieven van het verkoopkanaal. Geen eigen kassa.':'Kies een kanaal om diens concept te openen.')+'</p>'+list.map(x=>feed?'<span class="pill pick">'+esc(x.name)+'</span>':button('scope',x.name+(models[x.id]?.zones.length?' · '+models[x.id].zones.length:''),x.id,'pick'+(x.id===channel?' active':''))).join(' ')+'</div>';
    }
  }else if(page==='history'){
    html+=box('Wijzigingen voor '+sales.find(x=>x.id===channel).name,'Bewaar een nieuw bestand om later verder te werken. Ongedaan maken kan binnen dit venster.',historyById[channel]?.length?button('undo','Laatste stap ongedaan maken'):'');
    html+=state().log.map(x=>box(x.action,x.when)).join('')||box('Nog geen wijzigingen','Aanpassingen blijven gescheiden per kanaal.');
  }else if(page==='review'){
    if(channel==='finalvit'&&snapshot.nlReview)html+=box('Nederland · verschil in bezorgkosten',snapshot.nlReview,button('scenario','Test Nederland','NL'));
    if(state().manager==='external')html+=box('Externe afhandeling','Bevestig per markt de contracttarieven, valuta, afleverbelofte en wie de zending verzorgt.');
    const checks={overlap:['Meerdere regels op één gewicht','Gelijke grenzen zijn inclusief. De bron rondt bij gehele grenzen af op kilo’s. Test ook 1.500 en 2.499 gram.'],weight_limit:['Bovengrens','Boven de laatste passende staffel ontbreekt een tarief.'],vat_unknown:['Btw ontbreekt','Voer een proefpercentage in. Leg eerst de juiste fiscale behandeling vast.'],gap:['Geen aansluitende staffels','Controleer de onder- en bovengrenzen.'],shadow:['Eerdere landzone','Een eerdere zone vangt minstens één land af. Controleer de prioriteit.'],rest:['Overige bestemmingen','Houd deze zone buiten de verkoop totdat expliciet per land is vastgesteld waar levering mogelijk is.'],no_method:['Geen actieve methode','Deze bestemming biedt geen verzendkeuze.'],invalid:['Ongeldige instelling','Herstel de invoer.']};
    for(const [key,[title,descr]] of Object.entries(checks)){
      const relevant=zs.filter((z,i)=>issues(z,i).includes(key));
      if(relevant.length)html+=box(title+' · '+relevant.length,descr,relevant.map(z=>button('reviewZone',countries(z).join(' / ')||'Rest',z.id)).join(''));
    }
    html+=box('Controle vóór publicatie','Controleer landtoegang, belastingmix, vervoerderscontract, pakketlimieten, afhaalpunten en aanlevering aan marktplaats of feed. Het concept kan niets publiceren.');
  }else if(!zs.length){
    html='<div class="empty"><h3>'+(state().manager==='external'?'Tarieven van het platform':'Nieuwe verzendafspraken')+'</h3><p>'+(state().manager==='external'?'Zonder bevestigde koppeling blijft de berekening uit. Kies eigen beheer als je zelf verzendt.':'Begin met één zone of maak een onafhankelijke kopie van de oorspronkelijke FinalVit-zones. Wijzigingen gelden alleen hier.')+'</p>'+(state().manager==='external'?'':button('copy','Kopieer oorspronkelijke zones'))+'</div>';
  }else{
    let rows='';
    zs.forEach((z,i)=>{
      const codes=issues(z,i);
      if(filter&&!codes.includes(filter)&&!z.methods.some(m=>m.method_id===filter))return;
      const lands=countries(z), postcodes=pc(z);
      if(q&&![name(z),...lands,...lands.map(label),...postcodes,...z.methods.map(m=>m.title)].join(' ').toLowerCase().includes(q))return;
      const lead=z.methods.find(m=>m.enabled);
      const s=lead?.settings||{};
      const type=lead?types[lead.method_id]:'Geen';
      const sub=s.rules?s.rules.length+' staffels':lead?.method_id==='free_shipping'?'Voorwaarden':lead?money(Math.round(100*Number(s.cost||0)))+(s.tax_status==='none'?'':s.prices_include_tax==='yes'?' incl.':' excl.'):'';
      const flag=codes.find(x=>x!=='whole_kg');
      rows+='<button type="button" data-do="edit" data-id="'+esc(z.id)+'" class="row'+(focus===z.id?' focus':'')+'"><span><b>'+esc(name(z))+'</b><em>'+esc(lands.join(' · ')||'Restzone')+(postcodes.length?' · '+esc(postcodes.join(', ')):'')+'</em></span><span>'+esc(type)+(z.methods.length>1?' + '+(z.methods.length-1):'')+'<em>'+esc(sub)+'</em></span><span class="pill '+(!flag?'good':flag==='off'||flag==='rest'?'':'warn')+'">'+esc(flag==='vat_unknown'?'Btw check':messages[flag]||'Concept')+'</span><span class="arrow">›</span></button>';
    });
    html='<div class="row head"><span>Zone en landen</span><span>Methode</span><span>Controle</span><span></span></div>'+(rows||'<div class="empty">Geen zones gevonden. '+button('clear','Wis filters')+'</div>');
  }
  $('content').innerHTML=html;
}
function resetVat(){$('vat').value=taxes[$('country').value]??''}
const cents=id=>$(id).value===''?null:Math.round($(id).valueAsNumber*100);
const line=(key,val,big=false)=>'<div class="summary"><span>'+esc(key)+'</span>'+(big?'<strong>':'<b>')+esc(val)+(big?'</strong>':'</b>')+'</div>';
const notice=t=>'<div class="notice">'+esc(t)+'</div>';
function calculate(){
  const country=$('country').value, before=cents('total'), discount=cents('discount');
  const input={country,channel,postcode:$('post').value,grams:$('grams').value===''?null:$('grams').valueAsNumber,before,gross:before-discount,coupon:$('coupon').checked,pickup:$('pickup').checked,allowRest:$('rest').checked,vat:$('vat').value===''?null:$('vat').valueAsNumber};
  const invalid=before===null||discount===null||discount>before||[...$('calculator').querySelectorAll('input')].some(x=>!x.validity.valid);
  const external=state().manager==='external';
  const result=external||invalid?{zoneId:null,issues:[external?'external':'invalid'],options:[]}:quote(zones(),input);
  focus=result.zoneId;
  document.querySelectorAll('.row[data-id]').forEach(el=>el.classList.toggle('focus',el.dataset.id===String(focus)));
  const zone=zones().find(z=>z.id===focus);
  let html=zone?'<p>'+button('edit',name(zone)+' ›',focus,'link')+'</p>':'';
  const alerts=result.issues.map(x=>x==='overlap'?'Twee of meer staffels tellen tegelijk mee. Controleer de som vóór gebruik.':messages[x]);
  if(focus===0&&input.allowRest)alerts.push('Alleen rekenvoorbeeld. Geen toestemming voor levering.');
  for(const o of result.options){
    const method=zone.methods.find(m=>m.instance_id===o.instance_id);
    const expense=cents('expense');
    html+='<div class="result"><small>'+esc(o.title)+'</small>';
    html+=line('Artikelen na korting',money(input.gross));
    if(o.matches.length)html+=line('Staffel '+o.matches.map(i=>i+1).join(' + '),money(o.base)+(method.settings.prices_include_tax==='yes'?' incl.':' basis'));
    html+=line('Verzending incl. btw',money(o.cents),true);
    if(expense!=null)html+=line('Verschil excl. btw',money(o.net==null?null:o.net-expense));
    html+=line(result.issues.length?'Voorbeeldtotaal':'Totaal incl. btw',money(o.cents==null?null:input.gross+o.cents))+'</div>';
  }
  if(snapshot.nlReview&&country==='NL'&&channel==='finalvit'&&result.options.some(o=>o.cents>0)&&!input.pickup)alerts.push(snapshot.nlReview);
  if(zone&&!input.pickup&&inspect(zone).includes('whole_kg')&&input.grams!=null)html+='<p>Afgerond gewicht in deze berekening · '+Math.round(input.grams/1000)+' kg</p>';
  if(zone&&!input.pickup&&inspect(zone).includes('overlap')&&!result.issues.includes('overlap'))html+='<p class="warn">De gewichtstabel bevat overlappende grenzen.</p>';
  if(!invalid&&!external&&channel==='finalvit'&&!input.pickup&&zone&&focus!==0){
    const original=quote(snapshot.zones,{...input,allowRest:false});
    const oldRate=original.options.length===1?original.options[0].cents:null;
    const updated=result.options.length===1?result.options[0].cents:null;
    if(oldRate!=null&&updated!=null&&(oldRate!==updated||original.issues.length||result.issues.length)){
      const delta=updated-oldRate;
      html+='<div class="compare"><b>Vergelijk met de oorspronkelijke regels</b>'+line('WooCommerce in deze proef',money(oldRate))+line('Verschil per pakket',(delta>0?'+':'')+money(delta))+(original.issues.includes('overlap')?'<p>De oorspronkelijke som bevat meerdere staffels.</p>':'')+'</div>';
    }
  }
  $('out').innerHTML=html+alerts.map(notice).join('');
}

let sequence=0;
function freshId(){return 'draft-'+Date.now()+'-'+(++sequence)}
function openZone(id){
  at=id==null?-1:zones().findIndex(z=>String(z.id)===String(id));
  if(at<0&&id!=null)return;
  editing=at<0?{id:freshId(),channel,name:'',locations:[],methods:[]}:structuredClone(zones()[at]);
  const rest=editing.id===0;
  $('editTitle').textContent=at<0?'Zone toevoegen':name(editing);
  $('zoneName').value=rest?'Overige bestemmingen':editing.name;
  $('priority').max=zones().filter(z=>z.id!==0).length+(at===-1?1:0);
  $('priority').value=at<0?$('priority').max:at+1;
  $('lands').value=countries(editing).join(', ');
  $('codes').value=pc(editing).join(', ');
  for(const id of ['priority','lands','codes','zoneName'])$(id).disabled=rest;
  $('active').checked=editing.enabled!==false;
  $('errors').textContent='';
  methods();
  $('edit').showModal();$('edit').scrollTop=0;
}
const rule=()=>({conditions:[{condition_id:'weight',min:'0.000',max:''}],cost_per_order:'',additional_costs:[],special_action:''});
function addMethod(){
  const kind=$('method').value;
  const settings=kind==='free_shipping'?{requires:'min_amount',min_amount:'',ignore_discounts:'no'}:kind==='flexible_shipping_single'?{rules:[rule()],method_calculation_method:'sum',cart_calculation:'package',tax_status:'taxable',prices_include_tax:'no'}:{cost:kind==='local_pickup'?'0':'',tax_status:'taxable',prices_include_tax:'no'};
  editing.methods.push({instance_id:freshId(),method_id:kind,title:types[kind],settings,enabled:true});
  methods();$('add').scrollIntoView({block:'center'});
}
function field(key,title,value='',kind='number',step='.01',required=false){
  return '<label>'+esc(title)+'<input data-field="'+key+'" type="'+kind+'" '+(kind==='number'?'min="0" step="'+step+'" max="90000000"':'maxlength="70"')+(required?' required':'')+' value="'+esc(value)+'"></label>';
}
function list(key,title,options,value){
  return '<label>'+esc(title)+'<select data-field="'+key+'">'+Object.entries(options).map(([v,t])=>opt(v,t,v===value)).join('')+'</select></label>';
}
function methods(){
  $('methods').innerHTML=editing.methods.map((m,i)=>{
    const s=m.settings, flex=m.method_id==='flexible_shipping_single';
    let html='<div class="method" data-index="'+i+'"><div class="between"><label class="check"><input type="checkbox" data-field="enabled" '+(m.enabled?'checked':'')+'>'+types[m.method_id]+'</label>'+button('drop','Verwijder',i,'link')+'</div><div class="fields">'+field('title','Naam of vervoerder',m.title,'text','',true);
    if(m.method_id==='free_shipping'){
      html+=list('requires','Voorwaarde',{'':'Altijd',coupon:'Gratisverzendbon',min_amount:'Minimum bedrag',either:'Bedrag óf bon',both:'Bedrag én bon'},s.requires)+field('min_amount','Drempel incl. btw (€)',s.min_amount)+list('ignore_discounts','Bedrag vergelijken',{no:'Na korting',yes:'Vóór korting'},s.ignore_discounts);
    }else{
      html+=list('tax','Tarief invoeren',{ex:'Exclusief btw',inc:'Inclusief btw',none:'Geen btw berekenen'},s.tax_status==='none'?'none':s.prices_include_tax==='yes'?'inc':'ex');
      if(!flex)html+=field('cost','Kosten (€)',s.cost,'number','.01',true);
      else html+=field('method_free_shipping','Gratis vanaf (€)',s.method_free_shipping);
    }
    html+='</div>';
    if(flex){
      html+=s.rules.map((r,j)=>'<div class="slab" data-index="'+j+'">'+field('min','Vanaf kg',r.conditions[0].min,'number','.001')+field('max','T/m kg',r.conditions[0].max,'number','.001')+field('cost_per_order','Kosten (€)',r.cost_per_order,'number','.01',true)+button('removeTier','−',i+'-'+j)+'</div>').join('');
      html+='<div class="toolbar">'+button('addTier','+ Staffel',i);
      if(inspect({methods:[m]}).includes('overlap')&&s.rules.length===2&&s.rules[0].conditions[0].max==='2'&&s.rules[1].conditions[0].min==='2')html+=button('boundary','Probeer tweede vanaf 2,001 kg',i,'link');
      html+='</div><p class="hint">Beide grenzen tellen mee. Laat de bovengrens leeg voor onbeperkt. Hele kilo’s in alle regels laten het gewicht afronden. Gebruik drie decimalen voor grammen.</p>';
    }
    const detail=['min_grams','max_grams','min_total','max_total'].some(k=>s[k]!=null);
    html+='<details '+(detail?'open':'')+'><summary>Extra grenzen voor deze methode</summary><div class="fields">'+field('min_grams','Vanaf gram',s.min_grams,'number','1')+field('max_grams','T/m gram',s.max_grams,'number','1')+field('min_total','Vanaf orderwaarde (€)',s.min_total==null?'':s.min_total/100)+field('max_total','T/m orderwaarde (€)',s.max_total==null?'':s.max_total/100)+'</div></details></div>';
    return html;
  }).join('')||'<p class="notice">Voeg een methode toe. Een zone zonder methode blokkeert bezorging.</p>';
  advisory();
}
function advisory(){
  const warnings=inspect(editing).filter(k=>!['whole_kg','invalid','no_method'].includes(k)).map(k=>messages[k]);
  $('errors').textContent=warnings.length?'Controle nodig · '+warnings.join(' · '):'';
}
function change(e){
  const el=e.target,k=el.dataset.field;
  if(!k)return;
  const m=editing.methods[el.closest('.method').dataset.index],s=m.settings;
  const slab=el.closest('.slab');
  if(slab){
    const row=s.rules[slab.dataset.index];
    if(k==='cost_per_order')row[k]=el.value;
    else row.conditions[0][k]=el.value;
  }else if(k==='tax'){
    s.tax_status=el.value==='none'?'none':'taxable';
    s.prices_include_tax=el.value==='inc'?'yes':'no';
  }else if(k==='title')m.title=el.value;
  else if(k==='enabled')m.enabled=el.checked;
  else if(/^(min|max)_(total|grams)$/.test(k)){
    if(el.value==='')delete s[k];else s[k]=k.endsWith('total')?Math.round(el.valueAsNumber*100):el.valueAsNumber;
  }else s[k]=el.value;
  advisory();
}
const split=v=>[...new Set(v.toUpperCase().split(/[,\n]+/).map(x=>x.trim()).filter(Boolean))];
function save(e){
  e.preventDefault();
  const fail=text=>$('errors').textContent=text;
  if(editing.id!==0){
    const cs=split($('lands').value),codes=split($('codes').value);
    if(!cs.length||cs.some(c=>!/^[A-Z]{2}$/.test(c)||!allowed.has(c)))return fail('Vul geldige landcodes in, bijvoorbeeld NL, BE of DE.');
    for(const c of codes){
      const t=c.replace(/[ -]/g,''),range=t.match(/^(\d{1,12})\.\.\.(\d{1,12})$/);
      if(range?Number(range[2])<Number(range[1]):!/^[A-Z0-9]+\*?$/.test(t))return fail('Controleer de postcodes, bijvoorbeeld 1234 AB, 10* of 2000...2999.');
    }
    editing.name=$('zoneName').value.trim();
    if(!editing.name)return fail('Geef deze zone een naam.');
    editing.locations=[...cs.map(code=>({type:'country',code})),...codes.map(code=>({type:'postcode',code}))];
  }
  editing.enabled=$('active').checked;
  editing.methods.forEach((m,i)=>m.order=i);
  for(const m of editing.methods){
    if(!m.title.trim())return fail('Vul voor elke methode een naam in.');
    if(m.method_id==='free_shipping'&&['min_amount','either','both'].includes(m.settings.requires)&&!String(m.settings.min_amount??'').trim())return fail('Vul het minimumbedrag voor gratis verzending in.');
    if(inspect({methods:[{...m,enabled:true}]}).some(c=>['invalid','unsupported'].includes(c)))return fail('Controleer alle bedragen en grenzen. De bovengrens mag niet lager zijn dan de ondergrens.');
  }
  logBefore();
  if(at>=0)zones().splice(at,1);
  zones().splice(editing.id===0?zones().length:Number($('priority').value)-1,0,editing);
  zones().forEach((z,i)=>z.order=i);
  $('edit').close();$('query').value='';$('filter').value='';page='zones';
  record(name(editing)+(at===-1?' toegevoegd':' aangepast'));
}
const allowed=new Set(('AD AE AF AG AI AL AM AO AQ AR AS AT AU AW AX AZ BA BB BD BE BF BG BH BI BJ BL BM BN BO BQ BR BS BT BV BW BY BZ CA CC CD CF CG CH CI CK CL CM CN CO CR CU CV CW CX CY CZ DE DJ DK DM DO DZ EC EE EG EH ER ES ET FI FJ FK FM FO FR GA GB GD GE GF GG GH GI GL GM GN GP GQ GR GS GT GU GW GY HK HM HN HR HT HU ID IE IL IM IN IO IQ IR IS IT JE JM JO JP KE KG KH KI KM KN KP KR KW KY KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MF MG MH MK ML MM MN MO MP MQ MR MS MT MU MV MW MX MY MZ NA NC NE NF NG NI NL NO NP NR NU NZ OM PA PE PF PG PH PK PL PM PN PR PS PT PW PY QA RE RO RS RU RW SA SB SC SD SE SG SH SI SJ SK SL SM SN SO SR SS ST SV SX SY SZ TC TD TF TG TH TJ TK TL TM TN TO TR TT TV TW TZ UA UG UM US UY UZ VA VC VE VG VI VN VU WF WS YE YT ZA ZM ZW').split(' '));
function backup(){
  const payload=JSON.stringify({snapshot,groups,taxes,draft:{models,channel}}).replaceAll('<','\\u003c');
  const html=template.replace(/(<script id="data" type="application\/json">)[\s\S]*?(<\/script>)/,(_,start,end)=>start+payload+end);
  const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([html],{type:'text/html;charset=utf-8'}));
  a.download='Holomed-verzendconcept-'+new Date().toISOString().slice(0,10)+'.html';a.click();setTimeout(()=>URL.revokeObjectURL(a.href),2000);
  say('Open het gedownloade bestand om later verder te werken.');
}
function scenario(country,grams){
  $('country').value=country;resetVat();$('post').value='';$('grams').value=grams;$('total').value='44.50';$('discount').value='0';$('pickup').checked=false;$('coupon').checked=false;$('rest').checked=false;$('expense').value='';
  jump('zones');$('calculator').scrollIntoView({block:'nearest'});
}
document.addEventListener('click',e=>{
  const b=e.target.closest('button');
  if(!b)return;
  const {page:to,do:action,id}=b.dataset;
  if(to)jump(to);
  if(!action)return;
  switch(action){
    case 'edit':openZone(id);break;
    case 'drop':editing.methods.splice(+id,1);methods();break;
    case 'addTier':editing.methods[+id].settings.rules.push(rule());methods();break;
    case 'removeTier':{const [a,j]=id.split('-').map(Number);editing.methods[a].settings.rules.splice(j,1);methods();break}
    case 'boundary':{
      const t=editing.methods[+id].settings.rules;
      if(t.length===2&&t[0].conditions[0].max==='2'&&t[1].conditions[0].min==='2')t[1].conditions[0].min='2.001';
      methods();break;
    }
    case 'scope':switchChannel(id);break;
    case 'scenario':scenario(id,1000);break;
    case 'reviewZone':{
      const z=zones().find(x=>String(x.id)===id);
      if(!z)break;
      if(inspect(z).includes('overlap'))scenario(countries(z)[0],2000);else openZone(id);
      break;
    }
    case 'clear':jump('zones');break;
    case 'undo':if(historyById[channel]?.length){models[channel]=historyById[channel].pop();refresh();say('Laatste wijziging teruggedraaid.')}break;
    case 'copy':if(!zones().length&&state().manager==='self'){
      logBefore();state().zones=structuredClone(snapshot.zones).map(z=>({...z,channel}));
      record('Oorspronkelijke zones van FinalVit gekopieerd');
    }break;
  }
});
$('country').onchange=()=>{resetVat();$('post').value='';$('rest').checked=false;calculate()};
$('calculator').oninput=calculate;
$('channel').innerHTML=Object.entries(groups).filter(([id])=>id!=='feeds').map(([id,list])=>'<optgroup label="'+esc(groupTitles[id])+'">'+list.filter(x=>x.type==='sales').map(x=>opt(x.id,x.name,channel===x.id)).join('')+'</optgroup>').join('');
$('channel').onchange=e=>switchChannel(e.target.value);
$('manager').onchange=e=>{logBefore();state().manager=e.target.value;record('Verzending via '+e.target.selectedOptions[0].textContent)};
$('query').oninput=draw;$('filter').onchange=draw;
$('new').onclick=()=>openZone();
$('form').onsubmit=save;$('methods').oninput=change;
$('method').innerHTML=Object.entries(types).map(([k,t])=>opt(k,t)).join('');
$('add').onclick=addMethod;$('close').onclick=$('cancel').onclick=()=>$('edit').close();
$('backup').onclick=backup;
refresh();resetVat();calculate();
