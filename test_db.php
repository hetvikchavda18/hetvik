<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
mysqli_report(MYSQLI_REPORT_OFF);

echo "<h2>InfinityFree Database Diagnostic</h2>";
echo "<p>PHP Version: " . phpversion() . "</p>";

$user = "if0_42359948";
$pass = "hetvik123";
$dbname = "if0_42359948_cricket";

$hosts = [
    "sql204.infinityfree.com",
    "sql204.epizy.com",
    "sql204.byetcluster.com",
    "localhost",
    "127.0.0.1"
];

foreach ($hosts as $host) {
    echo "<h3>Testing Host: <code>$host</code></h3>";
    $conn = @mysqli_connect($host, $user, $pass);
    if ($conn) {
        echo "<p style='color:green;'><b>SUCCESS:</b> Connected to MySQL host <code>$host</code>!</p>";
        
        $res = mysqli_query($conn, "SHOW DATABASES");
        if ($res) {
            echo "<p>Available Databases:</p><ul>";
            while ($row = mysqli_fetch_array($res)) {
                echo "<li><code>" . $row[0] . "</code></li>";
            }
            echo "</ul>";
        }
        
        if (mysqli_select_db($conn, $dbname)) {
            echo "<p style='color:green;'><b>SUCCESS:</b> Selected database <code>$dbname</code>!</p>";
        } else {
            echo "<p style='color:red;'><b>FAILED:</b> Could not select database <code>$dbname</code> (Error: " . mysqli_error($conn) . ")</p>";
        }
        mysqli_close($conn);
    } else {
        echo "<p style='color:red;'><b>FAILED:</b> Could not connect to <code>$host</code> (Error: " . mysqli_connect_error() . ")</p>";
    }
}
?>
