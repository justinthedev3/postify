<?php
require_once 'admin_auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_id'])) {
    $report_id = intval($_POST['report_id']);
    $action = $_POST['action'];

    if ($action === 'dismiss') {
        $stmt = $conn->prepare("UPDATE reports SET status = 'resolved' WHERE report_id = ?");
        $stmt->bind_param("i", $report_id);
        $stmt->execute();
    } elseif ($action === 'delete_content') {
        $stmt_get = $conn->prepare("SELECT content_id FROM reports WHERE report_id = ?");
        $stmt_get->bind_param("i", $report_id);
        $stmt_get->execute();
        $content_id = $stmt_get->get_result()->fetch_assoc()['content_id'];

        if ($content_id) {
            // Delete the content (all related reports, likes, comments will cascade delete)
            $stmt_del = $conn->prepare("DELETE FROM content WHERE content_id = ?");
            $stmt_del->bind_param("i", $content_id);
            $stmt_del->execute();
        }
    }
    header("Location: manage_content.php"); // Refresh page
    exit;
}

$sql = "SELECT 
            r.report_id, r.reason, r.report_date,
            c.content_id, c.title as content_title,
            u_reporter.email as reporter_email
        FROM reports r
        JOIN content c ON r.content_id = c.content_id
        JOIN users u_reporter ON r.user_id = u_reporter.user_id
        WHERE r.status = 'pending'
        ORDER BY r.report_date ASC";
$reports = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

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
    <title>Reported Content - Postify</title>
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
                    <li class="nav-item"><a href="dashboard.php" class="nav-link <?php echo ($currentPage == 'dashboard.php') ? 'active' : ''; ?>"><i class="fas fa-shield-alt"></i> Dashboard</a></li>
                    <li class="nav-item"><a href="manage_users.php" class="nav-link <?php echo ($currentPage == 'manage_users.php') ? 'active' : ''; ?>"><i class="fas fa-users-cog"></i> Manage Users</a></li>
                    <li class="nav-item"><a href="manage_content.php" class="nav-link <?php echo ($currentPage == 'manage_content.php') ? 'active' : ''; ?>"><i class="fas fa-flag"></i> Reported Content</a></li>
                    <li class="nav-item"><a href="manage_categories.php" class="nav-link <?php echo ($currentPage == 'manage_categories.php') ? 'active' : ''; ?>"><i class="fas fa-tags"></i> Categories</a></li>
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
                    <span style="margin-right: 1rem;">Welcome, Admin!</span>
                    <button class="theme-toggle" id="theme-toggle"><i class="fas fa-moon"></i></button>
                    <div class="profile-dropdown dropdown-container">
                        <?php
                        $avatar_path = isset($_SESSION['profile_image']) ? '../uploads/avatars/' . htmlspecialchars($_SESSION['profile_image']) : '../uploads/avatars/default-avatar.png';
                        ?>
                        <img src="<?php echo $avatar_path; ?>" alt="Profile" class="profile-avatar" id="profile-avatar-btn">
                        <div class="dropdown-menu" id="dropdown-menu">
                            <div class="dropdown-header">Hello, <?php echo htmlspecialchars($_SESSION["fname"]); ?>!<small>Administrator</small></div>
                            <a href="../profile.php" class="dropdown-item"><i class="fas fa-user-circle"></i> My Profile</a>
                            <a href="../messages.php" class="dropdown-item" style="display: flex; justify-content: space-between; align-items: center;">
                                    <div><i class="fas fa-envelope"></i> Messages</div>
                                    <?php if ($unread_message_count > 0): ?>
                                        <span style="background-color: #28a745; color: white; border-radius: 10px; padding: 2px 8px; font-size: 0.7rem; font-weight: bold;">
                                            <?php echo $unread_message_count; ?>
                                        </span>
                                    <?php endif; ?>
                                </a>
                            <a href="dashboard.php" class="dropdown-item admin-link"><i class="fas fa-shield-alt"></i> Admin Panel</a>
                            <div class="dropdown-divider"></div>
                            <a href="logout.php" class="dropdown-item logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>
                </div>
            </header>
        <main class="content-container">
            <h2 class="section-title">Reported Content Queue</h2>
            <div class="data-table-container">
                <table class="data-table">
                    <thead><tr><th>Content Title</th><th>Reported By</th><th>Reason</th><th>Date</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php if (!empty($reports)): ?>
                            <?php foreach ($reports as $report): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($report['content_title']); ?></td>
                                <td><?php echo htmlspecialchars($report['reporter_email']); ?></td>
                                <td><?php echo nl2br(htmlspecialchars($report['reason'])); ?></td>
                                <td><?php echo date('M d, Y', strtotime($report['report_date'])); ?></td>
                                <td class="action-cell">
                                    <a href="../watch.php?id=<?php echo $report['content_id']; ?>" target="_blank" class="btn btn-primary">Review</a>
                                    <form method="POST" style="display:inline-block;">
                                        <input type="hidden" name="report_id" value="<?php echo $report['report_id']; ?>">
                                        <button type="submit" name="action" value="dismiss" class="btn" style="background-color: #28a745; color: white;">Dismiss</button>
                                        <button type="submit" name="action" value="delete_content" onclick="return confirm('Are you sure? This will PERMANENTLY delete the content.');" class="btn" style="background-color: #dc3545; color: white;">Delete Content</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align:center;">No pending reports. Great job!</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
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