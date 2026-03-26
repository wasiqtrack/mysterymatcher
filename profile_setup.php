<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

function generateAnonymousName() {
    $adjectives = ['Wild', 'Silent', 'Brave', 'Gentle', 'Swift', 'Bright', 'Calm', 'Wise', 'Bold', 'Kind', 'Mystic', 'Shadow'];
    $nouns = ['Phoenix', 'Wolf', 'Eagle', 'Tiger', 'Star', 'Moon', 'Forest', 'Ocean', 'Mountain', 'Dreamer', 'Wanderer'];
    
    $adj = $adjectives[array_rand($adjectives)];
    $noun = $nouns[array_rand($nouns)];
    $number = rand(100, 999);
    
    return $adj . $noun . $number;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $anonymous_name = generateAnonymousName();
    $age = $_POST['age'];
    $gender = $_POST['gender'];
    $religion = $_POST['religion'];
    $interests = $_POST['interests'];
    $bio = $_POST['bio'];
    $looking_for = $_POST['looking_for'];
    
    $stmt = $conn->prepare("INSERT INTO profiles (user_id, anonymous_name, age, gender, religion, interests, bio, looking_for) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isisssss", $user_id, $anonymous_name, $age, $gender, $religion, $interests, $bio, $looking_for);
    
    if ($stmt->execute()) {
        $pref_stmt = $conn->prepare("INSERT INTO preferences (user_id) VALUES (?)");
        $pref_stmt->bind_param("i", $user_id);
        $pref_stmt->execute();
        
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Error creating profile!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Profile - Mystery Match</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: #000000;
            border-radius: 20px;
            padding: 40px;
            border: 1px solid #ff69b4;
        }
        h1 {
            text-align: center;
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
        }
        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
        }
        label {
            display: block;
            margin: 15px 0 5px;
            color: #fff;
            font-weight: 500;
        }
        input, select, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ff69b4;
            border-radius: 8px;
            font-size: 16px;
            background: #1a1a1a;
            color: #fff;
        }
        input::placeholder, textarea::placeholder { color: #666; }
        textarea {
            resize: vertical;
            min-height: 80px;
        }
        button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            margin-top: 20px;
        }
        .error {
            color: #ff69b4;
            text-align: center;
            margin: 10px 0;
        }
        .note {
            text-align: center;
            color: #666;
            font-size: 12px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔮 Create Your Anonymous Profile</h1>
        <p class="subtitle">No one will know your identity</p>
        
        <?php if(isset($error)) echo "<p class='error'>$error</p>"; ?>
        
        <form method="POST">
            <label>Age</label>
            <input type="number" name="age" min="18" max="100" required>
            
            <label>Gender</label>
            <select name="gender" required>
                <option value="male">Male</option>
                <option value="female">Female</option>
                <option value="non-binary">Non-binary</option>
            </select>
            
            <label>Religion (Optional)</label>
            <input type="text" name="religion" placeholder="e.g., Christian, Muslim, Hindu, Buddhist">
            
            <label>Interests (comma separated)</label>
            <input type="text" name="interests" placeholder="e.g., music, travel, reading, sports" required>
            
            <label>Bio</label>
            <textarea name="bio" placeholder="Tell us about yourself..."></textarea>
            
            <label>Looking for</label>
            <select name="looking_for" required>
                <option value="any">Anyone</option>
                <option value="male">Men</option>
                <option value="female">Women</option>
            </select>
            
            <button type="submit">Start Mystery Match</button>
        </form>
        
        <p class="note">✨ You'll get an anonymous name like "WildPhoenix742" ✨</p>
    </div>
</body>
</html>