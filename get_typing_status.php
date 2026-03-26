<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['is_typing' => false]);
    exit();
}

$user_id = $_SESSION['user_id'];
$match_id = isset($_GET['match_id']) ? intval($_GET['match_id']) : 0;

$stmt = $conn->prepare("
    SELECT ts.is_typing, p.anonymous_name 
    FROM typing_status ts
    JOIN profiles p ON ts.user_id = p.user_id
    WHERE ts.match_id = ? AND ts.user_id != ? AND ts.is_typing = 1
");
$stmt->bind_param("ii", $match_id, $user_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$stmt->close();

echo json_encode([
    'is_typing' => $result ? true : false,
    'anonymous_name' => $result['anonymous_name'] ?? null
]);
?>