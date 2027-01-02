'use strict';
// Local PHP-WASM + headless Chromium. All network requests are intercepted.
// No credentials, real accounts, or actual host connections are needed.
const {chromium} = require('playwright-core');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const {pathToFileURL} = require('node:url');
const root = __dirname;
const web = path.resolve(root, '../web');
const shop = 'https://new.finalvit.com';
const portal = 'https://mijn.finalvit.com';
const executablePath = process.env.FV_CHROMIUM || path.join(process.env.HOME, 'Library/Caches/ms-playwright/chromium_headless_shell-1187/chrome-mac/headless_shell');
const pin = '#accessCode:visible,#pass:visible,#privForm:visible,#fvlogin input[type=password]:visible';
function staticFile(url) {
  const name = decodeURIComponent(url.pathname);
  assert(!name.includes('..') && !name.includes('\\') && !name.includes('\0'));
  assert(!name.toLowerCase().includes('.php'));
  const roots = url.origin === portal
    ? [['/proef-60/', '../portal/proef-60', '../../navport60/toegang/portal', '../../fase60/portal'], ['/kanalen/', '../../kanaal42/live43/kanalen']]
    : [['/assets/', '../web/assets', '../../fase44/dist/assets'], ['/v6-0/', '../web/v6-0', '../live'], ['/', '../web']];
  const match = roots.find(([prefix])=>name.startsWith(prefix));
  assert(match);
  const local = name.slice(match[0].length) + (name.endsWith('/') ? 'index.html' : '');
  for (const dir of match.slice(1)) {
    const file = path.join(root,dir,local);
    if (fs.existsSync(file) && fs.statSync(file).isFile()) return file;
  }
  throw Error('missing static asset ' + path.extname(name));
}
function phpReply(result, fallback) {
  const headers = {};
  for (const key of ['content-type','content-security-policy','referrer-policy','cache-control','location','x-content-type-options','x-frame-options','permissions-policy']) {
    const value = result.headers?.[key];
    if(value) headers[key] = Array.isArray(value)?value.at(-1):value;
  }
  headers['content-type'] ||= fallback;
  // sandbox.mjs manages the session cookie in memory, isolated from the real browser.
  return {status:result.status,headers,body:result.body};
}
async function setup({width=1440,height=900,initialRole="admin",tweak,debug=false,simulate=false,maxVisits=90}={}){
  const {go}=await import(pathToFileURL(path.resolve(root,'sandbox.mjs')).href);
  const apple=process.env.FV_ENGINE==='webkit';
  const browser=apple?await require('playwright-core').webkit.launch({headless:true,executablePath:process.env.FV_WEBKIT}):await chromium.launch({executablePath,args:['--disable-background-networking','--host-resolver-rules=MAP * ~NOTFOUND']});
  const ctx = await browser.newContext({...(apple?{isMobile:true,hasTouch:true}:{}),viewport:{width,height},reducedMotion:'reduce',serviceWorkers:'block',offline:!apple});
  let role=initialRole, phase='reset', grants=0, trips=0, visits=0;
  const failures=[], events=[];
  ctx.setDefaultTimeout(11000);
  await go('v6-0/api.php',{act:'logout'});
  const guestState = await go('v6-0/api.php',{act:'store'});
  assert.equal(guestState.status,401);
  ctx.on('page',p=>{
    p.on('pageerror', e=>failures.push('script '+e.name+' '+(e.stack?.match(/[A-Za-z0-9._-]+\.js:\d+/)?.[0]||'')));
    p.on('console',e=>{ if(e.type()==='error' && /Content Security Policy|violates the following/i.test(e.text()))failures.push('CSP'); });
    p.on('framenavigated',frame=>{
      if(frame!==p.mainFrame() || frame.url()==='about:blank')return;
      const u = new URL(frame.url());
      if(![shop,portal].includes(u.origin)||/(?:open=|ticket=|[0-9a-f]{48,})/i.test(u.search+u.hash))failures.push('unexpected navigation');
    });
  });
  await ctx.route('**/*',async r=>{
    const q=r.request(), u=new URL(q.url()), method=q.method(), endpoint=u.pathname.slice(1);
    try {
      if(![shop,portal].includes(u.origin))throw Error('external request');
      if(/(?:ticket=|open=|[0-9a-f]{48,})/i.test(u.search+u.hash))throw Error('secret in URL');
      if(q.isNavigationRequest() && ++visits>maxVisits)throw Error('redirect loop');
      const headers = await q.allHeaders();
      if(u.origin===portal && ['proef-60/websites.php','proef-60/cms.php'].includes(endpoint)){
        const metadata={TEST_ROLE:role,QUERY_STRING:u.search.slice(1)};
        const body=method==='POST'?q.postDataJSON():null;
        if(endpoint==='proef-60/cms.php'){
          assert.equal(method,'POST');
          assert(['list','read'].includes(body.op));
          assert.equal(headers.origin,portal);
          metadata.HTTP_X_HOLOMED_CSRF=headers['x-holomed-csrf']||'';
          metadata.HTTP_ORIGIN=headers.origin;
        }else assert.equal(method,'GET');
        const res=await go(endpoint,body,metadata);
        events.push('portal CMS '+method+' '+res.status);
        return await r.fulfill(phpReply(res,method==='GET'?'text/html; charset=utf-8':'application/json'));
      }
      if(u.origin===portal && ['proef-60/winkel.php','finalvit-winkel.php'].includes(endpoint)){
        assert(['GET','POST'].includes(method));
        if(method==='GET')trips++;
        const metadata={TEST_ROLE:role, QUERY_STRING:u.search.slice(1)};
        if(method==='POST'){
          assert.equal(headers.origin,portal);
          metadata.HTTP_X_HOLOMED_CSRF=headers['x-holomed-csrf']||'';
          metadata.HTTP_ORIGIN=headers.origin;
        }
        const res=await go(endpoint,method==='POST'?q.postDataJSON():null,metadata);
        events.push('portal '+method+' '+res.status);
        return await r.fulfill(phpReply(res,method==='GET'?'text/html; charset=utf-8':'application/json'));
      }
      if(u.origin===shop && ['v6-0/winkel.php','winkel.php'].includes(endpoint)){
        assert.equal(method,'POST');
        assert.equal(role,'admin');
        assert.equal(headers.origin,portal,'form origin');
        assert.match(headers['content-type'],/^application\/x-www-form-urlencoded/);
        const info=new URLSearchParams(q.postData());
        assert.deepEqual([...info.keys()],['ticket']);
        assert(info.get('ticket'));
        const res=await go(endpoint,{ticket:info.get('ticket')},{HTTP_ORIGIN:headers.origin});
        events.push('shop POST '+res.status);
        if(res.status>=200 && res.status<400)grants++;
        return await r.fulfill(phpReply(res,'text/html; charset=utf-8'));
      }
      if(u.origin===shop && ['v6-0/account65.php','v6-0/adres65.php'].includes(endpoint)){
        assert.equal(method,'POST')
        const data=q.postDataJSON()
        assert(!/@|SampleStreet|Voorbeeldstraat/i.test(q.postData()))
        const res=await go(endpoint,data,{HTTP_ORIGIN:headers.origin||'',HTTP_X_FV60:headers['x-fv60']||''})
        if(endpoint==='v6-0/adres65.php')assert.equal(res.status,200,'Address proxy refused request, origin '+headers.origin)
        events.push('sample '+(data.act||'postcode')+' '+res.status)
        return await r.fulfill(phpReply(res,'application/json'))
      }
      if(u.origin===shop && ['v6-0/etalage.php','v6-0/korting64.php','v6-0/api.php','api.php'].includes(endpoint)){
        assert.equal(method,'POST');
        const data=q.postDataJSON();
        const allowed=['basket','state','store','reviews','quote'].includes(data.act)||(simulate&&(data.act==='paid'||(data.act==='create'&&data.method==='internal'&&!data.consent)));
        if(!allowed)throw Error('unexpected shop action');
        if(/DemoStreet|8796 ZZ|SpecTown|9bcd|SpecRoad|2301\b/.test([JSON.stringify(data.street||''),JSON.stringify(data.address||''),JSON.stringify(data.zip||''),u.href].join(' ')))throw Error('unexpected address');
        const res=await go(endpoint,data,{HTTP_ORIGIN:headers.origin||'',HTTP_X_FV60:headers['x-fv60']||''});
        events.push(((endpoint.endsWith('etalage.php')||endpoint.endsWith('korting64.php'))?'public ':'private ')+data.act+' '+res.status);
        if(tweak && res.status===200 && data.act==='store'){
          const val=JSON.parse(res.body);
          await tweak(val);
          res.body=JSON.stringify(val);
        }
        return await r.fulfill(phpReply(res,'application/json'));
      }
      if(method!=='GET')throw Error('unsupported request');
      return await r.fulfill({path:staticFile(u)});
    }catch(e){
      if(!/closed|disposed/i.test(e.message)){
        if(debug)console.error('request failed',method,u.pathname,e.name,e.message.slice(0,95));
        const line=e.stack?.match(/fixture\.cjs:\d+/)?.[0];
        failures.push([line,e.name,path.extname(u.pathname),e.message==='external request'?'external':''].join(' '));
      }
      await r.abort().catch(()=>{});
    }
  });

  const p=await ctx.newPage();
  if(simulate&&role==='admin'){
   await p.goto(portal+'/finalvit-winkel.php#nl',{waitUntil:'commit'});
   await p.waitForFunction(()=>window.FVGuest63===false&&document.querySelector('#shop-main'));
  }
  const open=async(route='/')=>{
   const url=new URL(route,shop);
   assert(url.origin===shop);
   await p.goto(url.href,{waitUntil:'commit'});
   await p.waitForFunction(()=>document.querySelector('#ship-fields')||document.querySelector('#root h1')&&!document.body.hidden&&!document.querySelector('#restart60')&&document.querySelector('#fv62-footer')||window.FVCms60?.layout&&document.querySelector('#shop-main')&&document.querySelector('footer'));
   assert.equal(await p.locator(pin).count(),0,'no PIN prompt');
   await p.evaluate(()=>document.fonts.ready);
  };
  const close=async()=>{await ctx.close();await browser.close()};
  return {browser,ctx,p,open,close,shop,go,events,failures};
}
module.exports={setup,staticFile,shop,portal,web};
