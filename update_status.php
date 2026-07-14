<?php
include 'db_connect.php';

if (isset($_GET['id']) && isset($_GET['status'])) {
    $id = $_GET['id'];
    $status = $_GET['status']; // 'Approved' හෝ 'Cancelled' ලෙස ලැබේ

    // Database එක update කිරීම
    $sql = "UPDATE bookings SET status = '$status' WHERE id = '$id'";
    
    if (mysqli_query($conn, $sql)) {
        // සාර්ථක නම් නැවත Admin Dashboard එකට යවන්න
        header("Location: admin_bookings.php");
    } else {
        echo "Error updating record: " . mysqli_error($conn);
    }
}
?>