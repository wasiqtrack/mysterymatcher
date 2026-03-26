<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['total_unread' => 0, 'chats' => []]);
    exit();
}

$user_id = $_SESSION['user_id'];

// Get all matches with unread counts
$stmt = $conn->prepare("
    SELECT 
        am.id as match_id,
        CASE 
            WHEN am.user1_id = ? THEN p2.anonymous_name
            ELSE p1.anonymous_name
        END as anonymous_name,
        CASE 
            WHEN am.user1_id = ? THEN p2.user_id
            ELSE p1.user_id
        END as matched_user_id,
        (SELECT COUNT(*) FROM messages WHERE match_id = am.id AND sender_id != ? AND is_read = 0) as unread_count
    FROM anonymous_matches am
    JOIN profiles p1 ON am.user1_id = p1.user_id
    JOIN profiles p2 ON am.user2_id = p2.user_id
    WHERE (am.user1_id = ? OR am.user2_id = ?)
    AND am.status = 'accepted'
");

$stmt->bind_param("iiiii", $user_id, $user_id, $user_id, $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

$chats = [];
$total_unread = 0;

while ($row = $result->fetch_assoc()) {
    $chats[] = [
        'match_id' => $row['match_id'],
        'anonymous_name' => $row['anonymous_name'],
        'matched_user_id' => $row['matched_user_id'],
        'unread_count' => intval($row['unread_count'])
    ];
    $total_unread += intval($row['unread_count']);
}

$stmt->close();

echo json_encode([
    'total_unread' => $total_unread,
    'chats' => $chats
]);
?>