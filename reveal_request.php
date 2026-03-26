<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['user_id'];
$target_user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;

if (!$target_user_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid user']);
    exit();
}

// Get match ID
$stmt = $conn->prepare("SELECT id FROM anonymous_matches 
                        WHERE (user1_id = ? AND user2_id = ?) 
                        OR (user1_id = ? AND user2_id = ?)");
$stmt->bind_param("iiii", $user_id, $target_user_id, $target_user_id, $user_id);
$stmt->execute();
$match = $stmt->get_result()->fetch_assoc();

if (!$match) {
    echo json_encode(['success' => false, 'error' => 'No match found']);
    exit();
}
$stmt->close();

$match_id = $match['id'];

// Check if reveal request already exists
$stmt = $conn->prepare("SELECT * FROM reveal_requests WHERE match_id = ? AND requester_id = ?");
$stmt->bind_param("ii", $match_id, $user_id);
$stmt->execute();
$existing = $stmt->get_result();

if ($existing->num_rows > 0) {
    echo json_encode(['success' => false, 'error' => 'Request already sent']);
    exit();
}
$stmt->close();

// Create reveal request
$stmt = $conn->prepare("INSERT INTO reveal_requests (match_id, requester_id, status) VALUES (?, ?, 'pending')");
$stmt->bind_param("ii", $match_id, $user_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
$stmt->close();
?>