<?php
require_once '../config.php';
header('Content-Type: application/json');

$current_user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$action = $_POST['action'] ?? '';
$content_id = isset($_POST['content_id']) ? intval($_POST['content_id']) : 0;

// Handle Liking a Comment
if ($action === 'like_comment') {
    if ($current_user_id <= 0) { echo json_encode(['success' => false, 'message' => 'Must be logged in.']); exit; }
    $comment_id = intval($_POST['comment_id']);
    
    // Check if already liked
    $check_stmt = $conn->prepare("SELECT 1 FROM comment_likes WHERE comment_id = ? AND user_id = ?");
    $check_stmt->bind_param("ii", $comment_id, $current_user_id);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows > 0) { // Already liked, so unlike
        $stmt = $conn->prepare("DELETE FROM comment_likes WHERE comment_id = ? AND user_id = ?");
    } else { // Not liked, so like
        $stmt = $conn->prepare("INSERT INTO comment_likes (comment_id, user_id) VALUES (?, ?)");
    }
    $stmt->bind_param("ii", $comment_id, $current_user_id);
    $stmt->execute();
    
    $count_stmt = $conn->query("SELECT COUNT(*) as count FROM comment_likes WHERE comment_id = $comment_id");
    $likes = $count_stmt->fetch_assoc()['count'];
    echo json_encode(['success' => true, 'likes' => $likes]);
    exit;
}

// Handle Posting a Comment or Reply
if ($action === 'post') {
    if ($current_user_id <= 0) { echo json_encode(['success' => false, 'message' => 'Must be logged in.']); exit; }
    $comment_text = trim($_POST['comment_text']);
    $parent_id = isset($_POST['parent_id']) && !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : null;
    
    if (empty($comment_text) || $content_id <= 0) { exit; }
    
    $stmt = $conn->prepare("INSERT INTO comments (content_id, user_id, parent_id, comment_text) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiis", $content_id, $current_user_id, $parent_id, $comment_text);
    $stmt->execute();
    // Fall through to fetch all comments after posting
}

// Handle Fetching Comments
if ($action === 'fetch' || $action === 'post') {
    $sort_by = $_POST['sort_by'] ?? 'most_liked'; // Default sort
    
    $order_clause = "ORDER BY like_count DESC, c.comment_date DESC"; // Default: Most Liked
    if ($sort_by === 'newest') $order_clause = "ORDER BY c.comment_date DESC";
    if ($sort_by === 'oldest') $order_clause = "ORDER BY c.comment_date ASC";

    $sql = "SELECT c.comment_id, c.comment_text, c.comment_date, c.parent_id,
                   u.fName, u.lName, u.profile_image,
                   (SELECT COUNT(*) FROM comment_likes WHERE comment_id = c.comment_id) as like_count,
                   (SELECT COUNT(*) FROM comment_likes WHERE comment_id = c.comment_id AND user_id = ?) as user_liked
            FROM comments c
            JOIN users u ON c.user_id = u.user_id
            WHERE c.content_id = ?
            $order_clause";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $current_user_id, $content_id);
    $stmt->execute();
    $all_comments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Arrange comments into a nested structure (parents and replies)
    $comments_by_id = [];
    $root_comments = [];
    foreach ($all_comments as $comment) {
        $comments_by_id[$comment['comment_id']] = $comment;
        $comments_by_id[$comment['comment_id']]['replies'] = [];
    }
    foreach ($all_comments as $comment) {
        if ($comment['parent_id'] && isset($comments_by_id[$comment['parent_id']])) {
            $comments_by_id[$comment['parent_id']]['replies'][] = $comment;
        } else {
            $root_comments[] = $comments_by_id[$comment['comment_id']];
        }
    }

    echo json_encode(['success' => true, 'comments' => $root_comments, 'comment_count' => count($all_comments)]);
}
$conn->close();
?>