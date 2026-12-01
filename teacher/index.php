<?php
// پنل استاد: کلاس‌های ارائه‌شده
require_once '../config.php';
$user = require_login('teacher');

$stmt = $pdo->prepare("
    SELECT s.section_code, s.term, c.course_name, c.practical_units + c.theory_units AS units,
           s.day_of_week, s.start_time, s.end_time, s.location, s.capacity,
           (SELECT COUNT(*) FROM enrollments e
            WHERE e.section_code = s.section_code AND e.status = 'registered') AS enrolled
    FROM sections s
    JOIN courses c ON c.course_code = s.course_code
    WHERE s.personnel_code = ?
    ORDER BY s.term DESC, c.course_name, s.section_code");
$stmt->execute([$user['id']]);
$sections = $stmt->fetchAll();

$title = 'پنل استاد';
$base = '../';
require '../includes/header.php';
?>
<h2>کلاس‌های ارائه‌شده</h2>

<?php if (!$sections): ?>
    <p class="muted">کلاسی برای شما ثبت نشده است.</p>
<?php else: ?>
<table>
    <tr><th>کد کلاس</th><th>نیمسال</th><th>نام درس</th><th>واحد</th><th>روز و ساعت</th><th>کلاس</th><th>دانشجویان / ظرفیت</th><th></th></tr>
    <?php foreach ($sections as $s): ?>
    <tr>
        <td><?= e($s['section_code']) ?></td>
        <td><?= e(term_title($s['term'])) ?></td>
        <td><?= e($s['course_name']) ?></td>
        <td><?= e($s['units']) ?></td>
        <td><?= $s['day_of_week'] ? e($s['day_of_week'] . ' ' . short_time($s['start_time']) . ' - ' . short_time($s['end_time'])) : '-' ?></td>
        <td><?= e($s['location'] ?: '-') ?></td>
        <td><?= e($s['enrolled'] . ' / ' . $s['capacity']) ?></td>
        <td><a class="btn small" href="students.php?section=<?= e($s['section_code']) ?>">لیست دانشجویان</a></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>

<?php require '../includes/footer.php'; ?>
