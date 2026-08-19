<?php
$host = 'localhost';
$user = 'root';
$pass = '';

// Create connection to MySQL server
$conn = new mysqli($host, $user, $pass);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Read SQL file
$sql = file_get_contents('database.sql');

// Execute multi-query
if ($conn->multi_query($sql)) {
    echo "<h1>Database 'mpti' successfully set up!</h1>";
    echo "<p>Tables created and dummy data inserted.</p>";
    echo "<a href='login.php'>Go to Login</a>";
} else {
    echo "Error creating database: " . $conn->error;
}

$conn->close();
?>
