<?php
$conn = mysqli_connect("localhost", "root", "", "everglow_db");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $item_name = $_POST['item_name'];
    $booking_date = $_POST['booking_date'];
    $customer_name = $_POST['customer_name'];
    $customer_email = $_POST['customer_email'];

    // 1. Database එකට දත්ත ඇතුළත් කිරීම
    $sql = "INSERT INTO bookings (item_name, booking_date, customer_name, customer_email) 
            VALUES ('$item_name', '$booking_date', '$customer_name', '$customer_email')";
    
    if (mysqli_query($conn, $sql)) {
        // 2. මෙතනදී ඔබට කලින් කී Email notification එක යැවීමට කෝඩ් එක දාන්න පුළුවන්
        echo "<h2>ඔබේ වෙන් කරවා ගැනීම සාර්ථකයි!</h2>";
        echo "<p>ස්තූතියි $customer_name, අපගේ කණ්ඩායම ඉක්මනින්ම ඔබව සම්බන්ධ කර ගනු ඇත.</p>";
        echo "<a href='index.php'>මුල් පිටුවට යන්න</a>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>

<!-- පාරිභෝගිකයා තොරතුරු පුරවන Form එක -->
<form method="POST" action="confirm_booking.php">
    <h3>Booking තහවුරු කරන්න</h3>
    <input type="text" name="item_name" placeholder="ඇඳුම් අංකය (ID)" required><br><br>
    <input type="date" name="booking_date" required><br><br>
    <input type="text" name="customer_name" placeholder="ඔබේ නම" required><br><br>
    <input type="email" name="customer_email" placeholder="ඔබේ ඊමේල් ලිපිනය" required><br><br>
    <button type="submit">Confirm Booking</button>
</form>