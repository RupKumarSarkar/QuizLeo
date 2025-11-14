<?php
require_once 'config/db.php';
require_once 'config/functions.php';

$question_id = (int)($_GET['id'] ?? 0);
$quiz_id = (int)($_GET['quiz_id'] ?? 0);

require_login();

if (!$question_id || !$quiz_id) {
    set_error_message('Invalid question or quiz ID');
    header("Location: my_quizzes.php");
    exit;
}

$user_id = get_current_user_id();

// Verify ownership
$ownership_query = "SELECT q.id FROM questions q 
                    INNER JOIN quizzes quiz ON q.quiz_id = quiz.id 
                    WHERE q.id = $question_id AND quiz.id = $quiz_id AND quiz.user_id = $user_id";

$ownership_result = mysqli_query($conn, $ownership_query);

if (mysqli_num_rows($ownership_result) === 0) {
    set_error_message('Question not found or access denied');
    header("Location: my_quizzes.php");
    exit;
}

try {
    mysqli_autocommit($conn, false);
    
    // Delete options first (if any)
    $delete_options_query = "DELETE FROM options WHERE question_id = $question_id";
    mysqli_query($conn, $delete_options_query);
    
    // Delete responses to this question
    $delete_responses_query = "DELETE FROM responses WHERE question_id = $question_id";
    mysqli_query($conn, $delete_responses_query);
    
    // Delete the question
    $delete_question_query = "DELETE FROM questions WHERE id = $question_id";
    
    if (mysqli_query($conn, $delete_question_query)) {
        mysqli_commit($conn);
        set_success_message('Question deleted successfully');
    } else {
        throw new Exception('Failed to delete question');
    }
    
} catch (Exception $e) {
    mysqli_rollback($conn);
    set_error_message('Failed to delete question: ' . $e->getMessage());
} finally {
    mysqli_autocommit($conn, true);
}

header("Location: add_questions.php?quiz_id=$quiz_id");
exit;
?>