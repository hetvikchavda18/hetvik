<?php
include '../db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 25 Realistic Student/Club Player Registrations
$dummy_players = [
    ['Smit Patel', 22, '9825123401', 'Batsman', 'Right Hand Bat', 'Right Arm Medium', 'pending'],
    ['Parth Shah', 24, '9879014523', 'All-Rounder', 'Right Hand Bat', 'Right Arm Fast', 'pending'],
    ['Harshil Joshi', 21, '9904231876', 'Bowler', 'Right Hand Bat', 'Right Arm Spin / Off-Break', 'pending'],
    ['Devang Mehta', 23, '9714563290', 'Wicketkeeper Batsman', 'Left Hand Bat', 'None', 'pending'],
    ['Yash Vora', 25, '9624789123', 'Batsman', 'Right Hand Bat', 'Right Arm Medium', 'pending'],
    ['Jayraj Jadeja', 26, '9824316789', 'Bowler', 'Left Hand Bat', 'Left Arm Fast', 'approved'],
    ['Meet Trivedi', 20, '9408512398', 'All-Rounder', 'Right Hand Bat', 'Right Arm Fast', 'pending'],
    ['Bhargav Parmar', 24, '9725890123', 'Bowler', 'Right Hand Bat', 'Right Arm Fast', 'approved'],
    ['Dhairya Shukla', 22, '9978123456', 'Batsman', 'Left Hand Bat', 'None', 'pending'],
    ['Rohan Desai', 23, '9898234567', 'All-Rounder', 'Right Hand Bat', 'Right Arm Spin / Off-Break', 'pending'],
    ['Vivek Solanki', 25, '9558123490', 'Wicketkeeper Batsman', 'Right Hand Bat', 'None', 'approved'],
    ['Kunal Chauhan', 27, '9876123489', 'Bowler', 'Right Hand Bat', 'Right Arm Medium', 'pending'],
    ['Manan Bhatt', 21, '9909234501', 'Batsman', 'Right Hand Bat', 'Right Arm Medium', 'pending'],
    ['Karan Rathod', 24, '9825987123', 'All-Rounder', 'Left Hand Bat', 'Left Arm Fast', 'pending'],
    ['Jaimin Prajapati', 23, '9712098456', 'Bowler', 'Right Hand Bat', 'Right Arm Spin / Off-Break', 'pending'],
    ['Neel Raval', 22, '9638127456', 'Batsman', 'Left Hand Bat', 'None', 'pending'],
    ['Dhaval Makwana', 26, '9426123450', 'All-Rounder', 'Right Hand Bat', 'Right Arm Medium', 'approved'],
    ['Priyesh Soni', 20, '9879456123', 'Wicketkeeper Batsman', 'Right Hand Bat', 'None', 'pending'],
    ['Axat Gondaliya', 23, '9924567890', 'Bowler', 'Left Hand Bat', 'Left Arm Spin / Orthodox', 'pending'],
    ['Sahil Memon', 24, '9723456789', 'Batsman', 'Right Hand Bat', 'Right Arm Fast', 'pending'],
    ['Utsav Panchal', 25, '9898765432', 'All-Rounder', 'Right Hand Bat', 'Right Arm Spin / Off-Break', 'rejected'],
    ['Deepanshu Sharma', 22, '9512345678', 'Bowler', 'Right Hand Bat', 'Right Arm Fast', 'pending'],
    ['Rajveer Zala', 26, '9601234567', 'Batsman', 'Right Hand Bat', 'Right Arm Medium', 'pending'],
    ['Keyur Thakar', 21, '9825456781', 'Wicketkeeper Batsman', 'Left Hand Bat', 'None', 'pending'],
    ['Mihir Barot', 24, '9712456789', 'All-Rounder', 'Right Hand Bat', 'Left Arm Spin / Orthodox', 'pending']
];

// Optional: clean celebrity cricketer dummy records
$celebs = ['Rohit Sharma', 'Virat Kohli', 'Jasprit Bumrah', 'Shubman Gill', 'Ravindra Jadeja', 'Jaydev Unadkat', 'Parthiv Patel', 'Mohammad Shami', 'KL Rahul'];
foreach ($celebs as $c) {
    mysqli_query($conn, "DELETE FROM students WHERE name = '$c'");
    mysqli_query($conn, "DELETE FROM players WHERE name = '$c'");
}

$count = 0;
foreach ($dummy_players as $dp) {
    $name_e = mysqli_real_escape_string($conn, $dp[0]);
    $age_e = intval($dp[1]);
    $mob_e = mysqli_real_escape_string($conn, $dp[2]);
    $role_e = mysqli_real_escape_string($conn, $dp[3]);
    $bat_e = mysqli_real_escape_string($conn, $dp[4]);
    $bowl_e = mysqli_real_escape_string($conn, $dp[5]);
    $st_e = mysqli_real_escape_string($conn, $dp[6]);

    // Check if player name exists
    $chk = mysqli_query($conn, "SELECT id FROM students WHERE name = '$name_e'");
    if ($chk && mysqli_num_rows($chk) == 0) {
        $ins = mysqli_query($conn, "INSERT INTO students (name, age, mobile, role, batting_style, bowling_style, status) VALUES ('$name_e', $age_e, '$mob_e', '$role_e', '$bat_e', '$bowl_e', '$st_e')");
        if ($ins) {
            $count++;
            if ($st_e === 'approved') {
                mysqli_query($conn, "INSERT INTO players (name, age, role, batting_style, bowling_style) VALUES ('$name_e', $age_e, '$role_e', '$bat_e', '$bowl_e')");
            }
        }
    }
}

header("Location: approvals.php?filter=all&msg=" . urlencode("25 Realistic Player Registrations added successfully!"));
exit;
