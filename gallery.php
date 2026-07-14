<?php
session_start(); 

// Database Connection
include 'db_connect.php';

$conn = mysqli_connect("localhost", "root", "", "everglow_db");

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8");

// Get category filter from URL
$category_filter = isset($_GET['cat']) ? mysqli_real_escape_string($conn, $_GET['cat']) : '';

// ============================================================
// ✅ IMAGE PATH DETECTION FUNCTION - FINAL
// ============================================================
function getImagePath($image_path) {
    if (empty($image_path)) {
        return '../uploads/default.jpg';
    }
    
    // Get just the filename
    $filename = basename($image_path);
    
    // Check all possible locations
    $paths_to_check = [
        '../uploads/' . $filename,
        '../uploads/profiles/' . $filename,
        '../uploads/designs/' . $filename,
        '../' . $image_path,
        $image_path,
        'uploads/' . $filename,
        'uploads/profiles/' . $filename
    ];
    
    foreach ($paths_to_check as $path) {
        if (!empty($path) && file_exists($path) && !is_dir($path)) {
            return $path;
        }
    }
    
    // If no image found, return default
    return '../uploads/default.jpg';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EverGlow Gallery | Wedding Collections</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    
    <style>
        /* ==================== VARIABLES & RESET ==================== */
        :root {
            --primary: #1a2035;
            --primary-dark: #0f1422;
            --primary-light: #2a3050;
            --sidebar-bg: #1a2035;
            --sidebar-active: #6c5ce7;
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
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Poppins', sans-serif;
            color: var(--text-dark);
            background-color: var(--bg);
            overflow-x: hidden;
            line-height: 1.6;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Playfair Display', serif;
            font-weight: 600;
            letter-spacing: -0.5px;
        }

        h1 { font-size: 3.5rem; line-height: 1.2; }
        h2 { font-size: 2.8rem; line-height: 1.3; }
        h3 { font-size: 1.8rem; }

        /* ==================== NAVBAR ==================== */
        nav {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            padding: 16px 60px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(26, 32, 53, 0.95);
            backdrop-filter: blur(15px);
            z-index: 1000;
            box-shadow: 0 2px 30px rgba(0, 0, 0, 0.15);
            border-bottom: 1px solid rgba(249, 202, 36, 0.1);
        }

        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 26px;
            font-weight: 700;
            color: var(--white);
            text-decoration: none;
            letter-spacing: 1px;
        }

        .logo span {
            color: var(--gold);
        }

        nav ul {
            display: flex;
            list-style: none;
            gap: 25px;
            align-items: center;
        }

        nav ul li a {
            color: rgba(255, 255, 255, 0.8);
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

        nav ul li a:hover {
            color: var(--gold);
        }

        nav ul li a.active {
            color: var(--gold);
        }

        .btn-admin {
            display: inline-block !important;
            background: linear-gradient(135deg, var(--gold), var(--gold-dark));
            color: var(--primary) !important;
            padding: 8px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: var(--transition);
            box-shadow: 0 4px 16px rgba(249, 202, 36, 0.25);
        }

        .btn-admin:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(249, 202, 36, 0.35);
        }

        .btn-admin::after {
            display: none !important;
        }

        .hamburger {
            display: none;
            flex-direction: column;
            gap: 5px;
            cursor: pointer;
            z-index: 1001;
        }

        .hamburger span {
            width: 28px;
            height: 2.5px;
            background: var(--white);
            border-radius: 3px;
            transition: var(--transition);
        }

        #menu-toggle {
            display: none;
        }

        /* ==================== PAGE HEADER ==================== */
        .gallery-header {
            background: linear-gradient(135deg, 
                #1a2035 0%, 
                #2a1a4e 25%, 
                #4a1a6e 50%, 
                #2a3050 75%, 
                #1a2035 100%
            );
            padding: 150px 60px 100px;
            text-align: center;
            margin-top: 70px;
            position: relative;
            overflow: hidden;
        }

        .gallery-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: 
                radial-gradient(circle at 20% 30%, rgba(108, 92, 231, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 70%, rgba(249, 202, 36, 0.2) 0%, transparent 40%),
                radial-gradient(circle at 50% 50%, rgba(255, 107, 107, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 30% 80%, rgba(0, 206, 209, 0.1) 0%, transparent 40%);
            animation: gradientMove 15s ease-in-out infinite;
            z-index: 0;
            pointer-events: none;
        }

        @keyframes gradientMove {
            0%, 100% { transform: translate(0, 0) scale(1); }
            25% { transform: translate(-5%, -5%) scale(1.05); }
            50% { transform: translate(5%, 5%) scale(1.1); }
            75% { transform: translate(-5%, 5%) scale(1.05); }
        }

        .gallery-header::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(2px 2px at 20% 30%, rgba(255,255,255,0.5), transparent),
                radial-gradient(2px 2px at 40% 70%, rgba(255,255,255,0.4), transparent),
                radial-gradient(2px 2px at 60% 20%, rgba(255,255,255,0.6), transparent),
                radial-gradient(2px 2px at 80% 80%, rgba(255,255,255,0.3), transparent),
                radial-gradient(2px 2px at 10% 90%, rgba(255,255,255,0.5), transparent),
                radial-gradient(2px 2px at 90% 10%, rgba(255,255,255,0.4), transparent),
                radial-gradient(3px 3px at 30% 50%, rgba(249, 202, 36, 0.3), transparent),
                radial-gradient(3px 3px at 70% 40%, rgba(108, 92, 231, 0.3), transparent),
                radial-gradient(3px 3px at 50% 80%, rgba(255, 107, 107, 0.2), transparent);
            background-size: 200px 200px;
            animation: particleFloat 20s linear infinite;
            z-index: 0;
            pointer-events: none;
        }

        @keyframes particleFloat {
            0% { background-position: 0 0; }
            100% { background-position: 200px 200px; }
        }

        .gallery-header .glow-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(60px);
            z-index: 0;
            pointer-events: none;
            animation: orbFloat 8s ease-in-out infinite;
        }

        .gallery-header .glow-orb.orb1 {
            width: 300px;
            height: 300px;
            background: rgba(108, 92, 231, 0.2);
            top: -100px;
            right: -50px;
            animation-delay: 0s;
        }

        .gallery-header .glow-orb.orb2 {
            width: 250px;
            height: 250px;
            background: rgba(249, 202, 36, 0.15);
            bottom: -80px;
            left: -30px;
            animation-delay: -3s;
        }

        .gallery-header .glow-orb.orb3 {
            width: 200px;
            height: 200px;
            background: rgba(255, 107, 107, 0.1);
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            animation-delay: -5s;
        }

        @keyframes orbFloat {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(20px, -20px) scale(1.2); }
        }

        .gallery-header h1 {
            color: var(--white);
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
            text-shadow: 0 4px 30px rgba(0,0,0,0.3);
        }

        .gallery-header h1 span {
            background: linear-gradient(135deg, #f9ca24, #f0932b, #f9ca24);
            background-size: 200% 200%;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: goldShine 3s ease-in-out infinite;
        }

        @keyframes goldShine {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .gallery-header p {
            color: rgba(255, 255, 255, 0.85);
            font-size: 1.1rem;
            position: relative;
            z-index: 1;
            max-width: 600px;
            margin: 0 auto;
            text-shadow: 0 2px 20px rgba(0,0,0,0.2);
        }

        /* ==================== CONTROLS ==================== */
        .gallery-controls {
            padding: 40px 60px 30px;
            background: var(--bg);
        }

        .search-container {
            margin-bottom: 30px;
        }

        .search-bar {
            width: 100%;
            max-width: 600px;
            display: block;
            margin: 0 auto;
            padding: 14px 24px;
            border: 2px solid rgba(108, 92, 231, 0.2);
            border-radius: 50px;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
            transition: var(--transition);
            background: var(--white);
            box-shadow: var(--shadow);
        }

        .search-bar:focus {
            outline: none;
            box-shadow: 0 0 0 4px rgba(108, 92, 231, 0.1);
            border-color: var(--sidebar-active);
        }

        .filter-buttons {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 10px 24px;
            border: 2px solid var(--text-light);
            background: var(--white);
            color: var(--text-dark);
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-decoration: none;
        }

        .filter-btn:hover,
        .filter-btn.active {
            background: linear-gradient(135deg, var(--sidebar-active), #8c7fe6);
            color: var(--white);
            border-color: var(--sidebar-active);
            box-shadow: 0 4px 16px rgba(108, 92, 231, 0.3);
        }

        /* ==================== GALLERY GRID ==================== */
        .gallery-container {
            padding: 30px 60px 80px;
            background: var(--bg);
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
            max-width: 1400px;
            margin: 0 auto;
        }

        .gallery-card {
            background: var(--white);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            cursor: pointer;
            position: relative;
        }

        .gallery-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
        }

        .gallery-card-image-wrap {
            width: 100%;
            height: 280px;
            background: #f1efe6;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        .gallery-card-image {
            width: 100%;
            height: 100%;
            object-fit: contain;
            transition: var(--transition);
        }

        .gallery-card:hover .gallery-card-image {
            transform: scale(1.05);
        }

        .gallery-card-content {
            padding: 18px 20px 20px;
        }

        .gallery-card h3 {
            font-size: 1.1rem;
            color: var(--text-dark);
            margin-bottom: 6px;
        }

        .gallery-card-category {
            display: inline-block;
            background: linear-gradient(135deg, var(--sidebar-active), #8c7fe6);
            color: var(--white);
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
        }

        .gallery-card p {
            font-size: 0.9rem;
            color: var(--text-gray);
            margin-bottom: 12px;
            height: 2.4em;
            overflow: hidden;
        }

        .gallery-card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 12px;
            border-top: 1px solid #e8e8e8;
        }

        .gallery-card-price {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
            color: var(--gold-dark);
            font-weight: 700;
        }

        .view-btn {
            padding: 6px 16px;
            background: var(--primary);
            color: var(--white);
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .view-btn:hover {
            background: var(--primary-light);
            transform: translateX(3px);
        }

        /* ==================== MODAL ==================== */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(5px);
            z-index: 2000;
            justify-content: center;
            align-items: center;
            padding: 20px;
            animation: fadeIn 0.3s ease-out;
            overflow-y: auto;
        }

        .modal.show {
            display: flex;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background: var(--white);
            border-radius: var(--radius);
            max-width: 1000px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 35px;
            padding: 35px;
            position: relative;
            animation: slideUp 0.3s ease-out;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
            margin: auto;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .close-btn {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 28px;
            cursor: pointer;
            color: var(--text-dark);
            transition: var(--transition);
            background: none;
            border: none;
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--bg);
        }

        .close-btn:hover {
            background: var(--sidebar-active);
            color: var(--white);
            transform: rotate(90deg);
        }

        .modal-image-wrap {
            width: 100%;
            height: 380px;
            background: #f1efe6;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .modal-image {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .modal-details h2 {
            color: var(--text-dark);
            margin-bottom: 12px;
            font-size: 1.8rem;
        }

        .modal-details-category {
            display: inline-block;
            background: linear-gradient(135deg, var(--sidebar-active), #8c7fe6);
            color: var(--white);
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 12px;
        }

        .modal-price {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            color: var(--gold-dark);
            font-weight: 700;
            margin-bottom: 16px;
        }

        .modal-description {
            color: var(--text-gray);
            line-height: 1.8;
            margin-bottom: 25px;
            font-size: 0.95rem;
        }

        .modal-actions {
            display: flex;
            gap: 12px;
            margin-bottom: 25px;
        }

        .btn-book {
            flex: 1;
            padding: 12px;
            background: linear-gradient(135deg, var(--gold), var(--gold-dark));
            color: var(--primary);
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-family: 'Poppins', sans-serif;
            box-shadow: 0 4px 15px rgba(249, 202, 36, 0.3);
        }

        .btn-book:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(249, 202, 36, 0.4);
        }

        /* ==================== BOOKING FORM ==================== */
        #bookingForm {
            display: none;
            border-top: 2px solid #e8e8e8;
            padding-top: 20px;
            margin-top: 20px;
        }

        #bookingForm.show {
            display: block;
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        #bookingForm h3 {
            color: var(--text-dark);
            margin-bottom: 16px;
            font-size: 1.2rem;
        }

        .form-group {
            margin-bottom: 14px;
        }

        .form-group label {
            display: block;
            color: var(--text-dark);
            font-weight: 600;
            margin-bottom: 6px;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid #e8e8e8;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
            transition: var(--transition);
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--sidebar-active);
            box-shadow: 0 0 0 4px rgba(108, 92, 231, 0.1);
        }

        .form-group-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        .btn-submit {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, var(--sidebar-active), #8c7fe6);
            color: var(--white);
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-family: 'Poppins', sans-serif;
            box-shadow: 0 4px 15px rgba(108, 92, 231, 0.3);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(108, 92, 231, 0.4);
        }

        .booked-date {
            background-color: #ffcccc !important;
            text-decoration: line-through;
            cursor: not-allowed;
        }

        /* ==================== EMPTY STATE ==================== */
        .empty-state {
            text-align: center;
            padding: 80px 40px;
            color: var(--text-gray);
            grid-column: 1/-1;
        }

        .empty-state h3 {
            color: var(--text-dark);
            margin-bottom: 12px;
        }

        /* ==================== ALERTS ==================== */
        .alert {
            display: none;
            padding: 14px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            position: fixed;
            top: 90px;
            right: 20px;
            max-width: 380px;
            z-index: 3000;
            animation: slideIn 0.3s ease-out;
        }

        .alert.show {
            display: block;
        }

        .alert-success {
            background: #d4edda;
            border-left: 4px solid #28a745;
            color: #155724;
        }

        .alert-error {
            background: #f8d7da;
            border-left: 4px solid #dc3545;
            color: #721c24;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(100px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        /* Flatpickr styling */
        .flatpickr-calendar {
            z-index: 2001;
        }

        /* ==================== RESPONSIVE ==================== */
        @media (max-width: 992px) {
            .gallery-header {
                padding: 130px 40px 80px;
            }
        }

        @media (max-width: 768px) {
            nav {
                padding: 14px 25px;
            }

            .logo {
                font-size: 20px;
            }

            nav ul {
                display: none;
                position: absolute;
                top: 65px;
                left: 0;
                width: 100%;
                background: rgba(26, 32, 53, 0.98);
                flex-direction: column;
                text-align: center;
                padding: 25px 0;
                gap: 0;
                backdrop-filter: blur(10px);
            }

            #menu-toggle:checked ~ ul {
                display: flex;
            }

            nav ul li {
                margin: 10px 0;
            }

            nav ul li a {
                font-size: 12px;
            }

            .hamburger {
                display: flex;
            }

            .gallery-header,
            .gallery-controls,
            .gallery-container {
                padding: 100px 20px 50px;
            }

            .gallery-header h1 {
                font-size: 2rem;
            }

            .gallery-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
                gap: 15px;
            }

            .gallery-card-image-wrap {
                height: 220px;
            }

            .modal-content {
                grid-template-columns: 1fr;
                gap: 20px;
                padding: 20px;
                max-height: 95vh;
            }

            .form-group-row {
                grid-template-columns: 1fr;
            }

            .gallery-controls {
                padding: 30px 20px;
            }

            .filter-btn {
                padding: 8px 18px;
                font-size: 11px;
            }
        }

        @media (max-width: 480px) {
            .gallery-header {
                padding: 80px 20px 40px;
            }

            .gallery-header h1 {
                font-size: 1.6rem;
            }

            .gallery-grid {
                grid-template-columns: 1fr;
            }

            .modal-content {
                padding: 16px;
            }

            .modal-image-wrap {
                height: 250px;
            }

            .filter-buttons {
                gap: 8px;
            }

            .filter-btn {
                padding: 6px 14px;
                font-size: 10px;
            }

            .search-bar {
                padding: 12px 18px;
                font-size: 13px;
            }

            .btn-admin {
                padding: 6px 14px;
                font-size: 10px;
            }
        }
        /* ============================================================
           NAVBAR - SUPER COLORFUL (Same as Home Page)
           ============================================================ */
        nav {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            padding: 16px 60px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(26, 32, 53, 0.92);
            backdrop-filter: blur(20px);
            z-index: 1000;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.15);
            border-bottom: 1px solid rgba(108, 92, 231, 0.1);
            transition: var(--transition);
        }

        nav::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, #6c5ce7, #f9ca24, #fd79a8, #00b894, #0984e3, #6c5ce7);
            background-size: 200% 100%;
            animation: rainbowBorder 4s ease-in-out infinite;
        }

        @keyframes rainbowBorder {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        nav.scrolled {
            background: rgba(26, 32, 53, 0.98);
            padding: 12px 60px;
            box-shadow: 0 8px 40px rgba(0, 0, 0, 0.25);
        }

        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 26px;
            font-weight: 700;
            color: var(--white);
            text-decoration: none;
            letter-spacing: 0.5px;
        }

        .logo span { 
            background: linear-gradient(135deg, #f9ca24, #f0932b, #f9ca24);
            background-size: 200% 200%;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: goldShine 3s ease-in-out infinite;
        }

        @keyframes goldShine {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        nav ul {
            display: flex;
            list-style: none;
            gap: 30px;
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
            background: linear-gradient(90deg, #6c5ce7, #f9ca24);
            transition: width 0.3s ease;
            box-shadow: 0 0 10px rgba(108, 92, 231, 0.3);
        }

        nav ul li a:hover { color: var(--white); }
        nav ul li a:hover::after { width: 100%; }
        nav ul li a.active { color: #f9ca24; }
        nav ul li a.active::after { width: 100%; }

        .btn-admin {
            display: inline-block !important;
            background: linear-gradient(135deg, #6c5ce7, #fd79a8);
            color: var(--white) !important;
            padding: 8px 22px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: var(--transition);
            box-shadow: 0 4px 20px rgba(108, 92, 231, 0.3);
            position: relative;
            overflow: hidden;
        }

        .btn-admin::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            animation: shimmerBtn 3s infinite;
            transform: rotate(45deg);
        }

        @keyframes shimmerBtn {
            0% { transform: translate(-100%, -100%) rotate(45deg); }
            100% { transform: translate(100%, 100%) rotate(45deg); }
        }

        .btn-admin:hover {
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 8px 35px rgba(108, 92, 231, 0.4);
        }

        .btn-admin::after { display: none !important; }

        .hamburger {
            display: none;
            flex-direction: column;
            gap: 5px;
            cursor: pointer;
            z-index: 1001;
        }

        .hamburger span {
            width: 28px;
            height: 2.5px;
            background: var(--white);
            border-radius: 2px;
            transition: var(--transition);
        }

        #menu-toggle { display: none; }
    </style>
</head>
<body>

    <!-- NAVIGATION -->
     <?php include 'navbar.php'; ?>

    <!-- HEADER -->
    <div class="gallery-header">
        <div class="glow-orb orb1"></div>
        <div class="glow-orb orb2"></div>
        <div class="glow-orb orb3"></div>
        
        <?php 
            $category = isset($_GET['cat']) ? htmlspecialchars($_GET['cat']) : 'Wedding'; 
        ?>
        <h1><?php echo $category; ?> <span>Collection</span></h1>
        <p>Discover our exquisite <?php echo strtolower($category); ?> wear collection. From traditional elegance to modern luxury, find the perfect look for your special day.</p>
    </div>

    <!-- CONTROLS -->
    <div class="gallery-controls">
        <div class="search-container">
            <input type="text" id="searchInput" class="search-bar" placeholder="Search collections (bridal, groom,  jewelry)..." onkeyup="filterGallery()">
        </div>

        <div class="filter-buttons">
            <a href="gallery.php" class="filter-btn <?php echo empty($category_filter) ? 'active' : ''; ?>">All Collections</a>
            <a href="gallery.php?cat=Bridal" class="filter-btn <?php echo $category_filter === 'Bridal' ? 'active' : ''; ?>">Bridal</a>
            <a href="gallery.php?cat=Groom" class="filter-btn <?php echo $category_filter === 'Groom' ? 'active' : ''; ?>">Groom</a>

            <a href="gallery.php?cat=Jewelry" class="filter-btn <?php echo $category_filter === 'Jewelry' ? 'active' : ''; ?>">Jewelry</a>
        </div>
    </div>

    <!-- GALLERY -->
    <div class="gallery-container">
        <div class="gallery-grid" id="gallery">
            <?php
                $sql = "SELECT id, title, image_path, price, description, category FROM designs WHERE 1=1";
                
                if (!empty($category_filter)) {
                    $sql .= " AND category = '$category_filter'";
                }
                
                $sql .= " ORDER BY id DESC";
                
                $result = mysqli_query($conn, $sql);

                if ($result && mysqli_num_rows($result) > 0) {
                    while($row = mysqli_fetch_assoc($result)) {
                        $id = $row['id'];
                        $title = htmlspecialchars($row['title']);
                        
                        // ✅ FIXED: Use the function to find image in any location
                        $image = getImagePath($row['image_path']);
                        
                        $price = htmlspecialchars($row['price']);
                        $description = htmlspecialchars($row['description']);
                        $category = htmlspecialchars($row['category']);
                        
                        $emoji = '';
                        switch($category) {
                            case 'Bridal': $emoji = '✨'; break;
                            case 'Groom': $emoji = '👔'; break;
                            case 'Decoration': $emoji = '🌸'; break;
                            case 'Jewelry': $emoji = '💎'; break;
                            default: $emoji = '📷'; break;
                        }
                        
                        echo '<div class="gallery-card" data-category="' . strtolower($category) . '" onclick="openModal(' . $id . ', \'' . addslashes($image) . '\', \'' . addslashes($title) . '\', \'' . addslashes($category) . '\', \'' . addslashes($price) . '\', \'' . addslashes($description) . '\')">';
                        echo '<div class="gallery-card-image-wrap">';
                        echo '<img src="' . $image . '" alt="' . $title . '" class="gallery-card-image" onerror="this.parentElement.innerHTML=\'<div style=\\\'padding:40px;text-align:center;color:#999;\\\'><i class=\\\'fas fa-image\\\' style=\\\'font-size:48px;display:block;margin-bottom:10px;\\\'></i>No Image<br><small style=\\\'font-size:10px;\\\'>' . addslashes($image) . '</small></div>\';">';
                        echo '</div>';
                        echo '<div class="gallery-card-content">';
                        echo '<div class="gallery-card-category">' . $emoji . ' ' . $category . '</div>';
                        echo '<h3>' . $title . '</h3>';
                        echo '<p>' . substr($description, 0, 60) . '...</p>';
                        echo '<div class="gallery-card-footer">';
                        echo '<div class="gallery-card-price">LKR ' . $price . '</div>';
                        echo '<button class="view-btn">View</button>';
                        echo '</div>';
                        echo '</div>';
                        echo '</div>';
                    }
                } else {
                    echo '<div class="empty-state"><h3>No Products Found</h3><p>Try adjusting your filters or search.</p></div>';
                }

                mysqli_close($conn);
            ?>
        </div>
    </div>

    <!-- MODAL -->
    <div class="modal" id="modal">
        <div class="modal-content">
            <button class="close-btn" onclick="closeModal()">&times;</button>
            
            <div>
                <div class="modal-image-wrap">
                    <img id="modalImage" src="" alt="Product" class="modal-image">
                </div>
            </div>

            <div class="modal-details">
                <div id="modalCategory" class="modal-details-category"></div>
                <h2 id="modalTitle"></h2>
                <div id="modalPrice" class="modal-price"></div>
                <p id="modalDescription" class="modal-description"></p>

                <div class="modal-actions">
                    <button type="button" class="btn-book" onclick="toggleBookingForm()">
                        BOOK NOW
                    </button>
                </div>

                <form id="bookingForm" action="booking_process.php" method="POST">
                    <h3>Booking Details</h3>
                    
                    <input type="hidden" id="productId" name="product_id" value="">
                    
                    <div class="form-group-row">
                        <div class="form-group">
                            <label>Full Name *</label>
                            <input type="text" name="name" required placeholder="Enter your full name">
                        </div>
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="email" required placeholder="your@email.com">
                        </div>
                    </div>

                    <div class="form-group-row">
                        <div class="form-group">
                            <label>Phone Number *</label>
                            <input type="tel" name="phone" required placeholder="+94 XX XXX XXXX">
                        </div>
                        <div class="form-group">
                            <label>Event Date *</label>
                            <input type="date" name="event_date" class="date-picker" required placeholder="Select date">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Booking Date *</label>
                        <input type="date" name="booking_date" class="date-picker" required placeholder="Select booking date">
                    </div>
                    <div class="form-group">
                        <label>Address *</label>
                        <input type="text" name="address" required placeholder="Your address">
                    </div>

                    <div class="form-group">
                        <label>Notes (Optional)</label>
                        <textarea name="notes" rows="3" placeholder="Any special requests or notes?"></textarea>
                    </div>

                    <button type="submit" class="btn-submit">Confirm Booking</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Alert Messages -->
    <div class="alert alert-success" id="successAlert"></div>
    <div class="alert alert-error" id="errorAlert"></div>

    <script>
        // ==================== MODAL FUNCTIONS ====================
        function openModal(id, imgSrc, title, category, price, desc) {
            document.getElementById('productId').value = id;
            document.getElementById('modalImage').src = imgSrc;
            document.getElementById('modalTitle').textContent = title;
            document.getElementById('modalCategory').textContent = category;
            document.getElementById('modalPrice').textContent = 'LKR ' + price;
            document.getElementById('modalDescription').textContent = desc;
            
            document.getElementById('modal').classList.add('show');
            document.getElementById('bookingForm').reset();
            document.getElementById('bookingForm').classList.remove('show');
            
            loadBookedDates(id);
        }

        function closeModal() {
            document.getElementById('modal').classList.remove('show');
        }

        // ==================== DATE PICKER & FETCH ====================
        function loadBookedDates(designId) {
            fetch('get_booked_dates.php?design_id=' + designId)
                .then(response => response.json())
                .then(bookedDates => {
                    const dateInputs = document.querySelectorAll('.date-picker');
                    dateInputs.forEach(input => {
                        if (input._flatpickr) input._flatpickr.destroy();
                        
                        flatpickr(input, {
                            minDate: "today",
                            dateFormat: "Y-m-d",
                            disable: bookedDates,
                            onDayCreate: function(dObj, dStr, fp, dayElem) {
                                if (bookedDates.includes(dayElem.dateObj.toISOString().split('T')[0])) {
                                    dayElem.classList.add("booked-date");
                                    dayElem.style.color = "red";
                                    dayElem.style.fontWeight = "bold";
                                }
                            }
                        });
                    });
                });
        }

        // ==================== OTHER FUNCTIONS ====================
        function toggleBookingForm() {
            var isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;

            if (!isLoggedIn) {
                alert("Booking කිරීමට කරුණාකර පළමුව Login වන්න.");
                window.location.href = 'login.php';
                return;
            }

            const form = document.getElementById('bookingForm');
            
            if (form.style.display === "none" || form.style.display === "") {
                form.style.display = "block";
            } else {
                form.style.display = "none";
            }
        }

        function filterGallery() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const cards = document.querySelectorAll('.gallery-card');
            cards.forEach(card => {
                const title = card.querySelector('h3').textContent.toLowerCase();
                const category = card.getAttribute('data-category').toLowerCase();
                card.style.display = (title.includes(searchTerm) || category.includes(searchTerm)) ? '' : 'none';
            });
        }

        // Modal Close on outside click
        document.getElementById('modal').addEventListener('click', (e) => {
            if (e.target === document.getElementById('modal')) closeModal();
        });

        // Load messages
        window.addEventListener('load', () => {
            const params = new URLSearchParams(window.location.search);
            if (params.has('success')) showAlert('success', params.get('success'));
            if (params.has('error')) showAlert('error', params.get('error'));
        });

        function showAlert(type, message) {
            const alertElement = type === 'success' ? document.getElementById('successAlert') : document.getElementById('errorAlert');
            alertElement.textContent = message;
            alertElement.classList.add('show');
            setTimeout(() => alertElement.classList.remove('show'), 5000);
        }
    </script>

</body>
</html>