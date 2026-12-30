import { createServer } from 'node:http';
import { randomBytes } from 'node:crypto';
import { once } from 'node:events';
import { endpoint, scenarios, publication, scope } from './fixture.mjs';
import { createReader } from './reader.mjs';

export const json = (res, code, body) => {
  res.writeHead(code, {'Content-Type':'application/json; charset=utf-8'});
  res.end(JSON.stringify(body));
};

export async function listen(handler, port = 0) {
  const server = createServer((req, res) => {
    res.setHeader('Cache-Control', 'no-store');
    res.setHeader('X-Robots-Tag', 'noindex, nofollow, noarchive, noimageindex');
    res.setHeader('X-Content-Type-Options', 'nosniff');
    res.setHeader('Cross-Origin-Resource-Policy', 'same-origin');
    res.setHeader('X-Frame-Options', 'DENY');
    const host = '127.0.0.1:' + server.address().port;
    if (req.headers.host !== host || (req.headers.origin && req.headers.origin !== 'http://' + host)
      || req.headers['sec-fetch-site'] === 'cross-site') return json(res,403,{});
    if (req.method !== 'GET') return json(res,405,{});
    Promise.resolve().then(() => handler(req,res)).catch(() => json(res,503,{ unavailable:true }));
  });
  server.listen(port, '127.0.0.1');
  await once(server, 'listening');
  return {
    url:'http://127.0.0.1:' + server.address().port,
    close:() => new Promise(resolve => { server.close(resolve); server.closeAllConnections(); })
  };
}

export const headers = (key,s) => ({
  authorization:'Bearer ' + key, 'x-org':s.organizationId, 'x-channel':s.channel,
  'x-account':s.accountId, 'x-market':s.market, 'x-locale':s.locale
});

export function transport(origin, key, timeout = 1800) {
  if (!/^http:\/\/127\.0\.0\.1:\d+$/.test(origin)) throw new Error('loopback-only');
  return async (path,s) => {
    if (!path.startsWith('/v1/publications/')) throw new Error('path');
    const response = await fetch(origin + path, {
      method:'GET', redirect:'error', signal:AbortSignal.timeout(timeout),
      cache:'no-store', headers:headers(key,s)
    });
    if (response.status !== 200 || !/^application\/json\b/.test(response.headers.get('content-type') || '')) {
      await response.body?.cancel();
      throw new Error('unavailable');
    }
    const chunks = [];
    let size = 0;
    for await (const chunk of response.body) {
      size += chunk.length;
      if (size > 1024 * 1024) throw new Error('oversize');
      chunks.push(chunk);
    }
    return JSON.parse(Buffer.concat(chunks).toString('utf8'));
  };
}

export async function laboratory(mapping, source = (scenario) => {
  const date = Math.floor(Date.now()/60000) * 60000;
  return publication(mapping, scenario, date);
}, journal) {
  const keys = new Map(scenarios.map(s => ['Bearer ' + randomBytes(32).toString('hex'), s]));
  const provider = await listen((req,res) => {
    const h = req.headers, scenario = keys.get(h.authorization);
    if (!scenario) return json(res,401,{});
    if (scenario === 'offline') return json(res,503,{});
    const result = endpoint(source(scenario,mapping), req.url, {
      organizationId:h['x-org'], channel:h['x-channel'], accountId:h['x-account'],
      market:h['x-market'], locale:h['x-locale']
    });
    return result ? json(res,200,result) : json(res,403,{});
  });
  const readers = new Map();
  for (const [auth,name] of keys) {
    readers.set(name, createReader({
      scope, mapping, checkpoint:journal?.forScenario(name), get:transport(provider.url, auth.slice(7))
    }));
  }
  return { provider, readers };
}
