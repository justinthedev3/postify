<?php
require_once '../config.php';
if (!isset($_SESSION["loggedin"]) || !in_array($_SESSION["role"], ['Creator', 'Administrator'])) { header("location: ../login.php"); exit; }

$creator_id = $_SESSION["user_id"];
$my_content = [];

if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $content_id_to_delete = intval($_GET['id']);
    // Security check: Make sure this user owns the content they are trying to delete
    $stmt = $conn->prepare("DELETE FROM content WHERE content_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $content_id_to_delete, $creator_id);
    $stmt->execute();
    $stmt->close();
    header("location: manage_my_content.php"); // Redirect to refresh the page
    exit;
}

$stmt = $conn->prepare("
    SELECT c.content_id, c.title, c.type, c.views, 
           (SELECT COUNT(*) FROM likes WHERE content_id = c.content_id AND like_type = 'like') as likes,
           (SELECT COUNT(*) FROM comments WHERE content_id = c.content_id) as comments
    FROM content c
    WHERE c.user_id = ?
    ORDER BY c.upload_date DESC
");
$stmt->bind_param("i", $creator_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    $my_content = $result->fetch_all(MYSQLI_ASSOC);
}
$stmt->close();

$unread_message_count = 0;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $count_result = $conn->query("SELECT COUNT(DISTINCT sender_id) FROM messages WHERE recipient_id = $user_id AND is_read = 0");
    if ($count_result) {
        $unread_message_count = $count_result->fetch_row()[0];
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Content - Postify</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body data-theme="light">
<div class="page-overlay"></div>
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
            <h2 class="section-title">Manage My Content</h2>
            <div class="data-table-container">
            <table class="data-table">
                <thead>
                    <tr><th>Title</th><th>Type</th><th>Views</th><th>Likes</th><th>Comments</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (!empty($my_content)): ?>
                        <?php foreach ($my_content as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['title']); ?></td>
                                <td><?php echo htmlspecialchars($item['type']); ?></td>
                                <td><?php echo number_format($item['views']); ?></td>
                                <td><?php echo number_format($item['likes']); ?></td>
                                <td><?php echo number_format($item['comments']); ?></td>
                                <td class="action-cell">
                                <a href="edit_content.php?id=<?php echo $item['content_id']; ?>" class="btn" style="background-color: #ffc107; color: #000;">Edit</a>
                                <button class="btn btn-primary add-to-playlist-btn" 
                                        data-content-id="<?php echo $item['content_id']; ?>" 
                                        data-content-type="<?php echo $item['type']; ?>">
                                    <i class="fas fa-plus"></i> Add to...
                                </button>
                                <a href="manage_my_content.php?action=delete&id=<?php echo $item['content_id']; ?>" onclick="..." class="btn" style="background-color: #dc3545; color: white;">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align: center;">You haven't uploaded any content yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </main>
        </div>
    </div>
    <script src="../assets/js/playlist_manager.js"></script>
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
     <div class="modal-overlay" id="add-to-playlist-modal-overlay">
        <div class="modal-content" id="add-to-playlist-modal">
            <button class="modal-close" id="add-to-playlist-modal-close">&times;</button>
            <h3>Add to Playlist / Collection</h3>
            <input type="hidden" id="modal-content-id">
            <div id="modal-playlist-list">
            </div>
        </div>
    </div>
</body>
</html>