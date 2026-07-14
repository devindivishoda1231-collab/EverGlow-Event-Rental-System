<?php
session_start();
include 'db_connect.php';
include 'dark_mode_helper.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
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

// --- Get stats for sidebar badge ---
$total_pending = safeQuery($conn, "SELECT COUNT(*) as total FROM bookings WHERE status = 'Pending'");
$total_unread = 0;
$table_check_msg = mysqli_query($conn, "SHOW TABLES LIKE 'messages'");
if (mysqli_num_rows($table_check_msg) > 0) {
    $q_msg = mysqli_query($conn, "SELECT COUNT(*) as total FROM messages WHERE status = 'unread'");
    if ($q_msg) {
        $total_unread = mysqli_fetch_assoc($q_msg)['total'];
    }
}

// --- Get all settings ---
$settings = [];
$q_settings = mysqli_query($conn, "SELECT * FROM site_settings ORDER BY setting_key");
while($row = mysqli_fetch_assoc($q_settings)) {
    $settings[$row['setting_key']] = $row;
}

// --- Get dark mode setting ---
$dark_mode = isset($settings['dark_mode']) && $settings['dark_mode']['setting_value'] == '1';

// --- Get settings categories ---
$setting_categories = [
    'general' => [
        'label' => 'General Settings',
        'icon' => 'fa-cog',
        'keys' => ['site_name', 'site_tagline', 'site_email', 'site_phone', 'site_address', 'timezone', 'currency', 'currency_symbol']
    ],
    'social' => [
        'label' => 'Social Media',
        'icon' => 'fa-share-alt',
        'keys' => ['social_facebook', 'social_instagram', 'social_youtube', 'social_twitter', 'social_linkedin']
    ],
    'branding' => [
        'label' => 'Branding',
        'icon' => 'fa-paint-brush',
        'keys' => ['site_logo', 'site_favicon']
    ],
    'features' => [
        'label' => 'Features',
        'icon' => 'fa-toggle-on',
        'keys' => ['booking_enabled', 'booking_confirmation_email', 'maintenance_mode', 'dark_mode']
    ]
];

// --- Handle form submission ---
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'setting_') === 0) {
            $setting_key = substr($key, 8);
            $setting_value = mysqli_real_escape_string($conn, trim($value));
            
            // Handle checkbox/toggle values
            if (isset($settings[$setting_key]) && $settings[$setting_key]['setting_type'] == 'toggle') {
                $setting_value = isset($_POST['setting_' . $setting_key]) ? '1' : '0';
            }
            
            $update_query = "UPDATE site_settings SET setting_value = '$setting_value' WHERE setting_key = '$setting_key'";
            mysqli_query($conn, $update_query);
        }
    }
    
    // Handle file uploads
    if (isset($_FILES['site_logo']) && $_FILES['site_logo']['error'] === 0) {
        $target_dir = "../uploads/settings/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['site_logo']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp'];
        
        if (in_array($file_extension, $allowed_extensions)) {
            $new_filename = 'logo_' . time() . '.' . $file_extension;
            $target_file = $target_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['site_logo']['tmp_name'], $target_file)) {
                $logo_path = 'uploads/settings/' . $new_filename;
                $update_query = "UPDATE site_settings SET setting_value = '$logo_path' WHERE setting_key = 'site_logo'";
                mysqli_query($conn, $update_query);
            }
        }
    }
    
    if (isset($_FILES['site_favicon']) && $_FILES['site_favicon']['error'] === 0) {
        $target_dir = "../uploads/settings/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['site_favicon']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['ico', 'png', 'jpg', 'jpeg', 'svg'];
        
        if (in_array($file_extension, $allowed_extensions)) {
            $new_filename = 'favicon_' . time() . '.' . $file_extension;
            $target_file = $target_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['site_favicon']['tmp_name'], $target_file)) {
                $favicon_path = 'uploads/settings/' . $new_filename;
                $update_query = "UPDATE site_settings SET setting_value = '$favicon_path' WHERE setting_key = 'site_favicon'";
                mysqli_query($conn, $update_query);
            }
        }
    }
    
    $message = 'Settings updated successfully!';
    $message_type = 'success';
    
    // Refresh settings
    $settings = [];
    $q_settings = mysqli_query($conn, "SELECT * FROM site_settings ORDER BY setting_key");
    while($row = mysqli_fetch_assoc($q_settings)) {
        $settings[$row['setting_key']] = $row;
    }
    $dark_mode = isset($settings['dark_mode']) && $settings['dark_mode']['setting_value'] == '1';
}

// --- Handle reset settings ---
if (isset($_GET['reset'])) {
    $reset_query = "DELETE FROM site_settings";
    mysqli_query($conn, $reset_query);
    
    // Re-insert defaults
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
    
    header("Location: settings.php?reset_success=1");
    exit();
}

// --- Get setting value helper ---
function getSetting($settings, $key, $default = '') {
    return isset($settings[$key]) ? $settings[$key]['setting_value'] : $default;
}

// --- Get setting type helper ---
function getSettingType($settings, $key) {
    return isset($settings[$key]) ? $settings[$key]['setting_type'] : 'text';
}

// --- Get active tab ---
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'general';
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $dark_mode ? 'dark' : 'light'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | EverGlow.lk Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        /* ============================================================
           LIGHT MODE VARIABLES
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
            --card-bg: #ffffff;
            --sidebar-bg: #1a2035;
            --sidebar-text: rgba(255,255,255,0.6);
            --sidebar-active: #6c5ce7;
            --sidebar-hover: rgba(108, 92, 231, 0.1);
            --gold: #f9ca24;
            --gold-dark: #f0932b;
            --success: #00b894;
            --danger: #e17055;
            --purple: #6c5ce7;
            --purple-light: #a29bfe;
            --radius: 12px;
            --transition: all 0.3s ease;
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
            --border-color: rgba(255,255,255,0.06);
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
            --danger: #ff6b6b;
            --purple: #8c7cf7;
            --purple-light: #b8a8ff;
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
           SETTINGS TABS
           ============================================================ */
        .settings-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 30px;
            flex-wrap: wrap;
            background: var(--bg-secondary);
            padding: 8px 16px;
            border-radius: var(--radius);
            box-shadow: 0 2px 12px var(--shadow-color);
            border: 1px solid var(--border-color);
            transition: background 0.3s ease, border-color 0.3s ease;
        }

        .settings-tabs a {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            color: var(--text-secondary);
            font-size: 13px;
            font-weight: 500;
            transition: var(--transition);
        }

        .settings-tabs a:hover {
            background: var(--bg-hover);
            color: var(--text-primary);
        }

        .settings-tabs a.active {
            background: var(--purple);
            color: #fff;
            box-shadow: 0 4px 12px rgba(108,92,231,0.3);
        }

        .settings-tabs a i { font-size: 15px; }

        /* ============================================================
           SETTINGS PANEL
           ============================================================ */
        .settings-panel {
            background: var(--bg-secondary);
            border-radius: var(--radius);
            box-shadow: 0 2px 12px var(--shadow-color);
            border: 1px solid var(--border-color);
            overflow: hidden;
            animation: fadeIn 0.4s ease;
            transition: background 0.3s ease, border-color 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .settings-panel-header {
            padding: 20px 30px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            background: linear-gradient(135deg, rgba(108,92,231,0.03), rgba(108,92,231,0.01));
            transition: border-color 0.3s ease;
        }

        .settings-panel-header h2 {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .settings-panel-header h2 i {
            color: var(--gold);
            margin-right: 10px;
        }

        .settings-panel-header .btn-reset {
            padding: 6px 16px;
            background: rgba(231,76,60,0.1);
            color: var(--danger);
            border: 1px solid rgba(231,76,60,0.15);
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-family: 'Poppins', sans-serif;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .settings-panel-header .btn-reset:hover {
            background: var(--danger);
            color: #fff;
            border-color: var(--danger);
        }

        .settings-panel-body {
            padding: 30px;
        }

        /* ============================================================
           SETTINGS FORM
           ============================================================ */
        .settings-form .form-group {
            margin-bottom: 24px;
            padding-bottom: 24px;
            border-bottom: 1px solid var(--border-color);
            transition: border-color 0.3s ease;
        }
        .settings-form .form-group:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }

        .settings-form .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 6px;
        }
        .settings-form .form-group label .required {
            color: var(--danger);
            margin-left: 4px;
        }

        .settings-form .form-group .help-text {
            font-size: 11px;
            color: var(--text-secondary);
            margin-top: 4px;
        }

        .settings-form .form-group input[type="text"],
        .settings-form .form-group input[type="email"],
        .settings-form .form-group input[type="url"],
        .settings-form .form-group input[type="tel"],
        .settings-form .form-group select,
        .settings-form .form-group textarea {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 13px;
            font-family: 'Poppins', sans-serif;
            transition: var(--transition);
            background: var(--bg-tertiary);
            color: var(--text-primary);
        }

        .settings-form .form-group input:focus,
        .settings-form .form-group select:focus,
        .settings-form .form-group textarea:focus {
            border-color: var(--purple);
            box-shadow: 0 0 0 3px rgba(108,92,231,0.1);
            outline: none;
            background: var(--bg-secondary);
        }

        .settings-form .form-group textarea {
            min-height: 80px;
            resize: vertical;
        }

        .settings-form .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        /* ============================================================
           TOGGLE SWITCH (Settings Page)
           ============================================================ */
        .toggle-group {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 0;
        }

        .toggle-group label {
            margin-bottom: 0 !important;
            cursor: pointer;
        }

        .toggle-switch {
            position: relative;
            width: 50px;
            height: 28px;
            flex-shrink: 0;
        }

        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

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

        [data-theme="dark"] .toggle-slider {
            background: #4a5568;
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

        .toggle-switch input:checked + .toggle-slider {
            background: var(--purple);
        }

        .toggle-switch input:checked + .toggle-slider::before {
            transform: translateX(22px);
        }

        .toggle-switch input:disabled + .toggle-slider {
            opacity: 0.5;
            cursor: not-allowed;
        }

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
           DARK MODE BIG BUTTON - Settings Page Only
           ============================================================ */
        .dark-mode-big-btn {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 20px 24px;
            background: var(--bg-tertiary);
            border-radius: var(--radius);
            border: 1px solid var(--border-color);
            transition: var(--transition);
            cursor: pointer;
            margin-bottom: 20px;
        }

        .dark-mode-big-btn:hover {
            border-color: var(--purple);
            box-shadow: 0 4px 16px var(--shadow-hover);
        }

        .dark-mode-big-btn .dm-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            background: rgba(108, 92, 231, 0.1);
            color: var(--purple);
            transition: var(--transition);
            flex-shrink: 0;
        }

        [data-theme="dark"] .dark-mode-big-btn .dm-icon {
            background: rgba(140, 124, 247, 0.2);
            color: #8c7cf7;
        }

        .dark-mode-big-btn .dm-info {
            flex: 1;
        }

        .dark-mode-big-btn .dm-info .dm-title {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .dark-mode-big-btn .dm-info .dm-desc {
            font-size: 13px;
            color: var(--text-secondary);
        }

        .dark-mode-big-btn .dm-status {
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            background: rgba(0, 184, 148, 0.1);
            color: var(--success);
            border: 1px solid rgba(0, 184, 148, 0.15);
            transition: var(--transition);
        }

        [data-theme="dark"] .dark-mode-big-btn .dm-status {
            background: rgba(0, 210, 160, 0.15);
            color: #00d2a0;
            border-color: rgba(0, 210, 160, 0.2);
        }

        .dark-mode-big-btn .dm-status.off {
            background: rgba(225, 112, 85, 0.1);
            color: var(--danger);
            border-color: rgba(225, 112, 85, 0.15);
        }

        [data-theme="dark"] .dark-mode-big-btn .dm-status.off {
            background: rgba(255, 107, 107, 0.15);
            color: #ff6b6b;
            border-color: rgba(255, 107, 107, 0.2);
        }

        /* ============================================================
           FILE UPLOAD
           ============================================================ */
        .file-upload-wrapper {
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .file-upload-wrapper .file-preview {
            width: 80px;
            height: 80px;
            border-radius: 10px;
            border: 2px dashed var(--border-color);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: var(--bg-tertiary);
            transition: border-color 0.3s ease;
        }

        .file-upload-wrapper .file-preview:hover {
            border-color: var(--purple);
        }

        .file-upload-wrapper .file-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .file-upload-wrapper .file-preview .empty-icon {
            font-size: 30px;
            color: var(--text-muted);
        }

        .file-upload-wrapper .file-input-wrap {
            position: relative;
        }

        .file-upload-wrapper .file-input-wrap input[type="file"] {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
            top: 0;
            left: 0;
        }

        .file-upload-wrapper .file-input-wrap .file-btn {
            padding: 8px 20px;
            background: rgba(108,92,231,0.1);
            color: var(--purple);
            border: 1px solid rgba(108,92,231,0.15);
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-family: 'Poppins', sans-serif;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .file-upload-wrapper .file-input-wrap .file-btn:hover {
            background: var(--purple);
            color: #fff;
            border-color: var(--purple);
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
           SUBMIT BUTTON
           ============================================================ */
        .btn-submit {
            padding: 12px 32px;
            background: linear-gradient(135deg, var(--purple), var(--purple-light));
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 14px;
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

        .btn-submit:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }

        /* ============================================================
           RESPONSIVE
           ============================================================ */
        @media (max-width: 1200px) {
            .settings-form .form-row {
                grid-template-columns: 1fr;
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
            .settings-tabs {
                flex-direction: column;
                padding: 8px;
            }

            .settings-tabs a {
                padding: 8px 16px;
                justify-content: center;
            }

            .settings-panel-body {
                padding: 20px;
            }

            .settings-panel-header {
                padding: 16px 20px;
                flex-direction: column;
                align-items: flex-start;
            }

            .file-upload-wrapper {
                flex-direction: column;
                align-items: flex-start;
            }

            .top-bar {
                flex-direction: column;
                align-items: flex-start;
            }

            .top-bar .user-info {
                width: 100%;
                justify-content: space-between;
            }

            .dark-mode-big-btn {
                flex-direction: column;
                text-align: center;
                padding: 16px;
            }
        }

        @media (max-width: 480px) {
            .main-content {
                padding: 16px 12px;
            }

            .settings-panel-body {
                padding: 16px;
            }

            .settings-form .form-group input,
            .settings-form .form-group select,
            .settings-form .form-group textarea {
                font-size: 12px;
                padding: 8px 12px;
            }

            .btn-submit {
                width: 100%;
                justify-content: center;
            }

            .top-bar .user-info .date-badge {
                font-size: 11px;
                padding: 6px 12px;
            }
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
            <a href="settings.php" class="active">
                <i class="fas fa-cog"></i> Settings
            </a>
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
        <?php if ($message): ?>
        <div class="toast success show" id="toast">
            <span class="toast-icon"><i class="fas fa-check-circle"></i></span>
            <span><?php echo $message; ?></span>
            <button class="toast-close" onclick="closeToast()"><i class="fas fa-times"></i></button>
        </div>
        <?php endif; ?>

        <?php if (isset($_GET['reset_success'])): ?>
        <div class="toast success show" id="toast">
            <span class="toast-icon"><i class="fas fa-check-circle"></i></span>
            <span>Settings reset to default successfully!</span>
            <button class="toast-close" onclick="closeToast()"><i class="fas fa-times"></i></button>
        </div>
        <?php endif; ?>

        <!-- Top Bar -->
        <div class="top-bar">
            <div class="page-title">
                <h1>Site Settings</h1>
                <p>Manage your website configuration and preferences</p>
            </div>
            <div class="user-info">
                <button class="menu-toggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <span class="date-badge"><i class="far fa-calendar-alt"></i> <?php echo date('l, d M Y'); ?></span>
                <div class="avatar"><?php echo strtoupper(substr($_SESSION['admin_name'] ?? 'A', 0, 1)); ?></div>
            </div>
        </div>

        <!-- Settings Tabs -->
        <div class="settings-tabs">
            <?php foreach ($setting_categories as $tab_key => $tab): ?>
                <a href="?tab=<?php echo $tab_key; ?>" class="<?php echo $active_tab == $tab_key ? 'active' : ''; ?>">
                    <i class="fas <?php echo $tab['icon']; ?>"></i>
                    <?php echo $tab['label']; ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Settings Panel -->
        <div class="settings-panel">
            <div class="settings-panel-header">
                <h2>
                    <i class="fas <?php echo $setting_categories[$active_tab]['icon']; ?>"></i>
                    <?php echo $setting_categories[$active_tab]['label']; ?>
                </h2>
                <a href="?reset=1" class="btn-reset" onclick="return confirm('Are you sure you want to reset all settings to default?')">
                    <i class="fas fa-undo"></i> Reset to Default
                </a>
            </div>

            <div class="settings-panel-body">

                <!-- ============================================================
                     BIG DARK MODE TOGGLE BUTTON - Settings Page Only
                     ============================================================ -->
                <div class="dark-mode-big-btn" onclick="toggleDarkMode()" id="darkModeBigBtn">
                    <div class="dm-icon" id="dmIcon">
                        <i class="fas <?php echo $dark_mode ? 'fa-sun' : 'fa-moon'; ?>"></i>
                    </div>
                    <div class="dm-info">
                        <div class="dm-title" id="dmTitle">
                            <?php echo $dark_mode ? 'Light Mode' : 'Dark Mode'; ?>
                        </div>
                        <div class="dm-desc" id="dmDesc">
                            <?php echo $dark_mode ? 'Switch to Light Mode' : 'Switch to Dark Mode'; ?>
                        </div>
                    </div>
                    <div class="dm-status <?php echo $dark_mode ? '' : 'off'; ?>" id="dmStatus">
                        <?php echo $dark_mode ? 'ON' : 'OFF'; ?>
                    </div>
                </div>
                <!-- ============================================================ -->

                <form method="POST" enctype="multipart/form-data" class="settings-form">
                    <?php foreach ($setting_categories[$active_tab]['keys'] as $setting_key): ?>
                        <?php 
                        $value = getSetting($settings, $setting_key);
                        $type = getSettingType($settings, $setting_key);
                        $label = ucwords(str_replace('_', ' ', $setting_key));
                        $help_text = '';
                        
                        // Help texts for common settings
                        $help_texts = [
                            'site_name' => 'The name of your website',
                            'site_tagline' => 'A short description of your website',
                            'site_email' => 'The primary email address for your website',
                            'site_phone' => 'Contact phone number',
                            'site_address' => 'Physical address of your business',
                            'timezone' => 'Your website timezone (e.g., Asia/Colombo)',
                            'currency' => 'Currency code (e.g., LKR, USD)',
                            'currency_symbol' => 'Currency symbol (e.g., Rs, $)',
                            'social_facebook' => 'Your Facebook page URL',
                            'social_instagram' => 'Your Instagram page URL',
                            'social_youtube' => 'Your YouTube channel URL',
                            'social_twitter' => 'Your Twitter page URL',
                            'social_linkedin' => 'Your LinkedIn page URL',
                            'booking_enabled' => 'Enable or disable booking functionality',
                            'booking_confirmation_email' => 'Send confirmation emails to customers',
                            'maintenance_mode' => 'Put website in maintenance mode'
                        ];
                        $help_text = $help_texts[$setting_key] ?? '';
                        ?>
                        
                        <div class="form-group">
                            <?php if ($type == 'toggle'): ?>
                                <div class="toggle-group">
                                    <div class="toggle-switch">
                                        <input type="checkbox" id="setting_<?php echo $setting_key; ?>" 
                                               name="setting_<?php echo $setting_key; ?>" 
                                               value="1" <?php echo $value == '1' ? 'checked' : ''; ?>>
                                        <span class="toggle-slider"></span>
                                    </div>
                                    <div>
                                        <label for="setting_<?php echo $setting_key; ?>" class="toggle-label">
                                            <?php echo $label; ?>
                                        </label>
                                        <?php if ($help_text): ?>
                                            <div class="toggle-description"><?php echo $help_text; ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php elseif ($type == 'image'): ?>
                                <label><?php echo $label; ?></label>
                                <div class="file-upload-wrapper">
                                    <div class="file-preview">
                                        <?php if ($value): ?>
                                            <img src="../<?php echo $value; ?>" alt="<?php echo $label; ?>">
                                        <?php else: ?>
                                            <span class="empty-icon"><i class="fas fa-image"></i></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="file-input-wrap">
                                        <input type="file" name="<?php echo $setting_key; ?>" accept="image/*">
                                        <button type="button" class="file-btn">
                                            <i class="fas fa-upload"></i> Upload Image
                                        </button>
                                    </div>
                                    <?php if ($help_text): ?>
                                        <div class="help-text"><?php echo $help_text; ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php elseif ($type == 'textarea'): ?>
                                <label><?php echo $label; ?></label>
                                <textarea name="setting_<?php echo $setting_key; ?>" rows="3"><?php echo htmlspecialchars($value); ?></textarea>
                                <?php if ($help_text): ?>
                                    <div class="help-text"><?php echo $help_text; ?></div>
                                <?php endif; ?>
                            <?php else: ?>
                                <label><?php echo $label; ?></label>
                                <?php if ($setting_key == 'timezone'): ?>
                                    <select name="setting_<?php echo $setting_key; ?>">
                                        <?php 
                                        $timezones = [
                                            'Asia/Colombo' => 'Sri Lanka (Colombo)',
                                            'Asia/Kolkata' => 'India (Kolkata)',
                                            'Asia/Dubai' => 'UAE (Dubai)',
                                            'Asia/Singapore' => 'Singapore',
                                            'Asia/Tokyo' => 'Japan (Tokyo)',
                                            'America/New_York' => 'USA (New York)',
                                            'America/Los_Angeles' => 'USA (Los Angeles)',
                                            'Europe/London' => 'UK (London)',
                                            'Europe/Paris' => 'France (Paris)',
                                            'Australia/Sydney' => 'Australia (Sydney)',
                                            'Pacific/Auckland' => 'New Zealand (Auckland)'
                                        ];
                                        foreach ($timezones as $tz_value => $tz_label):
                                        ?>
                                            <option value="<?php echo $tz_value; ?>" <?php echo $value == $tz_value ? 'selected' : ''; ?>>
                                                <?php echo $tz_label; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php elseif ($setting_key == 'currency'): ?>
                                    <select name="setting_<?php echo $setting_key; ?>">
                                        <?php 
                                        $currencies = [
                                            'LKR' => 'Sri Lankan Rupee (LKR)',
                                            'USD' => 'US Dollar (USD)',
                                            'EUR' => 'Euro (EUR)',
                                            'GBP' => 'British Pound (GBP)',
                                            'AUD' => 'Australian Dollar (AUD)',
                                            'CAD' => 'Canadian Dollar (CAD)',
                                            'SGD' => 'Singapore Dollar (SGD)',
                                            'JPY' => 'Japanese Yen (JPY)',
                                            'INR' => 'Indian Rupee (INR)'
                                        ];
                                        foreach ($currencies as $cur_value => $cur_label):
                                        ?>
                                            <option value="<?php echo $cur_value; ?>" <?php echo $value == $cur_value ? 'selected' : ''; ?>>
                                                <?php echo $cur_label; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php else: ?>
                                    <input type="<?php echo $type == 'email' ? 'email' : ($type == 'url' ? 'url' : 'text'); ?>" 
                                           name="setting_<?php echo $setting_key; ?>" 
                                           value="<?php echo htmlspecialchars($value); ?>"
                                           placeholder="<?php echo $label; ?>">
                                <?php endif; ?>
                                <?php if ($help_text): ?>
                                    <div class="help-text"><?php echo $help_text; ?></div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>

                    <div class="form-group" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid var(--border-color);">
                        <button type="submit" name="update_settings" class="btn-submit">
                            <i class="fas fa-save"></i> Save Settings
                        </button>
                    </div>
                </form>
            </div>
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
        // SYSTEM-WIDE DARK MODE TOGGLE - From Settings Page Only
        // ============================================================
        function toggleDarkMode() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            // Update HTML attribute - IMMEDIATE VISUAL CHANGE
            html.setAttribute('data-theme', newTheme);
            
            // Update Big Button
            const icon = document.getElementById('dmIcon');
            const title = document.getElementById('dmTitle');
            const desc = document.getElementById('dmDesc');
            const status = document.getElementById('dmStatus');
            
            if (newTheme === 'dark') {
                icon.innerHTML = '<i class="fas fa-sun"></i>';
                title.textContent = 'Light Mode';
                desc.textContent = 'Switch to Light Mode';
                status.textContent = 'ON';
                status.classList.remove('off');
            } else {
                icon.innerHTML = '<i class="fas fa-moon"></i>';
                title.textContent = 'Dark Mode';
                desc.textContent = 'Switch to Dark Mode';
                status.textContent = 'OFF';
                status.classList.add('off');
            }
            
            // Save preference to database via AJAX
            fetch('settings.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'toggle_dark_mode=1'
            })
            .then(response => response.json())
            .then(data => {
                console.log('Dark mode toggled:', data.dark_mode);
                // Reload to apply changes to all elements
                location.reload();
            })
            .catch(error => {
                console.error('Error saving dark mode:', error);
            });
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
        // FILE UPLOAD PREVIEW
        // ============================================================
        document.querySelectorAll('input[type="file"]').forEach(input => {
            input.addEventListener('change', function(e) {
                const file = this.files[0];
                if (file) {
                    const preview = this.closest('.file-upload-wrapper').querySelector('.file-preview');
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        preview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
                    };
                    reader.readAsDataURL(file);
                    
                    // Update button text
                    const btn = this.closest('.file-input-wrap').querySelector('.file-btn');
                    btn.innerHTML = `<i class="fas fa-check"></i> ${file.name}`;
                }
            });
        });

        // ============================================================
        // FORM VALIDATION
        // ============================================================
        document.querySelector('.settings-form').addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('.btn-submit');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
        });

        // ============================================================
        // KEYBOARD SHORTCUTS
        // ============================================================
        document.addEventListener('keydown', function(e) {
            // Ctrl+S to save
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                document.querySelector('.settings-form').submit();
            }
            // Ctrl+D to toggle dark mode
            if (e.ctrlKey && e.key === 'd') {
                e.preventDefault();
                toggleDarkMode();
            }
        });
    </script>

</body>
</html>