<?php
// کارنامه: نمره‌ها و معدل هر ترم و معدل کل
require_once '../config.php';
$user = require_login('student');

$stmt = $pdo->prepare("
    SELECT e.term, c.course_name, c.practical_units + c.theory_units AS units, e.grade, e.status
    FROM enrollments e
    JOIN courses c ON c.course_code = e.course_code
    WHERE e.national_code = ? AND e.status IN ('passed', 'failed')
    ORDER BY e.term, c.course_name");
$stmt->execute([$user['id']]);

// گروه‌بندی بر اساس ترم و محاسبه معدل (میانگین وزنی بر اساس واحد)
$terms = [];
$sumAll = 0;
$unitsAll = 0;
$passedUnits = 0;
foreach ($stmt->fetchAll() as $row) {
    $t = $row['term'];
    if (!isset($terms[$t])) {
        $terms[$t] = ['rows' => [], 'sum' => 0, 'units' => 0];
    }
    $terms[$t]['rows'][] = $row;
    $terms[$t]['sum'] += $row['grade'] * $row['units'];
    $terms[$t]['units'] += $row['units'];
    $sumAll += $row['grade'] * $row['units'];
    $unitsAll += $row['units'];
    if ($row['status'] === 'passed') {
        $passedUnits += $row['units'];
    }
}

$title = 'کارنامه';
$base = '../';
require '../includes/header.php';
?>
<h2>کارنامه</h2>

<div class="cards">
    <div class="card"><span>معدل کل</span><b><?= $unitsAll ? number_format($sumAll / $unitsAll, 2) : '-' ?></b></div>
    <div class="card"><span>واحدهای گذرانده</span><b><?= $passedUnits ?></b></div>
</div>

<?php if (!$terms): ?>
    <p class="muted">هنوز نمره‌ای ثبت نشده است.</p>
<?php endif; ?>

<?php foreach (array_reverse($terms, true) as $code => $t): ?>
    <h3><?= e(term_title($code)) ?> <small>(معدل: <?= number_format($t['sum'] / $t['units'], 2) ?>)</small></h3>
    <table>
        <tr><th>نام درس</th><th>واحد</th><th>نمره</th><th>وضعیت</th></tr>
        <?php foreach ($t['rows'] as $row): ?>
        <tr>
            <td><?= e($row['course_name']) ?></td>
            <td><?= e($row['units']) ?></td>
            <td><?= e(number_format($row['grade'], 2)) ?></td>
            <td><?= $row['status'] === 'passed' ? '<span class="badge green">قبول</span>' : '<span class="badge red">مردود</span>' ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
<?php endforeach; ?>

<?php require '../includes/footer.php'; ?>
