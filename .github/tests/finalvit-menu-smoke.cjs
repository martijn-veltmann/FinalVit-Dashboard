"use strict";
// Exercise the real inline portal menu in memory, without a browser session or network.
const assert = require("node:assert/strict");
const fs = require("node:fs");
const path = require("node:path");
const html = fs.readFileSync(path.join(__dirname, "../../index.html"), "utf8");
function cut(start, end) {
  const i = html.indexOf(start), j = html.indexOf(end, i);
  assert(i >= 0 && j > i, "Missing source region " + start);
  return html.slice(i, j);
}

class Element {
  constructor(tagName) {
    this.tagName = tagName;
    this.children = [];
    this.attrs = {};
    this.dataset = {};
    this.className = "";
    this.innerHTML = "";
  }
  append(...nodes) { this.children.push(...nodes); }
  replaceChildren(...nodes) { this.children = nodes; }
  setAttribute(name, value) { this.attrs[name] = String(value); }
  focus() {}
}
const elements = new Map();
const $ = id => {
  if (!elements.has(id)) elements.set(id, new Element("div"));
  return elements.get(id);
};
const document = { createElement: tag => new Element(tag), body: new Element("body") };
const visits = [];
const location = { assign: url => visits.push(url) };
const window = { location, matchMedia: () => ({ matches: true }), scrollTo() {} };
const menu = new Function("$", "document", "window", "location", "esc", `
  "use strict";
  let page="Assortiment", portalRole="", portalAuthorized=true;
  let editing=false, selectedGoal=null, focusedTaskIds=[], gscSelected, gscDetails, gscTrend;
  ${cut("const pages=", "const defs=")}
  ${cut("function allowedPage(", "function openGoal(")}
  function render(){renderNav()}
  return {
    show(lang, role, group) {
      portalLanguage=lang;
      portalRole=role;
      navExpanded=group;
      renderNav();
    },
    page:()=>page, label:workspacePageName, groupLabel:navText
  }
`)($, document, window, location, String);

const targets = { website: "./proef-60/websites.php", assortment: "./proef-60/" };
const preview = b => b.dataset.finalvitPreview || b.attrs["data-finalvit-preview"];
const flatten = el => [el, ...el.children.flatMap(flatten)];
const buttons = id => flatten($(id)).filter(el => el.tagName === "button");
const labels = { website: new Set(), assortment: new Set() };
for (const lang of ["nl", "en", "de"]) {
  for (const role of ["admin", "member", ""]) {
    menu.show(lang, role, "Instellingen");
    assert.equal(buttons("nav").filter(preview).length, 0);
    const mobile = $("mobile-nav").children;
    assert.deepEqual(mobile.map(b => b.attrs["aria-label"]),
      ["Holomed", ...["Business", "Marketing & Markt", "Actiecentrum", "Instellingen"].map(menu.groupLabel)]);
    mobile[1].onclick();
    assert.equal(document.body.dataset.navDrawer, "true");
    assert.equal($("nav").dataset.openGroup, "Business");
    assert.equal($("mobile-nav").children.length, 5);
    assert.equal(buttons("mobile-nav").filter(preview).length, 0);
    assert.equal(buttons("favoriteNav").filter(preview).length, 0);
    const sub = buttons("nav").filter(b => b.className.split(/\s+/).includes("nav-sub"));
    const base = ["Bestellingen", "Business", "Finance", "Assortiment", "Klanten"];
    assert.deepEqual(sub.filter(b => !preview(b)).map(b => b.title), base.map(menu.label));
    const links = buttons("nav").filter(preview);
    assert.deepEqual(links.map(preview).sort(), role === "admin" ? Object.keys(targets).sort() : []);
    for (const button of links) {
      const key = preview(button);
      assert(sub.includes(button) && button.type === "button");
      assert.match(button.innerHTML, /nav-label/);
      assert.equal(button.attrs["aria-current"], "false");
      const label = button.innerHTML.replace(/<[^>]*>/g, "").trim();
      assert(label && !/undefined|null/.test(label));
      labels[key].add(label);
      button.onclick();
      assert.deepEqual(visits.splice(0), [targets[key]]);
      assert.equal(menu.page(), "Assortiment");
    }
    const catalogue = sub.find(b => b.title === menu.label("Assortiment"));
    assert.equal(catalogue.attrs["aria-current"], "page");
    sub.find(b => b.title === menu.label("Bestellingen")).onclick();
    assert.equal(menu.page(), "Bestellingen");
    buttons("nav").find(b => !preview(b) && b.title === menu.label("Assortiment")).onclick();
    assert.equal(menu.page(), "Assortiment");
    assert.equal(buttons("nav").filter(preview).length, role === "admin" ? 2 : 0);
    assert.deepEqual(visits, []);
  }
}
for (const [key, values] of Object.entries(labels)) {
  assert.equal(values.size, 3, "Missing translated label for " + key);
}
console.log("FinalVit preview menu OK · NL/EN/DE, admin/member/unknown, five mobile tabs, two exact destinations");
