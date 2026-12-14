<?php require 'boot.php';need('ADMIN');head('Audit Logs');?><div class=t><table><tr><th>When<th>User<th>Action<th>Details</tr><?php
foreach(q('SELECT a.*,u.username FROM audit_logs a LEFT JOIN users u USING(user_id) ORDER BY log_id DESC LIMIT 300')->fetchAll() as $r)echo '<tr><td>'.h($r['created_at']).'<td>'.h($r['username']).'<td>'.h($r['action']).'<td>'.h($r['description']);?></table></div>
