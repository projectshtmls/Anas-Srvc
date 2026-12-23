</main><footer><div class="container site-footer">
<div><div class="brand"><img loading="lazy" decoding="async" class="brand-logo" src="<?= site_img('logo_icon','logo-icon.png') ?>" alt=""><span><b><?= e($site_name) ?></b></span></div><p class="muted"><?= nl2br(e($S['footer_text'])) ?></p></div>
<div><h4>الخدمات</h4><p class="muted"><?php foreach (array_slice(svc_children($conn, 0), 0, 6) as $x): ?><a class="foot-link" href="<?= $root_prefix . e(svc_url($x)) ?>"><?= e($x['title']) ?></a><br><?php endforeach; ?></p></div>
<div><h4>تواصل معنا</h4><p class="muted"><a class="foot-link" href="tel:+<?= e($site_phone_intl) ?>" dir="ltr"><?= lc('phone', 15) ?> <?= e($site_phone) ?></a><br><a class="foot-link" href="mailto:<?= e($site_email) ?>"><?= lc('mail', 15) ?> <?= e($site_email) ?></a><br>متاحون لخدمتك دائمًا</p></div>
</div><div class="container footer-inner"><span>© <?= date('Y') ?> <?= e($site_name) ?></span><span>صُمم باحتراف لخدمة الطلاب والمشاريع الرقمية</span></div>
<a class="wa-float" href="https://wa.me/<?= e($site_phone_intl) ?>" target="_blank" rel="noopener" aria-label="واتساب"><?= lc('message-circle', 26) ?></a>
</footer></div><script src="<?= $root_prefix ?>assets/app.js" defer></script><script src="<?= $root_prefix ?>assets/icon-picker.js" defer></script></body></html>
