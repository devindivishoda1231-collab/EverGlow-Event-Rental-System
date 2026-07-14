<?php
include 'db_connect.php';

// Pending ඇණවුම් ගණන පමණක් ලබා ගන්න
$q = mysqli_query($conn, "SELECT COUNT(*) as total FROM bookings WHERE status = 'Pending'");
$row = mysqli_fetch_assoc($q);

// කිසිදු අමතර වචනයක් හෝ HTML ටැගක් නැතිව අංකය පමණක් echo කරන්න
echo $row['total'];
?>