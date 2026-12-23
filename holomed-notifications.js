(() => {
"use strict";
let config=null,state=null,busy=false,failed=false,mode="inbox",draft=[],status="",dialog=null,body=null,heading=null,tabs=null,close=null,trigger=null,badge=null;
const defs={
 low_stock:["Voorraad onder minimum","Stock below minimum","Bestand unter Minimum"],
 exact_import:["Exact-import voltooid","Exact import completed","Exact-Import abgeschlossen"],
 exact_due:["Wekelijkse voorraadimport nodig","Weekly stock import due","Wöchentlicher Bestandsimport fällig"]
};
const descriptions={
 low_stock:["Gebaseerd op de bestaande minimumvoorraden in Assortiment.","Based on your existing catalogue stock thresholds.","Auf Basis der vorhandenen Mindestbestände im Sortiment."],
 exact_import:["Wanneer iemand daadwerkelijk voorraad uit Exact heeft opgeslagen.","When someone has actually saved stock from Exact.","Wenn jemand tatsächlich Exact-Bestand gespeichert hat."],
 exact_due:["Wanneer de laatste voorraadpeildatum ouder is dan zeven dagen, of nog ontbreekt.","When the last stock snapshot is older than seven days or missing.","Wenn der letzte Bestandsstichtag älter als sieben Tage ist oder fehlt."]
};
const t=(a,b,c)=>config?config.t(a,b,c):a;
const label=(key,translate=t)=>defs[key]?translate(...defs[key]):key;
const e=(tag,text=null,cls="")=>{const x=document.createElement(tag);if(text!==null)x.textContent=text;if(cls)x.className=cls;return x};
const button=(text,fn,cls="")=>{const x=e("button",text,cls);x.type="button";x.onclick=fn;return x};
const n=(tag,cls,...children)=>{const x=e(tag,null,cls);for(const child of children)if(child)x.append(child);return x};
function stamp(v){if(!v)return "—";const d=new Date(v.replace(" ","T")+"Z");return Number.isNaN(d.valueOf())?"—":d.toLocaleString(config?.language?.()||"nl",{dateStyle:"medium",timeStyle:"short"})}
function updateBadge(){
 if(!trigger)return;
 const unavailable=failed||state?.available===false,count=state?.available?state.unread:0;
 badge.hidden=!count&&!unavailable;badge.textContent=unavailable?"!":count>99?"99+":String(count||0);
 const name=t("Notificaties","Notifications","Benachrichtigungen")+(unavailable?" · "+t("Tijdelijk niet beschikbaar","Temporarily unavailable","Vorübergehend nicht verfügbar"):count?" · "+count+" "+t("ongelezen","unread","ungelesen"):"");
 trigger.setAttribute("aria-label",name);trigger.title=name;
}
function show(modeNext){mode=modeNext;if(mode==="settings")draft=[...(state?.types||[])];status="";draw()}
async function request(action,fields={}){
 if(busy)return false;busy=true;if(dialog?.open)draw();
 try{
  const r=await config.fetch("notifications.php",{method:"POST",cache:"no-store",credentials:"same-origin",headers:{"Content-Type":"application/json","X-Holomed-Request":"notifications-v1"},body:JSON.stringify({action,...fields})});
  if(!r.ok)throw Error("notification_unavailable");
  const next=await r.json();if(!Array.isArray(next.types)||!Array.isArray(next.items)||!Number.isInteger(next.unread))throw Error("notification_unavailable");
  state=next;failed=false;status="";
  if(action==="save"){mode="inbox";status=t("Jouw voorkeuren zijn opgeslagen.","Your preferences have been saved.","Deine Einstellungen wurden gespeichert.")}
  return true;
 }catch(err){failed=true;status=t("Meldingen tijdelijk niet beschikbaar. Probeer opnieuw.","Notifications temporarily unavailable. Try again.","Benachrichtigungen vorübergehend nicht verfügbar. Erneut versuchen.");return false}
 finally{busy=false;updateBadge();if(dialog?.open)draw()}
}
function details(r){
 if(r.type==="low_stock")return r.count+" "+t("artikelen onder de ingestelde minimumvoorraad.","items below the configured stock threshold.","Artikel unter dem eingestellten Mindestbestand.")+(r.names?.length?" "+r.names.join("; ")+(r.count>r.names.length?" …":""):"");
 if(r.type==="exact_due")return r.as_of?t("Laatste peildatum: ","Last snapshot: ","Letzter Stichtag: ")+stamp(r.as_of):t("Er is nog geen Exact-voorraad geïmporteerd.","No Exact stock has been imported yet.","Noch kein Exact-Bestand importiert.");
 if(r.type==="exact_import")return r.count+" "+t("artikelen bijgewerkt","items updated","Artikel aktualisiert")+" · "+(r.kind==="free"?t("vrije voorraad","free stock","freier Bestand"):t("fysieke voorraad","physical stock","physischer Bestand"))+" · "+r.skipped+" "+t("overgeslagen","skipped","übersprungen")+". "+t("Peildatum: ","Snapshot: ","Stichtag: ")+stamp(r.as_of);
 return "";
}
function draw(){
 if(!dialog?.open)return;
 heading.textContent=t("Notificaties","Notifications","Benachrichtigungen");close.setAttribute("aria-label",t("Sluiten","Close","Schließen"));
 const inbox=button(t("Meldingen","Messages","Meldungen"),()=>show("inbox"),mode==="inbox"?"active":""),settings=button(t("Mijn instellingen","My settings","Meine Einstellungen"),()=>show("settings"),mode==="settings"?"active":"");
 inbox.setAttribute("aria-pressed",String(mode==="inbox"));settings.setAttribute("aria-pressed",String(mode==="settings"));inbox.disabled=settings.disabled=busy;tabs.replaceChildren(inbox,settings);
 body.replaceChildren();
 if(status){const p=e("p",status,"hn-status");p.setAttribute("role","status");body.append(p)}
 if(mode==="settings"){
  body.append(e("p",t("Kies welke meldingen je zelf in Holomed wilt ontvangen. Standaard staan ze uit.","Choose which notifications you want to receive in Holomed. They are off by default.","Wähle deine persönlichen Holomed-Meldungen. Standardmäßig sind sie deaktiviert."),"hn-intro"));
  for(const key of Object.keys(defs)){
   const input=e("input");input.type="checkbox";input.checked=draft.includes(key);input.disabled=busy;input.onchange=()=>{draft=input.checked?[...draft,key]:draft.filter(x=>x!==key)};
   body.append(n("label","hn-setting",input,n("span","",e("strong",label(key)),e("small",t(...descriptions[key])))))
  }
  body.append(e("p",t("Alleen meldingen in dit portaal. Er worden geen e-mails of pushberichten verstuurd.","In-portal messages only. No emails or push notifications are sent.","Nur Meldungen im Portal. Keine E-Mails oder Push-Nachrichten."),"hn-intro"));
  const save=button(t("Mijn voorkeuren opslaan","Save my preferences","Meine Einstellungen speichern"),()=>void request("save",{types:draft.slice()}),"primary");save.disabled=busy;body.append(n("div","hn-actions",save));return;
 }
 if(!state||failed||!state.available){
  body.append(e("p",busy?t("Meldingen ophalen…","Loading notifications…","Meldungen werden geladen…"):t("Meldingen kunnen niet worden opgehaald.","Unable to retrieve notifications.","Meldungen können nicht abgerufen werden."),"hn-intro"));
  const retry=button(t("Opnieuw proberen","Try again","Erneut versuchen"),()=>void request("refresh"));retry.disabled=busy;body.append(retry);return;
 }
 if(!state.types.length){
  body.append(e("p",t("Je ontvangt nog geen meldingen. Kies zelf wat voor jou belangrijk is.","You are not receiving notifications yet. Choose what matters to you.","Du erhältst noch keine Meldungen. Wähle, was für dich wichtig ist."),"hn-intro"));
  body.append(button(t("Mijn notificaties instellen","Configure my notifications","Meine Meldungen einstellen"),()=>show("settings"),"primary"));return;
 }
 if(!state.items.length){body.append(e("p",t("Geen nieuwe of actieve meldingen.","No recent or active notifications.","Keine neuen oder aktiven Meldungen."),"hn-intro"));return}
 const all=button(t("Alles gelezen","Mark all as read","Alle als gelesen markieren"),()=>void request("read_all"),"hn-read-all");all.disabled=busy||!state.unread;body.append(n("div","hn-actions",all));
 for(const r of state.items){
  const read=button(t("Gelezen","Mark as read","Als gelesen markieren"),()=>void request("read",{id:r.id}),"hn-read");read.disabled=busy||r.read;
  const go=button(t("Naar assortiment","Open catalogue","Zum Sortiment"),async()=>{
   if(!r.read){if(!await request("read",{id:r.id}))return}
   dialog.close();config.go()
  },"hn-link");go.disabled=busy;
  const title=n("div","hn-item-heading",e("span",null,r.read?"hn-dot read":"hn-dot"),e("strong",label(r.type)),e("small",stamp(r.at)));
  body.append(n("article","hn-item"+(r.read?" is-read":""),title,e("p",details(r)),n("div","hn-item-actions",go,r.read?null:read)))
 }
}
function create(){
 dialog=e("dialog",null,"hn-dialog");dialog.setAttribute("aria-labelledby","hn-title");
 heading=e("h2");heading.id="hn-title";close=button("×",()=>dialog.close(),"hn-close");tabs=e("div",null,"hn-tabs");body=e("div",null,"hn-body");
 dialog.append(n("header","hn-heading",heading,close),tabs,body);document.body.append(dialog);
}
function tick(){if(document.visibilityState==="visible"&&config.active()&&!busy&&!document.querySelector("dialog[open]"))void request("refresh")}
window.HolomedNotices={
 label,
 languageChanged(){updateBadge();if(dialog?.open&&!busy)draw()},
 start(c){
  if(config)return;config=c;trigger=document.getElementById("holomedNoticeButton");badge=document.getElementById("holomedNoticeBadge");if(!trigger||!badge)return;
  trigger.hidden=false;updateBadge();
  trigger.onclick=()=>{if(!dialog)create();if(dialog.open)return;mode=state&&!state.configured?"settings":"inbox";draft=[...(state?.types||[])];status="";dialog.showModal();draw();if(mode==="inbox"&&!busy)void request("refresh")};
  void request("refresh");window.setInterval(tick,120000);document.addEventListener("visibilitychange",tick);
 }
};
})();
