<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Update user's online status
$stmt = $conn->prepare("UPDATE users SET last_seen = NOW(), is_online = 1 WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->close();

// Get current user's profile
$stmt = $conn->prepare("SELECT * FROM profiles WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$current_user = $stmt->get_result()->fetch_assoc();

if (!$current_user) {
    header("Location: profile_setup.php");
    exit();
}
$stmt->close();

// Get match ID from URL
$match_user_id = isset($_GET['user']) ? intval($_GET['user']) : 0;
$match_anonymous_name = isset($_GET['name']) ? $_GET['name'] : '';

if ($match_user_id > 0) {
    // Get match details
    $stmt = $conn->prepare("SELECT * FROM profiles WHERE user_id = ?");
    $stmt->bind_param("i", $match_user_id);
    $stmt->execute();
    $match_user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$match_user) {
        die("User not found");
    }
    
    // Get or create match record
    $stmt = $conn->prepare("SELECT id, is_revealed FROM anonymous_matches 
                           WHERE (user1_id = ? AND user2_id = ?) 
                           OR (user1_id = ? AND user2_id = ?)");
    $stmt->bind_param("iiii", $user_id, $match_user_id, $match_user_id, $user_id);
    $stmt->execute();
    $match_record = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$match_record) {
        // Create new match
        $stmt = $conn->prepare("INSERT INTO anonymous_matches (user1_id, user2_id, match_score, status) VALUES (?, ?, 100, 'accepted')");
        $stmt->bind_param("ii", $user_id, $match_user_id);
        $stmt->execute();
        $match_id = $stmt->insert_id;
        $is_revealed = false;
        $stmt->close();
    } else {
        $match_id = $match_record['id'];
        $is_revealed = $match_record['is_revealed'];
    }
}

// Handle typing indicator
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['typing']) && isset($_POST['match_id'])) {
    $is_typing = $_POST['typing'] == 'true' ? 1 : 0;
    $match_id = intval($_POST['match_id']);
    
    $stmt = $conn->prepare("INSERT INTO typing_status (match_id, user_id, is_typing) VALUES (?, ?, ?) 
                            ON DUPLICATE KEY UPDATE is_typing = ?, updated_at = NOW()");
    $stmt->bind_param("iiii", $match_id, $user_id, $is_typing, $is_typing);
    $stmt->execute();
    $stmt->close();
    
    echo json_encode(['success' => true]);
    exit();
}

// Handle message sending
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['message']) && isset($_POST['match_id'])) {
    $message = trim($_POST['message']);
    $match_id = intval($_POST['match_id']);
    
    if (!empty($message)) {
        $stmt = $conn->prepare("INSERT INTO messages (match_id, sender_id, message, is_read, delivered_at) VALUES (?, ?, ?, 0, NOW())");
        $stmt->bind_param("iis", $match_id, $user_id, $message);
        $stmt->execute();
        $message_id = $stmt->insert_id;
        $stmt->close();
        
        // Get the other user ID
        $stmt = $conn->prepare("SELECT user1_id, user2_id FROM anonymous_matches WHERE id = ?");
        $stmt->bind_param("i", $match_id);
        $stmt->execute();
        $match = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        $other_user_id = ($match['user1_id'] == $user_id) ? $match['user2_id'] : $match['user1_id'];
        
        // Send notification
        if (file_exists('create_notification.php')) {
            require_once 'create_notification.php';
            $message_content = "💬 New message from " . $current_user['anonymous_name'];
            $message_link = "chat.php?user=" . $user_id . "&name=" . urlencode($current_user['anonymous_name']);
            createNotification($conn, $other_user_id, 'message', $message_content, $message_link);
        }
        
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            echo json_encode(['success' => true, 'message_id' => $message_id]);
            exit();
        }
    }
}

// Mark messages as read when viewing chat
if (isset($match_id)) {
    $stmt = $conn->prepare("UPDATE messages SET is_read = 1, read_at = NOW() WHERE match_id = ? AND sender_id != ? AND is_read = 0");
    $stmt->bind_param("ii", $match_id, $user_id);
    $stmt->execute();
    $stmt->close();
}

// Get messages
$messages = [];
if (isset($match_id)) {
    $stmt = $conn->prepare("
        SELECT m.*, 
               p.anonymous_name as sender_name,
               p.user_id as sender_user_id,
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
    $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Get typing status
$typing_user = null;
if (isset($match_id)) {
    $stmt = $conn->prepare("
        SELECT ts.is_typing, p.anonymous_name 
        FROM typing_status ts
        JOIN profiles p ON ts.user_id = p.user_id
        WHERE ts.match_id = ? AND ts.user_id != ? AND ts.is_typing = 1
    ");
    $stmt->bind_param("ii", $match_id, $user_id);
    $stmt->execute();
    $typing = $stmt->get_result()->fetch_assoc();
    if ($typing) {
        $typing_user = $typing['anonymous_name'];
    }
    $stmt->close();
}

// Get online status of match
$match_online = false;
$last_seen = null;
if (isset($match_user_id)) {
    $stmt = $conn->prepare("SELECT is_online, last_seen FROM users WHERE id = ?");
    $stmt->bind_param("i", $match_user_id);
    $stmt->execute();
    $match_status = $stmt->get_result()->fetch_assoc();
    $match_online = $match_status['is_online'] ?? false;
    $last_seen = $match_status['last_seen'] ?? null;
    $stmt->close();
}

// Get all matches for sidebar - FIXED: 6 placeholders for 6 parameters
$stmt = $conn->prepare("
    SELECT DISTINCT 
        am.id as match_id,
        CASE 
            WHEN am.user1_id = ? THEN p2.anonymous_name
            ELSE p1.anonymous_name
        END as anonymous_name,
        CASE 
            WHEN am.user1_id = ? THEN p2.user_id
            ELSE p1.user_id
        END as matched_user_id,
        am.is_revealed,
        (SELECT message FROM messages WHERE match_id = am.id ORDER BY created_at DESC LIMIT 1) as last_message,
        (SELECT created_at FROM messages WHERE match_id = am.id ORDER BY created_at DESC LIMIT 1) as last_message_time,
        (SELECT COUNT(*) FROM messages WHERE match_id = am.id AND sender_id != ? AND is_read = 0) as unread_count,
        (SELECT is_online FROM users WHERE id = (CASE WHEN am.user1_id = ? THEN am.user2_id ELSE am.user1_id END)) as is_online
    FROM anonymous_matches am
    JOIN profiles p1 ON am.user1_id = p1.user_id
    JOIN profiles p2 ON am.user2_id = p2.user_id
    WHERE (am.user1_id = ? OR am.user2_id = ?)
    AND am.status = 'accepted'
    ORDER BY last_message_time DESC
");

// Count placeholders:
// 1. First ? in CASE WHEN am.user1_id = ?
// 2. Second ? in second CASE WHEN am.user1_id = ?
// 3. Third ? in unread_count subquery (sender_id != ?)
// 4. Fourth ? in is_online subquery (CASE WHEN am.user1_id = ?)
// 5. Fifth ? in WHERE (am.user1_id = ?
// 6. Sixth ? in OR am.user2_id = ?)
// Total = 6 placeholders
$stmt->bind_param("iiiiii", $user_id, $user_id, $user_id, $user_id, $user_id, $user_id);
$stmt->execute();
$chats_result = $stmt->get_result();
$chats_array = [];
$total_unread = 0;
while ($chat = $chats_result->fetch_assoc()) {
    $total_unread += $chat['unread_count'];
    $chats_array[] = $chat;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anonymous Chat - Mystery Match</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background: #0a0a0a;
            height: 100vh;
            overflow: hidden;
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
        }
        .nav-links a {
            color: #fff;
            text-decoration: none;
            margin-left: 20px;
            font-size: 14px;
            transition: color 0.3s;
        }
        .nav-links a:hover { color: #ff69b4; }
        .chat-container {
            display: flex;
            height: calc(100vh - 60px);
            max-width: 1400px;
            margin: 0 auto;
            background: #0a0a0a;
        }
        .chat-sidebar {
            width: 360px;
            background: #000000;
            border-right: 1px solid #ff69b4;
            display: flex;
            flex-direction: column;
        }
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid #ff69b4;
        }
        .sidebar-header h3 { color: #ff69b4; font-size: 18px; }
        .search-container {
            padding: 15px 20px;
            border-bottom: 1px solid rgba(255,105,180,0.2);
        }
        .search-box {
            background: #1a1a1a;
            border-radius: 25px;
            padding: 8px 15px;
            display: flex;
            gap: 10px;
        }
        .search-input {
            background: transparent;
            border: none;
            color: #fff;
            width: 100%;
            outline: none;
        }
        .chat-list {
            flex: 1;
            overflow-y: auto;
        }
        .chat-item {
            padding: 15px 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            transition: background 0.2s;
        }
        .chat-item:hover { background: #1a1a1a; }
        .chat-item.active { background: rgba(255,105,180,0.1); border-left: 3px solid #ff69b4; }
        .chat-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            position: relative;
        }
        .online-dot {
            position: absolute;
            bottom: 2px;
            right: 2px;
            width: 12px;
            height: 12px;
            background: #4caf50;
            border-radius: 50%;
            border: 2px solid #000;
        }
        .chat-info { flex: 1; }
        .chat-name-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
        }
        .chat-name { font-weight: 600; color: #fff; }
        .chat-time { font-size: 11px; color: #666; }
        .chat-preview { font-size: 12px; color: #888; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .unread-badge {
            background: #ff69b4;
            color: #000;
            font-size: 11px;
            padding: 2px 6px;
            border-radius: 12px;
        }
        .chat-main { flex: 1; display: flex; flex-direction: column; }
        .chat-header {
            padding: 15px 25px;
            background: #000000;
            border-bottom: 1px solid #ff69b4;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .chat-header-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .header-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            position: relative;
        }
        .header-text h2 { color: #fff; font-size: 18px; }
        .header-text p { color: #888; font-size: 11px; }
        .online-status { color: #4caf50; }
        .typing-status { color: #ff69b4; font-size: 11px; margin-top: 2px; }
        .reveal-button {
            background: transparent;
            border: 1px solid #ff69b4;
            color: #ff69b4;
            padding: 8px 20px;
            border-radius: 25px;
            cursor: pointer;
        }
        .messages-area {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            background: #0a0a0a;
        }
        .message {
            margin-bottom: 15px;
            display: flex;
            animation: fadeIn 0.2s ease-out;
        }
        .message.current { justify-content: flex-end; }
        .message.other { justify-content: flex-start; }
        .message-bubble {
            max-width: 70%;
            padding: 10px 14px;
            border-radius: 18px;
        }
        .message.current .message-bubble {
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            color: white;
            border-bottom-right-radius: 4px;
        }
        .message.other .message-bubble {
            background: #1a1a1a;
            color: #fff;
            border: 1px solid #ff69b4;
            border-bottom-left-radius: 4px;
        }
        .message-sender { font-size: 11px; margin-bottom: 4px; color: #ff69b4; }
        .message-text { font-size: 14px; line-height: 1.4; }
        .message-time { font-size: 10px; margin-top: 4px; opacity: 0.6; text-align: right; }
        .message-status { margin-left: 5px; }
        .status-read { color: #ff69b4; }
        .input-area {
            padding: 15px 20px;
            background: #000000;
            border-top: 1px solid #ff69b4;
            display: flex;
            gap: 10px;
        }
        .message-input {
            flex: 1;
            padding: 12px 18px;
            border: 1px solid #ff69b4;
            border-radius: 25px;
            background: #1a1a1a;
            color: #fff;
            outline: none;
        }
        .send-button {
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 25px;
            cursor: pointer;
        }
        .typing-indicator {
            display: none;
            padding: 8px 15px;
            background: #1a1a1a;
            border-radius: 20px;
            width: fit-content;
            margin-bottom: 10px;
            margin-left: 20px;
        }
        .typing-indicator span {
            display: inline-block;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #ff69b4;
            margin: 0 2px;
            animation: typing 1.4s infinite;
        }
        @keyframes typing {
            0%, 60%, 100% { transform: translateY(0); opacity: 0.5; }
            30% { transform: translateY(-8px); opacity: 1; }
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: #1a1a1a; }
        ::-webkit-scrollbar-thumb { background: #ff69b4; border-radius: 3px; }
        .empty-state {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="logo">🔮 Mystery Match</div>
        <div class="nav-links">
            <a href="dashboard.php">Home</a>
            <a href="match.php">Swipe</a>
            <a href="preferences.php">Preferences</a>
            <a href="chat.php">Messages</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>
    
    <div class="chat-container">
        <div class="chat-sidebar">
            <div class="sidebar-header">
                <h3>💬 Chats</h3>
            </div>
            <div class="search-container">
                <div class="search-box">
                    <span>🔍</span>
                    <input type="text" class="search-input" placeholder="Search chats..." id="searchInput">
                </div>
            </div>
            <div class="chat-list" id="chatList">
                <?php foreach($chats_array as $chat): ?>
                    <a href="chat.php?user=<?php echo $chat['matched_user_id']; ?>&name=<?php echo urlencode($chat['anonymous_name']); ?>" 
                       class="chat-item <?php echo (isset($match_user_id) && $match_user_id == $chat['matched_user_id']) ? 'active' : ''; ?>">
                        <div class="chat-avatar">
                            🦋
                            <?php if($chat['is_online']): ?>
                                <div class="online-dot"></div>
                            <?php endif; ?>
                        </div>
                        <div class="chat-info">
                            <div class="chat-name-row">
                                <span class="chat-name"><?php echo htmlspecialchars($chat['anonymous_name']); ?></span>
                                <span class="chat-time"><?php echo $chat['last_message_time'] ? date('h:i A', strtotime($chat['last_message_time'])) : ''; ?></span>
                            </div>
                            <div class="chat-preview">
                                <?php echo htmlspecialchars(substr($chat['last_message'] ?? 'Start chatting!', 0, 40)); ?>
                            </div>
                        </div>
                        <?php if($chat['unread_count'] > 0): ?>
                            <span class="unread-badge"><?php echo $chat['unread_count']; ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="chat-main">
            <?php if(isset($match_user_id) && $match_user_id > 0): ?>
                <div class="chat-header">
                    <div class="chat-header-info">
                        <div class="header-avatar">
                            🦋
                            <?php if($match_online): ?>
                                <div class="online-dot"></div>
                            <?php endif; ?>
                        </div>
                        <div class="header-text">
                            <h2><?php echo htmlspecialchars($match_anonymous_name); ?></h2>
                            <p>
                                <?php if($match_online): ?>
                                    <span class="online-status">● Online</span>
                                <?php else: ?>
                                    ● Last seen <?php echo $last_seen ? date('h:i A', strtotime($last_seen)) : 'recently'; ?>
                                <?php endif; ?>
                            </p>
                            <div id="typingStatus" class="typing-status" style="display: none;"></div>
                        </div>
                    </div>
                    <?php if(!$is_revealed): ?>
                        <button class="reveal-button" onclick="requestReveal(<?php echo $match_user_id; ?>)">🔓 Request Reveal</button>
                    <?php else: ?>
                        <div style="background: #ff69b4; color: #000; padding: 8px 20px; border-radius: 25px;">✓ Identity Revealed</div>
                    <?php endif; ?>
                </div>
                
                <div class="messages-area" id="messagesArea">
                    <?php foreach($messages as $message): ?>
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
                    <?php endforeach; ?>
                </div>
                
                <div class="typing-indicator" id="typingIndicator">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
                
                <div class="input-area">
                    <input type="text" id="messageInput" class="message-input" placeholder="Type a message..." onkeypress="handleKeyPress(event)" onkeydown="handleTyping()">
                    <button class="send-button" onclick="sendMessage()">Send →</button>
                </div>
                <input type="hidden" id="matchId" value="<?php echo $match_id; ?>">
                <input type="hidden" id="matchUserId" value="<?php echo $match_user_id; ?>">
                
            <?php else: ?>
                <div class="empty-state">
                    <p style="font-size: 48px;">💬</p>
                    <p style="font-size: 18px; margin-top: 15px;">Select a chat to start messaging</p>
                    <p style="font-size: 12px; margin-top: 8px;">Real-time messages, read receipts, and typing indicators</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        const messagesArea = document.getElementById('messagesArea');
        const messageInput = document.getElementById('messageInput');
        const matchId = document.getElementById('matchId');
        const typingIndicator = document.getElementById('typingIndicator');
        const typingStatusDiv = document.getElementById('typingStatus');
        let lastMessageCount = <?php echo count($messages); ?>;
        let typingTimeout = null;
        let isTyping = false;
        
        function scrollToBottom() {
            if (messagesArea) messagesArea.scrollTop = messagesArea.scrollHeight;
        }
        scrollToBottom();
        
        function sendTyping(isTypingNow) {
            if (!matchId.value) return;
            fetch('chat.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'typing=' + (isTypingNow ? 'true' : 'false') + '&match_id=' + matchId.value
            });
        }
        
        function handleTyping() {
            if (!isTyping) {
                isTyping = true;
                sendTyping(true);
            }
            clearTimeout(typingTimeout);
            typingTimeout = setTimeout(() => {
                isTyping = false;
                sendTyping(false);
            }, 2000);
        }
        
        function sendMessage() {
            const message = messageInput.value.trim();
            if (!message) return;
            
            messageInput.value = '';
            scrollToBottom();
            
            fetch('chat.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
                body: 'message=' + encodeURIComponent(message) + '&match_id=' + matchId.value
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) loadMessages();
            });
            
            clearTimeout(typingTimeout);
            isTyping = false;
            sendTyping(false);
        }
        
        function loadMessages() {
            if (!matchId.value) return;
            fetch('get_messages_real.php?match_id=' + matchId.value)
                .then(response => response.text())
                .then(html => {
                    if (messagesArea) {
                        messagesArea.innerHTML = html;
                        scrollToBottom();
                    }
                });
        }
        
        function checkTypingStatus() {
            if (!matchId.value) return;
            fetch('get_typing_status.php?match_id=' + matchId.value)
                .then(response => response.json())
                .then(data => {
                    if (data.is_typing && typingStatusDiv) {
                        typingStatusDiv.style.display = 'block';
                        typingStatusDiv.innerHTML = data.anonymous_name + ' is typing...';
                    } else if (typingStatusDiv) {
                        typingStatusDiv.style.display = 'none';
                    }
                });
        }
        
        function checkOnlineStatus() {
            const matchUserId = document.getElementById('matchUserId');
            if (!matchUserId || !matchUserId.value) return;
            fetch('get_online_status.php?user_id=' + matchUserId.value)
                .then(response => response.json())
                .then(data => {
                    const statusText = document.querySelector('.header-text p');
                    if (statusText) {
                        if (data.is_online) {
                            statusText.innerHTML = '<span class="online-status">● Online</span>';
                        } else {
                            statusText.innerHTML = '● Last seen ' + data.last_seen;
                        }
                    }
                });
        }
        
        function handleKeyPress(event) {
            if (event.key === 'Enter') sendMessage();
        }
        
        function requestReveal(userId) {
            if (confirm('⚠️ Request to reveal identity?')) {
                fetch('reveal_request.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'user_id=' + userId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) alert('✨ Reveal request sent!');
                    else alert('Failed to send request.');
                });
            }
        }
        
        // Search functionality
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('keyup', function() {
                const term = this.value.toLowerCase();
                document.querySelectorAll('.chat-item').forEach(item => {
                    const name = item.querySelector('.chat-name')?.textContent.toLowerCase() || '';
                    item.style.display = name.includes(term) ? 'flex' : 'none';
                });
            });
        }
        
        // Auto-refresh
        let refreshInterval = setInterval(() => {
            loadMessages();
            checkTypingStatus();
            checkOnlineStatus();
        }, 2000);
        
        window.addEventListener('beforeunload', () => {
            clearInterval(refreshInterval);
            fetch('update_online_status.php', { method: 'POST', body: 'online=0' });
        });
        
        fetch('update_online_status.php', { method: 'POST', body: 'online=1' });
    </script>
</body>
</html>