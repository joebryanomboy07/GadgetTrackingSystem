<?php require 'boot.php';need();
$today=date('Y-m-d');
$d=$_GET['d']??$today;
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$d)||!strtotime($d))$d=$today;
$s=($d===$today)?session_today():q('SELECT * FROM checking_sessions WHERE checking_date=?',[$d])->fetch();
$qq=trim($_GET['q']??'');
$f=$_GET['f']??'';
if(!in_array($f,['SURRENDERED','LATE','NOT'],true))$f='';
function gcls($rs){return $rs==='SURRENDERED'?'ok':($rs==='LATE'?'late':'miss');}
function glab($k){return $k==='ok'?'Surrendered':($k==='late'?'Late':'Not surrendered');}
head('Student Checklist');
?>
<style>
.sc{padding:14px 16px}
.sn{font-weight:700;font-size:16px}
.sn small{font-weight:400;color:var(--mut);margin-left:6px}
.gl{list-style:none;margin:8px 0 0;padding:0}
.gl li{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:6px 10px;padding:10px 0;border-top:1px solid var(--ln)}
.gn small{color:var(--mut)}
.nog{color:var(--mut);font-size:14px;margin-top:6px}
h3 .lg{display:block;font-weight:400;margin-top:2px}
.g.g3{grid-template-columns:repeat(3,1fr)}
.g.g3 .c{padding:10px;font-size:12px}
.g.g3 .c b{font-size:24px}
</style>
<form class=c>
 <input type=date name=d value="<?=h($d)?>">
 <input name=q placeholder="Search student name" value="<?=h($qq)?>">
 <select name=f><option value="">All statuses<?=opts(['SURRENDERED'=>'Surrendered','LATE'=>'Late','NOT'=>'Not surrendered'],$f)?></select>
 <button>Show</button> <a class=b href="checklist.php">Today</a>
</form>
<?php
if(!$s){echo '<div class=c>No checking session was held on '.h(date('F j, Y',strtotime($d))).'.</div>';exit;}
$st=q("SELECT student_id,complete_name,year_level,sex FROM students WHERE status='ACTIVE' AND complete_name LIKE ? ORDER BY year_level,complete_name",['%'.$qq.'%'])->fetchAll();
$rows=q("SELECT g.student_id,g.gadget_type,g.brand,g.model,g.color,r.status rs,r.checked_at FROM gadgets g LEFT JOIN checking_records r ON r.gadget_id=g.gadget_id AND r.session_id=? WHERE g.status='ACTIVE' ORDER BY g.gadget_type,g.brand",[$s['session_id']])->fetchAll();
$by=[];foreach($rows as $r)$by[$r['student_id']][]=$r;
$yr=['1ST_YEAR'=>[],'2ND_YEAR'=>[]];
$cnt=['1ST_YEAR'=>['ok'=>0,'late'=>0,'miss'=>0],'2ND_YEAR'=>['ok'=>0,'late'=>0,'miss'=>0]];
foreach($st as $x){
 $gl=$by[$x['student_id']]??[];$show=[];
 foreach($gl as $g){
  $k=gcls($g['rs']);$cnt[$x['year_level']][$k]++;
  if($f===''||($f==='SURRENDERED'&&$k==='ok')||($f==='LATE'&&$k==='late')||($f==='NOT'&&$k==='miss'))$show[]=$g;
 }
 if($f!==''&&!$show)continue;
 $yr[$x['year_level']][]=[$x,$show,count($gl)];
}
$tot=['ok'=>0,'late'=>0,'miss'=>0];
foreach($cnt as $c)foreach($c as $k=>$v)$tot[$k]+=$v;
echo '<div class=c>'.h(date('l, F j, Y',strtotime($d))).' &middot; scheduled '.tm($s['scheduled_time']).' &middot; deadline '.tm($s['deadline_time']).' '.badge($s['status']).'</div>';
echo '<div class="g g3"><div class="c s-ok">Surrendered<b>'.$tot['ok'].'</b></div><div class="c s-late">Late<b>'.$tot['late'].'</b></div><div class="c s-miss">Not surrendered<b>'.$tot['miss'].'</b></div></div>';
foreach($yr as $y=>$list){
 $c=$cnt[$y];
 echo '<h3>'.lbl($y).'<span class=lg>'.count($list).' students &middot; '.$c['ok'].' surrendered &middot; '.$c['late'].' late &middot; '.$c['miss'].' not surrendered</span></h3>';
 if(!$list){echo '<div class=c>No students found.</div>';continue;}
 foreach($list as $it){
  $x=$it[0];$show=$it[1];$n=$it[2];
  echo '<div class="c sc"><div class=sn>'.h($x['complete_name']).'<small>'.lbl($x['sex']).'</small></div>';
  if(!$n)echo '<div class=nog>No active gadgets registered</div>';
  else{
   echo '<ul class=gl>';
   foreach($show as $g){
    $k=gcls($g['rs']);
    echo '<li><span class=gn>'.lbl($g['gadget_type']).' &ndash; '.h($g['brand'].' '.$g['model']).' <small>'.h($g['color']).'</small></span><span class="bd bd-'.$k.'">'.glab($k).($k!=='miss'&&$g['checked_at']?' &middot; '.tm($g['checked_at']):'').'</span></li>';
   }
   echo '</ul>';
  }
  echo '</div>';
 }
}
