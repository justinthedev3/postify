<?php
require_once '../config.php';
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !in_array($_SESSION["role"], ['Creator', 'Administrator'])) {
    header("location: ../login.php");
    exit;
}

$creator_id = $_SESSION["user_id"];
$stats = [
    'total_views' => 0,
    'total_likes' => 0,
    'total_comments' => 0,
    'total_uploads' => 0,
    'total_followers' => 0
];
$recent_uploads = [];

$stmt_views = $conn->prepare("SELECT SUM(views) as total_views, COUNT(content_id) as total_uploads FROM content WHERE user_id = ?");
$stmt_views->bind_param("i", $creator_id);
$stmt_views->execute();
$result_views = $stmt_views->get_result()->fetch_assoc();
if ($result_views) {
    $stats['total_views'] = $result_views['total_views'] ?? 0;
    $stats['total_uploads'] = $result_views['total_uploads'] ?? 0;
}
$stmt_views->close();

$stmt_likes = $conn->prepare("
    SELECT COUNT(l.like_id) as total_likes 
    FROM likes l
    JOIN content c ON l.content_id = c.content_id
    WHERE c.user_id = ? AND l.like_type = 'like'
");
$stmt_likes->bind_param("i", $creator_id);
$stmt_likes->execute();
$result_likes = $stmt_likes->get_result()->fetch_assoc();
if ($result_likes) {
    $stats['total_likes'] = $result_likes['total_likes'] ?? 0;
}
$stmt_likes->close();

$stmt_comments = $conn->prepare("
    SELECT COUNT(co.comment_id) as total_comments
    FROM comments co
    JOIN content c ON co.content_id = c.content_id
    WHERE c.user_id = ?
");
$stmt_comments->bind_param("i", $creator_id);
$stmt_comments->execute();
$result_comments = $stmt_comments->get_result()->fetch_assoc();
if ($result_comments) {
    $stats['total_comments'] = $result_comments['total_comments'] ?? 0;
}
$stmt_comments->close();

$stmt_followers = $conn->prepare("SELECT COUNT(*) as total_followers FROM followers WHERE creator_id = ?");
$stmt_followers->bind_param("i", $creator_id);
$stmt_followers->execute();
$result_followers = $stmt_followers->get_result()->fetch_assoc();
if ($result_followers) {
    $stats['total_followers'] = $result_followers['total_followers'] ?? 0;
}
$stmt_followers->close();



$stmt_recent = $conn->prepare("SELECT content_id, title, type, upload_date, views FROM content WHERE user_id = ? ORDER BY upload_date DESC LIMIT 5");
$stmt_recent->bind_param("i", $creator_id);
$stmt_recent->execute();
$result_recent = $stmt_recent->get_result();
if ($result_recent) {
    $recent_uploads = $result_recent->fetch_all(MYSQLI_ASSOC);
}
$stmt_recent->close();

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
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Creator Dashboard - Postify</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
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
                    <?php else: header("location: ../login.php"); exit(); endif; ?>
                </div>
            </header>

    <main class="content-container">
        <h2 class="section-title">Creator Dashboard</h2>

        <section class="content-grid" style="grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));">
            <div class="content-card" style="padding: 1.5rem; cursor: default;">
                <i class="fas fa-eye" style="font-size: 1.5rem; color: var(--primary-color); margin-bottom: 0.5rem;"></i>
                <h3>Total Views</h3>
                <p style="font-size: 2rem; font-weight: 700;"><?php echo number_format($stats['total_views']); ?></p>
            </div>
            <div class="content-card" style="padding: 1.5rem; cursor: default;">
                <i class="fas fa-thumbs-up" style="font-size: 1.5rem; color: #28a745; margin-bottom: 0.5rem;"></i>
                <h3>Total Likes</h3>
                <p style="font-size: 2rem; font-weight: 700;"><?php echo number_format($stats['total_likes']); ?></p>
            </div>
            <div class="content-card" style="padding: 1.5rem; cursor: default;">
                <i class="fas fa-comments" style="font-size: 1.5rem; color: #ffc107; margin-bottom: 0.5rem;"></i>
                <h3>Total Comments</h3>
                <p style="font-size: 2rem; font-weight: 700;"><?php echo number_format($stats['total_comments']); ?></p>
            </div>
            <div class="content-card" style="padding: 1.5rem; cursor: default;">
                <i class="fas fa-file-video" style="font-size: 1.5rem; color: #17a2b8; margin-bottom: 0.5rem;"></i>
                <h3>Total Uploads</h3>
                <p style="font-size: 2rem; font-weight: 700;"><?php echo number_format($stats['total_uploads']); ?></p>
            </div>
            <div class="content-card" style="padding: 1.5rem; cursor: default;">
                <i class="fas fa-users" style="font-size: 1.5rem; color: #6f42c1; margin-bottom: 0.5rem;"></i>
                <h3>Total Followers</h3>
                <p style="font-size: 2rem; font-weight: 700;"><?php echo number_format($stats['total_followers']); ?></p>
            </div>
        </section>

        <section class="content-section" style="margin-top: 2rem;">
            <h2 class="section-title">Recent Uploads</h2>
            <div class="data-table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Type</th>
                            <th>Upload Date</th>
                            <th>Views</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recent_uploads)): ?>
                            <?php foreach ($recent_uploads as $upload): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($upload['title']); ?></td>
                                    <td><?php echo htmlspecialchars($upload['type']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($upload['upload_date'])); ?></td>
                                    <td><?php echo number_format($upload['views']); ?></td>
                                    <td class="action-cell">
                                        <a href="edit_content.php?id=<?php echo $upload['content_id']; ?>" class="btn" style="padding: 0.5rem 1rem;">Edit</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center;">You haven't uploaded any content yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

        </div>
    </div>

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