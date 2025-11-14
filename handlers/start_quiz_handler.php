<?php
require_once '../config/db.php';
require_once '../config/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$quiz_id = (int)($_POST['quiz_id'] ?? 0);
$participant_name = sanitize_input($_POST['participant_name'] ?? '');
$participant_email = sanitize_input($_POST['participant_email'] ?? '');

// Validate inputs
if (empty($participant_name)) {
    echo json_encode(['success' => false, 'message' => 'Name is required']);
    exit;
}

if (!empty($participant_email) && !validate_email($participant_email)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit;
}

// Verify quiz exists and is active
$quiz_query = "SELECT * FROM quizzes WHERE id = $quiz_id AND is_public = 1";
$quiz_result = mysqli_query($conn, $quiz_query);

if (mysqli_num_rows($quiz_result) === 0) {
    echo json_encode(['success' => false, 'message' => 'Quiz not found or not available']);
    exit;
}

$quiz = mysqli_fetch_assoc($quiz_result);

// Check password protection if required
if (!empty($quiz['password'])) {
    session_start();
    if (!isset($_SESSION['quiz_' . $quiz_id . '_password_verified']) || 
        $_SESSION['quiz_' . $quiz_id . '_password_verified'] !== true) {
        echo json_encode(['success' => false, 'message' => 'Password verification required']);
        exit;
    }
}

// Check if quiz is active
$now = time();
$start_time = $quiz['start_time'] ? strtotime($quiz['start_time']) : null;
$end_time = $quiz['end_time'] ? strtotime($quiz['end_time']) : null;

if ($start_time && $start_time > $now) {
    echo json_encode(['success' => false, 'message' => 'Quiz has not started yet']);
    exit;
}

if ($end_time && $end_time < $now) {
    echo json_encode(['success' => false, 'message' => 'Quiz has ended']);
    exit;
}

// Check if quiz has questions
$questions_count_query = "SELECT COUNT(*) as count FROM questions WHERE quiz_id = $quiz_id";
$questions_count_result = mysqli_query($conn, $questions_count_query);
$questions_count = mysqli_fetch_assoc($questions_count_result)['count'];

if ($questions_count === 0) {
    echo json_encode(['success' => false, 'message' => 'This quiz has no questions yet']);
    exit;
}

// Check if user already participated (by name/email to prevent duplicates)
session_start();
$name_check = "SELECT id, finished_at FROM participants WHERE quiz_id = $quiz_id AND name = '" . escape_string($participant_name) . "'";
$name_result = mysqli_query($conn, $name_check);

if (mysqli_num_rows($name_result) > 0) {
    $existing = mysqli_fetch_assoc($name_result);
    if ($existing['finished_at']) {
        echo json_encode(['success' => false, 'message' => 'You have already completed this quiz']);
        exit;
    } else {
        // Redirect to existing incomplete attempt
        echo json_encode(['success' => true, 'participant_id' => $existing['id']]);
        exit;
    }
}

// Check email duplicate if provided
if (!empty($participant_email)) {
    $email_check = "SELECT id, finished_at FROM participants WHERE quiz_id = $quiz_id AND email = '" . escape_string($participant_email) . "'";
    $email_result = mysqli_query($conn, $email_check);
    
    if (mysqli_num_rows($email_result) > 0) {
        $existing = mysqli_fetch_assoc($email_result);
        if ($existing['finished_at']) {
            echo json_encode(['success' => false, 'message' => 'A user with this email has already completed this quiz']);
            exit;
        } else {
            // Redirect to existing incomplete attempt
            echo json_encode(['success' => true, 'participant_id' => $existing['id']]);
            exit;
        }
    }
}

// Handle photo upload
$photo_filename = null;
if (isset($_FILES['participant_photo']) && $_FILES['participant_photo']['error'] === UPLOAD_ERR_OK) {
    $photo_filename = handle_file_upload($_FILES['participant_photo'], '../uploads/');
    if (!$photo_filename) {
        echo json_encode(['success' => false, 'message' => 'Failed to upload photo']);
        exit;
    }
}

// Get total score for the quiz
$total_score_query = "SELECT SUM(points) as total_score FROM questions WHERE quiz_id = $quiz_id";
$total_score_result = mysqli_query($conn, $total_score_query);
$total_score = mysqli_fetch_assoc($total_score_result)['total_score'] ?? 0;

// Create participant record
$name_escaped = escape_string($participant_name);
$email_escaped = empty($participant_email) ? 'NULL' : "'" . escape_string($participant_email) . "'";
$photo_escaped = empty($photo_filename) ? 'NULL' : "'" . $photo_filename . "'";

$insert_participant_query = "INSERT INTO participants (quiz_id, name, email, photo, total_score) 
                            VALUES ($quiz_id, '$name_escaped', $email_escaped, $photo_escaped, $total_score)";

if (mysqli_query($conn, $insert_participant_query)) {
    $participant_id = mysqli_insert_id($conn);
    echo json_encode([
        'success' => true, 
        'message' => 'Quiz started successfully',
        'participant_id' => $participant_id
    ]);
} else {
    // If participant creation failed and photo was uploaded, delete it
    if ($photo_filename && file_exists('../uploads/' . $photo_filename)) {
        unlink('../uploads/' . $photo_filename);
    }
    echo json_encode(['success' => false, 'message' => 'Failed to start quiz. Please try again.']);
}
?>