<?php
require_once 'config/db.php';
require_once 'config/functions.php';

$page_title = 'Browse Quizzes';

// Get search parameters
$search = sanitize_input($_GET['search'] ?? '');
$search_condition = '';

if (!empty($search)) {
    $search_escaped = escape_string($search);
    $search_condition = "AND (q.title LIKE '%$search_escaped%' OR q.description LIKE '%$search_escaped%' OR u.name LIKE '%$search_escaped%')";
}

// Get public quizzes
$quizzes_query = "SELECT q.*, u.name as creator_name,
                  COUNT(DISTINCT p.id) as participant_count,
                  COUNT(DISTINCT ques.id) as question_count
                  FROM quizzes q 
                  INNER JOIN users u ON q.user_id = u.id
                  LEFT JOIN participants p ON q.id = p.quiz_id 
                  LEFT JOIN questions ques ON q.id = ques.quiz_id
                  WHERE q.is_public = 1 
                  $search_condition
                  GROUP BY q.id
                  ORDER BY participant_count DESC, q.created_at DESC";

$quizzes_result = mysqli_query($conn, $quizzes_query);
?>

<?php include 'partials/header.php'; ?>

<div class="container py-5">
    <!-- Header -->
    <div class="text-center mb-5">
        <h2>
            <i class="bi bi-search me-2"></i>Browse Quizzes
        </h2>
        <p class="text-muted">Discover and participate in amazing quizzes created by our community</p>
    </div>

    <!-- Search -->
    <div class="row justify-content-center mb-5">
        <div class="col-md-6">
            <form method="GET" action="">
                <div class="input-group">
                    <input type="text" class="form-control" name="search" 
                           value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Search quizzes by title, description, or creator...">
                    <button class="btn btn-primary" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                    <?php if (!empty($search)): ?>
                        <a href="browse_quizzes.php" class="btn btn-outline-secondary">
                            <i class="bi bi-x"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <?php if (!empty($search)): ?>
        <div class="alert alert-info">
            <i class="bi bi-info-circle me-2"></i>
            Showing results for: <strong><?php echo htmlspecialchars($search); ?></strong>
        </div>
    <?php endif; ?>

    <!-- Quizzes Grid -->
    <?php if (mysqli_num_rows($quizzes_result) > 0): ?>
        <div class="row">
            <?php while ($quiz = mysqli_fetch_assoc($quizzes_result)): ?>
                <?php
                // Check quiz status
                $now = time();
                $start_time = $quiz['start_time'] ? strtotime($quiz['start_time']) : null;
                $end_time = $quiz['end_time'] ? strtotime($quiz['end_time']) : null;

                $quiz_status = 'active';
                if ($start_time && $start_time > $now) {
                    $quiz_status = 'not_started';
                } elseif ($end_time && $end_time < $now) {
                    $quiz_status = 'ended';
                }
                ?>
                
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card quiz-card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <h5 class="card-title"><?php echo htmlspecialchars($quiz['title']); ?></h5>
                                <?php if ($quiz['password']): ?>
                                    <i class="bi bi-lock text-warning" title="Password Protected"></i>
                                <?php endif; ?>
                            </div>

                            <p class="card-text text-muted">
                                <?php echo htmlspecialchars(substr($quiz['description'] ?? 'No description', 0, 100)) . 
                                           (strlen($quiz['description'] ?? '') > 100 ? '...' : ''); ?>
                            </p>

                            <div class="mb-3">
                                <small class="text-muted">
                                    <i class="bi bi-person me-1"></i>by <?php echo htmlspecialchars($quiz['creator_name']); ?>
                                </small>
                            </div>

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
                                        <i class="bi bi-lock"></i> Protected
                                    </span>
                                <?php endif; ?>
                                
                                <?php if ($quiz_status === 'not_started'): ?>
                                    <span class="badge bg-info">
                                        <i class="bi bi-clock"></i> Starts <?php echo format_datetime($quiz['start_time'], 'M j'); ?>
                                    </span>
                                <?php elseif ($quiz_status === 'ended'): ?>
                                    <span class="badge bg-danger">
                                        <i class="bi bi-stop-circle"></i> Ended
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success">
                                        <i class="bi bi-play-circle"></i> Active
                                    </span>
                                <?php endif; ?>
                            </div>

                            <?php if ($quiz['start_time'] || $quiz['end_time']): ?>
                                <div class="text-muted small mb-3">
                                    <?php if ($quiz['start_time']): ?>
                                        Starts: <?php echo format_datetime($quiz['start_time'], 'M j, Y g:i A'); ?><br>
                                    <?php endif; ?>
                                    <?php if ($quiz['end_time']): ?>
                                        Ends: <?php echo format_datetime($quiz['end_time'], 'M j, Y g:i A'); ?>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="card-footer bg-transparent">
                            <div class="d-flex gap-2">
                                <?php if ($quiz_status === 'active' && $quiz['question_count'] > 0): ?>
                                    <a href="take_quiz.php?id=<?php echo $quiz['id']; ?>" class="btn btn-primary flex-grow-1">
                                        <i class="bi bi-play-fill me-1"></i>Take Quiz
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-secondary flex-grow-1" disabled>
                                        <?php if ($quiz_status === 'not_started'): ?>
                                            <i class="bi bi-clock me-1"></i>Not Started
                                        <?php elseif ($quiz_status === 'ended'): ?>
                                            <i class="bi bi-stop-circle me-1"></i>Ended
                                        <?php else: ?>
                                            <i class="bi bi-exclamation-circle me-1"></i>No Questions
                                        <?php endif; ?>
                                    </button>
                                <?php endif; ?>
                                
                                <a href="leaderboard.php?quiz_id=<?php echo $quiz['id']; ?>" 
                                   class="btn btn-outline-warning" title="View Leaderboard">
                                    <i class="bi bi-trophy"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

        <!-- Pagination (if needed in the future) -->
        <div class="text-center mt-5">
            <p class="text-muted">
                Showing all available quizzes. 
                <?php if (!is_logged_in()): ?>
                    <a href="register.php" class="text-decoration-none">Join us</a> to create your own!
                <?php endif; ?>
            </p>
        </div>
    <?php else: ?>
        <!-- No quizzes found -->
        <div class="text-center py-5">
            <?php if (!empty($search)): ?>
                <i class="bi bi-search display-1 text-muted"></i>
                <h4 class="mt-3 text-muted">No Results Found</h4>
                <p class="text-muted">No quizzes match your search criteria. Try different keywords.</p>
                <a href="browse_quizzes.php" class="btn btn-primary">
                    <i class="bi bi-arrow-left me-2"></i>View All Quizzes
                </a>
            <?php else: ?>
                <i class="bi bi-journal-x display-1 text-muted"></i>
                <h4 class="mt-3 text-muted">No Public Quizzes Available</h4>
                <p class="text-muted">Be the first to create and share a quiz!</p>
                <?php if (is_logged_in()): ?>
                    <a href="create_quiz.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-2"></i>Create First Quiz
                    </a>
                <?php else: ?>
                    <a href="register.php" class="btn btn-primary">
                        <i class="bi bi-person-plus me-2"></i>Join & Create Quiz
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Call to Action -->
    <?php if (!is_logged_in()): ?>
        <div class="row justify-content-center mt-5">
            <div class="col-md-8">
                <div class="card quiz-stats text-center p-4">
                    <div class="card-body">
                        <h4 class="mb-3">Want to Create Your Own Quiz?</h4>
                        <p class="mb-4">Join thousands of educators and quiz creators who use Quiz Leo to create engaging content.</p>
                        <div class="d-flex gap-3 justify-content-center">
                            <a href="register.php" class="btn btn-light btn-lg">
                                <i class="bi bi-person-plus me-2"></i>Sign Up Free
                            </a>
                            <a href="login.php" class="btn btn-outline-light btn-lg">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Login
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'partials/footer.php'; ?>