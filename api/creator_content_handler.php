<?php
require_once '../config.php'; // This relative path is usually fine for the config.

$creator_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'home';

if ($creator_id <= 0) {
    echo "<p>Invalid creator ID.</p>";
    exit;
}

// --- Define the absolute path to the includes directory ---
$includes_path = dirname(__DIR__) . '../includes/';


// --- Fetch Content Based on Tab ---
$sql = "";
$content = [];

if ($tab === 'home' || $tab === 'videos' || $tab === 'posts') {
    if ($tab === 'home') {
        $sql = "SELECT c.*, u.fName, u.lName, u.profile_image 
                FROM content c JOIN users u ON c.user_id = u.user_id
                WHERE c.user_id = ? ORDER BY c.upload_date DESC";
    } elseif ($tab === 'videos') {
        $sql = "SELECT c.*, u.fName, u.lName, u.profile_image 
                FROM content c JOIN users u ON c.user_id = u.user_id
                WHERE c.user_id = ? AND c.type = 'Video' ORDER BY c.upload_date DESC";
    } elseif ($tab === 'posts') {
        $sql = "SELECT c.*, u.fName, u.lName, u.profile_image 
                FROM content c JOIN users u ON c.user_id = u.user_id
                WHERE c.user_id = ? AND c.type IN ('Post', 'Image') ORDER BY c.upload_date DESC";
    }

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $creator_id);
    $stmt->execute();
    $content_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    if (!empty($content_items)) {
        foreach ($content_items as $content) {
            // --- THE FIX ---
            // Use the absolute path to include the file.
            include $includes_path . 'content_card.php';
        }
    } else {
        echo "<div style='grid-column: 1 / -1; text-align: center; padding: 2rem;'><p>No content found in this section.</p></div>";
    }

} elseif ($tab === 'playlists') {
    $sql_playlists = "SELECT p.playlist_id, p.title, p.type, u.fName, u.lName, COUNT(pi.item_id) as item_count,
                     (SELECT c.thumbnail FROM playlist_items pli JOIN content c ON pli.content_id = c.content_id WHERE pli.playlist_id = p.playlist_id ORDER BY pli.order_index ASC LIMIT 1) as first_item_thumbnail
                      FROM playlists p
                      JOIN users u ON p.user_id = u.user_id
                      LEFT JOIN playlist_items pi ON p.playlist_id = pi.playlist_id
                      WHERE p.user_id = ?
                      GROUP BY p.playlist_id ORDER BY p.created_at DESC";
    $stmt = $conn->prepare($sql_playlists);
    $stmt->bind_param("i", $creator_id);
    $stmt->execute();
    $playlists = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    if (!empty($playlists)) {
        foreach ($playlists as $playlist) {
            // --- THE FIX ---
            // We also need a reusable playlist card component in the includes folder.
            // Let's assume you've created 'playlist_card.php' there.
            include $includes_path . 'playlist_card.php'; 
        }
    } else {
        echo "<div style='grid-column: 1 / -1; text-align: center; padding: 2rem;'><p>This creator has no playlists or collections yet.</p></div>";
    }
}
?>