<?php require_once 'View/layout/header-dashboard.php'; ?>
<?php require_once 'View/layout/sidebar.php'; ?>

<div class="dashboard-layout">
    <div class="dashboard-container test-list-page">
        <section class="test-header">
            <div class="test-header-content">
                <h1>✏️ Quizzes</h1>
                <p>Choose a quiz to begin. Try to achieve the highest score!</p>
            </div>
        </section>

        <section class="test-grid">
            <?php if (!empty($tests)): ?>
                <?php foreach ($tests as $quiz): ?>
                    <article class="test-card">
                        <div class="test-card-icon">✏️</div>
                        <div class="test-card-body">
                            <h3 class="test-card-title"><?php echo htmlspecialchars($quiz['title']); ?></h3>
                            <p class="test-card-description"><?php echo htmlspecialchars($quiz['course_title'] ?? 'Quiz'); ?></p>

                            <div class="test-card-meta">
                                <div class="test-meta-item">
                                    <span class="meta-label">Duration</span>
                                    <strong><?php echo htmlspecialchars($quiz['duration']); ?></strong>
                                </div>
                                <div class="test-meta-item">
                                    <span class="meta-label">Questions</span>
                                    <strong><?php echo (int)$quiz['totalQuestions']; ?></strong>
                                </div>
                                <div class="test-meta-item">
                                    <span class="meta-label">Passing Score</span>
                                    <strong><?php echo (int)$quiz['passingScore']; ?>%</strong>
                                </div>
                            </div>

                            <a href="?controller=test&action=quiz&quiz=<?php echo (int)$quiz['id']; ?>" class="btn btn-primary">
                                Start Quiz
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <?php
                    $allQuizzes = [
                        'lesson-1' => [
                            'id' => 'lesson-1',
                            'title' => 'Welcome & Course Overview - Quiz',
                            'description' => 'Test your knowledge of the learning path and how to use the platform',
                            'duration' => '15 minutes',
                            'totalQuestions' => 20,
                            'passingScore' => 70,
                        ],
                        'lesson-2' => [
                            'id' => 'lesson-2',
                            'title' => 'Vocabulary Starter Pack - Quiz',
                            'description' => 'Test your knowledge of basic vocabulary',
                            'duration' => '10 minutes',
                            'totalQuestions' => 15,
                            'passingScore' => 70,
                        ],
                    ];

                    foreach ($allQuizzes as $quiz): 
                ?>
                <article class="test-card">
                    <div class="test-card-icon">✏️</div>
                    <div class="test-card-body">
                        <h3 class="test-card-title"><?php echo htmlspecialchars($quiz['title']); ?></h3>
                        <p class="test-card-description"><?php echo htmlspecialchars($quiz['description']); ?></p>
                        
                        <div class="test-card-meta">
                            <div class="test-meta-item">
                                <span class="meta-label">Duration</span>
                                <strong><?php echo htmlspecialchars($quiz['duration']); ?></strong>
                            </div>
                            <div class="test-meta-item">
                                <span class="meta-label">Questions</span>
                                <strong><?php echo (int)$quiz['totalQuestions']; ?></strong>
                            </div>
                            <div class="test-meta-item">
                                <span class="meta-label">Passing Score</span>
                                <strong><?php echo (int)$quiz['passingScore']; ?>%</strong>
                            </div>
                        </div>

                        <a href="?controller=test&action=quiz&quiz=<?php echo urlencode($quiz['id']); ?>" class="btn btn-primary">
                            Start Quiz
                        </a>
                    </div>
                </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section class="test-info">
            <h2>📚 Quiz Instructions</h2>
            <ul class="info-list">
                <li>Each question has 4 answer choices (A, B, C, D)</li>
                <li>You can select only one answer for each question</li>
                <li>After submitting, you will receive detailed results</li>
                <li>You can retake the quiz to improve your score</li>
                <li>The passing score is 70% or higher</li>
            </ul>
        </section>
    </div>
</div>

<?php require_once 'View/layout/footer-dashboard.php'; ?>
