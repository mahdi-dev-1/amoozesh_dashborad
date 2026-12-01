<?php
// ---------- توابع کمکی ----------

$DAYS = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه'];

// خروجی امن برای نمایش در HTML
function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

// تبدیل ارقام فارسی و عربی به انگلیسی (برای ورود)
function en_digits($text) {
    return strtr($text, [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ]);
}

// 09:05:00 -> 09:05
function short_time($time) {
    return $time ? substr($time, 0, 5) : '';
}

// 051 -> نیمسال اول 1405
function term_title($code) {
    $year = 1400 + (int)substr($code, 0, 2);
    $half = substr($code, 2, 1) == '1' ? 'اول' : 'دوم';
    return "نیمسال $half $year";
}

// ---------- پیام‌های موقت ----------
function flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function show_flash() {
    if (!empty($_SESSION['flash'])) {
        echo '<div class="alert ' . e($_SESSION['flash']['type']) . '">' . e($_SESSION['flash']['message']) . '</div>';
        unset($_SESSION['flash']);
    }
}

// ---------- ورود و دسترسی ----------
function require_login($role) {
    if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== $role) {
        redirect('../index.php');
    }
    return $_SESSION['user'];
}

// ---------- محافظت فرم‌ها (CSRF) ----------
function csrf_field() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function csrf_check() {
    if (empty($_POST['csrf']) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        die('درخواست نامعتبر است. صفحه را دوباره باز کنید.');
    }
}

// ---------- ترم جاری ----------
function current_term($pdo) {
    return $pdo->query('SELECT * FROM terms WHERE is_current = 1')->fetch();
}

// ---------- بررسی قوانین انتخاب واحد ----------
// خروجی: آرایه‌ای از پیام‌های خطا. اگر خالی باشد، انتخاب مجاز است.
function check_registration($pdo, $student, $section) {
    $exists = $pdo->prepare('SELECT 1 FROM sections WHERE section_code = ?');
    $exists->execute([$section]);
    if (!$exists->fetch()) {
        return ['این کلاس وجود ندارد'];
    }

    $sql = "
    SELECT 'وضعیت آموزشی شما اجازه انتخاب واحد نمی‌دهد' AS reason, NULL AS detail
    FROM students WHERE national_code = :student AND status <> 'active'

    UNION ALL
    SELECT 'این درس در ترم جاری ارائه نشده است', NULL
    FROM sections s
    WHERE s.section_code = :section
      AND s.term NOT IN (SELECT term_code FROM terms WHERE is_current = 1)

    UNION ALL
    SELECT 'این درس قبلاً اخذ یا گذرانده شده است', NULL
    FROM sections s
    WHERE s.section_code = :section
      AND EXISTS (SELECT 1 FROM enrollments e
                  WHERE e.national_code = :student AND e.course_code = s.course_code
                    AND e.status IN ('registered', 'passed'))

    UNION ALL
    SELECT 'ظرفیت کلاس تکمیل است', NULL
    FROM sections s
    WHERE s.section_code = :section
      AND (SELECT COUNT(*) FROM enrollments e
           WHERE e.section_code = s.section_code AND e.status = 'registered') >= s.capacity

    UNION ALL
    SELECT 'پیش‌نیاز گذرانده نشده است', pc.course_name
    FROM sections s
    JOIN courses c ON c.course_code = s.course_code
    JOIN courses pc ON pc.course_code = c.prerequisite_code
    WHERE s.section_code = :section
      AND NOT EXISTS (SELECT 1 FROM enrollments e
                      WHERE e.national_code = :student AND e.course_code = c.prerequisite_code
                        AND e.status = 'passed')

    UNION ALL
    SELECT 'تداخل زمانی با درس انتخاب‌شده', oc.course_name
    FROM sections s
    JOIN enrollments e ON e.national_code = :student AND e.status = 'registered' AND e.term = s.term
    JOIN sections o ON o.section_code = e.section_code
    JOIN courses oc ON oc.course_code = o.course_code
    WHERE s.section_code = :section
      AND o.day_of_week = s.day_of_week
      AND o.start_time < s.end_time AND s.start_time < o.end_time

    UNION ALL
    SELECT 'سقف مجاز واحد رعایت نمی‌شود', NULL
    FROM sections s
    JOIN courses c ON c.course_code = s.course_code
    JOIN v_student_max_units m ON m.national_code = :student
    WHERE s.section_code = :section
      AND (SELECT COALESCE(SUM(c2.practical_units + c2.theory_units), 0)
           FROM enrollments e JOIN courses c2 ON c2.course_code = e.course_code
           WHERE e.national_code = :student AND e.status = 'registered' AND e.term = s.term)
          + c.practical_units + c.theory_units > m.max_units";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['student' => $student, 'section' => $section]);

    $problems = [];
    foreach ($stmt->fetchAll() as $row) {
        $problems[] = $row['reason'] . ($row['detail'] ? ' (' . $row['detail'] . ')' : '');
    }
    return $problems;
}

// ---------- جدول برنامه هفتگی ----------
// هر آیتم: course_name, day_of_week, start_time, end_time, location, note
function week_table($items) {
    global $DAYS;
    $byDay = [];
    $noTime = [];
    foreach ($items as $item) {
        if (empty($item['day_of_week'])) {
            $noTime[] = $item;
        } else {
            $byDay[$item['day_of_week']][] = $item;
        }
    }

    echo '<table class="week"><tr>';
    foreach ($DAYS as $day) {
        echo '<th>' . e($day) . '</th>';
    }
    echo '</tr><tr>';
    foreach ($DAYS as $day) {
        echo '<td>';
        $list = $byDay[$day] ?? [];
        usort($list, function ($a, $b) {
            return strcmp($a['start_time'], $b['start_time']);
        });
        foreach ($list as $item) {
            echo '<div class="slot"><b>' . e($item['course_name']) . '</b>';
            echo '<span>' . e(short_time($item['start_time'])) . ' تا ' . e(short_time($item['end_time'])) . '</span>';
            echo '<span>کلاس ' . e($item['location']) . '</span>';
            if (!empty($item['note'])) {
                echo '<span>' . e($item['note']) . '</span>';
            }
            echo '</div>';
        }
        echo '</td>';
    }
    echo '</tr></table>';

    if ($noTime) {
        echo '<p class="muted">دروس بدون زمان‌بندی هفتگی: ';
        echo e(implode('، ', array_column($noTime, 'course_name'))) . '</p>';
    }
}
