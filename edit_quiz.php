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

$page_title = 'Edit Quiz - ' . $quiz['title'];
?>

<?php include 'partials/header.php'; ?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-10 col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="bi bi-pencil me-2"></i>Edit Quiz
                    </h4>
                </div>
                <div class="card-body p-4">
                    <form id="editQuizForm" action="handlers/edit_quiz_handler.php" method="POST">
                        <input type="hidden" name="quiz_id" value="<?php echo $quiz_id; ?>">
                        
                        <div class="mb-3">
                            <label for="title" class="form-label">Quiz Title *</label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   value="<?php echo htmlspecialchars($quiz['title']); ?>" 
                                   required placeholder="Enter quiz title" data-label="Quiz title">
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="4" 
                                      placeholder="Describe your quiz..."><?php echo htmlspecialchars($quiz['description'] ?? ''); ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="duration_minutes" class="form-label">Duration (minutes)</label>
                            <input type="number" class="form-control" id="duration_minutes" name="duration_minutes" 
                                   value="<?php echo $quiz['duration_minutes'] ?? ''; ?>" 
                                   min="1" max="300" placeholder="Leave empty for no time limit">
                            <div class="form-text">Optional: Set a time limit for the quiz</div>
                        </div>

                        <div class="row">
                            

                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="start_time" class="form-label">Start Time</label>
                                <input type="datetime-local" class="form-control" id="start_time" name="start_time" 
                                       value="<?php echo $quiz['start_time'] ? date('Y-m-d\TH:i', strtotime($quiz['start_time'])) : ''; ?>">
                                <div class="form-text">Optional: When the quiz becomes available</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="end_time" class="form-label">End Time</label>
                                <input type="datetime-local" class="form-control" id="end_time" name="end_time" 
                                       value="<?php echo $quiz['end_time'] ? date('Y-m-d\TH:i', strtotime($quiz['end_time'])) : ''; ?>">
                                <div class="form-text">Optional: When the quiz stops accepting responses</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Quiz Password</label>
                            <input type="password" class="form-control" id="password" name="password" 
                                   placeholder="Leave empty to remove password protection">
                            <div class="form-text">
                                <?php if ($quiz['password']): ?>
                                    <i class="bi bi-lock-fill text-warning me-1"></i>
                                    Quiz is currently password protected. Enter a new password to change it, or leave empty to remove protection.
                                <?php else: ?>
                                    Optional: Set a password to restrict access
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="is_public" name="is_public" 
                                       value="1" <?php echo $quiz['is_public'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_public">
                                    Public Quiz
                                </label>
                                <div class="form-text">Allow anyone to discover and take this quiz</div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="answer_visibility" class="form-label">Answer Visibility</label>
                                <select class="form-select" id="answer_visibility" name="answer_visibility">
                                    <option value="never" <?php echo ($quiz['answer_visibility'] ?? 'never') === 'never' ? 'selected' : ''; ?>>Never show answers</option>
                                    <option value="immediate" <?php echo ($quiz['answer_visibility'] ?? '') === 'immediate' ? 'selected' : ''; ?>>Show immediately after submission</option>
                                    <option value="after_end" <?php echo ($quiz['answer_visibility'] ?? '') === 'after_end' ? 'selected' : ''; ?>>Show after quiz ends</option>
                                    <option value="specific_time" <?php echo ($quiz['answer_visibility'] ?? '') === 'specific_time' ? 'selected' : ''; ?>>Show at specific time</option>
                                </select>
                                <div class="form-text">When participants can see correct answers</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="leaderboard_visibility" class="form-label">Leaderboard Visibility</label>
                                <select class="form-select" id="leaderboard_visibility" name="leaderboard_visibility">
                                    <option value="never" <?php echo ($quiz['leaderboard_visibility'] ?? 'never') === 'never' ? 'selected' : ''; ?>>Never show leaderboard</option>
                                    <option value="always" <?php echo ($quiz['leaderboard_visibility'] ?? '') === 'always' ? 'selected' : ''; ?>>Always visible</option>
                                    <option value="immediate" <?php echo ($quiz['leaderboard_visibility'] ?? '') === 'immediate' ? 'selected' : ''; ?>>Show immediately after submission</option>
                                    <option value="after_end" <?php echo ($quiz['leaderboard_visibility'] ?? '') === 'after_end' ? 'selected' : ''; ?>>Show after quiz ends</option>
                                    <option value="specific_time" <?php echo ($quiz['leaderboard_visibility'] ?? '') === 'specific_time' ? 'selected' : ''; ?>>Show at specific time</option>
                                </select>
                                <div class="form-text">When participants can see the leaderboard</div>
                            </div>
                        </div>

                        <div class="row" id="releaseTimeFields" style="display: none;">
                            <div class="col-md-6 mb-3">
                                <label for="answer_release_time" class="form-label">Answer Release Time</label>
                                <input type="datetime-local" class="form-control" id="answer_release_time" name="answer_release_time" 
                                       value="<?php echo $quiz['answer_release_time'] ? date('Y-m-d\TH:i', strtotime($quiz['answer_release_time'])) : ''; ?>">
                                <div class="form-text">When to release answers (for specific time option)</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="leaderboard_release_time" class="form-label">Leaderboard Release Time</label>
                                <input type="datetime-local" class="form-control" id="leaderboard_release_time" name="leaderboard_release_time" 
                                       value="<?php echo $quiz['leaderboard_release_time'] ? date('Y-m-d\TH:i', strtotime($quiz['leaderboard_release_time'])) : ''; ?>">
                                <div class="form-text">When to release leaderboard (for specific time option)</div>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-2"></i>Update Quiz
                            </button>
                            <a href="preview_quiz.php?id=<?php echo $quiz_id; ?>" class="btn btn-outline-info">
                                <i class="bi bi-eye me-2"></i>Preview Quiz
                            </a>
                            <a href="add_questions.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-outline-success">
                                <i class="bi bi-plus-circle me-2"></i>Edit Questions
                            </a>
                            <a href="my_quizzes.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left me-2"></i>Back to My Quizzes
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Quiz Statistics -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="bi bi-bar-chart me-2"></i>Quiz Statistics
                    </h6>
                </div>
                <div class="card-body">
                    <?php
                    // Get quiz statistics
                    $stats_query = "SELECT 
                                    COUNT(DISTINCT q.id) as question_count,
                                    COUNT(DISTINCT p.id) as participant_count,
                                    COUNT(DISTINCT p.id) as attempt_count,
                                    AVG(CASE WHEN p.total_score > 0 THEN (p.score_obtained * 100.0 / p.total_score) ELSE 0 END) as avg_score
                                    FROM questions q
                                    LEFT JOIN participants p ON q.quiz_id = p.quiz_id
                                    WHERE q.quiz_id = $quiz_id";
                    
                    $stats_result = mysqli_query($conn, $stats_query);
                    $stats = mysqli_fetch_assoc($stats_result);
                    ?>
                    
                    <div class="row text-center">
                        <div class="col-md-3 col-6 mb-3">
                            <div class="border rounded p-3">
                                <i class="bi bi-question-circle text-primary fs-4"></i>
                                <div class="fw-bold fs-5"><?php echo $stats['question_count'] ?? 0; ?></div>
                                <small class="text-muted">Questions</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <div class="border rounded p-3">
                                <i class="bi bi-people text-success fs-4"></i>
                                <div class="fw-bold fs-5"><?php echo $stats['participant_count'] ?? 0; ?></div>
                                <small class="text-muted">Participants</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <div class="border rounded p-3">
                                <i class="bi bi-clipboard-check text-info fs-4"></i>
                                <div class="fw-bold fs-5"><?php echo $stats['attempt_count'] ?? 0; ?></div>
                                <small class="text-muted">Attempts</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <div class="border rounded p-3">
                                <i class="bi bi-star text-warning fs-4"></i>
                                <div class="fw-bold fs-5"><?php echo $stats['avg_score'] ? number_format($stats['avg_score'], 1) : '0'; ?>%</div>
                                <small class="text-muted">Avg Score</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('editQuizForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    // Validate title
    const title = document.getElementById('title').value.trim();
    if (!title) {
        alert('Quiz title is required');
        document.getElementById('title').focus();
        return;
    }
    
    // Validate date ranges
    const startTime = document.getElementById('start_time').value;
    const endTime = document.getElementById('end_time').value;
    
    if (startTime && endTime && new Date(startTime) >= new Date(endTime)) {
        alert('End time must be after start time');
        document.getElementById('end_time').focus();
        return;
    }
    
    // Validate start time is not in the past (only for new start times)
    if (startTime && new Date(startTime) < new Date()) {
        if (!confirm('Start time is in the past. The quiz will be available immediately. Continue?')) {
            return;
        }
    }
    
    const submitButton = this.querySelector('button[type="submit"]');
    const originalText = submitButton.innerHTML;
    submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Updating...';
    submitButton.disabled = true;
    
    const resetLoading = function() {
        submitButton.innerHTML = originalText;
        submitButton.disabled = false;
    };
    
    fetch(this.action, {
        method: 'POST',
        body: new FormData(this)
    })
    .then(response => response.json())
    .then(data => {
        resetLoading();
        if (data.success) {
            alert('Quiz updated successfully!');
            // Stay on the same page to continue editing
        } else {
            alert(data.message || 'Failed to update quiz. Please try again.');
        }
    })
    .catch(error => {
        resetLoading();
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
    });
});

// Real-time validation feedback
document.getElementById('title').addEventListener('input', function() {
    if (this.value.trim()) {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
    } else {
        this.classList.remove('is-valid');
    }
});

// Show/hide release time fields based on visibility settings
function toggleReleaseTimeFields() {
    const answerVisibility = document.getElementById('answer_visibility').value;
    const leaderboardVisibility = document.getElementById('leaderboard_visibility').value;
    const releaseTimeFields = document.getElementById('releaseTimeFields');
    
    if (answerVisibility === 'specific_time' || leaderboardVisibility === 'specific_time') {
        releaseTimeFields.style.display = 'block';
    } else {
        releaseTimeFields.style.display = 'none';
    }
}

document.getElementById('answer_visibility').addEventListener('change', toggleReleaseTimeFields);
document.getElementById('leaderboard_visibility').addEventListener('change', toggleReleaseTimeFields);

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    toggleReleaseTimeFields();
});

// Date validation
document.getElementById('start_time').addEventListener('change', function() {
    const endTime = document.getElementById('end_time');
    if (this.value && endTime.value && new Date(this.value) >= new Date(endTime.value)) {
        this.classList.add('is-invalid');
        endTime.classList.add('is-invalid');
    } else {
        this.classList.remove('is-invalid');
        endTime.classList.remove('is-invalid');
    }
});

document.getElementById('end_time').addEventListener('change', function() {
    const startTime = document.getElementById('start_time');
    if (this.value && startTime.value && new Date(startTime.value) >= new Date(this.value)) {
        this.classList.add('is-invalid');
        startTime.classList.add('is-invalid');
    } else {
        this.classList.remove('is-invalid');
        startTime.classList.remove('is-invalid');
    }
});
</script>

<?php include 'partials/footer.php'; ?>