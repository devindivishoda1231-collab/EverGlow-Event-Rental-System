<?php 
session_start();
include 'db_connect.php'; 
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Approved Testimonials ලබා ගැනීම ---
$testimonial_query = "SELECT * FROM testimonials WHERE status = 'approved' ORDER BY created_at DESC LIMIT 6";
$testimonial_result = mysqli_query($conn, $testimonial_query);
$total_testimonials = mysqli_num_rows($testimonial_result);

// --- Total designs count ---
$designs_count_query = "SELECT COUNT(*) as total FROM designs";
$designs_count_result = mysqli_query($conn, $designs_count_query);
$total_designs = mysqli_fetch_assoc($designs_count_result)['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EverGlow | Your Vision, Our Creative Design</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <style>
        /* ============================================================
           ROOT VARIABLES - SUPER COLORFUL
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

        html { scroll-behavior: smooth; }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg);
            color: var(--text-dark);
            min-height: 100vh;
            overflow-x: hidden;
            background-image: 
                radial-gradient(circle at 10% 20%, rgba(108, 92, 231, 0.06) 0%, transparent 50%),
                radial-gradient(circle at 90% 80%, rgba(249, 202, 36, 0.06) 0%, transparent 50%),
                radial-gradient(circle at 50% 50%, rgba(253, 121, 168, 0.04) 0%, transparent 50%),
                radial-gradient(circle at 20% 70%, rgba(0, 206, 209, 0.03) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(0, 184, 148, 0.03) 0%, transparent 50%);
            animation: bgFloat 20s ease-in-out infinite;
        }

        @keyframes bgFloat {
            0%, 100% { background-position: 0% 0%; }
            50% { background-position: 5% 5%; }
        }

        /* ============================================================
           NAVBAR - SUPER COLORFUL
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
           HERO SECTION - SUPER COLORFUL
           ============================================================ */
        .hero {
            width: 100%;
            height: 100vh;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #1a2035 0%, #2a1a4e 30%, #4a1a6e 60%, #2a3050 100%);
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: -30%;
            right: -10%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(108, 92, 231, 0.2), rgba(249, 202, 36, 0.1), transparent);
            border-radius: 50%;
            animation: floatPurple 15s ease-in-out infinite;
            filter: blur(30px);
        }

        .hero::after {
            content: '';
            position: absolute;
            bottom: -20%;
            left: -10%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(253, 121, 168, 0.15), rgba(0, 206, 209, 0.1), transparent);
            border-radius: 50%;
            animation: floatPink 18s ease-in-out infinite reverse;
            filter: blur(30px);
        }

        /* Extra colorful blobs */
        .hero .blob1 {
            position: absolute;
            top: 15%;
            left: 5%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(0, 184, 148, 0.12), transparent);
            border-radius: 50%;
            animation: floatBlob1 20s ease-in-out infinite;
            filter: blur(30px);
        }

        .hero .blob2 {
            position: absolute;
            bottom: 20%;
            right: 5%;
            width: 350px;
            height: 350px;
            background: radial-gradient(circle, rgba(0, 206, 209, 0.1), transparent);
            border-radius: 50%;
            animation: floatBlob2 22s ease-in-out infinite;
            filter: blur(30px);
        }

        @keyframes floatPurple {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(-30px, -40px) scale(1.1); }
        }

        @keyframes floatPink {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(40px, 30px) scale(1.15); }
        }

        @keyframes floatBlob1 {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(50px, -30px) scale(1.2); }
        }

        @keyframes floatBlob2 {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(-40px, 30px) scale(1.2); }
        }

        .hero-content {
            position: relative;
            z-index: 2;
            text-align: center;
            color: var(--white);
            max-width: 900px;
            padding: 0 20px;
        }

        .hero-content .badge {
            display: inline-block;
            background: rgba(108, 92, 231, 0.15);
            border: 1px solid rgba(108, 92, 231, 0.2);
            padding: 6px 20px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 500;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #a29bfe;
            margin-bottom: 20px;
            animation: fadeInDown 0.8s ease;
            backdrop-filter: blur(10px);
        }

        .hero-content h1 {
            font-size: 4.2rem;
            font-weight: 700;
            line-height: 1.1;
            margin-bottom: 15px;
            font-family: 'Playfair Display', serif;
            animation: fadeInUp 0.8s ease 0.2s both;
        }

        .hero-content h1 .highlight {
            background: linear-gradient(135deg, #f9ca24, #f0932b, #fd79a8, #6c5ce7, #f9ca24);
            background-size: 300% 300%;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: rainbowText 4s ease-in-out infinite;
        }

        @keyframes rainbowText {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .hero-content p {
            font-size: 1.1rem;
            color: rgba(255, 255, 255, 0.7);
            max-width: 600px;
            margin: 0 auto 30px;
            font-weight: 300;
            letter-spacing: 0.5px;
            animation: fadeInUp 0.8s ease 0.4s both;
        }

        .hero-buttons {
            display: flex;
            gap: 16px;
            justify-content: center;
            flex-wrap: wrap;
            animation: fadeInUp 0.8s ease 0.6s both;
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, #6c5ce7, #fd79a8);
            color: var(--white);
            padding: 14px 36px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-decoration: none;
            transition: var(--transition);
            box-shadow: 0 8px 35px rgba(108, 92, 231, 0.3);
            position: relative;
            overflow: hidden;
        }

        .btn-primary::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.15), transparent);
            animation: shimmerBtn 3s infinite;
            transform: rotate(45deg);
        }

        .btn-primary:hover {
            transform: translateY(-4px) scale(1.02);
            box-shadow: 0 12px 45px rgba(108, 92, 231, 0.4);
        }

        .btn-secondary {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: transparent;
            color: var(--white);
            padding: 14px 36px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-decoration: none;
            border: 2px solid rgba(255, 255, 255, 0.15);
            transition: var(--transition);
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: #a29bfe;
            transform: translateY(-4px);
            box-shadow: 0 0 30px rgba(108, 92, 231, 0.1);
        }

        .hero-stats {
            display: flex;
            justify-content: center;
            gap: 50px;
            margin-top: 50px;
            animation: fadeInUp 0.8s ease 0.8s both;
        }

        .hero-stats .stat-item {
            text-align: center;
            padding: 10px 20px;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
        }

        .hero-stats .stat-item .number {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            font-weight: 700;
            color: #f9ca24;
        }

        .hero-stats .stat-item .label {
            font-size: 11px;
            color: rgba(255, 255, 255, 0.4);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 300;
        }

        .scroll-indicator {
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 2;
            animation: bounce 2.5s infinite;
            opacity: 0.5;
        }

        .scroll-indicator svg {
            width: 24px;
            height: 24px;
            stroke: rgba(255, 255, 255, 0.3);
            stroke-width: 2;
            fill: none;
        }

        @keyframes bounce {
            0%, 100% { transform: translateX(-50%) translateY(0); }
            50% { transform: translateX(-50%) translateY(10px); }
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ============================================================
           SECTION HEADER - COLORFUL
           ============================================================ */
        .section-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .section-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.4rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 12px;
            position: relative;
            display: inline-block;
        }

        .section-header h2::after {
            content: '';
            position: absolute;
            bottom: -12px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: linear-gradient(90deg, #6c5ce7, #f9ca24, #fd79a8);
            border-radius: 2px;
            background-size: 200% 100%;
            animation: rainbowLine 3s ease-in-out infinite;
        }

        @keyframes rainbowLine {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .section-header p {
            color: var(--text-gray);
            font-size: 1rem;
            max-width: 550px;
            margin: 25px auto 0;
        }

        .section-header h2 span { 
            background: linear-gradient(135deg, #6c5ce7, #f9ca24);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* ============================================================
           ABOUT SECTION
           ============================================================ */
        .about {
            padding: 80px 60px;
            background: var(--white);
            position: relative;
            overflow: hidden;
        }

        .about::before {
            content: '';
            position: absolute;
            top: -30%;
            right: -10%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(108, 92, 231, 0.04), transparent);
            border-radius: 50%;
        }

        .about::after {
            content: '';
            position: absolute;
            bottom: -20%;
            left: -10%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(249, 202, 36, 0.04), transparent);
            border-radius: 50%;
        }

        .about-content {
            max-width: 900px;
            margin: 0 auto;
            text-align: center;
            position: relative;
            z-index: 1;
        }

        .about-content p {
            font-size: 1.05rem;
            line-height: 1.8;
            color: var(--text-gray);
            margin-top: 25px;
            font-weight: 300;
        }

        .about-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            margin-top: 50px;
            padding-top: 40px;
            border-top: 1px solid rgba(108, 92, 231, 0.06);
        }

        .about-stats .stat-item {
            text-align: center;
            padding: 15px;
            border-radius: 12px;
            background: linear-gradient(135deg, rgba(108, 92, 231, 0.03), rgba(249, 202, 36, 0.03));
            transition: var(--transition);
        }

        .about-stats .stat-item:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow);
        }

        .about-stats .stat-item .number {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #6c5ce7, #f9ca24);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .about-stats .stat-item .label {
            font-size: 12px;
            color: var(--text-gray);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* ============================================================
           SERVICES SECTION - COLORFUL
           ============================================================ */
        .services {
            padding: 80px 60px;
            background: var(--bg);
        }

        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .service-card {
            background: var(--white);
            padding: 35px 30px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            transition: var(--transition);
            text-align: center;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(108, 92, 231, 0.04);
        }

        .service-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
        }

        .service-card:nth-child(1)::before { background: linear-gradient(90deg, #6c5ce7, #a29bfe); }
        .service-card:nth-child(2)::before { background: linear-gradient(90deg, #f9ca24, #fdcb6e); }
        .service-card:nth-child(3)::before { background: linear-gradient(90deg, #fd79a8, #ffb8d0); }
        .service-card:nth-child(4)::before { background: linear-gradient(90deg, #00b894, #55efc4); }
        .service-card:nth-child(5)::before { background: linear-gradient(90deg, #0984e3, #74b9ff); }
        .service-card:nth-child(6)::before { background: linear-gradient(90deg, #e17055, #fab1a0); }

        .service-card:hover {
            transform: translateY(-10px) scale(1.01);
            box-shadow: var(--shadow-lg);
        }

        .service-card .service-icon {
            font-size: 3rem;
            margin-bottom: 12px;
            display: block;
        }

        .service-card h3 {
            color: var(--text-dark);
            margin-bottom: 12px;
            font-size: 1.3rem;
            font-weight: 700;
        }

        .service-card p {
            color: var(--text-gray);
            font-size: 0.9rem;
            line-height: 1.7;
            font-weight: 300;
        }

        /* ============================================================
           TESTIMONIALS SECTION - COLORFUL
           ============================================================ */
        .testimonials {
            padding: 80px 60px;
            background: var(--white);
            position: relative;
        }

        .testimonials::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 30%, rgba(108, 92, 231, 0.03), transparent 50%),
                radial-gradient(circle at 80% 70%, rgba(249, 202, 36, 0.03), transparent 50%);
            pointer-events: none;
        }

        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            max-width: 1100px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        .testimonial-card {
            background: var(--bg);
            padding: 30px 30px 25px;
            border-radius: var(--radius);
            transition: var(--transition);
            position: relative;
            border: 1px solid rgba(108, 92, 231, 0.04);
        }

        .testimonial-card::before {
            content: '"';
            font-family: 'Playfair Display', serif;
            font-size: 3.5rem;
            background: linear-gradient(135deg, #6c5ce7, #f9ca24);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            opacity: 0.15;
            position: absolute;
            top: 5px;
            right: 20px;
        }

        .testimonial-card:nth-child(1) { border-left: 4px solid #6c5ce7; }
        .testimonial-card:nth-child(2) { border-left: 4px solid #f9ca24; }
        .testimonial-card:nth-child(3) { border-left: 4px solid #fd79a8; }
        .testimonial-card:nth-child(4) { border-left: 4px solid #00b894; }

        .testimonial-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow);
        }

        .testimonial-card .testimonial-stars {
            color: #f5a623;
            font-size: 13px;
            letter-spacing: 2px;
            margin-bottom: 10px;
        }

        .testimonial-card .testimonial-text {
            font-style: italic;
            color: var(--text-gray);
            margin-bottom: 12px;
            font-size: 0.9rem;
            line-height: 1.8;
            position: relative;
            z-index: 1;
        }

        .testimonial-card .testimonial-author {
            color: var(--text-dark);
            font-weight: 600;
            font-family: 'Playfair Display', serif;
            font-size: 1rem;
        }

        .testimonial-card .testimonial-date {
            font-size: 11px;
            color: var(--text-gray);
            margin-top: 3px;
        }

        .no-testimonials {
            text-align: center;
            padding: 30px;
            color: var(--text-gray);
            grid-column: 1 / -1;
        }

        .no-testimonials i {
            font-size: 40px;
            background: linear-gradient(135deg, #6c5ce7, #f9ca24);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
            display: block;
        }

        /* ============================================================
           FOOTER
           ============================================================ */
        footer {
            background: linear-gradient(135deg, #1a2035, #2a1a4e);
            color: var(--white);
            padding: 60px 60px 25px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 35px;
            position: relative;
            overflow: hidden;
        }

        footer::before {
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

        footer::after {
            content: '';
            position: absolute;
            bottom: -50px;
            right: -50px;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(108, 92, 231, 0.05), transparent);
            border-radius: 50%;
        }

        footer h3 {
            color: #f9ca24;
            margin-bottom: 16px;
            font-size: 1.2rem;
            position: relative;
            padding-bottom: 10px;
        }

        footer h3::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 35px;
            height: 2px;
            background: linear-gradient(90deg, #f9ca24, #f0932b);
            border-radius: 2px;
        }

        footer p, footer ul li a {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            line-height: 1.8;
            transition: var(--transition);
            font-size: 0.85rem;
        }

        footer ul { list-style: none; }
        footer ul li { margin-bottom: 8px; }
        footer ul li a:hover {
            color: #f9ca24;
            transform: translateX(5px);
        }

        .footer-social {
            display: flex;
            gap: 10px;
            margin-top: 12px;
        }

        .footer-social a {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.06);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            text-decoration: none;
            transition: var(--transition);
        }

        .footer-social a:hover {
            background: linear-gradient(135deg, #6c5ce7, #fd79a8);
            transform: translateY(-3px) rotate(-5deg);
        }

        .footer-bottom {
            grid-column: 1 / -1;
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            color: rgba(255, 255, 255, 0.4);
            font-size: 0.8rem;
        }

        /* ============================================================
           RESPONSIVE
           ============================================================ */
        @media (max-width: 992px) {
            .hero-content h1 { font-size: 3rem; }
            .hero-stats { gap: 30px; }
            .about-stats { grid-template-columns: repeat(3, 1fr); }
        }

        @media (max-width: 768px) {
            nav {
                padding: 14px 25px;
                flex-wrap: wrap;
                gap: 10px;
            }

            .logo { font-size: 22px; }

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

            #menu-toggle:checked ~ ul { display: flex; }

            nav ul li { margin: 10px 0; }
            nav ul li a { font-size: 12px; }

            .hamburger { display: flex; }

            .hero { height: 80vh; }
            .hero-content h1 { font-size: 2.5rem; }
            .hero-content p { font-size: 0.95rem; }

            .hero-stats {
                flex-wrap: wrap;
                gap: 20px;
            }

            .hero-stats .stat-item .number { font-size: 1.5rem; }

            .about, .services, .testimonials, footer {
                padding: 50px 25px;
            }

            .section-header h2 { font-size: 2rem; }

            .services-grid, .testimonials-grid {
                gap: 20px;
            }

            .service-card, .testimonial-card {
                padding: 25px;
            }

            .about-stats {
                grid-template-columns: repeat(3, 1fr);
                gap: 15px;
            }

            .about-stats .stat-item .number { font-size: 1.8rem; }

            .btn-admin {
                padding: 6px 16px;
                font-size: 10px;
            }
        }

        @media (max-width: 480px) {
            nav {
                padding: 12px 15px;
            }

            .logo { font-size: 18px; }

            .hero { height: 70vh; }
            .hero-content h1 { font-size: 1.8rem; }

            .hero-buttons .btn-primary,
            .hero-buttons .btn-secondary {
                padding: 10px 24px;
                font-size: 11px;
            }

            .about, .services, .testimonials, footer {
                padding: 35px 15px;
            }

            .section-header h2 { font-size: 1.6rem; }

            .services-grid, .testimonials-grid {
                grid-template-columns: 1fr;
            }

            .about-stats {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            footer {
                grid-template-columns: 1fr;
                gap: 25px;
            }

            nav ul { gap: 10px; }
            nav ul li a { font-size: 11px; }
        }
    </style>
</head>
<body>

    <!-- ===== NAVBAR ===== -->
    <?php include 'navbar.php'; ?>

    <!-- ===== HERO SECTION ===== -->
    <section class="hero" id="home">
        <div class="blob1"></div>
        <div class="blob2"></div>
        <div class="hero-content">
            <span class="badge">Premium Wedding Studio</span>
            <h1>Making Your Day <span class="highlight">Timeless.</span></h1>
            <p>From bridal wear to event decor, we are here to assist you in creating your dream wedding.</p>
            <div class="hero-buttons">
                <a href="gallery.php" class="btn-primary">
                    <i class="fas fa-arrow-right"></i> Explore Gallery
                </a>
                <a href="#services" class="btn-secondary">
                    <i class="fas fa-heart"></i> Our Services
                </a>
            </div>
            <div class="hero-stats">
                <div class="stat-item">
                    <div class="number">500+</div>
                    <div class="label">Happy Couples</div>
                </div>
                <div class="stat-item">
                    <div class="number"><?php echo $total_designs; ?>+</div>
                    <div class="label">Designs</div>
                </div>
                <div class="stat-item">
                    <div class="number">10+</div>
                    <div class="label">Years Experience</div>
                </div>
            </div>
        </div>
        <div class="scroll-indicator">
            <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 5v14M5 12l7 7 7-7" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
    </section>

    <!-- ===== ABOUT SECTION ===== -->
    <section class="about" id="about">
        <div class="about-content">
            <div class="section-header">
                <h2>Welcome to <span>EverGlow</span></h2>
                <p>Where your dream wedding comes to life</p>
            </div>
            <p>We pride ourselves on providing the most elegant, bespoke wedding solutions. From traditional heritage to modern luxury, we ensure your special day is nothing short of magical. With years of experience and a passion for perfection, our team transforms your dreams into reality with meticulous attention to every detail.</p>
            
            <div class="about-stats">
                <div class="stat-item">
                    <div class="number">500+</div>
                    <div class="label">Happy Couples</div>
                </div>
                <div class="stat-item">
                    <div class="number">10+</div>
                    <div class="label">Years Experience</div>
                </div>
                <div class="stat-item">
                    <div class="number">50+</div>
                    <div class="label">Awards Won</div>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== SERVICES SECTION ===== -->
    <section class="services" id="services">
        <div class="section-header">
            <h2>Our Premium <span>Services</span></h2>
            <p>Discover our carefully curated collection of wedding essentials</p>
        </div>
        
        <div class="services-grid">
            <div class="service-card">
                <span class="service-icon"></span>
                <h3>Bridal Collection</h3>
                <p>Exquisite traditional and modern bridal wear, tailored to perfection for your unique silhouette.</p>
            </div>

            <div class="service-card">
                <span class="service-icon"></span>
                <h3>Groom's Elegance</h3>
                <p>Sophisticated suits and traditional attire that define class, style, and masculine grace.</p>
            </div>

            <div class="service-card">
                <span class="service-icon"></span>
                <h3>Event Decor</h3>
                <p>Stunning floral arrangements and breathtaking stage setups designed to make your venue pop.</p>
            </div>

            <div class="service-card">
                <span class="service-icon"></span>
                <h3>Jewelry & Accessories</h3>
                <p>Handpicked selection of premium jewelry and accessories to complement your bridal look.</p>
            </div>

            <div class="service-card">
                <span class="service-icon"></span>
                <h3>Styling Consultation</h3>
                <p>Expert guidance from our team of styling professionals to ensure you look your absolute best.</p>
            </div>

            <div class="service-card">
                <span class="service-icon"></span>
                <h3>Custom Design</h3>
                <p>Bespoke wedding solutions tailored to your unique vision. We bring your dream wedding to life.</p>
            </div>
        </div>
    </section>

    <!-- ===== TESTIMONIALS SECTION ===== -->
    <section class="testimonials" id="testimonials">
        <div class="section-header">
            <h2>What Our <span>Clients Say</span></h2>
            <p>Read heartfelt stories from couples who entrusted us with their special day</p>
        </div>
        
        <div class="testimonials-grid">
            <?php if ($total_testimonials > 0): ?>
                <?php while($row = mysqli_fetch_assoc($testimonial_result)): ?>
                <div class="testimonial-card">
                    <div class="testimonial-stars">
                        <?php 
                        $rating = $row['rating'] ?? 5;
                        for($i = 1; $i <= 5; $i++) {
                            echo $i <= $rating ? '★' : '☆';
                        }
                        ?>
                    </div>
                    <p class="testimonial-text">"<?php echo htmlspecialchars($row['comment']); ?>"</p>
                    <div class="testimonial-author">— <?php echo htmlspecialchars($row['name']); ?></div>
                    <div class="testimonial-date"><?php echo date('F d, Y', strtotime($row['created_at'])); ?></div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-testimonials">
                    <i class="fas fa-star"></i>
                    <p>No testimonials yet. Be the first to share your experience!</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- ===== FOOTER ===== -->
    <footer id="contact">
        <div>
            <h3>EverGlow Studio</h3>
            <p>We transform your special day into a timeless memory with elegance and style.</p>
            <div class="footer-social">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-youtube"></i></a>
            </div>
        </div>
        <div>
            <h3>Quick Links</h3>
            <ul>
                
                <li><a href="gallery.php?cat=Bridal">❯ Bridal Collection</a></li>
                <li><a href="gallery.php?cat=Groom">❯ Groom Collection</a></li>
                <li><a href="gallery.php?cat=Jewelry">❯ Jewelry</a></li>
                <li><a href="gallery.php">❯ Gallery</a></li>
                <li><a href="about.php">❯ About Us</a></li>
                
            </ul>
        </div>
        <div>
            <h3>Get In Touch</h3>
            <p>📍 Main Street, Colombo, Sri Lanka</p>
            <p>📞 +94 11 234 5678</p>
            <p>📧 info@everglow.com</p>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> EverGlow Wedding Studio. All Rights Reserved.</p>
        </div>
    </footer>

    <script>
       
        window.addEventListener('scroll', function() {
            const nav = document.getElementById('mainNav');
            if (window.scrollY > 50) {
                nav.classList.add('scrolled');
            } else {
                nav.classList.remove('scrolled');
            }
        });

        
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
                document.getElementById('menu-toggle').checked = false;
            });
        });

        const sections = document.querySelectorAll('section, .hero');
        const navLinks = document.querySelectorAll('nav ul li a:not(.btn-admin)');

        window.addEventListener('scroll', () => {
            let current = '';
            
            sections.forEach(section => {
                const sectionTop = section.offsetTop;
                const sectionHeight = section.clientHeight;
                if (window.pageYOffset >= sectionTop - 150) {
                    current = section.getAttribute('id');
                }
            });

            navLinks.forEach(link => {
                link.classList.remove('active');
                if (link.getAttribute('href') === `#${current}`) {
                    link.classList.add('active');
                }
            });
        });

        
        const revealElements = document.querySelectorAll('.service-card, .testimonial-card');
        
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry, index) => {
                if (entry.isIntersecting) {
                    setTimeout(() => {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }, index * 100);
                }
            });
        }, observerOptions);

        revealElements.forEach((element) => {
            element.style.opacity = '0';
            element.style.transform = 'translateY(20px)';
            element.style.transition = 'all 0.6s ease-out';
            observer.observe(element);
        });
    </script>
</body>
</html>