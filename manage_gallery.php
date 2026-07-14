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
$chatbot_exists = $table_check_chat ? mysqli_num_rows($table_check_chat) > 0 : false;

if (!$chatbot_exists) {
    $create_chat = "CREATE TABLE IF NOT EXISTS chatbot_messages (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        user_message TEXT NOT NULL,
        bot_response TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    mysqli_query($conn, $create_chat);
}

// --- Unread messages count ---
$table_check_msg = mysqli_query($conn, "SHOW TABLES LIKE 'messages'");
$messages_exists = $table_check_msg ? mysqli_num_rows($table_check_msg) > 0 : false;
$total_unread = 0;
if ($messages_exists) {
    $q_msg = mysqli_query($conn, "SELECT COUNT(*) as total FROM messages WHERE status = 'unread'");
    if ($q_msg) {
        $total_unread = mysqli_fetch_assoc($q_msg)['total'];
    }
}

// --- Pending count for badge ---
$q_pending = mysqli_query($conn, "SELECT COUNT(*) as total FROM bookings WHERE status = 'Pending'");
$total_pending = $q_pending ? mysqli_fetch_assoc($q_pending)['total'] : 0;

// --- Get all designs ---
$query = "SELECT * FROM designs ORDER BY id DESC";
$result = mysqli_query($conn, $query);
$total_designs = mysqli_num_rows($result);

// --- Get category counts ---
$category_counts = [];
$cat_query = mysqli_query($conn, "SELECT category, COUNT(*) as count FROM designs GROUP BY category");
while($row = mysqli_fetch_assoc($cat_query)) {
    $category_counts[$row['category']] = $row['count'];
}

// ============================================================
// ✅ IMAGE PATH DETECTION FUNCTION
// ============================================================
function getDesignImagePath($image_path) {
    if (empty($image_path)) {
        return '../uploads/default.jpg';
    }
    
    $filename = basename($image_path);
    
    $paths_to_check = [
        '../uploads/' . $filename,
        '../uploads/profiles/' . $filename,
        '../uploads/designs/' . $filename,
        '../' . $image_path,
        '../../uploads/' . $filename,
        '../../uploads/profiles/' . $filename,
        $image_path,
        'uploads/' . $filename,
        'uploads/profiles/' . $filename,
    ];
    
    foreach ($paths_to_check as $path) {
        if (!empty($path) && file_exists($path) && !is_dir($path)) {
            return $path;
        }
    }
    
    return '../uploads/default.jpg';
}

// ============================================================
// DARK MODE TOGGLE
// ============================================================
if (isset($_POST['toggle_dark_mode'])) {
    $current = isset($dark_mode) && $dark_mode ? '1' : '0';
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
        $q = mysqli_query($conn, "SELECT title, COUNT(*) as booking_count FROM designs GROUP BY title ORDER BY booking_count DESC LIMIT 10");
        $count = mysqli_num_rows($q);
        if ($count > 0) {
            $response = "👗 **TOP 10 DESIGNS**\n";
            $response .= "━━━━━━━━━━━━━━━━━━━━━\n\n";
            $i = 1;
            while($row = mysqli_fetch_assoc($q)) {
                $medal = $i == 1 ? '🥇' : ($i == 2 ? '🥈' : ($i == 3 ? '🥉' : "{$i}."));
                $is_over_10 = $row['booking_count'] >= 10 ? " ⚠️ (10+ bookings)" : "";
                $response .= "{$medal} **{$row['title']}** - {$row['booking_count']} bookings{$is_over_10}\n";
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

function safeQuery($conn, $query, $default = 0) {
    $result = mysqli_query($conn, $query);
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return $row['total'] ?? $default;
    }
    return $default;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $dark_mode ? 'dark' : 'light'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Gallery | EverGlow.lk Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        /* ============================================================
           LIGHT MODE VARIABLES (Default)
           ============================================================ */
        :root {
            --bg-primary: #f5f6fa;
            --bg-secondary: #ffffff;
            --bg-tertiary: #f0f2f5;
            --bg-hover: rgba(108, 92, 231, 0.05);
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
            --sidebar-hover: rgba(108, 92, 231, 0.1);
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

        /* ============================================================
           DARK MODE VARIABLES
           ============================================================ */
        [data-theme="dark"] {
            --bg-primary: #0a0e1a;
            --bg-secondary: #141b2d;
            --bg-tertiary: #1a2238;
            --bg-hover: rgba(108, 92, 231, 0.15);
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
            --sidebar-hover: rgba(108, 92, 231, 0.2);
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
            grid-template-columns: repeat(3, 1fr);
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
            background: linear-gradient(90deg, var(--purple), var(--purple-light));
        }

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
            background: rgba(108, 92, 231, 0.1);
            color: var(--purple);
        }

        .stat-card .stat-number {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .stat-card .stat-sub {
            font-size: 12px;
            color: var(--text-secondary);
        }

        /* ============================================================
           GALLERY HEADER
           ============================================================ */
        .gallery-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 12px;
        }

        .gallery-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .gallery-header h2 i {
            color: var(--gold);
            margin-right: 8px;
        }

        .btn-add {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, var(--purple), var(--purple-light));
            color: #fff;
            padding: 10px 22px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: var(--transition);
            text-decoration: none;
            font-family: 'Poppins', sans-serif;
            box-shadow: 0 4px 12px rgba(108, 92, 231, 0.25);
        }

        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108, 92, 231, 0.35);
        }

        /* ============================================================
           GALLERY GRID
           ============================================================ */
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 24px;
        }

        .item-card {
            background: var(--bg-secondary);
            border-radius: var(--radius);
            box-shadow: 0 2px 12px var(--shadow-color);
            border: 1px solid var(--border-color);
            overflow: hidden;
            transition: var(--transition);
            cursor: pointer;
        }

        .item-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 8px 30px var(--shadow-hover);
        }

        .item-card .image-wrapper {
            width: 100%;
            height: 220px;
            overflow: hidden;
            background: var(--bg-tertiary);
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .item-card .image-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }

        .item-card .image-wrapper .no-image {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 8px;
            color: var(--text-muted);
            font-size: 14px;
            background: var(--bg-tertiary);
            width: 100%;
            height: 100%;
        }

        .item-card .image-wrapper .no-image i {
            font-size: 40px;
            color: var(--text-muted);
        }

        .item-card .image-wrapper .no-image small {
            font-size: 11px;
            color: var(--text-muted);
            opacity: 0.7;
            max-width: 90%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .item-card .image-wrapper .click-hint {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: rgba(0,0,0,0.6);
            color: #fff;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 10px;
            opacity: 0;
            transition: var(--transition);
            backdrop-filter: blur(4px);
        }

        .item-card:hover .image-wrapper .click-hint {
            opacity: 1;
        }

        .item-card:hover .image-wrapper img {
            transform: scale(1.05);
        }

        .item-card .card-body {
            padding: 18px 20px 20px;
        }

        .item-card .card-body .item-title {
            font-weight: 700;
            font-size: 16px;
            color: var(--text-primary);
            margin-bottom: 4px;
        }

        .item-card .card-body .item-category {
            font-size: 12px;
            color: var(--text-secondary);
            margin-bottom: 8px;
        }

        .item-card .card-body .item-category i {
            color: var(--gold);
            margin-right: 4px;
        }

        .item-card .card-body .item-price {
            font-weight: 700;
            font-size: 18px;
            color: var(--purple);
            font-family: 'Playfair Display', serif;
        }

        .item-card .card-body .item-id {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 6px;
        }

        .item-card .card-actions {
            padding: 12px 20px 18px;
            border-top: 1px solid var(--border-color);
            display: flex;
            gap: 10px;
        }

        .item-card .card-actions .btn-edit,
        .item-card .card-actions .btn-delete {
            padding: 6px 16px;
            border: none;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-family: 'Poppins', sans-serif;
        }

        .item-card .card-actions .btn-edit {
            background: rgba(108, 92, 231, 0.1);
            color: var(--purple);
            border: 1px solid rgba(108, 92, 231, 0.15);
        }

        .item-card .card-actions .btn-edit:hover {
            background: var(--purple);
            color: #fff;
            transform: translateY(-2px);
        }

        .item-card .card-actions .btn-delete {
            background: rgba(231, 76, 60, 0.1);
            color: var(--danger);
            border: 1px solid rgba(231, 76, 60, 0.15);
        }

        .item-card .card-actions .btn-delete:hover {
            background: var(--danger);
            color: #fff;
            transform: translateY(-2px);
        }

        /* ============================================================
           IMAGE MODAL - FULL SCREEN
           ============================================================ */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.92);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            animation: modalFadeIn 0.3s ease;
            padding: 20px;
        }

        .modal-overlay.active {
            display: flex;
        }

        @keyframes modalFadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }

        .modal-content {
            max-width: 90%;
            max-height: 90%;
            position: relative;
            animation: modalZoomIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        @keyframes modalZoomIn {
            from { opacity: 0; transform: scale(0.8); }
            to { opacity: 1; transform: scale(1); }
        }

        .modal-content img {
            max-width: 100%;
            max-height: 85vh;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.5);
            object-fit: contain;
            display: block;
            margin: 0 auto;
        }

        .modal-close {
            position: fixed;
            top: 20px;
            right: 30px;
            color: #fff;
            font-size: 40px;
            cursor: pointer;
            transition: var(--transition);
            z-index: 10000;
            background: none;
            border: none;
            opacity: 0.7;
            font-family: 'Poppins', sans-serif;
        }

        .modal-close:hover {
            opacity: 1;
            transform: rotate(90deg) scale(1.1);
        }

        .modal-info {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            color: #fff;
            background: rgba(0,0,0,0.6);
            backdrop-filter: blur(10px);
            padding: 12px 30px;
            border-radius: 12px;
            text-align: center;
            font-size: 14px;
            border: 1px solid rgba(255,255,255,0.1);
            animation: modalSlideUp 0.5s ease;
            max-width: 90%;
        }

        @keyframes modalSlideUp {
            from { opacity: 0; transform: translateX(-50%) translateY(20px); }
            to { opacity: 1; transform: translateX(-50%) translateY(0); }
        }

        .modal-info .modal-title {
            font-weight: 700;
            font-size: 18px;
        }

        .modal-info .modal-details {
            color: rgba(255,255,255,0.7);
            font-size: 13px;
            margin-top: 4px;
        }

        .modal-info .modal-details span {
            margin: 0 8px;
            opacity: 0.5;
        }

        .modal-nav {
            position: fixed;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255,255,255,0.5);
            font-size: 40px;
            cursor: pointer;
            transition: var(--transition);
            background: none;
            border: none;
            padding: 20px 10px;
            z-index: 10000;
        }

        .modal-nav:hover {
            color: #fff;
            transform: translateY(-50%) scale(1.1);
        }

        .modal-nav.prev {
            left: 20px;
        }

        .modal-nav.next {
            right: 20px;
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
           EMPTY STATE
           ============================================================ */
        .empty-state {
            text-align: center;
            padding: 60px 30px;
            background: var(--bg-secondary);
            border-radius: var(--radius);
            border: 1px solid var(--border-color);
        }

        .empty-state .empty-icon {
            font-size: 56px;
            color: var(--text-muted);
            margin-bottom: 16px;
        }

        .empty-state h3 {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            color: var(--text-primary);
            margin-bottom: 8px;
        }

        .empty-state p {
            color: var(--text-secondary);
            font-size: 14px;
        }

        /* ============================================================
           RESPONSIVE
           ============================================================ */
        @media (max-width: 992px) {
            .sidebar {
                width: 220px;
                transform: translateX(-100%);
            }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 24px 20px; }
            .menu-toggle { display: block !important; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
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
            .top-bar { flex-direction: column; align-items: flex-start; }
            .top-bar .user-info { width: 100%; justify-content: space-between; }
            .stats-grid { grid-template-columns: 1fr; }
            .gallery-grid { grid-template-columns: 1fr; }
            .gallery-header { flex-direction: column; align-items: flex-start; }
            .modal-info { bottom: 15px; padding: 10px 20px; font-size: 12px; }
            .modal-info .modal-title { font-size: 15px; }
            .modal-close { top: 15px; right: 20px; font-size: 30px; }
            .modal-nav { font-size: 28px; padding: 10px 5px; }
            .modal-nav.prev { left: 10px; }
            .modal-nav.next { right: 10px; }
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
            .item-card .image-wrapper { height: 180px; }
            .modal-content { max-width: 100%; }
            .modal-info { bottom: 10px; padding: 8px 16px; font-size: 11px; }
            .modal-info .modal-title { font-size: 13px; }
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
            <a href="admin_bookings.php">
                <i class="fas fa-calendar-check"></i> Bookings
                <?php if ($total_pending > 0): ?>
                    <span class="badge"><?php echo $total_pending; ?></span>
                <?php endif; ?>
            </a>
            <a href="add_image.php">
                <i class="fas fa-images"></i> Add Design
            </a>
            <a href="manage_gallery.php" class="active">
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

        <!-- Top Bar -->
        <div class="top-bar">
            <div class="page-title">
                <h1>Gallery Management</h1>
                <p>Click on any image to view in full screen</p>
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

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Total Designs</span>
                    <div class="stat-icon"><i class="fas fa-images"></i></div>
                </div>
                <div class="stat-number"><?php echo $total_designs; ?></div>
                <div class="stat-sub">In your gallery</div>
            </div>
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Categories</span>
                    <div class="stat-icon"><i class="fas fa-th-large"></i></div>
                </div>
                <div class="stat-number"><?php echo count($category_counts); ?></div>
                <div class="stat-sub">
                    <?php 
                    $cat_list = [];
                    foreach($category_counts as $cat => $count) {
                        $cat_list[] = $cat . ' (' . $count . ')';
                    }
                    echo implode(', ', array_slice($cat_list, 0, 3));
                    if(count($cat_list) > 3) echo ' +' . (count($cat_list) - 3) . ' more';
                    ?>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Latest Added</span>
                    <div class="stat-icon"><i class="fas fa-clock"></i></div>
                </div>
                <div class="stat-number" style="font-size:20px;font-weight:600;color:var(--text-secondary);font-family:'Playfair Display',serif;">
                    <?php 
                    $latest = mysqli_query($conn, "SELECT created_at FROM designs ORDER BY id DESC LIMIT 1");
                    if($latest && mysqli_num_rows($latest) > 0){
                        $row = mysqli_fetch_assoc($latest);
                        echo date('d M Y', strtotime($row['created_at']));
                    } else {
                        echo 'No designs';
                    }
                    ?>
                </div>
                <div class="stat-sub">Last upload date</div>
            </div>
        </div>

        <!-- Gallery Header -->
        <div class="gallery-header">
            <h2><i class="fas fa-images"></i> All Designs</h2>
            <a href="add_image.php" class="btn-add">
                <i class="fas fa-plus"></i> Add New Design
            </a>
        </div>

        <!-- Gallery Grid -->
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
        <div class="gallery-grid">
            <?php 
            $designs = [];
            while($row = mysqli_fetch_assoc($result)) {
                $designs[] = $row;
            }
            
            foreach($designs as $index => $row): 
                $image_path = getDesignImagePath($row['image_path'] ?? '');
                $has_image = file_exists($image_path) && !is_dir($image_path);
                ?>
                
            <div class="item-card" onclick="openModal(<?php echo $index; ?>)">
                <div class="image-wrapper">
                    <?php if ($has_image && !empty($image_path)): ?>
                        <img src="<?php echo htmlspecialchars($image_path); ?>" 
                             alt="<?php echo htmlspecialchars($row['title']); ?>" 
                             loading="lazy"
                             onerror="this.src='../uploads/default.jpg'; this.alt='Image not found';">
                        <span class="click-hint"><i class="fas fa-expand"></i> Click to view</span>
                    <?php else: ?>
                        <div class="no-image">
                            <i class="fas fa-image"></i>
                            <span>No Image</span>
                            <?php if(!empty($row['image_path'])): ?>
                                <small><?php echo htmlspecialchars($row['image_path']); ?></small>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div class="item-title"><?php echo htmlspecialchars($row['title']); ?></div>
                    <div class="item-category">
                        <i class="fas fa-tag"></i> <?php echo htmlspecialchars($row['category'] ?? 'Uncategorized'); ?>
                        <?php if(!empty($row['sub_category'])): ?>
                            / <?php echo htmlspecialchars($row['sub_category']); ?>
                        <?php endif; ?>
                    </div>
                    <div class="item-price">Rs. <?php echo number_format($row['price'], 2); ?></div>
                    <div class="item-id">ID: <?php echo $row['id']; ?></div>
                </div>
                <div class="card-actions">
                    <a href="edit_design.php?id=<?php echo $row['id']; ?>" class="btn-edit" onclick="event.stopPropagation();">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <a href="delete_design.php?id=<?php echo $row['id']; ?>" class="btn-delete" onclick="event.stopPropagation(); return confirm('Are you sure you want to delete this design?')">
                        <i class="fas fa-trash"></i> Delete
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="fas fa-images"></i></div>
            <h3>No Designs Found</h3>
            <p>You haven't added any designs to the gallery yet.</p>
            <br>
            <a href="add_image.php" class="btn-add" style="display:inline-flex;">
                <i class="fas fa-plus"></i> Add Your First Design
            </a>
        </div>
        <?php endif; ?>

    </div>

    <!-- ============================================================
    IMAGE MODAL - FULL SCREEN
    ============================================================ -->
    <div class="modal-overlay" id="imageModal" onclick="closeModal(event)">
        <button class="modal-close" onclick="closeModal(event)">
            <i class="fas fa-times"></i>
        </button>
        
        <button class="modal-nav prev" onclick="event.stopPropagation(); navigateModal(-1)">
            <i class="fas fa-chevron-left"></i>
        </button>
        
        <div class="modal-content" onclick="event.stopPropagation();">
            <img id="modalImage" src="" alt="Design Image">
        </div>
        
        <button class="modal-nav next" onclick="event.stopPropagation(); navigateModal(1)">
            <i class="fas fa-chevron-right"></i>
        </button>
        
        <div class="modal-info" id="modalInfo">
            <div class="modal-title" id="modalTitle">Design Name</div>
            <div class="modal-details">
                <span id="modalId">ID: #0</span>
                <span>|</span>
                <span id="modalCategory">Category</span>
                <span>|</span>
                <span id="modalPrice">Rs. 0.00</span>
            </div>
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
        // GALLERY DATA - PASSED FROM PHP
        // ============================================================
        const galleryData = <?php 
            $data = [];
            foreach($designs as $row) {
                $image_path = getDesignImagePath($row['image_path'] ?? '');
                $data[] = [
                    'id' => $row['id'],
                    'title' => $row['title'],
                    'category' => $row['category'] ?? 'Uncategorized',
                    'sub_category' => $row['sub_category'] ?? '',
                    'price' => number_format($row['price'], 2),
                    'image' => $image_path,
                    'has_image' => file_exists($image_path) && !is_dir($image_path)
                ];
            }
            echo json_encode($data);
        ?>;
        
        let currentIndex = 0;
        
        // ============================================================
        // OPEN MODAL
        // ============================================================
        function openModal(index) {
            if (!galleryData[index] || !galleryData[index].has_image) {
                alert('This design does not have an image.');
                return;
            }
            
            currentIndex = index;
            const data = galleryData[index];
            
            const modalImage = document.getElementById('modalImage');
            modalImage.src = data.image;
            modalImage.alt = data.title;
            
            document.getElementById('modalTitle').textContent = data.title;
            document.getElementById('modalId').textContent = 'ID: #' + data.id;
            
            let categoryText = data.category;
            if (data.sub_category) {
                categoryText += ' / ' + data.sub_category;
            }
            document.getElementById('modalCategory').textContent = categoryText;
            document.getElementById('modalPrice').textContent = 'Rs. ' + data.price;
            
            document.getElementById('imageModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        // ============================================================
        // CLOSE MODAL
        // ============================================================
        function closeModal(event) {
            if (event) {
                const target = event.target;
                if (!target.closest('.modal-content') && 
                    !target.closest('.modal-nav') && 
                    !target.closest('.modal-info')) {
                    document.getElementById('imageModal').classList.remove('active');
                    document.body.style.overflow = '';
                }
            } else {
                document.getElementById('imageModal').classList.remove('active');
                document.body.style.overflow = '';
            }
        }
        
        // ============================================================
        // NAVIGATE MODAL
        // ============================================================
        function navigateModal(direction) {
            const total = galleryData.length;
            let newIndex = currentIndex + direction;
            
            if (newIndex < 0) newIndex = total - 1;
            if (newIndex >= total) newIndex = 0;
            
            let attempts = 0;
            while (attempts < total) {
                if (galleryData[newIndex] && galleryData[newIndex].has_image) {
                    openModal(newIndex);
                    return;
                }
                newIndex = (newIndex + direction + total) % total;
                attempts++;
            }
            
            alert('No more images available.');
        }
        
        // ============================================================
        // KEYBOARD SHORTCUTS
        // ============================================================
        document.addEventListener('keydown', function(e) {
            const modal = document.getElementById('imageModal');
            if (!modal.classList.contains('active')) return;
            
            if (e.key === 'Escape') {
                closeModal(e);
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                navigateModal(-1);
            } else if (e.key === 'ArrowRight') {
                e.preventDefault();
                navigateModal(1);
            }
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
            
            fetch('manage_gallery.php', {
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

            fetch('manage_gallery.php', {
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