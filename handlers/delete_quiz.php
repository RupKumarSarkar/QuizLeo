<?php
require_once '../config/db.php';
require_once '../config/functions.php';

if (!is_logged_in()) {
    set_error_message('Not authenticated');
    header("Location: ../login.php");
    exit;
}

$quiz_id = (int)($_GET['id'] ?? 0);
$user_id = get_current_user_id();

// Verify quiz ownership
$quiz_check_query = "SELECT id FROM quizzes WHERE id = $quiz_id AND user_id = $user_id";
$quiz_check_result = mysqli_query($conn, $quiz_check_query);

if (mysqli_num_rows($quiz_check_result) === 0) {
    set_error_message('Quiz not found or access denied');
    header("Location: ../my_quizzes.php");
    exit;
}

// Begin transaction
mysqli_begin_transaction($conn);

try {
    // Get all participants to delete their photos
    $participants_query = "SELECT photo FROM participants WHERE quiz_id = $quiz_id AND photo IS NOT NULL";
    $participants_result = mysqli_query($conn, $participants_query);
    
    $photos_to_delete = [];
    while ($participant = mysqli_fetch_assoc($participants_result)) {
        $photos_to_delete[] = $participant['photo'];
    }
    
    // Delete responses
    $delete_responses_query = "DELETE r FROM responses r 
                              INNER JOIN participants p ON r.participant_id = p.id 
                              WHERE p.quiz_id = $quiz_id";
    mysqli_query($conn, $delete_responses_query);
    
    // Delete participants
    $delete_participants_query = "DELETE FROM participants WHERE quiz_id = $quiz_id";
    mysqli_query($conn, $delete_participants_query);
    
    // Delete options
    $delete_options_query = "DELETE o FROM options o 
                            INNER JOIN questions q ON o.question_id = q.id 
                            WHERE q.quiz_id = $quiz_id";
    mysqli_query($conn, $delete_options_query);
    
    // Delete questions
    $delete_questions_query = "DELETE FROM questions WHERE quiz_id = $quiz_id";
    mysqli_query($conn, $delete_questions_query);
    
    // Delete quiz
    $delete_quiz_query = "DELETE FROM quizzes WHERE id = $quiz_id";
    mysqli_query($conn, $delete_quiz_query);
    
    mysqli_commit($conn);
    
    // Delete uploaded photos
    foreach ($photos_to_delete as $photo) {
        $photo_path = "../uploads/$photo";
        if (file_exists($photo_path)) {
            unlink($photo_path);
        }
    }
    
    set_success_message('Quiz deleted successfully');
    
} catch (Exception $e) {
    mysqli_rollback($conn);
    set_error_message('Failed to delete quiz. Please try again.');
}

header("Location: ../my_quizzes.php");
exit;
?>