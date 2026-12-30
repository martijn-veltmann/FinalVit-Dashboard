"use strict";
const assert = require("node:assert/strict");

// The caller supplies an authenticated Dutch editor page in the isolated test catalogue.
module.exports = async function runTasks(page, suffix) {
  const grid = page.locator("#grid");
  const at = selector => grid.locator(selector);
  const keyboard = suffix === "A";
  const activate = control => keyboard ? control.press("Enter") : control.click();
  const write = async (control, value) => {
    if (!keyboard) return control.fill(value);
    await control.press("ControlOrMeta+a");
    await control.press("Backspace");
    if (value) await control.pressSequentially(value);
  };
  const choose = async (control, value, key) => {
    if (keyboard) await control.press(key);
    else await control.selectOption(value);
    assert.equal(await control.inputValue(), value);
  };
  const create = at(".hc-top .hc-primary"), back = at(".hc-back");
  const search = at(".hc-native-lookup input[type=search]");
  const name = at(".hc-native-name"), edit = at(".hc-native-edit");
  const toggle = at(".hc-native-content-toggle"), save = at(".hc-native-form .hc-primary");
  const filter = at(".hc-filters input[type=search]");
  const single = "Duin Capsules " + suffix, family = "Duin Gel " + suffix;
  const sku = "FIXTURE-993000", ean = "00000000993000", source = "Synthetic full source 0";

  async function checkSummary(title, type, size) {
    await edit.waitFor();
    assert.equal(await at(".hc-title-line h2").innerText(), title);
    assert.deepEqual(await at(".hc-native-summary .hc-value").allTextContents(), [title, "—", type, size]);
  }
  async function checkFamily(standard, chocolate = "Nog onbekend") {
    await checkSummary(family, "Gel", standard + " ml");
    const sizes = at(".hc-native-sizes li");
    assert.equal(await sizes.count(), 3);
    // The server can return articles in any order.
    for (const [label, expected] of [["Neutraal", standard + " ml · Als product"],
      ["Kaneel", "180 ml · Eigen inhoud"], ["Chocolade", chocolate]]) {
      const row = sizes.filter({has: page.getByText(label, {exact: true})});
      assert.equal(await row.locator("span").last().innerText(), expected);
    }
  }
  async function reopen(title, count, previousId) {
    await page.reload({waitUntil: "domcontentloaded"});
    await write(filter, title);
    const row = at("tr[data-product-id]").filter({has: page.getByText(title, {exact: true})});
    await row.waitFor();
    assert.equal(await row.count(), 1);
    assert.equal(await row.locator("td").last().innerText(), String(count));
    const id = await row.getAttribute("data-product-id");
    assert.match(id, /^native-[a-f0-9]{32}$/);
    if (previousId) assert.equal(id, previousId);
    await activate(row.locator(".hc-product"));
    await edit.waitFor();
    return id;
  }

  await activate(create);
  await at(".hc-native-lookup input[type=search]:focus").waitFor();
  for (const term of [sku, ean, "GEL-993101"]) {
    const multi = term.startsWith("GEL-");
    const title = multi ? "Synthetic sample gel" : source;
    await write(search, term);
    await search.press("Enter");
    const result = at(".hc-native-result");
    await result.waitFor();
    assert.equal(await result.count(), 1);
    assert.equal(await result.locator("strong").innerText(), title);
    const preview = result.locator("button");
    if (keyboard) {
      await page.keyboard.press("Tab");
      await result.locator("button:focus").waitFor();
    }
    await activate(preview);
    const article = at(".hc-editor-articles tbody tr");
    await article.first().waitFor();
    assert.equal(await at(".hc-title-line h2").innerText(), title);
    assert.equal(await article.count(), multi ? 3 : 1);
    if (multi) {
      for (const [i, label] of ["Neutraal", "Kaneel", "Chocolade"].entries()) {
        const row = article.filter({has:page.getByText(label, {exact:true})});
        assert.deepEqual(await row.locator("td").allTextContents(), [label, "GEL-" + (993101+i), "00000000" + (993101+i)]);
      }
    } else assert.deepEqual((await article.locator("td").allTextContents()).slice(1), [sku, ean]);
    assert.equal(await at(".hc-product-tools").innerText(), "Alleen bekijken");
    assert.equal(await at("button:not(.hc-back), input, select, [role=tab]").count(), 0);
    await activate(back);
    assert.equal(await search.inputValue(), term);
  }
  await write(search, "");
  await write(name, single);
  assert.equal(await at(".hc-native-kind").inputValue(), "single");
  assert.equal(await at(".hc-native-brand").inputValue(), "");
  await choose(at(".hc-native-type"), "capsules", "c");
  await write(at(".hc-native-amount"), "100");
  await choose(at(".hc-native-unit"), "piece", "s");
  await activate(save);
  await checkSummary(single, "Capsules", "100 stuks");
  const singleId = await reopen(single, 1);
  await checkSummary(single, "Capsules", "100 stuks");
  await activate(back);

  await activate(create);
  await write(name, family);
  await choose(at(".hc-native-kind"), "variants", "m");
  await write(at(".hc-native-axis"), "Smaak");
  await choose(at(".hc-native-type"), "gel", "g");
  await write(at(".hc-native-amount"), "188");
  await choose(at(".hc-native-unit"), "ml", "m");
  await activate(at(".hc-native-add"));
  const rows = at(".hc-native-option");
  for (const [i, label] of ["Neutraal", "Kaneel", "Chocolade"].entries()) {
    await write(rows.nth(i).locator(".hc-native-option-name"), label);
  }
  await activate(toggle);
  const cinnamon = rows.nth(1);
  await choose(cinnamon.locator(".hc-native-content-mode"), "provided", "e");
  await write(cinnamon.locator(".hc-native-content-amount"), "180");
  await choose(cinnamon.locator(".hc-native-content-unit"), "ml", "m");
  await choose(rows.nth(2).locator(".hc-native-content-mode"), "unknown", "n");
  await activate(save);
  await checkFamily("188");
  const familyId = await reopen(family, 3);
  assert.notEqual(familyId, singleId);
  await checkFamily("188");

  await activate(edit);
  await write(at(".hc-native-amount"), "190");
  await activate(save);
  await checkFamily("190");
  await activate(edit);
  await activate(toggle);
  const chocolate = grid.getByRole("group", {name: "Chocolade", exact: true});
  await choose(chocolate.locator(".hc-native-content-mode"), "provided", "e");
  await write(chocolate.locator(".hc-native-content-amount"), "175");
  await choose(chocolate.locator(".hc-native-content-unit"), "ml", "m");
  await activate(save);
  await checkFamily("190", "175 ml · Eigen inhoud");
  await reopen(family, 3, familyId);
  await checkFamily("190", "175 ml · Eigen inhoud");
  await activate(back);
  await write(filter, "");
  await create.waitFor();
  return {singleId, familyId};
};
