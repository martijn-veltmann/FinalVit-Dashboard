"use strict";

const connectionServices = {
 woo: ["WooCommerce", "woocommerce.svg", "Bestellingen en klantgeschiedenis van FinalVit.", [
  "Open in FinalVit WooCommerce → Instellingen → Geavanceerd → REST API.",
  "Maak een sleutel voor Holomed met uitsluitend de rechten Lezen.",
  "Open Configureren, voer de Consumer Key en Consumer Secret in en kies Verbinden en testen.",
  "Kies Synchroniseren om de lokale bestelgeschiedenis bij te werken."
 ]],
 oauth: ["Google OAuth", "google.svg", "Gedeelde Google-toestemming voor Search Console, Analytics en Tag Manager.", [
  "Activeer in het Holomed-project in Google Cloud de Search Console API, Analytics Admin API, Analytics Data API en Tag Manager API.",
  "Gebruik een OAuth-client van het type Webapplicatie. Voeg de exacte redirect-URI toe die onder Configureren staat.",
  "Sla de Client ID en Client Secret op. Kies Verbinden met Google en geef alle drie leesrechten met het Workspace-account dat toegang heeft.",
  "Test daarna de verbinding van iedere dienst afzonderlijk."
 ]],
 gsc: ["Google Search Console", "googlesearchconsole.svg", "Zoekprestaties per geverifieerde website.", [
  "Open de geverifieerde property in Search Console. Geef het gekoppelde Google-account toegang via Instellingen → Gebruikers en rechten.",
  "Test de Holomed-brede Search Console-kaart om de beschikbare properties op te halen.",
  "Open Configureren. Kies onder het juiste verkoopkanaal de property van dat domein, sla de toewijzing op en test de kanaalkaart."
 ]],
 ga4: ["Google Analytics 4", "googleanalytics.svg", "Properties en toegang tot Analytics-rapportages.", [
  "Geef het gekoppelde Google-account in GA4 via Beheer → Toegangsbeheer voor property minimaal de rol Kijker.",
  "Test de Holomed-brede Analytics-kaart om properties op te halen.",
  "Kies onder Configureren de property van het juiste verkoopkanaal. Sla de toewijzing op en test de kanaalkaart met het 28-dagenrapport."
 ]],
 gtm: ["Google Tag Manager", "googletagmanager.svg", "Toegang tot de containers van je verkoopkanalen.", [
  "Geef het gekoppelde account in Tag Manager via Beheer → Gebruikersbeheer leesrechten op de gewenste container.",
  "Test de Holomed-brede Tag Manager-kaart om containers op te halen.",
  "Kies onder Configureren de container van het juiste verkoopkanaal. Sla de toewijzing op en test de kanaalkaart."
 ]],
 semrush: ["Semrush", "semrush.svg", "Historische SEO-metingen uit de FinalVit-snapshot.", [
  "Open in Semrush het project voor het juiste verkoopdomein en selecteer de gewenste markt.",
  "Gebruik dezelfde bron, markt en meetperiode bij het aanleveren van snapshots voor Holomed. API-aanmelding is hier nog niet beschikbaar."
 ]],
 ads: ["Google Ads", "googleads.svg", "Advertentieprestaties per verkoopkanaal.", [
  "Open Configureren. Kies Toestemming voor Google Ads toevoegen en meld je aan met hetzelfde Google-account als voor de centrale koppeling.",
  "Controleer in Google Cloud bij Google Ads API → Overzicht of het project van de centrale OAuth-client Explorer-toegang of hoger heeft. Geef het gekoppelde account in Google Ads leesrechten via Toegang en beveiliging.",
  "Vul bij het verkoopkanaal het klant-ID van het actieve advertentieaccount in. Gebruik Manager-ID alleen als het gekoppelde account via een bovenliggend MCC toegang heeft.",
  "Kies Verbinding testen en daarna Synchroniseren. Holomed haalt de laatste 28 volledige dagen op in de tijdzone en valuta van het advertentieaccount."
 ]],
 merchant: ["Google Merchant Center", "merchant.png", "Productstatussen, afgekeurde artikelen en gegevensbronnen voor Shopping.", [
  "Activeer de Merchant API in het Google Cloud-project van de centrale OAuth-client.",
  "Open Configureren. Voeg de Merchant Center-toestemming toe met hetzelfde Google-account als voor de centrale koppeling.",
  "Open Merchant Center en kopieer het ID van het zelfstandige account of subaccount van dit verkoopkanaal. Sla het ID op onder Configureren.",
  "Vraagt de API om registratie? Klik bij dit kanaal op Cloud-project registreren terwijl het gekoppelde Google-account beheerder is in Merchant Center.",
  "Kies Verbinding testen en daarna Synchroniseren. Download het analysebestand om de Ads- en Merchant Center-gegevens van dit kanaal samen te analyseren."
 ]],
 meta: ["Meta Ads", "meta.svg", "Advertentieprestaties per verkoopkanaal.", [
  "Open in Meta Advertentiebeheer het advertentieaccount en kopieer het account-ID.",
  "Gebruik in je Meta-bedrijfsportfolio een app met toegang tot de Marketing API en een systeemgebruiker die dit advertentieaccount mag bekijken.",
  "Maak voor die app en systeemgebruiker een toegangstoken met ads_read. Vul account-ID en token rechtstreeks in onder Configureren.",
  "Kies Verbinding testen en daarna Synchroniseren. Holomed haalt de laatste 28 volledige dagen op in de tijdzone en valuta van het account."
 ]],
 facebook: ["Facebook Insights", "facebook.svg", "Bereik, interacties en volgers van je Facebook-pagina.", [
  "Open Meta for Developers en voeg aan je app het gebruiksscenario voor het beheren van een Facebook-pagina toe. Controleer of read_insights en pages_read_engagement beschikbaar zijn.",
  "Open de Graph API Explorer, kies je app en geef pages_show_list, pages_read_engagement en read_insights toestemming. Kies vervolgens een paginatoegangstoken voor de juiste Facebook-pagina. Je Facebook-gebruiker moet de pagina mogen analyseren.",
  "Kopieer het numerieke pagina-ID uit Meta Bedrijfsinstellingen → Accounts → Pagina’s. Vul dit ID en het paginatoegangstoken onder Configureren in.",
  "Kies Verbinding testen en daarna Synchroniseren. De cijfers kunnen ook interacties met gepromote inhoud bevatten."
 ]],
 instagram: ["Instagram Insights", "instagram.svg", "Bereik, interacties en volgers van je professionele Instagram-account.", [
  "Open Meta for Developers en voeg het Instagram-gebruiksscenario toe. Kies de API-configuratie met Instagram Login.",
  "Voeg het professionele Instagram-account toe via de Instagram API-configuratie. Accepteer desgevraagd de testuitnodiging in Instagram.",
  "Genereer voor dat account een token met instagram_business_basic en instagram_business_manage_insights. Gebruik het Instagram-account-ID uit dezelfde API-configuratie.",
  "Vul ID en token onder Configureren in. Kies Verbinding testen en daarna Synchroniseren."
 ]],
 meta_catalog: ["Meta Catalogus", "meta.svg", "Toegang tot de productcatalogus en aantallen producten en feeds.", [
  "Open Meta Central en sla het systeemgebruikerstoken en bedrijfsportfolio-ID op.",
  "Haal catalogi op, wijs de juiste catalogus toe en kies Verbinding testen en Synchroniseren."
 ]],
 meta_pixel: ["Meta Pixel & Tracking", "meta.svg", "Toegang tot de pixel en het laatste signaal indien beschikbaar.", [
  "Open Meta Central en wijs de juiste pixel toe. Controleer of de systeemgebruiker toegang heeft tot de pixel.",
  "Kies Verbinding testen en Synchroniseren. Een succesvolle API-controle is geen bewijs dat conversies correct worden gemeten."
 ]],
 exa: ["Exa", "exa.png", "Zoekt kandidaatbronnen voor FinalVit-prijsmonitoring.", [
  "Maak in het Exa-dashboard onder API Keys een sleutel aan.",
  "Open Configureren. Stop zo nodig eerst een lopende zoekronde en sla de Exa-sleutel op.",
  "Kies Verbinding testen. De controle gebruikt één zoekopdracht uit het maandbudget. Start zoekrondes vanuit Prijsbronnen & URL’s."
 ]],
 github: ["GitHub", "github.svg", "Gedeelde toegang voor repositorybeheer.", [
  "Open de repository in GitHub en controleer onder Settings → Collaborators wie toegang heeft.",
  "Ken alleen de benodigde rechten toe. Holomed heeft op dit scherm geen eigen GitHub-API-aanmelding."
 ]],
 database: ["MariaDB", "mariadb.svg", "Centrale database voor accounts, voorkeuren en het archief.", [
  "Controleer bij de hostingbeheerder of MariaDB actief is en de Holomed-databasegebruiker toegang heeft.",
  "Gebruik bij een eerste installatie de beveiligde Holomed-pagina setup.php om de database en het beheerdersaccount te configureren.",
  "Open Database & archief om de bestaande archieffuncties te beheren. Bij het openen van Koppelingen voert Holomed een leescontrole uit."
 ]]
};

function adReportHTML(report, state, meta = false) {
 if (!report) return "";
 const tag = ({nl:"nl-NL",en:"en-IE",de:"de-DE"})[portalLanguage] || "nl-NL";
 const number = new Intl.NumberFormat(tag, {maximumFractionDigits:2});
 const currency = new Intl.NumberFormat(tag, {style:"currency",currency:report.currency});
 const metrics = [
  [loc("Advertentiekosten","Ad cost","Werbekosten"), currency.format(report.cost)],
  [loc("Impressies","Impressions","Impressionen"), number.format(report.impressions)],
  [loc("Klikken","Clicks","Klicks"), number.format(report.clicks)],
  meta ? [loc("Aankopen","Purchases","Käufe"), number.format(report.purchases)] :
   [loc("Conversies","Conversions","Conversions"), number.format(report.conversions)],
  meta ? [loc("Aankoopwaarde","Purchase value","Kaufwert"), report.purchase_value===null ? "—" : currency.format(report.purchase_value)] :
   [loc("Conversiewaarde","Conversion value","Conversion-Wert"), currency.format(report.conversion_value)],
  ["ROAS", report.roas === null ? "—" : number.format(report.roas)+"×"]
 ];
 return '<p class="connection-detail">'+esc(report.start+" – "+report.end+" · "+report.currency+" · "+report.time_zone)+'</p>'+
  '<p class="connection-detail">'+esc(loc("Gesynchroniseerd","Synced","Synchronisiert")+" · "+orderDate(report.synced_at))+'</p>'+
  (state !== "success" ? '<p class="connection-detail">'+esc(loc("Laatst opgeslagen rapport","Last saved report","Zuletzt gespeicherter Bericht"))+'</p>' : '')+
  '<dl class="connection-ads-metrics">'+metrics.map(([name,value])=>'<div><dt>'+esc(name)+'</dt><dd>'+esc(value)+'</dd></div>').join("")+'</dl>';
}

function socialReportHTML(report, state) {
 if (!report) return "";
 const tag = ({nl:"nl-NL",en:"en-IE",de:"de-DE"})[portalLanguage] || "nl-NL";
 const number = new Intl.NumberFormat(tag);
 const signed = new Intl.NumberFormat(tag, {signDisplay:"exceptZero"});
 const metrics = [
  [loc("Weergaven","Views","Aufrufe"), report.views],
  [loc("Bereik","Reach","Reichweite"), report.reach],
  [loc("Interacties","Interactions","Interaktionen"), report.interactions],
  [loc("Volgers bij synchronisatie","Followers at sync","Follower bei Synchronisierung"), report.followers]
 ];
 const growth = report.followers_change == null ? "" : '<p class="connection-detail">'+
  esc(loc("Volgersverandering sinds","Follower change since","Follower-Veränderung seit")+" "+orderDate(report.followers_since)+" · "+signed.format(report.followers_change))+"</p>";
 return '<p class="connection-detail">'+esc(report.start+" – "+report.end+" · "+report.time_zone)+'</p>'+
  '<p class="connection-detail">'+esc((state==="success"?loc("Gesynchroniseerd","Synced","Synchronisiert"):loc("Laatst opgeslagen rapport","Last saved report","Zuletzt gespeicherter Bericht"))+" · "+orderDate(report.synced_at))+'</p>'+
  '<dl class="connection-ads-metrics">'+metrics.map(([name,value])=>'<div><dt>'+esc(name)+'</dt><dd>'+
   (value == null ? "—" : esc(number.format(value)))+'</dd></div>').join("")+'</dl>'+growth;
}

function merchantReportHTML(report, state) {
 if (!report) return "";
 const label = {
  SHOPPING_ADS:"Shopping-advertenties", FREE_LISTINGS:"Gratis vermeldingen", UNKNOWN:"Onbekend"
 };
 const markets = report.markets.map(row=>'<li><strong>'+esc(row.country+" · "+(label[row.context]||row.context))+'</strong><br>'+
  esc(num(row.active)+" actief · "+num(row.pending)+" in behandeling · "+num(row.disapproved)+" afgekeurd · "+num(row.expiring)+" verloopt")+'</li>').join("");
 const issues = report.issues.map(row=>'<li><strong>'+esc(row.description||row.code)+'</strong><br>'+
  esc(row.country+" · "+(label[row.context]||row.context)+" · "+num(row.affected_products)+" producten")+'</li>').join("");
 const sources = report.data_sources.map(row=>'<li>'+esc((row.name||row.id)+(row.input?" · "+row.input:""))+'</li>').join("");
 const section = (title, items, partial=false)=>'<details><summary>'+esc(title)+'</summary>'+
  (items?'<ul>'+items+'</ul>':'<p class="connection-detail">Google retourneerde geen resultaten.</p>')+
  (partial?'<p class="connection-detail">Deze lijst is beperkt tot de opgehaalde resultaten.</p>':'')+'</details>';
 return '<p class="connection-detail">'+esc((state==="success"?"Gesynchroniseerd":"Laatst opgeslagen rapport")+" · "+orderDate(report.synced_at))+'</p>'+
  section("Productstatus per land en gebruik",markets,report.markets_partial)+
  section("Belangrijkste productproblemen",issues,report.issues_partial)+
  section("Gegevensbronnen",sources,report.sources_partial);
}

function renderConnectionCards(scope, reportPage = "") {
 const reportView = Boolean(reportPage);
 const root = document.createElement("section");
 root.className = reportView ? "connections" : "connections connections-accordion";
 const all = scope === "all";
 const finalvit = scope === "finalvit";
 const admin = portalRole === "admin";
 const cards = new Map();
 const data = {};
 const testErrors = new Map();
 let pending = false;
 const socialIds = ["facebook", "instagram"];
 const centralTypes = {facebook:"facebook",instagram:"instagram",meta_catalog:"catalog",meta_pixel:"pixel"};
 const centralLanguages = new Map();
 const marketingReports = ["ads", "merchant", "meta", ...socialIds, ...(!all?["meta_catalog","meta_pixel"]:[])];
 const liveIds = new Set(["woo", "oauth", "gsc", "ga4", "gtm", "database", "exa", ...marketingReports]);
 const statusLabels = {
  loading: loc("Status ophalen…", "Loading status…", "Status wird geladen…"),
  success: loc("API-controle geslaagd", "API check passed", "API-Prüfung erfolgreich"),
  required: loc("Actie vereist", "Action required", "Handlung erforderlich"),
  error: loc("Verbindingsfout", "Connection error", "Verbindungsfehler"),
  disconnected: loc("Niet gekoppeld", "Not connected", "Nicht verbunden")
 };
 const configLabel = loc("Configureren", "Configure", "Konfigurieren");
 const headings = reportView ? [[reportPage, reportPage==="Meta & Social Media" ? ["meta", ...socialIds, ...(!all?["meta_catalog","meta_pixel"]:[])] : ["ads","merchant"]]] : [
  [loc("Business", "Business", "Geschäft"), all || finalvit ? ["woo"] : []],
  [loc("Marketing & Analyse", "Marketing & Analytics", "Marketing & Analyse"), ["gsc","ga4","gtm", ...(all ? ["semrush"] : []), ...marketingReports]],
  [loc("Techniek & Infrastructuur", "Technology & Infrastructure", "Technik & Infrastruktur"), all ? ["oauth","github","database","exa"] : finalvit ? ["exa"] : []]
 ];
 function scopeName(id) {
  if (["woo","exa"].includes(id)) return shopName("finalvit");
  return all ? loc("Holomed-breed", "Holomed-wide", "Holomed-weit") : shopName(scope);
 }
 const scopeSwitcher = document.createElement("nav");
 scopeSwitcher.className = "connection-scopes";
 scopeSwitcher.setAttribute("aria-label", loc("Bereik van koppelingen", "Connection scope", "Verbindungsbereich"));
 for (const id of ["all", ...salesChannels.map(c => c.id)]) {
  const button = document.createElement("button");
  button.type = "button";
  button.textContent = id === "all" ? loc("Holomed-breed", "Holomed-wide", "Holomed-weit") : workspaceLabel(id);
  button.setAttribute("aria-pressed", String(id === scope));
  button.onclick = () => {
   if (id === scope) return;
   chooseScope(reportView ? "marketing" : "connections", id);
   document.querySelector('.connection-scopes [aria-pressed="true"]')?.focus();
  };
  scopeSwitcher.append(button);
 }
 root.append(scopeSwitcher);
 const summary = reportView ? null : document.createElement("section");
 const summaryButtons = new Map();
 let summaryFilter = null;
 let summaryNote, summaryReset;
 const summaryGroups = [
  ["success", loc("Operationeel","Operational","Betriebsbereit")],
  ["required", loc("Actie vereist","Action required","Handlung erforderlich")],
  ["disconnected", loc("Niet gekoppeld","Not connected","Nicht verbunden")]
 ];
 if (summary) {
  summary.className = "connection-summary";
  summary.setAttribute("aria-label",loc("Statusoverzicht koppelingen","Connection status overview","Verbindungsstatus im Überblick"));
  const grid = document.createElement("div");
  grid.className = "connection-summary-grid";
  for (const [group,label] of summaryGroups) {
   const button = document.createElement("button");
   button.type = "button";
   button.className = "connection-summary-tile";
   button.dataset.summaryStatus = group;
   button.setAttribute("aria-pressed","false");
   const caption = document.createElement("span");
   caption.className = "connection-summary-label";
   caption.textContent = label;
   const count = document.createElement("strong");
   count.className = "connection-summary-count";
   count.textContent = "—";
   button.append(caption,count);
   button.onclick = () => {
    summaryFilter = summaryFilter === group ? null : group;
    refreshSummary();
   };
   summaryButtons.set(group,{button,count});
   grid.append(button);
  }
  summaryNote = document.createElement("p");
  summaryNote.className = "connection-summary-note";
  summaryNote.setAttribute("role","status");
  summaryNote.hidden = true;
  summaryReset = document.createElement("button");
  summaryReset.type = "button";
  summaryReset.className = "connection-summary-reset";
  summaryReset.textContent = loc("Alle koppelingen tonen","Show all connections","Alle Verbindungen anzeigen");
  summaryReset.hidden = true;
  summaryReset.onclick = () => {
   const previous = summaryFilter;
   summaryFilter = null;
   refreshSummary();
   summaryButtons.get(previous)?.button.focus();
  };
  summary.append(grid,summaryNote,summaryReset);
  root.append(summary);
 }
 function refreshSummary() {
  if (!summary) return;
  const counts = {success:0,required:0,disconnected:0};
  let loading = 0;
  let shown = 0;
  for (const card of cards.values()) {
   const state = card.querySelector(".connection-badge")?.dataset.state || "loading";
   const group = state === "error" ? "required" : state;
   if (Object.hasOwn(counts,group)) counts[group]++;
   else loading++;
   const visible = !summaryFilter || group === summaryFilter;
   card.hidden = !visible;
   if (visible) shown++;
  }
  for (const [group,{button,count}] of summaryButtons) {
   count.textContent = String(counts[group]);
   button.setAttribute("aria-pressed",String(summaryFilter===group));
  }
  root.querySelectorAll(".connection-category").forEach(section => {
   section.hidden = !section.querySelector(".connection-card:not([hidden])");
  });
  const messages = [];
  if (loading) messages.push(loc("Status ophalen: ","Loading status: ","Status wird geladen: ")+loading);
  if (summaryFilter && !shown && !loading) messages.push(loc("Geen koppelingen met deze status.","No connections with this status.","Keine Verbindungen mit diesem Status."));
  summaryNote.textContent = messages.join(" · ");
  summaryNote.hidden = !messages.length;
  summaryReset.hidden = !summaryFilter;
 }
 const analysisDownload = document.createElement("a");
 analysisDownload.className = "connection-download";
 analysisDownload.hidden = true;
 analysisDownload.textContent = loc("Analysebestand downloaden (JSON)","Download analysis data (JSON)","Analysedaten herunterladen (JSON)");
 analysisDownload.href = "connections.php?scope="+encodeURIComponent(scope)+"&format=marketing-export";
 const toolbar = document.createElement("div");
 toolbar.className = "connection-toolbar";
 const bulkButton = document.createElement("button");
 bulkButton.type = "button";
 bulkButton.className = "connection-bulk";
 bulkButton.disabled = true;
 bulkButton.textContent = loc("Alle verbindingen testen","Test all connections","Alle Verbindungen testen");
 bulkButton.onclick = () => testAll();
 const bulkProgress = document.createElement("p");
 bulkProgress.className = "connection-bulk-feedback";
 bulkProgress.setAttribute("role","status");
 bulkProgress.hidden = true;
 const quotaNote = document.createElement("p");
 quotaNote.className = "connection-quota-note";
 quotaNote.hidden = true;
 quotaNote.textContent = loc("De Exa-test gebruikt één zoekopdracht uit het maandbudget.","The Exa test uses one search from the monthly allowance.","Der Exa-Test verbraucht eine Suche aus dem Monatskontingent.");
 if (!reportView && admin) toolbar.append(bulkButton, quotaNote, bulkProgress);
 if (!all && admin) {
  const centralLink = document.createElement("a");
  centralLink.className = "connection-download";
  centralLink.href = "meta-central-connect.php?channel="+encodeURIComponent(scope);
  centralLink.textContent = loc("Meta Central configureren","Configure Meta Central","Meta Central konfigurieren");
  toolbar.append(centralLink);
 }
 if (!reportView && admin) {
  const dailyLink=document.createElement("a");
  dailyLink.className="connection-download";
  dailyLink.href="./?settings=daily&scope="+encodeURIComponent(scope);dailyLink.onclick=e=>{if(e.metaKey||e.ctrlKey||e.shiftKey||e.altKey)return;e.preventDefault();setWorkspaceScope(scope,false);selectPage("Dagelijkse data",true)};
  dailyLink.textContent=loc("Dagelijkse data & logboek","Daily data & log","Tägliche Daten & Protokoll");
  toolbar.append(dailyLink);
  const trackingLink=document.createElement("a");trackingLink.className="connection-download";trackingLink.href="./?settings=tracking&scope="+encodeURIComponent(scope);trackingLink.onclick=e=>{if(e.metaKey||e.ctrlKey||e.shiftKey||e.altKey)return;e.preventDefault();setWorkspaceScope(scope,false);selectPage("Tracking & Analytics",true)};trackingLink.textContent=loc("Tracking & Analytics","Tracking & Analytics","Tracking & Analyse");toolbar.append(trackingLink);
 }
 if (!all) toolbar.append(analysisDownload);
 root.append(toolbar);
 let expanded = null;

 for (const [heading, ids] of headings) {
  if (!ids.length) continue;
  const section = document.createElement("section");
  section.className = "connection-category";
  const list = document.createElement("div");
  list.className = "connection-grid";
  section.innerHTML = "<h2>"+esc(heading)+"</h2>";
  section.append(list);
  for (const id of ids) {
   const [name, logo, description, steps] = connectionServices[id];
   const card = document.createElement("article");
   card.className = "connection-card";
   card.dataset.integration = id;
   const logoHTML = '<span class="connection-logo"><img src="assets/connections/'+logo+'" alt="" width="24" height="24"></span>';
   const nameTag = reportView ? "h3" : "strong";
   const identity = logoHTML+'<span><'+nameTag+' class="connection-name" id="connection-name-'+id+'">'+esc(name)+'</'+nameTag+'><span class="connection-scope">'+esc(scopeName(id))+'</span></span>';
   card.setAttribute("aria-labelledby","connection-name-"+id);
   const status = '<div class="connection-state" role="status"></div>';
   const actions = '<div class="connection-actions"></div>';
   const descriptionHTML = '<p class="connection-description">'+esc(description)+'</p>';
   const detail = '<div class="connection-metadata"></div>'+actions+
    (marketingReports.includes(id)?'<div class="connection-marketing-report"></div>':"")+
    '<details class="connection-guide"><summary>'+esc(loc("Handleiding", "Setup guide", "Anleitung"))+'</summary><ol>'+steps.map(step=>"<li>"+esc(step)+"</li>").join("")+'</ol></details>';
   const feedback = '<p class="connection-feedback" role="status" hidden></p>';
   if (reportView) {
    card.innerHTML = '<header class="connection-card-header">'+identity+'</header>'+descriptionHTML+status+feedback+detail;
   } else {
    card.innerHTML = '<div class="connection-row"><h3><button type="button" class="connection-toggle" aria-expanded="false" aria-controls="connection-details-'+id+'">'+
     '<span class="connection-chevron" aria-hidden="true"></span>'+identity+'</button></h3>'+status+
     '<div class="connection-quick-actions"></div></div>'+feedback+
     '<div class="connection-expanded" id="connection-details-'+id+'" hidden>'+descriptionHTML+detail+'</div>';
    const toggle = card.querySelector(".connection-toggle");
    const panel = card.querySelector(".connection-expanded");
    toggle.onclick = () => {
     if (expanded?.toggle === toggle) {
      panel.hidden = true;
      toggle.setAttribute("aria-expanded","false");
      expanded = null;
      return;
     }
     if (expanded) {
      expanded.panel.hidden = true;
      expanded.toggle.setAttribute("aria-expanded","false");
     }
     panel.hidden = false;
     toggle.setAttribute("aria-expanded","true");
     expanded = {toggle,panel};
    };
   }
   cards.set(id, card);
   list.append(card);
  }
  root.append(section);
 }
 const legacySources = snapshot?.sources;
 if (!reportView && (all || finalvit) && Array.isArray(legacySources) && legacySources.length) {
  const historic = document.createElement("details");
  historic.className = "panel connection-history";
  historic.innerHTML = '<summary>'+esc(loc("Historische bronstatussen · FinalVit", "Historical source statuses · FinalVit", "Historische Quellenstatus · FinalVit"))+'</summary>'+renderBody("sources");
  historic.querySelector("[data-gsc-open]")?.addEventListener("click", () => openFinalVit("Europese Google-posities"));
  root.append(historic);
 }
 $("grid").replaceChildren(root);

 function action(container, label, work, href) {
  const el = document.createElement(href ? "a" : "button");
  el.className = "connection-action";
  el.textContent = label;
  if (href) el.href = href;
  else {
   el.type = "button";
   el.onclick = work;
  }
  container.append(el);
  return el;
 }

 function isTestable(id) {
  return admin && (data[id]?.can_test || (id==="database" && Object.hasOwn(data,id)));
 }

 function syncControls() {
  const waiting = [...cards.keys()].some(id=>liveIds.has(id) && !Object.hasOwn(data,id));
  bulkButton.disabled = pending || waiting || ![...cards.keys()].some(isTestable);
  quotaNote.hidden = reportView || !isTestable("exa");
  root.querySelectorAll("button[data-operation]").forEach(button=>{button.disabled=pending;});
  refreshSummary();
 }

 function drawCentralAccounts(container,id,item) {
  container.replaceChildren();
  const accounts = Array.isArray(item.accounts)?item.accounts:[];
  if (!accounts.length) return;
  const social = socialIds.includes(id);
  const langNames = {all:loc("Alle talen","All languages","Alle Sprachen"),nl:"NL",en:"EN",de:"DE",other:loc("Overige","Other","Sonstige")};
  const languages = [...new Set(accounts.map(account=>account.language))];
  const choices = ["all",...languages.filter(value=>value!=="all")];
  const active = choices.includes(centralLanguages.get(id))?centralLanguages.get(id):"all";
  if (social && choices.length>1) {
   const filter = document.createElement("select");
   filter.setAttribute("aria-label",loc("Filter op taal","Filter by language","Nach Sprache filtern"));
   for (const language of choices) {
    const option=document.createElement("option");
    option.value=language;
    option.textContent=langNames[language]||language;
    filter.append(option);
   }
   filter.value=active;
   filter.onchange=()=>{centralLanguages.set(id,filter.value);drawCentralAccounts(container,id,item);container.querySelector("select")?.focus();};
   container.append(filter);
  }
  const visible = accounts.filter(account=>active==="all"||account.language===active);
  const reports = visible.map(account=>account.report);
  if (social && visible.length>1 && visible.every(account=>account.state==="success") && reports.every(report=>report && report.start===reports[0].start && report.end===reports[0].end && report.time_zone===reports[0].time_zone)) {
   const totals = [["views",loc("Weergaven (som)","Views (sum)","Aufrufe (Summe)")],["interactions",loc("Interacties (som)","Interactions (sum)","Interaktionen (Summe)")]];
   const box=document.createElement("div");
   box.className="connection-detail";
   const parts=totals.filter(([key])=>reports.every(report=>Number.isFinite(report[key]))).map(([key,label])=>label+": "+num(reports.reduce((sum,report)=>sum+report[key],0)));
   box.textContent=[...parts,loc("Bereik blijft per account: geen unieke totaaltelling.","Reach remains per account: no unique total.","Reichweite je Konto: keine eindeutige Gesamtsumme.")].join(" · ");
   container.append(box);
  }
  for(const account of visible) {
   const section=document.createElement("section");
   section.className="connection-central-account";
   const heading=document.createElement("strong");
   heading.textContent=account.name+" · "+(langNames[account.language]||account.language)+" · "+(statusLabels[account.state]||statusLabels.error);
   section.append(heading);
   const detail=document.createElement("p");
   detail.className="connection-detail";
   detail.textContent=[account.id,account.message,account.last_success_at?loc("Laatste controle","Last successful check","Letzte erfolgreiche Prüfung")+": "+orderDate(account.last_success_at):""].filter(Boolean).join(" · ");
   section.append(detail);
   if (account.report) {
    const report=document.createElement("div");
    if (social) report.innerHTML=socialReportHTML(account.report,account.state);
    else {
     const fields=id==="meta_catalog"?[["product_count",loc("Producten","Products","Produkte")],["feed_count",loc("Feeds","Feeds","Feeds")]]:[["last_fired_at",loc("Laatste ontvangen signaal","Last received signal","Letztes Signal")]];
     report.innerHTML='<p class="connection-detail">'+esc(loc("Gesynchroniseerd","Synced","Synchronisiert")+" · "+orderDate(account.report.synced_at))+'</p><dl class="connection-ads-metrics">'+fields.map(([key,label])=>'<div><dt>'+esc(label)+'</dt><dd>'+esc(account.report[key] == null?"—":key==="last_fired_at"?orderDate(account.report[key]):num(account.report[key]))+'</dd></div>').join("")+'</dl>';
    }
    section.append(report);
   }
   container.append(section);
  }
 }
 function draw(id) {
  const card = cards.get(id);
  if (!card) return;
  const known = data[id] || {state: liveIds.has(id) ? "loading" : "disconnected"};
  const item = testErrors.has(id) ? {...known,state:"error",message:testErrors.get(id)} : known;
  const state = Object.hasOwn(statusLabels, item.state) ? item.state : "error";
  const status = card.querySelector(".connection-state");
  const displayMessage = item.message || (item.can_test && state === "required" && !item.checked_at ?
   loc("Nog niet gecontroleerd. Kies Verbinding testen.","Awaiting its first check. Choose Test connection.","Noch ungeprüft. Wähle Verbindung testen.") : "");
  const extra = [
   item.legacy ? loc("Bestaand serviceaccount", "Existing service account", "Vorhandenes Dienstkonto") : "",
   item.property || "",
   Number.isInteger(item.count) ? item.count+" "+loc("beschikbaar", "available", "verfügbar")+(item.partial ? " · "+loc("deellijst", "partial list", "Teilliste") : "") : "",
   displayMessage
  ].filter(Boolean);
  status.innerHTML = '<span class="connection-badge" data-state="'+state+'">'+esc(id==="database"&&state==="success"?loc("Databasecontrole geslaagd","Database check passed","Datenbankprüfung erfolgreich"):statusLabels[state])+'</span>';
  card.querySelector(".connection-metadata").innerHTML =
   '<dl class="connection-times"><dt>'+esc(loc("Laatste succesvolle verbinding","Last successful connection","Letzte erfolgreiche Verbindung"))+'</dt><dd>'+esc(orderDate(item.last_success_at))+'</dd>'+
   (item.checked_at && item.checked_at !== item.last_success_at ? '<dt>'+esc(loc("Laatste controle", "Last check", "Letzte Prüfung"))+'</dt><dd>'+esc(orderDate(item.checked_at))+'</dd>' : '')+'</dl>'+
   (extra.length ? '<p class="connection-detail">'+esc(extra.join(" · "))+'</p>' : '');
  if (id === "ads" || id === "meta") card.querySelector(".connection-marketing-report").innerHTML=adReportHTML(item.report,state,id==="meta");
  if (item.central && Object.hasOwn(centralTypes,id)) drawCentralAccounts(card.querySelector(".connection-marketing-report"),id,item);
  else if (socialIds.includes(id)) card.querySelector(".connection-marketing-report").innerHTML=socialReportHTML(item.report,state);
  if (id === "merchant") card.querySelector(".connection-marketing-report").innerHTML=merchantReportHTML(item.report,state);
  const legacyGuide = card.querySelector("[data-legacy-guide]");
  if (item.legacy && !legacyGuide) {
   card.querySelector("ol").insertAdjacentHTML("beforeend", '<li data-legacy-guide>Bij gebruik van het bestaande FinalVit-serviceaccount: geef het serviceaccount toegang tot de FinalVit-property en laat de hostingbeheerder <code>google-search-console.json</code> in de privémap controleren.</li>');
  } else if (!item.legacy) legacyGuide?.remove();
  const actions = card.querySelector(".connection-actions");
  actions.replaceChildren();
  const quickActions = card.querySelector(".connection-quick-actions") || actions;
  if (quickActions !== actions) quickActions.replaceChildren();
  if (isTestable(id)) {
   action(quickActions, loc("Verbinding testen","Test connection","Verbindung testen"), event => run(id, event.currentTarget, "test")).dataset.operation = "test";
  }
  if (admin) {
   if (id === "woo") action(actions, configLabel, null, "woo-connect.php");
   if (["oauth","gsc","ga4","gtm"].includes(id)) action(actions, configLabel, null, "google-connect.php"+(id==="oauth" ? "" : all ? "#google-service-"+id : "?channel="+encodeURIComponent(scope)+"#google-channel-"+encodeURIComponent(scope)));
   if (id === "ads") action(actions, configLabel, null, all ? "google-connect.php#google-ads" : "google-connect.php?channel="+encodeURIComponent(scope)+"#ads-channel-"+encodeURIComponent(scope));
   if (id === "merchant") action(actions, configLabel, null, all ? "google-connect.php#google-merchant" : "google-connect.php?channel="+encodeURIComponent(scope)+"#merchant-channel-"+encodeURIComponent(scope));
   if (id === "meta" && !all) {
    action(actions, configLabel, null, item.central?"meta-central-connect.php?channel="+encodeURIComponent(scope)+"#meta-ads":"meta-connect.php?channel="+encodeURIComponent(scope));
    if (!item.central) action(actions, loc("Meta Central","Meta Central","Meta Central"), null, "meta-central-connect.php?channel="+encodeURIComponent(scope)+"#meta-ads");
   }
   if (Object.hasOwn(centralTypes,id) && !all) {
    action(actions, configLabel, null, "meta-central-connect.php?channel="+encodeURIComponent(scope)+"#meta-"+centralTypes[id]);
    if (socialIds.includes(id) && !item.central) action(actions, loc("Oude configuratie","Legacy configuration","Bisherige Konfiguration"), null, "meta-social-connect.php?channel="+encodeURIComponent(scope)+"&source="+id);
   }
   if (id === "exa") action(actions, configLabel, null, "./?settings=exa");
   if (id === "database") action(actions, loc("Database & archief","Database & archive","Datenbank & Archiv"), null, "./?settings=archive");
  }
  if (item.can_sync && (!marketingReports.includes(id) || admin)) {
   action(actions, loc("Synchroniseren","Synchronize","Synchronisieren"), event => run(id, event.currentTarget, "sync")).dataset.operation = "sync";
   if (id === "woo") action(actions, navText("Bestellingen"), null, "./?report=orders");
   if (id === "gsc") action(actions, navText("Europese Google-posities"), null, "./?report=gsc");
  }
 }

 async function request(url, init = {}) {
  const response = await portalFetch(url, {cache:"no-store", credentials:"same-origin", ...init});
  const payload = await response.json().catch(() => ({}));
  if (!response.ok) throw Error(payload.error || loc("Verzoek mislukt.", "Request failed.", "Anfrage fehlgeschlagen."));
  return payload;
 }
 const statusUrl = "connections.php?scope="+encodeURIComponent(scope);
 const post = (body, header, token) => ({
  method:"POST", headers:{"Content-Type":"application/json",[header]:token}, body:JSON.stringify(body)
 });
 function useStatuses(statuses) {
  if (!statuses || typeof statuses !== "object" || Object.values(statuses).some(item=>!item || !Object.hasOwn(statusLabels,item.state))) throw Error("Status ontbreekt.");
  Object.assign(data, statuses);
  analysisDownload.hidden = all || !marketingReports.some(id=>data[id]?.report || data[id]?.accounts?.some(account=>account.report));
  for (const id of Object.keys(statuses)) draw(id);
  syncControls();
 }
 async function centralOperation(id,operation) {
  const accounts = data[id]?.accounts || [];
  if (!accounts.length) return false;
  let ok = true;
  for (const account of accounts) {
   if (!root.isConnected || !portalAuthorized) return false;
   const payload = await request(statusUrl,{...post({id,operation,asset:account.id},"X-Holomed-Request","connections-v1"),signal:AbortSignal.timeout(105000)});
   if (!root.isConnected) return false;
   if (!payload.connections?.[id]) throw Error("Status ontbreekt.");
   testErrors.delete(id);
   useStatuses(payload.connections);
   if (!payload.synced) ok=false;
  }
  return ok;
 }
 async function testConnection(id) {
  try {
   if (data[id]?.central) return await centralOperation(id,"test");
   let statuses;
   const signal = AbortSignal.timeout(105000);
   if (id === "exa") {
    const payload = await request("price-scan-queue.php",{...post({action:"test_search"},"X-FinalVit-Request","scan-queue-v1"),signal});
    statuses = {exa:payload.connection};
   } else {
    const input = id === "database" ? undefined : post({id},"X-Holomed-Request","connections-v1");
    statuses = (await request(statusUrl,{...input,signal})).connections;
   }
   if (!root.isConnected) return false;
   if (!statuses?.[id]) throw Error(loc("Status ontbreekt.","Status is missing.","Status fehlt."));
   testErrors.delete(id);
   useStatuses(statuses);
   return statuses[id].state === "success";
  } catch (error) {
   if (root.isConnected && portalAuthorized) {
    testErrors.set(id,error.message || loc("Verbindingstest mislukt.","Connection test failed.","Verbindungstest fehlgeschlagen."));
    draw(id);
    syncControls();
   }
   return false;
  }
 }

 async function testAll() {
  const ids = [...cards.keys()].filter(isTestable);
  if (pending || bulkButton.disabled || !ids.length) return;
  pending = true;
  syncControls();
  bulkProgress.hidden = false;
  let skipped = cards.size - ids.length;
  let passed = 0;
  let failed = 0;
  for (const [index,id] of ids.entries()) {
   if (!isTestable(id)) {skipped++;continue;}
   bulkProgress.textContent = loc("Verbinding testen","Testing connection","Verbindung wird geprüft")+" · "+connectionServices[id][0]+" ("+(index+1)+"/"+ids.length+")";
   const ok = await testConnection(id);
   if (!root.isConnected || !portalAuthorized) break;
   if (ok) passed++;
   else failed++;
  }
  pending = false;
  syncControls();
  if (!root.isConnected || !portalAuthorized) return;
  bulkProgress.textContent = loc(
   passed+" geslaagd · "+failed+" met actie of fout · "+skipped+" overgeslagen",
   passed+" passed · "+failed+" need attention or failed · "+skipped+" skipped",
   passed+" erfolgreich · "+failed+" mit Handlungsbedarf oder Fehler · "+skipped+" übersprungen"
  );
  if (document.activeElement===document.body) bulkButton.focus();
 }

 async function run(id, button, operation) {
  if (pending) return;
  pending = true;
  syncControls();
  const feedback = cards.get(id).querySelector(".connection-feedback");
  feedback.hidden = false;
  feedback.textContent = operation === "test" ? loc("Verbinding testen…","Testing connection…","Verbindung wird geprüft…") : loc("Synchroniseren…","Synchronizing…","Synchronisierung läuft…");
  try {
   if (operation === "test") {
    const ok = await testConnection(id);
    if (!root.isConnected || !portalAuthorized) return;
    feedback.textContent = ok ? loc("Verbinding gecontroleerd.","Connection verified.","Verbindung geprüft.") :
     testErrors.get(id) || data[id]?.message || statusLabels[data[id]?.state] || statusLabels.error;
   } else if (marketingReports.includes(id) && operation === "sync" && data[id]?.central) {
    const ok = await centralOperation(id,"sync");
    if (!root.isConnected) return;
    feedback.textContent = ok ? connectionServices[id][0]+loc("-rapport bijgewerkt."," report updated.","-Bericht aktualisiert.") : loc("Niet alle accounts konden worden gesynchroniseerd.","Some accounts could not be synchronized.","Nicht alle Konten konnten synchronisiert werden.");
   } else if (marketingReports.includes(id) && operation === "sync") {
    const payload = await request(statusUrl, post({id,operation},"X-Holomed-Request","connections-v1"));
    if (!root.isConnected) return;
    if (!payload.connections?.[id]) throw Error("Status ontbreekt.");
    testErrors.delete(id);
    useStatuses(payload.connections);
    const successMessage = connectionServices[id][0]+loc("-rapport bijgewerkt."," report updated.","-Bericht aktualisiert.");
    feedback.textContent = payload.synced ? successMessage : data[id].message || statusLabels[data[id].state];
   } else if (id === "woo") {
    for (let step = 0; step < 201 && root.isConnected; step++) {
     const response = await requestOrders({action:"history",channel:"finalvit",force:step===0});
     const history = response.history;
     if (!history) throw Error(loc("Klantgeschiedenis niet beschikbaar.","Order history unavailable.","Bestellhistorie nicht verfügbar."));
     if (!history.building && history.complete && history.fresh) {
      feedback.textContent = loc("Bestelgeschiedenis bijgewerkt.","Order history updated.","Bestellhistorie aktualisiert.");
      return;
     }
     if (!history.building) break;
     feedback.textContent = loc("Bestellingen verwerkt","Orders processed","Verarbeitete Bestellungen")+" · "+num(history.processed);
    }
    feedback.textContent = loc("Synchronisatie kan worden hervat.","Synchronization can be resumed.","Synchronisierung kann fortgesetzt werden.");
   } else {
    const payload = await request("gsc.php",post({action:"refresh",days:28},"X-FinalVit-Request","gsc-v1"));
    if (!payload.report?.fetched_at) throw Error("Google-rapport ontbreekt.");
    gscAttempted = false;
    feedback.textContent = loc("Google-rapport over 28 dagen bijgewerkt.","28-day Google report updated.","Google-Bericht für 28 Tage aktualisiert.");
   }
  } catch (error) {
   feedback.textContent = error.message || loc("Actie mislukt.","Action failed.","Aktion fehlgeschlagen.");
  } finally {
   pending = false;
   syncControls();
   if (root.isConnected && (document.activeElement===document.body || document.activeElement===button)) {
    const card = cards.get(id);
    (card.querySelector('[data-operation="'+operation+'"]') || card.querySelector(".connection-toggle, .connection-action"))?.focus();
   }
  }
 }
 for (const id of cards.keys()) draw(id);
 syncControls();
 function unavailable(ids) {
  if (!root.isConnected) return;
  for (const id of ids) {
   data[id] = {state:"error",message:loc("Status tijdelijk niet beschikbaar.","Status temporarily unavailable.","Status vorübergehend niet verfügbar.")};
   draw(id);
  }
  syncControls();
 }
 request(statusUrl).then(payload => {
  if (!root.isConnected) return;
  const ids = [...cards.keys()].filter(id=>id!=="exa"&&liveIds.has(id));
  if (ids.some(id=>!payload.connections?.[id])) throw Error("Status ontbreekt.");
  useStatuses(payload.connections);
 }).catch(() => unavailable([...cards.keys()].filter(id=>id!=="exa"&&liveIds.has(id))));
 if (cards.has("exa")) request("price-scan-queue.php?view=connection").then(payload => {
  if (root.isConnected) useStatuses({exa:payload.connection});
 }).catch(() => unavailable(["exa"]));
}
