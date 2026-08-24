<?php include '../db.php'; ?>
<?php include 'includes/header.php'; ?>

<?php
$total_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM students"))['c'] ?? 0;
$approved_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM students WHERE status='approved'"))['c'] ?? 0;
$quiz_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM quiz_questions"))['c'] ?? 0;
$game_scores_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM game_leaderboard"))['c'] ?? 0;
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold text-dark m-0">Dashboard Overview</h2>
        <p class="text-muted">Welcome back, <strong><?php echo $_SESSION['admin_user'] ?? $_SESSION['name'] ?? 'Admin'; ?></strong></p>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card card-stat bg-primary text-white p-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-1 text-white-50">Total Registrations</h5>
                    <h2 class="fw-bold mb-0"><?php echo $total_students; ?></h2>
                </div>
                <i class="fa-solid fa-users fs-1 opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat bg-success text-white p-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-1 text-white-50">Approved Players</h5>
                    <h2 class="fw-bold mb-0"><?php echo $approved_students; ?></h2>
                </div>
                <i class="fa-solid fa-id-card-clip fs-1 opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat bg-warning text-dark p-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-1 text-dark-50" style="opacity: 0.7;">Quiz Questions</h5>
                    <h2 class="fw-bold mb-0"><?php echo $quiz_count; ?></h2>
                </div>
                <i class="fa-solid fa-question-circle fs-1 opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat bg-danger text-white p-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-1 text-white-50">Game High Scores</h5>
                    <h2 class="fw-bold mb-0"><?php echo $game_scores_count; ?></h2>
                </div>
                <i class="fa-solid fa-trophy fs-1 opacity-50"></i>
            </div>
        </div>
    </div>
</div>

<!-- Game Spotlight in Admin Dashboard -->
<div class="card border-0 shadow-sm rounded-4 p-4 text-white mb-4" style="background: linear-gradient(135deg, #0a192f, #112240, #0575E6); border-left: 5px solid #00F260 !important;">
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div class="d-flex align-items-center">
            <div class="bg-white bg-opacity-20 p-3 rounded-circle me-3">
                <i class="fa-solid fa-baseball-bat-ball fs-1 text-warning"></i>
            </div>
            <div>
                <span class="badge bg-warning text-dark px-3 py-1 rounded-pill fw-bold mb-1"><i class="fa-solid fa-gamepad me-1"></i> Interactive Game & Simulator</span>
                <h3 class="fw-bold mb-0">2D Super Over Cricket Game & Shot Simulator</h3>
                <p class="text-white-50 mb-0 mt-1">Play real-time batting arcade with sound effects, sweet spot timing bar, and 360° wagon wheel physics.</p>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="../game.php" target="_blank" class="btn btn-success rounded-pill px-4 py-2 fw-bold text-dark shadow-sm text-nowrap" style="background: #00F260; border: none;">
                <i class="fa-solid fa-play me-1"></i> Play Game 🎮
            </a>
            <a href="game_scores.php" class="btn btn-outline-light rounded-pill px-3 py-2 fw-semibold text-nowrap">
                <i class="fa-solid fa-trophy text-warning me-1"></i> View Scores
            </a>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-8">
        <div class="card card-stat p-4 h-100">
            <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-chart-simple text-primary me-2"></i> Quick System Shortcuts</h5>
            <div class="row g-3">
                <div class="col-md-6">
                    <a href="approvals.php" class="text-decoration-none">
                        <div class="p-3 border rounded-3 bg-light hover-shadow text-center">
                            <i class="fa-solid fa-check-to-slot fs-2 text-success mb-2"></i>
                            <h6 class="fw-bold text-dark mb-0">Player Approvals</h6>
                            <small class="text-muted">Review incoming player registrations</small>
                        </div>
                    </a>
                </div>
                <div class="col-md-6">
                    <a href="manage_quiz.php" class="text-decoration-none">
                        <div class="p-3 border rounded-3 bg-light hover-shadow text-center">
                            <i class="fa-solid fa-gamepad fs-2 text-warning mb-2"></i>
                            <h6 class="fw-bold text-dark mb-0">Manage Quiz Arena</h6>
                            <small class="text-muted">Edit trivia questions & explanations</small>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card card-stat p-4 h-100 text-center">
            <h5 class="fw-bold mb-3">Quick Actions</h5>
            <a href="../game.php" target="_blank" class="btn btn-warning w-100 fw-bold py-2 mb-2 shadow-sm"><i class="fa-solid fa-baseball-bat-ball me-2"></i> Play 2D Cricket Game 🎮</a>
            <a href="game_scores.php" class="btn btn-outline-dark w-100 fw-bold py-2 mb-2"><i class="fa-solid fa-trophy text-warning me-2"></i> Game Leaderboard</a>
            <a href="users.php" class="btn btn-outline-primary w-100 fw-bold py-2 mb-2"><i class="fa-solid fa-users me-2"></i> Manage Users</a>
            <a href="approvals.php" class="btn btn-outline-success w-100 fw-bold py-2"><i class="fa-solid fa-check-to-slot me-2"></i> Player Approvals</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
