'use strict';
(()=>{
 const root='/v6-0/',html=document.documentElement;
 const nl=html.lang.startsWith('nl'),loc=nl?'nl':'en',t=(en,nederlands)=>nl?nederlands:en;
 const entry=new URLSearchParams(location.hash.slice(1)).get('open');
 if(entry!==null)history.replaceState(null,'',location.pathname+location.search);
 const note=document.getElementById('accessNote');
 document.querySelector('#privForm')?.remove();
 const banner=document.querySelector('#fvlogin section small');
 if(banner)banner.textContent='FINALVIT';
 const title=document.querySelector('#fvlogin h1');
 title.textContent=t('Opening FinalVit…','FinalVit openen…');
const portal60='https://mijn.finalvit.com/proef-60/winkel.php';
function openWithHolomed(url,automatic=true){
 try{
   if(automatic&&Date.now()-Number(sessionStorage.getItem('fv60-attempt'))<15000)return false;
   sessionStorage.setItem('fv60-back',JSON.stringify({url,until:Date.now()+900000}));
 }catch{if(automatic)return false}
 location.replace(portal60+(nl?'#nl':'#en'));
 return true;
}
function sessionReady(){try{sessionStorage.removeItem('fv60-attempt');sessionStorage.removeItem('fv60-back')}catch{}}
 let unlocked=false,loading=false;
 const rpc=async(act,data={})=>{
   const res=await fetch(root+'api.php',{method:'POST',credentials:'same-origin',cache:'no-store',redirect:'error',headers:{'X-FV60':'1','Content-Type':'application/json'},body:JSON.stringify({act,lang:loc,...data})});
   const result=await res.json();
   if(!res.ok){const e=new Error(result.error||'');e.code=res.status;throw e}
   return result
 };
 const retry=()=>{note.textContent=t('The shop could not load. Refresh the page to try again.','De winkel kon niet worden geladen. Ververs de pagina om het opnieuw te proberen.');};
 const start=async code=>{
   if(loading||unlocked)return;
   loading=true;
   note.textContent=t('Checking your session…','Je aanmelding wordt gecontroleerd…');
   try{
    if(code)await rpc('login',{code});
    const {flags,settings,cms}=await rpc('store');
    sessionReady();if(cms)window.FVCms60={...cms,flags};
    FVDelivery.apply(settings);
    if(!flags||Array.isArray(flags)||Object.keys(flags).length!==106||Object.values(flags).some(s=>s!==null&&typeof s!=='boolean'))throw Error();
    html.dataset.fvAvailability=JSON.stringify(flags);unlocked=true;
    note.textContent=t('Preparing your shop…','De winkel wordt geladen…');
    const assets=JSON.parse(document.getElementById('storeAssets').textContent);
    for(const href of assets.css){
     const x=document.createElement('link');x.rel='stylesheet';x.href=href;document.head.append(x)
    }
    const styles=document.createElement('style');styles.id='original';document.head.append(styles);
    window.addEventListener('error',()=>{if(note.isConnected)retry()},{once:true});
    for(const src of assets.js){
     const x=document.createElement('script');x.async=false;x.src=src;x.onerror=retry;
     if(src.endsWith('/shop.js'))x.onload=()=>document.getElementById('accessCss')?.remove();
     document.head.append(x)
    }
   }catch(e){
    loading=false;
    if(e.code===401||e.code===403){
      if(openWithHolomed(location.pathname))return;
      title.textContent=t('Open FinalVit','FinalVit openen');
      note.textContent=t('Allow cookies for this site and try again.','Sta cookies voor deze site toe en probeer het opnieuw.');
      const link=document.createElement('button');link.type='button';link.textContent=t('Open with Holomed','Open via Holomed');
      link.onclick=()=>openWithHolomed(location.pathname,false);note.after(link);
    }
    else retry()
   }
 };
 window.addEventListener('pageshow',e=>{if(e.persisted)location.reload()});
 start(entry&&/^[a-f0-9]{64}$/.test(entry)?entry:null);
})();
