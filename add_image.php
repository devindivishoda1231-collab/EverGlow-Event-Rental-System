<?php
// ============================================================
// DEBUG ENABLED - remove/disable once upload works
// ============================================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include 'db_connect.php';

if (!isset($conn) || !$conn) {
    die('<h2 style="font-family:sans-serif;color:#e17055;">Database connection failed.</h2><p style="font-family:sans-serif;">Check db_connect.php ($conn is not set/valid).</p>');
}

// dark_mode_helper.php is optional here - if it's missing or errors, fall back to light mode instead of crashing the page
$dark_mode = false;
if (file_exists('dark_mode_helper.php')) {
    try {
        include 'dark_mode_helper.php';
        if (!isset($dark_mode)) { $dark_mode = false; }
    } catch (\Throwable $e) {
        $dark_mode = false;
    }
}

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

// ============================================================
// DARK MODE TOGGLE (same pattern as manage_gallery.php)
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

// --- SafeQuery function for chatbot ---
function safeQuery($conn, $query, $default = 0) {
    $result = mysqli_query($conn, $query);
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return $row['total'] ?? $default;
    }
    return $default;
}

$msg = '';
$msg_type = '';

// ============================================================
// FORM HANDLER
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
  try {
    $title        = trim($_POST['title'] ?? '');
    $price        = trim($_POST['price'] ?? '');
    $category     = trim($_POST['category'] ?? '');
    $sub_category = trim($_POST['sub_category'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $style_tag    = trim($_POST['style_tag'] ?? '');

    if (empty($title) || empty($price) || empty($category) || empty($sub_category) || empty($description)) {
        $msg = 'Please fill in all fields';
        $msg_type = 'error';
    } elseif (!isset($_FILES['image']) || $_FILES['image']['error'] !== 0) {
        $msg = 'Please select an image';
        $msg_type = 'error';
    } else {
        $target_dir = "../uploads/";
        $upload_ok = true;

        if (!file_exists($target_dir)) {
            if (!mkdir($target_dir, 0777, true)) {
                $msg = 'Failed to create upload directory';
                $msg_type = 'error';
                $upload_ok = false;
            }
        }

        if ($upload_ok && !is_writable($target_dir)) {
            $msg = 'Upload directory is not writable. Please set permissions to 755 or 777';
            $msg_type = 'error';
            $upload_ok = false;
        }

        if ($upload_ok) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];

            if (!in_array($ext, $allowed)) {
                $msg = 'Invalid file type. Allowed: JPG, PNG, GIF, WEBP, SVG';
                $msg_type = 'error';
            } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                $msg = 'File too large (max 5MB)';
                $msg_type = 'error';
            } else {
                $filename = time() . '_' . uniqid() . '.' . $ext;
                $target_file = $target_dir . $filename;

                if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                    $image_path = 'uploads/' . $filename;

                    $title_esc        = mysqli_real_escape_string($conn, $title);
                    $price_esc        = mysqli_real_escape_string($conn, $price);
                    $category_esc     = mysqli_real_escape_string($conn, $category);
                    $sub_category_esc = mysqli_real_escape_string($conn, $sub_category);
                    $description_esc  = mysqli_real_escape_string($conn, $description);
                    $style_tag_esc    = mysqli_real_escape_string($conn, $style_tag);
                    $image_path_esc   = mysqli_real_escape_string($conn, $image_path);

                    $table_check_designs = mysqli_query($conn, "SHOW TABLES LIKE 'designs'");
                    if (!$table_check_designs || mysqli_num_rows($table_check_designs) === 0) {
                        $msg = "Database error: table 'designs' does not exist in this database.";
                        $msg_type = 'error';
                        if (file_exists($target_file)) {
                            unlink($target_file);
                        }
                    } else {
                        $sql = "INSERT INTO designs (title, price, category, sub_category, description, style_tag, image_path)
                                VALUES ('$title_esc', '$price_esc', '$category_esc', '$sub_category_esc', '$description_esc', '$style_tag_esc', '$image_path_esc')";

                        if (mysqli_query($conn, $sql)) {
                            $msg = 'Design uploaded successfully!';
                            $msg_type = 'success';
                            $_POST = array();
                        } else {
                            $msg = 'Database error: ' . mysqli_error($conn);
                            $msg_type = 'error';
                            if (file_exists($target_file)) {
                                unlink($target_file);
                            }
                        }
                    }
                } else {
                    $msg = 'Upload failed. Error code: ' . $_FILES['image']['error'];
                    $msg_type = 'error';
                }
            }
        }
    }
  } catch (\Throwable $e) {
      $msg = 'Error: ' . $e->getMessage();
      $msg_type = 'error';
  }
}

// Sub-category helper
function getSubCategories($category) {
    $options = [];
    if ($category == 'Bridal') {
        $options = ['Frock', 'Kandyan', 'Lehenga', 'Saree', 'Western', 'Traditional'];
    } elseif ($category == 'Groom') {
        $options = ['Nilame Attire', 'Full Suit', 'Sherwani', 'Traditional'];
    } elseif ($category == 'Jewelry') {
        $options = ['Gold Set', 'Silver Set', 'Earrings', 'Necklace', 'Bangles', 'Rings'];
    } elseif ($category == 'Decoration') {
        $options = ['Poruwa', 'Backdrop', 'Table Setup', 'Flower Arrangement', 'Lighting'];
    }
    return $options;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $dark_mode ? 'dark' : 'light'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Design | EverGlow.lk Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        /* ============================================================
           THEME VARIABLES (matched from manage_gallery.php)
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
            position: fixed;
            top: 0; left: 0; bottom: 0;
            overflow-y: auto;
            z-index: 100;
            transition: var(--transition);
        }
        .sidebar::-webkit-scrollbar { width: 4px; }
        .sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.15); border-radius: 4px; }

        .sidebar .brand {
            padding: 24px 24px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            display: flex; align-items: center; gap: 12px;
        }
        .sidebar .brand .logo-icon {
            width: 40px; height: 40px;
            background: linear-gradient(135deg, var(--gold), var(--gold-dark));
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px; font-weight: 700; color: #1a2035;
        }
        .sidebar .brand h2 {
            font-family: 'Playfair Display', serif;
            font-size: 20px; font-weight: 700; color: #fff;
        }
        .sidebar .brand h2 span { color: var(--gold); }
        .sidebar .brand small {
            display: block; font-size: 10px; color: rgba(255,255,255,0.4);
            font-weight: 400; letter-spacing: 1px; text-transform: uppercase;
        }

        .sidebar .nav-section { padding: 16px 16px 6px; }
        .sidebar .nav-section .section-title {
            font-size: 10px; text-transform: uppercase; color: rgba(255,255,255,0.25);
            letter-spacing: 1.5px; padding: 6px 12px; font-weight: 600;
        }

        .sidebar a {
            display: flex; align-items: center; gap: 14px;
            padding: 11px 18px; color: var(--sidebar-text); text-decoration: none;
            font-size: 13px; font-weight: 500; border-radius: 8px; margin: 2px 12px;
            transition: var(--transition);
        }
        .sidebar a:hover { background: var(--sidebar-hover); color: #fff; }
        .sidebar a.active {
            background: rgba(108, 92, 231, 0.15); color: var(--sidebar-active);
            border-left: 3px solid var(--sidebar-active);
        }
        .sidebar a i { width: 20px; text-align: center; font-size: 15px; }
        .sidebar a .badge {
            margin-left: auto; background: var(--gold); color: #1a2035;
            padding: 1px 10px; border-radius: 20px; font-size: 10px; font-weight: 700;
        }
        
        /* ===== SIDEBAR CHATBOT BUTTON ===== */
        .sidebar .chatbot-sidebar-btn {
            display: flex; align-items: center; gap: 14px;
            padding: 11px 18px; margin: 8px 12px 4px;
            border-radius: 8px; border: 1px solid rgba(37, 99, 235, 0.2);
            background: linear-gradient(135deg, rgba(37, 99, 235, 0.15), rgba(37, 99, 235, 0.05));
            color: var(--chatbot-blue-light); text-decoration: none;
            font-size: 13px; font-weight: 500; transition: all 0.3s ease;
            cursor: pointer; position: relative; overflow: hidden;
        }
        .sidebar .chatbot-sidebar-btn::before {
            content: ''; position: absolute; top: 0; left: -100%;
            width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(37, 99, 235, 0.1), transparent);
            transition: left 0.5s ease;
        }
        .sidebar .chatbot-sidebar-btn:hover::before { left: 100%; }
        .sidebar .chatbot-sidebar-btn:hover {
            background: linear-gradient(135deg, rgba(37, 99, 235, 0.25), rgba(37, 99, 235, 0.1));
            border-color: var(--chatbot-blue); transform: translateX(4px);
        }
        .sidebar .chatbot-sidebar-btn i {
            width: 20px; text-align: center; font-size: 16px; color: var(--chatbot-blue);
        }
        .sidebar .chatbot-sidebar-btn .chatbot-pulse {
            position: absolute; right: 12px; width: 8px; height: 8px;
            background: #22c55e; border-radius: 50%;
            animation: pulse-dot 2s infinite;
        }
        @keyframes pulse-dot {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.5); opacity: 0.5; }
        }
        .sidebar .chatbot-sidebar-btn .badge-ai {
            margin-left: auto; background: var(--chatbot-blue); color: #fff;
            padding: 1px 10px; border-radius: 20px; font-size: 9px; font-weight: 700;
            letter-spacing: 0.5px;
        }

        .sidebar .logout-link {
            margin-top: 16px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 16px;
        }

        /* ============================================================
           MAIN CONTENT / TOP BAR
           ============================================================ */
        .main-content {
            margin-left: 260px; padding: 30px 35px 50px; flex: 1;
            min-height: 100vh; background: var(--bg-primary);
            transition: background 0.3s ease;
        }

        .top-bar {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 30px; flex-wrap: wrap; gap: 16px;
        }
        .top-bar .page-title h1 {
            font-family: 'Playfair Display', serif; font-size: 28px;
            font-weight: 700; color: var(--text-primary);
        }
        .top-bar .page-title p { color: var(--text-secondary); font-size: 14px; }

        .top-bar .user-info { display: flex; align-items: center; gap: 16px; }
        .top-bar .user-info .date-badge {
            background: var(--bg-secondary); padding: 8px 18px; border-radius: 30px;
            font-size: 13px; color: var(--text-secondary);
            box-shadow: 0 2px 12px var(--shadow-color); border: 1px solid var(--border-color);
            transition: background 0.3s ease, color 0.3s ease, border-color 0.3s ease;
        }
        .top-bar .user-info .avatar {
            width: 42px; height: 42px;
            background: linear-gradient(135deg, var(--gold), var(--gold-dark));
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            color: #1a2035; font-weight: 700; font-size: 16px;
            box-shadow: 0 2px 12px rgba(249, 202, 36, 0.3);
        }

        .dark-mode-toggle {
            background: var(--bg-secondary); border: 1px solid var(--border-color);
            border-radius: 30px; padding: 6px 12px; display: flex; align-items: center;
            gap: 8px; cursor: pointer; transition: var(--transition);
            font-family: 'Poppins', sans-serif; font-size: 13px; color: var(--text-secondary);
            box-shadow: 0 2px 12px var(--shadow-color);
        }
        .dark-mode-toggle:hover { border-color: var(--gold); transform: scale(1.02); }
        .dark-mode-toggle .toggle-icon { font-size: 16px; transition: var(--transition); }
        .dark-mode-toggle .toggle-label { font-weight: 500; }

        .menu-toggle {
            display: none; background: none; border: none; font-size: 22px;
            color: var(--text-primary); cursor: pointer;
        }
        .sidebar-overlay {
            display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.4); z-index: 99;
        }
        .sidebar-overlay.active { display: block; }

        /* ============================================================
           ALERTS
           ============================================================ */
        .alert {
            display: flex; align-items: center; gap: 12px;
            padding: 14px 20px; border-radius: var(--radius); margin-bottom: 24px;
            font-size: 14px; font-weight: 500; box-shadow: 0 2px 12px var(--shadow-color);
            animation: alertSlideIn 0.4s ease;
        }
        @keyframes alertSlideIn {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .alert span:nth-child(2) { flex: 1; }
        .alert-error {
            background: rgba(225, 112, 85, 0.1); color: var(--danger);
            border: 1px solid rgba(225, 112, 85, 0.2);
        }
        .alert-success {
            background: rgba(0, 184, 148, 0.1); color: var(--success);
            border: 1px solid rgba(0, 184, 148, 0.2);
        }
        .alert-close {
            background: none; border: none; color: inherit; cursor: pointer;
            font-size: 14px; opacity: 0.6; transition: var(--transition);
        }
        .alert-close:hover { opacity: 1; }

        /* ============================================================
           FORM CARD
           ============================================================ */
        .form-wrapper { display: flex; justify-content: center; }
        .form-container {
            background: var(--bg-secondary); border-radius: var(--radius);
            border: 1px solid var(--border-color); box-shadow: 0 2px 12px var(--shadow-color);
            width: 100%; max-width: 780px; overflow: hidden; transition: var(--transition);
            position: relative;
        }
        .form-container::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px;
            background: linear-gradient(90deg, var(--purple), var(--gold));
        }

        .form-header {
            display: flex; align-items: center; gap: 16px;
            padding: 28px 32px; border-bottom: 1px solid var(--border-color);
        }
        .form-header .form-icon {
            width: 52px; height: 52px; border-radius: 14px;
            background: linear-gradient(135deg, var(--purple), var(--purple-light));
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; color: #fff; flex-shrink: 0;
            box-shadow: 0 4px 14px rgba(108, 92, 231, 0.3);
        }
        .form-header h2 {
            font-family: 'Playfair Display', serif; font-size: 21px; font-weight: 700;
            color: var(--text-primary);
        }
        .form-header p { color: var(--text-secondary); font-size: 13px; margin-top: 2px; }

        form { padding: 28px 32px 32px; display: grid; grid-template-columns: 1fr 1fr; gap: 20px 24px; }

        .form-group { display: flex; flex-direction: column; gap: 8px; }
        .form-group.full-width { grid-column: 1 / -1; }

        .form-group label {
            font-size: 12px; font-weight: 600; color: var(--text-secondary);
            text-transform: uppercase; letter-spacing: 0.4px;
            display: flex; align-items: center; gap: 8px;
        }
        .form-group label i { color: var(--gold); font-size: 13px; width: 14px; text-align: center; }

        .form-group input[type="text"],
        .form-group input[type="number"],
        .form-group select,
        .form-group textarea {
            background: var(--bg-tertiary); border: 1px solid var(--border-color);
            border-radius: 8px; padding: 12px 14px; font-family: 'Poppins', sans-serif;
            font-size: 14px; color: var(--text-primary); transition: var(--transition);
            width: 100%;
        }
        .form-group input::placeholder, .form-group textarea::placeholder { color: var(--text-muted); }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none; border-color: var(--purple); background: var(--bg-secondary);
            box-shadow: 0 0 0 3px rgba(108, 92, 231, 0.12);
        }

        .form-group select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath fill='%237f8c8d' d='M6 8 0 0h12z'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right 14px center;
            cursor: pointer;
        }

        .form-group textarea { resize: vertical; min-height: 110px; line-height: 1.6; }

        .form-group small { font-size: 11px; color: var(--text-muted); }

        /* Custom file input */
        .file-drop {
            position: relative; border: 2px dashed var(--border-hover); border-radius: 10px;
            background: var(--bg-tertiary); padding: 24px; text-align: center;
            transition: var(--transition); cursor: pointer;
        }
        .file-drop:hover { border-color: var(--purple); background: var(--bg-hover); }
        .file-drop.has-file { border-style: solid; border-color: var(--success); }
        .file-drop input[type="file"] {
            position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%;
        }
        .file-drop .file-drop-icon { font-size: 28px; color: var(--purple); margin-bottom: 8px; }
        .file-drop .file-drop-text { font-size: 13px; color: var(--text-secondary); font-weight: 500; }
        .file-drop .file-drop-text strong { color: var(--purple); }
        .file-preview {
            display: none; margin-top: 14px; align-items: center; gap: 14px;
            background: var(--bg-tertiary); border: 1px solid var(--border-color);
            border-radius: 8px; padding: 10px;
        }
        .file-preview.active { display: flex; }
        .file-preview img {
            width: 56px; height: 56px; object-fit: cover; border-radius: 6px;
        }
        .file-preview .file-preview-name { font-size: 12px; color: var(--text-primary); font-weight: 500; word-break: break-all; }

        .btn-submit {
            grid-column: 1 / -1; display: inline-flex; align-items: center; justify-content: center;
            gap: 10px; background: linear-gradient(135deg, var(--purple), var(--purple-light));
            color: #fff; padding: 14px 22px; border: none; border-radius: 8px;
            font-weight: 600; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px;
            transition: var(--transition); cursor: pointer; font-family: 'Poppins', sans-serif;
            box-shadow: 0 4px 12px rgba(108, 92, 231, 0.25); margin-top: 6px;
        }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(108, 92, 231, 0.35); }
        .btn-submit:disabled { opacity: 0.7; cursor: not-allowed; transform: none; }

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
        @media (max-width: 992px) {
            .sidebar { width: 220px; transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 24px 20px; }
            .menu-toggle { display: block !important; }
            .chatbot-window { width: 100%; right: 0; bottom: 0; }
            .chatbot-toggle { width: 54px; height: 54px; font-size: 22px; bottom: 16px; right: 16px; display: flex; }
            .sidebar .chatbot-sidebar-btn { display: none; }
        }
        @media (max-width: 768px) {
            .top-bar { flex-direction: column; align-items: flex-start; }
            .top-bar .user-info { width: 100%; justify-content: space-between; }
            form { grid-template-columns: 1fr; padding: 22px; }
            .form-header { padding: 22px; }
            .chatbot-window { max-height: 85vh; }
            .chatbot-window.open { height: 85vh; }
            .chatbot-quick-actions { gap: 4px; padding: 6px 12px 10px; }
            .chatbot-quick-actions button { font-size: 9px; padding: 3px 10px; }
            .chatbot-toggle { display: flex; }
            .sidebar .chatbot-sidebar-btn { display: none; }
        }
        @media (max-width: 480px) {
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
                <?php if ($total_pending > 0): ?><span class="badge"><?php echo $total_pending; ?></span><?php endif; ?>
            </a>
            <a href="add_image.php" class="active"><i class="fas fa-images"></i> Add Design</a>
            <a href="manage_gallery.php"><i class="fas fa-folder"></i> Gallery</a>
        </div>

        <div class="nav-section">
            <div class="section-title">Management</div>
            <a href="messages.php">
                <i class="fas fa-envelope"></i> Messages
                <?php if ($total_unread > 0): ?><span class="badge"><?php echo $total_unread; ?></span><?php endif; ?>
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

        <div class="top-bar">
            <div class="page-title">
                <h1>Add New Design</h1>
                <p>Add a new wedding design to your gallery</p>
            </div>
            <div class="user-info">
                <button class="menu-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>

                <button class="dark-mode-toggle" onclick="toggleDarkMode()" id="darkModeToggle">
                    <span class="toggle-icon" id="darkModeIcon"><i class="fas <?php echo $dark_mode ? 'fa-sun' : 'fa-moon'; ?>"></i></span>
                    <span class="toggle-label" id="darkModeLabel"><?php echo $dark_mode ? 'Light' : 'Dark'; ?></span>
                </button>

                <span class="date-badge"><i class="far fa-calendar-alt"></i> <?php echo date('l, d M Y'); ?></span>
                <div class="avatar">A</div>
            </div>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-<?php echo $msg_type; ?>">
                <span class="alert-icon"><i class="fas fa-<?php echo $msg_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i></span>
                <span><?php echo htmlspecialchars($msg); ?></span>
                <button class="alert-close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>

        <div class="form-wrapper">
            <div class="form-container">
                <div class="form-header">
                    <div class="form-icon"><i class="fas fa-images"></i></div>
                    <div>
                        <h2>Upload Your Creative Design</h2>
                        <p>Fill in the details below to add it to the gallery</p>
                    </div>
                </div>

                <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST" enctype="multipart/form-data" id="uploadForm">

                    <div class="form-group">
                        <label for="title"><i class="fas fa-heading"></i>Design Title</label>
                        <input type="text" id="title" name="title" placeholder="e.g. Royal Kandyan Bridal" value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="price"><i class="fas fa-coins"></i>Price (LKR)</label>
                        <input type="number" id="price" name="price" placeholder="15000" step="100" min="0" value="<?php echo isset($_POST['price']) ? htmlspecialchars($_POST['price']) : ''; ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="category"><i class="fas fa-th-large"></i>Category</label>
                        <select id="category" name="category" onchange="updateSubCategories()" required>
                            <option value="">Select Category</option>
                            <option value="Bridal" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Bridal') ? 'selected' : ''; ?>>Bridal</option>
                            <option value="Groom" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Groom') ? 'selected' : ''; ?>>Groom</option>
                            <option value="Jewelry" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Jewelry') ? 'selected' : ''; ?>>Jewelry</option>
                            <option value="Decoration" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Decoration') ? 'selected' : ''; ?>>Decoration</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="sub_category"><i class="fas fa-filter"></i>Sub-Category</label>
                        <select id="sub_category" name="sub_category" required>
                            <option value="">Select Sub-Category</option>
                            <?php
                            $selected_category = isset($_POST['category']) ? $_POST['category'] : '';
                            $sub_options = getSubCategories($selected_category);
                            foreach ($sub_options as $item) {
                                $selected = (isset($_POST['sub_category']) && $_POST['sub_category'] == $item) ? 'selected' : '';
                                echo '<option value="' . htmlspecialchars($item) . '" ' . $selected . '>' . htmlspecialchars($item) . '</option>';
                            }
                            ?>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label for="description"><i class="fas fa-pen-fancy"></i>Description</label>
                        <textarea id="description" name="description" placeholder="Write a detailed description of the design..." required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    </div>

                    <div class="form-group full-width">
                        <label for="style_tag"><i class="fas fa-tags"></i>Style Tag (Optional)</label>
                        <input type="text" id="style_tag" name="style_tag" placeholder="e.g. Modern, Traditional, Vintage" value="<?php echo isset($_POST['style_tag']) ? htmlspecialchars($_POST['style_tag']) : ''; ?>">
                        <small>Optional: Add style tags like Modern, Traditional, Vintage, etc.</small>
                    </div>

                    <div class="form-group full-width">
                        <label for="image"><i class="fas fa-image"></i>Select Image</label>
                        <div class="file-drop" id="fileDrop">
                            <input type="file" id="image" name="image" accept="image/*" required>
                            <div class="file-drop-icon"><i class="fas fa-cloud-upload-alt"></i></div>
                            <div class="file-drop-text"><strong>Click to upload</strong> or drag an image here</div>
                        </div>
                        <div class="file-preview" id="filePreview">
                            <img id="filePreviewImg" src="" alt="Preview">
                            <span class="file-preview-name" id="filePreviewName"></span>
                        </div>
                        <small>Allowed: JPG, PNG, GIF, WEBP, SVG (Max: 5MB)</small>
                    </div>

                    <button type="submit" name="submit" class="btn-submit" id="submitBtn">
                        <i class="fas fa-cloud-upload-alt"></i> Upload Design
                    </button>
                </form>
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
        function updateSubCategories() {
            var category = document.getElementById("category").value;
            var subCategory = document.getElementById("sub_category");
            subCategory.innerHTML = '<option value="">Select Sub-Category</option>';

            var options = [];
            if (category === "Bridal") {
                options = ["Frock", "Kandyan", "Lehenga", "Saree", "Western", "Traditional"];
            } else if (category === "Groom") {
                options = ["Nilame Attire", "Full Suit", "Sherwani", "Traditional"];
            } else if (category === "Jewelry") {
                options = ["Gold Set", "Silver Set", "Earrings", "Necklace", "Bangles", "Rings"];
            } else if (category === "Decoration") {
                options = ["Poruwa", "Backdrop", "Table Setup", "Flower Arrangement", "Lighting"];
            }

            options.forEach(function(item) {
                var el = document.createElement("option");
                el.textContent = item;
                el.value = item;
                subCategory.appendChild(el);
            });
        }

        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('active');
        }
        function closeSidebar() {
            document.getElementById('sidebar').classList.remove('open');
            document.getElementById('sidebarOverlay').classList.remove('active');
        }

        // Image preview
        document.getElementById('image').addEventListener('change', function(e) {
            var file = e.target.files[0];
            var drop = document.getElementById('fileDrop');
            var preview = document.getElementById('filePreview');
            if (file) {
                drop.classList.add('has-file');
                document.querySelector('.file-drop-text').innerHTML = '<strong>' + file.name + '</strong> selected';
                document.getElementById('filePreviewName').textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
                if (file.type.startsWith('image/') && file.type !== 'image/svg+xml') {
                    var reader = new FileReader();
                    reader.onload = function(ev) {
                        document.getElementById('filePreviewImg').src = ev.target.result;
                        preview.classList.add('active');
                    };
                    reader.readAsDataURL(file);
                } else {
                    preview.classList.remove('active');
                }
            }
        });

        // Form validation
        document.getElementById('uploadForm').addEventListener('submit', function(e) {
            var title = document.getElementById('title').value.trim();
            var price = document.getElementById('price').value;
            var category = document.getElementById('category').value;
            var subCategory = document.getElementById('sub_category').value;
            var description = document.getElementById('description').value.trim();
            var image = document.getElementById('image').value;

            if (!title || !price || !category || !subCategory || !description || !image) {
                e.preventDefault();
                alert('Please fill in all fields');
                return false;
            }
            if (parseFloat(price) < 0) {
                e.preventDefault();
                alert('Price must be a positive number');
                return false;
            }
            if (description.length < 10) {
                e.preventDefault();
                alert('Description must be at least 10 characters long');
                return false;
            }

            document.getElementById('submitBtn').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';
            setTimeout(function() {
                document.getElementById('submitBtn').disabled = true;
            }, 0);
            return true;
        });

        // Auto hide alerts
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(function() { alert.style.display = 'none'; }, 500);
            });
        }, 5000);

        // Dark mode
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

            fetch('add_image.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'toggle_dark_mode=1'
            })
            .then(response => response.json())
            .then(data => console.log('Dark mode toggled:', data.dark_mode))
            .catch(error => console.error('Error saving dark mode:', error));
        }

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

            fetch('add_image.php', {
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