<?php require_once '../config.php';require_admin();
$all=svc_all($conn);$id=(int)($_GET['id']??0);$row=$all[$id]??null;$isNew=!$row;
$type=$row?$row['node_type']:(($_GET['new']??'')==='service'?'service':'category');
$defParent=$row?(int)$row['parent_id']:(int)($_GET['parent']??0);if($defParent&&(!isset($all[$defParent])||$all[$defParent]['node_type']!=='category'))$defParent=0;
$bad=$row?array_merge([$id],svc_descendants($conn,$id)):[]; // a node cannot be moved under itself
function cat_opts($all,$p,$d,$sel,$bad){$o='';foreach($all as $n)if((int)$n['parent_id']===$p&&$n['node_type']==='category'&&!in_array((int)$n['id'],$bad,true)){$o.='<option value="'.(int)$n['id'].'"'.((int)$n['id']===$sel?' selected':'').'>'.str_repeat('— ',$d).e($n['title']).'</option>'.cat_opts($all,(int)$n['id'],$d+1,$sel,$bad);}return $o;}
function depth_of($all,$id){$d=0;while($id&&isset($all[$id])&&$d<20){$d++;$id=(int)$all[$id]['parent_id'];}return $d;}
if($_SERVER['REQUEST_METHOD']==='POST'){csrf_check();
 $title=trim($_POST['title']??'');$desc=trim($_POST['description']??'');$par=(int)($_POST['parent_id']??0);$status=in_array($_POST['status']??'',['published','draft','hidden'],true)?$_POST['status']:'draft';
 $det=trim($_POST['details']??'');$feat=trim($_POST['features']??'');$req=trim($_POST['requirements']??'');$price=utf8_cut(trim($_POST['price']??''),60);$dur=utf8_cut(trim($_POST['duration']??''),60);
 $ic=icon_post();$ok=$title!==''&&($par===0||(isset($all[$par])&&$all[$par]['node_type']==='category'&&!in_array($par,$bad,true)&&depth_of($all,$par)<6));
 if(!$ok){flash('error','أدخل اسمًا صحيحًا واختر قسمًا أبًا صالحًا.');}
 else{$parv=$par?:null;$active=$status==='published'?1:0;$icon=$ic['icon']?:($row['icon']??($type==='category'?'layers':'circle-check'));$img=upload_image('image');
  if($isNew){$ord=(int)mysqli_fetch_assoc(mysqli_query($conn,'SELECT IFNULL(MAX(sort_order),0)+10 m FROM services'))['m'];$st=mysqli_prepare($conn,'INSERT INTO services(title,description,icon,icon_color,icon_size,image,parent_id,node_type,status,active,sort_order,details,features,requirements,price,duration) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
   mysqli_stmt_bind_param($st,'ssssisissiisssss',$title,$desc,$icon,$ic['color'],$ic['size'],$img,$parv,$type,$status,$active,$ord,$det,$feat,$req,$price,$dur);mysqli_stmt_execute($st);$id=mysqli_insert_id($conn);}
  else{$st=mysqli_prepare($conn,'UPDATE services SET title=?,description=?,icon=?,icon_color=?,icon_size=?,parent_id=?,status=?,active=?,details=?,features=?,requirements=?,price=?,duration=? WHERE id=?');
   mysqli_stmt_bind_param($st,'ssssiisisssssi',$title,$desc,$icon,$ic['color'],$ic['size'],$parv,$status,$active,$det,$feat,$req,$price,$dur,$id);mysqli_stmt_execute($st);
   if($img||$ic['remove']){remove_image($row['image']);$st=mysqli_prepare($conn,'UPDATE services SET image=? WHERE id=?');mysqli_stmt_bind_param($st,'si',$img,$id);mysqli_stmt_execute($st);}}
  flash('success','تم حفظ «'.$title.'».');redirect('services.php'.($par?'?parent='.$par:''));}
 $row=array_merge($row?:[],['title'=>$title,'description'=>$desc,'details'=>$det,'features'=>$feat,'requirements'=>$req,'price'=>$price,'duration'=>$dur,'status'=>$status]);$defParent=$par;}
$gv=function($k,$d='')use($row){return e($row[$k]??$d);};
$page_title=($isNew?'إضافة ':'تعديل ').($type==='category'?'قسم':'خدمة');include '../header.php';?>
<p><a href="services.php<?= $defParent?'?parent='.$defParent:'' ?>"><?= lc('arrow-right',14) ?> رجوع لإدارة الخدمات</a></p><h1><?= e($page_title) ?></h1>
<form method="post" enctype="multipart/form-data" class="panel"><input type="hidden" name="csrf" value="<?= csrf_token() ?>">
<div class="form-grid">
 <div><label>الاسم</label><input name="title" required value="<?= $gv('title') ?>"></div>
 <div><label>يتبع القسم</label><select name="parent_id"><option value="0">— قسم رئيسي (المستوى الأول) —</option><?= cat_opts($all,0,0,$defParent,$bad) ?></select></div>
 <div class="full"><label>وصف مختصر (يظهر في البطاقة)</label><textarea name="description" style="min-height:70px"><?= $gv('description') ?></textarea></div>
 <?php if($type==='service'): ?>
 <div class="full"><label>التفاصيل الكاملة</label><textarea name="details" style="min-height:140px"><?= $gv('details') ?></textarea></div>
 <div><label>المميزات (كل سطر ميزة)</label><textarea name="features" style="min-height:110px"><?= $gv('features') ?></textarea></div>
 <div><label>المتطلبات / الملفات المطلوبة (كل سطر عنصر)</label><textarea name="requirements" style="min-height:110px"><?= $gv('requirements') ?></textarea></div>
 <div><label>السعر (اختياري)</label><input name="price" value="<?= $gv('price') ?>" placeholder="مثال: ابتداءً من 50 ريال"></div>
 <div><label>مدة التنفيذ (اختياري)</label><input name="duration" value="<?= $gv('duration') ?>" placeholder="مثال: 2–3 أيام"></div>
 <?php endif; ?>
 <div><label>الحالة</label><select name="status"><?php foreach(['published'=>'منشور (يظهر للزوار)','draft'=>'مسودة (تظهر لك فقط)','hidden'=>'مخفي'] as $k=>$v): ?><option value="<?= $k ?>" <?= ($row['status']??'draft')===$k?'selected':'' ?>><?= $v ?></option><?php endforeach; ?></select></div>
 <div class="full file-input"><label>الأيقونة أو الشعار</label><?= icon_field($row?:['icon'=>$type==='category'?'layers':'circle-check'],'','services') ?></div>
</div>
<div class="actions" style="margin-top:14px"><button class="btn">حفظ</button><a class="btn secondary" href="services.php<?= $defParent?'?parent='.$defParent:'' ?>">إلغاء</a><?php if(!$isNew): ?><a class="btn secondary" href="../<?= e(svc_url($row)) ?>"><?= lc('eye',16) ?> معاينة الصفحة</a><?php endif; ?></div></form>
<?php include '../footer.php'; ?>
