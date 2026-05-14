<?php
include 'wifi1.php';

if(isset($_GET['deleteid'])) {
    $id = mysqli_real_escape_string($conn, $_GET['deleteid']);
    
    // First, check if the person exists
    $check_query = "SELECT * FROM people WHERE id = '$id'";
    $check_result = mysqli_query($conn, $check_query);
    
    if(mysqli_num_rows($check_result) > 0) {
        
        // Get person name for confirmation message
        $person = mysqli_fetch_assoc($check_result);
        $person_name = $person['first_name'] . ' ' . $person['second_name'];
        
        // FIRST: Delete all attendance records for this person
        $delete_attendance = "DELETE FROM attendance WHERE person_id = '$id'";
        $attendance_deleted = mysqli_query($conn, $delete_attendance);
        
        // SECOND: Now delete the person from people table
        $del = "DELETE FROM people WHERE id = '$id'";
        $delete = mysqli_query($conn, $del);
        
        if($delete){
            // Redirect back to attendance page with success message
            header("Location: attendence.php?status=deleted");
            exit();
        } else {
            // Redirect with error message
            header("Location: attendence.php?status=error&message=" . urlencode(mysqli_error($conn)));
            exit();
        }
        
    } else {
        // Person not found
        header("Location: attendence.php?status=notfound");
        exit();
    }
} else {
    // No ID provided
    header("Location: attendence.php");
    exit();
}
?>