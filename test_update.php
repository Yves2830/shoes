<?php
require_once 'language.php'; 
$conn = new mysqli("localhost", "root", "", "asessment");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $test_value = $_POST['test_value'];
    $result = $conn->query("UPDATE site_settings SET setting_value = '$test_value' WHERE setting_key = 'test_key'");
    
    if ($result) {
        echo "✅ Update successful! Value: $test_value";
    } else {
        echo "❌ Update failed: " . $conn->error;
    }
    exit;
}
?>
<form method="POST">
    <input type="text" name="test_value" placeholder="Enter test value">
    <button type="submit">Test Update</button>
</form>