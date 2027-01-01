'use strict';
// Run with node synthetic.test.cjs. Except for Dutch postcode syntax, country codes, channels, methods,
// thresholds, tax rates and amounts below are invented for these tests.
const {quote, inspect} = require('./rates.js');
const assert = require('node:assert/strict');

let checks = 0;
function eq(actual, expected, message) {
  assert.deepStrictEqual(actual, expected, message);
  ++checks;
}
const country = code => ({type:'country',code});
const postal = code => ({type:'postcode',code});
const zone = (id,locations,methods,channel='paper') => ({id,channel,locations,methods});
const method = (instance_id,method_id,settings,enabled=true) =>
  ({instance_id,method_id,title:'Demo '+instance_id,settings,enabled});
const flat = (id,cost,limits={}) => method(id,'flat_rate',{tax_status:'taxable',cost,...limits});
const free = (requires,ignore_discounts='no') => method(802,'free_shipping',
  {requires,ignore_discounts,min_amount:'73.28'});
const rule = (min,max,cost_per_order) => ({
  conditions:[{condition_id:'weight',min,max}],cost_per_order,additional_costs:[],special_action:''
});
const table = (rules,options={}) => method(804,'flexible_shipping_single',{
  cart_calculation:'package',tax_status:'taxable',prices_include_tax:'no',
  method_calculation_method:'sum',rules,...options
});

const special = zone(701,[country('XA'),postal('AB 77'),postal('90*'),postal('2100...2160')],[
  flat(805,'6.73',{min_grams:'230',max_grams:730,min_total:1200,max_total:'8350'})
]);
const regular = zone(702,[country('XA')],[
  flat(801,'4.87'),free('either'),method(803,'local_pickup',{}),method(899,'flat_rate',{cost:'0'},false)
]);
const tiers = zone(703,[country('XB'),country('XC')],[table([
  rule('0','3.7','5.37'),rule('3.701','7.525','11.33'),rule('7.526','','17.42')
])]);
const overlap = zone(704,[country('XD')],[table([rule('0','4','7.39'),rule('4','','9.29')])]);
const capped = zone(705,[country('XE')],[table([rule('0','8.6','12.29')],{prices_include_tax:'yes'})]);
const none = zone(706,[country('XF')],[]);
const other = zone(707,[country('XA')],[flat(808,'14.87')],'canvas');
const fallback = zone(0,[],[flat(809,'21.67')]);
const fixtures = [special,regular,tiers,overlap,capped,none,other,fallback];
const pristine = JSON.stringify(fixtures);
const defaults = {channel:'paper',country:'XA',postcode:'5501',grams:382,gross:4101,before:8921,coupon:false,vat:0};
function run(overrides={},zones=fixtures) { return quote(zones,{...defaults,...overrides}); }
function single(overrides,zones) {
  const result=run(overrides,zones);
  eq(result.options.length,1,JSON.stringify(result));
  return result.options[0];
}
function blocked(overrides,reason,zones) {
  const result=run(overrides,zones);
  eq(result.options,[]);
  eq(result.issues,[reason]);
}

// An earlier address exception wins only on its own channel and country.
eq(run().zoneId,702);
eq(single({}).instance_id,801);
eq(run({channel:'canvas',postcode:'AB77'}).zoneId,707);
eq(single({channel:'canvas'}).base,1487);
blocked({channel:'unknown',allowRest:true},'no_zone');
blocked({country:'XZ',channel:'canvas',allowRest:true},'no_zone');
for (const postcode of ['ab-77','90','9001','2100',2133,'2160']) {
  eq(run({postcode}).zoneId,701);
  eq(single({postcode}).base,673);
}
for (const postcode of ['AB778','2099','2161','2144A','1900']) eq(run({postcode}).zoneId,702);
eq(run({postcode:'9001'},[regular,special]).zoneId,702);
blocked({postcode:''},'postcode_required');
for (const [grams,gross] of [[230,1200],[730,8350]]) eq(single({postcode:'AB77',grams,gross}).base,673);
for (const [grams,gross] of [[229,1200],[731,8350],[400,1199],[400,8351]]) {
  const input={postcode:'AB77',grams,gross,allowRest:true};
  blocked(input,'no_method');
  eq(run(input).zoneId,701);
}
blocked({country:'XF',allowRest:true},'no_method');
eq(inspect(none),['no_method']);
eq(inspect(fallback),['rest']);
blocked({country:'XZ'},'rest_blocked');
blocked({country:'XZ',allowRest:'yes'},'rest_blocked');
eq(run({country:'XZ',allowRest:true}).zoneId,0);
eq(single({country:'XZ',allowRest:true}).base,2167);
blocked({country:'',allowRest:true},'invalid_country');

// The most precise weight limit sets the rounding step for every rule.
eq(inspect(tiers),[]);
for(const country of ['XB','XC']) {
  for (const [grams,index,base] of [[0,0,537],[3699,0,537],[3700,0,537],[3701,1,1133],
       [7525,1,1133],[7526,2,1742],[12017,2,1742]]) {
    const rate=single({country,grams});
    eq(rate.matches,[index]); eq(rate.base,base); eq(rate.issues,[]);
  }
}
eq(inspect(overlap),['whole_kg','overlap']);
for (const grams of [3499,3500,3999,4000,4001,4499,4500]) {
  const both=grams>=3500 && grams<4500;
  const result=run({country:'XD',grams});
  const [o]=result.options;
  eq(result.issues,both?['overlap']:[]);
  eq(o.issues,result.issues);
  eq(o.matches,both?[0,1]:grams<3500?[0]:[1]);
  eq(o.base,both?1668:grams<3500?739:929);
}
eq(inspect(capped),['weight_limit']);
eq(single({country:'XE',grams:8649}).base,1229);
blocked({country:'XE',grams:8650,allowRest:true},'no_method');
const gap=zone(710,[country('XB')],[table([rule('0','3.7','5.37'),rule('3.9','','11.33')])]);
eq(inspect(gap),['gap']);
blocked({country:'XB',grams:3800},'no_method',[gap]);
blocked({country:'XB',grams:null},'weight_unknown');
blocked({country:'XB',grams:0.1},'invalid');
blocked({country:'XB',grams:-1},'invalid');
eq(single({grams:null}).base,487);

// No cash value is assigned to an unknown input. Zero is a valid amount.
eq(single({gross:0,vat:0}).cents,487);
eq(run({gross:null}).issues,['total_unknown']);
eq(single({vat:null}).net,487);
eq(single({vat:null}).cents,null);
eq(run({vat:null}).issues,['vat_unknown']);
eq(single({country:'XE',vat:null}).cents,1229);
eq(single({country:'XE',vat:null}).net,null);
eq(single({vat:7.25}).cents,522);
eq(single({vat:12.5}).cents,548);
eq(single({country:'XE',vat:7.25}).net,1146);
const exempt=zone(711,[country('XA')],[flat(888,'8.55',{tax_status:'none'})]);
eq(single({vat:null},[exempt]).cents,855);
eq(single({vat:null},[exempt]).issues,[]);
for (const vat of [101,-1,0.001,NaN,'7.25']) blocked({vat},'invalid');
const half=zone(712,[country('XA')],[flat(889,'1.20')]);
eq(single({vat:11.25},[half]).cents,134);
const huge=zone(713,[country('XA')],[flat(890,'999999999999999')]);
blocked({},'invalid',[huge]);

// Discounts, coupon combinations and free shipping visibility.
for (const requires of ['','min_amount','coupon','either','both']) {
  for (const ignore of ['yes','no']) {
    const testZone=zone(714,[country('XA')],[flat(801,'4.87'),free(requires,ignore)]);
    for (const [gross,before] of [[7200,7327],[7327,7328],[7328,8550],[9000,9000]]) {
      for (const coupon of [false,true]) {
        const minimum=(ignore==='yes'?before:gross)>=7328;
        const eligible={'':true,min_amount:minimum,coupon,either:minimum||coupon,both:minimum&&coupon}[requires];
        const o=single({gross,before,coupon},[testZone]);
        eq(o.instance_id,eligible?802:801);
        eq(o.cents,eligible?0:487);
      }
    }
  }
}
eq(run({coupon:true,hideWhenFree:false}).options.map(o=>o.instance_id),[801,802]);
eq(single({coupon:true,gross:null,vat:null}).cents,0);
eq(run({coupon:true,vat:null}).issues,[]);
blocked({coupon:'true'},'invalid');

// Collection requires explicit selection and never replaces delivery.
eq(single({pickup:true,coupon:true}).instance_id,803);
eq(single({pickup:true,vat:null}).cents,0);
eq(single({pickup:false,coupon:true}).instance_id,802);
blocked({pickup:'yes'},'invalid');
blocked({country:'XB',pickup:true},'no_method');
const pickup=zone(715,[country('XA')],[method(891,'local_pickup',{cost:'2.40'})]);
blocked({},'no_method',[pickup]);
eq(single({pickup:true,vat:7.25},[pickup]).cents,257);
eq(JSON.stringify(fixtures),pristine);
// Country-specific behaviour of an explicitly entered range, not imported policy.
const district = zone(750,[country('NL'),postal('2000...2999')],[flat(910,'2.71')]);
const national = zone(751,[country('NL')],[flat(911,'9.13')]);
const districtQuote = (postcode,first=district) => run({country:'NL',postcode},[first,national]).zoneId;
for (const code of ['2000 AA','2000aa','2345 CD','2999 zz','2999','2345-CD']) eq(districtQuote(code),750);
for (const code of ['1999 ZZ','3000 AA','2345abc','2345X']) eq(districtQuote(code),751);
const street = {...district,locations:[country('NL'),postal('2345 CD')]};
eq(districtQuote('2345 CD',street),750);
eq(districtQuote('2345 CE',street),751);
console.log('OK '+checks+' assertions. Synthetic shipping fixtures only.');
