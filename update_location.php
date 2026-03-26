<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $latitude = isset($_POST['latitude']) ? floatval($_POST['latitude']) : null;
    $longitude = isset($_POST['longitude']) ? floatval($_POST['longitude']) : null;
    
    if ($latitude && $longitude) {
        $stmt = $conn->prepare("UPDATE profiles SET latitude = ?, longitude = ?, location_updated_at = NOW() WHERE user_id = ?");
        $stmt->bind_param("ddi", $latitude, $longitude, $user_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Database error']);
        }
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid coordinates']);
    }
} else {
    // GET request - get user's location
    $stmt = $conn->prepare("SELECT latitude, longitude FROM profiles WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    echo json_encode([
        'success' => true,
        'latitude' => $result['latitude'] ?? null,
        'longitude' => $result['longitude'] ?? null
    ]);
    $stmt->close();
}
?>