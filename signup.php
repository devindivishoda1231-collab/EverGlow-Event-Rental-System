<?php
session_start();
include 'db_connect.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// --- Check if users table exists and has correct columns ---
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'users'");
$table_exists = mysqli_num_rows($table_check) > 0;

if (!$table_exists) {
    // Create users table with all needed columns
    $create_table = "CREATE TABLE IF NOT EXISTS users (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        phone VARCHAR(20) DEFAULT NULL,
        address TEXT DEFAULT NULL,
        role ENUM('admin','user') DEFAULT 'user',
        status ENUM('active','inactive','pending') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    mysqli_query($conn, $create_table);
    
    // Create default admin account if none exists
    $check_admin = mysqli_query($conn, "SELECT * FROM users WHERE role = 'admin'");
    if (mysqli_num_rows($check_admin) == 0) {
        $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
        $insert_admin = "INSERT INTO users (name, email, password, role) 
                         VALUES ('Admin', 'admin@everglow.lk', '$admin_password', 'admin')";
        mysqli_query($conn, $insert_admin);
    }
}

// --- Check if phone column exists, if not add it ---
$check_phone = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'phone'");
if (mysqli_num_rows($check_phone) == 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL");
}

// --- Check if address column exists, if not add it ---
$check_address = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'address'");
if (mysqli_num_rows($check_address) == 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN address TEXT DEFAULT NULL");
}

// --- Check if status column exists, if not add it ---
$check_status = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'status'");
if (mysqli_num_rows($check_status) == 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN status ENUM('active','inactive','pending') DEFAULT 'active'");
}

// --- Check if role column exists, if not add it ---
$check_role = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'role'");
if (mysqli_num_rows($check_role) == 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN role ENUM('admin','user') DEFAULT 'user'");
}

// Check if signup form is submitted
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, trim($_POST['name'] ?? ''));
    $email = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $phone = isset($_POST['phone']) ? mysqli_real_escape_string($conn, trim($_POST['phone'])) : '';
    $address = isset($_POST['address']) ? mysqli_real_escape_string($conn, trim($_POST['address'])) : '';

    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        // Check if email already exists
        $check_query = "SELECT id FROM users WHERE email = '$email'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error = 'Email already registered. Please login.';
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user - only with columns that exist
            $insert_query = "INSERT INTO users (name, email, password, phone, address, role, status) 
                             VALUES ('$name', '$email', '$hashed_password', '$phone', '$address', 'user', 'active')";
            
            if (mysqli_query($conn, $insert_query)) {
                $success = 'Account created successfully! Please login.';
                // Clear form data
                $name = $email = $phone = $address = '';
            } else {
                $error = 'Something went wrong. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | EverGlow.lk</title>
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
            background: radial-gradient(circle, rgba(108, 92, 231, 0.10) 0%, rgba(108, 92, 231, 0.03) 50%, transparent 70%);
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
            background: radial-gradient(circle, rgba(249, 202, 36, 0.08) 0%, rgba(249, 202, 36, 0.03) 50%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            animation: floatGold 18s ease-in-out infinite reverse;
        }

        @keyframes floatPurple {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(-30px, -40px) scale(1.1); }
        }

        @keyframes floatGold {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(40px, 30px) scale(1.15); }
        }

        /* Extra colorful blobs */
        .blob-1 {
            position: fixed;
            top: 15%;
            left: 3%;
            width: 250px;
            height: 250px;
            background: radial-gradient(circle, rgba(255, 107, 107, 0.05) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            animation: floatBlob1 20s ease-in-out infinite;
        }

        .blob-2 {
            position: fixed;
            bottom: 25%;
            right: 3%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(0, 206, 209, 0.05) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            animation: floatBlob2 22s ease-in-out infinite;
        }

        @keyframes floatBlob1 {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(50px, -30px) scale(1.2); }
        }

        @keyframes floatBlob2 {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(-40px, 30px) scale(1.2); }
        }

        /* ===== Auth Container ===== */
        .auth-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 450px;
        }

        /* ===== Auth Card ===== */
        .auth-card {
            background: #ffffff;
            padding: 45px 38px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(108, 92, 231, 0.06);
            text-align: center;
            color: #2c3e50;
            animation: cardSlideIn 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
            overflow: hidden;
        }

        /* Multi-color gradient accent line */
        .auth-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, 
                #6c5ce7 0%, 
                #a29bfe 25%, 
                #f9ca24 50%, 
                #f0932b 75%, 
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

        .auth-card:hover {
            box-shadow: 0 25px 70px rgba(0, 0, 0, 0.12);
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
        .auth-header {
            margin-bottom: 28px;
        }

        .auth-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, 
                rgba(108, 92, 231, 0.10), 
                rgba(249, 202, 36, 0.06)
            );
            border-radius: 18px;
            border: 1px solid rgba(108, 92, 231, 0.10);
            margin-bottom: 14px;
            transition: all 0.4s ease;
        }

        .auth-icon i {
            background: linear-gradient(135deg, #6c5ce7, #f9ca24);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 32px;
        }

        .auth-icon:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 30px rgba(108, 92, 231, 0.15);
        }

        h2 {
            font-family: 'Playfair Display', serif;
            margin-bottom: 6px;
            font-weight: 700;
            letter-spacing: 0.5px;
            font-size: 30px;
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

        /* ===== Alerts ===== */
        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            text-align: left;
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

        .alert i {
            font-size: 16px;
        }

        /* ===== Form Styling ===== */
        form {
            display: flex;
            flex-direction: column;
            gap: 16px;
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
            margin-bottom: 5px;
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
            font-size: 14px;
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
            padding: 12px 16px 12px 44px;
            background: #f8f9fa;
            border: 2px solid #e8e8e8;
            border-radius: 10px;
            color: #2c3e50;
            font-size: 13px;
            font-family: inherit;
            transition: all 0.3s ease;
        }

        input::placeholder {
            color: #bdc3c7;
            font-size: 12px;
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

        /* Password Strength */
        .password-strength {
            display: none;
            margin-top: 6px;
            height: 4px;
            border-radius: 4px;
            background: rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .password-strength.active {
            display: block;
        }

        .strength-bar {
            height: 100%;
            width: 0%;
            border-radius: 4px;
            transition: all 0.4s ease;
        }

        .strength-bar.weak {
            width: 33%;
            background: linear-gradient(90deg, #ff6b6b, #ff8787);
        }

        .strength-bar.medium {
            width: 66%;
            background: linear-gradient(90deg, #ffd93d, #f9ca24);
        }

        .strength-bar.strong {
            width: 100%;
            background: linear-gradient(90deg, #6bcf7f, #52b788);
        }

        /* ===== Submit Button ===== */
        .btn-submit {
            width: 100%;
            padding: 14px 24px;
            background: linear-gradient(135deg, #6c5ce7 0%, #a29bfe 40%, #f9ca24 80%, #f0932b 100%);
            background-size: 200% 200%;
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 4px;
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

        .btn-submit::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.25), transparent);
            transition: left 0.6s ease;
        }

        .btn-submit:hover {
            transform: translateY(-4px) scale(1.01);
            box-shadow: 0 12px 45px rgba(108, 92, 231, 0.4);
        }

        .btn-submit:hover::before {
            left: 100%;
        }

        .btn-submit:active {
            transform: translateY(-1px) scale(0.98);
        }

        .btn-submit i {
            margin-right: 8px;
        }

        /* ===== Divider ===== */
        .form-divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 20px 0 16px;
        }

        .form-divider::before,
        .form-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(108, 92, 231, 0.2), transparent);
        }

        .form-divider span {
            font-size: 12px;
            color: #bdc3c7;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 500;
        }

        /* ===== Auth Links ===== */
        .auth-links {
            text-align: center;
            margin-top: 18px;
            padding-top: 16px;
            border-top: 1px solid rgba(108, 92, 231, 0.06);
        }

        .auth-links p {
            font-size: 13px;
            color: #7f8c8d;
        }

        .auth-links a {
            color: #6c5ce7;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            position: relative;
        }

        .auth-links a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: linear-gradient(90deg, #6c5ce7, #f9ca24);
            transition: width 0.3s ease;
        }

        .auth-links a:hover {
            color: #f9ca24;
        }

        .auth-links a:hover::after {
            width: 100%;
        }

        /* ===== Terms ===== */
        .terms-text {
            font-size: 11px;
            color: #bdc3c7;
            margin-top: 16px;
            line-height: 1.6;
        }

        .terms-text a {
            color: #6c5ce7;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .terms-text a:hover {
            color: #f9ca24;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 600px) {
            .auth-card {
                padding: 32px 24px;
                border-radius: 16px;
            }

            h2 {
                font-size: 26px;
            }

            .auth-icon {
                width: 60px;
                height: 60px;
            }

            .auth-icon i {
                font-size: 28px;
            }

            input {
                padding: 11px 14px 11px 40px;
                font-size: 13px;
            }

            .btn-submit {
                padding: 13px 20px;
                font-size: 13px;
            }

            .blob-1, .blob-2 {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .auth-card {
                padding: 28px 18px;
                border-radius: 14px;
            }

            h2 {
                font-size: 22px;
            }

            .subtitle {
                font-size: 12px;
            }

            .auth-icon {
                width: 50px;
                height: 50px;
                border-radius: 14px;
            }

            .auth-icon i {
                font-size: 22px;
            }

            .form-group label {
                font-size: 10px;
            }

            input {
                padding: 10px 12px 10px 36px;
                font-size: 12px;
            }

            .input-wrapper .input-icon {
                left: 12px;
                font-size: 12px;
            }

            .btn-submit {
                padding: 12px 16px;
                font-size: 12px;
            }
        }

        /* Input autofill */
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

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h2>Create Account</h2>
                <p class="subtitle">Join our wedding community</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="form-group">
                    <label for="name"><i class="fas fa-user"></i> Full Name</label>
                    <div class="input-wrapper">
                        <i class="fas fa-user input-icon purple"></i>
                        <input type="text" id="name" name="name" placeholder="Enter your full name" value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> Email Address</label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope input-icon purple"></i>
                        <input type="email" id="email" name="email" placeholder="your@email.com" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="phone"><i class="fas fa-phone"></i> Phone Number</label>
                    <div class="input-wrapper">
                        <i class="fas fa-phone input-icon gold"></i>
                        <input type="tel" id="phone" name="phone" placeholder="+94 XX XXX XXXX" value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="address"><i class="fas fa-map-marker-alt"></i> Address</label>
                    <div class="input-wrapper">
                        <i class="fas fa-map-marker-alt input-icon purple"></i>
                        <input type="text" id="address" name="address" placeholder="Your address" value="<?php echo isset($address) ? htmlspecialchars($address) : ''; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password"><i class="fas fa-lock"></i> Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-key input-icon gold"></i>
                        <input type="password" id="password" name="password" placeholder="Enter a strong password" required>
                    </div>
                    <div class="password-strength">
                        <div class="strength-bar"></div>
                    </div>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
            </form>

            <div class="form-divider">
                <span>Already have an account?</span>
            </div>

            <div class="auth-links">
                <p><a href="login.php">Log In Here</a></p>
            </div>

            <p class="terms-text">
                By signing up, you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
            </p>
        </div>
    </div>

    <script>
        // ============================================================
        // PASSWORD STRENGTH
        // ============================================================
        const passwordInput = document.getElementById('password');
        const passwordStrength = document.querySelector('.password-strength');
        const strengthBar = document.querySelector('.strength-bar');

        passwordInput.addEventListener('input', function() {
            const password = this.value;
            const strength = calculateStrength(password);

            if (password.length === 0) {
                passwordStrength.classList.remove('active');
            } else {
                passwordStrength.classList.add('active');
                strengthBar.className = 'strength-bar ' + strength;
            }
        });

        function calculateStrength(password) {
            let strength = 0;

            if (password.length >= 8) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;

            if (strength <= 2) return 'weak';
            if (strength <= 4) return 'medium';
            return 'strong';
        }

        // ============================================================
        // FORM VALIDATION
        // ============================================================
        const form = document.querySelector('form');
        form.addEventListener('submit', function(e) {
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;

            if (!name || !email || !password) {
                e.preventDefault();
                alert('Please fill in all required fields');
                return;
            }

            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters');
                return;
            }

            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                alert('Please enter a valid email address');
                return;
            }
        });

        // ============================================================
        // AUTO HIDE ALERTS
        // ============================================================
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.style.display = 'none';
                }, 500);
            });
        }, 5000);
    </script>
</body>
</html>