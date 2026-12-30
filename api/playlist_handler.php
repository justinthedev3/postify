<?php
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION["loggedin"]) || !in_array($_SESSION["role"], ['Creator', 'Administrator'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'fetch_playlists') {
    $content_type = $_POST['content_type'] ?? '';
    $playlist_type_filter = ($content_type === 'Video') ? 'Playlist' : 'Collection';

    $stmt = $conn->prepare("SELECT playlist_id, title FROM playlists WHERE user_id = ? AND type = ?");
    $stmt->bind_param("is", $user_id, $playlist_type_filter);
    $stmt->execute();
    $playlists = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode(['success' => true, 'playlists' => $playlists]);

} elseif ($action === 'add_item') {
    $content_id = isset($_POST['content_id']) ? intval($_POST['content_id']) : 0;
    $playlist_id = isset($_POST['playlist_id']) ? intval($_POST['playlist_id']) : 0;

    if ($content_id > 0 && $playlist_id > 0) {
        // Security: Verify the playlist belongs to the user
        $check_stmt = $conn->prepare("SELECT user_id FROM playlists WHERE playlist_id = ? AND user_id = ?");
        $check_stmt->bind_param("ii", $playlist_id, $user_id);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows == 1) {
            // Use INSERT IGNORE to prevent errors if the item is already in the playlist
            $insert_stmt = $conn->prepare("INSERT IGNORE INTO playlist_items (playlist_id, content_id) VALUES (?, ?)");
            $insert_stmt->bind_param("ii", $playlist_id, $content_id);
            if ($insert_stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Added to playlist!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Database error.']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Playlist not found or permission denied.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid data.']);
    }
}

$conn->close();
?>