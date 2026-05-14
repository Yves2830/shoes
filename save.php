<?php
include "wifi1.php";

$present = isset($_POST['present']) ? $_POST['present'] : [];
$notes = mysqli_real_escape_string($conn, $_POST['text']);
$submission_time = date('Y-m-d H:i:s');

// Get ALL people from database
$people = mysqli_query($conn, "SELECT id FROM people ORDER BY id ASC");

while ($p = mysqli_fetch_assoc($people)) {
    $pid = $p['id'];
    $status = in_array($pid, $present) ? 1 : 0;
    
    // Insert attendance record with submission_time
    $insert = "INSERT INTO attendance (person_id, present, notes, submission_time) 
               VALUES ('$pid', '$status', '$notes', '$submission_time')";
    mysqli_query($conn, $insert);
}

header("Location: report.php?success=1");
exit();
?>