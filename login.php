<?php require 'boot.php';$m='';
if($_SERVER['REQUEST_METHOD']=='POST'){check_csrf();
 if(($_SESSION['fail']??0)>=5&&time()-($_SESSION['ft']??0)<300)$m='Too many attempts. Wait 5 minutes.';
 else{$u=q('SELECT * FROM users WHERE username=? AND status="ACTIVE"',[trim($_POST['username']??'')])->fetch();
  if($u&&password_verify($_POST['password']??'',$u['password'])){session_regenerate_id(true);$_SESSION['u']=['id'=>$u['user_id'],'name'=>$u['full_name'],'role'=>$u['role']];$_SESSION['fail']=0;audit('Login');header('Location: index.php');exit;}
  $_SESSION['fail']=($_SESSION['fail']??0)+1;$_SESSION['ft']=time();$m='Invalid username or password.';}}
?><!doctype html><meta charset=utf-8><meta name=viewport content="width=device-width,initial-scale=1"><title>Login - <?=h(setting('system_name'))?></title>
<style>*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;background:linear-gradient(135deg,#0f172a,#1e3a8a);font:16px system-ui,sans-serif;padding:16px}.box{background:#fff;border-radius:18px;padding:28px;width:100%;max-width:380px;box-shadow:0 20px 50px #0006}h1{margin:0 0 4px;font-size:22px}p.s{margin:0 0 14px;color:#64748b;font-size:14px}input{width:100%;padding:13px;margin:6px 0;border:1px solid #cbd5e1;border-radius:10px;font:inherit}button{width:100%;padding:13px;margin-top:10px;background:#2563eb;color:#fff;border:0;border-radius:10px;font:inherit;font-weight:600;cursor:pointer}.e{color:#b91c1c;font-size:14px;min-height:18px}</style>
<div class=box><h1><?=h(setting('system_name'))?></h1><p class=s>Class gadget checking. Authorized class monitors and administrators only.</p><div class=e><?=h($m)?></div>
<form method=post><?=csrf_field()?><input name=username placeholder=Username autocomplete=username required autofocus><input name=password type=password placeholder=Password autocomplete=current-password required><button>Log in</button></form></div>
