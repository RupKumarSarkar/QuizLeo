<?php
require_once 'config/db.php';
require_once 'config/functions.php';

require_login();

$page_title = 'My Quizzes';
$user_id = get_current_user_id();

// Get user's quizzes with participant counts
$quizzes_query = "SELECT q.*, 
                  COUNT(DISTINCT p.id) as participant_count,
                  COUNT(DISTINCT ques.id) as question_count
                  FROM quizzes q 
                  LEFT JOIN participants p ON q.id = p.quiz_id 
                  LEFT JOIN questions ques ON q.id = ques.quiz_id
                  WHERE q.user_id = $user_id 
                  GROUP BY q.id
                  ORDER BY q.created_at DESC";

$quizzes_result = mysqli_query($conn, $quizzes_query);
?>

<?php include 'partials/header.php'; ?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>
                <i class="bi bi-journal-text me-2"></i>My Quizzes
            </h2>
            <p class="text-muted">Manage your created quizzes</p>
        </div>
        <a href="create_quiz.php" class="btn btn-primary">
            <i class="bi bi-plus-circle me-2"></i>Create New Quiz
        </a>
    </div>

    <?php if (mysqli_num_rows($quizzes_result) > 0): ?>
        <div class="row">
            <?php while ($quiz = mysqli_fetch_assoc($quizzes_result)): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card quiz-card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <h5 class="card-title"><?php echo htmlspecialchars($quiz['title']); ?></h5>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" 
                                            data-bs-toggle="dropdown">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="edit_quiz.php?id=<?php echo $quiz['id']; ?>">
                                            <i class="bi bi-pencil me-2"></i>Edit Quiz
                                        </a></li>
                                        <li><a class="dropdown-item" href="add_questions.php?quiz_id=<?php echo $quiz['id']; ?>">
                                            <i class="bi bi-plus-circle me-2"></i>Add Questions
                                        </a></li>
                                        <li><a class="dropdown-item" href="preview_quiz.php?id=<?php echo $quiz['id']; ?>">
                                            <i class="bi bi-eye me-2"></i>Preview Quiz
                                        </a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item text-danger" href="#" 
                                               onclick="confirmAction('Are you sure you want to delete this quiz?', 
                                                       () => window.location.href='handlers/delete_quiz.php?id=<?php echo $quiz['id']; ?>')">
                                            <i class="bi bi-trash me-2"></i>Delete Quiz
                                        </a></li>
                                    </ul>
                                </div>
                            </div>

                            <p class="card-text text-muted">
                                <?php echo htmlspecialchars(substr($quiz['description'] ?? 'No description', 0, 100)) . 
                                           (strlen($quiz['description'] ?? '') > 100 ? '...' : ''); ?>
                            </p>

                            <div class="row text-center mb-3">
                                <div class="col-4">
                                    <div class="fw-bold text-primary"><?php echo $quiz['question_count']; ?></div>
                                    <small class="text-muted">Questions</small>
                                </div>
                                <div class="col-4">
                                    <div class="fw-bold text-success"><?php echo $quiz['participant_count']; ?></div>
                                    <small class="text-muted">Participants</small>
                                </div>
                                <div class="col-4">
                                    <div class="fw-bold text-info">
                                        <?php echo $quiz['duration_minutes'] ? $quiz['duration_minutes'] . 'm' : '∞'; ?>
                                    </div>
                                    <small class="text-muted">Duration</small>
                                </div>
                            </div>

                            <div class="mb-3">
                                <?php if ($quiz['password']): ?>
                                    <span class="badge bg-warning text-dark me-1">
                                        <i class="bi bi-lock"></i> Password Protected
                                    </span>
                                <?php endif; ?>
                                
                                <?php if ($quiz['is_public']): ?>
                                    <span class="badge bg-success me-1">
                                        <i class="bi bi-globe"></i> Public
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary me-1">
                                        <i class="bi bi-eye-slash"></i> Private
                                    </span>
                                <?php endif; ?>

                                <?php 
                                $now = time();
                                $start_time = $quiz['start_time'] ? strtotime($quiz['start_time']) : null;
                                $end_time = $quiz['end_time'] ? strtotime($quiz['end_time']) : null;

                                if ($start_time && $start_time > $now): ?>
                                    <span class="badge bg-info">
                                        <i class="bi bi-clock"></i> Scheduled
                                    </span>
                                <?php elseif ($end_time && $end_time < $now): ?>
                                    <span class="badge bg-danger">
                                        <i class="bi bi-stop-circle"></i> Ended
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success">
                                        <i class="bi bi-play-circle"></i> Active
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="text-muted small mb-3">
                                Created: <?php echo format_datetime($quiz['created_at']); ?>
                                <?php if ($quiz['start_time']): ?>
                                    <br>Starts: <?php echo format_datetime($quiz['start_time']); ?>
                                <?php endif; ?>
                                <?php if ($quiz['end_time']): ?>
                                    <br>Ends: <?php echo format_datetime($quiz['end_time']); ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="card-footer bg-transparent">
                            <div class="btn-group w-100" role="group">
                                <a href="edit_quiz.php?id=<?php echo $quiz['id']; ?>" 
                                   class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="add_questions.php?quiz_id=<?php echo $quiz['id']; ?>" 
                                   class="btn btn-outline-success btn-sm">
                                    <i class="bi bi-plus-circle"></i>
                                </a>
                                <a href="preview_quiz.php?id=<?php echo $quiz['id']; ?>" 
                                   class="btn btn-outline-info btn-sm">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="quiz_link.php?id=<?php echo $quiz['id']; ?>" 
                                   class="btn btn-outline-secondary btn-sm" title="Share Link">
                                    <i class="bi bi-share"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="text-center py-5">
            <i class="bi bi-journal-x display-1 text-muted"></i>
            <h4 class="mt-3 text-muted">No Quizzes Yet</h4>
            <p class="text-muted">Create your first quiz to get started!</p>
            <a href="create_quiz.php" class="btn btn-primary btn-lg">
                <i class="bi bi-plus-circle me-2"></i>Create Your First Quiz
            </a>
        </div>
    <?php endif; ?>
</div>

<?php include 'partials/footer.php'; ?>