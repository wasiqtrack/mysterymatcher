<?php
function createNotification($conn, $user_id, $type, $content, $link = null) {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, type, content, link) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $type, $content, $link);
    return $stmt->execute();
}
?>