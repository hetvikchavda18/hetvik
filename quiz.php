<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

$user_id = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 1;
$user_name = $_SESSION['name'] ?? $_SESSION['user_username'] ?? 'Cricketer';

// Handle AJAX score save
if (isset($_POST['action']) && $_POST['action'] === 'save_quiz_score') {
    header('Content-Type: application/json');
    $score = intval($_POST['score'] ?? 0);
    $total = intval($_POST['total'] ?? 10);
    $cat = mysqli_real_escape_string($conn, $_POST['category'] ?? 'All');
    $accuracy = ($total > 0) ? round(($score / $total) * 100, 2) : 0;
    
    $stmt = mysqli_prepare($conn, "INSERT INTO quiz_results (user_id, score, total_questions, accuracy, category) VALUES (?, ?, ?, ?, ?)");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "iiids", $user_id, $score, $total, $accuracy, $cat);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        echo json_encode(['status' => 'success', 'message' => 'Score saved successfully!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => mysqli_error($conn)]);
    }
    exit;
}

include 'includes/public_header.php';

// Fetch all available questions
$questions_query = mysqli_query($conn, "SELECT * FROM quiz_questions ORDER BY RAND()");
$questions = [];
$categories = ['All'];
while ($row = mysqli_fetch_assoc($questions_query)) {
    $questions[] = [
        'id' => $row['id'],
        'question' => $row['question'],
        'option_a' => $row['option_a'],
        'option_b' => $row['option_b'],
        'option_c' => $row['option_c'],
        'option_d' => $row['option_d'],
        'correct' => $row['correct_option'],
        'explanation' => $row['explanation'] ?? '',
        'category' => $row['category'] ?? 'General'
    ];
    if (!in_array($row['category'], $categories) && !empty($row['category'])) {
        $categories[] = $row['category'];
    }
}

// Fetch Leaderboard Top 10
$leaderboard_res = mysqli_query($conn, "
    SELECT qr.*, u.name, u.username 
    FROM quiz_results qr 
    JOIN users u ON qr.user_id = u.id 
    ORDER BY qr.score DESC, qr.accuracy DESC, qr.taken_at ASC 
    LIMIT 10
");
$leaderboard = [];
while ($row = mysqli_fetch_assoc($leaderboard_res)) {
    $leaderboard[] = $row;
}

// Fetch User Personal Stats
$user_stats_res = mysqli_query($conn, "
    SELECT COUNT(*) as total_taken, MAX(score) as best_score, AVG(accuracy) as avg_acc 
    FROM quiz_results 
    WHERE user_id = '$user_id'
");
$user_stats = mysqli_fetch_assoc($user_stats_res);
?>

<style>
:root {
    --primary-accent: #00F260;
    --secondary-accent: #0575E6;
    --dark-bg: #0a192f;
    --card-bg: #112240;
    --card-border: rgba(255, 255, 255, 0.08);
}

.quiz-hero {
    background: linear-gradient(135deg, rgba(10, 25, 47, 0.95), rgba(5, 117, 230, 0.85)), url('https://images.unsplash.com/photo-1540747913346-19e32dc3e97e?auto=format&fit=crop&w=1600&q=80') center/cover;
    color: white;
    padding: 50px 0 35px;
    border-bottom: 2px solid rgba(0, 242, 96, 0.2);
}

.quiz-container {
    max-width: 900px;
    margin: -30px auto 60px;
}

.quiz-card {
    background: #ffffff;
    border-radius: 20px;
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.08);
    border: none;
    overflow: hidden;
}

.category-chip {
    cursor: pointer;
    transition: all 0.3s ease;
    border-radius: 30px;
    padding: 8px 20px;
    font-weight: 600;
    border: 2px solid #e2e8f0;
    background: #f8fafc;
    color: #475569;
}
.category-chip:hover, .category-chip.active {
    background: linear-gradient(135deg, #0575E6, #00F260);
    color: #ffffff;
    border-color: transparent;
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(5, 117, 230, 0.25);
}

.option-btn {
    border: 2px solid #e2e8f0;
    background: #ffffff;
    color: #1e293b;
    border-radius: 14px;
    padding: 16px 20px;
    font-weight: 600;
    text-align: left;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
}
.option-btn:hover:not(:disabled) {
    border-color: #0575E6;
    background: #f0f7ff;
    transform: translateX(4px);
}
.option-btn.correct {
    background: #dcfce7 !important;
    border-color: #22c55e !important;
    color: #15803d !important;
    font-weight: 700;
}
.option-btn.wrong {
    background: #fee2e2 !important;
    border-color: #ef4444 !important;
    color: #b91c1c !important;
}

.opt-prefix {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: #f1f5f9;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    margin-right: 12px;
    color: #475569;
}

.timer-bar-wrap {
    height: 8px;
    background: #e2e8f0;
    border-radius: 4px;
    overflow: hidden;
}
.timer-bar {
    height: 100%;
    width: 100%;
    background: linear-gradient(90deg, #00F260, #0575E6);
    transition: width 1s linear, background-color 0.3s;
}

.stat-pill {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px 18px;
    text-align: center;
}

.leaderboard-row {
    transition: 0.2s;
}
.leaderboard-row:hover {
    background: #f8fafc;
}

.badge-rank-1 { background: linear-gradient(135deg, #ffd700, #ffa500); color: #000; }
.badge-rank-2 { background: linear-gradient(135deg, #c0c0c0, #999999); color: #fff; }
.badge-rank-3 { background: linear-gradient(135deg, #cd7f32, #a0522d); color: #fff; }

.canvas-confetti {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    pointer-events: none;
    z-index: 9999;
}
</style>

<canvas id="confettiCanvas" class="canvas-confetti"></canvas>

<!-- Hero Section -->
<div class="quiz-hero text-center">
    <div class="container">
        <span class="badge bg-success bg-opacity-25 text-white px-3 py-2 rounded-pill mb-3 border border-success">
            <i class="fa-solid fa-trophy text-warning me-1"></i> CricPro Trivia Challenge
        </span>
        <h1 class="display-5 fw-bold mb-2">Cricket Quiz Arena</h1>
        <p class="lead text-white-50 mb-0">Test your cricket knowledge, beat the countdown, and climb the leaderboard!</p>
    </div>
</div>

<div class="container quiz-container">
    <!-- Navigation Pills: Quiz vs Leaderboard -->
    <ul class="nav nav-pills nav-fill bg-white p-2 rounded-pill shadow-sm mb-4 border" id="quizTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active rounded-pill fw-bold" id="quiz-tab-btn" data-bs-toggle="pill" data-bs-target="#quiz-panel">
                <i class="fa-solid fa-gamepad me-2 text-primary"></i> Play Quiz
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link rounded-pill fw-bold" id="leaderboard-tab-btn" data-bs-toggle="pill" data-bs-target="#leaderboard-panel">
                <i class="fa-solid fa-ranking-star me-2 text-warning"></i> Leaderboard
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link rounded-pill fw-bold" id="history-tab-btn" data-bs-toggle="pill" data-bs-target="#history-panel">
                <i class="fa-solid fa-clock-rotate-left me-2 text-success"></i> My Stats
            </button>
        </li>
    </ul>

    <div class="tab-content" id="quizTabContent">
        <!-- QUIZ TAB PANEL -->
        <div class="tab-pane fade show active" id="quiz-panel">
            
            <!-- START SCREEN -->
            <div id="startScreen" class="quiz-card p-4 p-md-5 text-center">
                <div class="mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-circle" style="width: 90px; height: 90px;">
                        <i class="fa-solid fa-bolt fs-1"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-3">Ready for the Cricket Challenge?</h3>
                <p class="text-muted mb-4 mx-auto" style="max-width: 500px;">
                    Answer 10 fast-paced cricket questions. You have 20 seconds per question. Keep a winning streak for bonus points!
                </p>

                <!-- Category Filters -->
                <div class="mb-4">
                    <label class="fw-semibold text-muted small text-uppercase mb-2 d-block">Select Topic Category</label>
                    <div class="d-flex flex-wrap justify-content-center gap-2" id="categoryList">
                        <?php foreach($categories as $index => $cat): ?>
                            <span class="category-chip <?php echo $index === 0 ? 'active' : ''; ?>" data-cat="<?php echo htmlspecialchars($cat); ?>">
                                <?php echo htmlspecialchars($cat); ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Game Rules summary -->
                <div class="row g-3 justify-content-center mb-4 text-start">
                    <div class="col-sm-4">
                        <div class="stat-pill">
                            <i class="fa-regular fa-clock text-primary fs-4 mb-1"></i>
                            <div class="fw-bold">20 Seconds</div>
                            <small class="text-muted">Per question</small>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="stat-pill">
                            <i class="fa-solid fa-fire text-danger fs-4 mb-1"></i>
                            <div class="fw-bold">Streak Multiplier</div>
                            <small class="text-muted">Consecutive bonus</small>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="stat-pill">
                            <i class="fa-solid fa-award text-warning fs-4 mb-1"></i>
                            <div class="fw-bold">Instant Rank</div>
                            <small class="text-muted">Global leaderboard</small>
                        </div>
                    </div>
                </div>

                <button class="btn btn-success btn-lg px-5 py-3 rounded-pill fw-bold shadow-lg" id="btnStartQuiz" style="background: linear-gradient(135deg, #00F260, #0575E6); border: none;">
                    <i class="fa-solid fa-play me-2"></i> Start Quiz Now
                </button>
            </div>

            <!-- ACTIVE QUESTION SCREEN -->
            <div id="questionScreen" class="quiz-card p-4 p-md-5 d-none">
                <!-- Top Status Header -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <span class="badge bg-light text-dark border px-3 py-2 rounded-pill fw-bold" id="qCategoryBadge">Category</span>
                        <span class="badge bg-danger text-white px-3 py-2 rounded-pill ms-2 d-none" id="streakBadge">
                            <i class="fa-solid fa-fire me-1"></i> <span id="streakCount">0</span> Streak!
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <div class="fw-bold fs-5 text-primary" id="qScoreDisplay">
                            <i class="fa-solid fa-star text-warning me-1"></i> <span id="liveScore">0</span> Pts
                        </div>
                        <div class="badge bg-dark px-3 py-2 rounded-pill fs-6" id="timerBadge">
                            <i class="fa-regular fa-clock me-1 text-warning"></i> <span id="timerCount">20</span>s
                        </div>
                    </div>
                </div>

                <!-- Timer Progress Bar -->
                <div class="timer-bar-wrap mb-4">
                    <div class="timer-bar" id="timerProgress"></div>
                </div>

                <!-- Question Count & Text -->
                <div class="mb-4">
                    <div class="text-muted small fw-bold text-uppercase mb-1">
                        Question <span id="currentQNum">1</span> of <span id="totalQNum">10</span>
                    </div>
                    <h4 class="fw-bold text-dark lh-base" id="qText">Loading question...</h4>
                </div>

                <!-- Options List -->
                <div class="row g-3 mb-4" id="optionsContainer">
                    <div class="col-md-6">
                        <button class="option-btn" data-opt="A">
                            <span><span class="opt-prefix">A</span> <span class="opt-text" id="optA">Option A</span></span>
                            <i class="opt-icon fa-solid"></i>
                        </button>
                    </div>
                    <div class="col-md-6">
                        <button class="option-btn" data-opt="B">
                            <span><span class="opt-prefix">B</span> <span class="opt-text" id="optB">Option B</span></span>
                            <i class="opt-icon fa-solid"></i>
                        </button>
                    </div>
                    <div class="col-md-6">
                        <button class="option-btn" data-opt="C">
                            <span><span class="opt-prefix">C</span> <span class="opt-text" id="optC">Option C</span></span>
                            <i class="opt-icon fa-solid"></i>
                        </button>
                    </div>
                    <div class="col-md-6">
                        <button class="option-btn" data-opt="D">
                            <span><span class="opt-prefix">D</span> <span class="opt-text" id="optD">Option D</span></span>
                            <i class="opt-icon fa-solid"></i>
                        </button>
                    </div>
                </div>

                <!-- Explanation Box (revealed on answer) -->
                <div class="alert alert-info border-0 rounded-4 d-none p-3 mb-4 shadow-sm" id="explanationBox">
                    <div class="d-flex">
                        <i class="fa-solid fa-lightbulb text-warning fs-4 me-3 mt-1"></i>
                        <div>
                            <div class="fw-bold mb-1">Cricket Insight:</div>
                            <div id="explanationText" class="small text-secondary">Explanation text here.</div>
                        </div>
                    </div>
                </div>

                <!-- Next Button -->
                <div class="text-end">
                    <button class="btn btn-primary px-4 py-2 rounded-pill fw-bold d-none" id="btnNextQuestion">
                        Next Question <i class="fa-solid fa-arrow-right ms-2"></i>
                    </button>
                </div>
            </div>

            <!-- RESULT / SCORECARD SCREEN -->
            <div id="resultScreen" class="quiz-card p-4 p-md-5 text-center d-none">
                <div class="mb-4">
                    <div id="resultBadgeIcon" class="d-inline-flex align-items-center justify-content-center rounded-circle shadow-lg" style="width: 110px; height: 110px; background: linear-gradient(135deg, #ffd700, #ff8c00); color: white;">
                        <i class="fa-solid fa-trophy fs-1"></i>
                    </div>
                </div>
                
                <h2 class="fw-bold mb-1" id="resultTitle">Outstanding Performance!</h2>
                <p class="text-muted mb-4" id="resultSubtitle">You showed true cricket mastery.</p>

                <!-- Key Metrics Cards -->
                <div class="row g-3 justify-content-center mb-4">
                    <div class="col-sm-3 col-6">
                        <div class="stat-pill border-primary border-2">
                            <div class="text-muted small">Score</div>
                            <div class="fs-3 fw-bold text-primary" id="resFinalScore">0</div>
                            <small class="text-muted" id="resMaxScore">/ 10</small>
                        </div>
                    </div>
                    <div class="col-sm-3 col-6">
                        <div class="stat-pill border-success border-2">
                            <div class="text-muted small">Accuracy</div>
                            <div class="fs-3 fw-bold text-success" id="resAccuracy">0%</div>
                            <small class="text-muted">Percentage</small>
                        </div>
                    </div>
                    <div class="col-sm-3 col-6">
                        <div class="stat-pill border-warning border-2">
                            <div class="text-muted small">Max Streak</div>
                            <div class="fs-3 fw-bold text-warning" id="resMaxStreak">0</div>
                            <small class="text-muted">Correct in a row</small>
                        </div>
                    </div>
                    <div class="col-sm-3 col-6">
                        <div class="stat-pill border-info border-2">
                            <div class="text-muted small">Speed</div>
                            <div class="fs-3 fw-bold text-info" id="resAvgTime">0s</div>
                            <small class="text-muted">Avg per question</small>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="d-flex justify-content-center gap-3 mb-5">
                    <button class="btn btn-outline-dark rounded-pill px-4 py-2 fw-bold" id="btnPlayAgain">
                        <i class="fa-solid fa-rotate-right me-2"></i> Play Again
                    </button>
                    <button class="btn btn-primary rounded-pill px-4 py-2 fw-bold" id="btnToggleReview">
                        <i class="fa-solid fa-list-check me-2"></i> Review Answers
                    </button>
                </div>

                <!-- Review Section (collapsible) -->
                <div id="reviewContainer" class="text-start d-none">
                    <h5 class="fw-bold border-bottom pb-2 mb-3"><i class="fa-solid fa-clipboard-question text-primary me-2"></i>Detailed Question Review</h5>
                    <div id="reviewList" class="d-flex flex-column gap-3"></div>
                </div>
            </div>

        </div>

        <!-- LEADERBOARD TAB PANEL -->
        <div class="tab-pane fade" id="leaderboard-panel">
            <div class="quiz-card p-4 p-md-5">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="fw-bold mb-1"><i class="fa-solid fa-trophy text-warning me-2"></i>Hall of Fame</h4>
                        <p class="text-muted small mb-0">Top cricket minds with highest scores & accuracy.</p>
                    </div>
                    <span class="badge bg-primary rounded-pill px-3 py-2">Updated Live</span>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 70px;">Rank</th>
                                <th>Player</th>
                                <th>Category</th>
                                <th class="text-center">Score</th>
                                <th class="text-center">Accuracy</th>
                                <th class="text-end">Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($leaderboard) > 0): ?>
                                <?php foreach($leaderboard as $idx => $row): 
                                    $rank = $idx + 1;
                                    $rankBadgeClass = ($rank == 1) ? 'badge-rank-1' : (($rank == 2) ? 'badge-rank-2' : (($rank == 3) ? 'badge-rank-3' : 'bg-light text-dark border'));
                                    $is_current_user = ($row['user_id'] == $user_id);
                                ?>
                                <tr class="leaderboard-row <?php echo $is_current_user ? 'table-success bg-opacity-25' : ''; ?>">
                                    <td class="text-center">
                                        <span class="badge rounded-circle p-2 <?php echo $rankBadgeClass; ?>" style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; font-weight: bold;">
                                            <?php if($rank == 1): ?><i class="fa-solid fa-crown"></i>
                                            <?php else: echo $rank; endif; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($row['name'] ?: $row['username']); ?> <?php if($is_current_user) echo "<span class='badge bg-success ms-1 small'>You</span>"; ?></div>
                                        <small class="text-muted">@<?php echo htmlspecialchars($row['username']); ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill px-2 py-1"><?php echo htmlspecialchars($row['category']); ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="fw-bold text-primary fs-6"><?php echo $row['score']; ?></span> <span class="text-muted small">/ <?php echo $row['total_questions']; ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success rounded-pill px-2 py-1"><?php echo number_format($row['accuracy'], 0); ?>%</span>
                                    </td>
                                    <td class="text-end text-muted small">
                                        <?php echo date('d M, Y', strtotime($row['taken_at'])); ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="fa-solid fa-hourglass-start fs-3 mb-2 d-block"></i>
                                        No quiz records yet. Be the first to play and top the leaderboard!
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- USER STATS TAB PANEL -->
        <div class="tab-pane fade" id="history-panel">
            <div class="quiz-card p-4 p-md-5">
                <h4 class="fw-bold mb-4"><i class="fa-solid fa-chart-line text-success me-2"></i>My Trivia Stats</h4>

                <div class="row g-4 mb-4">
                    <div class="col-md-4">
                        <div class="card p-4 border-0 bg-light rounded-4 text-center">
                            <i class="fa-solid fa-gamepad text-primary fs-2 mb-2"></i>
                            <div class="text-muted small text-uppercase fw-semibold">Quizzes Completed</div>
                            <div class="fs-2 fw-bold text-dark"><?php echo $user_stats['total_taken'] ?? 0; ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card p-4 border-0 bg-light rounded-4 text-center">
                            <i class="fa-solid fa-trophy text-warning fs-2 mb-2"></i>
                            <div class="text-muted small text-uppercase fw-semibold">Personal Best Score</div>
                            <div class="fs-2 fw-bold text-warning"><?php echo $user_stats['best_score'] ?? 0; ?> <small class="fs-6 text-muted">Pts</small></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card p-4 border-0 bg-light rounded-4 text-center">
                            <i class="fa-solid fa-bullseye text-success fs-2 mb-2"></i>
                            <div class="text-muted small text-uppercase fw-semibold">Average Accuracy</div>
                            <div class="fs-2 fw-bold text-success"><?php echo number_format($user_stats['avg_acc'] ?? 0, 1); ?>%</div>
                        </div>
                    </div>
                </div>

                <div class="text-center mt-3">
                    <button class="btn btn-primary rounded-pill px-4 py-2 fw-bold" onclick="document.getElementById('quiz-tab-btn').click();">
                        <i class="fa-solid fa-play me-2"></i> Play Another Quiz
                    </button>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
// Pool of all questions fetched from DB
const allQuestionsPool = <?php echo json_encode($questions); ?>;

let activeQuestions = [];
let currentIndex = 0;
let score = 0;
let streak = 0;
let maxStreak = 0;
let timerInterval = null;
let timeLeft = 20;
let userAnswers = []; // records question, chosen, correct, isCorrect, timeSpent
let startTime = null;
let selectedCategory = 'All';

// Web Audio API Synthesizer for lightweight dynamic SFX
const AudioFX = {
    ctx: null,
    init() {
        if (!this.ctx) {
            const AudioContext = window.AudioContext || window.webkitAudioContext;
            if (AudioContext) this.ctx = new AudioContext();
        }
    },
    playCorrect() {
        this.init();
        if (!this.ctx) return;
        const osc = this.ctx.createOscillator();
        const gain = this.ctx.createGain();
        osc.connect(gain);
        gain.connect(this.ctx.destination);
        osc.type = 'sine';
        osc.frequency.setValueAtTime(523.25, this.ctx.currentTime); // C5
        osc.frequency.setValueAtTime(659.25, this.ctx.currentTime + 0.1); // E5
        osc.frequency.setValueAtTime(783.99, this.ctx.currentTime + 0.2); // G5
        gain.gain.setValueAtTime(0.2, this.ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, this.ctx.currentTime + 0.4);
        osc.start();
        osc.stop(this.ctx.currentTime + 0.4);
    },
    playWrong() {
        this.init();
        if (!this.ctx) return;
        const osc = this.ctx.createOscillator();
        const gain = this.ctx.createGain();
        osc.connect(gain);
        gain.connect(this.ctx.destination);
        osc.type = 'sawtooth';
        osc.frequency.setValueAtTime(220, this.ctx.currentTime); // A3
        osc.frequency.setValueAtTime(180, this.ctx.currentTime + 0.15);
        gain.gain.setValueAtTime(0.2, this.ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, this.ctx.currentTime + 0.35);
        osc.start();
        osc.stop(this.ctx.currentTime + 0.35);
    }
};

// Canvas Confetti
function triggerConfetti() {
    const canvas = document.getElementById('confettiCanvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;

    const pieces = [];
    const colors = ['#00F260', '#0575E6', '#ffd700', '#ff007f', '#00e5ff'];
    for (let i = 0; i < 120; i++) {
        pieces.push({
            x: Math.random() * canvas.width,
            y: Math.random() * -canvas.height,
            size: Math.random() * 8 + 5,
            color: colors[Math.floor(Math.random() * colors.length)],
            speedY: Math.random() * 5 + 3,
            speedX: Math.random() * 4 - 2,
            rotation: Math.random() * 360,
            rotSpeed: Math.random() * 10 - 5
        });
    }

    let animationFrame;
    let frames = 0;
    function render() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        pieces.forEach(p => {
            p.y += p.speedY;
            p.x += p.speedX;
            p.rotation += p.rotSpeed;
            ctx.save();
            ctx.translate(p.x, p.y);
            ctx.rotate((p.rotation * Math.PI) / 180);
            ctx.fillStyle = p.color;
            ctx.fillRect(-p.size / 2, -p.size / 2, p.size, p.size);
            ctx.restore();
        });
        frames++;
        if (frames < 180) {
            animationFrame = requestAnimationFrame(render);
        } else {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            cancelAnimationFrame(animationFrame);
        }
    }
    render();
}

// Category filter click
document.querySelectorAll('.category-chip').forEach(chip => {
    chip.addEventListener('click', function() {
        document.querySelectorAll('.category-chip').forEach(c => c.classList.remove('active'));
        this.classList.add('active');
        selectedCategory = this.dataset.cat;
    });
});

// Start Quiz Button
document.getElementById('btnStartQuiz').addEventListener('click', function() {
    startQuiz();
});

function startQuiz() {
    let filtered = allQuestionsPool;
    if (selectedCategory !== 'All') {
        filtered = allQuestionsPool.filter(q => q.category === selectedCategory);
    }
    if (filtered.length === 0) {
        filtered = allQuestionsPool;
    }

    // Shuffle and pick up to 10
    activeQuestions = [...filtered].sort(() => Math.random() - 0.5).slice(0, 10);
    currentIndex = 0;
    score = 0;
    streak = 0;
    maxStreak = 0;
    userAnswers = [];

    document.getElementById('startScreen').classList.add('d-none');
    document.getElementById('resultScreen').classList.add('d-none');
    document.getElementById('questionScreen').classList.remove('d-none');

    document.getElementById('totalQNum').textContent = activeQuestions.length;
    document.getElementById('liveScore').textContent = '0';

    loadQuestion();
}

function loadQuestion() {
    clearInterval(timerInterval);
    const q = activeQuestions[currentIndex];

    document.getElementById('currentQNum').textContent = currentIndex + 1;
    document.getElementById('qCategoryBadge').textContent = q.category;
    document.getElementById('qText').textContent = q.question;
    document.getElementById('optA').textContent = q.option_a;
    document.getElementById('optB').textContent = q.option_b;
    document.getElementById('optC').textContent = q.option_c;
    document.getElementById('optD').textContent = q.option_d;

    document.getElementById('explanationBox').classList.add('d-none');
    document.getElementById('btnNextQuestion').classList.add('d-none');

    // Reset option buttons
    document.querySelectorAll('.option-btn').forEach(btn => {
        btn.classList.remove('correct', 'wrong');
        btn.disabled = false;
        const icon = btn.querySelector('.opt-icon');
        icon.className = 'opt-icon fa-solid';
    });

    // Start 20s Countdown Timer
    timeLeft = 20;
    updateTimerDisplay();
    startTime = Date.now();

    timerInterval = setInterval(() => {
        timeLeft--;
        updateTimerDisplay();
        if (timeLeft <= 0) {
            clearInterval(timerInterval);
            handleTimeUp();
        }
    }, 1000);
}

function updateTimerDisplay() {
    const timerCount = document.getElementById('timerCount');
    const timerProgress = document.getElementById('timerProgress');
    timerCount.textContent = timeLeft;

    const pct = (timeLeft / 20) * 100;
    timerProgress.style.width = pct + '%';

    if (timeLeft <= 5) {
        timerProgress.style.background = '#ef4444';
        timerCount.parentElement.classList.add('bg-danger');
        timerCount.parentElement.classList.remove('bg-dark');
    } else {
        timerProgress.style.background = 'linear-gradient(90deg, #00F260, #0575E6)';
        timerCount.parentElement.classList.add('bg-dark');
        timerCount.parentElement.classList.remove('bg-danger');
    }
}

// Handle Option Click
document.querySelectorAll('.option-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        clearInterval(timerInterval);
        const selectedOpt = this.dataset.opt;
        const q = activeQuestions[currentIndex];
        const timeSpent = Math.round((Date.now() - startTime) / 1000);

        // Disable all buttons
        document.querySelectorAll('.option-btn').forEach(b => b.disabled = true);

        const isCorrect = (selectedOpt.toUpperCase() === q.correct.toUpperCase());

        if (isCorrect) {
            score++;
            streak++;
            if (streak > maxStreak) maxStreak = streak;
            this.classList.add('correct');
            this.querySelector('.opt-icon').className = 'opt-icon fa-solid fa-check text-success';
            AudioFX.playCorrect();

            if (streak >= 2) {
                const streakBadge = document.getElementById('streakBadge');
                document.getElementById('streakCount').textContent = streak;
                streakBadge.classList.remove('d-none');
            }
        } else {
            streak = 0;
            document.getElementById('streakBadge').classList.add('d-none');
            this.classList.add('wrong');
            this.querySelector('.opt-icon').className = 'opt-icon fa-solid fa-xmark text-danger';
            AudioFX.playWrong();

            // Highlight the correct one
            document.querySelectorAll('.option-btn').forEach(b => {
                if (b.dataset.opt.toUpperCase() === q.correct.toUpperCase()) {
                    b.classList.add('correct');
                    b.querySelector('.opt-icon').className = 'opt-icon fa-solid fa-check text-success';
                }
            });
        }

        document.getElementById('liveScore').textContent = score;

        // Record response
        userAnswers.push({
            question: q.question,
            options: { A: q.option_a, B: q.option_b, C: q.option_c, D: q.option_d },
            selected: selectedOpt,
            correct: q.correct,
            isCorrect: isCorrect,
            explanation: q.explanation,
            timeSpent: timeSpent
        });

        // Show explanation
        if (q.explanation) {
            document.getElementById('explanationText').textContent = q.explanation;
            document.getElementById('explanationBox').classList.remove('d-none');
        }

        // Show Next button or automatically move
        const btnNext = document.getElementById('btnNextQuestion');
        btnNext.classList.remove('d-none');
        if (currentIndex === activeQuestions.length - 1) {
            btnNext.innerHTML = 'See Results <i class="fa-solid fa-trophy ms-2"></i>';
        } else {
            btnNext.innerHTML = 'Next Question <i class="fa-solid fa-arrow-right ms-2"></i>';
        }
    });
});

function handleTimeUp() {
    const q = activeQuestions[currentIndex];
    document.querySelectorAll('.option-btn').forEach(b => {
        b.disabled = true;
        if (b.dataset.opt.toUpperCase() === q.correct.toUpperCase()) {
            b.classList.add('correct');
            b.querySelector('.opt-icon').className = 'opt-icon fa-solid fa-check text-success';
        }
    });
    streak = 0;
    document.getElementById('streakBadge').classList.add('d-none');
    AudioFX.playWrong();

    userAnswers.push({
        question: q.question,
        options: { A: q.option_a, B: q.option_b, C: q.option_c, D: q.option_d },
        selected: 'Time Out',
        correct: q.correct,
        isCorrect: false,
        explanation: q.explanation,
        timeSpent: 20
    });

    if (q.explanation) {
        document.getElementById('explanationText').textContent = q.explanation;
        document.getElementById('explanationBox').classList.remove('d-none');
    }

    const btnNext = document.getElementById('btnNextQuestion');
    btnNext.classList.remove('d-none');
    if (currentIndex === activeQuestions.length - 1) {
        btnNext.innerHTML = 'See Results <i class="fa-solid fa-trophy ms-2"></i>';
    } else {
        btnNext.innerHTML = 'Next Question <i class="fa-solid fa-arrow-right ms-2"></i>';
    }
}

// Next Question Click
document.getElementById('btnNextQuestion').addEventListener('click', function() {
    currentIndex++;
    if (currentIndex < activeQuestions.length) {
        loadQuestion();
    } else {
        showResults();
    }
});

// Show Results
function showResults() {
    clearInterval(timerInterval);
    document.getElementById('questionScreen').classList.add('d-none');
    document.getElementById('resultScreen').classList.remove('d-none');

    const total = activeQuestions.length;
    const accuracy = Math.round((score / total) * 100);
    const totalTime = userAnswers.reduce((acc, a) => acc + a.timeSpent, 0);
    const avgTime = (totalTime / total).toFixed(1);

    document.getElementById('resFinalScore').textContent = score;
    document.getElementById('resMaxScore').textContent = '/ ' + total;
    document.getElementById('resAccuracy').textContent = accuracy + '%';
    document.getElementById('resMaxStreak').textContent = maxStreak;
    document.getElementById('resAvgTime').textContent = avgTime + 's';

    // Customize Title & Badge based on performance
    const resTitle = document.getElementById('resultTitle');
    const resSubtitle = document.getElementById('resultSubtitle');
    const resBadge = document.getElementById('resultBadgeIcon');

    if (accuracy >= 90) {
        resTitle.textContent = 'Cricket Maestro 👑';
        resSubtitle.textContent = 'Unbelievable knowledge! You are a walking cricket encyclopedia!';
        resBadge.style.background = 'linear-gradient(135deg, #ffd700, #ff8c00)';
        triggerConfetti();
    } else if (accuracy >= 70) {
        resTitle.textContent = 'Century Maker 🏏';
        resSubtitle.textContent = 'Great innings! Solid grasp of cricket records and lore.';
        resBadge.style.background = 'linear-gradient(135deg, #00F260, #0575E6)';
        triggerConfetti();
    } else if (accuracy >= 50) {
        resTitle.textContent = 'All-Rounder ⭐';
        resSubtitle.textContent = 'Good effort! A little more practice and you will top the leaderboard.';
        resBadge.style.background = 'linear-gradient(135deg, #0575E6, #112240)';
    } else {
        resTitle.textContent = 'Keep Training 🧢';
        resSubtitle.textContent = 'Cricket is full of surprises. Give it another shot!';
        resBadge.style.background = 'linear-gradient(135deg, #64748b, #334155)';
    }

    // Save score to server via AJAX
    fetch('quiz.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
            action: 'save_quiz_score',
            score: score,
            total: total,
            category: selectedCategory
        })
    }).then(res => res.json()).then(data => {
        console.log('Score saved:', data);
    }).catch(err => console.error(err));

    buildReviewList();
}

function buildReviewList() {
    const list = document.getElementById('reviewList');
    list.innerHTML = '';

    userAnswers.forEach((ans, i) => {
        const item = document.createElement('div');
        item.className = `card p-3 border-0 ${ans.isCorrect ? 'bg-success' : 'bg-danger'} bg-opacity-10 rounded-3`;
        
        let correctText = ans.options[ans.correct] || ans.correct;
        let chosenText = ans.options[ans.selected] || ans.selected;

        item.innerHTML = `
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div class="fw-bold"><span class="badge ${ans.isCorrect ? 'bg-success' : 'bg-danger'} me-2">Q${i+1}</span> ${ans.question}</div>
                <span class="badge ${ans.isCorrect ? 'bg-success' : 'bg-danger'} rounded-pill">${ans.isCorrect ? 'Correct' : 'Incorrect'}</span>
            </div>
            <div class="small text-secondary mb-1">
                <strong>Your Answer:</strong> <span class="${ans.isCorrect ? 'text-success fw-bold' : 'text-danger fw-bold'}">${ans.selected}: ${chosenText}</span>
            </div>
            ${!ans.isCorrect ? `<div class="small text-success mb-1"><strong>Correct Answer:</strong> ${ans.correct}: ${correctText}</div>` : ''}
            ${ans.explanation ? `<div class="small text-muted fst-italic mt-2 border-top pt-2"><i class="fa-solid fa-circle-info me-1 text-primary"></i> ${ans.explanation}</div>` : ''}
        `;
        list.appendChild(item);
    });
}

// Review Toggle Button
document.getElementById('btnToggleReview').addEventListener('click', function() {
    const rev = document.getElementById('reviewContainer');
    rev.classList.toggle('d-none');
    if (!rev.classList.contains('d-none')) {
        rev.scrollIntoView({ behavior: 'smooth' });
    }
});

// Play Again Button
document.getElementById('btnPlayAgain').addEventListener('click', function() {
    document.getElementById('resultScreen').classList.add('d-none');
    document.getElementById('startScreen').classList.remove('d-none');
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
