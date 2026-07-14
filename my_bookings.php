<?php
session_start();
include 'db_connect.php';

// පාරිභෝගිකයා ලොග් වී නැත්නම් login පිටුවට යවන්න
if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}

$user_email = $_SESSION['user_email'];
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'User';

// Database එකෙන් අදාළ පාරිභෝගිකයාගේ Booking විතරක් ගන්න
$query = "SELECT * FROM bookings WHERE email = '$user_email' ORDER BY id DESC";
$result = mysqli_query($conn, $query);

// Status counts
$total = 0;
$approved = 0;
$pending = 0;
$cancelled = 0;
$latest_booking = null;

while($row = mysqli_fetch_assoc($result)) {
    if ($total === 0) {
        $latest_booking = $row;
    }
    $total++;
    
    // Status check - 'CONFIRMED', 'Approved', 'confirmed' සියල්ල Approved ලෙස සලකන්න
    $status = strtolower($row['status']); // case-insensitive කිරීමට
    if($status == 'approved' || $status == 'confirmed' || $status == 'confirmed') {
        $approved++;
    } elseif($status == 'pending') {
        $pending++;
    } elseif($status == 'cancelled') {
        $cancelled++;
    }
}

// Reset result pointer
mysqli_data_seek($result, 0);

// ==== සාප්පු තොරතුරු ====
define('SHOP_NAME', 'EverGlow Bridal Studio');
define('SHOP_ADDRESS', '123 Galle Road, Colombo 03, Sri Lanka');
define('SHOP_HOURS', 'Mon – Sat, 9.00 AM – 7.00 PM');
define('SHOP_PHONE', '+94 71 234 5678');
define('SHOP_EMAIL', 'support@everglow.lk');
define('SHOP_MAPS_URL', 'https://maps.google.com/?q=' . urlencode(SHOP_ADDRESS));
define('SHOP_WHATSAPP', '94712345678');

// ==== All Branches Data (5 Branches) ====
$branches = [
    [
        'name' => 'Colombo',
        'address' => '123, Galle Road, Colombo 03',
        'phone' => '011-2345678',
        'map' => 'https://maps.google.com/?q=123+Galle+Road+Colombo+03',
        'icon' => 'fa-city',
        'hours' => '9:00 AM - 7:00 PM',
        'whatsapp' => '94712345678'
    ],
    [
        'name' => 'Kandy',
        'address' => '45, Peradeniya Road, Kandy',
        'phone' => '081-2345678',
        'map' => 'https://maps.google.com/?q=45+Peradeniya+Road+Kandy',
        'icon' => 'fa-landmark',
        'hours' => '9:00 AM - 7:00 PM',
        'whatsapp' => '94712345678'
    ],
    [
        'name' => 'Galle',
        'address' => '88, Main Street, Galle',
        'phone' => '091-2345678',
        'map' => 'https://maps.google.com/?q=88+Main+Street+Galle',
        'icon' => 'fa-umbrella-beach',
        'hours' => '9:00 AM - 7:00 PM',
        'whatsapp' => '94712345678'
    ],
    [
        'name' => 'Negombo',
        'address' => '12, Beach Road, Negombo',
        'phone' => '031-2345678',
        'map' => 'https://maps.google.com/?q=12+Beach+Road+Negombo',
        'icon' => 'fa-water',
        'hours' => '9:00 AM - 7:00 PM',
        'whatsapp' => '94712345678'
    ],
    [
        'name' => 'Badulla',
        'address' => '10, Lower Street, Badulla',
        'phone' => '055-2345678',
        'map' => 'https://maps.google.com/?q=10+Lower+Street+Badulla',
        'icon' => 'fa-mountain',
        'hours' => '9:00 AM - 7:00 PM',
        'whatsapp' => '94712345678'
    ]
];

// Top banner එකට content එක
$banner = null;
if ($latest_booking) {
    $b_item_raw = $latest_booking['item_name'];
    $b_date     = htmlspecialchars($latest_booking['event_date']);
    $b_status   = strtolower($latest_booking['status']); // case-insensitive
    $b_image    = null;

    $b_item = htmlspecialchars($b_item_raw);
    if (is_numeric($b_item_raw)) {
        $design_id = (int) $b_item_raw;
        $dres = @mysqli_query($conn, "SELECT * FROM designs WHERE id = $design_id LIMIT 1");
        if ($dres && ($drow = mysqli_fetch_assoc($dres))) {
            foreach (['name', 'title', 'design_name'] as $col) {
                if (!empty($drow[$col])) { $b_item = htmlspecialchars($drow[$col]); break; }
            }
            foreach (['image', 'photo', 'image_path', 'design_image'] as $col) {
                if (!empty($drow[$col])) { $b_image = htmlspecialchars($drow[$col]); break; }
            }
        }
    }

    $greeting = 'Hi ' . htmlspecialchars($user_name) . ',';

    // Status check - 'confirmed', 'approved' යන දෙකම Approved ලෙස සලකන්න
    $is_approved = ($b_status == 'approved' || $b_status == 'confirmed');
    $is_pending = ($b_status == 'pending');
    $is_cancelled = ($b_status == 'cancelled');

    if ($is_approved) {
        $banner = [
            'type' => 'approved',
            'icon' => 'fa-check-circle',
            'greeting' => $greeting,
            'title' => '🎉 Your booking is confirmed!',
            'subtitle' => "We're excited to serve you! Here's everything you need to know for your visit.",
            'item' => $b_item,
            'date' => $b_date,
            'image' => $b_image,
            'show_shop_info' => true,
            'show_branches' => true,
            'show_success_message' => true,
            'show_visit_guide' => true,
            'show_cancellation' => true,
            'actions' => [
                ['label' => '📍 Get Directions', 'href' => SHOP_MAPS_URL, 'style' => 'solid', 'icon' => 'fa-location-dot', 'target' => '_blank'],
                ['label' => '📞 Call Shop', 'href' => 'tel:' . preg_replace('/\s+/', '', SHOP_PHONE), 'style' => 'outline', 'icon' => 'fa-phone'],
                ['label' => '🏪 View Branches', 'href' => '#branches', 'style' => 'outline', 'icon' => 'fa-store'],
                ['label' => '💬 WhatsApp', 'href' => 'https://wa.me/' . SHOP_WHATSAPP, 'style' => 'whatsapp', 'icon' => 'fa-whatsapp', 'target' => '_blank'],
            ],
        ];
    } elseif ($is_pending) {
        $banner = [
            'type' => 'pending',
            'icon' => 'fa-clock',
            'greeting' => $greeting,
            'title' => '⏳ Booking Under Review',
            'subtitle' => "We'll confirm this shortly. You'll receive an email notification once approved.",
            'item' => $b_item,
            'date' => $b_date,
            'image' => $b_image,
            'show_shop_info' => false,
            'show_branches' => false,
            'show_success_message' => false,
            'show_visit_guide' => false,
            'show_cancellation' => false,
            'actions' => [
                ['label' => '📞 Call Shop', 'href' => 'tel:' . preg_replace('/\s+/', '', SHOP_PHONE), 'style' => 'solid', 'icon' => 'fa-phone'],
                ['label' => '🖼️ View Gallery', 'href' => 'gallery.php', 'style' => 'outline', 'icon' => 'fa-images'],
            ],
        ];
    } elseif ($is_cancelled) {
        $banner = [
            'type' => 'cancelled',
            'icon' => 'fa-times-circle',
            'greeting' => $greeting,
            'title' => '😔 Booking Cancelled',
            'subtitle' => 'This booking is no longer available. You can book again anytime!',
            'item' => $b_item,
            'date' => $b_date,
            'image' => $b_image,
            'show_shop_info' => false,
            'show_branches' => false,
            'show_success_message' => false,
            'show_visit_guide' => false,
            'show_cancellation' => false,
            'actions' => [
                ['label' => '🖼️ Browse Gallery', 'href' => 'gallery.php', 'style' => 'solid', 'icon' => 'fa-images'],
                ['label' => '📞 Call Shop', 'href' => 'tel:' . preg_replace('/\s+/', '', SHOP_PHONE), 'style' => 'outline', 'icon' => 'fa-phone'],
                ['label' => '📅 Book Again', 'href' => 'gallery.php', 'style' => 'outline', 'icon' => 'fa-calendar-plus'],
            ],
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings | EverGlow.lk</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        /* ============================================================
           CSS VARIABLES
           ============================================================ */
        :root {
            --purple: #6c5ce7;
            --purple-light: #a29bfe;
            --purple-dark: #5a4bd1;
            --pink: #fd79a8;
            --pink-light: #ffb8d0;
            --blue: #0984e3;
            --blue-light: #74b9ff;
            --green: #00b894;
            --green-light: #55efc4;
            --orange: #fdcb6e;
            --orange-dark: #f0932b;
            --gold: #f9ca24;
            --gold-dark: #f0932b;
            --red: #e17055;
            --red-light: #fab1a0;
            --teal: #00cec9;
            --white: #ffffff;
            --bg: #f5f6fa;
            --card-bg: #ffffff;
            --text-dark: #2c3e50;
            --text-gray: #7f8c8d;
            --text-light: #bdc3c7;
            --shadow: 0 4px 20px rgba(0,0,0,0.07);
            --shadow-lg: 0 10px 40px rgba(0,0,0,0.10);
            --shadow-xl: 0 20px 60px rgba(0,0,0,0.12);
            --radius: 16px;
            --radius-sm: 10px;
            --transition: all 0.35s cubic-bezier(0.22, 1, 0.36, 1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg);
            color: var(--text-dark);
            min-height: 100vh;
            background-image: 
                radial-gradient(circle at 10% 20%, rgba(108, 92, 231, 0.04) 0%, transparent 50%),
                radial-gradient(circle at 90% 80%, rgba(249, 202, 36, 0.04) 0%, transparent 50%),
                radial-gradient(circle at 50% 50%, rgba(253, 121, 168, 0.03) 0%, transparent 50%);
        }

        /* ============================================================
           NAVBAR
           ============================================================ */
        .navbar {
            background: var(--white);
            padding: 14px 48px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 1px solid rgba(108, 92, 231, 0.08);
            box-shadow: var(--shadow);
        }

        .navbar-brand {
            font-family: 'Playfair Display', serif;
            font-size: 26px;
            font-weight: 700;
            color: var(--text-dark);
            text-decoration: none;
            letter-spacing: -0.5px;
        }

        .navbar-brand span { 
            background: linear-gradient(135deg, var(--purple), var(--gold));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .navbar-menu {
            display: flex;
            gap: 32px;
            align-items: center;
        }

        .navbar-menu a {
            color: var(--text-gray);
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: var(--transition);
            padding: 4px 0;
            position: relative;
        }

        .navbar-menu a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2.5px;
            background: linear-gradient(90deg, var(--purple), var(--gold));
            border-radius: 2px;
            transition: width 0.3s ease;
        }

        .navbar-menu a:hover { color: var(--text-dark); }
        .navbar-menu a:hover::after { width: 100%; }
        .navbar-menu a.active { 
            background: linear-gradient(135deg, var(--purple), var(--gold));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 600; 
        }
        .navbar-menu a.active::after { width: 100%; }

        .navbar-user {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--purple), var(--pink));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-weight: 700;
            font-size: 15px;
            box-shadow: 0 2px 12px rgba(108, 92, 231, 0.3);
        }

        .user-name {
            font-size: 13px;
            font-weight: 600;
            background: linear-gradient(135deg, var(--purple), var(--gold));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* ============================================================
           CONTAINER
           ============================================================ */
        .container {
            max-width: 1100px;
            margin: 0 auto;
            padding: 36px 24px 50px;
        }

        /* ============================================================
           PAGE HEADER
           ============================================================ */
        .page-header {
            margin-bottom: 32px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            flex-wrap: wrap;
            gap: 12px;
            background: linear-gradient(135deg, rgba(108, 92, 231, 0.05), rgba(249, 202, 36, 0.05));
            padding: 24px 30px;
            border-radius: var(--radius);
            border: 1px solid rgba(108, 92, 231, 0.08);
        }

        .page-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 700;
            background: linear-gradient(135deg, var(--purple), var(--gold), var(--pink));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.5px;
        }

        .page-header h1 i {
            color: var(--gold);
            margin-right: 10px;
        }

        .page-header p {
            color: var(--text-gray);
            font-size: 14px;
            font-weight: 400;
        }

        .header-badge {
            background: linear-gradient(135deg, var(--purple), var(--pink));
            color: var(--white);
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            box-shadow: 0 2px 12px rgba(108, 92, 231, 0.3);
        }

        /* ============================================================
           CONFIRMATION CARD
           ============================================================ */
        .confirm-card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 32px 36px;
            margin-bottom: 36px;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
            animation: slideDown 0.5s ease;
            border: 1px solid rgba(108, 92, 231, 0.06);
            transition: var(--transition);
            background: linear-gradient(135deg, rgba(108, 92, 231, 0.02), rgba(249, 202, 36, 0.02));
        }

        .confirm-card:hover {
            box-shadow: var(--shadow-xl);
            transform: translateY(-4px);
        }

        .confirm-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            border-radius: 0;
        }

        .confirm-card.approved::before { background: linear-gradient(90deg, #00b894, #55efc4, #00b894); }
        .confirm-card.pending::before { background: linear-gradient(90deg, #f9ca24, #fdcb6e, #f9ca24); }
        .confirm-card.cancelled::before { background: linear-gradient(90deg, #e17055, #fab1a0, #e17055); }

        .confirm-card::after {
            content: '';
            position: absolute;
            bottom: 0;
            right: 0;
            width: 150px;
            height: 150px;
            background: radial-gradient(circle, rgba(108, 92, 231, 0.04), transparent);
            border-radius: 50%;
        }

        .confirm-top {
            display: flex;
            align-items: flex-start;
            gap: 18px;
        }

        .confirm-icon {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            color: var(--white);
            flex-shrink: 0;
            box-shadow: 0 4px 20px rgba(0,0,0,0.10);
        }

        .confirm-card.approved .confirm-icon { background: linear-gradient(135deg, #00b894, #55efc4); }
        .confirm-card.pending .confirm-icon { background: linear-gradient(135deg, #f9ca24, #fdcb6e); }
        .confirm-card.cancelled .confirm-icon { background: linear-gradient(135deg, #e17055, #fab1a0); }

        .confirm-content { flex: 1; }

        .confirm-greeting {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-gray);
            margin-bottom: 2px;
        }

        .confirm-title {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            font-weight: 700;
            background: linear-gradient(135deg, var(--purple), var(--gold));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            line-height: 1.3;
        }

        .confirm-subtitle {
            font-size: 13px;
            color: var(--text-gray);
        }

        .confirm-divider {
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--purple), var(--gold), transparent);
            margin: 18px 0;
        }

        .confirm-item {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 16px;
        }

        .confirm-thumb {
            width: 56px;
            height: 56px;
            border-radius: var(--radius-sm);
            object-fit: cover;
            border: 2px solid rgba(108, 92, 231, 0.1);
        }

        .confirm-thumb-fallback {
            width: 56px;
            height: 56px;
            border-radius: var(--radius-sm);
            background: linear-gradient(135deg, rgba(108, 92, 231, 0.08), rgba(249, 202, 36, 0.08));
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--purple);
            font-size: 22px;
            border: 2px solid rgba(108, 92, 231, 0.1);
        }

        .confirm-item-name {
            font-weight: 600;
            color: var(--text-dark);
            font-size: 16px;
        }

        .confirm-item-date {
            font-size: 12px;
            color: var(--text-gray);
        }

        .confirm-item-date i {
            color: var(--gold);
            margin-right: 4px;
        }

        .confirm-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 20px 40px;
            margin-bottom: 18px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            background: rgba(108, 92, 231, 0.04);
            border-radius: 8px;
        }

        .meta-item i {
            font-size: 14px;
            width: 18px;
        }

        .meta-item i.fa-location-dot { color: var(--blue); }
        .meta-item i.fa-clock { color: var(--green); }
        .meta-item i.fa-phone { color: var(--purple); }

        .meta-item span {
            font-size: 13px;
            color: var(--text-gray);
        }

        .confirm-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .confirm-actions a {
            padding: 10px 26px;
            border-radius: var(--radius-sm);
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: 'Poppins', sans-serif;
        }

        .confirm-actions a.solid {
            background: linear-gradient(135deg, var(--purple), var(--pink));
            color: var(--white);
            border: none;
            box-shadow: 0 4px 16px rgba(108, 92, 231, 0.3);
        }

        .confirm-actions a.solid:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(108, 92, 231, 0.4);
        }

        .confirm-actions a.whatsapp {
            background: linear-gradient(135deg, #25D366, #128C7E);
            color: var(--white);
            border: none;
            box-shadow: 0 4px 16px rgba(37, 211, 102, 0.3);
        }

        .confirm-actions a.whatsapp:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(37, 211, 102, 0.4);
        }

        .confirm-actions a.outline {
            border: 1.5px solid rgba(108, 92, 231, 0.15);
            color: var(--text-dark);
            background: transparent;
        }

        .confirm-actions a.outline:hover {
            background: rgba(108, 92, 231, 0.04);
            border-color: var(--purple);
            transform: translateY(-3px);
        }

        .confirm-actions a.call-btn {
            background: linear-gradient(135deg, var(--green), var(--green-light));
            color: var(--white);
            border: none;
            box-shadow: 0 4px 16px rgba(0, 184, 148, 0.3);
        }

        .confirm-actions a.call-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(0, 184, 148, 0.4);
        }

        /* ============================================================
           SUCCESS MESSAGE
           ============================================================ */
        .success-message {
            background: linear-gradient(135deg, rgba(0, 184, 148, 0.08), rgba(85, 239, 196, 0.05));
            border: 1px solid rgba(0, 184, 148, 0.15);
            border-radius: var(--radius-sm);
            padding: 16px 20px;
            margin: 16px 0;
            display: flex;
            align-items: center;
            gap: 14px;
            animation: slideDown 0.6s ease;
        }

        .success-message i {
            font-size: 28px;
            color: var(--green);
            flex-shrink: 0;
        }

        .success-message-content h4 {
            font-size: 14px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 2px;
        }

        .success-message-content p {
            font-size: 13px;
            color: var(--text-gray);
            margin: 0;
        }

        /* ============================================================
           VISIT GUIDE
           ============================================================ */
        .visit-guide {
            background: linear-gradient(135deg, rgba(108, 92, 231, 0.05), rgba(249, 202, 36, 0.03));
            border-radius: var(--radius-sm);
            padding: 20px 24px;
            margin: 16px 0;
            border-left: 4px solid var(--purple);
        }

        .visit-guide h4 {
            font-family: 'Playfair Display', serif;
            font-size: 16px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .visit-guide h4 i {
            color: var(--gold);
        }

        .visit-guide-steps {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
        }

        .visit-step {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 8px 12px;
            background: var(--white);
            border-radius: 8px;
            border: 1px solid rgba(108, 92, 231, 0.06);
        }

        .visit-step .step-number {
            width: 28px;
            height: 28px;
            background: linear-gradient(135deg, var(--purple), var(--gold));
            color: var(--white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            flex-shrink: 0;
        }

        .visit-step .step-text {
            font-size: 12px;
            color: var(--text-gray);
            line-height: 1.4;
        }

        .visit-step .step-text strong {
            color: var(--text-dark);
        }

        /* ============================================================
           CANCELLATION SECTION
           ============================================================ */
        .cancellation-section {
            background: linear-gradient(135deg, rgba(225, 112, 85, 0.05), rgba(250, 177, 160, 0.03));
            border: 1px solid rgba(225, 112, 85, 0.1);
            border-radius: var(--radius-sm);
            padding: 16px 20px;
            margin: 16px 0;
        }

        .cancellation-section h4 {
            font-size: 14px;
            font-weight: 600;
            color: var(--red);
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
        }

        .cancellation-section h4 i {
            font-size: 18px;
        }

        .cancellation-section p {
            font-size: 13px;
            color: var(--text-gray);
            margin-bottom: 8px;
            line-height: 1.6;
        }

        .cancellation-section .cancellation-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .cancellation-section .cancellation-actions a {
            padding: 8px 18px;
            border-radius: var(--radius-sm);
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-family: 'Poppins', sans-serif;
        }

        .cancellation-section .cancellation-actions .btn-cancel {
            background: linear-gradient(135deg, var(--red), var(--red-light));
            color: var(--white);
            border: none;
            box-shadow: 0 4px 16px rgba(225, 112, 85, 0.3);
        }

        .cancellation-section .cancellation-actions .btn-cancel:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(225, 112, 85, 0.4);
        }

        .cancellation-section .cancellation-actions .btn-support {
            background: var(--white);
            color: var(--text-dark);
            border: 1.5px solid rgba(108, 92, 231, 0.15);
        }

        .cancellation-section .cancellation-actions .btn-support:hover {
            border-color: var(--purple);
            transform: translateY(-3px);
        }

        /* ============================================================
           BRANCHES SECTION
           ============================================================ */
        .branches-section {
            background: var(--white);
            border-radius: var(--radius);
            padding: 32px 36px;
            margin-bottom: 36px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(108, 92, 231, 0.06);
            animation: slideDown 0.5s ease;
            position: relative;
            overflow: hidden;
        }

        .branches-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #6c5ce7, #f9ca24, #fd79a8, #00b894, #0984e3);
        }

        .branches-section .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 6px;
        }

        .branches-section .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            font-weight: 700;
            background: linear-gradient(135deg, var(--purple), var(--gold));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .branches-section .section-title i {
            color: var(--gold);
        }

        .branches-section .section-desc {
            color: var(--text-gray);
            font-size: 14px;
            margin-bottom: 24px;
            padding-left: 4px;
        }

        .branches-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .branch-card {
            background: linear-gradient(135deg, rgba(108, 92, 231, 0.04), rgba(249, 202, 36, 0.03));
            border: 1px solid rgba(108, 92, 231, 0.06);
            border-radius: var(--radius-sm);
            padding: 20px 18px;
            transition: var(--transition);
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .branch-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100px;
            height: 100px;
            background: radial-gradient(circle, rgba(108, 92, 231, 0.04), transparent);
            border-radius: 50%;
            transition: var(--transition);
        }

        .branch-card:hover::before {
            transform: scale(2);
        }

        .branch-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow);
            border-color: rgba(108, 92, 231, 0.15);
        }

        .branch-card .branch-icon {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(108, 92, 231, 0.1), rgba(249, 202, 36, 0.1));
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-size: 20px;
            color: var(--purple);
            transition: var(--transition);
        }

        .branch-card:hover .branch-icon {
            background: linear-gradient(135deg, var(--purple), var(--gold));
            color: var(--white);
            transform: scale(1.05);
        }

        .branch-card .branch-name {
            font-weight: 700;
            color: var(--text-dark);
            font-size: 17px;
            margin-bottom: 4px;
        }

        .branch-card .branch-address {
            font-size: 12px;
            color: var(--text-gray);
            margin-bottom: 6px;
            line-height: 1.5;
        }

        .branch-card .branch-hours {
            font-size: 11px;
            color: var(--green);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
        }

        .branch-card .branch-phone {
            font-size: 13px;
            color: var(--purple);
            font-weight: 600;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .branch-card .branch-phone i {
            font-size: 13px;
        }

        .branch-card .branch-actions {
            display: flex;
            gap: 8px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .branch-card .branch-actions a {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-family: 'Poppins', sans-serif;
        }

        .branch-card .branch-actions .btn-map {
            background: rgba(108, 92, 231, 0.1);
            color: var(--purple);
            border: 1px solid rgba(108, 92, 231, 0.1);
        }

        .branch-card .branch-actions .btn-map:hover {
            background: var(--purple);
            color: var(--white);
            transform: translateY(-2px);
        }

        .branch-card .branch-actions .btn-call {
            background: rgba(0, 184, 148, 0.1);
            color: var(--green);
            border: 1px solid rgba(0, 184, 148, 0.1);
        }

        .branch-card .branch-actions .btn-call:hover {
            background: var(--green);
            color: var(--white);
            transform: translateY(-2px);
        }

        .branch-card .branch-actions .btn-whatsapp {
            background: rgba(37, 211, 102, 0.1);
            color: #25D366;
            border: 1px solid rgba(37, 211, 102, 0.1);
        }

        .branch-card .branch-actions .btn-whatsapp:hover {
            background: #25D366;
            color: var(--white);
            transform: translateY(-2px);
        }

        /* Colorful variations for branch cards */
        .branch-card:nth-child(1) .branch-icon { color: #6c5ce7; }
        .branch-card:nth-child(1):hover .branch-icon { background: linear-gradient(135deg, #6c5ce7, #a29bfe); }
        
        .branch-card:nth-child(2) .branch-icon { color: #f9ca24; }
        .branch-card:nth-child(2):hover .branch-icon { background: linear-gradient(135deg, #f9ca24, #fdcb6e); }
        
        .branch-card:nth-child(3) .branch-icon { color: #00b894; }
        .branch-card:nth-child(3):hover .branch-icon { background: linear-gradient(135deg, #00b894, #55efc4); }
        
        .branch-card:nth-child(4) .branch-icon { color: #0984e3; }
        .branch-card:nth-child(4):hover .branch-icon { background: linear-gradient(135deg, #0984e3, #74b9ff); }
        
        .branch-card:nth-child(5) .branch-icon { color: #fd79a8; }
        .branch-card:nth-child(5):hover .branch-icon { background: linear-gradient(135deg, #fd79a8, #ffb8d0); }

        /* ============================================================
           STATS GRID
           ============================================================ */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 36px;
        }

        .stat-card {
            background: var(--white);
            padding: 22px 18px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            text-align: center;
            transition: var(--transition);
            border: 1px solid rgba(108, 92, 231, 0.06);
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

        .stat-card:nth-child(1)::before { background: linear-gradient(90deg, #6c5ce7, #a29bfe); }
        .stat-card:nth-child(2)::before { background: linear-gradient(90deg, #00b894, #55efc4); }
        .stat-card:nth-child(3)::before { background: linear-gradient(90deg, #f9ca24, #fdcb6e); }
        .stat-card:nth-child(4)::before { background: linear-gradient(90deg, #e17055, #fab1a0); }

        .stat-card::after {
            content: '';
            position: absolute;
            bottom: -50px;
            right: -50px;
            width: 100px;
            height: 100px;
            border-radius: 50%;
            opacity: 0.05;
        }

        .stat-card:nth-child(1)::after { background: #6c5ce7; }
        .stat-card:nth-child(2)::after { background: #00b894; }
        .stat-card:nth-child(3)::after { background: #f9ca24; }
        .stat-card:nth-child(4)::after { background: #e17055; }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
            border-color: rgba(108, 92, 231, 0.12);
        }

        .stat-card .stat-number {
            font-family: 'Playfair Display', serif;
            font-size: 34px;
            font-weight: 700;
            color: var(--text-dark);
            line-height: 1.2;
        }

        .stat-card .stat-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-gray);
            font-weight: 500;
            margin-top: 2px;
        }

        .stat-card .stat-icon {
            font-size: 24px;
            margin-bottom: 8px;
            display: block;
        }

        .stat-card:nth-child(1) .stat-icon { color: #6c5ce7; }
        .stat-card:nth-child(2) .stat-icon { color: #00b894; }
        .stat-card:nth-child(3) .stat-icon { color: #f9ca24; }
        .stat-card:nth-child(4) .stat-icon { color: #e17055; }

        /* ============================================================
           BOOKINGS TABLE
           ============================================================ */
        .bookings-wrapper {
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            border: 1px solid rgba(108, 92, 231, 0.06);
            overflow: hidden;
            transition: var(--transition);
        }

        .bookings-wrapper:hover {
            box-shadow: var(--shadow-lg);
        }

        .bookings-header {
            padding: 20px 28px;
            border-bottom: 1px solid rgba(108, 92, 231, 0.06);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            background: linear-gradient(135deg, 
                rgba(108, 92, 231, 0.04), 
                rgba(249, 202, 36, 0.04),
                rgba(253, 121, 168, 0.04)
            );
        }

        .bookings-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            font-weight: 700;
            background: linear-gradient(135deg, var(--purple), var(--gold));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .bookings-header h2 i {
            color: var(--gold);
        }

        .bookings-count {
            background: linear-gradient(135deg, var(--purple), var(--pink));
            color: var(--white);
            padding: 6px 18px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 12px;
            box-shadow: 0 2px 12px rgba(108, 92, 231, 0.3);
        }

        .table-responsive {
            overflow-x: auto;
            padding: 4px;
        }

        .bookings-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 560px;
        }

        .bookings-table thead {
            background: linear-gradient(135deg, 
                rgba(108, 92, 231, 0.04), 
                rgba(249, 202, 36, 0.04)
            );
        }

        .bookings-table th {
            padding: 14px 24px;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-gray);
            border-bottom: 2px solid rgba(108, 92, 231, 0.06);
        }

        .bookings-table th i {
            margin-right: 6px;
        }

        .bookings-table th:nth-child(1) i { color: #6c5ce7; }
        .bookings-table th:nth-child(2) i { color: #00b894; }
        .bookings-table th:nth-child(3) i { color: #f9ca24; }
        .bookings-table th:nth-child(4) i { color: #e17055; }

        .bookings-table tbody tr {
            border-bottom: 1px solid rgba(108, 92, 231, 0.04);
            transition: var(--transition);
        }

        .bookings-table tbody tr:hover {
            background: linear-gradient(135deg, 
                rgba(108, 92, 231, 0.04), 
                rgba(249, 202, 36, 0.04)
            );
            transform: translateX(6px);
        }

        .bookings-table tbody tr:last-child {
            border-bottom: none;
        }

        .bookings-table td {
            padding: 14px 24px;
            color: var(--text-gray);
            font-size: 13px;
            vertical-align: middle;
        }

        .item-name {
            font-weight: 500;
            color: var(--text-dark);
        }

        .item-name i {
            background: linear-gradient(135deg, var(--purple), var(--gold));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-right: 8px;
        }

        /* ============================================================
           STATUS BADGES
           ============================================================ */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 14px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .status-approved {
            background: linear-gradient(135deg, #d4edda, #b7e4c7);
            color: #155724;
            border: 1px solid rgba(0, 184, 148, 0.2);
        }

        .status-pending {
            background: linear-gradient(135deg, #fff3cd, #ffeaa7);
            color: #856404;
            border: 1px solid rgba(249, 202, 36, 0.2);
        }

        .status-cancelled {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            color: #721c24;
            border: 1px solid rgba(225, 112, 85, 0.2);
        }

        /* ============================================================
           EMPTY STATE
           ============================================================ */
        .empty-state {
            padding: 60px 30px;
            text-align: center;
        }

        .empty-icon {
            font-size: 64px;
            background: linear-gradient(135deg, var(--purple), var(--gold), var(--pink));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 16px;
        }

        .empty-state h3 {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            background: linear-gradient(135deg, var(--purple), var(--gold));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 8px;
        }

        .empty-state p {
            color: var(--text-gray);
            font-size: 14px;
            margin-bottom: 24px;
        }

        .btn-gallery {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, var(--purple), var(--pink));
            color: var(--white);
            padding: 12px 30px;
            border: none;
            border-radius: var(--radius-sm);
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            transition: var(--transition);
            box-shadow: 0 4px 16px rgba(108, 92, 231, 0.3);
        }

        .btn-gallery:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(108, 92, 231, 0.4);
        }

        /* ============================================================
           ANIMATIONS
           ============================================================ */
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ============================================================
           RESPONSIVE
           ============================================================ */
        @media (max-width: 992px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 768px) {
            .navbar {
                padding: 12px 20px;
                flex-wrap: wrap;
                gap: 10px;
            }

            .navbar-menu {
                gap: 18px;
                flex-wrap: wrap;
            }

            .navbar-menu a { font-size: 12px; }
            .navbar-brand { font-size: 22px; }

            .container { padding: 24px 16px 36px; }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
                padding: 18px 20px;
            }

            .page-header h1 { font-size: 26px; }

            .confirm-card {
                padding: 24px 20px;
            }

            .confirm-top {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }

            .confirm-title { font-size: 19px; }

            .confirm-meta {
                flex-direction: column;
                gap: 10px;
            }

            .confirm-actions {
                flex-direction: column;
            }

            .confirm-actions a {
                justify-content: center;
                padding: 11px 20px;
            }

            .success-message {
                flex-direction: column;
                text-align: center;
                padding: 16px;
            }

            .visit-guide-steps {
                grid-template-columns: 1fr;
            }

            .branches-section {
                padding: 24px 20px;
            }

            .branches-section .section-title {
                font-size: 20px;
            }

            .branches-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
            }

            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 12px;
            }

            .stat-card .stat-number { font-size: 26px; }

            .bookings-header {
                padding: 16px 20px;
                flex-direction: column;
                align-items: flex-start;
            }

            .bookings-header h2 { font-size: 18px; }

            .bookings-table th,
            .bookings-table td {
                padding: 10px 16px;
                font-size: 12px;
            }
        }

        @media (max-width: 480px) {
            .navbar {
                padding: 10px 14px;
            }

            .navbar-menu {
                gap: 12px;
                width: 100%;
                justify-content: center;
            }

            .navbar-menu a { font-size: 11px; }

            .navbar-user { gap: 8px; }
            .user-avatar { width: 32px; height: 32px; font-size: 12px; }
            .user-name { font-size: 11px; }

            .page-header h1 { font-size: 22px; }

            .branches-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .stat-card { padding: 16px 12px; }
            .stat-card .stat-number { font-size: 22px; }
            .stat-card .stat-label { font-size: 10px; }

            .bookings-table th,
            .bookings-table td {
                padding: 8px 12px;
                font-size: 11px;
            }

            .item-name { font-size: 12px; }

            .status-badge {
                font-size: 10px;
                padding: 3px 10px;
            }

            .empty-state { padding: 40px 16px; }
            .empty-state h3 { font-size: 18px; }

            .cancellation-section .cancellation-actions {
                flex-direction: column;
            }

            .cancellation-section .cancellation-actions a {
                justify-content: center;
            }
        }
    </style>
</head>
<body>

    <!-- ===== NAVBAR ===== -->
    <nav class="navbar">
        <a href="index.php" class="navbar-brand">Ever<span>Glow</span></a>
        <div class="navbar-menu">
            <a href="index.php"><i class="fas fa-home"></i> Home</a>
            <a href="gallery.php"><i class="fas fa-images"></i> Gallery</a>
            <a href="my_bookings.php" class="active"><i class="fas fa-calendar-check"></i> My Bookings</a>
            <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
        </div>
        <div class="navbar-user">
            <div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
            <span class="user-name"><?php echo htmlspecialchars($user_name); ?></span>
        </div>
    </nav>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="container">
        
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1><i class="fas fa-calendar-alt"></i> My Bookings</h1>
                <p>Manage your wedding design bookings</p>
            </div>
            <span class="header-badge"><i class="fas fa-list"></i> <?php echo $total; ?> Booking<?php echo $total > 1 ? 's' : ''; ?></span>
        </div>

        <!-- Confirmation Card -->
        <?php if ($banner): ?>
        <div class="confirm-card <?php echo $banner['type']; ?>" id="confirmCard">
            <div class="confirm-top">
                <div class="confirm-icon"><i class="fas <?php echo $banner['icon']; ?>"></i></div>
                <div class="confirm-content">
                    <div class="confirm-greeting"><?php echo $banner['greeting']; ?></div>
                    <div class="confirm-title"><?php echo $banner['title']; ?></div>
                    <div class="confirm-subtitle"><?php echo $banner['subtitle']; ?></div>
                </div>
            </div>

            <div class="confirm-divider"></div>

            <div class="confirm-item">
                <?php if ($banner['image']): ?>
                    <img src="<?php echo $banner['image']; ?>" alt="<?php echo $banner['item']; ?>" class="confirm-thumb">
                <?php else: ?>
                    <div class="confirm-thumb-fallback"><i class="fas fa-vest"></i></div>
                <?php endif; ?>
                <div>
                    <div class="confirm-item-name"><?php echo $banner['item']; ?></div>
                    <div class="confirm-item-date"><i class="fas fa-calendar-day"></i> <?php echo $banner['date']; ?></div>
                </div>
            </div>

            <?php if ($banner['show_success_message']): ?>
            <!-- ✅ Success Message -->
            <div class="success-message">
                <i class="fas fa-check-circle"></i>
                <div class="success-message-content">
                    <h4>✅ Booking Confirmed Successfully!</h4>
                    <p>Your booking has been approved by our team. We look forward to serving you!</p>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($banner['show_visit_guide']): ?>
            <!-- 📍 Visit Guide -->
            <div class="visit-guide">
                <h4><i class="fas fa-map-signs"></i> How to Visit Our Studio</h4>
                <div class="visit-guide-steps">
                    <div class="visit-step">
                        <span class="step-number">1</span>
                        <div class="step-text">
                            <strong>Choose Your Branch</strong>
                            Select the branch nearest to you from the list below.
                        </div>
                    </div>
                    <div class="visit-step">
                        <span class="step-number">2</span>
                        <div class="step-text">
                            <strong>Get Directions</strong>
                            Click "View Map" for navigation or "Call" to reach us.
                        </div>
                    </div>
                    <div class="visit-step">
                        <span class="step-number">3</span>
                        <div class="step-text">
                            <strong>Visit Us</strong>
                            <strong><?php echo SHOP_HOURS; ?></strong> — We're ready to welcome you! 🎉
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="confirm-meta">
                <?php if ($banner['show_shop_info']): ?>
                <div class="meta-item">
                    <i class="fas fa-location-dot"></i>
                    <span><?php echo SHOP_ADDRESS; ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-clock"></i>
                    <span><?php echo SHOP_HOURS; ?></span>
                </div>
                <?php endif; ?>
                <div class="meta-item">
                    <i class="fas fa-phone"></i>
                    <span><?php echo SHOP_PHONE; ?></span>
                </div>
            </div>

            <?php if ($banner['show_cancellation']): ?>
            <!-- ❌ Cancellation Section -->
            <div class="cancellation-section">
                <h4><i class="fas fa-exclamation-triangle"></i> Need to Cancel Your Booking?</h4>
                <p>
                    We understand that plans can change. If you need to cancel your booking, please 
                    <strong>contact us at least 48 hours in advance</strong> to avoid any cancellation fees.
                    Our team is here to help you reschedule or cancel.
                </p>
                <div class="cancellation-actions">
                    <a href="tel:<?php echo preg_replace('/\s+/', '', SHOP_PHONE); ?>" class="btn-cancel">
                        <i class="fas fa-phone"></i> Call to Cancel
                    </a>
                    <a href="mailto:<?php echo SHOP_EMAIL; ?>?subject=Cancellation%20Request%20-%20Booking&body=Hello%20EverGlow%20Team%2C%0A%0AI%20would%20like%20to%20cancel%20my%20booking.%20Please%20assist%20me%20with%20the%20process.%0A%0AThank%20you." class="btn-support">
                        <i class="fas fa-envelope"></i> Email Support
                    </a>
                    <a href="https://wa.me/<?php echo SHOP_WHATSAPP; ?>?text=I%20would%20like%20to%20cancel%20my%20booking.%20Please%20assist." target="_blank" class="btn-support" style="border-color:rgba(37,211,102,0.2);color:#25D366;">
                        <i class="fab fa-whatsapp"></i> WhatsApp
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <div class="confirm-actions">
                <?php foreach ($banner['actions'] as $action): ?>
                    <a href="<?php echo $action['href']; ?>"
                       class="<?php echo $action['style']; ?>"
                       <?php echo isset($action['target']) ? 'target="' . $action['target'] . '"' : ''; ?>>
                        <i class="fas <?php echo $action['icon']; ?>"></i> <?php echo $action['label']; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Branches Section - Only for Approved bookings -->
        <?php if ($banner && isset($banner['show_branches']) && $banner['show_branches'] === true): ?>
        <div class="branches-section" id="branches">
            <div class="section-header">
                <div class="section-title">
                    <i class="fas fa-store-alt"></i> Our Branches
                </div>
                <span style="font-size:12px;color:var(--text-gray);">
                    <i class="fas fa-map-pin"></i> 5 Locations
                </span>
            </div>
            <p class="section-desc">
                🎉 Your booking is confirmed! Visit any of our branches for your wedding needs.
            </p>

            <div class="branches-grid">
                <?php foreach ($branches as $branch): ?>
                <div class="branch-card">
                    <div class="branch-icon">
                        <i class="fas <?php echo $branch['icon']; ?>"></i>
                    </div>
                    <div class="branch-name"><?php echo $branch['name']; ?></div>
                    <div class="branch-address"><?php echo $branch['address']; ?></div>
                    <div class="branch-hours">
                        <i class="fas fa-clock"></i> <?php echo $branch['hours']; ?>
                    </div>
                    <div class="branch-phone">
                        <i class="fas fa-phone"></i> <?php echo $branch['phone']; ?>
                    </div>
                    <div class="branch-actions">
                        <a href="<?php echo $branch['map']; ?>" target="_blank" class="btn-map">
                            <i class="fas fa-location-dot"></i> Map
                        </a>
                        <a href="tel:<?php echo preg_replace('/[^0-9]/', '', $branch['phone']); ?>" class="btn-call">
                            <i class="fas fa-phone"></i> Call
                        </a>
                        <a href="https://wa.me/<?php echo $branch['whatsapp']; ?>?text=Hello%2C%20I%20want%20to%20visit%20your%20<?php echo urlencode($branch['name']); ?>%20branch.%20My%20booking%20is%20confirmed." target="_blank" class="btn-whatsapp">
                            <i class="fab fa-whatsapp"></i> WhatsApp
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-icon"><i class="fas fa-list-check"></i></span>
                <div class="stat-number"><?php echo $total; ?></div>
                <div class="stat-label">Total Bookings</div>
            </div>
            <div class="stat-card">
                <span class="stat-icon"><i class="fas fa-check-circle"></i></span>
                <div class="stat-number"><?php echo $approved; ?></div>
                <div class="stat-label">Approved</div>
            </div>
            <div class="stat-card">
                <span class="stat-icon"><i class="fas fa-clock"></i></span>
                <div class="stat-number"><?php echo $pending; ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card">
                <span class="stat-icon"><i class="fas fa-times-circle"></i></span>
                <div class="stat-number"><?php echo $cancelled; ?></div>
                <div class="stat-label">Cancelled</div>
            </div>
        </div>

        <!-- Bookings Table -->
        <div class="bookings-wrapper">
            <?php if ($total > 0): ?>
                <div class="bookings-header">
                    <h2><i class="fas fa-book-open"></i> Your Bookings</h2>
                    <span class="bookings-count">
                        <i class="fas fa-list"></i> <?php echo $total; ?> Booking<?php echo $total > 1 ? 's' : ''; ?>
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="bookings-table">
                        <thead>
                            <tr>
                                <th><i class="fas fa-box"></i> Item Name</th>
                                <th><i class="fas fa-calendar"></i> Event Date</th>
                                <th><i class="fas fa-info-circle"></i> Status</th>
                                <th><i class="fas fa-clock"></i> Booked On</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($result)): 
                                $status = htmlspecialchars($row['status']);
                                $status_lower = strtolower($status);
                                $status_class = ($status_lower == 'approved' || $status_lower == 'confirmed') ? 'status-approved' : (($status_lower == 'cancelled') ? 'status-cancelled' : 'status-pending');
                                $status_icon = ($status_lower == 'approved' || $status_lower == 'confirmed') ? 'fa-check-circle' : (($status_lower == 'cancelled') ? 'fa-times-circle' : 'fa-clock');
                                $display_status = ($status_lower == 'approved' || $status_lower == 'confirmed') ? 'CONFIRMED' : strtoupper($status);
                            ?>
                            <tr>
                                <td>
                                    <span class="item-name">
                                        <i class="fas fa-vest"></i>
                                        <?php echo htmlspecialchars($row['item_name']); ?>
                                    </span>
                                </td>
                                <td>
                                    <i class="fas fa-calendar-day" style="color:var(--gold);margin-right:6px;opacity:0.6;"></i>
                                    <?php echo htmlspecialchars($row['event_date']); ?>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $status_class; ?>">
                                        <i class="fas <?php echo $status_icon; ?>"></i>
                                        <?php echo $display_status; ?>
                                    </span>
                                </td>
                                <td style="color:var(--text-gray);font-size:12px;">
                                    <?php echo htmlspecialchars($row['booking_date']); ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-inbox"></i></div>
                    <h3>No Bookings Yet</h3>
                    <p>You haven't made any bookings. Browse our gallery and book your favorite design!</p>
                    <a href="gallery.php" class="btn-gallery">
                        <i class="fas fa-images"></i> Browse Gallery
                    </a>
                </div>
            <?php endif; ?>
        </div>

    </div>

</body>
</html>