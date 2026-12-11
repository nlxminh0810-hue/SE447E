<?php

// Test/Quiz Controller

Auth::requireLogin();

require_once 'Model/TestModel.php';

function build_db_quiz_payload($db, $testId) {
    $testModel = new TestModel($db);
    $test = $testModel->getTestById($testId);
    if (!$test) {
        return [null, []];
    }

    $questionsRaw = $testModel->getQuestionsByTest($testId);
    $questions = [];
    foreach ($questionsRaw as $index => $questionRow) {
        $options = [];
        $correctAnswer = '';
        $letterIndex = 0;
        foreach (($questionRow['answers'] ?? []) as $answerRow) {
            $letter = chr(65 + $letterIndex);
            $options[$letter] = $answerRow['content'];
            if (!empty($answerRow['is_correct'])) {
                $correctAnswer = $letter;
            }
            $letterIndex++;
        }
        $questions[(int)$questionRow['id']] = [
            'id' => (int)$questionRow['id'],
            'question' => $questionRow['content'],
            'options' => $options,
            'correctAnswer' => $correctAnswer,
        ];
    }

    $quiz = [
        'id' => (int)$test['id'],
        'lesson_id' => (int)($test['lesson_id'] ?? 0),
        'title' => $test['title'],
        'description' => 'Quiz created from database content',
        'duration_minutes' => (int)($test['duration_minutes'] ?? 15),
        'duration' => ((int)($test['duration_minutes'] ?? 15)) . ' minutes',
        'totalQuestions' => count($questions),
        'passingScore' => 70,
    ];

    return [$quiz, $questions];
}

function build_db_test_list($db) {
    $testModel = new TestModel($db);
    $tests = $testModel->getAllTests();
    foreach ($tests as &$test) {
        $test['totalQuestions'] = count($testModel->getQuestionsByTest($test['id']));
        $test['duration'] = ((int)($test['duration_minutes'] ?? 0)) . ' minutes';
        $test['passingScore'] = 70;
    }
    return $tests;
}

$quizzes = [
    'lesson-1' => [
        'id' => 'lesson-1',
        'lesson_id' => 1,
        'title' => 'Welcome & Course Overview - Quiz',
        'description' => 'Test your knowledge of the learning path and how to use the platform',
        'duration' => '15 minutes',
        'totalQuestions' => 20,
        'passingScore' => 70,
    ],
    'lesson-2' => [
        'id' => 'lesson-2',
        'lesson_id' => 2,
        'title' => 'Vocabulary Starter Pack - Quiz',
        'description' => 'Test your knowledge of basic vocabulary',
        'duration' => '10 minutes',
        'totalQuestions' => 15,
        'passingScore' => 70,
    ],
];

$questions = [
    'lesson-1' => [
        1 => [
            'id' => 1,
            'question' => 'What kind of English learning platform is ENGLISHAI?',
            'options' => [
                'A' => 'A traditional platform with textbooks only',
                'B' => 'A modern platform that uses AI to support learning',
                'C' => 'Only a translation application',
                'D' => 'A simple English learning game'
            ],
            'correctAnswer' => 'B',
        ],
        2 => [
            'id' => 2,
            'question' => 'What is the main goal of the TOEIC Intensive course?',
            'options' => [
                'A' => 'Study the history of the English language',
                'B' => 'Improve the TOEIC score quickly',
                'C' => 'Learn to write English poetry',
                'D' => 'Understand Hollywood movie lines'
            ],
            'correctAnswer' => 'B',
        ],
        3 => [
            'id' => 3,
            'question' => 'How can you track your learning progress on ENGLISHAI?',
            'options' => [
                'A' => 'There is no tracking option',
                'B' => 'Ask a teacher',
                'C' => 'Use the Progress section on the dashboard',
                'D' => 'Contact customer support'
            ],
            'correctAnswer' => 'C',
        ],
        4 => [
            'id' => 4,
            'question' => 'How long does the TOEIC Intensive course take?',
            'options' => [
                'A' => '2 weeks',
                'B' => '5 weeks',
                'C' => '8 weeks',
                'D' => '12 weeks'
            ],
            'correctAnswer' => 'C',
        ],
        5 => [
            'id' => 5,
            'question' => 'What is the name of the first lesson?',
            'options' => [
                'A' => 'Vocabulary Starter Pack',
                'B' => 'Listening Drill',
                'C' => 'Welcome & Course Overview',
                'D' => 'Speaking Challenge'
            ],
            'correctAnswer' => 'C',
        ],
        6 => [
            'id' => 6,
            'question' => 'Which standalone skill can you study on ENGLISHAI?',
            'options' => [
                'A' => 'Mathematics',
                'B' => 'Reading Skills',
                'C' => 'Painting',
                'D' => 'Cooking'
            ],
            'correctAnswer' => 'B',
        ],
        7 => [
            'id' => 7,
            'question' => 'Which is a benefit of ENGLISHAI?',
            'options' => [
                'A' => 'It teaches only history',
                'B' => 'It provides practical exam preparation sets',
                'C' => 'It offers no support',
                'D' => 'It is for advanced learners only'
            ],
            'correctAnswer' => 'B',
        ],
        8 => [
            'id' => 8,
            'question' => 'How can the ENGLISHAI AI Chatbot help?',
            'options' => [
                'A' => 'It cannot help',
                'B' => 'It is for entertainment only',
                'C' => 'It answers questions and provides learning support',
                'D' => 'It only blocks users'
            ],
            'correctAnswer' => 'C',
        ],
        9 => [
            'id' => 9,
            'question' => 'What do you need to start a course on ENGLISHAI?',
            'options' => [
                'A' => 'Pay immediately',
                'B' => 'Log in to your account',
                'C' => 'Do nothing',
                'D' => 'Email the administrator'
            ],
            'correctAnswer' => 'B',
        ],
        10 => [
            'id' => 10,
            'question' => 'What level is the IELTS Mastery course?',
            'options' => [
                'A' => 'A1 Beginner',
                'B' => 'Upper-Intermediate',
                'C' => 'Advanced',
                'D' => 'Elementary'
            ],
            'correctAnswer' => 'B',
        ],
        11 => [
            'id' => 11,
            'question' => 'Which ENGLISHAI feature helps you take lesson notes?',
            'options' => [
                'A' => 'There is no note-taking feature',
                'B' => 'A Quick Notes section in each lesson',
                'C' => 'Using Microsoft Word',
                'D' => 'It is not possible to take notes'
            ],
            'correctAnswer' => 'B',
        ],
        12 => [
            'id' => 12,
            'question' => 'How much does the Reading Skills course cost?',
            'options' => [
                'A' => '99,000₫',
                'B' => '199,000₫',
                'C' => '299,000₫',
                'D' => '399,000₫'
            ],
            'correctAnswer' => 'B',
        ],
        13 => [
            'id' => 13,
            'question' => 'What is the purpose of the Results and Answers section?',
            'options' => [
                'A' => 'Watch English movies',
                'B' => 'View quiz results and answers',
                'C' => 'Download documents from the internet',
                'D' => 'Chat with friends'
            ],
            'correctAnswer' => 'B',
        ],
        14 => [
            'id' => 14,
            'question' => 'How many main courses are available on ENGLISHAI?',
            'options' => [
                'A' => '4 courses',
                'B' => '6 courses',
                'C' => '8 courses',
                'D' => '10 courses'
            ],
            'correctAnswer' => 'C',
        ],
        15 => [
            'id' => 15,
            'question' => 'Which lesson number is Speaking Challenge?',
            'options' => [
                'A' => 'Lesson 1',
                'B' => 'Lesson 2',
                'C' => 'Lesson 3',
                'D' => 'Lesson 4'
            ],
            'correctAnswer' => 'D',
        ],
        16 => [
            'id' => 16,
            'question' => 'Who should take the B1 Communicative course?',
            'options' => [
                'A' => 'A complete beginner who knows only five words',
                'B' => 'Learners who want a strong B1 foundation',
                'C' => 'Native speakers only',
                'D' => 'Nobody should take it'
            ],
            'correctAnswer' => 'B',
        ],
        17 => [
            'id' => 17,
            'question' => 'How long is the IELTS Mastery course?',
            'options' => [
                'A' => '6 weeks',
                'B' => '8 weeks',
                'C' => '10 weeks',
                'D' => '12 weeks'
            ],
            'correctAnswer' => 'C',
        ],
        18 => [
            'id' => 18,
            'question' => 'Which payment methods does ENGLISHAI accept?',
            'options' => [
                'A' => 'Cash only',
                'B' => 'Bank transfer, MoMo, and bank payment',
                'C' => 'Bitcoin only',
                'D' => 'No payment methods'
            ],
            'correctAnswer' => 'B',
        ],
        19 => [
            'id' => 19,
            'question' => 'How do you view the details of a course?',
            'options' => [
                'A' => 'Click the View Details button',
                'B' => 'Send an email request',
                'C' => 'Make a phone call',
                'D' => 'It is not possible to view details'
            ],
            'correctAnswer' => 'A',
        ],
        20 => [
            'id' => 20,
            'question' => 'What is the main goal of ENGLISHAI?',
            'options' => [
                'A' => 'Earn money from learners',
                'B' => 'Help learners study English effectively with AI support',
                'C' => 'Sell books',
                'D' => 'Advertise products'
            ],
            'correctAnswer' => 'B',
        ],
    ],
    'lesson-2' => [
        1 => [
            'id' => 1,
            'question' => 'What does "breakfast" mean?',
            'options' => [
                'A' => 'Dinner',
                'B' => 'Breakfast',
                'C' => 'Lunch',
                'D' => 'Snack'
            ],
            'correctAnswer' => 'B',
        ],
        2 => [
            'id' => 2,
            'question' => 'Choose a synonym for "happy":',
            'options' => [
                'A' => 'Sad',
                'B' => 'Joyful',
                'C' => 'Angry',
                'D' => 'Tired'
            ],
            'correctAnswer' => 'B',
        ],
        3 => [
            'id' => 3,
            'question' => 'What does the adjective "beautiful" describe?',
            'options' => [
                'A' => 'A color',
                'B' => 'A size',
                'C' => 'Beauty or attractiveness',
                'D' => 'A feeling'
            ],
            'correctAnswer' => 'C',
        ],
        4 => [
            'id' => 4,
            'question' => 'What does the verb "to study" mean?',
            'options' => [
                'A' => 'Run',
                'B' => 'Study',
                'C' => 'Eat',
                'D' => 'Speak'
            ],
            'correctAnswer' => 'B',
        ],
        5 => [
            'id' => 5,
            'question' => 'Is "weather" a noun or an adjective?',
            'options' => [
                'A' => 'Adjective',
                'B' => 'Noun',
                'C' => 'Verb',
                'D' => 'Adverb'
            ],
            'correctAnswer' => 'B',
        ],
        6 => [
            'id' => 6,
            'question' => 'What is the meaning of "computer"?',
            'options' => [
                'A' => 'Telephone',
                'B' => 'Computer',
                'C' => 'Camera',
                'D' => 'Airplane'
            ],
            'correctAnswer' => 'B',
        ],
        7 => [
            'id' => 7,
            'question' => 'What is the plural form of "child"?',
            'options' => [
                'A' => 'Childs',
                'B' => 'Childes',
                'C' => 'Children',
                'D' => 'Childern'
            ],
            'correctAnswer' => 'C',
        ],
        8 => [
            'id' => 8,
            'question' => 'What does "dangerous" mean?',
            'options' => [
                'A' => 'Safe',
                'B' => 'Dangerous',
                'C' => 'Happy',
                'D' => 'Wonderful'
            ],
            'correctAnswer' => 'B',
        ],
        9 => [
            'id' => 9,
            'question' => 'Which description is correct for an elephant?',
            'options' => [
                'A' => 'A small animal',
                'B' => 'A type of bird',
                'C' => 'A large animal',
                'D' => 'A type of fish'
            ],
            'correctAnswer' => 'C',
        ],
        10 => [
            'id' => 10,
            'question' => 'Which word is the antonym of "difficult"?',
            'options' => [
                'A' => 'Hard',
                'B' => 'Easy',
                'C' => 'Complicated',
                'D' => 'Complex'
            ],
            'correctAnswer' => 'B',
        ],
        11 => [
            'id' => 11,
            'question' => 'What does "blue" name?',
            'options' => [
                'A' => 'A flower',
                'B' => 'An animal',
                'C' => 'A color',
                'D' => 'A drink'
            ],
            'correctAnswer' => 'C',
        ],
        12 => [
            'id' => 12,
            'question' => 'What does "strong" mean?',
            'options' => [
                'A' => 'Weak',
                'B' => 'Strong',
                'C' => 'Fat',
                'D' => 'Thin'
            ],
            'correctAnswer' => 'B',
        ],
        13 => [
            'id' => 13,
            'question' => 'What does the verb "to cook" mean?',
            'options' => [
                'A' => 'Eat a meal',
                'B' => 'Cook',
                'C' => 'Wash dishes',
                'D' => 'Go shopping'
            ],
            'correctAnswer' => 'B',
        ],
        14 => [
            'id' => 14,
            'question' => 'What does "book" refer to?',
            'options' => [
                'A' => 'A book',
                'B' => 'A pencil',
                'C' => 'A table',
                'D' => 'A chair'
            ],
            'correctAnswer' => 'A',
        ],
        15 => [
            'id' => 15,
            'question' => 'What does the adjective "cold" describe?',
            'options' => [
                'A' => 'Hot',
                'B' => 'Cool',
                'C' => 'Cold',
                'D' => 'Warm'
            ],
            'correctAnswer' => 'C',
        ],
    ],
];

function get_quiz($quizId) {
    global $quizzes;
    return isset($quizzes[$quizId]) ? $quizzes[$quizId] : null;
}

function get_quiz_questions($quizId) {
    global $questions;
    return isset($questions[$quizId]) ? $questions[$quizId] : [];
}

function asset_image_url($fileName) {
    $basePath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR;
    $webPathBase = 'public/images/';
    $full = $basePath . $fileName;

    if (file_exists($full)) {
        return $webPathBase . $fileName . '?v=' . filemtime($full);
    }

    return $webPathBase . 'background.jpg?v=' . time();
}

$action = isset($_GET['action']) ? $_GET['action'] : 'list';

switch($action) {
    // Danh sách các bài kiểm tra
    case 'list':
    default: {
        $tests = build_db_test_list($db);
        require_once 'View/test/list.php';
        break;
    }

    // Làm bài kiểm tra
    case 'quiz': {
        $quizId = isset($_GET['quiz']) ? trim($_GET['quiz']) : 'lesson-1';
        $quiz = null;
        $questions = [];

        if (ctype_digit($quizId)) {
            list($quiz, $questions) = build_db_quiz_payload($db, (int)$quizId);
        }

        if (!$quiz) {
            $quiz = get_quiz($quizId);
            $questions = get_quiz_questions($quizId);
        }

        if (!$quiz || empty($questions)) {
            header('Location: ?controller=test&action=list');
            exit;
        }
        require_once 'View/test/quiz.php';
        break;
    }

    // Gửi bài kiểm tra
    case 'submit': {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?controller=test&action=list');
            exit;
        }

        $quizId = isset($_POST['quizId']) ? trim($_POST['quizId']) : 'lesson-1';
        $quiz = null;
        $questions = [];

        if (ctype_digit($quizId)) {
            list($quiz, $questions) = build_db_quiz_payload($db, (int)$quizId);
        }

        if (!$quiz) {
            $quiz = get_quiz($quizId);
            $questions = get_quiz_questions($quizId);
        }

        if (!$quiz) {
            header('Location: ?controller=test&action=list');
            exit;
        }

        // Tính điểm
        $correctCount = 0;
        $answers = [];

        foreach ($questions as $qId => $question) {
            $userAnswer = isset($_POST["q_$qId"]) ? trim($_POST["q_$qId"]) : '';
            $isCorrect = ($userAnswer === $question['correctAnswer']);

            $answers[$qId] = [
                'userAnswer' => $userAnswer,
                'correctAnswer' => $question['correctAnswer'],
                'isCorrect' => $isCorrect,
                'question' => $question['question'],
                'options' => $question['options'],
            ];

            if ($isCorrect) {
                $correctCount++;
            }
        }

        $totalQuestions = count($questions);
        $score = ($correctCount / $totalQuestions) * 100;
        $isPassed = $score >= $quiz['passingScore'];

        // Save result to session and redirect to GET result page
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        // persist to DB test_results if schema and test record exist
        if (isset($db)) {
            // check if test_results table exists
            $db->execute("SELECT COUNT(*) as cnt FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'test_results'");
            $tmp = $db->getData();
            $hasTestResults = (int)($tmp['cnt'] ?? 0) > 0;

            if ($hasTestResults) {
                // use numeric DB quiz id directly, otherwise fall back to title lookup
                $testId = ctype_digit($quizId) ? (int)$quizId : 0;
                if (!$testId) {
                    $mysqli = $db->connect();
                    $titleEsc = $mysqli->real_escape_string($quiz['title']);
                    $db->execute("SELECT id FROM tests WHERE title = '$titleEsc' LIMIT 1");
                    $testRow = $db->getData();
                    $testId = !empty($testRow['id']) ? (int)$testRow['id'] : 0;
                }
                if (!empty($testId)) {
                    $userId = $_SESSION['user']['id'] ?? null;
                    $scoreVal = round($score, 2);
                    $totalQ = (int)$totalQuestions;
                    $correctA = (int)$correctCount;
                    $takenAt = date('Y-m-d H:i:s');
                    // insert result (no per-question details in schema by default)
                    $sql = "INSERT INTO test_results (user_id, test_id, score, total_questions, correct_answers, taken_at) VALUES ('{$userId}','{$testId}','{$scoreVal}','{$totalQ}','{$correctA}','{$takenAt}')";
                    $db->execute($sql);
                }
            }
        }

        $_SESSION['last_test_result'] = [
            'quizId' => $quizId,
            'quizTitle' => $quiz['title'],
            'totalQuestions' => $totalQuestions,
            'correctAnswers' => $correctCount,
            'wrongAnswers' => $totalQuestions - $correctCount - count(array_filter($answers, fn($a)=>empty($a['userAnswer']))),
            'unansweredQuestions' => count(array_filter($answers, fn($a)=>empty($a['userAnswer']))),
            'score' => $score,
            'passingScore' => $quiz['passingScore'],
            'duration' => '',
            'completedAt' => date('Y-m-d H:i'),
            'details' => $answers,
        ];

        header('Location: ?controller=test&action=result&quiz=' . urlencode($quizId));
        exit;
        break;
    }

    // Xem kết quả bài kiểm tra (demo page)
    case 'result': {
        // Load last result from session if available
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $result = null;
        $detailedQuestions = [];
        $quizId = isset($_GET['quiz']) ? trim($_GET['quiz']) : null;

        if (isset($_SESSION['last_test_result']) && is_array($_SESSION['last_test_result'])) {
            $stored = $_SESSION['last_test_result'];
            // If quiz param provided, ensure it matches stored result
            if (!$quizId || $stored['quizId'] === $quizId) {
                $result = $stored;
                // Build detailed questions using stored details
                if (isset($result['details']) && is_array($result['details'])) {
                    foreach ($result['details'] as $qId => $detail) {
                        $detailedQuestions[] = array_merge(['id' => $qId], $detail);
                    }
                }
            }
        }

        require_once 'View/test/result.php';
        break;
    }
}

?>
