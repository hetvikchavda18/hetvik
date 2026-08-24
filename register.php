<?php
session_start();
include 'db.php';

// Redirect if already logged in
if(isset($_SESSION['admin_logged_in'])){
    header('Location: admin/index.php');
    exit;
}
if(isset($_SESSION['user_logged_in'])){
    header('Location: index.php');
    exit;
}

if(isset($_POST['register'])){
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if(empty($name) || empty($username) || empty($password) || empty($confirm_password)){
        $error = "All fields are required!";
    } elseif($password !== $confirm_password){
        $error = "Passwords do not match!";
    } else {
        // Check if username already exists
        $check_user = mysqli_query($conn, "SELECT id FROM users WHERE username='$username'");
        if(mysqli_num_rows($check_user) > 0){
            $error = "Username is already taken!";
        } else {
            // Hash password using md5 to match current database encryption schema
            $hashed_password = md5($password);
            
            // Insert user into database (role will default to 'user')
            $query = "INSERT INTO users (name, username, password, role) VALUES ('$name', '$username', '$hashed_password', 'user')";
            if(mysqli_query($conn, $query)){
                header('Location: login.php?registered=1');
                exit;
            } else {
                $error = "Something went wrong. Please try again! " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | CricPro</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #0a192f; color: white; display:flex; align-items:center; min-height:100vh; padding: 40px 0; }
        .register-card { background: rgba(255,255,255,0.05); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.1); border-radius: 20px; box-shadow: 0 15px 35px rgba(0,0,0,0.5); }
        .form-control { background: rgba(255,255,255,0.1); border:none; color:white; padding: 12px 15px; }
        .form-control:focus { background: rgba(255,255,255,0.2); color:white; box-shadow: none; border: 1px solid #00F260; }
        .btn-custom { background: #00F260; color: #0a192f; font-weight: bold; transition: all 0.2s; }
        .btn-custom:hover { background: #00d250; color: #0a192f; transform: translateY(-2px); }
        a { color: #00F260; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card register-card p-5 text-center">
                <h2 class="fw-bold mb-0 text-uppercase tracking-wide" style="color: #00F260;">Cric<span class="text-white">Pro</span></h2>
                <p class="text-white-50 mb-4">Create Your User Account</p>
                
                <?php if(isset($error)) echo "<div class='alert alert-danger text-dark fw-bold'>$error</div>"; ?>
                
                <form method="POST" action="register.php">
                    <div class="mb-3 text-start">
                        <label class="fw-bold text-white-50 mb-1">Full Name</label>
                        <input type="text" name="name" class="form-control form-control-lg" placeholder="Enter full name" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                    </div>
                    <div class="mb-3 text-start">
                        <label class="fw-bold text-white-50 mb-1">Username</label>
                        <input type="text" name="username" class="form-control form-control-lg" placeholder="Choose a username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
                    </div>
                    <div class="mb-3 text-start">
                        <label class="fw-bold text-white-50 mb-1">Password</label>
                        <input type="password" name="password" class="form-control form-control-lg" placeholder="Enter password" required>
                    </div>
                    <div class="mb-4 text-start">
                        <label class="fw-bold text-white-50 mb-1">Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-control form-control-lg" placeholder="Confirm password" required>
                    </div>
                    <button type="submit" name="register" class="btn btn-custom btn-lg w-100 mb-3">Sign Up</button>
                </form>
                
                <div class="small mt-3">
                    Already have an account? <a href="login.php">Sign In</a>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
