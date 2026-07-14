<?php
// ==================== DATABASE CONNECTION ====================
$conn = mysqli_connect("localhost", "root", "", "everglow_db");

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set category to Bridal
$category = "Bridal";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bridal Collection | EverGlow Wedding Studio</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* ==================== VARIABLES & RESET ==================== */
        :root {
            --primary-dark: #0d261e;
            --primary-light: #1a4d3e;
            --accent-gold: #f4d03f;
            --accent-gold-dark: #d4a920;
            --bg-light: #fafbf9;
            --bg-cream: #f5f3f0;
            --text-dark: #1a1a1a;
            --text-light: #555555;
            --text-muted: #888888;
            --white: #ffffff;
            --shadow-soft: 0 8px 24px rgba(0, 0, 0, 0.08);
            --shadow-medium: 0 12px 32px rgba(0, 0, 0, 0.12);
            --shadow-hover: 0 16px 48px rgba(0, 0, 0, 0.15);
            --transition-smooth: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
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
            background-color: var(--bg-light);
            overflow-x: hidden;
            line-height: 1.6;
        }

        /* ==================== TYPOGRAPHY ==================== */
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Playfair Display', serif;
            font-weight: 600;
            letter-spacing: -0.5px;
        }

        h1 { font-size: 3.5rem; line-height: 1.2; }
        h2 { font-size: 2.8rem; line-height: 1.3; }
        h3 { font-size: 1.8rem; }

        /* ==================== NAVIGATION ==================== */
        nav {
            background: linear-gradient(135deg, var(--primary-dark) 0%, #0f3028 100%);
            padding: 20px 60px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
            background-color: rgba(13, 38, 30, 0.98);
        }

        .logo {
            font-family: 'Playfair Display', serif;
            color: var(--white);
            font-size: 26px;
            font-weight: 700;
            letter-spacing: 1px;
            transition: var(--transition-smooth);
            cursor: pointer;
        }

        .logo span {
            color: var(--accent-gold);
            text-shadow: 0 0 15px rgba(244, 208, 63, 0.4);
        }

        .logo:hover {
            transform: translateY(-2px);
        }

        nav ul {
            display: flex;
            list-style: none;
            gap: 40px;
            align-items: center;
        }

        nav ul li a {
            color: var(--white);
            text-decoration: none;
            font-weight: 500;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: var(--transition-smooth);
            position: relative;
            padding: 8px 0;
        }

        nav ul li a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: linear-gradient(90deg, var(--accent-gold), var(--accent-gold-dark));
            transition: width 0.3s ease;
        }

        nav ul li a:hover::after {
            width: 100%;
        }

        nav ul li a:hover {
            color: var(--accent-gold);
        }

        .btn-top {
            background: linear-gradient(135deg, var(--accent-gold), var(--accent-gold-dark));
            color: var(--primary-dark);
            padding: 12px 28px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            border: 2px solid transparent;
            transition: var(--transition-smooth);
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 1px;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(244, 208, 63, 0.3);
        }

        .btn-top:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(244, 208, 63, 0.4);
        }

        /* Dropdown Styles */
        .dropdown {
            position: relative;
            display: inline-block;
        }

        .dropdown > a::after {
            content: '▾';
            margin-left: 6px;
            font-size: 10px;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            background: rgba(26, 77, 62, 0.98);
            backdrop-filter: blur(10px);
            min-width: 200px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            border-radius: 12px;
            margin-top: 10px;
            overflow: hidden;
            border-top: 3px solid var(--accent-gold);
        }

        .dropdown-content a {
            color: var(--white);
            padding: 14px 20px;
            text-decoration: none;
            display: block;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: var(--transition-smooth);
        }

        .dropdown-content a:hover {
            background-color: rgba(244, 208, 63, 0.15);
            color: var(--accent-gold);
            padding-left: 25px;
        }

        .dropdown:hover .dropdown-content {
            display: block;
        }

        /* Hamburger Menu */
        #menu-toggle {
            display: none;
        }

        .hamburger {
            display: none;
            cursor: pointer;
            flex-direction: column;
            gap: 6px;
        }

        .hamburger span {
            width: 25px;
            height: 2.5px;
            background: var(--white);
            border-radius: 2px;
            transition: var(--transition-smooth);
        }

        /* ==================== PAGE HEADER ==================== */
        .gallery-header {
            background: linear-gradient(135deg, var(--primary-dark) 0%, #0f3028 100%);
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
            right: -10%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(244, 208, 63, 0.1), transparent);
            border-radius: 50%;
        }

        .gallery-header h1 {
            color: var(--white);
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
        }

        .gallery-header p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 1.1rem;
            position: relative;
            z-index: 1;
            max-width: 600px;
            margin: 0 auto;
        }

        /* ==================== FILTERS & SEARCH ==================== */
        .gallery-controls {
            padding: 60px 60px 40px;
            background: var(--bg-light);
        }

        .search-container {
            margin-bottom: 40px;
        }

        .search-bar {
            width: 100%;
            max-width: 600px;
            display: block;
            margin: 0 auto;
            padding: 16px 24px;
            border: 2px solid var(--accent-gold);
            border-radius: 50px;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
            transition: var(--transition-smooth);
            background: var(--white);
            box-shadow: var(--shadow-soft);
        }

        .search-bar:focus {
            outline: none;
            box-shadow: var(--shadow-medium);
            border-color: var(--accent-gold-dark);
        }

        .search-bar::placeholder {
            color: var(--text-muted);
        }

        .view-all-btn {
            display: inline-block;
            padding: 12px 28px;
            border: 2px solid var(--accent-gold);
            background: var(--white);
            color: var(--text-dark);
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-smooth);
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 1px;
            text-decoration: none;
            margin-top: 20px;
        }

        .view-all-btn:hover {
            background: linear-gradient(135deg, var(--accent-gold), var(--accent-gold-dark));
            color: var(--primary-dark);
            border-color: var(--accent-gold);
            box-shadow: var(--shadow-medium);
        }

        /* ==================== GALLERY GRID ==================== */
        .gallery-container {
            padding: 40px 60px 80px;
            background: var(--bg-light);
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
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-soft);
            transition: var(--transition-smooth);
            cursor: pointer;
            position: relative;
        }

        .gallery-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
        }

        .gallery-card-image {
            width: 100%;
            height: 350px;
            object-fit: cover;
            transition: var(--transition-smooth);
        }

        .gallery-card:hover .gallery-card-image {
            transform: scale(1.05);
        }

        .gallery-card-content {
            padding: 20px;
        }

        .gallery-card h3 {
            font-size: 1.2rem;
            color: var(--primary-dark);
            margin-bottom: 8px;
        }

        .gallery-card-category {
            display: inline-block;
            background: linear-gradient(135deg, var(--accent-gold), var(--accent-gold-dark));
            color: var(--primary-dark);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 12px;
        }

        .gallery-card p {
            font-size: 0.95rem;
            color: var(--text-light);
            margin-bottom: 15px;
            height: 2.4em;
            overflow: hidden;
        }

        .gallery-card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid #e8e8e8;
        }

        .gallery-card-price {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            color: var(--accent-gold);
            font-weight: 700;
        }

        .view-btn {
            padding: 8px 16px;
            background: var(--primary-dark);
            color: var(--white);
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition-smooth);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .view-btn:hover {
            background: var(--primary-light);
            transform: translateX(3px);
        }

        /* ==================== MODAL/LIGHTBOX ==================== */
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
            border-radius: 16px;
            max-width: 1000px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            padding: 40px;
            position: relative;
            animation: slideUp 0.3s ease-out;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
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
            top: 20px;
            right: 25px;
            font-size: 32px;
            cursor: pointer;
            color: var(--text-dark);
            transition: var(--transition-smooth);
            background: none;
            border: none;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--bg-light);
        }

        .close-btn:hover {
            background: var(--accent-gold);
            color: var(--primary-dark);
            transform: rotate(90deg);
        }

        .modal-image {
            width: 100%;
            max-height: 450px;
            object-fit: cover;
            border-radius: 12px;
            box-shadow: var(--shadow-medium);
        }

        .modal-details h2 {
            color: var(--primary-dark);
            margin-bottom: 15px;
        }

        .modal-details-category {
            display: inline-block;
            background: linear-gradient(135deg, var(--accent-gold), var(--accent-gold-dark));
            color: var(--primary-dark);
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 15px;
        }

        .modal-price {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            color: var(--accent-gold);
            font-weight: 700;
            margin-bottom: 20px;
        }

        .modal-description {
            color: var(--text-light);
            line-height: 1.8;
            margin-bottom: 30px;
            font-size: 1rem;
        }

        .modal-actions {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
        }

        .btn-book {
            flex: 1;
            padding: 14px;
            background: linear-gradient(135deg, var(--accent-gold), var(--accent-gold-dark));
            color: var(--primary-dark);
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-smooth);
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-family: 'Poppins', sans-serif;
            box-shadow: 0 4px 15px rgba(244, 208, 63, 0.3);
        }

        .btn-book:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(244, 208, 63, 0.4);
        }

        /* Booking Form */
        #bookingForm {
            display: none;
            border-top: 2px solid #e8e8e8;
            padding-top: 25px;
            margin-top: 25px;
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
            color: var(--primary-dark);
            margin-bottom: 20px;
            font-size: 1.3rem;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            color: var(--text-dark);
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e8e8e8;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
            transition: var(--transition-smooth);
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--accent-gold);
            box-shadow: 0 0 0 4px rgba(244, 208, 63, 0.1);
        }

        .form-group-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .btn-submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #28a745, #20c997);
            color: var(--white);
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-smooth);
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-family: 'Poppins', sans-serif;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.4);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 100px 40px;
            color: var(--text-muted);
            grid-column: 1/-1;
        }

        .empty-state h3 {
            color: var(--text-dark);
            margin-bottom: 15px;
        }

        /* Alert Messages */
        .alert {
            display: none;
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            position: fixed;
            top: 100px;
            right: 20px;
            max-width: 400px;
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

        /* ==================== RESPONSIVE ==================== */
        @media (max-width: 768px) {
            nav {
                padding: 15px 30px;
            }

            nav ul {
                display: none;
                position: absolute;
                top: 70px;
                left: 0;
                width: 100%;
                background: rgba(13, 38, 30, 0.98);
                flex-direction: column;
                text-align: center;
                padding: 30px 0;
                gap: 0;
                backdrop-filter: blur(10px);
            }

            #menu-toggle:checked ~ ul {
                display: flex;
            }

            .hamburger {
                display: flex;
            }

            .gallery-header,
            .gallery-controls,
            .gallery-container {
                padding: 40px 20px;
            }

            .gallery-header h1 {
                font-size: 2rem;
            }

            .gallery-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
                gap: 15px;
            }

            .modal-content {
                grid-template-columns: 1fr;
                gap: 25px;
                padding: 25px;
            }

            .form-group-row {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .gallery-header {
                padding: 100px 20px 60px;
            }

            .gallery-header h1 {
                font-size: 1.8rem;
            }

            .gallery-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

    <!-- NAVIGATION -->
    <nav>
        <div class="logo">Ever<span>Glow.lk</span></div>
        <input type="checkbox" id="menu-toggle">
        <label for="menu-toggle" class="hamburger">
            <span></span><span></span><span></span>
        </label>
        <ul>
            <li><a href="index.php">Home</a></li>
            <li class="dropdown">
                <a href="gallery.php">Gallery ▾</a>
                <div class="dropdown-content">
                    <a href="bridal.php">Bridal</a>
                    <a href="groom.php">Groom</a>
                    <a href="decoration.php">Decoration</a>
                    <a href="jewelry.php">Jewelry</a>
                </div>
            </li>
            <li><a href="index.php#about">About</a></li>
            <li><a href="admin-login.php" class="btn-top">Admin Panel</a></li>
        </ul>
    </nav>

    <!-- HEADER -->
    <div class="gallery-header">
        <h1>✨ Bridal Collection</h1>
        <p>Discover our exquisite bridal wear collection. From traditional elegance to modern luxury, find the perfect wedding dress for your special day.</p>
    </div>

    <!-- CONTROLS -->
    <div class="gallery-controls">
        <div class="search-container">
            <input type="text" id="searchInput" class="search-bar" placeholder="Search bridal collections..." onkeyup="filterGallery()">
        </div>
        <div style="text-align: center;">
            <a href="gallery.php" class="view-all-btn">View All Collections</a>
        </div>
    </div>

    <!-- GALLERY -->
    <div class="gallery-container">
        <div class="gallery-grid" id="gallery">
            <?php
                // ==================== FETCH BRIDAL ITEMS ====================
                $sql = "SELECT id, title, image_path, price, description, category FROM designs 
                        WHERE category = 'Bridal' ORDER BY id DESC";
                
                $result = mysqli_query($conn, $sql);

                if ($result && mysqli_num_rows($result) > 0) {
                    while($row = mysqli_fetch_assoc($result)) {
                        $id = $row['id'];
                        $title = htmlspecialchars($row['title']);
                        $image = htmlspecialchars('uploads/' . $row['image_path']);
                        $price = htmlspecialchars($row['price']);
                        $description = htmlspecialchars($row['description']);
                        $category = htmlspecialchars($row['category']);
                        
                        echo '
                        <div class="gallery-card" data-name="bridal" onclick="openModal(' . $id . ', \'' . addslashes($image) . '\', \'' . addslashes($title) . '\', \'' . addslashes($category) . '\', \'LKR ' . $price . '\', \'' . addslashes($description) . '\')">
                            <img src="' . $image . '" alt="' . $title . '" class="gallery-card-image">
                            <div class="gallery-card-content">
                                <div class="gallery-card-category">✨ ' . $category . '</div>
                                <h3>' . $title . '</h3>
                                <p>' . substr($description, 0, 60) . '...</p>
                                <div class="gallery-card-footer">
                                    <div class="gallery-card-price">LKR ' . $price . '</div>
                                    <button class="view-btn" onclick="event.stopPropagation();">View</button>
                                </div>
                            </div>
                        </div>';
                    }
                } else {
                    echo '<div class="empty-state"><h3>No Bridal Designs Found</h3><p>Check back soon for new collections!</p></div>';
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
                <img id="modalImage" src="" alt="Product" class="modal-image">
            </div>

            <div class="modal-details">
                <div id="modalCategory" class="modal-details-category"></div>
                <h2 id="modalTitle"></h2>
                <div id="modalPrice" class="modal-price"></div>
                <p id="modalDescription" class="modal-description"></p>

                <div class="modal-actions">
                    <button class="btn-book" onclick="toggleBookingForm()">Book Now</button>
                </div>

                <form id="bookingForm" action="save_booking.php" method="POST">
                    <h3>Booking Details</h3>
                    
                    <input type="hidden" id="productId" name="product_id">
                    
                    <div class="form-group-row">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="name" required placeholder="Your full name">
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" required placeholder="your@email.com">
                        </div>
                    </div>

                    <div class="form-group-row">
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="tel" name="phone" required placeholder="+94 XX XXX XXXX">
                        </div>
                        <div class="form-group">
                            <label>Event Date</label>
                            <input type="date" name="date" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Address</label>
                        <input type="text" name="address" required placeholder="Your address">
                    </div>

                    <button type="submit" class="btn-submit" name="confirm">Confirm Booking</button>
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
            document.getElementById('modalPrice').textContent = price;
            document.getElementById('modalDescription').textContent = desc;
            document.getElementById('bookingForm').classList.remove('show');

            document.getElementById('modal').classList.add('show');
        }

        function closeModal() {
            document.getElementById('modal').classList.remove('show');
        }

        function toggleBookingForm() {
            const form = document.getElementById('bookingForm');
            form.classList.toggle('show');
        }

        // ==================== SEARCH FILTER ====================
        function filterGallery() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const cards = document.querySelectorAll('.gallery-card');
            let visibleCount = 0;

            cards.forEach(card => {
                const title = card.querySelector('h3').textContent.toLowerCase();
                const isVisible = title.includes(searchTerm);
                
                card.style.display = isVisible ? '' : 'none';
                if (isVisible) visibleCount++;
            });
        }

        // ==================== FORM SUBMISSION ====================
        document.getElementById('bookingForm').addEventListener('submit', function(e) {
            e.preventDefault();
            // Form will submit to save_booking.php
            this.submit();
        });

        // ==================== MODAL CLOSE ON OUTSIDE CLICK ====================
        document.getElementById('modal').addEventListener('click', (e) => {
            if (e.target === document.getElementById('modal')) {
                closeModal();
            }
        });

        // ==================== MOBILE MENU CLOSE ====================
        document.querySelectorAll('nav a').forEach(link => {
            link.addEventListener('click', () => {
                document.getElementById('menu-toggle').checked = false;
            });
        });

        // ==================== CHECK FOR QUERY MESSAGES ====================
        window.addEventListener('load', () => {
            const params = new URLSearchParams(window.location.search);
            if (params.has('success')) {
                const message = params.get('success');
                showAlert('success', message);
            }
            if (params.has('error')) {
                const message = params.get('error');
                showAlert('error', message);
            }
        });

        function showAlert(type, message) {
            const alertElement = type === 'success' 
                ? document.getElementById('successAlert') 
                : document.getElementById('errorAlert');
            
            alertElement.textContent = message;
            alertElement.classList.add('show');
            
            setTimeout(() => {
                alertElement.classList.remove('show');
            }, 5000);
        }
    </script>
</body>
</html>
