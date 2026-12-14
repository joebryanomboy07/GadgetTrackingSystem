<?php require 'boot.php';need('ADMIN');$m='';
if($_SERVER['REQUEST_METHOD']=='POST'){
 if(isset($_POST['del'])){$id=(int)$_POST['del'];$row=q('SELECT complete_name FROM students WHERE student_id=?',[$id])->fetch();
  if(!$row)$m='<span class=err>Student not found.</span>';
  else{$nm=h($row['complete_name']);$rec=(int)q('SELECT COUNT(*) FROM checking_records r JOIN gadgets g ON g.gadget_id=r.gadget_id WHERE g.student_id=?',[$id])->fetchColumn();
   if($rec>0)$m='<span class=err>Cannot delete '.$nm.': this student has '.$rec.' checking record(s). Use Deactivate instead to keep the history.</span>';
   else{$ng=q('DELETE FROM gadgets WHERE student_id=?',[$id])->rowCount();q('DELETE FROM students WHERE student_id=?',[$id]);audit('Deleted student',$row['complete_name'].' ('.$ng.' gadget(s) removed)');$m='Deleted '.$nm.($ng?' and '.$ng.' gadget(s)':'').'.';}}}
 elseif(isset($_POST['toggle'])){q("UPDATE students SET status=IF(status='ACTIVE','INACTIVE','ACTIVE') WHERE student_id=?",[(int)$_POST['toggle']]);audit('Toggled student status',$_POST['toggle']);}
 else{$n=trim($_POST['name']??'');$y=$_POST['year']??'';$x=$_POST['sex']??'';
  if($n===''||mb_strlen($n)>100||!in_array($y,['1ST_YEAR','2ND_YEAR'])||!in_array($x,['MALE','FEMALE']))$m='<span class=err>Invalid input.</span>';
  elseif(!empty($_POST['id'])){q('UPDATE students SET complete_name=?,year_level=?,sex=? WHERE student_id=?',[$n,$y,$x,(int)$_POST['id']]);audit('Edited student',$n);$m='Updated.';}
  else{q('INSERT INTO students(complete_name,year_level,sex)VALUES(?,?,?)',[$n,$y,$x]);audit('Registered student',$n);$m='Saved.';}}}
$e=q('SELECT * FROM students WHERE student_id=?',[(int)($_GET['edit']??0)])->fetch()?:[];
head('Students');echo "<p class=ok>$m</p>";?>
<form method=post class=c><?=csrf_field()?><input type=hidden name=id value="<?=h($e['student_id']??'')?>"><b style=font-size:16px>REGISTER STUDENT</b><br>
Complete Name<br><input name=name required maxlength=100 value="<?=h($e['complete_name']??'')?>"><br>Year Level<br><select name=year><?=opts(['1ST_YEAR'=>'1st Year','2ND_YEAR'=>'2nd Year'],$e['year_level']??'')?></select><br>Sex<br><select name=sex><?=opts(['MALE'=>'Male','FEMALE'=>'Female'],$e['sex']??'')?></select><br><button>REGISTER STUDENT</button></form>
<form class=c>Search: <input name=q value="<?=h($_GET['q']??'')?>"> <select name=y><option value="">All years<?=opts(['1ST_YEAR'=>'1st Year','2ND_YEAR'=>'2nd Year'],$_GET['y']??'')?></select> <select name=s><option value="">Any sex<?=opts(['MALE'=>'Male','FEMALE'=>'Female'],$_GET['s']??'')?></select> <button>Filter</button></form>
<div class=t><table><tr><th>Name<th>Year<th>Sex<th>Status<th></tr><?php
$w=['complete_name LIKE ?'];$p=['%'.($_GET['q']??'').'%'];foreach(['y'=>'year_level','s'=>'sex'] as $k=>$col)if(!empty($_GET[$k])){$w[]="$col=?";$p[]=$_GET[$k];}
foreach(q('SELECT s.*,(SELECT COUNT(*) FROM gadgets g WHERE g.student_id=s.student_id) ng FROM students s WHERE '.implode(' AND ',$w).' ORDER BY complete_name',$p)->fetchAll() as $r){?>
<tr><td><?=h($r['complete_name'])?><td><?=lbl($r['year_level'])?><td><?=lbl($r['sex'])?><td><?=badge($r['status'])?><td><a href="?edit=<?=$r['student_id']?>">Edit</a> <form method=post style=display:inline><?=csrf_field()?><button name=toggle value=<?=$r['student_id']?>><?=$r['status']=='ACTIVE'?'Deactivate':'Activate'?></button></form> <form method=post style=display:inline onsubmit="return confirm(this.dataset.m)" data-m="<?=h('Permanently delete '.$r['complete_name'].'?'.($r['ng']?' Their '.$r['ng'].' registered gadget(s) will also be deleted.':'').' This cannot be undone. To just hide the student, use Deactivate instead.')?>"><?=csrf_field()?><button name=del value=<?=$r['student_id']?> style="background:#dc2626">Delete</button></form><?php }?></table></div>
