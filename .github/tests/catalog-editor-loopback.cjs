"use strict";
// HTTPS for the real __Host- cookies and exact Origin. Only loopback, a fixed
// list of local assets, and the existing CLI-only PHP router are reachable.
const assert = require("node:assert/strict");
const {execFileSync} = require("node:child_process");
const {createHash, X509Certificate} = require("node:crypto");
const fs = require("node:fs");
const http = require("node:http");
const https = require("node:https");
const path = require("node:path");
const {once} = require("node:events");
const {chromium} = require("playwright-core");

const assets = new Set([
  "login.css", "login-motion.css", "login.js", "manifest.json", "assets/fonts/InterVariable.woff2",
  "favicon-32.png", "apple-touch-icon.png", "icon-192.png", "icon-512.png",
  "holomed-catalog-editor.css", "holomed-catalog.css", "holomed-catalog-editor.js", "holomed-catalog.js"
]);
const types = {css:"text/css", js:"application/javascript", png:"image/png", json:"application/json", woff2:"font/woff2"};
const origin = "https://editor.invalid";

module.exports = async function withLocalBrowser(port, run) {
  assert.ok(Number.isInteger(port) && port >= 24000 && port <= 49000);
  const chrome = process.env.CHROME_BIN || ["/usr/bin/google-chrome", "/usr/bin/google-chrome-stable",
    "/usr/bin/chromium"].find(file => fs.existsSync(file));
  assert.ok(chrome, "Chrome executable required");
  const dir = fs.mkdtempSync(path.join(require("node:os").tmpdir(), "editor-"));
  const file = path.join(dir, "key.pem");
  const cert = execFileSync("openssl", ["req", "-x509", "-newkey", "rsa:2048", "-nodes", "-days", "1",
    "-subj", "/CN=editor.invalid", "-keyout", file], {stdio:["ignore","pipe","ignore"]});
  const key = fs.readFileSync(file);
  fs.unlinkSync(file);
  fs.rmdirSync(dir);
  const pin = createHash("sha256").update(new X509Certificate(cert).publicKey.export({type:"spki", format:"der"})).digest("base64");
  const failures = [];
  const server = https.createServer({key, cert}, (req, res) => {
    const name = req.url.split("?")[0].slice(1);
    if (req.headers.host !== "editor.invalid" || !req.url.startsWith("/") || !["POST","GET"].includes(req.method)) {
      failures.push("unexpected request");
      return res.writeHead(403).end();
    }
    if (req.method === "GET" && assets.has(name)) {
      res.writeHead(200, {"Content-Type":types[name.split(".").pop()], "Cache-Control":"no-store"});
      return res.end(fs.readFileSync(path.resolve(__dirname, "../..", name)));
    }
    if (name === "favicon.ico") return res.writeHead(204).end();
    if (!/^(login|account|orders|catalog-editor|catalog-editor-api)\.php$/.test(name)) {
      failures.push("unlisted path");
      return res.writeHead(404).end();
    }
    const upstream = http.request({host:"127.0.0.1", port, method:req.method, path:req.url,
      headers:{...req.headers, connection:"close"}}, result => {
      if (name === "catalog-editor-api.php" && req.method === "POST" && result.statusCode === 403) {
        let body = "";
        result.on("data", chunk => { body += chunk; });
        result.on("end", () => {
          if (body !== JSON.stringify({error:"editor_denied"})) failures.push("unexpected denial body");
        });
      }
      res.writeHead(result.statusCode, result.headers);
      result.pipe(res);
    });
    upstream.on("error", () => { failures.push("loopback unavailable"); res.destroy(); });
    req.pipe(upstream);
  });
  let browser;
  try {
    server.listen(0, "127.0.0.1");
    await once(server, "listening");
    browser = await chromium.launch({executablePath:chrome, headless:true, args:[
      "--disable-background-networking", "--disable-sync", "--disable-component-update", "--no-proxy-server",
      "--host-resolver-rules=MAP editor.invalid 127.0.0.1:" + server.address().port + ", MAP * ~NOTFOUND",
      "--ignore-certificate-errors-spki-list=" + pin
    ]});
    async function openPage(options) {
      const context = await browser.newContext({...options, locale:"nl-NL", serviceWorkers:"block"});
      context.setDefaultTimeout(10000);
      await context.route("**/*", route => {
        if (new URL(route.request().url()).origin === origin) return route.continue();
        failures.push("off-origin request");
        return route.abort();
      });
      const page = await context.newPage();
      page.on("pageerror", error => failures.push(error.name));
      return page;
    }
    await run(openPage, origin);
    assert.deepEqual(failures, []);
  } finally {
    if (browser) await browser.close();
    server.close();
    server.closeAllConnections();
  }
};
