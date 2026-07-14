<?php
session_start();
include 'db_connect.php'; 

// Check if the admin is logged in
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}

$today = date("Y-m-d"); // Get the current date

// Fetch bookings for today
$query = "SELECT * FROM bookings WHERE event_date = '$today'";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Today's Bookings | EverGlow Admin</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f4f7f6; padding: 20px; }
        .container { max-width: 1000px; margin: auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        h2 { color: #0d261e; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #0d261e; color: #f4d03f; }
        .dress-id { color: #c5a059; font-weight: bold; text-decoration: none; }
        .back-btn { display: inline-block; margin-bottom: 20px; color: #0d261e; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

<div class="container">
    <a href="admin_dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    <h2><i class="fas fa-calendar-day" style="color: #f4d03f;"></i> Bookings for Today (<?php echo $today; ?>)</h2>

    <?php if(mysqli_num_rows($result) > 0): ?>
    <table>
        <tr>
            <th>Customer Name</th>
            <th>Phone Number</th>
            <th>Address</th>
            <th>Email</th>
            <th>Dress ID</th>
        </tr>
        <?php while($row = mysqli_fetch_assoc($result)): ?>
        <tr>
            <td><?php echo $row['customer_name']; ?></td>
            <td><?php echo $row['phone']; ?></td>
            <td><?php echo $row['address']; ?></td>
            <td><?php echo $row['email']; ?></td>
            <td><a href="view_dress.php?id=<?php echo $row['item_id']; ?>" class="dress-id">ID: <?php echo $row['item_id']; ?></a></td>
        </tr>
        <?php endwhile; ?>
    </table>
    <?php else: ?>
        <p style="margin-top: 20px; color: #888;">No bookings for today.</p>
    <?php endif; ?>
</div>

</body>
</html>