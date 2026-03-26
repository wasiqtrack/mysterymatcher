<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    exit();
}

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$notifications = $stmt->get_result();
$stmt->close();

if ($notifications->num_rows == 0) {
    echo '<div class="empty-notifications">
            <p>✨ No notifications yet</p>
            <p style="font-size: 12px; margin-top: 5px;">When you get matches or messages, they\'ll appear here!</p>
          </div>';
} else {
    while($notif = $notifications->fetch_assoc()) {
        ?>
        <a href="<?php echo $notif['link'] ?? '#'; ?>" class="notification-item">
            <div class="notification-content">
                <span class="notification-type <?php echo $notif['type']; ?>">
                    <?php 
                    switch($notif['type']) {
                        case 'match': echo '✨ New Match'; break;
                        case 'message': echo '💬 New Message'; break;
                        case 'reveal_request': echo '🔓 Reveal Request'; break;
                        case 'reveal_accepted': echo '✓ Reveal Accepted'; break;
                        default: echo '📢 Update';
                    }
                    ?>
                </span>
                <span class="notification-text"><?php echo htmlspecialchars($notif['content']); ?></span>
            </div>
            <div class="notification-time">
                <?php 
                $time = strtotime($notif['created_at']);
                $diff = time() - $time;
                if ($diff < 60) echo 'Just now';
                elseif ($diff < 3600) echo floor($diff / 60) . 'm ago';
                elseif ($diff < 86400) echo floor($diff / 3600) . 'h ago';
                else echo date('M d', $time);
                ?>
            </div>
        </a>
        <?php
    }
}
?>