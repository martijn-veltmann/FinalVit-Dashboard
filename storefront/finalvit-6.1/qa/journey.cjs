'use strict';
// Homepage journey across public store routes, always through local interception.
const {setup}=require('./fixture.cjs');
const assert=require('node:assert/strict');
const cases=process.argv[2]?[[process.argv[2],Number(process.argv[3]||1440)]]:[['en',1440],['nl',390],['nl',1440],['en',320]];
function catalog(){
 const bag={}; require('node:vm').runInNewContext(require('node:fs').readFileSync(__dirname+'/../live/winkel/FV.js','utf8'),{window:bag});
 return bag.FV;
}
const source=catalog(),bottles=['11838','11853','10744','10726','11829'],pins=['11838','10726','11829'],variants={'10726':'10739','11829':'11834'};
function product(id,l){
 const path=source.groups[id][l],item=source.goods[path],variant=variants[id];
 return variant?item.variants.find(v=>v.group===variant):item;
}
async function run([lang,width]){
 const nl=lang==='nl',other=nl?'en':'nl';
 const {p,open,close,shop,failures}=await setup({width,height:width<500?760:900});
 const loc=s=>p.locator(s).first(),wait=async s=>loc(s).waitFor(),click=async s=>loc(s).click();
 const fit=async()=>assert(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+2),'document overflow');
 const home=async l=>{
    await wait('article.fv61-home .hero .primary');await wait('#fv61-header .fh-logo');
    assert.equal(new URL(p.url()).pathname,l==='nl'?'/v6-0/nl/':'/v6-0/');
    assert.equal(await p.evaluate(()=>document.documentElement.lang.slice(0,2)),l);
    await fit();
 };
 const bag=async l=>{
    const area=p.locator('dialog[open] .j-bag');
    await area.waitFor();
    assert.equal(await area.locator('[data-qty="11838"]').inputValue(),'1');
    assert.equal(await area.locator('.j-subtotal').getAttribute('data-cart-subtotal'),'4450');
    assert.equal(await area.locator('#destination,.j-total').count(),0);
    const target=new URL(await area.locator('.j-primary').getAttribute('href'),p.url());
    assert.equal(target.pathname,l==='nl'?'/v6-0/nl/afrekenen/':'/v6-0/checkout/');
    assert.deepEqual([...target.searchParams.keys()],['cart']);
    assert.deepEqual(JSON.parse(target.searchParams.get('cart')),{'11838':1});
    await fit();
 };
 const closeDialog=async()=>{await p.keyboard.press('Escape');await p.locator('dialog[open]').waitFor({state:'detached'})};
 const toggleLikes=async()=>{
    if(await loc('.fh-liked').isVisible())await click('.fh-liked');
    else{await click('.fh-burger .elementor-menu-toggle');await click('.fh-wish-mobile')}
    await wait('#sheet[open] .fv61-wishrow');await fit();
 };
 const saved=async expected=>{
    const control=loc('.card [data-fv61-save]');
    assert.equal(await control.getAttribute('data-fv61-save'),'11838');
    assert.equal(await control.getAttribute('aria-pressed'),String(expected));
    assert.equal(await loc('[data-fv61-likes]').textContent(),expected?'1':'0');
 };
 let stage='open';
 try{
    await open(nl?'/nl/':'/');p.setDefaultTimeout(4000);
    await home(lang);
    await p.locator('.hero .mountains').evaluate(n=>n.decode());
    for(const [sel,ids] of [['.pin',pins],['.bottle',bottles]]){
      const links=p.locator('article.fv61-home .hero a'+sel);
      assert.equal(await links.count(),ids.length,sel);
      for(const [i,id] of ids.entries()){
        stage=sel+' '+id;
        const expected=product(id,lang),link=links.nth(i);
        const path='/v6-0'+expected.path;
        assert.equal(await link.getAttribute('href'),path);
        if(variants[id]){
          const flavour=id==='10726'?(nl?'Chocolade':'Chocolate'):(nl?'Neutraal':'Neutral');
          assert((await link.getAttribute('aria-label')).endsWith(' - '+flavour));
          if(sel==='.pin')assert((await link.locator('span').textContent()).endsWith(' - '+flavour));
        }
        await link.click();
        await wait('.fv-add button:visible');
        const target=new URL(p.url());assert.equal(target.origin,shop);
        assert.equal(target.pathname+target.search,path);
        if(variants[id])assert.equal(await loc('#pa_taste').inputValue(),expected.taste);
        await fit();
        stage+=' return';
        await click('#fv61-header .fh-logo');await home(lang);
      }
    }
    stage='CTA';
    const cta=loc('.hero .primary'),dest=nl?'/v6-0/nl/merk/green-pasture/':'/v6-0/brand/green-pasture/';
    assert.equal(await cta.getAttribute('href'),dest);await cta.click();await wait('#shop-main h1');
    assert.equal(new URL(p.url()).pathname,dest);assert.equal(await p.locator('article.fv61-home').count(),0);
    await fit();await click('#fv61-header .fh-logo');await home(lang);
    stage='favourite';
    await saved(false);await click('.card [data-fv61-save]');await saved(true);
    await toggleLikes();
    assert.equal(await loc('.fv61-wishrow a').getAttribute('href'),'/v6-0'+product('11838',lang).path);
    await closeDialog();
    stage='quick';
    assert.equal(await loc('.card [data-act=quick]').getAttribute('data-key'),'11838');
    await click('.card [data-act=quick]');await bag(lang);await closeDialog();
    stage='language';
    await click('#fv61-header .lang-active');await click('.lang-dropdown a:not(.active)');await home(other);
    await saved(true);await p.reload({waitUntil:'domcontentloaded'});await home(other);await saved(true);
    stage='remove favourite';
    await toggleLikes();
    assert.equal(await loc('.fv61-wishrow a').getAttribute('href'),'/v6-0'+product('11838',other).path);
    await click('.fv61-wishrow [data-fv61-save]');await saved(false);await closeDialog();
    stage='checkout';
    await click('#fv61-header .fv-cart');await bag(other);await click('dialog[open] .j-bag .j-primary');await wait('#ship-fields');
    assert.equal(new URL(p.url()).pathname,other==='nl'?'/v6-0/nl/afrekenen/':'/v6-0/checkout/');
    assert.equal(await p.inputValue('#destination'),'');assert.equal(await p.inputValue('[data-qty="g11838"]'),'1');
    await fit();assert.deepEqual(failures,[]);
    console.log('OK',lang,width,'3 hotspots, 5 bottles, variants, CTA, favourites, quick add, language, reload, cart and checkout.');
 }catch(e){
    console.error('FAIL',lang,width,stage,e.name,e.stack?.match(/journey\.cjs:\d+/)?.[0], e.code==='ERR_ASSERTION'?e.message.split('\n')[0].slice(0,95):'',failures);
    throw e;
 }finally{await close()}
}
(async()=>{for(const scenario of cases)await run(scenario)})().then(()=>process.exit(0)).catch(e=>{console.error(e.stack?.match(/journey\.cjs:\d+/)?.[0]);process.exit(1)});
