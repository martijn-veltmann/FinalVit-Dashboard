"use strict";
const assert = require("node:assert/strict");
const readline = require("node:readline");
const withLocalBrowser = require("./catalog-editor-loopback.cjs");
const runTasks = require("./catalog-editor-tasks.cjs");

if (process.env.CI !== "true" || process.env.GITHUB_ACTIONS !== "true") process.exit(1);
const input = readline.createInterface({input:process.stdin, terminal:false});
const lines = input[Symbol.asyncIterator]();
let stage = "start";
async function checkpoint(step, data = {}) {
  process.stdout.write(JSON.stringify({step, ...data}) + "\n");
  if (step !== "done") assert.equal((await lines.next()).value, "ok");
}

async function signIn(openPage, origin, user, options) {
  const page = await openPage(options);
  assert.equal((await page.goto(origin + "/login.php")).status(), 200);
  await page.locator("input[name=email]").fill(user.email);
  await page.locator("input[name=password]").fill(user.pass);
  await page.locator(".form-grid button.primary").click();
  await page.waitForURL(origin + "/catalog-editor.php");
  await page.locator("#grid .hc-top .hc-primary").waitFor();
  const session = (await page.context().cookies()).find(c => c.name === "__Host-fv_session");
  assert.ok(session && session.secure && session.httpOnly && session.path === "/");
  return page;
}

async function checkSeparation(page, own, other, suffix) {
  await page.reload();
  await page.locator("#grid .hc-top .hc-primary").waitFor();
  assert.equal(await page.getByRole("tab",{name:/FinalVit/}).count(), 0);
  assert.equal(await page.locator(".hf-web").count(), 0);
  assert.equal(await page.evaluate(() => typeof window.HolomedFinalVit), "undefined");
  const filter = page.locator(".hc-filters input[type=search]");
  await filter.fill("Duin");
  const rows = page.locator("#grid tr[data-product-id]");
  const ids = await rows.evaluateAll(items => items.map(item => item.dataset.productId));
  assert.deepEqual(ids.sort(), [own.singleId, own.familyId].sort());
  await filter.fill("Duin Gel " + suffix);
  assert.equal(await rows.count(), 0);
  await filter.fill("");
  // Same browser session and same origin. Check server responses independently of the visible filters.
  const result = await page.evaluate(async ({other, suffix}) => {
    const api = "/catalog-editor-api.php";
    const lookup = await fetch(api + "?lookup=" + encodeURIComponent("Duin Gel " + suffix));
    const read = await fetch(api + "?id=" + other.familyId);
    const orders = await fetch("/orders.php");
    return [lookup.status, (await lookup.json()).lookup.total, read.status, (await read.json()).error, orders.status];
  }, {other, suffix});
  assert.deepEqual(result, [200, 0, 403, "editor_denied", 401]);
}

async function checkDisplays(page, origin, familyId, width) {
  await page.setViewportSize({width, height:width === 820 ? 1180 : 900});
  for (const [lang, heading] of [["nl","Productinvoer"], ["en","Product entry"], ["de","Produkteingabe"]]) {
    for (const theme of ["light", "dark"]) {
      stage = "readback " + [width, lang, theme].join(" ");
      const url = origin + "/catalog-editor.php?lang=" + lang + "&theme=" + theme;
      assert.equal((await page.goto(url)).status(), 200);
      await page.locator('tr[data-product-id="' + familyId + '"] .hc-product').click();
      await page.locator(".hc-native-edit").waitFor();
      assert.equal(await page.locator("#editor-title").innerText(), heading);
      assert.equal(await page.locator("body").getAttribute("data-portal-theme"), theme);
      assert.equal(await page.locator(".hc-native-sizes li").count(), 3);
      for (const [name, amount] of [["Neutraal", 190], ["Kaneel", 180], ["Chocolade", 175]]) {
        const row = page.locator(".hc-native-sizes li").filter({has:page.getByText(name, {exact:true})});
        assert.ok((await row.innerText()).includes(amount + " ml"));
      }
      assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth));
    }
  }
  await page.goto(origin + "/catalog-editor.php");
}

async function run() {
  const {port, users} = JSON.parse((await lines.next()).value);
  await withLocalBrowser(port, async (openPage, origin) => {
    stage = "desktop login";
    const a = await signIn(openPage, origin, users.A, {viewport:{width:1440, height:900}});
    stage = "mobile login";
    const b = await signIn(openPage, origin, users.B, {viewport:{width:390, height:844}, isMobile:true, hasTouch:true});
    stage = "desktop tasks";
    const A = await runTasks(a, "A");
    stage = "mobile tasks";
    const B = await runTasks(b, "B");
    await checkpoint("saved", {A, B});
    for (const width of [1440,820]) await checkDisplays(a, origin, A.familyId, width);
    for (const width of [390,320]) await checkDisplays(b, origin, B.familyId, width);
    stage = "two-way separation";
    await checkSeparation(a, A, B, "B");
    await checkSeparation(b, B, A, "A");
    const open = (page, id) => page.locator('tr[data-product-id="' + id + '"] .hc-product').click();
    stage = "edit during revocation";
    await open(a, A.singleId);
    await a.locator(".hc-native-edit").click();
    await a.locator(".hc-native-rename .hc-native-name").fill("Rejected correction");
    await checkpoint("revoke");
    const [denied] = await Promise.all([
      a.waitForResponse(r => r.url() === origin + "/catalog-editor-api.php" && r.request().method() === "POST"),
      a.locator(".hc-native-rename .hc-primary").click()
    ]);
    assert.equal(denied.status(), 403);
    // The application discards the denied POST body immediately. Verify the
    // rendered denial, then independently read the API using the same cookie.
    await a.locator("#editor-access[role=alert]:focus").waitFor();
    assert.equal(await a.locator("#grid").innerHTML(), "");
    const deniedRead = await a.evaluate(async () => {
      const read = await fetch("/catalog-editor-api.php");
      return [read.status, await read.json()];
    });
    assert.deepEqual(deniedRead, [403, {error:"editor_denied"}]);
    assert.equal((await a.reload()).status(), 403);
    assert.equal(await a.locator("#grid").count(), 0);
    stage = "independent tablet read and logout";
    await b.setViewportSize({width:820, height:1180});
    await b.reload();
    await open(b, B.familyId);
    await b.locator(".hc-native-edit").waitFor();
    assert.equal(await b.locator(".hc-title-line h2").innerText(), "Duin Gel B");
    await b.locator("#editor-account").click();
    await b.getByRole("button", {name:"Uitloggen", exact:true}).click();
    await b.waitForURL(origin + "/login.php");
    assert.equal((await b.goto(origin + "/catalog-editor.php")).status(), 403);
    assert.equal(await b.locator("#grid").count(), 0);
  });
  await checkpoint("done");
}

run().catch(error => {
  // Avoid displaying request data, cookies or form values in CI.
  const frames = String(error.stack).split("\n").filter(s => /at .*catalog-editor-[a-z]+\.cjs:\d+/.test(s));
  const reason = stage.endsWith("login") ? error.name : error.message.slice(0, 450);
  process.stderr.write("T13 " + stage + " failed: " + reason + "\n" + frames.join("\n") + "\n");
  process.exitCode = 1;
}).finally(() => { input.close(); process.stdin.unref(); });
