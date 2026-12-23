<?php require_once '../config.php';require_admin();
$parent=(int)($_GET['parent']??0);$all=svc_all($conn);if($parent&&(!isset($all[$parent])||$all[$parent]['node_type']!=='category'))$parent=0;
function norm_sort($conn,$par){$q=mysqli_query($conn,'SELECT id FROM services WHERE '.($par?'parent_id='.(int)$par:'parent_id IS NULL').' ORDER BY sort_order,id');$n=10;while($r=mysqli_fetch_assoc($q)){mysqli_query($conn,'UPDATE services SET sort_order='.$n.' WHERE id='.(int)$r['id']);$n+=10;}}
function rm_node($conn,$id){$o=mysqli_fetch_assoc(mysqli_query($conn,'SELECT image FROM services WHERE id='.(int)$id));remove_image($o['image']??null);}
if($_SERVER['REQUEST_METHOD']==='POST'){csrf_check();$id=(int)($_POST['id']??0);$n=$all[$id]??null;
 if(isset($_POST['save_page'])){$st=mysqli_prepare($conn,'INSERT INTO site_settings(k,v) VALUES(?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)');foreach(['services_title','services_sub'] as $k){$v=trim($_POST[$k]??'');mysqli_stmt_bind_param($st,'ss',$k,$v);mysqli_stmt_execute($st);}flash('success','تم حفظ عنوان صفحة الخدمات.');}
 elseif($n&&isset($_POST['status'])&&in_array($_POST['status'],['published','draft','hidden'],true)){$s=$_POST['status'];$st=mysqli_prepare($conn,'UPDATE services SET status=?,active=? WHERE id=?');$a=$s==='published'?1:0;mysqli_stmt_bind_param($st,'sii',$s,$a,$id);mysqli_stmt_execute($st);flash('success','تم تغيير حالة «'.$n['title'].'» إلى '.pub_label($s).'.');}
 elseif($n&&(isset($_POST['up'])||isset($_POST['down']))){norm_sort($conn,(int)$n['parent_id']);$sib=[];$q=mysqli_query($conn,'SELECT id,sort_order FROM services WHERE '.($n['parent_id']?'parent_id='.(int)$n['parent_id']:'parent_id IS NULL').' ORDER BY sort_order,id');while($r=mysqli_fetch_assoc($q))$sib[]=$r;foreach($sib as $i=>$r)if((int)$r['id']===$id){$j=isset($_POST['up'])?$i-1:$i+1;if(isset($sib[$j])){mysqli_query($conn,'UPDATE services SET sort_order='.(int)$sib[$j]['sort_order'].' WHERE id='.$id);mysqli_query($conn,'UPDATE services SET sort_order='.(int)$r['sort_order'].' WHERE id='.(int)$sib[$j]['id']);}break;}}
 elseif($n&&isset($_POST['delete'])){$ids=array_merge([$id],svc_descendants($conn,$id));$in=implode(',',array_map('intval',$ids));$used=(int)mysqli_fetch_assoc(mysqli_query($conn,'SELECT COUNT(*) c FROM service_requests WHERE service_id IN('.$in.')'))['c'];
  if($used){flash('error','لا يمكن حذف «'.$n['title'].'» لأن عليها '.$used.' طلب/طلبات. أخفِها بدل الحذف.');}else{foreach($ids as $x)rm_node($conn,$x);mysqli_query($conn,'DELETE FROM services WHERE id IN('.$in.')');flash('success','تم حذف «'.$n['title'].'» وما تحتها.');}}
 redirect('services.php'.($parent?'?parent='.$parent:''));}
$rows=[];foreach($all as $x)if((int)$x['parent_id']===$parent)$rows[]=$x;
$page_title='إدارة الخدمات';include '../header.php';$crumbs=$parent?svc_crumbs($conn,$parent):[];$cur=$parent?$all[$parent]:null;?>
<div class="admin-banner"><?= lc('info',16) ?> هذه هي صفحة الخدمات نفسها كما يراها الزوار، مع أدوات التعديل. ابدأ بالأقسام الرئيسية، وادخل أي قسم لإدارة فروعه.<a class="btn small secondary" href="../<?= $cur?e(svc_url($cur)):'services.php' ?>"><?= lc('eye',15) ?> معاينة كزائر</a></div>
<nav class="crumbs" aria-label="مسار التنقل"><a href="services.php">الخدمات</a><?php foreach($crumbs as $c): ?><?= lc('chevron-left',14) ?><a href="services.php?parent=<?= (int)$c['id'] ?>"><?= e($c['title']) ?></a><?php endforeach; ?></nav>
<?php if($cur): ?><section class="panel service-head"><?= icon_html($cur) ?><div><h1><?= e($cur['title']) ?> <?= pub_badge($cur['status']) ?></h1><p class="muted"><?= nl2br(e($cur['description'])) ?></p></div><a class="btn" href="service_edit.php?id=<?= (int)$cur['id'] ?>"><?= lc('pencil',16) ?> تعديل هذا القسم</a></section>
<?php else: ?><div class="section-head"><div><h1><?= e(tok($S['services_title'])) ?></h1><p class="muted"><?= e(tok($S['services_sub'])) ?></p></div></div>
<details class="extra" style="margin-top:12px"><summary><?= lc('pencil',15) ?> تعديل عنوان ووصف الصفحة</summary><form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><div class="form-grid" style="margin-top:10px"><div><label>العنوان</label><input name="services_title" value="<?= e($S['services_title']) ?>"></div><div><label>الوصف</label><input name="services_sub" value="<?= e($S['services_sub']) ?>"></div></div><button class="btn small" name="save_page" style="margin-top:10px">حفظ</button></form></details><?php endif; ?>
<div class="cards cards-auto" style="margin-top:18px">
<?php foreach($rows as $x): $isCat=$x['node_type']==='category';$kids=$isCat?count(svc_descendants($conn,(int)$x['id'])):0; ?>
<div class="card node-card admin-card<?= $x['status']!=='published'?' is-draft':'' ?>">
 <div class="node-main"><span class="badge <?= $isCat?'cat':'svc' ?>"><?= $isCat?'قسم':'خدمة' ?></span> <?= pub_badge($x['status']) ?><?= icon_html($x) ?><h3><?= e($x['title']) ?></h3><p class="muted"><?= e(short_text($x['description'],110)) ?></p></div>
 <form method="post" class="node-foot admin-tools"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
  <div class="at-row"><?php if($isCat): ?><a class="btn small" href="services.php?parent=<?= (int)$x['id'] ?>"><?= lc('folder-open',15) ?> فتح الفروع (<?= $kids ?>)</a><?php endif; ?><a class="btn small secondary" href="service_edit.php?id=<?= (int)$x['id'] ?>"><?= lc('pencil',15) ?> تعديل</a></div>
  <div class="at-row"><select name="status" onchange="this.form.submit()" aria-label="الحالة"><?php foreach(['published','draft','hidden'] as $st): ?><option value="<?= $st ?>" <?= $x['status']===$st?'selected':'' ?>><?= pub_label($st) ?></option><?php endforeach; ?></select>
   <button class="icon-btn" name="up" title="تقديم"><?= lc('arrow-right',16) ?></button><button class="icon-btn" name="down" title="تأخير"><?= lc('arrow-left',16) ?></button>
   <a class="icon-btn" href="../<?= e(svc_url($x)) ?>" title="معاينة"><?= lc('eye',16) ?></a>
   <button class="icon-btn danger" name="delete" title="حذف" onclick="return confirm('حذف هذا العنصر وكل ما تحته؟')"><?= lc('trash-2',16) ?></button></div>
 </form></div>
<?php endforeach; ?>
<?php if($parent): ?><a class="card add-card" href="service_edit.php?new=category&parent=<?= $parent ?>"><?= lc('folder-plus',30) ?><span>إضافة قسم فرعي</span></a><a class="card add-card" href="service_edit.php?new=service&parent=<?= $parent ?>"><?= lc('plus',30) ?><span>إضافة خدمة فرعية</span></a>
<?php else: ?><a class="card add-card" href="service_edit.php?new=category&parent=0"><?= lc('folder-plus',30) ?><span>إضافة قسم رئيسي جديد</span></a><?php endif; ?>
</div>
<?php if(!$rows): ?><div class="empty" style="margin-top:14px">لا توجد عناصر هنا بعد — استخدم البطاقة المنقّطة للإضافة.</div><?php endif; ?>
<?php include '../footer.php'; ?>
