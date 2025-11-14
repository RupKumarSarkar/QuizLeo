<?php
require_once 'config/db.php';
require_once 'config/functions.php';

require_login();

$quiz_id = (int)($_GET['id'] ?? 0);
$user_id = get_current_user_id();

// Get quiz details with ownership verification
$quiz_query = "SELECT * FROM quizzes WHERE id = $quiz_id AND user_id = $user_id";
$quiz_result = mysqli_query($conn, $quiz_query);

if (mysqli_num_rows($quiz_result) === 0) {
    set_error_message('Quiz not found or access denied');
    header("Location: my_quizzes.php");
    exit;
}

$quiz = mysqli_fetch_assoc($quiz_result);

// Get questions with options
$questions_query = "SELECT * FROM questions WHERE quiz_id = $quiz_id ORDER BY id";
$questions_result = mysqli_query($conn, $questions_query);

$questions = [];
while ($question = mysqli_fetch_assoc($questions_result)) {
    $question['options'] = [];
    
    if ($question['question_type'] === 'mcq') {
        $options_query = "SELECT * FROM options WHERE question_id = " . $question['id'] . " ORDER BY id";
        $options_result = mysqli_query($conn, $options_query);
        
        while ($option = mysqli_fetch_assoc($options_result)) {
            $question['options'][] = $option;
        }
    }
    
    $questions[] = $question;
}

// Quiz statistics
$total_questions = count($questions);
$total_points = array_sum(array_column($questions, 'points'));
$mcq_count = count(array_filter($questions, function($q) { return $q['question_type'] === 'mcq'; }));
$text_count = $total_questions - $mcq_count;

$page_title = 'Preview Quiz - ' . $quiz['title'];
?>

<?php include 'partials/header.php'; ?>

<div class="container py-4">
    <!-- Quiz Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-primary">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h3 class="mb-1">
                                <i class="bi bi-eye me-2"></i><?php echo htmlspecialchars($quiz['title']); ?>
                            </h3>
                            <p class="mb-0">Quiz Preview</p>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-light text-dark fs-6">
                                <i class="bi bi-clock me-1"></i><?php echo isset($quiz['time_limit']) ? $quiz['time_limit'] : ($quiz['duration_minutes'] ?? 'No limit'); ?> min
                            </span>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($quiz['description']): ?>
                        <p class="card-text mb-3"><?php echo nl2br(htmlspecialchars($quiz['description'])); ?></p>
                    <?php endif; ?>
                    
                    <div class="row text-center">
                        <div class="col-md-3 col-6 mb-2">
                            <div class="border rounded p-2">
                                <i class="bi bi-question-circle text-primary fs-4"></i>
                                <div class="fw-bold"><?php echo $total_questions; ?></div>
                                <small class="text-muted">Questions</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-2">
                            <div class="border rounded p-2">
                                <i class="bi bi-star text-warning fs-4"></i>
                                <div class="fw-bold"><?php echo $total_points; ?></div>
                                <small class="text-muted">Total Points</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-2">
                            <div class="border rounded p-2">
                                <i class="bi bi-list-check text-success fs-4"></i>
                                <div class="fw-bold"><?php echo $mcq_count; ?></div>
                                <small class="text-muted">Multiple Choice</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-2">
                            <div class="border rounded p-2">
                                <i class="bi bi-textarea text-info fs-4"></i>
                                <div class="fw-bold"><?php echo $text_count; ?></div>
                                <small class="text-muted">Text Answer</small>
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="d-flex flex-wrap gap-2">
                        <a href="add_questions.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-primary">
                            <i class="bi bi-pencil me-1"></i>Edit Questions
                        </a>
                        <a href="my_quizzes.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left me-1"></i>Back to My Quizzes
                        </a>
                        <?php if ($total_questions > 0): ?>
                            <button type="button" class="btn btn-success" onclick="copyQuizLink()">
                                <i class="bi bi-link-45deg me-1"></i>Copy Quiz Link
                            </button>
                            <a href="take_quiz.php?id=<?php echo $quiz_id; ?>" class="btn btn-outline-primary" target="_blank">
                                <i class="bi bi-play-circle me-1"></i>Test Quiz
                            </a>
                        <?php else: ?>
                            <button class="btn btn-outline-secondary" disabled>
                                <i class="bi bi-exclamation-triangle me-1"></i>Add questions to enable quiz
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (empty($questions)): ?>
        <!-- No Questions -->
        <div class="row">
            <div class="col-12">
                <div class="card border-warning">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-question-circle text-warning" style="font-size: 3rem;"></i>
                        <h4 class="mt-3">No Questions Added</h4>
                        <p class="text-muted">This quiz doesn't have any questions yet. Add some questions to make it available for participants.</p>
                        <a href="add_questions.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-primary">
                            <i class="bi bi-plus-lg me-2"></i>Add Questions
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Questions Preview -->
        <div class="row">
            <div class="col-12">
                <h4 class="mb-3">
                    <i class="bi bi-list-ol me-2"></i>Questions Preview
                    <small class="text-muted">(<?php echo $total_questions; ?> questions)</small>
                </h4>
                
                <?php foreach ($questions as $index => $question): ?>
                    <div class="card mb-3 shadow-sm">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <span class="badge bg-primary me-2">Q<?php echo $index + 1; ?></span>
                                <span class="badge bg-secondary me-2">
                                    <?php echo $question['question_type'] === 'mcq' ? 'Multiple Choice' : 'Text Answer'; ?>
                                </span>
                                <span class="badge bg-success">
                                    <?php echo $question['points']; ?> point<?php echo $question['points'] != 1 ? 's' : ''; ?>
                                </span>
                            </div>
                            <div>
                                <a href="edit_question.php?id=<?php echo $question['id']; ?>" 
                                   class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-pencil"></i>
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            <h6 class="question-text mb-3">
                                <?php echo nl2br(htmlspecialchars($question['question_text'])); ?>
                            </h6>
                            
                            <?php if ($question['question_type'] === 'mcq'): ?>
                                <div class="options-preview">
                                    <?php foreach ($question['options'] as $opt_index => $option): ?>
                                        <div class="form-check mb-2 <?php echo $option['is_correct'] ? 'bg-success-subtle' : ''; ?> p-2 rounded">
                                            <input class="form-check-input" type="radio" disabled 
                                                   <?php echo $option['is_correct'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                <?php echo htmlspecialchars($option['option_text']); ?>
                                                <?php if ($option['is_correct']): ?>
                                                    <i class="bi bi-check-circle-fill text-success ms-2"></i>
                                                <?php endif; ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-light">
                                    <i class="bi bi-textarea me-2"></i>
                                    <em>Text answer required - participants will type their response</em>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Copy Link Modal -->
<div class="modal fade" id="linkModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Quiz Link</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Share this link with participants to take your quiz:</p>
                <div class="input-group">
                    <input type="text" class="form-control" id="quizLink" readonly>
                    <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard()">
                        <i class="bi bi-clipboard"></i> Copy
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function copyQuizLink() {
    const link = window.location.origin + window.location.pathname.replace('preview_quiz.php', 'take_quiz.php') + '?id=<?php echo $quiz_id; ?>';
    document.getElementById('quizLink').value = link;
    
    const modal = new bootstrap.Modal(document.getElementById('linkModal'));
    modal.show();
}

function copyToClipboard() {
    const linkInput = document.getElementById('quizLink');
    linkInput.select();
    document.execCommand('copy');
    
    // Show feedback
    const button = event.target.closest('button');
    const originalHtml = button.innerHTML;
    button.innerHTML = '<i class="bi bi-check"></i> Copied!';
    button.classList.remove('btn-outline-secondary');
    button.classList.add('btn-success');
    
    setTimeout(() => {
        button.innerHTML = originalHtml;
        button.classList.remove('btn-success');
        button.classList.add('btn-outline-secondary');
    }, 2000);
}

// Add smooth scrolling to questions
document.addEventListener('DOMContentLoaded', function() {
    const questions = document.querySelectorAll('.card');
    questions.forEach((card, index) => {
        card.style.animationDelay = `${index * 0.1}s`;
        card.classList.add('animate__animated', 'animate__fadeInUp');
    });
});
</script>

<style>
.question-text {
    line-height: 1.6;
    color: #2c3e50;
}

.options-preview .form-check {
    border: 1px solid #dee2e6;
    transition: all 0.2s;
}

.options-preview .form-check:hover {
    background-color: #f8f9fa !important;
}

.animate__fadeInUp {
    animation-name: fadeInUp;
    animation-duration: 0.6s;
    animation-fill-mode: both;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translate3d(0, 40px, 0);
    }
    to {
        opacity: 1;
        transform: translate3d(0, 0, 0);
    }
}

.card {
    transition: transform 0.2s, box-shadow 0.2s;
}

.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1) !important;
}
</style>

<?php include 'partials/footer.php'; ?>