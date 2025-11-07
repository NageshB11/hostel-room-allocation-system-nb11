<?php
session_start();
include 'db.php'; 

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    if ($email === 'admin@mgmcen.ac.in' && $password === 'admin123') {
        $_SESSION['admin'] = true;
        header("Location: admin_dashboard.php");
    } else {
        echo "<script>alert('Invalid admin credentials'); window.location.href='admin_login.html';</script>";
    }
}
?>
