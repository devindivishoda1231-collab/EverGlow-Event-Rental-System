<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// navbar.php - EverGlow.lk Navigation with User Profile
?>
<style>
/* ==================== NAVBAR - MODERN DASHBOARD STYLE ==================== */
nav {
    background: linear-gradient(135deg, rgba(26, 32, 53, 0.97) 0%, rgba(15, 20, 34, 0.97) 100%);
    padding: 14px 60px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: fixed;
    width: 100%;
    top: 0;
    z-index: 1000;
    box-shadow: 0 4px 30px rgba(0, 0, 0, 0.2);
    backdrop-filter: blur(15px);
    border-bottom: 1px solid rgba(108, 92, 231, 0.15);
    transition: all 0.3s ease;
}

nav:hover {
    box-shadow: 0 8px 40px rgba(0, 0, 0, 0.25);
}

.logo {
    font-family: 'Playfair Display', serif;
    color: white;
    font-size: 26px;
    font-weight: 700;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
    cursor: pointer;
    text-decoration: none;
}

.logo:hover {
    transform: scale(1.02);
}

.logo span {
    color: #f9ca24;
    font-weight: 800;
}

nav ul {
    display: flex;
    list-style: none;
    gap: 35px;
    align-items: center;
    margin: 0;
    padding: 0;
}

nav ul li a {
    color: rgba(255, 255, 255, 0.8);
    text-decoration: none;
    font-size: 12px;
    text-transform: uppercase;
    font-weight: 500;
    letter-spacing: 0.8px;
    position: relative;
    transition: all 0.3s ease;
    padding: 8px 0;
}

nav ul li a::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 0;
    height: 2px;
    background: linear-gradient(90deg, #6c5ce7, #a29bfe);
    transition: width 0.3s ease;
}

nav ul li a:hover {
    color: #ffffff;
}

nav ul li a:hover::after {
    width: 100%;
}

nav ul li a.active {
    color: #a29bfe;
}

nav ul li a.active::after {
    width: 100%;
    background: linear-gradient(90deg, #6c5ce7, #a29bfe);
}

/* ===== DROPDOWN MENU ===== */
.dropdown {
    position: relative;
}

.dropdown > a::after {
    content: '▾';
    margin-left: 6px;
    font-size: 10px;
    transition: transform 0.3s ease;
}

.dropdown:hover > a::after {
    transform: rotate(180deg);
}

.dropdown-content {
    display: none;
    position: absolute;
    top: calc(100% + 12px);
    left: 0;
    background: linear-gradient(135deg, rgba(26, 32, 53, 0.98), rgba(15, 20, 34, 0.98));
    min-width: 220px;
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.3);
    border-radius: 10px;
    padding: 10px 0;
    backdrop-filter: blur(15px);
    border: 1px solid rgba(108, 92, 231, 0.15);
    animation: slideDown 0.3s ease forwards;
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

.dropdown-content a {
    display: block;
    color: rgba(255, 255, 255, 0.8);
    padding: 10px 24px;
    text-decoration: none;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    transition: all 0.2s ease;
    border-left: 3px solid transparent;
}

.dropdown-content a:hover {
    background: rgba(108, 92, 231, 0.1);
    color: #a29bfe;
    border-left-color: #6c5ce7;
    padding-left: 28px;
}

.dropdown:hover .dropdown-content {
    display: block;
}

/* ===== USER AVATAR & DROPDOWN ===== */
.user-section {
    position: relative;
    display: flex;
    align-items: center;
    gap: 20px;
}

.avatar {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, #6c5ce7, #a29bfe);
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    font-weight: 700;
    cursor: pointer;
    color: #ffffff;
    font-size: 16px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(108, 92, 231, 0.3);
    border: 2px solid rgba(108, 92, 231, 0.3);
    position: relative;
    overflow: hidden;
    text-transform: uppercase;
}

.avatar::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    animation: shimmerAvatar 3s infinite;
    transform: rotate(45deg);
}

@keyframes shimmerAvatar {
    0% { transform: translate(-100%, -100%) rotate(45deg); }
    100% { transform: translate(100%, 100%) rotate(45deg); }
}

.avatar:hover {
    transform: scale(1.1);
    box-shadow: 0 6px 25px rgba(108, 92, 231, 0.5);
    border-color: #6c5ce7;
}

/* User Menu Dropdown */
#userMenu {
    display: none;
    position: absolute;
    right: 0;
    top: calc(100% + 12px);
    background: linear-gradient(135deg, rgba(26, 32, 53, 0.98) 0%, rgba(15, 20, 34, 0.98) 100%);
    padding: 0;
    border-radius: 12px;
    border: 1px solid rgba(108, 92, 231, 0.2);
    min-width: 280px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
    z-index: 9999;
    backdrop-filter: blur(15px);
    animation: userMenuSlideDown 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    overflow: hidden;
}

@keyframes userMenuSlideDown {
    from {
        opacity: 0;
        transform: translateY(-15px) scale(0.95);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

/* User Menu Header */
.user-menu-header {
    padding: 18px 20px;
    border-bottom: 1px solid rgba(108, 92, 231, 0.1);
    background: linear-gradient(135deg, rgba(108, 92, 231, 0.08) 0%, rgba(108, 92, 231, 0.02) 100%);
}

.user-menu-header p {
    margin: 0;
    padding: 0;
}

.user-menu-name {
    color: white;
    font-size: 14px;
    font-weight: 700;
    margin-bottom: 4px;
    letter-spacing: 0.5px;
}

.user-menu-email {
    color: rgba(162, 155, 254, 0.7);
    font-size: 12px;
    margin: 0;
}

/* User Menu Body */
.user-menu-body {
    padding: 6px 0;
}

.user-menu-item {
    color: rgba(255, 255, 255, 0.8);
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 20px;
    font-size: 13px;
    transition: all 0.2s ease;
    border-left: 3px solid transparent;
    cursor: pointer;
}

.user-menu-item:hover {
    background: rgba(108, 92, 231, 0.08);
    color: #a29bfe;
    border-left-color: #6c5ce7;
    padding-left: 24px;
}

.user-menu-item i {
    width: 18px;
    text-align: center;
    font-size: 14px;
    color: #a29bfe;
}

/* User Menu Footer */
.user-menu-footer {
    padding: 6px 0;
    border-top: 1px solid rgba(108, 92, 231, 0.08);
}

.user-menu-logout {
    color: #ff6b6b;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 20px;
    font-size: 13px;
    font-weight: 600;
    transition: all 0.2s ease;
    border-left: 3px solid transparent;
    cursor: pointer;
}

.user-menu-logout:hover {
    background: rgba(255, 107, 107, 0.08);
    color: #ff8787;
    border-left-color: #ff6b6b;
    padding-left: 24px;
}

.user-menu-logout i {
    width: 18px;
    text-align: center;
    font-size: 14px;
}

/* ===== BUTTONS ===== */
.btn-top {
    background: linear-gradient(135deg, #6c5ce7, #a29bfe);
    color: #ffffff !important;
    padding: 8px 22px !important;
    border-radius: 8px;
    font-weight: 600 !important;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(108, 92, 231, 0.3);
}

.btn-top:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 25px rgba(108, 92, 231, 0.4);
    background: linear-gradient(135deg, #5a4bd1, #8c7fe6) !important;
    color: #ffffff !important;
}

.btn-top::after {
    display: none !important;
}

.btn-login {
    color: rgba(255, 255, 255, 0.8) !important;
    transition: all 0.3s ease;
}

.btn-login:hover {
    color: #a29bfe !important;
}

.btn-login::after {
    background: linear-gradient(90deg, #6c5ce7, #a29bfe) !important;
}

/* ===== CHAT HIGHLIGHT ===== */
.chat-highlight {
    color: #f9ca24 !important;
    font-weight: 600 !important;
}

.chat-highlight::after {
    background: linear-gradient(90deg, #f9ca24, #f0932b) !important;
}

.chat-highlight:hover {
    color: #f9ca24 !important;
}

/* ===== MOBILE RESPONSIVE ===== */
@media (max-width: 992px) {
    nav {
        padding: 12px 30px;
    }
}

@media (max-width: 768px) {
    nav {
        padding: 12px 20px;
        flex-wrap: wrap;
    }

    .logo {
        font-size: 22px;
        order: 1;
    }

    .hamburger {
        display: flex !important;
        flex-direction: column;
        gap: 5px;
        cursor: pointer;
        order: 2;
        padding: 8px;
        background: none;
        border: none;
    }

    .hamburger span {
        width: 24px;
        height: 2.5px;
        background: white;
        border-radius: 2px;
        transition: all 0.3s ease;
    }

    #menu-toggle:checked ~ .hamburger span:nth-child(1) {
        transform: rotate(45deg) translate(5px, 5px);
    }

    #menu-toggle:checked ~ .hamburger span:nth-child(2) {
        opacity: 0;
    }

    #menu-toggle:checked ~ .hamburger span:nth-child(3) {
        transform: rotate(-45deg) translate(7px, -7px);
    }

    nav ul {
        display: none;
        flex-direction: column;
        position: absolute;
        top: 100%;
        left: 0;
        width: 100%;
        background: linear-gradient(135deg, rgba(26, 32, 53, 0.98), rgba(15, 20, 34, 0.98));
        padding: 20px 0;
        gap: 0;
        margin-top: 2px;
        box-shadow: 0 8px 30px rgba(0, 0, 0, 0.3);
        border-top: 1px solid rgba(108, 92, 231, 0.1);
    }

    nav ul li {
        width: 100%;
    }

    nav ul li a {
        display: block;
        padding: 12px 20px;
        border-bottom: 1px solid rgba(108, 92, 231, 0.05);
        font-size: 12px;
    }

    nav ul li a::after {
        display: none;
    }

    nav ul li a:hover {
        background: rgba(108, 92, 231, 0.05);
        padding-left: 24px;
    }

    #menu-toggle:checked ~ ul {
        display: flex;
    }

    /* Dropdown for mobile */
    .dropdown-content {
        position: static;
        display: none;
        background: rgba(26, 32, 53, 0.6);
        box-shadow: none;
        border: none;
        border-radius: 0;
        border-left: 3px solid #6c5ce7;
        animation: none;
        padding: 0;
    }

    .dropdown:hover .dropdown-content {
        display: none;
    }

    .dropdown.active .dropdown-content {
        display: block;
    }

    .dropdown-content a {
        border-left: none;
        padding-left: 40px;
        font-size: 11px;
        border-bottom: 1px solid rgba(108, 92, 231, 0.05);
    }

    .dropdown > a::after {
        font-size: 10px;
    }

    .btn-top {
        width: calc(100% - 40px);
        text-align: center;
        margin: 10px 20px;
    }

    .btn-login {
        width: calc(100% - 40px);
        text-align: center;
        margin: 5px 20px;
    }

    /* User Menu on Mobile */
    #userMenu {
        position: fixed;
        right: 10px;
        top: auto;
        left: 10px;
        width: auto;
        border-radius: 12px;
        min-width: auto;
    }

    .user-section {
        width: 100%;
        justify-content: flex-end;
        padding: 10px 20px 0;
    }
}

@media (max-width: 480px) {
    nav {
        padding: 10px 14px;
    }

    .logo {
        font-size: 18px;
    }

    nav ul {
        padding: 12px 0;
    }

    nav ul li a {
        padding: 10px 16px;
        font-size: 11px;
    }

    .dropdown-content a {
        padding-left: 32px;
        font-size: 10px;
    }

    #userMenu {
        min-width: auto;
        left: 10px;
        right: 10px;
    }

    .avatar {
        width: 36px;
        height: 36px;
        font-size: 13px;
    }
}

/* Hide checkbox */
#menu-toggle {
    display: none;
}

/* Hamburger - visible only on mobile */
.hamburger {
    display: none;
}

/* Login Button */
.btn-login {
    color: rgba(255, 255, 255, 0.8) !important;
    transition: all 0.3s ease;
}

.btn-login:hover {
    color: #a29bfe !important;
}

.btn-login::after {
    background: linear-gradient(90deg, #6c5ce7, #a29bfe) !important;
}
</style>

<nav>
    <a href="index.php" class="logo">Ever<span>Glow.lk</span></a>
    
    <input type="checkbox" id="menu-toggle">
    <label for="menu-toggle" class="hamburger">
        <span></span>
        <span></span>
        <span></span>
    </label>
    
    <ul>
        <li><a href="index.php" <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'class="active"' : ''; ?>>Home</a></li>
        <li class="dropdown">
            <a href="gallery.php" <?php echo basename($_SERVER['PHP_SELF']) == 'gallery.php' ? 'class="active"' : ''; ?>>Gallery</a>
            <div class="dropdown-content">
                <a href="gallery.php?cat=Bridal">Bridal</a>
                <a href="gallery.php?cat=Groom">Groom</a>
                <a href="gallery.php?cat=Jewelry">Jewelry</a>
            </div>
        </li>
        <li><a href="about.php" <?php echo basename($_SERVER['PHP_SELF']) == 'about.php' ? 'class="active"' : ''; ?>>About</a></li>
        <li><a href="chat.php" class="chat-highlight"><i class="fas fa-robot"></i> EVERGLOW AI</a></li>
        <li><a href="admin_login.php">Admin Panel</a></li>

        <?php if (isset($_SESSION['user_name'])): ?>
            <li class="user-section">
                <div class="avatar" onclick="toggleMenu()" title="<?php echo htmlspecialchars($_SESSION['user_name']); ?>">
                    <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                </div>

                <div id="userMenu">
                    <div class="user-menu-header">
                        <p class="user-menu-name">
                            <i class="fas fa-user-circle" style="margin-right: 6px; color: #6c5ce7;"></i>
                            <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                        </p>
                        <p class="user-menu-email">
                            <i class="fas fa-envelope" style="margin-right: 6px; color: rgba(162, 155, 254, 0.6);"></i>
                            <?php 
                                if (isset($_SESSION['user_email'])) {
                                    echo htmlspecialchars($_SESSION['user_email']);
                                } else {
                                    echo "Email not available";
                                }
                            ?>
                        </p>
                    </div>

                    <div class="user-menu-body">
                        <a href="profile.php" class="user-menu-item">
                            <i class="fas fa-id-card"></i>
                            View Profile
                        </a>
                        <a href="my_bookings.php" class="user-menu-item">
                            <i class="fas fa-calendar-check"></i>
                            My Bookings
                        </a>
                        <a href="user_settings.php" class="user-menu-item">
                            <i class="fas fa-cog"></i>
                            Settings
                        </a>
                    </div>

                    <div class="user-menu-footer">
                        <a href="logout.php" class="user-menu-logout">
                            <i class="fas fa-sign-out-alt"></i>
                            Sign Out
                        </a>
                    </div>
                </div>
            </li>
        <?php else: ?>
            <li><a href="login.php" class="btn-login">Login</a></li>
            <li><a href="signup.php" class="btn-top">Sign Up</a></li>
        <?php endif; ?>
    </ul>
</nav>

<script>
function toggleMenu() {
    var menu = document.getElementById("userMenu");
    if (menu.style.display === "none" || menu.style.display === "") {
        menu.style.display = "block";
    } else {
        menu.style.display = "none";
    }
}

window.onclick = function(event) {
    var menu = document.getElementById("userMenu");
    var avatar = document.querySelector(".avatar");
    
    if (event.target !== avatar && !avatar?.contains(event.target) && menu) {
        menu.style.display = "none";
    }
}

// Dropdown toggle for mobile
document.querySelectorAll('.dropdown > a').forEach(link => {
    link.addEventListener('click', function(e) {
        if (window.innerWidth <= 768) {
            e.preventDefault();
            this.parentElement.classList.toggle('active');
        }
    });
});
</script>