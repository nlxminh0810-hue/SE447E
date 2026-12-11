<?php

// Progress Controller - Quản lý học tập

Auth::requireLogin();

$user = Auth::getUser();
$displayName = isset($user['full_name']) && $user['full_name'] !== ''
    ? $user['full_name']
    : (isset($user['username']) ? $user['username'] : 'Học viên');

$userId = (int)($user['id'] ?? 0);
$db->execute("SELECT c.id,c.title,(SELECT COUNT(*) FROM lessons l WHERE l.course_id=c.id AND l.status=1) total_lessons,(SELECT COUNT(DISTINCT lp.lesson_id) FROM lesson_progress lp JOIN lessons l ON l.id=lp.lesson_id WHERE lp.user_id='{$userId}' AND l.course_id=c.id AND l.status=1 AND lp.completed=1) completed_lessons,(SELECT l.title FROM lessons l WHERE l.course_id=c.id AND l.status=1 AND NOT EXISTS (SELECT 1 FROM lesson_progress lp WHERE lp.user_id='{$userId}' AND lp.lesson_id=l.id AND lp.completed=1) ORDER BY l.order_index,l.id LIMIT 1) next_lesson,(SELECT ROUND(AVG(tr.score),1) FROM test_results tr JOIN tests t ON t.id=tr.test_id WHERE tr.user_id='{$userId}' AND t.course_id=c.id) avg_score FROM courses c JOIN course_enrollments e ON e.course_id=c.id WHERE e.user_id='{$userId}' AND e.status IN ('active','completed') ORDER BY c.title");
$learningOverview = [
    'totalCourses' => 0,
    'completedCourses' => 0,
    'activeCourses' => 0,
    'avgScore' => 0,
    'studyStreak' => 0,
    'studyHours' => 0,
];

$activeCourses = [];
$courseRows = [];
while ($row = $db->getData()) {
    $courseRows[] = $row;
}
foreach ($courseRows as $course) {
    $totalLessons = (int)$course['total_lessons'];
    $completedLessons = (int)$course['completed_lessons'];
    $courseProgress = $totalLessons > 0 ? (int)round(($completedLessons / $totalLessons) * 100) : 0;
    $isCourseComplete = $totalLessons > 0 && $completedLessons >= $totalLessons;
    $learningOverview['totalCourses']++;
    $learningOverview[$isCourseComplete ? 'completedCourses' : 'activeCourses']++;

    $activeCourses[] = [
        'title' => $course['title'],
        'progress' => $courseProgress,
        'nextLesson' => $course['next_lesson'] ?: 'All lessons completed',
        'deadline' => '—',
        'score' => $course['avg_score'] !== null ? (float)$course['avg_score'] : 0,
    ];

}
$db->execute("SELECT COALESCE(ROUND(AVG(score),0),0) avg_score FROM test_results WHERE user_id='{$userId}'");
$learningOverview['avgScore'] = (int)($db->getData()['avg_score'] ?? 0);

$skillNames = ['Reading', 'Listening', 'Writing', 'Speaking'];
$skillTotals = [];
foreach ($skillNames as $skillName) {
    $skillTotals[$skillName] = ['completed' => 0, 'total' => 0];
}

$db->execute("SELECT c.title course_title,l.id lesson_id,l.title lesson_title,l.type lesson_type,l.description lesson_description,l.content lesson_content,lp.completed FROM courses c JOIN course_enrollments e ON e.course_id=c.id AND e.user_id='{$userId}' AND e.status IN ('active','completed') JOIN lessons l ON l.course_id=c.id AND l.status=1 LEFT JOIN lesson_progress lp ON lp.lesson_id=l.id AND lp.user_id='{$userId}'");
while ($lessonRow = $db->getData()) {
    $lessonContent = json_decode((string)($lessonRow['lesson_content'] ?? ''), true);
    $lessonType = $lessonRow['lesson_type'] ?? '';
    $lessonDescription = $lessonRow['lesson_description'] ?? '';
    if (is_array($lessonContent)) {
        $lessonType = $lessonContent['type'] ?? $lessonType;
        $topics = is_array($lessonContent['topics'] ?? null) ? $lessonContent['topics'] : [];
        $lessonDescription .= ' ' . ($lessonContent['description'] ?? '') . ' ' . implode(' ', $topics);
    }

    $courseTitle = trim((string)$lessonRow['course_title']);
    $lessonTitle = trim((string)$lessonRow['lesson_title']);
    $lessonText = strtolower($lessonTitle . ' ' . $lessonType . ' ' . $lessonDescription);
    $lessonSkills = [];

    foreach ($skillNames as $skillName) {
        if (strcasecmp($courseTitle, $skillName . ' Skills') === 0) {
            $lessonSkills[] = $skillName;
        }
    }
    if (!$lessonSkills) {
        $skillPatterns = [
            'Reading' => '/\b(reading|read|skimming|scanning)\b/i',
            'Listening' => '/\b(listening|listen|audio|dictation)\b/i',
            'Writing' => '/\b(writing|write|paragraph|essay|sentence building)\b/i',
            'Speaking' => '/\b(speaking|speak|pronunciation|conversation|role[- ]?play|communication)\b/i',
        ];
        foreach ($skillPatterns as $skillName => $pattern) {
            if (preg_match($pattern, $lessonText)) {
                $lessonSkills[] = $skillName;
            }
        }
    }

    foreach ($lessonSkills as $skillName) {
        $skillTotals[$skillName]['total']++;
        if ((int)($lessonRow['completed'] ?? 0) === 1) {
            $skillTotals[$skillName]['completed']++;
        }
    }
}

$weeklyPlan = [
    ['day' => 'Thứ 2', 'task' => 'TOEIC Reading Practice', 'status' => 'done'],
    ['day' => 'Thứ 3', 'task' => 'Vocabulary Review', 'status' => 'done'],
    ['day' => 'Thứ 4', 'task' => 'Listening Mini Test', 'status' => 'today'],
    ['day' => 'Thứ 5', 'task' => 'Speaking Record Task', 'status' => 'upcoming'],
    ['day' => 'Thứ 6', 'task' => 'Full Practice Quiz', 'status' => 'upcoming'],
];

$db->execute("SELECT t.title name,tr.score,tr.created_at date,(tr.score>=70) passed FROM test_results tr JOIN tests t ON t.id=tr.test_id WHERE tr.user_id='{$userId}' ORDER BY tr.created_at DESC LIMIT 5");
$recentTests = [];
while ($row = $db->getData()) {
    $row['date'] = date('Y-m-d', strtotime($row['date']));
    $row['passed'] = (bool)$row['passed'];
    $recentTests[] = $row;
}

$skillProgress = [];
foreach ($skillTotals as $skill => $totals) {
    $percent = $totals['total'] > 0
        ? (int)round(($totals['completed'] / $totals['total']) * 100)
        : null;
    $skillProgress[] = [
        'name' => $skill,
        'percent' => $percent,
        'completed' => $totals['completed'],
        'total' => $totals['total'],
    ];
}

require_once 'View/progress/index.php';
