<?php
require_once '../config/db.php';
require_once '../config/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$participant_id = (int)($_POST['participant_id'] ?? 0);

// Get participant and quiz details
$participant_query = "SELECT p.*, q.*
                      FROM participants p 
                      INNER JOIN quizzes q ON p.quiz_id = q.id
                      WHERE p.id = $participant_id";

$participant_result = mysqli_query($conn, $participant_query);

if (mysqli_num_rows($participant_result) === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid participant']);
    exit;
}

$participant = mysqli_fetch_assoc($participant_result);
$quiz_id = $participant['quiz_id'];

// Check if already finished
if ($participant['finished_at']) {
    echo json_encode(['success' => true, 'message' => 'Quiz already submitted']);
    exit;
}

// Begin transaction
mysqli_begin_transaction($conn);

try {
    $total_score = 0;
    
    // Get all questions for this quiz
    $questions_query = "SELECT * FROM questions WHERE quiz_id = $quiz_id";
    $questions_result = mysqli_query($conn, $questions_query);
    
    while ($question = mysqli_fetch_assoc($questions_result)) {
        $question_id = $question['id'];
        $points_awarded = 0;
        $is_correct = 0;
        $selected_option_id = null;
        $text_answer = null;
        
        if ($question['question_type'] === 'mcq') {
            // Handle MCQ answer
            if (isset($_POST['mcq_answer'][$question_id])) {
                $selected_option_id = (int)$_POST['mcq_answer'][$question_id];
                
                // Check if option is correct
                $option_query = "SELECT is_correct FROM options WHERE id = $selected_option_id AND question_id = $question_id";
                $option_result = mysqli_query($conn, $option_query);
                
                if (mysqli_num_rows($option_result) > 0) {
                    $option = mysqli_fetch_assoc($option_result);
                    if ($option['is_correct']) {
                        $is_correct = 1;
                        $points_awarded = $question['points'];
                    }
                }
            }
        } else {
            // Handle text answer
            if (isset($_POST['text_answer'][$question_id])) {
                $text_answer = sanitize_input($_POST['text_answer'][$question_id]);
                
                // For text answers, we don't auto-grade, but we store the response
                // The quiz creator can manually grade later if needed
                $points_awarded = 0; // Manual grading required
                $is_correct = null; // Unknown until manually graded
            }
        }
        
        // Check if response already exists (from auto-save)
        $existing_response_query = "SELECT id FROM responses WHERE participant_id = $participant_id AND question_id = $question_id";
        $existing_response_result = mysqli_query($conn, $existing_response_query);
        
        $selected_option_escaped = $selected_option_id ? $selected_option_id : 'NULL';
        $text_answer_escaped = $text_answer ? "'" . escape_string($text_answer) . "'" : 'NULL';
        $is_correct_escaped = $is_correct !== null ? $is_correct : 'NULL';
        
        if (mysqli_num_rows($existing_response_result) > 0) {
            // Update existing response
            $response_id = mysqli_fetch_assoc($existing_response_result)['id'];
            $update_response_query = "UPDATE responses SET 
                                     selected_option_id = $selected_option_escaped,
                                     text_answer = $text_answer_escaped,
                                     is_correct = $is_correct_escaped,
                                     points_awarded = $points_awarded
                                     WHERE id = $response_id";
            
            if (!mysqli_query($conn, $update_response_query)) {
                throw new Exception('Failed to update response');
            }
        } else {
            // Insert new response
            $insert_response_query = "INSERT INTO responses (participant_id, question_id, selected_option_id, text_answer, is_correct, points_awarded) 
                                     VALUES ($participant_id, $question_id, $selected_option_escaped, $text_answer_escaped, $is_correct_escaped, $points_awarded)";
            
            if (!mysqli_query($conn, $insert_response_query)) {
                throw new Exception('Failed to insert response');
            }
        }
        
        $total_score += $points_awarded;
    }
    
    // Update participant with final score and finish time
    $update_participant_query = "UPDATE participants SET 
                                score_obtained = $total_score,
                                finished_at = NOW()
                                WHERE id = $participant_id";
    
    if (!mysqli_query($conn, $update_participant_query)) {
        throw new Exception('Failed to update participant');
    }
    
    mysqli_commit($conn);
    echo json_encode(['success' => true, 'message' => 'Quiz submitted successfully']);
    
} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(['success' => false, 'message' => 'Failed to submit quiz. Please try again.']);
}
?>