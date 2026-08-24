<?php 
include 'includes/public_header.php'; 

// Check if user is logged in (handled by public_header.php, but double-check)
if (!isset($_SESSION['user_logged_in']) && !isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$success_msg = "";
$error_msg = "";

if (isset($_POST['register_player'])) {
    $name = trim(mysqli_real_escape_string($conn, $_POST['name'] ?? ''));
    $age = intval($_POST['age'] ?? 0);
    $mobile = trim(mysqli_real_escape_string($conn, $_POST['mobile'] ?? ''));
    $role = trim(mysqli_real_escape_string($conn, $_POST['role'] ?? ''));
    $batting_style = trim(mysqli_real_escape_string($conn, $_POST['batting_style'] ?? ''));
    $bowling_style = trim(mysqli_real_escape_string($conn, $_POST['bowling_style'] ?? ''));

    if (empty($name) || $age <= 0 || empty($mobile) || empty($role) || empty($batting_style) || empty($bowling_style)) {
        $error_msg = "Please fill in all fields correctly.";
    } elseif (strlen($mobile) < 10 || strlen($mobile) > 15) {
        $error_msg = "Please enter a valid mobile number (10 to 15 digits).";
    } else {
        // Check if there is already a pending or approved registration with this mobile number
        $check_query = "SELECT id, status FROM students WHERE mobile = '$mobile'";
        $check_res = mysqli_query($conn, $check_query);
        
        if ($check_res && mysqli_num_rows($check_res) > 0) {
            $existing = mysqli_fetch_assoc($check_res);
            if ($existing['status'] == 'pending') {
                $error_msg = "A player registration request is already pending for this mobile number.";
            } elseif ($existing['status'] == 'approved') {
                $error_msg = "This mobile number is already registered and approved as a player.";
            } else {
                // If rejected previously, allow re-applying by updating status back to pending
                $update_query = "UPDATE students SET name = '$name', age = $age, role = '$role', batting_style = '$batting_style', bowling_style = '$bowling_style', status = 'pending', created_at = CURRENT_TIMESTAMP WHERE mobile = '$mobile'";
                if (mysqli_query($conn, $update_query)) {
                    $success_msg = "Your player registration request has been re-submitted successfully!";
                } else {
                    $error_msg = "Database error: " . mysqli_error($conn);
                }
            }
        } else {
            // Insert new registration
            $insert_query = "INSERT INTO students (name, age, mobile, role, batting_style, bowling_style, status) VALUES ('$name', $age, '$mobile', '$role', '$batting_style', '$bowling_style', 'pending')";
            if (mysqli_query($conn, $insert_query)) {
                $success_msg = "Player registration submitted successfully! Waiting for admin approval.";
            } else {
                $error_msg = "Database error: " . mysqli_error($conn);
            }
        }
    }
}

// Check if user has registrations and their statuses
$user_name_esc = mysqli_real_escape_string($conn, $_SESSION['name'] ?? '');
$my_registrations = mysqli_query($conn, "SELECT * FROM students WHERE name = '$user_name_esc' ORDER BY created_at DESC");
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card shadow-lg border-0 rounded-4 overflow-hidden mb-4">
                <div class="card-header text-white text-center py-4" style="background: linear-gradient(135deg, #0a192f, #112240); border-bottom: 2px solid #00F260;">
                    <h3 class="fw-bold m-0"><i class="fa-solid fa-file-signature me-2 text-success"></i>Player Registration Form</h3>
                    <p class="text-white-50 m-0 mt-1">Register as a player in CricPro tournaments</p>
                </div>
                
                <div class="card-body p-4 p-md-5 bg-white">
                    <?php if (!empty($success_msg)): ?>
                        <div class="alert alert-success d-flex align-items-center mb-4" role="alert">
                            <i class="fa-solid fa-circle-check fs-4 me-3 text-success"></i>
                            <div><strong>Success!</strong> <?php echo $success_msg; ?></div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($error_msg)): ?>
                        <div class="alert alert-danger d-flex align-items-center mb-4" role="alert">
                            <i class="fa-solid fa-circle-xmark fs-4 me-3 text-danger"></i>
                            <div><strong>Error!</strong> <?php echo $error_msg; ?></div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="register_player.php" class="needs-validation">
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark"><i class="fa-solid fa-user me-2 text-muted"></i>Full Name</label>
                            <input type="text" name="name" class="form-control rounded-3 py-2.5" placeholder="Enter your full name" value="<?php echo htmlspecialchars($_POST['name'] ?? $_SESSION['name'] ?? ''); ?>" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold text-dark"><i class="fa-solid fa-calendar me-2 text-muted"></i>Age</label>
                                <input type="number" name="age" class="form-control rounded-3 py-2.5" placeholder="Enter age" min="10" max="99" value="<?php echo htmlspecialchars($_POST['age'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold text-dark"><i class="fa-solid fa-mobile-screen me-2 text-muted"></i>Mobile Number</label>
                                <input type="text" name="mobile" class="form-control rounded-3 py-2.5" placeholder="Enter mobile number" value="<?php echo htmlspecialchars($_POST['mobile'] ?? ''); ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark"><i class="fa-solid fa-trophy me-2 text-muted"></i>Playing Role</label>
                            <select name="role" class="form-select rounded-3 py-2.5" required>
                                <option value="" disabled selected>Select playing role</option>
                                <option value="Batsman" <?php echo (isset($_POST['role']) && $_POST['role'] == 'Batsman') ? 'selected' : ''; ?>>Batsman</option>
                                <option value="Bowler" <?php echo (isset($_POST['role']) && $_POST['role'] == 'Bowler') ? 'selected' : ''; ?>>Bowler</option>
                                <option value="All-rounder" <?php echo (isset($_POST['role']) && $_POST['role'] == 'All-rounder') ? 'selected' : ''; ?>>All-rounder</option>
                                <option value="Wicketkeeper-Batsman" <?php echo (isset($_POST['role']) && $_POST['role'] == 'Wicketkeeper-Batsman') ? 'selected' : ''; ?>>Wicketkeeper-Batsman</option>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label class="form-label fw-semibold text-dark"><i class="fa-solid fa-hands me-2 text-muted"></i>Batting Style</label>
                                <select name="batting_style" class="form-select rounded-3 py-2.5" required>
                                    <option value="" disabled selected>Select batting hand</option>
                                    <option value="Right-hand bat" <?php echo (isset($_POST['batting_style']) && $_POST['batting_style'] == 'Right-hand bat') ? 'selected' : ''; ?>>Right-hand bat</option>
                                    <option value="Left-hand bat" <?php echo (isset($_POST['batting_style']) && $_POST['batting_style'] == 'Left-hand bat') ? 'selected' : ''; ?>>Left-hand bat</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label class="form-label fw-semibold text-dark"><i class="fa-solid fa-baseball me-2 text-muted"></i>Bowling Style</label>
                                <select name="bowling_style" class="form-select rounded-3 py-2.5" required>
                                    <option value="" disabled selected>Select bowling style</option>
                                    <option value="Right-arm fast" <?php echo (isset($_POST['bowling_style']) && $_POST['bowling_style'] == 'Right-arm fast') ? 'selected' : ''; ?>>Right-arm fast</option>
                                    <option value="Right-arm medium" <?php echo (isset($_POST['bowling_style']) && $_POST['bowling_style'] == 'Right-arm medium') ? 'selected' : ''; ?>>Right-arm medium</option>
                                    <option value="Right-arm spin" <?php echo (isset($_POST['bowling_style']) && $_POST['bowling_style'] == 'Right-arm spin') ? 'selected' : ''; ?>>Right-arm spin</option>
                                    <option value="Left-arm fast" <?php echo (isset($_POST['bowling_style']) && $_POST['bowling_style'] == 'Left-arm fast') ? 'selected' : ''; ?>>Left-arm fast</option>
                                    <option value="Left-arm medium" <?php echo (isset($_POST['bowling_style']) && $_POST['bowling_style'] == 'Left-arm medium') ? 'selected' : ''; ?>>Left-arm medium</option>
                                    <option value="Left-arm spin" <?php echo (isset($_POST['bowling_style']) && $_POST['bowling_style'] == 'Left-arm spin') ? 'selected' : ''; ?>>Left-arm spin</option>
                                    <option value="None" <?php echo (isset($_POST['bowling_style']) && $_POST['bowling_style'] == 'None') ? 'selected' : ''; ?>>None (Pure Batsman)</option>
                                </select>
                            </div>
                        </div>

                        <button type="submit" name="register_player" class="btn btn-custom btn-lg w-100 py-3 shadow border-0 text-uppercase tracking-wider"><i class="fa-solid fa-paper-plane me-2"></i>Submit Registration</button>
                    </form>
                </div>
            </div>

            <?php if ($my_registrations && mysqli_num_rows($my_registrations) > 0): ?>
                <div class="card shadow border-0 rounded-4 overflow-hidden">
                    <div class="card-header bg-light py-3 px-4 border-bottom">
                        <h5 class="fw-bold text-dark m-0"><i class="fa-solid fa-clock-rotate-left me-2 text-muted"></i>My Registration History</h5>
                    </div>
                    <div class="list-group list-group-flush">
                        <?php while($reg = mysqli_fetch_assoc($my_registrations)): ?>
                            <div class="list-group-item p-4">
                                <div class="d-flex w-100 justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold text-dark mb-0"><?php echo htmlspecialchars($reg['role']); ?> (<?php echo htmlspecialchars($reg['mobile']); ?>)</h6>
                                    <?php 
                                        $badge_class = "bg-warning text-dark";
                                        if($reg['status'] == 'approved') $badge_class = "bg-success text-white";
                                        if($reg['status'] == 'rejected') $badge_class = "bg-danger text-white";
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?> px-3 py-2 rounded-pill text-uppercase font-monospace"><?php echo htmlspecialchars($reg['status']); ?></span>
                                </div>
                                <p class="mb-1 text-muted small">Submitted: <?php echo date('d M Y, h:i A', strtotime($reg['created_at'])); ?></p>
                                <div class="small text-secondary">
                                    <span><strong>Batting:</strong> <?php echo htmlspecialchars($reg['batting_style']); ?></span>
                                    <span class="mx-2">|</span>
                                    <span><strong>Bowling:</strong> <?php echo htmlspecialchars($reg['bowling_style']); ?></span>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
