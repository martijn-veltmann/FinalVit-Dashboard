// Local PHP 8.3 integration fixture only. No live portal account, configuration or cookies.
// go('index.php') and go('manage.php', payload) select the test portal, go('api.php', payload) the test shop.
// Explicit 'proef-60/...' and 'v6-0/...' paths also work. Both sites share a private, in-memory filesystem.
import fs from 'node:fs';
import { pathToFileURL } from 'node:url';
import { randomBytes } from 'node:crypto';

const folder = process.env.HOME + '/Library/Application Support/Holomed Assortimentsproef/node_modules/@php-wasm/';
const { PHP, loadPHPRuntime } = await import(pathToFileURL(folder + 'universal/index.js'));
const { getPHPLoaderModule } = await import(pathToFileURL(folder + 'node/index.js'));
const rt = new PHP(await loadPHPRuntime(await getPHPLoaderModule('8.3')));
const base = '/home/target';
const shop = {host: 'new.finalvit.com', path: '/v6-0/', source: 'release'};
const portal = {host: 'mijn.finalvit.com', path: '/proef-60/', source: 'portal'};
rt.mkdir(base);
for (const site of [shop, portal]) {
  const root = base + '/' + site.host;
  rt.mkdir(root);
  rt.mkdir(root + site.path);
  const local = new URL('../../fase60/' + site.source + '/', import.meta.url);
  site.files = new Set(fs.readdirSync(local).filter(file => file.endsWith('.php') || ['blocks.js','blocks.css'].includes(file)));
  for (const file of site.files) {
    rt.writeFile(root + site.path + file, fs.readFileSync(new URL(file, local)));
  }
}

for(const site of [shop,portal]){
 const root=base+'/'+site.host+site.path;
 const folder=new URL(site===shop?'../../navport60/toegang/shop/':'../../navport60/toegang/portal/',import.meta.url);
 site.files.add('winkel.php');
 rt.writeFile(root+'winkel.php',fs.readFileSync(new URL('winkel.php',folder)));
 // Exercise the new release in isolation, using the existing local server fixture.
 {
  const update=new URL(site===shop?'../web/v6-0/':'../portal/proef-60/', import.meta.url);
  if(site===shop)site.files.add('etalage.php').add('korting64.php').add('account65.php').add('adres65.php');
  const alias=site===shop?'winkel.php':'finalvit-winkel.php';
  const wrapper=new URL('../'+(site===shop?'web':'portal')+'/'+alias,import.meta.url);
  if(fs.existsSync(wrapper)){
    site.alias=alias;
    rt.writeFile(base+'/'+site.host+'/'+alias,fs.readFileSync(wrapper));
  }
  for (const file of site.files) {
   const candidate=new URL(file,update);
   if (fs.existsSync(candidate)) rt.writeFile(root+file,fs.readFileSync(candidate));
  }
 }
 if(site===shop){
  const cfg=fs.readFileSync(new URL('../../fase60/portal/settings.php',import.meta.url),'utf8');
  const dir=base+'/'+cfg.match(/private-fv60-[0-9a-f]{14}/)[0];
  rt.mkdir(dir);await rt.run({code:"<?php chmod('"+dir+"',0700);"});
 }
}
export const formToken = randomBytes(32).toString('hex');
rt.writeFile(base + '/' + portal.host + '/portal-auth.php', `<?php
declare(strict_types=1);
// Only present in the in-memory PHP runtime. The real portal-auth.php is never read.
function fv_user(): ?array {
    $role = $_SERVER['TEST_ROLE'] ?? 'admin';
    if ($role === 'guest') return null;
    return ['id' => 1, 'role' => $role, 'must_change' => (int)($_SERVER['TEST_MUST_CHANGE'] ?? 0)];
}
function fv_form_token(): string { return '${formToken}'; }
function fv_headers(): void {}
function fv_https(): bool { return in_array($_SERVER['HTTPS'] ?? '', ['1', 'on'], true); }
`);

let shopCookie = '',demoCookie = '';
const encode = value => Buffer.from(JSON.stringify(value)).toString('base64');
async function request(endpoint, payload, ctx) {
  const route = endpoint.replace(/^\//, '');
  const site = route==='finalvit-winkel.php'||!route.startsWith('v6-0/') && (route.startsWith('proef-60/') || ['manage.php', 'index.php','websites.php','cms.php','media.php','picture.php'].includes(route)) ? portal : shop;
  const alias=site.alias===route;
  const file = alias?'winkel.php':route.replace(/^(?:proef-60|v6-0)\//, '') || 'index.php';
  if (!site.files.has(file)) return {status: 404, headers: {}, body: ''};
  const root = base + '/' + site.host;
  const script = alias?'/'+route:site.path + file;
  const form=site===shop && file==='winkel.php';const post = payload == null ? '' : form?new URLSearchParams(payload).toString():JSON.stringify(payload);
  const { TEST_FORM_COOKIE = formToken, ...overrides } = ctx;
  const server = {
    DOCUMENT_ROOT: root, SCRIPT_FILENAME: root + script, SCRIPT_NAME: script, REQUEST_URI: script,
    SERVER_NAME: site.host, HTTP_HOST: site.host, HTTPS: 'on', HTTP_ORIGIN: 'https://' + site.host,
    REQUEST_METHOD: post ? 'POST' : 'GET', CONTENT_TYPE: form?'application/x-www-form-urlencoded':'application/json',
    CONTENT_LENGTH: String(Buffer.byteLength(post)),
    ...(site === portal ? {HTTP_X_HOLOMED_CSRF: formToken} : {HTTP_X_FV60: '1'}),
    ...overrides
  };
  const cookies = site === portal
    ? (TEST_FORM_COOKIE == null ? {} : {'__Host-fv_form': TEST_FORM_COOKIE})
    : {'__Secure-fv60': shopCookie, ...(demoCookie?{FV65sample:demoCookie}:{})};
  const result = await rt.run({
    method: server.REQUEST_METHOD, body: Buffer.from(post),
    code: "<?php $_SERVER=array_merge($_SERVER,json_decode(base64_decode('" + encode(server) + "'),true));"
      + "parse_str($_SERVER['QUERY_STRING']??'',$_GET);"
      + "$_COOKIE=json_decode(base64_decode('" + encode(cookies) + "'),true);"
      + "require base64_decode('" + Buffer.from(root + script).toString('base64') + "');"
  });
  if (site === shop) {
    for (const header of result.headers?.['set-cookie'] ?? []) {
      const match = header.match(/^__Secure-fv60=([a-f0-9.]*)[; ]/);
      if (match) shopCookie = match[1];
      const demo=header.match(/^FV65sample=([^; ]+)/);
      if (demo) demoCookie = demo[1];
    }
  }
  if (result.errors) throw new Error('PHP-WASM reported an error for ' + script);
  return {status: result.httpStatusCode, body: file==="picture.php" ? result.bytes : result.text, headers: result.headers};
}

// Serialize browser requests against the same PHP instance, including session cookie updates.
let pending = Promise.resolve();
export function go(endpoint = 'api.php', payload = null, ctx = {}) {
  const task = pending.then(() => request(endpoint, payload, ctx));
  pending = task.then(() => undefined, () => undefined);
  return task;
}

