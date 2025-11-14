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
$title = sanitize_input($_POST['title'] ?? '');
$description = sanitize_input($_POST['description'] ?? '');
$start_time = $_POST['start_time'] ?? null;
$end_time = $_POST['end_time'] ?? null;
$duration_minutes = (int)($_POST['duration_minutes'] ?? 0);
$password = sanitize_input($_POST['password'] ?? '');
$is_public = (int)($_POST['is_public'] ?? 1);
$answer_visibility = sanitize_input($_POST['answer_visibility'] ?? 'never');
$leaderboard_visibility = sanitize_input($_POST['leaderboard_visibility'] ?? 'never');
$answer_release_time = $_POST['answer_release_time'] ?? null;
$leaderboard_release_time = $_POST['leaderboard_release_time'] ?? null;

// Validate inputs
if (empty($title)) {
    echo json_encode(['success' => false, 'message' => 'Quiz title is required']);
    exit;
}

// Validate visibility settings
$valid_visibility = ['immediate', 'after_end', 'specific_time', 'never'];
$valid_leaderboard = ['always', 'immediate', 'after_end', 'specific_time', 'never'];

if (!in_array($answer_visibility, $valid_visibility)) {
    echo json_encode(['success' => false, 'message' => 'Invalid answer visibility setting']);
    exit;
}

if (!in_array($leaderboard_visibility, $valid_leaderboard)) {
    echo json_encode(['success' => false, 'message' => 'Invalid leaderboard visibility setting']);
    exit;
}

// Validate dates
if ($start_time && $end_time && strtotime($start_time) >= strtotime($end_time)) {
    echo json_encode(['success' => false, 'message' => 'End time must be after start time']);
    exit;
}

// Prepare values
$title_escaped = escape_string($title);
$description_escaped = escape_string($description);
$password_escaped = empty($password) ? 'NULL' : "'" . escape_string($password) . "'";
$start_time_escaped = empty($start_time) ? 'NULL' : "'" . escape_string($start_time) . "'";
$end_time_escaped = empty($end_time) ? 'NULL' : "'" . escape_string($end_time) . "'";
$duration_escaped = $duration_minutes > 0 ? $duration_minutes : 'NULL';
$answer_release_escaped = empty($answer_release_time) ? 'NULL' : "'" . escape_string($answer_release_time) . "'";
$leaderboard_release_escaped = empty($leaderboard_release_time) ? 'NULL' : "'" . escape_string($leaderboard_release_time) . "'";

// Create quiz
$insert_query = "INSERT INTO quizzes (
    user_id, title, description, start_time, end_time, 
    duration_minutes, password, is_public, answer_visibility, 
    leaderboard_visibility, answer_release_time, leaderboard_release_time
) VALUES (
    $user_id, '$title_escaped', '$description_escaped', $start_time_escaped, $end_time_escaped,
    $duration_escaped, $password_escaped, $is_public, '$answer_visibility',
    '$leaderboard_visibility', $answer_release_escaped, $leaderboard_release_escaped
)";

if (mysqli_query($conn, $insert_query)) {
    $quiz_id = mysqli_insert_id($conn);
    echo json_encode([
        'success' => true, 
        'message' => 'Quiz created successfully',
        'quiz_id' => $quiz_id
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Quiz creation failed. Please try again.']);
}
?>