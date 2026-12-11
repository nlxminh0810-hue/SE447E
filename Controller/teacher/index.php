<?php
// Teacher workspace. Every test and student query is scoped to courses owned by this teacher.
require_once __DIR__ . '/../../Model/TestModel.php';
$teacherId = (int)($_SESSION['user']['id'] ?? 0);
$action = $_GET['action'] ?? 'index';
$teacherCourses = [];
$db->execute("SELECT c.id, c.title, (SELECT COUNT(*) FROM course_enrollments e WHERE e.course_id=c.id AND e.status IN ('active','completed')) students FROM courses c WHERE c.teacher_id='{$teacherId}' ORDER BY c.title");
while ($row = $db->getData()) { $teacherCourses[] = $row; }
$courseIds = array_map(static function ($row) { return (int)$row['id']; }, $teacherCourses);
$courseScope = $courseIds ? 't.course_id IN (' . implode(',', $courseIds) . ')' : '1=0';
$ownedTest = static function ($testId) use ($db, $courseScope) {
    $id = (int)$testId;
    $db->execute("SELECT t.*, c.title AS course_title FROM tests t JOIN courses c ON c.id=t.course_id WHERE t.id='{$id}' AND c.teacher_id='" . (int)($_SESSION['user']['id'] ?? 0) . "' LIMIT 1");
    return $db->getData();
};
$ensureQuestionFormCsrf = static function () {
    if (empty($_SESSION['teacher_csrf'])) {
        $_SESSION['teacher_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['teacher_csrf'];
};

switch ($action) {
    case 'tests':
    case 'index':
        $db->execute("SELECT t.*, c.title AS course_title, (SELECT COUNT(*) FROM questions q WHERE q.test_id=t.id) question_count FROM tests t JOIN courses c ON c.id=t.course_id WHERE c.teacher_id='{$teacherId}' ORDER BY t.created_at DESC");
        $tests = [];
        while ($row = $db->getData()) { $tests[] = $row; }
        $db->execute("SELECT COUNT(*) attempts, COALESCE(AVG(tr.score),0) avg_score FROM test_results tr JOIN tests t ON t.id=tr.test_id JOIN courses c ON c.id=t.course_id WHERE c.teacher_id='{$teacherId}'");
        $testStats = $db->getData();
        require 'View/teacher/dashboard.php';
        break;

    case 'students':
        $db->execute("SELECT u.id,u.full_name,u.email,c.title course_title,e.status,e.enrolled_at,(SELECT COUNT(DISTINCT l.id) FROM lesson_progress lp JOIN lessons l ON l.id=lp.lesson_id WHERE lp.user_id=u.id AND lp.completed=1 AND l.course_id=c.id) completed_lessons,(SELECT COUNT(*) FROM lessons l WHERE l.course_id=c.id AND l.status=1) total_lessons,(SELECT ROUND(AVG(tr.score),1) FROM test_results tr JOIN tests t ON t.id=tr.test_id WHERE tr.user_id=u.id AND t.course_id=c.id) avg_score FROM course_enrollments e JOIN users u ON u.id=e.user_id JOIN courses c ON c.id=e.course_id WHERE c.teacher_id='{$teacherId}' AND e.status IN ('active','completed') ORDER BY c.title,u.full_name");
        $students = [];
        while ($row = $db->getData()) { $students[] = $row; }
        require 'View/teacher/students.php';
        break;

    case 'create_test':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $courseId = (int)($_POST['course_id'] ?? 0);
            $course = $db->getDataWhere('courses', "id='{$courseId}' AND teacher_id='{$teacherId}'");
            $title = trim($_POST['title'] ?? '');
            if ($course && $title !== '') {
                $safeTitle = $db->escapeString($title);
                $lessonId = (int)($_POST['lesson_id'] ?? 0);
                $duration = max(1, min(300, (int)($_POST['duration_minutes'] ?? 15)));
                if ($lessonId) {
                    $lesson = $db->getDataWhere('lessons', "id='{$lessonId}' AND course_id='{$courseId}'");
                    if (!$lesson) { $lessonId = 0; }
                }
                $lessonSql = $lessonId ? "'{$lessonId}'" : 'NULL';
                $db->execute("INSERT INTO tests (course_id,lesson_id,title,duration_minutes) VALUES ('{$courseId}',{$lessonSql},'{$safeTitle}','{$duration}')");
                header('Location: ?controller=teacher&action=tests'); exit;
            }
            $error = 'Vui lòng chọn khóa học được giao và nhập tên bài kiểm tra.';
        }
        $courseList = $teacherCourses;
        require 'View/teacher/test_form.php';
        break;

    case 'edit_test':
        $test = $ownedTest($_GET['id'] ?? 0);
        if (!$test) { http_response_code(404); die('Không tìm thấy bài kiểm tra trong khóa học bạn phụ trách.'); }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $title = $db->escapeString(trim($_POST['title'] ?? ''));
            $duration = max(1, min(300, (int)($_POST['duration_minutes'] ?? 15)));
            if ($title !== '') { $db->execute("UPDATE tests SET title='{$title}', duration_minutes='{$duration}' WHERE id='" . (int)$test['id'] . "'"); }
            header('Location: ?controller=teacher&action=tests'); exit;
        }
        require 'View/teacher/test_form.php';
        break;

    case 'delete_test':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            die('Method not allowed');
        }
        if (!hash_equals($_SESSION['teacher_csrf'] ?? '', (string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(400);
            die('Phiên biểu mẫu hết hạn. Hãy tải lại trang và thử lại.');
        }
        $test = $ownedTest($_POST['id'] ?? 0);
        if (!$test) {
            http_response_code(404);
            die('Không tìm thấy bài kiểm tra trong khóa học bạn phụ trách.');
        }

        $testId = (int)$test['id'];
        $db->execute("SELECT id FROM questions WHERE test_id='{$testId}'");
        $questionIds = [];
        while ($question = $db->getData()) {
            $questionIds[] = (int)$question['id'];
        }
        foreach ($questionIds as $questionId) {
            $db->delete('answers', "question_id='{$questionId}'");
        }
        $db->delete('questions', "test_id='{$testId}'");
        $db->delete('test_results', "test_id='{$testId}'");
        $db->delete('tests', "id='{$testId}'");

        header('Location: ?controller=teacher&action=tests');
        exit;

    case 'questions':
        $test = $ownedTest($_GET['test_id'] ?? 0);
        if (!$test) { http_response_code(404); die('Không tìm thấy bài kiểm tra trong khóa học bạn phụ trách.'); }
        $testModel = new TestModel($db);
        $questions = $testModel->getQuestionsByTest((int)$test['id']);
        require 'View/teacher/questions.php';
        break;

    case 'create_question':
        $testId = (int)($_GET['test_id'] ?? $_POST['test_id'] ?? 0);
        $test = $ownedTest($testId);
        if (!$test) { http_response_code(404); die('Không tìm thấy bài kiểm tra trong khóa học bạn phụ trách.'); }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($_SESSION['teacher_csrf'] ?? '', (string)($_POST['csrf_token'] ?? ''))) {
                http_response_code(400); die('Phiên biểu mẫu hết hạn. Hãy tải lại trang và thử lại.');
            }
            $content = trim($_POST['content'] ?? '');
            $answers = $_POST['answer_content'] ?? [];
            $correctIndex = isset($_POST['answer_correct']) ? (int)$_POST['answer_correct'] : -1;
            $validAnswers = array_filter($answers, static function ($answer) { return trim($answer) !== ''; });
            $validCorrect = isset($answers[$correctIndex]) && trim($answers[$correctIndex]) !== '';
            if ($content !== '' && count($validAnswers) >= 2 && $validCorrect) {
                $content = $db->escapeString($content);
                $db->execute("INSERT INTO questions (test_id,content,type,order_index) VALUES ('{$testId}','{$content}','single_choice','" . (int)($_POST['order_index'] ?? 0) . "')");
                $questionId = $db->getInsertId();
                foreach ($answers as $idx => $answer) {
                    $answer = trim($answer); if ($answer === '') continue;
                    $answer = $db->escapeString($answer); $isCorrect = ((int)$idx === $correctIndex) ? 1 : 0;
                    $db->execute("INSERT INTO answers (question_id,content,is_correct) VALUES ('{$questionId}','{$answer}','{$isCorrect}')");
                }
                header('Location: ?controller=teacher&action=questions&test_id=' . $testId); exit;
            }
            $error = 'Nhập câu hỏi, ít nhất hai đáp án và chọn đúng một đáp án đúng.';
        }
        $csrfToken = $ensureQuestionFormCsrf();
        require 'View/teacher/question_form.php';
        break;

    case 'edit_question':
        $questionId = (int)($_GET['id'] ?? 0);
        $db->execute("SELECT q.* FROM questions q JOIN tests t ON t.id=q.test_id JOIN courses c ON c.id=t.course_id WHERE q.id='{$questionId}' AND c.teacher_id='{$teacherId}' LIMIT 1");
        $question = $db->getData();
        if (!$question) { http_response_code(404); die('Không tìm thấy câu hỏi trong khóa học bạn phụ trách.'); }
        $test = $ownedTest($question['test_id']);
        $testModel = new TestModel($db); $answers = $testModel->getAnswersByQuestion($questionId);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($_SESSION['teacher_csrf'] ?? '', (string)($_POST['csrf_token'] ?? ''))) {
                http_response_code(400); die('Phiên biểu mẫu hết hạn. Hãy tải lại trang và thử lại.');
            }
            $content = trim($_POST['content'] ?? ''); $answerInput = $_POST['answer_content'] ?? []; $correctIndex = isset($_POST['answer_correct']) ? (int)$_POST['answer_correct'] : -1;
            $validAnswers = array_filter($answerInput, static function ($answer) { return trim($answer) !== ''; });
            $validCorrect = isset($answerInput[$correctIndex]) && trim($answerInput[$correctIndex]) !== '';
            if ($content !== '' && count($validAnswers) >= 2 && $validCorrect) {
                $db->execute("UPDATE questions SET content='" . $db->escapeString($content) . "' WHERE id='{$questionId}'");
                $db->delete('answers', "question_id='{$questionId}'");
                foreach ($answerInput as $idx => $answer) { $answer=trim($answer); if ($answer==='') continue; $db->execute("INSERT INTO answers (question_id,content,is_correct) VALUES ('{$questionId}','" . $db->escapeString($answer) . "','" . ((int)$idx===$correctIndex?1:0) . "')"); }
                header('Location: ?controller=teacher&action=questions&test_id=' . (int)$test['id']); exit;
            }
            $error = 'Nhập câu hỏi, ít nhất hai đáp án và chọn đúng một đáp án đúng.';
        }
        $csrfToken = $ensureQuestionFormCsrf();
        require 'View/teacher/question_form.php';
        break;

    case 'delete_question':
        $questionId = (int)($_GET['id'] ?? 0);
        $db->execute("SELECT q.test_id FROM questions q JOIN tests t ON t.id=q.test_id JOIN courses c ON c.id=t.course_id WHERE q.id='{$questionId}' AND c.teacher_id='{$teacherId}' LIMIT 1");
        $row=$db->getData(); if (!$row) { http_response_code(404); die('Không tìm thấy câu hỏi trong khóa học bạn phụ trách.'); }
        $db->delete('questions', "id='{$questionId}'");
        header('Location: ?controller=teacher&action=questions&test_id=' . (int)$row['test_id']); exit;

    case 'results':
        $testId = (int)($_GET['test_id'] ?? 0); $test = $ownedTest($testId);
        if (!$test) { http_response_code(404); die('Không tìm thấy bài kiểm tra trong khóa học bạn phụ trách.'); }
        $db->execute("SELECT tr.*,u.full_name,u.email FROM test_results tr JOIN users u ON u.id=tr.user_id WHERE tr.test_id='{$testId}' ORDER BY tr.created_at DESC");
        $results=[]; while ($row=$db->getData()) { $results[]=$row; }
        require 'View/teacher/results.php'; break;

    case 'questions_inbox':
        $db->execute("SELECT cs.id session_id,cs.title,cs.updated_at,u.full_name,u.email,(SELECT cm.content FROM chat_messages cm WHERE cm.session_id=cs.id AND cm.role='user' ORDER BY cm.id DESC LIMIT 1) last_question FROM chat_sessions cs JOIN users u ON u.id=cs.user_id JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id AND r.name='student' WHERE EXISTS (SELECT 1 FROM chat_messages cm WHERE cm.session_id=cs.id AND cm.role='user') ORDER BY cs.updated_at DESC LIMIT 100");
        $inbox=[]; while ($row=$db->getData()) { $inbox[]=$row; }
        require 'View/teacher/inbox.php'; break;

    case 'support':
        if (empty($_SESSION['teacher_support_csrf'])) { $_SESSION['teacher_support_csrf'] = bin2hex(random_bytes(32)); }
        $supportCsrfToken = $_SESSION['teacher_support_csrf'];
        $db->execute("SELECT sr.*,u.full_name student_name,u.email student_email,c.title course_title,l.title lesson_title,(SELECT message FROM teacher_support_messages WHERE request_id=sr.id ORDER BY id DESC LIMIT 1) last_message FROM teacher_support_requests sr JOIN users u ON u.id=sr.student_id LEFT JOIN courses c ON c.id=sr.course_id LEFT JOIN lessons l ON l.id=sr.lesson_id WHERE sr.teacher_id='{$teacherId}' ORDER BY FIELD(sr.status,'open','answered','closed'),sr.updated_at DESC");
        $supportRequests=[]; while ($row=$db->getData()) { $supportRequests[]=$row; }
        $activeSupportId=(int)($_GET['id']??0); $activeSupport=null; $supportMessages=[];
        if ($activeSupportId) {
            $db->execute("SELECT sr.*,u.full_name student_name,u.email student_email,c.title course_title,l.title lesson_title FROM teacher_support_requests sr JOIN users u ON u.id=sr.student_id LEFT JOIN courses c ON c.id=sr.course_id LEFT JOIN lessons l ON l.id=sr.lesson_id WHERE sr.id='{$activeSupportId}' AND sr.teacher_id='{$teacherId}' LIMIT 1");
            $activeSupport=$db->getData();
            if ($activeSupport) { $db->execute("SELECT m.*,u.full_name sender_name FROM teacher_support_messages m JOIN users u ON u.id=m.sender_id WHERE m.request_id='{$activeSupportId}' ORDER BY m.id"); while($row=$db->getData()){$supportMessages[]=$row;} }
        }
        require 'View/teacher/support.php'; break;

    case 'support_reply':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); die('Method not allowed'); }
        if (!hash_equals($_SESSION['teacher_support_csrf'] ?? '', (string)($_POST['csrf_token'] ?? ''))) { http_response_code(400); die('Phiên biểu mẫu hết hạn. Hãy thử lại.'); }
        $requestId=(int)($_POST['request_id']??0); $message=trim($_POST['message']??'');
        $db->execute("SELECT id FROM teacher_support_requests WHERE id='{$requestId}' AND teacher_id='{$teacherId}' LIMIT 1");
        if (!$db->getData() || $message==='') { http_response_code(404); die('Không tìm thấy yêu cầu hỗ trợ hoặc nội dung trả lời trống.'); }
        $db->execute("INSERT INTO teacher_support_messages(request_id,sender_id,message) VALUES ('{$requestId}','{$teacherId}','".$db->escapeString($message)."')");
        $db->execute("UPDATE teacher_support_requests SET status='answered' WHERE id='{$requestId}' AND teacher_id='{$teacherId}'");
        header('Location: ?controller=teacher&action=support&id='.$requestId); exit;

    default:
        header('Location: ?controller=teacher'); exit;
}
?>
