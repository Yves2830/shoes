<?php
include "wifi1.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $first_name = mysqli_real_escape_string($conn, $_POST['first_name']);
     $second_name = mysqli_real_escape_string($conn, $_POST['second_name']);
    $loc = mysqli_real_escape_string($conn, $_POST['location']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);

    $sql = "INSERT INTO people (first_name, second_name, location, phone) VALUES ('$first_name', '$second_name', '$loc', '$phone')";
    $N=mysqli_query($conn, $sql);
    if($N){
        echo "Success"; // Simply echo success for AJAX to hear it
        header('location: attendence.php');
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>