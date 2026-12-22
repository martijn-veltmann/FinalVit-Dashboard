"use strict";
// This workspace lives inside the existing authenticated portal shell, not the login template.
let dailyWorkspaceRun=null;
function setDailyWorkspaceRun(value){
 const n=Number(value);
 dailyWorkspaceRun=Number.isSafeInteger(n)&&n>0?n:null;
}
function renderDailyWorkspace(){
 const grid=$("grid"),section=document.createElement("section");
 section.className="daily-shell";grid.replaceChildren(section);
 if(portalRole!=="admin"){section.textContent=loc("Alleen beheerders.","Administrators only.","Nur Administratoren.");return;}
 const view=page==="Tracking & Analytics"?"tracking":"overview";
 const scope=workspaceScope,lang=portalLanguage;
 $("pageSub").textContent=workspaceLabel(scope)+" · "+(view==="tracking"?loc("Tracking, attributie en datakwaliteit","Tracking, attribution and data quality","Tracking, Zuordnung und Datenqualität"):loc("Automatische dataverzameling en bronstatus","Automatic data collection and source status","Automatische Datenerfassung und Quellenstatus"));
 const status=document.createElement("p");status.className="daily-fetch-status";status.setAttribute("role","status");status.textContent=loc("Rapporten laden…","Loading reports…","Berichte werden geladen…");
 const content=document.createElement("div");content.className="daily-fragment";section.append(status,content);
 let inFlight=false,queueing=false,timer=null,pending=false;
 function schedule(){
  clearTimeout(timer);
  if(pending&&section.isConnected)timer=setTimeout(()=>{if(document.visibilityState==="visible")load();else schedule()},10000);
 }
 function endpoint(){
  const q=new URLSearchParams({format:"fragment",view,scope,lang});
  if(dailyWorkspaceRun!==null)q.set("run",String(dailyWorkspaceRun));
  return "daily-data.php?"+q.toString();
 }
 async function load(){
  if(!section.isConnected||inFlight||queueing)return;
  inFlight=true;clearTimeout(timer);
  try{
   const response=await portalFetch(endpoint(),{cache:"no-store",credentials:"same-origin",headers:{Accept:"text/html"}});
   if(!response.ok||!response.headers.get("content-type")?.includes("text/html"))throw Error("Unavailable");
   const tpl=document.createElement("template");tpl.innerHTML=await response.text();
   const root=tpl.content.firstElementChild;
   if(!root?.hasAttribute("data-daily-workspace")||tpl.content.children.length!==1)throw Error("Unexpected report");
   if(!section.isConnected)return;
   // Keep expanded sections and focus while a worker is updating.
   const previousRun=content.firstElementChild?.dataset.selectedRun;
   const sameRun=previousRun===root.dataset.selectedRun;
   const open=sameRun?new Set([...content.querySelectorAll("details[data-daily-detail][open]")].map(d=>d.dataset.dailyDetail)):new Set();
   const focus=content.contains(document.activeElement)?document.activeElement:null;
   const focusRun=focus?.closest("[data-daily-run]")?.dataset.dailyRun;
   const focusDetail=focus?.closest("details[data-daily-detail]")?.dataset.dailyDetail;
   const hasFocusInDetails=!!focus&&!!focus.closest(".daily-detail");
   pending=root.dataset.pending==="1";
   // Avoid replacing expanded details while a person is actively inspecting them.
   // Worker completion still updates the overview once the focus leaves details.
   if(!hasFocusInDetails||!sameRun||!content.firstElementChild){
    content.replaceChildren(root);
    for(const d of content.querySelectorAll("details[data-daily-detail]"))if(open.has(d.dataset.dailyDetail))d.open=true;
    if(focusRun)[...content.querySelectorAll("[data-daily-run]")].find(a=>a.dataset.dailyRun===focusRun)?.focus({preventScroll:true});
    else if(focusDetail)[...content.querySelectorAll("details[data-daily-detail]")].find(d=>d.dataset.dailyDetail===focusDetail)?.querySelector("summary")?.focus({preventScroll:true});
   }else pending=true;
   status.textContent="";
  }catch(e){if(section.isConnected)status.textContent=loc("Rapporten niet beschikbaar. Vernieuw dit scherm om opnieuw te proberen.","Reports unavailable. Refresh this view to retry.","Berichte nicht verfügbar. Ansicht neu laden.")}
  finally{inFlight=false;schedule()}
 }
 content.addEventListener("click",e=>{
  const target=e.target.closest("[data-daily-view],[data-daily-run],[data-daily-refresh],[data-daily-latest],[data-daily-scope]");
  if(!target||!content.contains(target))return;
  if(target.matches("a")&&(e.metaKey||e.ctrlKey||e.shiftKey||e.altKey||e.button!==0))return;
  e.preventDefault();
  if(target.hasAttribute("data-daily-view")){
   const p=target.dataset.dailyView==="tracking"?"Tracking & Analytics":"Dagelijkse data";
   if(p!==page)selectPage(p,true);
  }else if(target.hasAttribute("data-daily-scope")){
   setWorkspaceScope(target.dataset.dailyScope);render();
  }else if(target.hasAttribute("data-daily-run")){
   setDailyWorkspaceRun(target.dataset.dailyRun);renderDailyWorkspace();
  }else if(target.hasAttribute("data-daily-latest")){
   setDailyWorkspaceRun(null);renderDailyWorkspace();
  }else load();
 });
 content.addEventListener("submit",async e=>{
  const form=e.target.closest("form[data-daily-queue]");
  if(!form)return;
  e.preventDefault();
  if(queueing||pending)return;
  queueing=true;clearTimeout(timer);
  const button=form.querySelector("button");
  button.disabled=true;
  status.textContent=loc("Synchronisatie aanvragen…","Requesting synchronization…","Synchronisierung wird angefordert…");
  try{
   const response=await portalFetch("daily-data.php?format=fragment",{method:"POST",cache:"no-store",credentials:"same-origin",headers:{Accept:"application/json"},body:new URLSearchParams(new FormData(form))});
   if(!response.ok||!(await response.json()).ok)throw Error("Not queued");
   if(section.isConnected){setDailyWorkspaceRun(null);renderDailyWorkspace();}
  }catch(e){
   if(section.isConnected){button.disabled=false;status.textContent=loc("Aanvraag mislukt. Vernieuw en probeer opnieuw.","Request failed. Refresh and retry.","Anfrage fehlgeschlagen. Neu laden und erneut versuchen.");}
  }finally{queueing=false;if(section.isConnected)schedule()}
 });
 load();
}
