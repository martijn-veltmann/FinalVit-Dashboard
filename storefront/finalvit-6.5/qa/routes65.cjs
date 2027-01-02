'use strict';
const fs=require('node:fs'),path=require('node:path');
const assert=require('node:assert/strict');
const {web,shop,setup,staticFile}=require('./fixture.cjs');
const legacy=process.argv.includes('--legacy');
if(legacy && fs.existsSync(path.join(web,'index.html')))throw Error('Legacy baseline must be captured before the new bundle is placed in web/.');
const base=legacy?path.resolve(__dirname,'../live'):web;
function catalog(){
 const bag={};
 require('node:vm').runInNewContext(fs.readFileSync(staticFile(new URL('/v6-0/winkel/FV.js',shop)),'utf8'),{window:bag});
 return bag.FV;
}
function list(dir){
 return fs.readdirSync(dir,{recursive:true}).filter(x=>/(?:^|\/)index\.html$/.test(x)&&!/^v\d+-\d+\//.test(x))
   .map(x=>new URL('/'+x.slice(0,-10),shop).pathname).sort();
}
async function run(){
 const source=catalog(),before=list(path.resolve(__dirname,'../live')),paths=list(base),set=new Set(paths);
 assert(paths.length>400,'shop not assembled');
 const errors=[],warnings=[],miss=(p,m)=>errors.push([p,m]);
 const legacyFile=path.join(__dirname,'legacy-links.json');
 const previous=!legacy&&fs.existsSync(legacyFile)?JSON.parse(fs.readFileSync(legacyFile,'utf8')):null;
 for(const old of before)if(!set.has(old))miss(old,'lost previous route');
 const alias=[...new Map(Object.entries(source.aliases).filter(([a,b])=>!before.includes(a)&&before.includes(b)&&!a.includes('?')).map(([a,b])=>[new URL(a,shop).pathname,b]))];
 const add=paths.filter(p=>!before.includes(p));
 if(!legacy)for(const [a,b] of alias)if(!set.has(a))miss(a,'missing alias to '+b);
 const checkout=new Set(['/checkout/','/nl/afrekenen/']);
 const payTarget=p=>checkout.has(p)||checkout.has(source.aliases[p]);
 const metrics={before:before.length,current:paths.length,extra:add.length,alternate:alias.length,covered:alias.filter(([a])=>set.has(a)).length};
 function checkText(text){return /(?:FinalVit openen|Opening FinalVit|Opening checkout|Winkel openen…|De winkel wordt geladen|Je aanmelding wordt gecontroleerd|Checking your session|Preparing your shop|Private preview|Privéproef|Test shop|Testwinkel|[Vv]ersie\s*[0-9]+\.\d+|Preview 6\.\d+|(?:FinalVit|Proefwinkel) ·? ?6\.\d+)/i.test(text)}
 for(const p of paths){
  const html=fs.readFileSync(path.join(base,decodeURIComponent(p),'index.html'),'utf8');
  if(!/name="robots"[^>]+noindex/.test(html))miss(p,'robots');
  const links=[...html.matchAll(/<link[^>]+rel="(canonical|alternate)"[^>]*href="([^"]+)"/g)];
  if(links.filter(l=>l[1]==='canonical').length!==1)miss(p,'no unique static canonical');
  for(const [,type,href] of links){
   const url=new URL(href,shop);
   if(url.origin!==shop||!set.has(url.pathname.replace(legacy?/^\/v6-0/:/^$/,'')))miss(p,'invalid '+type+' '+url.pathname);
  }
  if(!legacy){
   const text=html.replace(/<(style|script)\b[^>]*>[\s\S]*?<\/\1>/gi,'').replace(/<[^>]*>/g,' ');
   if(checkText(text))miss(p,'static intro or version');
   if(/<a\b[^>]*href="[^"]*\/v\d+-\d+\//i.test(html))miss(p,'static customer link with version');
  }
 }
 console.log('HTML',metrics,'issues',errors.length,errors.slice(0,3));
 if(process.argv.includes('--static')){assert(!errors.length);return}
 const {p,open,close,events,failures}=await setup({width:1366,height:900,maxVisits:120,debug:false});
 function route(s){return legacy?'/v6-0'+s:s}
 try{
   await open(route('/'));
   // Traverse the browser's real back/forward renderer. Checkout gets its own document.
   const byZone={head:new Set(),footer:new Set(),main:new Set(),meta:new Set()},ext=new Set(),dimensions={};
   const byPath={},bad=new Map(),disabled=new Map();
   const norm=dest=>legacy?dest.replace(/^\/v6-0/,''):dest;
   const badLink=(source,key,m)=>{if(!bad.has(key))bad.set(key,[source,m,key]);};
   const all=process.argv.includes('--core')?['/','/nl/','/about-us/','/nl/over-ons/','/shop/','/nl/producten/','/product/cod-liver-oil-butter-oil-gel-green-pasture/','/nl/product/levertraan-boterolie-gel-green-pasture/','/cart/','/nl/winkelwagen/','/my-account/','/nl/mijn-account/','/checkout/','/nl/afrekenen/']:paths;
   for(const name of all.filter(s=>!payTarget(s)).concat(all.filter(payTarget))){
    const pay=payTarget(name);
    if(pay)await open(route(name)+(legacy?'':'?cart='+encodeURIComponent('{"11838":1}')));
    const row=await p.evaluate(({dest,pay,legacy})=>{
     if(!pay){
       history.replaceState(null,'',dest);
       dispatchEvent(new PopStateEvent('popstate',{state:null}));
     }
     const $=s=>document.querySelector(s),all=s=>[...document.querySelectorAll(s)];
     const head=$('#fv61-header')||$('body>header'),foot=$('#fv62-footer')||$('body>footer'),main=$('#shop-main')||$('#root');
     const zone=n=>head?.contains(n)?'head':foot?.contains(n)?'footer':n.closest('head')?'meta':'main';
     const links=[];
     for(const a of all('a[href],head link[rel=canonical],head link[rel=alternate]')){
       const u=new URL(a.href?.baseVal??a.href,location.href);
       if(!legacy&&a.matches("a")&&u.origin===location.origin&&/^https?:/i.test(a.getAttribute("href")||""))throw Error("Absolute internal link intercepted at "+dest+" → "+u.pathname);
       links.push([zone(a),u.origin===location.origin?u.pathname:u.origin+u.pathname]);
     }
     const visible=n=>!!n?.getClientRects().length;
     const missing=all('a:not([href]):not([aria-expanded]):not([data-fv-action]):not([role=button]):not([data-no-translation]):not([data-act]):not([name])').filter(visible).map(a=>[zone(a),a.textContent.trim().slice(0,56)]).filter(x=>x[1]);
     const lang=document.documentElement.lang.slice(0,2);
     const l=window.FVCms60?.layout?.[lang];
     const flatten=rows=>(rows||[]).flatMap(x=>[x.path,...flatten(x.children)]).filter(y=>y?.startsWith('/'));
     const expected=l?{head:flatten([...l.header.top,...l.menu.desktop,...l.menu.mobile]),footer:flatten([...l.footer.info,...l.footer.service,...l.footer.social,...l.footer.legal])}:{};
     const stale=all('a[data-fv-action=external]:not([href])').filter(a=>foot?.contains(a)).length;
     const version=foot?.querySelector('.fv60-release');
     const extras=[...all('body > :not(script,style,footer)')].map(n=>n.innerText).join('\n');
     const debugText=(extras+'\n'+document.title+'\n'+foot?.innerText?.replace(version?.innerText??'','')).split('\n').filter(t=>/FinalVit openen|Opening FinalVit|Opening checkout|Winkel openen…|De winkel wordt geladen|Je aanmelding wordt gecontroleerd|Checking your session|Preparing your shop|Private preview|Privéproef|Test shop|Testwinkel|[Vv]ersie\s*[0-9]+\.\d+|Preview 6\.\d+|(?:FinalVit|Proefwinkel) ·? ?6\.\d+|6\.[012](?:\.\d+)? ·/.test(t)).slice(0,2).map(s=>s.slice(0,68));
     return {name:location.pathname,lang,head:!!head,foot:!!foot,search:visible(head?.querySelector('.fh-search'))||visible($('#fv64 .search64')),hcount:head?.querySelectorAll('a[href]').length,fcount:foot?.querySelectorAll('a[href]').length,version:version?.textContent?.trim().slice(0,35),width:document.documentElement.scrollWidth-innerWidth,missing,stale,expected,links,debugText,mainSize:main?.innerText?.length||0,unavail:/unavailable in the preview|niet beschikbaar in de proefwinkel|page not found|pagina niet gevonden/i.test(main?.querySelector('h1')?.innerText||'')};
    },{dest:route(name),pay,legacy});
    if(!row.head||!row.foot||!row.search)miss(name,'missing header, footer or search');
    if(!row.mainSize||row.unavail)miss(name,'unavailable body '+row.mainSize);
    if(previous?.byPath[name]?.[3]>200&&row.mainSize<20)miss(name,'content now absent');
    if(row.width>2)warnings.push([name,'overflow '+row.width]);
    if(!legacy){
      if(!row.version?.includes('6.5.4'))miss(name,'footer version '+row.version);
      if(row.debugText.length)miss(name,'version outside footer '+row.debugText.join(' '));
      if(row.stale)miss(name,'inert external footer item');
    }
    const l=norm(row.name);
    if(!legacy&&add.includes(name)&&l!==source.aliases[name]&&l!==source.aliases[source.aliases[name]])warnings.push([name,'alias resolves to '+l]);
    if(!set.has(l))miss(name,'landed on missing path '+l);
    if(row.lang!==(l.startsWith('/nl/')?'nl':'en'))miss(name,'wrong language '+row.lang+' '+l);
    for(const [zone,key] of row.missing)disabled.set(key,[zone,key,name]);
    for(const [zone,raw] of row.links){
      const key=norm(raw);
      if(key.startsWith('/')){
       byZone[zone].add(key);
       if(!set.has(key))badLink(name,key,zone);
      }else if(/^https?:/.test(key)){
       ext.add(key);if(/^https?:\/\/(?:www\.)?finalvit\.com\//i.test(key))badLink(name,key,zone+' live');
      }
    }
    for(const [zone,expected] of Object.entries(row.expected)){
      const rendered=new Set(row.links.filter(([s])=>s===zone).map(([,dest])=>norm(dest)));
      for(const path of expected){
        const target=new URL(path,shop).pathname;
        if(!rendered.has(target))badLink(name,target,zone+' missing publication');
      }
    }
    byPath[name]=[l,row.hcount,row.fcount,row.mainSize,row.lang];
    if(!pay&&Object.keys(byPath).length%50===0)console.log('checked',Object.keys(byPath).length,'issues',errors.length,'missing links',bad.size);
   }
   if(previous&&!process.argv.includes('--core')){
    const after=new Set(Object.values(byZone).flatMap(routes=>[...routes]));
    for(const k of new Set(Object.values(previous.links).flat()))if(!after.has(k))warnings.push([k,'no longer referenced']);
   }
   const report={metrics,paths:Object.keys(byPath).length,links:Object.fromEntries(Object.entries(byZone).map(([z,s])=>[z,[...s].sort()])),external:[...ext],bad:[...bad.values()],disabled:[...disabled.values()],warnings,errors,failures,byPath};
   const stem=legacy?'legacy':process.argv.includes('--core')?'core':'all';
   fs.writeFileSync(path.join(__dirname,stem+'-links.json'),JSON.stringify(report,null,2));
   console.log(stem,report.paths,'head,footer,main,meta',Object.values(byZone).map(s=>s.size),'external',ext.size,'bad',bad.size,'disabled',disabled.size,'warn',warnings.length,'issues',errors.length,'failures',failures.length);
   for(const a of ['bad','disabled','warnings','errors','failures'])if(report[a].length)console.log(a,report[a].slice(0,5));
   if(!legacy){assert(!errors.length);assert(!failures.length);assert(!bad.size);assert(!disabled.size)}
 }catch(e){console.error('failure',e.name,e.stack?.match(/routes\.cjs:\d+/)?.[0],events.slice(-5),failures.slice(0,4));throw e}
 finally{await close()}
}
run().then(()=>process.exit(0)).catch(e=>{console.error(e.message.slice(0,180));process.exit(1)});
