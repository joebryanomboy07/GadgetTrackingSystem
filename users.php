<?php require 'boot.php';need('ADMIN');$m='';
if($_SERVER['REQUEST_METHOD']=='POST'){
 if(isset($_POST['toggle'])){q("UPDATE users SET status=IF(status='ACTIVE','INACTIVE','ACTIVE') WHERE user_id=? AND role='CHECKER'",[(int)$_POST['toggle']]);audit('Toggled monitor',$_POST['toggle']);}
 else{$u=trim($_POST['username']??'');$f=trim($_POST['full']??'');$p=$_POST['pw']??'';
  if(!preg_match('/^\w{3,30}$/',$u)||$f===''||strlen($p)<8)$m='<span class=err>Username 3-30 chars, name required, password 8+ chars.</span>';
  else try{q("INSERT INTO users(username,full_name,role,password)VALUES(?,?,'CHECKER',?)",[$u,$f,password_hash($p,PASSWORD_DEFAULT)]);audit('Created monitor',$u);$m='Created.';}catch(PDOException $x){$m='<span class=err>Username taken.</span>';}}}
head('Class Monitors');echo "<p class=ok>$m</p>";?>
<form method=post class=c><?=csrf_field()?><input name=username placeholder=Username required> <input name=full placeholder="Full name" required> <input name=pw type=password placeholder="Password (8+)" required> <button>Create Monitor</button></form>
<div class=t><table><tr><th>Username<th>Name<th>Status<th></tr><?php foreach(q("SELECT * FROM users WHERE role='CHECKER'")->fetchAll() as $r){?><tr><td><?=h($r['username'])?><td><?=h($r['full_name'])?><td><?=badge($r['status'])?><td><form method=post><?=csrf_field()?><button name=toggle value=<?=$r['user_id']?>><?=$r['status']=='ACTIVE'?'Deactivate':'Activate'?></button></form><?php }?></table></div>
