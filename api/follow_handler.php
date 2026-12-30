<?php
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in to follow a creator.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$creator_id = isset($_POST['creator_id']) ? intval($_POST['creator_id']) : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($creator_id <= 0 || !in_array($action, ['follow', 'unfollow'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

if ($user_id === $creator_id) {
    echo json_encode(['success' => false, 'message' => 'You cannot follow yourself.']);
    exit;
}

if ($action === 'follow') {
    $check_stmt = $conn->prepare("SELECT 1 FROM followers WHERE user_id = ? AND creator_id = ?");
    $check_stmt->bind_param("ii", $user_id, $creator_id);
    $check_stmt->execute();
    $already_following = $check_stmt->get_result()->num_rows > 0;
    $check_stmt->close();
    
    if (!$already_following) {
        $stmt = $conn->prepare("INSERT INTO followers (user_id, creator_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $user_id, $creator_id);
        
        if ($stmt->execute()) {
            $notif_stmt = $conn->prepare("INSERT INTO notifications (recipient_id, sender_id, type) VALUES (?, ?, 'follow')");
            $notif_stmt->bind_param("ii", $creator_id, $user_id);
            $notif_stmt->execute();
            $notif_stmt->close();
        }
        $stmt->close();
    }
} else {
    $stmt = $conn->prepare("DELETE FROM followers WHERE user_id = ? AND creator_id = ?");
    $stmt->bind_param("ii", $user_id, $creator_id);
    $stmt->execute();
    $stmt->close();
}

$count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM followers WHERE creator_id = ?");
$count_stmt->bind_param("i", $creator_id);
$count_stmt->execute();
$follower_count = $count_stmt->get_result()->fetch_assoc()['count'];
$count_stmt->close();

echo json_encode(['success' => true, 'follower_count' => $follower_count]);

$conn->close();
?>