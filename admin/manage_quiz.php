<?php 
include '../db.php'; 
include 'includes/header.php'; 

$msg = '';
$msg_type = '';

// Handle Add Question
if (isset($_POST['add_question'])) {
    $question = mysqli_real_escape_string($conn, trim($_POST['question']));
    $opt_a = mysqli_real_escape_string($conn, trim($_POST['option_a']));
    $opt_b = mysqli_real_escape_string($conn, trim($_POST['option_b']));
    $opt_c = mysqli_real_escape_string($conn, trim($_POST['option_c']));
    $opt_d = mysqli_real_escape_string($conn, trim($_POST['option_d']));
    $correct = strtoupper(trim($_POST['correct_option']));
    $explanation = mysqli_real_escape_string($conn, trim($_POST['explanation']));
    $category = mysqli_real_escape_string($conn, trim($_POST['category']));

    if (!empty($question) && !empty($opt_a) && !empty($opt_b) && in_array($correct, ['A', 'B', 'C', 'D'])) {
        $stmt = mysqli_prepare($conn, "INSERT INTO quiz_questions (question, option_a, option_b, option_c, option_d, correct_option, explanation, category) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ssssssss", $question, $opt_a, $opt_b, $opt_c, $opt_d, $correct, $explanation, $category);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $msg = "New question added successfully!";
            $msg_type = "success";
        } else {
            $msg = "Error adding question: " . mysqli_error($conn);
            $msg_type = "danger";
        }
    } else {
        $msg = "Please fill in all required fields properly.";
        $msg_type = "warning";
    }
}

// Handle Edit Question
if (isset($_POST['edit_question'])) {
    $id = intval($_POST['question_id']);
    $question = mysqli_real_escape_string($conn, trim($_POST['question']));
    $opt_a = mysqli_real_escape_string($conn, trim($_POST['option_a']));
    $opt_b = mysqli_real_escape_string($conn, trim($_POST['option_b']));
    $opt_c = mysqli_real_escape_string($conn, trim($_POST['option_c']));
    $opt_d = mysqli_real_escape_string($conn, trim($_POST['option_d']));
    $correct = strtoupper(trim($_POST['correct_option']));
    $explanation = mysqli_real_escape_string($conn, trim($_POST['explanation']));
    $category = mysqli_real_escape_string($conn, trim($_POST['category']));

    $stmt = mysqli_prepare($conn, "UPDATE quiz_questions SET question=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_option=?, explanation=?, category=? WHERE id=?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ssssssssi", $question, $opt_a, $opt_b, $opt_c, $opt_d, $correct, $explanation, $category, $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $msg = "Question updated successfully!";
        $msg_type = "success";
    } else {
        $msg = "Error updating question: " . mysqli_error($conn);
        $msg_type = "danger";
    }
}

// Handle Delete Question
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM quiz_questions WHERE id = '$id'");
    $msg = "Question deleted successfully!";
    $msg_type = "info";
}

// Fetch stats
$total_questions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM quiz_questions"))['c'] ?? 0;
$total_plays = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM quiz_results"))['c'] ?? 0;
$avg_acc = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(accuracy) as a FROM quiz_results"))['a'] ?? 0;

// Fetch questions list
$category_filter = isset($_GET['cat']) ? mysqli_real_escape_string($conn, $_GET['cat']) : '';
$where = ($category_filter && $category_filter !== 'All') ? "WHERE category = '$category_filter'" : "";
$questions_res = mysqli_query($conn, "SELECT * FROM quiz_questions $where ORDER BY id DESC");
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold text-dark m-0"><i class="fa-solid fa-gamepad text-primary me-2"></i>Cricket Quiz Management</h2>
        <p class="text-muted mb-0">Create, customize, and manage trivia questions for user engagement.</p>
    </div>
    <button class="btn btn-primary rounded-pill fw-bold px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#addQuestionModal">
        <i class="fa-solid fa-plus me-1"></i> Add Question
    </button>
</div>

<?php if (!empty($msg)): ?>
    <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show rounded-3 shadow-sm" role="alert">
        <i class="fa-solid fa-circle-info me-2"></i> <?php echo $msg; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Stats Row -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card card-stat p-3 bg-white border-start border-primary border-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold">Total Questions</span>
                    <h3 class="fw-bold m-0 text-primary"><?php echo $total_questions; ?></h3>
                </div>
                <i class="fa-solid fa-clipboard-question fs-2 text-primary opacity-25"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-stat p-3 bg-white border-start border-success border-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold">Quizzes Attempted</span>
                    <h3 class="fw-bold m-0 text-success"><?php echo $total_plays; ?></h3>
                </div>
                <i class="fa-solid fa-users fs-2 text-success opacity-25"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-stat p-3 bg-white border-start border-warning border-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold">Average Accuracy</span>
                    <h3 class="fw-bold m-0 text-warning"><?php echo number_format($avg_acc, 1); ?>%</h3>
                </div>
                <i class="fa-solid fa-chart-pie fs-2 text-warning opacity-25"></i>
            </div>
        </div>
    </div>
</div>

<!-- Questions Table Card -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <h5 class="fw-bold m-0">Question Bank (<?php echo mysqli_num_rows($questions_res); ?>)</h5>
        <div class="d-flex gap-2">
            <a href="manage_quiz.php" class="btn btn-sm btn-outline-secondary <?php echo (!$category_filter || $category_filter=='All') ? 'active' : ''; ?>">All</a>
            <a href="manage_quiz.php?cat=Legends" class="btn btn-sm btn-outline-secondary <?php echo ($category_filter=='Legends') ? 'active' : ''; ?>">Legends</a>
            <a href="manage_quiz.php?cat=World Cup" class="btn btn-sm btn-outline-secondary <?php echo ($category_filter=='World Cup') ? 'active' : ''; ?>">World Cup</a>
            <a href="manage_quiz.php?cat=T20 & IPL" class="btn btn-sm btn-outline-secondary <?php echo ($category_filter=='T20 & IPL') ? 'active' : ''; ?>">IPL/T20</a>
            <a href="manage_quiz.php?cat=Rules" class="btn btn-sm btn-outline-secondary <?php echo ($category_filter=='Rules') ? 'active' : ''; ?>">Rules</a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;">#</th>
                    <th>Question & Options</th>
                    <th style="width: 120px;">Category</th>
                    <th class="text-center" style="width: 80px;">Correct</th>
                    <th class="text-end" style="width: 120px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($questions_res) > 0): ?>
                    <?php $i = 1; while ($row = mysqli_fetch_assoc($questions_res)): ?>
                        <tr>
                            <td class="text-muted fw-bold"><?php echo $i++; ?></td>
                            <td>
                                <div class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($row['question']); ?></div>
                                <div class="small text-muted d-flex flex-wrap gap-2">
                                    <span class="<?php echo $row['correct_option']=='A' ? 'text-success fw-bold' : ''; ?>"><strong>A:</strong> <?php echo htmlspecialchars($row['option_a']); ?></span> |
                                    <span class="<?php echo $row['correct_option']=='B' ? 'text-success fw-bold' : ''; ?>"><strong>B:</strong> <?php echo htmlspecialchars($row['option_b']); ?></span> |
                                    <span class="<?php echo $row['correct_option']=='C' ? 'text-success fw-bold' : ''; ?>"><strong>C:</strong> <?php echo htmlspecialchars($row['option_c']); ?></span> |
                                    <span class="<?php echo $row['correct_option']=='D' ? 'text-success fw-bold' : ''; ?>"><strong>D:</strong> <?php echo htmlspecialchars($row['option_d']); ?></span>
                                </div>
                                <?php if (!empty($row['explanation'])): ?>
                                    <div class="small text-secondary fst-italic mt-1"><i class="fa-solid fa-lightbulb text-warning me-1"></i><?php echo htmlspecialchars($row['explanation']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill px-2 py-1"><?php echo htmlspecialchars($row['category']); ?></span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-success rounded-circle p-2" style="width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center; font-weight: bold;"><?php echo $row['correct_option']; ?></span>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-outline-primary btn-sm rounded-circle me-1 btn-edit-q" 
                                        data-id="<?php echo $row['id']; ?>"
                                        data-question="<?php echo htmlspecialchars($row['question']); ?>"
                                        data-opta="<?php echo htmlspecialchars($row['option_a']); ?>"
                                        data-optb="<?php echo htmlspecialchars($row['option_b']); ?>"
                                        data-optc="<?php echo htmlspecialchars($row['option_c']); ?>"
                                        data-optd="<?php echo htmlspecialchars($row['option_d']); ?>"
                                        data-correct="<?php echo $row['correct_option']; ?>"
                                        data-explanation="<?php echo htmlspecialchars($row['explanation']); ?>"
                                        data-category="<?php echo htmlspecialchars($row['category']); ?>"
                                        title="Edit">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <a href="manage_quiz.php?delete=<?php echo $row['id']; ?>" class="btn btn-outline-danger btn-sm rounded-circle" onclick="return confirm('Are you sure you want to delete this question?')" title="Delete">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">No questions found in this category.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Question Modal -->
<div class="modal fade" id="addQuestionModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-plus-circle me-2"></i>Add Cricket Trivia Question</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Question Text <span class="text-danger">*</span></label>
                        <textarea name="question" class="form-control" rows="2" placeholder="e.g., Which country won the 2011 ICC World Cup?" required></textarea>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Option A <span class="text-danger">*</span></label>
                            <input type="text" name="option_a" class="form-control" placeholder="Option A" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Option B <span class="text-danger">*</span></label>
                            <input type="text" name="option_b" class="form-control" placeholder="Option B" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Option C <span class="text-danger">*</span></label>
                            <input type="text" name="option_c" class="form-control" placeholder="Option C" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Option D <span class="text-danger">*</span></label>
                            <input type="text" name="option_d" class="form-control" placeholder="Option D" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Correct Option <span class="text-danger">*</span></label>
                            <select name="correct_option" class="form-select" required>
                                <option value="A">Option A</option>
                                <option value="B">Option B</option>
                                <option value="C">Option C</option>
                                <option value="D">Option D</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Category</label>
                            <select name="category" class="form-select">
                                <option value="General">General</option>
                                <option value="Legends">Legends</option>
                                <option value="World Cup">World Cup</option>
                                <option value="T20 & IPL">T20 & IPL</option>
                                <option value="Rules">Rules</option>
                                <option value="Records">Records</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Insight / Explanation (Shown after user answers)</label>
                        <textarea name="explanation" class="form-control" rows="2" placeholder="Brief interesting explanation why this is correct..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_question" class="btn btn-primary rounded-pill px-4 fw-bold">Save Question</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Question Modal -->
<div class="modal fade" id="editQuestionModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form method="POST">
                <input type="hidden" name="question_id" id="edit_id">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square me-2"></i>Edit Question</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Question Text <span class="text-danger">*</span></label>
                        <textarea name="question" id="edit_question" class="form-control" rows="2" required></textarea>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Option A <span class="text-danger">*</span></label>
                            <input type="text" name="option_a" id="edit_opta" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Option B <span class="text-danger">*</span></label>
                            <input type="text" name="option_b" id="edit_optb" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Option C <span class="text-danger">*</span></label>
                            <input type="text" name="option_c" id="edit_optc" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Option D <span class="text-danger">*</span></label>
                            <input type="text" name="option_d" id="edit_optd" class="form-control" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Correct Option <span class="text-danger">*</span></label>
                            <select name="correct_option" id="edit_correct" class="form-select" required>
                                <option value="A">Option A</option>
                                <option value="B">Option B</option>
                                <option value="C">Option C</option>
                                <option value="D">Option D</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Category</label>
                            <select name="category" id="edit_category" class="form-select">
                                <option value="General">General</option>
                                <option value="Legends">Legends</option>
                                <option value="World Cup">World Cup</option>
                                <option value="T20 & IPL">T20 & IPL</option>
                                <option value="Rules">Rules</option>
                                <option value="Records">Records</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Insight / Explanation</label>
                        <textarea name="explanation" id="edit_explanation" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_question" class="btn btn-success rounded-pill px-4 fw-bold">Update Question</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.btn-edit-q').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('edit_id').value = this.dataset.id;
        document.getElementById('edit_question').value = this.dataset.question;
        document.getElementById('edit_opta').value = this.dataset.opta;
        document.getElementById('edit_optb').value = this.dataset.optb;
        document.getElementById('edit_optc').value = this.dataset.optc;
        document.getElementById('edit_optd').value = this.dataset.optd;
        document.getElementById('edit_correct').value = this.dataset.correct;
        document.getElementById('edit_explanation').value = this.dataset.explanation;
        document.getElementById('edit_category').value = this.dataset.category;

        const modal = new bootstrap.Modal(document.getElementById('editQuestionModal'));
        modal.show();
    });
});
</script>

<?php include 'includes/footer.php'; ?>
