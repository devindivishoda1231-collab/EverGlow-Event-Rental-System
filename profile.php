<?php
session_start();
include 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$message = '';
$message_type = '';

// ============================================================
// GET USER DATA
// ============================================================
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
if (!$user_query || mysqli_num_rows($user_query) == 0) {
    header("Location: logout.php");
    exit();
}
$user = mysqli_fetch_assoc($user_query);

// ============================================================
// CHECK BOOKINGS TABLE COLUMNS - AUTO DETECT
// ============================================================
$columns_query = mysqli_query($conn, "SHOW COLUMNS FROM bookings");
$bookings_columns = [];
while ($col = mysqli_fetch_assoc($columns_query)) {
    $bookings_columns[] = $col['Field'];
}

// Detect which columns exist
$has_user_id = in_array('user_id', $bookings_columns);
$has_created_at = in_array('created_at', $bookings_columns);
$has_product_id = in_array('product_id', $bookings_columns);
$has_design_id = in_array('design_id', $bookings_columns);
$has_item_id = in_array('item_id', $bookings_columns);

// Determine the design ID column name
$design_id_column = 'product_id';
if ($has_design_id) {
    $design_id_column = 'design_id';
} elseif ($has_item_id) {
    $design_id_column = 'item_id';
} elseif (!$has_product_id) {
    mysqli_query($conn, "ALTER TABLE bookings ADD COLUMN product_id INT(11) DEFAULT NULL");
    $has_product_id = true;
    $design_id_column = 'product_id';
}

// Determine the date column name
$date_column = 'created_at';
if (!$has_created_at) {
    if (in_array('booking_date', $bookings_columns)) {
        $date_column = 'booking_date';
    } elseif (in_array('booked_at', $bookings_columns)) {
        $date_column = 'booked_at';
    } elseif (in_array('date', $bookings_columns)) {
        $date_column = 'date';
    } else {
        mysqli_query($conn, "ALTER TABLE bookings ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
        $date_column = 'created_at';
    }
}

// Add user_id if not exists
if (!$has_user_id) {
    mysqli_query($conn, "ALTER TABLE bookings ADD COLUMN user_id INT(11) DEFAULT NULL");
    mysqli_query($conn, "ALTER TABLE bookings ADD INDEX idx_user_id (user_id)");
    $email = mysqli_real_escape_string($conn, $user['email']);
    mysqli_query($conn, "UPDATE bookings SET user_id = $user_id WHERE email = '$email' AND user_id IS NULL");
}

// ============================================================
// CHECK AND ADD MISSING COLUMNS IN users TABLE
// ============================================================
$check_phone = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'phone'");
if (mysqli_num_rows($check_phone) == 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL");
}

$check_address = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'address'");
if (mysqli_num_rows($check_address) == 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN address TEXT DEFAULT NULL");
}

$check_profile_pic = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'profile_picture'");
if (mysqli_num_rows($check_profile_pic) == 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN profile_picture VARCHAR(255) DEFAULT NULL");
}

// ============================================================
// UPDATE PROFILE
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = mysqli_real_escape_string($conn, trim($_POST['name'] ?? ''));
    $email = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone'] ?? ''));
    $address = mysqli_real_escape_string($conn, trim($_POST['address'] ?? ''));
    
    if (empty($name) || empty($email)) {
        $message = 'Name and Email are required.';
        $message_type = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $message_type = 'error';
    } else {
        $check_email = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email' AND id != $user_id");
        if (mysqli_num_rows($check_email) > 0) {
            $message = 'This email is already registered by another user.';
            $message_type = 'error';
        } else {
            $update_query = "UPDATE users SET 
                            name = '$name',
                            email = '$email',
                            phone = '$phone',
                            address = '$address'
                            WHERE id = $user_id";
            
            if (mysqli_query($conn, $update_query)) {
                $_SESSION['user_name'] = $name;
                $message = 'Profile updated successfully!';
                $message_type = 'success';
                $user_query = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
                $user = mysqli_fetch_assoc($user_query);
            } else {
                $message = 'Failed to update profile. Please try again.';
                $message_type = 'error';
            }
        }
    }
}

// ============================================================
// CHANGE PASSWORD
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $message = 'Please fill in all password fields.';
        $message_type = 'error';
    } elseif (strlen($new_password) < 6) {
        $message = 'New password must be at least 6 characters long.';
        $message_type = 'error';
    } elseif ($new_password !== $confirm_password) {
        $message = 'Passwords do not match.';
        $message_type = 'error';
    } else {
        if (password_verify($current_password, $user['password'])) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_query = "UPDATE users SET password = '$hashed_password' WHERE id = $user_id";
            
            if (mysqli_query($conn, $update_query)) {
                $message = 'Password changed successfully!';
                $message_type = 'success';
            } else {
                $message = 'Failed to change password. Please try again.';
                $message_type = 'error';
            }
        } else {
            $message = 'Current password is incorrect.';
            $message_type = 'error';
        }
    }
}

// ============================================================
// UPLOAD PROFILE PICTURE
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === 0) {
    $target_dir = "uploads/profiles/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $file_extension = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    if (in_array($file_extension, $allowed_extensions)) {
        if (!empty($user['profile_picture']) && file_exists($user['profile_picture'])) {
            unlink($user['profile_picture']);
        }
        
        $new_filename = 'profile_' . $user_id . '_' . time() . '.' . $file_extension;
        $target_file = $target_dir . $new_filename;
        
        if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target_file)) {
            $update_query = "UPDATE users SET profile_picture = '$target_file' WHERE id = $user_id";
            if (mysqli_query($conn, $update_query)) {
                $message = 'Profile picture updated successfully!';
                $message_type = 'success';
                $user_query = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
                $user = mysqli_fetch_assoc($user_query);
            } else {
                $message = 'Failed to update profile picture.';
                $message_type = 'error';
            }
        } else {
            $message = 'Failed to upload image. Please try again.';
            $message_type = 'error';
        }
    } else {
        $message = 'Invalid file type. Please upload JPG, PNG, GIF, or WEBP.';
        $message_type = 'error';
    }
}

// ============================================================
// GET USER STATS
// ============================================================
$booking_count = 0;
$booking_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM bookings WHERE user_id = $user_id");
if (!$booking_query || mysqli_num_rows($booking_query) == 0) {
    $email = mysqli_real_escape_string($conn, $user['email']);
    $booking_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM bookings WHERE email = '$email'");
}
if ($booking_query && mysqli_num_rows($booking_query) > 0) {
    $row = mysqli_fetch_assoc($booking_query);
    $booking_count = $row['total'] ?? 0;
}

// ============================================================
// GET RECENT BOOKINGS
// ============================================================
$recent_bookings = [];
$query = "SELECT * FROM bookings WHERE user_id = $user_id ORDER BY $date_column DESC LIMIT 5";
$recent_query = mysqli_query($conn, $query);
if (!$recent_query || mysqli_num_rows($recent_query) == 0) {
    $email = mysqli_real_escape_string($conn, $user['email']);
    $query = "SELECT * FROM bookings WHERE email = '$email' ORDER BY $date_column DESC LIMIT 5";
    $recent_query = mysqli_query($conn, $query);
}
if ($recent_query && mysqli_num_rows($recent_query) > 0) {
    while ($row = mysqli_fetch_assoc($recent_query)) {
        $recent_bookings[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | EverGlow.lk</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        /* ============================================================
           ROOT VARIABLES
           ============================================================ */
        :root {
            --primary: #1a2035;
            --primary-dark: #0f1422;
            --primary-light: #2a3050;
            --gold: #f9ca24;
            --gold-dark: #f0932b;
            --bg: #f5f6fa;
            --card-bg: #ffffff;
            --text-dark: #2c3e50;
            --text-gray: #7f8c8d;
            --text-light: #bdc3c7;
            --white: #ffffff;
            --shadow: 0 2px 12px rgba(0,0,0,0.06);
            --shadow-hover: 0 8px 30px rgba(0,0,0,0.1);
            --radius: 12px;
            --transition: all 0.3s ease;
            --success: #00b894;
            --danger: #e17055;
            --purple: #6c5ce7;
            --purple-light: #a29bfe;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg);
            color: var(--text-dark);
            min-height: 100vh;
        }

        /* ============================================================
           NAVBAR - Enhanced
           ============================================================ */
        nav {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            padding: 14px 50px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(26, 32, 53, 0.96);
            backdrop-filter: blur(20px);
            z-index: 1000;
            box-shadow: 0 2px 30px rgba(0, 0, 0, 0.2);
            border-bottom: 1px solid rgba(249, 202, 36, 0.08);
            transition: var(--transition);
        }

        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            font-weight: 700;
            color: var(--white);
            text-decoration: none;
            letter-spacing: 1px;
        }

        .logo span { color: var(--gold); }

        nav ul {
            display: flex;
            list-style: none;
            gap: 20px;
            align-items: center;
        }

        nav ul li a {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            font-size: 12px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: var(--transition);
            position: relative;
            padding-bottom: 4px;
        }

        nav ul li a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--gold);
            transition: var(--transition);
        }

        nav ul li a:hover::after,
        nav ul li a.active::after {
            width: 100%;
        }

        nav ul li a:hover,
        nav ul li a.active {
            color: var(--gold);
        }

        .btn-logout {
            display: inline-block !important;
            background: rgba(225, 112, 85, 0.12);
            color: #e17055 !important;
            padding: 6px 18px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: var(--transition);
            border: 1px solid rgba(225, 112, 85, 0.15);
        }

        .btn-logout:hover {
            background: #e17055;
            color: var(--white) !important;
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(225, 112, 85, 0.3);
        }

        .btn-logout::after { display: none !important; }

        .hamburger {
            display: none;
            flex-direction: column;
            gap: 5px;
            cursor: pointer;
            z-index: 1001;
        }

        .hamburger span {
            width: 28px;
            height: 2px;
            background: var(--white);
            border-radius: 3px;
            transition: var(--transition);
        }

        #menu-toggle { display: none; }

        /* ============================================================
           MAIN CONTENT
           ============================================================ */
        .main-content {
            padding-top: 100px;
            padding-bottom: 60px;
            max-width: 1200px;
            margin: 0 auto;
            padding-left: 20px;
            padding-right: 20px;
        }

        .page-header {
            margin-bottom: 30px;
            animation: fadeInDown 0.6s ease;
        }

        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .page-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 700;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-header h1 i { color: var(--gold); }

        .page-header p {
            color: var(--text-gray);
            font-size: 14px;
        }

        .page-header .breadcrumb {
            font-size: 12px;
            color: var(--text-gray);
            margin-top: 4px;
        }

        .page-header .breadcrumb a {
            color: var(--purple);
            text-decoration: none;
        }

        .page-header .breadcrumb a:hover {
            text-decoration: underline;
        }

        /* ============================================================
           PROFILE GRID
           ============================================================ */
        .profile-grid {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
            animation: fadeInUp 0.6s ease;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ============================================================
           PROFILE SIDEBAR - Enhanced
           ============================================================ */
        .profile-sidebar {
            background: var(--card-bg);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 30px;
            text-align: center;
            border: 1px solid rgba(0,0,0,0.04);
            height: fit-content;
            position: sticky;
            top: 100px;
            transition: var(--transition);
        }

        .profile-sidebar:hover {
            box-shadow: var(--shadow-hover);
            transform: translateY(-4px);
        }

        .profile-avatar {
            width: 130px;
            height: 130px;
            border-radius: 50%;
            margin: 0 auto 16px;
            background: linear-gradient(135deg, var(--purple), var(--purple-light));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: var(--white);
            font-weight: 700;
            overflow: hidden;
            border: 4px solid var(--gold);
            box-shadow: 0 4px 20px rgba(108, 92, 231, 0.25);
            position: relative;
            transition: var(--transition);
        }

        .profile-avatar:hover {
            transform: scale(1.02);
            box-shadow: 0 8px 30px rgba(108, 92, 231, 0.35);
        }

        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-avatar .avatar-text {
            font-family: 'Playfair Display', serif;
        }

        .profile-avatar .edit-avatar {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(0,0,0,0.6);
            color: var(--white);
            font-size: 11px;
            padding: 6px;
            opacity: 0;
            transition: var(--transition);
            cursor: pointer;
            backdrop-filter: blur(4px);
        }

        .profile-avatar:hover .edit-avatar {
            opacity: 1;
        }

        .profile-name {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            font-weight: 700;
            color: var(--text-dark);
        }

        .profile-email {
            color: var(--text-gray);
            font-size: 13px;
            margin-bottom: 4px;
        }

        .profile-joined {
            font-size: 11px;
            color: var(--text-light);
            margin-bottom: 16px;
        }

        .profile-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid rgba(0,0,0,0.06);
        }

        .profile-stats .stat-item {
            background: var(--bg);
            padding: 12px;
            border-radius: 8px;
            transition: var(--transition);
        }

        .profile-stats .stat-item:hover {
            background: rgba(108, 92, 231, 0.06);
            transform: translateY(-2px);
        }

        .profile-stats .stat-item .stat-number {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            font-weight: 700;
            color: var(--purple);
        }

        .profile-stats .stat-item .stat-label {
            font-size: 10px;
            color: var(--text-gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* ============================================================
           PROFILE MAIN
           ============================================================ */
        .profile-main {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        .profile-card {
            background: var(--card-bg);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 28px 32px;
            border: 1px solid rgba(0,0,0,0.04);
            transition: var(--transition);
        }

        .profile-card:hover {
            box-shadow: var(--shadow-hover);
        }

        .profile-card .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
            padding-bottom: 14px;
            border-bottom: 1px solid rgba(0,0,0,0.06);
        }

        .profile-card .card-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            font-weight: 700;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .profile-card .card-header h2 i {
            color: var(--gold);
        }

        .profile-card .card-header .badge {
            background: linear-gradient(135deg, var(--purple), var(--purple-light));
            color: var(--white);
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.3px;
        }

        /* ============================================================
           FORM STYLES - Enhanced
           ============================================================ */
        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            font-size: 11px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group label .required {
            color: var(--danger);
        }

        .form-group label .optional {
            color: var(--text-light);
            font-weight: 400;
            font-size: 10px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid rgba(0,0,0,0.06);
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
            transition: var(--transition);
            background: var(--bg);
            color: var(--text-dark);
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--purple);
            box-shadow: 0 0 0 4px rgba(108, 92, 231, 0.08);
            background: var(--white);
        }

        .form-group input::placeholder,
        .form-group textarea::placeholder {
            color: var(--text-light);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 60px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        /* ============================================================
           BUTTONS - Enhanced
           ============================================================ */
        .btn-primary {
            padding: 10px 28px;
            background: linear-gradient(135deg, var(--purple), var(--purple-light));
            color: var(--white);
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-size: 13px;
            font-family: 'Poppins', sans-serif;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(108, 92, 231, 0.35);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }

        .btn-primary .spinner {
            display: none;
            animation: spin 1s linear infinite;
        }

        .btn-primary.loading .spinner {
            display: inline-block;
        }

        .btn-primary.loading .btn-text {
            display: none;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .btn-secondary {
            padding: 10px 24px;
            background: var(--bg);
            color: var(--text-dark);
            border: 2px solid rgba(0,0,0,0.06);
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-size: 13px;
            font-family: 'Poppins', sans-serif;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-secondary:hover {
            background: var(--purple);
            color: var(--white);
            border-color: var(--purple);
        }

        /* ============================================================
           RECENT BOOKINGS TABLE - Enhanced
           ============================================================ */
        .bookings-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .bookings-table thead th {
            text-align: left;
            padding: 10px 12px;
            font-size: 10px;
            text-transform: uppercase;
            color: var(--text-gray);
            font-weight: 700;
            border-bottom: 2px solid rgba(0,0,0,0.06);
            letter-spacing: 0.5px;
        }

        .bookings-table tbody td {
            padding: 10px 12px;
            border-bottom: 1px solid rgba(0,0,0,0.04);
            color: var(--text-dark);
            vertical-align: middle;
        }

        .bookings-table tbody tr {
            transition: var(--transition);
        }

        .bookings-table tbody tr:hover {
            background: rgba(108, 92, 231, 0.03);
        }

        .bookings-table tbody tr:last-child td {
            border-bottom: none;
        }

        .bookings-table .status-badge {
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .bookings-table .status-badge.pending {
            background: #fff3cd;
            color: #856404;
        }

        .bookings-table .status-badge.confirmed {
            background: #d1ecf1;
            color: #0c5460;
        }

        .bookings-table .status-badge.completed {
            background: #d4edda;
            color: #155724;
        }

        .bookings-table .status-badge.cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .bookings-table .design-link {
            color: var(--purple);
            text-decoration: none;
            font-weight: 600;
        }

        .bookings-table .design-link:hover {
            text-decoration: underline;
        }

        .no-bookings {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-gray);
        }

        .no-bookings i {
            font-size: 48px;
            color: var(--text-light);
            margin-bottom: 12px;
            display: block;
        }

        .no-bookings h3 {
            color: var(--text-dark);
            font-size: 18px;
            margin-bottom: 4px;
        }

        /* ============================================================
           ALERT MESSAGES - Enhanced
           ============================================================ */
        .alert {
            padding: 14px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 13px;
            animation: slideDown 0.4s ease;
            border: 1px solid transparent;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-15px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-color: #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-color: #f5c6cb;
        }

        .alert .alert-icon {
            font-size: 18px;
            flex-shrink: 0;
        }

        .alert .alert-close {
            margin-left: auto;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 18px;
            color: inherit;
            opacity: 0.5;
            transition: var(--transition);
            padding: 4px;
        }

        .alert .alert-close:hover {
            opacity: 1;
        }

        /* ============================================================
           PROFILE PICTURE UPLOAD
           ============================================================ */
        .upload-area {
            margin-top: 12px;
            padding: 20px;
            border: 2px dashed rgba(0,0,0,0.08);
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            background: var(--bg);
        }

        .upload-area:hover {
            border-color: var(--purple);
            background: rgba(108, 92, 231, 0.04);
        }

        .upload-area input[type="file"] {
            display: none;
        }

        .upload-area .upload-text {
            color: var(--text-gray);
            font-size: 13px;
        }

        .upload-area .upload-text i {
            font-size: 32px;
            color: var(--text-light);
            display: block;
            margin-bottom: 8px;
        }

        .upload-area .upload-text .file-name {
            color: var(--purple);
            font-weight: 600;
            font-size: 12px;
            margin-top: 4px;
        }

        /* ============================================================
           PASSWORD STRENGTH INDICATOR
           ============================================================ */
        .password-strength {
            margin-top: 4px;
            height: 4px;
            border-radius: 4px;
            background: rgba(0,0,0,0.05);
            overflow: hidden;
            display: none;
        }

        .password-strength.active {
            display: block;
        }

        .password-strength .strength-bar {
            height: 100%;
            width: 0%;
            border-radius: 4px;
            transition: all 0.4s ease;
        }

        .password-strength .strength-bar.weak {
            width: 33%;
            background: #e17055;
        }

        .password-strength .strength-bar.medium {
            width: 66%;
            background: #f9ca24;
        }

        .password-strength .strength-bar.strong {
            width: 100%;
            background: #00b894;
        }

        /* ============================================================
           RESPONSIVE
           ============================================================ */
        @media (max-width: 992px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }

            .profile-sidebar {
                position: relative;
                top: 0;
            }

            nav {
                padding: 12px 20px;
            }

            .logo { font-size: 20px; }

            nav ul {
                display: none;
                position: absolute;
                top: 60px;
                left: 0;
                width: 100%;
                background: rgba(26, 32, 53, 0.98);
                flex-direction: column;
                text-align: center;
                padding: 20px 0;
                gap: 0;
                backdrop-filter: blur(10px);
            }

            #menu-toggle:checked ~ ul { display: flex; }

            nav ul li { margin: 8px 0; }
            nav ul li a { font-size: 12px; }

            .hamburger { display: flex; }

            .profile-avatar {
                width: 110px;
                height: 110px;
                font-size: 40px;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding-top: 80px;
                padding-left: 16px;
                padding-right: 16px;
            }

            .page-header h1 {
                font-size: 26px;
            }

            .page-header .breadcrumb {
                font-size: 11px;
            }

            .profile-card {
                padding: 20px;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .profile-avatar {
                width: 100px;
                height: 100px;
                font-size: 36px;
            }

            .bookings-table {
                font-size: 12px;
            }

            .bookings-table thead th,
            .bookings-table tbody td {
                padding: 8px 10px;
            }

            .profile-stats .stat-item .stat-number {
                font-size: 20px;
            }
        }

        @media (max-width: 480px) {
            .main-content {
                padding-top: 70px;
                padding-left: 12px;
                padding-right: 12px;
            }

            .page-header h1 {
                font-size: 22px;
            }

            .profile-card {
                padding: 16px;
            }

            .profile-card .card-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }

            .profile-card .card-header h2 {
                font-size: 16px;
            }

            .profile-sidebar {
                padding: 20px;
            }

            .profile-avatar {
                width: 80px;
                height: 80px;
                font-size: 28px;
            }

            .profile-name {
                font-size: 18px;
            }

            .bookings-table {
                font-size: 11px;
            }

            .bookings-table thead th,
            .bookings-table tbody td {
                padding: 6px 8px;
            }

            .btn-primary,
            .btn-secondary {
                width: 100%;
                justify-content: center;
            }

            .upload-area {
                padding: 16px;
            }
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <nav>
        <a href="index.php" class="logo">Ever<span>Glow</span></a>
        <input type="checkbox" id="menu-toggle">
        <label for="menu-toggle" class="hamburger">
            <span></span>
            <span></span>
            <span></span>
        </label>
        <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="gallery.php">Gallery</a></li>
            <li><a href="about.php">About</a></li>
            <li><a href="profile.php" class="active">Profile</a></li>
            <li><a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </nav>

    <!-- MAIN CONTENT -->
    <div class="main-content">

        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="fas fa-user-circle"></i> My Profile</h1>
            <p>Manage your personal information and view your booking history</p>
            <div class="breadcrumb">
                <a href="index.php">Home</a> / <span>Profile</span>
            </div>
        </div>

        <!-- Alert Messages -->
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <span class="alert-icon"><i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i></span>
                <span><?php echo $message; ?></span>
                <button class="alert-close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>

        <!-- Profile Grid -->
        <div class="profile-grid">

            <!-- Sidebar -->
            <div class="profile-sidebar">
                <div class="profile-avatar" onclick="document.getElementById('profilePicUpload').click()">
                    <?php if (!empty($user['profile_picture']) && file_exists($user['profile_picture'])): ?>
                        <img src="<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile Picture">
                    <?php else: ?>
                        <span class="avatar-text"><?php echo strtoupper(substr($user['name'], 0, 1)); ?></span>
                    <?php endif; ?>
                    <div class="edit-avatar"><i class="fas fa-camera"></i> Change</div>
                </div>
                <form action="" method="POST" enctype="multipart/form-data" style="display:none;">
                    <input type="file" name="profile_picture" id="profilePicUpload" accept="image/*" onchange="this.form.submit()">
                </form>
                <div class="profile-name"><?php echo htmlspecialchars($user['name']); ?></div>
                <div class="profile-email"><?php echo htmlspecialchars($user['email']); ?></div>
                <div class="profile-joined"><i class="far fa-calendar-alt"></i> Joined <?php echo date('F Y', strtotime($user['created_at'])); ?></div>

                <div class="profile-stats">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $booking_count; ?></div>
                        <div class="stat-label">Bookings</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo date('Y'); ?></div>
                        <div class="stat-label">Member Since</div>
                    </div>
                </div>
            </div>

            <!-- Main -->
            <div class="profile-main">

                <!-- Update Profile -->
                <div class="profile-card">
                    <div class="card-header">
                        <h2><i class="fas fa-user-edit"></i> Personal Information</h2>
                        <span class="badge">Edit</span>
                    </div>

                    <form action="" method="POST" id="profileForm" onsubmit="return validateProfileForm()">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Full Name <span class="required">*</span></label>
                                <input type="text" name="name" id="profileName" value="<?php echo htmlspecialchars($user['name']); ?>" placeholder="Enter your full name" required>
                            </div>
                            <div class="form-group">
                                <label>Email <span class="required">*</span></label>
                                <input type="email" name="email" id="profileEmail" value="<?php echo htmlspecialchars($user['email']); ?>" placeholder="your@email.com" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Phone Number <span class="optional">(Optional)</span></label>
                                <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="+94 XX XXX XXXX">
                            </div>
                            <div class="form-group">
                                <label>Address <span class="optional">(Optional)</span></label>
                                <input type="text" name="address" value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>" placeholder="Your address">
                            </div>
                        </div>

                        <button type="submit" name="update_profile" class="btn-primary" id="updateProfileBtn">
                            <span class="btn-text"><i class="fas fa-save"></i> Update Profile</span>
                            <span class="spinner"><i class="fas fa-spinner"></i></span>
                        </button>
                    </form>
                </div>

                <!-- Change Password -->
                <div class="profile-card">
                    <div class="card-header">
                        <h2><i class="fas fa-lock"></i> Change Password</h2>
                        <span class="badge">Security</span>
                    </div>

                    <form action="" method="POST" id="passwordForm" onsubmit="return validatePasswordForm()">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Current Password <span class="required">*</span></label>
                                <input type="password" name="current_password" id="currentPassword" placeholder="Enter current password" required>
                            </div>
                            <div class="form-group">
                                <label>New Password <span class="required">*</span></label>
                                <input type="password" name="new_password" id="newPassword" placeholder="Enter new password" required minlength="6" oninput="checkPasswordStrength(this.value)">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Confirm New Password <span class="required">*</span></label>
                            <input type="password" name="confirm_password" id="confirmPassword" placeholder="Confirm new password" required minlength="6" oninput="checkPasswordMatch()">
                        </div>
                        <div class="password-strength" id="passwordStrength">
                            <div class="strength-bar" id="strengthBar"></div>
                        </div>
                        <div style="font-size:11px;color:var(--text-gray);margin-top:-4px;margin-bottom:12px;" id="passwordHint">
                            Password must be at least 6 characters
                        </div>

                        <button type="submit" name="change_password" class="btn-primary" id="changePasswordBtn">
                            <span class="btn-text"><i class="fas fa-key"></i> Change Password</span>
                            <span class="spinner"><i class="fas fa-spinner"></i></span>
                        </button>
                    </form>
                </div>

                <!-- Recent Bookings -->
                <div class="profile-card">
                    <div class="card-header">
                        <h2><i class="fas fa-calendar-check"></i> Recent Bookings</h2>
                        <span class="badge"><?php echo $booking_count; ?> Total</span>
                    </div>

                    <?php if (!empty($recent_bookings)): ?>
                        <div style="overflow-x:auto;">
                            <table class="bookings-table">
                                <thead>
                                    <tr>
                                        <th>Design</th>
                                        <th>Event Date</th>
                                        <th>Status</th>
                                        <th>Booked On</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_bookings as $booking): 
                                        $design_title = 'N/A';
                                        $design_id = isset($booking[$design_id_column]) ? (int)$booking[$design_id_column] : 0;
                                        
                                        if ($design_id > 0) {
                                            $design_query = mysqli_query($conn, "SELECT title, id FROM designs WHERE id = $design_id");
                                            if ($design_query && mysqli_num_rows($design_query) > 0) {
                                                $design = mysqli_fetch_assoc($design_query);
                                                $design_title = $design['title'];
                                            }
                                        }
                                        
                                        $status = strtolower($booking['status'] ?? 'pending');
                                        $date_value = isset($booking['created_at']) ? $booking['created_at'] : 
                                                    (isset($booking['booking_date']) ? $booking['booking_date'] : 
                                                    (isset($booking['booked_at']) ? $booking['booked_at'] : ''));
                                    ?>
                                    <tr>
                                        <td>
                                            <?php if ($design_id > 0): ?>
                                                <a href="gallery.php?view=<?php echo $design_id; ?>" class="design-link">
                                                    <?php echo htmlspecialchars($design_title); ?>
                                                </a>
                                            <?php else: ?>
                                                <?php echo htmlspecialchars($design_title); ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($booking['event_date'] ?? 'N/A'); ?></td>
                                        <td>
                                            <span class="status-badge <?php echo $status; ?>">
                                                <?php echo htmlspecialchars($booking['status'] ?? 'Pending'); ?>
                                            </span>
                                        </td>
                                        <td><?php echo !empty($date_value) ? date('d M Y', strtotime($date_value)) : 'N/A'; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if ($booking_count > 5): ?>
                            <div style="text-align:center;margin-top:12px;">
                                <a href="my_bookings.php" class="btn-secondary" style="font-size:12px;padding:6px 16px;">
                                    <i class="fas fa-arrow-right"></i> View All Bookings
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="no-bookings">
                            <i class="fas fa-calendar-plus"></i>
                            <h3>No Bookings Yet</h3>
                            <p>You haven't made any bookings yet. Browse our gallery to find your perfect design.</p>
                            <br>
                            <a href="gallery.php" class="btn-primary">
                                <i class="fas fa-shopping-bag"></i> Browse Gallery
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>

    </div>

    <script>
        // ============================================================
        // FORM VALIDATION
        // ============================================================
        function validateProfileForm() {
            const name = document.getElementById('profileName').value.trim();
            const email = document.getElementById('profileEmail').value.trim();
            
            if (!name || !email) {
                alert('Please fill in all required fields.');
                return false;
            }
            
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                alert('Please enter a valid email address.');
                return false;
            }
            
            // Show loading state
            const btn = document.getElementById('updateProfileBtn');
            btn.classList.add('loading');
            btn.disabled = true;
            
            return true;
        }

        function validatePasswordForm() {
            const current = document.getElementById('currentPassword').value;
            const newPass = document.getElementById('newPassword').value;
            const confirm = document.getElementById('confirmPassword').value;
            
            if (!current || !newPass || !confirm) {
                alert('Please fill in all password fields.');
                return false;
            }
            
            if (newPass.length < 6) {
                alert('New password must be at least 6 characters long.');
                return false;
            }
            
            if (newPass !== confirm) {
                alert('Passwords do not match.');
                return false;
            }
            
            // Show loading state
            const btn = document.getElementById('changePasswordBtn');
            btn.classList.add('loading');
            btn.disabled = true;
            
            return true;
        }

        // ============================================================
        // PASSWORD STRENGTH
        // ============================================================
        function checkPasswordStrength(password) {
            const strengthBar = document.getElementById('strengthBar');
            const strengthContainer = document.getElementById('passwordStrength');
            const hint = document.getElementById('passwordHint');
            
            if (password.length === 0) {
                strengthContainer.classList.remove('active');
                hint.textContent = 'Password must be at least 6 characters';
                return;
            }
            
            strengthContainer.classList.add('active');
            
            let score = 0;
            if (password.length >= 6) score++;
            if (password.length >= 8) score++;
            if (/[A-Z]/.test(password)) score++;
            if (/[0-9]/.test(password)) score++;
            if (/[^A-Za-z0-9]/.test(password)) score++;
            
            if (score <= 2) {
                strengthBar.className = 'strength-bar weak';
                hint.textContent = '🔴 Weak - Add more characters, numbers, and symbols';
                hint.style.color = '#e17055';
            } else if (score <= 4) {
                strengthBar.className = 'strength-bar medium';
                hint.textContent = '🟡 Medium - Add uppercase letters and symbols';
                hint.style.color = '#f9ca24';
            } else {
                strengthBar.className = 'strength-bar strong';
                hint.textContent = '🟢 Strong - Excellent password!';
                hint.style.color = '#00b894';
            }
        }

        function checkPasswordMatch() {
            const password = document.getElementById('newPassword').value;
            const confirm = document.getElementById('confirmPassword').value;
            const hint = document.getElementById('passwordHint');
            
            if (confirm.length > 0) {
                if (password === confirm) {
                    hint.textContent = '✅ Passwords match!';
                    hint.style.color = '#00b894';
                } else {
                    hint.textContent = '❌ Passwords do not match';
                    hint.style.color = '#e17055';
                }
            }
        }

        // ============================================================
        // AUTO CLOSE ALERTS
        // ============================================================
        setTimeout(function() {
            document.querySelectorAll('.alert').forEach(function(alert) {
                alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(function() {
                    alert.remove();
                }, 500);
            });
        }, 5000);

        // ============================================================
        // PROFILE AVATAR CLICK UPLOAD
        // ============================================================
        document.querySelector('.profile-avatar')?.addEventListener('click', function() {
            document.getElementById('profilePicUpload')?.click();
        });
    </script>

</body>
</html>