const t = await (await fetch('http://127.0.0.1:9226/json')).json();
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
await send('Page.navigate',{url:'http://127.0.0.1:8000/login'}); await sleep(1600);
await ev(`document.querySelector('input[name=email]').value='admin@inventaris.test';
 document.querySelector('input[name=password]').value='admingudang';
 document.querySelector('form').submit();`); await sleep(2200);

const kotakHeader = `document.querySelector('header input[name="q"]')`;
const posisi = `(()=>{const l=document.querySelector('header a'); const i=document.querySelector('header .ms-auto');
  return {logoKiri:Math.round(l.getBoundingClientRect().left), ikonKanan:Math.round(i.getBoundingClientRect().right)};})()`;

console.log('kotak cari di header, per halaman:');
for (const [u,n] of [['/dashboard','Dashboard'],['/items','Daftar Barang'],['/transactions','Transaksi'],
                     ['/categories','Kategori'],['/users','Pengguna'],['/profile','Profil']]) {
  await send('Page.navigate',{url:'http://127.0.0.1:8000'+u}); await sleep(1300);
  const ada = await ev(`!!${kotakHeader}`);
  console.log(`  ${n.padEnd(14)} ${ada?'ADA':'disembunyikan'}   ${JSON.stringify(await ev(posisi))}`);
}

await send('Page.navigate',{url:'http://127.0.0.1:8000/items'}); await sleep(1700);
const F=`document.querySelector('form[data-live-search] input[name="q"]')`;
await ev(`${F}.value='ker'; ${F}.dispatchEvent(new Event('input',{bubbles:true}))`); await sleep(1000);
console.log('\nlive search masih jalan:', await ev(`[...document.querySelectorAll('[data-search-results] tbody tr')].map(x=>x.querySelector('.font-medium')?.textContent.trim())`),
            '| URL', await ev(`location.search`));
console.log('export ikut:', await ev(`[...document.querySelectorAll('a[href*="format="]')].map(a=>new URL(a.href).search)`));
console.log('\nerror konsol:', errs.length?errs:'tidak ada');

const r = await send('Page.captureScreenshot',{format:'png',clip:{x:250,y:0,width:900,height:300,scale:2}});
await (await import('node:fs/promises')).writeFile('header-items.png', Buffer.from(r.result.data,'base64'));
ws.close();
