<?php
session_start();
$conn= new mysqli("localhost", "root", "", "asessment"); 

if($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_POST['user_id'];
    $full_name = $_POST['full_name'];

    // Select 'fullname' as per your phpMyAdmin photo
    $stmt = $conn->prepare("SELECT id, first_name FROM people WHERE id = ?");
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user_data = $result->fetch_assoc()) {
        // Case-insensitive name check
        if (strtolower($user_data['first_name']) == strtolower($full_name)) {
            $_SESSION['user_id'] = $user_data['id'];
            $_SESSION['full_name'] = $user_data['first_name'];
            header("Location:delete.php");
            header("Location:Babout.php");
            header("Location:Bfirst.php");
            header("Location:report.php");
            header("Location:gallery.php");
             header("Location:Bhome.php");
            exit();
        } else {
            $error = "Name does not match this ID.";
        }
    } else {
        $error = "User ID not found.";
    }
}
?>