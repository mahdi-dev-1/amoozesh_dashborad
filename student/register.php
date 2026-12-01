<?php
// انتخاب واحد: فهرست کلاس‌های ترم جاری و افزودن درس
require_once '../config.php';
$user = require_login('student');
$nc = $user['id'];

// افزودن درس
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $section = (int)($_POST['section'] ?? 0);

    try {
        $pdo->beginTransaction();
        // قفل کردن کلاس تا دو نفر همزمان آخرین جای خالی را نگیرند
        $pdo->prepare('SELECT capacity FROM sections WHERE section_code = ? FOR UPDATE')->execute([$section]);

        $problems = check_registration($pdo, $nc, $section);
        if ($problems) {
            $pdo->rollBack();
            flash('error', 'درس اضافه نشد: ' . implode('، ', $problems));
        } else {
            $stmt = $pdo->prepare("INSERT INTO enrollments (national_code, course_code, term, section_code, status)
                                   SELECT ?, course_code, term, section_code, 'registered' FROM sections WHERE section_code = ?");
            $stmt->execute([$nc, $section]);
            $pdo->commit();
            flash('success', 'درس با موفقیت اضافه شد.');
        }
    } catch (Exception $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', 'خطا در ثبت درس. دوباره تلاش کنید.');
    }
    redirect('register.php');
}

$term = current_term($pdo);

$stmt = $pdo->prepare('SELECT status FROM students WHERE national_code = ?');
$stmt->execute([$nc]);
$active = $stmt->fetchColumn() === 'active';

// کلاس‌های ترم جاری که دانشجو هنوز آن درس را اخذ نکرده یا نگذرانده است
$stmt = $pdo->prepare("
    SELECT v.section_code, v.course_name, v.instructor, v.day_of_week, v.start_time, v.end_time,
           v.location, v.capacity, v.remaining,
           c.practical_units + c.theory_units AS units,
           p.course_name AS prereq
    FROM v_section_capacity v
    JOIN courses c ON c.course_code = v.course_code
    LEFT JOIN courses p ON p.course_code = c.prerequisite_code
    WHERE v.term = :term
      AND NOT EXISTS (SELECT 1 FROM enrollments e
                      WHERE e.national_code = :nc AND e.course_code = v.course_code
                        AND e.status IN ('registered', 'passed'))
    ORDER BY v.course_name, v.section_code");
$stmt->execute(['term' => $term['term_code'], 'nc' => $nc]);
$sections = $stmt->fetchAll();

$title = 'انتخاب واحد';
$base = '../';
require '../includes/header.php';
?>
<h2>انتخاب واحد (<?= e(term_title($term['term_code'])) ?>)</h2>

<?php if (!$active): ?>
    <div class="alert error">وضعیت آموزشی شما اجازه انتخاب واحد نمی‌دهد.</div>
<?php endif; ?>

<input type="text" id="search" placeholder="جستجوی نام درس، استاد یا روز..." class="search">

<table id="sections">
    <tr><th>کد کلاس</th><th>نام درس</th><th>واحد</th><th>پیش‌نیاز</th><th>استاد</th><th>روز و ساعت</th><th>کلاس</th><th>ظرفیت باقی‌مانده</th><th></th></tr>
    <?php foreach ($sections as $s): ?>
    <tr>
        <td><?= e($s['section_code']) ?></td>
        <td><?= e($s['course_name']) ?></td>
        <td><?= e($s['units']) ?></td>
        <td><?= e($s['prereq'] ?: '-') ?></td>
        <td><?= e($s['instructor']) ?></td>
        <td><?= $s['day_of_week'] ? e($s['day_of_week'] . ' ' . short_time($s['start_time']) . ' - ' . short_time($s['end_time'])) : '-' ?></td>
        <td><?= e($s['location'] ?: '-') ?></td>
        <td><?= $s['remaining'] > 0 ? e($s['remaining'] . ' از ' . $s['capacity']) : '<span class="badge red">تکمیل</span>' ?></td>
        <td>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="<?= e($s['section_code']) ?>">
                <button type="submit" class="btn small" <?= ($active && $s['remaining'] > 0) ? '' : 'disabled' ?>>افزودن</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table>

<?php require '../includes/footer.php'; ?>
