<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | EverGlow.lk</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f6fa 0%, #e8ecf1 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Colorful animated background elements */
        body::before {
            content: '';
            position: fixed;
            top: -30%;
            right: -10%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(108, 92, 231, 0.12) 0%, rgba(108, 92, 231, 0.04) 50%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            animation: floatPurple 15s ease-in-out infinite;
        }

        body::after {
            content: '';
            position: fixed;
            bottom: -20%;
            left: -5%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(249, 202, 36, 0.10) 0%, rgba(249, 202, 36, 0.04) 50%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            animation: floatGold 18s ease-in-out infinite reverse;
        }

        /* Extra colorful blobs */
        .blob-1 {
            position: fixed;
            top: 20%;
            left: 5%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255, 107, 107, 0.06) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            animation: floatBlob1 20s ease-in-out infinite;
        }

        .blob-2 {
            position: fixed;
            bottom: 30%;
            right: 5%;
            width: 350px;
            height: 350px;
            background: radial-gradient(circle, rgba(0, 206, 209, 0.06) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            animation: floatBlob2 22s ease-in-out infinite;
        }

        @keyframes floatPurple {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(-30px, -40px) scale(1.1); }
        }

        @keyframes floatGold {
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

        .login-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 430px;
        }

        /* ===== Login Card ===== */
        .login-card {
            background: #ffffff;
            padding: 50px 40px;
            border-radius: 20px;
            box-shadow: 
                0 20px 60px rgba(0, 0, 0, 0.08),
                0 0 40px rgba(108, 92, 231, 0.04);
            border: 1px solid rgba(108, 92, 231, 0.06);
            text-align: center;
            color: #2c3e50;
            animation: cardSlideIn 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
            overflow: hidden;
        }

        /* Multi-color gradient accent line at top */
        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, 
                #6c5ce7 0%, 
                #a29bfe 20%, 
                #f9ca24 40%, 
                #f0932b 60%, 
                #fd79a8 80%, 
                #6c5ce7 100%
            );
            background-size: 200% 100%;
            opacity: 0.9;
            animation: rainbowShimmer 4s ease-in-out infinite;
        }

        @keyframes rainbowShimmer {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .login-card:hover {
            box-shadow: 
                0 25px 70px rgba(0, 0, 0, 0.12),
                0 0 60px rgba(108, 92, 231, 0.06);
            border-color: rgba(108, 92, 231, 0.12);
        }

        @keyframes cardSlideIn {
            from {
                opacity: 0;
                transform: translateY(40px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* Title styling */
        .login-header {
            margin-bottom: 30px;
        }

        .login-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 76px;
            height: 76px;
            background: linear-gradient(135deg, 
                rgba(108, 92, 231, 0.12), 
                rgba(249, 202, 36, 0.08), 
                rgba(108, 92, 231, 0.04)
            );
            border-radius: 20px;
            border: 1px solid rgba(108, 92, 231, 0.12);
            margin-bottom: 16px;
            transition: all 0.4s ease;
            position: relative;
        }

        .login-icon::before {
            content: '';
            position: absolute;
            top: -3px;
            left: -3px;
            right: -3px;
            bottom: -3px;
            border-radius: 22px;
            background: linear-gradient(135deg, #6c5ce7, #f9ca24, #6c5ce7);
            background-size: 200% 200%;
            z-index: -1;
            opacity: 0.15;
            animation: iconGlow 3s ease-in-out infinite;
        }

        @keyframes iconGlow {
            0%, 100% { background-position: 0% 50%; opacity: 0.15; }
            50% { background-position: 100% 50%; opacity: 0.3; }
        }

        .login-icon i {
            background: linear-gradient(135deg, #6c5ce7, #a29bfe, #f9ca24);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 34px;
            transition: all 0.4s ease;
        }

        .login-icon:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: 0 12px 35px rgba(108, 92, 231, 0.2);
            border-color: rgba(108, 92, 231, 0.25);
        }

        .login-icon:hover i {
            transform: scale(1.05);
        }

        h2 {
            font-family: 'Playfair Display', serif;
            margin-bottom: 8px;
            font-weight: 700;
            letter-spacing: 0.5px;
            font-size: 32px;
            background: linear-gradient(135deg, #1a2035, #6c5ce7);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .subtitle {
            font-size: 13px;
            color: #7f8c8d;
            font-weight: 400;
            letter-spacing: 0.3px;
            position: relative;
            padding-bottom: 14px;
        }

        .subtitle::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 50px;
            height: 3px;
            background: linear-gradient(90deg, #6c5ce7, #f9ca24, #6c5ce7);
            background-size: 200% 100%;
            border-radius: 2px;
            animation: rainbowLine 3s ease-in-out infinite;
        }

        @keyframes rainbowLine {
            0%, 100% { background-position: 0% 50%; width: 50px; }
            50% { background-position: 100% 50%; width: 70px; }
        }

        /* Form styling */
        form {
            display: flex;
            flex-direction: column;
            gap: 20px;
            margin-top: 10px;
        }

        .form-group {
            position: relative;
            display: flex;
            flex-direction: column;
            text-align: left;
        }

        .form-group label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #7f8c8d;
            margin-bottom: 6px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .form-group label i {
            margin-right: 6px;
            color: #6c5ce7;
        }

        .form-group:focus-within label {
            color: #6c5ce7;
        }

        /* Input fields */
        .input-wrapper {
            position: relative;
        }

        .input-wrapper .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #bdc3c7;
            font-size: 15px;
            transition: all 0.3s ease;
        }

        .input-wrapper .input-icon.purple {
            color: #6c5ce7;
        }

        .input-wrapper .input-icon.gold {
            color: #f9ca24;
        }

        input {
            width: 100%;
            padding: 14px 16px 14px 46px;
            background: #f8f9fa;
            border: 2px solid #e8e8e8;
            border-radius: 12px;
            color: #2c3e50;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.3s ease;
        }

        input::placeholder {
            color: #bdc3c7;
            font-size: 13px;
        }

        input:focus {
            outline: none;
            border-color: #6c5ce7;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(108, 92, 231, 0.08);
            transform: translateY(-2px);
        }

        input:focus ~ .input-icon {
            color: #6c5ce7;
        }

        input:hover:not(:focus) {
            border-color: #d0d0d0;
            background: #fafbfc;
        }

        /* Remember me - colorful */
        .remember-me {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            color: #7f8c8d;
            margin: 2px 0 4px;
            padding: 4px 0;
        }

        .remember-me input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
            accent-color: #6c5ce7;
            border-radius: 6px;
            padding: 0;
            margin: 0;
            flex-shrink: 0;
            border: 2px solid #d0d0d0;
            transition: all 0.3s ease;
        }

        .remember-me input[type="checkbox"]:checked {
            border-color: #6c5ce7;
        }

        .remember-me label {
            cursor: pointer;
            transition: color 0.3s ease;
            font-weight: 400;
            text-transform: none;
            letter-spacing: 0;
            font-size: 13px;
            color: #7f8c8d;
        }

        .remember-me label:hover {
            color: #6c5ce7;
        }

        .remember-me i {
            color: #f9ca24;
            font-size: 12px;
        }

        /* Submit button - colorful gradient */
        button {
            background: linear-gradient(135deg, #6c5ce7 0%, #a29bfe 40%, #f9ca24 80%, #f0932b 100%);
            background-size: 200% 200%;
            color: #ffffff;
            border: none;
            padding: 15px 24px;
            width: 100%;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 6px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            font-size: 14px;
            transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            box-shadow: 0 8px 30px rgba(108, 92, 231, 0.3);
            position: relative;
            overflow: hidden;
            font-family: 'Poppins', sans-serif;
            animation: btnGradient 4s ease-in-out infinite;
        }

        @keyframes btnGradient {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.25), transparent);
            transition: left 0.6s ease;
        }

        button:hover {
            transform: translateY(-4px) scale(1.01);
            box-shadow: 0 12px 45px rgba(108, 92, 231, 0.4);
        }

        button:hover::before {
            left: 100%;
        }

        button:active {
            transform: translateY(-1px) scale(0.98);
        }

        button i {
            margin-right: 10px;
            color: #ffffff;
        }

        /* Security info - colorful */
        .security-info {
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid rgba(108, 92, 231, 0.08);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            flex-wrap: wrap;
        }

        .security-info .badge {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            color: #7f8c8d;
            padding: 4px 12px;
            border-radius: 20px;
            background: rgba(108, 92, 231, 0.04);
            border: 1px solid rgba(108, 92, 231, 0.06);
        }

        .security-info .badge i {
            font-size: 12px;
        }

        .security-info .badge.purple i {
            color: #6c5ce7;
        }

        .security-info .badge.gold i {
            color: #f9ca24;
        }

        .security-info .badge.green i {
            color: #00b894;
        }

        .security-info .badge.pink i {
            color: #fd79a8;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 600px) {
            .login-card {
                padding: 35px 24px;
                border-radius: 16px;
            }

            h2 {
                font-size: 28px;
            }

            .login-icon {
                width: 64px;
                height: 64px;
            }

            .login-icon i {
                font-size: 28px;
            }

            input {
                padding: 12px 14px 12px 42px;
                font-size: 13px;
            }

            button {
                padding: 13px 20px;
                font-size: 13px;
            }

            .security-info .badge {
                font-size: 10px;
                padding: 3px 10px;
            }
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 28px 18px;
                border-radius: 14px;
            }

            h2 {
                font-size: 24px;
            }

            .subtitle {
                font-size: 12px;
            }

            .login-icon {
                width: 56px;
                height: 56px;
                border-radius: 16px;
            }

            .login-icon i {
                font-size: 24px;
            }

            .form-group label {
                font-size: 10px;
            }

            input {
                padding: 11px 12px 11px 38px;
                font-size: 12px;
            }

            .input-wrapper .input-icon {
                left: 12px;
                font-size: 13px;
            }

            button {
                padding: 12px 16px;
                font-size: 12px;
            }

            .security-info {
                gap: 8px;
            }

            .security-info .badge {
                font-size: 9px;
                padding: 2px 8px;
            }

            .blob-1, .blob-2 {
                display: none;
            }
        }

        /* Input autofill styling */
        input:-webkit-autofill,
        input:-webkit-autofill:hover,
        input:-webkit-autofill:focus {
            -webkit-box-shadow: 0 0 0 30px #f8f9fa inset !important;
            -webkit-text-fill-color: #2c3e50 !important;
        }
    </style>
</head>
<body>
    <!-- Colorful background blobs -->
    <div class="blob-1"></div>
    <div class="blob-2"></div>

    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="login-icon">
                    <i class="fas fa-crown"></i>
                </div>
                <h2>Admin Login</h2>
                <p class="subtitle">Secure Administration Access</p>
            </div>

            <form action="admin_auth.php" method="POST">
                <div class="form-group">
                    <label for="username"><i class="fas fa-user"></i> Username</label>
                    <div class="input-wrapper">
                        <i class="fas fa-user input-icon purple"></i>
                        <input type="text" id="username" name="username" placeholder="Enter your username" required autocomplete="off">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password"><i class="fas fa-lock"></i> Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-key input-icon gold"></i>
                        <input type="password" id="password" name="password" placeholder="Enter your password" required autocomplete="off">
                    </div>
                </div>

                <div class="remember-me">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember"><i class="fas fa-check-circle"></i> Remember this device</label>
                </div>

                <button type="submit">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
            </form>

            <div class="security-info">
                <span class="badge purple">
                    <i class="fas fa-shield-alt"></i> Secure
                </span>
                <span class="badge green">
                    <i class="fas fa-lock"></i> Encrypted
                </span>
                <span class="badge gold">
                    <i class="fas fa-star"></i> Trusted
                </span>
                <span class="badge pink">
                    <i class="fas fa-heart"></i> Verified
                </span>
            </div>
        </div>
    </div>

    <script>
        // Form validation
        const form = document.querySelector('form');
        form.addEventListener('submit', function(e) {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;

            if (!username || !password) {
                e.preventDefault();
                alert('Please fill in all fields');
                return;
            }

            if (username.length < 3) {
                e.preventDefault();
                alert('Username must be at least 3 characters');
                return;
            }

            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters');
                return;
            }
        });

        // Remember device functionality
        const rememberCheckbox = document.getElementById('remember');
        const usernameInput = document.getElementById('username');

        if (localStorage.getItem('rememberedAdminUsername')) {
            usernameInput.value = localStorage.getItem('rememberedAdminUsername');
            rememberCheckbox.checked = true;
        }

        form.addEventListener('submit', function() {
            if (rememberCheckbox.checked) {
                localStorage.setItem('rememberedAdminUsername', usernameInput.value);
            } else {
                localStorage.removeItem('rememberedAdminUsername');
            }
        });
    </script>
</body>
</html>