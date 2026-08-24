<?php 
include '../db.php'; 
include 'includes/header.php'; 

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: ../login.php');
    exit;
}

$success_msg = "";
$error_msg = "";

// Handle Edit Player Registration (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_player_submit'])) {
    $edit_id = intval($_POST['player_id']);
    $e_name = mysqli_real_escape_string($conn, trim($_POST['name'] ?? ''));
    $e_age = intval($_POST['age'] ?? 0);
    $e_mobile = mysqli_real_escape_string($conn, trim($_POST['mobile'] ?? ''));
    $e_role = mysqli_real_escape_string($conn, trim($_POST['role'] ?? 'Batsman'));
    $e_batting = mysqli_real_escape_string($conn, trim($_POST['batting_style'] ?? 'Right Hand Bat'));
    $e_bowling = mysqli_real_escape_string($conn, trim($_POST['bowling_style'] ?? 'Right Arm Fast'));
    $e_status = mysqli_real_escape_string($conn, trim($_POST['status'] ?? 'pending'));

    if (!empty($e_name) && !empty($e_mobile)) {
        $update_sql = "UPDATE students SET 
                        name = '$e_name', 
                        age = $e_age, 
                        mobile = '$e_mobile', 
                        role = '$e_role', 
                        batting_style = '$e_batting', 
                        bowling_style = '$e_bowling', 
                        status = '$e_status' 
                       WHERE id = $edit_id";
        if (mysqli_query($conn, $update_sql)) {
            // Also sync in players table if approved
            if ($e_status === 'approved') {
                $check_p = mysqli_query($conn, "SELECT id FROM players WHERE name = '$e_name'");
                if (mysqli_num_rows($check_p) === 0) {
                    mysqli_query($conn, "INSERT INTO players (name, age, role, batting_style, bowling_style) VALUES ('$e_name', $e_age, '$e_role', '$e_batting', '$e_bowling')");
                } else {
                    mysqli_query($conn, "UPDATE players SET age = $e_age, role = '$e_role', batting_style = '$e_batting', bowling_style = '$e_bowling' WHERE name = '$e_name'");
                }
            }
            $success_msg = "Player '<strong>" . htmlspecialchars($e_name) . "</strong>' details successfully updated!";
        } else {
            $error_msg = "Failed to update player: " . mysqli_error($conn);
        }
    } else {
        $error_msg = "Player Name and Mobile Number are required.";
    }
}

// Handle GET Actions (Approve / Reject / Reset / Delete)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];

    $verify_res = mysqli_query($conn, "SELECT * FROM students WHERE id = $id");
    if ($verify_res && mysqli_num_rows($verify_res) > 0) {
        $student = mysqli_fetch_assoc($verify_res);
        $name_safe = mysqli_real_escape_string($conn, $student['name']);
        
        if ($action === 'approve') {
            mysqli_query($conn, "START TRANSACTION");
            
            $name = mysqli_real_escape_string($conn, $student['name']);
            $age = intval($student['age']);
            $role = mysqli_real_escape_string($conn, $student['role']);
            $batting_style = mysqli_real_escape_string($conn, $student['batting_style']);
            $bowling_style = mysqli_real_escape_string($conn, $student['bowling_style']);
            
            // Check if player already exists in players table
            $check_pl = mysqli_query($conn, "SELECT id FROM players WHERE name = '$name'");
            $ins_success = true;
            if (mysqli_num_rows($check_pl) === 0) {
                $insert_query = "INSERT INTO players (name, age, role, batting_style, bowling_style) VALUES ('$name', $age, '$role', '$batting_style', '$bowling_style')";
                $ins_success = mysqli_query($conn, $insert_query);
            }
            
            if ($ins_success) {
                $update_query = "UPDATE students SET status = 'approved' WHERE id = $id";
                if (mysqli_query($conn, $update_query)) {
                    mysqli_query($conn, "COMMIT");
                    $success_msg = "Player '<strong>" . htmlspecialchars($student['name']) . "</strong>' approved and successfully registered!";
                } else {
                    mysqli_query($conn, "ROLLBACK");
                    $error_msg = "Failed to update status: " . mysqli_error($conn);
                }
            } else {
                mysqli_query($conn, "ROLLBACK");
                $error_msg = "Failed to add player to database: " . mysqli_error($conn);
            }
        } elseif ($action === 'reject') {
            $update_query = "UPDATE students SET status = 'rejected' WHERE id = $id";
            if (mysqli_query($conn, $update_query)) {
                // Optionally remove from players table
                mysqli_query($conn, "DELETE FROM players WHERE name = '$name_safe'");
                $success_msg = "Registration request for '<strong>" . htmlspecialchars($student['name']) . "</strong>' marked as Rejected.";
            } else {
                $error_msg = "Failed to reject registration: " . mysqli_error($conn);
            }
        } elseif ($action === 'reset_pending') {
            $update_query = "UPDATE students SET status = 'pending' WHERE id = $id";
            if (mysqli_query($conn, $update_query)) {
                mysqli_query($conn, "DELETE FROM players WHERE name = '$name_safe'");
                $success_msg = "Player '<strong>" . htmlspecialchars($student['name']) . "</strong>' status reset back to Pending.";
            } else {
                $error_msg = "Failed to reset status: " . mysqli_error($conn);
            }
        } elseif ($action === 'delete') {
            // Delete from both students and players
            mysqli_query($conn, "DELETE FROM players WHERE name = '$name_safe'");
            $del_query = "DELETE FROM students WHERE id = $id";
            if (mysqli_query($conn, $del_query)) {
                $success_msg = "Registration record for '<strong>" . htmlspecialchars($student['name']) . "</strong>' permanently deleted.";
            } else {
                $error_msg = "Failed to delete record: " . mysqli_error($conn);
            }
        }
    } else {
        $error_msg = "Registration record not found.";
    }
}

// Handle tab filter & Search
$filter = $_GET['filter'] ?? 'pending';
$allowed_filters = ['all', 'pending', 'approved', 'rejected'];
if (!in_array($filter, $allowed_filters)) {
    $filter = 'pending';
}

$search = trim($_GET['search'] ?? '');
$search_escaped = mysqli_real_escape_string($conn, $search);

// Build query
$query = "SELECT * FROM students WHERE 1=1";
if ($filter !== 'all') {
    $query .= " AND status = '$filter'";
}
if (!empty($search_escaped)) {
    $query .= " AND (name LIKE '%$search_escaped%' OR mobile LIKE '%$search_escaped%' OR role LIKE '%$search_escaped%')";
}
$query .= " ORDER BY created_at DESC";
$result = mysqli_query($conn, $query);

// Counts for Badges
$cnt_all = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM students"))['c'] ?? 0;
$cnt_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM students WHERE status='pending'"))['c'] ?? 0;
$cnt_approved = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM students WHERE status='approved'"))['c'] ?? 0;
$cnt_rejected = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM students WHERE status='rejected'"))['c'] ?? 0;
if (isset($_GET['msg'])) {
    $success_msg = htmlspecialchars($_GET['msg']);
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold text-dark m-0"><i class="fa-solid fa-user-check text-success me-2"></i> Player Registrations &amp; Approvals</h2>
        <p class="text-muted mb-0">Approve, reject, edit, or manage all incoming player requests.</p>
    </div>
    <div>
        <a href="../register_player.php" target="_blank" class="btn btn-primary rounded-pill fw-bold shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> New Registration Form ↗
        </a>
    </div>
</div>

<?php if (!empty($success_msg)): ?>
    <div class="alert alert-success alert-dismissible fade show shadow-sm border-start border-success border-4 mb-4" role="alert">
        <i class="fa-solid fa-circle-check fs-5 me-2 text-success"></i>
        <span><?php echo $success_msg; ?></span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (!empty($error_msg)): ?>
    <div class="alert alert-danger alert-dismissible fade show shadow-sm border-start border-danger border-4 mb-4" role="alert">
        <i class="fa-solid fa-circle-xmark fs-5 me-2 text-danger"></i>
        <span><strong>Error:</strong> <?php echo $error_msg; ?></span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Quick Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white border-start border-warning border-4">
            <small class="text-muted fw-bold">Pending Review</small>
            <h3 class="fw-bold text-warning mb-0"><?php echo $cnt_pending; ?></h3>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white border-start border-success border-4">
            <small class="text-muted fw-bold">Approved Players</small>
            <h3 class="fw-bold text-success mb-0"><?php echo $cnt_approved; ?></h3>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white border-start border-danger border-4">
            <small class="text-muted fw-bold">Rejected</small>
            <h3 class="fw-bold text-danger mb-0"><?php echo $cnt_rejected; ?></h3>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white border-start border-primary border-4">
            <small class="text-muted fw-bold">Total Registrations</small>
            <h3 class="fw-bold text-primary mb-0"><?php echo $cnt_all; ?></h3>
        </div>
    </div>
</div>

<div class="card card-stat p-4 mb-4">
    <!-- Filter Tabs & Search Bar -->
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <ul class="nav nav-pills gap-2">
            <li class="nav-item">
                <a class="nav-link fw-bold rounded-pill px-3 <?php echo $filter === 'pending' ? 'active bg-warning text-dark' : 'bg-light text-muted'; ?>" href="approvals.php?filter=pending">
                    <i class="fa-solid fa-clock me-1"></i> Pending 
                    <span class="badge bg-dark text-white rounded-pill ms-1"><?php echo $cnt_pending; ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link fw-bold rounded-pill px-3 <?php echo $filter === 'approved' ? 'active bg-success text-white' : 'bg-light text-muted'; ?>" href="approvals.php?filter=approved">
                    <i class="fa-solid fa-circle-check me-1"></i> Approved
                    <span class="badge bg-light text-dark rounded-pill ms-1"><?php echo $cnt_approved; ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link fw-bold rounded-pill px-3 <?php echo $filter === 'rejected' ? 'active bg-danger text-white' : 'bg-light text-muted'; ?>" href="approvals.php?filter=rejected">
                    <i class="fa-solid fa-circle-xmark me-1"></i> Rejected
                    <span class="badge bg-light text-dark rounded-pill ms-1"><?php echo $cnt_rejected; ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link fw-bold rounded-pill px-3 <?php echo $filter === 'all' ? 'active bg-dark text-white' : 'bg-light text-muted'; ?>" href="approvals.php?filter=all">
                    <i class="fa-solid fa-list me-1"></i> All
                    <span class="badge bg-secondary text-white rounded-pill ms-1"><?php echo $cnt_all; ?></span>
                </a>
            </li>
        </ul>

        <!-- Search input -->
        <form method="GET" action="approvals.php" class="d-flex gap-2">
            <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                <input type="text" name="search" class="form-control border-start-0" placeholder="Search name, phone, role..." value="<?php echo htmlspecialchars($search); ?>">
                <?php if(!empty($search)): ?>
                    <a href="approvals.php?filter=<?php echo $filter; ?>" class="btn btn-outline-secondary"><i class="fa-solid fa-xmark"></i></a>
                <?php endif; ?>
                <button type="submit" class="btn btn-dark">Search</button>
            </div>
        </form>
    </div>

    <!-- Registrations Table -->
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Date</th>
                    <th>Player Name</th>
                    <th>Age</th>
                    <th>Mobile</th>
                    <th>Role</th>
                    <th>Batting & Bowling</th>
                    <th>Status</th>
                    <th class="text-center" style="min-width: 220px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && mysqli_num_rows($result) > 0): ?>
                    <?php $sr = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td class="text-muted fw-bold"><?php echo $sr++; ?></td>
                            <td>
                                <small class="text-muted d-block"><?php echo date('d M Y', strtotime($row['created_at'])); ?></small>
                                <small class="text-muted" style="font-size: 11px;"><?php echo date('h:i A', strtotime($row['created_at'])); ?></small>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary bg-opacity-10 text-primary fw-bold rounded-circle p-2 me-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                        <?php echo strtoupper(substr($row['name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <span class="fw-bold text-dark d-block"><?php echo htmlspecialchars($row['name']); ?></span>
                                        <small class="text-muted">ID: #<?php echo $row['id']; ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?php echo intval($row['age']); ?> yrs</span></td>
                            <td>
                                <a href="tel:<?php echo htmlspecialchars($row['mobile']); ?>" class="text-decoration-none text-dark fw-semibold">
                                    <i class="fa-solid fa-phone text-success me-1"></i><?php echo htmlspecialchars($row['mobile']); ?>
                                </a>
                            </td>
                            <td>
                                <span class="badge bg-info bg-opacity-10 text-info border border-info px-2 py-1 fw-bold">
                                    <i class="fa-solid fa-cricket-bat-ball me-1"></i><?php echo htmlspecialchars($row['role']); ?>
                                </span>
                            </td>
                            <td>
                                <small class="d-block text-dark">🏏 <strong>Bat:</strong> <?php echo htmlspecialchars($row['batting_style']); ?></small>
                                <small class="d-block text-muted">🎯 <strong>Bowl:</strong> <?php echo htmlspecialchars($row['bowling_style']); ?></small>
                            </td>
                            <td>
                                <?php if ($row['status'] === 'approved'): ?>
                                    <span class="badge bg-success px-3 py-2 text-uppercase"><i class="fa-solid fa-circle-check me-1"></i> Approved</span>
                                <?php elseif ($row['status'] === 'rejected'): ?>
                                    <span class="badge bg-danger px-3 py-2 text-uppercase"><i class="fa-solid fa-circle-xmark me-1"></i> Rejected</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark px-3 py-2 text-uppercase"><i class="fa-solid fa-clock me-1"></i> Pending</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm shadow-sm" role="group">
                                    <?php if ($row['status'] === 'pending'): ?>
                                        <a href="approvals.php?filter=<?php echo $filter; ?>&action=approve&id=<?php echo $row['id']; ?>" 
                                           class="btn btn-success fw-bold" 
                                           title="Approve Player"
                                           onclick="return confirm('Majuur (Approve) karvu chhe?')">
                                            <i class="fa-solid fa-check me-1"></i> Approve
                                        </a>
                                        <a href="approvals.php?filter=<?php echo $filter; ?>&action=reject&id=<?php echo $row['id']; ?>" 
                                           class="btn btn-warning text-dark fw-bold" 
                                           title="Reject Request"
                                           onclick="return confirm('Reject karvu chhe?')">
                                            <i class="fa-solid fa-xmark me-1"></i> Reject
                                        </a>
                                    <?php elseif ($row['status'] === 'approved'): ?>
                                        <a href="approvals.php?filter=<?php echo $filter; ?>&action=reject&id=<?php echo $row['id']; ?>" 
                                           class="btn btn-outline-danger fw-semibold" 
                                           title="Change to Rejected"
                                           onclick="return confirm('Approved player ne Reject ma move karvo chhe?')">
                                            <i class="fa-solid fa-ban me-1"></i> Reject
                                        </a>
                                        <a href="approvals.php?filter=<?php echo $filter; ?>&action=reset_pending&id=<?php echo $row['id']; ?>" 
                                           class="btn btn-outline-warning text-dark fw-semibold" 
                                           title="Reset back to Pending"
                                           onclick="return confirm('Status Pending ma reset karvu chhe?')">
                                            <i class="fa-solid fa-rotate-left me-1"></i> Pending
                                        </a>
                                    <?php elseif ($row['status'] === 'rejected'): ?>
                                        <a href="approvals.php?filter=<?php echo $filter; ?>&action=approve&id=<?php echo $row['id']; ?>" 
                                           class="btn btn-outline-success fw-bold" 
                                           title="Re-Approve Player"
                                           onclick="return confirm('Fari thi Approve karvu chhe?')">
                                            <i class="fa-solid fa-check me-1"></i> Re-Approve
                                        </a>
                                        <a href="approvals.php?filter=<?php echo $filter; ?>&action=reset_pending&id=<?php echo $row['id']; ?>" 
                                           class="btn btn-outline-warning text-dark fw-semibold" 
                                           title="Reset back to Pending"
                                           onclick="return confirm('Status Pending ma reset karvu chhe?')">
                                            <i class="fa-solid fa-rotate-left me-1"></i> Pending
                                        </a>
                                    <?php endif; ?>

                                    <!-- Edit Button (Opens Modal) -->
                                    <button type="button" 
                                            class="btn btn-outline-primary" 
                                            title="Edit Player Details"
                                            onclick="openEditModal(<?php echo htmlspecialchars(json_encode($row)); ?>)">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>

                                    <!-- Delete Button -->
                                    <a href="approvals.php?filter=<?php echo $filter; ?>&action=delete&id=<?php echo $row['id']; ?>" 
                                       class="btn btn-outline-danger" 
                                       title="Permanently Delete Record"
                                       onclick="return confirm('Kharakhar a record permanently delete karvu chhe?')">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted py-5">
                            <i class="fa-solid fa-folder-open fs-1 mb-2 d-block opacity-50"></i>
                            <h5 class="fw-bold mb-1">No registration records found</h5>
                            <p class="small text-muted mb-0">Try changing your tab filter or search keyword.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Edit Player Modal -->
<div class="modal fade" id="editPlayerModal" tabindex="-1" aria-labelledby="editPlayerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header bg-dark text-white rounded-top-4">
                <h5 class="modal-title fw-bold" id="editPlayerModalLabel"><i class="fa-solid fa-user-pen text-warning me-2"></i> Edit Player Registration</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="approvals.php?filter=<?php echo htmlspecialchars($filter); ?>">
                <div class="modal-body p-4">
                    <input type="hidden" name="player_id" id="edit_id">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">Player Full Name</label>
                        <input type="text" name="name" id="edit_name" class="form-control rounded-3" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-bold text-dark">Age</label>
                            <input type="number" name="age" id="edit_age" class="form-control rounded-3" min="5" max="60" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold text-dark">Mobile Number</label>
                            <input type="text" name="mobile" id="edit_mobile" class="form-control rounded-3" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">Primary Playing Role</label>
                        <select name="role" id="edit_role" class="form-select rounded-3">
                            <option value="Batsman">Batsman</option>
                            <option value="Bowler">Bowler</option>
                            <option value="All-Rounder">All-Rounder</option>
                            <option value="Wicketkeeper Batsman">Wicketkeeper Batsman</option>
                        </select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-bold text-dark">Batting Style</label>
                            <select name="batting_style" id="edit_batting" class="form-select rounded-3">
                                <option value="Right Hand Bat">Right Hand Bat</option>
                                <option value="Left Hand Bat">Left Hand Bat</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold text-dark">Bowling Style</label>
                            <select name="bowling_style" id="edit_bowling" class="form-select rounded-3">
                                <option value="Right Arm Fast">Right Arm Fast</option>
                                <option value="Right Arm Medium">Right Arm Medium</option>
                                <option value="Right Arm Spin / Off-Break">Right Arm Spin</option>
                                <option value="Left Arm Fast">Left Arm Fast</option>
                                <option value="Left Arm Spin / Orthodox">Left Arm Spin</option>
                                <option value="None">None</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">Approval Status</label>
                        <select name="status" id="edit_status" class="form-select rounded-3 fw-bold">
                            <option value="pending" class="text-warning">Pending</option>
                            <option value="approved" class="text-success">Approved</option>
                            <option value="rejected" class="text-danger">Rejected</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_player_submit" class="btn btn-success rounded-pill px-4 fw-bold">
                        <i class="fa-solid fa-save me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openEditModal(player) {
    document.getElementById('edit_id').value = player.id;
    document.getElementById('edit_name').value = player.name;
    document.getElementById('edit_age').value = player.age;
    document.getElementById('edit_mobile').value = player.mobile;
    document.getElementById('edit_role').value = player.role;
    document.getElementById('edit_batting').value = player.batting_style;
    document.getElementById('edit_bowling').value = player.bowling_style;
    document.getElementById('edit_status').value = player.status;

    var editModal = new bootstrap.Modal(document.getElementById('editPlayerModal'));
    editModal.show();
}
</script>

<?php include 'includes/footer.php'; ?>
