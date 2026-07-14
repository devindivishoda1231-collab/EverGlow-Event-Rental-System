<?php
session_start();
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$user = $data['user'] ?? 'Guest';
$message = $data['message'] ?? '';

if (empty($message)) {
    echo json_encode(['success' => false]);
    exit();
}

// Log to file
$log_entry = date('Y-m-d H:i:s') . " | User: $user | Message: $message\n";
file_put_contents('chat_log.txt', $log_entry, FILE_APPEND);

echo json_encode(['success' => true]);
?>