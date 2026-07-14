<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmed | EverGlow Wedding Studio</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            /* ===== SYSTEM COLORS - Purple/Gold Theme ===== */
            --primary-dark: #1a2035;
            --primary-light: #2a3050;
            --accent: #6c5ce7;
            --accent-light: #a29bfe;
            --accent-dark: #5a4bd1;
            --gold: #f9ca24;
            --gold-dark: #f0932b;
            --gold-light: #f9e79f;
            --pink: #fd79a8;
            --green: #00b894;
            --bg-light: #f5f6fa;
            --text-dark: #2c3e50;
            --text-light: #7f8c8d;
            --text-muted: #bdc3c7;
            --white: #ffffff;
            --success-color: #00b894;
            --shadow-soft: 0 8px 24px rgba(0, 0, 0, 0.08);
            --shadow-medium: 0 12px 32px rgba(0, 0, 0, 0.12);
            --shadow-hover: 0 16px 48px rgba(0, 0, 0, 0.15);
            --transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        html { scroll-behavior: smooth; }

        body {
            font-family: 'Poppins', sans-serif;
            color: var(--text-dark);
            background: var(--bg-light);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 40px 20px;
            position: relative;
            overflow-x: hidden;
            background-image: 
                radial-gradient(circle at 10% 20%, rgba(108, 92, 231, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 90% 80%, rgba(249, 202, 36, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 50% 50%, rgba(253, 121, 168, 0.03) 0%, transparent 50%);
        }

        /* Modern Background Blobs - Colorful */
        body::before {
            content: '';
            position: fixed;
            top: -30%;
            right: -10%;
            width: 700px;
            height: 700px;
            background: radial-gradient(circle, rgba(108, 92, 231, 0.08), transparent);
            border-radius: 50%;
            z-index: 0;
            pointer-events: none;
            filter: blur(50px);
            animation: floatPurple 15s ease-in-out infinite;
        }

        body::after {
            content: '';
            position: fixed;
            bottom: -20%;
            left: -5%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(249, 202, 36, 0.06), transparent);
            border-radius: 50%;
            z-index: 0;
            pointer-events: none;
            filter: blur(50px);
            animation: floatGold 18s ease-in-out infinite reverse;
        }

        @keyframes floatPurple {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(-20px, -30px) scale(1.1); }
        }

        @keyframes floatGold {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(30px, 20px) scale(1.15); }
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Playfair Display', serif;
            font-weight: 600;
            letter-spacing: -0.5px;
        }

        h1 { font-size: 2.4rem; margin-bottom: 8px; }
        h2 { font-size: 1.6rem; }
        h3 { font-size: 1.1rem; margin-bottom: 12px; }

        /* ============================================================
           SUCCESS BOX - ENHANCED
           ============================================================ */
        .success-box {
            background: var(--white);
            border-radius: 24px;
            padding: 45px 32px;
            max-width: 620px;
            width: 100%;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.12);
            border-top: 6px solid var(--accent);
            animation: slideUp 0.7s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
            z-index: 1;
            border: 1px solid rgba(108, 92, 231, 0.06);
        }

        .success-box::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #6c5ce7, #a29bfe, #f9ca24, #f0932b, #fd79a8);
            background-size: 200% 100%;
            animation: rainbowShimmer 4s ease-in-out infinite;
        }

        @keyframes rainbowShimmer {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        @keyframes slideUp {
            from { 
                opacity: 0; 
                transform: translateY(40px) scale(0.98);
            }
            to { 
                opacity: 1; 
                transform: translateY(0) scale(1);
            }
        }

        /* ============================================================
           SUCCESS ICON - ENHANCED
           ============================================================ */
        .success-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--accent), var(--accent-light));
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 auto 20px;
            font-size: 40px;
            animation: scaleIn 0.6s cubic-bezier(0.34, 1.56, 0.64, 1) 0.2s backwards;
            box-shadow: 0 15px 40px rgba(108, 92, 231, 0.3);
            position: relative;
            color: var(--white);
            font-weight: 700;
        }

        .success-icon::after {
            content: '';
            position: absolute;
            top: -8px;
            left: -8px;
            right: -8px;
            bottom: -8px;
            border-radius: 50%;
            border: 2px solid rgba(108, 92, 231, 0.15);
            animation: pulseRing 2s ease-in-out infinite;
        }

        @keyframes scaleIn {
            from { opacity: 0; transform: scale(0) rotateZ(-180deg); }
            to { opacity: 1; transform: scale(1) rotateZ(0deg); }
        }

        @keyframes pulseRing {
            0%, 100% { transform: scale(1); opacity: 0.6; }
            50% { transform: scale(1.1); opacity: 0.2; }
        }

        /* ============================================================
           INTRO TEXT
           ============================================================ */
        .intro-text {
            text-align: center;
            margin-bottom: 22px;
            animation: fadeInDown 0.6s ease-out 0.35s backwards;
        }

        .intro-text h1 {
            color: var(--text-dark);
            background: linear-gradient(135deg, #1a2035, #6c5ce7);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .intro-text p {
            color: var(--text-light);
            font-size: 0.95rem;
            margin: 5px 0;
            font-weight: 400;
        }

        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-15px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ============================================================
           CONFIRMATION BOX
           ============================================================ */
        .confirmation, .booking-date-box {
            background: linear-gradient(135deg, rgba(0, 184, 148, 0.06), rgba(0, 184, 148, 0.02));
            border-left: 4px solid var(--success-color);
            padding: 13px 15px;
            border-radius: 10px;
            margin-bottom: 12px;
            font-size: 0.85rem;
            animation: fadeIn 0.6s ease-out 0.45s backwards;
            backdrop-filter: blur(5px);
        }

        .confirmation p, .booking-date-box p {
            color: var(--text-light);
            margin: 0;
        }

        .confirmation strong, .booking-date-box strong {
            color: var(--success-color);
            font-weight: 600;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* ============================================================
           DIVIDER
           ============================================================ */
        .divider {
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--accent), var(--gold), transparent);
            margin: 25px 0;
            animation: expandWidth 0.6s ease-out 0.55s backwards;
        }

        @keyframes expandWidth {
            from { width: 0; margin-left: 50%; margin-right: 50%; }
            to { width: 100%; margin-left: 0; margin-right: 0; }
        }

        /* ============================================================
           SECTION STYLING
           ============================================================ */
        .thank-you-section {
            margin-bottom: 30px;
            padding-bottom: 28px;
            border-bottom: 2px solid rgba(108, 92, 231, 0.08);
        }

        .visit-section {
            animation: fadeIn 0.6s ease-out 0.65s backwards;
            padding-top: 8px;
        }

        .visit-section h3 {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 15px;
            color: var(--text-dark);
            font-size: 1.05rem;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--accent);
        }

        .visit-section h3 i {
            color: var(--accent);
        }

        /* ============================================================
           INFO GRID
           ============================================================ */
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 12px;
        }

        .info-item {
            background: linear-gradient(135deg, rgba(108, 92, 231, 0.04), rgba(249, 202, 36, 0.02));
            padding: 14px;
            border-radius: 12px;
            border: 1.5px solid rgba(108, 92, 231, 0.1);
            transition: var(--transition);
            animation: fadeIn 0.6s ease-out 0.75s backwards;
        }

        .info-item:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(108, 92, 231, 0.15);
            border-color: var(--accent);
            background: linear-gradient(135deg, rgba(108, 92, 231, 0.08), rgba(249, 202, 36, 0.04));
        }

        .info-label {
            font-size: 10px;
            text-transform: uppercase;
            color: var(--text-muted);
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .info-value {
            font-size: 0.9rem;
            color: var(--text-dark);
            font-weight: 500;
            word-break: break-word;
        }

        .info-value a {
            color: var(--accent);
            text-decoration: none;
            transition: var(--transition);
            font-weight: 600;
        }

        .info-value a:hover {
            color: var(--accent-dark);
            text-decoration: underline;
        }

        .info-item.full {
            grid-column: 1 / -1;
        }

        /* ============================================================
           ADDRESS BOX
           ============================================================ */
        .address-box {
            background: linear-gradient(135deg, rgba(108, 92, 231, 0.04), rgba(249, 202, 36, 0.02));
            padding: 14px;
            border-radius: 12px;
            border: 1.5px solid rgba(108, 92, 231, 0.1);
            margin-bottom: 12px;
            animation: fadeIn 0.6s ease-out 0.8s backwards;
        }

        .address-box p {
            font-size: 0.9rem;
            color: var(--text-light);
            line-height: 1.5;
            margin: 0;
        }

        /* ============================================================
           BUSINESS HOURS
           ============================================================ */
        .hours-box {
            background: linear-gradient(135deg, rgba(108, 92, 231, 0.04), rgba(249, 202, 36, 0.02));
            padding: 14px;
            border-radius: 12px;
            border: 1.5px solid rgba(108, 92, 231, 0.1);
            margin-bottom: 18px;
            animation: fadeIn 0.6s ease-out 0.85s backwards;
        }

        .hours-box .info-label {
            margin-bottom: 9px;
        }

        .hours-item {
            display: flex;
            justify-content: space-between;
            padding: 7px 0;
            font-size: 0.85rem;
            color: var(--text-light);
            border-bottom: 1px solid rgba(108, 92, 231, 0.06);
        }

        .hours-item:last-child {
            border-bottom: none;
        }

        .hours-day {
            font-weight: 500;
            color: var(--text-dark);
        }

        .hours-time {
            color: var(--accent);
            font-weight: 600;
        }

        /* ============================================================
           SOCIAL SECTION
           ============================================================ */
        .social-section {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid rgba(108, 92, 231, 0.08);
            animation: fadeIn 0.6s ease-out 0.9s backwards;
        }

        .social-label {
            text-align: center;
            color: var(--text-muted);
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 12px;
            font-weight: 600;
        }

        .social-links {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }

        .social-btn {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            border: 2px solid var(--accent);
            background: var(--white);
            color: var(--accent);
            font-size: 20px;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            justify-content: center;
            align-items: center;
            text-decoration: none;
            font-weight: 600;
        }

        .social-btn:hover {
            background: linear-gradient(135deg, var(--accent), var(--accent-light));
            color: var(--white);
            transform: translateY(-6px) scale(1.1);
            box-shadow: 0 12px 30px rgba(108, 92, 231, 0.3);
            border-color: transparent;
        }

        /* ============================================================
           MY BOOKINGS SECTION
           ============================================================ */
        .my-bookings-section {
            margin-top: 20px;
            padding: 20px;
            background: linear-gradient(135deg, rgba(108, 92, 231, 0.05), rgba(249, 202, 36, 0.03));
            border-radius: 16px;
            border: 2px solid rgba(108, 92, 231, 0.1);
            animation: fadeIn 0.6s ease-out 0.85s backwards;
            transition: var(--transition);
        }

        .my-bookings-section:hover {
            border-color: var(--accent);
            box-shadow: 0 8px 30px rgba(108, 92, 231, 0.1);
            transform: translateY(-2px);
        }

        .my-bookings-section .info-label {
            text-align: center;
            font-size: 11px;
            letter-spacing: 1px;
            margin-bottom: 12px;
        }

        .my-bookings-section h3 {
            text-align: center;
            color: var(--text-dark);
            font-size: 1rem;
            margin-bottom: 12px;
        }

        .my-bookings-section p {
            text-align: center;
            color: var(--text-light);
            font-size: 0.85rem;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .my-bookings-section .btn-bookings {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 14px 30px;
            background: linear-gradient(135deg, var(--accent), var(--accent-light));
            color: var(--white);
            border: none;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: var(--transition);
            width: 100%;
            font-family: 'Poppins', sans-serif;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 16px rgba(108, 92, 231, 0.25);
        }

        .my-bookings-section .btn-bookings:hover {
            background: linear-gradient(135deg, var(--accent-dark), var(--accent));
            color: var(--white);
            transform: translateY(-4px);
            box-shadow: 0 8px 35px rgba(108, 92, 231, 0.35);
        }

        .my-bookings-section .btn-bookings i {
            font-size: 18px;
            transition: var(--transition);
        }

        .my-bookings-section .btn-bookings:hover i {
            transform: translateX(5px);
        }

        /* Booking Status Badge */
        .status-badge {
            display: inline-block;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 8px;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-confirmed {
            background: #d4edda;
            color: #155724;
        }

        /* ============================================================
           ACTION BUTTONS
           ============================================================ */
        .action-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 22px;
            animation: fadeIn 0.6s ease-out 1s backwards;
        }

        .btn {
            padding: 12px 18px;
            border-radius: 12px;
            font-size: 12px;
            text-transform: uppercase;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            font-weight: 600;
            letter-spacing: 0.5px;
            cursor: pointer;
            border: none;
            transition: var(--transition);
            font-family: 'Poppins', sans-serif;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent), var(--accent-light));
            color: var(--white);
            box-shadow: 0 8px 20px rgba(108, 92, 231, 0.25);
        }

        .btn-primary:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 35px rgba(108, 92, 231, 0.35);
        }

        .btn-secondary {
            background: var(--bg-light);
            color: var(--text-dark);
            border: 2px solid rgba(108, 92, 231, 0.1);
        }

        .btn-secondary:hover {
            background: rgba(108, 92, 231, 0.04);
            border-color: var(--accent);
            transform: translateY(-4px);
        }

        /* ============================================================
           RESPONSIVE
           ============================================================ */
        @media (max-width: 600px) {
            .success-box {
                padding: 35px 22px;
                margin: 15px;
            }

            h1 { font-size: 2rem; }
            h3 { font-size: 0.95rem; }

            .info-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .action-buttons {
                grid-template-columns: 1fr;
            }

            .social-btn {
                width: 46px;
                height: 46px;
                font-size: 18px;
            }

            .my-bookings-section {
                padding: 16px;
            }

            .my-bookings-section .btn-bookings {
                padding: 12px 20px;
                font-size: 13px;
            }
        }

        @media (max-width: 480px) {
            body { padding: 25px 12px; }

            .success-box {
                padding: 25px 18px;
                margin: 0;
            }

            h1 { font-size: 1.6rem; margin-bottom: 6px; }

            .intro-text p { font-size: 0.9rem; }

            .success-icon {
                width: 70px;
                height: 70px;
                font-size: 34px;
                margin-bottom: 18px;
            }

            .action-buttons { gap: 8px; }
            .btn { padding: 11px 14px; font-size: 11px; }

            .my-bookings-section .btn-bookings {
                font-size: 12px;
                padding: 11px 16px;
            }
        }
    </style>
</head>
<body>
    <div class="success-box">
        <!-- Success Icon -->
        <div class="success-icon">✓</div>

        <!-- Main Message -->
        <div class="thank-you-section">
            <div class="intro-text">
                <h1>Thank You!</h1>
                <p>Your booking has been received successfully.</p>
            </div>

            <!-- Confirmation Message -->
            <div class="confirmation">
                <p><strong>✓ Confirmation sent!</strong> We'll contact you shortly to confirm your booking details.</p>
            </div>

            <!-- Booking Date -->
            <div class="booking-date-box">
                <p><strong>📅 Booked Date:</strong> <?php echo date('jS F Y'); ?></p>
            </div>
        </div>

        <!-- ============================================================
             MY BOOKINGS SECTION - NEW
             ============================================================ -->
        <div class="my-bookings-section">
            <span class="info-label">📋 Your Bookings</span>
            <h3>Track Your Booking Status</h3>
            <p>
                View all your bookings, check status, and manage your appointments 
                in one place. Stay updated with your wedding planning journey!
            </p>
            <div style="text-align: center; margin-bottom: 8px;">
                <span class="status-badge status-pending">⏳ Pending Confirmation</span>
            </div>
            <a href="my_bookings.php" class="btn-bookings">
                <span>📋 View My Bookings</span>
                <span style="font-size: 18px;">→</span>
            </a>
            <div style="text-align: center; margin-top: 10px;">
                <small style="color: var(--text-muted); font-size: 11px;">
                    Check your booking status and details anytime
                </small>
            </div>
        </div>

        <!-- Visit Our Shop Section -->
        <div class="visit-section">
            <h3>Visit Our Shop 🏪</h3>
            
            <!-- Contact Info -->
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">📞 Phone</span>
                    <div class="info-value">
                        <a href="tel:+94701234567">+94 70 123 4567</a>
                    </div>
                </div>
                <div class="info-item">
                    <span class="info-label">✉️ Email</span>
                    <div class="info-value">
                        <a href="mailto:info@everglow.lk">info@everglow.lk</a>
                    </div>
                </div>
            </div>

            <!-- Address -->
            <div class="address-box">
                <span class="info-label">📍 Our Location</span>
                <p>
                    EverGlow Wedding Studio<br>
                    123 Colombo Road, Colombo 6<br>
                    Western Province, Sri Lanka
                </p>
            </div>

            <!-- Business Hours -->
            <div class="hours-box">
                <span class="info-label">⏰ Business Hours</span>
                <div class="hours-item">
                    <span class="hours-day">Monday - Friday</span>
                    <span class="hours-time">10:00 AM - 7:00 PM</span>
                </div>
                <div class="hours-item">
                    <span class="hours-day">Saturday</span>
                    <span class="hours-time">10:00 AM - 6:00 PM</span>
                </div>
                <div class="hours-item">
                    <span class="hours-day">Sunday</span>
                    <span class="hours-time">12:00 PM - 5:00 PM</span>
                </div>
            </div>

            <!-- Social Section -->
            <div class="social-section">
                <p class="social-label">Follow Us For Updates</p>
                <div class="social-links">
                    <a href="https://www.facebook.com/everglow.wedding" target="_blank" class="social-btn" title="Facebook">f</a>
                    <a href="https://www.instagram.com/everglow.wedding" target="_blank" class="social-btn" title="Instagram">📷</a>
                    <a href="https://wa.me/94701234567" target="_blank" class="social-btn" title="WhatsApp">💬</a>
                    <a href="tel:+94701234567" class="social-btn" title="Call">📞</a>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <a href="gallery.php" class="btn btn-primary">Continue Shopping</a>
            <a href="index.php" class="btn btn-secondary">Back to Home</a>
        </div>
    </div>
</body>
</html> 