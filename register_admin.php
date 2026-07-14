<?php
// Database connection එක සම්බන්ධ කරගන්න
include 'db_connection.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // ෆෝම් එකෙන් ලැබෙන දත්ත ලබා ගැනීම
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    // Password එක ආරක්ෂිතව Hash කිරීම
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Database එකට දත්ත ඇතුල් කිරීම
    $sql = "INSERT INTO users (name, email, password) VALUES ('$name', '$email', '$hashed_password')";

    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('Account created successfully!'); window.location.href='login.php';</script>";
    } else {
        // ඊමේල් එක දැනටමත් පවතී නම් දෝෂ පණිවිඩය
        echo "Error: " . mysqli_error($conn);
    }
}
?>