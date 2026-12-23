"use strict";
// Actual browser + bundled MP3, synthetic notification responses only.
// Test user-visible preview, lazy decoding, volume and readiness before server claims.
const assert=require("node:assert/strict"),fs=require("node:fs"),path=require("node:path"),http=require("node:http");
const {chromium}=require("playwright-core");
const root=process.cwd(),chrome=process.env.CHROME_BIN||["/usr/bin/google-chrome","/usr/bin/google-chrome-stable","/usr/bin/chromium"].find(f=>fs.existsSync(f));
if(!chrome)throw Error("Chrome executable missing");
let assetRequests=0,assetFailure="",browser;
const heldAssets=[];
function releaseAssets(){for(const release of heldAssets.splice(0))release()}
const server=http.createServer((req,res)=>{
 const name=new URL(req.url,"http://127.0.0.1").pathname;
 if(name==="/"){
  res.writeHead(200,{"Content-Type":"text/html"});
  res.end('<!doctype html><button id="holomedNoticeButton" hidden>Notificaties</button><span id="holomedNoticeBadge" hidden></span><main><button id="interaction">Activate fixture</button></main><script src="holomed-notifications.js"></script><script>HolomedNotices.start({fetch:window.fetch.bind(window),t:a=>a,language:()=>"nl",active:()=>true,go:()=>{}});</script>');return
 }
 if(name==="/holomed-notifications.js"){res.writeHead(200,{"Content-Type":"application/javascript"});res.end(fs.readFileSync(path.join(root,"holomed-notifications.js")));return}
 if(name==="/assets/audio/cash-register-cha-ching.mp3"){
  assetRequests++;
  if(assetFailure==="network"){res.writeHead(503);res.end();return}
  if(assetFailure==="hold"){heldAssets.push(()=>{res.writeHead(200,{"Content-Type":"audio/mpeg","Cache-Control":"no-store"});res.end(fs.readFileSync(path.join(root,"assets/audio/cash-register-cha-ching.mp3")))});return}
  res.writeHead(200,{"Content-Type":"audio/mpeg","Cache-Control":"no-store"});
  res.end(assetFailure==="decode"?Buffer.from("invalid audio fixture"):fs.readFileSync(path.join(root,"assets/audio/cash-register-cha-ching.mp3")));return
 }
 res.writeHead(404);res.end()
});
async function fixture(initial,{pendingOrder=false,suspendOnClaim=false}={}){
 const context=await browser.newContext(),page=await context.newPage();page.setDefaultTimeout(5000);
 const errors=[],requests=[],claims=[];let prefs={configured:true,types:[],sound:"silent",volume:60,...initial};
 page.on("pageerror",e=>errors.push(e.message));
 await page.addInitScript(()=>{
  window.__audioContexts=[];window.__audioStarts=[];window.__audioDecodes=0;window.__oscillators=0;
  window.setInterval=fn=>{window.__noticeTick=fn;return 1};
  const NativeAudio=window.AudioContext;
  window.AudioContext=class extends NativeAudio{
   constructor(...args){
    super(...args);window.__audioContexts.push(this);
    const decode=this.decodeAudioData.bind(this),source=this.createBufferSource.bind(this),oscillator=this.createOscillator.bind(this);
    this.decodeAudioData=(...args)=>{window.__audioDecodes++;return decode(...args)};
    this.createOscillator=()=>{window.__oscillators++;return oscillator()};
    this.createBufferSource=()=>{
     const node=source(),connect=node.connect.bind(node),start=node.start.bind(node);let gain;
     node.connect=destination=>{gain=destination;return connect(destination)};
     node.start=(...args)=>{start(...args);window.__audioStarts.push({duration:node.buffer.duration,gain:gain.gain.value})};return node
    }
   }
  }
 });
 await page.route("**/notifications.php",async route=>{
  const q=route.request().postDataJSON();requests.push(q);
  if(q.action==="save")prefs={...prefs,configured:true,types:q.types,sound:q.sound,volume:q.volume};
  let count=0;
  if(q.action==="refresh"&&q.sound_ready&&prefs.types.includes("new_order")&&prefs.sound!=="silent"&&prefs.volume>0&&pendingOrder){
   count=1;pendingOrder=false;claims.push(q);
   if(suspendOnClaim){suspendOnClaim=false;await page.evaluate(()=>window.__audioContexts.at(-1).suspend())}
  }
  await route.fulfill({contentType:"application/json",body:JSON.stringify({...prefs,available:true,items:[],unread:0,sound_count:count,order_scan:{status:"waiting"}})})
 });
 const firstResponse=page.waitForResponse(r=>r.url().endsWith("notifications.php"));
 await page.goto("http://127.0.0.1:"+server.address().port+"/");
 await page.waitForFunction(()=>!document.getElementById("holomedNoticeButton").hidden);
 await firstResponse;await page.waitForTimeout(40);
 async function tick(){const before=requests.length;await page.evaluate(()=>window.__noticeTick());for(let i=0;i<50&&requests.length===before;i++)await page.waitForTimeout(20);assert(requests.length>before,"refresh reached fixture");await page.waitForTimeout(40)}
 return {context,page,errors,requests,claims,tick}
}
(async()=>{
 await new Promise(resolve=>server.listen(0,"127.0.0.1",resolve));
 browser=await chromium.launch({executablePath:chrome,headless:true,args:["--no-sandbox","--mute-audio"]});
 // First-time opt-in: no sample download until explicit preview, then retries and cache.
 {
  const c=await fixture({}),{page}=c;assert.equal(assetRequests,0,"no sound asset at startup");
  await page.locator("#holomedNoticeButton").click();const dialog=page.locator(".hn-dialog");
  await dialog.getByRole("button",{name:"Mijn instellingen",exact:true}).click();
  await dialog.getByRole("checkbox",{name:/Nieuwe betaalde bestelling/}).check();
  await dialog.getByRole("combobox",{name:"Geluid bij bestelling",exact:true}).selectOption("register");
  const preview=dialog.getByRole("button",{name:"Beluister geluid",exact:true}),volume=dialog.getByRole("slider",{name:"Geluidsvolume",exact:true});
  await volume.evaluate(el=>{el.value="75";el.dispatchEvent(new Event("input",{bubbles:true}))});
  assetFailure="network";await preview.click();await dialog.getByText(/^Geluid kon niet starten/).waitFor();
  assert.equal(await page.evaluate(()=>window.__audioStarts.length),0);assert.equal(c.claims.length,0);
  assetFailure="decode";await preview.click();await dialog.getByText(/^Geluid kon niet starten/).waitFor();
  assetFailure="";await preview.click();await dialog.getByText("Geluid is op dit apparaat geactiveerd.",{exact:true}).waitFor();
  const first=await page.evaluate(()=>window.__audioStarts.at(-1));assert(first.duration>3.4&&first.duration<3.6,"actual MP3 decoded");assert.equal(first.gain,.75);
  assert.equal(await page.evaluate(()=>window.__oscillators),0,"register has no synthesized fallback");
  const reads=assetRequests,decodes=await page.evaluate(()=>window.__audioDecodes);
  await preview.click();await dialog.getByText("Geluid is op dit apparaat geactiveerd.",{exact:true}).waitFor();
  assert.equal(assetRequests,reads,"decoded sample cached");assert.equal(await page.evaluate(()=>window.__audioDecodes),decodes);
  await volume.evaluate(el=>{el.value="0";el.dispatchEvent(new Event("input",{bubbles:true}))});assert(await preview.isDisabled());
  await dialog.getByRole("button",{name:"Mijn voorkeuren opslaan",exact:true}).click();await dialog.getByText("Jouw voorkeuren zijn opgeslagen.",{exact:true}).waitFor();
  await dialog.getByRole("button",{name:"Sluiten",exact:true}).click();await c.tick();assert.equal(c.requests.at(-1).sound_ready,false,"zero volume does not claim");
  await page.locator("#holomedNoticeButton").click();await dialog.getByRole("button",{name:"Mijn instellingen",exact:true}).click();
  await dialog.getByRole("combobox",{name:"Geluid bij bestelling",exact:true}).selectOption("silent");assert(await preview.isDisabled());
  await dialog.getByRole("button",{name:"Mijn voorkeuren opslaan",exact:true}).click();await dialog.getByText("Jouw voorkeuren zijn opgeslagen.",{exact:true}).waitFor();
  await dialog.getByRole("button",{name:"Sluiten",exact:true}).click();await c.tick();assert.equal(c.requests.at(-1).sound_ready,false,"silent does not claim");
  assert.deepEqual(c.errors,[]);await c.context.close()
 }
 // A held audio download cannot block notifications or opening/saving preferences.
 {
  const c=await fixture({types:["new_order"],sound:"register",volume:60},{pendingOrder:true}),{page}=c;
  assetFailure="hold";const requested=page.waitForRequest(r=>r.url().endsWith("cash-register-cha-ching.mp3"));
  await page.locator("#interaction").click();await requested;await c.tick();
  assert.equal(c.requests.at(-1).sound_ready,false);assert.equal(c.claims.length,0);
  await page.locator("#holomedNoticeButton").click();const dialog=page.locator(".hn-dialog");
  await dialog.getByRole("button",{name:"Mijn instellingen",exact:true}).click({timeout:1000});
  await dialog.getByRole("button",{name:"Mijn voorkeuren opslaan",exact:true}).click({timeout:1000});
  await dialog.getByText("Jouw voorkeuren zijn opgeslagen.",{exact:true}).waitFor({timeout:1000});
  assert.equal(c.claims.length,0,"pending audio did not claim order sound");
  assetFailure="";releaseAssets();await page.waitForFunction(()=>window.__audioDecodes>0);await page.waitForTimeout(100);
  await dialog.getByRole("button",{name:"Sluiten",exact:true}).click();await c.tick();
  await page.waitForFunction(()=>window.__audioStarts.length===1);assert.equal(c.claims.length,1);
  assert.deepEqual(c.errors,[]);await c.context.close()
 }
 // Closing a still-loading preview prevents surprise playback after the dialog closes.
 {
  const c=await fixture({}),{page}=c;await page.locator("#holomedNoticeButton").click();const dialog=page.locator(".hn-dialog");
  await dialog.getByRole("button",{name:"Mijn instellingen",exact:true}).click();
  await dialog.getByRole("combobox",{name:"Geluid bij bestelling",exact:true}).selectOption("register");
  assetFailure="hold";const requested=page.waitForRequest(r=>r.url().endsWith("cash-register-cha-ching.mp3"));
  await dialog.getByRole("button",{name:"Beluister geluid",exact:true}).click();await requested;
  await dialog.getByRole("button",{name:"Sluiten",exact:true}).click();assetFailure="";releaseAssets();
  await page.waitForFunction(()=>window.__audioDecodes>0);await page.waitForTimeout(100);
  assert.equal(await page.evaluate(()=>window.__audioStarts.length),0,"cancelled preview never starts");
  await page.locator("#holomedNoticeButton").click();await dialog.getByRole("button",{name:"Mijn instellingen",exact:true}).click();
  await dialog.getByRole("combobox",{name:"Geluid bij bestelling",exact:true}).selectOption("register");
  await dialog.getByRole("button",{name:"Beluister geluid",exact:true}).click();
  await page.waitForFunction(()=>window.__audioStarts.length===1);assert.deepEqual(c.errors,[]);await c.context.close()
 }
 // Existing subscriber: asset failure must not consume a server-side one-time claim.
 {
  const c=await fixture({types:["new_order"],sound:"register",volume:60},{pendingOrder:true}),{page}=c;
  assert.equal(c.requests[0].sound_ready,false);assetFailure="network";
  await page.locator("#interaction").click();await page.waitForTimeout(100);await c.tick();
  assert.equal(c.requests.at(-1).sound_ready,false);assert.equal(c.claims.length,0);
  assetFailure="";await page.locator("#interaction").click();await page.waitForFunction(()=>window.__audioDecodes>0);await page.waitForTimeout(100);await c.tick();
  await page.waitForFunction(()=>window.__audioStarts.length===1);assert.equal(c.claims.length,1);
  await c.tick();assert.equal(await page.evaluate(()=>window.__audioStarts.length),1,"same claim not replayed");
  assert.deepEqual(c.errors,[]);await c.context.close()
 }
 // Suspension between readiness and response: keep a pending local sound until resumed.
 {
  const c=await fixture({types:["new_order"],sound:"register",volume:40},{pendingOrder:true,suspendOnClaim:true}),{page}=c;
  await page.locator("#interaction").click();await page.waitForFunction(()=>window.__audioDecodes>0);await page.waitForTimeout(100);await c.tick();
  assert.equal(c.claims.length,1);assert.equal(await page.evaluate(()=>window.__audioStarts.length),0);
  await page.locator("#interaction").click();await page.waitForFunction(()=>window.__audioStarts.length===1);
  assert(Math.abs(await page.evaluate(()=>window.__audioStarts[0].gain)-.4)<.00001);await c.tick();assert.equal(await page.evaluate(()=>window.__audioStarts.length),1);
  assert.deepEqual(c.errors,[]);await c.context.close()
 }
 console.log("notification audio smoke: ok")
})().catch(err=>{console.error(err);process.exitCode=1}).finally(async()=>{releaseAssets();if(browser)await browser.close();await new Promise(resolve=>server.close(resolve))});
