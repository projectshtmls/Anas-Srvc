<?php
require_once 'config.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['delete'])) {
        $id = (int)$_POST['delete'];
        $st = mysqli_prepare($conn, 'DELETE FROM departments WHERE id=?');
        mysqli_stmt_bind_param($st, 'i', $id);
        mysqli_stmt_execute($st);
        flash('success', 'تم الحذف');
    } else {
        $name = trim($_POST['name'] ?? '');
        if (strlen($name) < 2) flash('error', 'اسم التخصص قصير جدًا');
        else {
            $st = mysqli_prepare($conn, 'INSERT INTO departments(name) VALUES(?)');
            mysqli_stmt_bind_param($st, 's', $name);
            mysqli_stmt_execute($st);
            flash('success', 'تمت الإضافة');
        }
    }
    redirect('departments.php');
}
$page_title = 'التخصصات';
include 'header.php';
$rows = mysqli_query($conn, 'SELECT id,name FROM departments ORDER BY name');
?>
<h2>التخصصات</h2>
<form method="post" class="inline-form">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input name="name" placeholder="اسم التخصص" maxlength="100" required>
    <button class="btn">إضافة</button>
</form>
<div class="rows" style="margin-top:16px">
<?php while ($d = mysqli_fetch_assoc($rows)): ?>
    <form method="post" class="row-item" onsubmit="return confirm('حذف التخصص؟')">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <div class="ri-main"><b><?= e($d['name']) ?></b></div>
        <button class="btn danger small" name="delete" value="<?= (int)$d['id'] ?>">حذف</button>
    </form>
<?php endwhile; ?>
</div>
<?php include 'footer.php'; ?>
