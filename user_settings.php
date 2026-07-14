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
// GET USER LANGUAGE
// ============================================================
if (!isset($_SESSION['user_lang'])) {
    $_SESSION['user_lang'] = 'si';
}
$current_lang = $_SESSION['user_lang'];

// ============================================================
// TRANSLATIONS
// ============================================================
$translations = [
    'en' => [
        'page_title' => 'Advanced Settings',
        'page_subtitle' => 'Fine-tune your experience with advanced options',
        'back_to_settings' => 'Back to Settings',
        'privacy' => 'Privacy & Security',
        'account' => 'Account Management',
        'preferences' => 'Advanced Preferences',
        'data' => 'Data & Backup',
        'two_factor_auth' => 'Two-Factor Authentication',
        'two_factor_desc' => 'Add an extra layer of security to your account',
        'enable_2fa' => 'Enable 2FA',
        'disable_2fa' => 'Disable 2FA',
        'session_management' => 'Session Management',
        'active_sessions' => 'Active Sessions',
        'current_session' => 'Current Session',
        'last_active' => 'Last Active',
        'device' => 'Device',
        'location' => 'Location',
        'logout_all' => 'Logout All Devices',
        'logout_all_desc' => 'This will log you out from all devices except this one',
        'delete_account' => 'Delete Account',
        'delete_account_desc' => 'Permanently delete your account and all associated data',
        'delete_warning' => 'This action cannot be undone. All your data including bookings, settings, and profile information will be permanently deleted.',
        'confirm_delete' => 'I understand the consequences and want to delete my account',
        'delete_account_btn' => 'Delete My Account',
        'export_data' => 'Export Data',
        'export_data_desc' => 'Download all your data in JSON format',
        'export_btn' => 'Export Data',
        'notification_settings' => 'Notification Settings',
        'booking_reminders' => 'Booking Reminders',
        'booking_reminders_desc' => 'Receive reminders 24 hours before your event',
        'promotional_emails' => 'Promotional Emails',
        'promotional_emails_desc' => 'Receive special offers and updates',
        'sms_notifications' => 'SMS Notifications',
        'sms_notifications_desc' => 'Receive SMS alerts for important updates',
        'privacy_settings' => 'Privacy Settings',
        'profile_visibility' => 'Profile Visibility',
        'public' => 'Public',
        'private' => 'Private',
        'only_me' => 'Only Me',
        'show_email' => 'Show Email Address',
        'show_phone' => 'Show Phone Number',
        'cookie_preferences' => 'Cookie Preferences',
        'analytics_cookies' => 'Analytics Cookies',
        'analytics_cookies_desc' => 'Allow us to collect anonymous usage data',
        'marketing_cookies' => 'Marketing Cookies',
        'marketing_cookies_desc' => 'Allow personalized advertisements',
        'save_changes' => 'Save Changes',
        'settings_updated' => 'Settings updated successfully!',
        'error_occurred' => 'An error occurred. Please try again.',
        'account_deleted' => 'Account deleted successfully!',
        'data_exported' => 'Data exported successfully!',
        'all_sessions_logged_out' => 'All sessions logged out successfully!',
        'two_factor_enabled' => 'Two-factor authentication enabled!',
        'two_factor_disabled' => 'Two-factor authentication disabled!',
    ],
    'si' => [
        'page_title' => 'උසස් සැකසුම්',
        'page_subtitle' => 'උසස් විකල්ප සමඟ ඔබගේ අත්දැකීම් සියුම් ලෙස සකසන්න',
        'back_to_settings' => 'සැකසුම් වෙත ආපසු',
        'privacy' => 'පෞද්ගලිකත්වය සහ ආරක්ෂාව',
        'account' => 'ගිණුම් කළමනාකරණය',
        'preferences' => 'උසස් මනාපයන්',
        'data' => 'දත්ත සහ උපස්ථ',
        'two_factor_auth' => 'ද්වි-සාධක සත්‍යාපනය',
        'two_factor_desc' => 'ඔබගේ ගිණුමට අමතර ආරක්ෂිත තට්ටුවක් එක් කරන්න',
        'enable_2fa' => '2FA සක්‍රිය කරන්න',
        'disable_2fa' => '2FA අක්‍රිය කරන්න',
        'session_management' => 'සැසි කළමනාකරණය',
        'active_sessions' => 'ක්‍රියාකාරී සැසි',
        'current_session' => 'වත්මන් සැසිය',
        'last_active' => 'අවසන් ක්‍රියාකාරීත්වය',
        'device' => 'උපාංගය',
        'location' => 'ස්ථානය',
        'logout_all' => 'සියලු උපාංග වලින් ඉවත් වන්න',
        'logout_all_desc' => 'මෙය ඔබ මෙම උපාංගය හැර අනෙකුත් සියලුම උපාංග වලින් ඉවත් කරනු ඇත',
        'delete_account' => 'ගිණුම මකන්න',
        'delete_account_desc' => 'ඔබගේ ගිණුම සහ සියලු ආශ්‍රිත දත්ත ස්ථිරව මකන්න',
        'delete_warning' => 'මෙම ක්‍රියාව ආපසු හැරවිය නොහැක. ඔබගේ බුකින්, සැකසුම් සහ පැතිකඩ තොරතුරු ඇතුළු සියලු දත්ත ස්ථිරව මකනු ලැබේ.',
        'confirm_delete' => 'මම ප්‍රතිවිපාක තේරුම් ගෙන මගේ ගිණුම මකා දැමීමට කැමතියි',
        'delete_account_btn' => 'මගේ ගිණුම මකන්න',
        'export_data' => 'දත්ත අපනයනය',
        'export_data_desc' => 'ඔබගේ සියලු දත්ත JSON ආකෘතියෙන් බාගන්න',
        'export_btn' => 'දත්ත අපනයනය',
        'notification_settings' => 'දැනුම්දීම් සැකසුම්',
        'booking_reminders' => 'බුකින් මතක් කිරීම්',
        'booking_reminders_desc' => 'ඔබගේ උත්සවයට පැය 24 කට පෙර මතක් කිරීම් ලබා ගන්න',
        'promotional_emails' => 'ප්‍රවර්ධන විද්‍යුත් තැපැල්',
        'promotional_emails_desc' => 'විශේෂ දීමනා සහ යාවත්කාලීන කිරීම් ලබා ගන්න',
        'sms_notifications' => 'SMS දැනුම්දීම්',
        'sms_notifications_desc' => 'වැදගත් යාවත්කාලීන කිරීම් සඳහා SMS ඇඟවීම් ලබා ගන්න',
        'privacy_settings' => 'පෞද්ගලිකත්ව සැකසුම්',
        'profile_visibility' => 'පැතිකඩ දෘශ්‍යතාව',
        'public' => 'ප්‍රසිද්ධ',
        'private' => 'පෞද්ගලික',
        'only_me' => 'මට පමණයි',
        'show_email' => 'විද්‍යුත් තැපැල් ලිපිනය පෙන්වන්න',
        'show_phone' => 'දුරකථන අංකය පෙන්වන්න',
        'cookie_preferences' => 'කුකී මනාපයන්',
        'analytics_cookies' => 'විශ්ලේෂණ කුකී',
        'analytics_cookies_desc' => 'නිර්නාමික භාවිත දත්ත එකතු කිරීමට අපට ඉඩ දෙන්න',
        'marketing_cookies' => 'අලෙවිකරණ කුකී',
        'marketing_cookies_desc' => 'පුද්ගලීකරණය කළ දැන්වීම් සඳහා ඉඩ දෙන්න',
        'save_changes' => 'වෙනස්කම් සුරකින්න',
        'settings_updated' => 'සැකසුම් සාර්ථකව යාවත්කාලීන කරන ලදී!',
        'error_occurred' => 'දෝෂයක් සිදු විය. කරුණාකර නැවත උත්සාහ කරන්න.',
        'account_deleted' => 'ගිණුම සාර්ථකව මකා දමන ලදී!',
        'data_exported' => 'දත්ත සාර්ථකව අපනයනය කරන ලදී!',
        'all_sessions_logged_out' => 'සියලු සැසි සාර්ථකව ඉවත් කරන ලදී!',
        'two_factor_enabled' => 'ද්වි-සාධක සත්‍යාපනය සක්‍රිය කරන ලදී!',
        'two_factor_disabled' => 'ද්වි-සාධක සත්‍යාපනය අක්‍රිය කරන ලදී!',
    ]
];

$lang = $translations[$current_lang] ?? $translations['si'];

// ============================================================
// CREATE ADVANCED SETTINGS TABLE
// ============================================================
$adv_table_check = mysqli_query($conn, "SHOW TABLES LIKE 'advanced_settings'");
if (mysqli_num_rows($adv_table_check) == 0) {
    $create_adv = "CREATE TABLE advanced_settings (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        user_id INT(11) NOT NULL UNIQUE,
        two_factor_enabled TINYINT(1) DEFAULT 0,
        profile_visibility VARCHAR(20) DEFAULT 'public',
        show_email TINYINT(1) DEFAULT 1,
        show_phone TINYINT(1) DEFAULT 1,
        booking_reminders TINYINT(1) DEFAULT 1,
        promotional_emails TINYINT(1) DEFAULT 1,
        sms_notifications TINYINT(1) DEFAULT 0,
        analytics_cookies TINYINT(1) DEFAULT 1,
        marketing_cookies TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    mysqli_query($conn, $create_adv);
}

// ============================================================
// GET ADVANCED SETTINGS
// ============================================================
$adv_settings = [];
$q_adv = mysqli_query($conn, "SELECT * FROM advanced_settings WHERE user_id = $user_id");
if ($q_adv && mysqli_num_rows($q_adv) > 0) {
    $adv_settings = mysqli_fetch_assoc($q_adv);
} else {
    $insert_adv = "INSERT INTO advanced_settings (user_id) VALUES ($user_id)";
    mysqli_query($conn, $insert_adv);
    $q_adv = mysqli_query($conn, "SELECT * FROM advanced_settings WHERE user_id = $user_id");
    $adv_settings = mysqli_fetch_assoc($q_adv);
}

// ============================================================
// HANDLE POST REQUESTS
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Update Advanced Settings
    if (isset($_POST['update_advanced_settings'])) {
        $two_factor = isset($_POST['two_factor_enabled']) ? '1' : '0';
        $profile_visibility = mysqli_real_escape_string($conn, $_POST['profile_visibility'] ?? 'public');
        $show_email = isset($_POST['show_email']) ? '1' : '0';
        $show_phone = isset($_POST['show_phone']) ? '1' : '0';
        $booking_reminders = isset($_POST['booking_reminders']) ? '1' : '0';
        $promotional_emails = isset($_POST['promotional_emails']) ? '1' : '0';
        $sms_notifications = isset($_POST['sms_notifications']) ? '1' : '0';
        $analytics_cookies = isset($_POST['analytics_cookies']) ? '1' : '0';
        $marketing_cookies = isset($_POST['marketing_cookies']) ? '1' : '0';
        
        $update_adv = "UPDATE advanced_settings SET 
                        two_factor_enabled = '$two_factor',
                        profile_visibility = '$profile_visibility',
                        show_email = '$show_email',
                        show_phone = '$show_phone',
                        booking_reminders = '$booking_reminders',
                        promotional_emails = '$promotional_emails',
                        sms_notifications = '$sms_notifications',
                        analytics_cookies = '$analytics_cookies',
                        marketing_cookies = '$marketing_cookies'
                        WHERE user_id = $user_id";
        
        if (mysqli_query($conn, $update_adv)) {
            $message = $lang['settings_updated'];
            $message_type = 'success';
            $q_adv = mysqli_query($conn, "SELECT * FROM advanced_settings WHERE user_id = $user_id");
            $adv_settings = mysqli_fetch_assoc($q_adv);
        } else {
            $message = $lang['error_occurred'];
            $message_type = 'error';
        }
    }
    
    // Logout All Devices
    if (isset($_POST['logout_all'])) {
        // Delete all sessions except current
        $session_id = session_id();
        $delete_sessions = "DELETE FROM user_sessions WHERE user_id = $user_id AND session_id != '$session_id'";
        mysqli_query($conn, $delete_sessions);
        $message = $lang['all_sessions_logged_out'];
        $message_type = 'success';
    }
    
    // Export Data
    if (isset($_POST['export_data'])) {
        $user_data = [];
        
        // Get user info
        $q_user = mysqli_query($conn, "SELECT id, name, email, phone, address, created_at FROM users WHERE id = $user_id");
        $user_data['user'] = mysqli_fetch_assoc($q_user);
        
        // Get bookings
        $q_bookings = mysqli_query($conn, "SELECT * FROM bookings WHERE user_id = $user_id");
        $user_data['bookings'] = [];
        while ($row = mysqli_fetch_assoc($q_bookings)) {
            $user_data['bookings'][] = $row;
        }
        
        // Get settings
        $q_settings = mysqli_query($conn, "SELECT * FROM user_settings WHERE user_id = $user_id");
        $user_data['settings'] = mysqli_fetch_assoc($q_settings);
        
        // Get advanced settings
        $q_adv = mysqli_query($conn, "SELECT * FROM advanced_settings WHERE user_id = $user_id");
        $user_data['advanced_settings'] = mysqli_fetch_assoc($q_adv);
        
        // Output JSON
        $json = json_encode($user_data, JSON_PRETTY_PRINT);
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="user_data_' . $user_id . '_' . date('Y-m-d') . '.json"');
        echo $json;
        exit();
    }
    
    // Delete Account
    if (isset($_POST['delete_account']) && isset($_POST['confirm_delete'])) {
        $confirm = $_POST['confirm_delete'] ?? '';
        if ($confirm === 'yes') {
            // Delete user (cascade will delete all related data)
            $delete_user = "DELETE FROM users WHERE id = $user_id";
            if (mysqli_query($conn, $delete_user)) {
                session_destroy();
                $message = $lang['account_deleted'];
                $message_type = 'success';
                header("Location: index.php?deleted=success");
                exit();
            }
        }
    }
}

// ============================================================
// GET USER DATA
// ============================================================
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
$user = mysqli_fetch_assoc($user_query);

// Get active sessions (if table exists)
$active_sessions = [];
$session_table_check = mysqli_query($conn, "SHOW TABLES LIKE 'user_sessions'");
if (mysqli_num_rows($session_table_check) > 0) {
    $q_sessions = mysqli_query($conn, "SELECT * FROM user_sessions WHERE user_id = $user_id ORDER BY last_active DESC LIMIT 10");
    while ($row = mysqli_fetch_assoc($q_sessions)) {
        $active_sessions[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $lang['page_title']; ?> | EverGlow.lk</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --bg-primary: #f5f6fa;
            --bg-secondary: #ffffff;
            --bg-tertiary: #f0f2f5;
            --text-primary: #2c3e50;
            --text-secondary: #7f8c8d;
            --text-muted: #bdc3c7;
            --border-color: rgba(0,0,0,0.06);
            --shadow: rgba(0,0,0,0.06);
            --shadow-hover: rgba(0,0,0,0.1);
            --gold: #f9ca24;
            --purple: #6c5ce7;
            --purple-light: #a29bfe;
            --success: #00b894;
            --danger: #e17055;
            --warning: #fdcb6e;
            --radius: 12px;
            --transition: all 0.3s ease;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            min-height: 100vh;
        }

        /* ============================================================
           NAVBAR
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
        }

        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            font-weight: 700;
            color: #fff;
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
            padding-bottom: 4px;
            position: relative;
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
        nav ul li a.active::after { width: 100%; }
        nav ul li a:hover,
        nav ul li a.active { color: var(--gold); }

        .btn-back {
            display: inline-block !important;
            background: rgba(108, 92, 231, 0.12);
            color: #a29bfe !important;
            padding: 6px 18px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: var(--transition);
            border: 1px solid rgba(108, 92, 231, 0.15);
        }
        .btn-back:hover {
            background: var(--purple);
            color: #fff !important;
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(108, 92, 231, 0.3);
        }
        .btn-back::after { display: none !important; }

        .hamburger {
            display: none;
            flex-direction: column;
            gap: 5px;
            cursor: pointer;
        }
        .hamburger span {
            width: 28px;
            height: 2px;
            background: #fff;
            border-radius: 3px;
            transition: var(--transition);
        }
        #menu-toggle { display: none; }

        /* ============================================================
           MAIN CONTENT
           ============================================================ */
        .main-content {
            padding-top: 90px;
            padding-bottom: 60px;
            max-width: 1000px;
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
            font-size: 30px;
            font-weight: 700;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .page-header h1 i { color: var(--gold); }
        .page-header p {
            color: var(--text-secondary);
            font-size: 14px;
            margin-top: 4px;
        }

        .page-header .header-actions {
            display: flex;
            gap: 12px;
            margin-top: 12px;
            flex-wrap: wrap;
        }

        /* ============================================================
           SETTINGS CARDS
           ============================================================ */
        .settings-card {
            background: var(--bg-secondary);
            border-radius: var(--radius);
            padding: 28px 32px;
            border: 1px solid var(--border-color);
            box-shadow: 0 2px 8px var(--shadow);
            transition: var(--transition);
            margin-bottom: 24px;
        }
        .settings-card:hover { box-shadow: 0 4px 16px var(--shadow-hover); }

        .settings-card .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--border-color);
        }

        .settings-card .card-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            font-weight: 700;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .settings-card .card-header h2 i { color: var(--gold); }
        .settings-card .card-header .badge {
            background: var(--purple);
            color: #fff;
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.3px;
        }

        .form-group {
            margin-bottom: 16px;
        }
        .form-group label {
            display: block;
            font-size: 11px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .form-group select {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 13px;
            font-family: 'Poppins', sans-serif;
            transition: var(--transition);
            background: var(--bg-secondary);
            color: var(--text-primary);
        }
        .form-group select:focus {
            outline: none;
            border-color: var(--purple);
            box-shadow: 0 0 0 3px rgba(108,92,231,0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .btn-submit {
            padding: 10px 28px;
            background: linear-gradient(135deg, var(--purple), var(--purple-light));
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-family: 'Poppins', sans-serif;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(108,92,231,0.3);
        }

        .btn-danger {
            padding: 10px 28px;
            background: linear-gradient(135deg, var(--danger), #c0392b);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-family: 'Poppins', sans-serif;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(225, 112, 85, 0.4);
        }

        .btn-outline {
            padding: 10px 28px;
            background: transparent;
            color: var(--purple);
            border: 2px solid var(--purple);
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-family: 'Poppins', sans-serif;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-outline:hover {
            background: var(--purple);
            color: #fff;
        }

        /* ============================================================
           TOGGLE SWITCH
           ============================================================ */
        .toggle-group {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 12px 0;
            border-bottom: 1px solid var(--border-color);
        }
        .toggle-group:last-child { border-bottom: none; }
        .toggle-group label { margin-bottom: 0 !important; cursor: pointer; }

        .toggle-switch {
            position: relative;
            width: 50px;
            height: 28px;
            flex-shrink: 0;
        }
        .toggle-switch input { opacity: 0; width: 0; height: 0; }
        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: #bdc3c7;
            transition: var(--transition);
            border-radius: 34px;
        }
        .toggle-slider::before {
            content: "";
            position: absolute;
            height: 20px;
            width: 20px;
            left: 4px;
            bottom: 4px;
            background: white;
            transition: var(--transition);
            border-radius: 50%;
        }
        .toggle-switch input:checked + .toggle-slider { background: var(--purple); }
        .toggle-switch input:checked + .toggle-slider::before { transform: translateX(22px); }

        .toggle-label {
            font-size: 13px;
            font-weight: 500;
            color: var(--text-primary);
        }
        .toggle-description {
            font-size: 12px;
            color: var(--text-secondary);
            margin-top: 2px;
        }

        /* ============================================================
           SESSION ITEMS
           ============================================================ */
        .session-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 16px;
            background: var(--bg-tertiary);
            border-radius: 8px;
            margin-bottom: 8px;
            border: 1px solid var(--border-color);
        }
        .session-item .session-info { display: flex; align-items: center; gap: 12px; }
        .session-item .session-info i { font-size: 20px; color: var(--purple); }
        .session-item .session-info .details .device { font-weight: 600; font-size: 13px; }
        .session-item .session-info .details .meta { font-size: 11px; color: var(--text-secondary); }
        .session-item .current-badge {
            background: var(--success);
            color: #fff;
            padding: 2px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
        }

        /* ============================================================
           DANGER ZONE
           ============================================================ */
        .danger-zone {
            border: 2px solid var(--danger);
            border-radius: var(--radius);
            padding: 24px;
            background: rgba(225, 112, 85, 0.03);
        }
        .danger-zone .danger-header {
            color: var(--danger);
            font-weight: 700;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
        }
        .danger-zone .danger-warning {
            color: var(--text-secondary);
            font-size: 13px;
            margin-bottom: 16px;
        }
        .danger-zone .confirm-check {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 12px 0;
        }
        .danger-zone .confirm-check input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        .danger-zone .confirm-check label {
            font-size: 13px;
            cursor: pointer;
        }

        /* ============================================================
           TOAST NOTIFICATION
           ============================================================ */
        .toast-container {
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 999;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .toast {
            padding: 14px 22px;
            border-radius: var(--radius);
            background: var(--bg-secondary);
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            border-left: 4px solid var(--success);
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.3s ease;
            transform: translateX(120%);
            transition: transform 0.3s ease;
            border: 1px solid var(--border-color);
            min-width: 300px;
            max-width: 450px;
        }
        .toast.show { transform: translateX(0); }
        .toast.success { border-left-color: var(--success); }
        .toast.error { border-left-color: var(--danger); }
        .toast .toast-icon { font-size: 18px; }
        .toast.success .toast-icon { color: var(--success); }
        .toast.error .toast-icon { color: var(--danger); }
        .toast .toast-message { flex: 1; font-size: 13px; color: var(--text-primary); }
        .toast .toast-close {
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
            font-size: 16px;
            transition: var(--transition);
        }
        .toast .toast-close:hover { color: var(--text-primary); }

        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        /* ============================================================
           RESPONSIVE
           ============================================================ */
        @media (max-width: 992px) {
            nav { padding: 12px 25px; }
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
            .hamburger { display: flex; }
        }

        @media (max-width: 768px) {
            .main-content {
                padding-top: 80px;
                padding-left: 16px;
                padding-right: 16px;
            }
            .page-header h1 { font-size: 24px; }
            .settings-card { padding: 20px; }
            .form-row { grid-template-columns: 1fr; }
            .settings-card .card-header { flex-direction: column; align-items: flex-start; gap: 8px; }
            .toast { min-width: auto; width: calc(100% - 40px); }
            .session-item { flex-direction: column; align-items: flex-start; gap: 8px; }
            .session-item .current-badge { align-self: flex-start; }
        }

        @media (max-width: 480px) {
            .main-content { padding: 70px 12px 40px; }
            .page-header h1 { font-size: 20px; }
            .settings-card { padding: 16px; }
            .btn-submit, .btn-danger, .btn-outline { width: 100%; justify-content: center; }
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
            <li><a href="user_settings.php"><?php echo $lang['back_to_settings']; ?></a></li>
            <li><a href="index.php">Home</a></li>
            <li><a href="gallery.php">Gallery</a></li>
            <li><a href="profile.php">Profile</a></li>
            <li><a href="logout.php" class="btn-back"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </nav>

    <!-- MAIN CONTENT -->
    <div class="main-content">

        <!-- Toast Container -->
        <div class="toast-container">
            <?php if ($message): ?>
                <div class="toast <?php echo $message_type; ?> show" id="toast">
                    <span class="toast-icon"><i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i></span>
                    <span class="toast-message"><?php echo $message; ?></span>
                    <button class="toast-close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                </div>
            <?php endif; ?>
        </div>

        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="fas fa-cogs"></i> <?php echo $lang['page_title']; ?></h1>
            <p><?php echo $lang['page_subtitle']; ?></p>
            <div class="header-actions">
                <a href="user_settings.php" class="btn-outline" style="padding:8px 20px;font-size:12px;">
                    <i class="fas fa-arrow-left"></i> <?php echo $lang['back_to_settings']; ?>
                </a>
            </div>
        </div>

        <!-- ============================================================
             PRIVACY & SECURITY
             ============================================================ -->
        <div class="settings-card">
            <div class="card-header">
                <h2><i class="fas fa-shield-alt"></i> <?php echo $lang['privacy']; ?></h2>
                <span class="badge"><i class="fas fa-lock"></i> Secure</span>
            </div>

            <form method="POST" action="">
                <!-- Two-Factor Authentication -->
                <div class="toggle-group">
                    <div class="toggle-switch">
                        <input type="checkbox" id="two_factor_enabled" 
                               name="two_factor_enabled" 
                               value="1" <?php echo isset($adv_settings['two_factor_enabled']) && $adv_settings['two_factor_enabled'] == '1' ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </div>
                    <div>
                        <label for="two_factor_enabled" class="toggle-label">
                            <?php echo $lang['two_factor_auth']; ?>
                        </label>
                        <div class="toggle-description"><?php echo $lang['two_factor_desc']; ?></div>
                    </div>
                </div>

                <!-- Profile Visibility -->
                <div class="form-group" style="margin-top:16px;">
                    <label><?php echo $lang['profile_visibility']; ?></label>
                    <select name="profile_visibility">
                        <option value="public" <?php echo ($adv_settings['profile_visibility'] ?? 'public') == 'public' ? 'selected' : ''; ?>>
                            <?php echo $lang['public']; ?>
                        </option>
                        <option value="private" <?php echo ($adv_settings['profile_visibility'] ?? 'public') == 'private' ? 'selected' : ''; ?>>
                            <?php echo $lang['private']; ?>
                        </option>
                        <option value="only_me" <?php echo ($adv_settings['profile_visibility'] ?? 'public') == 'only_me' ? 'selected' : ''; ?>>
                            <?php echo $lang['only_me']; ?>
                        </option>
                    </select>
                </div>

                <div class="form-row" style="margin-top:12px;">
                    <div class="toggle-group" style="border-bottom:none;padding:8px 0;">
                        <div class="toggle-switch">
                            <input type="checkbox" id="show_email" 
                                   name="show_email" 
                                   value="1" <?php echo isset($adv_settings['show_email']) && $adv_settings['show_email'] == '1' ? 'checked' : ''; ?>>
                            <span class="toggle-slider"></span>
                        </div>
                        <div>
                            <label for="show_email" class="toggle-label"><?php echo $lang['show_email']; ?></label>
                        </div>
                    </div>
                    <div class="toggle-group" style="border-bottom:none;padding:8px 0;">
                        <div class="toggle-switch">
                            <input type="checkbox" id="show_phone" 
                                   name="show_phone" 
                                   value="1" <?php echo isset($adv_settings['show_phone']) && $adv_settings['show_phone'] == '1' ? 'checked' : ''; ?>>
                            <span class="toggle-slider"></span>
                        </div>
                        <div>
                            <label for="show_phone" class="toggle-label"><?php echo $lang['show_phone']; ?></label>
                        </div>
                    </div>
                </div>

                <button type="submit" name="update_advanced_settings" class="btn-submit" style="margin-top:12px;">
                    <i class="fas fa-save"></i> <?php echo $lang['save_changes']; ?>
                </button>
            </form>
        </div>

        <!-- ============================================================
             NOTIFICATION SETTINGS
             ============================================================ -->
        <div class="settings-card">
            <div class="card-header">
                <h2><i class="fas fa-bell"></i> <?php echo $lang['notification_settings']; ?></h2>
                <span class="badge"><i class="fas fa-sliders-h"></i> Customize</span>
            </div>

            <form method="POST" action="">
                <div class="toggle-group">
                    <div class="toggle-switch">
                        <input type="checkbox" id="booking_reminders" 
                               name="booking_reminders" 
                               value="1" <?php echo isset($adv_settings['booking_reminders']) && $adv_settings['booking_reminders'] == '1' ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </div>
                    <div>
                        <label for="booking_reminders" class="toggle-label"><?php echo $lang['booking_reminders']; ?></label>
                        <div class="toggle-description"><?php echo $lang['booking_reminders_desc']; ?></div>
                    </div>
                </div>

                <div class="toggle-group">
                    <div class="toggle-switch">
                        <input type="checkbox" id="promotional_emails" 
                               name="promotional_emails" 
                               value="1" <?php echo isset($adv_settings['promotional_emails']) && $adv_settings['promotional_emails'] == '1' ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </div>
                    <div>
                        <label for="promotional_emails" class="toggle-label"><?php echo $lang['promotional_emails']; ?></label>
                        <div class="toggle-description"><?php echo $lang['promotional_emails_desc']; ?></div>
                    </div>
                </div>

                <div class="toggle-group">
                    <div class="toggle-switch">
                        <input type="checkbox" id="sms_notifications" 
                               name="sms_notifications" 
                               value="1" <?php echo isset($adv_settings['sms_notifications']) && $adv_settings['sms_notifications'] == '1' ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </div>
                    <div>
                        <label for="sms_notifications" class="toggle-label"><?php echo $lang['sms_notifications']; ?></label>
                        <div class="toggle-description"><?php echo $lang['sms_notifications_desc']; ?></div>
                    </div>
                </div>

                <button type="submit" name="update_advanced_settings" class="btn-submit" style="margin-top:12px;">
                    <i class="fas fa-save"></i> <?php echo $lang['save_changes']; ?>
                </button>
            </form>
        </div>

        <!-- ============================================================
             COOKIE PREFERENCES
             ============================================================ -->
        <div class="settings-card">
            <div class="card-header">
                <h2><i class="fas fa-cookie-bite"></i> <?php echo $lang['cookie_preferences']; ?></h2>
                <span class="badge"><i class="fas fa-cookie"></i> Cookies</span>
            </div>

            <form method="POST" action="">
                <div class="toggle-group">
                    <div class="toggle-switch">
                        <input type="checkbox" id="analytics_cookies" 
                               name="analytics_cookies" 
                               value="1" <?php echo isset($adv_settings['analytics_cookies']) && $adv_settings['analytics_cookies'] == '1' ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </div>
                    <div>
                        <label for="analytics_cookies" class="toggle-label"><?php echo $lang['analytics_cookies']; ?></label>
                        <div class="toggle-description"><?php echo $lang['analytics_cookies_desc']; ?></div>
                    </div>
                </div>

                <div class="toggle-group">
                    <div class="toggle-switch">
                        <input type="checkbox" id="marketing_cookies" 
                               name="marketing_cookies" 
                               value="1" <?php echo isset($adv_settings['marketing_cookies']) && $adv_settings['marketing_cookies'] == '1' ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </div>
                    <div>
                        <label for="marketing_cookies" class="toggle-label"><?php echo $lang['marketing_cookies']; ?></label>
                        <div class="toggle-description"><?php echo $lang['marketing_cookies_desc']; ?></div>
                    </div>
                </div>

                <button type="submit" name="update_advanced_settings" class="btn-submit" style="margin-top:12px;">
                    <i class="fas fa-save"></i> <?php echo $lang['save_changes']; ?>
                </button>
            </form>
        </div>

        <!-- ============================================================
             SESSION MANAGEMENT
             ============================================================ -->
        <div class="settings-card">
            <div class="card-header">
                <h2><i class="fas fa-desktop"></i> <?php echo $lang['session_management']; ?></h2>
                <span class="badge"><?php echo count($active_sessions) + 1; ?> Active</span>
            </div>

            <div class="session-item" style="border:2px solid var(--success);background:rgba(0,184,148,0.05);">
                <div class="session-info">
                    <i class="fas fa-laptop"></i>
                    <div class="details">
                        <div class="device"><?php echo $lang['current_session']; ?></div>
                        <div class="meta"><?php echo $lang['last_active']; ?>: <?php echo date('d M Y, H:i'); ?></div>
                    </div>
                </div>
                <span class="current-badge"><i class="fas fa-check-circle"></i> Current</span>
            </div>

            <?php foreach ($active_sessions as $session): ?>
            <div class="session-item">
                <div class="session-info">
                    <i class="fas fa-<?php echo strpos($session['user_agent'] ?? '', 'Mobile') !== false ? 'mobile-alt' : 'laptop'; ?>"></i>
                    <div class="details">
                        <div class="device"><?php echo htmlspecialchars($session['device_name'] ?? $session['user_agent'] ?? 'Unknown Device'); ?></div>
                        <div class="meta">
                            <?php echo $lang['last_active']; ?>: <?php echo date('d M Y, H:i', strtotime($session['last_active'] ?? 'now')); ?>
                            <?php if (!empty($session['location'])): ?>
                                • 📍 <?php echo htmlspecialchars($session['location']); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <form method="POST" action="" style="margin-top:12px;">
                <button type="submit" name="logout_all" class="btn-danger" onclick="return confirm('<?php echo $lang['logout_all_desc']; ?>?')">
                    <i class="fas fa-sign-out-alt"></i> <?php echo $lang['logout_all']; ?>
                </button>
            </form>
        </div>

        <!-- ============================================================
             DATA & BACKUP
             ============================================================ -->
        <div class="settings-card">
            <div class="card-header">
                <h2><i class="fas fa-database"></i> <?php echo $lang['data']; ?></h2>
                <span class="badge"><i class="fas fa-cloud-upload-alt"></i> Backup</span>
            </div>

            <div style="display:flex;gap:12px;flex-wrap:wrap;">
                <form method="POST" action="">
                    <button type="submit" name="export_data" class="btn-submit">
                        <i class="fas fa-download"></i> <?php echo $lang['export_btn']; ?>
                    </button>
                </form>
                <div style="display:flex;align-items:center;font-size:12px;color:var(--text-secondary);">
                    <i class="fas fa-info-circle"></i> <?php echo $lang['export_data_desc']; ?>
                </div>
            </div>
        </div>

        <!-- ============================================================
             DANGER ZONE - DELETE ACCOUNT
             ============================================================ -->
        <div class="settings-card danger-zone">
            <div class="danger-header">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo $lang['delete_account']; ?>
            </div>
            <div class="danger-warning">
                <?php echo $lang['delete_warning']; ?>
            </div>

            <form method="POST" action="" onsubmit="return confirm('<?php echo $lang['delete_warning']; ?>')">
                <div class="confirm-check">
                    <input type="checkbox" id="confirm_delete" name="confirm_delete" value="yes" required>
                    <label for="confirm_delete"><?php echo $lang['confirm_delete']; ?></label>
                </div>
                <button type="submit" name="delete_account" class="btn-danger">
                    <i class="fas fa-trash-alt"></i> <?php echo $lang['delete_account_btn']; ?>
                </button>
            </form>
        </div>

    </div>

    <script>
        // ============================================================
        // AUTO CLOSE TOAST
        // ============================================================
        setTimeout(function() {
            const toast = document.getElementById('toast');
            if (toast) {
                toast.classList.remove('show');
                setTimeout(() => { toast.remove(); }, 300);
            }
        }, 5000);

        // ============================================================
        // FORM SUBMIT LOADING
        // ============================================================
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const submitBtn = this.querySelector('.btn-submit, .btn-danger, .btn-outline');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                }
            });
        });
    </script>

</body>
</html>