<?php require 'boot.php';need('CHECKER');$s=session_today();
$done=(int)q("SELECT COUNT(*) FROM checking_records WHERE session_id=? AND status IN ('SURRENDERED','LATE')",[$s['session_id']])->fetchColumn();
$tot=(int)q("SELECT COUNT(*) FROM gadgets g JOIN students st USING(student_id) WHERE g.status='ACTIVE' AND st.status='ACTIVE'")->fetchColumn();
head('Scan Gadget');?>
<style>
#rd{max-width:440px;margin:0 auto;border-radius:16px;overflow:hidden;background:#0f172a}
.res{border-radius:16px;padding:18px;margin:12px 0;border:2px solid var(--ln);background:#fff}
.res h3{margin:0 0 8px;font-size:20px}
.res.good{border-color:#86efac;background:#f0fdf4}.res.warn{border-color:#fcd34d;background:#fffbeb}.res.bad{border-color:#fca5a5;background:#fef2f2}.res.info{border-color:#93c5fd;background:#eff6ff}
.kv{display:grid;grid-template-columns:100px 1fr;gap:4px 8px;margin:8px 0}.kv span{color:var(--mut)}
summary{cursor:pointer;font-weight:600}
</style>
<div class=c><div style="display:flex;justify-content:space-between;align-items:center"><span>Tonight's progress</span><b id=cnt style="display:inline;font-size:20px;margin:0"><?=$done?> / <?=$tot?></b></div><div class=pg style="margin-top:8px"><i id=bar style="width:<?=$tot?round(100*$done/$tot):0?>%"></i></div></div>
<div id=rd></div><div id=tmp hidden></div>
<div id=out class="res info">Point the camera at a gadget QR code.</div>
<details class=c><summary>Camera not working? Other ways to scan</summary>
<p>Take a photo of the QR code: <input type=file accept="image/*" capture=environment id=f></p>
<p>Or type the QR ID: <input id=m placeholder=GADGET-XXXXXXXXXXXX> <button onclick="look(m.value.trim())">Find</button></p></details>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script><script>
const T='<?=csrf()?>',E=s=>String(s??'').replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');let busy=0,done=<?=$done?>,tot=<?=$tot?>;
const out=document.getElementById('out');
const call=async(qr,act)=>(await fetch('api.php',{method:'POST',body:new URLSearchParams({t:T,qr,act})})).json();
const info=g=>`<div class=kv><span>Student</span><b>${E(g.name)}</b><span>Year / Sex</span><div>${E(g.year)} &middot; ${E(g.sex)}</div><span>Gadget</span><div>${E(g.type)} ${E(g.brand)} ${E(g.model)}</div><span>Color</span><div>${E(g.color)}</div><span>QR ID</span><div>${E(g.qr)}</div></div>`;
const show=(cls,html)=>{out.className='res '+cls;out.innerHTML=html;out.scrollIntoView({behavior:'smooth',block:'nearest'});};
function render(d){
 if(d.r=='NOTFOUND')show('bad','<h3 class=err>QR CODE NOT FOUND</h3>This gadget is not registered in the system. Please contact the Administrator.');
 else if(d.r=='INACTIVE')show('bad','<h3 class=err>INACTIVE GADGET</h3>This gadget is currently inactive and cannot be checked. Please contact the Administrator.');
 else if(d.r=='CLOSED')show('bad','<h3 class=err>SESSION CLOSED</h3>Tonight\'s checking session is closed.');
 else if(d.r=='ALREADY')show('warn','<h3>ALREADY CHECKED</h3>'+info(d.g)+`Checked at <b>${E(d.time)}</b> &middot; ${E(d.status)} &middot; by ${E(d.by)}`);
 else if(d.r=='FOUND')show('info','<h3>GADGET FOUND</h3>'+info(d.g)+`Tonight: <b>NOT CHECKED</b><button class="big" style="width:100%;border:0;color:#fff;cursor:pointer" onclick="look('${E(d.g.qr)}','confirm')">CONFIRM SURRENDER</button>`);
 else if(d.r=='DONE'){done++;document.getElementById('cnt').textContent=done+' / '+tot;document.getElementById('bar').style.width=(tot?Math.round(100*done/tot):0)+'%';
  if(navigator.vibrate)navigator.vibrate(120);
  show(d.status=='LATE'?'warn':'good','<h3>CHECK RECORDED</h3>'+info(d.g)+`Time: <b>${E(d.time)}</b><br>Status: <b>${E(d.status)}</b><br>Checked by ${E(d.by)}<br><br>Ready for the next gadget.`);}
}
async function look(qr,act){if(busy&&!act)return;busy=1;
 try{render(await call(qr,act||'look'));}
 catch(x){show('bad','<h3 class=err>Connection problem</h3>Could not reach the server. Check your internet connection, make sure you are still logged in, and try again.');}
 setTimeout(()=>busy=0,1500);}
const cfg={fps:10,qrbox:(w,h)=>{const s=Math.floor(Math.min(w,h)*0.75);return {width:s,height:s};}};
const scanner=new Html5Qrcode('rd');
let lastQ='',lastT=0;
function onDetect(t){const now=Date.now();if(t===lastQ&&now-lastT<5000){lastT=now;return;}if(busy)return;lastQ=t;lastT=now;look(t);}
let wl=null;async function keepAwake(){try{if('wakeLock' in navigator)wl=await navigator.wakeLock.request('screen');}catch(e){}}
document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='visible')keepAwake();});
async function startCam(){
 let err1,err2;
 try{await scanner.start({facingMode:'environment'},cfg,onDetect);return;}catch(e){err1=e;}
 try{const cams=await Html5Qrcode.getCameras();if(!cams.length)throw new Error('No camera found on this device');
  await scanner.start(cams[cams.length-1].id,cfg,onDetect);return;}catch(e){err2=e;}
 const ua=navigator.userAgent||'',inapp=/FBAN|FBAV|Messenger|Instagram|Line\/|GSA|Gmail|MicrosoftOutlook/i.test(ua);
 show('warn','<h3>Camera unavailable</h3>'+(inapp?'<p><b>You seem to be inside another app\'s browser.</b> Open this page directly in Microsoft Edge or Chrome (use the menu, then "Open in browser").</p>':'')
  +'<p>Allow camera access for this site in your browser settings and in your phone\'s Settings, close other apps that use the camera, then reload.</p>'
  +'<p style="font-size:12px;color:#64748b">Details: '+E(err1&&(err1.name||'')+' '+(err1.message||err1))+' | '+E(err2&&(err2.name||'')+' '+(err2.message||err2))+'</p><button onclick="location.reload()">Try again</button>');
}
keepAwake();startCam();
document.getElementById('f').onchange=async e=>{const file=e.target.files[0];if(!file)return;try{look(await new Html5Qrcode('tmp').scanFile(file,false));}catch(x){show('warn','<h3>No QR code found</h3>Move closer, hold steady and use good light, then try again.');}e.target.value='';};
</script>
