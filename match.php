<?php
session_start();
require_once 'db.php';

// Helper function to format distance
function formatDistance($distance) {
    if ($distance < 1) {
        return round($distance * 1000) . 'm';
    }
    return round($distance, 1) . 'km';
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM profiles WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();

if (!$profile) {
    header("Location: profile_setup.php");
    exit();
}
$stmt->close();

$stmt = $conn->prepare("SELECT * FROM preferences WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$preferences = $stmt->get_result()->fetch_assoc();

if (!$preferences) {
    $insert = $conn->prepare("INSERT INTO preferences (user_id) VALUES (?)");
    $insert->bind_param("i", $user_id);
    $insert->execute();
    $insert->close();
    
    $stmt = $conn->prepare("SELECT * FROM preferences WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $preferences = $stmt->get_result()->fetch_assoc();
}
$stmt->close();

// Get user's location
$stmt = $conn->prepare("SELECT latitude, longitude FROM profiles WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_location = $stmt->get_result()->fetch_assoc();
$stmt->close();

$max_distance = $preferences['max_distance'] ?? 50;
$has_location = !empty($user_location['latitude']) && !empty($user_location['longitude']);

// Get users that haven't been swiped yet (WITH VERIFICATION STATUS)
if ($has_location) {
    $query = "
        SELECT p.*, 
               TIMESTAMPDIFF(YEAR, FROM_DAYS(DATEDIFF(NOW(), p.age)), NOW()) as current_age,
               p.latitude, p.longitude,
               (6371 * acos(
                   cos(radians(?)) * cos(radians(p.latitude)) * 
                   cos(radians(p.longitude) - radians(?)) + 
                   sin(radians(?)) * sin(radians(p.latitude))
               )) as distance,
               (SELECT swipe_type FROM swipes WHERE swiper_id = ? AND swiped_id = p.user_id) as already_swiped,
               (SELECT is_verified FROM users WHERE id = p.user_id) as is_verified
        FROM profiles p
        WHERE p.user_id != ? 
          AND p.latitude IS NOT NULL 
          AND p.longitude IS NOT NULL
          AND p.user_id NOT IN (
              SELECT swiped_id FROM swipes WHERE swiper_id = ?
          )
        ORDER BY RAND()
    ";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("dddiis", $user_location['latitude'], $user_location['longitude'], $user_location['latitude'], $user_id, $user_id, $user_id);
} else {
    $query = "
        SELECT p.*, 
               TIMESTAMPDIFF(YEAR, FROM_DAYS(DATEDIFF(NOW(), p.age)), NOW()) as current_age,
               NULL as distance,
               (SELECT swipe_type FROM swipes WHERE swiper_id = ? AND swiped_id = p.user_id) as already_swiped,
               (SELECT is_verified FROM users WHERE id = p.user_id) as is_verified
        FROM profiles p
        WHERE p.user_id != ? 
          AND p.user_id NOT IN (
              SELECT swiped_id FROM swipes WHERE swiper_id = ?
          )
        ORDER BY RAND()
    ";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iii", $user_id, $user_id, $user_id);
}
$stmt->execute();
$potential_matches = $stmt->get_result();

$cards = [];
while ($card = $potential_matches->fetch_assoc()) {
    if ($has_location && $max_distance && isset($card['distance']) && $card['distance'] > $max_distance) {
        continue;
    }
    $cards[] = $card;
}
$stmt->close();

// Get today's super like count
$stmt = $conn->prepare("SELECT COUNT(*) as super_count FROM super_likes WHERE user_id = ? AND DATE(used_at) = CURDATE()");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$super_count = $stmt->get_result()->fetch_assoc()['super_count'];
$super_likes_left = max(0, 3 - $super_count);
$stmt->close();

// Get existing matches count for badge
$stmt = $conn->prepare("SELECT COUNT(*) as match_count FROM anonymous_matches WHERE (user1_id = ? OR user2_id = ?) AND status = 'accepted'");
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$match_count = $stmt->get_result()->fetch_assoc()['match_count'];
$stmt->close();

// Handle swipe action
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['swipe_action']) && isset($_POST['swiped_id'])) {
    $action = $_POST['swipe_action'];
    $swiped_id = intval($_POST['swiped_id']);
    $response = ['success' => false, 'match' => false];
    
    if ($action == 'like' || $action == 'super_like' || $action == 'pass') {
        $stmt = $conn->prepare("INSERT INTO swipes (swiper_id, swiped_id, swipe_type) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $user_id, $swiped_id, $action);
        $stmt->execute();
        $stmt->close();
        
        if ($action == 'super_like') {
            $stmt = $conn->prepare("INSERT INTO super_likes (user_id) VALUES (?)");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();
        }
        
        if ($action == 'like' || $action == 'super_like') {
            $stmt = $conn->prepare("SELECT * FROM swipes WHERE swiper_id = ? AND swiped_id = ? AND swipe_type IN ('like', 'super_like')");
            $stmt->bind_param("ii", $swiped_id, $user_id);
            $stmt->execute();
            $mutual = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            
            if ($mutual) {
                $stmt = $conn->prepare("INSERT INTO anonymous_matches (user1_id, user2_id, match_score, status, is_revealed) VALUES (?, ?, 100, 'accepted', 0)");
                $stmt->bind_param("ii", $user_id, $swiped_id);
                $stmt->execute();
                $match_id = $stmt->insert_id;
                $stmt->close();
                
                $stmt = $conn->prepare("SELECT anonymous_name FROM profiles WHERE user_id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $user1 = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                
                $stmt = $conn->prepare("SELECT anonymous_name FROM profiles WHERE user_id = ?");
                $stmt->bind_param("i", $swiped_id);
                $stmt->execute();
                $user2 = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                
                if (file_exists('create_notification.php')) {
                    require_once 'create_notification.php';
                    createNotification($conn, $user_id, 'match', "✨ It's a match! You and " . $user2['anonymous_name'] . " both liked each other!", "chat.php?user=" . $swiped_id . "&name=" . urlencode($user2['anonymous_name']));
                    createNotification($conn, $swiped_id, 'match', "✨ It's a match! You and " . $user1['anonymous_name'] . " both liked each other!", "chat.php?user=" . $user_id . "&name=" . urlencode($user1['anonymous_name']));
                }
                
                $response['match'] = true;
                $response['match_name'] = $user2['anonymous_name'];
            }
        }
        
        $response['success'] = true;
    }
    
    echo json_encode($response);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Swipe - Mystery Match</title>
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
        .container {
            max-width: 500px;
            margin: 0 auto;
            padding: 20px;
            height: calc(100vh - 60px);
            display: flex;
            flex-direction: column;
            position: relative;
        }
        .cards-container {
            flex: 1;
            position: relative;
            margin-bottom: 20px;
        }
        .swipe-card {
            position: absolute;
            width: 100%;
            height: 100%;
            background: #000000;
            border-radius: 24px;
            border: 1px solid #ff69b4;
            overflow: hidden;
            cursor: grab;
            transition: transform 0.3s;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .swipe-card:active { cursor: grabbing; }
        .card-content { height: 100%; display: flex; flex-direction: column; }
        .card-avatar {
            flex: 2;
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 80px;
            position: relative;
        }
        .anonymous-badge {
            position: absolute;
            bottom: 20px;
            background: rgba(0,0,0,0.7);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 11px;
            color: #ff69b4;
        }
        .verified-overlay {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #4caf50;
            color: #fff;
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: bold;
        }
        .card-info { padding: 20px; background: #000000; }
        .card-name {
            font-size: 24px;
            font-weight: bold;
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .verified-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #4caf50;
            color: #fff;
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 20px;
            font-weight: normal;
        }
        .card-age { color: #fff; font-size: 14px; margin-bottom: 8px; }
        .card-distance {
            color: #ff69b4;
            font-size: 12px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .card-interests {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 15px 0;
        }
        .interest-tag {
            background: #1a1a1a;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 11px;
            color: #ff69b4;
            border: 1px solid rgba(255,105,180,0.3);
        }
        .card-bio {
            color: #888;
            font-size: 13px;
            line-height: 1.5;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid rgba(255,105,180,0.2);
        }
        .swipe-buttons {
            display: flex;
            justify-content: center;
            gap: 25px;
            padding: 20px;
            background: #000000;
            border-top: 1px solid rgba(255,105,180,0.2);
        }
        .swipe-btn {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            border: none;
            font-size: 28px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #1a1a1a;
        }
        .swipe-btn:hover { transform: scale(1.1); }
        .btn-pass { color: #ff4444; border: 2px solid #ff4444; }
        .btn-pass:hover { background: #ff4444; color: #000; }
        .btn-super-like {
            color: #ff69b4;
            border: 2px solid #ff69b4;
            position: relative;
        }
        .btn-super-like:hover { background: #ff69b4; color: #000; }
        .super-count {
            position: absolute;
            bottom: -5px;
            right: -5px;
            background: #ff69b4;
            color: #000;
            font-size: 10px;
            padding: 2px 5px;
            border-radius: 10px;
            font-weight: bold;
        }
        .btn-like { color: #4caf50; border: 2px solid #4caf50; }
        .btn-like:hover { background: #4caf50; color: #000; }
        .instructions {
            text-align: center;
            padding: 10px;
            color: #666;
            font-size: 11px;
        }
        .location-banner {
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            border-radius: 15px;
            padding: 12px 15px;
            margin-bottom: 15px;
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
            font-size: 12px;
            font-weight: bold;
        }
        .location-status {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            background: #1a1a1a;
            border-left: 3px solid #ff69b4;
            padding: 10px 20px;
            border-radius: 10px;
            color: #fff;
            z-index: 1000;
            display: none;
        }
        .no-cards {
            text-align: center;
            padding: 60px;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .no-cards h3 { color: #ff69b4; margin-bottom: 10px; }
        .no-cards p { color: #666; margin-bottom: 20px; }
        .refresh-btn {
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            color: #000;
            padding: 10px 20px;
            border-radius: 25px;
            text-decoration: none;
            display: inline-block;
            font-weight: bold;
        }
        @keyframes swipeRight { to { transform: translateX(500px) rotate(30deg); opacity: 0; } }
        @keyframes swipeLeft { to { transform: translateX(-500px) rotate(-30deg); opacity: 0; } }
        .swipe-right { animation: swipeRight 0.3s forwards; }
        .swipe-left { animation: swipeLeft 0.3s forwards; }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .match-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.95);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            animation: fadeIn 0.5s;
        }
        .match-animation { text-align: center; animation: bounceIn 0.5s ease; }
        .match-icon { font-size: 80px; animation: heartBeat 0.5s ease infinite; }
        .match-text {
            font-size: 40px;
            font-weight: bold;
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 20px 0;
        }
        .match-names { color: #fff; font-size: 16px; margin: 10px 0; }
        .match-names span { color: #ff69b4; font-weight: bold; }
        .match-buttons { display: flex; gap: 15px; margin-top: 25px; }
        .match-btn {
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            color: #000;
            border: none;
            padding: 10px 25px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
        }
        .match-btn-outline { background: transparent; border: 1px solid #ff69b4; color: #ff69b4; }
        @keyframes bounceIn {
            0% { transform: scale(0.3); opacity: 0; }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); opacity: 1; }
        }
        @keyframes heartBeat {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.2); }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="logo">🔮 Mystery Match</div>
        <div class="nav-links">
            <a href="dashboard.php">Home</a>
            <a href="match.php">Swipe</a>
            <a href="verify.php">Verify</a>
            <a href="preferences.php">Preferences</a>
            <a href="chat.php">Messages</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <div id="location-status" class="location-status"></div>
        
        <?php if(!$has_location): ?>
        <div class="location-banner">
            <div>
                <strong>📍 Find People Near You</strong>
                <p>Enable location to see matches in your area</p>
            </div>
            <button class="location-btn" onclick="requestLocation()">Enable →</button>
        </div>
        <?php endif; ?>
        
        <div class="cards-container" id="cardsContainer">
            <?php if(count($cards) > 0): ?>
                <?php foreach($cards as $index => $card): ?>
                    <div class="swipe-card" data-id="<?php echo $card['user_id']; ?>" data-index="<?php echo $index; ?>" style="z-index: <?php echo 100 - $index; ?>; transform: scale(<?php echo 1 - ($index * 0.02); ?>); opacity: <?php echo 1 - ($index * 0.1); ?>;">
                        <div class="card-content">
                            <div class="card-avatar">
                                🦋
                                <div class="anonymous-badge">🔒 Anonymous</div>
                                <?php if($card['is_verified']): ?>
                                    <div class="verified-overlay">✓ Verified</div>
                                <?php endif; ?>
                            </div>
                            <div class="card-info">
                                <div class="card-name">
                                    <?php echo htmlspecialchars($card['anonymous_name']); ?>
                                    <?php if($card['is_verified']): ?>
                                        <span class="verified-badge">✓ Verified</span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-age">🎂 <?php echo $card['age']; ?> years</div>
                                <?php if(isset($card['distance']) && $card['distance'] > 0): ?>
                                    <div class="card-distance">📍 <?php echo formatDistance($card['distance']); ?> away</div>
                                <?php endif; ?>
                                <div class="card-interests">
                                    <?php 
                                    $interests = explode(',', $card['interests'] ?? '');
                                    foreach($interests as $interest): 
                                        if(trim($interest)):
                                    ?>
                                        <span class="interest-tag">#<?php echo trim(htmlspecialchars($interest)); ?></span>
                                    <?php 
                                        endif;
                                    endforeach; 
                                    ?>
                                </div>
                                <?php if(!empty($card['bio'])): ?>
                                    <div class="card-bio">💭 "<?php echo htmlspecialchars(substr($card['bio'], 0, 120)); ?>"</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-cards">
                    <h3>✨ No More Profiles ✨</h3>
                    <p><?php echo $has_location ? 'No matches found within ' . $max_distance . 'km' : 'Enable location to find matches near you!'; ?></p>
                    <a href="match.php" class="refresh-btn">Refresh →</a>
                </div>
            <?php endif; ?>
        </div>
        
        <?php if(count($cards) > 0): ?>
        <div class="swipe-buttons">
            <button class="swipe-btn btn-pass" onclick="swipe('pass')" title="Pass">✗</button>
            <button class="swipe-btn btn-super-like" onclick="swipe('super_like')" title="Super Like">
                ⭐
                <span class="super-count"><?php echo $super_likes_left; ?></span>
            </button>
            <button class="swipe-btn btn-like" onclick="swipe('like')" title="Like">♥</button>
        </div>
        <div class="instructions">
            👉 Swipe Right → Like | 👈 Swipe Left → Pass | ⭐ Super Like (<?php echo $super_likes_left; ?> left today)
        </div>
        <?php endif; ?>
    </div>
    
    <script>
        let currentCardIndex = 0;
        const cards = document.querySelectorAll('.swipe-card');
        const container = document.getElementById('cardsContainer');
        let isAnimating = false;
        let superLikesLeft = <?php echo $super_likes_left; ?>;
        let currentCard = cards.length > 0 ? cards[currentCardIndex] : null;
        
        let startX = 0, currentX = 0, isDragging = false;
        
        function handleStart(e) {
            if (isAnimating || !currentCard) return;
            startX = e.type === 'mousedown' ? e.clientX : e.touches[0].clientX;
            isDragging = true;
            currentCard.style.transition = 'none';
        }
        
        function handleMove(e) {
            if (!isDragging || isAnimating || !currentCard) return;
            currentX = e.type === 'mousemove' ? e.clientX : e.touches[0].clientX;
            const diff = currentX - startX;
            const rotate = diff * 0.05;
            currentCard.style.transform = `translateX(${diff}px) rotate(${rotate}deg)`;
        }
        
        function handleEnd(e) {
            if (!isDragging || isAnimating || !currentCard) return;
            isDragging = false;
            currentCard.style.transition = 'transform 0.3s';
            const diff = currentX - startX;
            
            if (diff > 100) {
                swipe('like');
            } else if (diff < -100) {
                swipe('pass');
            } else {
                currentCard.style.transform = '';
            }
        }
        
        if (currentCard) {
            currentCard.addEventListener('mousedown', handleStart);
            window.addEventListener('mousemove', handleMove);
            window.addEventListener('mouseup', handleEnd);
            currentCard.addEventListener('touchstart', handleStart);
            window.addEventListener('touchmove', handleMove);
            window.addEventListener('touchend', handleEnd);
        }
        
        function swipe(action) {
            if (isAnimating || currentCardIndex >= cards.length) return;
            
            if (action === 'super_like') {
                if (superLikesLeft <= 0) {
                    alert('⭐ No super likes left today! Come back tomorrow.');
                    return;
                }
                superLikesLeft--;
                const superCountSpan = document.querySelector('.super-count');
                if (superCountSpan) superCountSpan.textContent = superLikesLeft;
            }
            
            isAnimating = true;
            const card = cards[currentCardIndex];
            const userId = card.dataset.id;
            
            if (action === 'like' || action === 'super_like') {
                card.classList.add('swipe-right');
            } else {
                card.classList.add('swipe-left');
            }
            
            fetch('match.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'swipe_action=' + action + '&swiped_id=' + userId
            })
            .then(response => response.json())
            .then(data => {
                if (data.match) {
                    showMatchAnimation(data.match_name);
                    setTimeout(() => { window.location.reload(); }, 2000);
                }
                
                setTimeout(() => {
                    card.remove();
                    currentCardIndex++;
                    
                    if (currentCardIndex < cards.length) {
                        setupNextCard();
                    } else {
                        container.innerHTML = `
                            <div class="no-cards">
                                <h3>✨ No More Profiles ✨</h3>
                                <p>You've swiped through everyone!</p>
                                <a href="match.php" class="refresh-btn">Refresh →</a>
                            </div>
                        `;
                    }
                    isAnimating = false;
                }, 300);
            });
        }
        
        function setupNextCard() {
            currentCard = cards[currentCardIndex];
            if (currentCard) {
                currentCard.style.transform = '';
                currentCard.style.opacity = '1';
                
                function handleStart(e) {
                    if (isAnimating) return;
                    startX = e.type === 'mousedown' ? e.clientX : e.touches[0].clientX;
                    isDragging = true;
                    currentCard.style.transition = 'none';
                }
                
                function handleMove(e) {
                    if (!isDragging || isAnimating) return;
                    currentX = e.type === 'mousemove' ? e.clientX : e.touches[0].clientX;
                    const diff = currentX - startX;
                    const rotate = diff * 0.05;
                    currentCard.style.transform = `translateX(${diff}px) rotate(${rotate}deg)`;
                }
                
                function handleEnd(e) {
                    if (!isDragging || isAnimating) return;
                    isDragging = false;
                    currentCard.style.transition = 'transform 0.3s';
                    const diff = currentX - startX;
                    
                    if (diff > 100) {
                        swipe('like');
                    } else if (diff < -100) {
                        swipe('pass');
                    } else {
                        currentCard.style.transform = '';
                    }
                }
                
                currentCard.addEventListener('mousedown', handleStart);
                window.addEventListener('mousemove', handleMove);
                window.addEventListener('mouseup', handleEnd);
                currentCard.addEventListener('touchstart', handleStart);
                window.addEventListener('touchmove', handleMove);
                window.addEventListener('touchend', handleEnd);
            }
        }
        
        function showMatchAnimation(matchName) {
            const overlay = document.createElement('div');
            overlay.className = 'match-overlay';
            overlay.innerHTML = `
                <div class="match-animation">
                    <div class="match-icon">💕✨🦋✨💕</div>
                    <div class="match-text">IT'S A MATCH!</div>
                    <div class="match-names">You and <span>${escapeHtml(matchName)}</span> liked each other!</div>
                    <div class="match-buttons">
                        <a href="chat.php" class="match-btn">💬 Chat Anonymously</a>
                        <button onclick="closeMatchOverlay()" class="match-btn match-btn-outline">Keep Swiping</button>
                    </div>
                </div>
            `;
            document.body.appendChild(overlay);
            
            window.closeMatchOverlay = function() { overlay.remove(); };
            setTimeout(() => { if (overlay.parentElement) overlay.remove(); }, 5000);
        }
        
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
                                showLocationStatus('✅ Location updated! Finding matches near you...');
                                setTimeout(() => location.reload(), 1500);
                            }
                        });
                    },
                    function(error) {
                        showLocationStatus('📍 Please enable location to find matches near you', 'warning');
                    }
                );
            } else {
                showLocationStatus('📍 Geolocation not supported', 'error');
            }
        }
        
        function showLocationStatus(message, type = 'success') {
            const statusDiv = document.getElementById('location-status');
            if (statusDiv) {
                statusDiv.innerHTML = message;
                statusDiv.style.display = 'block';
                if (type === 'warning') statusDiv.style.borderLeftColor = '#ff9800';
                else if (type === 'error') statusDiv.style.borderLeftColor = '#ff4444';
                else statusDiv.style.borderLeftColor = '#4caf50';
                setTimeout(() => { statusDiv.style.display = 'none'; }, 3000);
            }
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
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