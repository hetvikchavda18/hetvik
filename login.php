<?php
session_start();
include 'db.php';

$success_msg = "";
if(isset($_GET['registered']) && $_GET['registered'] == 1){
    $success_msg = "Registration successful! Please sign in.";
}


// Redirect if already logged in
if(isset($_SESSION['admin_logged_in'])){
    header('Location: admin/index.php');
    exit;
}
if(isset($_SESSION['user_logged_in'])){
    header('Location: index.php');
    exit;
}

if(isset($_POST['login'])){
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = md5($_POST['password']);
    
    // Check in users table
    $res = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' AND password='$password'");
    if(mysqli_num_rows($res) > 0){
        $user = mysqli_fetch_assoc($res);
        if($user['role'] == 'admin'){
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_user'] = $user['username'];
            $_SESSION['role'] = 'admin';
            $_SESSION['name'] = $user['name'];
            header('Location: admin/index.php');
            exit;
        } else {
            $_SESSION['user_logged_in'] = true;
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_username'] = $user['username'];
            $_SESSION['role'] = 'user';
            $_SESSION['name'] = $user['name'];
            header('Location: index.php');
            exit;
        }
    } else {
        $error = "Invalid Username or Password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | CricPro</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #0a192f; color: white; display:flex; align-items:center; min-height:100vh; }
        .login-card { background: rgba(255,255,255,0.05); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.1); border-radius: 20px; box-shadow: 0 15px 35px rgba(0,0,0,0.5); }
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
        <div class="col-md-5 col-lg-4">
            <div class="card login-card p-5 text-center">
                <h2 class="fw-bold mb-0 text-uppercase tracking-wide" style="color: #00F260;">Cric<span class="text-white">Pro</span></h2>
                <p class="text-white-50 mb-4">Unified Portal Login</p>
                
                <?php if(isset($error)) echo "<div class='alert alert-danger text-dark fw-bold'>$error</div>"; ?>
                <?php if(!empty($success_msg)) echo "<div class='alert alert-success text-dark fw-bold'>$success_msg</div>"; ?>

                
                <form method="POST" action="login.php">
                    <div class="mb-3 text-start">
                        <label class="fw-bold text-white-50 mb-1">Username</label>
                        <input type="text" name="username" class="form-control form-control-lg" placeholder="Enter username" required>
                    </div>
                    <div class="mb-4 text-start">
                        <label class="fw-bold text-white-50 mb-1">Password</label>
                        <input type="password" name="password" class="form-control form-control-lg" placeholder="Enter password" required>
                    </div>
                    <button type="submit" name="login" class="btn btn-custom btn-lg w-100 mb-3">Sign In</button>
                </form>
                
                <div class="small mt-3">
                    Don't have an account? <a href="register.php">Sign Up</a>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
