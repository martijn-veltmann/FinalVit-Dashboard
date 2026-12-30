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
function render(root,{t,request,product,inventory}){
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
 const sources={manual:t("Handmatig","Manual","Manuell"),legacy:t("Eerdere invoer","Earlier entry","Frühere Eingabe"),exact:"Exact",unknown};
 const central=t("Centraal artikel","Central item","Zentraler Artikel");
 const inventoryLabel=t("Voorraadbeheer","Inventory","Bestandsverwaltung");
 const retry=t("Opnieuw laden","Reload","Neu laden");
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
   t("Fysiek","Physical","Physisch"),t("Vrij volgens Exact","Free per Exact","Frei laut Exact"),
   t("Websites / FinalVit","Websites / FinalVit","Websites / FinalVit"),t("Plafond","Ceiling","Obergrenze"),
   t("Meldgrens","Alert level","Meldegrenze"),""];
  const body=el("tbody"),checks=[];
  for(const u of p.units){
   const check=el("input");check.type="checkbox";check.checked=p.selected.includes(u.id);
   check.value=u.id;check.disabled=!editable;check.setAttribute("aria-label",u.sku||u.id);checks.push(check);
   const item=el("div","",u.name||u.sku||u.id,note([u.name?u.sku:"",u.id].filter(Boolean).join(" · ")));
   if(!u.linked)item.append(note(t("Taalkoppeling controleren","Check language mapping","Sprachzuordnung prüfen")));
   const cells=[check,item,el("div","",quantity(u.physical,u.asOf),note(sources[u.source]||unknown)),
    u.freeState==="review"?t("Controle nodig","Review needed","Prüfung nötig"):quantity(u.free,u.freeAsOf),
    (u.groupLimit??"—")+" / "+(u.channelLimit??"—"),num(u.ceiling),u.threshold??"—",
    button(inventoryLabel,()=>inventory({id:p.id,name:p.name},{id:u.id}))];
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
  const input=el("input");input.type="search";input.value=search;input.placeholder=t("Zoek product, merk of SKU","Find product, brand or SKU","Produkt, Marke oder SKU suchen");input.setAttribute("aria-label",input.placeholder);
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
  root.append(el("div","hc-filters",input,select),list);rows();
 }
 void load();
}
window.HolomedFinalVit={render};
})();
