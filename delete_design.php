<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

$design_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($design_id <= 0) {
    header("Location: manage_gallery.php?error=Invalid design ID");
    exit();
}

// Get image path
$query = "SELECT image_path FROM designs WHERE id = $design_id";
$result = mysqli_query($conn, $query);

if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    
    // Delete image file
    if (!empty($row['image_path'])) {
        $image_path = "../uploads/" . $row['image_path'];
        if (file_exists($image_path)) {
            unlink($image_path);
        }
    }
    
    // Delete from database
    $delete_query = "DELETE FROM designs WHERE id = $design_id";
    if (mysqli_query($conn, $delete_query)) {
        header("Location: manage_gallery.php?success=Design deleted successfully");
        exit();
    } else {
        header("Location: manage_gallery.php?error=Failed to delete design");
        exit();
    }
} else {
    header("Location: manage_gallery.php?error=Design not found");
    exit();
}
?>