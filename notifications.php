<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get unread count
$stmt = $conn->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$unread_result = $stmt->get_result()->fetch_assoc();
$unread_count = $unread_result['unread_count'];
$stmt->close();

// Get all notifications
$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$notifications = $stmt->get_result();
$stmt->close();

// Mark all as read
$stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->close();

// Return JSON for AJAX request
if (isset($_GET['ajax'])) {
    $notif_list = [];
    while($notif = $notifications->fetch_assoc()) {
        $notif_list[] = $notif;
    }
    echo json_encode([
        'unread_count' => $unread_count,
        'notifications' => $notif_list
    ]);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Mystery Match</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background: #0a0a0a;
            min-height: 100vh;
        }
        
        .navbar {
            background: #000000;
            padding: 12px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #ff69b4;
        }
        
        .logo {
            font-size: 20px;
            font-weight: bold;
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .nav-links a {
            color: #fff;
            text-decoration: none;
            margin-left: 20px;
            transition: color 0.3s;
            font-size: 14px;
        }
        
        .nav-links a:hover {
            color: #ff69b4;
        }
        
        .container {
            max-width: 800px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .notifications-header {
            margin-bottom: 30px;
        }
        
        .notifications-header h1 {
            color: #ff69b4;
            font-size: 28px;
        }
        
        .notifications-header p {
            color: #666;
            margin-top: 8px;
        }
        
        .notification-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .notification-item {
            background: #000000;
            border: 1px solid #ff69b4;
            border-radius: 12px;
            padding: 16px 20px;
            transition: transform 0.2s;
            text-decoration: none;
            display: block;
        }
        
        .notification-item:hover {
            transform: translateX(5px);
            background: #1a1a1a;
        }
        
        .notification-type {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        .notification-type.match {
            background: #ff69b4;
            color: #000;
        }
        
        .notification-type.message {
            background: #4caf50;
            color: #fff;
        }
        
        .notification-type.reveal_request {
            background: #ff9800;
            color: #000;
        }
        
        .notification-type.reveal_accepted {
            background: #9c27b0;
            color: #fff;
        }
        
        .notification-content {
            color: #fff;
            font-size: 14px;
            margin-bottom: 8px;
        }
        
        .notification-time {
            color: #666;
            font-size: 11px;
        }
        
        .empty-notifications {
            text-align: center;
            padding: 60px;
            background: #000000;
            border: 1px solid #ff69b4;
            border-radius: 12px;
        }
        
        .empty-notifications p {
            color: #666;
            font-size: 16px;
        }
        
        .back-button {
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            color: white;
            border: none;
            padding: 10px 24px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="logo">🔮 Mystery Match</div>
        <div class="nav-links">
            <a href="dashboard.php">Home</a>
            <a href="match.php">Matches</a>
            <a href="ai_chat.php">AI Practice</a>
            <a href="preferences.php">Preferences</a>
            <a href="chat.php">Messages</a>
            <a href="notifications.php">🔔</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <div class="notifications-header">
            <h1>🔔 Notifications</h1>
            <p>Stay updated with matches and messages</p>
        </div>
        
        <div class="notification-list">
            <?php if($notifications->num_rows > 0): ?>
                <?php while($notif = $notifications->fetch_assoc()): ?>
                    <a href="<?php echo $notif['link'] ?? '#'; ?>" class="notification-item">
                        <span class="notification-type <?php echo $notif['type']; ?>">
                            <?php 
                            switch($notif['type']) {
                                case 'match':
                                    echo '✨ New Match';
                                    break;
                                case 'message':
                                    echo '💬 New Message';
                                    break;
                                case 'reveal_request':
                                    echo '🔓 Reveal Request';
                                    break;
                                case 'reveal_accepted':
                                    echo '✓ Reveal Accepted';
                                    break;
                            }
                            ?>
                        </span>
                        <div class="notification-content"><?php echo htmlspecialchars($notif['content']); ?></div>
                        <div class="notification-time">
                            <?php 
                            $time = strtotime($notif['created_at']);
                            $now = time();
                            $diff = $now - $time;
                            
                            if ($diff < 60) {
                                echo 'Just now';
                            } elseif ($diff < 3600) {
                                echo floor($diff / 60) . ' minutes ago';
                            } elseif ($diff < 86400) {
                                echo floor($diff / 3600) . ' hours ago';
                            } else {
                                echo date('M d, H:i', $time);
                            }
                            ?>
                        </div>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-notifications">
                    <p>✨ No notifications yet</p>
                    <p style="font-size: 12px; margin-top: 8px;">When you get matches or messages, they'll appear here!</p>
                </div>
            <?php endif; ?>
        </div>
        
        <a href="dashboard.php" class="back-button">← Back to Dashboard</a>
    </div>
</body>
</html>