<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username']; // මෙතැනින් නිවැරදිව දත්ත ලබා ගන්නවා
    $password = $_POST['password'];

    // Username සහ Password පරීක්ෂාව
    if ($username === "admin" && $password === "admin123") {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username; // මෙතැන $username ලෙස නිවැරදිව තිබිය යුතුයි
        header("Location: admin_dashboard.php");
        exit();
    } else {
        // වැරදි නම් නැවත ලොගින් පිටුවට යැවීම
        echo "<script>alert('Invalid Username or Password!'); window.location.href='admin_login.php';</script>";
        exit();
    }
}
?>