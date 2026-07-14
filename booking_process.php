<?php
session_start();
include 'db_connect.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Form එකෙන් ලැබෙන සියලුම දත්ත
    $item_name    = mysqli_real_escape_string($conn, $_POST['product_id']); 
    $name         = mysqli_real_escape_string($conn, $_POST['name']);
    $email        = mysqli_real_escape_string($conn, $_POST['email']);
    $phone        = mysqli_real_escape_string($conn, $_POST['phone']);
    $event_date   = mysqli_real_escape_string($conn, $_POST['event_date']);
    $booking_date = mysqli_real_escape_string($conn, $_POST['booking_date']);
    $address      = mysqli_real_escape_string($conn, $_POST['address']);
    $notes        = mysqli_real_escape_string($conn, $_POST['notes']);

    // 1. පරීක්ෂා කිරීම: මෙම ඇඳුම එම දිනයට දැනටමත් වෙන් වී ඇත්ද?
    $check_sql = "SELECT * FROM bookings WHERE item_name = '$item_name' AND (event_date = '$event_date' OR booking_date = '$booking_date')";
    $check_result = mysqli_query($conn, $check_sql);

    // 2. දින වෙන් වී ඇත්දැයි පරීක්ෂා කිරීම
    if (mysqli_num_rows($check_result) > 0) {
        // දින වෙන් වී ඇත්නම් පණිවිඩයක් පෙන්වන්න
        echo "<h1>සමාවන්න! මෙම දිනය සඳහා මෙම ඇඳුම දැනටමත් වෙන් වී ඇත.</h1>";
        echo "<a href='javascript:history.back()'>ආපසු යන්න</a>";
    } else {
        // 3. දින වෙන් වී නැතිනම් දත්ත ඇතුළු කරන්න
        $sql = "INSERT INTO bookings (item_name, name, email, phone, event_date, booking_date, address, notes, status) 
                VALUES ('$item_name', '$name', '$email', '$phone', '$event_date', '$booking_date', '$address', '$notes', 'Pending')";

        if (mysqli_query($conn, $sql)) {
            header("Location: thank_you.php");
            exit();
        } else {
            echo "Database Error: " . mysqli_error($conn); 
        }
    }

} else {
    // POST request එකක් නොවේ නම්
    echo "Invalid request!";
}
?>