<?php
session_start();
include 'db_connect.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | EverGlow.lk</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ============================================================
           ROOT VARIABLES
           ============================================================ */
        :root {
            --primary: #1a2035;
            --gold: #f9ca24;
            --gold-dark: #f0932b;
            --bg: #f5f6fa;
            --white: #ffffff;
            --text-dark: #1a1a2e;
            --text-gray: #6b7280;
            --shadow: 0 4px 20px rgba(0,0,0,0.06);
            --shadow-hover: 0 20px 60px rgba(0,0,0,0.10);
            --radius: 16px;
            --transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg);
            color: var(--text-dark);
            overflow-x: hidden;
            line-height: 1.7;
            min-height: 100vh;
        }
        h1, h2, h3, h4 {
            font-family: 'Playfair Display', serif;
            font-weight: 600;
            letter-spacing: -0.5px;
        }

        /* ============================================================
           NAVBAR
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

        /* ============================================================
           PAGE HEADER
           ============================================================ */
        .page-header {
            background: linear-gradient(135deg, #1a2035 0%, #2a1a4e 25%, #4a1a6e 50%, #2a3050 75%, #1a2035 100%);
            padding: 180px 60px 120px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle at 20% 30%, rgba(108,92,231,0.3) 0%, transparent 50%),
                        radial-gradient(circle at 80% 70%, rgba(249,202,36,0.2) 0%, transparent 40%),
                        radial-gradient(circle at 50% 50%, rgba(255,107,107,0.15) 0%, transparent 50%);
            animation: gradientMove 15s ease-in-out infinite;
            z-index: 0;
            pointer-events: none;
        }
        @keyframes gradientMove {
            0%,100% { transform: translate(0,0) scale(1); }
            25% { transform: translate(-5%,-5%) scale(1.05); }
            50% { transform: translate(5%,5%) scale(1.1); }
            75% { transform: translate(-5%,5%) scale(1.05); }
        }
        .page-header::after {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: radial-gradient(2px 2px at 20% 30%, rgba(255,255,255,0.5), transparent),
                        radial-gradient(2px 2px at 40% 70%, rgba(255,255,255,0.4), transparent),
                        radial-gradient(3px 3px at 30% 50%, rgba(249,202,36,0.3), transparent),
                        radial-gradient(3px 3px at 70% 40%, rgba(108,92,231,0.3), transparent);
            background-size: 200px 200px;
            animation: particleFloat 20s linear infinite;
            z-index: 0;
            pointer-events: none;
        }
        @keyframes particleFloat {
            0% { background-position: 0 0; }
            100% { background-position: 200px 200px; }
        }
        .page-header .glow-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(60px);
            z-index: 0;
            pointer-events: none;
            animation: orbFloat 8s ease-in-out infinite;
        }
        .page-header .glow-orb.orb1 { width: 300px; height: 300px; background: rgba(108,92,231,0.2); top: -100px; right: -50px; }
        .page-header .glow-orb.orb2 { width: 250px; height: 250px; background: rgba(249,202,36,0.15); bottom: -80px; left: -30px; animation-delay: -3s; }
        .page-header .glow-orb.orb3 { width: 200px; height: 200px; background: rgba(255,107,107,0.1); top: 50%; left: 50%; transform: translate(-50%,-50%); animation-delay: -5s; }
        @keyframes orbFloat {
            0%,100% { transform: translate(0,0) scale(1); }
            50% { transform: translate(20px,-20px) scale(1.2); }
        }
        .page-header h1 {
            color: var(--white);
            font-size: 4rem;
            font-weight: 700;
            position: relative;
            z-index: 1;
            text-shadow: 0 4px 30px rgba(0,0,0,0.3);
            margin-bottom: 15px;
        }
        .page-header h1 span {
            background: linear-gradient(135deg, #f9ca24, #f0932b, #f9ca24);
            background-size: 200% 200%;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: goldShine 3s ease-in-out infinite;
        }
        .page-header p {
            color: rgba(255,255,255,0.85);
            font-size: 1.2rem;
            position: relative;
            z-index: 1;
            max-width: 600px;
            margin: 0 auto;
            text-shadow: 0 2px 20px rgba(0,0,0,0.2);
        }

        /* ============================================================
           ABOUT CONTENT
           ============================================================ */
        .about-container {
            max-width: 1200px;
            margin: -60px auto 60px;
            padding: 0 60px;
            position: relative;
            z-index: 2;
        }
        .about-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            background: var(--white);
            border-radius: var(--radius);
            padding: 50px;
            box-shadow: var(--shadow);
        }

        /* ============================================================
           PHOTO COLLAGE - 3 Images
           ============================================================ */
        .about-image {
            border-radius: var(--radius);
            overflow: hidden;
            min-height: 450px;
            background: #1a2035;
            padding: 0;
        }
        
        .collage-container {
            width: 100%;
            height: 100%;
            min-height: 450px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding: 8px;
            background: #1a2035;
        }
        
        .collage-main {
            flex: 2;
            position: relative;
            overflow: hidden;
            border-radius: 12px;
        }
        
        .collage-main img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        
        .collage-main:hover img {
            transform: scale(1.05);
        }
        
        .collage-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 30px 20px 20px;
            background: linear-gradient(to top, rgba(0,0,0,0.7), transparent);
        }
        
        .collage-badge {
            display: inline-block;
            background: rgba(249,202,36,0.9);
            color: #1a2035;
            padding: 6px 18px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            backdrop-filter: blur(10px);
        }
        
        .collage-badge i {
            margin-right: 6px;
        }
        
        .collage-small {
            flex: 1;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            min-height: 140px;
        }
        
        .collage-small-item {
            position: relative;
            overflow: hidden;
            border-radius: 12px;
        }
        
        .collage-small-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        
        .collage-small-item:hover img {
            transform: scale(1.08);
        }
        
        .collage-small-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 15px 12px 12px;
            background: linear-gradient(to top, rgba(0,0,0,0.6), transparent);
        }
        
        .collage-small-overlay span {
            color: #fff;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background: rgba(0,0,0,0.4);
            padding: 2px 14px;
            border-radius: 12px;
            backdrop-filter: blur(4px);
        }

        .about-text h2 {
            font-size: 2.5rem;
            color: var(--text-dark);
            margin-bottom: 10px;
        }
        .about-text h2 span {
            color: var(--gold-dark);
        }
        .about-text .sub-title {
            color: var(--gold-dark);
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 5px;
            display: block;
        }
        .about-text p {
            color: var(--text-gray);
            margin-bottom: 20px;
            font-size: 0.95rem;
            line-height: 1.8;
        }

        .features-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin: 25px 0 30px;
        }
        .feature-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            background: var(--bg);
            border-radius: 10px;
            transition: var(--transition);
        }
        .feature-item:hover {
            background: rgba(249,202,36,0.1);
            transform: translateX(5px);
        }
        .feature-item i {
            color: var(--gold-dark);
            font-size: 18px;
            width: 30px;
            text-align: center;
        }
        .feature-item span {
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--text-dark);
        }

        .btn-branches {
            padding: 12px 30px;
            background: transparent;
            color: var(--text-dark);
            border: 2px solid var(--text-dark);
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.8rem;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
        }
        .btn-branches:hover {
            background: var(--text-dark);
            color: var(--white);
        }

        .vision-section {
            margin-top: 40px;
            padding: 30px 35px;
            background: linear-gradient(135deg, #fdfaf5, #f8f3ea);
            border-left: 4px solid var(--gold);
            border-radius: var(--radius);
        }
        .vision-section h3 {
            font-size: 1.3rem;
            color: var(--text-dark);
            margin-bottom: 8px;
        }
        .vision-section h3 i {
            color: var(--gold-dark);
            margin-right: 10px;
        }
        .vision-section p {
            font-style: italic;
            color: var(--text-gray);
            font-size: 1.05rem;
            line-height: 1.8;
        }

        /* ============================================================
           TESTIMONIAL FORM
           ============================================================ */
        .testimonial-section {
            margin-top: 50px;
            background: var(--white);
            border-radius: var(--radius);
            padding: 40px 50px;
            box-shadow: var(--shadow);
        }
        .testimonial-section h3 {
            font-size: 1.5rem;
            margin-bottom: 8px;
        }
        .testimonial-section h3 i {
            color: var(--gold-dark);
            margin-right: 10px;
        }
        .testimonial-section .sub-text {
            color: var(--text-gray);
            font-size: 0.9rem;
            margin-bottom: 25px;
        }
        .testimonial-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .testimonial-form .full-width {
            grid-column: 1 / -1;
        }
        .testimonial-form input,
        .testimonial-form textarea {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid #e8e8e8;
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
            transition: var(--transition);
            background: var(--bg);
        }
        .testimonial-form input:focus,
        .testimonial-form textarea:focus {
            outline: none;
            border-color: var(--gold-dark);
            background: var(--white);
            box-shadow: 0 0 0 4px rgba(249,202,36,0.1);
        }
        .testimonial-form textarea {
            resize: vertical;
            min-height: 100px;
        }
        .btn-submit {
            padding: 14px 35px;
            background: linear-gradient(135deg, var(--gold), var(--gold-dark));
            color: var(--primary);
            border: none;
            border-radius: 10px;
            font-weight: 700;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: 0 4px 20px rgba(249,202,36,0.3);
            font-family: 'Poppins', sans-serif;
            width: 100%;
        }
        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(249,202,36,0.4);
        }

        /* ============================================================
           MODAL
           ============================================================ */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            backdrop-filter: blur(8px);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .modal.active { display: flex; }
        .modal-content {
            background: var(--white);
            border-radius: var(--radius);
            max-width: 700px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            padding: 40px;
            position: relative;
            animation: modalSlideUp 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            box-shadow: 0 30px 80px rgba(0,0,0,0.3);
        }
        @keyframes modalSlideUp {
            from { opacity: 0; transform: translateY(50px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .modal-close {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 28px;
            cursor: pointer;
            color: var(--text-gray);
            transition: var(--transition);
            background: none;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg);
        }
        .modal-close:hover {
            background: var(--gold-dark);
            color: var(--white);
            transform: rotate(90deg);
        }
        .modal-title {
            text-align: center;
            font-size: 1.5rem;
            margin-bottom: 5px;
        }
        .modal-title span {
            color: var(--gold-dark);
        }
        .modal-subtitle {
            text-align: center;
            color: var(--text-gray);
            font-size: 0.9rem;
            margin-bottom: 25px;
        }
        .branch-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .branch-card {
            padding: 18px 20px;
            background: var(--bg);
            border-radius: 12px;
            transition: var(--transition);
            border: 1px solid transparent;
        }
        .branch-card:hover {
            border-color: var(--gold);
            transform: translateY(-3px);
            box-shadow: var(--shadow);
        }
        .branch-card h4 {
            font-family: 'Poppins', sans-serif;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 4px;
        }
        .branch-card h4 i {
            color: var(--gold-dark);
            margin-right: 6px;
        }
        .branch-card p {
            font-size: 0.8rem;
            color: var(--text-gray);
            margin-bottom: 2px;
            line-height: 1.5;
        }
        .branch-card .phone {
            color: var(--text-dark);
            font-weight: 500;
        }
        .branch-card .map-link {
            display: inline-block;
            margin-top: 6px;
            color: var(--gold-dark);
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            text-decoration: none;
            letter-spacing: 0.5px;
            transition: var(--transition);
        }
        .branch-card .map-link:hover {
            color: var(--gold);
            text-decoration: underline;
        }

        /* ============================================================
           RESPONSIVE - PHOTO COLLAGE
           ============================================================ */
        @media (max-width: 992px) {
            nav { padding: 14px 25px; }
            .about-container { padding: 0 25px; }
            .about-grid { grid-template-columns: 1fr; padding: 30px; }
            .page-header { padding: 150px 30px 100px; }
            .page-header h1 { font-size: 2.8rem; }
            .about-image { min-height: 380px; }
            .collage-container { min-height: 380px; }
            .collage-small { min-height: 120px; }
        }
        @media (max-width: 768px) {
            nav ul {
                display: none;
                position: absolute;
                top: 65px;
                left: 0;
                width: 100%;
                background: rgba(26,32,53,0.98);
                flex-direction: column;
                text-align: center;
                padding: 25px 0;
                gap: 0;
                backdrop-filter: blur(10px);
            }
            #menu-toggle:checked ~ ul { display: flex; }
            nav ul li { margin: 10px 0; }
            nav ul li a { font-size: 12px; }
            .hamburger { display: flex; }
            .logo { font-size: 20px; }
            .page-header { padding: 120px 20px 80px; }
            .page-header h1 { font-size: 2.2rem; }
            .about-grid { padding: 20px; }
            .about-text h2 { font-size: 1.8rem; }
            .features-grid { grid-template-columns: 1fr; }
            .testimonial-form { grid-template-columns: 1fr; }
            .testimonial-section { padding: 25px 20px; }
            .branch-grid { grid-template-columns: 1fr; }
            .modal-content { padding: 25px 20px; }
            .about-image { min-height: 350px; }
            .collage-container { min-height: 350px; }
            .collage-small { min-height: 100px; }
            .collage-badge { font-size: 10px; padding: 4px 14px; }
            .collage-small-overlay span { font-size: 10px; padding: 2px 10px; }
        }
        @media (max-width: 480px) {
            .page-header h1 { font-size: 1.8rem; }
            .about-container { padding: 0 15px; margin-top: -40px; }
            .about-grid { padding: 15px; }
            .btn-branches { width: 100%; text-align: center; }
            .about-image { min-height: 300px; }
            .collage-container { min-height: 300px; }
            .collage-small { min-height: 80px; grid-template-columns: 1fr 1fr; gap: 4px; }
            .collage-main { border-radius: 8px; }
            .collage-small-item { border-radius: 8px; }
            .collage-overlay { padding: 15px 12px 12px; }
            .collage-small-overlay { padding: 10px 8px 8px; }
        }
    </style>
</head>
<body>

    <!-- ===== NAVBAR ===== -->
    <?php include 'navbar.php'; ?>

    <!-- ===== PAGE HEADER ===== -->
    <section class="page-header">
        <div class="glow-orb orb1"></div>
        <div class="glow-orb orb2"></div>
        <div class="glow-orb orb3"></div>
        <h1>About <span>EverGlow</span></h1>
        <p>Discover the story behind Sri Lanka's most trusted bridal destination</p>
    </section>

    <!-- ===== ABOUT CONTENT ===== -->
    <div class="about-container">
        <div class="about-grid">
            <!-- Image Side - Photo Collage with 3 Images -->
            <div class="about-image">
                <div class="collage-container">
                    <!-- Main Large Image -->
                    <div class="collage-main">
                        <img src="images/Untitled-design-9.jpg" alt="EverGlow Studio" onerror="this.src='https://images.unsplash.com/photo-1519741497674-611481863552?w=800&h=600&fit=crop&crop=center'">
                        <div class="collage-overlay">
                            <span class="collage-badge"><i class="fas fa-camera"></i> EverGlow Studio</span>
                        </div>
                    </div>
                    
                    <!-- Two Small Images Below -->
                    <div class="collage-small">
                        <div class="collage-small-item">
                            <img src="images/store2_51_2216856-175658457152895.jpeg" alt="Bridal Collection" onerror="this.src='https://images.unsplash.com/photo-1583939003579-730e3918a45a?w=400&h=300&fit=crop&crop=center'">
                            <div class="collage-small-overlay">
                                <span><i class="fas fa-ring"></i> Bridal</span>
                            </div>
                        </div>
                        <div class="collage-small-item">
                            <img src="images/images.jpeg" alt="Wedding Decor" onerror="this.src='https://images.unsplash.com/photo-1537633151630-1d9d30cdd70a?w=400&h=300&fit=crop&crop=center'">
                            <div class="collage-small-overlay">
                                <span><i class="fas fa-flower"></i> Decor</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Text Side -->
            <div class="about-text">
                <span class="sub-title">✦ Our Story</span>
                <h2>Where <span>Dreams</span> Meet <span>Elegance</span></h2>
                <p><strong>Focused on excellence for our clients,</strong> we are well established with a reputation for great service, attention to detail, and a high-quality finish.</p>
                <p>With deep roots in high-end wedding couture, EverGlow works on a wide spectrum of projects. We delight in diversity, creating luxury bridal experiences tailored to your dreams.</p>

                <div class="features-grid">
                    <div class="feature-item">
                        <i class="fas fa-gem"></i>
                        <span>Premium Quality Fabrics</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-pen-fancy"></i>
                        <span>Custom Designs</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-clock"></i>
                        <span>On-Time Delivery</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-store"></i>
                        <span>5 Island-wide Branches</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-heart"></i>
                        <span>Trusted by 1000+ Brides</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-star"></i>
                        <span>5-Star Service</span>
                    </div>
                </div>

                <button class="btn-branches" onclick="openModal()">
                    <i class="fas fa-map-marker-alt"></i> Our Branches & Locations
                </button>

                <div class="vision-section">
                    <h3><i class="fas fa-eye"></i> Our Vision</h3>
                    <p>"To be Sri Lanka's most trusted bridal partner, blending tradition with modern elegance."</p>
                </div>
            </div>
        </div>

        <!-- ===== TESTIMONIAL FORM ===== -->
        <div class="testimonial-section">
            <h3><i class="fas fa-comment-dots"></i> Share Your Experience</h3>
            <p class="sub-text">We'd love to hear from you! Share your EverGlow experience with us.</p>
            <form action="submit_testimonial.php" method="POST" class="testimonial-form">
                <div class="full-width">
                    <input type="text" name="name" placeholder="Your Full Name *" required>
                </div>
                <div class="full-width">
                    <input type="email" name="email" placeholder="Your Email Address">
                </div>
                <div class="full-width">
                    <textarea name="comment" placeholder="Write your experience with EverGlow..." required></textarea>
                </div>
                <div class="full-width">
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-paper-plane"></i> Submit Review
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===== BRANCHES MODAL ===== -->
    <div class="modal" id="branchModal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeModal()">&times;</button>
            <h3 class="modal-title">Our <span>Branches</span></h3>
            <p class="modal-subtitle">Visit us at any of our 5 locations across Sri Lanka</p>
            <div class="branch-grid">
                <?php
                $branches = [
                    ["Colombo", "123, Galle Road, Colombo 03", "011-234 5678"],
                    ["Kandy", "45, Peradeniya Road, Kandy", "081-234 5678"],
                    ["Galle", "88, Main Street, Galle", "091-234 5678"],
                    ["Negombo", "12, Beach Road, Negombo", "031-234 5678"],
                    ["Badulla", "10, Lower Street, Badulla", "055-234 5678"]
                ];
                foreach($branches as $b) {
                    echo '<div class="branch-card">
                            <h4><i class="fas fa-location-dot"></i> ' . $b[0] . '</h4>
                            <p><i class="fas fa-map-pin" style="color:#999;width:16px;"></i> ' . $b[1] . '</p>
                            <p class="phone"><i class="fas fa-phone" style="color:#999;width:16px;"></i> ' . $b[2] . '</p>
                            <a href="#" class="map-link"><i class="fas fa-map"></i> View on Map</a>
                        </div>';
                }
                ?>
            </div>
        </div>
    </div>

    <!-- ===== SCRIPTS ===== -->
    <script>
        // ===== MODAL FUNCTIONS =====
        function openModal() {
            document.getElementById('branchModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeModal() {
            document.getElementById('branchModal').classList.remove('active');
            document.body.style.overflow = '';
        }

        document.getElementById('branchModal').addEventListener('click', function(e) {
            if (e.target === this) { closeModal(); }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') { closeModal(); }
        });
    </script>
</body>
</html>