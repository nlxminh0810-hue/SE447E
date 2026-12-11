<?php

// Lesson Controller - Xử lý bài học

Auth::requireLogin();

$lessonCatalog = [
    1 => [
        'id' => 1,
        'course_id' => 1,
        'title' => 'Welcome & Course Overview',
        'description' => 'Làm quen với lộ trình học, cách dùng nền tảng và mục tiêu của khoá học.',
        'duration' => '12 phút',
        'type' => 'Video + Quiz',
        'video_url' => '',
        'progress' => 15,
        'topics' => ['Giới thiệu khoá học', 'Mục tiêu học tập', 'Cách theo dõi tiến độ'],
        'notes' => 'Hãy xem kỹ phần giới thiệu để nắm được cách học hiệu quả nhất trên ENGLISHAI.',
    ],
    2 => [
        'id' => 2,
        'course_id' => 1,
        'title' => 'Vocabulary Starter Pack',
        'description' => 'Bộ từ vựng nền tảng theo chủ đề quen thuộc và cách ghi nhớ bằng ngữ cảnh.',
        'duration' => '18 phút',
        'type' => 'Practice',
        'video_url' => '',
        'progress' => 40,
        'topics' => ['Từ vựng theo chủ đề', 'Flashcards', 'Câu ví dụ thực tế'],
        'notes' => 'Luyện tập 10 từ mới mỗi ngày sẽ giúp bạn tăng vốn từ rất nhanh.',
    ],
    3 => [
        'id' => 3,
        'course_id' => 1,
        'title' => 'Listening Drill: Short Talks',
        'description' => 'Luyện nghe các đoạn hội thoại ngắn với tốc độ tăng dần và câu hỏi kiểm tra nhanh.',
        'duration' => '20 phút',
        'type' => 'Audio + Test',
        'video_url' => '',
        'progress' => 70,
        'topics' => ['Nghe bắt keyword', 'Câu hỏi trắc nghiệm', 'Ôn tập từ vựng liên quan'],
        'notes' => 'Đừng chỉ nghe một lần, hãy nghe lại để bắt được cấu trúc câu và từ khóa.',
    ],
    4 => [
        'id' => 4,
        'course_id' => 1,
        'title' => 'Speaking Challenge',
        'description' => 'Bài luyện nói với mẫu câu thực hành, phản xạ và gợi ý phát âm.',
        'duration' => '15 phút',
        'type' => 'Speaking',
        'video_url' => '',
        'progress' => 90,
        'topics' => ['Phát âm', 'Trả lời ngắn', 'Luyện phản xạ'],
        'notes' => 'Hãy nói thành tiếng, ghi âm lại và nghe để điều chỉnh phát âm của mình.',
    ],
];

$lessonCatalogByCourse = [
    1 => [1, 2, 3, 4],
    2 => [1, 2, 3, 4],
    3 => [1, 2, 3, 4],
    4 => [1, 2, 3, 4],
    5 => [1, 2, 3, 4],
    6 => [1, 2, 3, 4],
    7 => [1, 2, 3, 4],
    8 => [1, 2, 3, 4],
];

function get_course_catalog_id($courseTitle) {
    $catalogIdByTitle = [
        'TOEIC Intensive' => 1, 'IELTS Mastery' => 2,
        'B1 Communicative' => 3, 'B2 Fluency' => 4,
        'Reading Skills' => 5, 'Listening Skills' => 6,
        'Writing Skills' => 7, 'Speaking Skills' => 8,
    ];
    return $catalogIdByTitle[$courseTitle ?? ''] ?? 1;
}

function get_lesson_catalog() {
    global $lessonCatalog;
    return $lessonCatalog;
}

function normalize_db_lesson_row($row) {
    if (!$row) return null;
    $content = isset($row['content']) ? json_decode($row['content'], true) : null;
    if (is_array($content)) {
        $row['description'] = $content['description'] ?? ($row['description'] ?? '');
        $row['duration'] = $content['duration'] ?? ($row['duration'] ?? '');
        $row['type'] = $content['type'] ?? ($row['type'] ?? 'Lesson');
        $row['progress'] = $content['progress'] ?? ($row['progress'] ?? 0);
        $row['topics'] = $content['topics'] ?? [];
        $row['notes'] = $content['notes'] ?? ($row['notes'] ?? '');
        if (empty($row['video_url']) && !empty($content['video_url'])) $row['video_url'] = $content['video_url'];
        $row['lesson_content'] = $content['lesson_content'] ?? '';
        if ($row['lesson_content'] === '' && empty($content['video_url']) && !empty($row['content'])) {
            $row['lesson_content'] = $row['content'];
        }
        if (isset($content['lesson_content'])) {
            $row['content'] = $content['lesson_content'];
        }
    }
    return $row;
}

function get_lessons_by_course($courseId) {
    global $db;
    global $lessonCatalogByCourse;
    $catalog = get_lesson_catalog();
    require_once 'Model/LessonModel.php';
    $lessonModel = new LessonModel($db);
    $dbLessons = $lessonModel->getLessonsByCourse($courseId);
    $courseRow = $db->getDataWhere('courses', "id = '" . (int)$courseId . "'");
    if (empty($courseRow['title'])) return [];
    if (!empty($dbLessons)) {
        $catalogCourseId = get_course_catalog_id($courseRow['title'] ?? '');
        $lessons = [];
        foreach ($dbLessons as $lesson) {
            $normalized = normalize_db_lesson_row($lesson);
            $normalized['course_id'] = (int)$courseId;
            $normalized['order_index'] = (int)($normalized['order_index'] ?? count($lessons) + 1);
            $lessons[] = $normalized;
        }
        $supplementalLessons = ((int)$courseId === $catalogCourseId) ? [] : get_lessons_by_course($catalogCourseId);
        $existingTitles = array_map(function ($lesson) { return strtolower(trim($lesson['title'])); }, $lessons);
        $nextOrder = count($lessons) + 1;
        foreach ($supplementalLessons as $supplemental) {
            if (in_array(strtolower(trim($supplemental['title'])), $existingTitles, true)) continue;
            $supplemental['id'] = null;
            $supplemental['course_id'] = (int)$courseId;
            $supplemental['order_index'] = $nextOrder++;
            $lessons[] = $supplemental;
        }
        return $lessons;
    }

    if ((int)$courseId === 0 || empty($courseRow['title'])) return [];
    $catalogCourseId = get_course_catalog_id($courseRow['title'] ?? '');
    if ($catalogCourseId !== (int)$courseId) {
        $lessons = get_lessons_by_course($catalogCourseId);
        foreach ($lessons as &$lesson) $lesson['course_id'] = (int)$courseId;
        unset($lesson);
        return $lessons;
    }

    $lessonIds = isset($lessonCatalogByCourse[$courseId]) ? $lessonCatalogByCourse[$courseId] : $lessonCatalogByCourse[1];
    $lessons = [];

    foreach ($lessonIds as $lessonId) {
        if (isset($catalog[$lessonId])) {
            $lesson = $catalog[$lessonId];
            $lesson['course_id'] = (int)$courseId;
            $lessons[] = $lesson;
        }
    }

    return $lessons;
}

function get_course_lesson_url($courseId) {
    global $db;
    $courseId = (int)$courseId;
    $row = $db->getDataWhere('courses', "id = '{$courseId}'");
    $titleMap = [
        'TOEIC Intensive' => 'toeic', 'IELTS Mastery' => 'ielts',
        'B1 Communicative' => 'b1', 'B2 Fluency' => 'b2',
        'Reading Skills' => 'reading', 'Listening Skills' => 'listening',
        'Writing Skills' => 'writing', 'Speaking Skills' => 'speaking',
    ];
    $slug = $titleMap[$row['title'] ?? ''] ?? 'toeic';
    return '?controller=course&action=checkout&course=' . urlencode($slug);
}

function get_course_slug_for_lesson($courseId) {
    global $db;
    $courseId = (int)$courseId;
    $row = $db->getDataWhere('courses', "id = '{$courseId}'");
    $titleMap = [
        'TOEIC Intensive' => 'toeic', 'IELTS Mastery' => 'ielts',
        'B1 Communicative' => 'b1', 'B2 Fluency' => 'b2',
        'Reading Skills' => 'reading', 'Listening Skills' => 'listening',
        'Writing Skills' => 'writing', 'Speaking Skills' => 'speaking',
    ];
    return $titleMap[$row['title'] ?? ''] ?? 'toeic';
}

function get_lesson_catalog_course_id($courseId) {
    global $db;
    $courseId = (int)$courseId;
    $row = $db->getDataWhere('courses', "id = '{$courseId}'");
    return get_course_catalog_id($row['title'] ?? '');
}

function get_lesson_by_id($lessonId) {
    global $db;
    $catalog = get_lesson_catalog();
    require_once 'Model/LessonModel.php';
    $lessonModel = new LessonModel($db);
    $dbLesson = normalize_db_lesson_row($lessonModel->getLessonById($lessonId));
    if ($dbLesson) {
        return $dbLesson;
    }
    return null;
}

function get_completed_lesson_ids($userId, $courseId) {
    global $db;
    $userId = (int)$userId;
    $courseId = (int)$courseId;
    $db->execute("SELECT lp.lesson_id FROM lesson_progress lp JOIN lessons l ON l.id=lp.lesson_id WHERE lp.user_id='{$userId}' AND l.course_id='{$courseId}' AND lp.completed=1");
    $completedIds = [];
    while ($row = $db->getData()) {
        $completedIds[(int)$row['lesson_id']] = true;
    }
    return $completedIds;
}

$action = isset($_GET['action']) ? $_GET['action'] : 'index';

switch($action) {

    case 'support': {
        Auth::requireLogin();
        $requestId=(int)($_GET['id']??0); $userId=(int)($_SESSION['user']['id']??0); $lessonId=(int)($_GET['lesson_id']??0);
        $db->execute("SELECT sr.*,u.full_name teacher_name,c.title course_title,l.title lesson_title FROM teacher_support_requests sr JOIN users u ON u.id=sr.teacher_id JOIN courses c ON c.id=sr.course_id LEFT JOIN lessons l ON l.id=sr.lesson_id WHERE sr.id='{$requestId}' AND sr.student_id='{$userId}' LIMIT 1");
        $activeSupport=$db->getData(); if(!$activeSupport){http_response_code(404);die('Không tìm thấy yêu cầu hỗ trợ của bạn.');}
        if($_SERVER['REQUEST_METHOD']==='POST'){
            if(!hash_equals($_SESSION['lesson_support_csrf']??'',(string)($_POST['csrf_token']??''))){http_response_code(400);die('Phiên biểu mẫu hết hạn. Hãy tải lại.');}
            $message=trim($_POST['message']??''); if($message!==''){$db->execute("INSERT INTO teacher_support_messages(request_id,sender_id,message) VALUES ('{$requestId}','{$userId}','".$db->escapeString($message)."')");$db->execute("UPDATE teacher_support_requests SET status='open' WHERE id='{$requestId}'");}
            header('Location: ?controller=lesson&action=support&id='.$requestId.'&lesson_id='.$lessonId);exit;
        }
        $db->execute("SELECT m.*,u.full_name sender_name FROM teacher_support_messages m JOIN users u ON u.id=m.sender_id WHERE m.request_id='{$requestId}' ORDER BY m.id");$supportMessages=[];while($m=$db->getData()){$supportMessages[]=$m;}
        $supportCsrfToken=$_SESSION['lesson_support_csrf']??'';$supportLessonId=$lessonId;require 'View/lesson/support_thread.php';break;
    }


    // Danh sách bài học của khóa học
    case 'index':
    default: {
            $courseId = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
            if ($courseId <= 0) {
                header('Location: ?controller=course');
                exit;
            }
            // ensure user is enrolled in this course
            require_once 'Model/CourseModel.php';
            $courseModel = new CourseModel($db);
            $userId = $_SESSION['user']['id'] ?? null;
            if (!$courseModel->isEnrolled($userId, $courseId)) {
                // redirect to checkout for this course
                header('Location: ' . get_course_lesson_url($courseId));
                exit;
            }
            $lessons = get_lessons_by_course($courseId);
            if (empty($lessons)) {
                header('Location: ?controller=course&action=detail&course=toeic');
                exit;
            }
            $completedLessonIds = get_completed_lesson_ids((int)$userId, $courseId);
            $completedLessonCount = 0;
            foreach ($lessons as &$courseLesson) {
                $courseLesson['is_completed'] = !empty($courseLesson['id']) && isset($completedLessonIds[(int)$courseLesson['id']]);
                $courseLesson['progress'] = $courseLesson['is_completed'] ? 100 : 0;
                if ($courseLesson['is_completed']) {
                    $completedLessonCount++;
                }
            }
            unset($courseLesson);
            $courseProgress = (int)round(($completedLessonCount / count($lessons)) * 100);
            $currentLesson = $lessons[0];
            foreach ($lessons as $courseLesson) {
                if (empty($courseLesson['is_completed'])) {
                    $currentLesson = $courseLesson;
                    break;
                }
            }
            require_once 'View/lesson/list.php';
        break;
    }


    // Chi tiết bài học
    case 'view': {
        $lessonId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $lesson = $lessonId > 0 ? get_lesson_by_id($lessonId) : null;
        $lessons = $lesson ? get_lessons_by_course((int)$lesson['course_id']) : [];
        $matchedLesson = null;
        foreach ($lessons as $courseLesson) {
            if ((int)$courseLesson['id'] === $lessonId) { $matchedLesson = $courseLesson; break; }
        }
        if (!$matchedLesson) {
            header('Location: ?controller=course');
            exit;
        }
        $lesson = $matchedLesson;
        // check enrollment for this lesson's course
        require_once 'Model/CourseModel.php';
        $courseModel = new CourseModel($db);
        $userId = $_SESSION['user']['id'] ?? null;
        if (!$courseModel->isEnrolled($userId, $lesson['course_id'])) {
                header('Location: ' . get_course_lesson_url($lesson['course_id']));
                exit;
        }
        $completedLessonIds = get_completed_lesson_ids((int)$userId, (int)$lesson['course_id']);
        $completedLessonCount = 0;
        foreach ($lessons as &$courseLesson) {
            $courseLesson['is_completed'] = !empty($courseLesson['id']) && isset($completedLessonIds[(int)$courseLesson['id']]);
            $courseLesson['progress'] = $courseLesson['is_completed'] ? 100 : 0;
            if ($courseLesson['is_completed']) {
                $completedLessonCount++;
            }
        }
        unset($courseLesson);
        $courseProgress = count($lessons) > 0 ? (int)round(($completedLessonCount / count($lessons)) * 100) : 0;
        foreach ($lessons as $courseLesson) {
            if ((int)($courseLesson['id'] ?? 0) === $lessonId) {
                $lesson = $courseLesson;
                break;
            }
        }
        $supportSent = isset($_GET['support_sent']);
        $supportError = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['lesson_support'] ?? '') === '1') {
            $subject = trim($_POST['subject'] ?? '');
            $message = trim($_POST['message'] ?? '');
            if ($subject === '' || $message === '') {
                $supportError = 'Hãy nhập tiêu đề và nội dung cần hỏi.';
            } elseif (!hash_equals($_SESSION['lesson_support_csrf'] ?? '', (string)($_POST['csrf_token'] ?? ''))) {
                $supportError = 'Phiên biểu mẫu đã hết hạn. Hãy tải lại trang rồi gửi lại.';
            } else {
                $db->execute("SELECT teacher_id FROM courses WHERE id='" . (int)$lesson['course_id'] . "' LIMIT 1");
                $courseOwner = $db->getData();
                $teacherId = (int)($courseOwner['teacher_id'] ?? 0);
                $db->execute("SELECT u.id FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id WHERE u.id='{$teacherId}' AND r.name='teacher' AND u.status=1 LIMIT 1");
                if (!$db->getData()) {
                    $supportError = 'Khóa học này chưa được gán giáo viên. Vui lòng liên hệ quản trị viên.';
                } else {
                    $subject = $db->escapeString(mb_substr($subject, 0, 200));
                    $courseId = (int)$lesson['course_id'];
                    $db->execute("INSERT INTO teacher_support_requests(student_id,teacher_id,course_id,lesson_id,subject) VALUES ('".(int)$userId."','{$teacherId}','{$courseId}','{$lessonId}','{$subject}')");
                    $requestId = $db->getInsertId();
                    $db->execute("INSERT INTO teacher_support_messages(request_id,sender_id,message) VALUES ('{$requestId}','".(int)$userId."','".$db->escapeString($message)."')");
            header('Location: ?controller=lesson&action=view&id='.$lessonId.'&support_sent=1#teacher-support'); exit;
                }
            }
        }
        if (empty($_SESSION['lesson_support_csrf'])) { $_SESSION['lesson_support_csrf'] = bin2hex(random_bytes(32)); }
        $lessonSupportToken = $_SESSION['lesson_support_csrf'];
        $db->execute("SELECT sr.*,u.full_name teacher_name,(SELECT message FROM teacher_support_messages WHERE request_id=sr.id ORDER BY id DESC LIMIT 1) last_message FROM teacher_support_requests sr JOIN users u ON u.id=sr.teacher_id WHERE sr.student_id='".(int)$userId."' AND sr.lesson_id='{$lessonId}' ORDER BY sr.updated_at DESC");
        $lessonSupportRequests=[]; while($supportRow=$db->getData()){$lessonSupportRequests[]=$supportRow;}
        require_once 'Model/LessonModel.php';
        $lessonModel = new LessonModel($db);
        $isLessonCompleted = !empty($lesson['is_completed']);
        require_once 'View/lesson/view.php';
        break;
    }

    // Hoàn thành bài học
    case 'complete': {
        $lessonId = isset($_POST['lesson_id']) ? (int)$_POST['lesson_id'] : 0;
        $lesson = get_lesson_by_id($lessonId);
        if (!$lesson) {
            header('Location: ?controller=course');
            exit;
        }
        if (!hash_equals($_SESSION['lesson_complete_csrf'] ?? '', (string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(400);
            die('Phiên biểu mẫu đã hết hạn. Hãy tải lại trang rồi thử lại.');
        }
        require_once 'Model/CourseModel.php';
        $courseModel = new CourseModel($db);
        $userId = (int)($_SESSION['user']['id'] ?? 0);
        if (!$courseModel->isEnrolled($userId, (int)$lesson['course_id'])) {
            header('Location: ?controller=course');
            exit;
        }
        require_once 'Model/LessonModel.php';
        $lessonModel = new LessonModel($db);
        $lessonModel->completeLesson($userId, $lessonId);
        header('Location: ?controller=lesson&action=view&id=' . $lessonId . '&completed=1');
        exit;
        break;
    }
}

?>
