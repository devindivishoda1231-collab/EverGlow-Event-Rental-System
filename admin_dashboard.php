<?php
session_start();
include 'db_connect.php';
include 'dark_mode_helper.php';

// Error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 0);

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// --- Function to safely get data ---
function safeQuery($conn, $query, $default = 0) {
    $result = mysqli_query($conn, $query);
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return $row['total'] ?? $default;
    }
    return $default;
}

// --- Check if settings table exists ---
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'site_settings'");
$settings_exists = mysqli_num_rows($table_check) > 0;

if (!$settings_exists) {
    $create_settings = "CREATE TABLE IF NOT EXISTS site_settings (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value TEXT,
        setting_type VARCHAR(50) DEFAULT 'text',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    mysqli_query($conn, $create_settings);
    
    $default_settings = [
        ['site_name', 'EverGlow.lk', 'text'],
        ['site_tagline', 'Premium Wedding Studio', 'text'],
        ['site_email', 'info@everglow.lk', 'email'],
        ['site_phone', '+94 77 123 4567', 'text'],
        ['site_address', 'Colombo, Sri Lanka', 'textarea'],
        ['site_logo', '', 'image'],
        ['site_favicon', '', 'image'],
        ['social_facebook', 'https://facebook.com/everglow', 'url'],
        ['social_instagram', 'https://instagram.com/everglow', 'url'],
        ['social_youtube', 'https://youtube.com/everglow', 'url'],
        ['social_twitter', 'https://twitter.com/everglow', 'url'],
        ['social_linkedin', 'https://linkedin.com/company/everglow', 'url'],
        ['booking_enabled', '1', 'toggle'],
        ['booking_confirmation_email', '1', 'toggle'],
        ['maintenance_mode', '0', 'toggle'],
        ['timezone', 'Asia/Colombo', 'text'],
        ['currency', 'LKR', 'text'],
        ['currency_symbol', 'Rs', 'text'],
        ['dark_mode', '0', 'toggle']
    ];
    
    foreach ($default_settings as $setting) {
        $key = mysqli_real_escape_string($conn, $setting[0]);
        $value = mysqli_real_escape_string($conn, $setting[1]);
        $type = mysqli_real_escape_string($conn, $setting[2]);
        $query = "INSERT INTO site_settings (setting_key, setting_value, setting_type) VALUES ('$key', '$value', '$type')";
        mysqli_query($conn, $query);
    }
}

// --- Get dark mode setting ---
$settings = [];
$q_settings = mysqli_query($conn, "SELECT * FROM site_settings");
while($row = mysqli_fetch_assoc($q_settings)) {
    $settings[$row['setting_key']] = $row;
}
$dark_mode = isset($settings['dark_mode']) && $settings['dark_mode']['setting_value'] == '1';

// --- Check if testimonials table exists ---
$table_check_test = mysqli_query($conn, "SHOW TABLES LIKE 'testimonials'");
$testimonials_exists = mysqli_num_rows($table_check_test) > 0;

if (!$testimonials_exists) {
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

// --- Check if notifications table exists ---
$table_check_notify = mysqli_query($conn, "SHOW TABLES LIKE 'notifications'");
$notifications_exists = mysqli_num_rows($table_check_notify) > 0;

if (!$notifications_exists) {
    $create_notifications = "CREATE TABLE IF NOT EXISTS notifications (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        type VARCHAR(50) NOT NULL,
        message TEXT NOT NULL,
        link VARCHAR(255) DEFAULT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    mysqli_query($conn, $create_notifications);
}

// --- Check if chatbot_messages table exists ---
$table_check_chat = mysqli_query($conn, "SHOW TABLES LIKE 'chatbot_messages'");
$chatbot_exists = mysqli_num_rows($table_check_chat) > 0;

if (!$chatbot_exists) {
    $create_chat = "CREATE TABLE IF NOT EXISTS chatbot_messages (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        user_message TEXT NOT NULL,
        bot_response TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    mysqli_query($conn, $create_chat);
}

// --- Get data ---
$total_bookings = safeQuery($conn, "SELECT COUNT(*) as total FROM bookings");
$month = date('Y-m');
$this_month_bookings = safeQuery($conn, "SELECT COUNT(*) as total FROM bookings WHERE DATE_FORMAT(booking_date, '%Y-%m') = '$month'");
$total_designs = safeQuery($conn, "SELECT COUNT(*) as total FROM designs");
$total_users = safeQuery($conn, "SELECT COUNT(*) as total FROM users");
$total_pending = safeQuery($conn, "SELECT COUNT(*) as total FROM bookings WHERE status = 'Pending'");
$total_completed = safeQuery($conn, "SELECT COUNT(*) as total FROM bookings WHERE status = 'Completed'");
$total_confirmed = safeQuery($conn, "SELECT COUNT(*) as total FROM bookings WHERE status = 'Confirmed'");
$total_cancelled = safeQuery($conn, "SELECT COUNT(*) as total FROM bookings WHERE status = 'Cancelled'");

// --- Get all pending bookings for detailed view ---
$pending_bookings = [];
$q_pending_details = mysqli_query($conn, "SELECT * FROM bookings WHERE status = 'Pending' ORDER BY id DESC");
if ($q_pending_details) {
    while($row = mysqli_fetch_assoc($q_pending_details)) {
        $pending_bookings[] = $row;
    }
}

// --- Get all bookings for calendar ---
$calendar_events = [];
$q_calendar = mysqli_query($conn, "SELECT id, name, booking_date, status FROM bookings WHERE booking_date IS NOT NULL");
if ($q_calendar) {
    while($row = mysqli_fetch_assoc($q_calendar)) {
        $calendar_events[] = $row;
    }
}

// --- Handle Accept Booking ---
if (isset($_GET['accept_booking']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $update = mysqli_query($conn, "UPDATE bookings SET status = 'Confirmed' WHERE id = $id");
    if ($update) {
        addNotification($conn, 'booking', 'Booking #' . $id . ' has been accepted.', 'admin_bookings.php');
        header("Location: admin_dashboard.php?msg=Booking accepted successfully");
    } else {
        header("Location: admin_dashboard.php?error=Failed to accept booking");
    }
    exit();
}

// --- Handle Cancel Booking ---
if (isset($_GET['cancel_booking']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $update = mysqli_query($conn, "UPDATE bookings SET status = 'Cancelled' WHERE id = $id");
    if ($update) {
        addNotification($conn, 'booking', 'Booking #' . $id . ' has been cancelled.', 'admin_bookings.php');
        header("Location: admin_dashboard.php?msg=Booking cancelled successfully");
    } else {
        header("Location: admin_dashboard.php?error=Failed to cancel booking");
    }
    exit();
}

// --- Pending Testimonials ---
$pending_result = mysqli_query($conn, "SELECT * FROM testimonials WHERE status = 'pending' ORDER BY created_at DESC LIMIT 10");
$total_pending_testimonials = mysqli_num_rows($pending_result);

// --- Payments ---
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'payments'");
$payments_exists = mysqli_num_rows($table_check) > 0;

if ($payments_exists) {
    $total_income = safeQuery($conn, "SELECT SUM(amount) as total FROM payments WHERE DATE_FORMAT(payment_date, '%Y-%m') = '$month' AND type = 'income'");
    $total_expense = safeQuery($conn, "SELECT SUM(amount) as total FROM payments WHERE DATE_FORMAT(payment_date, '%Y-%m') = '$month' AND type = 'expense'");
} else {
    $total_income = 16237.82;
    $total_expense = 3632.00;
}
$total_profit = $total_income - $total_expense;

// --- Messages ---
$table_check_msg = mysqli_query($conn, "SHOW TABLES LIKE 'messages'");
$messages_exists = mysqli_num_rows($table_check_msg) > 0;
$total_unread = 0;
if ($messages_exists) {
    $q_msg = mysqli_query($conn, "SELECT COUNT(*) as total FROM messages WHERE status = 'unread'");
    if ($q_msg) {
        $total_unread = mysqli_fetch_assoc($q_msg)['total'];
    }
}

// --- Notifications ---
$q_notifications = mysqli_query($conn, "SELECT * FROM notifications ORDER BY created_at DESC LIMIT 10");
$notifications = [];
if ($q_notifications) {
    while($row = mysqli_fetch_assoc($q_notifications)) {
        $notifications[] = $row;
    }
}
$total_notifications = count($notifications);

// --- Unread notifications count ---
$unread_notify_count = 0;
$q_unread_notify = mysqli_query($conn, "SELECT COUNT(*) as total FROM notifications WHERE is_read = 0");
if ($q_unread_notify) {
    $unread_result = mysqli_fetch_assoc($q_unread_notify);
    $unread_notify_count = $unread_result['total'] ?? 0;
}

// --- Mark notification as read ---
if (isset($_GET['mark_read']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE id = $id");
    header("Location: admin_dashboard.php");
    exit();
}

// --- Mark all notifications as read ---
if (isset($_GET['mark_all_read'])) {
    mysqli_query($conn, "UPDATE notifications SET is_read = 1");
    header("Location: admin_dashboard.php");
    exit();
}

// --- Add notification function ---
function addNotification($conn, $type, $message, $link = '') {
    $type = mysqli_real_escape_string($conn, $type);
    $message = mysqli_real_escape_string($conn, $message);
    $link = mysqli_real_escape_string($conn, $link);
    $query = "INSERT INTO notifications (type, message, link, is_read) VALUES ('$type', '$message', '$link', 0)";
    return mysqli_query($conn, $query);
}

// --- Add sample notifications ---
if ($total_notifications == 0) {
    addNotification($conn, 'system', 'Welcome to your admin dashboard!', 'admin_dashboard.php');
    addNotification($conn, 'system', 'Check pending bookings regularly.', 'admin_bookings.php');
    $total_notifications = 2;
    $unread_notify_count = 2;
}

// --- Today's Schedule ---
$today_schedule = [];
$today = date('Y-m-d');
$q9 = mysqli_query($conn, "SELECT id, booking_date, status, name FROM bookings WHERE DATE(booking_date) = '$today' ORDER BY booking_date ASC");
if ($q9) {
    while ($row = mysqli_fetch_assoc($q9)) {
        $today_schedule[] = $row;
    }
}
$today_bookings_count = count($today_schedule);

// --- Monthly bookings for chart ---
$monthly_data = [];
$month_labels = [];
for ($i = 5; $i >= 0; $i--) {
    $month_name = date('M', strtotime("-$i months"));
    $month_labels[] = $month_name;
    $month_start = date('Y-m-01', strtotime("-$i months"));
    $month_end = date('Y-m-t', strtotime("-$i months"));
    $monthly_data[] = safeQuery($conn, "SELECT COUNT(*) as total FROM bookings WHERE booking_date BETWEEN '$month_start' AND '$month_end'");
}

// --- Approve Testimonial ---
if (isset($_GET['approve_testimonial']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    mysqli_query($conn, "UPDATE testimonials SET status = 'approved' WHERE id = $id");
    addNotification($conn, 'testimonial', 'A testimonial has been approved.', 'admin_dashboard.php');
    header("Location: admin_dashboard.php");
    exit();
}

// --- Delete Testimonial ---
if (isset($_GET['delete_testimonial']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    mysqli_query($conn, "DELETE FROM testimonials WHERE id = $id");
    header("Location: admin_dashboard.php");
    exit();
}

// --- Handle dark mode toggle via AJAX ---
if (isset($_POST['toggle_dark_mode'])) {
    $current = isset($settings['dark_mode']) ? $settings['dark_mode']['setting_value'] : '0';
    $new_value = $current == '1' ? '0' : '1';
    $update_query = "UPDATE site_settings SET setting_value = '$new_value' WHERE setting_key = 'dark_mode'";
    mysqli_query($conn, $update_query);
    
    header('Content-Type: application/json');
    echo json_encode(['dark_mode' => $new_value == '1']);
    exit();
}

// ============================================================
// CHATBOT API ENDPOINT
// ============================================================
if (isset($_POST['chat_message'])) {
    $user_message = trim($_POST['chat_message']);
    $response = generateBotResponse($conn, $user_message);
    
    $user_msg_esc = mysqli_real_escape_string($conn, $user_message);
    $bot_resp_esc = mysqli_real_escape_string($conn, $response);
    mysqli_query($conn, "INSERT INTO chatbot_messages (user_message, bot_response) VALUES ('$user_msg_esc', '$bot_resp_esc')");
    
    header('Content-Type: application/json');
    echo json_encode(['response' => $response]);
    exit();
}

// ============================================================
// CHATBOT LOGIC - ENGLISH
// ============================================================
function generateBotResponse($conn, $message) {
    $msg = strtolower(trim($message));
    
    // --- GREETINGS ---
    $greetings = ['hello', 'hi', 'hey', 'good morning', 'good afternoon', 'good evening', 'හෙලෝ', 'හායි', 'ආයුබෝවන්'];
    foreach ($greetings as $greet) {
        if (strpos($msg, $greet) !== false) {
            $hour = date('H');
            if ($hour < 12) {
                return "🌅 Good Morning! How can I help you today? 😊";
            } elseif ($hour < 17) {
                return "☀️ Good Afternoon! How can I assist you? 😊";
            } else {
                return "🌙 Good Evening! How can I help you? 😊";
            }
        }
    }

    // --- TODAY'S BOOKINGS ---
    if (strpos($msg, 'today booking') !== false || strpos($msg, 'today\'s booking') !== false || strpos($msg, 'අද බුකිං') !== false) {
        $today = date('Y-m-d');
        $q = mysqli_query($conn, "SELECT name, email, phone, event_date, item_name, status FROM bookings WHERE DATE(booking_date) = '$today'");
        $count = mysqli_num_rows($q);
        if ($count > 0) {
            $response = "📅 **TODAY'S BOOKINGS**\n";
            $response .= "━━━━━━━━━━━━━━━━━━━━━\n";
            $response .= "📆 " . date('l, F d, Y') . "\n";
            $response .= "━━━━━━━━━━━━━━━━━━━━━\n\n";
            while($row = mysqli_fetch_assoc($q)) {
                $response .= "👤 **{$row['name']}**\n";
                $response .= "📧 {$row['email']}\n";
                $response .= "📱 {$row['phone']}\n";
                $response .= "📦 {$row['item_name']}\n";
                $response .= "📅 Event: {$row['event_date']}\n";
                $response .= "🏷️ Status: **" . ucfirst($row['status']) . "**\n\n";
            }
            return $response . "---\nTotal: $count bookings. 😊";
        } else {
            return "📅 **No bookings today!** 🎉\n\n" .
                   "Today is a free day! Enjoy! 😊\n\n" .
                   "📌 Tomorrow: " . safeQuery($conn, "SELECT COUNT(*) as total FROM bookings WHERE DATE(booking_date) = DATE_ADD(CURDATE(), INTERVAL 1 DAY)") . " bookings\n" .
                   "📊 This Month: " . safeQuery($conn, "SELECT COUNT(*) as total FROM bookings WHERE MONTH(booking_date) = MONTH(CURDATE())") . " bookings";
        }
    }

    // --- MONTHLY STATS ---
    if (strpos($msg, 'monthly booking') !== false || strpos($msg, 'this month') !== false || strpos($msg, 'මාසෙ බුකිං') !== false) {
        $month = date('Y-m');
        $month_name = date('F Y');
        $count = safeQuery($conn, "SELECT COUNT(*) as total FROM bookings WHERE DATE_FORMAT(booking_date, '%Y-%m') = '$month'");
        $income = safeQuery($conn, "SELECT SUM(amount) as total FROM payments WHERE DATE_FORMAT(payment_date, '%Y-%m') = '$month' AND type = 'income'");
        return "📊 **MONTHLY REPORT - {$month_name}**\n" .
               "━━━━━━━━━━━━━━━━━━━━━\n\n" .
               "📅 Bookings: **{$count}**\n" .
               "💰 Income: **LKR " . number_format($income, 2) . "**\n" .
               "📈 Growth: " . ($count > 0 ? "👍 Good" : "👀 Needs improvement") . "\n" .
               "---\nType 'total bookings' for more details. 😊";
    }

    // --- TOTAL BOOKINGS ---
    if (strpos($msg, 'total booking') !== false || strpos($msg, 'all bookings') !== false || strpos($msg, 'මුළු බුකිං') !== false) {
        $total = safeQuery($conn, "SELECT COUNT(*) as total FROM bookings");
        $pending = safeQuery($conn, "SELECT COUNT(*) as total FROM bookings WHERE status = 'Pending'");
        $confirmed = safeQuery($conn, "SELECT COUNT(*) as total FROM bookings WHERE status = 'Confirmed'");
        $completed = safeQuery($conn, "SELECT COUNT(*) as total FROM bookings WHERE status = 'Completed'");
        $cancelled = safeQuery($conn, "SELECT COUNT(*) as total FROM bookings WHERE status = 'Cancelled'");
        $rate = $total > 0 ? round(($completed/$total)*100, 1) : 0;
        return "📊 **TOTAL BOOKINGS**\n" .
               "━━━━━━━━━━━━━━━━━━━━━\n\n" .
               "📌 **Total:** $total\n" .
               "⏳ Pending: $pending\n" .
               "✅ Confirmed: $confirmed\n" .
               "✔️ Completed: $completed\n" .
               "❌ Cancelled: $cancelled\n\n" .
               "📈 Completion Rate: {$rate}%";
    }

    // --- TOP 10 CUSTOMERS ---
    if (strpos($msg, 'top 10') !== false || strpos($msg, 'top customers') !== false || strpos($msg, 'වැඩිම බුකිං') !== false) {
        $q = mysqli_query($conn, "SELECT name, email, COUNT(*) as booking_count FROM bookings GROUP BY email ORDER BY booking_count DESC LIMIT 10");
        $count = mysqli_num_rows($q);
        if ($count > 0) {
            $response = "🏆 **TOP 10 CUSTOMERS**\n";
            $response .= "━━━━━━━━━━━━━━━━━━━━━\n\n";
            $i = 1;
            while($row = mysqli_fetch_assoc($q)) {
                $medal = $i == 1 ? '🥇' : ($i == 2 ? '🥈' : ($i == 3 ? '🥉' : "{$i}."));
                $response .= "{$medal} **{$row['name']}** - {$row['booking_count']} bookings\n";
                $i++;
            }
            return $response;
        } else {
            return "📊 No customers found yet. 🚀";
        }
    }

    // --- TOP 10 DESIGNS ---
    if (strpos($msg, 'top design') !== false || strpos($msg, 'top 10 design') !== false || strpos($msg, 'best design') !== false) {
        $q = mysqli_query($conn, "SELECT item_name, COUNT(*) as booking_count FROM bookings WHERE item_name IS NOT NULL AND item_name != '' GROUP BY item_name ORDER BY booking_count DESC LIMIT 10");
        $count = mysqli_num_rows($q);
        if ($count > 0) {
            $response = "👗 **TOP 10 DESIGNS**\n";
            $response .= "━━━━━━━━━━━━━━━━━━━━━\n\n";
            $i = 1;
            while($row = mysqli_fetch_assoc($q)) {
                $medal = $i == 1 ? '🥇' : ($i == 2 ? '🥈' : ($i == 3 ? '🥉' : "{$i}."));
                $is_over_10 = $row['booking_count'] >= 10 ? " ⚠️ (10+ bookings)" : "";
                $response .= "{$medal} **{$row['item_name']}** - {$row['booking_count']} bookings{$is_over_10}\n";
                $i++;
            }
            return $response;
        } else {
            return "👗 No designs found yet. 📊";
        }
    }

    // --- HELP ---
    if (strpos($msg, 'help') !== false || strpos($msg, 'commands') !== false || strpos($msg, 'what can you do') !== false || strpos($msg, 'උදව්') !== false) {
        return "🤖 **COMMANDS**\n" .
               "━━━━━━━━━━━━━━━━━━━━━\n\n" .
               "1️⃣ 'today booking' - Today's bookings\n" .
               "2️⃣ 'monthly booking' - Monthly report\n" .
               "3️⃣ 'total booking' - Total statistics\n" .
               "4️⃣ 'top 10' - Top customers\n" .
               "5️⃣ 'top design' - Top designs\n" .
               "6️⃣ 'help' - This menu\n" .
               "7️⃣ 'hello' - Greetings\n\n" .
               "😊 Ask me anything!";
    }

    // --- DEFAULT RESPONSE ---
    return "🤔 I didn't understand that.\n\n" .
           "📌 **Try these commands:**\n" .
           "• today booking\n" .
           "• monthly booking\n" .
           "• total booking\n" .
           "• top 10\n" .
           "• top design\n" .
           "• help\n\n" .
           "💡 Example: Type 'today booking'";
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $dark_mode ? 'dark' : 'light'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | EverGlow.lk</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css' rel='stylesheet' />
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js'></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* ============================================================
           LIGHT MODE VARIABLES
           ============================================================ */
        :root {
            --bg-primary: #f5f6fa;
            --bg-secondary: #ffffff;
            --bg-tertiary: #f0f2f5;
            --bg-hover: rgba(108,92,231,0.05);
            --text-primary: #2c3e50;
            --text-secondary: #7f8c8d;
            --text-muted: #bdc3c7;
            --text-white: #ffffff;
            --border-color: rgba(0,0,0,0.06);
            --border-hover: rgba(0,0,0,0.1);
            --shadow-color: rgba(0,0,0,0.06);
            --shadow-hover: rgba(0,0,0,0.1);
            --card-bg: #ffffff;
            --sidebar-bg: #1a2035;
            --sidebar-text: rgba(255,255,255,0.6);
            --sidebar-active: #6c5ce7;
            --sidebar-hover: rgba(108,92,231,0.1);
            --status-pending-bg: #fff3cd;
            --status-pending-text: #856404;
            --status-confirmed-bg: #d1ecf1;
            --status-confirmed-text: #0c5460;
            --status-completed-bg: #d4edda;
            --status-completed-text: #155724;
            --status-cancelled-bg: #f8d7da;
            --status-cancelled-text: #721c24;
            --gold: #f9ca24;
            --gold-dark: #f0932b;
            --success: #00b894;
            --warning: #f9ca24;
            --danger: #e17055;
            --purple: #6c5ce7;
            --purple-light: #a29bfe;
            --radius: 12px;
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
            --bg-hover: rgba(108,92,231,0.15);
            --text-primary: #e8e8e8;
            --text-secondary: #a0aec0;
            --text-muted: #4a5568;
            --text-white: #ffffff;
            --border-color: rgba(255,255,255,0.06);
            --border-hover: rgba(255,255,255,0.12);
            --shadow-color: rgba(0,0,0,0.3);
            --shadow-hover: rgba(0,0,0,0.5);
            --card-bg: #141b2d;
            --sidebar-bg: #0a0e1a;
            --sidebar-text: rgba(255,255,255,0.5);
            --sidebar-active: #8c7cf7;
            --sidebar-hover: rgba(108,92,231,0.2);
            --status-pending-bg: #2d2410;
            --status-pending-text: #f9ca24;
            --status-confirmed-bg: #0d2a33;
            --status-confirmed-text: #5bc0de;
            --status-completed-bg: #0d2a1a;
            --status-completed-text: #5cb85c;
            --status-cancelled-bg: #2a0d0d;
            --status-cancelled-text: #d9534f;
            --gold: #f9ca24;
            --gold-dark: #f0932b;
            --success: #00d2a0;
            --warning: #f9ca24;
            --danger: #ff6b6b;
            --purple: #8c7cf7;
            --purple-light: #b8a8ff;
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
            background: rgba(108,92,231,0.15);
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

        .sidebar .logout-link {
            margin-top: 16px;
            border-top: 1px solid rgba(255,255,255,0.05);
            padding-top: 16px;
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
            box-shadow: 0 2px 12px rgba(249,202,36,0.3);
        }

        /* ===== DARK MODE TOGGLE ===== */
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
        .dark-mode-toggle:hover {
            border-color: var(--gold);
            transform: scale(1.02);
        }
        .dark-mode-toggle .toggle-icon { font-size: 16px; transition: var(--transition); }
        .dark-mode-toggle .toggle-label { font-weight: 500; }

        /* ===== NOTIFICATIONS ===== */
        .notification-wrapper { position: relative; cursor: pointer; }
        .notification-bell {
            font-size: 22px;
            color: var(--text-secondary);
            transition: var(--transition);
            padding: 6px;
            position: relative;
            display: inline-block;
        }
        .notification-bell:hover { color: var(--gold); }
        .notification-bell .badge-count {
            position: absolute;
            top: -6px;
            right: -6px;
            background: #ff4757;
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            min-width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--bg-secondary);
            animation: pulse 1.5s infinite;
            padding: 0 4px;
        }
        .notification-bell .badge-count.hidden { display: none; }
        .notification-dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: 45px;
            width: 380px;
            max-height: 420px;
            background: var(--bg-secondary);
            border-radius: var(--radius);
            box-shadow: 0 8px 30px var(--shadow-hover);
            border: 1px solid var(--border-color);
            overflow: hidden;
            z-index: 50;
        }
        .notification-dropdown.open { display: block; animation: slideDown 0.3s ease; }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .notification-header {
            padding: 14px 20px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--bg-tertiary);
        }
        .notification-header h4 { font-size: 14px; font-weight: 700; color: var(--text-primary); }
        .notification-header .mark-all {
            font-size: 11px;
            color: var(--purple);
            text-decoration: none;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 4px;
            transition: var(--transition);
        }
        .notification-header .mark-all:hover { background: var(--bg-hover); text-decoration: underline; }
        .notification-list { max-height: 340px; overflow-y: auto; }
        .notification-list::-webkit-scrollbar { width: 4px; }
        .notification-list::-webkit-scrollbar-thumb { background: var(--text-muted); border-radius: 4px; }
        .notification-item {
            padding: 12px 20px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: flex-start;
            gap: 12px;
            transition: var(--transition);
            cursor: pointer;
        }
        .notification-item:hover { background: var(--bg-hover); }
        .notification-item.unread {
            background: var(--bg-hover);
            border-left: 3px solid var(--purple);
        }
        .notification-item .notify-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            flex-shrink: 0;
        }
        .notification-item .notify-icon.booking { background: rgba(108,92,231,0.1); color: var(--purple); }
        .notification-item .notify-icon.testimonial { background: rgba(253,121,168,0.1); color: #fd79a8; }
        .notification-item .notify-icon.message { background: rgba(249,202,36,0.1); color: var(--gold); }
        .notification-item .notify-icon.system { background: rgba(0,184,148,0.1); color: var(--success); }
        .notification-item .notify-content { flex: 1; min-width: 0; }
        .notification-item .notify-content .notify-text {
            font-size: 13px;
            color: var(--text-primary);
            line-height: 1.5;
            word-wrap: break-word;
        }
        .notification-item .notify-content .notify-time {
            font-size: 10px;
            color: var(--text-secondary);
            margin-top: 2px;
        }
        .notification-empty {
            padding: 40px 20px;
            text-align: center;
            color: var(--text-secondary);
            font-size: 13px;
        }
        .notification-empty i {
            font-size: 32px;
            color: var(--text-muted);
            margin-bottom: 8px;
            display: block;
        }

        /* ===== STATS CARDS ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: var(--bg-secondary);
            padding: 22px 24px;
            border-radius: var(--radius);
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
            height: 3px;
        }
        .stat-card:nth-child(1)::before { background: linear-gradient(90deg, var(--purple), var(--purple-light)); }
        .stat-card:nth-child(2)::before { background: linear-gradient(90deg, var(--gold), var(--gold-dark)); }
        .stat-card:nth-child(3)::before { background: linear-gradient(90deg, var(--success), #55efc4); }
        .stat-card:nth-child(4)::before { background: linear-gradient(90deg, var(--gold-dark), var(--gold)); }
        .stat-card:nth-child(5)::before { background: linear-gradient(90deg, #00ced1, var(--purple)); }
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
        .stat-card:nth-child(1) .stat-icon { background: rgba(108,92,231,0.1); color: var(--purple); }
        .stat-card:nth-child(2) .stat-icon { background: rgba(249,202,36,0.1); color: var(--gold); }
        .stat-card:nth-child(3) .stat-icon { background: rgba(0,184,148,0.1); color: var(--success); }
        .stat-card:nth-child(4) .stat-icon { background: rgba(249,202,36,0.1); color: var(--gold-dark); }
        .stat-card:nth-child(5) .stat-icon { background: rgba(0,206,209,0.1); color: #00ced1; }
        .stat-card .stat-number {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 700;
            color: var(--text-primary);
        }
        .stat-card .stat-change {
            font-size: 12px;
            font-weight: 600;
        }
        .stat-card .stat-change.up { color: var(--success); }
        .stat-card .stat-change.down { color: var(--danger); }

        /* ===== TODAY'S BOOKINGS CARD ===== */
        .today-bookings-card {
            cursor: pointer;
        }
        .today-bookings-card:hover .stat-number {
            color: var(--purple);
        }

        /* ===== PENDING BOOKINGS SECTION ===== */
        .pending-bookings-section {
            display: none;
            margin-bottom: 30px;
        }
        .pending-bookings-section .pending-wrapper {
            background: var(--bg-secondary);
            border-radius: var(--radius);
            padding: 20px 24px;
            border: 1px solid var(--border-color);
            box-shadow: 0 2px 12px var(--shadow-color);
            transition: all 0.3s ease;
        }
        .pending-bookings-section .pending-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            flex-wrap: wrap;
            gap: 12px;
        }
        .pending-bookings-section .pending-header h3 {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-primary);
        }
        .pending-bookings-section .pending-header h3 i {
            color: var(--warning);
            margin-right: 8px;
        }
        .pending-bookings-section .pending-header .close-pending {
            background: var(--bg-tertiary);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 6px 16px;
            cursor: pointer;
            color: var(--text-secondary);
            font-family: 'Poppins', sans-serif;
            font-size: 12px;
            font-weight: 600;
            transition: var(--transition);
        }
        .pending-bookings-section .pending-header .close-pending:hover {
            background: var(--danger);
            color: #fff;
            border-color: var(--danger);
        }
        .pending-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 16px;
        }
        .pending-item {
            border-radius: 10px;
            padding: 16px 18px;
            border: 1px solid var(--border-color);
            background: var(--bg-tertiary);
            transition: var(--transition);
        }
        .pending-item:hover {
            border-color: var(--warning);
            box-shadow: 0 4px 15px var(--shadow-color);
        }
        .pending-item .pending-customer {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 15px;
        }
        .pending-item .pending-details {
            font-size: 13px;
            color: var(--text-secondary);
            margin-top: 4px;
        }
        .pending-item .pending-details i {
            width: 18px;
            color: var(--gold);
        }
        .pending-item .pending-actions {
            display: flex;
            gap: 8px;
            margin-top: 12px;
            flex-wrap: wrap;
        }
        .pending-item .pending-actions a {
            padding: 6px 16px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: none;
            cursor: pointer;
        }
        .pending-item .pending-actions .btn-accept {
            background: rgba(0,184,148,0.1);
            color: var(--success);
            border: 1px solid rgba(0,184,148,0.15);
        }
        .pending-item .pending-actions .btn-accept:hover {
            background: var(--success);
            color: #fff;
            transform: translateY(-2px);
        }
        .pending-item .pending-actions .btn-cancel {
            background: rgba(231,76,60,0.1);
            color: var(--danger);
            border: 1px solid rgba(231,76,60,0.15);
        }
        .pending-item .pending-actions .btn-cancel:hover {
            background: var(--danger);
            color: #fff;
            transform: translateY(-2px);
        }
        .no-pending {
            text-align: center;
            padding: 30px 20px;
            color: var(--text-secondary);
            font-size: 14px;
        }
        .no-pending i {
            font-size: 32px;
            color: var(--success);
            margin-bottom: 10px;
            display: block;
        }

        /* ============================================================
           CALENDAR SECTION - PROFESSIONAL
           ============================================================ */
        .calendar-section {
            display: none;
            margin-bottom: 30px;
        }
        .calendar-section .calendar-wrapper {
            background: var(--bg-secondary);
            border-radius: var(--radius);
            padding: 18px 22px 22px;
            border: 1px solid var(--border-color);
            box-shadow: 0 2px 12px var(--shadow-color);
            transition: all 0.3s ease;
        }
        .calendar-section .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .calendar-section .calendar-header h3 {
            font-size: 15px;
            font-weight: 700;
            color: var(--text-primary);
            font-family: 'Playfair Display', serif;
        }
        .calendar-section .calendar-header h3 i {
            color: var(--gold);
            margin-right: 6px;
        }
        .calendar-section .calendar-header .calendar-actions {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }
        .calendar-section .calendar-header .calendar-legend {
            font-size: 10px;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .calendar-section .calendar-header .calendar-legend span {
            display: flex;
            align-items: center;
            gap: 3px;
        }
        .calendar-section .calendar-header .calendar-legend .dot {
            display: inline-block;
            width: 9px;
            height: 9px;
            border-radius: 50%;
        }
        .calendar-section .calendar-header .calendar-legend .dot.pending { background: #f9ca24; }
        .calendar-section .calendar-header .calendar-legend .dot.confirmed { background: #6c5ce7; }
        .calendar-section .calendar-header .calendar-legend .dot.completed { background: #00b894; }
        .calendar-section .calendar-header .calendar-legend .dot.cancelled { background: #e17055; }
        .calendar-section .calendar-header .close-calendar {
            background: var(--bg-tertiary);
            border: 1px solid var(--border-color);
            border-radius: 6px;
            padding: 4px 14px;
            cursor: pointer;
            color: var(--text-secondary);
            font-family: 'Poppins', sans-serif;
            font-size: 10px;
            font-weight: 600;
            transition: var(--transition);
        }
        .calendar-section .calendar-header .close-calendar:hover {
            background: var(--danger);
            color: #fff;
            border-color: var(--danger);
        }

        /* ===== FULL CALENDAR CUSTOM STYLES ===== */
        #calendar {
            min-height: 300px;
            background: var(--bg-secondary);
            border-radius: 6px;
            color: var(--text-primary);
            font-size: 12px;
        }
        #calendar .fc .fc-toolbar {
            margin-bottom: 12px;
        }
        #calendar .fc .fc-toolbar-title {
            font-size: 15px;
            font-weight: 700;
            font-family: 'Playfair Display', serif;
            color: var(--text-primary);
        }
        #calendar .fc .fc-button {
            background: var(--bg-tertiary);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            padding: 3px 12px;
            font-size: 11px;
            font-weight: 600;
            border-radius: 4px;
            transition: var(--transition);
            font-family: 'Poppins', sans-serif;
            text-transform: capitalize;
        }
        #calendar .fc .fc-button:hover {
            background: var(--purple);
            color: #fff;
            border-color: var(--purple);
        }
        #calendar .fc .fc-button-primary:not(:disabled):active,
        #calendar .fc .fc-button-primary:not(:disabled).fc-button-active {
            background: var(--purple);
            color: #fff;
            border-color: var(--purple);
        }
        #calendar .fc .fc-button-primary:focus {
            box-shadow: 0 0 0 2px rgba(108,92,231,0.3);
        }
        #calendar .fc .fc-daygrid-day {
            border-color: var(--border-color);
            transition: var(--transition);
            position: relative;
        }
        #calendar .fc .fc-daygrid-day:hover {
            background: var(--bg-hover);
        }
        #calendar .fc .fc-daygrid-day-number {
            font-size: 12px;
            font-weight: 500;
            color: var(--text-primary);
            padding: 5px 8px;
            transition: var(--transition);
        }
        #calendar .fc .fc-daygrid-day-number:hover {
            color: var(--purple);
        }
        #calendar .fc .fc-daygrid-day.fc-day-today {
            background: rgba(108,92,231,0.08);
            border-radius: 4px;
            border: 2px solid var(--purple) !important;
        }
        #calendar .fc .fc-daygrid-day.fc-day-today .fc-daygrid-day-number {
            color: var(--purple);
            font-weight: 700;
        }
        #calendar .fc .fc-daygrid-day-events {
            min-height: 18px;
        }
        #calendar .fc .fc-daygrid-event {
            font-size: 9px;
            padding: 1px 5px;
            border-radius: 3px;
            border: none;
            margin: 1px 3px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }
        #calendar .fc .fc-daygrid-event:hover {
            transform: scale(1.05);
            box-shadow: 0 2px 10px rgba(0,0,0,0.15);
        }
        #calendar .fc .fc-daygrid-event .fc-event-title {
            font-weight: 500;
            font-size: 8px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        #calendar .fc .fc-daygrid-event.pending-event { background: #f9ca24; color: #856404; }
        #calendar .fc .fc-daygrid-event.confirmed-event { background: #6c5ce7; color: #fff; }
        #calendar .fc .fc-daygrid-event.completed-event { background: #00b894; color: #fff; }
        #calendar .fc .fc-daygrid-event.cancelled-event { background: #e17055; color: #fff; }
        #calendar .fc .fc-daygrid-more-link {
            font-size: 10px;
            font-weight: 600;
            color: var(--purple);
            padding: 0 4px;
            cursor: pointer;
            transition: var(--transition);
        }
        #calendar .fc .fc-daygrid-more-link:hover {
            color: var(--gold-dark);
            text-decoration: underline;
        }
        #calendar .fc .fc-col-header-cell {
            background: var(--bg-tertiary);
            padding: 4px 0;
            border-color: var(--border-color);
        }
        #calendar .fc .fc-col-header-cell .fc-col-header-cell-cushion {
            font-size: 10px;
            font-weight: 600;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 2px 0;
        }
        #calendar .fc .fc-daygrid-day.fc-day-sat,
        #calendar .fc .fc-daygrid-day.fc-day-sun {
            background: rgba(0,0,0,0.02);
        }
        #calendar .fc .fc-day-today {
            border-color: var(--purple) !important;
            border-width: 2px !important;
        }

        /* ===== TODAY DATE HIGHLIGHT - CALENDAR DAY ===== */
        #calendar .fc .fc-daygrid-day.fc-day-today .fc-daygrid-day-number {
            background: var(--purple);
            color: #fff !important;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 2px auto 0;
            font-weight: 700;
        }

        /* ===== TODAY EVENTS BADGE ===== */
        .today-events-badge {
            display: inline-block;
            background: var(--purple);
            color: #fff;
            font-size: 8px;
            padding: 1px 6px;
            border-radius: 10px;
            margin-left: 4px;
            font-weight: 700;
        }

        /* ===== DARK MODE CALENDAR ===== */
        [data-theme="dark"] #calendar .fc .fc-toolbar-title { color: var(--text-primary); }
        [data-theme="dark"] #calendar .fc .fc-button {
            background: var(--bg-tertiary);
            border-color: var(--border-color);
            color: var(--text-primary);
        }
        [data-theme="dark"] #calendar .fc .fc-button:hover {
            background: var(--purple);
            color: #fff;
        }
        [data-theme="dark"] #calendar .fc .fc-daygrid-day { border-color: var(--border-color); }
        [data-theme="dark"] #calendar .fc .fc-daygrid-day-number { color: var(--text-primary); }
        [data-theme="dark"] #calendar .fc .fc-col-header-cell { background: var(--bg-tertiary); }
        [data-theme="dark"] #calendar .fc .fc-col-header-cell .fc-col-header-cell-cushion { color: var(--text-secondary); }
        [data-theme="dark"] #calendar .fc .fc-daygrid-day.fc-day-today { background: rgba(108,92,231,0.12); }
        [data-theme="dark"] #calendar .fc .fc-daygrid-day.fc-day-today .fc-daygrid-day-number {
            background: var(--purple);
            color: #fff !important;
        }
        [data-theme="dark"] #calendar .fc .fc-daygrid-day.fc-day-sat,
        [data-theme="dark"] #calendar .fc .fc-daygrid-day.fc-day-sun { background: rgba(255,255,255,0.02); }

        /* ===== TODAY BOOKINGS LIST ===== */
        .today-bookings-list {
            margin-bottom: 30px;
        }
        .today-bookings-list .bookings-container {
            background: var(--bg-secondary);
            border-radius: var(--radius);
            padding: 16px 20px;
            border: 1px solid var(--border-color);
            box-shadow: 0 2px 12px var(--shadow-color);
            transition: all 0.3s ease;
        }
        .today-bookings-list .bookings-container h4 {
            font-size: 14px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 10px;
        }
        .today-bookings-list .bookings-container h4 i {
            color: var(--gold);
            margin-right: 8px;
        }
        .today-bookings-list .bookings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
        }
        .today-bookings-list .booking-item {
            border-radius: 8px;
            padding: 10px 14px;
            border: 1px solid var(--border-color);
        }
        .today-bookings-list .booking-item .customer-name {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 14px;
        }
        .today-bookings-list .booking-item .booking-time {
            font-size: 12px;
            color: var(--text-secondary);
        }
        .today-bookings-list .booking-item .booking-time i {
            margin-right: 4px;
        }
        .today-bookings-list .booking-item .booking-status {
            font-size: 10px;
            padding: 2px 10px;
            border-radius: 12px;
            display: inline-block;
            margin-top: 4px;
        }
        .today-bookings-list .booking-item .booking-status.pending {
            background: var(--status-pending-bg);
            color: var(--status-pending-text);
        }
        .today-bookings-list .booking-item .booking-status.confirmed {
            background: var(--status-confirmed-bg);
            color: var(--status-confirmed-text);
        }
        .today-bookings-list .booking-item .booking-status.completed {
            background: var(--status-completed-bg);
            color: var(--status-completed-text);
        }
        .today-bookings-list .booking-item .booking-status.cancelled {
            background: var(--status-cancelled-bg);
            color: var(--status-cancelled-text);
        }

        /* ===== TESTIMONIALS ===== */
        .testimonials-section {
            background: var(--bg-secondary);
            border-radius: var(--radius);
            box-shadow: 0 2px 12px var(--shadow-color);
            border: 1px solid var(--border-color);
            margin-bottom: 30px;
            overflow: hidden;
            transition: background 0.3s ease, border-color 0.3s ease;
        }
        .testimonials-header {
            padding: 16px 24px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            background: var(--bg-tertiary);
        }
        .testimonials-header h3 {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .testimonials-header h3 i { color: #fd79a8; }
        .testimonials-header .pending-count {
            background: #fd79a8;
            color: #fff;
            padding: 2px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }
        .testimonials-list {
            padding: 16px 24px;
            max-height: 300px;
            overflow-y: auto;
        }
        .testimonials-list::-webkit-scrollbar { width: 6px; }
        .testimonials-list::-webkit-scrollbar-thumb { background: var(--text-muted); border-radius: 4px; }
        .testimonial-item {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            padding: 12px 16px;
            border-radius: 10px;
            background: var(--bg-hover);
            border: 1px solid var(--border-color);
            margin-bottom: 10px;
            transition: var(--transition);
        }
        .testimonial-item:hover { border-color: var(--purple); }
        .testimonial-item:last-child { margin-bottom: 0; }
        .testimonial-item .testimonial-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #fd79a8, var(--danger));
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 700;
            font-size: 16px;
            flex-shrink: 0;
        }
        .testimonial-item .testimonial-content { flex: 1; min-width: 0; }
        .testimonial-item .testimonial-content .testimonial-name {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 14px;
        }
        .testimonial-item .testimonial-content .testimonial-email {
            font-size: 11px;
            color: var(--text-secondary);
        }
        .testimonial-item .testimonial-content .testimonial-text {
            font-size: 13px;
            color: var(--text-primary);
            margin-top: 4px;
            line-height: 1.5;
            word-wrap: break-word;
        }
        .testimonial-item .testimonial-content .testimonial-text i {
            color: var(--gold);
            font-size: 12px;
        }
        .testimonial-item .testimonial-actions {
            display: flex;
            gap: 6px;
            flex-shrink: 0;
        }
        .testimonial-item .testimonial-actions a {
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .testimonial-item .testimonial-actions .btn-approve {
            background: rgba(0,184,148,0.1);
            color: var(--success);
            border: 1px solid rgba(0,184,148,0.15);
        }
        .testimonial-item .testimonial-actions .btn-approve:hover {
            background: var(--success);
            color: #fff;
        }
        .testimonial-item .testimonial-actions .btn-reject {
            background: rgba(231,76,60,0.1);
            color: var(--danger);
            border: 1px solid rgba(231,76,60,0.15);
        }
        .testimonial-item .testimonial-actions .btn-reject:hover {
            background: var(--danger);
            color: #fff;
        }
        .no-testimonials {
            text-align: center;
            padding: 30px 20px;
            color: var(--text-secondary);
            font-size: 14px;
        }
        .no-testimonials i {
            font-size: 32px;
            color: var(--text-muted);
            margin-bottom: 10px;
            display: block;
        }

        /* ===== CHARTS ===== */
        .charts-row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
            margin-bottom: 30px;
        }
        .chart-box {
            background: var(--bg-secondary);
            border-radius: var(--radius);
            padding: 24px;
            border: 1px solid var(--border-color);
            box-shadow: 0 2px 12px var(--shadow-color);
            transition: background 0.3s ease, border-color 0.3s ease;
        }
        .chart-box .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
        }
        .chart-box .chart-header h3 {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-primary);
        }
        .chart-box .chart-header h3 i { color: var(--gold); margin-right: 8px; }
        .chart-wrapper { position: relative; height: 240px; }

        /* ===== FINANCIAL SUMMARY ===== */
        .summary-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }
        .summary-item {
            padding: 16px 18px;
            background: var(--bg-tertiary);
            border-radius: 10px;
            border: 1px solid var(--border-color);
            transition: background 0.3s ease, border-color 0.3s ease;
        }
        .summary-item .label {
            font-size: 11px;
            text-transform: uppercase;
            color: var(--text-secondary);
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        .summary-item .amount {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            font-weight: 700;
            color: var(--text-primary);
            margin: 4px 0;
        }
        .summary-item .change { font-size: 12px; font-weight: 600; }
        .summary-item .change.up { color: var(--success); }
        .summary-item .change.down { color: var(--danger); }
        .summary-item .sub-text {
            font-size: 12px;
            color: var(--text-secondary);
        }
        .summary-item.profit {
            grid-column: 1 / -1;
            background: linear-gradient(135deg, rgba(249,202,36,0.08), rgba(249,202,36,0.02));
            border-color: rgba(249,202,36,0.15);
        }
        .summary-item.profit .amount { color: var(--gold-dark); }

        /* ===== TABLE ===== */
        .table-wrapper {
            background: var(--bg-secondary);
            border-radius: var(--radius);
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
        .table-header .export-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 16px;
            background: rgba(108,92,231,0.1);
            color: var(--purple);
            border: 1px solid rgba(108,92,231,0.15);
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
        }
        .table-header .export-btn:hover {
            background: var(--purple);
            color: #fff;
            border-color: var(--purple);
        }
        .table-scroll {
            overflow-x: auto;
            max-height: 300px;
            overflow-y: auto;
        }
        .table-scroll::-webkit-scrollbar { width: 6px; height: 6px; }
        .table-scroll::-webkit-scrollbar-thumb { background: var(--text-muted); border-radius: 4px; }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }
        .data-table thead {
            background: var(--bg-tertiary);
            position: sticky;
            top: 0;
            z-index: 5;
        }
        .data-table th {
            padding: 12px 20px;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
            color: var(--text-secondary);
            font-weight: 700;
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--border-color);
        }
        .data-table td {
            padding: 12px 20px;
            font-size: 13px;
            color: var(--text-primary);
            border-bottom: 1px solid var(--border-color);
        }
        .data-table tbody tr { transition: var(--transition); }
        .data-table tbody tr:hover { background: var(--bg-hover); }
        .data-table .status-badge {
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .data-table .status-badge.pending {
            background: var(--status-pending-bg);
            color: var(--status-pending-text);
        }
        .data-table .status-badge.confirmed {
            background: var(--status-confirmed-bg);
            color: var(--status-confirmed-text);
        }
        .data-table .status-badge.completed {
            background: var(--status-completed-bg);
            color: var(--status-completed-text);
        }
        .data-table .status-badge.cancelled {
            background: var(--status-cancelled-bg);
            color: var(--status-cancelled-text);
        }

        /* ===== ALERT MESSAGES ===== */
        .alert-msg {
            padding: 12px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            animation: slideDown 0.3s ease;
        }
        .alert-msg.success {
            background: rgba(0,184,148,0.1);
            color: var(--success);
            border: 1px solid rgba(0,184,148,0.15);
        }
        .alert-msg.error {
            background: rgba(231,76,60,0.1);
            color: var(--danger);
            border: 1px solid rgba(231,76,60,0.15);
        }
        .alert-msg i { font-size: 18px; }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ============================================================
           CHATBOT - BOTTOM TO TOP (BLUE THEME)
           ============================================================ */
        
        /* Chatbot Toggle Button */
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

        /* Chatbot Window - Full Width Bottom to Top */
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
        .chatbot-window.open { 
            height: 80vh;
        }

        /* Chatbot Drag Handle */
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
        .chatbot-drag-handle .drag-bar:hover {
            opacity: 1;
            width: 70px;
        }

        /* Chatbot Header - Blue Gradient */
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

        /* Chatbot Messages */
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

        /* Chatbot Input - Blue Theme */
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

        /* Chatbot Quick Actions - Blue Theme */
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
        @media (max-width: 1200px) {
            .stats-grid { grid-template-columns: repeat(3, 1fr); }
            .charts-row { grid-template-columns: 1fr; }
            .summary-grid { grid-template-columns: 1fr; }
            .summary-item.profit { grid-column: 1; }
        }
        @media (max-width: 992px) {
            .sidebar { width: 220px; transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 24px 20px; }
            .menu-toggle { display: block !important; }
            .notification-dropdown { width: 320px; right: -80px; }
            .pending-grid { grid-template-columns: 1fr; }
            .chatbot-window { width: 100%; right: 0; bottom: 0; }
            .chatbot-toggle { width: 54px; height: 54px; font-size: 22px; bottom: 16px; right: 16px; display: flex; }
            .sidebar .chatbot-sidebar-btn { display: none; }
        }
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 22px;
            color: var(--text-primary);
            cursor: pointer;
        }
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
        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: 1fr 1fr; gap: 12px; }
            .stat-card .stat-number { font-size: 24px; }
            .top-bar { flex-direction: column; align-items: flex-start; }
            .top-bar .user-info { width: 100%; justify-content: space-between; }
            .chart-wrapper { height: 200px; }
            .testimonial-item { flex-direction: column; }
            .testimonial-item .testimonial-actions { width: 100%; justify-content: flex-start; }
            .notification-dropdown { width: 300px; right: -60px; }
            .pending-item .pending-actions { flex-direction: column; }
            .pending-item .pending-actions a { justify-content: center; }
            .today-bookings-list .bookings-grid { grid-template-columns: 1fr; }
            #calendar { min-height: 260px; }
            #calendar .fc .fc-toolbar-title { font-size: 13px; }
            #calendar .fc .fc-button { font-size: 10px; padding: 2px 8px; }
            #calendar .fc .fc-daygrid-day-number { font-size: 11px; }
            .calendar-section .calendar-header { flex-direction: column; align-items: flex-start; }
            .calendar-section .calendar-header .calendar-legend { font-size: 9px; }
            .chatbot-window { max-height: 85vh; }
            .chatbot-window.open { height: 85vh; }
            .chatbot-quick-actions { gap: 4px; padding: 6px 12px 10px; }
            .chatbot-quick-actions button { font-size: 9px; padding: 3px 10px; }
            .chatbot-toggle { display: flex; }
            .sidebar .chatbot-sidebar-btn { display: none; }
        }
        @media (max-width: 480px) {
            .stats-grid { grid-template-columns: 1fr; }
            .stat-card { padding: 16px 18px; }
            .stat-card .stat-number { font-size: 22px; }
            .table-header { flex-direction: column; align-items: stretch; }
            .main-content { padding: 16px 12px; }
            .testimonials-header { flex-direction: column; align-items: flex-start; }
            .notification-dropdown { width: 280px; right: -20px; }
            .calendar-section .calendar-wrapper { padding: 10px 12px; }
            #calendar { min-height: 220px; }
            #calendar .fc .fc-toolbar-title { font-size: 11px; }
            #calendar .fc .fc-button { padding: 1px 6px; font-size: 9px; }
            #calendar .fc .fc-daygrid-day-number { font-size: 10px; padding: 2px 4px; }
            #calendar .fc .fc-daygrid-event .fc-event-title { font-size: 7px; }
            .calendar-section .calendar-header .calendar-legend { font-size: 8px; gap: 2px; }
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
            <a href="admin_dashboard.php" class="active"><i class="fas fa-th-large"></i> Dashboard</a>
            <a href="admin_bookings.php">
                <i class="fas fa-calendar-check"></i> Bookings
                <?php if ($total_pending > 0): ?>
                    <span class="badge"><?php echo $total_pending; ?></span>
                <?php endif; ?>
            </a>
            <a href="add_image.php"><i class="fas fa-images"></i> Add Design</a>
            <a href="manage_gallery.php"><i class="fas fa-folder"></i> Gallery</a>
        </div>
        <div class="nav-section">
            <div class="section-title">Management</div>
            <a href="messages.php">
                <i class="fas fa-envelope"></i> Messages
                <?php if ($total_unread > 0): ?>
                    <span class="badge"><?php echo $total_unread; ?></span>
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
                <h1>Dashboard</h1>
                <p>Welcome back! Here's your studio overview</p>
            </div>
            <div class="user-info">
                <button class="menu-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                <button class="dark-mode-toggle" onclick="toggleDarkMode()" id="darkModeToggle">
                    <span class="toggle-icon" id="darkModeIcon">
                        <i class="fas <?php echo $dark_mode ? 'fa-sun' : 'fa-moon'; ?>"></i>
                    </span>
                    <span class="toggle-label" id="darkModeLabel">
                        <?php echo $dark_mode ? 'Light' : 'Dark'; ?>
                    </span>
                </button>
                <div class="notification-wrapper" onclick="toggleNotifications(event)">
                    <span class="notification-bell">
                        <i class="fas fa-bell"></i>
                        <span class="badge-count <?php echo $unread_notify_count > 0 ? '' : 'hidden'; ?>">
                            <?php echo $unread_notify_count; ?>
                        </span>
                    </span>
                    <div class="notification-dropdown" id="notificationDropdown">
                        <div class="notification-header">
                            <h4>🔔 Notifications</h4>
                            <?php if ($total_notifications > 0): ?>
                                <a href="?mark_all_read=1" class="mark-all">Mark all as read</a>
                            <?php endif; ?>
                        </div>
                        <div class="notification-list">
                            <?php if ($total_notifications > 0): ?>
                                <?php foreach ($notifications as $notify): 
                                    $is_unread = isset($notify['is_read']) && $notify['is_read'] == 0;
                                    $notify_type = $notify['type'] ?? 'system';
                                    $icon_map = ['booking' => 'calendar-check', 'testimonial' => 'star', 'message' => 'envelope', 'system' => 'bell'];
                                    $icon = $icon_map[$notify_type] ?? 'bell';
                                ?>
                                <div class="notification-item <?php echo $is_unread ? 'unread' : ''; ?>" 
                                     onclick="window.location.href='<?php echo isset($notify['link']) && !empty($notify['link']) ? $notify['link'] : '#'; ?><?php echo isset($notify['id']) ? '&mark_read=1&id=' . $notify['id'] : ''; ?>'">
                                    <div class="notify-icon <?php echo $notify_type; ?>">
                                        <i class="fas fa-<?php echo $icon; ?>"></i>
                                    </div>
                                    <div class="notify-content">
                                        <div class="notify-text"><?php echo htmlspecialchars($notify['message'] ?? 'No message'); ?></div>
                                        <div class="notify-time"><?php echo isset($notify['created_at']) ? date('d M Y, h:i A', strtotime($notify['created_at'])) : 'Just now'; ?></div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="notification-empty">
                                    <i class="fas fa-bell-slash"></i>
                                    No notifications yet
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <span class="date-badge"><i class="far fa-calendar-alt"></i> <?php echo date('l, d M Y'); ?></span>
                <div class="avatar">A</div>
            </div>
        </div>

        <!-- ===== ALERT MESSAGES ===== -->
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert-msg success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($_GET['msg']); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
            <div class="alert-msg error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
        <?php endif; ?>

        <!-- ===== STATS CARDS (5 cards) ===== -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Total Bookings</span>
                    <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
                </div>
                <div class="stat-number"><?php echo $total_bookings; ?></div>
                <span class="stat-change up"><i class="fas fa-arrow-up"></i> +<?php echo $this_month_bookings; ?> this month</span>
            </div>

            <div class="stat-card today-bookings-card" onclick="togglePendingBookings()">
                <div class="stat-top">
                    <span class="stat-label">Pending</span>
                    <div class="stat-icon"><i class="fas fa-clock"></i></div>
                </div>
                <div class="stat-number" style="color:var(--warning);"><?php echo $total_pending; ?></div>
                <span class="stat-change down"><i class="fas fa-arrow-down"></i> Needs attention</span>
            </div>

            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Confirmed</span>
                    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                </div>
                <div class="stat-number"><?php echo $total_confirmed; ?></div>
                <span class="stat-change up"><i class="fas fa-arrow-up"></i> Confirmed</span>
            </div>

            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Total Designs</span>
                    <div class="stat-icon"><i class="fas fa-palette"></i></div>
                </div>
                <div class="stat-number"><?php echo $total_designs; ?></div>
                <span class="stat-change up"><i class="fas fa-arrow-up"></i> In gallery</span>
            </div>

            <div class="stat-card today-bookings-card" onclick="toggleCalendar()">
                <div class="stat-top">
                    <span class="stat-label">Today's Schedule</span>
                    <div class="stat-icon"><i class="fas fa-calendar-day"></i></div>
                </div>
                <div class="stat-number"><?php echo $today_bookings_count; ?></div>
                <span class="stat-change" style="color:var(--text-secondary);">
                    <i class="fas fa-calendar"></i> <?php echo date('d M Y'); ?>
                </span>
            </div>
        </div>

        <!-- ===== PENDING BOOKINGS SECTION ===== -->
        <div class="pending-bookings-section" id="pendingBookingsSection">
            <div class="pending-wrapper">
                <div class="pending-header">
                    <h3><i class="fas fa-clock"></i> Pending Bookings (<?php echo $total_pending; ?>)</h3>
                    <button class="close-pending" onclick="togglePendingBookings()">
                        <i class="fas fa-times"></i> Close
                    </button>
                </div>
                <?php if ($total_pending > 0): ?>
                <div class="pending-grid">
                    <?php foreach ($pending_bookings as $booking): ?>
                    <div class="pending-item">
                        <div class="pending-customer">
                            <i class="fas fa-user" style="color:var(--gold);"></i>
                            <?php echo htmlspecialchars($booking['name'] ?? 'Unknown'); ?>
                        </div>
                        <div class="pending-details">
                            <i class="fas fa-calendar-alt"></i> <?php echo htmlspecialchars($booking['event_date'] ?? 'N/A'); ?>
                        </div>
                        <div class="pending-details">
                            <i class="fas fa-tag"></i> <?php echo htmlspecialchars($booking['item_name'] ?? 'N/A'); ?>
                        </div>
                        <div class="pending-details">
                            <i class="fas fa-phone"></i> <?php echo htmlspecialchars($booking['phone'] ?? 'N/A'); ?>
                        </div>
                        <div class="pending-actions">
                            <a href="admin_dashboard.php?accept_booking=1&id=<?php echo $booking['id']; ?>" class="btn-accept" onclick="return confirm('Accept this booking?')">
                                <i class="fas fa-check"></i> Accept
                            </a>
                            <a href="admin_dashboard.php?cancel_booking=1&id=<?php echo $booking['id']; ?>" class="btn-cancel" onclick="return confirm('Cancel this booking?')">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="no-pending">
                    <i class="fas fa-check-circle" style="color:var(--success);"></i>
                    No pending bookings! All caught up.
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ===== CALENDAR SECTION - PROFESSIONAL ===== -->
        <div class="calendar-section" id="calendarSection">
            <div class="calendar-wrapper">
                <div class="calendar-header">
                    <h3><i class="fas fa-calendar-alt"></i> Booking Calendar</h3>
                    <div class="calendar-actions">
                        <div class="calendar-legend">
                            <span><span class="dot pending"></span> Pending</span>
                            <span><span class="dot confirmed"></span> Confirmed</span>
                            <span><span class="dot completed"></span> Completed</span>
                            <span><span class="dot cancelled"></span> Cancelled</span>
                        </div>
                        <button class="close-calendar" onclick="toggleCalendar()">
                            <i class="fas fa-times"></i> Close
                        </button>
                    </div>
                </div>
                <div id="calendar"></div>
            </div>
        </div>

        <!-- ===== TODAY'S BOOKINGS LIST ===== -->
        <?php if ($today_bookings_count > 0): ?>
        <div class="today-bookings-list">
            <div class="bookings-container">
                <h4><i class="fas fa-clock"></i> Today's Bookings (<?php echo $today_bookings_count; ?>)</h4>
                <div class="bookings-grid">
                    <?php foreach ($today_schedule as $schedule): 
                        $status = strtolower($schedule['status'] ?? 'pending');
                        $status_colors = [
                            'pending' => 'var(--status-pending-bg)',
                            'confirmed' => 'var(--status-confirmed-bg)',
                            'completed' => 'var(--status-completed-bg)',
                            'cancelled' => 'var(--status-cancelled-bg)'
                        ];
                        $bg = $status_colors[$status] ?? 'var(--bg-tertiary)';
                    ?>
                    <div class="booking-item" style="background:<?php echo $bg; ?>;">
                        <div class="customer-name"><?php echo htmlspecialchars($schedule['name'] ?? 'Unknown'); ?></div>
                        <div class="booking-time">
                            <i class="fas fa-clock"></i> <?php echo date('h:i A', strtotime($schedule['booking_date'] ?? 'now')); ?>
                        </div>
                        <div>
                            <span class="booking-status <?php echo $status; ?>"><?php echo htmlspecialchars($schedule['status'] ?? 'Pending'); ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ===== PENDING TESTIMONIALS ===== -->
        <div class="testimonials-section">
            <div class="testimonials-header">
                <h3><i class="fas fa-star"></i> Pending Testimonials <span class="pending-count"><?php echo $total_pending_testimonials; ?></span></h3>
                <span style="font-size:12px;color:var(--text-secondary);">
                    <i class="fas fa-clock"></i> Approve or reject customer feedback
                </span>
            </div>
            <div class="testimonials-list">
                <?php if ($total_pending_testimonials > 0): ?>
                    <?php 
                    mysqli_data_seek($pending_result, 0);
                    while($row = mysqli_fetch_assoc($pending_result)): 
                        $name = !empty($row['name']) ? htmlspecialchars($row['name']) : 'Anonymous User';
                        $email = !empty($row['email']) ? htmlspecialchars($row['email']) : 'No email provided';
                        $comment = !empty($row['comment']) ? htmlspecialchars(substr($row['comment'], 0, 100)) : 'No comment provided';
                        $avatar_letter = strtoupper(substr($name, 0, 1));
                    ?>
                    <div class="testimonial-item">
                        <div class="testimonial-avatar"><?php echo $avatar_letter; ?></div>
                        <div class="testimonial-content">
                            <div class="testimonial-name">
                                <?php echo $name; ?>
                                <span class="testimonial-email">• <?php echo $email; ?></span>
                            </div>
                            <div class="testimonial-text">
                                <i class="fas fa-star"></i><i class="fas fa-star"></i>
                                <i class="fas fa-star"></i><i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <?php echo $comment; ?>
                                <?php if (strlen($row['comment']) > 100): ?>...<?php endif; ?>
                            </div>
                        </div>
                        <div class="testimonial-actions">
                            <a href="admin_dashboard.php?approve_testimonial=1&id=<?php echo $row['id']; ?>" class="btn-approve">
                                <i class="fas fa-check"></i> Approve
                            </a>
                            <a href="admin_dashboard.php?delete_testimonial=1&id=<?php echo $row['id']; ?>" class="btn-reject" onclick="return confirm('Delete this testimonial?')">
                                <i class="fas fa-times"></i> Delete
                            </a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-testimonials">
                        <i class="fas fa-check-circle" style="color:var(--success);"></i>
                        No pending testimonials! All approved.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ===== CHARTS ROW ===== -->
        <div class="charts-row">
            <div class="chart-box">
                <div class="chart-header">
                    <h3><i class="fas fa-chart-line"></i> Monthly Bookings</h3>
                </div>
                <div class="chart-wrapper">
                    <canvas id="monthlyChart"></canvas>
                </div>
            </div>
            <div class="chart-box">
                <div class="chart-header">
                    <h3><i class="fas fa-wallet"></i> Financial Summary</h3>
                </div>
                <div class="summary-grid">
                    <div class="summary-item">
                        <div class="label">Income</div>
                        <div class="amount">LKR <?php echo number_format($total_income, 2); ?></div>
                        <span class="change up"><i class="fas fa-arrow-up"></i> 15%</span>
                        <div class="sub-text">This month</div>
                    </div>
                    <div class="summary-item">
                        <div class="label">Expenses</div>
                        <div class="amount">LKR <?php echo number_format($total_expense, 2); ?></div>
                        <span class="change down"><i class="fas fa-arrow-down"></i> 23%</span>
                        <div class="sub-text">This month</div>
                    </div>
                    <div class="summary-item profit">
                        <div class="label">Net Profit</div>
                        <div class="amount">LKR <?php echo number_format($total_profit, 2); ?></div>
                        <span class="change up"><i class="fas fa-arrow-up"></i> 12%</span>
                        <div class="sub-text">This month</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== RECENT BOOKINGS TABLE ===== -->
        <div class="table-wrapper">
            <div class="table-header">
                <h3><i class="fas fa-list"></i> Recent Bookings</h3>
                <div style="display:flex;gap:8px;">
                    <a href="admin_bookings.php" class="export-btn" style="background:rgba(108,92,231,0.15);border-color:rgba(108,92,231,0.2);">
                        <i class="fas fa-arrow-right"></i> View All
                    </a>
                </div>
            </div>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer</th>
                            <th>Item</th>
                            <th>Event Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $q_recent = mysqli_query($conn, "SELECT * FROM bookings ORDER BY id DESC LIMIT 6");
                        $counter = 1;
                        while($row = mysqli_fetch_assoc($q_recent)): 
                            $status = strtolower($row['status'] ?? 'pending');
                        ?>
                        <tr>
                            <td><?php echo $counter++; ?></td>
                            <td><strong><?php echo htmlspecialchars($row['name'] ?? 'Unknown'); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['item_name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($row['event_date'] ?? 'N/A'); ?></td>
                            <td><span class="status-badge <?php echo $status; ?>"><?php echo htmlspecialchars($row['status'] ?? 'Pending'); ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- ============================================================
    CHATBOT - FULL WIDTH BOTTOM TO TOP (BLUE THEME)
    ============================================================ -->
    
    <!-- Chatbot Toggle Button -->
    <button class="chatbot-toggle" id="chatbotToggle" onclick="toggleChatbot()">
        <i class="fas fa-robot"></i>
        <span class="chat-notif">1</span>
    </button>

    <!-- Chatbot Window - Full Width Bottom to Top -->
    <div class="chatbot-window" id="chatbotWindow">
        <!-- Drag Handle -->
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
                • "top design" - Top designs<br>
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

    <script>
        // ============================================================
        // CHATBOT LOGIC - FULL WIDTH BOTTOM TO TOP
        // ============================================================
        
        // Drag to minimize/maximize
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
        // MONTHLY CHART
        // ============================================================
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('monthlyChart').getContext('2d');
            const monthlyLabels = <?php echo json_encode($month_labels); ?>;
            const monthlyValues = <?php echo json_encode($monthly_data); ?>;

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: monthlyLabels,
                    datasets: [{
                        label: 'Bookings',
                        data: monthlyValues,
                        backgroundColor: [
                            'rgba(108,92,231,0.7)',
                            'rgba(108,92,231,0.7)',
                            'rgba(108,92,231,0.7)',
                            'rgba(108,92,231,0.7)',
                            'rgba(108,92,231,0.7)',
                            'rgba(108,92,231,0.7)'
                        ],
                        borderColor: '#6c5ce7',
                        borderWidth: 2,
                        borderRadius: 6,
                        barPercentage: 0.6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: 'rgba(26,32,53,0.9)',
                            titleFont: { family: 'Poppins', size: 13 },
                            bodyFont: { family: 'Poppins', size: 12 },
                            padding: 12,
                            cornerRadius: 8,
                            callbacks: {
                                label: function(context) {
                                    return '📊 ' + context.parsed.y + ' bookings';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(0,0,0,0.05)', drawBorder: false },
                            ticks: { font: { family: 'Poppins', size: 11 }, stepSize: 1 }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { font: { family: 'Poppins', size: 11, weight: '600' } }
                        }
                    },
                    animation: { duration: 1000, easing: 'easeInOutQuart' }
                }
            });
        });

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
        // NOTIFICATIONS
        // ============================================================
        function toggleNotifications(event) {
            event.stopPropagation();
            const dropdown = document.getElementById('notificationDropdown');
            dropdown.classList.toggle('open');
        }

        document.addEventListener('click', function(event) {
            const wrapper = document.querySelector('.notification-wrapper');
            if (wrapper && !wrapper.contains(event.target)) {
                const dropdown = document.getElementById('notificationDropdown');
                if (dropdown) dropdown.classList.remove('open');
            }
        });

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
            
            fetch('admin_dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'toggle_dark_mode=1'
            })
            .then(response => response.json())
            .then(data => console.log('Dark mode toggled:', data.dark_mode))
            .catch(error => console.error('Error saving dark mode:', error));
        }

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

        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'd') {
                e.preventDefault();
                toggleDarkMode();
            }
        });

        // ============================================================
        // PENDING BOOKINGS TOGGLE
        // ============================================================
        function togglePendingBookings() {
            const section = document.getElementById('pendingBookingsSection');
            if (section.style.display === 'none' || section.style.display === '') {
                section.style.display = 'block';
                section.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } else {
                section.style.display = 'none';
            }
        }

        // ============================================================
        // CALENDAR TOGGLE
        // ============================================================
        let calendarInstance = null;

        function toggleCalendar() {
            const section = document.getElementById('calendarSection');
            if (section.style.display === 'none' || section.style.display === '') {
                section.style.display = 'block';
                section.scrollIntoView({ behavior: 'smooth', block: 'start' });
                if (!calendarInstance) {
                    initCalendar();
                }
            } else {
                section.style.display = 'none';
            }
        }

        // ============================================================
        // INITIALIZE CALENDAR - PROFESSIONAL
        // ============================================================
        function initCalendar() {
            const calendarEl = document.getElementById('calendar');
            if (!calendarEl) return;

            const events = <?php 
                $events_data = [];
                foreach($calendar_events as $ev) {
                    $status = strtolower($ev['status'] ?? 'pending');
                    $colors = [
                        'pending' => '#f9ca24',
                        'confirmed' => '#6c5ce7',
                        'completed' => '#00b894',
                        'cancelled' => '#e17055'
                    ];
                    $class_names = [
                        'pending' => 'pending-event',
                        'confirmed' => 'confirmed-event',
                        'completed' => 'completed-event',
                        'cancelled' => 'cancelled-event'
                    ];
                    $events_data[] = [
                        'id' => $ev['id'],
                        'title' => $ev['name'] ?? 'Unknown',
                        'start' => $ev['booking_date'],
                        'color' => $colors[$status] ?? '#6c5ce7',
                        'className' => $class_names[$status] ?? 'pending-event',
                        'extendedProps' => [
                            'status' => ucfirst($status),
                            'booking_id' => $ev['id']
                        ]
                    ];
                }
                echo json_encode($events_data);
            ?>;

            calendarInstance = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek'
                },
                events: events,
                height: 320,
                themeSystem: 'standard',
                dayMaxEvents: 2,
                moreLinkClick: 'popover',
                eventDidMount: function(info) {
                    const el = info.el;
                    const title = info.event.title;
                    const status = info.event.extendedProps.status || 'Pending';
                    const bookingId = info.event.extendedProps.booking_id || '';
                    el.setAttribute('title', '📅 ' + title + '\nStatus: ' + status + '\nID: #' + bookingId);
                    el.style.cursor = 'pointer';
                },
                eventClick: function(info) {
                    const title = info.event.title;
                    const status = info.event.extendedProps.status || 'Pending';
                    const bookingId = info.event.extendedProps.booking_id || '';
                    alert('📅 Booking Details:\n\n👤 Customer: ' + title + '\n📌 Status: ' + status + '\n🆔 ID: #' + bookingId);
                },
                viewDidMount: function() {
                    setTimeout(function() {
                        document.querySelectorAll('.fc-day-today').forEach(function(el) {
                            el.style.background = 'rgba(108,92,231,0.08)';
                            el.style.borderRadius = '8px';
                            el.style.border = '2px solid #6c5ce7';
                        });
                    }, 100);
                }
            });

            calendarInstance.render();
        }

        // Auto show pending bookings if there are any
        <?php if ($total_pending > 0): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const section = document.getElementById('pendingBookingsSection');
            if (section) {
                section.style.display = 'block';
            }
        });
        <?php endif; ?>
    </script>

</body>
</html>