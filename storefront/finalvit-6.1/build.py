from pathlib import Path
import json
import subprocess
import sys
from hashlib import sha256

# Build from the verified private release into a new directory. No network.
if len(sys.argv) != 3:
    raise SystemExit("python3 build.py <private-6.0.2> <new-directory>")
old, new = map(Path, sys.argv[1:])
src = Path(__file__).resolve().parent
manifest = json.loads((src / 'manifest.json').read_text())
for name, expected in manifest['origin'].items():
    if sha256((old / name).read_bytes()).hexdigest() != expected:
        raise SystemExit('Unexpected base file ' + name)
new.mkdir(exist_ok=False)
(new / 'winkel').mkdir()

def give(f,x):
    if sha256(x.encode()).hexdigest()!=manifest['live'][f]:
        raise SystemExit('Unexpected output ' + f)
    (new/f).write_text(x)
    if f.endswith('.js'):
        subprocess.run(['node','--check',str(new/f)],check=True)

def replace(s,x,y):
    if s.count(x)!=1:
        raise ValueError('Unexpected base format')
    return s.replace(x,y)

shop=(old/'winkel/shop.js').read_text()
assert '6.0.1' in shop
shop=shop.replace('6.0.1','6.1')
extend=(src/'home61.js').read_text()+'\n'
shop=replace(shop,'\nfunction render(){','\n'+(src/'header61.js').read_text()+'\n'+extend+'\nfunction render(){')
shop=replace(shop,'\n window.scrollTo(0,0);\n if(params.has','\n try{design61(source56,route56,nl?"nl":"en")}catch(e){console.error("FinalVit page layout",e.name)}\n window.scrollTo(0,0);\n if(params.has')
give('winkel/shop.js',shop)
i=(old/'integration.js').read_text()
give('integration.js',replace(i,'if(root.isConnected)window.FVReviews60.hydrate(root,data,lang);',"""if(root.isConnected){
     window.FVReviews60.hydrate(root,data,lang);
     // Share only the shop aggregate from this existing request. Never publish review content on the event.
     if(!root.closest('#shop-main'))return;
     window.dispatchEvent(new CustomEvent('fv61:rating',{detail:{score:data?.score,count:data?.count}}));
   }"""))
for path in ['test.js','layout.js']:
 text=(old/path).read_text()
 assert text.count('6.0.2')==(2 if path=='test.js' else 1)
 give(path,text.replace('6.0.2','6.1'))
give('layout.css',(old/'layout.css').read_text()+'\n'+(src/'header61.css').read_text()+'\n'+'\n'+(src/'home61.css').read_text()+'\n'+(src/'adjust.css').read_text())
print('Ready',sha256(shop.encode()).hexdigest()[:10])
