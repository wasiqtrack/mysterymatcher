<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user's email from database
$stmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Set your admin email
$admin_email = 'balaji@gmail.com';

// Check if current user is admin
if ($user['email'] != $admin_email) {
    die("Access denied. Admin only.");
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

// Get pending verification requests
$stmt = $conn->prepare("
    SELECT vr.*, p.anonymous_name, p.age, u.email
    FROM verification_requests vr
    JOIN users u ON vr.user_id = u.id
    JOIN profiles p ON u.id = p.user_id
    WHERE vr.status = 'pending'
    ORDER BY vr.requested_at DESC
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
    <title>Admin Verification - Mystery Match</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background: #0a0a0a;
            padding: 20px;
        }
        .container { max-width: 1200px; margin: 0 auto; }
        h1 { color: #ff69b4; margin-bottom: 20px; }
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
        .empty {
            text-align: center;
            padding: 60px;
            background: #000000;
            border: 1px solid #ff69b4;
            border-radius: 20px;
        }
        .empty p { color: #888; font-size: 18px; }
        .admin-info {
            background: #1a1a1a;
            padding: 10px 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            color: #ff69b4;
            text-align: center;
        }
        .admin-email {
            background: #ff69b4;
            color: #000;
            padding: 2px 8px;
            border-radius: 15px;
            font-size: 12px;
            display: inline-block;
            margin-left: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="admin-info">
            🔐 Admin Mode - You can verify users
            <span class="admin-email"><?php echo htmlspecialchars($admin_email); ?></span>
        </div>
        
        <h1>🔍 Verification Requests</h1>
        
        <?php if(isset($success)): ?>
            <div class="success">✓ <?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if($requests->num_rows == 0): ?>
            <div class="empty">
                <p style="font-size: 48px;">✅</p>
                <p>No pending verification requests</p>
                <p style="font-size: 12px; margin-top: 10px;">When users submit verification photos, they'll appear here.</p>
            </div>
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
                    
                    <form method="POST">
                        <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                        <textarea name="notes" class="notes-input" placeholder="Add notes (optional)" rows="2"></textarea>
                        <div class="actions">
                            <button type="submit" name="action" value="approve" class="approve-btn">✓ Approve</button>
                            <button type="submit" name="action" value="reject" class="reject-btn">✗ Reject</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</body>
</html>