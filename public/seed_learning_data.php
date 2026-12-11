<?php
/**
 * Seed real learning data into englishai.
 *
 * Usage:
 *   php public/seed_learning_data.php
 * Requires ENABLE_DATA_SEED=true in .env (or SEED_DATA=true in CLI).
 */

require_once __DIR__ . '/../bootstrap/load_env.php';
require_once __DIR__ . '/../Model/DBConfig.php';

$seedEnabled = (getenv('ENABLE_DATA_SEED') === 'true') || (PHP_SAPI === 'cli' && getenv('SEED_DATA') === 'true');
if (!$seedEnabled) {
    http_response_code(403);
    exit('Data seeding is disabled. Set ENABLE_DATA_SEED=true in .env or SEED_DATA=true for CLI.');
}

$db = new Database();
$conn = $db->connect();

function esc($conn, $value) {
    return $conn->real_escape_string((string)$value);
}

function fetchOne($conn, $sql) {
    $res = Database::queryCompatible($conn, $sql);
    if ($res && $res->num_rows > 0) {
        return $res->fetch_assoc();
    }
    return null;
}

function fetchAll($conn, $sql) {
    $res = Database::queryCompatible($conn, $sql);
    $rows = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function findTeacherId($conn) {
    $row = fetchOne($conn, "SELECT u.id FROM users u INNER JOIN user_roles ur ON ur.user_id = u.id INNER JOIN roles r ON r.id = ur.role_id WHERE r.name = 'teacher' ORDER BY u.id ASC LIMIT 1");
    if ($row && isset($row['id'])) {
        return (int)$row['id'];
    }
    $row = fetchOne($conn, "SELECT id FROM users ORDER BY id ASC LIMIT 1");
    return $row ? (int)$row['id'] : null;
}

function upsertCourse($conn, $course, $teacherId = null) {
    $title = esc($conn, $course['title']);
    $existing = fetchOne($conn, "SELECT id FROM courses WHERE title = '{$title}' LIMIT 1");
    $data = [
        'title' => $course['title'],
        'description' => $course['description'],
        'price' => $course['price'],
        'level' => $course['level'],
        'thumbnail_url' => $course['thumbnail_url'],
        'status' => 1,
    ];
    if (array_key_exists('promo_video_url', $course) && trim((string)$course['promo_video_url']) !== '') $data['promo_video_url'] = $course['promo_video_url'];
    if ($teacherId !== null) {
        $data['teacher_id'] = $teacherId;
    }

    if ($existing) {
        $sets = [];
        foreach ($data as $key => $value) {
            $sets[] = $key . " = '" . esc($conn, $value) . "'";
        }
        $sql = "UPDATE courses SET " . implode(', ', $sets) . " WHERE id = '" . (int)$existing['id'] . "'";
        Database::queryCompatible($conn, $sql);
        return (int)$existing['id'];
    }

    $columns = implode(', ', array_keys($data));
    $values = [];
    foreach ($data as $value) {
        $values[] = "'" . esc($conn, $value) . "'";
    }
    $sql = "INSERT INTO courses ({$columns}) VALUES (" . implode(', ', $values) . ")";
    Database::queryCompatible($conn, $sql);
    return (int)$conn->insert_id;
}

function upsertLesson($conn, $courseId, $lesson) {
    $title = esc($conn, $lesson['title']);
    $existing = fetchOne($conn, "SELECT id FROM lessons WHERE course_id = '" . (int)$courseId . "' AND title = '{$title}' LIMIT 1");
    $existingContent = $existing ? fetchOne($conn, "SELECT content FROM lessons WHERE id = '" . (int)$existing['id'] . "'") : null;

    $payload = [
        'description' => $lesson['description'],
        'duration' => $lesson['duration'],
        'type' => $lesson['type'],
        'progress' => $lesson['progress'],
        'topics' => $lesson['topics'],
        'notes' => $lesson['notes'],
        'lesson_content' => $lesson['notes'],
    ];
    if (!empty($lesson['video_url'])) {
        $payload['video_url'] = $lesson['video_url'];
    } elseif ($existingContent && strpos((string)$existingContent['content'], '"lesson_content"') !== false) {
        $oldPayload = json_decode($existingContent['content'], true);
        if (!empty($oldPayload['video_url'])) $payload['video_url'] = $oldPayload['video_url'];
    }
    $existingVideo = $existing ? fetchOne($conn, "SELECT video_url FROM lessons WHERE id = '" . (int)$existing['id'] . "'") : null;
    $existingVideoUrl = trim((string)($existingVideo['video_url'] ?? ''));
    $isSharedPlaceholder = preg_match('~youtube\.com/watch\?v=juKd26qkNAw~i', $existingVideoUrl) === 1;
    $videoUrl = !empty($lesson['video_url']) ? $lesson['video_url'] : ($isSharedPlaceholder ? '' : $existingVideoUrl);

    $data = [
        'course_id' => (int)$courseId,
        'title' => $lesson['title'],
        'video_url' => $videoUrl,
        'content' => json_encode($payload, JSON_UNESCAPED_UNICODE),
        'order_index' => (int)$lesson['order_index'],
        'status' => 1,
    ];

    if ($existing) {
        $sets = [];
        foreach ($data as $key => $value) {
            $sets[] = $key . " = '" . esc($conn, $value) . "'";
        }
        $sql = "UPDATE lessons SET " . implode(', ', $sets) . " WHERE id = '" . (int)$existing['id'] . "'";
        Database::queryCompatible($conn, $sql);
        return (int)$existing['id'];
    }

    $columns = implode(', ', array_keys($data));
    $values = [];
    foreach ($data as $value) {
        $values[] = "'" . esc($conn, $value) . "'";
    }
    $sql = "INSERT INTO lessons ({$columns}) VALUES (" . implode(', ', $values) . ")";
    Database::queryCompatible($conn, $sql);
    return (int)$conn->insert_id;
}

function removePlaceholderLessons($conn, $courseId, $titles) {
    $escaped = [];
    foreach ($titles as $title) $escaped[] = "'" . esc($conn, $title) . "'";
    if (!$escaped) return;
    Database::queryCompatible($conn, "DELETE FROM lessons WHERE course_id = '" . (int)$courseId . "' AND title IN (" . implode(', ', $escaped) . ")");
}

function findCourseVideoUrl($title) {
    $keys = [
        'TOEIC Intensive' => 'TOEIC', 'IELTS Mastery' => 'IELTS',
        'B1 Communicative' => 'B1', 'B2 Fluency' => 'B2',
        'Reading Skills' => 'READING', 'Listening Skills' => 'LISTENING',
        'Writing Skills' => 'WRITING', 'Speaking Skills' => 'SPEAKING',
    ];
    $key = $keys[$title] ?? strtoupper(preg_replace('/[^A-Z0-9]+/i', '_', $title));
    return trim((string)(getenv('ENGLISHAI_COURSE_VIDEO_' . $key) ?: ''));
}

function upsertTest($conn, $courseId, $lessonId, $test) {
    $title = esc($conn, $test['title']);
    $existing = fetchOne($conn, "SELECT id FROM tests WHERE course_id = '" . (int)$courseId . "' AND title = '{$title}' LIMIT 1");
    $data = [
        'course_id' => (int)$courseId,
        'lesson_id' => (int)$lessonId,
        'title' => $test['title'],
        'duration_minutes' => (int)$test['duration_minutes'],
    ];

    if ($existing) {
        $sets = [];
        foreach ($data as $key => $value) {
            $sets[] = $key . " = '" . esc($conn, $value) . "'";
        }
        $sql = "UPDATE tests SET " . implode(', ', $sets) . " WHERE id = '" . (int)$existing['id'] . "'";
        Database::queryCompatible($conn, $sql);
        return (int)$existing['id'];
    }

    $columns = implode(', ', array_keys($data));
    $values = [];
    foreach ($data as $value) {
        $values[] = "'" . esc($conn, $value) . "'";
    }
    $sql = "INSERT INTO tests ({$columns}) VALUES (" . implode(', ', $values) . ")";
    Database::queryCompatible($conn, $sql);
    return (int)$conn->insert_id;
}

function upsertQuestion($conn, $testId, $question) {
    $content = esc($conn, $question['content']);
    $existing = fetchOne($conn, "SELECT id FROM questions WHERE test_id = '" . (int)$testId . "' AND content = '{$content}' LIMIT 1");
    $data = [
        'test_id' => (int)$testId,
        'content' => $question['content'],
        'type' => 'single_choice',
        'order_index' => (int)$question['order_index'],
    ];

    if ($existing) {
        $sets = [];
        foreach ($data as $key => $value) {
            $sets[] = $key . " = '" . esc($conn, $value) . "'";
        }
        $sql = "UPDATE questions SET " . implode(', ', $sets) . " WHERE id = '" . (int)$existing['id'] . "'";
        Database::queryCompatible($conn, $sql);
        return (int)$existing['id'];
    }

    $columns = implode(', ', array_keys($data));
    $values = [];
    foreach ($data as $value) {
        $values[] = "'" . esc($conn, $value) . "'";
    }
    $sql = "INSERT INTO questions ({$columns}) VALUES (" . implode(', ', $values) . ")";
    Database::queryCompatible($conn, $sql);
    return (int)$conn->insert_id;
}

function replaceAnswers($conn, $questionId, $answers) {
    Database::queryCompatible($conn, "DELETE FROM answers WHERE question_id = '" . (int)$questionId . "'");
    foreach ($answers as $answer) {
        $data = [
            'question_id' => (int)$questionId,
            'content' => $answer['content'],
            'is_correct' => (int)$answer['is_correct'],
        ];
        $columns = implode(', ', array_keys($data));
        $values = [];
        foreach ($data as $value) {
            $values[] = "'" . esc($conn, $value) . "'";
        }
        $sql = "INSERT INTO answers ({$columns}) VALUES (" . implode(', ', $values) . ")";
        Database::queryCompatible($conn, $sql);
    }
}

$teacherId = findTeacherId($conn);
$schemaResult = Database::queryCompatible($conn, "SHOW COLUMNS FROM courses LIKE 'promo_video_url'");
if (!$schemaResult || $schemaResult->num_rows === 0) {
    if (!Database::queryCompatible($conn, "ALTER TABLE courses ADD COLUMN promo_video_url VARCHAR(500) NULL AFTER thumbnail_url")) {
        exit('Cannot add courses.promo_video_url: ' . htmlspecialchars($conn->error));
    }
}

$courses = [
    [
        'title' => 'TOEIC Intensive',
        'description' => 'Lộ trình luyện TOEIC tập trung vào từ vựng học thuật, mẹo đọc nhanh, và chiến thuật làm bài theo thời gian thực.',
        'price' => 499000,
        'level' => 'All levels',
        'thumbnail_url' => 'public/images/toeic.jfif',
        'lessons' => [
            ['title' => 'Course Orientation & TOEIC Roadmap', 'duration' => '12 phút', 'type' => 'Video + Guide', 'progress' => 10, 'topics' => ['Mục tiêu khóa học', 'Cách học hiệu quả', 'Công cụ theo dõi tiến độ'], 'notes' => 'Xem lộ trình trước để học có kế hoạch rõ ràng.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Reading Part 5 Fast Grammar', 'duration' => '18 phút', 'type' => 'Practice', 'progress' => 35, 'topics' => ['Từ loại', 'Dấu hiệu ngữ pháp', 'Mẹo loại đáp án sai'], 'notes' => 'Đọc câu hỏi trước rồi tìm dấu hiệu ngữ pháp.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Listening Short Conversations', 'duration' => '20 phút', 'type' => 'Audio + Quiz', 'progress' => 60, 'topics' => ['Nghe keyword', 'Bắt ý chính', 'Bẫy đáp án nghe gần giống'], 'notes' => 'Nghe 2 lần: lần 1 hiểu ý, lần 2 kiểm tra chi tiết.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Mini Mock Test & Review', 'duration' => '25 phút', 'type' => 'Mock Test', 'progress' => 85, 'topics' => ['Canh thời gian', 'Rà soát lỗi', 'Tổng kết chiến thuật'], 'notes' => 'Làm bài mô phỏng như thi thật để quen nhịp.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
        ],
        'test' => [
            'title' => 'TOEIC Intensive - Final Check',
            'duration_minutes' => 15,
            'questions' => [
                ['content' => 'What is the main goal of the TOEIC Intensive course?', 'answers' => ['Improve your TOEIC score quickly', 'Study advanced pronunciation', 'Write long essays', 'Learn vocabulary only'], 'correct' => 0],
                ['content' => 'What is the best strategy for TOEIC Part 5?', 'answers' => ['Analyze grammar clues in the sentence', 'Choose the longest answer', 'Skip easy questions', 'Listen to the recording repeatedly'], 'correct' => 0],
                ['content' => 'What should you focus on to improve listening skills?', 'answers' => ['Keywords and the main idea', 'The number of words in a sentence', 'The color of the test', 'The first letter of each answer'], 'correct' => 0],
                ['content' => 'How does a final mock test help students?', 'answers' => ['Practice the pace of a real test', 'Erase previous knowledge', 'Replace all review', 'Provide entertainment only'], 'correct' => 0],
                ['content' => 'How should you manage time during a TOEIC mock test?', 'answers' => ['Follow a clear time plan', 'Spend all time on one question', 'Skip every difficult section', 'Read the answers first'], 'correct' => 0],
                ['content' => 'Which skill is tested in TOEIC Listening?', 'answers' => ['Understanding spoken English', 'Writing a formal essay', 'Drawing charts', 'Programming'], 'correct' => 0],
            ],
        ],
    ],
    [
        'title' => 'IELTS Mastery',
        'description' => 'Khoá học IELTS theo band, tập trung Reading, Listening, Writing và Speaking với chiến lược làm bài rõ ràng.',
        'price' => 899000,
        'level' => 'Upper-Intermediate',
        'thumbnail_url' => 'public/images/ielts.jfif',
        'lessons' => [
            ['title' => 'Band Target & Study Plan', 'duration' => '14 phút', 'type' => 'Video + Guide', 'progress' => 10, 'topics' => ['Band mục tiêu', 'Lịch học', 'Cách ôn hiệu quả'], 'notes' => 'Lên band mục tiêu trước khi học để bám kế hoạch.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Reading Strategies for Skimming', 'duration' => '18 phút', 'type' => 'Practice', 'progress' => 30, 'topics' => ['Skimming', 'Scanning', 'Matching headings'], 'notes' => 'Đọc câu hỏi trước rồi quét thông tin cần tìm.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Writing Task 1 Templates', 'duration' => '22 phút', 'type' => 'Practice', 'progress' => 58, 'topics' => ['Overview', 'So sánh số liệu', 'Từ nối học thuật'], 'notes' => 'Học template nhưng phải linh hoạt theo biểu đồ.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Speaking Mock Interview', 'duration' => '20 phút', 'type' => 'Speaking', 'progress' => 82, 'topics' => ['Trả lời mạch lạc', 'Tăng độ tự tin', 'Phát triển ý'], 'notes' => 'Trả lời đủ ý và mở rộng câu trả lời.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
        ],
        'test' => [
            'title' => 'IELTS Mastery - Final Check',
            'duration_minutes' => 20,
            'questions' => [
                ['content' => 'Which level is IELTS Mastery most suitable for?', 'answers' => ['Beginner', 'Upper-Intermediate', 'Native speaker', 'A1'], 'correct' => 1],
                ['content' => 'Which techniques are important in IELTS Reading?', 'answers' => ['Skimming and scanning', 'Translating every word', 'Memorizing answers', 'Ignoring the questions'], 'correct' => 0],
                ['content' => 'What should be clear in IELTS Writing Task 1?', 'answers' => ['The overview and key comparisons', 'Personal feelings only', 'A long fictional story', 'No structure'], 'correct' => 0],
                ['content' => 'What is the goal of a speaking mock interview?', 'answers' => ['Build confidence and develop ideas', 'Learn vocabulary only', 'Listen without understanding', 'Avoid practice'], 'correct' => 0],
                ['content' => 'How many skills are assessed in IELTS?', 'answers' => ['Four', 'One', 'Two', 'Ten'], 'correct' => 0],
                ['content' => 'Which strategy helps with an IELTS Listening test?', 'answers' => ['Predict the answer while reading the question', 'Ignore every instruction', 'Write the longest answer', 'Translate each word'], 'correct' => 0],
            ],
        ],
    ],
    [
        'title' => 'B1 Communicative',
        'description' => 'Xây nền tảng B1 với ngữ pháp, từ vựng giao tiếp và các tình huống nói cơ bản hằng ngày.',
        'price' => 299000,
        'level' => 'B1',
        'thumbnail_url' => 'public/images/b1.jfif',
        'lessons' => [
            ['title' => 'B1 Core Vocabulary', 'duration' => '12 phút', 'type' => 'Vocabulary', 'progress' => 12, 'topics' => ['Chủ đề hằng ngày', 'Từ vựng thông dụng', 'Phát âm từ mới'], 'notes' => 'Mỗi ngày học 10 từ mới theo ngữ cảnh.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Basic Grammar Refresh', 'duration' => '16 phút', 'type' => 'Grammar', 'progress' => 34, 'topics' => ['Thì cơ bản', 'Câu hỏi', 'Trật tự từ'], 'notes' => 'Ôn chắc ngữ pháp nền trước khi luyện nói.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Daily Communication Patterns', 'duration' => '18 phút', 'type' => 'Speaking', 'progress' => 60, 'topics' => ['Chào hỏi', 'Hỏi đường', 'Đặt lịch hẹn'], 'notes' => 'Luyện theo mẫu câu ngắn và tự nhiên.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'B1 Review Test', 'duration' => '20 phút', 'type' => 'Review', 'progress' => 88, 'topics' => ['Tổng ôn', 'Kiểm tra nhanh', 'Củng cố phát âm'], 'notes' => 'Làm bài tổng kết để biết điểm mạnh và điểm yếu.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
        ],
        'test' => [
            'title' => 'B1 Communicative - Final Check',
            'duration_minutes' => 15,
            'questions' => [
                ['content' => 'What does the B1 Communicative course help learners achieve?', 'answers' => ['A strong B1 foundation', 'IELTS Band 9', 'Pronunciation only', 'Phonetics only'], 'correct' => 0],
                ['content' => 'Which topic is important at B1 level?', 'answers' => ['Greetings and everyday communication', 'Academic essay writing', 'Data analysis', 'Translating legal documents'], 'correct' => 0],
                ['content' => 'What is an effective way to learn vocabulary?', 'answers' => ['Learn words in context', 'Copy words only', 'Ignore examples', 'Study random words'], 'correct' => 0],
                ['content' => 'What is the purpose of a review lesson?', 'answers' => ['Summarize and quickly check progress', 'Make the course longer', 'Avoid learning', 'Watch videos only'], 'correct' => 0],
                ['content' => 'Which verb completes the sentence: “She ___ to work every day”?', 'answers' => ['goes', 'go', 'going', 'gone'], 'correct' => 0],
                ['content' => 'Which word is the opposite of “easy”?', 'answers' => ['Difficult', 'Simple', 'Short', 'Quick'], 'correct' => 0],
            ],
        ],
    ],
    [
        'title' => 'B2 Fluency',
        'description' => 'Nâng độ trôi chảy với idioms, phrasal verbs, phản xạ nói và bài tập mở rộng ý tưởng.',
        'price' => 399000,
        'level' => 'B2',
        'thumbnail_url' => 'public/images/b2.jfif',
        'lessons' => [
            ['title' => 'Advanced Vocabulary Expansion', 'duration' => '14 phút', 'type' => 'Vocabulary', 'progress' => 15, 'topics' => ['Idioms', 'Phrasal verbs', 'Collocations'], 'notes' => 'Học từ đi kèm ví dụ để nhớ lâu.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Fluency Speaking Drills', 'duration' => '18 phút', 'type' => 'Speaking', 'progress' => 36, 'topics' => ['Phản xạ', 'Nói liền mạch', 'Từ nối'], 'notes' => 'Nói theo ý tưởng, không dừng quá lâu.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Reading for Meaning', 'duration' => '20 phút', 'type' => 'Reading', 'progress' => 58, 'topics' => ['Ý chính', 'Quan hệ giữa câu', 'Từ khóa ẩn'], 'notes' => 'Tập trung nghĩa tổng thể hơn là từng từ.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'B2 Final Review', 'duration' => '22 phút', 'type' => 'Review', 'progress' => 84, 'topics' => ['Ôn trọng tâm', 'Rà lỗi', 'Tự đánh giá'], 'notes' => 'Ôn lại các phần còn yếu trước khi chuyển cấp.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
        ],
        'test' => [
            'title' => 'B2 Fluency - Final Check',
            'duration_minutes' => 15,
            'questions' => [
                ['content' => 'What does B2 Fluency focus on?', 'answers' => ['Response speed and fluency', 'A1 grammar only', 'Translation only', 'Dictation only'], 'correct' => 0],
                ['content' => 'How do idioms and phrasal verbs help learners?', 'answers' => ['They make speech sound more natural', 'They remove meaning', 'They reduce vocabulary', 'They are not useful'], 'correct' => 0],
                ['content' => 'What should you prioritize in B2 speaking practice?', 'answers' => ['Continuous speech and linking words', 'Stopping after every word', 'Memorizing scripts', 'Ignoring pronunciation'], 'correct' => 0],
                ['content' => 'How does a final review help learners?', 'answers' => ['Identify areas that need more practice', 'Erase all knowledge', 'Reduce confidence', 'Skip review'], 'correct' => 0],
                ['content' => 'Which phrase can make your ideas more coherent?', 'answers' => ['However, on the other hand', 'One, two, three', 'No answer', 'The end'], 'correct' => 0],
                ['content' => 'Which is a useful way to expand vocabulary?', 'answers' => ['Study collocations and examples', 'Learn words without context', 'Use only short definitions', 'Avoid practice'], 'correct' => 0],
            ],
        ],
    ],
    [
        'title' => 'Reading Skills',
        'description' => 'Rèn kỹ năng đọc hiểu, tìm ý chính, quét thông tin và xử lý câu hỏi theo thời gian.',
        'price' => 199000,
        'level' => 'Skill Practice',
        'thumbnail_url' => 'public/images/reading.jpg',
        'lessons' => [
            ['title' => 'Skimming for Main Idea', 'duration' => '10 phút', 'type' => 'Reading', 'progress' => 18, 'topics' => ['Đọc lướt', 'Tìm ý chính', 'Tiêu đề đoạn văn'], 'notes' => 'Đọc tiêu đề và câu mở đầu trước.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Scanning for Details', 'duration' => '15 phút', 'type' => 'Reading', 'progress' => 42, 'topics' => ['Quét số liệu', 'Tìm tên riêng', 'Từ khóa'], 'notes' => 'Xác định từ khóa trước khi quét bài đọc.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'True/False/Not Given Practice', 'duration' => '18 phút', 'type' => 'Practice', 'progress' => 68, 'topics' => ['Đối chiếu thông tin', 'Bẫy suy luận', 'Không được thêm ý ngoài bài'], 'notes' => 'Chỉ chọn theo thông tin có thật trong bài.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Timed Reading Review', 'duration' => '20 phút', 'type' => 'Review', 'progress' => 90, 'topics' => ['Quản lý thời gian', 'Rà lỗi', 'Tóm tắt chiến thuật'], 'notes' => 'Làm bài dưới áp lực thời gian để tăng tốc độ.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
        ],
        'test' => [
            'title' => 'Reading Skills - Final Check',
            'duration_minutes' => 12,
            'questions' => [
                ['content' => 'What is the purpose of skimming?', 'answers' => ['Find the main idea quickly', 'Translate every word', 'Memorize the passage', 'Listen to audio'], 'correct' => 0],
                ['content' => 'What is the purpose of scanning?', 'answers' => ['Find specific information', 'Find the author’s feelings', 'Read every word slowly', 'Rewrite the passage'], 'correct' => 0],
                ['content' => 'What does a True/False/Not Given question require?', 'answers' => ['Use information from the passage only', 'Make extra guesses', 'Add personal opinions', 'Skip difficult paragraphs'], 'correct' => 0],
                ['content' => 'How does timed reading practice help?', 'answers' => ['Improve speed and time management', 'Make reading slower', 'Reduce concentration', 'Replace review'], 'correct' => 0],
                ['content' => 'What should you read first before scanning for details?', 'answers' => ['The question and keywords', 'The final page only', 'The copyright page', 'An unrelated article'], 'correct' => 0],
                ['content' => 'Why should you avoid rereading the whole passage repeatedly?', 'answers' => ['It wastes reading time', 'It improves every answer', 'It is required for every question', 'It prevents mistakes'], 'correct' => 0],
            ],
        ],
    ],
    [
        'title' => 'Listening Skills',
        'description' => 'Luyện nghe chủ động, bắt keyword, nhận diện số liệu và hiểu ý chính trong nhiều ngữ cảnh.',
        'price' => 199000,
        'level' => 'Skill Practice',
        'thumbnail_url' => 'public/images/listening.jpg',
        'lessons' => [
            ['title' => 'Keyword Recognition', 'duration' => '12 phút', 'type' => 'Listening', 'progress' => 15, 'topics' => ['Keyword', 'Âm nối', 'Tốc độ nghe'], 'notes' => 'Đừng cố nghe từng từ, hãy nghe ý chính.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Numbers and Dates', 'duration' => '14 phút', 'type' => 'Listening', 'progress' => 34, 'topics' => ['Số đếm', 'Ngày tháng', 'Giờ giấc'], 'notes' => 'Ghi chú nhanh các con số bạn nghe được.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Short Conversations', 'duration' => '16 phút', 'type' => 'Practice', 'progress' => 60, 'topics' => ['Hội thoại ngắn', 'Vai trò người nói', 'Suy luận từ ngữ cảnh'], 'notes' => 'Xác định ai đang nói và mục đích cuộc trò chuyện.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Listening Review Test', 'duration' => '20 phút', 'type' => 'Review', 'progress' => 88, 'topics' => ['Tổng kết', 'Rà lỗi', 'Tăng độ chính xác'], 'notes' => 'Nghe lại phần sai để cải thiện phản xạ.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
        ],
        'test' => [
            'title' => 'Listening Skills - Final Check',
            'duration_minutes' => 12,
            'questions' => [
                ['content' => 'What does Listening Skills practice improve?', 'answers' => ['Recognizing keywords and the main idea', 'Reading comprehension only', 'Writing only', 'Grammar only'], 'correct' => 0],
                ['content' => 'What should you do when you hear numbers?', 'answers' => ['Take quick notes', 'Ignore them', 'Read the test again', 'Make a random guess'], 'correct' => 0],
                ['content' => 'What should you identify in a short conversation?', 'answers' => ['The speakers’ roles and purpose', 'The speakers’ clothing', 'The grammar of every sentence', 'Nothing'], 'correct' => 0],
                ['content' => 'How does listening to incorrect answers again help?', 'answers' => ['Improve accuracy and listening response', 'Lower the score', 'Reduce motivation', 'Provide no benefit'], 'correct' => 0],
                ['content' => 'What is the main idea of a listening passage?', 'answers' => ['The central topic or message', 'Every pronunciation detail', 'The first word only', 'The name of the narrator'], 'correct' => 0],
                ['content' => 'What can improve listening accuracy?', 'answers' => ['Practicing regularly with different accents', 'Listening to only one recording', 'Ignoring unknown words', 'Guessing without listening'], 'correct' => 0],
            ],
        ],
    ],
    [
        'title' => 'Writing Skills',
        'description' => 'Phát triển cách viết rõ ràng, đúng ngữ pháp và có cấu trúc từ câu đơn đến đoạn văn.',
        'price' => 199000,
        'level' => 'Skill Practice',
        'thumbnail_url' => 'public/images/writing.jpg',
        'lessons' => [
            ['title' => 'Sentence Building Basics', 'duration' => '12 phút', 'type' => 'Writing', 'progress' => 14, 'topics' => ['Câu đơn', 'Chủ-vị', 'Trật tự từ'], 'notes' => 'Viết câu ngắn, đúng trước rồi mới mở rộng.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Paragraph Structure', 'duration' => '16 phút', 'type' => 'Writing', 'progress' => 36, 'topics' => ['Topic sentence', 'Supporting ideas', 'Conclusion'], 'notes' => 'Mỗi đoạn nên có ý chính rõ ràng.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Grammar Correction Practice', 'duration' => '18 phút', 'type' => 'Practice', 'progress' => 62, 'topics' => ['Thì', 'Mạo từ', 'Sự hòa hợp chủ-vị'], 'notes' => 'Sửa lỗi lặp lại sẽ giúp tiến bộ nhanh.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Writing Review Test', 'duration' => '20 phút', 'type' => 'Review', 'progress' => 90, 'topics' => ['Tự chỉnh lỗi', 'Rà cấu trúc', 'Cải thiện mạch văn'], 'notes' => 'Đọc lại bài và đánh dấu lỗi ngữ pháp.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
        ],
        'test' => [
            'title' => 'Writing Skills - Final Check',
            'duration_minutes' => 12,
            'questions' => [
                ['content' => 'What is most important in the early stage of writing?', 'answers' => ['Use correct sentence structure', 'Write as much as possible', 'Skip checking', 'Use the most difficult words'], 'correct' => 0],
                ['content' => 'What should a good paragraph contain?', 'answers' => ['A topic sentence and supporting ideas', 'Only one sentence', 'Many exclamation marks', 'No connections'], 'correct' => 0],
                ['content' => 'How does correcting grammar mistakes help?', 'answers' => ['Improve accuracy', 'Make writing longer', 'Lower the score', 'Provide no benefit'], 'correct' => 0],
                ['content' => 'What is the purpose of a review test?', 'answers' => ['Improve coherence and remaining mistakes', 'Rewrite everything from the beginning', 'Do no work', 'Review vocabulary only'], 'correct' => 0],
                ['content' => 'Which item best connects two related ideas?', 'answers' => ['A linking word such as “however” or “therefore”', 'A spelling mistake', 'A random image', 'An unfinished sentence'], 'correct' => 0],
                ['content' => 'Why should you proofread a paragraph?', 'answers' => ['To find grammar and spelling mistakes', 'To remove every idea', 'To make it impossible to read', 'To add irrelevant details'], 'correct' => 0],
            ],
        ],
    ],
    [
        'title' => 'Speaking Skills',
        'description' => 'Luyện phản xạ nói, phát âm và tự tin giao tiếp theo chủ đề thực tế.',
        'price' => 199000,
        'level' => 'Skill Practice',
        'thumbnail_url' => 'public/images/speak.jpg',
        'lessons' => [
            ['title' => 'Pronunciation Fundamentals', 'duration' => '12 phút', 'type' => 'Speaking', 'progress' => 16, 'topics' => ['Âm cuối', 'Trọng âm', 'Ngắt câu'], 'notes' => 'Nói chậm rõ trước, sau đó tăng tốc dần.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Daily Topics Response', 'duration' => '15 phút', 'type' => 'Speaking', 'progress' => 38, 'topics' => ['Gia đình', 'Công việc', 'Sở thích'], 'notes' => 'Trả lời đủ ý rồi mở rộng thêm một câu.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Role-play Situations', 'duration' => '18 phút', 'type' => 'Practice', 'progress' => 63, 'topics' => ['Mua sắm', 'Hỏi đường', 'Đặt lịch'], 'notes' => 'Luyện tình huống đời thực để phản xạ tốt hơn.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
            ['title' => 'Speaking Review Test', 'duration' => '20 phút', 'type' => 'Review', 'progress' => 90, 'topics' => ['Tự ghi âm', 'Tự nghe lại', 'Chỉnh phát âm'], 'notes' => 'Tự nghe lại câu trả lời để sửa điểm yếu.', 'video_url' => 'https://www.youtube.com/watch?v=juKd26qkNAw'],
        ],
        'test' => [
            'title' => 'Speaking Skills - Final Check',
            'duration_minutes' => 12,
            'questions' => [
                ['content' => 'What does Speaking Skills focus on?', 'answers' => ['Response and pronunciation', 'Essay writing', 'Calculating', 'Translating documents'], 'correct' => 0],
                ['content' => 'What should you do when answering a speaking question?', 'answers' => ['Answer fully and extend your response', 'Say only one word', 'Listen and remain silent', 'Memorize a script'], 'correct' => 0],
                ['content' => 'How does role-play help?', 'answers' => ['Practice real-life situations', 'Reduce vocabulary', 'Avoid communication', 'Read books only'], 'correct' => 0],
                ['content' => 'How does listening to your recorded speech help?', 'answers' => ['Improve pronunciation and speaking rhythm', 'Provide no benefit', 'Reduce confidence', 'Serve as a score only'], 'correct' => 0],
                ['content' => 'Which habit can improve speaking fluency?', 'answers' => ['Practice speaking regularly', 'Speak only once per month', 'Avoid difficult topics forever', 'Memorize every sentence word by word'], 'correct' => 0],
                ['content' => 'What should you do with unfamiliar pronunciation patterns?', 'answers' => ['Listen and practice them repeatedly', 'Ignore all feedback', 'Speak as quickly as possible', 'Avoid speaking English'], 'correct' => 0],
            ],
        ],
    ],
];

echo "<h2>Seeding learning data</h2>";
$courseVideoUrls = [];
foreach ($courses as $course) {
    $courseVideoUrls[$course['title']] = findCourseVideoUrl($course['title']);
}
$summary = [
    'courses' => 0,
    'lessons' => 0,
    'tests' => 0,
    'questions' => 0,
    'answers' => 0,
];

$courseIdByTitle = [];
foreach ($courses as $course) {
    $courseForSeed = $course;
    $courseForSeed['promo_video_url'] = $courseVideoUrls[$course['title']] ?? '';
    $courseId = upsertCourse($conn, $courseForSeed, $teacherId);
    $courseIdByTitle[$course['title']] = $courseId;
    $summary['courses']++;
    echo '<p>Course ready: ' . htmlspecialchars($course['title']) . ' (ID ' . (int)$courseId . ')</p>';

    foreach ($course['lessons'] as $index => $lesson) {
        $lessonId = upsertLesson($conn, $courseId, [
            'title' => $lesson['title'],
            'description' => $lesson['notes'],
            'duration' => $lesson['duration'],
            'type' => $lesson['type'],
            'progress' => $lesson['progress'],
            'topics' => $lesson['topics'],
            'notes' => $lesson['notes'],
            'video_url' => $courseVideoUrls[$course['title']] ?? '',
            'order_index' => $index + 1,
        ]);
        $summary['lessons']++;
        echo '<p style="margin-left:20px">Lesson ready: ' . htmlspecialchars($lesson['title']) . ' (ID ' . (int)$lessonId . ')</p>';
    }

    $firstLesson = fetchOne($conn, "SELECT id FROM lessons WHERE course_id = '" . (int)$courseId . "' ORDER BY order_index ASC, id ASC LIMIT 1");
    $lessonId = $firstLesson ? (int)$firstLesson['id'] : null;
    $testId = upsertTest($conn, $courseId, $lessonId, $course['test']);
    $summary['tests']++;
    echo '<p style="margin-left:20px">Test ready: ' . htmlspecialchars($course['test']['title']) . ' (ID ' . (int)$testId . ')</p>';

    Database::queryCompatible($conn, "DELETE FROM answers WHERE question_id IN (SELECT id FROM questions WHERE test_id = '" . (int)$testId . "')");
    Database::queryCompatible($conn, "DELETE FROM questions WHERE test_id = '" . (int)$testId . "'");

    foreach ($course['test']['questions'] as $order => $question) {
        $questionId = upsertQuestion($conn, $testId, [
            'content' => $question['content'],
            'order_index' => $order + 1,
        ]);
        $summary['questions']++;

        $answers = [];
        foreach ($question['answers'] as $idx => $answerText) {
            $answers[] = [
                'content' => $answerText,
                'is_correct' => $idx === (int)$question['correct'] ? 1 : 0,
            ];
        }
        replaceAnswers($conn, $questionId, $answers);
        $summary['answers'] += count($answers);
        echo '<p style="margin-left:40px">Question ready: ' . htmlspecialchars($question['content']) . '</p>';
    }
}

$foundationQuizQuestions = [
    1 => [
        ['content' => 'What is the correct form: “She ___ to school every day”?', 'answers' => ['goes', 'go', 'went', 'going'], 'correct' => 0],
        ['content' => 'What is the correct form: “They ___ English now”?', 'answers' => ['study', 'studies', 'are studying', 'studied'], 'correct' => 2],
        ['content' => 'Choose the best synonym for “beautiful”.', 'answers' => ['Pretty', 'Ugly', 'Small', 'Bad'], 'correct' => 0],
        ['content' => 'Complete the sentence: “I am interested ___ learning English.”', 'answers' => ['in', 'on', 'at', 'for'], 'correct' => 0],
        ['content' => 'Which sentence is correct?', 'answers' => ['She does not like coffee.', 'She don’t like coffee.', 'She not like coffee.', 'She doesn’t likes coffee.'], 'correct' => 0],
        ['content' => 'Which word completes: “My brother is ___ than me”?', 'answers' => ['taller', 'tall', 'tallest', 'more tall'], 'correct' => 0],
    ],
    2 => [
        ['content' => 'How many skills are assessed in IELTS?', 'answers' => ['Four', 'One', 'Two', 'Ten'], 'correct' => 0],
        ['content' => 'Which two techniques are commonly used in IELTS Reading?', 'answers' => ['Skimming and scanning', 'Drawing and painting', 'Singing and dancing', 'Typing and coding'], 'correct' => 0],
        ['content' => 'What does skimming help you find?', 'answers' => ['The main idea', 'Every spelling mistake', 'A random answer', 'The last sentence only'], 'correct' => 0],
        ['content' => 'Which section of IELTS involves speaking with an examiner?', 'answers' => ['Speaking', 'Listening', 'Reading', 'Writing'], 'correct' => 0],
        ['content' => 'What should you do first in a Writing Task 1 question?', 'answers' => ['Analyze the information and overview', 'Write the conclusion only', 'Ignore the chart', 'Add personal opinions'], 'correct' => 0],
        ['content' => 'What is a useful IELTS Speaking strategy?', 'answers' => ['Answer clearly and develop your ideas', 'Say only one word', 'Memorize unrelated text', 'Speak in a different language'], 'correct' => 0],
    ],
    3 => [
        ['content' => 'Which sentence uses the present continuous correctly?', 'answers' => ['They are studying English.', 'They is study English.', 'They studies English now.', 'They be studying now.'], 'correct' => 0],
        ['content' => 'Choose the correct past form: “Yesterday, I ___ home early.”', 'answers' => ['went', 'go', 'gone', 'going'], 'correct' => 0],
        ['content' => 'Complete the question: “___ you live near here?”', 'answers' => ['Do', 'Does', 'Did', 'Are'], 'correct' => 0],
        ['content' => 'Which word means the same as “happy”?', 'answers' => ['Joyful', 'Sad', 'Angry', 'Tired'], 'correct' => 0],
        ['content' => 'Choose the correct plural form of “child”.', 'answers' => ['Children', 'Childs', 'Childes', 'Childern'], 'correct' => 0],
        ['content' => 'Which phrase is useful for asking for directions?', 'answers' => ['How can I get to…?', 'I would like to cook.', 'Where is the weather?', 'It is difficult.'], 'correct' => 0],
    ],
    4 => [
        ['content' => 'What does “fluent” mean?', 'answers' => ['Able to speak smoothly', 'Unable to read', 'Very quiet', 'Always silent'], 'correct' => 0],
        ['content' => 'Which phrase is a linking word?', 'answers' => ['However', 'Breakfast', 'Yellow', 'Tomorrow'], 'correct' => 0],
        ['content' => 'Choose the correct idiom for overcoming a problem.', 'answers' => ['Solve it', 'Ignore it forever', 'Make it worse', 'Close the book'], 'correct' => 0],
        ['content' => 'What is a collocation?', 'answers' => ['A natural combination of words', 'An incorrect spelling', 'A type of picture', 'A telephone number'], 'correct' => 0],
        ['content' => 'Which response gives a clear opinion?', 'answers' => ['I think this idea is effective.', 'Maybe.', 'Yes.', 'No.'], 'correct' => 0],
        ['content' => 'What helps improve speaking fluency?', 'answers' => ['Regular speaking practice', 'Avoiding conversation', 'Memorizing unrelated lists', 'Reading only silently'], 'correct' => 0],
    ],
    5 => [
        ['content' => 'What is skimming used for?', 'answers' => ['Finding the main idea quickly', 'Finding every name', 'Checking every comma', 'Listening to audio'], 'correct' => 0],
        ['content' => 'What is scanning used for?', 'answers' => ['Finding specific information', 'Finding every meaning', 'Reading the whole text slowly', 'Writing a summary'], 'correct' => 0],
        ['content' => 'What does “main idea” mean?', 'answers' => ['The central point of the passage', 'A minor example', 'The author’s signature', 'The final word'], 'correct' => 0],
        ['content' => 'Which strategy helps with True/False/Not Given questions?', 'answers' => ['Compare statements with the passage', 'Use personal opinion', 'Guess every answer', 'Ignore the question'], 'correct' => 0],
        ['content' => 'Why are keywords useful?', 'answers' => ['They help locate information', 'They hide the answer', 'They replace the passage', 'They make reading slower'], 'correct' => 0],
        ['content' => 'How can timed reading practice help?', 'answers' => ['Improve reading speed', 'Remove all details', 'Reduce vocabulary', 'Stop comprehension'], 'correct' => 0],
    ],
    6 => [
        ['content' => 'What should you listen for in a short conversation?', 'answers' => ['The purpose and key information', 'Every spelling error', 'The page number', 'The printed title'], 'correct' => 0],
        ['content' => 'What are keywords in listening?', 'answers' => ['Important words that carry meaning', 'Unrelated sounds', 'Every pause', 'The last letter only'], 'correct' => 0],
        ['content' => 'What can background noise make difficult?', 'answers' => ['Hearing the speaker clearly', 'Seeing the screen', 'Opening the test', 'Writing an essay'], 'correct' => 0],
        ['content' => 'What does “Please repeat that” mean?', 'answers' => ['The speaker wants to hear it again', 'The speaker is leaving', 'The speaker understands clearly', 'The speaker wants a new topic'], 'correct' => 0],
        ['content' => 'What should you do with numbers and dates?', 'answers' => ['Write them down quickly', 'Ignore them', 'Translate each letter', 'Guess their meaning'], 'correct' => 0],
        ['content' => 'How can listening practice improve accuracy?', 'answers' => ['Repeat recordings and identify mistakes', 'Listen once and never review', 'Avoid listening to accents', 'Turn the volume down'], 'correct' => 0],
    ],
    7 => [
        ['content' => 'What is usually included in a paragraph?', 'answers' => ['A topic sentence and supporting ideas', 'Only a heading', 'A list of random words', 'No complete sentences'], 'correct' => 0],
        ['content' => 'What is the role of a topic sentence?', 'answers' => ['Introduce the main idea of the paragraph', 'End every essay', 'List references', 'Ask a question only'], 'correct' => 0],
        ['content' => 'Which word connects an example to a point?', 'answers' => ['For example', 'However', 'Suddenly', 'Finally'], 'correct' => 0],
        ['content' => 'Why should you proofread your writing?', 'answers' => ['To find grammar and spelling mistakes', 'To remove every idea', 'To make the text longer', 'To change the topic'], 'correct' => 0],
        ['content' => 'What makes a sentence clear?', 'answers' => ['Correct structure and one clear idea', 'Many difficult words', 'Unrelated phrases', 'No punctuation'], 'correct' => 0],
        ['content' => 'What helps improve paragraph coherence?', 'answers' => ['Using linking words and logical order', 'Adding random ideas', 'Repeating every sentence', 'Removing the topic sentence'], 'correct' => 0],
    ],
    8 => [
        ['content' => 'What is a good way to improve pronunciation?', 'answers' => ['Listen and repeat words regularly', 'Read only silently', 'Avoid difficult sounds', 'Speak as fast as possible'], 'correct' => 0],
        ['content' => 'Why is a role-play useful?', 'answers' => ['It practices real-life communication', 'It replaces every lesson', 'It tests only grammar', 'It prevents speaking'], 'correct' => 0],
        ['content' => 'What should you do before answering a speaking question?', 'answers' => ['Organize a brief main idea', 'Stay completely silent', 'Write an entire essay', 'Leave the conversation'], 'correct' => 0],
        ['content' => 'How can recording yourself help?', 'answers' => ['It lets you review pronunciation and rhythm', 'It makes speaking impossible', 'It hides all mistakes', 'It removes fluency practice'], 'correct' => 0],
        ['content' => 'Which answer expands an idea clearly?', 'answers' => ['I enjoy reading because it helps me relax.', 'Yes.', 'No.', 'Reading.'], 'correct' => 0],
        ['content' => 'What is useful for speaking fluency?', 'answers' => ['Practicing common topics regularly', 'Avoiding every conversation', 'Memorizing unrelated scripts', 'Stopping after every word'], 'correct' => 0],
    ],
];

foreach ($foundationQuizQuestions as $testId => $questions) {
    Database::queryCompatible($conn, "DELETE FROM answers WHERE question_id IN (SELECT id FROM questions WHERE test_id = '" . (int)$testId . "')");
    Database::queryCompatible($conn, "DELETE FROM questions WHERE test_id = '" . (int)$testId . "'");

    foreach ($questions as $order => $question) {
        $questionId = upsertQuestion($conn, $testId, [
            'content' => $question['content'],
            'order_index' => $order + 1,
        ]);
        $answers = [];
        foreach ($question['answers'] as $idx => $answerText) {
            $answers[] = [
                'content' => $answerText,
                'is_correct' => $idx === (int)$question['correct'] ? 1 : 0,
            ];
        }
        replaceAnswers($conn, $questionId, $answers);
        $summary['questions']++;
        $summary['answers'] += count($answers);
    }
}

// Ensure all courses from the homepage catalog have real lessons as well.
$catalogCourses = [
    'TOEIC Intensive' => [
        ['title' => 'Course Orientation & TOEIC Roadmap', 'description' => 'Làm quen lộ trình và mục tiêu TOEIC.', 'duration' => '12 phút', 'type' => 'Guide', 'progress' => 10, 'topics' => ['Mục tiêu TOEIC', 'Lịch học', 'Theo dõi tiến độ'], 'notes' => 'Chia mục tiêu thành các buổi ngắn và luyện đều cả nghe lẫn đọc.'],
        ['title' => 'Reading Part 5 Grammar', 'description' => 'Ôn từ loại và dấu hiệu ngữ pháp thường gặp.', 'duration' => '18 phút', 'type' => 'Practice', 'progress' => 35, 'topics' => ['Từ loại', 'Thì', 'Hòa hợp chủ vị'], 'notes' => 'Đọc cả câu để tìm dấu hiệu ngữ pháp trước khi chọn đáp án.'],
        ['title' => 'Listening Short Conversations', 'description' => 'Luyện bắt ý chính trong hội thoại ngắn.', 'duration' => '20 phút', 'type' => 'Practice', 'progress' => 60, 'topics' => ['Từ khóa', 'Ý chính', 'Ngữ cảnh'], 'notes' => 'Đọc câu hỏi trước, ghi từ khóa và nghe ý tổng thể.'],
        ['title' => 'Mini Mock Test Review', 'description' => 'Tổng kết chiến thuật và rà lỗi làm bài.', 'duration' => '25 phút', 'type' => 'Review', 'progress' => 85, 'topics' => ['Canh thời gian', 'Rà lỗi', 'Chiến thuật'], 'notes' => 'Ghi lại nguyên nhân sai để tránh lặp lại ở lần sau.'],
    ],
    'IELTS Mastery' => [
        ['title' => 'IELTS Band Roadmap', 'description' => 'Xây lộ trình luyện tập theo band mục tiêu.', 'duration' => '14 phút', 'type' => 'Guide', 'progress' => 10, 'topics' => ['Band mục tiêu', 'Bốn kỹ năng', 'Lịch học'], 'notes' => 'Đặt mục tiêu cụ thể cho từng kỹ năng và theo dõi mỗi tuần.'],
        ['title' => 'IELTS Reading Strategies', 'description' => 'Thực hành skimming và scanning.', 'duration' => '18 phút', 'type' => 'Practice', 'progress' => 30, 'topics' => ['Skimming', 'Scanning', 'Matching headings'], 'notes' => 'Đọc câu hỏi trước rồi quét đoạn chứa thông tin liên quan.'],
        ['title' => 'IELTS Writing Task 1', 'description' => 'Viết overview và so sánh số liệu.', 'duration' => '22 phút', 'type' => 'Practice', 'progress' => 58, 'topics' => ['Overview', 'So sánh', 'Từ nối'], 'notes' => 'Nêu xu hướng chính trước khi chọn các số liệu nổi bật.'],
        ['title' => 'IELTS Speaking Mock', 'description' => 'Trả lời mạch lạc và phát triển ý.', 'duration' => '20 phút', 'type' => 'Speaking', 'progress' => 82, 'topics' => ['Trả lời đủ ý', 'Ví dụ', 'Phát triển câu trả lời'], 'notes' => 'Trả lời trực tiếp rồi mở rộng bằng lý do hoặc ví dụ.'],
    ],
    'B1 Communicative' => [
        ['title' => 'B1 Core Vocabulary', 'description' => 'Học từ vựng theo tình huống hàng ngày.', 'duration' => '12 phút', 'type' => 'Vocabulary', 'progress' => 12, 'topics' => ['Daily routines', 'Work', 'Travel'], 'notes' => 'Ghi từ mới cùng một câu ví dụ của riêng bạn.'],
        ['title' => 'B1 Grammar Essentials', 'description' => 'Ôn thì cơ bản và cấu trúc câu hỏi.', 'duration' => '16 phút', 'type' => 'Grammar', 'progress' => 34, 'topics' => ['Present perfect', 'Past simple', 'Questions'], 'notes' => 'Tự đặt câu khẳng định, phủ định và câu hỏi cho mỗi cấu trúc.'],
        ['title' => 'B1 Daily Communication', 'description' => 'Luyện hội thoại tình huống quen thuộc.', 'duration' => '18 phút', 'type' => 'Speaking', 'progress' => 60, 'topics' => ['Greetings', 'Directions', 'Appointments'], 'notes' => 'Luyện thành tiếng các mẫu câu rồi thay thông tin bằng tình huống thật.'],
        ['title' => 'B1 Review Practice', 'description' => 'Ôn từ vựng, ngữ pháp và giao tiếp.', 'duration' => '20 phút', 'type' => 'Review', 'progress' => 88, 'topics' => ['Tổng ôn', 'Tự kiểm tra', 'Phát âm'], 'notes' => 'Ôn lại phần còn yếu và ghi ra ba điểm cần luyện tiếp.'],
    ],
    'B2 Fluency' => [
        ['title' => 'B2 Vocabulary Expansion', 'description' => 'Mở rộng idioms, phrasal verbs và collocations.', 'duration' => '14 phút', 'type' => 'Vocabulary', 'progress' => 15, 'topics' => ['Idioms', 'Phrasal verbs', 'Collocations'], 'notes' => 'Học cụm từ kèm ngữ cảnh, không học từ rời.'],
        ['title' => 'B2 Fluency Speaking Drills', 'description' => 'Luyện nói liền mạch và dùng từ nối.', 'duration' => '18 phút', 'type' => 'Speaking', 'progress' => 36, 'topics' => ['Phản xạ', 'Từ nối', 'Ngắt nghỉ'], 'notes' => 'Nói theo ý chính trước, sau đó bổ sung lý do và ví dụ.'],
        ['title' => 'B2 Reading for Meaning', 'description' => 'Đọc ý chính và quan hệ giữa các câu.', 'duration' => '20 phút', 'type' => 'Reading', 'progress' => 58, 'topics' => ['Ý chính', 'Liên kết câu', 'Từ khóa'], 'notes' => 'Dùng từ nối để nhận ra quan hệ giữa các ý.'],
        ['title' => 'B2 Final Review', 'description' => 'Ôn trọng tâm và tự đánh giá tiến bộ.', 'duration' => '22 phút', 'type' => 'Review', 'progress' => 84, 'topics' => ['Ôn tập', 'Rà lỗi', 'Tự đánh giá'], 'notes' => 'Chọn hai điểm yếu và lập kế hoạch luyện tập tiếp theo.'],
    ],
];

foreach (['Reading Skills', 'Listening Skills', 'Writing Skills', 'Speaking Skills'] as $skillCourseTitle) {
    $courseId = $courseIdByTitle[$skillCourseTitle] ?? null;
    if (!$courseId) continue;
    $skill = strtolower(str_replace(' Skills', '', $skillCourseTitle));
    $skillLessonsByType = [
        'reading' => [
            ['Skimming for Main Idea', 'Tìm ý chính qua tiêu đề và câu chủ đề.', ['Main idea', 'Topic sentence', 'Paragraph structure'], 'Đọc tiêu đề và câu đầu mỗi đoạn trước khi đọc chi tiết.'],
            ['Scanning for Details', 'Tìm nhanh thông tin cụ thể trong bài.', ['Keywords', 'Names and dates', 'Synonyms'], 'Xác định dạng thông tin cần tìm rồi quét các từ khóa tương ứng.'],
            ['True False Not Given', 'Phân biệt thông tin đúng, sai và không được nhắc đến.', ['Evidence', 'Contradiction', 'Not stated'], 'Chỉ chọn theo bằng chứng có trong bài đọc.'],
            ['Timed Reading Review', 'Luyện đọc hiểu dưới giới hạn thời gian.', ['Timing', 'Question strategy', 'Review errors'], 'Theo dõi thời gian cho từng đoạn và xem lại câu sai.'],
        ],
        'listening' => [
            ['Listening Keyword Recognition', 'Nhận ra từ khóa và từ đồng nghĩa khi nghe.', ['Keywords', 'Word stress', 'Paraphrase'], 'Đọc câu hỏi trước và chú ý cách diễn đạt tương đương.'],
            ['Listening Numbers and Dates', 'Luyện nghe số, ngày tháng và giờ.', ['Numbers', 'Dates', 'Times'], 'Ghi nhanh con số và kiểm tra đơn vị đi kèm.'],
            ['Short Conversation Practice', 'Nghe hội thoại và xác định mục đích người nói.', ['Speakers', 'Context', 'Purpose'], 'Tập trung vào ai nói với ai và họ cần làm gì.'],
            ['Listening Review Test', 'Ôn nghe và phân tích câu trả lời sai.', ['Main idea', 'Distractors', 'Review'], 'Nghe lại đoạn chứa đáp án và ghi nguyên nhân chọn sai.'],
        ],
        'writing' => [
            ['Sentence Building Basics', 'Xây câu rõ chủ ngữ, động từ và bổ ngữ.', ['Subject and verb', 'Word order', 'Punctuation'], 'Viết câu đơn chính xác trước khi thêm mệnh đề phụ.'],
            ['Paragraph Structure', 'Sắp xếp câu chủ đề và ý hỗ trợ.', ['Topic sentence', 'Supporting ideas', 'Conclusion'], 'Mỗi đoạn nên phát triển một ý chính thống nhất.'],
            ['Grammar Correction Practice', 'Tự rà lỗi ngữ pháp phổ biến.', ['Tenses', 'Articles', 'Agreement'], 'Đọc lại từng câu và kiểm tra chủ ngữ, động từ, thì.'],
            ['Writing Review', 'Biên tập cấu trúc và độ mạch lạc.', ['Clarity', 'Transitions', 'Proofreading'], 'Rút gọn câu lặp ý và dùng từ nối đúng quan hệ.'],
        ],
        'speaking' => [
            ['Pronunciation Fundamentals', 'Luyện âm cuối, trọng âm và nhịp câu.', ['Final sounds', 'Word stress', 'Pausing'], 'Ghi âm câu ngắn và nghe lại âm cuối của mỗi từ.'],
            ['Daily Topics Response', 'Trả lời câu hỏi về đời sống hàng ngày.', ['Routine', 'Work', 'Interests'], 'Trả lời trực tiếp rồi thêm một lý do hoặc ví dụ.'],
            ['Role-play Situations', 'Thực hành hội thoại theo vai.', ['Shopping', 'Directions', 'Appointments'], 'Đổi vai sau mỗi lượt để luyện cả hỏi và đáp.'],
            ['Speaking Review Practice', 'Tự đánh giá độ rõ ràng và mạch lạc.', ['Recording', 'Fluency', 'Pronunciation'], 'Nghe lại bản ghi và chọn một điểm để cải thiện.'],
        ],
    ];
    $skillLessons = $skillLessonsByType[$skill];
    $catalogCourses[$skillCourseTitle] = [];
    foreach ($skillLessons as $lesson) {
        $catalogCourses[$skillCourseTitle][] = ['title' => $lesson[0], 'description' => $lesson[1], 'duration' => '15 phút', 'type' => ucfirst($skill), 'progress' => 0, 'topics' => $lesson[2], 'notes' => $lesson[3]];
    }
}

foreach ($catalogCourses as $courseTitle => $catalogLessons) {
    $courseId = $courseIdByTitle[$courseTitle] ?? null;
    if (!$courseId) continue;
    removePlaceholderLessons($conn, $courseId, array_column($catalogLessons, 'title'));
    foreach ($catalogLessons as $index => $lesson) {
        $lesson['video_url'] = $courseVideoUrls[$courseTitle] ?? findCourseVideoUrl($courseTitle);
        $lesson['order_index'] = $index + 1;
        $lessonId = upsertLesson($conn, $courseId, $lesson);
        $summary['lessons']++;
        echo '<p style="margin-left:20px">Catalog lesson ready: ' . htmlspecialchars($lesson['title']) . ' (ID ' . (int)$lessonId . ')</p>';
    }
}

echo '<hr>';
echo '<p>Done.</p>';
echo '<ul>';
echo '<li>Courses processed: ' . (int)$summary['courses'] . '</li>';
echo '<li>Lessons processed: ' . (int)$summary['lessons'] . '</li>';
echo '<li>Tests processed: ' . (int)$summary['tests'] . '</li>';
echo '<li>Questions processed: ' . (int)$summary['questions'] . '</li>';
echo '<li>Answers processed: ' . (int)$summary['answers'] . '</li>';
echo '</ul>';
echo '<p><a href="../?controller=course&action=home">Go to Home</a></p>';

