<?php
session_start();
if(!isset($_SESSION['admin_logged_in'])){
    header('Location: ../login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CricPro - Advanced Cricket ERP</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { 
            font-family: 'Inter', sans-serif; 
            background-color: #f4f7f6; 
        }
        .card-stat {
            background: white;
            border-radius: 15px;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: 0.3s;
        }
        .card-stat:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .text-gradient { background: linear-gradient(to right, #11998e, #38ef7d); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .btn-custom { background: linear-gradient(to right, #11998e, #38ef7d); color: white; border: none; font-weight: bold; }
        .btn-custom:hover { opacity: 0.9; color: white; }
    </style>
</head>
<body>
    <div class="d-flex">
        <?php include 'sidebar.php'; ?>
        <div class="main-content flex-grow-1">
            <!-- Top Header Utility Bar -->
            <div class="d-flex justify-content-end align-items-center bg-white py-2 px-4 mb-4 shadow-sm border-bottom">
                <span class="me-3 text-muted">Welcome, <strong><?php echo htmlspecialchars($_SESSION['admin_user'] ?? $_SESSION['name'] ?? 'Admin'); ?></strong></span>
                <a href="../logout.php" class="btn btn-outline-danger btn-sm fw-bold" onclick="return confirm('Logout karvu chhe?')">
                    <i class="fa-solid fa-right-from-bracket me-1"></i> Logout
                </a>
            </div>
