<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

$target_user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

$stmt = $conn->prepare("SELECT is_online, last_seen FROM users WHERE id = ?");
$stmt->bind_param("i", $target_user_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$stmt->close();

echo json_encode([
    'is_online' => $result['is_online'] ?? false,
    'last_seen' => $result['last_seen'] ? date('h:i A', strtotime($result['last_seen'])) : 'recently'
]);
?>