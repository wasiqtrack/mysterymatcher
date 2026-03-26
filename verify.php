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
$stmt->close();

// Get verification status
$stmt = $conn->prepare("SELECT is_verified, verification_status, verification_photo FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$is_verified = $user['is_verified'] ?? false;
$verification_status = $user['verification_status'] ?? 'none';
$has_submitted_photo = !empty($user['verification_photo']);

// Handle verification submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['verification_photo'])) {
    $target_dir = "uploads/verification/";
    
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $pose_type = $_POST['pose_type'] ?? 'selfie';
    $file = $_FILES['verification_photo'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
    
    if (in_array($file_extension, $allowed_extensions)) {
        $new_filename = "verification_" . $user_id . "_" . time() . "." . $file_extension;
        $target_file = $target_dir . $new_filename;
        
        if (move_uploaded_file($file['tmp_name'], $target_file)) {
            // Delete old verification requests
            $stmt = $conn->prepare("DELETE FROM verification_requests WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();
            
            // Insert new request
            $stmt = $conn->prepare("INSERT INTO verification_requests (user_id, photo_path, pose_type) VALUES (?, ?, ?)");
            $stmt->bind_param("iss", $user_id, $new_filename, $pose_type);
            $stmt->execute();
            $stmt->close();
            
            // Update user status
            $stmt = $conn->prepare("UPDATE users SET verification_status = 'pending', verification_requested_at = NOW(), verification_photo = ? WHERE id = ?");
            $stmt->bind_param("si", $new_filename, $user_id);
            $stmt->execute();
            $stmt->close();
            
            $success = "Verification photo submitted! Our team will review it within 24 hours.";
            
            // Refresh user data
            $stmt = $conn->prepare("SELECT is_verified, verification_status, verification_photo FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            
            $verification_status = 'pending';
            $has_submitted_photo = true;
        } else {
            $error = "Failed to upload photo.";
        }
    } else {
        $error = "Only JPG, PNG, WebP files are allowed.";
    }
}

// Handle retry (clear verification and try again)
if (isset($_GET['action']) && $_GET['action'] == 'retry') {
    $stmt = $conn->prepare("UPDATE users SET verification_status = NULL, verification_photo = NULL WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
    
    $stmt = $conn->prepare("DELETE FROM verification_requests WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: verify.php");
    exit();
}

$poses = [
    ['name' => 'Peace Sign', 'emoji' => '✌️', 'description' => 'Hold up a peace sign next to your face'],
    ['name' => 'Thumbs Up', 'emoji' => '👍', 'description' => 'Give a thumbs up while smiling'],
    ['name' => 'Heart Hands', 'emoji' => '💕', 'description' => 'Make a heart shape with your hands'],
    ['name' => 'V Sign', 'emoji' => '✌️', 'description' => 'Show the V sign with one hand'],
];
$random_pose = $poses[array_rand($poses)];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Get Verified - Mystery Match</title>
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
        }
        .nav-links a:hover { color: #ff69b4; }
        .container {
            max-width: 600px;
            margin: 30px auto;
            padding: 20px;
        }
        .verification-card {
            background: #000000;
            border: 1px solid #ff69b4;
            border-radius: 24px;
            padding: 30px;
            text-align: center;
        }
        .verified-badge {
            display: inline-block;
            background: #4caf50;
            color: #fff;
            padding: 5px 15px;
            border-radius: 30px;
            font-size: 12px;
            margin-bottom: 20px;
        }
        .pending-badge {
            display: inline-block;
            background: #ff9800;
            color: #fff;
            padding: 5px 15px;
            border-radius: 30px;
            font-size: 12px;
            margin-bottom: 20px;
        }
        .not-verified-badge {
            display: inline-block;
            background: #ff69b4;
            color: #000;
            padding: 5px 15px;
            border-radius: 30px;
            font-size: 12px;
            margin-bottom: 20px;
        }
        .rejected-badge {
            display: inline-block;
            background: #ff4444;
            color: #fff;
            padding: 5px 15px;
            border-radius: 30px;
            font-size: 12px;
            margin-bottom: 20px;
        }
        .pose-example {
            background: #1a1a1a;
            border-radius: 20px;
            padding: 20px;
            margin: 20px 0;
        }
        .pose-icon { font-size: 60px; margin-bottom: 10px; }
        .pose-name { font-size: 18px; color: #ff69b4; margin-bottom: 5px; }
        .pose-description { color: #888; font-size: 14px; }
        .upload-area {
            border: 2px dashed #ff69b4;
            border-radius: 20px;
            padding: 40px;
            margin: 20px 0;
            cursor: pointer;
            transition: all 0.3s;
        }
        .upload-area:hover { background: #1a1a1a; border-color: #ff1493; }
        .upload-icon { font-size: 48px; margin-bottom: 15px; }
        .file-input { display: none; }
        .camera-options {
            display: flex;
            gap: 15px;
            margin: 20px 0;
            flex-wrap: wrap;
            justify-content: center;
        }
        .camera-btn {
            background: #1a1a1a;
            border: 1px solid #ff69b4;
            color: #ff69b4;
            padding: 10px 20px;
            border-radius: 30px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }
        .camera-btn:hover {
            background: #ff69b4;
            color: #000;
        }
        .preview-image {
            max-width: 100%;
            max-height: 300px;
            border-radius: 15px;
            margin: 15px 0;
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
            width: 100%;
            margin-top: 15px;
        }
        .btn:disabled { opacity: 0.5; cursor: not-allowed; }
        .btn-secondary {
            background: transparent;
            border: 1px solid #ff69b4;
            color: #ff69b4;
        }
        .btn-danger {
            background: #ff4444;
            color: #fff;
        }
        .success {
            background: rgba(76, 175, 80, 0.2);
            color: #4caf50;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .error {
            background: rgba(255, 68, 68, 0.2);
            color: #ff4444;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .verification-tips {
            text-align: left;
            margin-top: 20px;
            padding: 15px;
            background: #1a1a1a;
            border-radius: 15px;
        }
        .verification-tips h4 { color: #ff69b4; margin-bottom: 10px; }
        .verification-tips ul { padding-left: 20px; color: #888; }
        .verification-tips li { margin: 8px 0; }
        .video-preview {
            width: 100%;
            max-height: 400px;
            border-radius: 15px;
            margin: 15px 0;
            background: #1a1a1a;
        }
        .capture-btn {
            background: #ff69b4;
            color: #000;
            border: none;
            padding: 10px 20px;
            border-radius: 30px;
            cursor: pointer;
            margin: 10px;
        }
        .action-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="logo">🔮 Mystery Match</div>
        <div class="nav-links">
            <a href="dashboard.php">Home</a>
            <a href="match.php">Swipe</a>
            <a href="verify.php">Get Verified</a>
            <a href="preferences.php">Preferences</a>
            <a href="chat.php">Messages</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <div class="verification-card">
            <?php if($is_verified): ?>
                <div class="verified-badge">✓ VERIFIED ✓</div>
                <h2 style="color: #fff; margin-bottom: 15px;">You're Verified!</h2>
                <p style="color: #888;">Your account has been verified. You have a verified badge on your profile!</p>
                <div style="font-size: 60px; margin: 20px 0;">🏆✨</div>
                <p style="color: #ff69b4;">Other users can trust you're real!</p>
                
            <?php elseif($verification_status == 'pending' && $has_submitted_photo): ?>
                <div class="pending-badge">⏳ PENDING REVIEW</div>
                <h2 style="color: #fff; margin-bottom: 15px;">Verification in Progress</h2>
                <p style="color: #888;">Your verification photo is being reviewed by our team.</p>
                <p style="color: #ff69b4; margin-top: 10px;">This usually takes 24-48 hours.</p>
                <div style="font-size: 50px; margin: 20px 0;">⏰</div>
                <a href="?action=retry" class="btn btn-secondary" style="display: inline-block; text-decoration: none;">Cancel & Try Again</a>
                
            <?php elseif($verification_status == 'rejected'): ?>
                <div class="rejected-badge">⚠️ NEEDS REVIEW</div>
                <h2 style="color: #fff; margin-bottom: 15px;">Verification Failed</h2>
                <p style="color: #ff4444;">Your verification photo was not accepted.</p>
                <p style="color: #888;">Please try again with a clear photo following the pose instructions.</p>
                <div style="margin: 20px 0;">
                    <a href="?action=retry" class="btn btn-secondary" style="display: inline-block; text-decoration: none;">Try Again</a>
                </div>
                
            <?php else: ?>
                <div class="not-verified-badge">⚠️ NOT VERIFIED</div>
                <h2 style="color: #ff69b4; margin-bottom: 10px;">✨ Get Verified ✨</h2>
                <p style="color: #888; margin-bottom: 20px;">Show others you're a real person</p>
                
                <?php if(isset($success)): ?>
                    <div class="success">✓ <?php echo $success; ?></div>
                <?php endif; ?>
                <?php if(isset($error)): ?>
                    <div class="error">⚠️ <?php echo $error; ?></div>
                <?php endif; ?>
                
                <div class="pose-example">
                    <div class="pose-icon"><?php echo $random_pose['emoji']; ?></div>
                    <div class="pose-name"><?php echo $random_pose['name']; ?></div>
                    <div class="pose-description"><?php echo $random_pose['description']; ?></div>
                </div>
                
                <div class="camera-options">
                    <button class="camera-btn" onclick="openCamera()">📸 Open Camera</button>
                    <button class="camera-btn" onclick="document.getElementById('photoInput').click()">📁 Upload Photo</button>
                </div>
                
                <div id="cameraContainer" style="display: none;">
                    <video id="video" class="video-preview" autoplay playsinline></video>
                    <canvas id="canvas" style="display: none;"></canvas>
                    <div class="action-buttons">
                        <button class="capture-btn" onclick="capturePhoto()">📸 Take Photo</button>
                        <button class="capture-btn" onclick="closeCamera()">❌ Cancel</button>
                    </div>
                </div>
                
                <form method="POST" enctype="multipart/form-data" id="verificationForm">
                    <input type="file" name="verification_photo" id="photoInput" class="file-input" accept="image/*" onchange="previewPhoto(this)">
                    <input type="hidden" name="pose_type" value="<?php echo $random_pose['name']; ?>">
                    <div id="previewContainer"></div>
                    <button type="submit" class="btn" id="submitBtn" disabled>Submit for Verification</button>
                </form>
                
                <div class="verification-tips">
                    <h4>📋 Tips for Quick Verification:</h4>
                    <ul>
                        <li>Make sure your face is clearly visible</li>
                        <li>Hold the <?php echo $random_pose['name']; ?> pose exactly as shown</li>
                        <li>Take photo in good lighting</li>
                        <li>No filters or editing</li>
                        <li>Only you in the photo</li>
                    </ul>
                </div>
            <?php endif; ?>
            
            <div class="verification-tips" style="margin-top: 15px;">
                <p style="color: #666; font-size: 12px;">🔒 Your verification photo is private and only used to confirm you're real</p>
            </div>
        </div>
    </div>
    
    <script>
        let stream = null;
        const video = document.getElementById('video');
        const canvas = document.getElementById('canvas');
        const cameraContainer = document.getElementById('cameraContainer');
        const photoInput = document.getElementById('photoInput');
        const previewContainer = document.getElementById('previewContainer');
        const submitBtn = document.getElementById('submitBtn');
        
        function openCamera() {
            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                navigator.mediaDevices.getUserMedia({ video: true })
                    .then(function(mediaStream) {
                        stream = mediaStream;
                        video.srcObject = mediaStream;
                        cameraContainer.style.display = 'block';
                        video.play();
                    })
                    .catch(function(err) {
                        alert("Camera access denied. Please allow camera access or upload a photo instead.");
                        console.log("Camera error: ", err);
                    });
            } else {
                alert("Camera not supported on this device. Please upload a photo instead.");
            }
        }
        
        function closeCamera() {
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
                stream = null;
            }
            cameraContainer.style.display = 'none';
            video.srcObject = null;
        }
        
        function capturePhoto() {
            const context = canvas.getContext('2d');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
            
            canvas.toBlob(function(blob) {
                const file = new File([blob], "camera_selfie.jpg", { type: "image/jpeg" });
                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(file);
                photoInput.files = dataTransfer.files;
                
                // Trigger preview
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewContainer.innerHTML = `
                        <div style="margin: 15px 0;">
                            <img src="${e.target.result}" class="preview-image" alt="Preview">
                            <p style="color: #4caf50; font-size: 12px;">✓ Photo captured!</p>
                        </div>
                    `;
                    submitBtn.disabled = false;
                };
                reader.readAsDataURL(blob);
                
                closeCamera();
            }, 'image/jpeg', 0.9);
        }
        
        function previewPhoto(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewContainer.innerHTML = `
                        <div style="margin: 15px 0;">
                            <img src="${e.target.result}" class="preview-image" alt="Preview">
                            <p style="color: #4caf50; font-size: 12px;">✓ Photo selected</p>
                        </div>
                    `;
                    submitBtn.disabled = false;
                }
                reader.readAsDataURL(input.files[0]);
            } else {
                previewContainer.innerHTML = '';
                submitBtn.disabled = true;
            }
        }
    </script>
</body>
</html>