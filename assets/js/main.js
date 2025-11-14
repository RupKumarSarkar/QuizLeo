// Quiz Leo JavaScript Functions

// Quiz Timer
class QuizTimer {
    constructor(duration, elementId, onTimeUp = null) {
        this.duration = duration; // in seconds
        this.remaining = duration;
        this.elementId = elementId;
        this.onTimeUp = onTimeUp;
        this.interval = null;
        this.isRunning = false;
    }
    
    start() {
        if (this.isRunning) return;
        
        this.isRunning = true;
        this.interval = setInterval(() => {
            this.remaining--;
            this.updateDisplay();
            
            if (this.remaining <= 0) {
                this.stop();
                if (this.onTimeUp) {
                    this.onTimeUp();
                }
            }
        }, 1000);
    }
    
    stop() {
        if (this.interval) {
            clearInterval(this.interval);
            this.interval = null;
        }
        this.isRunning = false;
    }
    
    updateDisplay() {
        const element = document.getElementById(this.elementId);
        if (!element) return;
        
        const hours = Math.floor(this.remaining / 3600);
        const minutes = Math.floor((this.remaining % 3600) / 60);
        const seconds = this.remaining % 60;
        
        let timeString = '';
        if (hours > 0) {
            timeString = `${hours.toString().padStart(2, '0')}:`;
        }
        timeString += `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
        
        element.textContent = timeString;
        
        // Change color when time is running low
        const timerCard = element.closest('.card');
        if (timerCard) {
            if (this.remaining <= 300) { // 5 minutes
                timerCard.className = timerCard.className.replace('bg-primary', 'bg-danger');
            } else if (this.remaining <= 600) { // 10 minutes
                timerCard.className = timerCard.className.replace('bg-primary', 'bg-warning');
            }
        }
    }
    
    getRemainingTime() {
        return this.remaining;
    }
}

// Quiz Navigation
function initializeQuizNavigation() {
    // Handle option selection
    document.querySelectorAll('.option-card').forEach(card => {
        card.addEventListener('click', function() {
            const questionId = this.dataset.questionId;
            const radioButton = this.querySelector('input[type="radio"]');
            
            // Remove selected class from all options of this question
            document.querySelectorAll(`[data-question-id="${questionId}"]`).forEach(option => {
                option.classList.remove('selected');
            });
            
            // Add selected class to clicked option
            this.classList.add('selected');
            radioButton.checked = true;
            
            // Enable next button or submit button
            updateNavigationButtons();
        });
    });
    
    // Handle text answer input
    document.querySelectorAll('textarea[name^="text_answer"]').forEach(textarea => {
        textarea.addEventListener('input', updateNavigationButtons);
    });
}

function updateNavigationButtons() {
    const nextButton = document.getElementById('nextButton');
    const submitButton = document.getElementById('submitButton');
    
    // Check if current question is answered
    const currentQuestion = document.querySelector('.question-card:not(.d-none)');
    if (!currentQuestion) return;
    
    const questionId = currentQuestion.dataset.questionId;
    const isAnswered = checkIfQuestionAnswered(questionId);
    
    if (nextButton) {
        nextButton.disabled = !isAnswered;
    }
    if (submitButton) {
        submitButton.disabled = !isAnswered;
    }
}

function checkIfQuestionAnswered(questionId) {
    // Check MCQ
    const mcqAnswer = document.querySelector(`input[name="mcq_answer[${questionId}]"]:checked`);
    if (mcqAnswer) return true;
    
    // Check text answer
    const textAnswer = document.querySelector(`textarea[name="text_answer[${questionId}]"]`);
    if (textAnswer && textAnswer.value.trim()) return true;
    
    return false;
}

// Auto-save answers
function initializeAutoSave() {
    let saveTimeout;
    
    function saveAnswers() {
        const formData = new FormData(document.getElementById('quizForm'));
        
        fetch('handlers/save_answers.php', {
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
    
    // Auto-save on input change
    document.addEventListener('change', function(e) {
        if (e.target.matches('input[type="radio"], textarea')) {
            clearTimeout(saveTimeout);
            saveTimeout = setTimeout(saveAnswers, 2000);
        }
    });
}

// Form validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;
    
    let isValid = true;
    const errors = [];
    
    // Validate required fields
    form.querySelectorAll('[required]').forEach(field => {
        if (!field.value.trim()) {
            isValid = false;
            field.classList.add('is-invalid');
            errors.push(`${field.dataset.label || field.name} is required`);
        } else {
            field.classList.remove('is-invalid');
            field.classList.add('is-valid');
        }
    });
    
    // Validate email fields
    form.querySelectorAll('input[type="email"]').forEach(field => {
        if (field.value && !validateEmail(field.value)) {
            isValid = false;
            field.classList.add('is-invalid');
            errors.push('Please enter a valid email address');
        }
    });
    
    // Validate password confirmation
    const password = form.querySelector('input[name="password"]');
    const confirmPassword = form.querySelector('input[name="confirm_password"]');
    
    if (password && confirmPassword) {
        if (password.value !== confirmPassword.value) {
            isValid = false;
            confirmPassword.classList.add('is-invalid');
            errors.push('Passwords do not match');
        }
    }
    
    return { isValid, errors };
}

function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// File upload preview
function initializeFileUpload() {
    document.querySelectorAll('input[type="file"]').forEach(input => {
        input.addEventListener('change', function() {
            const file = this.files[0];
            const preview = document.getElementById(this.dataset.preview);
            
            if (file && preview) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    if (preview.tagName === 'IMG') {
                        preview.src = e.target.result;
                        preview.style.display = 'block';
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    });
}

// Confirmation dialogs
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

// Show loading spinner
function showLoading(button) {
    const originalText = button.innerHTML;
    button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Loading...';
    button.disabled = true;
    
    return function() {
        button.innerHTML = originalText;
        button.disabled = false;
    };
}

// Initialize everything when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Initialize components
    initializeQuizNavigation();
    initializeFileUpload();
    
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Initialize popovers
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function(popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
    
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        document.querySelectorAll('.alert').forEach(alert => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);
});