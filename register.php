<?php
// Database connection එක සම්බන්ධ කරගන්න
include 'db_connect.php';

// පෝරමය (Form) submit වී ඇත්දැයි පරීක්ෂා කරන්න
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // ෆෝම් එකෙන් ලැබෙන දත්ත ආරක්ෂිතව ලබා ගැනීම
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    // 1. Password එක Hash කිරීම (ආරක්ෂාව සඳහා)
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // 2. Database එකට දත්ත ඇතුල් කිරීමේ SQL විධානය
    $sql = "INSERT INTO users (name, email, password) VALUES ('$name', '$email', '$hashed_password')";

    // 3. Query එක ක්‍රියාත්මක කර සාර්ථක දැයි බැලීම
    if (mysqli_query($conn, $sql)) {
        // ලියාපදිංචිය සාර්ථක නම් පණිවිඩයක් පෙන්වා login පිටුවට යැවීම
        echo "<script>alert('Account created successfully!'); window.location.href='login.php';</script>";
    } else {
        // 4. දෝෂය පරීක්ෂා කිරීම (1062 යනු Duplicate entry සඳහා එන error code එකයි)
        if (mysqli_errno($conn) == 1062) {
            echo "<script>alert('This email is already registered. Please login.'); window.location.href='login.php';</script>";
        } else {
            // වෙනත් දෝෂයක් ඇත්නම් පෙන්වීම
            echo "Error: " . mysqli_error($conn);
        }
    }
} else {
    // සෘජුවම register.php ඇතුල් වුවහොත් signup.php පිටුවට යැවීම
    header("Location: signup.php");
    exit();
}
?>