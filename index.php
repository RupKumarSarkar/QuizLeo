<?php
require_once 'config/db.php';
require_once 'config/functions.php';

$page_title = 'Welcome to Quiz Leo';

// Get some featured quizzes
$featured_quizzes_query = "SELECT q.*, u.name as creator_name,
                          COUNT(DISTINCT p.id) as participant_count,
                          COUNT(DISTINCT ques.id) as question_count
                          FROM quizzes q 
                          INNER JOIN users u ON q.user_id = u.id
                          LEFT JOIN participants p ON q.id = p.quiz_id 
                          LEFT JOIN questions ques ON q.id = ques.quiz_id
                          WHERE q.is_public = 1 
                          AND (q.start_time IS NULL OR q.start_time <= NOW())
                          AND (q.end_time IS NULL OR q.end_time > NOW())
                          GROUP BY q.id
                          ORDER BY participant_count DESC, q.created_at DESC 
                          LIMIT 6";
$featured_quizzes_result = mysqli_query($conn, $featured_quizzes_query);
?>

<?php include 'partials/header.php'; ?>

<!-- Hero Section -->
<div class="quiz-hero">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold mb-4">
                    Welcome to Quiz Leo
                </h1>
                <p class="lead mb-4">
                    Create engaging quizzes, share them with the world, and track participation in real-time. 
                    Perfect for educators, trainers, and quiz enthusiasts.
                </p>
                <div class="d-flex gap-3 flex-wrap">
                    <?php if (is_logged_in()): ?>
                        <a href="dashboard.php" class="btn btn-light btn-lg">
                            <i class="bi bi-speedometer2 me-2"></i>Go to Dashboard
                        </a>
                        <a href="create_quiz.php" class="btn btn-outline-light btn-lg">
                            <i class="bi bi-plus-circle me-2"></i>Create Quiz
                        </a>
                    <?php else: ?>
                        <a href="register.php" class="btn btn-light btn-lg">
                            <i class="bi bi-person-plus me-2"></i>Get Started
                        </a>
                        <a href="browse_quizzes.php" class="btn btn-outline-light btn-lg">
                            <i class="bi bi-search me-2"></i>Browse Quizzes
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <div class="row">
                    <div class="col-4">
                        <div class="dashboard-card">
                            <i class="bi bi-journal-text dashboard-icon"></i>
                            <h4 class="text-primary">Create</h4>
                            <p class="small">Design engaging quizzes with ease</p>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="dashboard-card">
                            <i class="bi bi-share dashboard-icon"></i>
                            <h4 class="text-success">Share</h4>
                            <p class="small">Distribute to your audience</p>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="dashboard-card">
                            <i class="bi bi-bar-chart dashboard-icon"></i>
                            <h4 class="text-info">Track</h4>
                            <p class="small">Monitor results and rankings</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Features Section -->
<div class="container py-5">
    <div class="row text-center mb-5">
        <div class="col-12">
            <h2 class="mb-4">Why Choose Quiz Leo?</h2>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card quiz-card text-center h-100">
                <div class="card-body">
                    <i class="bi bi-lightning-charge display-3 text-warning mb-3"></i>
                    <h5>Quick & Easy</h5>
                    <p class="text-muted">Create quizzes in minutes with our intuitive interface. No technical skills required.</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card quiz-card text-center h-100">
                <div class="card-body">
                    <i class="bi bi-shield-check display-3 text-success mb-3"></i>
                    <h5>Secure & Reliable</h5>
                    <p class="text-muted">Password protection, timed quizzes, and secure data handling for peace of mind.</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card quiz-card text-center h-100">
                <div class="card-body">
                    <i class="bi bi-graph-up display-3 text-primary mb-3"></i>
                    <h5>Real-time Analytics</h5>
                    <p class="text-muted">Track participation, scores, and generate leaderboards instantly.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Featured Quizzes -->
<?php if (mysqli_num_rows($featured_quizzes_result) > 0): ?>
<div class="bg-light py-5">
    <div class="container">
        <div class="row mb-4">
            <div class="col-12 text-center">
                <h2>Featured Quizzes</h2>
                <p class="text-muted">Try these popular quizzes from our community</p>
            </div>
        </div>
        
        <div class="row">
            <?php while ($quiz = mysqli_fetch_assoc($featured_quizzes_result)): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card quiz-card h-100">
                        <div class="card-body">
                            <h6 class="card-title"><?php echo htmlspecialchars($quiz['title']); ?></h6>
                            <p class="card-text text-muted small">
                                <?php echo htmlspecialchars(substr($quiz['description'] ?? '', 0, 100)) . 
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
                                
                                <span class="badge bg-success">
                                    <i class="bi bi-play-circle"></i> Active
                                </span>
                            </div>
                        </div>
                        
                        <div class="card-footer bg-transparent">
                            <a href="take_quiz.php?id=<?php echo $quiz['id']; ?>" class="btn btn-primary w-100">
                                <i class="bi bi-play-fill me-2"></i>Take Quiz
                            </a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
        
        <div class="text-center mt-4">
            <a href="browse_quizzes.php" class="btn btn-outline-primary btn-lg">
                <i class="bi bi-search me-2"></i>Browse All Quizzes
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Call to Action -->
<div class="container py-5">
    <div class="row">
        <div class="col-12">
            <div class="card quiz-stats text-center p-5">
                <h2 class="mb-4">Ready to Create Your First Quiz?</h2>
                <p class="lead mb-4">
                    Join thousands of educators and quiz creators who trust Quiz Leo for their interactive content.
                </p>
                <?php if (is_logged_in()): ?>
                    <a href="create_quiz.php" class="btn btn-light btn-lg">
                        <i class="bi bi-plus-circle me-2"></i>Create Quiz Now
                    </a>
                <?php else: ?>
                    <div class="d-flex gap-3 justify-content-center">
                        <a href="register.php" class="btn btn-light btn-lg">
                            <i class="bi bi-person-plus me-2"></i>Sign Up Free
                        </a>
                        <a href="login.php" class="btn btn-outline-light btn-lg">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Login
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'partials/footer.php'; ?>