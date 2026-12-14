<?php require 'boot.php';need();$m='';
if($_SERVER['REQUEST_METHOD']=='POST'){$r=q('SELECT password FROM users WHERE user_id=?',[user()['id']])->fetchColumn();
 if(!password_verify($_POST['old']??'',$r)||strlen($_POST['new']??'')<8)$m='<span class=err>Wrong current password or new password under 8 chars.</span>';
 else{q('UPDATE users SET password=? WHERE user_id=?',[password_hash($_POST['new'],PASSWORD_DEFAULT),user()['id']]);audit('Changed password');$m='Password changed.';}}
head('Profile: '.user()['name']);echo "<p class=ok>$m</p>";?>
<form method=post class=c><?=csrf_field()?><input type=password name=old placeholder="Current password" required><br><input type=password name=new placeholder="New password (8+)" required><br><button>Change Password</button></form>
