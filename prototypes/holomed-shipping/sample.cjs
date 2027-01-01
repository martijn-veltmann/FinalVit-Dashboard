'use strict';
// Deliberately fictitious amounts and test zones for the offline UI only.
const method=(id,kind,title,settings)=>({instance_id:id,method_id:kind,title,settings,enabled:true});
const zone=(id,name,code,methods)=>({id,name,locations:[{type:'country',code}],methods});
const weight=(min,max,cost_per_order)=>({conditions:[{condition_id:'weight',min,max}],cost_per_order});
module.exports={
  snapshot:{date:'2026-12-31',channel:'finalvit',weight:'kg',currency:'EUR',synthetic:true,zones:[
    zone(901,'Voorbeeld · eigen bezorging','NL',[
      method(101,'flat_rate','Pakket',{tax_status:'taxable',cost:'5.37'}),
      method(102,'free_shipping','Gratis bezorging',{requires:'either',min_amount:'73.28',ignore_discounts:'no'})]),
    zone(902,'Voorbeeld · overlappende grenzen','DK',[
      method(103,'flexible_shipping_single','Pakket op gewicht',{tax_status:'taxable',rules:[weight('0','2','7.39'),weight('2','','9.29')]})])
  ]},
  groups:{own:[{id:'finalvit',name:'FinalVit · voorbeeld',type:'sales'},{id:'levertraan',name:'Levertraan · voorbeeld',type:'sales'}],
    wholesale:[{id:'holomed',name:'Holomed · voorbeeld',type:'sales'}],marketplaces:[],feeds:[]},
  taxes:{}
};
