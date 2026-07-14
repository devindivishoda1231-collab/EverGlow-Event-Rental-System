<?php
session_start();
include 'db_connect.php'; // ඔබේ database file එකේ නම (db_connect.php)

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    // දත්ත ගබඩාවෙන් පරිශීලකයා සෙවීම
    $sql = "SELECT * FROM users WHERE email = '$email'";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) == 1) {
        $row = mysqli_fetch_assoc($result);
        
        // මුරපදය නිවැරදිදැයි පරීක්ෂා කිරීම (Hash කර ඇති නිසා password_verify පාවිච්චි කරයි)
        if (password_verify($password, $row['password'])) {
            session_start();
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_name'] = $row['name'];
            $_SESSION['user_email'] = $row['email'];
           
            header("Location: index.php"); // සාර්ථක නම් index එකට යවන්න
            exit();
        } else {
            echo "Invalid Password!";
        }
    } else {
        echo "No user found with this email!";
    }
}
?>