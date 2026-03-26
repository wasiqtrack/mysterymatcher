<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) exit();

$user_id = $_SESSION['user_id'];
$match_id = isset($_GET['match_id']) ? intval($_GET['match_id']) : 0;

$stmt = $conn->prepare("
    SELECT m.*, 
           p.anonymous_name as sender_name,
           CASE 
               WHEN m.sender_id = ? THEN 'current' 
               ELSE 'other' 
           END as sender_type,
           CASE 
               WHEN m.read_at IS NOT NULL THEN 'read'
               WHEN m.delivered_at IS NOT NULL THEN 'delivered'
               ELSE 'sent'
           END as status
    FROM messages m
    JOIN profiles p ON m.sender_id = p.user_id
    WHERE m.match_id = ?
    ORDER BY m.created_at ASC
");
$stmt->bind_param("ii", $user_id, $match_id);
$stmt->execute();
$messages = $stmt->get_result();

if ($messages->num_rows == 0) {
    echo '<div style="text-align:center; padding:60px; color:#666;">
            <p>💬 No messages yet</p>
            <p style="font-size:13px; margin-top:8px;">Start the conversation!</p>
          </div>';
} else {
    while($message = $messages->fetch_assoc()) {
        ?>
        <div class="message <?php echo $message['sender_type']; ?>">
            <div class="message-bubble">
                <?php if($message['sender_type'] == 'other'): ?>
                    <div class="message-sender">🦋 <?php echo htmlspecialchars($message['sender_name']); ?></div>
                <?php endif; ?>
                <div class="message-text"><?php echo htmlspecialchars($message['message']); ?></div>
                <div class="message-time">
                    <?php echo date('h:i A', strtotime($message['created_at'])); ?>
                    <?php if($message['sender_type'] == 'current'): ?>
                        <span class="message-status status-<?php echo $message['status']; ?>">
                            <?php if($message['status'] == 'read'): ?>✓✓<?php elseif($message['status'] == 'delivered'): ?>✓✓<?php else: ?>✓<?php endif; ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }
}
?>