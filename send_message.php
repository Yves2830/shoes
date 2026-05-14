<?php
session_start();
$conn = new mysqli("localhost", "root", "", "asessment");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (isset($_POST['message']) && isset($_SESSION['full_name'])) {
    // 1. Clean the message to prevent SQL injection
    $msg = $conn->real_escape_string($_POST['message']);
    $name = $conn->real_escape_string($_SESSION['full_name']);
    
    // 2. Insert the message with the current timestamp
    // Make sure your table has a column named 'created_at' (Type: TIMESTAMP or DATETIME)
    $sql = "INSERT INTO messages (user_name, message, created_at) VALUES ('$name', '$msg', NOW())";
    
    if (!$conn->query($sql)) {
        // Optional: Log error if the query fails
        error_log("Chat Insert Error: " . $conn->error);
    }
}
?>