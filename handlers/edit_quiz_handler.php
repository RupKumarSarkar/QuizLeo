<?php
require_once '../config/db.php';
require_once '../config/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

header('Content-Type: application/json');

try {
    require_login();
    
    $quiz_id = (int)($_POST['quiz_id'] ?? 0);
    $user_id = get_current_user_id();
    
    // Verify ownership
    $ownership_query = "SELECT id FROM quizzes WHERE id = $quiz_id AND user_id = $user_id";
    $ownership_result = mysqli_query($conn, $ownership_query);
    
    if (mysqli_num_rows($ownership_result) === 0) {
        throw new Exception('Quiz not found or access denied');
    }
    
    // Get and validate input data
    $title = sanitize_input($_POST['title'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $duration_minutes = !empty($_POST['duration_minutes']) ? (int)$_POST['duration_minutes'] : null;
    $start_time = !empty($_POST['start_time']) ? $_POST['start_time'] : null;
    $end_time = !empty($_POST['end_time']) ? $_POST['end_time'] : null;
    $password = $_POST['password'] ?? '';
    $is_public = isset($_POST['is_public']) ? 1 : 0;
    $answer_visibility = sanitize_input($_POST['answer_visibility'] ?? 'never');
    $leaderboard_visibility = sanitize_input($_POST['leaderboard_visibility'] ?? 'never');
    $answer_release_time = !empty($_POST['answer_release_time']) ? $_POST['answer_release_time'] : null;
    $leaderboard_release_time = !empty($_POST['leaderboard_release_time']) ? $_POST['leaderboard_release_time'] : null;
    
    // Validation
    if (empty($title)) {
        throw new Exception('Quiz title is required');
    }
    
    if ($duration_minutes !== null && ($duration_minutes < 1 || $duration_minutes > 300)) {
        throw new Exception('Duration must be between 1 and 300 minutes');
    }
    
    // Validate visibility options
    $valid_visibility = ['immediate', 'after_end', 'specific_time', 'never'];
    if (!in_array($answer_visibility, $valid_visibility)) {
        throw new Exception('Invalid answer visibility option');
    }
    
    $valid_leaderboard = ['always', 'immediate', 'after_end', 'specific_time', 'never'];
    if (!in_array($leaderboard_visibility, $valid_leaderboard)) {
        throw new Exception('Invalid leaderboard visibility option');
    }
    
    // Validate date/time
    if ($start_time && $end_time && strtotime($start_time) >= strtotime($end_time)) {
        throw new Exception('End time must be after start time');
    }
    
    // Handle password
    $password_update = '';
    if (!empty($password)) {
        $password_update = ", password = '" . escape_string($password) . "'";
    } else {
        // If password is empty, remove password protection
        $password_update = ", password = NULL";
    }
    
    // Build the update query
    $title_escaped = escape_string($title);
    $description_escaped = escape_string($description);
    $start_time_value = $start_time ? "'" . escape_string($start_time) . "'" : 'NULL';
    $end_time_value = $end_time ? "'" . escape_string($end_time) . "'" : 'NULL';
    $duration_value = $duration_minutes !== null ? $duration_minutes : 'NULL';
    $answer_release_time_value = $answer_release_time ? "'" . escape_string($answer_release_time) . "'" : 'NULL';
    $leaderboard_release_time_value = $leaderboard_release_time ? "'" . escape_string($leaderboard_release_time) . "'" : 'NULL';
    
    $update_query = "UPDATE quizzes SET 
                     title = '$title_escaped',
                     description = '$description_escaped',
                     duration_minutes = $duration_value,
                     start_time = $start_time_value,
                     end_time = $end_time_value,
                     is_public = $is_public,
                     answer_visibility = '$answer_visibility',
                     leaderboard_visibility = '$leaderboard_visibility',
                     answer_release_time = $answer_release_time_value,
                     leaderboard_release_time = $leaderboard_release_time_value
                     $password_update
                     WHERE id = $quiz_id AND user_id = $user_id";
    
    if (!mysqli_query($conn, $update_query)) {
        throw new Exception('Failed to update quiz: ' . mysqli_error($conn));
    }
    
    echo json_encode(['success' => true, 'message' => 'Quiz updated successfully']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>