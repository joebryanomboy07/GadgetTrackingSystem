<?php require 'boot.php';need('ADMIN');$m='';
if($_SERVER['REQUEST_METHOD']=='POST'){$t=$_POST['time']??'';$g=(int)($_POST['grace']??-1);$c=(int)($_POST['close']??-1);$n=trim($_POST['name']??'');
 if(!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$t)||$g<0||$g>180||$c<0||$c>720||$n==='')$m='<span class=err>Invalid values.</span>';
 else{foreach(['checking_time'=>$t,'grace_period'=>$g,'close_minutes'=>$c,'system_name'=>$n] as $k=>$v)q('UPDATE system_settings SET v=? WHERE k=?',[$v,$k]);
  q("UPDATE checking_sessions SET scheduled_time=?,deadline_time=? WHERE checking_date=? AND status='OPEN' AND NOT EXISTS(SELECT 1 FROM checking_records r WHERE r.session_id=checking_sessions.session_id)",[$t,date('H:i:s',strtotime("today $t +$g minutes")),date('Y-m-d')]);
  audit('Changed settings',"time=$t grace=$g close=$c");$m='Saved.';}}
head('Settings');echo "<p class=ok>$m</p>";?>
<form method=post class=c><?=csrf_field()?>Nightly Checking Time<br><input type=time name=time value="<?=h(setting('checking_time'))?>"><br>Grace Period (minutes)<br><input type=number name=grace value="<?=h(setting('grace_period'))?>"><br>Session closes N minutes after deadline (unscanned become MISSED)<br><input type=number name=close value="<?=h(setting('close_minutes'))?>"><br>System Name<br><input name=name value="<?=h(setting('system_name'))?>"><br><button>SAVE SETTINGS</button></form>
<p>Changes apply to new sessions; tonight's session is updated only if no gadget has been scanned yet.</p>
