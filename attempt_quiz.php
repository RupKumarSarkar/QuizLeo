<?php
require_once 'config/db.php';
require_once 'config/functions.php';

$participant_id = (int)($_GET['participant_id'] ?? 0);

// Get participant and quiz details
$participant_query = "SELECT p.*, q.*
                      FROM participants p 
                      INNER JOIN quizzes q ON p.quiz_id = q.id
                      WHERE p.id = $participant_id";

$participant_result = mysqli_query($conn, $participant_query);

if (mysqli_num_rows($participant_result) === 0) {
    set_error_message('Invalid participant or quiz session');
    header("Location: index.php");
    exit;
}

$participant = mysqli_fetch_assoc($participant_result);
$quiz_id = $participant['quiz_id'];

// Check if already finished
if ($participant['finished_at']) {
    header("Location: result.php?participant_id=$participant_id");
    exit;
}

// Check if quiz is still active
$now = time();
$end_time = $participant['end_time'] ? strtotime($participant['end_time']) : null;

if ($end_time && $end_time < $now) {
    // Auto-finish if quiz has ended
    $finish_query = "UPDATE participants SET finished_at = NOW() WHERE id = $participant_id";
    mysqli_query($conn, $finish_query);
    header("Location: result.php?participant_id=$participant_id");
    exit;
}

// Get all questions with options
$questions_query = "SELECT * FROM questions WHERE quiz_id = $quiz_id ORDER BY id ASC";
$questions_result = mysqli_query($conn, $questions_query);
$questions = [];

while ($question = mysqli_fetch_assoc($questions_result)) {
    if ($question['question_type'] === 'mcq') {
        $options_query = "SELECT * FROM options WHERE question_id = " . $question['id'] . " ORDER BY id";
        $options_result = mysqli_query($conn, $options_query);
        $question['options'] = [];
        while ($option = mysqli_fetch_assoc($options_result)) {
            $question['options'][] = $option;
        }
    }
    $questions[] = $question;
}

if (empty($questions)) {
    set_error_message('This quiz has no questions');
    header("Location: index.php");
    exit;
}

// Get existing responses
$responses_query = "SELECT question_id, selected_option_id, text_answer 
                   FROM responses 
                   WHERE participant_id = $participant_id";
$responses_result = mysqli_query($conn, $responses_query);
$existing_responses = [];

while ($response = mysqli_fetch_assoc($responses_result)) {
    $existing_responses[$response['question_id']] = $response;
}

$page_title = 'Quiz Attempt - ' . $participant['title'];

// Calculate remaining time
$remaining_time = null;
if ($participant['duration_minutes']) {
    $started_time = strtotime($participant['started_at']);
    $current_time = time();
    $duration_seconds = (int)$participant['duration_minutes'] * 60;
    $elapsed_seconds = $current_time - $started_time;
    
    // Debug output (remove this later)
    // echo "<!-- DEBUG: Duration={$participant['duration_minutes']}min, Started=$started_time, Current=$current_time, Elapsed=$elapsed_seconds sec -->";
    
    $remaining_time = max(0, $duration_seconds - $elapsed_seconds);
    
    // If somehow remaining time is bigger than duration, reset to duration
    if ($remaining_time > $duration_seconds) {
        $remaining_time = $duration_seconds;
    }
}
?>

<?php include 'partials/header.php'; ?>

<div class="container-fluid py-4">
    <div class="row">
        <!-- Timer Sidebar (if quiz has duration) -->
        <?php if ($remaining_time !== null): ?>
            <div class="col-md-3">
                <div class="quiz-timer">
                    <div class="card bg-primary text-white sticky-top" style="top: 100px;">
                        <div class="card-body text-center">
                            <h6 class="card-title">
                                <i class="bi bi-stopwatch me-2"></i>Time Remaining
                            </h6>
                            <div class="display-4 fw-bold" id="timerDisplay">
                                <?php 
                                $hours = floor($remaining_time / 3600);
                                $minutes = floor(($remaining_time % 3600) / 60);
                                $seconds = $remaining_time % 60;
                                if ($hours > 0) {
                                    echo sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
                                } else {
                                    echo sprintf('%02d:%02d', $minutes, $seconds);
                                }
                                ?>
                            </div>
                            <div class="mt-3">
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-light" id="timeProgress" 
                                         role="progressbar" style="width: 100%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Quiz Content -->
        <div class="<?php echo $remaining_time !== null ? 'col-md-9' : 'col-12'; ?>">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <div class="row align-items-center">
                        <div class="col">
                            <h5 class="mb-0"><?php echo htmlspecialchars($participant['title']); ?></h5>
                            <small>Participant: <?php echo htmlspecialchars($participant['name']); ?></small>
                        </div>
                        <div class="col-auto">
                            <span class="badge bg-light text-dark">
                                Question <span id="currentQuestionNum">1</span> of <?php echo count($questions); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <form id="quizForm" action="handlers/submit_quiz_handler.php" method="POST">
                <input type="hidden" name="participant_id" value="<?php echo $participant_id; ?>">
                
                <!-- Questions -->
                <?php foreach ($questions as $index => $question): ?>
                    <div class="question-card card mb-4 <?php echo $index > 0 ? 'd-none' : ''; ?>" 
                         data-question-id="<?php echo $question['id']; ?>" 
                         data-question-index="<?php echo $index; ?>">
                        
                        <div class="card-body">
                            <div class="d-flex align-items-start mb-4">
                                <div class="question-number"><?php echo $index + 1; ?></div>
                                <div class="flex-grow-1">
                                    <h5 class="mb-3"><?php echo htmlspecialchars($question['question_text']); ?></h5>
                                    
                                    <div class="mb-3">
                                        <span class="badge bg-<?php echo $question['question_type'] === 'mcq' ? 'primary' : 'info'; ?> me-2">
                                            <?php echo $question['question_type'] === 'mcq' ? 'Multiple Choice' : 'Text Answer'; ?>
                                        </span>
                                        <span class="badge bg-success">
                                            <?php echo $question['points']; ?> point<?php echo $question['points'] > 1 ? 's' : ''; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <?php if ($question['question_type'] === 'mcq'): ?>
                                <!-- Multiple Choice Options -->
                                <div class="row">
                                    <?php foreach ($question['options'] as $option_index => $option): ?>
                                        <div class="col-md-6 mb-3">
                                            <div class="option-card card h-100" 
                                                 data-question-id="<?php echo $question['id']; ?>">
                                                <div class="card-body">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" 
                                                               name="mcq_answer[<?php echo $question['id']; ?>]" 
                                                               id="option_<?php echo $option['id']; ?>"
                                                               value="<?php echo $option['id']; ?>"
                                                               <?php 
                                                               if (isset($existing_responses[$question['id']]) && 
                                                                   $existing_responses[$question['id']]['selected_option_id'] == $option['id']) {
                                                                   echo 'checked';
                                                               }
                                                               ?>>
                                                        <label class="form-check-label w-100" 
                                                               for="option_<?php echo $option['id']; ?>">
                                                            <?php echo htmlspecialchars($option['option_text']); ?>
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <!-- Text Answer -->
                                <div class="mb-3">
                                    <label for="text_answer_<?php echo $question['id']; ?>" class="form-label">
                                        Your Answer:
                                    </label>
                                    <textarea class="form-control" 
                                              id="text_answer_<?php echo $question['id']; ?>"
                                              name="text_answer[<?php echo $question['id']; ?>]" 
                                              rows="4" 
                                              placeholder="Type your answer here..."><?php 
                                              if (isset($existing_responses[$question['id']])) {
                                                  echo htmlspecialchars($existing_responses[$question['id']]['text_answer']);
                                              }
                                              ?></textarea>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- Navigation -->
                <div class="quiz-navigation card">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-12 mb-3">
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar progress-animated" id="questionProgress" 
                                         role="progressbar" style="width: <?php echo (1/count($questions))*100; ?>%"></div>
                                </div>
                                <div class="text-center mt-2">
                                    <small class="text-muted">
                                        Progress: <span id="progressText">1 of <?php echo count($questions); ?></span>
                                    </small>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center">
                                    <button type="button" id="prevButton" class="btn btn-outline-secondary" 
                                            onclick="previousQuestion()">
                                        <i class="bi bi-arrow-left me-2"></i>Previous
                                    </button>
                                    
                                    <button type="button" id="nextButton" class="btn btn-primary" 
                                            onclick="nextQuestion()" disabled>
                                        Next<i class="bi bi-arrow-right ms-2"></i>
                                    </button>
                                    
                                    <button type="submit" id="submitButton" class="btn btn-success" disabled>
                                        <i class="bi bi-check-lg me-2"></i>Submit Quiz
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const totalQuestions = <?php echo count($questions); ?>;
const participantId = <?php echo $participant_id; ?>;
let currentQuestion = 0;
let quizTimer = null;

<?php if ($remaining_time !== null): ?>
// Initialize timer
let remainingTime = <?php echo max(0, $remaining_time); ?>;
const originalTime = <?php echo $participant['duration_minutes'] * 60; ?>;

console.log('TIMER DEBUG:');
console.log('Duration minutes from DB:', <?php echo $participant['duration_minutes']; ?>);
console.log('Remaining seconds from PHP:', remainingTime);
console.log('Started at:', '<?php echo $participant['started_at']; ?>');

function updateTimer() {
    const minutes = Math.floor(remainingTime / 60);
    const seconds = remainingTime % 60;
    
    const timeString = `${minutes}:${seconds.toString().padStart(2, '0')}`;
    
    document.getElementById('timerDisplay').textContent = timeString;
    
    // Update progress bar
    const percentage = (remainingTime / originalTime) * 100;
    document.getElementById('timeProgress').style.width = percentage + '%';
    
    // Change color when time is running low
    const timerCard = document.querySelector('.quiz-timer .card');
    if (remainingTime <= 300) { // 5 minutes
        timerCard.className = timerCard.className.replace('bg-primary', 'bg-danger');
    } else if (remainingTime <= 600) { // 10 minutes
        timerCard.className = timerCard.className.replace('bg-primary', 'bg-warning');
    }
    
    if (remainingTime <= 0) {
        clearInterval(timerInterval);
        alert('Time is up! Submitting your quiz...');
        document.getElementById('quizForm').submit();
        return;
    }
    
    remainingTime--;
}

// Start the timer
const timerInterval = setInterval(updateTimer, 1000);
updateTimer(); // Initial call
<?php endif; ?>

function nextQuestion() {
    if (currentQuestion < totalQuestions - 1) {
        // Hide current question
        document.querySelectorAll('.question-card')[currentQuestion].classList.add('d-none');
        
        // Show next question
        currentQuestion++;
        document.querySelectorAll('.question-card')[currentQuestion].classList.remove('d-none');
        
        updateNavigationButtons();
        updateProgress();
        
        console.log('Moved to next question:', currentQuestion + 1);
        
        // Auto-save current answers
        autoSaveAnswers();
    }
}

function previousQuestion() {
    if (currentQuestion > 0) {
        // Hide current question
        document.querySelectorAll('.question-card')[currentQuestion].classList.add('d-none');
        
        // Show previous question
        currentQuestion--;
        document.querySelectorAll('.question-card')[currentQuestion].classList.remove('d-none');
        
        updateNavigationButtons();
        updateProgress();
        
        console.log('Moved to previous question:', currentQuestion + 1);
    }
}

function updateNavigationButtons() {
    const prevButton = document.getElementById('prevButton');
    const nextButton = document.getElementById('nextButton');
    const submitButton = document.getElementById('submitButton');
    
    if (!prevButton || !nextButton || !submitButton) {
        console.error('Navigation buttons not found!');
        return;
    }
    
    console.log('Updating navigation - Current question:', currentQuestion + 1, 'of', totalQuestions);
    
    // Previous button: enabled from question 2 onwards (index 1)
    const shouldDisablePrev = currentQuestion < 1;
    prevButton.disabled = shouldDisablePrev;
    console.log('Previous button - current index:', currentQuestion, 'should disable:', shouldDisablePrev, 'actual disabled:', prevButton.disabled);
    
    // Next button: enabled if not on last question (no answer requirement)
    const isOnLastQuestion = currentQuestion >= totalQuestions - 1;
    nextButton.disabled = isOnLastQuestion;
    
    // Submit button: always enabled (no answer requirement)
    submitButton.disabled = false;
    
    console.log('Navigation state:', {
        currentQuestion: currentQuestion + 1,
        totalQuestions: totalQuestions,
        isOnLastQuestion: isOnLastQuestion,
        prevDisabled: prevButton.disabled,
        nextDisabled: nextButton.disabled,
        submitDisabled: submitButton.disabled
    });
}

function checkIfQuestionAnswered(questionId) {
    // Check MCQ answer
    const mcqAnswer = document.querySelector(`input[name="mcq_answer[${questionId}]"]:checked`);
    if (mcqAnswer) return true;
    
    // Check text answer
    const textAnswer = document.querySelector(`textarea[name="text_answer[${questionId}]"]`);
    if (textAnswer && textAnswer.value.trim()) return true;
    
    return false;
}



function updateProgress() {
    const progress = ((currentQuestion + 1) / totalQuestions) * 100;
    document.getElementById('questionProgress').style.width = progress + '%';
    document.getElementById('currentQuestionNum').textContent = currentQuestion + 1;
    document.getElementById('progressText').textContent = `${currentQuestion + 1} of ${totalQuestions}`;
}

function autoSaveAnswers() {
    const formData = new FormData(document.getElementById('quizForm'));
    formData.append('auto_save', '1');
    
    fetch('handlers/auto_save_handler.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            console.log('Answers auto-saved');
        }
    })
    .catch(error => console.error('Auto-save error:', error));
}

// Initialize quiz navigation
document.addEventListener('DOMContentLoaded', function() {
    console.log('Page loaded - Total questions:', totalQuestions, 'Current question:', currentQuestion + 1);
    
    // Set up option click handlers
    document.querySelectorAll('.option-card').forEach(card => {
        card.addEventListener('click', function() {
            const radio = this.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
                updateNavigationButtons();
            }
        });
    });
    
    // Set up text answer handlers
    document.querySelectorAll('textarea[name^="text_answer"]').forEach(textarea => {
        textarea.addEventListener('input', updateNavigationButtons);
    });
    
    // Set up radio button handlers
    document.querySelectorAll('input[type="radio"]').forEach(radio => {
        radio.addEventListener('change', updateNavigationButtons);
    });
    
    // Force initial button state
    updateNavigationButtons();
    
    console.log('Quiz initialized - Current question:', currentQuestion + 1, 'Total questions:', totalQuestions);
    
    // Auto-save every 30 seconds
    setInterval(autoSaveAnswers, 30000);
});

// Handle quiz submission
document.getElementById('quizForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    if (!confirm('Are you sure you want to submit your quiz? You cannot change your answers after submission.')) {
        return;
    }
    
    const submitButton = document.getElementById('submitButton');
    const resetLoading = showLoading(submitButton);
    
    // Stop timer
    <?php if ($remaining_time !== null): ?>
    if (typeof timerInterval !== 'undefined') {
        clearInterval(timerInterval);
    }
    <?php endif; ?>
    
    fetch(this.action, {
        method: 'POST',
        body: new FormData(this)
    })
    .then(response => response.json())
    .then(data => {
        resetLoading();
        if (data.success) {
            window.location.href = `result.php?participant_id=${participantId}`;
        } else {
            alert(data.message || 'Failed to submit quiz. Please try again.');
        }
    })
    .catch(error => {
        resetLoading();
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
    });
});

// Prevent page refresh/navigation during quiz
window.addEventListener('beforeunload', function(e) {
    e.preventDefault();
    e.returnValue = 'Are you sure you want to leave? Your progress may be lost.';
});
</script>

<?php include 'partials/footer.php'; ?>