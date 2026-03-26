<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// Handle verification approval/rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && isset($_POST['request_id'])) {
    $request_id = intval($_POST['request_id']);
    $action = $_POST['action'];
    $notes = $_POST['notes'] ?? '';
    
    if ($action == 'approve') {
        $stmt = $conn->prepare("SELECT user_id FROM verification_requests WHERE id = ?");
        $stmt->bind_param("i", $request_id);
        $stmt->execute();
        $user_id_to_verify = $stmt->get_result()->fetch_assoc()['user_id'];
        $stmt->close();
        
        $stmt = $conn->prepare("UPDATE users SET is_verified = 1, verification_status = 'approved', verification_approved_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $user_id_to_verify);
        $stmt->execute();
        $stmt->close();
        
        $stmt = $conn->prepare("UPDATE verification_requests SET status = 'approved', admin_notes = ?, reviewed_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $notes, $request_id);
        $stmt->execute();
        $stmt->close();
        
        $success = "User verified successfully!";
    } elseif ($action == 'reject') {
        $stmt = $conn->prepare("UPDATE verification_requests SET status = 'rejected', admin_notes = ?, reviewed_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $notes, $request_id);
        $stmt->execute();
        $stmt->close();
        
        $stmt = $conn->prepare("UPDATE users SET verification_status = 'rejected' WHERE id = (SELECT user_id FROM verification_requests WHERE id = ?)");
        $stmt->bind_param("i", $request_id);
        $stmt->execute();
        $stmt->close();
        
        $success = "Verification rejected.";
    }
}

// Get all verification requests
$stmt = $conn->prepare("
    SELECT vr.*, p.anonymous_name, p.age, u.email, u.is_verified
    FROM verification_requests vr
    JOIN users u ON vr.user_id = u.id
    JOIN profiles p ON u.id = p.user_id
    ORDER BY 
        CASE vr.status 
            WHEN 'pending' THEN 1 
            WHEN 'approved' THEN 2 
            WHEN 'rejected' THEN 3 
        END,
        vr.requested_at DESC
");
$stmt->execute();
$requests = $stmt->get_result();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verification Management - Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background: #0a0a0a;
        }
        .admin-container { display: flex; }
        .sidebar {
            width: 260px;
            background: #000000;
            border-right: 1px solid #ff69b4;
            min-height: 100vh;
            padding: 20px;
            position: fixed;
        }
        .logo {
            font-size: 24px;
            font-weight: bold;
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-align: center;
            margin-bottom: 30px;
        }
        .menu-item {
            display: block;
            padding: 12px 15px;
            color: #fff;
            text-decoration: none;
            border-radius: 10px;
            margin-bottom: 5px;
        }
        .menu-item:hover, .menu-item.active {
            background: rgba(255,105,180,0.1);
            color: #ff69b4;
        }
        .menu-icon { margin-right: 10px; }
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 20px;
        }
        .top-bar {
            background: #000000;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logout-btn {
            background: #ff4444;
            color: #fff;
            border: none;
            padding: 8px 20px;
            border-radius: 20px;
            text-decoration: none;
        }
        .request-card {
            background: #000000;
            border: 1px solid #ff69b4;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        .photo-preview img {
            width: 200px;
            border-radius: 10px;
            object-fit: cover;
        }
        .request-info { flex: 1; }
        .request-info h3 { color: #fff; margin-bottom: 10px; }
        .request-info p { color: #888; margin: 5px 0; }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
        }
        .status-pending { background: #ff9800; color: #000; }
        .status-approved { background: #4caf50; color: #fff; }
        .status-rejected { background: #ff4444; color: #fff; }
        .actions { display: flex; gap: 10px; margin-top: 15px; }
        .approve-btn {
            background: #4caf50;
            color: #fff;
            border: none;
            padding: 8px 20px;
            border-radius: 20px;
            cursor: pointer;
        }
        .reject-btn {
            background: #ff4444;
            color: #fff;
            border: none;
            padding: 8px 20px;
            border-radius: 20px;
            cursor: pointer;
        }
        .notes-input {
            width: 100%;
            padding: 8px;
            margin: 10px 0;
            background: #1a1a1a;
            border: 1px solid #ff69b4;
            border-radius: 10px;
            color: #fff;
        }
        .success {
            background: rgba(76, 175, 80, 0.2);
            color: #4caf50;
            padding: 10px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="sidebar">
            <div class="logo">🔮 Admin Panel</div>
            <a href="admin_dashboard.php" class="menu-item">📊 Dashboard</a>
            <a href="admin_verification.php" class="menu-item active">✓ Verifications</a>
            <a href="admin_users.php" class="menu-item">👥 Users</a>
            <a href="admin_reports.php" class="menu-item">🚩 Reports</a>
            <a href="admin_settings.php" class="menu-item">⚙️ Settings</a>
            <a href="admin_logout.php" class="menu-item">🚪 Logout</a>
        </div>
        
        <div class="main-content">
            <div class="top-bar">
                <div>Verification Requests</div>
                <a href="admin_logout.php" class="logout-btn">Logout</a>
            </div>
            
            <?php if(isset($success)): ?>
                <div class="success">✓ <?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php while($request = $requests->fetch_assoc()): ?>
                <div class="request-card">
                    <div class="photo-preview">
                        <img src="uploads/verification/<?php echo $request['photo_path']; ?>" alt="Verification Photo" onerror="this.src='https://via.placeholder.com/200?text=No+Image'">
                    </div>
                    <div class="request-info">
                        <h3>🦋 <?php echo htmlspecialchars($request['anonymous_name']); ?></h3>
                        <p>📧 <?php echo htmlspecialchars($request['email']); ?></p>
                        <p>🎂 Age: <?php echo $request['age']; ?></p>
                        <p>📸 Pose: <?php echo $request['pose_type']; ?></p>
                        <p>📅 Requested: <?php echo date('M d, Y H:i', strtotime($request['requested_at'])); ?></p>
                        <p>Status: 
                            <span class="status-badge status-<?php echo $request['status']; ?>">
                                <?php echo ucfirst($request['status']); ?>
                            </span>
                        </p>
                        
                        <?php if($request['status'] == 'pending'): ?>
                            <form method="POST">
                                <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                <textarea name="notes" class="notes-input" placeholder="Add notes (optional)" rows="2"></textarea>
                                <div class="actions">
                                    <button type="submit" name="action" value="approve" class="approve-btn">✓ Approve</button>
                                    <button type="submit" name="action" value="reject" class="reject-btn">✗ Reject</button>
                                </div>
                            </form>
                        <?php endif; ?>
                        
                        <?php if($request['admin_notes']): ?>
                            <p style="margin-top: 10px; color: #ff69b4;">📝 Notes: <?php echo htmlspecialchars($request['admin_notes']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
            
            <?php if($requests->num_rows == 0): ?>
                <div style="text-align: center; padding: 60px; background: #000000; border: 1px solid #ff69b4; border-radius: 20px;">
                    <p style="font-size: 48px;">✅</p>
                    <p style="color: #888;">No verification requests found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>