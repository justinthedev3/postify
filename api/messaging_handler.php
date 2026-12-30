<?php
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$current_user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'send_message') {
    $recipient_id = isset($_POST['recipient_id']) ? intval($_POST['recipient_id']) : 0;
    $message_text = isset($_POST['message_text']) ? trim($_POST['message_text']) : '';

    if ($recipient_id > 0 && !empty($message_text)) {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, recipient_id, message_text) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $current_user_id, $recipient_id, $message_text);
        
        if ($stmt->execute()) {
            // --- ADD NOTIFICATION LOGIC ---
            // The recipient of the message is the recipient of the notification.
            // The sender of the message is the sender of the notification.
            // There is no content_id for a private message.
            $notif_stmt = $conn->prepare("INSERT INTO notifications (recipient_id, sender_id, type) VALUES (?, ?, 'message')");
            $notif_stmt->bind_param("ii", $recipient_id, $current_user_id);
            $notif_stmt->execute();
            $notif_stmt->close();
            // --- END NOTIFICATION LOGIC ---

            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to send message.']);
        }
        exit;
    }

} elseif ($action === 'fetch_conversations') {
    // This query is complex. It gets the last message for each unique conversation partner.
    $sql = "SELECT u.user_id, u.fName, u.lName, u.profile_image, m1.message_text, m1.sent_at, m1.is_read, m1.sender_id
            FROM messages m1
            JOIN users u ON u.user_id = IF(m1.sender_id = ?, m1.recipient_id, m1.sender_id)
            WHERE m1.message_id IN (
                SELECT MAX(m2.message_id)
                FROM messages m2
                WHERE m2.sender_id = ? OR m2.recipient_id = ?
                GROUP BY IF(m2.sender_id = ?, m2.recipient_id, m2.sender_id)
            )
            ORDER BY m1.sent_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiii", $current_user_id, $current_user_id, $current_user_id, $current_user_id);
    $stmt->execute();
    $conversations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success' => true, 'conversations' => $conversations]);

} elseif ($action === 'fetch_chat_history') {
    $other_user_id = isset($_POST['other_user_id']) ? intval($_POST['other_user_id']) : 0;
    if ($other_user_id > 0) {
        // Mark messages from the other user as read
        $update_stmt = $conn->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND recipient_id = ?");
        $update_stmt->bind_param("ii", $other_user_id, $current_user_id);
        $update_stmt->execute();
        $update_stmt->close();
        
        // Mark notifications from the other user as read
        $notif_update_stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE type = 'message' AND sender_id = ? AND recipient_id = ?");
        $notif_update_stmt->bind_param("ii", $other_user_id, $current_user_id);
        $notif_update_stmt->execute();
        $notif_update_stmt->close();
        
        // Fetch the full chat history between the two users
        $sql = "SELECT * FROM messages 
                WHERE (sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?)
                ORDER BY sent_at ASC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iiii", $current_user_id, $other_user_id, $other_user_id, $current_user_id);
        $stmt->execute();
        $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo json_encode(['success' => true, 'messages' => $messages]);
    }
}
$conn->close();
?>