<?php require_once 'config.php';
$id=(int)($_GET['id']??0);$all=svc_all($conn);$cat=$all[$id]??null;
if($cat&&$cat['node_type']==='service'&&svc_can_see($id,$conn))redirect('service.php?id='.$id);
if(!$cat||$cat['node_type']!=='category'||!svc_can_see($id,$conn)){http_response_code(404);$page_title='القسم غير موجود';include 'header.php';echo '<div class="empty">القسم المطلوب غير متاح. <a href="services.php">العودة إلى الخدمات</a></div>';include 'footer.php';exit;}
$page_title=$cat['title'];include 'header.php';$crumbs=svc_crumbs($conn,$id);$nodes=svc_children($conn,$id);?>
<nav class="crumbs" aria-label="مسار التنقل"><a href="services.php">الخدمات</a><?php foreach($crumbs as $i=>$c): ?><?= lc('chevron-left',14) ?><?php if($i<count($crumbs)-1): ?><a href="<?= e(svc_url($c)) ?>"><?= e($c['title']) ?></a><?php else: ?><span><?= e($c['title']) ?></span><?php endif; endforeach; ?></nav>
<section class="panel service-head"><?= icon_html($cat) ?><div><h1><?= e($cat['title']) ?> <?= pub_badge($cat['status']) ?></h1><p class="muted"><?= nl2br(e($cat['description'])) ?></p></div></section>
<?php if($nodes): ?><div class="cards cards-auto" style="margin-top:22px"><?php foreach($nodes as $s): include __DIR__.'/lib/node_card.php'; endforeach; ?></div><?php else: ?><div class="empty" style="margin-top:22px">لا توجد خدمات داخل هذا القسم حاليًا.</div><?php endif; ?>
<?php include 'footer.php'; ?>
