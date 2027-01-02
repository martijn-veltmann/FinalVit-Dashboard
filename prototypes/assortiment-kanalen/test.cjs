const p=require('playwright-core'),path=require('node:path'),assert=require('node:assert/strict');
(async()=>{
const browser=await p.chromium.launch({executablePath:process.env.CHROMIUM || undefined});
try{
for(const width of [1440,390,1024,320,900]){
const page=await browser.newPage({viewport:{width,height:width>900?960:860}});
page.setDefaultTimeout(2800);
let bad=[];
page.on('pageerror',e=>{bad.push(e.message);console.log('pageerror',e.message)});page.on('console',m=>{if(m.type()==='error')console.log(m.text().slice(0,100))});
await page.route(/^https?:/,r=>{bad.push(r.request().url());r.abort()});
const go=(a,id)=>page.locator('[data-do="'+a+'"]'+(id?'[data-id="'+id+'"]':'')).first().click();
const fill=(k,s)=>page.fill('[name="'+k+'"]',String(s));
const submit=()=>page.locator('dialog button[type=submit]').click();
const screen=async(label)=>{await page.evaluate(()=>Promise.all(Array.from(document.images).map(i=>i.decode())));let o=await page.evaluate(()=>[innerWidth,document.documentElement.scrollWidth]);assert.equal(o[0],o[1],label);if([390,1440,900,320].includes(width))await page.screenshot({path:label+'-'+width+'.png',fullPage:true})}
const check=async k=>assert.equal(await page.locator('.stock .measure:last-child b').innerText(),String(k));
let phase='';
try{
await page.goto('file://'+path.resolve('assortiment.html'));
await page.evaluate(()=>document.fonts.ready);await screen('list');
await go('select','122163');await screen('detail');await check(32);await page.locator('#reserve button').click();await check(30);
await go('link','122114');await check(30);await screen('hold');await go('goChannel','finalvit');await go('tab','stock');await go('send');await check(30);await go('return');await check(32);await go('weight');await fill('grams',530);await submit();await go('link','122163');await go('tab','basic');assert((await page.locator('#detail').innerText()).includes('1060 g'));await screen('basic');
await go('tab','channels');await page.selectOption('#market','DE');await go('price');await fill('price','71,23');await submit();assert((await page.locator('#detail').innerText()).includes('71,23'));await page.selectOption('#market','NL');assert(!(await page.locator('#detail').innerText()).includes('71,23'));
await go('tax');await fill('price','12,5');await submit();await go('assign');await page.locator('[data-target=amznl]').click();await submit();await page.selectOption('#dest','amznl');assert((await page.locator('#detail').innerText()).includes('12,5%'));await screen('channels');
await go('tab','history');await screen('history');
if(width<891)await go('back');
await go('select','11833');await go('link','11834');await check(5);await go('adjust');await fill('count',40);await submit();await check(34);await go('link','11833');await check(46);
if(width<891)await go('back');
await go('new');await fill('sku','GPR-FCOB-CAP-120');await fill('label','Stuk <A>');await fill('brand','Test');await submit();assert((await page.locator('#feedback').innerText()).includes('bestaat al'));await fill('sku','TEST42');await submit();await screen('new');await go('tab','stock');await go('adjust');await fill('count',5);await submit();await check(5);await go('assign');await page.locator('[data-target=finalvit]').click();await submit();await page.locator('#reserve button').click();await check(4);await go('cancel');await check(5);await go('theme');await screen('light');await go('reset');await submit();
assert.equal(await page.locator('.item').count(),15);await page.fill('#q','geen artikel');await go('clear');await page.fill('#q','PectaSol');assert.equal(await page.locator('.item').count(),2);await page.fill('#q','');await go('sort','stock');await go('filter','low');await page.selectOption('#channelFilter','finalvit');await go('info');await go('close');
assert.deepEqual(bad,[]);console.log('OK',width);
} catch(e){console.log(e.message.slice(0,550));await page.screenshot({path:'fail.png'});throw e}
await page.close();
}
}finally{await browser.close()}})().catch(e=>{console.log(e.message.slice(0,1750));process.exit(1)})
