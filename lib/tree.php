<?php
// Services tree helpers. A node is either a 'category' (container) or a 'service' (detail page, requestable).
function can_preview() { return function_exists('is_admin') && is_admin() && empty($_SESSION['as_visitor']); }
function svc_all($conn, $reload = false) {
    static $c = null; if ($c === null || $reload) { $c = []; $r = mysqli_query($conn, 'SELECT * FROM services ORDER BY sort_order,id'); while ($x = mysqli_fetch_assoc($r)) $c[(int)$x['id']] = $x; } return $c;
}
function svc_published_chain($id, $all) { // node and every ancestor are published
    $guard = 0; while ($id && isset($all[$id]) && $guard++ < 20) { if ($all[$id]['status'] !== 'published') return false; $id = (int)$all[$id]['parent_id']; } return $id === 0 || $id === null;
}
function svc_can_see($id, $conn) { $all = svc_all($conn); return isset($all[$id]) && (can_preview() || svc_published_chain($id, $all)); }
function svc_children($conn, $parent) {
    $out = []; foreach (svc_all($conn) as $n) if ((int)$n['parent_id'] === (int)$parent && svc_can_see((int)$n['id'], $conn)) $out[] = $n; return $out;
}
function svc_crumbs($conn, $id) { $all = svc_all($conn); $p = []; $g = 0; while ($id && isset($all[$id]) && $g++ < 20) { array_unshift($p, $all[$id]); $id = (int)$all[$id]['parent_id']; } return $p; }
function svc_url($n) { return ($n['node_type'] === 'category' ? 'category.php?id=' : 'service.php?id=') . (int)$n['id']; }
function svc_descendants($conn, $id) { $o = []; foreach (svc_all($conn) as $n) if ((int)$n['parent_id'] === (int)$id) { $o[] = (int)$n['id']; $o = array_merge($o, svc_descendants($conn, (int)$n['id'])); } return $o; }
// Services a visitor may request: published 'service' nodes whose whole chain is published.
function svc_requestable($conn) { $o = []; foreach (svc_all($conn) as $n) if ($n['node_type'] === 'service' && svc_published_chain((int)$n['id'], svc_all($conn))) $o[] = $n; return $o; }
function pub_label($s) { return ['published' => 'منشور', 'draft' => 'مسودة', 'hidden' => 'مخفي'][$s] ?? $s; }
function pub_badge($s) { return $s === 'published' ? '' : '<span class="badge ' . e($s) . '">' . e(pub_label($s)) . '</span>'; }
function lines_list($t) { return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string)$t)))); }
// Replace {site} {phone} {email} {wa} {tel} {mail} placeholders used in editable home content.
function tok($s) {
    global $site_name, $site_phone, $site_email, $site_phone_intl;
    return strtr((string)$s, ['{site}' => $site_name, '{phone}' => $site_phone, '{email}' => $site_email, '{wa}' => 'https://wa.me/' . $site_phone_intl, '{tel}' => 'tel:+' . $site_phone_intl, '{mail}' => 'mailto:' . $site_email]);
}
// Only allow safe link targets for admin-entered URLs.
function safe_url($u) { $u = trim((string)$u); if ($u === '') return ''; return preg_match('~^(https?://|mailto:|tel:|/|#|[A-Za-z0-9_\-./]+(\?[^\s]*)?(#[^\s]*)?$)~', $u) && !preg_match('~^\s*(javascript|data|vbscript):~i', $u) ? $u : '#'; }

function short_text($s, $n) { $s = trim(preg_replace('/\s+/u', ' ', (string)$s)); if (preg_match('/^.{0,' . (int)$n . '}/us', $s, $m) && strlen($m[0]) < strlen($s)) return $m[0] . '…'; return $s; }
