<?php
session_start();
include 'db_connect.php';
include 'dark_mode_helper.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// ============================================================
// CHATBOT - Check if chatbot_messages table exists
// ============================================================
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
function safeQuery($conn, $query, $default = 0) {
    $result = mysqli_query($conn, $query);
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return $row['total'] ?? $default;
    }
    return $default;
}

// --- Get all bookings with pagination ---
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// --- Search and filter ---
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$status_filter = isset($_GET['status_filter']) ? mysqli_real_escape_string($conn, $_GET['status_filter']) : '';

$where_clause = "WHERE 1=1";
if (!empty($search)) {
    $where_clause .= " AND (name LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%' OR item_name LIKE '%$search%')";
}
if (!empty($status_filter) && $status_filter != 'all') {
    $where_clause .= " AND status = '$status_filter'";
}

// --- Get total count for pagination ---
$count_query = "SELECT COUNT(*) as total FROM bookings $where_clause";
$count_result = mysqli_query($conn, $count_query);
$total_count = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_count / $limit);

// --- Get bookings ---
$query = "SELECT * FROM bookings $where_clause ORDER BY event_date DESC LIMIT $offset, $limit";
$result = mysqli_query($conn, $query);
$total_bookings_list = mysqli_num_rows($result);

// --- Stats ---
$total_bookings = safeQuery($conn, "SELECT COUNT(*) as total FROM bookings");
$total_pending = safeQuery($conn, "SELECT COUNT(*) as total FROM bookings WHERE status = 'Pending'");
$total_confirmed = safeQuery($conn, "SELECT COUNT(*) as total FROM bookings WHERE status = 'Confirmed'");
$total_completed = safeQuery($conn, "SELECT COUNT(*) as total FROM bookings WHERE status = 'Completed'");
$total_cancelled = safeQuery($conn, "SELECT COUNT(*) as total FROM bookings WHERE status = 'Cancelled'");

// --- Unread messages count ---
$table_check_msg = mysqli_query($conn, "SHOW TABLES LIKE 'messages'");
$messages_exists = mysqli_num_rows($table_check_msg) > 0;
$total_unread = 0;
if ($messages_exists) {
    $q_msg = mysqli_query($conn, "SELECT COUNT(*) as total FROM messages WHERE status = 'unread'");
    if ($q_msg) {
        $total_unread = mysqli_fetch_assoc($q_msg)['total'];
    }
}

// --- Stat counts for cards ---
$stats_query = mysqli_query($conn, "SELECT status, COUNT(*) as count FROM bookings GROUP BY status");
$approved = 0;
$pending = 0;
$cancelled = 0;
$completed = 0;
$confirmed = 0;

while($row = mysqli_fetch_assoc($stats_query)) {
    if($row['status'] == 'Approved') $approved = $row['count'];
    if($row['status'] == 'Pending') $pending = $row['count'];
    if($row['status'] == 'Cancelled') $cancelled = $row['count'];
    if($row['status'] == 'Completed') $completed = $row['count'];
    if($row['status'] == 'Confirmed') $confirmed = $row['count'];
}

// --- Handle status update ---
if (isset($_GET['action']) && isset($_GET['id']) && isset($_GET['status'])) {
    $id = (int)$_GET['id'];
    $status = mysqli_real_escape_string($conn, $_GET['status']);
    $valid_statuses = ['Pending', 'Approved', 'Confirmed', 'Completed', 'Cancelled'];
    
    if (in_array($status, $valid_statuses)) {
        $update_query = "UPDATE bookings SET status = '$status' WHERE id = $id";
        if (mysqli_query($conn, $update_query)) {
            $type = ($status == 'Approved' || $status == 'Confirmed' || $status == 'Completed') ? 'booking' : 'system';
            $message = "Booking #$id status updated to $status";
            $link = 'admin_bookings.php';
            $notify_query = "INSERT INTO notifications (type, message, link, is_read) VALUES ('$type', '$message', '$link', 0)";
            mysqli_query($conn, $notify_query);
            header("Location: admin_bookings.php?success=1");
            exit();
        } else {
            header("Location: admin_bookings.php?error=1");
            exit();
        }
    }
}

// --- Handle delete booking ---
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $delete_query = "DELETE FROM bookings WHERE id = $id";
    if (mysqli_query($conn, $delete_query)) {
        header("Location: admin_bookings.php?deleted=1");
        exit();
    }
}

// --- Get status counts for filter badges ---
$status_counts = [];
$status_query = mysqli_query($conn, "SELECT status, COUNT(*) as count FROM bookings GROUP BY status");
while($row = mysqli_fetch_assoc($status_query)) {
    $status_counts[$row['status']] = $row['count'];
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
    <title>Manage Bookings | EverGlow.lk Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        /* ============================================================
           LIGHT MODE VARIABLES (Default)
           ============================================================ */
        :root {
            /* Backgrounds */
            --bg-primary: #f5f6fa;
            --bg-secondary: #ffffff;
            --bg-tertiary: #f0f2f5;
            --bg-hover: rgba(108, 92, 231, 0.05);
            
            /* Text */
            --text-primary: #2c3e50;
            --text-secondary: #7f8c8d;
            --text-muted: #bdc3c7;
            --text-white: #ffffff;
            
            /* Borders */
            --border-color: rgba(0,0,0,0.06);
            --border-hover: rgba(0,0,0,0.1);
            
            /* Shadows */
            --shadow-color: rgba(0,0,0,0.06);
            --shadow-hover: rgba(0,0,0,0.1);
            
            /* Cards */
            --card-bg: #ffffff;
            
            /* Sidebar */
            --sidebar-bg: #1a2035;
            --sidebar-text: rgba(255,255,255,0.6);
            --sidebar-active: #6c5ce7;
            --sidebar-hover: rgba(108, 92, 231, 0.1);
            
            /* Status - Light Mode */
            --status-pending-bg: #fff3cd;
            --status-pending-text: #856404;
            --status-confirmed-bg: #d1ecf1;
            --status-confirmed-text: #0c5460;
            --status-completed-bg: #d4edda;
            --status-completed-text: #155724;
            --status-cancelled-bg: #f8d7da;
            --status-cancelled-text: #721c24;
            
            /* Colors */
            --gold: #f9ca24;
            --gold-dark: #f0932b;
            --success: #00b894;
            --warning: #f9ca24;
            --danger: #e17055;
            --purple: #6c5ce7;
            --purple-light: #a29bfe;
            
            /* Chatbot Colors */
            --chatbot-blue: #2563eb;
            --chatbot-blue-light: #3b82f6;
            --chatbot-blue-dark: #1d4ed8;
            --chatbot-blue-bg: rgba(37, 99, 235, 0.08);
            
            /* Radius & Transitions */
            --radius: 12px;
            --transition: all 0.3s ease;
        }

        /* ============================================================
           DARK MODE VARIABLES
           ============================================================ */
        [data-theme="dark"] {
            /* Backgrounds */
            --bg-primary: #0a0e1a;
            --bg-secondary: #141b2d;
            --bg-tertiary: #1a2238;
            --bg-hover: rgba(108, 92, 231, 0.15);
            
            /* Text */
            --text-primary: #e8e8e8;
            --text-secondary: #a0aec0;
            --text-muted: #4a5568;
            --text-white: #ffffff;
            
            /* Borders */
            --border-color: rgba(255,255,255,0.06);
            --border-hover: rgba(255,255,255,0.12);
            
            /* Shadows */
            --shadow-color: rgba(0,0,0,0.3);
            --shadow-hover: rgba(0,0,0,0.5);
            
            /* Cards */
            --card-bg: #141b2d;
            
            /* Sidebar */
            --sidebar-bg: #0a0e1a;
            --sidebar-text: rgba(255,255,255,0.5);
            --sidebar-active: #8c7cf7;
            --sidebar-hover: rgba(108, 92, 231, 0.2);
            
            /* Status - Dark Mode */
            --status-pending-bg: #2d2410;
            --status-pending-text: #f9ca24;
            --status-confirmed-bg: #0d2a33;
            --status-confirmed-text: #5bc0de;
            --status-completed-bg: #0d2a1a;
            --status-completed-text: #5cb85c;
            --status-cancelled-bg: #2a0d0d;
            --status-cancelled-text: #d9534f;
            
            /* Colors - Dark Mode */
            --gold: #f9ca24;
            --gold-dark: #f0932b;
            --success: #00d2a0;
            --warning: #f9ca24;
            --danger: #ff6b6b;
            --purple: #8c7cf7;
            --purple-light: #b8a8ff;
            
            /* Chatbot Colors - Dark Mode */
            --chatbot-blue: #3b82f6;
            --chatbot-blue-light: #60a5fa;
            --chatbot-blue-dark: #2563eb;
            --chatbot-blue-bg: rgba(59, 130, 246, 0.15);
        }

        /* ============================================================
           BASE STYLES
           ============================================================ */
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            display: flex;
            min-height: 100vh;
            transition: background 0.3s ease, color 0.3s ease;
        }

        /* ============================================================
           SIDEBAR
           ============================================================ */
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

        /* ============================================================
           MAIN CONTENT
           ============================================================ */
        .main-content {
            margin-left: 260px;
            padding: 30px 35px 50px;
            flex: 1;
            min-height: 100vh;
            background: var(--bg-primary);
            transition: background 0.3s ease;
        }

        /* ============================================================
           TOP BAR
           ============================================================ */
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

        /* ============================================================
           DARK MODE TOGGLE BUTTON
           ============================================================ */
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

        .dark-mode-toggle .toggle-icon {
            font-size: 16px;
            transition: var(--transition);
        }

        .dark-mode-toggle .toggle-label {
            font-weight: 500;
        }

        /* ============================================================
           STATS CARDS
           ============================================================ */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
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
            cursor: pointer;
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
        .stat-card:nth-child(4)::before { background: linear-gradient(90deg, #fd79a8, var(--danger)); }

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
        .stat-card:nth-child(4) .stat-icon { background: rgba(253, 121, 168, 0.1); color: #fd79a8; }

        .stat-number {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .stat-change {
            font-size: 12px;
            font-weight: 600;
        }
        .stat-change.up { color: var(--success); }
        .stat-change.down { color: var(--danger); }

        /* ============================================================
           FILTER BAR
           ============================================================ */
        .filter-bar {
            background: var(--bg-secondary);
            border-radius: var(--radius);
            padding: 16px 24px;
            margin-bottom: 24px;
            box-shadow: 0 2px 12px var(--shadow-color);
            border: 1px solid var(--border-color);
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
            justify-content: space-between;
            transition: background 0.3s ease, border-color 0.3s ease;
        }

        .filter-bar .filter-left {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }

        .filter-bar .filter-left .filter-label {
            font-size: 12px;
            font-weight: 600;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .filter-bar .filter-left .filter-btn {
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            transition: var(--transition);
            border: 1px solid var(--border-color);
            color: var(--text-secondary);
            background: transparent;
        }

        .filter-bar .filter-left .filter-btn:hover {
            background: var(--bg-hover);
            border-color: var(--purple);
            color: var(--purple);
        }

        .filter-bar .filter-left .filter-btn.active {
            background: var(--purple);
            color: #fff;
            border-color: var(--purple);
        }

        .filter-bar .filter-left .filter-btn .count {
            background: rgba(255,255,255,0.2);
            padding: 0 8px;
            border-radius: 10px;
            font-size: 10px;
            margin-left: 4px;
        }

        .filter-bar .filter-left .filter-btn.active .count {
            background: rgba(255,255,255,0.25);
        }

        .filter-bar .filter-right {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }

        .filter-bar .search-box {
            display: flex;
            align-items: center;
            background: var(--bg-tertiary);
            border-radius: 8px;
            padding: 4px 12px;
            border: 1px solid var(--border-color);
            transition: var(--transition);
        }

        .filter-bar .search-box:focus-within {
            border-color: var(--purple);
            box-shadow: 0 0 0 3px rgba(108,92,231,0.1);
        }

        .filter-bar .search-box input {
            border: none;
            background: transparent;
            padding: 8px 8px;
            font-size: 13px;
            outline: none;
            font-family: 'Poppins', sans-serif;
            color: var(--text-primary);
            width: 200px;
        }

        .filter-bar .search-box input::placeholder {
            color: var(--text-secondary);
        }

        .filter-bar .search-box button {
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
            padding: 6px;
            transition: var(--transition);
        }

        .filter-bar .search-box button:hover {
            color: var(--purple);
        }

        /* ============================================================
           TABLE
           ============================================================ */
        .table-wrapper {
            background: var(--bg-secondary);
            border-radius: var(--radius);
            box-shadow: 0 2px 12px var(--shadow-color);
            border: 1px solid var(--border-color);
            overflow: hidden;
            animation: fadeIn 0.5s ease;
            transition: background 0.3s ease, border-color 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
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
        .table-header h3 i {
            color: var(--gold);
            margin-right: 8px;
        }

        .table-header .header-actions {
            display: flex;
            gap: 8px;
        }

        .btn-refresh {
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
            cursor: pointer;
            transition: var(--transition);
            font-family: 'Poppins', sans-serif;
        }

        .btn-refresh:hover {
            background: var(--purple);
            color: #fff;
            border-color: var(--purple);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(108,92,231,0.3);
        }

        .table-scroll {
            overflow-x: auto;
            max-height: 500px;
            overflow-y: auto;
        }

        .table-scroll::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        .table-scroll::-webkit-scrollbar-thumb {
            background: var(--text-muted);
            border-radius: 4px;
        }

        .bookings-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px;
        }

        .bookings-table thead {
            background: var(--bg-tertiary);
            position: sticky;
            top: 0;
            z-index: 5;
        }

        .bookings-table th {
            padding: 12px 20px;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
            color: var(--text-secondary);
            font-weight: 700;
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--border-color);
        }

        .bookings-table th i {
            color: var(--gold);
            margin-right: 6px;
        }

        .bookings-table td {
            padding: 12px 20px;
            font-size: 13px;
            color: var(--text-primary);
            border-bottom: 1px solid var(--border-color);
        }

        .bookings-table tbody tr {
            transition: var(--transition);
        }

        .bookings-table tbody tr:hover {
            background: var(--bg-hover);
        }

        .bookings-table tbody tr:last-child {
            border-bottom: none;
        }

        .customer-info {
            display: flex;
            flex-direction: column;
        }
        .customer-name { font-weight: 600; color: var(--text-primary); }
        .customer-email { color: var(--text-secondary); font-size: 11px; }

        /* ============================================================
           STATUS BADGE
           ============================================================ */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            transition: var(--transition);
        }
        .status-badge:hover { transform: scale(1.05); }

        .status-badge.pending {
            background: var(--status-pending-bg);
            color: var(--status-pending-text);
        }
        .status-badge.approved {
            background: var(--status-completed-bg);
            color: var(--status-completed-text);
        }
        .status-badge.confirmed {
            background: var(--status-confirmed-bg);
            color: var(--status-confirmed-text);
        }
        .status-badge.completed {
            background: var(--status-completed-bg);
            color: var(--status-completed-text);
        }
        .status-badge.cancelled {
            background: var(--status-cancelled-bg);
            color: var(--status-cancelled-text);
        }

        /* ============================================================
           ACTION BUTTONS
           ============================================================ */
        .action-buttons {
            display: flex;
            gap: 4px;
            flex-wrap: wrap;
        }

        .btn-action {
            padding: 4px 10px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-family: 'Poppins', sans-serif;
        }

        .btn-approve {
            background: rgba(0, 184, 148, 0.1);
            color: var(--success);
            border: 1px solid rgba(0, 184, 148, 0.15);
        }
        .btn-approve:hover {
            background: var(--success);
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,184,148,0.3);
        }

        .btn-confirm {
            background: rgba(108, 92, 231, 0.1);
            color: var(--purple);
            border: 1px solid rgba(108, 92, 231, 0.15);
        }
        .btn-confirm:hover {
            background: var(--purple);
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(108,92,231,0.3);
        }

        .btn-cancel {
            background: rgba(231, 76, 60, 0.1);
            color: var(--danger);
            border: 1px solid rgba(231, 76, 60, 0.15);
        }
        .btn-cancel:hover {
            background: var(--danger);
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(231,76,60,0.3);
        }

        .btn-complete {
            background: rgba(249, 202, 36, 0.1);
            color: var(--gold);
            border: 1px solid rgba(249, 202, 36, 0.15);
        }
        .btn-complete:hover {
            background: var(--gold);
            color: #1a2035;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(249,202,36,0.3);
        }

        .btn-delete {
            background: rgba(231, 76, 60, 0.08);
            color: var(--danger);
            border: 1px solid rgba(231, 76, 60, 0.1);
        }
        .btn-delete:hover {
            background: var(--danger);
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(231,76,60,0.3);
        }

        /* ============================================================
           PAGINATION
           ============================================================ */
        .pagination-wrapper {
            padding: 16px 24px;
            background: var(--bg-tertiary);
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .pagination-wrapper .info {
            font-size: 12px;
            color: var(--text-secondary);
        }

        .pagination-wrapper .info i {
            color: var(--gold);
            margin-right: 4px;
        }

        .pagination {
            display: flex;
            gap: 4px;
            flex-wrap: wrap;
        }

        .pagination a, .pagination span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 36px;
            height: 36px;
            padding: 0 12px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            transition: var(--transition);
            color: var(--text-secondary);
            border: 1px solid transparent;
        }

        .pagination a:hover {
            background: var(--bg-hover);
            color: var(--purple);
            border-color: var(--border-color);
        }

        .pagination a.active {
            background: var(--purple);
            color: #fff;
            border-color: var(--purple);
        }

        .pagination a.disabled {
            opacity: 0.4;
            cursor: not-allowed;
            pointer-events: none;
        }

        /* ============================================================
           EMPTY STATE
           ============================================================ */
        .empty-state {
            text-align: center;
            padding: 60px 40px;
        }
        .empty-icon {
            font-size: 56px;
            color: var(--text-muted);
            margin-bottom: 16px;
        }
        .empty-state h3 {
            color: var(--text-primary);
            font-size: 20px;
            margin-bottom: 8px;
            font-weight: 700;
        }
        .empty-state p {
            color: var(--text-secondary);
            font-size: 14px;
        }

        /* ============================================================
           TOAST NOTIFICATION
           ============================================================ */
        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 16px 24px;
            border-radius: var(--radius);
            background: var(--bg-secondary);
            box-shadow: 0 8px 30px var(--shadow-hover);
            border-left: 4px solid var(--success);
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 999;
            animation: slideIn 0.3s ease;
            transform: translateX(120%);
            transition: transform 0.3s ease;
            border: 1px solid var(--border-color);
        }

        .toast.show {
            transform: translateX(0);
        }

        .toast.success { border-left-color: var(--success); }
        .toast.error { border-left-color: var(--danger); }

        .toast .toast-icon { font-size: 20px; }
        .toast.success .toast-icon { color: var(--success); }
        .toast.error .toast-icon { color: var(--danger); }

        .toast .toast-close {
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
            font-size: 16px;
            transition: var(--transition);
        }

        .toast .toast-close:hover {
            color: var(--text-primary);
        }

        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        /* ============================================================
           CHATBOT - BOTTOM TO TOP (BLUE THEME)
           ============================================================ */
        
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

        /* ============================================================
           RESPONSIVE
           ============================================================ */
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 992px) {
            .sidebar {
                width: 220px;
                transform: translateX(-100%);
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                padding: 24px 20px;
            }

            .menu-toggle {
                display: block !important;
            }

            .filter-bar {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-bar .filter-right {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-bar .search-box input {
                width: 100%;
            }
            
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

        .sidebar-overlay.active {
            display: block;
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 12px;
            }

            .stat-number {
                font-size: 24px;
            }

            .top-bar {
                flex-direction: column;
                align-items: flex-start;
            }

            .top-bar .user-info {
                width: 100%;
                justify-content: space-between;
            }

            .table-scroll {
                max-height: 350px;
            }

            .bookings-table th,
            .bookings-table td {
                padding: 10px 14px;
                font-size: 12px;
            }

            .pagination-wrapper {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }
            
            .chatbot-window { max-height: 85vh; }
            .chatbot-window.open { height: 85vh; }
            .chatbot-quick-actions { gap: 4px; padding: 6px 12px 10px; }
            .chatbot-quick-actions button { font-size: 9px; padding: 3px 10px; }
            .chatbot-toggle { display: flex; }
            .sidebar .chatbot-sidebar-btn { display: none; }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .stat-card {
                padding: 16px 18px;
            }

            .stat-number {
                font-size: 22px;
            }

            .table-header {
                flex-direction: column;
                align-items: stretch;
            }

            .main-content {
                padding: 16px 12px;
            }

            .table-scroll {
                max-height: 280px;
            }

            .bookings-table th,
            .bookings-table td {
                padding: 8px 10px;
                font-size: 11px;
            }

            .filter-bar {
                padding: 12px 16px;
            }

            .filter-bar .filter-left .filter-btn {
                padding: 4px 12px;
                font-size: 11px;
            }
            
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
            <a href="admin_dashboard.php">
                <i class="fas fa-th-large"></i> Dashboard
            </a>
            <a href="admin_bookings.php" class="active">
                <i class="fas fa-calendar-check"></i> Bookings
                <?php if ($total_pending > 0): ?>
                    <span class="badge"><?php echo $total_pending; ?></span>
                <?php endif; ?>
            </a>
            <a href="add_image.php">
                <i class="fas fa-images"></i> Add Design
            </a>
            <a href="manage_gallery.php">
                <i class="fas fa-folder"></i> Gallery
            </a>
        </div>

        <div class="nav-section">
            <div class="section-title">Management</div>
            <a href="messages.php">
                <i class="fas fa-envelope"></i> Messages
                <?php if ($total_unread > 0): ?>
                    <span class="badge"><?php echo $total_unread; ?></span>
                <?php endif; ?>
            </a>
            <a href="settings.php">
                <i class="fas fa-cog"></i> Settings
            </a>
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
            <a href="logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </nav>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="main-content">

        <!-- Toast Notification -->
        <?php if (isset($_GET['success'])): ?>
        <div class="toast success show" id="toast">
            <span class="toast-icon"><i class="fas fa-check-circle"></i></span>
            <span>Booking status updated successfully!</span>
            <button class="toast-close" onclick="closeToast()"><i class="fas fa-times"></i></button>
        </div>
        <?php endif; ?>

        <?php if (isset($_GET['deleted'])): ?>
        <div class="toast show" id="toast" style="border-left-color:var(--danger);">
            <span class="toast-icon" style="color:var(--danger);"><i class="fas fa-trash"></i></span>
            <span>Booking deleted successfully!</span>
            <button class="toast-close" onclick="closeToast()"><i class="fas fa-times"></i></button>
        </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
        <div class="toast show" id="toast" style="border-left-color:var(--danger);">
            <span class="toast-icon" style="color:var(--danger);"><i class="fas fa-exclamation-circle"></i></span>
            <span>Failed to update booking status!</span>
            <button class="toast-close" onclick="closeToast()"><i class="fas fa-times"></i></button>
        </div>
        <?php endif; ?>

        <!-- Top Bar -->
        <div class="top-bar">
            <div class="page-title">
                <h1>Manage Bookings</h1>
                <p>View and manage all customer bookings</p>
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
                <div class="avatar"><?php echo strtoupper(substr($_SESSION['admin_name'] ?? 'A', 0, 1)); ?></div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card" onclick="location.href='?status_filter=all'">
                <div class="stat-top">
                    <span class="stat-label">Total Bookings</span>
                    <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
                </div>
                <div class="stat-number"><?php echo $total_bookings; ?></div>
                <span class="stat-change up"><i class="fas fa-arrow-up"></i> All time</span>
            </div>

            <div class="stat-card" onclick="location.href='?status_filter=Approved'">
                <div class="stat-top">
                    <span class="stat-label">Approved</span>
                    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                </div>
                <div class="stat-number"><?php echo $approved + $confirmed; ?></div>
                <span class="stat-change up"><i class="fas fa-arrow-up"></i> Confirmed</span>
            </div>

            <div class="stat-card" onclick="location.href='?status_filter=Pending'">
                <div class="stat-top">
                    <span class="stat-label">Pending</span>
                    <div class="stat-icon"><i class="fas fa-clock"></i></div>
                </div>
                <div class="stat-number"><?php echo $pending; ?></div>
                <?php if ($pending > 0): ?>
                    <span class="stat-change down"><i class="fas fa-arrow-down"></i> Needs attention</span>
                <?php else: ?>
                    <span class="stat-change up"><i class="fas fa-check"></i> All clear</span>
                <?php endif; ?>
            </div>

            <div class="stat-card" onclick="location.href='?status_filter=Completed'">
                <div class="stat-top">
                    <span class="stat-label">Completed</span>
                    <div class="stat-icon"><i class="fas fa-check-double"></i></div>
                </div>
                <div class="stat-number"><?php echo $completed; ?></div>
                <span class="stat-change up"><i class="fas fa-arrow-up"></i> Done</span>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar">
            <div class="filter-left">
                <span class="filter-label"><i class="fas fa-filter"></i> Filter:</span>
                <a href="?status_filter=all<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" class="filter-btn <?php echo empty($status_filter) || $status_filter == 'all' ? 'active' : ''; ?>">
                    All <span class="count"><?php echo $total_bookings; ?></span>
                </a>
                <a href="?status_filter=Pending<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" class="filter-btn <?php echo $status_filter == 'Pending' ? 'active' : ''; ?>">
                    Pending <span class="count"><?php echo $status_counts['Pending'] ?? 0; ?></span>
                </a>
                <a href="?status_filter=Approved<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" class="filter-btn <?php echo $status_filter == 'Approved' ? 'active' : ''; ?>">
                    Approved <span class="count"><?php echo $status_counts['Approved'] ?? 0; ?></span>
                </a>
                <a href="?status_filter=Confirmed<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" class="filter-btn <?php echo $status_filter == 'Confirmed' ? 'active' : ''; ?>">
                    Confirmed <span class="count"><?php echo $status_counts['Confirmed'] ?? 0; ?></span>
                </a>
                <a href="?status_filter=Completed<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" class="filter-btn <?php echo $status_filter == 'Completed' ? 'active' : ''; ?>">
                    Completed <span class="count"><?php echo $status_counts['Completed'] ?? 0; ?></span>
                </a>
                <a href="?status_filter=Cancelled<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" class="filter-btn <?php echo $status_filter == 'Cancelled' ? 'active' : ''; ?>">
                    Cancelled <span class="count"><?php echo $status_counts['Cancelled'] ?? 0; ?></span>
                </a>
            </div>
            <div class="filter-right">
                <form method="GET" class="search-box">
                    <input type="hidden" name="status_filter" value="<?php echo htmlspecialchars($status_filter); ?>">
                    <input type="text" name="search" placeholder="Search bookings..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit"><i class="fas fa-search"></i></button>
                </form>
            </div>
        </div>

        <!-- Bookings Table -->
        <div class="table-wrapper">
            <div class="table-header">
                <h3><i class="fas fa-list"></i> All Bookings</h3>
                <div class="header-actions">
                    <button class="btn-refresh" onclick="location.reload()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
            </div>

            <?php if ($total_bookings_list > 0): ?>
                <div class="table-scroll">
                    <table class="bookings-table">
                        <thead>
                            <tr>
                                <th><i class="fas fa-hashtag"></i> #</th>
                                <th><i class="fas fa-user"></i> Customer</th>
                                <th><i class="fas fa-phone"></i> Phone</th>
                                <th><i class="fas fa-gift"></i> Item</th>
                                <th><i class="fas fa-calendar"></i> Event Date</th>
                                <th><i class="fas fa-clock"></i> Booked On</th>
                                <th><i class="fas fa-info-circle"></i> Status</th>
                                <th><i class="fas fa-cogs"></i> Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($result, 0);
                            $counter = $offset + 1;
                            while ($row = mysqli_fetch_assoc($result)): 
                                $status = htmlspecialchars($row['status'] ?? 'Pending');
                                $status_class = strtolower($status);
                                $status_icon = $status == 'Pending' ? 'clock' : 
                                              ($status == 'Cancelled' ? 'times' : 
                                              ($status == 'Completed' ? 'check-double' : 'check'));
                            ?>
                            <tr>
                                <td><?php echo $counter++; ?></td>
                                <td>
                                    <div class="customer-info">
                                        <span class="customer-name"><?php echo htmlspecialchars($row['name'] ?? 'Unknown'); ?></span>
                                        <span class="customer-email"><?php echo htmlspecialchars($row['email'] ?? 'No email'); ?></span>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($row['phone'] ?? 'N/A'); ?></td>
                                <td><strong><?php echo htmlspecialchars($row['item_name'] ?? 'N/A'); ?></strong></td>
                                <td><?php echo htmlspecialchars($row['event_date'] ?? 'N/A'); ?></td>
                                <td style="color:var(--text-secondary);font-size:12px;"><?php echo htmlspecialchars($row['booking_date'] ?? 'N/A'); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $status_class; ?>">
                                        <i class="fas fa-<?php echo $status_icon; ?>"></i>
                                        <?php echo $status; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if ($status != 'Approved' && $status != 'Confirmed' && $status != 'Completed' && $status != 'Cancelled'): ?>
                                            <a href="?action=update&id=<?php echo $row['id']; ?>&status=Approved&page=<?php echo $page; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status_filter='.urlencode($status_filter) : ''; ?>" class="btn-action btn-approve" onclick="return confirm('Approve this booking?')" title="Approve">
                                                <i class="fas fa-check"></i>
                                            </a>
                                            <a href="?action=update&id=<?php echo $row['id']; ?>&status=Confirmed&page=<?php echo $page; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status_filter='.urlencode($status_filter) : ''; ?>" class="btn-action btn-confirm" onclick="return confirm('Confirm this booking?')" title="Confirm">
                                                <i class="fas fa-check-double"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if ($status == 'Approved' || $status == 'Confirmed'): ?>
                                            <a href="?action=update&id=<?php echo $row['id']; ?>&status=Completed&page=<?php echo $page; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status_filter='.urlencode($status_filter) : ''; ?>" class="btn-action btn-complete" onclick="return confirm('Mark this booking as completed?')" title="Complete">
                                                <i class="fas fa-check-double"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if ($status != 'Cancelled' && $status != 'Completed'): ?>
                                            <a href="?action=update&id=<?php echo $row['id']; ?>&status=Cancelled&page=<?php echo $page; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status_filter='.urlencode($status_filter) : ''; ?>" class="btn-action btn-cancel" onclick="return confirm('Cancel this booking?')" title="Cancel">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <a href="?delete=1&id=<?php echo $row['id']; ?>&page=<?php echo $page; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status_filter='.urlencode($status_filter) : ''; ?>" class="btn-action btn-delete" onclick="return confirm('Delete this booking permanently?')" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="pagination-wrapper">
                    <div class="info">
                        <i class="fas fa-list"></i> Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total_count); ?> of <?php echo $total_count; ?> bookings
                    </div>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status_filter='.urlencode($status_filter) : ''; ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php else: ?>
                            <span class="disabled"><i class="fas fa-chevron-left"></i></span>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="active"><?php echo $i; ?></span>
                            <?php elseif ($i <= 2 || $i > $total_pages - 2 || abs($i - $page) <= 1): ?>
                                <a href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status_filter='.urlencode($status_filter) : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php elseif ($i == 3 && $page > 4): ?>
                                <span>...</span>
                            <?php elseif ($i == $total_pages - 2 && $page < $total_pages - 3): ?>
                                <span>...</span>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status_filter='.urlencode($status_filter) : ''; ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php else: ?>
                            <span class="disabled"><i class="fas fa-chevron-right"></i></span>
                        <?php endif; ?>
                    </div>
                </div>

            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-inbox"></i></div>
                    <h3>No Bookings Found</h3>
                    <p>There are no bookings in the system yet. Check back later!</p>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- ============================================================
    CHATBOT - FULL WIDTH BOTTOM TO TOP (BLUE THEME)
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
        // TOAST NOTIFICATION
        // ============================================================
        function closeToast() {
            const toast = document.getElementById('toast');
            if (toast) {
                toast.classList.remove('show');
                setTimeout(() => {
                    toast.style.display = 'none';
                }, 300);
            }
        }

        // Auto close toast after 5 seconds
        setTimeout(() => {
            closeToast();
        }, 5000);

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
            
            fetch('admin_bookings.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'toggle_dark_mode=1'
            })
            .then(response => response.json())
            .then(data => {
                console.log('Dark mode toggled:', data.dark_mode);
            })
            .catch(error => {
                console.error('Error saving dark mode:', error);
            });
        }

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

        // ============================================================
        // KEYBOARD SHORTCUT - Ctrl+D to toggle dark mode
        // ============================================================
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'd') {
                e.preventDefault();
                toggleDarkMode();
            }
        });

        // ============================================================
        // CHATBOT LOGIC - FULL WIDTH BOTTOM TO TOP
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

            fetch('admin_bookings.php', {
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
    </script>

</body>
</html>