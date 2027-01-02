from pathlib import Path
import json,base64,mimetypes,hashlib,re,os
base=Path(os.environ['FASE60'])
assets=Path(os.environ['FASE44_DIST'])
z=json.loads((base/'release/zones.php').read_text().split("json_decode('")[1].split("',")[0])
catalog=json.loads((base/'release/catalog.php').read_text().split("FV60CAT'\n")[1].split('\nFV60CAT')[0])
articles=[]
for n,label,brand,unit,onhand,held,buffer in [
 ('122114','Collageen poeder 454 g','Great Lakes Wellness','pot',38,4,2),
 ('122163','Collageen poeder 2 × 454 g','Great Lakes Wellness','duopak',None,None,None),
 ('10719','PectaSol citruspectine 454 g','EcoNugenics','pot',21,3,2),
 ('11833','Levertraan 176 ml · Kaneel','Green Pasture','fles',54,5,3),
 ('11834','Levertraan 176 ml · Neutraal','Green Pasture','fles',11,4,2),
 ('11835','Levertraan 176 ml · Sinaasappel','Green Pasture','fles',16,4,2),
 ('11838','Levertraan & boterolie · 120 capsules','Green Pasture','pot',43,6,3),
 ('10739','Levertraan & boterolie · Chocolade','Green Pasture','pot',6,1,1),
 ('10740','Levertraan & boterolie · Kaneel','Green Pasture','pot',18,3,1),
 ('10741','Levertraan & boterolie · Neutraal','Green Pasture','pot',10,0,1),
 ('10711','PectaSol-C · 270 capsules','EcoNugenics','pot',26,5,1),
 ('11640','Biologische kokosolie','Green Pasture','fles',0,0,0),
 ('11850','Essiac kruidenthee','Essiac','fles',None,0,0),
 ('18041','Satisfaction','Enerex','pot',19,2,2),
 ('18058','Sensational Women','Enerex','pot',8,3,1)]:
 p=next(x for x in catalog if x['group']==n)
 src=assets/p['pic'].lstrip('/') if p['pic'].startswith('/assets/') else base/'release'/p['pic'][6:]
 assert src.exists()
 grams,_,price,tiers=z['goods'][n]
 assert price==p['cents']
 articles.append(dict(id=n,code=p['detail'],name=p['name']['nl'],english=p['name']['en'],label=label,parent=p['parent'],brand=brand,unit=unit,stock=onhand,existing=held,buffer=buffer,weight=grams,cents=price,tiers=tiers,vat={k:r['byGroup'].get(n) for k,r in z['rates'].items()},pic='data:'+mimetypes.guess_type(src)[0]+';base64,'+base64.b64encode(src.read_bytes()).decode(),hold=n in ('18041','18058','11850'),pack='122114' if n=='122163' else None))
t=Path('app.html').read_text().replace('##CAT##',json.dumps(articles,separators=(',',':'),ensure_ascii=False)).replace('##LOGO##',(base/'portal/mark.svg').read_text()).replace('##FONT##',base64.b64encode((base/'portal/InterVariable.woff2').read_bytes()).decode()).replace('##OFL##',(base/'portal/OFL-Inter.txt').read_text().replace('--','—'))
Path('assortiment.html').write_text(t)
print('art',len(articles),'html',len(t))
proto=t
assert '<?' not in proto
scripts=re.findall('<script>(.*?)</script>',proto,re.S);assert len(scripts)==1
digest=base64.b64encode(hashlib.sha256(scripts[0].encode()).digest()).decode()
wrapper="""<?php
declare(strict_types=1);
require_once __DIR__.'/sites.php';
hm42_admin();
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){http_response_code(405);exit;}
header("Content-Security-Policy: default-src 'none'; script-src 'sha256-"""+digest+"""'; style-src 'unsafe-inline'; img-src data:; font-src data:; connect-src 'none'; form-action 'none'; frame-ancestors 'none'; base-uri 'none'");
header('Content-Type: text/html; charset=utf-8');
?>
"""
Path('assortiment.php').write_text(wrapper+proto)
