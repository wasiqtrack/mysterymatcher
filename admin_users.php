<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $user_id = intval($_POST['user_id']);
    
    if ($_POST['action'] == 'verify') {
        $stmt = $conn->prepare("UPDATE users SET is_verified = 1, verification_status = 'approved' WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();
        $success = "User verified!";
    } elseif ($_POST['action'] == 'unverify') {
        $stmt = $conn->prepare("UPDATE users SET is_verified = 0, verification_status = NULL WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();
        $success = "User unverified!";
    } elseif ($_POST['action'] == 'delete') {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();
        $success = "User deleted!";
    }
}

// Get all users
$users = $conn->query("
    SELECT u.id, u.email, u.created_at, u.is_verified, 
           p.anonymous_name, p.age, p.gender
    FROM users u
    LEFT JOIN profiles p ON u.id = p.user_id
    ORDER BY u.created_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users - Admin Panel</title>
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
        .card {
            background: #000000;
            border: 1px solid #ff69b4;
            border-radius: 15px;
            overflow-x: auto;
        }
        .card-header {
            padding: 15px 20px;
            border-bottom: 1px solid #ff69b4;
        }
        .card-header h3 { color: #ff69b4; }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #1a1a1a;
        }
        th { color: #ff69b4; }
        td { color: #fff; }
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
        }
        .status-verified { background: #4caf50; color: #fff; }
        .btn-small {
            background: #ff69b4;
            color: #000;
            border: none;
            padding: 4px 10px;
            border-radius: 15px;
            cursor: pointer;
            font-size: 11px;
            margin: 0 2px;
        }
        .btn-danger {
            background: #ff4444;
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
            <a href="admin_verification.php" class="menu-item">✓ Verifications</a>
            <a href="admin_users.php" class="menu-item active">👥 Users</a>
            <a href="admin_reports.php" class="menu-item">🚩 Reports</a>
            <a href="admin_settings.php" class="menu-item">⚙️ Settings</a>
            <a href="admin_logout.php" class="menu-item">🚪 Logout</a>
        </div>
        
        <div class="main-content">
            <div class="top-bar">
                <div>Manage Users</div>
                <a href="admin_logout.php" class="logout-btn">Logout</a>
            </div>
            
            <?php if(isset($success)): ?>
                <div class="success">✓ <?php echo $success; ?></div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h3>👥 All Users</h3>
                </div>
                <table>
                    <thead>
                        <tr><th>ID</th><th>Anonymous Name</th><th>Email</th><th>Age</th><th>Gender</th><th>Verified</th><th>Joined</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php while($user = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td>🦋 <?php echo htmlspecialchars($user['anonymous_name'] ?? 'Not set'); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo $user['age'] ?? 'N/A'; ?></td>
                            <td><?php echo ucfirst($user['gender'] ?? 'N/A'); ?></td>
                            <td>
                                <?php if($user['is_verified']): ?>
                                    <span class="status-badge status-verified">✓ Verified</span>
                                <?php else: ?>
                                    <span class="status-badge" style="background:#666;">Not Verified</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <?php if($user['is_verified']): ?>
                                        <button type="submit" name="action" value="unverify" class="btn-small">Unverify</button>
                                    <?php else: ?>
                                        <button type="submit" name="action" value="verify" class="btn-small">Verify</button>
                                    <?php endif; ?>
                                    <button type="submit" name="action" value="delete" class="btn-small btn-danger" onclick="return confirm('Delete this user?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>