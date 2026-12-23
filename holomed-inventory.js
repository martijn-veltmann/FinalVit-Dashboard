/* Native, local-only inventory controls. No external publication. */
(function(){
"use strict";
let options,hover=null,hoverTimer=null,dialog=null,pending=false,previewSeq=0;
const t=(nl,en,de)=>options.t(nl,en,de);
const e=(tag,text,cls)=>{const a=document.createElement(tag);if(text!==null&&text!==undefined)a.textContent=String(text);if(cls)a.className=cls;return a};
const n=(tag,cls,...children)=>{const a=e(tag,null,cls);a.append(...children.filter(x=>x!=null));return a};
const btn=(text,fn,cls="")=>{const b=e("button",text,cls);b.type="button";b.onclick=fn;return b};
const muted=v=>e("div",v,"hc-muted");
const dash=v=>v===null||v===undefined?"—":String(v);
const qty=v=>{if(v.trim()==="")return null;if(!/^\d+$/.test(v)||!Number.isSafeInteger(Number(v))||Number(v)>100000000)throw Error("invalid_selection");return Number(v)};
const names=()=>({central:"Holomed",websites:t("Eigen websites","Own websites","Eigene Websites"),marketplaces:t("Marktplaatsen","Marketplaces","Marktplätze"),wholesale:t("Groothandel / B2B","Wholesale / B2B","Großhandel / B2B"),other:t("Overige kanalen","Other channels","Sonstige Kanäle")});
const sourceName=s=>({manual:t("Handmatig","Manual","Manuell"),exact:"Exact",review:t("Koppeling gewijzigd · voorraad controleren","Mapping changed · check stock","Zuordnung geändert · Bestand prüfen"),legacy:t("Eerdere invoer · niet gevalideerd","Earlier entry · unverified","Frühere Eingabe · ungeprüft"),unknown:t("Onbekend","Unknown","Unbekannt")})[s]||dash(s);
function dateLabel(s){if(!s)return "—";const d=new Date(s.replace(" ","T")+"Z");return Number.isNaN(d.valueOf())?s:d.toLocaleString(t("nl-NL","en-GB","de-DE"),{dateStyle:"short",timeStyle:"short"})}
function errorText(err){return err?.message==="inventory_mapping_duplicate"?t("Dit Holomed-artikel heeft al een Exact-code. Corrigeer of ontkoppel de andere regel eerst.","This Holomed item already has an Exact code. Correct or unlink the other row first.","Dieser Holomed-Artikel hat bereits einen Exact-Code. Andere Zeile zuerst korrigieren oder lösen."):err?.message==="inventory_conflict"?t("De voorraad of instellingen zijn gewijzigd. Open opnieuw en controleer de actuele gegevens.","Stock or settings changed. Reopen and check the current values.","Bestand oder Einstellungen wurden geändert. Erneut öffnen und prüfen."):err?.message==="invalid_selection"?t("Controleer de aantallen, peildatum en kolomkeuze.","Check quantities, snapshot date and column selection.","Mengen, Stichtag und Spaltenauswahl prüfen."):t("Actie niet uitgevoerd. Probeer opnieuw.","Action not completed. Try again.","Aktion nicht ausgeführt. Erneut versuchen.")}
async function request(action=null,id=null,mapping=false){
 const r=await options.request("inventory.php"+(mapping?"?mapping=1":id?"?id="+encodeURIComponent(id):""),action?{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/json","X-HOLOMED-Request":"inventory-v1"},body:JSON.stringify(action)}:{cache:"no-store",credentials:"same-origin"});
 let d;try{d=await r.json()}catch{throw Error("inventory_unavailable")}
 if(!r.ok)throw Error(d.error||"inventory_unavailable");return d
}
function scopeName(scope,groups){if(scope==="central")return "Holomed";if(scope.startsWith("group:"))return names()[scope.slice(6)]||scope;return Object.values(groups).flat().find(c=>c.id===scope.slice(8))?.name||scope}
function calc(quantity,rules,scope,parent){if(quantity===null||quantity===undefined)return null;return Math.min(quantity,rules[scope]?.ceiling??Infinity,parent?rules[parent]?.ceiling??Infinity:Infinity)}
function unitName(u){return [(u.attributes||[]).map(a=>a.option).filter(Boolean).join(" / "),u.sku].filter(Boolean).join(" · ")||t("Standaard","Standard","Standard")}
function hideHover(){clearTimeout(hoverTimer);hoverTimer=null;previewSeq++;hover?.remove();hover=null}
function placeHover(anchor,panel){
 const rect=anchor.getBoundingClientRect();const width=Math.min(410,innerWidth-24);
 panel.style.width=width+"px";panel.style.left=Math.max(12,Math.min(innerWidth-width-12,rect.right-width))+"px";
 panel.style.top=Math.max(12,Math.min(innerHeight-panel.offsetHeight-12,rect.bottom+8))+"px"
}
async function showHover(anchor,p,u){
 if(dialog?.open||!anchor.isConnected)return;
 hideHover();const seq=++previewSeq;
 const panel=n("div","hi-hover",e("strong",p.name),muted(t("Voorraad ophalen…","Loading stock…","Bestand laden…")));
 panel.setAttribute("role","tooltip");document.body.append(panel);hover=panel;placeHover(anchor,panel);
 try{
  const v=await request(null,p.id);if(seq!==previewSeq||hover!==panel||!anchor.isConnected)return;
  const items=u?v.units.filter(x=>x.id===u.id):v.units;
  const total=items.length&&items.every(x=>x.quantity!==null)?items.reduce((a,x)=>a+x.quantity,0):null;
  const validFree=items.filter(x=>x.free?.quantity!==null&&x.free?.quantity!==undefined),dates=new Set(validFree.map(x=>x.free.as_of)),freeTotal=items.length&&validFree.length===items.length&&dates.size===1?validFree.reduce((a,x)=>a+x.free.quantity,0):null;
  panel.replaceChildren(n("div","hi-hover-top",e("strong",t("Exact · vrije voorraad","Exact · free stock","Exact · freier Bestand")),e("strong",dash(freeTotal))),muted(freeTotal!==null?dateLabel(validFree[0].free.as_of):validFree.length?validFree.length+"/"+items.length+" "+t("artikelen met Exact-voorraad","items with Exact stock","Artikel mit Exact-Bestand"):t("Nog geen vrije voorraad ingelezen","No free stock imported yet","Noch kein freier Bestand importiert")),n("div","hi-hover-row",e("span",t("Fysieke voorraad Holomed","Physical Holomed stock","Physischer Holomed-Bestand")),e("strong",dash(total))),muted(t("Kanaallimieten hieronder zijn gebaseerd op fysieke voorraad.","Channel limits below are based on physical stock.","Kanallimits basieren unten auf physischem Bestand.")));
  if(items.length===1){
   const item=items[0];panel.append(muted(sourceName(item.provenance.source)+" · "+dateLabel(item.provenance.as_of)));
   for(const [g,list] of Object.entries(v.groups)){
    if(!list.length)continue;const scope="group:"+g,val=calc(item.quantity,item.rules,scope,null);
    panel.append(n("div","hi-hover-row",e("span",names()[g]),e("span",(item.rules[scope]?.ceiling==null?"∞ · ":"")+dash(val))));
    for(const c of list.filter(c=>v.product.channels.includes(c.id))){
     panel.append(n("div","hi-hover-row hi-hover-child",e("span",c.name),e("span",(item.rules["channel:"+c.id]?.ceiling==null?"∞ · ":"")+dash(calc(item.quantity,item.rules,"channel:"+c.id,scope)))))
    }
   }
  }else if(items.length>1)panel.append(muted(items.length+" "+t("artikelen · open voor details per variant","items · open for details by variant","Artikel · für Varianten öffnen")));
  if(v.alerts.length)panel.append(e("div",v.alerts.length+" "+t("voorraadwaarschuwingen","stock alerts","Bestandswarnungen"),"hi-warning"));
  panel.append(muted(t("Klik op het aantal om te beheren.","Click the quantity to manage.","Zum Verwalten auf die Menge klicken.")));placeHover(anchor,panel)
 }catch{if(seq===previewSeq&&hover===panel)panel.append(muted(t("Voorraad niet bereikbaar.","Stock unavailable.","Bestand nicht verfügbar.")))}
}
function attach(config,wrap,p,u=null){
 options=config;
 const trigger=wrap.querySelector(".hc-stock-number");
 if(!trigger)return;
 trigger.addEventListener("mouseenter",()=>{clearTimeout(hoverTimer);hoverTimer=setTimeout(()=>void showHover(trigger,p,u),180)});
 trigger.addEventListener("mouseleave",hideHover);
 trigger.addEventListener("blur",hideHover);
 trigger.addEventListener("click",()=>{hideHover();void open(config,p,u)});
}
function numberInput(value,label){const a=e("input");a.type="number";a.min="0";a.max="100000000";a.step="1";a.inputMode="numeric";a.value=value==null?"":String(value);a.placeholder="—";a.setAttribute("aria-label",label);return a}
function createDialog(title,cls){
 const d=e("dialog",null,cls);const h=e("h2",title);h.id="hi-dialog-title";d.setAttribute("aria-labelledby",h.id);
 const close=btn("×",()=>{if(!pending)d.close()},"hc-stock-close");close.setAttribute("aria-label",t("Sluiten","Close","Schließen"));
 d.append(n("div","hc-stock-heading",h,close));d.addEventListener("cancel",ev=>{if(pending)ev.preventDefault()});
 d.addEventListener("close",()=>{d.remove();if(dialog===d)dialog=null});document.body.append(d);dialog=d;d.showModal();return d
}
function lock(d,on){pending=on;for(const x of d.querySelectorAll("button,input,select")){if(on){x.dataset.hiDisabled=String(x.disabled);x.disabled=true}else{x.disabled=x.dataset.hiDisabled==="true";delete x.dataset.hiDisabled}}}
async function open(config,p,u=null){
 options=config;hideHover();if(pending||dialog?.open)return;
 pending=true;let v;try{v=await request(null,p.id)}catch(err){config.notify?.(errorText(err));return}finally{pending=false}
 const items=u?v.units.filter(x=>x.id===u.id):v.units;
 if(!items.length){config.notify?.(t("Geen actief artikel gevonden.","No active item found.","Kein aktiver Artikel gefunden."));return}
 const d=createDialog(t("Voorraadbeheer","Inventory management","Bestandsverwaltung"),"hi-stock-dialog");
 d.append(e("strong",v.product.name),muted(t("Holomed is leidend. ∞ volgt de centrale voorraad of de limiet van de groep. Limieten zijn geen gereserveerde aantallen.","Holomed is the source. ∞ follows central stock or the group ceiling. Ceilings are not reserved quantities.","Holomed ist führend. ∞ folgt Zentralbestand oder Gruppenlimit. Limits sind keine reservierten Mengen.")));
 const body=e("div",null,"hi-editor");d.append(body);let isDirty=()=>false,lastUnit=items[0].id;
 const chooser=e("select");chooser.setAttribute("aria-label",t("Artikel of variant","Item or variant","Artikel oder Variante"));
 for(const item of items){const o=e("option",unitName(item));o.value=item.id;chooser.append(o)}
 if(items.length>1)d.insertBefore(n("label","hi-variant-select",e("span",t("Artikel / variant","Item / variant","Artikel / Variante")),chooser),body);
 function draw(item){
  body.replaceChildren();
  const editable=v.can_edit===true;
  const current=Object.fromEntries(Object.entries(item.rules).map(([k,r])=>[k,{...r}]));
  const number=numberInput(item.quantity,t("Fysieke voorraad Holomed","Physical Holomed stock","Physischer Holomed-Bestand"));number.dataset.invQuantity="true";number.disabled=!editable;
  const min=numberInput(current.central?.threshold??null,t("Centrale melding onder","Central alert below","Zentrale Meldung unter"));min.disabled=!editable;
  const provenance=muted(sourceName(item.provenance.source)+" · "+dateLabel(item.provenance.as_of));
  body.append(n("div","hi-metrics",n("label","",e("span",t("Fysieke voorraad","Physical stock","Physischer Bestand")),number,provenance),n("label","",e("span",t("Melding onder","Alert below","Meldung unter")),min),n("div","hi-reserve",e("span",t("Reserveringen","Reservations","Reservierungen")),e("strong","—"),muted(t("Nog niet aangesloten","Not connected yet","Noch nicht verbunden")))));
  if(item.free)body.append(n("div","hi-free-observation",e("strong",t("Vrije voorraad Exact","Exact free stock","Freier Exact-Bestand")+": "+dash(item.free.quantity)),muted(dateLabel(item.free.as_of)+" · "+(item.free.status==="review"?t("Koppeling controleren","Review mapping","Zuordnung prüfen"):t("Momentopname; geen fysieke voorraad","Snapshot; not physical stock","Momentaufnahme; kein physischer Bestand")))));
  const notice=e("div",null,"hi-warning");notice.setAttribute("role","status");body.append(notice);
  const container=e("div",null,"hi-channel-groups"),sync=[],ruleInputs=[];
  const currentNumber=()=>{try{return qty(number.value)}catch{return null}};
  const currentRules=()=>{const out={};for(const x of ruleInputs){let ceiling,threshold;try{ceiling=x.inherit?null:qty(x.cap.value);threshold=qty(x.alert.value)}catch{continue}out[x.scope]={ceiling,threshold}}return out};
  function refresh(){const q=currentNumber(),r=currentRules();for(const f of sync)f(q,r);let threshold=null;try{threshold=qty(min.value)}catch{}notice.textContent=q!==null&&threshold!==null&&q<threshold?t("Centrale voorraad onder de ingestelde grens.","Central stock below the configured threshold.","Zentralbestand unter dem Grenzwert."):""}
  function ruleRow(scope,name,parent=null,selected=true,groupToggle=null){
   const r=current[scope]||{},x={scope,inherit:r.ceiling==null,cap:numberInput(r.ceiling,name+" "+t("limiet","ceiling","Limit")),alert:numberInput(r.threshold,name+" "+t("melding onder","alert below","Meldung unter"))};
   const toggle=btn(x.inherit?"∞":"↔",()=>{x.inherit=!x.inherit;if(!x.inherit&&x.cap.value==="")x.cap.value=String(currentNumber()??0);apply();refresh()},"hi-infinity");
   toggle.setAttribute("aria-label",name+" "+t("Voorraad koppelen of begrenzen","Follow or limit stock","Bestand koppeln oder begrenzen"));toggle.disabled=!editable;
   const val=e("strong","—","hi-effective"),bell=e("span","","hi-warning");
   const apply=()=>{toggle.textContent=x.inherit?"∞":"↔";toggle.setAttribute("aria-pressed",String(x.inherit));toggle.title=x.inherit?t("Volgt centrale voorraad / groepslimiet","Follows central stock / group ceiling","Folgt Zentralbestand / Gruppenlimit"):t("Eigen maximum","Own maximum","Eigenes Maximum");x.cap.hidden=x.inherit;x.cap.disabled=!editable||x.inherit;x.alert.disabled=!editable};
   x.cap.addEventListener("input",refresh);x.alert.addEventListener("input",refresh);apply();ruleInputs.push(x);
   sync.push((q,rules)=>{const a=calc(q,rules,scope,parent);val.textContent=dash(a);const threshold=rules[scope]?.threshold;bell.textContent=a!==null&&threshold!=null&&a<threshold?"!":""});
   return n("div","hi-rule-row"+(parent?" hi-rule-child":""),n("div","hi-rule-name",groupToggle||e("span",name),selected?null:muted(t("Niet geselecteerd voor dit product","Not selected for this product","Nicht für dieses Produkt ausgewählt"))),n("div","hi-cap-cell",toggle,x.cap),n("div","hi-effective-cell",bell,val),x.alert)
  }
  container.append(n("div","hi-rule-row hi-rule-header",e("span",t("Kanaal","Channel","Kanal")),e("span",t("Limiet","Ceiling","Limit")),e("span",t("Indicatie","Estimate","Indikation")),e("span",t("Melding onder","Alert below","Meldung unter"))));
  for(const [g,list] of Object.entries(v.groups)){
   if(!list.length)continue;
   const scope="group:"+g,group=n("section","hi-group"),inner=e("div",null,"hi-child-rules");inner.hidden=true;
   const toggle=btn(names()[g]+"  ⌄",()=>{inner.hidden=!inner.hidden;toggle.setAttribute("aria-expanded",String(!inner.hidden));toggle.textContent=names()[g]+(inner.hidden?"  ⌄":"  ⌃")},"hi-group-toggle");
   toggle.setAttribute("aria-expanded","false");const row=ruleRow(scope,names()[g],null,true,toggle);
   for(const c of list)inner.append(ruleRow("channel:"+c.id,c.name,scope,v.product.channels.includes(c.id)));
   group.append(row,inner);container.append(group)
  }
  body.append(container,muted(t("Indicaties zijn maxima op basis van fysieke voorraad, niet opgetelde kanaalvoorraden. Groepslimieten gelden als bovengrens per kanaal; een gezamenlijke reserveringslimiet volgt later.","Estimates are maxima based on physical stock, not summed channel stocks. Group ceilings apply to each channel; a shared reservation limit comes later.","Indikationen sind Maxima auf Basis des physischen Bestands, keine summierten Kanalbestände. Gruppenlimits gelten pro Kanal; gemeinsame Reservierung folgt.")));
  number.addEventListener("input",refresh);min.addEventListener("input",refresh);refresh();
  const history=n("details","hc-detail-block",e("summary",t("Laatste voorraadwijzigingen","Recent inventory changes","Letzte Bestandsänderungen")));
  for(const h of item.history||[]){const info=h.kind==="exact_free"?t("Vrije voorraad Exact","Exact free stock","Freier Exact-Bestand")+": "+dash(h.before?.quantity)+" → "+dash(h.after?.quantity):h.kind==="mapping"?t("Exact-koppeling gewijzigd; controleer voorraad","Exact mapping changed; check stock","Exact-Zuordnung geändert; Bestand prüfen"):h.kind==="rules"?t("Kanaalregels gewijzigd","Channel rules changed","Kanalregeln geändert"):dash(h.before?.quantity)+" → "+dash(h.after?.quantity)+" · "+sourceName(h.kind);history.append(n("div","hi-history-row",e("span",info),muted(dateLabel(h.at))))}
  if(!item.history?.length)history.append(muted(t("Nog geen historie vanaf deze release.","No history from this release yet.","Noch keine Historie ab dieser Version.")));
  body.append(history);
  const snapshot=()=>JSON.stringify([number.value,min.value,...ruleInputs.map(x=>[x.inherit,x.cap.value,x.alert.value])]);const initial=snapshot();isDirty=()=>snapshot()!==initial;
  const feedback=e("div",null,"hc-stock-feedback");feedback.setAttribute("role","status");
  const save=btn(t("Opslaan","Save","Speichern"),async()=>{
   if(!editable||pending)return;
   try{
    const quantity=qty(number.value),threshold=qty(min.value),rules={central:{ceiling:null,threshold}};
    for(const x of ruleInputs){if(!x.inherit&&x.cap.value.trim()==="")throw Error("invalid_selection");rules[x.scope]={ceiling:x.inherit?null:qty(x.cap.value),threshold:qty(x.alert.value)}}
    lock(d,true);await request({action:"save",unit:item.id,quantity,revision:item.provenance.revision,rules,rule_revision:item.rule_revision});
    feedback.textContent=t("Opgeslagen in Holomed.","Saved in Holomed.","In Holomed gespeichert.");
    lock(d,false);d.close();await config.changed?.(p.id)
   }catch(err){if(pending)lock(d,false);feedback.textContent=errorText(err)}
  },"primary hi-save");save.disabled=!editable;
  body.append(n("div","hc-actions",btn(t("Sluiten","Close","Schließen"),()=>d.close()),save),feedback);
  number.addEventListener("keydown",ev=>{if(ev.key==="Enter"&&editable){ev.preventDefault();save.click()}});
 }
 chooser.onchange=()=>{if(pending)return;if(isDirty()&&!window.confirm(t("Niet-opgeslagen wijzigingen verwerpen?","Discard unsaved changes?","Ungespeicherte Änderungen verwerfen?"))){chooser.value=lastUnit;return}lastUnit=chooser.value;draw(items.find(x=>x.id===chooser.value))};draw(items[0]);
}
// Strict CSV/TSV parser: preserve leading zeroes, quoted fields and line breaks.
function parseDelimited(text,delimiter){
 if(text.length>500000||![";",",","\t"].includes(delimiter))throw Error("invalid_selection");
 const rows=[];let row=[],cell="",quoted=false,afterQuote=false;
 const push=()=>{if(row.length>=120||cell.length>10000)throw Error("invalid_selection");row.push(cell);cell="";afterQuote=false};
 const line=()=>{push();if(row.some(v=>v.trim()!==""))rows.push(row);row=[];if(rows.length>1501)throw Error("invalid_selection")};
 text=text.replace(/^\uFEFF/,"");
 for(let i=0;i<text.length;i++){const ch=text[i];
  if(quoted){if(ch==='"'){if(text[i+1]==='"'){cell+='"';i++}else{quoted=false;afterQuote=true}}else cell+=ch;continue}
  if(ch===delimiter){push();continue}if(ch==="\n"||ch==="\r"){if(ch==="\r"&&text[i+1]==="\n")i++;line();continue}
  if(afterQuote)throw Error("invalid_selection");
  if(ch==='"'){if(cell!=="")throw Error("invalid_selection");quoted=true;continue}cell+=ch
 }
 if(quoted)throw Error("invalid_selection");if(row.length||cell!==""||afterQuote)line();
 if(rows.length<2)throw Error("invalid_selection");return rows
}
// Bounded, read-only .xlsx reader. No macros, formulas evaluated, remote relationships or external dependencies.
async function xlsxSheets(file){
 if(file.size>2*1024*1024)throw Error("invalid_selection");
 const data=new Uint8Array(await file.arrayBuffer()),dv=new DataView(data.buffer);
 const u16=i=>dv.getUint16(i,true),u32=i=>dv.getUint32(i,true);
 let end=-1;for(let i=data.length-22;i>=Math.max(0,data.length-65557);i--)if(u32(i)===0x06054b50&&i+22+u16(i+20)===data.length){end=i;break}
 if(end<0||u16(end+4)!==0||u16(end+6)!==0||u16(end+8)!==u16(end+10)||u16(end+10)>256)throw Error("invalid_selection");
 const count=u16(end+10),dir=u32(end+16),size=u32(end+12);if(dir+size!==end)throw Error("invalid_selection");
 const entries=new Map();let pos=dir,total=0;
 const decoder=new TextDecoder("utf-8",{fatal:true});
 for(let i=0;i<count;i++){
  if(pos+46>end||u32(pos)!==0x02014b50)throw Error("invalid_selection");
  const flags=u16(pos+8),method=u16(pos+10),crc=u32(pos+16),compressed=u32(pos+20),plain=u32(pos+24),nameLen=u16(pos+28),extra=u16(pos+30),comment=u16(pos+32),offset=u32(pos+42);
  if(pos+46+nameLen+extra+comment>end||flags&1||plain>5*1024*1024||compressed>file.size||![0,8].includes(method))throw Error("invalid_selection");
  const name=decoder.decode(data.subarray(pos+46,pos+46+nameLen));total+=plain;
  if(total>15*1024*1024||entries.has(name)||name.includes("..")||name.startsWith("/")||name.includes("\\"))throw Error("invalid_selection");
  entries.set(name,{offset,method,compressed,plain,crc});pos+=46+nameLen+extra+comment
 }
 async function xml(name){
  const z=entries.get(name);if(!z)throw Error("invalid_selection");
  const off=z.offset;if(off+30>dir||u32(off)!==0x04034b50)throw Error("invalid_selection");
  const start=off+30+u16(off+26)+u16(off+28);if(start+z.compressed>dir)throw Error("invalid_selection");
  let bytes=data.subarray(start,start+z.compressed);
  if(z.method===8){
   if(typeof DecompressionStream==="undefined")throw Error("xlsx_unsupported");
   const reader=new Blob([bytes]).stream().pipeThrough(new DecompressionStream("deflate-raw")).getReader();let length=0,chunks=[];
   for(;;){const r=await reader.read();if(r.done)break;length+=r.value.length;if(length>z.plain||length>5*1024*1024){await reader.cancel();throw Error("invalid_selection")}chunks.push(r.value)}
   bytes=new Uint8Array(length);let i=0;for(const part of chunks){bytes.set(part,i);i+=part.length}
  }
  if(bytes.length!==z.plain)throw Error("invalid_selection");let crc=0xffffffff;for(const byte of bytes){crc^=byte;for(let i=0;i<8;i++)crc=(crc>>>1)^((crc&1)?0xedb88320:0)}if(((crc^0xffffffff)>>>0)!==z.crc)throw Error("invalid_selection");const s=decoder.decode(bytes);
  if(/<!DOCTYPE|<!ENTITY/i.test(s))throw Error("invalid_selection");
  const doc=new DOMParser().parseFromString(s,"application/xml");if(doc.getElementsByTagName("parsererror").length)throw Error("invalid_selection");return doc
 }
 const tags=(doc,name)=>Array.from(doc.getElementsByTagNameNS("*",name));
 const wb=await xml("xl/workbook.xml"),rels=await xml("xl/_rels/workbook.xml.rels");
 const targets=new Map();for(const r of tags(rels,"Relationship")){
  const path=r.getAttribute("Target")||"";
  if(r.getAttribute("TargetMode")==="External")continue;
  const target=path.startsWith("/xl/")?path.slice(1):"xl/"+path;
  if(/^xl\/worksheets\/[A-Za-z0-9_.-]+\.xml$/.test(target))targets.set(r.getAttribute("Id"),target)
 }
 const shared=entries.has("xl/sharedStrings.xml")?tags(await xml("xl/sharedStrings.xml"),"si").map(si=>tags(si,"t").map(x=>x.textContent).join("")):[];
 const sheets=[];
 for(const sheet of tags(wb,"sheet")){
  const id=sheet.getAttributeNS("http://schemas.openxmlformats.org/officeDocument/2006/relationships","id")||sheet.getAttribute("r:id");const path=targets.get(id);
  if(!path)continue;const name=sheet.getAttribute("name")||"Sheet";
  sheets.push({name,read:async()=>{
   const doc=await xml(path),rows=[];
   for(const rr of tags(doc,"row")){
    const row=[];for(const c of tags(rr,"c")){
     const ref=c.getAttribute("r")||"",match=ref.match(/^([A-Z]{1,3})[0-9]+$/);if(!match)throw Error("invalid_selection");
     let col=0;for(const ch of match[1])col=col*26+ch.charCodeAt(0)-64;col--;if(col>=120)continue;
     const typ=c.getAttribute("t"),value=tags(c,"v")[0]?.textContent??"";
     // Formulas and errors are never used as quantities or article identifiers.
     row[col]=tags(c,"f").length||["e","b","d"].includes(typ)?"#UNSUPPORTED_CELL":typ==="s"?shared[Number(value)]??"#UNSUPPORTED_CELL":typ==="inlineStr"?tags(c,"t").map(x=>x.textContent).join(""):value;
    }
    const normalized=Array.from(row,x=>x??"");if(normalized.some(x=>x.trim()!==""))rows.push(normalized);
    if(rows.length>1501)throw Error("invalid_selection")
   }
   if(rows.length<2)throw Error("invalid_selection");return rows
  }});
 }
 if(!sheets.length||sheets.length>50)throw Error("invalid_selection");return sheets
}
// Exact's stock-position report has a preamble, header row and a financial footer.
// Only recognized article columns leave the browser. The original workbook is never uploaded.
function exactLayout(rows){
 const normal=v=>String(v??"").trim().toLowerCase().replace(/\s+/g," ");
 const full={description:"artikelomschrijving",code:"artikel",group_code:"artikelgroep",group_name:"omschrijving",source_status:"status",unit_label:"eenheid",quantity:"voorraad"};
 const reduced={code:"artikel",description:"artikelomschrijving",quantity:"huidige vrije voorraad"};
 for(const [kind,headers] of [["free",reduced],["physical",full]]){
  const index=rows.findIndex(r=>{const h=r.map(normal);return Object.values(headers).every(k=>h.filter(v=>v===k).length===1)});
  if(index<0)continue;
  const h=rows[index].map(normal),columns=Object.fromEntries(Object.entries(headers).map(([k,v])=>[k,h.indexOf(v)]));
  let date="";
  for(const row of rows.slice(0,index)){
   if(normal(row[0]).replace(/:$/,"")!=="peildatum")continue;
   const m=String(row[1]??"").trim().match(/^(\d\d)-(\d\d)-(\d{4})(?:\s+(\d\d):(\d\d):(\d\d))?$/);
   if(m)date=m[3]+"-"+m[2]+"-"+m[1]+ "T"+(m[4]||"00")+":"+(m[5]||"00")+":"+(m[6]||"00");
  }
  return {index,columns,date,kind};
 }
 return null
}
function dossierRows(sheets){
 const out=[],seen=new Set();
 const fields={code:"Exact-code",description:"Exact-omschrijving",source_ids:"Woo-ID(s)",sku:"Webshop-SKU",gtin:"EAN/GTIN webshop",note:"Toelichting"};
 for(const [name,kind] of [["Sterke voorstellen","strong"],["Controleren","review"],["Buiten selectie","outside"]]){
  const rows=sheets[name];if(!Array.isArray(rows)||!rows.length)throw Error("invalid_selection");
  const header=rows[0].map(x=>String(x??"").trim()),col=Object.fromEntries(Object.entries(fields).map(([k,v])=>[k,header.indexOf(v)]));
  if(Object.values(col).some(x=>x<0))throw Error("invalid_selection");
  for(const row of rows.slice(1)){
   if(!row.some(x=>String(x??"").trim()))continue;
   const r=Object.fromEntries(Object.entries(col).map(([k,i])=>[k,String(row[i]??"").trim()]));
   if(!r.code||seen.has(r.code)||Object.values(r).includes("#UNSUPPORTED_CELL"))throw Error("invalid_selection");
   seen.add(r.code);r.source_ids=r.source_ids?r.source_ids.split(/\s*\/\s*/):[];
   if(r.source_ids.some(x=>!/^[1-9]\d{0,11}$/.test(x)))throw Error("invalid_selection");
   out.push({...r,kind})
  }
 }
 if(!out.length||out.length>1500)throw Error("invalid_selection");return out
}
function exactRows(rows,layout){
 const fields=layout.columns;
 return rows.slice(layout.index+1).filter(r=>r.some(x=>String(x??"").trim()!=="")&&!(String(r[fields.code]??"").trim()===""&&/^voorraadwaarde\s*:/i.test(String(r[0]??"").trim())))
  .map(r=>Object.fromEntries(Object.entries(fields).map(([k,i])=>[k,String(r[i]??"").trim()])))
}
function snapshotDate(value){const d=new Date(value);if(!value||Number.isNaN(d.valueOf()))throw Error("invalid_selection");return d.toISOString()}
function targetLabel(x){return [x.name,(x.attributes||[]).map(a=>a.option).filter(Boolean).join(" / "),x.sku,x.gtin].filter(Boolean).join(" · ")}
// Suggestions are read-only UI hints. A mapping is persisted only on an explicit row checkmark.
function mappingStatus(s){return({linked:t("Gekoppeld","Linked","Verknüpft"),proposed:t("Te bevestigen","To confirm","Zu bestätigen"),unmatched:t("Geen match","No match","Keine Zuordnung"),ignored:t("Genegeerd","Ignored","Ignoriert")})[s]||s}
const mapStates=["linked","proposed","unmatched","ignored"];
function mappingLamp(s){return n("span","hi-map-lamp-label",e("span",null,"hi-map-lamp hi-map-"+s),e("span",mappingStatus(s)))}
function normalizedMatch(s){
 return String(s??"").normalize("NFD").replace(/[\u0300-\u036f]/g,"").toLowerCase()
 .replace(/(\d)([a-z])/g,"$1 $2")
 .replace(/\bblue\s*ice\s*royal\b/g,"cod liver oil butter oil")
 .replace(/\bx[\s-]*factor(?: gold)?\b/g,"concentrated")
 .replace(/\b(?:clo|levertraan)\b/g,"cod liver oil").replace(/\bboterolie\b/g,"butter oil")
 .replace(/\b(?:regular|unflavoured|unflavored|unflav|neutraal)\b/g,"neutral")
 .replace(/\b(?:cinn|kaneel|zimt)\b/g,"cinnamon").replace(/\b(?:chocolade|schokolade|choc)\b/g,"chocolate").replace(/\b(?:sinaasappel|oranje)\b/g,"orange")
 .replace(/\b(?:caps?|kaps(?:ules|eln)?|capsules?)\b/g,"capsules").replace(/\b(?:gr|gram|grams)\b/g,"g")
 .replace(/\b(?:tabletten|tablets?)\b/g,"tablets").replace(/\b(?:milliliter|millilitres?|milliliters?)\b/g,"ml")
 .replace(/(\d),(\d)/g,"$1.$2").replace(/[^a-z0-9.]+/g," ").trim();
}
function matchSignature(value){
 const text=normalizedMatch(value),words=new Set(text.split(/\s+/).filter(x=>/^[a-z]{2,}$/.test(x)&&!["the","and","with","for","van","met","voor","een","und","mit","fur","per","ml","mg","g","kg","stuks","stuk"].includes(x)));
 const measures=new Map();
 function addMeasure(number,rawUnit){
  const unit=rawUnit==="l"?"ml":rawUnit==="kg"||rawUnit==="mg"?"g":rawUnit,amount=Number(number)*(rawUnit==="l"||rawUnit==="kg"?1000:rawUnit==="mg"?0.001:1);
  if(!Number.isFinite(amount))return;
  if(!measures.has(unit))measures.set(unit,new Set());measures.get(unit).add(Number(amount.toFixed(5)))
 }
 for(const m of text.matchAll(/\b(\d+(?:\.\d+)?)\s*(ml|mg|kg|g|capsules|tablets|l)\b/g))addMeasure(m[1],m[2]);
 // Shop titles often put the count after the form, e.g. "Butter Oil Capsules 120".
 for(const m of text.matchAll(/\b(capsules|tablets)\s+(\d+)\b(?!\s*(?:mg|g|ml|kg|l)\b)/g))addMeasure(m[2],m[1]);
 return {text,words,measures,flavors:["cinnamon","chocolate","orange","neutral","lemon","mint","peppermint","strawberry"].filter(x=>words.has(x))}
}
function compatibleMatch(a,b){
 if(a.flavors.length&&b.flavors.length&&!a.flavors.some(x=>b.flavors.includes(x)))return false;
 for(const [unit,values] of a.measures)if(b.measures.has(unit)&&![...values].some(x=>b.measures.get(unit).has(x)))return false;
 const aCount=a.words.has("capsules")||a.words.has("tablets"),bCount=b.words.has("capsules")||b.words.has("tablets");
 if(aCount&&b.measures.has("ml")&&!bCount||bCount&&a.measures.has("ml")&&!aCount)return false;
 if(a.words.has("capsules")&&b.words.has("tablets")||a.words.has("tablets")&&b.words.has("capsules"))return false;
 return true
}
function pieceForMapping(row){return ["stuk","stuks","pcs","pc","piece","pieces","st"].includes(String(row.metadata?.unit_label??"").trim().toLowerCase())}
function missingUnit(row){return !String(row.metadata?.unit_label??"").trim()}
function possibleUnit(row){return missingUnit(row)||pieceForMapping(row)}
function matchingSuggestions(rows,targets){
 const byId=new Map(targets.map(x=>[x.id,x])),occupied=new Map(rows.filter(r=>r.unit).map(r=>[r.unit,r.code]));
 const prepared=targets.map(x=>({x,signature:matchSignature([x.name,...(x.attributes||[]).map(a=>a.option)].filter(Boolean).join(" ")),brand:matchSignature(x.brand).words}));
 const generic=new Set(["oil","capsules","tablets","tea","gel","cream","powder","liquid","fermented","concentrated","product","supplement","natural"]);
 const result=new Map(),claimed=new Map();
 for(const row of rows){
  const r={candidate:null,alternatives:[],reason:"none"};
  result.set(row.code,r);
  if(row.status==="linked"||row.status==="ignored")continue;
  if(row.status==="review"&&row.ignored){r.reason="review_ignore";continue}
  if(!possibleUnit(row)){r.reason="unit";continue}
  if(row.status==="review"&&byId.has(row.unit)){r.candidate=row.unit;r.reason="review";continue}
  const a=matchSignature(row.metadata?.description),group=matchSignature(row.metadata?.group_name),available=prepared.filter(z=>!occupied.has(z.x.id)||occupied.get(z.x.id)===row.code);
  const hint=row.hint;
  if(hint&&hint.description===row.metadata?.description){
   if(hint.kind==="outside"){r.reason="outside";continue}
   const ids=new Set((hint.source_ids||[]).map(String));
   const matching=prepared.filter(z=>(z.x.source_ids||[]).some(id=>ids.has(String(id)))&&(!hint.sku||z.x.sku===hint.sku)&&(!hint.gtin||String(z.x.gtin)===hint.gtin));
   const choices=matching.filter(z=>available.includes(z));r.alternatives=choices.map(z=>({id:z.x.id,reason:"dossier",score:2000}));
   const unique=matching.length===1&&(!hint.sku||targets.filter(x=>x.sku===hint.sku).length===1)&&(!hint.gtin||targets.filter(x=>String(x.gtin)===hint.gtin).length===1);
   if(hint.kind==="strong"&&ids.size>0&&unique&&choices.length===1&&[...ids].every(id=>(choices[0].x.source_ids||[]).map(String).includes(id))){r.candidate=choices[0].x.id;r.reason="dossier";if(!claimed.has(r.candidate))claimed.set(r.candidate,[]);claimed.get(r.candidate).push(r)}
   else r.reason=hint.kind==="review"?"dossier_review":"dossier_changed";
   continue
  }
  const skuMatches=prepared.filter(z=>String(z.x.sku??"").trim()!==""&&String(z.x.sku).trim().toLowerCase()===String(row.code).trim().toLowerCase());
  if(skuMatches.length){
   const choices=skuMatches.filter(z=>available.includes(z)&&compatibleMatch(a,z.signature));
   r.alternatives=choices.map(z=>({id:z.x.id,reason:"sku",score:1000}));
   if(skuMatches.length===1&&choices.length===1){r.candidate=choices[0].x.id;r.reason="sku"}
   else r.reason=choices.length?"ambiguous":skuMatches.some(z=>occupied.has(z.x.id)&&occupied.get(z.x.id)!==row.code)?"occupied":"mismatch"
  }else{
   const rank=z=>{
    if(!compatibleMatch(a,z.signature))return null;
    const aw=[...a.words].filter(k=>!z.brand.has(k)),bw=[...z.signature.words].filter(k=>!z.brand.has(k));
    const common=aw.filter(k=>bw.includes(k)),distinct=common.filter(k=>!generic.has(k));
    const coverage=common.length/Math.max(1,aw.length,bw.length),shortCoverage=common.length/Math.max(1,Math.min(aw.length,bw.length));
    const measures=[...a.measures].filter(([unit,v])=>z.signature.measures.has(unit)&&[...v].some(x=>z.signature.measures.get(unit).has(x))).length;
    const flavor=a.flavors.some(x=>z.signature.flavors.includes(x));
    if(!distinct.length||common.length<2&&!(coverage===1||measures>0)||coverage<.45||shortCoverage<.6)return null;
    const brand=z.brand.size>0&&[...z.brand].every(k=>group.words.has(k)||a.words.has(k));
    const score=distinct.length*2+(common.length-distinct.length)*.5+coverage*5+shortCoverage*2+measures*3+(flavor?3:0)+(brand?1.5:0);
    return {id:z.x.id,reason:"name",score}
   };
   const ranked=available.map(rank).filter(Boolean).sort((a,b)=>b.score-a.score||a.id.localeCompare(b.id));
   r.alternatives=ranked.slice(0,3);
   if(ranked.length&&(!ranked[1]||ranked[0].score-ranked[1].score>=1.5)){r.candidate=ranked[0].id;r.reason="name"}
   else if(ranked.length)r.reason="ambiguous"
  }
  if(r.candidate){if(!claimed.has(r.candidate))claimed.set(r.candidate,[]);claimed.get(r.candidate).push(r)}
 }
 // Two unconfirmed Exact rows must not both appear to have the same safe default.
 // A unique exact SKU takes precedence over fuzzy proposals. Otherwise both need review.
 for(const list of claimed.values())if(list.length>1){
  const checked=list.filter(r=>r.reason==="dossier");const sku=checked.length?checked:list.filter(r=>r.reason==="sku");
  for(const r of list)if(sku.length!==1||r!==sku[0]){r.candidate=null;r.reason="contested"}
 }
 return result
}
function mappingReason(reason){return({
 dossier:t("Voorbereid matchvoorstel · bevestigen","Prepared match suggestion · confirm","Vorbereiteter Vorschlag · bestätigen"),
 dossier_review:t("Controledossier: controleer de afwijking","Review dossier: check discrepancy","Prüfdossier: Abweichung prüfen"),
 dossier_changed:t("Voorstel niet eenduidig in huidig assortiment","Suggestion not unique in current catalogue","Vorschlag im aktuellen Sortiment nicht eindeutig"),
 outside:t("Buiten online selectie · eventueel groothandel","Outside online selection · may be wholesale","Außerhalb Online-Auswahl · ggf. Großhandel"),
 sku:t("Artikelcode komt overeen","Matching item code","Artikelcode stimmt überein"),
 name:t("Voorstel op naam, variant en maat","Suggested by name, variant and size","Vorschlag nach Name, Variante und Größe"),
 review:t("Controleer de bestaande koppeling opnieuw","Review the existing mapping again","Bestehende Zuordnung erneut prüfen"),
 review_ignore:t("Controleer de eerdere uitsluiting opnieuw","Review previous exclusion","Früheren Ausschluss erneut prüfen"),
 ambiguous:t("Meerdere mogelijke matches · kies zelf","Multiple possible matches · choose manually","Mehrere mögliche Treffer · selbst wählen"),
 contested:t("Meerdere Exact-artikelen passen bij dezelfde keuze","Several Exact items match the same target","Mehrere Exact-Artikel passen zum selben Ziel"),
 occupied:t("Passend artikel is al gekoppeld","Matching item already linked","Passender Artikel bereits verknüpft"),
 unit:t("Eenheid controleren · geen automatische suggestie","Check unit · no automatic suggestion","Einheit prüfen · kein automatischer Vorschlag"),
 mismatch:t("Artikelcode gevonden, maar variant of maat wijkt af","Item code found, but variant or size differs","Artikelcode gefunden, Variante oder Größe weicht ab"),
 none:t("Geen betrouwbare match gevonden","No reliable match found","Keine zuverlässige Zuordnung gefunden")
})[reason]||""}
function wooMapping(v){
 const targets=v.targets.filter(x=>x.source_ids?.length);
 const current=v.rows.filter(r=>r.in_latest!==false);
 const owners=new Map(v.rows.filter(r=>r.unit).map(r=>[r.unit,r]));
 const suggestions=matchingSuggestions(v.rows.filter(r=>r.in_latest!==false||r.unit),targets);
 const candidates=new Map(),reviews=new Map();
 for(const r of current){
  if(r.unit||r.ignored)continue;
  const p=suggestions.get(r.code);
  if(p?.candidate)candidates.set(p.candidate,r);
  else if(p?.reason==="dossier_review"&&p.alternatives.length===1){
   const id=p.alternatives[0].id;
   reviews.set(id,reviews.has(id)?null:r)
  }
 }
 return targets.map(x=>{
  const owner=owners.get(x.id),missing=owner?.in_latest===false;
  const row=owner||candidates.get(x.id)||reviews.get(x.id);
  const state=missing?"unmatched":owner?.status==="linked"?"linked":row?"proposed":"unmatched";
  return {x,row,state,missing,reason:row?suggestions.get(row.code)?.reason:null}
 })
}
async function mappingDialog(config,overview,handoff=null){
 options=config;if(dialog?.open||pending||!overview.can_edit)return;
 pending=true;let v;try{v=(await request(null,null,true)).mapping}catch(err){pending=false;config.notify?.(errorText(err));if(handoff)void importDialog(config,overview,handoff);return}finally{pending=false}
 const d=createDialog(t("Exact-artikelmapping","Exact article mapping","Exact-Artikelzuordnung"),"hi-mapping-dialog hi-import-dialog");
 const feedback=e("div",null,"hc-stock-feedback");feedback.setAttribute("role","status");
 const file=e("input");file.type="file";file.accept=".xlsx,.csv,.tsv,.txt";file.setAttribute("aria-label",t("Exact-export voor mapping","Exact export for mapping","Exact-Export zur Zuordnung"));
 const delim=e("select");delim.setAttribute("aria-label",t("CSV-scheidingsteken","CSV delimiter","CSV-Trennzeichen"));for(const val of [";",",","\t"]){const o=e("option",val==="\t"?"Tab":val);o.value=val;delim.append(o)}
 const date=e("input");date.type="datetime-local";date.step="1";date.setAttribute("aria-label",t("Peildatum en tijd","Snapshot date and time","Stichtag und Uhrzeit"));
 const sheet=e("select");sheet.hidden=true;sheet.setAttribute("aria-label",t("Werkblad","Worksheet","Tabellenblatt"));
 const fileInfo=muted("");let sheets=[],observations=[],observationKind="physical",choices=new Map(),page=0,changed=false,proposals=matchingSuggestions(v.rows,v.targets);
 const registration=n("details","hi-map-registration",e("summary",t("Exact-artikelbestand inlezen","Read Exact article file","Exact-Artikeldatei einlesen")));
 registration.open=v.rows.length===0;
 if(!v.rows.length)registration.prepend(e("p",t("1. Lees het Exact-bestand in. 2. Koppel de juiste artikelen. 3. Importeer daarna de voorraad.","1. Read the Exact file. 2. Match items. 3. Import stock afterwards.","1. Exact-Datei einlesen. 2. Artikel zuordnen. 3. Bestand importieren."),"hi-map-intro"));
 const register=btn(t("Artikelbestand vastleggen","Register article file","Artikeldatei erfassen"),async()=>{
  if(pending||!observations.length)return;
  try{
   if(choices.size&&!window.confirm(t("Niet-bevestigde keuzes verwerpen en nieuw bestand inlezen?","Discard unconfirmed selections and read a new file?","Unbestätigte Auswahl verwerfen und neue Datei einlesen?")))return;
   const as_of=snapshotDate(date.value);if(!window.confirm(handoff?t("Dit bestand gebruiken om artikelkoppelingen te controleren? De voorraad blijft ongewijzigd.","Use this file to review item mappings? Stock remains unchanged.","Datei zur Prüfung der Zuordnungen verwenden? Bestand bleibt unverändert."):t("Exact-artikelinformatie vastleggen? Dit wijzigt geen voorraad.","Register Exact article information? This does not change stock.","Exact-Artikeldaten erfassen? Bestand bleibt unverändert.")))return;
   lock(d,true);const res=await request({action:"mapping_register",revision:v.revision,as_of,kind:observationKind,rows:observations.map(({quantity,...m})=>m)});
   v=res.mapping;page=0;choices.clear();pieces.checked=false;changed=true;proposals=matchingSuggestions(v.rows,v.targets);feedback.textContent=t("Artikelbestand opgeslagen. Controleer en koppel de gewenste artikelen.","Article file registered. Review and link the required items.","Artikeldatei gespeichert. Gewünschte Artikel prüfen und zuordnen.");
   registration.open=false;lock(d,false);draw();
  }catch(err){if(pending)lock(d,false);feedback.textContent=errorText(err)}
 },"primary");register.disabled=true;
 function parseSheet(rows){
  const layout=exactLayout(rows);observations=[];register.disabled=true;
  if(!layout){fileInfo.textContent=t("Gebruik de Exact-export met Artikel, Artikelomschrijving en Huidige vrije voorraad, of de uitgebreide Voorraadposities-export.","Use the Exact export with item code, description and current free stock, or the full stock-position report.","Exact-Export mit Artikel, Artikelbeschreibung und freiem Bestand oder vollständigem Bestandsbericht verwenden.");return}
  observations=exactRows(rows,layout);observationKind=layout.kind;if(layout.date)date.value=layout.date;else date.value="";
  const distinct=new Set(observations.map(x=>x.code));if(!observations.length||distinct.size!==observations.length||observations.some(x=>!x.code||x.code==="#UNSUPPORTED_CELL")){
   observations=[];fileInfo.textContent=t("Lege of dubbele artikelcodes. Controleer het bestand.","Empty or duplicate article codes. Check the file.","Leere oder doppelte Artikelcodes. Datei prüfen.");return
  }
  fileInfo.textContent=observations.length+" "+t("Exact-artikelen gevonden. Er worden nog geen voorraden gewijzigd.","Exact items found. No stock has been changed.","Exact-Artikel gefunden. Bestand unverändert.")+(observationKind==="free"?" · "+t("Vrije voorraad; eenheid ontbreekt","Free stock; unit not supplied","Freier Bestand; Einheit fehlt"):"");register.disabled=false;
 }
 async function loadFile(){
  observations=[];register.disabled=true;sheet.hidden=true;sheet.replaceChildren();if(!file.files[0])return;
  lock(d,true);try{const f=file.files[0];
   if(/\.xlsx$/i.test(f.name)){sheets=await xlsxSheets(f);for(const [i,s] of sheets.entries()){const o=e("option",s.name);o.value=String(i);sheet.append(o)}sheet.hidden=sheets.length<=1;parseSheet(await sheets[0].read())}
   else{if(f.size>500000)throw Error("invalid_selection");parseSheet(parseDelimited(new TextDecoder("utf-8",{fatal:true}).decode(await f.arrayBuffer()),delim.value))}
  }catch{fileInfo.textContent=t("Bestand niet leesbaar. Gebruik Excel (.xlsx) of CSV UTF-8.","File unreadable. Use Excel (.xlsx) or UTF-8 CSV.","Datei nicht lesbar. Excel (.xlsx) oder UTF-8-CSV verwenden.")}
  finally{lock(d,false);register.disabled=!observations.length}
 }
 file.onchange=loadFile;delim.onchange=()=>{if(file.files[0]&&!/\.xlsx$/i.test(file.files[0].name))void loadFile()};sheet.onchange=async()=>{if(pending)return;lock(d,true);try{parseSheet(await sheets[Number(sheet.value)].read())}catch{fileInfo.textContent=errorText(Error("invalid_selection"))}finally{lock(d,false);register.disabled=!observations.length}};
 registration.append(n("div","hi-import-fields",n("label","",e("span",t("Bestand","File","Datei")),file),n("label","",e("span",t("CSV-scheidingsteken","CSV delimiter","CSV-Trennzeichen")),delim),n("label","",e("span",t("Peildatum (lokale tijd)","Snapshot (local time)","Stichtag (Ortszeit)")),date),sheet),fileInfo,n("div","hc-actions",register));

 const pieces=e("input");pieces.type="checkbox";
 const piecesLabel=n("label","hi-import-confirm hi-piece-confirm",pieces,e("span",t("Ik heb gecontroleerd dat de artikelen zonder eenheid die ik nu koppel in stuks worden aangeleverd.","I checked that items without a unit that I link now are supplied in pieces.","Ich habe geprüft, dass Artikel ohne Einheit, die ich jetzt zuordne, in Stück geliefert werden.")));
 pieces.onchange=()=>{if(selection.value==="woo")list.querySelectorAll("select").forEach(x=>x.onchange());else draw()};
 const dossierFile=e("input");dossierFile.type="file";dossierFile.accept=".xlsx";dossierFile.setAttribute("aria-label",t("Mapping- en controledossier","Mapping and review workbook","Zuordnungs- und Prüfdossier"));
 const dossierInfo=muted("");
 const dossierButton=btn(t("Voorstellen inlezen","Load proposals","Vorschläge einlesen"),async()=>{
  if(pending||!dossierFile.files[0]||!v.rows.length)return;
  if(choices.size&&!window.confirm(t("Niet-bevestigde keuzes vervangen door dossier?","Replace unconfirmed choices with dossier?","Unbestätigte Auswahl durch Dossier ersetzen?")))return;
  lock(d,true);
  try{
   const workbook=await xlsxSheets(dossierFile.files[0]),sheets={};
   for(const s of workbook)if(["Sterke voorstellen","Controleren","Buiten selectie"].includes(s.name))sheets[s.name]=await s.read();
   const hints=dossierRows(sheets);
   const res=await request({action:"mapping_hints",revision:v.revision,rows:hints});
   v=res.mapping;proposals=matchingSuggestions(v.rows,v.targets);choices.clear();page=0;changed=true;
   dossierInfo.textContent=res.saved+" "+t("voorstellen vastgelegd; ","proposals registered; ","Vorschläge erfasst; ")+res.skipped+" "+t("niet in dit artikelbestand. Geen koppeling bevestigd.","not in this article file. No mapping approved.","nicht in dieser Artikeldatei. Keine Zuordnung bestätigt.");
   lock(d,false);draw();
  }catch(err){lock(d,false);dossierInfo.textContent=errorText(err)}
 },"hc-tag");
 const dossier=n("details","hi-map-registration",e("summary",t("Voorbereide matches uit controledossier","Prepared matches from review workbook","Vorbereitete Zuordnungen aus Prüfdossier")),muted(t("Lees eerst het actuele Exact-bestand in. Kies daarna het mapping- en controledossier. Alleen identieke Exact-codes en omschrijvingen worden meegenomen. Geen automatische bevestiging.","Read the current Exact file first, then choose the mapping workbook. Only matching Exact codes and descriptions are used. No automatic approval.","Zuerst aktuelle Exact-Datei einlesen, dann das Prüfdossier. Nur gleiche Codes und Beschreibungen werden übernommen. Keine automatische Bestätigung.")),dossierFile,dossierButton,dossierInfo);

 const search=e("input");search.type="search";search.placeholder=t("Zoek artikel, code of merk","Search item, code or brand","Artikel, Code oder Marke suchen");search.setAttribute("aria-label",search.placeholder);
 const status=e("select");status.setAttribute("aria-label",t("Mappingstatus","Mapping status","Zuordnungsstatus"));for(const s of ["all","proposed","unmatched","linked","ignored"]){const o=e("option",s==="all"?t("Alle statussen","All statuses","Alle Status"):mappingStatus(s));o.value=s;status.append(o)}
 const group=e("select");group.setAttribute("aria-label",t("Artikelgroep","Article group","Artikelgruppe"));
 const selection=e("select");selection.setAttribute("aria-label",t("Artikelbestand","Article file","Artikeldatei"));
 for(const [key,label] of [["woo","WooCommerce · FinalVit"],["latest",t("Beheer · laatste Exact-bestand","Manage · latest Exact file","Verwaltung · letzte Exact-Datei")],["all",t("Alle bekende Exact-artikelen","All known Exact items","Alle bekannten Exact-Artikel")],["outside",t("Buiten online selectie","Outside online selection","Außerhalb Online-Auswahl")]]){const o=e("option",label);o.value=key;selection.append(o)}
 const visibleRows=()=>v.rows.filter(r=>selection.value==="all"||(r.in_latest!==false&&(selection.value!=="outside"||r.hint?.kind==="outside")));
 const outsideRows=()=>v.rows.filter(r=>r.in_latest!==false&&r.hint?.kind==="outside"&&!r.unit&&!r.ignored&&!choices.has(r.code));
 const ignoreOutside=btn("",async()=>{
  if(pending)return;const rows=outsideRows();if(!rows.length)return;
  if(!window.confirm(rows.length+" "+t("artikelen uitsluiten van de Exact-voorraadimport in Holomed (ook groothandel)? Controleer eerst of ze echt niet meer nodig zijn. Dit verwijdert niets uit Exact of Holomed en is omkeerbaar.","items excluded from Exact stock imports into Holomed (including wholesale)? First verify they are truly not needed. This deletes nothing in Exact or Holomed and can be reversed.","Artikel vom Exact-Bestandsimport in Holomed (auch Großhandel) ausschließen? Zuerst Bedarf prüfen. Es wird nichts gelöscht; die Entscheidung ist umkehrbar.")))return;
  lock(d,true);
  try{
   const res=await request({action:"mapping_save",confirmed:true,revision:v.revision,changes:rows.map(r=>({code:r.code,decision:"ignore",unit:null}))});
   v=res.mapping;changed=true;proposals=matchingSuggestions(v.rows,v.targets);feedback.textContent=rows.length+" "+t("artikelen uitgesloten; geen voorraad gewijzigd.","items excluded; stock unchanged.","Artikel ausgeschlossen; Bestand unverändert.");lock(d,false);draw()
  }catch(err){lock(d,false);feedback.textContent=errorText(err)}
 },"hc-tag");
 const stats=e("div",null,"hi-map-stats"),list=e("div",null,"hi-map-list"),pages=e("div",null,"hi-map-pages");
 function ownerMap(){return new Map(v.rows.filter(r=>r.unit).map(r=>[r.unit,r.code]))}
 function baseline(r){
  const p=proposals.get(r.code);
  if(r.status==="linked")return r.unit||"";
  if(r.status==="ignored"||p?.reason==="review_ignore")return "ignore";
  return p?.candidate||""
 }
 function selected(r){return choices.has(r.code)?choices.get(r.code):baseline(r)}
 function canLink(r,value,owners){return value&&value!=="ignore"&&value!=="__clear__"&&possibleUnit(r)&&v.targets.some(x=>x.id===value)&&(!owners.has(value)||owners.get(value)===r.code)}
 function rowState(r,owners){
  const value=selected(r);
  if(r.status==="linked"&&value===r.unit)return "linked";
  if(r.status==="ignored"&&value==="ignore")return "ignored";
  if(value==="ignore"||value==="__clear__"||canLink(r,value,owners)||!value&&choices.has(r.code)&&(r.unit||r.ignored))return "proposed";
  return "unmatched"
 }
 function setChoice(r,value){if(value===baseline(r))choices.delete(r.code);else choices.set(r.code,value)}
 async function saveDecision(r,value,action,replace=null){
  if(pending)return;
  const decision=value==="ignore"?"ignore":value&&value!=="__clear__"?"link":"clear";
  const owners=ownerMap(),changes=[];
  if(replace){
   // A replacement is one explicit, revision-checked transaction. Never unlink first.
   if(decision!=="link"||replace.code===r.code||replace.unit!==value||owners.get(value)!==replace.code||r.unit||r.ignored||r.in_latest===false)return;
   owners.delete(value);changes.push({code:replace.code,decision:"clear",unit:null});
  }
  if(decision==="link"&&(!canLink(r,value,owners)||(missingUnit(r)&&!pieces.checked)))return;
  changes.push({code:r.code,decision,unit:decision==="link"?value:null,pieces_confirmed:decision==="link"&&missingUnit(r)&&pieces.checked});
  lock(d,true);feedback.textContent=t("Koppeling opslaan…","Saving mapping…","Zuordnung speichern…");
  try{
   const res=await request({action:"mapping_save",confirmed:true,revision:v.revision,changes});
   v=res.mapping;choices.delete(r.code);if(replace)choices.delete(replace.code);changed=true;proposals=matchingSuggestions(v.rows,v.targets);
   feedback.textContent=r.code+" · "+t("Opgeslagen","Saved","Gespeichert");
   lock(d,false);draw();
  }catch(err){
   lock(d,false);action.focus();feedback.textContent=r.code+" · "+errorText(err);
  }
 }
 function renderStats(){
  const owners=ownerMap(),counts=Object.fromEntries(mapStates.map(s=>[s,0]));
  for(const r of visibleRows())counts[rowState(r,owners)]++;
  stats.replaceChildren(...mapStates.map(s=>{const b=btn("",()=>{status.value=status.value===s?"all":s;page=0;draw()},"hi-map-count");b.setAttribute("aria-pressed",String(status.value===s));b.append(e("strong",counts[s]),mappingLamp(s));return b}))
 }
 function updateGroups(){const value=group.value;group.replaceChildren();const all=e("option",t("Alle artikelgroepen","All article groups","Alle Artikelgruppen"));all.value="";group.append(all);const groups=new Map(v.rows.map(r=>[String(r.metadata.group_code??""),String(r.metadata.group_name??"")]).filter(([code])=>code));for(const [code,name] of [...groups].sort((a,b)=>a[0].localeCompare(b[0],undefined,{numeric:true}))){if(!code)continue;const o=e("option",code+" · "+name);o.value=code;group.append(o)}group.value=[...group.options].some(o=>o.value===value)?value:""}
 function drawWoo(){
  const items=wooMapping(v),owners=ownerMap(),q=search.value.toLowerCase().trim();
  const available=v.rows.filter(r=>r.in_latest!==false&&!r.ignored&&!r.unit&&possibleUnit(r));
  group.hidden=ignoreOutside.hidden=true;
  piecesLabel.hidden=!v.rows.some(r=>r.in_latest!==false&&missingUnit(r)&&!r.ignored);
  dossierButton.disabled=!v.rows.length;
  stats.replaceChildren(...["linked","proposed","unmatched"].map(s=>{
   const b=btn("",()=>{status.value=status.value===s?"all":s;page=0;draw()},"hi-map-count");
   b.setAttribute("aria-pressed",String(status.value===s));b.append(e("strong",items.filter(i=>i.state===s).length),mappingLamp(s));return b
  }));
  const filtered=items.filter(({x,row,state})=>(status.value==="all"||state===status.value)&&[targetLabel(x),x.brand,row?.code,row?.metadata.description].join(" ").toLowerCase().includes(q));
  const last=Math.max(0,Math.ceil(filtered.length/25)-1);page=Math.min(page,last);list.replaceChildren();
  for(const {x,row,state,missing,reason} of filtered.slice(page*25,page*25+25)){
   const lhs=n("div","hi-map-exact",e("strong",targetLabel(x)),muted(x.brand||""));
   const select=e("select"),find=e("input"),hint=muted(""),marker=e("span",null,"hi-map-marker");
   select.setAttribute("aria-label",targetLabel(x)+" · Exact");
   find.type="search";find.placeholder=t("Zoek Exact-code of omschrijving","Search Exact code or description","Exact-Code oder Beschreibung suchen");
   find.setAttribute("aria-label",find.placeholder+" · "+x.name);
   const clear=btn("×",()=>{if(row?.unit&&window.confirm(t("Koppeling verwijderen?","Unlink item?","Zuordnung lösen?")+" "+row.code))return saveDecision(row,"__clear__",clear)},"hi-map-check hi-woo-clear");
   clear.title=t("Koppeling verwijderen","Unlink","Zuordnung lösen");clear.setAttribute("aria-label",clear.title+" · "+x.name);
   clear.hidden=!row?.unit;
   const check=btn("✓",()=>{
    const r=optionsByCode.get(select.value);if(!r)return;
    const replace=row?.unit&&r.code!==row.code?row:null;
    return saveDecision(r,x.id,check,replace)
   },"hi-map-check");
   check.setAttribute("aria-label",x.name+" · "+t("Bevestigen","Confirm","Bestätigen"));
   const optionsByCode=new Map();
   function refresh(){
    const r=optionsByCode.get(select.value),replacing=!!(row?.unit&&r&&r.code!==row.code);
    const s=r?(r===row?state:"proposed"):"unmatched";
    marker.replaceChildren(mappingLamp(s));marker.dataset.status=s;
    const candidateOwners=new Map(owners);if(replacing)candidateOwners.delete(x.id);
    check.disabled=!r||r.in_latest===false||s==="linked"||!canLink(r,x.id,candidateOwners)||(missingUnit(r)&&!pieces.checked);
    check.title=replacing?t("Vervang en sla de koppeling op","Replace and save mapping","Zuordnung ersetzen und speichern"):t("Bevestig en sla direct op","Confirm and save now","Bestätigen und direkt speichern");
    const text=[];
    if(r?.in_latest===false||!r&&missing)text.push(t("Code ontbreekt in laatste bestand. Koppeling blijft bewaard.","Code missing from latest file. Link retained.","Code fehlt in letzter Datei. Zuordnung bleibt erhalten."));
    if(replacing)text.push(t("Vervangt bij bevestiging: ","Replaces on confirmation: ","Ersetzt bei Bestätigung: ")+row.code);
    if(r===row&&reason&&s!=="linked"&&!missing)text.push(mappingReason(reason));
    if(r?.hint?.note)text.push(r.hint.note);
    if(r&&missingUnit(r))text.push(t("Eenheid niet meegeleverd; bevestig stuks.","Unit not supplied; confirm pieces.","Einheit fehlt; Stück bestätigen."));
    hint.textContent=text.filter(Boolean).join(" · ")
   }
   function fill(){
    const query=find.value.trim().toLowerCase(),previous=select.value;optionsByCode.clear();select.replaceChildren();
    const empty=e("option",t("Geen match","No match","Kein Treffer"));empty.value="";select.append(empty);
    const add=r=>{const label=r.code+" · "+r.metadata.description;
     if(query&&!label.toLowerCase().includes(query))return;
     optionsByCode.set(r.code,r);const o=e("option",label);o.value=r.code;select.append(o)};
    if(row)add(row);
    if(query)for(const r of available)if(r!==row)add(r);
    const exact=[...optionsByCode.values()].filter(r=>r.code.toLowerCase()===query);
    select.value=optionsByCode.has(previous)?previous:!query&&row?row.code:exact.length===1?exact[0].code:"";refresh()
   }
   find.oninput=fill;select.onchange=refresh;fill();
   const rhs=n("div","hi-map-target",find,n("div","hi-map-select-line hi-woo-select-line",select,marker,n("div","hi-woo-actions",check,clear)),hint);
   const line=n("div","hi-map-row",lhs,n("div","hi-map-arrow",e("span","→")),rhs);line.dataset.wooUnit=x.id;list.append(line)
  }
  if(!filtered.length)list.append(muted(t("Geen WooCommerce-artikelen in deze selectie.","No WooCommerce items in this selection.","Keine WooCommerce-Artikel in dieser Auswahl.")));
  pages.replaceChildren(btn("‹",()=>{if(page>0){page--;draw()}}),muted((filtered.length?Math.min(page*25+1,filtered.length):0)+"–"+Math.min((page+1)*25,filtered.length)+" / "+filtered.length),btn("›",()=>{if(page<last){page++;draw()}}));
  pages.firstChild.disabled=page===0;pages.lastChild.disabled=page===last
 }
 function draw(){
  const woo=selection.value==="woo";
  status.querySelector('option[value="ignored"]').hidden=woo;
  group.hidden=woo;
  if(woo)return drawWoo();

  updateGroups();renderStats();piecesLabel.hidden=!visibleRows().some(r=>missingUnit(r)&&r.status!=="ignored");dossierButton.disabled=!v.rows.length;ignoreOutside.hidden=!outsideRows().length;ignoreOutside.textContent=t("Buiten online selectie negeren","Ignore outside online selection","Außerhalb Online-Auswahl ignorieren")+" ("+outsideRows().length+")";
  const q=search.value.toLowerCase().trim(),targets=new Map(v.targets.map(x=>[x.id,x])),owners=ownerMap();
  const filtered=visibleRows().filter(r=>(status.value==="all"||rowState(r,owners)===status.value)&&(!group.value||r.metadata.group_code===group.value)&&(!q||[r.code,r.metadata.description,r.metadata.group_name,targets.get(selected(r))?targetLabel(targets.get(selected(r))):""].join(" ").toLowerCase().includes(q)));
  const last=Math.max(0,Math.ceil(filtered.length/25)-1);page=Math.min(page,last);list.replaceChildren();
  for(const r of filtered.slice(page*25,page*25+25)){
   const current=targets.get(r.unit),proposal=proposals.get(r.code)||{alternatives:[],reason:"none"};
   const lhs=n("div","hi-map-exact",e("strong",r.metadata.description||r.code),muted(r.code),muted([r.metadata.group_code,r.metadata.group_name,r.metadata.unit_label,r.metadata.source_status].filter(Boolean).join(" · ")));
   const targetSearch=e("input");targetSearch.type="search";targetSearch.placeholder=t("Zoek ander Holomed-artikel","Find another Holomed item","Anderen Holomed-Artikel suchen");targetSearch.setAttribute("aria-label",r.code+" "+targetSearch.placeholder);
   const select=e("select");select.setAttribute("aria-label",r.code+" "+t("Holomed-koppeling","Holomed mapping","Holomed-Zuordnung"));
   const suggestions=proposal.alternatives||[],suggested=new Set(suggestions.map(x=>x.id));
   function fill(){
    const before=selected(r);select.replaceChildren();
    for(const [val,txt] of [["",t("Nog niet gekoppeld","Not linked yet","Noch nicht zugeordnet")],["ignore",t("Permanent negeren","Ignore persistently","Dauerhaft ignorieren")]]){const o=e("option",txt);o.value=val;select.append(o)}
    if(r.unit||r.ignored){const clear=e("option",t("Koppeling / uitsluiting verwijderen","Remove mapping / exclusion","Zuordnung / Ausschluss entfernen"));clear.value="__clear__";select.append(clear)}
    const query=targetSearch.value.toLowerCase().trim();
    function targetOption(x){const o=e("option",targetLabel(x));o.value=x.id;if(!canLink(r,x.id,owners)){o.disabled=true;o.textContent+=" · "+(owners.has(x.id)&&owners.get(x.id)!==r.code?t("al gekoppeld","already linked","bereits verknüpft"):t("eenheid controleren","check unit","Einheit prüfen"))}return o}
    if(suggestions.length&&!query){
     const g=e("optgroup");g.label=t("Suggesties · controleer variant en maat","Suggestions · verify variant and size","Vorschläge · Variante und Größe prüfen");
     for(const c of suggestions){const x=targets.get(c.id);if(x)g.append(targetOption(x))}select.append(g)
    }
    const rest=e("optgroup");rest.label=t("Holomed-artikelen","Holomed items","Holomed-Artikel");
    for(const x of v.targets.filter(x=>(query?targetLabel(x).toLowerCase().includes(query)||x.id===before:!suggested.has(x.id))))rest.append(targetOption(x));
    select.append(rest);
    select.value=before;if(select.value!==before)select.value="";
   }
   const marker=e("div",null,"hi-map-marker");
   const action=btn("✓",()=>void saveDecision(r,select.value,action),"hi-map-check");action.setAttribute("aria-label",r.code+" "+t("Koppeling bevestigen","Confirm mapping","Zuordnung bestätigen"));
   const existing=current?muted(t("Huidige koppeling: ","Current mapping: ","Aktuelle Zuordnung: ")+targetLabel(current)):r.unit?muted(t("Gekoppeld artikel niet meer actief.","Linked item is no longer active.","Verknüpfter Artikel nicht mehr aktiv.")):null;
   const hint=muted("");
   function refresh(){
    const s=rowState(r,owners),value=selected(r);marker.replaceChildren(mappingLamp(s));marker.dataset.status=s;
    action.disabled=s==="linked"||s==="ignored"||s==="unmatched"||(s==="proposed"&&value&&value!=="ignore"&&value!=="__clear__"&&missingUnit(r)&&!pieces.checked);action.title=action.disabled?mappingStatus(s):t("Bevestig en sla direct op","Confirm and save now","Bestätigen und direkt speichern");
    if(s==="linked")hint.textContent=t("Opgeslagen · wijzig de keuze om opnieuw te koppelen","Saved · change selection to remap","Gespeichert · Auswahl zum Ändern wechseln");
    else if(s==="ignored")hint.textContent=t("Uitgesloten van de voorraadimport","Excluded from stock import","Vom Bestandsimport ausgeschlossen");
    else if(choices.has(r.code)&&s==="proposed")hint.textContent=value==="ignore"?t("Uitsluiting bevestigen","Confirm exclusion","Ausschluss bestätigen"):value&&value!=="__clear__"?t("Nieuwe keuze · bevestig met het vinkje","New selection · confirm with checkmark","Neue Auswahl · mit Häkchen bestätigen"):t("Ontkoppelen · bevestig met het vinkje","Unlink · confirm with checkmark","Lösen · mit Häkchen bestätigen");
    else if(choices.has(r.code)&&value&&s==="unmatched")hint.textContent=t("Deze keuze is niet beschikbaar. Kies opnieuw.","This selection is unavailable. Choose again.","Diese Auswahl ist nicht verfügbar. Erneut wählen.");
    else if(choices.has(r.code)&&!value)hint.textContent=t("Geen koppeling gekozen","No mapping selected","Keine Zuordnung gewählt");
    else hint.textContent=[mappingReason(proposal.reason),r.hint?.note,missingUnit(r)?t("Eenheid niet meegeleverd; bevestig stuks.","Unit not supplied; confirm pieces.","Einheit fehlt; Stück bestätigen."):""].filter(Boolean).join(" · ");
   }
   fill();refresh();targetSearch.oninput=fill;
   select.onchange=()=>{setChoice(r,select.value);refresh();renderStats();ignoreOutside.hidden=!outsideRows().length;ignoreOutside.textContent=t("Buiten online selectie negeren","Ignore outside online selection","Außerhalb Online-Auswahl ignorieren")+" ("+outsideRows().length+")"};
   const rhs=n("div","hi-map-target",existing,targetSearch,n("div","hi-map-select-line",select,marker,action),hint);
   const line=n("div","hi-map-row",lhs,n("div","hi-map-arrow",e("span","→")),rhs);line.dataset.exactCode=r.code;list.append(line)
  }
  if(!filtered.length)list.append(muted(t("Geen artikelen in deze selectie.","No items in this selection.","Keine Artikel in dieser Auswahl.")));
  pages.replaceChildren(btn("‹",()=>{if(page>0){page--;draw()}}),muted((filtered.length?Math.min(page*25+1,filtered.length):0)+"–"+Math.min((page+1)*25,filtered.length)+" / "+filtered.length),btn("›",()=>{if(page<last){page++;draw()}}));
  pages.firstChild.disabled=page===0;pages.lastChild.disabled=page===last
 }
 search.oninput=()=>{page=0;draw()};status.onchange=()=>{page=0;draw()};group.onchange=()=>{page=0;draw()};selection.onchange=()=>{page=0;status.value="all";group.value="";search.value="";draw()};
 const mayClose=()=>!choices.size||window.confirm(t("Niet-bevestigde keuzes verwerpen?","Discard unconfirmed choices?","Unbestätigte Auswahl verwerfen?"));
 d.querySelector(".hc-stock-close").onclick=()=>{if(!pending&&mayClose())d.close()};
 d.addEventListener("cancel",ev=>{if(!pending&&!mayClose())ev.preventDefault()});
 d.addEventListener("close",()=>{if(changed)void config.changed?.(null);if(handoff)void importDialog(config,overview,handoff)});
 d.append(muted(t("Controleer per WooCommerce-artikel de Exact-code. Bevestig met ✓. Importeer daarna wekelijks de originele Excel via Exact-bestand importeren.","Check the Exact code for each WooCommerce item. Confirm with ✓. Then use Import Exact file for the original weekly workbook.","Exact-Code je WooCommerce-Artikel prüfen und mit ✓ bestätigen. Danach die Originaldatei wöchentlich über Exact-Datei importieren einlesen.")),registration,dossier,piecesLabel,stats,n("div","hi-map-filters",search,selection,status,group),ignoreOutside,feedback,list,pages);
 if(handoff){registration.open=true;parseSheet(handoff.rows);date.value=handoff.date;fileInfo.prepend(e("strong",handoff.file.name+" · "));register.textContent=t("Gebruik dit bestand voor koppelingen","Use this file for mappings","Diese Datei für Zuordnungen verwenden");file.hidden=true;delim.hidden=true;sheet.hidden=true;d.append(n("div","hc-actions hi-preview-back",btn(t("Terug naar importvoorbeeld","Back to import preview","Zurück zur Importvorschau"),()=>{if(!pending&&mayClose())d.close()},"primary")))}
 draw()
}

function importStatus(s){return({ignored:t("Genegeerd","Ignored","Ignoriert"),unit_review:t("Eenheid controleren","Check unit","Einheit prüfen"),source_changed:t("Artikelgegevens gewijzigd · mapping controleren","Item data changed · review mapping","Artikeldaten geändert · Zuordnung prüfen"),excluded:t("Overgeslagen","Skipped","Übersprungen"),ready:t("Gereed","Ready","Bereit"),invalid:t("Ongeldige rij","Invalid row","Ungültige Zeile"),mapping_conflict:t("Koppeling controleren","Check mapping","Zuordnung prüfen"),ambiguous:t("Dubbele artikelcode","Ambiguous code","Mehrdeutiger Artikelcode"),unmatched:t("Niet gekoppeld","Unmatched","Nicht zugeordnet"),duplicate:t("Dubbele rij / artikel","Duplicate row / item","Doppelte Zeile / Artikel"),newer_local:t("Nieuwere Holomed-invoer","Newer Holomed entry","Neuerer Holomed-Eintrag"),same_date_conflict:t("Afwijking op dezelfde peildatum","Same-date conflict","Abweichung am selben Stichtag"),already_imported:t("Al geïmporteerd","Already imported","Bereits importiert")})[s]||s}
async function importDialog(config,overview,initial=null){
 options=config;if(dialog?.open||pending||!overview.can_edit)return;
 const d=createDialog(t("Voorraad bijwerken","Update stock","Bestand aktualisieren"),"hi-import-dialog hi-preview-dialog hi-guided-dialog");
 const feedback=e("div",null,"hc-stock-feedback hi-preview-feedback");feedback.setAttribute("role","status");
 const file=e("input");file.type="file";file.accept=".csv,.tsv,.txt,.xlsx";file.setAttribute("aria-label",t("Exact-exportbestand","Exact export file","Exact-Exportdatei"));
 const filename=e("strong",t("Kies je voorraadbestand uit Exact","Choose your stock file from Exact","Bestandsdatei aus Exact auswählen"));
 file.hidden=true;const chooseFile=btn(t("Kies Excel-bestand","Choose Excel file","Excel-Datei auswählen"),()=>file.click(),"primary");
 const sourceNote=muted(t("Gebruik het originele Excel-bestand. We herkennen de artikelen en bewaren je eerdere keuzes.","Use the original Excel file. We recognise the items and remember your earlier choices.","Originale Excel-Datei verwenden. Artikel werden erkannt und bisherige Zuordnungen beibehalten."));
 const delim=e("select");delim.setAttribute("aria-label",t("Scheidingsteken CSV","CSV delimiter","CSV-Trennzeichen"));for(const [v,l] of [[";",";"],[",",","],["\t","Tab"]]){const o=e("option",l);o.value=v;delim.append(o)}
 const date=e("input");date.type="datetime-local";date.step="1";date.required=true;date.setAttribute("aria-label",t("Peildatum en tijd","Snapshot date and time","Stichtag und Uhrzeit"));
 const sheet=e("select");sheet.hidden=true;sheet.setAttribute("aria-label",t("Werkblad","Worksheet","Tabellenblatt"));
 const sheetLabel=n("label","",e("span",t("Werkblad","Worksheet","Tabellenblatt")),sheet);sheetLabel.hidden=true;
 const sourceDetails=n("details","hi-source-details",e("summary",t("Bestandsgegevens","File details","Dateiangaben")),n("label","hi-preview-date",e("span",t("Voorraad op deze datum","Stock on this date","Bestand zu diesem Datum")),date),sheetLabel);sourceDetails.hidden=true;
 const code=e("select"),quantity=e("select");code.setAttribute("aria-label",t("Artikelcodekolom","Article code column","Artikelcodespalte"));quantity.setAttribute("aria-label",t("Voorraadkolom","Stock column","Bestandsspalte"));
 const delimLabel=n("label","",e("span",t("CSV-scheidingsteken","CSV delimiter","CSV-Trennzeichen")),delim);
 const advanced=n("details","hi-preview-advanced",e("summary",t("Welke kolommen staan in dit bestand?","Which columns are in this file?","Welche Spalten enthält diese Datei?")),muted(t("Dit bestand heeft een andere indeling. Wijs eenmalig de artikelcode en het voorraadaantal aan.","This file has a different layout. Select the item code and stock quantity columns.","Diese Datei hat einen anderen Aufbau. Artikelcode und Bestandsmenge auswählen.")),n("div","hi-import-fields",delimLabel,n("label","",e("span",t("Artikelcode","Article code","Artikelcode")),code),n("label","",e("span",t("Voorraadaantal","Stock quantity","Bestandsmenge")),quantity)));advanced.hidden=true;
 const results=e("div",null,"hi-import-results");
 const footerNote=muted(t("Er is nog niets opgeslagen.","Nothing has been saved yet.","Noch nichts gespeichert."));
 let rows=null,sheets=[],layout=null,excluded={},last=null,requestData=null,sourceFile=null,lastGuide=null,mappingsChanged=false,applied=false,guideSearch="",guideFilter="relevant",guidePage=0,guideFocus=null;
 const manualChoices=new Map(),openEditors=new Set();
 d.addEventListener("close",()=>{if(mappingsChanged&&!applied)void config.changed?.(null)});
 const check=btn(t("Voorbeeld vernieuwen","Refresh preview","Vorschau aktualisieren"),()=>void preview(),"hc-tag");check.hidden=true;
 const mapping=btn(t("Koppelingen controleren","Review mappings","Zuordnungen prüfen"),()=>{
  if(pending||!sourceFile||!rows||!layout)return;
  const handoff={file:sourceFile,rows,date:date.value,delimiter:delim.value,sheetIndex:Number(sheet.value)||0,excluded:{...excluded}};
  d.addEventListener("close",()=>void mappingDialog(config,overview,handoff),{once:true});d.close()
 },"hc-tag");mapping.hidden=true;
 const apply=btn(t("Voorraad bijwerken","Update stock","Bestand aktualisieren"),async()=>{
  if(pending||!last||!requestData||!last.ready)return;
  // A click on the final, count-labelled action is the explicit confirmation.
  const snapshot=requestData,fingerprint=last.fingerprint;
  lock(d,true);
  try{
   const r=await request({...snapshot,action:"apply",fingerprint,confirmed:true});
   applied=true;lock(d,false);d.close();try{await config.changed?.(null)}catch{}
   config.notify?.(t("Voorraad bijgewerkt voor ","Stock updated for ","Bestand aktualisiert für ")+r.result.applied+" "+(r.result.applied===1?t("artikel.","item.","Artikel."):t("artikelen.","items.","Artikel."))+(r.result.skipped?" "+r.result.skipped+" "+t("Excel-regels niet meegenomen.","Excel rows not included.","Excel-Zeilen nicht übernommen."):""))
  }catch(err){
   lock(d,false);invalidate();check.hidden=false;
   feedback.textContent=errorText(err)+" "+t("Vernieuw het voorbeeld en bevestig opnieuw.","Refresh the preview and confirm again.","Vorschau aktualisieren und erneut bestätigen.")
  }
 },"primary hi-preview-apply");
 const footer=n("div","hi-preview-footer",footerNote,n("div","hi-preview-actions",mapping,check,apply));
 function invalidate(){
  last=null;lastGuide=null;requestData=null;apply.disabled=true;apply.hidden=true;apply.textContent=t("Voorraad bijwerken","Update stock","Bestand aktualisieren");
  footerNote.textContent=mappingsChanged?t("Artikelkeuze bewaard. De voorraadaantallen uit Excel zijn nog niet overgenomen.","Item choice saved. Stock quantities from Excel have not been applied yet.","Artikelzuordnung gespeichert. Bestandsmengen aus Excel noch nicht übernommen."):t("Je bekijkt eerst een voorbeeld. Daarna kies je wat je bijwerkt.","You will see a preview first. Then choose what to update.","Zuerst wird eine Vorschau angezeigt. Danach auswählen, was aktualisiert wird.")
 }
 function clear(reset=true){
  invalidate();results.replaceChildren();mapping.hidden=true;
  if(reset){excluded={};manualChoices.clear();openEditors.clear();guidePage=0;guideFilter="relevant";guideSearch=""}
 }
 function updateSourceNote(){
  sourceNote.textContent=layout?(layout.kind==="free"?t("Vrije voorraad uit Exact","Free stock from Exact","Freier Bestand aus Exact"):t("Fysieke voorraad uit Exact","Physical stock from Exact","Physischer Bestand aus Exact"))+(date.value?" · "+new Date(date.value).toLocaleString(t("nl-NL","en-GB","de-DE"),{dateStyle:"medium",timeStyle:"short"}):""):t("Nog twee gegevens nodig om dit bestand te herkennen.","Two details are needed to recognise this file.","Zwei Angaben sind erforderlich, um diese Datei zu erkennen.")
 }
 function populate(resetDate=true){
  clear();layout=exactLayout(rows);
  if(!layout&&rows.some(r=>r.some(x=>/vrije\s+voorraad/i.test(String(x)))))throw Error("invalid_selection");
  const header=rows[layout?.index??0];if(!header?.length)throw Error("invalid_selection");
  for(const el of [code,quantity]){
   el.replaceChildren();const blank=e("option",t("Kies kolom","Choose column","Spalte wählen"));blank.value="";el.append(blank);
   header.forEach((value,i)=>{const o=e("option",String(i+1)+" · "+value);o.value=String(i);el.append(o)})
  }
  if(layout){code.value=String(layout.columns.code);quantity.value=String(layout.columns.quantity);if(resetDate)date.value=layout.date||""}
  else if(resetDate)date.value="";
  code.disabled=quantity.disabled=!!layout;
  advanced.hidden=!!layout;advanced.open=!layout;sourceDetails.hidden=false;sourceDetails.open=!date.value;
  delimLabel.hidden=/\.xlsx$/i.test(sourceFile?.name||"");
  check.hidden=!!layout;
  updateSourceNote()
 }
 function failedFile(err){
  rows=null;layout=null;clear();advanced.hidden=true;sourceDetails.hidden=true;check.hidden=true;
  sourceNote.textContent=t("Bestand niet ingelezen.","File not loaded.","Datei nicht eingelesen.");
  feedback.textContent=err?.message==="csv_encoding"?t("Sla het bestand op als CSV UTF-8.","Save the file as CSV UTF-8.","Datei als CSV UTF-8 speichern."):t("Bestand niet leesbaar. Gebruik Excel (.xlsx) of CSV UTF-8 zonder formules in de voorraadkolommen.","File unreadable. Use Excel (.xlsx) or UTF-8 CSV without formulas in stock columns.","Datei nicht lesbar. Excel (.xlsx) oder UTF-8 CSV ohne Formeln in Bestandsspalten verwenden.")
 }
 async function readFile(f,restore=null){
  rows=null;layout=null;sourceFile=f||null;clear();advanced.hidden=true;sourceDetails.hidden=true;check.hidden=true;sheetLabel.hidden=true;sheet.hidden=true;sheet.replaceChildren();sheets=[];
  filename.textContent=f?f.name:t("Kies je voorraadbestand uit Exact","Choose your stock file from Exact","Bestandsdatei aus Exact auswählen");chooseFile.textContent=f?t("Ander bestand kiezen","Choose another file","Andere Datei auswählen"):t("Kies Excel-bestand","Choose Excel file","Excel-Datei auswählen");chooseFile.className=f?"hc-tag":"primary";d.classList.toggle("hi-file-selected",!!f);
  if(!f){sourceNote.textContent=t("Kies een bestand om het voorbeeld te zien.","Choose a file to see the preview.","Datei für Vorschau auswählen.");return}
  feedback.textContent=t("Bestand lezen…","Reading file…","Datei lesen…");
  if(restore?.delimiter)delim.value=restore.delimiter;
  lock(d,true);
  try{
   if(/\.xlsx$/i.test(f.name)){
    sheets=await xlsxSheets(f);
    for(const [i,s] of sheets.entries()){const o=e("option",s.name);o.value=String(i);sheet.append(o)}
    const i=Math.min(Math.max(0,restore?.sheetIndex||0),sheets.length-1);sheet.value=String(i);sheet.hidden=sheetLabel.hidden=sheets.length<=1;rows=await sheets[i].read()
   }else{
    if(f.size>500000)throw Error("invalid_selection");
    let text;try{text=new TextDecoder("utf-8",{fatal:true}).decode(await f.arrayBuffer())}catch{throw Error("csv_encoding")}
    rows=parseDelimited(text,delim.value)
   }
   populate();
   if(restore){if(restore.date)date.value=restore.date;excluded={...restore.excluded}}
   feedback.textContent="";
  }catch(err){failedFile(err)}
  finally{lock(d,false);code.disabled=quantity.disabled=!!layout;apply.disabled=true}
  if(rows&&layout)await preview()
 }
 file.onchange=()=>void readFile(file.files[0]);delim.onchange=()=>{if(sourceFile&&!/\.xlsx$/i.test(sourceFile.name))void readFile(sourceFile)};
 sheet.onchange=async()=>{
  if(pending)return;
  rows=null;clear();lock(d,true);try{rows=await sheets[Number(sheet.value)].read();populate();feedback.textContent=""}catch(err){failedFile(err)}finally{lock(d,false);code.disabled=quantity.disabled=!!layout;apply.disabled=true}
  if(rows&&layout)await preview()
 };
 for(const x of [code,quantity,date])x.onchange=()=>{clear(false);if(x!==date)excluded={};manualChoices.clear();openEditors.clear();if(rows)void preview()};
  // A website-first review. Current workbook rows are ephemeral until the user checks a link.
 function renderGuided(res,input,guide){
  const targets=guide.targets,all=guide.rows,byCode=new Map(all.map(r=>[r.code,r]));
  const fileRows=all.filter(r=>r.in_file),available=fileRows.filter(r=>!r.ignored&&!r.stale&&!r.incompatible&&possibleUnit(r));
  const resultRows=new Map(res.rows.map(r=>[r.code,r]));
  // Saved hints arrive with the preview. A colleague never needs a second workbook.
  const forMatching=all.map(r=>!r.in_file||r.stale||r.incompatible?{...r,status:"ignored"}:r);
  const suggestions=matchingSuggestions(forMatching,targets);
  const proposed=new Map(),claimedDrafts=new Set(Array.from(manualChoices.values()).filter(Boolean));
  for(const r of available){const s=suggestions.get(r.code);if(s?.candidate&&!claimedDrafts.has(r.code)&&!proposed.has(s.candidate))proposed.set(s.candidate,r)}
  const byUnit=new Map(all.filter(r=>r.unit).map(r=>[r.unit,r]));
  const entries=targets.map(x=>{
   const old=byUnit.get(x.id),choice=manualChoices.get(x.id),r=choice!==undefined?byCode.get(choice):old?.in_file?old:old?null:proposed.get(x.id)||null;
   // Invalid/duplicate rows are excluded from matching, but still need a clear warning
   // beside an existing mapped item rather than looking like an absent workbook row.
   const source=r?.in_file?r:null,pr=source?resultRows.get(source.code):old?resultRows.get(old.code):null;
   const linked=!!(source?.unit===x.id&&source.status==="linked"&&pr?.unit===x.id);
   const state=source?linked?pr.status==="ready"?"ready":pr.status==="excluded"?"excluded":pr.status==="already_imported"?"unchanged":"blocked":source.stale||source.incompatible||!possibleUnit(source)||source.ignored||source.unit&&source.unit!==x.id?"blocked":"proposed":pr&&!['excluded','ignored'].includes(pr.status)?"blocked":"missing";
   return {x,old,source,pr,linked,state}
  });
  const proposedCount=entries.filter(a=>a.state==="proposed").length,missing=entries.filter(a=>a.state==="missing").length,blocked=entries.filter(a=>a.state==="blocked").length,done=entries.filter(a=>a.state==="unchanged").length;
  const heading=n("div","hi-preview-heading",e("h3",t("Controleer de voorraad","Review stock","Bestand prüfen")),muted(res.ready+" "+(res.ready===1?t("artikel klaar om bij te werken","item ready to update","Artikel zur Aktualisierung bereit"):t("artikelen klaar om bij te werken","items ready to update","Artikel zur Aktualisierung bereit"))));
  results.replaceChildren(heading);
  const instruction=proposedCount||blocked?(res.ready?t("Bekende artikelen zijn al herkend. Bij ‘Even controleren’ vragen we alleen om de keuzes die nog nodig zijn. Je kunt de overige artikelen alvast bijwerken.","Known items have been recognised. ‘Needs a look’ only shows choices that still need your attention. You can already update the other items.","Bekannte Artikel wurden erkannt. Unter ‘Kurz prüfen’ stehen nur noch offene Entscheidungen. Die übrigen Artikel können bereits aktualisiert werden."):t("Deze artikelen hebben nog een keuze of correctie nodig. Controleer de gemarkeerde regels; daarna kun je de voorraad bijwerken.","These items need a choice or correction. Review the marked rows; then you can update stock.","Für diese Artikel ist noch eine Auswahl oder Korrektur erforderlich. Markierte Zeilen prüfen; danach kann der Bestand aktualisiert werden.")):t("Je eerdere artikelkeuzes zijn hergebruikt. Vergelijk de aantallen en klik onderaan op Voorraad bijwerken.","Your earlier item choices have been reused. Compare the quantities, then update stock below.","Bisherige Artikelzuordnungen wurden übernommen. Mengen vergleichen und unten den Bestand aktualisieren.");
  results.append(n("div","hi-guide-instruction",muted(instruction)));
  const search=e("input");search.type="search";search.placeholder=t("Zoek op productnaam, merk of artikelcode","Search product, brand or item code","Produkt, Marke oder Artikelcode suchen");search.setAttribute("aria-label",t("Zoek websiteproduct","Search website item","Website-Artikel suchen"));search.value=guideSearch;
  const filters=n("div","hi-guide-tabs");filters.setAttribute("aria-label",t("Artikelen bekijken","View items","Artikel anzeigen"));
  const groups=[
   ["relevant",t("Bijwerken","Update","Aktualisieren"),entries.filter(a=>["ready","excluded"].includes(a.state)).length],
   ["review",t("Even controleren","Needs a look","Kurz prüfen"),proposedCount+blocked],
   ["other",t("Niet bijwerken","Not updating","Nicht aktualisieren"),missing+done],
   ["all",t("Alles","All","Alle"),entries.length]
  ];
  // First visits show the choices that matter, without treating absent articles as errors.
  if(guideFilter==="relevant"&&!entries.some(a=>["ready","excluded"].includes(a.state))&&(proposedCount||blocked))guideFilter="review";
  if(guideFilter==="review"&&!proposedCount&&!blocked&&res.ready)guideFilter="relevant";
  for(const [key,label,count] of groups){const tab=btn(label+" · "+count,()=>{guideFilter=key;guidePage=0;draw()},"hc-tag");tab.dataset.guideFilter=key;filters.append(tab)}
  const list=n("div","hi-guide-list"),pages=n("div","hi-guide-pages");
  const sourceLabel=x=>({instock:t("Op voorraad","In stock","Auf Lager"),outofstock:t("Niet op voorraad","Out of stock","Nicht auf Lager"),onbackorder:t("Nabestelling","Backorder","Nachbestellung"),conflict:t("Verschilt per taal","Differs by language","Je Sprache unterschiedlich")})[x.website_status]||t("Geen voorraadgetal bekend","No quantity known","Keine Bestandsmenge bekannt");
  function valueBox(label,value,note=""){return n("div","hi-guide-value",muted(label),e("strong",dash(value)),note?muted(note):null)}
  async function confirm(a,action){
   if(pending||!a.source||!requestData)return;
   const r=a.source,previous=a.old&&a.old.code!==r.code?a.old.code:null;
   const snapshot=requestData;
   lock(d,true);
   feedback.textContent=t("Artikelkoppeling opslaan…","Saving item link…","Artikelzuordnung speichern…");
   try{
    await request({...snapshot,action:"guided_confirm",code:r.code,unit:a.x.id,replace_code:previous,pieces_confirmed:missingUnit(r),confirmed:true,review_revision:guide.revision});
    mappingsChanged=true;manualChoices.delete(a.x.id);openEditors.delete(a.x.id);guideFocus=a.x.id;
    lock(d,false);await preview();
   }catch(err){
    lock(d,false);invalidate();check.hidden=false;
    feedback.textContent=t("Koppeling niet gewijzigd. ","Link not changed. ","Zuordnung unverändert. ")+errorText(err)+" "+t("Vernieuw het voorbeeld en probeer opnieuw.","Refresh the preview and try again.","Vorschau aktualisieren und erneut versuchen.")
   }
  }
  function draw(){
   const q=guideSearch.trim().toLowerCase(),requestedFocus=guideFocus;
   for(const tab of filters.children)tab.setAttribute("aria-pressed",String(tab.dataset.guideFilter===guideFilter));
   const inGroup=a=>guideFilter==="all"||(guideFilter==="relevant"?["ready","excluded"].includes(a.state):guideFilter==="review"?["proposed","blocked"].includes(a.state):["missing","unchanged"].includes(a.state));
   const filtered=entries.filter(a=>inGroup(a)&&(!q||[a.x.name,a.x.brand,a.x.sku,a.x.gtin,...(a.x.attributes||[]).map(b=>b.option),a.source?.code,a.source?.metadata.description].filter(Boolean).join(" ").toLowerCase().includes(q)));
   // First-time review starts with suggestions, not a collapsed list of unknown Exact records.
   if(guideFilter==="all"&&!q)filtered.sort((a,b)=>({proposed:0,ready:1,excluded:2,blocked:3,missing:4,unchanged:5})[a.state]-({proposed:0,ready:1,excluded:2,blocked:3,missing:4,unchanged:5})[b.state]||a.x.name.localeCompare(b.x.name));
   const lastPage=Math.max(0,Math.ceil(filtered.length/25)-1);if(guideFocus){const index=filtered.findIndex(a=>a.x.id===guideFocus);if(index>=0)guidePage=Math.floor(index/25);guideFocus=null}guidePage=Math.min(guidePage,lastPage);
   list.replaceChildren();
   for(const a of filtered.slice(guidePage*25,guidePage*25+25)){
    const {x,old,source,pr,state}=a;
    const variant=(x.attributes||[]).map(b=>b.option).filter(Boolean).join(" / ");
    const photo=e("div",null,"hi-guide-photo");
    if(x.image){const img=e("img");img.src=x.image;img.alt="";img.loading="lazy";img.onerror=()=>{photo.replaceChildren(e("span","—"))};photo.append(img)}else photo.append(e("span","—"));
    const product=n("div","hi-guide-product",photo,n("div","",e("strong",x.name),variant?e("div",variant,"hi-guide-variant"):null,muted([x.brand,x.sku].filter(Boolean).join(" · "))));
    const websiteNote=sourceLabel(x)+(x.website_as_of?" · "+dateLabel(x.website_as_of):"");
    const isFree=input.kind==="free",current=isFree?x.free_stock:x.physical_stock;
    const currentNote=isFree?(x.free_as_of?dateLabel(x.free_as_of):t("Nog niet ingelezen","Not imported yet","Noch nicht importiert")):t("Fysieke voorraad","Physical stock","Physischer Bestand");
    const delta=pr&&current!==null&&current!==undefined&&pr.quantity!==null&&pr.quantity!==undefined?pr.quantity-current:null;
    const deltaNote=delta===0?(state==="ready"&&isFree?t("Zelfde aantal · nieuwe peildatum","Same quantity · new snapshot date","Gleiche Menge · neuer Stichtag"):t("Zelfde aantal","Same quantity","Gleiche Menge")):delta!==null?(delta>0?"+":"")+delta+" "+t("verschil","difference","Differenz"):"";
    const values=n("div","hi-guide-values hi-guide-compare",valueBox(t("Nu in Holomed","Now in Holomed","Aktuell in Holomed"),current,currentNote),valueBox(t("Uit Excel","From Excel","Aus Excel"),pr?.quantity,deltaNote));
    const website=n("details","hi-guide-website",e("summary",t("Websitevoorraad vergelijken","Compare website stock","Website-Bestand vergleichen")),valueBox(t("FinalVit · laatst opgehaald","FinalVit · last fetched","FinalVit · zuletzt abgerufen"),x.website_stock,websiteNote),muted(t("Dit is de afzonderlijke websitevoorraad. Deze import werkt de voorraad in Holomed bij.","This is the separate website stock. This import updates stock in Holomed.","Dies ist der separate Website-Bestand. Dieser Import aktualisiert den Bestand in Holomed.")));
    const status=a.linked?"linked":state==="proposed"?"proposed":"unmatched";
    const statusText=state==="ready"?t("Herkend","Recognised","Erkannt"):state==="proposed"?t("Hoort deze Excel-regel bij dit artikel?","Does this Excel row belong to this item?","Gehört diese Excel-Zeile zu diesem Artikel?"):state==="missing"?t("Niet gevonden in dit bestand","Not found in this file","In dieser Datei nicht gefunden"):a.linked?importStatus(pr.status):t("Controle nodig","Needs review","Prüfung nötig");
    const mark=n("span","hi-map-lamp-label",e("span",null,"hi-map-lamp hi-map-"+status),e("span",statusText));
    const exactName=source?source.metadata.description:state==="blocked"?pr?.description||old?.metadata.description||old?.code:t("De bestaande voorraad blijft behouden.","Existing stock is retained.","Der bisherige Bestand bleibt erhalten.");
    const match=n("div","hi-guide-match",n("div","hi-guide-match-title",mark,e("strong",exactName)),source?muted(source.code):old?muted((pr?"":t("Vorige code ontbreekt in dit bestand: ","Previous code is missing in this file: ","Bisheriger Code fehlt in dieser Datei: "))+old.code):null);
    if(source&&state==="proposed"){
     if(old&&old.code!==source.code)match.append(muted(t("Vervangt koppeling met ","Replaces link to ","Ersetzt Zuordnung mit ")+old.code));
     if(missingUnit(source))match.append(muted(t("Excel vermeldt geen eenheid. Bevestig alleen als dit aantal stuks/verkoopverpakkingen is, geen doos- of bulkverpakking.","Excel does not specify a unit. Confirm only if the quantity counts individual retail packs, not cases or bulk packs.","Excel nennt keine Einheit. Nur bestätigen, wenn die Menge einzelne Verkaufspackungen zählt, keine Kartons oder Großgebinde.")));
    }
    if(state==="blocked"&&pr)match.append(muted(importStatus(pr.status)));
    if(source?.hint?.note&&["proposed","blocked"].includes(state))match.append(muted(source.hint.note));
    const actions=n("div","hi-guide-row-actions");
    if(state==="proposed"){
     const text=old&&old.code!==source.code?(missingUnit(source)?t("Vervang · stuks","Replace · pieces","Ersetzen · Stück"):t("Vervang koppeling","Replace link","Zuordnung ersetzen")):missingUnit(source)?t("Klopt, stuks","Correct, pieces","Stimmt, Stück"):t("Klopt","Correct","Stimmt");
     const check=btn("✓ "+text,()=>void confirm(a,check),"hi-guide-confirm");check.setAttribute("aria-label",x.name+" · "+text);actions.append(check)
    }
    const edit=btn(t("Ander artikel kiezen","Choose another item","Anderen Artikel wählen"),()=>{if(openEditors.has(x.id))openEditors.delete(x.id);else openEditors.add(x.id);draw();Array.from(list.children).find(row=>row.dataset.guideUnit===String(x.id))?.querySelector(".hi-guide-editor input")?.focus()},"hc-tag hi-guide-edit");edit.setAttribute("aria-label",x.name+" · "+t("Ander artikel kiezen","Choose another item","Anderen Artikel wählen"));edit.setAttribute("aria-expanded",String(openEditors.has(x.id)));actions.append(edit);
    if(a.linked&&(state==="ready"||pr?.status==="excluded")){
     const include=e("input");include.type="checkbox";include.checked=pr.status==="ready";include.setAttribute("aria-label",pr.code+" "+t("importeren","import","importieren"));
     include.onchange=()=>{excluded[pr.index]=!include.checked;guideFocus=x.id;void preview()};
     actions.append(n("label","hi-guide-include",include,e("span",t("Meenemen","Include","Mitnehmen"))))
    }
    const editor=n("div","hi-guide-editor");
    if(openEditors.has(x.id)){
     const find=e("input");find.type="search";find.placeholder=t("Zoek in dit Excel-bestand","Search this workbook","In dieser Excel-Datei suchen");find.setAttribute("aria-label",x.name+" · "+find.placeholder);
     const choices=n("div","hi-guide-choices");
     const items=available.filter(r=>(!r.unit||r.unit===x.id)&&(!Array.from(manualChoices.entries()).some(([id,code])=>id!==x.id&&code===r.code)));
     function fill(){
      const q=find.value.toLowerCase().trim(),matches=items.filter(r=>!q||[r.code,r.metadata.description].join(" ").toLowerCase().includes(q));
      choices.replaceChildren();
      for(const r of matches.slice(0,8)){
       const rr=resultRows.get(r.code),choice=btn("",()=>{
        manualChoices.set(x.id,r.code);openEditors.delete(x.id);guideFocus=x.id;guideFilter="all";
        // A replacement draft must not silently import the old confirmed code.
        if(old&&old.code!==r.code){const previous=resultRows.get(old.code);if(previous)excluded[previous.index]=true}
        void preview()
       },"hi-guide-choice");
       choice.dataset.exactCode=r.code;choice.append(n("span","",e("strong",r.metadata.description),muted(r.code)),n("span","",e("strong",dash(rr?.quantity)),muted(t("in Excel","in Excel","in Excel"))));choices.append(choice)
      }
      if(matches.length>8)choices.append(muted(t("Typ een naam of artikelcode om gerichter te zoeken.","Type a name or item code to narrow the results.","Name oder Artikelcode eingeben, um die Suche einzugrenzen.")));
      if(!matches.length)choices.append(muted(t("Geen beschikbaar artikel gevonden. Probeer een andere naam of code.","No available item found. Try another name or code.","Kein verfügbarer Artikel gefunden. Anderen Namen oder Code versuchen.")));
     }
     fill();find.oninput=fill;
     editor.append(find,choices,muted(t("Kies een artikel. Je bevestigt de nieuwe keuze daarna bij het product.","Choose an item. Then confirm the new choice next to the product.","Artikel auswählen. Die neue Auswahl anschließend beim Produkt bestätigen.")))
    }
    const row=n("section","hi-guide-row",product,values,n("div","hi-guide-matcharea",match,actions),editor,website);
    row.dataset.guideUnit=x.id;row.dataset.status=state;list.append(row)
   }
   if(!filtered.length)list.append(muted(t("Geen producten in deze selectie.","No items in this selection.","Keine Artikel in dieser Auswahl.")));
   const prev=btn("‹",()=>{guidePage--;draw()},"hc-tag"),next=btn("›",()=>{guidePage++;draw()},"hc-tag");prev.disabled=guidePage===0;next.disabled=guidePage===lastPage;
   pages.replaceChildren(muted(filtered.length+" "+(filtered.length===1?t("artikel","item","Artikel"):t("artikelen","items","Artikel"))));if(lastPage)pages.append(muted(t("Pagina ","Page ","Seite ")+(guidePage+1)+" / "+(lastPage+1)),prev,next);
   if(requestedFocus){const focusedRow=Array.from(list.children).find(row=>row.dataset.guideUnit===String(requestedFocus));(focusedRow?.querySelector(".hi-guide-confirm,.hi-guide-include input")||list.querySelector(".hi-guide-confirm")||focusedRow?.querySelector(".hi-guide-edit"))?.focus()}
  }
  search.oninput=()=>{guideSearch=search.value;guidePage=0;draw()};
  results.append(filters,n("div","hi-guide-filters hi-guide-search",search),list,pages);draw();
  const shown=new Set(entries.map(a=>a.source?.code||a.pr?.code).filter(Boolean)),outside=res.rows.filter(r=>!shown.has(r.code));
  if(outside.length){
   const details=n("details","hi-preview-exceptions",e("summary",outside.length+" "+t("overige Excel-regels · niet meegenomen","other Excel rows · not included","weitere Excel-Zeilen · nicht übernommen")));
   const body=n("div","hi-guide-outside");for(const r of outside)body.append(n("div","hi-guide-outside-row",n("div","",e("strong",r.description||r.code),muted(r.code)),e("span",dash(r.quantity)),muted(importStatus(r.status))));
   details.append(muted(t("Deze Excel-regels worden nu niet meegenomen. Hieronder zie je waarom. Dit kunnen bijvoorbeeld groothandelsartikelen zijn. Wil je een regel aan een product koppelen? Zoek het product hierboven bij Alles en kies Ander artikel kiezen.","These Excel rows are not being included. The reasons are shown below. They may be wholesale items, for example. To link a row to a product, find the product under All above and choose another item.","Diese Excel-Zeilen werden jetzt nicht übernommen. Die Gründe stehen unten. Dies können zum Beispiel Großhandelsartikel sein. Um eine Zeile zuzuordnen, das Produkt oben unter Alle suchen und einen anderen Artikel wählen.")),body);results.append(details)
  }
  if(!targets.length)results.append(n("div","hi-preview-empty",e("strong",t("Er zijn nog geen websiteproducten opgehaald.","No website items have been fetched yet.","Noch keine Website-Artikel abgerufen.")),muted(t("Sluit dit venster en actualiseer eerst FinalVit in Assortiment.","Close this window and refresh FinalVit in Catalogue first.","Fenster schließen und zuerst FinalVit im Sortiment aktualisieren."))));
  const alreadyComplete=done>0&&!entries.some(a=>["ready","excluded","proposed","blocked"].includes(a.state));
  if(alreadyComplete)results.prepend(n("div","hi-preview-empty hi-preview-complete",e("strong",t("Deze voorraad staat al in Holomed.","This stock is already in Holomed.","Dieser Bestand ist bereits in Holomed.")),muted(t("Dezelfde aantallen en datum zijn al verwerkt. Je kunt dit venster sluiten.","The same quantities and date have already been processed. You can close this window.","Dieselben Mengen und dasselbe Datum wurden bereits verarbeitet. Dieses Fenster kann geschlossen werden."))));
  const saved=mappingsChanged?t("Artikelkeuze bewaard. ","Item choice saved. ","Artikelzuordnung gespeichert. "):"";
  footerNote.textContent=saved+(res.ready?t("Je werkt de geselecteerde voorraad bij in Holomed.","You are updating the selected stock in Holomed.","Der ausgewählte Bestand wird in Holomed aktualisiert.")+(proposedCount+blocked?" "+(proposedCount+blocked)+" "+t("artikelen wachten nog op controle.","items still need a review.","Artikel müssen noch geprüft werden."):""):alreadyComplete?t("Geen nieuwe voorraad om over te nemen.","No new stock to apply.","Kein neuer Bestand zu übernehmen."):proposedCount||blocked?t("Bekijk Even controleren. De voorraadaantallen zijn nog niet overgenomen.","Open Needs a look. Stock quantities have not been applied yet.","Kurz prüfen öffnen. Bestandsmengen noch nicht übernommen."):t("Selecteer een artikel om bij te werken. De bestaande voorraad blijft behouden.","Select an item to update. Existing stock is retained.","Artikel zum Aktualisieren auswählen. Der bisherige Bestand bleibt erhalten."));
  apply.textContent=res.ready?t("Voorraad van ","Update stock for ","Bestand für ")+res.ready+" "+(res.ready===1?t("artikel bijwerken","item","Artikel aktualisieren"):t("artikelen bijwerken","items","Artikel aktualisieren")):t("Geen artikelen geselecteerd","No items selected","Keine Artikel ausgewählt");
  const visible=new Set(entries.filter(a=>a.linked&&a.pr?.status==="ready").map(a=>a.x.id));
  const complete=res.rows.filter(r=>r.status==="ready").every(r=>visible.has(r.unit));
  apply.disabled=!res.ready||!complete;apply.hidden=!complete||alreadyComplete;mapping.hidden=true;
  if(!complete)footerNote.textContent=t("Niet alle importregels zijn zichtbaar bij de websiteproducten. Vernieuw het voorbeeld of kies de juiste artikelen.","Not all import rows are visible among the website items. Refresh or choose the correct items.","Nicht alle Importzeilen sind bei Website-Artikeln sichtbar. Vorschau aktualisieren oder Artikel wählen.");
 }

 function renderPreview(res,input){
  const count=s=>res.rows.filter(r=>s.includes(r.status)).length;
  const attention=res.rows.length-count(["ready","excluded","ignored","already_imported"]);
  const skipped=count(["excluded","ignored"]),done=count(["already_imported"]);
  const stat=(value,label,cls="")=>n("div","hi-preview-stat "+cls,e("strong",value),muted(label));
  const stats=n("div","hi-preview-stats",stat(res.ready,t("Klaar voor import","Ready to import","Importbereit"),"hi-preview-good"),stat(attention,t("Te controleren","Needs review","Zu prüfen"),attention?"hi-preview-review":""),stat(done,t("Al verwerkt","Already imported","Bereits importiert")),stat(skipped,t("Niet meenemen","Skipped","Übersprungen")));
  const isFree=input.kind==="free";
  const tableFor=(records,withChoice)=>{
   const head=[withChoice?t("Mee","Include","Mitnehmen"):"",t("Artikel","Item","Artikel"),t("Nu","Now","Aktuell"),"Exact",t("Status","Status","Status")];
   const tbody=e("tbody"),table=n("table","hc-table hi-preview-table",n("thead","",n("tr","",...head.map(x=>e("th",x)))),tbody);
   for(const r of records){
    const include=e("input");include.type="checkbox";include.setAttribute("aria-label",r.code+" "+t("importeren","import","importieren"));include.checked=r.status==="ready";include.disabled=!["ready","excluded"].includes(r.status);
    include.onchange=()=>{excluded[r.index]=!include.checked;void preview()};
    const name=r.name?[r.name,r.variant].filter(Boolean).join(" · "):r.description||r.code;
    const sub=[r.code,r.sku&&r.sku!==r.code?r.sku:null].filter(Boolean).join(" · ");
    const delta=r.current!==null&&r.current!==undefined&&r.quantity!==null&&r.quantity!==undefined?r.quantity-r.current:null;
    const value=n("td","hi-preview-value",e("strong",dash(r.quantity)),delta!==null&&delta!==0?e("span",(delta>0?"+":"")+delta,"hi-preview-delta"):null);
    const statusClass=r.status==="ready"?"ready":["excluded","ignored","already_imported"].includes(r.status)?"neutral":"review";
    tbody.append(n("tr","",n("td","",withChoice?include:null),n("td","hi-preview-item",e("strong",name),muted(sub)),e("td",dash(r.current)),value,n("td","",e("span",importStatus(r.status),"hi-preview-status "+statusClass))))
   }
   return n("div","hc-scroll hi-import-table",table)
  };
  const relevant=res.rows.filter(r=>r.unit!==null&&r.unit!==undefined||["ready","excluded"].includes(r.status));
  const other=res.rows.filter(r=>!relevant.includes(r));
  const heading=n("div","hi-preview-heading",e("h3",t("Importvoorbeeld","Import preview","Importvorschau")),muted(res.rows.length+" "+t("regels in dit bestand · ","rows in this file · ","Zeilen in dieser Datei · ")+(isFree?t("Vrije voorraad","Free stock","Freier Bestand"):t("Fysieke voorraad","Physical stock","Physischer Bestand"))));
  results.replaceChildren(heading,stats);
  if(relevant.length)results.append(muted(t("Vergelijk de huidige voorraad met de Excel-waarde. Vink een artikel uit als je het deze keer niet wilt meenemen.","Compare current stock with the Excel value. Untick an item to skip it this time.","Aktuellen Bestand mit Excel-Wert vergleichen. Nicht zu importierende Artikel abwählen.")),tableFor(relevant,true));
  if(other.length){
   const details=n("details","hi-preview-exceptions",e("summary",other.length+" "+t("Exact-regels zonder bruikbare koppeling / buiten selectie","Exact rows without usable link / outside selection","Exact-Zeilen ohne nutzbare Zuordnung / außerhalb Auswahl")),tableFor(other,false));results.append(details)
  }
  if(attention){
   const note=t("Onbekende of gewijzigde koppelingen worden niet geïmporteerd. Controleer ze zo nodig via Koppelingen controleren. Ontbrekende artikelen blijven ongewijzigd.","Unknown or changed links are not imported. Review them using Review mappings if needed. Missing items remain unchanged.","Unbekannte oder geänderte Zuordnungen werden nicht importiert. Bei Bedarf Zuordnungen prüfen. Fehlende Artikel bleiben unverändert.");
   results.append(muted(note))
  }
  mapping.hidden=!layout||!res.rows.some(r=>["unmatched","ambiguous","unit_review","source_changed","mapping_conflict"].includes(r.status));
  if(!res.ready){
   results.append(n("div","hi-preview-empty",e("strong",t("Er is nog niets om te importeren.","Nothing is ready to import yet.","Noch nichts importbereit.")),muted(mapping.hidden?t("Er zijn geen nieuwe, geldige voorraadregels geselecteerd.","No new valid stock rows are selected.","Keine neuen gültigen Bestandszeilen ausgewählt."):t("Bevestig eerst de juiste artikelkoppelingen. Het bestand gaat mee naar de mapping.","Confirm the correct item links first. The file is carried over to mapping.","Zuerst die richtigen Artikelzuordnungen bestätigen. Die Datei wird übernommen."))))
  }
  footerNote.textContent=res.ready?res.ready+" "+t("artikelen worden verwerkt; ","items will be imported; ","Artikel werden importiert; ")+res.blocked+" "+t("blijven ongewijzigd.","remain unchanged.","bleiben unverändert."):t("Er is niets gewijzigd.","Nothing has changed.","Nichts geändert.");
  apply.textContent=res.ready?t("Voorraad van ","Update stock for ","Bestand für ")+res.ready+" "+(res.ready===1?t("artikel bijwerken","item","Artikel aktualisieren"):t("artikelen bijwerken","items","Artikel aktualisieren")):t("Geen artikelen geselecteerd","No items selected","Keine Artikel ausgewählt");
  apply.disabled=!res.ready;apply.hidden=false
 }
 async function preview(){
  if(pending)return;
  invalidate();check.hidden=true;mapping.hidden=true;
  if(!rows||code.value===""||quantity.value===""||code.value===quantity.value){check.hidden=false;feedback.textContent=t("Kies de kolom met de artikelcode en de kolom met het voorraadaantal.","Choose the item code column and the stock quantity column.","Spalten für Artikelcode und Bestandsmenge auswählen.");return}
  if(!date.value){sourceDetails.open=true;feedback.textContent=t("Op welke datum is deze voorraad geteld? Die datum ontbreekt in het bestand.","On which date was this stock counted? The date is missing from the file.","An welchem Datum wurde dieser Bestand erfasst? Das Datum fehlt in der Datei.");date.focus();return}
  const when=new Date(date.value);if(Number.isNaN(when.valueOf())){feedback.textContent=errorText(Error("invalid_selection"));return}
  updateSourceNote();
  lock(d,true);feedback.textContent=t("Voorraad en koppelingen vergelijken…","Comparing stock and mappings…","Bestand und Zuordnungen vergleichen…");
  try{
   const c=Number(code.value),q=Number(quantity.value);
   const imported=layout?exactRows(rows,layout):rows.slice(1).map(r=>({code:String(r[c]??"").trim(),quantity:String(r[q]??"").trim()}));
   const input={kind:layout?.kind||"physical",as_of:when.toISOString(),rows:imported.map((r,i)=>({...r,...(excluded[i]?{skip:true}:{})}))};
   const response=await request({action:layout?"guided_preview":"preview",...input});const res=response.preview;
   lock(d,false);code.disabled=quantity.disabled=!!layout;last=res;lastGuide=response.guide||null;requestData=input;
   if(lastGuide)renderGuided(res,input,lastGuide);else renderPreview(res,input);
   feedback.textContent=mappingsChanged?t("Artikelkeuze bewaard. De voorraadaantallen uit Excel zijn nog niet overgenomen.","Item choice saved. Stock quantities from Excel have not been applied yet.","Artikelzuordnung gespeichert. Bestandsmengen aus Excel noch nicht übernommen."):""
  }catch(err){if(pending)lock(d,false);invalidate();results.replaceChildren();check.hidden=false;feedback.textContent=errorText(err)}
 }

 invalidate();
 d.append(n("div","hi-preview-source",n("div","hi-preview-file",filename,file,n("div","hi-preview-choose",chooseFile),sourceNote),sourceDetails),advanced,feedback,results,footer);
 if(initial?.file)void readFile(initial.file,initial)
}
async function mountOverview(container,config,kind="stock"){
 options=config;const host=n("section","hi-overview panel",muted(t("Voorraadstatus laden…","Loading inventory status…","Bestandsstatus laden…")));container.append(host);
 let v;try{v=await request()}catch{if(host.isConnected)host.replaceChildren(muted(t("Voorraadstatus niet beschikbaar.","Inventory status unavailable.","Bestandsstatus nicht verfügbar.")));return}
 if(!host.isConnected)return;
 host.replaceChildren();
 const controls=()=>{
  const actions=n("div","hi-import-buttons");
  if(!v.can_edit)return actions;
  const manage=n("details","hi-stock-manage",e("summary",t("Meer voorraadopties","More stock options","Weitere Bestandsoptionen")),muted(t("Een bewaarde artikelkeuze aanpassen? Dat kan hier. Gebruik Voorraad bijwerken voor je volgende Excel-bestand.","Need to change a saved item choice? Do it here. Use Update stock for your next Excel file.","Eine gespeicherte Artikelzuordnung ändern? Das ist hier möglich. Für die nächste Excel-Datei Bestand aktualisieren verwenden.")),btn(t("Bewaarde artikelkoppelingen","Saved item links","Gespeicherte Artikelzuordnungen"),()=>void mappingDialog(config,v),"hc-tag hi-mapping-button"));
  actions.append(btn(t("Voorraad bijwerken","Update stock","Bestand aktualisieren"),()=>void importDialog(config,v),"primary"),manage);return actions
 };
 if(kind==="catalog"){
  const known=v.units.filter(u=>u.quantity!==null).length,freeKnown=v.units.filter(u=>u.free?.quantity!==null&&u.free?.quantity!==undefined).length;
  const summary=n("div","hi-catalog-summary",e("strong",t("Voorraad Holomed","Holomed stock","Holomed-Bestand")),muted(freeKnown+" / "+v.units.length+" "+t("artikelen met vrije voorraad uit Exact","items with free stock from Exact","Artikel mit freiem Bestand aus Exact")),muted(v.last_free_import?t("Voorraad van ","Stock as of ","Bestand vom ")+dateLabel(v.last_free_import.as_of):t("Kies je Excel-bestand om de voorraad over te nemen.","Choose your Excel file to import stock.","Excel-Datei auswählen, um den Bestand zu übernehmen.")));
  const detail=n("details","hi-stock-sources",e("summary",t("Andere voorraadbronnen","Other stock sources","Weitere Bestandsquellen")),muted(known+" / "+v.units.length+" "+t("artikelen met fysieke voorraad","items with physical stock","Artikel mit physischem Bestand")),muted(v.last_import?t("Fysieke voorraad van ","Physical stock as of ","Physischer Bestand vom ")+dateLabel(v.last_import.as_of):t("Nog geen fysieke voorraad uit Exact ingelezen.","No physical stock imported from Exact yet.","Noch kein physischer Bestand aus Exact eingelesen.")));
  summary.append(detail);host.classList.add("hi-catalog-overview");host.append(summary,controls());return
 }
 if(kind==="stock"){
  const latest=v.last_free_import||v.last_import;
  host.append(n("div","hi-overview-head",n("div","",e("h2",t("Voorraad bijwerken","Update stock","Bestand aktualisieren")),muted(latest?t("Voorraad van ","Stock as of ","Bestand vom ")+dateLabel(latest.as_of):t("Kies je Excel-bestand uit Exact.","Choose your Excel file from Exact.","Excel-Datei aus Exact auswählen."))),controls()));
 }
 if(v.import_due||v.alerts.length){
  const alert=n("div","hi-alerts",e("h3",t("Voorraadwaarschuwingen","Inventory alerts","Bestandswarnungen")));
  if(v.import_due)alert.append(muted(t("Exact-voorraadactualisatie nodig: geen import of ouder dan 7 dagen.","Exact stock update due: no import or older than 7 days.","Exact-Bestandsaktualisierung nötig: kein Import oder älter als 7 Tage.")));
  for(const a of v.alerts.slice(0,30)){const row=n("div","hi-alert-row",n("div","",e("strong",a.name),muted([a.sku,scopeName(a.scope,v.groups)].filter(Boolean).join(" · "))),e("span",dash(a.quantity)+" / "+a.threshold,"hi-warning"));
   if(kind==="stock")row.append(btn(t("Beheren","Manage","Verwalten"),()=>void open(config,{id:a.product_id,name:a.name},{id:a.unit_id}),"hc-tag"));alert.append(row)}
  if(v.alerts.length>30)alert.append(muted("+"+(v.alerts.length-30)+" "+t("overige waarschuwingen","more alerts","weitere Warnungen")));
  if(kind==="actions")alert.append(btn(t("Naar Assortiment","Open catalogue","Sortiment öffnen"),config.navigate,"hc-tag"));host.append(alert)
 }else if(kind==="actions")host.remove();
}
window.addEventListener("resize",hideHover);window.addEventListener("scroll",hideHover,true);
window.HolomedInventory={attach,open,mountOverview,parseDelimited,xlsxSheets,exactLayout,exactRows,dossierRows,wooMapping,matchingSuggestions,clearHover:hideHover};
})();
