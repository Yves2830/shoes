<?php
session_start();
include "wifi1.php";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $id = mysqli_real_escape_string($conn, $_POST['id']);
    
    // Fetch existing data first to prevent blank overwrites
    $current = mysqli_query($conn, "SELECT * FROM people WHERE id='$id'");
    $row = mysqli_fetch_assoc($current);

    // Use input if filled, otherwise keep old data
    $first_name = !empty($_POST['first_name']) ? mysqli_real_escape_string($conn, $_POST['first_name']) : $row['first_name'];
    $second_name = !empty($_POST['second_name']) ? mysqli_real_escape_string($conn, $_POST['second_name']) : $row['second_name'];
    $location = !empty($_POST['location']) ? mysqli_real_escape_string($conn, $_POST['location']) : $row['location'];
    $phone = !empty($_POST['phone']) ? mysqli_real_escape_string($conn, $_POST['phone']) : $row['phone'];

    $sql = "UPDATE people SET first_name='$first_name', second_name='$second_name', location='$location', phone='$phone' WHERE id='$id'";
    
    if (mysqli_query($conn, $sql)) {
        header("Location: attendence.php?msg=success");
        exit();
    } else {
        echo "Error updating record: " . mysqli_error($conn);
    }
}
?>