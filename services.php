<?php $page_title='الخدمات';include 'header.php';$nodes=svc_children($conn,0);?>
<div class="section-head"><div><h1><?= e(tok($S['services_title'])) ?></h1><p class="muted"><?= e(tok($S['services_sub'])) ?></p></div></div>
<?php if($nodes): ?><div class="cards cards-auto" style="margin-top:18px"><?php foreach($nodes as $s): include __DIR__.'/lib/node_card.php'; endforeach; ?></div><?php else: ?><div class="empty">لا توجد خدمات منشورة حاليًا.</div><?php endif; ?>
<?php include 'footer.php'; ?>
