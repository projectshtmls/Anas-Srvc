<?php require_once 'config.php';require_login();$msg='';
$reqs=svc_requestable($conn);$reqIds=array_map(fn($x)=>(int)$x['id'],$reqs);$allSvc=svc_all($conn);
$deps=[];$dq=mysqli_query($conn,'SELECT name FROM departments ORDER BY name');while($d=mysqli_fetch_assoc($dq))$deps[]=$d['name'];
$selected=(int)($_POST['service_id']??$_GET['service']??0);$quick=in_array($selected,$reqIds,true)&&($_SERVER['REQUEST_METHOD']!=='POST'||!empty($_POST['quick']));
$sv=$quick?$allSvc[$selected]:null;
if($_SERVER['REQUEST_METHOD']==='POST'){csrf_check();$service=(int)($_POST['service_id']??0);$subject=trim($_POST['subject']??'');$course=trim($_POST['course_name']??'');$spec=trim($_POST['specialization']??'');if($spec==='__other')$spec=trim($_POST['specialization_other']??'');$spec=utf8_cut($spec,150);$details=trim($_POST['details']??'');$deadline=trim($_POST['deadline']??'');
 $hasFile=false;if(isset($_FILES['attachments'])&&is_array($_FILES['attachments']['name']))foreach($_FILES['attachments']['name'] as $i=>$n)if($n&&$_FILES['attachments']['error'][$i]===UPLOAD_ERR_OK)$hasFile=true;
 if(!in_array($service,$reqIds,true))$msg='اختر خدمة متاحة.';
 elseif($quick){ // quick order from a service page: the service is pre-filled, only the homework file is required
  if(!$hasFile)$msg='أرفق ملف الواجب لإتمام الطلب.';
  else{$t=$allSvc[$service]['title'];if(strlen($subject)<3)$subject=$t;if(strlen($details)<15)$details='طلب خدمة «'.$t.'» — التفاصيل في الملف المرفق.';}}
 elseif(strlen($subject)<3||$course===''||strlen($details)<15)$msg='اكتب اسم الواجب والمادة وتفاصيل لا تقل عن 15 حرفًا.';
 if(!$msg){$st=mysqli_prepare($conn,'SELECT id,title FROM services WHERE id=? AND active=1');mysqli_stmt_bind_param($st,'i',$service);mysqli_stmt_execute($st);$svc=mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  if(!$svc)$msg='الخدمة المختارة غير متاحة.';
  else{$deadline_db=$deadline!==''?date('Y-m-d H:i:s',strtotime($deadline)):null;$code='EDU-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
   $st=mysqli_prepare($conn,'INSERT INTO service_requests(request_code,user_id,service_id,subject,course_name,specialization,details,deadline) VALUES(?,?,?,?,?,?,?,?)');mysqli_stmt_bind_param($st,'siisssss',$code,$_SESSION['user_id'],$service,$subject,$course,$spec,$details,$deadline_db);mysqli_stmt_execute($st);$id=mysqli_insert_id($conn);
   $upload_error=save_upload_files($conn,$id,'attachments','student');
   notify_new_request($id,$code,$svc['title'],$subject,$_SESSION['username'],$details);
   flash($upload_error?'error':'success','تم إرسال طلبك برقم '.$code.($upload_error?' — '.$upload_error:'، ويمكنك متابعة الردود من صفحة طلباتي.'));redirect('request.php?id='.$id);}}}
// remember the student's last specialization to pre-fill it
$last='';$lq=mysqli_prepare($conn,"SELECT specialization FROM service_requests WHERE user_id=? AND specialization<>'' ORDER BY id DESC LIMIT 1");mysqli_stmt_bind_param($lq,'i',$_SESSION['user_id']);mysqli_stmt_execute($lq);$lr=mysqli_fetch_assoc(mysqli_stmt_get_result($lq));if($lr)$last=$lr['specialization'];
$specSel=$_POST['specialization']??($last!==''?(in_array($last,$deps,true)?$last:'__other'):'');$specOther=$_POST['specialization_other']??($specSel==='__other'?$last:'');$ra=$quick?'':' required';
$page_title='طلب خدمة';include 'header.php';
$fileBlock='<div class="file-input'.($quick?' big':'').'"><label>'.lc('paperclip',16).' أرفق ملف الواجب هنا'.($quick?' (مطلوب)':'').' — يمكنك رفع أكثر من ملف، 10MB لكل ملف</label><input type="file" name="attachments[]" multiple'.($quick?' required':'').' accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.zip,.png,.jpg,.jpeg,.webp"></div>';?>
<div class="form-card"><h2><?= $quick?'اطلب الخدمة':'طلب خدمة' ?></h2>
<?php if($msg): ?><div class="alert error"><?= e($msg) ?></div><?php endif; ?>
<?php if($quick): $par=$allSvc[(int)$sv['parent_id']]['title']??''; ?><div class="selected-service"><?= icon_html($sv) ?><div style="flex:1;min-width:200px"><b><?= e($sv['title']) ?></b><div class="muted"><?= e($par) ?></div><div class="chips"><?php if(($sv['price']??'')!==''): ?><span class="chip"><?= lc('banknote',16) ?> <?= e($sv['price']) ?></span><?php endif; ?><?php if(($sv['duration']??'')!==''): ?><span class="chip"><?= lc('clock',16) ?> <?= e($sv['duration']) ?></span><?php endif; ?></div></div><a class="btn small secondary" href="new_request.php">تغيير الخدمة</a></div>
<p class="muted">تم تعبئة الخدمة تلقائيًا. كل ما عليك هو إرفاق ملف الواجب ثم إرسال الطلب.</p><?php else: ?><p class="muted">اكتب ما تحتاجه بوضوح، وارفق ملفات أو محاولاتك السابقة إن وجدت.</p><?php endif; ?>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= csrf_token() ?>">
<?php if($quick): ?><input type="hidden" name="quick" value="1"><input type="hidden" name="service_id" value="<?= (int)$selected ?>"><?= $fileBlock ?>
<details class="extra"><summary>معلومات إضافية (اختيارية)</summary><?php else: ?><div><label>الخدمة</label><select name="service_id" required><option value="">اختر الخدمة</option><?php foreach($reqs as $s): $par=$allSvc[(int)$s['parent_id']]['title']??''; ?><option value="<?= (int)$s['id'] ?>" <?= $selected===(int)$s['id']?'selected':'' ?>><?= e(($par?$par.' — ':'').$s['title']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
<div><label>التخصص</label><select name="specialization" id="spec" onchange="document.getElementById('specOther').style.display=this.value==='__other'?'block':'none'"><option value="">اختر تخصصك</option><?php foreach($deps as $dn): ?><option value="<?= e($dn) ?>" <?= $specSel===$dn?'selected':'' ?>><?= e($dn) ?></option><?php endforeach; ?><option value="__other" <?= $specSel==='__other'?'selected':'' ?>>تخصصي غير موجود في القائمة</option></select><input name="specialization_other" id="specOther" value="<?= e($specOther) ?>" style="display:<?= $specSel==='__other'?'block':'none' ?>;margin-top:8px" placeholder="اكتب اسم تخصصك"></div>
<div><label>اسم الواجب</label><input name="subject"<?= $ra ?> minlength="3" placeholder="مثال: واجب 2 – الدوال والمصفوفات"></div>
<div><label>المادة</label><input name="course_name"<?= $ra ?> placeholder="مثال: برمجة 1 / الإحصاء"></div>
<div><label>تفاصيل الطلب</label><textarea name="details"<?= $ra ?> placeholder="اشرح المطلوب، ما الذي حاولت القيام به، وأين واجهت صعوبة..."></textarea></div>
<div><label>الموعد المطلوب (اختياري)</label><input type="datetime-local" name="deadline"></div>
<?php if($quick): ?></details><?php else: ?><?= $fileBlock ?><?php endif; ?>
<button class="btn">إرسال الطلب</button></form></div><?php include 'footer.php'; ?>
