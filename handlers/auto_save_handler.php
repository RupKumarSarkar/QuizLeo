<?php
require_once '../config/db.php';
require_once '../config/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$participant_id = (int)($_POST['participant_id'] ?? 0);

// Get participant details
$participant_query = "SELECT * FROM participants WHERE id = $participant_id";
$participant_result = mysqli_query($conn, $participant_query);

if (mysqli_num_rows($participant_result) === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid participant']);
    exit;
}

$participant = mysqli_fetch_assoc($participant_result);
$quiz_id = $participant['quiz_id'];

// Get all questions for this quiz
$questions_query = "SELECT * FROM questions WHERE quiz_id = $quiz_id";
$questions_result = mysqli_query($conn, $questions_query);

// Process and save answers
while ($question = mysqli_fetch_assoc($questions_result)) {
    $question_id = $question['id'];
    $selected_option_id = null;
    $text_answer = null;
    
    if ($question['question_type'] === 'mcq') {
        if (isset($_POST['mcq_answer'][$question_id])) {
            $selected_option_id = (int)$_POST['mcq_answer'][$question_id];
        }
    } else {
        if (isset($_POST['text_answer'][$question_id])) {
            $text_answer = sanitize_input($_POST['text_answer'][$question_id]);
        }
    }
    
    // Check if response already exists
    $existing_response_query = "SELECT id FROM responses WHERE participant_id = $participant_id AND question_id = $question_id";
    $existing_response_result = mysqli_query($conn, $existing_response_query);
    
    $selected_option_escaped = $selected_option_id ? $selected_option_id : 'NULL';
    $text_answer_escaped = $text_answer ? "'" . escape_string($text_answer) . "'" : 'NULL';
    
    if (mysqli_num_rows($existing_response_result) > 0) {
        // Update existing response
        $response_id = mysqli_fetch_assoc($existing_response_result)['id'];
        $update_query = "UPDATE responses SET 
                        selected_option_id = $selected_option_escaped,
                        text_answer = $text_answer_escaped
                        WHERE id = $response_id";
        mysqli_query($conn, $update_query);
    } else {
        // Insert new response
        $insert_query = "INSERT INTO responses (participant_id, question_id, selected_option_id, text_answer) 
                        VALUES ($participant_id, $question_id, $selected_option_escaped, $text_answer_escaped)";
        mysqli_query($conn, $insert_query);
    }
}

echo json_encode(['success' => true, 'message' => 'Answers saved']);
?>