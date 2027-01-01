'use strict';
(()=>{
 const entries=[
  ['hero','Openingsbanner','Uitlichten','Groot beeld met kop en knop','h'],
  ['split','Beeld met tekst','Indeling','Beeld links of rechts','s'],
  ['cards','Kaarten','Indeling','Tot vier onderwerpen met links','ccc'],
  ['columns','Twee kolommen','Indeling','Twee teksten naast elkaar','tt'],
  ['heading','Tussenkop','Tekst','Een nieuwe sectie','k'],
  ['text','Tekst','Tekst','Koppen, alinea’s, links en lijsten','t'],
  ['table','Tabel','Indeling','Rijen, kolommen en een koprij','r'],
  ['quote','Citaat','Tekst','Een uitspraak uitlichten','q'],
  ['note','Informatiekader','Uitlichten','Een tip of mededeling','n'],
  ['banner','Oproep met knop','Uitlichten','Bezoekers doorsturen','b'],
  ['button','Knop','Uitlichten','Link naar een winkelpagina','a'],
  ['image','Afbeelding','Beeld','Eén beeld met bijschrift','i'],
  ['gallery','Fotogalerij','Beeld','Serie van maximaal acht beelden','iii'],
  ['profile','Profiel','Beeld','Portret met introductie','p'],
  ['faq','Veelgestelde vragen','Tekst','Uitklapbare antwoorden','f'],
  ['product','Product','Winkel','Eén artikel uit Holomed','u'],
  ['products','Productrij','Winkel','Artikelen naast elkaar','uuu'],
  ['webwinkelkeur','WebwinkelKeur','Winkel','Winkelscore en beoordelingen','ww'],
  ['divider','Scheidingslijn','Indeling','Lijn met instelbare ruimte','d']
 ];
 const names=Object.fromEntries(entries.map(([k,t])=>[k,t]));
 names.title='Paginatitel';
 names.native='Winkelfunctie';
 const glyphs={
   hero:'M2 4H22V20H2zM13 4V20M5 9H10M5 13H8M13 15L17 11L22 16',split:'M3 5H11V19H3zM14 7H22M14 12H21M14 17H20',
   cards:'M2 6H7V18H2zM10 6H15V18H10zM18 6H23V18H18z',columns:'M3 5H10V19H3zM14 5H21V19H14z',
   heading:'M5 4V20M19 4V20M5 12H19',note:'M3 4H21V20H3zM12 11V16M12 8V8.1',banner:'M2 6H22V18H2zM5 10H11M5 14H9M16 12H19',
   gallery:'M2 3H12V13H2zM15 3H22V13H15zM2 16H12V21H2zM15 16H22V21H15z',faq:'M3 6H14M3 12H14M3 18H14M18 5L20 7L22 5M18 11L20 13L22 11M18 17L20 19L22 17',divider:'M3 12H21M10 6L12 4L14 6M10 18L12 20L14 18',
   title:'M3 5V19M12 5V19M3 12H12M16 11L19 9V19M16 19H22',
   native:'M4 11V21H20V11M2 8L5 3H19L22 8Q22 14 17 10Q12 14 7 10Q2 14 2 8M9 21V15H15V21',
   webwinkelkeur:'M12 2L15 9L22 10L17 15L18 22L12 18L6 22L7 15L2 10L9 9Z',
   table:'M3 4H21V20H3zM3 9H21M3 14.5H21M9 9V20M15 9V20',
   products:'M2 5H10V19H2zM14 5H22V19H14zM4 13H8M16 13H20'
 };
 const line='<i></i><i></i><i></i>', copy='<strong></strong>'+line,action='<em></em>',img='<span></span>';
 const shapes={t:copy,r:'<strong></strong>'+line,k:'<strong></strong>',q:'<b>“</b>'+line,n:copy,a:action,d:'<i></i>',i:img,
  h:'<div><strong></strong><i></i>'+action+'</div>'+img,s:img+'<div>'+copy+'</div>',b:'<div>'+copy+'</div>'+action,
  c:img+'<strong></strong><i></i>',p:img+'<div>'+copy+'</div>',f:'<i>+</i><i>+</i><i>+</i>',u:img+action,
  w:'<svg width="14" height="14" viewBox="0 0 24 24"><path d="'+glyphs.webwinkelkeur+'"/></svg>'+line};
 const tile=seq=>'<div class="tile55" aria-hidden="true">'+[...seq].map(k=>'<div class="sample55 sample-'+k+'">'+shapes[k]+'</div>').join('')+'</div>';
 function open(dialog,modal){
   modal('Blok toevoegen','<div class="filterBlocks"><input id="blockSearch" type="search" aria-label="Blokken zoeken" placeholder="Zoek een blok"><div class="tabs55">'+['Alles','Uitlichten','Tekst','Beeld','Indeling','Winkel'].map(c=>'<button data-family="'+c+'" aria-pressed="'+(c==='Alles')+'">'+c+'</button>').join('')+'</div></div><div class="types55"></div>',true);
   dialog.classList.add('picker55');
   let family='Alles';
   const q=dialog.querySelector('#blockSearch'),host=dialog.querySelector('.types55');
   function draw(){
    const term=q.value.trim().toLowerCase();
    host.innerHTML=entries.filter(a=>(family==='Alles'||family===a[2])&&
      (a.slice(0,4).join(' ').toLowerCase()+(a[0]==='webwinkelkeur'?' reviews klantbeoordelingen valuedshops':'')).includes(term)
    ).map(([k,t,c,d,seq])=>'<button data-type="'+k+'">'+tile(seq)+'<b>'+t+'</b><small>'+d+'</small></button>').join('')||'<p>Geen passende blokken.</p>';
   }
   for(const btn of dialog.querySelectorAll('[data-family]'))btn.onclick=()=>{family=btn.dataset.family;for(const b of dialog.querySelectorAll('[data-family]'))b.setAttribute('aria-pressed',b===btn);draw()};
   q.oninput=draw;draw();dialog.scrollTop=0
 }
 window.HoloPalette={names,glyphs,open};
})();
