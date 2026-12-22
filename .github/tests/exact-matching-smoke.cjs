"use strict";
const assert=require("node:assert/strict"),fs=require("node:fs"),vm=require("node:vm");
const sandbox={window:{addEventListener(){}}};
vm.runInNewContext(fs.readFileSync("holomed-inventory.js","utf8"),sandbox);
const suggest=sandbox.window.HolomedInventory.matchingSuggestions;
const row=(code,description,extra={})=>({code,metadata:{description,unit_label:"stuk",group_name:"Green Pasture"},status:"pending",unit:null,ignored:false,...extra});
const target=(id,name,sku="",attrs=[],brand="Green Pasture")=>({id,name,sku,brand,attributes:attrs.map(option=>({option}))});
let targets=[
 target("choc","Fermented Cod Liver Oil & Butter Oil Gel 188 ml","CHO-188",["Chocolate"]),
 target("cinn","Fermented Cod Liver Oil & Butter Oil Gel 188 ml","CIN-188",["Cinnamon"]),
 target("small","Fermented Cod Liver Oil & Butter Oil Gel 120 ml","CHO-120",["Chocolate"]),
 target("butter","Concentrated Butter Oil 120 capsules","BO-120"),
 target("tea","Achiote Tea","TEA",[], "Oro Verde")
].map(x=>({...x,attributes:Array.isArray(x.attributes)?x.attributes:[]}));
let m=suggest([row("CHO-188","Blue Ice Royal chocolate 188ml"),row("OLD-CIN","Blue Ice Royal kaneel 188 ml"),row("WRONG","Blue Ice Royal chocolade 250 ml"),row("BO-120","Butter oil 120 caps"),row("OLD","Test article"),row("GALLON","Achiote Tea",{metadata:{description:"Achiote Tea",unit_label:"GALLO"}})],targets);
assert.equal(m.get("CHO-188").candidate,"choc");assert.equal(m.get("CHO-188").reason,"sku");
assert.equal(m.get("OLD-CIN").candidate,"cinn");assert.equal(m.get("OLD-CIN").reason,"name");
assert.equal(m.get("WRONG").candidate,null);assert.equal(m.get("BO-120").candidate,"butter");
assert.equal(suggest([row("OLD-60","Butter Oil 60 capsules")],[target("b120","Butter Oil Capsules 120")]).get("OLD-60").candidate,null);
assert.equal(m.get("OLD").candidate,null);assert.equal(m.get("GALLON").reason,"unit");
m=suggest([row("CHO-188","Blue Ice Royal cinnamon 188ml")],targets);assert.equal(m.get("CHO-188").candidate,null);assert.equal(m.get("CHO-188").reason,"mismatch");
const duplicate=[target("a","Butter Oil capsules 120","A"),target("b","Butter Oil capsules 120","B")];
m=suggest([row("OLD","Butter Oil capsules 120")],duplicate);assert.equal(m.get("OLD").candidate,null);assert.equal(m.get("OLD").reason,"ambiguous");
m=suggest([row("A","Butter Oil capsules 120")],[duplicate[0],{...duplicate[1],sku:"A"}]);assert.equal(m.get("A").candidate,null);
m=suggest([row("X","Butter Oil capsules 120"),row("Y","Butter Oil capsules 120")],[duplicate[0]]);assert.equal(m.get("X").reason,"contested");assert.equal(m.get("Y").candidate,null);
m=suggest([row("A","Butter Oil capsules 120"),row("Y","Butter Oil capsules 120")],[duplicate[0]]);assert.equal(m.get("A").candidate,"a");assert.equal(m.get("Y").candidate,null);
m=suggest([row("LINKED","Butter Oil capsules 120",{status:"linked",unit:"a"}),row("A","Butter Oil capsules 120")],[duplicate[0]]);assert.equal(m.get("A").reason,"occupied");assert.equal(m.get("LINKED").candidate,null);
m=suggest([row("REVIEW","Updated description",{status:"review",unit:"a"}),row("IGNORE","Old",{status:"review",ignored:true})],[duplicate[0]]);assert.equal(m.get("REVIEW").reason,"review");assert.equal(m.get("REVIEW").candidate,"a");assert.equal(m.get("IGNORE").reason,"review_ignore");
assert.equal(suggest([row("A","",{metadata:{description:"",unit_label:""}})],[duplicate[0]]).get("A").reason,"unit");
console.log("Exact mapping suggestions: SKU, aliases, variant/size, ambiguity, duplicates, occupied targets and unit safeguards OK");
