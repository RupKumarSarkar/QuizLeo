<?php
require_once 'config/db.php';
require_once 'config/functions.php';

require_login();

$page_title = 'Profile';
$current_user = get_current_user_data();
?>

<?php include 'partials/header.php'; ?>

<div class="container py-5">
    <div class="row">
        <div class="col-md-4 mb-4">
            <!-- Profile Picture Card -->
            <div class="card">
                <div class="card-body text-center">
                    <?php if ($current_user['profile_pic']): ?>
                        <img src="uploads/<?php echo htmlspecialchars($current_user['profile_pic']); ?>" 
                             class="profile-avatar rounded-circle mb-3 border" alt="Profile Picture" 
                             style="width: 100px; height: 100px; object-fit: cover;">
                    <?php else: ?>
                        <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                             style="width: 100px; height: 100px;">
                            <i class="bi bi-person-fill text-muted" style="font-size: 3rem;"></i>
                        </div>
                    <?php endif; ?>
                    
                    <h5><?php echo htmlspecialchars($current_user['name']); ?></h5>
                    <p class="text-muted"><?php echo htmlspecialchars($current_user['email']); ?></p>
                    
                    <div class="mt-3">
                        <small class="text-muted">
                            <i class="bi bi-calendar me-1"></i>
                            Joined <?php echo format_datetime($current_user['created_at'], 'M Y'); ?>
                        </small>
                    </div>
                </div>
            </div>

            <!-- Profile Stats -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="bi bi-bar-chart me-2"></i>Statistics
                    </h6>
                </div>
                <div class="card-body profile-stats">
                    <?php
                    $user_id = get_current_user_id();
                    
                    // Get quiz count
                    $quiz_count_query = "SELECT COUNT(*) as count FROM quizzes WHERE user_id = $user_id";
                    $quiz_count_result = mysqli_query($conn, $quiz_count_query);
                    $quiz_count = mysqli_fetch_assoc($quiz_count_result)['count'];
                    
                    // Get participant count
                    $participants_query = "SELECT COUNT(DISTINCT p.id) as count 
                                           FROM participants p 
                                           INNER JOIN quizzes q ON p.quiz_id = q.id 
                                           WHERE q.user_id = $user_id";
                    $participants_result = mysqli_query($conn, $participants_query);
                    $participants_count = mysqli_fetch_assoc($participants_result)['count'];
                    ?>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span>Quizzes Created:</span>
                        <strong><?php echo $quiz_count; ?></strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Total Participants:</span>
                        <strong><?php echo $participants_count; ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <!-- Edit Profile Form -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-person-gear me-2"></i>Edit Profile
                    </h5>
                </div>
                <div class="card-body">
                    <form id="profileForm" class="profile-form" action="handlers/profile_handler.php" method="POST" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo htmlspecialchars($current_user['name']); ?>" 
                                       required data-label="Full Name">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($current_user['email']); ?>" 
                                       required data-label="Email">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="bio" class="form-label">Bio</label>
                            <textarea class="form-control" id="bio" name="bio" rows="4" 
                                      placeholder="Tell us about yourself"><?php echo htmlspecialchars($current_user['bio'] ?? ''); ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="profile_pic" class="form-label">Profile Picture</label>
                            <input type="file" class="form-control" id="profile_pic" name="profile_pic" 
                                   accept="image/*" data-preview="profilePreview">
                            <div class="form-text">Leave empty to keep current picture</div>
                            
                            <div class="mt-2">
                                <img id="profilePreview" class="profile-avatar rounded-circle border" 
                                     style="display: none; width: 80px; height: 80px; object-fit: cover;" alt="Preview">
                            </div>
                        </div>

                        <hr>

                        <h6 class="mb-3">Change Password (Optional)</h6>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" 
                                       placeholder="Leave empty to keep current password" minlength="6">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="confirm_new_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_new_password" 
                                       name="confirm_new_password" placeholder="Confirm new password">
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-2"></i>Update Profile
                            </button>
                            <a href="dashboard.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Account Actions -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="bi bi-gear me-2"></i>Account Actions
                    </h6>
                </div>
                <div class="card-body">
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="dashboard.php" class="btn btn-outline-primary">
                            <i class="bi bi-speedometer2 me-1"></i>Dashboard
                        </a>
                        <a href="my_quizzes.php" class="btn btn-outline-success">
                            <i class="bi bi-journal-text me-1"></i>My Quizzes
                        </a>
                        <a href="create_quiz.php" class="btn btn-outline-info">
                            <i class="bi bi-plus-circle me-1"></i>Create Quiz
                        </a>
                        <button type="button" class="btn btn-outline-danger" 
                                onclick="confirmAction('Are you sure you want to logout?', () => window.location.href = 'logout.php')">
                            <i class="bi bi-box-arrow-right me-1"></i>Logout
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('profileForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    // Validate password confirmation if new password is provided
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = document.getElementById('confirm_new_password').value;
    
    if (newPassword && newPassword !== confirmPassword) {
        alert('New passwords do not match');
        document.getElementById('confirm_new_password').classList.add('is-invalid');
        return;
    } else {
        document.getElementById('confirm_new_password').classList.remove('is-invalid');
    }
    
    // Custom validation for profile form
    const name = document.getElementById('name').value.trim();
    const email = document.getElementById('email').value.trim();
    
    if (!name) {
        alert('Full name is required');
        document.getElementById('name').focus();
        return;
    }
    
    if (!email) {
        alert('Email address is required');
        document.getElementById('email').focus();
        return;
    }
    
    // Validate email format
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        alert('Please enter a valid email address');
        document.getElementById('email').focus();
        return;
    }
    
    // Validate password length if provided
    if (newPassword && newPassword.length < 6) {
        alert('New password must be at least 6 characters long');
        document.getElementById('new_password').focus();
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
            alert('Profile updated successfully!');
            window.location.reload();
        } else {
            alert(data.message || 'Profile update failed. Please try again.');
        }
    })
    .catch(error => {
        resetLoading();
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
    });
});

// Profile picture preview
document.getElementById('profile_pic').addEventListener('change', function(e) {
    const file = e.target.files[0];
    const preview = document.getElementById('profilePreview');
    
    if (file) {
        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (!allowedTypes.includes(file.type)) {
            alert('Please select a valid image file (JPEG, PNG, or GIF)');
            this.value = '';
            preview.style.display = 'none';
            return;
        }
        
        // Validate file size (max 5MB)
        if (file.size > 5 * 1024 * 1024) {
            alert('File size must be less than 5MB');
            this.value = '';
            preview.style.display = 'none';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    } else {
        preview.style.display = 'none';
    }
});

// Real-time validation feedback
document.getElementById('name').addEventListener('input', function() {
    if (this.value.trim()) {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
    } else {
        this.classList.remove('is-valid');
    }
});

document.getElementById('email').addEventListener('input', function() {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (this.value.trim() && emailRegex.test(this.value)) {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
    } else {
        this.classList.remove('is-valid');
    }
});

document.getElementById('new_password').addEventListener('input', function() {
    if (this.value.length >= 6 || this.value === '') {
        this.classList.remove('is-invalid');
        if (this.value.length >= 6) {
            this.classList.add('is-valid');
        }
    } else {
        this.classList.add('is-invalid');
        this.classList.remove('is-valid');
    }
    
    // Check confirm password match
    const confirmPassword = document.getElementById('confirm_new_password');
    if (confirmPassword.value && confirmPassword.value !== this.value) {
        confirmPassword.classList.add('is-invalid');
        confirmPassword.classList.remove('is-valid');
    } else if (confirmPassword.value === this.value && this.value !== '') {
        confirmPassword.classList.remove('is-invalid');
        confirmPassword.classList.add('is-valid');
    }
});

document.getElementById('confirm_new_password').addEventListener('input', function() {
    const newPassword = document.getElementById('new_password').value;
    if (this.value === newPassword && newPassword !== '') {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
    } else if (this.value !== newPassword && this.value !== '') {
        this.classList.add('is-invalid');
        this.classList.remove('is-valid');
    } else {
        this.classList.remove('is-invalid', 'is-valid');
    }
});
</script>

<?php include 'partials/footer.php'; ?>