<?php require 'boot.php';need();$u=user();$s=session_today();
$c=q("SELECT status,COUNT(*) FROM checking_records WHERE session_id=? GROUP BY status",[$s['session_id']])->fetchAll(PDO::FETCH_KEY_PAIR);
$tot=(int)q("SELECT COUNT(*) FROM gadgets g JOIN students s USING(student_id) WHERE g.status='ACTIVE' AND s.status='ACTIVE'")->fetchColumn();
$ok=(int)($c['SURRENDERED']??0);$la=(int)($c['LATE']??0);$mi=(int)($c['MISSED']??0);$left=max(0,$tot-$ok-$la-$mi);
$done=$ok+$la;$pct=$tot?round(100*$done/$tot):0;
function card($l,$v,$k=''){echo "<div class='c $k'>".h($l)."<b>".h($v)."</b></div>";}
function bars($d){$mx=max(1,max($d?:[0]));foreach($d as $l=>$v)echo '<div class=br><span>'.h($l).'</span><div class=bt><i style="width:'.round(100*$v/$mx).'%"></i></div><b>'.(int)$v.'</b></div>';}
$hr=(int)date('G');$greet=$hr<12?'Good morning':($hr<18?'Good afternoon':'Good evening');
head($u['role']==='ADMIN'?'Admin Dashboard':$greet.', '.$u['name']);
echo '<div class=c><div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:6px"><span>Tonight\'s checking</span><span>'.tm($s['scheduled_time']).' &rarr; deadline '.tm($s['deadline_time']).' '.badge($s['status']).'</span></div><div class=pg style="margin:10px 0 6px"><i style="width:'.$pct.'%"></i></div><b style="font-size:20px">'.$done.' / '.$tot.' checked ('.$pct.'%)</b></div>';
echo '<div class=g>';card('Surrendered',$ok,'s-ok');card('Late',$la,'s-late');card('Missed',$mi,'s-miss');card('Not checked',$left,'s-nc');echo '</div>';
if($u['role']!=='ADMIN'){echo '<a class="b big" href=scan.php>SCAN GADGET</a><a class=b href=checklist.php>View checking status</a> <a class=b href=history.php>History</a>';exit;}
$st=q("SELECT COUNT(*) t,SUM(year_level='1ST_YEAR') y1,SUM(year_level='2ND_YEAR') y2,SUM(sex='MALE') m,SUM(sex='FEMALE') f FROM students WHERE status='ACTIVE'")->fetch();
$gt=q("SELECT gadget_type,COUNT(*) FROM gadgets WHERE status='ACTIVE' GROUP BY 1")->fetchAll(PDO::FETCH_KEY_PAIR);
echo '<div class=g>';card('Students',(int)$st['t']);card('1st Year',(int)$st['y1']);card('2nd Year',(int)$st['y2']);card('Male',(int)$st['m']);card('Female',(int)$st['f']);
card('Gadgets',$tot);card('Phones',$gt['PHONE']??0);card('Laptops',$gt['LAPTOP']??0);card('Tablets',$gt['TABLET']??0);echo '</div>';
echo '<div class=two><div class=c><h3 style="margin-top:0">Gadget types</h3>';bars(['Phones'=>$gt['PHONE']??0,'Laptops'=>$gt['LAPTOP']??0,'Tablets'=>$gt['TABLET']??0]);
echo '</div><div class=c><h3 style="margin-top:0">Students by year and sex</h3>';bars(['1st Year'=>(int)$st['y1'],'2nd Year'=>(int)$st['y2'],'Male'=>(int)$st['m'],'Female'=>(int)$st['f']]);echo '</div></div>';
$rows=array_reverse(q("SELECT s.checking_date d,SUM(r.status='SURRENDERED') a,SUM(r.status='LATE') b,SUM(r.status='MISSED') c,COUNT(*) n FROM checking_sessions s JOIN checking_records r USING(session_id) GROUP BY s.session_id ORDER BY d DESC LIMIT 7")->fetchAll());
echo '<div class=c><h3 style="margin-top:0">Checking history (last 7 sessions)</h3>';
if(!$rows)echo '<p>No completed sessions yet.</p>';
else{$mx=1;foreach($rows as $r)$mx=max($mx,(int)$r['n']);
 echo '<div class=cols>';
 foreach($rows as $r){$n=(int)$r['n'];$px=max(6,round(150*$n/$mx));
  echo '<div class=col><div class=stk style="height:'.$px.'px"><i class=sm style="height:'.round(100*$r['c']/$n).'%"></i><i class=sl style="height:'.round(100*$r['b']/$n).'%"></i><i class=sa style="height:'.round(100*$r['a']/$n).'%"></i></div>'.h(date('M j',strtotime($r['d']))).'</div>';}
 echo '</div><div class=lg><i style="background:var(--ok)"></i>Surrendered<i style="background:var(--late)"></i>Late<i style="background:var(--miss)"></i>Missed</div>';}
echo '</div>';
if($rows){echo '<h3>Surrender rate by session</h3><div class=t><table><tr><th>Date<th>Surrendered<th>Late<th>Missed<th>Rate</tr>';
 foreach(array_reverse($rows) as $r)echo '<tr><td>'.h($r['d']).'<td>'.(int)$r['a'].'<td>'.(int)$r['b'].'<td>'.(int)$r['c'].'<td>'.round(100*$r['a']/$r['n']).'%';
 echo '</table></div>';}
