"use strict";
// Real browser test of the actual portal HTML/CSS and its API contract.
// All API responses are fixture data; no real user, credentials or business system is accessed.
const assert=require("node:assert/strict"),fs=require("node:fs"),path=require("node:path"),http=require("node:http");
const {chromium}=require("playwright-core");
const {execFileSync}=require("node:child_process");
const root=process.cwd();
const chrome=process.env.CHROME_BIN||["/usr/bin/google-chrome","/usr/bin/google-chrome-stable","/usr/bin/chromium"].find(f=>fs.existsSync(f));
if(!chrome)throw Error("Chrome executable missing");
const mime={".html":"text/html; charset=utf-8",".css":"text/css; charset=utf-8",".woff2":"font/woff2",".png":"image/png",".svg":"image/svg+xml",".json":"application/json",".js":"application/javascript",".mp3":"audio/mpeg"};
const server=http.createServer((req,res)=>{
 const pathname=new URL(req.url,"http://127.0.0.1").pathname;
 if(pathname==="/__login_motion_test"){
  const content=execFileSync("php",[path.join(root,".github/tests/login-motion-fixture.php")],{encoding:"utf8"});
  res.writeHead(200,{"Content-Type":"text/html; charset=utf-8","Cache-Control":"no-store"});res.end(content);return
 }
 // Browser regression for the actual form's referrer/Origin contract.
 if(pathname==="/__woo_form_origin_test"){
  if(req.method==="POST"){res.writeHead(200,{"Content-Type":"text/plain; charset=utf-8"});res.end(req.headers.origin||"missing");return}
  const source=fs.readFileSync(path.join(root,"woo-connect.php"),"utf8"),auth=fs.readFileSync(path.join(root,"portal-auth.php"),"utf8");
  const noReferrer=source.includes("header('Referrer-Policy: no-referrer')")||source.includes("$error,$notice,true);");
  const policy=noReferrer?"no-referrer":auth.match(/header\('Referrer-Policy: ([a-z-]+)'\)/)?.[1];
  assert(policy,"Woo form referrer policy");
  res.writeHead(200,{"Content-Type":"text/html; charset=utf-8","Referrer-Policy":policy,"Cache-Control":"no-store"});
  res.end('<!doctype html><form method="post"><input type="hidden" name="action" value="connect"><button>Submit fixture</button></form>');return
 }
 const relative=pathname==="/"?"index.html":pathname.replace(/^\/+/,""),file=path.resolve(root,relative);
 if(!file.startsWith(root+path.sep)||!mime[path.extname(file)]||!fs.existsSync(file)){res.writeHead(404);res.end();return}
 res.writeHead(200,{"Content-Type":mime[path.extname(file)],"Cache-Control":"no-store"});fs.createReadStream(file).pipe(res);
});
const channels=[{id:"holomed",name:"Holomed",domain:"",type:"wholesale"},{id:"finalvit",name:"FinalVit",domain:"finalvit.com",type:"woocommerce"},{id:"levertraan",name:"Levertraan",domain:"levertraan.nl",type:"own_shop"}];
const en="https://finalvit.com/product/fixture/",nl="https://finalvit.com/nl/product/fixture/";
const catalog={schema_version:1,source:"WooCommerce + WPML",checked_at:"2026-12-10",products:[{id:1,translation_group:1,language:"en",url:en,title:"Fermented Cod Liver Oil fixture",brands:["Green Pasture"],visibility:"visible",type:"simple"},{id:2,translation_group:1,language:"nl",url:nl,title:"Gefermenteerde Levertraan fixture",brands:["Green Pasture"],visibility:"visible",type:"simple"}]};
const period={start:"2026-11-09",end:"2026-12-06",days:28};
const report={schema_version:1,fetched_at:"2026-12-10T07:00:00Z",period,rows:[{page:en,country:"ES",position:12,impressions:200,clicks:8,ctr:.04},{page:nl,country:"ES",position:1,impressions:4,clicks:0,ctr:0}]};
const snapshot={schema_version:1,year:2026,success_score:{value:42},as_of:"2026-12-10",tasks:[{id:"fixture",title:"Controleer gegevens",status:"open",priority:1}],commerce:{monthly:{"2025":[1000,1100,1200,1300,1400,1500,1600,1700,1800,1900,2000,2100],"2026":[2000,3000,3500,4000,4500,5000,5500,6000,6500,7000,7500,null]},woo_monthly_orders:{"2026":[10,20,30,40,50,60,70,80,90,100,110,null]}},seo:{},sources:[]};
const noticePrefs={martijn:{configured:false,types:[],read:[]},willem:{configured:false,types:[],read:[]}};
const prefs={martijn:{workspace:"finalvit"},willem:{workspace:"finalvit",favorites:["Roadmap"],theme:"light"}};
let browser;
const orderFixture=Array.from({length:26},(_,i)=>({id:"finalvit:woocommerce:"+(260-i),channel_id:"finalvit",source:"woocommerce",source_order_id:String(260-i),reference:"FV-"+(260-i),status:i%2===0?"processing":"completed",source_status:i%2===0?"processing":"completed",created_at:"2026-12-01T10:00:00Z",updated_at:"2026-12-01T11:00:00Z",currency:"EUR",total:"89.95",customer_display:"Fixture Customer "+(i+1),country:"NL",billing_country:"DE",customer_type:i%2===0?"returning":"new",customer_purchase_count:i%2===0?3:1,checkout_type:i%2===0?"guest":"account",attribution:{type:"organic",source:"google",medium:"organic",campaign:"Fixture campaign"}}));
const orderFixtureConnection={configured:true,source:"woocommerce",channel_id:"finalvit",tested_at:"2026-12-10T07:00:00Z"};
const salesPeriod={start:"2026-12-10",end:"2026-12-10",state:"complete",unverified_records:0,orders:2,by_currency:{EUR:{orders:2,gross:"125.50",refunds:"10.00",after_refunds:"115.50",tax_before_refunds:"9.00",shipping_ex_tax_before_refunds:"4.50",discount_ex_tax_before_refunds:"2.00"}}};
let salesFixtureOverride=null,salesFixtureFailure=false;
const paidSalesFixture={state:"available",channel:"finalvit",source:"woocommerce",fetched_at:"2026-12-10T07:00:00Z",through:"2026-12-10T06:59:59Z",as_of_day:"2026-12-10",current_day:"2026-12-10",periods:{today:salesPeriod,yesterday:{...salesPeriod,start:"2026-12-09",end:"2026-12-09",state:"partial",unverified_records:1},month:{...salesPeriod,start:"2026-12-01"},year:{...salesPeriod,start:"2026-01-01"}},monthly:[{...salesPeriod,start:"2026-12-01"}],daily:[salesPeriod],calendar_months:{"2026-12":{...salesPeriod,start:"2026-12-01",open_month:true},"2026-11":{...salesPeriod,start:"2026-11-01",end:"2026-11-30",open_month:false},"2025-12":{...salesPeriod,start:"2025-12-01",end:"2025-12-31",open_month:false}},ytd_closed_days:{"2026":{...salesPeriod,start:"2026-01-01",end:"2026-12-09"},"2025":{...salesPeriod,start:"2025-01-01",end:"2025-12-09"}}};
const orderGrowth={days:28,start:"2026-11-12",end:"2026-12-09",previous_start:"2026-10-15",previous_end:"2026-11-11",current:{new:12,returning:14,customers:{new:12,returning:9,unknown:1,total:22},unknown:1,duplicates:3,unverified:2,origin:{organic:6,paid:3,direct:2,other:0,unknown:1}},previous:{new:8,returning:10,customers:{new:8,returning:7,unknown:0,total:15},unknown:0,duplicates:0,unverified:0,origin:{organic:4,paid:2,direct:1,other:0,unknown:1}},growth_pct:50,fetched_at:"2026-12-10T07:00:00Z"};
const orderLifetime={records:1743,customers:725,returning_customers:235,confirmed_purchases:1420,unidentified_purchases:2,conflicting_groups:1};
const orderHistory={complete:true,fresh:true,building:false,processed:1743,total:1743,selection:{period:"28"},lifetime:orderLifetime,growth:orderGrowth};
function fixtureHistory(q){
 const p=q.period||"28",selection=p==="custom"?{period:p,from:q.from,to:q.to}:{period:p};
 if(p==="28")return orderHistory;
 const days=p==="custom"?Math.round((Date.parse(q.to)-Date.parse(q.from))/86400000)+1:Number(p);
 const current={new:3,returning:5,customers:{new:3,returning:2,unknown:0,total:5},unknown:0,duplicates:0,unverified:0,origin:{organic:2,paid:1,direct:0,other:0,unknown:0}};
 const previous={new:2,returning:4,customers:{new:2,returning:2,unknown:0,total:4},unknown:0,duplicates:0,unverified:0,origin:{organic:1,paid:1,direct:0,other:0,unknown:0}};
 const end=p==="custom"?q.to:"2026-12-09",start=p==="custom"?q.from:new Date(Date.parse(end)-(days-1)*86400000).toISOString().slice(0,10);
 return {...orderHistory,selection,growth:{...orderGrowth,days,start,end,previous_start:new Date(Date.parse(start)-days*86400000).toISOString().slice(0,10),previous_end:new Date(Date.parse(start)-86400000).toISOString().slice(0,10),current,previous,growth_pct:50}};
}
const merchantReport={
  synced_at:"2026-12-10T07:00:00Z",markets:[{country:"NL",context:"SHOPPING_ADS",active:20,pending:1,disapproved:2,expiring:0}],
  issues:[{country:"NL",context:"SHOPPING_ADS",description:"Prijs komt niet overeen",affected_products:2}],
  data_sources:[{id:"42",name:"FinalVit Feed",input:"FILE"}],sources_partial:true
 };
const metaReport={start:"2026-11-12",end:"2026-12-09",currency:"EUR",time_zone:"Europe/Amsterdam",synced_at:"2026-12-10T07:00:00Z",cost:50,impressions:4321,clicks:62,purchases:4,purchase_value:250,purchase_metric:"omni_purchase",roas:5};
const socialReport={start:"2026-11-12",end:"2026-12-09",time_zone:"UTC",synced_at:"2026-12-10T07:00:00Z",views:425,reach:240,interactions:null,followers:85,followers_change:null,followers_since:null};
async function setup(context,user,role="admin"){
 const checkAt="2026-12-10T07:00:00Z";
 const states={
  woo:{state:"success",checked_at:checkAt,last_success_at:checkAt,can_test:true,can_sync:true},
  oauth:{state:"success",checked_at:checkAt,last_success_at:checkAt,can_test:true},
  gsc:{state:"required",can_test:true,message:"Controleer de API-activering."},
  ga4:{state:"error",can_test:true,checked_at:"2026-12-10T08:00:00Z",last_success_at:checkAt},
  gtm:{state:"required",can_test:true},
  database:{state:"success",checked_at:checkAt,last_success_at:checkAt}
 };
 let exa={state:"required",can_test:true};
 const adsReport={start:"2026-11-12",end:"2026-12-09",currency:"EUR",time_zone:"Europe/Amsterdam",synced_at:checkAt,cost:25,impressions:1234,clicks:80,conversions:2.5,conversion_value:100.5,roas:4.02};
 let ads={state:"required",can_test:true,can_sync:true,property:"1234567890",report:null};
 states.ads={state:"required",message:"Selecteer een verkoopkanaal."};
 let merchant={state:"required",can_test:true,can_sync:true,property:"12345",report:null};
 states.merchant={state:"required"};
 let meta={state:"required",can_test:true,can_sync:true,property:"1234567",report:null};
 states.meta={state:"required"};
 states.facebook={state:"disconnected"};
 states.instagram={state:"disconnected"};
 let facebook={state:"required",can_test:true,can_sync:true,report:null};
 let instagram={state:"required",can_test:true,can_sync:true,report:null};
 const unlinkedCentral={state:"disconnected",central:true,accounts:[]};
 const centralFacebook={state:"success",central:true,can_test:true,can_sync:true,accounts:[
  {id:"111",name:"FinalVit.nl",language:"nl",state:"success",report:socialReport},
  {id:"222",name:"FinalVit",language:"en",state:"success",report:socialReport}
 ]};

 const scopedGsc={state:"success",checked_at:checkAt,last_success_at:checkAt,can_test:true,can_sync:true,property:"sc-domain:finalvit.com"};
 let orderFailure=false,orderDelay=0,dailyNew=false,dailyReads=0;
 const checks={active:false,ids:[],failMerchant:false};
 context.__connectionFixtureControl=checks;
 context.__orderFixtureControl={fail:v=>{orderFailure=v},delay:v=>{orderDelay=v}};
 await context.route("https://finalvit.com/wp-content/uploads/fixture.jpg",route=>route.fulfill({status:200,contentType:"image/svg+xml",body:'<svg xmlns="http://www.w3.org/2000/svg" width="44" height="44"><rect width="44" height="44" fill="#ddd"/></svg>'}));
 await context.route("**/*.php*",async route=>{
  const u=new URL(route.request().url()),p=u.pathname.split("/").pop(),json=(data,status=200)=>route.fulfill({status,contentType:"application/json",body:JSON.stringify(data)});
  if(p==="auth-status.php")return json({authenticated:true,installed:true,name:user==="martijn"?"Martijn Test":"Willem Test",role});
  if(p==="sales-channels.php")return json({channels,csrf:"fixture"});
  if(p==="inventory.php"){
   const groups={websites:[{id:"finalvit",name:"FinalVit",type:"sales"},{id:"levertraan",name:"Levertraan.nl",type:"sales"}],marketplaces:[{id:"bol",name:"bol.com",type:"sales"}],wholesale:[{id:"holomed",name:"Holomed Groothandel",type:"sales"}],other:[]};
   const rules=context.__inventoryRules||{},qty=context.__stockFixture??null,revision=context.__inventoryRev||"fixture-rev";
   const unit={id:"fixture-unit",product_id:"fixture-product",sku:"FIX-1",quantity:qty,attributes:[],provenance:{source:qty===null?"unknown":context.__exactFixture?"exact":"manual",as_of:qty===null?null:context.__physicalAsOf||"2026-12-22 11:00:00",revision},rule_revision:"fixture-rules",rules,history:[]};
   const mapView=()=>({rows:context.__exactMappingRows||[],targets:[{id:"fixture-unit",product_id:"fixture-product",name:"Fixture product",sku:"FIX-1",gtin:"00123",source_ids:[1],attributes:[],quantity:qty},{id:"fixture-alternate",product_id:"fixture-alt-product",name:"Alternative fixture",sku:"ALT-2",source_ids:[2],attributes:[],quantity:null}],counts:Object.fromEntries(["linked","pending","review","ignored"].map(s=>[s,(context.__exactMappingRows||[]).filter(r=>r.status===s).length])),revision:context.__mappingRevision||"fixture-mapping"});
   if(u.searchParams.get("mapping")==="1")return role==="admin"?json({mapping:mapView()}):json({error:"admin_required"},403);
   if(route.request().method()==="POST"){
    assert.equal(route.request().headers()["x-holomed-request"],"inventory-v1");
    if(role!=="admin")return json({error:"admin_required"},403);
    const q=route.request().postDataJSON();
    (context.__inventoryActions||(context.__inventoryActions=[])).push(q.action);
    if(q.action==="save"){assert.equal(q.unit,"fixture-unit");assert.equal(q.revision,revision);assert.equal(q.rule_revision,"fixture-rules");context.__stockFixture=q.quantity;context.__inventoryRules=q.rules;context.__inventoryRev=revision+"x";context.__physicalAsOf=q.quantity===null?null:"2026-12-22 11:00:00";context.__exactFixture=false;return json({ok:true})}
    if(q.action==="mapping_register"){
     assert.equal(q.rows[0].code,"FIX-1");assert(!("quantity" in q.rows[0]));
     if(q.kind==="free"){assert.equal(q.rows[0].unit_label,undefined);context.__exactMappingRows=q.rows.map(({code,...metadata})=>{const old=(context.__exactMappingRows||[]).find(x=>x.code===code);return old?{...old,metadata:{...old.metadata,...metadata}}:{code,metadata:{group_code:"",group_name:"",source_status:"",unit_label:"",...metadata},unit:null,status:"pending",ignored:false}})}
     else{assert.equal(q.rows[0].unit_label,"stuk");context.__exactMappingRows=q.rows.map(({code,...metadata})=>({code,metadata,unit:null,status:"pending",ignored:false}))}
     return json({mapping:mapView()})
    }
    if(q.action==="mapping_hints"){assert.equal(q.revision,mapView().revision);for(const h of q.rows){const item=context.__exactMappingRows.find(r=>r.code===h.code);if(item&&item.metadata.description===h.description)item.hint=h}return json({mapping:mapView(),saved:2,skipped:1})}
    if(q.action==="mapping_save"){
     assert(q.confirmed);assert.equal(q.revision,mapView().revision);assert(q.changes.length>=1);
     if(!context.__mappingFirstFailure){context.__mappingFirstFailure=true;return json({error:"inventory_unavailable"},503)}
     if(q.changes.length===2&&!context.__mappingReplaceFailure){context.__mappingReplaceFailure=true;return json({error:"inventory_unavailable"},503)}
     const next=JSON.parse(JSON.stringify(context.__exactMappingRows));
     for(const ch of q.changes){
      const item=next.find(r=>r.code===ch.code);assert(item);
      if(ch.decision==="link"){if(!item.metadata.unit_label){assert(ch.pieces_confirmed===true);item.metadata.unit_label="stuk"}assert(["fixture-unit","fixture-alternate"].includes(ch.unit));item.unit=ch.unit;item.ignored=false;item.status="linked"}
      else{item.unit=null;item.ignored=ch.decision==="ignore";item.status=item.ignored?"ignored":"pending"}
     }
     const assigned=next.map(r=>r.unit).filter(Boolean);assert.equal(new Set(assigned).size,assigned.length);context.__exactMappingRows=next;
     context.__mappingRevision=mapView().revision+"x";return json({mapping:mapView()})
    }
    if(q.action==="guided_confirm"){
     const last=context.__lastGuided;assert(q.confirmed&&last&&q.review_revision===last.revision);const r=q.rows.find(r=>r.code===q.code);assert(r);
     if(!context.__guidedFirstFailure){context.__guidedFirstFailure=true;return json({error:"inventory_unavailable"},503)}
     const next=JSON.parse(JSON.stringify(context.__exactMappingRows||[]));
     let current=next.find(x=>x.code===q.code);
     const existing=next.find(x=>x.unit===q.unit&&x.code!==q.code);
     assert.equal(q.replace_code,existing?.code??null);
     if(existing&&!context.__guidedReplaceFailure){context.__guidedReplaceFailure=true;return json({error:"inventory_unavailable"},503)}
     if(existing){existing.unit=null;existing.status="pending"}
     if(!current){const {code,quantity,skip,...metadata}=r;current={code,metadata,unit:null,status:"pending",ignored:false};next.push(current)}
     if(!current.metadata.unit_label){assert(q.pieces_confirmed===true);current.metadata.unit_label="stuk"}
     current.unit=q.unit;current.status="linked";context.__exactMappingRows=next;
     context.__mappingRevision=mapView().revision+"x";return json({ok:true,code:q.code,unit:q.unit})
    }
    if(q.action==="preview"||q.action==="guided_preview"){
     // Match the backend's dated snapshot semantics: equal quantity on a NEW date
     // is ready, but equal quantity/date is already imported; missing rows do not clear stock.
     const asOf=q.as_of.replace("T"," ").slice(0,19),snapshots=context.__importSnapshots||{free:{},physical:{}};
     const rows=q.rows.map((r,index)=>{
      const map=(context.__exactMappingRows||[]).find(x=>x.code===r.code),id=map?.unit||null,saved=id?snapshots[q.kind][id]:null;
      const current=q.kind==="free"?(saved?.quantity??(id==="fixture-unit"?context.__freeFixture??null:null)):id==="fixture-unit"?qty:saved?.quantity??null;
      const last=saved?.as_of??(q.kind==="physical"&&id==="fixture-unit"?context.__physicalAsOf??null:null);
      const quantity=(q.kind==="free"?/^-?\d{1,9}$/:/^\d{1,9}$/).test(r.quantity)?Number(r.quantity):null;
      let status=quantity===null?"invalid":map?.ignored?"ignored":r.unit_label==="GALLO"?"unit_review":map?.status!=="linked"?"unmatched":"ready";
      if(status==="ready"&&last){
       if(last>asOf)status="newer_local";
       else if(last===asOf&&current!==Number(r.quantity))status="same_date_conflict";
       else if(last===asOf&&saved)status="already_imported";
      }
      if(status==="ready"&&r.skip)status="excluded";
      return {index,code:r.code,description:r.description,quantity,unit:id,name:id==="fixture-unit"?"Fixture product":id==="fixture-alternate"?"Alternative fixture":null,sku:id==="fixture-unit"?"FIX-1":id==="fixture-alternate"?"ALT-2":null,current,status}
     });
     for(const r of rows)if(rows.filter(x=>x.code===r.code).length>1||r.unit&&rows.filter(x=>x.unit===r.unit).length>1)r.status="duplicate";
     const ready=rows.filter(r=>r.status==="ready").length;
     context.__previewRequests=(context.__previewRequests||0)+1;
     const fingerprint="fixture-preview-"+context.__previewRequests;
     context.__lastImportPreview={kind:q.kind,as_of:q.as_of,rows:q.rows,fingerprint,ready,previewRows:rows};
     const preview={kind:q.kind,as_of:asOf,rows,ready,blocked:rows.length-ready,fingerprint};
     if(q.action==="preview")return json({preview});
     const mv=mapView(),saved=new Map(mv.rows.map(r=>[r.code,r]));
     const current=q.rows.filter((r,i)=>!["invalid","duplicate"].includes(rows[i].status)).map(({code,quantity,skip,...metadata})=>{
      const old=saved.get(code);saved.delete(code);
      return {...(old||{code,unit:null,status:"pending",ignored:false}),metadata:{...(old?.metadata||{}),...metadata},in_file:true,stale:false,incompatible:metadata.unit_label==="GALLO"}
     });
     const guide={rows:[...current,...Array.from(saved.values()).map(r=>({...r,in_file:false}))],targets:mv.targets.map((x,i)=>({...x,website_stock:i===0?12:null,website_status:i===0?"instock":null,website_as_of:"2026-12-22 10:00:00",physical_stock:x.quantity,free_stock:snapshots.free[x.id]?.quantity??(i===0?context.__freeFixture??null:null),free_as_of:snapshots.free[x.id]?.as_of??null,has_website_source:true})),revision:"guided-"+fingerprint,mapping_revision:mv.revision};
     context.__lastGuided=guide;return json({preview,guide})
    }
    if(q.action==="apply"){
     const last=context.__lastImportPreview;assert(q.confirmed&&q.fingerprint===last.fingerprint&&last.ready>0);assert.equal(q.kind,last.kind);assert.equal(q.as_of,last.as_of);assert.deepEqual(q.rows,last.rows);
     context.__importApplyCount=(context.__importApplyCount||0)+1;
     if(!context.__importApplyFailure){context.__importApplyFailure=true;return json({error:"inventory_conflict"},409)}
     const snapshots=context.__importSnapshots||(context.__importSnapshots={free:{},physical:{}}),asOf=q.as_of.replace("T"," ").slice(0,19);
     for(const r of last.previewRows.filter(r=>r.status==="ready")){
      snapshots[q.kind][r.unit]={quantity:r.quantity,as_of:asOf};
      if(q.kind==="free"&&r.unit==="fixture-unit"){context.__freeFixture=r.quantity;context.__freeAsOf=asOf}
      if(q.kind==="physical"&&r.unit==="fixture-unit"){context.__stockFixture=r.quantity;context.__physicalAsOf=asOf;context.__exactFixture=true}
     }
     const imported={as_of:asOf,applied:last.ready,skipped:last.previewRows.length-last.ready};
     if(q.kind==="free")context.__lastFreeImport=imported;else context.__lastPhysicalImport=imported;
     return json({result:{applied:last.ready,skipped:last.previewRows.length-last.ready}})
    }
    return json({error:"invalid_action"},400)
   }
   const data={groups,can_edit:role==="admin",alerts:qty!==null&&rules.central?.threshold>qty?[{name:"Fixture product",sku:"FIX-1",unit_id:"fixture-unit",product_id:"fixture-product",scope:"central",quantity:qty,threshold:rules.central.threshold}]:[],import_due:!context.__exactFixture,last_free_import:context.__lastFreeImport||null,last_import:context.__lastPhysicalImport||null,units:[{...unit,name:"Fixture product",free:context.__freeFixture===undefined?null:{quantity:context.__freeFixture,as_of:context.__freeAsOf,status:"observed"}}]};
   if(u.searchParams.has("id"))data.product={id:"fixture-product",name:"Fixture product",channels:["finalvit"]};return json(data)
  }
  if(p==="media.php"){
   const A="u-"+"a".repeat(64),B="u-"+"b".repeat(64),C="u-"+"c".repeat(64),D="u-"+"d".repeat(64),binary=Buffer.from("UklGRjIAAABXRUJQVlA4ICYAAABwAQCdASoQABAAAIAOJYwCdAF1AAD+/uWlCMNGv8b/Vr5MhwAAAA==","base64");
   if(u.searchParams.has("asset"))return route.fulfill({status:200,contentType:"image/webp",body:binary});
   const profile=context.__mediaProfile||(context.__mediaProfile={images:{},alts:{},seo:{},rev:null,uploaded:false});
   const req=route.request().method()==="POST"?route.request().postDataJSON():null;
   const scope=req||{unit:u.searchParams.get("unit")||"",channel:u.searchParams.get("channel")||"",locale:u.searchParams.get("locale")||""};
   const locale=scope.locale||"en",key=[scope.unit,scope.channel,scope.locale].join("|"),seoKey=[scope.unit,scope.channel,locale].join("|");
   if(req){
    assert.equal(route.request().headers()["x-holomed-request"],"media-v1");if(role!=="admin")return json({error:"admin_required"},403);
    if(req.action==="upload"){assert(req.filename.endsWith(".webp"));assert.equal(Buffer.from(req.data,"base64").subarray(0,4).toString(),"RIFF");profile.uploaded=true;return json({asset:{id:D,duplicate:false}})}
    assert.equal(req.revision,profile.rev);
    if(req.action==="images_save")profile.images[key]=req.rule;
    if(req.action==="alt_save")profile.alts[req.asset+"|"+scope.channel+"|"+locale]=req.value;
    if(req.action==="seo_save")profile.seo[seoKey]=req.fields;
    profile.rev=(profile.rev||"fixture")+"x";
   }
   const rule=profile.images[key]||{main:null,gallery:null,google:null},main=rule.main==="none"?null:rule.main||A,google=rule.google==="website"||!rule.google?main:rule.google;
   const vr=profile.images[["fixture-unit",scope.channel,scope.locale].join("|")]||{main:null,gallery:null,google:null};const vm=vr.main==="product"?main:vr.main||C;
   const asset=(id,filename)=>({id,filename,url:"media.php?product=fixture-product&asset="+id,source:"holomed",effective_alt:profile.alts[id+"|"+scope.channel+"|"+locale]||"",own_alt:profile.alts[id+"|"+scope.channel+"|"+locale]??null});
   const seoRule=profile.seo[seoKey]||{focus_keyword:null,slug:null,shopping_title:null,shopping_description:null};
   const fields={focus_keyword:"",slug:"fixture-product",shopping_title:"Fixture title",shopping_description:"Fixture description"};for(const [k,val] of Object.entries(seoRule))if(val!=null)fields[k]=val;
   return json({can_edit:role==="admin",view:{assets:[asset(A,"main.webp"),asset(B,"gallery.webp"),asset(C,"variant.webp"),...(profile.uploaded?[asset(D,"uploaded.webp")]:[])],variant_views:scope.unit?[]:[{unit:"fixture-unit",rule:vr,effective:{main:vm,google:vr.google==="website"||!vr.google?vm:vr.google,gallery:vr.gallery??[B],main_origin:vr.main==="product"?"product":"imported",gallery_origin:"imported",google_origin:"website",warnings:[]}}],effective:{main,google,gallery:(rule.gallery??[B,C]).filter(x=>x!==main),main_origin:rule.main?"override":"imported",gallery_origin:rule.gallery?"override":"imported",google_origin:!rule.google||rule.google==="website"?"website":"override",warnings:[]},rule,revision:profile.rev,source_locale:"en",alt_locale:locale,locales:["en","nl","de"],channels:[{id:"finalvit",name:"FinalVit",domain:"finalvit.com",locales:["en","nl"]}],units:[{id:"fixture-unit",sku:"FIX-1",attributes:[]}],product:{id:"fixture-product",name:"Fixture product",unit_count:1},seo:{fields,meta:{seo_title:"Fixture SEO title",seo_description:"Fixture meta description"},status:"imported",stale:false,needs_central:false},seo_rule:seoRule,scope:{unit:scope.unit,channel:scope.channel,locale:scope.locale}}});
  }
  if(p==="catalog.php"){
   const blank=()=>Object.fromEntries(["title","short_description","description","ingredients","usage","allergens","dietary","disclaimer","seo_title","seo_description"].map(k=>[k,""]));
   const records=context.__textFixture||(context.__textFixture={});
   const qty=context.__stockFixture??null,source={...blank(),title:"Fixture product",description:"Fixture description",usage:"One capsule"};
   const lifecycles=context.__catalogLifecycle||(context.__catalogLifecycle={});
   const lifecycle=id=>lifecycles[id]||(lifecycles[id]={state:"active",inactive_mode:null,redirect_product_id:null,restore_state:null,revision:"0".repeat(64),changed_at:null,publication_state:"local_only"});
   const enrich=p=>({...p,lifecycle:{...lifecycle(p.id)},lifecycle_revision:lifecycle(p.id).revision});
   const central=records["|en"],product=enrich({id:"fixture-product",name:central?.state==="approved"?central.fields.title:source.title,brand:"Fixture brand",type:"simple",image:null,languages:["en"],source_ids:[1],source_locale:"en",unit_count:1,flags:[],channels:["finalvit"],stock:qty,free_stock:context.__freeFixture??null,free_as_of:context.__freeAsOf??null});
   const all=[product,...(context.__catalogExtraProducts||[]).map(enrich),...(context.__nativeDrafts||[]).map(enrich)];
   const row=(l,c="")=>({locale:l,status:records[c+"|"+l]?.state||(c?(l==="en"||records["|"+l]?"inherited":"missing"):l==="en"?"imported":"missing"),stale:false,required_by:["finalvit"],needs_central:!!c&&l!=="en"&&!records["|"+l]});
   // Like catalog.php, project the saved title after text_save has changed records.
   const detail=(id="fixture-product")=>{
    const p=all.find(p=>p.id===id);assert(p,"Known fixture detail");
    const spec=context.__nativeSpecs?.[id];
    if(spec){
     const units=(spec.variations||[{}]).map((selection,i)=>{
      const item=spec.variant_contents?.find(row=>Object.keys(selection).every(k=>row.selector[k]===selection[k]));
      return {id:id+"-unit-"+i,sku:"",gtin:"",stock:null,
       content:{mode:item?.mode||"inherited",net_content:item?item.net_content??null:spec.net_content??null},
       attributes:(spec.axes||[]).map(axis=>({name:axis.label,option:axis.options.find(o=>o.key===selection[axis.key]).label}))};
     });
     if(spec.variant_contents)units.reverse(); // The real server returns unit IDs, not creation order.
     const {request_id,...fields}=spec;
     const native_draft={revision:context.__nativeRevisions?.[id]||"c".repeat(64),form:spec.form,spec:{...fields,name:p.name},size_locked:!!context.__nativeSizeLocked};
     return {product:p,native_draft,units,records:[],channels:p.channels,texts:[],content_overview:{source_locale:p.source_locale,scopes:[{channel:"",rows:[]}],available_locales:["en","nl","de"]}};
    }
    const saved=records["|en"],name=id==="fixture-product"?(saved?.state==="approved"?saved.fields.title:source.title):p.name;
    return {product:{...p,name},units:[{id:id==="fixture-product"?"fixture-unit":id+"-unit",sku:"FIX-1",gtin:"",attributes:[],stock:p.stock,stock_updated_at:checkAt}],records:[],channels:p.channels,texts:[],content_overview:{source_locale:"en",scopes:[{channel:"",rows:[row("en"),row("nl")]},{channel:"finalvit",rows:[row("en","finalvit"),row("nl","finalvit")]}],available_locales:["en","nl","de"]}};
   };
   if(route.request().method()==="POST"){
    if(role!=="admin")return json({error:"admin_required"},403);
    const q=route.request().postDataJSON();assert.equal(route.request().headers()["x-holomed-request"],"catalog-v1");
    if(q.action==="native_draft_update"){
     (context.__nativeRenames||(context.__nativeRenames=[])).push(q);
     const p=(context.__nativeDrafts||[]).find(x=>x.id===q.id);assert(p,"Known native fixture");
     if(q.revision!==(context.__nativeRevisions?.[q.id]||"c".repeat(64)))return json({error:"catalog_native_conflict"},409);
     const stored=context.__nativeSpecs[q.id];
     for(const {unit_id,mode,net_content} of q.unit_contents||[]){
      const selector=stored.variations.find((_,i)=>unit_id===q.id+"-unit-"+i);
      assert(selector,"Update targets a known article");
      stored.variant_contents=(stored.variant_contents||[]).filter(item=>item.selector.variant!==selector.variant);
      if(mode!=="inherited")stored.variant_contents.push({selector,mode,...(net_content?{net_content}:{})});
     }
     const revision=(q.revision[0]==="d"?"e":"d").repeat(64);
     Object.assign(stored,q.basics);p.brand=q.basics.brand||"";p.name=q.name;(context.__nativeRevisions||(context.__nativeRevisions={}))[q.id]=revision;
     return json({native_draft:{product_id:q.id,revision,state:"draft"}});
    }
    if(q.action==="native_draft_create"){
     (context.__nativePosts||(context.__nativePosts=[])).push(q.product);
     if(context.__pauseNativeWrite)await context.__pauseNativeWrite;
     assert.equal(q.product.request_id.length,32);
     assert(!("stock" in q.product)&&!("price" in q.product)&&!("channel" in q.product),"Draft never sends stock, price or channel");
     const existing=(context.__nativeDraftRequests||(context.__nativeDraftRequests=new Map())).get(q.product.request_id);
     if(existing){
      assert.deepEqual(q.product,context.__nativeSpecs[existing.product_id],"Retry must send the original payload");
      return json({native_draft:existing},201);
     }
     const id="native-fixture-"+(context.__nativeDrafts?.length||0);
     const unit_count=q.product.form==="variants"?q.product.variations.length:1;
     const draft={id,name:q.product.name,brand:q.product.brand||"",type:q.product.form==="single"?"simple":"variable",image:null,languages:[],source_ids:[],source_locale:"und",unit_count,flags:["native_draft"],channels:[],stock:null,free_stock:null};
     (context.__nativeDrafts||(context.__nativeDrafts=[])).push(draft);
     const response={product_id:id,unit_ids:Array.from({length:unit_count},(_,i)=>id+"-unit-"+i),revision:"c".repeat(64),state:"draft"};
     context.__nativeDraftRequests.set(q.product.request_id,response);
     (context.__nativeSpecs||(context.__nativeSpecs={}))[id]=q.product;
     if(context.__lostNativeResponse){context.__lostNativeResponse=false;return json({error:"catalog_unavailable"},503)}
     return json({native_draft:response},201);
    }
    if(["availability","trash","restore"].includes(q.action)){
     (context.__lifecycleActions||(context.__lifecycleActions=[])).push(q);
     assert.equal(q.confirmed,true);assert.match(q.revision,/^[a-f0-9]{64}$/);assert.equal(q.revision,lifecycle(q.id).revision);
     assert(!("quantity" in q)&&!("stock" in q),"Lifecycle requests contain no quantity mutation");
     if(context.__lifecycleError){const error=context.__lifecycleError;context.__lifecycleError=null;return json({error},409)}
     const before=lifecycle(q.id),next={...before};
     if(q.action==="trash"){next.state="trashed";next.restore_state=before.state}
     else if(q.action==="restore"){next.state=before.restore_state||"active";next.restore_state=null}
     else{
      assert(["active","inactive"].includes(q.state));
      next.state=q.state;next.inactive_mode=q.state==="inactive"?q.inactive_mode:null;next.redirect_product_id=q.state==="inactive"&&q.inactive_mode==="redirect"?q.redirect_product_id:null;
      if(q.state==="inactive")assert(["temporary","redirect"].includes(q.inactive_mode));
      if(next.redirect_product_id){const from=all.find(p=>p.id===q.id),to=all.find(p=>p.id===next.redirect_product_id);assert(to&&to.id!==from.id&&to.lifecycle.state==="active");if(from.channels.some(id=>!to.channels.includes(id))||from.languages.some(id=>!to.languages.includes(id)))return json({error:"catalog_redirect_scope"},409)}
     }
     next.revision=String((context.__lifecycleSequence||0)+1).padStart(64,"0");context.__lifecycleSequence=(context.__lifecycleSequence||0)+1;next.changed_at="2026-12-23 13:00:00";lifecycles[q.id]=next;
     if(context.__failCatalogRefreshAfterAction===q.action){context.__catalogListFailures=1;context.__failCatalogRefreshAfterAction=null}
     return json({lifecycle:next});
    }
    if(q.action==="stock"){assert.equal(q.unit,"fixture-unit");assert(q.quantity===null||Number.isSafeInteger(q.quantity)&&q.quantity>=0);context.__stockFixture=q.quantity;return json({ok:true})}
    if(q.action==="text_save"){assert.equal(q.id,"fixture-product");assert(q.state==="draft"||q.reviewed===true);records[q.channel+"|"+q.locale]={fields:q.fields,state:q.state};return json({detail:detail()})}
    if(q.action==="text_suggest"){assert(q.consent===true);context.__aiFixtureCalls=(context.__aiFixtureCalls||0)+1;return json({suggestion:{...blank(),title:"AI testvoorstel",description:"Voorbeeldtekst",usage:"Een capsule"}})}
    return json({error:"invalid_action"},400);
   }
   if(u.searchParams.has("lookup")){
    if(context.__lookupFailed){context.__lookupFailed=false;return json({error:"catalog_unavailable"},503)}
    const lookup=u.searchParams.get("lookup").toLowerCase();
    (context.__nativeLookups||(context.__nativeLookups=[])).push([lookup,u.searchParams.get("name")]);
    const rows=all.filter(p=>p.name.toLowerCase().includes(lookup)).map(p=>({id:p.id,name:p.name,status:p.lifecycle.state==="trashed"?"trashed":"available",matched_by:"name",sku:"",gtin:"",variant:""}));
    return json({lookup:{total:rows.length,rows:rows.slice(0,10)}});
   }
   if(u.searchParams.has("locale")){
    const l=u.searchParams.get("locale"),c=u.searchParams.get("channel")||"",s=records[c+"|"+l],r=row(l,c);
    return json({editor:{locale:l,channel:c,status:r.status,stale:false,revision:s?"fixture-version":null,basis_hash:"fixture-basis",fields:s?.fields||(l==="en"?source:records["|"+l]?.fields||blank()),basis_fields:source,basis_locale:"en",source_locale:"en",needs_central:r.needs_central,can_suggest:l!=="en",ai_ready:role==="admin"}});
   }
   if(u.searchParams.has("id")){
    if(context.__detailFailed){context.__detailFailed=false;return json({error:"catalog_unavailable"},503)}
    const id=u.searchParams.get("id");return lifecycle(id).state==="trashed"?json({error:"catalog_product_trashed"},409):json({detail:detail(id)});
   }
   if(context.__catalogListFailures>0){context.__catalogListFailures--;return json({error:"catalog_unavailable"},503)}
   const trash=all.filter(p=>p.lifecycle.state==="trashed").map(p=>{const {channels,stock,free_stock,free_as_of,...summary}=p;return {...summary,source_active:p.source_active!==false,trashed_at:p.lifecycle.changed_at}});
   return json({status:{phase:"complete",expected:all.length,staged_products:all.length,staged_variations:0},products:all.filter(p=>p.lifecycle.state!=="trashed"),trash:role==="admin"?trash:[],groups:{own:[{id:"finalvit",name:"FinalVit",locales:["en","nl"]}]},can_edit:role==="admin",can_native_create:role==="admin"&&!context.__nativePaused,can_import:false});
  }
  if(p==="notifications.php"){
   assert.equal(route.request().headers()["x-holomed-request"],"notifications-v1");
   const q=route.request().postDataJSON();assert(!("user_id" in q));
   const state=noticePrefs[user];
   if(q.action==="save"){state.types=q.types;state.configured=true;state.sound=q.sound??"silent";state.volume=q.volume??60}
   const items=state.types.map(type=>({id:(type==="low_stock"?"a":type==="exact_due"?"b":type==="new_order"?"d":"c").repeat(64),type,at:"2026-12-23 09:00:00",count:2,names:["Fixture product"],kind:"free",skipped:0,as_of:"2026-12-22 00:00:00",reference:"TEST-7001",currency:"EUR",total:"24.50",channel:"finalvit"}));
   if(q.action==="read")state.read.push(q.id);if(q.action==="read_all")state.read=items.map(x=>x.id);
   for(const r of items)r.read=state.read.includes(r.id);
   return json({configured:state.configured,types:state.types,available:true,items,sound:state.sound??"silent",volume:state.volume??60,sound_count:0,order_scan:{status:"ready",last_success:new Date().toISOString().slice(0,19).replace("T"," ")},unread:items.filter(x=>!x.read).length});
  }
  if(p==="settings-admin.php"&&u.searchParams.get("section")==="users"){
   if(role!=="admin")return json({error:"Forbidden"},403);
   return json({csrf:"a".repeat(64),users:[{id:1,name:"Martijn Test",email:"martijn@example.test",role:"admin",active:1,must_change:0},{id:2,name:"Willem Test",email:"willem@example.test",role:"member",active:1,must_change:0}],notifications:{1:{configured:noticePrefs.martijn.configured,types:noticePrefs.martijn.types},2:{configured:noticePrefs.willem.configured,types:noticePrefs.willem.types}}})
  }
  if(p==="preferences.php"){
   if(route.request().method()==="POST"){
    assert.equal(route.request().headers()["x-holomed-request"],"preferences-v1");
    const patch=route.request().postDataJSON();assert(!("user_id" in patch));Object.assign(prefs[user],patch);
   }
   return json({preferences:prefs[user]});
  }
  if(p==="snapshot.php")return json(snapshot);
  if(p==="daily-data.php"){
   if(role!=="admin")return json({error:"Forbidden"},403);
   if(route.request().method()==="POST"){
    const q=new URLSearchParams(route.request().postData());assert.equal(q.get("action"),"queue");assert.equal(q.get("csrf"),"a".repeat(64));dailyNew=true;dailyReads=0;return json({ok:true});
   }
   assert.equal(u.searchParams.get("format"),"fragment");
   const pending=dailyNew&&dailyReads++<1;
   const body=execFileSync("php",[path.join(root,".github/tests/daily-workspace-fixture.php"),u.searchParams.get("view")||"overview",u.searchParams.get("scope")||"all",u.searchParams.get("lang")||"nl",u.searchParams.get("run")||"",pending?"1":"0",dailyNew?"1":"0",context.__dailyPartialWoo?"1":"0"],{encoding:"utf8"});
   return route.fulfill({status:200,contentType:"text/html; charset=utf-8",body});
  }

  if(p==="orders.php"){
   if(route.request().method()==="GET"){
    if(u.searchParams.get("report")==="sales"&&salesFixtureFailure)return json({error:"Fixture cache unavailable"},503);
    return json({connection:orderFixtureConnection,...(u.searchParams.get("report")==="sales"?{sales:salesFixtureOverride||paidSalesFixture}:{})});
   }
   assert.equal(route.request().headers()["x-holomed-request"],"orders-v1");
   const q=route.request().postDataJSON();assert(["all","finalvit"].includes(q.channel));
   if(q.action==="today")return json({connection:orderFixtureConnection,today:{date:"2026-12-10",amounts:[{currency:"EUR",amount:"89.95"}],count:1,fetched_at:"2026-12-10T07:00:00Z"}});
   if(q.action==="history"||q.action==="growth")return json({connection:orderFixtureConnection,history:fixtureHistory(q)});
   if(q.action==="prior"){
    assert.equal(q.id,"finalvit:woocommerce:260");
    const previous=orderFixture.slice(1,3).map((o,i)=>({...o,created_at:"2026-10-"+(20-i)+"T10:00:00Z",checkout_type:i===0?"guest":"account"}));
    return json({connection:orderFixtureConnection,prior:{available:true,orders:previous,total:2,page:1,has_next:false,fetched_at:"2026-12-10T07:00:00Z",fresh:true}});
   }
   if(q.action==="detail"){
    const o=orderFixture.find(x=>x.id===q.id);
    if(!o)return json({error:"Fixture order missing"},404);
    return json({connection:orderFixtureConnection,order:{...o,payment_method:"Fixture payment",shipping_methods:["Fixture shipping"],shipping_total:"4.95",discount_total:"0.00",total_tax:"9.00",items:[{name:"Fixture Cod Liver Oil",sku:"FIX-1",quantity:2,total:"76.00",tax:"9.00",thumbnail:"https://finalvit.com/wp-content/uploads/fixture.jpg"}],refunds:[]}});
   }
   assert(["list","cache"].includes(q.action));
   if(q.action==="list"&&orderDelay)await new Promise(r=>setTimeout(r,orderDelay));
   if(q.action==="list"&&orderFailure)return json({error:"Fixture WooCommerce unavailable"},502);
   const list=orderFixture.filter(x=>(q.status==="all"||x.status===q.status)&&(!q.search||[x.reference,x.customer_display].join(" ").toLowerCase().includes(q.search.toLowerCase())));
   return json({connection:orderFixtureConnection,coverage:["finalvit"],history:fixtureHistory(q),result:{orders:list.slice((q.page-1)*25,q.page*25),page:q.page,per_page:25,total:list.length,total_pages:Math.ceil(list.length/25),has_next:q.page*25<list.length,fetched_at:"2026-12-10T07:00:00Z"}});
  }
  if(p==="gsc.php"){
   const input=route.request().method()==="POST"?route.request().postDataJSON():null;
   const data=input?.action==="details"?{period,fetched_at:report.fetched_at,rows:[{query:"fixture search term",country:input.country,position:12,impressions:200,clicks:8,ctr:.04}]}:input?.action==="trend"?{period,fetched_at:report.fetched_at,rows:[{date:"2026-12-01",position:12,impressions:10,clicks:1,ctr:.1}]}:report;
   return json({configured:true,property:"sc-domain:finalvit.com",report:data,catalog});
  }
  if(p==="connections.php"){
   const scope=u.searchParams.get("scope");
   let synced;
   if(u.searchParams.get("format")==="marketing-export"){
    assert.equal(scope,"finalvit");
    return route.fulfill({status:200,contentType:"application/json",headers:{"Content-Disposition":"attachment; filename=holomed-marketing-finalvit.json"},
     body:JSON.stringify({schema_version:1,channel_id:scope,sources:{ads:{report:ads.report},merchant:{report:merchant.report},meta:{report:meta.report},facebook:{report:facebook.report},instagram:{report:instagram.report}}})});
   }
   if(route.request().method()==="POST"){
    assert.equal(route.request().headers()["x-holomed-request"],"connections-v1");
    assert.equal(role,"admin");
    const {id,operation,asset}=route.request().postDataJSON();
    if(checks.active){
     assert(!operation,"Bulk action must only test, never synchronize");
     checks.ids.push(id);
    }
    if(id==="merchant" && checks.failMerchant)return json({error:"Fixture Merchant API timeout"},502);
    if(id==="ads"){
     assert.equal(scope,"finalvit");
     if(operation==="sync"){synced=true;ads={...ads,report:adsReport};}
     ads={...ads,state:"success",checked_at:checkAt,last_success_at:checkAt};
    }
    if(id==="merchant"){
     assert.equal(scope,"finalvit");
     if(operation==="sync"){synced=true;merchant={...merchant,report:merchantReport};}
     merchant={...merchant,state:"success",checked_at:checkAt,last_success_at:checkAt};
    }
    if(id==="meta"){
     assert.equal(scope,"finalvit");
     if(operation==="sync"){synced=true;meta={...meta,report:metaReport};}
     meta={...meta,state:"success",checked_at:checkAt,last_success_at:checkAt};
    }
    if(id==="facebook" && checks.central){
     assert(["111","222"].includes(asset));
     synced=true;
    } else if(id==="facebook" || id==="instagram"){
     assert.equal(scope,"finalvit");
     const previous=id==="facebook"?facebook:instagram;
     const state={...previous,state:"success",checked_at:checkAt,last_success_at:checkAt};
     if(operation==="sync"){synced=true;state.report=socialReport;}
     if(id==="facebook")facebook=state;
     else instagram=state;
    }
    if(id==="ga4")states.ga4={...states.ga4,state:"success",checked_at:checkAt};
   }
   if(scope==="all"){
    if(checks.active&&route.request().method()==="GET")checks.ids.push("database");
    return json({connections:states});
   }
   if(scope==="finalvit")return json({synced,connections:{woo:states.woo,gsc:scopedGsc,ga4:{state:"required"},gtm:{state:"required"},ads,merchant,meta,facebook:checks.central?centralFacebook:facebook,instagram,meta_catalog:unlinkedCentral,meta_pixel:unlinkedCentral}});
   return json({connections:{gsc:{state:"required"},ga4:{state:"required"},gtm:{state:"required"},ads:{state:"required"},merchant:{state:"required"},meta:{state:"disconnected"},facebook:states.facebook,instagram:states.instagram,meta_catalog:unlinkedCentral,meta_pixel:unlinkedCentral}});
  }
  if(p==="price-scan-queue.php"){
   if(u.searchParams.get("view")==="connection")return json({connection:exa});
   if(route.request().method()==="POST" && route.request().postDataJSON().action==="test_search"){
    assert.equal(route.request().headers()["x-finalvit-request"],"scan-queue-v1");
    assert.equal(role,"admin");
    if(checks.active)checks.ids.push("exa");
    exa={state:"success",checked_at:checkAt,last_success_at:checkAt,can_test:true};
    return json({connection:exa});
   }
  }
  if(p==="google-status.php")return json({state:"authorized",mapping:{},services:{}});
  return json({error:"Fixture endpoint not implemented"},404);
 });
}

function fixtureXlsx(customEntries=null){
 const zlib=require("node:zlib");
 const entries={
  "xl/workbook.xml":'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Voorraad" sheetId="1" r:id="rId1"/></sheets></workbook>',
  "xl/_rels/workbook.xml.rels":'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>',
  "xl/sharedStrings.xml":'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>Artikel</t></si><si><t>Voorraad</t></si><si><t>00123</t></si></sst>',
  "xl/worksheets/sheet1.xml":'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c></row><row r="2"><c r="A2" t="s"><v>2</v></c><c r="B2"><v>31</v></c></row><row r="3"><c r="A3" t="inlineStr"><is><t>FIX-2</t></is></c><c r="B3"><f>1+2</f><v>3</v></c></row></sheetData></worksheet>'
 };
 const local=[],central=[];let offset=0;
 const archiveEntries=customEntries||entries;
 for(const [name,value] of Object.entries(archiveEntries)){
  const filename=Buffer.from(name),raw=Buffer.from(value),compressed=zlib.deflateRawSync(raw);
  let crc=0xffffffff;for(const byte of raw){crc^=byte;for(let i=0;i<8;i++)crc=(crc>>>1)^((crc&1)?0xedb88320:0)}crc=(crc^0xffffffff)>>>0;
  const l=Buffer.alloc(30);l.writeUInt32LE(0x04034b50,0);l.writeUInt16LE(20,4);l.writeUInt16LE(8,8);l.writeUInt32LE(crc,14);l.writeUInt32LE(compressed.length,18);l.writeUInt32LE(raw.length,22);l.writeUInt16LE(filename.length,26);
  const c=Buffer.alloc(46);c.writeUInt32LE(0x02014b50,0);c.writeUInt16LE(20,4);c.writeUInt16LE(20,6);c.writeUInt16LE(8,10);c.writeUInt32LE(crc,16);c.writeUInt32LE(compressed.length,20);c.writeUInt32LE(raw.length,24);c.writeUInt16LE(filename.length,28);c.writeUInt32LE(offset,42);
  local.push(l,filename,compressed);central.push(c,filename);offset+=l.length+filename.length+compressed.length;
 }
 const directory=Buffer.concat(central),end=Buffer.alloc(22);end.writeUInt32LE(0x06054b50,0);end.writeUInt16LE(Object.keys(archiveEntries).length,8);end.writeUInt16LE(Object.keys(archiveEntries).length,10);end.writeUInt32LE(directory.length,12);end.writeUInt32LE(offset,16);return Array.from(Buffer.concat([...local,directory,end]));
}

function rowsXlsx(sheets){
 const ns="http://schemas.openxmlformats.org/spreadsheetml/2006/main";
 const escape=s=>String(s??"").replaceAll("&","&amp;").replaceAll("<","&lt;").replaceAll(">","&gt;").replaceAll('"',"&quot;");
 const entries={},names=Object.keys(sheets);
 entries["xl/workbook.xml"]='<workbook xmlns="'+ns+'" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'+names.map((n,i)=>'<sheet name="'+escape(n)+'" sheetId="'+(i+1)+'" r:id="rId'+(i+1)+'"/>').join("")+'</sheets></workbook>';
 entries["xl/_rels/workbook.xml.rels"]='<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'+names.map((n,i)=>'<Relationship Id="rId'+(i+1)+'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'+(i+1)+'.xml"/>').join("")+'</Relationships>';
 names.forEach((name,i)=>{entries["xl/worksheets/sheet"+(i+1)+".xml"]='<worksheet xmlns="'+ns+'"><sheetData>'+sheets[name].map((row,r)=>'<row r="'+(r+1)+'">'+row.map((v,c)=>{const ref=String.fromCharCode(65+c)+(r+1);return typeof v==="number"?'<c r="'+ref+'"><v>'+v+'</v></c>':'<c r="'+ref+'" t="inlineStr"><is><t xml:space="preserve">'+escape(v)+'</t></is></c>'}).join("")+'</row>').join("")+'</sheetData></worksheet>'});
 return Buffer.from(fixtureXlsx(entries))
}

async function ready(page,url){
 await page.goto(url);await page.locator("#portalShell").waitFor({state:"visible"});
 await page.waitForFunction(()=>document.getElementById("dataStatus").textContent.includes("FinalVit-server-snapshot"));
}
async function withinViewport(page,w,label){
 const d=await page.evaluate(()=>({scroll:document.documentElement.scrollWidth,client:document.documentElement.clientWidth,main:document.querySelector("main").getBoundingClientRect().width,header:document.querySelector(".workspace-top").getBoundingClientRect().height}));
 console.log(label,JSON.stringify(d));
 assert(d.scroll<=d.client+2,label+" document overflow: "+JSON.stringify(d));assert(d.main>200,label+" main too narrow");
 if(w<=760)assert(d.header<=82,label+" header wrapped too far");
}
async function gsc(page,w){
 const scope="#workspaceScope";
 if(w<=760){
  await page.locator("#mobile-nav button[aria-label='Marketing & Markt']").click();
  assert(await page.locator("#workspaceSidebar").isVisible());
  await page.locator("#nav button").filter({hasText:"Europese Google-posities"}).click();
 }else{
  await page.locator("#topSearch").click();
  await page.locator("#workspaceSearchInput").fill("Europese Google-posities");
  await page.locator("#workspaceSearchResults button").click();
 }
 await page.locator(scope).selectOption("finalvit");
 await page.waitForFunction(()=>document.querySelector(".gsc-main-kpis")?.textContent.includes("204"));
 assert.equal(await page.locator("#gscFilterPanel").isVisible(),false);
 await page.locator("#gscFilterToggle").click();
 await page.locator("#gscLanguage").selectOption("en");
 assert(await page.locator(".gsc-main-kpis").innerText().then(s=>s.includes("200")));
 await page.locator("#gscFilterToggle").click();
 const list=page.locator(w<=1050?".gsc-mobile-item":".gsc-product-link");
 assert.equal(await list.count(),1);
 assert(await list.first().isVisible());
 await withinViewport(page,w,"GSC "+w);
 await page.screenshot({path:"browser-qa/gsc-"+w+".png"});
 await list.first().click();
 await page.locator("#gscDetailDialog").waitFor({state:"visible"});
 await page.locator("#gscDetailCountry").selectOption("ES");
 await page.locator("#gscGetDetails").click();
 await page.waitForFunction(()=>document.getElementById("gscDetailDialog")?.textContent.includes("fixture search term"));
 await page.screenshot({path:"browser-qa/detail-"+w+".png"});
 await page.locator("#gscCloseDetail").click();
 assert.equal(await page.locator("#gscDetailDialog").count(),0);
 await page.locator("#gscRefresh").click();await page.waitForFunction(()=>document.querySelector(".gsc-feedback")?.textContent.includes("Google-rapport opgeslagen."));
}
async function connections(page,w,url){
 await ready(page,url+"?settings=connections");
 const card=id=>page.locator(`[data-integration="${id}"]`);
 const badge=id=>card(id).locator(".connection-badge");
 await page.waitForFunction(()=>document.querySelector('[data-integration="exa"] .connection-badge')?.dataset.state==="required");
 assert.deepEqual(await page.locator(".connection-category h2").allTextContents(),["Business","Marketing & Analyse","Techniek & Infrastructuur"]);
 for(const [id,state] of Object.entries({woo:"success",gsc:"required",ga4:"error",github:"disconnected"})){
  await badge(id).waitFor();
  assert.equal(await badge(id).getAttribute("data-state"),state);
 }
 const summary=state=>page.locator('[data-summary-status="'+state+'"]');
 const summaryCount=state=>summary(state).locator(".connection-summary-count");
 await page.waitForFunction(()=>![...document.querySelectorAll(".connection-badge")].some(b=>b.dataset.state==="loading"));
 for(const [group,states] of Object.entries({success:["success"],required:["required","error"],disconnected:["disconnected"]})){
  const expected=await page.locator(".connection-badge").evaluateAll((badges,states)=>badges.filter(b=>states.includes(b.dataset.state)).length,states);
  assert.equal(await summaryCount(group).innerText(),String(expected));
 }
 await summary("required").click();
 assert.equal(await summary("required").getAttribute("aria-pressed"),"true");
 assert(await card("ga4").isVisible());
 assert(!await card("woo").isVisible());
 await summary("required").click();
 assert(await card("woo").isVisible());
 await summary("disconnected").click();
 assert(await card("github").isVisible());
 await page.getByRole("button",{name:"Alle koppelingen tonen"}).click();
 assert(await card("woo").isVisible());
 const toggle=id=>card(id).locator(".connection-toggle");
 const bulk=page.getByRole("button",{name:"Alle verbindingen testen"});
 const scopes=page.getByRole("navigation",{name:"Bereik van koppelingen"});
 await bulk.waitFor();
 assert(await card("ga4").getByRole("button",{name:"Verbinding testen"}).isVisible());
 assert(!await card("ga4").locator(".connection-times").isVisible());
 await toggle("ga4").press("Enter");
 assert.equal(await toggle("ga4").getAttribute("aria-expanded"),"true");
 assert.match(await card("ga4").locator(".connection-times").innerText(),/Laatste succesvolle verbinding[\s\S]+2026/);
 await toggle("woo").click();
 assert.equal(await toggle("ga4").getAttribute("aria-expanded"),"false");
 assert(!await card("ga4").locator(".connection-times").isVisible());
 assert.equal(await card("woo").getByRole("link",{name:"Configureren"}).getAttribute("href"),"woo-connect.php");
 await card("woo").locator("summary").click();
 assert(await card("woo").getByText("Maak een sleutel",{exact:false}).isVisible());
 await toggle("woo").click();
 assert(!await card("woo").locator(".connection-expanded").isVisible());
 assert(await page.locator(".connection-logo img").evaluateAll(images=>Promise.all(images.map(img=>img.decode())).then(()=>true)));
 const rows=await page.locator(".connection-category").nth(1).locator(".connection-row").evaluateAll(items=>items.map(item=>item.getBoundingClientRect().top));
 assert(rows.every((top,index)=>index===0||top>rows[index-1]),"Full-width connection rows at "+w);
 const badgeColumns=await page.locator(".connection-category").nth(1).locator(".connection-state").evaluateAll(items=>items.map(item=>item.getBoundingClientRect().left));
 assert(badgeColumns.every(left=>Math.abs(left-badgeColumns[0])<2),"Connection statuses stay aligned at "+w);
 await withinViewport(page,w,"Connections "+w);
 await page.screenshot({path:"browser-qa/connections-"+w+".png",fullPage:true});
 if(w===1440){
  await page.locator("#quickTheme").click();
  await page.waitForFunction(()=>document.body.dataset.portalTheme==="dark");
  await withinViewport(page,w,"Connections dark "+w);
  await page.locator("#quickTheme").click();
  await page.waitForFunction(()=>document.body.dataset.portalTheme==="light");
  await card("exa").getByRole("button",{name:"Verbinding testen"}).click();
  await badge("exa").and(page.locator('[data-state="success"]')).waitFor();
  await card("ga4").getByRole("button",{name:"Verbinding testen"}).click();
  await badge("ga4").and(page.locator('[data-state="success"]')).waitFor();
  assert.equal(await badge("gsc").getAttribute("data-state"),"required");
  await toggle("woo").click();
  await card("woo").getByRole("button",{name:"Synchroniseren"}).click();
  await card("woo").getByText("Bestelgeschiedenis bijgewerkt.").waitFor();
  const checks=page.context().__connectionFixtureControl;
  checks.active=true;
  await bulk.click();
  await page.getByText("5 geslaagd · 2 met actie of fout · 7 overgeslagen").waitFor();
  assert.deepEqual(checks.ids.splice(0),["woo","gsc","ga4","gtm","oauth","database","exa"]);
  checks.active=false;
  await scopes.getByRole("button",{name:"Levertraan"}).click();
  await badge("gsc").and(page.locator('[data-state="required"]')).waitFor();
  assert.equal(await card("woo").count(),0);
  assert.equal(await card("oauth").count(),0);
  await scopes.getByRole("button",{name:"FinalVit"}).click();
  await toggle("gsc").click();
  await card("gsc").getByText("sc-domain:finalvit.com").waitFor();
  await card("gsc").getByRole("button",{name:"Synchroniseren"}).click();
  await card("gsc").getByText("Google-rapport over 28 dagen bijgewerkt.").waitFor();
  await toggle("ads").click();
  await card("ads").getByText("1234567890").waitFor();
  assert.equal(await badge("ads").getAttribute("data-state"),"required");
  assert.equal(await card("ads").getByRole("link",{name:"Configureren"}).getAttribute("href"),"google-connect.php?channel=finalvit#ads-channel-finalvit");
  await card("ads").getByRole("button",{name:"Verbinding testen"}).click();
  await badge("ads").and(page.locator('[data-state="success"]')).waitFor();
  await card("ads").getByRole("button",{name:"Synchroniseren"}).click();
  await card("ads").getByText("Google Ads-rapport bijgewerkt.").waitFor();
  assert.deepEqual(await card("ads").locator(".connection-ads-metrics dt").allTextContents(),["Advertentiekosten","Impressies","Klikken","Conversies","Conversiewaarde","ROAS"]);
  checks.active=true;
  checks.failMerchant=true;
  await bulk.click();
  await page.getByText("7 geslaagd · 1 met actie of fout · 4 overgeslagen").waitFor();
  assert.deepEqual(checks.ids.splice(0),["woo","gsc","ads","merchant","meta","facebook","instagram","exa"]);
  assert.equal(await badge("merchant").getAttribute("data-state"),"error");
  assert.equal(await badge("exa").getAttribute("data-state"),"success");
  assert.equal(await toggle("ads").getAttribute("aria-expanded"),"true");
  checks.active=false;
  checks.failMerchant=false;
  await toggle("meta").click();
  await badge("meta").and(page.locator('[data-state="success"]')).waitFor();
  assert.equal(await card("meta").getByRole("link",{name:"Configureren"}).getAttribute("href"),"meta-connect.php?channel=finalvit");
  await card("meta").getByRole("button",{name:"Synchroniseren"}).click();
  await card("meta").getByText("Meta Ads-rapport bijgewerkt.").waitFor();
  await toggle("facebook").click();
  assert.equal(await card("facebook").getByRole("link",{name:"Configureren"}).getAttribute("href"),"meta-central-connect.php?channel=finalvit#meta-facebook");
  await card("facebook").getByRole("button",{name:"Synchroniseren"}).click();
  await card("facebook").getByText("Facebook Insights-rapport bijgewerkt.").waitFor();
  await toggle("instagram").click();
  await card("instagram").getByRole("button",{name:"Synchroniseren"}).click();
  await card("instagram").getByText("Instagram Insights-rapport bijgewerkt.").waitFor();

  await page.locator("#topSearch").click();
  await page.locator("#workspaceSearchInput").fill("Google Ads & Shopping");
  await page.locator("#workspaceSearchResults button").click();
  assert.equal(await page.locator("#workspaceScope").inputValue(),"all");
  await page.locator("#workspaceScope").selectOption("finalvit");
  await card("ads").locator(".connection-ads-metrics").waitFor();
  await card("merchant").getByRole("button",{name:"Verbinding testen"}).click();
  await badge("merchant").and(page.locator('[data-state="success"]')).waitFor();
  await card("merchant").getByRole("button",{name:"Synchroniseren"}).click();
  await card("merchant").getByText("Merchant Center-rapport bijgewerkt.").waitFor();
  await card("merchant").getByText("Belangrijkste productproblemen").click();
  assert(await card("merchant").getByText("Prijs komt niet overeen").isVisible());
  const download=page.waitForEvent("download");
  await page.getByRole("link",{name:"Analysebestand downloaden (JSON)"}).click();
  const file=await download;
  assert.equal(file.suggestedFilename(),"holomed-marketing-finalvit.json");
  const exportSources=JSON.parse(fs.readFileSync(await file.path(),"utf8")).sources;
  assert.deepEqual(exportSources.merchant.report,merchantReport);
  assert.deepEqual(exportSources.meta.report,metaReport);
  assert.deepEqual(exportSources.facebook.report,socialReport);
  assert.deepEqual(exportSources.instagram.report,socialReport);

  assert.match(await card("ads").locator(".connection-ads-metrics").innerText(),/4,02×/);
  await page.locator("#topSearch").click();
  await page.locator("#workspaceSearchInput").fill("Meta & Social Media");
  await page.locator("#workspaceSearchResults button").click();
  assert.equal(await page.locator("#workspaceScope").inputValue(),"all");
  await page.locator("#workspaceScope").selectOption("finalvit");
  await card("meta").locator(".connection-ads-metrics").waitFor();
  assert.deepEqual(await card("facebook").locator(".connection-ads-metrics dd").allTextContents(),["425","240","—","85"]);
  assert(await card("instagram").locator(".connection-ads-metrics").isVisible());
  assert.deepEqual(await card("meta").locator(".connection-ads-metrics dt").allTextContents(),["Advertentiekosten","Impressies","Klikken","Aankopen","Aankoopwaarde","ROAS"]);
  checks.central=true;
  await card("meta").getByRole("button",{name:"Verbinding testen"}).click();
  await card("facebook").locator(".connection-central-account").first().waitFor();
  assert.equal(await card("facebook").locator(".connection-central-account").count(),2);
  assert(await card("facebook").getByText("Bereik blijft per account", {exact:false}).isVisible());
  await card("facebook").getByRole("combobox",{name:"Filter op taal"}).selectOption("en");
  assert.equal(await card("facebook").locator(".connection-central-account").count(),1);
  assert.match(await card("facebook").locator(".connection-central-account").innerText(),/FinalVit · EN/);
  await card("facebook").getByRole("button",{name:"Synchroniseren"}).click();
  await card("facebook").getByText("Facebook Insights-rapport bijgewerkt.").waitFor();
  checks.central=false;
 }
}
async function orders(page,w){
 const scope="#workspaceScope";
 await page.locator("#topSearch").click();
 await page.locator("#workspaceSearchInput").fill("Bestellingen");
 await page.locator("#workspaceSearchResults button").click();
 await page.waitForFunction(()=>document.querySelector(".order-result-heading")?.textContent.includes("26")&&document.querySelector("#orderSyncStatus")?.textContent.includes("Geactualiseerd"));
 const list=page.locator(w<=1050?".order-mobile-row":".order-ref");
 await page.waitForFunction(()=>document.querySelector("#orderSyncStatus")?.textContent.includes("Geactualiseerd"));
 await page.waitForFunction(()=>document.querySelector("#orderTodayCount")?.textContent==="2");
 assert((await page.locator("#orderTodayAmount").innerText()).includes("115,50"));
 await page.waitForFunction(()=>document.querySelector("#orderGrowthNew")?.textContent==="12");
 assert.equal(await page.locator("#orderGrowthMix").innerText(),"12 / 9");
 assert.equal(await page.locator("#orderLifetimeCustomers").innerText(),"725");
 assert((await page.locator("#orderLifetimeRecords").innerText()).includes("1.743"));
 assert.equal(await page.locator("#orderGrowthOrigin").innerText(),"6 / 3");
 assert((await page.locator("#orderGrowthDelta").innerText()).includes("+50%"));
 assert.equal(await page.locator(".order-growth-detail").getAttribute("open"),null);
 const summary=await page.locator(".order-summary").boundingBox();assert(summary.height<=(w>1050?110:180),"Compact summary at "+w+": "+summary.height);
 await page.waitForFunction(()=>[...document.querySelectorAll(".order-flag img")].some(e=>e.getBoundingClientRect().width>0&&e.complete&&e.naturalWidth>0));
 await page.locator(".order-growth-detail summary").click();
 assert((await page.locator("#orderGrowthDetail").innerText()).includes("42"));
 assert((await page.locator("#orderGrowthDetail").innerText()).includes("oorzakelijk"));
 assert((await page.locator("#orderGrowthDetail").innerText()).includes("1,7%"));
 assert((await page.locator("#orderGrowthDetail").innerText()).includes("10 → 14"));
 await page.locator(".order-growth-detail summary").click();
 // Changing analytics periods is a cache-only request; the handling list remains intact.
 const otherRequests=[];
 const watch=request=>{if(request.url().includes("/orders.php")&&request.method()==="POST"){const q=request.postDataJSON();otherRequests.push(q.action)}};
 page.on("request",watch);
 await page.locator("#orderPeriodSelect").selectOption("7");
 await page.waitForFunction(()=>document.querySelector("#orderGrowthNew")?.textContent==="3");
 assert.equal(await page.locator("#orderGrowthMix").innerText(),"3 / 2");
 assert.equal(await page.locator("#orderLifetimeCustomers").innerText(),"725");
 assert.equal(await list.count(),25);
 assert.deepEqual(otherRequests,["growth"]);
 await page.locator("#orderPeriodSelect").selectOption("custom");
 assert(await page.locator("#orderCustomPeriod").isVisible());
 await page.locator("#orderCustomPeriod input[name=from]").fill("2026-11-15");
 await page.locator("#orderCustomPeriod input[name=to]").fill("2026-11-17");
 await page.locator("#orderCustomPeriod button[type=submit]").click();
 await page.waitForFunction(()=>document.getElementById("orderGrowthDetail").textContent.includes("2026-11-15 – 2026-11-17"));
 assert.equal(await list.count(),25);
 await page.locator("#orderPeriodSelect").selectOption("28");
 await page.waitForFunction(()=>document.querySelector("#orderGrowthNew")?.textContent==="12");
 assert.equal(await page.locator("#orderCustomPeriod").isVisible(),false);
 assert.deepEqual(otherRequests,["growth","growth","growth"]);
 page.off("request",watch);
 if(w===1440){
  assert.equal(await page.locator("#nav .nav-children.nested").count(),0);
  await page.locator("#nav .nav-branch-toggle").click();
  assert.equal(await page.locator("#nav .nav-children.nested button").count(),4);
  await page.locator("#nav .nav-branch-toggle").click();
  assert.equal(await page.locator("#nav .nav-children.nested").count(),0);
 }
 assert.equal(await list.count(),25);assert(await list.first().isVisible());
 assert((await page.locator(".order-results").innerText()).includes("Fixture Customer 1"));
 assert((await page.locator(".order-results").innerText()).includes("Terugkerend (3)"));
 assert((await page.locator(".order-results").innerText()).includes("Google · organisch"));
 assert.equal(await page.locator(".order-col-channel").count(),0);
 const quick=page.locator(w<=1050?".order-mobile-main":".order-quick-toggle").first();
 const fullRow=page.locator(w<=1050?".order-mobile-row":".order-table .order-click-row").first();
 const rowCell=fullRow.locator(w<=1050?".order-mobile-total":".order-customer");
 if(w===1440){await rowCell.hover();assert.equal(await fullRow.evaluate(e=>getComputedStyle(e).cursor),"pointer");await page.waitForFunction(()=>{const e=document.querySelector(".order-table .order-click-row");return e&&getComputedStyle(e).backgroundColor!=="rgba(0, 0, 0, 0)"})}
 await rowCell.click();assert.equal(await quick.getAttribute("aria-expanded"),"true");
 const quickContent=page.locator(".order-quick-content:visible");await quickContent.waitFor();await page.waitForFunction(()=>[...document.querySelectorAll(".order-quick-content")].some(e=>e.textContent.includes("Fixture Cod Liver Oil")));
 assert.equal(await quickContent.locator("img.order-thumbnail").count(),1);
 await page.waitForFunction(()=>[...document.querySelectorAll(".order-thumbnail")].some(img=>img.getBoundingClientRect().width>0&&img.complete&&img.naturalWidth>0));
 await page.screenshot({path:"browser-qa/order-quick-"+w+".png"});await rowCell.click();assert.equal(await quick.getAttribute("aria-expanded"),"false");
 await quick.focus();await quick.press("Enter");await quickContent.waitFor();assert.equal(await quick.getAttribute("aria-expanded"),"true");await quick.press("Enter");assert.equal(await quick.getAttribute("aria-expanded"),"false");
 if(w===1440){await page.locator(".order-column-menu summary").click();await page.locator("[data-order-column=channel]").check();assert(await page.locator("th.order-col-channel").isVisible());await page.waitForFunction(()=>document.getElementById("preferenceStatus").textContent.includes("Opgeslagen"));assert(prefs.martijn.orderColumns.includes("channel"));await page.locator("[data-order-column=channel]").uncheck();await page.locator(".order-column-menu summary").click();}
 if(w===390){const ctrl=page.context().__orderFixtureControl;ctrl.delay(700);ctrl.fail(true);await page.locator("#orderRefresh").click();await page.locator("#orderSyncStatus .order-spinner").waitFor();assert.equal(await list.count(),25);await page.waitForFunction(()=>document.querySelector("#orderSyncStatus")?.textContent.includes("actualiseren mislukt"));assert.equal(await list.count(),25);ctrl.fail(false);ctrl.delay(0);await page.locator("#orderRefresh").click();await page.waitForFunction(()=>document.querySelector("#orderSyncStatus")?.textContent.includes("Geactualiseerd"));}
 await withinViewport(page,w,"Orders "+w);
 await page.screenshot({path:"browser-qa/orders-"+w+".png"});
 await quick.click();await quickContent.locator("[data-order-open]").click();
 await page.locator(".order-detail-dialog").waitFor({state:"visible"});
 await page.waitForFunction(()=>document.querySelector(".order-detail-body")?.textContent.includes("Fixture Cod Liver Oil"));
 assert((await page.locator(".order-detail-body").innerText()).includes("Fixture payment"));
 const prior=page.locator(".order-prior-item");
 await page.waitForFunction(()=>document.querySelector(".order-prior-title")?.textContent.includes("(2)"));
 assert.equal(await prior.count(),2);
 assert((await prior.first().innerText()).includes("Gast"));
 assert.equal(await prior.first().getAttribute("open"),null);
 assert.equal(await prior.first().locator("img").count(),0);
 await prior.first().locator("summary").click();
 await prior.first().locator("img.order-thumbnail").waitFor({state:"visible"});
 assert((await prior.first().innerText()).includes("Fixture Cod Liver Oil"));
 assert.equal(await prior.nth(1).getAttribute("open"),null);
 await prior.first().locator("summary").click();
 assert.equal(await prior.first().getAttribute("open"),null);
 await page.screenshot({path:"browser-qa/order-detail-"+w+".png"});
 await page.locator(".order-detail-close").click();
 assert.equal(await page.locator(".order-detail-dialog").isVisible(),false);
 assert.equal(await quick.getAttribute("aria-expanded"),"true");await quick.click();
 await page.locator("#orderNext").click();
 await page.waitForFunction(()=>document.querySelector(".order-pagination")?.textContent.includes("Pagina 2")&&document.querySelector("#orderSyncStatus")?.textContent.includes("Geactualiseerd"));
 assert.equal(await list.count(),1);
 assert((await list.first().innerText()).includes("FV-235"));
 await page.locator("#orderStatusFilter").selectOption("processing");
 await page.waitForFunction(()=>document.querySelector(".order-result-heading")?.textContent.includes("13")&&document.querySelector("#orderSyncStatus")?.textContent.includes("Geactualiseerd"));
 assert.equal(await list.count(),13);
 await page.locator("#orderStatusFilter").selectOption("all");
 await page.waitForFunction(()=>document.querySelector(".order-result-heading")?.textContent.includes("26")&&document.querySelector("#orderSyncStatus")?.textContent.includes("Geactualiseerd"));
 await page.locator(".order-search input").fill("FV-260");
 await page.locator(".order-search button").click();
 await page.waitForFunction(()=>document.querySelector(".order-result-heading")?.textContent.includes("1 bestellingen")&&document.querySelector("#orderSyncStatus")?.textContent.includes("Geactualiseerd"));
 assert.equal(await list.count(),1);
 await page.locator(scope).selectOption("all");
 await page.waitForFunction(()=>document.querySelector(".order-result-heading")?.textContent.includes("26")&&document.querySelector("#orderSyncStatus")?.textContent.includes("Geactualiseerd"));
 assert((await page.locator(".orders-panel").innerText()).includes("alleen FinalVit"));
 await page.locator(scope).selectOption("levertraan");
 assert((await page.locator(".orders-panel").innerText()).includes("nog geen orderbron"));
 assert.equal(await page.locator(".order-result-heading").count(),0);
 await page.locator(scope).selectOption("finalvit");
 await page.waitForFunction(()=>document.querySelector(".order-result-heading")?.textContent.includes("26")&&document.querySelector("#orderSyncStatus")?.textContent.includes("Geactualiseerd"));
}

async function dailyWorkspaces(page,w,url){
 await ready(page,url+"?settings=daily&scope=finalvit");
 await page.locator(".daily-workspace").waitFor();
 await page.waitForFunction(()=>document.querySelector(".daily-workspace")?.dataset.selectedRun==="101");
 assert.equal(await page.locator(".daily-source").count(),13);
 assert.equal(await page.locator(".login-card").count(),0);
 assert(await page.locator("#workspaceSidebar").count());
 await withinViewport(page,w,"Daily workspace "+w);
 if(w===1440){
  const grid=await page.locator(".daily-workspace").boundingBox();assert(grid.width>900,"Use the broad desktop workspace");
 }
 await page.screenshot({path:"browser-qa/daily-"+w+".png"});
 await page.locator('[data-daily-run="98"]').click();
 await page.waitForFunction(()=>document.querySelector(".daily-workspace")?.dataset.selectedRun==="98");
 assert.match(await page.locator(".daily-workspace").innerText(),/Nog niet opgehaald/);
 await page.locator("[data-daily-latest]").click();
 await page.waitForFunction(()=>document.querySelector(".daily-workspace")?.dataset.selectedRun==="101");
 await page.locator(".daily-toolbar-tabs [data-daily-view=tracking]").click();
 assert.equal(await page.locator("#workspaceScope").inputValue(),"finalvit","Contextual daily tab retains its explicit report scope");
 await page.locator(".daily-tracking-kpis").waitFor();
 assert(await page.locator(".daily-bar-row").first().isVisible());
 assert.equal(await page.locator(".daily-report-detail[open]").count(),0);
 await withinViewport(page,w,"Tracking workspace "+w);
 await page.screenshot({path:"browser-qa/tracking-"+w+".png"});
 await page.locator('[data-daily-detail="tracking-ga4_detail"] summary').first().click();
 await page.locator('[data-daily-detail="tracking-ga4_detail"][open]').waitFor();
 await withinViewport(page,w,"Tracking detail "+w);
 await page.locator('[data-daily-detail="tracking-ga4_detail"] summary').first().click();
 const scope="#workspaceScope";
 await page.locator(scope).selectOption("levertraan");
 await page.waitForFunction(()=>document.querySelector(".daily-workspace")?.textContent.includes("Nog geen uitgebreide trackingdiagnose beschikbaar"));
 assert.equal(await page.locator(".daily-bar-row").count(),0);
 await page.locator(scope).selectOption("finalvit");
 await page.waitForFunction(()=>document.querySelector(".daily-bar-row"));
 if(w===1440){
  await page.locator("#quickTheme").click();
  await page.waitForFunction(()=>document.body.dataset.portalTheme==="dark");
  await page.locator(".daily-tracking-kpis").waitFor();
  await page.screenshot({path:"browser-qa/tracking-dark.png"});
  await page.locator("#quickTheme").click();
  await page.waitForFunction(()=>document.body.dataset.portalTheme==="light");
  await page.locator(".daily-queue-form button").click();
  await page.waitForFunction(()=>document.querySelector(".daily-workspace")?.dataset.selectedRun==="103");
  await page.waitForFunction(()=>document.querySelector(".daily-workspace")?.dataset.pending==="0",{},{timeout:20000});
  assert.equal(await page.locator(".daily-queue-form button").isEnabled(),true);
 }
 // Optional partial-reference fixture, exercised after the unchanged complete-data checks.
 page.context().__dailyPartialWoo=true;
 await page.locator("[data-daily-refresh]").click();
 const match=page.locator('[data-daily-detail="transaction-match"]');
 for(const [lang,status,subset,excluded] of [["nl","Gedeeltelijk","eenduidige deelverzameling","Uitgesloten betaalgroepen"],["de","Teilweise","eindeutige Teilmenge","Ausgeschlossene Zahlungsgruppen"]]){
  if(lang!=="nl"){
   await page.locator("#personalMenu > summary").click();
   await page.locator("#portalLanguage").selectOption(lang);
   await page.locator("#personalMenu > summary").click();
  }
  await match.locator("summary .daily-chip").filter({hasText:status}).waitFor();
  assert.equal(await match.evaluate(el=>el.open),false,"Partial details initially collapsed "+lang);
  await match.locator("summary").click();
  assert(await match.locator(".daily-note").filter({hasText:subset}).isVisible());
  const excludedRow=match.locator(".daily-check").filter({hasText:excluded});
  assert.equal(await excludedRow.locator("strong").innerText(),"1");
  await withinViewport(page,w,"Partial tracking details "+lang+" "+w);
  await page.screenshot({path:"browser-qa/tracking-partial-"+lang+"-"+w+".png"});
 }
 page.context().__dailyPartialWoo=false;
 await page.locator("#personalMenu > summary").click();
 await page.locator("#portalLanguage").selectOption("nl");
 await page.locator("#personalMenu > summary").click();
 await page.waitForFunction(()=>document.querySelector(".daily-workspace")?.textContent.includes("Tellingverschil GA4 − Woo"));
}
async function nativeFocusVisible(page,selector){
 const labels=page.locator("#mobile-nav .nav-label");
 assert(await labels.evaluateAll(nodes=>nodes.every(el=>!el.offsetHeight||getComputedStyle(el).whiteSpace==="nowrap")),"Mobile labels stay on one line");
 const focus=await page.locator(selector).first().evaluate(el=>{
  const box=el.getBoundingClientRect();
  const header=document.querySelector(".workspace-top").getBoundingClientRect();
  const nav=document.querySelector("#mobile-nav")?.getBoundingClientRect();
  return {active:document.activeElement===el,top:box.top,bottom:box.bottom,above:header.bottom,below:nav?.height?nav.top:innerHeight};
 });
 assert(focus.active&&focus.top>=focus.above&&focus.bottom<=focus.below,"Focus must be visible between fixed bars: "+selector+" "+JSON.stringify(focus));
}
async function nativeSizes(page,context,w,lang,theme,create,save){
 const [title,axis,small,large,other,tab]={
  nl:["Testproduct","Verpakking","Klein","Groot","Proefverpakking","Artikelen & varianten"],
  en:["Test item","Pack","Small","Large","Sample pack","Items & variants"],
  de:["Testartikel","Verpackung","Klein","Groß","Probepackung","Artikel & Varianten"]
 }[lang];
 await page.locator(".hc-catalog .hc-back").press("Enter");
 await page.getByRole("button",{name:create,exact:true}).press("Enter");
 await page.locator(".hc-native-name").fill(title);
 await page.locator(".hc-native-kind").selectOption("variants");
 await page.locator(".hc-native-axis").fill(axis);
 await page.locator(".hc-native-amount").fill("25");
 await page.locator(".hc-native-unit").selectOption("ml");
 const add=page.locator(".hc-native-add"),rows=page.locator(".hc-native-option");
 await add.click();await add.click();
 for(const [i,name] of [small,"Remove",large,other].entries())await rows.nth(i).locator(".hc-native-option-name").fill(name);
 const toggle=page.locator(".hc-native-content-toggle");
 await toggle.press("Enter");
 const mode=i=>rows.nth(i).locator(".hc-native-content-mode");
 await mode(2).selectOption("provided");
 await mode(3).selectOption("unknown");
 const amount=page.locator(".hc-native-content-amount"),unit=page.locator(".hc-native-content-unit");
 await amount.fill("50,5");await unit.selectOption("piece");
 await rows.nth(1).getByRole("button").click();
 assert.equal(await mode(1).inputValue(),"provided");
 assert.equal(await mode(2).inputValue(),"unknown");
 const submit=page.getByRole("button",{name:save,exact:true});
 await submit.press("Enter");
 await nativeFocusVisible(page,".hc-native-content-amount");
 assert.equal(await amount.getAttribute("aria-invalid"),"true");
 assert((await rows.nth(1).getByRole("alert").innerText()).includes(large));
 assert.equal(context.__nativePosts.length,1,"Fractional pieces must be corrected before saving");
 await unit.selectOption("ml");
 await toggle.click();await toggle.click();
 assert.equal(await amount.inputValue(),"50,5","Draft values survive collapsing the size fields");
 await withinViewport(page,w,"Native sizes "+lang+" "+theme);
 await page.locator(".hc-native-options-header").evaluate(el=>window.scrollTo({top:innerWidth>760?0:el.getBoundingClientRect().top+scrollY-80,behavior:"instant"}));
 await page.screenshot({path:"browser-qa/native-sizes-"+lang+"-"+theme+"-"+w+".png",fullPage:w>760,animations:"disabled"});
 await submit.press("Enter");
 await page.getByRole("heading",{name:title,exact:true}).waitFor();
 const payload=context.__nativePosts.at(-1),selections=payload.variations;
 assert.equal(context.__nativeDrafts.length,2);
 assert.deepEqual(payload.variant_contents,[
  {selector:selections[1],mode:"provided",net_content:{value:"50.5",unit:"ml"}},
  {selector:selections[2],mode:"unknown"}
 ]);
 const summary=page.locator(".hc-native-sizes li");
 assert.equal(await summary.count(),3);
 assert.match(await summary.filter({hasText:large}).innerText(),/50[,.]5 ml/);
 assert(!/ml/.test(await summary.filter({hasText:other}).innerText()));
 await page.getByRole("tab",{name:tab,exact:true}).click();
 const cells=page.locator(".hc-native-unit-content");
 assert.deepEqual(await cells.evaluateAll(nodes=>nodes.map(el=>el.dataset.mode)),["unknown","provided","inherited"]);
 assert.match(await cells.nth(1).innerText(),/50[,.]5 ml/);
 assert.match(await cells.nth(2).innerText(),/25 ml/);
 await withinViewport(page,w,"Native article sizes "+lang+" "+theme);
 if(lang==="nl"&&theme==="light"){
  await page.getByRole("tab",{name:"Algemeen",exact:true}).click();
  await page.locator(".hc-catalog .hc-back").evaluate(el=>el.scrollIntoView({block:"start",behavior:"instant"}));
  await page.screenshot({path:"browser-qa/native-sizes-saved-"+w+".png",fullPage:w>760,animations:"disabled"});
  await page.locator(".hc-native-edit").click();
  assert.equal(await summary.count(),2,"Edit lists exceptions separately");
  await page.locator(".hc-native-amount").fill("30");
  await page.getByRole("button",{name:"Wijziging opslaan",exact:true}).click();
  await page.locator(".hc-native-summary").waitFor();
  assert.match(await summary.filter({hasText:small}).innerText(),/30 ml/);
  assert.match(await summary.filter({hasText:large}).innerText(),/50,5 ml/);
  assert(!/ml/.test(await summary.filter({hasText:other}).innerText()));
  await page.locator(".hc-native-edit").click();
  await toggle.press("Enter");
  const id=context.__nativeDrafts.at(-1).id,article=id+"-unit-2";
  const sample=page.locator('.hc-native-option[data-unit-id="'+article+'"]');
  await sample.locator(".hc-native-content-mode").selectOption("provided");
  await sample.locator(".hc-native-content-amount").fill("5");
  await sample.locator(".hc-native-content-unit").selectOption("ml");
  await page.locator(".hc-native-options-header").evaluate(el=>window.scrollTo({top:innerWidth>760?0:el.getBoundingClientRect().top+scrollY-80,behavior:"instant"}));
  await page.screenshot({path:"browser-qa/native-sizes-edit-"+w+".png",fullPage:w>760,animations:"disabled"});
  // Another editor changes a different article. Retrying must not undo their work.
  context.__nativeSpecs[id].variant_contents[0].net_content.value="52";
  context.__nativeRevisions[id]="f".repeat(64);
  const confirm=page.getByRole("button",{name:"Mijn invoer gebruiken",exact:true});
  await page.getByRole("button",{name:"Wijziging opslaan",exact:true}).click();
  await confirm.waitFor();
  assert.match(await page.locator(".hc-native-rename").innerText(),/52 ml/);
  const attempts=context.__nativeRenames.length;
  await page.locator(".hc-native-rename .hc-native-name").press("Enter");
  assert.equal(context.__nativeRenames.length,attempts,"A comparison requires a deliberate choice");
  context.__nativeSizeLocked=true; // The fixture returns a lock on the next read.
  await confirm.click();
  await page.locator(".hc-native-edit").waitFor();
  assert.deepEqual(context.__nativeRenames.at(-1).unit_contents,[{unit_id:article,mode:"provided",net_content:{value:"5",unit:"ml"}}]);
  assert.match(await summary.filter({hasText:other}).innerText(),/5 ml/);
  assert.match(await summary.filter({hasText:large}).innerText(),/52 ml/);
  await page.locator(".hc-native-edit").click();
  assert(await page.locator(".hc-native-amount").isDisabled()&&await page.locator(".hc-native-unit").isDisabled());
  assert.equal(await page.locator(".hc-native-content-mode:enabled").count(),0);
  assert(await page.locator(".hc-native-name").isEnabled());
 }
}
async function nativeLocalized(url,w,lang,theme,create,save){
 const context=await browser.newContext({viewport:{width:w,height:w===820?1180:844}});
 const original=prefs.martijn; prefs.martijn={...original,lang,theme};
 try{
  await setup(context,"martijn");
  const page=await context.newPage(),errors=[];
  page.on("pageerror",e=>errors.push(e.message));page.setDefaultTimeout(10000);
  await ready(page,url+"?report=catalog");
  assert.equal(await page.locator("body").getAttribute("data-portal-theme"),theme);
  await page.getByRole("button",{name:create,exact:true}).press("Enter");
  const input=page.locator(".hc-native-name");
  await input.fill("Fixture product");
  await page.getByRole("button",{name:save,exact:true}).press("Enter");
  await page.locator(".hc-native-confirm input").waitFor();
  assert.equal(context.__nativePosts,undefined,"Automatic name check detects matches even without a manual search");
  await nativeFocusVisible(page,".hc-catalog .hc-alert");
  await withinViewport(page,w,"Native duplicate check "+lang+" "+theme);
  assert.match(await page.locator(".hc-native-results").innerText(),/Fixture product/);
  assert.equal(await page.locator(".hc-native-results strong").first().innerText(),lang==="de"?"1 möglicher Treffer":lang==="nl"?"1 mogelijke overeenkomst":"1 possible match");
  await page.screenshot({path:"browser-qa/native-draft-"+lang+"-"+theme+"-"+w+".png",animations:"disabled"});
  await input.fill("Fixture Prüfung "+lang);
  await page.getByRole("button",{name:save,exact:true}).press("Enter");
  await page.getByRole("heading",{name:"Fixture Prüfung "+lang,exact:true}).waitFor();
  await nativeFocusVisible(page,".hc-catalog .hc-back");
  assert.equal(context.__nativeDrafts.length,1,"Changed name rechecked and draft stored once");
  await nativeSizes(page,context,w,lang,theme,create,save);
  assert.deepEqual(errors,[]);
 }finally{await context.close();prefs.martijn=original}
}
async function catalogLifecycle(url,w){
 const context=await browser.newContext({viewport:{width:w,height:w===1440?1000:844}});
 context.__stockFixture=31;context.__freeFixture=9;context.__freeAsOf="2026-12-23 09:00:00";
 const product=(id,name,stock,free_stock=null,fields={})=>({id,name,brand:"Lifecycle fixture",type:"simple",image:null,languages:["en"],source_ids:[100],source_locale:"en",unit_count:1,flags:[],channels:["finalvit"],stock,free_stock,...fields});
 context.__catalogExtraProducts=[
  product("lifecycle-target","Redirect fixture",2,99),
  product("lifecycle-wrong-scope","Wrong scope fixture",12,null,{channels:["levertraan"]}),
  product("lifecycle-inactive","Inactive fixture",7),
  product("lifecycle-missing","Missing source fixture",null,null,{source_active:false})
 ];
 const state=(value,mode=null,restore=null)=>({state:value,inactive_mode:mode,redirect_product_id:null,restore_state:restore,revision:"0".repeat(64),changed_at:"2026-12-22 09:00:00",publication_state:"local_only"});
 context.__catalogLifecycle={"lifecycle-inactive":state("inactive","temporary"),"lifecycle-missing":state("trashed",null,"active")};
 if(w===1440)context.__catalogExtraProducts.push(
  product("stock-zero","Zero stock fixture",0),product("stock-negative","Negative free fixture",99,-4),product("stock-unknown","Unknown stock fixture",null),
  ...Array.from({length:30},(_,i)=>product("sort-"+i,"Sort fixture "+String(i).padStart(2,"0"),i+1,i===29?1000:null,{brand:"Sorting fixture"}))
 );
 await setup(context,"martijn");const page=await context.newPage(),errors=[];page.on("pageerror",e=>errors.push(e.message));page.setDefaultTimeout(10000);
 await ready(page,url+"?report=catalog");
 // AS-02 native draft browser task: simple and variable product, in real portal and responsive layouts.
 await page.getByRole("button",{name:"+ Nieuw product",exact:true}).click();
 const lookup=page.locator(".hc-native-lookup input[type=search]"),name=page.locator(".hc-native-name");
 const save=page.getByRole("button",{name:"Opslaan als concept",exact:true});
 const loadSaved=page.getByRole("button",{name:"Opgeslagen concept laden",exact:true});
 assert(await lookup.evaluate(el=>document.activeElement===el),"Keyboard starts at duplicate check");
 await name.fill("Fixture new simple");
 await lookup.fill("Fixture product");await lookup.press("Enter");
 await page.locator(".hc-native-result").first().waitFor();
 assert(await page.locator(".hc-native-results").innerText().then(s=>s.includes("Fixture product")),"Existing catalogue product is presented before creation");
 const viewCandidate=page.locator(".hc-native-result button").first();
 context.__detailFailed=true;await viewCandidate.click();
 await page.locator(".hc-alert").filter({hasText:"tijdelijk niet bereikbaar"}).waitFor();
 assert.equal(await name.inputValue(),"Fixture new simple","Failed preview preserves the original input");
 await viewCandidate.click();await page.getByRole("button",{name:/Terug naar invoer/}).click();
 assert.equal(await name.inputValue(),"Fixture new simple","Returning from a candidate keeps the draft");
 await save.click();
 await page.locator(".hc-alert").filter({hasText:"Controleer eerst"}).waitFor();
 assert.equal(context.__nativePosts,undefined,"No draft before duplicate review");
 const confirm=page.locator(".hc-native-confirm input");
 await confirm.check();
 await lookup.fill("Fixture product ");assert.equal(await confirm.count(),0,"Changed search invalidates review and old matches");
 context.__lookupFailed=true;await save.click();
 await page.locator(".hc-alert").filter({hasText:"niet controleren"}).waitFor();
 assert.equal(context.__nativePosts,undefined,"A failed lookup cannot permit saving");
 assert.equal(await name.inputValue(),"Fixture new simple");
 await save.click();await confirm.check();
 // Simulate a committed write followed by a lost response. Retrying must use the exact same request.
 let resumeWrite;
 context.__pauseNativeWrite=new Promise(resolve=>{resumeWrite=resolve});
 context.__lostNativeResponse=true;
 const posted=page.waitForRequest(r=>r.method()==="POST"&&r.url().endsWith("/catalog.php")&&r.postDataJSON().action==="native_draft_create");
 await save.click();await posted;
 assert(await name.isDisabled()&&await save.isDisabled(),"An in-flight save locks all edits");
 assert(await page.locator(".hc-native-form").getByRole("button",{name:"Annuleren",exact:true}).isDisabled());
 resumeWrite();context.__pauseNativeWrite=null;
 const retryDraft=page.locator(".hc-native-form").getByRole("button",{name:"Opnieuw proberen",exact:true});await retryDraft.waitFor();
 assert.equal(await name.inputValue(),"Fixture new simple");assert(await name.isDisabled(),"An uncertain POST keeps its original payload");
 context.__catalogListFailures=1;await retryDraft.click();await loadSaved.waitFor();
 assert.equal(context.__nativePosts.length,2);
 assert.deepEqual(context.__nativePosts[1],context.__nativePosts[0],"The exact request is retried");
 await loadSaved.click();
 await page.getByRole("heading",{name:"Fixture new simple",exact:true}).waitFor();
 assert.equal(context.__nativePosts.length,2,"A list refresh retries GET only");
 await page.getByRole("button",{name:"Basisgegevens aanpassen",exact:true}).click();
 await page.locator(".hc-native-rename .hc-native-name").fill("Fixture renamed simple");
 await page.locator(".hc-native-brand").fill("Testmerk");
 await page.locator(".hc-native-type").selectOption("capsules");
 await page.locator(".hc-native-amount").fill("0,5");
 await page.locator(".hc-native-unit").selectOption("piece");
 await page.getByRole("button",{name:"Wijziging opslaan",exact:true}).click();
 await page.locator(".hc-alert").filter({hasText:"heel aantal"}).waitFor();
 assert.equal(context.__nativeRenames,undefined,"Invalid package count never reaches the API");
 await page.locator(".hc-native-amount").fill("12");
 const created=context.__nativeDrafts[0];
 created.name="Fixture concurrent edit";context.__nativeRevisions={[created.id]:"b".repeat(64)};
 await page.getByRole("button",{name:"Wijziging opslaan",exact:true}).click();
 await page.getByRole("heading",{name:"Fixture concurrent edit",exact:true}).waitFor();
 assert.equal(await page.locator(".hc-native-rename .hc-native-name").inputValue(),"Fixture renamed simple","Revision conflict preserves typed name");
 context.__detailFailed=true;
 await page.getByRole("button",{name:"Mijn invoer gebruiken",exact:true}).click();
 await loadSaved.click();
 await page.getByRole("heading",{name:"Fixture renamed simple",exact:true}).waitFor();
 assert.deepEqual(context.__nativeRenames[1].basics,{product_type:"capsules",brand:"Testmerk",net_content:{value:"12",unit:"piece"}});
 assert.match(await page.locator(".hc-native-summary").innerText(),/12 stuks/);
 assert.equal(context.__nativeRenames.length,2,"Refreshing the accepted rename does not submit another write");

 assert.equal(context.__nativeDrafts.length,1,"Single native draft created once, without an external publication");
 await page.getByRole("button",{name:/Terug naar assortiment/}).click();
 await page.getByRole("button",{name:"+ Nieuw product",exact:true}).click();
 await name.fill("Fixture variants");
 await page.locator(".hc-native-kind").selectOption("variants");
 await page.locator(".hc-native-axis").fill("Taste");
 await page.locator(".hc-native-type").selectOption("gel");
 await page.locator(".hc-native-amount").fill("18,5");
 await page.locator(".hc-native-unit").selectOption("ml");
 assert.equal(await page.locator(".hc-native-option input").count(),2,"Two visible rows when choosing multiple variants");
 await page.getByRole("button",{name:"+ Uitvoering toevoegen",exact:true}).click();
 await page.locator(".hc-native-option button").last().click();
 await page.locator(".hc-native-option input").nth(0).fill("Neutral");
 await page.locator(".hc-native-option input").nth(1).fill("Chocolate");
 await withinViewport(page,w,"Native draft editor "+w);
 await page.evaluate(()=>window.scrollTo({top:0,behavior:"instant"}));
 await page.screenshot({path:"browser-qa/native-draft-"+w+".png",fullPage:w>760,animations:"disabled"});
 await save.scrollIntoViewIfNeeded();
 const target=await save.boundingBox();
 const navTop=await page.locator("#mobile-nav").evaluate(e=>e.getBoundingClientRect().top);
 if(w<=760){
  assert(target.y+target.height<=navTop,"Mobile navigation must not cover the save action");
  await page.screenshot({path:"browser-qa/native-save-"+w+".png",animations:"disabled"});
 }
 await save.click();
 await page.getByRole("heading",{name:"Fixture variants",exact:true}).waitFor();
 await nativeFocusVisible(page,".hc-catalog .hc-back");
 assert.equal(context.__nativeDrafts.length,2,"Variant draft created once");
 assert.match(await page.locator(".hc-native-summary").innerText(),/18,5 ml/);
 assert.deepEqual(context.__nativePosts.at(-1).net_content,{value:"18.5",unit:"ml"});
 assert(context.__nativeLookups.some(([term,byName])=>term==="fixture variants"&&byName==="1"),"The name is checked even when search is skipped");
 await page.getByRole("tab",{name:"Artikelen & varianten",exact:true}).click();
 assert.deepEqual(await page.locator(".hc-catalog .hc-table tbody tr td:first-child").allTextContents(),["Neutral","Chocolate"],"Both submitted variants survive readback");
 await page.getByRole("button",{name:"Verwijderen · Fixture variants",exact:true}).click();
 await page.locator('.hc-lifecycle-dialog[data-lifecycle-action="trash"]').getByRole("button",{name:"Naar prullenbak",exact:true}).click();
 await page.getByRole("tab",{name:"Prullenbak",exact:true}).click();
 await page.getByRole("button",{name:"Terugzetten · Fixture variants",exact:true}).click();
 await page.getByRole("button",{name:"Terugzetten · Fixture variants",exact:true}).waitFor({state:"detached"});
 assert.equal(context.__catalogLifecycle["native-fixture-1"].state,"active");
 context.__nativePaused=true;
 await ready(page,url+"?report=catalog");
 await page.locator('tr[data-product-id="native-fixture-1"] .hc-product').click();
 await page.getByText("Dit concept is alleen te bekijken.",{exact:true}).waitFor();
 assert.equal(await page.locator(".hc-native-edit,.hc-product-delete").count(),0);
 await page.getByRole("tab",{name:"Verkoopkanalen",exact:true}).click();
 assert.equal(await page.locator(".hc-catalog input[type=checkbox]:enabled").count(),0,"Paused native channel plan read only");
 context.__nativePaused=false;
 context.__lifecycleActions=[];
 // Restore the unrelated stock/lifecycle fixture to its original catalogue size.
 context.__nativeDrafts=[];await ready(page,url+"?report=catalog");
 const row=()=>page.locator('tr[data-product-id="fixture-product"]');
 await row().waitFor();
 assert.equal((await row().locator(".hc-stock-value").innerText()).trim(),"9","Table contains only the effective stock number");
 assert.equal(await row().locator(".hc-stock-pencil").count(),0);
 assert.equal(await row().locator(".hc-stock-number").getAttribute("title"),null,"No stock source tooltip on number");
 await row().locator(".hc-stock-number").click();
 const stockDialog=page.locator(".hi-stock-dialog");await stockDialog.waitFor();
 assert.equal(await stockDialog.locator("[data-inv-quantity]").inputValue(),"31");
 assert.equal(await stockDialog.locator(".hi-free-observation strong").innerText(),"Vrije voorraad Exact: 9");
 await stockDialog.locator(".hc-stock-close").click();
 if(w===1440){
  const sort=page.locator("[data-stock-sort]"),ids=()=>page.locator(".hc-table tbody tr[data-product-id]").evaluateAll(rows=>rows.map(r=>r.dataset.productId));
  assert.equal(await sort.locator("..").getAttribute("aria-sort"),"none");
  await sort.click();assert.equal(await sort.locator("..").getAttribute("aria-sort"),"descending");
  assert.deepEqual((await ids()).slice(0,2),["sort-29","lifecycle-target"],"Sort uses free stock and the entire list before pagination");
  const first=await ids();assert.equal(first.length,25);
  await page.locator(".hc-pagination").getByRole("button",{name:"›",exact:true}).click();
  const descending=[...first,...await ids()];
  assert.equal(descending.length,37);assert.equal(descending.at(-1),"stock-unknown");
  assert(descending.indexOf("stock-zero")<descending.indexOf("stock-negative"),"Zero remains known stock above negative free stock in descending order");
  await sort.click();assert.equal(await sort.locator("..").getAttribute("aria-sort"),"ascending");
  assert.deepEqual((await ids()).slice(0,2),["stock-negative","stock-zero"],"Ascending sort distinguishes negative, zero and unknown stock");
  await page.locator(".hc-pagination").getByRole("button",{name:"›",exact:true}).click();assert.equal((await ids()).at(-1),"stock-unknown","Unknown stays last in both directions");
  await page.getByLabel("Merk",{exact:true}).selectOption("Sorting fixture");
  assert.equal((await ids())[0],"sort-0","Filtering resets pagination while retaining sort");
  await sort.click();assert.equal((await ids())[0],"sort-29");
  await page.getByRole("searchbox",{name:"Zoek product, merk of bron-ID",exact:true}).fill("Sort fixture 0");
  assert.equal((await ids())[0],"sort-9","Search results retain the chosen sort");
  await page.getByLabel("Merk",{exact:true}).selectOption("");
  await page.getByRole("searchbox",{name:"Zoek product, merk of bron-ID",exact:true}).fill("Fixture product");
 }
 const dialog=page.locator('.hc-lifecycle-dialog[data-lifecycle-action="availability"]');
 const openStatus=async()=>{await row().getByRole("button",{name:"Productstatus · Fixture product",exact:true}).click();await dialog.waitFor()};
 await openStatus();assert(await dialog.getByRole("radio",{name:"Actief",exact:true}).isChecked());
 assert(await dialog.getByRole("button",{name:"Opslaan",exact:true}).isDisabled());
 await dialog.getByRole("radio",{name:"Inactief",exact:true}).check();
 await dialog.getByRole("button",{name:"Annuleren",exact:true}).click();await dialog.waitFor({state:"detached"});
 assert.equal((context.__lifecycleActions||[]).length,0,"Cancelling status writes nothing");
 assert.equal(await row().locator(".hc-availability").innerText(),"Actief");
 await openStatus();await dialog.getByRole("radio",{name:"Inactief",exact:true}).check();context.__lifecycleError="catalog_lifecycle_conflict";
 await dialog.getByRole("button",{name:"Opslaan",exact:true}).click();
 await dialog.getByText(/^De productstatus is intussen gewijzigd/).waitFor();
 assert(await dialog.isVisible());assert.equal(context.__catalogLifecycle["fixture-product"].state,"active","A failed status write leaves the product active");
 await dialog.getByRole("button",{name:"Annuleren",exact:true}).click();
 await openStatus();await dialog.getByRole("radio",{name:"Inactief",exact:true}).check();
 await dialog.getByRole("radio",{name:"Tijdelijk niet op voorraad",exact:true}).check();
 await dialog.getByRole("button",{name:"Opslaan",exact:true}).click();await dialog.waitFor({state:"detached"});
 await page.waitForFunction(()=>document.querySelector('tr[data-product-id="fixture-product"] .hc-availability')?.textContent==="Inactief");
 assert.equal(context.__stockFixture,31);assert.equal(context.__freeFixture,9);
 if(w===1440)assert.equal(await page.locator("[data-stock-sort]").locator("..").getAttribute("aria-sort"),"descending","Sort survives successful data reload");
 await openStatus();assert(await dialog.getByRole("radio",{name:"Inactief",exact:true}).isChecked());assert(await dialog.getByRole("radio",{name:"Tijdelijk niet op voorraad",exact:true}).isChecked());
 await dialog.getByRole("radio",{name:"Doorverwijzen naar een ander product",exact:true}).check();
 assert(await dialog.getByRole("button",{name:"Opslaan",exact:true}).isDisabled());
 assert.equal(await dialog.locator('[data-redirect-product-id="fixture-product"],[data-redirect-product-id="lifecycle-inactive"],[data-redirect-product-id="lifecycle-missing"]').count(),0,"Self, inactive and trashed products cannot be chosen as redirect");
 await dialog.getByRole("searchbox",{name:"Zoek actief product",exact:true}).fill("Wrong scope");
 await dialog.locator('[data-redirect-product-id="lifecycle-wrong-scope"]').click();
 await dialog.getByRole("button",{name:"Opslaan",exact:true}).click();await dialog.getByText(/^Het gekozen product is niet beschikbaar voor dezelfde kanalen en talen/).waitFor();
 assert.equal(context.__catalogLifecycle["fixture-product"].inactive_mode,"temporary","Scope error keeps prior configuration");
 await dialog.getByRole("searchbox",{name:"Zoek actief product",exact:true}).fill("Redirect fixture");
 await dialog.locator('[data-redirect-product-id="lifecycle-target"]').click();
 await dialog.getByRole("button",{name:"Opslaan",exact:true}).click();await dialog.waitFor({state:"detached"});
 assert.equal(context.__catalogLifecycle["fixture-product"].redirect_product_id,"lifecycle-target");
 await page.reload();await row().waitFor();await openStatus();
 assert(await dialog.getByRole("radio",{name:"Doorverwijzen naar een ander product",exact:true}).isChecked());
 await dialog.getByText("Gekozen: Redirect fixture",{exact:true}).waitFor();
 await withinViewport(page,w,"Product status redirect "+w);await page.screenshot({path:"browser-qa/catalog-lifecycle-redirect-"+w+".png"});
 await dialog.getByRole("button",{name:"Annuleren",exact:true}).click();
 await row().locator(".hc-product").click();
 const remove=page.getByRole("button",{name:"Verwijderen · Fixture product",exact:true}),trashDialog=page.locator('.hc-lifecycle-dialog[data-lifecycle-action="trash"]');
 await remove.click();await trashDialog.waitFor();
 await trashDialog.getByText(/Dit verplaatst het hele product met alle artikelen, varianten en taalversies/).waitFor();
 const beforeCancel=context.__lifecycleActions.length;
 await trashDialog.getByRole("button",{name:"Annuleren",exact:true}).click();assert.equal(context.__lifecycleActions.length,beforeCancel,"Cancelling trash writes nothing");
 await remove.click();await trashDialog.waitFor();context.__lifecycleError="catalog_lifecycle_conflict";
 await trashDialog.getByRole("button",{name:"Naar prullenbak",exact:true}).click();await trashDialog.getByText(/^De productstatus is intussen gewijzigd/).waitFor();
 assert.equal(context.__catalogLifecycle["fixture-product"].state,"inactive");assert(await remove.isVisible());
 await trashDialog.getByRole("button",{name:"Annuleren",exact:true}).click();await remove.click();await trashDialog.waitFor();
 await trashDialog.getByRole("button",{name:"Naar prullenbak",exact:true}).click();await trashDialog.waitFor({state:"detached"});
 assert.equal(await row().count(),0);assert.equal(context.__catalogLifecycle["fixture-product"].state,"trashed");
 await page.getByRole("tab",{name:"Prullenbak",exact:true}).click();await row().waitFor();
 const restore=row().getByRole("button",{name:"Terugzetten · Fixture product",exact:true});assert(await restore.isEnabled());
 assert.equal(await row().getByRole("button").count(),1,"Restore is the only action in a trash row");
 assert.equal(await row().getByRole("link").count(),0,"Trash has no link to an editable detail");
 assert.equal(await row().locator("input,select,textarea,[contenteditable=true]").count(),0,"Trash has no editable fields");
 const identity=row().locator("td").first();
 assert.equal(await identity.locator('button,a[href],[tabindex],[role="button"],[role="link"]').count(),0,"Trash product identity is not a keyboard action");
 await page.getByRole("searchbox",{name:"Zoek in prullenbak",exact:true}).focus();await page.keyboard.press("Tab");
 assert(await restore.evaluate(el=>el===document.activeElement),"Keyboard focus skips the read-only identity and reaches restore");
 const identityRequests=[],observeIdentityRequest=req=>{if(new URL(req.url()).pathname.endsWith("/catalog.php"))identityRequests.push(req.method())};
 page.on("request",observeIdentityRequest);
 try{
  await identity.click();await page.evaluate(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve))));
  assert.equal(await page.getByRole("tab",{name:"Prullenbak",exact:true}).getAttribute("aria-selected"),"true");
  assert.equal(await page.locator(".hc-title-line").count(),0,"Clicking a trash identity does not open product detail");
  assert.deepEqual(identityRequests,[],"Clicking a trash identity does not request or mutate catalogue data");
 }finally{page.off("request",observeIdentityRequest)}
 assert(await page.getByRole("button",{name:"Terugzetten · Missing source fixture",exact:true}).isDisabled());
 await withinViewport(page,w,"Catalogue trash "+w);await page.screenshot({path:"browser-qa/catalog-trash-"+w+".png"});
 context.__lifecycleError="catalog_lifecycle_conflict";await restore.click();
 await page.getByText(/^De productstatus is intussen gewijzigd/).waitFor();assert.equal(context.__catalogLifecycle["fixture-product"].state,"trashed");
 context.__failCatalogRefreshAfterAction="restore";const beforeRestore=context.__lifecycleActions.length;
 await restore.click();await row().waitFor({state:"detached"});
 await page.getByText(/^De wijziging is opgeslagen. De vernieuwde productlijst kon niet worden opgehaald/).waitFor();
 assert.equal(context.__catalogLifecycle["fixture-product"].state,"inactive");assert.equal(context.__lifecycleActions.length,beforeRestore+1,"Successful restore is sent once even when refresh fails");
 const retry=page.getByRole("button",{name:"Assortiment opnieuw laden",exact:true});await retry.click();await retry.waitFor({state:"detached"});
 assert.equal(context.__lifecycleActions.length,beforeRestore+1,"Recovery only reads the catalogue and never repeats the restore");
 await page.getByRole("tab",{name:"Producten",exact:true}).click();await row().waitFor();
 assert.equal(await row().locator(".hc-availability").innerText(),"Inactief");
 assert.equal((await row().locator(".hc-stock-value").innerText()).trim(),"9");
 assert.equal(context.__catalogLifecycle["fixture-product"].inactive_mode,"redirect");assert.equal(context.__catalogLifecycle["fixture-product"].redirect_product_id,"lifecycle-target");
 assert.equal(context.__stockFixture,31);assert.equal(context.__freeFixture,9);assert.equal((context.__inventoryActions||[]).length,0,"Lifecycle flow never calls inventory mutations");
 assert.deepEqual(errors,[],"Lifecycle page errors at "+w);await context.close();
 console.log("Catalogue lifecycle, stock detail and "+(w===1440?"whole-list sorting, ":"")+"cancel/error/trash/restore at "+w+" OK");
}
(async()=>{
 await new Promise(resolve=>server.listen(0,"127.0.0.1",resolve));const url="http://127.0.0.1:"+server.address().port+"/";
 browser=await chromium.launch({executablePath:chrome,args:["--no-sandbox","--disable-dev-shm-usage"]});
 fs.mkdirSync("browser-qa",{recursive:true});
 const formContext=await browser.newContext(),formPage=await formContext.newPage();
 await formPage.goto(url+"__woo_form_origin_test");
 await Promise.all([formPage.waitForNavigation(),formPage.getByRole("button",{name:"Submit fixture"}).click()]);
 assert.equal((await formPage.locator("body").innerText()).trim(),new URL(url).origin,"Same-origin Woo form sends actual Origin, not null");
 await formContext.close();console.log("WooCommerce native form Origin regression OK");
 for(const w of [1440,390,320]){
  const context=await browser.newContext({viewport:{width:w,height:900},reducedMotion:"no-preference"});
  const p=await context.newPage();await p.goto(url+"__login_motion_test");
  assert(await p.locator(".brand-emblem").isVisible());
  assert(await p.locator(".brand-waves svg").isVisible());
  assert.equal(await p.locator(".login-card").evaluate(el=>getComputedStyle(el).animationName),"hm-login-form");
  await p.locator('input[name=email]').fill("fixture@example.test");
  await p.locator('input[name=password]').fill("fixture-only");
  await p.locator("[data-password-toggle]").click();
  assert.equal(await p.locator('input[name=password]').getAttribute("type"),"text");
  assert(await p.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+1));
  await p.screenshot({path:"browser-qa/login-glass-"+w+".png",animations:"disabled"});
  await p.emulateMedia({reducedMotion:"reduce"});assert.equal(await p.locator(".brand-emblem").evaluate(el=>getComputedStyle(el).animationName),"none");
  await context.close();
 }
 for(const w of [1440,820,390,320]){
  if(w===390)noticePrefs.martijn={configured:false,types:[],read:[]};
  const context=await browser.newContext({viewport:{width:w,height:w===1440?1000:w===820?1180:844},deviceScaleFactor:1});
  await setup(context,"martijn");const page=await context.newPage(),errors=[];page.on("pageerror",e=>errors.push(e.message));page.setDefaultTimeout(10000);
  await ready(page,url);
  assert.equal(await page.locator("#pageTitle").textContent(),"Holomed");
  await page.locator("#holomedNoticeButton").waitFor();
  if(w===1440||w===390){
   const bell=page.locator("#holomedNoticeButton"),nd=page.locator(".hn-dialog");
   await bell.click();await nd.waitFor();
   const configure=nd.getByRole("button",{name:"Mijn notificaties instellen",exact:true});
   const settings=nd.getByRole("button",{name:"Mijn instellingen",exact:true});
   await settings.click();
   const stock=nd.getByRole("checkbox",{name:/Voorraad onder minimum/}),due=nd.getByRole("checkbox",{name:/Wekelijkse voorraadimport nodig/});
   await stock.check();await due.check();
   await nd.getByRole("checkbox",{name:/Nieuwe betaalde bestelling/}).check();
   await nd.getByRole("combobox",{name:"Geluid bij bestelling",exact:true}).selectOption("register");
   await nd.getByRole("slider",{name:"Geluidsvolume",exact:true}).evaluate(el=>{el.value="75";el.dispatchEvent(new Event("input",{bubbles:true}))});
   await nd.getByRole("button",{name:"Beluister geluid",exact:true}).click();
   await nd.getByText("Geluid is op dit apparaat geactiveerd.",{exact:true}).waitFor();
   await nd.getByRole("button",{name:"Mijn voorkeuren opslaan"}).click();
   await nd.getByText("Jouw voorkeuren zijn opgeslagen.",{exact:true}).waitFor();
   await nd.locator(".hn-item").first().waitFor();assert.equal(await nd.locator(".hn-item").count(),3);
   assert.equal(noticePrefs.martijn.sound,"register");assert.equal(noticePrefs.martijn.volume,75);
   await nd.getByRole("button",{name:"Naar bestellingen",exact:true}).waitFor();
   await nd.getByRole("button",{name:"Alles gelezen",exact:true}).click();
   await page.waitForFunction(()=>document.getElementById("holomedNoticeBadge").hidden);
   assert.equal(await nd.locator(".hn-item.is-read").count(),3);
   await page.screenshot({path:"browser-qa/notifications-"+w+".png"});
   await nd.locator(".hn-close").click();
   await withinViewport(page,w,"Notifications "+w);
   if(w===1440){
    await ready(page,url+"?settings=users");await page.getByText("Voorraad onder minimum · Wekelijkse voorraadimport nodig · Nieuwe betaalde bestelling",{exact:true}).waitFor();
    await page.getByText("Nog niet ingesteld",{exact:true}).waitFor();await ready(page,url)
   }
  }
  assert.equal(await page.locator("#workspaceScope").inputValue(),"all");
  assert.equal(await page.locator("#workspaceSidebar #workspaceScope").count(),0);
  assert(await page.locator("#pageScopeControl").isHidden());
  assert.equal(await page.locator("#navSearch").count(),0);
  assert.deepEqual(await page.locator("#workspaceScope optgroup").evaluateAll(xs=>xs.map(x=>x.label)),["Eigen websites","Marktplaatsen","Groothandel / B2B"]);
  await page.locator(".hm-channel-overview").waitFor();
  assert.equal(await page.locator(".hm-channel-group").count(),3);
  assert(await page.locator("[data-hm-plans]").textContent().then(s=>s.includes("nog geen live koppeling")));
  if(w===1440){
   assert(await page.locator("#brandHome .hm-brand-logo").isVisible());
   assert.equal(await page.locator("#brandHome strong").count(),0);
   assert(await page.locator("#brandHome .hm-brand-logo").evaluate(img=>img.complete&&img.naturalWidth>0));
   const sidebar=page.locator("#sidebarToggle");
   assert.equal(await sidebar.getAttribute("aria-expanded"),"true");
   assert((await page.locator("#portalShell").evaluate(el=>getComputedStyle(el).transitionProperty)).includes("grid-template-columns"));
   await sidebar.click();
   await page.waitForFunction(()=>getComputedStyle(document.getElementById("portalShell")).gridTemplateColumns.split(" ")[0]==="64px");
   assert.equal(await sidebar.getAttribute("aria-expanded"),"false");
   assert(await page.locator(".hm-rail-emblem").isVisible());
   await page.screenshot({path:"browser-qa/glass-rail-1440.png",animations:"disabled"});
   await sidebar.click();
   await page.waitForFunction(()=>getComputedStyle(document.getElementById("portalShell")).gridTemplateColumns.split(" ")[0]==="240px");
   assert.equal(await sidebar.getAttribute("aria-expanded"),"true");
   await page.waitForFunction(()=>document.getElementById("preferenceStatus").textContent.includes("Opgeslagen"));
   await page.evaluate(()=>selectPage("Bestellingen"));
   assert.equal(await page.locator("#nav button[aria-current=page]").count(),1);
   assert.equal(await page.locator("#nav .nav-children").evaluate(el=>getComputedStyle(el).borderLeftWidth),"0px");
   assert.equal(await page.locator("#nav button[aria-current=page]").textContent(),"Bestellingen");
   await page.locator("#nav .nav-branch-toggle").click();
   await page.locator("#nav .nav-children.nested").waitFor({state:"visible"});
   await page.waitForFunction(()=>{const el=document.querySelector("#nav .nav-children.nested");return el&&el.getBoundingClientRect().height>0&&el.getAnimations().every(a=>a.playState!=="running")});
   assert.equal(await page.locator("#nav .nav-branch-toggle").getAttribute("aria-expanded"),"true");
   assert.equal(await page.locator("#nav .nav-children.nested .nav-sub").count(),4);
   await page.evaluate(()=>selectPage("Dashboard"));
   assert.equal(await page.locator("#workspaceScope").inputValue(),"all");
   await page.emulateMedia({reducedMotion:"reduce"});
   assert.equal(await page.locator("#portalShell").evaluate(el=>getComputedStyle(el).transitionProperty),"none");
   await page.emulateMedia({reducedMotion:"no-preference"});
   assert(await page.evaluate(()=>{document.body.dataset.reduceMotion="true";const disabled=getComputedStyle(document.getElementById("portalShell")).transitionProperty==="none";document.body.dataset.reduceMotion="false";return disabled}));
  }else if(w===820){
   await page.locator("#sidebarToggle").click();
   assert.equal(await page.locator("#sidebarToggle").getAttribute("aria-expanded"),"true");
   await page.locator("#sidebarToggle").click();
   assert.equal(await page.locator("#sidebarToggle").getAttribute("aria-expanded"),"false");
  }
  await page.waitForSelector("[data-woo-sales] .paid-sales-kpis");
  assert.equal(await page.locator("[data-woo-sales] .paid-sales-kpis .metric").count(),4);
  assert((await page.locator("[data-woo-sales] .paid-sales-kpis").innerText()).includes("115,50"));
  assert((await page.locator("[data-woo-sales] .paid-sales-kpis").innerText()).includes("Bekend deel"));
  await page.locator("[data-woo-sales] details summary").first().click();
  assert(await page.locator("[data-woo-sales] table").first().isVisible());
  await withinViewport(page,w,"Paid sales details "+w);
  await page.locator("[data-woo-sales] details summary").first().click();
  await withinViewport(page,w,"Dashboard "+w);
  assert(await page.locator(".dashboard-kpi-strip").isVisible());
  assert((await page.locator(".dashboard-kpi-strip").innerText()).includes("115,50"));
  assert.equal(await page.locator("#chartSalesSource").inputValue(),"current");
  assert((await page.locator('[data-id="chart"] .detailtable').textContent()).includes("115,50"));
  assert((await page.locator('[data-id="chart"] .legend').textContent()).includes("2025 · lijn (12/12)"));
  assert((await page.locator('[data-id="chart"] .detailtable').textContent()).includes("Historisch overzicht · andere definitie"));
  assert.equal(await page.locator("#commerceSalesSource").inputValue(),"current");
  if(w===1440){
   await page.locator("#chartSalesSource").selectOption("historical");
   assert.equal(await page.locator("#commerceSalesSource").inputValue(),"historical");
   assert((await page.locator('[data-id="chart"] .detailtable').textContent()).includes("2.000,00"));
   assert((await page.locator(".dashboard-kpi-strip").innerText()).includes("115,50"));
   await page.locator("#commerceSalesSource").selectOption("current");
   assert.equal(await page.locator("#chartSalesSource").inputValue(),"current");
   // A later daily cache is picked up on focus, without a new import or page reload.
   salesFixtureOverride=JSON.parse(JSON.stringify(paidSalesFixture).replaceAll("115.50","215.50").replaceAll("125.50","225.50").replaceAll("2026-12-10T07:00:00Z","2026-12-10T08:00:00Z"));
   await page.evaluate(()=>{paidSalesLastRead=0;window.dispatchEvent(new Event("focus"))});
   await page.waitForFunction(()=>document.querySelector(".dashboard-kpi-strip")?.textContent.includes("215,50"));
   assert((await page.locator('[data-id="chart"] .detailtable').textContent()).includes("215,50"));
   await page.evaluate(()=>selectPage("Business"));
   await page.locator("[data-woo-sales] .paid-sales-kpis").waitFor();
   assert((await page.locator("[data-woo-sales] .paid-sales-kpis").innerText()).includes("215,50"));
   await page.evaluate(()=>selectPage("Finance"));
   assert((await page.locator("[data-woo-sales] .paid-sales-kpis").innerText()).includes("215,50"));
   await page.evaluate(()=>selectPage("Dashboard"));
   salesFixtureFailure=true;
   await page.evaluate(()=>{paidSalesLastRead=0;window.dispatchEvent(new Event("focus"))});
   await page.waitForFunction(()=>document.querySelector("[data-woo-sales]")?.textContent.includes("Uitlezen mislukt"));
   assert((await page.locator(".dashboard-kpi-strip").innerText()).includes("215,50"));
   salesFixtureFailure=false;salesFixtureOverride=null;
   await page.evaluate(()=>refreshPaidSales(true));
   await page.waitForFunction(()=>document.querySelector(".dashboard-kpi-strip")?.textContent.includes("115,50"));
  }
  assert.equal(await page.locator("#groupTabs").isVisible(),false);
  assert.equal(await page.locator("#statsTabs").isVisible(),false);
  await page.screenshot({path:"browser-qa/dashboard-"+w+".png"});
  if(w===1440){
   await page.locator("#favoritePage").click();await page.waitForFunction(()=>document.getElementById("favoritePage").getAttribute("aria-pressed")==="true");
   await page.waitForFunction(()=>document.getElementById("preferenceStatus").textContent.includes("Opgeslagen"));
   assert(prefs.martijn.favorites.includes("Dashboard"));
   await page.locator("#manageFavorites").click();
   await page.locator("#workspaceDialogBody button[aria-label='Omhoog Dashboard']").click();
   await page.locator("#closeWorkspaceDialog").click();
   await page.waitForFunction(()=>document.getElementById("preferenceStatus").textContent.includes("Opgeslagen"));
   assert.notEqual(prefs.martijn.favorites.at(-1),"Dashboard");
   await page.locator("#quickTheme").click();
   await page.waitForFunction(()=>document.body.dataset.portalTheme==="dark"&&document.getElementById("preferenceStatus").textContent.includes("Opgeslagen"));
   await page.reload();await page.waitForSelector("#portalShell:not([hidden])");
   assert.equal(await page.locator("body").getAttribute("data-portal-theme"),"dark");
   assert.equal(await page.locator("#favoritePage").getAttribute("aria-pressed"),"true");
   await page.locator("#quickTheme").click();
   await page.waitForFunction(()=>document.body.dataset.portalTheme==="light"&&document.getElementById("preferenceStatus").textContent.includes("Opgeslagen"));
  }
  await gsc(page,w);
  await orders(page,w);
  await connections(page,w,url);
  await dailyWorkspaces(page,w,url);
  if(w===1440||w===390){
   await ready(page,url+"?report=catalog");
   const stock=page.locator(".hc-stock-value").first();await stock.waitFor();
   assert.equal(await stock.locator(".hc-stock-number").textContent(),"—");
   assert.equal(await stock.locator(".hc-stock-pencil,.hc-stock-meta,.hc-stock-source").count(),0);
   assert.equal((await stock.innerText()).trim(),"—");
   if(w===1440){await stock.locator(".hc-stock-number").hover();assert.equal(await page.locator(".hi-hover").count(),0)}
   await stock.locator(".hc-stock-number").click();const edit=page.locator(".hi-stock-dialog");await edit.waitFor();
   await edit.locator("[data-inv-quantity]").fill("0");await edit.locator("[data-inv-quantity]").press("Enter");await edit.waitFor({state:"detached"});
   await page.waitForFunction(()=>document.querySelector(".hc-stock-number")?.textContent==="0");
   await page.locator(".hc-stock-number").first().click();await edit.waitFor();await edit.locator("[data-inv-quantity]").fill("17");
   await edit.getByRole("button",{name:"Eigen websites Voorraad koppelen of begrenzen",exact:true}).click();
   await edit.getByRole("spinbutton",{name:"Eigen websites limiet",exact:true}).fill("9");
   await edit.getByRole("spinbutton",{name:"Centrale melding onder",exact:true}).fill("20");
   await edit.locator(".hi-save").click();await edit.waitFor({state:"detached"});
   await page.waitForFunction(()=>document.querySelector(".hc-stock-number")?.textContent==="17");
   assert.equal(context.__inventoryRules["group:websites"].ceiling,9);
   await page.locator(".hc-stock-number").first().click();await edit.waitFor();await edit.locator("[data-inv-quantity]").fill("99");await edit.locator(".hc-stock-close").click();
   assert.equal(await page.locator(".hc-stock-number").first().textContent(),"17");
   await withinViewport(page,w,"Catalogue stock "+w);
   await page.locator(".hc-product").first().click();await page.getByRole("tab",{name:"Vertalingen",exact:true}).click();
   await page.locator(".hc-text-open").first().click();
   const textEdit=page.locator(".hc-text-dialog");await textEdit.waitFor({state:"visible"});
   assert.equal(await textEdit.locator('[data-text-field="title"]').inputValue(),"Fixture product");
   await textEdit.locator('[data-text-field="title"]').fill("Fixture approved");
   assert(await textEdit.getByRole("button",{name:"Goedkeuren & opslaan"}).isDisabled());
   await textEdit.locator(".hc-review input").check();
   await textEdit.getByRole("button",{name:"Goedkeuren & opslaan"}).click();
   await textEdit.waitFor({state:"detached"});
   assert((await page.locator(".hc-title-line h2").textContent()).includes("Fixture approved"));
   await page.locator(".hc-text-open").nth(1).click();await textEdit.waitFor({state:"visible"});
   await textEdit.locator(".hc-ai-box summary").click();
   page.once("dialog",d=>d.accept());
   await textEdit.getByRole("button",{name:"Genereer voorstel"}).click();
   await page.waitForFunction(()=>document.querySelector('.hc-text-dialog [data-text-field="title"]')?.value==="AI testvoorstel");
   assert.equal(context.__aiFixtureCalls,1);assert(!context.__textFixture["|nl"],"AI proposal is not saved automatically");
   await textEdit.getByRole("button",{name:"Concept opslaan"}).click();await textEdit.waitFor({state:"detached"});
   assert.equal(context.__textFixture["|nl"].state,"draft");
   await page.locator('.hc-content-toolbar select').first().selectOption("finalvit");
   assert(await page.locator(".hc-text-open").count()===2);
   await page.locator(".hc-text-open").nth(1).click();await textEdit.waitFor({state:"visible"});
   assert.equal(await textEdit.locator('[data-text-field="title"]').inputValue(),"AI testvoorstel");
   await textEdit.locator('[data-text-field="title"]').fill("Kanaaltekst");
   await textEdit.getByRole("button",{name:"Concept opslaan"}).click();await textEdit.waitFor({state:"detached"});
   assert.equal(context.__textFixture["finalvit|nl"].fields.title,"Kanaaltekst");
   assert.equal(context.__textFixture["|nl"].fields.title,"AI testvoorstel");
   await withinViewport(page,w,"Catalogue translations "+w);
   await page.getByRole("tab",{name:"Afbeeldingen",exact:true}).click();
   const mainRow=page.locator(".hm-visual-row").first(),variantRow=page.locator(".hm-variant-row").first();
   await mainRow.waitFor();await variantRow.waitFor();
   const media=page.locator(".hm-media-dialog");
   assert.equal(await mainRow.locator(".hm-photo-grid .hm-tile").count(),6);
   // Photo is wholly contained by a square, not a cropped horizontal banner.
   await mainRow.locator(".hm-main-tile img").waitFor();
   assert(await mainRow.locator(".hm-main-tile").evaluate(e=>{const r=e.getBoundingClientRect(),im=e.querySelector("img"),s=getComputedStyle(im),ir=im.getBoundingClientRect();return Math.abs(r.width-r.height)<3&&s.objectFit==="contain"&&ir.height<=r.height&&ir.width<=r.width}));
   await mainRow.locator(".hm-main-tile .hm-tile-photo").click();await media.waitFor();
   await media.getByRole("button",{name:"Selecteer variant.webp",exact:true}).click();await media.getByRole("button",{name:"Afbeelding gebruiken"}).click();await media.waitFor({state:"detached"});
   await page.waitForFunction(()=>document.querySelector(".hm-visual-row .hm-main-tile img")?.src.includes("u-"+"c".repeat(64)));
   assert.equal(context.__mediaProfile.images["||"].main,"u-"+"c".repeat(64));
   assert(await mainRow.locator(".hm-google-tile .hm-linked-tag").isVisible());
   await mainRow.locator(".hm-photo-grid .hm-empty-tile .hm-tile-photo").first().click();await media.waitFor();
   await media.getByRole("button",{name:"Selecteer main.webp",exact:true}).click();await media.getByRole("button",{name:"Afbeelding gebruiken"}).click();await media.waitFor({state:"detached"});
   await page.waitForFunction(()=>document.querySelector(".hm-visual-row")?.querySelectorAll(".hm-tile-number").length===2);
   assert.deepEqual(context.__mediaProfile.images["||"].gallery,["u-"+"b".repeat(64),"u-"+"a".repeat(64)]);
   await mainRow.locator(".hm-photo-grid .hm-tile").nth(1).hover();
   await mainRow.locator(".hm-photo-grid .hm-tile").nth(1).getByRole("button",{name:"Foto naar links",exact:true}).click();
   await page.waitForFunction(()=>document.querySelector(".hm-visual-row .hm-photo-grid img")?.src.includes("u-"+"a".repeat(64)));
   assert.deepEqual(context.__mediaProfile.images["||"].gallery,["u-"+"a".repeat(64),"u-"+"b".repeat(64)]);
   await variantRow.locator(".hm-main-tile .hm-tile-photo").click();await media.waitFor();
   await media.getByRole("button",{name:"∞ Volg hoofdproduct",exact:true}).click();await media.waitFor({state:"detached"});assert.equal(context.__mediaProfile.images["fixture-unit||"].main,"product");
   await mainRow.locator(".hm-photo-grid .hm-tile").first().hover();
   page.once("dialog",x=>x.accept());await mainRow.locator(".hm-photo-grid .hm-tile").first().getByRole("button",{name:"Verwijder Extra afbeelding 1",exact:true}).click();
   await page.waitForFunction(()=>document.querySelector(".hm-visual-row")?.querySelectorAll(".hm-tile-number").length===1);
   assert.deepEqual(context.__mediaProfile.images["||"].gallery,["u-"+"b".repeat(64)]);
   await page.getByRole("combobox",{name:"Taal",exact:true}).selectOption("nl");
   await mainRow.locator(".hm-main-tile .hm-tile-photo").click();await media.waitFor();
   await media.getByRole("button",{name:"Alt-tekst aanpassen",exact:true}).click();await media.getByRole("checkbox",{name:"∞ Volg bestaande tekst voor deze taal"}).waitFor();
   await media.getByRole("checkbox",{name:"∞ Volg bestaande tekst voor deze taal"}).uncheck();await media.getByRole("textbox",{name:"Alt-tekst",exact:true}).fill("Nederlandse foto");
   await media.getByRole("button",{name:"Alt-tekst opslaan"}).click();await media.waitFor({state:"detached"});
   await page.waitForFunction(()=>document.querySelector(".hm-visual-row .hm-main-tile img")?.alt==="Nederlandse foto");
   await mainRow.locator(".hm-photo-grid .hm-empty-tile .hm-tile-photo").first().click();await media.waitFor();
   await media.locator('input[type=file]').setInputFiles({name:"fixture.webp",mimeType:"image/webp",buffer:Buffer.from("UklGRjIAAABXRUJQVlA4ICYAAABwAQCdASoQABAAAIAOJYwCdAF1AAD+/uWlCMNGv8b/Vr5MhwAAAA==","base64")});
   await media.getByRole("button",{name:"Afbeelding gebruiken"}).click();await media.waitFor({state:"detached"});
   await page.waitForFunction(()=>Array.from(document.querySelectorAll(".hm-visual-row .hm-photo-grid img")).some(im=>im.src.includes("u-"+"d".repeat(64))));
   await withinViewport(page,w,"Catalogue images "+w);
   await page.getByRole("tab",{name:"SEO & Shopping",exact:true}).click();
   await page.getByRole("button",{name:"SEO-tekst aanpassen",exact:true}).click();await page.locator(".hc-text-dialog").waitFor();
   assert(await page.locator('.hc-text-dialog [data-text-field="seo_title"]').isVisible());
   await page.locator(".hc-text-dialog .hc-stock-close").click();
   await page.getByRole("button",{name:"Velden aanpassen",exact:true}).click();await media.waitFor();
   await media.locator(".hm-seo-input").nth(1).locator('input[type=checkbox]').uncheck();
   await media.getByRole("textbox",{name:"URL-slug (concept)",exact:true}).fill("fixture-seo");
   await media.locator(".hm-seo-input").nth(2).locator('input[type=checkbox]').uncheck();
   await media.getByRole("textbox",{name:"Shopping-titel",exact:true}).fill("Shopping concept");
   await media.getByRole("button",{name:"Opslaan als concept"}).click();await media.waitFor({state:"detached"});
   await page.getByText("Shopping concept",{exact:true}).waitFor();assert.equal(context.__mediaProfile.seo["||en"].slug,"fixture-seo");
   await withinViewport(page,w,"Catalogue SEO "+w);
   await ready(page,url+"?report=inventory");
   assert.equal(await page.locator("#pageTitle").textContent(),"Assortiment");
   assert.equal(await page.getByRole("button",{name:"Voorraad & Logistiek",exact:true}).count(),0);
   const exactCsv="Fixture BV;;;;;;\r\nVoorraadposities - Exact;;;;;;\r\nPeildatum:;22-12-2026 12:00:00;;;;;\r\nArtikelomschrijving;Artikel;Artikelgroep;Omschrijving;Status;Eenheid;Voorraad\r\nFixture product;FIX-1;26;Fixture group;Actief;stuk;31\r\nVoorraadwaarde : 123,00;;;;;;\r\n";
   const mapCsv=exactCsv.replace("Voorraadwaarde :", "Obsolete article;UNKNOWN;99;Old group;Actief;stuk;4\r\nLiquid by gallon;GALLON;99;Old group;Actief;GALLO;3\r\nVoorraadwaarde :");
   const imp=page.locator(".hi-preview-dialog"),map=page.locator(".hi-mapping-dialog");
   const openMapping=async()=>{
    const options=page.locator(".hi-stock-manage");await options.waitFor();
    if(!await options.evaluate(el=>el.open))await options.getByText("Meer voorraadopties",{exact:true}).click();
    await options.getByRole("button",{name:"Bewaarde artikelkoppelingen",exact:true}).click();await map.waitFor()
   };
   const captureImport=async stage=>{
    const width=w===390?375:w;
    if(width!==w)await page.setViewportSize({width,height:844});
    await withinViewport(page,width,"Stock import "+stage+" "+width);
    await page.screenshot({path:"browser-qa/stock-import-"+stage+"-"+width+".png"});
    if(width!==w)await page.setViewportSize({width:w,height:844})
   };
   assert.equal(await page.getByRole("button",{name:"Voorraad bijwerken",exact:true}).count(),1,"one normal stock import entry");
   assert.equal(await page.locator(".hi-stock-manage").getAttribute("open"),null);
   assert.equal(await page.getByRole("button",{name:"Bewaarde artikelkoppelingen",exact:true}).isVisible(),false,"technical management is secondary");
   const actionsBeforeGuide=context.__inventoryActions.length;
   await page.getByRole("button",{name:"Voorraad bijwerken",exact:true}).click();await imp.waitFor();
   assert.equal(await imp.getByRole("button",{name:"Kies Excel-bestand",exact:true}).count(),1);
   await captureImport("initial");
   await imp.getByLabel("Exact-exportbestand",{exact:true}).setInputFiles({name:"fixture.csv",mimeType:"text/csv",buffer:Buffer.from(mapCsv)});
   await imp.getByRole("heading",{name:"Controleer de voorraad",exact:true}).waitFor();
   const guidedRow=imp.locator('[data-guide-unit="fixture-unit"]');
   await guidedRow.locator(".hi-guide-confirm").waitFor();
   assert.equal(await imp.locator("[data-guide-unit]").count(),1,"first use shows the proposal, not unrelated missing products");
   assert.equal(await imp.locator('[data-guide-filter="review"]').getAttribute("aria-pressed"),"true");
   assert.equal(await guidedRow.getAttribute("data-status"),"proposed");
   assert.deepEqual(await guidedRow.locator(".hi-guide-compare strong").allTextContents(),[String(context.__stockFixture),"31"],"main comparison contains only current Holomed and Excel amounts");
   assert.equal(await guidedRow.getByText("Nu in Holomed",{exact:true}).isVisible(),true);
   assert.equal(await guidedRow.getByText("Uit Excel",{exact:true}).isVisible(),true);
   assert.equal(await guidedRow.locator(".hi-guide-website").getAttribute("open"),null);
   assert.equal(await guidedRow.getByText("FinalVit · laatst opgehaald",{exact:true}).isVisible(),false);
   await guidedRow.getByText("Websitevoorraad vergelijken",{exact:true}).click();
   assert.equal(await guidedRow.locator(".hi-guide-website strong").textContent(),"12");
   await guidedRow.getByText("Websitevoorraad vergelijken",{exact:true}).click();
   await imp.locator('[data-guide-filter="other"]').click();
   const firstMissing=imp.locator('[data-guide-unit="fixture-alternate"]');await firstMissing.waitFor();
   assert.equal(await firstMissing.getAttribute("data-status"),"missing");
   assert((await firstMissing.innerText()).includes("De bestaande voorraad blijft behouden."));
   await imp.locator('[data-guide-filter="all"]').click();assert.equal(await imp.locator("[data-guide-unit]").count(),2);
   await imp.locator('[data-guide-filter="review"]').click();
   assert(await imp.locator(".hi-preview-apply").isDisabled());
   assert.equal(context.__importApplyCount??0,0);assert.equal((context.__exactMappingRows||[]).length,0);
   assert.equal(await imp.locator("select:visible").count(),0,"recognised file needs no dropdown choices");
   assert.equal(await imp.locator(".hi-source-details").getAttribute("open"),null);
   assert.equal(await imp.getByLabel("Peildatum en tijd",{exact:true}).isVisible(),false);
   assert.equal(await imp.locator('input[type="file"]').count(),1,"one original workbook, no second dossier");
   assert.equal(await imp.getByLabel("Mapping- en controledossier",{exact:true}).count(),0);
   assert.deepEqual(context.__inventoryActions.slice(actionsBeforeGuide),["guided_preview"],"choosing and reviewing the file writes no metadata or quantities");
   assert.equal(await imp.getByRole("button",{name:"Koppelingen controleren",exact:true}).isVisible(),false);
   await captureImport("review");
   await guidedRow.getByRole("button",{name:"Fixture product · Klopt",exact:true}).click();
   await imp.getByRole("button",{name:"Voorbeeld vernieuwen",exact:true}).waitFor();
   assert.equal((context.__exactMappingRows||[]).length,0);
   await imp.getByRole("button",{name:"Voorbeeld vernieuwen",exact:true}).click();
   await guidedRow.getByRole("button",{name:"Fixture product · Klopt",exact:true}).click();
   await imp.locator('[data-guide-unit="fixture-unit"][data-status="ready"]').waitFor();
   assert.equal(context.__exactMappingRows.find(r=>r.code==="FIX-1").unit,"fixture-unit");
   assert.equal(context.__importApplyCount??0,0);
   await guidedRow.getByRole("button",{name:"Fixture product · Ander artikel kiezen",exact:true}).click();
   await guidedRow.getByRole("searchbox",{name:"Fixture product · Zoek in dit Excel-bestand",exact:true}).fill("UNKNOWN");
   await guidedRow.locator('button[data-exact-code="UNKNOWN"]').click();
   assert.equal(await guidedRow.locator("select").count(),0,"replacement uses search and an explicit item choice");
   await guidedRow.getByRole("button",{name:"Fixture product · Vervang koppeling",exact:true}).waitFor();
   assert(await imp.locator(".hi-preview-apply").isDisabled());
   await guidedRow.getByRole("button",{name:"Fixture product · Vervang koppeling",exact:true}).click();
   await imp.getByRole("button",{name:"Voorbeeld vernieuwen",exact:true}).waitFor();
   assert.equal(context.__exactMappingRows.find(r=>r.code==="FIX-1").unit,"fixture-unit");
   await imp.getByRole("button",{name:"Voorbeeld vernieuwen",exact:true}).click();
   await guidedRow.getByRole("button",{name:"Fixture product · Vervang koppeling",exact:true}).click();
   await imp.locator('[data-guide-unit="fixture-unit"][data-status="ready"]').waitFor();
   assert.equal(context.__exactMappingRows.find(r=>r.code==="UNKNOWN").unit,"fixture-unit");
   assert.equal(context.__inventoryActions.slice(actionsBeforeGuide).filter(x=>x==="mapping_register"||x==="mapping_hints"||x==="mapping_save").length,0,"guided route does not require separate registration, dossier, or duplicate save");
   await withinViewport(page,w,"Guided first import "+w);
   await imp.locator(".hc-stock-close").click();
   // Legacy management remains available separately for exceptional corrections.
   await openMapping();
   await map.locator(".hi-map-registration summary").first().click().catch(()=>{});
   if(!await map.getByLabel("Exact-export voor mapping",{exact:true}).isVisible())await map.locator(".hi-map-registration summary").first().click();
   await map.getByLabel("Exact-export voor mapping",{exact:true}).setInputFiles({name:"fixture.csv",mimeType:"text/csv",buffer:Buffer.from(mapCsv)});
   page.once("dialog",x=>x.accept());await map.getByRole("button",{name:"Artikelbestand vastleggen",exact:true}).click();
   await map.locator('[data-woo-unit="fixture-unit"] .hi-map-marker[data-status="proposed"]').waitFor();
   assert.equal(await map.locator("[data-woo-unit]").count(),2);
   assert.equal(await map.locator("[data-exact-code]").count(),0);
   const wooRow=map.locator('[data-woo-unit="fixture-unit"]'),wooCheck=wooRow.getByRole("button",{name:"Fixture product · Bevestigen",exact:true});
   const stockBefore=context.__stockFixture;
   await wooCheck.click();
   await page.waitForFunction(()=>document.querySelector(".hi-mapping-dialog .hc-stock-feedback")?.textContent.includes("Actie niet uitgevoerd"));
   assert.equal(await wooRow.locator(".hi-map-marker").getAttribute("data-status"),"proposed");
   assert.equal(context.__exactMappingRows.find(r=>r.code==="FIX-1").unit,null);
   await wooCheck.click();await wooRow.locator('.hi-map-marker[data-status="linked"]').waitFor();
   const wooSearch=wooRow.getByRole("searchbox",{name:"Zoek Exact-code of omschrijving · Fixture product",exact:true});
   await wooSearch.fill("UNKNOWN");
   assert.equal(await wooRow.locator("select").inputValue(),"UNKNOWN");assert.equal(await wooRow.locator(".hi-map-marker").getAttribute("data-status"),"proposed");
   await wooCheck.click();
   await page.waitForFunction(()=>document.querySelector(".hi-mapping-dialog .hc-stock-feedback")?.textContent.includes("Actie niet uitgevoerd"));
   assert.equal(context.__exactMappingRows.find(r=>r.code==="FIX-1").unit,"fixture-unit");
   assert.equal(context.__exactMappingRows.find(r=>r.code==="UNKNOWN").unit,null);
   await wooCheck.click();await wooRow.locator('.hi-map-marker[data-status="linked"]').waitFor();
   assert.equal(context.__exactMappingRows.find(r=>r.code==="UNKNOWN").unit,"fixture-unit");
   assert.equal(context.__exactMappingRows.find(r=>r.code==="FIX-1").unit,null);
   await wooSearch.fill("FIX-1");await wooCheck.click();await wooRow.locator('.hi-map-marker[data-status="linked"]').waitFor();
   assert.equal(context.__exactMappingRows.find(r=>r.code==="FIX-1").unit,"fixture-unit");
   await withinViewport(page,w,"Woo mapping "+w);
   await map.getByLabel("Artikelbestand",{exact:true}).selectOption("latest");
   const row=map.locator('[data-exact-code="FIX-1"]'),unknown=map.locator('[data-exact-code="UNKNOWN"]'),gallon=map.locator('[data-exact-code="GALLON"]');
   await row.waitFor();await unknown.waitFor();await gallon.waitFor();
   const select=row.getByRole("combobox",{name:"FIX-1 Holomed-koppeling",exact:true});
   const check=row.getByRole("button",{name:"FIX-1 Koppeling bevestigen",exact:true});
   assert.equal(await select.inputValue(),"fixture-unit");
   assert.equal(await row.locator(".hi-map-marker").getAttribute("data-status"),"linked");
   assert.equal(await unknown.locator(".hi-map-marker").getAttribute("data-status"),"unmatched");
   assert.equal(await gallon.locator(".hi-map-marker").getAttribute("data-status"),"unmatched");
   assert(await unknown.getByRole("button",{name:"UNKNOWN Koppeling bevestigen"}).isDisabled());
   assert(await gallon.locator('option[value="fixture-unit"]').isDisabled());
   assert(await check.isDisabled());
   await select.selectOption("fixture-alternate");assert.equal(await row.locator(".hi-map-marker").getAttribute("data-status"),"proposed");assert.equal(context.__exactMappingRows.find(r=>r.code==="FIX-1").unit,"fixture-unit");
   await check.click();await row.locator('.hi-map-marker[data-status="linked"]').waitFor();assert.equal(context.__exactMappingRows.find(r=>r.code==="FIX-1").unit,"fixture-alternate");
   await select.selectOption("fixture-unit");await check.click();await row.locator('.hi-map-marker[data-status="linked"]').waitFor();
   await unknown.getByRole("combobox",{name:"UNKNOWN Holomed-koppeling"}).selectOption("fixture-alternate");await unknown.getByRole("button",{name:"UNKNOWN Koppeling bevestigen"}).click();await unknown.locator('.hi-map-marker[data-status="linked"]').waitFor();
   await unknown.getByRole("combobox",{name:"UNKNOWN Holomed-koppeling"}).selectOption("ignore");await unknown.getByRole("button",{name:"UNKNOWN Koppeling bevestigen"}).click();await unknown.locator('.hi-map-marker[data-status="ignored"]').waitFor();
   assert.equal(context.__stockFixture,stockBefore);
   await map.getByText("Huidige koppeling: Fixture product · FIX-1 · 00123",{exact:true}).waitFor();
   await map.locator(".hc-stock-close").click();
   await page.getByRole("button",{name:"Voorraad bijwerken",exact:true}).click();await imp.waitFor();
   await imp.getByLabel("Exact-exportbestand",{exact:true}).setInputFiles({name:"fixture.csv",mimeType:"text/csv",buffer:Buffer.from(mapCsv)});
   const approve=imp.getByRole("button",{name:"Voorraad van 1 artikel bijwerken",exact:true});
   await approve.waitFor();assert(await approve.isEnabled());assert.equal(context.__importApplyCount??0,0);
   assert((await imp.locator('input[type=datetime-local]').inputValue()).startsWith("2026-12-22T12:00"));
   assert.equal(await imp.locator("select:visible").count(),0);
   assert.equal(await imp.getByLabel("Artikelcodekolom",{exact:true}).inputValue(),"1");
   assert.equal(await imp.getByLabel("Voorraadkolom",{exact:true}).inputValue(),"6");
   const include=imp.getByRole("checkbox",{name:"FIX-1 importeren",exact:true});
   await include.uncheck();await page.waitForFunction(()=>document.querySelector(".hi-preview-apply")?.textContent==="Geen artikelen geselecteerd"&&document.querySelector(".hi-preview-apply")?.disabled);
   assert(await imp.locator(".hi-preview-apply").isDisabled());assert.equal(context.__importApplyCount??0,0);
   await include.check();await approve.waitFor();assert(await approve.isEnabled());
   await approve.click();await imp.getByRole("button",{name:"Voorbeeld vernieuwen",exact:true}).waitFor();
   assert.equal(context.__stockFixture,stockBefore);assert(await imp.locator(".hi-preview-apply").isDisabled());
   await imp.getByRole("button",{name:"Voorbeeld vernieuwen",exact:true}).click();
   await approve.waitFor();assert(await approve.isEnabled());await approve.click();await imp.waitFor({state:"detached"});
   await page.waitForFunction(()=>document.querySelector(".hc-stock-number")?.textContent==="31");
   await page.waitForFunction(()=>document.querySelector(".hi-stock-sources")?.textContent.includes("Fysieke voorraad van"));
   assert.equal(context.__importApplyCount,2,"one rejected attempt and one confirmed retry, no duplicate apply");
   await withinViewport(page,w,"Inventory "+w);
   // Repeating the identical dated file must be a clear no-op, not another ready import.
   await page.getByRole("button",{name:"Voorraad bijwerken",exact:true}).click();await imp.waitFor();
   await imp.getByLabel("Exact-exportbestand",{exact:true}).setInputFiles({name:"fixture.csv",mimeType:"text/csv",buffer:Buffer.from(mapCsv)});
   await imp.getByText("Deze voorraad staat al in Holomed.",{exact:true}).waitFor();
   assert.equal(context.__lastImportPreview.previewRows.find(r=>r.code==="FIX-1").status,"already_imported");
   assert.equal(await imp.locator(".hi-preview-apply").isVisible(),false);
   await imp.locator('[data-guide-filter="other"]').click();
   assert.equal(await guidedRow.getAttribute("data-status"),"unchanged");
   assert.deepEqual(await guidedRow.locator(".hi-guide-compare strong").allTextContents(),["31","31"]);
   assert.equal(context.__importApplyCount,2);await imp.locator(".hc-stock-close").click();
   const freeRows=[["Fixture BV"],["Voorraadposities - Exact"],[],["Peildatum:","22-12-2026 12:00:00"],["Artikel","Artikelomschrijving","Huidige vrije voorraad"],["FIX-1","Fixture product",9],["NEW-OLD","Historical label",3],["OUTSIDE","Obsolete fixture",4]];
   const freeXlsx=rowsXlsx({"Voorraad":freeRows});
   await openMapping();
   await map.locator(".hi-map-registration summary").first().click();
   await map.getByLabel("Exact-export voor mapping",{exact:true}).setInputFiles({name:"free.xlsx",mimeType:"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",buffer:freeXlsx});
   page.once("dialog",x=>x.accept());await map.getByRole("button",{name:"Artikelbestand vastleggen"}).click();
   await map.getByLabel("Artikelbestand",{exact:true}).selectOption("latest");
   const newRow=map.locator('[data-exact-code="NEW-OLD"]'),outside=map.locator('[data-exact-code="OUTSIDE"]');try{await newRow.waitFor();await outside.waitFor()}catch(err){console.log("Reduced Exact fixture",await map.innerText(),JSON.stringify(context.__exactMappingRows));throw err}
   assert.equal(await row.locator(".hi-map-marker").getAttribute("data-status"),"linked");
   const hh=["Exact-code","Exact-omschrijving","Woo-ID(s)","Webshop-SKU","EAN/GTIN webshop","Toelichting"];
   const dossier=rowsXlsx({"Sterke voorstellen":[hh,["NEW-OLD","Historical label","2","ALT-2","","Manually checked alias"]],"Controleren":[hh,["FIX-1","Fixture product","1","FIX-1","00123","Check"]],"Buiten selectie":[hh,["OUTSIDE","Obsolete fixture","","","","Wholesale review"]]});
   await map.locator(".hi-map-registration summary").nth(1).click();
   await map.getByLabel("Mapping- en controledossier",{exact:true}).setInputFiles({name:"dossier.xlsx",mimeType:"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",buffer:dossier});
   await map.getByRole("button",{name:"Voorstellen inlezen"}).click();
   await newRow.locator('.hi-map-marker[data-status="proposed"]').waitFor();assert.equal(await newRow.getByRole("combobox",{name:"NEW-OLD Holomed-koppeling"}).inputValue(),"fixture-alternate");
   const newCheck=newRow.getByRole("button",{name:"NEW-OLD Koppeling bevestigen"});assert(await newCheck.isDisabled());
   await map.locator(".hi-piece-confirm input").check();await newCheck.click();await newRow.locator('.hi-map-marker[data-status="linked"]').waitFor();
   assert.equal(await outside.locator(".hi-map-marker").getAttribute("data-status"),"unmatched");
   page.once("dialog",x=>x.accept());await map.getByRole("button",{name:"Buiten online selectie negeren (1)"}).click();await outside.locator('.hi-map-marker[data-status="ignored"]').waitFor();
   await map.locator(".hc-stock-close").click();
   await page.getByRole("button",{name:"Voorraad bijwerken",exact:true}).click();await imp.waitFor();
   const applyBefore=context.__importApplyCount;
   await imp.getByLabel("Exact-exportbestand",{exact:true}).setInputFiles({name:"free.xlsx",mimeType:"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",buffer:freeXlsx});
   await imp.locator(".hi-preview-file").getByText(/^Vrije voorraad uit Exact/).waitFor();
   await imp.getByRole("button",{name:"Voorraad van 2 artikelen bijwerken",exact:true}).waitFor();
   assert.equal(context.__importApplyCount,applyBefore);
   assert.equal(await imp.locator("select:visible").count(),0);
   assert.equal(await imp.getByLabel("Artikelcodekolom",{exact:true}).inputValue(),"0");
   assert.equal(await imp.getByLabel("Voorraadkolom",{exact:true}).inputValue(),"2");
   await imp.getByRole("checkbox",{name:"NEW-OLD importeren",exact:true}).uncheck();
   await approve.waitFor();assert(await approve.isEnabled());assert.equal(context.__importApplyCount,applyBefore);
   await withinViewport(page,w,"Exact preview "+w);
   await approve.click();await imp.waitFor({state:"detached"});
   await page.waitForFunction(()=>document.querySelector(".hc-stock-number")?.textContent==="9");assert.equal(context.__stockFixture,31);
   assert.equal((await page.locator(".hc-stock-value").first().innerText()).trim(),"9");
   await page.locator(".hc-stock-number").first().click();await edit.waitFor();
   await edit.locator(".hi-free-observation").getByText("Vrije voorraad Exact: 9",{exact:true}).waitFor();await edit.locator(".hc-stock-close").click();
   assert.equal(await page.locator(".hc-stock-number").textContent(),"9");
   assert.equal(context.__importApplyCount,applyBefore+1);
   // Same quantity at a newer snapshot is still a real import, not an unchanged row.
   const laterFreeRows=freeRows.slice(0,6).map(r=>[...r]);laterFreeRows[3][1]="23-12-2026 12:00:00";
   await page.getByRole("button",{name:"Voorraad bijwerken",exact:true}).click();await imp.waitFor();
   await imp.getByLabel("Exact-exportbestand",{exact:true}).setInputFiles({name:"later-free.xlsx",mimeType:"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",buffer:rowsXlsx({"Voorraad":laterFreeRows})});
   await imp.locator('[data-guide-unit="fixture-unit"][data-status="ready"]').waitFor();
   assert.deepEqual(await guidedRow.locator(".hi-guide-compare strong").allTextContents(),["9","9"]);
   await guidedRow.getByText("Zelfde aantal · nieuwe peildatum",{exact:true}).waitFor();
   assert.equal(await imp.locator('[data-guide-filter="relevant"]').getAttribute("aria-pressed"),"true");
   assert(await approve.isEnabled());assert.equal(context.__lastImportPreview.previewRows[0].status,"ready");
   await approve.click();await imp.waitFor({state:"detached"});
   assert.equal(context.__freeFixture,9);assert.equal(context.__freeAsOf,"2026-12-23 12:00:00");
   const repeatedFreeCount=context.__importApplyCount;
   await page.getByRole("button",{name:"Voorraad bijwerken",exact:true}).click();await imp.waitFor();
   await imp.getByLabel("Exact-exportbestand",{exact:true}).setInputFiles({name:"later-free.xlsx",mimeType:"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",buffer:rowsXlsx({"Voorraad":laterFreeRows})});
   await imp.getByText("Deze voorraad staat al in Holomed.",{exact:true}).waitFor();
   assert.equal(context.__lastImportPreview.previewRows[0].status,"already_imported");
   assert.equal(await imp.locator(".hi-preview-apply").isVisible(),false);assert.equal(context.__importApplyCount,repeatedFreeCount);
   await imp.locator(".hc-stock-close").click();
   const nextFreeRows=[...laterFreeRows,["ALT-NEW","Alternative fixture",5]];
   await page.getByRole("button",{name:"Voorraad bijwerken",exact:true}).click();await imp.waitFor();
   await imp.getByLabel("Exact-exportbestand",{exact:true}).setInputFiles({name:"next-free.xlsx",mimeType:"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",buffer:rowsXlsx({"Voorraad":nextFreeRows})});
   await imp.getByRole("heading",{name:"Controleer de voorraad",exact:true}).waitFor();
   assert.equal(await imp.locator('[data-guide-unit="fixture-alternate"]').count(),0,"missing items are not shown in the update group");
   await imp.locator('[data-guide-filter="other"]').click();
   const alternate=imp.locator('[data-guide-unit="fixture-alternate"]');await alternate.waitFor();
   assert.equal(await alternate.getAttribute("data-status"),"missing");
   await alternate.getByRole("button",{name:"Alternative fixture · Ander artikel kiezen"}).click();
   await alternate.getByRole("searchbox",{name:"Alternative fixture · Zoek in dit Excel-bestand",exact:true}).fill("ALT-NEW");
   await alternate.locator('button[data-exact-code="ALT-NEW"]').click();
   const replaceFree=alternate.getByRole("button",{name:"Alternative fixture · Vervang · stuks",exact:true});await replaceFree.waitFor();
   const freeBefore=context.__freeFixture;
   await replaceFree.click();await imp.locator('[data-guide-unit="fixture-alternate"][data-status="ready"]').waitFor();
   assert.equal(context.__exactMappingRows.find(r=>r.code==="ALT-NEW").metadata.unit_label,"stuk");assert.equal(context.__freeFixture,freeBefore);
   // An excluded new row next to an already-imported row is NOT an all-done import.
   await imp.getByRole("checkbox",{name:"ALT-NEW importeren",exact:true}).uncheck();
   await imp.getByRole("button",{name:"Geen artikelen geselecteerd",exact:true}).waitFor();
   assert(await imp.locator(".hi-preview-apply").isDisabled());
   assert.equal(await imp.getByText("Deze voorraad staat al in Holomed.",{exact:true}).count(),0);
   await imp.locator(".hc-stock-close").click();
   // Applying a file containing another unit leaves an absent product's known stock intact.
   const missingFreeRows=[...laterFreeRows.slice(0,5),["ALT-NEW","Alternative fixture",5]];
   await page.getByRole("button",{name:"Voorraad bijwerken",exact:true}).click();await imp.waitFor();
   await imp.getByLabel("Exact-exportbestand",{exact:true}).setInputFiles({name:"without-first-product.xlsx",mimeType:"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",buffer:rowsXlsx({"Voorraad":missingFreeRows})});
   await approve.waitFor();assert.equal(await guidedRow.count(),0);
   await imp.locator('[data-guide-filter="other"]').click();await guidedRow.waitFor();
   assert.equal(await guidedRow.getAttribute("data-status"),"missing");
   assert.deepEqual(await guidedRow.locator(".hi-guide-compare strong").allTextContents(),["9","—"]);
   await guidedRow.getByText("De bestaande voorraad blijft behouden.",{exact:true}).waitFor();
   await approve.click();await imp.waitFor({state:"detached"});
   assert.equal(context.__freeFixture,9);assert.equal(context.__stockFixture,31);
   assert.equal(context.__importSnapshots.free["fixture-alternate"].quantity,5);
   // Invalid and duplicate rows are excluded from matching by the backend, but a
   // saved mapping still shows the problem beside the product instead of "missing".
   const invalidFreeRows=laterFreeRows.map(r=>[...r]);invalidFreeRows[5][2]="not-a-number";
   for(const [name,fileRows,status,label] of [
    ["invalid-free.xlsx",invalidFreeRows,"invalid","Ongeldige rij"],
    ["duplicate-free.xlsx",[...laterFreeRows,["FIX-1","Fixture product",9]],"duplicate","Dubbele rij / artikel"]
   ]){
    const before=context.__importApplyCount;
    await page.getByRole("button",{name:"Voorraad bijwerken",exact:true}).click();await imp.waitFor();
    await imp.getByLabel("Exact-exportbestand",{exact:true}).setInputFiles({name,mimeType:"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",buffer:rowsXlsx({"Voorraad":fileRows})});
    await imp.locator('[data-guide-unit="fixture-unit"][data-status="blocked"]').waitFor();
    assert.equal(await imp.locator('[data-guide-filter="review"]').getAttribute("aria-pressed"),"true");
    await guidedRow.getByText(label,{exact:true}).waitFor();
    assert.equal(context.__lastImportPreview.previewRows[0].status,status);
    assert.equal(context.__lastGuided.rows.find(r=>r.code==="FIX-1").in_file,false);
    assert(await imp.getByRole("button",{name:"Geen artikelen geselecteerd",exact:true}).isDisabled());
    assert.equal(context.__importApplyCount,before);assert.equal(context.__freeFixture,9);
    await imp.locator(".hc-stock-close").click();
   }
   // A recognised file without its snapshot date asks only for that missing value.
   const noDateRows=laterFreeRows.filter((r,i)=>i!==3),datePreviewBefore=context.__previewRequests;
   await page.getByRole("button",{name:"Voorraad bijwerken",exact:true}).click();await imp.waitFor();
   await imp.getByLabel("Exact-exportbestand",{exact:true}).setInputFiles({name:"without-date.xlsx",mimeType:"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",buffer:rowsXlsx({"Voorraad":noDateRows})});
   await imp.getByText("Op welke datum is deze voorraad geteld? Die datum ontbreekt in het bestand.",{exact:true}).waitFor();
   const missingDate=imp.getByLabel("Peildatum en tijd",{exact:true});assert(await missingDate.isVisible());
   assert.equal(await imp.locator(".hi-source-details").evaluate(el=>el.open),true);
   assert.equal(await imp.locator("select:visible").count(),0);assert.equal(context.__previewRequests,datePreviewBefore);
   await missingDate.fill("2026-12-24T12:00");
   await imp.locator('[data-guide-unit="fixture-unit"][data-status="ready"]').waitFor();
   const dateNote=await page.evaluate(()=>new Date("2026-12-24T12:00:00").toLocaleString("nl-NL",{dateStyle:"medium",timeStyle:"short"}));
   await imp.getByText("Vrije voorraad uit Exact · "+dateNote,{exact:true}).waitFor();
   assert.equal(context.__previewRequests,datePreviewBefore+1);assert.equal(await imp.locator('input[type="file"]').count(),1);
   await imp.locator(".hc-stock-close").click();
   assert.deepEqual(await page.evaluate(()=>window.HolomedInventory.parseDelimited('\uFEFFCode;Aantal\r\n"001";"12"\r\n',';')),[["Code","Aantal"],["001","12"]]);
   if(w===1440){const parsed=await page.evaluate(async bytes=>{const file=new File([new Uint8Array(bytes)],"fixture.xlsx");const sheets=await window.HolomedInventory.xlsxSheets(file);return {name:sheets[0].name,rows:await sheets[0].read()}},fixtureXlsx());assert.deepEqual(parsed,{name:"Voorraad",rows:[["Artikel","Voorraad"],["00123","31"],["FIX-2","#UNSUPPORTED_CELL"]]});await page.evaluate(()=>selectPage("Actiecentrum"));await page.locator("#pageTitle").waitFor();assert(await page.locator("#pageScopeControl").isVisible());await page.locator("#workspaceScope").selectOption("finalvit");await page.evaluate(()=>selectPage("Bestellingen"));assert.equal(await page.locator("#workspaceScope").inputValue(),"all")}

  }
  assert.deepEqual(errors,[],"Page errors at "+w);
  await context.close();
 }
 for(const w of [1440,390])await catalogLifecycle(url,w);
 for(const [lang,create,save] of [["nl","+ Nieuw product","Opslaan als concept"],["en","+ New product","Save as draft"],["de","+ Neues Produkt","Als Entwurf speichern"]]){
  for(const w of [1440,820,390,320])for(const theme of ["light","dark"])await nativeLocalized(url,w,lang,theme,create,save);
 }
 const second=await browser.newContext({viewport:{width:1440,height:1000}});await setup(second,"willem");const p=await second.newPage();await ready(p,url);
 assert.equal(await p.locator("#favoritePage").getAttribute("aria-pressed"),"false");
 await p.locator("#holomedNoticeButton").click();await p.locator(".hn-dialog").waitFor();await p.locator(".hn-dialog").getByRole("button",{name:"Mijn instellingen",exact:true}).click();assert.equal(await p.locator(".hn-dialog input:checked").count(),0);await p.locator(".hn-close").click();
 assert(await p.locator("#favoriteNav").innerText().then(s=>s.includes("Roadmap")&&!s.includes("Bestellingen")));
 await second.close();
 const member=await browser.newContext();
 await setup(member,"willem","member");
 const memberPage=await member.newPage();
 await ready(memberPage,url+"?settings=connections");
 await memberPage.locator('[data-integration="woo"] [data-state="success"]').waitFor();
 assert.equal(await memberPage.getByRole("button",{name:"Alle verbindingen testen"}).count(),0);
 assert.equal(await memberPage.locator(".connections").getByRole("link",{name:"Configureren"}).count(),0);
 assert.equal(await memberPage.locator(".connections").getByRole("button",{name:"Verbinding testen"}).count(),0);
 await ready(memberPage,url+"?report=catalog");await memberPage.locator(".hc-stock-value").waitFor();assert.equal(await memberPage.locator(".hc-stock-pencil").count(),0);
 assert.equal(await memberPage.locator("button.hc-availability").count(),0);assert.equal(await memberPage.getByRole("tab",{name:"Prullenbak",exact:true}).count(),0);
 await memberPage.locator(".hc-stock-number").first().click();const readStock=memberPage.locator(".hi-stock-dialog");await readStock.waitFor();
 assert(await readStock.locator("[data-inv-quantity]").isDisabled());assert(await readStock.locator(".hi-save").isDisabled());await readStock.locator(".hc-stock-close").click();
 await memberPage.locator(".hc-product").first().click();assert.equal(await memberPage.getByRole("button",{name:"Verwijderen · Fixture product",exact:true}).count(),0);
 await member.close();
 console.log("Real Chrome: dashboard, GSC, orders and responsive list/detail at 320/390/820/1440; order history, pagination, search, filters, source coverage, favourites and account isolation OK");
})().catch(e=>{console.error(e);process.exitCode=1}).finally(async()=>{if(browser)await browser.close();server.close()});
