<?php
// Lucide icons (local SVG files in assets/lucide/) rendered with CSS masks so colour and size are controllable.
function lc_valid($name) { $n = preg_replace('/[^a-z0-9-]/', '', strtolower((string)$name)); return ($n !== '' && is_file(__DIR__ . '/../assets/lucide/' . $n . '.svg')) ? $n : null; }
function lc($name, $size = 20, $color = null, $cls = '') {
    global $root_prefix; $n = lc_valid($name) ?: 'circle';
    $u = e(($root_prefix ?? '') . 'assets/lucide/' . $n . '.svg'); $size = max(12, min(96, (int)$size));
    $col = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string)$color) ? 'color:' . $color . ';' : '';
    return '<i class="lc ' . e($cls) . '" aria-hidden="true" style="width:' . $size . 'px;height:' . $size . 'px;' . $col . '-webkit-mask-image:url(' . $u . ');mask-image:url(' . $u . ')"></i>';
}
// Icon box: uploaded image if present, otherwise the chosen Lucide icon (row needs icon / icon_color / icon_size / image).
function icon_html($row, $dir = 'services') {
    global $root_prefix; $size = (int)($row['icon_size'] ?? 28) ?: 28; $has = !empty($row['image']);
    $in = $has ? '<img loading="lazy" decoding="async" src="' . e(($root_prefix ?? '') . 'assets/' . $dir . '/' . basename($row['image'])) . '" alt="">' : lc($row['icon'] ?? 'circle', $size, $row['icon_color'] ?? null);
    return '<div class="service-icon' . ($has ? ' has-img' : '') . '" style="--box:' . ($size + 28) . 'px">' . $in . '</div>';
}
// Validated icon fields from a POST (field names get an optional prefix so several pickers can share one form).
function icon_post($p = '') {
    $col = trim($_POST[$p . 'icon_color'] ?? '');
    return ['icon' => lc_valid($_POST[$p . 'icon'] ?? '') ?: null,
            'color' => preg_match('/^#[0-9a-fA-F]{6}$/', $col) ? $col : null,
            'size' => max(16, min(48, (int)($_POST[$p . 'icon_size'] ?? 28) ?: 28)),
            'remove' => !empty($_POST[$p . 'remove_image'])];
}
// Admin icon picker (search + preview + colour + size + custom image upload). Enhanced by assets/icon-picker.js.
function icon_field($row, $p = '', $dir = 'services') {
    $icon = lc_valid($row['icon'] ?? '') ?: 'circle'; $color = (string)($row['icon_color'] ?? ''); $size = (int)($row['icon_size'] ?? 28) ?: 28;
    ob_start(); ?>
<div class="icon-field" data-dir="<?= e($dir) ?>">
 <div class="if-preview"><?= icon_html(['icon' => $icon, 'icon_color' => $color, 'icon_size' => $size, 'image' => $row['image'] ?? ''], $dir) ?></div>
 <div class="if-ctrl">
  <input type="hidden" name="<?= e($p) ?>icon" value="<?= e($icon) ?>"><input type="hidden" name="<?= e($p) ?>icon_color" value="<?= e($color) ?>">
  <button type="button" class="btn small secondary if-open">اختيار أيقونة</button>
  <label class="if-line">اللون <input type="color" class="if-color" value="<?= e($color ?: '#133551') ?>"> <button type="button" class="btn small secondary if-color-reset">افتراضي</button></label>
  <label class="if-line">الحجم <input type="range" min="16" max="48" name="<?= e($p) ?>icon_size" value="<?= $size ?>"> <span class="if-size"><?= $size ?></span>px</label>
  <label class="if-line">أو ارفع شعارًا مخصصًا <input type="file" name="<?= e($p) ?>image" accept=".png,.jpg,.jpeg,.webp"></label>
  <?php if (!empty($row['image'])): ?><label class="if-line"><input type="checkbox" name="<?= e($p) ?>remove_image" value="1" style="width:auto"> حذف الصورة المخصصة والعودة للأيقونة</label><?php endif; ?>
 </div>
 <div class="if-pop" hidden><input type="search" class="if-search" placeholder="ابحث عن أيقونة (بالعربية أو الإنجليزية)"><div class="if-grid"></div></div>
</div>
<?php return ob_get_clean();
}
