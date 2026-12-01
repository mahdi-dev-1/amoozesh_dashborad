<?php
// فهرست دانشجویان یک کلاس
require_once '../config.php';
$user = require_login('teacher');

$sectionCode = (int)($_GET['section'] ?? 0);

// فقط کلاسی که متعلق به همین استاد است
$stmt = $pdo->prepare("
    SELECT s.section_code, s.term, s.capacity, c.course_name
    FROM sections s
    JOIN courses c ON c.course_code = s.course_code
    WHERE s.section_code = ? AND s.personnel_code = ?");
$stmt->execute([$sectionCode, $user['id']]);
$section = $stmt->fetch();
if (!$section) {
    flash('error', 'کلاس پیدا نشد.');
    redirect('index.php');
}

$stmt = $pdo->prepare("
    SELECT st.student_code, st.first_name, st.last_name
    FROM enrollments e
    JOIN students st ON st.national_code = e.national_code
    WHERE e.section_code = ? AND e.status = 'registered'
    ORDER BY st.last_name, st.first_name");
$stmt->execute([$sectionCode]);
$students = $stmt->fetchAll();

$title = 'دانشجویان کلاس';
$base = '../';
require '../includes/header.php';
?>
<h2>دانشجویان کلاس: <?= e($section['course_name']) ?> (<?= e($section['section_code']) ?>)</h2>
<p class="muted"><?= e(term_title($section['term'])) ?> - تعداد: <?= count($students) ?> از <?= e($section['capacity']) ?></p>

<?php if (!$students): ?>
    <p class="muted">هنوز دانشجویی این کلاس را انتخاب نکرده است.</p>
<?php else: ?>
<table>
    <tr><th>#</th><th>شماره دانشجویی</th><th>نام</th><th>نام خانوادگی</th></tr>
    <?php foreach ($students as $i => $st): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($st['student_code']) ?></td>
        <td><?= e($st['first_name']) ?></td>
        <td><?= e($st['last_name']) ?></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>

<p><a class="btn" href="index.php">بازگشت</a></p>

<?php require '../includes/footer.php'; ?>
