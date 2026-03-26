<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    exit();
}

$user_id = $_SESSION['user_id'];
$match_id = isset($_GET['match_id']) ? intval($_GET['match_id']) : 0;

$stmt = $conn->prepare("
    SELECT m.*, 
           CASE 
               WHEN m.sender_id = ? THEN 'current' 
               ELSE 'other' 
           END as sender_type,
           p.anonymous_name
    FROM messages m
    JOIN profiles p ON m.sender_id = p.user_id
    WHERE m.match_id = ?
    ORDER BY m.created_at ASC
");
$stmt->bind_param("ii", $user_id, $match_id);
$stmt->execute();
$messages = $stmt->get_result();

if ($messages->num_rows == 0) {
    echo '<div class="empty-chat">
            <p>✨ No messages yet</p>
            <p style="font-size: 14px; margin-top: 10px;">Start the conversation anonymously!</p>
          </div>';
} else {
    while($message = $messages->fetch_assoc()) {
        ?>
        <div class="message <?php echo $message['sender_type']; ?>">
            <div class="message-bubble">
                <div class="message-name">
                    <?php if($message['sender_type'] == 'other'): ?>
                        🦋 <?php echo htmlspecialchars($message['anonymous_name']); ?>
                    <?php else: ?>
                        You
                    <?php endif; ?>
                </div>
                <div class="message-text"><?php echo htmlspecialchars($message['message']); ?></div>
                <div class="message-time">
                    <?php echo date('H:i', strtotime($message['created_at'])); ?>
                </div>
            </div>
        </div>
        <?php
    }
}
?>