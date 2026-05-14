<?php
session_start();
$conn = new mysqli("localhost", "root", "", "asessment");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get the last 50 messages
$result = $conn->query("SELECT * FROM messages ORDER BY created_at ASC LIMIT 50");

while ($row = $result->fetch_assoc()) {
    // Format time: e.g., 05:24 PM
    $time = date("h:i A", strtotime($row['created_at']));
    // Format date for the timestamp hover or display: e.g., Apr 20
    $fullDate = date("M d", strtotime($row['created_at']));
    
    $isMe = (isset($_SESSION['full_name']) && $_SESSION['full_name'] == $row['user_name']);
    
    // Style settings
    $bg = $isMe ? 'rgba(255, 235, 59, 0.2)' : 'rgba(255, 255, 255, 0.1)';
    $align = $isMe ? 'margin-left: 20%; border-right: 4px solid #ffeb3b;' : 'margin-right: 20%; border-left: 4px solid #0d47a1;';

    // We add the class 'message-item' so Bhome.php can count messages for notifications
    echo "
    <div class='message-item' style='padding: 10px; margin: 10px 0; border-radius: 10px; background: $bg; $align'>
        <div style='font-size: 12px; color: #ffeb3b; font-weight: bold; margin-bottom: 5px;'>
            " . htmlspecialchars($row['user_name']) . " 
            <span style='color: rgba(255,255,255,0.5); font-weight: normal; float: right; font-size: 10px;'>
                $fullDate, $time
            </span>
        </div>
        <div style='color: #fff; word-wrap: break-word;'>" . htmlspecialchars($row['message']) . "</div>
    </div>";
}
?>