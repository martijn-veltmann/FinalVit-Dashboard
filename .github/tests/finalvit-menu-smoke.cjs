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

const flatten = el => [el, ...el.children.flatMap(flatten)];
const buttons = id => flatten($(id)).filter(el => el.tagName === "button");
const groups = ["websites", "amazon_eu", "amazon_other", "marketplaces", "feeds"];
for (const lang of ["nl", "en", "de"]) {
  for (const role of ["admin", "member", ""]) {
    const admin=role==="admin";
    menu.show(lang, role, "Instellingen");
    const mobile=$("mobile-nav").children;
    assert.deepEqual(mobile.map(b => b.attrs["aria-label"]),
      ["Holomed", ...["Business",...(admin?["Verkoopkanalen"]:[]),"Marketing & Markt","Actiecentrum","Instellingen"].map(menu.groupLabel)]);
    assert(!buttons("nav").some(b=>b.className==="nav-sub"&&b.title===menu.groupLabel("Verkoopkanalen")));
    mobile[1].onclick();
    assert.equal(document.body.dataset.navDrawer,"true");
    assert.equal($("nav").dataset.openGroup,"Business");
    assert.equal(buttons("nav").filter(b=>b.dataset.finalvitPreview).length,0);
    buttons("nav").find(b=>b.title===menu.label("Assortiment")).onclick();
    assert.equal(menu.page(),"Assortiment");
    assert.equal(buttons("nav").filter(b=>b.dataset.channels42Main).length,admin?1:0);
    if(admin){
      $("mobile-nav").children[2].onclick();assert.equal(menu.page(),"Verkoopkanalen");
      const subs=()=>buttons("nav").filter(b=>b.dataset.channelGroup42);
      assert.deepEqual(subs().map(b=>b.dataset.channelGroup42),groups);
      for(const id of groups){
        subs().find(b=>b.dataset.channelGroup42===id).onclick();
        assert.equal(menu.page(),"Verkoopkanalen");
        assert.equal(subs().find(b=>b.dataset.channelGroup42===id).attrs["aria-current"],"page");
      }
    }
    assert.deepEqual(visits,[]);
  }
}
console.log("Verkoopkanalen · drie talen en drie rollen, vijf groepen, bestaand assortiment intact");
