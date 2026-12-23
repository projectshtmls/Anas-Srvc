<?php require_once 'config.php';
$id=(int)($_GET['id']??0);$all=svc_all($conn);$svc=$all[$id]??null;
if($svc&&$svc['node_type']==='category'&&svc_can_see($id,$conn))redirect('category.php?id='.$id);
if(!$svc||$svc['node_type']!=='service'||!svc_can_see($id,$conn)){http_response_code(404);$page_title='الخدمة غير موجودة';include 'header.php';echo '<div class="empty">الخدمة المطلوبة غير متاحة. <a href="services.php">العودة إلى الخدمات</a></div>';include 'footer.php';exit;}
$page_title=$svc['title'];include 'header.php';$crumbs=svc_crumbs($conn,$id);$live=svc_published_chain($id,$all);
$req='new_request.php?service='.$id;$feat=lines_list($svc['features']);$need=lines_list($svc['requirements']);?>
<nav class="crumbs" aria-label="مسار التنقل"><a href="services.php">الخدمات</a><?php foreach($crumbs as $i=>$c): ?><?= lc('chevron-left',14) ?><?php if($i<count($crumbs)-1): ?><a href="<?= e(svc_url($c)) ?>"><?= e($c['title']) ?></a><?php else: ?><span><?= e($c['title']) ?></span><?php endif; endforeach; ?></nav>
<section class="panel service-head"><?= icon_html($svc) ?><div><h1><?= e($svc['title']) ?> <?= pub_badge($svc['status']) ?></h1><p class="muted"><?= nl2br(e($svc['description'])) ?></p>
<div class="chips"><?php if(($svc['price']??'')!==''): ?><span class="chip"><?= lc('banknote',16) ?> السعر: <?= e($svc['price']) ?></span><?php endif; ?><?php if(($svc['duration']??'')!==''): ?><span class="chip"><?= lc('clock',16) ?> مدة التنفيذ: <?= e($svc['duration']) ?></span><?php endif; ?></div></div>
<?php if($live): ?><a class="btn" href="<?= e($req) ?>">اطلب الآن</a><?php else: ?><span class="muted">غير منشورة — الطلب غير متاح للزوار</span><?php endif; ?></section>
<div class="detail-grid">
<?php if(trim((string)$svc['details'])!==''): ?><section class="panel"><h2>تفاصيل الخدمة</h2><p><?= nl2br(e($svc['details'])) ?></p></section><?php endif; ?>
<?php if($feat): ?><section class="panel"><h2>المميزات</h2><ul class="icon-list"><?php foreach($feat as $l): ?><li><?= lc('circle-check',18,'#16a34a') ?><span><?= e($l) ?></span></li><?php endforeach; ?></ul></section><?php endif; ?>
<?php if($need): ?><section class="panel"><h2>المتطلبات والملفات المطلوبة</h2><ul class="icon-list"><?php foreach($need as $l): ?><li><?= lc('file-check',18,'#f29512') ?><span><?= e($l) ?></span></li><?php endforeach; ?></ul></section><?php endif; ?>
</div>
<?php include 'footer.php'; ?>
