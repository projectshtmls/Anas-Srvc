<?php
// Idempotent schema/data upgrade, run automatically once (guarded by site_settings.schema_version).
function mig_q($c, $sql) { return mysqli_query($c, $sql); }
function mig_has($c, $t, $col) { $r = mig_q($c, "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$t' AND COLUMN_NAME='$col'"); return $r && mysqli_num_rows($r) > 0; }
function mig_add($c, $t, $col, $def) { if (!mig_has($c, $t, $col)) mig_q($c, "ALTER TABLE `$t` ADD COLUMN `$col` $def"); }
function mig_flag($c, $k) { $r = mig_q($c, "SELECT v FROM site_settings WHERE k='" . mysqli_real_escape_string($c, $k) . "'"); return $r && mysqli_num_rows($r) > 0; }
function mig_set($c, $k, $v) { $st = mysqli_prepare($c, 'INSERT INTO site_settings(k,v) VALUES(?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)'); mysqli_stmt_bind_param($st, 'ss', $k, $v); mysqli_stmt_execute($st); }

function run_migrations($c) {
    global $S;
    mig_q($c, "SELECT GET_LOCK('anas_migrate', 15)");
    mig_q($c, 'CREATE TABLE IF NOT EXISTS site_settings (k VARCHAR(60) PRIMARY KEY, v TEXT NOT NULL) ENGINE=InnoDB');
    // --- earlier additions (kept here so a single code upload is enough) ---
    mig_add($c, 'service_requests', 'specialization', 'VARCHAR(150) DEFAULT NULL');
    mig_add($c, 'request_files', 'uploader', "VARCHAR(10) NOT NULL DEFAULT 'student'");
    mig_add($c, 'services', 'image', 'VARCHAR(255) DEFAULT NULL');
    mig_q($c, "CREATE TABLE IF NOT EXISTS service_items (id INT AUTO_INCREMENT PRIMARY KEY, service_id INT NOT NULL, title VARCHAR(150) NOT NULL, description TEXT DEFAULT NULL, icon VARCHAR(20) NOT NULL DEFAULT '✅', image VARCHAR(255) DEFAULT NULL, sort_order INT NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1, FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE) ENGINE=InnoDB");
    // --- services become a tree with publishing status and rich details ---
    mig_q($c, 'ALTER TABLE services MODIFY icon VARCHAR(60) NOT NULL');
    foreach ([['parent_id','INT DEFAULT NULL'],['node_type',"VARCHAR(10) NOT NULL DEFAULT 'service'"],['status',"VARCHAR(10) NOT NULL DEFAULT 'published'"],['sort_order','INT NOT NULL DEFAULT 0'],['details','TEXT DEFAULT NULL'],['features','TEXT DEFAULT NULL'],['requirements','TEXT DEFAULT NULL'],['price','VARCHAR(60) DEFAULT NULL'],['duration','VARCHAR(60) DEFAULT NULL'],['icon_color','VARCHAR(9) DEFAULT NULL'],['icon_size','SMALLINT NOT NULL DEFAULT 28']] as $d) mig_add($c, 'services', $d[0], $d[1]);
    if (!mig_flag($c, 'mig_tree')) {
        mig_q($c, "UPDATE services SET status=IF(active=1,'published','hidden'), sort_order=id");
        mig_q($c, "UPDATE services s SET node_type='category' WHERE EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id)");
        mig_q($c, "INSERT INTO services(title,description,icon,image,sort_order,status,active,parent_id,node_type) SELECT title,IFNULL(description,''),icon,image,sort_order,IF(active=1,'published','hidden'),active,service_id,'service' FROM service_items");
        $emoji = ['🎓'=>'graduation-cap','💻'=>'code-xml','🎨'=>'palette','📊'=>'chart-column','📚'=>'book-open','🚀'=>'rocket','🧩'=>'layers','✅'=>'circle-check'];
        $byTitle = ['واجبات'=>'notebook-pen','لغات البرمجة'=>'code-xml','مايكروسوفت'=>'app-window','تقارير'=>'file-text','PowerPoint'=>'presentation','Word'=>'file-pen','السير'=>'user-round','المواقع'=>'globe','التطبيقات'=>'smartphone','صفحات الويب'=>'layout-template','المتاجر'=>'shopping-cart','حلول تقنية'=>'wrench','إلكترونية'=>'cloud','الشعارات'=>'pen-tool','المنشورات'=>'megaphone','السوشيال'=>'share-2','واجهات'=>'layout-dashboard','المشاريع الرقمية'=>'rocket','النماذج'=>'boxes','أفكار'=>'lightbulb','مبتكرة'=>'sparkles'];
        $rs = mig_q($c, 'SELECT id,title,icon,node_type FROM services');
        while ($r = mysqli_fetch_assoc($rs)) {
            if (lc_valid($r['icon']) && !preg_match('/[^\x00-\x7F]/', $r['icon'])) continue;
            $n = $emoji[$r['icon']] ?? null;
            foreach ($byTitle as $k => $v) if ($r['icon'] === '✅' && strpos($r['title'], $k) !== false && lc_valid($v)) { $n = $v; break; }
            $n = lc_valid($n) ?: ($r['node_type'] === 'category' ? 'layers' : 'circle-check');
            $st = mysqli_prepare($c, 'UPDATE services SET icon=? WHERE id=?'); mysqli_stmt_bind_param($st, 'si', $n, $r['id']); mysqli_stmt_execute($st);
        }
        mig_set($c, 'mig_tree', '1');
    }
    // --- editable home page sections ---
    mig_q($c, "CREATE TABLE IF NOT EXISTS home_sections (id INT AUTO_INCREMENT PRIMARY KEY, type VARCHAR(12) NOT NULL DEFAULT 'text', anchor VARCHAR(40) DEFAULT NULL, eyebrow VARCHAR(150) DEFAULT NULL, title VARCHAR(255) DEFAULT NULL, subtitle TEXT DEFAULT NULL, body TEXT DEFAULT NULL, image VARCHAR(255) DEFAULT NULL, btn1_text VARCHAR(100) DEFAULT NULL, btn1_url VARCHAR(255) DEFAULT NULL, btn2_text VARCHAR(100) DEFAULT NULL, btn2_url VARCHAR(255) DEFAULT NULL, btn3_text VARCHAR(100) DEFAULT NULL, btn3_url VARCHAR(255) DEFAULT NULL, bg_color VARCHAR(9) DEFAULT NULL, text_color VARCHAR(9) DEFAULT NULL, in_nav TINYINT(1) NOT NULL DEFAULT 0, status VARCHAR(10) NOT NULL DEFAULT 'published', sort_order INT NOT NULL DEFAULT 0) ENGINE=InnoDB");
    mig_q($c, "CREATE TABLE IF NOT EXISTS home_items (id INT AUTO_INCREMENT PRIMARY KEY, section_id INT NOT NULL, title VARCHAR(255) DEFAULT NULL, text TEXT DEFAULT NULL, icon VARCHAR(60) NOT NULL DEFAULT 'circle', icon_color VARCHAR(9) DEFAULT NULL, icon_size SMALLINT NOT NULL DEFAULT 28, image VARCHAR(255) DEFAULT NULL, link VARCHAR(255) DEFAULT NULL, status VARCHAR(10) NOT NULL DEFAULT 'published', sort_order INT NOT NULL DEFAULT 0, FOREIGN KEY (section_id) REFERENCES home_sections(id) ON DELETE CASCADE) ENGINE=InnoDB");
    if (!mig_flag($c, 'mig_home')) {
        $clean = function ($t) { $t = preg_replace('/^\d[\x{FE0F}\x{20E3}]+\s*/u', '', trim($t)); return trim(preg_replace('/^[^\p{L}\p{N}]+/u', '', $t)); };
        $sec = function ($type, $anchor, $eyebrow, $title, $sub, $body, $b1, $b2, $b3, $nav, $ord) use ($c) {
            $st = mysqli_prepare($c, 'INSERT INTO home_sections(type,anchor,eyebrow,title,subtitle,body,btn1_text,btn1_url,btn2_text,btn2_url,btn3_text,btn3_url,in_nav,sort_order) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            mysqli_stmt_bind_param($st, 'ssssssssssssii', $type, $anchor, $eyebrow, $title, $sub, $body, $b1[0], $b1[1], $b2[0], $b2[1], $b3[0], $b3[1], $nav, $ord); mysqli_stmt_execute($st); return mysqli_insert_id($c);
        };
        $item = function ($sid, $title, $text, $icon, $link, $ord) use ($c) {
            $st = mysqli_prepare($c, 'INSERT INTO home_items(section_id,title,text,icon,link,sort_order) VALUES(?,?,?,?,?,?)'); mysqli_stmt_bind_param($st, 'issssi', $sid, $title, $text, $icon, $link, $ord); mysqli_stmt_execute($st);
        };
        $none = ['', ''];
        $h = $sec('hero', '', $S['hero_pill'], $S['hero_title'], $S['hero_text'], '', ['تواصل معنا الآن', '#contact'], ['اكتشف خدماتنا', 'services.php'], ['اطلب الآن', 'new_request.php'], 0, 1);
        $a = $sec('about', 'about', 'من نحن', 'تعرف على {site}', 'منصة تجمع التعليم والتقنية في مكان واحد', (preg_match('/^منصة متخصصة/u', $S['about_text']) ? '{site} هي ' : '') . $S['about_text'], $none, $none, $none, 1, 2);
        $i = 0; foreach (lines_list_m($S['stats_items']) as $l) $item($a, $clean($l), '', ['badge-check', 'zap', 'lock', 'handshake'][$i % 4], '', ++$i);
        foreach ([['why', 'why_title', 'why_sub', 'why_items', 3, 1, ['layers', 'badge-check', 'zap', 'handshake']], ['payment', 'payment_title', '', 'payment_items', 4, 0, ['credit-card', 'shield-check', 'wallet']]] as $d) {
            $s = $sec('cards', $d[0], '', $S[$d[1]], $d[2] ? $S[$d[2]] : '', '', $none, $none, $none, $d[5], $d[4]); $i = 0;
            foreach (blocks_m($S[$d[3]]) as $b) $item($s, $clean($b['title']), implode("\n", $b['lines']), $d[6][$i % count($d[6])], '', ++$i);
        }
        $s = $sec('steps', 'steps', '', $S['steps_title'], '', '', $none, $none, $none, 0, 5); $i = 0;
        foreach (blocks_m($S['steps_items']) as $b) $item($s, $clean($b['title']), implode("\n", $b['lines']), ['message-circle', 'search', 'play', 'package-check'][$i % 4], '', ++$i);
        $s = $sec('contact', 'contact', '', $S['contact_title'], $S['contact_text'], '', ['تواصل عبر الواتساب', '{wa}'], ['البريد الإلكتروني', '{mail}'], ['اطلب الآن', 'new_request.php'], 1, 6);
        $item($s, 'واتساب / هاتف', '{phone}', 'phone', '{tel}', 1); $item($s, 'البريد', '{email}', 'mail', '{mail}', 2); $item($s, 'الخدمة', 'متاحون لخدمتك', 'clock', '', 3);
        mig_set($c, 'mig_home', '1');
    }
    // --- student reviews tab + new site name (runs once) ---
    if (!mig_flag($c, 'mig_reviews')) {
        mig_q($c, "UPDATE site_settings SET v='Anas | Srvc' WHERE k='site_name' AND v IN ('AnasSrvc','Anas Srvc')");
        foreach (['home_sections' => ['eyebrow','title','subtitle','body'], 'home_items' => ['title','text']] as $t => $cols)
            foreach ($cols as $col) mig_q($c, "UPDATE $t SET $col=REPLACE($col,'AnasSrvc','{site}')");
        mig_q($c, 'UPDATE home_sections SET sort_order=sort_order*10');
        $r = mig_q($c, "SELECT sort_order FROM home_sections WHERE anchor='why' LIMIT 1");
        $why = mysqli_fetch_assoc($r);
        $ord = $why ? (int)$why['sort_order'] + 5 : 45;
        mig_q($c, "INSERT INTO home_sections(type,anchor,title,subtitle,in_nav,status,sort_order) VALUES('cards','reviews','قالوا عن أعمالنا','تجارب طلابنا كما يروونها',1,'published',$ord)");
        $sid = (int)mysqli_insert_id($c);
        // placeholders stay drafts: only the admin sees them until real reviews replace them
        for ($i = 1; $i <= 3; $i++) mig_q($c, "INSERT INTO home_items(section_id,title,text,icon,status,sort_order) VALUES($sid,'اسم الطالب $i','اكتب هنا رأي الطالب الحقيقي ثم غيّر الحالة إلى منشور.','quote','draft',$i)");
        mig_set($c, 'mig_reviews', '1');
    }
    mig_set($c, 'schema_version', '3');
    mig_q($c, "SELECT RELEASE_LOCK('anas_migrate')");
}
function lines_list_m($t) { return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string)$t)))); }
function blocks_m($t) { $o = []; foreach (preg_split('/\R\s*\R/u', trim((string)$t)) as $b) { $l = lines_list_m($b); if ($l) $o[] = ['title' => array_shift($l), 'lines' => $l]; } return $o; }
