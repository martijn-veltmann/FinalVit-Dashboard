from pathlib import Path
src=Path('before')
dest=Path('web/v6-0')
def part(text,start,end,insert):
    i=text.index(start)
    j=text.index(end,i)
    return text[:i]+insert+text[j:]
js=(src/'layout.js').read_text()
assert js.count('FinalVit · 6.3')==2
js=js.replace('FinalVit · 6.3','FinalVit · 6.3.1')
js=part(js,' function enhanceCard(card,saved,t) {',' window.FVCategory63=',Path('cards.js').read_text())
js=part(js,"  const saved=new Set();\n  try{const items=JSON.parse(sessionStorage.getItem('fv61.favourites'));if(Array.isArray(items))items.forEach(k=>saved.add(String(k)))}catch{}\n  for(const card of cards)enhanceCard", " };\n})();",'')
js=js.replace('  const area=root?.querySelector(\'.elementor-widget-wc-archive-products\');',"  if(root)productCards(root,lang.startsWith('nl'));\n  const area=root?.querySelector('.elementor-widget-wc-archive-products');")
assert js.count('if(root)productCards(')==1
(dest/'layout.js').write_text(js)
css=(src/'layout.css').read_text()
css=part(css,'#shop-main.fc63 .woocommerce ul.products li.product{','#shop-main.fc63 .woocommerce .woocommerce-pagination{','')
css='\n'.join(line for line in css.splitlines() if not ('#shop-main.fc63 ' in line and any(k in line for k in ['.fc-photo','.fc-brand','.fc-fav','.fc-compact','.woocommerce-loop-product__','.woocommerce li.product','li.product .woocommerce-loop'])))
(dest/'layout.css').write_text(css+'\n'+Path('cards.css').read_text())

