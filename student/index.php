<?php
// پنل دانشجو: درس‌های انتخاب‌شده، حذف درس، تعداد واحد و برنامه هفتگی
require_once '../config.php';
$user = require_login('student');
$nc = $user['id'];

// حذف درس
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $stmt = $pdo->prepare("DELETE FROM enrollments WHERE national_code = ? AND section_code = ? AND status = 'registered'");
    $stmt->execute([$nc, (int)($_POST['section'] ?? 0)]);
    flash('success', 'درس حذف شد.');
    redirect('index.php');
}

$term = current_term($pdo);

// درس‌های انتخاب‌شده در ترم جاری
$stmt = $pdo->prepare('SELECT * FROM v_student_schedule WHERE national_code = ? ORDER BY course_name');
$stmt->execute([$nc]);
$items = $stmt->fetchAll();
foreach ($items as $i => $item) {
    $items[$i]['note'] = $item['instructor'];
}

$total = array_sum(array_column($items, 'units'));

// حداکثر واحد مجاز (بسته به معدل ترم قبل)
$stmt = $pdo->prepare('SELECT max_units FROM v_student_max_units WHERE national_code = ?');
$stmt->execute([$nc]);
$max = $stmt->fetchColumn() ?: $term['max_units'];
$min = $term['min_units'];

$title = 'پنل دانشجو';
$base = '../';
require '../includes/header.php';
?>
<h2>درس‌های انتخاب‌شده (<?= e(term_title($term['term_code'])) ?>)</h2>

<div class="cards">
    <div class="card"><span>واحدهای انتخاب‌شده</span><b><?= $total ?></b></div>
    <div class="card"><span>حداقل مجاز</span><b><?= $min ?></b></div>
    <div class="card"><span>حداکثر مجاز</span><b><?= $max ?></b></div>
</div>

<?php if ($total < $min): ?>
    <div class="alert warning">تعداد واحدهای شما کمتر از حداقل مجاز (<?= $min ?> واحد) است.</div>
<?php endif; ?>

<?php if ($items): ?>
<table>
    <tr><th>کد کلاس</th><th>نام درس</th><th>واحد</th><th>استاد</th><th>روز</th><th>ساعت</th><th>کلاس</th><th></th></tr>
    <?php foreach ($items as $item): ?>
    <tr>
        <td><?= e($item['section_code']) ?></td>
        <td><?= e($item['course_name']) ?></td>
        <td><?= e($item['units']) ?></td>
        <td><?= e($item['instructor']) ?></td>
        <td><?= e($item['day_of_week'] ?: '-') ?></td>
        <td><?= $item['start_time'] ? e(short_time($item['start_time']) . ' - ' . short_time($item['end_time'])) : '-' ?></td>
        <td><?= e($item['location'] ?: '-') ?></td>
        <td>
            <form method="post" class="confirm" data-confirm="این درس حذف شود؟">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="<?= e($item['section_code']) ?>">
                <button type="submit" class="btn small danger">حذف</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<?php else: ?>
    <p class="muted">هنوز درسی انتخاب نکرده‌اید. از منوی «انتخاب واحد» درس اضافه کنید.</p>
<?php endif; ?>

<h2>برنامه هفتگی</h2>
<?php week_table($items); ?>

<?php require '../includes/footer.php'; ?>
