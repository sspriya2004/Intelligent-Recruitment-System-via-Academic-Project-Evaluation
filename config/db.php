<?php
// Database credentials
$host = "localhost";       // Change if using remote server
$user = "root";            // Your MySQL username
$password = "1544";            // Your MySQL password
$dbname = "intelligent_recruitment"; // Database name

// Create connection
$conn = new mysqli($host, $user, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Optional: set charset to avoid encoding issues
$conn->set_charset("utf8mb4");
?>
