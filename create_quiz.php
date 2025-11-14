<?php
require_once 'config/db.php';
require_once 'config/functions.php';

require_login();

$page_title = 'Create Quiz';
?>

<?php include 'partials/header.php'; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-10 col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="bi bi-plus-circle me-2"></i>Create New Quiz
                    </h4>
                </div>
                <div class="card-body p-4">
                    <form id="createQuizForm" action="handlers/create_quiz_handler.php" method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="title" class="form-label">Quiz Title *</label>
                                <input type="text" class="form-control" id="title" name="title" required 
                                       placeholder="Enter quiz title" data-label="Title">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="duration_minutes" class="form-label">Duration (Minutes)</label>
                                <input type="number" class="form-control" id="duration_minutes" name="duration_minutes" 
                                       placeholder="e.g., 30" min="1" max="999">
                                <div class="form-text">Leave empty for unlimited time</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3" 
                                      placeholder="Brief description of your quiz"></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="start_time" class="form-label">Start Time</label>
                                <input type="datetime-local" class="form-control" id="start_time" name="start_time">
                                <div class="form-text">Leave empty to start immediately</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="end_time" class="form-label">End Time</label>
                                <input type="datetime-local" class="form-control" id="end_time" name="end_time">
                                <div class="form-text">Leave empty for no end time</div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password Protection</label>
                                <input type="text" class="form-control" id="password" name="password" 
                                       placeholder="Optional password">
                                <div class="form-text">Leave empty for no password</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="is_public" class="form-label">Visibility</label>
                                <select class="form-select" id="is_public" name="is_public">
                                    <option value="1">Public (appears in browse list)</option>
                                    <option value="0">Private (direct link only)</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="answer_visibility" class="form-label">Answer Visibility</label>
                                <select class="form-select" id="answer_visibility" name="answer_visibility">
                                    <option value="never">Never show answers</option>
                                    <option value="immediate">Show immediately after submission</option>
                                    <option value="after_end">Show after quiz ends</option>
                                    <option value="specific_time">Show at specific time</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="leaderboard_visibility" class="form-label">Leaderboard Visibility</label>
                                <select class="form-select" id="leaderboard_visibility" name="leaderboard_visibility">
                                    <option value="never">Never show leaderboard</option>
                                    <option value="always">Always show</option>
                                    <option value="immediate">Show immediately after submission</option>
                                    <option value="after_end">Show after quiz ends</option>
                                    <option value="specific_time">Show at specific time</option>
                                </select>
                            </div>
                        </div>

                        <div class="row" id="specific_times" style="display: none;">
                            <div class="col-md-6 mb-3">
                                <label for="answer_release_time" class="form-label">Answer Release Time</label>
                                <input type="datetime-local" class="form-control" id="answer_release_time" 
                                       name="answer_release_time">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="leaderboard_release_time" class="form-label">Leaderboard Release Time</label>
                                <input type="datetime-local" class="form-control" id="leaderboard_release_time" 
                                       name="leaderboard_release_time">
                            </div>
                        </div>

                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-2"></i>
                            <strong>Next Step:</strong> After creating the quiz, you'll be able to add questions and configure options.
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-2"></i>Create Quiz
                            </button>
                            <a href="dashboard.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left me-2"></i>Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Show/hide specific time inputs based on visibility settings
document.addEventListener('change', function(e) {
    if (e.target.id === 'answer_visibility' || e.target.id === 'leaderboard_visibility') {
        const answerVisibility = document.getElementById('answer_visibility').value;
        const leaderboardVisibility = document.getElementById('leaderboard_visibility').value;
        const specificTimesDiv = document.getElementById('specific_times');
        
        if (answerVisibility === 'specific_time' || leaderboardVisibility === 'specific_time') {
            specificTimesDiv.style.display = 'block';
        } else {
            specificTimesDiv.style.display = 'none';
        }
    }
});

document.getElementById('createQuizForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const validation = validateForm('createQuizForm');
    if (!validation.isValid) {
        alert('Please fill in all required fields');
        return;
    }
    
    // Validate date/time logic
    const startTime = document.getElementById('start_time').value;
    const endTime = document.getElementById('end_time').value;
    
    if (startTime && endTime && new Date(startTime) >= new Date(endTime)) {
        alert('End time must be after start time');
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
            alert('Quiz created successfully!');
            window.location.href = `add_questions.php?quiz_id=${data.quiz_id}`;
        } else {
            alert(data.message || 'Quiz creation failed. Please try again.');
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