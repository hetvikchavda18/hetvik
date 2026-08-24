<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once __DIR__ . '/../db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CricPro | Cricket Management System</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8f9fa; color: #333; }
        .navbar-custom { background: linear-gradient(135deg, #0a192f, #112240); box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .navbar-custom .navbar-brand { color: #00F260; font-weight: 800; font-size: 24px; text-transform: uppercase; letter-spacing: 1px; }
        .navbar-custom .navbar-brand span { color: white; }
        .navbar-custom .nav-link { color: #a8b2d1; font-weight: 600; margin: 0 10px; transition: 0.3s; }
        .navbar-custom .nav-link:hover, .navbar-custom .nav-link.active { color: #00F260; }
        .hero-section { background: linear-gradient(rgba(10, 25, 47, 0.8), rgba(10, 25, 47, 0.9)), url('https://images.unsplash.com/photo-1540747913346-19e32dc3e97e?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80') center/cover; padding: 100px 0; color: white; text-align: center; }
        .card-custom { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); transition: transform 0.3s; overflow: hidden; }
        .card-custom:hover { transform: translateY(-10px); }
        .btn-custom { background: #00F260; color: #0a192f; font-weight: bold; border-radius: 30px; padding: 10px 25px; }
        .btn-custom:hover { background: #00d250; color: #0a192f; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top py-3">
  <div class="container">
    <a class="navbar-brand" href="index.php">Cric<span>Pro</span></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto align-items-center">
        <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link text-warning fw-bold" href="game.php"><i class="fa-solid fa-baseball-bat-ball me-1 text-warning"></i>Play Game 🎮</a></li>
        <li class="nav-item"><a class="nav-link" href="quiz.php"><i class="fa-solid fa-gamepad text-info me-1"></i>Quiz Arena</a></li>
        <li class="nav-item"><a class="nav-link" href="register_player.php">Player Registration</a></li>
        
        <?php if(isset($_SESSION['admin_logged_in'])): ?>
            <li class="nav-item ms-3"><a class="btn btn-warning rounded-pill fw-bold text-dark" href="admin/index.php"><i class="fa-solid fa-gauge me-1"></i>Admin Panel</a></li>
            <li class="nav-item ms-2"><a class="btn btn-danger rounded-pill fw-bold" href="logout.php"><i class="fa-solid fa-right-from-bracket me-1"></i>Logout</a></li>
        <?php elseif(isset($_SESSION['user_logged_in'])): ?>
            <li class="nav-item dropdown ms-3">
                <a class="nav-link dropdown-toggle text-success fw-bold" href="#" role="button" data-bs-toggle="dropdown">
                    <i class="fa-solid fa-user-circle me-1"></i> <?php echo htmlspecialchars($_SESSION['name'] ?? $_SESSION['user_username'] ?? 'User'); ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                    <li><a class="dropdown-item fw-semibold" href="profile.php"><i class="fa-solid fa-id-card me-2 text-primary"></i>My Profile</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger fw-bold" href="logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
                </ul>
            </li>
        <?php else: ?>
            <li class="nav-item ms-3"><a class="btn btn-outline-light rounded-pill px-3 fw-semibold" href="login.php"><i class="fa-solid fa-right-to-bracket me-1"></i>Login</a></li>
            <li class="nav-item ms-2"><a class="btn btn-success rounded-pill px-3 fw-bold text-dark" style="background:#00F260; border:none;" href="register.php">Sign Up</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
