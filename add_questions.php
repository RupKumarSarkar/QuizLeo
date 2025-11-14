<?php
require_once 'config/db.php';
require_once 'config/functions.php';

require_login();

$quiz_id = (int)($_GET['quiz_id'] ?? 0);
$user_id = get_current_user_id();

// Verify quiz ownership
$quiz_query = "SELECT * FROM quizzes WHERE id = $quiz_id AND user_id = $user_id";
$quiz_result = mysqli_query($conn, $quiz_query);

if (mysqli_num_rows($quiz_result) === 0) {
    set_error_message('Quiz not found or access denied');
    header("Location: my_quizzes.php");
    exit;
}

$quiz = mysqli_fetch_assoc($quiz_result);

// Get existing questions
$questions_query = "SELECT * FROM questions WHERE quiz_id = $quiz_id ORDER BY id ASC";
$questions_result = mysqli_query($conn, $questions_query);

$page_title = 'Add Questions - ' . $quiz['title'];
?>

<?php include 'partials/header.php'; ?>

<div class="container py-4">
    <div class="row">
        <!-- Quiz Info Sidebar -->
        <div class="col-md-4 mb-4">
            <div class="card sticky-top" style="top: 100px;">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="bi bi-journal-text me-2"></i>Quiz Information
                    </h6>
                </div>
                <div class="card-body">
                    <h6><?php echo htmlspecialchars($quiz['title']); ?></h6>
                    <?php if ($quiz['description']): ?>
                        <p class="text-muted small"><?php echo htmlspecialchars($quiz['description']); ?></p>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <?php 
                        $questions_count = mysqli_num_rows($questions_result);
                        mysqli_data_seek($questions_result, 0); // Reset pointer
                        ?>
                        <div class="d-flex justify-content-between">
                            <span>Questions:</span>
                            <strong><?php echo $questions_count; ?></strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Duration:</span>
                            <strong><?php echo $quiz['duration_minutes'] ? $quiz['duration_minutes'] . ' min' : 'Unlimited'; ?></strong>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <a href="preview_quiz.php?id=<?php echo $quiz_id; ?>" class="btn btn-outline-info btn-sm">
                            <i class="bi bi-eye me-1"></i>Preview Quiz
                        </a>
                        <a href="my_quizzes.php" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-arrow-left me-1"></i>Back to My Quizzes
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-md-8">
            <!-- Add Question Form -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-plus-circle me-2"></i>Add New Question
                    </h5>
                </div>
                <div class="card-body">
                    <form id="addQuestionForm" action="handlers/add_question_handler.php" method="POST">
                        <input type="hidden" name="quiz_id" value="<?php echo $quiz_id; ?>">
                        
                        <div class="mb-3">
                            <label for="question_text" class="form-label">Question Text *</label>
                            <textarea class="form-control" id="question_text" name="question_text" rows="3" 
                                      required placeholder="Enter your question here..." data-label="Question text"></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="question_type" class="form-label">Question Type</label>
                                <select class="form-select" id="question_type" name="question_type" onchange="toggleQuestionType()">
                                    <option value="mcq">Multiple Choice (MCQ)</option>
                                    <option value="text">Text Answer</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="points" class="form-label">Points</label>
                                <input type="number" class="form-control" id="points" name="points" 
                                       value="1" min="1" max="100" required>
                            </div>
                        </div>

                        <!-- MCQ Options -->
                        <div id="mcqOptions">
                            <label class="form-label">Answer Options *</label>
                            <div id="optionsContainer">
                                <div class="option-input mb-2">
                                    <div class="input-group">
                                        <div class="input-group-text">
                                            <input type="radio" name="correct_option" value="0" checked>
                                        </div>
                                        <input type="text" class="form-control" name="options[]" 
                                               placeholder="Option 1" required>
                                        <button type="button" class="btn btn-outline-danger" onclick="removeOption(this)" disabled>
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="option-input mb-2">
                                    <div class="input-group">
                                        <div class="input-group-text">
                                            <input type="radio" name="correct_option" value="1">
                                        </div>
                                        <input type="text" class="form-control" name="options[]" 
                                               placeholder="Option 2" required>
                                        <button type="button" class="btn btn-outline-danger" onclick="removeOption(this)">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <button type="button" class="btn btn-outline-primary btn-sm" onclick="addOption()">
                                    <i class="bi bi-plus me-1"></i>Add Option
                                </button>
                                <div class="form-text">Select the correct answer by clicking the radio button</div>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-plus-circle me-2"></i>Add Question
                            </button>
                            <button type="button" class="btn btn-secondary" onclick="resetForm()">
                                <i class="bi bi-arrow-clockwise me-2"></i>Reset
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Existing Questions -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-list-ol me-2"></i>Questions (<?php echo $questions_count; ?>)
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($questions_count > 0): ?>
                        <?php $question_number = 1; ?>
                        <?php while ($question = mysqli_fetch_assoc($questions_result)): ?>
                            <div class="card question-card mb-3">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div class="question-number"><?php echo $question_number; ?></div>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" 
                                                    data-bs-toggle="dropdown">
                                                <i class="bi bi-three-dots"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="edit_question.php?id=<?php echo $question['id']; ?>">
                                                    <i class="bi bi-pencil me-2"></i>Edit
                                                </a></li>
                                                <li><a class="dropdown-item text-danger" href="#" 
                                                       onclick="confirmAction('Are you sure you want to delete this question?', 
                                                               () => window.location.href='handlers/delete_question.php?id=<?php echo $question['id']; ?>&quiz_id=<?php echo $quiz_id; ?>')">
                                                    <i class="bi bi-trash me-2"></i>Delete
                                                </a></li>
                                            </ul>
                                        </div>
                                    </div>
                                    
                                    <h6><?php echo htmlspecialchars($question['question_text']); ?></h6>
                                    
                                    <div class="mb-2">
                                        <span class="badge bg-<?php echo $question['question_type'] === 'mcq' ? 'primary' : 'info'; ?> me-2">
                                            <?php echo $question['question_type'] === 'mcq' ? 'Multiple Choice' : 'Text Answer'; ?>
                                        </span>
                                        <span class="badge bg-success">
                                            <?php echo $question['points']; ?> point<?php echo $question['points'] > 1 ? 's' : ''; ?>
                                        </span>
                                    </div>

                                    <?php if ($question['question_type'] === 'mcq'): ?>
                                        <?php
                                        $options_query = "SELECT * FROM options WHERE question_id = " . $question['id'] . " ORDER BY id";
                                        $options_result = mysqli_query($conn, $options_query);
                                        ?>
                                        <div class="mt-3">
                                            <small class="text-muted fw-bold">Answer Options:</small>
                                            <ul class="list-unstyled mt-2">
                                                <?php while ($option = mysqli_fetch_assoc($options_result)): ?>
                                                    <li class="mb-1">
                                                        <?php if ($option['is_correct']): ?>
                                                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                                                        <?php else: ?>
                                                            <i class="bi bi-circle text-muted me-2"></i>
                                                        <?php endif; ?>
                                                        <?php echo htmlspecialchars($option['option_text']); ?>
                                                    </li>
                                                <?php endwhile; ?>
                                            </ul>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php $question_number++; ?>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="bi bi-question-circle display-4 text-muted"></i>
                            <p class="text-muted mt-3">No questions added yet. Add your first question above!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let optionCount = 2;

function toggleQuestionType() {
    const questionType = document.getElementById('question_type').value;
    const mcqOptions = document.getElementById('mcqOptions');
    
    if (questionType === 'mcq') {
        mcqOptions.style.display = 'block';
        // Make options required
        document.querySelectorAll('input[name="options[]"]').forEach(input => {
            input.required = true;
        });
    } else {
        mcqOptions.style.display = 'none';
        // Remove required attribute from options
        document.querySelectorAll('input[name="options[]"]').forEach(input => {
            input.required = false;
        });
    }
}

function addOption() {
    const container = document.getElementById('optionsContainer');
    const newOption = document.createElement('div');
    newOption.className = 'option-input mb-2';
    newOption.innerHTML = `
        <div class="input-group">
            <div class="input-group-text">
                <input type="radio" name="correct_option" value="${optionCount}">
            </div>
            <input type="text" class="form-control" name="options[]" 
                   placeholder="Option ${optionCount + 1}" required>
            <button type="button" class="btn btn-outline-danger" onclick="removeOption(this)">
                <i class="bi bi-trash"></i>
            </button>
        </div>
    `;
    container.appendChild(newOption);
    optionCount++;
    updateRemoveButtons();
}

function removeOption(button) {
    button.closest('.option-input').remove();
    updateOptionNumbers();
    updateRemoveButtons();
}

function updateOptionNumbers() {
    const options = document.querySelectorAll('.option-input');
    options.forEach((option, index) => {
        const input = option.querySelector('input[type="text"]');
        const radio = option.querySelector('input[type="radio"]');
        input.placeholder = `Option ${index + 1}`;
        radio.value = index;
    });
    optionCount = options.length;
}

function updateRemoveButtons() {
    const removeButtons = document.querySelectorAll('.option-input button');
    removeButtons.forEach((button, index) => {
        button.disabled = removeButtons.length <= 2;
    });
}

function resetForm() {
    document.getElementById('addQuestionForm').reset();
    const container = document.getElementById('optionsContainer');
    container.innerHTML = `
        <div class="option-input mb-2">
            <div class="input-group">
                <div class="input-group-text">
                    <input type="radio" name="correct_option" value="0" checked>
                </div>
                <input type="text" class="form-control" name="options[]" 
                       placeholder="Option 1" required>
                <button type="button" class="btn btn-outline-danger" onclick="removeOption(this)" disabled>
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        </div>
        <div class="option-input mb-2">
            <div class="input-group">
                <div class="input-group-text">
                    <input type="radio" name="correct_option" value="1">
                </div>
                <input type="text" class="form-control" name="options[]" 
                       placeholder="Option 2" required>
                <button type="button" class="btn btn-outline-danger" onclick="removeOption(this)">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        </div>
    `;
    optionCount = 2;
    toggleQuestionType();
}

document.getElementById('addQuestionForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const questionType = document.getElementById('question_type').value;
    
    // Validate MCQ options
    if (questionType === 'mcq') {
        const options = document.querySelectorAll('input[name="options[]"]');
        const correctOption = document.querySelector('input[name="correct_option"]:checked');
        
        if (options.length < 2) {
            alert('Please add at least 2 options for multiple choice questions');
            return;
        }
        
        if (!correctOption) {
            alert('Please select the correct answer');
            return;
        }
        
        // Check if all options have text
        let emptyOptions = 0;
        options.forEach(option => {
            if (!option.value.trim()) {
                emptyOptions++;
            }
        });
        
        if (emptyOptions > 0) {
            alert('Please fill in all option texts');
            return;
        }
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
            alert('Question added successfully!');
            window.location.reload();
        } else {
            alert(data.message || 'Failed to add question. Please try again.');
        }
    })
    .catch(error => {
        resetLoading();
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
    });
});

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    toggleQuestionType();
});
</script>

<?php include 'partials/footer.php'; ?>