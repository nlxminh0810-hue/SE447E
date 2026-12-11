<?php require_once 'View/layout/header-dashboard.php'; ?>
<?php require_once 'View/layout/sidebar.php'; ?>

<div class="dashboard-layout">
    <div class="dashboard-container test-result-page">
        <?php
            // Use result prepared by controller (from session) if available
            $isPassed = false;
            $percentage = 0;
            $result = isset($result) && is_array($result) ? $result : [
                'score' => 0,
                'passingScore' => 70,
                'correctAnswers' => 0,
                'wrongAnswers' => 0,
                'unansweredQuestions' => 0,
                'duration' => '',
                'quizTitle' => '',
                'completedAt' => '',
                'totalQuestions' => 0,
            ];
            if (!isset($result) || empty($result)) {
                echo '<div class="alert alert-info">No recent quiz result was found. Please complete a quiz to view your results.</div>';
            } else {
                $isPassed = $result['score'] >= $result['passingScore'];
                $percentage = $result['totalQuestions'] ? ($result['correctAnswers'] / $result['totalQuestions']) * 100 : 0;
            }
        ?>

        <!-- Result Header -->
        <section class="result-header <?php echo $isPassed ? 'passed' : 'failed'; ?>">
            <div class="result-icon">
                <?php echo $isPassed ? '🎉' : '📚'; ?>
            </div>
            <h1 class="result-title">
                <?php echo $isPassed ? 'Congratulations! You passed!' : 'You did not pass'; ?>
            </h1>
            <p class="result-message">
                <?php 
                    if ($isPassed) {
                        echo 'You completed the quiz successfully. Keep learning to improve further!';
                    } else {
                        echo 'You did not reach the passing score. Review the material and try again.';
                    }
                ?>
            </p>
        </section>

        <!-- Score Card -->
        <section class="result-summary">
            <div class="score-card">
                <div class="score-label">Your Score</div>
                <div class="score-value"><?php echo (int)($result['score'] ?? 0); ?></div>
                <div class="score-unit">/ 100</div>
                <div class="score-status">
                    <?php echo $isPassed ? '✅ Passed' : '⚠️ Not Passed'; ?> (<?php echo (int)($result['passingScore'] ?? 70); ?>% required)
                </div>
            </div>

            <div class="result-stats">
                <div class="stat-item">
                    <div class="stat-value" style="color: #52c41a;">✓ <?php echo (int)$result['correctAnswers']; ?></div>
                    <div class="stat-label">Correct</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value" style="color: #faad14;">✗ <?php echo (int)$result['wrongAnswers']; ?></div>
                    <div class="stat-label">Incorrect</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value" style="color: #999;">○ <?php echo (int)$result['unansweredQuestions']; ?></div>
                    <div class="stat-label">Unanswered</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value">⏱️ <?php echo htmlspecialchars($result['duration']); ?></div>
                    <div class="stat-label">Duration</div>
                </div>
            </div>
        </section>

        <!-- Quiz Metadata -->
            <?php if (!empty($result)): ?>
            <div class="result-metadata">
                <p><strong>Quiz:</strong> <?php echo htmlspecialchars($result['quizTitle']); ?></p>
                <p><strong>Completed:</strong> <?php echo htmlspecialchars($result['completedAt']); ?></p>
                <p><strong>Result:</strong> <?php echo (int)$result['correctAnswers']; ?>/<?php echo (int)$result['totalQuestions']; ?> (<?php echo round($percentage, 1); ?>%)</p>
            </div>
            <?php endif; ?>

        <!-- Detailed Answers Section -->
        <section class="result-details">
            <h2>💭 Question Details</h2>

            <?php if (!empty($detailedQuestions)): ?>
                <?php foreach ($detailedQuestions as $q): ?>
                <div class="result-item <?php echo $q['isCorrect'] ? 'correct' : 'incorrect'; ?>">
                    <div class="result-question-header">
                        <span class="result-question-num">Question <?php echo (int)$q['id']; ?></span>
                        <span class="result-status">
                            <?php echo $q['isCorrect'] ? '✓ Correct' : ($q['userAnswer'] ? '✗ Incorrect' : '○ Unanswered'); ?>
                        </span>
                    </div>

                    <h4 class="result-question-text"><?php echo htmlspecialchars($q['question']); ?></h4>

                    <div class="result-answer">
                        <div class="answer-section">
                            <div class="answer-label">📝 Your answer:</div>
                            <?php if ($q['userAnswer']): ?>
                                <div class="answer-value <?php echo $q['userAnswer'] === $q['correctAnswer'] ? 'correct-choice' : 'wrong-choice'; ?>">
                                    <strong><?php echo htmlspecialchars($q['userAnswer']); ?>.</strong> <?php echo htmlspecialchars($q['options'][$q['userAnswer']]); ?>
                                </div>
                            <?php else: ?>
                                <div class="answer-value no-answer">No answer selected</div>
                            <?php endif; ?>
                        </div>

                        <div class="answer-section">
                            <div class="answer-label">✓ Correct answer:</div>
                            <div class="answer-value correct-choice">
                                <strong><?php echo htmlspecialchars($q['correctAnswer']); ?>.</strong> <?php echo htmlspecialchars($q['options'][$q['correctAnswer']]); ?>
                            </div>
                        </div>
                    </div>

                    <div class="result-explanation">
                        <div class="explanation-label">💡 Explanation:</div>
                            <p><?php echo htmlspecialchars($q['explanation'] ?? ''); ?></p>
                    </div>
                </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No question details are available.</p>
                <?php endif; ?>
        </section>

        <!-- Action Buttons -->
        <div class="result-actions">
            <button onclick="location.href='?controller=test&action=quiz&quiz=<?php echo urlencode($result['quizId'] ?? 'lesson-1'); ?>'" class="btn btn-primary">
                🔄 Retake Quiz
            </button>
            <button onclick="location.href='?controller=test&action=list'" class="btn btn-secondary">
                📋 Back to Quiz List
            </button>
            <button onclick="location.href='?controller=course'" class="btn btn-outline">
                🏠 Back to Home
            </button>
        </div>
    </div>
</div>

<?php require_once 'View/layout/footer-dashboard.php'; ?>
