<?php
require_once 'config/db.php';
require_once 'config/functions.php';

$participant_id = (int)($_GET['participant_id'] ?? 0);

// Get participant and quiz details
$participant_query = "SELECT p.*, q.*, u.name as creator_name
                      FROM participants p 
                      INNER JOIN quizzes q ON p.quiz_id = q.id
                      INNER JOIN users u ON q.user_id = u.id
                      WHERE p.id = $participant_id";

$participant_result = mysqli_query($conn, $participant_query);

if (mysqli_num_rows($participant_result) === 0) {
    set_error_message('Invalid participant or quiz session');
    header("Location: index.php");
    exit;
}

$participant = mysqli_fetch_assoc($participant_result);
$quiz_id = $participant['quiz_id'];

// Check if quiz is finished
if (!$participant['finished_at']) {
    set_error_message('Quiz not completed yet');
    header("Location: attempt_quiz.php?participant_id=$participant_id");
    exit;
}

// Get all questions and responses
$results_query = "SELECT q.*, r.selected_option_id, r.text_answer, r.is_correct, r.points_awarded
                  FROM questions q 
                  LEFT JOIN responses r ON q.id = r.question_id AND r.participant_id = $participant_id
                  WHERE q.quiz_id = $quiz_id 
                  ORDER BY q.id";

$results_result = mysqli_query($conn, $results_query);
$results = [];

while ($result = mysqli_fetch_assoc($results_result)) {
    if ($result['question_type'] === 'mcq') {
        // Get all options for MCQ questions
        $options_query = "SELECT * FROM options WHERE question_id = " . $result['id'] . " ORDER BY id";
        $options_result = mysqli_query($conn, $options_query);
        $result['options'] = [];
        
        while ($option = mysqli_fetch_assoc($options_result)) {
            $result['options'][] = $option;
        }
    }
    $results[] = $result;
}

// Check if answers should be shown
$show_answers = false;
$answer_visibility = $participant['answer_visibility'];

switch ($answer_visibility) {
    case 'immediate':
        $show_answers = true;
        break;
    case 'after_end':
        if ($participant['end_time'] && strtotime($participant['end_time']) <= time()) {
            $show_answers = true;
        }
        break;
    case 'specific_time':
        if ($participant['answer_release_time'] && strtotime($participant['answer_release_time']) <= time()) {
            $show_answers = true;
        }
        break;
    case 'never':
    default:
        $show_answers = false;
        break;
}

$page_title = 'Quiz Result - ' . $participant['title'];
?>

<?php include 'partials/header.php'; ?>

<div class="container py-5">
    <!-- Result Header -->
    <div class="row justify-content-center mb-5">
        <div class="col-md-8">
            <div class="card quiz-stats text-center p-4">
                <div class="card-body">
                    <i class="bi bi-trophy-fill display-1 text-warning mb-3"></i>
                    <h2 class="mb-3">Quiz Completed!</h2>
                    <h4><?php echo htmlspecialchars($participant['title']); ?></h4>
                    <p class="text-muted">Submitted by <?php echo htmlspecialchars($participant['name']); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Score Summary -->
    <div class="row justify-content-center mb-5">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header text-center">
                    <h5 class="mb-0">
                        <i class="bi bi-bar-chart me-2"></i>Your Performance
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-4 mb-3">
                            <div class="display-4 fw-bold text-primary">
                                <?php echo $participant['score_obtained']; ?>
                            </div>
                            <div class="text-muted">Points Scored</div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="display-4 fw-bold text-success">
                                <?php echo $participant['total_score']; ?>
                            </div>
                            <div class="text-muted">Total Points</div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <?php 
                            $percentage = $participant['total_score'] > 0 ? 
                                        round(($participant['score_obtained'] / $participant['total_score']) * 100, 1) : 0;
                            ?>
                            <div class="display-4 fw-bold text-info">
                                <?php echo $percentage; ?>%
                            </div>
                            <div class="text-muted">Accuracy</div>
                        </div>
                    </div>
                    
                    <!-- Progress Bar -->
                    <div class="mt-4">
                        <div class="progress" style="height: 20px;">
                            <div class="progress-bar progress-animated bg-gradient" 
                                 role="progressbar" 
                                 style="width: <?php echo $percentage; ?>%">
                                <?php echo $percentage; ?>%
                            </div>
                        </div>
                    </div>

                    <!-- Performance Badge -->
                    <div class="text-center mt-4">
                        <?php if ($percentage >= 90): ?>
                            <span class="badge bg-success fs-6 px-4 py-2">
                                <i class="bi bi-star-fill me-2"></i>Excellent!
                            </span>
                        <?php elseif ($percentage >= 80): ?>
                            <span class="badge bg-primary fs-6 px-4 py-2">
                                <i class="bi bi-award me-2"></i>Very Good!
                            </span>
                        <?php elseif ($percentage >= 70): ?>
                            <span class="badge bg-info fs-6 px-4 py-2">
                                <i class="bi bi-check-circle me-2"></i>Good!
                            </span>
                        <?php elseif ($percentage >= 60): ?>
                            <span class="badge bg-warning fs-6 px-4 py-2">
                                <i class="bi bi-dash-circle me-2"></i>Fair
                            </span>
                        <?php else: ?>
                            <span class="badge bg-danger fs-6 px-4 py-2">
                                <i class="bi bi-x-circle me-2"></i>Needs Improvement
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quiz Summary -->
    <div class="row justify-content-center mb-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="bi bi-info-circle me-2"></i>Quiz Summary
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <ul class="list-unstyled">
                                <li><strong>Creator:</strong> <?php echo htmlspecialchars($participant['creator_name']); ?></li>
                                <li><strong>Questions:</strong> <?php echo count($results); ?></li>
                                <li><strong>Started:</strong> <?php echo format_datetime($participant['started_at']); ?></li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <ul class="list-unstyled">
                                <li><strong>Finished:</strong> <?php echo format_datetime($participant['finished_at']); ?></li>
                                <li><strong>Duration:</strong> 
                                    <?php echo time_difference($participant['started_at'], $participant['finished_at']); ?>
                                </li>
                                <?php if ($participant['duration_minutes']): ?>
                                    <li><strong>Time Limit:</strong> <?php echo $participant['duration_minutes']; ?> minutes</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Results -->
    <?php if ($show_answers): ?>
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-list-check me-2"></i>Detailed Results
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($results as $index => $result): ?>
                            <div class="card question-card mb-4">
                                <div class="card-body">
                                    <div class="d-flex align-items-start mb-3">
                                        <div class="question-number"><?php echo $index + 1; ?></div>
                                        <div class="flex-grow-1">
                                            <h6 class="mb-2"><?php echo htmlspecialchars($result['question_text']); ?></h6>
                                            <div class="mb-3">
                                                <span class="badge bg-<?php echo $result['question_type'] === 'mcq' ? 'primary' : 'info'; ?> me-2">
                                                    <?php echo $result['question_type'] === 'mcq' ? 'Multiple Choice' : 'Text Answer'; ?>
                                                </span>
                                                <span class="badge bg-success me-2">
                                                    <?php echo $result['points']; ?> point<?php echo $result['points'] > 1 ? 's' : ''; ?>
                                                </span>
                                                <?php if ($result['is_correct'] !== null): ?>
                                                    <span class="badge bg-<?php echo $result['is_correct'] ? 'success' : 'danger'; ?>">
                                                        <i class="bi bi-<?php echo $result['is_correct'] ? 'check' : 'x'; ?>-circle me-1"></i>
                                                        <?php echo $result['is_correct'] ? 'Correct' : 'Incorrect'; ?>
                                                        (<?php echo $result['points_awarded']; ?>/<?php echo $result['points']; ?> points)
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">
                                                        <i class="bi bi-clock me-1"></i>Pending Review
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <?php if ($result['question_type'] === 'mcq'): ?>
                                        <!-- MCQ Options -->
                                        <div class="row">
                                            <?php foreach ($result['options'] as $option): ?>
                                                <div class="col-md-6 mb-2">
                                                    <div class="option-card card 
                                                        <?php 
                                                        if ($result['selected_option_id'] == $option['id']) {
                                                            echo $option['is_correct'] ? 'correct' : 'incorrect';
                                                        } elseif ($option['is_correct']) {
                                                            echo 'correct';
                                                        }
                                                        ?>">
                                                        <div class="card-body py-2">
                                                            <div class="d-flex align-items-center">
                                                                <div class="me-2">
                                                                    <?php if ($result['selected_option_id'] == $option['id']): ?>
                                                                        <i class="bi bi-<?php echo $option['is_correct'] ? 'check' : 'x'; ?>-circle-fill 
                                                                           text-<?php echo $option['is_correct'] ? 'success' : 'danger'; ?>"></i>
                                                                    <?php elseif ($option['is_correct']): ?>
                                                                        <i class="bi bi-check-circle-fill text-success"></i>
                                                                    <?php else: ?>
                                                                        <i class="bi bi-circle text-muted"></i>
                                                                    <?php endif; ?>
                                                                </div>
                                                                <div class="flex-grow-1">
                                                                    <?php echo htmlspecialchars($option['option_text']); ?>
                                                                </div>
                                                                <?php if ($result['selected_option_id'] == $option['id']): ?>
                                                                    <span class="badge bg-primary ms-2">Your Answer</span>
                                                                <?php elseif ($option['is_correct']): ?>
                                                                    <span class="badge bg-success ms-2">Correct</span>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <!-- Text Answer -->
                                        <div class="mt-3">
                                            <label class="form-label fw-bold">Your Answer:</label>
                                            <div class="card bg-light">
                                                <div class="card-body">
                                                    <?php if ($result['text_answer']): ?>
                                                        <?php echo nl2br(htmlspecialchars($result['text_answer'])); ?>
                                                    <?php else: ?>
                                                        <em class="text-muted">No answer provided</em>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Answers not available -->
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="alert alert-info text-center">
                    <i class="bi bi-info-circle me-2"></i>
                    <strong>Detailed answers are not available yet.</strong>
                    <?php if ($answer_visibility === 'after_end' && $participant['end_time']): ?>
                        <br>Answers will be shown after the quiz ends on <?php echo format_datetime($participant['end_time']); ?>
                    <?php elseif ($answer_visibility === 'specific_time' && $participant['answer_release_time']): ?>
                        <br>Answers will be shown on <?php echo format_datetime($participant['answer_release_time']); ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Actions -->
    <div class="row justify-content-center mt-5">
        <div class="col-md-8 text-center">
            <div class="d-flex gap-3 justify-content-center flex-wrap">
                <a href="leaderboard.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-primary">
                    <i class="bi bi-trophy me-2"></i>View Leaderboard
                </a>
                <a href="index.php" class="btn btn-success">
                    <i class="bi bi-house me-2"></i>Back to Home
                </a>
                <a href="browse_quizzes.php" class="btn btn-info">
                    <i class="bi bi-search me-2"></i>Take Another Quiz
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'partials/footer.php'; ?>