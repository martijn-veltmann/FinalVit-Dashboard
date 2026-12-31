'use strict';
(() => {
  const kinds = {editorial: 'Redactioneel', team: 'Team', product: 'Producten', upload: 'Eigen uploads'};
  const esc = s => String(s ?? '').replace(/[<>"'&]/g, c => ({'<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;','&':'&amp;'}[c]));
  const search = s => s.normalize('NFD').replace(/\p{M}/gu,'').toLowerCase();
  const kb = bytes => Math.max(1, Math.round(bytes / 1024)).toLocaleString('nl-NL') + ' kB';
  const language = {nl: 'Nederlands', en: 'Engels'};
  function open({images, lang='nl', pick=false, onPick, onChange, asset}) {
    if (document.querySelector('dialog.hm55')) return;
    const dialog = document.createElement('dialog');
    dialog.className = 'hm55';
    dialog.setAttribute('aria-labelledby', 'hm55-title');
    dialog.innerHTML =
      '<header><div><h2 id="hm55-title">Mediabibliotheek</h2><small>FinalVit · '+(pick ? 'Kies voor ' + language[lang] : 'Beheer namen en alternatieve teksten')+'</small></div>' +
      '<button type="button" class="hm55-upload">+ Uploaden</button><button type="button" class="hm55-close" aria-label="Bibliotheek sluiten">×</button></header>' +
      '<div class="hm55-work"><div class="hm55-browse"><div class="hm55-filters">' +
      '<input type="search" aria-label="Afbeeldingen zoeken" placeholder="Zoek op naam, alt-tekst of SKU" autocomplete="off">' +
      '<select aria-label="Soort afbeelding"><option value="">Alle beelden</option>' +
      Object.entries(kinds).map(([k,v])=>'<option value="'+k+'">'+v+'</option>').join('') +
      '</select></div><small class="hm55-count" aria-live="polite"></small>' +
      '<div class="hm55-grid" role="group" aria-label="Afbeeldingen"></div></div>' +
      '<section class="hm55-pane" aria-label="Afbeeldingsgegevens"></section></div>' +
      '<div class="hm55-status" role="status" aria-live="polite"></div>';
    const $ = sel => dialog.querySelector(sel);
    const filters = $('.hm55-filters');
    const q = $('input[type=search]'), kind = $('select');
    const grid = $('.hm55-grid'), pane = $('.hm55-pane'), status = $('.hm55-status');
    let version = null, current = null, uploading = false, busy = false, dirty = false;
    const mobile = () => matchMedia('(max-width:740px)').matches;
    const notify = (text='', bad=false) => {status.textContent = text; status.classList.toggle('hm55-error',bad)};
    const allow = () => !busy && (!dirty || window.confirm('De invoer bij dit beeld is nog niet bewaard. Wil je deze invoer verlaten?'));
    function close() { if (allow()) dialog.close() }
    function back() {
      if (!allow()) return;
      dirty = false;
      notify();
      dialog.classList.remove('hm55-detail');
      if (uploading || !current) {
        uploading = false;
        current = null;
        list();
      } else {
        const id = current;
        display(id, false);
        grid.querySelector('[aria-pressed=true]')?.focus();
      }
    }
    function display(id, detail=true) {
      current = id;
      uploading = !id;
      dirty = false;
      const item = id ? images[id] : {};
      if (detail) dialog.classList.add('hm55-detail');
      for (const tile of grid.children) if (tile.dataset.media) tile.setAttribute('aria-pressed',String(tile.dataset.media === id));
      pane.innerHTML =
        '<button type="button" class="hm55-back">← Terug naar beelden</button>' +
        (id ? '<div class="hm55-preview"><img src="'+esc(asset(item.src))+'" alt="'+esc(item.alt[lang])+'"></div>' +
          '<small>'+esc(item.format)+' · '+Number(item.width)+' × '+Number(item.height)+' px · '+kb(item.bytes)+'</small>' +
          (item.sku ? '<small>'+esc(item.sku)+'</small>' : '') :
          '<label>Kies een foto<input required type="file" accept="image/jpeg,image/png,image/webp"></label>' +
          '<small>JPG, PNG of WebP tot 2 MB. Maximaal 4.096 pixels per zijde en 6 megapixels.</small>' +
          '<canvas hidden aria-label="Uploadvoorbeeld"></canvas>') +
        ['nl','en'].map(code => '<fieldset lang="'+code+'"><legend>'+language[code]+'</legend>' +
          '<label>Naam ('+code.toUpperCase()+')<input required maxlength="220" autocomplete="off" name="label-'+code+'" value="'+esc(item.label?.[code])+'"></label>' +
          '<label>Alternatieve tekst ('+code.toUpperCase()+')<textarea required name="alt-'+code+'" maxlength="220" rows="2">'+esc(item.alt?.[code])+'</textarea></label></fieldset>').join('') +
        '<small>'+(id ? 'Bestaande blokken behouden hun eigen alt-tekst.' : 'Na upload kun je het beeld in een blok kiezen. Alleen vrijgegeven blokken verschijnen in de testwinkel.')+'</small>' +
        '<div class="hm55-commands"><button type="button" class="hm55-save">'+(id?'Bewaar gegevens':'Upload bewaren')+'</button>' +
        (id && pick ? '<button type="button" class="hm55-pick">Afbeelding kiezen</button>' : '') +
        (!id ? '<button type="button" class="hm55-stop">Annuleren</button>' : '')+'</div>';
      pane.scrollTop = 0;
      $('.hm55-back').onclick = back;
      if (detail && mobile()) $('.hm55-back').focus();
      $('.hm55-save').onclick = save;
      $('.hm55-save').disabled = !!id;
      if ($('.hm55-pick')) $('.hm55-pick').onclick = () => {
        if (dirty || busy) return;
        dialog.close();
        onPick?.(id);
      };
      if (!id) {
        $('.hm55-stop').onclick = back;
        $('input[type=file]').onchange = preview;
      }
    }
    async function preview() {
      const field = $('input[type=file]'), file = field.files[0], canvas = $('canvas');
      canvas.hidden = true;
      notify();
      if (!file) return;
      if (file.size > 2097152 || !['image/png','image/jpeg','image/webp'].includes(file.type)) {
        field.value = '';
        return notify('Kies een JPG-, PNG- of WebP-bestand tot 2 MB.',true);
      }
      if (!window.createImageBitmap) return;
      let pic;
      try {
        const head = String.fromCharCode(...new Uint8Array(await file.slice(0,12).arrayBuffer()));
        if (!canvas.isConnected || field.files[0] !== file) return;
        if (!head.startsWith('\xff\xd8\xff') && !head.startsWith('\x89PNG\r\n\x1a\n') &&
            !(head.startsWith('RIFF') && head.endsWith('WEBP'))) {
          field.value = '';
          return notify('Dit bestand is geen JPG-, PNG- of WebP-afbeelding.',true);
        }
        pic = await createImageBitmap(file);
        if (!canvas.isConnected || field.files[0] !== file) return;
        if (Math.max(pic.width,pic.height)>4096 || pic.width * pic.height>6000000) {
          field.value = '';
          return notify('Kies maximaal 4.096 pixels per zijde en 6 megapixels.',true);
        }
        const scale = Math.min(1,500 / Math.max(pic.width,pic.height));
        canvas.width = Math.max(1,Math.round(pic.width*scale));
        canvas.height = Math.max(1,Math.round(pic.height*scale));
        canvas.getContext('2d').drawImage(pic,0,0,canvas.width,canvas.height);
        canvas.hidden = false;
      } catch {
        if (field.files[0] === file) {field.value='';notify('Dit beeld is niet leesbaar.',true)}
      } finally {pic?.close()}
    }
    function list(keepSelection=false) {
      const needle = search(q.value.trim());
      const matches = Object.entries(images).filter(([id,img]) =>
        (!kind.value || kind.value === img.kind) && search([id,img.sku,...Object.values(img.label),...Object.values(img.alt)].join(' ')).includes(needle));
      if (keepSelection && current && !matches.some(([id]) => id === current)) {
        q.value = '';
        kind.value = '';
        return list();
      }
      matches.sort((a,b) => (b[1].kind==='upload') - (a[1].kind==='upload'));
      $('.hm55-count').textContent = matches.length+' van '+Object.keys(images).length+' afbeeldingen';
      grid.innerHTML = matches.map(([id,img])=>
        '<button data-media="'+esc(id)+'" type="button" aria-pressed="'+(current===id)+'">' +
        '<img loading="lazy" decoding="async" src="'+esc(asset(img.src))+'" alt="">' +
        '<span>'+esc(img.label[lang])+'</span><small>'+esc(kinds[img.kind])+'</small></button>').join('') ||
        '<p>Geen afbeeldingen gevonden. Wijzig je zoekterm of filter.</p>';
      grid.scrollTop = 0;
      if (dirty || uploading) return;
      if (!matches.length) {
        current=null;
        pane.innerHTML='<p>Kies een andere zoekterm om een afbeelding te bekijken.</p>';
      } else if (!matches.some(([id])=>id===current)) display(matches[0][0],false);
    }
    function lock(value) {
      busy=value;
      dialog.setAttribute('aria-busy',String(value));
      for (const el of dialog.querySelectorAll('button,input,textarea,select')) {
        if (value && !el.disabled) {el.dataset.locked='';el.disabled=true}
        if (!value && 'locked' in el.dataset) {delete el.dataset.locked;el.disabled=false}
      }
    }
    async function request(data) {
      const res = await fetch('media.php',{method:'POST',credentials:'same-origin',cache:'no-store',redirect:'error',
        headers:{'Content-Type':'application/json','X-Holomed-CSRF':document.querySelector('meta[name=csrf]').content},
        body:JSON.stringify(data)});
      const result = await res.json().catch(() => {
        throw new Error(res.status === 413 ? 'Kies een kleiner bestand.' : 'Controleer je sessie en open de bibliotheek opnieuw.');
      });
      if (!res.ok) throw new Error(result.error || 'Laden mislukt.');
      images = result.images;
      version = result.version;
      onChange?.(images);
      return result.id;
    }
    async function save() {
      if (busy || version===null) return;
      for (const field of pane.querySelectorAll('input,textarea')) {
        if (!field.reportValidity()) return;
      }
      const data={op:uploading?'upload':'update',version};
      for (const key of ['label','alt']) data[key]=Object.fromEntries(['nl','en'].map(l=>[l,$('[name='+key+'-'+l+']').value.trim()]));
      if (current) data.id=current;
      lock(true);
      notify('Beeldgegevens bewaren…');
      try {
        if (uploading) {
          const file=$('input[type=file]').files[0];
          if (!file || file.size>2097152) throw new Error('Gebruik een afbeelding tot 2 MB.');
          let upload=file;
          if(file.type==='image/jpeg' && window.createImageBitmap){
            // Preserve a phone photo's orientation when the server strips EXIF.
            const header=new TextDecoder('latin1').decode(await file.slice(0,131072).arrayBuffer());
            if(header.includes('Exif\x00\x00')){
              const bitmap=await createImageBitmap(file,{imageOrientation:'from-image'});
              try{
                if(Math.max(bitmap.width,bitmap.height)>4096 || bitmap.width*bitmap.height>6000000)
                  throw new Error('Kies maximaal 4.096 pixels per zijde en 6 megapixels.');
                const frame=document.createElement('canvas');
                frame.width=bitmap.width;frame.height=bitmap.height;
                frame.getContext('2d').drawImage(bitmap,0,0);
                for(const quality of [.95,.88,.8]){
                  upload=await new Promise(done=>frame.toBlob(done,'image/jpeg',quality));
                  if(upload && upload.size<=2097152)break;
                }
                if(!upload || upload.size>2097152)throw new Error('Kies een kleinere foto.');
              }finally{bitmap.close()}
            }
          }
          data.data=await new Promise((resolve,reject)=>{
            const reader=new FileReader();
            reader.onload=()=>resolve(reader.result.split(',')[1]);
            reader.onerror=()=>reject(new Error('Bestand niet leesbaar.'));
            reader.readAsDataURL(upload);
          });
        }
        const id=await request(data);
        if (uploading) {q.value='';kind.value='upload'}
        display(id);
        list(true);
        grid.querySelector('[aria-pressed=true]')?.scrollIntoView({block:'nearest'});
        notify(pick?'Gegevens bewaard. Kies de afbeelding om deze te gebruiken.':'Gegevens bewaard.');
      } catch(e) {notify(e.message,true)}
      finally {lock(false)}
    }
    dialog.addEventListener('click',e=>e.stopPropagation());
    dialog.addEventListener('keydown',e=>e.stopPropagation());
    dialog.addEventListener('input',e=>e.stopPropagation());
    dialog.addEventListener('cancel',e=>{e.preventDefault();close()});
    dialog.addEventListener('close',()=>dialog.remove(),{once:true});
    $('.hm55-close').onclick=close;
    $('.hm55-upload').onclick=()=>{if(allow() && version!==null){notify();display(null)}};
    filters.oninput=()=>{if(version!==null)list()};
    grid.onclick=e=>{
      const tile=e.target.closest('button[data-media]');
      if (!tile || !allow()) return;
      notify();
      display(tile.dataset.media);
    };
    pane.oninput=()=>{
      dirty=true;
      $('.hm55-save').disabled=false;
      if ($('.hm55-pick')) $('.hm55-pick').disabled=true;
      notify();
    };
    document.body.append(dialog);
    dialog.showModal();
    lock(true);
    notify('Bibliotheek laden…');
    request({op:'read'}).then(()=>{
      lock(false);
      list();
      notify();
      q.focus();
    }).catch(e=>{lock(false);notify(e.message,true)});
  }
  window.HoloMedia=Object.freeze({open});
})();
