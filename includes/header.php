<?php
// قبل از include کردن این فایل، متغیرهای $title و $base (مسیر برگشت به ریشه) را تعریف کنید.
$user = $_SESSION['user'] ?? null;
$page = basename($_SERVER['SCRIPT_NAME']);

if ($user && $user['role'] === 'student') {
    $menu = ['index.php' => 'انتخاب‌شده‌ها و برنامه', 'register.php' => 'انتخاب واحد', 'transcript.php' => 'کارنامه'];
    $folder = 'student/';
} elseif ($user) {
    $menu = ['index.php' => 'کلاس‌های من', 'schedule.php' => 'برنامه تدریس'];
    $folder = 'teacher/';
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> - سامانه آموزش</title>
    <link rel="stylesheet" href="<?= $base ?>assets/style.css">
</head>
<body>
<?php if ($user): ?>
<header class="topbar">
    <div class="brand">سامانه آموزش</div>
    <nav>
        <?php foreach ($menu as $file => $label): ?>
            <a href="<?= $base . $folder . $file ?>" class="<?= $page === $file ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="who">
        <?= e($user['name']) ?>
        <a href="<?= $base ?>logout.php">خروج</a>
    </div>
</header>
<?php endif; ?>
<main class="container">
<?php show_flash(); ?>
