<?php
session_start();

if (!isset($_SESSION['full_name'])) {
    echo 'unauthorized';
    exit();
}

$conn = new mysqli("localhost", "root", "", "asessment");
if ($conn->connect_error) {
    echo 'error';
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $videoId = $_POST['video_id'];
    $filePath = $_POST['file_path'];
    
    // Delete from database
    $stmt = $conn->prepare("DELETE FROM videos WHERE id = ?");
    $stmt->bind_param("i", $videoId);
    
    if ($stmt->execute()) {
        // Delete physical file
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        echo 'success';
    } else {
        echo 'error';
    }
    $stmt->close();
}
$conn->close();
?>