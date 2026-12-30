/* Channel drafts inside the existing Holomed catalogue. No storefront requests. */
(function(){
"use strict";
function el(tag,cls,...children){
 const n=document.createElement(tag);if(cls)n.className=cls;
 for(const c of children)if(c!=null)n.append(c instanceof Node?c:String(c));
 return n;
}
function button(label,fn,cls="hc-tag"){
 const b=el("button",cls,label);b.type="button";b.onclick=fn;return b;
}
const note=text=>el("div","hc-muted",text);
// The catalogue replaces its body on return from product detail. Keep only the
// view controls for this shell, never a stock snapshot or an unsaved decision.
const views=new WeakMap();
function render(root,{t,request,product,inventory}){
 const shell=root.parentNode||root;
 const view=views.get(shell)||{stock:false,query:"",signal:"all"};
 views.set(shell,view);
 const names={
  draft:t("Concept","Draft","Entwurf"),withdrawn:t("Ingetrokken","Withdrawn","Zurückgezogen"),
  changed:t("Opnieuw beoordelen","Review again","Erneut prüfen"),none:t("Niet gekozen","Not selected","Nicht ausgewählt")
 };
 const reasons={
  inactive:t("Product inactief","Inactive product","Inaktives Produkt"),
  plan:t("Kanaalkeuze nog niet bevestigd","Channel choice unconfirmed","Kanalwahl nicht bestätigt"),
  units:t("Geen actieve artikelen","No active items","Keine aktiven Artikel"),
  identity:t("Controleer de artikelgegevens","Check item details","Artikeldaten prüfen"),
  translation:t("Controleer de vertalingen","Check translations","Übersetzungen prüfen"),
  title_nl:t("Controleer de Nederlandse titel","Check Dutch title","Niederländischen Titel prüfen"),
  title_en:t("Controleer de Engelse titel","Check English title","Englischen Titel prüfen")
 };
 const unknown=t("Onbekend","Unknown","Unbekannt"),num=n=>Number.isInteger(n)?String(n):unknown;
 const status=p=>el("span","hf-state hf-"+p.state,names[p.state]||unknown);
 const quantity=(qty,at)=>el("div","hf-value",num(qty),at?note(at+" UTC"):null);
 const observed=u=>u.freeState==="observed"&&Number.isInteger(u.free);
 const exact=u=>u.freeState==="review"?t("Controle nodig","Review needed","Prüfung nötig"):
  observed(u)?quantity(u.free,u.freeAsOf):unknown;
 const sources={manual:t("Handmatig","Manual","Manuell"),legacy:t("Eerdere invoer","Earlier entry","Frühere Eingabe"),exact:"Exact",unknown};
 const physical=u=>el("div","",quantity(u.physical,u.asOf),note(sources[u.source]||unknown));
 const stockLabels=[t("Fysiek","Physical","Physisch"),t("Vrij volgens Exact","Free per Exact","Frei laut Exact"),
  t("Plafond","Ceiling","Obergrenze"),t("Meldgrens","Alert level","Meldegrenze")];
 const languageCheck=t("Taalkoppeling controleren","Check language mapping","Sprachzuordnung prüfen");
 const central=t("Centraal artikel","Central item","Zentraler Artikel");
 const inventoryLabel=t("Voorraadbeheer","Inventory","Bestandsverwaltung");
 const retry=t("Opnieuw laden","Reload","Neu laden");
 const searchLabel=t("Zoek product, merk of SKU","Find product, brand or SKU","Produkt, Marke oder SKU suchen");
 const chooseStock=(p,u)=>button(inventoryLabel,()=>inventory({id:p.id,name:p.name},{id:u.id}));
 let data,busy=false,search="",filter="all",opened=null;
 root.classList.add("hf-web");
 async function load(change=null){
  if(busy||!root.isConnected)return;
  busy=true;
  const wait=note(t("Gegevens controleren…","Checking data…","Daten werden geprüft…"));
  wait.setAttribute("role","status");root.replaceChildren(wait);
  try{
   if(change){
    const res=await request("finalvit-workspace.php",{method:"POST",credentials:"same-origin",
     headers:{"Content-Type":"application/json","X-Holomed-CSRF":data.csrf},body:JSON.stringify(change)});
    if(!res.ok)throw Error(String(res.status));
   }
   const response=await request("finalvit-workspace.php",{credentials:"same-origin",cache:"no-store"});
   if(!response.ok)throw Error(String(response.status));
   data=await response.json();
   if(data.target!=="new.finalvit.com"||!Array.isArray(data.products)||!data.rights.includes("view"))throw Error("scope");
   if(root.isConnected)draw(change);
  }catch(e){
   const text=e.message==="409"?t("Het artikel of de voorraad is gewijzigd. Controleer de nieuwe gegevens.","This item or its stock changed. Review the refreshed data.","Artikel oder Bestand wurde geändert. Daten erneut prüfen."):
    e.message==="403"?t("Toegang geweigerd.","Access denied.","Zugriff verweigert."):
    t("Geen bevestiging ontvangen. Controleer de laatste versie voordat je verdergaat.","No confirmation received. Check the latest version before continuing.","Keine Bestätigung erhalten. Zuerst die aktuelle Version prüfen.");
   const msg=el("div","hc-alert",text);msg.setAttribute("role","alert");
   root.replaceChildren(msg,button(retry,()=>load()));
  }finally{busy=false}
 }
 function stockPanel(products){
  // Match fv_inv_view: compare the effective ceiling, not the Exact observation.
  const signals=[
   ["all",t("Alle artikelen","All items","Alle Artikel"),()=>true],
   ["unknown",t("Fysiek onbekend","Physical unknown","Bestand unbekannt"),u=>!Number.isInteger(u.physical)],
   ["zero",t("Fysiek nul","Zero physical stock","Physischer Bestand 0"),u=>u.physical===0],
   ["low",t("Onder meldgrens","Below alert level","Unter Meldegrenze"),u=>Number.isInteger(u.ceiling)&&Number.isInteger(u.threshold)&&u.ceiling<u.threshold],
   ["capped",t("Plafond lager dan fysiek","Ceiling below physical","Limit unter Bestand"),u=>Number.isInteger(u.physical)&&Number.isInteger(u.ceiling)&&u.ceiling<u.physical],
   ["exact",t("Exact te controleren","Check Exact","Exact prüfen"),u=>!observed(u)],
   ["language",languageCheck,u=>!u.linked]
  ];
  const items=products.flatMap(p=>p.units.map(u=>({p,u,
   text:[p.name,p.brand,p.id,u.name,u.sku,u.id].join(" ").toLowerCase(),
   matches:signals.filter(([,,test])=>test(u)).map(([key])=>key)
  })));
  const input=el("input");input.type="search";input.value=view.query;input.placeholder=searchLabel;input.setAttribute("aria-label",searchLabel);
  const filters=el("div","hf-signals"),list=el("div","hf-list"),result=note("");
  result.setAttribute("role","status");
  for(const [key,label] of signals){
   const b=button(label,()=>{view.signal=key;rows()},"hc-tag");
   b.dataset.signal=key;b.append(el("b"));filters.append(b);
  }
  function rows(){
   const q=view.query.trim().toLowerCase(),found=items.filter(item=>item.text.includes(q));
   for(const b of filters.children){
    b.setAttribute("aria-pressed",String(view.signal===b.dataset.signal));
    b.lastChild.textContent=found.filter(item=>item.matches.includes(b.dataset.signal)).length;
   }
   const visible=found.filter(item=>item.matches.includes(view.signal));
   result.textContent=t("Artikelen","Items","Artikel")+" · "+visible.length+" / "+items.length;
   list.replaceChildren();
   for(const {p,u,matches} of visible){
    const identity=el("div","hf-identity",el("strong","",[p.name,u.name].filter(Boolean).join(" · ")),
     note([u.sku,u.id].filter(Boolean).join(" · ")));
    const warnings=signals.filter(([key])=>["low","capped","language"].includes(key)&&matches.includes(key));
    if(warnings.length)identity.append(note(warnings.map(([,label])=>label).join(" · ")));
    const values=[physical(u),exact(u),num(u.ceiling),u.threshold??"—"];
    const flags=[matches.includes("zero")||matches.includes("unknown"),matches.includes("exact"),matches.includes("capped"),matches.includes("low")];
    list.append(el("div","hf-stock-row",identity,
     ...values.map((v,i)=>el("div",flags[i]?"hf-flag":"",note(stockLabels[i]),v)),
     el("div","hf-actions",button(central,()=>product(p.id,"general")),chooseStock(p,u))));
   }
   if(!visible.length)list.append(el("div","hc-empty",t("Geen passende artikelen.","No matching items.","Keine passenden Artikel.")));
  }
  input.oninput=()=>{view.query=input.value;rows()};rows();
  return el("div","hf-stock",el("div","hc-filters",input,result),filters,
   note(t("De meldgrens geldt voor het FinalVit-plafond. De filters tellen artikelen en kunnen overlappen. Verkoopbare aantallen zijn onbekend.",
    "The alert level applies to the FinalVit ceiling. Filters count items and can overlap. Sellable quantities are unknown.",
    "Die Meldegrenze gilt für die FinalVit-Obergrenze. Filter zählen Artikel und können sich überschneiden. Verkaufbare Mengen sind unbekannt.")),list);
 }
 function editor(p,counter){
  const form=el("form","hf-edit");
  const editable=data.rights.includes("edit")&&!p.problems.includes("inactive");
  const priority=el("input");priority.type="number";priority.min="1";priority.max="9999";priority.required=true;
  priority.value=String(p.position);priority.disabled=!editable;
  const actions=el("div","hf-line",button(central,()=>product(p.id,"general")),
   button(t("Verkoopkanalen","Sales channels","Vertriebskanäle"),()=>product(p.id,"channels")));
  form.append(el("div","hf-row",el("strong","",p.name),actions),
   note(["NL · "+(p.titles.nl||unknown),"EN · "+(p.titles.en||unknown)].join("    /    ")));
  if(p.problems.length)form.append(el("div","hc-alert",p.problems.map(k=>reasons[k]||unknown).join(" · ")));
  const head=[t("Selectie","Include","Auswahl"),t("Artikel of smaak","Item or flavour","Artikel oder Sorte"),
   stockLabels[0],stockLabels[1],"Websites / FinalVit",stockLabels[2],stockLabels[3],""];
  const body=el("tbody"),checks=[];
  for(const u of p.units){
   const check=el("input");check.type="checkbox";check.checked=p.selected.includes(u.id);
   check.value=u.id;check.disabled=!editable;check.setAttribute("aria-label",u.sku||u.id);checks.push(check);
   const item=el("div","",u.name||u.sku||u.id,note([u.name?u.sku:"",u.id].filter(Boolean).join(" · ")));
   if(!u.linked)item.append(note(languageCheck));
   const cells=[check,item,physical(u),exact(u),(u.groupLimit??"—")+" / "+(u.channelLimit??"—"),
    num(u.ceiling),u.threshold??"—",chooseStock(p,u)];
   body.append(el("tr","",...cells.map(c=>el("td","",c))));
  }
  form.append(el("div","hc-scroll",el("table","hc-table",el("thead","",el("tr","",...head.map(c=>el("th","",c)))),body)));
  form.append(note(t("Een plafond begrenst de fysieke voorraad. Reserveringen en verkoopbare aantallen zijn nog onbekend.",
   "A ceiling caps physical stock. Reservations and sellable quantities are still unknown.",
   "Die Obergrenze begrenzt den physischen Bestand. Reservierungen und verkaufbare Mengen sind noch unbekannt.")));
  const base={id:p.id,source:p.source,version:p.version};
  const save=button(t("Concept opslaan","Save draft","Entwurf speichern"),null,"primary");
  save.type="submit";
  const update=()=>{
   const n=checks.filter(c=>c.checked).length;
   save.disabled=!editable||n===0;
   counter.textContent=n+" / "+checks.length+" "+t("gekozen","selected","gewählt");
  };
  update();form.onchange=update;
  form.onsubmit=e=>{
   e.preventDefault();if(!editable||save.disabled)return;
   void load({...base,action:"edit",position:priority.valueAsNumber,units:checks.filter(c=>c.checked).map(c=>c.value)});
  };
  const footer=el("div","hf-row",el("label","hf-line",t("Volgorde","Position","Position"),priority));
  if(["draft","changed"].includes(p.state)&&data.rights.includes("withdraw")){
   const label=t("Concept intrekken","Withdraw draft","Entwurf zurückziehen");
   footer.append(button(label,()=>{if(window.confirm(label+" · "+p.name+"?"))void load({...base,action:"withdraw"})}));
  }
  if(editable)footer.append(save);
  form.append(footer);
  if(p.history.length){
   const history=el("details","",el("summary","",t("Versiegeschiedenis","Version history","Versionsverlauf")));
   for(const v of p.history)history.append(note("v"+v.version+" · "+names[v.state]+" · "+v.at+" UTC"));
   form.append(history);
  }
  return form;
 }
 function draw(change){
  const products=data.products.slice().sort((a,b)=>a.position-b.position||a.name.localeCompare(b.name));
  const all=products.flatMap(p=>p.units);
  const attention=p=>p.problems.length||p.state==="changed"||p.units.some(u=>u.physical===null||!u.linked||u.freeState==="review");
  const title=el("div","hf-row",el("div","",el("h2","",t("Assortiment en voorraad","Catalogue and inventory","Sortiment und Bestand")),
   note("FinalVit · "+data.target)),button(t("Vernieuwen","Refresh","Aktualisieren"),()=>load()));
  const metrics=[
   [products.length,t("Producten","Products","Produkte")],[all.length,t("Artikelen","Items","Artikel")],
   [products.filter(p=>p.state==="draft").length,t("Concepten","Drafts","Entwürfe")],
   [products.filter(attention).length,t("Te controleren","To review","Zu prüfen")]
  ];
  root.replaceChildren(title,el("div","hf-metrics",...metrics.map(([n,s])=>el("div","",el("b","",n),note(s)))),
   note(t("Alleen concepten in Holomed. Er gaat niets naar de webshop.","Drafts in Holomed only. Nothing is sent to the shop.","Nur Entwürfe in Holomed. Keine Übertragung an den Shop.")));
  if(change){
   const msg=el("div","hc-alert",change.action==="edit"?t("Concept opgeslagen.","Draft saved.","Entwurf gespeichert."):t("Concept ingetrokken.","Draft withdrawn.","Entwurf zurückgezogen."));
   msg.setAttribute("role","status");root.append(msg);
  }
  const input=el("input");input.type="search";input.value=search;input.placeholder=searchLabel;input.setAttribute("aria-label",searchLabel);
  const select=el("select");select.setAttribute("aria-label",t("Filter op status","Filter by status","Status filtern"));
  const opts={all:t("Alle producten","All products","Alle Produkte"),review:metrics[3][1],...names};
  for(const [key,name] of Object.entries(opts))select.add(new Option(name,key,false,key===filter));
  const list=el("div","hf-list");
  function rows(){
   list.replaceChildren();
   const q=search.toLowerCase().trim();
   for(const p of products){
    if(filter==="review"?!attention(p):filter!=="all"&&p.state!==filter)continue;
    if(![p.name,p.brand,p.id,...p.units.flatMap(u=>[u.id,u.sku,u.name])].join(" ").toLowerCase().includes(q))continue;
    const counter=el("span","",p.selected.length+" / "+p.units.length+" "+t("gekozen","selected","gewählt"));
    const details=el("details","hf-product"),label=el("summary","",el("span","",el("b","",p.name),note([p.brand,p.id].filter(Boolean).join(" · "))),
     counter,status(p));
    details.append(label);
    details.ontoggle=()=>{
     if(details.open){opened=p.id;if(!details.querySelector("form"))details.append(editor(p,counter))}
     else if(opened===p.id)opened=null;
    };
    list.append(details);if(opened===p.id)details.open=true;
   }
   if(!list.children.length)list.append(el("div","hc-empty",t("Geen passende producten.","No matching products.","Keine passenden Produkte.")));
  }
  input.oninput=()=>{search=input.value;rows()};select.onchange=()=>{filter=select.value;rows()};
  const catalogue=el("div","hf-selection",el("div","hc-filters",input,select),list);
  const selection=button(t("Assortiment","Catalogue","Sortiment"),()=>show(false));
  const check=button(t("Voorraadcontrole","Stock check","Bestandsprüfung"),()=>show(true));
  const panel=el("div","hf-panel");
  function show(stock){
   view.stock=stock;
   selection.setAttribute("aria-pressed",String(!stock));check.setAttribute("aria-pressed",String(stock));
   if(!stock&&!list.children.length)rows();
   panel.replaceChildren(stock?stockPanel(products):catalogue);
  }
  root.append(el("div","hf-line hf-switch",selection,check),panel);show(view.stock);
 }
 void load();
}
window.HolomedFinalVit={render};
})();
