from pathlib import Path
import json,re,shutil,subprocess,hashlib
from urllib.parse import unquote,quote
d=Path('web/v6-0')
live=Path('live')
def src(f):return (live/f).read_text()
def text(f):return Path(f).read_text()
def emit(f,s):
 p=Path(f);p.parent.mkdir(parents=True,exist_ok=True)
 p.write_text(s)
def give(f,s):emit(d/f,s)
def once(s,part,new):
 if s.count(part)!=1:raise ValueError((part,s.count(part)))
 return s.replace(part,new)
if not (live/'winkel/FV.js').is_file() or not (Path('original-portal/proef-60')/'winkel.php').is_file():
 raise SystemExit('De private basisbestanden voor winkel en portaal ontbreken.')
if Path('web').exists() or Path('portal').exists():
 raise SystemExit('Gebruik een schone werkmap zonder web/ of portal/.')
shutil.copytree(live,d)
fv=json.JSONDecoder().raw_decode(src('winkel/FV.js').split('window.FV=',1)[1])[0]
paths={quote('/'+str(p.relative_to(live))[:-10],safe="/-_.~%"):p for p in live.rglob('index.html')}
assert len(paths)==489
def fname(path):
 assert not path.startswith('//') and '..' not in path and '\\' not in path and path.endswith('/') and '?' not in path
 return Path('web')/unquote(path.lstrip('/'))/'index.html'
legacy={a:b for a,b in fv['aliases'].items() if a not in paths and b in paths and '?' not in a}
assert not any(fname(s) in [Path('web')/p.relative_to(live) for p in paths.values()] for s in legacy)
print('pages:',len(paths),'aliases:',len(legacy))
def portal():
 here=Path('original-portal/proef-60')
 def put(f,s):emit(Path('portal/proef-60')/f,s)
 for name in ['editor.js','layout-editor.js','websites.php']:
  s=(here/name).read_text().replace('new.finalvit.com/v6-0','new.finalvit.com').replace('Vrijgeven in 6.0','Publiceren op new.finalvit.com').replace('Vrijgegeven in 6.0','Gepubliceerd op new.finalvit.com').replace('testwinkel 6.0','new.finalvit.com').replace('Naar testwinkel','Bekijk website')
  if name=='websites.php':
   s=once(s,'name="store" content="<?=$store?>"','name="store" content="<?=$origin?>"')
   # Force fresh editor JS after a change, even with a week-long browser cache.
   for key in ['editor.js','layout-editor.js']:
    digest=hashlib.sha256((Path('portal/proef-60')/key).read_bytes()).hexdigest()[:12]
    s=once(s,'src="'+key+'"','src="'+key+'?asset='+digest+'"')
  s=s.replace('Alleen FinalVit · proef 6.0','new.finalvit.com').replace('Proefversie ','Revisie ').replace('Proefwinkel · versie ','new.finalvit.com · revisie ').replace('Testwinkel · versie ','new.finalvit.com · revisie ')
  s=s.replace('Dit voorbeeld toont de indeling. Controleer de werking na vrijgave in de testwinkel. Bij het afrekenen blijft de navigatie compact.','Dit voorbeeld toont de indeling. Bekijk na publicatie het menu en de footer op de website en bij het afrekenen.')
  s=s.replace('Externe links zijn uitgeschakeld in de proefwinkel.','De bestaande profielen van Facebook, Instagram, TikTok en YouTube openen in een nieuw tabblad. Behoud de platformnaam als label.')
  s=s.replace('Externe link · uit in de proef','Externe link').replace('Uitgeschakeld in de proefwinkel','Alleen bekende bestemmingen in de footer')
  s=s.replace('Open de vrijgegeven pagina in de testwinkel.','Bekijk de gepubliceerde pagina op new.finalvit.com.').replace('Je geeft de twee taalversies samen vrij in de afgeschermde proefwinkel.','Je publiceert beide talen tegelijk op new.finalvit.com.')
  s=s.replace('href="./" class="brand"', 'href="../?kanalen=websites&amp;website=new.finalvit.com" class="brand"')
  put(name,s)
 # Reuse both existing session handlers. The small public entry points only delegate.
 emit('portal/finalvit-winkel.php',"<?php\ndeclare(strict_types=1);\nrequire __DIR__.'/proef-60/winkel.php';\n")
 emit('web/winkel.php',"<?php\ndeclare(strict_types=1);\nrequire __DIR__.'/v6-0/winkel.php';\n")
 s=(here/'winkel.php').read_text()
 s=s.replace('https://new.finalvit.com/v6-0/winkel.php','https://new.finalvit.com/winkel.php')
 s=s.replace("fetch('winkel.php'","fetch('/proef-60/winkel.php'").replace('href="../login.php"','href="/login.php"')
 s=s.replace('FinalVit openen · Holomed','FinalVit').replace('body{margin','[hidden]{display:none!important}body{margin')
 s=s.replace('<body><main>', '<body><main hidden>').replace('Winkel openen…</h1>', 'FinalVit</h1>').replace('Holomed controleert je aanmelding.</p>','</p>')
 s=s.replace("title.textContent=t('Winkel openen…','Opening FinalVit…');","title.closest('main').hidden=true;")
 s=s.replace('link.hidden=false;waiting=true;', "title.closest('main').hidden=false;link.hidden=false;waiting=true;")
 s=s.replace('retry.hidden=false;', "title.closest('main').hidden=false;retry.hidden=false;")
 s=s.replace('</main>\n<script','</main><noscript>Schakel JavaScript in om de winkel te bekijken.</noscript>\n<script')
 put('winkel.php',s)
 s=src('winkel.php')
 php=s[:s.index('(() => {')]
 # An authenticated visit may return only to known static pages on this host.
 r=json.dumps(sorted(set(paths)|set(legacy)),separators=(',',':'),ensure_ascii=True)
 s=php+"""(() => {
 let next='/nl/';
 try{
   const saved=JSON.parse(sessionStorage.getItem('fv60-back')||'null');
   sessionStorage.removeItem('fv60-back');
   if(saved&&saved.until>Date.now()&&typeof saved.url==='string'&&saved.url.length<=8192){
     const u=new URL(saved.url,location.origin);
     const path=u.pathname.replace(/^\\/v6-0\\//,'/');
     if(u.origin===location.origin&&new Set("""+r+""").has(path)){
       const q=new URLSearchParams();
       for(const [k,v] of u.searchParams){
        if(['cart','order','attribute_pa_taste','attribute_pa_smaak','tab','items','page','sort','edit','stock','q','country','id'].includes(k))q.set(k,v);
       }
       next=path+(q.size?'?'+q:'')+(/^#[A-Za-z][A-Za-z0-9_-]{0,80}$/.test(u.hash)?u.hash:'');
     }
   }
   sessionStorage.setItem('fv60-attempt',String(Date.now()));
 }catch{}
 location.replace(next);
})();
</script></html>
"""
 assert s.startswith(src('winkel.php')[:src('winkel.php').index('(() => {')])
 give('winkel.php',s)
portal()
def shell(p):
 s=p.read_text()
 s=s.replace('<base href="/v6-0/">','').replace(' · 6.0</title>','</title>').replace('https://new.finalvit.com/v6-0/','https://new.finalvit.com/')
 s=re.sub(r'((?:href|src)=")(?=[a-zA-Z0-9_.-]+(?:/|\.css"|\.js"))',r'\1/v6-0/',s)
 if 'id="fvlogin"' in s:
  s=s.split('<body>')[0]+'<body><main id="fvlogin" hidden><section><h1>FinalVit</h1><p role="status" id="accessNote"></p></section></main><noscript>'+('Schakel JavaScript in om de winkel te bekijken.' if 'lang="nl"' in s else 'Please enable JavaScript to view the shop.')+'</noscript></body></html>'
  static=json.loads(re.search('id="storeAssets">(.+?)</script>',s)[1])
  preload=''.join('<link rel="preload" as="script" href="'+x+'">' for x in static['js'] if x.endswith(('/FV.js','/FVstyles.js')))
  s=s.replace('</head>',preload+'</head>')
 else:
  assert 'test.js' in s
  s=re.sub(r'<span>6\.0 · [^<]+</span>','',s)
  s=re.sub(r'<main id="root" class="wrap">.+?</main>',r'<main id="root" class="wrap"></main>',s)
  s=s.replace('<body>','<body class="fv-checkout62">').replace('<header><div','<header hidden><div')
  s=s.replace('<footer class="wrap">','<footer class="wrap" hidden>')
 return s
for a,p in paths.items():emit(fname(a),shell(p))
for a,b in legacy.items():emit(fname(a),shell(paths[b]))
emit('route-map.json',json.dumps({'direct':sorted(paths),'aliases':legacy},indent=1))
# Enter the old bookmarks without adding a versioned item to history.
norm="""const originalPath=location.pathname;
 if(originalPath.startsWith('/v6-0/')){
   const clean=originalPath.slice(5);
   if(clean.startsWith('/')&&!clean.startsWith('//'))history.replaceState(history.state,'',clean+location.search+location.hash);
 }
 """
for name in ['shop-meta.js','checkout-meta.js']:
 s=src(name).replace("const base=location.origin+'/v6-0',",norm+"const base=location.origin,").replace("location.pathname==='/v6-0/","location.pathname==='/")
 give(name,s)
s=src('boot.js')
s=s[:s.index(' const banner=')]+""" const wrapper=document.getElementById('fvlogin');
 if(wrapper)wrapper.hidden=true;
 const title=document.querySelector('#fvlogin h1');
 title.textContent='FinalVit';
 const onError=()=>{wrapper.dataset.failure='1';wrapper.hidden=false};
 const here=()=>location.pathname+location.search+location.hash;
"""+s[s.index('const portal60='):]
s=s.replace("https://mijn.finalvit.com/proef-60/winkel.php","https://mijn.finalvit.com/finalvit-winkel.php")
s=s.replace('openWithHolomed(location.pathname','openWithHolomed(here()').replace('const retry=()=>{note','const retry=()=>{onError();note')
s=s.replace("title.textContent=t('Open FinalVit','FinalVit openen');","onError();")
s=re.sub(r"\s+note.textContent=t\('(?:Checking your session|Preparing your shop)[^\n]+",'',s)
give('boot.js',s)
give('access.css',src('access.css')+'\n#fvlogin:not([data-failure]){display:none!important}body:has(#fvlogin:not([data-failure])){background:#fbfaf4}\n')
