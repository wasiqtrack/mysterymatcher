<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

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

// Get user preferences
$stmt = $conn->prepare("SELECT * FROM preferences WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$preferences = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get users that haven't been swiped yet (anonymous only)
$query = "
    SELECT p.*, 
           TIMESTAMPDIFF(YEAR, FROM_DAYS(DATEDIFF(NOW(), p.age)), NOW()) as current_age,
           (SELECT swipe_type FROM swipes WHERE swiper_id = ? AND swiped_id = p.user_id) as already_swiped
    FROM profiles p
    WHERE p.user_id != ? 
      AND p.user_id NOT IN (
          SELECT swiped_id FROM swipes WHERE swiper_id = ?
      )
      AND p.id IS NOT NULL
    ORDER BY RAND()
    LIMIT 20
";

$stmt = $conn->prepare($query);
$stmt->bind_param("iii", $user_id, $user_id, $user_id);
$stmt->execute();
$potential_matches = $stmt->get_result();
$cards = [];
while ($row = $potential_matches->fetch_assoc()) {
    $cards[] = $row;
}
$stmt->close();

// Get today's super like count
$stmt = $conn->prepare("SELECT COUNT(*) as super_count FROM super_likes WHERE user_id = ? AND DATE(used_at) = CURDATE()");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$super_count = $stmt->get_result()->fetch_assoc()['super_count'];
$super_likes_left = max(0, 3 - $super_count);
$stmt->close();

// Handle swipe action
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && isset($_POST['swiped_id'])) {
    $action = $_POST['action'];
    $swiped_id = intval($_POST['swiped_id']);
    $response = ['success' => false, 'match' => false];
    
    if ($action == 'like' || $action == 'super_like' || $action == 'pass') {
        // Record the swipe
        $stmt = $conn->prepare("INSERT INTO swipes (swiper_id, swiped_id, swipe_type) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $user_id, $swiped_id, $action);
        $stmt->execute();
        $stmt->close();
        
        // If super like, record usage
        if ($action == 'super_like') {
            $stmt = $conn->prepare("INSERT INTO super_likes (user_id) VALUES (?)");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();
        }
        
        // Check if it's a mutual match (the other person also liked)
        if ($action == 'like' || $action == 'super_like') {
            $stmt = $conn->prepare("SELECT * FROM swipes WHERE swiper_id = ? AND swiped_id = ? AND swipe_type IN ('like', 'super_like')");
            $stmt->bind_param("ii", $swiped_id, $user_id);
            $stmt->execute();
            $mutual = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            
            if ($mutual) {
                // It's a match! Create anonymous match record
                $stmt = $conn->prepare("INSERT INTO anonymous_matches (user1_id, user2_id, match_score, status, is_revealed) VALUES (?, ?, 100, 'accepted', 0)");
                $stmt->bind_param("ii", $user_id, $swiped_id);
                $stmt->execute();
                $match_id = $stmt->insert_id;
                $stmt->close();
                
                // Get both users' anonymous names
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
                
                // Create notifications for both users (still anonymous)
                if (file_exists('create_notification.php')) {
                    require_once 'create_notification.php';
                    createNotification($conn, $user_id, 'match', "✨ It's a match! You and " . $user2['anonymous_name'] . " both liked each other! Start chatting anonymously!", "chat.php?user=" . $swiped_id . "&name=" . urlencode($user2['anonymous_name']));
                    createNotification($conn, $swiped_id, 'match', "✨ It's a match! You and " . $user1['anonymous_name'] . " both liked each other! Start chatting anonymously!", "chat.php?user=" . $user_id . "&name=" . urlencode($user1['anonymous_name']));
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
    <title>Anonymous Swipe - Mystery Match</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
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
            border-bottom: 1px solid rgba(255, 105, 180, 0.2);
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
            margin-left: 24px;
            transition: all 0.3s;
            font-size: 14px;
            opacity: 0.7;
        }
        
        .nav-links a:hover {
            opacity: 1;
            color: #ff69b4;
        }
        
        .container {
            max-width: 500px;
            margin: 0 auto;
            padding: 20px;
            height: calc(100vh - 60px);
            display: flex;
            flex-direction: column;
            position: relative;
        }
        
        /* Swipe Card Container */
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
        
        .swipe-card:active {
            cursor: grabbing;
        }
        
        .card-content {
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .card-avatar {
            flex: 2;
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 100px;
            position: relative;
        }
        
        .anonymous-badge {
            position: absolute;
            bottom: 20px;
            background: rgba(0,0,0,0.7);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            color: #ff69b4;
        }
        
        .card-info {
            padding: 20px;
            background: #000000;
        }
        
        .card-name {
            font-size: 28px;
            font-weight: bold;
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 8px;
        }
        
        .card-age {
            color: #fff;
            font-size: 16px;
            margin-bottom: 12px;
            opacity: 0.8;
        }
        
        .card-interests {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 15px 0;
        }
        
        .interest-tag {
            background: #1a1a1a;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            color: #ff69b4;
            border: 1px solid rgba(255,105,180,0.3);
        }
        
        .card-bio {
            color: #888;
            font-size: 14px;
            line-height: 1.5;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid rgba(255,105,180,0.2);
        }
        
        /* Swipe Buttons */
        .swipe-buttons {
            display: flex;
            justify-content: center;
            gap: 30px;
            padding: 20px;
            background: #000000;
            border-radius: 50px;
            margin-top: auto;
        }
        
        .swipe-btn {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            border: none;
            font-size: 32px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #1a1a1a;
        }
        
        .swipe-btn:hover {
            transform: scale(1.1);
        }
        
        .btn-pass {
            color: #ff4444;
            border: 2px solid #ff4444;
        }
        
        .btn-pass:hover {
            background: #ff4444;
            color: #000;
        }
        
        .btn-super-like {
            color: #ff69b4;
            border: 2px solid #ff69b4;
            position: relative;
        }
        
        .btn-super-like:hover {
            background: #ff69b4;
            color: #000;
        }
        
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
        
        .btn-like {
            color: #4caf50;
            border: 2px solid #4caf50;
        }
        
        .btn-like:hover {
            background: #4caf50;
            color: #000;
        }
        
        /* Match Animation */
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
        
        .match-animation {
            text-align: center;
            animation: bounceIn 0.5s ease;
        }
        
        .match-icon {
            font-size: 100px;
            animation: heartBeat 0.5s ease infinite;
        }
        
        .match-text {
            font-size: 48px;
            font-weight: bold;
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 20px 0;
        }
        
        .match-names {
            color: #fff;
            font-size: 18px;
            margin: 10px 0;
        }
        
        .match-names span {
            color: #ff69b4;
            font-weight: bold;
        }
        
        .match-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .match-btn {
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            color: #000;
            border: none;
            padding: 12px 30px;
            border-radius: 30px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: transform 0.2s;
        }
        
        .match-btn:hover {
            transform: scale(1.05);
        }
        
        .match-btn-outline {
            background: transparent;
            border: 1px solid #ff69b4;
            color: #ff69b4;
        }
        
        @keyframes bounceIn {
            0% { transform: scale(0.3); opacity: 0; }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); opacity: 1; }
        }
        
        @keyframes heartBeat {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.2); }
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .no-cards {
            text-align: center;
            padding: 60px;
            background: #000000;
            border: 1px solid #ff69b4;
            border-radius: 20px;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .no-cards h3 {
            color: #ff69b4;
            margin-bottom: 15px;
            font-size: 24px;
        }
        
        .no-cards p {
            color: #666;
            margin-bottom: 20px;
        }
        
        .reset-btn {
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            color: #000;
            padding: 12px 30px;
            border-radius: 25px;
            text-decoration: none;
            display: inline-block;
            font-weight: bold;
        }
        
        /* Swipe Animation Classes */
        .swipe-right {
            animation: swipeRight 0.3s forwards;
        }
        
        .swipe-left {
            animation: swipeLeft 0.3s forwards;
        }
        
        @keyframes swipeRight {
            to {
                transform: translateX(500px) rotate(30deg);
                opacity: 0;
            }
        }
        
        @keyframes swipeLeft {
            to {
                transform: translateX(-500px) rotate(-30deg);
                opacity: 0;
            }
        }
        
        /* Instructions */
        .instructions {
            text-align: center;
            margin-top: 10px;
            color: #666;
            font-size: 12px;
        }
        
        .privacy-note {
            text-align: center;
            margin-top: 10px;
            color: #ff69b4;
            font-size: 11px;
            opacity: 0.7;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="logo">🔮 Mystery Match</div>
        <div class="nav-links">
            <a href="dashboard.php">Home</a>
            <a href="swipe.php">Swipe</a>
            <a href="match.php">Matches</a>
            <a href="ai_chat.php">AI Practice</a>
            <a href="chat.php">Messages</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <div class="cards-container" id="cardsContainer">
            <?php if(count($cards) > 0): ?>
                <?php foreach($cards as $index => $card): ?>
                    <div class="swipe-card" data-id="<?php echo $card['user_id']; ?>" data-index="<?php echo $index; ?>" style="z-index: <?php echo 100 - $index; ?>; transform: scale(<?php echo 1 - ($index * 0.02); ?>); opacity: <?php echo 1 - ($index * 0.1); ?>;">
                        <div class="card-content">
                            <div class="card-avatar">
                                🦋
                                <div class="anonymous-badge">🔒 Anonymous</div>
                            </div>
                            <div class="card-info">
                                <div class="card-name"><?php echo htmlspecialchars($card['anonymous_name']); ?></div>
                                <div class="card-age">🎂 Age: <?php echo $card['age']; ?> years</div>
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
                                    <div class="card-bio">
                                        💭 "<?php echo htmlspecialchars(substr($card['bio'], 0, 150)); ?>"
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-cards">
                    <h3>✨ No More Anonymous Profiles ✨</h3>
                    <p>You've swiped through everyone in your area!</p>
                    <p>Check back later for new mystery matches</p>
                    <a href="swipe.php" class="reset-btn">Refresh →</a>
                </div>
            <?php endif; ?>
        </div>
        
        <?php if(count($cards) > 0): ?>
        <div class="swipe-buttons">
            <button class="swipe-btn btn-pass" onclick="swipe('pass')" title="Pass - Left Swipe">✗</button>
            <button class="swipe-btn btn-super-like" onclick="swipe('super_like')" title="Super Like - ⭐">
                ⭐
                <span class="super-count"><?php echo $super_likes_left; ?></span>
            </button>
            <button class="swipe-btn btn-like" onclick="swipe('like')" title="Like - Right Swipe">♥</button>
        </div>
        <div class="instructions">
            👉 Swipe Right → Like | 👈 Swipe Left → Pass | ⭐ Super Like (<?php echo $super_likes_left; ?> left today)
        </div>
        <div class="privacy-note">
            🔒 All profiles are anonymous. You'll only match if you both like each other!
        </div>
        <?php endif; ?>
    </div>
    
    <script>
        let currentCardIndex = 0;
        const cards = document.querySelectorAll('.swipe-card');
        const container = document.getElementById('cardsContainer');
        let isAnimating = false;
        let superLikesLeft = <?php echo $super_likes_left; ?>;
        
        // Touch/drag swipe functionality
        let startX = 0;
        let currentX = 0;
        let isDragging = false;
        let currentCard = cards.length > 0 ? cards[currentCardIndex] : null;
        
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
                    alert('⭐ No super likes left today! Come back tomorrow for more.');
                    return;
                }
                superLikesLeft--;
                const superCountSpan = document.querySelector('.super-count');
                if (superCountSpan) superCountSpan.textContent = superLikesLeft;
            }
            
            isAnimating = true;
            const card = cards[currentCardIndex];
            const userId = card.dataset.id;
            
            // Add swipe animation
            if (action === 'like' || action === 'super_like') {
                card.classList.add('swipe-right');
            } else {
                card.classList.add('swipe-left');
            }
            
            // Send swipe to server
            fetch('swipe.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=' + action + '&swiped_id=' + userId
            })
            .then(response => response.json())
            .then(data => {
                if (data.match) {
                    showMatchAnimation(data.match_name);
                }
                
                // Remove current card after animation
                setTimeout(() => {
                    card.remove();
                    currentCardIndex++;
                    
                    if (currentCardIndex < cards.length) {
                        setupNextCard();
                    } else {
                        // No more cards
                        container.innerHTML = `
                            <div class="no-cards">
                                <h3>✨ No More Anonymous Profiles ✨</h3>
                                <p>You've swiped through everyone!</p>
                                <p>New mystery matches will appear soon</p>
                                <a href="swipe.php" class="reset-btn">Refresh →</a>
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
                
                // Reset event listeners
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
                    <div class="match-names" style="font-size: 14px;">🔒 Both of you are still anonymous</div>
                    <div class="match-buttons">
                        <a href="chat.php" class="match-btn">💬 Chat Anonymously</a>
                        <button onclick="closeMatchOverlay()" class="match-btn match-btn-outline">Keep Swiping</button>
                    </div>
                </div>
            `;
            document.body.appendChild(overlay);
            
            window.closeMatchOverlay = function() {
                overlay.remove();
            };
            
            // Auto close after 5 seconds
            setTimeout(() => {
                if (overlay.parentElement) overlay.remove();
            }, 5000);
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>
</html>