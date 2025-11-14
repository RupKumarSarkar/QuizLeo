<?php
session_start();
include '../config/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$quiz_id = isset($_POST['quiz_id']) ? intval($_POST['quiz_id']) : 0;
$password = isset($_POST['password']) ? $_POST['password'] : '';

if (!$quiz_id || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

try {
    // Get quiz password
    $query = "SELECT password FROM quizzes WHERE id = ? AND password IS NOT NULL AND password != ''";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $quiz_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) === 0) {
        echo json_encode(['success' => false, 'message' => 'Quiz not found or no password required']);
        exit;
    }
    
    $quiz = mysqli_fetch_assoc($result);
    
    // Verify password (direct comparison for now, can be enhanced with hashing later)
    if ($password === $quiz['password']) {
        // Store password verification in session
        $_SESSION['quiz_' . $quiz_id . '_password_verified'] = true;
        echo json_encode(['success' => true, 'message' => 'Password verified']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Incorrect password']);
    }
    
} catch (Exception $e) {
    error_log("Password verification error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}
?>