<?php
// Database connection එක සම්බන්ධ කිරීම
include 'db_connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Form එකෙන් එන දත්ත ලබා ගැනීම
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $comment = mysqli_real_escape_string($conn, $_POST['comment']);

    // දත්ත Database එකට ඇතුළත් කිරීමේ SQL එක
    $sql = "INSERT INTO testimonials (name, comment, status) VALUES ('$name', '$comment', 'pending')";

    if ($conn->query($sql) === TRUE) {
        // සාර්ථක නම් Alert එකක් පෙන්වා නැවත About Us පිටුවට යැවීම
        echo "<script>
                alert('Thank you for your valuable feedback! It will be reviewed by our team.');
                window.location.href = 'about.php';
              </script>";
    } else {
        // දෝෂයක් ඇත්නම් එය පෙන්වීම
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
}
?>