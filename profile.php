<?php 
include 'includes/public_header.php';

// Check if user is logged in
if (!isset($_SESSION['user_logged_in']) && !isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

// Robust user identification logic
$user_id = 0;
if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    $user_id = intval($_SESSION['user_id']);
} elseif (isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id'])) {
    $user_id = intval($_SESSION['admin_id']);
} elseif (isset($_SESSION['user_username']) && !empty($_SESSION['user_username'])) {
    $uname = mysqli_real_escape_string($conn, $_SESSION['user_username']);
    $r = mysqli_query($conn, "SELECT id FROM users WHERE username='$uname'");
    if ($r && $row = mysqli_fetch_assoc($r)) {
        $user_id = intval($row['id']);
        $_SESSION['user_id'] = $user_id;
    }
} elseif (isset($_SESSION['admin_user']) && !empty($_SESSION['admin_user'])) {
    $uname = mysqli_real_escape_string($conn, $_SESSION['admin_user']);
    $r = mysqli_query($conn, "SELECT id FROM users WHERE username='$uname'");
    if ($r && $row = mysqli_fetch_assoc($r)) {
        $user_id = intval($row['id']);
        $_SESSION['admin_id'] = $user_id;
    }
}

$success_msg = "";
$error_msg = "";

// Handle Profile Name Update
if (isset($_POST['update_profile'])) {
    $new_name = trim(mysqli_real_escape_string($conn, $_POST['name']));
    
    if (empty($new_name)) {
        $error_msg = "Please enter a valid full name.";
    } else {
        $update_query = "UPDATE users SET name = '$new_name' WHERE id = $user_id";
        if (mysqli_query($conn, $update_query)) {
            $_SESSION['name'] = $new_name;
            $success_msg = "Profile updated successfully!";
        } else {
            $error_msg = "Error updating profile: " . mysqli_error($conn);
        }
    }
}

// Handle Password Change
if (isset($_POST['change_password'])) {
    $current_pass = trim($_POST['current_password'] ?? '');
    $new_pass = trim($_POST['new_password'] ?? '');
    $confirm_pass = trim($_POST['confirm_password'] ?? '');
    
    if (empty($current_pass) || empty($new_pass) || empty($confirm_pass)) {
        $error_msg = "All password fields are required!";
    } elseif ($new_pass !== $confirm_pass) {
        $error_msg = "New password and Confirm password do not match!";
    } elseif (strlen($new_pass) < 4) {
        $error_msg = "New password must be at least 4 characters long!";
    } else {
        // Fetch current password from DB
        $res = mysqli_query($conn, "SELECT password FROM users WHERE id = $user_id");
        if ($res && mysqli_num_rows($res) > 0) {
            $user_row = mysqli_fetch_assoc($res);
            $db_password = $user_row['password'];
            
            if (md5($current_pass) !== $db_password && $current_pass !== $db_password) {
                $error_msg = "Incorrect current password!";
            } else {
                $new_pass_hash = md5($new_pass);
                $pass_update = mysqli_query($conn, "UPDATE users SET password = '$new_pass_hash' WHERE id = $user_id");
                if ($pass_update) {
                    $success_msg = "Password changed successfully!";
                } else {
                    $error_msg = "Failed to update password: " . mysqli_error($conn);
                }
            }
        } else {
            $error_msg = "User account not found in database. Please log in again.";
        }
    }
}

// Fetch fresh user details
$user_data_res = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
$user_info = ($user_data_res && mysqli_num_rows($user_data_res) > 0) 
    ? mysqli_fetch_assoc($user_data_res) 
    : ['name' => $_SESSION['name'] ?? 'User', 'username' => $_SESSION['user_username'] ?? $_SESSION['admin_user'] ?? 'user', 'role' => $_SESSION['role'] ?? 'user', 'created_at' => date('Y-m-d H:i:s')];
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="d-flex align-items-center mb-4">
                <i class="fa-solid fa-id-card fs-1 text-success me-3"></i>
                <div>
                    <h2 class="fw-bold m-0 text-dark">My Profile &amp; Settings</h2>
                    <p class="text-muted m-0">Manage your personal information and update your account password</p>
                </div>
            </div>

            <?php if (!empty($success_msg)): ?>
                <div class="alert alert-success alert-dismissible fade show shadow-sm border-0" role="alert">
                    <i class="fa-solid fa-circle-check me-2"></i><?php echo $success_msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($error_msg)): ?>
                <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0" role="alert">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i><?php echo $error_msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Account Overview Card -->
                <div class="col-md-5">
                    <div class="card card-custom p-4 text-center h-100 bg-white border-0 shadow-sm">
                        <div class="mb-3 position-relative d-inline-block mx-auto">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto shadow-sm" style="width: 100px; height: 100px; font-size: 40px;">
                                <i class="fa-solid fa-user"></i>
                            </div>
                        </div>
                        <h4 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($user_info['name']); ?></h4>
                        <p class="text-muted mb-3">@<?php echo htmlspecialchars($user_info['username']); ?></p>
                        
                        <div class="text-start bg-light p-3 rounded-3 mt-2">
                            <div class="mb-2">
                                <small class="text-muted d-block">Role</small>
                                <span class="badge <?php echo $user_info['role'] == 'admin' ? 'bg-danger' : 'bg-success'; ?> px-3 py-1">
                                    <i class="fa-solid <?php echo $user_info['role'] == 'admin' ? 'fa-shield-halved' : 'fa-user'; ?> me-1"></i>
                                    <?php echo ucfirst(htmlspecialchars($user_info['role'])); ?>
                                </span>
                            </div>
                            <div>
                                <small class="text-muted d-block">Member Since</small>
                                <strong class="text-dark small"><i class="fa-regular fa-calendar-alt me-1 text-primary"></i><?php echo date('d M Y', strtotime($user_info['created_at'])); ?></strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Forms Column -->
                <div class="col-md-7">
                    <!-- Update Profile Name Form -->
                    <div class="card card-custom p-4 bg-white border-0 shadow-sm mb-4">
                        <h5 class="fw-bold text-dark mb-3 border-bottom pb-2">
                            <i class="fa-solid fa-user-gear text-primary me-2"></i>Personal Details
                        </h5>
                        <form method="POST" action="profile.php">
                            <div class="mb-3">
                                <label class="form-label text-muted fw-semibold">Username</label>
                                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($user_info['username']); ?>" readonly disabled>
                                <small class="text-muted">Username cannot be changed.</small>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted fw-semibold">Full Name</label>
                                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user_info['name']); ?>" required>
                            </div>
                            <button type="submit" name="update_profile" class="btn btn-custom w-100 fw-bold">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Save Profile Details
                            </button>
                        </form>
                    </div>

                    <!-- Change Password Form -->
                    <div class="card card-custom p-4 bg-white border-0 shadow-sm">
                        <h5 class="fw-bold text-dark mb-3 border-bottom pb-2">
                            <i class="fa-solid fa-lock text-warning me-2"></i>Change Password
                        </h5>
                        <form method="POST" action="profile.php">
                            <div class="mb-3">
                                <label class="form-label text-muted fw-semibold">Current Password</label>
                                <input type="password" name="current_password" class="form-control" placeholder="Enter current password" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted fw-semibold">New Password</label>
                                <input type="password" name="new_password" class="form-control" placeholder="Enter new password" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted fw-semibold">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control" placeholder="Re-enter new password" required>
                            </div>
                            <button type="submit" name="change_password" class="btn btn-dark w-100 fw-bold">
                                <i class="fa-solid fa-key me-1"></i> Update Password
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/public_footer.php'; ?>
