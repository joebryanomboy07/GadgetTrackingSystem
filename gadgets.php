<?php require 'boot.php';need('ADMIN');$m='';$T=['PHONE'=>'Phone','LAPTOP'=>'Laptop','TABLET'=>'Tablet'];
if($_SERVER['REQUEST_METHOD']=='POST'){
 if(isset($_POST['toggle'])){q("UPDATE gadgets SET status=IF(status='ACTIVE','INACTIVE','ACTIVE') WHERE gadget_id=?",[(int)$_POST['toggle']]);audit('Toggled gadget status',$_POST['toggle']);}
 else{$sid=(int)($_POST['student']??0);$ty=$_POST['type']??'';$f=[trim($_POST['brand']??''),trim($_POST['model']??''),trim($_POST['color']??'')];
  $ok=q("SELECT 1 FROM students WHERE student_id=? AND status='ACTIVE'",[$sid])->fetch();
  if(!$ok||!isset($T[$ty])||in_array('',$f,true)||max(array_map('mb_strlen',$f))>60)$m='<span class=err>Invalid input (student must be active; all fields required).</span>';
  elseif(!empty($_POST['id'])){q('UPDATE gadgets SET student_id=?,gadget_type=?,brand=?,model=?,color=? WHERE gadget_id=?',[$sid,$ty,...$f,(int)$_POST['id']]);audit('Edited gadget',$_POST['id']);$m='Updated.';}
  else{for($i=0;$i<5;$i++){try{q('INSERT INTO gadgets(student_id,gadget_type,brand,model,color,qr_code)VALUES(?,?,?,?,?,?)',[$sid,$ty,...$f,'GADGET-'.strtoupper(bin2hex(random_bytes(6)))]);break;}catch(PDOException $x){if($x->errorInfo[1]!=1062)throw $x;}}
   $id=$pdo->lastInsertId();audit('Registered gadget',"#$id");$m="Gadget registered. <a href='print.php?ids[]=$id'>Print QR code</a>";}}}
$e=q('SELECT * FROM gadgets WHERE gadget_id=?',[(int)($_GET['edit']??0)])->fetch()?:[];
head('Gadgets');echo "<p class=ok>$m</p>";?>
<form method=post class=c><?=csrf_field()?><input type=hidden name=id value="<?=h($e['gadget_id']??'')?>"><b style=font-size:16px>REGISTER GADGET</b> (QR is generated automatically)<br>Student<br><select name=student required><option value="">Select Student<?php foreach(q("SELECT student_id,complete_name FROM students WHERE status='ACTIVE' ORDER BY 2")->fetchAll() as $s)echo opts([$s['student_id']=>$s['complete_name']],$e['student_id']??'');?></select><br>Gadget Type<br><select name=type><?=opts($T,$e['gadget_type']??'')?></select><br>
Brand<br><input name=brand required value="<?=h($e['brand']??'')?>"><br>Model<br><input name=model required value="<?=h($e['model']??'')?>"><br>Color<br><input name=color required value="<?=h($e['color']??'')?>"><br><button>REGISTER GADGET</button></form>
<form class=c>Search: <input name=q value="<?=h($_GET['q']??'')?>"> <select name=t><option value="">All types<?=opts($T,$_GET['t']??'')?></select> <select name=st><option value="">Any status<?=opts(['ACTIVE'=>'Active','INACTIVE'=>'Inactive'],$_GET['st']??'')?></select> <button>Filter</button></form>
<form id=pf action=print.php><button>Print selected</button> <a class=b href="print.php?year=1ST_YEAR">All 1st Year</a> <a class=b href="print.php?year=2ND_YEAR">All 2nd Year</a> <a class=b href="print.php">All active</a></form>
<div class=t><table><tr><th><th>Student<th>Gadget<th>Color<th>QR<th>Status<th></tr><?php
$w=['(s.complete_name LIKE ? OR g.brand LIKE ? OR g.model LIKE ? OR g.color LIKE ? OR g.qr_code LIKE ?)'];$p=array_fill(0,5,'%'.($_GET['q']??'').'%');
if(!empty($_GET['t'])){$w[]='g.gadget_type=?';$p[]=$_GET['t'];}if(!empty($_GET['st'])){$w[]='g.status=?';$p[]=$_GET['st'];}
foreach(q('SELECT g.*,s.complete_name FROM gadgets g JOIN students s USING(student_id) WHERE '.implode(' AND ',$w).' ORDER BY s.complete_name',$p)->fetchAll() as $r){?>
<tr><td><input type=checkbox form=pf name=ids[] value=<?=$r['gadget_id']?>><td><?=h($r['complete_name'])?><td><?=$T[$r['gadget_type']].' '.h($r['brand'].' '.$r['model'])?><td><?=h($r['color'])?><td><?=h($r['qr_code'])?><td><?=badge($r['status'])?><td><a href="?edit=<?=$r['gadget_id']?>">Edit</a> <a href="history.php?q=<?=urlencode($r['qr_code'])?>">History</a> <form method=post style=display:inline><?=csrf_field()?><button name=toggle value=<?=$r['gadget_id']?>><?=$r['status']=='ACTIVE'?'Deactivate':'Activate'?></button></form><?php }?></table></div>
