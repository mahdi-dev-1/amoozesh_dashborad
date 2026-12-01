<?php
// برنامه تدریس هفتگی (ترم جاری)
require_once '../config.php';
$user = require_login('teacher');
$term = current_term($pdo);

$stmt = $pdo->prepare("
    SELECT c.course_name, s.day_of_week, s.start_time, s.end_time, s.location, s.section_code
    FROM sections s
    JOIN courses c ON c.course_code = s.course_code
    WHERE s.personnel_code = ? AND s.term = ?");
$stmt->execute([$user['id'], $term['term_code']]);
$items = $stmt->fetchAll();
foreach ($items as $i => $item) {
    $items[$i]['note'] = 'کد کلاس ' . $item['section_code'];
}

$title = 'برنامه تدریس';
$base = '../';
require '../includes/header.php';
?>
<h2>برنامه تدریس (<?= e(term_title($term['term_code'])) ?>)</h2>
<?php week_table($items); ?>

<?php require '../includes/footer.php'; ?>
