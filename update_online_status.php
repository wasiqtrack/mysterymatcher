<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) exit();

$user_id = $_SESSION['user_id'];
$online = isset($_POST['online']) ? intval($_POST['online']) : 1;

$stmt = $conn->prepare("UPDATE users SET is_online = ?, last_seen = NOW() WHERE id = ?");
$stmt->bind_param("ii", $online, $user_id);
$stmt->execute();
$stmt->close();
?>