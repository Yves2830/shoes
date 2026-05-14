<?php
include 'wifi1.php';
SESSION_start();
SESSION_destroy();
header('location: home.php');
exit();
?>