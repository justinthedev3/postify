<?php
require_once '../config.php';
if (!isset($_SESSION["loggedin"]) || !in_array($_SESSION["role"], ['Creator', 'Administrator'])) { header("location: ../login.php"); exit; }

$playlist_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];

$playlist = $conn->prepare("SELECT * FROM playlists WHERE playlist_id = ? AND user_id = ?");
$playlist->bind_param("ii", $playlist_id, $user_id);
$playlist->execute();
$playlist_info = $playlist->get_result()->fetch_assoc();
if (!$playlist_info) { header("location: manage_playlists.php"); exit; }

$playlist_type = $playlist_info['type'];
$content_filter_sql = ($playlist_type == 'Playlist') ? "c.type = 'Video'" : "c.type IN ('Image', 'Post')";

if (isset($_GET['action']) && isset($_GET['content_id'])) {
    $content_id = intval($_GET['content_id']);
    if ($_GET['action'] == 'add') {
        $stmt = $conn->prepare("INSERT IGNORE INTO playlist_items (playlist_id, content_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $playlist_id, $content_id);
        $stmt->execute();
    } elseif ($_GET['action'] == 'remove') {
        $stmt = $conn->prepare("DELETE FROM playlist_items WHERE playlist_id = ? AND content_id = ?");
        $stmt->bind_param("ii", $playlist_id, $content_id);
        $stmt->execute();
    }
    header("Location: manage_playlist_items.php?id=$playlist_id");
    exit;
}

$items_in_playlist_stmt = $conn->prepare("SELECT c.content_id, c.title, c.thumbnail FROM playlist_items pi JOIN content c ON pi.content_id = c.content_id WHERE pi.playlist_id = ? ORDER BY pi.order_index ASC");
$items_in_playlist_stmt->bind_param("i", $playlist_id);
$items_in_playlist_stmt->execute();
$items_in_playlist = $items_in_playlist_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$addable_content_stmt = $conn->prepare("SELECT c.content_id, c.title, c.thumbnail FROM content c WHERE c.user_id = ? AND $content_filter_sql AND c.content_id NOT IN (SELECT content_id FROM playlist_items WHERE playlist_id = ?)");
$addable_content_stmt->bind_param("ii", $user_id, $playlist_id);
$addable_content_stmt->execute();
$addable_content = $addable_content_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$unread_message_count = 0;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $count_result = $conn->query("SELECT COUNT(DISTINCT sender_id) FROM messages WHERE recipient_id = $user_id AND is_read = 0");
    if ($count_result) {
        $unread_message_count = $count_result->fetch_row()[0];
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <title>Manage Items in "<?php echo htmlspecialchars($playlist_info['title']); ?>" - Postify</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>.manage-layout { display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; } .item-list { border: 1px solid var(--border-color); border-radius: 8px; padding: 1rem; } .item { display: flex; align-items: center; gap: 1rem; border-bottom: 1px solid var(--border-color); padding: 0.5rem 0;} .item:last-child { border: none; } .item img { width: 80px; height: 45px; object-fit: cover; border-radius: 4px; }</style>
</head>
<body data-theme="light">
<div class="page-overlay"></div>
    <div class="loader-wrapper" id="loader-wrapper">
        <div class="loader"></div>
    </div>

    <div class="main-wrapper">
        <aside class="sidebar">
            <div class="logo">
                <img src="../assets/images/logo.png" alt="Postify Logo">
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <?php $currentPage = basename($_SERVER['SCRIPT_NAME']); ?>
                    <li class="nav-item"><a href="dashboard.php" class="nav-link <?php echo ($currentPage == 'dashboard.php') ? 'active' : ''; ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li class="nav-item"><a href="upload.php" class="nav-link <?php echo ($currentPage == 'upload.php') ? 'active' : ''; ?>"><i class="fas fa-upload"></i> Upload</a></li>
                    <li class="nav-item"><a href="edit_content.php" class="nav-link <?php echo ($currentPage == 'edit_content.php') ? 'active' : ''; ?>"><i class="fas fa-edit"></i> Edit Content</a></li>
                    <li class="nav-item"><a href="manage_my_content.php" class="nav-link <?php echo ($currentPage == 'manage_my_content.php') ? 'active' : ''; ?>"><i class="fas fa-folder-open"></i> My Content</a></li>
                    <li class="nav-item"><a href="manage_playlists.php" class="nav-link <?php echo ($currentPage == 'manage_playlists.php') ? 'active' : ''; ?>"><i class="fas fa-list-ol"></i> Playlists</a></li>
                    <li class="nav-item"><a href="../profile.php" class="nav-link <?php echo ($currentPage == 'profile.php') ? 'active' : ''; ?>"><i class="fas fa-user-edit"></i> Edit Profile</a></li>
                    <hr>
                    <li class="nav-item"><a href="../index.php" class="nav-link"><i class="fas fa-arrow-left"></i> Back to Postify</a></li>
                </ul>
            </nav>
        </aside>

        <div class="main-content">
        <header class="header">
                <button class="hamburger-menu" id="hamburger-menu"><i class="fas fa-bars"></i></button>
                <div class="search-bar">
                    <form action="../search.php" method="GET">
                        <i class="fas fa-search"></i>
                        <input type="text" name="query" id="live-search-input" class="search-input" placeholder="Search for content..." autocomplete="off" required>
                    </form>
                    <div class="search-results-dropdown" id="search-results-container"></div>
                </div>
                <div class="header-actions">
                <button class="theme-toggle mobile-search-btn" id="mobile-search-btn">
                    <i class="fas fa-search"></i>
                </button>
                     <?php if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
                        <a href="upload.php" class="upload-btn"><i class="fas fa-upload"></i> Upload</a>
                        <div class="notification-dropdown dropdown-container">
                            <button class="theme-toggle" id="notification-bell-btn">
                                <i class="fas fa-bell"></i>
                                <span class="notification-count" id="notification-count"></span>
                            </button>
                            <div class="dropdown-menu" id="notification-dropdown-menu">
                                <div class="dropdown-header">Notifications</div>
                                <div id="notification-list">
                                    <div class="notification-item">No new notifications.</div>
                                </div>
                            </div>
                        </div>
                        <button class="theme-toggle" id="theme-toggle"><i class="fas fa-moon"></i></button>
                        <div class="profile-dropdown dropdown-container">
                        <?php
                        $avatar_path = isset($_SESSION['profile_image']) ? '../uploads/avatars/' . htmlspecialchars($_SESSION['profile_image']) : '../uploads/avatars/default-avatar.png';
                        ?>
                        <img src="<?php echo $avatar_path; ?>" alt="Profile" class="profile-avatar" id="profile-avatar-btn">
                            <div class="dropdown-menu" id="dropdown-menu">
                                <div class="dropdown-header">Hello, <?php echo htmlspecialchars($_SESSION["fname"]); ?>!<small><?php echo htmlspecialchars($_SESSION["role"]); ?></small></div>
                                <a href="../profile.php" class="dropdown-item"><i class="fas fa-user-circle"></i> My Profile</a>
                                <a href="../messages.php" class="dropdown-item" style="display: flex; justify-content: space-between; align-items: center;">
                                    <div><i class="fas fa-envelope"></i> Messages</div>
                                    <?php if ($unread_message_count > 0): ?>
                                        <span style="background-color: #28a745; color: white; border-radius: 10px; padding: 2px 8px; font-size: 0.7rem; font-weight: bold;">
                                            <?php echo $unread_message_count; ?>
                                        </span>
                                    <?php endif; ?>
                                </a>
                                <a href="dashboard.php" class="dropdown-item"><i class="fas fa-tachometer-alt"></i> Creator Dashboard</a>
                                <?php if ($_SESSION["role"] == 'Administrator'): ?>
                                    <a href="../admin/dashboard.php" class="dropdown-item admin-link"><i class="fas fa-shield-alt"></i> Admin Panel</a>
                                <?php endif; ?>
                                <div class="dropdown-divider"></div>
                                <a href="../logout.php" class="dropdown-item logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
                            </div>
                        </div>
                    <?php else: header("location: ../login.php"); exit(); endif; // Redirect if not logged in ?>
                </div>
            </header>
    <main class="content-container">
        <a href="manage_playlists.php">&larr; Back to Playlists</a>
        <h2 class="section-title">Manage Items: <?php echo htmlspecialchars($playlist_info['title']); ?> (<?php echo $playlist_type; ?>)</h2>
        <div class="manage-layout">
            <div class="item-list">
                <h3>Items in this <?php echo $playlist_type; ?></h3>
                <?php foreach($items_in_playlist as $item): ?>
                    <div class="item">
                        <img src="../uploads/thumbnails/<?php echo htmlspecialchars($item['thumbnail']); ?>" alt="">
                        <span><?php echo htmlspecialchars($item['title']); ?></span>
                        <a href="?id=<?php echo $playlist_id; ?>&action=remove&content_id=<?php echo $item['content_id']; ?>" style="margin-left: auto; color: #dc3545;">Remove</a>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="item-list">
                <h3>Your Addable Content</h3>
                <?php foreach($addable_content as $item): ?>
                     <div class="item">
                        <img src="../uploads/thumbnails/<?php echo htmlspecialchars($item['thumbnail']); ?>" alt="">
                        <span><?php echo htmlspecialchars($item['title']); ?></span>
                        <a href="?id=<?php echo $playlist_id; ?>&action=add&content_id=<?php echo $item['content_id']; ?>" style="margin-left: auto; color: #28a745;">Add</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
    <script src="../assets/js/live_search.js"></script>
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/notifications.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            toggleLoader(true);
        });

        window.addEventListener('load', function() {
            setTimeout(function() {
                toggleLoader(false);
            }, 2000);
        });
    </script>
</body>
</html>