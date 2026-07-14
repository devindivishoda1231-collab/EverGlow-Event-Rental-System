<?php
$conn = mysqli_connect("localhost", "root", "", "everglow_db");
$design_id = isset($_GET['design_id']) ? $_GET['design_id'] : '';

if (!empty($design_id)) {
    // එම ඇඳුමේ ID එකට අදාළ දින පමණක් ලබා ගැනීම
    $sql = "SELECT booking_date, event_date FROM bookings WHERE item_name = '$design_id'";
    $result = mysqli_query($conn, $sql);
    
    $booked_dates = [];
    while($row = mysqli_fetch_assoc($result)) {
        if (!empty($row['booking_date']) && $row['booking_date'] != '0000-00-00') {
            $booked_dates[] = date('Y-m-d', strtotime($row['booking_date']));
        }
        if (!empty($row['event_date']) && $row['event_date'] != '0000-00-00') {
            $booked_dates[] = date('Y-m-d', strtotime($row['event_date']));
        }
    }
    echo json_encode(array_unique($booked_dates)); 
} else {
    echo json_encode([]);
}
?>