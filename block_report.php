<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';
$target_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    $target_id = intval($_POST['user_id']);
    $response = ['success' => false];
    
    if ($action == 'block') {
        // Block user
        $stmt = $conn->prepare("INSERT INTO blocked_users (blocker_id, blocked_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE created_at = NOW()");
        $stmt->bind_param("ii", $user_id, $target_id);
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'User blocked successfully';
        }
        $stmt->close();
        
        // Also remove any matches
        $stmt = $conn->prepare("DELETE FROM anonymous_matches WHERE (user1_id = ? AND user2_id = ?) OR (user1_id = ? AND user2_id = ?)");
        $stmt->bind_param("iiii", $user_id, $target_id, $target_id, $user_id);
        $stmt->execute();
        $stmt->close();
        
    } elseif ($action == 'report') {
        $reason = $_POST['reason'];
        $details = $_POST['details'] ?? '';
        
        $stmt = $conn->prepare("INSERT INTO reports (reporter_id, reported_id, reason, details) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $user_id, $target_id, $reason, $details);
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Report submitted successfully. We will review it.';
        }
        $stmt->close();
    }
    
    echo json_encode($response);
    exit();
}

// Get blocked users list
$stmt = $conn->prepare("SELECT p.anonymous_name, p.user_id, b.created_at 
                        FROM blocked_users b
                        JOIN profiles p ON b.blocked_id = p.user_id
                        WHERE b.blocker_id = ?
                        ORDER BY b.created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$blocked_users = $stmt->get_result();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy & Safety - Mystery Match</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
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
        }
        .nav-links a {
            color: #fff;
            text-decoration: none;
            margin-left: 20px;
            font-size: 14px;
        }
        .nav-links a:hover { color: #ff69b4; }
        .container {
            max-width: 800px;
            margin: 40px auto;
            padding: 20px;
        }
        .card {
            background: #000000;
            border: 1px solid #ff69b4;
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 25px;
        }
        .card h2 {
            color: #ff69b4;
            margin-bottom: 20px;
        }
        .blocked-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            border-bottom: 1px solid #1a1a1a;
        }
        .unblock-btn {
            background: #ff4444;
            color: #fff;
            border: none;
            padding: 5px 12px;
            border-radius: 15px;
            cursor: pointer;
        }
        .report-form textarea, .report-form select {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            background: #1a1a1a;
            border: 1px solid #ff69b4;
            border-radius: 10px;
            color: #fff;
        }
        .submit-btn {
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            color: #000;
            border: none;
            padding: 10px 20px;
            border-radius: 25px;
            cursor: pointer;
        }
        .empty {
            text-align: center;
            color: #666;
            padding: 20px;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="logo">🔮 Mystery Match</div>
        <div class="nav-links">
            <a href="dashboard.php">Home</a>
            <a href="match.php">Swipe</a>
            <a href="icebreakers.php">Icebreakers</a>
            <a href="preferences.php">Preferences</a>
            <a href="chat.php">Messages</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <div class="card">
            <h2>🚫 Blocked Users</h2>
            <?php if($blocked_users->num_rows > 0): ?>
                <?php while($blocked = $blocked_users->fetch_assoc()): ?>
                    <div class="blocked-item">
                        <span>🦋 <?php echo htmlspecialchars($blocked['anonymous_name']); ?></span>
                        <button class="unblock-btn" onclick="unblockUser(<?php echo $blocked['user_id']; ?>)">Unblock</button>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty">No blocked users</div>
            <?php endif; ?>
        </div>
        
        <div class="card">
            <h2>⚠️ Report a User</h2>
            <form class="report-form" onsubmit="reportUser(event)">
                <input type="text" id="report_user_id" placeholder="User ID to report" required>
                <select id="report_reason" required>
                    <option value="">Select reason</option>
                    <option value="Spam">Spam</option>
                    <option value="Harassment">Harassment</option>
                    <option value="Inappropriate content">Inappropriate content</option>
                    <option value="Fake profile">Fake profile</option>
                    <option value="Other">Other</option>
                </select>
                <textarea id="report_details" placeholder="Additional details (optional)" rows="3"></textarea>
                <button type="submit" class="submit-btn">Submit Report</button>
            </form>
        </div>
    </div>
    
    <script>
        function unblockUser(userId) {
            if(confirm('Are you sure you want to unblock this user?')) {
                fetch('block_report.php?action=block&user_id=' + userId, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'action=unblock&user_id=' + userId
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        location.reload();
                    }
                });
            }
        }
        
        function reportUser(event) {
            event.preventDefault();
            const userId = document.getElementById('report_user_id').value;
            const reason = document.getElementById('report_reason').value;
            const details = document.getElementById('report_details').value;
            
            if(!userId || !reason) {
                alert('Please fill all required fields');
                return;
            }
            
            fetch('block_report.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=report&user_id=' + userId + '&reason=' + encodeURIComponent(reason) + '&details=' + encodeURIComponent(details)
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if(data.success) {
                    document.getElementById('report_user_id').value = '';
                    document.getElementById('report_reason').value = '';
                    document.getElementById('report_details').value = '';
                }
            });
        }
    </script>
</body>
</html>