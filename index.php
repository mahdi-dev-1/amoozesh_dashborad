<?php
// صفحه ورود
require_once 'config.php';

// اگر قبلاً وارد شده، مستقیم به پنل خودش برود
if (!empty($_SESSION['user'])) {
    redirect($_SESSION['user']['role'] === 'student' ? 'student/index.php' : 'teacher/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $role     = $_POST['role'] ?? 'student';
    $username = trim(en_digits($_POST['username'] ?? ''));
    $password = trim(en_digits($_POST['password'] ?? ''));

    if ($role === 'student') {
        // نام کاربری: شماره دانشجویی - رمز: کد ملی
        $stmt = $pdo->prepare('SELECT national_code, first_name, last_name FROM students WHERE student_code = ? AND national_code = ?');
        $stmt->execute([$username, $password]);
        $row = $stmt->fetch();
        if ($row) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['role' => 'student', 'id' => $row['national_code'], 'name' => $row['first_name'] . ' ' . $row['last_name']];
            redirect('student/index.php');
        }
    } else {
        // نام کاربری: کد پرسنلی - رمز: کد ملی
        $stmt = $pdo->prepare('SELECT personnel_code, full_name FROM instructors WHERE personnel_code = ? AND national_code = ?');
        $stmt->execute([$username, $password]);
        $row = $stmt->fetch();
        if ($row) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['role' => 'teacher', 'id' => $row['personnel_code'], 'name' => $row['full_name']];
            redirect('teacher/index.php');
        }
    }
    $error = 'نام کاربری یا رمز عبور اشتباه است.';
}

$title = 'ورود';
$base = '';
require 'includes/header.php';
?>
<div class="login-box">
    <h1>ورود به سامانه آموزش</h1>
    <?php if ($error): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label>نوع کاربر</label>
        <select name="role">
            <option value="student">دانشجو</option>
            <option value="teacher">استاد</option>
        </select>

        <label>نام کاربری</label>
        <input type="text" name="username" placeholder="شماره دانشجویی / کد پرسنلی" required autofocus>

        <label>رمز عبور</label>
        <input type="password" name="password" placeholder="کد ملی" required>

        <button type="submit" class="btn">ورود</button>
    </form>
    <p class="muted">دانشجو: شماره دانشجویی و کد ملی &nbsp;|&nbsp; استاد: کد پرسنلی و کد ملی</p>
</div>
<?php require 'includes/footer.php'; ?>
