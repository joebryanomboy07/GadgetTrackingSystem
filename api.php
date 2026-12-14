<?php require 'boot.php';need();header('Content-Type: application/json');$s=session_today();$qr=trim($_POST['qr']??'');
$g=q('SELECT g.*,s.complete_name,s.year_level,s.sex,s.status ss FROM gadgets g JOIN students s USING(student_id) WHERE g.qr_code=?',[$qr])->fetch();
if(!$g){echo json_encode(['r'=>'NOTFOUND']);exit;}
$i=['name'=>$g['complete_name'],'year'=>lbl($g['year_level']),'sex'=>lbl($g['sex']),'type'=>lbl($g['gadget_type']),'brand'=>$g['brand'],'model'=>$g['model'],'color'=>$g['color'],'qr'=>$g['qr_code']];
audit('Scanned QR',$qr);
if($g['status']!='ACTIVE'||$g['ss']!='ACTIVE'){echo json_encode(['r'=>'INACTIVE']);exit;}
$r=q('SELECT r.*,u.full_name mon FROM checking_records r LEFT JOIN users u ON u.user_id=r.checked_by WHERE session_id=? AND gadget_id=?',[$s['session_id'],$g['gadget_id']])->fetch();
if($r){echo json_encode(['r'=>'ALREADY','g'=>$i,'time'=>tm($r['checked_at']),'status'=>$r['status'],'by'=>$r['mon']]);exit;}
if($s['status']!='OPEN'){echo json_encode(['r'=>'CLOSED']);exit;}
if(($_POST['act']??'')!='confirm'){echo json_encode(['r'=>'FOUND','g'=>$i,'status'=>'NOT CHECKED']);exit;}
$st=date('H:i:s')<=$s['deadline_time']?'SURRENDERED':'LATE';
try{q('INSERT INTO checking_records(session_id,gadget_id,checked_by,checked_at,status)VALUES(?,?,?,NOW(),?)',[$s['session_id'],$g['gadget_id'],user()['id'],$st]);}catch(PDOException $x){echo json_encode(['r'=>'CLOSED']);exit;}
audit('Confirmed surrender',"$qr $st");echo json_encode(['r'=>'DONE','g'=>$i,'time'=>tm('now'),'status'=>$st,'by'=>user()['name']]);
