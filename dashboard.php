<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user profile
$stmt = $conn->prepare("SELECT * FROM profiles WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();

if (!$profile) {
    header("Location: profile_setup.php");
    exit();
}
$stmt->close();

// Get verification status
$verif_stmt = $conn->prepare("SELECT is_verified FROM users WHERE id = ?");
$verif_stmt->bind_param("i", $user_id);
$verif_stmt->execute();
$user_verified = $verif_stmt->get_result()->fetch_assoc();
$verif_stmt->close();

// Get unread notification count
$stmt = $conn->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$unread_result = $stmt->get_result()->fetch_assoc();
$unread_count = $unread_result['unread_count'];
$stmt->close();

// Get new matches count
$stmt = $conn->prepare("SELECT COUNT(*) as match_count FROM anonymous_matches 
                        WHERE (user1_id = ? OR user2_id = ?) AND created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)");
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$match_result = $stmt->get_result()->fetch_assoc();
$new_matches = $match_result['match_count'];
$stmt->close();

// Get unread messages count
$stmt = $conn->prepare("
    SELECT COUNT(*) as unread_messages 
    FROM messages m
    JOIN anonymous_matches am ON m.match_id = am.id
    WHERE (am.user1_id = ? OR am.user2_id = ?)
    AND m.sender_id != ?
    AND m.is_read = 0
");
$stmt->bind_param("iii", $user_id, $user_id, $user_id);
$stmt->execute();
$message_result = $stmt->get_result()->fetch_assoc();
$unread_messages = $message_result['unread_messages'];
$stmt->close();

// Get online users (active in last 5 minutes)
$stmt = $conn->prepare("
    SELECT anonymous_name, age, gender 
    FROM profiles 
    WHERE user_id != ? 
    ORDER BY RAND() 
    LIMIT 5
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$online_users = $stmt->get_result();
$stmt->close();

// Get last visitors (recent matches)
$stmt = $conn->prepare("
    SELECT 
        CASE 
            WHEN am.user1_id = ? THEN p2.anonymous_name
            ELSE p1.anonymous_name
        END as anonymous_name,
        CASE 
            WHEN am.user1_id = ? THEN p2.age
            ELSE p1.age
        END as age,
        am.created_at as matched_at
    FROM anonymous_matches am
    JOIN profiles p1 ON am.user1_id = p1.user_id
    JOIN profiles p2 ON am.user2_id = p2.user_id
    WHERE (am.user1_id = ? OR am.user2_id = ?)
    AND am.status = 'accepted'
    ORDER BY am.created_at DESC
    LIMIT 5
");
$stmt->bind_param("iiii", $user_id, $user_id, $user_id, $user_id);
$stmt->execute();
$last_visitors = $stmt->get_result();
$stmt->close();

// Get chat requests (users who liked you but you haven't matched yet)
$stmt = $conn->prepare("
    SELECT p.anonymous_name, p.age, p.gender
    FROM swipes s
    JOIN profiles p ON s.swiper_id = p.user_id
    WHERE s.swiped_id = ? 
    AND s.swipe_type = 'like'
    AND NOT EXISTS (
        SELECT 1 FROM anonymous_matches am 
        WHERE (am.user1_id = ? AND am.user2_id = s.swiper_id)
        OR (am.user1_id = s.swiper_id AND am.user2_id = ?)
    )
    ORDER BY s.created_at DESC
    LIMIT 5
");
$stmt->bind_param("iii", $user_id, $user_id, $user_id);
$stmt->execute();
$chat_requests = $stmt->get_result();
$stmt->close();

// Get candidates for swiping (profiles not swiped yet)
$stmt = $conn->prepare("
    SELECT p.anonymous_name, p.age, p.gender, p.interests
    FROM profiles p
    WHERE p.user_id != ? 
    AND p.user_id NOT IN (
        SELECT swiped_id FROM swipes WHERE swiper_id = ?
    )
    ORDER BY RAND()
    LIMIT 5
");
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$candidates = $stmt->get_result();
$stmt->close();

// Check if user has location set
$location_stmt = $conn->prepare("SELECT latitude FROM profiles WHERE user_id = ?");
$location_stmt->bind_param("i", $user_id);
$location_stmt->execute();
$has_location = $location_stmt->get_result()->fetch_assoc()['latitude'] ?? null;
$location_stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Mystery Match</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background: #0a0a0a;
            color: #fff;
        }

        /* Main Layout */
        .dashboard {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar - Left Menu */
        .sidebar {
            width: 260px;
            background: #000000;
            border-right: 1px solid rgba(255, 105, 180, 0.2);
            padding: 30px 20px;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .logo {
            font-size: 28px;
            font-weight: bold;
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 40px;
            text-align: center;
        }

        .menu-section {
            margin-bottom: 30px;
        }

        .menu-title {
            color: #ff69b4;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 15px;
            padding-left: 10px;
        }

        .menu-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 15px;
            color: #fff;
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s;
            margin-bottom: 5px;
        }

        .menu-item:hover {
            background: rgba(255, 105, 180, 0.1);
            color: #ff69b4;
        }

        .menu-item.active {
            background: rgba(255, 105, 180, 0.15);
            color: #ff69b4;
            border-left: 3px solid #ff69b4;
        }

        .menu-icon {
            font-size: 20px;
            width: 28px;
        }

        .menu-text {
            font-size: 14px;
            font-weight: 500;
        }

        .badge {
            background: #ff69b4;
            color: #000;
            font-size: 10px;
            padding: 2px 6px;
            border-radius: 10px;
            margin-left: auto;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 30px;
        }

        /* Top Bar */
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-title {
            font-size: 24px;
            font-weight: 600;
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
        }

        .notification-icon {
            position: relative;
            font-size: 24px;
            cursor: pointer;
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #ff69b4;
            color: #000;
            font-size: 10px;
            padding: 2px 5px;
            border-radius: 10px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            position: relative;
        }

        .verified-dot {
            position: absolute;
            bottom: -2px;
            right: -2px;
            background: #4caf50;
            color: #fff;
            font-size: 10px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #000;
        }

        .user-name {
            font-weight: 500;
            color: #fff;
        }

        .verified-text {
            color: #4caf50;
            font-size: 11px;
            margin-left: 6px;
            font-weight: normal;
        }

        /* Search Bar */
        .search-bar {
            background: #1a1a1a;
            border-radius: 30px;
            padding: 12px 20px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid rgba(255, 105, 180, 0.3);
        }

        .search-icon {
            color: #ff69b4;
            font-size: 18px;
        }

        .search-input {
            background: transparent;
            border: none;
            color: #fff;
            font-size: 14px;
            outline: none;
            width: 100%;
        }

        .search-input::placeholder {
            color: #666;
        }

        /* Grid Layout */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
        }

        /* Cards */
        .card {
            background: #000000;
            border-radius: 20px;
            border: 1px solid rgba(255, 105, 180, 0.2);
            overflow: hidden;
            margin-bottom: 25px;
        }

        .card-header {
            padding: 18px 20px;
            border-bottom: 1px solid rgba(255, 105, 180, 0.2);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-header h3 {
            color: #ff69b4;
            font-size: 16px;
            font-weight: 600;
        }

        .card-link {
            color: #ff69b4;
            font-size: 12px;
            text-decoration: none;
        }

        .card-content {
            padding: 15px;
        }

        /* User List Items */
        .user-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            border-radius: 12px;
            transition: background 0.3s;
            text-decoration: none;
        }

        .user-item:hover {
            background: #1a1a1a;
        }

        .user-avatar-small {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
            position: relative;
        }

        .user-info {
            flex: 1;
        }

        .user-name {
            font-weight: 600;
            color: #fff;
            font-size: 14px;
            margin-bottom: 4px;
        }

        .user-detail {
            font-size: 11px;
            color: #888;
        }

        .user-location {
            font-size: 10px;
            color: #ff69b4;
            margin-top: 2px;
        }

        .user-status {
            font-size: 10px;
            padding: 2px 8px;
            border-radius: 10px;
            background: rgba(76, 175, 80, 0.2);
            color: #4caf50;
        }

        .user-status.online {
            background: rgba(76, 175, 80, 0.2);
            color: #4caf50;
        }

        .like-button {
            background: transparent;
            border: 1px solid #ff69b4;
            color: #ff69b4;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .like-button:hover {
            background: #ff69b4;
            color: #000;
        }

        /* Full Width Card */
        .full-width {
            grid-column: span 3;
        }

        .get-started {
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            border: none;
            text-align: center;
            padding: 30px;
        }

        .get-started h3 {
            color: #000;
            font-size: 24px;
            margin-bottom: 10px;
        }

        .get-started p {
            color: rgba(0,0,0,0.7);
            margin-bottom: 20px;
        }

        .get-started-btn {
            background: #000;
            color: #ff69b4;
            border: none;
            padding: 12px 30px;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
        }

        .get-started-btn:hover {
            transform: scale(1.05);
        }

        /* Location Banner */
        .location-banner {
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            border-radius: 15px;
            padding: 12px 20px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .location-banner strong { color: #000; }
        .location-banner p { color: rgba(0,0,0,0.7); font-size: 11px; margin-top: 3px; }
        .location-btn {
            background: #000;
            color: #ff69b4;
            border: none;
            padding: 6px 15px;
            border-radius: 20px;
            cursor: pointer;
            font-weight: bold;
        }

        /* Responsive */
        @media (max-width: 1000px) {
            .dashboard-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .full-width {
                grid-column: span 2;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 80px;
                padding: 20px 10px;
            }
            .menu-text {
                display: none;
            }
            .menu-icon {
                font-size: 24px;
                width: auto;
            }
            .logo {
                font-size: 20px;
            }
            .menu-title {
                text-align: center;
            }
            .main-content {
                margin-left: 80px;
            }
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            .full-width {
                grid-column: span 1;
            }
        }

        ::-webkit-scrollbar {
            width: 5px;
        }
        ::-webkit-scrollbar-track {
            background: #1a1a1a;
        }
        ::-webkit-scrollbar-thumb {
            background: #ff69b4;
            border-radius: 3px;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo">🔮 LOVEUPS</div>
            
            <div class="menu-section">
                <div class="menu-title">Menu</div>
                <a href="dashboard.php" class="menu-item active">
                    <span class="menu-icon">📊</span>
                    <span class="menu-text">Dashboard</span>
                </a>
                <a href="match.php" class="menu-item">
                    <span class="menu-icon">💕</span>
                    <span class="menu-text">Candidates</span>
                    <?php if($new_matches > 0): ?><span class="badge"><?php echo $new_matches; ?></span><?php endif; ?>
                </a>
                <a href="verify.php" class="menu-item">
                    <span class="menu-icon">✓</span>
                    <span class="menu-text">Get Verified</span>
                </a>
                <a href="#" class="menu-item">
                    <span class="menu-icon">💬</span>
                    <span class="menu-text">Feedbacks</span>
                </a>
                <a href="chat.php" class="menu-item">
                    <span class="menu-icon">👥</span>
                    <span class="menu-text">Contacts</span>
                    <?php if($unread_messages > 0): ?><span class="badge"><?php echo $unread_messages; ?></span><?php endif; ?>
                </a>
            </div>
            
            <div class="menu-section">
                <div class="menu-title">Support</div>
                <a href="preferences.php" class="menu-item">
                    <span class="menu-icon">⚙️</span>
                    <span class="menu-text">Setting</span>
                </a>
                <a href="#" class="menu-item">
                    <span class="menu-icon">❓</span>
                    <span class="menu-text">Help</span>
                </a>
                <a href="logout.php" class="menu-item">
                    <span class="menu-icon">🚪</span>
                    <span class="menu-text">Logout</span>
                </a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="top-bar">
                <h1 class="page-title">Dashboard</h1>
                <div class="user-info">
                    <div class="notification-icon">
                        🔔
                        <?php if($unread_count > 0): ?><span class="notification-badge"><?php echo $unread_count; ?></span><?php endif; ?>
                    </div>
                    <div class="user-avatar">
                        🦋
                        <?php if($user_verified['is_verified'] ?? false): ?>
                            <div class="verified-dot">✓</div>
                        <?php endif; ?>
                    </div>
                    <span class="user-name">
                        <?php echo htmlspecialchars($profile['anonymous_name']); ?>
                        <?php if($user_verified['is_verified'] ?? false): ?>
                            <span class="verified-text">✓ Verified</span>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
            
            <!-- Search Bar -->
            <div class="search-bar">
                <span class="search-icon">🔍</span>
                <input type="text" class="search-input" placeholder="Search here..." id="searchInput">
            </div>
            
            <!-- Location Status Message -->
            <div id="location-status" style="display: none; position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); background: #1a1a1a; border-left: 3px solid #ff69b4; padding: 10px 20px; border-radius: 10px; color: #fff; z-index: 1000;"></div>
            
            <!-- Location Banner -->
            <?php if(!$has_location): ?>
            <div class="location-banner">
                <div>
                    <strong>📍 Find People Near You</strong>
                    <p>Enable location to see matches in your area</p>
                </div>
                <button class="location-btn" onclick="requestLocation()">Enable →</button>
            </div>
            <?php endif; ?>
            
            <div class="dashboard-grid">
                <!-- User Profile / Candidates Section -->
                <div class="card">
                    <div class="card-header">
                        <h3>👥 Candidates</h3>
                        <a href="match.php" class="card-link">See All →</a>
                    </div>
                    <div class="card-content">
                        <?php if($candidates->num_rows > 0): ?>
                            <?php while($candidate = $candidates->fetch_assoc()): ?>
                                <div class="user-item" data-name="<?php echo strtolower($candidate['anonymous_name']); ?>">
                                    <div class="user-avatar-small">🦋</div>
                                    <div class="user-info">
                                        <div class="user-name"><?php echo htmlspecialchars($candidate['anonymous_name']); ?></div>
                                        <div class="user-detail">Age: <?php echo $candidate['age']; ?> • <?php echo ucfirst($candidate['gender']); ?></div>
                                        <div class="user-location">🎯 <?php echo substr($candidate['interests'], 0, 30); ?>...</div>
                                    </div>
                                    <button class="like-button" onclick="location.href='match.php'">Like</button>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="user-item">
                                <div class="user-info">
                                    <div class="user-name">No new candidates</div>
                                    <div class="user-detail">Check back later!</div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Online Now Section -->
                <div class="card">
                    <div class="card-header">
                        <h3>✨ Online now</h3>
                        <a href="swipe.php" class="card-link">See All →</a>
                    </div>
                    <div class="card-content">
                        <?php while($online = $online_users->fetch_assoc()): ?>
                            <div class="user-item" data-name="<?php echo strtolower($online['anonymous_name']); ?>">
                                <div class="user-avatar-small">🦋</div>
                                <div class="user-info">
                                    <div class="user-name"><?php echo htmlspecialchars($online['anonymous_name']); ?></div>
                                    <div class="user-detail">Age: <?php echo $online['age']; ?> • <?php echo ucfirst($online['gender']); ?></div>
                                    <div class="user-status online">● Online</div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
                
                <!-- Last Visitors / Matches -->
                <div class="card">
                    <div class="card-header">
                        <h3>👤 Last visitors</h3>
                        <a href="chat.php" class="card-link">See All →</a>
                    </div>
                    <div class="card-content">
                        <?php if($last_visitors->num_rows > 0): ?>
                            <?php while($visitor = $last_visitors->fetch_assoc()): ?>
                                <div class="user-item" data-name="<?php echo strtolower($visitor['anonymous_name']); ?>">
                                    <div class="user-avatar-small">🦋</div>
                                    <div class="user-info">
                                        <div class="user-name"><?php echo htmlspecialchars($visitor['anonymous_name']); ?></div>
                                        <div class="user-detail">Age: <?php echo $visitor['age']; ?></div>
                                        <div class="user-location">Matched <?php echo date('M d', strtotime($visitor['matched_at'])); ?></div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="user-item">
                                <div class="user-info">
                                    <div class="user-name">No visitors yet</div>
                                    <div class="user-detail">Start swiping to find matches!</div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Chat Requests -->
                <div class="card">
                    <div class="card-header">
                        <h3>💬 Chat request</h3>
                        <a href="swipe.php" class="card-link">See All →</a>
                    </div>
                    <div class="card-content">
                        <?php if($chat_requests->num_rows > 0): ?>
                            <?php while($request = $chat_requests->fetch_assoc()): ?>
                                <div class="user-item" data-name="<?php echo strtolower($request['anonymous_name']); ?>">
                                    <div class="user-avatar-small">🦋</div>
                                    <div class="user-info">
                                        <div class="user-name"><?php echo htmlspecialchars($request['anonymous_name']); ?></div>
                                        <div class="user-detail">Age: <?php echo $request['age']; ?> • <?php echo ucfirst($request['gender']); ?></div>
                                        <div class="user-location">💕 Liked you!</div>
                                    </div>
                                    <button class="like-button" onclick="location.href='swipe.php'">Swipe</button>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="user-item">
                                <div class="user-info">
                                    <div class="user-name">No chat requests</div>
                                    <div class="user-detail">Swipe right to find matches!</div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Last Visited User -->
                <div class="card">
                    <div class="card-header">
                        <h3>⭐ Last visited user</h3>
                        <a href="chat.php" class="card-link">See All →</a>
                    </div>
                    <div class="card-content">
                        <?php if($last_visitors->num_rows > 0): 
                            $last_visitors->data_seek(0);
                            $first = $last_visitors->fetch_assoc();
                        ?>
                            <div class="user-item">
                                <div class="user-avatar-small">🦋</div>
                                <div class="user-info">
                                    <div class="user-name"><?php echo htmlspecialchars($first['anonymous_name']); ?></div>
                                    <div class="user-detail">Age: <?php echo $first['age']; ?></div>
                                    <div class="user-location">Your latest match</div>
                                </div>
                                <button class="like-button" onclick="location.href='chat.php'">Message</button>
                            </div>
                        <?php else: ?>
                            <div class="user-item">
                                <div class="user-info">
                                    <div class="user-name">No recent visits</div>
                                    <div class="user-detail">Find someone to match with!</div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Get Started Card -->
                <div class="card full-width get-started">
                    <h3>✨ Ready to get started? ✨</h3>
                    <p>Find your mystery match today! Swipe right on profiles you like</p>
                    <button class="get-started-btn" onclick="location.href='match.php'">Get Started →</button>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Search functionality
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('keyup', function() {
                const searchTerm = this.value.toLowerCase();
                const userItems = document.querySelectorAll('.user-item');
                
                userItems.forEach(item => {
                    const name = item.getAttribute('data-name') || '';
                    if (name.includes(searchTerm)) {
                        item.style.display = 'flex';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        }
        
        // Auto-refresh counts
        function refreshCounts() {
            fetch('get_notifications_count.php')
                .then(response => response.json())
                .then(data => {
                    const badge = document.querySelector('.notification-badge');
                    if (badge) {
                        if (data.unread_count > 0) {
                            badge.textContent = data.unread_count;
                            badge.style.display = 'inline-block';
                        } else {
                            badge.style.display = 'none';
                        }
                    }
                });
        }
        
        // Location request function
        function requestLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        const latitude = position.coords.latitude;
                        const longitude = position.coords.longitude;
                        
                        fetch('update_location.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: 'latitude=' + latitude + '&longitude=' + longitude
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                const statusDiv = document.getElementById('location-status');
                                statusDiv.innerHTML = '✅ Location updated! Finding matches near you...';
                                statusDiv.style.display = 'block';
                                statusDiv.style.borderLeftColor = '#4caf50';
                                setTimeout(() => {
                                    statusDiv.style.display = 'none';
                                    location.reload();
                                }, 1500);
                            }
                        });
                    },
                    function(error) {
                        const statusDiv = document.getElementById('location-status');
                        statusDiv.innerHTML = '📍 Please enable location to find matches near you';
                        statusDiv.style.display = 'block';
                        statusDiv.style.borderLeftColor = '#ff9800';
                        setTimeout(() => {
                            statusDiv.style.display = 'none';
                        }, 3000);
                    }
                );
            } else {
                const statusDiv = document.getElementById('location-status');
                statusDiv.innerHTML = '📍 Geolocation not supported by your browser';
                statusDiv.style.display = 'block';
                statusDiv.style.borderLeftColor = '#ff4444';
                setTimeout(() => {
                    statusDiv.style.display = 'none';
                }, 3000);
            }
        }
        
        // Refresh every 30 seconds
        setInterval(refreshCounts, 30000);
        
        // Prompt for location on first visit
        if (!localStorage.getItem('location_prompted') && <?php echo $has_location ? 'false' : 'true'; ?>) {
            setTimeout(() => {
                if (confirm('📍 Enable location to find matches near you?')) {
                    requestLocation();
                }
                localStorage.setItem('location_prompted', 'true');
            }, 2000);
        }
    </script>
</body>
</html>