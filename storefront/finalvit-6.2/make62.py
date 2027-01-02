from routes62 import *
for name in ['checkout/index.html','nl/afrekenen/index.html']:
 p=Path('web')/name
 emit(p,p.read_text().replace('href="/v6-0/nl/"','href="/nl/"').replace('href="/v6-0/"','href="/"'))
js=src('winkel/shop.js')
head=text('header61.js').replace('/v6-0','')
foot=text('footer62.js').replace("const base='/v6-0'","const base=''")
j=src('winkel/journey.js')
bind=j[j.index('let navController;'):j.index('const jbtn=')]
give('winkel/journey.js',j.replace('href="/v6-0','href="'))
give('winkel/proef.js',src('winkel/proef.js').replace(' · Preview 6.0',''))
give('integration.js',src('integration.js').replace("base:'/v6-0'","base:''"))
give('layout.js',src('layout.js').replace("base='/v6-0'","base=''").replace('FinalVit · 6.1','FinalVit · 6.2')+'\n'+head+'\n'+foot)
give('layout.css',src('layout.css').split('\n/* FinalVit shop header.',1)[0]+'\n'+'\n'.join(text(x) for x in ['header61.css','home61.css','adjust.css','footer62.css','extras62.css']))
js=js[:js.index("\n'use strict';",40)]+js[js.index('// FinalVit 6.1.'):]
js=js.replace('/v6-0','').replace(' · Preview 6.1','').replace('6.1 · Testwinkel','FinalVit').replace('6.1 · Test shop','FinalVit').replace('Proefwinkel 6.1','FinalVit').replace('Preview 6.1','FinalVit')
js=once(js,'function loaded(){',"""function cleanLinks62(root){
 for(const a of root.querySelectorAll('a[href^="/v6-0/"]')){
   const path=a.getAttribute('href').slice(5);
   if(!path.startsWith('//')&&!path.includes('\\\\'))a.setAttribute('href',path);
 }
}
function loaded(){
 cleanLinks62(document);""")
js=js.replace("if(!a||a.matches('a[data-server45],a[data-wwk-profile]'))","if(!a||a.matches('a[data-server45],a[data-wwk-profile],a[data-fv62-external]'))")
js=once(js," if(!target.closest('.e-search-form'))$('#suggest').hidden=true;", " if(!target.closest('#fh-search-panel,.e-search-form')&&$('#suggest'))$('#suggest').hidden=true;")
js=once(js,"   v=FV.aliases[v];","   v=FV.aliases[v];if(v==='/nl/winkel/')v='/nl/producten/';")

js=once(js,' params=new URLSearchParams(q);',""" params=new URLSearchParams(q);
 const legacyTaste=params.get('attribute_pa_smaak')||params.get('attribute_pa_taste');
 if(legacyTaste){
  const taste=legacyTaste.replace(/\\/$/,'');
  const actual=FV.goods[v]||FV.goods[FV.aliases[v]];
  if(actual?.variants?.some(x=>x.taste===taste)){
   params.delete('attribute_pa_smaak');params.set('attribute_pa_taste',taste);
   history.replaceState(null,'',v+'?'+params+location.hash)
  }
 }""")
js=js.replace('prefix46+v+location.search)','prefix46+v+location.search+location.hash)').replace('location.replace(prefix46+v);return','location.replace(prefix46+v+location.search+location.hash);return')
js=once(js,' window.scrollTo(0,0);\n if(params.has',""" try{window.FVFoot62(source56,nl?'nl':'en')}catch(e){console.error('FinalVit footer',e.name)}
 cleanLinks62(document);
 const consent=document.getElementById('fv60-panel');
 if(consent)document.querySelector('body>footer')?.before(consent);
 window.scrollTo(0,0);
 if(location.hash==='#reviews')document.querySelector('[data-wwk-product],#fv61-reviews')?.scrollIntoView();
 else if(/^#[A-Za-z][A-Za-z0-9_-]{0,80}$/.test(location.hash))document.getElementById(location.hash.slice(1))?.scrollIntoView();
 if(params.has""")
# Without the version prefix, avoid intercepting protocol-relative or external links.
js=js.replace("href?.startsWith(prefix46+'/')?", "href?.startsWith('/')&&!href.startsWith('//')&&!href.includes('\\\\')?")
give('winkel/shop.js',js)
give('trail.js',src('trail.js').replace("const bar=document.querySelector('body>.fv-preview');","const bar=document.querySelector('body>.fv-preview,body>footer');"))
# The checkout only needs the public search index, not the 22MB storefront bundles.
mini={k:fv[k] for k in ['headers','footers','order','names','groups']}
mini['goods']={path:{k:v for k,v in p.items() if k in ['id','name','path','group','terms','price','sku','cardImage','variants','images','visibility','taste']} for path,p in fv['goods'].items()}
data='window.FV='+json.dumps(mini,separators=(',',':'),ensure_ascii=False)+';\n'
pay=text('pay62.js').replace('/*NAV*/',bind)+'\n'
ts=src('test.js').replace("const base='/v6-0/'","const base='/'").replace("title+' · FinalVit 6.1'","title+' · FinalVit'").replace("https://mijn.finalvit.com/proef-60/winkel.php","https://mijn.finalvit.com/finalvit-winkel.php")
ts=once(ts,"if(badge)badge.textContent='6.1 · '+(auditCode?t('Testbeheer','Test controls'):t('Privéproef','Private preview'));","if(badge)badge.remove();")
ts=once(ts,' FVLayout60.checkout(s?editorial56:null,lang());',""" FVLayout60.checkout(s?editorial56:null,lang());
 try{window.FVPay62(s?editorial56:null,lang(),cart,nav)}catch(e){console.error('FinalVit checkout navigation',e.name)}
""")
ts=once(ts,"async function rpc(act,data={}){","let signingIn62=false;\nasync function rpc(act,data={}){")
ts=once(ts,"auditCode=null;entryOrder=focus||entryOrder;reenter();login();","""auditCode=null;entryOrder=focus||entryOrder;
   if(reenter()){
    signingIn62=true;
    setTimeout(()=>{if(signingIn62){signingIn62=false;login()}},12000);
   }else login();""")
ts=once(ts,"}catch(e){if(!s)login();throw e}","}catch(e){if(!s&&!signingIn62)login();throw e}")
ts=once(ts,"function warn(e){","function warn(e){\n if(signingIn62)return;")
ts=ts.replace("nav.querySelector('[data-act=\"lang\"]')?.focus", "document.querySelector('#fv61-header .lang-active')?.focus")
give('test.js',data+pay+'\n'+ts)
give('test.css',src('test.css')+'\nbody:not(.fv-checkout62)>header,body:not(.fv-checkout62)>footer,body:not(.fv-checkout62)>main#root{visibility:hidden}\n')
for f in d.rglob('*.js'):
 if not (live/f.relative_to(d)).is_file() or f.read_bytes()!=(live/f.relative_to(d)).read_bytes():
  subprocess.run(['node','--check',str(f)],check=True)
print('62 ready')
