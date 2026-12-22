/* Native Holomed workspace; no external publishing. */
(function(){
"use strict";
const state={data:null,detail:null,tab:"products",detailTab:"general",query:"",brand:"",channel:"",page:1,open:new Set(),draft:null,busy:false,error:"",notice:"",load:null};
let root,options;
const t=(nl,en,de)=>options.t(nl,en,de);
const groups=()=>state.data?.groups||{};
const channels=()=>Object.values(groups()).flat();
const label=id=>channels().find(c=>c.id===id)?.name||id;
const language=id=>({en:"English",nl:"Nederlands",de:"Deutsch",fr:"Français",it:"Italiano",es:"Español",pl:"Polski",sv:"Svenska",tr:"Türkçe",ar:"العربية",hi:"हिन्दी",ja:"日本語",cs:"Čeština",sk:"Slovenčina",hu:"Magyar",und:t("Onbekend","Unknown","Unbekannt")})[id]||id;
const groupName=k=>({own:t("Eigen websites","Own websites","Eigene Websites"),wholesale:t("Groothandel / B2B","Wholesale / B2B","Großhandel / B2B"),registered_marketplaces:t("Geregistreerde marktplaatsen","Registered marketplaces","Registrierte Marktplätze"),other:t("Overige kanalen","Other channels","Sonstige Kanäle"),amazon_eu:"Amazon Europa",amazon_other:t("Amazon overige markten","Amazon other markets","Amazon weitere Märkte"),marketplaces:t("Overige marketplaces","Other marketplaces","Weitere Marktplätze"),feeds:t("Marketing & productfeeds","Marketing & product feeds","Marketing & Produktfeeds")})[k]||k;
const tx=(tag,text,cls)=>{const e=document.createElement(tag);if(text!==undefined&&text!==null)e.textContent=String(text);if(cls)e.className=cls;return e};
function node(tag,cls,...children){const e=tx(tag,null,cls);e.append(...children.filter(x=>x!=null));return e}
function button(text,fn,cls=""){const e=tx("button",text,cls);e.type="button";e.onclick=fn;return e}
const muted=s=>tx("div",s,"hc-muted");
const dash=v=>v===null||v===undefined||v===""?"—":String(v);
const thumb=p=>{const url=p.image;if(typeof url!=="string"||!/^https:\/\/finalvit\.com\/wp-content\/uploads\/[A-Za-z0-9_/%.\-]+\.(?:jpe?g|png|webp|avif|gif)$/i.test(url))return tx("span","", "hc-thumb");const im=tx("img",null,"hc-thumb");im.src=url;im.alt="";im.loading="lazy";return im};
function table(headers){const head=tx("tr");headers.forEach(h=>head.append(tx("th",h)));const body=tx("tbody");const a=node("table","hc-table",node("thead","",head),body);return{body,wrap:node("div","hc-scroll",a)}}
function cell(tr,value,cls=""){const e=tx("td",null,cls);e.append(value instanceof Node?value:document.createTextNode(dash(value)));tr.append(e);return e}
function field(name,value){return node("div","hc-field",tx("strong",name),tx("div",dash(value),"hc-value"))}
function textValue(v){if(v===null||v===undefined||v==="")return "—";if(typeof v==="object")return JSON.stringify(v,null,2);return String(v)}
function statusLabel(s){return({not_started:t("Nog niet geïmporteerd","Not imported yet","Noch nicht importiert"),products:t("Producten ophalen","Fetching products","Produkte abrufen"),variations:t("Varianten ophalen","Fetching variants","Varianten abrufen"),commit:t("Catalogus opbouwen","Building catalogue","Katalog aufbauen"),complete:t("Import voltooid","Import complete","Import abgeschlossen"),failed:t("Import onderbroken","Import interrupted","Import unterbrochen")})[s]||s}
const inProgress=s=>["products","variations","commit"].includes(s);
function warningText(k){return({duplicate_sku:t("Dubbele SKU","Duplicate SKU","Doppelte SKU"),duplicate_gtin:t("Dubbele EAN/GTIN","Duplicate EAN/GTIN","Doppelte EAN/GTIN"),translation_identity_conflict:t("Vertaalidentiteit controleren","Check translation identity","Übersetzungsidentität prüfen"),unit_code_conflict:t("Afwijkende artikelcodes","Conflicting article codes","Abweichende Artikelcodes"),unverified_wpml_identity:t("Vertaalgroep niet bevestigd","Unverified translation group","Ungeprüfte Übersetzungsgruppe"),unverified_variant_translation:t("Variantvertaling controleren","Check variant translation","Variantenübersetzung prüfen"),variant_identity_conflict:t("Variantidentiteit controleren","Check variant identity","Variantenidentität prüfen"),unit_language_conflict:t("Dubbele taalversie","Duplicate language record","Doppelter Spracheintrag"),missing_unit_identifier:t("Artikelcode ontbreekt","Missing identifier","Artikelcode fehlt"),identity_mapping_changed:t("Bronkoppeling gewijzigd","Source mapping changed","Quellzuordnung geändert"),unknown_language:t("Onbekende taal","Unknown language","Unbekannte Sprache")})[k]||t("Controle nodig","Review required","Prüfung erforderlich")}
async function request(action=null,query=""){
 const res=await options.request("catalog.php"+query,action?{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/json","X-HOLOMED-Request":"catalog-v1"},body:JSON.stringify(action)}:{cache:"no-store",credentials:"same-origin"});
 let d;try{d=await res.json()}catch{throw Error("catalog_unavailable")}
 if(!res.ok)throw Error(d.error||"catalog_unavailable");return d;
}
function message(e){const code=e?.message||"";return({catalog_busy:t("Er loopt al een importstap. Probeer opnieuw.","An import step is running. Try again.","Ein Importschritt läuft. Erneut versuchen."),woo_not_connected:t("Koppel eerst WooCommerce met leesrechten.","Connect WooCommerce read access first.","WooCommerce zuerst mit Lesezugriff verbinden."),catalog_unavailable:t("Catalogus tijdelijk niet bereikbaar.","Catalogue temporarily unavailable.","Katalog vorübergehend nicht verfügbar."),admin_required:t("Alleen beheerders kunnen wijzigen.","Only administrators can edit.","Nur Administratoren können Änderungen vornehmen.")})[code]||t("Actie niet uitgevoerd. Probeer opnieuw.","Action not completed. Try again.","Aktion nicht ausgeführt. Erneut versuchen.")}
function redraw(){if(root?.isConnected)draw()}
async function load(force=false){
 if(state.load)return state.load;
 if(state.data&&!force)return;
 state.load=(async()=>{try{state.data=await request();state.error="";}catch(e){state.error=message(e)}finally{state.load=null;redraw()}})();
 return state.load;
}
async function importProducts(){
 if(state.busy||stockPending||!state.data?.can_import)return;
 state.busy=true;state.error="";state.notice="";redraw();
 try{
  if(!inProgress(state.data.status.phase))state.data.status=(await request({action:"import_start"})).status;
  redraw();
  // One bounded request per page or variation group. A closed screen can resume.
  for(let i=0;i<1100&&inProgress(state.data.status.phase)&&root?.isConnected;i++){
   state.data.status=(await request({action:"import_step"})).status;redraw();
  }
  if(state.data.status.phase==="complete")state.notice=t("Catalogus geïmporteerd. De externe webshop is niet gewijzigd.","Catalogue imported. The external shop was not modified.","Katalog importiert. Der externe Shop wurde nicht geändert.");
  await load(true);
 }catch(e){state.error=message(e);const err=state.error;await load(true);state.error=err}
 finally{state.busy=false;redraw()}
}
function changeTab(tab){state.tab=tab;state.detail=null;state.draft=null;state.open=new Set();state.error="";state.notice="";redraw()}
function detailTab(tab){state.detailTab=tab;redraw()}
async function openProduct(id,tab="general"){
 if(state.busy)return;state.busy=true;state.error="";state.notice="";
 try{state.detail=(await request(null,"?id="+encodeURIComponent(id))).detail;state.detailTab=tab;state.draft=new Set(state.detail.channels);state.open=new Set(["own"]);}catch(e){state.error=message(e)}finally{state.busy=false;redraw()}
}
function tabs(items,selected,fn){const nav=tx("nav",null,"hc-tabs");nav.setAttribute("role","tablist");items.forEach(([id,txt])=>{const b=button(txt,()=>fn(id));b.setAttribute("role","tab");b.setAttribute("aria-selected",String(id===selected));nav.append(b)});return nav}
function importHeader(){
 const s=state.data.status;const parts=[statusLabel(s.phase)];
 if(s.expected!==null&&s.expected!==undefined)parts.push(s.staged_products+"/"+s.expected+" "+t("productrecords","product records","Produktdatensätze"));
 if(s.staged_variations)parts.push(s.staged_variations+" "+t("variantrecords","variant records","Variantendatensätze"));
 if(s.finished_at)parts.push(s.finished_at+" UTC");
 const left=node("div","",tx("h2",t("Centraal assortiment","Central catalogue","Zentrales Sortiment")),muted(t("FinalVit is de eerste bron. Alle nieuwe kanaaltoewijzingen zijn concepten.","FinalVit is the first source. New channel assignments are drafts.","FinalVit ist die erste Quelle. Neue Kanalzuordnungen sind Entwürfe.")),muted(parts.join(" · ")));
 if(inProgress(s.phase)){const p=tx("progress",null,"hc-progress");p.max=s.expected||1;p.value=s.staged_products||0;left.append(p)}
 const top=node("div","hc-top",left);
 if(state.data.can_import){const b=button(state.busy?t("Bezig…","Working…","Bitte warten…"):inProgress(s.phase)?t("Import hervatten","Resume import","Import fortsetzen"):s.phase==="complete"?t("Bron actualiseren","Refresh source","Quelle aktualisieren"):t("Producten importeren","Import products","Produkte importieren"),importProducts,"primary");b.disabled=state.busy;top.append(b)}
 else if(options.admin){const a=tx("a",t("WooCommerce koppelen","Connect WooCommerce","WooCommerce verbinden"));a.href="woo-connect.php";top.append(a)}
 return top
}
// Quick correction of the local Holomed quantity, using the existing administrator-only endpoint.
let stockPending=false,stockDialog=null;
function stockValue(p,u=null){
 const wrap=node("div","hc-stock-value",tx("span",dash(u?u.stock:p.stock),"hc-stock-number"));
 if(!state.data.can_edit||(!u&&!p.unit_count))return wrap;
 const title=t("Voorraad aanpassen","Edit stock","Bestand ändern");
 const edit=button("",()=>void editStock(p,u),"hc-stock-pencil");
 edit.setAttribute("aria-label",title+" · "+p.name+(u?" · "+(u.sku||u.id):""));edit.title=title;
 edit.disabled=state.busy||stockPending;
 // Small line icon, with a larger keyboard/touch hit area.
 edit.innerHTML='<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5 4 4M4 20l5-1 12-12a2.8 2.8 0 0 0-4-4L5 15z"/></svg>';
 wrap.append(edit);return wrap
}
function updateStockCache(detail){
 const values=detail.units.map(u=>u.stock),total=values.length&&values.every(v=>Number.isSafeInteger(v)&&v>=0)?values.reduce((sum,v)=>sum+v,0):null;
 const product=state.data.products.find(p=>p.id===detail.product.id);
 if(product)product.stock=total;
 if(state.detail?.product.id===detail.product.id){
  for(const u of state.detail.units){const fresh=detail.units.find(x=>x.id===u.id);if(fresh){u.stock=fresh.stock;u.stock_updated_at=fresh.stock_updated_at}}
 }
 return total
}
async function editStock(product,unit=null){
 if(!state.data.can_edit||state.busy||stockPending||stockDialog?.open)return;
 // Fetch the current values before showing the editor. Never copy the Woo quantity.
 stockPending=true;let detail;
 const origin=root;
 try{detail=(await request(null,"?id="+encodeURIComponent(product.id))).detail;updateStockCache(detail)}
 catch(e){state.error=message(e);redraw();return}
 finally{stockPending=false}
 if(!origin?.isConnected||origin!==root||!detail)return;
 const items=unit?detail.units.filter(u=>u.id===unit.id):detail.units;
 if(!items.length){state.error=t("Geen actief artikel gevonden.","No active item found.","Kein aktiver Artikel gefunden.");redraw();return}
 const dialog=tx("dialog",null,"hc-stock-dialog");stockDialog=dialog;
 const heading=tx("h2",t("Voorraad aanpassen","Edit stock","Bestand ändern"));
 heading.id="hc-stock-title";dialog.setAttribute("aria-labelledby",heading.id);
 const close=button("×",()=>dialog.close(),"hc-stock-close");close.setAttribute("aria-label",t("Sluiten","Close","Schließen"));
 const feedback=tx("div",null,"hc-stock-feedback");feedback.setAttribute("role","status");
 const fields=tx("div",null,"hc-stock-fields");
 dialog.append(node("div","hc-stock-heading",heading,close),tx("strong",detail.product.name),muted(t("Alleen Holomed · leeg = onbekend, 0 = niet op voorraad.","Holomed only · blank = unknown, 0 = out of stock.","Nur Holomed · leer = unbekannt, 0 = nicht auf Lager.")),fields,feedback);
 function lock(v){stockPending=v;for(const e of dialog.querySelectorAll("button,input"))e.disabled=v}
 dialog.addEventListener("cancel",e=>{if(stockPending)e.preventDefault()});
 dialog.addEventListener("close",()=>{dialog.remove();if(stockDialog===dialog)stockDialog=null;redraw()});
 for(const u of items){
  const name=[(u.attributes||[]).map(a=>a.option).filter(Boolean).join(" / "),u.sku].filter(Boolean).join(" · ")||t("Standaard","Standard","Standard");
  const input=tx("input");input.type="number";input.min="0";input.max="100000000";input.step="1";input.inputMode="numeric";input.value=u.stock===null||u.stock===undefined?"":String(u.stock);input.placeholder="—";input.setAttribute("aria-label",t("Aantal","Quantity","Anzahl")+" · "+name);
  const submit=tx("button","✓","hc-stock-confirm");submit.type="submit";submit.title=t("Opslaan","Save","Speichern");submit.setAttribute("aria-label",submit.title+" · "+name);
  const form=node("form","hc-stock-form",node("label","",tx("span",name),input),submit);
  form.onsubmit=async e=>{
   e.preventDefault();if(stockPending||!state.data.can_edit||!form.reportValidity())return;
   const val=input.value.trim(),quantity=val===""?null:Number(val);
   if(quantity!==null&&(!Number.isSafeInteger(quantity)||quantity<0||quantity>100000000))return;
   if(quantity===u.stock){if(items.length===1)dialog.close();return}
   lock(true);feedback.textContent="";
   let saved=false;
   try{
    const reply=await request({action:"stock",unit:u.id,quantity});
    if(reply.ok!==true)throw Error("catalog_unavailable");
    saved=true;
    // Confirmed write. Keep unknown separate from zero; recalculate only from actual article quantities.
    u.stock=quantity;const stored=detail.units.find(x=>x.id===u.id);if(stored)stored.stock=quantity;updateStockCache(detail);
    try{
     const fresh=(await request(null,"?id="+encodeURIComponent(product.id))).detail;
     detail.units=fresh.units;updateStockCache(fresh);
     for(const item of items){const current=fresh.units.find(x=>x.id===item.id);if(current)item.stock=current.stock}
    }catch(_){feedback.textContent=t("Opgeslagen. Vernieuw voor de nieuwste aantallen.","Saved. Refresh for the latest quantities.","Gespeichert. Für aktuelle Mengen neu laden.")}
    if(!feedback.textContent)feedback.textContent=t("Opgeslagen in Holomed.","Saved in Holomed.","In Holomed gespeichert.");
    state.notice=feedback.textContent;
   }catch(err){feedback.textContent=message(err)}
   finally{lock(false)}
   if(saved&&items.length===1&&dialog.open)dialog.close();
  };
  fields.append(form)
 }
 origin.append(dialog);dialog.showModal();fields.querySelector("input")?.focus();fields.querySelector("input")?.select();
}

function listProducts(body,onlyReview=false){
 const all=state.data.products;
 const f=tx("div",null,"hc-filters");
 const search=tx("input");search.type="search";search.placeholder=t("Zoek product, merk of bron-ID","Search product, brand or source ID","Produkt, Marke oder Quell-ID suchen");search.value=state.query;search.setAttribute("aria-label",search.placeholder);
 const select=(values,selected,onchange)=>{const s=tx("select");values.forEach(([value,text])=>{const o=tx("option",text);o.value=value;s.append(o)});s.value=selected;s.onchange=()=>{onchange(s.value);state.page=1;rows()};return s};
 const brands=[...new Set(all.map(p=>p.brand).filter(Boolean))].sort((a,b)=>a.localeCompare(b));
 const b=select([["",t("Alle merken","All brands","Alle Marken")],...brands.map(x=>[x,x])],state.brand,v=>state.brand=v);b.setAttribute("aria-label",t("Merk","Brand","Marke"));
 const c=select([["",t("Alle kanalen","All channels","Alle Kanäle")],...channels().map(x=>[x.id,x.name])],state.channel,v=>state.channel=v);c.setAttribute("aria-label",t("Verkoopkanaal","Sales channel","Vertriebskanal"));
 f.append(search,b,c);body.append(f);
 const a=table([t("Product","Product","Produkt"),t("Artikelen","Items","Artikel"),t("Voorraad Holomed","Holomed stock","Holomed Bestand"),t("Kanalen","Channels","Kanäle"),t("Status","Status","Status")]);
 body.append(a.wrap);
 const pager=tx("div",null,"hc-pagination");body.append(pager);
 function rows(){
  const q=state.query.trim().toLowerCase();
  const items=all.filter(p=>(!onlyReview||p.flags?.length)&&(!q||[p.name,p.brand,...p.source_ids].join(" ").toLowerCase().includes(q))&&(!state.brand||p.brand===state.brand)&&(!state.channel||p.channels.includes(state.channel))).sort((a,b)=>a.name.localeCompare(b.name));
  const size=25,pages=Math.max(1,Math.ceil(items.length/size));state.page=Math.max(1,Math.min(state.page,pages));a.body.replaceChildren();
  for(const p of items.slice((state.page-1)*size,state.page*size)){
   const r=tx("tr"), name=node("div","hc-product-name",tx("span",p.name),tx("small",[p.brand,p.languages?.map(language).join(" / ")].filter(Boolean).join(" · ")));
   const product=button("",()=>openProduct(p.id),"hc-product");product.append(thumb(p),name);cell(r,product);
   cell(r,p.unit_count);cell(r,stockValue(p));
   const choose=button(p.channels.length+" "+t("geselecteerd","selected","ausgewählt"),()=>openProduct(p.id,"channels"),"hc-tag");cell(r,choose);
   const text=p.flags?.length?t("Controle nodig","Review required","Prüfung erforderlich"):t("Geïmporteerd","Imported","Importiert");
   cell(r,tx("span",text,"hc-tag"+(p.flags?.length?" hc-warning":"")));a.body.append(r)
  }
  if(!items.length){const r=tx("tr"),d=cell(r,t("Geen producten gevonden.","No products found.","Keine Produkte gefunden."),"hc-muted");d.colSpan=5;a.body.append(r)}
  pager.replaceChildren(muted(items.length+" "+t("producten","products","Produkte")+" · "+state.page+"/"+pages));
  const prev=button("‹",()=>{state.page--;rows()}),next=button("›",()=>{state.page++;rows()});prev.disabled=state.page===1;next.disabled=state.page===pages;pager.append(prev,next)
 }
 search.oninput=()=>{state.query=search.value;state.page=1;rows()};rows()
}
function drawGroups(body,editing){
 const list=tx("div",null,"hc-groups");
 for(const [key,items] of Object.entries(groups())){
  const expanded=state.open.has(key),chosen=editing?items.filter(c=>state.draft.has(c.id)).length:items.filter(c=>state.data.products.some(p=>p.channels.includes(c.id))).length;
  const header=tx("div",null,"hc-grouphead");
  if(editing){
   const check=tx("input");check.type="checkbox";check.checked=chosen===items.length&&items.length>0;check.indeterminate=chosen>0&&chosen<items.length;check.disabled=!state.data.can_edit||state.busy;check.setAttribute("aria-label",groupName(key));
   check.onchange=()=>{items.forEach(c=>check.checked?state.draft.add(c.id):state.draft.delete(c.id));redraw()};header.append(check)
  }
  const toggle=button("",()=>{expanded?state.open.delete(key):state.open.add(key);redraw()});toggle.setAttribute("aria-expanded",String(expanded));toggle.append(tx("span",groupName(key)),tx("span",chosen+" / "+items.length+" "+(expanded?"⌃":"⌄"),"hc-muted"));header.append(toggle);
  const g=node("section","hc-group",header);
  if(expanded)for(const c of items){
   const row=tx("div",null,"hc-channel");
   if(editing){const check=tx("input");check.type="checkbox";check.checked=state.draft.has(c.id);check.disabled=!state.data.can_edit||state.busy;check.onchange=()=>{check.checked?state.draft.add(c.id):state.draft.delete(c.id);redraw()};row.append(node("label","",check,tx("span",c.name)))}
   else row.append(tx("strong",c.name));
   row.append(muted((c.id==="finalvit"?t("Importbron","Import source","Importquelle"):t("Voorbereiding","Preparation","Vorbereitung"))+(c.locales?.length?" · "+c.locales.map(language).join(", "):"")));
   g.append(row)
  }
  list.append(g)
 }
 body.append(list)
}
async function savePlan(){
 if(!state.detail||!state.data.can_edit||state.busy)return;
 state.busy=true;state.error="";redraw();
 try{const id=state.detail.product.id;const d=await request({action:"plan",id,channels:[...state.draft]});state.detail.channels=d.channels;state.draft=new Set(d.channels);const p=state.data.products.find(p=>p.id===id);if(p)p.channels=d.channels;state.notice=t("Kanaalkeuze opgeslagen in Holomed. Niets gepubliceerd.","Channel selection saved in Holomed. Nothing published.","Kanalauswahl in Holomed gespeichert. Nichts veröffentlicht.")}
 catch(e){state.error=message(e)}finally{state.busy=false;redraw()}
}
function hasChanges(){const a=state.detail?.channels||[],b=[...(state.draft||[])];return a.length!==b.length||a.some(x=>!state.draft.has(x))}
function detailView(body){
 const d=state.detail,p=d.product;
 if(state.detailTab==="channels"){
  body.append(muted(t("Kies één kanaal of een hele groep. Opslaan publiceert niets. De kandidaatmarkten vereisen nog account-, merk- en producttoelating.","Select one channel or an entire group. Saving publishes nothing. Candidate markets still require account, brand and product approval.","Wählen Sie einen Kanal oder eine Gruppe. Speichern veröffentlicht nichts. Kandidatenmärkte erfordern noch Freigaben.")));
  body.append(node("div","hc-actions",muted(state.draft.size+" "+t("geselecteerd","selected","ausgewählt"))));
  drawGroups(body,true);
  if(state.data.can_edit){const b=button(t("Kanaalkeuze opslaan","Save channel selection","Kanalauswahl speichern"),savePlan,"primary");b.disabled=state.busy||!hasChanges();body.append(node("div","hc-actions",b))}
  return
 }
 const active=d.records.filter(r=>r.active);
 const productRecords=active.filter(r=>r.kind==="product");
 const primary=productRecords.find(r=>r.locale===p.source_locale)||productRecords[0];const raw=primary?.payload||{};
 if(state.detailTab==="general"){
  body.append(node("div","hc-fields",field(t("Merk","Brand","Marke"),p.brand),field(t("Brontaal","Source language","Quellsprache"),language(p.source_locale)),field(t("Producttype","Product type","Produkttyp"),p.type),field(t("Bron-ID's","Source IDs","Quell-IDs"),p.source_ids.join(", ")),field(t("Productstatus bron","Source product status","Quellproduktstatus"),raw.status),field(t("Zichtbaarheid bron","Source visibility","Quellsichtbarkeit"),raw.catalog_visibility)));
  if(p.flags?.length)body.append(node("div","hc-alert hc-warning",tx("strong",t("Controlepunten","Review items","Prüfpunkte")),tx("div",p.flags.map(warningText).join(" · "))));
  body.append(muted(t("De oorspronkelijke informatie blijft per taal en bron-ID bewaard. Holomed-voorraad is niet de geïmporteerde WooCommerce-voorraad.","Original information is retained per language and source ID. Holomed stock is not imported WooCommerce stock.","Originaldaten bleiben pro Sprache und Quell-ID erhalten. Holomed-Bestand ist nicht der WooCommerce-Bestand.")));
  return
 }
 if(state.detailTab==="variants"){
  const a=table([t("Artikel / variant","Item / variant","Artikel / Variante"),"SKU","EAN/GTIN",t("Holomed","Holomed","Holomed"),t("FinalVit prijs / voorraad","FinalVit price / stock","FinalVit Preis / Bestand")]);
  for(const u of d.units){
   const r=tx("tr"),related=active.filter(x=>x.unit_id===u.id);
   cell(r,(u.attributes||[]).map(x=>x.option).filter(Boolean).join(" / ")||t("Standaard","Standard","Standard"));cell(r,u.sku);cell(r,u.gtin);cell(r,stockValue(p,u));
   const source=tx("div");for(const v of related){source.append(muted(language(v.locale)+": "+dash(v.payload.price)+" / "+dash(v.payload.stock_quantity)))}cell(r,source);a.body.append(r)
  }
  body.append(muted(t("FinalVit toont bronwaarnemingen per taal, niet bij elkaar opgeteld. Werkelijke voorraad is nog niet gevalideerd.","FinalVit source observations are shown per language, not added together. Physical stock has not been validated.","FinalVit-Quellwerte je Sprache werden nicht summiert. Physischer Bestand ist noch nicht geprüft.")),a.wrap);return
 }
 const required=new Set(d.channels.flatMap(id=>channels().find(c=>c.id===id)?.locales||[]));
 if(state.detailTab==="translations"){
  const locales=[...new Set([...p.languages,...required])];
  const a=table([t("Taal","Language","Sprache"),t("Status","Status","Status"),t("Nodig voor","Required for","Benötigt für")]);
  for(const locale of locales){const r=tx("tr"),has=p.languages.includes(locale);cell(r,language(locale));cell(r,locale===p.source_locale?t("Brontaal","Source language","Quellsprache"):has?t("Bestaande vertaling","Existing translation","Vorhandene Übersetzung"):t("Nog niet aanwezig","Not available yet","Noch nicht vorhanden"));cell(r,d.channels.filter(id=>channels().find(c=>c.id===id)?.locales?.includes(locale)).map(label).join(", ")||"—");a.body.append(r)}
  body.append(a.wrap,muted(t("In deze eerste versie worden taalbehoeften en bestaande WPML-teksten getoond. AI-concepten, redactie, versiecontrole en goedkeuring volgen afzonderlijk.","This first version shows required languages and existing WPML content. AI drafts, editing, version control and approval are separate next steps.","Diese erste Version zeigt benötigte Sprachen und vorhandene WPML-Texte. KI-Entwürfe, Bearbeitung, Versionierung und Freigabe folgen.")));return
 }
 // Original content per source locale, rendered as text, never active source HTML.
 for(const rec of productRecords){
  const v=rec.payload, block=node("details","hc-detail-block",tx("summary",language(rec.locale)+" · "+v.name));
  const fields=node("div","hc-fields",field(t("Titel","Title","Titel"),v.name),field(t("Korte beschrijving","Short description","Kurzbeschreibung"),textValue(v.short_description)),field(t("Beschrijving","Description","Beschreibung"),textValue(v.description)));
  block.append(fields);
  const rawDetails=node("details","hc-detail-block",tx("summary",t("Alle geïmporteerde bronvelden","All imported source fields","Alle importierten Quellfelder")),tx("pre",JSON.stringify(v,null,2),"hc-value"));block.append(rawDetails);body.append(block)
 }
}
function draw(){
 if(!root)return;
 if(stockDialog?.open&&stockDialog.isConnected)return;
 if(stockDialog&&!stockDialog.isConnected)stockDialog=null;
 root.replaceChildren();
 if(!state.data){
  root.append(node("div","hc-body",state.error?tx("div",state.error,"hc-alert"):muted(t("Catalogus laden…","Loading catalogue…","Katalog wird geladen…")),state.error?button(t("Opnieuw proberen","Retry","Erneut versuchen"),()=>load(true)):null));return
 }
 if(state.detail){
  const p=state.detail.product;
  const back=button(t("‹ Terug naar assortiment","‹ Back to catalogue","‹ Zurück zum Sortiment"),()=>{if(hasChanges()&&!window.confirm(t("Niet-opgeslagen kanaalkeuze verwerpen?","Discard unsaved channel selection?","Nicht gespeicherte Kanalauswahl verwerfen?")))return;state.detail=null;state.draft=null;state.error="";state.notice="";redraw()},"hc-back");
  root.append(node("div","hc-top",node("div","",back,node("div","hc-title-line",thumb(p),node("div","",tx("h2",p.name),muted(p.brand))))));
  root.append(tabs([["general",t("Algemeen","General","Allgemein")],["variants",t("Artikelen & varianten","Items & variants","Artikel & Varianten")],["content",t("Content","Content","Inhalte")],["translations",t("Vertalingen","Translations","Übersetzungen")],["channels",t("Verkoopkanalen","Sales channels","Vertriebskanäle")]],state.detailTab,detailTab))
 }else{
  root.append(importHeader(),tabs([["products",t("Producten","Products","Produkte")],["channels",t("Verkoopkanalen","Sales channels","Vertriebskanäle")],["publications",t("Publicaties","Publications","Veröffentlichungen")]],state.tab,changeTab))
 }
 const body=tx("div",null,"hc-body");root.append(body);
 if(state.error)body.append(tx("div",state.error,"hc-alert"));
 if(state.notice)body.append(tx("div",state.notice,"hc-alert"));
 if(state.detail){detailView(body);return}
 if(state.data.status.phase==="failed")body.append(node("div","hc-alert",tx("strong",t("Import niet voltooid","Import incomplete","Import nicht abgeschlossen")),muted(t("De vorige catalogus blijft behouden. Foutcode: ","The previous catalogue is preserved. Error code: ","Der vorherige Katalog bleibt erhalten. Fehlercode: ")+dash(state.data.status.error_code))));
 if(state.tab==="channels"){body.append(muted(t("Kandidaatkanalen, gegroepeerd voor eenvoudige selectie. Geen bevestigde API-verbindingen.","Candidate channels grouped for easy selection. No confirmed API connections.","Kandidatenkanäle für einfache Auswahl gruppiert. Keine bestätigten API-Verbindungen.")));drawGroups(body,false);return}
 if(state.tab==="publications"){body.append(node("div","hc-alert",tx("strong",t("Geen publicaties vanuit Holomed","No publications from Holomed","Keine Veröffentlichungen aus Holomed")),muted(t("Hier staan alleen producten waarvoor brongegevens gecontroleerd moeten worden.","Only products requiring source data review are listed here.","Hier werden nur Produkte mit zu prüfenden Quelldaten angezeigt."))))}
 if(!state.data.products.length){body.append(node("div","hc-empty",tx("h2",t("Nog geen producten geïmporteerd","No products imported yet","Noch keine Produkte importiert")),muted(t("Start de alleen-lezen import vanuit FinalVit. Er worden geen fictieve producten getoond.","Start the read-only import from FinalVit. No fictional products are displayed.","Starten Sie den schreibgeschützten Import aus FinalVit. Es werden keine fiktiven Produkte angezeigt."))));return}
 listProducts(body,state.tab==="publications")
}
window.HolomedCatalog={render(container,config){options=config;if(root?.parentNode===container&&stockDialog?.open&&stockDialog.isConnected)return;root=tx("section",null,"panel holomed-workspace hc-catalog");container.replaceChildren(root);draw();void load()}};
})();
