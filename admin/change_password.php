<?php 
include '../db.php'; 
include 'includes/header.php'; 

// Robust admin identification logic
$admin_id = 0;
if (isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id'])) {
    $admin_id = intval($_SESSION['admin_id']);
} elseif (isset($_SESSION['admin_user']) && !empty($_SESSION['admin_user'])) {
    $uname = mysqli_real_escape_string($conn, $_SESSION['admin_user']);
    $r = mysqli_query($conn, "SELECT id FROM users WHERE username='$uname'");
    if ($r && $row = mysqli_fetch_assoc($r)) {
        $admin_id = intval($row['id']);
        $_SESSION['admin_id'] = $admin_id;
    }
}

$success_msg = "";
$error_msg = "";

// Handle Profile Name Update
if (isset($_POST['update_admin_profile'])) {
    $new_name = trim(mysqli_real_escape_string($conn, $_POST['name']));
    
    if (empty($new_name)) {
        $error_msg = "Please enter a valid full name.";
    } else {
        $update_query = "UPDATE users SET name = '$new_name' WHERE id = $admin_id";
        if (mysqli_query($conn, $update_query)) {
            $_SESSION['name'] = $new_name;
            $success_msg = "Admin profile name updated successfully!";
        } else {
            $error_msg = "Error updating admin profile: " . mysqli_error($conn);
        }
    }
}

// Handle Password Change
if (isset($_POST['change_admin_password'])) {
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
        $res = mysqli_query($conn, "SELECT password FROM users WHERE id = $admin_id");
        if ($res && mysqli_num_rows($res) > 0) {
            $user_row = mysqli_fetch_assoc($res);
            $db_password = $user_row['password'];
            
            if (md5($current_pass) !== $db_password && $current_pass !== $db_password) {
                $error_msg = "Incorrect current password!";
            } else {
                $new_pass_hash = md5($new_pass);
                $pass_update = mysqli_query($conn, "UPDATE users SET password = '$new_pass_hash' WHERE id = $admin_id");
                if ($pass_update) {
                    $success_msg = "Admin password updated successfully!";
                } else {
                    $error_msg = "Failed to update password: " . mysqli_error($conn);
                }
            }
        } else {
            $error_msg = "Admin account not found in database. Please log in again.";
        }
    }
}

// Fetch admin info
$admin_res = mysqli_query($conn, "SELECT * FROM users WHERE id = $admin_id");
$admin_info = ($admin_res && mysqli_num_rows($admin_res) > 0) 
    ? mysqli_fetch_assoc($admin_res) 
    : ['name' => $_SESSION['name'] ?? 'Admin', 'username' => $_SESSION['admin_user'] ?? 'admin', 'role' => 'admin', 'created_at' => date('Y-m-d H:i:s')];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold text-dark m-0"><i class="fa-solid fa-user-shield me-2 text-primary"></i>Admin Profile &amp; Security</h2>
        <p class="text-muted m-0">Update your admin profile details and account password</p>
    </div>
</div>

<?php if (!empty($success_msg)): ?>
    <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i><?php echo $success_msg; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (!empty($error_msg)): ?>
    <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-2"></i><?php echo $error_msg; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Admin Account Card -->
    <div class="col-md-4">
        <div class="card card-stat p-4 text-center border-0 shadow-sm h-100">
            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3 shadow-sm" style="width: 90px; height: 90px; font-size: 36px;">
                <i class="fa-solid fa-user-gear"></i>
            </div>
            <h4 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($admin_info['name']); ?></h4>
            <p class="text-muted mb-3">@<?php echo htmlspecialchars($admin_info['username']); ?></p>
            
            <div class="text-start bg-light p-3 rounded-3 mt-auto">
                <div class="mb-2">
                    <small class="text-muted d-block">System Role</small>
                    <span class="badge bg-danger px-3 py-1"><i class="fa-solid fa-shield-cat me-1"></i> System Administrator</span>
                </div>
                <div>
                    <small class="text-muted d-block">Account Created</small>
                    <strong class="text-dark small"><i class="fa-regular fa-calendar-alt me-1 text-primary"></i><?php echo date('d M Y, h:i A', strtotime($admin_info['created_at'])); ?></strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Profile & Password Forms -->
    <div class="col-md-8">
        <!-- Edit Profile Name Form -->
        <div class="card card-stat p-4 border-0 shadow-sm mb-4">
            <h5 class="fw-bold text-dark mb-3 border-bottom pb-2">
                <i class="fa-solid fa-user-pen text-primary me-2"></i>Admin Personal Details
            </h5>
            <form method="POST" action="change_password.php">
                <div class="mb-3">
                    <label class="form-label text-muted fw-semibold">Admin Username</label>
                    <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($admin_info['username']); ?>" readonly disabled>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted fw-semibold">Admin Full Name</label>
                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($admin_info['name']); ?>" required>
                </div>
                <button type="submit" name="update_admin_profile" class="btn btn-primary fw-bold px-4">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                </button>
            </form>
        </div>

        <!-- Change Password Form -->
        <div class="card card-stat p-4 border-0 shadow-sm">
            <h5 class="fw-bold text-dark mb-3 border-bottom pb-2">
                <i class="fa-solid fa-key text-warning me-2"></i>Change Admin Password
            </h5>
            <form method="POST" action="change_password.php">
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
                <button type="submit" name="change_admin_password" class="btn btn-dark fw-bold px-4">
                    <i class="fa-solid fa-lock me-1"></i> Update Admin Password
                </button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
