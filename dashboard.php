<?php
require_once 'config/db.php';
require_once 'config/functions.php';

require_login();

$page_title = 'Dashboard';
$current_user = get_current_user_data();

// Get user statistics
$user_id = get_current_user_id();

// Count user's quizzes
$quiz_count_query = "SELECT COUNT(*) as count FROM quizzes WHERE user_id = $user_id";
$quiz_count_result = mysqli_query($conn, $quiz_count_query);
$quiz_count = mysqli_fetch_assoc($quiz_count_result)['count'];

// Count total participants in user's quizzes
$participants_query = "SELECT COUNT(DISTINCT p.id) as count 
                       FROM participants p 
                       INNER JOIN quizzes q ON p.quiz_id = q.id 
                       WHERE q.user_id = $user_id";
$participants_result = mysqli_query($conn, $participants_query);
$participants_count = mysqli_fetch_assoc($participants_result)['count'];

// Get recent quizzes
$recent_quizzes_query = "SELECT id, title, description, created_at,
                         (SELECT COUNT(*) FROM participants WHERE quiz_id = quizzes.id) as participant_count
                         FROM quizzes 
                         WHERE user_id = $user_id 
                         ORDER BY created_at DESC 
                         LIMIT 5";
$recent_quizzes_result = mysqli_query($conn, $recent_quizzes_query);
?>

<?php include 'partials/header.php'; ?>

<div class="quiz-hero">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="display-4 mb-3">
                    <i class="bi bi-speedometer2 me-3"></i>Dashboard
                </h1>
                <p class="lead">Welcome back, <?php echo htmlspecialchars($current_user['name']); ?>!</p>
                <p>Manage your quizzes and track participation from your dashboard.</p>
            </div>
            <div class="col-md-4 text-center">
                <div class="dashboard-card">
                    <?php if ($current_user['profile_pic']): ?>
                        <img src="uploads/<?php echo htmlspecialchars($current_user['profile_pic']); ?>" 
                             class="profile-avatar rounded-circle mb-3" alt="Profile">
                    <?php else: ?>
                        <i class="bi bi-person-circle display-1 text-muted"></i>
                    <?php endif; ?>
                    <h5><?php echo htmlspecialchars($current_user['name']); ?></h5>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container py-5">
    <!-- Statistics Cards -->
    <div class="row mb-5">
        <div class="col-md-4 mb-4">
            <div class="card quiz-card text-center">
                <div class="card-body">
                    <i class="bi bi-journal-text dashboard-icon"></i>
                    <h3 class="fw-bold text-primary"><?php echo $quiz_count; ?></h3>
                    <p class="card-text">Quizzes Created</p>
                    <a href="create_quiz.php" class="btn btn-outline-primary">
                        <i class="bi bi-plus-circle me-1"></i>Create New
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card quiz-card text-center">
                <div class="card-body">
                    <i class="bi bi-people dashboard-icon"></i>
                    <h3 class="fw-bold text-success"><?php echo $participants_count; ?></h3>
                    <p class="card-text">Total Participants</p>
                    <a href="my_quizzes.php" class="btn btn-outline-success">
                        <i class="bi bi-eye me-1"></i>View Details
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card quiz-card text-center">
                <div class="card-body">
                    <i class="bi bi-search dashboard-icon"></i>
                    <h3 class="fw-bold text-info">Browse</h3>
                    <p class="card-text">Public Quizzes</p>
                    <a href="browse_quizzes.php" class="btn btn-outline-info">
                        <i class="bi bi-search me-1"></i>Explore Now
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Quizzes -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="bi bi-clock-history me-2"></i>Recent Quizzes
                    </h5>
                    <a href="my_quizzes.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($recent_quizzes_result) > 0): ?>
                        <div class="row">
                            <?php while ($quiz = mysqli_fetch_assoc($recent_quizzes_result)): ?>
                                <div class="col-md-6 col-lg-4 mb-3">
                                    <div class="card quiz-card h-100">
                                        <div class="card-body">
                                            <h6 class="card-title">
                                                <?php echo htmlspecialchars($quiz['title']); ?>
                                            </h6>
                                            <p class="card-text text-muted small">
                                                <?php echo htmlspecialchars(substr($quiz['description'] ?? '', 0, 100)) . (strlen($quiz['description'] ?? '') > 100 ? '...' : ''); ?>
                                            </p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-muted">
                                                    <i class="bi bi-people me-1"></i>
                                                    <?php echo $quiz['participant_count']; ?> participants
                                                </small>
                                                <small class="text-muted">
                                                    <?php echo format_datetime($quiz['created_at'], 'M j'); ?>
                                                </small>
                                            </div>
                                            <div class="mt-2">
                                                <a href="edit_quiz.php?id=<?php echo $quiz['id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary me-1">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="quiz_details.php?id=<?php echo $quiz['id']; ?>" 
                                                   class="btn btn-sm btn-outline-info">
                                                    <i class="bi bi-eye"></i>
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
                            <h5 class="mt-3 text-muted">No quizzes yet</h5>
                            <p class="text-muted">Create your first quiz to get started!</p>
                            <a href="create_quiz.php" class="btn btn-primary">
                                <i class="bi bi-plus-circle me-2"></i>Create Quiz
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mt-5">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-lightning me-2"></i>Quick Actions
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <a href="create_quiz.php" class="btn btn-primary w-100 py-3">
                                <i class="bi bi-plus-circle d-block mb-2" style="font-size: 2rem;"></i>
                                Create New Quiz
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="my_quizzes.php" class="btn btn-success w-100 py-3">
                                <i class="bi bi-journal-text d-block mb-2" style="font-size: 2rem;"></i>
                                Manage Quizzes
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="profile.php" class="btn btn-info w-100 py-3">
                                <i class="bi bi-person-gear d-block mb-2" style="font-size: 2rem;"></i>
                                Edit Profile
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="browse_quizzes.php" class="btn btn-warning w-100 py-3">
                                <i class="bi bi-search d-block mb-2" style="font-size: 2rem;"></i>
                                Browse Quizzes
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'partials/footer.php'; ?>