<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    exit();
}

$session_id = isset($_GET['session_id']) ? intval($_GET['session_id']) : 0;

if (!$session_id) {
    exit();
}

// Get session info
$stmt = $conn->prepare("SELECT bot_id FROM ai_chat_sessions WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $session_id, $_SESSION['user_id']);
$stmt->execute();
$session = $stmt->get_result()->fetch_assoc();

if (!$session) {
    exit();
}
$stmt->close();

// Get bot info
$stmt = $conn->prepare("SELECT bot_name FROM ai_bots WHERE id = ?");
$stmt->bind_param("i", $session['bot_id']);
$stmt->execute();
$bot = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get messages
$stmt = $conn->prepare("SELECT * FROM ai_messages WHERE session_id = ? ORDER BY created_at ASC");
$stmt->bind_param("i", $session_id);
$stmt->execute();
$messages = $stmt->get_result();

if ($messages->num_rows == 0) {
    echo '<div class="empty-chat">
            <p>✨ Start a conversation!</p>
            <p style="font-size: 14px; margin-top: 10px;">Practice your conversation skills anonymously 🤖</p>
          </div>';
} else {
    while($message = $messages->fetch_assoc()) {
        ?>
        <div class="message <?php echo $message['sender']; ?>">
            <div class="message-bubble">
                <div class="message-name">
                    <?php if($message['sender'] == 'user'): ?>
                        You
                    <?php else: ?>
                        🤖 <?php echo htmlspecialchars($bot['bot_name']); ?>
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