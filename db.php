<?php

mysqli_report(MYSQLI_REPORT_OFF);

$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
$is_local = (
    strpos($host, 'localhost') !== false || 
    $host == '127.0.0.1' || 
    strpos($host, '.test') !== false || 
    (isset($_SERVER['SERVER_ADDR']) && ($_SERVER['SERVER_ADDR'] == '127.0.0.1' || $_SERVER['SERVER_ADDR'] == '::1')) ||
    php_sapi_name() === 'cli'
);

$conn = false;

if ($is_local) {
    // Connect to host without specifying database first to avoid "Unknown database" exception
    $conn = @mysqli_connect("localhost", "root", "");
    if ($conn) {
        // Create database if it does not exist
        mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS cricket_db");
        mysqli_select_db($conn, "cricket_db");
    }
} else {
    // Live Server (InfinityFree) connection with fallback host options
    $live_hosts = [
        "sql204.infinityfree.com",
        "sql204.epizy.com",
        "sql204.byetcluster.com"
    ];
    
    foreach ($live_hosts as $h) {
        $conn = @mysqli_connect($h, "if0_42359948", "hetvik123", "if0_42359948_cricket");
        if ($conn) break;
    }

    if (!$conn) {
        foreach ($live_hosts as $h) {
            $conn = @mysqli_connect($h, "if0_42359948", "hetvik123");
            if ($conn) {
                mysqli_select_db($conn, "if0_42359948_cricket");
                break;
            }
        }
    }
}

if (!$conn) {
    $err = mysqli_connect_error();
    die("<div style='font-family:sans-serif; max-width:600px; margin:50px auto; padding:25px; border:2px solid #ff4d4f; border-radius:12px; background:#fff2f0; color:#333; text-align:center;'>
        <h2 style='color:#cf1322; margin-top:0;'>⚠️ Database Connection Error</h2>
        <p>Could not connect to the database server.</p>
        <div style='background:#fff; padding:12px; border-radius:8px; border:1px solid #ffd8d6; font-family:monospace; color:#a8071a; word-break:break-all;'>$err</div>
        <p style='font-size:13px; color:#666; margin-top:15px;'>Please verify your MySQL Host, Username, and Password in InfinityFree Control Panel.</p>
    </div>");
}

// Create users table if it does not exist
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS users (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    security_question VARCHAR(255) DEFAULT NULL,
    security_answer VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Create students table (for player registrations) if it does not exist
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS students (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    age INT(3),
    mobile VARCHAR(15),
    role VARCHAR(50),
    batting_style VARCHAR(50),
    bowling_style VARCHAR(50),
    status VARCHAR(20) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Create players table (for approved players) if it does not exist
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS players (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    age INT(3),
    role VARCHAR(50),
    batting_style VARCHAR(50),
    bowling_style VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Seed sample player registrations if table is empty
$check_st_cnt = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM students");
if ($check_st_cnt) {
    $row_st = mysqli_fetch_assoc($check_st_cnt);
    if ($row_st['cnt'] == 0) {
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
        foreach ($dummy_players as $dp) {
            $name_e = mysqli_real_escape_string($conn, $dp[0]);
            $age_e = intval($dp[1]);
            $mob_e = mysqli_real_escape_string($conn, $dp[2]);
            $role_e = mysqli_real_escape_string($conn, $dp[3]);
            $bat_e = mysqli_real_escape_string($conn, $dp[4]);
            $bowl_e = mysqli_real_escape_string($conn, $dp[5]);
            $st_e = mysqli_real_escape_string($conn, $dp[6]);
            mysqli_query($conn, "INSERT INTO students (name, age, mobile, role, batting_style, bowling_style, status) VALUES ('$name_e', $age_e, '$mob_e', '$role_e', '$bat_e', '$bowl_e', '$st_e')");
            
            if ($st_e === 'approved') {
                mysqli_query($conn, "INSERT INTO players (name, age, role, batting_style, bowling_style) VALUES ('$name_e', $age_e, '$role_e', '$bat_e', '$bowl_e')");
            }
        }
    }
}

// Add security columns to existing users table if they don't exist
$check_sec_q = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'security_question'");
if ($check_sec_q && mysqli_num_rows($check_sec_q) == 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN security_question VARCHAR(255) DEFAULT NULL");
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN security_answer VARCHAR(255) DEFAULT NULL");
}

// Drop old live match tables if they exist in database
mysqli_query($conn, "DROP TABLE IF EXISTS match_player_stats, match_predictions, matches");

// Check if default admin exists, if not seed it
$check_table_users = mysqli_query($conn, "SHOW TABLES LIKE 'users'");
if ($check_table_users && mysqli_num_rows($check_table_users) > 0) {
    $check_admin = mysqli_query($conn, "SELECT id FROM users WHERE username='admin'");
    if ($check_admin && mysqli_num_rows($check_admin) == 0) {
        mysqli_query($conn, "INSERT INTO users (name, username, password, role) VALUES ('Admin User', 'admin', md5('admin123'), 'admin')");
    }
}

// Create quiz_questions table
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS quiz_questions (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    question TEXT NOT NULL,
    option_a VARCHAR(255) NOT NULL,
    option_b VARCHAR(255) NOT NULL,
    option_c VARCHAR(255) NOT NULL,
    option_d VARCHAR(255) NOT NULL,
    correct_option CHAR(1) NOT NULL,
    explanation TEXT DEFAULT NULL,
    category VARCHAR(50) DEFAULT 'General',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Create quiz_results table
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS quiz_results (
    id INT(10) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT(6) UNSIGNED NOT NULL,
    score INT(5) NOT NULL,
    total_questions INT(5) NOT NULL,
    accuracy DECIMAL(5,2) DEFAULT 0.00,
    category VARCHAR(50) DEFAULT 'All',
    taken_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Seed initial quiz questions if table is empty
$check_qq = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM quiz_questions");
if ($check_qq) {
    $row_cnt = mysqli_fetch_assoc($check_qq);
    if ($row_cnt['cnt'] == 0) {
        $questions = [
            [
                "Who has scored the most international centuries in cricket history?",
                "Ricky Ponting", "Virat Kohli", "Sachin Tendulkar", "Jacques Kallis",
                "C",
                "Sachin Tendulkar holds the world record with 100 international centuries (51 in Tests, 49 in ODIs).",
                "Legends"
            ],
            [
                "Which country won the first ever ICC Cricket World Cup in 1975?",
                "Australia", "West Indies", "England", "India",
                "B",
                "West Indies won the inaugural World Cup in 1975, defeating Australia in the final at Lord's.",
                "World Cup"
            ],
            [
                "Who was the first batsman to hit 6 sixes in an over in T20 International cricket?",
                "Chris Gayle", "Yuvraj Singh", "Kieron Pollard", "AB de Villiers",
                "B",
                "Yuvraj Singh hit Stuart Broad for 6 consecutive sixes during the 2007 ICC World Twenty20.",
                "T20 & IPL"
            ],
            [
                "What is the maximum number of fielders allowed outside the 30-yard circle during the first 6 overs in a T20 match?",
                "2", "3", "4", "5",
                "A",
                "Only 2 fielders are permitted outside the 30-yard inner circle during the mandatory powerplay (first 6 overs).",
                "Rules"
            ],
            [
                "Which team has won the most IPL (Indian Premier League) titles?",
                "Chennai Super Kings & Mumbai Indians", "Kolkata Knight Riders", "Royal Challengers Bangalore", "Rajasthan Royals",
                "A",
                "Both Mumbai Indians and Chennai Super Kings have won 5 IPL trophies each.",
                "T20 & IPL"
            ],
            [
                "Who holds the record for the highest individual score in an ODI inning (264 runs)?",
                "Martin Guptill", "Rohit Sharma", "Virender Sehwag", "Chris Gayle",
                "B",
                "Rohit Sharma smashed 264 runs against Sri Lanka at Eden Gardens, Kolkata in 2014.",
                "Records"
            ],
            [
                "What does 'LBW' stand for in cricket rules?",
                "Leg Behind Wicket", "Leg Before Wicket", "Long Ball Wide", "Line Boundary Wicket",
                "B",
                "LBW stands for 'Leg Before Wicket', one of the standard modes of dismissal in cricket.",
                "Rules"
            ],
            [
                "Who is the highest wicket-taker in Test cricket history with 800 wickets?",
                "Shane Warne", "James Anderson", "Muttiah Muralitharan", "Anil Kumble",
                "C",
                "Muttiah Muralitharan of Sri Lanka is the all-time leading wicket-taker in Test history with 800 scalps.",
                "Legends"
            ],
            [
                "Which bowler delivered the fastest officially recorded ball in cricket (161.3 km/h)?",
                "Brett Lee", "Shoaib Akhtar", "Shaun Tait", "Mitchell Starc",
                "B",
                "Shoaib Akhtar (Rawalpindi Express) bowled 161.3 km/h (100.2 mph) against England in the 2003 World Cup.",
                "Records"
            ],
            [
                "In which year did India win its first Cricket World Cup under Kapil Dev's captaincy?",
                "1979", "1983", "1987", "2011",
                "B",
                "India defeated the two-time champions West Indies at Lord's in 1983 to lift their historic first World Cup.",
                "World Cup"
            ]
        ];

        $stmt = mysqli_prepare($conn, "INSERT INTO quiz_questions (question, option_a, option_b, option_c, option_d, correct_option, explanation, category) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            foreach ($questions as $q) {
                mysqli_stmt_bind_param($stmt, "ssssssss", $q[0], $q[1], $q[2], $q[3], $q[4], $q[5], $q[6], $q[7]);
                mysqli_stmt_execute($stmt);
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Create game_leaderboard table for 2D Cricket Game & Super Over Simulator
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS game_leaderboard (
    id INT(10) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT(6) UNSIGNED DEFAULT 0,
    player_name VARCHAR(100) NOT NULL,
    game_mode VARCHAR(50) DEFAULT 'Super Over',
    score INT(5) NOT NULL,
    sixes INT(4) DEFAULT 0,
    fours INT(4) DEFAULT 0,
    balls_faced INT(4) DEFAULT 6,
    result VARCHAR(50) DEFAULT 'Won',
    played_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Seed sample leaderboard entries if table is empty
$check_game_lb = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM game_leaderboard");
if ($check_game_lb) {
    $row_glb = mysqli_fetch_assoc($check_game_lb);
    if ($row_glb['cnt'] == 0) {
        $sample_scores = [
            ['Virat Fan #18', 'Super Over', 26, 4, 1, 6, 'Won (Target: 22)'],
            ['Dhoni Finisher', 'Super Over', 24, 3, 2, 6, 'Won (Target: 20)'],
            ['Rohit Hitman', 'Super Over', 22, 3, 1, 6, 'Won (Target: 18)'],
            ['Surya 360', 'Super Over', 20, 2, 2, 6, 'Won (Target: 18)'],
            ['Gujarat Titan', 'Super Over', 18, 2, 1, 6, 'Won (Target: 16)']
        ];
        foreach ($sample_scores as $sc) {
            $pname_e = mysqli_real_escape_string($conn, $sc[0]);
            $mode_e = mysqli_real_escape_string($conn, $sc[1]);
            $res_e = mysqli_real_escape_string($conn, $sc[6]);
            mysqli_query($conn, "INSERT INTO game_leaderboard (player_name, game_mode, score, sixes, fours, balls_faced, result) VALUES ('$pname_e', '$mode_e', {$sc[2]}, {$sc[3]}, {$sc[4]}, {$sc[5]}, '$res_e')");
        }
    }
}



