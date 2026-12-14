<?php require 'boot.php';need();head('Checking History');$qq=$_GET['q']??'';?>
<form class=c>Student / gadget / QR: <input name=q value="<?=h($qq)?>"> <input type=date name=d value="<?=h($_GET['d']??'')?>"> <button>Filter</button></form>
<div class=t><table><tr><th>Date<th>Student<th>Gadget<th>Time<th>Status<th>By</tr><?php
$w=['(st.complete_name LIKE ? OR g.brand LIKE ? OR g.model LIKE ? OR g.qr_code LIKE ?)'];$p=array_fill(0,4,"%$qq%");if(!empty($_GET['d'])){$w[]='s.checking_date=?';$p[]=$_GET['d'];}
foreach(q('SELECT s.checking_date,st.complete_name,g.gadget_type,g.brand,g.model,r.checked_at,r.status,u.full_name FROM checking_records r JOIN checking_sessions s USING(session_id) JOIN gadgets g USING(gadget_id) JOIN students st USING(student_id) LEFT JOIN users u ON u.user_id=r.checked_by WHERE '.implode(' AND ',$w).' ORDER BY s.checking_date DESC,r.record_id DESC LIMIT 500',$p)->fetchAll() as $r)
echo '<tr><td>'.$r['checking_date'].'<td>'.h($r['complete_name']).'<td>'.lbl($r['gadget_type']).' '.h($r['brand'].' '.$r['model']).'<td>'.tm($r['checked_at']).'<td>'.badge($r['status']).'<td>'.h($r['full_name']);?></table></div>
