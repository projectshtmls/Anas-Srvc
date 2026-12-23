<?php
// Update these settings for your hosting environment.
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'student_system';

// Site identity & contact details (used across the site).
$site_name = 'Anas | Srvc';
$site_phone = '0533410922';
$site_phone_intl = '966533410922'; // WhatsApp format: country code, no + or spaces
$site_email = 'Anassrvc.sa@gmail.com';

// Email: if PHPMailer is installed (composer require phpmailer/phpmailer), SMTP is used.
// Otherwise PHP mail() is used as a fallback if the server supports it.
$notify_email = [
    'enabled' => true,
    'to' => 'Anassrvc.sa@gmail.com',
    'from' => 'no-reply@example.com',
    'from_name' => 'Anas | Srvc',
    'smtp' => [
        'enabled' => false,
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'secure' => 'tls', // tls or ssl
        'username' => 'Anassrvc.sa@gmail.com',
        'password' => 'YOUR_APP_PASSWORD',
    ],
];

// WhatsApp Cloud API. Requires Meta WhatsApp Business Platform credentials.
$notify_whatsapp = [
    'enabled' => false,
    'phone_number_id' => 'YOUR_PHONE_NUMBER_ID',
    'access_token' => 'YOUR_ACCESS_TOKEN',
    'recipient' => '966533410922', // country code, no + or spaces
    'api_version' => 'v21.0',
];

$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
if (!$conn) {
    http_response_code(500);
    die('Database connection failed. Import database.sql and check config.php.');
}
mysqli_set_charset($conn, 'utf8mb4');

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

// Editable site settings (admin > إعدادات الموقع). Falls back to defaults if table is missing.
$S = ['site_name'=>$site_name,'phone'=>$site_phone,'email'=>$site_email,
 'hero_title'=>'حلول احترافية للطلاب والمشاريع الرقمية',
 'hero_text'=>'نقدم خدمات متكاملة تجمع بين الخدمات الطلابية، التصميم، البرمجة، المشاريع الرقمية والحلول التقنية لمساعدتك على تحقيق أهدافك بسهولة واحترافية.',
 'about_text'=>'منصة متخصصة في تقديم الخدمات التعليمية والرقمية، تجمع بين الخبرة الأكاديمية والإبداع التقني لتوفير حلول احترافية للطلاب والأفراد وأصحاب المشاريع. نهدف إلى تسهيل إنجاز المهام والمشاريع من خلال خدمات موثوقة، جودة عالية، سرعة في التنفيذ، ودعم مستمر حتى الوصول إلى أفضل نتيجة.',
 'contact_text'=>'هل لديك مشروع أو تحتاج إلى خدمة؟ تواصل معنا الآن وسنساعدك في تحويل فكرتك إلى واقع بحلول احترافية تناسب احتياجاتك.',
 'footer_text'=>'حلول احترافية للطلاب والمشاريع الرقمية. خدمات تجمع بين التعليم، التصميم، البرمجة، والحلول التقنية.'];
$S += [
 'hero_pill'=>'حلول تعليمية ورقمية متكاملة',
 'stats_items'=>"⭐ جودة عالية واحترافية\n⚡ سرعة في التنفيذ\n🔒 خصوصية وأمان\n🤝 دعم ومتابعة مستمرة",
 'services_title'=>'خدماتنا المتكاملة','services_sub'=>'حلول احترافية للطلاب والأفراد وأصحاب المشاريع',
 'why_title'=>'لماذا {site}؟','why_sub'=>'نقدم حلولاً احترافية تجمع بين الجودة والسرعة والموثوقية.',
 'why_items'=>"✅ خدمات متنوعة\nنوفر مجموعة متكاملة من الخدمات الطلابية والرقمية في مكان واحد.\n\n⭐ جودة عالية\nتنفيذ احترافي مع الاهتمام بالتفاصيل للوصول إلى أفضل نتيجة.\n\n⚡ سرعة الإنجاز\nنلتزم بالوقت المحدد ونحرص على تسليم الخدمات في الموعد.\n\n🤝 دعم مستمر\nنتابع معك من بداية الطلب حتى استلام الخدمة بالشكل المطلوب.",
 'payment_title'=>'الدفع والضمان',
 'payment_items'=>"💳 ادفع فقط عند نجاح الطلب\nنحرص على تقديم خدمة موثوقة بجودة عالية، لذلك يكون الدفع بعد تنفيذ الطلب والتأكد من رضاك عن الخدمة.\n\n✅ ضمان رضاك\nهدفنا تقديم خدمة تلبي توقعاتك، ونتابع الطلب لمعالجة أي ملاحظات وضمان أفضل تجربة.\n\n🔒 استرجاع كامل المبلغ\nفي حال عدم توافق الخدمة مع المتطلبات المتفق عليها، يتم التعامل مع الأمر بما يضمن حقوقك.",
 'steps_title'=>'طريقة العمل',
 'steps_items'=>"1️⃣ تواصل معنا\nأرسل طلبك واشرح الخدمة التي تحتاجها.\n\n2️⃣ دراسة الطلب\nنحدد احتياجاتك ونقترح الحل المناسب.\n\n3️⃣ بدء التنفيذ\nنبدأ العمل باحترافية وفق المتطلبات.\n\n4️⃣ استلام الخدمة\nتستلم مشروعك أو خدمتك جاهزة.",
 'contact_title'=>'ابدأ الآن مع {site}',
];
try { $sr = mysqli_query($conn, 'SELECT k,v FROM site_settings'); if ($sr) while ($row = mysqli_fetch_assoc($sr)) if (trim($row['v']) !== '') $S[$row['k']] = $row['v']; } catch (Throwable $ex) {}

require_once __DIR__ . '/lib/icons.php'; require_once __DIR__ . '/lib/tree.php';
if (($S['schema_version'] ?? '0') < '3') {
    try { require_once __DIR__ . '/lib/migrate.php'; run_migrations($conn); foreach (mysqli_fetch_all(mysqli_query($conn, 'SELECT k,v FROM site_settings'), MYSQLI_ASSOC) as $row) if (trim($row['v']) !== '') $S[$row['k']] = $row['v']; }
    catch (Throwable $ex) { error_log('AnasSrvc migration: ' . $ex->getMessage()); }
}
$site_name = $S['site_name']; $site_phone = $S['phone']; $site_email = $S['email'];
$digits = preg_replace('/\D/', '', $site_phone); $site_phone_intl = (strpos($digits, '0') === 0) ? '966' . substr($digits, 1) : $digits;


function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect($url) { header('Location: ' . $url); exit; }
function is_logged_in(): bool { return isset($_SESSION['user_id']); }
function is_admin(): bool { return ($_SESSION['role'] ?? '') === 'admin'; }
function require_login() { if (!is_logged_in()) { if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? ''; redirect((strpos($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') !== false ? '../' : '') . 'login.php'); } }
function require_admin() { require_login(); if (!is_admin()) { http_response_code(403); exit('غير مصرح لك بالوصول.'); } }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_check() { if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(419); exit('انتهت صلاحية النموذج. أعد تحميل الصفحة وحاول مرة أخرى.'); } }
function flash($type, $message) { $_SESSION['flash'] = ['type'=>$type, 'message'=>$message]; }
function get_flash() { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
function status_label($status): string {
    $labels = ['new'=>'جديد','reviewing'=>'قيد المراجعة','in_progress'=>'قيد التنفيذ','waiting_student'=>'بانتظار ردك','completed'=>'مكتمل','cancelled'=>'ملغي'];
    return $labels[$status] ?? $status;
}
function status_class($status): string { return 'status-' . preg_replace('/[^a-z_]/','', $status); }
function notify_new_request($request_id, $request_code, $service_name, $subject, $student_name, $details) {
    global $notify_email, $notify_whatsapp;
    $script_dir = dirname($_SERVER['SCRIPT_NAME'] ?? '/'); if (str_ends_with($script_dir, '/admin')) $script_dir = dirname($script_dir); $base_url = (isset($_SERVER['HTTP_HOST']) ? ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $script_dir) : '');
    $admin_link = rtrim($base_url, '/') . '/admin/request.php?id=' . (int)$request_id;
    $body = "طلب تعليمي جديد\nرقم الطلب: {$request_code}\nالطالب: {$student_name}\nالخدمة: {$service_name}\nالعنوان: {$subject}\n\nالتفاصيل:\n{$details}\n\nرابط الإدارة: {$admin_link}";
    $email_sent = false; $whatsapp_sent = false; $email_error = 'البريد غير مهيأ أو تعذر الإرسال'; $whatsapp_error = 'واتساب غير مهيأ';
    if (!empty($notify_email['enabled']) && filter_var($notify_email['to'] ?? '', FILTER_VALIDATE_EMAIL) && !str_contains($notify_email['to'], 'YOUR_EMAIL')) {
        $to = $notify_email['to']; $from = $notify_email['from'] ?? 'no-reply@example.com'; $from_name = $notify_email['from_name'] ?? 'AnasSrvc';
        $mail_subject = 'طلب تعليمي جديد ' . $request_code;
        if (!empty($notify_email['smtp']['enabled']) && file_exists(__DIR__ . '/vendor/autoload.php')) {
            require_once __DIR__ . '/vendor/autoload.php';
            try {
                $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                $mail->isSMTP(); $mail->Host = $notify_email['smtp']['host']; $mail->SMTPAuth = true;
                $mail->Username = $notify_email['smtp']['username']; $mail->Password = $notify_email['smtp']['password'];
                $mail->Port = (int)$notify_email['smtp']['port'];
                if (($notify_email['smtp']['secure'] ?? 'tls') === 'ssl') $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
                else $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->CharSet = 'UTF-8'; $mail->setFrom($from, $from_name); $mail->addAddress($to);
                $mail->Subject = $mail_subject; $mail->Body = $body; $mail->send(); $email_sent = true;
            } catch (Throwable $ex) { $email_error = $ex->getMessage(); }
        } else {
            $headers = 'From: ' . $from_name . ' <' . $from . ">\r\n" . 'Content-Type: text/plain; charset=UTF-8';
            $email_sent = @mail($to, '=?UTF-8?B?' . base64_encode($mail_subject) . '?=', $body, $headers);
            if (!$email_sent) $email_error = 'PHP mail() is not configured. Set up SMTP.';
        }
    }
    if (!empty($notify_whatsapp['enabled']) && !empty($notify_whatsapp['phone_number_id']) && !empty($notify_whatsapp['access_token']) && !empty($notify_whatsapp['recipient']) && function_exists('curl_init')) {
        $endpoint = 'https://graph.facebook.com/' . $notify_whatsapp['api_version'] . '/' . $notify_whatsapp['phone_number_id'] . '/messages';
        $payload = ['messaging_product'=>'whatsapp','to'=>$notify_whatsapp['recipient'],'type'=>'text','text'=>['preview_url'=>false,'body'=>$body]];
        $ch = curl_init($endpoint); curl_setopt_array($ch, [CURLOPT_POST=>true, CURLOPT_RETURNTRANSFER=>true, CURLOPT_HTTPHEADER=>['Authorization: Bearer ' . $notify_whatsapp['access_token'], 'Content-Type: application/json'], CURLOPT_POSTFIELDS=>json_encode($payload, JSON_UNESCAPED_UNICODE), CURLOPT_TIMEOUT=>15]);
        $response = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); $whatsapp_error = curl_error($ch); curl_close($ch);
        $whatsapp_sent = ($code >= 200 && $code < 300);
        if (!$whatsapp_sent && !$whatsapp_error) $whatsapp_error = 'WhatsApp API response: ' . $response;
    }
    $st = mysqli_prepare($GLOBALS['conn'], 'INSERT INTO notification_logs(request_code,channel,success,error_message) VALUES(?,?,?,?)');
    foreach ([['email',$email_sent,$email_error],['whatsapp',$whatsapp_sent,$whatsapp_error]] as $item) {
        mysqli_stmt_bind_param($st, 'ssis', $request_code, $item[0], $item[1], $item[2]); mysqli_stmt_execute($st);
    }
    return ['email'=>$email_sent,'whatsapp'=>$whatsapp_sent];
}

// Save uploaded request files (field is an array input). Returns an error string or ''.
function save_upload_files($conn, $rid, $field, $uploader) {
    $err = ''; $allowed = ['pdf','doc','docx','ppt','pptx','xls','xlsx','txt','zip','png','jpg','jpeg','webp'];
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]['name'])) return $err;
    foreach ($_FILES[$field]['name'] as $i => $name) {
        if (!$name || $_FILES[$field]['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        if ($_FILES[$field]['error'][$i] !== UPLOAD_ERR_OK || $_FILES[$field]['size'][$i] > 10*1024*1024) { $err = 'تجاوز أحد الملفات الحد المسموح (10MB) أو فشل رفعه.'; continue; }
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) { $err = 'نوع ملف غير مسموح: ' . $name; continue; }
        $stored = bin2hex(random_bytes(16)) . '.' . $ext;
        $mime = function_exists('mime_content_type') ? mime_content_type($_FILES[$field]['tmp_name'][$i]) : 'application/octet-stream';
        if (move_uploaded_file($_FILES[$field]['tmp_name'][$i], __DIR__ . '/uploads/' . $stored)) {
            $fs = mysqli_prepare($conn, 'INSERT INTO request_files(request_id,original_name,stored_name,mime_type,size_bytes,uploader) VALUES(?,?,?,?,?,?)');
            $size = (int)$_FILES[$field]['size'][$i];
            mysqli_stmt_bind_param($fs, 'isssis', $rid, $name, $stored, $mime, $size, $uploader);
            mysqli_stmt_execute($fs);
        }
    }
    return $err;
}

// Section helpers: sec_t = text with {site} replaced; sec_lines = one item per line; sec_blocks = blocks separated by a blank line (first line = title, rest = lines).
function sec_t($k) { global $S, $site_name; return str_replace('{site}', $site_name, $S[$k] ?? ''); }
function sec_lines($k) { global $S; return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string)($S[$k] ?? ''))))); }
function sec_blocks($k) {
    global $S; $out = [];
    foreach (preg_split('/\R\s*\R/u', trim((string)($S[$k] ?? ''))) as $b) {
        $l = array_values(array_filter(array_map('trim', preg_split('/\R/u', $b))));
        if ($l) $out[] = ['title' => array_shift($l), 'lines' => $l];
    }
    return $out;
}

// UTF-8 safe truncate that does not depend on the mbstring extension.
function utf8_cut($s, $n) { return preg_match('/^.{0,' . (int)$n . '}/us', (string)$s, $m) ? $m[0] : ''; }

// Save an uploaded image (png/jpg/webp, max 3MB) into assets/<dir>/ and return the stored file name or null.
function upload_image($field, $dir = 'services') {
    if (empty($_FILES[$field]['name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) return null;
    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['png','jpg','jpeg','webp'], true) || $_FILES[$field]['size'] > 3*1024*1024) return null;
    $d = __DIR__ . '/assets/' . $dir . '/'; if (!is_dir($d)) mkdir($d, 0755, true);
    $n = bin2hex(random_bytes(8)) . '.' . $ext;
    return move_uploaded_file($_FILES[$field]['tmp_name'], $d . $n) ? $n : null;
}
function remove_image($name, $dir = 'services') { if ($name) @unlink(__DIR__ . '/assets/' . $dir . '/' . basename($name)); }
// Image URL for a site-wide logo that the admin may have replaced (setting key -> assets/site/<file>), else the default file.
function site_img($key, $default) { global $S, $root_prefix; return ($root_prefix ?? '') . (!empty($S[$key]) ? 'assets/site/' . basename($S[$key]) : 'assets/' . $default); }
