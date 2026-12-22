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
function dateLabel(s){if(!s)return "—";const d=new Date(s.replace(" ","T")+"Z");return Number.isNaN(d.valueOf())?s:d.toLocaleString(undefined,{dateStyle:"short",timeStyle:"short"})}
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
  panel.replaceChildren(n("div","hi-hover-top",e("strong","Holomed"),e("strong",dash(total))),muted(t("Fysieke voorraad · geen reserveringen verwerkt","Physical stock · reservations not included","Physischer Bestand · Reservierungen nicht berücksichtigt")));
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
  for(const h of item.history||[]){const info=h.kind==="mapping"?t("Exact-koppeling gewijzigd; controleer voorraad","Exact mapping changed; check stock","Exact-Zuordnung geändert; Bestand prüfen"):h.kind==="rules"?t("Kanaalregels gewijzigd","Channel rules changed","Kanalregeln geändert"):dash(h.before?.quantity)+" → "+dash(h.after?.quantity)+" · "+sourceName(h.kind);history.append(n("div","hi-history-row",e("span",info),muted(dateLabel(h.at))))}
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
 const headers={description:"artikelomschrijving",code:"artikel",group_code:"artikelgroep",group_name:"omschrijving",source_status:"status",unit_label:"eenheid",quantity:"voorraad"};
 const index=rows.findIndex(r=>{const h=r.map(normal);return Object.values(headers).every(k=>h.filter(v=>v===k).length===1)});
 if(index<0)return null;
 const h=rows[index].map(normal),columns=Object.fromEntries(Object.entries(headers).map(([k,v])=>[k,h.indexOf(v)]));
 let date="";
 for(const row of rows.slice(0,index)){
  if(normal(row[0]).replace(/:$/,"")!=="peildatum")continue;
  const m=String(row[1]??"").trim().match(/^(\d\d)-(\d\d)-(\d{4})(?:\s+(\d\d):(\d\d):(\d\d))?$/);
  if(m)date=m[3]+"-"+m[2]+"-"+m[1]+ "T"+(m[4]||"00")+":"+(m[5]||"00")+":"+(m[6]||"00");
 }
 return {index,columns,date};
}
function exactRows(rows,layout){
 const fields=layout.columns;
 return rows.slice(layout.index+1).filter(r=>r.some(x=>String(x??"").trim()!=="")&&!(String(r[fields.code]??"").trim()===""&&/^voorraadwaarde\s*:/i.test(String(r[0]??"").trim())))
  .map(r=>Object.fromEntries(Object.entries(fields).map(([k,i])=>[k,String(r[i]??"").trim()])))
}
function snapshotDate(value){const d=new Date(value);if(!value||Number.isNaN(d.valueOf()))throw Error("invalid_selection");return d.toISOString()}
function targetLabel(x){return [x.name,(x.attributes||[]).map(a=>a.option).filter(Boolean).join(" / "),x.sku,x.gtin].filter(Boolean).join(" · ")}
function mappingStatus(s){return({linked:t("Gekoppeld","Linked","Verknüpft"),pending:t("Nog koppelen","Needs mapping","Noch zuordnen"),ignored:t("Genegeerd","Ignored","Ignoriert"),review:t("Controleren","Review","Prüfen")})[s]||s}
function normalizedMatch(s){
 return String(s??"").normalize("NFD").replace(/[\u0300-\u036f]/g,"").toLowerCase()
 .replace(/\bblue\s*ice\s*royal\b/g,"cod liver oil butter oil")
 .replace(/\bx[\s-]*factor(?: gold)?\b/g,"concentrated")
 .replace(/\bclo\b/g,"cod liver oil")
 .replace(/\b(?:regular|unflavoured|unflavored|unflavoured|unflav|neutraal)\b/g,"neutral")
 .replace(/\b(?:cinn|kaneel)\b/g,"cinnamon").replace(/\bchocolade\b/g,"chocolate").replace(/\bsinaasappel\b/g,"orange")
 .replace(/\b(?:caps?|kaps(?:ules)?|capsules?)\b/g,"capsules").replace(/\b(?:gr|gram|grams)\b/g,"g")
 .replace(/(\d)([a-z])/g,"$1 $2").replace(/[^a-z0-9]+/g," ").trim();
}
function candidates(row,targets){
 const source=normalizedMatch(row.metadata.description+" "+row.code),tokens=new Set(source.split(" ").filter(Boolean));
 const quantities=[...tokens].filter(x=>/^\d+$/.test(x)),flavors=["cinnamon","chocolate","orange","neutral"];
 return targets.map(x=>{
  if(x.sku&&x.sku===row.code)return {x,score:1000,reason:"SKU"};
  const dest=normalizedMatch(targetLabel(x)),d=new Set(dest.split(" ").filter(Boolean));
  const common=[...tokens].filter(k=>d.has(k));let score=common.reduce((a,k)=>a+(/^\d+$/.test(k)?2:["oil","capsules","ml","g","tea","liver","fermented"].includes(k)?0.4:2),0);
  if(quantities.length&&[...d].some(k=>/^\d+$/.test(k))&&!quantities.some(k=>d.has(k)))score-=6;
  if(flavors.some(k=>tokens.has(k))&&!flavors.some(k=>tokens.has(k)&&d.has(k)))score-=10;
  if(row.metadata.group_name&&x.brand&&normalizedMatch(row.metadata.group_name).includes(normalizedMatch(x.brand)))score+=3;
  return {x,score,reason:"name"};
 }).filter(x=>x.score>=4).sort((a,b)=>b.score-a.score||targetLabel(a.x).localeCompare(targetLabel(b.x))).slice(0,3)
}
async function mappingDialog(config,overview){
 options=config;if(dialog?.open||pending||!overview.can_edit)return;
 pending=true;let v;try{v=(await request(null,null,true)).mapping}catch(err){config.notify?.(errorText(err));return}finally{pending=false}
 const d=createDialog(t("Exact-artikelmapping","Exact article mapping","Exact-Artikelzuordnung"),"hi-mapping-dialog hi-import-dialog");
 const feedback=e("div",null,"hc-stock-feedback");feedback.setAttribute("role","status");
 const file=e("input");file.type="file";file.accept=".xlsx,.csv,.tsv,.txt";file.setAttribute("aria-label",t("Exact-export voor mapping","Exact export for mapping","Exact-Export zur Zuordnung"));
 const delim=e("select");delim.setAttribute("aria-label",t("CSV-scheidingsteken","CSV delimiter","CSV-Trennzeichen"));for(const val of [";",",","\t"]){const o=e("option",val==="\t"?"Tab":val);o.value=val;delim.append(o)}
 const date=e("input");date.type="datetime-local";date.step="1";date.setAttribute("aria-label",t("Peildatum en tijd","Snapshot date and time","Stichtag und Uhrzeit"));
 const sheet=e("select");sheet.hidden=true;sheet.setAttribute("aria-label",t("Werkblad","Worksheet","Tabellenblatt"));
 const fileInfo=muted("");let sheets=[],observations=[],drafts=new Map(),page=0;
 const registration=n("details","hi-map-registration",e("summary",t("Exact-artikelbestand inlezen","Read Exact article file","Exact-Artikeldatei einlesen")));
 registration.open=v.rows.length===0;
 if(!v.rows.length)registration.prepend(e("p",t("1. Lees het Exact-bestand in. 2. Koppel de juiste artikelen. 3. Importeer daarna de voorraad.","1. Read the Exact file. 2. Match items. 3. Import stock afterwards.","1. Exact-Datei einlesen. 2. Artikel zuordnen. 3. Bestand importieren."),"hi-map-intro"));
 const register=btn(t("Artikelbestand vastleggen","Register article file","Artikeldatei erfassen"),async()=>{
  if(pending||!observations.length)return;
  try{
   if(drafts.size)throw Error("mapping_unsaved");
   const as_of=snapshotDate(date.value);if(!window.confirm(t("Exact-artikelinformatie vastleggen? Dit wijzigt geen voorraad.","Register Exact article information? This does not change stock.","Exact-Artikeldaten erfassen? Bestand bleibt unverändert.")))return;
   lock(d,true);const res=await request({action:"mapping_register",revision:v.revision,as_of,rows:observations.map(({quantity,...m})=>m)});
   v=res.mapping;page=0;config.changed?.(null);feedback.textContent=t("Artikelbestand opgeslagen. Controleer en koppel de gewenste artikelen.","Article file registered. Review and link the required items.","Artikeldatei gespeichert. Gewünschte Artikel prüfen und zuordnen.");
   registration.open=false;lock(d,false);draw();
  }catch(err){if(pending)lock(d,false);feedback.textContent=err.message==="mapping_unsaved"?t("Sla eerst de openstaande koppelingen op.","Save pending mappings first.","Offene Zuordnungen zuerst speichern."):errorText(err)}
 },"primary");register.disabled=true;
 function parseSheet(rows){
  const layout=exactLayout(rows);observations=[];register.disabled=true;
  if(!layout){fileInfo.textContent=t("Gebruik de Exact-export Voorraadposities met Artikelomschrijving, Artikel, Artikelgroep, Omschrijving, Status, Eenheid en Voorraad.","Use the Exact stock-position export with article description, code, group, group description, status, unit and stock.","Exact-Bestandspositionsdatei mit Artikelbeschreibung, Artikel, Gruppe, Beschreibung, Status, Einheit und Bestand verwenden.");return}
  observations=exactRows(rows,layout);if(layout.date)date.value=layout.date;
  const distinct=new Set(observations.map(x=>x.code));if(!observations.length||distinct.size!==observations.length||observations.some(x=>!x.code||x.code==="#UNSUPPORTED_CELL")){
   observations=[];fileInfo.textContent=t("Lege of dubbele artikelcodes. Controleer het bestand.","Empty or duplicate article codes. Check the file.","Leere oder doppelte Artikelcodes. Datei prüfen.");return
  }
  fileInfo.textContent=observations.length+" "+t("Exact-artikelen gevonden. Er worden nog geen voorraden gewijzigd.","Exact items found. No stock has been changed.","Exact-Artikel gefunden. Bestand unverändert.");register.disabled=false;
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
 const search=e("input");search.type="search";search.placeholder=t("Zoek artikel, code of merk","Search item, code or brand","Artikel, Code oder Marke suchen");search.setAttribute("aria-label",search.placeholder);
 const status=e("select");status.setAttribute("aria-label",t("Mappingstatus","Mapping status","Zuordnungsstatus"));for(const s of ["all","pending","review","linked","ignored"]){const o=e("option",s==="all"?t("Alle statussen","All statuses","Alle Status"):mappingStatus(s));o.value=s;status.append(o)}
 const group=e("select");group.setAttribute("aria-label",t("Artikelgroep","Article group","Artikelgruppe"));
 const stats=e("div",null,"hi-map-stats"),list=e("div",null,"hi-map-list"),pages=e("div",null,"hi-map-pages");
 const save=btn(t("Koppelingen opslaan","Save mappings","Zuordnungen speichern"),async()=>{
  if(pending||!drafts.size)return;
  if(!window.confirm(t("Bevestig de gekozen koppelingen en uitsluitingen. Eerdere voorraadwaarden worden niet automatisch verplaatst of aangepast.","Confirm selected mappings and exclusions. Existing stock values will not be moved or changed automatically.","Gewählte Zuordnungen und Ausschlüsse bestätigen. Bestehende Bestände werden nicht automatisch verschoben oder geändert.")))return;
  lock(d,true);try{const res=await request({action:"mapping_save",confirmed:true,revision:v.revision,changes:[...drafts.values()]});v=res.mapping;drafts.clear();config.changed?.(null);feedback.textContent=t("Koppelingen opgeslagen. Je kunt nu het wekelijkse voorraadbestand importeren.","Mappings saved. You can now import the weekly stock file.","Zuordnungen gespeichert. Wöchentliche Bestandsdatei kann importiert werden.");lock(d,false);draw()}
  catch(err){lock(d,false);feedback.textContent=errorText(err)}
 },"primary");
 function setDraft(row,decision,unit=null){drafts.set(row.code,{code:row.code,decision,unit});updateSave()}
 function updateSave(){save.disabled=!drafts.size||pending;save.textContent=t("Koppelingen opslaan","Save mappings","Zuordnungen speichern")+(drafts.size?" ("+drafts.size+")":"")}
 function updateGroups(){const value=group.value;group.replaceChildren();const all=e("option",t("Alle artikelgroepen","All article groups","Alle Artikelgruppen"));all.value="";group.append(all);const groups=new Map(v.rows.map(r=>[r.metadata.group_code,r.metadata.group_name]));for(const [code,name] of [...groups].sort((a,b)=>a[0].localeCompare(b[0],undefined,{numeric:true}))){if(!code)continue;const o=e("option",code+" · "+name);o.value=code;group.append(o)}group.value=[...group.options].some(o=>o.value===value)?value:""}
 function draw(){
  updateGroups();stats.replaceChildren(...["linked","pending","review","ignored"].map(s=>n("button","hi-map-count",e("strong",v.counts[s]??0),e("span",mappingStatus(s)))));[...stats.children].forEach((b,i)=>{b.type="button";b.onclick=()=>{status.value=["linked","pending","review","ignored"][i];page=0;draw()}});
  const q=search.value.toLowerCase().trim(),targets=new Map(v.targets.map(x=>[x.id,x]));
  const filtered=v.rows.filter(r=>(status.value==="all"||r.status===status.value)&&(!group.value||r.metadata.group_code===group.value)&&(!q||[r.code,r.metadata.description,r.metadata.group_name,targets.get(r.unit)?targetLabel(targets.get(r.unit)):""].join(" ").toLowerCase().includes(q)));
  const last=Math.max(0,Math.ceil(filtered.length/25)-1);page=Math.min(page,last);list.replaceChildren();
  for(const r of filtered.slice(page*25,page*25+25)){
   const current=targets.get(r.unit),draft=drafts.get(r.code);
   const lhs=n("div","hi-map-exact",e("strong",r.metadata.description||r.code),muted(r.code),muted([r.metadata.group_code,r.metadata.group_name,r.metadata.unit_label,r.metadata.source_status].filter(Boolean).join(" · ")),e("span",mappingStatus(r.status),"hi-map-state "+(r.status==="review"?"hi-warning":"")));
   const targetSearch=e("input");targetSearch.type="search";targetSearch.placeholder=t("Zoek Holomed-artikel","Search Holomed item","Holomed-Artikel suchen");targetSearch.setAttribute("aria-label",r.code+" "+targetSearch.placeholder);
   const select=e("select");select.setAttribute("aria-label",r.code+" "+t("Holomed-koppeling","Holomed mapping","Holomed-Zuordnung"));
   const suggestions=candidates(r,v.targets),suggested=new Set(suggestions.map(x=>x.x.id));
   function fill(){
    const before=select.value|| (draft?.decision==="link"?draft.unit:draft?.decision==="ignore"?"ignore":draft?.decision==="clear"?"":r.ignored?"ignore":r.unit||"");
    select.replaceChildren();for(const [val,txt] of [["",t("Nog niet gekoppeld","Not linked yet","Noch nicht zugeordnet")],["ignore",t("Permanent negeren","Ignore persistently","Dauerhaft ignorieren")]]){const o=e("option",txt);o.value=val;select.append(o)}
    const query=targetSearch.value.toLowerCase().trim();
    if(suggestions.length&&!query){const g=e("optgroup");g.label=t("Suggesties · controleer variant en maat","Suggestions · verify variant and size","Vorschläge · Variante und Größe prüfen");for(const c of suggestions){const o=e("option",targetLabel(c.x)+(c.reason==="SKU"?" · SKU":""));o.value=c.x.id;g.append(o)}select.append(g)}
    const rest=e("optgroup");rest.label=t("Holomed-artikelen","Holomed items","Holomed-Artikel");
    for(const x of v.targets.filter(x=>(query?targetLabel(x).toLowerCase().includes(query)||x.id===before:!suggested.has(x.id)))){const o=e("option",targetLabel(x));o.value=x.id;rest.append(o)}select.append(rest);
    select.value=before;if(select.value!==before)select.value="";
   }
   fill();targetSearch.oninput=fill;
   const action=btn(t("Bevestigen","Confirm","Bestätigen"),()=>{
    if(select.value==="ignore")setDraft(r,"ignore");else if(select.value==="")setDraft(r,"clear");else setDraft(r,"link",select.value);
    marker.textContent=t("Klaar om op te slaan","Ready to save","Zum Speichern bereit");
   },"hc-tag");
   const marker=muted(draft?t("Klaar om op te slaan","Ready to save","Zum Speichern bereit"):"");
   select.onchange=()=>{action.click()};
   const existing=current?muted(t("Huidige koppeling: ","Current mapping: ","Aktuelle Zuordnung: ")+targetLabel(current)):r.unit?muted(t("Gekoppeld artikel niet meer actief.","Linked item is no longer active.","Verknüpfter Artikel nicht mehr aktiv.")):null;
   const rhs=n("div","hi-map-target",existing,targetSearch,select,n("div","hi-map-confirm",marker,action));
   list.append(n("div","hi-map-row",lhs,n("div","hi-map-arrow",e("span","→")),rhs))
  }
  if(!filtered.length)list.append(muted(t("Geen artikelen in deze selectie.","No items in this selection.","Keine Artikel in dieser Auswahl.")));
  pages.replaceChildren(btn("‹",()=>{if(page>0){page--;draw()}}),muted((filtered.length?Math.min(page*25+1,filtered.length):0)+"–"+Math.min((page+1)*25,filtered.length)+" / "+filtered.length),btn("›",()=>{if(page<last){page++;draw()}}));
  pages.firstChild.disabled=page===0;pages.lastChild.disabled=page===last;updateSave()
 }
 search.oninput=()=>{page=0;draw()};status.onchange=()=>{page=0;draw()};group.onchange=()=>{page=0;draw()};
 d.querySelector(".hc-stock-close").onclick=()=>{if(!pending&&(!drafts.size||window.confirm(t("Niet-opgeslagen koppelingen verwerpen?","Discard unsaved mappings?","Ungespeicherte Zuordnungen verwerfen?"))))d.close()};
 d.addEventListener("cancel",ev=>{if(drafts.size&&!window.confirm(t("Niet-opgeslagen koppelingen verwerpen?","Discard unsaved mappings?","Ungespeicherte Zuordnungen verwerfen?")))ev.preventDefault()});
 d.append(muted(t("Eenmalig Exact-artikelcodes aan Holomed-artikelen of varianten koppelen. Negeren blijft bewaard. Suggesties zijn geen automatische koppelingen. Geen nieuwe producten of voorraadwijzigingen.","Link Exact codes to Holomed items or variants once. Ignored decisions persist. Suggestions are not automatic mappings. No product creation or stock changes.","Exact-Codes einmalig Artikeln oder Varianten zuordnen. Ignorierte Entscheidungen bleiben erhalten. Vorschläge sind keine automatischen Zuordnungen. Keine neuen Produkte oder Bestandsänderungen.")),registration,stats,n("div","hi-map-filters",search,status,group),list,pages,n("div","hc-actions",save),feedback);draw()
}

function importStatus(s){return({ignored:t("Genegeerd","Ignored","Ignoriert"),unit_review:t("Eenheid controleren","Check unit","Einheit prüfen"),source_changed:t("Artikelgegevens gewijzigd · mapping controleren","Item data changed · review mapping","Artikeldaten geändert · Zuordnung prüfen"),excluded:t("Overgeslagen","Skipped","Übersprungen"),ready:t("Gereed","Ready","Bereit"),invalid:t("Ongeldige rij","Invalid row","Ungültige Zeile"),mapping_conflict:t("Koppeling controleren","Check mapping","Zuordnung prüfen"),ambiguous:t("Dubbele artikelcode","Ambiguous code","Mehrdeutiger Artikelcode"),unmatched:t("Niet gekoppeld","Unmatched","Nicht zugeordnet"),duplicate:t("Dubbele rij / artikel","Duplicate row / item","Doppelte Zeile / Artikel"),newer_local:t("Nieuwere Holomed-invoer","Newer Holomed entry","Neuerer Holomed-Eintrag"),same_date_conflict:t("Afwijking op dezelfde peildatum","Same-date conflict","Abweichung am selben Stichtag"),already_imported:t("Al geïmporteerd","Already imported","Bereits importiert")})[s]||s}
async function importDialog(config,overview){
 options=config;if(dialog?.open||pending||!overview.can_edit)return;
 const d=createDialog(t("Exact-voorraad importeren","Import Exact stock","Exact-Bestand importieren"),"hi-import-dialog");
 const feedback=e("div",null,"hc-stock-feedback");feedback.setAttribute("role","status");
 const file=e("input");file.type="file";file.accept=".csv,.tsv,.txt,.xlsx";file.setAttribute("aria-label",t("Exact-exportbestand","Exact export file","Exact-Exportdatei"));
 const delim=e("select");delim.setAttribute("aria-label",t("Scheidingsteken CSV","CSV delimiter","CSV-Trennzeichen"));for(const [v,l] of [[";",";"],[",",","],["\t","Tab"]]){const o=e("option",l);o.value=v;delim.append(o)}
 const date=e("input");date.type="datetime-local";date.step="1";date.required=true;date.setAttribute("aria-label",t("Peildatum en tijd","Snapshot date and time","Stichtag und Uhrzeit"));
 const sheet=e("select");sheet.hidden=true;sheet.setAttribute("aria-label",t("Werkblad","Worksheet","Tabellenblatt"));
 const code=e("select"),quantity=e("select");code.setAttribute("aria-label",t("Artikelcodekolom","Article code column","Artikelcodespalte"));quantity.setAttribute("aria-label",t("Voorraadkolom","Stock column","Bestandsspalte"));
 const results=e("div",null,"hi-import-results");let rows=null,sheets=[],layout=null,excluded={},last=null,requestData=null;
 const confirmed=e("input");confirmed.type="checkbox";
 const apply=btn(t("Bevestigde rijen importeren","Import confirmed rows","Bestätigte Zeilen importieren"),async()=>{
  if(pending||!confirmed.checked||!last||!requestData||!last.ready)return;
  lock(d,true);try{const r=await request({...requestData,action:"apply",fingerprint:last.fingerprint,confirmed:true});lock(d,false);d.close();await config.changed?.(null);config.notify?.(r.result.applied+" "+t("artikelen geïmporteerd; ","items imported; ","Artikel importiert; ")+r.result.skipped+" "+t("overgeslagen.","skipped.","übersprungen."))}
  catch(err){lock(d,false);feedback.textContent=errorText(err);invalidate()}
 },"primary");
 const confirmLabel=n("label","hi-import-confirm",confirmed,e("span",t("Ik heb de kolommen, peildatum, eenheid (stuks) en verschillen gecontroleerd. Alleen gereed gemarkeerde rijen mogen worden opgeslagen.","I checked columns, snapshot time, unit (pieces) and differences. Save ready rows only.","Spalten, Stichtag, Einheit (Stück) und Unterschiede geprüft. Nur bereite Zeilen speichern.")));
 function invalidate(){last=null;requestData=null;confirmed.checked=false;confirmed.disabled=true;apply.disabled=true}
 function clear(){invalidate();results.replaceChildren();excluded={}}
 function populate(){
  clear();layout=exactLayout(rows);const header=rows[layout?.index??0];for(const el of [code,quantity]){el.replaceChildren();const blank=e("option",t("Kies kolom","Choose column","Spalte wählen"));blank.value="";el.append(blank);header.forEach((value,i)=>{const o=e("option",String(i+1)+" · "+value);o.value=String(i);el.append(o)})}
  if(layout){code.value=String(layout.columns.code);quantity.value=String(layout.columns.quantity);if(layout.date)date.value=layout.date}
  code.disabled=quantity.disabled=!!layout;
 }
 async function readFile(){
  rows=null;layout=null;clear();sheet.hidden=true;sheet.replaceChildren();sheets=[];if(!file.files[0])return;
  lock(d,true);try{
   const f=file.files[0];if(/\.xlsx$/i.test(f.name)){sheets=await xlsxSheets(f);for(const [i,s] of sheets.entries()){const o=e("option",s.name);o.value=String(i);sheet.append(o)}sheet.hidden=sheets.length<=1;rows=await sheets[0].read()}
   else{if(f.size>500000)throw Error("invalid_selection");let text;try{text=new TextDecoder("utf-8",{fatal:true}).decode(await f.arrayBuffer())}catch{throw Error("csv_encoding")}rows=parseDelimited(text,delim.value)}
   populate();feedback.textContent=layout?t("Exact Voorraadposities herkend. Kolommen en peildatum ingevuld; controleer de peildatum.","Exact stock-position report recognized. Columns and snapshot filled; check the date.","Exact-Bestandspositionen erkannt. Spalten und Stichtag ausgefüllt; Datum prüfen."):t("Selecteer de juiste kolommen. De eerste niet-lege rij bevat de kolomnamen.","Select the correct columns. The first nonempty row contains the headers.","Richtige Spalten wählen. Erste nichtleere Zeile enthält Überschriften.")
  }catch(err){feedback.textContent=err.message==="csv_encoding"?t("Sla het bestand op als CSV UTF-8.","Save the file as CSV UTF-8.","Datei als CSV UTF-8 speichern."):t("Bestand niet leesbaar. Gebruik een eenvoudige .xlsx of CSV UTF-8 zonder formules in de voorraadkolommen.","File unreadable. Use a simple .xlsx or UTF-8 CSV without formulas in stock columns.","Datei nicht lesbar. Einfache .xlsx oder CSV UTF-8 ohne Formeln in Bestandsspalten verwenden.")}
  finally{lock(d,false);code.disabled=quantity.disabled=!!layout;invalidate()}
 }
 file.onchange=readFile;delim.onchange=()=>{if(file.files[0]&&!/\.xlsx$/i.test(file.files[0].name))void readFile()};
 sheet.onchange=async()=>{if(pending)return;rows=null;lock(d,true);try{rows=await sheets[Number(sheet.value)].read();populate()}catch{feedback.textContent=errorText(Error("invalid_selection"))}finally{lock(d,false);code.disabled=quantity.disabled=!!layout;invalidate()}};
 for(const x of [code,quantity,date])x.onchange=clear;
 const check=btn(t("Verschillen controleren","Preview differences","Unterschiede prüfen"),async()=>{
  if(pending||!rows||code.value===""||quantity.value===""||code.value===quantity.value||!date.value){feedback.textContent=errorText(Error("invalid_selection"));return}
  const when=new Date(date.value);if(Number.isNaN(when.valueOf())){feedback.textContent=errorText(Error("invalid_selection"));return}
  invalidate();lock(d,true);
  try{
   const c=Number(code.value),q=Number(quantity.value);
   const imported=layout?exactRows(rows,layout):rows.slice(1).map(r=>({code:(r[c]??"").trim(),quantity:(r[q]??"").trim()}));
   const input={as_of:when.toISOString(),rows:imported.map((r,i)=>({...r,...(excluded[i]?{skip:true}:{})}))};
   const res=(await request({action:"preview",...input})).preview;last=res;requestData=input;
   const summary=n("div","hi-import-summary",e("strong",res.ready+" "+t("gereed","ready","bereit")),muted(res.blocked+" "+t("overgeslagen / controleren","skipped / review","übersprungen / prüfen")));
   const table=n("table","hc-table",n("thead","",n("tr","",...["", "Exact",t("Holomed-artikel","Holomed item","Holomed-Artikel"),t("Huidig","Current","Aktuell"),t("Nieuw","New","Neu"),t("Status","Status","Status")].map(x=>e("th",x)))));
   const tbody=e("tbody");table.append(tbody);
   for(const r of res.rows){
    let target=e("span",r.name?[r.name,r.sku].filter(Boolean).join(" · "):"—");
    const include=e("input");include.type="checkbox";include.setAttribute("aria-label",r.code+" "+t("importeren","import","importieren"));include.checked=r.status==="ready";include.disabled=!["ready","excluded"].includes(r.status);include.onchange=()=>{excluded[r.index]=!include.checked;invalidate();feedback.textContent=t("Controleer de verschillen opnieuw.","Preview the differences again.","Unterschiede erneut prüfen.")};
    tbody.append(n("tr","",n("td","",include),n("td","",e("strong",r.code),r.description?muted(r.description):null),n("td","",target),e("td",dash(r.current)),e("td",dash(r.quantity)),e("td",importStatus(r.status),r.status==="ready"?"":"hi-warning")))
   }
   results.replaceChildren(summary,n("div","hc-scroll hi-import-table",table));feedback.textContent=t("Alleen bevestigde koppelingen zijn importeerbaar. Onbekende of gewijzigde artikelen eerst in Artikelmapping controleren. Ontbrekende artikelen blijven ongewijzigd.","Only confirmed mappings can be imported. Review new or changed items in Article mapping first. Missing items remain unchanged.","Nur bestätigte Zuordnungen importierbar. Neue oder geänderte Artikel zuerst in Artikelzuordnung prüfen. Fehlende Artikel bleiben unverändert.")
  }catch(err){feedback.textContent=errorText(err);invalidate()}
  finally{lock(d,false);confirmed.disabled=!last?.ready;confirmed.checked=false;apply.disabled=true}
 });
 confirmed.onchange=()=>{apply.disabled=!confirmed.checked||!last?.ready};invalidate();
 d.append(muted(t("Exporteer fysieke voorraad in stuks uit Exact. Kies het exporttijdstip, niet het uploadtijdstip. Geen import van gereserveerde of verwachte voorraad.","Export physical stock in pieces from Exact. Choose export time, not upload time. Do not import reserved or expected stock.","Physischen Bestand in Stück aus Exact exportieren. Exportzeitpunkt statt Uploadzeitpunkt wählen. Keine reservierten oder erwarteten Bestände importieren.")),n("div","hi-import-fields",n("label","",e("span",t("Bestand","File","Datei")),file),n("label","",e("span",t("CSV-scheidingsteken","CSV delimiter","CSV-Trennzeichen")),delim),n("label","",e("span",t("Peildatum en tijd","Snapshot date and time","Stichtag und Uhrzeit")),date),sheet,n("label","",e("span",t("Artikelcode","Article code","Artikelcode")),code),n("label","",e("span",t("Fysieke voorraad","Physical stock","Physischer Bestand")),quantity)),n("div","hc-actions",check),results,confirmLabel,n("div","hc-actions",apply),feedback)
}
async function mountOverview(container,config,kind="stock"){
 options=config;const host=n("section","hi-overview panel",muted(t("Voorraadstatus laden…","Loading inventory status…","Bestandsstatus laden…")));container.append(host);
 let v;try{v=await request()}catch{if(host.isConnected)host.replaceChildren(muted(t("Voorraadstatus niet beschikbaar.","Inventory status unavailable.","Bestandsstatus nicht verfügbar.")));return}
 if(!host.isConnected)return;
 host.replaceChildren();
 if(kind==="catalog"){
  const known=v.units.filter(u=>u.quantity!==null).length,exact=v.units.filter(u=>u.quantity!==null&&u.provenance?.source==="exact").length;
  const summary=n("div","hi-catalog-summary",e("strong",t("Voorraad Holomed","Holomed stock","Holomed-Bestand")),muted(known+" / "+v.units.length+" "+t("artikelen met voorraadgegevens","items with stock data","Artikel mit Bestandsdaten")+" · "+exact+" "+t("uit Exact","from Exact","aus Exact")),muted(v.last_import?t("Exact · laatste peildatum: ","Exact · last snapshot: ","Exact · letzter Stichtag: ")+dateLabel(v.last_import.as_of):t("Exact · nog geen import","Exact · not imported yet","Exact · noch kein Import")));
  const actions=n("div","hi-import-buttons");const mapping=btn(t("Artikelmapping","Article mapping","Artikelzuordnung"),()=>void mappingDialog(config,v),"hi-mapping-button");mapping.setAttribute("aria-label",t("Artikelmapping","Article mapping","Artikelzuordnung"));
  if(v.can_edit){actions.append(mapping,btn(t("Exact-bestand importeren","Import Exact file","Exact-Datei importieren"),()=>void importDialog(config,v),"primary"));void request(null,null,true).then(r=>{if(!host.isConnected)return;const counts=r.mapping.counts;mapping.textContent=t("Artikelmapping","Article mapping","Artikelzuordnung")+(counts.linked?" · "+counts.linked+" "+t("gekoppeld","linked","verknüpft"):" · "+t("start","start","Start"));if(!counts.linked)mapping.classList.add("hi-map-first");summary.append(muted(counts.linked+counts.pending+counts.review+counts.ignored===0?t("Lees eerst het Exact-bestand in","Read the Exact file first","Zuerst Exact-Datei einlesen"):(counts.pending+counts.review)+" "+t("te controleren / koppelen","to review / match","zu prüfen / zuordnen")))}).catch(()=>{})}
  host.classList.add("hi-catalog-overview");host.append(summary,actions);return;
 }
 if(kind==="stock"){
  host.append(n("div","hi-overview-head",n("div","",e("h2",t("Exact-voorraadimport","Exact stock import","Exact-Bestandsimport")),muted(v.last_import?t("Laatste peildatum: ","Last snapshot: ","Letzter Stichtag: ")+dateLabel(v.last_import.as_of)+(v.last_import.actor_name?" · "+v.last_import.actor_name:"")+" · "+v.last_import.applied+" "+t("artikelen","items","Artikel")+(Number(v.last_import.skipped)>0?" · "+v.last_import.skipped+" "+t("overgeslagen","skipped","übersprungen"):""):t("Nog geen Exact-bestandsimport uitgevoerd.","No Exact file imported yet.","Noch kein Exact-Import durchgeführt."))),v.can_edit?n("div","hi-import-buttons",btn(t("Artikelmapping","Article mapping","Artikelzuordnung"),()=>void mappingDialog(config,v),"hc-tag"),btn(t("Exact-bestand importeren","Import Exact file","Exact-Datei importieren"),()=>void importDialog(config,v),"primary")):null));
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
window.HolomedInventory={attach,open,mountOverview,parseDelimited,xlsxSheets,exactLayout,exactRows,clearHover:hideHover};
})();
