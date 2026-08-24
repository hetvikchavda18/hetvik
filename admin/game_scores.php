<?php 
include '../db.php'; 
include 'includes/header.php'; 

// Handle Delete Score
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM game_leaderboard WHERE id = $del_id");
    echo "<script>window.location='game_scores.php';</script>";
    exit;
}

// Fetch all leaderboard scores
$scores_res = mysqli_query($conn, "SELECT * FROM game_leaderboard ORDER BY score DESC, played_at DESC");
$total_games = mysqli_num_rows($scores_res);
$highest_score = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MAX(score) as ms FROM game_leaderboard"))['ms'] ?? 0;
$total_sixes = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(sixes) as ts FROM game_leaderboard"))['ts'] ?? 0;
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold text-dark m-0">🎮 Cricket Game High Scores & Analytics</h2>
        <p class="text-muted mb-0">Monitor live player scores, victory rates, and six-hitter leaderboards</p>
    </div>
    <div>
        <a href="../game.php" target="_blank" class="btn btn-warning rounded-pill px-4 fw-bold shadow-sm">
            <i class="fa-solid fa-gamepad me-2"></i> Launch 2D Game Arcade ↗
        </a>
    </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card card-stat bg-primary text-white p-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-white-50 text-uppercase mb-1">Total Matches Played</h6>
                    <h2 class="fw-bold mb-0"><?php echo $total_games; ?></h2>
                </div>
                <i class="fa-solid fa-gamepad fs-1 opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-stat bg-success text-white p-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-white-50 text-uppercase mb-1">All-Time High Score</h6>
                    <h2 class="fw-bold mb-0"><?php echo $highest_score; ?> <small class="fs-6">Runs</small></h2>
                </div>
                <i class="fa-solid fa-trophy fs-1 opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-stat bg-warning text-dark p-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-dark-50 text-uppercase mb-1" style="opacity: 0.7;">Total Sixes Hit</h6>
                    <h2 class="fw-bold mb-0"><?php echo $total_sixes; ?> 💥</h2>
                </div>
                <i class="fa-solid fa-fire fs-1 opacity-50"></i>
            </div>
        </div>
    </div>
</div>

<!-- High Scores Table -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
    <div class="card-header bg-dark text-white p-3 d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0"><i class="fa-solid fa-ranking-star text-warning me-2"></i> Player Score Log</h5>
        <span class="badge bg-success"><?php echo $total_games; ?> Recorded Attempts</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Player Name</th>
                    <th>Mode</th>
                    <th class="text-center">Score (Runs)</th>
                    <th class="text-center">Sixes (6s)</th>
                    <th class="text-center">Fours (4s)</th>
                    <th class="text-center">Result</th>
                    <th>Played On</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $r = 1;
                if ($scores_res && mysqli_num_rows($scores_res) > 0):
                    while ($sc = mysqli_fetch_assoc($scores_res)):
                ?>
                <tr>
                    <td class="fw-bold text-muted"><?php echo $r++; ?></td>
                    <td>
                        <strong class="text-dark"><?php echo htmlspecialchars($sc['player_name']); ?></strong>
                    </td>
                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($sc['game_mode']); ?></span></td>
                    <td class="text-center fw-bold text-success fs-5"><?php echo $sc['score']; ?></td>
                    <td class="text-center"><span class="badge bg-warning text-dark"><?php echo $sc['sixes']; ?></span></td>
                    <td class="text-center"><span class="badge bg-info text-dark"><?php echo $sc['fours']; ?></span></td>
                    <td class="text-center">
                        <span class="badge <?php echo (strpos($sc['result'], 'Won') !== false) ? 'bg-success' : 'bg-danger'; ?> bg-opacity-25 <?php echo (strpos($sc['result'], 'Won') !== false) ? 'text-success border border-success' : 'text-danger border border-danger'; ?>">
                            <?php echo htmlspecialchars($sc['result']); ?>
                        </span>
                    </td>
                    <td class="text-muted small"><?php echo date('d M Y, h:i A', strtotime($sc['played_at'])); ?></td>
                    <td class="text-end">
                        <a href="game_scores.php?delete=<?php echo $sc['id']; ?>" class="btn btn-sm btn-outline-danger rounded-pill" onclick="return confirm('Delete this score entry?');" title="Delete Score">
                            <i class="fa-solid fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr>
                    <td colspan="9" class="text-center py-5 text-muted">No game scores recorded yet.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
