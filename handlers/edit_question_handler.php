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
    
    $question_id = (int)($_POST['question_id'] ?? 0);
    $quiz_id = (int)($_POST['quiz_id'] ?? 0);
    $question_text = sanitize_input($_POST['question_text'] ?? '');
    $question_type = sanitize_input($_POST['question_type'] ?? '');
    $points = (int)($_POST['points'] ?? 0);
    $user_id = get_current_user_id();

    // Validation
    if (empty($question_text)) {
        throw new Exception('Question text is required');
    }
    
    if (!in_array($question_type, ['mcq', 'text'])) {
        throw new Exception('Invalid question type');
    }
    
    if ($points < 1 || $points > 100) {
        throw new Exception('Points must be between 1 and 100');
    }

    // Verify ownership
    $ownership_query = "SELECT q.id FROM questions q 
                        INNER JOIN quizzes quiz ON q.quiz_id = quiz.id 
                        WHERE q.id = $question_id AND quiz.id = $quiz_id AND quiz.user_id = $user_id";
    
    $ownership_result = mysqli_query($conn, $ownership_query);
    
    if (mysqli_num_rows($ownership_result) === 0) {
        throw new Exception('Question not found or access denied');
    }

    mysqli_autocommit($conn, false);

    // Update the question
    $update_question_query = "UPDATE questions 
                              SET question_text = '" . escape_string($question_text) . "', 
                                  question_type = '" . escape_string($question_type) . "', 
                                  points = $points 
                              WHERE id = $question_id";
    
    if (!mysqli_query($conn, $update_question_query)) {
        throw new Exception('Failed to update question: ' . mysqli_error($conn));
    }

    // Handle options for MCQ
    if ($question_type === 'mcq') {
        $options = $_POST['options'] ?? [];
        $correct_option = (int)($_POST['correct_option'] ?? 0);

        // Validation for MCQ
        if (count($options) < 2) {
            throw new Exception('MCQ questions must have at least 2 options');
        }
        
        if ($correct_option < 0 || $correct_option >= count($options)) {
            throw new Exception('Invalid correct option selected');
        }
        
        // Check for empty options
        foreach ($options as $option) {
            if (empty(trim($option))) {
                throw new Exception('All options must have text');
            }
        }

        // Delete existing options
        $delete_options_query = "DELETE FROM options WHERE question_id = $question_id";
        if (!mysqli_query($conn, $delete_options_query)) {
            throw new Exception('Failed to delete old options: ' . mysqli_error($conn));
        }

        // Insert new options
        foreach ($options as $index => $option_text) {
            $option_text = sanitize_input($option_text);
            $is_correct = ($index === $correct_option) ? 1 : 0;
            
            $insert_option_query = "INSERT INTO options (question_id, option_text, is_correct) 
                                    VALUES ($question_id, '" . escape_string($option_text) . "', $is_correct)";
            
            if (!mysqli_query($conn, $insert_option_query)) {
                throw new Exception('Failed to insert option: ' . mysqli_error($conn));
            }
        }
    } else {
        // For text questions, remove any existing options
        $delete_options_query = "DELETE FROM options WHERE question_id = $question_id";
        mysqli_query($conn, $delete_options_query);
    }

    mysqli_commit($conn);
    echo json_encode(['success' => true, 'message' => 'Question updated successfully']);

} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} finally {
    mysqli_autocommit($conn, true);
}
?>