<?php
require_once 'config/db.php';
require_once 'config/functions.php';

require_login();

$question_id = (int)($_GET['id'] ?? 0);
$user_id = get_current_user_id();

// Get question details with quiz ownership verification
$question_query = "SELECT q.*, quiz.title as quiz_title, quiz.id as quiz_id
                   FROM questions q 
                   INNER JOIN quizzes quiz ON q.quiz_id = quiz.id
                   WHERE q.id = $question_id AND quiz.user_id = $user_id";

$question_result = mysqli_query($conn, $question_query);

if (mysqli_num_rows($question_result) === 0) {
    set_error_message('Question not found or access denied');
    header("Location: my_quizzes.php");
    exit;
}

$question = mysqli_fetch_assoc($question_result);
$quiz_id = $question['quiz_id'];

// Get options if it's an MCQ
$options = [];
if ($question['question_type'] === 'mcq') {
    $options_query = "SELECT * FROM options WHERE question_id = $question_id ORDER BY id";
    $options_result = mysqli_query($conn, $options_query);
    
    while ($option = mysqli_fetch_assoc($options_result)) {
        $options[] = $option;
    }
}

$page_title = 'Edit Question - ' . $question['quiz_title'];
?>

<?php include 'partials/header.php'; ?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-10 col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="bi bi-pencil me-2"></i>Edit Question
                    </h4>
                    <small>Quiz: <?php echo htmlspecialchars($question['quiz_title']); ?></small>
                </div>
                <div class="card-body p-4">
                    <form id="editQuestionForm" action="handlers/edit_question_handler.php" method="POST">
                        <input type="hidden" name="question_id" value="<?php echo $question_id; ?>">
                        <input type="hidden" name="quiz_id" value="<?php echo $quiz_id; ?>">
                        
                        <div class="mb-3">
                            <label for="question_text" class="form-label">Question Text *</label>
                            <textarea class="form-control" id="question_text" name="question_text" rows="3" 
                                      required placeholder="Enter your question here..." 
                                      data-label="Question text"><?php echo htmlspecialchars($question['question_text']); ?></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="question_type" class="form-label">Question Type</label>
                                <select class="form-select" id="question_type" name="question_type" onchange="toggleQuestionType()">
                                    <option value="mcq" <?php echo $question['question_type'] === 'mcq' ? 'selected' : ''; ?>>Multiple Choice (MCQ)</option>
                                    <option value="text" <?php echo $question['question_type'] === 'text' ? 'selected' : ''; ?>>Text Answer</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="points" class="form-label">Points</label>
                                <input type="number" class="form-control" id="points" name="points" 
                                       value="<?php echo $question['points']; ?>" min="1" max="100" required>
                            </div>
                        </div>

                        <!-- MCQ Options -->
                        <div id="mcqOptions" <?php echo $question['question_type'] !== 'mcq' ? 'style="display: none;"' : ''; ?>>
                            <label class="form-label">Answer Options *</label>
                            <div id="optionsContainer">
                                <?php if (!empty($options)): ?>
                                    <?php foreach ($options as $index => $option): ?>
                                        <div class="option-input mb-2">
                                            <div class="input-group">
                                                <div class="input-group-text">
                                                    <input type="radio" name="correct_option" value="<?php echo $index; ?>" 
                                                           <?php echo $option['is_correct'] ? 'checked' : ''; ?>>
                                                </div>
                                                <input type="text" class="form-control" name="options[]" 
                                                       placeholder="Option <?php echo $index + 1; ?>" 
                                                       value="<?php echo htmlspecialchars($option['option_text']); ?>" 
                                                       required>
                                                <button type="button" class="btn btn-outline-danger" 
                                                        onclick="removeOption(this)" <?php echo count($options) <= 2 ? 'disabled' : ''; ?>>
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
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
                                <?php endif; ?>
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
                                <i class="bi bi-check-lg me-2"></i>Update Question
                            </button>
                            <a href="add_questions.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-secondary">
                                <i class="bi bi-arrow-left me-2"></i>Back to Questions
                            </a>
                            <button type="button" class="btn btn-danger" onclick="deleteQuestion()">
                                <i class="bi bi-trash me-2"></i>Delete Question
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let optionCount = <?php echo count($options) > 0 ? count($options) : 2; ?>;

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

function deleteQuestion() {
    if (confirm('Are you sure you want to delete this question? This action cannot be undone.')) {
        window.location.href = `handlers/delete_question.php?id=<?php echo $question_id; ?>&quiz_id=<?php echo $quiz_id; ?>`;
    }
}

document.getElementById('editQuestionForm').addEventListener('submit', function(e) {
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
            alert('Question updated successfully!');
            window.location.href = `add_questions.php?quiz_id=<?php echo $quiz_id; ?>`;
        } else {
            alert(data.message || 'Failed to update question. Please try again.');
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
    updateRemoveButtons();
});
</script>

<?php include 'partials/footer.php'; ?>