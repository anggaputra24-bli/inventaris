const t = await (await fetch('http://127.0.0.1:9227/json')).json();
const ws = new WebSocket(t.find(x=>x.type==='page').webSocketDebuggerUrl);
await new Promise(r=>ws.addEventListener('open',r));
let id=0; const p=new Map(); const errs=[];
ws.addEventListener('message',m=>{const d=JSON.parse(m.data);
  if(d.id&&p.has(d.id)){p.get(d.id)(d);p.delete(d.id);}
  else if(d.method==='Log.entryAdded'&&d.params.entry.level==='error') errs.push(d.params.entry.text);
  else if(d.method==='Runtime.exceptionThrown') errs.push('EX '+(d.params.exceptionDetails.exception?.description||'').split('\n')[0]);});
const send=(m,q={})=>new Promise(res=>{const i=++id;p.set(i,res);ws.send(JSON.stringify({id:i,method:m,params:q}));});
const sleep=ms=>new Promise(r=>setTimeout(r,ms));
const ev=async e=>{const r=await send('Runtime.evaluate',{expression:e,returnByValue:true,awaitPromise:true});
  if(r.result?.exceptionDetails) return 'ERR '+r.result.exceptionDetails.exception?.description?.split('\n')[0];
  return r.result?.result?.value;};
await send('Log.enable'); await send('Runtime.enable'); await send('Page.enable');
await send('Emulation.setDeviceMetricsOverride',{width:1440,height:900,deviceScaleFactor:1,mobile:false});

await send('Page.navigate',{url:'http://127.0.0.1:8000/login'}); await sleep(2000);
await ev(`(()=>{const f=document.querySelector('input[name=password]').closest('form');
 f.querySelector('input[name=email]').value='admin@inventaris.test';
 f.querySelector('input[name=password]').value='admingudang'; f.submit(); return 1})()`);
await sleep(2600);
console.log('login ->', await ev(`location.pathname`), '|', await ev(`document.title`));

for (const [u,n] of [['/dashboard','Dashboard'],['/items','Barang'],['/transactions','Transaksi'],
                     ['/categories','Kategori'],['/users','Pengguna'],['/profile','Profil'],
                     ['/transactions/create','Form transaksi']]) {
  await send('Page.navigate',{url:'http://127.0.0.1:8000'+u}); await sleep(1300);
  console.log(`  ${n.padEnd(15)} "${await ev('document.title')}"  baris:${await ev(`document.querySelectorAll('tbody tr').length`)}`);
}
// live search + grafik + export
await send('Page.navigate',{url:'http://127.0.0.1:8000/items'}); await sleep(1600);
const F=`document.querySelector('form[data-live-search] input[name="q"]')`;
await ev(`${F}.value='ker'; ${F}.dispatchEvent(new Event('input',{bubbles:true}))`); await sleep(1100);
console.log('\nlive search:', await ev(`[...document.querySelectorAll('[data-search-results] tbody tr')].map(x=>x.querySelector('.font-medium')?.textContent.trim())`), '| URL', await ev(`location.search`));
await send('Page.navigate',{url:'http://127.0.0.1:8000/dashboard'}); await sleep(1800);
console.log('grafik dashboard:', await ev(`!!document.querySelector('svg[role="img"]')`));
console.log('\nerror konsol:', errs.length?errs:'tidak ada');
ws.close();
