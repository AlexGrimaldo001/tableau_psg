<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['count' => 0]);
    exit();
}

try {
    $notifications = getNotifications($pdo, $_SESSION['user_id'], 5);
    $unread_count = 0;
    
    foreach ($notifications as $notification) {
        if (!$notification['is_read']) {
            $unread_count++;
        }
    }
    
    echo json_encode(['count' => $unread_count]);
} catch (Exception $e) {
    echo json_encode(['count' => 0]);
}
?>