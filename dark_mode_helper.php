<?php
// dark_mode_helper.php - Include this in ALL admin pages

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
        ['dark_mode', '0', 'toggle']  // Dark Mode setting
    ];
    
    foreach ($default_settings as $setting) {
        $key = mysqli_real_escape_string($conn, $setting[0]);
        $value = mysqli_real_escape_string($conn, $setting[1]);
        $type = mysqli_real_escape_string($conn, $setting[2]);
        $query = "INSERT INTO site_settings (setting_key, setting_value, setting_type) VALUES ('$key', '$value', '$type')";
        mysqli_query($conn, $query);
    }
}

// --- Get dark mode setting from database ---
$dark_mode_settings = [];
$q_dark = mysqli_query($conn, "SELECT * FROM site_settings");
while($row = mysqli_fetch_assoc($q_dark)) {
    $dark_mode_settings[$row['setting_key']] = $row;
}
$dark_mode = isset($dark_mode_settings['dark_mode']) && $dark_mode_settings['dark_mode']['setting_value'] == '1';

// --- Handle dark mode toggle via AJAX (Settings Page) ---
if (isset($_POST['toggle_dark_mode'])) {
    $current = isset($dark_mode_settings['dark_mode']) ? $dark_mode_settings['dark_mode']['setting_value'] : '0';
    $new_value = $current == '1' ? '0' : '1';
    $update_query = "UPDATE site_settings SET setting_value = '$new_value' WHERE setting_key = 'dark_mode'";
    mysqli_query($conn, $update_query);
    
    header('Content-Type: application/json');
    echo json_encode(['dark_mode' => $new_value == '1']);
    exit();
}
?>