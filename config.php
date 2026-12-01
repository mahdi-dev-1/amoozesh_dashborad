<?php
// ---------- تنظیمات اتصال به پایگاه داده (XAMPP) ----------
$db_name = 'clg_project';   // نام پایگاه داده‌ای که فایل SQL را در آن ایمپورت کرده‌اید
$db_user = 'root';          // کاربر پیش‌فرض XAMPP
$db_pass = '';              // رمز پیش‌فرض XAMPP خالی است

session_start();

try {
    $pdo = new PDO("mysql:host=localhost;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => true,
    ]);
} catch (PDOException $ex) {
    die('اتصال به پایگاه داده برقرار نشد. نام پایگاه داده را در فایل config.php بررسی کنید و مطمئن شوید MySQL در XAMPP روشن است.');
}

require_once __DIR__ . '/functions.php';
