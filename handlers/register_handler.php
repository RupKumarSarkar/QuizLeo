<?php
require_once '../config/db.php';
require_once '../config/functions.php';

header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$name = sanitize_input($_POST['name'] ?? '');
$email = sanitize_input($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';
$bio = sanitize_input($_POST['bio'] ?? '');

// Validate inputs
if (empty($name) || empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Name, email, and password are required']);
    exit;
}

if (!validate_email($email)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit;
}

if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters long']);
    exit;
}

if ($password !== $confirm_password) {
    echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
    exit;
}

// Check if email already exists
$email_escaped = escape_string($email);
$check_query = "SELECT id FROM users WHERE email = '$email_escaped'";
$check_result = mysqli_query($conn, $check_query);

if (mysqli_num_rows($check_result) > 0) {
    echo json_encode(['success' => false, 'message' => 'Email already registered']);
    exit;
}

// Handle profile picture upload
$profile_pic_filename = null;
if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
    $profile_pic_filename = handle_file_upload($_FILES['profile_pic'], '../uploads/');
    if (!$profile_pic_filename) {
        echo json_encode(['success' => false, 'message' => 'Failed to upload profile picture. Please try without image or check file format.']);
        exit;
    }
}

// Create user
$name_escaped = escape_string($name);
$bio_escaped = escape_string($bio);
$password_hash = hash_password($password);

$insert_query = "INSERT INTO users (name, email, password_hash, bio, profile_pic) 
                 VALUES ('$name_escaped', '$email_escaped', '$password_hash', '$bio_escaped', " . 
                 ($profile_pic_filename ? "'$profile_pic_filename'" : 'NULL') . ")";

if (mysqli_query($conn, $insert_query)) {
    echo json_encode(['success' => true, 'message' => 'Registration successful']);
} else {
    // If user creation failed and profile pic was uploaded, delete it
    if ($profile_pic_filename && file_exists('../uploads/' . $profile_pic_filename)) {
        unlink('../uploads/' . $profile_pic_filename);
    }
    $error_message = mysqli_error($conn);
    echo json_encode(['success' => false, 'message' => 'Registration failed: ' . $error_message]);
}
?>