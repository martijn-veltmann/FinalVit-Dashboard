// Optional adapter for a private, unpacked store build. Never publishes or modifies its files.
import { readFile } from 'node:fs/promises';
import { join, extname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { createHash } from 'node:crypto';
import { fixtures, scenarios } from './fixture.mjs';
import { laboratory, listen, json } from './http.mjs';

const root = fileURLToPath(new URL('.',import.meta.url));
const types = { '.js':'text/javascript', '.css':'text/css', '.jpg':'image/jpeg', '.jpeg':'image/jpeg',
  '.png':'image/png', '.webp':'image/webp', '.svg':'image/svg+xml', '.woff':'font/woff',
  '.woff2':'font/woff2', '.ttf':'font/ttf' };

function hook(source, before, after) {
  if (source.split(before).length !== 2) throw new Error('Andere winkelversie');
  return source.replace(before, () => after);
}

async function assets(dir) {
  const entry = await readFile(join(dir,'index.html'),'utf8');
  const data = await readFile(join(dir,'FV.js'),'utf8');
  const shop = await readFile(join(dir,'shop.js'),'utf8');
  const engine = await readFile(join(dir,'engine.js'),'utf8');
  const sha = x => createHash('sha256').update(x).digest('hex');
  if (sha(entry) !== 'a8a410f05422510a08bf3fd9eab9976b54c375825632260f9c6dc0b60f241ae3'
    || sha(shop) !== '5c32dbd96df54ee906dfa56e75db0864df1246466277c0a1d15be597011f21ad'
    || sha(engine) !== '4e256819a77e9b924732d2855a0e86462f074fcd9832e64056c47c1a5928fef6'
    || sha(data) !== '5f12ba9b31d9f9296649962672c618a061ab66bd179a0ab7e43bdacedd31aa5c') {
    throw new Error('Vereist de oorspronkelijke, lokale 4.1-proefwinkel');
  }
  const store = JSON.parse(data.trim().slice('window.FV='.length, -1));
  const groups = JSON.parse(await readFile(join(dir,'../bindings.json'),'utf8'));
  if (!Array.isArray(groups) || groups.length !== 5) throw new Error('Testkoppelingen ontbreken');
  const mapping = fixtures(groups.map(([parent,group]) => {
    const title = {}, refs = {}, media = {};
    let priceMinor;
    for (const lang of ['nl','en']) {
      const p = store.goods[store.groups[parent][lang]];
      const item = p.variants.length ? p.variants.find(v => v.group === group) : p;
      if (item.group !== group || p.group !== parent || p.lang !== lang ||
        (priceMinor !== undefined && priceMinor !== item.price)) throw new Error('Koppeling controleren');
      title[lang] = p.name;
      refs[lang] = item.id;
      media[lang] = item.images[0] || p.images[0];
      priceMinor = item.price;
    }
    return { title, group, refs, media, parent, priceMinor };
  }));
  let html = hook(entry,"connect-src 'none'", "connect-src 'self'");
  html = hook(html,'src="shop.js"', 'src="bridge.js"');
  html = hook(html,'</head>', '<link rel="stylesheet" href="bridge.css"></head>');
  let script = hook(shop,'FinalVitStore(window.FV,disk)', 'window.lab.bind(FinalVitStore(window.FV,null))');
  script = hook(script,'const acct=v.startsWith', 'v=window.lab.route(v);const acct=v.startsWith');
  script = hook(script,'if(notice){toast(notice);', 'window.lab.decorate();if(notice){toast(notice);');
  script = hook(script,'gallery();updateBuy()', 'gallery();updateBuy();window.lab.decorate()');
  return { html, script, mapping, data, engine };
}

// Only the approved local preview. The rehearsal producer has its own catalogue
// and stock logic. Pass it only the matching presentation fields.
export async function presentation(dir) {
  const { mapping } = await assets(dir);
  return mapping.map(({refs,title,media,priceMinor})=>({refs,title,media,priceMinor}));
}

export async function preview(dir, port = 0, source, journal) {
  const { html, script, mapping, data, engine } = await assets(dir);
  const { readers, provider } = await laboratory(mapping,source,journal);
  let server;
  try {
    server = await listen(async (req,res) => {
      const path = req.url;
      if (path === '/') {
        res.writeHead(302,{ Location:'/normal/#/nl/producten/' });
        return res.end();
      }
      const [,scenario,...parts] = path.split('/');
      if (!scenarios.includes(scenario)) return json(res,404,{});
      const name = parts.join('/');
      if (name === 'catalog.json') return json(res,200,await readers.get(scenario)());
      if (name === '') {
        res.writeHead(200,{'Content-Type':'text/html; charset=utf-8'});
        return res.end(html);
      }
      const mime = types[extname(name)];
      if (!mime) return json(res,404,{});
      let body;
      if (name === 'shop.js') body = script;
      else if (name === 'FV.js') body = data;
      else if (name === 'engine.js') body = engine;
      else if (['bridge.js','bridge.css'].includes(name)) body = await readFile(join(root,name));
      else if (['journey.css','shop.css','FVstyles.js','journey.js'].includes(name)
        || /^assets\/[a-zA-Z0-9._-]+\.(?:webp|png|jpe?g|woff2?|ttf|svg)$/.test(name)) {
        body = await readFile(join(dir,name));
      } else return json(res,404,{});
      res.writeHead(200,{'Content-Type':mime});
      res.end(body);
    },port);
  } catch (e) { await provider.close(); throw e; }
  return { url:server.url, close:() => Promise.all([server.close(),provider.close()]) };
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
  const journal = (await import('./checkpoint.mjs')).checkpoints(process.argv[4],process.argv[5]);
  const server = await preview(process.argv[2], Number(process.argv[3] || 48736), undefined, journal);
  console.log(server.url + '/');
}
