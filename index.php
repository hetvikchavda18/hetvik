<?php 
include 'includes/public_header.php'; 

$total_players = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM students"))['c'] ?? 0;
$total_quiz = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM quiz_questions"))['c'] ?? 0;
$total_scores = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM game_leaderboard"))['c'] ?? 0;
?>

<div class="hero-section text-center py-5">
    <div class="container">
        <h1 class="display-3 fw-bold mb-3">Welcome to Cric<span style="color: #00F260;">Pro</span></h1>
        <p class="lead mb-4 text-white-50">The Ultimate Cricket Platform for Player Registrations, Interactive 2D Game, and Quiz Arena.</p>
        <div class="d-flex flex-wrap justify-content-center gap-3">
            <a href="game.php" class="btn btn-warning btn-lg rounded-pill px-4 py-3 fw-bold shadow-lg">
                <i class="fa-solid fa-baseball-bat-ball me-2"></i> Play 2D Game 🎮
            </a>
            <a href="quiz.php" class="btn btn-info btn-lg rounded-pill px-4 py-3 fw-bold shadow-lg text-white">
                <i class="fa-solid fa-gamepad me-2"></i> Quiz Arena ❓
            </a>
            <a href="register_player.php" class="btn btn-success btn-lg rounded-pill px-4 py-3 fw-bold shadow-lg" style="background:#00F260; color:#0a192f; border:none;">
                <i class="fa-solid fa-id-card me-2"></i> Player Registration 🏏
            </a>
        </div>
    </div>
</div>

<div class="container mt-5 pt-2">
    <div class="row text-center g-4">
        <!-- Card 1: Player Registrations -->
        <div class="col-md-4">
            <a href="register_player.php" class="text-decoration-none">
                <div class="card card-custom p-4 border-bottom border-success border-4 h-100 bg-white shadow-sm">
                    <i class="fa-solid fa-id-card fs-1 text-success mb-3"></i>
                    <h5 class="text-dark fw-bold mb-1">Player Registrations</h5>
                    <p class="text-muted small mb-3">Join academy &amp; submit your cricket profile</p>
                    <span class="badge bg-success bg-opacity-10 text-success border border-success px-3 py-2 rounded-pill fw-bold">
                        <?php echo $total_players; ?> Registered &bull; Join Now &rarr;
                    </span>
                </div>
            </a>
        </div>

        <!-- Card 2: 2D Cricket Game -->
        <div class="col-md-4">
            <a href="game.php" class="text-decoration-none">
                <div class="card card-custom p-4 border-bottom border-primary border-4 h-100 bg-white shadow-sm">
                    <i class="fa-solid fa-baseball-bat-ball fs-1 text-primary mb-3"></i>
                    <h5 class="text-dark fw-bold mb-1">2D Cricket Game</h5>
                    <p class="text-muted small mb-3">Real-time timing, super over &amp; wagon wheel</p>
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary px-3 py-2 rounded-pill fw-bold">
                        Play Super Over &rarr;
                    </span>
                </div>
            </a>
        </div>

        <!-- Card 3: Cricket Quiz Arena -->
        <div class="col-md-4">
            <a href="quiz.php" class="text-decoration-none">
                <div class="card card-custom p-4 border-bottom border-warning border-4 h-100 bg-white shadow-sm">
                    <i class="fa-solid fa-gamepad fs-1 text-warning mb-3"></i>
                    <h5 class="text-dark fw-bold mb-1">Cricket Quiz Arena</h5>
                    <p class="text-muted small mb-3">Test your cricket knowledge &amp; win streaks</p>
                    <span class="badge bg-warning bg-opacity-10 text-dark border border-warning px-3 py-2 rounded-pill fw-bold">
                        <?php echo $total_quiz; ?> Questions &bull; Start Quiz &rarr;
                    </span>
                </div>
            </a>
        </div>
    </div>
</div>

<div class="container my-5 py-3">
    <div class="row g-4">
        <!-- 2D Cricket Game & Shot Simulator Spotlight -->
        <div class="col-12">
            <div class="card card-custom p-4 text-white position-relative overflow-hidden" style="background: linear-gradient(135deg, #0a192f, #112240, #0575E6); border: 2px solid rgba(0, 242, 96, 0.4);">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                    <div class="d-flex align-items-center">
                        <div class="bg-white bg-opacity-20 p-3 rounded-circle me-3">
                            <i class="fa-solid fa-baseball-bat-ball fs-2 text-warning"></i>
                        </div>
                        <div>
                            <span class="badge bg-warning text-dark px-3 py-1 rounded-pill fw-bold mb-1"><i class="fa-solid fa-gamepad me-1"></i> New Arcade & Simulator</span>
                            <h3 class="fw-bold mb-0">Play 2D Super Over Cricket Game</h3>
                            <p class="text-white-50 mb-0 mt-1">Experience real-time delivery timing, bat sweet spot physics, sound effects, and 360° wagon wheel shot simulations!</p>
                        </div>
                    </div>
                    <div>
                        <a href="game.php" class="btn btn-success rounded-pill px-4 py-2 fw-bold text-dark shadow-sm text-nowrap" style="background: #00F260; border: none;">
                            <i class="fa-solid fa-play me-2"></i> Play Super Over Now 🏏
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quiz Arena Spotlight -->
        <div class="col-12">
            <div class="card card-custom p-4 text-white position-relative overflow-hidden" style="background: linear-gradient(135deg, #0575E6, #00F260); border: none;">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                    <div class="d-flex align-items-center">
                        <div class="bg-white bg-opacity-20 p-3 rounded-circle me-3">
                            <i class="fa-solid fa-gamepad fs-2 text-white"></i>
                        </div>
                        <div>
                            <span class="badge bg-warning text-dark px-3 py-1 rounded-pill fw-bold mb-1">Interactive Game</span>
                            <h3 class="fw-bold mb-0">Cricket Quiz Arena</h3>
                            <p class="text-white-50 mb-0 mt-1">Challenge your cricket IQ with fast-paced countdown trivia! Earn win streaks and conquer the leaderboard.</p>
                        </div>
                    </div>
                    <div>
                        <a href="quiz.php" class="btn btn-light rounded-pill px-4 py-2 fw-bold text-dark shadow-sm text-nowrap">
                            <i class="fa-solid fa-play me-2 text-success"></i> Play Quiz Now
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/public_footer.php'; ?>


