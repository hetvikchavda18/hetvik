<?php 
include '../db.php'; 
include 'includes/header.php'; 

$msg = '';
$error = '';

// Handle Delete Request
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $delete_id = intval($_GET['id']);
    
    // Prevent admin from deleting their own logged-in account
    if (isset($_SESSION['admin_id']) && $_SESSION['admin_id'] == $delete_id) {
        $error = "You cannot delete your currently logged-in admin account!";
    } else {
        $check = mysqli_query($conn, "SELECT * FROM users WHERE id = $delete_id");
        if ($check && mysqli_num_rows($check) > 0) {
            $user_data = mysqli_fetch_assoc($check);
            $del = mysqli_query($conn, "DELETE FROM users WHERE id = $delete_id");
            if ($del) {
                $msg = "User <strong>" . htmlspecialchars($user_data['username']) . "</strong> removed successfully!";
            } else {
                $error = "Failed to remove user: " . mysqli_error($conn);
            }
        } else {
            $error = "User not found!";
        }
    }
}

// Fetch all users
$users_result = mysqli_query($conn, "SELECT * FROM users ORDER BY id DESC");
$total_users = $users_result ? mysqli_num_rows($users_result) : 0;
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold text-dark m-0"><i class="fa-solid fa-users me-2 text-primary"></i>User Management</h2>
        <p class="text-muted m-0">View, manage, and remove registered users from the platform</p>
    </div>
    <span class="badge bg-primary fs-6 px-3 py-2 rounded-pill">
        Total Users: <?php echo $total_users; ?>
    </span>
</div>

<?php if(!empty($msg)): ?>
    <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i><?php echo $msg; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if(!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-2"></i><?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="card card-stat p-4 border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle datatable">
            <thead class="table-light">
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Joined Date</th>
                    <th class="text-center" style="width: 120px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                if ($users_result && mysqli_num_rows($users_result) > 0) {
                    while ($user = mysqli_fetch_assoc($users_result)) {
                        $is_current_user = (isset($_SESSION['admin_id']) && $_SESSION['admin_id'] == $user['id']);
                        $role_badge = ($user['role'] === 'admin') 
                            ? '<span class="badge bg-danger"><i class="fa-solid fa-shield-cat me-1"></i> Admin</span>' 
                            : '<span class="badge bg-secondary"><i class="fa-solid fa-user me-1"></i> User</span>';
                        
                        $created_date = date('d M Y, h:i A', strtotime($user['created_at']));
                        
                        echo "<tr>";
                        echo "<td class='fw-bold text-muted'>#" . htmlspecialchars($user['id']) . "</td>";
                        echo "<td><strong class='text-dark'>" . htmlspecialchars($user['name']) . "</strong></td>";
                        echo "<td><code>" . htmlspecialchars($user['username']) . "</code></td>";
                        echo "<td>" . $role_badge . "</td>";
                        echo "<td class='small text-muted'>" . $created_date . "</td>";
                        echo "<td class='text-center'>";
                        
                        if ($is_current_user) {
                            echo "<span class='badge bg-light text-muted border' title='Currently logged in'>Active Admin</span>";
                        } else {
                            echo "<a href='users.php?action=delete&id=" . $user['id'] . "' 
                                     class='btn btn-sm btn-outline-danger' 
                                     onclick=\"return confirm('Are you sure you want to remove user \\'" . addslashes(htmlspecialchars($user['username'])) . "\\'? This action cannot be undone.');\">
                                     <i class='fa-solid fa-trash-can me-1'></i> Delete
                                  </a>";
                        }
                        
                        echo "</td>";
                        echo "</tr>";
                    }
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
