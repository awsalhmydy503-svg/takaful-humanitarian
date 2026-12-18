// Node smoke test of the isolated client demo (no network, no DB, no browser dependencies).
const assert=require('node:assert/strict'), fs=require('node:fs'),vm=require('node:vm');
const handlers={}, els={}, storage=new Map(), mk=()=>({innerHTML:'',textContent:'',value:'',classList:{add(){},remove(){}},addEventListener(k,f){this[k]=f},showModal(){this.open=true},close(){this.open=false}});
['#screen','#demo-dialog','#demo-toast','#navigation','#role-select','#role-name','#role-org'].forEach(k=>els[k]=mk());
let checks=[];
const doc={querySelector:k=>els[k],querySelectorAll:k=>k==='.target-check:checked'?checks:[],addEventListener:(k,f)=>handlers[k]=f,title:''};
const window={addEventListener:(k,f)=>handlers[k]=f};
const ctx={document:doc,window,location:{hash:''},sessionStorage:{getItem:k=>storage.get(k),setItem:(k,v)=>storage.set(k,v)},FormData:function(f){return Object.entries(f.fields)},setTimeout:()=>0,clearTimeout:()=>{},confirm:()=>true,console,Date,Math};
vm.createContext(ctx);vm.runInContext(fs.readFileSync('public/assets/demo.js','utf8'),ctx);
const hash=h=>{ctx.location.hash='#'+h;handlers.hashchange()};
const submit=(id,fields)=>handlers.submit({target:{id,fields},preventDefault(){}});
const click=(action,data={})=>handlers.click({target:{closest:()=>({dataset:{action,...data}})}});
const data=()=>JSON.parse(storage.values().next().value);
assert.match(els['#screen'].innerHTML,/لوحة المعلومات/);
for(const [role,screens] of Object.entries({admin:['dashboard','households','register','duplicates','field','coverage','targeting','referrals','reports','settings','governance'],coordinator:['dashboard','households','field','coverage','targeting','referrals','reports','settings','governance'],registrar:['dashboard','households','register','duplicates','field'],reviewer:['dashboard','households','duplicates','field','coverage','targeting','referrals','reports'],partner:['dashboard','referrals']})){
 for(const screen of screens){hash(role+'/'+screen);assert.ok(els['#screen'].innerHTML.length>150,role+'/'+screen)}
}
hash('partner/households');assert.match(els['#screen'].innerHTML,/لوحة المعلومات/);assert.doesNotMatch(els['#navigation'].innerHTML,/الأسر والمستفيدون/);
hash('registrar/register');
const day=new Date().toISOString().slice(0,10);
submit('register-form',{name:'Demo test <script>',members:'4',district:'القاهرة',origin:'المقبنة',shelter:'إيجار',sector:'الغذاء والتغذية',priority:'3',children:'2',disability:'0',chronic:'0',education:'1',departure:day,arrival:day});
const h=data().houses.at(-1);assert.equal(h.status,'pending');assert.match(els['#screen'].innerHTML,/Demo test &lt;script&gt;/);assert.doesNotMatch(els['#screen'].innerHTML,/Demo test <script>/);
hash('reviewer/households');click('verify',{id:h.id});assert.equal(data().houses.at(-1).status,'verified');
hash('coordinator/targeting');checks=[{value:h.id}];click('reserve-bulk',{project:'1'});let event=data().events.at(-1);assert.equal(event.house,h.id);assert.equal(event.status,'reserved');
const n=data().events.length;click('reserve-bulk',{project:'1'});assert.equal(data().events.length,n,'duplicate blocked');
hash('partner/referrals');click('deliver',{id:event.id});event=data().events.at(-1);assert.equal(event.status,'delivered');assert.ok(event.until>day);
assert.doesNotMatch(els['#navigation'].innerHTML,/الجهات والمشاريع/);assert.doesNotMatch(els['#screen'].innerHTML,/مؤسسة تجريبية ب/);
hash('admin/coverage');assert.match(els['#screen'].innerHTML,/تنسيق التغطية/);
click('reset');assert.equal(data().houses.length,12);assert.equal(data().events.length,4);
console.log('PASS: demo navigation, roles, synthetic registration, escaping, review, reservation, duplicate prevention, partner delivery, reset.');
