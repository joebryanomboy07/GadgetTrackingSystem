<?php
require __DIR__.'/config.php';
$https=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')||($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https';
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax','cookie_secure'=>$https]);
date_default_timezone_set(TZ);
$pdo=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
$pdo->exec("SET time_zone='".date('P')."'"); // keep MySQL time = PHP time
function q($s,$p=[]){global $pdo;$t=$pdo->prepare($s);$t->execute($p);return $t;}
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function lbl($v){return ucwords(strtolower(str_replace('_',' ',$v)));}
function tm($v){return $v?date('g:i A',strtotime($v)):'-';}
function setting($k){return q('SELECT v FROM system_settings WHERE k=?',[$k])->fetchColumn();}
function csrf(){return $_SESSION['t']??=bin2hex(random_bytes(16));}
function csrf_field(){return '<input type=hidden name=t value="'.csrf().'">';}
function check_csrf(){if($_SERVER['REQUEST_METHOD']==='POST'&&!hash_equals(csrf(),$_POST['t']??''))die('Invalid CSRF token');}
function user(){return $_SESSION['u']??null;}
function need($role=null){if(!user()){header('Location: login.php');exit;}if($role&&user()['role']!==$role){http_response_code(403);die('Forbidden');}check_csrf();}
function audit($a,$d=''){q('INSERT INTO audit_logs(user_id,action,description)VALUES(?,?,?)',[user()['id']??null,$a,$d]);}
function opts($a,$sel=''){$o='';foreach($a as $k=>$v)$o.='<option value="'.h($k).'"'.($k==$sel?' selected':'').'>'.h($v).'</option>';return $o;}
function session_today(){$d=date('Y-m-d');$s=q('SELECT * FROM checking_sessions WHERE checking_date=?',[$d])->fetch();
 if(!$s){$t=setting('checking_time');$dl=date('H:i:s',strtotime("$d $t +".(int)setting('grace_period').' minutes'));
  q('INSERT IGNORE INTO checking_sessions(checking_date,scheduled_time,deadline_time)VALUES(?,?,?)',[$d,$t,$dl]);
  $s=q('SELECT * FROM checking_sessions WHERE checking_date=?',[$d])->fetch();}return $s;}
// Automatic MISSED detection: sessions close (deadline + close_minutes); unscanned active gadgets become MISSED.
function close_sessions(){$m=(int)setting('close_minutes');
 foreach(q("SELECT * FROM checking_sessions WHERE status='OPEN'")->fetchAll() as $s){
  if(strtotime($s['checking_date'].' '.$s['deadline_time']." +$m minutes")<=time()){
   q("INSERT INTO checking_records(session_id,gadget_id,status) SELECT ?,g.gadget_id,'MISSED' FROM gadgets g JOIN students st USING(student_id) WHERE g.status='ACTIVE' AND st.status='ACTIVE' AND g.registered_at<=? AND NOT EXISTS(SELECT 1 FROM checking_records r WHERE r.session_id=? AND r.gadget_id=g.gadget_id)",[$s['session_id'],$s['checking_date'].' 23:59:59',$s['session_id']]);
   q("UPDATE checking_sessions SET status='CLOSED' WHERE session_id=?",[$s['session_id']]);}}}
try{close_sessions();}catch(Throwable $e){}
function badge($s){$m=['SURRENDERED'=>'ok','ACTIVE'=>'ok','OPEN'=>'ok','LATE'=>'late','MISSED'=>'miss','INACTIVE'=>'miss','CLOSED'=>'nc'];return '<span class="bd bd-'.($m[$s]??'nc').'">'.h(lbl($s)).'</span>';}
function head($t){$u=user();$cur=basename($_SERVER['SCRIPT_NAME'],'.php');
 $n=$u['role']==='ADMIN'?['index'=>'Dashboard','students'=>'Students','gadgets'=>'Gadgets','checklist'=>'Checklist','reports'=>'Reports','history'=>'History','users'=>'Monitors','audit'=>'Audit','settings'=>'Settings','profile'=>'Profile']:['index'=>'Dashboard','scan'=>'Scan Gadget','checklist'=>'Checklist','history'=>'History','profile'=>'Profile'];
 $css=<<<'CSS'
:root{--p:#2563eb;--pd:#1e40af;--bg:#f1f5f9;--ink:#0f172a;--mut:#64748b;--ln:#e2e8f0;--ok:#16a34a;--late:#d97706;--miss:#dc2626}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:15px/1.45 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
header{background:linear-gradient(135deg,#0f172a,#1e3a8a);color:#fff;position:sticky;top:0;z-index:5}
.top{display:flex;justify-content:space-between;align-items:center;padding:10px 14px;max-width:1100px;margin:auto}
.brand{color:#fff;font-weight:700;font-size:17px;text-decoration:none}
.who{opacity:.8;font-size:13px}
nav{display:flex;overflow-x:auto;gap:2px;padding:0 8px 8px;max-width:1100px;margin:auto}
nav a{color:#cbd5e1;padding:7px 12px;border-radius:999px;text-decoration:none;white-space:nowrap;font-size:14px}
nav a:hover{background:#ffffff22;color:#fff}
nav a.on{background:#fff;color:#1e3a8a;font-weight:600}
main{max-width:1100px;margin:auto;padding:16px 14px 40px}
h1{font-size:24px;margin:6px 0 14px}
h3{margin:22px 0 8px;font-size:17px}
.c{background:#fff;border:1px solid var(--ln);border-radius:14px;padding:16px;margin:10px 0;box-shadow:0 1px 2px #0f172a0d}
.g{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;margin:10px 0}
.g .c{margin:0;color:var(--mut);font-size:13px}
.c b{display:block;font-size:28px;color:var(--ink);line-height:1.2;margin-top:2px}
.s-ok{border-top:4px solid var(--ok)}.s-late{border-top:4px solid var(--late)}.s-miss{border-top:4px solid var(--miss)}.s-nc{border-top:4px solid #94a3b8}
.two{display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:10px}
.t{overflow-x:auto;border:1px solid var(--ln);border-radius:14px;background:#fff}
table{width:100%;border-collapse:collapse;background:#fff}
th{background:#f8fafc;color:var(--mut);font-size:12px;text-transform:uppercase;letter-spacing:.04em}
td,th{padding:10px 12px;border-bottom:1px solid var(--ln);text-align:left;vertical-align:middle}
tr:last-child td{border-bottom:0}
tr:hover td{background:#f8fafc}
input,select{padding:10px 12px;border:1px solid #cbd5e1;border-radius:10px;font:inherit;background:#fff;max-width:100%;margin:3px 0}
input:focus,select:focus{outline:2px solid #93c5fd;border-color:var(--p)}
button,.b{background:var(--p);color:#fff;border:0;border-radius:10px;padding:10px 16px;font:inherit;font-weight:600;text-decoration:none;display:inline-block;cursor:pointer;margin:3px 0}
button:hover,.b:hover{background:var(--pd)}
td form button{padding:6px 10px;font-size:13px;background:#475569}
.big{font-size:22px;padding:22px;display:block;text-align:center;margin:12px 0;border-radius:16px;background:linear-gradient(135deg,#16a34a,#15803d)}
.big:hover{background:#15803d}
.err{color:var(--miss)}.ok{color:var(--ok)}
.bd{display:inline-block;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:700}
.bd-ok{background:#dcfce7;color:#166534}.bd-late{background:#fef3c7;color:#92400e}.bd-miss{background:#fee2e2;color:#991b1b}.bd-nc{background:#e2e8f0;color:#334155}
.pg{height:12px;background:#e2e8f0;border-radius:999px;overflow:hidden}
.pg i{display:block;height:100%;background:linear-gradient(90deg,#22c55e,#16a34a);border-radius:999px}
.br{display:grid;grid-template-columns:90px 1fr 36px;gap:8px;align-items:center;margin:8px 0;font-size:14px}
.bt{background:#e2e8f0;border-radius:999px;height:12px;overflow:hidden}
.bt i{display:block;height:100%;background:var(--p);border-radius:999px}
.br b{font-size:14px;margin:0;text-align:right}
.cols{display:flex;gap:10px;align-items:flex-end;padding:8px 0}
.col{flex:1;text-align:center;font-size:11px;color:var(--mut)}
.stk{display:flex;flex-direction:column;border-radius:6px 6px 0 0;overflow:hidden;margin-bottom:4px}
.sa{background:var(--ok)}.sl{background:var(--late)}.sm{background:var(--miss)}
.lg{font-size:13px;color:var(--mut)}.lg i{display:inline-block;width:10px;height:10px;border-radius:3px;margin:0 4px 0 12px}
html{-webkit-text-size-adjust:100%}
button,.b,a{touch-action:manipulation}
@media(max-width:640px){
h1{font-size:21px}
main{padding:12px 10px 32px}
.c{padding:13px}
input,select{font-size:16px}
form.c input:not([type=checkbox]):not([type=file]):not([type=hidden]),form.c select{width:100%;min-height:46px}
button,.b{min-height:46px;padding:12px 16px}
form.c button{width:100%}
td form button{width:auto;min-height:40px;padding:8px 14px;font-size:14px}
.t{border:0;background:transparent;overflow:visible}
table,tbody{display:block;width:100%}
tr.hd{display:none}
tr{display:block;background:#fff;border:1px solid var(--ln);border-radius:14px;padding:6px 12px;margin:0 0 10px}
td{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px 12px;padding:9px 0;border-bottom:1px solid var(--ln);text-align:right;word-break:break-word}
td:last-child{border-bottom:0}
td[data-label]:not([data-label=""])::before{content:attr(data-label);color:var(--mut);font-size:12px;text-transform:uppercase;letter-spacing:.04em;text-align:left;flex:0 0 36%}
td[data-label=""],td:not([data-label]){justify-content:flex-start}
td a{display:inline-block;padding:8px 6px}
tr:hover td{background:transparent}
.g{grid-template-columns:repeat(2,1fr)}
}
CSS;
 $js=<<<'JS'
document.addEventListener('DOMContentLoaded',function(){
 document.querySelectorAll('main table').forEach(function(t){
  var heads=[];
  t.querySelectorAll('tr').forEach(function(r){
   var th=r.querySelectorAll('th');
   if(th.length){r.className+=' hd';if(!heads.length)th.forEach(function(x){heads.push(x.textContent.trim());});return;}
   r.querySelectorAll('td').forEach(function(td,i){td.setAttribute('data-label',heads[i]||'');});
  });
 });
});
JS;
 echo '<!doctype html><meta charset=utf-8><meta name=viewport content="width=device-width,initial-scale=1"><meta name=theme-color content="#1e3a8a"><title>'.h($t).'</title><style>'.$css.'</style><script>'.$js.'</script><header><div class=top><a class=brand href=index.php>'.h(setting('system_name')).'</a><span class=who>'.h($u['name']).'</span></div><nav>';
 foreach($n as $f=>$l)echo '<a href="'.$f.'.php"'.($f===$cur?' class=on':'').'>'.h($l).'</a>';
 echo '<a href=logout.php>Logout</a></nav></header><main><h1>'.h($t).'</h1>';}
