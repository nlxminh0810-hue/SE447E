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
$skillCourses = ['Reading' => 0, 'Listening' => 0, 'Writing' => 0, 'Speaking' => 0];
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

    foreach ($skillCourses as $skill => $percent) {
        if (strcasecmp($course['title'], $skill . ' Skills') === 0) {
            $skillCourses[$skill] = $courseProgress;
        }
    }
}
$db->execute("SELECT COALESCE(ROUND(AVG(score),0),0) avg_score FROM test_results WHERE user_id='{$userId}'");
$learningOverview['avgScore'] = (int)($db->getData()['avg_score'] ?? 0);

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
foreach ($skillCourses as $skill => $percent) {
    $skillProgress[] = ['name' => $skill, 'percent' => $percent];
}

require_once 'View/progress/index.php';
