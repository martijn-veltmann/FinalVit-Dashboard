const {setup}=require('./fixture.cjs'),fs=require('fs'),assert=require('node:assert/strict');(async()=>{
for(const [w,route] of [[320,'/nl/merk/green-pasture/'],[1366,'/brand/green-pasture/']]){
const {p,open,close,failures}=await setup({width:w,height:844});try{
await open(route);
const fav=p.locator('.fc-fav').first();await fav.click();assert.equal(await fav.getAttribute('aria-pressed'),'true');
if(await p.locator('.fc-more').count()){await p.locator('.fc-more summary').click();assert.equal(await p.locator('.fc-more').evaluate(el=>el.open),true);await p.locator('.fc-more summary').click()}
await p.locator('#available').click();assert(new URL(p.url()).searchParams.has('stock'));
await p.locator('#sorting').selectOption('asc');assert.equal(new URL(p.url()).searchParams.get('sort'),'asc');
await p.locator('li.fc-compact [data-act="quick"]').first().click({timeout:4200});await p.locator('#sheet[open]').waitFor({timeout:4500});assert(!failures.length);console.log('OK',w,route)
}finally{await close()}}})().then(()=>process.exit(0)).catch(e=>{console.log(e.message);process.exit(1)})
