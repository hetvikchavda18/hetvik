<?php 
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

// Handle AJAX Score Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_game_score'])) {
    header('Content-Type: application/json');
    $player_name = trim(mysqli_real_escape_string($conn, $_POST['player_name'] ?? ($_SESSION['name'] ?? $_SESSION['user_username'] ?? 'Anonymous')));
    $score = intval($_POST['score'] ?? 0);
    $sixes = intval($_POST['sixes'] ?? 0);
    $fours = intval($_POST['fours'] ?? 0);
    $balls_faced = intval($_POST['balls_faced'] ?? 6);
    $game_mode = trim(mysqli_real_escape_string($conn, $_POST['game_mode'] ?? 'Super Over'));
    $result = trim(mysqli_real_escape_string($conn, $_POST['result'] ?? 'Completed'));
    $user_id = intval($_SESSION['user_id'] ?? 0);

    $ins_sql = "INSERT INTO game_leaderboard (user_id, player_name, game_mode, score, sixes, fours, balls_faced, result) 
                VALUES ($user_id, '$player_name', '$game_mode', $score, $sixes, $fours, $balls_faced, '$result')";
    
    if (mysqli_query($conn, $ins_sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Score saved successfully!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => mysqli_error($conn)]);
    }
    exit;
}

include 'includes/public_header.php';

// Fetch Top 10 High Scores
$leaderboard_res = mysqli_query($conn, "SELECT * FROM game_leaderboard ORDER BY score DESC, sixes DESC LIMIT 10");
$current_user_name = htmlspecialchars($_SESSION['name'] ?? $_SESSION['user_username'] ?? 'Player 1');
?>

<style>
    .game-hero {
        background: linear-gradient(135deg, #060e1a 0%, #0a192f 50%, #0f3460 100%);
        padding: 35px 0 25px;
        color: white;
        border-bottom: 2px solid #00F260;
    }
    .game-tab-btn {
        border-radius: 30px;
        padding: 9px 22px;
        font-weight: 700;
        font-size: 0.95rem;
        transition: all 0.25s ease;
    }
    .game-canvas-container {
        background: #060e1a;
        border-radius: 20px;
        border: 2px solid rgba(0, 242, 96, 0.3);
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5), 0 0 20px rgba(0, 242, 96, 0.15);
        position: relative;
        overflow: hidden;
    }
    #cricketGameCanvas {
        display: block;
        margin: 0 auto;
        max-width: 100%;
        background: radial-gradient(circle at center, #1b4d24 0%, #103318 60%, #07190b 100%);
        cursor: pointer;
    }
    #wagonWheelCanvas {
        display: block;
        margin: 0 auto;
        max-width: 100%;
        background: radial-gradient(circle at center, #16381d 0%, #0d2613 65%, #051409 100%);
        cursor: crosshair;
    }
    .game-hud {
        background: rgba(10, 25, 47, 0.85);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(0, 242, 96, 0.3);
        border-radius: 15px;
        padding: 12px 18px;
        color: white;
    }
    .control-btn {
        background: #112240;
        border: 2px solid #00F260;
        color: #00F260;
        font-weight: 800;
        border-radius: 12px;
        padding: 12px 15px;
        transition: all 0.15s;
    }
    .control-btn:hover {
        background: rgba(0, 242, 96, 0.15);
    }
    .control-btn:active, .control-btn.active {
        background: #00F260;
        color: #0a192f;
        transform: scale(0.96);
    }
    .commentary-ticker {
        background: #0a192f;
        border-left: 4px solid #00F260;
        border-radius: 8px;
        padding: 8px 12px;
        color: #e2e8f0;
        font-family: monospace;
        font-size: 0.85rem;
    }
    .shot-card {
        background: white;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        transition: all 0.25s;
        cursor: pointer;
    }
    .shot-card:hover, .shot-card.active {
        border-color: #00F260;
        transform: translateY(-3px);
        box-shadow: 0 6px 18px rgba(0, 242, 96, 0.15);
    }
</style>

<!-- Game Hero Section -->
<div class="game-hero">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <span class="badge bg-warning text-dark px-3 py-1 rounded-pill fw-bold mb-2">
                    <i class="fa-solid fa-gamepad me-1"></i> Interactive 2D Simulator & Arcade
                </span>
                <h1 class="display-5 fw-bold text-white mb-1">CricPro Super Over Arcade</h1>
                <p class="text-white-50 lead mb-0" style="font-size: 1.05rem;">Play real-time 6-ball batting chase with sound effects, sweet spot timing, and 360° wagon wheel physics!</p>
            </div>
            <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                <div class="d-inline-flex align-items-center bg-dark p-2 rounded-pill border border-secondary">
                    <span class="text-white-50 small me-2 ps-2"><i class="fa-solid fa-volume-high text-success me-1"></i>Sound:</span>
                    <button id="soundToggleBtn" class="btn btn-sm btn-success rounded-pill px-3 fw-bold" onclick="toggleSound()">
                        ON
                    </button>
                    <span class="text-white-50 small mx-2">|</span>
                    <button id="langToggleBtn" class="btn btn-sm btn-outline-light rounded-pill px-2 fw-bold" onclick="toggleLanguage()">
                        🌐 ગુજરાતી / ENG
                    </button>
                </div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="d-flex flex-wrap gap-2 mt-4">
            <button class="btn btn-success game-tab-btn active" onclick="switchGameTab('arcade')">
                <i class="fa-solid fa-baseball-bat-ball me-2"></i> 🎮 Super Over Arcade Game
            </button>
            <button class="btn btn-outline-light game-tab-btn" onclick="switchGameTab('simulator')">
                <i class="fa-solid fa-compass-drafting me-2"></i> 🏏 360° Shot Simulator & Wagon Wheel
            </button>
            <button class="btn btn-outline-light game-tab-btn" onclick="switchGameTab('leaderboard')">
                <i class="fa-solid fa-trophy text-warning me-2"></i> 🏆 Hall of Fame Leaderboard
            </button>
        </div>
    </div>
</div>

<div class="container my-4">
    <!-- TAB 1: 2D Playable Cricket Arcade Game -->
    <div id="tab-arcade" class="game-tab-content">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="game-canvas-container p-2">
                    <!-- HUD Scoreboard Overlay -->
                    <div class="game-hud mb-2">
                        <div class="row text-center align-items-center g-2">
                            <div class="col-3 border-end border-secondary">
                                <small class="text-white-50 text-uppercase d-block" style="font-size: 0.7rem;">Target</small>
                                <span class="fs-4 fw-bold text-warning" id="hudTarget">18</span> <small class="text-white-50">Runs</small>
                            </div>
                            <div class="col-3 border-end border-secondary">
                                <small class="text-white-50 text-uppercase d-block" style="font-size: 0.7rem;">Score</small>
                                <span class="fs-4 fw-bold text-success" id="hudScore">0</span> <small class="text-white-50">/ <span id="hudWickets">0</span></small>
                            </div>
                            <div class="col-3 border-end border-secondary">
                                <small class="text-white-50 text-uppercase d-block" style="font-size: 0.7rem;">Balls Left</small>
                                <span class="fs-4 fw-bold text-info" id="hudBalls">6</span> <small class="text-white-50">Balls</small>
                            </div>
                            <div class="col-3">
                                <small class="text-white-50 text-uppercase d-block" style="font-size: 0.7rem;">Need</small>
                                <span class="fs-4 fw-bold text-danger" id="hudNeed">18</span> <small class="text-white-50">Off <span id="hudNeedBalls">6</span></small>
                            </div>
                        </div>
                    </div>

                    <!-- Canvas -->
                    <canvas id="cricketGameCanvas" width="600" height="480"></canvas>

                    <!-- Timing Bar -->
                    <div class="mt-2 px-3 py-2 bg-dark rounded-3 border border-secondary">
                        <div class="d-flex justify-content-between align-items-center mb-1 text-white-50 small">
                            <span><i class="fa-solid fa-stopwatch text-warning me-1"></i> Hit Timing Bar:</span>
                            <span id="timingFeedback" class="fw-bold text-warning">READY FOR DELIVERY (Click Bowl Ball)</span>
                        </div>
                        <div class="progress" style="height: 12px; background: #112240;">
                            <div id="timingIndicator" class="progress-bar bg-success progress-bar-striped progress-bar-animated" style="width: 50%;"></div>
                        </div>
                    </div>
                </div>

                <!-- Action Controls & Touch Pad -->
                <div class="card border-0 shadow-sm rounded-4 p-3 mt-3 bg-white">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-gamepad text-success me-2"></i> Batting Controls:</h6>
                        <div class="d-flex align-items-center gap-2">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" id="autoBowlCheck" checked>
                                <label class="form-check-label small fw-bold text-dark" for="autoBowlCheck">Auto-Bowl Next</label>
                            </div>
                            <span class="badge bg-light text-muted border">Keys: Space / W / A / S / D</span>
                        </div>
                    </div>

                    <!-- Shot Buttons -->
                    <div class="row g-2 text-center mb-3">
                        <div class="col-6 col-md-3">
                            <button class="control-btn w-100" onclick="triggerBatShot('COVER_DRIVE')">
                                <i class="fa-solid fa-arrow-left me-1"></i> Cover Drive (A)
                            </button>
                        </div>
                        <div class="col-6 col-md-3">
                            <button class="control-btn w-100" onclick="triggerBatShot('STRAIGHT_LOFT')">
                                <i class="fa-solid fa-arrow-up me-1"></i> Straight Loft (W)
                            </button>
                        </div>
                        <div class="col-6 col-md-3">
                            <button class="control-btn w-100" onclick="triggerBatShot('PULL_SHOT')">
                                <i class="fa-solid fa-arrow-right me-1"></i> Pull Shot (D)
                            </button>
                        </div>
                        <div class="col-6 col-md-3">
                            <button class="control-btn w-100" onclick="triggerBatShot('HELICOPTER')">
                                <i class="fa-solid fa-bolt me-1"></i> Helicopter (S/Space)
                            </button>
                        </div>
                    </div>

                    <!-- Primary Action Trigger -->
                    <div class="text-center">
                        <button id="bowlNextBtn" class="btn btn-warning btn-lg rounded-pill px-5 fw-bold shadow" onclick="bowlNextBall()">
                            <i class="fa-solid fa-bowling-ball me-2"></i> Bowl Ball (<span id="ballCountText">1/6</span>)
                        </button>
                        <button id="restartGameBtn" class="btn btn-danger btn-lg rounded-pill px-5 fw-bold ms-2 d-none" onclick="startSuperOverMatch()">
                            <i class="fa-solid fa-rotate-right me-2"></i> Play Super Over Again 🔄
                        </button>
                    </div>
                </div>
            </div>

            <!-- Side Commentary & Current Match Info -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-3 bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-tower-broadcast text-danger me-2"></i> Live Commentary</h5>
                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger">LIVE</span>
                    </div>
                    <div id="commentaryBox" style="max-height: 280px; overflow-y: auto;" class="d-flex flex-column gap-2">
                        <div class="commentary-ticker">
                            <small class="text-success fw-bold">0.0</small> Super Over target is 18 runs from 6 balls. Click "Bowl Ball" to start!
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4 p-4 bg-dark text-white">
                    <h6 class="fw-bold text-warning mb-2"><i class="fa-solid fa-lightbulb me-2"></i> How To Hit 4s & 6s:</h6>
                    <ul class="small text-white-50 ps-3 mb-0">
                        <li class="mb-1">Click <strong>"Bowl Ball"</strong> to release bowler delivery.</li>
                        <li class="mb-1">As the ball approaches batsman crease, hit <strong>Spacebar / Click / Touch Button</strong>!</li>
                        <li class="mb-1"><strong class="text-success">Perfect Timing (Center) = 6 Runs</strong> into the stands!</li>
                        <li class="mb-1"><strong class="text-warning">Good Timing = 4 Runs</strong> boundary!</li>
                        <li>Missed swing = Dot Ball or Clean Bowled!</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: 360° Interactive Shot Simulator & Ground Explorer -->
    <div id="tab-simulator" class="game-tab-content d-none">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="game-canvas-container p-2 text-center">
                    <canvas id="wagonWheelCanvas" width="600" height="520"></canvas>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-3">
                    <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-circle-nodes text-primary me-2"></i> Legendary Shot Simulator</h5>
                    <p class="text-muted small">Select an iconic cricket shot to simulate its real-time flight trajectory and physics:</p>
                    
                    <div class="d-flex flex-column gap-2">
                        <div class="shot-card p-3 active" onclick="simulatePresetShot('DHONI_HELICOPTER', this)">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong class="text-dark">MS Dhoni's Helicopter Shot</strong>
                                <span class="badge bg-warning text-dark">Deep Mid-Wicket</span>
                            </div>
                            <small class="text-muted d-block mt-1">Exit Vel: 142 km/h • Distance: 98m</small>
                        </div>

                        <div class="shot-card p-3" onclick="simulatePresetShot('KOHLI_MCG_SIX', this)">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong class="text-dark">Kohli's MCG Straight Six</strong>
                                <span class="badge bg-success">Long-on Boundary</span>
                            </div>
                            <small class="text-muted d-block mt-1">Exit Vel: 138 km/h • Distance: 92m</small>
                        </div>

                        <div class="shot-card p-3" onclick="simulatePresetShot('SACHIN_DRIVE', this)">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong class="text-dark">Sachin's Desert Storm Drive</strong>
                                <span class="badge bg-primary">Extra Cover (4s)</span>
                            </div>
                            <small class="text-muted d-block mt-1">Exit Vel: 148 km/h • Classic Boundary</small>
                        </div>

                        <div class="shot-card p-3" onclick="simulatePresetShot('ROHIT_PULL', this)">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong class="text-dark">Rohit Sharma's Pull Shot</strong>
                                <span class="badge bg-danger">Square Leg (6s)</span>
                            </div>
                            <small class="text-muted d-block mt-1">Exit Vel: 145 km/h • Distance: 104m</small>
                        </div>

                        <div class="shot-card p-3" onclick="simulatePresetShot('DILSCOOP', this)">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong class="text-dark">Dilshan's Dilscoop</strong>
                                <span class="badge bg-info text-dark">Fine Leg (4s)</span>
                            </div>
                            <small class="text-muted d-block mt-1">Exit Vel: 120 km/h • Over Keeper Head</small>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4 p-3 bg-light border text-center">
                    <small class="text-muted"><i class="fa-solid fa-hand-pointer text-success me-1"></i> You can also <strong>Click anywhere on the ground</strong> to simulate a custom shot!</small>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 3: Hall of Fame Leaderboard -->
    <div id="tab-leaderboard" class="game-tab-content d-none">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-header bg-dark text-white p-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0"><i class="fa-solid fa-trophy text-warning me-2"></i> Super Over Hall of Fame</h5>
                <span class="badge bg-success">Top Finishers</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Rank</th>
                            <th>Player Name</th>
                            <th class="text-center">Score (Runs)</th>
                            <th class="text-center">Sixes (6s)</th>
                            <th class="text-center">Fours (4s)</th>
                            <th class="text-center">Match Result</th>
                            <th class="text-end">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $grank = 1;
                        if ($leaderboard_res && mysqli_num_rows($leaderboard_res) > 0):
                            while ($lb = mysqli_fetch_assoc($leaderboard_res)):
                                $gmedal = ($grank == 1) ? '🥇 1st' : (($grank == 2) ? '🥈 2nd' : (($grank == 3) ? '🥉 3rd' : "#$grank"));
                        ?>
                        <tr>
                            <td class="fw-bold"><?php echo $gmedal; ?></td>
                            <td>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($lb['player_name']); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($lb['game_mode']); ?></small>
                            </td>
                            <td class="text-center fw-bold text-success fs-5"><?php echo $lb['score']; ?></td>
                            <td class="text-center"><span class="badge bg-warning text-dark"><?php echo $lb['sixes']; ?> 6s</span></td>
                            <td class="text-center"><span class="badge bg-info text-dark"><?php echo $lb['fours']; ?> 4s</span></td>
                            <td class="text-center"><span class="badge bg-success bg-opacity-25 text-success border border-success"><?php echo htmlspecialchars($lb['result']); ?></span></td>
                            <td class="text-end text-muted small"><?php echo date('d M, H:i', strtotime($lb['played_at'])); ?></td>
                        </tr>
                        <?php $grank++; endwhile; else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No high scores logged yet. Be the first to win!</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Web Audio API Sound Synthesizer & Complete Game Logic -->
<script>
let audioCtx = null;
let soundEnabled = true;
let currentLanguage = 'gu';

function initAudio() {
    if (!audioCtx) {
        audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    }
    if (audioCtx.state === 'suspended') {
        audioCtx.resume();
    }
}

function toggleSound() {
    soundEnabled = !soundEnabled;
    const btn = document.getElementById('soundToggleBtn');
    if (soundEnabled) {
        btn.className = 'btn btn-sm btn-success rounded-pill px-3 fw-bold';
        btn.innerText = 'ON';
        playBatSound();
    } else {
        btn.className = 'btn btn-sm btn-danger rounded-pill px-3 fw-bold';
        btn.innerText = 'OFF';
    }
}

function toggleLanguage() {
    currentLanguage = (currentLanguage === 'gu') ? 'en' : 'gu';
    const langBtn = document.getElementById('langToggleBtn');
    langBtn.innerText = (currentLanguage === 'gu') ? '🌐 ગુજરાતી' : '🌐 English';
}

function playBatSound() {
    if (!soundEnabled) return;
    try {
        initAudio();
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(450, audioCtx.currentTime);
        osc.frequency.exponentialRampToValueAtTime(120, audioCtx.currentTime + 0.08);
        gain.gain.setValueAtTime(1.0, audioCtx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.08);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start();
        osc.stop(audioCtx.currentTime + 0.08);
    } catch (e) {}
}

function playCheerSound() {
    if (!soundEnabled) return;
    try {
        initAudio();
        const bufferSize = audioCtx.sampleRate * 0.4;
        const buffer = audioCtx.createBuffer(1, bufferSize, audioCtx.sampleRate);
        const data = buffer.getChannelData(0);
        for (let i = 0; i < bufferSize; i++) {
            data[i] = Math.random() * 2 - 1;
        }
        const noise = audioCtx.createBufferSource();
        noise.buffer = buffer;
        const filter = audioCtx.createBiquadFilter();
        filter.type = 'bandpass';
        filter.frequency.value = 1000;
        const gain = audioCtx.createGain();
        gain.gain.setValueAtTime(0.4, audioCtx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.4);
        noise.connect(filter);
        filter.connect(gain);
        gain.connect(audioCtx.destination);
        noise.start();
    } catch (e) {}
}

function playWicketSound() {
    if (!soundEnabled) return;
    try {
        initAudio();
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = 'sawtooth';
        osc.frequency.setValueAtTime(800, audioCtx.currentTime);
        osc.frequency.exponentialRampToValueAtTime(100, audioCtx.currentTime + 0.25);
        gain.gain.setValueAtTime(0.8, audioCtx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.25);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start();
        osc.stop(audioCtx.currentTime + 0.25);
    } catch (e) {}
}

// -------------------------------------------------------------
// GAME STATE & ENGINE
// -------------------------------------------------------------
const gameCanvas = document.getElementById('cricketGameCanvas');
const gCtx = gameCanvas.getContext('2d');

let gameState = {
    target: 18,
    score: 0,
    wickets: 0,
    ballsLeft: 6,
    currentBallIndex: 0,
    sixes: 0,
    fours: 0,
    isPlaying: true,
    ballActive: false,
    ballX: 300,
    ballY: 100,
    ballRadius: 7,
    ballSpeedY: 4.5,
    ballSpeedX: 0,
    hasPitched: false,
    hitOccurred: false,
    selectedShot: 'STRAIGHT_LOFT',
    particles: []
};

const pitchRect = { x: 230, y: 70, w: 140, h: 360 };
const batsmanPos = { x: 300, y: 400 };
const bowlerPos = { x: 300, y: 80 };

function resetBall() {
    gameState.ballActive = false;
    gameState.ballX = bowlerPos.x;
    gameState.ballY = bowlerPos.y;
    gameState.ballSpeedX = (Math.random() - 0.5) * 1.5;
    gameState.ballSpeedY = 4.5 + Math.random() * 1.5;
    gameState.hasPitched = false;
    gameState.hitOccurred = false;
    gameState.particles = [];
}

function startSuperOverMatch() {
    gameState.target = 18;
    gameState.score = 0;
    gameState.wickets = 0;
    gameState.ballsLeft = 6;
    gameState.currentBallIndex = 0;
    gameState.sixes = 0;
    gameState.fours = 0;
    gameState.isPlaying = true;
    resetBall();
    updateHUD();

    document.getElementById('bowlNextBtn').classList.remove('d-none');
    document.getElementById('restartGameBtn').classList.add('d-none');
    document.getElementById('ballCountText').innerText = '1/6';
    document.getElementById('timingFeedback').innerText = 'READY FOR DELIVERY (Click Bowl Ball)';
    document.getElementById('timingFeedback').className = 'fw-bold text-warning';
    addCommentary('Super Over started! 18 runs needed in 6 balls.', 'સુપર ઓવર શરૂ! 6 બોલમાં 18 રનની જરૂર છે.');
}

function updateHUD() {
    document.getElementById('hudTarget').innerText = gameState.target;
    document.getElementById('hudScore').innerText = gameState.score;
    document.getElementById('hudWickets').innerText = gameState.wickets;
    document.getElementById('hudBalls').innerText = gameState.ballsLeft;
    const need = Math.max(0, gameState.target - gameState.score);
    document.getElementById('hudNeed').innerText = need;
    document.getElementById('hudNeedBalls').innerText = gameState.ballsLeft;
}

function addCommentary(enText, guText) {
    const box = document.getElementById('commentaryBox');
    const ticker = document.createElement('div');
    ticker.className = 'commentary-ticker';
    const text = (currentLanguage === 'gu') ? guText : enText;
    const ballNo = 'Ball ' + (6 - gameState.ballsLeft);
    ticker.innerHTML = `<small class="text-success fw-bold">${ballNo}:</small> ${text}`;
    box.prepend(ticker);
}

function bowlNextBall() {
    if (gameState.ballsLeft <= 0 || gameState.wickets >= 2 || !gameState.isPlaying) {
        return;
    }
    if (gameState.ballActive) return;

    initAudio();
    resetBall();
    gameState.ballActive = true;
    document.getElementById('timingFeedback').innerText = '⚡ BALL INCOMING... HIT NOW!';
    document.getElementById('timingFeedback').className = 'fw-bold text-info';
}

function triggerBatShot(shotName) {
    if (!gameState.ballActive || gameState.hitOccurred) return;
    gameState.selectedShot = shotName;
    gameState.hitOccurred = true;

    const dist = Math.abs(gameState.ballY - batsmanPos.y);

    if (dist <= 25) {
        // PERFECT SWEET SPOT -> 6 RUNS!
        playBatSound();
        playCheerSound();
        gameState.score += 6;
        gameState.sixes++;
        createParticles(gameState.ballX, gameState.ballY, '#00F260', 30);
        document.getElementById('timingFeedback').innerText = '💥 PERFECT TIMING! MASSIVE SIX (6 RUNS)!';
        document.getElementById('timingFeedback').className = 'fw-bold text-success';
        
        gameState.ballSpeedY = -8;
        gameState.ballSpeedX = (shotName === 'COVER_DRIVE') ? -6 : ((shotName === 'PULL_SHOT') ? 6 : 0);
        
        addCommentary(
            `BOOM! ${shotName} struck cleanly into the stands! 6 RUNS!`,
            `ધમાકેદાર સિક્સર! ${shotName} વડે બોલ સીધો સ્ટેડિયમની બહાર! ૬ રન!`
        );
    } else if (dist <= 50) {
        // GOOD TIMING -> 4 RUNS!
        playBatSound();
        gameState.score += 4;
        gameState.fours++;
        createParticles(gameState.ballX, gameState.ballY, '#f59e0b', 20);
        document.getElementById('timingFeedback').innerText = '⚡ GOOD TIMING! RACED TO BOUNDARY (4 RUNS)!';
        document.getElementById('timingFeedback').className = 'fw-bold text-warning';
        
        gameState.ballSpeedY = -6;
        gameState.ballSpeedX = (shotName === 'COVER_DRIVE') ? -4 : ((shotName === 'PULL_SHOT') ? 4 : 2);
        
        addCommentary(
            `Cracking shot! Pierces the infield for 4 RUNS!`,
            `જબરદસ્ત ચોગ્ગો! બોલ બાઉન્ડ્રી લાઇન પાર! ૪ રન!`
        );
    } else if (dist <= 85) {
        // EARLY / LATE -> 1 or 2 runs
        playBatSound();
        const runs = (Math.random() > 0.5) ? 2 : 1;
        gameState.score += runs;
        document.getElementById('timingFeedback').innerText = `⚠️ PUSHED INTO GAP FOR ${runs} RUN(S)`;
        document.getElementById('timingFeedback').className = 'fw-bold text-primary';
        
        gameState.ballSpeedY = -3;
        gameState.ballSpeedX = (Math.random() - 0.5) * 4;
        
        addCommentary(
            `Pushed into the gap, quick running for ${runs} run(s).`,
            `ગેપમાં ફટકારીને ઝડપથી ${runs} રન લીધા.`
        );
    } else {
        // MISS / EDGE
        document.getElementById('timingFeedback').innerText = '❌ SWING AND A MISS!';
        document.getElementById('timingFeedback').className = 'fw-bold text-danger';
        addCommentary(`Beaten by the pace! Dot ball.`, `બીટ થયો! કોઈ રન નહીં.`);
    }

    finishBallTurn();
}

function finishBallTurn() {
    gameState.ballsLeft--;
    gameState.currentBallIndex++;
    updateHUD();

    const needed = gameState.target - gameState.score;

    setTimeout(() => {
        gameState.ballActive = false; // RESET BALL ACTIVE SO NEXT BALL ALWAYS BOWLS

        if (gameState.score >= gameState.target) {
            // MATCH WON!
            gameState.isPlaying = false;
            playCheerSound();
            document.getElementById('timingFeedback').innerText = '🏆 CHAMPION! TARGET CHASED SUCCESSFULLY!';
            document.getElementById('timingFeedback').className = 'fw-bold text-success fs-5';
            addCommentary('🎉 HISTORIC WIN! Target chased down in style!', '🎉 શાનદાર જીત! સુપર ઓવર જીતી લીધી!');
            endMatch('Won');
        } else if (gameState.ballsLeft <= 0 || gameState.wickets >= 2) {
            // MATCH LOST
            gameState.isPlaying = false;
            document.getElementById('timingFeedback').innerText = '💔 MATCH OVER! Fell short by ' + needed + ' runs.';
            document.getElementById('timingFeedback').className = 'fw-bold text-danger fs-5';
            addCommentary('Match Lost! Good fight in the super over.', 'મેચ સમાપ્ત! સારો પ્રયાસ કર્યો.');
            endMatch('Lost');
        } else {
            const nextBallNum = (7 - gameState.ballsLeft);
            document.getElementById('ballCountText').innerText = nextBallNum + '/6';
            document.getElementById('timingFeedback').innerText = 'BALL ' + nextBallNum + ' READY! (Click Bowl or Spacebar)';
            document.getElementById('timingFeedback').className = 'fw-bold text-warning';

            // Check if Auto-Bowl is checked
            const autoBowl = document.getElementById('autoBowlCheck');
            if (autoBowl && autoBowl.checked) {
                setTimeout(bowlNextBall, 800);
            }
        }
    }, 900);
}

function endMatch(resStatus) {
    document.getElementById('bowlNextBtn').classList.add('d-none');
    document.getElementById('restartGameBtn').classList.remove('d-none');

    // Save score to database via AJAX
    const formData = new FormData();
    formData.append('save_game_score', '1');
    formData.append('player_name', '<?php echo $current_user_name; ?>');
    formData.append('score', gameState.score);
    formData.append('sixes', gameState.sixes);
    formData.append('fours', gameState.fours);
    formData.append('balls_faced', 6 - gameState.ballsLeft);
    formData.append('result', resStatus + ' (' + gameState.score + '/' + gameState.target + ')');

    fetch('game.php', {
        method: 'POST',
        body: formData
    }).catch(err => console.log(err));
}

function createParticles(x, y, color, count) {
    for (let i = 0; i < count; i++) {
        gameState.particles.push({
            x: x,
            y: y,
            vx: (Math.random() - 0.5) * 8,
            vy: (Math.random() - 0.5) * 8,
            life: 30,
            color: color
        });
    }
}

// -------------------------------------------------------------
// RENDER LOOP FOR 2D ARCADE CANVAS
// -------------------------------------------------------------
function renderArcade() {
    gCtx.clearRect(0, 0, gameCanvas.width, gameCanvas.height);

    // Outfield Grass Pattern
    gCtx.fillStyle = '#143d1a';
    gCtx.fillRect(0, 0, gameCanvas.width, gameCanvas.height);

    // 30-Yard Circle
    gCtx.strokeStyle = 'rgba(255, 255, 255, 0.2)';
    gCtx.lineWidth = 2;
    gCtx.setLineDash([6, 6]);
    gCtx.beginPath();
    gCtx.arc(300, 240, 210, 0, Math.PI * 2);
    gCtx.stroke();
    gCtx.setLineDash([]);

    // Pitch Strip
    gCtx.fillStyle = '#d2b48c';
    gCtx.fillRect(pitchRect.x, pitchRect.y, pitchRect.w, pitchRect.h);

    // Creases
    gCtx.strokeStyle = '#ffffff';
    gCtx.lineWidth = 2;
    gCtx.strokeRect(pitchRect.x + 10, pitchRect.y + 20, pitchRect.w - 20, 2);
    gCtx.strokeRect(pitchRect.x + 10, batsmanPos.y, pitchRect.w - 20, 2);

    // Stumps
    gCtx.fillStyle = '#e5e7eb';
    for (let i = -1; i <= 1; i++) {
        gCtx.fillRect(300 + (i * 6) - 2, pitchRect.y + 16, 4, 8);
        gCtx.fillRect(300 + (i * 6) - 2, batsmanPos.y + 6, 4, 8);
    }

    // Bowler Figure
    gCtx.fillStyle = '#ef4444';
    gCtx.beginPath();
    gCtx.arc(bowlerPos.x, bowlerPos.y - 10, 10, 0, Math.PI * 2);
    gCtx.fill();
    gCtx.fillStyle = '#ffffff';
    gCtx.font = 'bold 9px Arial';
    gCtx.fillText('BOWL', bowlerPos.x - 12, bowlerPos.y - 24);

    // Batsman Figure
    gCtx.fillStyle = '#00F260';
    gCtx.beginPath();
    gCtx.arc(batsmanPos.x, batsmanPos.y + 20, 12, 0, Math.PI * 2);
    gCtx.fill();
    
    // Bat
    gCtx.strokeStyle = '#8B4513';
    gCtx.lineWidth = 4;
    gCtx.beginPath();
    gCtx.moveTo(batsmanPos.x, batsmanPos.y + 15);
    gCtx.lineTo(batsmanPos.x + 18, batsmanPos.y);
    gCtx.stroke();

    // Ball Physics & Animation
    if (gameState.ballActive) {
        gameState.ballY += gameState.ballSpeedY;
        gameState.ballX += gameState.ballSpeedX;

        // Pitch Bounce Effect
        if (gameState.ballY >= 280 && !gameState.hasPitched) {
            gameState.hasPitched = true;
            createParticles(gameState.ballX, gameState.ballY, '#d2b48c', 6);
        }

        // Check if ball passed batsman without hit (Bowled or Dot)
        if (gameState.ballY > batsmanPos.y + 35 && !gameState.hitOccurred) {
            gameState.hitOccurred = true;
            if (Math.abs(gameState.ballX - 300) < 14) {
                playWicketSound();
                gameState.wickets++;
                document.getElementById('timingFeedback').innerText = '🚨 CLEAN BOWLED! STUMPS FLYING!';
                document.getElementById('timingFeedback').className = 'fw-bold text-danger';
                createParticles(300, batsmanPos.y + 10, '#ef4444', 25);
                addCommentary('CLEAN BOWLED! Timber rattled!', 'ક્લીન બોલ્ડ! વિકેટ પડી ગઈ!');
            } else {
                document.getElementById('timingFeedback').innerText = '❌ DOT BALL (BEATEN)';
                document.getElementById('timingFeedback').className = 'fw-bold text-muted';
                addCommentary('Dot ball to the keeper.', 'કોઈ રન નહીં.');
            }
            finishBallTurn();
        }

        // Draw Ball with Glowing Trail
        gCtx.fillStyle = '#ef4444';
        gCtx.shadowColor = '#f87171';
        gCtx.shadowBlur = 10;
        gCtx.beginPath();
        gCtx.arc(gameState.ballX, gameState.ballY, gameState.ballRadius, 0, Math.PI * 2);
        gCtx.fill();
        gCtx.shadowBlur = 0;

        // Update Timing Indicator Bar
        const timingPct = Math.min(100, Math.max(0, ((gameState.ballY - 100) / 320) * 100));
        document.getElementById('timingIndicator').style.width = timingPct + '%';
    }

    // Particles
    for (let i = gameState.particles.length - 1; i >= 0; i--) {
        const p = gameState.particles[i];
        p.x += p.vx;
        p.y += p.vy;
        p.life--;
        gCtx.fillStyle = p.color;
        gCtx.fillRect(p.x, p.y, 3, 3);
        if (p.life <= 0) {
            gameState.particles.splice(i, 1);
        }
    }

    requestAnimationFrame(renderArcade);
}

// Keyboard controls
document.addEventListener('keydown', function(e) {
    if (!gameState.ballActive && gameState.isPlaying && (e.code === 'Space' || e.key === 'Enter')) {
        e.preventDefault();
        bowlNextBall();
        return;
    }

    if (e.code === 'Space') {
        e.preventDefault();
        triggerBatShot('HELICOPTER');
    } else if (e.key === 'w' || e.key === 'W' || e.code === 'ArrowUp') {
        triggerBatShot('STRAIGHT_LOFT');
    } else if (e.key === 'a' || e.key === 'A' || e.code === 'ArrowLeft') {
        triggerBatShot('COVER_DRIVE');
    } else if (e.key === 'd' || e.key === 'D' || e.code === 'ArrowRight') {
        triggerBatShot('PULL_SHOT');
    } else if (e.key === 's' || e.key === 'S' || e.code === 'ArrowDown') {
        triggerBatShot('HELICOPTER');
    }
});

// Click Canvas to bowl or bat
gameCanvas.addEventListener('click', function() {
    if (!gameState.ballActive && gameState.isPlaying) {
        bowlNextBall();
    } else if (gameState.ballActive) {
        triggerBatShot('STRAIGHT_LOFT');
    }
});

// -------------------------------------------------------------
// 360° WAGON WHEEL & SHOT SIMULATOR CANVAS
// -------------------------------------------------------------
const wwCanvas = document.getElementById('wagonWheelCanvas');
const wCtx = wwCanvas.getContext('2d');
let simulatedShot = {
    startX: 300,
    startY: 260,
    endX: 470,
    endY: 130,
    color: '#f59e0b',
    title: "MS Dhoni Helicopter Shot",
    distance: '98m',
    speed: '142 km/h'
};

function renderWagonWheel() {
    wCtx.clearRect(0, 0, wwCanvas.width, wwCanvas.height);

    // Oval Boundary
    wCtx.strokeStyle = 'rgba(0, 242, 96, 0.4)';
    wCtx.lineWidth = 3;
    wCtx.beginPath();
    wCtx.ellipse(300, 260, 240, 210, 0, 0, Math.PI * 2);
    wCtx.stroke();

    // 30 Yard Circle
    wCtx.strokeStyle = 'rgba(255, 255, 255, 0.25)';
    wCtx.lineWidth = 2;
    wCtx.setLineDash([5, 5]);
    wCtx.beginPath();
    wCtx.ellipse(300, 260, 140, 120, 0, 0, Math.PI * 2);
    wCtx.stroke();
    wCtx.setLineDash([]);

    // Pitch
    wCtx.fillStyle = '#d2b48c';
    wCtx.fillRect(288, 220, 24, 80);

    // Fielding Positions Nodes
    const fielders = [
        { name: 'Slip', x: 260, y: 310 },
        { name: 'Gully', x: 220, y: 290 },
        { name: 'Point', x: 130, y: 260 },
        { name: 'Cover', x: 140, y: 170 },
        { name: 'Mid-Off', x: 230, y: 170 },
        { name: 'Mid-On', x: 370, y: 170 },
        { name: 'Mid-Wicket', x: 450, y: 200 },
        { name: 'Square Leg', x: 470, y: 280 },
        { name: 'Fine Leg', x: 410, y: 350 },
        { name: 'Third Man', x: 190, y: 350 }
    ];

    fielders.forEach(f => {
        wCtx.fillStyle = '#3b82f6';
        wCtx.beginPath();
        wCtx.arc(f.x, f.y, 6, 0, Math.PI * 2);
        wCtx.fill();
        wCtx.fillStyle = 'rgba(255, 255, 255, 0.6)';
        wCtx.font = '9px Arial';
        wCtx.fillText(f.name, f.x - 12, f.y + 14);
    });

    // Draw Simulated Shot Trajectory
    wCtx.strokeStyle = simulatedShot.color;
    wCtx.lineWidth = 4;
    wCtx.shadowColor = simulatedShot.color;
    wCtx.shadowBlur = 12;
    wCtx.beginPath();
    wCtx.moveTo(simulatedShot.startX, simulatedShot.startY);
    wCtx.quadraticCurveTo(
        (simulatedShot.startX + simulatedShot.endX) / 2 + 20,
        (simulatedShot.startY + simulatedShot.endY) / 2 - 40,
        simulatedShot.endX,
        simulatedShot.endY
    );
    wCtx.stroke();
    wCtx.shadowBlur = 0;

    // Landing Node
    wCtx.fillStyle = '#ffffff';
    wCtx.beginPath();
    wCtx.arc(simulatedShot.endX, simulatedShot.endY, 8, 0, Math.PI * 2);
    wCtx.fill();

    // Shot Specs Overlay
    wCtx.fillStyle = '#0a192f';
    wCtx.fillRect(15, 15, 260, 65);
    wCtx.strokeStyle = '#00F260';
    wCtx.strokeRect(15, 15, 260, 65);

    wCtx.fillStyle = '#00F260';
    wCtx.font = 'bold 12px Arial';
    wCtx.fillText(simulatedShot.title, 25, 35);
    wCtx.fillStyle = '#ffffff';
    wCtx.font = '11px Arial';
    wCtx.fillText('Distance: ' + simulatedShot.distance + ' | Exit Vel: ' + simulatedShot.speed, 25, 55);

    requestAnimationFrame(renderWagonWheel);
}

function simulatePresetShot(type, el) {
    document.querySelectorAll('.shot-card').forEach(c => c.classList.remove('active'));
    if (el) el.classList.add('active');

    playBatSound();
    if (type === 'DHONI_HELICOPTER') {
        simulatedShot = { startX: 300, startY: 260, endX: 470, endY: 130, color: '#f59e0b', title: "MS Dhoni Helicopter Shot", distance: '98m', speed: '142 km/h' };
    } else if (type === 'KOHLI_MCG_SIX') {
        simulatedShot = { startX: 300, startY: 260, endX: 310, endY: 60, color: '#00F260', title: "Kohli's MCG Straight Six", distance: '92m', speed: '138 km/h' };
    } else if (type === 'SACHIN_DRIVE') {
        simulatedShot = { startX: 300, startY: 260, endX: 130, endY: 110, color: '#3b82f6', title: "Sachin's Cover Drive (4s)", distance: 'Boundary', speed: '148 km/h' };
    } else if (type === 'ROHIT_PULL') {
        simulatedShot = { startX: 300, startY: 260, endX: 490, endY: 250, color: '#ef4444', title: "Rohit Sharma Pull Shot", distance: '104m', speed: '145 km/h' };
    } else if (type === 'DILSCOOP') {
        simulatedShot = { startX: 300, startY: 260, endX: 390, endY: 410, color: '#06b6d4', title: "Dilshan's Dilscoop", distance: 'Behind Keeper', speed: '120 km/h' };
    }
}

// Click anywhere on wagon wheel
wwCanvas.addEventListener('click', function(e) {
    const rect = wwCanvas.getBoundingClientRect();
    const x = e.clientX - rect.left;
    const y = e.clientY - rect.top;
    playBatSound();
    const dist = Math.round(Math.hypot(x - 300, y - 260) * 0.45);
    simulatedShot = {
        startX: 300,
        startY: 260,
        endX: x,
        endY: y,
        color: '#00F260',
        title: 'Custom User Shot',
        distance: dist + 'm',
        speed: (120 + Math.round(Math.random() * 30)) + ' km/h'
    };
});

function switchGameTab(tabId) {
    document.querySelectorAll('.game-tab-content').forEach(el => el.classList.add('d-none'));
    document.querySelectorAll('.game-tab-btn').forEach(btn => {
        btn.classList.remove('btn-success', 'active');
        btn.classList.add('btn-outline-light');
    });

    document.getElementById('tab-' + tabId).classList.remove('d-none');
    event.currentTarget.classList.remove('btn-outline-light');
    event.currentTarget.classList.add('btn-success', 'active');
}

// Start Game On Load
document.addEventListener('DOMContentLoaded', function() {
    startSuperOverMatch();
    renderArcade();
    renderWagonWheel();
});
</script>

<?php include 'includes/public_footer.php'; ?>
