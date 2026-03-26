<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get random icebreaker
$stmt = $conn->prepare("SELECT * FROM icebreaker_questions WHERE is_active = 1 ORDER BY RAND() LIMIT 1");
$stmt->execute();
$icebreaker = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get categories
$stmt = $conn->prepare("SELECT DISTINCT category FROM icebreaker_questions WHERE category IS NOT NULL");
$stmt->execute();
$categories = $stmt->get_result();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Icebreakers - Mystery Match</title>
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
            transition: color 0.3s;
        }
        .nav-links a:hover { color: #ff69b4; }
        .container {
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
        }
        .icebreaker-card {
            background: #000000;
            border: 1px solid #ff69b4;
            border-radius: 24px;
            padding: 40px;
            text-align: center;
        }
        .icebreaker-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }
        .icebreaker-question {
            font-size: 28px;
            color: #ff69b4;
            margin-bottom: 30px;
            line-height: 1.4;
        }
        .icebreaker-category {
            display: inline-block;
            background: rgba(255,105,180,0.2);
            color: #ff69b4;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            margin-bottom: 20px;
        }
        .btn {
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            color: #000;
            border: none;
            padding: 12px 30px;
            border-radius: 30px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin: 10px;
            transition: transform 0.2s;
        }
        .btn:hover { transform: scale(1.05); }
        .btn-outline {
            background: transparent;
            border: 1px solid #ff69b4;
            color: #ff69b4;
        }
        .categories {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
            margin-top: 30px;
        }
        .category-btn {
            background: #1a1a1a;
            color: #fff;
            border: 1px solid #ff69b4;
            padding: 8px 16px;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .category-btn:hover {
            background: #ff69b4;
            color: #000;
        }
        .copy-btn {
            background: #1a1a1a;
            color: #ff69b4;
            border: 1px solid #ff69b4;
            padding: 10px 20px;
            border-radius: 25px;
            cursor: pointer;
            margin-top: 20px;
        }
        .toast {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            background: #4caf50;
            color: #fff;
            padding: 10px 20px;
            border-radius: 10px;
            display: none;
            z-index: 1000;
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
        <div class="icebreaker-card">
            <div class="icebreaker-icon">💬✨</div>
            <?php if($icebreaker): ?>
                <div class="icebreaker-category">📁 <?php echo htmlspecialchars($icebreaker['category'] ?? 'General'); ?></div>
                <div class="icebreaker-question" id="questionText">
                    "<?php echo htmlspecialchars($icebreaker['question']); ?>"
                </div>
                <button class="copy-btn" onclick="copyToClipboard()">📋 Copy Question</button>
                <div>
                    <button class="btn" onclick="location.reload()">🎲 Random Question</button>
                </div>
            <?php else: ?>
                <div class="icebreaker-question">No icebreaker questions available</div>
            <?php endif; ?>
        </div>
        
        <div class="categories">
            <h3 style="color: #fff; width: 100%; text-align: center; margin: 20px 0 10px;">Browse by Category</h3>
            <?php while($cat = $categories->fetch_assoc()): ?>
                <button class="category-btn" onclick="loadByCategory('<?php echo htmlspecialchars($cat['category']); ?>')">
                    <?php echo htmlspecialchars($cat['category']); ?>
                </button>
            <?php endwhile; ?>
        </div>
    </div>
    
    <div id="toast" class="toast">📋 Copied to clipboard!</div>
    
    <script>
        function copyToClipboard() {
            const question = document.getElementById('questionText').innerText;
            navigator.clipboard.writeText(question);
            const toast = document.getElementById('toast');
            toast.style.display = 'block';
            setTimeout(() => {
                toast.style.display = 'none';
            }, 2000);
        }
        
        function loadByCategory(category) {
            window.location.href = 'icebreakers.php?category=' + encodeURIComponent(category);
        }
    </script>
</body>
</html>