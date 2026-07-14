<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

$design_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($design_id <= 0) {
    header("Location: manage_gallery.php?error=Invalid design ID");
    exit();
}

// Get design data
$query = "SELECT * FROM designs WHERE id = $design_id";
$result = mysqli_query($conn, $query);

if (!$result || mysqli_num_rows($result) == 0) {
    header("Location: manage_gallery.php?error=Design not found");
    exit();
}

$design = mysqli_fetch_assoc($result);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $sub_category = mysqli_real_escape_string($conn, $_POST['sub_category']);
    $price = (float)$_POST['price'];
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    
    $image_update = '';
    
    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $target_dir = "../uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $new_filename = time() . '_' . uniqid() . '.' . $file_extension;
        $target_file = $target_dir . $new_filename;
        
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($file_extension, $allowed_types)) {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                // Delete old image
                $old_image_query = "SELECT image_path FROM designs WHERE id = $design_id";
                $old_result = mysqli_query($conn, $old_image_query);
                $old_row = mysqli_fetch_assoc($old_result);
                if ($old_row && !empty($old_row['image_path'])) {
                    $old_path = "../uploads/" . $old_row['image_path'];
                    if (file_exists($old_path)) {
                        unlink($old_path);
                    }
                }
                $image_update = ", image_path = '$new_filename'";
            }
        }
    }
    
    $update_query = "UPDATE designs SET 
                    title = '$title',
                    category = '$category',
                    sub_category = '$sub_category',
                    price = '$price',
                    description = '$description'
                    $image_update
                    WHERE id = $design_id";
    
    if (mysqli_query($conn, $update_query)) {
        header("Location: manage_gallery.php?success=Design updated successfully");
        exit();
    } else {
        $error = "Failed to update design: " . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Design | Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --bg-primary: #f5f6fa;
            --bg-secondary: #ffffff;
            --text-primary: #2c3e50;
            --text-secondary: #7f8c8d;
            --border-color: rgba(0,0,0,0.06);
            --shadow: rgba(0,0,0,0.06);
            --purple: #6c5ce7;
            --purple-light: #a29bfe;
            --gold: #f9ca24;
            --radius: 12px;
            --transition: all 0.3s ease;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            padding: 40px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .container {
            background: var(--bg-secondary);
            padding: 40px;
            border-radius: var(--radius);
            max-width: 700px;
            width: 100%;
            box-shadow: 0 4px 20px var(--shadow);
            border: 1px solid var(--border-color);
        }
        h1 {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            margin-bottom: 8px;
            color: var(--text-primary);
        }
        h1 i { color: var(--gold); }
        .subtitle {
            color: var(--text-secondary);
            font-size: 14px;
            margin-bottom: 24px;
        }
        .form-group {
            margin-bottom: 16px;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 13px;
            margin-bottom: 6px;
            color: var(--text-primary);
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
            transition: var(--transition);
            background: var(--bg-primary);
            color: var(--text-primary);
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--purple);
            box-shadow: 0 0 0 4px rgba(108, 92, 231, 0.1);
        }
        .form-group .current-image {
            max-width: 200px;
            max-height: 200px;
            border-radius: 8px;
            border: 2px solid var(--border-color);
            padding: 4px;
            background: var(--bg-primary);
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .btn-group {
            display: flex;
            gap: 12px;
            margin-top: 20px;
        }
        .btn-save {
            padding: 12px 28px;
            background: linear-gradient(135deg, var(--purple), var(--purple-light));
            color: #fff;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: var(--transition);
            font-family: 'Poppins', sans-serif;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(108, 92, 231, 0.3);
        }
        .btn-cancel {
            padding: 12px 28px;
            background: var(--bg-primary);
            color: var(--text-secondary);
            border: 2px solid var(--border-color);
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: var(--transition);
            font-family: 'Poppins', sans-serif;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-cancel:hover {
            background: var(--border-color);
        }
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 14px;
        }
        .alert-error {
            background: #f8d7da;
            border-left: 4px solid #dc3545;
            color: #721c24;
        }
        @media (max-width: 768px) {
            body { padding: 20px; }
            .container { padding: 24px; }
            .form-row { grid-template-columns: 1fr; }
            .btn-group { flex-direction: column; }
            .btn-save, .btn-cancel { justify-content: center; }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-edit"></i> Edit Design</h1>
        <p class="subtitle">Update design details</p>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Title *</label>
                <input type="text" name="title" value="<?php echo htmlspecialchars($design['title']); ?>" required>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category" required>
                        <option value="Bridal" <?php echo $design['category'] == 'Bridal' ? 'selected' : ''; ?>>Bridal</option>
                        <option value="Groom" <?php echo $design['category'] == 'Groom' ? 'selected' : ''; ?>>Groom</option>
                        <option value="Decoration" <?php echo $design['category'] == 'Decoration' ? 'selected' : ''; ?>>Decoration</option>
                        <option value="Jewelry" <?php echo $design['category'] == 'Jewelry' ? 'selected' : ''; ?>>Jewelry</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Sub Category (Optional)</label>
                    <input type="text" name="sub_category" value="<?php echo htmlspecialchars($design['sub_category'] ?? ''); ?>" placeholder="e.g. Bridal Gown">
                </div>
            </div>
            
            <div class="form-group">
                <label>Price (LKR) *</label>
                <input type="number" name="price" value="<?php echo $design['price']; ?>" required step="0.01">
            </div>
            
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="4"><?php echo htmlspecialchars($design['description'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Current Image</label>
                <?php if (!empty($design['image_path'])): ?>
                    <img src="../uploads/<?php echo htmlspecialchars($design['image_path']); ?>" alt="Current Image" class="current-image">
                <?php else: ?>
                    <p style="color:var(--text-secondary);font-size:13px;">No image uploaded</p>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label>Upload New Image (Optional)</label>
                <input type="file" name="image" accept="image/*">
                <small style="color:var(--text-secondary);font-size:12px;">Leave empty to keep current image</small>
            </div>
            
            <div class="btn-group">
                <button type="submit" class="btn-save">
                    <i class="fas fa-save"></i> Update Design
                </button>
                <a href="manage_gallery.php" class="btn-cancel">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</body>
</html>