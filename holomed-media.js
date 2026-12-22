/* Central product images and SEO. All changes remain in the Holomed catalogue. */
(function(){
"use strict";
const el=(tag,text,cls)=>{const a=document.createElement(tag);if(text!=null)a.textContent=String(text);if(cls)a.className=cls;return a};
const node=(tag,cls,...children)=>{const a=el(tag,null,cls);a.append(...children.filter(x=>x!=null));return a};
const button=(text,fn,cls="")=>{const b=el("button",text,cls);b.type="button";b.onclick=fn;return b};
const muted=v=>el("div",v,"hc-muted");
const safeURL=u=>typeof u==="string"&&(/^https:\/\/finalvit\.com\/wp-content\/uploads\/[A-Za-z0-9_/%.\-]+\.(?:jpe?g|png|webp|avif|gif)$/i.test(u)||/^media\.php\?product=[a-z0-9%:-]+&asset=u-[a-f0-9]{64}$/.test(u));
const contexts=new Map();
let activeDialog=null;
function labelUnit(u){return [(u.attributes||[]).map(x=>x.option).filter(Boolean).join(" / "),u.sku].filter(Boolean).join(" · ")||u.id}
function option(value,text){const o=el("option",text);o.value=value;return o}
function choose(label,entries,value,fn){const s=el("select");s.setAttribute("aria-label",label);for(const [v,n] of entries)s.append(option(v,n));s.value=value;s.onchange=()=>fn(s.value);return node("label","hm-field",el("span",label),s)}
async function call(c,scope,action=null){
 const query=new URLSearchParams({id:c.detail.product.id,unit:scope.unit,channel:scope.channel,locale:scope.locale});
 const r=await c.request("media.php"+(action?"":"?"+query),action?{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/json","X-HOLOMED-Request":"media-v1"},body:JSON.stringify({id:c.detail.product.id,...scope,...action})}:{cache:"no-store",credentials:"same-origin"});
 let d;try{d=await r.json()}catch{throw Error("media_unavailable")}
 if(!r.ok)throw Error(d.error||"media_unavailable");return d
}
function error(c,err){const t=c.t;return err?.message==="media_conflict"?t("Dit product is intussen gewijzigd. Sluit en open opnieuw.","This product changed. Close and reopen.","Produkt wurde geändert. Erneut öffnen."):err?.message==="media_source_unavailable"?t("Bronmedia niet bereikbaar. Bestaande afbeeldingen blijven bewaard.","Source media not reachable. Existing images are retained.","Quellmedien nicht erreichbar. Bestehende Bilder bleiben erhalten."):err?.message==="invalid_selection"?t("Controleer de gekozen afbeeldingen, velden of bestandsnaam.","Check selected images, fields or filename.","Bilder, Felder oder Dateiname prüfen."):t("Opslaan of ophalen is niet gelukt. Probeer opnieuw.","Unable to save or load. Try again.","Speichern oder Laden fehlgeschlagen.")}
function photo(asset,cls="hm-photo"){const wrap=el("div",null,cls);if(asset&&safeURL(asset.url)){const im=el("img");im.src=asset.url;im.loading="lazy";im.alt=asset.effective_alt||"";im.onerror=()=>{im.remove();wrap.classList.add("hm-photo-missing")};wrap.append(im)}else wrap.classList.add("hm-photo-missing");return wrap}
function assetName(a){return a?.filename||"—"}
function card(c,asset,title,sub){return node("div","hm-image-card",photo(asset),el("strong",title),muted(sub),asset?muted(assetName(asset)):null)}
function origin(c,o){const t=c.t;return ({removed:t("Geen afbeelding gekozen","No image selected","Kein Bild ausgewählt"),imported:t("Uit FinalVit","From FinalVit","Aus FinalVit"),override:t("Eigen keuze Holomed","Holomed override","Holomed-Auswahl"),website:t("∞ Volgt websitebeeld","∞ Follows website image","∞ Folgt Websitebild"),missing:t("Niet beschikbaar","Not available","Nicht verfügbar")})[o]||o}
function warning(c,w){const t=c.t;return ({source_google_unresolved:t("Een geïmporteerde Google-afbeelding is alleen als bijlage-ID bekend. Controleer het bronbeeld voordat je publiceert.","An imported Google image is known only by attachment ID. Check the source before publishing.","Importiertes Google-Bild nur als Anhang-ID bekannt. Vor Veröffentlichung prüfen."),source_gallery_unresolved:t("Een deel van de bron-galerij bestaat uit niet-opgeloste bijlage-ID’s. De bron blijft bewaard.","Some source gallery attachments could not be resolved. Original data is retained.","Einige Galerieanhänge sind nicht aufgelöst. Quelldaten bleiben erhalten."),saved_asset_missing:t("Een opgeslagen bronafbeelding is niet meer aanwezig in de actuele import.","A saved source image is missing from the current import.","Gespeichertes Quellbild fehlt im aktuellen Import."),duplicate_source_language:t("Meerdere bronrecords in dezelfde taal; controleer de afbeeldingen.","Multiple source records in one language; review images.","Mehrere Quelldatensätze je Sprache; Bilder prüfen.")})[w]||w}
function modal(c,title){
 if(activeDialog?.open)return null;
 const d=el("dialog",null,"hm-media-dialog"),head=el("h2",title);head.id="hm-media-title";d.setAttribute("aria-labelledby",head.id);
 let busy=false,dirty=()=>false;
 const close=()=>{if(!busy&&(!dirty()||window.confirm(c.t("Niet-opgeslagen wijzigingen verwerpen?","Discard unsaved changes?","Ungespeicherte Änderungen verwerfen?"))))d.close()};
 const x=button("×",close,"hc-stock-close");x.setAttribute("aria-label",c.t("Sluiten","Close","Schließen"));
 d.append(node("div","hc-stock-heading",head,x));
 const feedback=el("div",null,"hc-stock-feedback");feedback.setAttribute("role","status");
 d.addEventListener("cancel",e=>{e.preventDefault();close()});d.addEventListener("close",()=>{d.remove();if(activeDialog===d)activeDialog=null});
 document.body.append(d);activeDialog=d;d.showModal();
 return {d,feedback,close,dirty:fn=>{dirty=fn},lock:on=>{busy=on;for(const x of d.querySelectorAll("input,button,select,textarea")){if(on){x.dataset.hmDisabled=String(x.disabled);x.disabled=true}else{x.disabled=x.dataset.hmDisabled==="true";delete x.dataset.hmDisabled}}}}
}
function update(c,host,scope){
 if(host.isConnected)void paint(host,c,scope);
}
function defaultFilename(c,file,scope,v){
 const unit=v.units.find(x=>x.id===scope.unit);
 let s=[c.detail.product.name,unit?(unit.attributes||[]).map(x=>x.option).join(" "):"",file.name.replace(/\.[^.]+$/,"")].join(" ").normalize("NFD").replace(/[\u0300-\u036f]/g,"").toLowerCase().replace(/[^a-z0-9]+/g,"-").replace(/^-|-$/g,"").slice(0,120).replace(/-$/,"");
 return (s||"product-afbeelding")+".webp"
}
async function webp(file){
 if(!file||file.size>20*1024*1024||!["image/jpeg","image/png","image/webp"].includes(file.type))throw Error("invalid_selection");
 const image=await createImageBitmap(file);
 try{
  if(image.width<1||image.height<1||image.width*image.height>64000000)throw Error("invalid_selection");
  const scale=Math.min(1,3000/Math.max(image.width,image.height)),canvas=document.createElement("canvas");
  canvas.width=Math.max(1,Math.round(image.width*scale));canvas.height=Math.max(1,Math.round(image.height*scale));
  canvas.getContext("2d").drawImage(image,0,0,canvas.width,canvas.height);
  const blob=await new Promise(resolve=>canvas.toBlob(resolve,"image/webp",0.92));
  if(!blob||blob.type!=="image/webp"||blob.size>4194304)throw Error("invalid_selection");
  return await new Promise((resolve,reject)=>{const f=new FileReader();f.onload=()=>resolve(String(f.result).split(",")[1]);f.onerror=reject;f.readAsDataURL(blob)})
 }finally{image.close()}
}
function upload(c,host,scope,v){
 const t=c.t,m=modal(c,t("Afbeelding toevoegen","Add image","Bild hinzufügen"));if(!m)return;
 const file=el("input");file.type="file";file.accept="image/jpeg,image/png,image/webp";file.setAttribute("aria-label",t("Afbeeldingsbestand","Image file","Bilddatei"));
 const filename=el("input");filename.setAttribute("aria-label",t("SEO-bestandsnaam","SEO filename","SEO-Dateiname"));filename.maxLength=150;filename.placeholder="product-name.webp";
 file.onchange=()=>{filename.value=file.files[0]?defaultFilename(c,file.files[0],scope,v):""};
 const save=button(t("Optimaliseren & opslaan","Optimize & save","Optimieren & speichern"),async()=>{
  if(!file.files[0]){m.feedback.textContent=t("Kies eerst een afbeelding.","Choose an image first.","Zuerst Bild auswählen.");return}
  m.lock(true);try{
   const data=await webp(file.files[0]);const r=await call(c,scope,{action:"upload",filename:filename.value.trim().toLowerCase(),data});
   m.lock(false);m.d.close();update(c,host,scope)
  }catch(err){m.lock(false);m.feedback.textContent=error(c,err)}
 },"primary");
 m.d.append(muted(t("JPEG, PNG en WebP. Nieuwe afbeeldingen worden in je browser geoptimaliseerd naar WebP (max. 3000 px). Het oorspronkelijke WordPress-bestand blijft ongewijzigd. De nieuwe afbeelding is alleen in Holomed beschikbaar.","JPEG, PNG and WebP. New images are optimized to WebP in your browser (max. 3000 px). The original WordPress file remains unchanged. The new image is available only in Holomed.","JPEG, PNG und WebP. Neue Bilder werden im Browser als WebP optimiert (max. 3000 px). WordPress-Original bleibt unverändert. Neues Bild nur in Holomed verfügbar.")),node("div","hm-edit-fields",node("label","hm-field",el("span",t("Bestand","File","Datei")),file),node("label","hm-field",el("span",t("Bestandsnaam","Filename","Dateiname")),filename)),node("div","hc-actions",save),m.feedback)
}
function imagesEditor(c,host,scope,v){
 const t=c.t,m=modal(c,t("Beeldinstellingen aanpassen","Edit image settings","Bildeinstellungen bearbeiten"));if(!m)return;
 const assets=new Map(v.assets.map(a=>[a.id,a])),original=JSON.stringify(v.rule),r={main:v.rule.main,google:v.rule.google,gallery:v.rule.gallery===null?null:[...v.rule.gallery]};
 const assetOptions=v.assets.map(a=>[a.id,assetName(a)]);
 const mainPreview=el("div"),googlePreview=el("div"),gallery=el("div",null,"hm-gallery-edit");
 const main=choose(t("Website-hoofdafbeelding","Website main image","Website-Hauptbild"),[["",t("∞ Bron / overerving","∞ Source / inheritance","∞ Quelle / Vererbung")],...assetOptions],r.main||"",x=>{r.main=x||null;render()});
 const google=choose(t("Google Shopping-afbeelding","Google Shopping image","Google Shopping-Bild"),[["",t("∞ Bron / overerving","∞ Source / inheritance","∞ Quelle / Vererbung")],["website",t("∞ Volg effectief websitebeeld","∞ Follow effective website image","∞ Effektivem Websitebild folgen")],...assetOptions],r.google||"",x=>{r.google=x||null;render()});
 const inherit=el("input");inherit.type="checkbox";inherit.checked=r.gallery===null;
 inherit.onchange=()=>{r.gallery=inherit.checked?null:[...v.effective.gallery];render()};
 const select=el("select");select.setAttribute("aria-label",t("Afbeelding aan galerij toevoegen","Add gallery image","Galeriebild hinzufügen"));select.append(option("",t("Kies afbeelding","Choose image","Bild wählen")),...assetOptions.map(([id,n])=>option(id,n)));
 const add=button(t("Toevoegen","Add","Hinzufügen"),()=>{if(r.gallery!==null&&select.value&&!r.gallery.includes(select.value)&&r.gallery.length<30){r.gallery.push(select.value);select.value="";render()}},"hc-tag");
 function render(){
  mainPreview.replaceChildren(photo(assets.get(r.main||v.effective.main),"hm-edit-preview"));
  googlePreview.replaceChildren(photo(assets.get(r.google==="website"?(r.main||v.effective.main):(r.google||v.effective.google)),"hm-edit-preview"));
  select.disabled=add.disabled=r.gallery===null;
  gallery.replaceChildren();
  const ids=r.gallery===null?v.effective.gallery:r.gallery;
  for(const [i,id] of ids.entries()){
   const up=button("↑",()=>{[r.gallery[i-1],r.gallery[i]]=[r.gallery[i],r.gallery[i-1]];render()}),down=button("↓",()=>{[r.gallery[i+1],r.gallery[i]]=[r.gallery[i],r.gallery[i+1]];render()}),remove=button("×",()=>{r.gallery.splice(i,1);render()});
   up.setAttribute("aria-label",t("Omhoog","Move up","Nach oben"));down.setAttribute("aria-label",t("Omlaag","Move down","Nach unten"));remove.setAttribute("aria-label",t("Verwijderen uit galerij","Remove from gallery","Aus Galerie entfernen"));
   up.disabled=i===0;down.disabled=i===ids.length-1;
   gallery.append(node("div","hm-gallery-row",photo(assets.get(id),"hm-small-photo"),el("span",assetName(assets.get(id))),r.gallery!==null?node("div","hm-order-buttons",up,down,remove):null))
  }
  if(!ids.length)gallery.append(muted(t("Geen extra afbeeldingen","No additional images","Keine Zusatzbilder")))
 }
 m.dirty(()=>JSON.stringify(r)!==original);
 const save=button(t("Beeldinstellingen opslaan","Save image settings","Bildeinstellungen speichern"),async()=>{
  m.lock(true);try{await call(c,scope,{action:"images_save",revision:v.revision,rule:r});m.lock(false);m.d.close();await c.changed?.()}catch(err){m.lock(false);m.feedback.textContent=error(c,err)}
 },"primary");
 m.d.append(muted(t("De keuze geldt alleen voor het geselecteerde product of de variant, het kanaal en de taal. Overerving wordt na opslaan opnieuw berekend. Niets wordt gepubliceerd.","Choices apply only to the selected product or variant, channel and language. Inheritance is recalculated after saving. Nothing is published.","Auswahl gilt nur für Produkt oder Variante, Kanal und Sprache. Vererbung nach Speichern neu berechnet. Keine Veröffentlichung.")),node("div","hm-image-settings",node("div","",mainPreview,main),node("div","",googlePreview,google)),el("h3",t("Extra afbeeldingen / slider","Additional images / gallery","Zusatzbilder / Galerie")),node("label","hm-check",inherit,el("span",t("∞ Volg de overgeërfde galerij","∞ Inherit gallery","∞ Galerie übernehmen"))),gallery,node("div","hm-inline",select,add),node("div","hc-actions",save),m.feedback);render()
}
function altEditor(c,host,scope,v,a){
 const t=c.t,locale=v.alt_locale;
 if(!locale||locale==="und")return;
 const m=modal(c,t("Alt-tekst","Alt text","Alt-Text")+" · "+c.language(locale));if(!m)return;
 const follow=el("input");follow.type="checkbox";follow.checked=a.own_alt===null;
 const input=el("textarea");input.rows=3;input.maxLength=1500;input.setAttribute("aria-label",t("Alt-tekst","Alt text","Alt-Text"));input.value=a.own_alt??a.effective_alt??"";input.disabled=follow.checked;
 follow.onchange=()=>{input.disabled=follow.checked};
 const initial=JSON.stringify([follow.checked,input.value]);m.dirty(()=>JSON.stringify([follow.checked,input.value])!==initial);
 const save=button(t("Alt-tekst opslaan","Save alt text","Alt-Text speichern"),async()=>{
  m.lock(true);try{await call(c,{...scope,locale},{action:"alt_save",asset:a.id,value:follow.checked?null:input.value,revision:v.revision});m.lock(false);m.d.close();update(c,host,scope)}catch(err){m.lock(false);m.feedback.textContent=error(c,err)}
 },"primary");
 m.d.append(photo(a,"hm-edit-preview"),muted(assetName(a)),node("label","hm-check",follow,el("span",t("∞ Volg bestaande tekst voor deze taal","∞ Inherit existing text for this language","∞ Bestehenden Text dieser Sprache übernehmen"))),node("label","hm-field",el("span",t("Alt-tekst","Alt text","Alt-Text")),input),muted(t("Beschrijf het zichtbare product nauwkeurig, zonder gezondheidsclaims of zoekwoordstapeling.","Describe the visible product accurately, without health claims or keyword stuffing.","Sichtbares Produkt genau beschreiben, ohne Gesundheitsversprechen oder Keyword-Stuffing.")),node("div","hc-actions",save),m.feedback)
}
function seoEditor(c,host,scope,v){
 const t=c.t,m=modal(c,t("SEO & Shopping-velden","SEO & Shopping fields","SEO- & Shopping-Felder"));if(!m)return;
 const names={focus_keyword:t("Focuszoekwoord","Focus keyword","Fokus-Keyword"),slug:t("URL-slug (concept)","URL slug (draft)","URL-Slug (Entwurf)"),shopping_title:t("Shopping-titel","Shopping title","Shopping-Titel"),shopping_description:t("Shopping-omschrijving","Shopping description","Shopping-Beschreibung")};
 const fields={},controls=[];
 for(const [k,name] of Object.entries(names)){
  if(scope.unit&&!k.startsWith("shopping_")){fields[k]=null;continue}
  const follow=el("input");follow.type="checkbox";follow.checked=v.seo_rule[k]==null;
  const input=el(k==="shopping_description"?"textarea":"input");if(input.tagName==="TEXTAREA")input.rows=5;input.setAttribute("aria-label",name);input.value=v.seo_rule[k]??v.seo.fields[k]??"";input.disabled=follow.checked;follow.onchange=()=>{input.disabled=follow.checked};
  controls.push({k,follow,input});m.d.append(node("div","hm-seo-input",node("label","hm-field",el("span",name),input),node("label","hm-check",follow,el("span",t("∞ Overnemen","∞ Inherit","∞ Übernehmen")))))
 }
 const snapshot=()=>JSON.stringify(controls.map(x=>[x.follow.checked,x.input.value]));const initial=snapshot();m.dirty(()=>snapshot()!==initial);
 const save=button(t("Opslaan als concept","Save as draft","Als Entwurf speichern"),async()=>{
  for(const x of controls)fields[x.k]=x.follow.checked?null:x.input.value;
  m.lock(true);try{await call(c,{...scope,locale:v.alt_locale},{action:"seo_save",fields,revision:v.revision});m.lock(false);m.d.close();update(c,host,scope)}catch(err){m.lock(false);m.feedback.textContent=error(c,err)}
 },"primary");
 m.d.append(muted(t("Slugs wijzigen geen live URL en maken geen redirects. Controleer taal, feiten en productclaims voor publicatie.","Slugs do not change live URLs or create redirects. Review language, facts and claims before publication.","Slugs ändern keine Live-URL und erzeugen keine Weiterleitungen. Sprache, Fakten und Aussagen vor Veröffentlichung prüfen.")),node("div","hc-actions",save),m.feedback)
}
// Direct manipulation: every visible position is an editor, not just a preview.
const iconPaths={plus:"M12 5v14M5 12h14",trash:"M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 10v7M14 10v7",edit:"M4 20l5-1L20 8l-5-5L4 14zM13 5l5 5",link:"M10 13a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-2 2M14 11a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l2-2",left:"m14 6-6 6 6 6",right:"m10 6 6 6-6 6",image:"M4 4h16v16H4zM4 16l5-5 4 4 3-3 4 4M15 8h.01"};
function glyph(name){
 const ns="http://www.w3.org/2000/svg",s=document.createElementNS(ns,"svg"),p=document.createElementNS(ns,"path");
 s.setAttribute("viewBox","0 0 24 24");s.setAttribute("width","17");s.setAttribute("height","17");s.setAttribute("fill","none");s.setAttribute("stroke","currentColor");s.setAttribute("stroke-width","1.7");s.setAttribute("stroke-linecap","round");s.setAttribute("stroke-linejoin","round");s.setAttribute("aria-hidden","true");p.setAttribute("d",iconPaths[name]);s.append(p);return s
}
function iconButton(name,label,fn,cls=""){const b=button("",fn,"hm-icon-button "+cls);b.append(glyph(name));b.setAttribute("aria-label",label);b.title=label;return b}
function titleFor(c,field,index){return field==="main"?c.t("Hoofdafbeelding","Main image","Hauptbild"):field==="google"?"Google Shopping":index==null?c.t("Foto toevoegen","Add photo","Foto hinzufügen"):c.t("Extra afbeelding","Extra image","Zusatzbild")+" "+(index+1)}
function ruleWith(v,field,index,choice){
 const r={main:v.rule.main??null,google:v.rule.google??null,gallery:v.rule.gallery??null};
 if(field!=="gallery"){r[field]=choice;return r}
 const gallery=[...v.effective.gallery];
 if(index==null){if(!choice||choice===v.effective.main||gallery.includes(choice)||gallery.length>=30)throw Error("duplicate_image");gallery.push(choice)}
 else if(choice===null)gallery.splice(index,1);
 else if(choice!==v.effective.main&&!gallery.includes(choice))gallery[index]=choice;
 else if(choice!==gallery[index])throw Error("duplicate_image");
 r.gallery=gallery;return r
}
async function commitRule(c,host,scope,v,rule,feedback=null){
 if(host.dataset.hmBusy==="true")return false;
 host.dataset.hmBusy="true";
 try{await call(c,scope,{action:"images_save",revision:v.revision,rule});await c.changed?.();return true}
 catch(err){if(feedback)feedback.textContent=error(c,err);else window.alert(error(c,err));return false}
 finally{delete host.dataset.hmBusy}
}
function photoPicker(c,host,scope,v,field,index=null,dropped=null){
 const t=c.t,m=modal(c,titleFor(c,field,index));if(!m)return;
 const assets=new Map(v.assets.map(a=>[a.id,a]));
 const currentId=field==="gallery"?(index==null?null:v.effective.gallery[index]):v.effective[field];
 const current=assets.get(currentId);
 let picked=null,uploadFile=dropped;
 const status=muted(""),library=el("div",null,"hm-picker-library"),preview=el("div",null,"hm-picker-current");
 const file=el("input");file.type="file";file.accept="image/jpeg,image/png,image/webp";file.setAttribute("aria-label",t("Afbeeldingsbestand","Image file","Bilddatei"));
 const filename=el("input");filename.setAttribute("aria-label",t("SEO-bestandsnaam","SEO filename","SEO-Dateiname"));filename.maxLength=150;
 const uploadPanel=node("div","hm-upload-zone",glyph("plus"),el("strong",t("Upload een nieuwe foto","Upload a new photo","Neues Foto hochladen")),muted(t("Sleep hierheen of kies een bestand","Drop here or choose a file","Hier ablegen oder Datei wählen")),file,node("label","hm-field",el("span",t("Bestandsnaam (WebP)","Filename (WebP)","Dateiname (WebP)")),filename));
 function useFile(f){uploadFile=f||null;picked=null;filename.value=f?defaultFilename(c,f,scope,v):"";status.textContent=f?f.name:"";drawLibrary();drawPreview()}
 file.onchange=()=>useFile(file.files[0]);
 uploadPanel.ondragover=e=>{e.preventDefault();uploadPanel.classList.add("hm-drop-active")};uploadPanel.ondragleave=()=>uploadPanel.classList.remove("hm-drop-active");
 uploadPanel.ondrop=e=>{e.preventDefault();uploadPanel.classList.remove("hm-drop-active");useFile(e.dataTransfer?.files?.[0])};
 function drawPreview(){preview.replaceChildren(photo(assets.get(picked)||current,"hm-picker-preview"),node("div","",el("strong",picked?assetName(assets.get(picked)):current?assetName(current):t("Nog geen afbeelding","No image yet","Noch kein Bild")),muted(picked?t("Nieuwe keuze","New selection","Neue Auswahl"):t("Huidige positie","Current position","Aktuelle Position"))))}
 function drawLibrary(){library.replaceChildren();for(const a of v.assets){
  const disabled=field==="gallery"&&(a.id===v.effective.main||v.effective.gallery.includes(a.id)&&a.id!==currentId);
  const b=button("",()=>{picked=a.id;uploadFile=null;file.value="";filename.value="";status.textContent=assetName(a);drawLibrary();drawPreview()},"hm-picker-choice");
  b.disabled=disabled;b.setAttribute("aria-label",t("Selecteer","Select","Auswählen")+" "+assetName(a));b.setAttribute("aria-pressed",String(picked===a.id));b.title=assetName(a);b.append(photo(a),el("span",assetName(a)));library.append(b)
 }}
 async function saveChoice(choice){
  try{
   const rule=ruleWith(v,field,index,choice);
   m.lock(true);
   const ok=await commitRule(c,host,scope,v,rule,m.feedback);
   m.lock(false);if(ok)m.d.close()
  }catch(err){m.lock(false);m.feedback.textContent=err.message==="duplicate_image"?t("Deze foto staat al in de galerij of is hoofdafbeelding.","This photo is already in the gallery or is the main image.","Dieses Foto ist bereits in Galerie oder Hauptbild."):error(c,err)}
 }
 const save=button(t("Afbeelding gebruiken","Use image","Bild verwenden"),async()=>{
  if(!picked&&!uploadFile){m.feedback.textContent=t("Kies een bestaande foto of upload een nieuwe.","Choose an existing photo or upload a new one.","Bestehendes Foto wählen oder neues hochladen.");return}
  if(uploadFile){m.lock(true);try{const data=await webp(uploadFile);const r=await call(c,scope,{action:"upload",filename:filename.value.trim().toLowerCase(),data});picked=r.asset.id;uploadFile=null;m.lock(false)}catch(err){m.lock(false);m.feedback.textContent=error(c,err);return}}
  await saveChoice(picked)
 },"primary");
 const actions=node("div","hm-picker-actions");
 if(current&&v.alt_locale!=="und")actions.append(button(t("Alt-tekst aanpassen","Edit alt text","Alt-Text bearbeiten"),()=>{if((picked||uploadFile)&&!window.confirm(t("Fotokeuze verwerpen?","Discard photo selection?","Fotoauswahl verwerfen?")))return;m.d.addEventListener("close",()=>altEditor(c,host,{...scope,unit:""},v,current),{once:true});m.d.close()},"hc-tag"));
 if(field==="main"&&scope.unit)actions.append(button(t("∞ Volg hoofdproduct","∞ Follow parent product","∞ Hauptprodukt übernehmen"),()=>saveChoice("product"),"hc-tag"));
 if(field==="google")actions.append(button(t("∞ Volg websitebeeld","∞ Follow website image","∞ Websitebild übernehmen"),()=>saveChoice("website"),"hc-tag"));
 if(field==="main"||field==="google")actions.append(button(t("Bronkeuze herstellen","Restore source choice","Quellauswahl wiederherstellen"),()=>saveChoice(null),"hc-tag"));
 if(currentId&&!(field==="google"&&v.effective.google_origin==="website")){
  const remove=iconButton("trash",t("Uit positie verwijderen","Remove from position","Aus Position entfernen"),()=>{if(window.confirm(t("Afbeelding uit deze positie verwijderen? Het bronbestand blijft bewaard.","Remove this assignment? The source file is retained.","Bild aus Position entfernen? Quelldatei bleibt erhalten.")))void saveChoice(field==="main"?(scope.unit?"product":"none"):field==="google"?"website":null)},"hm-remove");
  remove.append(el("span",t("Verwijderen","Remove","Entfernen")));actions.append(remove)
 }
 m.d.append(preview,actions,uploadPanel,status,el("h3",t("Kies uit bestaande foto's","Choose from existing photos","Vorhandene Fotos auswählen")),library,node("div","hc-actions",save),m.feedback);m.dirty(()=>!!picked||!!uploadFile);drawLibrary();drawPreview();if(dropped)useFile(dropped)
}
function mediaTile(c,host,scope,v,field,index,edit,assets){
 const t=c.t,adding=field==="gallery"&&index===null,id=field==="gallery"?(adding?null:v.effective.gallery[index]):v.effective[field],asset=assets.get(id),title=titleFor(c,field,index);
 const tile=node("div","hm-tile"+(field==="main"?" hm-main-tile":field==="google"?" hm-google-tile":"")+(asset?"":" hm-empty-tile"));
 const aria=asset?t("Wijzig","Change","Ändern")+" "+title:t("Voeg toe","Add","Hinzufügen")+" "+title;
 const picture=edit?button("",()=>photoPicker(c,host,scope,v,field,index),"hm-tile-photo"):el("div",null,"hm-tile-photo");
 picture.setAttribute("aria-label",aria);picture.title=aria;
 if(asset)picture.append(photo(asset));else picture.append(glyph("plus"),el("span",adding?t("Foto toevoegen","Add photo","Foto hinzufügen"):t("Kies foto","Choose photo","Foto wählen")));
 tile.append(picture);
 if(field==="google"&&v.effective.google_origin==="website")tile.append(node("span","hm-linked-tag",glyph("link"),"∞"));
 if(field==="gallery"&&!adding&&asset)tile.append(el("span",String(index+1),"hm-tile-number"));
 if(edit&&asset){
  const controls=node("div","hm-tile-tools",iconButton("edit",aria,()=>photoPicker(c,host,scope,v,field,index)));
  if(!(field==="google"&&v.effective.google_origin==="website"))controls.append(iconButton("trash",t("Verwijder","Remove","Entfernen")+" "+title,()=>{
    if(!window.confirm(t("Afbeelding uit deze positie verwijderen? Het bestand blijft bewaard.","Remove image from this position? The file is retained.","Bild aus Position entfernen? Datei bleibt erhalten.")))return;
    void commitRule(c,host,scope,v,ruleWith(v,field,index,field==="main"?(scope.unit?"product":"none"):field==="google"?"website":null))
  },"hm-remove"));
  if(field==="gallery"&&!adding){
   const move=delta=>{const g=[...v.effective.gallery],j=index+delta;if(j<0||j>=g.length)return;[g[index],g[j]]=[g[j],g[index]];void commitRule(c,host,scope,v,{...v.rule,gallery:g})};
   const left=iconButton("left",t("Foto naar links","Move photo left","Foto nach links"),()=>move(-1)),right=iconButton("right",t("Foto naar rechts","Move photo right","Foto nach rechts"),()=>move(1));left.disabled=index===0;right.disabled=index===v.effective.gallery.length-1;controls.append(left,right);
   picture.draggable=true;picture.ondragstart=e=>{e.dataTransfer.setData("text/plain",scope.unit+"|"+index);e.dataTransfer.effectAllowed="move"};
  }
  tile.append(controls)
 }
 if(edit){
  tile.ondragover=e=>{e.preventDefault();tile.classList.add("hm-drop-active")};tile.ondragleave=()=>tile.classList.remove("hm-drop-active");
  tile.ondrop=e=>{
   e.preventDefault();tile.classList.remove("hm-drop-active");
   if(e.dataTransfer?.files?.length){photoPicker(c,host,scope,v,field,index,e.dataTransfer.files[0]);return}
   if(field!=="gallery"||adding)return;
   const data=e.dataTransfer?.getData("text/plain")||"",match=data.match(/^(.*)\|(\d+)$/);
   if(!match||match[1]!==scope.unit)return;const from=Number(match[2]),g=[...v.effective.gallery];if(from<0||from>=g.length||from===index)return;
   g.splice(index,0,g.splice(from,1)[0]);void commitRule(c,host,scope,v,{...v.rule,gallery:g})
  }
 }
 return tile
}
function visualRow(c,host,scope,v,title,edit,assets){
 const t=c.t,main=node("div","hm-main-column",el("span",t("Hoofdafbeelding","Main image","Hauptbild"),"hm-column-label"),mediaTile(c,host,scope,v,"main",null,edit,assets));
 const gallery=node("div","hm-gallery-column",node("div","hm-gallery-label",el("span",t("Extra afbeeldingen / slider","Extra images / gallery","Zusatzbilder / Galerie"),"hm-column-label"),edit&&v.rule.gallery!==null?button(t("∞ Herstel galerij","∞ Restore gallery","∞ Galerie wiederherstellen"),()=>void commitRule(c,host,scope,v,{...v.rule,gallery:null}),"hc-tag"):null));
 const grid=el("div",null,"hm-photo-grid");
 v.effective.gallery.forEach((_,i)=>grid.append(mediaTile(c,host,scope,v,"gallery",i,edit,assets)));
 if(edit&&v.effective.gallery.length<30){const count=Math.max(1,6-v.effective.gallery.length);for(let i=0;i<count;i++)grid.append(mediaTile(c,host,scope,v,"gallery",null,edit,assets))}
 if(!edit&&!v.effective.gallery.length)grid.append(muted(t("Geen extra foto's","No additional photos","Keine Zusatzfotos")));
 gallery.append(grid);
 const google=node("div","hm-google-column",el("span","Google Shopping","hm-column-label"),mediaTile(c,host,scope,v,"google",null,edit,assets),muted(v.effective.google_origin==="website"?t("∞ Volgt website","∞ Follows website","∞ Folgt Website"):t("Eigen Google-beeld","Own Google image","Eigenes Google-Bild")));
 return node("section","hm-visual-row"+(scope.unit?" hm-variant-row":""),node("div","hm-visual-title",el("strong",title),scope.unit?muted(t("Variant","Variant","Variante")):null),node("div","hm-visual-layout",main,gallery,google))
}
function showImages(host,c,scope,v,edit){
 const t=c.t,assets=new Map(v.assets.map(a=>[a.id,a])),a=v.effective;
 host.append(node("div","hm-section-heading",node("div","",el("h2",t("Productafbeeldingen","Product images","Produktbilder")),muted(t("Klik op een foto om te wijzigen of sleep een bestand naar een vak.","Click a photo to edit, or drop a file on a tile.","Foto anklicken oder Datei auf ein Feld ziehen.")))));
 host.append(visualRow(c,host,scope,v,t("Product algemeen","Product general","Produkt allgemein"),edit,assets));
 if(v.variant_views?.length){
  host.append(node("div","hm-section-heading",el("h2",t("Variantafbeeldingen","Variant images","Variantenbilder")),muted(v.variant_views.length+" "+t("varianten","variants","Varianten"))));
  for(const item of v.variant_views){
   const unit=v.units.find(x=>x.id===item.unit);
   host.append(visualRow(c,host,{...scope,unit:item.unit},{...v,effective:item.effective,rule:item.rule},unit?labelUnit(unit):item.unit,edit,assets))
  }
 }
 const warnings=[...new Set([...(a.warnings||[]),...(v.variant_views||[]).flatMap(x=>x.effective.warnings||[])])];
 if(warnings.length){
  const alert=node("details","hm-source-note",el("summary",t("Bronafbeeldingen controleren","Review source images","Quellbilder prüfen")));
  alert.append(...warnings.map(x=>muted(warning(c,x))));
  if(edit&&warnings.some(x=>["source_gallery_unresolved","source_google_unresolved"].includes(x))){
   const feedback=muted("");const refresh=button(t("Bronafbeeldingen ophalen","Fetch source images","Quellbilder abrufen"),async()=>{
    refresh.disabled=true;feedback.textContent=t("Brongegevens ophalen…","Fetching source data…","Quelldaten abrufen…");
    try{const r=await call(c,scope,{action:"refresh_source"});if(!r.source.resolved)feedback.textContent=t("Geen extra bronafbeeldingen gevonden.","No additional source images found.","Keine weiteren Quellbilder gefunden.");else update(c,host,scope)}
    catch(err){feedback.textContent=error(c,err)}finally{refresh.disabled=false}
   },"hc-tag");alert.append(refresh,feedback)
  }
  host.append(alert)
 }
 const library=node("details","hm-source-note",el("summary",t("Mediabibliotheek & alt-teksten","Media library & alt text","Medienbibliothek & Alt-Texte")+" · "+v.assets.length));
 const grid=el("div",null,"hm-library");
 for(const image of v.assets)grid.append(node("div","hm-library-card",photo(image),el("strong",assetName(image)),el("span",image.effective_alt||t("Geen alt-tekst","No alt text","Kein Alt-Text"),"hm-alt"),edit&&v.alt_locale!=="und"?button(t("Alt-tekst aanpassen","Edit alt text","Alt-Text bearbeiten"),()=>altEditor(c,host,scope,v,image),"hc-tag"):null));
 library.append(muted(c.language(v.alt_locale)),edit?button(t("Losse afbeelding toevoegen","Add library image","Bibliotheksbild hinzufügen"),()=>upload(c,host,scope,v),"hc-tag"):null,grid);host.append(library);
 host.append(muted(t("Verwijderen haalt alleen de fotokeuze weg. Bronbestanden blijven bewaard; niets wordt gepubliceerd.","Removing only changes the photo assignment. Source files are retained; nothing is published.","Entfernen ändert nur die Bildzuordnung. Quelldateien bleiben erhalten; keine Veröffentlichung.")))
}

function showSeo(host,c,scope,v,edit){
 const t=c.t,s=v.seo,channel=v.channels.find(x=>x.id===scope.channel),domain=channel?.domain;
 host.append(node("div","hm-section-heading",node("div","",el("h2",t("SEO & Google Shopping","SEO & Google Shopping","SEO & Google Shopping")),muted(t("Concepten per taal en verkoopkanaal","Drafts by language and sales channel","Entwürfe je Sprache und Vertriebskanal")))));
 const preview=node("div","hm-seo-preview",muted(t("Zoekresultaatvoorbeeld · geen live Google-resultaat","Search preview · not a live Google result","Suchvorschau · kein Live-Google-Ergebnis")),muted([domain||t("Centrale metadata","Central metadata","Zentrale Metadaten"),s.fields.slug].filter(Boolean).join(" › ")),el("strong",s.meta.seo_title||t("SEO-titel ontbreekt","SEO title missing","SEO-Titel fehlt")),el("div",s.meta.seo_description||t("Metaomschrijving ontbreekt","Meta description missing","Meta-Beschreibung fehlt")));
 const titleRow=node("div","hm-section-heading",el("h3",t("SEO-titel & metaomschrijving","SEO title & meta description","SEO-Titel & Meta-Beschreibung")),edit&&!s.needs_central&&v.alt_locale!=="und"?button(t("SEO-tekst aanpassen","Edit SEO text","SEO-Text bearbeiten"),()=>c.editMeta(v.alt_locale,scope.channel),"hc-tag"):null);
 host.append(preview,titleRow,muted(t("De titel en metaomschrijving komen uit hetzelfde centrale tekstbeheer. AI-voorstellen zijn daar beschikbaar na configuratie.","Title and meta description use the same central text editor. AI suggestions are available there after configuration.","Titel und Meta-Beschreibung verwenden denselben zentralen Texteditor. KI-Vorschläge nach Konfiguration verfügbar.")));
 if(s.stale||s.needs_central)host.append(el("div",t("Controleer eerst de centrale taalversie.","Review the central language version first.","Zentrale Sprachversion zuerst prüfen."),"hc-alert hc-warning"));
 const fields=node("div","hm-seo-fields",...Object.entries({focus_keyword:t("Focuszoekwoord","Focus keyword","Fokus-Keyword"),slug:t("URL-slug","URL slug","URL-Slug"),shopping_title:t("Google Shopping-titel","Google Shopping title","Google Shopping-Titel"),shopping_description:t("Google Shopping-omschrijving","Google Shopping description","Google Shopping-Beschreibung")}).map(([k,name])=>node("div","hc-field",el("strong",name),el("div",s.fields[k]||"—","hc-value"),muted(v.seo_rule[k]!=null?t("Eigen concept","Own draft","Eigener Entwurf"):t("∞ Bron / overgenomen","∞ Source / inherited","∞ Quelle / übernommen")))));
 host.append(node("div","hm-section-heading",el("h3",t("Aanvullende SEO & Shopping","Additional SEO & Shopping","Weitere SEO- & Shopping-Felder")),edit&&v.alt_locale!=="und"?button(t("Velden aanpassen","Edit fields","Felder bearbeiten"),()=>seoEditor(c,host,scope,v),"hc-tag"):null),fields);
 const google=v.assets.find(x=>x.id===v.effective.google);host.append(node("div","hm-shopping-image",photo(google,"hm-small-photo"),node("div","",el("strong",t("Effectieve Shopping-afbeelding","Effective Shopping image","Effektives Shopping-Bild")),muted(origin(c,v.effective.google_origin)),muted(assetName(google)))));
 host.append(muted(t("Google-feedvelden, alt-teksten en URL-slugs worden per taal voorbereid. Automatische vertaalopdrachten en live publicatie zijn nog niet ingeschakeld.","Feed fields, alt texts and URL slugs are prepared per language. Automatic translation jobs and live publication are not enabled.","Feed-Felder, Alt-Texte und URL-Slugs werden je Sprache vorbereitet. Automatische Übersetzung und Live-Veröffentlichung noch nicht aktiv.")))
}
async function paint(host,c,scope){
 const seq=Symbol();host.hmSeq=seq;host.replaceChildren(muted(c.t("Productinformatie laden…","Loading product information…","Produktdaten laden…")));
 try{
  const {view:v,can_edit}=await call(c,scope);if(!host.isConnected||host.hmSeq!==seq)return;
  host.replaceChildren();
  const t=c.t,edit=can_edit&&c.canEdit;
  const channel=v.channels.find(x=>x.id===scope.channel),languages=(channel?.locales?.length?channel.locales:v.locales).filter(x=>x!=="und");
  const store=()=>{contexts.set(c.detail.product.id+"|"+c.kind,{...scope});void paint(host,c,scope)};
  const variant=choose(t("Product / variant","Product / variant","Produkt / Variante"),[["",t("Product algemeen","Product general","Produkt allgemein")],...v.units.filter(u=>(u.attributes||[]).length||v.product.unit_count>1).map(u=>[u.id,labelUnit(u)])],scope.unit,x=>{scope.unit=x;store()});
  const channels=choose(t("Kanaal","Channel","Kanal"),[["",t("Centraal · alle kanalen","Central · all channels","Zentral · alle Kanäle")],...v.channels.map(x=>[x.id,x.name])],scope.channel,x=>{scope.channel=x;const ch=v.channels.find(y=>y.id===x);if(ch?.locales?.length&&scope.locale&&!ch.locales.includes(scope.locale))scope.locale=ch.locales[0];store()});
  const locales=choose(t("Taal","Language","Sprache"),[...(c.kind==="images"?[["",t("Alle talen · gedeeld beeld","All languages · shared image","Alle Sprachen · gemeinsames Bild")]]:[]),...languages.map(l=>[l,c.language(l)])],scope.locale,x=>{scope.locale=x;store()});
  host.append(node("div","hm-context"+(c.kind==="images"?" hm-context-images":""),c.kind==="images"?null:variant,channels,locales));
  if(c.kind==="images"){
   showImages(host,c,scope,v,edit);
   const id=c.detail.product.id;
   if(edit&&v.unresolved_attachment_count>0&&!sourceAttempted.has(id)){sourceAttempted.add(id);void call(c,scope,{action:"refresh_source"}).then(r=>{if(r.source.resolved&&host.isConnected&&host.hmSeq===seq&&!activeDialog?.open)void paint(host,c,scope)}).catch(()=>{})}
  }else showSeo(host,c,scope,v,edit)
 }catch(err){if(host.isConnected&&host.hmSeq===seq)host.replaceChildren(el("div",error(c,err),"hc-alert"),button(c.t("Opnieuw proberen","Retry","Erneut versuchen"),()=>void paint(host,c,scope)))}
}
function render(body,c){
 const key=c.detail.product.id+"|"+c.kind,source=c.detail.product.source_locale;
 const scope={...(contexts.get(key)||{unit:"",channel:"",locale:c.kind==="images"?"":source==="und"?"en":source})};
 if(c.kind==="images"||scope.unit&&!c.detail.units.some(u=>u.id===scope.unit))scope.unit="";
 if(scope.channel&&!c.detail.channels.includes(scope.channel))scope.channel="";
 const host=el("section",null,"hm-media");body.append(host);void paint(host,c,scope)
}
window.HolomedMedia={render};
})();
