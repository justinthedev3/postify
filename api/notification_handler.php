<?php
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    echo json_encode(['success' => false, 'message' => 'Not logged in.']);
    exit;
}

$user_id = $_SESSION["user_id"];
$action = $_GET['action'] ?? 'fetch';

if ($action === 'fetch') {
    $sql = "SELECT n.*, u_sender.fName, u_sender.profile_image, c.title as content_title
            FROM notifications n
            JOIN users u_sender ON n.sender_id = u_sender.user_id
            LEFT JOIN content c ON n.content_id = c.content_id
            WHERE n.recipient_id = ?
            ORDER BY n.created_at DESC
            LIMIT 10";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    $unread_count = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE recipient_id = $user_id AND is_read = 0")->fetch_assoc()['count'];

    echo json_encode(['success' => true, 'notifications' => $notifications, 'unread_count' => $unread_count]);

} elseif ($action === 'mark_read') {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE recipient_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to mark as read.']);
    }
    $stmt->close();
}

$conn->close();
?>