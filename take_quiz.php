<?php
require_once 'config/db.php';
require_once 'config/functions.php';

$quiz_id = (int)($_GET['id'] ?? 0);

// Get quiz details
$quiz_query = "SELECT q.*, u.name as creator_name,
               COUNT(DISTINCT ques.id) as question_count,
               COUNT(DISTINCT p.id) as participant_count
               FROM quizzes q 
               INNER JOIN users u ON q.user_id = u.id
               LEFT JOIN questions ques ON q.id = ques.quiz_id
               LEFT JOIN participants p ON q.id = p.quiz_id
               WHERE q.id = $quiz_id
               GROUP BY q.id";

$quiz_result = mysqli_query($conn, $quiz_query);

if (mysqli_num_rows($quiz_result) === 0) {
    set_error_message('Quiz not found');
    header("Location: browse_quizzes.php");
    exit;
}

$quiz = mysqli_fetch_assoc($quiz_result);

// Check if quiz is accessible
if (!$quiz['is_public']) {
    set_error_message('This quiz is private and not accessible');
    header("Location: browse_quizzes.php");
    exit;
}

// Check if quiz has questions
if ($quiz['question_count'] == 0) {
    set_error_message('This quiz has no questions available');
    header("Location: browse_quizzes.php");
    exit;
}

// Check if quiz is active
$now = time();
$start_time = $quiz['start_time'] ? strtotime($quiz['start_time']) : null;
$end_time = $quiz['end_time'] ? strtotime($quiz['end_time']) : null;

$quiz_status = 'active';
if ($start_time && $start_time > $now) {
    $quiz_status = 'not_started';
} elseif ($end_time && $end_time < $now) {
    $quiz_status = 'ended';
}

// Note: Schema doesn't include user_id or status columns in participants table
// Duplicate prevention will be handled by name/email in start_quiz_handler.php

$page_title = 'Take Quiz - ' . $quiz['title'];
?>

<?php include 'partials/header.php'; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow">
                <div class="card-header bg-primary text-white text-center">
                    <h4 class="mb-0"><?php echo htmlspecialchars($quiz['title']); ?></h4>
                </div>
                <div class="card-body p-5">
                    <?php if ($quiz_status !== 'active'): ?>
                        <!-- Quiz Not Active -->
                        <div class="text-center">
                            <?php if ($quiz_status === 'not_started'): ?>
                                <i class="bi bi-clock display-1 text-warning"></i>
                                <h5 class="mt-3 text-warning">Quiz Not Started Yet</h5>
                                <p class="text-muted">
                                    This quiz will start on <?php echo format_datetime($quiz['start_time']); ?>
                                </p>
                            <?php else: ?>
                                <i class="bi bi-stop-circle display-1 text-danger"></i>
                                <h5 class="mt-3 text-danger">Quiz Has Ended</h5>
                                <p class="text-muted">
                                    This quiz ended on <?php echo format_datetime($quiz['end_time']); ?>
                                </p>
                            <?php endif; ?>
                            <a href="browse_quizzes.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left me-2"></i>Browse Other Quizzes
                            </a>
                        </div>
                    <?php else: ?>
                        <!-- Quiz Information -->
                        <div class="text-center mb-4">
                            <h6 class="text-muted">Created by <?php echo htmlspecialchars($quiz['creator_name']); ?></h6>
                            <?php if ($quiz['description']): ?>
                                <p class="mt-3"><?php echo htmlspecialchars($quiz['description']); ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="row text-center mb-4">
                            <div class="col-4">
                                <div class="fw-bold text-primary display-6"><?php echo $quiz['question_count']; ?></div>
                                <small class="text-muted">Questions</small>
                            </div>
                            <div class="col-4">
                                <div class="fw-bold text-success display-6"><?php echo $quiz['participant_count']; ?></div>
                                <small class="text-muted">Participants</small>
                            </div>
                            <div class="col-4">
                                <div class="fw-bold text-info display-6">
                                    <?php echo $quiz['duration_minutes'] ? $quiz['duration_minutes'] . 'm' : '∞'; ?>
                                </div>
                                <small class="text-muted">Duration</small>
                            </div>
                        </div>

<?php 
                        // Debug: Show password info
                        echo "<!-- DEBUG: Password field: '" . htmlspecialchars($quiz['password'] ?? 'NULL') . "' -->";
                        echo "<!-- DEBUG: Password empty check: " . (empty($quiz['password']) ? 'TRUE' : 'FALSE') . " -->";
                        
                        // Check if password verification is required
                        $password_required = !empty($quiz['password']);
                        $password_verified = false;
                        
                        if ($password_required) {
                            $password_verified = isset($_SESSION['quiz_' . $quiz_id . '_password_verified']) && 
                                               $_SESSION['quiz_' . $quiz_id . '_password_verified'] === true;
                        }
                        
                        echo "<!-- DEBUG: Password required: " . ($password_required ? 'TRUE' : 'FALSE') . " -->";
                        echo "<!-- DEBUG: Password verified: " . ($password_verified ? 'TRUE' : 'FALSE') . " -->";
                        ?>

                        <?php if ($password_required && !$password_verified): ?>
                            <!-- Password Protected Quiz -->
                            <div id="passwordSection">
                                <div class="alert alert-warning text-center">
                                    <i class="bi bi-lock me-2"></i>This quiz is password protected
                                </div>
                                
                                <form id="passwordForm" onsubmit="checkPassword(event)">
                                    <div class="quiz-password-input">
                                        <label for="quiz_password" class="form-label">Enter Quiz Password</label>
                                        <input type="password" class="form-control text-center" id="quiz_password" 
                                               placeholder="Enter password" required>
                                    </div>
                                    <div class="text-center mt-3">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-unlock me-2"></i>Access Quiz
                                        </button>
                                    </div>
                                </form>
                            </div>
                        <?php endif; ?>

                        <?php if (!$password_required || $password_verified): ?>

                        <!-- Participant Registration Form -->
                        <div id="registrationSection" <?php echo ($password_required && !$password_verified) ? 'style="display: none;"' : ''; ?>>
                            <h6 class="mb-3 text-center">Enter Your Details to Start</h6>
                            
                            <form id="participantForm" action="handlers/start_quiz_handler.php" method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="quiz_id" value="<?php echo $quiz_id; ?>">
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="participant_name" class="form-label">Your Name *</label>
                                        <input type="text" class="form-control" id="participant_name" name="participant_name" 
                                               required placeholder="Enter your full name" data-label="Name">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="participant_email" class="form-label">Email (Optional)</label>
                                        <input type="email" class="form-control" id="participant_email" name="participant_email" 
                                               placeholder="Enter your email">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="participant_photo" class="form-label">Your Photo (Optional)</label>
                                    <input type="file" class="form-control" id="participant_photo" name="participant_photo" 
                                           accept="image/*" data-preview="participantPreview">
                                    <div class="form-text">Upload your photo or take a selfie</div>
                                    
                                    <div class="text-center mt-2">
                                        <img id="participantPreview" class="participant-photo rounded-circle border" 
                                             style="display: none;" alt="Preview">
                                    </div>
                                </div>

                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle me-2"></i>
                                    <strong>Before you start:</strong>
                                    <ul class="mb-0 mt-2">
                                        <li>Make sure you have a stable internet connection</li>
                                        <?php if ($quiz['duration_minutes']): ?>
                                            <li>You have <?php echo $quiz['duration_minutes']; ?> minutes to complete this quiz</li>
                                        <?php endif; ?>
                                        <li>Your answers will be saved automatically</li>
                                        <li>You cannot go back to previous questions</li>
                                    </ul>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-success btn-lg">
                                        <i class="bi bi-play-fill me-2"></i>Start Quiz
                                    </button>
                                </div>
                            </form>
                        </div>
                        
                        <?php endif; // End password verification check ?>
                        
                    <?php endif; // End quiz status active check ?>
                </div>
                
                <?php if ($quiz_status === 'active'): ?>
                    <div class="card-footer text-center bg-light">
                        <small class="text-muted">
                            <i class="bi bi-shield-check me-1"></i>
                            Your data is secure and will only be used for this quiz
                        </small>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Quiz Rules -->
            <?php if ($quiz_status === 'active'): ?>
                <div class="card mt-4">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="bi bi-list-check me-2"></i>Quiz Rules
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <ul class="list-unstyled">
                                    <li><i class="bi bi-check-circle text-success me-2"></i>Answer all questions honestly</li>
                                    <li><i class="bi bi-check-circle text-success me-2"></i>No external help allowed</li>
                                    <?php if ($quiz['duration_minutes']): ?>
                                        <li><i class="bi bi-clock text-warning me-2"></i>Time limit: <?php echo $quiz['duration_minutes']; ?> minutes</li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <ul class="list-unstyled">
                                    <li><i class="bi bi-check-circle text-success me-2"></i>Auto-save feature enabled</li>
                                    <li><i class="bi bi-check-circle text-success me-2"></i>Single attempt only</li>
                                    <li><i class="bi bi-check-circle text-success me-2"></i>Results shown after submission</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
<?php if ($quiz['password']): ?>
function checkPassword(event) {
    event.preventDefault();
    
    const password = document.getElementById('quiz_password').value;
    
    // Send password to server for verification
    fetch('handlers/verify_quiz_password.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'quiz_id=<?php echo $quiz_id; ?>&password=' + encodeURIComponent(password)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Password verified, reload page to show registration form
            window.location.reload();
        } else {
            alert('Incorrect password. Please try again.');
            document.getElementById('quiz_password').value = '';
            document.getElementById('quiz_password').focus();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error verifying password. Please try again.');
    });
}
<?php endif; ?>

document.getElementById('participantForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const validation = validateForm('participantForm');
    if (!validation.isValid) {
        alert('Please fill in all required fields');
        return;
    }
    
    const submitButton = this.querySelector('button[type="submit"]');
    const resetLoading = showLoading(submitButton);
    
    fetch(this.action, {
        method: 'POST',
        body: new FormData(this)
    })
    .then(response => response.json())
    .then(data => {
        resetLoading();
        if (data.success) {
            window.location.href = `attempt_quiz.php?participant_id=${data.participant_id}`;
        } else {
            alert(data.message || 'Failed to start quiz. Please try again.');
        }
    })
    .catch(error => {
        resetLoading();
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
    });
});
</script>

<?php include 'partials/footer.php'; ?>