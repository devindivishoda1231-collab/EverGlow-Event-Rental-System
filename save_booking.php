<?php
include 'db_connect.php'; 

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {
    
    // දත්ත ලබාගැනීම
    $item_name = mysqli_real_escape_string($conn, $_POST['product_id']);
    $name      = mysqli_real_escape_string($conn, $_POST['name']);
    $email     = mysqli_real_escape_string($conn, $_POST['email']);
    $phone     = mysqli_real_escape_string($conn, $_POST['phone']);
    $date      = mysqli_real_escape_string($conn, $_POST['date']);
    $address   = mysqli_real_escape_string($conn, $_POST['address']);
    
    // INSERT Query එක
    $sql = "INSERT INTO bookings (item_name, name, email, phone, event_date, address, booking_date, status) 
            VALUES ('$item_name', '$name', '$email', '$phone', '$date', '$address', NOW(), 'Pending')";
    
    if (mysqli_query($conn, $sql)) {
        // සාර්ථක නම් 1 ලෙස පණිවිඩයක් යවන්න
        header('Location: gallery.php?status=success');
        exit;
    } else {
        // දෝෂයක් ඇත්නම් පෙන්වන්න
        die("Database Error: " . mysqli_error($conn));
    }
}
?>