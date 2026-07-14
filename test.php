<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h2 style='color:green;'>✅ Form submitted!</h2>";
    echo "<pre>";
    print_r($_POST);
    print_r($_FILES);
    echo "</pre>";
    exit();
}
?>
<!DOCTYPE html>
<html>
<head><title>Test</title></head>
<body>
    <form action="" method="POST" enctype="multipart/form-data">
        <input type="text" name="title" placeholder="Title">
        <input type="file" name="image">
        <button type="submit" name="submit">Submit</button>
    </form>
</body>
</html>