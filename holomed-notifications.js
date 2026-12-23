(() => {
"use strict";
let config=null,state=null,busy=false,failed=false,mode="inbox",draft=[],status="",dialog=null,body=null,heading=null,tabs=null,close=null,trigger=null,badge=null,draftSound="silent",draftVolume=60,audio=null,registerBuffer=null,registerLoading=null,pendingSound=false,pendingPlayback=null,previewSequence=0;
const defs={
 new_order:["Nieuwe betaalde bestelling","New paid order","Neue bezahlte Bestellung"],
 low_stock:["Voorraad onder minimum","Stock below minimum","Bestand unter Minimum"],
 exact_import:["Exact-import voltooid","Exact import completed","Exact-Import abgeschlossen"],
 exact_due:["Wekelijkse voorraadimport nodig","Weekly stock import due","Wöchentlicher Bestandsimport fällig"]
};
const descriptions={
 new_order:["FinalVit wordt iedere minuut gecontroleerd op nieuwe betaalde bestellingen.","FinalVit is checked every minute for new paid orders.","FinalVit wird jede Minute auf neue bezahlte Bestellungen geprüft."],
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
const sounds={
 silent:["Stil","Silent","Lautlos"],
 register:["Kassa","Cash register","Kasse"],
 bell:["Bel","Bell","Glocke"],
 soft:["Subtiel","Soft","Dezent"]
};
// The register is a locally hosted CC0 recording; bell/soft retain the original tones.
// Load/decode before advertising readiness, so a failed asset cannot consume a sound claim.
const registerSample="assets/audio/cash-register-cha-ching.mp3";
function audioReady(kind=state?.sound){return audio?.state==="running"&&(kind!=="register"||!!registerBuffer)}
async function prepareSound(kind){
 if(!audio||audio.state!=="running")return false;
 if(kind!=="register")return kind==="bell"||kind==="soft";
 if(registerBuffer)return true;
 if(!registerLoading){
  const ctx=audio;
  registerLoading=(async()=>{
   const controller=new AbortController(),timeout=window.setTimeout(()=>controller.abort(),8000);
   try{
    const response=await window.fetch(registerSample,{credentials:"same-origin",cache:"force-cache",redirect:"error",signal:controller.signal});
    if(!response.ok)throw Error("audio_unavailable");
    const bytes=await response.arrayBuffer();if(!bytes.byteLength||bytes.byteLength>524288)throw Error("audio_unavailable");
    const decoded=await ctx.decodeAudioData(bytes);if(!decoded||decoded.duration<=0||decoded.duration>10)throw Error("audio_unavailable");
    registerBuffer=decoded;return true
   }catch{return false}finally{window.clearTimeout(timeout)}
  })();
  try{return await registerLoading}finally{registerLoading=null}
 }
 return registerLoading
}
async function unlockAudio(kind=state?.sound){
 try{
  const Audio=window.AudioContext||window.webkitAudioContext;if(!Audio)return false;
  if(!audio||audio.state==="closed")audio=new Audio();
  if(audio.state!=="running")await audio.resume();
  return await prepareSound(kind)&&audioReady(kind)
 }catch{return false}
}
async function playSound(kind,volume,stillWanted=()=>true){
 if(kind==="silent"||!volume||!await prepareSound(kind)||!audioReady(kind)||!stillWanted())return false;
 try{
  const ctx=audio,base=ctx.currentTime+.015,gain=Math.max(0,Math.min(1,volume/100)),level=gain*.20;
  if(kind==="register"){
   const src=ctx.createBufferSource(),g=ctx.createGain();src.buffer=registerBuffer;g.gain.value=gain;src.connect(g);g.connect(ctx.destination);
   src.onended=()=>{src.disconnect();g.disconnect()};src.start(base);return true
  }
  const tone=(freq,delay,length,amplitude,type="sine")=>{
   const o=ctx.createOscillator(),g=ctx.createGain(),start=base+delay;
   o.type=type;o.frequency.value=freq;g.gain.setValueAtTime(.0001,start);g.gain.exponentialRampToValueAtTime(Math.max(.0002,level*amplitude),start+.008);g.gain.exponentialRampToValueAtTime(.0001,start+length);
   o.connect(g);g.connect(ctx.destination);o.start(start);o.stop(start+length+.01);o.onended=()=>{o.disconnect();g.disconnect()}
  };
  if(kind==="bell"){tone(880,0,.52,.9);tone(1760,0,.28,.22)}
  else{tone(523.25,0,.18,.56);tone(659.25,.16,.28,.44)}
  return true
 }catch{return false}
}
async function flushPendingSound(){
 if(!pendingSound||pendingPlayback)return false;
 if(!state?.types?.includes("new_order")||state.sound==="silent"||!state.volume){pendingSound=false;return false}
 if(!audioReady(state.sound)){if(audio?.state==="running")void prepareSound(state.sound);return false}
 pendingPlayback=(async()=>{const played=await playSound(state.sound,state.volume);if(played)pendingSound=false;return played})();
 try{return await pendingPlayback}finally{pendingPlayback=null}
}
function loadDraft(){draft=[...(state?.types||[])];draftSound=state?.sound||"silent";draftVolume=Number.isInteger(state?.volume)?state.volume:60}
function scanText(){
 const s=state?.order_scan;
 if(!s||s.status==="waiting")return t("De eerste ordercontrole volgt automatisch.","The first order check will run automatically.","Die erste Bestellprüfung folgt automatisch.");
 if(s.status==="not_connected")return t("WooCommerce is niet gekoppeld.","WooCommerce is not connected.","WooCommerce ist nicht verbunden.");
 if(s.status==="error"||s.status==="incomplete")return t("Ordercontrole tijdelijk niet volledig. Laatste succesvolle controle: ","Order check temporarily incomplete. Last successful check: ","Bestellprüfung vorübergehend unvollständig. Letzte erfolgreiche Prüfung: ")+stamp(s.last_success);
 const when=Date.parse((s.last_success||"").replace(" ","T")+"Z");
 if(!Number.isFinite(when)||Date.now()-when>180000)return t("Ordercontrole wacht op een nieuwe succesvolle controle. Laatste: ","Waiting for a successful order check. Last: ","Neue erfolgreiche Bestellprüfung ausstehend. Letzte: ")+stamp(s.last_success);
 return t("FinalVit · laatste controle: ","FinalVit · last check: ","FinalVit · letzte Prüfung: ")+stamp(s.last_success)
}

function updateBadge(){
 if(!trigger)return;
 const unavailable=failed||state?.available===false,count=state?.available?state.unread:0;
 badge.hidden=!count&&!unavailable;badge.textContent=unavailable?"!":count>99?"99+":String(count||0);
 const name=t("Notificaties","Notifications","Benachrichtigungen")+(unavailable?" · "+t("Tijdelijk niet beschikbaar","Temporarily unavailable","Vorübergehend nicht verfügbar"):count?" · "+count+" "+t("ongelezen","unread","ungelesen"):"");
 trigger.setAttribute("aria-label",name);trigger.title=name;
}
function show(modeNext){mode=modeNext;if(mode==="settings")loadDraft();status="";draw()}
async function request(action,fields={}){
 if(busy)return false;busy=true;if(dialog?.open)draw();
 try{
  if(action==="refresh")await flushPendingSound();
  const soundReady=action==="refresh"&&state?.types?.includes("new_order")&&state.sound!=="silent"&&state.volume>0&&!pendingSound&&audioReady(state.sound);
 if(action==="refresh")fields={...fields,sound_ready:!!soundReady};
 const r=await config.fetch("notifications.php",{method:"POST",cache:"no-store",credentials:"same-origin",headers:{"Content-Type":"application/json","X-Holomed-Request":"notifications-v1"},body:JSON.stringify({action,...fields})});
  if(!r.ok)throw Error("notification_unavailable");
  const next=await r.json();if(!Array.isArray(next.types)||!Array.isArray(next.items)||!Number.isInteger(next.unread))throw Error("notification_unavailable");
  state=next;failed=false;status="";
  // The notification API and controls must never wait for an audio download.
  if(next.types.includes("new_order")&&next.sound!=="silent"&&next.volume>0&&!audioReady(next.sound)&&audio?.state==="running")void prepareSound(next.sound);
  if(soundReady&&Number.isInteger(next.sound_count)&&next.sound_count>0){pendingSound=true;await flushPendingSound()}
  if(action==="save"&&(next.sound==="silent"||!next.volume||!next.types.includes("new_order")))pendingSound=false;
  if(action==="save"){mode="inbox";status=t("Jouw voorkeuren zijn opgeslagen.","Your preferences have been saved.","Deine Einstellungen wurden gespeichert.")}
  return true;
 }catch(err){failed=true;status=t("Meldingen tijdelijk niet beschikbaar. Probeer opnieuw.","Notifications temporarily unavailable. Try again.","Benachrichtigungen vorübergehend nicht verfügbar. Erneut versuchen.");return false}
 finally{busy=false;updateBadge();if(dialog?.open)draw()}
}
function details(r){
 if(r.type==="new_order"){
  let amount="";if(r.currency&&r.total!==null){try{amount=" · "+new Intl.NumberFormat(config?.language?.()||"nl",{style:"currency",currency:r.currency}).format(Number(r.total))}catch{}}
  return "FinalVit · "+t("Bestelling","Order","Bestellung")+" #"+r.reference+amount
 }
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
  const soundSelect=e("select");soundSelect.setAttribute("aria-label",t("Geluid bij bestelling","Order sound","Bestellton"));
  for(const [key,names] of Object.entries(sounds)){const o=e("option",t(...names));o.value=key;soundSelect.append(o)}soundSelect.value=draftSound;soundSelect.disabled=busy;soundSelect.onchange=()=>{previewSequence++;draftSound=soundSelect.value;test.disabled=busy||draftSound==="silent"||draftVolume===0};
  const volume=e("input");volume.type="range";volume.min="0";volume.max="100";volume.step="5";volume.value=String(draftVolume);volume.setAttribute("aria-label",t("Geluidsvolume","Sound volume","Lautstärke"));volume.disabled=busy;
  const volumeLabel=e("span",draftVolume+"%");volume.oninput=()=>{previewSequence++;draftVolume=Number(volume.value);volumeLabel.textContent=draftVolume+"%";test.disabled=busy||draftSound==="silent"||draftVolume===0};
  const audioNote=e("small",audioReady(draftSound)?t("Geluid is op dit apparaat geactiveerd.","Sound is enabled on this device.","Ton ist auf diesem Gerät aktiviert."):t("Klik op Beluister geluid om geluid op dit apparaat toe te staan.","Click Preview sound to enable sound on this device.","Ton anhören, um Ton auf diesem Gerät zu erlauben."));
  audioNote.setAttribute("role","status");
  const test=button(t("Beluister geluid","Preview sound","Ton anhören"),async()=>{
   const attempt=++previewSequence,kind=draftSound,level=draftVolume;
   const stillWanted=()=>attempt===previewSequence&&dialog?.open&&mode==="settings"&&audioNote.isConnected&&draftSound===kind&&draftVolume===level;
   test.disabled=true;audioNote.textContent=t("Geluid laden…","Loading sound…","Ton wird geladen…");
   const ready=await unlockAudio(kind);if(!stillWanted())return;
   const played=ready&&await playSound(kind,level,stillWanted);if(!stillWanted())return;
   if(played)audioNote.textContent=t("Geluid is op dit apparaat geactiveerd.","Sound is enabled on this device.","Ton ist auf diesem Gerät aktiviert.");
   else audioNote.textContent=t("Geluid kon niet starten. Probeer opnieuw of controleer de browserinstellingen.","Sound could not start. Try again or check browser settings.","Ton konnte nicht starten. Erneut versuchen oder Browsereinstellungen prüfen.");
   test.disabled=busy||draftSound==="silent"||draftVolume===0
  },"hn-test");test.disabled=busy||draftSound==="silent"||draftVolume===0;
  body.append(n("div","hn-sound",e("strong",t("Geluid bij bestelling","Order sound","Bestellton")),n("div","hn-sound-choice",soundSelect,test),n("label","hn-volume",e("span",t("Volume","Volume","Lautstärke")),volume,volumeLabel),audioNote));
  body.append(e("p",t("Alleen meldingen in dit portaal. Er worden geen e-mails of pushberichten verstuurd.","In-portal messages only. No emails or push notifications are sent.","Nur Meldungen im Portal. Keine E-Mails oder Push-Nachrichten."),"hn-intro"));
  const save=button(t("Mijn voorkeuren opslaan","Save my preferences","Meine Einstellungen speichern"),()=>{if(draft.includes("new_order")&&draftSound!=="silent")void unlockAudio(draftSound);void request("save",{types:draft.slice(),sound:draftSound,volume:draftVolume})},"primary");save.disabled=busy;body.append(n("div","hn-actions",save));return;
 }
 if(!state||failed||!state.available){
  body.append(e("p",busy?t("Meldingen ophalen…","Loading notifications…","Meldungen werden geladen…"):t("Meldingen kunnen niet worden opgehaald.","Unable to retrieve notifications.","Meldungen können nicht abgerufen werden."),"hn-intro"));
  const retry=button(t("Opnieuw proberen","Try again","Erneut versuchen"),()=>void request("refresh"));retry.disabled=busy;body.append(retry);return;
 }
 if(!state.types.length){
  body.append(e("p",t("Je ontvangt nog geen meldingen. Kies zelf wat voor jou belangrijk is.","You are not receiving notifications yet. Choose what matters to you.","Du erhältst noch keine Meldungen. Wähle, was für dich wichtig ist."),"hn-intro"));
  body.append(button(t("Mijn notificaties instellen","Configure my notifications","Meine Meldungen einstellen"),()=>show("settings"),"primary"));return;
 }
 if(state.types.includes("new_order")){body.append(e("p",scanText(),"hn-scan"));if(state.sound!=="silent"&&!audioReady()){const enable=button(t("Geluid activeren","Enable sound","Ton aktivieren"),async()=>{if(await unlockAudio()){await flushPendingSound();status=t("Geluid geactiveerd.","Sound enabled.","Ton aktiviert.");draw()}else{status=t("Geluid niet beschikbaar in deze browser.","Sound unavailable in this browser.","Ton in diesem Browser nicht verfügbar.");draw()}},"hn-test");enable.disabled=busy;body.append(enable)}}
 if(!state.items.length){body.append(e("p",t("Geen nieuwe of actieve meldingen.","No recent or active notifications.","Keine neuen oder aktiven Meldungen."),"hn-intro"));return}
 const all=button(t("Alles gelezen","Mark all as read","Alle als gelesen markieren"),()=>void request("read_all"),"hn-read-all");all.disabled=busy||!state.unread;body.append(n("div","hn-actions",all));
 for(const r of state.items){
  const read=button(t("Gelezen","Mark as read","Als gelesen markieren"),()=>void request("read",{id:r.id}),"hn-read");read.disabled=busy||r.read;
  const go=button(r.type==="new_order"?t("Naar bestellingen","Open orders","Zu Bestellungen"):t("Naar assortiment","Open catalogue","Zum Sortiment"),async()=>{
   if(!r.read){if(!await request("read",{id:r.id}))return}
   dialog.close();config.go(r.type)
  },"hn-link");go.disabled=busy;
  const title=n("div","hn-item-heading",e("span",null,r.read?"hn-dot read":"hn-dot"),e("strong",label(r.type)),e("small",stamp(r.at)));
  body.append(n("article","hn-item"+(r.read?" is-read":""),title,e("p",details(r)),n("div","hn-item-actions",go,r.read?null:read)))
 }
}
function create(){
 dialog=e("dialog",null,"hn-dialog");dialog.setAttribute("aria-labelledby","hn-title");dialog.addEventListener("close",()=>{previewSequence++});
 heading=e("h2");heading.id="hn-title";close=button("×",()=>dialog.close(),"hn-close");tabs=e("div",null,"hn-tabs");body=e("div",null,"hn-body");
 dialog.append(n("header","hn-heading",heading,close),tabs,body);document.body.append(dialog);
}
function tick(){if(!config.active()||busy||dialog?.open&&mode==="settings")return;if(state?.types?.includes("new_order")||document.visibilityState==="visible"&&!document.querySelector("dialog[open]"))void request("refresh")}
window.HolomedNotices={
 label,
 languageChanged(){updateBadge();if(dialog?.open&&!busy)draw()},
 start(c){
  if(config)return;config=c;trigger=document.getElementById("holomedNoticeButton");badge=document.getElementById("holomedNoticeBadge");if(!trigger||!badge)return;
  trigger.hidden=false;updateBadge();
  trigger.onclick=()=>{if(!dialog)create();if(dialog.open)return;mode=state&&!state.configured?"settings":"inbox";loadDraft();status="";dialog.showModal();draw();if(mode==="inbox"&&!busy)void request("refresh")};
  void request("refresh");window.setInterval(tick,60000);document.addEventListener("visibilitychange",()=>{if(document.visibilityState==="visible")tick()});
  const activate=()=>{if(state?.types?.includes("new_order")&&state.sound!=="silent"&&state.volume>0&&(!audioReady()||pendingSound))void unlockAudio().then(ready=>{if(ready)void flushPendingSound()})};document.addEventListener("pointerdown",activate,{passive:true});document.addEventListener("keydown",activate);
 }
};
})();
