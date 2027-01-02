// FinalVit 6.5. Local syntax hints are separate from shipping eligibility.
const fvAddress = (() => {
  'use strict';
  const rules = Object.create(null);
  function group(examples, pattern, format = value => value) {
    for (const [country, example] of Object.entries(examples)) {
      rules[country] = Object.freeze({example, pattern, format});
    }
  }
  const split = (i, separator = ' ') => value => value.slice(0, i) + separator + value.slice(i);
  group({AL:'1001', AM:'0010', AT:'1010', AZ:'1000', BG:'1000', CH:'8001', CY:'1010',
    DK:'1050', GE:'0105', HU:'1051', LI:'9490', LU:'1111', LV:'1050', MD:'2001', MK:'1000',
    NO:'0150', SI:'1000'}, /^\d{4}$/);
  group({BE:'1000'}, /^[1-9]\d{3}$/);
  group({AX:'22100', BA:'71000', DE:'10115', EE:'10111', ES:'28001', FI:'00100',
    FR:'75001', HR:'10000', IT:'00100', LT:'01100', ME:'81000', RS:'11000', TR:'06000',
    UA:'01001', XK:'10000'}, /^\d{5}$/);
  group({BY:'220000', RO:'010011', RU:'101000'}, /^\d{6}$/);
  group({IS:'101', FO:'100'}, /^\d{3}$/);
  group({AD:'AD500'}, /^(?:AD)?\d{3}$/, value => 'AD' + value.slice(-3));
  group({GI:'GX11 1AA'}, /^GX111AA$/, split(4));
  group({SM:'47890'}, /^4789\d$/);
  group({MC:'98000'}, /^98\d{3}$/);
  group({VA:'00120'}, /^00120$/);
  group({CZ:'110 00', SK:'811 01', GR:'105 57', SE:'111 20'}, /^\d{5}$/, split(3));
  group({PL:'00-001'}, /^\d{5}$/, split(2, '-'));
  group({PT:'1000-001'}, /^\d{7}$/, split(4, '-'));
  group({NL:'1234 AB'}, /^[1-9]\d{3}[A-Z]{2}$/, split(4));
  group({MT:'VLT 1117'}, /^[A-Z]{3}\d{4}$/, split(3));
  group({IE:'D02 X285'}, /^(?:[AC-FHKNPRTV-Y]\d{2}|D6W)[0-9AC-FHKNPRTV-Y]{4}$/, split(3));
  group({GB:'SW1A 1AA'}, /^(?:GIR0AA|[A-Z]{1,2}\d[A-Z\d]?\d[A-Z]{2})$/, split(-3));
  for (const [code, prefix] of [['GG','GY'], ['IM','IM'], ['JE','JE']]) {
    group({[code]:prefix+'1 1AA'}, new RegExp('^'+prefix+'[0-9]{2,3}[A-Z]{2}$'), split(-3));
  }
  // Existing non-European destinations must retain functional checkout, too.
  group({ZA:'0002'}, /^\d{4}$/);
  group({US:'10001'}, /^\d{5}(?:-?\d{4})?$/, value => value.length === 9 ? split(5, '-')(value) : value);
  group({IL:'9414219'}, /^\d{7}$/);
  group({KZ:'Z00A0A0'}, /^(?:\d{6}|[A-Z]\d{2}[A-Z]\d[A-Z]\d)$/);
  group({SJ:'9170'}, /^\d{4}$/);
  const countries = Object.freeze(Object.keys(rules).sort());
  function check(code, postcode) {
    let country = String(code ?? '').trim().toUpperCase();
    if (country === 'UK') country = 'GB';
    if (country === 'EL') country = 'GR';
    const rule = rules[country];
    const raw = String(postcode ?? '').trim().toUpperCase();
    const required = country !== 'IE';
    const example = rule?.example ?? '';
    const invalid = {valid:false, normalized:raw, example, required};
    if (!raw) return {...invalid, valid:!required};
    if (!rule || raw.length > 24 || !/^[0-9A-Z \u00a0\u202f-]+$/.test(raw)) return invalid;
    // Accept the country's own optional prefix. Some local postcodes start with
    // country letters themselves, so never strip an ambiguous bare prefix.
    let value = raw.replace(/[ \u00a0\u202f]+/g, ' ');
    if (value.startsWith(country+'-') || value.startsWith(country+' ')) value = value.slice(3).trim();
    if (country === 'LU') value = value.replace(/^L[- ]/, '');
    if (country === 'AX') value = value.replace(/^FI[- ]/, '');
    if (country === 'AZ') value = value.replace(/^AZ(?=\d)/, '');
    if (country === 'PL' || country === 'PT') {
      const dash = country === 'PL' ? 2 : 4;
      value = value.replaceAll(' ', '');
      if (value.indexOf('-') === dash) value = value.replace('-', '');
    } else value = value.replaceAll(' ', '');
    if (!rule.pattern.test(value)) return invalid;
    return {valid:true, normalized:rule.format(value), example, required};
  }
  const suffixKey = value => String(value ?? '').trim().toUpperCase().replace(/^[- ]+/, '').replace(/[- ]+/g,'-');
  function choose(rows, suffix) {
    if (!Array.isArray(rows) || !rows.length || rows.length > 64) return null;
    const matches = [];
    for (const item of rows) {
      if (!item || typeof item.letter !== 'string' || typeof item.suffix !== 'string' ||
          !/^[A-Za-z]?$/.test(item.letter) || !/^[A-Za-z0-9 -]{0,4}$/.test(item.suffix)) return null;
      const canonical = suffixKey([item.letter,item.suffix].filter(Boolean).join('-'));
      const joined = suffixKey(item.letter + item.suffix);
      if (suffix === canonical || suffix === joined) matches.push(item);
    }
    if (matches.length !== 1) return null;
    const {street, city} = matches[0];
    const safeText = v => typeof v === 'string' && v.trim().length > 0 && v.length <= 160 && !/[<>\x00-\x1f\x7f]/.test(v);
    return safeText(street) && safeText(city) ? {street:street.trim(),city:city.trim()} : null;
  }
  async function lookupNL(postcode, houseNumber, suffix = '', signal) {
    const checked = check('NL', postcode);
    const number = String(houseNumber ?? '').trim();
    const addition = suffixKey(suffix);
    if (!checked.valid || !/^[1-9]\d{0,4}$/.test(number) || signal?.aborted ||
        !/^(?:[A-Z0-9]{1,5}|[A-Z]-[A-Z0-9]{1,4})?$/.test(addition) ||
        (String(suffix ?? '').trim() && !addition)) return null;
    let controller, timer;
    const stop = () => controller?.abort();
    try {
      controller = new AbortController();
      signal?.addEventListener('abort',stop,{once:true});
      timer = setTimeout(stop, 2500);
      const response = await fetch('/v6-0/adres65.php', {
        method:'POST', mode:'same-origin', credentials:'omit', cache:'no-store',
        redirect:'error', referrerPolicy:'strict-origin', signal:controller.signal,
        headers:{'Content-Type':'application/json','X-FV60':'1'},
        body:JSON.stringify({postcode:checked.normalized.replace(' ',''), number})
      });
      if (!response.ok || controller.signal.aborted) return null;
      const body = await response.json();
      return controller.signal.aborted ? null : choose(body?.rows, addition);
    } catch { return null; }
    finally {
      clearTimeout(timer);
      signal?.removeEventListener('abort',stop);
    }
  }
  return Object.freeze({countries,check,lookupNL});
})();
