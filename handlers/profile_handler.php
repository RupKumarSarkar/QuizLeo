<?php
require_once '../config/db.php';
require_once '../config/functions.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$user_id = get_current_user_id();
$name = sanitize_input($_POST['name'] ?? '');
$email = sanitize_input($_POST['email'] ?? '');
$bio = sanitize_input($_POST['bio'] ?? '');
$new_password = $_POST['new_password'] ?? '';
$confirm_new_password = $_POST['confirm_new_password'] ?? '';

// Validate inputs
if (empty($name) || empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Name and email are required']);
    exit;
}

if (!validate_email($email)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit;
}

// Check if email is already taken by another user
$email_escaped = escape_string($email);
$check_email_query = "SELECT id FROM users WHERE email = '$email_escaped' AND id != $user_id";
$check_email_result = mysqli_query($conn, $check_email_query);

if (mysqli_num_rows($check_email_result) > 0) {
    echo json_encode(['success' => false, 'message' => 'Email already taken by another user']);
    exit;
}

// Handle password change
$password_update = '';
if (!empty($new_password)) {
    if (strlen($new_password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters long']);
        exit;
    }
    
    if ($new_password !== $confirm_new_password) {
        echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
        exit;
    }
    
    $password_hash = hash_password($new_password);
    $password_update = ", password_hash = '$password_hash'";
}

// Handle profile picture upload
$profile_pic_update = '';
if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
    // Validate file size (5MB max)
    if ($_FILES['profile_pic']['size'] > 5 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'Profile picture must be less than 5MB']);
        exit;
    }
    
    // Get current profile pic to delete later
    $current_pic_query = "SELECT profile_pic FROM users WHERE id = $user_id";
    $current_pic_result = mysqli_query($conn, $current_pic_query);
    $current_pic_row = mysqli_fetch_assoc($current_pic_result);
    $current_pic = $current_pic_row ? $current_pic_row['profile_pic'] : null;
    
    $profile_pic_filename = handle_file_upload($_FILES['profile_pic'], '../uploads/');
    if (!$profile_pic_filename) {
        echo json_encode(['success' => false, 'message' => 'Failed to upload profile picture. Please ensure it is a valid image file.']);
        exit;
    }
    
    $profile_pic_update = ", profile_pic = '" . escape_string($profile_pic_filename) . "'";
    
    // Delete old profile picture (but not if it's the default or doesn't exist)
    if ($current_pic && file_exists('../uploads/' . $current_pic)) {
        unlink('../uploads/' . $current_pic);
    }
}

// Update user
$name_escaped = escape_string($name);
$bio_escaped = escape_string($bio);

$update_query = "UPDATE users SET 
                 name = '$name_escaped', 
                 email = '$email_escaped', 
                 bio = '$bio_escaped'
                 $password_update
                 $profile_pic_update
                 WHERE id = $user_id";

if (mysqli_query($conn, $update_query)) {
    // Update session data
    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;
    
    echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Profile update failed. Please try again.']);
}
?>