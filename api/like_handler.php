<?php
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in to like or dislike.']);
    exit;
}

$user_id = $_SESSION["user_id"];
$content_id = isset($_POST['content_id']) ? intval($_POST['content_id']) : 0;
$like_type = isset($_POST['type']) ? $_POST['type'] : '';

if ($content_id <= 0 || !in_array($like_type, ['like', 'dislike'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}


$stmt = $conn->prepare("SELECT like_type FROM likes WHERE user_id = ? AND content_id = ?");
$stmt->bind_param("ii", $user_id, $content_id);
$stmt->execute();
$result = $stmt->get_result();
$existing_like = $result->fetch_assoc();
$stmt->close();

if ($existing_like) {
    if ($existing_like['like_type'] === $like_type) {
        $stmt = $conn->prepare("DELETE FROM likes WHERE user_id = ? AND content_id = ?");
        $stmt->bind_param("ii", $user_id, $content_id);
    } else {
        $stmt = $conn->prepare("UPDATE likes SET like_type = ? WHERE user_id = ? AND content_id = ?");
        $stmt->bind_param("sii", $like_type, $user_id, $content_id);
    }
} else {
    $stmt = $conn->prepare("INSERT INTO likes (user_id, content_id, like_type) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $user_id, $content_id, $like_type);
}

if ($stmt->execute()) {
    $stmt->close();

    if ($like_type === 'like' && (!$existing_like || $existing_like['like_type'] !== 'like')) {
        $creator_id_result = $conn->query("SELECT user_id FROM content WHERE content_id = $content_id")->fetch_assoc();
        if ($creator_id_result) {
            $creator_id = $creator_id_result['user_id'];
            if ($creator_id != $user_id) {
                $notif_stmt = $conn->prepare("INSERT INTO notifications (recipient_id, sender_id, content_id, type) VALUES (?, ?, ?, 'like')");
                $notif_stmt->bind_param("iii", $creator_id, $user_id, $content_id);
                $notif_stmt->execute();
                $notif_stmt->close();
            }
        }
    }
}


$likes_count = $conn->query("SELECT COUNT(*) as count FROM likes WHERE content_id = $content_id AND like_type = 'like'")->fetch_assoc()['count'];
$dislikes_count = $conn->query("SELECT COUNT(*) as count FROM likes WHERE content_id = $content_id AND like_type = 'dislike'")->fetch_assoc()['count'];

echo json_encode([
    'success' => true,
    'likes' => $likes_count,
    'dislikes' => $dislikes_count
]);

$conn->close();
?>