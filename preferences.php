<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get current preferences
$stmt = $conn->prepare("SELECT * FROM preferences WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$preferences = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Update preferences
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $age_min = intval($_POST['age_min']);
    $age_max = intval($_POST['age_max']);
    $preferred_gender = $_POST['preferred_gender'];
    $preferred_religion = $_POST['preferred_religion'];
    $max_distance = intval($_POST['max_distance']);
    
    if ($preferences) {
        $stmt = $conn->prepare("UPDATE preferences SET age_min = ?, age_max = ?, preferred_gender = ?, preferred_religion = ?, max_distance = ? WHERE user_id = ?");
        $stmt->bind_param("iissii", $age_min, $age_max, $preferred_gender, $preferred_religion, $max_distance, $user_id);
    } else {
        $stmt = $conn->prepare("INSERT INTO preferences (user_id, age_min, age_max, preferred_gender, preferred_religion, max_distance) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iiissi", $user_id, $age_min, $age_max, $preferred_gender, $preferred_religion, $max_distance);
    }
    
    if ($stmt->execute()) {
        $success = "Preferences updated successfully!";
        // Refresh preferences
        $stmt = $conn->prepare("SELECT * FROM preferences WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $preferences = $stmt->get_result()->fetch_assoc();
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preferences - Mystery Match</title>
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
            max-width: 600px;
            margin: 50px auto;
            padding: 0 20px;
        }
        .preferences-card {
            background: #000000;
            border: 1px solid #ff69b4;
            border-radius: 20px;
            padding: 40px;
        }
        h1 {
            text-align: center;
            color: #ff69b4;
            margin-bottom: 10px;
        }
        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 25px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #fff;
            font-weight: 500;
        }
        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ff69b4;
            border-radius: 10px;
            font-size: 16px;
            background: #1a1a1a;
            color: #fff;
        }
        input:focus, select:focus {
            outline: none;
            border-color: #ff1493;
        }
        .age-range {
            display: flex;
            gap: 15px;
        }
        .age-range .form-group {
            flex: 1;
        }
        button {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            color: #000;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.3s;
        }
        button:hover {
            transform: translateY(-2px);
        }
        .success {
            background: rgba(76, 175, 80, 0.2);
            color: #4caf50;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid #4caf50;
        }
        .info-text {
            font-size: 12px;
            color: #888;
            margin-top: 5px;
        }
        /* Distance slider styling */
        .distance-slider {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        input[type="range"] {
            flex: 1;
            -webkit-appearance: none;
            height: 4px;
            background: #ff69b4;
            border-radius: 2px;
            outline: none;
        }
        input[type="range"]::-webkit-slider-thumb {
            -webkit-appearance: none;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #ff69b4;
            cursor: pointer;
            border: 2px solid #fff;
        }
        .distance-value {
            width: 80px;
            text-align: center;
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
    
    <div class="container">
        <div class="preferences-card">
            <h1>⚙️ Match Preferences</h1>
            <p class="subtitle">Set your preferences to find better matches</p>
            
            <?php if(isset($success)): ?>
                <div class="success">✓ <?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="age-range">
                    <div class="form-group">
                        <label>Minimum Age</label>
                        <input type="number" name="age_min" min="18" max="100" value="<?php echo $preferences['age_min'] ?? 18; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Maximum Age</label>
                        <input type="number" name="age_max" min="18" max="100" value="<?php echo $preferences['age_max'] ?? 30; ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Preferred Gender</label>
                    <select name="preferred_gender">
                        <option value="any" <?php echo ($preferences['preferred_gender'] ?? 'any') == 'any' ? 'selected' : ''; ?>>Any Gender</option>
                        <option value="male" <?php echo ($preferences['preferred_gender'] ?? '') == 'male' ? 'selected' : ''; ?>>Male</option>
                        <option value="female" <?php echo ($preferences['preferred_gender'] ?? '') == 'female' ? 'selected' : ''; ?>>Female</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Preferred Religion (Optional)</label>
                    <input type="text" name="preferred_religion" placeholder="e.g., Christian, Muslim, Hindu, or leave empty" value="<?php echo htmlspecialchars($preferences['preferred_religion'] ?? ''); ?>">
                    <div class="info-text">Leave empty to match with any religion</div>
                </div>
                
                <div class="form-group">
                    <label>📍 Maximum Distance</label>
                    <div class="distance-slider">
                        <input type="range" name="max_distance" id="distanceSlider" min="1" max="200" value="<?php echo $preferences['max_distance'] ?? 50; ?>" oninput="distanceValue.value = this.value">
                        <input type="number" name="max_distance" id="distanceValue" value="<?php echo $preferences['max_distance'] ?? 50; ?>" class="distance-value" min="1" max="200" oninput="distanceSlider.value = this.value">
                        <span>km</span>
                    </div>
                    <div class="info-text">Show people within this distance from you. Enable location in your profile to use this feature.</div>
                </div>
                
                <button type="submit">Save Preferences</button>
            </form>
        </div>
    </div>
</body>
</html>