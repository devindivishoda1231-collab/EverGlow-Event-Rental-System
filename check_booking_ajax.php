<?php
$conn = mysqli_connect("localhost", "root", "", "everglow_db");
$msg = isset($_GET['msg']) ? strtolower($_GET['msg']) : '';

// 1. "Booking පරීක්ෂා කරන්න" හෝ ID/දිනය තිබේ නම්
if (preg_match('/\d{4}.\d{2}.\d{2}/', $msg, $date_match) && preg_match('/id(\d+)/', $msg, $id_match)) {
    $date = $date_match[0];
    $id_number = $id_match[1];
    
    $sql = "SELECT * FROM bookings WHERE item_name = '$id_number' AND event_date = '$date'";
    $result = mysqli_query($conn, $sql);
    
    if (mysqli_num_rows($result) > 0) {
        echo "කණගාටුයි, $date දින $id_number අංකය දැනටමත් Booking කර ඇත.";
    } else {
        echo "සුභ ආරංචියක්! $date දින $id_number අංකය වෙන් කර ගත හැක. <br><br>
              <a href='confirm_booking.php?id=$id_number&date=$date' style='color:#f4d03f; font-weight:bold;'>දැන්ම වෙන් කරවා ගන්න</a>";
    }
}
// 2. බොත්තම් වලට අදාළ වචන (Keywords) හඳුනා ගැනීම
elseif (strpos($msg, 'ලිපිනය') !== false || strpos($msg, 'ස්ථානය') !== false) {
    echo "අපගේ ස්ටූඩියෝව පිහිටා ඇත්තේ: <b>අංක 123, ප්‍රධාන වීදිය, කොළඹ.</b>";
}
elseif (strpos($msg, 'මිල') !== false || strpos($msg, 'පැකේජ') !== false) {
    echo "අපගේ ඇඳුම් පැකේජ රු. 10,000 සිට ආරම්භ වේ. වැඩි විස්තර අපගේ Pricing පිටුවෙන් බලන්න.";
}
elseif (strpos($msg, 'මෝස්තර') !== false) {
    echo "අපගේ අලුත්ම මෝස්තර මෙතැනින් බලන්න: <a href='gallery.php' style='color:#f4d03f;'>Gallery වෙත යන්න</a>";
}
// 3. වෙනත් ඕනෑම දෙයක් සඳහා
else {
    echo "සමාවන්න, මට එය තේරුණේ නැත. උදා: '2026.07.05 id5 booking ද?' ලෙස විමසන්න.";
}
?>