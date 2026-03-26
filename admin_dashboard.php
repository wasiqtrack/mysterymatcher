<?php
session_start();
require_once 'db.php';

// Check admin login
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// Get statistics
// Total users
$result = $conn->query("SELECT COUNT(*) as total FROM users");
$total_users = $result->fetch_assoc()['total'];

// Total matches
$result = $conn->query("SELECT COUNT(*) as total FROM anonymous_matches");
$total_matches = $result->fetch_assoc()['total'];

// Total messages
$result = $conn->query("SELECT COUNT(*) as total FROM messages");
$total_messages = $result->fetch_assoc()['total'];

// Pending verifications
$result = $conn->query("SELECT COUNT(*) as total FROM verification_requests WHERE status = 'pending'");
$pending_verifications = $result->fetch_assoc()['total'];

// Reported users
$result = $conn->query("SELECT COUNT(*) as total FROM reports WHERE status = 'pending'");
$pending_reports = $result->fetch_assoc()['total'];

// Recent users
$recent_users = $conn->query("SELECT u.id, u.email, u.created_at, p.anonymous_name, u.is_verified 
                               FROM users u 
                               LEFT JOIN profiles p ON u.id = p.user_id 
                               ORDER BY u.created_at DESC LIMIT 10");

// Recent reports
$recent_reports = $conn->query("SELECT r.*, p.anonymous_name as reporter_name, 
                                 (SELECT anonymous_name FROM profiles WHERE user_id = r.reported_id) as reported_name
                                 FROM reports r
                                 JOIN profiles p ON r.reporter_id = p.user_id
                                 WHERE r.status = 'pending'
                                 ORDER BY r.created_at DESC LIMIT 10");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Mystery Match</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background: #0a0a0a;
            min-height: 100vh;
        }
        .admin-container {
            display: flex;
        }
        /* Sidebar */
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
        .admin-info {
            background: #1a1a1a;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            text-align: center;
        }
        .admin-name {
            color: #ff69b4;
            font-weight: bold;
        }
        .admin-role {
            color: #888;
            font-size: 12px;
            margin-top: 5px;
        }
        .menu-item {
            display: block;
            padding: 12px 15px;
            color: #fff;
            text-decoration: none;
            border-radius: 10px;
            margin-bottom: 5px;
            transition: all 0.3s;
        }
        .menu-item:hover, .menu-item.active {
            background: rgba(255,105,180,0.1);
            color: #ff69b4;
        }
        .menu-icon { margin-right: 10px; }
        .badge {
            background: #ff69b4;
            color: #000;
            font-size: 10px;
            padding: 2px 6px;
            border-radius: 10px;
            margin-left: 8px;
        }
        /* Main Content */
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
        .welcome {
            color: #fff;
        }
        .logout-btn {
            background: #ff4444;
            color: #fff;
            border: none;
            padding: 8px 20px;
            border-radius: 20px;
            cursor: pointer;
            text-decoration: none;
        }
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: #000000;
            border: 1px solid #ff69b4;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
        }
        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: #ff69b4;
        }
        .stat-label {
            color: #888;
            font-size: 12px;
            margin-top: 5px;
        }
        /* Tables */
        .card {
            background: #000000;
            border: 1px solid #ff69b4;
            border-radius: 15px;
            margin-bottom: 20px;
            overflow: hidden;
        }
        .card-header {
            padding: 15px 20px;
            border-bottom: 1px solid #ff69b4;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .card-header h3 {
            color: #ff69b4;
        }
        .card-header a {
            color: #ff69b4;
            text-decoration: none;
            font-size: 12px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #1a1a1a;
        }
        th {
            color: #ff69b4;
            font-weight: 500;
        }
        td {
            color: #fff;
        }
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
        }
        .status-verified {
            background: #4caf50;
            color: #fff;
        }
        .status-pending {
            background: #ff9800;
            color: #fff;
        }
        .btn-small {
            background: #ff69b4;
            color: #000;
            border: none;
            padding: 4px 12px;
            border-radius: 15px;
            cursor: pointer;
            font-size: 11px;
        }
        .btn-danger {
            background: #ff4444;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="sidebar">
            <div class="logo">🔮 Admin Panel</div>
            <div class="admin-info">
                <div class="admin-name"><?php echo $_SESSION['admin_username']; ?></div>
                <div class="admin-role"><?php echo ucfirst($_SESSION['admin_role']); ?></div>
            </div>
            <a href="admin_dashboard.php" class="menu-item active">
                <span class="menu-icon">📊</span> Dashboard
            </a>
            <a href="admin_verification.php" class="menu-item">
                <span class="menu-icon">✓</span> Verifications
                <?php if($pending_verifications > 0): ?>
                    <span class="badge"><?php echo $pending_verifications; ?></span>
                <?php endif; ?>
            </a>
            <a href="admin_users.php" class="menu-item">
                <span class="menu-icon">👥</span> Users
            </a>
            <a href="admin_reports.php" class="menu-item">
                <span class="menu-icon">🚩</span> Reports
                <?php if($pending_reports > 0): ?>
                    <span class="badge"><?php echo $pending_reports; ?></span>
                <?php endif; ?>
            </a>
            <a href="admin_settings.php" class="menu-item">
                <span class="menu-icon">⚙️</span> Settings
            </a>
            <a href="admin_logout.php" class="menu-item">
                <span class="menu-icon">🚪</span> Logout
            </a>
        </div>
        
        <div class="main-content">
            <div class="top-bar">
                <div class="welcome">
                    Welcome, <strong><?php echo $_SESSION['admin_username']; ?></strong>
                </div>
                <a href="admin_logout.php" class="logout-btn">Logout</a>
            </div>
            
            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_users; ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_matches; ?></div>
                    <div class="stat-label">Total Matches</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_messages; ?></div>
                    <div class="stat-label">Messages Sent</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $pending_verifications; ?></div>
                    <div class="stat-label">Pending Verifications</div>
                </div>
            </div>
            
            <!-- Recent Users -->
            <div class="card">
                <div class="card-header">
                    <h3>📝 Recent Users</h3>
                    <a href="admin_users.php">View All →</a>
                </div>
                <table>
                    <thead>
                        <tr><th>Anonymous Name</th><th>Email</th><th>Verified</th><th>Joined</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php while($user = $recent_users->fetch_assoc()): ?>
                        <tr>
                            <td>🦋 <?php echo htmlspecialchars($user['anonymous_name'] ?? 'Not set'); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <?php if($user['is_verified']): ?>
                                    <span class="status-badge status-verified">✓ Verified</span>
                                <?php else: ?>
                                    <span class="status-badge" style="background:#666;">Not Verified</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td><button class="btn-small" onclick="viewUser(<?php echo $user['id']; ?>)">View</button></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Recent Reports -->
            <?php if($pending_reports > 0): ?>
            <div class="card">
                <div class="card-header">
                    <h3>🚩 Pending Reports</h3>
                    <a href="admin_reports.php">View All →</a>
                </div>
                <table>
                    <thead>
                        <tr><th>Reporter</th><th>Reported</th><th>Reason</th><th>Date</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php while($report = $recent_reports->fetch_assoc()): ?>
                        <tr>
                            <td>🦋 <?php echo htmlspecialchars($report['reporter_name']); ?></td>
                            <td>🦋 <?php echo htmlspecialchars($report['reported_name']); ?></td>
                            <td><?php echo htmlspecialchars($report['reason']); ?></td>
                            <td><?php echo date('M d, H:i', strtotime($report['created_at'])); ?></td>
                            <td><button class="btn-small" onclick="viewReport(<?php echo $report['id']; ?>)">Review</button></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function viewUser(userId) {
            window.location.href = 'admin_user_view.php?id=' + userId;
        }
        function viewReport(reportId) {
            window.location.href = 'admin_report_view.php?id=' + reportId;
        }
    </script>
</body>
</html>