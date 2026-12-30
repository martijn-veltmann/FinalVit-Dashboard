/* Native Holomed workspace; no external publishing. */
(function(){
"use strict";
const emptyState=()=>({data:null,detail:null,tab:"products",detailTab:"general",query:"",brand:"",channel:"",page:1,stockSort:"",trashQuery:"",trashPage:1,open:new Set(),draft:null,busy:false,error:"",notice:"",refreshRequired:false,load:null,newProduct:null,renameDraft:null,nativeSaved:null});
const state=emptyState();
let root,options,lifecycleDialog=null;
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
const thumb=p=>{const url=p.image;if(typeof url!=="string"||!(/^https:\/\/finalvit\.com\/wp-content\/uploads\/[A-Za-z0-9_/%.\-]+\.(?:jpe?g|png|webp|avif|gif)$/i.test(url)||/^media\.php\?product=[a-z0-9%:-]+&asset=u-[a-f0-9]{64}$/.test(url)))return tx("span","","hc-thumb");const im=tx("img",null,"hc-thumb");im.src=url;im.alt="";im.loading="lazy";return im};
function table(headers){const head=tx("tr");headers.forEach(h=>head.append(tx("th",h)));const body=tx("tbody");const a=node("table","hc-table",node("thead","",head),body);return{body,wrap:node("div","hc-scroll",a)}}
function cell(tr,value,cls=""){const e=tx("td",null,cls);e.append(value instanceof Node?value:document.createTextNode(dash(value)));tr.append(e);return e}
function field(name,value){return node("div","hc-field",tx("strong",name),tx("div",dash(value),"hc-value"))}
function textValue(v){if(v===null||v===undefined||v==="")return "—";if(typeof v==="object")return JSON.stringify(v,null,2);return String(v)}
function statusLabel(s){return({not_started:t("Nog niet geïmporteerd","Not imported yet","Noch nicht importiert"),products:t("Producten ophalen","Fetching products","Produkte abrufen"),variations:t("Varianten ophalen","Fetching variants","Varianten abrufen"),commit:t("Catalogus opbouwen","Building catalogue","Katalog aufbauen"),complete:t("Import voltooid","Import complete","Import abgeschlossen"),failed:t("Import onderbroken","Import interrupted","Import unterbrochen")})[s]||s}
const inProgress=s=>["products","variations","commit"].includes(s);
function warningText(k){return({duplicate_sku:t("Dubbele SKU","Duplicate SKU","Doppelte SKU"),duplicate_gtin:t("Dubbele EAN/GTIN","Duplicate EAN/GTIN","Doppelte EAN/GTIN"),translation_identity_conflict:t("Vertaalidentiteit controleren","Check translation identity","Übersetzungsidentität prüfen"),unit_code_conflict:t("Afwijkende artikelcodes","Conflicting article codes","Abweichende Artikelcodes"),unverified_wpml_identity:t("Vertaalgroep niet bevestigd","Unverified translation group","Ungeprüfte Übersetzungsgruppe"),unverified_variant_translation:t("Variantvertaling controleren","Check variant translation","Variantenübersetzung prüfen"),variant_identity_conflict:t("Variantidentiteit controleren","Check variant identity","Variantenidentität prüfen"),unit_language_conflict:t("Dubbele taalversie","Duplicate language record","Doppelter Spracheintrag"),missing_unit_identifier:t("Artikelcode ontbreekt","Missing identifier","Artikelcode fehlt"),identity_mapping_changed:t("Bronkoppeling gewijzigd","Source mapping changed","Quellzuordnung geändert"),unknown_language:t("Onbekende taal","Unknown language","Unbekannte Sprache")})[k]||t("Controle nodig","Review required","Prüfung erforderlich")}
async function request(action=null,query=""){
 const endpoint=options.limited?"catalog-editor-api.php":"catalog.php";
 const res=await options.request(endpoint+query,action?{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/json","X-HOLOMED-Request":"catalog-v1"},body:JSON.stringify(action)}:{cache:"no-store",credentials:"same-origin"});
 if(options.limited&&(res.status===401||res.status===403)){
  Object.assign(state,emptyState());root.replaceChildren();options.deny();
  throw Object.assign(Error("catalog_unavailable"),{status:res.status});
 }
 let d;try{d=await res.json()}catch{throw Error("catalog_unavailable")}
 if(!res.ok)throw Object.assign(Error(d.error||"catalog_unavailable"),{status:res.status});return d;
}
function message(e){const code=e?.message||"";return({invalid_selection:t("Controleer de ingevoerde velden.","Check the entered fields.","Eingabefelder prüfen."),catalog_busy:t("Er loopt al een importstap. Probeer opnieuw.","An import step is running. Try again.","Ein Importschritt läuft. Erneut versuchen."),woo_not_connected:t("Koppel eerst WooCommerce met leesrechten.","Connect WooCommerce read access first.","WooCommerce zuerst mit Lesezugriff verbinden."),catalog_unavailable:t("Catalogus tijdelijk niet bereikbaar.","Catalogue temporarily unavailable.","Katalog vorübergehend nicht verfügbar."),catalog_native_disabled:t("Nieuwe concepten zijn nog niet vrijgegeven.","Native drafts are not enabled yet.","Neue Entwürfe sind noch nicht freigegeben."),catalog_native_conflict:t("Dit concept is intussen gewijzigd. Bewaar je tekst elders en open het product opnieuw.","This draft has changed. Save your text elsewhere and reopen the product.","Dieser Entwurf wurde inzwischen geändert. Text sichern und Produkt erneut öffnen."),admin_required:t("Alleen beheerders kunnen wijzigen.","Only administrators can edit.","Nur Administratoren können Änderungen vornehmen.")})[code]||t("Actie niet uitgevoerd. Probeer opnieuw.","Action not completed. Try again.","Aktion nicht ausgeführt. Erneut versuchen.")}
function redraw(){if(root?.isConnected)draw()}
async function load(force=false){
 if(state.load)return state.load;
 if(state.data&&!force)return;
 state.load=(async()=>{try{state.data=await request();state.error="";state.refreshRequired=false;return true}catch(e){state.error=message(e);return false}finally{state.load=null;redraw()}})();
 return state.load;
}
async function importProducts(){
 if(state.busy||!state.data?.can_import)return;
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
 if(state.newProduct)redraw();
 try{const {detail}=await request(null,"?id="+encodeURIComponent(id));if(detail?.product?.id!==id)throw Error("catalog_unavailable");state.detail=detail;state.renameDraft=null;state.detailTab=tab;textScope="";extraLocale="";state.draft=new Set(state.detail.channels);state.open=new Set(["own"]);}catch(e){state.error=message(e)}finally{state.busy=false;redraw()}
}
function tabs(items,selected,fn){const nav=tx("nav",null,"hc-tabs");nav.setAttribute("role","tablist");items.forEach(([id,txt])=>{const b=button(txt,()=>fn(id));b.setAttribute("role","tab");b.setAttribute("aria-selected",String(id===selected));nav.append(b)});return nav}
function importHeader(){
 if(state.tab==="trash")return node("div","hc-top",node("div","",tx("h2",t("Prullenbak","Trash","Papierkorb")),muted(t("Verwijderde producten blijven bewaard en kunnen worden teruggezet.","Deleted products are retained and can be restored.","Gelöschte Produkte bleiben gespeichert und können wiederhergestellt werden."))));
 const s=state.data.status;const parts=[statusLabel(s.phase)];
 if(s.expected!==null&&s.expected!==undefined)parts.push(s.staged_products+"/"+s.expected+" "+t("productrecords","product records","Produktdatensätze"));
 if(s.staged_variations)parts.push(s.staged_variations+" "+t("variantrecords","variant records","Variantendatensätze"));
 if(s.finished_at)parts.push(s.finished_at+" UTC");
 const left=node("div","",tx("h2",t("Centraal assortiment","Central catalogue","Zentrales Sortiment")),muted(parts.join(" · ")));
 if(inProgress(s.phase)){const p=tx("progress",null,"hc-progress");p.max=s.expected||1;p.value=s.staged_products||0;left.append(p)}
 const top=node("div","hc-top",left);
 if(state.data.can_import){const b=button(state.busy?t("Bezig…","Working…","Bitte warten…"):inProgress(s.phase)?t("Import hervatten","Resume import","Import fortsetzen"):s.phase==="complete"?t("FinalVit actualiseren","Refresh FinalVit","FinalVit aktualisieren"):t("Producten importeren","Import products","Produkte importieren"),importProducts,s.phase==="complete"?"hc-tag":"primary");b.disabled=state.busy;top.append(b)}
 else if(options.admin){const a=tx("a",t("WooCommerce koppelen","Connect WooCommerce","WooCommerce verbinden"));a.href="woo-connect.php";top.append(a)}
 return top
}
// Quick correction of the local Holomed quantity, using the existing administrator-only endpoint.

let overviewRoot=null;
function inventoryConfig(){
 return {request:options.request,t:options.t,notify:msg=>{state.notice=msg;redraw()},changed:async id=>{
  if(id&&state.detail?.product.id===id){
   try{syncContentDetail((await request(null,"?id="+encodeURIComponent(id))).detail)}catch(_){}
  }
  if(state.load)await state.load;await load(true);
  // The catalogue redraw refreshes the inventory strip as well.
 }};
}
function stockValue(p,u=null){
 const has=!!u||p.unit_count>0,f=u||p,physical=u?u.stock:p.stock,exact=f.free_stock!==null&&f.free_stock!==undefined,value=exact?f.free_stock:physical;
 const number=has?button(dash(value),()=>{},"hc-stock-number hi-stock-trigger"):tx("span",dash(value),"hc-stock-number");
 if(has)number.setAttribute("aria-label",t("Voorraad bekijken","View stock","Bestand ansehen")+" · "+p.name);
 const wrap=node("div","hc-stock-value",number);
 if(has)window.HolomedInventory.attach(inventoryConfig(),wrap,p,u);
 return wrap
}
function displayedStock(p){const v=p.free_stock!==null&&p.free_stock!==undefined?p.free_stock:p.stock;return typeof v==="number"&&Number.isFinite(v)?v:null}
const lifecycleOf=p=>p.lifecycle||{state:"active",inactive_mode:null,redirect_product_id:null};
const lifecycleRevision=p=>p.lifecycle?.revision||p.lifecycle_revision||"";
const lifecycleLabel=p=>lifecycleOf(p).state==="inactive"?t("Inactief","Inactive","Inaktiv"):t("Actief","Active","Aktiv");
const localPublication=()=>t("Opgeslagen in Holomed; FinalVit wordt nog niet automatisch bijgewerkt.","Saved in Holomed; FinalVit is not updated automatically yet.","In Holomed gespeichert; FinalVit wird noch nicht automatisch aktualisiert.");
function lifecycleError(err){return({
 catalog_lifecycle_conflict:t("De productstatus is intussen gewijzigd. Sluit dit venster en open het opnieuw om de actuele status te controleren.","The product status has changed. Close this window and reopen it to check the current status.","Der Produktstatus hat sich geändert. Fenster schließen und erneut öffnen, um den aktuellen Status zu prüfen."),
 catalog_source_missing:t("Dit product is niet meer aanwezig in de actuele importbron. De gegevens blijven bewaard.","This product is no longer present in the current import source. Its data is retained.","Dieses Produkt ist in der aktuellen Importquelle nicht mehr vorhanden. Seine Daten bleiben gespeichert."),
 catalog_product_trashed:t("Dit product staat in de prullenbak. Zet het eerst terug.","This product is in the trash. Restore it first.","Dieses Produkt liegt im Papierkorb. Zuerst wiederherstellen."),
 catalog_redirect_invalid:t("Kies een ander actief product om naar door te verwijzen.","Choose another active product as the redirect target.","Ein anderes aktives Produkt als Weiterleitungsziel auswählen."),
 catalog_redirect_in_use:t("Een ander product verwijst naar dit product. Pas die verwijzing eerst aan.","Another product redirects to this product. Change that redirect first.","Ein anderes Produkt verweist auf dieses Produkt. Diese Weiterleitung zuerst ändern."),
 catalog_redirect_scope:t("Het gekozen product is niet beschikbaar voor dezelfde kanalen en talen. Kies een ander product of pas eerst de kanaalkeuze aan.","The chosen product is not available for the same channels and languages. Choose another product or update the channel selection first.","Das gewählte Produkt ist nicht für dieselben Kanäle und Sprachen verfügbar. Ein anderes Produkt wählen oder zuerst die Kanalauswahl ändern.")
})[err?.message]||message(err)}
function canEditProduct(p=state.detail?.product){
 return state.data.can_edit&&(!p?.flags?.includes("native_draft")||state.data.can_native_create===true);
}
function availabilityControl(p){
 const name=lifecycleLabel(p),cls="hc-tag hc-availability"+(lifecycleOf(p).state==="inactive"?" hc-inactive":"");
 if(!state.data.can_edit)return tx("span",name,cls);
 const b=button(name,()=>void openLifecycleDialog(p,"availability"),cls);b.setAttribute("aria-label",t("Productstatus","Product status","Produktstatus")+" · "+p.name);b.disabled=state.busy;return b
}
async function reloadAfterLifecycle(){
 const refreshed=await load(true);
 if(!refreshed){state.refreshRequired=true;state.error=t("De wijziging is opgeslagen. De vernieuwde productlijst kon niet worden opgehaald. Laad het assortiment opnieuw.","The change was saved. The updated product list could not be loaded. Reload the catalogue.","Die Änderung wurde gespeichert. Die aktualisierte Produktliste konnte nicht geladen werden. Sortiment erneut laden.")}
 return refreshed
}
async function commitLifecycle(p,action,fields={}){
 if(state.busy||!state.data?.can_edit)throw Error("admin_required");
 if(!/^[a-f0-9]{64}$/.test(lifecycleRevision(p)))throw Error("catalog_lifecycle_conflict");
 if(action==="restore"&&p.source_active===false)throw Error("catalog_source_missing");
 state.busy=true;state.error="";state.notice="";redraw();
 try{
  const result=await request({action,id:p.id,revision:lifecycleRevision(p),confirmed:true,...fields});
  const next={...p,lifecycle:result.lifecycle,lifecycle_revision:result.lifecycle.revision};
  if(action==="trash"){
   state.data.products=state.data.products.filter(x=>x.id!==p.id);state.data.trash=[...(state.data.trash||[]).filter(x=>x.id!==p.id),{...next,trashed_at:result.lifecycle.changed_at}];
   state.detail=null;state.draft=null;state.tab="products";
   state.notice=p.name+" "+t("is naar de prullenbak verplaatst.","was moved to the trash.","wurde in den Papierkorb verschoben.")
  }else if(action==="restore"){
   // Trash summaries lack the full active row (channels and aggregated stock).
   // Only the refreshed catalogue may reintroduce that row after restoration.
   state.data.trash=(state.data.trash||[]).filter(x=>x.id!==p.id);
   state.notice=p.name+" "+t("is teruggezet.","was restored.","wurde wiederhergestellt.")
  }else{
   state.data.products=state.data.products.map(x=>x.id===p.id?{...x,lifecycle:result.lifecycle,lifecycle_revision:result.lifecycle.revision}:x);
   if(state.detail?.product.id===p.id)state.detail.product={...state.detail.product,lifecycle:result.lifecycle,lifecycle_revision:result.lifecycle.revision};
   state.notice=t("Productstatus opgeslagen. ","Product status saved. ","Produktstatus gespeichert. ")+localPublication()
  }
  if(state.load)await state.load;await reloadAfterLifecycle();
  if(action==="availability"&&state.detail?.product.id===p.id){try{syncContentDetail((await request(null,"?id="+encodeURIComponent(p.id))).detail)}catch{if(!state.refreshRequired)state.error=t("De status is opgeslagen. Open het product opnieuw voor de nieuwste productgegevens.","The status was saved. Reopen the product for the latest product details.","Der Status wurde gespeichert. Produkt für die neuesten Produktdaten erneut öffnen.")}}
  return result
 }finally{state.busy=false;redraw()}
}
async function openLifecycleDialog(original,action){
 if(state.busy||!state.data?.can_edit||lifecycleDialog?.open)return;
 let p;state.busy=true;state.error="";redraw();
 try{
  if(state.load)await state.load;
  const [detail,fresh]=await Promise.all([request(null,"?id="+encodeURIComponent(original.id)),request()]);p=detail.detail.product;state.data=fresh;state.refreshRequired=false;
  if(lifecycleOf(p).state==="trashed")throw Error("catalog_product_trashed");
  // Refresh lifecycle data without replacing an unsaved channel draft.
  if(state.detail?.product.id===p.id)state.detail.product={...state.detail.product,lifecycle:p.lifecycle,lifecycle_revision:lifecycleRevision(p)}
 }
 catch(err){state.error=lifecycleError(err);return}
 finally{state.busy=false;redraw()}
 if(!root?.isConnected)return;
 const d=tx("dialog",null,"hc-lifecycle-dialog");d.dataset.lifecycleAction=action;lifecycleDialog=d;
 const title=tx("h2",action==="trash"?t("Naar prullenbak verplaatsen","Move to trash","In den Papierkorb verschieben"):t("Productstatus","Product status","Produktstatus"));title.id="hc-lifecycle-title";d.setAttribute("aria-labelledby",title.id);
 let saving=false;const close=()=>{if(!saving)d.close()};
 const x=button("×",close,"hc-stock-close");x.setAttribute("aria-label",t("Sluiten","Close","Schließen"));
 d.append(node("div","hc-stock-heading",title,x),tx("strong",p.name,"hc-lifecycle-product"));
 const feedback=tx("div",null,"hc-lifecycle-feedback");feedback.setAttribute("role","status");
 const cancel=button(t("Annuleren","Cancel","Abbrechen"),close);let save;
 const controls=[];let refresh=()=>{};
 function lock(on){saving=on;for(const el of d.querySelectorAll("button,input"))el.disabled=on;refresh()}
 async function submit(fields){
  if(saving)return;lock(true);feedback.textContent="";
  try{await commitLifecycle(p,action,fields);d.close()}
  catch(err){feedback.textContent=lifecycleError(err)}finally{lock(false)}
 }
 if(action==="trash"){
  d.append(tx("p",t("Dit verplaatst het hele product met alle artikelen, varianten en taalversies naar de prullenbak. De gegevens blijven bewaard; je kunt het later terugzetten.","This moves the whole product, including all items, variants and languages, to the trash. Its data is retained so you can restore it later.","Das gesamte Produkt mit allen Artikeln, Varianten und Sprachversionen wird in den Papierkorb verschoben. Die Daten bleiben gespeichert und können später wiederhergestellt werden.")));
  if(state.detail?.product.id===p.id&&hasChanges())d.append(muted(t("De kanaalkeuze die je nog niet hebt opgeslagen, vervalt.","Your unsaved channel selection will be discarded.","Deine noch nicht gespeicherte Kanalauswahl wird verworfen.")));
  d.append(muted(t("De huidige webshops blijven ongewijzigd.","The current webshops remain unchanged.","Die bestehenden Webshops bleiben unverändert.")));
  save=button(t("Naar prullenbak","Move to trash","In den Papierkorb"),()=>void submit({}),"hc-trash-confirm")
 }else{
  const current=lifecycleOf(p);let status=current.state==="inactive"?"inactive":"active",mode=current.inactive_mode||"temporary",selected=current.redirect_product_id||"",query="";
  const candidates=state.data.products.filter(x=>x.id!==p.id&&lifecycleOf(x).state==="active"&&x.source_active!==false).sort((a,b)=>a.name.localeCompare(b.name));
  const value=()=>({state:status,...(status==="inactive"?{inactive_mode:mode,...(mode==="redirect"?{redirect_product_id:selected}:{})}:{})});const initial=JSON.stringify(value());
  const states=node("fieldset","hc-lifecycle-options",tx("legend",t("Status in Holomed","Status in Holomed","Status in Holomed")));
  const inactive=node("fieldset","hc-lifecycle-options",tx("legend",t("Instelling voor inactief product","Setting for an inactive product","Einstellung für ein inaktives Produkt")));
  const redirect=tx("div",null,"hc-redirect-picker"),search=tx("input");search.type="search";search.placeholder=t("Zoek actief product","Find active product","Aktives Produkt suchen");search.setAttribute("aria-label",search.placeholder);
  const review=muted(t("De bewaarde doorverwijzing moet opnieuw worden gecontroleerd. Kies een geldig actief product of kies Tijdelijk niet op voorraad.","The saved redirect needs to be reviewed. Choose a valid active product or choose Temporarily out of stock.","Die gespeicherte Weiterleitung muss erneut geprüft werden. Ein gültiges aktives Produkt oder Vorübergehend nicht auf Lager wählen."));review.classList.add("hc-lifecycle-review");
  const chosen=tx("div",null,"hc-redirect-selected"),results=tx("div",null,"hc-redirect-results");chosen.setAttribute("role","status");
  function radio(parent,name,id,text,checked,change){const input=tx("input");input.type="radio";input.name=name;input.value=id;input.checked=checked;input.onchange=()=>{if(input.checked){change(id);refresh()}};controls.push(input);parent.append(node("label","hc-lifecycle-choice",input,tx("span",text)))}
  radio(states,"hc-product-state","active",t("Actief","Active","Aktiv"),status==="active",v=>status=v);
  radio(states,"hc-product-state","inactive",t("Inactief","Inactive","Inaktiv"),status==="inactive",v=>status=v);
  radio(inactive,"hc-inactive-mode","temporary",t("Tijdelijk niet op voorraad","Temporarily out of stock","Vorübergehend nicht auf Lager"),mode==="temporary",v=>mode=v);
  radio(inactive,"hc-inactive-mode","redirect",t("Doorverwijzen naar een ander product","Redirect to another product","Auf ein anderes Produkt weiterleiten"),mode==="redirect",v=>mode=v);
  function drawChoices(){
   const chosenProduct=candidates.find(x=>x.id===selected);chosen.textContent=chosenProduct?t("Gekozen: ","Selected: ","Ausgewählt: ")+chosenProduct.name:selected?t("Het gekozen product is niet meer actief. Kies een ander product.","The selected product is no longer active. Choose another product.","Das ausgewählte Produkt ist nicht mehr aktiv. Ein anderes Produkt wählen."):t("Kies het product waarnaar je wilt doorverwijzen.","Choose the product you want to redirect to.","Das Produkt auswählen, auf das weitergeleitet werden soll.");
   const matches=candidates.filter(x=>!query||[x.name,x.brand,...(x.source_ids||[])].join(" ").toLowerCase().includes(query));results.replaceChildren();
   for(const target of matches.slice(0,12)){const b=button("",()=>{selected=target.id;drawChoices();refresh()},"hc-redirect-result");b.dataset.redirectProductId=target.id;b.setAttribute("aria-pressed",String(selected===target.id));b.disabled=saving;b.append(thumb(target),node("span","",tx("strong",target.name),muted([target.brand,target.languages?.map(language).join(" / ")].filter(Boolean).join(" · "))));results.append(b)}
   if(!matches.length)results.append(muted(candidates.length?t("Geen actieve producten gevonden.","No active products found.","Keine aktiven Produkte gefunden."):t("Er zijn geen andere actieve producten beschikbaar.","No other active products are available.","Es sind keine anderen aktiven Produkte verfügbar.")));
   if(matches.length>12)results.append(muted(t("Typ verder om het juiste product te vinden.","Keep typing to find the right product.","Weiter tippen, um das richtige Produkt zu finden.")))
  }
  search.oninput=()=>{query=search.value.trim().toLowerCase();drawChoices()};redirect.append(review,search,chosen,results);
  save=button(t("Opslaan","Save","Speichern"),()=>void submit(value()),"primary");
  refresh=()=>{inactive.hidden=status!=="inactive";redirect.hidden=status!=="inactive"||mode!=="redirect";review.hidden=current.redirect_status!=="review"||selected!==current.redirect_product_id;save.disabled=saving||JSON.stringify(value())===initial||status==="inactive"&&mode==="redirect"&&!candidates.some(x=>x.id===selected);for(const input of controls)input.disabled=saving};
  d.append(states,inactive,redirect,muted(t("Geldt voor alle artikelen, varianten en taalversies van dit product. De voorraadaantallen blijven bewaard.","Applies to all items, variants and languages of this product. Stock quantities are retained.","Gilt für alle Artikel, Varianten und Sprachversionen dieses Produkts. Bestandsmengen bleiben erhalten.")),muted(localPublication()));drawChoices();refresh()
 }
 d.append(feedback,node("div","hc-actions",cancel,save));d.addEventListener("cancel",ev=>{if(saving)ev.preventDefault()});d.addEventListener("close",()=>{d.remove();if(lifecycleDialog===d)lifecycleDialog=null});document.body.append(d);d.showModal();cancel.focus()
}
function listTrash(body){
 const all=state.data.trash||[];
 if(!all.length){body.append(node("div","hc-empty",tx("h2",t("De prullenbak is leeg.","The trash is empty.","Der Papierkorb ist leer."))));return}
 const search=tx("input");search.type="search";search.placeholder=t("Zoek in prullenbak","Search trash","Papierkorb durchsuchen");search.setAttribute("aria-label",search.placeholder);search.value=state.trashQuery;
 body.append(node("div","hc-filters",search));const a=table([t("Product","Product","Produkt"),t("Artikelen","Items","Artikel"),t("Verwijderd","Deleted","Gelöscht"),t("Actie","Action","Aktion")]);body.append(a.wrap);const pager=tx("div",null,"hc-pagination");body.append(pager);
 function rows(){
  const q=state.trashQuery.trim().toLowerCase(),items=all.filter(p=>!q||[p.name,p.brand,...(p.source_ids||[])].join(" ").toLowerCase().includes(q)).sort((a,b)=>String(b.trashed_at||"").localeCompare(String(a.trashed_at||""))||a.name.localeCompare(b.name));
  const pages=Math.max(1,Math.ceil(items.length/25));state.trashPage=Math.max(1,Math.min(state.trashPage,pages));a.body.replaceChildren();
  for(const p of items.slice((state.trashPage-1)*25,state.trashPage*25)){
   const r=tx("tr");r.dataset.productId=p.id;cell(r,node("div","hc-product",thumb(p),node("div","hc-product-name",tx("span",p.name),tx("small",[p.brand,p.languages?.map(language).join(" / ")].filter(Boolean).join(" · ")))));cell(r,p.unit_count);
   const stamp=String(p.trashed_at||"").replace(" ","T"),date=stamp?new Date(stamp+(/Z$|[+-]\d\d:\d\d$/.test(stamp)?"":"Z")):null;cell(r,date&&!Number.isNaN(date.valueOf())?date.toLocaleString(t("nl-NL","en-GB","de-DE"),{dateStyle:"short",timeStyle:"short"}):"—");
   const restore=button(t("Terugzetten","Restore","Wiederherstellen"),async()=>{if(state.busy)return;try{await commitLifecycle(p,"restore")}catch(err){if(["catalog_lifecycle_conflict","catalog_source_missing","catalog_product_trashed"].includes(err.message))await load(true);state.error=err.message==="catalog_lifecycle_conflict"?t("De productstatus is intussen gewijzigd. Controleer de actuele status voordat je het opnieuw probeert.","The product status has changed. Check the current status before trying again.","Der Produktstatus hat sich geändert. Vor einem erneuten Versuch den aktuellen Status prüfen."):lifecycleError(err);redraw()}},"hc-tag hc-restore");restore.setAttribute("aria-label",t("Terugzetten","Restore","Wiederherstellen")+" · "+p.name);restore.disabled=state.busy||!canEditProduct(p)||p.source_active===false;
   const action=node("div","hc-product-status",restore);if(p.source_active===false)action.append(muted(t("Niet meer aanwezig in de importbron.","No longer present in the import source.","Nicht mehr in der Importquelle vorhanden.")));cell(r,action);a.body.append(r)
  }
  if(!items.length){const r=tx("tr"),c=cell(r,t("Geen producten gevonden.","No products found.","Keine Produkte gefunden."),"hc-muted");c.colSpan=4;a.body.append(r)}
  const prev=button("‹",()=>{state.trashPage--;rows()}),next=button("›",()=>{state.trashPage++;rows()});prev.disabled=state.trashPage===1;next.disabled=state.trashPage===pages;pager.replaceChildren(muted(items.length+" "+t("producten","products","Produkte")+" · "+state.trashPage+"/"+pages),prev,next)
 }
 search.oninput=()=>{state.trashQuery=search.value;state.trashPage=1;rows()};rows()
}
function listProducts(body,onlyReview=false){
 const all=state.data.products,limited=options.limited;
 const f=tx("div",null,"hc-filters");
 const search=tx("input");search.type="search";search.placeholder=limited?t("Zoek op naam of merk","Search by name or brand","Name oder Marke suchen"):t("Zoek product, merk of bron-ID","Search product, brand or source ID","Produkt, Marke oder Quell-ID suchen");search.value=state.query;search.setAttribute("aria-label",search.placeholder);
 const select=(values,selected,onchange)=>{const s=tx("select");values.forEach(([value,text])=>{const o=tx("option",text);o.value=value;s.append(o)});s.value=selected;s.onchange=()=>{onchange(s.value);state.page=1;rows()};return s};
 const brands=[...new Set(all.map(p=>p.brand).filter(Boolean))].sort((a,b)=>a.localeCompare(b));
 const b=select([["",t("Alle merken","All brands","Alle Marken")],...brands.map(x=>[x,x])],state.brand,v=>state.brand=v);b.setAttribute("aria-label",t("Merk","Brand","Marke"));
 const c=select([["",t("Alle kanalen","All channels","Alle Kanäle")],...channels().map(x=>[x.id,x.name])],state.channel,v=>state.channel=v);c.setAttribute("aria-label",t("Verkoopkanaal","Sales channel","Vertriebskanal"));
 f.append(search,b);if(!limited)f.append(c);body.append(f);
 const headers=[t("Product","Product","Produkt"),t("Artikelen","Items","Artikel")];
 if(!limited)headers.push(t("Voorraad Holomed","Holomed stock","Holomed Bestand"),t("Kanalen","Channels","Kanäle"),t("Status","Status","Status"));
 const a=table(headers);
 const stockHead=a.wrap.querySelectorAll("th")[2],sort=button("",()=>{state.stockSort=state.stockSort==="desc"?"asc":"desc";state.page=1;rows()},"hc-stock-sort");sort.dataset.stockSort="true";stockHead?.replaceChildren(sort);
 body.append(a.wrap);
 const pager=tx("div",null,"hc-pagination");body.append(pager);
 function rows(){
  const q=state.query.trim().toLowerCase();
  stockHead?.setAttribute("aria-sort",state.stockSort==="desc"?"descending":state.stockSort==="asc"?"ascending":"none");
  sort.textContent=t("Voorraad Holomed","Holomed stock","Holomed Bestand")+(state.stockSort==="desc"?" ↓":state.stockSort==="asc"?" ↑":"");
  sort.setAttribute("aria-label",state.stockSort==="desc"?t("Sorteer voorraad: minste bovenaan","Sort stock: lowest first","Bestand sortieren: niedrigster zuerst"):t("Sorteer voorraad: meeste bovenaan","Sort stock: highest first","Bestand sortieren: höchster zuerst"));
  const items=all.filter(p=>(!onlyReview||p.flags?.some(k=>k!=="native_draft"))&&(!q||[p.name,p.brand,...(limited?[]:p.source_ids)].join(" ").toLowerCase().includes(q))&&(!state.brand||p.brand===state.brand)&&(!state.channel||p.channels.includes(state.channel))).sort((a,b)=>{
   if(state.stockSort){const av=displayedStock(a),bv=displayedStock(b);if(av===null&&bv!==null)return 1;if(av!==null&&bv===null)return -1;if(av!==null&&bv!==null&&av!==bv)return state.stockSort==="desc"?bv-av:av-bv}
   return a.name.localeCompare(b.name)||String(a.id).localeCompare(String(b.id))
  });
  const size=25,pages=Math.max(1,Math.ceil(items.length/size));state.page=Math.max(1,Math.min(state.page,pages));a.body.replaceChildren();
  for(const p of items.slice((state.page-1)*size,state.page*size)){
   const r=tx("tr"), name=node("div","hc-product-name",tx("span",p.name),tx("small",[p.brand,p.languages?.map(language).join(" / ")].filter(Boolean).join(" · ")));r.dataset.productId=p.id;
   const product=button("",()=>openProduct(p.id),"hc-product");
   if(!limited)product.append(thumb(p));
   else if(p.flags?.includes("native_draft"))name.append(tx("small",t("Concept","Draft","Entwurf"),"hc-editor-badge"));
   product.append(name);cell(r,product);cell(r,p.unit_count);
   if(limited){a.body.append(r);continue}
   cell(r,stockValue(p));
   const choose=button(p.channels.length+" "+t("geselecteerd","selected","ausgewählt"),()=>openProduct(p.id,"channels"),"hc-tag");cell(r,choose);
   const native=p.flags?.includes("native_draft");
   const status=node("div","hc-product-status",native?tx("span",t("Concept · alleen Holomed","Draft · Holomed only","Entwurf · nur Holomed"),"hc-tag"):availabilityControl(p));
   if(p.flags?.some(k=>k!=="native_draft"))status.append(tx("span",t("Controle nodig","Review required","Prüfung erforderlich"),"hc-tag hc-warning"));
   cell(r,status);a.body.append(r)
  }
  if(!items.length){const r=tx("tr"),d=cell(r,t("Geen producten gevonden.","No products found.","Keine Produkte gefunden."),"hc-muted");d.colSpan=headers.length;a.body.append(r)}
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
   const check=tx("input");check.type="checkbox";check.checked=chosen===items.length&&items.length>0;check.indeterminate=chosen>0&&chosen<items.length;check.disabled=!canEditProduct()||state.busy;check.setAttribute("aria-label",groupName(key));
   check.onchange=()=>{items.forEach(c=>check.checked?state.draft.add(c.id):state.draft.delete(c.id));redraw()};header.append(check)
  }
  const toggle=button("",()=>{expanded?state.open.delete(key):state.open.add(key);redraw()});toggle.setAttribute("aria-expanded",String(expanded));toggle.append(tx("span",groupName(key)),tx("span",chosen+" / "+items.length+" "+(expanded?"⌃":"⌄"),"hc-muted"));header.append(toggle);
  const g=node("section","hc-group",header);
  if(expanded)for(const c of items){
   const row=tx("div",null,"hc-channel");
   if(editing){const check=tx("input");check.type="checkbox";check.checked=state.draft.has(c.id);check.disabled=!canEditProduct()||state.busy;check.onchange=()=>{check.checked?state.draft.add(c.id):state.draft.delete(c.id);redraw()};row.append(node("label","",check,tx("span",c.name)))}
   else row.append(tx("strong",c.name));
   row.append(muted((c.id==="finalvit"?t("Importbron","Import source","Importquelle"):t("Voorbereiding","Preparation","Vorbereitung"))+(c.locales?.length?" · "+c.locales.map(language).join(", "):"")));
   g.append(row)
  }
  list.append(g)
 }
 body.append(list)
}
async function savePlan(){
 if(!state.detail||!canEditProduct()||state.busy)return;
 state.busy=true;state.error="";redraw();
 try{const id=state.detail.product.id;const d=await request({action:"plan",id,channels:[...state.draft]});state.detail.channels=d.channels;state.draft=new Set(d.channels);try{const fresh=(await request(null,"?id="+encodeURIComponent(id))).detail;syncContentDetail(fresh)}catch(_){};const p=state.data.products.find(p=>p.id===id);if(p)p.channels=d.channels;state.notice=t("Kanaalkeuze opgeslagen in Holomed. Niets gepubliceerd.","Channel selection saved in Holomed. Nothing published.","Kanalauswahl in Holomed gespeichert. Nichts veröffentlicht.")}
 catch(e){state.error=message(e)}finally{state.busy=false;redraw()}
}
function hasChanges(){const a=state.detail?.channels||[],b=[...(state.draft||[])];return a.length!==b.length||a.some(x=>!state.draft.has(x))}

let textScope="",extraLocale="",textDialog=null,textPending=false;
const textFields=()=>[
 ["title",t("Producttitel","Product title","Produkttitel")],
 ["short_description",t("Korte beschrijving","Short description","Kurzbeschreibung")],
 ["description",t("Uitgebreide beschrijving","Full description","Ausführliche Beschreibung")],
 ["ingredients",t("Ingrediënten","Ingredients","Zutaten")],
 ["usage",t("Gebruik & dosering","Use & dosage","Anwendung & Dosierung")],
 ["allergens",t("Allergenen","Allergens","Allergene")],
 ["dietary",t("Dieet & beperkingen","Diet & restrictions","Ernährung & Einschränkungen")],
 ["disclaimer",t("Waarschuwingen & disclaimer","Warnings & disclaimer","Warnhinweise & Haftungsausschluss")],
 ["seo_title",t("SEO-titel","SEO title","SEO-Titel")],
 ["seo_description",t("SEO-beschrijving","SEO description","SEO-Beschreibung")]
];
function contentStatus(status,stale){
 const label=({missing:t("Nog niet aanwezig","Not available yet","Noch nicht vorhanden"),imported:t("Uit FinalVit","From FinalVit","Aus FinalVit"),inherited:t("Centraal overgenomen","Inherited centrally","Zentral übernommen"),draft:t("Concept","Draft","Entwurf"),approved:t("Goedgekeurd","Approved","Freigegeben")})[status]||status;
 return label+(stale?" · "+t("Bron gewijzigd","Source changed","Quelle geändert"):"");
}
function syncContentDetail(d){
 if(state.detail?.product.id===d.product.id){
  state.detail=d;
  const p=state.data.products.find(p=>p.id===d.product.id);
  if(p){p.name=d.product.name;p.image=d.product.image??p.image;}
 }
}
function contentOverview(body,translations){
 const d=state.detail,overview=d.content_overview;
 if(!overview){body.append(muted(t("Taalgegevens niet beschikbaar. Open het product opnieuw.","Language data unavailable. Reopen this product.","Sprachdaten nicht verfügbar. Produkt erneut öffnen.")));return}
 const source=overview.source_locale,scopes=overview.scopes;
 if(!scopes.some(x=>x.channel===textScope))textScope="";
 const scope=scopes.find(x=>x.channel===textScope)||scopes[0];
 const filter=tx("select");filter.setAttribute("aria-label",t("Tekst voor","Content for","Text für"));
 for(const sc of scopes){const opt=tx("option",sc.channel?label(sc.channel):t("Centraal · alle kanalen","Central · all channels","Zentral · alle Kanäle"));opt.value=sc.channel;filter.append(opt)}
 filter.value=scope.channel;filter.onchange=()=>{textScope=filter.value;extraLocale="";redraw()};
 body.append(node("div","hc-content-toolbar",node("div","",tx("h2",translations?t("Vertaalbeheer","Translation management","Übersetzungsverwaltung"):t("Productteksten","Product content","Produkttexte")),muted(t("Brontaal: ","Source language: ","Quellsprache: ")+language(source))),filter));
 body.append(muted(scope.channel?t("Een kanaaltekst wijkt alleen af voor dit kanaal. Maak eerst de centrale taalversie.","Channel copy overrides this channel only. Create the central language version first.","Kanaltext gilt nur für diesen Kanal. Zuerst zentrale Sprachversion anlegen."):t("Eén tekst per taal, herbruikbaar op alle kanalen. Brongegevens uit FinalVit blijven intact.","One text per language, reusable across channels. FinalVit source data remains intact.","Ein Text pro Sprache, für alle Kanäle nutzbar. FinalVit-Quelldaten bleiben erhalten.")));
 const a=table([t("Taal","Language","Sprache"),t("Status","Status","Status"),t("Verkoopkanalen","Sales channels","Vertriebskanäle"),""]);
 for(const row of scope.rows){
  const r=tx("tr");cell(r,language(row.locale)+(scope.channel===""&&row.locale===source?" · "+t("Bron","Source","Quelle"):""));
  cell(r,tx("span",contentStatus(row.status,row.stale),"hc-tag"+(row.stale?" hc-warning":"")));
  cell(r,scope.channel?label(scope.channel):row.required_by.map(label).join(", ")||"—");
  const b=button(canEditProduct()?t("Bewerken","Edit","Bearbeiten"):t("Bekijken","View","Ansehen"),()=>void openText(row.locale,scope.channel),"hc-tag hc-text-open");
  b.disabled=textPending||row.locale==="und";cell(r,b);a.body.append(r)
 }
 body.append(a.wrap);
 if(canEditProduct()&&scope.channel===""){
  const remaining=overview.available_locales.filter(l=>!scope.rows.some(r=>r.locale===l));
  if(remaining.length){
   const select=tx("select");select.setAttribute("aria-label",t("Extra taal","Additional language","Weitere Sprache"));
   const empty=tx("option",t("Kies een extra taal","Choose an additional language","Weitere Sprache wählen"));empty.value="";select.append(empty);
   for(const l of remaining){const o=tx("option",language(l));o.value=l;select.append(o)}
   select.value=remaining.includes(extraLocale)?extraLocale:"";
   const add=button(t("Taal toevoegen","Add language","Sprache hinzufügen"),()=>void openText(select.value,""),"hc-tag");add.disabled=!select.value||textPending;
   select.onchange=()=>{extraLocale=select.value;add.disabled=!select.value};
   body.append(node("div","hc-content-toolbar hc-add-language",select,add))
  }
 }
 if(!translations){
  const rawDetails=node("details","hc-detail-block",tx("summary",t("Oorspronkelijke productinformatie & afbeeldingen","Original product data & images","Ursprüngliche Produktdaten & Bilder")));
  const original=tx("div");
  for(const rec of d.records.filter(r=>r.active&&r.kind==="product")){
   const p=rec.payload,block=node("details","hc-detail-block",tx("summary",language(rec.locale)+" · "+p.name));
   const photos=tx("div",null,"hc-source-images");
   for(const im of p.images||[]){const img=thumb({image:im.src});if(img.tagName==="IMG")photos.append(img)}
   if(photos.childNodes.length)block.append(photos);
   block.append(tx("pre",JSON.stringify(p,null,2),"hc-value"));original.append(block)
  }
  rawDetails.append(original);body.append(rawDetails)
 }
}
function textError(err){
 return ({catalog_text_conflict:t("De tekst of bron is intussen gewijzigd. Sluit en open opnieuw; er is niets overschreven.","The text or source has changed. Close and reopen; nothing was overwritten.","Text oder Quelle wurde geändert. Erneut öffnen; nichts überschrieben."),catalog_ai_limit:t("De ingestelde AI-limiet is bereikt.","The configured AI limit has been reached.","Das eingestellte KI-Limit ist erreicht."),catalog_ai_not_configured:t("AI-koppeling nog niet ingesteld.","AI connection not configured yet.","KI-Verbindung noch nicht eingerichtet."),catalog_ai_source_long:t("Deze brontekst is te lang voor één AI-aanvraag. Bewerk de tekst handmatig.","This source text is too long for one AI request. Edit it manually.","Der Quelltext ist zu lang für eine KI-Anfrage. Manuell bearbeiten."),catalog_ai_incomplete:t("Geen volledig AI-voorstel ontvangen. Je tekst is niet gewijzigd.","No complete AI suggestion received. Your text was not changed.","Kein vollständiger KI-Vorschlag erhalten. Dein Text wurde nicht geändert."),catalog_ai_unavailable:t("AI-aanvraag niet voltooid. Je tekst is niet gewijzigd.","AI request did not complete. Your text was not changed.","KI-Anfrage nicht abgeschlossen. Dein Text wurde nicht geändert.")})[err?.message]||message(err)
}
async function openText(locale,channel,focus=null){
 if(!locale||textPending||textDialog?.open||state.busy)return;
 const id=state.detail.product.id;
 textPending=true;let ctx;
 try{ctx=(await request(null,"?id="+encodeURIComponent(id)+"&locale="+encodeURIComponent(locale)+"&channel="+encodeURIComponent(channel))).editor}
 catch(e){state.error=textError(e);redraw();return}
 finally{textPending=false}
 if(!root?.isConnected||state.detail?.product.id!==id)return;
 const dialog=tx("dialog",null,"hc-text-dialog");textDialog=dialog;
 const head=tx("h2",language(locale)+" · "+(channel?label(channel):t("Centrale producttekst","Central product text","Zentraler Produkttext")));head.id="hc-text-title";dialog.setAttribute("aria-labelledby",head.id);
 const close=button("×",()=>attemptClose(),"hc-stock-close");close.setAttribute("aria-label",t("Sluiten","Close","Schließen"));
 const editable=canEditProduct()&&!ctx.needs_central;
 const feedback=tx("div",null,"hc-text-feedback");feedback.setAttribute("role","status");
 const fields=tx("div",null,"hc-editor-fields");const form=tx("form");form.noValidate=false;
 const inputs=new Map();
 const initial=JSON.stringify(ctx.fields);let dirty=false,saving=false;
 function attemptClose(){if(saving)return;if(!dirty||window.confirm(t("Niet-opgeslagen tekst verwerpen?","Discard unsaved text?","Ungespeicherten Text verwerfen?")))dialog.close()}
 dialog.addEventListener("cancel",e=>{e.preventDefault();attemptClose()});
 dialog.addEventListener("close",()=>{dialog.remove();if(textDialog===dialog)textDialog=null;redraw()});
 function current(){return Object.fromEntries([...inputs].map(([key,input])=>[key,input.value]))}
 for(const [key,name] of textFields()){
  const input=tx(["title","seo_title"].includes(key)?"input":"textarea");input.value=ctx.fields[key]??"";
  input.dataset.textField=key;input.readOnly=!editable;input.required=key==="title"&&editable;
  if(input.tagName==="TEXTAREA")input.rows=key==="description"?7:["short_description","ingredients","usage","disclaimer"].includes(key)?4:2;
  input.oninput=()=>{dirty=JSON.stringify(current())!==initial;review.checked=false;refreshButtons()};
  inputs.set(key,input);
  const reference=ctx.basis_fields[key]||"";
  const comparison=node("details","hc-compare",tx("summary",t("Vergelijk met bron","Compare with source","Mit Quelle vergleichen")),tx("div",reference||"—","hc-value"));
  fields.append(node("label","hc-editor-field",tx("strong",name),input),comparison)
 }
 const review=tx("input");review.type="checkbox";
 const reviewLabel=node("label","hc-review",review,tx("span",t("Ik heb de tekst gecontroleerd, inclusief ingrediënten, dosering, allergenen en gezondheidsclaims.","I checked the text, including ingredients, dosage, allergens and health claims.","Ich habe Text, Zutaten, Dosierung, Allergene und Gesundheitsangaben geprüft.")));
 const status=node("div","hc-editor-status",tx("span",contentStatus(ctx.status,ctx.stale),"hc-tag"+(ctx.stale?" hc-warning":"")),muted(t("Vergelijkingsbron: ","Comparison source: ","Vergleichsquelle: ")+language(ctx.basis_locale)));
 if(ctx.release_reason==="eu_label")status.append(muted(t("Publicatie geblokkeerd tot het Europese etiket is gecontroleerd.","Publication blocked pending European label verification.","Veröffentlichung bis zur Prüfung des europäischen Etiketts gesperrt.")));
 else if(ctx.channel&&ctx.release_reason!=="verified")status.append(muted(t("Nog niet vrijgegeven voor dit kanaal.","Not cleared for this channel yet.","Für diesen Kanal noch nicht freigegeben.")));
 const intro=muted(ctx.needs_central?t("Maak eerst de centrale versie voor deze taal.","Create the central version for this language first.","Zuerst die zentrale Version dieser Sprache erstellen."):t("Wijzigingen blijven in Holomed. De oorspronkelijke opmaak en brongegevens worden apart bewaard. Niets wordt gepubliceerd.","Changes stay in Holomed. Original formatting and source data are retained separately. Nothing is published.","Änderungen bleiben in Holomed. Originalformatierung und Quelldaten bleiben separat erhalten. Nichts wird veröffentlicht."));
 dialog.append(node("div","hc-stock-heading",head,close),status,intro);
 function lock(v){saving=v;for(const e of dialog.querySelectorAll("button,input,textarea"))e.disabled=v;refreshButtons()}
 let draftBtn=null,approvedBtn=null;
 function refreshButtons(){if(approvedBtn)approvedBtn.disabled=saving||!review.checked;if(draftBtn)draftBtn.disabled=saving}
 if(editable&&ctx.can_suggest){
  const area=tx("details",null,"hc-ai-box");
  area.append(tx("summary",t("AI-voorstel","AI suggestion","KI-Vorschlag")));
  if(ctx.ai_ready){
   const instruction=tx("input");instruction.type="text";instruction.maxLength=400;instruction.placeholder=t("Optioneel: stijl of toon","Optional: style or tone","Optional: Stil oder Ton");instruction.setAttribute("aria-label",instruction.placeholder);
   const generate=button(t("Genereer voorstel","Generate suggestion","Vorschlag erstellen"),async()=>{
    if(saving||!window.confirm(t("Producttekst naar OpenAI sturen? Dit kan API-kosten veroorzaken. Je huidige tekst wordt niet automatisch opgeslagen.","Send product text to OpenAI? API charges may apply. Your current text will not be saved automatically.","Produkttext an OpenAI senden? API-Kosten möglich. Der aktuelle Text wird nicht automatisch gespeichert.")))return;
    if(dirty&&!window.confirm(t("Niet-opgeslagen invoer vervangen door het voorstel?","Replace unsaved input with the suggestion?","Ungespeicherte Eingabe durch den Vorschlag ersetzen?")))return;
    lock(true);feedback.textContent=t("AI-voorstel voorbereiden…","Preparing AI suggestion…","KI-Vorschlag wird erstellt…");
    try{const r=await request({action:"text_suggest",id,locale,channel,revision:ctx.revision,basis_hash:ctx.basis_hash,consent:true,instruction:instruction.value});for(const [k,input] of inputs)input.value=r.suggestion[k]??"";dirty=true;review.checked=false;feedback.textContent=t("AI-concept ontvangen. Controleer en bewerk dit voordat je opslaat.","AI draft received. Review and edit before saving.","KI-Entwurf erhalten. Vor dem Speichern prüfen und bearbeiten.")}
    catch(e){feedback.textContent=textError(e)}finally{lock(false)}
   },"hc-tag");
   area.append(node("div","hc-ai-controls",instruction,generate),muted(t("Alleen een voorstel. Geen automatische publicatie. Gebruik geen vertrouwelijke gegevens in de stijlinstructie.","Suggestion only. No automatic publication. Do not enter confidential data in the style note.","Nur ein Vorschlag. Keine automatische Veröffentlichung. Keine vertraulichen Angaben in der Stilnotiz.")))
  }else area.append(muted(t("AI-koppeling nog niet ingesteld. Handmatige redactie is beschikbaar.","AI connection not configured yet. Manual editing is available.","KI-Verbindung noch nicht eingerichtet. Manuelle Bearbeitung ist möglich.")));
  dialog.append(area)
 }
 form.append(fields);
 if(editable){
  const save=async(status)=>{
   if(saving||!form.reportValidity()||status==="approved"&&!review.checked)return;
   if(ctx.status==="approved"&&!window.confirm(t("Een nieuwe versie van de goedgekeurde tekst opslaan? De vorige versie blijft bewaard.","Save a new version of approved content? The previous version is retained.","Neue Version eines freigegebenen Textes speichern? Die vorige Version bleibt erhalten.")))return;
   lock(true);feedback.textContent="";
   let done=false;
   try{const r=await request({action:"text_save",id,locale,channel,revision:ctx.revision,basis_hash:ctx.basis_hash,state:status,reviewed:review.checked,fields:current()});syncContentDetail(r.detail);dirty=false;done=true;state.notice=t("Tekstversie opgeslagen in Holomed. Niets gepubliceerd.","Text version saved in Holomed. Nothing published.","Textversion in Holomed gespeichert. Nichts veröffentlicht.")}
   catch(e){feedback.textContent=textError(e)}finally{lock(false)}
   if(done)dialog.close()
  };
  draftBtn=button(t("Concept opslaan","Save draft","Entwurf speichern"),()=>void save("draft"));
  approvedBtn=button(t("Goedkeuren & opslaan","Approve & save","Freigeben & speichern"),()=>void save("approved"),"primary");
  review.onchange=refreshButtons;refreshButtons();
  form.onsubmit=e=>{e.preventDefault();void save("draft")};
  form.append(reviewLabel,node("div","hc-actions",draftBtn,approvedBtn))
 }
 dialog.append(form,feedback);document.body.append(dialog);dialog.showModal();if(focus)inputs.get(focus)?.focus();
}

function detailView(body){
 const d=state.detail,p=d.product;
 if(options.limited){
  if(d.native_draft){
   body.append(nativeSummary(d.native_draft.spec));
   if(d.native_draft.form==="variants")body.append(nativeVariantSummary(d,false,true));
  }else{
   const columns=[t("Uitvoering","Variant","Ausführung"),"SKU","EAN/GTIN"];
   const articles=table(columns);
   articles.wrap.classList.add("hc-editor-articles");
   for(const u of d.units){
    const row=tx("tr");
    [nativeUnitName(u),u.sku,u.gtin].forEach((value,i)=>cell(row,value).dataset.label=columns[i]);
    articles.body.append(row);
   }
   body.append(articles.wrap);
  }
  return
 }
 if(["images","seo"].includes(state.detailTab)){
  window.HolomedMedia.render(body,{request:options.request,t:options.t,language,detail:d,kind:state.detailTab,canEdit:canEditProduct(),editMeta:(locale,channel)=>void openText(locale,channel,"seo_title"),changed:async()=>{if(state.detail?.product.id===p.id){try{syncContentDetail((await request(null,"?id="+encodeURIComponent(p.id))).detail)}catch(_){}}if(state.load)await state.load;await load(true);redraw()}});return
 }
 if(state.detailTab==="channels"){
  body.append(muted(t("Kies één kanaal of een hele groep. Opslaan publiceert niets. De kandidaatmarkten vereisen nog account-, merk- en producttoelating.","Select one channel or an entire group. Saving publishes nothing. Candidate markets still require account, brand and product approval.","Wählen Sie einen Kanal oder eine Gruppe. Speichern veröffentlicht nichts. Kandidatenmärkte erfordern noch Freigaben.")));
  body.append(node("div","hc-actions",muted(state.draft.size+" "+t("geselecteerd","selected","ausgewählt"))));
  drawGroups(body,true);
  if(canEditProduct()){const b=button(t("Kanaalkeuze opslaan","Save channel selection","Kanalauswahl speichern"),savePlan,"primary");b.disabled=state.busy||!hasChanges();body.append(node("div","hc-actions",b))}
  return
 }
 const active=d.records.filter(r=>r.active);
 const productRecords=active.filter(r=>r.kind==="product");
 const primary=productRecords.find(r=>r.locale===p.source_locale)||productRecords[0];const raw=primary?.payload||{};
 if(state.detailTab==="general"){
  if(d.native_draft){
   if(!canEditProduct(p))body.append(muted(t("Dit concept is alleen te bekijken.","This draft is read-only.","Dieser Entwurf ist schreibgeschützt.")));
   body.append(nativeSummary(d.native_draft.spec));
   if(d.native_draft.form==="variants")body.append(nativeVariantSummary(d));
   body.append(muted(t("Alleen als concept bewaard. Controleer de gegevens vóór gebruik op een verkoopkanaal.","Saved as a draft only. Check these details before using them on a sales channel.","Nur als Entwurf gespeichert. Prüfe die Angaben vor der Verwendung in einem Vertriebskanal.")));
   return
  }
  body.append(node("div","hc-fields",field(t("Merk","Brand","Marke"),p.brand),field(t("Brontaal","Source language","Quellsprache"),language(p.source_locale)),field(t("Producttype","Product type","Produkttyp"),p.type),field(t("Bron-ID's","Source IDs","Quell-IDs"),p.source_ids.join(", ")),field(t("Productstatus bron","Source product status","Quellproduktstatus"),raw.status),field(t("Zichtbaarheid bron","Source visibility","Quellsichtbarkeit"),raw.catalog_visibility)));
  if(p.flags?.some(k=>k!=="native_draft"))body.append(node("div","hc-alert hc-warning",tx("strong",t("Controlepunten","Review items","Prüfpunkte")),tx("div",p.flags.filter(k=>k!=="native_draft").map(warningText).join(" · "))));
  body.append(muted(t("De oorspronkelijke informatie blijft per taal en bron-ID bewaard. Holomed-voorraad is niet de geïmporteerde WooCommerce-voorraad.","Original information is retained per language and source ID. Holomed stock is not imported WooCommerce stock.","Originaldaten bleiben pro Sprache und Quell-ID erhalten. Holomed-Bestand ist nicht der WooCommerce-Bestand.")));
  return
 }
 if(state.detailTab==="variants"){
  const native=!!d.native_draft;
  const a=table([t("Artikel / variant","Item / variant","Artikel / Variante"),...(native?[nativeContentTitle()]:[]),"SKU","EAN/GTIN",t("Holomed","Holomed","Holomed"),t("FinalVit prijs / voorraad","FinalVit price / stock","FinalVit Preis / Bestand")]);
  for(const u of d.units){
   const r=tx("tr"),related=active.filter(x=>x.unit_id===u.id);
   cell(r,nativeUnitName(u));
   if(native){
    const mode=u.content?.mode||"unknown";
    const size=mode==="unknown"?null:u.content?.net_content;
    const content=cell(r,size?nativeDisplaySize(size):nativeContentModes().unknown,"hc-native-unit-content");
    content.dataset.mode=mode;
    if(mode!=="unknown")content.append(muted(nativeContentModes()[mode]));
   }
   cell(r,u.sku);cell(r,u.gtin);cell(r,stockValue(p,u));
   const source=tx("div");for(const v of related){source.append(muted(language(v.locale)+": "+dash(v.payload.price)+" / "+dash(v.payload.stock_quantity)))}cell(r,source);a.body.append(r)
  }
  body.append(muted(t("FinalVit toont bronwaarnemingen per taal, niet bij elkaar opgeteld. Werkelijke voorraad is nog niet gevalideerd.","FinalVit source observations are shown per language, not added together. Physical stock has not been validated.","FinalVit-Quellwerte je Sprache werden nicht summiert. Physischer Bestand ist noch nicht geprüft.")),a.wrap);return
 }
 contentOverview(body,state.detailTab==="translations");
}


function nativeTypes(){
 return {liquid:t("Vloeistof","Liquid","Flüssigkeit"),gel:"Gel",powder:t("Poeder","Powder","Pulver"),capsules:t("Capsules","Capsules","Kapseln"),other:t("Anders","Other","Sonstiges")};
}
function nativeUnits(){
 return {ml:"ml",l:"l",mg:"mg",g:"g",kg:"kg",piece:t("stuks","pieces","Stück")};
}
function nativeContentTitle(shared=false){
 return shared?t("Standaardinhoud","Default contents","Standardinhalt"):t("Netto-inhoud","Net contents","Nettoinhalt");
}
function nativeContentModes(){
 return {inherited:t("Als product","Use product value","Wie Produkt"),provided:t("Eigen inhoud","Custom amount","Eigener Inhalt"),unknown:t("Nog onbekend","Unknown","Noch unbekannt")};
}
function nativeDisplaySize(size){
 return size?size.value.replace(".",t(",",".",","))+" "+nativeUnits()[size.unit]:nativeContentModes().unknown;
}
function nativeUnitName(unit){
 return (unit.attributes||[]).map(x=>x.option).filter(Boolean).join(" / ")||t("Standaard","Standard","Standard");
}
function nativeVariantSummary(detail,exceptionsOnly=false,comparing=false){
 const modes=nativeContentModes();
 const units=detail.units.filter(u=>!exceptionsOnly||u.content?.mode!=="inherited");
 const caption=exceptionsOnly?t("Bewaarde uitzonderingen","Saved exceptions","Gespeicherte Ausnahmen"):t("Uitvoeringen","Variants","Ausführungen");
 if(!comparing&&!detail.native_draft.spec.variant_contents?.length)return field(caption,units.map(nativeUnitName).join(" / "));
 // The server resolves the complete selector to each unit. Its order may differ from the input order.
 const rows=node("ul","hc-native-sizes");
 for(const unit of units){
  const c=unit.content;
  const value=c&&c.mode!=="unknown"?nativeDisplaySize(c.net_content)+" · "+modes[c.mode]:modes.unknown;
  rows.append(node("li","",tx("span",nativeUnitName(unit)),tx("span",value)));
 }
 return node("div","hc-field",tx("strong",caption),rows);
}
function nativeSizeValues(size){
 return {amount:(size?.value||"").replace(".",t(",",".",",")),unit:size?.unit||""};
}
function nativeValues(spec={}){
 return {brand:spec.brand||"",productType:spec.product_type||"",...nativeSizeValues(spec.net_content)};
}
function nativeEditDraft(detail){
 const {form,spec,revision}=detail.native_draft;
 const values=form!=="variants"?[]:detail.units.map(unit=>{
  const {mode,net_content}=unit.content;
  const saved={mode,...nativeSizeValues(mode==="provided"?net_content:null)};
  return {key:"unit-"+unit.id,unitId:unit.id,label:nativeUnitName(unit),saved,...saved};
 });
 return {...nativeValues(spec),name:spec.name,revision,values};
}
function nativeSizeChanged(v,saved){
 return v.unit!==saved.unit||v.amount.trim().replace(",",".")!==saved.amount.replace(",",".");
}
function nativeUnitChanged(item){
 return item.mode!==item.saved.mode||item.mode==="provided"&&nativeSizeChanged(item,item.saved);
}
function nativeSizesChanged(v,spec){
 return nativeSizeChanged(v,nativeValues(spec))||v.values.some(nativeUnitChanged);
}
function nativeChanged(v,spec){
 return v.name.trim()!==spec.name||v.brand.trim()!==(spec.brand||"")||v.productType!==(spec.product_type||"")||nativeSizesChanged(v,spec);
}
function nativeMergeDraft(v,detail){
 // Preserve only local edits. Untouched fields must follow the latest saved revision.
 const latest=nativeEditDraft(detail),previous=state.detail.native_draft.spec;
 const units=new Map(latest.values.map(item=>[item.unitId,item]));
 if(units.size!==v.values.length||v.values.some(item=>!units.has(item.unitId)))throw Error("catalog_unavailable");
 for(const item of v.values){
  const current=units.get(item.unitId);
  if(!nativeUnitChanged(item)&&(current.mode!==item.mode||current.mode==="provided"))Object.assign(item,current.saved);
  item.saved=current.saved;item.label=current.label;
 }
 if(v.name.trim()===previous.name)v.name=latest.name;
 if(v.brand.trim()===(previous.brand||""))v.brand=latest.brand;
 if(v.productType===(previous.product_type||""))v.productType=latest.productType;
 if(!nativeSizeChanged(v,nativeValues(previous))){v.amount=latest.amount;v.unit=latest.unit}
 v.revision=latest.revision;
 if(v.values.some(nativeUnitChanged))v.contentExpanded=true;
}
function nativeParseSize(v,required=false){
 const amount=v.amount.trim().replace(",",".");
 if(!amount&&!v.unit&&!required)return {size:null};
 if(!/^(?:0|[1-9][0-9]{0,8})(?:[.][0-9]{1,6})?$/.test(amount)||!/[1-9]/.test(amount)||v.unit==="piece"&&amount.includes(".")){
  return {field:"amount",error:t("Vul een positieve inhoud in. Gebruik voor stuks een heel aantal.","Enter a positive amount. Use whole numbers for pieces.","Gib eine positive Menge ein. Verwende für Stück ganze Zahlen.")};
 }
 if(!v.unit)return {field:"unit",error:t("Kies de eenheid van de inhoud.","Select the unit of measure.","Wähle die Einheit für den Inhalt.")};
 return {size:{value:amount,unit:v.unit}};
}
function nativeBasics(v){
 const parsed=nativeParseSize(v);
 if(parsed.error){nativeError(parsed.error,".hc-native-"+parsed.field);return null}
 return {brand:v.brand.trim()||null,product_type:v.productType||null,net_content:parsed.size};
}
function nativeLabel(title,control){
 return node("label","hc-native-label",tx("span",title),control);
}
function nativeSelect(v,key,choices,cls){
 const control=tx("select",null,cls);
 for(const [code,text] of Object.entries(choices)){
  const opt=tx("option",text);opt.value=code;control.append(opt);
 }
 control.value=v[key];control.onchange=()=>v[key]=control.value;return control;
}
function nativePack(v,shared=false,variant=""){
 const prefix=variant?"hc-native-content-":"hc-native-";
 const amount=tx("input",null,prefix+"amount");amount.inputMode="decimal";amount.maxLength=16;
 amount.value=v.amount;amount.oninput=()=>v.amount=amount.value;
 const unit=nativeSelect(v,"unit",{"":t("Kies…","Select…","Wählen…"),...nativeUnits()},prefix+"unit");
 const title=nativeContentTitle(shared),unitTitle=t("Eenheid","Unit","Einheit");
 if(variant){
  amount.setAttribute("aria-label",title+" · "+variant);unit.setAttribute("aria-label",unitTitle+" · "+variant);
  amount.setAttribute("aria-required","true");unit.setAttribute("aria-required","true");
 }
 return node("div","hc-native-pack",nativeLabel(title,amount),nativeLabel(unitTitle,unit));
}
function nativeFields(v,variants){
 const brand=tx("input",null,"hc-native-brand");brand.maxLength=160;brand.value=v.brand;brand.oninput=()=>v.brand=brand.value;
 const type=nativeSelect(v,"productType",{"":t("Later kiezen","Choose later","Später auswählen"),...nativeTypes()},"hc-native-type");
 const locked=state.renameDraft&&state.detail.native_draft.size_locked;
 const size=locked?nativeSizeValues(state.detail.native_draft.spec.net_content):v;
 const fields=node("div","hc-native-grid",nativeLabel(t("Merk","Brand","Marke"),brand),nativeLabel(t("Producttype","Product type","Produkttyp"),type),nativePack(size,variants));
 if(locked)for(const input of fields.querySelectorAll(".hc-native-pack :is(input,select)"))input.disabled=true;
 const help=locked?t("De inhoud staat vast vanwege een bestaande artikelkoppeling of voorraadregistratie.","Contents are locked because the item is linked or has inventory records.","Der Inhalt ist wegen einer Artikelverknüpfung oder einer Bestandsbuchung gesperrt."):variants?(state.renameDraft?
  t("Alleen uitvoeringen met ‘Als product’ volgen de standaardinhoud.","Only variants using the product value follow the default.","Nur Varianten mit „Wie Produkt“ übernehmen den Standardinhalt."):
  t("Dit is de standaard voor alle uitvoeringen. Bij ‘Uitvoeringen’ kun je een andere inhoud of ‘Nog onbekend’ kiezen.","This is the default for all variants. Under Variants, choose a different amount or Unknown.","Das ist der Standard für alle Varianten. Unter Ausführungen kannst du einen eigenen Inhalt oder „Noch unbekannt“ wählen.")):
  t("Merk, type en inhoud kun je ook later aanvullen.","You can add brand, type and contents later.","Marke, Typ und Inhalt kannst du später ergänzen.");
 return node("div","hc-native-basics",fields,muted(help));
}
function nativeSummary(spec){
 return node("div","hc-fields hc-native-summary",
  field(t("Interne productnaam","Internal name","Interner Produktname"),spec.name),
  field(t("Merk","Brand","Marke"),spec.brand),
  field(t("Producttype","Product type","Produkttyp"),nativeTypes()[spec.product_type]),
  field(nativeContentTitle(spec.form==="variants"),nativeDisplaySize(spec.net_content)));
}

function nativeToken(){const bytes=new Uint8Array(16);if(!globalThis.crypto?.getRandomValues)throw Error("catalog_unavailable");crypto.getRandomValues(bytes);return Array.from(bytes,b=>b.toString(16).padStart(2,"0")).join("")}
function nativeOption(){
 return {key:"option-"+nativeToken().slice(0,12),label:"",mode:"inherited",amount:"",unit:""};
}
function nativeOptionDirty(value){
 return value.label.trim()||value.mode!=="inherited"||value.amount.trim()||value.unit;
}
function nativeDirty(){
 const v=state.newProduct;
 return !!(v&&(v.name.trim()||v.brand.trim()||v.amount.trim()||v.unit||v.productType||v.lookup.trim()||v.axisLabel.trim()||v.values.some(nativeOptionDirty)))||
  !!(state.renameDraft&&nativeChanged(state.renameDraft,state.detail.native_draft.spec));
}
// Keep unsaved input in this authenticated page only. Never persist product data in browser storage.
window.addEventListener("beforeunload",e=>{if(nativeDirty()){e.preventDefault();e.returnValue=true}});
function nativeStart(){
 if(state.busy||!state.data?.can_native_create)return;
 state.newProduct={...nativeValues(),name:"",form:"single",axisLabel:"",values:[],lookup:"",candidates:[],lookupPerformed:false,confirmNew:false,request_id:nativeToken()};
 state.detail=null;state.error="";state.notice="";redraw();root.querySelector(".hc-native-lookup input")?.focus();
}
function nativeFocusResult(){
 const target=root.querySelector(state.error?".hc-alert":".hc-back");
 if(!target)return;
 // Browser focus alone can leave a control behind the fixed workspace bars.
 target.focus({preventScroll:true});
 target.scrollIntoView({block:"nearest",inline:"nearest",behavior:"instant"});
}
function nativeError(text,selector=".hc-alert"){
 state.error=text;redraw();
 const target=root.querySelector(selector);
 if(!target)return;
 const pack=target.closest(".hc-native-pack"),alert=root.querySelector(".hc-alert[role=alert]");
 if(pack&&alert){
  alert.id="hc-native-content-error";pack.closest(".hc-native-option,.hc-native-basics").append(alert);
  target.setAttribute("aria-invalid","true");target.setAttribute("aria-describedby",alert.id);
  pack.addEventListener("input",()=>{
   target.removeAttribute("aria-invalid");target.removeAttribute("aria-describedby");alert.remove();state.error="";
  },{once:true});
 }
 target.focus({preventScroll:true});target.scrollIntoView({block:"nearest",inline:"nearest",behavior:"instant"});
}
async function nativeCheck(v,includeName){
 const terms=new Set([v.lookup.trim()]);
 if(includeName)terms.add(v.name.trim());
 const rows=new Map();let incomplete=false;
 for(const q of terms){
  if(!q)continue;
  const checkingName=includeName&&q===v.name.trim();
  if(!checkingName&&[...q].length<2)throw Error("native_lookup_length");
  const {lookup}=await request(null,"?lookup="+encodeURIComponent(q)+(checkingName?"&name=1":""));
  if(!Array.isArray(lookup?.rows)||!Number.isInteger(lookup.total)||lookup.total<lookup.rows.length||lookup.total&&!lookup.rows.length)throw Error("catalog_unavailable");
  if(lookup.total>lookup.rows.length)incomplete=true;
  for(const p of lookup.rows){
   if(!p.id||!p.name)throw Error("catalog_unavailable");
   if(!rows.has(p.id))rows.set(p.id,p);
  }
 }
 const candidates=[...rows.values()];
 if(!includeName||JSON.stringify(v.candidates)!==JSON.stringify(candidates)||incomplete!==v.incomplete)v.confirmNew=false;
 v.lookupPerformed=true;v.checkedTerms=[...terms].filter(Boolean);v.candidates=candidates;v.incomplete=incomplete;
 return !candidates.length||v.confirmNew;
}
function nativeLookupError(v,e){
 v.lookupPerformed=false;v.confirmNew=false;v.candidates=[];
 state.error=e.message==="native_lookup_length"?
  t("Gebruik minimaal twee tekens en kort lange zoekopdrachten in.","Enter at least two characters and shorten long searches.","Mindestens zwei Zeichen eingeben und lange Suchbegriffe kürzen."):
  e.status===403?message(e):t("We konden bestaande producten niet controleren. Je invoer staat er nog. Probeer opnieuw.","We could not check existing products. Your entries are still here. Try again.","Vorhandene Produkte konnten nicht geprüft werden. Deine Eingaben bleiben erhalten. Erneut versuchen.");
}
async function nativeSearch(){
 const v=state.newProduct;if(!v||state.busy||v.pending)return;
 if([...v.lookup.trim()].length<2){nativeError(t("Zoek op minimaal twee tekens.","Enter at least two characters.","Mindestens zwei Zeichen eingeben."),".hc-native-lookup input");return}
 v.reviewNeeded=false;state.busy=true;state.error="";redraw();
 try{await nativeCheck(v,false)}
 catch(e){nativeLookupError(v,e)}
 finally{state.busy=false;redraw();root.querySelector(state.error?".hc-alert":".hc-native-results")?.focus()}
}
// A confirmed POST is never repeated because a subsequent list or detail GET failed.
async function nativeReadback(){
 const saved=state.nativeSaved;
 if(!saved)return;
 try{
  const {detail}=await request(null,"?id="+encodeURIComponent(saved.id));
  if(!detail?.native_draft||detail.product?.id!==saved.id)throw Error("catalog_unavailable");
  const list=await request();
  if(!list.products?.some(p=>p.id===saved.id))throw Error("catalog_unavailable");
  state.data=list;state.detail=detail;
  if(saved.created){
   state.detailTab="general";textScope="";extraLocale="";state.draft=new Set(detail.channels);state.open=new Set(["own"]);
  }
  state.nativeSaved=null;state.error="";
  state.notice=t("Concept bewaard in Holomed. Er is niets gepubliceerd.","Draft saved in Holomed. Nothing was published.","Entwurf in Holomed gespeichert. Nichts wurde veröffentlicht.");
 }catch{
  state.error=t("Het concept is bewaard. De actuele gegevens konden niet worden geladen.","The draft is saved. The latest details could not be loaded.","Der Entwurf ist gespeichert. Die aktuellen Daten konnten nicht geladen werden.");
 }
}
function nativeContents(v,updating=false){
 const contents=[];
 for(const item of v.values){
  if(updating?!nativeUnitChanged(item):item.mode==="inherited")continue;
  const entry=updating?{unit_id:item.unitId,mode:item.mode}:{selector:{variant:item.key},mode:item.mode};
  if(item.mode==="provided"){
   const parsed=nativeParseSize(item,true);
   if(parsed.error){
    v.contentExpanded=true;
    nativeError(item.label.trim()+" · "+parsed.error,"#hc-"+CSS.escape(item.key)+" .hc-native-content-"+parsed.field);
    return null
   }
   entry.net_content=parsed.size;
  }
  contents.push(entry);
 }
 return contents;
}
async function nativeSave(){
 const v=state.newProduct;if(!v||state.busy)return;
 const name=v.name.trim(),axisLabel=v.axisLabel.trim();
 if(v.form==="single"&&!v.pending&&(axisLabel||v.values.some(nativeOptionDirty))&&!v.discardVariants){
  if(!window.confirm(t("Als één uitvoering opslaan? De ingevulde varianten worden dan niet bewaard.","Save as one item? The variants you entered will be discarded.","Als eine Ausführung speichern? Die eingegebenen Varianten werden verworfen.")))return;
  v.discardVariants=true;
 }
 if(!name||name.length>480){nativeError(t("Vul een kortere, geldige productnaam in.","Enter a valid, shorter product name.","Bitte einen gültigen, kürzeren Produktnamen eingeben."),".hc-native-name");return}
 const basics=nativeBasics(v);if(!basics)return;
 const spec={name,form:v.form,request_id:v.request_id,...basics};
 if(v.form==="variants"){
  const choices=v.values.map(x=>({key:x.key,label:x.label.trim()}));
  if(!axisLabel||axisLabel.length>160||choices.length<2||choices.length>100||choices.some(x=>!x.label||x.label.length>160)||new Set(choices.map(x=>x.label.normalize().toLowerCase())).size!==choices.length){
   nativeError(t("Geef het kenmerk en 2 tot 100 verschillende uitvoeringen een korte naam.","Enter a short attribute name and 2 to 100 distinct variant names.","Merkmal und 2 bis 100 verschiedene Varianten kurz benennen."));return
  }
  spec.axes=[{key:"variant",label:axisLabel,options:choices}];spec.variations=choices.map(x=>({variant:x.key}));
  // Keep the original creation payload for drafts where every unit follows the product.
  const contents=nativeContents(v);if(!contents)return;
  if(contents.length)spec.variant_contents=contents;
 }
 state.busy=true;state.error="";redraw();
 try{
  // On an uncertain response, reconcile only the original request, with the original token.
  if(!v.pending){
   try{
    if(!await nativeCheck(v,true)){
     v.reviewNeeded=true;state.error=t("Controleer eerst de gevonden producten.","Check the matching products before saving.","Prüfe zuerst die gefundenen Produkte.");return
    }
   }catch(e){nativeLookupError(v,e);return}
   v.pending=spec;
  }
  const result=await request({action:"native_draft_create",product:v.pending});
  const id=result.native_draft?.product_id;
  if(!id)throw Error("catalog_unavailable");
  state.nativeSaved={id,created:true};state.newProduct=null;
  await nativeReadback();
 }catch(e){
  if(e.status>=400&&e.status<500){
   v.pending=null;
   state.error=e.message==="native_idempotency_conflict"?
    t("Een eerdere aanvraag met andere gegevens is al bewaard. Zoek het concept op voordat je verdergaat.","An earlier version was already saved. Find the draft before continuing.","Eine frühere Version wurde bereits gespeichert. Suche den Entwurf, bevor du fortfährst."):
    e.message==="catalog_product_trashed"?t("Dit concept staat in de prullenbak. Controleer het daar.","Check this draft in the trash.","Prüfe diesen Entwurf im Papierkorb."):message(e);
  }else{
   state.error=t("Geen bevestiging ontvangen. Probeer dezelfde invoer opnieuw om het concept terug te vinden of alsnog te bewaren.","No confirmation received. Retry the same entries to retrieve or save the draft.","Keine Bestätigung erhalten. Dieselben Angaben erneut senden, um den Entwurf abzurufen oder zu speichern.");
  }
 }finally{
  state.busy=false;redraw();
  nativeFocusResult();
 }
}
function nativeOptionName(v,value,i,number){
 const inp=tx("input",null,"hc-native-option-name");inp.value=value.label;inp.maxLength=160;inp.required=true;
 inp.placeholder=t("Naam van uitvoering","Variant name","Name der Ausführung");inp.setAttribute("aria-label",number);inp.oninput=()=>value.label=inp.value;
 const remove=button(t("Verwijder","Remove","Entfernen"),()=>{
  v.values.splice(i,1);state.error="";redraw();
  root.querySelectorAll(".hc-native-option-name")[Math.min(i,v.values.length-1)]?.focus();
 },"hc-tag");
 remove.hidden=v.values.length<=2;remove.setAttribute("aria-label",remove.textContent+" · "+number);
 return node("div","hc-native-name-row",inp,remove);
}
function nativeOptionsEditor(v,editing=false){
 const options=tx("div",null,"hc-native-options");options.id="hc-native-options";
 const expanded=!!v.contentExpanded;
 const toggle=button(t("Inhoud per uitvoering","Contents per variant","Inhalt je Ausführung"),()=>{
  v.contentExpanded=!expanded;state.error="";redraw();root.querySelector(".hc-native-content-toggle")?.focus();
 },"hc-native-content-toggle");
 toggle.setAttribute("aria-expanded",String(expanded));toggle.setAttribute("aria-controls",options.id);
 const header=node("div","hc-native-options-header",tx("strong",t("Uitvoeringen","Variants","Ausführungen")),toggle);
 if(editing&&!expanded){options.hidden=true;return node("div","",header,options)}
 const modes=nativeContentModes();
 v.values.forEach((value,i)=>{
  const number=editing?value.label:t("Uitvoering ","Variant ","Ausführung ")+(i+1);
  const row=tx("div",null,"hc-native-option");row.id="hc-"+value.key;
  row.setAttribute("role","group");row.setAttribute("aria-label",number);
  if(editing){
   row.dataset.unitId=value.unitId;
   row.append(tx("strong",value.label,"hc-native-unit-label"));
  }else row.append(nativeOptionName(v,value,i,number));
  if(expanded){
   const mode=nativeSelect(value,"mode",modes,"hc-native-content-mode");
   const caption=t("Inhoud","Contents","Inhalt");
   mode.setAttribute("aria-label",caption+" · "+number);
   mode.onchange=()=>{
    // Keep typed values while switching modes. Only an explicit custom choice submits them.
    value.mode=mode.value;state.error="";redraw();
    root.querySelector("#"+CSS.escape(row.id)+" .hc-native-content-mode")?.focus();
   };
   const pack=value.mode==="provided"?nativePack(value,false,number):null;
   row.append(node("div","hc-native-content-fields",nativeLabel(caption,mode),pack));
  }else if(value.mode!=="inherited"){
   const size=value.mode==="provided"?nativeParseSize(value,true):null;
   row.append(muted(size?(size.error?t("Inhoud nog aanvullen","Complete the amount","Inhalt ergänzen"):modes.provided+" · "+nativeDisplaySize(size.size)):modes.unknown));
  }
  options.append(row);
 });
 return node("div",expanded?"hc-native-expanded":"",header,options);
}
function nativeEditor(body){
 const v=state.newProduct;if(!v)return;
 const title=tx("h2",t("Nieuw product","New product","Neues Produkt"));
 body.classList.add("hc-native-editor");body.append(title);
 body.append(muted(t("De productnaam wordt bij het opslaan automatisch gecontroleerd. Je concept blijft in Holomed.","We check the name for duplicates when you save. Your draft stays in Holomed.","Beim Speichern wird der Name auf Duplikate geprüft. Dein Entwurf bleibt in Holomed.")));
 const lookup=tx("form",null,"hc-native-lookup");lookup.onsubmit=e=>{e.preventDefault();void nativeSearch()};
 lookup.append(tx("strong",t("1. Bestaat dit artikel al?","1. Does this item already exist?","1. Gibt es diesen Artikel bereits?")));
 const lookupRow=node("div","hc-native-lookup-row");
 const search=tx("input");search.type="search";search.value=v.lookup;search.minLength=2;search.maxLength=480;search.id="hc-native-search";
 const searchLabel=tx("label",t("Naam, artikelnummer of EAN","Name, SKU or EAN","Name, Artikelnummer oder EAN"),"hc-native-label");
 searchLabel.htmlFor=search.id;lookup.append(searchLabel);
 const resetCheck=()=>{
  v.reviewNeeded=false;v.lookupPerformed=false;v.candidates=[];v.confirmNew=false;
  lookup.querySelector(".hc-native-results")?.remove();lookup.querySelector(".hc-native-confirm")?.remove();
  state.error="";body.querySelector(".hc-alert")?.remove();
 };
 search.oninput=()=>{v.lookup=search.value;resetCheck()};
 const lookupBtn=tx("button",t("Zoeken","Search","Suchen"),"hc-tag");lookupBtn.type="submit";lookupBtn.disabled=state.busy;lookupRow.append(search,lookupBtn);lookup.append(lookupRow);
 if(v.lookupPerformed){
  const found=tx("div",null,"hc-native-results");found.setAttribute("aria-live","polite");found.tabIndex=-1;
  const count=v.candidates.length;
  const resultLabel=count===1?t("1 mogelijke overeenkomst","1 possible match","1 möglicher Treffer"):
   count?count+" "+t("mogelijke overeenkomsten","possible matches","mögliche Treffer"):t("Geen overeenkomst gevonden","No matching product found","Kein entsprechendes Produkt gefunden");
  found.append(tx("strong",resultLabel),muted(t("Gezocht op ","Checked ","Gesucht nach ")+v.checkedTerms.join(" · ")));
  if(v.incomplete)found.append(muted(t("Meer resultaten beschikbaar. Zoek specifieker om ze te bekijken.","More matches available. Refine your search to see them.","Weitere Treffer vorhanden. Suche weiter eingrenzen.")));
  for(const p of v.candidates){
   const code=[p.sku&&"SKU: "+p.sku,p.gtin&&"EAN: "+p.gtin,p.variant].filter(Boolean).join(" · ");
   const status=p.status==="trashed"?t("In prullenbak","In trash","Im Papierkorb"):p.status==="source_missing"?t("Bron niet aanwezig","Source missing","Quelle fehlt"):t("Bestaand product","Existing product","Bestehendes Produkt");
   const line=node("div","hc-native-result",node("div","",tx("strong",p.name),code?tx("small",code):null,tx("small",status)));
   const open=button(t("Bekijken","View","Ansehen"),async()=>{await openProduct(p.id);nativeFocusResult()},"hc-tag");open.disabled=p.status!=="available";open.setAttribute("aria-label",open.textContent+" · "+p.name);
   line.append(open);found.append(line);
  }
  const alert=body.querySelector(".hc-alert");
  if(v.reviewNeeded&&alert)lookup.append(alert);
  lookup.append(found);
  if(v.candidates.length){
   const confirm=tx("input");confirm.type="checkbox";confirm.checked=v.confirmNew;confirm.onchange=()=>{
    v.confirmNew=confirm.checked;
    if(v.confirmNew&&v.reviewNeeded){v.reviewNeeded=false;state.error="";alert?.remove()}
   };
   lookup.append(node("label","hc-native-confirm",confirm,tx("span",t("Ik heb de overeenkomsten gecontroleerd en wil toch een nieuw product maken.","I reviewed the matches and still want to create a new product.","Ich habe die Treffer geprüft und möchte trotzdem ein neues Produkt anlegen."))));
  }
 }
 body.append(lookup);
 body.append(tx("h3",t("2. Nieuw concept invoeren","2. Enter new draft","2. Neuen Entwurf eingeben")));
 const form=tx("form",null,"hc-native-form");form.onsubmit=e=>{e.preventDefault();void nativeSave()};
 const row=(caption,control)=>{const label=tx("label",caption,"hc-native-label");label.append(control);return label};
 const name=tx("input");name.required=true;name.maxLength=480;name.value=v.name;name.className="hc-native-name";name.oninput=()=>{v.name=name.value;resetCheck()};form.append(row(t("Productnaam","Product name","Produktname"),name));
 const kind=nativeSelect(v,"form",{single:t("Eén uitvoering","One item","Eine Ausführung"),variants:t("Meerdere uitvoeringen","Multiple variants","Mehrere Ausführungen")},"hc-native-kind");
 kind.onchange=()=>{
  v.form=kind.value;v.discardVariants=false;state.error="";
  if(v.form==="variants"&&!v.values.length)v.values=Array.from({length:2},nativeOption);
  redraw();root.querySelector(v.form==="variants"?".hc-native-axis":".hc-native-kind")?.focus();
 };
 form.append(row(t("Hoe wordt dit product verkocht?","How is this product sold?","Wie wird dieses Produkt verkauft?"),kind));
 form.append(nativeFields(v,v.form==="variants"));
 if(v.form==="variants"){
  const axis=tx("input","", "hc-native-axis");axis.required=true;axis.maxLength=160;axis.value=v.axisLabel;axis.placeholder=t("Bijvoorbeeld: smaak of maat","For example: flavor or size","Zum Beispiel: Geschmack oder Größe");axis.oninput=()=>v.axisLabel=axis.value;form.append(row(t("Wat verschilt per uitvoering?","What differs between variants?","Was unterscheidet die Ausführungen?"),axis));
  form.append(nativeOptionsEditor(v));
  const add=button(t("+ Uitvoering toevoegen","+ Add variant","+ Ausführung hinzufügen"),()=>{v.values.push(nativeOption());redraw();root.querySelector(".hc-native-option:last-child .hc-native-option-name")?.focus()},"hc-tag hc-native-add");
  add.disabled=v.values.length>=100;form.append(add);
 }
 const cancel=button(t("Annuleren","Cancel","Abbrechen"),()=>{if(nativeDirty()){if(!window.confirm(t("Dit onbewaarde concept verlaten?","Discard this unsaved draft?","Diesen ungespeicherten Entwurf verwerfen?")))return}state.newProduct=null;state.error="";redraw();root.querySelector(".hc-primary")?.focus()},"hc-tag");
 const save=tx("button",v.pending?t("Opnieuw proberen","Retry","Erneut versuchen"):t("Opslaan als concept","Save as draft","Als Entwurf speichern"),"hc-primary");save.type="submit";save.disabled=state.busy;
 form.append(node("div","hc-product-tools",cancel,save));body.append(form);
 if(state.busy||v.pending){
  for(const control of body.querySelectorAll(".hc-native-lookup :is(input,button),.hc-native-form :is(input,select,button)")){
   if(state.busy||control!==save&&control!==cancel)control.disabled=true;
  }
 }
 if(state.busy)nativeProgress(body);
}


function nativeProgress(body){
 const status=muted(t("Even geduld…","Working…","Bitte warten…"));status.setAttribute("role","status");body.prepend(status);
}
async function nativeRenameSave(){
 const v=state.renameDraft,p=state.detail?.product;
 if(!v||!p||state.busy)return;
 const draft=state.detail.native_draft;
 if(draft.size_locked&&nativeSizesChanged(v,draft.spec))return;
 const name=v.name.trim();
 if(!name||name.length>480){nativeError(t("Geef een geldige productnaam op.","Enter a valid product name.","Bitte einen gültigen Produktnamen eingeben."),".hc-native-rename input");return}
 const basics=nativeBasics(v);if(!basics)return;
 const changes=nativeContents(v,true);if(!changes)return;
 const update={action:"native_draft_update",id:p.id,name,revision:v.revision,basics};
 if(changes.length)update.unit_contents=changes;
 state.busy=true;state.error="";state.notice="";redraw();
 try{
  const result=await request(update);
  if(result.native_draft?.product_id!==p.id)throw Error("catalog_unavailable");
  state.nativeSaved={id:p.id,created:false};state.renameDraft=null;
  await nativeReadback();
 }catch(e){
  if(e.message==="catalog_native_conflict"){
   try{
    const {detail}=await request(null,"?id="+encodeURIComponent(p.id));
    if(detail?.product?.id!==p.id||!detail.native_draft?.revision)throw Error("catalog_unavailable");
    nativeMergeDraft(v,detail);
    syncContentDetail(detail);
    if(!nativeChanged(v,detail.native_draft.spec)){
     state.renameDraft=null;
     state.notice=t("Deze gegevens zijn al bewaard.","These details have already been saved.","Diese Angaben sind bereits gespeichert.");
    }else{
     v.conflict=true;
     state.error=t("Een collega heeft dit concept gewijzigd. Vergelijk de bewaarde gegevens met je invoer.","A colleague changed this draft. Compare the saved details with your entries.","Der Entwurf wurde geändert. Vergleiche die gespeicherten Angaben mit deinen Eingaben.");
    }
   }catch{
    state.error=t("Het concept is gewijzigd. De actuele gegevens zijn tijdelijk niet beschikbaar. Je invoer blijft staan.","The draft changed. Current details are unavailable. Your entries are retained.","Der Entwurf wurde geändert. Aktuelle Daten sind nicht verfügbar. Deine Eingaben bleiben erhalten.");
   }
  }else if(e.message==="catalog_native_size_locked"){
   draft.size_locked=true;
   state.error=t("De inhoud staat nu vast. Neem de bewaarde inhoud over om je andere wijzigingen op te slaan.","Contents are now locked. Use the saved contents to save your other changes.","Der Inhalt ist jetzt gesperrt. Übernimm den gespeicherten Inhalt, um die anderen Änderungen zu speichern.");
  }else if(e.message==="catalog_product_trashed"){
   state.error=t("Dit product is naar de prullenbak verplaatst. Je wijzigingen zijn niet bewaard.","The product was moved to the trash. Your changes were not saved.","Das Produkt ist im Papierkorb. Deine Änderungen wurden nicht gespeichert.");
  }else state.error=message(e);
 }finally{
  state.busy=false;redraw();nativeFocusResult();
 }
}
function nativePendingContents(v,locked){
 const modes=nativeContentModes(),rows=node("ul","hc-native-pending");
 if(locked&&nativeSizeChanged(v,nativeValues(state.detail.native_draft.spec))){
  rows.append(node("li","",tx("span",nativeContentTitle(v.values.length>0)),tx("span",nativeDisplaySize(nativeParseSize(v).size))));
 }
 for(const item of v.values.filter(nativeUnitChanged)){
  const size=item.mode==="provided"?nativeParseSize(item,true):null;
  const text=size?(size.error?t("Inhoud nog aanvullen","Complete the amount","Inhalt ergänzen"):nativeDisplaySize(size.size)):modes[item.mode];
  rows.append(node("li","",tx("span",item.label),tx("span",text)));
 }
 const panel=node("div","hc-field",tx("strong",t("Nog niet opgeslagen","Unsaved changes","Noch nicht gespeichert")),rows);
 if(locked){
  panel.append(button(t("Bewaarde inhoud overnemen","Use saved contents","Gespeicherten Inhalt übernehmen"),()=>{
   const saved=nativeEditDraft(state.detail);
   v.amount=saved.amount;v.unit=saved.unit;v.values=saved.values;state.error="";
   redraw();root.querySelector(".hc-native-rename .hc-native-name")?.focus();
  },"hc-tag hc-native-reset-content"));
 }
 return panel;
}
function nativeRenamePanel(body){
 const v=state.renameDraft;if(!v)return;
 const draft=state.detail.native_draft,variants=draft.form==="variants";
 const blocked=draft.size_locked&&nativeSizesChanged(v,draft.spec);
 const form=tx("form",null,"hc-native-form hc-native-rename");form.onsubmit=e=>{e.preventDefault();if(!v.conflict)void nativeRenameSave()};
 form.append(tx("h3",t("Basisgegevens aanpassen","Edit product details","Produktdaten bearbeiten")));
 if(v.conflict){
  form.append(tx("strong",t("Nu bewaard","Currently saved","Aktuell gespeichert")),nativeSummary(draft.spec));
  if(variants)form.append(nativeVariantSummary(state.detail,false,true));
  form.append(tx("strong",t("Mijn invoer","My entries","Meine Eingaben")));
 }
 const input=tx("input",null,"hc-native-name");input.maxLength=480;input.required=true;input.value=v.name;input.oninput=()=>v.name=input.value;
 const label=tx("label",t("Productnaam","Product name","Produktname"),"hc-native-label");label.append(input);form.append(label,nativeFields(v,variants));
 if(variants&&!draft.size_locked)form.append(nativeOptionsEditor(v,true));
 if(!v.conflict&&(!v.contentExpanded||draft.size_locked)&&draft.spec.variant_contents?.length)form.append(nativeVariantSummary(state.detail,true));
 if(blocked||!v.contentExpanded&&v.values.some(nativeUnitChanged))form.append(nativePendingContents(v,blocked));
 const save=tx("button",v.conflict?t("Mijn invoer gebruiken","Use my version","Meine Eingabe verwenden"):t("Wijziging opslaan","Save change","Änderung speichern"),"hc-primary");save.type="submit";
 save.disabled=!!blocked;
 // Enter in an input must never implicitly overwrite a newer revision.
 if(v.conflict){save.type="button";save.onclick=()=>{if(form.reportValidity())void nativeRenameSave()}}
 const cancel=button(v.conflict?t("Bewaarde versie houden","Keep saved version","Gespeicherte Version behalten"):t("Annuleren","Cancel","Abbrechen"),()=>{state.renameDraft=null;state.error="";redraw();root.querySelector(".hc-native-edit")?.focus()},"hc-tag");
 form.append(node("div","hc-product-tools",cancel,save));body.append(form);
 if(state.busy){for(const control of form.querySelectorAll("input,select,button"))control.disabled=true;nativeProgress(body)}
}

function draw(){
 if(!root)return;
 const limited=options.limited;
 if(!limited)window.HolomedInventory.clearHover();
 root.replaceChildren();
 if(!state.data){
  root.append(node("div","hc-body",state.error?tx("div",state.error,"hc-alert"):muted(t("Catalogus laden…","Loading catalogue…","Katalog wird geladen…")),state.error?button(t("Opnieuw proberen","Retry","Erneut versuchen"),()=>load(true)):null));return
 }
 overviewRoot=null;
 if(state.nativeSaved){
  const body=tx("div",null,"hc-body");root.append(body);
  if(state.busy){nativeProgress(body);return}
  const alert=tx("div",state.error,"hc-alert");alert.setAttribute("role","alert");alert.tabIndex=-1;
  const retry=button(t("Opgeslagen concept laden","Load saved draft","Gespeicherten Entwurf laden"),async()=>{
   if(state.busy)return;
   state.busy=true;redraw();
   try{await nativeReadback()}finally{state.busy=false;redraw();nativeFocusResult()}
  },"hc-primary");
  const back=button(t("Terug naar assortiment","Back to catalogue","Zurück zum Sortiment"),async()=>{
   if(state.busy)return;
   state.busy=true;
   try{if(await load(true)){state.nativeSaved=null;state.detail=null;state.draft=null}}
   finally{state.busy=false;redraw()}
  },"hc-tag");
  body.append(alert,node("div","hc-product-tools",retry,back));return
 }
 if(state.detail){
  const p=state.detail.product;
  const back=button(!limited&&state.tab==="finalvit"?"‹ FinalVit":state.newProduct?t("‹ Terug naar invoer","‹ Back to draft","‹ Zurück zur Eingabe"):t("‹ Terug naar assortiment","‹ Back to catalogue","‹ Zurück zum Sortiment"),()=>{
   if(state.busy)return;
   if(state.renameDraft&&nativeChanged(state.renameDraft,state.detail.native_draft.spec)&&!window.confirm(t("Wijzigingen verwerpen?","Discard your changes?","Änderungen verwerfen?")))return;
   if(!limited&&hasChanges()&&!window.confirm(t("Niet-opgeslagen kanaalkeuze verwerpen?","Discard unsaved channel selection?","Nicht gespeicherte Kanalauswahl verwerfen?")))return;
   state.detail=null;state.renameDraft=null;state.draft=null;state.error="";state.notice="";redraw();
   if(state.newProduct)root.querySelector(".hc-native-results")?.focus();
  },"hc-back");back.disabled=state.busy;
  const native=p.flags?.includes("native_draft");
  const tools=node("div","hc-product-tools",native?tx("span",t("Concept · alleen Holomed","Draft · Holomed only","Entwurf · nur Holomed"),"hc-tag"):limited?tx("span",t("Alleen bekijken","Read only","Nur ansehen"),"hc-tag"):availabilityControl(p));
  if(native&&state.data.can_native_create&&state.detail.native_draft&&(!limited||state.detail.native_draft.can_edit===true)&&!state.renameDraft&&!state.newProduct){
   const edit=button(t("Basisgegevens aanpassen","Edit product details","Produktdaten bearbeiten"),()=>{state.renameDraft=nativeEditDraft(state.detail);state.notice="";redraw();root?.querySelector(".hc-native-rename input")?.focus()},"hc-tag hc-native-edit");
   tools.append(edit);
  }
  if(!limited&&canEditProduct(p)&&!state.renameDraft&&!state.newProduct){const remove=button(t("Verwijderen","Delete","Löschen"),()=>void openLifecycleDialog(p,"trash"),"hc-tag hc-product-delete");remove.setAttribute("aria-label",t("Verwijderen","Delete","Löschen")+" · "+p.name);remove.disabled=state.busy;tools.append(remove)}
  root.append(node("div","hc-top",node("div","",back,node("div","hc-title-line",limited?null:thumb(p),node("div","",tx("h2",p.name),muted(p.brand)))),tools));
  if(!limited&&!state.renameDraft)root.append(tabs([["general",t("Algemeen","General","Allgemein")],["variants",t("Artikelen & varianten","Items & variants","Artikel & Varianten")],["content",t("Content","Content","Inhalte")],["images",t("Afbeeldingen","Images","Bilder")],["translations",t("Vertalingen","Translations","Übersetzungen")],["seo",t("SEO & Shopping","SEO & Shopping","SEO & Shopping")],["channels",t("Verkoopkanalen","Sales channels","Vertriebskanäle")]],state.detailTab,detailTab))
 }else if(!state.newProduct&&limited){
  const top=node("div","hc-top",tx("h2",t("Assortiment","Catalogue","Sortiment")));
  if(state.data.can_native_create===true)top.append(button(t("+ Nieuw product","+ New product","+ Neues Produkt"),nativeStart,"hc-primary"));
  root.append(top);
 }else if(!state.newProduct){
  const items=[["products",t("Producten","Products","Produkte")],["channels",t("Verkoopkanalen","Sales channels","Vertriebskanäle")],["publications",t("Publicaties","Publications","Veröffentlichungen")]];if(state.data.can_edit)items.push(["trash",t("Prullenbak","Trash","Papierkorb")]);
  const web=options.admin && options.finalvitWorkspace && window.HolomedFinalVit;
  if(web)items.splice(1,0,["finalvit",t("Webshops · FinalVit","Webshops · FinalVit","Webshops · FinalVit")]);
  if(state.tab==="finalvit" && !web)state.tab="products";
  if(state.tab!=="finalvit")root.append(importHeader());
  root.append(tabs(items,state.tab,changeTab));
  if(state.tab==="products"&&state.data.can_native_create&&!state.newProduct)root.append(node("div","hc-product-tools",button(t("+ Nieuw product","+ New product","+ Neues Produkt"),nativeStart,"hc-primary")));
  if(state.tab==="products"){overviewRoot=tx("div",null,"hi-catalog-strip");root.append(overviewRoot);void window.HolomedInventory.mountOverview(overviewRoot,inventoryConfig(),"catalog")}
 }
 const body=tx("div",null,"hc-body");root.append(body);
 if(state.error){const alert=tx("div",state.error,"hc-alert");alert.setAttribute("role","alert");alert.tabIndex=-1;body.append(alert)}
 if(state.refreshRequired){const retry=button(t("Assortiment opnieuw laden","Reload catalogue","Sortiment erneut laden"),async()=>{if(state.busy)return;state.busy=true;redraw();try{await reloadAfterLifecycle()}finally{state.busy=false;redraw()}},"hc-tag");retry.disabled=state.busy;body.append(retry)}
 if(state.notice){const notice=tx("div",state.notice,"hc-alert");notice.setAttribute("role","status");body.append(notice)}
 if(state.detail){if(state.renameDraft)nativeRenamePanel(body);else detailView(body);return}
 if(state.newProduct){nativeEditor(body);return}
 if(limited){listProducts(body);return}
 if(state.tab==="finalvit"){
  window.HolomedFinalVit.render(body,{request:options.request,t:options.t,
   product:(id,tab)=>openProduct(id,tab),
   inventory:(p,u)=>window.HolomedInventory.open(inventoryConfig(),p,u)});
  return
 }
 if(state.tab==="trash"){if(state.data.can_edit)listTrash(body);return}
 if(state.data.status.phase==="failed")body.append(node("div","hc-alert",tx("strong",t("Import niet voltooid","Import incomplete","Import nicht abgeschlossen")),muted(t("De vorige catalogus blijft behouden. Foutcode: ","The previous catalogue is preserved. Error code: ","Der vorherige Katalog bleibt erhalten. Fehlercode: ")+dash(state.data.status.error_code))));
 if(state.tab==="channels"){body.append(muted(t("Kandidaatkanalen, gegroepeerd voor eenvoudige selectie. Geen bevestigde API-verbindingen.","Candidate channels grouped for easy selection. No confirmed API connections.","Kandidatenkanäle für einfache Auswahl gruppiert. Keine bestätigten API-Verbindungen.")));drawGroups(body,false);return}
 if(state.tab==="publications"){body.append(node("div","hc-alert",tx("strong",t("Geen publicaties vanuit Holomed","No publications from Holomed","Keine Veröffentlichungen aus Holomed")),muted(t("Hier staan alleen producten waarvoor brongegevens gecontroleerd moeten worden.","Only products requiring source data review are listed here.","Hier werden nur Produkte mit zu prüfenden Quelldaten angezeigt."))))}
 if(!state.data.products.length){body.append(node("div","hc-empty",tx("h2",state.data.status.phase==="complete"?t("Geen producten in het assortiment","No products in the catalogue","Keine Produkte im Sortiment"):t("Nog geen producten geïmporteerd","No products imported yet","Noch keine Produkte importiert")),muted(state.data.trash?.length?t("Je kunt verwijderde producten terugzetten vanuit de prullenbak.","You can restore deleted products from the trash.","Gelöschte Produkte können aus dem Papierkorb wiederhergestellt werden."):t("Start de alleen-lezen import vanuit FinalVit. Er worden geen fictieve producten getoond.","Start the read-only import from FinalVit. No fictional products are displayed.","Starten Sie den schreibgeschützten Import aus FinalVit. Es werden keine fiktiven Produkte angezeigt."))));return}
 listProducts(body,state.tab==="publications")
}
window.HolomedCatalog={render(container,config){
 const changedMode=!options||!!options.inventory!==!!config.inventory||!root?.isConnected;
 options=config;
 if(changedMode&&!state.newProduct&&!state.renameDraft&&!state.nativeSaved){state.detail=null;state.draft=null;state.tab="products";state.query="";state.brand="";state.channel="";state.page=1;state.trashQuery="";state.trashPage=1;state.notice=""}
 root=tx("section",null,"panel holomed-workspace hc-catalog");overviewRoot=null;container.replaceChildren();
 container.append(root);draw();if(!state.newProduct&&!state.renameDraft&&!state.nativeSaved)void load(changedMode)
}};
})();
