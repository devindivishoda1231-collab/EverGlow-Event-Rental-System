<?php
session_start();
include 'db_connect.php';

// ලොගින් එක පරීක්ෂා කිරීම
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// Pending දත්ත ලබා ගැනීම
$query = "SELECT * FROM bookings WHERE status = 'Pending' ORDER BY booking_date DESC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New Bookings | EverGlow</title>
    <style>
        .main-content { padding: 20px; }
        .table { width: 100%; border-collapse: collapse; margin-top: 20px; background: #fff; }
        .table th, .table td { padding: 15px; border-bottom: 1px solid #ddd; text-align: left; }
        .btn-action { padding: 5px 10px; text-decoration: none; border-radius: 4px; }
        .btn-approve { background: #28a745; color: #fff; }
        .btn-cancel { background: #dc3545; color: #fff; }
    </style>
</head>
<body>

    <div class="main-content">
        <h2>New Pending Bookings</h2>
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Item</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if (mysqli_num_rows($result) > 0) {
                    while($row = mysqli_fetch_assoc($result)) {
                        echo "<tr>
                                <td>{$row['name']}</td>
                                <td>{$row['item_name']}</td>
                                <td>{$row['event_date']}</td>
                                <td>
                                    <a href='update_status.php?id={$row['id']}&status=Approved' class='btn-action btn-approve'>Approve</a>
                                    <a href='update_status.php?id={$row['id']}&status=Cancelled' class='btn-action btn-cancel'>Cancel</a>
                                </td>
                              </tr>";
                    }
                } else {
                    echo "<tr><td colspan='4'>No pending bookings!</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>

</body>
</html>