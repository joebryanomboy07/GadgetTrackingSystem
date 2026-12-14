<?php require 'boot.php';need('ADMIN');$w="g.status='ACTIVE'";$p=[];
if(!empty($_GET['ids'])){$w='g.gadget_id IN ('.implode(',',array_map('intval',(array)$_GET['ids'])).')';}
elseif(!empty($_GET['year'])){$w.=' AND s.year_level=?';$p=[$_GET['year']];}
$rows=q("SELECT g.*,s.complete_name FROM gadgets g JOIN students s USING(student_id) WHERE $w ORDER BY s.complete_name",$p)->fetchAll();audit('Printed QR codes',count($rows).' labels');?>
<!doctype html><meta charset=utf-8><meta name=viewport content="width=device-width,initial-scale=1"><title>QR Labels</title><style>body{font:14px system-ui;margin:10px}.l{display:inline-block;width:280px;border:2px solid #000;padding:10px;margin:6px;text-align:center;vertical-align:top;page-break-inside:avoid}.q{display:flex;justify-content:center}@media print{.np{display:none}}</style>
<button class=np onclick=print()>Print</button> <a class=np href=gadgets.php>Back</a><br>
<?php foreach($rows as $r){?><div class=l><b>GADGET QR CODE</b><div class=q data-c="<?=h($r['qr_code'])?>"></div><p>Gadget ID:<br><b><?=h($r['qr_code'])?></b></p><p>Student:<br><b><?=h($r['complete_name'])?></b><br><?=lbl($r['gadget_type'])?><br><?=h($r['brand'].' '.$r['model'])?><br>Color: <?=h($r['color'])?></p><i>Scan this QR code during nightly gadget checking.</i><br><a class=np download="<?=h($r['qr_code'])?>.png">Download PNG</a></div><?php }?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script><script>
document.querySelectorAll('.q').forEach(e=>new QRCode(e,{text:e.dataset.c,width:220,height:220,correctLevel:QRCode.CorrectLevel.M}));
setTimeout(()=>document.querySelectorAll('.l').forEach(l=>{const c=l.querySelector('canvas');if(c)l.querySelector('a').href=c.toDataURL('image/png')}),400);</script>
