<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db_connect.php';
$date = $_GET['date'];

$sql = "SELECT * FROM bookings WHERE event_date = '$date'";
$result = mysqli_query($conn, $sql);

if(mysqli_num_rows($result) > 0) {
    echo "<b>Bookings found for $date:</b><br><br>";
    while($row = mysqli_fetch_assoc($result)) {
        // Status එක අනුව පාට වෙනස් කිරීම
        $status_color = ($row['status'] == 'Approved') ? 'green' : 'red';
        
        echo "<div style='border-bottom:1px solid #ccc; margin-bottom:15px; padding-bottom:10px;'>";
        echo " <b>Name:</b> " . $row['name'] . "<br>";
        echo " <b>Email:</b> " . $row['email'] . "<br>";
        echo " <b>Phone:</b> " . $row['phone'] . "<br>";
        echo " <b>Address:</b> " . $row['address'] . "<br>";
        echo " <b>Dress/Item Name:</b> " . $row['item_name'] . "<br>";
        echo " <b>Status:</b> <span style='color:$status_color; font-weight:bold;'>" . $row['status'] . "</span><br>";
        echo "</div>";
    }
} else {
    echo "No bookings scheduled for $date.";
}
?>