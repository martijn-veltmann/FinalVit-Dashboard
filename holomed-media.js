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
function origin(c,o){const t=c.t;return ({imported:t("Uit FinalVit","From FinalVit","Aus FinalVit"),override:t("Eigen keuze Holomed","Holomed override","Holomed-Auswahl"),website:t("∞ Volgt websitebeeld","∞ Follows website image","∞ Folgt Websitebild"),missing:t("Niet beschikbaar","Not available","Nicht verfügbar")})[o]||o}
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
function showImages(host,c,scope,v,edit){
 const t=c.t,assets=new Map(v.assets.map(a=>[a.id,a])),a=v.effective;
 host.append(node("div","hm-section-heading",node("div","",el("h2",t("Productbeelden","Product images","Produktbilder")),muted(t("Effectieve beeldkeuze in deze context","Effective image selection in this context","Effektive Bildauswahl in diesem Kontext"))),edit?node("div","hm-inline",button(t("Beeldinstellingen aanpassen","Edit image settings","Bildeinstellungen bearbeiten"),()=>imagesEditor(c,host,scope,v),"hc-tag"),button(t("Afbeelding toevoegen","Add image","Bild hinzufügen"),()=>upload(c,host,scope,v),"primary")):null));
 host.append(node("div","hm-featured",card(c,assets.get(a.main),t("Website-hoofdafbeelding","Website main image","Website-Hauptbild"),origin(c,a.main_origin)),card(c,assets.get(a.google),"Google Shopping",origin(c,a.google_origin))));
 const gallery=el("div",null,"hm-gallery-grid");
 for(const [i,id] of a.gallery.entries()){const image=assets.get(id);gallery.append(node("div","hm-gallery-card",photo(image),muted((i+1)+" · "+assetName(image))))}
 host.append(el("h3",t("Extra afbeeldingen / productslider","Additional images / product gallery","Zusatzbilder / Produktgalerie")),a.gallery.length?gallery:muted(t("Geen extra afbeeldingen in deze context.","No extra images in this context.","Keine Zusatzbilder in diesem Kontext.")));
 if(a.warnings?.length){
  const alert=node("div","hc-alert hc-warning",...a.warnings.map(x=>el("div",warning(c,x))));
  if(edit&&a.warnings.some(x=>["source_gallery_unresolved","source_google_unresolved"].includes(x))){
   const feedback=muted("");const refresh=button(t("Bronafbeeldingen ophalen","Fetch source images","Quellbilder abrufen"),async()=>{
    refresh.disabled=true;feedback.textContent=t("Brongegevens ophalen…","Fetching source data…","Quelldaten abrufen…");
    try{const r=await call(c,scope,{action:"refresh_source"});if(r.source.resolved===0)feedback.textContent=t("Geen extra bronafbeeldingen gevonden.","No additional source images found.","Keine weiteren Quellbilder gefunden.");else update(c,host,scope)}
    catch(err){feedback.textContent=error(c,err)}finally{refresh.disabled=false}
   },"hc-tag");alert.append(refresh,feedback)
  }host.append(alert)
 }
 host.append(node("div","hm-section-heading",node("div","",el("h3",t("Beschikbare afbeeldingen","Available images","Verfügbare Bilder")),muted(t("Alt-teksten · ","Alt texts · ","Alt-Texte · ")+c.language(v.alt_locale)))));
 const library=el("div",null,"hm-library");
 for(const image of v.assets){
  library.append(node("div","hm-library-card",photo(image),el("strong",assetName(image)),muted(image.source==="holomed"?t("Holomed · WebP","Holomed · WebP","Holomed · WebP"):"FinalVit · "+t("bron","source","Quelle")),el("span",image.effective_alt||t("Geen alt-tekst","No alt text","Kein Alt-Text"),"hm-alt"),edit&&v.alt_locale!=="und"?button(t("Alt-tekst aanpassen","Edit alt text","Alt-Text bearbeiten"),()=>altEditor(c,host,scope,v,image),"hc-tag"):null))
 }
 host.append(v.assets.length?library:muted(t("Nog geen beschikbare afbeeldingen.","No available images yet.","Noch keine verfügbaren Bilder.")),muted(t("Bestaande bronbeelden worden nog niet automatisch gekopieerd of geconverteerd. Nieuwe uploads worden als WebP opgeslagen. Niets wordt gepubliceerd.","Existing source images are not automatically copied or converted yet. New uploads are stored as WebP. Nothing is published.","Quellbilder werden noch nicht automatisch kopiert oder konvertiert. Neue Uploads als WebP. Keine Veröffentlichung.")))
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
  host.append(node("div","hm-context",variant,channels,locales));
  if(c.kind==="images")showImages(host,c,scope,v,edit);else showSeo(host,c,scope,v,edit)
 }catch(err){if(host.isConnected&&host.hmSeq===seq)host.replaceChildren(el("div",error(c,err),"hc-alert"),button(c.t("Opnieuw proberen","Retry","Erneut versuchen"),()=>void paint(host,c,scope)))}
}
function render(body,c){
 const key=c.detail.product.id+"|"+c.kind,source=c.detail.product.source_locale;
 const scope={...(contexts.get(key)||{unit:"",channel:"",locale:c.kind==="images"?"":source==="und"?"en":source})};
 if(scope.unit&&!c.detail.units.some(u=>u.id===scope.unit))scope.unit="";
 if(scope.channel&&!c.detail.channels.includes(scope.channel))scope.channel="";
 const host=el("section",null,"hm-media");body.append(host);void paint(host,c,scope)
}
window.HolomedMedia={render};
})();
