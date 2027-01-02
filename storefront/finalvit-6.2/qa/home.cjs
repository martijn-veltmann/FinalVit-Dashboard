const {setup}=require('./fixture.cjs'),assert=require('node:assert/strict');
(async()=>{
 const width=+(process.argv[2]||1440),lang=process.argv[3]||'en';
 const {p,open,close,failures,events}=await setup({width});
 try{
  await open(lang==='nl'?'/nl/':'/');
  const data=await p.evaluate(()=>({lang:document.documentElement.lang,heading:document.querySelector('h1')?.textContent?.slice(0,90),cms:Object.keys(window.FVCms60||{}),layout:Object.keys(window.FVCms60.layout.en),width:document.documentElement.scrollWidth}));
  console.log(data,events,failures);
  assert(data.lang.startsWith(lang));assert(data.width<=width+1);assert.deepEqual(failures,[]);
  await p.screenshot({path:__dirname+'/home-'+lang+'-'+width+'.png'});
 }catch(e){console.error(e.name,events,failures);throw e}finally{await close()}
})().then(()=>process.exit(0)).catch(e=>{console.error(e.name,e.stack?.match(/\w+\.cjs:\d+/)?.[0]);process.exit(1)});
