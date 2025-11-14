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

$quiz_id = (int)($_POST['quiz_id'] ?? 0);
$question_text = sanitize_input($_POST['question_text'] ?? '');
$question_type = sanitize_input($_POST['question_type'] ?? 'mcq');
$points = (int)($_POST['points'] ?? 1);
$user_id = get_current_user_id();

// Validate inputs
if (empty($question_text)) {
    echo json_encode(['success' => false, 'message' => 'Question text is required']);
    exit;
}

if ($points < 1 || $points > 100) {
    echo json_encode(['success' => false, 'message' => 'Points must be between 1 and 100']);
    exit;
}

// Verify quiz ownership
$quiz_check_query = "SELECT id FROM quizzes WHERE id = $quiz_id AND user_id = $user_id";
$quiz_check_result = mysqli_query($conn, $quiz_check_query);

if (mysqli_num_rows($quiz_check_result) === 0) {
    echo json_encode(['success' => false, 'message' => 'Quiz not found or access denied']);
    exit;
}

// Validate question type
if (!in_array($question_type, ['mcq', 'text'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid question type']);
    exit;
}

// For MCQ, validate options
$options = [];
$correct_option_index = null;

if ($question_type === 'mcq') {
    if (!isset($_POST['options']) || !is_array($_POST['options'])) {
        echo json_encode(['success' => false, 'message' => 'Options are required for MCQ questions']);
        exit;
    }
    
    $options = array_map('sanitize_input', $_POST['options']);
    $options = array_filter($options, function($option) {
        return !empty(trim($option));
    });
    
    if (count($options) < 2) {
        echo json_encode(['success' => false, 'message' => 'At least 2 options are required for MCQ questions']);
        exit;
    }
    
    $correct_option_index = (int)($_POST['correct_option'] ?? -1);
    
    if ($correct_option_index < 0 || $correct_option_index >= count($options)) {
        echo json_encode(['success' => false, 'message' => 'Please select a valid correct answer']);
        exit;
    }
}

// Begin transaction
mysqli_begin_transaction($conn);

try {
    // Insert question
    $question_text_escaped = escape_string($question_text);
    $question_type_escaped = escape_string($question_type);
    
    $insert_question_query = "INSERT INTO questions (quiz_id, question_text, question_type, points) 
                             VALUES ($quiz_id, '$question_text_escaped', '$question_type_escaped', $points)";
    
    if (!mysqli_query($conn, $insert_question_query)) {
        throw new Exception('Failed to insert question');
    }
    
    $question_id = mysqli_insert_id($conn);
    
    // Insert options if MCQ
    if ($question_type === 'mcq' && !empty($options)) {
        foreach ($options as $index => $option_text) {
            $option_text_escaped = escape_string($option_text);
            $is_correct = ($index === $correct_option_index) ? 1 : 0;
            
            $insert_option_query = "INSERT INTO options (question_id, option_text, is_correct) 
                                   VALUES ($question_id, '$option_text_escaped', $is_correct)";
            
            if (!mysqli_query($conn, $insert_option_query)) {
                throw new Exception('Failed to insert option');
            }
        }
    }
    
    mysqli_commit($conn);
    echo json_encode(['success' => true, 'message' => 'Question added successfully']);
    
} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(['success' => false, 'message' => 'Failed to add question. Please try again.']);
}
?>