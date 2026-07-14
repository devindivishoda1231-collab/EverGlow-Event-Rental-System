<?php
$conn = mysqli_connect("localhost", "root", "", "everglow_db");

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. පෝරමයෙන් ලැබෙන දත්ත
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $sub_category = mysqli_real_escape_string($conn, $_POST['sub_category']);
    $price = mysqli_real_escape_string($conn, $_POST['price']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $style_tag = mysqli_real_escape_string($conn, $_POST['style_tag']);
    // 2. පින්තූරය upload කිරීම
    $imageName = time() . '_' . $_FILES['image']['name'];
    $targetDir = "uploads/";
    $targetFilePath = $targetDir . $imageName;

    if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFilePath)) {
        
        // 3. DATABASE එකට දත්ත යැවීම (ඔබේ ටේබල් එකේ තියෙන තීරු පිළිවෙලටම)
      $sql = "INSERT INTO designs (image_path, title, category, sub_category, price, description, style_tag, upload_date, created_at, updated_at) 
        VALUES ('$imageName', '$title', '$category', '$sub_category', '$price', '$description', '$style_tag', NOW(), NOW(), NOW())";

        if (mysqli_query($conn, $sql)) {
            // සාර්ථකයි!
            echo "සාර්ථකව දත්ත ඇතුළත් විය! <a href='admin_dashboard.php'>Back to Dashboard</a>";
        } else {
            // දෝෂයක් තියෙනවා නම් ඒක පෙන්වන්න
            echo "SQL Error: " . mysqli_error($conn);
        }
    } else {
        echo "පින්තූරය upload කිරීමට නොහැකි විය. Folder එකේ permissions පරීක්ෂා කරන්න.";
    }
}
?>