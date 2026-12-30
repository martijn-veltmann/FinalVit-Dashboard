"use strict";
// Native shell and actual catalogue scripts, with synthetic JSON in an offline browser.
const assert=require("node:assert/strict"),fs=require("node:fs"),path=require("node:path");
const {chromium}=require("playwright-core");
const origin="https://portal.example.invalid";
const html=fs.readFileSync("index.html","utf8");
assert.equal((html.match(/v0\.7\.0-rc\.40/g)||[]).length,2);
assert.ok(fs.readFileSync("portal-view.php","utf8").includes("v0.7.0-rc.40"));
const chrome=process.env.CHROME_BIN||["/usr/bin/google-chrome","/usr/bin/google-chrome-stable","/usr/bin/chromium"].find(f=>fs.existsSync(f));
const channel={id:"finalvit",name:"FinalVit",type:"woocommerce",domain:"finalvit.com"};
const product={id:"sample",name:"Proefartikel",type:"variable",source_ids:[1],source_locale:"nl",brand:"Holomed",
 flags:[],lifecycle:{state:"active"},channels:["finalvit"],languages:["nl","en"],unit_count:2};
const units=["Kaneel","Sinaasappel"].map((name,i)=>({
 id:"sample-"+i,sku:"FV-00"+i,name,physical:i?null:0,ceiling:i?null:0,threshold:3,groupLimit:12,channelLimit:6,
 linked:!i,freeState:"unknown",source:"manual",asOf:"2026-12-30 12:00:00",free:null
}));
const inventory={groups:{websites:[channel],marketplaces:[],wholesale:[],other:[]},alerts:[],product,can_edit:true,
 units:units.map(u=>({id:u.id,product_id:product.id,quantity:u.physical,sku:u.sku,attributes:[{option:u.name}],
 provenance:{revision:"test",source:u.source,as_of:u.asOf},rule_revision:"test",rules:{},history:[]}))};
const types={".html":"text/html",".css":"text/css",".js":"application/javascript",".woff2":"font/woff2",".svg":"image/svg+xml",".png":"image/png"};
(async()=>{
 const browser=await chromium.launch({executablePath:chrome,headless:true});
 try {
  for(const [width,role,enabled] of [[1440,"admin",true],[390,"admin",true],[768,"member",true],[1440,"admin",false]]){
   const page=await browser.newPage({viewport:{width,height:960},serviceWorkers:"block"});
   const errors=[],posts=[];let calls=0,conflict=false;
   const row={...product,titles:{nl:"Proefartikel",en:"Sample"},units,planned:true,problems:[],selected:[],history:[],
    state:"none",version:0,position:100,source:"fixture"};
   const limits={...row,id:"limits",name:"Verpakkingen",position:101,units:[
    {...units[0],id:"small",sku:"L-01",name:"Klein",physical:14,channelLimit:2,ceiling:2,freeState:"observed",free:9,freeAsOf:"2026-12-29 08:00:00"},
    {...units[0],id:"large",sku:"L-02",name:"Groot",physical:3,ceiling:3,freeState:"review",free:null},
    {...units[0],id:"pack",sku:"L-03",name:"Pak",physical:6,groupLimit:0,ceiling:0,threshold:null,freeState:"observed",free:0,freeAsOf:"2026-12-29 08:00:00"}
   ]};
   page.setDefaultTimeout(4500);
   page.on("pageerror",err=>errors.push(err.message));
   await page.route("**/*",route=>{
    const req=route.request(),url=new URL(req.url()),name=url.pathname.slice(1)||"index.html";
    const json=(data,status=200)=>route.fulfill({status,json:data});
    if(url.origin!==origin){errors.push("external");return route.abort()}
    if(req.method()!=="GET")posts.push(name);
    if(name==="auth-status.php")return json({installed:true,authenticated:true,role,finalvitWorkspace:enabled,name:"Test"});
    if(name==="sales-channels.php")return json({channels:[channel],csrf:"fixture"});
    if(name==="preferences.php")return json({preferences:{}});
    if(name==="catalog.php")return json(url.searchParams.has("id")?
     {detail:{product,units:[],channels:["finalvit"],records:[],texts:[]}}:
     {status:{phase:"complete"},products:[],groups:{own:[channel]},can_edit:role==="admin",trash:[]});
    if(name==="inventory.php")return json(inventory);
    if(name==="finalvit-workspace.php"){
     calls++;
     if(req.method()==="POST"){
      assert.equal(req.headers()["x-holomed-csrf"],"fixture");
      if(conflict)return json({error:"conflict"},409);
      const data=req.postDataJSON();
      assert.equal(data.version,row.version);
      assert.equal(data.id,row.id);
      if(data.action==="edit"){assert.deepEqual(data.units,["sample-0"]);assert.equal(data.position,12)}
      else assert.equal(data.action,"withdraw");
      row.version++;row.selected=data.units||[];row.position=data.position??row.position;
      row.state=data.action==="edit"?"draft":"withdrawn";
      row.history.unshift({version:row.version,state:row.state,at:"2026-12-30 12:30:00"});
      return json({version:row.version});
     }
     return json({products:[row,limits],rights:["view","edit","withdraw"],csrf:"fixture",target:"new.finalvit.com"});
    }
    if(name.endsWith(".php"))return json({},503);
    if(/^[a-z0-9._/-]+$/i.test(name)&&!name.includes("..")&&types[path.extname(name)]&&fs.existsSync(name))
     return route.fulfill({path:name,contentType:types[path.extname(name)]});
    return route.fulfill({status:404,body:""});
   });
   try{
    await page.goto(origin+"/?report=catalog");
    await page.locator(".hc-tabs").waitFor();
    const tab=page.getByRole("tab",{name:"Webshops · FinalVit"});
    if(!enabled||role==="member"){assert.equal(await tab.count(),0);assert.equal(calls,0)}
    else{
     await tab.click();
     await page.getByText("FinalVit · new.finalvit.com").waitFor();
     const find=page.locator(".hf-web input[type=search]");
     await find.fill("absent");assert.equal(await page.locator(".hf-product").count(),0);
     await find.fill("fv-000");
     await page.locator(".hf-product>summary").click();
     const checks=page.locator(".hf-edit input[type=checkbox]");
     await checks.first().check();
     await page.locator(".hf-edit input[type=number]").fill("12");
     assert.equal(await page.locator(".hf-edit tbody tr").count(),2);
     assert.match(await page.locator(".hf-edit tbody tr").first().innerText(),/0/);
     assert.match(await page.locator(".hf-edit tbody tr").last().innerText(),/Onbekend/);
     assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),true);
     assert.match(await page.locator(".hf-product>summary").innerText(),/1 \/ 2 gekozen/);
     if(process.env.FV_SHOTS){
      await page.evaluate(()=>window.scrollTo(0,0));
      await page.waitForTimeout(500);
      await page.screenshot({path:path.join(process.env.FV_SHOTS,width+".png")});
     }
     const stock=page.locator(".hf-stock"),items=stock.locator(".hf-stock-row");
     const signal=key=>stock.locator('[data-signal="'+key+'"]');
     const switchView=name=>page.locator(".hf-switch").getByRole("button",{name,exact:true}).click();
     await switchView("Voorraadcontrole");
     assert.equal(await items.count(),5);
     assert.equal(await stock.locator("form").count(),0);
     assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),true);
     assert.equal(await items.evaluateAll(rs=>rs.every(r=>r.scrollWidth<=r.clientWidth+1&&r.getBoundingClientRect().right<=innerWidth+1)),true);
     if(width===390)assert.equal(await items.first().evaluate(r=>r.children[3].offsetTop>r.children[1].offsetTop),true);
     if(process.env.FV_SHOTS)await page.screenshot({path:path.join(process.env.FV_SHOTS,width+"-stock.png"),animations:"disabled",fullPage:width>600});
     for(const [key,expected] of Object.entries({
      zero:["FV-000"],low:["FV-000","L-01"],capped:["L-01","L-03"],exact:["FV-000","FV-001","L-02"],
      language:["FV-001"],unknown:["FV-001"]
     })){
      await signal(key).click();
      assert.equal(await signal(key).locator("b").innerText(),String(expected.length));
      assert.deepEqual((await items.locator(".hf-identity .hc-muted:first-of-type").allTextContents()).map(s=>s.split(" · ")[0]),expected);
      if(key==="exact")assert.match(await items.last().innerText(),/Controle nodig/);
      if(key==="capped"){
       assert.match(await items.first().innerText(),/2026-12-29 08:00:00 UTC/);
       assert.match(await items.last().innerText(),/Vrij volgens Exact\s+0/);
      }
     }
     await find.fill("fv-000");
     assert.equal(await items.count(),0);
     await stock.getByText("Geen passende artikelen.").waitFor();
     await switchView("Assortiment");
     assert.equal(await checks.first().isChecked(),true);
     assert.equal(await page.locator(".hf-edit input[type=number]").inputValue(),"12");
     assert.equal(posts.filter(p=>p==="finalvit-workspace.php").length,0);
     await page.getByText("Concept opslaan",{exact:true}).click();
     await page.getByText("Concept opgeslagen.",{exact:true}).waitFor();
     assert.equal(await checks.first().isChecked(),true);
     await page.getByText("Voorraadbeheer",{exact:true}).first().click();
     await page.locator(".hi-stock-dialog[open]").waitFor();
     await page.keyboard.press("Escape");
     await page.getByText("Centraal artikel",{exact:true}).click();
     await page.getByText("‹ FinalVit",{exact:true}).click();
     await switchView("Voorraadcontrole");
     await find.fill("sinaasappel");
     await items.getByText("Voorraadbeheer",{exact:true}).click();
     await page.locator(".hi-stock-dialog[open]").waitFor();
     await page.keyboard.press("Escape");
     const beforeBack=calls;
     await items.getByText("Centraal artikel",{exact:true}).click();
     await page.getByText("‹ FinalVit",{exact:true}).click();
     await signal("unknown").waitFor();
     assert.ok(calls>beforeBack);
     assert.equal(await signal("unknown").getAttribute("aria-pressed"),"true");
     assert.equal(await find.inputValue(),"sinaasappel");
     assert.equal(await items.count(),1);
     assert.match(await items.innerText(),/FV-001/);
     await switchView("Assortiment");
     await page.locator(".hf-product>summary").filter({hasText:"Proefartikel"}).click();
     page.once("dialog",d=>d.accept());
     await page.getByText("Concept intrekken",{exact:true}).click();
     await page.getByText("Concept ingetrokken.",{exact:true}).waitFor();
     await checks.first().check();conflict=true;
     await page.getByText("Concept opslaan",{exact:true}).click();
     await page.locator(".hf-web [role=alert]").waitFor();
     assert.equal(row.version,2);
     assert.equal(posts.filter(p=>p==="finalvit-workspace.php").length,3);
    }
    assert.ok(!posts.some(p=>["inventory.php","catalog.php"].includes(p)));
    assert.deepEqual(errors,[]);
    console.log("PASS",width,role,enabled,"workspace requests",calls);
   }catch(error){console.error(errors,await page.locator(".hc-catalog").innerText({timeout:500}).then(s=>s.slice(0,280)).catch(()=>"missing"));throw error}
   finally{await page.close()}
  }
 }finally{await browser.close()}
})().catch(err=>{console.error(err);process.exitCode=1});
