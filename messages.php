<?php
session_start();
include 'db_connect.php';
include 'dark_mode_helper.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// ============================================================
// CHECK IF TESTIMONIALS TABLE EXISTS
// ============================================================
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'testimonials'");
$table_exists = mysqli_num_rows($table_check) > 0;

if (!$table_exists) {
    $create_testimonials = "CREATE TABLE IF NOT EXISTS testimonials (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL,
        comment TEXT NOT NULL,
        rating INT(1) DEFAULT 5,
        status ENUM('pending','approved','rejected') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    mysqli_query($conn, $create_testimonials);
}

// ============================================================
// GET ALL TESTIMONIALS AS MESSAGES
// ============================================================
$total_messages = 0;
$total_pending = 0;
$total_approved = 0;
$total_rejected = 0;

if ($table_exists) {
    $q_messages = mysqli_query($conn, "SELECT * FROM testimonials ORDER BY created_at DESC");
    $total_messages = $q_messages ? mysqli_num_rows($q_messages) : 0;

    $q_pending = mysqli_query($conn, "SELECT COUNT(*) as total FROM testimonials WHERE status = 'pending'");
    $total_pending = $q_pending ? mysqli_fetch_assoc($q_pending)['total'] : 0;

    $q_approved = mysqli_query($conn, "SELECT COUNT(*) as total FROM testimonials WHERE status = 'approved'");
    $total_approved = $q_approved ? mysqli_fetch_assoc($q_approved)['total'] : 0;

    $q_rejected = mysqli_query($conn, "SELECT COUNT(*) as total FROM testimonials WHERE status = 'rejected'");
    $total_rejected = $q_rejected ? mysqli_fetch_assoc($q_rejected)['total'] : 0;
}

// --- Pending count for badge (bookings) ---
$q_booking_pending = mysqli_query($conn, "SELECT COUNT(*) as total FROM bookings WHERE status = 'Pending'");
$booking_pending = $q_booking_pending ? mysqli_fetch_assoc($q_booking_pending)['total'] : 0;

// ============================================================
// APPROVE TESTIMONIAL
// ============================================================
if (isset($_GET['approve']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    if (mysqli_query($conn, "UPDATE testimonials SET status = 'approved' WHERE id = $id")) {
        $_SESSION['flash_message'] = '✅ Testimonial approved successfully!';
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = '❌ Failed to approve testimonial';
        $_SESSION['flash_type'] = 'error';
    }
    header("Location: messages.php");
    exit();
}

// ============================================================
// REJECT TESTIMONIAL
// ============================================================
if (isset($_GET['reject']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    if (mysqli_query($conn, "UPDATE testimonials SET status = 'rejected' WHERE id = $id")) {
        $_SESSION['flash_message'] = '✅ Testimonial rejected!';
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = '❌ Failed to reject testimonial';
        $_SESSION['flash_type'] = 'error';
    }
    header("Location: messages.php");
    exit();
}

// ============================================================
// DELETE TESTIMONIAL
// ============================================================
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $get_msg = mysqli_query($conn, "SELECT name FROM testimonials WHERE id = $id");
    $msg_data = mysqli_fetch_assoc($get_msg);
    $name = $msg_data ? $msg_data['name'] : 'Unknown';
    
    if (mysqli_query($conn, "DELETE FROM testimonials WHERE id = $id")) {
        $_SESSION['flash_message'] = '✅ Testimonial from ' . htmlspecialchars($name) . ' deleted successfully!';
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = '❌ Failed to delete testimonial';
        $_SESSION['flash_type'] = 'error';
    }
    header("Location: messages.php");
    exit();
}

// ============================================================
// FILTER TESTIMONIALS
// ============================================================
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$q_messages = null;
$total_messages_filtered = 0;

if ($table_exists) {
    $filter_condition = "1=1";
    
    if ($filter == 'pending') {
        $filter_condition = "status = 'pending'";
    } elseif ($filter == 'approved') {
        $filter_condition = "status = 'approved'";
    } elseif ($filter == 'rejected') {
        $filter_condition = "status = 'rejected'";
    }
    
    $q_messages = mysqli_query($conn, "SELECT * FROM testimonials WHERE $filter_condition ORDER BY created_at DESC");
    $total_messages_filtered = $q_messages ? mysqli_num_rows($q_messages) : 0;
}

// ============================================================
// FLASH MESSAGES
// ============================================================
$flash_msg = isset($_SESSION['flash_message']) ? $_SESSION['flash_message'] : '';
$flash_type = isset($_SESSION['flash_type']) ? $_SESSION['flash_type'] : '';
unset($_SESSION['flash_message']);
unset($_SESSION['flash_type']);
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $dark_mode ? 'dark' : 'light'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages | EverGlow.lk Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        /* ============================================================
           ROOT VARIABLES
           ============================================================ */
        :root {
            --bg-primary: #f5f6fa;
            --bg-secondary: #ffffff;
            --bg-tertiary: #f0f2f5;
            --bg-hover: rgba(108, 92, 231, 0.05);
            --text-primary: #2c3e50;
            --text-secondary: #7f8c8d;
            --text-muted: #bdc3c7;
            --border-color: rgba(0,0,0,0.06);
            --shadow-color: rgba(0,0,0,0.06);
            --shadow-hover: rgba(0,0,0,0.1);
            --sidebar-bg: #1a2035;
            --sidebar-text: rgba(255,255,255,0.6);
            --sidebar-active: #6c5ce7;
            --sidebar-hover: rgba(108, 92, 231, 0.1);
            --gold: #f9ca24;
            --gold-dark: #f0932b;
            --success: #00b894;
            --warning: #f9ca24;
            --danger: #e17055;
            --purple: #6c5ce7;
            --purple-light: #a29bfe;
            --status-pending-bg: rgba(249, 202, 36, 0.15);
            --status-pending-text: #f0932b;
            --status-approved-bg: rgba(0, 184, 148, 0.12);
            --status-approved-text: #00b894;
            --status-rejected-bg: rgba(225, 112, 85, 0.12);
            --status-rejected-text: #e17055;
            --radius: 12px;
            --radius-lg: 16px;
            --transition: all 0.3s ease;
            --chatbot-blue: #2563eb;
            --chatbot-blue-light: #3b82f6;
            --chatbot-blue-dark: #1d4ed8;
            --chatbot-blue-bg: rgba(37, 99, 235, 0.08);
        }

        [data-theme="dark"] {
            --bg-primary: #0a0e1a;
            --bg-secondary: #141b2d;
            --bg-tertiary: #1a2238;
            --bg-hover: rgba(108, 92, 231, 0.15);
            --text-primary: #e8e8e8;
            --text-secondary: #a0aec0;
            --text-muted: #4a5568;
            --border-color: rgba(255,255,255,0.06);
            --shadow-color: rgba(0,0,0,0.3);
            --shadow-hover: rgba(0,0,0,0.5);
            --sidebar-bg: #0a0e1a;
            --sidebar-text: rgba(255,255,255,0.5);
            --sidebar-active: #8c7cf7;
            --sidebar-hover: rgba(108, 92, 231, 0.2);
            --gold: #f9ca24;
            --success: #00d2a0;
            --danger: #ff6b6b;
            --purple: #8c7cf7;
            --purple-light: #b8a8ff;
            --status-pending-bg: rgba(249, 202, 36, 0.15);
            --status-pending-text: #f9ca24;
            --status-approved-bg: rgba(0, 210, 160, 0.15);
            --status-approved-text: #00d2a0;
            --status-rejected-bg: rgba(255, 107, 107, 0.15);
            --status-rejected-text: #ff6b6b;
            --chatbot-blue: #3b82f6;
            --chatbot-blue-light: #60a5fa;
            --chatbot-blue-dark: #2563eb;
            --chatbot-blue-bg: rgba(59, 130, 246, 0.15);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            display: flex;
            min-height: 100vh;
            transition: background 0.3s ease, color 0.3s ease;
        }

        /* ===== SIDEBAR ===== */
        .sidebar {
            width: 260px;
            background: var(--sidebar-bg);
            color: #fff;
            padding: 0;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            overflow-y: auto;
            z-index: 100;
            transition: var(--transition);
        }

        .sidebar::-webkit-scrollbar { width: 4px; }
        .sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.15); border-radius: 4px; }

        .sidebar .brand {
            padding: 24px 24px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sidebar .brand .logo-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--gold), var(--gold-dark));
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: 700;
            color: #1a2035;
        }

        .sidebar .brand h2 {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            font-weight: 700;
            color: #fff;
        }
        .sidebar .brand h2 span { color: var(--gold); }
        .sidebar .brand small {
            display: block;
            font-size: 10px;
            color: rgba(255,255,255,0.4);
            font-weight: 400;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .sidebar .nav-section { padding: 16px 16px 6px; }
        .sidebar .nav-section .section-title {
            font-size: 10px;
            text-transform: uppercase;
            color: rgba(255,255,255,0.25);
            letter-spacing: 1.5px;
            padding: 6px 12px;
            font-weight: 600;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 11px 18px;
            color: var(--sidebar-text);
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            border-radius: 8px;
            margin: 2px 12px;
            transition: var(--transition);
        }
        .sidebar a:hover { background: var(--sidebar-hover); color: #fff; }
        .sidebar a.active {
            background: rgba(108, 92, 231, 0.15);
            color: var(--sidebar-active);
            border-left: 3px solid var(--sidebar-active);
        }
        .sidebar a i { width: 20px; text-align: center; font-size: 15px; }
        .sidebar a .badge {
            margin-left: auto;
            background: var(--gold);
            color: #1a2035;
            padding: 1px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
        }
        .sidebar a .badge.badge-danger {
            background: #ff4757;
            color: #fff;
        }
        .sidebar .logout-link {
            margin-top: 16px;
            border-top: 1px solid rgba(255,255,255,0.05);
            padding-top: 16px;
        }

        /* ===== SIDEBAR CHATBOT BUTTON ===== */
        .sidebar .chatbot-sidebar-btn {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 11px 18px;
            margin: 8px 12px 4px;
            border-radius: 8px;
            border: 1px solid rgba(37, 99, 235, 0.2);
            background: linear-gradient(135deg, rgba(37, 99, 235, 0.15), rgba(37, 99, 235, 0.05));
            color: var(--chatbot-blue-light);
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }
        .sidebar .chatbot-sidebar-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(37, 99, 235, 0.1), transparent);
            transition: left 0.5s ease;
        }
        .sidebar .chatbot-sidebar-btn:hover::before {
            left: 100%;
        }
        .sidebar .chatbot-sidebar-btn:hover {
            background: linear-gradient(135deg, rgba(37, 99, 235, 0.25), rgba(37, 99, 235, 0.1));
            border-color: var(--chatbot-blue);
            transform: translateX(4px);
        }
        .sidebar .chatbot-sidebar-btn i {
            width: 20px;
            text-align: center;
            font-size: 16px;
            color: var(--chatbot-blue);
        }
        .sidebar .chatbot-sidebar-btn .chatbot-pulse {
            position: absolute;
            right: 12px;
            width: 8px;
            height: 8px;
            background: #22c55e;
            border-radius: 50%;
            animation: pulse-dot 2s infinite;
        }
        @keyframes pulse-dot {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.5); opacity: 0.5; }
        }
        .sidebar .chatbot-sidebar-btn .badge-ai {
            margin-left: auto;
            background: var(--chatbot-blue);
            color: #fff;
            padding: 1px 10px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        /* ===== MAIN CONTENT ===== */
        .main-content {
            margin-left: 260px;
            padding: 30px 35px 50px;
            flex: 1;
            min-height: 100vh;
            background: var(--bg-primary);
            transition: background 0.3s ease;
        }

        /* ===== TOP BAR ===== */
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 16px;
        }

        .top-bar .page-title h1 {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 700;
            color: var(--text-primary);
        }
        .top-bar .page-title p {
            color: var(--text-secondary);
            font-size: 14px;
        }

        .top-bar .user-info {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .top-bar .user-info .date-badge {
            background: var(--bg-secondary);
            padding: 8px 18px;
            border-radius: 30px;
            font-size: 13px;
            color: var(--text-secondary);
            box-shadow: 0 2px 12px var(--shadow-color);
            border: 1px solid var(--border-color);
            transition: background 0.3s ease, color 0.3s ease, border-color 0.3s ease;
        }

        .top-bar .user-info .avatar {
            width: 42px;
            height: 42px;
            background: linear-gradient(135deg, var(--gold), var(--gold-dark));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #1a2035;
            font-weight: 700;
            font-size: 16px;
            box-shadow: 0 2px 12px rgba(249, 202, 36, 0.3);
        }

        .dark-mode-toggle {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 30px;
            padding: 6px 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: var(--transition);
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
            color: var(--text-secondary);
            box-shadow: 0 2px 12px var(--shadow-color);
        }
        .dark-mode-toggle:hover { border-color: var(--gold); transform: scale(1.02); }
        .dark-mode-toggle .toggle-icon { font-size: 16px; transition: var(--transition); }
        .dark-mode-toggle .toggle-label { font-weight: 500; }

        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 22px;
            color: var(--text-primary);
            cursor: pointer;
        }

        /* ===== FLASH MESSAGES ===== */
        .flash-message {
            padding: 14px 20px;
            border-radius: var(--radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            animation: slideIn 0.5s ease;
            border-left: 4px solid;
            box-shadow: 0 2px 12px var(--shadow-color);
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }
        .flash-success {
            background: rgba(0, 184, 148, 0.1);
            color: var(--success);
            border-left-color: var(--success);
        }
        .flash-error {
            background: rgba(225, 112, 85, 0.1);
            color: var(--danger);
            border-left-color: var(--danger);
        }
        .flash-message i { font-size: 20px; }
        .flash-message .flash-close {
            margin-left: auto;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 18px;
            color: inherit;
            opacity: 0.5;
            transition: var(--transition);
        }
        .flash-message .flash-close:hover { opacity: 1; }

        /* ===== STATS CARDS ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--bg-secondary);
            padding: 22px 24px;
            border-radius: var(--radius-lg);
            box-shadow: 0 2px 12px var(--shadow-color);
            border: 1px solid var(--border-color);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
        }
        .stat-card:nth-child(1)::before { background: linear-gradient(90deg, var(--purple), var(--purple-light)); }
        .stat-card:nth-child(2)::before { background: linear-gradient(90deg, var(--gold), var(--gold-dark)); }
        .stat-card:nth-child(3)::before { background: linear-gradient(90deg, var(--success), #55efc4); }
        .stat-card:nth-child(4)::before { background: linear-gradient(90deg, var(--danger), #ff6b6b); }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px var(--shadow-hover);
        }

        .stat-card .stat-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }

        .stat-card .stat-label {
            font-size: 12px;
            text-transform: uppercase;
            color: var(--text-secondary);
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .stat-card .stat-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }

        .stat-card:nth-child(1) .stat-icon { background: rgba(108, 92, 231, 0.1); color: var(--purple); }
        .stat-card:nth-child(2) .stat-icon { background: rgba(249, 202, 36, 0.1); color: var(--gold); }
        .stat-card:nth-child(3) .stat-icon { background: rgba(0, 184, 148, 0.1); color: var(--success); }
        .stat-card:nth-child(4) .stat-icon { background: rgba(225, 112, 85, 0.1); color: var(--danger); }

        .stat-card .stat-number {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 700;
            color: var(--text-primary);
        }

        /* ===== MESSAGES TABLE ===== */
        .table-wrapper {
            background: var(--bg-secondary);
            border-radius: var(--radius-lg);
            box-shadow: 0 2px 12px var(--shadow-color);
            border: 1px solid var(--border-color);
            overflow: hidden;
            transition: background 0.3s ease, border-color 0.3s ease;
        }

        .table-header {
            padding: 16px 24px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            background: var(--bg-tertiary);
        }

        .table-header h3 {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-primary);
        }
        .table-header h3 i { color: var(--gold); margin-right: 8px; }

        .table-header .filter-btns {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .table-header .filter-btns a {
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            border: 1px solid var(--border-color);
            color: var(--text-secondary);
        }
        .table-header .filter-btns a:hover {
            background: var(--bg-hover);
            border-color: var(--purple);
            color: var(--purple);
        }
        .table-header .filter-btns a.active {
            background: var(--purple);
            color: #fff;
            border-color: var(--purple);
        }

        .table-scroll {
            overflow-x: auto;
            max-height: 600px;
            overflow-y: auto;
        }

        .table-scroll::-webkit-scrollbar { width: 6px; height: 6px; }
        .table-scroll::-webkit-scrollbar-thumb { background: var(--text-muted); border-radius: 4px; }

        .messages-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }

        .messages-table thead {
            background: var(--bg-tertiary);
            position: sticky;
            top: 0;
            z-index: 5;
        }

        .messages-table th {
            padding: 12px 20px;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
            color: var(--text-secondary);
            font-weight: 700;
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--border-color);
        }
        .messages-table th i { color: var(--purple); margin-right: 6px; }

        .messages-table td {
            padding: 12px 20px;
            font-size: 13px;
            color: var(--text-primary);
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .messages-table tbody tr { 
            transition: var(--transition); 
            position: relative;
        }
        .messages-table tbody tr:hover { background: var(--bg-hover); }
        .messages-table tbody tr:last-child td { border-bottom: none; }

        .messages-table .status-badge {
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .messages-table .status-badge.pending {
            background: var(--status-pending-bg);
            color: var(--status-pending-text);
        }
        .messages-table .status-badge.approved {
            background: var(--status-approved-bg);
            color: var(--status-approved-text);
        }
        .messages-table .status-badge.rejected {
            background: var(--status-rejected-bg);
            color: var(--status-rejected-text);
        }

        /* ===== FULL COMMENT DISPLAY ===== */
        .messages-table .comment-wrapper {
            max-width: 350px;
            position: relative;
        }
        .messages-table .comment-text {
            font-size: 13px;
            line-height: 1.6;
            color: var(--text-primary);
            word-wrap: break-word;
            display: block;
            padding: 4px 0;
        }
        .messages-table .comment-text .comment-full {
            display: none;
        }
        .messages-table .comment-text .comment-preview {
            display: block;
        }
        .messages-table .comment-text.expanded .comment-full {
            display: block;
        }
        .messages-table .comment-text.expanded .comment-preview {
            display: none;
        }
        .messages-table .comment-toggle {
            background: none;
            border: none;
            color: var(--purple);
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            padding: 2px 0;
            transition: var(--transition);
            font-family: 'Poppins', sans-serif;
        }
        .messages-table .comment-toggle:hover {
            color: var(--gold-dark);
            text-decoration: underline;
        }

        .messages-table .action-buttons {
            display: flex;
            gap: 4px;
            flex-wrap: wrap;
        }

        .messages-table .action-buttons a {
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 4px;
            border: 1px solid transparent;
        }

        .messages-table .action-buttons .btn-approve {
            background: rgba(0, 184, 148, 0.1);
            color: var(--success);
            border-color: rgba(0, 184, 148, 0.15);
        }
        .messages-table .action-buttons .btn-approve:hover {
            background: var(--success);
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 184, 148, 0.3);
        }

        .messages-table .action-buttons .btn-reject {
            background: rgba(225, 112, 85, 0.1);
            color: var(--danger);
            border-color: rgba(225, 112, 85, 0.15);
        }
        .messages-table .action-buttons .btn-reject:hover {
            background: var(--danger);
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(225, 112, 85, 0.3);
        }

        .messages-table .action-buttons .btn-delete {
            background: rgba(225, 112, 85, 0.1);
            color: var(--danger);
            border-color: rgba(225, 112, 85, 0.15);
        }
        .messages-table .action-buttons .btn-delete:hover {
            background: var(--danger);
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(225, 112, 85, 0.3);
        }

        .messages-table .sender-info {
            display: flex;
            flex-direction: column;
        }
        .messages-table .sender-info .name { 
            font-weight: 600; 
            color: var(--text-primary);
            font-size: 14px;
        }
        .messages-table .sender-info .email { 
            font-size: 11px; 
            color: var(--text-secondary);
            word-break: break-all;
        }
        .messages-table .sender-info .email i {
            font-size: 10px;
            margin-right: 2px;
            color: var(--text-muted);
        }

        .star-rating {
            color: var(--gold);
            font-size: 13px;
            letter-spacing: 1px;
            display: inline-block;
        }
        .star-rating .empty-star {
            color: var(--text-muted);
            opacity: 0.3;
        }

        /* ===== EMPTY STATE ===== */
        .empty-state {
            text-align: center;
            padding: 60px 30px;
        }
        .empty-state .empty-icon { 
            font-size: 64px; 
            color: var(--text-muted); 
            margin-bottom: 16px;
            opacity: 0.5;
        }
        .empty-state h3 {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            color: var(--text-primary);
            margin-bottom: 8px;
        }
        .empty-state p { color: var(--text-secondary); font-size: 14px; }

        /* ===== DELETE MODAL ===== */
        .delete-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(4px);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .delete-modal.active { display: flex; }
        .delete-modal .modal-content {
            background: var(--bg-secondary);
            padding: 35px 30px 30px;
            border-radius: var(--radius-lg);
            max-width: 420px;
            width: 90%;
            text-align: center;
            border: 1px solid var(--border-color);
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: modalIn 0.3s ease;
        }
        @keyframes modalIn {
            from { opacity: 0; transform: scale(0.9) translateY(-20px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        .delete-modal .modal-content .modal-icon {
            font-size: 48px;
            color: var(--danger);
            margin-bottom: 12px;
        }
        .delete-modal .modal-content h3 {
            font-size: 20px;
            color: var(--text-primary);
            margin-bottom: 8px;
        }
        .delete-modal .modal-content p {
            color: var(--text-secondary);
            font-size: 14px;
            margin-bottom: 6px;
            line-height: 1.6;
        }
        .delete-modal .modal-content .warning-text {
            color: var(--danger);
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .delete-modal .modal-content .btn-group {
            display: flex;
            gap: 10px;
            justify-content: center;
        }
        .delete-modal .modal-content .btn-group a {
            padding: 10px 30px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            font-size: 13px;
        }
        .delete-modal .modal-content .btn-cancel {
            background: var(--bg-tertiary);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
        }
        .delete-modal .modal-content .btn-cancel:hover {
            background: var(--border-color);
        }
        .delete-modal .modal-content .btn-confirm {
            background: var(--danger);
            color: #fff;
        }
        .delete-modal .modal-content .btn-confirm:hover {
            opacity: 0.8;
            transform: scale(1.02);
        }

        /* ===== CHATBOT - BOTTOM TO TOP ===== */
        .chatbot-toggle {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--chatbot-blue), var(--chatbot-blue-light));
            color: #fff;
            border: none;
            font-size: 28px;
            cursor: pointer;
            box-shadow: 0 8px 30px rgba(37, 99, 235, 0.4);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1000;
            display: none;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        .chatbot-toggle::before {
            content: '';
            position: absolute;
            inset: -4px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--chatbot-blue), var(--chatbot-blue-light));
            opacity: 0.3;
            animation: pulse-ring 2s infinite;
        }
        @keyframes pulse-ring {
            0% { transform: scale(1); opacity: 0.4; }
            50% { transform: scale(1.15); opacity: 0.1; }
            100% { transform: scale(1); opacity: 0.4; }
        }
        .chatbot-toggle:hover {
            transform: scale(1.1) rotate(-10deg);
            box-shadow: 0 12px 40px rgba(37, 99, 235, 0.6);
        }
        .chatbot-toggle .chat-notif {
            position: absolute;
            top: -2px;
            right: -2px;
            width: 22px;
            height: 22px;
            background: #ff4757;
            border-radius: 50%;
            font-size: 11px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: pulse 1.5s infinite;
            border: 2px solid #fff;
        }

        .chatbot-window {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            width: 100%;
            height: 0;
            max-height: 80vh;
            background: var(--bg-secondary);
            border-radius: 20px 20px 0 0;
            box-shadow: 0 -10px 60px rgba(0,0,0,0.2);
            border-top: 2px solid var(--chatbot-blue);
            display: flex;
            flex-direction: column;
            z-index: 999;
            overflow: hidden;
            transition: height 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            backdrop-filter: blur(10px);
        }
        .chatbot-window.open { height: 80vh; }

        .chatbot-drag-handle {
            padding: 8px 0;
            display: flex;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
            position: relative;
        }
        .chatbot-drag-handle .drag-bar {
            width: 50px;
            height: 5px;
            background: var(--chatbot-blue);
            border-radius: 10px;
            transition: var(--transition);
            opacity: 0.5;
        }
        .chatbot-drag-handle .drag-bar:hover { opacity: 1; width: 70px; }

        .chatbot-header {
            padding: 10px 20px 16px;
            background: linear-gradient(135deg, var(--chatbot-blue), var(--chatbot-blue-dark));
            color: #fff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-shrink: 0;
            position: relative;
        }
        .chatbot-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
        }
        .chatbot-header .chat-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .chatbot-header .chat-title .status-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #22c55e;
            display: inline-block;
            animation: blink 1.5s infinite;
        }
        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.3; }
        }
        .chatbot-header .chat-title i { font-size: 22px; }
        .chatbot-header .chat-title span {
            font-weight: 600;
            font-size: 15px;
        }
        .chatbot-header .chat-title small {
            font-size: 10px;
            opacity: 0.8;
            display: block;
            font-weight: 300;
        }
        .chatbot-header .chat-close {
            background: rgba(255,255,255,0.1);
            border: none;
            color: #fff;
            font-size: 18px;
            cursor: pointer;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }
        .chatbot-header .chat-close:hover { 
            background: rgba(255,255,255,0.25);
            transform: rotate(90deg);
        }

        .chatbot-messages {
            flex: 1;
            overflow-y: auto;
            padding: 16px 18px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            background: var(--bg-primary);
            position: relative;
            min-height: 200px;
        }
        .chatbot-messages::-webkit-scrollbar { width: 4px; }
        .chatbot-messages::-webkit-scrollbar-track { background: transparent; }
        .chatbot-messages::-webkit-scrollbar-thumb { 
            background: var(--chatbot-blue); 
            border-radius: 4px; 
        }

        .chat-msg {
            max-width: 85%;
            padding: 12px 16px;
            border-radius: 14px;
            font-size: 13px;
            line-height: 1.7;
            word-wrap: break-word;
            animation: msgIn 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }
        @keyframes msgIn {
            from { opacity: 0; transform: translateY(15px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .chat-msg.user {
            align-self: flex-end;
            background: linear-gradient(135deg, var(--chatbot-blue), var(--chatbot-blue-dark));
            color: #fff;
            border-bottom-right-radius: 4px;
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.25);
        }
        .chat-msg.bot {
            align-self: flex-start;
            background: var(--bg-tertiary);
            color: var(--text-primary);
            border-bottom-left-radius: 4px;
            box-shadow: 0 2px 10px var(--shadow-color);
            border: 1px solid var(--border-color);
        }
        .chat-msg.bot .msg-time {
            font-size: 9px;
            color: var(--text-secondary);
            margin-top: 6px;
            display: block;
            opacity: 0.7;
        }
        .chat-msg.user .msg-time {
            font-size: 9px;
            color: rgba(255,255,255,0.7);
            margin-top: 6px;
            display: block;
            text-align: right;
        }

        .typing-indicator {
            display: flex;
            gap: 5px;
            padding: 8px 0;
            align-items: center;
        }
        .typing-indicator span {
            width: 10px;
            height: 10px;
            background: var(--chatbot-blue);
            border-radius: 50%;
            animation: typing 1.4s infinite;
        }
        .typing-indicator span:nth-child(2) { animation-delay: 0.2s; }
        .typing-indicator span:nth-child(3) { animation-delay: 0.4s; }
        @keyframes typing {
            0%, 60%, 100% { transform: translateY(0); opacity: 0.4; }
            30% { transform: translateY(-8px); opacity: 1; }
        }

        .chatbot-input {
            padding: 12px 16px;
            border-top: 1px solid var(--border-color);
            display: flex;
            gap: 10px;
            background: var(--bg-secondary);
            flex-shrink: 0;
        }
        .chatbot-input input {
            flex: 1;
            padding: 10px 16px;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
            background: var(--bg-tertiary);
            color: var(--text-primary);
            transition: all 0.3s ease;
            outline: none;
        }
        .chatbot-input input:focus {
            border-color: var(--chatbot-blue);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }
        .chatbot-input input::placeholder {
            color: var(--text-secondary);
        }
        .chatbot-input button {
            padding: 10px 20px;
            background: linear-gradient(135deg, var(--chatbot-blue), var(--chatbot-blue-dark));
            color: #fff;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 48px;
        }
        .chatbot-input button:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 20px rgba(37, 99, 235, 0.3);
        }
        .chatbot-input button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        .chatbot-quick-actions {
            display: flex;
            gap: 6px;
            padding: 8px 16px 12px;
            flex-wrap: wrap;
            background: var(--bg-secondary);
            border-top: 1px solid var(--border-color);
            flex-shrink: 0;
        }
        .chatbot-quick-actions button {
            padding: 4px 14px;
            font-size: 10px;
            font-weight: 500;
            border: 1px solid var(--chatbot-blue);
            border-radius: 20px;
            background: var(--chatbot-blue-bg);
            color: var(--chatbot-blue);
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }
        .chatbot-quick-actions button:hover {
            background: var(--chatbot-blue);
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
        }

        /* ===== RESPONSIVE ===== */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.4);
            z-index: 99;
        }
        .sidebar-overlay.active { display: block; }

        @media (max-width: 992px) {
            .sidebar { width: 220px; transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 24px 20px; }
            .menu-toggle { display: block !important; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .chatbot-window { width: 100%; right: 0; bottom: 0; }
            .chatbot-toggle { width: 54px; height: 54px; font-size: 22px; bottom: 16px; right: 16px; display: flex; }
            .sidebar .chatbot-sidebar-btn { display: none; }
        }

        @media (max-width: 768px) {
            .top-bar { flex-direction: column; align-items: flex-start; }
            .top-bar .user-info { width: 100%; justify-content: space-between; }
            .stats-grid { grid-template-columns: 1fr; }
            .table-header { flex-direction: column; align-items: flex-start; }
            .messages-table th, .messages-table td { padding: 10px 14px; font-size: 12px; }
            .messages-table .comment-wrapper { max-width: 200px; }
            .chatbot-window { max-height: 85vh; }
            .chatbot-window.open { height: 85vh; }
            .chatbot-quick-actions { gap: 4px; padding: 6px 12px 10px; }
            .chatbot-quick-actions button { font-size: 9px; padding: 3px 10px; }
            .chatbot-toggle { display: flex; }
            .sidebar .chatbot-sidebar-btn { display: none; }
        }

        @media (max-width: 480px) {
            .main-content { padding: 16px 12px; }
            .top-bar .page-title h1 { font-size: 22px; }
            .messages-table th, .messages-table td { padding: 8px 10px; font-size: 11px; }
            .messages-table .action-buttons a { font-size: 8px; padding: 3px 8px; }
            .messages-table .action-buttons a i { font-size: 10px; }
            .table-header .filter-btns a { font-size: 10px; padding: 3px 10px; }
            .messages-table .comment-wrapper { max-width: 120px; }
            .chatbot-window { max-height: 90vh; }
            .chatbot-window.open { height: 90vh; }
            .chatbot-quick-actions { display: flex; flex-wrap: wrap; gap: 3px; }
            .chatbot-quick-actions button { font-size: 8px; padding: 2px 8px; }
            .chatbot-header .chat-title small { display: none; }
            .chatbot-header { padding: 8px 14px 12px; }
            .chatbot-messages { padding: 10px 12px; }
            .chatbot-input { padding: 8px 12px; }
            .chatbot-input input { font-size: 12px; padding: 8px 12px; }
            .chatbot-input button { padding: 8px 14px; font-size: 14px; }
            .chatbot-toggle { display: flex; width: 50px; height: 50px; font-size: 20px; bottom: 16px; right: 16px; }
            .sidebar .chatbot-sidebar-btn { display: none; }
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.2); }
        }
    </style>
</head>
<body>

    <!-- ===== SIDEBAR OVERLAY ===== -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

    <!-- ===== SIDEBAR ===== -->
    <nav class="sidebar" id="sidebar">
        <div class="brand">
            <div class="logo-icon">E</div>
            <div>
                <h2>Ever<span>Glow.lk</span></h2>
                <small>Admin Panel</small>
            </div>
        </div>

        <div class="nav-section">
            <div class="section-title">Main</div>
            <a href="admin_dashboard.php"><i class="fas fa-th-large"></i> Dashboard</a>
            <a href="admin_bookings.php">
                <i class="fas fa-calendar-check"></i> Bookings
                <?php if ($booking_pending > 0): ?>
                    <span class="badge"><?php echo $booking_pending; ?></span>
                <?php endif; ?>
            </a>
            <a href="add_image.php"><i class="fas fa-images"></i> Add Design</a>
            <a href="manage_gallery.php"><i class="fas fa-folder"></i> Gallery</a>
        </div>

        <div class="nav-section">
            <div class="section-title">Management</div>
            <a href="messages.php" class="active">
                <i class="fas fa-envelope"></i> Messages
                <?php if ($total_pending > 0): ?>
                    <span class="badge badge-danger"><?php echo $total_pending; ?></span>
                <?php endif; ?>
            </a>
            <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
        </div>

        <!-- ===== CHATBOT SIDEBAR BUTTON ===== -->
        <div class="nav-section" style="margin-top: 8px;">
            <div class="section-title">AI Assistant</div>
            <div class="chatbot-sidebar-btn" onclick="toggleChatbot()">
                <i class="fas fa-robot"></i>
                <span>AI Chatbot</span>
                <span class="badge-ai">AI</span>
                <span class="chatbot-pulse"></span>
            </div>
        </div>

        <div class="nav-section logout-link">
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="main-content">

        <!-- Top Bar -->
        <div class="top-bar">
            <div class="page-title">
                <h1>Messages</h1>
                <p>Manage customer testimonials and feedback</p>
            </div>
            <div class="user-info">
                <button class="menu-toggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                
                <button class="dark-mode-toggle" onclick="toggleDarkMode()" id="darkModeToggle">
                    <span class="toggle-icon" id="darkModeIcon">
                        <i class="fas <?php echo $dark_mode ? 'fa-sun' : 'fa-moon'; ?>"></i>
                    </span>
                    <span class="toggle-label" id="darkModeLabel">
                        <?php echo $dark_mode ? 'Light' : 'Dark'; ?>
                    </span>
                </button>
                
                <span class="date-badge"><i class="far fa-calendar-alt"></i> <?php echo date('l, d M Y'); ?></span>
                <div class="avatar">A</div>
            </div>
        </div>

        <!-- Flash Messages -->
        <?php if (!empty($flash_msg)): ?>
            <div class="flash-message flash-<?php echo $flash_type; ?>" id="flashMessage">
                <i class="fas fa-<?php echo $flash_type == 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                <span><?php echo htmlspecialchars($flash_msg); ?></span>
                <button class="flash-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Total Messages</span>
                    <div class="stat-icon"><i class="fas fa-envelope"></i></div>
                </div>
                <div class="stat-number"><?php echo $total_messages; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Pending</span>
                    <div class="stat-icon"><i class="fas fa-clock"></i></div>
                </div>
                <div class="stat-number" style="color:var(--gold-dark);"><?php echo $total_pending; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Approved</span>
                    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                </div>
                <div class="stat-number"><?php echo $total_approved; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Rejected</span>
                    <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
                </div>
                <div class="stat-number"><?php echo $total_rejected; ?></div>
            </div>
        </div>

        <!-- Messages Table -->
        <div class="table-wrapper">
            <div class="table-header">
                <h3><i class="fas fa-inbox"></i> All Messages</h3>
                <div class="filter-btns">
                    <a href="messages.php" class="<?php echo $filter == 'all' ? 'active' : ''; ?>">All</a>
                    <a href="messages.php?filter=pending" class="<?php echo $filter == 'pending' ? 'active' : ''; ?>">Pending</a>
                    <a href="messages.php?filter=approved" class="<?php echo $filter == 'approved' ? 'active' : ''; ?>">Approved</a>
                    <a href="messages.php?filter=rejected" class="<?php echo $filter == 'rejected' ? 'active' : ''; ?>">Rejected</a>
                </div>
            </div>

            <?php if ($total_messages_filtered > 0 && $q_messages): ?>
            <div class="table-scroll">
                <table class="messages-table">
                    <thead>
                        <tr>
                            <th><i class="fas fa-user"></i> Sender</th>
                            <th><i class="fas fa-comment"></i> Comment</th>
                            <th><i class="fas fa-star"></i> Rating</th>
                            <th><i class="fas fa-clock"></i> Received</th>
                            <th><i class="fas fa-info-circle"></i> Status</th>
                            <th><i class="fas fa-cogs"></i> Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        mysqli_data_seek($q_messages, 0);
                        while($row = mysqli_fetch_assoc($q_messages)):
                            $status = strtolower($row['status']);
                            $rating = isset($row['rating']) ? (int)$row['rating'] : 5;
                            $stars = str_repeat('⭐', $rating);
                            $empty_stars = str_repeat('☆', 5 - $rating);
                            $email = isset($row['email']) ? $row['email'] : 'No email provided';
                            $comment = $row['comment'];
                            $comment_length = strlen($comment);
                            $short_comment = substr($comment, 0, 100);
                            $is_long = $comment_length > 100;
                        ?>
                        <tr>
                            <td>
                                <div class="sender-info">
                                    <span class="name"><?php echo htmlspecialchars($row['name']); ?></span>
                                    <span class="email"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($email); ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="comment-wrapper">
                                    <div class="comment-text <?php echo $is_long ? '' : 'expanded'; ?>" id="comment-<?php echo $row['id']; ?>">
                                        <span class="comment-preview">
                                            <?php echo htmlspecialchars($short_comment); ?>
                                            <?php if ($is_long): ?>
                                                <span style="color:var(--text-muted);font-size:12px;">...</span>
                                            <?php endif; ?>
                                        </span>
                                        <span class="comment-full">
                                            <?php echo nl2br(htmlspecialchars($comment)); ?>
                                        </span>
                                    </div>
                                    <?php if ($is_long): ?>
                                    <button class="comment-toggle" onclick="toggleComment(<?php echo $row['id']; ?>, this)">
                                        <i class="fas fa-chevron-down"></i> Show More
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="star-rating">
                                    <?php echo $stars; ?>
                                    <span class="empty-star"><?php echo $empty_stars; ?></span>
                                </span>
                                <span style="font-size:11px;color:var(--text-secondary);display:block;">(<?php echo $rating; ?> / 5)</span>
                            </td>
                            <td>
                                <span style="font-weight:500;font-size:13px;"><?php echo date('d M Y', strtotime($row['created_at'])); ?></span>
                                <span style="font-size:11px;color:var(--text-secondary);display:block;">
                                    <i class="far fa-clock"></i> <?php echo date('h:i A', strtotime($row['created_at'])); ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge <?php echo $status; ?>">
                                    <i class="fas fa-<?php 
                                        echo $status == 'pending' ? 'clock' : 
                                            ($status == 'approved' ? 'check-circle' : 'times-circle'); 
                                    ?>"></i>
                                    <?php echo ucfirst($status); ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <?php if($status == 'pending'): ?>
                                    <a href="messages.php?approve=1&id=<?php echo $row['id']; ?>" class="btn-approve">
                                        <i class="fas fa-check"></i> Approve
                                    </a>
                                    <a href="messages.php?reject=1&id=<?php echo $row['id']; ?>" class="btn-reject">
                                        <i class="fas fa-times"></i> Reject
                                    </a>
                                    <?php endif; ?>
                                    <a href="#" class="btn-delete" onclick="confirmDelete(<?php echo $row['id']; ?>, '<?php echo addslashes(htmlspecialchars($row['name'])); ?>')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon"><i class="fas fa-inbox"></i></div>
                <h3><?php echo $filter == 'pending' ? 'No Pending Messages' : 
                           ($filter == 'approved' ? 'No Approved Messages' : 
                           ($filter == 'rejected' ? 'No Rejected Messages' : 'No Messages')); ?></h3>
                <p>
                    <?php echo $filter == 'all' ? 
                        'Customer testimonials and feedback will appear here.' : 
                        'No messages in this category.'; ?>
                </p>
            </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- ============================================================
    CHATBOT - FULL WIDTH BOTTOM TO TOP
    ============================================================ -->
    
    <button class="chatbot-toggle" id="chatbotToggle" onclick="toggleChatbot()">
        <i class="fas fa-robot"></i>
        <span class="chat-notif">1</span>
    </button>

    <div class="chatbot-window" id="chatbotWindow">
        <div class="chatbot-drag-handle" id="chatbotDragHandle">
            <div class="drag-bar"></div>
        </div>
        <div class="chatbot-header">
            <div class="chat-title">
                <i class="fas fa-robot"></i>
                <span class="status-dot"></span>
                <div>
                    <span>AI Assistant</span>
                    <small>EverGlow.lk Admin</small>
                </div>
            </div>
            <button class="chat-close" onclick="toggleChatbot()">✕</button>
        </div>
        <div class="chatbot-messages" id="chatMessages">
            <div class="chat-msg bot">
                👋 Hello! I'm your AI Assistant.<br>
                <strong>Commands:</strong><br>
                • "today booking" - Today's bookings<br>
                • "monthly booking" - Monthly report<br>
                • "total booking" - Total statistics<br>
                • "top 10" - Top customers<br>
                • "help" - Command list<br>
                <span class="msg-time"><?php echo date('h:i A'); ?></span>
            </div>
        </div>
        <div class="chatbot-input">
            <input type="text" id="chatInput" placeholder="Type your message..." onkeypress="if(event.key==='Enter') sendChatMessage()">
            <button onclick="sendChatMessage()"><i class="fas fa-paper-plane"></i></button>
        </div>
        <div class="chatbot-quick-actions">
            <button onclick="quickChat('today booking')">📅 Today</button>
            <button onclick="quickChat('monthly booking')">📈 Month</button>
            <button onclick="quickChat('total booking')">📌 Total</button>
            <button onclick="quickChat('top 10')">🏆 Top 10</button>
            <button onclick="quickChat('help')">❓ Help</button>
        </div>
    </div>

    <!-- ============================================================
    DELETE CONFIRMATION MODAL
    ============================================================ -->
    <div class="delete-modal" id="deleteModal">
        <div class="modal-content">
            <div class="modal-icon"><i class="fas fa-trash-alt"></i></div>
            <h3>Delete Testimonial</h3>
            <p>Are you sure you want to delete the message from</p>
            <p><strong id="deleteName" style="color: var(--purple);"></strong>?</p>
            <p class="warning-text"><i class="fas fa-exclamation-triangle"></i> This will permanently remove this testimonial!</p>
            <div class="btn-group">
                <a href="#" class="btn-cancel" onclick="closeDeleteModal()">Cancel</a>
                <a href="#" class="btn-confirm" id="confirmDeleteBtn">Delete Permanently</a>
            </div>
        </div>
    </div>

    <script>
        // ============================================================
        // TOGGLE COMMENT - Show Full Comment
        // ============================================================
        function toggleComment(id, btn) {
            const commentDiv = document.getElementById('comment-' + id);
            commentDiv.classList.toggle('expanded');
            
            if (commentDiv.classList.contains('expanded')) {
                btn.innerHTML = '<i class="fas fa-chevron-up"></i> Show Less';
                btn.style.color = 'var(--gold-dark)';
            } else {
                btn.innerHTML = '<i class="fas fa-chevron-down"></i> Show More';
                btn.style.color = 'var(--purple)';
            }
        }

        // ============================================================
        // SIDEBAR TOGGLE
        // ============================================================
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('active');
        }

        function closeSidebar() {
            document.getElementById('sidebar').classList.remove('open');
            document.getElementById('sidebarOverlay').classList.remove('active');
        }

        // ============================================================
        // DARK MODE TOGGLE
        // ============================================================
        function toggleDarkMode() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            html.setAttribute('data-theme', newTheme);
            
            const icon = document.getElementById('darkModeIcon');
            const label = document.getElementById('darkModeLabel');
            
            if (newTheme === 'dark') {
                icon.innerHTML = '<i class="fas fa-sun"></i>';
                label.textContent = 'Light';
            } else {
                icon.innerHTML = '<i class="fas fa-moon"></i>';
                label.textContent = 'Dark';
            }
            
            fetch('messages.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'toggle_dark_mode=1'
            })
            .then(response => response.json())
            .catch(error => console.error('Error saving dark mode:', error));
        }

        // ============================================================
        // DELETE CONFIRMATION
        // ============================================================
        function confirmDelete(id, name) {
            document.getElementById('deleteName').textContent = name;
            document.getElementById('confirmDeleteBtn').href = 'messages.php?delete=1&id=' + id;
            document.getElementById('deleteModal').classList.add('active');
            return false;
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.remove('active');
        }

        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) { closeDeleteModal(); }
        });

        // ============================================================
        // AUTO HIDE FLASH MESSAGES
        // ============================================================
        setTimeout(function() {
            const flash = document.getElementById('flashMessage');
            if (flash) {
                flash.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                flash.style.opacity = '0';
                flash.style.transform = 'translateX(-20px)';
                setTimeout(function() {
                    flash.style.display = 'none';
                }, 500);
            }
        }, 5000);

        // ============================================================
        // CHATBOT LOGIC
        // ============================================================
        let startY = 0;
        let startHeight = 0;
        const dragHandle = document.getElementById('chatbotDragHandle');
        const chatbotWindow = document.getElementById('chatbotWindow');
        
        dragHandle.addEventListener('mousedown', function(e) {
            startY = e.clientY;
            startHeight = chatbotWindow.offsetHeight;
            document.addEventListener('mousemove', onDrag);
            document.addEventListener('mouseup', stopDrag);
        });
        
        dragHandle.addEventListener('touchstart', function(e) {
            startY = e.touches[0].clientY;
            startHeight = chatbotWindow.offsetHeight;
            document.addEventListener('touchmove', onTouchDrag);
            document.addEventListener('touchend', stopTouchDrag);
        });
        
        function onDrag(e) {
            const delta = startY - e.clientY;
            const newHeight = Math.min(Math.max(startHeight + delta, 200), window.innerHeight * 0.9);
            chatbotWindow.style.height = newHeight + 'px';
        }
        
        function onTouchDrag(e) {
            const delta = startY - e.touches[0].clientY;
            const newHeight = Math.min(Math.max(startHeight + delta, 200), window.innerHeight * 0.9);
            chatbotWindow.style.height = newHeight + 'px';
        }
        
        function stopDrag() {
            document.removeEventListener('mousemove', onDrag);
            document.removeEventListener('mouseup', stopDrag);
            const height = chatbotWindow.offsetHeight;
            const midHeight = window.innerHeight * 0.5;
            if (height < midHeight) {
                chatbotWindow.style.height = '40vh';
            } else {
                chatbotWindow.style.height = '80vh';
            }
        }
        
        function stopTouchDrag() {
            document.removeEventListener('touchmove', onTouchDrag);
            document.removeEventListener('touchend', stopTouchDrag);
            const height = chatbotWindow.offsetHeight;
            const midHeight = window.innerHeight * 0.5;
            if (height < midHeight) {
                chatbotWindow.style.height = '40vh';
            } else {
                chatbotWindow.style.height = '80vh';
            }
        }

        function toggleChatbot() {
            const window = document.getElementById('chatbotWindow');
            const toggle = document.getElementById('chatbotToggle');
            window.classList.toggle('open');
            if (window.classList.contains('open')) {
                window.style.height = '80vh';
                setTimeout(() => {
                    document.getElementById('chatInput').focus();
                }, 400);
                toggle.style.opacity = '0';
                toggle.style.pointerEvents = 'none';
            } else {
                window.style.height = '0';
                toggle.style.opacity = '1';
                toggle.style.pointerEvents = 'auto';
            }
        }

        function sendChatMessage() {
            const input = document.getElementById('chatInput');
            const message = input.value.trim();
            if (!message) return;

            addMessage('user', message);
            input.value = '';
            input.disabled = true;

            const typingId = addTypingIndicator();

            fetch('admin_dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'chat_message=' + encodeURIComponent(message)
            })
            .then(response => response.json())
            .then(data => {
                removeTypingIndicator(typingId);
                addMessage('bot', data.response || '🤔 Sorry, I didn\'t understand that.');
                input.disabled = false;
                input.focus();
                scrollToBottom();
            })
            .catch(error => {
                removeTypingIndicator(typingId);
                addMessage('bot', '⚠️ Connection error! Please try again.');
                input.disabled = false;
                input.focus();
            });
        }

        function addMessage(type, text) {
            const container = document.getElementById('chatMessages');
            const div = document.createElement('div');
            div.className = 'chat-msg ' + type;
            div.innerHTML = text.replace(/\n/g, '<br>') + 
                '<span class="msg-time">' + getTime() + '</span>';
            container.appendChild(div);
            scrollToBottom();
            return div;
        }

        function addTypingIndicator() {
            const container = document.getElementById('chatMessages');
            const div = document.createElement('div');
            div.className = 'chat-msg bot';
            div.id = 'typing-' + Date.now();
            div.innerHTML = '<div class="typing-indicator"><span></span><span></span><span></span></div>';
            container.appendChild(div);
            scrollToBottom();
            return div.id;
        }

        function removeTypingIndicator(id) {
            const el = document.getElementById(id);
            if (el) el.remove();
        }

        function getTime() {
            const now = new Date();
            return now.getHours().toString().padStart(2,'0') + ':' + 
                   now.getMinutes().toString().padStart(2,'0');
        }

        function scrollToBottom() {
            const container = document.getElementById('chatMessages');
            container.scrollTop = container.scrollHeight;
        }

        function quickChat(text) {
            document.getElementById('chatInput').value = text;
            sendChatMessage();
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const window = document.getElementById('chatbotWindow');
                if (window.classList.contains('open')) {
                    toggleChatbot();
                }
                closeDeleteModal();
            }
            if (e.ctrlKey && e.key === 'd') {
                e.preventDefault();
                toggleDarkMode();
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('chatInput').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') sendChatMessage();
            });
            
            setTimeout(function() {
                const window = document.getElementById('chatbotWindow');
                if (!window.classList.contains('open')) {
                    if (!sessionStorage.getItem('chatbot_opened')) {
                        toggleChatbot();
                        sessionStorage.setItem('chatbot_opened', 'true');
                    }
                }
            }, 3000);
        });

        // ============================================================
        // APPLY DARK MODE ON PAGE LOAD
        // ============================================================
        document.addEventListener('DOMContentLoaded', function() {
            const html = document.documentElement;
            const theme = html.getAttribute('data-theme');
            const icon = document.getElementById('darkModeIcon');
            const label = document.getElementById('darkModeLabel');
            
            if (theme === 'dark') {
                icon.innerHTML = '<i class="fas fa-sun"></i>';
                label.textContent = 'Light';
            } else {
                icon.innerHTML = '<i class="fas fa-moon"></i>';
                label.textContent = 'Dark';
            }
        });
    </script>

</body>
</html>